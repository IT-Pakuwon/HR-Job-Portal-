<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\PicksTenants;
use App\Models\Tenancy\TsTenant;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Options of the Tenant filter above the Tenancy Support lists. */
class TsListFilterController extends Controller
{
    use PicksTenants;

    private const ROLES = ['ACCESSTR', 'ACCESSTS', 'ACCESSFITOUT', 'ACCESSFITOUTADMIN', 'ACCESSCHECKERTS', 'ACCESSCHECKERSEC'];

    public function tenantOptions(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->isPrimaryAdmin()
            || collect(self::ROLES)->contains(fn ($role) => $user->hasRole($role))
            || DB::connection('mysql5')->table('user')->where('username', $user->username)->where('usertype', 'CHECKER')->where('status', 'A')->exists()), 403);

        // vacated tenants stay selectable: their documents are still in the lists
        [$results, $more] = $this->searchTenants($this->searchTerm($request), max(1, (int) $request->query('page', 1)), false);

        return response()->json(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    /** Replaces the trait's: every site on "All List", narrowed to the chosen site. */
    private function tenants()
    {
        $sites = TenantRelationScope::listSiteIds();

        return TsTenant::query()->notFuture()
            ->when($sites !== null, fn ($q) => $q->whereIn('siteid', $sites))
            ->when(request()->filled('siteid'), fn ($q) => $q->where('siteid', request()->query('siteid')));
    }
}
