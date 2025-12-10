<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Log as AttributesLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class SendDailyPartyBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cron:send-daily-party-balance';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // \Log::info("cron called--------");

        $cronSetting = DB::table('cron_settings')->first();
        if (!$cronSetting) {
            // \Log::warning('cron_settings: no record found');
            return;
        }

        $cronEnabled = (int) ($cronSetting->cron_enabled ?? 0);

        if ($cronEnabled !== 1) {
            return;
        }
        $intervalTime = $cronSetting->interval_time ?? 5;
        $cronBalanceTime = $cronSetting->cron_balance_time ?? '';
        $nowTime = Carbon::now('Asia/Kolkata')->format('H:i');

        // if ($nowTime !== $cronBalanceTime) {
        //     return;
        // }

        if ($cronBalanceTime && $nowTime !== $cronBalanceTime) {
            return;
        }
        // \Log::info("cron called- 2-------");

        $today = now()->toDateString();
        $stringtable = config('global.transction_type_list');
        $activePartyIds = collect();

        // Log::info("Fetching today's transactions for tables: " . implode(', ', $stringtable));

        // 🔹 Step 1: Collect all active parties from today's transactions
        foreach ($stringtable as $table) {
            $todayTxns = DB::table("transaction_$table")
                ->whereDate('timest', $today)
                ->get(['dr_party', 'cr_party']);

            // Log::info("Found {$todayTxns->count()} transactions in transaction_$table");

            foreach ($todayTxns as $txn) {
                if ($txn->dr_party) $activePartyIds->push($txn->dr_party);
                if ($txn->cr_party) $activePartyIds->push($txn->cr_party);
            }
        }

        $activePartyIds = $activePartyIds->unique();
        // Log::info("Total unique active parties today: {$activePartyIds->count()}");

        $groupParties = [];

        // 🔹 Step 2: Prefetch all pending transactions
        $pendingAdjustments = [];
        $pendingRows = DB::table('pending_transactions as p')
            ->select('p.dr_party', 'p.cr_party', 'p.tr_amount', 'p.currency', 'p.p_tran_id')
            ->where('p.status', 'pending')
            ->get();

        foreach ($pendingRows as $p) {
            if (strpos($p->currency, '-') !== false) {
                [$left, $right] = explode('-', $p->currency);
                $currencyKey = is_null($p->p_tran_id)
                    ? strtolower(trim($left))   // For debit side (main txn)
                    : strtolower(trim($right)); // For credit side (paired txn)
            } else {
                $currencyKey = strtolower(trim($p->currency));
            }

            $pendingAdjustments[$p->dr_party][$currencyKey] =
                ($pendingAdjustments[$p->dr_party][$currencyKey] ?? 0) - (float)$p->tr_amount;
            $pendingAdjustments[$p->cr_party][$currencyKey] =
                ($pendingAdjustments[$p->cr_party][$currencyKey] ?? 0) + (float)$p->tr_amount;
        }

        // 🔹 Step 3: Process each party in chunks
        $activePartyIds->chunk(5)->each(function ($chunk) use ($stringtable, $intervalTime, $pendingAdjustments, &$groupParties) {
            // Log::info("🔹 Processing party chunk: " . implode(', ', $chunk->toArray()));

            foreach ($chunk as $partyId) {
                try {
                    // Log::info("➡️ Fetching party details for SRN: {$partyId}");
                    $party = DB::table('party')->where('srn', $partyId)->first();
                    if (!$party) {
                        // Log::warning("Party not found for ID: $partyId (in today's transactions)");
                        continue;
                    }

                    $partyData = [
                        'srn' => $party->srn,
                        'party_name' => $party->party_name,
                    ];

                    $hasBalance = false;
                    $partyBalances = [];

                    // Step 4: Fetch last balance for each transaction type
                    foreach ($stringtable as $table_type) {
                        $lastTxn = DB::table("transaction_$table_type")
                            ->where(function ($query) use ($party) {
                                $query->where('dr_party', $party->srn)
                                    ->orWhere('cr_party', $party->srn);
                            })
                            ->orderByDesc('timest')
                            ->first();

                        if ($lastTxn) {
                            $balance = null;
                            if ($lastTxn->dr_party == $party->srn) {
                                $balance = $lastTxn->dr_party_balance;
                            } elseif ($lastTxn->cr_party == $party->srn) {
                                $balance = $lastTxn->cr_party_balance;
                            }
                            $partyBalances[$table_type] = $balance ?? 0;
                        } else {
                            $partyBalances[$table_type] = 0;
                        }
                    }

                    // Step 5: Apply pending transaction adjustments
                    foreach ($stringtable as $table_type) {
                        $base = $partyBalances[$table_type] ?? 0;
                        $adj = $pendingAdjustments[$party->srn][$table_type] ?? 0;
                        $finalBalance = $base + $adj;

                        $partyData[strtolower($table_type) . '_amount'] = $finalBalance;

                        if ($finalBalance != 0) {
                            $hasBalance = true;
                        }
                    }

                    // Step 6: Generate image and send messages
                    if ($hasBalance) {
                        $imageBinary = $this->generateBalanceImageStream($partyData);
                        $filename = uniqid('balance_') . '.png';
                        $relativePath = 'assets/upload/balance/images/' . $filename;
                        $savePath = public_path($relativePath);

                        if (!file_exists(dirname($savePath))) {
                            mkdir(dirname($savePath), 0775, true);
                        }

                        file_put_contents($savePath, $imageBinary);
                        $publicImageUrl = rtrim(config('services.general.app_url'), '/') . '/' . ltrim($relativePath, '/');

                        if ($party->chat_id && config('services.messaging.telegram.enabled')) {
                            $this->sendToTelegram($party->chat_id, $publicImageUrl);
                        } elseif ($party->chat_id) {
                            Log::info("Telegram Service Disabled");
                        }

                        if ($party->whatsapp_chat_id && config('services.messaging.whatsapp.enabled')) {
                            $this->sendToWhatsApp($party->whatsapp_chat_id, $publicImageUrl);
                        } elseif ($party->whatsapp_chat_id) {
                            Log::info("WhatsApp Service Disabled");
                        }

                        if ($party->group_id) {
                            $groupParties[$party->group_id][] = $partyData;
                        }
                    } else {
                        Log::info("No non-zero balance found for party {$party->srn}, skipping image creation.");
                    }
                } catch (\Exception $e) {
                    Log::error("Error processing party ID: $partyId. Error: " . $e->getMessage());
                    continue;
                }
            }

            sleep($intervalTime);
        });

        // 🔹 Step 7: Send group-wise balance report
        foreach ($groupParties as $groupId => $parties) {
            // Log::info("Sending group balance report for groupId: $groupId.");
            $this->sendGroupBalanceReport($groupId, $parties, $stringtable);
        }

        return 0;
    }


    // private function sendGroupBalanceReport($groupId, $parties, $stringtable)
    // {
    //     try {
    //         $group = DB::table('groups')->where('id', $groupId)->first();
    //         if (!$group) {
    //             Log::warning("Group not found for ID: $groupId");
    //             return;
    //         }
    //         $today = now()->toDateString();
    //         $hasTodayTxn = false;

    //         foreach ($stringtable as $table_type) {
    //             $txnCount = DB::table("transaction_$table_type")
    //                 ->whereDate('timest', $today)
    //                 ->where(function ($q) use ($groupId) {
    //                     $q->whereIn('dr_party', function ($sub) use ($groupId) {
    //                         $sub->select('srn')->from('party')->where('group_id', $groupId);
    //                     })->orWhereIn('cr_party', function ($sub) use ($groupId) {
    //                         $sub->select('srn')->from('party')->where('group_id', $groupId);
    //                     });
    //                 })
    //                 ->count();

    //             if ($txnCount > 0) {
    //                 $hasTodayTxn = true;
    //                 break;
    //             }
    //         }

    //         if (!$hasTodayTxn) {
    //             Log::info("Skipped group $groupId – no transactions today.");
    //             return;
    //         }

    //         $allPartiesInGroup = DB::table('party')
    //             ->where('group_id', $groupId)
    //             ->get(['srn', 'party_name']);

    //         $columns = array_map('strtolower', $stringtable);
    //         $headerRow = array_merge(['SRN', 'Party Name'], array_map(fn($c) => strtoupper($c) . ' Amount', $columns));
    //         $rows = [];
    //         $totals = array_fill_keys($columns, 0);

    //         foreach ($allPartiesInGroup as $party) {
    //             $row = [$party->srn, $party->party_name];
    //             $partyData = [];
    //             $hasBalance = false;

    //             // Loop through the tables and get the balances for the parties
    //             foreach ($stringtable as $table_type) {
    //                 $lastTxn = DB::table("transaction_$table_type")
    //                     ->where(function ($query) use ($party) {
    //                         $query->where('dr_party', $party->srn)
    //                             ->orWhere('cr_party', $party->srn);
    //                     })
    //                     ->orderByDesc('timest')
    //                     ->first();

    //                 // If no transaction found, set balance to 0 for that currency
    //                 if (!$lastTxn) {
    //                     $partyData[strtolower($table_type) . '_amount'] = 0;
    //                 } else {
    //                     $balance = null;

    //                     if ($lastTxn->dr_party == $party->srn) {
    //                         $balance = $lastTxn->dr_party_balance;
    //                     } elseif ($lastTxn->cr_party == $party->srn) {
    //                         $balance = $lastTxn->cr_party_balance;
    //                     }

    //                     // Set the balance if it's found, otherwise it remains 0
    //                     if (!is_null($balance)) {
    //                         $partyData[strtolower($table_type) . '_amount'] = $balance;
    //                     } else {
    //                         $partyData[strtolower($table_type) . '_amount'] = 0;
    //                     }
    //                 }

    //                 // Check if this party has any non-zero balance in any currency
    //                 if ($partyData[strtolower($table_type) . '_amount'] != 0) {
    //                     $hasBalance = true;
    //                 }
    //             }

    //             // Add the row only if there is a non-zero balance or force it to 0
    //             if (!$hasBalance) {
    //                 $rowData = [$party->srn, $party->party_name];
    //                 foreach ($columns as $col) {
    //                     // Set the balance to 0 if no transaction was found for this currency
    //                     $amount = $partyData[$col . '_amount'] ?? 0;
    //                     $rowData[] = $amount;
    //                     $totals[$col] += $amount;
    //                 }
    //                 $rows[] = $rowData;
    //             } else {
    //                 // If there is a balance, still make sure to show it in the row
    //                 $rowData = [$party->srn, $party->party_name];
    //                 foreach ($columns as $col) {
    //                     $amount = $partyData[$col . '_amount'] ?? 0;
    //                     $rowData[] = $amount;
    //                     $totals[$col] += $amount;
    //                 }
    //                 $rows[] = $rowData;
    //             }
    //         }

    //         // $totalRow = ['Total', '']; 
    //         // foreach ($columns as $col) {
    //         //     $totalRow[] = $totals[$col];
    //         // }
    //         // $rows[] = $totalRow;

    //         // Generate image

    //         $imageBinary = $this->generateGroupBalanceImageStream($group, $headerRow, $rows);
    //         $filename = uniqid('group_balance_') . '.png';
    //         $relativePath = 'assets/upload/balance/images/' . $filename;
    //         $savePath = public_path($relativePath);

    //         if (!file_exists(dirname($savePath))) {
    //             mkdir(dirname($savePath), 0775, true);
    //         }
    //         file_put_contents($savePath, $imageBinary);

    //         // $publicImageUrl = rtrim(env('APP_URL'), '/') . '/' . ltrim($relativePath, '/');
    //         $publicImageUrl = rtrim(config('services.general.app_url'), '/') . '/' . ltrim($relativePath, '/');


    //         if ($group->chat_id) {
    //             // if (env('TELEGRAM_ENABLED') == 1) {
    //             if (config('services.messaging.telegram.enabled')) {
    //                 $this->sendToTelegram($group->chat_id, $publicImageUrl);
    //             } else {
    //                 Log::info("Telegram Service Disable");
    //             }
    //         }

    //         if ($group->whatsapp_chat_id) {
    //             // if (env('WHATSAPP_ENABLED') == 1) {
    //             if (config('services.messaging.whatsapp.enabled')) {
    //                 $this->sendToWhatsApp($group->whatsapp_chat_id, $publicImageUrl);
    //             } else {
    //                 Log::info("Whatsapp Service Disable");
    //             }
    //         }
    //     } catch (\Throwable $e) {
    //         Log::error("Group Balance Send Error: " . $e->getMessage());
    //     }
    // }

    private function sendGroupBalanceReport($groupId, $parties, $stringtable)
    {
        try {
            $group = DB::table('groups')->where('id', $groupId)->first();
            if (!$group) {
                // Log::warning("Group not found for ID: $groupId");
                return;
            }

            $today = now()->toDateString();
            $hasTodayTxn = false;

            // 🔹 Step 1: Check if this group has any transactions today
            foreach ($stringtable as $table_type) {
                $txnCount = DB::table("transaction_$table_type")
                    ->whereDate('timest', $today)
                    ->where(function ($q) use ($groupId) {
                        $q->whereIn('dr_party', function ($sub) use ($groupId) {
                            $sub->select('srn')->from('party')->where('group_id', $groupId);
                        })->orWhereIn('cr_party', function ($sub) use ($groupId) {
                            $sub->select('srn')->from('party')->where('group_id', $groupId);
                        });
                    })
                    ->count();

                if ($txnCount > 0) {
                    $hasTodayTxn = true;
                    break;
                }
            }

            if (!$hasTodayTxn) {
                // Log::info("Skipped group $groupId – no transactions today.");
                return;
            }

            // 🔹 Step 2: Get all parties in the group
            $allPartiesInGroup = DB::table('party')
                ->where('group_id', $groupId)
                ->get(['srn', 'party_name']);

            $columns = array_map('strtolower', $stringtable);
            $headerRow = array_merge(['SRN', 'Party Name'], array_map(fn($c) => strtoupper($c) . ' Amount', $columns));
            $rows = [];
            $totals = array_fill_keys($columns, 0);

            // 🔹 Step 3: Fetch all pending transactions and calculate adjustments
            $pendingAdjustments = [];
            $pendingRows = DB::table('pending_transactions as p')
                ->select('p.dr_party', 'p.cr_party', 'p.tr_amount', 'p.currency', 'p.p_tran_id')
                ->where('p.status', 'pending')
                ->get();

            foreach ($pendingRows as $p) {
                // Handle composite currency formats like USD-INR or INR-USD
                if (strpos($p->currency, '-') !== false) {
                    [$left, $right] = explode('-', $p->currency);
                    $currencyKey = is_null($p->p_tran_id)
                        ? strtolower(trim($left))
                        : strtolower(trim($right));
                } else {
                    $currencyKey = strtolower(trim($p->currency));
                }

                $pendingAdjustments[$p->dr_party][$currencyKey] =
                    ($pendingAdjustments[$p->dr_party][$currencyKey] ?? 0) - (float)$p->tr_amount;
                $pendingAdjustments[$p->cr_party][$currencyKey] =
                    ($pendingAdjustments[$p->cr_party][$currencyKey] ?? 0) + (float)$p->tr_amount;
            }

            // 🔹 Step 4: Build balances for each party in the group
            foreach ($allPartiesInGroup as $party) {
                $partyData = [];
                $hasBalance = false;

                foreach ($stringtable as $table_type) {
                    $lastTxn = DB::table("transaction_$table_type")
                        ->where(function ($query) use ($party) {
                            $query->where('dr_party', $party->srn)
                                ->orWhere('cr_party', $party->srn);
                        })
                        ->orderByDesc('timest')
                        ->first();

                    // Base balance from last transaction
                    $base = 0;
                    if ($lastTxn) {
                        if ($lastTxn->dr_party == $party->srn) {
                            $base = $lastTxn->dr_party_balance;
                        } elseif ($lastTxn->cr_party == $party->srn) {
                            $base = $lastTxn->cr_party_balance;
                        }
                    }

                    // Apply pending adjustment (if any)
                    $adj = $pendingAdjustments[$party->srn][$table_type] ?? 0;
                    $finalBalance = $base + $adj;
                    $partyData[strtolower($table_type) . '_amount'] = $finalBalance;

                    if ($finalBalance != 0) {
                        $hasBalance = true;
                    }
                }

                // Add to image table rows
                $rowData = [$party->srn, $party->party_name];
                foreach ($columns as $col) {
                    $amount = $partyData[$col . '_amount'] ?? 0;
                    $rowData[] = $amount;
                    $totals[$col] += $amount;
                }
                $rows[] = $rowData;
            }

            // 🔹 Step 5: Generate and send group balance image
            $imageBinary = $this->generateGroupBalanceImageStream($group, $headerRow, $rows);
            $filename = uniqid('group_balance_') . '.png';
            $relativePath = 'assets/upload/balance/images/' . $filename;
            $savePath = public_path($relativePath);

            if (!file_exists(dirname($savePath))) {
                mkdir(dirname($savePath), 0775, true);
            }

            file_put_contents($savePath, $imageBinary);
            $publicImageUrl = rtrim(config('services.general.app_url'), '/') . '/' . ltrim($relativePath, '/');

            // Send via Telegram / WhatsApp if enabled
            if ($group->chat_id && config('services.messaging.telegram.enabled')) {
                $this->sendToTelegram($group->chat_id, $publicImageUrl);
            } elseif ($group->chat_id) {
                Log::info("Telegram Service Disabled");
            }

            if ($group->whatsapp_chat_id && config('services.messaging.whatsapp.enabled')) {
                $this->sendToWhatsApp($group->whatsapp_chat_id, $publicImageUrl);
            } elseif ($group->whatsapp_chat_id) {
                Log::info("WhatsApp Service Disabled");
            }
        } catch (\Throwable $e) {
            Log::error("Group Balance Send Error: " . $e->getMessage());
        }
    }

    private function generateGroupBalanceImageStream($group, $headerRow, $rows)
    {
        $font = public_path('fonts/arial.ttf');
        if (!file_exists($font)) {
            $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        }

        $rowCount = count($rows);

        // Font settings
        $fontSize = 8;
        $fontSizeHeader = 10;
        $fontSizeTitle = 12;

        $rowHeight = 30;
        $colPadding = 10;
        $colWidths = [120, 80, 80, 80, 80, 80, 80];

        $colCount = count($headerRow) - 1;
        $imageWidth = array_sum($colWidths) + 20;
        $imageHeight = ($rowCount * $rowHeight) + 150;

        $image = imagecreatetruecolor($imageWidth, $imageHeight);

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $headerBg = imagecolorallocate($image, 0, 102, 204);
        $rowBg1 = imagecolorallocate($image, 245, 245, 245);
        $rowBg2 = imagecolorallocate($image, 230, 230, 230);
        $green = imagecolorallocate($image, 0, 153, 51);
        $red = imagecolorallocate($image, 204, 0, 0);

        imagefilledrectangle($image, 0, 0, $imageWidth, $imageHeight, $white);

        $y = 20;
        $groupName = $group->group_name ?? '';
        imagettftext($image, $fontSizeHeader, 0, 20, $y, $black, $font, "Group: " . $groupName);

        $y += 30;
        $todayDate = now()->format('M d, Y');
        imagettftext($image, $fontSizeTitle, 0, 20, $y, $black, $font, "Party Balances Report");
        imagettftext($image, $fontSizeHeader, 0, $imageWidth - 150, $y, $black, $font, "Date: " . $todayDate);

        $simplifiedHeaders = array_map(function ($header) {
            return str_replace(' Amount', '', $header);
        }, $headerRow);
        array_shift($simplifiedHeaders);

        $headerY = $y + 30;
        imagefilledrectangle($image, 0, $headerY, $imageWidth, $headerY + $rowHeight, $headerBg);
        $headerTextY = $headerY + ($rowHeight / 2) + ($fontSize / 2) - 2;

        $x = 10;
        foreach ($simplifiedHeaders as $index => $header) {
            $width = $colWidths[$index] ?? 80;
            $textWidth = imagettfbbox($fontSize, 0, $font, $header);
            $textX = $x + ($width - ($textWidth[2] - $textWidth[0])) / 2;
            imagettftext($image, $fontSize, 0, $textX, $headerTextY, $white, $font, $header);
            $x += $width;
        }

        $y = $headerY + $rowHeight;
        $i = 0;
        foreach ($rows as $row) {
            $bgColor = ($i % 2 == 0) ? $rowBg1 : $rowBg2;
            imagefilledrectangle($image, 0, $y, $imageWidth, $y + $rowHeight, $bgColor);

            $x = 10;
            array_shift($row);

            foreach ($row as $index => $cell) {
                $width = $colWidths[$index] ?? 80;
                $displayValue = is_numeric($cell) ? number_format((float)$cell, 2) : $cell;
                $textColor = (is_numeric($cell) && $cell < 0) ? $red : $black;

                if ($index === 0) {
                    $wrappedText = wordwrap($displayValue, 18, "\n");
                    $lines = explode("\n", $wrappedText);
                    foreach ($lines as $lineIndex => $line) {
                        imagettftext($image, $fontSize, 0, $x + $colPadding, $y + 15 + ($lineIndex * ($fontSize + 2)), $textColor, $font, $line);
                    }
                } else {
                    $textX = $x + $colPadding;
                    imagettftext($image, $fontSize, 0, $textX, $y + 20, $textColor, $font, $displayValue);
                }

                $x += $width;
            }
            $y += $rowHeight;
            $i++;
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return $imageData;
    }

    private function generateBalanceImageStream(array $partyData)
    {
        // Filter non-zero currency balances
        $filteredData = collect($partyData)->filter(function ($value, $key) {
            return str_ends_with($key, '_amount') && $value != 0;
        });

        $totalRows = $filteredData->count();
        if ($totalRows === 0) $totalRows = 1;

        // Determine font size based on max value length
        $maxLength = $filteredData->map(fn($v) => strlen(number_format($v, 2)))->max();
        $fontSize = ($maxLength > 10) ? 10 : 12;

        // Row height based on row count
        if ($totalRows <= 5) {
            $rowHeight = 60;
        } elseif ($totalRows <= 10) {
            $rowHeight = 50;
        } else {
            $rowHeight = 40;
        }

        // Base height for title and headers
        $headerHeight = 40;
        $baseHeight = 100;
        $imageHeight = $baseHeight + ($totalRows * $rowHeight) + 20;
        $imageWidth = 700;

        $image = imagecreatetruecolor($imageWidth, $imageHeight);

        // Define colors
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $headerBg = imagecolorallocate($image, 0, 102, 204);
        $rowBg1 = imagecolorallocate($image, 245, 245, 245);
        $rowBg2 = imagecolorallocate($image, 230, 230, 230);
        $green = imagecolorallocate($image, 0, 153, 51);
        $red = imagecolorallocate($image, 204, 0, 0);

        // Font path
        $font = public_path('fonts/arial.ttf');
        if (!file_exists($font)) {
            $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        }

        // Background
        imagefilledrectangle($image, 0, 0, $imageWidth, $imageHeight, $white);

        // Title and metadata
        imagettftext($image, 16, 0, 20, 30, $black, $font, 'Daily Balance Report');
        imagettftext($image, 12, 0, 20, 60, $black, $font, 'Party Name: ' . $partyData['party_name']);
        imagettftext($image, 12, 0, 400, 60, $black, $font, 'Date: ' . now()->format('d-m-Y'));

        // Header row
        $headerY = 80;
        imagefilledrectangle($image, 0, $headerY, $imageWidth, $headerY + $headerHeight, $headerBg);
        $headerTextY = $headerY + ($headerHeight / 2) + ($fontSize / 2) - 2;
        imagettftext($image, $fontSize, 0, 50, $headerTextY, $white, $font, 'Currency');
        imagettftext($image, $fontSize, 0, 300, $headerTextY, $white, $font, 'Balance');

        // Table data rows
        $y = $headerY + $headerHeight;
        $i = 0;

        foreach ($filteredData as $key => $value) {
            $currency = strtoupper(explode('_', $key)[0]);
            $formatted = number_format($value, 2);
            $textColor = $value < 0 ? $red : $green;
            $bgColor = ($i % 2 == 0) ? $rowBg1 : $rowBg2;

            imagefilledrectangle($image, 0, $y, $imageWidth, $y + $rowHeight, $bgColor);

            $textY = $y + ($rowHeight / 2) + ($fontSize / 2) - 2;
            imagettftext($image, $fontSize, 0, 50, $textY, $black, $font, $currency);
            imagettftext($image, $fontSize, 0, 300, $textY, $textColor, $font, $formatted);

            $y += $rowHeight;
            $i++;
        }

        // Output as PNG
        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return $imageData;
    }

    // private function sendToTelegram($chatId, $imageUrl)
    // {

    //     // $token = env('TELEGRAM_BOT_TOKEN');
    //     $token = config("services.telegram.bots.bot_1.token");
    //     $url = "https://api.telegram.org/bot{$token}/sendPhoto";

    //     //$relativePath = str_replace(public_path(), '', $imagePath);
    //     //$imageUrl = file_get_contents($imagePath), 'balance.png';
    //     // Log::info('$imageUrl'. $imageUrl);
    //     //\Log::info($imageUrl);

    //     $data = [
    //         'chat_id' => $chatId,
    //         'photo' => $imageUrl,
    //         'parse_mode' => 'Markdown',
    //     ];

    //     $response = Http::post("https://api.telegram.org/bot{$token}/sendPhoto", $data);

    //     $data = json_decode($response, true);
    //     if (isset($data['result']['chat']['id'])) {
    //         $imagePath = basename(parse_url($imageUrl, PHP_URL_PATH));
    //         $chatId = $data['result']['chat']['id'] ?? null;
    //         $from = $data['result']['from'] ?? [];
    //         $chat = $data['result']['chat'] ?? [];

    //         $fullName = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
    //         $groupName = $chat['type'] === 'group' || $chat['type'] === 'supergroup'
    //             ? ($chat['title'] ?? 'unknown group')
    //             : $fullName;
    //         if (is_numeric($chatId)) {
    //             DB::table('webhook_data')->insert([
    //                 'chat_id' => $chatId,
    //                 'group_id' => null,
    //                 'message' => 'Image uploaded',
    //                 //'full_name' => trim(($data['result']['from']['first_name'] ?? '') . ' ' . ($data['result']['from']['last_name'] ?? '')),
    //                 //'group_name' => $data['result']['chat']['title'] ?? 'private',
    //                 'full_name' => $fullName,
    //                 'group_name' => $groupName,
    //                 // 'image' => Str::startsWith($imagePath, 'balance_') ? $imagePath : 'balance_' . $imagePath,
    //                 'image' => (Str::startsWith($imagePath, ['balance_', 'group_balance_'])) ? $imagePath : 'balance_' . $imagePath,
    //                 'file' => null,
    //                 'source_type' => 0,
    //                 'data' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    //                 'instance_id' => null,
    //                 'source_account' => 'telegram bot',
    //                 'unique_message_id' =>  null,
    //                 'created_at' => now(),
    //             ]);
    //         }
    //     }

    //     if (!$response->successful()) {
    //         Log::error("Telegram error: " . $response->body());
    //     }
    // }

    //New code of 08/12/2025
    // private function sendToTelegram($chatId, $imagePathOrUrl)
    // {
    //     $token = config("services.telegram.bots.bot_1.token");

    //     $communicationEnabled = filter_var(
    //         config('services.messaging.telegram.communication_enable', false),
    //         FILTER_VALIDATE_BOOLEAN
    //     );

    //     $attachmentUrl = $imagePathOrUrl;

    //     if ($communicationEnabled) {
    //         $basenameFromUrl = parse_url($imagePathOrUrl, PHP_URL_PATH);
    //         $basename = basename($basenameFromUrl ?: $imagePathOrUrl);
    //         if (!$basename) {
    //             $basename = 'telegram_' . time() . '.png';
    //         }

    //         $s3Path = 'telegram/' . $basename;

    //         if (filter_var($imagePathOrUrl, FILTER_VALIDATE_URL)) {
    //             $fileContents = @file_get_contents($imagePathOrUrl);
    //         } else {
    //             $fileContents = @file_get_contents($imagePathOrUrl);
    //         }

    //         if ($fileContents === false) {
    //             Log::error("Unable to read image for S3 upload: {$imagePathOrUrl}");
    //         }

    //         Storage::disk('s3')->put($s3Path, $fileContents, 'private');
    //         $attachmentUrl = Storage::disk('s3')
    //             ->temporaryUrl($s3Path, now()->addMinutes(10));
    //         $attachmentKey = $s3Path;
    //     }

    //     $payload = [
    //         'chat_id'    => $chatId,
    //         'photo'      => $attachmentUrl,
    //         'parse_mode' => 'Markdown',
    //     ];

    //     $response = Http::post("https://api.telegram.org/bot{$token}/sendPhoto", $payload);

    //     if (!$response->successful()) {
    //         Log::error("Telegram error: " . $response->body());
    //         return;
    //     }

    //     $data = $response->json();

    //     if (!isset($data['result']['chat']['id'])) {
    //         return;
    //     }

    //     $result  = $data['result'];
    //     $chat    = $result['chat'] ?? [];
    //     $from    = $result['from'] ?? [];
    //     $chatId  = $chat['id'] ?? null;

    //     $fullName = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
    //     $groupName = ($chat['type'] === 'group' || $chat['type'] === 'supergroup')
    //         ? ($chat['title'] ?? 'unknown group')
    //         : $fullName;

    //     if ($communicationEnabled) {
    //         DB::table('book_telegram_webhook_data')->insert([
    //             'full_name'        => $fullName,
    //             'group_name'       => $groupName,
    //             'chat_id'          => (string) $chatId,
    //             'message'          => 'Image uploaded',
    //             'receiver_message' => null,
    //             'source_account'   => 'telegram bot',
    //             'attachment'       => $attachmentKey ?? null,
    //             'data'             => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    //             'receiver_response' => null,
    //             'status'           => 'pending',
    //             'pagination'       => null,
    //             'created_at'       => now(),
    //             'updated_at'       => now(),
    //         ]);
    //     } else {
    //         if (is_numeric($chatId)) {
    //             $imagePath = basename(parse_url($imagePathOrUrl, PHP_URL_PATH) ?: $imagePathOrUrl);

    //             DB::table('webhook_data')->insert([
    //                 'chat_id'        => $chatId,
    //                 'group_id'       => null,
    //                 'message'        => 'Image uploaded',
    //                 'full_name'      => $fullName,
    //                 'group_name'     => $groupName,
    //                 'image'          => (Str::startsWith($imagePath, ['balance_', 'group_balance_']))
    //                     ? $imagePath
    //                     : 'balance_' . $imagePath,
    //                 'file'           => null,
    //                 'source_type'    => 0,
    //                 'data'           => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    //                 'instance_id'    => null,
    //                 'source_account' => 'telegram bot',
    //                 'unique_message_id' => null,
    //                 'created_at'     => now(),
    //             ]);
    //         }
    //     }
    // }

    private function sendToTelegram($chatId, $imagePathOrUrl)
    {
        $communicationEnabled = filter_var(
            config('services.messaging.telegram.communication_enable', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($communicationEnabled) {
            $basenameFromUrl = parse_url($imagePathOrUrl, PHP_URL_PATH);
            $basename = basename($basenameFromUrl ?: $imagePathOrUrl);
            if (!$basename) {
                $basename = 'telegram_' . time() . '.png';
            }

            $s3Path = 'telegram/' . $basename;
            $attachmentKey = null;

            if (filter_var($imagePathOrUrl, FILTER_VALIDATE_URL)) {
                $fileContents = @file_get_contents($imagePathOrUrl);
            } else {
                $fileContents = @file_get_contents($imagePathOrUrl);
            }

            if ($fileContents === false) {
                Log::error("Unable to read image for S3 upload: {$imagePathOrUrl}");
                return;
            }

            Storage::disk('s3')->put($s3Path, $fileContents, 'private');
            $attachmentKey = $s3Path;

            DB::table('book_telegram_webhook_data')->insert([
                'chat_id'          => (string) $chatId,
                'message'          => 'Image uploaded',
                'attachment'       => $attachmentKey,
                'type'             => 3,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
            return;
        }

        // ─────────────────────────────────────────────
        // communicationEnabled = false → normal behavior
        // ─────────────────────────────────────────────

        $token = config("services.telegram.bots.bot_1.token");

        $payload = [
            'chat_id'    => $chatId,
            'photo'      => $imagePathOrUrl,
            'parse_mode' => 'Markdown',
        ];

        $response = Http::post("https://api.telegram.org/bot{$token}/sendPhoto", $payload);

        if (!$response->successful()) {
            Log::error("Telegram error: " . $response->body());
            return;
        }

        $data = $response->json();

        if (!isset($data['result']['chat']['id'])) {
            return;
        }

        $result  = $data['result'];
        $chat    = $result['chat'] ?? [];
        $from    = $result['from'] ?? [];
        $chatId  = $chat['id'] ?? null;

        $fullName = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
        $groupName = ($chat['type'] === 'group' || $chat['type'] === 'supergroup')
            ? ($chat['title'] ?? 'unknown group')
            : $fullName;

        if (is_numeric($chatId)) {
            $imagePath = basename(parse_url($imagePathOrUrl, PHP_URL_PATH) ?: $imagePathOrUrl);
            DB::table('webhook_data')->insert([
                'chat_id'        => $chatId,
                'group_id'       => null,
                'message'        => 'Image uploaded',
                'full_name'      => $fullName,
                'group_name'     => $groupName,
                'image'          => (Str::startsWith($imagePath, ['balance_', 'group_balance_']))
                    ? $imagePath
                    : 'balance_' . $imagePath,
                'file'           => null,
                'source_type'    => 0,
                'data'           => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'instance_id'    => null,
                'source_account' => 'telegram bot',
                'unique_message_id' => null,
                'created_at'     => now(),
            ]);
        }
    }



    private function sendToWhatsApp($waChatId, $imageUrl)
    {
        //\Log::info('$waChatId');
        //\Log::info($waChatId);
        $isGroup = str_ends_with($waChatId, '@g.us');

        $webhookRow = DB::table('webhook_data')
            ->where($isGroup ? 'group_id' : 'chat_id', $waChatId)
            ->whereNotNull('source_account')
            ->orderByDesc('id')
            ->first();


        //\Log::info('webhookRow');
        //\Log::info((array) $webhookRow);

        // $dynamicInstanceId = env('WHATSAPP_INSTANCE_ID');
        // $dynamicApiKey = env('WHATSAPP_API_KEY');
        $dynamicInstanceId = config("services.whatsapp.api_instance_1.instance_id_1");
        $dynamicApiKey = config("services.whatsapp.api_instance_1.api_key_1");
        //\Log::info('first dynamicInstanceId');
        //\Log::info($dynamicInstanceId);
        //\Log::info($dynamicApiKey);
        if ($isGroup) {
            $groupId1 = $waChatId;
            Log::info('Checking group: ' . $groupId1);

            $instanceac = $this->getAllWhatsAppAccounts();
            Log::info('All Instances: ' . json_encode($instanceac));

            $foundInGroup = false;

            foreach ($instanceac as $dynamicInstanceId => $label) {
                // $dynamicApiKey = env("WHATSAPP_API_KEY_" . $label) ?: env("WHATSAPP_API_KEY");
                $dynamicApiKey = config("services.whatsapp.api_instance_{$label}.api_key_{$label}") ?: config("services.whatsapp.api_instance_1.api_key_1");
                $senderJid = $this->getJidForInstance($dynamicInstanceId, $dynamicApiKey);
                //\Log::info("Checking instance: {$dynamicInstanceId} JID: {$senderJid}");

                if (!$senderJid) {
                    //\Log::warning("Skipping instance {$dynamicInstanceId}: No JID found.");
                    continue;
                }

                $groupInfoUrl = "https://waapi.app/api/v1/instances/{$dynamicInstanceId}/client/action/get-group-info";
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$dynamicApiKey}",
                ])->post($groupInfoUrl, ['chatId' => $groupId1]);
                //\Log::info("groipid {$dynamicInstanceId}: " . $groupId1);
                if ($response->successful()) {

                    $responseBody = $response->json();
                    $participants = [];
                    if (
                        isset($responseBody['data']) &&
                        isset($responseBody['data']['data']) &&
                        isset($responseBody['data']['data']['participants'])
                    ) {
                        $participants = $responseBody['data']['data']['participants'];
                    }
                    //$participants = $response->json('data.participants', []);
                    //\Log::info("Participants for instance {$dynamicInstanceId}", ['responseBody' => $responseBody]);

                    //\Log::info('Participants in group' . $groupId1 . ':', ['participants' => $participants]);

                    foreach ($participants as $participant) {
                        if (isset($participant['id']['_serialized']) && $participant['id']['_serialized'] === $senderJid) {
                            Log::info("Instance {$dynamicInstanceId} IS in group {$groupId1}");
                            $foundInGroup = true;
                            break 2; // exit both loops
                        }
                    }
                } else {
                    Log::warning("Failed to fetch group info for instance {$dynamicInstanceId}");
                }
            }

            if (!$foundInGroup) {
                Log::warning("No instance is in group {$groupId1}");
                DB::table('webhook_data')->insert([
                    'chat_id' => $groupId1,
                    'group_id' => null,
                    'message' => 'No resource found or not in group. Instance is not part of the group.',
                    'full_name' => 'unknown',
                    'group_name' => 'unknown',
                    'image' => null,
                    'file' => null,
                    'source_type' => 1,
                    'data' => json_encode([
                        'chatId' => $groupId1,
                        'instancesChecked' => array_keys($instanceac),
                    ], JSON_PRETTY_PRINT),
                    'instance_id' => null,
                    'source_account' => null,
                    'unique_message_id' => null,
                    'created_at' => now(),
                ]);
                return;
            }
        }

        if ($webhookRow && isset($webhookRow->source_account)) {
            if (preg_match('/(\d+)/', $webhookRow->source_account, $match)) {
                $suffix = $match[1]; // e.g., '2'
                // $dynamicInstanceId = env("WHATSAPP_INSTANCE_ID_{$suffix}", $dynamicInstanceId);
                // $dynamicApiKey = env("WHATSAPP_API_KEY_{$suffix}", $dynamicApiKey);
                $dynamicInstanceId = config("services.whatsapp.api_instance_{$suffix}.instance_id_{$suffix}", $dynamicInstanceId);
                $dynamicApiKey = config("services.whatsapp.api_instance_{$suffix}.api_key_{$suffix}", $dynamicApiKey);

                if (empty($dynamicInstanceId) || empty($dynamicApiKey)) {
                    // Log::warning("⚠️ [Webhook] Missing config for account {$suffix}, searching for available fallback...");

                    $whatsappConfigs = config('services.whatsapp', []);
                    foreach ($whatsappConfigs as $key => $instance) {
                        $idKey = array_key_first($instance);
                        $apiKey = str_replace('instance_id', 'api_key', $idKey);

                        $candidateId = $instance[$idKey] ?? null;
                        $candidateKey = $instance[$apiKey] ?? null;

                        if (!empty($candidateId) && !empty($candidateKey)) {
                            $dynamicInstanceId = $candidateId;
                            $dynamicApiKey = $candidateKey;
                            Log::info("✅ [Webhook] Fallback found → using {$key}");
                            break;
                        }
                    }
                }
            }
        }

        //\Log::info('after dynamicInstanceId');
        //\Log::info($dynamicInstanceId);
        //\Log::info($dynamicApiKey);

        $sendUrl = "https://waapi.app/api/v1/instances/{$dynamicInstanceId}/client/action/send-media";
        $groupUrl = "https://waapi.app/api/v1/instances/{$dynamicInstanceId}/client/action/get-group-info";

        $payload = [
            'chatId'   => $waChatId,
            'mediaUrl' => $imageUrl,
        ];

        $response = Http::withHeaders([
            'Authorization' => "Bearer $dynamicApiKey",
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ])->post($sendUrl, $payload);


        if ($response->successful()) {
            Log::info('WAAPI send-media SUCCESS response');
        } else {
            Log::warning('WAAPI send-media FAILED response');
            Log::warning('Response Body: ' . $response->body());
        }

        $data = json_decode($response, true);

        $imagePath = basename(parse_url($imageUrl, PHP_URL_PATH));
        $instanceId = $dynamicInstanceId;
        $sourceAccount = $this->resolveAccountLabel($instanceId);

        if (!$response->successful()) {
            Log::error("WAAPI media send failed for: " . $waChatId);

            if ($isGroup) {
                Log::error("Instance {$dynamicInstanceId} is not part of the group {$waChatId}. Message not sent.");
                DB::table('webhook_data')->insert([
                    'chat_id' => $waChatId,
                    'group_id' => null,
                    'message' => 'No resource found or not in group. Instance is not part of the group.',
                    'full_name' => 'unknown',
                    'group_name' => 'unknown',
                    'image' => null,
                    'file' => null,
                    'source_type' => 1,
                    'data' => json_encode($response->json(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                    'instance_id' => $dynamicInstanceId,
                    'source_account' => $this->resolveAccountLabel($dynamicInstanceId),
                    'unique_message_id' => null,
                    'created_at' => now(),
                ]);
            }

            return;
        }

        try {
            $messageData = $data['data']['data'] ?? [];
            $chatId = $messageData['from'] ?? null;
            $fullName = $messageData['_data']['notifyName'] ?? null;
            $to = $messageData['to'] ?? null;
            $from = $messageData['from'] ?? null;
            $uniqueMessageId = $messageData['id']['id'] ?? null;

            $groupId = null;
            $groupName = 'private';

            if ($to && str_ends_with($to, '@g.us')) {
                $groupId = $to;
            } elseif ($from && str_ends_with($from, '@g.us')) {
                $groupId = $from;
            }

            if (!empty($groupId) && str_ends_with($groupId, '@g.us')) {
                $send_data = ['chatId' => $groupId];
                $groupInfoResponse = Http::withHeaders([
                    'Authorization' => "Bearer $dynamicApiKey",
                    'Content-Type' => 'application/json',
                ])->post($groupUrl, $send_data);

                $groupJson = $groupInfoResponse->json();

                if (isset($groupJson['status']) && $groupJson['status'] === 'success') {
                    $groupName = $groupJson['data']['data']['subject'] ?? 'Group';
                } else {
                    Log::warning("Failed to get group info for Group ID: " . $groupId);
                }
            } else {
                Log::info('reached in else means no group id');
            }

            if (isset($messageData['_data']['author']) && str_ends_with($chatId, '@g.us')) {
                $chatId = $messageData['_data']['author'];
            }

            $imagePath = basename(parse_url($imageUrl, PHP_URL_PATH));
            $uniqueMessageId = $data['data']['data']['id']['id'] ?? null;
            $instanceId = $dynamicInstanceId;
            $sourceAccount = $this->resolveAccountLabel($instanceId);

            if (is_array($waChatId)) {
                $chatId = $waChatId['id'] ?? '';
            }

            $type = ((str_ends_with($groupId, '@g.us')) || (strpos($chatId, '@g.us') !== false)) ? 'group' : 'personal';
            $data['type'] = $type;
            if (isset($data['data']['data']['_data']['body'])) {
                unset($data['data']['data']['_data']['body']);
            }

            if (isset($data['data']['data']['_data']['media'])) {
                unset($data['data']['data']['_data']['media']);
            }

            if (strpos($waChatId, '@') !== false) {
                DB::table('webhook_data')->insert([
                    'chat_id' => $waChatId,
                    'group_id' => $groupId,
                    'message' => 'Image uploaded',
                    'full_name' => $fullName ?? 'whatsapp response',
                    'group_name' => $groupName,
                    'image' => $imagePath,
                    'file' => null,
                    'source_type' => 1,
                    'data' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                    'instance_id' => $instanceId ?? null,
                    'source_account' => $sourceAccount ?? null,
                    'unique_message_id' => $uniqueMessageId ?? null,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error("WhatsApp DB insert error: " . $e->getMessage());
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

        foreach ($whatsappConfigs as $key => $configSet) {
            foreach ($configSet as $configKey => $value) {
                if (Str::startsWith($configKey, 'instance_id') && $value === $instanceId) {
                    $suffix = Str::after($configKey, 'instance_id_');
                    return $configSet['label_' . $suffix] ?? 'unknown_account';
                }
            }
        }

        return 'unknown_account';
    }

    function getJidForInstance(string $instanceId, string $apiKey): ?string
    {
        Log::info('call2');
        $cacheKey = "instance_jid_{$instanceId}";

        return Cache::rememberForever($cacheKey, function () use ($instanceId, $apiKey) {
            Log::info("JID not found in cache. Fetching from API for instance {$instanceId}.");

            $url = "https://waapi.app/api/v1/instances/{$instanceId}/client/me";
            Log::info('call3');
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
            ])->get($url);

            Log::info("WAAPI JID API response for instance {$instanceId}:", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($response->successful()) {
                return $response->json('me.data.contactId');
            }

            Log::error("Could not fetch JID for instance {$instanceId}.");
            return null;
        });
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
}
