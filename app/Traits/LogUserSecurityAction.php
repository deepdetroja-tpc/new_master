<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

trait LogUserSecurityAction
{
    public function logUserSecurityAction(Request $request, $user = null, string $type = 'general', string $action = 'unknown', string $message = '', int $statusCode = 200, string $resultStatus = 'unknown')
    {
        $userId = 'guest';
        if (Auth::guard('party')->check()) {
            $userId = Auth::guard('party')->id();
        }

        $log = [
            'datetime'    => now()->format('Y-m-d H:i:s'),
            'user_id'     => $userId,
            'method'      => $request->method(),
            'path'        => $request->path(),
            'full_url'    => $request->fullUrl(),
            'ip'          => $request->ip(),
            'status'      => $statusCode,
            'user_agent'  => $request->userAgent(),
            'result'      => "[$type] $action - $message",
            'result_type'  => $resultStatus,
        ];

        $logMessage = "[Manual Log - {$log['datetime']}]" . PHP_EOL .
            "User ID   : {$log['user_id']}" . PHP_EOL .
            "Method    : {$log['method']}" . PHP_EOL .
            "Path      : {$log['path']}" . PHP_EOL .
            "Full URL  : {$log['full_url']}" . PHP_EOL .
            "Status    : {$log['status']}" . PHP_EOL .
            "Result    : {$log['result']}" . PHP_EOL .
            "IP        : {$log['ip']}" . PHP_EOL .
            "UserAgent : {$log['user_agent']}" . PHP_EOL .
            "result_type : {$log['result_type']}" . PHP_EOL .
            str_repeat('-', 60) . PHP_EOL;

        $logDirectory = base_path("user_log/user_id_{$userId}");
        $logFile = $logDirectory . '/' . now()->toDateString() . '.txt';

        if (!File::exists($logDirectory)) {
            File::makeDirectory($logDirectory, 0777, true);
        }

        File::append($logFile, $logMessage);
    }
}
