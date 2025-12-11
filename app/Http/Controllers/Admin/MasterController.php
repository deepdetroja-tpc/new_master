<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AllCurrencyHorizontal;
use App\Http\Controllers\Controller;
use App\Models\Utils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExportUser;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\StatementExcelExport;
use App\Exports\AllStatementExcelExport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use App\Services\WhatsAppService;
use App\Traits\DatabaseSetupTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use App\Exports\ChatMessagesExport;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\EmailAddedConfirmation;
use App\Models\PendingTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class MasterController extends Controller
{
    use DatabaseSetupTrait;
    private $utils;
    protected $apiUrl;
    protected $apiToken;
    protected $instanceId;

    protected $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->utils = new Utils();
        $this->whatsappService = $whatsappService;
        //$this->instanceId = env('WHATSAPP_INSTANCE_ID');
        //$this->apiToken = env('WHATSAPP_API_KEY');
        //$this->apiUrl = "https://waapi.app/api/v1/instances/{$this->instanceId}/client/action/get-group-info";
        // $this->middleware('auth');
    }

    public function dashboard(Request $request)
    {
        //Artisan::call('storage:link');
        //Artisan::call('route:clear');
        //Artisan::call('route:list');

        // Get the output of the route:list command
        //$output = Artisan::output();
        ini_set('memory_limit', '-1');
        //$this->insertDummyData();
        //$this->runLoginSetup();
        if (Schema::hasColumn('webhook_data', 'instance_id')) {
            DB::table('webhook_data')
                ->where('source_type', 1)
                ->whereNull('source_account')
                ->whereNull('instance_id')
                ->update([
                    'instance_id' => 52043,
                    'source_account' => 'whatsapp_account_1'
                ]);

            DB::table('webhook_data')
                ->where('source_type', 0)
                ->whereNull('source_account')
                ->update([
                    'source_account' => 'telegram_bot'
                ]);
        }
        $selectedParties = config('selected_parties.selected_parties');

        if ($request->ajax()) {
            if ($request->has('group_id') && !empty($request->input('group_id'))) {
                $selectedParties = $request->input('group_id');
                $this->updateSelectedPartiesConfig($selectedParties);
            }

            if (empty($selectedParties)) {
                return response()->json([
                    "draw" => intval($request->input('draw')),
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => []
                ]);
            }
            return $this->getPartyData($selectedParties, $request);
        }

        $data['title'] = "dashboard";
        $data['party'] = json_decode(self::getCrparty($request)->getContent(), true);
        $data['selectedParties'] = $selectedParties;

        return view('Admin.Master.dashboard', compact('data'), $data);
    }

    private function getPartyData($selectedParties, $request)
    {
        $stringtable = config('global.transction_type_list');

        $data = DB::table('party as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details')
            ->whereIn('p.srn', $selectedParties)
            ->get();

        $transaction_data = [];

        foreach ($data as $party) {
            $result = [
                'srn' => $party->srn,
                'party_name' => $party->party_name,
            ];

            foreach ($stringtable as $table_type) {
                $transactionQuery = DB::table("transaction_$table_type")
                    ->orderBy('srn', 'DESC')
                    ->where(function ($query) use ($party) {
                        $query->where('dr_party', $party->srn)
                            ->orWhere('cr_party', $party->srn);
                    })
                    ->first();

                $result[$table_type . '_amount'] = $transactionQuery
                    ? ($transactionQuery->dr_party == $party->srn
                        ? $transactionQuery->dr_party_balance
                        : $transactionQuery->cr_party_balance)
                    : 0;
            }

            if ($request->hide_zero === 'true') {
                if (array_sum(array_values(array_slice($result, 2))) !== 0) {
                    $transaction_data[] = $result;
                }
            } else {
                $transaction_data[] = $result;
            }
        }

        return Datatables::of($transaction_data)
            ->addIndexColumn()
            ->addColumn('view', function ($row) {
                return '<button title="' . $row['party_name'] . '" class="btn btn-link" onclick="view(this)" data-val="' . $row['srn'] . '"><i class="fas fa-camera"></i></button>';
            })
            ->rawColumns(['view'])
            ->make(true);
    }

    private function updateSelectedPartiesConfig($selectedParties)
    {
        $existingParties = config('selected_parties.selected_parties', []);

        $updatedParties = array_unique(array_merge($existingParties, $selectedParties));

        $configPath = config_path('selected_parties.php');
        $configData = "<?php return ['selected_parties' => " . var_export($updatedParties, true) . "];";

        file_put_contents($configPath, $configData);

        Artisan::call('config:clear');
    }

    public function party_list(Request $request)
    {
        if ($request->ajax()) {
            $data = DB::table('party as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->select('p.srn', 'u.user_name', 'p.party_name', 'p.chat_id', 'p.whatsapp_chat_id', 'p.ac_number', 'p.details', 'p.email', 'p.whatsapp_no')
                ->get();
            return Datatables::of($data)
                ->editColumn('chat_id', function ($row) {
                    if ($row->chat_id) {
                        return $row->chat_id;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addChatId(' . $row->srn . ')">Add</button>';
                })
                ->editColumn('whatsapp_chat_id', function ($row) {
                    if ($row->whatsapp_chat_id) {
                        return $row->whatsapp_chat_id;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addWhatsAppChatId(' . $row->srn . ')">Add</button>';
                })
                ->editColumn('email', function ($row) {
                    if ($row->email) {
                        return $row->email;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addEmail(' . $row->srn . ')">Add</button>';
                })
                ->editColumn('whatsapp_no', function ($row) {
                    if ($row->whatsapp_no) {
                        return $row->whatsapp_no;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addWhatsAppNo(' . $row->srn . ')">Add</button>';
                })
                ->addColumn('action', function ($row) {
                    $buttons = '<button class="btn btn-sm btn-primary" onclick="editParty(' . $row->srn . ')" title="Edit-Party"><i class="fas fa-edit"></i></button>';
                    $buttons .= ' <button class="btn btn-sm btn-info" onclick="viewUpdateLog(' . $row->srn . ')" title="View Update Log"><i class="fas fa-eye"></i></button>';
                    return $buttons;
                })
                ->addIndexColumn()
                ->rawColumns(['chat_id', 'whatsapp_chat_id', 'email', 'whatsapp_no', 'action'])
                ->make(true);
        }
        $data['title'] = 'party_list';
        return view('Admin.Master.party_list', $data);
    }

    // public function updateParty(Request $request)
    // {
    //     $rules = [
    //         'party_name' => 'required',
    //         'details' => 'required',
    //     ];

    //     $validator = Validator::make($request->all(), $rules);
    //     if ($validator->fails()) {
    //         return response()->json(['error' => $validator->errors()->toArray()]);
    //     }

    //     $currentParty = DB::table('party')->where('srn', $request->party_id)->first();

    //     if (!$currentParty) {
    //         return response()->json(['st' => 'error', 'msg' => 'Party not found']);
    //     }


    //     // if (empty($currentParty->detail)) {
    //     //     DB::table('party')
    //     //         ->where('srn', $request->party_id)
    //     //         ->update(['details' => $request->details]);
    //     // }

    //     $partyNameChanged = $currentParty->party_name !== $request->party_name;
    //     $detailsChanged = $currentParty->details !== $request->details;
    //     $anyDataChanged = $partyNameChanged || $detailsChanged;

    //     $updateData = [
    //         'party_name' => $request->party_name,
    //         'updated_at' => now(),
    //     ];

    //     // Only update details if it's not empty or null
    //     if (!empty($request->details)) {
    //         $updateData['details'] = $request->details;
    //     }

    //     if ($anyDataChanged) {
    //         $existingLog = $currentParty->update_log ? json_decode($currentParty->update_log, true) : [];
    //         $logNumber = count($existingLog) + 1;

    //         $previousData = [];
    //         if ($partyNameChanged) {
    //             $previousData['party_name'] = $currentParty->party_name;
    //         }
    //         if ($detailsChanged) {
    //             $previousData['details'] = $currentParty->details ?: $request->details;
    //         }

    //         $newLogEntry = [
    //             'log_number' => $logNumber,
    //             'updated_by_id' => Auth::user()->id,
    //             'updated_by_name' => Auth::user()->user_name,
    //             'updated_at' => now()->setTimezone('Asia/Dubai')->format('Y-m-d H:i:s'),
    //             'previous_data' => $previousData
    //         ];

    //         $existingLog[] = $newLogEntry;
    //         $updateData['update_log'] = json_encode($existingLog);
    //     }

    //     $update = DB::table('party')->where('srn', $request->party_id)->update($updateData);

    //     if ($update) {
    //         $message = $anyDataChanged ? 'Party Updated Successfully' : 'Nothing was changed';
    //         return response()->json(['st' => 'success', 'msg' => $message]);
    //     } else {
    //         return response()->json(['st' => 'error', 'msg' => 'Failed to update']);
    //     }
    // }
    public function updateParty(Request $request)
    {
        $rules = [
            'party_name' => 'required',
            'details' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }

        $currentParty = DB::table('party')->where('srn', $request->party_id)->first();

        if (!$currentParty) {
            return response()->json(['st' => 'error', 'msg' => 'Party not found']);
        }

        $partyNameChanged = $currentParty->party_name !== $request->party_name;
        $detailsChanged = $currentParty->details !== $request->details;
        $anyDataChanged = $partyNameChanged || $detailsChanged;

        $updateData = [
            'party_name' => $request->party_name,
            'updated_at' => now(),
        ];

        // Only update details if it's not empty or null
        if (!empty($request->details)) {
            $updateData['details'] = $request->details;
        }

        if ($anyDataChanged) {
            $existingLog = $currentParty->update_log ? json_decode($currentParty->update_log, true) : [];
            $logNumber = count($existingLog) + 1;

            $previousData = [];
            $updatedData = [];

            if ($partyNameChanged) {
                $previousData['party_name'] = $currentParty->party_name;
                $updatedData['party_name'] = $request->party_name;
            }
            if ($detailsChanged) {
                $previousData['details'] = $currentParty->details ?: $request->details;
                $updatedData['details'] = $request->details;
            }

            $newLogEntry = [
                'log_number' => $logNumber,
                'updated_by_id' => Auth::user()->id,
                'updated_by_name' => Auth::user()->user_name,
                'updated_at' => now()->setTimezone('Asia/Dubai')->format('Y-m-d H:i:s'),
                'previous_data' => $previousData,
                'updated_data' => $updatedData
            ];

            $existingLog[] = $newLogEntry;
            $updateData['update_log'] = json_encode($existingLog);
        }

        $update = DB::table('party')->where('srn', $request->party_id)->update($updateData);

        if ($update) {
            $message = $anyDataChanged ? 'Party Updated Successfully' : 'Nothing was changed';
            return response()->json(['st' => 'success', 'msg' => $message]);
        } else {
            return response()->json(['st' => 'error', 'msg' => 'Failed to update']);
        }
    }



    public function getParty(Request $request)
    {
        $party = DB::table('party')->where('srn', $request->party_id)->first();

        if ($party) {
            $response = ['st' => 'success', 'data' => $party];

            if ($request->get_update_log) {
                $updateLog = $party->update_log ? json_decode($party->update_log, true) : [];
                $updateLog = array_reverse($updateLog);
                $response['update_log'] = $updateLog;
            }

            return response()->json($response);
        }

        return response()->json(['st' => 'error', 'msg' => 'Party not found']);
    }


    public function groupIndex(Request $request)
    {
        if ($request->ajax()) {
            $data = DB::table('groups as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->select('p.id', 'u.user_name', 'p.group_name', 'p.chat_id', 'p.whatsapp_chat_id',)
                ->get();
            return Datatables::of($data)
                ->editColumn('group_name', function ($row) {
                    $safeGroupName = e($row->group_name);
                    return '<a href="javascript:void(0)" onclick="openGroupParties(' . $row->id . ', \'' . $safeGroupName . '\')">' . $safeGroupName . '</a>';
                })
                ->editColumn('chat_id', function ($row) {
                    if ($row->chat_id) {
                        return $row->chat_id;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addChatId(' . $row->id . ')">Add</button>';
                })
                ->editColumn('whatsapp_chat_id', function ($row) {
                    if ($row->whatsapp_chat_id) {
                        return $row->whatsapp_chat_id;
                    }
                    return '<button class="btn btn-sm btn-primary add-chat-btn"onclick="addWhatsAppChatId(' . $row->id . ')">Add</button>';
                })
                ->addIndexColumn()
                ->rawColumns(['group_name', 'chat_id', 'whatsapp_chat_id'])
                ->make(true);
        }
        $data['title'] = 'group_list';
        return view('Admin.Master.group_list', $data);
    }

    public function addChatId(Request $request)
    {
        $rules = array(
            'chat_id' => 'required',
        );
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $table = $request->input('table', 'party');
            $data = [
                'chat_id' => $request->chat_id,
                'timest' => now(),
            ];
            // $update = DB::table('party')->where('srn', $request->party_id)->update($data);

            $whereColumn = $table === 'party' ? 'srn' : 'id';
            $update = DB::table($table)->where($whereColumn, $request->party_id)->update($data);

            if ($update) {
                return response()->json(['st' => 'success', 'msg' => 'Chat Id Added']);
            } else {
                return response()->json(['st' => 'error', 'msg' => 'Failed to add']);
            }
        }
    }

    public function addWPChatId(Request $request)
    {
        $rules = array(
            'whatsapp_chat_id' => 'required',
        );
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $table = $request->input('table', 'party');
            $data = [
                'whatsapp_chat_id' => $request->whatsapp_chat_id,
                'timest' => now(),
            ];
            // $update = DB::table('party')->where('srn', $request->party_id)->update($data);
            $whereColumn = $table === 'party' ? 'srn' : 'id';
            $update = DB::table($table)->where($whereColumn, $request->party_id)->update($data);
            if ($update) {
                return response()->json(['st' => 'success', 'msg' => 'Whatsapp chat Id Added']);
            } else {
                return response()->json(['st' => 'error', 'msg' => 'Failed to add']);
            }
        }
    }

    // public function addEmail(Request $request)
    // {
    //     $table = $request->input('table', 'party');
    //     $partyId = $request->input('party_id');
    //     $whereColumn = $table === 'party' ? 'srn' : 'id';

    //     $rules = [
    //         'email' => [
    //             'required',
    //             'email',
    //             Rule::unique($table, 'email')->ignore($partyId, $whereColumn),
    //         ],
    //     ];

    //     $validator = Validator::make($request->all(), $rules);

    //     if ($validator->fails()) {
    //         return response()->json(['error' => $validator->errors()->toArray()]);
    //     }

    //     $email = $request->email;

    //     $data = [
    //         'email' => $email,
    //         'timest' => now(),
    //     ];

    //     $update = DB::table($table)->where($whereColumn, $partyId)->update($data);

    //     if ($update) {
    //         try {
    //             $token = Str::random(60);
    //             DB::table('password_resets')->updateOrInsert(
    //                 ['email' => $email],
    //                 ['token' => $token, 'created_at' => now()]
    //             );

    //             Config::set('mail.mailers.smtp', [
    //                 'transport'  => 'smtp',
    //                 'host'       => env('SMTP_ACC_1_MAIL_HOST'),
    //                 'port'       => env('SMTP_ACC_1_MAIL_PORT'),
    //                 'encryption' => env('SMTP_ACC_1_MAIL_ENCRYPTION', 'tls'),
    //                 'username'   => env('SMTP_ACC_1_MAIL_USERNAME'),
    //                 'password'   => env('SMTP_ACC_1_MAIL_PASSWORD'),
    //                 'timeout'    => null,
    //                 'auth_mode'  => null,
    //             ]);

    //             Config::set('mail.from.address', env('SMTP_ACC_1_MAIL_FROM_ADDRESS'));
    //             Config::set('mail.from.name', env('SMTP_ACC_1_MAIL_FROM_NAME', 'Your App'));
    //             Config::set('mail.default', 'smtp');

    //             Mail::to($email)->send(new EmailAddedConfirmation($email, $token));
    //         } catch (\Exception $e) {
    //             \Log::error("Email send failed: " . $e->getMessage());
    //         }

    //         return response()->json(['st' => 'success', 'msg' => 'Party email added and confirmation sent']);
    //     } else {
    //         return response()->json(['st' => 'error', 'msg' => 'Failed to add']);
    //     }
    // }
    public function addEmail(Request $request)
    {
        $table = $request->input('table', 'party');
        $partyId = $request->input('party_id');
        $whereColumn = $table === 'party' ? 'srn' : 'id';

        // 🧩 Validation
        $rules = [
            'email' => [
                'required',
                'email',
                Rule::unique($table, 'email')->ignore($partyId, $whereColumn),
            ],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }

        $email = $request->email;

        // 🧩 Update the email in DB
        $data = [
            'email' => $email,
            'timest' => now(),
        ];

        $update = DB::table($table)->where($whereColumn, $partyId)->update($data);

        if (!$update) {
            return response()->json(['st' => 'error', 'msg' => 'Failed to add email']);
        }

        try {
            // 🧩 Create reset token
            $token = Str::random(60);
            DB::table('portal_password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => $token, 'created_at' => Carbon::now()]
            );

            $smtp = config('services.book_mail');

            Config::set('mail.mailers.smtp', [
                'transport'  => 'smtp',
                'host'       => $smtp['host'],
                'port'       => $smtp['port'],
                'encryption' => $smtp['encryption'] ?? 'tls',
                'username'   => $smtp['username'],
                'password'   => $smtp['password'],
                'timeout'    => null,
                'auth_mode'  => null,
            ]);

            Config::set('mail.from.address', $smtp['from']['address']);
            Config::set('mail.from.name', $smtp['from']['name']);
            Config::set('mail.default', 'smtp');

            // 🧩 Send email
            Mail::to($email)->send(new EmailAddedConfirmation($email, $token));

            return response()->json([
                'st' => 'success',
                'msg' => 'Party email added and confirmation sent successfully',
            ]);
        } catch (\Exception $e) {
            \Log::error("Email send failed: " . $e->getMessage());
            return response()->json(['st' => 'error', 'msg' => 'Email sending failed']);
        }
    }

    // public function showForm(Request $request)
    // {
    //     $token = $request->query('token');

    //     $reset = DB::table('password_resets')
    //         ->where('token', $token)
    //         ->first();

    //     if (!$reset) {
    //         abort(404, 'Invalid or expired token.');
    //     }

    //     return view('emails.set_password', ['token' => $token]);
    // }

    // public function savePassword(Request $request)
    // {
    //     $request->validate([
    //         'token' => 'required',
    //         'password' => 'required|confirmed',
    //     ]);

    //     $reset = DB::table('password_resets')
    //         ->where('token', $request->token)
    //         ->first();

    //     if (!$reset) {
    //         return back()->withErrors(['token' => 'Invalid or expired token.']);
    //     }

    //     DB::table('party')->where('email', $reset->email)->update([
    //         'password' => bcrypt($request->password)
    //     ]);

    //     DB::table('password_resets')->where('email', $reset->email)->delete();

    //     return response()->json(['status' => 'true', 'message' => 'Password updated successfully.']);
    // }

    public function addWpNo(Request $request)
    {
        $table = $request->input('table', 'party');
        $partyId = $request->input('party_id');
        $whereColumn = $table === 'party' ? 'srn' : 'id';

        $rules = [
            'whatsapp_no' => [
                'required',
                'regex:/^\+\d{1,3}\d{7,15}$/',
                Rule::unique($table, 'whatsapp_no')->ignore($partyId, $whereColumn),
            ],
        ];

        $messages = [
            'whatsapp_no.required' => 'WhatsApp number is required.',
            'whatsapp_no.regex' => 'Please add country code before the number (e.g., +91XXXXXXXXXX).',
            'whatsapp_no.unique' => 'This WhatsApp number is already in use.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }

        $table = $request->input('table', 'party');
        $data = [
            'whatsapp_no' => $request->whatsapp_no,
            'timest' => now(),
        ];

        $whereColumn = $table === 'party' ? 'srn' : 'id';
        $update = DB::table($table)->where($whereColumn, $request->party_id)->update($data);
        if ($update) {
            $party = DB::table($table)->where($whereColumn, $partyId)->first();
            $chatId = $party->whatsapp_chat_id
                ?: (!empty($party->whatsapp_no) ? ltrim($party->whatsapp_no, '+') . '@c.us' : null);

            if (!empty($chatId)) {
                // $otp = rand(1000, 9999);
                // $instanceId = $this->getDynamicInstanceId($chatId) ?: env('WHATSAPP_INSTANCE_ID');
                $instanceId = $this->getDynamicInstanceId($chatId) ?: config("services.whatsapp.api_instance_1.instance_id_1");
                $message = "Your WhatsApp number has been linked successfully.";
                $this->whatsappService->sendMessage(
                    $chatId,
                    $message,
                    false,
                    $chatId,
                    null,
                    $instanceId
                );
            }

            return response()->json(['st' => 'success', 'msg' => 'Whatsapp Chat ID added & confirmation sent']);
        }
        return response()->json(['st' => 'error', 'msg' => 'Failed to add']);
    }

    public function add_group(Request $req)
    {
        $rules = array(
            'group_name' => 'required',
        );
        $validator = Validator::make($req->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $data = array(
                'timest' => date('Y-m-d H:i:s'),
                'user_id' => Auth::User()->id,
                'group_name' => $req->group_name,
            );

            if (!empty($data)) {
                $insert = DB::table('groups')->insert($data);
            }
            if ($insert) {
                return response()->json(['st' => 'success', 'msg' => 'Group Added',]);
            } else {
                return response()->json(['st' => 'success', 'msg' => 'Failed to add',]);
            }
        }
    }

    public function getGroups(Request $request)
    {
        $search = $request->searchTerm;
        if ($search == '') {
            $builder = DB::table('groups');
            $builder->select('id', 'group_name');
            $groups = $builder->get();
        } else {
            $builder = DB::table('groups');
            $builder->select('id', 'group_name');
            $builder->where('group_name', 'like', '%' . $search . '%');
            $builder->limit(10);
            $groups = $builder->get();
        }

        $response = array();
        foreach ($groups as $group) {
            $response[] = array(
                "id" => $group->id,
                "text" => $group->group_name
            );
        }
        return response()->json($response);
    }

    public function group_wise_data(Request $request)
    {
        $stringtable = config('global.transction_type_list');
        $data_builder = DB::table('party as p');
        $data_builder->join('users as u', 'u.id', '=', 'p.user_id');
        $data_builder->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details', 'p.group_id');

        if ($request->single_party == "single_party" && !empty($request->srn)) {
            $data_builder->where('srn', $request->srn);
        }

        $partyarray = $data_builder->get();

        $pendingAdjustments = [];
        $pendingRows = DB::table('pending_transactions as p')
            ->select('p.dr_party', 'p.cr_party', 'p.tr_amount', 'p.currency')
            ->where('p.status', 'pending')
            ->get();
        foreach ($pendingRows as $p) {
            $currencyKey = strtolower($p->currency);
            $pendingAdjustments[$p->dr_party][$currencyKey] = ($pendingAdjustments[$p->dr_party][$currencyKey] ?? 0) - (float)$p->tr_amount;
            $pendingAdjustments[$p->cr_party][$currencyKey] = ($pendingAdjustments[$p->cr_party][$currencyKey] ?? 0) + (float)$p->tr_amount;
        }
        $grouped_transactions = [];

        foreach ($partyarray as $party) {
            $group_id = $party->group_id;
            $result = [
                'srn' => $party->srn,
                'party_name' => $party->party_name,
                'group_id' => $party->group_id
            ];

            $all_zero = true; // Flag to check if all currencies are zero

            foreach ($stringtable as $table_type) {
                $data_Qbuilder = DB::table("transaction_$table_type");
                $data_Qbuilder->orderBy('srn', 'DESC');
                $data_Qbuilder->where(function ($query) use ($party) {
                    $query->where('dr_party', $party->srn)
                        ->orWhere('cr_party', $party->srn);
                });
                $trans = $data_Qbuilder->first();

                if (empty($trans)) {
                    $baseAmount = 0;
                } else {
                    if ($trans->dr_party == $party->srn) {
                        $baseAmount = $trans->dr_party_balance;
                    } elseif ($trans->cr_party == $party->srn) {
                        $baseAmount = $trans->cr_party_balance;
                    } else {
                        $baseAmount = 0;
                    }
                }

                $adj = $pendingAdjustments[$party->srn][$table_type] ?? 0;
                $result[$table_type . '_amount'] = $baseAmount + $adj;

                if ($result[$table_type . '_amount'] != 0) {
                    $all_zero = false;
                }
            }

            if ($request->hide_zero == 'true') {
                if (!$all_zero) {
                    $grouped_transactions[$group_id][] = $result;
                }
            } else {
                $grouped_transactions[$group_id][] = $result;
            }
        }

        // Group Totals Calculation
        $group_totals = [];
        foreach ($grouped_transactions as $group_id => &$transactions) {
            $group_name = DB::table('groups')->where('id', $group_id)->value('group_name') ?? 'Default';

            $totals = [];
            foreach ($stringtable as $table_type) {
                $totals[$table_type . '_total'] = 0;
            }

            foreach ($transactions as &$transaction) {
                foreach ($stringtable as $table_type) {
                    $totals[$table_type . '_total'] += $transaction[$table_type . '_amount'];
                }
            }

            // Add totals and group name inside
            foreach ($totals as $currency => $amount) {
                $transactions[$currency] = $amount;
            }
            $transactions['group_name'] = $group_name;
        }

        $data['title'] = "party_report";
        return view('Admin.Master.group_wise_party_report', $data, compact('grouped_transactions'));
    }


    public function add_party(Request $req)
    {
        $rules = array(
            'party_name' => 'required',
            'party_details' => 'required',
        );
        $validator = Validator::make($req->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $party_builder = DB::table("party");
            $party_builder->select('ac_number');
            $party_builder->orderBy('srn', 'DESC');
            $party_ac_number = $party_builder->first();

            if (empty($party_ac_number)) {
                $ac_number = 100;
            } else {
                $ac_number = $party_ac_number->ac_number + 1;
            }
            $data = array(
                'timest' => date('Y-m-d H:i:s'),
                'user_id' => Auth::User()->id,
                'party_name' => $req->party_name,
                'ac_number' => $ac_number,
                'details' => $req->party_details,
                'group_id' => $req->group_id ? $req->group_id : 0,
            );
            if (!empty($data)) {
                $insert = DB::table('party')->insert($data);
            }
            if ($insert) {
                return response()->json(['st' => 'success', 'msg' => 'Party Added',]);
            } else {
                return response()->json(['st' => 'success', 'msg' => 'Failed to add',]);
            }
        }
    }

    public function getGroupParties(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer'
        ]);

        $groupId = (int) $request->input('group_id');
        $parties = DB::table('party')
            ->select('srn', 'party_name')
            ->where('group_id', $groupId)
            ->get();

        return response()->json(['st' => 'success', 'data' => $parties]);
    }

    public function addQuickPartyToGroup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'group_id' => 'required|integer',
            'party_name' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }

        $party_builder = DB::table('party');
        $party_builder->select('ac_number');
        $party_builder->orderBy('srn', 'DESC');
        $party_ac_number = $party_builder->first();

        $ac_number = empty($party_ac_number) ? 100 : ($party_ac_number->ac_number + 1);

        $data = [
            'timest' => date('Y-m-d H:i:s'),
            'user_id' => Auth::User()->id,
            'party_name' => $request->party_name,
            'ac_number' => $ac_number,
            'details' => $request->input('party_details', ''),
            'group_id' => (int) $request->group_id,
        ];

        $insert = DB::table('party')->insert($data);
        if ($insert) {
            return response()->json(['st' => 'success', 'msg' => 'Party Added']);
        }
        return response()->json(['st' => 'error', 'msg' => 'Failed to add']);
    }

    public function transaction(Request $request, $type)
    {
        if (Schema::hasTable("transaction_$type")) {
            if ($request->ajax()) {
                $data = DB::table("transaction_$type as t")
                    ->join('users as u', 'u.id', '=', 't.user_id')
                    ->join('party as pd', 'pd.srn', '=', 't.dr_party')
                    ->join('party as pc', 'pc.srn', '=', 't.cr_party')
                    ->select(
                        't.srn',
                        't.srn as srn_no',
                        't.timest',
                        'pd.party_name as dr_party',
                        'pc.party_name as cr_party',
                        'u.user_name',
                        't.amount',
                        't.note',
                        't.dr_party_balance',
                        't.cr_party_balance',
                        't.info',
                        't.map',
                        't.attachment',
                        't.long_note'
                    )
                    // ->where('t.status', 'success')
                    // ->orWhereNull('t.status')
                    ->orderBY('srn', 'desc')
                    ->get();

                $data = $data->map(function ($item) use ($type) {
                    if ($item->attachment) {
                        $item->attachment_url = route('transaction.view.attachment', [Crypt::encrypt($item->srn), 'type' => $type]);
                    } else {
                        $item->attachment_url = null;
                    }
                    return $item;
                });

                $currentDateTime = Carbon::now();
                $last15Minutes = $currentDateTime->subMinutes(60);
                $lastSrn = DB::table("transaction_$type")->max('srn') ?? 0;
                return Datatables::of($data)
                    ->filter(function ($instance) use ($request) {

                        if ($request->has('search') && !empty($request->search['value'])) {

                            $search = strtolower($request->search['value']);

                            $instance->collection = $instance->collection->filter(function ($row) use ($search) {

                                // Convert row to array ALWAYS
                                $r = (array) $row;

                                // Convert original timest → dd-mm-YYYY for search
                                $formattedDate = date("d-m-Y", strtotime($r['timest']));

                                return str_contains(strtolower($r['srn']), $search)
                                    || str_contains(strtolower($r['dr_party']), $search)
                                    || str_contains(strtolower($r['cr_party']), $search)
                                    || str_contains(strtolower($r['note']), $search)
                                    || str_contains(strtolower($r['amount']), $search)
                                    || str_contains(strtolower((string) $r['dr_party_balance']), $search)
                                    || str_contains(strtolower((string) $r['cr_party_balance']), $search)
                                    || str_contains(strtolower($formattedDate), $search);   // <-- DATE SEARCH ADDED
                            });
                        }
                    })


                    ->addIndexColumn()
                    ->editColumn('timest', function ($row) {
                        $date = date("d-m-Y", strtotime($row->timest));
                        return $date;
                    })
                    ->editColumn('srn', function ($row) use ($lastSrn, $type, $last15Minutes) {
                        $timest = Carbon::parse($row->timest);
                        $isEditable = $timest->greaterThan($last15Minutes);
                        if ($isEditable && $row->srn === $lastSrn) {
                            return '<span style="color: red; cursor: pointer;" onclick="delete_entry(this)" data-srn="' . $row->srn . '" data-table_name="' . $type . '" data-info="' . $row->info . '" data-map="' . $row->map . '">' . $row->srn . '</span>';
                        }
                        return $row->srn;
                    })
                    ->rawColumns(['srn'])
                    ->with(['lastSrn' => $lastSrn])
                    ->make(true);
            }
            $data['title'] = 'transaction_' . $type;
            $data['type'] = $type;
            return view('Admin.Master.transaction', $data);
        } else {
            return abort(404);
        }
    }


    // public function submit_transaction(Request $req)
    // {
    //     $excludeAttachment = $req->exclude_attachment ?? 0;
    //     $rules = array(
    //         'dr_party' => 'required',
    //         'cr_party' => 'required',
    //         'tras_amount' => 'required|numeric',
    //         // 'note' => 'required',
    //         'type' => 'required',
    //     );
    //     $validator = Validator::make($req->all(), $rules);
    //     if ($validator->fails()) {
    //         return response()->json(['error' => $validator->errors()->toArray()]);
    //     } else {
    //         $drRemain = round($req->dr_amount) - round($req->tras_amount);
    //         $crRemain = round($req->cr_amount) + round($req->tras_amount);
    //         $type = $req->type;
    //         $drid = $req->dr_party;
    //         $crid = $req->cr_party;
    //         $amount = $req->tras_amount;
    //         $stringtable = "transaction_$type";

    //         $recentTransaction = DB::table($stringtable)
    //             ->where(function ($query) use ($drid, $crid) {
    //                 $query->where('dr_party', $drid)->where('cr_party', $crid)
    //                     ->orWhere('dr_party', $crid)->where('cr_party', $drid);
    //             })
    //             // ->where('user_id',Auth::User()->id)
    //             ->where('amount', $amount)
    //             ->where('timest', '>=', now()->subMinutes(10))
    //             ->first();

    //         if ($recentTransaction) {
    //             $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
    //             if ($timePassed < 10) {
    //                 $timeRemaining = 10 + $timePassed;
    //                 $timeRemaining = number_format($timeRemaining, 2);
    //                 return response()->json([
    //                     'st' => 'failed',
    //                     'msg' => "Please wait for $timeRemaining minutes before sending another same transaction."
    //                 ]);
    //             }
    //         }
    //         $fileUrl = null;
    //         $customFileName = null;
    //         // if ($req->hasFile('attachment')) {
    //         //     $file = $req->file('attachment');
    //         //     $extension = $file->getClientOriginalExtension();
    //         //     $customFileName = $req->customFieldName . '.' . $extension;
    //         //     $file->storeAs('public/attachments', $customFileName);
    //         //     $storedFileName = 'attachments/' . $customFileName;
    //         //     $fileUrl = asset(Storage::url($storedFileName));
    //         // }
    //         if ($req->hasFile('attachment')) {
    //             $file = $req->file('attachment');
    //             $extension = $file->getClientOriginalExtension();
    //             $customFileName = $req->customFieldName . '.' . $extension;
    //             $storedFileName = 'transaction/' . $customFileName;
    //             Storage::disk('s3')->put($storedFileName, file_get_contents($file), 'private');
    //             // $fileUrl = Storage::disk('s3')->url($storedFileName);
    //             $fileUrl = Storage::disk('s3')->temporaryUrl($storedFileName, now()->addMinutes(10));
    //         }
    //         $longNotes = '';

    //         if ($req->note) {
    //             $longNotes = $req->note . ' [' . date('Y-m-d H:i:s') . ']';
    //         }

    //         $data = [
    //             'timest' => date('Y-m-d H:i:s'),
    //             'user_id' => Auth::User()->id,
    //             'dr_party' => $req->dr_party,
    //             'cr_party' => $req->cr_party,
    //             'amount' => $req->tras_amount,
    //             'note' => $req->description ?? '',
    //             'dr_party_balance' => $drRemain,
    //             'cr_party_balance' => $crRemain,
    //             'info' => @$req->trans_type == 'commission' ? 5 : 0,
    //             'attachment' => $storedFileName ?? '',
    //             'long_note' => $longNotes,
    //             // 'status' => "pending"
    //         ];

    //         $drdata = $this->checkAmount($type, $drid);
    //         $crdata = $this->checkAmount($type, $crid);
    //         if ($req->dr_amount == $drdata && $req->cr_amount == $crdata) {
    //             $insertID = DB::table($stringtable)->insertGetId($data);
    //             $retrivedata = DB::table("transaction_$type as t")
    //                 ->join('users as u', 'u.id', '=', 't.user_id')
    //                 ->join('party as pd', 'pd.srn', '=', 't.dr_party')
    //                 ->join('party as pc', 'pc.srn', '=', 't.cr_party')
    //                 ->select('t.srn', 'pd.party_name as dr_party', 'pc.party_name as cr_party', 'u.user_name')
    //                 ->where('t.srn', $insertID)
    //                 ->first();
    //             $receipt = array(
    //                 'srn' => (strtoupper($type) . '_' . strval($insertID)),
    //                 'date' => date('d-m-Y'),
    //                 'dr_party' => $retrivedata->dr_party,
    //                 'cr_party' => $retrivedata->cr_party,
    //                 'note' => $req->note,
    //                 'amount' => $req->tras_amount,
    //                 'user' => Auth::User()->user_name,
    //                 'type' => $type,
    //                 'description' => $req->description
    //             );
    //             $msg = ['st' => 'success', 'msg' => $receipt];
    //             //below code is worked for send msg in telegram bot in live domain
    //             //not worked in local domain
    //             //start code
    //             $date  = date('d-m-Y');
    //             $srn = "{$type}_{$insertID}";
    //             $responseMessage =
    //                 "Date: *$date*\n" .
    //                 "Type: *$type*\n";

    //             if (!empty($srn)) {
    //                 $responseMessage .= "Srn: *$srn*\n";
    //             }

    //             $dr_chatData = DB::table('party')->where('srn', $req->dr_party)->first();
    //             $cr_chatData = DB::table('party')->where('srn', $req->cr_party)->first();
    //             $dr_chatId = $dr_chatData->chat_id;
    //             $cr_chatId = $cr_chatData->chat_id;
    //             $dr_accNo = $dr_chatData->ac_number;
    //             $cr_accNo = $cr_chatData->ac_number;

    //             $responseMessage .=
    //                 "Debit Party: *$dr_accNo*\n" .
    //                 "Credit Party: *$cr_accNo*\n" .
    //                 "Amount: *$req->tras_amount*\n" .
    //                 "Description: *$req->description*\n";
    //             // "Note: *$req->note*";
    //             $dr_chatId = DB::table('party')->where('srn', $req->dr_party)->value('chat_id');
    //             $cr_chatId = DB::table('party')->where('srn', $req->cr_party)->value('chat_id');
    //             $drwp_chatId = DB::table('party')->where('srn', $req->dr_party)->value('whatsapp_chat_id');
    //             $crwp_chatId = DB::table('party')->where('srn', $req->cr_party)->value('whatsapp_chat_id');

    //             if (env('TELEGRAM_ENABLED') == 1) {
    //                 if ($excludeAttachment == 1) {
    //                     $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
    //                     $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
    //                 } else {
    //                     $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1');
    //                     $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1');
    //                 }
    //             }

    //             if (env('WHATSAPP_ENABLED') == 1) {
    //                 $drInstanceId = $this->getDynamicInstanceId($drwp_chatId);
    //                 $crInstanceId = $this->getDynamicInstanceId($crwp_chatId);

    //                 $this->whatsappService->sendMessage(
    //                     $drwp_chatId,
    //                     "Debit Notification:\n" . $responseMessage,
    //                     false,
    //                     $drwp_chatId,
    //                     null,
    //                     $drInstanceId
    //                 );
    //                 if (!$excludeAttachment && $req->hasFile('attachment')) {
    //                     $this->whatsappService->sendFile($drwp_chatId, $fileUrl, $customFileName, 'Attachment', $drInstanceId);
    //                 }

    //                 $this->whatsappService->sendMessage(
    //                     $crwp_chatId,
    //                     "Credit Notification:\n" . $responseMessage,
    //                     false,
    //                     $crwp_chatId,
    //                     null,
    //                     $crInstanceId,
    //                 );
    //                 if (!$excludeAttachment && $req->hasFile('attachment')) {
    //                     $this->whatsappService->sendFile($crwp_chatId, $fileUrl, $customFileName, 'Attachment', $crInstanceId);
    //                 }
    //             }
    //         } else {
    //             $msg = ['st' => 'failed', 'msg' => 'Something went wrong Please try again later!'];
    //         }
    //     }
    //     return response()->json($msg);
    // }

    public function submit_transaction(Request $req)
    {
        $excludeAttachment = $req->exclude_attachment ?? 0;
        $rules = array(
            'dr_party' => 'required',
            'cr_party' => 'required',
            'tras_amount' => 'required|numeric',
            // 'note' => 'required',
            'type' => 'required',
        );
        $validator = Validator::make($req->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $drRemain = round($req->dr_amount) - round($req->tras_amount);
            $crRemain = round($req->cr_amount) + round($req->tras_amount);
            $type = $req->type;
            $drid = $req->dr_party;
            $crid = $req->cr_party;
            $amount = $req->tras_amount;
            $stringtable = "transaction_$type";

            $recentTransaction = DB::table($stringtable)
                ->where(function ($query) use ($drid, $crid) {
                    $query->where('dr_party', $drid)->where('cr_party', $crid)
                        ->orWhere('dr_party', $crid)->where('cr_party', $drid);
                })
                // ->where('user_id',Auth::User()->id)
                ->where('amount', $amount)
                ->where('timest', '>=', now()->subMinutes(10))
                ->first();

            if ($recentTransaction) {
                $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
                if ($timePassed < 10) {
                    $timeRemaining = 10 + $timePassed;
                    $timeRemaining = number_format($timeRemaining, 2);
                    return response()->json([
                        'st' => 'failed',
                        'msg' => "Please wait for $timeRemaining minutes before sending another same transaction."
                    ]);
                }
            }
            $fileUrl = null;
            $customFileName = null;
            // if ($req->hasFile('attachment')) {
            //     $file = $req->file('attachment');
            //     $extension = $file->getClientOriginalExtension();
            //     $customFileName = $req->customFieldName . '.' . $extension;
            //     $file->storeAs('public/attachments', $customFileName);
            //     $storedFileName = 'attachments/' . $customFileName;
            //     $fileUrl = asset(Storage::url($storedFileName));
            // }
            if ($req->hasFile('attachment')) {
                $file = $req->file('attachment');
                $extension = $file->getClientOriginalExtension();
                $customFileName = $req->customFieldName . '.' . $extension;
                $storedFileName = 'transaction/' . $customFileName;
                Storage::disk('s3')->put($storedFileName, file_get_contents($file), 'private');
                // $fileUrl = Storage::disk('s3')->url($storedFileName);
                $fileUrl = Storage::disk('s3')->temporaryUrl($storedFileName, now()->addMinutes(10));
            }
            $longNotes = '';

            if ($req->note) {
                $longNotes = $req->note . ' [' . date('Y-m-d H:i:s') . ']';
            }

            $data = [
                'timest' => date('Y-m-d H:i:s'),
                'user_id' => Auth::User()->id,
                'dr_party' => $req->dr_party,
                'cr_party' => $req->cr_party,
                'amount' => $req->tras_amount,
                'note' => $req->description ?? '',
                'dr_party_balance' => $drRemain,
                'cr_party_balance' => $crRemain,
                'info' => @$req->trans_type == 'commission' ? 5 : 0,
                'attachment' => $storedFileName ?? '',
                'long_note' => $longNotes,
                // 'status' => "pending"
            ];

            $drdata = $this->checkAmount($type, $drid);
            $crdata = $this->checkAmount($type, $crid);
            if ($req->dr_amount == $drdata && $req->cr_amount == $crdata) {
                $isCommission = ($req->trans_type ?? '') === 'commission';
                $includeAttachment = $req->exclude_attachment ?? 0;

                if ($isCommission) {
                    $insertID = DB::table($stringtable)->insertGetId($data);
                    // \Log::info("callllll");
                    $retrivedata = DB::table("transaction_$type as t")
                        ->join('users as u', 'u.id', '=', 't.user_id')
                        ->join('party as pd', 'pd.srn', '=', 't.dr_party')
                        ->join('party as pc', 'pc.srn', '=', 't.cr_party')
                        ->select('t.srn', 'pd.party_name as dr_party', 'pc.party_name as cr_party', 'u.user_name')
                        ->where('t.srn', $insertID)
                        ->first();
                } else {
                    // \Log::info("else pen");
                    $pendingTransaction = PendingTransaction::create([
                        'user_id'       => Auth::user()->id,
                        'dr_party'      => $req->dr_party,
                        'cr_party'      => $req->cr_party,
                        'currency' => strtoupper($type),
                        'tr_amount'     => $req->tras_amount,
                        'status'        => 'pending',
                        'note'          => $req->description ?? '',
                        'long_note'     => $longNotes ?? '',
                        'attachment'    => $storedFileName ?? null,
                        'timest'        => now(),
                        'include_attachment' => $includeAttachment,
                    ]);

                    $insertID =  $pendingTransaction->id;

                    $retrivedata = DB::table('pending_transactions as p')
                        ->join('users as u', 'u.id', '=', 'p.user_id')
                        ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
                        ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
                        ->select(
                            'p.id as srn',
                            'pd.party_name as dr_party',
                            'pc.party_name as cr_party',
                            'u.user_name'
                        )
                        ->where('p.id', $insertID)
                        ->first();
                }

                // $insertID = DB::table($stringtable)->insertGetId($data);

                // \Log::info("insertID");
                // \Log::info($insertID);


                // \Log::info("inserretrivedatatID");
                // \Log::info($retrivedata);
                // $receipt = array(
                //     'srn' => (strtoupper($type) . '_' . strval($insertID)),
                //     'date' => date('d-m-Y'),
                //     'dr_party' => $retrivedata->dr_party,
                //     'cr_party' => $retrivedata->cr_party,
                //     'note' => $req->note,
                //     'amount' => $req->tras_amount,
                //     'user' => Auth::User()->user_name,
                //     'type' => $type,
                //     'description' => $req->description
                // );

                $receipt = [
                    'srn'         => ('P' . strtoupper($type) . '_' . $insertID),
                    'date'        => date('d-m-Y'),
                    'dr_party'    => $retrivedata->dr_party,
                    'cr_party'    => $retrivedata->cr_party,
                    'note'        => $req->note,
                    'amount'      => $req->tras_amount,
                    'user'        => Auth::user()->user_name,
                    'type'        => $type,
                    'description' => $req->description,
                ];

                $msg = ['st' => 'success', 'msg' => $receipt];

                //commission-related transactions-send notification
                if ($isCommission) {
                    $date  = date('d-m-Y');
                    $srn = "{$type}_{$insertID}";
                    $responseMessage =
                        "Date: *$date*\n" .
                        "Type: *$type*\n";

                    if (!empty($srn)) {
                        $responseMessage .= "Srn: *$srn*\n";
                    }

                    $dr_chatData = DB::table('party')->where('srn', $req->dr_party)->first();
                    $cr_chatData = DB::table('party')->where('srn', $req->cr_party)->first();
                    $dr_chatId = $dr_chatData->chat_id;
                    $cr_chatId = $cr_chatData->chat_id;
                    $dr_accNo = $dr_chatData->ac_number;
                    $cr_accNo = $cr_chatData->ac_number;

                    $responseMessage .=
                        "Debit Party: *$dr_accNo*\n" .
                        "Credit Party: *$cr_accNo*\n" .
                        "Amount: *$req->tras_amount*\n" .
                        "Description: *$req->description*\n";
                    "Note: *$req->note*";
                    $dr_chatId = DB::table('party')->where('srn', $req->dr_party)->value('chat_id');
                    $cr_chatId = DB::table('party')->where('srn', $req->cr_party)->value('chat_id');
                    $drwp_chatId = DB::table('party')->where('srn', $req->dr_party)->value('whatsapp_chat_id');
                    $crwp_chatId = DB::table('party')->where('srn', $req->cr_party)->value('whatsapp_chat_id');

                    // if (env('TELEGRAM_ENABLED') == 1) {
                    if (config('services.messaging.telegram.enabled')) {

                        if ($excludeAttachment == 1) {
                            $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
                            $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
                        } else {
                            $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1');
                            $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1');
                        }
                    }

                    // if (env('WHATSAPP_ENABLED') == 1) {
                    if (config('services.messaging.whatsapp.enabled')) {

                        $drInstanceId = $this->getDynamicInstanceId($drwp_chatId);
                        $crInstanceId = $this->getDynamicInstanceId($crwp_chatId);

                        $this->whatsappService->sendMessage(
                            $drwp_chatId,
                            "Debit Notification:\n" . $responseMessage,
                            false,
                            $drwp_chatId,
                            null,
                            $drInstanceId
                        );
                        if (!$excludeAttachment && $req->hasFile('attachment')) {
                            $this->whatsappService->sendFile($drwp_chatId, $fileUrl, $customFileName, 'Attachment', $drInstanceId);
                        }

                        $this->whatsappService->sendMessage(
                            $crwp_chatId,
                            "Credit Notification:\n" . $responseMessage,
                            false,
                            $crwp_chatId,
                            null,
                            $crInstanceId,
                        );
                        if (!$excludeAttachment && $req->hasFile('attachment')) {
                            $this->whatsappService->sendFile($crwp_chatId, $fileUrl, $customFileName, 'Attachment', $crInstanceId);
                        }
                    }
                }
            } else {
                $msg = ['st' => 'failed', 'msg' => 'Something went wrong Please try again later!'];
            }
        }
        return response()->json($msg);
    }

    private function getDynamicInstanceId($chatId)
    {
        // $defaultInstance = env('WHATSAPP_INSTANCE_ID');
        $defaultInstance =  config("services.whatsapp.api_instance_1.instance_id_1");

        $webhookRow = DB::table('webhook_data')
            ->where('chat_id', $chatId)
            ->whereNotNull('source_account')
            ->orderByDesc('id')
            ->first();

        if ($webhookRow && preg_match('/(\d+)/', $webhookRow->source_account, $match)) {
            $suffix = $match[1]; // e.g. 2
            // $dynamicInstance = env("WHATSAPP_INSTANCE_ID_{$suffix}");
            $dynamicInstance = config("services.whatsapp.api_instance_{$suffix}.instance_id_{$suffix}");
            if (!empty($dynamicInstance)) {
                return $dynamicInstance;
            }
        }

        return $defaultInstance;
    }

    private function checkAmount($type, $request)
    {
        // \Log::info('request', ['request' => $request]);
        if (!empty($request)) {
            $stringtable = "transaction_$type";
            $data = DB::table($stringtable)
                ->select('srn', 'dr_party_balance', 'cr_party_balance', 'dr_party', 'cr_party')
                ->orderBy('srn', 'DESC')
                ->where('dr_party', $request)
                ->orWhere('cr_party', $request)
                ->first();

            // \Log::info('data', ['data' => $data]);
            if (empty($data)) {
                $result = 0;
            } else {
                if ($data->dr_party == $request) {
                    $result = $data->dr_party_balance;
                } else if ($data->cr_party == $request) {
                    $result = $data->cr_party_balance;
                } else {
                    $result = 0;
                }
            }
        } else {
            $result = 0;
        }
        // \Log::info('result', ['result' => $result]);
        return $result;
    }

    public function getDrparty(Request $request)
    {
        $search = $request->searchTerm;
        if ($search == '') {
            $builder = DB::table('party');
            $builder->where('srn', '!=', $request->cr_party);
            if (empty($request->type)) {
                $builder->where('party_name', '!=', 'EXCH');
            }
            $builder->select('srn', 'party_name');
            $drParties = $builder->get();
        } else {
            $builder = DB::table('party');
            $builder->select('srn', 'party_name');
            $builder->where('srn', '!=', $request->cr_party);
            $builder->where('party_name', 'like', '%' . $search . '%');
            if (empty($request->type)) {
                $builder->where('party_name', '!=', 'EXCH');
            }
            $builder->limit(10);
            $drParties = $builder->get();
        }

        $response = array();
        foreach ($drParties as $drParty) {
            $response[] = array(
                "id" => $drParty->srn,
                "text" => $drParty->party_name,
            );
        }
        return response()->json($response);
    }

    public function getCrparty(Request $request)
    {
        $search = $request->searchTerm;
        if ($search == '') {
            $builder = DB::table('party');
            $builder->where('srn', '!=', $request->dr_party);
            if (empty($request->type)) {
                $builder->where('party_name', '!=', 'EXCH');
            }
            $builder->select('srn', 'party_name');
            $crParties = $builder->get();
        } else {
            $builder = DB::table('party');
            $builder->select('srn', 'party_name');
            $builder->where('srn', '!=', $request->dr_party);
            $builder->where('party_name', 'like', '%' . $search . '%');
            if (empty($request->type)) {
                $builder->where('party_name', '!=', 'EXCH');
            }
            $builder->limit(10);
            $crParties = $builder->get();
        }

        $response = array();
        foreach ($crParties as $crParty) {
            $response[] = array(
                "id" => $crParty->srn,
                "text" => $crParty->party_name
            );
        }
        return response()->json($response);
    }

    public function getUser(Request $request)
    {
        $search = $request->searchTerm;
        if ($search == '') {
            $getUsers = DB::table('users')->select('id', 'user_name')->get();
        } else {
            $getUsers = DB::table('users')->select('id', 'user_name')->where('user_name', 'like', '%' . $search . '%')->limit(10)->get();
        }

        $response = array();
        foreach ($getUsers as $getUser) {
            $response[] = array(
                "id" => $getUser->id,
                "text" => $getUser->user_name
            );
        }
        return response()->json($response);
    }

    public function getAmount(Request $request)
    {
        $type = $request->type;
        $id = $request->id;
        $result = $this->checkAmount($type, $id);
        return response()->json($result);
    }

    public function getDrData(Request $request)
    {
        $type = $request->type;
        $id = $request->id;

        $party = DB::table('party')
            ->select('srn', 'ac_number')
            ->where('srn', $id)
            ->first();

        if ($party) {
            $response = [
                "srn" => $party->srn,
                "ac_number" => $party->ac_number,
            ];
        } else {
            $response = [
                "srn" => null,
                "ac_number" => null,
            ];
        }

        return response()->json($response);
    }

    // public function report_list(Request $request)
    // {
    //     $type = $request->type;
    //     $stringtable = "transaction_$type as t";
    //     if ($request->ajax()) {
    //         $data = DB::table($stringtable);
    //         $data->join('users as u', 'u.id', '=', 't.user_id');
    //         $data->join('party as pd', 'pd.srn', '=', 't.dr_party');
    //         $data->join('party as pc', 'pc.srn', '=', 't.cr_party');
    //         $data->select('t.srn', 'pd.party_name as dr_party', 'pc.party_name as cr_party', 'u.user_name', 't.amount', 't.note', 't.dr_party_balance', 't.cr_party_balance', 'u.id');
    //         if ($request->dr_party) {
    //             $data->where('t.dr_party', $request->dr_party);
    //         }
    //         if ($request->cr_party) {
    //             $data->where('t.cr_party', $request->cr_party);
    //         }
    //         if ($request->dr_party && $request->cr_party) {
    //             $data->where('t.dr_party', $request->dr_party);
    //             $data->orWhere('t.cr_party', $request->cr_party);
    //         }
    //         if ($request->user) {
    //             $data->where('t.user_id', $request->user);
    //         }
    //         $data->get();
    //         return Datatables::of($data)
    //             ->addIndexColumn()
    //             ->make(true);
    //     }
    //     $data['title'] = "report_list";
    //     return view('Admin.Master.report_list', $data);
    // }

    public function report_list(Request $request)
    {
        $type = $request->type;
        $transactionTable = "transaction_{$type}";
        $pendingTable = "pending_transactions";

        if (!$request->ajax()) {
            return view('Admin.Master.report_list', ['title' => 'report_list']);
        }

        $statusFlag = strtolower($request->status_flag ?? '');
        $final = collect();

        // ---------- Helper query builder for confirmed ----------
        $confirmedQuery = DB::table("{$transactionTable} as t")
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->join('party as pd', 'pd.srn', '=', 't.dr_party')
            ->join('party as pc', 'pc.srn', '=', 't.cr_party')
            ->select(
                't.srn',
                'pd.party_name as dr_party',
                'pc.party_name as cr_party',
                'u.user_name',
                't.amount',
                't.note',
                't.dr_party_balance',
                't.cr_party_balance',
                DB::raw("'confirmed' as status_flag")
            );

        if ($request->dr_party) $confirmedQuery->where('t.dr_party', $request->dr_party);
        if ($request->cr_party) $confirmedQuery->where('t.cr_party', $request->cr_party);
        if ($request->user) $confirmedQuery->where('t.user_id', $request->user);

        // ---------- Helper query builder for pending ----------
        $pendingQuery = DB::table("{$pendingTable} as p")
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
            ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
            ->select(
                'p.id as srn',
                'p.dr_party as dr_party_id',
                'p.cr_party as cr_party_id',
                'pd.party_name as dr_party',
                'pc.party_name as cr_party',
                'u.user_name',
                'p.tr_amount as amount',
                'p.note',
                DB::raw('0 as dr_party_balance'),
                DB::raw('0 as cr_party_balance'),
                DB::raw("'pending' as status_flag")
            )
            ->where('p.status', 'pending');

        if ($request->dr_party) $pendingQuery->where('p.dr_party', $request->dr_party);
        if ($request->cr_party) $pendingQuery->where('p.cr_party', $request->cr_party);
        if ($request->user) $pendingQuery->where('p.user_id', $request->user);
        // if ($request->type) $pendingQuery->where('p.currency', strtoupper($request->type));
        if ($request->type) {
            $currency = strtoupper($request->type);
            $pendingQuery->where(function ($q) use ($currency) {
                $q->where(function ($sub) use ($currency) {
                    $sub->whereNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                })->orWhere(function ($sub) use ($currency) {
                    $sub->whereNotNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                });
            });
        }
        // ---------- Fetch based on status ----------
        $confirmedData = collect();
        $pendingData = collect();

        if (in_array($statusFlag, ['confirmed', 'success', ''])) {
            $confirmedData = $confirmedQuery->orderByDesc('t.srn')->get();
        }

        if (in_array($statusFlag, ['pending', ''])) {
            $pendingData = $pendingQuery->orderByDesc('p.id')->get();

            // Calculate balances for pending rows
            foreach ($pendingData as $row) {
                $lastDr = DB::table($transactionTable)
                    ->where(function ($q) use ($row) {
                        $q->where('dr_party', $row->dr_party_id)
                            ->orWhere('cr_party', $row->dr_party_id);
                    })
                    ->orderByDesc('srn')
                    ->first();

                $lastCr = DB::table($transactionTable)
                    ->where(function ($q) use ($row) {
                        $q->where('dr_party', $row->cr_party_id)
                            ->orWhere('cr_party', $row->cr_party_id);
                    })
                    ->orderByDesc('srn')
                    ->first();

                $lastDrBal = $lastDr ? (
                    $lastDr->dr_party == $row->dr_party_id
                    ? $lastDr->dr_party_balance
                    : $lastDr->cr_party_balance
                ) : 0;

                $lastCrBal = $lastCr ? (
                    $lastCr->cr_party == $row->cr_party_id
                    ? $lastCr->cr_party_balance
                    : $lastCr->dr_party_balance
                ) : 0;

                $row->dr_party_balance = $lastDrBal - $row->amount;
                $row->cr_party_balance = $lastCrBal + $row->amount;
            }
        }

        // ---------- Merge pending + confirmed intelligently ----------
        if ($statusFlag === 'pending') {
            $final = $pendingData;
        } elseif (in_array($statusFlag, ['confirmed', 'success'])) {
            $final = $confirmedData;
        } else {
            $final = collect();

            $pendingMap = [];
            foreach ($pendingData as $p) {
                $base = DB::table($transactionTable)
                    ->where(function ($q) use ($p) {
                        $q->where('dr_party', $p->dr_party_id)
                            ->orWhere('cr_party', $p->cr_party_id);
                    })
                    ->orderByDesc('srn')
                    ->first();
                $pendingMap[$base->srn ?? 'no_base'][] = $p;
            }

            foreach ($confirmedData as $record) {
                if (!empty($pendingMap[$record->srn])) {
                    foreach ($pendingMap[$record->srn] as $p) {
                        $final->push($p);
                    }
                }
                $final->push($record);
            }

            // Pending without base
            // if (!empty($pendingMap['no_base'])) {
            //     foreach ($pendingMap['no_base'] as $p) $final->push($p);
            // }
            // Pending without base → show these on top
            if (!empty($pendingMap['no_base'])) {
                $noBasePending = collect($pendingMap['no_base']);
                $final = $noBasePending->merge($final);
            }
        }

        return Datatables::of($final)
            ->filter(function ($instance) use ($request) {

                if ($request->has('search') && !empty($request->search['value'])) {

                    $search = strtolower($request->search['value']);

                    $instance->collection = $instance->collection->filter(function ($row) use ($search) {

                        $r = (array) $row;

                        return str_contains(strtolower((string)$r['srn']), $search)
                            || str_contains(strtolower($r['dr_party']), $search)
                            || str_contains(strtolower($r['cr_party']), $search)
                            || str_contains(strtolower($r['user_name']), $search)
                            || str_contains(strtolower((string)$r['amount']), $search)
                            || str_contains(strtolower((string)$r['dr_party_balance']), $search)
                            || str_contains(strtolower((string)$r['cr_party_balance']), $search)
                            || str_contains(strtolower($r['note']), $search)
                            || str_contains(strtolower($r['status_flag']), $search);
                    });
                }
            })

            ->addIndexColumn()
            ->make(true);
    }

    public function pendingTransaction(Request $request)
    {
        $type = $request->type ?? 'inr'; // default type
        $dr_party = $request->dr_party ?? null;
        $cr_party = $request->cr_party ?? null;
        $user = $request->user ?? null;

        $transactionTable = "transaction_{$type}";

        $pending = DB::table("pending_transactions as p")
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
            ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
            ->select(
                'p.id as srn',
                'u.user_name',
                'pd.party_name as dr_party',
                'pc.party_name as cr_party',
                'p.tr_amount as amount',
                'p.note',
                DB::raw('0 as dr_party_balance'),
                DB::raw('0 as cr_party_balance'),
                DB::raw('0 as success_dr_balance'),
                DB::raw('0 as success_cr_balance'),
                'p.dr_party as dr_party_id',
                'p.cr_party as cr_party_id'
            )
            ->where('p.status', 'pending');

        // Apply filters if provided
        if ($dr_party) {
            $pending->where('p.dr_party', $dr_party);
        }
        if ($cr_party) {
            $pending->where('p.cr_party', $cr_party);
        }
        if ($user) {
            $pending->where('p.user_id', $user);
        }

        if ($request->type) {
            $currency = strtoupper($request->type);
            $pending->where(function ($q) use ($currency) {
                $q->where(function ($sub) use ($currency) {
                    $sub->whereNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                })->orWhere(function ($sub) use ($currency) {
                    $sub->whereNotNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                });
            });
        }

        $pending = $pending->orderByDesc('p.id')->get();

        foreach ($pending as $row) {

            // ---------- 1. LAST CONFIRMED FOR DR PARTY ----------
            $lastDr = DB::table($transactionTable)
                ->where(function ($q) use ($row) {
                    $q->where('dr_party', $row->dr_party_id)
                        ->orWhere('cr_party', $row->dr_party_id);
                })
                ->orderByDesc('srn')
                ->first();

            $row->success_dr_balance = $lastDr
                ? ($lastDr->dr_party == $row->dr_party_id
                    ? $lastDr->dr_party_balance
                    : $lastDr->cr_party_balance)
                : 0;

            // ---------- 2. LAST CONFIRMED FOR CR PARTY ----------
            $lastCr = DB::table($transactionTable)
                ->where(function ($q) use ($row) {
                    $q->where('dr_party', $row->cr_party_id)
                        ->orWhere('cr_party', $row->cr_party_id);
                })
                ->orderByDesc('srn')
                ->first();

            $row->success_cr_balance = $lastCr
                ? ($lastCr->cr_party == $row->cr_party_id
                    ? $lastCr->cr_party_balance
                    : $lastCr->dr_party_balance)
                : 0;

            // ---------- 3. CALCULATE NEW PENDING BALANCES ----------
            $row->dr_party_balance = $row->success_dr_balance - $row->amount;
            $row->cr_party_balance = $row->success_cr_balance + $row->amount;
        }

        return DataTables::of($pending)->make(true);
    }


    // public function all_statement_list(Request $req)
    // {
    //     if ($req->ajax()) {
    //         $transactionTable = "transaction_{$req->type}";
    //         $partyId = $req->party;

    //         $builder = DB::table("{$transactionTable} as t")
    //             ->join('users as u', 'u.id', '=', 't.user_id')
    //             ->join('party as pd', 'pd.srn', '=', 't.dr_party')
    //             ->join('party as pc', 'pc.srn', '=', 't.cr_party')
    //             ->select(
    //                 't.srn',
    //                 't.timest',
    //                 'u.user_name',
    //                 't.amount',
    //                 't.note',
    //                 't.long_note',
    //                 't.attachment',
    //                 't.dr_party_balance',
    //                 't.cr_party_balance',
    //                 't.dr_party',
    //                 't.cr_party',
    //                 'pd.party_name as dr_party_name',
    //                 'pc.party_name as cr_party_name'
    //             )
    //             ->where(function ($q) use ($partyId) {
    //                 $q->where('t.dr_party', $partyId)->orWhere('t.cr_party', $partyId);
    //             })
    //             // ->orderBy('t.srn', 'asc');
    //             ->orderByDesc('t.srn');

    //         if (!empty($req->fromdate && $req->todate)) {
    //             $fromdate = Carbon::parse($req->fromdate);
    //             $todate = Carbon::parse($req->todate);
    //             $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
    //             $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
    //         }

    //         $confirmedRows = collect();
    //         foreach ($builder->get() as $data) {
    //             $row = [];
    //             $row['srn'] = $data->srn;
    //             $row['date'] = $data->timest;
    //             $row['user_name'] = $data->user_name;
    //             $row['amount'] = $data->amount;
    //             $row['note'] = $data->note;
    //             $row['long_note'] = $data->long_note;
    //             $row['attachment'] = $data->attachment;
    //             $row['status_flag'] = 'confirmed';
    //             if ($data->dr_party == $partyId) {
    //                 $row['cr_party_balance'] = '-';
    //                 $row['dr_party_balance'] = $data->amount;
    //                 $row['cbalance'] = $data->dr_party_balance;
    //                 $row['party_name'] = $data->dr_party_name;
    //                 $row['opp_party_name'] = $data->cr_party_name;
    //             } elseif ($data->cr_party == $partyId) {
    //                 $row['cr_party_balance'] = $data->amount;
    //                 $row['dr_party_balance'] = '-';
    //                 $row['cbalance'] = $data->cr_party_balance;
    //                 $row['party_name'] = $data->cr_party_name;
    //                 $row['opp_party_name'] = $data->dr_party_name;
    //             } else {
    //                 $row['cbalance'] = 0;
    //             }
    //             $confirmedRows->push((object) $row);
    //         }

    //         $pendingQuery = DB::table('pending_transactions as p')
    //             ->join('users as u', 'u.id', '=', 'p.user_id')
    //             ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
    //             ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
    //             ->select(
    //                 'p.id as srn',
    //                 'u.user_name',
    //                 'p.tr_amount as amount',
    //                 'p.note',
    //                 'p.dr_party as dr_party_id',
    //                 'p.cr_party as cr_party_id',
    //                 'pd.party_name as dr_party_name',
    //                 'pc.party_name as cr_party_name',
    //                 'p.timest as pending_timest'
    //             )
    //             ->where('p.status', 'pending')
    //             ->where(function ($q) use ($partyId) {
    //                 $q->where('p.dr_party', $partyId)->orWhere('p.cr_party', $partyId);
    //             });

    //         if (!empty($req->type)) {
    //             $currency = strtoupper($req->type);
    //             $pendingQuery->where(function ($q) use ($currency) {
    //                 $q->where(function ($sub) use ($currency) {
    //                     $sub->whereNull('p.p_tran_id')
    //                         ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
    //                 })->orWhere(function ($sub) use ($currency) {
    //                     $sub->whereNotNull('p.p_tran_id')
    //                         ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
    //                 });
    //             });
    //         }
    //         $pendingRows = collect();
    //         $pendingRaw = $pendingQuery->orderByDesc('p.id')->get();
    //         foreach ($pendingRaw as $p) {
    //             $lastDr = DB::table($transactionTable)
    //                 ->where(function ($q) use ($p) {
    //                     $q->where('dr_party', $p->dr_party_id)->orWhere('cr_party', $p->dr_party_id);
    //                 })
    //                 ->orderByDesc('srn')->first();

    //             $lastCr = DB::table($transactionTable)
    //                 ->where(function ($q) use ($p) {
    //                     $q->where('dr_party', $p->cr_party_id)->orWhere('cr_party', $p->cr_party_id);
    //                 })
    //                 ->orderByDesc('srn')->first();

    //             $lastDrBal = $lastDr ? ($lastDr->dr_party == $p->dr_party_id ? $lastDr->dr_party_balance : $lastDr->cr_party_balance) : 0;
    //             $lastCrBal = $lastCr ? ($lastCr->cr_party == $p->cr_party_id ? $lastCr->cr_party_balance : $lastCr->dr_party_balance) : 0;

    //             $row = [];
    //             $row['srn'] = $p->srn;
    //             $row['date'] = $p->pending_timest;
    //             $row['user_name'] = $p->user_name;
    //             $row['amount'] = $p->amount;
    //             $row['note'] = $p->note;
    //             $row['long_note'] = null;
    //             $row['attachment'] = null;
    //             $row['status_flag'] = 'pending';

    //             if ($p->dr_party_id == $partyId) {
    //                 $row['cr_party_balance'] = '-';
    //                 $row['dr_party_balance'] = $p->amount;
    //                 $row['cbalance'] = $lastDrBal - $p->amount;
    //                 $row['party_name'] = $p->dr_party_name;
    //                 $row['opp_party_name'] = $p->cr_party_name;
    //             } else {
    //                 $row['cr_party_balance'] = $p->amount;
    //                 $row['dr_party_balance'] = '-';
    //                 $row['cbalance'] = $lastCrBal + $p->amount;
    //                 $row['party_name'] = $p->cr_party_name;
    //                 $row['opp_party_name'] = $p->dr_party_name;
    //             }
    //             $pendingRows->push((object) $row);
    //         }

    //         $pendingMap = [];
    //         foreach ($pendingRows as $p) {
    //             $base = DB::table($transactionTable)
    //                 ->where(function ($q) use ($p, $partyId) {
    //                     $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
    //                 })
    //                 ->orderByDesc('srn')
    //                 ->first();
    //             $pendingMap[$base->srn ?? 'no_base'][] = $p;
    //         }

    //         $final = collect();

    //         // dd($final);
    //         if (!empty($pendingMap['no_base'])) {
    //             // foreach ($pendingMap['no_base'] as $p) $final->push($p);
    //             $noBasePending = collect($pendingMap['no_base']);
    //             $final = $noBasePending->merge($final); // merge on top instead of push
    //         }
    //         foreach ($confirmedRows as $record) {
    //             if (!empty($pendingMap[$record->srn])) {
    //                 foreach ($pendingMap[$record->srn] as $p) $final->push($p);
    //             }
    //             $final->push($record);
    //         }

    //         return Datatables::of($final)
    //             ->filter(function ($instance) use ($req) {

    //                 if ($req->has('search') && !empty($req->search['value'])) {

    //                     $search = strtolower($req->search['value']);

    //                     $instance->collection = $instance->collection->filter(function ($row) use ($search) {

    //                         $r = (array)$row;

    //                         return
    //                             str_contains(strtolower((string)($r['srn'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['user_name'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['amount'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['dr_party_balance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['cr_party_balance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['cbalance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['note'] ?? '')), $search);
    //                     });
    //                 }
    //             })

    //             ->addColumn('attachment', function ($row) use ($req) {
    //                 if (!empty($row->attachment)) {
    //                     $url = route('transaction.view.attachment', [
    //                         'id'   => Crypt::encrypt($row->srn),
    //                         'type' => $req->type,
    //                     ]);
    //                     return '<a href="' . $url . '" target="_blank" class="btn btn-success btn-sm">View</a>';
    //                 }
    //                 return '-';
    //             })
    //             ->addIndexColumn()
    //             ->rawColumns(['attachment'])
    //             ->make(true);
    //     }
    //     $data['req_type'] = $req->type;
    //     $data['title'] = 'all_statement_list';
    //     return view('Admin.Master.all_statement_list', $data);
    // }

    public function all_statement_list(Request $req)
    {
        if ($req->ajax()) {
            $transactionTable = "transaction_{$req->type}";
            $partyId = $req->party;

            $builder = DB::table("{$transactionTable} as t")
                ->join('users as u', 'u.id', '=', 't.user_id')
                ->join('party as pd', 'pd.srn', '=', 't.dr_party')
                ->join('party as pc', 'pc.srn', '=', 't.cr_party')
                ->select(
                    't.srn',
                    't.timest',
                    'u.user_name',
                    't.amount',
                    't.note',
                    't.long_note',
                    't.attachment',
                    't.dr_party_balance',
                    't.cr_party_balance',
                    't.dr_party',
                    't.cr_party',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name'
                )
                ->where(function ($q) use ($partyId) {
                    $q->where('t.dr_party', $partyId)->orWhere('t.cr_party', $partyId);
                })
                ->orderByDesc('t.srn');

            if (!empty($req->fromdate && $req->todate)) {
                $fromdate = Carbon::parse($req->fromdate);
                $todate = Carbon::parse($req->todate);
                $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }

            $confirmedRows = collect();
            foreach ($builder->get() as $data) {
                $row = [];
                $row['srn'] = $data->srn;
                $row['date'] = $data->timest;
                $row['user_name'] = $data->user_name;
                $row['amount'] = $data->amount;
                $row['note'] = $data->note;
                $row['long_note'] = $data->long_note;
                $row['attachment'] = $data->attachment;
                $row['status_flag'] = 'confirmed';
                $row['cr_party_name'] = $data->cr_party_name;
                $row['dr_party_name'] = $data->dr_party_name;
                if ($data->dr_party == $partyId) {
                    $row['cr_party_balance'] = '-';
                    $row['dr_party_balance'] = $data->amount;
                    $row['cbalance'] = $data->dr_party_balance;
                    $row['party_name'] = $data->dr_party_name;
                    $row['opp_party_name'] = $data->cr_party_name;
                } elseif ($data->cr_party == $partyId) {
                    $row['cr_party_balance'] = $data->amount;
                    $row['dr_party_balance'] = '-';
                    $row['cbalance'] = $data->cr_party_balance;
                    $row['party_name'] = $data->cr_party_name;
                    $row['opp_party_name'] = $data->dr_party_name;
                } else {
                    $row['cbalance'] = 0;
                }
                $confirmedRows->push((object) $row);
            }

            // Get last confirmed balance ONCE
            $lastConfirmed = DB::table($transactionTable)
                ->where(function ($q) use ($partyId) {
                    $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
                })
                ->orderByDesc('srn')
                ->first();

            $startingBalance = 0;
            if ($lastConfirmed) {
                $startingBalance = ($lastConfirmed->dr_party == $partyId)
                    ? $lastConfirmed->dr_party_balance
                    : $lastConfirmed->cr_party_balance;
            }

            $pendingQuery = DB::table('pending_transactions as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
                ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
                ->select(
                    'p.id as srn',
                    'u.user_name',
                    'p.tr_amount as amount',
                    'p.note',
                    'p.dr_party as dr_party_id',
                    'p.cr_party as cr_party_id',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name',
                    'p.timest as pending_timest'
                )
                ->where('p.status', 'pending')
                ->where(function ($q) use ($partyId) {
                    $q->where('p.dr_party', $partyId)->orWhere('p.cr_party', $partyId);
                });

            if (!empty($req->type)) {
                $currency = strtoupper($req->type);
                $pendingQuery->where(function ($q) use ($currency) {
                    $q->where(function ($sub) use ($currency) {
                        $sub->whereNull('p.p_tran_id')
                            ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                    })->orWhere(function ($sub) use ($currency) {
                        $sub->whereNotNull('p.p_tran_id')
                            ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                    });
                });
            }

            $pendingRows = collect();
            $pendingRaw = $pendingQuery->orderBy('p.id', 'asc')->get(); // ASC for sequential calculation

            // Calculate balance sequentially
            $runningBalance = $startingBalance;

            foreach ($pendingRaw as $p) {
                $row = [];
                $row['srn'] = $p->srn;
                $row['date'] = $p->pending_timest;
                $row['user_name'] = $p->user_name;
                $row['amount'] = $p->amount;
                $row['note'] = $p->note;
                $row['long_note'] = null;
                $row['attachment'] = null;
                $row['status_flag'] = 'pending';
                $row['cr_party_name'] = $p->cr_party_name;
                $row['dr_party_name'] = $p->dr_party_name;

                if ($p->dr_party_id == $partyId) {
                    // Debit: subtract
                    $runningBalance = $runningBalance - $p->amount;
                    $row['cr_party_balance'] = '-';
                    $row['dr_party_balance'] = $p->amount;
                    $row['cbalance'] = $runningBalance;
                    $row['party_name'] = $p->dr_party_name;
                    $row['opp_party_name'] = $p->cr_party_name;
                } else {
                    // Credit: add
                    $runningBalance = $runningBalance + $p->amount;
                    $row['cr_party_balance'] = $p->amount;
                    $row['dr_party_balance'] = '-';
                    $row['cbalance'] = $runningBalance;
                    $row['party_name'] = $p->cr_party_name;
                    $row['opp_party_name'] = $p->dr_party_name;
                }

                $pendingRows->push((object) $row);
            }

            // Reverse for display (newest first)
            $pendingRows = $pendingRows->reverse();

            $pendingMap = [];
            foreach ($pendingRows as $p) {
                $base = DB::table($transactionTable)
                    ->where(function ($q) use ($partyId) {
                        $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
                    })
                    ->orderByDesc('srn')
                    ->first();
                $pendingMap[$base->srn ?? 'no_base'][] = $p;
            }

            $final = collect();
            if (!empty($pendingMap['no_base'])) {
                $noBasePending = collect($pendingMap['no_base']);
                $final = $noBasePending->merge($final);
            }

            foreach ($confirmedRows as $record) {
                if (!empty($pendingMap[$record->srn])) {
                    foreach ($pendingMap[$record->srn] as $p) $final->push($p);
                }
                $final->push($record);
            }

            return Datatables::of($final)
                ->filter(function ($instance) use ($req) {
                    if ($req->has('search') && !empty($req->search['value'])) {
                        $search = strtolower($req->search['value']);
                        $instance->collection = $instance->collection->filter(function ($row) use ($search) {
                            $r = (array)$row;
                            return
                                str_contains(strtolower((string)($r['srn'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['user_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['amount'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['dr_party_balance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cr_party_balance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cbalance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cr_party_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['dr_party_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['note'] ?? '')), $search);
                        });
                    }
                })
                ->addColumn('attachment', function ($row) use ($req) {
                    if (!empty($row->attachment)) {
                        $url = route('transaction.view.attachment', [
                            'id'   => Crypt::encrypt($row->srn),
                            'type' => $req->type,
                        ]);
                        return '<a href="' . $url . '" target="_blank" class="btn btn-success btn-sm">View</a>';
                    }
                    return '-';
                })
                ->addIndexColumn()
                ->rawColumns(['attachment'])
                ->make(true);
        }

        $data['req_type'] = $req->type;
        $data['title'] = 'all_statement_list';
        return view('Admin.Master.all_statement_list', $data);
    }


    public function party_report(Request $request)
    {
        if ($request->ajax()) {
            $stringtable = config('global.transction_type_list');
            $data = DB::table('party as p');
            $data->join('users as u', 'u.id', '=', 'p.user_id');
            $data->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details');
            if ($request->single_party == "single_party" && !empty($request->srn)) {
                $data->where('srn', $request->srn);
            }
            $partyarray = [];
            $partyarray = $data->get();

            $transaction_data = array();
            // Initialize empty arrays
            $partyBalances = []; // To store balances for each party and transaction type
            $transaction_data = []; // Final result array

            // Fetch all transactions for all parties in one go
            foreach ($stringtable as $table_type) {
                $transactions = DB::table("transaction_$table_type")
                    ->select('srn', 'dr_party', 'cr_party', 'dr_party_balance', 'cr_party_balance')
                    ->orderBy('srn', 'DESC')
                    ->get();

                // Process transactions and store the latest balance for each party
                foreach ($transactions as $transaction) {
                    $dr_party = $transaction->dr_party;
                    $cr_party = $transaction->cr_party;

                    // Update balance for dr_party if not already set
                    if (!isset($partyBalances[$dr_party][$table_type . '_amount'])) {
                        $partyBalances[$dr_party][$table_type . '_amount'] = $transaction->dr_party_balance;
                    }

                    // Update balance for cr_party if not already set
                    if (!isset($partyBalances[$cr_party][$table_type . '_amount'])) {
                        $partyBalances[$cr_party][$table_type . '_amount'] = $transaction->cr_party_balance;
                    }
                }
            }

            $pendingAdjustments = [];
            $pendingRows = DB::table('pending_transactions as p')
                ->select('p.dr_party', 'p.cr_party', 'p.tr_amount', 'p.currency', 'p.p_tran_id')
                ->where('p.status', 'pending')
                ->get();
            foreach ($pendingRows as $p) {
                if (strpos($p->currency, '-') !== false) {
                    [$left, $right] = explode('-', $p->currency);
                    $currencyKey = is_null($p->p_tran_id)
                        ? strtolower(trim($left))
                        : strtolower(trim($right));
                } else {
                    $currencyKey = strtolower(trim($p->currency));
                }
                $pendingAdjustments[$p->dr_party][$currencyKey] = ($pendingAdjustments[$p->dr_party][$currencyKey] ?? 0) - (float)$p->tr_amount;
                $pendingAdjustments[$p->cr_party][$currencyKey] = ($pendingAdjustments[$p->cr_party][$currencyKey] ?? 0) + (float)$p->tr_amount;
            }

            // Process each party and build the final result
            foreach ($partyarray as $party) {
                $result = [
                    'srn' => $party->srn,
                    'party_name' => $party->party_name,
                ];

                // Initialize all currency amounts to 0
                foreach ($stringtable as $table_type) {
                    $base = $partyBalances[$party->srn][$table_type . '_amount'] ?? 0;
                    $adj = $pendingAdjustments[$party->srn][$table_type] ?? 0;
                    $result[$table_type . '_amount'] = $base + $adj;
                }

                // Apply hide_zero filter
                if ($request->hide_zero == 'true') {
                    $all_zero = true;
                    foreach ($stringtable as $table_type) {
                        if ($result[$table_type . '_amount'] != 0) {
                            $all_zero = false;
                            break;
                        }
                    }
                    if (!$all_zero) {
                        $transaction_data[] = $result;
                    }
                } else {
                    $transaction_data[] = $result;
                }
            }
            if ($request->single_party == "single_party" && !empty($request->srn)) {
                return response()->json(['st' => 'success', 'msg' => 'Data fetch success!', 'data' => @$result]);
            }
            return Datatables::of($transaction_data)
                ->filter(function ($instance) use ($request) {
                    if ($request->has('search') && !empty($request->search['value'])) {
                        $search = strtolower($request->search['value']);
                        $instance->collection = $instance->collection->filter(function ($row) use ($search) {
                            return str_contains(strtolower((string)($row['srn'] ?? '')), $search) ||
                                str_contains(strtolower((string)($row['party_name'] ?? '')), $search) ||
                                collect($row)->filter(function ($v, $k) use ($search) {
                                    return str_contains(strtolower((string)$v), $search) && str_ends_with($k, '_amount');
                                })->count();
                        });
                    }
                })
                ->addIndexColumn()
                ->addColumn('view', function ($row) {
                    return '<button title="' . $row['party_name'] . '" class="btn btn-link" onclick="view(this)" data-val="' . $row['srn'] . '"><i class="fas fa-camera"></i></button>';
                })
                ->rawColumns(['view'])
                ->make(true);
        }
        $data['title'] = "party_report";
        return view('Admin.Master.party_report', $data);
    }

    public function exchange_currency(Request $request)
    {
        if ($request->ajax()) {
            $new_closing_arr = $this->exch_curr($request);
            return Datatables::of($new_closing_arr)
                ->addIndexColumn()
                ->make(true);
        }
        $types = config('global.transction_type_list');
        $dropdownOptions = $this->generateDropdownOptions($types);
        $users = $this->utils->getUsers();

        $data = [
            'title' => 'exchange_currency',
            'dropdownOptions' => $dropdownOptions,
            'users' => $users
        ];
        return view('Admin.Master.exchange_currency', $data);
    }

    private function generateDropdownOptions($types)
    {
        $options = [];
        foreach ($types as $fromCurrency => $fromCurrencyLabel) {
            foreach ($types as $toCurrency => $toCurrencyLabel) {
                if ($fromCurrency !== $toCurrency) {
                    $conversionInfo = $this->utils->getConversionInfo($fromCurrency, $toCurrency);
                    $options[] = [
                        'label' => "{$fromCurrency} to {$toCurrency}",
                        'info' => $conversionInfo['info'],
                    ];
                }
            }
        }
        return $options;
    }

    private function exch_curr($request)
    {
        $types = config('global.transction_type_list');
        if ($request->user) {
            $get_exch = $this->utils->getExchParty($request->user);
        } else {
            $get_exch = $this->utils->getExchParty();
        }

        $new_closing_arr = array();

        foreach ($get_exch as $exch) {
            foreach ($types as $type) {
                $builder = DB::table("transaction_$type as t");
                $builder->join('party as pd', 'pd.srn', '=', 't.dr_party');
                $builder->join('party as pc', 'pc.srn', '=', 't.cr_party');
                $builder->join('users as u', 'u.id', '=', 't.user_id');
                $builder->select('t.srn', 't.timest', 't.amount', 't.note', 't.cr_party_balance', 't.dr_party', 't.cr_party', 'pd.party_name as dr_party_name', 'pc.party_name as cr_party_name', 't.actual_rate', 'u.user_name');
                $builder->where('t.info', '!=', 5);

                $selections = array($exch->srn);

                $builder->where(function ($query) use ($selections) {
                    foreach ($selections as $selection) {
                        $query->where('t.dr_party', $selection);
                        $query->orWhere('t.cr_party', $selection);
                    }
                });

                if (!empty($request->currency_dropdown)) {
                    $builder->where('t.info', $request->currency_dropdown);
                }

                if (!empty($request->fromdate)) {
                    $fromdate = Carbon::parse($request->fromdate);
                    $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                }

                if (!empty($request->todate)) {
                    $todate = Carbon::parse($request->todate);
                    $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
                }

                $closing_arr[$type] = $builder->get();
                $closing_arr_size[$type] = sizeof(($closing_arr[$type]));

                foreach ($closing_arr[$type] as $result) {
                    $new_arr = array(
                        'srn' => $result->srn,
                        'timest' => $result->timest,
                        'user_name' => $result->user_name,
                        'note' => $result->note,
                        'actual_rate' => $result->actual_rate,
                        $type . '_amount' => $result->amount,
                    );

                    if ($result->dr_party == $exch->srn) {
                        $new_arr['party_name'] = $result->cr_party_name;
                    } elseif ($result->cr_party == $exch->srn) {
                        $new_arr['party_name'] = $result->dr_party_name;
                    }

                    foreach ($types as $ntype) {
                        if ($type != $ntype) {
                            $new_arr[$ntype . '_amount'] = ' - ';
                        }
                    }

                    $new_closing_arr[] = $new_arr;
                }
            }
        }
        return $new_closing_arr;
    }


    public function getExchTotal(Request $request)
    {
        if ($request->ajax()) {
            $new_closing_arr = $this->exch_curr($request);
            if (!empty($new_closing_arr)) {
                $types = config('global.transction_type_list');
                $total = array();
                foreach ($types as $type) {
                    $total[$type . '_total'] = 0;
                    foreach ($new_closing_arr as $data) {
                        $total[$type . '_total'] += (int)$data[$type . '_amount'];
                    }
                }
                return response()->json($total);
            }
        }
    }

    public function submit_exchange_currency(Request $req)
    {
        $rules = array(
            'party' => 'required',
            'from_currency' => 'required',
            'from_amount' => 'required',
            'rate_amount' => 'required',
            'to_currency' => 'required',
            'to_amount' => 'required'
        );
        $validator = Validator::make($req->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        } else {
            $get_exch = $this->utils->getExchParty(Auth::User()->user_name);

            if (!empty($get_exch)) {
                $ExchSrn = $get_exch[0]->srn;
                $ConversionInfo = $this->utils->getConversionInfo($req->from_currency, $req->to_currency, $req->from_amount, $req->to_amount);

                $table = "transaction_$req->from_currency";
                $to_table = "transaction_$req->to_currency";

                $result = $this->utils->getPartyData($table, $req->party);
                if (empty($result)) {
                    $party_bal = 0;
                } else if ($result->dr_party == $req->party) {
                    $party_bal = $result->dr_party_balance;
                } else if ($result->cr_party == $req->party) {
                    $party_bal = $result->cr_party_balance;
                } else {
                    $party_bal = 0;
                }

                $exch_party = $this->utils->getPartyData($table, $ExchSrn);

                if (empty($exch_party)) {
                    $exchparty_bal = 0;
                } else if ($exch_party->dr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->dr_party_balance;
                } else if ($exch_party->cr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->cr_party_balance;
                } else {
                    $exchparty_bal = 0;
                }

                $exch_remain_bal = $exchparty_bal + round($req->from_amount);
                $remain_bal = $party_bal - round($req->from_amount);

                $insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => Auth::User()->id,
                    'dr_party' => $req->party,
                    'cr_party' => $ExchSrn,
                    'amount' => $req->from_amount,
                    'note' => "exch " . $req->from_currency . "_" . $req->to_currency . " " . $req->from_amount . " x " . $req->rate_amount . " = " . $req->to_amount,
                    'dr_party_balance' => $remain_bal,
                    'cr_party_balance' => $exch_remain_bal,
                    'info' => $ConversionInfo['info'],
                    'actual_rate' => $ConversionInfo['actual_rate']
                );

                $to_result = $this->utils->getPartyData($to_table, $req->party);

                if (empty($to_result)) {
                    $toparty_bal = 0;
                } else if ($to_result->dr_party == $req->party) {
                    $toparty_bal = $to_result->dr_party_balance;
                } else if ($to_result->cr_party == $req->party) {
                    $toparty_bal = $to_result->cr_party_balance;
                } else {
                    $toparty_bal = 0;
                }

                $toexch_result = $this->utils->getPartyData($to_table, $ExchSrn);

                if (empty($toexch_result)) {
                    $toexchparty_bal = 0;
                } else if ($toexch_result->dr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->dr_party_balance;
                } else if ($toexch_result->cr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->cr_party_balance;
                } else {
                    $toexchparty_bal = 0;
                }

                $toexch_remain_bal = ($toexchparty_bal - (round($req->to_amount)));
                $to_remain_bal = ($toparty_bal + (round($req->to_amount)));

                $to_insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => Auth::User()->id,
                    'cr_party' => $req->party,
                    'dr_party' => $ExchSrn,
                    'amount' => $req->to_amount,
                    'note' => "exch " . $req->from_currency . "_" . $req->to_currency . " " . $req->from_amount . " x " . $req->rate_amount . " = " . $req->to_amount,
                    'dr_party_balance' => $toexch_remain_bal,
                    'cr_party_balance' => $to_remain_bal,
                    'info' => $ConversionInfo['info'],
                    'actual_rate' => $ConversionInfo['actual_rate'],
                );

                if (!empty($insert_data && $to_insert_data)) {
                    // $from_insert = DB::table($table)->insertGetId($insert_data);
                    // $to_insert = DB::table($to_table)->insertGetId($to_insert_data);

                    $MapId = Str::random(10);
                    $checkExists = DB::table('pending_transactions')->where('map', $MapId)->exists();
                    if ($checkExists) {
                        $MapId = Str::random(10);
                    }

                    $from_pendingTransaction = PendingTransaction::create([
                        'timest'        => date('Y-m-d H:i:s'),
                        'user_id'       => Auth::User()->id,
                        'dr_party'      => $req->party,
                        'cr_party'      => $ExchSrn,
                        'currency' => strtoupper($req->from_currency) . '-' . strtoupper($req->to_currency),
                        'tr_amount'     => $req->from_amount,
                        'status'        => 'pending',
                        'note' => "exch " . $req->from_currency . "_" . $req->to_currency . " " . $req->from_amount . " x " . $req->rate_amount . " = " . $req->to_amount,
                        'actual_rate' => $ConversionInfo['actual_rate'],
                        'map' =>  $req->to_currency . '_' . $MapId,
                        'info' => $ConversionInfo['info'],
                        'tran_type' => "exchange"
                    ]);

                    $to_pendingTransaction = PendingTransaction::create([
                        'timest'        => date('Y-m-d H:i:s'),
                        'user_id'       => Auth::User()->id,
                        'dr_party'      => $ExchSrn,
                        'cr_party'      => $req->party,
                        'currency' => strtoupper($req->from_currency) . '-' . strtoupper($req->to_currency),
                        'tr_amount'     => $req->to_amount,
                        'status'        => 'pending',
                        'note' => "exch " . $req->from_currency . "_" . $req->to_currency . " " . $req->from_amount . " x " . $req->rate_amount . " = " . $req->to_amount,
                        'actual_rate' => $ConversionInfo['actual_rate'],
                        'map' =>  $req->from_currency . '_' . $MapId,
                        'p_tran_id' => $from_pendingTransaction->id,
                        'info' => $ConversionInfo['info'],
                        'tran_type' => "exchange"
                    ]);

                    // DB::table($table)
                    //     ->where('srn', $from_insert)
                    //     ->update(['map' => $req->to_currency . '_' . $MapId]);

                    // DB::table($to_table)
                    //     ->where('srn', $to_insert)
                    //     ->update(['map' => $req->from_currency . '_' . $MapId]);

                    $builder = DB::table("party");
                    $builder->where('srn', $req->party);
                    $party_name = $builder->first();
                    $receipt = array(
                        'from_srn' => 'P_' . (strtoupper($req->from_currency) . '_' . strval($from_pendingTransaction->id)),
                        'to_srn' => 'P_' . (strtoupper($req->to_currency) . '_' . strval($to_pendingTransaction->id)),
                        'date' => date('d-m-Y'),
                        'party' => $party_name->party_name,
                        'from_amount' => $req->from_amount,
                        'amount' => $req->to_amount,
                        'note' => "exch " . $req->from_currency . "_" . $req->to_currency . " " . $req->from_amount . " x " . $req->rate_amount . " = " . $req->to_amount . " (" . $ConversionInfo['actual_rate'] . ")",
                        'user' => Auth::User()->user_name,
                    );
                } else {
                    $msg = array("st" => "failed", "msg" => "Failed");
                }

                if ($from_pendingTransaction->id && $to_pendingTransaction->id) {
                    $chatId = DB::table('party')->where('srn', $req->party)->value('chat_id');
                    //                 $bookName = config('services.general.book_name');
                    //                 $message = "*Sell {$req->from_currency} & Buy {$req->to_currency} : $bookName
                    // Srn: {$receipt['from_srn']}   {$receipt['date']}
                    // Party: {$receipt['party']}  Amount = {$receipt['from_amount']}
                    // Notes: {$receipt['note']}
                    // User: {$receipt['user']}

                    // Sell {$req->to_currency} & Buy {$req->from_currency} : $bookName
                    // Srn: {$receipt['to_srn']}   {$receipt['date']}
                    // Party: {$receipt['party']}  Amount = {$receipt['amount']}
                    // Notes: {$receipt['note']}
                    // User: {$receipt['user']} *";


                    // if (env('TELEGRAM_ENABLED') == 1) {
                    if (config('services.messaging.telegram.enabled')) {
                        // $this->sendMessageToTelegram($chatId, $message);
                    }
                    $msg = array("st" => "success", "msg" => $receipt);
                }
            } else {
                $msg = array("st" => "exch", "msg" => "Please Insert exchange party and it's name should be EXCH_" . Auth::User()->user_name);
            }
        }
        return response()->json($msg);
    }

    public function exportBal()
    {
        return Excel::download(new ExportUser, 'party balance.xlsx');
    }

    public function exportStatementExcel(Request $req)
    {
        if (!empty($req)) {
            if ($req->all_cur == 'all') {
                $types = config('global.transction_type_list');
                $closing_bal = array();
                if ($req->view == 'horizontal') {
                    $result = $this->all_currency_horizontal($req, 'excel');
                    if ($result) {
                        foreach ($result as &$obj) {
                            unset($obj['type']);
                            unset($obj['dr_party']);
                            unset($obj['cr_party']);
                            unset($obj['map']);
                            unset($obj['match_id']);
                        }
                        unset($obj);
                    }
                    return Excel::download(new AllCurrencyHorizontal($result, $types), $req->party_name . '_balance.xlsx');
                }
                foreach ($types as $type) {
                    if ($req->ajax()) {
                        $closing_bal = array();
                        $stringtable = "transaction_$type as t";
                        if ($req->ajax()) {
                            $builder = DB::table($stringtable);
                            $builder->join('users as u', 'u.id', '=', 't.user_id');
                            $builder->join('party as pd', 'pd.srn', '=', 't.dr_party');
                            $builder->join('party as pc', 'pc.srn', '=', 't.cr_party');
                            $builder->orderBy('srn', 'asc');
                            $builder->select('t.srn', 't.timest', 'u.user_name', 't.amount', 't.note', 't.dr_party_balance', 't.cr_party_balance', 't.dr_party', 't.cr_party', 'pd.party_name as dr_party_name', 'pc.party_name as cr_party_name');
                            $selections = array($req->party);
                            $builder->where(function ($query) use ($selections) {
                                foreach ($selections as $selection) {
                                    $query->where('t.dr_party', $selection);
                                    $query->orWhere('t.cr_party', $selection);
                                }
                            });
                            if (!empty($req->fromdate && $req->todate)) {
                                $fromdate = Carbon::parse($req->fromdate);
                                $todate = Carbon::parse($req->todate);
                                $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                                $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
                            }
                            $result_array = $builder->get();

                            if (!empty($result_array)) {
                                foreach ($result_array as $data) {
                                    $result['srn'] = $data->srn;
                                    $result['date'] = $data->timest;
                                    $result['user_name'] = $data->user_name;

                                    $result['description'] = $data->note;
                                    if ($data->cr_party == $req->party) {
                                        $result['cr_party_balance'] = '-';
                                        $result['dr_party_balance'] = $data->amount;
                                        $result['cbalance'] = $data->cr_party_balance;
                                        if (isset($req->show_party)) {
                                            $result['party_name'] = $data->dr_party_name;
                                            $result['opp_party_name'] = $data->cr_party_name;
                                        }
                                    } else if ($data->dr_party == $req->party) {
                                        $result['cr_party_balance'] = $data->amount;
                                        $result['dr_party_balance'] = '-';
                                        $result['cbalance'] = $data->dr_party_balance;
                                    } else {
                                        $result['cbalance'] = 0;
                                    }
                                    $result['note'] = $data->note;
                                    $result['status_flag'] = 'confirmed';
                                    $closing_bal[] = $result;
                                }
                            }
                            $pendingQuery = DB::table('pending_transactions as p')
                                ->join('users as u', 'u.id', '=', 'p.user_id')
                                ->select('p.id as srn', 'u.user_name', 'p.tr_amount as amount', 'p.note', 'p.dr_party as dr_party_id', 'p.cr_party as cr_party_id')
                                ->where('p.status', 'pending')
                                ->where(function ($q) use ($req) {
                                    $q->where('p.dr_party', $req->party)->orWhere('p.cr_party', $req->party);
                                });
                            $currency = strtoupper($type);
                            $pendingQuery->where(function ($q) use ($currency) {
                                $q->where(function ($sub) use ($currency) {
                                    $sub->whereNull('p.p_tran_id')
                                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                                })->orWhere(function ($sub) use ($currency) {
                                    $sub->whereNotNull('p.p_tran_id')
                                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                                });
                            });

                            $pendingRows = $pendingQuery->orderByDesc('p.id')->get();
                            foreach ($pendingRows as $p) {
                                $transactionTable = "transaction_{$type}";
                                $lastDr = DB::table($transactionTable)
                                    ->where(function ($q) use ($p) {
                                        $q->where('dr_party', $p->dr_party_id)->orWhere('cr_party', $p->dr_party_id);
                                    })
                                    ->orderByDesc('srn')->first();
                                $lastCr = DB::table($transactionTable)
                                    ->where(function ($q) use ($p) {
                                        $q->where('dr_party', $p->cr_party_id)->orWhere('cr_party', $p->cr_party_id);
                                    })
                                    ->orderByDesc('srn')->first();

                                $lastDrBal = $lastDr ? ($lastDr->dr_party == $p->dr_party_id ? $lastDr->dr_party_balance : $lastDr->cr_party_balance) : 0;
                                $lastCrBal = $lastCr ? ($lastCr->cr_party == $p->cr_party_id ? $lastCr->cr_party_balance : $lastCr->dr_party_balance) : 0;

                                $row = [];
                                $row['srn'] = $p->srn;
                                $row['date'] = null;
                                $row['user_name'] = $p->user_name;
                                $row['description'] = $p->note;
                                if ($p->dr_party_id == $req->party) {
                                    $row['cr_party_balance'] = '-';
                                    $row['dr_party_balance'] = $p->amount;
                                    $row['cbalance'] = $lastDrBal - $p->amount;
                                } else {
                                    $row['cr_party_balance'] = $p->amount;
                                    $row['dr_party_balance'] = '-';
                                    $row['cbalance'] = $lastCrBal + $p->amount;
                                }
                                $row['note'] = $p->note;
                                $row['status_flag'] = 'pending';
                                $closing_bal[] = $row;
                            }
                        }
                    }
                    $cur_types['cur_type'][$type] = $closing_bal;
                }

                return Excel::download(new AllStatementExcelExport($cur_types['cur_type']), $req->party_name . '_balance.xlsx');
            } else {
                $result = $this->statement_list($req);
                $data_encode = json_encode($result);
                $data_decode = json_decode($data_encode);

                $partyName['party_name'] = $req->party_name;
                $partyName['type'] = $req->type;
                if (!empty($req->fromdate && $req->todate)) {
                    $partyName['from_date'] = $req->fromdate;
                    $partyName['to_date'] = $req->todate;
                }
                if (isset($req->show_party)) {
                    $data['show_party'] = 1;
                }
                $data = $data_decode->original->data;
                $final_data = array();
                foreach ($data as $object) {
                    unset($object->party_name);
                    unset($object->opp_party_name);
                    unset($object->amount);
                    unset($object->opp_party_name);
                    unset($object->DT_RowIndex);

                    $collect_data['srn'] = $object->srn;
                    $collect_data['date'] = $object->date;
                    $collect_data['user_name'] = $object->user_name;
                    $collect_data['description'] = $object->note;
                    $collect_data['dr_party_balance'] = $object->dr_party_balance;
                    $collect_data['cr_party_balance'] = $object->cr_party_balance;
                    $collect_data['cbalance'] = $object->cbalance;
                    $collect_data['note'] = $object->note;
                    if (isset($object->status_flag)) {
                        $collect_data['status_flag'] = $object->status_flag;
                    }

                    $final_data[] = $collect_data;
                }
                return Excel::download(new StatementExcelExport($final_data), $req->party_name . '_balance.xlsx');
            }
        }
    }

    public function all_currency_horizontal(Request $req, $excel = null)
    {
        if ($req->view !== 'horizontal') {
            return;
        }

        $types = config('global.transction_type_list');
        $closing_bal = [];

        foreach ($types as $type) {
            if (!$req->ajax()) continue;

            $stringtable = "transaction_$type as t";
            $builder = DB::table($stringtable)
                ->join('users as u', 'u.id', '=', 't.user_id')
                ->join('party as pd', 'pd.srn', '=', 't.dr_party')
                ->join('party as pc', 'pc.srn', '=', 't.cr_party')
                ->orderBy('t.srn', 'asc')
                ->select(
                    't.srn',
                    't.timest',
                    'u.user_name',
                    't.amount',
                    't.note',
                    't.dr_party_balance',
                    't.cr_party_balance',
                    't.dr_party',
                    't.cr_party',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name',
                    't.map',
                    't.attachment',
                    't.long_note'
                );

            $builder->where(function ($query) use ($req) {
                $query->where('t.dr_party', $req->party)
                    ->orWhere('t.cr_party', $req->party);
            });

            if (!empty($req->fromdate) && !empty($req->todate)) {
                $fromdate = Carbon::parse($req->fromdate);
                $todate = Carbon::parse($req->todate);
                $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'))
                    ->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }

            $result_array = $builder->get();
            foreach ($result_array as $data) {
                $result = [
                    'srn'        => $data->srn,
                    'date'       => $data->timest,
                    'user_name'  => $data->user_name,
                    'type'       => $type,
                    'dr_party'   => $data->dr_party,
                    'cr_party'   => $data->cr_party,
                    'note'       => $data->note,
                    'long_note'  => $data->long_note,
                    'attachment' => $data->attachment,
                    'status_flag' => 'confirmed',
                    'match_id'   => '',
                    'cr_party_name' => $data->cr_party_name,
                    'dr_party_name' => $data->dr_party_name,
                ];

                foreach ($types as $otherType) {
                    $result[$otherType . '_credit']   = ' ';
                    $result[$otherType . '_debit']    = ' ';
                    $result[$otherType . '_cbalance'] = ' ';
                }

                if ($data->cr_party == $req->party) {
                    $result[$type . '_debit']    = '-';
                    $result[$type . '_credit']   = $data->amount;
                    $result[$type . '_cbalance'] = $data->cr_party_balance;
                } else {
                    $result[$type . '_debit']    = $data->amount;
                    $result[$type . '_credit']   = '-';
                    $result[$type . '_cbalance'] = $data->dr_party_balance;
                }

                if (!empty($data->map)) {
                    $mapParts = explode('_', $data->map);
                    if (count($mapParts) === 2) {
                        $curtable = $mapParts[0];
                        $map_srn  = $mapParts[1];
                        $result['match_id'] = $map_srn;

                        $currencyTable = "transaction_$curtable";
                        $currencyData = DB::table($currencyTable)->where('map', "{$type}_{$map_srn}")->first();

                        if ($currencyData) {
                            if ($currencyData->cr_party == $req->party) {
                                $result[$curtable . '_debit']    = '-';
                                $result[$curtable . '_credit']   = $currencyData->amount;
                                $result[$curtable . '_cbalance'] = $currencyData->cr_party_balance;
                            } else {
                                $result[$curtable . '_debit']    = $currencyData->amount;
                                $result[$curtable . '_credit']   = '-';
                                $result[$curtable . '_cbalance'] = $currencyData->dr_party_balance;
                            }
                        }
                    }
                }

                $closing_bal[] = $result;
            }

            $pendingQuery = DB::table('pending_transactions as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
                ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
                ->select(
                    'p.id as srn',
                    'u.user_name',
                    'p.tr_amount as amount',
                    'p.note',
                    'p.dr_party as dr_party_id',
                    'p.cr_party as cr_party_id',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name',
                    'p.timest as pending_timest',
                    'p.map as pending_table_map'
                )
                ->where('p.status', 'pending')
                // ->where('p.currency', strtoupper($type))
                ->where(function ($q) use ($req) {
                    $q->where('p.dr_party', $req->party)
                        ->orWhere('p.cr_party', $req->party);
                });

            $currency = strtoupper($type);
            $pendingQuery->where(function ($q) use ($currency) {
                $q->where(function ($sub) use ($currency) {
                    $sub->whereNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                })->orWhere(function ($sub) use ($currency) {
                    $sub->whereNotNull('p.p_tran_id')
                        ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                });
            });

            // Get last confirmed balance for this type
            $transactionTable = "transaction_{$type}";
            $lastConfirmed = DB::table($transactionTable)
                ->where(function ($q) use ($req) {
                    $q->where('dr_party', $req->party)->orWhere('cr_party', $req->party);
                })
                ->orderByDesc('srn')
                ->first();

            $startingBalance = 0;
            if ($lastConfirmed) {
                $startingBalance = ($lastConfirmed->dr_party == $req->party)
                    ? $lastConfirmed->dr_party_balance
                    : $lastConfirmed->cr_party_balance;
            }

            $pendingRaw = $pendingQuery->orderBy('p.id', 'asc')->get();
            $runningBalance = $startingBalance;

            foreach ($pendingRaw as $p) {
                $row = [
                    'srn'         => $p->srn,
                    'date'        => $p->pending_timest,
                    'user_name'   => $p->user_name,
                    'type'        => $type,
                    'dr_party'    => $p->dr_party_id,
                    'cr_party'    => $p->cr_party_id,
                    'note'        => $p->note,
                    'long_note'   => null,
                    'attachment'  => null,
                    'status_flag' => 'pending',
                    'match_id'    => '',
                    'cr_party_name' => $p->cr_party_name,
                    'dr_party_name' => $p->dr_party_name,
                ];

                foreach ($types as $otherType) {
                    $row[$otherType . '_credit']   = ' ';
                    $row[$otherType . '_debit']    = ' ';
                    $row[$otherType . '_cbalance'] = ' ';
                }

                if ($p->dr_party_id == $req->party) {
                    $runningBalance = $runningBalance - $p->amount;
                    $row[$type . '_debit']    = $p->amount;
                    $row[$type . '_credit']   = '-';
                    $row[$type . '_cbalance'] = $runningBalance;
                } else {
                    $runningBalance = $runningBalance + $p->amount;
                    $row[$type . '_debit']    = '-';
                    $row[$type . '_credit']   = $p->amount;
                    $row[$type . '_cbalance'] = $runningBalance;
                }

                $mapParts = explode('_', $p->pending_table_map);
                if (count($mapParts) === 2) {
                    $row['match_id'] = $mapParts[1];
                }

                $closing_bal[] = $row;
            }
        }

        $types = config('global.transction_type_list');
        $mergedMap = [];
        $unmatched = [];
        foreach ($closing_bal as $item) {
            $matchId = $item['match_id'] ?? '';
            if (empty($matchId)) {
                $unmatched[] = $item;
                continue;
            }
            if (!isset($mergedMap[$matchId])) {
                $mergedMap[$matchId] = $item;
            } else {
                $existing = $mergedMap[$matchId];
                foreach ($types as $t) {
                    foreach (['debit', 'credit', 'cbalance'] as $suf) {
                        $key = $t . '_' . $suf;
                        $currVal = $item[$key] ?? ' ';
                        $prevVal = $existing[$key] ?? ' ';
                        if (($prevVal === ' ' || $prevVal === '' || $prevVal === null) && ($currVal !== ' ' && $currVal !== '' && $currVal !== null)) {
                            $existing[$key] = $currVal;
                        }
                    }
                }
                if (strtotime($item['date']) > strtotime($existing['date'])) {
                    $existing['date'] = $item['date'];
                }
                foreach (['note', 'long_note', 'attachment'] as $metaKey) {
                    if (empty($existing[$metaKey]) && !empty($item[$metaKey])) {
                        $existing[$metaKey] = $item[$metaKey];
                    }
                }
                $mergedMap[$matchId] = $existing;
            }
        }

        $mergedArray = array_values(array_merge(array_values($mergedMap), $unmatched));
        usort($mergedArray, function ($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        if ($excel) {
            return $mergedArray;
        }

        return Datatables::of($mergedArray)
            ->addIndexColumn()
            ->make(true);
    }


    // public function statement_list(Request $req)
    // {
    //     if ($req->ajax()) {
    //         $transactionTable = "transaction_{$req->type}";
    //         $partyId = $req->party;

    //         $builder = DB::table("{$transactionTable} as t")
    //             ->join('users as u', 'u.id', '=', 't.user_id')
    //             ->join('party as pd', 'pd.srn', '=', 't.dr_party')
    //             ->join('party as pc', 'pc.srn', '=', 't.cr_party')
    //             ->select(
    //                 't.srn',
    //                 't.timest',
    //                 'u.user_name',
    //                 't.amount',
    //                 't.note',
    //                 't.long_note',
    //                 't.attachment',
    //                 't.dr_party_balance',
    //                 't.cr_party_balance',
    //                 't.dr_party',
    //                 't.cr_party',
    //                 'pd.party_name as dr_party_name',
    //                 'pc.party_name as cr_party_name'
    //             )
    //             ->where(function ($q) use ($partyId) {
    //                 $q->where('t.dr_party', $partyId)->orWhere('t.cr_party', $partyId);
    //             })
    //             // ->orderBy('t.srn', 'asc');
    //             ->orderByDesc('t.srn');

    //         if (!empty($req->fromdate && $req->todate)) {
    //             $fromdate = Carbon::parse($req->fromdate);
    //             $todate = Carbon::parse($req->todate);
    //             $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
    //             $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
    //         }

    //         $confirmedRows = collect();
    //         foreach ($builder->get() as $data) {
    //             $row = [];
    //             $row['srn'] = $data->srn;
    //             $row['user_name'] = $data->user_name;
    //             $row['date'] = $data->timest;
    //             $row['amount'] = $data->amount;
    //             $row['note'] = $data->note;
    //             $row['long_note'] = $data->long_note;
    //             $row['attachment'] = $data->attachment;
    //             $row['status_flag'] = 'confirmed';
    //             if ($data->dr_party == $partyId) {
    //                 $row['cr_party_balance'] = '-';
    //                 $row['dr_party_balance'] = $data->amount;
    //                 $row['cbalance'] = $data->dr_party_balance;
    //                 $row['party_name'] = $data->dr_party_name;
    //                 $row['opp_party_name'] = $data->cr_party_name;
    //             } elseif ($data->cr_party == $partyId) {
    //                 $row['cr_party_balance'] = $data->amount;
    //                 $row['dr_party_balance'] = '-';
    //                 $row['cbalance'] = $data->cr_party_balance;
    //                 $row['party_name'] = $data->cr_party_name;
    //                 $row['opp_party_name'] = $data->dr_party_name;
    //             } else {
    //                 $row['cbalance'] = 0;
    //             }
    //             $confirmedRows->push((object) $row);
    //         }

    //         $pendingQuery = DB::table('pending_transactions as p')
    //             ->join('users as u', 'u.id', '=', 'p.user_id')
    //             ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
    //             ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
    //             ->select(
    //                 'p.id as srn',
    //                 'u.user_name',
    //                 'p.tr_amount as amount',
    //                 'p.note',
    //                 'p.dr_party as dr_party_id',
    //                 'p.cr_party as cr_party_id',
    //                 'pd.party_name as dr_party_name',
    //                 'pc.party_name as cr_party_name',
    //                 'p.timest as pending_timest'
    //             )
    //             ->where('p.status', 'pending')
    //             // ->where('p.currency', strtoupper($req->type))
    //             ->where(function ($q) use ($partyId) {
    //                 $q->where('p.dr_party', $partyId)->orWhere('p.cr_party', $partyId);
    //             });
    //         if (!empty($req->type)) {
    //             $currency = strtoupper($req->type);
    //             $pendingQuery->where(function ($q) use ($currency) {
    //                 $q->where(function ($sub) use ($currency) {
    //                     $sub->whereNull('p.p_tran_id')
    //                         ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
    //                 })->orWhere(function ($sub) use ($currency) {
    //                     $sub->whereNotNull('p.p_tran_id')
    //                         ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
    //                 });
    //             });
    //         }

    //         $pendingRows = collect();
    //         $pendingRaw = $pendingQuery->orderByDesc('p.id')->get();
    //         foreach ($pendingRaw as $p) {
    //             $lastDr = DB::table($transactionTable)
    //                 ->where(function ($q) use ($p) {
    //                     $q->where('dr_party', $p->dr_party_id)->orWhere('cr_party', $p->dr_party_id);
    //                 })
    //                 ->orderByDesc('srn')->first();

    //             $lastCr = DB::table($transactionTable)
    //                 ->where(function ($q) use ($p) {
    //                     $q->where('dr_party', $p->cr_party_id)->orWhere('cr_party', $p->cr_party_id);
    //                 })
    //                 ->orderByDesc('srn')->first();

    //             $lastDrBal = $lastDr ? ($lastDr->dr_party == $p->dr_party_id ? $lastDr->dr_party_balance : $lastDr->cr_party_balance) : 0;
    //             $lastCrBal = $lastCr ? ($lastCr->cr_party == $p->cr_party_id ? $lastCr->cr_party_balance : $lastCr->dr_party_balance) : 0;

    //             $row = [];
    //             $row['srn'] = $p->srn;
    //             $row['user_name'] = $p->user_name;
    //             $row['date'] = $p->pending_timest;
    //             $row['amount'] = $p->amount;
    //             $row['note'] = $p->note;
    //             $row['long_note'] = null;
    //             $row['attachment'] = null;
    //             $row['status_flag'] = 'pending';
    //             // dd($row);
    //             if ($p->dr_party_id == $partyId) {
    //                 $row['cr_party_balance'] = '-';
    //                 $row['dr_party_balance'] = $p->amount;
    //                 $row['cbalance'] = $lastDrBal - $p->amount;
    //                 $row['party_name'] = $p->dr_party_name;
    //                 $row['opp_party_name'] = $p->cr_party_name;
    //             } else {
    //                 $row['cr_party_balance'] = $p->amount;
    //                 $row['dr_party_balance'] = '-';
    //                 $row['cbalance'] = $lastCrBal + $p->amount;
    //                 $row['party_name'] = $p->cr_party_name;
    //                 $row['opp_party_name'] = $p->dr_party_name;
    //             }
    //             $pendingRows->push((object) $row);
    //         }

    //         $pendingMap = [];
    //         foreach ($pendingRows as $p) {
    //             $base = DB::table($transactionTable)
    //                 ->where(function ($q) use ($partyId) {
    //                     $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
    //                 })
    //                 ->orderByDesc('srn')
    //                 ->first();
    //             $pendingMap[$base->srn ?? 'no_base'][] = $p;
    //         }

    //         $final = collect();
    //         if (!empty($pendingMap['no_base'])) {
    //             // foreach ($pendingMap['no_base'] as $p) $final->push($p);
    //             $noBasePending = collect($pendingMap['no_base']);
    //             $final = $noBasePending->merge($final);
    //         }

    //         foreach ($confirmedRows as $record) {
    //             if (!empty($pendingMap[$record->srn])) {
    //                 foreach ($pendingMap[$record->srn] as $p) $final->push($p);
    //             }
    //             $final->push($record);
    //         }

    //         return Datatables::of($final)
    //             ->filter(function ($instance) use ($req) {

    //                 if ($req->has('search') && !empty($req->search['value'])) {

    //                     $search = strtolower($req->search['value']);

    //                     $instance->collection = $instance->collection->filter(function ($row) use ($search) {

    //                         $r = (array)$row;

    //                         return
    //                             str_contains(strtolower((string)($r['srn'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['user_name'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['amount'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['dr_party_balance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['cr_party_balance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['cbalance'] ?? '')), $search) ||
    //                             str_contains(strtolower((string)($r['note'] ?? '')), $search);
    //                     });
    //                 }
    //             })

    //             ->addColumn('attachment', function ($row) use ($req) {
    //                 if (!empty($row->attachment)) {
    //                     $url = route('transaction.view.attachment', [
    //                         'id'   => Crypt::encrypt($row->srn),
    //                         'type' => $req->type,
    //                     ]);
    //                     return '<a href="' . $url . '" target="_blank" class="btn btn-success btn-sm">View</a>';
    //                 }
    //                 return '-';
    //             })
    //             ->addIndexColumn()
    //             ->rawColumns(['attachment'])
    //             ->make(true);
    //     }
    //     $data['req_type'] = $req->type;
    //     $data['title'] = 'statement_list';
    //     return view('Admin.Master.statement_list', $data);
    // }

    public function statement_list(Request $req)
    {
        if ($req->ajax()) {
            $transactionTable = "transaction_{$req->type}";
            $partyId = $req->party;

            $builder = DB::table("{$transactionTable} as t")
                ->join('users as u', 'u.id', '=', 't.user_id')
                ->join('party as pd', 'pd.srn', '=', 't.dr_party')
                ->join('party as pc', 'pc.srn', '=', 't.cr_party')
                ->select(
                    't.srn',
                    't.timest',
                    'u.user_name',
                    't.amount',
                    't.note',
                    't.long_note',
                    't.attachment',
                    't.dr_party_balance',
                    't.cr_party_balance',
                    't.dr_party',
                    't.cr_party',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name'
                )
                ->where(function ($q) use ($partyId) {
                    $q->where('t.dr_party', $partyId)->orWhere('t.cr_party', $partyId);
                })
                ->orderByDesc('t.srn');

            if (!empty($req->fromdate && $req->todate)) {
                $fromdate = Carbon::parse($req->fromdate);
                $todate = Carbon::parse($req->todate);
                $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }

            $confirmedRows = collect();
            foreach ($builder->get() as $data) {
                $row = [];
                $row['srn'] = $data->srn;
                $row['user_name'] = $data->user_name;
                $row['date'] = $data->timest;
                $row['amount'] = $data->amount;
                $row['note'] = $data->note;
                $row['long_note'] = $data->long_note;
                $row['attachment'] = $data->attachment;
                $row['status_flag'] = 'confirmed';
                $row['cr_party_name'] = $data->cr_party_name;
                $row['dr_party_name'] = $data->dr_party_name;
                if ($data->dr_party == $partyId) {
                    $row['cr_party_balance'] = '-';
                    $row['dr_party_balance'] = $data->amount;
                    $row['cbalance'] = $data->dr_party_balance;
                    $row['party_name'] = $data->dr_party_name;
                    $row['opp_party_name'] = $data->cr_party_name;
                } elseif ($data->cr_party == $partyId) {
                    $row['cr_party_balance'] = $data->amount;
                    $row['dr_party_balance'] = '-';
                    $row['cbalance'] = $data->cr_party_balance;
                    $row['party_name'] = $data->cr_party_name;
                    $row['opp_party_name'] = $data->dr_party_name;
                } else {
                    $row['cbalance'] = 0;
                }
                $confirmedRows->push((object) $row);
            }

            // Get last confirmed balance ONCE
            $lastConfirmed = DB::table($transactionTable)
                ->where(function ($q) use ($partyId) {
                    $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
                })
                ->orderByDesc('srn')
                ->first();

            $startingBalance = 0;
            if ($lastConfirmed) {
                $startingBalance = ($lastConfirmed->dr_party == $partyId)
                    ? $lastConfirmed->dr_party_balance
                    : $lastConfirmed->cr_party_balance;
            }

            $pendingQuery = DB::table('pending_transactions as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->join('party as pd', 'pd.srn', '=', 'p.dr_party')
                ->join('party as pc', 'pc.srn', '=', 'p.cr_party')
                ->select(
                    'p.id as srn',
                    'u.user_name',
                    'p.tr_amount as amount',
                    'p.note',
                    'p.dr_party as dr_party_id',
                    'p.cr_party as cr_party_id',
                    'pd.party_name as dr_party_name',
                    'pc.party_name as cr_party_name',
                    'p.timest as pending_timest'
                )
                ->where('p.status', 'pending')
                ->where(function ($q) use ($partyId) {
                    $q->where('p.dr_party', $partyId)->orWhere('p.cr_party', $partyId);
                });

            if (!empty($req->type)) {
                $currency = strtoupper($req->type);
                $pendingQuery->where(function ($q) use ($currency) {
                    $q->where(function ($sub) use ($currency) {
                        $sub->whereNull('p.p_tran_id')
                            ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                    })->orWhere(function ($sub) use ($currency) {
                        $sub->whereNotNull('p.p_tran_id')
                            ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                    });
                });
            }

            $pendingRows = collect();
            $pendingRaw = $pendingQuery->orderBy('p.id', 'asc')->get(); // ASC for sequential calculation

            // Calculate balance sequentially
            $runningBalance = $startingBalance;

            foreach ($pendingRaw as $p) {
                $row = [];
                $row['srn'] = $p->srn;
                $row['user_name'] = $p->user_name;
                $row['date'] = $p->pending_timest;
                $row['amount'] = $p->amount;
                $row['note'] = $p->note;
                $row['long_note'] = null;
                $row['attachment'] = null;
                $row['status_flag'] = 'pending';
                $row['cr_party_name'] = $p->cr_party_name;
                $row['dr_party_name'] = $p->dr_party_name;

                if ($p->dr_party_id == $partyId) {
                    // Debit: subtract
                    $runningBalance = $runningBalance - $p->amount;
                    $row['cr_party_balance'] = '-';
                    $row['dr_party_balance'] = $p->amount;
                    $row['cbalance'] = $runningBalance;
                    $row['party_name'] = $p->dr_party_name;
                    $row['opp_party_name'] = $p->cr_party_name;
                } else {
                    // Credit: add
                    $runningBalance = $runningBalance + $p->amount;
                    $row['cr_party_balance'] = $p->amount;
                    $row['dr_party_balance'] = '-';
                    $row['cbalance'] = $runningBalance;
                    $row['party_name'] = $p->cr_party_name;
                    $row['opp_party_name'] = $p->dr_party_name;
                }

                $pendingRows->push((object) $row);
            }

            // Reverse for display (newest first)
            $pendingRows = $pendingRows->reverse();

            $pendingMap = [];
            foreach ($pendingRows as $p) {
                $base = DB::table($transactionTable)
                    ->where(function ($q) use ($partyId) {
                        $q->where('dr_party', $partyId)->orWhere('cr_party', $partyId);
                    })
                    ->orderByDesc('srn')
                    ->first();
                $pendingMap[$base->srn ?? 'no_base'][] = $p;
            }

            $final = collect();
            if (!empty($pendingMap['no_base'])) {
                $noBasePending = collect($pendingMap['no_base']);
                $final = $noBasePending->merge($final);
            }

            foreach ($confirmedRows as $record) {
                if (!empty($pendingMap[$record->srn])) {
                    foreach ($pendingMap[$record->srn] as $p) $final->push($p);
                }
                $final->push($record);
            }

            return Datatables::of($final)
                ->filter(function ($instance) use ($req) {
                    if ($req->has('search') && !empty($req->search['value'])) {
                        $search = strtolower($req->search['value']);
                        $instance->collection = $instance->collection->filter(function ($row) use ($search) {
                            $r = (array)$row;
                            return
                                str_contains(strtolower((string)($r['srn'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['user_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['amount'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['dr_party_balance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cr_party_balance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cbalance'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['dr_party_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['cr_party_name'] ?? '')), $search) ||
                                str_contains(strtolower((string)($r['note'] ?? '')), $search);
                        });
                    }
                })
                ->addColumn('attachment', function ($row) use ($req) {
                    if (!empty($row->attachment)) {
                        $url = route('transaction.view.attachment', [
                            'id'   => Crypt::encrypt($row->srn),
                            'type' => $req->type,
                        ]);
                        return '<a href="' . $url . '" target="_blank" class="btn btn-success btn-sm">View</a>';
                    }
                    return '-';
                })
                ->addIndexColumn()
                ->rawColumns(['attachment'])
                ->make(true);
        }

        $data['req_type'] = $req->type;
        $data['title'] = 'statement_list';
        return view('Admin.Master.statement_list', $data);
    }


    public function all_statementPdf(Request $req)
    {
        $types = config('global.transction_type_list');
        $closing_bal = array();
        if ($req->view == "horizontal") {
            $result = $this->all_currency_horizontal($req, 'excel');
            $partyName['party_name'] = $req->party_name;
            if (!empty($req->fromdate && $req->todate)) {
                $partyName['from_date'] = $req->fromdate;
                $partyName['to_date'] = $req->todate;
            }
            $data['types'] = $types;
            $data['data'] = $result;
            $pdf = PDF::loadView('Admin.Master.AllCurHorizontalPdf', $data, $partyName);
            return $pdf->download($req->party_name . '_Statements.pdf');
        }
        foreach ($types as $type) {
            if ($req->ajax()) {
                $closing_bal = array();
                $stringtable = "transaction_$type as t";
                if ($req->ajax()) {
                    $builder = DB::table($stringtable);
                    $builder->join('users as u', 'u.id', '=', 't.user_id');
                    $builder->join('party as pd', 'pd.srn', '=', 't.dr_party');
                    $builder->join('party as pc', 'pc.srn', '=', 't.cr_party');
                    $builder->orderBy('srn', 'asc');
                    $builder->select('t.srn', 't.timest', 'u.user_name', 't.amount', 't.note', 't.dr_party_balance', 't.cr_party_balance', 't.dr_party', 't.cr_party', 'pd.party_name as dr_party_name', 'pc.party_name as cr_party_name');
                    $selections = array($req->party);
                    $builder->where(function ($query) use ($selections) {
                        foreach ($selections as $selection) {
                            $query->where('t.dr_party', $selection);
                            $query->orWhere('t.cr_party', $selection);
                        }
                    });
                    if (!empty($req->fromdate && $req->todate)) {
                        $fromdate = Carbon::parse($req->fromdate);
                        $todate = Carbon::parse($req->todate);
                        $builder->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                        $builder->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
                    }
                    $result_array = $builder->get();

                    if (!empty($result_array)) {
                        foreach ($result_array as $data) {
                            $result['srn'] = $data->srn;
                            $result['date'] = $data->timest;
                            $result['user_name'] = $data->user_name;

                            $result['description'] = $data->note;
                            if ($data->cr_party == $req->party) {
                                $result['cr_party_balance'] = '-';
                                $result['dr_party_balance'] = $data->amount;
                                $result['cbalance'] = $data->cr_party_balance;
                                if (isset($req->show_party)) {
                                    $result['party_name'] = $data->dr_party_name;
                                    $result['opp_party_name'] = $data->cr_party_name;
                                }
                            } else if ($data->dr_party == $req->party) {
                                $result['cr_party_balance'] = $data->amount;
                                $result['dr_party_balance'] = '-';
                                $result['cbalance'] = $data->dr_party_balance;
                            } else {
                                $result['cbalance'] = 0;
                            }
                            $result['note'] = $data->note;
                            $result['status_flag'] = 'confirmed';
                            $closing_bal[] = $result;
                        }
                    }
                    $pendingQuery = DB::table('pending_transactions as p')
                        ->join('users as u', 'u.id', '=', 'p.user_id')
                        ->select('p.id as srn', 'u.user_name', 'p.tr_amount as amount', 'p.note', 'p.dr_party as dr_party_id', 'p.cr_party as cr_party_id')
                        ->where('p.status', 'pending')
                        ->where(function ($q) use ($req) {
                            $q->where('p.dr_party', $req->party)->orWhere('p.cr_party', $req->party);
                        });
                    $currency = strtoupper($type);
                    $pendingQuery->where(function ($q) use ($currency) {
                        $q->where(function ($sub) use ($currency) {
                            $sub->whereNull('p.p_tran_id')
                                ->whereRaw("SUBSTRING_INDEX(p.currency, '-', 1) = ?", [$currency]);
                        })->orWhere(function ($sub) use ($currency) {
                            $sub->whereNotNull('p.p_tran_id')
                                ->whereRaw("SUBSTRING_INDEX(p.currency, '-', -1) = ?", [$currency]);
                        });
                    });

                    $pendingRows = $pendingQuery->orderByDesc('p.id')->get();
                    foreach ($pendingRows as $p) {
                        $transactionTable = "transaction_{$type}";
                        $lastDr = DB::table($transactionTable)
                            ->where(function ($q) use ($p) {
                                $q->where('dr_party', $p->dr_party_id)->orWhere('cr_party', $p->dr_party_id);
                            })
                            ->orderByDesc('srn')->first();
                        $lastCr = DB::table($transactionTable)
                            ->where(function ($q) use ($p) {
                                $q->where('dr_party', $p->cr_party_id)->orWhere('cr_party', $p->cr_party_id);
                            })
                            ->orderByDesc('srn')->first();

                        $lastDrBal = $lastDr ? ($lastDr->dr_party == $p->dr_party_id ? $lastDr->dr_party_balance : $lastDr->cr_party_balance) : 0;
                        $lastCrBal = $lastCr ? ($lastCr->cr_party == $p->cr_party_id ? $lastCr->cr_party_balance : $lastCr->dr_party_balance) : 0;

                        $row = [];
                        $row['srn'] = $p->srn;
                        $row['date'] = null;
                        $row['user_name'] = $p->user_name;
                        $row['description'] = $p->note;
                        if ($p->dr_party_id == $req->party) {
                            $row['cr_party_balance'] = '-';
                            $row['dr_party_balance'] = $p->amount;
                            $row['cbalance'] = $lastDrBal - $p->amount;
                        } else {
                            $row['cr_party_balance'] = $p->amount;
                            $row['dr_party_balance'] = '-';
                            $row['cbalance'] = $lastCrBal + $p->amount;
                        }
                        $row['note'] = $p->note;
                        $row['status_flag'] = 'pending';
                        $closing_bal[] = $row;
                    }
                }
            }
            $cur_types['cur_type'][$type] = $closing_bal;
        }
        $partyName['party_name'] = $req->party_name;
        if (!empty($req->fromdate && $req->todate)) {
            $partyName['from_date'] = $req->fromdate;
            $partyName['to_date'] = $req->todate;
        }
        if (isset($req->show_party)) {
            $cur_types['show_party'] = 1;
        }
        $pdf = PDF::loadView('Admin.Master.all_cur_statementPdf', $cur_types, $partyName);
        return $pdf->download($req->party_name . '_Statements.pdf');
    }

    public function statementPdf(Request $req)
    {
        if (!empty($req)) {
            $result = $this->statement_list($req);
            $data_encode = json_encode($result);
            $data_decode = json_decode($data_encode);

            $partyName['party_name'] = $req->party_name;
            $partyName['type'] = $req->type;
            if (!empty($req->fromdate && $req->todate)) {
                $partyName['from_date'] = $req->fromdate;
                $partyName['to_date'] = $req->todate;
            }
            if (isset($req->show_party)) {
                $data['show_party'] = 1;
            }
            $data['statements'] = $data_decode->original->data;
            $pdf = PDF::loadView('Admin.Master.statementPdf', $data, $partyName);
            return $pdf->download($req->party_name . '_Statement.pdf');
        }
    }

    public function statement_checkup(Request $req)
    {
        if ($req->ajax()) {
            $closing_bal = array();
            $error_log = array();
            $parties = DB::table('party')->select('srn as party_id')->get();
            $stringtable = "transaction_$req->type as t";

            foreach ($parties as $key => $party) {
                $builder = DB::table($stringtable);
                $builder->join('users as u', 'u.id', '=', 't.user_id');
                $builder->join('party as pd', 'pd.srn', '=', 't.dr_party');
                $builder->join('party as pc', 'pc.srn', '=', 't.cr_party');
                $builder->orderBy('srn', 'asc');
                $builder->select('t.srn', 't.timest', 'u.user_name', 't.amount', 't.note', 't.dr_party_balance', 't.cr_party_balance', 't.dr_party', 't.cr_party', 'pd.party_name as dr_party_name', 'pc.party_name as cr_party_name');
                $selections = array($party->party_id);
                $builder->where(function ($query) use ($selections) {
                    foreach ($selections as $selection) {
                        $query->where('t.dr_party', $selection);
                        $query->orWhere('t.cr_party', $selection);
                    }
                });
                $result_array = $builder->get();
                if (!empty($result_array) && count($result_array) > 1) {
                    foreach ($result_array as $state_key => $data) {
                        $result = [];
                        $result['srn'] = $data->srn;
                        $result['transfer_amount'] = $data->amount;
                        if ($data->dr_party == $party->party_id) {
                            $result['cr_party_balance'] = $data->cr_party_balance;
                            $result['dr_party_balance'] = $data->dr_party_balance;
                            $result['cbalance'] = $data->dr_party_balance;
                            $result['is_credit'] = false;
                            $result['is_debit'] = true;
                        } else if ($data->cr_party == $party->party_id) {
                            $result['cr_party_balance'] = $data->cr_party_balance;
                            $result['dr_party_balance'] = $data->dr_party_balance;
                            $result['cbalance'] = $data->cr_party_balance;
                            $result['is_credit'] = true;
                            $result['is_debit'] = false;
                        } else {
                            $result['cbalance'] = 0;
                        }
                        if (!empty($result_array[$state_key + 1])) {
                            $state_keyresult = $result_array[$state_key + 1];
                            $result['state_key'] = [];
                            $result['state_key']['srn'] = $state_keyresult->srn;
                            $result['state_key']['dr_party_name'] = $state_keyresult->dr_party_name . ' | ' . $state_keyresult->dr_party;
                            $result['state_key']['cr_party_name'] = $state_keyresult->cr_party_name . ' | ' . $state_keyresult->cr_party;
                            if ($state_keyresult->dr_party == $party->party_id) {
                                $result['state_key']['transfer_amount'] = $state_keyresult->amount;
                                $result['state_key']['dr_party_balance'] = $state_keyresult->dr_party_balance;
                                $result['state_key']['cr_party_balance'] = $state_keyresult->cr_party_balance;
                                $result['state_key']['cbalance'] = $state_keyresult->dr_party_balance;
                                $result['state_key']['is_credit'] = false;
                                $result['state_key']['is_debit'] = true;
                            } else if ($state_keyresult->cr_party == $party->party_id) {
                                $result['state_key']['transfer_amount'] = $state_keyresult->amount;
                                $result['state_key']['cr_party_balance'] = $state_keyresult->cr_party_balance;
                                $result['state_key']['dr_party_balance'] = $state_keyresult->dr_party_balance;
                                $result['state_key']['cbalance'] = $state_keyresult->cr_party_balance;
                                $result['state_key']['is_credit'] = true;
                                $result['state_key']['is_debit'] = false;
                            } else {
                                $result['state_key']['cbalance'] = 0;
                            }
                        }
                        $closing_bal[] = $result;
                    }
                }
            }
            foreach ($closing_bal as $entry) {
                if (isset($entry['state_key'])) {
                    $balance = $entry['cbalance'];
                    if ($entry['state_key']['is_debit'] == true) {
                        if ($entry['state_key']['dr_party_balance'] == $entry['state_key']['cbalance']) {
                            if ($balance - $entry['state_key']['transfer_amount'] != $entry['state_key']['cbalance']) {
                                $entry['state_key']['actual_cbalance'] = $balance - $entry['state_key']['transfer_amount'];
                                $error_log[] = $entry;
                            }
                        }
                    }
                    if ($entry['state_key']['is_credit'] == true) {
                        if ($entry['state_key']['cr_party_balance'] == $entry['state_key']['cbalance']) {
                            if ($balance + $entry['state_key']['transfer_amount'] != $entry['state_key']['cbalance']) {
                                $entry['state_key']['actual_cbalance'] = $balance + $entry['state_key']['transfer_amount'];
                                $error_log[] = $entry;
                            }
                        }
                    }
                }
            }
            $final_data = collect($error_log);
            return Datatables::of($final_data)
                ->filter(function ($collection) use ($req) {
                    if ($req->has('search') && !empty($req->search['value'])) {
                        $search = strtolower($req->search['value']);
                        $collection->collection = $collection->collection->filter(function ($row) use ($search) {

                            $match = str_contains(strtolower($row['srn'] ?? ''), $search)
                                || str_contains(strtolower($row['cbalance'] ?? ''), $search)
                                || str_contains(strtolower($row['transfer_amount'] ?? ''), $search)
                                || str_contains(strtolower($row['dr_party_balance'] ?? ''), $search)
                                || str_contains(strtolower($row['cr_party_balance'] ?? ''), $search);

                            // Check nested state_key
                            if (isset($row['state_key'])) {
                                $state = $row['state_key'];
                                $match = $match
                                    || str_contains(strtolower($state['srn'] ?? ''), $search)
                                    || str_contains(strtolower($state['dr_party_name'] ?? ''), $search)
                                    || str_contains(strtolower($state['cr_party_name'] ?? ''), $search)
                                    || str_contains(strtolower($state['transfer_amount'] ?? ''), $search)
                                    || str_contains(strtolower($state['cbalance'] ?? ''), $search)
                                    || str_contains(strtolower(isset($state['is_debit']) ? ($state['is_debit'] ? 'true' : 'false') : ''), $search)
                                    || str_contains(strtolower($state['actual_cbalance'] ?? ''), $search);
                            }

                            return $match;
                        });
                    }
                })
                ->addIndexColumn()
                ->make(true);
        }
        $title['title'] = "statement_checkup";
        return view('Admin.Master.statement_checkup', $title);
    }

    public function commission_transfer(Request $req)
    {
        if ($req->ajax()) {
            $type = $req->type;
            $data = DB::table("transaction_$type as t");
            $data->join('party as pd', 'pd.srn', '=', 't.dr_party');
            $data->join('party as pc', 'pc.srn', '=', 't.cr_party');
            $data->select('t.srn', 'pd.party_name as dr_party', 'pc.party_name as cr_party', 't.amount', 't.note', 't.dr_party_balance', 't.cr_party_balance');
            $data->where('t.info', 5);
            if (!empty($req->fromdate && $req->todate)) {
                $fromdate = Carbon::parse($req->fromdate);
                $todate = Carbon::parse($req->todate);
                $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }
            if (!empty($req->fromdate) && empty($req->todate)) {
                $fromdate = Carbon::parse($req->fromdate);
                $todate = Carbon::parse($req->todate);
                $data->whereDate('t.timest', '=', $fromdate->format('Y-m-d'));
            }
            $data->get();

            return Datatables::of($data)
                ->filter(function ($query) use ($req) {
                    if ($req->has('search') && !empty($req->search['value'])) {
                        $search = $req->search['value'];
                        $query->where(function ($q) use ($search) {
                            $q->where('t.srn', 'like', "%{$search}%")
                                ->orWhere('pd.party_name', 'like', "%{$search}%")
                                ->orWhere('pc.party_name', 'like', "%{$search}%")
                                ->orWhere('t.amount', 'like', "%{$search}%")
                                ->orWhere('t.note', 'like', "%{$search}%")
                                ->orWhere('t.dr_party_balance', 'like', "%{$search}%")
                                ->orWhere('t.cr_party_balance', 'like', "%{$search}%");
                        });
                    }
                })
                ->addIndexColumn()
                ->make(true);
        }
        $title['title'] = "commission_transfer";
        return view('Admin.Master.commission_transfer', $title);
    }

    public function getPartyBal(Request $req)
    {
        if ($req->ajax()) {
            if ($req->id) {
                $stringtable = config('global.transction_type_list');
                $data = DB::table('party as p');
                $data->join('users as u', 'u.id', '=', 'p.user_id');
                $data->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details');
                $data->where('p.srn', $req->id);
                $party = $data->first();
                $result = [];
                if ($party) {
                    foreach ($stringtable as $table_type) {
                        $data = DB::table("transaction_$table_type");
                        $data->orderBy('srn', 'DESC');
                        $data->where('dr_party', $party->srn);
                        $data->orWhere('cr_party', $party->srn);
                        $trans_array_inr = $data->first();

                        if (empty($trans_array_inr)) {
                            $result[$table_type . '_partybal'] = 0;
                        } else {
                            if ($trans_array_inr->dr_party == $party->srn) {
                                $result[$table_type . '_partybal'] = $trans_array_inr->dr_party_balance;
                            } else if ($trans_array_inr->cr_party == $party->srn) {
                                $result[$table_type . '_partybal'] = $trans_array_inr->cr_party_balance;
                            } else {
                                $result[$table_type . '_partybal'] = 0;
                            }
                        }
                    }

                    $pendingRows = DB::table('pending_transactions')
                        ->where('status', 'pending')
                        ->where(function ($q) use ($party) {
                            $q->where('dr_party', $party->srn)
                                ->orWhere('cr_party', $party->srn);
                        })
                        ->get();

                    $pendingAdjustments = [];

                    foreach ($pendingRows as $p) {
                        // Handle both normal and exchange currency (like INR-USD)
                        if (strpos($p->currency, '-') !== false) {
                            [$left, $right] = explode('-', $p->currency);
                            $currencyKey = is_null($p->p_tran_id)
                                ? strtolower(trim($left))
                                : strtolower(trim($right));
                        } else {
                            $currencyKey = strtolower(trim($p->currency));
                        }

                        // Debit reduces, credit adds
                        if ($p->dr_party == $party->srn) {
                            $pendingAdjustments[$currencyKey] = ($pendingAdjustments[$currencyKey] ?? 0) - (float)$p->tr_amount;
                        } elseif ($p->cr_party == $party->srn) {
                            $pendingAdjustments[$currencyKey] = ($pendingAdjustments[$currencyKey] ?? 0) + (float)$p->tr_amount;
                        }
                    }

                    // ✅ Step 3: Merge pending adjustments into final balance
                    foreach ($stringtable as $table_type) {
                        $adjustment = $pendingAdjustments[$table_type] ?? 0;
                        $result[$table_type . '_partybal'] = ($result[$table_type . '_partybal'] ?? 0) + $adjustment;
                    }

                    $msg = array('st' => 'success', 'msg' => 'Party Balance', 'data' => $result);
                } else {
                    $msg = array('st' => 'failed', 'msg' => 'Party not found');
                }
            } else {
                $msg = array('st' => 'failed', 'msg' => 'Requested not found');
            }
            return response()->json($msg);
        }
    }
    // public function getPartyBal(Request $req)
    // {
    //     if ($req->ajax()) {
    //         if ($req->id) {
    //             $stringtable = config('global.transction_type_list');
    //             $data = DB::table('party as p');
    //             $data->join('users as u', 'u.id', '=', 'p.user_id');
    //             $data->select('p.srn', 'u.user_name', 'p.party_name', 'p.ac_number', 'p.details');
    //             $data->where('p.srn', $req->id);
    //             $party = $data->first();
    //             if ($party) {
    //                 foreach ($stringtable as $table_type) {
    //                     $data = DB::table("transaction_$table_type");
    //                     $data->orderBy('srn', 'DESC');
    //                     $data->where('dr_party', $party->srn);
    //                     $data->orWhere('cr_party', $party->srn);
    //                     $trans_array_inr = $data->first();

    //                     if (empty($trans_array_inr)) {
    //                         $result[$table_type . '_partybal'] = 0;
    //                     } else {
    //                         if ($trans_array_inr->dr_party == $party->srn) {
    //                             $result[$table_type . '_partybal'] = $trans_array_inr->dr_party_balance;
    //                         } else if ($trans_array_inr->cr_party == $party->srn) {
    //                             $result[$table_type . '_partybal'] = $trans_array_inr->cr_party_balance;
    //                         } else {
    //                             $result[$table_type . '_partybal'] = 0;
    //                         }
    //                     }
    //                 }
    //                 $msg = array('st' => 'success', 'msg' => 'Party Balance', 'data' => $result);
    //             } else {
    //                 $msg = array('st' => 'failed', 'msg' => 'Party not found');
    //             }
    //         } else {
    //             $msg = array('st' => 'failed', 'msg' => 'Requested not found');
    //         }
    //         return response()->json($msg);
    //     }
    // }

    public function delete_entry(Request $req)
    {
        if ($req) {
            $table_name = "transaction_$req->table_name";
            $builder = DB::table($table_name);
            $builder->select('*');
            $builder->orderBy('srn', 'desc');
            $data = $builder->first();

            if ($data) {
                if (!empty($data->map)) {
                    if ($data->map == $req->map && $data->srn == $req->srn) {
                        $mapParts = explode('_', $data->map);
                        if (count($mapParts) === 2) {
                            $curTable = $mapParts[0];
                            $map_txn = $mapParts[1];
                            $map = $req->table_name . '_' . $map_txn;

                            $opp_currencyTable = "transaction_$curTable";

                            $builder = DB::table($opp_currencyTable);
                            $builder->select('*');
                            $builder->orderBy('srn', 'desc');
                            $result = $builder->first();

                            if ($result) {
                                if ($result->map == $map) {
                                    DB::table($table_name)->where(['srn' => $req->srn, 'map' => $req->map])->delete();
                                    DB::table($opp_currencyTable)->where('map', $map)->delete();

                                    $msg = array('st' => 'success', 'msg' => 'Entry deleted.');
                                    return response()->json($msg);
                                } else {
                                    $msg = array('st' => 'failed', 'msg' => 'Can not delete this Entry.');
                                    return response()->json($msg);
                                }
                            }
                        }
                    }
                } else {
                    if ($data->srn == $req->srn) {
                        DB::table($table_name)->where('srn', $req->srn)->delete();

                        $msg = array('st' => 'success', 'msg' => 'Entry deleted.');
                        return response()->json($msg);
                    } else {

                        $msg = array('st' => 'failed', 'msg' => 'Can not delete this Entry.');
                        return response()->json($msg);
                    }
                }
            }
        }
    }

    //original function
    // public function convert(Request $request, $convert_type, $type)
    // {
    //     if (Schema::hasTable("transaction_$type")) {
    //         if ($convert_type == 'purchase') {
    //             $conversionInfo = $this->utils->getConversionInfo('inr', $type);
    //             $data['fromCurrency'] = 'inr';
    //             $data['toCurrency'] = $type;
    //             $data['convert_type'] = $convert_type;

    //         }
    //         if ($convert_type == 'sales') {
    //             $conversionInfo = $this->utils->getConversionInfo($type, 'inr');
    //             $data['fromCurrency'] = $type;
    //             $data['toCurrency'] = 'inr';
    //             $data['convert_type'] = $convert_type;
    //         }
    //         if ($request->ajax()) {

    //             $data = DB::table("transaction_inr as t");
    //             $data->join('party as p', 'p.srn', '=', 't.dr_party');
    //             $data->join('users as u', 'u.id', '=', 't.user_id');
    //             $data->select('t.srn', 't.timest', 't.amount', 'p.party_name', 't.note', 't.cr_party_balance', 'u.user_name');
    //             $data->where('t.info', $conversionInfo['info']);
    //             $data->orderBy('srn', 'asc');

    //             if (!empty($request->fromdate)) {
    //                 $fromdate = Carbon::parse($request->fromdate);
    //                 $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
    //             }

    //             if (!empty($request->todate)) {
    //                 $todate = Carbon::parse($request->todate);
    //                 $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
    //             }
    //             if ($request->user) {
    //                 $data->where('u.user_name', $request->user);
    //             }
    //             $final_result = array();
    //             $inr_result_coll = $data->get();
    //             $inr_result = $inr_result_coll->toArray();

    //             $data = DB::table("transaction_$type as t");
    //             $data->join('party as p', 'p.srn', '=', 't.dr_party');
    //             $data->join('users as u', 'u.id', '=', 't.user_id');
    //             $data->select('t.srn', 't.timest', 't.amount as ' . $type . '_amount', 'u.user_name', 'p.party_name');

    //             $data->where('info', $conversionInfo['info']);
    //             $data->orderBy('srn', 'asc');

    //             if (!empty($request->fromdate)) {
    //                 $fromdate = Carbon::parse($request->fromdate);
    //                 $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
    //             }

    //             if (!empty($request->todate)) {
    //                 $todate = Carbon::parse($request->todate);
    //                 $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
    //             }
    //             if ($request->user) {
    //                 $data->where('u.user_name', $request->user);
    //             }

    //             $cur_result_coll = $data->get();
    //             $cur_result = $cur_result_coll->toArray();
    //             if (!empty($inr_result && $cur_result)) {
    //                 foreach ($inr_result as $key => $inr_data) {
    //                     $date = date('d-m-Y', strtotime($inr_data->timest));
    //                     $result['srn'] = $inr_data->srn;
    //                     $result['timest'] = $date;
    //                     $result['amount'] = $inr_data->amount;
    //                     $result['user_name'] = $inr_data->user_name;
    //                     $result['party_name'] = $convert_type == 'purchase' ? $inr_data->party_name : $cur_result[$key]->party_name;
    //                     $result['note'] = $inr_data->note;
    //                     $result[$type . '_amount'] = $cur_result[$key]->{$type . '_amount'};
    //                     $final_result[] = $result;
    //                 }
    //                 $final__collection = collect($final_result);
    //             } else {
    //                 $final__collection = array();
    //             }
    //             return Datatables::of($final__collection)
    //                 ->addIndexColumn()
    //                 ->make(true);
    //         }
    //         $users = $this->utils->getUsers();
    //         $data['title'] = $convert_type . '_' . $type;
    //         $data['cur_type'] = $type;
    //         $data['users'] = $users;
    //         $types = config('global.transction_type_list');
    //         return view('Admin.Master.convert',compact('data'), $data,$types);
    //     } else {
    //         return abort(404);
    //     }
    // }

    public function convert(Request $request, $convert_type, $type)
    {
        if (Schema::hasTable("transaction_$type")) {
            if ($convert_type == 'purchase') {
                $conversionInfo = $this->utils->getConversionInfo('inr', $type);
                $data['fromCurrency'] = 'inr';
                $data['toCurrency'] = $type;
                $data['convert_type'] = $convert_type;
            }
            if ($convert_type == 'sales') {
                $conversionInfo = $this->utils->getConversionInfo($type, 'inr');
                $data['fromCurrency'] = $type;
                $data['toCurrency'] = 'inr';
                $data['convert_type'] = $convert_type;
            }
            if ($request->ajax()) {
                $data = DB::table("transaction_$type as t");
                $data->join('party as p', 'p.srn', '=', 't.dr_party');
                $data->join('users as u', 'u.id', '=', 't.user_id');
                $data->select('t.srn', 't.timest', 't.amount as ' . $type . '_amount', 'u.user_name', 'p.party_name', 't.note');
                $data->orderBy('srn', 'asc');

                if (!empty($request->fromdate)) {
                    $fromdate = Carbon::parse($request->fromdate);
                    $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
                }

                if (!empty($request->todate)) {
                    $todate = Carbon::parse($request->todate);
                    $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
                }

                if ($request->user) {
                    $data->where('u.user_name', $request->user);
                }

                if ($convert_type == 'purchase') {
                    $data->whereRaw("t.note REGEXP ?", ["exch [a-z]+_" . $type]);
                } elseif ($convert_type == 'sales') {
                    $data->whereRaw("t.note REGEXP ?", ["exch " . $type . "_[a-z]+"]);
                }

                $cur_result_coll = $data->get();
                $cur_result = $cur_result_coll->toArray();

                $final_result = [];

                if (!empty($cur_result)) {
                    foreach ($cur_result as $key => $inr_data) {
                        $note = $inr_data->note ?? '';
                        $amount = 0;
                        if (preg_match('/\b(\d+(?:\.\d+)?)\s*x\b/i', $note, $matches)) {
                            $amount = (float) $matches[1];
                        }
                        $date = date('d-m-Y', strtotime($inr_data->timest));
                        $result['srn'] = $inr_data->srn;
                        $result['timest'] = $date;
                        $result['amount'] = $amount;
                        $result['user_name'] = $inr_data->user_name;
                        $result['party_name'] = $convert_type == 'purchase' ? $inr_data->party_name : $cur_result[$key]->party_name;
                        $result['note'] = $inr_data->note;
                        $result[$type . '_amount'] = $cur_result[$key]->{$type . '_amount'};
                        $final_result[] = $result;
                    }
                    $final__collection = collect($final_result);
                } else {
                    $final__collection = collect([]);
                }

                $total_cur = $final__collection->sum($type . '_amount');
                $total_inr = $final__collection->sum('amount');

                return Datatables::of($final__collection)
                    ->addIndexColumn()
                    ->with([
                        'total_cur' => $total_cur,
                        'total_inr' => $total_inr
                    ])
                    ->make(true);
            }

            $users = $this->utils->getUsers();
            $data['title'] = $convert_type . '_' . $type;
            $data['cur_type'] = $type;
            $data['users'] = $users;

            $types = config('global.transction_type_list');
            return view('Admin.Master.convert', compact('data'), $data, $types);
        } else {
            return abort(404);
        }
    }

    public function submit_convert(Request $request)
    {
        if ($request->ajax()) {
            $rules = array(
                'party' => 'required',
                'from_currency' => 'required',
                'to_currency' => 'required',
                'from_amount' => 'required|numeric',
                'rate' => 'required|numeric',
                'to_amount' => 'required|numeric'
            );
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()->toArray()]);
            } else {
                $get_exch = $this->utils->getExchParty(Auth::User()->user_name);

                if (!empty($get_exch)) {
                    $ExchSrn = $get_exch[0]->srn;
                    $ConversionInfo = $this->utils->getConversionInfo($request->from_currency, $request->to_currency, $request->from_amount, $request->to_amount);

                    $table = "transaction_$request->from_currency";
                    $to_table = "transaction_$request->to_currency";

                    $result = $this->utils->getPartyData($table, $request->party);

                    if (empty($result)) {
                        $party_bal = 0;
                    } else if ($result->dr_party == $request->party) {
                        $party_bal = $result->dr_party_balance;
                    } else if ($result->cr_party == $request->party) {
                        $party_bal = $result->cr_party_balance;
                    } else {
                        $party_bal = 0;
                    }

                    $exch_party = $this->utils->getPartyData($table, $ExchSrn);

                    if (empty($exch_party)) {
                        $exchparty_bal = 0;
                    } else if ($exch_party->dr_party == $ExchSrn) {
                        $exchparty_bal = $exch_party->dr_party_balance;
                    } else if ($exch_party->cr_party == $ExchSrn) {
                        $exchparty_bal = $exch_party->cr_party_balance;
                    } else {
                        $exchparty_bal = 0;
                    }

                    $from_amount = (round($request->from_amount));
                    $to_amount = (round($request->to_amount));
                    $exch_remain_bal = ($exchparty_bal + $from_amount);
                    $remain_bal = ($party_bal - $from_amount);

                    $insert_data = array(
                        'timest' => date('Y-m-d H:i:s'),
                        'user_id' => Auth::User()->id,
                        'dr_party' => $request->party,
                        'cr_party' => $ExchSrn,
                        'amount' => $from_amount,
                        'note' => "exch " . $request->from_currency . '_' . $request->to_currency . " " . $from_amount . " x " . $request->rate . " = " . $request->to_amount,
                        'dr_party_balance' => $remain_bal,
                        'cr_party_balance' => $exch_remain_bal,
                        'info' => $ConversionInfo['info'],
                        'actual_rate' => $ConversionInfo['actual_rate']
                    );

                    $to_result = $this->utils->getPartyData($to_table, $request->party);

                    if (empty($to_result)) {
                        $toparty_bal = 0;
                    } else if ($to_result->dr_party == $request->party) {
                        $toparty_bal = $to_result->dr_party_balance;
                    } else if ($to_result->cr_party == $request->party) {
                        $toparty_bal = $to_result->cr_party_balance;
                    } else {
                        $toparty_bal = 0;
                    }

                    $toexch_result = $this->utils->getPartyData($to_table, $ExchSrn);

                    if (empty($toexch_result)) {
                        $toexchparty_bal = 0;
                    } else if ($toexch_result->dr_party == $ExchSrn) {
                        $toexchparty_bal = $toexch_result->dr_party_balance;
                    } else if ($toexch_result->cr_party == $ExchSrn) {
                        $toexchparty_bal = $toexch_result->cr_party_balance;
                    } else {
                        $toexchparty_bal = 0;
                    }

                    $to_remain_bal = ($toparty_bal + (round($request->to_amount)));
                    $toexch_remain_bal = ($toexchparty_bal - (round($request->to_amount)));

                    $to_insert_data = array(
                        'timest' => date('Y-m-d H:i:s'),
                        'user_id' => Auth::User()->id,
                        'cr_party' => $request->party,
                        'dr_party' => $ExchSrn,
                        'amount' => $to_amount,
                        'note' => "exch " . $request->from_currency . '_' . $request->to_currency . " " . $from_amount . " x " . $request->rate . " = " . $request->to_amount,
                        'dr_party_balance' => $toexch_remain_bal,
                        'cr_party_balance' => $to_remain_bal,
                        'info' => $ConversionInfo['info'],
                        'actual_rate' => $ConversionInfo['actual_rate']
                    );

                    if (!empty($insert_data && $to_insert_data)) {
                        // $from_insert = DB::table($table)->insertGetId($insert_data);
                        // $to_insert = DB::table($to_table)->insertGetId($to_insert_data);

                        $MapId = Str::random(10);
                        // $checkExists = DB::table($table)->where('map', $MapId)->exists();
                        $checkExists = DB::table('pending_transactions')->where('map', $MapId)->exists();
                        if ($checkExists) {
                            $MapId = Str::random(10);
                        }

                        $from_pendingTransaction = PendingTransaction::create([
                            'timest'        => date('Y-m-d H:i:s'),
                            'user_id'       => Auth::User()->id,
                            'dr_party'      => $request->party,
                            'cr_party'      => $ExchSrn,
                            'currency' => strtoupper($request->from_currency) . '-' . strtoupper($request->to_currency),
                            'tr_amount'     => $from_amount,
                            'status'        => 'pending',
                            'note' => "exch " . $request->from_currency . '_' . $request->to_currency . " " . $from_amount . " x " . $request->rate . " = " . $request->to_amount,
                            'actual_rate' => $ConversionInfo['actual_rate'],
                            'map' =>  $request->to_currency . '_' . $MapId,
                            'info' => $ConversionInfo['info'],
                            'tran_type' => $request->convert_type ?? "",
                        ]);

                        $to_pendingTransaction = PendingTransaction::create([
                            'timest'        => date('Y-m-d H:i:s'),
                            'user_id'       => Auth::User()->id,
                            'dr_party'      => $ExchSrn,
                            'cr_party'      => $request->party,
                            'currency' => strtoupper($request->from_currency) . '-' . strtoupper($request->to_currency),
                            'tr_amount'     => $to_amount,
                            'status'        => 'pending',
                            'note' => "exch " . $request->from_currency . '_' . $request->to_currency . " " . $from_amount . " x " . $request->rate . " = " . $request->to_amount,
                            'actual_rate' => $ConversionInfo['actual_rate'],
                            'map' =>  $request->from_currency . '_' . $MapId,
                            'p_tran_id' => $from_pendingTransaction->id,
                            'info' => $ConversionInfo['info'],
                            'tran_type' => $request->convert_type ?? "",
                        ]);

                        // DB::table($table)
                        //     ->where('srn', $from_insert)
                        //     ->update(['map' => $request->to_currency . '_' . $MapId]);

                        // DB::table($to_table)
                        //     ->where('srn', $to_insert)
                        //     ->update(['map' => $request->from_currency . '_' . $MapId]);

                        $builder = DB::table("party");
                        $builder->where('srn', $request->party);
                        $party_name = $builder->first();
                        $receipt = array(
                            'from_srn' => 'P_' . strtoupper($request->from_currency) . '_' . $from_pendingTransaction->id,
                            'to_srn' => 'P_' . strtoupper($request->to_currency) . '_' . $to_pendingTransaction->id,
                            'date' => date('d-m-Y'),
                            'party' => $party_name->party_name,
                            'amount' => $to_amount,
                            'note' => "exch {$request->from_currency}_{$request->to_currency} " . $from_amount . " x " . $request->rate . " = " . $request->to_amount . " (" . $ConversionInfo['actual_rate'] . ")",
                            'user' => Auth::User()->user_name,
                        );
                    } else {
                        $msg = array("st" => "failed", "msg" => "Failed");
                    }
                    if ($from_pendingTransaction) {
                        $msg = array("st" => "success", "msg" => $receipt);
                    }
                } else {
                    $msg = array("st" => "exch", "msg" => "Please Insert exchange party and it's name should be EXCH_" . Auth::User()->user_name);
                }
            }
            return response()->json($msg);
        }
    }

    public function getpurchaseavg(Request $request)
    {
        if ($request->ajax()) {
            $fromCurrency = $request->from_currency;
            $toCurrency = $request->to_currency;
            $conversionInfo = $this->utils->getConversionInfo($fromCurrency, $toCurrency);
            $data = DB::table("transaction_$fromCurrency as t");
            $data->join('users as u', 'u.id', '=', 't.user_id');
            $data->select('t.srn', 't.timest', 't.amount as ' . $fromCurrency . '_amount', 'u.user_name');
            $data->where('t.info', $conversionInfo['info']);
            $data->orderBy('srn', 'asc');
            if (!empty($request->fromdate)) {
                $fromdate = Carbon::parse($request->fromdate);
                $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
            }

            if (!empty($request->todate)) {
                $todate = Carbon::parse($request->todate);
                $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }

            if ($request->user) {
                $data->where('u.user_name', $request->user);
            }

            $inr_result_coll = $data->get();
            $inr_result = $inr_result_coll->toArray();

            $data = DB::table("transaction_$toCurrency as t");
            $data->join('users as u', 'u.id', '=', 't.user_id');
            $data->select('t.srn', 't.timest', 't.amount as ' . $toCurrency . '_amount', 'u.user_name');
            $data->where('t.info', $conversionInfo['info']);
            $data->orderBy('srn', 'asc');
            if (!empty($request->fromdate)) {
                $fromdate = Carbon::parse($request->fromdate);
                $data->whereDate('t.timest', '>=', $fromdate->format('Y-m-d'));
            }

            if (!empty($request->todate)) {
                $todate = Carbon::parse($request->todate);
                $data->whereDate('t.timest', '<=', $todate->format('Y-m-d'));
            }
            if ($request->user) {
                $data->where('u.user_name', $request->user);
            }

            $cur_result_coll = $data->get();
            $cur_result = $cur_result_coll->toArray();

            if (!empty($inr_result && $cur_result)) {
                $inr_total = 0;
                $cur_total = 0;
                foreach ($inr_result as $data) {
                    $currency_amount = "{$fromCurrency}_amount";
                    $inr_total += $data->$currency_amount;
                }
                foreach ($cur_result as $data) {
                    $currency_amount = "{$toCurrency}_amount";
                    $cur_total += $data->$currency_amount;
                }
                if ($request->convert_type == 'purchase') {
                    $float_avg = $inr_total / $cur_total;
                    $avg = number_format($float_avg, 2);
                    $purchase_avg = array(
                        'inr_total' => $inr_total,
                        'cur_total' => $cur_total,
                        'avg' => $avg
                    );
                } else {
                    $float_avg = $cur_total / $inr_total;
                    $avg = number_format($float_avg, 2);
                    $purchase_avg = array(
                        'cur_total' => $inr_total,
                        'inr_total' => $cur_total,
                        'avg' => $avg
                    );
                }
                return response()->json($purchase_avg);
            }
        }
    }

    // public function handleWebhook(Request $request, $bot_id)
    // {
    //     // if (!filter_var(env('TELEGRAM_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
    //     if (!filter_var(config('services.messaging.telegram.enabled'), FILTER_VALIDATE_BOOLEAN)) {
    //         \Log::info("Telegram is disabled");
    //         return response()->json(['status' => 'telegram is disabled'], 200);
    //     }
    //     $data = $request->all();
    //     \Log::info("webhook data in telegram");
    //     \Log::info($data);

    //     $fullRequest = [
    //         'headers' => $request->headers->all(),
    //         'ip' => $request->ip(),
    //         'method' => $request->method(),
    //         'url' => $request->fullUrl(),
    //         'body' => $request->all(),
    //     ];

    //     $receivedToken = $request->header('X-Telegram-Bot-Api-Secret-Token');
    //     // $expectedToken = env('TELEGRAM_SECRET_TOKEN');
    //     $expectedToken = config('services.messaging.telegram.token');

    //     if ($receivedToken !== $expectedToken) {
    //         return response()->json(['error' => 'Unauthorized'], 200);
    //     }

    //     $incomingIP = $request->ip();

    //     if (!$this->isTelegramIP($incomingIP)) {
    //         \Log::warning('Unauthorized webhook attempt', ['ip' => $incomingIP]);
    //         return response()->json(['error' => 'Unauthorized'], 200);
    //     }

    //     $messageData = $data['message'] ?? $data['business_message'] ?? $data['callback_query'] ?? null;

    //     if (!$messageData) {
    //         \Log::warning('No message or business_message found in webhook');
    //         return;
    //     }

    //     $chatId = $messageData['chat']['id'] ?? null;
    //     $fromId = $messageData['from']['id'] ?? null;
    //     $message = $messageData['text'] ?? null;
    //     $groupName = $messageData['chat']['title'] ?? 'private';

    //     $groupId = $groupName !== 'private' ? $chatId : null;
    //     $duplicateKey = 'telegram_duplicate_' . md5($chatId . '_' . $groupId . '_' . strtolower($message));

    //     $isFirstBotToRespond = Cache::add($duplicateKey, true, 5); // 5 seconds window

    //     try {
    //         \Log::info('reached');
    //         $this->dispatchAsync(fn() => $this->storeWebhookData($data, 'telegram', $bot_id), 'storeWebhookData');

    //         // Only one bot replies
    //         if (!$isFirstBotToRespond) {
    //             \Log::info("Duplicate Telegram message detected - not responding again.");
    //             return response()->json(['status' => 'skipped_duplicate_response'], 200);
    //         }

    //         $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
    //         if (!$user) {
    //             \Log::info("Unauthorized user catched: $fromId. Skipping processing.");
    //             return response()->json(['status' => 'Unauthorized user catched'], 200);
    //         }

    //         if (isset($data['callback_query'])) {
    //             $callbackData = $data['callback_query']['data'];
    //             $callbackChatId = $data['callback_query']['message']['chat']['id'];

    //             if (str_starts_with($callbackData, "group_page:")) {
    //                 $parts = explode(':', $callbackData);
    //                 $newPage = (int) $parts[1];
    //                 $groupId = $parts[2] ?? '';
    //                 $botId = $parts[3] ?? null;

    //                 $this->dispatchAsync(
    //                     fn() => $this->getInfoByGroupSRN($groupId, $callbackChatId, $newPage, $botId),
    //                     'getInfoByGroupSRN'
    //                 );
    //             } elseif (str_starts_with($callbackData, "page:")) {
    //                 $parts = explode(':', $callbackData);
    //                 $newPage = (int) $parts[1];
    //                 $param = $parts[2] ?? '';
    //                 $botId = $parts[3] ?? null;

    //                 $this->dispatchAsync(
    //                     fn() => $this->getInfoByName($param, $callbackChatId, $newPage, $botId),
    //                     'getInfoByName'
    //                 );
    //             }
    //             return response()->json(['status' => 'callback handled'], 200);
    //         }

    //         if (str_starts_with(strtolower($message), 'find')) {
    //             $parts = array_map('trim', explode(',', $message));
    //             if (count($parts) != 2 || strlen($parts[1]) < 2) {
    //                 if ($fromId == $chatId) {
    //                     $this->dispatchAsync(fn() => $this->getInfoByName(null, $chatId, 1, $bot_id), 'sendMissingNameError');
    //                 }
    //             } else {
    //                 $name = $parts[1];
    //                 $this->dispatchAsync(fn() => $this->getInfoByName($name, $chatId, 1, $bot_id), 'getInfoByName');
    //             }
    //             return response()->json(['status' => 'party data sent'], 200);
    //         }

    //         if (str_starts_with(strtolower($message), 'setcid')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) < 2 || count($parts) > 3 || !is_numeric($parts[1])) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setcid,ACCOUNT_NUMBER\nExample: setcid,101";
    //                     $this->sendMessageToTelegram(
    //                         $chatId,
    //                         $this->escapeMarkdown($errorMsg),
    //                         null,
    //                         $bot_id
    //                     );
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             // $partyChatId   = $parts[2] ?? $chatId;
    //             $partyChatId  =  $chatId;

    //             $this->dispatchAsync(fn() => $this->linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id), 'linkPartyChatId');
    //             return response()->json(['status' => 'processing_set_command'], 200);
    //         }


    //         if (str_starts_with(strtolower($message), 'setemail')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) != 3 || !is_numeric($parts[1]) || !filter_var($parts[2], FILTER_VALIDATE_EMAIL)) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setemail,ACCOUNT_NUMBER,EMAIL\nExample: setemail,101,test@example.com";
    //                     $this->sendMessageToTelegram(
    //                         $chatId,
    //                         $this->escapeMarkdown($errorMsg),
    //                         null,
    //                         $bot_id
    //                     );
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             $partyEmail    = $parts[2];

    //             $this->dispatchAsync(
    //                 fn() => $this->linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id),
    //                 'linkPartyEmail'
    //             );

    //             return response()->json(['status' => 'processing_setemail_command'], 200);
    //         }

    //         if (str_starts_with(strtolower($message), 'setwp')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) != 3 || !is_numeric($parts[1]) || !preg_match('/^\+?[0-9]{8,15}$/', $parts[2])) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setwp,ACCOUNT_NUMBER,WHATSAPP_NO\nExample: setwp,101,+919876543210";

    //                     $this->sendMessageToTelegram(
    //                         $chatId,
    //                         $this->escapeMarkdown($errorMsg),
    //                         null,
    //                         $bot_id
    //                     );
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             $partyWpNo     = $parts[2];

    //             $this->dispatchAsync(
    //                 fn() => $this->linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id),
    //                 'linkPartyWhatsapp'
    //             );

    //             return response()->json(['status' => 'processing_setwp_command'], 200);
    //         }


    //         if (str_starts_with(strtolower($message), 'gbal')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) != 2 || empty($parts[1])) {
    //                 if ($fromId == $chatId) {
    //                     $this->dispatchAsync(fn() => $this->getInfoByGroupSRN(null, $chatId, 1, $bot_id), 'sendMissingNameError');
    //                 }
    //             } else {
    //                 $name = $parts[1];
    //                 $this->dispatchAsync(fn() => $this->getInfoByGroupSRN($name, $chatId, 1, $bot_id), 'getInfoByGroupSRN');
    //             }

    //             return response()->json(['status' => 'group data sent'], 200);
    //         }

    //         // if (str_starts_with($message, 'balance')) {
    //         if (preg_match('/^(bal(ance)?)$/i', explode(',', trim($message))[0])) {
    //             $parts = array_map('trim', explode(',', $message));
    //             if (count($parts) != 2 || !is_numeric($parts[1])) {
    //                 if ($fromId == $chatId) {
    //                     $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, null, $bot_id), 'getBalanceByChatId');
    //                 }
    //             } else {
    //                 $accNo = $parts[1];
    //                 $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, $accNo, $bot_id), 'getBalanceByChatId');
    //             }
    //             return response()->json(['status' => 'balance_for_account_sent'], 200);
    //         }

    //         $supportedCurrencies = ['USD', 'AED', 'INR', 'GBP', 'EUR', 'CNY', 'HKD'];
    //         $message = trim($message);

    //         if (str_starts_with(strtolower($message), 'txn')) {
    //             //\Log::info("Processing txn command: " . $message);

    //             $parts = array_map('trim', explode(',', $message));
    //             $currency = null;
    //             $partyAccNo = null;
    //             $error = null;

    //             // Validation checks
    //             if (count($parts) !== 2 || !preg_match('/^txn([A-Za-z]{3})$/i', $parts[0]) || !is_numeric($parts[1])) {
    //                 $error = "Invalid format.\nUse: txninr,123456 (currency code and account number required, comma-separated)";
    //             } else {
    //                 $currency = strtoupper(substr($parts[0], 3));
    //                 $partyAccNo = $parts[1];

    //                 if (!in_array($currency, $supportedCurrencies)) {
    //                     $error = "Unsupported currency: {$currency}. Supported: " . implode(', ', $supportedCurrencies);
    //                 }
    //             }

    //             // Dispatch only if conditions match
    //             if ($error) {
    //                 if ($fromId === $chatId) {
    //                     //\Log::info("Sending txn error to user: $fromId");
    //                     $this->dispatchAsync(
    //                         fn() =>
    //                         $this->getAcTxnData(null, null, $chatId, $fromId, [], 'telegram', $fromId, $error, null, null, null, $bot_id),
    //                         'getAcTxnData'
    //                     );
    //                 } else {
    //                     \Log::info("Error exists, but not sending because fromId !== chatId");
    //                 }
    //             } else {
    //                 $this->dispatchAsync(
    //                     fn() =>
    //                     $this->getAcTxnData($currency, $partyAccNo, $chatId, $fromId, [], 'telegram', $fromId, null, null, null, null, $bot_id),
    //                     'getAcTxnData'
    //                 );
    //             }

    //             return response()->json(['status' => $error ? 'error_handled' : 'txn_data_sent'], 200);
    //         }
    //         //ex. inr,101,103,399,test
    //         // if (str_contains($message, ',')) {
    //         //     $parts5 = array_map('trim', explode(',', $message));
    //         //     if (count($parts5) !== 5 || in_array('', $parts5, true)) {
    //         //         if ($fromId == $chatId) {
    //         //             $missingParts = ["Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"];
    //         //             $this->dispatchAsync(fn() => $this->processWebhookData($data, $missingParts, $bot_id), 'processWebhookDataErrorHandling');
    //         //             return response()->json(['status' => 'invalid_5_parts'], 200);
    //         //         }
    //         //     }

    //         //     $currency = strtoupper($parts5[0]);
    //         //     if (!in_array($currency, $supportedCurrencies, true)) {
    //         //         $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
    //         //         $this->dispatchAsync(
    //         //             fn() => $this->processWebhookData($data, [$errorMessage], $bot_id),
    //         //             'processWebhookDataErrorHandling'
    //         //         );
    //         //         return response()->json(['status' => 'invalid_currency'], 200);
    //         //     }

    //         //     // $message = implode(',', array_map('strtolower', $parts5));
    //         //     // $data['message']['text'] = $message;

    //         //     $message = implode(',', array_map('strtolower', $parts5));

    //         //     if (isset($data['message'])) {
    //         //         $data['message']['text'] = $message;
    //         //     } elseif (isset($data['business_message'])) {
    //         //         $data['business_message']['text'] = $message;
    //         //     }
    //         //     $this->dispatchAsync(
    //         //         fn() => $this->processWebhookData($data, [], $bot_id),
    //         //         'processWebhookData'
    //         //     );
    //         // }

    //         if (str_contains($message, ',')) {
    //             $parts5 = array_map('trim', explode(',', $message));

    //             if (count($parts5) !== 5 || in_array('', $parts5, true)) {
    //                 if ($fromId == $chatId) {
    //                     $missingParts = [
    //                         "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"
    //                     ];
    //                     $this->dispatchAsync(
    //                         fn() => $this->processWebhookData($data, $missingParts, $bot_id),
    //                         'processWebhookDataErrorHandling'
    //                     );
    //                     return response()->json(['status' => 'invalid_5_parts'], 200);
    //                 }
    //             }

    //             $currency = strtoupper($parts5[0]);
    //             if (!preg_match('/^[A-Z]{3}$/', $currency)) {
    //                 return response()->json(['status' => 'ignored_non_currency'], 200);
    //             }

    //             if (!in_array($currency, $supportedCurrencies, true)) {
    //                 $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
    //                 $this->dispatchAsync(
    //                     fn() => $this->processWebhookData($data, [$errorMessage], $bot_id),
    //                     'processWebhookDataErrorHandling'
    //                 );
    //                 return response()->json(['status' => 'invalid_currency'], 200);
    //             }

    //             $message = implode(',', array_map('strtolower', $parts5));

    //             if (isset($data['message'])) {
    //                 $data['message']['text'] = $message;
    //             } elseif (isset($data['business_message'])) {
    //                 $data['business_message']['text'] = $message;
    //             }

    //             $this->dispatchAsync(
    //                 fn() => $this->processWebhookData($data, [], $bot_id),
    //                 'processWebhookData'
    //             );

    //             return response()->json(['status' => 'processed'], 200);
    //         }
    //     } catch (\Throwable $e) {
    //         \Log::error('Exception in handleWebhook:', ['message' => $e->getMessage()]);
    //     }

    //     return response()->json(['status' => 'success'], 200);
    // }

    public function handleWebhook(Request $request, $bot_id)
    {
        $communicationEnabled = filter_var(
            config('services.messaging.telegram.communication_enable', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($communicationEnabled) {
            return $this->handleWebhookCommunicationMode($request, $bot_id);
        }

        return $this->handleWebhookNormalMode($request, $bot_id);
    }

    public function handleWebhookNormalMode($request, $bot_id)
    {
        // if (!filter_var(env('TELEGRAM_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
        if (!filter_var(config('services.messaging.telegram.enabled'), FILTER_VALIDATE_BOOLEAN)) {
            \Log::info("Telegram is disabled");
            return response()->json(['status' => 'telegram is disabled'], 200);
        }
        $data = $request->all();
        \Log::info("webhook data in telegram & normal called");
        \Log::info($data);

        $fullRequest = [
            'headers' => $request->headers->all(),
            'ip' => $request->ip(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'body' => $request->all(),
        ];

        $receivedToken = $request->header('X-Telegram-Bot-Api-Secret-Token');
        $expectedToken = config('services.messaging.telegram.token');

        if ($receivedToken !== $expectedToken) {
            return response()->json(['error' => 'Unauthorized'], 200);
        }

        $incomingIP = $request->ip();

        if (!$this->isTelegramIP($incomingIP)) {
            \Log::warning('Unauthorized webhook attempt', ['ip' => $incomingIP]);
            return response()->json(['error' => 'Unauthorized'], 200);
        }

        $messageData = $data['message'] ?? $data['business_message'] ?? $data['callback_query'] ?? null;

        if (!$messageData) {
            // \Log::warning('No message or business_message found in webhook');
            return;
        }

        $chatId = $messageData['chat']['id'] ?? null;
        $fromId = $messageData['from']['id'] ?? null;
        $message = $messageData['text'] ?? null;
        $groupName = $messageData['chat']['title'] ?? 'private';
        $replyNote = $messageData['reply_to_message']['text'] ?? null;

        $groupId = $groupName !== 'private' ? $chatId : null;
        $duplicateKey = 'telegram_duplicate_' . md5($chatId . '_' . $groupId . '_' . strtolower($message));

        $isFirstBotToRespond = Cache::add($duplicateKey, true, 5);

        try {
            \Log::info('reached');
            $this->dispatchAsync(fn() => $this->storeWebhookData($data, 'telegram', $bot_id), 'storeWebhookData');

            if (!$isFirstBotToRespond) {
                // \Log::info("Duplicate Telegram message detected - not responding again.");
                return response()->json(['status' => 'skipped_duplicate_response'], 200);
            }

            $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
            if (!$user) {
                \Log::info("Unauthorized user catched: $fromId. Skipping processing.");
                return response()->json(['status' => 'Unauthorized user catched'], 200);
            }

            if (isset($data['callback_query'])) {
                $callbackData = $data['callback_query']['data'];
                $callbackChatId = $data['callback_query']['message']['chat']['id'];

                if (str_starts_with($callbackData, "group_page:")) {
                    $parts = explode(':', $callbackData);
                    $newPage = (int) $parts[1];
                    $groupId = $parts[2] ?? '';
                    $botId = $parts[3] ?? null;

                    $this->dispatchAsync(
                        fn() => $this->getInfoByGroupSRN($groupId, $callbackChatId, $newPage, $botId),
                        'getInfoByGroupSRN'
                    );
                } elseif (str_starts_with($callbackData, "page:")) {
                    $parts = explode(':', $callbackData);
                    $newPage = (int) $parts[1];
                    $param = $parts[2] ?? '';
                    $botId = $parts[3] ?? null;

                    $this->dispatchAsync(
                        fn() => $this->getInfoByName($param, $callbackChatId, $newPage, $botId),
                        'getInfoByName'
                    );
                }
                return response()->json(['status' => 'callback handled'], 200);
            }

            if (str_starts_with(strtolower($message), 'find')) {
                $parts = array_map('trim', explode(',', $message));
                if (count($parts) != 2 || strlen($parts[1]) < 2) {
                    // \Log::info("fromId");
                    // \Log::info($fromId);
                    // \Log::info($chatId);
                    // \Log::info("fromId");
                    if ($fromId == $chatId) {
                        $this->dispatchAsync(fn() => $this->getInfoByName(null, $chatId, 1, $bot_id), 'sendMissingNameError');
                    }
                } else {
                    $name = $parts[1];
                    $this->dispatchAsync(fn() => $this->getInfoByName($name, $chatId, 1, $bot_id), 'getInfoByName');
                }
                return response()->json(['status' => 'party data sent'], 200);
            }

            if (str_starts_with(strtolower($message), 'setcid')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) < 2 || count($parts) > 3 || !is_numeric($parts[1])) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setcid,ACCOUNT_NUMBER\nExample: setcid,101";
                        $this->sendMessageToTelegram(
                            $chatId,
                            $this->escapeMarkdown($errorMsg),
                            null,
                            $bot_id
                        );
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyChatId  =  $chatId;

                $this->dispatchAsync(fn() => $this->linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id), 'linkPartyChatId');
                return response()->json(['status' => 'processing_set_command'], 200);
            }


            if (str_starts_with(strtolower($message), 'setemail')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) != 3 || !is_numeric($parts[1]) || !filter_var($parts[2], FILTER_VALIDATE_EMAIL)) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setemail,ACCOUNT_NUMBER,EMAIL\nExample: setemail,101,test@example.com";
                        $this->sendMessageToTelegram(
                            $chatId,
                            $this->escapeMarkdown($errorMsg),
                            null,
                            $bot_id
                        );
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyEmail    = $parts[2];
                \Log::info("caleddd here fro link");
                $this->dispatchAsync(
                    fn() => $this->linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id),
                    'linkPartyEmail'
                );

                return response()->json(['status' => 'processing_setemail_command'], 200);
            }

            if (str_starts_with(strtolower($message), 'setwp')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) != 3 || !is_numeric($parts[1]) || !preg_match('/^\+?[0-9]{8,15}$/', $parts[2])) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setwp,ACCOUNT_NUMBER,WHATSAPP_NO\nExample: setwp,101,+919876543210";

                        $this->sendMessageToTelegram(
                            $chatId,
                            $this->escapeMarkdown($errorMsg),
                            null,
                            $bot_id
                        );
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyWpNo     = $parts[2];

                $this->dispatchAsync(
                    fn() => $this->linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id),
                    'linkPartyWhatsapp'
                );

                return response()->json(['status' => 'processing_setwp_command'], 200);
            }


            if (str_starts_with(strtolower($message), 'gbal')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) != 2 || empty($parts[1])) {
                    if ($fromId == $chatId) {
                        $this->dispatchAsync(fn() => $this->getInfoByGroupSRN(null, $chatId, 1, $bot_id), 'sendMissingNameError');
                    }
                } else {
                    $name = $parts[1];
                    $this->dispatchAsync(fn() => $this->getInfoByGroupSRN($name, $chatId, 1, $bot_id), 'getInfoByGroupSRN');
                }

                return response()->json(['status' => 'group data sent'], 200);
            }

            if (str_starts_with(strtolower($message), 'in')) {
                \Log::info("here inside in");

                $parts = array_map('trim', explode(',', $message));

                if (count($parts) !== 3) {
                    $errorText = "Invalid format.\nUse: in,amount,currency_letter";

                    $this->dispatchAsync(
                        fn() => $this->processCreditCommand($data, [$errorText], $bot_id),
                        'processWebhookDataErrorHandling'
                    );

                    return response()->json(['status' => 'invalid_in_format'], 200);
                }

                [$cmd, $amount, $type] = $parts;

                // Validate amount
                if (!is_numeric($amount)) {
                    $errorText = "Invalid amount in IN command.";

                    $this->dispatchAsync(
                        fn() => $this->processCreditCommand($data, [$errorText], $bot_id),
                        'processWebhookDataErrorHandling'
                    );

                    return response()->json(['status' => 'invalid_amount'], 200);
                }

                // Map short currency code to full currency
                $currencyMap = [
                    'u' => 'USD',
                    'a' => 'AED',
                    'i' => 'INR',
                    'g' => 'GBP',
                    'e' => 'EUR',
                    'c' => 'CNY',
                    'h' => 'HKD',
                ];

                $code = strtolower($type);

                if (!array_key_exists($code, $currencyMap)) {
                    $errorText = "Invalid currency code '$type'.\nUse: " .
                        implode(', ', array_keys($currencyMap));

                    $this->dispatchAsync(
                        fn() => $this->processCreditCommand($data, [$errorText], $bot_id),
                        'processWebhookDataErrorHandling'
                    );

                    return response()->json(['status' => 'invalid_currency_short'], 200);
                }

                $fullCurrency = $currencyMap[$code];

                // Convert into internal processing format
                $newMessage = "in,$amount," . strtolower($code);

                // Replace text in Telegram payload
                if (isset($data['message'])) {
                    $data['message']['text'] = $newMessage;
                } elseif (isset($data['business_message'])) {
                    $data['business_message']['text'] = $newMessage;
                }

                // Continue processing
                $this->dispatchAsync(
                    fn() => $this->processCreditCommand($data, [], $bot_id),
                    'processCreditCommand'
                );

                return response()->json(['status' => 'in_command_processed'], 200);
            }

            if (preg_match('/^(bal(ance)?)$/i', explode(',', trim($message))[0])) {
                $parts = array_map('trim', explode(',', $message));
                if (count($parts) != 2 || !is_numeric($parts[1])) {
                    if ($fromId == $chatId) {
                        $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, null, $bot_id), 'getBalanceByChatId');
                    }
                } else {
                    $accNo = $parts[1];
                    $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, $accNo, $bot_id), 'getBalanceByChatId');
                }
                return response()->json(['status' => 'balance_for_account_sent'], 200);
            }

            $supportedCurrencies = ['USD', 'AED', 'INR', 'GBP', 'EUR', 'CNY', 'HKD'];
            $message = trim($message);

            if (str_starts_with(strtolower($message), 'txn')) {
                $parts = array_map('trim', explode(',', $message));
                $currency = null;
                $partyAccNo = null;
                $error = null;

                if (count($parts) !== 2 || !preg_match('/^txn([A-Za-z]{3})$/i', $parts[0]) || !is_numeric($parts[1])) {
                    $error = "Invalid format.\nUse: txninr,123456 (currency code and account number required, comma-separated)";
                } else {
                    $currency = strtoupper(substr($parts[0], 3));
                    $partyAccNo = $parts[1];

                    if (!in_array($currency, $supportedCurrencies)) {
                        $error = "Unsupported currency: {$currency}. Supported: " . implode(', ', $supportedCurrencies);
                    }
                }

                if ($error) {
                    if ($fromId === $chatId) {
                        $this->dispatchAsync(
                            fn() =>
                            $this->getAcTxnData(null, null, $chatId, $fromId, [], 'telegram', $fromId, $error, null, null, null, $bot_id),
                            'getAcTxnData'
                        );
                    } else {
                        \Log::info("Error exists, but not sending because fromId !== chatId");
                    }
                } else {
                    $this->dispatchAsync(
                        fn() =>
                        $this->getAcTxnData($currency, $partyAccNo, $chatId, $fromId, [], 'telegram', $fromId, null, null, null, null, $bot_id),
                        'getAcTxnData'
                    );
                }

                return response()->json(['status' => $error ? 'error_handled' : 'txn_data_sent'], 200);
            }

            if (str_contains($message, ',')) {
                $parts5      = array_map('trim', explode(',', $message));
                $numParts    = count($parts5);
                $hasReplyNote = !empty($replyNote);

                if ($numParts < 4 || $numParts > 5 || ($numParts == 4 && !$hasReplyNote)) {
                    if ($fromId == $chatId) {
                        $missingParts = [
                            "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"
                        ];
                        $this->dispatchAsync(
                            fn() => $this->processWebhookData($data, $missingParts, $bot_id),
                            'processWebhookDataErrorHandling'
                        );
                    }
                    return response()->json(['status' => 'invalid_parts'], 200);
                }

                $longNote = null;

                if ($numParts == 5) {
                    $normalizedParts = $parts5;
                    if ($hasReplyNote) {
                        $longNote = trim($replyNote);
                    }
                } else {
                    $normalizedParts = [
                        $parts5[0],
                        $parts5[1],
                        $parts5[2],
                        $parts5[3],
                        ''
                    ];
                    $longNote = trim($replyNote);
                }

                $currency = strtoupper($normalizedParts[0]);
                if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                    return response()->json(['status' => 'ignored_non_currency'], 200);
                }

                if (!in_array($currency, $supportedCurrencies, true)) {
                    $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
                    $this->dispatchAsync(
                        fn() => $this->processWebhookData($data, [$errorMessage], $bot_id),
                        'processWebhookDataErrorHandling'
                    );
                    return response()->json(['status' => 'invalid_currency'], 200);
                }

                $message = implode(',', array_map('strtolower', $normalizedParts));

                if (isset($data['message'])) {
                    $data['message']['text'] = $message;
                } elseif (isset($data['business_message'])) {
                    $data['business_message']['text'] = $message;
                }

                if ($longNote !== null) {
                    $data['long_note'] = $longNote;
                }

                $this->dispatchAsync(
                    fn() => $this->processWebhookData($data, [], $bot_id),
                    'processWebhookData'
                );

                return response()->json(['status' => 'processed'], 200);
            }
        } catch (\Throwable $e) {
            \Log::error('Exception in handleWebhook:', ['message' => $e->getMessage()]);
        }

        return response()->json(['status' => 'success'], 200);
        // }
    }

    public function processCreditCommand($data, $errorMessages = [], $bot_id = null)
    {
        $chatId = $data['message']['chat']['id'] ?? null;
        \Log::info("calledd here at processCreditCommand");
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            // If there are validation errors, return early
            if (!empty($errorMessages)) {
                $msg = implode("\n", $errorMessages);

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }

            // Hand over to your model/logic that actually creates pending credit transactions
            \Log::info("Processing IN credit command...");
            \Log::info($data);

            return $this->handleTransactionInOUT($data, true, $bot_id);
        } catch (\Exception $e) {
            \Log::error("Error in processCreditCommand: {$e->getMessage()} at line {$e->getLine()}");

            if (!$communicationEnabled) {
                $this->sendMessageToTelegram($chatId, "Something went wrong.", null, $bot_id);
            }
        }
    }

    public function handleTransactionInOUT($data, $isWebhook = false, $bot_id = null)
    {
        try {
            \Log::info("called here handleTransactionInOUT");
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            $message = $data['message']['text'] ?? null;
            $chatId  = $data['message']['chat']['id'] ?? null;
            $fromId  = $data['message']['from']['id'] ?? null;
            $longNotes = $data['long_note'] ?? null;

            \Log::info('Telegram Message Received in main fn', [
                'message' => $message,
                'chat_id' => $chatId,
                'from_id' => $fromId,
                'longNotes' => $longNotes
            ]);

            if (!$message) {
                \Log::info('No message received');
                return;
            }

            $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
            if (!$user) {
            }

            $userId = $user ? $user->id : 1;
            $expectedParts = 3;
            $parts = array_map('trim', explode(',', $message));
            if (count($parts) < $expectedParts) {
                \Log::info('Invalid message format');
                return;;
            }


            [$cmd, $value, $currencyLetter] = $parts;
            $cmd = strtolower($cmd);  // normalize to lowercase

            \Log::info('Parsed IN/OUT command', [
                'cmd' => $cmd,
                'value' => $value,
                'currencyLetter' => $currencyLetter,
                'chat_id' => $chatId,
                'from_id' => $fromId
            ]);

            $party = DB::table('party')->where('chat_id', $chatId)->latest('srn')->first();
            if (!$party) {
                $msg = "No party found for this chat.";
                \Log::error($msg, ['chat_id' => $chatId]);
                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }
            $ac_numbner = $party->ac_number;
            if ($cmd === 'in') {
                $dr_party = null;
                $cr_party = $party->srn;
            } elseif ($cmd === 'out') {
                $dr_party = $party->srn;
                $cr_party = null;
            } else {
                $msg = "Invalid command. Use 'in' or 'out'.";
                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }

            $recentTransaction = PendingTransaction::where(function ($query) use ($dr_party, $cr_party) {
                if ($dr_party && $cr_party) {
                    $query->where('dr_party', $dr_party)->where('cr_party', $cr_party)
                        ->orWhere('dr_party', $cr_party)->where('cr_party', $dr_party);
                } elseif ($dr_party) {
                    $query->where('dr_party', $dr_party)->whereNull('cr_party');
                } elseif ($cr_party) {
                    $query->whereNull('dr_party')->where('cr_party', $cr_party);
                }
            })
                ->where('tr_amount', $value)
                ->where('timest', '>=', now()->subMinutes(10))
                ->first();


            if ($recentTransaction) {
                $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
                if ($timePassed < 10) {
                    $timeRemaining = 10 + $timePassed;
                    $timeRemainingFormatted = (int) $timeRemaining;

                    $msg = "Please wait for {$timeRemainingFormatted} minutes before sending another same transaction.";
                    if ($communicationEnabled) {
                        return [
                            'message'  => $msg,
                            'keyboard' => null,
                        ];
                    }
                    $this->sendMessageToTelegram(
                        $chatId,
                        $msg,
                        null,
                        $bot_id
                    );
                    return ['status' => 'success'];
                }
            }
            $currencyMap = [
                'u' => 'USD',
                'a' => 'AED',
                'i' => 'INR',
                'g' => 'GBP',
                'e' => 'EUR',
                'c' => 'CNY',
                'h' => 'HKD',
            ];
            $currency = $currencyMap[$currencyLetter];
            $date = now()->format('Y-m-d H:i:s');

            if (($dr_party || $cr_party) && $value > 0) {
                $pendingTransaction = PendingTransaction::create([
                    'user_id'    => $data['user_id'] ?? 1,
                    'dr_party'   => $dr_party,
                    'cr_party'   => $cr_party,
                    'currency'   => strtoupper($currency),
                    'tr_amount'  => $value,
                    'status'     => 'pending',
                    'note'       => $longNotes ?? '',
                    'long_note'  => $longNotes ?? '',
                    'timest'     => $date,
                ]);

                $srn = $pendingTransaction->id ? "p{$currency}_{$pendingTransaction->id}" : '';

                $responseMessage = "Date: *$date*\n";
                $responseMessage .= $srn ? "Srn: *$srn*\n" : '';
                $responseMessage .= $dr_party ? "Debit Party: *$ac_numbner*\n" : '';
                $responseMessage .= $cr_party ? "Credit Party: *$ac_numbner*\n" : '';
                $responseMessage .= $value ? "Amount: *$value*\n" : '';
                $responseMessage .= !empty($longNotes) ? "Note: *$longNotes*" : '';

                if ($communicationEnabled) {
                    $cleanMessage = str_replace(['*', '`'], '', $responseMessage);
                    return ['message' => $cleanMessage, 'keyboard' => null];
                }

                $this->sendMessageToTelegram($chatId, $responseMessage, null, $bot_id);
            }
        } catch (\Exception $e) {
            \Log::error('Error in handleTransaction:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }


    // public function handleWebhookCommunicationMode($request, $bot_id, $webhookId = null)
    // {
    //     $data = $request->all();
    //     \Log::info('data in comm fn');
    //     \Log::info($data);
    //     // \Log::info("handleWebhookCommunicationMode called");
    //     // \Log::info($data);
    //     // $telegram_data = $data['telegram_webhook_response']['message'];
    //     // \Log::info($telegram_data);
    //     // $messageData = $data['message'] ?? $data['business_message'] ?? $data['callback_query'] ?? null;

    //     $decoded = [];
    //     if (!empty($data['telegram_webhook_response'])) {
    //         $decoded = json_decode($data['telegram_webhook_response'], true);
    //     }
    //     $messageData = $decoded['message']
    //         ?? $decoded['business_message']
    //         ?? $decoded['callback_query']
    //         ?? null;

    //     if (!$messageData) {
    //         // \Log::warning('No message or business_message found in webhook');
    //         return;
    //     }

    //     $chatId = $messageData['chat']['id'] ?? null;
    //     $fromId = $messageData['from']['id'] ?? null;
    //     $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
    //     if (!$user) {
    //         \Log::info("Unauthorized user catched: $fromId. Skipping processing.");
    //         return response()->json(['status' => 'Unauthorized user catched'], 200);
    //     }
    //     $message = $messageData['text'] ?? null;
    //     $groupName = $messageData['chat']['title'] ?? 'private';

    //     $groupId = $groupName !== 'private' ? $chatId : null;
    //     $duplicateKey = 'telegram_duplicate_' . md5($chatId . '_' . $groupId . '_' . strtolower($message));

    //     $isFirstBotToRespond = Cache::add($duplicateKey, true, 5);
    //     $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
    //     // \Log::info($communicationEnabled);
    //     try {
    //         if (!$isFirstBotToRespond) {
    //             \Log::info("Duplicate Telegram message detected - not responding again.");
    //             return response()->json(['status' => 'skipped_duplicate_response'], 200);
    //         }

    //         if (isset($data['callback_query'])) {
    //             $callbackData = $data['callback_query']['data'];
    //             $callbackChatId = $data['callback_query']['message']['chat']['id'];

    //             if (str_starts_with($callbackData, "group_page:")) {
    //                 $parts = explode(':', $callbackData);
    //                 $newPage = (int) $parts[1];
    //                 $groupId = $parts[2] ?? '';
    //                 $botId = $parts[3] ?? null;

    //                 $this->dispatchAsync(
    //                     fn() => $this->getInfoByGroupSRN($groupId, $callbackChatId, $newPage, $botId),
    //                     'getInfoByGroupSRN'
    //                 );
    //             } elseif (str_starts_with($callbackData, "page:")) {
    //                 $parts = explode(':', $callbackData);
    //                 $newPage = (int) $parts[1];
    //                 \Log::info('parts');
    //                 \Log::info($parts);
    //                 $param = $parts[2] ?? '';
    //                 $botId = $parts[3] ?? null;
    //                 $cbBotId = $parts[3] ?? $bot_id;

    //                 if ($communicationEnabled) {
    //                     return $this->getInfoByName($param, $callbackChatId, $newPage, $cbBotId);
    //                 }

    //                 $this->dispatchAsync(
    //                     fn() => $this->getInfoByName($param, $callbackChatId, $newPage, $botId),
    //                     'getInfoByName'
    //                 );
    //             }
    //             return response()->json(['status' => 'callback handled'], 200);
    //         }

    //         if (str_starts_with(strtolower($message), 'find')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if ($communicationEnabled) {
    //                 if (count($parts) != 2 || strlen($parts[1]) < 2) {
    //                     if ($fromId == $chatId) {
    //                         $result = $this->getInfoByName(null, $chatId, 1, $bot_id);
    //                         return $result;
    //                     }
    //                     return null;
    //                 } else {
    //                     $name   = $parts[1];
    //                     $result = $this->getInfoByName($name, $chatId, 1, $bot_id);
    //                     return $result;
    //                 }
    //             } else {
    //                 if (count($parts) != 2 || strlen($parts[1]) < 2) {
    //                     if ($fromId == $chatId) {
    //                         $this->dispatchAsync(
    //                             fn() => $this->getInfoByName(null, $chatId, 1, $bot_id),
    //                             'sendMissingNameError'
    //                         );
    //                     }
    //                 } else {
    //                     $name = $parts[1];
    //                     $this->dispatchAsync(
    //                         fn() => $this->getInfoByName($name, $chatId, 1, $bot_id),
    //                         'getInfoByName'
    //                     );
    //                 }

    //                 return response()->json(['status' => 'party data sent'], 200);
    //             }
    //         }

    //         if (str_starts_with(strtolower($message), 'setcid')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) < 2 || count($parts) > 3 || !is_numeric($parts[1])) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setcid,ACCOUNT_NUMBER\nExample: setcid,101";
    //                     if ($communicationEnabled) {
    //                         return [
    //                             'message'  => $errorMsg,
    //                             'keyboard' => null,
    //                         ];
    //                     } else {
    //                         $this->sendMessageToTelegram(
    //                             $chatId,
    //                             $this->escapeMarkdown($errorMsg),
    //                             null,
    //                             $bot_id
    //                         );
    //                     }
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             $partyChatId  =  $chatId;

    //             if ($communicationEnabled) {
    //                 $result =  $this->linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id);
    //                 return $result;
    //             } else {
    //                 $this->dispatchAsync(fn() => $this->linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id), 'linkPartyChatId');
    //                 return response()->json(['status' => 'processing_set_command'], 200);
    //             }
    //         }


    //         if (str_starts_with(strtolower($message), 'setemail')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) != 3 || !is_numeric($parts[1]) || !filter_var($parts[2], FILTER_VALIDATE_EMAIL)) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setemail,ACCOUNT_NUMBER,EMAIL\nExample: setemail,101,test@example.com";
    //                     if ($communicationEnabled) {
    //                         return [
    //                             'message'  => $errorMsg,
    //                             'keyboard' => null,
    //                         ];
    //                     } else {
    //                         $this->sendMessageToTelegram(
    //                             $chatId,
    //                             $this->escapeMarkdown($errorMsg),
    //                             null,
    //                             $bot_id
    //                         );
    //                     }
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             $partyEmail    = $parts[2];

    //             if ($communicationEnabled) {
    //                 $result =  $this->linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id);
    //                 return $result;
    //             } else {
    //                 $this->dispatchAsync(
    //                     fn() => $this->linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id),
    //                     'linkPartyEmail'
    //                 );

    //                 return response()->json(['status' => 'processing_setemail_command'], 200);
    //             }
    //         }

    //         if (str_starts_with(strtolower($message), 'setwp')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if (count($parts) != 3 || !is_numeric($parts[1]) || !preg_match('/^\+?[0-9]{8,15}$/', $parts[2])) {
    //                 if ($fromId == $chatId) {
    //                     $errorMsg = "Invalid format. Use: setwp,ACCOUNT_NUMBER,WHATSAPP_NO\nExample: setwp,101,+919876543210";
    //                     if ($communicationEnabled) {
    //                         return [
    //                             'message'  => $errorMsg,
    //                             'keyboard' => null,
    //                         ];
    //                     } else {
    //                         $this->sendMessageToTelegram(
    //                             $chatId,
    //                             $this->escapeMarkdown($errorMsg),
    //                             null,
    //                             $bot_id
    //                         );
    //                     }
    //                 }
    //                 return response()->json(['status' => 'invalid_format'], 200);
    //             }

    //             $accountNumber = $parts[1];
    //             $partyWpNo     = $parts[2];
    //             if ($communicationEnabled) {
    //                 $result = $this->linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id);
    //                 return $result;
    //             } else {
    //                 $this->dispatchAsync(
    //                     fn() => $this->linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id),
    //                     'linkPartyWhatsapp'
    //                 );

    //                 return response()->json(['status' => 'processing_setwp_command'], 200);
    //             }
    //         }

    //         if (str_starts_with(strtolower($message), 'gbal')) {
    //             $parts = array_map('trim', explode(',', $message));

    //             if ($communicationEnabled) {
    //                 if (count($parts) != 2 || empty($parts[1])) {
    //                     if ($fromId == $chatId) {
    //                         $result =  $this->getInfoByGroupSRN(null, $chatId, 1, $bot_id);
    //                         return $result;
    //                     }
    //                 } else {
    //                     $name = $parts[1];
    //                     $result =  $this->getInfoByGroupSRN($name, $chatId, 1, $bot_id);
    //                     return $result;
    //                 }
    //             } else {
    //                 if (count($parts) != 2 || empty($parts[1])) {
    //                     if ($fromId == $chatId) {
    //                         $this->dispatchAsync(fn() => $this->getInfoByGroupSRN(null, $chatId, 1, $bot_id), 'sendMissingNameError');
    //                     }
    //                 } else {
    //                     $name = $parts[1];
    //                     $this->dispatchAsync(fn() => $this->getInfoByGroupSRN($name, $chatId, 1, $bot_id), 'getInfoByGroupSRN');
    //                 }

    //                 return response()->json(['status' => 'group data sent'], 200);
    //             }
    //         }

    //         if (preg_match('/^(bal(ance)?)$/i', explode(',', trim($message))[0])) {
    //             $parts = array_map('trim', explode(',', $message));
    //             if ($communicationEnabled) {
    //                 if (count($parts) != 2 || !is_numeric($parts[1])) {
    //                     if ($fromId == $chatId) {
    //                         $result = $this->getBalanceByChatId($chatId, null, $bot_id);
    //                         return $result;
    //                     }
    //                 } else {
    //                     $accNo = $parts[1];
    //                     $result = $this->getBalanceByChatId($chatId, $accNo, $bot_id);
    //                     return $result;
    //                 }
    //                 return response()->json(['status' => 'balance_for_account_sent'], 200);
    //             } else {
    //                 if (count($parts) != 2 || !is_numeric($parts[1])) {
    //                     if ($fromId == $chatId) {
    //                         $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, null, $bot_id), 'getBalanceByChatId');
    //                     }
    //                 } else {
    //                     $accNo = $parts[1];
    //                     $this->dispatchAsync(fn() => $this->getBalanceByChatId($chatId, $accNo, $bot_id), 'getBalanceByChatId');
    //                 }
    //                 return response()->json(['status' => 'balance_for_account_sent'], 200);
    //             }
    //         }

    //         $supportedCurrencies = ['USD', 'AED', 'INR', 'GBP', 'EUR', 'CNY', 'HKD'];
    //         $message = trim($message);

    //         if (str_starts_with(strtolower($message), 'txn')) {
    //             $parts = array_map('trim', explode(',', $message));
    //             $currency = null;
    //             $partyAccNo = null;
    //             $error = null;

    //             if (count($parts) !== 2 || !preg_match('/^txn([A-Za-z]{3})$/i', $parts[0]) || !is_numeric($parts[1])) {
    //                 $error = "Invalid format.\nUse: txninr,123456 (currency code and account number required, comma-separated)";
    //             } else {
    //                 $currency = strtoupper(substr($parts[0], 3));
    //                 $partyAccNo = $parts[1];

    //                 if (!in_array($currency, $supportedCurrencies)) {
    //                     $error = "Unsupported currency: {$currency}. Supported: " . implode(', ', $supportedCurrencies);
    //                 }
    //             }

    //             if ($communicationEnabled) {
    //                 if ($error) {
    //                     if ($fromId === $chatId) {
    //                         $result =  $this->getAcTxnData(null, null, $chatId, $fromId, [], 'telegram', $fromId, $error, null, null, null, $bot_id);
    //                         return $result;
    //                     } else {
    //                         \Log::info("Error exists, but not sending because fromId !== chatId");
    //                     }
    //                 } else {
    //                     $result =  $this->getAcTxnData($currency, $partyAccNo, $chatId, $fromId, [], 'telegram', $fromId, null, null, null, null, $bot_id);
    //                     return $result;
    //                 }
    //             } else {
    //                 if ($error) {
    //                     if ($fromId === $chatId) {
    //                         $this->dispatchAsync(
    //                             fn() =>
    //                             $this->getAcTxnData(null, null, $chatId, $fromId, [], 'telegram', $fromId, $error, null, null, null, $bot_id),
    //                             'getAcTxnData'
    //                         );
    //                     } else {
    //                         \Log::info("Error exists, but not sending because fromId !== chatId");
    //                     }
    //                 } else {
    //                     $this->dispatchAsync(
    //                         fn() =>
    //                         $this->getAcTxnData($currency, $partyAccNo, $chatId, $fromId, [], 'telegram', $fromId, null, null, null, null, $bot_id),
    //                         'getAcTxnData'
    //                     );
    //                 }

    //                 return response()->json(['status' => $error ? 'error_handled' : 'txn_data_sent'], 200);
    //             }
    //         }

    //         if (str_contains($message, ',')) {
    //             $parts5 = array_map('trim', explode(',', $message));

    //             if (count($parts5) !== 5 || in_array('', $parts5, true)) {
    //                 if ($fromId == $chatId) {
    //                     $missingParts = [
    //                         "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"
    //                     ];
    //                     if ($communicationEnabled) {
    //                         $result = $this->processWebhookData($data, $missingParts, $bot_id);
    //                         return $result;
    //                     } else {
    //                         $this->dispatchAsync(
    //                             fn() => $this->processWebhookData($data, $missingParts, $bot_id),
    //                             'processWebhookDataErrorHandling'
    //                         );
    //                         return response()->json(['status' => 'invalid_5_parts'], 200);
    //                     }
    //                 }
    //             }

    //             $currency = strtoupper($parts5[0]);
    //             if (!preg_match('/^[A-Z]{3}$/', $currency)) {
    //                 return response()->json(['status' => 'ignored_non_currency'], 200);
    //             }

    //             if (!in_array($currency, $supportedCurrencies, true)) {
    //                 $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
    //                 if ($communicationEnabled) {
    //                     $result = $this->processWebhookData($data, [$errorMessage], $bot_id);
    //                     return $result;
    //                 } else {
    //                     $this->dispatchAsync(
    //                         fn() => $this->processWebhookData($data, [$errorMessage], $bot_id),
    //                         'processWebhookDataErrorHandling'
    //                     );
    //                     return response()->json(['status' => 'invalid_currency'], 200);
    //                 }
    //             }

    //             $message = implode(',', array_map('strtolower', $parts5));

    //             if (isset($data['message'])) {
    //                 $data['message']['text'] = $message;
    //             } elseif (isset($data['business_message'])) {
    //                 $data['business_message']['text'] = $message;
    //             }
    //             if ($communicationEnabled) {
    //                 $result = $this->processWebhookData($data, [], $bot_id);
    //                 return $result;
    //             } else {
    //                 $this->dispatchAsync(
    //                     fn() => $this->processWebhookData($data, [], $bot_id),
    //                     'processWebhookData'
    //                 );
    //                 return response()->json(['status' => 'processed'], 200);
    //             }
    //         }
    //     } catch (\Throwable $e) {
    //         \Log::error('Exception in handleWebhook:', ['message' => $e->getMessage()]);
    //     }

    //     return response()->json(['status' => 'success'], 200);
    // }

    public function handleWebhookCommunicationMode($request, $bot_id, $webhookId = null)
    {
        // 1) Normalize incoming data
        $data = $request->all();
        // If communication project wrapped Telegram payload in `telegram_webhook_response`
        if (!empty($data['telegram_webhook_response'])) {
            $decoded = json_decode($data['telegram_webhook_response'], true) ?? [];
        } else {
            $decoded = $data;
        }
        // \Log::info("decode----");
        // \Log::info($decoded);
        // \Log::info("----");
        // \Log::info($data);

        $messageText =
            $data['message']['text']
            ?? $data['callback_query']['data']
            ?? null;

        $cm_parts = explode(':', $messageText);
        $commandPart = $cm_parts[2] ?? '';
        $commandName = explode(',', $commandPart)[0] ?? '';

        $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

        // ======================================================
        // A) HANDLE CALLBACK QUERY (Next / Previous buttons)
        // ======================================================
        if (isset($decoded['callback_query'])) {
            $callback       = $decoded['callback_query'];
            // \Log::info('callback');
            // \Log::info($callback);
            $callbackData   = $callback['data'] ?? '';
            $callbackChatId = $callback['message']['chat']['id'] ?? null;
            $fromId         = $callback['from']['id'] ?? null;
            // Auth check for callbacks
            $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
            if (!$user) {
                \Log::info("Unauthorized user catched (callback): $fromId. Skipping processing.");
                return response()->json(['status' => 'Unauthorized user catched'], 200);
            }

            if ($commandName === 'gbal') {
                if (str_starts_with($callbackData, "page:")) {
                    $parts   = explode(':', $callbackData);
                    $newPage = (int) ($parts[1] ?? 1);
                    $commandPart = $parts[2] ?? '';
                    $bits        = explode(',', $commandPart);
                    $groupId     = $bits[1] ?? null;
                    $cbBotId = $parts[3] ?? $bot_id;

                    if ($communicationEnabled) {
                        return $this->getInfoByGroupSRN($groupId, $callbackChatId, $newPage, $cbBotId, $commandPart);
                    }
                }
            }

            // ---- party pagination: page:2:find,party: ----
            if (str_starts_with($callbackData, "page:")) {
                $parts = explode(':', $callbackData);
                // \Log::info('parts in callback');
                // \Log::info($parts);

                $newPage = (int) ($parts[1] ?? 1);
                $param   = $parts[2] ?? '';
                $cbBotId = $parts[3] ?? $bot_id;

                // Extract search term from "find,party" → "party"
                if (str_contains($param, ',')) {
                    $pieces     = array_map('trim', explode(',', $param));
                    $searchTerm = $pieces[1] ?? $param;
                } else {
                    $searchTerm = $param;
                }
                $command = $param ?? null;

                // \Log::info('resolved searchTerm from callback', [
                //     'searchTerm' => $searchTerm,
                //     'page'       => $newPage,
                //     'bot_id'     => $cbBotId,
                // ]);

                if ($communicationEnabled) {
                    // Return array to cron (message + keyboard + pagination)
                    return $this->getInfoByName($searchTerm, $callbackChatId, $newPage, $cbBotId, $command);
                }
            }

            // Unknown callback type
            return response()->json(['status' => 'callback ignored'], 200);
        }

        // ======================================================
        // B) NORMAL TEXT MESSAGE FLOW (find, setcid, etc.)
        // ======================================================

        $messageData = $decoded['message']
            ?? $decoded['business_message']
            ?? null;

        if (!$messageData) {
            // \Log::warning('No message or business_message found in webhook (and no callback_query).');
            return;
        }

        $chatId    = $messageData['chat']['id'] ?? null;
        $fromId    = $messageData['from']['id'] ?? null;
        $user      = DB::table('users')->where('telegram_user_id', $fromId)->first();
        if (!$user) {
            \Log::info("Unauthorized user catched: $fromId. Skipping processing.");
            return response()->json(['status' => 'Unauthorized user catched'], 200);
        }

        $message   = $messageData['text'] ?? null;
        $groupName = $messageData['chat']['title'] ?? 'private';

        $groupId      = $groupName !== 'private' ? $chatId : null;
        $duplicateKey = 'telegram_duplicate_' . md5($chatId . '_' . $groupId . '_' . strtolower($message));
        $replyNote = $messageData['reply_to_message']['text'] ?? null;
        // \Log::info("replyNote");
        // \Log::info($replyNote);


        $isFirstBotToRespond = Cache::add($duplicateKey, true, 5);

        try {
            if (!$isFirstBotToRespond) {
                // \Log::info("Duplicate Telegram message detected - not responding again.");
                return response()->json(['status' => 'skipped_duplicate_response'], 200);
            }

            // ================== EXISTING LOGIC: find ==================
            if (str_starts_with(strtolower($message), 'find')) {
                $parts = array_map('trim', explode(',', $message));

                if ($communicationEnabled) {
                    $command = $message ?? null;
                    // \Log::info($message);
                    // \Log::info("message");
                    if (count($parts) != 2 || strlen($parts[1]) < 2) {
                        if ($fromId == $chatId) {
                            $result = $this->getInfoByName(null, $chatId, 1, $bot_id, $command);
                            return $result;
                        }
                        return null;
                    } else {
                        $name   = $parts[1];
                        $result = $this->getInfoByName($name, $chatId, 1, $bot_id, $command);
                        return $result;
                    }
                }
            }

            // ================== EXISTING LOGIC: setcid ==================
            if (str_starts_with(strtolower($message), 'setcid')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) < 2 || count($parts) > 3 || !is_numeric($parts[1])) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setcid,ACCOUNT_NUMBER\nExample: setcid,101";
                        if ($communicationEnabled) {
                            return [
                                'message'  => $errorMsg,
                                'keyboard' => null,
                            ];
                        }
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyChatId  =  $chatId;

                if ($communicationEnabled) {
                    $result =  $this->linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id);
                    return $result;
                }
            }

            // ================== EXISTING LOGIC: setemail ==================
            if (str_starts_with(strtolower($message), 'setemail')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) != 3 || !is_numeric($parts[1]) || !filter_var($parts[2], FILTER_VALIDATE_EMAIL)) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setemail,ACCOUNT_NUMBER,EMAIL\nExample: setemail,101,test@example.com";
                        if ($communicationEnabled) {
                            return [
                                'message'  => $errorMsg,
                                'keyboard' => null,
                            ];
                        }
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyEmail    = $parts[2];

                if ($communicationEnabled) {
                    $result =  $this->linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id);
                    return $result;
                }
            }

            // ================== EXISTING LOGIC: setwp ==================
            if (str_starts_with(strtolower($message), 'setwp')) {
                $parts = array_map('trim', explode(',', $message));

                if (count($parts) != 3 || !is_numeric($parts[1]) || !preg_match('/^\+?[0-9]{8,15}$/', $parts[2])) {
                    if ($fromId == $chatId) {
                        $errorMsg = "Invalid format. Use: setwp,ACCOUNT_NUMBER,WHATSAPP_NO\nExample: setwp,101,+919876543210";
                        if ($communicationEnabled) {
                            return [
                                'message'  => $errorMsg,
                                'keyboard' => null,
                            ];
                        }
                    }
                    return response()->json(['status' => 'invalid_format'], 200);
                }

                $accountNumber = $parts[1];
                $partyWpNo     = $parts[2];
                if ($communicationEnabled) {
                    $result = $this->linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id);
                    return $result;
                }
            }

            // ================== EXISTING LOGIC: gbal ==================
            if (str_starts_with(strtolower($message), 'gbal')) {
                $parts = array_map('trim', explode(',', $message));

                if ($communicationEnabled) {
                    if (count($parts) != 2 || empty($parts[1])) {
                        if ($fromId == $chatId) {
                            $result =  $this->getInfoByGroupSRN(null, $chatId, 1, $bot_id);
                            return $result;
                        }
                    } else {
                        $name = $parts[1];
                        $result =  $this->getInfoByGroupSRN($name, $chatId, 1, $bot_id, $message);
                        return $result;
                    }
                }
            }

            // ================== EXISTING LOGIC: bal / balance ==================
            if (preg_match('/^(bal(ance)?)$/i', explode(',', trim($message))[0])) {
                $parts = array_map('trim', explode(',', $message));
                if ($communicationEnabled) {
                    if (count($parts) != 2 || !is_numeric($parts[1])) {
                        if ($fromId == $chatId) {
                            $result = $this->getBalanceByChatId($chatId, null, $bot_id);
                            return $result;
                        }
                    } else {
                        $accNo = $parts[1];
                        $result = $this->getBalanceByChatId($chatId, $accNo, $bot_id);
                        return $result;
                    }
                    return response()->json(['status' => 'balance_for_account_sent'], 200);
                }
            }

            // ================== EXISTING LOGIC: txn ==================
            $supportedCurrencies = ['USD', 'AED', 'INR', 'GBP', 'EUR', 'CNY', 'HKD'];
            $message = trim($message);

            if (str_starts_with(strtolower($message), 'txn')) {
                $parts = array_map('trim', explode(',', $message));
                $currency = null;
                $partyAccNo = null;
                $error = null;

                if (count($parts) !== 2 || !preg_match('/^txn([A-Za-z]{3})$/i', $parts[0]) || !is_numeric($parts[1])) {
                    $error = "Invalid format.\nUse: txninr,123456 (currency code and account number required, comma-separated)";
                } else {
                    $currency = strtoupper(substr($parts[0], 3));
                    $partyAccNo = $parts[1];

                    if (!in_array($currency, $supportedCurrencies)) {
                        $error = "Unsupported currency: {$currency}. Supported: " . implode(', ', $supportedCurrencies);
                    }
                }

                if ($communicationEnabled) {
                    if ($error) {
                        if ($fromId === $chatId) {
                            $result =  $this->getAcTxnData(null, null, $chatId, $fromId, [], 'telegram', $fromId, $error, null, null, null, $bot_id);
                            return $result;
                        } else {
                            \Log::info("Error exists, but not sending because fromId !== chatId");
                        }
                    } else {
                        $result =  $this->getAcTxnData($currency, $partyAccNo, $chatId, $fromId, [], 'telegram', $fromId, null, null, null, null, $bot_id);
                        return $result;
                    }
                }
            }

            // ================== EXISTING LOGIC: 5-part INR,101,103,1000,Hello ==================
            // if (str_contains($message, ',')) {
            //     $parts5 = array_map('trim', explode(',', $message));

            //     if (count($parts5) !== 5 || in_array('', $parts5, true)) {
            //         if ($fromId == $chatId) {
            //             $missingParts = [
            //                 "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"
            //             ];
            //             if ($communicationEnabled) {
            //                 $result = $this->processWebhookData($decoded, $missingParts, $bot_id);
            //                 return $result;
            //             } else {
            //                 $this->dispatchAsync(
            //                     fn() => $this->processWebhookData($decoded, $missingParts, $bot_id),
            //                     'processWebhookDataErrorHandling'
            //                 );
            //                 return response()->json(['status' => 'invalid_5_parts'], 200);
            //             }
            //         }
            //     }

            //     $currency = strtoupper($parts5[0]);
            //     if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            //         return response()->json(['status' => 'ignored_non_currency'], 200);
            //     }

            //     if (!in_array($currency, $supportedCurrencies, true)) {
            //         $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
            //         if ($communicationEnabled) {
            //             $result = $this->processWebhookData($decoded, [$errorMessage], $bot_id);
            //             return $result;
            //         } else {
            //             $this->dispatchAsync(
            //                 fn() => $this->processWebhookData($decoded, [$errorMessage], $bot_id),
            //                 'processWebhookDataErrorHandling'
            //             );
            //             return response()->json(['status' => 'invalid_currency'], 200);
            //         }
            //     }

            //     $message = implode(',', array_map('strtolower', $parts5));

            //     if (isset($decoded['message'])) {
            //         $decoded['message']['text'] = $message;
            //     } elseif (isset($decoded['business_message'])) {
            //         $decoded['business_message']['text'] = $message;
            //     }
            //     if ($communicationEnabled) {
            //         $result = $this->processWebhookData($decoded, [], $bot_id);
            //         return $result;
            //     } else {
            //         $this->dispatchAsync(
            //             fn() => $this->processWebhookData($decoded, [], $bot_id),
            //             'processWebhookData'
            //         );
            //         return response()->json(['status' => 'processed'], 200);
            //     }
            // }

            if (str_contains($message, ',')) {
                $parts5      = array_map('trim', explode(',', $message));
                $numParts    = count($parts5);
                $hasReplyNote = !empty($replyNote);

                if ($numParts < 4 || $numParts > 5 || ($numParts == 4 && !$hasReplyNote)) {
                    if ($fromId == $chatId) {
                        $missingParts = [
                            "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)"
                        ];
                        // $this->dispatchAsync(
                        //     fn() => $this->processWebhookData($decoded, $missingParts, $bot_id),
                        //     'processWebhookDataErrorHandling'
                        // );
                        if ($communicationEnabled) {
                            $result = $this->processWebhookData($decoded, $missingParts, $bot_id);
                            return $result;
                        }
                    }
                }

                $longNote = null;

                if ($numParts == 5) {
                    $normalizedParts = $parts5;
                    if ($hasReplyNote) {
                        $longNote = trim($replyNote);
                    }
                } else {
                    $normalizedParts = [
                        $parts5[0],
                        $parts5[1],
                        $parts5[2],
                        $parts5[3],
                        ''
                    ];
                    $longNote = trim($replyNote);
                }

                $currency = strtoupper($normalizedParts[0]);
                if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                    return response()->json(['status' => 'ignored_non_currency'], 200);
                }

                if (!in_array($currency, $supportedCurrencies, true)) {
                    $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
                    if ($communicationEnabled) {
                        $result = $this->processWebhookData($decoded, [$errorMessage], $bot_id);
                        return $result;
                    }
                }

                $message = implode(',', array_map('strtolower', $normalizedParts));

                // if (isset($data['message'])) {
                //     $data['message']['text'] = $message;
                // } elseif (isset($data['business_message'])) {
                //     $data['business_message']['text'] = $message;
                // }

                if (isset($decoded['message'])) {
                    $decoded['message']['text'] = $message;
                } elseif (isset($decoded['business_message'])) {
                    $decoded['business_message']['text'] = $message;
                }

                if ($longNote !== null) {
                    $decoded['long_note'] = $longNote;
                }

                // \Log::info($decoded);
                // \Log::info("----1111");

                if ($communicationEnabled) {
                    $result = $this->processWebhookData($decoded, [], $bot_id);
                    return $result;
                }

                // $this->dispatchAsync(
                //     fn() => $this->processWebhookData($data, [], $bot_id),
                //     'processWebhookData'
                // );

                return response()->json(['status' => 'processed'], 200);
            }
        } catch (\Throwable $e) {
            \Log::error('Exception in handleWebhook:', ['message' => $e->getMessage()]);
        }

        return response()->json(['status' => 'success'], 200);
    }



    private function isTelegramIP($ip)
    {
        $telegramCIDRs = [
            '91.108.4.0/22',   // Covers 91.108.4.0 - 91.108.7.255
            '91.108.56.0/22',  // Covers 91.108.56.0 - 91.108.59.255
            '149.154.160.0/20' // Covers 149.154.160.0 - 149.154.175.255
        ];

        foreach ($telegramCIDRs as $cidr) {
            list($subnet, $bits) = explode('/', $cidr);
            $ipDecimal = ip2long($ip);
            $subnetDecimal = ip2long($subnet);
            $mask = -1 << (32 - $bits);

            if (($ipDecimal & $mask) === ($subnetDecimal & $mask)) {
                return true;
            }
        }
        return false;
    }

    private function dispatchAsync(callable $callback, string $taskName)
    {
        // dispatch(function () use ($callback, $taskName) {
        //     try {
        //         $callback();
        //     } catch (\Throwable $e) {
        //         \Log::error("Error in {$taskName}:", ['message' => $e->getMessage()]);
        //     }
        // });

        try {
            $callback();
        } catch (\Throwable $e) {
            \Log::error("Error in {$taskName}:", ['message' => $e->getMessage()]);
        }
    }

    public function getAcTxnData($currency, $partyAccNo, $chatId, $fromId, $missingParts = [], $source = 'telegram', $from = null, $error = null, $g_id = null, $messageId = null, $instanceId = null, $bot_id = null)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
            if (!empty($error)) {
                if ($source === 'telegram') {
                    // \Log::info('Error caught - sending to Telegram');

                    if ($communicationEnabled) {
                        return [
                            'message'  => $error,
                            'keyboard' => null,
                        ];
                    }
                    $this->sendMessageToTelegram($chatId, $error, null, $bot_id);
                    return response()->json(['status' => 'error sent'], 200);
                } elseif ($source === 'whatsapp') {
                    // \Log::info('Error caught - sending to WhatsApp');
                    $this->whatsappService->sendMessage($from, $error, false, $from, null, $instanceId);
                    return response()->json(['status' => 'error sent'], 200);
                }
            }

            $stringtable = "transaction_" . strtolower($currency);
            $partyTable = "party";

            $partyData = DB::table($partyTable)
                ->where('ac_number', $partyAccNo)
                ->select('srn', 'party_name')
                ->first();

            if (!$partyData) {
                $errorMessage = "No account found for number: $partyAccNo.";
                if ($source === 'telegram') {
                    if ($communicationEnabled) {
                        return [
                            'message'  => $errorMessage,
                            'keyboard' => null,
                        ];
                    }
                    $this->sendMessageToTelegram($chatId, $errorMessage, null, $bot_id);
                } elseif ($source === 'whatsapp') {
                    $this->whatsappService->sendMessage($g_id, $errorMessage, false, $from, null, $instanceId);
                }
                return;
            }

            $partySrn = $partyData->srn;

            // Fetch recent transactions
            $recentTransactions = DB::table("$stringtable as txn")
                ->leftJoin("$partyTable as dr", 'txn.dr_party', '=', 'dr.srn')
                ->leftJoin("$partyTable as cr", 'txn.cr_party', '=', 'cr.srn')
                ->where(function ($query) use ($partySrn) {
                    $query->where('txn.dr_party', $partySrn)
                        ->orWhere('txn.cr_party', $partySrn);
                })
                ->orderBy('txn.timest', 'desc')
                ->limit(5)
                ->select('txn.*', 'dr.party_name as dr_name', 'cr.party_name as cr_name')
                ->get();

            if ($recentTransactions->isEmpty()) {
                $errorMessage = "No recent transactions found for AC no: $partyAccNo in $currency.";
                if ($source === 'telegram') {
                    if ($communicationEnabled) {
                        return [
                            'message'  => $errorMessage,
                            'keyboard' => null,
                        ];
                    }
                    $this->sendMessageToTelegram($chatId, $errorMessage, null, $bot_id);
                } elseif ($source === 'whatsapp') {
                    $this->whatsappService->sendMessage($g_id, $errorMessage, false, $from, null, $instanceId);
                }
                return;
            }

            // Build the response message
            $responseMessage = "*Latest Transactions for AC no of:* " . $partyAccNo . " in *" . $this->escapeMarkdownAcc($currency) . "*\n\n";
            foreach ($recentTransactions as $txn) {
                $txnType = ($txn->dr_party == $partySrn) ? "Debit" : "Credit";
                $otherPartyName = ($txn->dr_party == $partySrn) ? ($txn->cr_name ?? "Unknown") : ($txn->dr_name ?? "Unknown");

                $responseMessage .= "*Date:* " . $txn->timest . "\n";
                $responseMessage .= "*Srn:* " . $this->escapeMarkdownAcc("{$currency}_{$txn->srn}") . "\n";
                $responseMessage .= "*Txn Type:* " . $txnType . "\n";
                $responseMessage .= "*Party:* " . $this->escapeMarkdownAcc($otherPartyName) . "\n";
                $responseMessage .= "*Amount:* " . number_format($txn->amount, 2) . "\n";
                $responseMessage .= "*Note:* " . $this->escapeMarkdownAcc($txn->note ?? 'N/A') . "\n";
                $responseMessage .= "\n";
            }

            // Send the response message based on the source
            if ($source === 'telegram') {
                // if ($communicationEnabled) {
                //     return [
                //         'message'  => $responseMessage,
                //         'keyboard' => null,
                //     ];
                // }
                if ($communicationEnabled) {
                    $cleanMessage = str_replace(['*', '`'], '', $responseMessage);

                    return [
                        'message'  => $cleanMessage,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $responseMessage, null, $bot_id);
            } elseif ($source === 'whatsapp') {
                $this->whatsappService->sendMessage($g_id, $responseMessage, false, $from, null, $instanceId);
                if (!empty($messageId)) {
                    $this->whatsappService->deleteWhatsappMessage($messageId);
                }
            }
        } catch (\Throwable $e) {
            \Log::error('Exception in getAcTxnData:', ['message' => $e->getMessage()]);
        }
    }
    // public function getAcTxnData($currency, $partyAccNo, $chatId, $fromId, $missingParts = [], $source = 'telegram', $from = null, $error = null, $g_id = null, $messageId = null, $instanceId = null, $bot_id = null)
    // {
    //     try {
    //         if (!empty($error)) {
    //             if ($source === 'telegram') {
    //                 \Log::info('Error caught - sending to Telegram');
    //                 $this->sendMessageToTelegram($chatId, $error, null, $bot_id);
    //                 return response()->json(['status' => 'error sent'], 200);
    //             } elseif ($source === 'whatsapp') {
    //                 \Log::info('Error caught - sending to WhatsApp');
    //                 $this->whatsappService->sendMessage($from, $error, false, $from, null, $instanceId);
    //                 return response()->json(['status' => 'error sent'], 200);
    //             }
    //         }

    //         $stringtable = "transaction_" . strtolower($currency);
    //         $partyTable = "party";

    //         $partyData = DB::table($partyTable)
    //             ->where('ac_number', $partyAccNo)
    //             ->select('srn', 'party_name')
    //             ->first();

    //         if (!$partyData) {
    //             $errorMessage = "No account found for number: $partyAccNo.";
    //             if ($source === 'telegram') {
    //                 $this->sendMessageToTelegram($chatId, $errorMessage, null, $bot_id);
    //             } elseif ($source === 'whatsapp') {
    //                 $this->whatsappService->sendMessage($g_id, $errorMessage, false, $from, null, $instanceId);
    //             }
    //             return;
    //         }

    //         $partySrn = $partyData->srn;

    //         // Fetch recent transactions
    //         $recentTransactions = DB::table("$stringtable as txn")
    //             ->leftJoin("$partyTable as dr", 'txn.dr_party', '=', 'dr.srn')
    //             ->leftJoin("$partyTable as cr", 'txn.cr_party', '=', 'cr.srn')
    //             ->where(function ($query) use ($partySrn) {
    //                 $query->where('txn.dr_party', $partySrn)
    //                     ->orWhere('txn.cr_party', $partySrn);
    //             })
    //             ->orderBy('txn.timest', 'desc')
    //             ->limit(5)
    //             ->select('txn.*', 'dr.party_name as dr_name', 'cr.party_name as cr_name')
    //             ->get();

    //         if ($recentTransactions->isEmpty()) {
    //             $errorMessage = "No recent transactions found for AC no: $partyAccNo in $currency.";
    //             if ($source === 'telegram') {
    //                 $this->sendMessageToTelegram($chatId, $errorMessage, null, $bot_id);
    //             } elseif ($source === 'whatsapp') {
    //                 $this->whatsappService->sendMessage($g_id, $errorMessage, false, $from, null, $instanceId);
    //             }
    //             return;
    //         }

    //         // Build the response message
    //         $responseMessage = "*Latest Transactions for AC no of:* " . $partyAccNo . " in *" . $this->escapeMarkdownAcc($currency) . "*\n\n";
    //         foreach ($recentTransactions as $txn) {
    //             $txnType = ($txn->dr_party == $partySrn) ? "Debit" : "Credit";
    //             $otherPartyName = ($txn->dr_party == $partySrn) ? ($txn->cr_name ?? "Unknown") : ($txn->dr_name ?? "Unknown");

    //             $responseMessage .= "*Date:* " . $txn->timest . "\n";
    //             $responseMessage .= "*Srn:* " . $this->escapeMarkdownAcc("{$currency}_{$txn->srn}") . "\n";
    //             $responseMessage .= "*Txn Type:* " . $txnType . "\n";
    //             $responseMessage .= "*Party:* " . $this->escapeMarkdownAcc($otherPartyName) . "\n";
    //             $responseMessage .= "*Amount:* " . number_format($txn->amount, 2) . "\n";
    //             $responseMessage .= "*Note:* " . $this->escapeMarkdownAcc($txn->note ?? 'N/A') . "\n";
    //             $responseMessage .= "\n";
    //         }

    //         // Send the response message based on the source
    //         if ($source === 'telegram') {
    //             $this->sendMessageToTelegram($chatId, $responseMessage, null, $bot_id);
    //         } elseif ($source === 'whatsapp') {
    //             $this->whatsappService->sendMessage($g_id, $responseMessage, false, $from, null, $instanceId);
    //             if (!empty($messageId)) {
    //                 $this->whatsappService->deleteWhatsappMessage($messageId);
    //             }
    //         }
    //     } catch (\Throwable $e) {
    //         \Log::error('Exception in getAcTxnData:', ['message' => $e->getMessage()]);
    //     }
    // }

    public function escapeMarkdownAcc($text)
    {
        $specialChars = ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'];
        $escapedText = str_replace($specialChars, array_map(fn($char) => "\\" . $char, $specialChars), $text);
        return $escapedText;
    }

    public function handleTransaction($data, $isWebhook = false, $bot_id = null)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            // \Log::info("data*******");
            // \Log::info($data);
            // $decoded = [];
            // if (!empty($data['telegram_webhook_response'])) {
            //     $decoded = json_decode($data['telegram_webhook_response'], true);
            // }
            // if ($communicationEnabled) {
            //     $message = $decoded['message']['text'] ?? null;
            //     $chatId = $decoded['message']['chat']['id'] ?? null;
            //     $fromId = $decoded['message']['from']['id'] ?? null;
            // } else {
            //     $message = $data['message']['text'] ?? null;
            //     $chatId = $data['message']['chat']['id'] ?? null;
            //     $fromId = $data['message']['from']['id'] ?? null;
            // }

            // if ($communicationEnabled) {
            //     $message = $decoded['message']['text'] ?? null;
            //     $chatId  = $decoded['message']['chat']['id'] ?? null;
            //     $fromId  = $decoded['message']['from']['id'] ?? null;
            //     $longNotes = $decoded['long_note'] ?? ($data['long_note'] ?? null);
            // } else {
            //     $message = $data['message']['text'] ?? null;
            //     $chatId  = $data['message']['chat']['id'] ?? null;
            //     $fromId  = $data['message']['from']['id'] ?? null;
            //     $longNotes = $data['long_note'] ?? null;
            // }

            $message = $data['message']['text'] ?? null;
            $chatId  = $data['message']['chat']['id'] ?? null;
            $fromId  = $data['message']['from']['id'] ?? null;
            $longNotes = $data['long_note'] ?? null;

            \Log::info('Telegram Message Received in main fn', [
                'message' => $message,
                'chat_id' => $chatId,
                'from_id' => $fromId,
                'longNotes' => $longNotes
            ]);

            if (!$message) {
                \Log::info('No message received');
                return;
            }

            $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
            if (!$user) {
                // \Log::info("Unauthorized user: $fromId. Skipping processing.");
                //return;
            }

            $userId = $user ? $user->id : 1;
            $parts = $isWebhook ? array_map('trim', explode(',', $message, 5)) : array_map('trim', explode(',', $message, 4));
            if (count($parts) < ($isWebhook ? 5 : 4)) {
                \Log::info('Invalid message format');
                return;
            }

            if ($isWebhook) {
                // \Log::info("user_id");
                $type = $parts[0];
                $dr_party = (float) $parts[1];
                $cr_party = (float) $parts[2];
                $tras_amount = (float) $parts[3];
                $note = $parts[4];
                $drid = DB::table('party')->where('ac_number', $dr_party)->value('srn') ?? null;
                $crid = DB::table('party')->where('ac_number', $cr_party)->value('srn') ?? null;

                $dr_chatId = DB::table('party')->where('srn', $drid)->value('chat_id');
                $cr_chatId = DB::table('party')->where('srn', $crid)->value('chat_id');
                $dr_wpchatId = DB::table('party')->where('srn', $drid)->value('whatsapp_chat_id');
                $cr_wpchatId = DB::table('party')->where('srn', $crid)->value('whatsapp_chat_id');

                if (!$drid || !$crid) {
                    \Log::error('One of the parties is missing.');
                    return;
                }
            } else {
                $currencyType = $parts[0];
                $transactionType = strtolower(substr($currencyType, 0, 2));
                $type = substr($currencyType, 2);
                $second_party = (float) $parts[1];
                $tras_amount = (float) $parts[2];
                $note = $parts[3];

                $party = DB::table('party')->where('chat_id', $chatId)->select('srn', 'ac_number')->first();
                $second_party = DB::table('party')->where('ac_number', $second_party)->select('srn', 'ac_number')->first();

                if (!$party || !$second_party) {
                    //\Log::error('One of the parties is missing.');
                    return;
                }

                $drid = ($transactionType === 'cr') ? $second_party->srn : $party->srn;
                $crid = ($transactionType === 'cr') ? $party->srn : $second_party->srn;

                $dr_party = $party->ac_number;
                $cr_party = $second_party->ac_number;
            }

            $stringtable = "transaction_$type";

            //\Log::info("Transaction data: Type=$type, CR=$crid, DR=$drid, Amount=$tras_amount, Note=$note");

            // Check for recent transactions

            $recentTransaction = PendingTransaction::where(function ($query) use ($drid, $crid) {
                $query->where('dr_party', $drid)->where('cr_party', $crid)
                    ->orWhere('dr_party', $crid)->where('cr_party', $drid);
            })
                // ->where('user_id',$userId)
                ->where('tr_amount', $tras_amount)
                ->where('timest', '>=', now()->subMinutes(10))
                ->first();
            // $recentTransaction = DB::table($stringtable)
            //     ->where(function ($query) use ($drid, $crid) {
            //         $query->where('dr_party', $drid)->where('cr_party', $crid)
            //             ->orWhere('dr_party', $crid)->where('cr_party', $drid);
            //     })
            //     // ->where('user_id',$userId)
            //     ->where('amount', $tras_amount)
            //     ->where('timest', '>=', now()->subMinutes(10))
            //     ->first();
            if ($recentTransaction) {
                $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
                if ($timePassed < 10) {
                    $timeRemaining = 10 + $timePassed;
                    $timeRemainingFormatted = (int) $timeRemaining;

                    $msg = "Please wait for {$timeRemainingFormatted} minutes before sending another same transaction.";
                    if ($communicationEnabled) {
                        return [
                            'message'  => $msg,
                            'keyboard' => null,
                        ];
                    }
                    $this->sendMessageToTelegram(
                        $chatId,
                        $msg,
                        null,
                        $bot_id
                    );
                    return ['status' => 'success'];
                }
            }

            $drdata = $this->checkAmount($type, $drid);
            $crdata = $this->checkAmount($type, $crid);
            $drRemain = round($drdata) - round($tras_amount);
            $crRemain = round($crdata) + round($tras_amount);
            $date = now()->format('Y-m-d H:i:s');


            // if ($drid && $crid && $tras_amount > 0 && $note) {
            if ($drid && $crid && $tras_amount > 0) {

                $pendingTransaction = PendingTransaction::create([
                    'user_id'       => $userId,
                    'dr_party'      => $drid,
                    'cr_party'      => $crid,
                    'currency' => strtoupper($type),
                    'tr_amount'     => $tras_amount,
                    'status'        => 'pending',
                    'note'          => $note ?? '',
                    'long_note'     => $longNotes ?? '',
                    'attachment'    => $storedFileName ?? null,
                    'timest'        => $date,
                ]);
                $insertID =  $pendingTransaction->id;

                $srn = $insertID ? "p{$type}_{$insertID}" : '';

                $responseMessage = "Date: *$date*\n";
                $responseMessage .= $srn ? "Srn: *$srn*\n" : "Type: *$type*\n";
                $responseMessage .= "Debit Party: *$dr_party*\nCredit Party: *$cr_party*\nAmount: *$tras_amount*\n";

                if (!empty($note)) {
                    $responseMessage .= "Note: *$note*";
                }

                // if ($communicationEnabled) {
                //     return [
                //         'message'  => $responseMessage,
                //         'keyboard' => null,
                //     ];
                // }
                if ($communicationEnabled) {
                    $cleanMessage = str_replace(['*', '`'], '', $responseMessage);

                    return [
                        'message'  => $cleanMessage,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $responseMessage, null, $bot_id);
                // $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, $bot_id);
                // $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, $bot_id);
                // $this->whatsappService->sendMessage($dr_wpchatId, "Debit Notification:\n" . $responseMessage, false, $dr_wpchatId);
                // $this->whatsappService->sendMessage($cr_wpchatId, "Credit Notification:\n" . $responseMessage, false, $cr_wpchatId);
                return ['status' => 'success'];
            }
        } catch (\Exception $e) {
            \Log::error('Error in handleTransaction:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    // public function handleTransaction($data, $isWebhook = false, $bot_id = null)
    // {
    //     try {
    //         $message = $data['message']['text'] ?? null;
    //         $chatId = $data['message']['chat']['id'] ?? null;
    //         $fromId = $data['message']['from']['id'] ?? null;
    //         \Log::info('Telegram Message Received in main fn', [
    //             'message' => $message,
    //             'chat_id' => $chatId,
    //             'from_id' => $fromId,
    //         ]);

    //         if (!$message) {
    //             \Log::info('No message received');
    //             return;
    //         }

    //         $user = DB::table('users')->where('telegram_user_id', $fromId)->first();
    //         if (!$user) {
    //             //\Log::info("Unauthorized user: $fromId. Skipping processing.");
    //             //return;
    //         }

    //         $userId = $user ? $user->id : 1;

    //         $parts = $isWebhook ? array_map('trim', explode(',', $message, 5)) : array_map('trim', explode(',', $message, 4));
    //         if (count($parts) < ($isWebhook ? 5 : 4)) {
    //             \Log::info('Invalid message format');
    //             return;
    //         }

    //         if ($isWebhook) {
    //             $type = $parts[0];
    //             $dr_party = (float) $parts[1];
    //             $cr_party = (float) $parts[2];
    //             $tras_amount = (float) $parts[3];
    //             $note = $parts[4];
    //             $drid = DB::table('party')->where('ac_number', $dr_party)->value('srn') ?? null;
    //             $crid = DB::table('party')->where('ac_number', $cr_party)->value('srn') ?? null;

    //             $dr_chatId = DB::table('party')->where('srn', $drid)->value('chat_id');
    //             $cr_chatId = DB::table('party')->where('srn', $crid)->value('chat_id');
    //             $dr_wpchatId = DB::table('party')->where('srn', $drid)->value('whatsapp_chat_id');
    //             $cr_wpchatId = DB::table('party')->where('srn', $crid)->value('whatsapp_chat_id');

    //             if (!$drid || !$crid) {
    //                 //\Log::error('One of the parties is missing.');
    //                 return;
    //             }
    //         } else {
    //             $currencyType = $parts[0];
    //             $transactionType = strtolower(substr($currencyType, 0, 2));
    //             $type = substr($currencyType, 2);
    //             $second_party = (float) $parts[1];
    //             $tras_amount = (float) $parts[2];
    //             $note = $parts[3];

    //             $party = DB::table('party')->where('chat_id', $chatId)->select('srn', 'ac_number')->first();
    //             $second_party = DB::table('party')->where('ac_number', $second_party)->select('srn', 'ac_number')->first();

    //             if (!$party || !$second_party) {
    //                 //\Log::error('One of the parties is missing.');
    //                 return;
    //             }

    //             $drid = ($transactionType === 'cr') ? $second_party->srn : $party->srn;
    //             $crid = ($transactionType === 'cr') ? $party->srn : $second_party->srn;

    //             $dr_party = $party->ac_number;
    //             $cr_party = $second_party->ac_number;
    //         }

    //         $stringtable = "transaction_$type";
    //         //\Log::info("Transaction data: Type=$type, CR=$crid, DR=$drid, Amount=$tras_amount, Note=$note");

    //         // Check for recent transactions
    //         $recentTransaction = DB::table($stringtable)
    //             ->where(function ($query) use ($drid, $crid) {
    //                 $query->where('dr_party', $drid)->where('cr_party', $crid)
    //                     ->orWhere('dr_party', $crid)->where('cr_party', $drid);
    //             })
    //             // ->where('user_id',$userId)
    //             ->where('amount', $tras_amount)
    //             ->where('timest', '>=', now()->subMinutes(10))
    //             ->first();

    //         if ($recentTransaction) {
    //             $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
    //             if ($timePassed < 10) {
    //                 $timeRemaining = 10 + $timePassed;
    //                 $timeRemainingFormatted = (int) $timeRemaining;
    //                 $this->sendMessageToTelegram(
    //                     $chatId,
    //                     "Please wait for {$timeRemainingFormatted} minutes before sending another same transaction.",
    //                     null,
    //                     $bot_id
    //                 );
    //                 return ['status' => 'success'];
    //             }
    //         }

    //         $drdata = $this->checkAmount($type, $drid);
    //         $crdata = $this->checkAmount($type, $crid);
    //         $drRemain = round($drdata) - round($tras_amount);
    //         $crRemain = round($crdata) + round($tras_amount);
    //         $date = now()->format('Y-m-d H:i:s');

    //         // \Log::info("Transaction Details telegram", [
    //         //     'drid' => $drid,
    //         //     'crid' => $crid,
    //         //     'drdata' => $drdata,
    //         //     'crdata' => $crdata,
    //         //     'tras_amount' => $tras_amount,
    //         //     'drRemain' => $drRemain,
    //         //     'crRemain' => $crRemain,
    //         //     'date' => $date
    //         // ]);

    //         if ($drid && $crid && $tras_amount > 0 && $note) {
    //             // $transactionData = [
    //             //     'timest' => $date,
    //             //     'user_id' => $userId,
    //             //     'dr_party' => $drid,
    //             //     'cr_party' => $crid,
    //             //     'amount' => $tras_amount,
    //             //     'note' => $note,
    //             //     'dr_party_balance' => $drRemain,
    //             //     'cr_party_balance' => $crRemain,
    //             //     'info' => ($data['trans_type'] ?? '') === 'commission' ? 5 : 0,
    //             // ];

    //             $pendingTransaction = PendingTransaction::create([
    //                 'user_id'       => $userId,
    //                 'dr_party'      => $drid,
    //                 'cr_party'      => $crid,
    //                 'currency' => strtoupper($type),
    //                 'tr_amount'     => $tras_amount,
    //                 'status'        => 'pending',
    //                 'note'          => $note ?? '',
    //                 'long_note'     => $longNotes ?? '',
    //                 'attachment'    => $storedFileName ?? null,
    //                 'timest'        => $date,
    //                 // 'include_attachment' => $includeAttachment,
    //             ]);
    //             $insertID =  $pendingTransaction->id;


    //             // $insertID = DB::table($stringtable)->insertGetId($transactionData);
    //             //\Log::info('transactionData:', $transactionData);
    //             //\Log::info('insertID: ' . $insertID);

    //             $srn = $insertID ? "p{$type}_{$insertID}" : '';

    //             $responseMessage = "Date: *$date*\n";
    //             $responseMessage .= $srn ? "Srn: *$srn*\n" : "Type: *$type*\n";
    //             $responseMessage .= "Debit Party: *$dr_party*\nCredit Party: *$cr_party*\nAmount: *$tras_amount*\nNote: *$note*";

    //             $this->sendMessageToTelegram($chatId, $responseMessage, null, $bot_id);
    //             // $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, $bot_id);
    //             // $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, $bot_id);
    //             // $this->whatsappService->sendMessage($dr_wpchatId, "Debit Notification:\n" . $responseMessage, false, $dr_wpchatId);
    //             // $this->whatsappService->sendMessage($cr_wpchatId, "Credit Notification:\n" . $responseMessage, false, $cr_wpchatId);
    //             return ['status' => 'success'];
    //         }
    //     } catch (\Exception $e) {
    //         \Log::error('Error in handleTransaction:', [
    //             'message' => $e->getMessage(),
    //             'file' => $e->getFile(),
    //             'line' => $e->getLine(),
    //             'trace' => $e->getTraceAsString(),
    //         ]);
    //     }
    // }

    public function storeTransactionData($data)
    {
        return $this->handleTransaction($data, false);
    }

    public function processWebhookData($data, $missingParts = [], $bot_id = null)
    {
        $chatId = $data['message']['chat']['id'] ?? null;
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
            if (!empty($missingParts)) {
                $missingPartsMessage = implode(', ', $missingParts);
                // \Log::info($missingPartsMessage);
                if ($communicationEnabled) {
                    return [
                        'message'  => $missingPartsMessage,
                        'keyboard' => null,
                    ];
                }
                \Log::info("processWebhookData called");
                \Log::info($missingPartsMessage);
                $this->sendMessageToTelegram($chatId, $missingPartsMessage, null, $bot_id);
                return;
            }
            \Log::info("return handleTransaction");
            \Log::info($data);
            return $this->handleTransaction($data, true, $bot_id);
        } catch (\Exception $e) {
            \Log::error("Error processing webhook data: " . $e->getMessage());
        }
    }

    // public function getInfoByName($data, $chatId, $page = 1, $bot_id)
    // {
    //     try {
    //         if (empty($data)) {
    //             $this->sendMessageToTelegram($chatId, "Invalid format. Use: find,123456 (comma required and party name must follow)", null, $bot_id);
    //             return;
    //         }

    //         $limit = 10;
    //         $offset = ($page - 1) * $limit;

    //         $parties = DB::table('party')
    //             ->where('party_name', 'LIKE', '%' . $data . '%')
    //             ->offset($offset)
    //             ->limit($limit)
    //             ->get();

    //         $totalCount = DB::table('party')
    //             ->where('party_name', 'LIKE', '%' . $data . '%')
    //             ->count();

    //         if ($parties->isNotEmpty()) {
    //             $message = "Found Parties (Page $page):\n\n";

    //             foreach ($parties as $item) {
    //                 $message .= "*Party Name:* " . $this->escapeMarkdown($item->party_name) . "\n";
    //                 $message .= "*Account Number:* " . $this->escapeMarkdown($item->ac_number) . "\n\n";
    //             }

    //             // Properly format inline buttons for pagination
    //             $inlineKeyboard = [
    //                 'inline_keyboard' => []
    //             ];

    //             $paginationButtons = [];

    //             if ($page > 1) {
    //                 $paginationButtons[] = [
    //                     'text' => '⬅️ Previous',
    //                     'callback_data' => "page:" . ($page - 1) . ":$data:" . ($bot_id ?? '')
    //                 ];
    //             }

    //             if (($offset + $limit) < $totalCount) {
    //                 $paginationButtons[] = [
    //                     'text' => 'Next ➡️',
    //                     'callback_data' => "page:" . ($page + 1) . ":$data:" . ($bot_id ?? '')
    //                 ];
    //             }

    //             if (!empty($paginationButtons)) {
    //                 $inlineKeyboard['inline_keyboard'][] = $paginationButtons;
    //             }

    //             $this->sendMessageToTelegram($chatId, $message, $inlineKeyboard, $bot_id);
    //         } else {
    //             $this->sendMessageToTelegram($chatId, "No matching party found for name: " . $data, null, $bot_id);
    //         }
    //     } catch (\Exception $e) {
    //         \Log::error('Error fetching paginated results:', ['message' => $e->getMessage()]);
    //     }
    // }

    // public function getInfoByName($data, $chatId, $page = 3, $bot_id)
    // {
    //     // \Log::info("called getInfoByName");
    //     // \Log::info($data);
    //     // \Log::info("called getInfoByName");
    //     try {
    //         $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

    //         if (empty($data)) {
    //             $msg = "Invalid format. Use: find,123456 (comma required and party name must follow)";

    //             if ($communicationEnabled) {
    //                 return [
    //                     'message'  => $msg,
    //                     'keyboard' => null,
    //                 ];
    //             }

    //             $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
    //             return null;
    //         }

    //         $limit  = 10;
    //         $offset = ($page - 1) * $limit;

    //         $query = DB::table('party')
    //             ->where('party_name', 'LIKE', '%' . $data . '%');

    //         $parties    = $query->offset($offset)->limit($limit)->get();
    //         $totalCount = $query->count();

    //         if ($parties->isNotEmpty()) {
    //             $message = "Found Parties (Page $page):\n\n";

    //             foreach ($parties as $item) {
    //                 $message .= "*Party Name:* " . $this->escapeMarkdown($item->party_name) . "\n";
    //                 $message .= "*Account Number:* " . $this->escapeMarkdown($item->ac_number) . "\n\n";
    //             }

    //             $inlineKeyboard    = ['inline_keyboard' => []];
    //             $paginationButtons = [];

    //             if ($page > 1) {
    //                 $paginationButtons[] = [
    //                     'text'          => '⬅️ Previous',
    //                     'callback_data' => "page:" . ($page - 1) . ":$data:" . ($bot_id ?? '')
    //                 ];
    //             }

    //             if (($offset + $limit) < $totalCount) {
    //                 // if (($page + $limit) < $totalCount) {
    //                 $paginationButtons[] = [
    //                     'text'          => 'Next ➡️',
    //                     'callback_data' => "page:" . ($page + 1) . ":$data:" . ($bot_id ?? '')
    //                 ];
    //             }

    //             if (!empty($paginationButtons)) {
    //                 $inlineKeyboard['inline_keyboard'][] = $paginationButtons;
    //             } else {
    //                 $inlineKeyboard = null;
    //             }

    //             $totalPages = ceil($totalCount / $limit);
    //             // \Log::info($totalCount);
    //             // \Log::info("totalCount");
    //             // \Log::info("totallimitCount");
    //             // \Log::info($limit);
    //             if ($page < $totalPages) {
    //                 // If current page has more records, next page is page+1
    //                 $pagination = $page + 1;
    //             } elseif ($page == $totalPages && $page > 1) {
    //                 // Last page, go back to previous page if user clicks
    //                 $pagination = $page - 1;
    //             } else {
    //                 // Only one page
    //                 $pagination = null;
    //             }
    //             // \Log::info("pagination");
    //             // \Log::info($pagination);

    //             if ($communicationEnabled) {
    //                 $cleanMessage = stripslashes($message);
    //                 $cleanMessage = str_replace(['*', '`'], '', $cleanMessage);
    //                 // if ($inlineKeyboard) {
    //                 //     $data['reply_markup'] = json_encode($inlineKeyboard);
    //                 // }

    //                 // \Log::info($data);
    //                 return [
    //                     'message'  => $cleanMessage,
    //                     'keyboard' => $inlineKeyboard,
    //                     'pagination' => $pagination,
    //                 ];
    //             }
    //             // \Log::info("inlineKeyboard");
    //             // \Log::info($inlineKeyboard);

    //             $this->sendMessageToTelegram($chatId, $message, $inlineKeyboard, $bot_id);
    //             return null;
    //         } else {
    //             $msg = "No matching party found for name: " . $data;

    //             if ($communicationEnabled) {
    //                 return [
    //                     'message'  => $msg,
    //                     'keyboard' => null,
    //                 ];
    //             }

    //             $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
    //             return null;
    //         }
    //     } catch (\Exception $e) {
    //         \Log::error('Error fetching paginated results:', ['message' => $e->getMessage()]);
    //         return null;
    //     }
    // }

    public function getInfoByName($data, $chatId, $page = 1, $bot_id, $command = null)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            if (empty($data)) {
                $msg = "Invalid format. Use: find,123456 (comma required and party name must follow)";

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return null;
            }

            $limit  = 10;
            $offset = ($page - 1) * $limit;

            $baseQuery = DB::table('party')
                ->where('party_name', 'LIKE', '%' . $data . '%');

            $totalCount = (clone $baseQuery)->count();

            $parties = $baseQuery
                ->offset($offset)
                ->limit($limit)
                ->get();

            if ($parties->isNotEmpty()) {
                $message = "Found Parties (Page $page):\n\n";

                foreach ($parties as $item) {
                    $message .= "*Party Name:* " . $this->escapeMarkdown($item->party_name) . "\n";
                    $message .= "*Account Number:* " . $this->escapeMarkdown($item->ac_number) . "\n\n";
                }

                // Inline keyboard for pagination
                $inlineKeyboard    = ['inline_keyboard' => []];
                $paginationButtons = [];

                if ($page > 1) {
                    $paginationButtons[] = [
                        'text'          => '⬅️ Previous',
                        'callback_data' => "page:" . ($page - 1) . ":$data:" . ($bot_id ?? '')
                    ];
                }

                if (($offset + $limit) < $totalCount) {
                    $paginationButtons[] = [
                        'text'          => 'Next ➡️',
                        'callback_data' => "page:" . ($page + 1) . ":$data:" . ($bot_id ?? '')
                    ];
                }

                if (!empty($paginationButtons)) {
                    $inlineKeyboard['inline_keyboard'][] = $paginationButtons;
                } else {
                    $inlineKeyboard = null;
                }

                $totalPages = (int) ceil($totalCount / $limit);

                if ($page < $totalPages) {
                    $pagination = $page + 1;
                } elseif ($page == $totalPages && $page > 1) {
                    $pagination = $page - 1;
                } else {
                    $pagination = null;
                }

                $prevPage = $page > 1 ? $page - 1 : null;
                $nextPage = $page < $totalPages ? $page + 1 : null;

                if ($communicationEnabled) {
                    $cleanMessage = stripslashes($message);
                    $cleanMessage = str_replace(['*', '`'], '', $cleanMessage);

                    return [
                        'message'    => $cleanMessage,
                        'keyboard'   => $inlineKeyboard,
                        // 'pagination' => $pagination,
                        'pagination' => [
                            'term'   => $command,
                            'page'   => $page,
                            'prev'   => $prevPage,
                            'next'   => $nextPage,
                            'bot_id' => $bot_id,
                        ],
                    ];
                }

                $this->sendMessageToTelegram($chatId, $message, $inlineKeyboard, $bot_id);
                return null;
            } else {
                $msg = "No matching party found for name: " . $data;

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return null;
            }
        } catch (\Exception $e) {
            \Log::error('Error fetching paginated results:', ['message' => $e->getMessage()]);
            return null;
        }
    }


    // public function linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id)
    // {
    //     try {

    //         $party = DB::table('party')->where('ac_number', $accountNumber)->first();

    //         if (!$party) {
    //             $errorMsg = "Party account **{$accountNumber}** does not exist.";
    //             $this->sendMessageToTelegram(
    //                 $chatId,
    //                 $this->escapeMarkdown($errorMsg),
    //                 null,
    //                 $bot_id
    //             );
    //             return;
    //         }

    //         $exists = DB::table('party')
    //             ->where('chat_id', $partyChatId)
    //             ->where('ac_number', '!=', $accountNumber)
    //             ->exists();

    //         // if ($exists) {
    //         //     $errorMsg = "The chat ID **{$partyChatId}** is already linked with another account.";
    //         //     $this->sendMessageToTelegram(
    //         //         $chatId,
    //         //         $this->escapeMarkdown($errorMsg),
    //         //         null,
    //         //         $bot_id
    //         //     );
    //         //     return;
    //         // }

    //         DB::table('party')->updateOrInsert(
    //             ['ac_number' => $accountNumber],
    //             ['chat_id' => $partyChatId, 'updated_at' => now()]
    //         );

    //         $successMsg = "Party account **{$accountNumber}** successfully linked with chat ID **{$partyChatId}**";
    //         $this->sendMessageToTelegram(
    //             $chatId,
    //             $this->escapeMarkdown($successMsg),
    //             null,
    //             $bot_id
    //         );
    //     } catch (\Exception $e) {
    //         \Log::error("Error linking party chat: " . $e->getMessage());

    //         $errorMsg = "Failed to link party account. Please try again later.";
    //         $this->sendMessageToTelegram(
    //             $chatId,
    //             $this->escapeMarkdown($errorMsg),
    //             null,
    //             $bot_id
    //         );
    //     }
    // }

    public function linkPartyChatId($accountNumber, $partyChatId, $chatId, $bot_id)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            $party = DB::table('party')->where('ac_number', $accountNumber)->first();

            if (!$party) {
                $errorMsg = "Party account **{$accountNumber}** does not exist.";
                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            $exists = DB::table('party')
                ->where('chat_id', $partyChatId)
                ->where('ac_number', '!=', $accountNumber)
                ->exists();

            // if ($exists) {
            //     $errorMsg = "The chat ID **{$partyChatId}** is already linked with another account.";
            //     $this->sendMessageToTelegram(
            //         $chatId,
            //         $this->escapeMarkdown($errorMsg),
            //         null,
            //         $bot_id
            //     );
            //     return;
            // }

            DB::table('party')->updateOrInsert(
                ['ac_number' => $accountNumber],
                ['chat_id' => $partyChatId, 'updated_at' => now()]
            );

            $successMsg = "Party account **{$accountNumber}** successfully linked with chat ID **{$partyChatId}**";

            if ($communicationEnabled) {
                return [
                    'message'  => $successMsg,
                    'keyboard' => null,
                ];
            }

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($successMsg),
                null,
                $bot_id
            );
        } catch (\Exception $e) {
            \Log::error("Error linking party chat: " . $e->getMessage());

            $errorMsg = "Failed to link party account. Please try again later.";

            if ($communicationEnabled) {
                return [
                    'message'  => $errorMsg,
                    'keyboard' => null,
                ];
            }

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($errorMsg),
                null,
                $bot_id
            );
        }
    }

    public function linkPartyEmail($accountNumber, $partyEmail, $chatId, $bot_id)
    {
        try {
            \Log::info("called linkPartyEmail");
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            $party = DB::table('party')->where('ac_number', $accountNumber)->first();

            if (!$party) {
                $errorMsg = "Party account **{$accountNumber}** does not exist.";

                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }
                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            $exists = DB::table('party')
                ->where('email', $partyEmail)
                ->where('ac_number', '!=', $accountNumber)
                ->exists();

            if ($exists) {
                $errorMsg = "The email **{$partyEmail}** is already linked with another account.";
                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }
                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            DB::table('party')->updateOrInsert(
                ['ac_number' => $accountNumber],
                ['email' => $partyEmail, 'updated_at' => now()]
            );

            $token = Str::random(60);
            DB::table('portal_password_resets')->where('email', $partyEmail)->delete();

            DB::table('portal_password_resets')->insert([
                'email'      => $partyEmail,
                'token'      => $token,
                'created_at' => now(),
            ]);

            // Config::set('mail.mailers.smtp', [
            //     'transport'  => 'smtp',
            //     'host'       => env('SMTP_ACC_1_MAIL_HOST'),
            //     'port'       => env('SMTP_ACC_1_MAIL_PORT'),
            //     'encryption' => env('SMTP_ACC_1_MAIL_ENCRYPTION', 'tls'),
            //     'username'   => env('SMTP_ACC_1_MAIL_USERNAME'),
            //     'password'   => env('SMTP_ACC_1_MAIL_PASSWORD'),
            //     'timeout'    => null,
            //     'auth_mode'  => null,
            // ]);

            // Config::set('mail.from.address', env('SMTP_ACC_1_MAIL_FROM_ADDRESS'));
            // Config::set('mail.from.name', env('SMTP_ACC_1_MAIL_FROM_NAME', 'Your App'));
            // Config::set('mail.default', 'smtp');

            if ($communicationEnabled) {
                \Log::info("communicationEnabled enable");
                $template = DB::table('communication_templates')->where('name', 'send_email')->first();

                if (!$template) {
                    return response()->json([
                        'message' => 'Email template missing.'
                    ], 500);
                }

                $Url = config('services.general.client_url') . '/set-password?token=' . $token;
                $notificationId = DB::table('communication_notification_requests')->insertGetId([
                    'source_type' => 'book',
                    'party_unique_key' => null,
                    'to_id' => $partyEmail,
                    'channel' => 'email',
                    'template_id' => $template->id,
                    'msg_variable' => json_encode([
                        "url" => $Url,
                        "expire_time" => "60 minutes",
                        "company_name" => "book",
                    ]),
                    'priority' => 'noraml',
                    'request_timestamp' => now(),
                    'request_status' => "pending",
                ]);
            } else {
                \Log::info("communicationEnabled not");

                $smtp = config('services.book_mail');

                Config::set('mail.mailers.smtp', [
                    'transport'  => 'smtp',
                    'host'       => $smtp['host'],
                    'port'       => $smtp['port'],
                    'encryption' => $smtp['encryption'] ?? 'tls',
                    'username'   => $smtp['username'],
                    'password'   => $smtp['password'],
                    'timeout'    => null,
                    'auth_mode'  => null,
                ]);

                Config::set('mail.from.address', $smtp['from']['address']);
                Config::set('mail.from.name', $smtp['from']['name']);
                Config::set('mail.default', 'smtp');

                Mail::to($partyEmail)->send(new EmailAddedConfirmation($partyEmail, $token));
            }
            $successMsg = "Party account **{$accountNumber}** successfully linked with email **{$partyEmail}**\nA confirmation email has been sent.";

            if ($communicationEnabled) {
                return [
                    'message'  => $successMsg,
                    'keyboard' => null,
                ];
            }
            \Log::info("communicationEnabled 33");

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($successMsg),
                null,
                $bot_id
            );
        } catch (\Exception $e) {

            \Log::error("Error linking party email: " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $errorMsg = "Failed to link party account email. Please try again later.";

            if ($communicationEnabled) {
                return [
                    'message'  => $errorMsg,
                    'keyboard' => null,
                ];
            }

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($errorMsg),
                null,
                $bot_id
            );
        }
    }

    public function linkPartyWhatsapp($accountNumber, $partyWpNo, $chatId, $bot_id)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            if (!preg_match('/^\+[1-9][0-9]{7,14}$/', $partyWpNo)) {
                $errorMsg = "Invalid WhatsApp number format. Please include country code.\nExample: +91123456879";
                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }
                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            $party = DB::table('party')->where('ac_number', $accountNumber)->first();

            if (!$party) {
                $errorMsg = "Party account **{$accountNumber}** does not exist.";

                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            // $normalizedWpNo = $partyWpNo;
            $exists = DB::table('party')
                ->where('whatsapp_no', $partyWpNo)
                ->where('ac_number', '!=', $accountNumber)
                ->exists();

            if ($exists) {
                $errorMsg = "The WhatsApp number **{$partyWpNo}** is already linked with another account.";

                if ($communicationEnabled) {
                    return [
                        'message'  => $errorMsg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram(
                    $chatId,
                    $this->escapeMarkdown($errorMsg),
                    null,
                    $bot_id
                );
                return;
            }

            DB::table('party')->updateOrInsert(
                ['ac_number' => $accountNumber],
                ['whatsapp_no' => $partyWpNo, 'updated_at' => now()]
            );

            $successMsg = "Party account **{$accountNumber}** successfully linked with WhatsApp number **{$partyWpNo}**";

            if ($communicationEnabled) {
                return [
                    'message'  => $successMsg,
                    'keyboard' => null,
                ];
            }

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($successMsg),
                null,
                $bot_id
            );

            $normalizedWpNo = ltrim($partyWpNo, '+') . '@c.us';
            if (!empty($partyWpNo)) {
                // $instanceId = $this->getDynamicInstanceId($partyWpNo) ?: env('WHATSAPP_INSTANCE_ID');
                $instanceId = $this->getDynamicInstanceId($partyWpNo) ?: config("services.whatsapp.api_instance_1.instance_id_1");

                $wpMessage = "Your WhatsApp number {$partyWpNo} has been successfully linked with our system";
                $this->whatsappService->sendMessage(
                    $normalizedWpNo,
                    $wpMessage,
                    false,
                    $normalizedWpNo,
                    null,
                    $instanceId
                );
            }
        } catch (\Exception $e) {
            \Log::error("Error linking party WhatsApp: " . $e->getMessage());
            $errorMsg = "Failed to link party WhatsApp number. Please try again later.";
            if ($communicationEnabled) {
                return [
                    'message'  => $errorMsg,
                    'keyboard' => null,
                ];
            }

            $this->sendMessageToTelegram(
                $chatId,
                $this->escapeMarkdown($errorMsg),
                null,
                $bot_id
            );
        }
    }

    public function escapeMarkdown($text)
    {
        return str_replace(
            ['\\', '*', '_', '`', '[', ']', '(', ')', '~', '>', '#', '-', '=', '|', '{', '}', '!'],
            ['\\\\', '\*', '\_', '\`', '\[', '\]', '\(', '\)', '\~', '\>', '\#', '\-', '\=', '\|', '\{', '\}', '\!'],
            $text
        );
    }

    public function storeWebhookData($data, $sourceType = 'default', $bot_id = null)
    {
        try {
            static $seenMessages = [];
            \Log::info('sourceType');
            \Log::info($sourceType);
            if (is_string($data)) {
                $data = json_decode($data, true);
            }

            //\Log::info(print_r($data, true));

            if (!is_array($data)) {
                \Log::error('Webhook data is not in a valid JSON format');
                return;
            }

            $instanceId = null;
            $sourceAccount = null;
            $uniqueMessageId = null;

            if ($sourceType === 'whatsapp') {
                if (!isset($data['data']) || !isset($data['data']['message'])) {
                    \Log::error('Message data is missing in the webhook payload');
                    return;
                }

                $messageData = $data['data']['message'];
                //\Log::info("Extracted messageData: " . json_encode($messageData, JSON_PRETTY_PRINT));

                // Extract necessary fields
                $chatId = $messageData['_data']['from'] ?? $messageData['from'] ?? null;
                $message = $messageData['_data']['body'] ?? $messageData['body'] ?? null;
                $fullName = $messageData['_data']['notifyName'] ?? null;
                $to = $messageData['_data']['to'] ?? null;
                $from = $messageData['_data']['from'] ?? null;

                $uniqueMessageId = $messageData['_data']['id']['id'] ?? null;
                // $instanceId = $data['instanceId'] ?? env('WHATSAPP_INSTANCE_ID', '52043');
                $instanceId = $data['instanceId'] ?? config("services.whatsapp.api_instance_1.instance_id_1");

                $apiToken = $this->resolveApiToken($instanceId);
                $sourceAccount = $this->resolveAccountLabel($instanceId);

                $compositeKey = $instanceId . '::' . $uniqueMessageId;
                // if (isset($seenMessages[$compositeKey])) {
                //     \Log::info("Skipped via memory: {$compositeKey}");
                //     return response()->json(['status' => 'duplicate_skipped_static'], 200);
                // }
                if (isset($seenMessages[$uniqueMessageId])) {
                    \Log::info("Skipped via memory: {$uniqueMessageId}");
                    return response()->json(['status' => 'duplicate_skipped_static'], 200);
                }

                if (
                    $uniqueMessageId && DB::table('webhook_data')
                    ->where('unique_message_id', $uniqueMessageId)
                    // ->where('instance_id', $instanceId)
                    ->exists()
                ) {
                    \Log::info("Duplicate skipped via DB: {$uniqueMessageId} for instance {$instanceId}");
                    return response()->json(['status' => 'duplicate_skipped_db'], 200);
                }

                // $seenMessages[$compositeKey] = true;
                $seenMessages[$uniqueMessageId] = true;

                $groupId = null;

                if ($to && str_ends_with($to, '@g.us')) {
                    $groupId = $to;
                } elseif ($from && str_ends_with($from, '@g.us')) {
                    $groupId = $from;
                } elseif ($to && str_ends_with($to, '@c.us')) {
                    $groupId = $to;
                }

                $groupName = null;

                if ($groupId) {
                    $groupApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/get-group-info";
                    $response = Http::withHeaders([
                        'Authorization' => "Bearer {$apiToken}",
                        'Content-Type' => 'application/json',
                    ])->post($groupApiUrl, [
                        'chatId' => $groupId,
                    ]);

                    $json = $response->json();
                    if (isset($json['status']) && $json['status'] === 'success') {
                        $groupName = $json['data']['data']['subject'] ?? null;
                    }

                    if (!$groupName && isset($messageData['_data']['notifyName'])) {
                        $groupName = $messageData['_data']['notifyName'];
                    }
                }
                if (strpos($chatId, '@g.us') !== false) {
                    $chatId = $messageData['_data']['author'] ?? $chatId;
                }

                //$type = ($groupId || (strpos($chatId, '@g.us') !== false)) ? 'group' : 'personal';
                $type = ((str_ends_with($groupId, '@g.us')) || (strpos($chatId, '@g.us') !== false)) ? 'group' : 'personal';
                $data['type'] = $type;
                $rawData = json_encode($data, JSON_PRETTY_PRINT);
                //\Log::info($rawData);
                $imagePath = null;
                $filePath = null;
                $fileData = $data['data']['media']['data'] ?? null;

                if ($fileData) {
                    try {
                        $decodedFile = base64_decode($fileData);
                        // $mimeType = $data['data']['media']['mimetype'] ?? 'application/octet-stream';
                        $rawMimeType = $data['data']['media']['mimetype'] ?? 'application/octet-stream';
                        $mimeType = strtolower(trim(explode(';', $rawMimeType)[0]));
                        $extension = $this->getFileExtensionFromMimeType($mimeType);
                        $originalFilename = $data['data']['media']['filename'] ?? '_';
                        $sanitizedFilename = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $originalFilename);
                        $filenameWithoutExtension = pathinfo($sanitizedFilename, PATHINFO_FILENAME);
                        $filename = 'wp_' . $filenameWithoutExtension . '_' . time() . '.' . $extension;

                        if (str_starts_with($mimeType, 'image/')) {
                            $folder = public_path('assets/upload/webhook/images');
                            $message = 'Image uploaded';
                            $imagePath = $filename;
                            $filePath = null;
                        } elseif (str_starts_with($mimeType, 'video/')) {
                            $folder = public_path('assets/upload/webhook/files');
                            $message = 'Video uploaded';
                            $filePath = $filename;
                        } elseif ($mimeType === 'audio/ogg') {
                            $folder = public_path('assets/upload/webhook/files');
                            $message = 'Voice note uploaded';
                            $filePath = $filename;
                        } elseif (str_starts_with($mimeType, 'audio/')) {
                            $folder = public_path('assets/upload/webhook/files');
                            $message = 'Audio uploaded';
                            $filePath = $filename;
                        } else {
                            $folder = public_path('assets/upload/webhook/files');
                            $message = 'File uploaded';
                            $filePath = $filename;
                        }

                        if (!file_exists($folder)) {
                            mkdir($folder, 0777, true);
                        }

                        file_put_contents("$folder/$filename", $decodedFile);
                    } catch (\Exception $e) {
                        \Log::error("Error processing file data: " . $e->getMessage());
                    }
                }
                $isDuplicate = DB::table('webhook_data')
                    ->where('unique_message_id', $uniqueMessageId)
                    ->where('source_type', 1)
                    ->where('created_at', '>=', now()->subSeconds(5))
                    ->exists();

                if ($isDuplicate) {
                    \Log::info("Duplicate WhatsApp message within 1 seconds. Skipping save");
                    return response()->json(['status' => 'duplicate_skipped'], 200);
                }
            } else {
                $messageData = $data['message'] ?? $data['business_message'] ?? $data['callback_query'] ?? null;
                $chatId = $messageData['chat']['id'] ?? null;
                $message = $messageData['text'] ?? null;
                $chatType = $messageData['chat']['type'] ?? 'private';
                $type = in_array($chatType, ['group', 'supergroup', 'channel']) ? 'group' : 'personal';
                $data['type'] = $type;
                $rawData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                \Log::info($bot_id);
                \Log::info('bot_id');
                // if ($bot_id === 'bot_1') {
                //     $botToken = env('TELEGRAM_BOT_TOKEN');
                //     $botIdSuffix = '1';
                // } elseif (preg_match('/^bot_(\d+)$/', $bot_id, $matches)) {
                //     $botIdSuffix = $matches[1];
                //     $botToken = env('TELEGRAM_BOT_TOKEN_' . $botIdSuffix);
                // } else {
                //     $botToken = null;
                //     $botIdSuffix = null;
                // }

                if ($bot_id === 'bot_1') {
                    $botToken = config('services.telegram.bots.bot_1.token');
                    $botIdSuffix = '1';
                } elseif (preg_match('/^bot_(\d+)$/', $bot_id, $matches)) {
                    $botIdSuffix = $matches[1];
                    $botToken = config("services.telegram.bots.bot_{$botIdSuffix}.token");
                } else {
                    $botToken = null;
                    $botIdSuffix = null;
                }

                $instanceId = $bot_id ?? null;
                $sourceAccount = $botIdSuffix ? "telegram_bot_{$botIdSuffix}" : "telegram_bot";

                $groupName = $messageData['chat']['title'] ?? null;
                $firstName = $messageData['from']['first_name'] ?? '';
                $lastName = $messageData['from']['last_name'] ?? '';
                $username  = $messageData['from']['username'] ?? '';
                $fullName = trim($firstName . ' ' . $lastName);
                $uniqueMessageId = $messageData['message_id'] ?? uniqid('tg_', true);

                if (empty($groupName)) {
                    if ($fullName && $username) {
                        $groupName = "{$fullName}, @{$username}";
                    } elseif ($fullName) {
                        $groupName = $fullName;
                    } elseif ($username) {
                        $groupName = "@{$username}";
                    } else {
                        $groupName = "Private";
                    }
                }

                $imagePath = null;
                $filePath  = null;
                $groupId = null;

                if (isset($messageData['photo'])) {
                    $photoData = end($messageData['photo']);
                    $fileId = $photoData['file_id'];
                    $imageFilePath = $this->getTelegramFilePath($fileId);
                    $message = "Image uploaded";

                    if ($imageFilePath) {
                        $imagePath = $this->downloadAndStoreTelegramFile($imageFilePath, 'images');
                    }
                }

                if (isset($messageData['document'])) {
                    $fileId = $messageData['document']['file_id'];
                    $fileName = $messageData['document']['file_name'];
                    $documentFilePath = $this->getTelegramFilePath($fileId);
                    $message = "File uploaded";

                    if ($documentFilePath) {
                        $filePath = $this->downloadAndStoreTelegramFile($documentFilePath, 'files', $fileName);
                    }
                }

                if (isset($messageData['video'])) {
                    $videoData = $messageData['video'];
                    $fileId = $videoData['file_id'] ?? null;
                    $fileName = $videoData['file_name'] ?? ('video_' . time() . '.mp4');
                    $videoFilePath = $fileId ? $this->getTelegramFilePath($fileId) : null;
                    $message = "Video uploaded";

                    if ($videoFilePath) {
                        $filePath = $this->downloadAndStoreTelegramFile($videoFilePath, 'files', $fileName);
                    }
                }

                if (isset($messageData['voice'])) {
                    $voiceData = $messageData['voice'];
                    $fileId = $voiceData['file_id'] ?? null;
                    $fileName = 'voice_note_' . time() . '.ogg';
                    $voiceFilePath = $fileId ? $this->getTelegramFilePath($fileId) : null;
                    $message = "Voice note uploaded";

                    if ($voiceFilePath) {
                        $filePath = $this->downloadAndStoreTelegramFile($voiceFilePath, 'files', $fileName);
                    }
                }
            }

            if (
                $uniqueMessageId && DB::table('webhook_data')
                ->where('unique_message_id', $uniqueMessageId)
                ->exists()
            ) {
                \Log::info("Late duplicate detection - ID: {$uniqueMessageId}");
                return response()->json(['status' => 'duplicate_skipped'], 200);
            }

            if (!empty($chatId) && !empty($rawData) && !empty($fullName) && !empty($uniqueMessageId)) {
                $isInserted = false;

                DB::transaction(function () use (
                    &$isInserted,
                    $chatId,
                    $groupId,
                    $message,
                    $fullName,
                    $groupName,
                    $imagePath,
                    $filePath,
                    $sourceType,
                    $instanceId,
                    $sourceAccount,
                    $uniqueMessageId,
                    $rawData
                ) {
                    $recent = DB::table('webhook_data')
                        //->where('chat_id', $chatId)
                        ->where('message', $message)
                        ->where('created_at', '>=', now()->subSeconds(5))
                        ->lockForUpdate()
                        ->exists();

                    if ($recent) {
                        \Log::info("Skipped inside transaction: same message exists in last 5 seconds.");
                        return;
                    }
                    $rawDataArray = is_string($rawData) ? json_decode($rawData, true) : $rawData;
                    if (isset($rawDataArray['data']['message']['_data']['body'])) {
                        unset($rawDataArray['data']['message']['_data']['body']);
                    }

                    if (isset($rawDataArray['data']['media'])) {
                        unset($rawDataArray['data']['media']);
                    }
                    $cleanRawData = json_encode($rawDataArray);

                    DB::table('webhook_data')->insert([
                        'chat_id' => $chatId,
                        'group_id' => $groupId,
                        'message' => $message,
                        'full_name' => $fullName,
                        'group_name' => $groupName ?? 'private',
                        'image' => $imagePath,
                        'file' => $filePath,
                        'source_type' => $sourceType === 'telegram' ? 0 : ($sourceType === 'whatsapp' ? 1 : 2),
                        'instance_id' => $instanceId ?? null,
                        'source_account' => $sourceAccount ?? null,
                        'unique_message_id' => $uniqueMessageId ?? null,
                        'data' => $cleanRawData,
                        'created_at' => now(),
                    ]);

                    $isInserted = true;
                });

                if (!$isInserted) {
                    return response()->json(['status' => 'skipped_duplicate_within_transaction'], 200);
                }

                return true;
            }
        } catch (\Exception $e) {
            \Log::error('Error storing webhook data', ['error' => $e->getMessage()]);
        }
    }

    // private function resolveAccountLabel(string $instanceId): string
    // {
    //     $envKeys = array_keys($_ENV + $_SERVER);

    //     foreach ($envKeys as $key) {
    //         if (Str::startsWith($key, 'WHATSAPP_INSTANCE_ID')) {
    //             $configuredInstanceId = env($key);

    //             if ($configuredInstanceId === $instanceId) {
    //                 $suffix = Str::after($key, 'WHATSAPP_INSTANCE_ID');
    //                 $labelKey = 'WHATSAPP_ACCOUNT_LABEL' . $suffix;
    //                 return env($labelKey, 'unknown_account');
    //             }
    //         }
    //     }

    //     return 'unknown_account';
    // }



    private function resolveAccountLabel(string $instanceId): string
    {
        $whatsappConfigs = config('services.whatsapp');

        foreach ($whatsappConfigs as $configSet) {
            foreach ($configSet as $key => $value) {
                if (Str::startsWith($key, 'instance_id_') && $value === $instanceId) {
                    $suffix = Str::after($key, 'instance_id_');
                    $labelKey = 'label_' . $suffix;
                    return $configSet[$labelKey] ?? 'unknown_account';
                }
            }
        }

        return 'unknown_account';
    }

    // public function resolveApiToken(string $instanceId): string
    // {
    //     $envKeys = array_keys($_ENV + $_SERVER);

    //     foreach ($envKeys as $key) {
    //         if (Str::startsWith($key, 'WHATSAPP_INSTANCE_ID')) {
    //             $configuredInstanceId = env($key);
    //             if ($configuredInstanceId === $instanceId) {
    //                 $suffix = Str::after($key, 'WHATSAPP_INSTANCE_ID');
    //                 $tokenKey = 'WHATSAPP_API_KEY' . $suffix;
    //                 return env($tokenKey, env('WHATSAPP_API_KEY'));
    //             }
    //         }
    //     }

    //     return env('WHATSAPP_API_KEY');
    // }

    public function resolveApiToken(string $instanceId): string
    {
        $whatsappConfigs = config('services.whatsapp');

        foreach ($whatsappConfigs as $configSet) {

            foreach ($configSet as $key => $value) {
                if (Str::startsWith($key, 'instance_id_') && $value === $instanceId) {
                    $suffix = Str::after($key, 'instance_id_');
                    $apiKeyKey = 'api_key_' . $suffix;

                    return $configSet[$apiKeyKey]
                        ?? config('services.whatsapp.api_instance_1.api_key_1');
                }
            }
        }

        return config('services.whatsapp.api_instance_1.api_key_1');
    }


    private function getFileExtensionFromMimeType($mimeType)
    {
        $mimeToExtension = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/csv' => 'csv',
            'application/csv' => 'csv',
            'text/plain' => 'csv',
            'video/mp4' => 'mp4',
            'audio/mpeg' => 'mp3',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'audio/wav' => 'wav',
            'video/mp4' => 'mp4',
            'video/x-msvideo' => 'avi',
            'video/quicktime' => 'mov',
            'video/x-matroska' => 'mkv',
            'video/webm' => 'webm',
            'audio/opus' => 'ogg',
        ];

        return $mimeToExtension[$mimeType] ?? 'bin';
    }


    private function getTelegramFilePath($fileId)
    {
        // $botToken = env('TELEGRAM_BOT_TOKEN');
        $botToken = config('services.telegram.bots.bot_1.token');

        $url = "https://api.telegram.org/bot$botToken/getFile?file_id=$fileId";

        $response = Http::get($url)->json();
        //\Log::info("response");
        //\Log::info($response);

        return $response['ok'] ? $response['result']['file_path'] : null;
    }

    private function downloadAndStoreTelegramFile($filePath, $type = 'images', $originalFileName = null)
    {
        // $botToken = env('TELEGRAM_BOT_TOKEN');
        $botToken = config('services.telegram.bots.bot_1.token');

        $fileUrl = "https://api.telegram.org/file/bot$botToken/$filePath";

        $fileContents = file_get_contents($fileUrl);
        //\Log::info('fileContents');
        //\Log::info($fileContents);

        $fileName = (uniqid() . '_' . ($originalFileName ?? basename($filePath)));
        $storagePath = public_path("assets/upload/webhook/$type/$fileName");

        if (!file_exists(public_path("assets/upload/webhook/$type"))) {
            mkdir(public_path("assets/upload/webhook/$type"), 0777, true);
        }

        file_put_contents($storagePath, $fileContents);

        return $fileName;
    }

    public function getBalanceByChatId($chatId, $accNo = null, $bot_id = null)
    {
        try {
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            if (!$accNo) {
                $msg = "Please include an account number after 'balance or bal' or add coma(,). For example: balance,000";

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }
            if ($accNo) {
                $party = DB::table('party')
                    ->where('ac_number', $accNo)
                    ->select('srn', 'ac_number', 'chat_id')
                    ->first();
            } else {
                $party = DB::table('party')
                    ->where('chat_id', $chatId)
                    ->select('srn', 'ac_number')
                    ->first();
            }

            if (!$party) {
                $msg = "No balance found for this account.";
                if ($communicationEnabled) {

                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }
                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }

            $stringtable = config('global.transction_type_list');
            $balanceMessage = "*Account $party->ac_number All Currency Balance:*\n";
            $hasBalance = false;

            foreach ($stringtable as $table_type) {
                $transaction = DB::table("transaction_$table_type")
                    ->where(function ($query) use ($party) {
                        $query->where('dr_party', $party->srn)
                            ->orWhere('cr_party', $party->srn);
                    })
                    ->orderBy('srn', 'DESC')
                    ->first();

                if ($transaction) {
                    if ($transaction->dr_party == $party->srn) {
                        $balance = $transaction->dr_party_balance;
                    } elseif ($transaction->cr_party == $party->srn) {
                        $balance = $transaction->cr_party_balance;
                    } else {
                        $balance = 0;
                    }

                    if ($balance !== 0) {
                        $balanceMessage .= "*{$table_type}:*   {$balance}\n";
                        $hasBalance = true;
                    }
                }
            }
            if ($hasBalance) {

                // if ($communicationEnabled) {
                //     return [
                //         'message'  => $balanceMessage,
                //         'keyboard' => null,
                //     ];
                // }
                if ($communicationEnabled) {
                    $cleanMessage = str_replace(['*', '`'], '', $balanceMessage);

                    return [
                        'message'  => $cleanMessage,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $balanceMessage, null, $bot_id);
            } else {
                $balanceMessage = "*Account $party->ac_number All Currency Balance 0*\n";

                if ($communicationEnabled) {
                    $cleanMessage = str_replace(['*', '_', '`'], '', $balanceMessage);

                    return [
                        'message'  => $cleanMessage,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $balanceMessage, null, $bot_id);
            }
        } catch (\Exception $e) {
            \Log::error('Error fetching balance:', ['message' => $e->getMessage()]);
            //$this->sendMessageToTelegram($chatId, "Error fetching balance. Please try again.");
        }
    }
    // public function getBalanceByChatId($chatId, $accNo = null, $bot_id = null)
    // {
    //     try {
    //         if (!$accNo) {
    //             $this->sendMessageToTelegram($chatId, "Please include an account number after 'balance or bal' or add coma(,). For example: balance,000", null, $bot_id);
    //             return;
    //         }
    //         if ($accNo) {
    //             $party = DB::table('party')
    //                 ->where('ac_number', $accNo)
    //                 ->select('srn', 'ac_number', 'chat_id')
    //                 ->first();
    //         } else {
    //             $party = DB::table('party')
    //                 ->where('chat_id', $chatId)
    //                 ->select('srn', 'ac_number')
    //                 ->first();
    //         }

    //         if (!$party) {
    //             $this->sendMessageToTelegram($chatId, "No balance found for this account.", null, $bot_id);
    //             return;
    //         }

    //         $stringtable = config('global.transction_type_list');
    //         $balanceMessage = "*Account $party->ac_number All Currency Balance:*\n";
    //         $hasBalance = false;

    //         foreach ($stringtable as $table_type) {
    //             $transaction = DB::table("transaction_$table_type")
    //                 ->where(function ($query) use ($party) {
    //                     $query->where('dr_party', $party->srn)
    //                         ->orWhere('cr_party', $party->srn);
    //                 })
    //                 ->orderBy('srn', 'DESC')
    //                 ->first();

    //             if ($transaction) {
    //                 if ($transaction->dr_party == $party->srn) {
    //                     $balance = $transaction->dr_party_balance;
    //                 } elseif ($transaction->cr_party == $party->srn) {
    //                     $balance = $transaction->cr_party_balance;
    //                 } else {
    //                     $balance = 0;
    //                 }

    //                 if ($balance !== 0) {
    //                     $balanceMessage .= "*{$table_type}:*   {$balance}\n";
    //                     $hasBalance = true;
    //                 }
    //             }
    //         }
    //         if ($hasBalance) {
    //             $this->sendMessageToTelegram($chatId, $balanceMessage, null, $bot_id);
    //         } else {
    //             $balanceMessage = "*Account $party->ac_number All Currency Balance 0*\n";
    //             $this->sendMessageToTelegram($chatId, $balanceMessage, null, $bot_id);
    //         }
    //     } catch (\Exception $e) {
    //         \Log::error('Error fetching balance:', ['message' => $e->getMessage()]);
    //         //$this->sendMessageToTelegram($chatId, "Error fetching balance. Please try again.");
    //     }
    // }

    public function getWebhookData()
    {
        $webhookData = DB::table('webhook_data')
            ->select('id', 'chat_id', 'message', 'data', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => Carbon::parse($item->created_at)->format('Y-m-d'),
                    'chat_id' => $item->chat_id,
                    'message' => $item->message,
                    'data' => json_decode($item->data, true),
                ];
            });

        return view('webhook.webhook_data', compact('webhookData'));
    }


    public function sendMessageToTelegram($chatId, $message, $inlineKeyboard = null, $bot_id = 'bot_1', $fileUrl = null)
    {
        $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
        \Log::info("Sending message to Telegram", [
            'chatId' => $chatId,
            'bot_id' => $bot_id,
            'message' => $message,
            'inlineKeyboard' => $inlineKeyboard,
            'fileUrl' => $fileUrl,
        ]);


        // \Log::info("sendMessageToTelegram called");
        if (empty($chatId)) {
            \Log::info("Skipping Telegram message: Empty chat ID.");
            return;
        }

        // Fetch token from config instead of env
        $botToken = null;
        $botToken = config("services.telegram.bots.$bot_id.token");
        if (empty($botToken)) {
            \Log::error("Telegram bot token missing for {$bot_id}");
            return;
        }

        \Log::info('Sending Telegram message', [
            'chat_id' => $chatId,
            'botToken' => substr($botToken, 0, 10) . '...', // hide full token
            'fileUrl' => $fileUrl,
            'message' => $message,
        ]);

        DB::transaction(function () use ($chatId, $message, $inlineKeyboard, $botToken, $bot_id, $fileUrl) {
            $alreadySent = DB::table('webhook_data')
                ->where('chat_id', $chatId)
                ->where('receiver_message', $message)
                ->where('source_type', 0)
                ->where('created_at', '>=', now()->subSeconds(5))
                ->lockForUpdate()
                ->exists();

            if ($alreadySent) {
                \Log::info("Duplicate Telegram message skipped within 5 seconds", [
                    'chat_id' => $chatId,
                    'bot_id' => $bot_id,
                    'message' => $message,
                ]);
                return;
            }

            $response = null;

            try {
                $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
                if (!empty($fileUrl)) {
                    $fileContent = null;
                    $fileName = null;

                    if (filter_var($fileUrl, FILTER_VALIDATE_URL)) {
                        $parsed = parse_url($fileUrl);

                        if (!empty($parsed['host']) && str_contains($parsed['host'], 'amazonaws.com')) {
                            $s3Path = ltrim($parsed['path'], '/');
                            $fileContent = Storage::disk('s3')->get($s3Path);
                            $fileName = basename($s3Path);
                        } else {
                            $fileContent = file_get_contents($fileUrl);
                            $fileName = basename($parsed['path']);
                        }
                    } else {
                        $fileContent = Storage::disk('s3')->get($fileUrl);
                        $fileName = basename($fileUrl);
                    }

                    $data = [
                        'chat_id' => $chatId,
                        'caption' => $message,
                        'parse_mode' => 'Markdown',
                    ];
                    if ($inlineKeyboard) {
                        $data['reply_markup'] = json_encode($inlineKeyboard);
                    }
                    \Log::info("------==========");
                    \Log::info($fileContent);
                    $response = Http::attach('document', $fileContent, $fileName)
                        ->post("https://api.telegram.org/bot{$botToken}/sendDocument", $data);
                } else {
                    $data = [
                        'chat_id' => $chatId,
                        'text' => $message,
                        'parse_mode' => 'Markdown',
                    ];
                    if ($inlineKeyboard) {
                        $data['reply_markup'] = json_encode($inlineKeyboard);
                    }
                    // \Log::info($data);
                    // \Log::info("----data-----");
                    // if ($communicationEnabled) {
                    //     \Log::info("called here when call");
                    //     $responseData = [
                    //         'message'  => $data['text'],
                    //         'keyboard' => $data['parse_mode'],
                    //     ];
                    //     return; // end callback
                    //     \Log::info("called7");
                    // }
                    $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", $data);
                }
            } catch (\Exception $e) {
                \Log::error("Telegram send error: " . $e->getMessage());
                return;
            }

            if (!$response || !$response->successful()) {
                \Log::error('Failed to send Telegram message', [
                    'response' => $response ? $response->body() : 'No response',
                ]);
                return;
            }
            \Log::info("----data-22----");

            $responseData = $response->json();
            $responseMessage = stripslashes($responseData['result']['text'] ?? $responseData['result']['caption'] ?? '');

            unset($responseData['result']['entities']);

            $from = $responseData['result']['from'] ?? [];
            $chat = $responseData['result']['chat'] ?? [];

            $fullName = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
            $username = $from['username'] ?? '';
            $chatType = $chat['type'] ?? 'private';
            $type = in_array($chatType, ['group', 'supergroup', 'channel']) ? 'group' : 'personal';

            $groupName = $chat['title']
                ?? ($fullName && $username ? "{$fullName}, @{$username}"
                    : ($fullName ?: ($username ? "@{$username}" : "Private")));

            \Log::info(" Preparing to insert webhook data", [
                'chat_id' => $chatId,
                'full_name' => $fullName,
                'group_name' => $groupName,
                'receiver_message' => $responseMessage,
                'bot_id' => $bot_id,
                'raw_response' => $responseData,
                // 'data' => json_encode($qwa),
            ]);

            if ($message !== 'New Attachment') {
                DB::table('webhook_data')->insert([
                    'chat_id' => $chatId,
                    'full_name' => $fullName,
                    'group_name' => $groupName,
                    'receiver_message' => $responseMessage,
                    'source_type' => 0,
                    'data' => json_encode($responseData),
                    'instance_id' => $bot_id,
                    'source_account' => $bot_id,
                    'unique_message_id' => null,
                    'created_at' => now(),
                ]);
            }
        });
    }

    //in future if need 2nd function for send msgs with diff params
    public function sendMessageToParty($ac_number, $message)
    {
        $botToken = $_ENV['TELEGRAM_BOT_TOKEN'];
        $chatId = DB::table('party')->where('ac_number', $ac_number)->value('chat_id');
        //\Log::info("chat id sent to party:  $chatId");

        if (!$chatId) {
            \Log::error("No chat_id found for party with ac_number: $ac_number");
        }

        $response = Http::post("https://api.telegram.org/bot$botToken/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown',
        ]);

        if ($response->successful()) {
            \Log::info('Telegram personal message sent', ['response' => $response->json()]);
        } else {
            \Log::error('Failed to send persoanl Telegram message', ['response' => $response->body()]);
            return false;
        }
    }

    public function webhookData(Request $request)
    {
        if ($request->ajax()) {
            $query = DB::table('webhook_data')
                ->select([
                    'id',
                    'chat_id',
                    'message',
                    'group_id',
                    'group_name',
                    'receiver_message',
                    'source_type',
                    'source_account',
                    'data',
                    'created_at',
                    DB::raw('CASE WHEN source_type = 1 AND group_id IS NOT NULL THEN group_id ELSE chat_id END as display_id')
                ]);

            if ($request->filled('source_type')) {
                $query->where('source_type', $request->source_type);
            }

            if ($request->filled('group_name')) {
                $query->where('group_name', $request->group_name);
            }

            return DataTables::of($query)
                ->orderColumn('created_at', 'created_at DESC')
                ->filterColumn('display_id', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereRaw("LOWER(chat_id) LIKE ?", ["%" . strtolower($keyword) . "%"])
                            ->orWhereRaw("LOWER(group_id) LIKE ?", ["%" . strtolower($keyword) . "%"]);
                    });
                })
                ->editColumn('created_at', function ($row) {
                    return Carbon::parse($row->created_at)->format('Y-m-d');
                })
                ->addColumn('view', function ($row) {
                    return '<button class="btn btn-info btn-sm" onclick="viewData(' . $row->id . ')">
                          <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>';
                })
                ->editColumn('message', function ($row) {
                    return $row->receiver_message ?: $row->message;
                })
                ->editColumn('group_name', function ($row) {
                    if (!$row->group_name) return '-';

                    $typePrefix = '';
                    $type = null;

                    if (!empty($row->data)) {
                        $decoded = json_decode($row->data, true);
                        $type = $decoded['type'] ?? null;
                    }

                    if ($type === 'group') {
                        $typePrefix = '<strong>G:</strong> ';
                    } elseif ($type === 'personal') {
                        $typePrefix = '<strong>P:</strong> ';
                    }

                    return $typePrefix . e($row->group_name);
                })
                ->editColumn('source_type', function ($row) {
                    return $row->source_type == 1 ? 'WhatsApp' : 'Telegram';
                })
                ->rawColumns(['view', 'chat_id', 'group_name'])
                ->make(true);
        }

        $groupNames = DB::table('webhook_data')
            ->select('group_name', 'source_type')
            ->whereNotNull('group_name')
            ->where('group_name', '!=', 'Whatsapp bot response')
            ->whereColumn('full_name', '!=', 'group_name')
            ->where(function ($q) {
                $q->where('group_name', 'not like', 'Merchant info bot, @%')
                    ->where('group_name', 'not like', '%@%_bot%');
            })
            ->distinct()
            ->get();

        $data['title'] = "webhook";
        return view('Admin.Master.webhook_data_admin', compact('data'))->with('groupNames', $groupNames);
    }

    public function viewWebhookData(Request $request)
    {
        $id = $request->id;
        $data = DB::table('webhook_data')
            ->select('id', 'chat_id', 'message', 'receiver_message', 'data', 'created_at')
            ->where('id', $id)
            ->first();
        //\Log::info((array) $data);
        //\Log::info('data');
        if (!$data) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        $data->created_at = $data->created_at ? Carbon::parse($data->created_at)->format('Y-m-d') : null;

        $data->data = !empty($data->data) ? json_decode($data->data, true) : [];

        $data->receiver_message = !empty($data->receiver_message) ? json_decode($data->receiver_message, true) : [];
        return response()->json($data);
    }

    public function getChatMessages(Request $request)
    {
        $chatId = $request->input('chat_id');
        $groupId = $request->input('group_id');
        $sourceType = $request->input('sourceType');
        $bothEndWithCUs = false;

        if ($chatId && $groupId) {
            $bothEndWithCUs = (str_ends_with($chatId, '@c.us') && str_ends_with($groupId, '@c.us'));
        }
        $messages = DB::table('webhook_data')
            ->when($sourceType === 'Telegram' && $chatId, function ($query) use ($chatId) {
                return $query->where('chat_id', $chatId);
            })
            ->where(function ($q) use ($chatId, $groupId, $bothEndWithCUs) {
                if ($bothEndWithCUs) {
                    $q->where(function ($q2) use ($chatId, $groupId) {
                        $q2->where('chat_id', '=', $chatId)
                            ->where('group_id', '=', $groupId);
                    })
                        ->orWhere(function ($q2) use ($chatId, $groupId) {
                            $q2->where('chat_id', '=', $groupId)
                                ->where('group_id', '=', $chatId);
                        });
                } elseif ($groupId) {
                    $q->where('group_id', '=', $groupId);
                } else {
                    $q->where('chat_id', '=', $chatId)
                        ->whereNull('group_id');
                }
            })

            ->orderBy('created_at', 'asc')
            ->get(['id', 'full_name', 'message', 'group_name', 'image', 'file', 'receiver_message', 'created_at']);


        if ($messages->isEmpty()) {
            return response()->json(['success' => false, 'html' => '<p>No messages found.</p>']);
        }

        $html = view('Admin.Master.chat-messages', compact('messages'))->render();
        $group_name = 'Chat';
        foreach ($messages as $msg) {
            if (!empty($msg->group_name) && strtolower($msg->group_name) !== 'private') {
                $group_name = 'Chat of Group ' . $msg->group_name;
                break;
            } elseif (!empty($msg->full_name)) {
                $group_name = 'Chat with ' . $msg->full_name;
                break;
            }
        }


        return response()->json(['success' => true, 'html' => $html, 'group_name' => $group_name]);
    }

    // public function getExchangeReport(Request $request)
    // {
    //     $types = config('global.transction_type_list');
    //     $dropdownOptions = $this->generateDropdownOptions($types);
    //     $users = $this->utils->getUsers();

    //     $data = [
    //         'title' => 'Exchange Report',
    //         'dropdownOptions' => $dropdownOptions,
    //         'users' => $users,
    //         'types' => $types
    //     ];

    //     $fromDate = $request->fromdate ? Carbon::parse($request->fromdate)->startOfDay() : null;
    //     $toDate = $request->todate ? Carbon::parse($request->todate)->endOfDay() : null;
    //     $userIds = $request->user && is_array($request->user) ? array_map('intval', $request->user) : [];

    //     // Log all queries for debugging
    //     // DB::listen(function ($query) {
    //     //     \Log::info("SQL Query: " . $query->sql, $query->bindings);
    //     // });

    //     // Summary Data Query
    //     $summaryQuery = collect($types)->map(function ($currency) use ($fromDate, $toDate, $userIds) {
    //         return DB::table("transaction_$currency as t")
    //             ->selectRaw("'$currency' AS currency")
    //             ->selectRaw("COUNT(CASE WHEN t.note LIKE 'exch $currency\_%' THEN 1 END) AS sell_count")
    //             ->selectRaw("SUM(CASE WHEN t.note LIKE 'exch $currency\_%' THEN t.amount ELSE 0 END) AS total_sold_amount")
    //             ->selectRaw("COUNT(CASE WHEN t.note LIKE 'exch %_$currency%' THEN 1 END) AS buy_count")
    //             ->selectRaw("SUM(CASE WHEN t.note LIKE 'exch %_$currency%' THEN t.amount ELSE 0 END) AS total_bought_amount")
    //             ->when($fromDate && $toDate, function ($query) use ($fromDate, $toDate) {
    //                 return $query->whereBetween('t.timest', [$fromDate, $toDate]);
    //             })
    //             ->when(!empty($userIds), function ($query) use ($userIds) {
    //                 return $query->whereIn('t.user_id', $userIds);
    //             });
    //     });

    //     // Transaction Entries Query (Filtering duplicates using subquery)
    //     $transactionQuery = collect($types)->map(function ($currency) use ($fromDate, $toDate, $userIds) {
    //         return DB::table("transaction_$currency as t")
    //             ->selectRaw("'$currency' AS currency, t.srn, DATE_FORMAT(t.timest, '%d-%m-%Y') AS timest, t.amount, u.user_name")
    //             ->selectRaw("IF(t.note LIKE 'exch $currency\_%', dp.party_name, cp.party_name) AS party_name")
    //             ->selectRaw("t.note, SUBSTRING_INDEX(t.map, '_', -1) AS normalized_map")
    //             ->leftJoin('party as dp', 't.dr_party', '=', 'dp.srn')
    //             ->leftJoin('party as cp', 't.cr_party', '=', 'cp.srn')
    //             ->leftJoin('users as u', 't.user_id', '=', 'u.id')
    //             ->whereRaw("t.note REGEXP '^exch [a-z]{3}_[a-z]{3} [0-9]+ x [0-9]+ = [0-9]+$'") // Keep only exchange transactions
    //             ->when($fromDate && $toDate, function ($query) use ($fromDate, $toDate) {
    //                 return $query->whereBetween('t.timest', [$fromDate, $toDate]);
    //             })
    //             ->when(!empty($userIds), function ($query) use ($userIds) {
    //                 return $query->whereIn('t.user_id', $userIds);
    //             });
    //     });

    //     // Get summary data
    //     $transactionData = $summaryQuery->reduce(function ($carry, $query) {
    //         return $carry ? $carry->unionAll($query) : $query;
    //     })->get();

    //     // Fix for 'row_num' column error using subquery
    //     $transactionEntriesSubquery = $transactionQuery->reduce(function ($carry, $query) {
    //         return $carry ? $carry->unionAll($query) : $query;
    //     });

    //     $transactionEntriesData = DB::table(DB::raw("({$transactionEntriesSubquery->toSql()}) as combined_entries"))
    //         ->mergeBindings($transactionEntriesSubquery)
    //         ->select('*')
    //         ->addSelect(DB::raw("ROW_NUMBER() OVER (PARTITION BY timest, normalized_map ORDER BY FIELD(currency, 'inr', 'usd', 'aed', 'eur', 'gbp'), srn ASC) as row_num"))
    //         ->orderByRaw("STR_TO_DATE(timest, '%d-%m-%Y') DESC, FIELD(currency, 'inr', 'usd', 'aed', 'eur', 'gbp'), srn ASC")
    //         ->get()
    //         ->filter(function ($entry) {
    //             return $entry->row_num == 1; // Keep only first entry
    //         });

    //     if ($request->ajax()) {
    //         if ($request->type == 'summary') {
    //             return DataTables::of($transactionData)
    //                 ->addIndexColumn()
    //                 ->addColumn('difference', function ($row) {
    //                     return ($row->total_sold_amount ?? 0) - ($row->total_bought_amount ?? 0);
    //                 })
    //                 ->make(true);
    //         } elseif ($request->type == 'transactions') {
    //             return DataTables::of($transactionEntriesData)
    //                 ->addIndexColumn()
    //                 ->make(true);
    //         }
    //     }

    //     return view('Admin.Master.exchange_report', $data);
    // }

    public function getExchangeReport(Request $request)
    {
        $types = config('global.transction_type_list');
        $dropdownOptions = $this->generateDropdownOptions($types);
        $users = $this->utils->getUsers();

        $data = [
            'title' => 'Exchange Report',
            'dropdownOptions' => $dropdownOptions,
            'users' => $users,
            'types' => $types
        ];

        $fromDate = $request->fromdate ? Carbon::parse($request->fromdate)->startOfDay() : null;
        $toDate = $request->todate ? Carbon::parse($request->todate)->endOfDay() : null;
        $userIds = $request->user && is_array($request->user) ? array_map('intval', $request->user) : [];

        // Log all queries for debugging
        // DB::listen(function ($query) {
        //     \Log::info("SQL Query: " . $query->sql, $query->bindings);
        // });

        // Summary Data Query
        $summaryQuery = collect($types)->map(function ($currency) use ($fromDate, $toDate, $userIds) {
            return DB::table("transaction_$currency as t")
                ->selectRaw("'$currency' AS currency")
                ->selectRaw("COUNT(CASE WHEN t.note LIKE 'exch $currency\_%' THEN 1 END) AS sell_count")
                ->selectRaw("SUM(CASE WHEN t.note LIKE 'exch $currency\_%' THEN t.amount ELSE 0 END) AS total_sold_amount")
                ->selectRaw("COUNT(CASE WHEN t.note LIKE 'exch %_$currency%' THEN 1 END) AS buy_count")
                ->selectRaw("SUM(CASE WHEN t.note LIKE 'exch %_$currency%' THEN t.amount ELSE 0 END) AS total_bought_amount")
                ->selectRaw("(
            SUM(CASE WHEN t.note LIKE 'exch $currency\_%' THEN t.amount ELSE 0 END)
            -
            SUM(CASE WHEN t.note LIKE 'exch %_$currency%' THEN t.amount ELSE 0 END)
        ) AS difference")
                ->when($fromDate && $toDate, function ($query) use ($fromDate, $toDate) {
                    return $query->whereBetween('t.timest', [$fromDate, $toDate]);
                })
                ->when(!empty($userIds), function ($query) use ($userIds) {
                    return $query->whereIn('t.user_id', $userIds);
                });
        });

        // Transaction Entries Query (Filtering duplicates using subquery)
        $transactionQuery = collect($types)->map(function ($currency) use ($fromDate, $toDate, $userIds) {
            return DB::table("transaction_$currency as t")
                ->selectRaw("'$currency' AS currency, t.srn, DATE_FORMAT(t.timest, '%d-%m-%Y') AS timest, t.amount, u.user_name")
                ->selectRaw("IF(t.note LIKE 'exch $currency\_%', dp.party_name, cp.party_name) AS party_name")
                ->selectRaw("t.note, SUBSTRING_INDEX(t.map, '_', -1) AS normalized_map")
                ->leftJoin('party as dp', 't.dr_party', '=', 'dp.srn')
                ->leftJoin('party as cp', 't.cr_party', '=', 'cp.srn')
                ->leftJoin('users as u', 't.user_id', '=', 'u.id')
                ->whereRaw("t.note REGEXP '^exch [a-z]{3}_[a-z]{3} [0-9]+ x [0-9]+ = [0-9]+$'") // Keep only exchange transactions
                ->when($fromDate && $toDate, function ($query) use ($fromDate, $toDate) {
                    return $query->whereBetween('t.timest', [$fromDate, $toDate]);
                })
                ->when(!empty($userIds), function ($query) use ($userIds) {
                    return $query->whereIn('t.user_id', $userIds);
                });
        });

        // Get summary data
        $transactionData = $summaryQuery->reduce(function ($carry, $query) {
            return $carry ? $carry->unionAll($query) : $query;
        })->get();

        // Fix for 'row_num' column error using subquery
        $transactionEntriesSubquery = $transactionQuery->reduce(function ($carry, $query) {
            return $carry ? $carry->unionAll($query) : $query;
        });

        $transactionEntriesData = DB::table(DB::raw("({$transactionEntriesSubquery->toSql()}) as combined_entries"))
            ->mergeBindings($transactionEntriesSubquery)
            ->select('*')
            ->addSelect(DB::raw("ROW_NUMBER() OVER (PARTITION BY timest, normalized_map ORDER BY FIELD(currency, 'inr', 'usd', 'aed', 'eur', 'gbp'), srn ASC) as row_num"))
            ->orderByRaw("STR_TO_DATE(timest, '%d-%m-%Y') DESC, FIELD(currency, 'inr', 'usd', 'aed', 'eur', 'gbp'), srn ASC")
            ->get()
            ->filter(function ($entry) {
                return $entry->row_num == 1; // Keep only first entry
            });

        if ($request->ajax()) {
            if ($request->type == 'summary') {
                return DataTables::of($transactionData)
                    ->addIndexColumn()
                    // ->addColumn('difference', function ($row) {
                    //     return ($row->total_sold_amount ?? 0) - ($row->total_bought_amount ?? 0);
                    // })
                    ->make(true);
            } elseif ($request->type == 'transactions') {
                return DataTables::of($transactionEntriesData)
                    ->addIndexColumn()
                    ->make(true);
            }
        }

        return view('Admin.Master.exchange_report', $data);
    }


    public function checkWAAPIInstanceReady(string $instanceId): bool
    {

        try {
            // $tokenMap = [
            //     env('WHATSAPP_INSTANCE_ID') => env('WHATSAPP_API_KEY'),
            //     env('WHATSAPP_INSTANCE_ID_2') => env('WHATSAPP_API_KEY_2'),
            // ];

            $tokenMap = [
                config('services.whatsapp.api_instance_1.instance_id_1') => config('services.whatsapp.api_instance_1.api_key_1'),
                config('services.whatsapp.api_instance_2.instance_id_2') => config('services.whatsapp.api_instance_2.api_key_2'),
            ];

            $token = $tokenMap[$instanceId] ?? null;

            $response = Http::withHeaders([
                'accept' => 'application/json',
                'authorization' => 'Bearer ' . $token,
            ])->get("https://waapi.app/api/v1/instances/{$instanceId}/client/status");

            $body = $response->json();
            \Log::info("WAAPI status response for instance $instanceId", ['response' => $body]);

            return isset($body['clientStatus']['instanceStatus']) && $body['clientStatus']['instanceStatus'] === 'ready';
        } catch (\Exception $e) {
            \Log::error("Failed to check instance status for $instanceId", ['error' => $e->getMessage()]);
            return false;
        }
    }



    public function handleWhatsappWebhook(Request $request)
    {
        // if (!filter_var(env('WHATSAPP_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
        if (!filter_var(config('services.messaging.whatsapp.enabled'), FILTER_VALIDATE_BOOLEAN)) {
            \Log::info('whatsapp is disabled');
            return response()->json(['status' => 'whatsapp is disabled'], 200);
        }
        \Log::info("whatsapp webhook called");
        \Log::info('WhatsApp Webhook Received:', $request->all());
        $instanceAccounts = $this->getAllWhatsAppAccounts();
        //\Log::info('All WhatsApp Accounts:', ['data' => $instanceAccounts]);
        $data = $request->all();
        //\Log::info('Request Data:', $data);
        //\Log::info('Webhook received at', ['ts' => now(), 'event' => $data['event'] ?? null]);

        // --- Log the instance call and time ---
        // --- End Logging ---
        try {

            if (isset($data['event']) && $data['event'] === 'message_ack') {
                // \Log::info('Ignoring message_ack event');
                return response()->json(['status' => 'ack event ignored'], 200);
            }

            // --- NEW: Handle 'message_revoke_everyone' event ---
            if (isset($data['event']) && $data['event'] === 'message_revoke_everyone') {
                $afterData = $data['data']['after'] ?? [];
                $messageId = $afterData['protocolMessageKey']['_serialized'] ?? null;
                $chatId = $afterData['_data']['id']['remote'] ?? $afterData['from']  ?? $afterData['to'] ?? null;
                $fromMe = $data['data']['before']['fromMe'] ?? null;

                // Dispatch the processing of the revoked message asynchronously
                // This will call the `handleMessageRevoked` method.
                if ($messageId) {
                    Cache::put("revoke_received:{$messageId}", true, now()->addSeconds(10));
                    Cache::forget("awaiting_revoke_webhook:{$messageId}");
                }
                $this->dispatchAsync(fn() => $this->handleMessageRevoked($messageId, $chatId, $fromMe), 'handleMessageRevoked');
                return response()->json(['status' => 'revoke event dispatched'], 200); // Acknowledge webhook

            } else {
                \Log::info("Ignoring revoke event", ['event' => $data['event'] ?? 'unknown']);
            }

            // --- YOUR EXISTING INCOMING MESSAGE PROCESSING LOGIC STARTS HERE ---

            if (isset($data['data']['message'])) {

                $messageData = $data['data']['message'];
                $from = $messageData['from'];
                // $g_id = str_ends_with($messageData['from'], '@g.us')
                // ? $messageData['from']
                // : (str_ends_with($messageData['to'], '@g.us')
                //     ? $messageData['to']
                //     : null);

                $g_id = str_ends_with($messageData['from'], '@g.us')
                    ? $messageData['from']
                    : (str_ends_with($messageData['to'], '@g.us')
                        ? $messageData['to']
                        : $messageData['from']);

                $to = $messageData['to'];
                if (strpos($from, '@g.us') !== false) {
                    $from = $messageData['_data']['author'] ?? $from;
                }
                $message = $messageData['body'];
                $fullName = $messageData['_data']['notifyName'] ?? null;
                $fromMe = $messageData['fromMe'];
                $message = trim($message);
                $supportedCurrencies = ['USD', 'AED', 'INR', 'GBP', 'EUR', 'CNY', 'HKD'];
                $groupName = null;
                $imagePath = null;
                $filePath = null;
                $rawData = json_encode($data);
                $remote = $messageData['_data']['id']['remote'] ?? null;
                //\Log::info('messageData');
                //\Log::info($messageData);
                $serializedId = $messageData['_data']['id']['_serialized'] ?? null;
                // $instanceId = $data['instanceId'] ?? env('WHATSAPP_INSTANCE_ID');
                $instanceId = $data['instanceId'] ?? config('services.whatsapp.api_instance_1.instance_id_1');

                $groupId1 = $g_id;
                $chatKey = $g_id ?: $from;

                $myInstanceId = $instanceId;
                $activeInstances = [];

                $lockKey = 'wa:instance-pointer-lock';

                Cache::lock($lockKey, 10)->block(5, function () use (&$myInstanceId, &$instanceAccounts) {
                    $activeInstances = [];

                    foreach ($instanceAccounts as $instanceIdd => $token) {
                        //\Log::info("Checking instance ID: $instanceIdd with token: " . substr($token, 0, 5) . '...');
                        if ($this->checkWAAPIInstanceReady($instanceIdd, $token)) {
                            $activeInstances[] = $instanceIdd;
                        }
                    }

                    if (empty($activeInstances)) {
                        \Log::warning("No active WhatsApp instances found.");
                        return response()->json(['status' => 'no active instances'], 200);
                    }

                    $pointer = Cache::get('wa:instance-pointer', 0);
                    $chosenInstance = $activeInstances[$pointer % count($activeInstances)];

                    // Advance pointer now inside lock
                    Cache::put('wa:instance-pointer', $pointer + 1, now()->addHour());

                    if ($myInstanceId != $chosenInstance) {
                        \Log::info("Skipping reply for instance $myInstanceId (chosen one is $chosenInstance)");
                        return response()->json(['status' => 'ignored'], 200);
                    }

                    //\Log::info("CHOSEN INSTANCE $myInstanceId PROCESSING MESSAGE");


                });


                // --- CRITICAL: Acquire Lock FIRST ---
                //$messageUniqueKey = 'whatsapp_msg_lock:' . ($serializedId ?: md5($from . $message . time())); // Using time() as fallback is slightly safer than microtime() for persistence
                //$messageUniqueKey = 'whatsapp_msg_lock:' . md5($chatKey . '|' . strtolower(trim($message)));

                // $messageUniqueKey = 'whatsapp_msg_lock:' . $instanceId . ':' . ($serializedId ?: md5($from . '|' . trim(strtolower($message))));

                //\Log::info("messageUniqueKey: {$messageUniqueKey}");
                //  if (!Cache::add($messageUniqueKey, true, 60)) { // 60 seconds TTL
                //  \Log::info("Duplicate message detected via cache lock for $messageUniqueKey. Skipping processing.");
                //  return response()->json(['status' => 'duplicate_processing_skipped'], 200);
                //  }
                // $message1 = strtolower(trim($messageData['body'] ?? ''));
                // $key = 'whatsapp_lock:' . md5($g_id . '|' . $from . '|' . $message1);
                // --- After successfully acquiring the lock, proceed ---

                $apiToken = $this->resolveApiToken($instanceId);
                //\Log::info("Resolved API token for instance {$instanceId}: {$apiToken}");
                $senderJid = $this->getJidForInstance($instanceId, $apiToken);
                if (!$senderJid) {
                    \Log::error("CRITICAL: Could not determine JID for instance {$instanceId}. Aborting.");
                    return;
                }
                $isGroup = str_ends_with($messageData['from'], '@g.us') || str_ends_with($messageData['to'], '@g.us');
                if ($isGroup) {
                    $groupInfoUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/get-group-info";
                    $response1 = Http::withHeaders([
                        'Authorization' => "Bearer {$apiToken}",
                    ])->post($groupInfoUrl, ['chatId' => $groupId1]);


                    if (!$response1->successful()) {
                        \Log::error("Failed to fetch group info from WAAPI for instance {$instanceId}");
                        return;
                    }
                    $responseBody = $response1->json();
                    //\Log::info('Full WAAPI Group Info Response:', $response1->json());
                    $participants = [];
                    if (
                        isset($responseBody['data']) &&
                        isset($responseBody['data']['data']) &&
                        isset($responseBody['data']['data']['participants'])
                    ) {
                        $participants = $responseBody['data']['data']['participants'];
                    }

                    //\Log::info('Participants in group ' . $groupId1 . ':', ['participants' => $participants]);
                    // \Log::info('sender' . $senderJid);

                    // Check if senderJid exists in the group
                    $isParticipant = false;
                    foreach ($participants as $participant) {
                        if (isset($participant['id']['_serialized']) && $participant['id']['_serialized'] === $senderJid) {
                            $isParticipant = true;
                            break;
                        }
                    }


                    if (!$isParticipant) {
                        \Log::error("not participant.");
                        return;
                    }
                }

                $this->dispatchAsync(fn() => $this->storeWebhookData($rawData, 'whatsapp'), 'storeWebhookData');
                $chatId = $messageData['_data']['id']['participant']['_serialized']
                    ?? $messageData['_data']['from']
                    ?? $messageData['from']
                    ?? null;
                $user = DB::table('users')
                    ->where('whatsapp_user_id', $from)
                    ->orWhere('whatsapp_user_id', $g_id)
                    ->first();

                if (!$user) {
                    \Log::info("Unauthorized user catched: $from. Skipping processing.");
                    return response()->json(['status' => 'Unauthorized user catched'], 200);
                }
                $message1 = trim($messageData['body'] ?? '');
                //\Log::info("Duplicate group response suppressed for $chatId: $message");

                // Check if similar command already sent in last 5 seconds
                $alreadyResponded = DB::table('webhook_data')
                    ->where('chat_id', $chatId)
                    ->where('group_id', $g_id)
                    ->where('message', $message)
                    ->where('created_at', '>=', now()->subSeconds(5))
                    ->whereNotNull('receiver_message')
                    ->exists();

                if ($alreadyResponded) {
                    //\Log::info("Duplicate group response suppressed for $chatId: $message");
                    return response()->json(['status' => 'response_suppressed'], 200);
                }

                if ($fromMe) {
                    //\Log::info("Ignoring outgoing message to prevent loop: To $from - $message");
                    //return response()->json(['status' => 'ignored'], 200);
                }

                if (str_starts_with(strtolower($message), 'find')) {
                    //\Log::info('find fn called in webhook');

                    if (!preg_match('/^find,([a-zA-Z0-9]+)$/i', $message, $matches)) {
                        $error = "Invalid format. Use: find,123456 (comma required and party name must follow)";
                        $this->dispatchAsync(fn() => $this->getInfoNameByWP(null, $from, $g_id, $error, null, $to, $instanceId), 'getInfoNameByWP');

                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    $partyAccNo = $matches[1];
                    $this->dispatchAsync(fn() => $this->getInfoNameByWP($partyAccNo, $from, $g_id, null, $serializedId, $to, $instanceId), 'getInfoNameByWP');

                    return response()->json(['status' => 'balance_sent'], 200);
                }

                // Handling the WhatsApp command
                if (str_starts_with(strtolower($message), 'setcid')) {
                    $parts = array_map('trim', explode(',', $message));

                    if (count($parts) != 2 || empty($parts[1])) {
                        $error = "Invalid format. Use: setcid,ACCOUNT_NUMBER\nExample: setcid,101";
                        $this->dispatchAsync(
                            fn() =>
                            $this->setCidByWP(null, $from, $g_id, $error, null, $to, $instanceId),
                            'setCidByWP'
                        );
                        return response()->json(['status' => 'invalid_format'], 200);
                    }
                    $acNo = $parts[1];
                    $chatId = $g_id; // take group_id (or chat_id if private)

                    $this->dispatchAsync(fn() => $this->setCidByWP(['ac_no' => $acNo, 'chat_id' => $chatId], $from, $g_id, null, $serializedId, $to, $instanceId), 'setCidByWP');
                    return response()->json(['status' => 'chat_id_update_sent'], 200);
                }

                // Handling the WhatsApp command
                if (str_starts_with(strtolower($message), 'setwp')) {
                    $parts = array_map('trim', explode(',', $message));

                    if (count($parts) != 3 || empty($parts[1]) || empty($parts[2])) {
                        $error = "Invalid format. Use: setwp,ACCOUNT_NUMBER,WHATSAPP_NO\nExample: setwp,101,+919876543210";
                        $this->dispatchAsync(fn() => $this->setWPByWP(null, $from, $g_id, $error, null, $to, $instanceId), 'setWPByWP');
                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    $acNo = $parts[1];
                    $wpNumber = $parts[2];

                    // Validate country code + number format: must start with '+' and then digits
                    if (!preg_match('/^\+\d{1,4}\d{4,15}$/', $wpNumber)) {
                        $error = "Invalid WhatsApp number format. Please include country code.\nExample: +91123456879";
                        $this->dispatchAsync(fn() => $this->setWPByWP(null, $from, $g_id, $error, null, $to, $instanceId), 'setWPByWP');
                        return response()->json(['status' => 'invalid_number'], 200);
                    }

                    $this->dispatchAsync(fn() => $this->setWPByWP(['ac_no' => $acNo, 'wp_number' => $wpNumber], $from, $g_id, null, $serializedId, $to, $instanceId), 'setWPByWP');
                    return response()->json(['status' => 'wp_update_sent'], 200);
                }


                if (str_starts_with(strtolower($message), 'gbal')) {
                    //\Log::info('find fn called in webhook');

                    if (!preg_match('/^gbal,([a-zA-Z0-9]+)$/i', $message, $matches)) {
                        $error = "Invalid format. Use: gbal,1 (comma required and group srn must follow)";
                        $this->dispatchAsync(fn() => $this->getGroupInfoBySRN(null, $from, $g_id, $error, null, $instanceId), 'getGroupInfoBySRN');
                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    //\Log::info('from in webhook');
                    //\Log::info($from);

                    $partyAccNo = $matches[1];
                    $this->dispatchAsync(fn() => $this->getGroupInfoBySRN($partyAccNo, $from, $g_id, null, $serializedId, $instanceId), 'getGroupInfoBySRN');

                    return response()->json(['status' => 'detail sent'], 200);
                }


                if (preg_match('/^bal(ance)?/i', trim(explode(',', $message)[0]))) {
                    if (!preg_match('/^bal(ance)?,(\d{1,})$/i', $message, $matches)) {
                        // Invalid format: no comma or no party account number
                        $error = "Invalid format. Use: balance or bal,123456 (comma required and account number must follow)";
                        $this->dispatchAsync(fn() => $this->sendPartyBalByWP($g_id, null, $from, $error, null, $instanceId), 'sendPartyBalByWP');
                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    $partyAccNo = $matches[2];
                    $this->dispatchAsync(fn() => $this->sendPartyBalByWP($g_id, $partyAccNo, $from, null, $serializedId, $instanceId), 'sendPartyBalByWP');
                    return response()->json(['status' => 'balance_sent'], 200);
                }

                if (str_starts_with(strtolower($message), 'setemail')) {
                    $parts = array_map('trim', explode(',', $message));

                    if (count($parts) != 3 || empty($parts[1]) || empty($parts[2])) {
                        $error = "Invalid format. Use: setemail,ACCOUNT_NUMBER,EMAIL\nExample: setemail,101,test@example.com";
                        $this->dispatchAsync(fn() => $this->setEmailByWP(null, $from, $g_id, $error, null, $to, $instanceId), 'setEmailByWP');
                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    $acNo = $parts[1];
                    $email = $parts[2];

                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $error = "Invalid email format. Please provide a valid email.";
                        $this->dispatchAsync(fn() => $this->setEmailByWP(null, $from, $to, $error, null, $instanceId), 'setEmailByWP');
                        return response()->json(['status' => 'invalid_email'], 200);
                    }

                    $this->dispatchAsync(fn() => $this->setEmailByWP(['ac_no' => $acNo, 'email' => $email], $from, $g_id, null, $serializedId, $to, $instanceId), 'setEmailByWP');
                    return response()->json(['status' => 'email_update_sent'], 200);
                }

                if (preg_match('/^[a-zA-Z]{3},/', $message)) {
                    //$this->dispatchAsync(fn() => $this->storeWebhookData($rawData, 'whatsapp'), 'storeWebhookData');
                    if (!preg_match('/^([a-zA-Z]{3}),(\d+),(\d+),(\d+),(.+)$/i', $message, $matches)) {
                        $error = "Invalid format.\nUse exactly: INR(currency),101(debit),103(credit),1000(amount),Hello(note)";
                        $this->dispatchAsync(fn() => $this->sendTxnDetailsByWP($to, [$from], $error, $from, null, $instanceId), 'sendTxnDetailsByWP');
                        return response()->json(['status' => 'invalid_format'], 200);
                    }
                    $currency = strtoupper($matches[1]);
                    $debit = $matches[2];
                    $credit = $matches[3];
                    $amount = $matches[4];
                    $note = trim($matches[5]);

                    if (!in_array($currency, $supportedCurrencies, true)) {
                        $errorMessage = "Unsupported currency '$currency'. Supported: " . implode(', ', $supportedCurrencies);
                        $this->dispatchAsync(
                            fn() => $this->sendTxnDetailsByWP($to, [$from, $currency], $errorMessage, $from, null, $instanceId),
                            'sendTxnDetailsByWP'
                        );
                        return response()->json(['status' => 'invalid_currency'], 200);
                    }

                    $this->dispatchAsync(fn() => $this->sendTxnDetailsByWP($g_id, [$from, $currency, $debit, $credit, $amount, $note], null, $from, $serializedId, $instanceId), 'sendTxnDetailsByWP');
                    return response()->json(['status' => 'txn details sent'], 200);
                }

                if (str_starts_with(strtolower($message), 'txn')) {
                    $error = null;
                    if (!preg_match('/^txn([A-Z]{3}),(\d+)$/i', $message, $matches)) {
                        $error = "Invalid format.\nUse: txninr,123456 (currency code and account number required, comma-separated)";

                        $this->dispatchAsync(function () use ($to, $from, $error, $g_id, $instanceId) {
                            $this->getAcTxnData(null, null, $to, $from, [], 'whatsapp', $from, $error, $g_id, null, $instanceId);
                        }, 'getAcTxnData');

                        return response()->json(['status' => 'invalid_format'], 200);
                    }

                    $currency = strtoupper($matches[1]);
                    $partyAccNo = $matches[2];

                    if (!in_array($currency, $supportedCurrencies, true)) {
                        $error = "Unsupported currency '$currency'.\nUse one of: " . implode(', ', $supportedCurrencies);

                        $this->dispatchAsync(function () use ($to, $from, $error, $g_id, $instanceId) {
                            $this->getAcTxnData(null, null, $to, $from, [], 'whatsapp', $from, $error, $g_id, null, $instanceId);
                        }, 'getAcTxnData');

                        return response()->json(['status' => 'invalid_currency'], 200);
                    }

                    $this->dispatchAsync(function () use ($currency, $partyAccNo, $to, $from, $g_id, $serializedId, $instanceId) {
                        $this->getAcTxnData($currency, $partyAccNo, $to, $from, [], 'whatsapp', $from, null, $g_id, $serializedId, $instanceId);
                    }, 'getAcTxnData');
                    return response()->json(['status' => 'txn_data_requested'], 200);
                }
            }
        } catch (\Throwable $e) {
            \Log::error('Exception in handleWebhook:', ['message' => $e->getMessage()]);
        }

        return response()->json(['status' => 'msg received'], 200);
    }

    public function setWPByWP($data, $from, $to, $error = null, $messageId = null, $toNo = null, $instanceId = null)
    {
        try {

            // \Log::info('setWPByWP called', [
            //     'data'       => $data,
            //     'from'       => $from,
            //     'to'         => $to,
            //     'error'      => $error,
            //     'messageId'  => $messageId,
            //     'toNo'       => $toNo,
            //     'instanceId' => $instanceId,
            //     'timestamp'  => now(),
            // ]);
            if (!empty($error)) {
                $this->whatsappService->sendMessage($from, $error, false, $from, $toNo, $instanceId);
                return;
            }

            $party = DB::table('party')->where('ac_number', $data['ac_no'])->first();
            if (!$party) {
                $msg = "No party found with account number: " . $data['ac_no'];
                // $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
                $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);
                return;
            }

            // Check if number is already used by another account
            $existingNumber = DB::table('party')
                ->where('whatsapp_no', $data['wp_number'])
                ->where('ac_number', '!=', $data['ac_no'])
                ->first();

            if ($existingNumber) {
                // $msg = "This WhatsApp number is already assigned to another account.";
                $msg = "The WhatsApp number **{$data['wp_number']}** is already linked with another account.";
                $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
                return;
            }

            // Update or add WhatsApp number
            DB::table('party')->where('ac_number', $data['ac_no'])->update(['whatsapp_no' => $data['wp_number']]);
            $sendder_wp = ltrim($data['wp_number'], '+') . '@c.us';
            $msg = "Your WhatsApp number {$data['wp_number']} has been successfully linked with our system.";
            $msg1 = "Party account *{$data['wp_number']}* successfully linked with WhatsApp number *{$data['wp_number']}*";
            $this->whatsappService->sendMessage($to, $msg1, false, $from, $toNo, $instanceId);
            $this->whatsappService->sendMessage($sendder_wp, $msg, false, $from, $toNo, $instanceId);

            // Optionally delete original message
            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }

            \Log::info("WhatsApp number updated for AC_NO: {$data['ac_no']}, Message ID: {$messageId}");
        } catch (\Exception $e) {
            \Log::error('Error updating WhatsApp number:', ['message' => $e->getMessage()]);
        }
    }


    public function setCidByWP($data, $from, $to, $error = null, $messageId = null, $toNo = null, $instanceId = null)
    {
        try {
            // \Log::info('Exception in setCidByWP:', ['from' => $from, 'to' => $to]);

            if (!empty($error)) {
                // \Log::info('step:1');
                $this->whatsappService->sendMessage($from, $error, false, $from, $toNo, $instanceId);
                return;
            }

            $party = DB::table('party')->where('ac_number', $data['ac_no'])->first();

            if (!$party) {
                // \Log::info('step:2');
                $msg = "No party found with account number: " . $data['ac_no'];
                // $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
                $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);
                return;
            }

            // Check if chat_id is already used by another account
            // $existingChatId = DB::table('party')
            //     ->where('whatsapp_chat_id', $data['chat_id'])
            //     ->where('ac_number', '!=', $data['ac_no'])
            //     ->first();

            // if ($existingChatId) {
            //     // \Log::info('step:3');
            //     $msg = "The chat ID **{$data['chat_id']}** is already linked with another account.";
            //     // $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
            //     $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);
            //     return;
            // }

            // Update or add chat_id
            DB::table('party')->where('ac_number', $data['ac_no'])->update(['whatsapp_chat_id' => $data['chat_id']]);
            // \Log::info('step:4');

            // $msg = "Party account {$data['ac_no']} successfully linked with chat ID {$data['chat_id']}.";
            $msg = "Party account **{$data['ac_no']}** successfully linked with chat ID **{$data['chat_id']}**";
            $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);

            // Optionally delete original message
            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }
            // \Log::info("Chat ID updated for AC_NO: {$data['ac_no']}, Message ID: {$messageId}");
        } catch (\Exception $e) {
            \Log::error('Error updating chat ID:', ['message' => $e->getMessage()]);
        }
    }


    public function setEmailByWP($data, $from, $to, $error = null, $messageId = null, $toNo = null, $instanceId = null)
    {
        try {
            // \Log::info('Exception in setEmailByWP:', ['from' => $from, 'to' => $to]);
            if (!empty($error)) {
                // \Log::info('step:1');
                // $this->whatsappService->sendMessage($from, $error, false, $from, null, $instanceId);
                $this->whatsappService->sendMessage($from, $error, false, $from, $toNo, $instanceId);
                return;
            }

            $party = DB::table('party')->where('ac_number', $data['ac_no'])->first();

            if (!$party) {
                // \Log::info('step:2');
                $msg = "No party found with account number: " . $data['ac_no'];
                // $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
                $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);
                return;
            }

            $existingEmail = DB::table('party')->where('email', $data['email'])->where('ac_number', '!=', $data['ac_no'])->first();
            if ($existingEmail) {
                // \Log::info('step:3');
                $msg = "The email **{$data['email']}** is already linked with another account.";
                // $this->whatsappService->sendMessage($from, $msg, false, $from, $toNo, $instanceId);
                $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);
                return;
            }

            $update =  DB::table('party')->where('ac_number', $data['ac_no'])->update(['email' => $data['email']]);
            if ($update) {
                try {
                    $token = Str::random(60);
                    DB::table('portal_password_resets')->updateOrInsert(
                        ['email' => $data['email']],
                        ['token' => $token, 'created_at' => now()]
                    );

                    // Config::set('mail.mailers.smtp', [
                    //     'transport'  => 'smtp',
                    //     'host'       => env('SMTP_ACC_1_MAIL_HOST'),
                    //     'port'       => env('SMTP_ACC_1_MAIL_PORT'),
                    //     'encryption' => env('SMTP_ACC_1_MAIL_ENCRYPTION', 'tls'),
                    //     'username'   => env('SMTP_ACC_1_MAIL_USERNAME'),
                    //     'password'   => env('SMTP_ACC_1_MAIL_PASSWORD'),
                    //     'timeout'    => null,
                    //     'auth_mode'  => null,
                    // ]);

                    // Config::set('mail.from.address', env('SMTP_ACC_1_MAIL_FROM_ADDRESS'));
                    // Config::set('mail.from.name', env('SMTP_ACC_1_MAIL_FROM_NAME', 'Your App'));
                    // Config::set('mail.default', 'smtp');

                    $smtp = config('services.book_mail');

                    Config::set('mail.mailers.smtp', [
                        'transport'  => 'smtp',
                        'host'       => $smtp['host'],
                        'port'       => $smtp['port'],
                        'encryption' => $smtp['encryption'] ?? 'tls',
                        'username'   => $smtp['username'],
                        'password'   => $smtp['password'],
                        'timeout'    => null,
                        'auth_mode'  => null,
                    ]);

                    Config::set('mail.from.address', $smtp['from']['address']);
                    Config::set('mail.from.name', $smtp['from']['name']);
                    Config::set('mail.default', 'smtp');

                    Mail::to($data['email'])->send(new EmailAddedConfirmation($data['email'], $token));
                } catch (\Exception $e) {
                    \Log::error("Email send failed: " . $e->getMessage());
                }
            }

            $msg = "Party account **{$data['ac_no']}** successfully linked with email **{$data['email']}**\nA confirmation email has been sent.";
            // $this->whatsappService->sendMessage($from, $msg, false, $from, $to, $instanceId);
            $this->whatsappService->sendMessage($to, $msg, false, $from, $toNo, $instanceId);

            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }
            // \Log::info("Email updated for AC_NO: {$data['ac_no']}, Message ID: {$messageId}");
        } catch (\Exception $e) {
            \Log::error('Error updating email:', ['message' => $e->getMessage()]);
        }
    }


    public function sendTxnDetailsByWP($to, $data, $message = null, $from = null, $messageId = null, $instanceId = null)
    {
        try {
            // --- Prevent duplicate instance processing ---
            $txnInstanceLockKey = "txn_instance_lock:" . md5(implode('|', $data));
            // \Log::info("Instance lock attempt", [
            //   'key' => $txnInstanceLockKey,
            //   'instanceId' => $instanceId,
            //  'data' => $data
            // ]);
            if (!Cache::add($txnInstanceLockKey, true, 60)) { // 60 seconds enough for both instances
                //  \Log::info("Duplicate instance skipped", [
                //'instanceId' => $instanceId,
                // 'data' => $data,
                // 'key' => $txnInstanceLockKey
                //]);
                return ['status' => 'instance_skipped'];
            }

            $counterKey = "sendTxnDetailsByWP_calls";
            $count = Cache::increment($counterKey);
            //\Log::info("sendTxnDetailsByWP called", [
            //'count' => $count,
            //'instanceId' => $instanceId,
            //'from' => $from,
            //'message' => $data,
            //]);
            $user = DB::table('users')->where('whatsapp_user_id', $from)->first();
            // if (!$user) {
            //     \Log::info("Unauthorized user catched: $from. Skipping processing.");
            //     return;
            // }
            if (!empty($message)) {
                $this->whatsappService->sendMessage($from, $message, false, $from, null, $instanceId);
            }
            //$chatId = $data[0];
            $chatId = $from;
            //\Log::info('chatId');
            //\Log::info($chatId);
            $userId = $user->id ?? 1;
            $type = $data[1];
            $transactionType = strtolower(substr($type, 0, 3));
            $dr_party = (float) $data[2];
            $cr_party = (float) $data[3];
            $tras_amount = (float) $data[4];
            $note = $data[5];
            $drid = DB::table('party')->where('ac_number', $dr_party)->value('srn') ?? null;
            $crid = DB::table('party')->where('ac_number', $cr_party)->value('srn') ?? null;
            //\Log::info("drid and crid", ['drid' => $drid, 'crid' => $crid]);

            if (!$drid || !$crid) {
                //\Log::error('One of the parties is missing.');
                return;
            }

            $dr_chatId = DB::table('party')->where('srn', $drid)->value('whatsapp_chat_id') ?? '';
            $cr_chatId = DB::table('party')->where('srn', $crid)->value('whatsapp_chat_id') ?? '';

            $dr_telegramId = DB::table('party')->where('srn', $drid)->value('chat_id') ?? '';
            $cr_telegramId = DB::table('party')->where('srn', $crid)->value('chat_id') ?? '';
            //\Log::info("dr_chatId and cr_chatId", ['dr_chatId' => $dr_chatId, 'cr_chatId' => $cr_chatId]);

            $stringtable = "transaction_$transactionType";
            //\Log::info("Transaction Stored: Type=$transactionType, CR=$crid, DR=$drid, Amount=$tras_amount, Note=$note");

            $processingExists = DB::table($stringtable)
                ->where(function ($query) use ($drid, $crid) {
                    $query->where(function ($q) use ($drid, $crid) {
                        $q->where('dr_party', $drid)->where('cr_party', $crid);
                    })->orWhere(function ($q) use ($drid, $crid) {
                        $q->where('dr_party', $crid)->where('cr_party', $drid);
                    });
                })
                ->where('amount', $tras_amount)
                ->where('note', $note)
                ->where('timest', '>=', now()->subSeconds(5))
                ->exists();

            if ($processingExists) {
                //\Log::info("Duplicate suppressed: another instance is processing this transaction right now.");
                return ['status' => 'duplicate_skipped'];
            }

            // $recentTransaction = DB::table($stringtable)
            //     ->where(function ($query) use ($drid, $crid) {
            //         $query->where('dr_party', $drid)->where('cr_party', $crid)
            //             ->orWhere('dr_party', $crid)->where('cr_party', $drid);
            //     })
            //     // ->where('user_id',$userId)
            //     ->where('amount', $tras_amount)
            //     ->where('timest', '>=', now()->subMinutes(10))
            //     ->first();
            $recentTransaction = DB::table($stringtable)
                ->where(function ($query) use ($drid, $crid) {
                    $query->where(function ($q) use ($drid, $crid) {
                        $q->where('dr_party', $drid)
                            ->where('cr_party', $crid);
                    })->orWhere(function ($q) use ($drid, $crid) {
                        $q->where('dr_party', $crid)
                            ->where('cr_party', $drid);
                    });
                })
                ->where('amount', $tras_amount)
                //->where('timest', '<', now()->subMinute())
                // ->where('timest', '<', now()->subSeconds(5))
                // ->where('timest', '>=', now()->subMinutes(10))
                ->whereBetween('timest', [now()->subMinutes(10), now()->subSeconds(5)])
                ->first();

            // if ($recentTransaction) {
            //     $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));
            //     if ($timePassed < 10) {
            //         $timeRemaining = 10 - $timePassed;
            //         //\Log::info("Sending wait message. Time remaining: $timeRemaining minutes");
            //         $this->whatsappService->sendMessage($to, "Please wait for $timeRemaining minutes before sending another same transaction.", false, $from, null, $instanceId);
            //         return ['status' => 'success'];
            //     }
            // }
            if ($recentTransaction) {
                $timePassed = now()->diffInMinutes(Carbon::parse($recentTransaction->timest));

                //  if ($timePassed < 10) {

                //     $timeRemaining = 10 - $timePassed;
                //     //\Log::info("Sending wait message. Time remaining: $timeRemaining minutes");
                //    \Log::info("sendTxnDetailsByWP call");
                //   \Log::info("Duplicate transaction detected. Sending wait message", [
                //       'timePassed' => $timePassed,
                //       'timeRemaining' => $timeRemaining,
                //       'to' => $to,
                //       'from' => $from,
                //       'instanceId' => $instanceId,
                //   ]);
                //      $this->whatsappService->sendMessage($to, "Please wait for $timeRemaining minutes before sending another same transaction.", false, $from, null, $instanceId);
                //     return ['status' => 'success'];
                // }

                // Atomic lock to prevent multiple instances from sending the same "wait" message
                if ($timePassed < 10) {
                    $timeRemaining = 10 - $timePassed;

                    // Atomic lock to prevent multiple instances from sending the same "wait" message
                    $lockKey = "txn_wait_lock:{$drid}_{$crid}_{$tras_amount}";
                    //\Log::info("Attempting to acquire wait-message lock", [
                    //  'lockKey' => $lockKey,
                    //  'timeRemaining' => $timeRemaining,
                    // 'timePassed' => $timePassed,
                    // 'to' => $to,
                    //  'from' => $from,
                    // 'instanceId' => $instanceId,
                    // ]);

                    $lock = Cache::lock($lockKey, 10); // lock expires in 10 seconds

                    if ($lock->get()) {
                        // \Log::info("Lock acquired, sending wait message", ['lockKey' => $lockKey]);
                        $this->whatsappService->sendMessage(
                            $to,
                            "Please wait for $timeRemaining minutes before sending another same transaction.",
                            false,
                            $from,
                            null,
                            $instanceId
                        );
                        // lock auto-releases after 10 seconds
                    } else {
                        \Log::info("Duplicate 'wait' message suppressed by lock", ['lockKey' => $lockKey]);
                    }

                    //\Log::info("Returning success after wait-message check", ['lockKey' => $lockKey]);
                    return ['status' => 'success'];
                }
            }

            $drdata = $this->checkAmount($transactionType, $drid);
            $crdata = $this->checkAmount($transactionType, $crid);
            $drRemain = round($drdata) - round($tras_amount);
            $crRemain = round($crdata) + round($tras_amount);
            $date = now()->format('Y-m-d H:i:s');

            // \Log::info("Transaction Details", [
            //     'transactionType' => $transactionType,
            //     'drid' => $drid,
            //     'crid' => $crid,
            //     'drdata' => $drdata,
            //     'crdata' => $crdata,
            //     'tras_amount' => $tras_amount,
            //     'drRemain' => $drRemain,
            //     'crRemain' => $crRemain,
            //     'date' => $date
            // ]);

            if ($drid && $crid && $tras_amount > 0 && $note) {
                $transactionData = [
                    'timest' => $date,
                    'user_id' => $userId,
                    'dr_party' => $drid,
                    'cr_party' => $crid,
                    'amount' => $tras_amount,
                    'note' => $note,
                    'dr_party_balance' => $drRemain,
                    'cr_party_balance' => $crRemain,
                    'info' => ($data['trans_type'] ?? '') === 'commission' ? 5 : 0,
                ];

                $pendingTransaction = PendingTransaction::create([
                    'user_id'       => $userId,
                    'dr_party'      => $drid,
                    'cr_party'      => $crid,
                    'currency' => strtoupper($type),
                    'tr_amount'     => $tras_amount,
                    'status'        => 'pending',
                    'note'          => $note ?? '',
                    'long_note'     => $longNotes ?? '',
                    'attachment'    => $storedFileName ?? null,
                    'timest'        => $date,
                    // 'include_attachment' => $includeAttachment,
                ]);
                $insertID =  $pendingTransaction->id;

                // $insertID = DB::table($stringtable)->insertGetId($transactionData);

                $srn = $insertID ? "P{$type}_{$insertID}" : '';

                $responseMessage = "Date: *$date*\n";
                $responseMessage .= $srn ? "Srn: *$srn*\n" : "Type: *$type*\n";
                $responseMessage .= "Debit Party: *$dr_party*\nCredit Party: *$cr_party*\nAmount: *$tras_amount*\nNote: *$note*";

                $this->whatsappService->sendMessage($to, $responseMessage, false, $to, null, $instanceId);
                // $this->whatsappService->sendMessage($dr_chatId, "Debit Notification:\n" . $responseMessage, false, $dr_chatId, null, $instanceId);
                // $this->whatsappService->sendMessage($cr_chatId, "Credit Notification:\n" . $responseMessage, false, $cr_chatId, null, $instanceId);
                // $this->sendMessageToTelegram($dr_telegramId, "Debit Notification:\n" . $responseMessage);
                // $this->sendMessageToTelegram($cr_telegramId, "Credit Notification:\n" . $responseMessage);
                if (!empty($messageId)) {
                    $this->whatsappService->deleteWhatsappMessage($messageId);
                }
                return  response()->json(['status' => 'success'], 200);
            }
        } catch (\Exception $e) {
            \Log::error('Error in sendTxnDetailsByWP: ' . $e->getMessage());
            //$this->whatsappService->sendMessage($to, "An error occurred while processing your request. Please try again later.");
        }
    }

    public function getInfoNameByWP($data, $from, $to, $error = null, $messageId = null, $toNo = null, $instanceId = null)
    {
        try {
            // \Log::info('Exception in setEmailByWP:', ['from' => $from, 'to' => $to, 'toNo' => $toNo]);

            if (!empty($error)) {
                $this->whatsappService->sendMessage($from, $error, false, $from, $toNo, $instanceId);
                return;
            }

            $parties = DB::table('party')
                ->where('party_name', 'LIKE', '%' . $data . '%')
                ->get();

            if ($parties->isEmpty()) {
                $message = "No matching party found for name: " . $data;
                $this->whatsappService->sendMessage($to, $message, false, $from);
                return;
            }

            $message = "Found Parties:\n\n";
            foreach ($parties as $item) {
                $message .= "*Party Name:* " . $this->escapeMarkdown($item->party_name) . "\n";
                $message .= "*Account Number:* " . $this->escapeMarkdown($item->ac_number) . "\n\n";
            }

            $chatId = $to;

            if ($this->shouldSendWhatsappMessage($chatId, $message)) {
                $this->whatsappService->sendMessage($to, $message, false, $from, $toNo, $instanceId);
                \Log::info("WhatsApp sent to {$chatId}: Message ID: {$messageId}");
            } else {
                \Log::info("Skipped WhatsApp to {$chatId}: duplicate message sent recently.");
            }
            //\Log::info('message');
            //\Log::info($messageId);
            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }
        } catch (\Exception $e) {
            \Log::error('Error fetching paginated results:', ['message' => $e->getMessage()]);
        }
    }

    private function shouldSendWhatsappMessage($chatId, $message)
    {
        return !DB::table('webhook_data')
            ->where('chat_id', $chatId)
            ->where('message', $message)
            ->where('source_type', 1)
            ->where('created_at', '>=', now()->subSeconds(30))
            ->exists();
    }


    public function sendPartyBalByWP($to, $partyAccNo, $from, $error = null, $messageId = null, $instanceId = null)
    {
        try {
            // $user = DB::table('users')->where('whatsapp_user_id', $from)->first();
            // if (!$user) {
            //     \Log::info("Unauthorized user catched: $from. Skipping processing.");
            //     return;
            // }
            if (!empty($error)) {
                $this->whatsappService->sendMessage($from, $error, false, $from, null, $instanceId);
                return;
            }

            $party = DB::table('party')
                ->where('ac_number', $partyAccNo)
                ->select('srn', 'ac_number', 'chat_id')
                ->first();

            if (!$party) {
                $this->whatsappService->sendMessage($to, "No balance found for this account: " . $partyAccNo, false, $from, null, $instanceId);
                return;
            }

            $stringtable = config('global.transction_type_list');
            $balanceMessage = "*Account $party->ac_number All Currency Balance:*\n";
            $hasBalance = false;

            foreach ($stringtable as $table_type) {
                $transaction = DB::table("transaction_$table_type")
                    ->where(function ($query) use ($party) {
                        $query->where('dr_party', $party->srn)
                            ->orWhere('cr_party', $party->srn);
                    })
                    ->orderBy('srn', 'DESC')
                    ->first();

                if ($transaction) {
                    if ($transaction->dr_party == $party->srn) {
                        $balance = $transaction->dr_party_balance;
                    } elseif ($transaction->cr_party == $party->srn) {
                        $balance = $transaction->cr_party_balance;
                    } else {
                        $balance = 0;
                    }

                    if ($balance !== 0) {
                        $balanceMessage .= "*{$table_type}:*   {$balance}\n";
                        $hasBalance = true;
                    }
                }
            }
            if ($hasBalance) {
                $this->whatsappService->sendMessage($to, $balanceMessage, false, $from, null, $instanceId);
            } else {
                $balanceMessage = "*Account $party->ac_number All Currency Balance 0*\n";
                $this->whatsappService->sendMessage($to, $balanceMessage, false, $from, null, $instanceId);
            }
            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }
        } catch (\Exception $e) {
            \Log::error('Error fetching balance:', ['message' => $e->getMessage()]);
            //$this->sendMessageToTelegram($chatId, "Error fetching balance. Please try again.");
        }
    }

    public  function getCronIndex(Request $request)
    {
        $cronSetting = DB::table('cron_settings')->first();
        $data['cronSetting'] = $cronSetting;
        $data['title'] = 'cron';
        return view('Admin.Master.cron', $data);
    }

    public function submit_cron_data(Request $request)
    {
        $rules = array(
            // 'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'interval_time' => 'nullable|integer|between:3,10',
        );
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }
        $cronSetting = DB::table('cron_settings')->first();

        if ($cronSetting) {
            $updateData = [
                'cron_balance_time' => $request->input('cron_balance_time'),
                'interval_time' => $request->input('interval_time'),
                'updated_at' => now(),
            ];
            DB::table('cron_settings')->where('id', $cronSetting->id)->update($updateData);
        } else {
            $insertData = [
                'cron_balance_time' => $request->input('cron_balance_time'),
                'interval_time' => $request->input('interval_time'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            DB::table('cron_settings')->insert($insertData);
        }
        return response()->json(['st' => 'success', 'msg' => 'Cron setting saved successfully!']);
    }

    public function submitBroadCastData(Request $request)
    {
        $rules = array(
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'text' => 'nullable|string'
        );
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->toArray()]);
        }
        $imagePath = null;
        $cronSetting = DB::table('cron_settings')->first();
        $filename = $cronSetting->image ?? null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'cron_image_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $directory = public_path('assets/upload/cron_images');

            if (!File::exists($directory)) {
                File::makeDirectory($directory, 0777, true);
            }

            if ($cronSetting && $cronSetting->image) {
                $oldImagePath = public_path('assets/upload/cron_images/' . $cronSetting->image);
                if (File::exists($oldImagePath)) {
                    File::delete($oldImagePath);
                }
            }
            $file->move($directory, $filename);
        }
        if ($cronSetting) {
            $updateData = [
                'image' => $filename,
                'text' => $request->input('text'),
                'updated_at' => now(),
            ];
            DB::table('cron_settings')
                ->where('id', $cronSetting->id)
                ->update($updateData);
        } else {
            $insertData = [
                'image' => $filename,
                'text' => $request->input('text'),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::table('cron_settings')->insert($insertData);
        }
        return response()->json(['st' => 'success', 'msg' => 'Cron setting saved successfully!']);
    }

    public function broadcastImage(Request $request)
    {
        try {
            $templateType = $request->input('template_type');

            $exitCode = Artisan::call('broadcast:image-to-all-parties', [
                '--type' => $templateType
            ]);

            // You can also capture Artisan output if needed
            // $output = Artisan::output();

            switch ($exitCode) {
                case 0:
                    return response()->json([
                        'success' => true,
                        'message' => ucfirst($templateType) . ' broadcasted successfully!'
                    ]);
                case 1:
                    return response()->json([
                        'success' => false,
                        'message' => 'Image file not found. Please upload a valid image first.'
                    ], 400);
                case 2:
                    return response()->json([
                        'success' => false,
                        'message' => 'Nothing to send. No image or message text is configured.'
                    ], 400);
                case 3:
                    return response()->json([
                        'success' => false,
                        'message' => 'No parties found to broadcast the message.'
                    ], 400);
                case 4:
                    return response()->json([
                        'success' => false,
                        'message' => 'Message text not found. Please configure it first.'
                    ], 400);
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Broadcast finished with unknown status.'
                    ], 500);
            }
        } catch (\Throwable $e) {
            \Log::error('Broadcast Image Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while broadcasting the image.'
            ], 500);
        }
    }


    public function updateCronStatus(Request $request)
    {
        DB::table('cron_settings')->update([
            'cron_enabled' => $request->input('cron_enabled') ?? 0,
        ]);

        return response()->json(['message' => 'Cron status updated successfully']);
    }

    //for telegram command
    public function getInfoByGroupSRN($data, $chatId, $page = 1, $bot_id = null, $cmd = null)
    {
        try {
            \Log::info('data');
            \Log::info($data);

            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

            if (empty($data)) {

                $msg = "Invalid format. Use: gbal,123456";

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }

                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }

            $limit = 10;
            $offset = ($page - 1) * $limit;

            $group = DB::table('groups')
                ->where('id', $data)
                ->where(function ($query) {
                    $query->whereNotNull('chat_id')
                        ->orWhereNotNull('whatsapp_chat_id');
                })
                ->first();

            if (!$group) {

                $msg = "Group not found or not linked to Telegram/WhatsApp.";

                if ($communicationEnabled) {
                    return [
                        'message'  => $msg,
                        'keyboard' => null,
                    ];
                }
                $this->sendMessageToTelegram($chatId, $msg, null, $bot_id);
                return;
            }

            $stringtable = config('global.transction_type_list');

            // Step 1: Get all parties under this group
            $allParties = DB::table('party')
                ->where('group_id', $data)
                ->get();

            $balancedParties = [];

            // Step 2: Filter parties with balance
            foreach ($allParties as $party) {
                $hasBalance = false;
                foreach ($stringtable as $table_type) {
                    $transaction = DB::table("transaction_{$table_type}")
                        ->where(function ($query) use ($party) {
                            $query->where('dr_party', $party->srn)
                                ->orWhere('cr_party', $party->srn);
                        })
                        ->orderBy('srn', 'DESC')
                        ->first();

                    if ($transaction) {
                        $balance = 0;
                        if ($transaction->dr_party == $party->srn) {
                            $balance = $transaction->dr_party_balance;
                        } elseif ($transaction->cr_party == $party->srn) {
                            $balance = $transaction->cr_party_balance;
                        }

                        if ($balance != 0) {
                            $hasBalance = true;
                            break; // No need to check other tables
                        }
                    }
                }

                if ($hasBalance) {
                    $balancedParties[] = $party;
                }
            }

            $totalBalanced = count($balancedParties);

            // Step 3: Paginate the filtered list
            $paginatedParties = array_slice($balancedParties, $offset, $limit);

            if (empty($paginatedParties)) {
                return; // No message if no balanced parties to show
            }

            // Step 4: Generate message
            $finalMessage = "*Group Parties Balance (Page {$page}):*\n\n";

            foreach ($paginatedParties as $party) {
                $balanceMessage = "*{$party->party_name}* (Acc: `{$party->ac_number}`):\n";

                foreach ($stringtable as $table_type) {
                    $transaction = DB::table("transaction_{$table_type}")
                        ->where(function ($query) use ($party) {
                            $query->where('dr_party', $party->srn)
                                ->orWhere('cr_party', $party->srn);
                        })
                        ->orderBy('srn', 'DESC')
                        ->first();

                    if ($transaction) {
                        $balance = 0;
                        if ($transaction->dr_party == $party->srn) {
                            $balance = $transaction->dr_party_balance;
                        } elseif ($transaction->cr_party == $party->srn) {
                            $balance = $transaction->cr_party_balance;
                        }

                        if ($balance != 0) {
                            $balanceMessage .= "• *{$table_type}:* {$balance}\n";
                        }
                    }
                }

                $finalMessage .= $balanceMessage . "\n";
            }

            // Step 5: Pagination Buttons
            $inlineKeyboard = ['inline_keyboard' => []];
            $paginationButtons = [];

            if ($offset > 0) {
                $paginationButtons[] = [
                    'text' => '⬅️ Previous',
                    'callback_data' => "group_page:" . ($page - 1) . ":$data:" . ($bot_id ?? '')
                ];
            }

            if (($offset + $limit) < $totalBalanced) {
                $paginationButtons[] = [
                    'text' => 'Next ➡️',
                    'callback_data' => "group_page:" . ($page + 1) . ":$data:" . ($bot_id ?? '')
                ];
            }

            if (!empty($paginationButtons)) {
                $inlineKeyboard['inline_keyboard'][] = $paginationButtons;
            }

            $totalPages = ceil($totalBalanced / $limit);
            if ($page < $totalPages) {
                // If current page has more records, next page is page+1
                $pagination = $page + 1;
            } elseif ($page == $totalPages && $page > 1) {
                // Last page, go back to previous page if user clicks
                $pagination = $page - 1;
            } else {
                // Only one page
                $pagination = null;
            }

            // if ($communicationEnabled) {
            //     return [
            //         'message'  => $finalMessage,
            //         'keyboard' => $inlineKeyboard,
            //     ];
            // }
            $prevPage = $page > 1 ? $page - 1 : null;
            $nextPage = $page < $totalPages ? $page + 1 : null;

            if ($communicationEnabled) {
                $cleanMessage = str_replace(['*', '`'], '', $finalMessage);

                // return [
                //     'message'  => $cleanMessage,
                //     'keyboard' => $inlineKeyboard,
                //     'pagination' => $pagination,
                // ];

                return [
                    'message'    => $cleanMessage,
                    'keyboard'   => $inlineKeyboard,
                    // 'pagination' => $pagination,
                    'pagination' => [
                        'term'   => $cmd,
                        'page'   => $page,
                        'prev'   => $prevPage,
                        'next'   => $nextPage,
                        'bot_id' => $bot_id,
                    ],
                ];
            }

            // Step 6: Send final message
            $this->sendMessageToTelegram($chatId, $finalMessage, $inlineKeyboard, $bot_id);

            \Log::info("Group $data - Page $page: Total parties in group = " . count($allParties) . ", balanced = $totalBalanced, shown = " . count($paginatedParties));
        } catch (\Exception $e) {
            \Log::error('Error in getInfoByGroupSRN: ' . $e->getMessage());
        }
    }

    // public function getInfoByGroupSRN($data, $chatId, $page = 1, $bot_id = null)
    // {
    //     try {
    //         if (empty($data)) {
    //             $this->sendMessageToTelegram($chatId, "Invalid format. Use: gbal,123456", null, $bot_id);
    //             return;
    //         }

    //         $limit = 10;
    //         $offset = ($page - 1) * $limit;

    //         $group = DB::table('groups')
    //             ->where('id', $data)
    //             ->where(function ($query) {
    //                 $query->whereNotNull('chat_id')
    //                     ->orWhereNotNull('whatsapp_chat_id');
    //             })
    //             ->first();

    //         if (!$group) {
    //             $this->sendMessageToTelegram($chatId, "Group not found or not linked to Telegram/WhatsApp.", null, $bot_id);
    //             return;
    //         }

    //         $stringtable = config('global.transction_type_list');

    //         // Step 1: Get all parties under this group
    //         $allParties = DB::table('party')
    //             ->where('group_id', $data)
    //             ->get();

    //         $balancedParties = [];

    //         // Step 2: Filter parties with balance
    //         foreach ($allParties as $party) {
    //             $hasBalance = false;
    //             foreach ($stringtable as $table_type) {
    //                 $transaction = DB::table("transaction_{$table_type}")
    //                     ->where(function ($query) use ($party) {
    //                         $query->where('dr_party', $party->srn)
    //                             ->orWhere('cr_party', $party->srn);
    //                     })
    //                     ->orderBy('srn', 'DESC')
    //                     ->first();

    //                 if ($transaction) {
    //                     $balance = 0;
    //                     if ($transaction->dr_party == $party->srn) {
    //                         $balance = $transaction->dr_party_balance;
    //                     } elseif ($transaction->cr_party == $party->srn) {
    //                         $balance = $transaction->cr_party_balance;
    //                     }

    //                     if ($balance != 0) {
    //                         $hasBalance = true;
    //                         break; // No need to check other tables
    //                     }
    //                 }
    //             }

    //             if ($hasBalance) {
    //                 $balancedParties[] = $party;
    //             }
    //         }

    //         $totalBalanced = count($balancedParties);

    //         // Step 3: Paginate the filtered list
    //         $paginatedParties = array_slice($balancedParties, $offset, $limit);

    //         if (empty($paginatedParties)) {
    //             return; // No message if no balanced parties to show
    //         }

    //         // Step 4: Generate message
    //         $finalMessage = "*Group Parties Balance (Page {$page}):*\n\n";

    //         foreach ($paginatedParties as $party) {
    //             $balanceMessage = "*{$party->party_name}* (Acc: `{$party->ac_number}`):\n";

    //             foreach ($stringtable as $table_type) {
    //                 $transaction = DB::table("transaction_{$table_type}")
    //                     ->where(function ($query) use ($party) {
    //                         $query->where('dr_party', $party->srn)
    //                             ->orWhere('cr_party', $party->srn);
    //                     })
    //                     ->orderBy('srn', 'DESC')
    //                     ->first();

    //                 if ($transaction) {
    //                     $balance = 0;
    //                     if ($transaction->dr_party == $party->srn) {
    //                         $balance = $transaction->dr_party_balance;
    //                     } elseif ($transaction->cr_party == $party->srn) {
    //                         $balance = $transaction->cr_party_balance;
    //                     }

    //                     if ($balance != 0) {
    //                         $balanceMessage .= "• *{$table_type}:* {$balance}\n";
    //                     }
    //                 }
    //             }

    //             $finalMessage .= $balanceMessage . "\n";
    //         }

    //         // Step 5: Pagination Buttons
    //         $inlineKeyboard = ['inline_keyboard' => []];
    //         $paginationButtons = [];

    //         if ($offset > 0) {
    //             $paginationButtons[] = [
    //                 'text' => '⬅️ Previous',
    //                 'callback_data' => "group_page:" . ($page - 1) . ":$data:" . ($bot_id ?? '')
    //             ];
    //         }

    //         if (($offset + $limit) < $totalBalanced) {
    //             $paginationButtons[] = [
    //                 'text' => 'Next ➡️',
    //                 'callback_data' => "group_page:" . ($page + 1) . ":$data:" . ($bot_id ?? '')
    //             ];
    //         }

    //         if (!empty($paginationButtons)) {
    //             $inlineKeyboard['inline_keyboard'][] = $paginationButtons;
    //         }

    //         // Step 6: Send final message
    //         $this->sendMessageToTelegram($chatId, $finalMessage, $inlineKeyboard, $bot_id);

    //         \Log::info("Group $data - Page $page: Total parties in group = " . count($allParties) . ", balanced = $totalBalanced, shown = " . count($paginatedParties));
    //     } catch (\Exception $e) {
    //         \Log::error('Error in getInfoByGroupSRN: ' . $e->getMessage());
    //     }
    // }

    //for whatsapp command
    public function getGroupInfoBySRN($data, $from, $to, $error = null, $messageId = null, $instanceId = null)
    {
        // \Log::info('called in getGroupInfoBySRN');

        if (!empty($error)) {
            $this->whatsappService->sendMessage($from, $error, false, $from, null, $instanceId);
            return;
        }

        $group = DB::table('groups')
            ->where('id', $data)
            ->where(function ($query) {
                $query->whereNotNull('chat_id')
                    ->orWhereNotNull('whatsapp_chat_id');
            })
            ->first();

        if (!$group) {
            $this->whatsappService->sendMessage($to, "Group not found or not linked to Telegram/WhatsApp.", false, $from, null, $instanceId);
            return;
        }

        $stringtable = config('global.transction_type_list');
        $allParties = DB::table('party')
            ->where('group_id', $data)
            ->get();

        $message = "*Group Party Balance Report :-*";

        $hasAnyBalance = false;

        foreach ($allParties as $party) {
            $partyBalanceLines = [];

            foreach ($stringtable as $table_type) {
                $transaction = DB::table("transaction_{$table_type}")
                    ->where(function ($query) use ($party) {
                        $query->where('dr_party', $party->srn)
                            ->orWhere('cr_party', $party->srn);
                    })
                    ->orderBy('srn', 'DESC')
                    ->first();


                if ($transaction) {
                    $balance = 0;
                    if ($transaction->dr_party == $party->srn) {
                        $balance = $transaction->dr_party_balance;
                    } elseif ($transaction->cr_party == $party->srn) {
                        $balance = $transaction->cr_party_balance;
                    }

                    if ($balance != 0) {
                        $partyBalanceLines[] = "*{$table_type}:* {$balance}";
                    }
                }
            }

            if (!empty($partyBalanceLines)) {
                $hasAnyBalance = true;
                // $message .= "\n\n*Account:* {$party->ac_number}\n" . implode("\n", $partyBalanceLines);
                $message .= "\n\n*{$party->party_name} (Account No: {$party->ac_number}):*\n";
                $message .= implode("\n", $partyBalanceLines);
            }
        }

        if ($hasAnyBalance) {
            $this->whatsappService->sendMessage($to, $message, false, $from, null, $instanceId);
            if (!empty($messageId)) {
                $this->whatsappService->deleteWhatsappMessage($messageId);
            }
        }
    }

    public function getModulePage(Request $request)
    {
        $coreModules = [
            'dashboard' => 'Dashboard',
            'party_list' => 'Party',
            'group_list' => 'Group',
            'exchange_currency' => 'Exchange Currency',
            'report_list' => 'Report',
            'statement_list' => 'Statement',
            'all_statement_list' => 'All Currency Statement',
            'party_report' => 'Party Balance Report',
            'commission_transfer' => 'Commission Transfer',
            'statement_checkup' => 'Statement Checkup',
            'exchange_report' => 'Exchange Report',
            'cron' => 'Cron',
            'pending_transaction' => 'Pending transactions',
        ];

        $types = config('global.transction_type_list');

        $transactionModules = [];
        foreach ($types as $type) {
            $label = strtoupper($type);
            $transactionModules["transaction_$type"] = "Transaction $label";
        }

        $purchaseSalesModules = [];
        foreach ($types as $type) {
            // if (!in_array($type, ['inr', 'eur', 'gbp'])) {
            $purchaseSalesModules["purchase_$type"] = "Purchase " . strtoupper($type);
            $purchaseSalesModules["sales_$type"] = "Sales " . strtoupper($type);
            // }
        }

        $allModules = array_merge($coreModules, $transactionModules, $purchaseSalesModules);
        $userId = auth()->id();
        $enabledModules = config('visible_modules.enabled_modules', []);
        $enabled = $enabledModules[$userId] ?? [];
        $data['title'] = 'Module';

        return view('Admin.Master.select_module', compact('allModules', 'enabled'), $data);
    }


    public function saveModule(Request $request)
    {
        $selected = $request->input('modules', []);
        $userId = auth()->id();

        if (empty($selected)) {
            return redirect()->route('dashboard');
        }
        $configPath = config_path('visible_modules.php');
        $existingConfig = File::exists($configPath)
            ? include $configPath
            : [];

        // Fix: Ensure structure is valid
        if (!isset($existingConfig['enabled_modules']) || !is_array($existingConfig['enabled_modules'])) {
            $existingConfig['enabled_modules'] = [];
        }

        // Now safe to assign per-user
        $existingConfig['enabled_modules'][$userId] = $selected;

        // Generate new PHP config content
        $configContent = "<?php\n\nreturn " . var_export($existingConfig, true) . ";\n";

        // Write to config file
        file_put_contents($configPath, $configContent);

        // Clear config cache
        Artisan::call('config:clear');
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($configPath, true);
        } elseif (function_exists('opcache_reset')) {
            opcache_reset();
        }

        // Apply to current request in memory
        config(['visible_modules.enabled_modules' => $existingConfig['enabled_modules']]);

        // Redirect based on first selected module
        if (!empty($selected)) {
            $firstModule = $selected[0];

            if (Str::startsWith($firstModule, 'transaction_')) {
                $type = str_replace('transaction_', '', $firstModule);
                return redirect()->route('transaction', ['type' => $type]);
            }

            if (Str::contains($firstModule, '_')) {
                [$convertType, $currency] = explode('_', $firstModule, 2);

                if (in_array($convertType, ['purchase', 'sales'])) {
                    return redirect()->route('convert', ['convert_type' => $convertType, 'type' => $currency]);
                }
            }

            return redirect($firstModule)->with('success', 'Modules updated successfully.');
        }

        return redirect()->back()->with('success', 'Modules updated successfully.');
    }

    public function downloadCsv(Request $request)
    {
        $chatId = $request->query('chat_id');
        $groupId = $request->query('group_id');
        $sourceType = $request->query('source_type');


        $bothEndWithCUs = false;
        if ($chatId && $groupId) {
            $bothEndWithCUs = (str_ends_with($chatId, '@c.us') && str_ends_with($groupId, '@c.us'));
        }

        $messages = DB::table('webhook_data')
            ->select('full_name', 'message', 'receiver_message', 'group_name', 'file', 'created_at')
            ->when($sourceType === 'Telegram' && $chatId, function ($query) use ($chatId, $sourceType) {
                return $query->where('chat_id', $chatId);
            })
            ->where(function ($q) use ($chatId, $groupId, $bothEndWithCUs) {
                if ($groupId && str_ends_with($groupId, '@g.us')) {
                    $q->where('group_id', $groupId);
                } elseif ($bothEndWithCUs) {
                    $q->where(function ($q2) use ($chatId, $groupId) {
                        $q2->where('chat_id', $chatId)->where('group_id', $groupId);
                    })->orWhere(function ($q2) use ($chatId, $groupId) {
                        $q2->where('chat_id', $groupId)->where('group_id', $chatId);
                    });
                } elseif ($chatId) {
                    $q->where('chat_id', $chatId)->whereNull('group_id');
                }
            })
            ->orderBy('created_at')
            ->get();

        $firstMsg = $messages->first();
        $groupName = $firstMsg?->group_name;
        $filename = 'chat_messages.csv';

        if ($groupId && $groupName && str_ends_with($groupId, '@g.us')) {
            $safeGroupName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $groupName);
            $filename = "{$safeGroupName}.csv";
        } elseif ($bothEndWithCUs) {
            $filename = 'private_chat.csv';
        } elseif ($sourceType === 'Telegram' && $chatId && $groupName) {
            $safeGroupName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $groupName);
            $filename = "{$safeGroupName}.csv";
        }

        return Excel::download(new \App\Exports\ChatMessagesExport($messages), $filename);
    }

    public function downloadPdf(Request $request)
    {
        $chatId = $request->query('chat_id');
        $groupId = $request->query('group_id');
        $sourceType = $request->query('source_type');

        $bothEndWithCUs = false;
        if ($chatId && $groupId) {
            $bothEndWithCUs = (str_ends_with($chatId, '@c.us') && str_ends_with($groupId, '@c.us'));
        }

        $messages = DB::table('webhook_data')
            ->select('full_name', 'message', 'receiver_message', 'group_name',  'image', 'file', 'created_at')
            ->when($sourceType === 'Telegram' && $chatId, function ($query) use ($chatId) {
                return $query->where('chat_id', $chatId);
            })
            ->where(function ($q) use ($chatId, $groupId, $bothEndWithCUs) {
                if ($bothEndWithCUs) {
                    $q->where(function ($q2) use ($chatId, $groupId) {
                        $q2->where('chat_id', $chatId)->where('group_id', $groupId);
                    })->orWhere(function ($q2) use ($chatId, $groupId) {
                        $q2->where('chat_id', $groupId)->where('group_id', $chatId);
                    });
                } elseif ($groupId) {
                    $q->where('group_id', $groupId);
                } else {
                    $q->where('chat_id', $chatId)->whereNull('group_id');
                }
            })
            ->orderBy('created_at')
            ->get();

        if ($messages->isEmpty()) {
            return back()->with('error', 'No messages found.');
        }

        $firstMsg = $messages->first();
        $groupName = $firstMsg?->group_name;
        $fullName = $firstMsg?->full_name;

        $group_name = 'Chat';
        if ($groupId && $groupName && strtolower($groupName) !== 'private') {
            $group_name = 'Chat of Group ' . $groupName;
        } elseif (!empty($fullName)) {
            $group_name = 'Chat with ' . $fullName;
        }

        $htmlContent = view('Admin.Master.chat-messages', [
            'messages' => $messages,
            'forPdf' => true,
        ])->render();

        $pdfHtml = view('Admin.Master.chat-pdf-wrapper', [
            'html' => $htmlContent,
            'group_name' => $group_name,
            'forPdf' => true,
        ])->render();

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $groupName ?: $fullName ?: 'chat');

        $options = [
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled' => true,
            'enable_local_file_access' => true,
        ];

        return Pdf::loadHTML($pdfHtml)
            ->setOptions($options)
            ->setPaper('a4', 'portrait')
            ->download("{$safeName}.pdf");
    }

    // public function getAllWhatsAppAccounts(): array
    // {
    //     $envKeys = array_keys($_ENV + $_SERVER);
    //     $accounts = [];

    //     foreach ($envKeys as $key) {
    //         if (Str::startsWith($key, 'WHATSAPP_INSTANCE_ID')) {
    //             $instanceId = env($key);
    //             $suffix = Str::after($key, 'WHATSAPP_INSTANCE_ID');
    //             $label = env('WHATSAPP_ACCOUNT_LABEL' . $suffix, 'unknown_account');
    //             $accounts[$instanceId] = $label;
    //         }
    //     }

    //     return $accounts;
    // }

    public function getAllWhatsAppAccounts(): array
    {
        $whatsappConfigs = config('services.whatsapp');
        $accounts = [];

        foreach ($whatsappConfigs as $configSet) {
            foreach ($configSet as $key => $value) {
                if (Str::startsWith($key, 'instance_id_')) {
                    $suffix = Str::after($key, 'instance_id_');
                    $labelKey = 'label_' . $suffix;

                    $accounts[$value] = $configSet[$labelKey] ?? 'unknown_account';
                }
            }
        }

        return $accounts;
    }


    function getJidForInstance(string $instanceId, string $apiKey): ?string
    {
        $cacheKey = "instance_jid_{$instanceId}";

        return \Cache::rememberForever($cacheKey, function () use ($instanceId, $apiKey) {
            //\Log::info("JID not found in cache. Fetching from API for instance {$instanceId}.");
            $url = "https://waapi.app/api/v1/instances/{$instanceId}/client/me";
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
            ])->get($url);

            if ($response->successful()) {
                return $response->json('me.data.contactId');
            }

            //\Log::error("Could not fetch JID for instance {$instanceId}.");
            return null;
        });
    }

    protected function handleMessageRevoked(?string $messageId, ?string $chatId, ?bool $fromMe)
    {
        // This is the "event method" that gets called.
        // You specifically stated you *don't* want to update the DB status here,
        // just log or perform other non-DB-updating actions.
        //\Log::info("Custom event method 'handleMessageRevoked' called!", [
        //  'message_id' => $messageId,
        //  'chat_id' => $chatId,
        //  'from_me' => $fromMe,
        // ]);


        //\Log::info("Finished executing custom logic for revoked message ID: {$messageId}.");
    }

    public function saveNote(Request $request)
    {
        $request->validate([
            'notes' => 'sometimes|required|max:1000000'
        ]);

        $type = $request->type;
        $srn = $request->srn;
        $newNote = $request->notes;

        $existingNote = DB::table("transaction_$type")
            ->where('srn', $srn)
            ->value('long_note');
        $timestampedNote = $newNote . ' [' . date('Y-m-d H:i:s') . ']';

        if (!empty($newNote) && trim($newNote) !== '') {

            if ($existingNote && trim($existingNote) !== '') {
                $updatedNotes = $existingNote . ', ' . $timestampedNote;
            } else {
                $updatedNotes = $timestampedNote;
            }

            DB::table("transaction_$type")
                ->where('srn', $srn)
                ->update(['long_note' => $updatedNotes]);
        }

        return response()->json(['status' => 'success']);
    }

    public function uploadDocument(Request $request)
    {
        $request->validate([
            'attachment' => 'required|max:10240',
            'attachment_name' => 'required'
        ]);

        $type = $request->type;
        $srn = $request->srn;

        $drParty = DB::table("transaction_$type")
            ->where('srn', $srn)
            ->Select('dr_party', 'cr_party')
            ->first();

        if (!$drParty) {
            return response()->json(['status' => 'error', 'message' => 'Transaction not found'], 404);
        }

        $party = DB::table('party as p')
            ->where('p.srn', $drParty->dr_party)
            ->first();

        $file = $request->file('attachment');

        $extension = strtolower($file->getClientOriginalExtension());
        $ac_number = $party->ac_number ?? '0';
        $attachment_name = str_replace(' ', '_', $request->attachment_name);

        $newFileName = "{$ac_number}_{$srn}_{$type}_{$attachment_name}.{$extension}";

        $folderType = 'transaction';

        $filePath = $folderType . '/' . $newFileName;

        $fileUrl = Storage::disk('s3')->putFileAs($folderType, $file, $newFileName, 'private');

        DB::table("transaction_$type")
            ->where('srn', $srn)
            ->update([
                'attachment' => $filePath,
            ]);

        $dr_chatId = DB::table('party')->where('srn', $drParty->dr_party)->value('chat_id');
        $cr_chatId = DB::table('party')->where('srn', $drParty->cr_party)->value('chat_id');
        $drwp_chatId = DB::table('party')->where('srn', $drParty->dr_party)->value('whatsapp_chat_id');
        $crwp_chatId = DB::table('party')->where('srn', $drParty->cr_party)->value('whatsapp_chat_id');

        // if (env('TELEGRAM_ENABLED') == 1) {
        if (config('services.messaging.telegram.enabled')) {
            $this->sendMessageToTelegram($dr_chatId, 'New Attachment', null, 'bot_1', $fileUrl);
            $this->sendMessageToTelegram($cr_chatId, 'New Attachment', null, 'bot_1', $fileUrl);
        }

        $drInstanceId = $this->getDynamicInstanceId($drwp_chatId);
        $crInstanceId = $this->getDynamicInstanceId($crwp_chatId);

        // if (env('WHATSAPP_ENABLED') == 1) {
        if (config('services.messaging.whatsapp.enabled')) {
            $this->whatsappService->sendMessage($drwp_chatId,  "New Attachment:", false, $drwp_chatId, null, $drInstanceId);
            if ($request->file('attachment')) {
                $this->whatsappService->sendFile($drwp_chatId, $fileUrl, $newFileName, 'Attachment', $drInstanceId);
            }
            $this->whatsappService->sendMessage($crwp_chatId, "New Attachment:", false, $crwp_chatId, null, $crInstanceId);
            if ($request->file('attachment')) {
                $this->whatsappService->sendFile($crwp_chatId, $fileUrl, $newFileName, 'Attachment', $crInstanceId);
            }
        }

        return response()->json(['status' => 'success']);
    }

    public function viewAttachment($encryptedId, $type)
    {
        try {
            $srn = Crypt::decrypt($encryptedId);

            $transaction = DB::table("transaction_$type")
                ->where('srn', $srn)
                ->first();

            if (!$transaction || !$transaction->attachment) {
                abort(404, 'Attachment not found');
            }

            $filePath = $transaction->attachment;

            if (!Storage::disk('s3')->exists($filePath)) {
                abort(404, 'File not found in S3 bucket');
            }

            $stream = Storage::disk('s3')->readStream($filePath);

            return new StreamedResponse(function () use ($stream) {
                fpassthru($stream);
            }, 200, [
                'Content-Type' => Storage::disk('s3')->mimeType($filePath),
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"',
            ]);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            abort(404);
        }
    }
    public function getLinkedTransaction(Request $request)
    {
        $p_tran_id = $request->srn;
        // $id = $request->p_tran_id;

        $linkedTransaction = DB::table('pending_transactions as p')
            ->leftJoin('party as pd', 'pd.srn', '=', 'p.dr_party')
            ->leftJoin('party as pc', 'pc.srn', '=', 'p.cr_party')
            ->select(
                'p.id as srn',
                'pd.party_name as dr_party',
                'pc.party_name as cr_party',
                'p.tr_amount as amount',
                'p.note',
                'p.long_note',
                'p.currency',
                'p.dr_party as dr_party_id',
                'p.cr_party as cr_party_id',
            )
            ->where('p.p_tran_id', $p_tran_id)
            ->first();


        if ($linkedTransaction) {
            // Calculate balances
            $currencyParts = explode('-', $linkedTransaction->currency);
            $currency = strtolower(trim($currencyParts[1] ?? $currencyParts[0]));
            $transactionTable = "transaction_{$currency}";

            $lastDr = DB::table($transactionTable)
                ->where(function ($q) use ($linkedTransaction) {
                    $q->where('dr_party', $linkedTransaction->dr_party_id)
                        ->orWhere('cr_party', $linkedTransaction->dr_party_id);
                })
                ->orderByDesc('srn')
                ->first();

            $linkedTransaction->dr_party_balance = $lastDr
                ? ($lastDr->dr_party == $linkedTransaction->dr_party_id
                    ? $lastDr->dr_party_balance - $linkedTransaction->amount
                    : $lastDr->cr_party_balance - $linkedTransaction->amount)
                : (0 - $linkedTransaction->amount);

            $lastCr = DB::table($transactionTable)
                ->where(function ($q) use ($linkedTransaction) {
                    $q->where('dr_party', $linkedTransaction->cr_party_id)
                        ->orWhere('cr_party', $linkedTransaction->cr_party_id);
                })
                ->orderByDesc('srn')
                ->first();

            $linkedTransaction->cr_party_balance = $lastCr
                ? ($lastCr->cr_party == $linkedTransaction->cr_party_id
                    ? $lastCr->cr_party_balance + $linkedTransaction->amount
                    : $lastCr->dr_party_balance + $linkedTransaction->amount)
                : $linkedTransaction->amount;
        }

        return response()->json($linkedTransaction);
    }


    public function pending_transaction(Request $request)
    {
        $user = Auth::user();
        if ($request->ajax()) {
            $status = $request->get('status', 'pending');
            // Fetch all records from pending_transactions table
            $pendingData = DB::table('pending_transactions as p')
                ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
                ->leftJoin('party as pd', 'pd.srn', '=', 'p.dr_party')
                ->leftJoin('party as pc', 'pc.srn', '=', 'p.cr_party')
                ->select(
                    'p.id as srn',
                    'p.timest',
                    'p.currency as currency',
                    'pd.party_name as dr_party',
                    'pc.party_name as cr_party',
                    'u.user_name',
                    'p.tr_amount as amount',
                    'p.note',
                    'p.long_note',
                    'p.status',
                    'p_tran_id',
                    'p.user_id',
                    'u.type',
                    'u.user_name',
                    'p.dr_party as dr_party_id',
                    'p.cr_party as cr_party_id'
                )
                ->where('p.status', '=', $status)
                // ->orderBy('p.id', 'desc')
                ->orderByDesc('p.id')
                ->get();

            if ($status === 'pending') {
                $pendingAsc = $pendingData->sortBy('srn')->values();
                $calculated = collect();
                $startingBalance = [];
                $runningBalance = [];

                foreach ($pendingAsc as $row) {
                    // Log::info("----------------------------------------------------");
                    // Log::info("Processing SRN: {$row->srn}, Currency: {$row->currency}, p_tran_id: {$row->p_tran_id}");

                    $currencyParts = explode('-', $row->currency);

                    if (count($currencyParts) == 1) {
                        $currency = strtolower(trim($currencyParts[0]));
                        // Log::info("Single currency : {$currency}");
                    } else {
                        if (!empty($row->p_tran_id)) {
                            $currency = strtolower(trim($currencyParts[1]));
                            // Log::info("Child currency: {$currency}");
                        } else {
                            $currency = strtolower(trim($currencyParts[0]));
                            // Log::info("Parent currency: {$currency}");
                        }
                    }

                    $transactionTable = "transaction_{$currency}";
                    // Log::info("Using transaction table: {$transactionTable}");

                    // CREATE UNIQUE KEYS: party_id + currency
                    $drKey = $row->dr_party_id . '_' . $currency;
                    $crKey = $row->cr_party_id . '_' . $currency;

                    // ---- GET starting balance for DR party + currency ----
                    if (!isset($startingBalance[$drKey])) {
                        $lastDr = DB::table($transactionTable)
                            ->where(function ($q) use ($row) {
                                $q->where('dr_party', $row->dr_party_id)
                                    ->orWhere('cr_party', $row->dr_party_id);
                            })
                            ->orderByDesc('srn')
                            ->first();

                        $startingBalance[$drKey] = $lastDr
                            ? ($lastDr->dr_party == $row->dr_party_id ? $lastDr->dr_party_balance : $lastDr->cr_party_balance)
                            : 0;
                        // Log::info("Starting DR balance for Party {$row->dr_party_id} ({$currency}): " . $startingBalance[$drKey]);
                    }

                    // ---- GET starting balance for CR party + currency ----
                    if (!isset($startingBalance[$crKey])) {
                        $lastCr = DB::table($transactionTable)
                            ->where(function ($q) use ($row) {
                                $q->where('dr_party', $row->cr_party_id)
                                    ->orWhere('cr_party', $row->cr_party_id);
                            })
                            ->orderByDesc('srn')
                            ->first();

                        $startingBalance[$crKey] = $lastCr
                            ? ($lastCr->cr_party == $row->cr_party_id ? $lastCr->cr_party_balance : $lastCr->dr_party_balance)
                            : 0;
                        // Log::info("Starting CR balance for Party {$row->cr_party_id} ({$currency}): " . $startingBalance[$crKey]);
                    }

                    // ---- SET RUNNING BALANCE ----
                    if (!isset($runningBalance[$drKey])) {
                        $runningBalance[$drKey] = $startingBalance[$drKey];
                    }
                    if (!isset($runningBalance[$crKey])) {
                        $runningBalance[$crKey] = $startingBalance[$crKey];
                    }

                    // Log::info("Before transaction DR running: {$runningBalance[$drKey]}");
                    // Log::info("Before transaction CR running: {$runningBalance[$crKey]}");

                    // ---- APPLY DEBIT / CREDIT ----
                    $runningBalance[$drKey] -= $row->amount;
                    $row->dr_party_balance = $runningBalance[$drKey];

                    $runningBalance[$crKey] += $row->amount;
                    $row->cr_party_balance = $runningBalance[$crKey];

                    // Log::info("Transaction Amount: {$row->amount}");
                    // Log::info("After transaction DR balance: {$row->dr_party_balance}");
                    // Log::info("After transaction CR balance: {$row->cr_party_balance}");

                    $row->description = $row->note;
                    $calculated->push($row);
                }

                $pendingData = $calculated->sortByDesc('srn')->values();
            }


            $referencedIds = $pendingData->pluck('p_tran_id')->filter()->all();
            // $pendingData = $calculated->sortByDesc('id')->values();
            return Datatables::of($pendingData)
                ->filter(function ($instance) use ($request) {

                    if ($request->has('search') && !empty($request->search['value'])) {

                        $search = strtolower($request->search['value']);

                        $instance->collection = $instance->collection->filter(function ($row) use ($search) {

                            $r = (array) $row;

                            // Format date for searching
                            $formattedDate = date("d-m-Y H:i", strtotime($r['timest']));

                            return str_contains(strtolower((string)$r['srn']), $search)
                                || str_contains(strtolower($formattedDate), $search)
                                || str_contains(strtolower($r['currency']), $search)
                                || str_contains(strtolower($r['dr_party']), $search)
                                || str_contains(strtolower($r['cr_party']), $search)
                                || str_contains(strtolower($r['user_name']), $search)
                                || str_contains(strtolower((string)$r['amount']), $search)
                                || str_contains(strtolower($r['note']), $search);
                        });
                    }
                })

                ->addIndexColumn()
                ->addColumn('timest', function ($row) {
                    return date("d-m-Y H:i", strtotime($row->timest));
                })
                ->editColumn('currency', function ($row) {
                    $currency = strtoupper($row->currency);

                    // Define a set of reusable background colors (Bootstrap or custom)
                    $bgColors = [
                        'badge badge-primary',
                        'badge badge-secondary',
                        'badge badge-success',
                        'badge badge-danger',
                        'badge badge-warning',
                        'badge badge-info',
                        // 'badge badge-light',
                        'badge badge-dark',
                    ];

                    // Assign color by currency hash (loops if > 7)
                    $index = crc32($currency) % count($bgColors);
                    $colorClass = $bgColors[$index];

                    // Return the badge HTML
                    return '<span class="badge ' . $colorClass . ' px-2 py-1" style="font-size: 15px;">'
                        . $currency .
                        '</span>';
                })
                // ->addColumn('status_action', function ($row) use ($status, $user) {
                //     if ($status !== 'pending') return ''; // hide dropdown for reject/success

                //     if (!empty($row->p_tran_id)) {
                //         return '';
                //     }

                //     if ($row->user_id !== $user->id && $user->type != 1) {
                //         return '-';
                //     }

                //     // Build dropdown options
                //     $options = '
                //     <option value="pending" ' . ($row->status == 'pending' ? 'selected' : '') . '>Pending</option>';

                //     // Only show "Success" if user_type == 1
                //     if ($row->type == 1 || $user->type == 1) {
                //         $options .= '<option value="success">Success</option>';
                //     }

                //     $options .= '<option value="reject">Reject</option>';

                //     // Return final dropdown HTML
                //     return '
                //     <select class="form-control form-control-sm status-dropdown"
                //         data-currency="' . $row->currency . '"
                //         data-srn="' . $row->srn . '">
                //         ' . $options . '
                //     </select>';
                // })
                ->addColumn('status_action', function ($row) use ($status, $user) {
                    if ($status !== 'pending') return ''; // hide buttons for reject/success

                    if (!empty($row->p_tran_id)) {
                        return '';
                    }

                    if ($row->user_id !== $user->id && $user->type != 1) {
                        return '-';
                    }

                    // Build action buttons
                    $buttons = '';

                    // Only show "Approve" button if user_type == 1
                    if ($row->type == 1 || $user->type == 1) {
                        $buttons .= '<button class="btn btn-success btn-sm status-btn me-1" 
                        data-currency="' . $row->currency . '" 
                        data-srn="' . $row->srn . '" 
                        data-status="success" 
                        title="Approve">
                        <i class="fas fa-check"></i>
                    </button>';
                    }

                    // Reject button (always show)
                    $buttons .= '<button class="btn btn-danger btn-sm status-btn ml-1" 
                    data-currency="' . $row->currency . '" 
                    data-srn="' . $row->srn . '" 
                    data-status="reject" 
                    title="Reject">
                    <i class="fas fa-times"></i>
                </button>';

                    return $buttons;
                })


                ->addColumn('rowClass', function ($row) use ($referencedIds) {
                    // Only mark the parent row (referenced by any p_tran_id)
                    if (in_array($row->srn, $referencedIds)) {
                        return 'child-linked';
                    }

                    // Otherwise, normal row
                    return 'parent-linked';
                })


                ->rawColumns(['status_action', 'currency', 'rowClass'])
                ->make(true);
        }

        $data['title'] = 'Pending Transaction';
        $data['user_type'] = $user->type;
        return view('Admin.Master.pending_transaction', $data);
    }

    public function update_status(Request $request)
    {
        // \Log::info("callee dhere");
        $currency = strtolower($request->currency);
        $srn = $request->srn;
        $status = $request->status;
        $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);

        // Fetch record using model
        $pending = PendingTransaction::find($srn);

        if (!$pending) {
            return response()->json(['success' => false, 'message' => 'Pending transaction not found']);
        }

        //  Update status always
        $pending->status = $status;
        $pending->save();

        $linked = PendingTransaction::where('p_tran_id', $pending->id)->first();

        if ($linked) {
            $linked->status = $status;
            $linked->save();

            //for exchange currency
            if ($linked->status == "success") {

                if ($pending->tran_type === 'exchange') {
                    $msg = $this->finalizeExchange($pending, $linked);
                } elseif (in_array($pending->tran_type, ['purchase', 'sales'])) {
                    $msg = $this->finalizePurchase($pending, $linked);
                } else {
                    $msg = [
                        'st' => 'success',
                        'msg' => 'Transaction updated successfully'
                    ];
                }
                return response()->json([
                    'success' => $msg['st'] === 'success',
                    'message' => $msg['msg'],
                ]);
            }
        }

        // If not success → stop here
        if ($status !== 'success') {
            return response()->json([
                'success' => true,
                'message' => 'Transaction status updated',
            ]);
        }

        // Check that currency table exists
        $table = "transaction_{$currency}";
        if (!Schema::hasTable($table)) {
            return response()->json(['success' => false, 'message' => "Transaction table for {$currency} does not exist"]);
        }

        //  Find previous balances
        $lastDr = DB::table($table)
            ->where(function ($q) use ($pending) {
                $q->where('dr_party', $pending->dr_party)
                    ->orWhere('cr_party', $pending->dr_party);
            })
            ->orderByDesc('srn')
            ->first();

        $lastCr = DB::table($table)
            ->where(function ($q) use ($pending) {
                $q->where('dr_party', $pending->cr_party)
                    ->orWhere('cr_party', $pending->cr_party);
            })
            ->orderByDesc('srn')
            ->first();

        $drBalance = $lastDr
            ? ($lastDr->dr_party == $pending->dr_party ? $lastDr->dr_party_balance : $lastDr->cr_party_balance)
            : 0;

        $crBalance = $lastCr
            ? ($lastCr->cr_party == $pending->cr_party ? $lastCr->cr_party_balance : $lastCr->dr_party_balance)
            : 0;

        // Prepare data for insert
        $data = [
            'user_id'           => $pending->user_id,
            'dr_party'          => $pending->dr_party,
            'cr_party'          => $pending->cr_party,
            'amount'            => $pending->tr_amount,
            'note'              => $pending->note,
            'long_note'         => $pending->long_note,
            'attachment'        => $pending->attachment,
            'timest'            => now(),
            'dr_party_balance'  => $drBalance - $pending->tr_amount,
            'cr_party_balance'  => $crBalance + $pending->tr_amount,
        ];
        // Insert into currency transaction table
        $insertID =  DB::table($table)->insert($data);

        $drwp_chatId = DB::table('party')->where('srn', $pending->dr_party)->value('whatsapp_chat_id');
        $crwp_chatId = DB::table('party')->where('srn', $pending->cr_party)->value('whatsapp_chat_id');
        $srn = "{$currency}_{$insertID}";
        $date  = date('d-m-Y');
        $responseMessage =
            "Date: *$date*\n" .
            "Type: *$currency*\n";

        if (!empty($srn)) {
            $responseMessage .= "Srn: *$srn*\n";
        }
        $excludeAttachment = $pending->include_attachment ?? 0;
        $fileUrl = null;
        $customFileName = basename($pending->attachment) ?? 'attachment.file';

        // If attachment exists in S3, create temporary download link
        if ($pending->attachment) {
            $fileUrl = Storage::disk('s3')->temporaryUrl($pending->attachment, now()->addMinutes(10));
        }

        // \Log::info('Generated S3 temporary URL:', [
        //     'file_path' => $pending->attachment,
        //     'file_url'  => $fileUrl,
        //     'include_attachment' => $pending->include_attachment,
        // ]);

        $dr_chatData = DB::table('party')->where('srn', $pending->dr_party)->first();
        $cr_chatData = DB::table('party')->where('srn', $pending->cr_party)->first();
        $dr_chatId = $dr_chatData->chat_id;
        $cr_chatId = $cr_chatData->chat_id;
        $dr_accNo = $dr_chatData->ac_number;
        $cr_accNo = $cr_chatData->ac_number;

        $responseMessage .=
            "Debit Party: *$dr_accNo*\n" .
            "Credit Party: *$cr_accNo*\n" .
            "Amount: *$pending->tr_amount*\n" .
            "Description: *$pending->note*\n";
        // "Note: *$req->note*";

        if (config('services.messaging.telegram.enabled')) {
            if ($excludeAttachment == 1) {
                if ($communicationEnabled) {
                    $entries = [
                        [
                            'chat_id'    => (string) $dr_chatId,
                            'message'    => "Debit Notification:\n" . $responseMessage,
                            'attachment' => $pending->attachment,
                            'type'       => 1,
                            'created_at' =>  now(),
                            'updated_at' =>  now(),
                        ],
                        [
                            'chat_id'    => (string) $cr_chatId,
                            'message'    => "Credit Notification:\n" . $responseMessage,
                            'attachment' => $pending->attachment,
                            'created_at' =>  now(),
                            'type'       => 1,
                            'updated_at' =>  now(),
                        ],
                    ];
                    // \Log::info("Telegram entries to insert:", $entries);

                    DB::table('book_telegram_webhook_data')->insert($entries);
                } else {
                    $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
                    $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1', $fileUrl);
                }
            } else {
                if ($communicationEnabled) {
                    $entries = [
                        [
                            'chat_id'    => (string) $dr_chatId,
                            'message'    => "Debit Notification:\n" . $responseMessage,
                            'type'       => 2,
                            'created_at' =>  now(),
                            'updated_at' =>  now(),
                        ],
                        [
                            'chat_id'    => (string) $cr_chatId,
                            'message'    => "Credit Notification:\n" . $responseMessage,
                            'type'       => 2,
                            'created_at' =>  now(),
                            'updated_at' =>  now(),
                        ],
                    ];
                    // \Log::info("Telegram entries to insert:", $entries);

                    DB::table('book_telegram_webhook_data')->insert($entries);
                } else {
                    $this->sendMessageToTelegram($dr_chatId, "Debit Notification:\n" . $responseMessage, null, 'bot_1');
                    $this->sendMessageToTelegram($cr_chatId, "Credit Notification:\n" . $responseMessage, null, 'bot_1');
                }
            }
        }

        // if (env('TELEGRAM_ENABLED') == 1) {

        // }

        // if (env('WHATSAPP_ENABLED') == 1) {
        if (config('services.messaging.whatsapp.enabled')) {
            $drInstanceId = $this->getDynamicInstanceId($drwp_chatId);
            $crInstanceId = $this->getDynamicInstanceId($crwp_chatId);

            $this->whatsappService->sendMessage(
                $drwp_chatId,
                "Debit Notification:\n" . $responseMessage,
                false,
                $drwp_chatId,
                null,
                $drInstanceId
            );
            if ($excludeAttachment == 1 && $fileUrl) {
                // \Log::info("Sending file to DR party", [
                //     'chat_id' => $drwp_chatId,
                //     'file_url' => $fileUrl,
                //     'file_name' => $customFileName,
                //     'instance_id' => $drInstanceId
                // ]);
                $this->whatsappService->sendFile($drwp_chatId, $fileUrl, $customFileName, 'Attachment', $drInstanceId);
                // \Log::info("File send attempted to DR party");
            }

            $this->whatsappService->sendMessage(
                $crwp_chatId,
                "Credit Notification:\n" . $responseMessage,
                false,
                $crwp_chatId,
                null,
                $crInstanceId,
            );
            if ($excludeAttachment == 1 && $fileUrl) {
                $this->whatsappService->sendFile($crwp_chatId, $fileUrl, $customFileName, 'Attachment', $crInstanceId);
            }
        }

        // Optional: delete from pending table
        // $pending->delete();

        return response()->json([
            'success' => true,
            'message' => "Transaction marked as success and moved to {$table}.",
        ]);
    }

    public function finalizeExchange(PendingTransaction $pending, PendingTransaction $linked)
    {
        try {
            // \Log::info("2nd caa");
            $communicationEnabled = (bool) config('services.messaging.telegram.communication_enable', false);
            $user = User::where('id', $pending->user_id)->first();
            $get_exch = $this->utils->getExchParty($user->user_name);
            if (!empty($get_exch)) {
                $f_currency = $pending->currency;

                // Split into from_currency and to_currency
                [$from_currency, $to_currency] = explode('-', strtoupper($f_currency));

                // Build table names
                $table = "transaction_" . strtolower($from_currency);
                $to_table   = "transaction_" . strtolower($to_currency);

                $result = $this->utils->getPartyData($table, $pending->dr_party);

                if (empty($result)) {
                    $party_bal = 0;
                } else if ($result->dr_party == $pending->dr_party) {
                    $party_bal = $result->dr_party_balance;
                } else if ($result->cr_party == $pending->dr_party) {
                    $party_bal = $result->cr_party_balance;
                } else {
                    $party_bal = 0;
                }

                $ExchSrn = $get_exch[0]->srn;

                $exch_party = $this->utils->getPartyData($table, $ExchSrn);

                if (empty($exch_party)) {
                    $exchparty_bal = 0;
                } else if ($exch_party->dr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->dr_party_balance;
                } else if ($exch_party->cr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->cr_party_balance;
                } else {
                    $exchparty_bal = 0;
                }

                $exch_remain_bal = $exchparty_bal + round($pending->tr_amount);
                $remain_bal = $party_bal - round($pending->tr_amount);

                $insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => $pending->user_id,
                    'dr_party' => $pending->dr_party,
                    'cr_party' => $ExchSrn,
                    'amount' => $pending->tr_amount,
                    'note' =>  $pending->note,
                    'dr_party_balance' => $remain_bal,
                    'cr_party_balance' => $exch_remain_bal,
                    'info' => $pending->info,
                    'actual_rate' => $pending->actual_rate,
                    'map' => $pending->map,
                );

                $to_result = $this->utils->getPartyData($to_table, $pending->dr_party);

                if (empty($to_result)) {
                    $toparty_bal = 0;
                } else if ($to_result->dr_party == $pending->dr_party) {
                    $toparty_bal = $to_result->dr_party_balance;
                } else if ($to_result->cr_party == $pending->dr_party) {
                    $toparty_bal = $to_result->cr_party_balance;
                } else {
                    $toparty_bal = 0;
                }

                $toexch_result = $this->utils->getPartyData($to_table, $ExchSrn);

                if (empty($toexch_result)) {
                    $toexchparty_bal = 0;
                } else if ($toexch_result->dr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->dr_party_balance;
                } else if ($toexch_result->cr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->cr_party_balance;
                } else {
                    $toexchparty_bal = 0;
                }

                $toexch_remain_bal = ($toexchparty_bal - (round($linked->tr_amount)));
                $to_remain_bal = ($toparty_bal + (round($linked->tr_amount)));

                $to_insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => $linked->user_id,
                    'cr_party' => $pending->dr_party,
                    'dr_party' => $ExchSrn,
                    'amount' => $linked->tr_amount,
                    'note' => $linked->note,
                    'dr_party_balance' => $toexch_remain_bal,
                    'cr_party_balance' => $to_remain_bal,
                    'info' => $linked->info,
                    'actual_rate' => $linked->actual_rate,
                    'map' => $linked->map,
                );
                // \Log::info("3nd caa");

                if (!empty($insert_data && $to_insert_data)) {
                    $from_insert = DB::table($table)->insertGetId($insert_data);
                    $to_insert = DB::table($to_table)->insertGetId($to_insert_data);

                    $builder = DB::table("party");
                    $builder->where('srn', $pending->dr_party);
                    $party_name = $builder->first();

                    $rate_amount = 0;
                    if (preg_match('/x\s*([\d.]+)/i', $pending->note, $matches)) {
                        $rate_amount = $matches[1];
                    }

                    $receipt = array(
                        'from_srn' => (strtoupper($from_currency) . '_' . strval($from_insert)),
                        'to_srn' => (strtoupper($to_currency) . '_' . strval($to_insert)),
                        'date' => date('d-m-Y'),
                        'party' => $party_name->party_name,
                        'from_amount' => $pending->tr_amount,
                        'amount' => $linked->tr_amount,
                        'note' => "exch " . $from_currency . "_" . $to_currency . " " . $pending->tr_amount . " x " . $rate_amount . " = " . $linked->tr_amount . " (" . $pending->actual_rate . ")",
                        'user' => Auth::User()->user_name,
                    );
                    // \Log::info("4nd caa");

                    if ($from_insert && $to_insert) {
                        $chatId = DB::table('party')->where('srn', $pending->dr_party)->value('chat_id');
                        $bookName = config('services.general.book_name');
                        $message = "*Sell {$from_currency} & Buy {$to_currency} : $bookName
Srn: {$receipt['from_srn']}   {$receipt['date']}
Party: {$receipt['party']}  Amount = {$receipt['from_amount']}
Notes: {$receipt['note']}
User: {$receipt['user']}

Sell {$to_currency} & Buy {$from_currency} : $bookName
Srn: {$receipt['to_srn']}   {$receipt['date']}
Party: {$receipt['party']}  Amount = {$receipt['amount']}
Notes: {$receipt['note']}
User: {$receipt['user']} *";

                        if (config('services.messaging.telegram.enabled')) {
                            if ($communicationEnabled) {
                                DB::table('book_telegram_webhook_data')->insert([
                                    'chat_id'    => $chatId,
                                    'message'    => $message,
                                    'type'       => 2,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            } else {
                                // \Log::info(">>> Triggering Telegram Send", [
                                //     'chat_id'  => $chatId,
                                //     'message'  => $message,
                                // ]);

                                $this->sendMessageToTelegram($chatId, $message);
                            }
                        }
                        $msg = array("st" => "success", "msg" => $receipt);
                    }
                } else {
                    $msg = array("st" => "failed", "msg" => "Failed");
                }
            } else {
                $msg = array("st" => "exch", "msg" => "Please Insert exchange party and it's name should be EXCH_" . Auth::User()->user_name);
            }
        } catch (\Throwable $e) {
            \Log::error('FinalizeExchange Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $msg = array("st" => "error", "msg" => "Error occurred while finalizing exchange.");
        }

        return $msg;
    }

    public function finalizePurchase(PendingTransaction $pending, PendingTransaction $linked)
    {
        try {
            $user = User::where('id', $pending->user_id)->first();
            $get_exch = $this->utils->getExchParty($user->user_name);
            if (!empty($get_exch)) {
                $f_currency = $pending->currency;

                // Split into from_currency and to_currency
                [$from_currency, $to_currency] = explode('-', strtoupper($f_currency));

                // Build table names
                $table = "transaction_" . strtolower($from_currency);
                $to_table   = "transaction_" . strtolower($to_currency);

                $result = $this->utils->getPartyData($table, $pending->dr_party);

                if (empty($result)) {
                    $party_bal = 0;
                } else if ($result->dr_party == $pending->dr_party) {
                    $party_bal = $result->dr_party_balance;
                } else if ($result->cr_party == $pending->dr_party) {
                    $party_bal = $result->cr_party_balance;
                } else {
                    $party_bal = 0;
                }

                $ExchSrn = $get_exch[0]->srn;

                $exch_party = $this->utils->getPartyData($table, $ExchSrn);

                if (empty($exch_party)) {
                    $exchparty_bal = 0;
                } else if ($exch_party->dr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->dr_party_balance;
                } else if ($exch_party->cr_party == $ExchSrn) {
                    $exchparty_bal = $exch_party->cr_party_balance;
                } else {
                    $exchparty_bal = 0;
                }


                $exch_remain_bal = ($exchparty_bal + $pending->tr_amount);
                $remain_bal = ($party_bal - $pending->tr_amount);

                $insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => $pending->user_id,
                    'dr_party' => $pending->dr_party,
                    'cr_party' => $ExchSrn,
                    'amount' => $pending->tr_amount,
                    'note' =>  $pending->note,
                    'dr_party_balance' => $remain_bal,
                    'cr_party_balance' => $exch_remain_bal,
                    'info' => $pending->info,
                    'actual_rate' => $pending->actual_rate,
                    'map' => $pending->map,
                );

                $to_result = $this->utils->getPartyData($to_table, $pending->dr_party);

                if (empty($to_result)) {
                    $toparty_bal = 0;
                } else if ($to_result->dr_party == $pending->dr_party) {
                    $toparty_bal = $to_result->dr_party_balance;
                } else if ($to_result->cr_party == $pending->dr_party) {
                    $toparty_bal = $to_result->cr_party_balance;
                } else {
                    $toparty_bal = 0;
                }

                $toexch_result = $this->utils->getPartyData($to_table, $ExchSrn);

                if (empty($toexch_result)) {
                    $toexchparty_bal = 0;
                } else if ($toexch_result->dr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->dr_party_balance;
                } else if ($toexch_result->cr_party == $ExchSrn) {
                    $toexchparty_bal = $toexch_result->cr_party_balance;
                } else {
                    $toexchparty_bal = 0;
                }

                $to_remain_bal = ($toparty_bal + (round($linked->tr_amount)));
                $toexch_remain_bal = ($toexchparty_bal - (round($linked->tr_amount)));

                $to_insert_data = array(
                    'timest' => date('Y-m-d H:i:s'),
                    'user_id' => $linked->user_id,
                    'cr_party' => $pending->dr_party,
                    'dr_party' => $ExchSrn,
                    'amount' => $linked->tr_amount,
                    'note' => $linked->note,
                    'dr_party_balance' => $toexch_remain_bal,
                    'cr_party_balance' => $to_remain_bal,
                    'info' => $linked->info,
                    'actual_rate' => $linked->actual_rate,
                    'map' => $linked->map,
                );

                if (!empty($insert_data && $to_insert_data)) {
                    $from_insert = DB::table($table)->insertGetId($insert_data);
                    $to_insert = DB::table($to_table)->insertGetId($to_insert_data);
                    if ($from_insert && $to_insert) {
                        $msg = [
                            "st" => "success",
                            "msg" => "Transaction inserted successfully."
                        ];
                    }
                } else {
                    $msg = array("st" => "failed", "msg" => "Failed");
                }
            } else {
                $msg = array("st" => "exch", "msg" => "Please Insert purchase party and it's name should be EXCH_" . Auth::User()->user_name);
            }
        } catch (\Throwable $e) {
            \Log::error('FinalizePurchase Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $msg = array("st" => "error", "msg" => "Error occurred while finalizing purchase.");
        }

        return $msg;
    }
}
