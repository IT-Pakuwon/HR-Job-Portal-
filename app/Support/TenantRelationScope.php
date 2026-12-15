<?php

namespace App\Support;

use App\Models\Usercpny;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Site scoping for Tenant Relation (role ACCESSTR) and Finance Tenant Support (role ACCESSFINTS) users in the legacy tenancy data.
 * A legacy site is visible when the user has access (ms_user_cpny) to the company of the site (dbtenancy mssite.cpny_id).
 * Admins and TRACCESS users are unrestricted, as are users with neither ACCESSTR nor ACCESSFINTS (existing behaviour).
 */
class TenantRelationScope
{
    private static ?array $siteCompany = null;

    /**
     * legacy tenancy mssite.siteid => ms_company.cpny_id candidates, from dbtenancy itself (mssite.cpny_id, a copy kept in sync from the
     * Purchasing site master), so it also works for apps that cannot read Purchasing. No hardcoded fallback: when none can be read
     * nothing maps, so restricted users see no site (it is logged).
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
            foreach (DB::connection('mysql5')->table('mssite')->whereNotNull('cpny_id')->where('cpny_id', '<>', '')->where('status', 'A')->orderBy('id')->get(['siteid', 'cpny_id']) as $r) {
                $map[trim($r->siteid)][] = strtoupper(trim($r->cpny_id));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('mssite (cpny_id) could not be read', ['err' => $e->getMessage()]);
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
        // ACCESSFITOUTADMIN sees every site; ACCESSFITOUT / ACCESSTR / ACCESSFINTS only the sites of their companies.
        if (! $user || $user->isPrimaryAdmin() || $user->hasRole('TRACCESS') || $user->hasRole('ACCESSFITOUTADMIN')
            || (! $user->hasRole('ACCESSTR') && ! $user->hasRole('ACCESSFINTS') && ! $user->hasRole('ACCESSFITOUT'))) {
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

    /** "All List" of the Tenancy Support lists: admin only, every site / company. */
    public static function allListRequested(): bool
    {
        return (bool) Auth::user()?->isPrimaryAdmin() && request()->boolean('allsites');
    }

    /** The admin on "My List": narrow the (otherwise unrestricted) list to their own companies. */
    public static function adminMyList(): bool
    {
        return (bool) Auth::user()?->isPrimaryAdmin() && ! request()->boolean('allsites');
    }

    /**
     * Sites of a permit / checker list: the user's own companies; null = every site (admin on "All List").
     *
     * @return string[]|null
     */
    public static function listSiteIds(): ?array
    {
        return self::allListRequested() ? null : self::companySiteIds();
    }

    /**
     * Options of the Site filter: every site for the admin (All List needs them), own company sites otherwise.
     *
     * @return string[]|null
     */
    public static function filterSiteIds(): ?array
    {
        return Auth::user()?->isPrimaryAdmin() ? null : self::companySiteIds();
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
