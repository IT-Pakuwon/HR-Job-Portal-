<?php

namespace App\Models\Tenancy;

use App\Models\User;
use App\Support\TenantRelationScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/** One entry of Tenancy Support > Calendar Event. */
class TsTenantEvent extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'trtenantevent';
    public $timestamps = false;

    protected $fillable = [
        'title', 'categoryid', 'date_mode', 'start_date', 'end_date', 'location', 'color', 'tenantid', 'siteid', 'all_tenant_sites', 'description', 'status',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    /** Shown for an event that is for every tenant of the listed sites. */
    public static function allTenantLabel(string $sites): string
    {
        return 'Semua tenant (' . str_replace(',', ', ', $sites) . ')';
    }

    /** mscategory.type that lists the activity types (Jenis Kegiatan). */
    public const TYPE_CATEGORY = 'TYPE_EVENT';

    /** Marker colours (Warna penanda) => name shown in the form; the first one is the default. */
    public const COLORS = [
        '#0969da' => 'Biru',
        '#15803d' => 'Hijau',
        '#8a6500' => 'Cokelat',
        '#d1242f' => 'Merah',
        '#8250df' => 'Ungu',
        '#0f766e' => 'Toska',
        '#bf1b89' => 'Magenta',
        '#bc4c00' => 'Oranye',
        '#4d7c0f' => 'Zaitun',
        '#0679a8' => 'Biru Laut',
        '#be185d' => 'Marun',
        '#636c76' => 'Abu-abu',
    ];

    /** A reminder shows in Notifications while the event runs and this many days before it. */
    public const REMIND_DAYS = 7;

    /** Active events the user may see: those without a tenant, plus those of a tenant (or all tenants) on the user's sites. */
    public function scopeVisibleTo(Builder $query, ?User $user = null, bool $mineOnly = false): Builder
    {
        $sites = $mineOnly ? TenantRelationScope::companySiteIds($user) : TenantRelationScope::siteIds($user);

        return $query->where('status', 'A')->when($sites !== null, fn ($q) => $q->where(function ($w) use ($sites) {
            $w->where(fn ($none) => $none->whereNull('tenantid')->whereNull('all_tenant_sites'))
                ->orWhereIn('tenantid', TsTenant::query()->select('tenantid')->whereIn('siteid', $sites));
            foreach ($sites as $site) {
                $w->orWhereRaw('FIND_IN_SET(?, all_tenant_sites)', [$site]);
            }
        }));
    }

    /** event id => ['Y-m-d', ...] of the "specific dates" events. */
    public static function specificDates(Collection $events): Collection
    {
        $ids = $events->where('date_mode', 'S')->pluck('id');

        return $ids->isEmpty() ? collect() : DB::connection('mysql5')->table('trtenanteventdate')
            ->whereIn('eventid', $ids->all())
            ->orderBy('event_date')
            ->get()
            ->groupBy('eventid')
            ->map(fn ($rows) => $rows->map(fn ($r) => substr((string) $r->event_date, 0, 10))->values());
    }

    /** Notification items for ongoing and upcoming events (same shape as DocumentNotificationService). */
    public static function remindersFor(User $user): Collection
    {
        $today = today()->toDateString();
        $limit = today()->addDays(self::REMIND_DAYS)->toDateString();

        $events = self::query()->visibleTo($user)
            ->where('end_date', '>=', $today)
            ->where('start_date', '<=', $limit)
            ->get();

        $dates = self::specificDates($events);
        $tenants = TsTenant::query()->whereIn('tenantid', $events->pluck('tenantid')->filter()->unique()->values())->pluck('storename', 'tenantid');
        $creators = User::query()->whereIn('username', $events->pluck('created_user')->filter()->unique()->values())->pluck('name', 'username');

        return $events->map(function (self $e) use ($today, $limit, $dates, $tenants, $creators) {
            $start = substr((string) $e->start_date, 0, 10);

            if ($e->date_mode === 'S') {
                // the next chosen day; each day is its own reminder
                $day = ($dates[$e->id] ?? collect())->first(fn ($d) => $d >= $today);
                if (! $day || $day > $limit) {
                    return null;
                }
                [$from, $ongoing, $keyDate] = [$day, $day === $today, $day];
                $when = $ongoing ? 'Today' : 'On ' . Carbon::parse($day)->format('d M Y');
            } else {
                $end = substr((string) $e->end_date, 0, 10);
                [$from, $ongoing, $keyDate] = [max($start, $today), $start <= $today, $start];
                $when = Carbon::parse($start)->format('d M Y') . ($end !== $start ? ' to ' . Carbon::parse($end)->format('d M Y') : '');
            }

            $eid = Hashids::encode($e->id);

            return [
                'key'        => 'TSEVT_' . $e->id . '_' . str_replace('-', '', $keyDate) . ($ongoing ? '_NOW' : ''),
                'hid'        => $eid,
                'docid'      => $e->title,
                'status'     => 'TS_EVENT',
                'label'      => $ongoing ? 'Ongoing Event' : 'Upcoming Event',
                'message'    => implode(' · ', array_filter([$when, $e->location, $e->all_tenant_sites ? self::allTenantLabel($e->all_tenant_sites) : ($tenants[$e->tenantid] ?? null)])),
                'cpnyid'     => null,
                'url'        => '/tenant-support/calendar',
                'href'       => '/tenant-support/calendar?event=' . $eid . '&date=' . $from,
                'by'         => $creators[$e->created_user] ?? $e->created_user,
                'updated_at' => $e->lastupdate_datetime ?: $e->created_datetime,
            ];
        })->filter()->values();
    }
}
