<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\PicksTenants;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsSite;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Calendar Event: activities typed in by Tenant Relation (ACCESSTR) and admins.
 * Everyone with access sees the events (TsTenantEvent::scopeVisibleTo); only the creator edits or deletes one.
 */
class TsTenantEventController extends Controller
{
    use PicksTenants;

    private function authorizeCalendar(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSTR') || $user->isPrimaryAdmin()), 403);
    }

    public function index()
    {
        $this->authorizeCalendar();

        return view('pages.tenancy.calendar', [
            // retired types stay in the list so older events still show their name
            'categories' => TsCategory::query()->where('type', TsTenantEvent::TYPE_CATEGORY)->orderBy('id')->get(['id', 'name', 'status']),
            'colors'     => TsTenantEvent::COLORS,
            'sites'      => TsSite::query()->when(\App\Support\TenantRelationScope::filterSiteIds() !== null, fn ($q) => $q->whereIn('siteid', $this->ownSiteIds()))->orderBy('sitename')->get(['siteid', 'sitename']),
        ]);
    }

    /** Select2 search of the Tenant Name field: "Semua tenant", then the tenants the user has access to. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeCalendar();
        $term = $this->searchTerm($request);
        $page = max(1, (int) $request->query('page', 1));
        [$results, $more] = $this->searchTenants($term, $page);

        // "Semua tenant" leads the list, also when it is what was typed
        $own = $this->ownSiteIds();
        if ($page === 1 && $own && ($term === '' || mb_stripos('semua tenant all tenant', $term) !== false)) {
            $sites = TsSite::query()->pluck('sitename', 'siteid');
            $results->prepend([
                'id'   => 'all',
                'text' => TsTenantEvent::allTenantLabel(implode(',', $own)),
                'meta' => collect($own)->map(fn ($s) => $sites[$s] ?? $s)->implode(' · '),
            ]);
        }

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => $more],
        ]);
    }

    /** Events touching the visible range; `end` is exclusive, as FullCalendar sends it. */
    public function data(Request $request)
    {
        $this->authorizeCalendar();
        $range = $request->validate([
            'start' => 'required|date_format:Y-m-d',
            'end'   => 'required|date_format:Y-m-d|after:start',
            'siteid' => 'nullable|string|max:5',
        ]);
        $site = trim((string) $request->query('siteid'));

        $events = TsTenantEvent::query()
            ->visibleTo()
            ->when(\App\Support\TenantRelationScope::adminMyList(), fn ($q) => $q->visibleTo(null, true))
            // one tenant: its own events plus the "all tenants" events of its site
            ->when($request->filled('tenantid'), function ($q) use ($request) {
                $tenantSite = (string) TsTenant::query()->where('tenantid', $request->tenantid)->value('siteid');
                $q->where(fn ($w) => $w->where('tenantid', $request->tenantid)->orWhereRaw('FIND_IN_SET(?, all_tenant_sites)', [$tenantSite]));
            })
            ->where('start_date', '<', $range['end'])
            ->where('end_date', '>=', $range['start'])
            // one site: its tenants' events, "all tenants" events that include it, and events not tied to a tenant
            ->when($site !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('siteid', $site)
                ->orWhereIn('tenantid', TsTenant::query()->select('tenantid')->where('siteid', $site))
                ->orWhereRaw('FIND_IN_SET(?, all_tenant_sites)', [$site])
                ->orWhere(fn ($none) => $none->whereNull('tenantid')->whereNull('all_tenant_sites'))))
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        $dates = TsTenantEvent::specificDates($events);
        $tenants = TsTenant::query()
            ->whereIn('tenantid', $events->pluck('tenantid')->filter()->unique()->values())
            ->get(['id', 'tenantid', 'storename', 'unitid', 'siteid'])
            ->keyBy('tenantid');
        TsTenant::primeUnits($tenants);
        $sites = TsSite::query()->pluck('sitename', 'siteid');
        $names = User::query()
            ->whereIn('username', $events->pluck('created_user')->merge($events->pluck('lastupdate_user'))->filter()->unique()->values())
            ->pluck('name', 'username');

        return response()->json([
            'data' => $events->map(fn (TsTenantEvent $e) => [
                'eid'         => Hashids::encode($e->id),
                'title'       => $e->title,
                'categoryid'  => (int) $e->categoryid,
                'date_mode'   => $e->date_mode,
                'start_date'  => substr((string) $e->start_date, 0, 10),
                'end_date'    => substr((string) $e->end_date, 0, 10),
                'dates'       => $dates[$e->id] ?? [],
                'location'    => $e->location ?? '',
                'color'       => $e->color,
                'tenantid'    => $e->tenantid ? (string) $e->tenantid : null,
                'all_tenants' => (bool) $e->all_tenant_sites,
                // filled only when the event is for one tenant
                'tenant_name' => ! $e->all_tenant_sites && $tenants->has($e->tenantid) ? (string) $tenants[$e->tenantid]->storename : '',
                'tenant_info' => ! $e->all_tenant_sites && $tenants->has($e->tenantid) ? implode(' · ', array_filter([
                    $tenants[$e->tenantid]->unit ? 'Unit ' . $tenants[$e->tenantid]->unit : null,
                    $sites[$tenants[$e->tenantid]->siteid] ?? $tenants[$e->tenantid]->siteid,
                ])) : '',
                'tenant'      => $e->all_tenant_sites
                    ? TsTenantEvent::allTenantLabel($e->all_tenant_sites)
                    : ($tenants->has($e->tenantid) ? $this->tenantLabel($tenants[$e->tenantid]) : ''),
                'description' => $e->description ?? '',
                'can_edit'    => $this->isCreator($e),
                'created_by'  => $names[$e->created_user] ?? $e->created_user,
                'created_at'  => substr((string) $e->created_datetime, 0, 16),
                'updated_by'  => $e->lastupdate_user ? ($names[$e->lastupdate_user] ?? $e->lastupdate_user) : null,
                'updated_at'  => $e->lastupdate_datetime ? substr((string) $e->lastupdate_datetime, 0, 16) : null,
            ])->concat($this->finishedFitOut($request, $range, $site, $sites))->values(),
        ]);
    }

    /**
     * "Finished Fit Out": the Target End of the Fit Out schedule on Master Tenant, shown on the calendar the day it falls.
     * Read-only: it follows the tenant's current lease, so it is changed in Master Tenant only.
     */
    private function finishedFitOut(Request $request, array $range, string $site, $siteNames)
    {
        $siteIds = \App\Support\TenantRelationScope::adminMyList()
            ? \App\Support\TenantRelationScope::companySiteIds()
            : \App\Support\TenantRelationScope::siteIds();

        $rows = DB::connection('mysql5')->table('mstenantlease as l')
            ->join('mstenant as t', 't.tenantid', '=', 'l.tenantid')
            ->where('l.is_current', 1)->where('l.status', 'A')->where('t.status', 'A')
            ->whereNotNull('l.project_end')
            ->where('l.project_end', '>=', $range['start'])->where('l.project_end', '<', $range['end'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('t.siteid', $siteIds))
            ->when($site !== '', fn ($q) => $q->where('t.siteid', $site))
            ->when($request->filled('tenantid'), fn ($q) => $q->where('t.tenantid', $request->tenantid))
            ->orderBy('l.project_end')
            ->get(['t.id', 't.tenantid', 't.storename', 't.unitid', 't.siteid', 'l.project_end']);

        $tenants = TsTenant::query()->whereIn('tenantid', $rows->pluck('tenantid'))->get(['id', 'tenantid', 'storename', 'unitid', 'siteid'])->keyBy('tenantid');
        TsTenant::primeUnits($tenants);

        return $rows->map(function ($r) use ($tenants, $siteNames) {
            $date = substr((string) $r->project_end, 0, 10);
            $unit = $tenants[$r->tenantid]->unit ?? null;

            return [
                'eid'         => 'fo-' . $r->tenantid,
                'title'       => 'Finished Fit Out',
                'categoryid'  => 0,
                'date_mode'   => 'R',
                'start_date'  => $date,
                'end_date'    => $date,
                'dates'       => [],
                'location'    => '',
                'color'       => '#0f766e',
                'tenantid'    => (string) $r->tenantid,
                'all_tenants' => false,
                'tenant_name' => (string) $r->storename,
                'tenant_info' => implode(' · ', array_filter([$unit ? 'Unit ' . $unit : null, $siteNames[$r->siteid] ?? $r->siteid])),
                'tenant'      => (string) $r->storename,
                'description' => 'Target End of the Fit Out schedule on Master Tenant. Change it there; it cannot be changed here.',
                'can_edit'    => false,
                'created_by'  => 'Master Tenant',
                'created_at'  => $date,
                'updated_by'  => null,
                'updated_at'  => null,
            ];
        });
    }

    /** @return array{0: array, 1: string[]}  [event columns, chosen days of a "specific dates" event] */
    private function input(Request $request, ?TsTenantEvent $event = null): array
    {
        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'categoryid'  => 'required|integer',
            'date_mode'   => 'required|in:R,S',
            'start_date'  => 'required_if:date_mode,R|nullable|date_format:Y-m-d',
            'end_date'    => 'required_if:date_mode,R|nullable|date_format:Y-m-d|after_or_equal:start_date',
            'dates'       => 'required_if:date_mode,S|nullable|array|max:100',
            'dates.*'     => 'date_format:Y-m-d|distinct',
            'location'    => 'nullable|string|max:200',
            'color'       => ['required', Rule::in(array_keys(TsTenantEvent::COLORS))],
            'tenantid'    => ['nullable', 'string', 'max:20', Rule::requiredIf(fn () => ! $request->boolean('all_tenants'))],
            'all_tenants' => 'nullable|boolean',
            'description' => 'nullable|string|max:5000',
        ], [
            'start_date.required_if' => 'Pilih tanggal kegiatan.',
            'end_date.required_if'   => 'Pilih tanggal kegiatan.',
            'dates.required_if'      => 'Pilih tanggal kegiatan.',
            'tenantid.required'      => 'Pilih tenant (atau Semua tenant).',
        ], [
            'title' => 'judul kegiatan', 'categoryid' => 'jenis kegiatan', 'location' => 'lokasi',
            'color' => 'warna penanda', 'tenantid' => 'tenant', 'description' => 'deskripsi',
        ]);

        // a type or tenant already saved on the event stays valid even if it was retired since
        $categoryOk = TsCategory::query()
            ->where('id', $data['categoryid'])
            ->where('type', TsTenantEvent::TYPE_CATEGORY)
            ->when((int) $data['categoryid'] !== (int) $event?->categoryid, fn ($q) => $q->where('status', 'A'))
            ->exists();
        abort_unless($categoryOk, 422, 'Pilih jenis kegiatan.');

        $allSites = null;
        $tenantId = $data['tenantid'] ?? null;
        if (! empty($data['all_tenants'])) {
            // an event already for all tenants keeps the sites it was saved with
            $allSites = $event?->all_tenant_sites ?: implode(',', $this->ownSiteIds());
            abort_if($allSites === '', 422, 'Akun Anda belum punya akses ke site mana pun.');
            $tenantId = null;
        }
        abort_if(
            $tenantId && (string) $event?->tenantid !== (string) $tenantId && ! $this->tenants()->where('tenantid', $tenantId)->exists(),
            422,
            'Tenant tersebut di luar akses Anda.'
        );

        $dates = [];
        if ($data['date_mode'] === 'S') {
            $dates = collect($data['dates'])->unique()->sort()->values()->all();
            [$start, $end] = [$dates[0], end($dates)];
        } else {
            [$start, $end] = [$data['start_date'], $data['end_date']];
        }

        return [[
            'title'       => $data['title'],
            'categoryid'  => $data['categoryid'],
            'date_mode'   => $data['date_mode'],
            'start_date'  => $start,
            'end_date'    => $end,
            'location'    => $data['location'] ?? null,
            'color'       => $data['color'],
            'tenantid'    => $tenantId,
            // the tenant's site; an event for all tenants keeps its list in all_tenant_sites, one without a tenant takes the user's site when they have only one
            'siteid'      => $tenantId ? TsTenant::query()->where('tenantid', $tenantId)->value('siteid') : ($allSites ? null : (count($this->ownSiteIds()) === 1 ? $this->ownSiteIds()[0] : null)),
            'all_tenant_sites' => $allSites,
            'description' => $data['description'] ?? null,
        ], $dates];
    }

    private function saveDates(int $eventId, array $dates): void
    {
        $table = fn () => DB::connection('mysql5')->table('trtenanteventdate');

        $table()->where('eventid', $eventId)->delete();
        if ($dates) {
            $table()->insert(array_map(fn ($d) => ['eventid' => $eventId, 'event_date' => $d], $dates));
        }
    }

    private function isCreator(TsTenantEvent $event): bool
    {
        return strcasecmp(trim((string) $event->created_user), trim((string) Auth::user()->username)) === 0;
    }

    /** The event to edit or delete: only its creator may. */
    private function findOwn(string $eid): TsTenantEvent
    {
        $event = TsTenantEvent::query()->visibleTo()->findOrFail(Hashids::decode($eid)[0] ?? 0);
        abort_unless($this->isCreator($event), 403, 'Hanya pembuat kegiatan yang dapat mengubah atau menghapusnya.');

        return $event;
    }

    public function store(Request $request)
    {
        $this->authorizeCalendar();
        [$columns, $dates] = $this->input($request);

        DB::connection('mysql5')->transaction(function () use ($columns, $dates) {
            $event = TsTenantEvent::create($columns + [
                'status'           => 'A',
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);
            $this->saveDates($event->id, $dates);
        });

        return response()->json(['message' => 'Kegiatan disimpan']);
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeCalendar();
        $event = $this->findOwn($eid);
        [$columns, $dates] = $this->input($request, $event);

        DB::connection('mysql5')->transaction(function () use ($event, $columns, $dates) {
            $event->update($columns + [
                'lastupdate_user'     => Auth::user()->username,
                'lastupdate_datetime' => now(),
            ]);
            $this->saveDates($event->id, $dates);
        });

        return response()->json(['message' => 'Kegiatan diperbarui']);
    }

    public function destroy(string $eid)
    {
        $this->authorizeCalendar();

        $this->findOwn($eid)->update([
            'status'              => 'X',
            'lastupdate_user'     => Auth::user()->username,
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Kegiatan dihapus']);
    }
}
