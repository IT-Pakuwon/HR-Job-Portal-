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

    public function index()
    {
        $this->authorizeMap();
        $malls = $this->malls();

        return view('pages.tenancy.mall-map', [
            'malls'  => $malls,
            'floors' => $malls->mapWithKeys(fn ($m) => [$m->id => $this->floorsOf($m)->map(fn ($f) => ['id' => (string) $f->id, 'name' => $f->location_name])->values()]),
            'colors' => collect(self::COLORS)->map(fn ($c, $k) => ['key' => $k, 'label' => $c[0], 'hex' => $c[1]])->values(),
        ]);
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
        $tenants = TsTenant::query()->whereIn('id', $pins->pluck('tenant_id'))->get(['id', 'storename', 'unit', 'siteid', 'unittype', 'typestatus'])->keyBy('id');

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
                'tenantid'  => (int) $p->tenant_id,
                'tenant'    => $tenants[$p->tenant_id]->storename ?? '(tenant deleted)',
                'unit'      => $tenants[$p->tenant_id]->unit ?? '',
                'x'         => (float) $p->pos_x,
                'y'         => (float) $p->pos_y,
                'color'     => $p->color,
            ])->values(),
        ];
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

        $tenants = TsTenant::query()
            ->whereIn('siteid', $sites ?: ['-'])
            ->where('status', '<>', 'X')
            ->where('storename', '<>', '')
            ->when($taken, fn ($q) => $q->whereNotIn('id', $taken))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('storename', 'like', "%$term%")->orWhere('unit', 'like', "%$term%")))
            ->orderBy('storename')->orderBy('id')
            ->limit(40)
            ->get(['id', 'storename', 'unit', 'status', 'unittype', 'typestatus']);

        return response()->json($tenants->map(fn (TsTenant $t) => [
            'id'    => $t->id,
            'text'  => $t->storename . ($t->unit ? ' - ' . $t->unit : ''),
            'color' => $this->suggestColor($t),
        ])->values());
    }

    /** The colour a tenant's status suggests; the user can change it. */
    private function suggestColor(TsTenant $t): string
    {
        $type = (string) $t->unittype;
        $sub = (string) $t->typestatus;

        if ($t->status === 'V' || $type === TsTenant::VACANT_TYPE) {
            return $sub === 'Pullout' ? 'PULLOUT' : 'VACANT';
        }
        if ($type === TsTenant::FIT_OUT_TYPE) {
            return $sub === 'Renovasi' ? 'RENOVASI' : 'FITOUT';
        }

        return 'OPERATIONAL';
    }

    private function validatePin(Request $request, bool $creating): array
    {
        return $request->validate([
            'map'      => [$creating ? 'required' : 'nullable', 'string'],
            'tenantid' => [$creating ? 'required' : 'nullable', 'integer'],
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
        $tenant = TsTenant::query()->whereIn('siteid', $this->sitesOf($this->mallOrFail($map->site_id)) ?: ['-'])->find($data['tenantid']);
        abort_unless($tenant, 422, 'Tenant is not part of this mall.');
        abort_if($this->db()->table('ms_mall_map_pin')->where('map_id', $map->id)->where('tenant_id', $tenant->id)->where('status', 'A')->exists(), 422, 'This tenant already has a pin on this map.');

        $id = $this->db()->table('ms_mall_map_pin')->insertGetId([
            'map_id' => $map->id, 'tenant_id' => $tenant->id, 'pos_x' => $data['x'], 'pos_y' => $data['y'], 'color' => $data['color'],
            'status' => 'A', 'created_by' => Auth::user()->username, 'created_at' => now(),
        ]);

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

        return response()->json($this->pinJson($pin->id));
    }

    public function destroyPin(string $eid)
    {
        $this->authorizeMap();
        $pin = $this->pinByEid($eid);
        $this->db()->table('ms_mall_map_pin')->where('id', $pin->id)->update(['status' => 'X', 'deleted_by' => Auth::user()->username, 'deleted_at' => now()]);

        return response()->json(['ok' => true]);
    }

    private function pinJson(int $id): array
    {
        $p = $this->db()->table('ms_mall_map_pin')->where('id', $id)->first();
        $t = TsTenant::query()->find($p->tenant_id, ['id', 'storename', 'unit']);

        return ['eid' => Hashids::encode($p->id), 'tenantid' => (int) $p->tenant_id, 'tenant' => $t->storename ?? '', 'unit' => $t->unit ?? '', 'x' => (float) $p->pos_x, 'y' => (float) $p->pos_y, 'color' => $p->color];
    }
}
