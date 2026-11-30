<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\PicksTenants;
use App\Models\Tenancy\TsDailyChecklist;
use App\Models\Tenancy\TsFloor;
use App\Models\Tenancy\TsTenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Daily Checklist, for Tenant Relation (ACCESSTR) and admins.
 * Anyone who sees an entry may update its status (with an optional note); only the creator edits or cancels it.
 */
class TsDailyChecklistController extends Controller
{
    use PicksTenants;

    private function authorizeChecklist(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSTR') || $user->isPrimaryAdmin()), 403);
    }

    public function index()
    {
        $this->authorizeChecklist();

        $years = TsDailyChecklist::query()->visibleTo()->selectRaw('distinct year(checklist_date) y')->pluck('y')->map(fn ($y) => (int) $y)
            ->push((int) now()->year)->unique()->sortDesc()->values()->all();

        return view('pages.tenancy.daily-checklist', [
            'years'    => $years,
            'statuses' => TsDailyChecklist::STATUSES,
            // retired floors stay in the list so older entries still show theirs
            'floors'   => TsFloor::query()->orderBy('order')->orderBy('id')->get(['id', 'floor', 'status']),
        ]);
    }

    /** Select2 search of the Tenant Name field. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeChecklist();
        [$results, $more] = $this->searchTenants(trim((string) $request->query('q')), max(1, (int) $request->query('page', 1)));

        return response()->json(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    /** Visible entries joined with the tenant and floor names. */
    private function base()
    {
        return TsDailyChecklist::query()
            ->visibleTo()
            ->leftJoin('mstenant', 'mstenant.id', '=', 'tr_dailychecklist.tenantid')
            ->leftJoin('msfloor', 'msfloor.id', '=', 'tr_dailychecklist.floorid')
            ->select('tr_dailychecklist.*');
    }

    private function withNames($query)
    {
        return $query->addSelect('mstenant.storename', 'mstenant.unit', 'mstenant.siteid as tenant_siteid', 'msfloor.floor as floor_name');
    }

    private function isCreator(TsDailyChecklist $row): bool
    {
        return strcasecmp(trim((string) $row->created_user), trim((string) Auth::user()->username)) === 0;
    }

    private function shape(TsDailyChecklist $r, $names): array
    {
        $creator = $this->isCreator($r);

        return [
            'eid'          => Hashids::encode($r->id),
            'date'         => substr((string) $r->checklist_date, 0, 10),
            'pic'          => $r->pic,
            'tenantid'     => $r->tenantid ? (int) $r->tenantid : null,
            'tenant'       => $r->storename !== null ? $this->tenantLabel((new TsTenant())->forceFill(['storename' => $r->storename, 'unit' => $r->unit, 'siteid' => $r->tenant_siteid])) : '',
            'floorid'      => $r->floorid ? (int) $r->floorid : null,
            'floor'        => $r->floor_name ?? '',
            'subject'      => $r->subject,
            'description'  => $r->description ?? '',
            'remarks'      => $r->remarks ?? '',
            'status'       => $r->status,
            'status_label' => TsDailyChecklist::STATUSES[$r->status] ?? $r->status,
            'created_by'   => $names[$r->created_user] ?? $r->created_user,
            'created_at'   => substr((string) $r->created_datetime, 0, 16),
            'updated_by'   => $r->lastupdate_user ? ($names[$r->lastupdate_user] ?? $r->lastupdate_user) : null,
            'updated_at'   => $r->lastupdate_datetime ? substr((string) $r->lastupdate_datetime, 0, 16) : null,
            'can_status'   => $r->status !== 'X',
            'can_edit'     => $creator && $r->status !== 'X',
            'can_cancel'   => $creator && in_array($r->status, ['O', 'P'], true),
        ];
    }

    private function userNames($rows)
    {
        return User::query()
            ->whereIn('username', $rows->pluck('created_user')->merge($rows->pluck('lastupdate_user'))->filter()->unique()->values())
            ->pluck('name', 'username');
    }

    public function data(Request $request)
    {
        $this->authorizeChecklist();
        $request->validate(['year' => 'nullable|digits:4', 'floorid' => 'nullable|integer']);

        $q = $this->base();
        if ($request->filled('year')) {
            $q->whereBetween('tr_dailychecklist.checklist_date', [$request->year . '-01-01', $request->year . '-12-31']);
        }
        if ($request->filled('floorid')) {
            $q->where('tr_dailychecklist.floorid', (int) $request->floorid);
        }
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $q->where(fn ($w) => $w->where('tr_dailychecklist.subject', 'like', $term)->orWhere('tr_dailychecklist.pic', 'like', $term)
                ->orWhere('tr_dailychecklist.description', 'like', $term)->orWhere('tr_dailychecklist.remarks', 'like', $term)
                ->orWhere('mstenant.storename', 'like', $term)->orWhere('tr_dailychecklist.created_user', 'like', $term));
        }

        // the cards count every status under the same filters
        $counts = (clone $q)->select('tr_dailychecklist.status')->selectRaw('count(*) n')->groupBy('tr_dailychecklist.status')->pluck('n', 'status');
        $counts = ['ALL' => (int) $counts->sum()]
            + collect(TsDailyChecklist::STATUSES)->mapWithKeys(fn ($label, $key) => [$key => (int) ($counts[$key] ?? 0)])->all();

        if ($request->filled('status') && $request->status !== 'ALL') {
            $q->where('tr_dailychecklist.status', $request->status);
        }

        $total   = (clone $q)->count();
        $perPage = min(max((int) $request->input('per_page', 15), 10), 100);
        $page    = max((int) $request->input('page', 1), 1);

        $sortable = [
            'date' => 'tr_dailychecklist.checklist_date', 'subject' => 'tr_dailychecklist.subject', 'tenant' => 'mstenant.storename',
            'floor' => 'msfloor.order', 'pic' => 'tr_dailychecklist.pic', 'status' => 'tr_dailychecklist.status', 'created_by' => 'tr_dailychecklist.created_user',
        ];
        if (isset($sortable[$request->sort])) {
            $q->orderBy($sortable[$request->sort], $request->dir === 'asc' ? 'asc' : 'desc');
        } else {
            $q->orderByDesc('tr_dailychecklist.checklist_date');
        }

        $rows = $this->withNames($q)->orderByDesc('tr_dailychecklist.id')->forPage($page, $perPage)->get();
        $names = $this->userNames($rows);

        return response()->json([
            'data'   => $rows->map(fn ($r) => $this->shape($r, $names))->values(),
            'counts' => $counts,
            'total'  => $total,
        ]);
    }

    private function find(string $eid): TsDailyChecklist
    {
        return $this->withNames($this->base())->where('tr_dailychecklist.id', Hashids::decode($eid)[0] ?? 0)->firstOrFail();
    }

    private function detail(int $id): array
    {
        $row = $this->withNames($this->base())->where('tr_dailychecklist.id', $id)->firstOrFail();

        $activities = DB::connection('mysql5')->table('tr_dailychecklist_activity')
            ->where('checklistid', $id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => [
                'type'  => $a->activitytype,
                'from'  => $a->status_from ? (TsDailyChecklist::STATUSES[$a->status_from] ?? $a->status_from) : null,
                'to'    => TsDailyChecklist::STATUSES[$a->status] ?? $a->status,
                'status' => $a->status,
                'note'  => (string) $a->note,
                'user'  => $a->created_name ?: $a->created_user,
                'time'  => substr((string) $a->created_datetime, 0, 16),
            ])->values();

        return $this->shape($row, $this->userNames(collect([$row]))) + ['activities' => $activities];
    }

    public function show(string $eid)
    {
        $this->authorizeChecklist();

        return response()->json(['data' => $this->detail($this->find($eid)->id)]);
    }

    private function input(Request $request, ?TsDailyChecklist $row = null): array
    {
        $data = $request->validate([
            'date'        => 'required|date_format:Y-m-d',
            'pic'         => 'required|string|max:100',
            'tenantid'    => 'nullable|integer',
            'floorid'     => 'nullable|integer',
            'subject'     => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'remarks'     => 'nullable|string|max:5000',
        ], [], [
            'date' => 'Date', 'pic' => 'PIC Checklist', 'tenantid' => 'Tenant Name', 'floorid' => 'Floor',
            'subject' => 'Subject', 'description' => 'Deskripsi', 'remarks' => 'Remarks',
        ]);

        // a tenant or floor already saved on the entry stays valid even if it was retired since
        $tenantId = $data['tenantid'] ?? null;
        $sameTenant = $row && (int) $row->tenantid === (int) $tenantId;
        $tenant = $tenantId && ! $sameTenant ? $this->tenants()->find($tenantId) : null;
        abort_if($tenantId && ! $sameTenant && ! $tenant, 422, 'Tenant tersebut di luar akses Anda.');

        $floorId = $data['floorid'] ?? null;
        abort_if(
            $floorId && (int) $row?->floorid !== (int) $floorId && ! TsFloor::query()->where('id', $floorId)->where('status', 'A')->exists(),
            422,
            'Pilih Floor yang tersedia.'
        );

        $columns = [
            'checklist_date' => $data['date'],
            'pic'            => $data['pic'],
            'tenantid'       => $tenantId,
            'floorid'        => $floorId,
            'subject'        => $data['subject'],
            'description'    => $data['description'] ?? null,
            'remarks'        => $data['remarks'] ?? null,
        ];

        // the sites that see the entry follow the tenant; without one, the creator's sites
        if (! $sameTenant) {
            $columns['siteids'] = $tenant ? $tenant->siteid : (implode(',', $this->ownSiteIds()) ?: null);
        }

        return $columns;
    }

    private function log(int $id, string $type, ?string $from, string $to, ?string $note = null): void
    {
        DB::connection('mysql5')->table('tr_dailychecklist_activity')->insert([
            'checklistid'      => $id,
            'activitytype'     => $type,
            'status_from'      => $from,
            'status'           => $to,
            'note'             => trim((string) $note) ?: null,
            'created_user'     => Auth::user()->username,
            'created_name'     => Auth::user()->name,
            'created_datetime' => now(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeChecklist();
        $status = $request->validate(['status' => 'required|in:' . implode(',', TsDailyChecklist::WORKING)], [], ['status' => 'Status'])['status'];
        $columns = $this->input($request);

        $id = DB::connection('mysql5')->transaction(function () use ($columns, $status) {
            $row = TsDailyChecklist::create($columns + [
                'status'           => $status,
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);
            $this->log($row->id, 'Created', null, $status);

            return $row->id;
        });

        return response()->json(['message' => 'Daily checklist disimpan', 'data' => $this->detail($id)]);
    }

    /**
     * Runs a change on a locked row, so two people cannot move the same entry at once.
     * $change returns the columns to save after its own checks and writes the log.
     */
    private function change(string $eid, bool $creatorOnly, \Closure $change): int
    {
        $id = $this->find($eid)->id;

        DB::connection('mysql5')->transaction(function () use ($id, $creatorOnly, $change) {
            $row = TsDailyChecklist::query()->lockForUpdate()->findOrFail($id);
            abort_if($creatorOnly && ! $this->isCreator($row), 403, 'Hanya pembuat yang dapat mengubah atau membatalkannya.');
            abort_if($row->status === 'X', 409, 'Daily checklist ini sudah dibatalkan.');

            $row->update($change($row) + [
                'lastupdate_user'     => Auth::user()->username,
                'lastupdate_datetime' => now(),
            ]);
        });

        return $id;
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $columns = $this->input($request, $this->find($eid));

        $id = $this->change($eid, true, function (TsDailyChecklist $row) use ($columns) {
            $this->log($row->id, 'Edited', null, $row->status);

            return $columns;
        });

        return response()->json(['message' => 'Daily checklist diperbarui', 'data' => $this->detail($id)]);
    }

    public function updateStatus(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $in = $request->validate([
            'status' => 'required|in:' . implode(',', TsDailyChecklist::WORKING),
            'note'   => 'nullable|string|max:1000',
        ]);

        $id = $this->change($eid, false, function (TsDailyChecklist $row) use ($in) {
            abort_if($row->status === $in['status'], 409, 'Status sudah ' . TsDailyChecklist::STATUSES[$in['status']] . '.');
            $this->log($row->id, 'Status', $row->status, $in['status'], $in['note'] ?? null);

            return ['status' => $in['status']];
        });

        return response()->json(['message' => 'Status diperbarui', 'data' => $this->detail($id)]);
    }

    public function cancel(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $in = $request->validate(['note' => 'nullable|string|max:1000']);

        $id = $this->change($eid, true, function (TsDailyChecklist $row) use ($in) {
            abort_unless(in_array($row->status, ['O', 'P'], true), 409, 'Hanya yang Open atau In Progress yang dapat dibatalkan.');
            $this->log($row->id, 'Cancel', $row->status, 'X', $in['note'] ?? null);

            return ['status' => 'X'];
        });

        return response()->json(['message' => 'Daily checklist dibatalkan', 'data' => $this->detail($id)]);
    }
}
