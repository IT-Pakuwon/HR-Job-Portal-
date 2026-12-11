<?php

namespace App\Console\Commands;

use App\Services\PmGoogleCalendarSync;
use Illuminate\Console\Command;

class SyncPmGoogleCalendar extends Command
{
    protected $signature = 'pm:google-sync {--user= : Only this username}';
    protected $description = "Push assigned Project/Team Tasks and Subtasks to users' own Google Calendar (one-way)";

    public function handle(): int
    {
        $users = $this->option('user') ? [$this->option('user')] : PmGoogleCalendarSync::enabledUsernames();

        foreach ($users as $username) {
            if (! PmGoogleCalendarSync::google($username)) {
                continue;
            }
            $r = PmGoogleCalendarSync::syncUser($username, 500);
            $this->line("{$username}: +{$r['created']} ~{$r['updated']} -{$r['deleted']}".($r['error'] ? " ({$r['error']})" : ''));
        }

        return self::SUCCESS;
    }
}
