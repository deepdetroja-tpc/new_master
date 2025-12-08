<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$times = DB::table('cron_settings')->first();

try {
    if ($times && $times->cron_balance_time) {
        Schedule::command('cron:send-daily-balance')->dailyAt($times->cron_balance_time);
        // Schedule::command('cron:send-daily-party-balance')->everyMinute();
        //Log::info("Time Set for Run Cron Job is" . $times->cron_balance_time);
    } else {
        // Log::info("Time Set for Run Cron Job");
    }
} catch(Exception $e) {
    Log::info("Fail To Run Cron Job");
}
