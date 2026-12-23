<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\UploadsToGcs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Master Data > Master Unit. ACCESSFITOUTADMIN sees every Fit Out mall; ACCESSFITOUT the same screen but only
 * the malls of their own companies (ms_user_cpny), like Mall Map.
 * Data lives in dbtenancy (mysql5): msunit, msunitdetail (technical facilities), msunitfile, trunithistory.
 * The mall is a Purchasing ms_site ticked Fit Out. Floor and unit are picked from IFCA (staging_contract_agreement, pgsql5):
 * level_no = floor, lot_no = unit, and the header (type of property, area, latest tenant...) is filled from that lot.
 */
class TsUnitController extends Controller
{
    use UploadsToGcs;

    private const FILE_EXT = ['jpeg', 'jpg', 'png', 'pdf', 'dwg'];
    private const FILE_MAX_KB = 51200;

    /** Technical facilities: column => validation rule. */
    protected const DETAIL = [
        'electric_watt'         => 'nullable|numeric|min:0',
        'cable_tufur'           => 'nullable|string|max:50',
        'dirty_water_points'    => 'nullable|integer|min:0',
        'dirty_water_inch'      => 'nullable|string|max:30',
        'clean_water_inch'      => 'nullable|string|max:30',
        'gas_inch'              => 'nullable|string|max:30',
        'exhaust_cfm'           => 'nullable|numeric|min:0',
        'fresh_air_cfm'         => 'nullable|numeric|min:0',
        'sprinkler_points'      => 'nullable|integer|min:0',
        'smoke_detector_points' => 'nullable|integer|min:0',
        'heat_detector_points'  => 'nullable|integer|min:0',
        'hydrant_box_units'     => 'nullable|integer|min:0',
        'phone_cable_lines'     => 'nullable|integer|min:0',
        'ac_type'               => 'nullable|string|max:50',
        'ac_count'              => 'nullable|string|max:30',
        'civil_floor'           => 'nullable|string|max:50',
        'civil_column'          => 'nullable|string|max:50',
        'civil_wall'            => 'nullable|string|max:50',
        'civil_ceiling'         => 'nullable|string|max:50',
        'civil_facade'          => 'nullable|string|max:50',
        'civil_door'            => 'nullable|string|max:50',
    ];


    protected function authorizeUnit(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSFITOUTADMIN') || $user->hasRole('ACCESSFITOUT') || $user->isPrimaryAdmin()), 403);
    }

    protected function db()
    {
        return DB::connection('mysql5');
    }

    /** Fit Out sites (Purchasing ms_site ticked Fit Out). ACCESSFITOUTADMIN sees all, everyone else only the sites of their companies. */
    protected function malls()
    {
        $query = DB::connection('pgsql')->table('ms_site')->where('status', 'A')->where('site_fitout', true)->orderBy('site_name');

        if (! Auth::user()->hasRole('ACCESSFITOUTADMIN')) {
            $own = \App\Models\Usercpny::where('username', Auth::user()->username)->where('status', 'A')->pluck('cpny_id')->map(fn ($c) => trim($c))->all();
            $query->whereIn('cpny_id', $own ?: ['-']);
        }

        return $query->get(['id', 'cpny_id', 'site_name', 'tenancy_site_id']);
    }

    /** The Fit Out mall of a unit: the unit keeps the tenancy site (siteid); mssite and Purchasing ms_site meet at ms_site.tenancy_site_id. */
    private function mallOfUnit($unit)
    {
        $sid = trim((string) $unit->siteid);

        return $sid === '' ? null : $this->malls()->first(fn ($m) => trim((string) $m->tenancy_site_id) === $sid);
    }

    protected function mallOrFail($id)
    {
        $mall = $this->malls()->firstWhere('id', (int) $id);
        abort_unless($mall, 422, 'This mall is not a Fit Out site.');

        return $mall;
    }

    /** IFCA staging (db_das): one row per contract and lot. Mall units only (property MALL); office lots (OFF) are not Fit Out units. */
    private function ifca()
    {
        return DB::connection('pgsql5')->table('staging_contract_agreement')->where('status', 'A')->where('property_cd', 'MALL');
    }

    /** IFCA floors (level_no) of every Fit Out mall: mall id => [level, ...]. */
    private function ifcaFloors($malls): array
    {
        $rows = $this->ifca()->whereIn('cpny_id', $malls->pluck('cpny_id')->map(fn ($c) => trim($c))->all())
            ->select('cpny_id', 'level_no')->distinct()->orderBy('level_no')->get();
        $out = [];
        foreach ($malls as $m) {
            $out[(string) $m->id] = $rows->filter(fn ($r) => trim($r->cpny_id) === trim($m->cpny_id))->pluck('level_no')->map(fn ($l) => trim($l))->unique()->values()->all();
        }

        return $out;
    }

    /** The latest IFCA contract row of every lot of a mall floor (by commence date), keyed by lot_no. */
    protected function ifcaLots($mall, string $level, string $term = ''): array
    {
        $rows = $this->ifca()->where('cpny_id', trim($mall->cpny_id))
            ->when($level !== '', fn ($q) => $q->where('level_no', $level))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('lot_no', 'ilike', "%$term%")->orWhere('trade_name', 'ilike', "%$term%")))
            ->orderByDesc('commence_date')->orderByDesc('id')
            ->get(['lot_no', 'level_no', 'property_cd', 'area', 'area_uom', 'trade_name', 'name', 'tenant_no', 'contract_no', 'commence_date', 'terminate_date', 'status_kontrak', 'npwp_addr', 'mailing_addr', 'email_addr', 'email_addr2']);
        $lots = [];
        foreach ($rows as $r) {
            $lots[trim($r->lot_no)] ??= $r;
        }
        ksort($lots);

        return $lots;
    }

    private function ifcaInfo($r): array
    {
        return [
            'property'   => $r->property_cd, 'area' => $r->area, 'area_uom' => $r->area_uom, 'trade_name' => $r->trade_name, 'company' => $r->name, 'tenant_no' => $r->tenant_no,
            'contract_no' => $r->contract_no, 'commence_date' => $r->commence_date, 'terminate_date' => $r->terminate_date, 'status_kontrak' => $r->status_kontrak,
        ];
    }

    /** The IFCA data saved into the header when the unit was created (read-only). */
    private function ifcaSaved($unit): array
    {
        return [
            'property' => $unit->propertycd, 'area' => $unit->ifca_area, 'area_uom' => $unit->ifca_area_uom, 'trade_name' => $unit->ifca_trade_name, 'company' => $unit->ifca_company,
            'tenant_no' => $unit->ifca_tenant_no, 'contract_no' => $unit->ifca_contract_no,
            'commence_date' => $unit->ifca_commence_date ? substr($unit->ifca_commence_date, 0, 10) : null,
            'terminate_date' => $unit->ifca_terminate_date ? substr($unit->ifca_terminate_date, 0, 10) : null,
            'status_kontrak' => $unit->ifca_status_kontrak,
        ];
    }

    private function folderName(?string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]+/', ' ', (string) $name)));

        return $clean !== '' ? $clean : 'UNNAMED';
    }

    /** $any: also an inactive (deleted) unit, to view it and its history; every change needs an active one. */
    /** msunit.id is the IFCA unit code (text), so the URL key is the hex-hashed code. */
    private function eidOf(?string $id): string
    {
        return Hashids::encodeHex(bin2hex((string) $id));
    }

    private function idOf(string $eid): ?string
    {
        $hex = Hashids::decodeHex($eid);

        return $hex !== '' && ctype_xdigit($hex) && strlen($hex) % 2 === 0 ? hex2bin($hex) : null;
    }

    private function unitByEid(string $eid, bool $any = false)
    {
        $id = $this->idOf($eid);
        $unit = $id ? $this->db()->table('msunit')->where('unitid', $id)->when(! $any, fn ($q) => $q->where('status', 'A'))->first() : null;
        abort_unless($unit, 404);
        abort_unless($this->mallOfUnit($unit), 403, 'This unit is outside your company access.');

        return $unit;
    }

    // ------------------------------------------------------------------ lists

    /** Dropdown data of the screen. */
    public function options()
    {
        $this->authorizeUnit();
        $malls = $this->malls();

        return response()->json([
            'malls'    => $malls->map(fn ($m) => ['id' => (string) $m->id, 'name' => $m->site_name])->values(),
            'floors'   => $this->ifcaFloors($malls),
            'types'    => $this->unitTypes(),
            'acTypes'  => $this->categories('master_AC'),
            'civil'    => collect(['floor', 'column', 'wall', 'ceiling', 'facade', 'door'])->mapWithKeys(fn ($k) => ['civil_' . $k => $this->categories('master_civil_' . $k)])->all(),
            'statuses' => ['VACANT' => 'Vacant', 'FITOUT' => 'Under Fit Out', 'OPERATIONAL' => 'Operational', 'PULLOUT' => 'Pull Out', 'RENOVASI' => 'Renovasi', 'FUTURE' => 'Future Tenant'],
        ]);
    }

    /** The units of an IFCA floor, to pick one: lot, area, latest tenant, and whether a Master Unit already exists. */
    public function ifcaUnits(Request $request)
    {
        $this->authorizeUnit();
        $mall = $this->mallOrFail($request->query('site_id'));
        $level = trim((string) $request->query('level'));

        $used = $this->db()->table('msunit')->where('status', 'A')->where('siteid', trim((string) $mall->tenancy_site_id))->pluck('unitcode')->map(fn ($c) => trim($c))->flip();

        return response()->json(collect($this->ifcaLots($mall, $level, trim((string) $request->query('q'))))->map(fn ($r, $lot) => [
            'lot' => $lot, 'level' => trim($r->level_no), 'area' => $r->area, 'trade_name' => $r->trade_name, 'company' => $r->name, 'used' => $used->has($lot), 'info' => $this->ifcaInfo($r),
        ])->values()->take(200));
    }

    /** Options kept in mscategory by type: master_unit (Type Unit), master_AC (AC). */
    protected function categories(string $type): array
    {
        return $this->db()->table('mscategory')->where('type', $type)->where('status', 'A')->orderBy('id')->pluck('name')->all();
    }

    protected function unitTypes(): array
    {
        return $this->categories('master_unit');
    }

    /** Distinct used values, plus some starters: the inputs suggest them but still accept a new one. */
    private function distinct(string $table, string $col, array $seed): array
    {
        $used = $this->db()->table($table)->whereNotNull($col)->where($col, '<>', '')->distinct()->orderBy($col)->pluck($col)->all();

        return array_values(array_unique(array_merge($seed, $used)));
    }

    /** The units of the user's malls, narrowed by the filters and search of the list (also used by the Template export). */
    protected function listQuery(Request $request)
    {
        $term = trim((string) $request->query('q'));

        $query = $this->db()->table('msunit as u')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->when($request->query('active', 'A') !== 'all', fn ($q) => $q->where('u.status', $request->query('active', 'A') === 'X' ? 'X' : 'A'))
            ->whereIn('u.siteid', $this->malls()->map(fn ($m) => trim((string) $m->tenancy_site_id))->filter()->all() ?: ['-'])
            ->when($request->filled('site_id'), fn ($q) => $q->where('u.siteid', trim((string) ($this->malls()->firstWhere('id', (int) $request->query('site_id'))->tenancy_site_id ?? '-'))))
            ->when($request->filled('floor'), fn ($q) => $q->where('u.floorcode', $request->query('floor')))
            ->when($request->filled('unitstatus'), fn ($q) => $q->where('u.unitstatus', $request->query('unitstatus')))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('u.unitcode', 'like', "%$term%")->orWhere('u.unitname', 'like', "%$term%")->orWhere('u.unittype', 'like', "%$term%")->orWhere('t.storename', 'like', "%$term%")));

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorizeUnit();
        $per = min(100, max(10, (int) $request->query('per_page', 25)));
        $query = $this->listQuery($request);

        $total = (clone $query)->count();
        $page = max(1, (int) $request->query('page', 1));
        $rows = $query->orderBy('u.siteid')->orderBy('u.floorcode')->orderBy('u.unitcode')
            ->forPage($page, $per)->get(['u.*', 't.storename as tenantname']);

        $sites = $this->malls()->keyBy(fn ($m) => trim((string) $m->tenancy_site_id));

        return response()->json([
            'total' => $total, 'page' => $page, 'last' => max(1, (int) ceil($total / $per)),
            'data'  => $rows->map(fn ($u) => [
                'eid'        => $this->eidOf($u->unitid),
                'mall'       => $sites[trim((string) $u->siteid)]->site_name ?? $u->siteid,
                'floor'      => $u->floorcode,
                'floorname'  => $u->floorname,
                'unitcode'   => $u->unitcode,
                'unitname'   => $u->unitname,
                'unittype'   => $u->unittype,
                'unitsize'   => $u->unitsize,
                'unitstatus' => $u->unitstatus,
                'active'     => $u->status,
                'tenant'     => $u->tenantname,
            ])->values(),
        ]);
    }

    // ----------------------------------------------------------------- detail

    protected function detailRow(string $unitId)
    {
        return $this->db()->table('msunitdetail')->where('unitid', $unitId)->first();
    }

    private function files(string $unitId): array
    {
        return $this->db()->table('msunitfile')->where('unitid', $unitId)->where('status', 'A')->orderBy('id')->get()->map(fn ($f) => [
            'eid'  => Hashids::encode($f->id),
            'name' => $f->filename,
            'ext'  => $f->fileext,
            'size' => (int) $f->filesize,
            'url'  => route('tenantsupport.unit.file', [$this->eidOf($f->unitid), Hashids::encode($f->id)]),
        ])->all();
    }

    private function payload($unit): array
    {
        $detail = (array) ($this->detailRow($unit->unitid) ?: []);
        $tenant = $unit->tenantid ? $this->db()->table('mstenant')->where('tenantid', $unit->tenantid)->value('storename') : null;
        $mall = $this->mallOfUnit($unit);

        return [
            'eid'        => $this->eidOf($unit->unitid),
            'ms_site_id' => (string) ($mall->id ?? ''),
            'mall'       => $mall->site_name ?? null,
            'floorcode'  => $unit->floorcode,
            'floorname'  => $unit->floorname,
            'propertycd' => $unit->propertycd,
            'unitcode'   => $unit->unitcode,
            'unitname'   => $unit->unitname,
            'unittype'   => $unit->unittype,
            'unitsize'   => $unit->unitsize,
            'manual'     => str_starts_with((string) $unit->unitid, 'MAN-'),
            'store_name' => $unit->store_name ?? null,
            'pos_x'      => $unit->pos_x,
            'pos_y'      => $unit->pos_y,
            'unitstatus' => $unit->unitstatus,
            'active'     => $unit->status,
            'tenant'     => $tenant,
            'ifca'       => $this->ifcaSaved($unit),
            'detail'     => collect(array_keys(self::DETAIL))->mapWithKeys(fn ($c) => [$c => $detail[$c] ?? null])->all(),
            'files'      => $this->files($unit->unitid),
        ];
    }

    public function show(string $eid)
    {
        $this->authorizeUnit();

        return response()->json($this->payload($this->unitByEid($eid, true)));
    }

    // ------------------------------------------------------------ create / edit

    /** Create: floor + unit must exist in IFCA for the mall's company. Edit: mall, floor and unit are fixed. */
    private function validated(Request $request, bool $creating, ?string $currentType = null, ?string $currentAc = null): array
    {
        $rules = [
            'floorname' => ['required', 'string', 'max:100'],
            'unitname' => ['required', 'string', 'max:150'],
            'unittype' => ['nullable', 'string', 'max:50'],
            'unitsize' => ['nullable', 'numeric', 'min:0'],
        ];
        if ($creating) {
            $manual = $request->boolean('manual');
            $codeRule = $manual ? ['nullable', 'string'] : ['required', 'string'];
            $rules += ['ms_site_id' => ['required', 'integer'], 'manual' => ['nullable', 'boolean'], 'floorcode' => array_merge($codeRule, ['max:20']), 'unitcode' => array_merge($codeRule, ['max:50'])];
        }
        foreach (self::DETAIL as $col => $rule) {
            $rules['detail.' . $col] = explode('|', $rule);
        }
        $data = $request->validate($rules);

        $ac = $this->blank($data['detail']['ac_type'] ?? null);
        $acNow = $currentAc ?? null;
        if ($ac !== null && $ac !== $acNow && ! in_array($ac, $this->categories('master_AC'), true)) {
            throw ValidationException::withMessages(['detail.ac_type' => 'Select an AC from the list.']);
        }

        $type = $this->blank($data['unittype'] ?? null);
        if ($type !== null && $type !== $currentType && ! in_array($type, $this->unitTypes(), true)) {
            throw ValidationException::withMessages(['unittype' => 'Select a Type Unit from the list.']);
        }

        if ($creating) {
            $mall = $this->mallOrFail($data['ms_site_id']);
            if (trim((string) $mall->tenancy_site_id) === '') {
                throw ValidationException::withMessages(['ms_site_id' => 'This mall is not linked to a tenancy site yet (Master Site).']);
            }
            $data['_mall'] = $mall;
            $data['_manual'] = $request->boolean('manual');
            if ($data['_manual']) {
                // not in IFCA: the user fills the unit in step 2; the codes are made in store()
                $data['_lot'] = null;

                return $data;
            }
            $lot = $this->ifcaLots($mall, trim($data['floorcode']))[trim($data['unitcode'])] ?? null;
            if (! $lot) {
                throw ValidationException::withMessages(['unitcode' => 'This floor / unit does not exist in IFCA for this mall.']);
            }
            if ($this->db()->table('msunit')->where('status', 'A')->where('unitid', trim($data['unitcode']))->exists()) {
                throw ValidationException::withMessages(['unitcode' => 'A Master Unit already exists for this unit.']);
            }
            $data['_lot'] = $lot;
        }

        return $data;
    }

    /** mscategory.categoryid (the code) of a category found by Type and name (the name stays saved too); null when blank or unknown. */
    protected function categoryIdByName(string $type, ?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : ($this->db()->table('mscategory')->where('type', $type)->where('name', $name)->value('categoryid') ?: null);
    }

    protected function blank($v)
    {
        return ($v === '' || $v === null) ? null : $v;
    }

    /** What the user edits (also on create). */
    protected function editColumns(array $data): array
    {
        return [
            'floorname' => $this->blank(trim((string) ($data['floorname'] ?? ''))),
            'unitname' => $this->blank(trim((string) ($data['unitname'] ?? ''))),
            'unittype' => $this->blank($data['unittype'] ?? null),
            'unittype_categoryid' => $this->categoryIdByName('master_unit', $data['unittype'] ?? null),
            'unitsize' => $this->blank($data['unitsize'] ?? null),
            // pos_x / pos_y are not edited here: they will be set from Mall Map
        ];
    }

    /** What comes from IFCA / the mall (create only). */
    protected function ifcaColumns(array $data): array
    {
        $m = $data['_mall'];
        $lot = $data['_lot'];

        if (! $lot) { // created by hand, not in IFCA: no IFCA data, the codes were made from the names
            return [
                'siteid'     => $this->blank(trim((string) $m->tenancy_site_id)),
                'cpny_id'    => \App\Support\TenantRelationScope::mallCompanies()[trim((string) $m->tenancy_site_id)] ?? null,
                'floorcode'  => $data['floorcode'],
                'unitcode'   => $data['unitcode'],
            ];
        }

        return [
            'siteid'     => $this->blank(trim((string) $m->tenancy_site_id)),
            'cpny_id'    => \App\Support\TenantRelationScope::mallCompanies()[trim((string) $m->tenancy_site_id)] ?? null,
            'floorcode'  => trim($lot->level_no),
            'propertycd' => $this->blank(trim((string) $lot->property_cd)),
            'unitcode'   => trim($lot->lot_no),
            'ifca_area'  => $this->blank($lot->area),
            'ifca_area_uom' => $this->blank(trim((string) $lot->area_uom)),
            'ifca_trade_name' => $this->blank(trim((string) $lot->trade_name)),
            'ifca_company' => $this->blank(trim((string) $lot->name)),
            'ifca_tenant_no' => $this->blank(trim((string) $lot->tenant_no)),
            'ifca_contract_no' => $this->blank(trim((string) $lot->contract_no)),
            'ifca_commence_date' => $this->blank($lot->commence_date),
            'ifca_terminate_date' => $this->blank($lot->terminate_date),
            'ifca_status_kontrak' => $this->blank(trim((string) $lot->status_kontrak)),
            'ifca_address' => $this->blank(trim((string) ($lot->npwp_addr ?: $lot->mailing_addr))),
            'ifca_email' => $this->blank(trim((string) ($lot->email_addr ?: $lot->email_addr2))),
        ];
    }

    protected function detailColumns(array $data): array
    {
        $out = [];
        foreach (array_keys(self::DETAIL) as $c) {
            $v = $data['detail'][$c] ?? null;
            $out[$c] = ($v === '' || $v === null) ? null : $v;
        }
        $out['ac_type_categoryid'] = $this->categoryIdByName('master_AC', $out['ac_type'] ?? null);

        return $out;
    }

    /** Flat map of the tracked fields of a unit and its details (for the diff and the snapshot). */
    protected function tracked($unit, $detail): array
    {
        $out = [];
        foreach (['siteid', 'floorcode', 'floorname', 'propertycd', 'unitcode', 'unitname', 'unittype', 'unitsize', 'pos_x', 'pos_y', 'tenantid', 'unitstatus'] as $c) {
            $out[$c] = $unit->$c ?? null;
        }
        foreach (array_keys(self::DETAIL) as $c) {
            $out[$c] = $detail->$c ?? null;
        }

        return array_map(fn ($v) => $v === null ? null : (string) (is_numeric($v) ? (float) $v + 0 : $v), $out);
    }

    protected function history(string $unitId, string $action, ?array $changes, array $snapshot): void
    {
        $this->db()->table('trunithistory')->insert([
            'unitid' => $unitId, 'action' => $action,
            'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'created_user' => Auth::user()->username, 'created_datetime' => now(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeUnit();
        $data = $this->validated($request, true);
        // the area comes from IFCA unless the user typed one
        if ($data['_lot'] && (! isset($data['unitsize']) || $data['unitsize'] === '')) {
            $data['unitsize'] = $data['_lot']->area;
        }
        if (! $data['_lot']) {
            // not in IFCA: the unit key (unitid) is MAN-<site>-<unit name>, made unique; the floor code follows the floor name
            $base = 'MAN-' . trim((string) $data['_mall']->tenancy_site_id) . '-' . substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $data['unitname'])) ?: 'UNIT', 0, 30);
            $code = $base;
            for ($n = 2; $this->db()->table('msunit')->where('unitid', $code)->exists(); $n++) {
                $code = $base . '-' . $n;
            }
            $data['unitcode'] = $code;
            $data['floorcode'] = substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $data['floorname'])) ?: 'FLOOR', 0, 20);
        }
        $user = Auth::user()->username;
        $now = now();

        $id = $this->db()->transaction(function () use ($data, $user, $now) {
            $id = trim($data['unitcode']);
            $row = $this->ifcaColumns($data) + $this->editColumns($data);
            // the id is the IFCA unit code: a unit that was deleted earlier is brought back under the same id
            if ($this->db()->table('msunit')->where('unitid', $id)->exists()) {
                $this->db()->table('msunit')->where('unitid', $id)->update($row + [
                    'tenantid' => null, 'unitstatus' => 'VACANT', 'status' => 'A', 'lastupdate_user' => $user, 'lastupdate_datetime' => $now,
                ]);
            } else {
                $this->db()->table('msunit')->insert(['unitid' => $id] + $row + [
                    'unitstatus' => 'VACANT', 'status' => 'A', 'created_user' => $user, 'created_datetime' => $now,
                ]);
            }
            $detail = $this->detailColumns($data);
            if ($this->detailRow($id)) {
                $this->db()->table('msunitdetail')->where('unitid', $id)->update($detail + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            } else {
                $this->db()->table('msunitdetail')->insert(['unitid' => $id, 'created_user' => $user, 'created_datetime' => $now] + $detail);
            }
            $this->history($id, 'CREATE', null, $this->tracked($this->db()->table('msunit')->where('unitid', $id)->first(), $this->detailRow($id)));

            return $id;
        });

        return response()->json($this->payload($this->db()->table('msunit')->where('unitid', $id)->first()));
    }

    // -------------------------------------------------------- match to IFCA

    private function matchText($v): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(preg_replace('/\b(gudang|store|toko)\b/i', '', (string) $v)));
    }

    /** Sheet floor (L1, L2) -> IFCA level_no (01, 02); LG, UG, B1 stay. */
    private function matchLevel(?string $floor): string
    {
        $f = strtoupper(trim((string) $floor));

        return preg_match('/^L(\d+)$/', $f, $m) ? sprintf('%02d', (int) $m[1]) : $f;
    }

    /** How well an IFCA lot fits a unit: store name, floor and area (0-100). */
    private function matchScore($unit, $lot): int
    {
        $a = $this->matchText($unit->store_name ?? ''); $b = $this->matchText($lot->trade_name);
        $s = 0;
        if ($a !== '' && $b !== '') {
            similar_text($a, $b, $pct);
            $s += $pct * 0.65;
            if (min(strlen($a), strlen($b)) >= 4 && (str_contains($a, $b) || str_contains($b, $a))) $s += 20;
        }
        if (trim($lot->level_no) === $this->matchLevel($unit->floorname ?: $unit->floorcode)) $s += 20;
        $x = (float) $unit->unitsize; $y = (float) $lot->area;
        if ($x > 5 && $y > 5) $s += (1 - min(1, abs($x - $y) / max($x, $y))) * 12; // an IFCA area of 1 m2 is only a placeholder
        $s -= 6;

        return (int) round(max(0, min(100, $s)));
    }

    /** A unit made without IFCA (key MAN-...): the IFCA lots still free in its mall, best fit first. */
    public function matchList(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        abort_unless(str_starts_with((string) $unit->unitid, 'MAN-'), 422, 'This unit is already linked to IFCA.');
        $mall = $this->mallOfUnit($unit);
        $term = trim((string) $request->query('q'));
        $used = $this->db()->table('msunit')->where('status', 'A')->where('siteid', trim((string) $mall->tenancy_site_id))->pluck('unitcode')->map(fn ($c) => trim($c))->flip();

        $out = [];
        foreach ($this->ifcaLots($mall, '', $term) as $code => $lot) {
            if ($used->has($code)) continue;
            $out[] = ['lot' => $code, 'level' => trim($lot->level_no), 'area' => $lot->area, 'trade_name' => $lot->trade_name, 'company' => $lot->name, 'score' => $this->matchScore($unit, $lot)];
        }
        usort($out, fn ($p, $q) => $q['score'] <=> $p['score']);

        return response()->json(array_slice($out, 0, 60));
    }

    /** Link a MAN- unit to an IFCA lot: the unit key becomes the lot and the IFCA data is saved, like a unit made from IFCA. Our own data is kept. */
    public function matchSave(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $request->validate(['lot' => ['required', 'string', 'max:50']]);
        $unit = $this->unitByEid($eid);
        abort_unless(str_starts_with((string) $unit->unitid, 'MAN-'), 422, 'This unit is already linked to IFCA.');
        $mall = $this->mallOfUnit($unit);
        $lot = $this->ifcaLots($mall, '')[trim($request->lot)] ?? null;
        abort_unless($lot, 422, 'This lot does not exist in IFCA for this mall.');
        $new = trim($lot->lot_no);
        abort_if($this->db()->table('msunit')->where('unitid', $new)->where('status', 'A')->exists(), 422, 'A Master Unit already exists for this lot.');

        $old = $unit->unitid;
        $user = Auth::user()->username;
        $now = now();
        $this->db()->transaction(function () use ($unit, $old, $new, $mall, $lot, $user, $now) {
            $before = $this->tracked($unit, $this->detailRow($old));
            // a deleted unit of the lot is replaced by this one
            if ($gone = $this->db()->table('msunit')->where('unitid', $new)->first()) {
                $this->db()->table('msunit')->where('id', $gone->id)->update(['unitid' => 'DEL-' . $gone->id . '-' . substr($new, 0, 30), 'unitcode' => 'DEL-' . $gone->id]);
            }
            $header = $this->ifcaColumns(['_mall' => $mall, '_lot' => $lot]) + ['unitid' => $new, 'lastupdate_user' => $user, 'lastupdate_datetime' => $now];
            $this->db()->table('msunit')->where('id', $unit->id)->update($header);
            foreach (['msunitdetail', 'msunitfile', 'trunithistory', 'trtenanthistory'] as $t) {
                $this->db()->table($t)->where('unitid', $old)->update(['unitid' => $new]);
            }
            $this->db()->table('mstenant')->where('unitid', $old)->update(['unitid' => $new]);

            $after = $this->tracked($this->db()->table('msunit')->where('id', $unit->id)->first(), $this->detailRow($new));
            $changes = [];
            foreach ($after as $k => $v) if (($before[$k] ?? null) !== $v) $changes[$k] = [$before[$k] ?? null, $v];
            $this->history($new, 'MATCH', $changes, $after);
        });

        return response()->json($this->payload($this->db()->table('msunit')->where('unitid', $new)->first()));
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $data = $this->validated($request, false, $unit->unittype, $this->detailRow($unit->unitid)->ac_type ?? null);
        $user = Auth::user()->username;
        $now = now();

        $this->db()->transaction(function () use ($unit, $data, $user, $now) {
            $before = $this->tracked($unit, $this->detailRow($unit->unitid));
            $this->db()->table('msunit')->where('id', $unit->id)->update($this->editColumns($data) + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            $detail = $this->detailColumns($data);
            if ($this->detailRow($unit->unitid)) {
                $this->db()->table('msunitdetail')->where('unitid', $unit->unitid)->update($detail + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            } else {
                $this->db()->table('msunitdetail')->insert(['unitid' => $unit->unitid, 'created_user' => $user, 'created_datetime' => $now] + $detail);
            }

            $after = $this->tracked($this->db()->table('msunit')->find($unit->id), $this->detailRow($unit->unitid));
            $changes = [];
            foreach ($after as $k => $v) {
                if (($before[$k] ?? null) !== $v) {
                    $changes[$k] = [$before[$k] ?? null, $v];
                }
            }
            if ($changes) {
                $onlyDetail = ! array_intersect(array_keys($changes), ['siteid', 'floorcode', 'floorname', 'propertycd', 'unitcode', 'unitname', 'unittype', 'unitsize', 'pos_x', 'pos_y']);
                $this->history($unit->unitid, $onlyDetail ? 'DETAIL' : 'UPDATE', $changes, $after);
            }
        });

        \App\Support\TenantUnit::syncTenantColumns($unit->unitid);

        return response()->json($this->payload($this->db()->table('msunit')->find($unit->id)));
    }

    public function destroy(string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        abort_if($unit->tenantid, 422, 'This unit is linked to a tenant. Unlink it from the tenant first.');

        $this->db()->transaction(function () use ($unit) {
            $this->db()->table('msunit')->where('id', $unit->id)->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
            $this->history($unit->unitid, 'DEACTIVATE', null, $this->tracked($unit, $this->detailRow($unit->unitid)));
        });

        return response()->json(['ok' => true]);
    }

    /** The Active switch: A brings an inactive unit back, X takes it out of the list (same rule as Delete). */
    public function setActive(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $request->validate(['status' => ['required', 'in:A,X']]);
        $unit = $this->unitByEid($eid, true);
        if ($unit->status === $request->status) return response()->json(['ok' => true]);
        abort_if($request->status === 'X' && $unit->tenantid, 422, 'This unit is linked to a tenant. Unlink it from the tenant first.');

        $this->db()->transaction(function () use ($unit, $request) {
            $this->db()->table('msunit')->where('id', $unit->id)->update(['status' => $request->status, 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
            $this->history($unit->unitid, $request->status === 'A' ? 'ACTIVATE' : 'DEACTIVATE', null, $this->tracked($unit, $this->detailRow($unit->unitid)));
        });

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ files

    public function upload(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $request->validate(['files' => ['required', 'array', 'min:1', 'max:20'], 'files.*' => ['file', 'max:' . self::FILE_MAX_KB]]);

        $mall = $this->mallOfUnit($unit);
        $folder = 'att-fitoutme/masterunit/' . $this->folderName($mall->site_name ?? 'UNNAMED') . '/' . $this->folderName($unit->unitcode);
        $user = Auth::user()->username;

        foreach ($request->file('files') as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, self::FILE_EXT, true)) {
                throw ValidationException::withMessages(['files' => $file->getClientOriginalName() . ': only .jpeg, .png, .pdf and .dwg files are allowed.']);
            }
            $size = $file->getSize();
            $path = $this->gcsUpload($file, $folder);
            $fid = $this->db()->table('msunitfile')->insertGetId([
                'unitid' => $unit->unitid, 'filepath' => $path, 'filename' => $file->getClientOriginalName(), 'fileext' => $ext, 'filesize' => $size,
                'status' => 'A', 'created_user' => $user, 'created_datetime' => now(),
            ]);
            $this->history($unit->unitid, 'FILE_ADD', ['file' => [null, $file->getClientOriginalName()]], ['file_id' => $fid, 'file' => $file->getClientOriginalName()]);
        }

        return response()->json($this->files($unit->unitid));
    }

    public function destroyFile(string $eid, string $fid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $fileId = Hashids::decode($fid)[0] ?? null;
        $file = $fileId ? $this->db()->table('msunitfile')->where('id', $fileId)->where('unitid', $unit->unitid)->where('status', 'A')->first() : null;
        abort_unless($file, 404);

        $this->db()->table('msunitfile')->where('id', $file->id)->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
        $this->gcsDelete($file->filepath);
        $this->history($unit->unitid, 'FILE_DEL', ['file' => [$file->filename, null]], ['file_id' => $file->id, 'file' => $file->filename]);

        return response()->json($this->files($unit->unitid));
    }

    /** Streams a file (the bucket is private). */
    public function file(string $eid, string $fid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid, true);
        $fileId = Hashids::decode($fid)[0] ?? null;
        $file = $fileId ? $this->db()->table('msunitfile')->where('id', $fileId)->where('unitid', $unit->unitid)->where('status', 'A')->first() : null;
        abort_unless($file, 404);
        $bytes = $this->gcsDownload($file->filepath);
        abort_unless($bytes !== null, 404);

        $inline = in_array($file->fileext, ['jpeg', 'jpg', 'png', 'pdf'], true);
        $mime = $inline ? ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream') : 'application/octet-stream';

        return response($bytes, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . addslashes($file->filename) . '"',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    // ---------------------------------------------------------------- history

    public function historyList(string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid, true);

        return response()->json($this->db()->table('trunithistory')->where('unitid', $unit->unitid)->orderByDesc('id')->limit(200)
            ->get(['id', 'action', 'changes', 'created_user', 'created_datetime'])
            ->map(fn ($h) => [
                'id'      => $h->id,
                'action'  => $h->action,
                'user'    => $h->created_user,
                'at'      => $h->created_datetime,
                'changes' => $h->changes ? json_decode($h->changes, true) : null,
            ])->values());
    }
}
