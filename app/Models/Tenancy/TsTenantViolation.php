<?php

namespace App\Models\Tenancy;

use App\Models\User;
use App\Support\TenantRelationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** One entry of Tenancy Support > Violation Log. */
class TsTenantViolation extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'tr_tenantviolation';
    public $timestamps = false;

    protected $fillable = [
        'docnbr', 'violation_date', 'tenantid', 'siteid', 'floorid', 'categoryid', 'take_action', 'charge_amount', 'remarks', 'status',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    /** mscategory.type that lists the violation categories. */
    public const TYPE_CATEGORY = 'TYPE_VIOLATION';

    public const ACTIONS = ['C' => 'Charge', 'W' => 'Warning'];

    /** msattachment.doctype of the photos, so no permit or WPS attachment list ever shows them. */
    public const PHOTO_DOCTYPE = 'TVL';

    /** msattachment.refnbr (13 characters at most) of an entry's photos. */
    public static function photoRef(int $id): string
    {
        return self::PHOTO_DOCTYPE . str_pad((string) $id, 10, '0', STR_PAD_LEFT);
    }

    /** Active entries the user may see: the user's own, plus those of tenants on the user's sites. */
    public function scopeVisibleTo(Builder $query, ?User $user = null, bool $mineOnly = false): Builder
    {
        $user ??= Auth::user();
        $sites = $mineOnly ? TenantRelationScope::companySiteIds($user) : TenantRelationScope::siteIds($user);

        return $query->where($this->qualifyColumn('status'), 'A')->when($sites !== null, fn ($q) => $q->where(fn ($w) => $w
            ->where($this->qualifyColumn('created_user'), $user->username)
            ->orWhereIn($this->qualifyColumn('tenantid'), TsTenant::query()->select('tenantid')->whereIn('siteid', $sites))));
    }
}
