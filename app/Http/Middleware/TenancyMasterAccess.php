<?php

namespace App\Http\Middleware;

use App\Http\Controllers\TenantSupportController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard of the Master Data endpoints (tenancy/master/*), following the same screen rights as the tabs of
 * Tenancy Support > Master Data. Admins and TRACCESS (the admin Master page) always pass.
 *
 *   TenancyMasterAccess:tab              any Master Data tab (the page loads every table, so reads are shared)
 *   TenancyMasterAccess:TSMASTERTENANT   one of the listed screens
 *   TenancyMasterAccess                  admin / TRACCESS only
 */
class TenancyMasterAccess
{
    public function handle(Request $request, Closure $next, string ...$screens): Response
    {
        $user = $request->user();
        if ($screens === ['tab']) {
            $screens = array_values(TenantSupportController::MASTER_TABS);
        }

        abort_unless($user && ($user->isPrimaryAdmin() || $user->hasRole('TRACCESS')
            || collect($screens)->contains(fn ($screen) => $user->canScreen($screen))), 403);

        return $next($request);
    }
}
