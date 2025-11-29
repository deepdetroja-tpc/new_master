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
        if (!config('services.messaging.telegram.communication_enable')) {
            $this->info('communication mode disabled');
            return;
        }

        $datas = DB::table('book_telegram_webhook_data')->whereNull('receiver_message')->where('status', 'pending')->get();

        foreach ($datas as $data) {
            $payload = json_decode($data->data, true) ?? [];
            $request = new \Illuminate\Http\Request($payload);

            $result = app(MasterController::class)
                ->handleWebhookCommunicationMode($request, $data->bot_id, $data->id);
            if (is_array($result) && isset($result['message'])) {
                DB::table('book_telegram_webhook_data')
                    ->where('id', $data->id)
                    ->update([
                        'receiver_message' => $result['message'],
                        'updated_at'       => now(),
                    ]);

                $this->info("data #{$data->id} processed and stored.");
            } else {
                $this->info("data #{$data->id} processed with no message.");
            }

            \Log::info("cron complete");
            // \Log::inf();
            // $this->info("data #{$data->id} processed with status: {$result}");
        }
    }
}
