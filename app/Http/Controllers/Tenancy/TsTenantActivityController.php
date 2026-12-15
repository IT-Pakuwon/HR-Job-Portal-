<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\NumbersTrLog;
use App\Http\Controllers\Traits\PicksTenants;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsFloor;
use App\Models\Tenancy\TsSite;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Tenant Activity Log, only for Tenant Relation (ACCESSTR).
 * Entries are shared within the user's sites; only the creator edits or deletes one.
 */
class TsTenantActivityController extends Controller
{
    use PicksTenants, NumbersTrLog;

    /** List tabs; the first one is the default. */
    private const PERIODS = ['upcoming', 'past', 'all'];

    private function authorizeLog(): void
    {
        abort_unless(Auth::user()?->hasRole('ACCESSTR'), 403);
    }

    public function index()
    {
        $this->authorizeLog();
        return $this->page();
    }

    /** The entry's own address: the list with its popup already open. */
    public function show(string $eid)
    {
        $this->authorizeLog();

        return $this->page()->with('openEntry', $this->detail($this->find($eid)->id));
    }

    private function page()
    {

        return view('pages.tenancy.activity-log', [
            // retired types and floors stay in the list so older entries still show theirs
            'types'       => TsCategory::query()->where('type', TsTenantActivity::TYPE_CATEGORY)->orderBy('name')->get(['id', 'name', 'status']),
            'sites'       => \App\Models\Tenancy\TsSite::query()->when(\App\Support\TenantRelationScope::filterSiteIds() !== null, fn ($q) => $q->whereIn('siteid', $this->ownSiteIds()))->orderBy('sitename')->get(['siteid', 'sitename']),
            'floors'      => TsFloor::query()->orderBy('order')->orderBy('id')->get(['id', 'floor', 'status']),
            'chargeable'  => TsTenantActivity::CHARGEABLE,
            'chargeTypes' => TsTenantActivity::CHARGE_TYPES,
        ]);
    }

    /** Select2 search of the Tenant Name field. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeLog();
        [$results, $more] = $this->searchTenants($this->searchTerm($request), max(1, (int) $request->query('page', 1)));

        return response()->json(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    /** Visible entries joined with the tenant, floor and activity type names. */
    private function base()
    {
        return TsTenantActivity::query()
            ->visibleTo()
            ->leftJoin('mstenant', 'mstenant.tenantid', '=', 'tr_tenantactivity.tenantid')
            ->leftJoin('msunit as tu', 'tu.unitid', '=', 'mstenant.unitid')
            ->leftJoin('msfloor', 'msfloor.id', '=', 'tr_tenantactivity.floorid')
            ->leftJoin('mscategory', 'mscategory.id', '=', 'tr_tenantactivity.activitytypeid')
            ->select('tr_tenantactivity.*');
    }

    private function withNames($query)
    {
        return $query->addSelect('mstenant.storename', \App\Support\TenantUnit::selectName(), 'mstenant.siteid as tenant_siteid', 'msfloor.floor as floor_name', 'mscategory.name as type_name');
    }

    private function isCreator(TsTenantActivity $row): bool
    {
        return strcasecmp(trim((string) $row->created_user), trim((string) Auth::user()->username)) === 0;
    }

    /** An activity can be deleted until its last date has passed. */
    private function canDelete(TsTenantActivity $row): bool
    {
        return substr((string) $row->end_date, 0, 10) >= today()->toDateString();
    }

    private function shapeAll($rows)
    {
        $dates = TsTenantActivity::specificDates($rows);
        $sites = TsSite::query()->pluck('sitename', 'siteid');
        $names = User::query()
            ->whereIn('username', $rows->pluck('created_user')->merge($rows->pluck('lastupdate_user'))->filter()->unique()->values())
            ->pluck('name', 'username');

        return $rows->map(fn (TsTenantActivity $r) => [
            'eid'              => Hashids::encode($r->id),
            'docnbr'           => (string) $r->docnbr,
            'date_mode'        => $r->date_mode,
            'start_date'       => substr((string) $r->start_date, 0, 10),
            'end_date'         => substr((string) $r->end_date, 0, 10),
            'dates'            => $dates[$r->id] ?? [],
            'tenantid'         => (string) $r->tenantid,
            'tenant'           => $r->storename !== null ? $this->tenantLabel((new TsTenant())->forceFill(['storename' => $r->storename, 'unit' => $r->unit, 'siteid' => $r->tenant_siteid])) : '',
            'tenant_name'      => (string) $r->storename,
            'tenant_info'      => implode(' · ', array_filter([$r->unit ? 'Unit ' . $r->unit : null, $sites[$r->tenant_siteid] ?? $r->tenant_siteid])),
            'floorid'          => $r->floorid ? (int) $r->floorid : null,
            'floor'            => $r->floor_name ?? '',
            'activitytypeid'   => (int) $r->activitytypeid,
            'activity_type'    => $r->type_name ?? '',
            'description'      => $r->description ?? '',
            'visitor_count'    => $r->visitor_count === null ? null : (int) $r->visitor_count,
            'chargeable'       => $r->chargeable ?? '',
            'chargeable_label' => TsTenantActivity::CHARGEABLE[$r->chargeable] ?? '',
            'charge_type'      => $r->charge_type ?? '',
            'charge_type_label' => TsTenantActivity::CHARGE_TYPES[$r->charge_type] ?? '',
            'nominal'          => $r->nominal === null ? null : (int) $r->nominal,
            'remarks'          => $r->remarks ?? '',
            'created_by'       => $names[$r->created_user] ?? $r->created_user,
            'created_at'       => substr((string) $r->created_datetime, 0, 16),
            'updated_by'       => $r->lastupdate_user ? ($names[$r->lastupdate_user] ?? $r->lastupdate_user) : null,
            'updated_at'       => $r->lastupdate_datetime ? substr((string) $r->lastupdate_datetime, 0, 16) : null,
            'can_edit'         => $this->isCreator($r),
            'can_delete'       => $this->isCreator($r) && $this->canDelete($r),
        ])->values();
    }

    /** Upcoming = not finished yet (running ones included); past = the last date is over. */
    private function inPeriod($query, string $period)
    {
        $today = today()->toDateString();

        return match ($period) {
            'upcoming' => $query->where('tr_tenantactivity.end_date', '>=', $today),
            'past'     => $query->where('tr_tenantactivity.end_date', '<', $today),
            default    => $query,
        };
    }

    public function data(Request $request)
    {
        $this->authorizeLog();
        $request->validate(['typeid' => 'nullable|integer', 'floorid' => 'nullable|integer', 'siteid' => 'nullable|string|max:5', 'search' => 'nullable|string|max:200', 'status' => 'nullable|string', 'tenantid' => 'nullable|string']);

        $q = $this->base()->when(\App\Support\TenantRelationScope::adminMyList(), fn ($q) => $q->visibleTo(null, true));
        if ($request->filled('tenantid')) {
            $q->where('tr_tenantactivity.tenantid', $request->tenantid);
        }
        if ($request->filled('typeid')) {
            $q->where('tr_tenantactivity.activitytypeid', (int) $request->typeid);
        }
        if ($request->filled('siteid')) {
            $q->where('tr_tenantactivity.siteid', trim((string) $request->siteid));
        }
        if ($request->filled('floorid')) {
            $q->where('tr_tenantactivity.floorid', (int) $request->floorid);
        }
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $q->where(fn ($w) => $w->where('tr_tenantactivity.docnbr', 'like', $term)->orWhere('mstenant.storename', 'like', $term)->orWhereRaw(\App\Support\TenantUnit::NAME_SQL.' like ?', [$term])
                ->orWhere('mscategory.name', 'like', $term)->orWhere('tr_tenantactivity.description', 'like', $term)
                ->orWhere('tr_tenantactivity.remarks', 'like', $term)->orWhere('tr_tenantactivity.created_user', 'like', $term));
        }

        // the cards count every period under the same filters
        $counts = collect(self::PERIODS)->mapWithKeys(fn ($p) => [$p => $this->inPeriod(clone $q, $p)->count()]);

        $period = in_array($request->status, self::PERIODS, true) ? $request->status : self::PERIODS[0];
        $this->inPeriod($q, $period);

        $all     = (int) $request->input('per_page', 10) === -1; // "All"
        $perPage = $all ? PHP_INT_MAX : min(max((int) $request->input('per_page', 10), 10), 100);
        $page    = $all ? 1 : max((int) $request->input('page', 1), 1);

        $sortable = [
            'docnbr' => 'tr_tenantactivity.docnbr', 'date' => 'tr_tenantactivity.start_date', 'tenant' => 'mstenant.storename', 'floor' => 'msfloor.order',
            'activity_type' => 'mscategory.name', 'visitor_count' => 'tr_tenantactivity.visitor_count',
            'chargeable' => 'tr_tenantactivity.chargeable', 'created_by' => 'tr_tenantactivity.created_user',
        ];
        if (isset($sortable[$request->sort])) {
            $q->orderBy($sortable[$request->sort], $request->dir === 'asc' ? 'asc' : 'desc');
        } elseif ($period === 'upcoming') {
            // nearest first: the next day it happens, today for one already running
            $today = today()->toDateString();
            $q->orderByRaw(
                "case when tr_tenantactivity.date_mode = 'S'
                    then (select min(d.activity_date) from tr_tenantactivity_date d where d.activityid = tr_tenantactivity.id and d.activity_date >= ?)
                    else greatest(tr_tenantactivity.start_date, ?) end",
                [$today, $today]
            )->orderBy('tr_tenantactivity.start_date');
        } else {
            $q->orderByDesc('tr_tenantactivity.start_date');
        }

        $rows = $this->withNames($q)->orderByDesc('tr_tenantactivity.id')->when(
            $all,
            fn ($query) => $query,
            fn ($query) => $query->forPage($page, $perPage)
        )->get();

        return response()->json([
            'data'   => $this->shapeAll($rows),
            'counts' => $counts,
            'total'  => $counts[$period],
        ]);
    }

    /** A visible entry by its hashed id. */
    private function find(string $eid): TsTenantActivity
    {
        return TsTenantActivity::query()->visibleTo()->findOrFail(Hashids::decode($eid)[0] ?? 0);
    }

    /** The entry to edit or delete: only its creator may. */
    private function findOwn(string $eid): TsTenantActivity
    {
        $row = $this->find($eid);
        abort_unless($this->isCreator($row), 403, 'Hanya pembuat yang dapat mengubah atau menghapusnya.');

        return $row;
    }

    private function detail(int $id): array
    {
        return $this->shapeAll($this->withNames($this->base())->where('tr_tenantactivity.id', $id)->get())->firstOrFail();
    }

    /** @return array{0: array, 1: string[]}  [columns, chosen days of a "specific dates" entry] */
    private function input(Request $request, ?TsTenantActivity $row = null): array
    {
        $data = $request->validate([
            'date_mode'      => 'required|in:R,S',
            'start_date'     => 'required_if:date_mode,R|nullable|date_format:Y-m-d',
            'end_date'       => 'required_if:date_mode,R|nullable|date_format:Y-m-d|after_or_equal:start_date',
            'dates'          => 'required_if:date_mode,S|nullable|array|max:100',
            'dates.*'        => 'date_format:Y-m-d|distinct',
            'tenantid'       => 'required|string|max:20',
            'floorid'        => 'nullable|integer',
            'activitytypeid' => 'required|integer',
            'description'    => 'nullable|string|max:5000',
            'visitor_count'  => 'nullable|integer|min:0|max:10000000',
            'chargeable'     => 'nullable|in:' . implode(',', array_keys(TsTenantActivity::CHARGEABLE)),
            'charge_type'    => 'required_if:chargeable,C|nullable|in:' . implode(',', array_keys(TsTenantActivity::CHARGE_TYPES)),
            'nominal'        => 'required_if:chargeable,C|nullable|integer|min:0|max:999999999999999',
            'remarks'        => 'nullable|string|max:5000',
        ], [
            'start_date.required_if'  => 'Pilih Tanggal.',
            'end_date.required_if'    => 'Pilih Tanggal.',
            'dates.required_if'       => 'Pilih Tanggal.',
            'charge_type.required_if' => 'Pilih Barter / Compensation.',
            'nominal.required_if'     => 'Isi Nominal.',
        ], [
            'tenantid' => 'Tenant Name', 'floorid' => 'Floor', 'activitytypeid' => 'Activity Type',
            'description' => 'Activity Description', 'visitor_count' => 'Jumlah Pengunjung', 'chargeable' => 'Chargeable',
            'charge_type' => 'Barter / Compensation', 'nominal' => 'Nominal', 'remarks' => 'Remarks',
        ]);

        // a tenant, floor or type already saved on the entry stays valid even if it was retired since
        abort_if(
            (string) $row?->tenantid !== (string) $data['tenantid'] && ! $this->tenants()->where('tenantid', $data['tenantid'])->exists(),
            422,
            'Tenant tersebut di luar akses Anda.'
        );

        $floorId = $data['floorid'] ?? null;
        abort_if(
            $floorId && (int) $row?->floorid !== (int) $floorId && ! TsFloor::query()->where('id', $floorId)->where('status', 'A')->exists(),
            422,
            'Pilih Floor yang tersedia.'
        );

        abort_unless(
            TsCategory::query()
                ->where('id', $data['activitytypeid'])
                ->where('type', TsTenantActivity::TYPE_CATEGORY)
                ->when((int) $data['activitytypeid'] !== (int) $row?->activitytypeid, fn ($q) => $q->where('status', 'A'))
                ->exists(),
            422,
            'Pilih Activity Type.'
        );

        $dates = [];
        if ($data['date_mode'] === 'S') {
            $dates = collect($data['dates'])->unique()->sort()->values()->all();
            [$start, $end] = [$dates[0], end($dates)];
        } else {
            [$start, $end] = [$data['start_date'], $data['end_date']];
        }

        $charged = ($data['chargeable'] ?? null) === 'C';

        return [[
            'date_mode'      => $data['date_mode'],
            'start_date'     => $start,
            'end_date'       => $end,
            'tenantid'       => $data['tenantid'],
            'siteid'         => TsTenant::query()->where('tenantid', $data['tenantid'])->value('siteid'), // follows the tenant
            'floorid'        => $floorId,
            'activitytypeid' => $data['activitytypeid'],
            'description'    => $data['description'] ?? null,
            'visitor_count'  => $data['visitor_count'] ?? null,
            'chargeable'     => $data['chargeable'] ?? null,
            'charge_type'    => $charged ? $data['charge_type'] : null,
            'nominal'        => $charged ? $data['nominal'] : null,
            'remarks'        => $charged ? ($data['remarks'] ?? null) : null,
        ], $dates];
    }

    private function saveDates(int $id, array $dates): void
    {
        $table = fn () => DB::connection('mysql5')->table('tr_tenantactivity_date');

        $table()->where('activityid', $id)->delete();
        if ($dates) {
            $table()->insert(array_map(fn ($d) => ['activityid' => $id, 'activity_date' => $d], $dates));
        }
    }

    public function store(Request $request)
    {
        $this->authorizeLog();
        [$columns, $dates] = $this->input($request);

        $id = DB::connection('mysql5')->transaction(function () use ($columns, $dates) {
            $row = TsTenantActivity::create($columns + [
                'docnbr'           => $this->nextDocnbr('tr_tenantactivity', 'TAC'),
                'status'           => 'A',
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);
            $this->saveDates($row->id, $dates);

            return $row->id;
        });

        return response()->json(['message' => 'Activity log disimpan', 'data' => $this->detail($id)]);
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeLog();
        $row = $this->findOwn($eid);
        [$columns, $dates] = $this->input($request, $row);

        DB::connection('mysql5')->transaction(function () use ($row, $columns, $dates) {
            $row->update($columns + [
                'lastupdate_user'     => Auth::user()->username,
                'lastupdate_datetime' => now(),
            ]);
            $this->saveDates($row->id, $dates);
        });

        return response()->json(['message' => 'Activity log diperbarui', 'data' => $this->detail($row->id)]);
    }

    public function destroy(string $eid)
    {
        $this->authorizeLog();

        $row = $this->findOwn($eid);
        abort_unless($this->canDelete($row), 403, 'Activity tidak dapat dihapus setelah tanggal kegiatan terlewati.');

        $row->update([
            'status'              => 'X',
            'lastupdate_user'     => Auth::user()->username,
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Activity log dihapus']);
    }
}
