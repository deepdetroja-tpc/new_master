<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


class WhatsAppService
{
    protected $apiUrl;
    protected $apiToken;
    protected $instanceId;
    protected $groupApiUrl;
    protected $deleteApiUrl;
    protected $fileApiUrl;

    public function __construct($forceInstanceId = null) {}

    // public function sendMessage($to, $message, $fromMe = false, $from = false,$exTo = null)

    public function sendMessage($to, $message, $fromMe = false, $from = false, $toNo = null, $forceInstanceId = null)
    {
        if (empty($to)) {
            \Log::info("Skipping WhatsApp message: Empty 'to' ID.");
            return;
        }
        if ($forceInstanceId) {
            $this->setInstance($forceInstanceId);
        } else {
            // $this->setInstance(env('WHATSAPP_INSTANCE_ID'));
            $this->setInstance(config("services.whatsapp.api_instance_1.instance_id_1"));
        }

        $groupId = str_ends_with($to, '@g.us') ? $to : (str_ends_with($from, '@g.us') ? $from : null);
        $groupName = null;

        if ($groupId) {
            try {
                $groupResponse = Http::withHeaders([
                    'Authorization' => "Bearer {$this->apiToken}",
                    'Content-Type' => 'application/json',
                ])->post($this->groupApiUrl, ['chatId' => $groupId]);

                $json = $groupResponse->json();
                if (($json['status'] ?? null) === 'success') {
                    $groupName = $json['data']['data']['subject'] ?? null;
                }
            } catch (\Exception $e) {
                \Log::error("[WP SEND] Error fetching group name: " . $e->getMessage());
            }
        }

        $fullName = "whatsapp response";
        $imagePath = null;
        $filePath = null;

        return DB::transaction(function () use (
            $to,
            $message,
            $from,
            $groupId,
            $toNo,
            $fullName,
            $groupName,
            $imagePath,
            $filePath
        ) {
            $duplicate = DB::table('webhook_data')
                ->where('receiver_message', $message)
                ->where(function ($q) use ($from, $to) {
                    $q->where('chat_id', $from)->orWhere('chat_id', $to);
                })
                ->where('source_type', 1)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                \Log::info("Skipped WhatsApp message (duplicate within 10 seconds): $message");
                return response()->json(['status' => 'skipped_duplicate_pre_send'], 200);
            }

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl, [
                'chatId' => $to,
                'message' => $message,
            ]);

            $json = $response->json();

            if (($json['status'] ?? '') !== 'success') {
                \Log::warning("[WP SEND] API failed. No insert.");
                return $json;
            }

            $chatId = $json['data']['data']['to'] ?? $to;
            $type = ($groupId || str_ends_with($chatId, '@g.us')) ? 'group' : 'personal';
            $json['type'] = $type;
            $rawData = json_encode($json);
            $uniqueMessageId = $json['data']['data']['id']['id'] ?? null;
            $instanceId = $this->instanceId;
            $sourceAccount = $this->resolveAccountLabel($instanceId);

            if (!empty($uniqueMessageId)) {
                $exists = DB::table('webhook_data')
                    ->where('unique_message_id', $uniqueMessageId)
                    ->exists();

                if ($exists) {
                    \Log::info("Duplicate unique_message_id: {$uniqueMessageId} (skipped insert)");
                    return response()->json(['status' => 'skipped_duplicate_id'], 200);
                }
            }

            if ($message != 'New Attachment') {
                DB::table('webhook_data')->insert([
                    'chat_id' => $from,
                    'group_id' => $groupId ?? $toNo,
                    'receiver_message' => $message,
                    'full_name' => $fullName,
                    'group_name' => $groupName ?? 'Whatsapp bot response',
                    'image' => $imagePath,
                    'file' => $filePath,
                    'source_type' => 1,
                    'instance_id' => $instanceId,
                    'source_account' => $sourceAccount,
                    'unique_message_id' => $uniqueMessageId,
                    'data' => $rawData,
                    'created_at' => now(),
                ]);
            }

            return $json;
        });
    }


    // protected function setInstance(string $instanceId)
    // {
    //     $this->instanceId = $instanceId;

    //     $tokenEnvKey = $instanceId === env('WHATSAPP_INSTANCE_ID') ? 'WHATSAPP_API_KEY' : null;

    //     if (!$tokenEnvKey) {
    //         foreach ($_ENV + $_SERVER as $key => $value) {
    //             if (Str::startsWith($key, 'WHATSAPP_INSTANCE_ID') && $value == $instanceId) {
    //                 $suffix = Str::after($key, 'WHATSAPP_INSTANCE_ID');
    //                 $tokenEnvKey = "WHATSAPP_API_KEY{$suffix}";
    //                 break;
    //             }
    //         }
    //     }

    //     $this->apiToken = env($tokenEnvKey);
    //     $this->apiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";
    //     $this->groupApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/get-group-info";
    //     $this->deleteApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/delete-message-by-id";
    //     $this->fileApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-media";

    //     //\Log::info("[WP SERVICE] Set instance: $instanceId | Token key: $tokenEnvKey");
    // }


    protected function setInstance(string $instanceId)
    {
        $this->instanceId = $instanceId;
        $this->apiToken = null;

        $whatsappConfigs = config('services.whatsapp');

        foreach ($whatsappConfigs as $configSet) {
            foreach ($configSet as $key => $value) {
                if (Str::startsWith($key, 'instance_id_') && $value === $instanceId) {
                    $suffix = Str::after($key, 'instance_id_');
                    $this->apiToken = $configSet['api_key_' . $suffix] ?? null;
                    break 2;
                }
            }
        }

        if (!$this->apiToken) {
            $this->apiToken = config('services.whatsapp.api_instance_1.api_key_1');
        }

        $this->apiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";
        $this->groupApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/get-group-info";
        $this->deleteApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/delete-message-by-id";
        $this->fileApiUrl = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-media";

        // Optional: Debugging info
        // \Log::info("[WP SERVICE] Set instance: {$instanceId} | Token: {$this->apiToken}");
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


    public function deleteWhatsappMessage($messageId)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
                'Content-Type' => 'application/json',
            ])->post($this->deleteApiUrl, [
                'messageId' => $messageId,
                'forEveryone' => true,
            ]);
        } catch (\Exception $e) {
            \Log::error("Failed to delete message: $messageId", ['error' => $e->getMessage()]);
        }
    }

    public function sendFile($chatId, $fileUrl, $filename = null, $caption = null, $instanceId = null)
    {
        if (empty($chatId) || empty($fileUrl)) {
            \Log::warning("Missing chatId or file URL for WhatsApp file send.");
            return ['status' => 'error', 'message' => 'Missing required parameters'];
        }
        // \Log::info("called here");
        // \Log::info("✅ Entered sendFile()", [
        //     'chat_id' => $chatId,
        //     'file_url' => $fileUrl,
        //     'filename' => $filename,
        //     'caption' => $caption,
        //     'instance_id' => $instanceId,
        // ]);

        $tempPath = null;

        if (preg_match('/s3\.(.*?)amazonaws\.com/', $fileUrl) || !filter_var($fileUrl, FILTER_VALIDATE_URL)) {
            try {
                $tempFileName = $filename ?? basename(parse_url($fileUrl, PHP_URL_PATH));
                $publicTempPath = public_path('temp');

                if (!file_exists($publicTempPath)) {
                    mkdir($publicTempPath, 0777, true);
                }

                $tempPath = $publicTempPath . '/' . $tempFileName;

                if (filter_var($fileUrl, FILTER_VALIDATE_URL)) {
                    $fileContent = file_get_contents($fileUrl);
                } else {
                    $fileContent = Storage::disk('s3')->get($fileUrl);
                }

                file_put_contents($tempPath, $fileContent);

                $fileUrl = asset('temp/' . $tempFileName);
            } catch (\Exception $e) {
                \Log::error("Failed to copy file locally for WhatsApp send", [
                    'error' => $e->getMessage(),
                    'source' => $fileUrl
                ]);
                return ['status' => 'error', 'message' => 'Unable to prepare file for sending'];
            }
        }

        if ($instanceId) {
            $this->setInstance($instanceId);
        } else {
            // $this->setInstance(env('WHATSAPP_INSTANCE_ID'));
            $this->setInstance(config("services.whatsapp.api_instance_1.instance_id_1"));
        }

        // \Log::info("📤 Sending file to WhatsApp API", [
        //     'api_url' => $this->fileApiUrl,
        //     'chatId' => $chatId,
        //     'mediaUrl' => $fileUrl,
        //     'filename' => $filename,
        //     'caption' => $caption
        // ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
                'Content-Type' => 'application/json',
            ])->post($this->fileApiUrl, [
                'chatId' => $chatId,
                'mediaUrl' => $fileUrl,
                'filename' => $filename,
                'caption' => $caption ?? '',
            ]);

            $responseData = $response->json();

            // \Log::info("📬 WhatsApp API response", ['response' => $responseData]);

            if ($tempPath && file_exists($tempPath)) {
                unlink($tempPath);
            }

            return $responseData;
        } catch (\Exception $e) {
            \Log::error("WhatsApp file send failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            if ($tempPath && file_exists($tempPath)) {
                unlink($tempPath);
            }
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
