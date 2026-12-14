<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// // tiap 5 menit
// Schedule::command('sync:users-das-to-pg --chunk=500')
//     ->everyFiveMinutes()
//     ->withoutOverlapping()
//     ->runInBackground();

// Build the H-1 OM dashboard snapshot every 15 minutes (Data Hub rebuild).
Schedule::command('datahub:om-snapshot-refresh')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Keep users' Google Calendars in step with their assigned Tasks / Subtasks (opt-in, one-way).
Schedule::command('pm:google-sync')
    ->everyTenMinutes()
    ->withoutOverlapping();

// SIK Safety Regulation: day-3 / day-7 reminders to the requester (WPS bell + email) while the signed copy is missing.
Schedule::command('tenancy:safety-reg-reminders')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// Legacy command, replaced by datahub:om-snapshot-refresh above. Kept (not scheduled) until the
// old Data Hub code is deleted; scheduling both would run every BigQuery MERGE twice.
// Schedule::command('om:snapshot-refresh')
//     ->everyFifteenMinutes()
//     ->withoutOverlapping();

Artisan::command('vms:sync-master-vendors', function (App\Services\Vms\VendorMasterSync $sync) {
    $this->info('Vendor tersinkronisasi: '.$sync->processPending());
})->purpose('Memproses ulang antrean sinkronisasi vendor VMS');
Schedule::command('vms:sync-master-vendors')->everyFiveMinutes()->withoutOverlapping();
