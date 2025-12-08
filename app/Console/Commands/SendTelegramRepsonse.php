<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\MasterController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendTelegramRepsonse extends Command
{
    protected $signature = 'cron:send-telegram-repsonse';

    protected $description = 'Command description';

    public function handle()
    {
        // \Log::info("📌 CRON STARTED: send-telegram-response");
        if (!config('services.messaging.telegram.communication_enable')) {
            $this->info('communication mode disabled');
            return;
        }

        // $datas = DB::table('book_telegram_webhook_data')->whereNull('receiver_message')->where('status', 'pending')->get();
        $datas = DB::table('book_telegram_webhook_data')
            ->where(function ($q) {
                $q->whereNull('receiver_message')
                    ->orWhere('receiver_message', '');
            })
            ->where('status', 'pending')
            ->get();
        // \Log::info('datas in cron');
        // \Log::info($datas);

        // \Log::info("📥 Total pending rows found: " . $datas->count());
        foreach ($datas as $data) {

            try {
                $payload = json_decode($data->data, true) ?? [];
                $request = new \Illuminate\Http\Request($payload);
                // \Log::info('request in cron');
                // \Log::info($request);
                $bot_id = $data->bot_id ?? null;
                $result = app(MasterController::class)
                    ->handleWebhookCommunicationMode($request, $bot_id, $data->id);
                // \Log::info("Response from controller", ['result' => $result]);

                if (is_array($result) && isset($result['message'])) {
                    $updateFields = [];
                    // if (!empty($inlineKeyboard)) {
                    //     $payload['reply_markup'] = $inlineKeyboard;
                    // }
                    if (!empty($result['pagination'])) {
                        // $updateFields['pagination'] = $result['pagination'];
                        $updateFields['pagination'] = json_encode($result['pagination']);
                    }

                    if (!empty($result['keyboard'])) {
                        $payload['reply_markup'] = $result['keyboard'];
                        $updateFields['data'] = json_encode($payload);
                    }

                    if (!empty($result['message'])) {
                        $updateFields['receiver_message'] = $result['message'];
                    }
                    if (!empty($inlineKeyboard)) {
                    }
                    $updateFields['updated_at'] = now();

                    \Log::info('$data->id');
                    \Log::info($data->id);
                    \Log::info('updateFields');
                    \Log::info($updateFields);

                    DB::table('book_telegram_webhook_data')
                        ->where('id', $data->id)->update($updateFields);
                    // ->update([
                    //     'receiver_message' => $result['message'],
                    //     'data'             => json_encode($payload),
                    //     'updated_at'       => now(),
                    // ]);
                    // \Log::info("Stored receiver_message for #{$data->id}");
                    $this->info("data #{$data->id} processed and stored.");
                } else {
                    $this->info("data #{$data->id} processed with no message.");
                }
            } catch (\Throwable $e) {

                \Log::error(" Error processing ID {$data->id}: " . $e->getMessage(), [
                    'line' => $e->getLine(),
                    'file' => $e->getFile()
                ]);

                $this->error("Error ID {$data->id}: {$e->getMessage()}");
            }

            // \Log::info("CRON COMPLETED: send-telegram-response");
            // \Log::inf();
            // $this->info("data #{$data->id} processed with status: {$result}");
        }
    }
}
