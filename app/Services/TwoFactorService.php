<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class TwoFactorService
{
    public function sendOTP($user, $method, $otp)
    {
        switch ($method) {
            case 'sms':
                $this->sendSms($user->whatsapp_no, $otp);
                break;

            case 'email':
                $this->sendEmail($user->email, $otp);
                break;

            case 'whatsapp':
                $this->sendWhatsApp($user->whatsapp_no, $otp);
                break;

            default:
                throw new \Exception("Invalid 2FA method: $method");
        }
    }

    protected function sendSms($number, $otp)
    {
        // $sid    = env('TWILIO_SID_ACC_1');
        // $token  = env('TWILIO_TOKEN_ACC_1');
        // $from   = env('TWILIO_PHONE_NUMBER_ACC_1');
        $twilio = config('services.twilio');

        $sid   = $twilio['sid'];
        $token = $twilio['token'];
        $from  = $twilio['from'];

        $message = "Your two factor verification code is: $otp";

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

        try {
            $response = Http::withBasicAuth($sid, $token)->asForm()->post($url, [
                'From' => $from,
                'To' => $number,
                'Body' => $message,
            ]);

            if ($response->successful()) {
                Log::info("SMS OTP sent to {$number}");
            } else {
                Log::error("Failed to send SMS to {$number}: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("Exception while sending SMS to {$number}: " . $e->getMessage());
        }
    }

    protected function sendEmail($email, $otp)
    {
        try {
            // Config::set('mail.mailers.smtp_acc_1', [
            //     'transport' => 'smtp',
            //     'host' => env('SMTP_ACC_1_MAIL_HOST'),
            //     'port' => env('SMTP_ACC_1_MAIL_PORT'),
            //     'encryption' => env('SMTP_ACC_1_MAIL_ENCRYPTION'),
            //     'username' => env('SMTP_ACC_1_MAIL_USERNAME'),
            //     'password' => env('SMTP_ACC_1_MAIL_PASSWORD'),
            //     'timeout' => null,
            //     'auth_mode' => null,
            // ]);

            // Config::set('mail.from.address', env('SMTP_ACC_1_MAIL_FROM_ADDRESS'));
            // Config::set('mail.from.name', env('SMTP_ACC_1_MAIL_FROM_NAME'));

            // Mail::mailer('smtp_acc_1')->to($email)->send(new OtpCodeMail($otp));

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

            Mail::mailer('smtp')->to($email)->send(new OtpCodeMail($otp));

            Log::info("OTP email sent to {$email} successfully. Code: {$otp}");
        } catch (\Exception $e) {
            Log::error("Failed to send OTP email to {$email}. Error: " . $e->getMessage());
        }
    }

    protected function sendWhatsApp($number, $otp)
    {
        // $instanceId = env('WHATSAPP_INSTANCE_ID');
        $instanceId = config("services.whatsapp.api_instance_1.instance_id_1");
        // $apiKey = env('WHATSAPP_API_KEY');
        $apiKey = config("services.whatsapp.api_instance_1.api_key_1");

         

        $message = "Your two factor verification code is: $otp";
        $chatId = ltrim($number, '+') . '@c.us';

        $url = "https://waapi.app/api/v1/instances/{$instanceId}/client/action/send-message";

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer $apiKey",
                'Content-Type' => 'application/json'
            ])->post($url, [
                'chatId' => $chatId,
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp OTP sent to {$number}");
            } else {
                Log::error("Failed to send WhatsApp OTP to {$number}", [
                    'response' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Exception while sending WhatsApp OTP to {$number}: " . $e->getMessage());
        }
    }
}
