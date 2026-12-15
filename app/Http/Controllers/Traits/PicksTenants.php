<?php

namespace App\Http\Controllers\Traits;

use App\Models\Tenancy\TsSite;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantCompany;
use App\Support\TenantRelationScope;

/** The "Tenant Name" dropdown of the Tenancy Support forms: only tenants of the user's own companies, for every role. */
trait PicksTenants
{
    private function tenants()
    {
        return TsTenant::query()->notFuture()->whereIn('siteid', $this->ownSiteIds());
    }

    /** The typed Select2 term; anything that is not plain text (a hand-edited ?q[]=) counts as empty. */
    private function searchTerm(\Illuminate\Http\Request $request): string
    {
        $q = $request->query('q');

        return is_string($q) ? trim($q) : '';
    }

    private function tenantLabel(TsTenant $t): string
    {
        return $t->storename . ($t->unit ? ' - ' . $t->unit : '') . ($t->siteid ? ' (' . $t->siteid . ')' : '');
    }

    /** The sites of the signed-in user's companies. */
    private function ownSiteIds(): array
    {
        return TenantRelationScope::companySiteIds();
    }

    /**
     * One Select2 page of active tenants (30). Matches store name, unit, tenant company or site name.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: bool}  [results, is there a next page]
     */
    private function searchTenants(string $term, int $page, bool $activeOnly = true): array
    {
        $like = '%' . $term . '%';

        $tenants = $this->tenants()
            ->when($activeOnly, fn ($q) => $q->where('status', 'A'))
            ->where('storename', '<>', '') // a row without a store name cannot be told apart
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('storename', 'like', $like)
                ->orWhere(fn ($u) => $u->unitMatches($like))
                ->orWhereIn('tenantcompanyid', TsTenantCompany::query()->select('id')->where('tenantcompanyname', 'like', $like))
                ->orWhereIn('siteid', TsSite::query()->select('siteid')->where('sitename', 'like', $like))))
            ->orderBy('storename')
            ->orderBy('id')
            ->skip(($page - 1) * 30)
            ->take(31) // one extra tells whether there is a next page
            ->get(['id', 'tenantid', 'storename', 'unitid', 'siteid', 'tenantcompanyid']);
        TsTenant::primeUnits($tenants);

        $shown = $tenants->take(30);
        $sites = TsSite::query()->pluck('sitename', 'siteid');
        $companies = TsTenantCompany::query()
            ->whereIn('id', $shown->pluck('tenantcompanyid')->filter()->unique()->values())
            ->pluck('tenantcompanyname', 'id');

        $results = $shown->map(fn (TsTenant $t) => [
            'id'      => $t->tenantid,
            'text'    => $this->tenantLabel($t),
            'meta'    => implode(' · ', array_filter([$sites[$t->siteid] ?? $t->siteid, $companies[$t->tenantcompanyid] ?? null])),
            'floorid' => $t->floorid ? (int) $t->floorid : null,
        ])->values();

        return [$results, $tenants->count() > 30];
    }
}
