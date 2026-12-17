<?php

namespace App\Models\Tenancy;

use Illuminate\Database\Eloquent\Model;

class TsTenant extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'mstenant';
    public $timestamps = false;

    /** mscategory.type used for tenant categories. */
    public const CATEGORY_TYPE = 'Tenant';

    /** mscategory.type that lists the "Type" choices; mstenant.unittype stores the name. */
    public const UNIT_TYPE_CATEGORY = 'Tenant Type';
    /** mscategory.type of the "Tipe Tenant" classes (Anchor, F&B, Retail ...). */
    public const TENANT_TYPE_CATEGORY = 'TYPE_TENANT';
    /** The Type name that sets status V (Pull Out does too). */
    public const VACANT_TYPE = 'Vacant';
    /** A queued next tenant of a unit: it does not take the unit (the unit can still have its current tenant). */
    public const FUTURE_TYPE = 'Future';
    public const BRAND_TYPES = ['Local', 'International'];
    public const CONTRACT_STATUSES = ['Active', 'Expired', 'Pending', 'Terminated'];
    /** The Type name that requires Fit Out Date and Target Opening Date. */
    public const FIT_OUT_TYPE = 'Under Fit Out';
    public const RENOVASI_TYPE = 'Renovasi';
    public const PULL_OUT_TYPE = 'Pull Out';
    /** The Type name that requires Opening Date. */
    public const OCCUPIED_TYPE = 'Operational';
    /** "Type Status" choices per Type; other types have none. */
    public const TYPE_STATUSES = [
        self::FIT_OUT_TYPE  => ['Relokasi', 'Tenant Upcoming'],
        self::OCCUPIED_TYPE => ['Tenant Baru Buka', 'Buka Setelah Renovasi', 'Buka Setelah Relokasi'],
    ];

    protected $fillable = [
        'tenantid', 'storename', 'tenantcompanyid', 'siteid', 'cpny_id', 'unitid', 'locationid', 'floorid', 'unit', 'picname', 'picphone', 'picemail', 'trpicname', 'trpicphone', 'trpicemail', 'status',
        'unittype', 'unittype_categoryid', 'tenanttype', 'tenanttype_categoryid', 'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan',
        'is_warned', 'warning_reason', 'allow_sik', 'allow_sia', 'allow_simkb_in', 'allow_simkb_out', 'allow_simkb_inout', 'allow_sikfo', 'allow_simbfo', 'allow_sikbfo',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    /** The next tenant code of a site: T + siteid + 6 digits (TGC000001, TKK000001). Counted in mstenantseq, so it is safe when two users save at once. */
    public static function nextTenantId(string $siteId): string
    {
        $siteId = trim($siteId);
        $db = \Illuminate\Support\Facades\DB::connection('mysql5');
        $db->statement('INSERT INTO mstenantseq (siteid, last_no) VALUES (?, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)', [$siteId]);
        $no = (int) $db->selectOne('SELECT LAST_INSERT_ID() AS n')->n;

        return 'T' . $siteId . str_pad((string) $no, 6, '0', STR_PAD_LEFT);
    }

    /** Without the queued next tenants (Type Future): they are not on the unit yet, so pickers, blasts and maps leave them out. */
    public function scopeNotFuture($query)
    {
        return $query->whereRaw("coalesce(" . $query->getModel()->qualifyColumn('unittype') . ", '') <> ?", [self::FUTURE_TYPE]);
    }

    /** The tenant's Master Unit row (msunit), read once per unit per request. */
    public function unitRow()
    {
        $id = trim((string) $this->unitid);
        if ($id === '') return null;

        return self::$unitCache[$id] ??= $this->getConnection()->table('msunit')->where('unitid', $id)->first();
    }

    private static array $unitCache = [];

    /** Loads the Master Units of a list of tenants in one query, so reading unit / unitsize / floorid on each does not query again. */
    public static function primeUnits($tenants): void
    {
        $ids = collect($tenants)->pluck('unitid')->map(fn ($i) => trim((string) $i))->filter()->unique()->diff(array_keys(self::$unitCache))->values()->all();
        if (! $ids) return;
        foreach (\Illuminate\Support\Facades\DB::connection('mysql5')->table('msunit')->whereIn('unitid', $ids)->get() as $u) self::$unitCache[trim($u->unitid)] = $u;
    }

    /** Tenants whose Master Unit name or code matches the LIKE pattern. */
    public function scopeUnitMatches($query, string $like)
    {
        return $query->whereIn($query->getModel()->qualifyColumn('unitid'), fn ($s) => $s->from('msunit')->select('unitid')->where(fn ($w) => $w->where('unitname', 'like', $like)->orWhere('unitcode', 'like', $like)));
    }

    /** Unit name, area and floor come from the Master Unit, not from mstenant. */
    public function getUnitAttribute($value = null)
    {
        if ($value !== null) return $value;
        $u = $this->unitRow();

        return $u ? ($u->unitname ?: $u->unitcode) : null;
    }

    public function getUnitsizeAttribute($value = null)
    {
        if ($value !== null) return $value;
        $u = $this->unitRow();

        return $u && $u->unitsize !== null ? (float) $u->unitsize : null;
    }

    /** The msfloor id that matches the unit's floor code (used to prefill Floor in the log screens). */
    public function getFlooridAttribute($value = null)
    {
        if ($value !== null) return $value;
        $u = $this->unitRow();

        return $u ? \App\Support\TenantUnit::floorId($u->floorcode) : null;
    }

    public function tenantCompany()
    {
        return $this->belongsTo(TsTenantCompany::class, 'tenantcompanyid');
    }

    public function categories()
    {
        return $this->belongsToMany(TsCategory::class, 'mstenantcategory', 'tenantid', 'categoryid', 'tenantid', 'id');
    }

    /** Active ones only: a removed correspondent keeps its row with status X. */
    public function correspondents()
    {
        return $this->hasMany(TsTenantCorrespondent::class, 'tenantid', 'tenantid')->where('status', 'A');
    }

    public function userTenants()
    {
        return $this->hasMany(TsUserTenant::class, 'tenantid', 'tenantid');
    }
}
