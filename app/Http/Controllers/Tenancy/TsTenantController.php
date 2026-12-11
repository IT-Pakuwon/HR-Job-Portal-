<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsLocation;
use App\Models\Tenancy\TsTenant;
use App\Support\Countries;
use App\Support\TenantHistory;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TsTenantController extends Controller
{
    private const DETAIL_FIELDS = ['unittype', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan', 'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact'];

    public function json()
    {
        $tenants = TsTenant::with([
                'tenantCompany:id,tenantcompanyname',
                'categories:mscategory.id,mscategory.name',
            ])
            ->select(['id', 'tenantid', 'storename', 'tenantcompanyid', 'siteid', 'unitid', 'picname', 'picphone', 'picemail', 'status',
                'unittype', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan',
                'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact'])
            ->withCount('correspondents')
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->orderByDesc('id')
            ->get();

        $this->attachUnits($tenants);

        return response()->json(['data' => $tenants]);
    }

    // ------------------------------------------------------------ Master Unit link

    /** unit_info (mall, floor, unit, size, type from Master Unit) on each tenant of the list; the legacy unit / size columns follow the unit. */
    private function attachUnits($tenants): void
    {
        $ids = $tenants->pluck('unitid')->filter()->unique()->values()->all();
        if (! $ids) return;

        $units = DB::connection('mysql5')->table('msunit')->whereIn('unitid', $ids)->get()->keyBy('unitid');
$malls = $this->mallNames($units->pluck('siteid')->all());
        foreach ($tenants as $t) {
            $u = $units[$t->unitid] ?? null;
            if (! $u) continue;
            $t->setAttribute('unit_info', $this->unitInfo($u, $malls[trim((string) $u->siteid)] ?? null));
            $t->setAttribute('unit', $u->unitname ?: $u->unitcode);
            $t->setAttribute('unitsize', $u->unitsize === null ? null : (float) $u->unitsize);
        }
    }

    /** Mall names by tenancy site id (mssite and Purchasing ms_site meet at ms_site.tenancy_site_id). */
    private function mallNames(array $siteIds): array
    {
        $siteIds = array_values(array_unique(array_filter(array_map(fn ($s) => trim((string) $s), $siteIds))));
        if (! $siteIds) return [];

        return DB::connection('pgsql')->table('ms_site')->whereIn(DB::raw('trim(tenancy_site_id)'), $siteIds)->selectRaw('trim(tenancy_site_id) as sid, site_name')->get()->pluck('site_name', 'sid')->all();
    }

    private function unitInfo($u, ?string $mall): array
    {
        return [
            'id' => $u->unitid, 'mall' => $mall, 'floor' => $u->floorname ?: $u->floorcode, 'unitcode' => $u->unitcode, 'unitname' => $u->unitname ?: $u->unitcode,
            'ifca_trade_name' => $u->ifca_trade_name, 'ifca_company' => $u->ifca_company, 'ifca_address' => $u->ifca_address, 'ifca_email' => $u->ifca_email,
            'unittype' => $u->unittype, 'unitsize' => $u->unitsize === null ? null : (float) $u->unitsize, 'siteid' => $u->siteid,
        ];
    }

    /** Master Units a tenant can be added to: active, in the user's sites, and without a tenant (plus the tenant's own unit on edit). */
    public function unitChoices(Request $request)
    {
        $current = (string) $request->query('current');
        $siteIds = TenantRelationScope::siteIds();
        $units = DB::connection('mysql5')->table('msunit as u')->where('u.status', 'A')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('u.siteid', $siteIds ?: ['-']))
            ->orderBy('u.siteid')->orderBy('u.floorcode')->orderBy('u.unitcode')->get();
        $malls = $this->mallNames($units->pluck('siteid')->all());
        // units that already have a tenant stay in the list: they can still get a Future (next) tenant
        $taken = DB::connection('mysql5')->table('mstenant')->whereIn('unitid', $units->pluck('unitid')->all())->where('status', '<>', 'X')
            ->whereRaw("coalesce(unittype, '') <> ?", [TsTenant::FUTURE_TYPE])->pluck('storename', 'unitid');

        return response()->json(['data' => $units->map(fn ($u) => $this->unitInfo($u, $malls[trim((string) $u->siteid)] ?? null) + ['occupied_by' => $taken[$u->unitid] ?? null])->values()]);
    }

    /** The unit a tenant is created in or moved to: active, inside the user's sites and not taken by another tenant. */
    private function freeUnit(string $unitId, ?int $tenantId, bool $future = false)
    {
        $unit = DB::connection('mysql5')->table('msunit')->where('unitid', $unitId)->where('status', 'A')->first();
        abort_unless($unit, 422, 'Select a Master Unit.');
        if ($unit->siteid) TenantRelationScope::abortUnless($unit->siteid);
        // a Future (next) tenant queues behind the current one, so it never needs a free unit
        $taken = ! $future && DB::connection('mysql5')->table('mstenant')->where('unitid', $unit->unitid)->where('status', '<>', 'X')
            ->whereRaw("coalesce(unittype, '') <> ?", [TsTenant::FUTURE_TYPE])
            ->when($tenantId, fn ($q) => $q->where('id', '<>', $tenantId))->exists();
        abort_if($taken, 422, 'This unit already has a tenant. Set the Type to Future to queue this one as the next tenant.');

        return $unit;
    }

    /** The unit's own status (Status Unit) that follows the tenant's Type; null = leave it. */
    private function unitStatusFor(?string $type, ?string $typeStatus): ?string
    {
        return match ($type) {
            TsTenant::FIT_OUT_TYPE  => 'FITOUT',
            TsTenant::RENOVASI_TYPE => 'RENOVASI',
            TsTenant::OCCUPIED_TYPE => 'OPERATIONAL',
            TsTenant::PULL_OUT_TYPE => 'PULLOUT',
            TsTenant::VACANT_TYPE   => 'VACANT',
            default                 => null,
        };
    }

    private function unitHistory(string $unitId, string $action, array $changes): void
    {
        DB::connection('mysql5')->table('trunithistory')->insert([
            'unitid' => $unitId, 'action' => $action, 'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE),
            'snapshot' => json_encode(array_map(fn ($c) => $c[1], $changes), JSON_UNESCAPED_UNICODE),
            'created_user' => Auth::user()->username ?? 'system', 'created_datetime' => now(),
        ]);
    }

    /** Puts the tenant on its unit and moves the unit's status with the tenant's Type; the unit history gets a row for each. */
    private function syncUnit(TsTenant $tenant): void
    {
        if (! $tenant->unitid) return;
        \App\Support\TenantUnit::syncTenantColumns($tenant->unitid);
        // a Future tenant does not take the unit; it only decides whether an empty unit shows as Future Tenant
        if ($tenant->unittype === TsTenant::FUTURE_TYPE) { $this->syncFutureStatus($tenant->unitid); return; }
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $tenant->unitid)->first();
        if (! $unit) return;

        $new = $this->unitStatusFor($tenant->unittype, $tenant->typestatus);
        $set = [];
        if ((string) $unit->tenantid !== (string) $tenant->tenantid) {
            $set['tenantid'] = $tenant->tenantid;
            $this->unitHistory($unit->unitid, 'TENANT_LINK', ['tenant' => [null, $tenant->storename]]);
        }
        if ($new !== null && $new !== $unit->unitstatus) {
            $set['unitstatus'] = $new;
            $this->unitHistory($unit->unitid, 'STATUS', ['unitstatus' => [$unit->unitstatus, $new]]);
        }
        if ($set) {
            $db->table('msunit')->where('id', $unit->id)->update($set + ['lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        }
    }

    /**
     * A unit without a current tenant is Vacant, or Future Tenant while a Future tenant is queued on it. A unit with a current tenant
     * keeps the status of that tenant (see syncUnit), so nothing changes here.
     */
    private function syncFutureStatus(string $unitId): void
    {
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $unitId)->first();
        if (! $unit || $unit->tenantid) return;

        $queued = $db->table('mstenant')->where('unitid', $unitId)->where('status', '<>', 'X')->where('unittype', TsTenant::FUTURE_TYPE)->exists();
        $target = $queued ? 'FUTURE' : 'VACANT';
        if ($unit->unitstatus === $target || ! in_array($unit->unitstatus, ['VACANT', 'FUTURE'], true)) return;

        $db->table('msunit')->where('id', $unit->id)->update(['unitstatus' => $target, 'lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        $this->unitHistory($unit->unitid, 'STATUS', ['unitstatus' => [$unit->unitstatus, $target]]);
    }

    /** The tenant leaves its unit (made inactive): the unit is vacant again (or Future Tenant when one is queued) and can get a new tenant. */
    private function releaseUnit(TsTenant $tenant): void
    {
        if (! $tenant->unitid) return;
        if ($tenant->unittype === TsTenant::FUTURE_TYPE) { $this->syncFutureStatus($tenant->unitid); return; }
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $tenant->unitid)->where('tenantid', $tenant->tenantid)->first();
        if (! $unit) return;

        $db->table('msunit')->where('id', $unit->id)->update(['tenantid' => null, 'unitstatus' => 'VACANT', 'lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        $this->unitHistory($unit->unitid, 'TENANT_UNLINK', ['tenant' => [$tenant->storename, null], 'unitstatus' => [$unit->unitstatus, 'VACANT']]);
        $this->syncFutureStatus($tenant->unitid);
    }


    public function options(Request $request)
    {
        $q = TsTenant::where('status', 'A')->orderBy('storename');
        if (TenantRelationScope::siteIds() !== null) $q->whereIn('siteid', TenantRelationScope::siteIds());

        return response()->json(['data' => $q->get(['id', 'tenantid', 'storename'])]);
    }

    /** Dropdown / suggestion values for the tenant form. */
    public function formOptions()
    {
        return response()->json([
            'categories'    => TsCategory::where('type', TsTenant::CATEGORY_TYPE)->where('status', 'A')->orderBy('name')->get(['id', 'name']),
            'unittypes'     => $this->unitTypes(),
            'doctypes'      => TsCategory::where('type', 'tenant_document')->where('status', 'A')->orderBy('id')->pluck('name'),
        ]);
    }

    /**
     * The optional form fields as saved. Type Status is cleared for a type without choices,
     * Brand Origin follows Brand Type, Close Date exists only while "Close ?" is ticked.
     */
    private function detailValues(Request $request): array
    {
        return array_merge($request->only(self::DETAIL_FIELDS), [
            'unittype_categoryid' => $this->categoryIdByName(TsTenant::UNIT_TYPE_CATEGORY, $request->input('unittype')),
            'typestatus'  => $request->input('typestatus'),
            'brandorigin' => match ($request->input('brandtype')) {
                'Local'         => Countries::HOME,
                'International' => $request->input('brandorigin'),
                default         => null,
            },
        ]);
    }

    /** mscategory.categoryid (the code) of a category found by Type and name (the name stays saved too); null when blank or unknown. */
    private function categoryIdByName(string $type, ?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : (TsCategory::where('type', $type)->where('name', $name)->value('categoryid') ?: null);
    }

    private function unitTypes()
    {
        return TsCategory::where('type', TsTenant::UNIT_TYPE_CATEGORY)->where('status', 'A')->orderBy('id')->pluck('name');
    }

    /**
     * Rules for the fields that are optional on the tenant form.
     * The tenant's current Type stays valid even if no longer listed, and so does its Type Status
     * while the Type is unchanged.
     */
    private function detailRules(?TsTenant $tenant = null): array
    {
        $type = request('unittype');
        $statuses = TsTenant::TYPE_STATUSES[$type ?? ''] ?? [];
        if ($tenant && $tenant->unittype === $type && $tenant->typestatus) $statuses[] = $tenant->typestatus;

        return [
            'unittype'       => ['nullable', Rule::in($this->unitTypes()->push($tenant?->unittype)->filter()->all())],
            'typestatus'     => ['nullable', Rule::in($statuses)],
            // only International sends a choice; for Local the value is set in detailValues()
            'brandorigin'    => ['nullable', Rule::when(request('brandtype') === 'International', Rule::in(Countries::FOREIGN))],
            'brandtype'      => ['nullable', Rule::in(TsTenant::BRAND_TYPES)],
            'perusahaan'     => 'nullable|string|max:255',
            'perusahaan_alamat' => 'nullable|string|max:1000',
            'lessee_name'    => 'nullable|string|max:100',
            'lessee_phone'   => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'lessee_email'   => 'nullable|email|max:150',
            'lessee_contact' => 'nullable|string|max:100',
            'categoryids'    => 'nullable|array',
            'categoryids.*'  => ['integer', Rule::exists('mysql5.mscategory', 'id')->where('type', TsTenant::CATEGORY_TYPE)],
        ];
    }

    /**
     * Status follows Type: Vacant sets status V, moving off Vacant sets it back to A.
     * Left alone when Type is not being changed.
     */
    private function statusForType(?string $newType, ?string $oldType, ?string $status): ?string
    {
        if ($newType === $oldType) return $status;

        $newStatus = $status;
        if (in_array($newType, [TsTenant::VACANT_TYPE, TsTenant::PULL_OUT_TYPE], true)) {
            $newStatus = 'V';
        } elseif ($status === 'V') {
            $newStatus = 'A';
        }

        if ($newStatus !== $status) {
            abort_unless(self::canSetVacant(), 403, 'Only Tenant Relation or an admin can set or remove Vacant.');
        }

        return $newStatus;
    }

    public function store(Request $request)
    {
        $request->validate([
            'tenantcompanyid' => 'required|exists:mysql5.mstenantcompany,id',
            'unitid'          => 'required|string|max:50',
            'storename'       => 'required|string|max:255',
            'picname'         => 'required|string|max:100',
            'picemail'        => 'nullable|email|max:150',
            'picphone'        => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
        ] + $this->detailRules() + TsTenantLeaseController::rules());

        $status = $this->statusForType($request->input('unittype'), null, 'A');

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $unit = $this->freeUnit((string) $request->unitid, null, $request->input('unittype') === TsTenant::FUTURE_TYPE);

            $tenant = TsTenant::create([
                'tenantid'            => TsTenant::nextTenantId((string) $unit->siteid),
                'storename'           => $request->storename,
                'tenantcompanyid'     => $request->tenantcompanyid,
                // the mall and the unit come from the Master Unit
                'siteid'              => $unit->siteid,
                'cpny_id'             => TenantRelationScope::mallCompanies()[trim((string) $unit->siteid)] ?? null,
                'unitid'              => $unit->unitid,
                'picname'             => $request->picname,
                'picphone'            => $request->picphone,
                'picemail'            => $request->picemail,
                'status'              => $status,
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => now(),
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ] + $this->detailValues($request));
            $tenant->categories()->sync($request->input('categoryids', []));
            $this->syncUnit($tenant);
            TsTenantLeaseController::saveLease($tenant, $request);
            TenantHistory::afterChange($tenant->id, 'CREATE');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true, 'tenant' => $tenant]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            DB::connection('mysql5')->rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal menyimpan tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function currentUnitInfo(TsTenant $tenant): ?array
    {
        $u = $tenant->unitid ? DB::connection('mysql5')->table('msunit')->where('unitid', $tenant->unitid)->first() : null;

        return $u ? $this->unitInfo($u, ($this->mallNames([$u->siteid])[trim((string) $u->siteid)] ?? null)) : null;
    }

    public function edit($id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return response()->json([
            'id'              => $tenant->id,
            'tenantcompanyid' => $tenant->tenantcompanyid,
            'tenantid'        => $tenant->tenantid,
            'unitid'          => $tenant->unitid,
            'unit_info'       => $this->currentUnitInfo($tenant),
            'storename'       => $tenant->storename,
            'unit'            => $tenant->unit,
            'picname'         => $tenant->picname,
            'picphone'        => $tenant->picphone,
            'picemail'        => $tenant->picemail,
            'status'          => $tenant->status,
            'categories'      => $tenant->categories()->get(['mscategory.id', 'mscategory.name']),
        ] + $tenant->only(self::DETAIL_FIELDS));
    }

    public function update(Request $request, $id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        $request->validate([
            'tenantcompanyid' => 'required|exists:mysql5.mstenantcompany,id',
            'unitid'          => [$tenant->unitid ? 'nullable' : 'required', 'string', 'max:50'],
            'storename'       => 'required|string|max:255',
            'picname'         => 'required|string|max:100',
            'picemail'        => 'nullable|email|max:150',
            'picphone'        => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
        ] + $this->detailRules($tenant) + TsTenantLeaseController::rules());

        $status = $this->statusForType($request->input('unittype'), $tenant->unittype, $tenant->status);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            // the unit is fixed once chosen; only a tenant without one (old data) picks it now
            $toFuture = $request->input('unittype') === TsTenant::FUTURE_TYPE;
            $fromFuture = $tenant->unittype === TsTenant::FUTURE_TYPE;
            abort_if($toFuture && ! $fromFuture && $tenant->unittype !== null && $tenant->unitid, 422, 'A tenant that has been on the unit cannot be set back to Future.');
            $unit = $tenant->unitid ? null : $this->freeUnit((string) $request->unitid, $tenant->id, $toFuture);
            // a Future tenant that becomes the real tenant needs the unit to be free of another tenant
            if ($fromFuture && ! $toFuture && $tenant->unitid) $this->freeUnit((string) $tenant->unitid, $tenant->id);

            TenantHistory::beforeChange($tenant->id);
            $tenant->update($unit ? [
                'siteid' => $unit->siteid, 'cpny_id' => TenantRelationScope::mallCompanies()[trim((string) $unit->siteid)] ?? null, 'unitid' => $unit->unitid,
            ] : []);
            $tenant->update([
                'status'              => $status,
                'storename'           => $request->storename,
                'tenantcompanyid'     => $request->tenantcompanyid,
                'picname'             => $request->picname,
                'picphone'            => $request->picphone,
                'picemail'            => $request->picemail,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ] + $this->detailValues($request));
            $tenant->categories()->sync($request->input('categoryids', []));
            $this->syncUnit($tenant->fresh());
            TsTenantLeaseController::saveLease($tenant->fresh(), $request);
            TenantHistory::afterChange($tenant->id, 'UPDATE');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            DB::connection('mysql5')->rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /** Who may mark a tenant Vacant (status V) or bring a vacant one back. */
    public static function canSetVacant(): bool
    {
        $u = Auth::user();
        return (bool) ($u && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSTR')));
    }

    public function toggleStatus(Request $request, $id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);
        // V is set through Type = Vacant on the tenant form, not through this switch
        $newStatus = $request->validate(['status' => 'required|in:A,X'])['status'];
        if ($tenant->status === 'V') {
            abort_unless(self::canSetVacant(), 403);
        }

        $leavesVacant = in_array($tenant->unittype, [TsTenant::VACANT_TYPE, TsTenant::PULL_OUT_TYPE], true);

        // coming back needs the unit to be free; going inactive frees it
        if ($newStatus !== 'X' && $tenant->status === 'X' && $tenant->unitid) {
            $this->freeUnit((string) $tenant->unitid, $tenant->id, $tenant->unittype === TsTenant::FUTURE_TYPE);
        }

        DB::connection('mysql5')->transaction(function () use ($tenant, $newStatus, $leavesVacant) {
            TenantHistory::beforeChange($tenant->id);
            $tenant->update([
                'status'              => $newStatus,
                'unittype'            => $leavesVacant ? null : $tenant->unittype,
                'unittype_categoryid' => $leavesVacant ? null : $tenant->unittype_categoryid,
                'typestatus'          => $leavesVacant ? null : $tenant->typestatus,
                'lastupdate_user'     => Auth::user()->username ?? 'system',
                'lastupdate_datetime' => now(),
            ]);
            $tenant->refresh();
            $newStatus === 'X' ? $this->releaseUnit($tenant) : $this->syncUnit($tenant);
            TenantHistory::afterChange($tenant->id, 'STATUS');
        });

        return response()->json(['message' => 'Status updated']);
    }

    public function history($id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return response()->json(['data' => TenantHistory::entries($tenant->id)]);
    }
}
