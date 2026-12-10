<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        if (config('plaud.enabled')) {
            $schedule->command('plaud:sync')
                ->dailyAt('07:00')
                ->timezone('Asia/Jakarta')
                ->withoutOverlapping()
                ->appendOutputTo(storage_path('logs/plaud-sync.log'));
        }

        $days = [
            Schedule::MONDAY,
            Schedule::TUESDAY,
            Schedule::WEDNESDAY,
            Schedule::THURSDAY,
            Schedule::FRIDAY,
        ];

        // Pre-warm document notification cache for active users
        $schedule->command('notifications:refresh-doc')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        // Push new bell notifications to devices that enabled them in the My Page app
        $schedule->command('notifications:push')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        // Retry Microsoft Teams link creation for bookings that failed to get one
        $schedule->command('meeting:retry-teams-links')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/retry-teams-links.log'));

        // Retry Zoom link creation for bookings that failed to get one
        $schedule->command('meeting:retry-zoom-links')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/retry-zoom-links.log'));

        // Sync ENVISION tickets → ENVISION CHECKED/SOLVED every 5 minutes
        $schedule->command('ticket:sync-envision-solved')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/sync-envision-solved.log'));

        // Email pending approval
        $schedule->command('email:approval-pending')
            ->days($days)
            ->at('07:00')
            ->withoutOverlapping();

        // Email declined approval
        $schedule->command('email:approval-declined')
            ->days($days)
            ->at('07:05')
            ->withoutOverlapping();

        // Email reminder submit RFP Kontrak
        $schedule->command('email:rfp-kontrak-submit-reminder')
            ->days($days)
            ->at('07:10')
            ->withoutOverlapping();

        // Remind permit requesters at H-90, H-75, H-60, H-45, and H-30.
        // The command stops reminders once a renewal references the source permit.
        $schedule->command('email:perizinan-renewal-reminder')
            ->dailyAt('07:15')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/perizinan-renewal-reminder.log'));

        // Every 7 days: Active PSM/OLA/Addendum/Others with documents not received remind creator + PIC Legal.
        $schedule->command('email:agreement-document-reminder')
            ->dailyAt('07:20')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/agreement-document-reminder.log'));

        // Email reminder H-7 for Paid events (PIC internal, creator, GMACCESS)
        $schedule->command('email:event-h7-paid-reminder')
            ->dailyAt('07:15')
            ->withoutOverlapping();

        // H-7 / H-3 reminder before a Team / Project task's end date (bell + push)
        $schedule->command('pm:task-due-reminder')
            ->dailyAt('07:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping();

        // Auto Process IFCA Supplier
        $schedule->command('ifca:supplier-auto-process')
            ->everySixHours()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-supplier-auto.log'));

        // Auto Process IFCA Non Stock
        $schedule->command('ifca:nonstock-auto-process')
            ->everySixHours()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-nonstock-auto.log'));

        // Auto Process IFCA Stock
        $schedule->command('ifca:stock-auto-process')
            ->everySixHours()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-stock-auto.log'));

        // Auto Process PO H -> D (waiting for review)
        $schedule->command('ifca:pohold-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-pohold-auto.log'));

        // Auto Process reviewed PO P-IFCA -> C
        $schedule->command('ifca:poonprogress-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-poonprogress-auto.log'));

        // Auto Process Issue H -> D (waiting for review)
        $schedule->command('ifca:issuehold-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-issuehold-auto.log'));

        // Auto Process reviewed Issue P-IFCA -> C
        $schedule->command('ifca:issueonprogress-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-issueonprogress-auto.log'));

        // Auto Process GRN H -> P, then IFCA P -> C
        $schedule->command('ifca:grn-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-grn-auto.log'));

        // Auto Process GRN SOLOMON P -> C
        $schedule->command('ifca:grnsl-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-grnsl-auto.log'));

        // Auto Process PO SOLOMON P -> C
        $schedule->command('ifca:posl-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-posl-auto.log'));

        // Auto Process Issue SOLOMON P -> C
        $schedule->command('ifca:issuesl-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-issuesl-auto.log'));

        // Auto Process IFCA BAST H -> P -> C
        $schedule->command('ifca:bast-auto-process')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/ifca-bast-auto.log'));

        // // Sync user DAS ke PostgreSQL tiap 5 menit
        // $schedule->command('sync:users-das-to-pg --chunk=500')
        //     ->everyFiveMinutes()
        //     ->withoutOverlapping()
        //     ->runInBackground();

        // Restart PostgreSQL setiap hari jam 04:00
        // $schedule->exec('sudo /usr/bin/systemctl restart postgresql')
        //     ->dailyAt('04:00')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/restart-postgresql.log'));

        // Cek jumlah koneksi PostgreSQL tiap 5 menit
        // $schedule->command('postgres:check-connections')
        //     ->everyFiveMinutes()
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/postgres-check-connections.log'));

        // Staging ACUMVMS setiap hari jam 19:00
        // $schedule->command('staging:acumvms')
        //     ->dailyAt('19:00')
        //     ->withoutOverlapping()
        //     ->appendOutputTo(storage_path('logs/staging.log'));

        $schedule->command('staging:vms-rfp')
            ->dailyAt('11:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/staging_vms_rfp.log'));

        // Mirror IFCA's view_contract_agreement into staging_contract_agreement —
        // the source view is too slow/fragile to query live from a web request.
        $schedule->command('staging:contract-agreement')
            ->dailyAt('02:30')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/staging_contract_agreement.log'));

        // Legal Agreement follow-up cycle: Surat 1 (H+14 from delivery),
        // Surat 2 (H+14 from Surat 1), auto-escalation (H+7 from Surat 2).
        $schedule->command('agreement:process-followups')
            ->dailyAt('07:30')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/agreement-process-followups.log'));

        // Expire training waitlist offers past their 24h window, cascade to next
        $schedule->command('training:expire-waitlist-offers')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/training-expire-waitlist-offers.log'));

        // Drain queued reschedule emails, 15 per run (SMTP relay rate limit)
        $schedule->command('training:send-reschedule-emails')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/training-send-reschedule-emails.log'));

        // Auto-publish DRAFT training schedules once their published_datetime arrives
        $schedule->command('training:publish-scheduled')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/training-publish-scheduled.log'));

        // Auto-close training registrations past their H-3 deadline
        $schedule->command('training:close-registrations')
            ->dailyAt('01:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/training-close-registrations.log'));

        // Email attendees once their certificate crosses the H+1 eligibility window
        $schedule->command('training:notify-certificate-ready')
            ->dailyAt('06:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/training-notify-certificate-ready.log'));

        // Pull new inbox mail into mailbox_emails
        $schedule->command('mailbox:fetch')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/mailbox-fetch.log'));

        // Refresh Dashboard PGTrek materialized views (point/time, personnel, alert point)
        $schedule->command('pgtrek:refresh-views')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/pgtrek-refresh-views.log'));
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
