<?php

namespace App\Console\Commands;

use App\Support\SikSafetyReg;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Day-3 and day-7 reminders to the requester of a SIK whose Safety Regulation has not been uploaded yet
 * (WPS bell + email). Runs daily; each reminder is sent once. Stops when the SIK is no longer On Progress.
 */
class SendSafetyRegReminders extends Command
{
    protected $signature = 'tenancy:safety-reg-reminders';
    protected $description = 'Remind SIK requesters (day 3 and day 7) to upload the signed Safety Regulation';

    public function handle(): int
    {
        $db   = DB::connection('mysql5');
        $sent = 0;

        $rows = $db->table('trsafetyreg as r')
            ->join('trsik as s', fn ($j) => $j->on('s.siknbr', '=', 'r.refnbr')->on('s.siteid', '=', 'r.siteid'))
            ->where('r.doctype', 'SIK')->where('r.status', 'P')->whereIn('s.status', ['P', 'E'])
            ->get(['r.*']);

        foreach ($rows as $reg) {
            $days = SikSafetyReg::config($reg->siteid)['days'];
            $age = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($reg->generated_datetime)->startOfDay());
            // the later reminder first, so a row that missed day 3 does not send two mails on the same run
            foreach (['remind7' => 'remind7_datetime', 'remind3' => 'remind3_datetime'] as $kind => $col) {
                if ($age >= $days[$kind] && $reg->$col === null) {
                    SikSafetyReg::notify($reg, $kind);
                    $stamp = ['remind3_datetime' => now()] + ($kind === 'remind7' ? ['remind7_datetime' => now()] : []);
                    $db->table('trsafetyreg')->where('id', $reg->id)->update($stamp);
                    $sent++;
                    break;
                }
            }
        }

        $this->info("Safety Regulation reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
