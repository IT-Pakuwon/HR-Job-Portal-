<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\Tenancy\TsTenant;
use App\Models\Usercpny;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Mall Map, for ACCESSFITOUT users and admins.
 * One picture per mall (a Purchasing ms_site ticked Fit Out) and floor; pins sit on it in percent of the picture and point at a master tenant.
 * Everything is stored in db_opsys (PGSQL7);  malls come from ms_site (site_fitout), floors and tenants from dbtenancy.
 */
class TsMallMapController extends Controller
{
    use UploadsToGcs;

    private const CONN = 'pgsql7';

    /** pin colour key => [label, hex] */
    public const COLORS = [
        'VACANT'      => ['Vacant', '#64748b'],
        'FITOUT'      => ['Under Fit Out', '#eab308'],
        'OPERATIONAL' => ['Operational', '#16a34a'],
        'PULLOUT'     => ['Pull Out', '#ec4899'],
        'RENOVASI'    => ['Renovasi', '#f97316'],
        'FUTURE'      => ['Future Tenant', '#3b82f6'],
    ];

    private function authorizeMap(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSFITOUT') || $user->hasRole('ACCESSFITOUTADMIN') || $user->isPrimaryAdmin()), 403);
    }

    /** The malls: Purchasing ms_site rows ticked "Fit Out". ACCESSFITOUTADMIN sees all of them, everyone else only the sites of their companies. */
    private function malls()
    {
        $query = DB::connection('pgsql')->table('ms_site')->where('status', 'A')->where('site_fitout', true)->orderBy('site_name');

        if (! Auth::user()->hasRole('ACCESSFITOUTADMIN')) {
            $own = Usercpny::where('username', Auth::user()->username)->where('status', 'A')->pluck('cpny_id')->map(fn ($c) => trim($c))->all();
            $query->whereIn('cpny_id', $own ?: ['-']);
        }

        return $query->get(['id', 'cpny_id', 'site_name', 'tenancy_site_id']);
    }

    /** The mall (ms_site row) of an id, or 403 when it is not a Fit Out site the user may see. */
    private function mallOrFail($siteId)
    {
        $mall = $this->malls()->firstWhere('id', (int) $siteId);
        abort_unless($mall, 403, 'This mall is outside your access.');

        return $mall;
    }

    /** The legacy tenancy site ids of a mall (ms_site.tenancy_site_id); empty when it is not linked, then it has no tenants to pin. */
    private function sitesOf($mall): array
    {
        $t = trim((string) ($mall->tenancy_site_id ?? ''));

        return $t === '' ? [] : [$t];
    }

    /** The floors of a mall: its company's active Purchasing ms_location rows. */
    private function floorsOf($mall)
    {
        return DB::connection('pgsql')->table('ms_location')->where('status', 'A')->where('cpny_id', $mall->cpny_id)->orderBy('id')->get(['id', 'location_name']);
    }

    private function floorOrFail($mall, $floorId)
    {
        $floor = $this->floorsOf($mall)->firstWhere('id', (int) $floorId);
        abort_unless($floor, 422, 'Floor not found for this mall.');

        return $floor;
    }

    /** A mall / floor name as a bucket folder name: letters, digits, space, dash and underscore only. */
    private function folderName(?string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]+/', ' ', (string) $name)));

        return $clean !== '' ? $clean : 'UNNAMED';
    }

    private function db()
    {
        return DB::connection(self::CONN);
    }

    private function mapRow(int $siteId, int $floorId)
    {
        return $this->db()->table('ms_mall_map')->where('site_id', $siteId)->where('floor_id', $floorId)->where('status', 'A')->first();
    }

    private function mapByEid(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        $row = $id ? $this->db()->table('ms_mall_map')->where('id', $id)->where('status', 'A')->first() : null;
        abort_unless($row, 404);
        $this->mallOrFail($row->site_id);

        return $row;
    }

    private function pinByEid(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        $pin = $id ? $this->db()->table('ms_mall_map_pin')->where('id', $id)->where('status', 'A')->first() : null;
        abort_unless($pin, 404);
        $this->mapById($pin->map_id);

        return $pin;
    }

    private function mapById(int $id)
    {
        $row = $this->db()->table('ms_mall_map')->where('id', $id)->where('status', 'A')->first();
        abort_unless($row, 404);
        $this->mallOrFail($row->site_id);

        return $row;
    }

    public function index(?array $deep = null)
    {
        $this->authorizeMap();
        $malls = $this->malls();

        $user = Auth::user();

        return view('pages.tenancy.mall-map', [
            // View Unit / View Tenant on the pin card follow the Master Data tab screens (access from the role)
            'canUnit'   => (bool) $user?->canScreen('TSMASTERUNIT'),
            'canTenant' => (bool) $user?->canScreen('TSMASTERTENANT'),
            'deep'   => $deep,
            'malls'  => $malls,
            'floors' => $malls->mapWithKeys(fn ($m) => [$m->id => $this->floorsOf($m)->map(fn ($f) => ['id' => (string) $f->id, 'name' => $f->location_name])->values()]),
            'colors' => collect(self::COLORS)->map(fn ($c, $k) => ['key' => $k, 'label' => $c[0], 'hex' => $c[1]])->values(),
        ]);
    }

    /** /mall-map/view|edit-tenant|edit-unit/{eid}: the same page, opened on the mall + floor of the pin with its Unit / Tenant panel (and edit form). */
    public function deepLink(string $eid, string $mode)
    {
        $this->authorizeMap();
        $pin = $this->pinByEid($eid);
        $map = $this->mapById((int) $pin->map_id);

        return $this->index(['eid' => $eid, 'mode' => $mode, 'cpny' => (string) $map->site_id, 'floor' => (string) $map->floor_id]);
    }

    /** A mall + floor: its picture (if any) and pins. */
    public function map(Request $request)
    {
        $this->authorizeMap();
        $mall = $this->mallOrFail($request->query('site_id'));
        $floorId = (int) $this->floorOrFail($mall, $request->query('floor_id'))->id;
        $map = $this->mapRow((int) $mall->id, $floorId);

        return response()->json($this->payload($map, $this->sitesOf($mall)));
    }

    private function payload($map, array $sites): array
    {
        if (! $map) {
            return ['map' => null, 'pins' => []];
        }

        $pins = $this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('status', 'A')->orderBy('id')->get();
        $tenants = TsTenant::query()->whereIn('tenantid', $pins->pluck('tenant_id'))->get(['id', 'tenantid', 'storename', 'unitid', 'siteid', 'status', 'unittype', 'typestatus', 'perusahaan', 'picname', 'picphone', 'is_warned'])->keyBy('tenantid');
        TsTenant::primeUnits($tenants);
        $leases = $this->leases($tenants->pluck('tenantid')->all());
        $fo = $this->fitOutProgress($tenants);

        return [
            'map' => [
                'eid'    => Hashids::encode($map->id),
                'url'    => route('tenantsupport.mallmap.image', Hashids::encode($map->id)) . '?v=' . strtotime((string) ($map->updated_at ?: $map->created_at)),
                'name'   => $map->image_name,
                'width'  => $map->image_width,
                'height' => $map->image_height,
            ],
            'pins' => $pins->map(fn ($p) => [
                'eid'       => Hashids::encode($p->id),
                'tenantid'  => (string) $p->tenant_id,
                'tenant'    => $tenants[$p->tenant_id]->storename ?? '(tenant deleted)',
                'unit'      => $tenants[$p->tenant_id]->unit ?? '',
                'x'         => (float) $p->pos_x,
                'y'         => (float) $p->pos_y,
                // the colour follows the tenant's current status (the stored colour is only a fallback)
                'color'     => isset($tenants[$p->tenant_id]) ? $this->suggestColor($tenants[$p->tenant_id]) : $p->color,
                'info'      => isset($tenants[$p->tenant_id]) ? $this->pinInfo($tenants[$p->tenant_id], $leases) : null,
                // Daily Report progress of a unit in Fit Out / Renovasi / Pull Out; null for the others
                'fo'        => $fo[$p->tenant_id] ?? null,
            ])->values(),
        ];
    }

    /** tenantid => [progress, days_since, late, last] of the last Daily Report, for the tenants whose unit is in Fit Out. */
    private function fitOutProgress($tenants): array
    {
        $units = \Illuminate\Support\Facades\DB::connection('mysql5')->table('msunit')->where('status', 'A')->whereIn('unitstatus', ['FITOUT', 'RENOVASI', 'PULLOUT'])
            ->whereIn('tenantid', $tenants->keys()->all() ?: ['-'])->get(['unitid', 'tenantid'])->keyBy('tenantid');
        if ($units->isEmpty()) {
            return [];
        }
        $last = $this->db()->table('tr_daily_report')->where('status', 'A')->whereIn('unit_id', $units->pluck('unitid')->all())
            ->orderByDesc('report_date')->get(['unit_id', 'tenant_id', 'report_date', 'progress']);
        $today = \Carbon\Carbon::today();
        $out = [];
        foreach ($units as $tid => $u) {
            $l = $last->first(fn ($r) => $r->unit_id === $u->unitid && $r->tenant_id === $tid);
            $since = $l ? (int) \Carbon\Carbon::parse($l->report_date)->diffInDays($today) : null;
            $out[$tid] = ['progress' => $l ? (int) $l->progress : null, 'days_since' => $since, 'late' => $l ? $since >= 2 : true, 'last' => $l?->report_date];
        }

        return $out;
    }

    /** Streams the picture (the bucket is private). */
    public function image(string $eid)
    {
        $this->authorizeMap();
        $map = $this->mapByEid($eid);
        $bytes = $this->gcsDownload($map->image_path);
        abort_unless($bytes !== null, 404);

        return response($bytes, 200, [
            'Content-Type'  => (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** Upload (or replace) the picture of a mall floor. Pins stay, they are kept in percent. */
    public function upload(Request $request)
    {
        $this->authorizeMap();
        $data = $request->validate([
            'site_id'  => ['required', 'integer'],
            'floor_id' => ['required', 'integer'],
            'image'    => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:30720'],
        ]);
        $mall = $this->mallOrFail($data['site_id']);
        $floor = $this->floorOrFail($mall, $data['floor_id']);

        $file = $request->file('image');
        $size = @getimagesize($file->getRealPath()) ?: [null, null];
        // pkwjkt-attachment/att-fitoutme/<MALL>/<floor name>/<file>
        $path = $this->gcsUpload($file, 'att-fitoutme/' . $this->folderName($mall->site_name) . '/' . $this->folderName($floor->location_name));
        $now = now();
        $user = Auth::user()->username;
        $old = $this->mapRow((int) $mall->id, (int) $floor->id);

        if ($old) {
            $this->db()->table('ms_mall_map')->where('id', $old->id)->update([
                'image_path' => $path, 'image_name' => $file->getClientOriginalName(), 'image_width' => $size[0], 'image_height' => $size[1],
                'floor_name' => $floor->location_name, 'updated_by' => $user, 'updated_at' => $now,
            ]);
            $this->gcsDelete($old->image_path);
        } else {
            $this->db()->table('ms_mall_map')->insert([
                'site_id' => $mall->id, 'cpny_id' => trim((string) $mall->cpny_id), 'floor_id' => $floor->id, 'floor_name' => $floor->location_name, 'image_path' => $path,
                'image_name' => $file->getClientOriginalName(), 'image_width' => $size[0], 'image_height' => $size[1],
                'status' => 'A', 'created_by' => $user, 'created_at' => $now,
            ]);
        }

        return response()->json($this->payload($this->mapRow((int) $mall->id, (int) $floor->id), $this->sitesOf($mall)));
    }

    /** Removes the picture together with its pins. */
    public function destroyMap(string $eid)
    {
        $this->authorizeMap();
        $map = $this->mapByEid($eid);
        $stamp = ['status' => 'X', 'deleted_by' => Auth::user()->username, 'deleted_at' => now()];
        foreach ($this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('status', 'A')->pluck('tenant_id') as $tid) $this->syncUnitPosition((string) $tid, null, null);
        $this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('status', 'A')->update($stamp);
        $this->db()->table('ms_mall_map')->where('id', $map->id)->update($stamp);
        $this->gcsDelete($map->image_path);

        return response()->json(['ok' => true]);
    }

    /** Select search of the tenants of the mall, not yet pinned on this map. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeMap();
        $mall = $this->mallOrFail($request->query('site_id'));
        $sites = $this->sitesOf($mall);
        $term = trim((string) $request->query('q'));
        $map = $this->mapRow((int) $mall->id, (int) $request->query('floor_id'));
        $taken = $map ? $this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('status', 'A')->pluck('tenant_id')->all() : [];

        $tenants = TsTenant::query()->notFuture()
            ->whereIn('siteid', $sites ?: ['-'])
            ->where('status', '<>', 'X')
            ->where('storename', '<>', '')
            ->when($taken, fn ($q) => $q->whereNotIn('tenantid', $taken))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('storename', 'like', "%$term%")->orWhere(fn ($u) => $u->unitMatches("%$term%"))))
            ->orderBy('storename')->orderBy('id')
            ->limit(40)
            ->get(['id', 'tenantid', 'storename', 'unitid', 'status', 'unittype', 'typestatus']);
        TsTenant::primeUnits($tenants);

        return response()->json($tenants->map(fn (TsTenant $t) => [
            'id'    => $t->tenantid,
            'text'  => $t->storename . ($t->unit ? ' - ' . $t->unit : ''),
            'color' => $this->suggestColor($t),
        ])->values());
    }

    /** The colour a tenant's status suggests; the user can change it. */
    private function suggestColor(TsTenant $t): string
    {
        $type = (string) $t->unittype;
        $sub = (string) $t->typestatus;

        if ($type === TsTenant::PULL_OUT_TYPE) return 'PULLOUT';
        if ($t->status === 'V' || $type === TsTenant::VACANT_TYPE) return 'VACANT';
        if ($type === TsTenant::RENOVASI_TYPE) return 'RENOVASI';
        if ($type === TsTenant::FIT_OUT_TYPE) return 'FITOUT';

        return 'OPERATIONAL';
    }

    private function validatePin(Request $request, bool $creating): array
    {
        return $request->validate([
            'map'      => [$creating ? 'required' : 'nullable', 'string'],
            'tenantid' => [$creating ? 'required' : 'nullable', 'string'],
            'x'        => ['required', 'numeric', 'between:0,100'],
            'y'        => ['required', 'numeric', 'between:0,100'],
            'color'    => ['required', 'in:' . implode(',', array_keys(self::COLORS))],
        ]);
    }

    public function storePin(Request $request)
    {
        $this->authorizeMap();
        $data = $this->validatePin($request, true);
        $map = $this->mapByEid($data['map']);
        $tenant = TsTenant::query()->whereIn('siteid', $this->sitesOf($this->mallOrFail($map->site_id)) ?: ['-'])->where('tenantid', $data['tenantid'])->first();
        abort_unless($tenant, 422, 'Tenant is not part of this mall.');
        abort_if($this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('tenant_id', $tenant->tenantid)->where('status', 'A')->exists(), 422, 'This tenant already has a pin on this map.');

        $id = $this->db()->table('ms_mall_map_pin')->insertGetId([
            'map_id' => $map->id, 'tenant_id' => $tenant->tenantid, 'pos_x' => $data['x'], 'pos_y' => $data['y'], 'color' => $data['color'],
            'status' => 'A', 'created_by' => Auth::user()->username, 'created_at' => now(),
        ]);
        $this->syncUnitPosition($tenant->tenantid, $data['x'], $data['y']);

        return response()->json($this->pinJson($id));
    }

    public function updatePin(Request $request, string $eid)
    {
        $this->authorizeMap();
        $pin = $this->pinByEid($eid);
        $data = $this->validatePin($request, false);

        $this->db()->table('ms_mall_map_pin')->where('id', $pin->id)->update([
            'pos_x' => $data['x'], 'pos_y' => $data['y'], 'color' => $data['color'],
            'updated_by' => Auth::user()->username, 'updated_at' => now(),
        ]);
        $this->syncUnitPosition((string) $pin->tenant_id, $data['x'], $data['y']);

        return response()->json($this->pinJson($pin->id));
    }

    public function destroyPin(string $eid)
    {
        $this->authorizeMap();
        $pin = $this->pinByEid($eid);
        $this->db()->table('ms_mall_map_pin')->where('id', $pin->id)->update(['status' => 'X', 'deleted_by' => Auth::user()->username, 'deleted_at' => now()]);
        $this->syncUnitPosition((string) $pin->tenant_id, null, null);

        return response()->json(['ok' => true]);
    }

    /** Data of the pin's Master Unit and Master Tenant for the side panel (read-only, grouped rows; each part only for users whose role has that Master Data screen). */
    public function detail(string $eid)
    {
        $this->authorizeMap();
        $pin = $this->pinByEid($eid);
        $tenant = TsTenant::query()->where('tenantid', $pin->tenant_id)->first();
        abort_unless($tenant, 404, 'The tenant of this pin no longer exists.');
        $user = Auth::user();
        $db = DB::connection('mysql5');
        $dash = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : (string) $v;
        $date = fn ($v) => $v ? date('d/m/Y', strtotime((string) $v)) : '-';
        $tel = fn ($v) => trim((string) $v) === '' ? null : 'tel:' . preg_replace('/[^0-9+]/', '', (string) $v);
        $mail = fn ($v) => trim((string) $v) === '' ? null : 'mailto:' . trim((string) $v);
        $size = fn ($b) => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';

        $unit = null;
        $edit = [];
        if ($user->canScreen('TSMASTERUNIT') && trim((string) $tenant->unitid) !== '') {
            $u = $db->table('msunit')->where('unitid', trim($tenant->unitid))->first();
            if ($u) {
                $d = $db->table('msunitdetail')->where('unitid', $u->unitid)->first();
                $files = $db->table('msunitfile')->where('unitid', $u->unitid)->where('status', 'A')->orderBy('id')->get(['filename', 'filesize']);
                $mall = DB::connection('pgsql')->table('ms_site')->whereRaw('trim(tenancy_site_id) = ?', [trim((string) $u->siteid)])->value('site_name');
                $dv = fn ($c) => $dash($d->$c ?? null);
                $cat = fn ($type) => $db->table('mscategory')->where('type', $type)->where('status', 'A')->orderBy('id')->pluck('name')->all();
                $edit['unit'] = [
                    'opts' => ['types' => $cat('master_unit'), 'acTypes' => $cat('master_AC')],
                    'form' => ['unitname' => $u->unitname, 'floorname' => $u->floorname, 'unittype' => $u->unittype, 'unitsize' => $u->unitsize, 'detail' => collect(['electric_watt', 'cable_tufur', 'dirty_water_points', 'dirty_water_inch', 'clean_water_inch', 'gas_inch', 'exhaust_cfm', 'fresh_air_cfm', 'sprinkler_points', 'smoke_detector_points', 'heat_detector_points', 'hydrant_box_units', 'phone_cable_lines', 'ac_type', 'ac_count'])->mapWithKeys(fn ($c) => [$c => $d->$c ?? null])->all()],
                ];
                $unit = [
                    'title' => $u->unitname ?: $u->unitcode,
                    'kpis' => [['Unit type', $dash($u->unittype)], ['Area', $u->unitsize === null ? '-' : number_format((float) $u->unitsize, 0) . ' m²'], ['Floor', $dash($u->floorname ?: $u->floorcode)]],
                    'groups' => [
                        ['title' => 'Unit', 'rows' => [
                            ['Mall', $dash($mall)], ['Floor', $dash($u->floorname ?: $u->floorcode)], ['Unit code', $dash($u->unitcode)], ['Unit name', $dash($u->unitname)],
                            ['Unit type', $dash($u->unittype)], ['Area', $u->unitsize === null ? '-' : number_format((float) $u->unitsize, 2) . ' m²'],
                            ['Status unit', $dash($u->unitstatus)], ['Active', $u->status === 'A' ? 'Active' : 'Inactive'],
                            ['Position', $u->pos_x === null ? '-' : round((float) $u->pos_x, 2) . '% , ' . round((float) $u->pos_y, 2) . '%'],
                        ]],
                        ['title' => 'Technical facilities', 'grid' => true, 'rows' => [
                            ['Electric (watt)', $dv('electric_watt')], ['AC type', $dv('ac_type')], ['AC count', $dv('ac_count')],
                            ['Exhaust (CFM)', $dv('exhaust_cfm')], ['Fresh air (CFM)', $dv('fresh_air_cfm')],
                            ['Sprinkler points', $dv('sprinkler_points')], ['Smoke detector points', $dv('smoke_detector_points')], ['Heat detector points', $dv('heat_detector_points')],
                            ['Hydrant box units', $dv('hydrant_box_units')], ['Phone cable lines', $dv('phone_cable_lines')],
                            ['Dirty water (points / inch)', ($d && ($d->dirty_water_points !== null || $d->dirty_water_inch !== null)) ? ($d->dirty_water_points ?? '-') . ' / ' . ($d->dirty_water_inch ?? '-') : '-'],
                            ['Clean water (inch)', $dv('clean_water_inch')], ['Gas (inch)', $dv('gas_inch')], ['Cable', $dv('cable_tufur')],
                        ]],
                        ['title' => 'IFCA', 'grid' => true, 'rows' => [
                            ['Trade name', $dash($u->ifca_trade_name)], ['Company', $dash($u->ifca_company)], ['Tenant no.', $dash($u->ifca_tenant_no)], ['Contract no.', $dash($u->ifca_contract_no)],
                            ['Area', $u->ifca_area === null ? '-' : number_format((float) $u->ifca_area, 2) . ' ' . $u->ifca_area_uom], ['Commence', $date($u->ifca_commence_date)],
                            ['Terminate', $date($u->ifca_terminate_date)], ['Contract status', $dash($u->ifca_status_kontrak)],
                        ]],
                        ['title' => 'Documents & images (' . $files->count() . ')', 'rows' => $files->map(fn ($f) => [$f->filename, $size((int) $f->filesize)])->all() ?: [['-', 'No file']]],
                    ],
                ];
            }
        }

        $ten = null;
        if ($user->canScreen('TSMASTERTENANT')) {
            $lease = $this->leases([$tenant->tenantid])[$tenant->tenantid] ?? null;
            $catRows = $db->table('mstenantcategory as x')->join('mscategory as k', 'k.id', '=', 'x.categoryid')->where('x.tenantid', $tenant->tenantid)->orderBy('k.name')->get(['k.id', 'k.name']);
            $cats = $catRows->pluck('name')->all();
            $edit['tenant'] = [
                'opts' => ['ttypes' => \App\Models\Tenancy\TsCategory::where('type', TsTenant::UNIT_TYPE_CATEGORY)->where('status', 'A')->orderBy('id')->pluck('name')->all()],
                'form' => $tenant->only(['tenantcompanyid', 'unitid', 'storename', 'picname', 'picphone', 'picemail', 'unittype', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan', 'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact']) + ['categoryids' => $catRows->pluck('id')->all()],
            ];
            $docs = $db->table('mstenantdocument')->where('tenantid', $tenant->tenantid)->where('status', 'A')->orderBy('id')->get(['doctype', 'filename', 'filesize']);
            $l = fn ($c) => $lease ? $lease->$c : null;
            $ten = [
                'title' => $tenant->storename,
                'kpis' => [['Lease start', $date($l('lease_start'))], ['Lease end', $date($l('lease_end'))], ['PIC', $dash($tenant->picname)]],
                'groups' => [
                    ['title' => 'Tenant', 'rows' => [
                        ['Tenant ID', $dash($tenant->tenantid)], ['Type', $dash($tenant->unittype)], ['Type status', $dash($tenant->typestatus)],
                        ['Category', $dash(implode(', ', $cats))], ['Status', ['A' => 'Active', 'V' => 'Vacant', 'X' => 'Inactive'][$tenant->status] ?? $dash($tenant->status)],
                        ['Company', $dash($tenant->perusahaan)], ['Company address', $dash($tenant->perusahaan_alamat)],
                    ]],
                    ['title' => 'Person in charge (PIC)', 'rows' => [['Name', $dash($tenant->picname)], ['WhatsApp', $dash($tenant->picphone), $tel($tenant->picphone)], ['Email', $dash($tenant->picemail), $mail($tenant->picemail)]]],
                    ['title' => 'Lessee (Penyewa)', 'rows' => [['Name', $dash($tenant->lessee_name)], ['Phone', $dash($tenant->lessee_phone), $tel($tenant->lessee_phone)], ['Email', $dash($tenant->lessee_email), $mail($tenant->lessee_email)], ['Contact person', $dash($tenant->lessee_contact)]]],
                    ['title' => 'Lease information', 'grid' => true, 'rows' => [
                        ['Lease start', $date($l('lease_start'))], ['Lease end', $date($l('lease_end'))], ['Period', $l('lease_months') ? $l('lease_months') . ' months' : '-'],
                        ['Memo no.', $dash($l('memo_no'))], ['Memo date', $date($l('memo_date'))], ['Handover', $date($l('handover_date'))],
                        ['Project start', $date($l('project_start'))], ['Project duration', $l('project_weeks') ? $l('project_weeks') . ' weeks' : '-'], ['Project end', $date($l('project_end'))],
                        ['PIC FO', $dash($l('pic_fo'))], ['Negotiation note', $dash($l('negotiation_note'))],
                    ]],
                    ['title' => 'Documents (' . $docs->count() . ')', 'rows' => $docs->map(fn ($f) => [$dash($f->doctype), $f->filename . ' · ' . $size((int) $f->filesize)])->all() ?: [['-', 'No document']]],
                ],
            ];
        }

        return response()->json([
            'name'   => $tenant->storename,
            'color'  => $this->suggestColor($tenant),
            'status' => trim($tenant->unittype . ' ' . ($tenant->typestatus ? '· ' . $tenant->typestatus : '')),
            'subtitle' => trim(($unit['groups'][0]['rows'][0][1] ?? '') . ' · ' . ($tenant->unit ?? ''), ' ·'),
            'unit_eid'  => trim((string) $tenant->unitid) !== '' ? \Vinkla\Hashids\Facades\Hashids::encodeHex(bin2hex(trim((string) $tenant->unitid))) : null,
            'tenant_pk' => $tenant->id,
            'edit'   => $edit,
            'unit'   => $unit,
            'tenant' => $ten,
        ]);
    }

    /** The pin is the position of the tenant's Master Unit: Position X / Y (%) on the unit follow the pin, and are cleared when the pin goes. */
    private function syncUnitPosition(string $tenantId, $x, $y): void
    {
        $unitId = trim((string) TsTenant::query()->where('tenantid', $tenantId)->value('unitid'));
        if ($unitId === '') return;

        DB::connection('mysql5')->table('msunit')->where('unitid', $unitId)->update([
            'pos_x' => $x, 'pos_y' => $y, 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now(),
        ]);
    }

    private function pinJson(int $id): array
    {
        $p = $this->db()->table('ms_mall_map_pin')->where('id', $id)->first();
        $t = TsTenant::query()->where('tenantid', $p->tenant_id)->first(['id', 'tenantid', 'storename', 'unitid', 'siteid', 'status', 'unittype', 'typestatus', 'perusahaan', 'picname', 'picphone', 'is_warned']);

        return ['eid' => Hashids::encode($p->id), 'tenantid' => (string) $p->tenant_id, 'tenant' => $t->storename ?? '', 'unit' => $t->unit ?? '', 'x' => (float) $p->pos_x, 'y' => (float) $p->pos_y, 'color' => $t ? $this->suggestColor($t) : $p->color, 'info' => $t ? $this->pinInfo($t, $this->leases([$t->tenantid])) : null];
    }

    /** Current lease of each tenant code (mstenantlease), keyed by tenant code. */
    private function leases(array $codes): array
    {
        $codes = array_values(array_filter(array_unique($codes)));
        if (! $codes) return [];

        return DB::connection('mysql5')->table('mstenantlease')->whereIn('tenantid', $codes)->where('is_current', 1)->where('status', 'A')->get()->keyBy('tenantid')->all();
    }

    /** What the Selected Pin card shows about the tenant (mstenant + its Master Unit + current lease). */
    private function pinInfo(TsTenant $t, array $leases): array
    {
        $u = $t->unitRow();
        $l = $leases[$t->tenantid] ?? null;
        $date = fn ($d) => $d ? substr((string) $d, 0, 10) : null;

        return [
            'unit'        => $t->unit,
            'unit_eid'    => $t->unitid ? \Vinkla\Hashids\Facades\Hashids::encodeHex(bin2hex(trim((string) $t->unitid))) : null,
            'floor'       => $u ? ($u->floorname ?: $u->floorcode) : null,
            'area'        => $t->unitsize,
            'unittype'    => $t->unittype,
            'typestatus'  => $t->typestatus,
            'unit_type'   => $u->unittype ?? null,
            'company'     => $t->perusahaan,
            'picname'     => $t->picname,
            'picphone'    => $t->picphone,
            'lease_start' => $date($l->lease_start ?? null),
            'lease_end'   => $date($l->lease_end ?? null),
            'warned'      => (int) $t->is_warned === 1,
        ];
    }
}
