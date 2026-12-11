<?php

namespace App\Http\Controllers;

use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantEvent;
use App\Models\User;
use App\Support\TenantRelationScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Dashboard Tenant Relation (DASHTR): the three lists next to Waiting Approval / Approval History.
 *
 *  - Complaint Log:        tenant complaints that are still open (Submitted or On Progress)
 *  - Upcoming Event:       Calendar Event entries running today or later
 *  - Request On Progress:  tenant SIK / SIMKB / SIA requests with status On Progress
 *
 * Every list is limited to the user's sites (TenantRelationScope) and asks for the same role as the page its rows
 * open: ACCESSTR for complaints and events, ACCESSTS for requests (admins: all).
 */
class TenantRelationDashboardController extends Controller
{
    private const CONN = 'mysql5';

    /** tr_complaint.status values that are not finished yet. */
    private const COMPLAINT_OPEN = ['C' => 'Submitted', 'P' => 'On Progress'];

    private const ACTIVITY_LABELS = ['Process' => 'Process Complaint', 'Complete' => 'Completed', 'Cancel' => 'Cancelled'];

    /** doctype => [view, number column, date column, requester column, description column, page] */
    private const REQUESTS = [
        'SIK'   => ['viewtrsik', 'siknbr', 'sikdate', 'requestname', 'workdescription', '/tenant-support/sik'],
        'SIMKB' => ['viewtrsimkb', 'simkbnbr', 'simkbdate', 'requestname', 'workdescription', '/tenant-support/simkb'],
        'SIA'   => ['viewtrsia', 'sianbr', 'siadate', 'requestpenanggungjawab', 'eventtype', '/tenant-support/sia'],
    ];

    /** The KPI card counts; null = the user has no access to that list. */
    public function summaryJson(Request $request)
    {
        abort_unless($request->ajax(), 404);

        return response()->json([
            'data' => [
                'complaints' => $this->can('ACCESSTR') ? $this->complaints()->count() : null,
                'events'     => $this->can('ACCESSTR') ? $this->upcomingEvents()->count() : null,
                'requests'   => $this->can('ACCESSTS') ? $this->requests(array_keys(self::REQUESTS))->count() : null,
            ],
        ]);
    }

    public function complaintJson(Request $request)
    {
        abort_unless($request->ajax(), 404);
        abort_unless($this->can('ACCESSTR'), 403);

        $q = $this->complaints();

        $status = $this->input($request, 'type');
        if (isset(self::COMPLAINT_OPEN[$status])) {
            $q->where('c.status', $status);
        }

        if (($search = $this->input($request, 'search')) !== '') {
            $t = '%' . $search . '%';
            $q->where(fn ($w) => $w->where('c.complaintnbr', 'like', $t)->orWhere('t.storename', 'like', $t)->orWhereRaw(\App\Support\TenantUnit::NAME_SQL.' like ?', [$t])
                ->orWhere('c.description', 'like', $t)->orWhere('k.name', 'like', $t));
        }

        [$page, $perPage] = $this->paging($request);
        $total = (clone $q)->count();

        // the longest-waiting first: that is what needs chasing
        $rows = $q->orderBy('c.complaintdate')->orderBy('c.id')->forPage($page, $perPage)->get([
            'c.id', 'c.complaintnbr', 'c.complaintdate', 'c.siteid', 's.sitename', 't.storename', \App\Support\TenantUnit::selectName(), 'f.floor',
            'k.name as category', 'c.description', 'c.status',
        ]);

        // latest step of each complaint on this page (attachment uploads are not steps)
        $last = DB::connection(self::CONN)->table('tr_complaint_activity')
            ->whereIn('complaintnbr', $rows->pluck('complaintnbr')->all())
            ->where('activitytype', '!=', 'Upload Attachment')
            ->orderBy('created_datetime')
            ->get(['complaintnbr', 'activitytype', 'activity_date', 'activity_description', 'created_user', 'created_name', 'created_datetime'])
            ->keyBy('complaintnbr'); // later rows overwrite earlier ones

        $data = $rows->map(function ($r) use ($last) {
            $a = $last->get($r->complaintnbr);

            return [
                'number'      => $r->complaintnbr,
                'url'         => '/tenant-support/complaint?open=' . Hashids::encode($r->id),
                'date'        => substr((string) $r->complaintdate, 0, 10),
                'days'        => $this->daysSince($r->complaintdate),
                'site'        => $r->sitename ?: $r->siteid,
                'tenant'      => $r->storename,
                'unit'        => trim($r->floor . ' ' . $r->unit),
                'category'    => $r->category,
                'description' => $r->description,
                'status'      => self::COMPLAINT_OPEN[$r->status] ?? $r->status,
                'status_id'   => $r->status,
                'last'        => $a ? [
                    'label' => self::ACTIVITY_LABELS[$a->activitytype] ?? $a->activitytype,
                    'note'  => trim((string) $a->activity_description),
                    'user'  => $a->created_name ?: $a->created_user,
                    'at'    => substr((string) ($a->activity_date ?: $a->created_datetime), 0, 16),
                ] : null,
            ];
        })->values();

        return $this->page($data, $total, $page, $perPage);
    }

    public function eventJson(Request $request)
    {
        abort_unless($request->ajax(), 404);
        abort_unless($this->can('ACCESSTR'), 403);

        $events = $this->upcomingEvents();

        $within = (int) $this->input($request, 'type');
        if ($within > 0) {
            $limit = today()->addDays($within)->toDateString();
            $events = $events->filter(fn ($e) => $e['from'] <= $limit);
        }

        $tenants = TsTenant::query()->whereIn('tenantid', $events->pluck('event.tenantid')->filter()->unique()->values())
            ->get(['id', 'tenantid', 'storename', 'unitid', 'siteid'])->keyBy('tenantid');
        \App\Models\Tenancy\TsTenant::primeUnits($tenants);
        $tenantName = function (TsTenantEvent $e) use ($tenants) {
            if ($e->all_tenant_sites) {
                return TsTenantEvent::allTenantLabel($e->all_tenant_sites);
            }
            $t = $tenants->get($e->tenantid);

            return $t ? $t->storename . ($t->unit ? ' - ' . $t->unit : '') . ($t->siteid ? ' (' . $t->siteid . ')' : '') : '';
        };

        if (($search = $this->input($request, 'search')) !== '') {
            $events = $events->filter(fn ($e) => mb_stripos($e['event']->title . ' ' . $e['event']->location . ' ' . $tenantName($e['event']), $search) !== false);
        }

        [$page, $perPage] = $this->paging($request);
        $total = $events->count();
        $rows = $events->forPage($page, $perPage)->values();

        $categories = TsCategory::query()->where('type', TsTenantEvent::TYPE_CATEGORY)->pluck('name', 'id');
        $creators = User::query()->whereIn('username', $rows->pluck('event.created_user')->filter()->unique()->values())->pluck('name', 'username');
        $today = today();

        $data = $rows->map(function (array $row) use ($tenantName, $categories, $creators, $today) {
            $e = $row['event'];

            return [
                'title'       => $e->title,
                'url'         => '/tenant-support/calendar?event=' . Hashids::encode($e->id) . '&date=' . $row['from'],
                'color'       => $e->color,
                'from'        => $row['from'],
                'start'       => substr((string) $e->start_date, 0, 10),
                'end'         => substr((string) $e->end_date, 0, 10),
                'specific'    => $e->date_mode === 'S',
                'ongoing'     => $row['ongoing'],
                'in_days'     => (int) $today->diffInDays(Carbon::parse($row['from'])),
                'category'    => $categories->get($e->categoryid),
                'location'    => $e->location,
                'tenant'      => $tenantName($e),
                'created_by'  => $creators->get($e->created_user, $e->created_user),
            ];
        })->values();

        return $this->page($data, $total, $page, $perPage);
    }

    public function requestJson(Request $request)
    {
        abort_unless($request->ajax(), 404);
        abort_unless($this->can('ACCESSTS'), 403);

        $type = strtoupper($this->input($request, 'type'));
        $q = $this->requests(isset(self::REQUESTS[$type]) ? [$type] : array_keys(self::REQUESTS));

        if (($search = $this->input($request, 'search')) !== '') {
            $t = '%' . $search . '%';
            $q->where(fn ($w) => $w->where('number', 'like', $t)->orWhere('storename', 'like', $t)
                ->orWhere('requestname', 'like', $t)->orWhere('description', 'like', $t));
        }

        [$page, $perPage] = $this->paging($request);
        $total = (clone $q)->count();

        // the longest-waiting first
        $rows = $q->orderBy('request_date')->orderBy('type')->orderBy('id')->forPage($page, $perPage)->get();

        $waiting = $this->currentApprovers($rows);

        $data = $rows->map(fn ($r) => [
            'type'        => $r->type,
            'number'      => $r->number,
            'url'         => self::REQUESTS[$r->type][5] . '/' . Hashids::encode($r->id),
            'date'        => substr((string) $r->request_date, 0, 10),
            'days'        => $this->daysSince($r->request_date),
            'site'        => $r->sitename ?: $r->siteid,
            'tenant'      => $r->storename,
            'unit'        => trim($r->floor . ' ' . $r->unit),
            'requester'   => $r->requestname,
            'description' => $r->description,
            'start'       => substr((string) $r->startdate, 0, 10),
            'end'         => substr((string) $r->enddate, 0, 10),
            'waiting'     => $waiting->get($r->type . '|' . $r->number . '|' . $r->siteid, ''),
        ])->values();

        return $this->page($data, $total, $page, $perPage);
    }

    private function can(string $role): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->hasRole($role) || $user->isPrimaryAdmin()));
    }

    /** Open complaints on the user's sites. */
    private function complaints()
    {
        $q = DB::connection(self::CONN)->table('tr_complaint as c')
            ->leftJoin('mssite as s', 's.siteid', '=', 'c.siteid')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'c.tenantid')
            ->leftJoin('msunit as tu', 'tu.unitid', '=', 't.unitid')
            ->leftJoin('msfloor as f', 'f.id', '=', 'c.floorid')
            ->leftJoin('mscategory as k', 'k.id', '=', 'c.categoryid')
            ->whereIn('c.status', array_keys(self::COMPLAINT_OPEN));

        if (($sites = TenantRelationScope::siteIds()) !== null) {
            $q->whereIn('c.siteid', $sites ?: ['']);
        }

        return $q;
    }

    /**
     * Events running today or later, soonest first. For a "specific dates" event, `from` is its next chosen day.
     *
     * @return Collection<int, array{event: TsTenantEvent, from: string, ongoing: bool}>
     */
    private function upcomingEvents(): Collection
    {
        $today = today()->toDateString();
        $events = TsTenantEvent::query()->visibleTo()->where('end_date', '>=', $today)->orderBy('start_date')->orderBy('id')->get();
        $dates = TsTenantEvent::specificDates($events);

        return $events->map(function (TsTenantEvent $e) use ($dates, $today) {
            if ($e->date_mode === 'S') {
                $day = ($dates[$e->id] ?? collect())->first(fn ($d) => $d >= $today);

                return $day ? ['event' => $e, 'from' => $day, 'ongoing' => $day === $today] : null;
            }

            $start = substr((string) $e->start_date, 0, 10);

            return ['event' => $e, 'from' => max($start, $today), 'ongoing' => $start <= $today];
        })->filter()->sortBy('from')->values();
    }

    /** One query over the chosen request types: tenant-created, On Progress, on the user's sites. */
    private function requests(array $types)
    {
        $db = DB::connection(self::CONN);
        $sites = TenantRelationScope::siteIds();
        $union = null;

        foreach ($types as $type) {
            [$view, $nbr, $date, $name, $descr] = self::REQUESTS[$type];

            $q = $db->table("{$view} as s")
                ->selectRaw("'{$type}' as type, s.id, s.siteid, s.{$nbr} as number, s.{$date} as request_date, s.sitename, s.storename,
                    s.floor, s.unit, s.{$name} as requestname, s.{$descr} as description, s.startdate, s.enddate")
                ->where('s.status', 'P')
                ->whereExists(fn ($e) => $e->select(DB::raw(1))->from('msusertenant as u')->whereColumn('u.username', 's.created_user'))
                ->when($sites !== null, fn ($w) => $w->whereIn('s.siteid', $sites ?: ['']));

            $union = $union ? $union->unionAll($q) : $q;
        }

        return $db->query()->fromSub($union, 'r');
    }

    /** "type|number|site" => names of the approver(s) whose turn it is. */
    private function currentApprovers(Collection $rows): Collection
    {
        if ($rows->isEmpty()) {
            return collect();
        }

        $steps = DB::connection(self::CONN)->table('trapproval')
            ->whereIn('doctype', $rows->pluck('type')->unique()->values())
            ->whereIn('refnbr', $rows->pluck('number')->unique()->values())
            ->where('accesstype', 'Approve')->where('progressapproval', 1)->where('aprvresult', 'P')->where('status', 'A')
            ->orderBy('nomor')
            ->get(['doctype', 'refnbr', 'siteid', 'username']);

        $split = fn ($v) => array_filter(array_map(fn ($u) => strtolower(trim($u)), explode(',', (string) $v)));
        $usernames = $steps->flatMap(fn ($s) => $split($s->username))->unique()->values();
        $names = $usernames->isEmpty() ? collect() : User::query()->whereIn(DB::raw('lower(username)'), $usernames->all())
            ->pluck('name', 'username')->mapWithKeys(fn ($n, $u) => [strtolower($u) => $n]);

        return $steps->groupBy(fn ($s) => $s->doctype . '|' . $s->refnbr . '|' . $s->siteid)
            ->map(fn ($group) => $group->flatMap(fn ($s) => $split($s->username))->unique()
                ->map(fn ($u) => $names->get($u, $u))->implode(', '));
    }

    /** Legacy dates are Jakarta local time. */
    private function daysSince($date): ?int
    {
        if (! $date) {
            return null;
        }

        $day = Carbon::parse(substr((string) $date, 0, 10));
        $today = Carbon::parse(now('Asia/Jakarta')->toDateString());

        return max(0, (int) $day->diffInDays($today, false));
    }

    private function input(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /** @return array{0: int, 1: int} [page, per page] */
    private function paging(Request $request): array
    {
        $perPage = (int) $request->query('per_page');

        return [max(1, (int) $request->query('page', 1)), in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10];
    }

    private function page(Collection $data, int $total, int $page, int $perPage)
    {
        return response()->json([
            'data' => $data,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'from' => $total ? (($page - 1) * $perPage) + 1 : 0,
            'to' => $total ? min($page * $perPage, $total) : 0,
        ]);
    }
}
