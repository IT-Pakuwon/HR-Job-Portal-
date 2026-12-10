<?php

namespace App\Support;

use App\Models\Usercpny;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Site scoping for Tenant Relation (role ACCESSTR) and Finance Tenant Support (role ACCESSFINTS) users in the legacy tenancy data.
 * A legacy site is visible when the user has access (ms_user_cpny) to the matching ms_company.
 * Admins and TRACCESS users are unrestricted, as are users with neither ACCESSTR nor ACCESSFINTS (existing behaviour).
 */
class TenantRelationScope
{
    private static ?array $siteCompany = null;

    /**
     * legacy tenancy mssite.siteid => ms_company.cpny_id candidates, from the Purchasing site master:
     * ms_site rows (status A) whose tenancy_site_id is set. No hardcoded fallback: when none can be read nothing maps,
     * so restricted users see no site (it is logged).
     *
     * @return array<string, string[]>
     */
    public static function siteCompany(): array
    {
        if (self::$siteCompany !== null) {
            return self::$siteCompany;
        }

        try {
            $map = [];
            foreach (DB::connection('pgsql')->table('ms_site')->whereNotNull('tenancy_site_id')->where('status', 'A')->orderBy('id')->get(['tenancy_site_id', 'cpny_id']) as $r) {
                $map[trim($r->tenancy_site_id)][] = strtoupper(trim($r->cpny_id));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ms_site (tenancy_site_id) could not be read', ['err' => $e->getMessage()]);
            $map = [];
        }

        return self::$siteCompany = $map;
    }

    /** The primary company of each site (site => cpny_id): the malls shown in Mall Map. */
    public static function mallCompanies(): array
    {
        return array_map(fn ($c) => $c[0], self::siteCompany());
    }

    /**
     * @param \App\Models\User|null $user  defaults to the signed-in user (pass one outside a web request)
     * @return string[]|null  null = unrestricted
     */
    public static function siteIds($user = null): ?array
    {
        $user ??= Auth::user();
        if (! $user || $user->isPrimaryAdmin() || $user->hasRole('TRACCESS')
            || (! $user->hasRole('ACCESSTR') && ! $user->hasRole('ACCESSFINTS'))) {
            return null;
        }

        return self::companySiteIds($user);
    }

    /**
     * The sites of the companies the user has access to, whatever the user's roles (admins included).
     *
     * @param \App\Models\User|null $user  defaults to the signed-in user
     * @return string[]
     */
    public static function companySiteIds($user = null): array
    {
        $user ??= Auth::user();
        if (! $user) {
            return [];
        }

        $companies = Usercpny::where('username', $user->username)
            ->where('status', 'A')
            ->pluck('cpny_id')
            ->map(fn ($c) => strtoupper(trim($c)))
            ->all();

        $sites = [];
        foreach (self::siteCompany() as $site => $cpnies) {
            if (array_intersect($cpnies, $companies)) {
                $sites[] = $site;
            }
        }

        return $sites;
    }

    public static function allows(?string $siteid): bool
    {
        $ids = self::siteIds();

        return $ids === null || in_array($siteid, $ids, true);
    }

    public static function abortUnless(?string $siteid): void
    {
        abort_unless(self::allows($siteid), 403, 'This site is outside your company access.');
    }
}
