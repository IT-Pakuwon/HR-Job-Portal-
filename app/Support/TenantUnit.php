<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * A tenant points at its Master Unit by unitid; the unit name, size, floor and mall are read from msunit / mssite.
 * mstenant also keeps unit, floorid and locationid as copies for the WPS tenant app (see syncTenantColumns); it has no unitsize.
 */
class TenantUnit
{
    /** SQL for the unit name once msunit is joined as "tu" (see join()). */
    public const NAME_SQL = "coalesce(nullif(tu.unitname, ''), tu.unitcode)";

    /** Left join msunit as "tu" on the tenant table / alias given. */
    public static function join($query, string $tenant = 'mstenant')
    {
        return $query->leftJoin('msunit as tu', 'tu.unitid', '=', $tenant . '.unitid');
    }

    /** Raw select for the unit name, as "unit". */
    public static function selectName(): \Illuminate\Database\Query\Expression
    {
        return DB::raw(self::NAME_SQL . ' as unit');
    }

    /** msunit rows by unitid for the given tenants (cached per call, one query). */
    public static function rows(iterable $unitIds): array
    {
        $ids = collect($unitIds)->filter()->unique()->values()->all();
        if (! $ids) return [];

        return DB::connection('mysql5')->table('msunit')->whereIn('unitid', $ids)->get()->keyBy('unitid')->all();
    }

    /** The copies kept on mstenant for a Master Unit row: IFCA unit name, msfloor id of the floor, and the location of the site. */
    public static function columnsFor(?object $unit): array
    {
        if (! $unit) return ['unit' => null, 'floorid' => null, 'locationid' => null];
        $location = DB::connection('mysql5')->table('mslocation')->where('siteid', $unit->siteid)->where('status', 'A')->orderBy('id')->value('id');

        return ['unit' => ($unit->unitname ?: $unit->unitcode) ?: null, 'floorid' => self::floorId($unit->floorcode), 'locationid' => $location];
    }

    /** Writes those copies on every tenant of the unit (call after a tenant gets its unit and after the unit is edited). */
    public static function syncTenantColumns(?string $unitId): void
    {
        $unitId = trim((string) $unitId);
        if ($unitId === '') return;
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $unitId)->first();
        if ($unit) $db->table('mstenant')->where('unitid', $unitId)->update(self::columnsFor($unit));
    }

    /** The msfloor id that matches a Master Unit floor code (GF -> "Lantai GF"), or null when none matches. */
    public static function floorId(?string $floorCode): ?int
    {
        $code = trim((string) $floorCode);
        if ($code === '') return null;
        static $floors = null;
        $floors ??= DB::connection('mysql5')->table('msfloor')->where('status', 'A')->pluck('id', 'floor')->mapWithKeys(fn ($id, $f) => [mb_strtolower(trim($f)) => (int) $id])->all();
        $c = mb_strtolower($code);

        return $floors[$c] ?? $floors['lantai ' . $c] ?? null;
    }
}
