<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\NumbersTrLog;
use App\Http\Controllers\Traits\PicksTenants;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsFloor;
use App\Models\Tenancy\TsSite;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantViolation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Violation Log, for Tenant Relation (ACCESSTR) and admins.
 * Entries are shared within the user's sites; only the creator edits or deletes one.
 */
class TsViolationLogController extends Controller
{
    use PicksTenants, UploadsToGcs, NumbersTrLog;

    private const MAX_PHOTOS = 10;
    private const PHOTO_MAX_KB = 5120; // the browser shrinks large photos before sending them

    private function authorizeLog(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSTR') || $user->isPrimaryAdmin()), 403);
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

        return view('pages.tenancy.violation-log', [
            // retired categories and floors stay in the list so older entries still show theirs
            'categories' => TsCategory::query()->where('type', TsTenantViolation::TYPE_CATEGORY)->orderBy('name')->get(['id', 'name', 'status']),
            'sites'      => \App\Models\Tenancy\TsSite::query()->when(\App\Support\TenantRelationScope::filterSiteIds() !== null, fn ($q) => $q->whereIn('siteid', $this->ownSiteIds()))->orderBy('sitename')->get(['siteid', 'sitename']),
            'floors'     => TsFloor::query()->orderBy('order')->orderBy('id')->get(['id', 'floor', 'status']),
            'actions'    => TsTenantViolation::ACTIONS,
            'maxPhotos'  => self::MAX_PHOTOS,
        ]);
    }

    /** Select2 search of the Tenant Name field. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeLog();
        [$results, $more] = $this->searchTenants($this->searchTerm($request), max(1, (int) $request->query('page', 1)));

        return response()->json(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    /** Visible entries joined with the tenant, floor and category names. */
    private function base()
    {
        return TsTenantViolation::query()
            ->visibleTo()
            ->leftJoin('mstenant', 'mstenant.tenantid', '=', 'tr_tenantviolation.tenantid')
            ->leftJoin('msunit as tu', 'tu.unitid', '=', 'mstenant.unitid')
            ->leftJoin('msfloor', 'msfloor.id', '=', 'tr_tenantviolation.floorid')
            ->leftJoin('mscategory', 'mscategory.id', '=', 'tr_tenantviolation.categoryid')
            ->select('tr_tenantviolation.*');
    }

    private function withNames($query)
    {
        return $query->addSelect('mstenant.storename', \App\Support\TenantUnit::selectName(), 'mstenant.siteid as tenant_siteid', 'msfloor.floor as floor_name', 'mscategory.name as category_name');
    }

    private function isCreator(TsTenantViolation $row): bool
    {
        return strcasecmp(trim((string) $row->created_user), trim((string) Auth::user()->username)) === 0;
    }

    /** A violation can be deleted until 7 days after its date (H+7). */
    private function canDelete(TsTenantViolation $row): bool
    {
        return today()->lte(\Illuminate\Support\Carbon::parse(substr((string) $row->violation_date, 0, 10))->addDays(7));
    }

    private function photoRows()
    {
        return DB::connection('mysql5')->table('msattachment')
            ->where('doctype', TsTenantViolation::PHOTO_DOCTYPE)
            ->where('status', 'A');
    }

    private function photoObject($att): string
    {
        return "att-wps/{$att->siteid}/" . TsTenantViolation::PHOTO_DOCTYPE . "/{$att->period}/{$att->refnbr}/{$att->filename}";
    }

    private function shapeAll($rows)
    {
        $sites = TsSite::query()->pluck('sitename', 'siteid');
        $names = User::query()
            ->whereIn('username', $rows->pluck('created_user')->merge($rows->pluck('lastupdate_user'))->filter()->unique()->values())
            ->pluck('name', 'username');
        $photos = $this->photoRows()
            ->whereIn('refnbr', $rows->map(fn ($r) => TsTenantViolation::photoRef($r->id))->all())
            ->orderBy('id')
            ->get(['id', 'refnbr', 'name'])
            ->groupBy('refnbr');

        return $rows->map(fn (TsTenantViolation $r) => [
            'eid'          => Hashids::encode($r->id),
            'docnbr'       => (string) $r->docnbr,
            'date'        => substr((string) $r->violation_date, 0, 10),
            'tenantid'     => (string) $r->tenantid,
            'tenant'       => $r->storename !== null ? $this->tenantLabel((new TsTenant())->forceFill(['storename' => $r->storename, 'unit' => $r->unit, 'siteid' => $r->tenant_siteid])) : '',
            'tenant_name'  => (string) $r->storename,
            'tenant_info'  => implode(' · ', array_filter([$r->unit ? 'Unit ' . $r->unit : null, $sites[$r->tenant_siteid] ?? $r->tenant_siteid])),
            'floorid'      => $r->floorid ? (int) $r->floorid : null,
            'floor'        => $r->floor_name ?? '',
            'categoryid'   => (int) $r->categoryid,
            'category'     => $r->category_name ?? '',
            'take_action'  => $r->take_action,
            'action_label' => TsTenantViolation::ACTIONS[$r->take_action] ?? $r->take_action,
            'charge_amount' => $r->take_action === 'C' && $r->charge_amount !== null ? (int) round((float) $r->charge_amount) : '',
            'remarks'      => $r->remarks ?? '',
            'photos'       => ($photos[TsTenantViolation::photoRef($r->id)] ?? collect())->map(fn ($p) => [
                'aeid' => Hashids::encode($p->id),
                'name' => $p->name,
                'url'  => route('tenantsupport.violationlog.photo', Hashids::encode($p->id)),
            ])->values(),
            'created_by'   => $names[$r->created_user] ?? $r->created_user,
            'created_at'   => substr((string) $r->created_datetime, 0, 16),
            'updated_by'   => $r->lastupdate_user ? ($names[$r->lastupdate_user] ?? $r->lastupdate_user) : null,
            'updated_at'   => $r->lastupdate_datetime ? substr((string) $r->lastupdate_datetime, 0, 16) : null,
            'can_edit'     => $this->isCreator($r),
            'can_delete'   => $this->isCreator($r) && $this->canDelete($r),
        ])->values();
    }

    public function data(Request $request)
    {
        $this->authorizeLog();
        $request->validate(['categoryid' => 'nullable|integer', 'floorid' => 'nullable|integer', 'siteid' => 'nullable|string|max:5', 'search' => 'nullable|string|max:200', 'status' => 'nullable|string', 'tenantid' => 'nullable|string']);

        $q = $this->base()->when(\App\Support\TenantRelationScope::adminMyList(), fn ($q) => $q->visibleTo(null, true));
        if ($request->filled('tenantid')) {
            $q->where('tr_tenantviolation.tenantid', $request->tenantid);
        }
        if ($request->filled('categoryid')) {
            $q->where('tr_tenantviolation.categoryid', (int) $request->categoryid);
        }
        if ($request->filled('siteid')) {
            $q->where('tr_tenantviolation.siteid', trim((string) $request->siteid));
        }
        if ($request->filled('floorid')) {
            $q->where('tr_tenantviolation.floorid', (int) $request->floorid);
        }
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $q->where(fn ($w) => $w->where('tr_tenantviolation.docnbr', 'like', $term)->orWhere('mstenant.storename', 'like', $term)->orWhereRaw(\App\Support\TenantUnit::NAME_SQL.' like ?', [$term])
                ->orWhere('mscategory.name', 'like', $term)->orWhere('tr_tenantviolation.remarks', 'like', $term)
                ->orWhere('tr_tenantviolation.created_user', 'like', $term));
        }

        // the cards count every action under the same filters
        $counts = (clone $q)->select('tr_tenantviolation.take_action')->selectRaw('count(*) n')->groupBy('tr_tenantviolation.take_action')->pluck('n', 'take_action');
        $counts = ['ALL' => (int) $counts->sum()]
            + collect(TsTenantViolation::ACTIONS)->mapWithKeys(fn ($label, $key) => [$key => (int) ($counts[$key] ?? 0)])->all();

        if (isset(TsTenantViolation::ACTIONS[$request->status])) {
            $q->where('tr_tenantviolation.take_action', $request->status);
        }

        $total   = (clone $q)->count();
        $all     = (int) $request->input('per_page') === -1; // "All"
        $perPage = $all ? 1000000 : min(max((int) $request->input('per_page', 10), 10), 100);
        $page    = $all ? 1 : max((int) $request->input('page', 1), 1);

        $sortable = [
            'docnbr' => 'tr_tenantviolation.docnbr', 'date' => 'tr_tenantviolation.violation_date', 'tenant' => 'mstenant.storename', 'floor' => 'msfloor.order',
            'category' => 'mscategory.name', 'take_action' => 'tr_tenantviolation.take_action', 'created_by' => 'tr_tenantviolation.created_user',
        ];
        if (isset($sortable[$request->sort])) {
            $q->orderBy($sortable[$request->sort], $request->dir === 'asc' ? 'asc' : 'desc');
        } else {
            $q->orderByDesc('tr_tenantviolation.violation_date');
        }

        $rows = $this->withNames($q)->orderByDesc('tr_tenantviolation.id')->forPage($page, $perPage)->get();

        return response()->json([
            'data'   => $this->shapeAll($rows),
            'counts' => $counts,
            'total'  => $total,
        ]);
    }

    /** A visible entry by its hashed id. */
    private function find(string $eid): TsTenantViolation
    {
        return TsTenantViolation::query()->visibleTo()->findOrFail(Hashids::decode($eid)[0] ?? 0);
    }

    /** The entry to edit or delete: only its creator may. */
    private function findOwn(string $eid): TsTenantViolation
    {
        $row = $this->find($eid);
        abort_unless($this->isCreator($row), 403, 'Hanya pembuat yang dapat mengubah atau menghapusnya.');

        return $row;
    }

    private function detail(int $id): array
    {
        return $this->shapeAll($this->withNames($this->base())->where('tr_tenantviolation.id', $id)->get())->firstOrFail();
    }

    /** Short-lived signed link to one photo of a visible entry. */
    public function photo(string $aeid)
    {
        $this->authorizeLog();
        $att = $this->photoRows()->where('id', Hashids::decode($aeid)[0] ?? 0)->first();
        abort_unless($att, 404);
        abort_unless(TsTenantViolation::query()->visibleTo()->where('id', (int) substr($att->refnbr, 3))->exists(), 404);

        $url = $this->gcsSignedUrl($this->photoObject($att), 15);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** @return array{0: array, 1: \Illuminate\Http\UploadedFile[], 2: int[], 3: string}  [columns, new photos, photo ids to remove, tenant's site] */
    private function input(Request $request, ?TsTenantViolation $row = null): array
    {
        $data = $request->validate([
            'date'          => 'required|date_format:Y-m-d',
            'tenantid'      => 'required|string|max:20',
            'floorid'       => 'nullable|integer',
            'categoryid'    => 'required|integer',
            'take_action'   => 'required|in:' . implode(',', array_keys(TsTenantViolation::ACTIONS)),
            'charge_amount' => 'required_if:take_action,C|nullable|numeric|min:1|max:999999999999',
            'remarks'       => 'nullable|string|max:5000',
            'photos'        => 'nullable|array|max:' . self::MAX_PHOTOS,
            'photos.*'      => 'file|mimes:jpg,jpeg,png|max:' . self::PHOTO_MAX_KB,
            'remove_photos' => 'nullable|array',
        ], [
            'charge_amount.required_if' => 'Isi Total Charge.',
            'charge_amount.min'         => 'Total Charge harus lebih dari 0.',
            'photos.*.mimes' => 'Foto harus berupa JPG atau PNG.',
            'photos.*.max'   => 'Ukuran foto maksimal 5 MB.',
        ], [
            'date' => 'Date', 'tenantid' => 'Tenant Name', 'floorid' => 'Floor', 'categoryid' => 'Violation Category',
            'take_action' => 'Take Action', 'charge_amount' => 'Total Charge', 'remarks' => 'Remarks', 'photos' => 'Foto',
        ]);

        // a tenant, floor or category already saved on the entry stays valid even if it was retired since
        $sameTenant = $row && (string) $row->tenantid === (string) $data['tenantid'];
        $tenant = $sameTenant ? TsTenant::query()->where('tenantid', $data['tenantid'])->first() : $this->tenants()->where('tenantid', $data['tenantid'])->first();
        abort_if(! $sameTenant && ! $tenant, 422, 'Tenant tersebut di luar akses Anda.');

        $floorId = $data['floorid'] ?? null;
        abort_if(
            $floorId && (int) $row?->floorid !== (int) $floorId && ! TsFloor::query()->where('id', $floorId)->where('status', 'A')->exists(),
            422,
            'Pilih Floor yang tersedia.'
        );

        abort_unless(
            TsCategory::query()
                ->where('id', $data['categoryid'])
                ->where('type', TsTenantViolation::TYPE_CATEGORY)
                ->when((int) $data['categoryid'] !== (int) $row?->categoryid, fn ($q) => $q->where('status', 'A'))
                ->exists(),
            422,
            'Pilih Violation Category.'
        );

        $photos = $request->file('photos', []);
        $remove = collect($data['remove_photos'] ?? [])->map(fn ($e) => Hashids::decode((string) $e)[0] ?? 0)->filter()->values()->all();
        if ($row) {
            $kept = $this->photoRows()->where('refnbr', TsTenantViolation::photoRef($row->id))->whereNotIn('id', $remove)->count();
            abort_if($kept + count($photos) > self::MAX_PHOTOS, 422, 'Maksimal ' . self::MAX_PHOTOS . ' foto.');
        }

        return [[
            'violation_date' => $data['date'],
            'tenantid'       => $data['tenantid'],
            'siteid'         => $tenant?->siteid, // follows the tenant
            'floorid'        => $floorId,
            'categoryid'     => $data['categoryid'],
            'take_action'    => $data['take_action'],
            'charge_amount'  => $data['take_action'] === 'C' ? $data['charge_amount'] : null,
            'remarks'        => $data['remarks'] ?? null,
        ], $photos, $remove, (string) $tenant?->siteid];
    }

    /** Puts the files in the bucket and records them; call inside a transaction so a failed upload saves nothing. */
    private function savePhotos(int $id, array $photos, string $siteid, array &$uploaded): void
    {
        $now = now();
        $user = Auth::user()->username;
        $bucket = $photos ? $this->gcsClient()->bucket(config('filesystems.disks.gcs.bucket')) : null;

        foreach ($photos as $file) {
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
            $att = [
                'refnbr' => TsTenantViolation::photoRef($id), 'doctype' => TsTenantViolation::PHOTO_DOCTYPE, 'siteid' => $siteid,
                'period' => (string) $now->year, 'name' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 200, ''),
                'filename' => Str::random(32) . '.' . $ext, 'fileextension' => $ext, 'status' => 'A',
                'created_user' => $user, 'created_datetime' => $now, 'lastupdate_user' => $user, 'lastupdate_datetime' => $now,
            ];
            $object = $this->photoObject((object) $att);
            try {
                $bucket->upload(fopen($file->getRealPath(), 'r'), ['name' => $object]);
            } catch (\Throwable $e) {
                report($e);
                abort(500, 'Foto gagal disimpan ke storage. Coba lagi atau hubungi IT.');
            }
            $uploaded[] = $object;
            DB::connection('mysql5')->table('msattachment')->insert($att);
        }
    }

    /** Runs the save in one transaction; files already uploaded are deleted again when it fails. */
    private function persist(\Closure $save): int
    {
        $uploaded = [];
        try {
            return DB::connection('mysql5')->transaction(function () use ($save, &$uploaded) {
                return $save($uploaded);
            });
        } catch (\Throwable $e) {
            foreach ($uploaded as $object) {
                $this->gcsDelete($object);
            }
            throw $e;
        }
    }

    public function store(Request $request)
    {
        $this->authorizeLog();
        [$columns, $photos, , $siteid] = $this->input($request);

        $id = $this->persist(function (array &$uploaded) use ($columns, $photos, $siteid) {
            $row = TsTenantViolation::create($columns + [
                'docnbr'           => $this->nextDocnbr('tr_tenantviolation', 'VIO'),
                'status'           => 'A',
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);
            $this->savePhotos($row->id, $photos, $siteid, $uploaded);

            return $row->id;
        });

        return response()->json(['message' => 'Violation disimpan', 'data' => $this->detail($id)]);
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeLog();
        $row = $this->findOwn($eid);
        [$columns, $photos, $remove, $siteid] = $this->input($request, $row);

        $removed = collect();
        $this->persist(function (array &$uploaded) use ($row, $columns, $photos, $remove, $siteid, &$removed) {
            $row->update($columns + [
                'lastupdate_user'     => Auth::user()->username,
                'lastupdate_datetime' => now(),
            ]);

            $removed = $this->photoRows()->where('refnbr', TsTenantViolation::photoRef($row->id))->whereIn('id', $remove)->get();
            if ($removed->isNotEmpty()) {
                DB::connection('mysql5')->table('msattachment')->whereIn('id', $removed->pluck('id')->all())->update([
                    'status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now(),
                ]);
            }
            $this->savePhotos($row->id, $photos, $siteid, $uploaded);

            return $row->id;
        });

        // only after the commit, so a failed save keeps its files
        foreach ($removed as $att) {
            $this->gcsDelete($this->photoObject($att));
        }

        return response()->json(['message' => 'Violation diperbarui', 'data' => $this->detail($row->id)]);
    }

    public function destroy(string $eid)
    {
        $this->authorizeLog();

        $row = $this->findOwn($eid);
        abort_unless($this->canDelete($row), 403, 'Violation tidak dapat dihapus lagi setelah H+7 dari tanggal pelanggaran.');

        $row->update([
            'status'              => 'X',
            'lastupdate_user'     => Auth::user()->username,
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Violation dihapus']);
    }
}
