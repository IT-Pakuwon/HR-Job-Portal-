<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Operation Non Teknik > Action Plan: bell reminders for the planned dates that are still open.
 * A date shows up 3 days before it (H-3) and stays, with an updated text, at H, H+3 and H+7 (and after) until it is marked Done
 * (or the date / item is removed). Nothing is stored: the list is rebuilt from tr_action_plan_date on every poll, so a Done date is gone at once.
 * Who gets it: the PIC of the item; an item without a PIC goes to the OPRNONTEKACCESS users of its department and company.
 */
class ActionPlanReminders
{
    private const CONN = 'pgsql7';

    private const MAX = 60;

    public static function remindersFor(User $user): Collection
    {
        $name = strtolower(trim($user->username));
        $isOps = $user->hasRole('OPRNONTEKACCESS');
        $depts = $isOps ? self::departmentsOf($user) : [];
        $cpnies = collect(explode(',', (string) $user->cpny_id))->map(fn ($x) => trim($x))->filter()->all();
        if (! $name) {
            return collect();
        }

        $today = Carbon::today();
        $q = DB::connection(self::CONN)->table('tr_action_plan_date as d')->join('tr_action_plan as p', 'p.id', '=', 'd.plan_id')
            ->where('d.status', 'O')->where('p.status', 'O')
            ->where('d.plan_date', '<=', $today->copy()->addDays(3)->toDateString())
            ->where(function ($w) use ($name, $depts, $cpnies) {
                $w->whereRaw('lower(trim(p.pic)) = ?', [$name]);
                if ($depts && $cpnies) {
                    $w->orWhere(fn ($x) => $x->where(fn ($n) => $n->whereNull('p.pic')->orWhere('p.pic', ''))->whereIn(DB::raw('upper(p.department_id)'), $depts)->whereIn('p.cpny_id', $cpnies));
                }
            })
            ->orderBy('d.plan_date')->limit(self::MAX)
            ->get(['d.id', 'd.plan_date', 'p.name', 'p.department_id', 'p.cpny_id']);

        return $q->map(function ($r) use ($today) {
            $date = Carbon::parse($r->plan_date)->startOfDay();
            $days = (int) $today->diffInDays($date, false); // >0 ahead, 0 today, <0 overdue
            if ($days > 0) {
                [$label, $msg, $at] = ['Action Plan Due Soon', 'Due in '.$days.' day'.($days > 1 ? 's' : '').' ('.$date->format('d M Y').')', $date->copy()->subDays(3)];
            } elseif ($days === 0) {
                [$label, $msg, $at] = ['Action Plan Due Today', 'Planned for today ('.$date->format('d M Y').')', $date];
            } else {
                $late = -$days;
                $stage = $late >= 7 ? 7 : ($late >= 3 ? 3 : 0);
                [$label, $msg, $at] = ['Action Plan Outstanding', 'Overdue '.$late.' day'.($late > 1 ? 's' : '').' (planned '.$date->format('d M Y').')'.($stage ? ' · H+'.$stage : ''), $date->copy()->addDays($stage)];
            }

            return [
                'key'        => 'APLAN_'.$r->id.'_'.($days > 0 ? 'M3' : ($days === 0 ? 'H0' : ($late >= 7 ? 'P7' : ($late >= 3 ? 'P3' : 'P0')))),
                'hid'        => $r->plan_date,
                'docid'      => $r->name,
                'status'     => $days < 0 ? 'AP_OVERDUE' : 'AP_DUE',
                'label'      => $label,
                'message'    => $msg,
                'cpnyid'     => $r->cpny_id,
                'url'        => route('opnonteknik.ap', [], false),
                'href'       => route('opnonteknik.ap', [], false),
                'by'         => null,
                'updated_at' => $at->copy()->setTime(8, 0),
            ];
        })->values();
    }

    /** Operation departments (ms_department.department_opr_id, as used in tr_action_plan.department_id) of the user. */
    private static function departmentsOf(User $user): array
    {
        $iam = collect(explode(',', (string) $user->department_id))->map(fn ($x) => trim($x))->filter()->values();

        return $iam->isEmpty() ? [] : DB::connection('pgsql2')->table('ms_department')->whereIn('department_id', $iam)->whereNotNull('department_opr_id')
            ->pluck('department_opr_id')->map(fn ($x) => strtoupper(trim($x)))->unique()->values()->all();
    }
}
