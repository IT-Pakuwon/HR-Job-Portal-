<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Fit Out Dashboard (DASHFITOUT): the "Reminder Report" list and the KPI counts next to Waiting Approval / Approval History.
 *
 * A unit is "late" when its PIC Fit Out has not sent a Daily Report for 2 days or more (or never, and the project started 2 or more
 * days ago). The PIC sees his own units; ACCESSFITOUTADMIN / super admin see every unit. Same rule as Tenancy Support > Daily Report.
 */
class FitOutDashboardController extends Controller
{
    private const ACTIVE = ['FITOUT' => 'Under Fit Out', 'RENOVASI' => 'Renovasi', 'PULLOUT' => 'Pull Out'];
    /** days without a report from which a unit is late */
    private const LATE_DAYS = 2;

    public function summaryJson(Request $request)
    {
        abort_unless($request->ajax(), 404);
        if (! $this->allowed()) {
            return response()->json(['data' => ['units' => null, 'late' => null, 'overdue' => null]]);
        }

        $rows = $this->units();

        return response()->json(['data' => [
            'units'   => $rows->count(),
            'late'    => $rows->where('late', true)->count(),
            'overdue' => $rows->filter(fn ($r) => $r['days_left'] !== null && $r['days_left'] < 0)->count(),
        ]]);
    }

    public function reminderJson(Request $request)
    {
        abort_unless($request->ajax(), 404);
        abort_unless($this->allowed(), 403);

        $rows = $this->units();
        $type = $this->input($request, 'type');
        $rows = match ($type) {
            'NEVER' => $rows->filter(fn ($r) => $r['last_date'] === null && $r['late']),
            '5'     => $rows->filter(fn ($r) => $r['late'] && ($r['days_since'] === null || $r['days_since'] >= 5)),
            'ALL'   => $rows,
            default => $rows->where('late', true),
        };

        if (($search = mb_strtolower($this->input($request, 'search'))) !== '') {
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['unit'] . ' ' . $r['tenant'] . ' ' . $r['pic'] . ' ' . $r['mall']), $search));
        }

        // the longest without a report first; never reported = the longest
        $rows = $rows->sortByDesc(fn ($r) => $r['days_since'] ?? 100000)->values();

        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
        $page = max(1, (int) $request->query('page', 1));
        $total = $rows->count();

        return response()->json([
            'data'      => $rows->forPage($page, $perPage)->values(),
            'page'      => $page,
            'per_page'  => $perPage,
            'total'     => $total,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'from'      => $total ? (($page - 1) * $perPage) + 1 : 0,
            'to'        => $total ? min($page * $perPage, $total) : 0,
        ]);
    }

    private function allowed(): bool
    {
        $u = Auth::user();

        return (bool) ($u && $u->canScreen('TSDAILYREPORT'));
    }

    /**
     * Bell items (same shape as DocumentNotificationService): one per unit of the user without a report for 2 days or more.
     * The key carries today's date, so a reminder that was dismissed comes back the next day while the report is still missing.
     */
    public static function remindersFor(\App\Models\User $user): Collection
    {
        if (! $user->canScreen('TSDAILYREPORT')) {
            return collect();
        }
        $today = Carbon::today();

        $revise = (new self)->reviseRequests($user);

        return (new self)->units($user)->where('late', true)->map(fn ($r) => [
            'key'        => 'FOREP_' . $r['unit'] . '_' . $today->format('Ymd'),
            'hid'        => $r['unit'],
            'docid'      => $r['unit'] . ($r['tenant'] ? ' · ' . $r['tenant'] : ''),
            'status'     => 'FO_REPORT',
            'label'      => 'Daily Report Missing',
            'message'    => $r['last_date']
                ? 'No report for ' . $r['days_since'] . ' days (last: ' . Carbon::parse($r['last_date'])->format('d M Y') . ')'
                : 'No Daily Report yet',
            'cpnyid'     => null,
            'url'        => '/tenant-support/daily-report',
            'href'       => '/tenant-support/daily-report',
            'by'         => null,
            'updated_at' => $today->copy()->setTime(8, 0),
        ])->values()->concat($revise);
    }

    /** "Revise this" comments of the mall admin on reports of the user's units that were not edited since. */
    private function reviseRequests(\App\Models\User $user): Collection
    {
        $unitIds = $this->units($user)->pluck('unitid')->all();
        if (! $unitIds || $this->isAdmin($user)) {
            return collect();
        }
        $rows = DB::connection('pgsql7')->table('tr_daily_report_comment as c')->join('tr_daily_report as r', 'r.id', '=', 'c.report_id')
            ->where('c.kind', 'R')->where('r.status', 'A')->whereIn('r.unit_id', $unitIds)
            ->whereRaw('c.created_at > COALESCE(r.updated_at, r.created_at)')
            ->get(['c.id', 'c.body', 'c.created_by', 'c.created_at', 'r.unit_code', 'r.report_date']);

        return $rows->map(fn ($c) => [
            'key' => 'FOREV_' . $c->id, 'hid' => $c->unit_code, 'docid' => $c->unit_code . ' · ' . $c->report_date, 'status' => 'FO_REPORT',
            'label' => 'Report: Revise This', 'message' => $c->body, 'cpnyid' => null, 'url' => '/tenant-support/daily-report', 'href' => '/tenant-support/daily-report',
            'by' => $c->created_by, 'updated_at' => $c->created_at,
        ])->values();
    }

    private function isAdmin(?\App\Models\User $u = null): bool
    {
        $u ??= Auth::user();

        return $u->isPrimaryAdmin() || $u->hasRole('ACCESSFITOUTADMIN');
    }

    /** Fit Out units of this user with their last report of the tenant that is in the unit now. */
    private function units(?\App\Models\User $user = null): Collection
    {
        $user ??= Auth::user();
        $q = DB::connection('mysql5')->table('msunit as u')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->leftJoin('mstenantlease as l', fn ($j) => $j->on('l.tenantid', '=', 't.tenantid')->where('l.is_current', 1)->where('l.status', 'A'))
            ->where('u.status', 'A')->whereIn('u.unitstatus', array_keys(self::ACTIVE))
            ->select('u.unitid', 'u.unitcode', 'u.floorname', 'u.siteid', 'u.unitstatus', 'u.tenantid', 't.storename', 'l.pic_fo', 'l.project_start', 'l.project_end');
        if (! $this->isAdmin($user)) {
            $today = Carbon::today()->toDateString();
            $backup = DB::connection('pgsql7')->table('tr_fitout_backup_pic')->where('status', 'A')->where('username', $user->username)
                ->where('start_date', '<=', $today)->where('end_date', '>=', $today)->pluck('unit_id')->all();
            $q->where(fn ($w) => $w->where('l.pic_fo', $user->username)->when($backup, fn ($x) => $x->orWhereIn('u.unitid', $backup)));
        }
        $units = $q->orderBy('u.siteid')->orderBy('u.unitcode')->get();
        if ($units->isEmpty()) {
            return collect();
        }

        $last = DB::connection('pgsql7')->table('tr_daily_report')->where('status', 'A')
            ->whereIn('unit_id', $units->pluck('unitid')->all())
            ->orderByDesc('report_date')->get(['unit_id', 'tenant_id', 'report_date', 'progress'])
            ->filter(fn ($r) => $r->tenant_id === ($units->firstWhere('unitid', $r->unit_id)->tenantid ?? null))
            ->unique('unit_id')->keyBy('unit_id');

        $malls = DB::connection('pgsql')->table('ms_site')->whereNotNull('tenancy_site_id')->get(['tenancy_site_id', 'site_name'])
            ->mapWithKeys(fn ($s) => [trim($s->tenancy_site_id) => $s->site_name]);
        $today = Carbon::today();

        return $units->map(function ($u) use ($last, $malls, $today) {
            $l = $last[$u->unitid] ?? null;
            $since = $l ? (int) Carbon::parse($l->report_date)->diffInDays($today) : null;
            $started = $u->project_start ? Carbon::parse($u->project_start)->lte($today->copy()->subDays(self::LATE_DAYS)) : true;
            $end = $u->project_end ? Carbon::parse($u->project_end)->startOfDay() : null;

            return [
                'unitid'        => $u->unitid,
                'mall'          => $malls[trim($u->siteid)] ?? $u->siteid,
                'unit'          => $u->unitcode,
                'floor'         => $u->floorname,
                'tenant'        => $u->storename ?: '',
                'status'        => self::ACTIVE[$u->unitstatus] ?? $u->unitstatus,
                'status_id'     => $u->unitstatus,
                'pic'           => $u->pic_fo ?: '',
                'last_date'     => $l?->report_date,
                'last_progress' => $l ? (int) $l->progress : null,
                'days_since'    => $since,
                'late'          => $l ? $since >= self::LATE_DAYS : $started,
                'start'         => $u->project_start ? substr((string) $u->project_start, 0, 10) : null,
                'end'           => $end?->toDateString(),
                'days_left'     => $end ? (int) $today->diffInDays($end, false) : null,
                'url'           => '/tenant-support/daily-report',
            ];
        });
    }

    private function input(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
