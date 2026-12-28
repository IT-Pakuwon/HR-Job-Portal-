<?php

namespace App\Services;

use App\Models\User;
use App\Support\DailyReportRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Operation Non Teknik > Daily Parking / Housekeeping / Security: bell reminder for every Rejected daily report whose day has no live
 * report since (the Job List on each list page). Nothing is stored: the list is rebuilt on every poll, so it is gone once the report is created again.
 * Who gets it: the creator of the rejected report, and the users of the same company whose department is the creator's department.
 */
class DailyJobReminders
{
    private const CONN = 'pgsql7';

    private const MAX = 40;

    /** table => [rule department, label, list route] */
    private const SCREENS = [
        'tr_pkr_daily' => ['CARPARK', 'Daily Parking', 'opnonteknik.daily'],
        'tr_hk_daily' => ['HOUSEKEEPING', 'Daily Housekeeping', 'opnonteknik.hk'],
        'tr_sc_daily' => ['SECURITY', 'Daily Security', 'opnonteknik.sc'],
    ];

    public static function remindersFor(User $user): Collection
    {
        $me = strtolower(trim((string) $user->username));
        $cpnies = $user->scopedCompanyIds();
        if (! $me || ! $cpnies) {
            return collect();
        }
        $myDepts = array_map('strtoupper', $user->scopedDepartmentIds());
        $db = DB::connection(self::CONN);
        $out = collect();

        foreach (self::SCREENS as $table => [$rule, $label, $route]) {
            $deadline = DailyReportRule::editDeadline($rule);
            $hasDept = Schema::connection(self::CONN)->hasColumn($table, 'created_department');
            $rows = $db->table($table.' as r')->where('r.status', 'R')->whereIn('r.cpny_id', $cpnies)
                ->where('r.report_date', '<=', DailyReportRule::maxDate($rule))
                ->when($deadline, fn ($q, $d) => $q->where('r.report_date', '>=', $d))
                ->whereNotExists(fn ($s) => $s->from($table.' as l')->whereColumn('l.cpny_id', 'r.cpny_id')->whereColumn('l.department_id', 'r.department_id')
                    ->whereColumn('l.report_date', 'r.report_date')->whereNotIn('l.status', ['X', 'R']))
                ->orderByDesc('r.id')->limit(self::MAX * 3)
                ->get(array_merge(['r.id', 'r.doc_no', 'r.cpny_id', 'r.report_date', 'r.created_by', 'r.updated_at'], $hasDept ? ['r.created_department'] : []))
                ->unique(fn ($r) => $r->cpny_id.'|'.$r->report_date)   // one job per company + day (the latest rejection)
                ->filter(fn ($r) => strtolower(trim((string) $r->created_by)) === $me
                    || ($hasDept && $r->created_department && $user->hasRole('USERACCESS') && in_array(strtoupper($r->created_department), $myDepts, true)));

            foreach ($rows as $r) {
                $date = substr((string) $r->report_date, 0, 10);
                $out->push([
                    'key'        => 'DJOB_'.$table.'_'.$r->id,
                    'hid'        => $date,
                    'docid'      => $r->doc_no,
                    'status'     => 'DAILY_JOB',
                    'label'      => $label.' Rejected',
                    'message'    => 'Report of '.date('d M Y', strtotime($date)).' ('.$r->cpny_id.') was rejected. Create it again.',
                    'cpnyid'     => $r->cpny_id,
                    'url'        => route($route, [], false),
                    'href'       => route($route, [], false),
                    'by'         => null,
                    'updated_at' => \Carbon\Carbon::parse($r->updated_at ?? now()),
                ]);
            }
        }

        return $out->take(self::MAX)->values();
    }
}
