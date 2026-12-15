<?php

namespace App\Models\Tenancy;

use App\Models\User;
use App\Support\TenantRelationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** One entry of Tenancy Support > Tenant Activity Log. */
class TsTenantActivity extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'tr_tenantactivity';
    public $timestamps = false;

    protected $fillable = [
        'docnbr', 'date_mode', 'start_date', 'end_date', 'tenantid', 'siteid', 'floorid', 'activitytypeid', 'description', 'visitor_count',
        'chargeable', 'charge_type', 'nominal', 'remarks', 'status',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    /** mscategory.type that lists the activity types. */
    public const TYPE_CATEGORY = 'TYPE_ACTIVITY';

    public const CHARGEABLE = ['C' => 'Charge', 'F' => 'Free Of Charge'];

    /** Barter / Compensation, asked only for a charged activity. */
    public const CHARGE_TYPES = ['B' => 'Barter', 'C' => 'Compensation'];

    /** Active entries the user may see: the user's own, plus those of tenants on the user's sites. */
    public function scopeVisibleTo(Builder $query, ?User $user = null, bool $mineOnly = false): Builder
    {
        $user ??= Auth::user();
        $sites = $mineOnly ? TenantRelationScope::companySiteIds($user) : TenantRelationScope::siteIds($user);

        return $query->where($this->qualifyColumn('status'), 'A')->when($sites !== null, fn ($q) => $q->where(fn ($w) => $w
            ->where($this->qualifyColumn('created_user'), $user->username)
            ->orWhereIn($this->qualifyColumn('tenantid'), TsTenant::query()->select('tenantid')->whereIn('siteid', $sites))));
    }

    /** activity id => ['Y-m-d', ...] of the "specific dates" entries. */
    public static function specificDates(Collection $rows): Collection
    {
        $ids = $rows->where('date_mode', 'S')->pluck('id');

        return $ids->isEmpty() ? collect() : DB::connection('mysql5')->table('tr_tenantactivity_date')
            ->whereIn('activityid', $ids->all())
            ->orderBy('activity_date')
            ->get()
            ->groupBy('activityid')
            ->map(fn ($dates) => $dates->map(fn ($d) => substr((string) $d->activity_date, 0, 10))->values());
    }
}
