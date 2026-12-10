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
    private const DETAIL = [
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
    ];


    private function authorizeUnit(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSFITOUTADMIN') || $user->hasRole('ACCESSFITOUT') || $user->isPrimaryAdmin()), 403);
    }

    private function db()
    {
        return DB::connection('mysql5');
    }

    /** Fit Out sites (Purchasing ms_site ticked Fit Out). ACCESSFITOUTADMIN sees all, everyone else only the sites of their companies. */
    private function malls()
    {
        $query = DB::connection('pgsql')->table('ms_site')->where('status', 'A')->where('site_fitout', true)->orderBy('site_name');

        if (! Auth::user()->hasRole('ACCESSFITOUTADMIN')) {
            $own = \App\Models\Usercpny::where('username', Auth::user()->username)->where('status', 'A')->pluck('cpny_id')->map(fn ($c) => trim($c))->all();
            $query->whereIn('cpny_id', $own ?: ['-']);
        }

        return $query->get(['id', 'cpny_id', 'site_name', 'tenancy_site_id']);
    }

    private function mallOrFail($id)
    {
        $mall = $this->malls()->firstWhere('id', (int) $id);
        abort_unless($mall, 422, 'This mall is not a Fit Out site.');

        return $mall;
    }

    /** IFCA staging (db_das): one row per contract and lot. */
    private function ifca()
    {
        return DB::connection('pgsql5')->table('staging_contract_agreement')->where('status', 'A');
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
    private function ifcaLots($mall, string $level, string $term = ''): array
    {
        $rows = $this->ifca()->where('cpny_id', trim($mall->cpny_id))->where('level_no', $level)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('lot_no', 'ilike', "%$term%")->orWhere('trade_name', 'ilike', "%$term%")))
            ->orderByDesc('commence_date')->orderByDesc('id')
            ->get(['lot_no', 'level_no', 'property_cd', 'area', 'area_uom', 'trade_name', 'tenant_no', 'contract_no', 'commence_date', 'terminate_date', 'status_kontrak']);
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
            'property'   => $r->property_cd, 'area' => $r->area, 'area_uom' => $r->area_uom, 'trade_name' => $r->trade_name, 'tenant_no' => $r->tenant_no,
            'contract_no' => $r->contract_no, 'commence_date' => $r->commence_date, 'terminate_date' => $r->terminate_date, 'status_kontrak' => $r->status_kontrak,
        ];
    }

    private function folderName(?string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]+/', ' ', (string) $name)));

        return $clean !== '' ? $clean : 'UNNAMED';
    }

    private function unitByEid(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        $unit = $id ? $this->db()->table('msunit')->where('id', $id)->where('status', 'A')->first() : null;
        abort_unless($unit, 404);
        abort_unless($this->malls()->contains('id', (int) $unit->ms_site_id), 403, 'This unit is outside your company access.');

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
            'statuses' => ['VACANT' => 'Vacant', 'FITOUT' => 'Under Fit Out', 'OPERATIONAL' => 'Operational', 'PULLOUT' => 'Pull Out', 'RENOVASI' => 'Renovasi'],
        ]);
    }

    /** The units of an IFCA floor, to pick one: lot, area, latest tenant, and whether a Master Unit already exists. */
    public function ifcaUnits(Request $request)
    {
        $this->authorizeUnit();
        $mall = $this->mallOrFail($request->query('site_id'));
        $level = trim((string) $request->query('level'));
        abort_if($level === '', 422, 'Select a floor first.');

        $used = $this->db()->table('msunit')->where('status', 'A')->where('ms_site_id', $mall->id)->pluck('unitcode')->map(fn ($c) => trim($c))->flip();

        return response()->json(collect($this->ifcaLots($mall, $level, trim((string) $request->query('q'))))->map(fn ($r, $lot) => [
            'lot' => $lot, 'area' => $r->area, 'trade_name' => $r->trade_name, 'used' => $used->has($lot), 'info' => $this->ifcaInfo($r),
        ])->values());
    }

    /** Options kept in mscategory by type: master_unit (Type Unit), master_AC (AC). */
    private function categories(string $type): array
    {
        return $this->db()->table('mscategory')->where('type', $type)->where('status', 'A')->orderBy('id')->pluck('name')->all();
    }

    private function unitTypes(): array
    {
        return $this->categories('master_unit');
    }

    /** Distinct used values, plus some starters: the inputs suggest them but still accept a new one. */
    private function distinct(string $table, string $col, array $seed): array
    {
        $used = $this->db()->table($table)->whereNotNull($col)->where($col, '<>', '')->distinct()->orderBy($col)->pluck($col)->all();

        return array_values(array_unique(array_merge($seed, $used)));
    }

    public function index(Request $request)
    {
        $this->authorizeUnit();
        $per = min(100, max(10, (int) $request->query('per_page', 25)));
        $term = trim((string) $request->query('q'));

        $query = $this->db()->table('msunit as u')
            ->leftJoin('mstenant as t', 't.id', '=', 'u.tenantid')
            ->where('u.status', 'A')
            ->whereIn('u.ms_site_id', $this->malls()->pluck('id')->all() ?: [0])
            ->when($request->filled('site_id'), fn ($q) => $q->where('u.ms_site_id', (int) $request->query('site_id')))
            ->when($request->filled('floor'), fn ($q) => $q->where('u.floorcode', $request->query('floor')))
            ->when($request->filled('unitstatus'), fn ($q) => $q->where('u.unitstatus', $request->query('unitstatus')))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('u.unitcode', 'like', "%$term%")->orWhere('u.unittype', 'like', "%$term%")->orWhere('t.storename', 'like', "%$term%")));

        $total = (clone $query)->count();
        $page = max(1, (int) $request->query('page', 1));
        $rows = $query->orderBy('u.ms_site_id')->orderBy('u.floorcode')->orderBy('u.unitcode')
            ->forPage($page, $per)->get(['u.*', 't.storename as tenantname']);

        $sites = $this->malls()->keyBy('id');

        return response()->json([
            'total' => $total, 'page' => $page, 'last' => max(1, (int) ceil($total / $per)),
            'data'  => $rows->map(fn ($u) => [
                'eid'        => Hashids::encode($u->id),
                'mall'       => $sites[$u->ms_site_id]->site_name ?? ('#' . $u->ms_site_id),
                'floor'      => $u->floorcode,
                'unitcode'   => $u->unitcode,
                'unittype'   => $u->unittype,
                'unitsize'   => $u->unitsize,
                'unitstatus' => $u->unitstatus,
                'tenant'     => $u->tenantname,
            ])->values(),
        ]);
    }

    // ----------------------------------------------------------------- detail

    private function detailRow(int $unitId)
    {
        return $this->db()->table('msunitdetail')->where('unitid', $unitId)->first();
    }

    private function files(int $unitId): array
    {
        return $this->db()->table('msunitfile')->where('unitid', $unitId)->where('status', 'A')->orderBy('id')->get()->map(fn ($f) => [
            'eid'  => Hashids::encode($f->id),
            'name' => $f->filename,
            'ext'  => $f->fileext,
            'size' => (int) $f->filesize,
            'url'  => route('tenantsupport.unit.file', [Hashids::encode($f->unitid), Hashids::encode($f->id)]),
        ])->all();
    }

    private function payload($unit): array
    {
        $detail = (array) ($this->detailRow($unit->id) ?: []);
        $tenant = $unit->tenantid ? $this->db()->table('mstenant')->where('id', $unit->tenantid)->value('storename') : null;
        $mall = $this->malls()->firstWhere('id', (int) $unit->ms_site_id);
        $lot = $mall ? ($this->ifcaLots($mall, (string) $unit->floorcode)[trim($unit->unitcode)] ?? null) : null;

        return [
            'eid'        => Hashids::encode($unit->id),
            'ms_site_id' => (string) $unit->ms_site_id,
            'mall'       => $mall->site_name ?? null,
            'floorcode'  => $unit->floorcode,
            'propertycd' => $unit->propertycd,
            'unitcode'   => $unit->unitcode,
            'unittype'   => $unit->unittype,
            'unitsize'   => $unit->unitsize,
            'pos_x'      => $unit->pos_x,
            'pos_y'      => $unit->pos_y,
            'unitstatus' => $unit->unitstatus,
            'tenant'     => $tenant,
            'ifca'       => $lot ? $this->ifcaInfo($lot) : null,
            'detail'     => collect(array_keys(self::DETAIL))->mapWithKeys(fn ($c) => [$c => $detail[$c] ?? null])->all(),
            'files'      => $this->files($unit->id),
        ];
    }

    public function show(string $eid)
    {
        $this->authorizeUnit();

        return response()->json($this->payload($this->unitByEid($eid)));
    }

    // ------------------------------------------------------------ create / edit

    /** Create: floor + unit must exist in IFCA for the mall's company. Edit: mall, floor and unit are fixed. */
    private function validated(Request $request, bool $creating, ?string $currentType = null, ?string $currentAc = null): array
    {
        $rules = [
            'unittype' => ['nullable', 'string', 'max:50'],
            'unitsize' => ['nullable', 'numeric', 'min:0'],
        ];
        if ($creating) {
            $rules += ['ms_site_id' => ['required', 'integer'], 'floorcode' => ['required', 'string', 'max:20'], 'unitcode' => ['required', 'string', 'max:50']];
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
            $lot = $this->ifcaLots($mall, trim($data['floorcode']))[trim($data['unitcode'])] ?? null;
            if (! $lot) {
                throw ValidationException::withMessages(['unitcode' => 'This floor / unit does not exist in IFCA for this mall.']);
            }
            if ($this->db()->table('msunit')->where('status', 'A')->where('ms_site_id', $mall->id)->where('unitcode', trim($data['unitcode']))->exists()) {
                throw ValidationException::withMessages(['unitcode' => 'A Master Unit already exists for this unit.']);
            }
            $data['_mall'] = $mall;
            $data['_lot'] = $lot;
        }

        return $data;
    }

    private function blank($v)
    {
        return ($v === '' || $v === null) ? null : $v;
    }

    /** What the user edits (also on create). */
    private function editColumns(array $data): array
    {
        return [
            'unittype' => $this->blank($data['unittype'] ?? null),
            'unitsize' => $this->blank($data['unitsize'] ?? null),
            // pos_x / pos_y are not edited here: they will be set from Mall Map
        ];
    }

    /** What comes from IFCA / the mall (create only). */
    private function ifcaColumns(array $data): array
    {
        $m = $data['_mall'];
        $lot = $data['_lot'];

        return [
            'ms_site_id' => (int) $m->id,
            'siteid'     => $this->blank(trim((string) $m->tenancy_site_id)),
            'cpny_id'    => $this->blank(trim((string) $m->cpny_id)),
            'floorcode'  => trim($lot->level_no),
            'propertycd' => $this->blank(trim((string) $lot->property_cd)),
            'unitcode'   => trim($lot->lot_no),
        ];
    }

    private function detailColumns(array $data): array
    {
        $out = [];
        foreach (array_keys(self::DETAIL) as $c) {
            $v = $data['detail'][$c] ?? null;
            $out[$c] = ($v === '' || $v === null) ? null : $v;
        }

        return $out;
    }

    /** Flat map of the tracked fields of a unit and its details (for the diff and the snapshot). */
    private function tracked($unit, $detail): array
    {
        $out = [];
        foreach (['ms_site_id', 'floorcode', 'propertycd', 'unitcode', 'unittype', 'unitsize', 'pos_x', 'pos_y', 'tenantid', 'unitstatus'] as $c) {
            $out[$c] = $unit->$c ?? null;
        }
        foreach (array_keys(self::DETAIL) as $c) {
            $out[$c] = $detail->$c ?? null;
        }

        return array_map(fn ($v) => $v === null ? null : (string) (is_numeric($v) ? (float) $v + 0 : $v), $out);
    }

    private function history(int $unitId, string $action, ?array $changes, array $snapshot): void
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
        if (! isset($data['unitsize']) || $data['unitsize'] === '') {
            $data['unitsize'] = $data['_lot']->area;
        }
        $user = Auth::user()->username;
        $now = now();

        $id = $this->db()->transaction(function () use ($data, $user, $now) {
            $id = $this->db()->table('msunit')->insertGetId($this->ifcaColumns($data) + $this->editColumns($data) + [
                'unitstatus' => 'VACANT', 'status' => 'A', 'created_user' => $user, 'created_datetime' => $now,
            ]);
            $this->db()->table('msunitdetail')->insert(['unitid' => $id, 'created_user' => $user, 'created_datetime' => $now] + $this->detailColumns($data));
            $this->history($id, 'CREATE', null, $this->tracked($this->db()->table('msunit')->find($id), $this->detailRow($id)));

            return $id;
        });

        return response()->json($this->payload($this->db()->table('msunit')->find($id)));
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $data = $this->validated($request, false, $unit->unittype, $this->detailRow($unit->id)->ac_type ?? null);
        $user = Auth::user()->username;
        $now = now();

        $this->db()->transaction(function () use ($unit, $data, $user, $now) {
            $before = $this->tracked($unit, $this->detailRow($unit->id));
            $this->db()->table('msunit')->where('id', $unit->id)->update($this->editColumns($data) + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            $detail = $this->detailColumns($data);
            if ($this->detailRow($unit->id)) {
                $this->db()->table('msunitdetail')->where('unitid', $unit->id)->update($detail + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            } else {
                $this->db()->table('msunitdetail')->insert(['unitid' => $unit->id, 'created_user' => $user, 'created_datetime' => $now] + $detail);
            }

            $after = $this->tracked($this->db()->table('msunit')->find($unit->id), $this->detailRow($unit->id));
            $changes = [];
            foreach ($after as $k => $v) {
                if (($before[$k] ?? null) !== $v) {
                    $changes[$k] = [$before[$k] ?? null, $v];
                }
            }
            if ($changes) {
                $onlyDetail = ! array_intersect(array_keys($changes), ['ms_site_id', 'floorcode', 'propertycd', 'unitcode', 'unittype', 'unitsize', 'pos_x', 'pos_y']);
                $this->history($unit->id, $onlyDetail ? 'DETAIL' : 'UPDATE', $changes, $after);
            }
        });

        return response()->json($this->payload($this->db()->table('msunit')->find($unit->id)));
    }

    public function destroy(string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        abort_if($unit->tenantid, 422, 'This unit is linked to a tenant. Unlink it from the tenant first.');

        $this->db()->transaction(function () use ($unit) {
            $this->db()->table('msunit')->where('id', $unit->id)->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
            $this->history($unit->id, 'DEACTIVATE', null, $this->tracked($unit, $this->detailRow($unit->id)));
        });

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ files

    public function upload(Request $request, string $eid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $request->validate(['files' => ['required', 'array', 'min:1', 'max:20'], 'files.*' => ['file', 'max:' . self::FILE_MAX_KB]]);

        $mall = $this->malls()->firstWhere('id', (int) $unit->ms_site_id);
        $folder = 'att-fitoutme/' . $this->folderName($mall->site_name ?? 'UNNAMED') . '/Unit/' . $this->folderName($unit->unitcode);
        $user = Auth::user()->username;

        foreach ($request->file('files') as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, self::FILE_EXT, true)) {
                throw ValidationException::withMessages(['files' => $file->getClientOriginalName() . ': only .jpeg, .png, .pdf and .dwg files are allowed.']);
            }
            $size = $file->getSize();
            $path = $this->gcsUpload($file, $folder);
            $fid = $this->db()->table('msunitfile')->insertGetId([
                'unitid' => $unit->id, 'filepath' => $path, 'filename' => $file->getClientOriginalName(), 'fileext' => $ext, 'filesize' => $size,
                'status' => 'A', 'created_user' => $user, 'created_datetime' => now(),
            ]);
            $this->history($unit->id, 'FILE_ADD', ['file' => [null, $file->getClientOriginalName()]], ['file_id' => $fid, 'file' => $file->getClientOriginalName()]);
        }

        return response()->json($this->files($unit->id));
    }

    public function destroyFile(string $eid, string $fid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $fileId = Hashids::decode($fid)[0] ?? null;
        $file = $fileId ? $this->db()->table('msunitfile')->where('id', $fileId)->where('unitid', $unit->id)->where('status', 'A')->first() : null;
        abort_unless($file, 404);

        $this->db()->table('msunitfile')->where('id', $file->id)->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
        $this->gcsDelete($file->filepath);
        $this->history($unit->id, 'FILE_DEL', ['file' => [$file->filename, null]], ['file_id' => $file->id, 'file' => $file->filename]);

        return response()->json($this->files($unit->id));
    }

    /** Streams a file (the bucket is private). */
    public function file(string $eid, string $fid)
    {
        $this->authorizeUnit();
        $unit = $this->unitByEid($eid);
        $fileId = Hashids::decode($fid)[0] ?? null;
        $file = $fileId ? $this->db()->table('msunitfile')->where('id', $fileId)->where('unitid', $unit->id)->where('status', 'A')->first() : null;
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
        $unit = $this->unitByEid($eid);

        return response()->json($this->db()->table('trunithistory')->where('unitid', $unit->id)->orderByDesc('id')->limit(200)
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
