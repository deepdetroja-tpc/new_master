<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class BroadCastImageToAllParties extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'broadcast:image-to-all-parties {--type=}';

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
        $type = $this->option('type');
        $cronSetting = DB::table('cron_settings')->first();
        $intervalTime = $cronSetting->interval_time ?? 5;
        $imageFileName = $cronSetting->image ?? null;
        $messageText = $cronSetting->text ?? null;

        $imagePath = $imageFileName ? public_path('assets/upload/cron_images/' . $imageFileName) : null;

        if ($type === 'image' && (!$imageFileName || !file_exists($imagePath))) {
            Log::error("Image file does not exist at path: $imagePath");
            return 1; // image error
        }

        if ($type === 'text' && !$messageText) {
            Log::error("Text message not found in cron_settings.");
            return 4; // text error
        }

        if (!$imagePath && !$messageText) {
            Log::warning("Nothing to send. No image or text found in cron_settings.");
            return 2; // nothing to send
        }

        $parties = DB::table('party')->whereNotNull('chat_id')->orWhereNotNull('whatsapp_chat_id')->get();

        if ($parties->isEmpty()) {
            Log::info('No parties found to send the image to.');
            return 3; // warning - no parties
        }

        $parties->chunk(5)->each(function ($chunk) use ($imagePath, $messageText, $intervalTime, $type) {
            $chunkStartTime = now();
            Log::info("Processing chunk of " . count($chunk) . " parties at " . now());
            foreach ($chunk as $party) {
                try {
                    if ($party->chat_id) {
                        if (config('services.messaging.telegram.enabled')) {
                            $this->sendToTelegram($party->chat_id, $type === 'image' ? $imagePath : null, $type === 'text' ? $messageText : null, $chunkStartTime);
                        } else {
                            Log::info("Telegram Service Disable");
                        }
                    }

                    if ($party->whatsapp_chat_id) {
                        if (config('services.messaging.whatsapp.enabled')) {
                            $this->sendToWhatsApp($party->whatsapp_chat_id, $type === 'image' ? $imagePath : null, $type === 'text' ? $messageText : null, $chunkStartTime);
                        } else {
                            Log::info("Whatsapp Service Disable");
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Error processing party ID: {$party->srn}. Error: " . $e->getMessage());
                }
            }
            sleep($intervalTime);
        });

        return 0; // success
    }

    /**
     * Send image to Telegram.
     *
     * @param string $chatId
     * @param string $imagePath
     * @return void
     */
    // private function sendToTelegram($chatId, $imagePath = null, $message = null, $sendTime = null)
    // {
    //     $token = config("services.telegram.bots.bot_1.token");
    //     if ($imagePath) {
    //         $url = "https://api.telegram.org/bot{$token}/sendPhoto";
    //         $response = Http::attach('photo', file_get_contents($imagePath), basename($imagePath))
    //             ->post($url, ['chat_id' => $chatId]);
    //     }

    //     if ($message) {
    //         $url = "https://api.telegram.org/bot{$token}/sendMessage";
    //         $response = Http::post($url, [
    //             'chat_id' => $chatId,
    //             'text' => $message,
    //             'parse_mode' => 'Markdown'
    //         ]);
    //     }

    //     $data = json_decode($response, true);
    //     if (isset($data['result']['chat']['id'])) {
    //         $imagePath = basename(parse_url($imagePath, PHP_URL_PATH));
    //         //\Log::info('imagePath in telegram');
    //         //\Log::info($imagePath);
    //         if ($imagePath) {
    //             $message = 'Image uploaded in broadcast';
    //         } elseif ($message) {
    //             $message = $message . '-' . '(uploaded via broadcast)';
    //         }

    //         DB::table('webhook_data')->insert([
    //             'chat_id' => $data['result']['chat']['id'],
    //             'group_id' => null,
    //             'message' => $message,
    //             'full_name' => trim(($data['result']['from']['first_name'] ?? '') . ' ' . ($data['result']['from']['last_name'] ?? '')),
    //             'group_name' => $data['result']['chat']['title'] ?? 'private',
    //             'image' => $imagePath ? (Str::startsWith(basename($imagePath), 'cron_image_') ? basename($imagePath) : 'cron_image_' . basename($imagePath)) : null,
    //             'file' => null,
    //             'source_type' => 0,
    //             'data' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    //             'instance_id' => null,
    //             'source_account' => 'telegram bot',
    //             'unique_message_id' =>  null,
    //             'created_at' => $sendTime ?? now(),
    //         ]);
    //     }

    //     if (!$response->successful()) {
    //         Log::error("Telegram error: " . $response->body());
    //         return;
    //     }
    //     // \Log::info('data in telegram response');
    //     // \Log::info($data);
    // }

    private function sendToTelegram($chatId, $imagePath = null, $message = null, $sendTime = null)
    {
        $communicationEnabled = filter_var(
            config('services.messaging.telegram.communication_enable', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($communicationEnabled) {
            $attachmentKey = null;
            $dbMessage = null;

            if ($imagePath) {
                $basename = basename(parse_url($imagePath, PHP_URL_PATH) ?: $imagePath);
                $basename = Str::startsWith($basename, 'cron_image_')
                    ? $basename
                    : 'cron_image_' . $basename;

                $s3Path = 'telegram/' . $basename;

                $fileContents = file_get_contents($imagePath);
                if ($fileContents === false) {
                    Log::error("Unable to read image for S3 upload: {$imagePath}");
                    return;
                }

                Storage::disk('s3')->put($s3Path, $fileContents, 'private');
                $attachmentKey = $s3Path;

                $dbMessage = 'Image uploaded in broadcast';
            }

            if ($message && !$dbMessage) {
                $dbMessage = $message . ' - (uploaded via broadcast)';
            }

            $type = null;
            if (empty($imagePath)) {
                $type = 2;
            } else {
                $type = 3;
            }

            DB::table('book_telegram_webhook_data')->insert([
                'chat_id'           => (string) $chatId,
                'message'           => $dbMessage,
                'type'              => $type,
                'attachment'        => $attachmentKey,
                'created_at'        => $sendTime ?? now(),
                'updated_at'        => $sendTime ?? now(),
            ]);

            return;
        }

        $token = config("services.telegram.bots.bot_1.token");

        if ($imagePath) {
            $url = "https://api.telegram.org/bot{$token}/sendPhoto";
            $response = Http::attach('photo', file_get_contents($imagePath), basename($imagePath))
                ->post($url, ['chat_id' => $chatId]);
        }

        if ($message) {
            $url = "https://api.telegram.org/bot{$token}/sendMessage";
            $response = Http::post($url, [
                'chat_id'    => $chatId,
                'text'       => $message,
                'parse_mode' => 'Markdown'
            ]);
        }

        if (!isset($response) || !$response->successful()) {
            Log::error("Telegram error: " . ($response->body() ?? 'no response'));
            return;
        }

        $data = json_decode($response, true);

        if (isset($data['result']['chat']['id'])) {
            $imageBase = $imagePath
                ? basename(parse_url($imagePath, PHP_URL_PATH))
                : null;

            $loggedMessage = $imageBase
                ? 'Image uploaded in broadcast'
                : ($message ? $message . ' - (uploaded via broadcast)' : null);

            DB::table('webhook_data')->insert([
                'chat_id'        => $data['result']['chat']['id'],
                'group_id'       => null,
                'message'        => $loggedMessage,
                'full_name'      => trim(($data['result']['from']['first_name'] ?? '') . ' ' . ($data['result']['from']['last_name'] ?? '')),
                'group_name'     => $data['result']['chat']['title'] ?? 'private',
                'image'          => $imageBase
                    ? (Str::startsWith($imageBase, 'cron_image_') ? $imageBase : 'cron_image_' . $imageBase)
                    : null,
                'file'           => null,
                'source_type'    => 0,
                'data'           => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                'instance_id'    => null,
                'source_account' => 'telegram bot',
                'unique_message_id' => null,
                'created_at'     => $sendTime ?? now(),
            ]);
        }
    }

    private function sendToWhatsApp($waChatId, $imagePath = null, $message = null, $sendTime = null)
    {
        $waChatId = is_array($waChatId) ? ($waChatId['chat_id'] ?? '') : $waChatId;
        $waChatId = (string) $waChatId;

        $webhookRow = DB::table('webhook_data')
            ->where('chat_id', $waChatId)
            ->whereNotNull('source_account')
            ->orderByDesc('id')
            ->first();

        // $dynamicInstanceId = env('WHATSAPP_INSTANCE_ID');
        // $dynamicApiKey = env('WHATSAPP_API_KEY');
        $dynamicInstanceId = config("services.whatsapp.api_instance_1.instance_id_1");
        $dynamicApiKey = config("services.whatsapp.api_instance_1.api_key_1");

        if ($webhookRow && isset($webhookRow->source_account)) {
            if (preg_match('/(\d+)/', $webhookRow->source_account, $match)) {
                $suffix = $match[1];
                // $dynamicInstanceId = env("WHATSAPP_INSTANCE_ID_{$suffix}", $dynamicInstanceId);
                // $dynamicApiKey = env("WHATSAPP_API_KEY_{$suffix}", $dynamicApiKey);
                $dynamicInstanceId = config("services.whatsapp.api_instance_{$suffix}.instance_id_{$suffix}", $dynamicInstanceId);
                $dynamicApiKey = config("services.whatsapp.api_instance_{$suffix}.api_key_{$suffix}", $dynamicApiKey);
            }
        }


        $response = null;

        if ($imagePath) {
            $sendUrl = "https://waapi.app/api/v1/instances/{$dynamicInstanceId}/client/action/send-media";
            $response = Http::withHeaders([
                'Authorization' => "Bearer $dynamicApiKey",
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($sendUrl, [
                'chatId' => $waChatId,
                'mediaUrl' => asset('assets/upload/cron_images/' . basename($imagePath)),
            ]);
        }

        if ($message) {
            $sendUrl = "https://waapi.app/api/v1/instances/{$dynamicInstanceId}/client/action/send-message";
            $response = Http::withHeaders([
                'Authorization' => "Bearer $dynamicApiKey",
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($sendUrl, [
                'chatId' => $waChatId,
                'message' => $message,
            ]);
        }

        if (!$response || !$response->successful()) {
            Log::error("WAAPI send failed: " . optional($response)->body());
            return;
        }

        try {
            $data = json_decode($response, true);
            $messageData = $data['data']['message'] ?? $data['data']['data'] ?? [];

            $chatId = $messageData['_data']['from'] ?? $messageData['from'] ?? null;
            $fullName = $messageData['_data']['notifyName'] ?? null;

            // Forcefully setting group-related data to null/private
            $groupId = null;
            $groupName = 'private';

            if (isset($messageData['_data']['author']) && str_ends_with((string)$chatId, '@g.us')) {
                $chatId = $messageData['_data']['author'];
            }

            $imageName = $imagePath ? basename(parse_url($imagePath, PHP_URL_PATH)) : null;
            if ($imagePath) {
                $message = 'Image uploaded in broadcast';
            } elseif ($message) {
                $message = $message . '-' . '(uploaded via broadcast)';
            }

            $uniqueMessageId = $messageData['id']['id'] ?? null;
            $instanceId = $dynamicInstanceId;
            $sourceAccount = $this->resolveAccountLabel($instanceId);

            if (is_array($chatId)) {
                $chatId = $chatId['id'] ?? '';
            }
            $type = ((str_ends_with($groupId, '@g.us')) || (strpos($chatId, '@g.us') !== false)) ? 'group' : 'personal';
            $data['type'] = $type;
            if (isset($data['data']['data']['_data']['body'])) {
                unset($data['data']['data']['_data']['body']);
            }

            if (isset($data['data']['data']['_data']['media'])) {
                unset($data['data']['data']['_data']['media']);
            }


            DB::table('webhook_data')->insert([
                'chat_id' => $waChatId,
                'group_id' => $groupId,
                'message' => $message ?? 'Image uploaded',
                'full_name' => $fullName ?? 'whatsapp broadcast',
                'group_name' => $groupName,
                'image' => $imageName ? (Str::startsWith($imageName, 'cron_image_') ? $imageName : 'cron_image_' . $imageName) : null,
                'file' => null,
                'source_type' => 1,
                'data' => is_array($data) ? json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string)$data,
                'instance_id' => $instanceId ?? null,
                'source_account' => $sourceAccount ?? null,
                'unique_message_id' => $uniqueMessageId ?? null,
                'created_at' => $sendTime ?? now(),
            ]);
        } catch (\Throwable $e) {
            Log::error("WhatsApp broadcast insert error: " . $e->getMessage());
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
}
