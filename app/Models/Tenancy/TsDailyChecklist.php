<?php

namespace App\Models\Tenancy;

use App\Models\User;
use App\Support\TenantRelationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** One entry of Tenancy Support > Daily Checklist. */
class TsDailyChecklist extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'tr_dailychecklist';
    public $timestamps = false;

    protected $fillable = [
        'checklist_date', 'pic', 'tenantid', 'floorid', 'subject', 'description', 'status', 'remarks', 'siteids',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    public const STATUSES = ['O' => 'Open', 'P' => 'In Progress', 'D' => 'Done', 'X' => 'Cancelled'];

    /** Statuses a checklist can be set to; X is reached only through Cancel. */
    public const WORKING = ['O', 'P', 'D'];

    /** The user's own entries, plus those of the user's sites. Admins see everything. */
    public function scopeVisibleTo(Builder $query, ?User $user = null, bool $mineOnly = false): Builder
    {
        $user ??= Auth::user();
        $sites = $mineOnly ? TenantRelationScope::companySiteIds($user) : TenantRelationScope::siteIds($user);

        return $query->when($sites !== null, fn ($q) => $q->where(function ($w) use ($sites, $user) {
            $w->where($this->qualifyColumn('created_user'), $user->username);
            foreach ($sites as $site) {
                $w->orWhereRaw('FIND_IN_SET(?, ' . $this->qualifyColumn('siteids') . ')', [$site]);
            }
        }));
    }
}
