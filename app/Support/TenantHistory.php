<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Keeps trtenanthistory: a snapshot of a tenant for every change.
 * Call beforeChange() and afterChange() around anything that changes mstenant or its categories.
 * A change made elsewhere (e.g. the permit app) is picked up by the next beforeChange().
 */
class TenantHistory
{
    /** Tracked fields => label, in the order they are listed. */
    private const FIELDS = [
        'unittype' => 'Type', 'typestatus' => 'Type Status', 'fitoutdate' => 'Fit Out Date',
        'targetopeningdate' => 'Target Opening Date', 'openingdate' => 'Opening Date', 'pulloutdate' => 'Pullout Date',
        'closedate' => 'Close Date', 'status' => 'Status', 'storename' => 'Store Name', 'periode' => 'Periode',
        'locationid' => 'Location', 'floorid' => 'Floor', 'unit' => 'Unit', 'unitsize' => 'Size (m²)',
        'categories' => 'Category', 'brandtype' => 'Brand Type', 'brandorigin' => 'Brand Origin',
        'tenantcompanyid' => 'Tenant Company', 'contractstatus' => 'Contract Status', 'perusahaan' => 'Perusahaan',
        'picname' => 'PIC Name', 'picphone' => 'PIC Phone',
    ];

    /** Fields stored as an id: [table, column shown] */
    private const LOOKUPS = [
        'tenantcompanyid' => ['mstenantcompany', 'tenantcompanyname'],
        'locationid'      => ['mslocation', 'locationname'],
        'floorid'         => ['msfloor', 'floor'],
    ];

    private const STATUSES = ['A' => 'Active', 'X' => 'Inactive', 'V' => 'Vacant'];

    /** Makes sure what is there now is on record before it gets overwritten. */
    public static function beforeChange(int $tenantId): void
    {
        self::write($tenantId, null);
    }

    /** Records the result of a change made by the signed-in user. Nothing is written if nothing changed. */
    public static function afterChange(int $tenantId, string $action): void
    {
        self::write($tenantId, $action);
    }

    /** Newest first; each entry lists what changed, a first record lists what was filled in. */
    public static function entries(int $tenantId, int $limit = 200): array
    {
        return DB::connection('mysql5')->table('trtenanthistory')
            ->where('tenantid', $tenantId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $changes = $row->changes ? json_decode($row->changes, true) : null;

                return [
                    'action'  => $row->action,
                    'user'    => $row->created_user,
                    'at'      => $row->created_datetime,
                    'first'   => $changes === null,
                    'changes' => $changes ?? collect(self::FIELDS)
                        ->filter(fn ($label, $field) => (string) $row->{$field} !== '')
                        ->map(fn ($label, $field) => ['field' => $label, 'from' => null, 'to' => self::display($field, $row->{$field})])
                        ->values()->all(),
                ];
            })->all();
    }

    /** @param string|null $action null = recording a state that already exists */
    private static function write(int $tenantId, ?string $action): void
    {
        $db = DB::connection('mysql5');
        $columns = array_merge(['siteid'], array_values(array_diff(array_keys(self::FIELDS), ['categories'])));

        $tenant = (array) $db->table('mstenant')->where('id', $tenantId)->first(array_merge(
            $columns, ['created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime']
        ));
        if (! $tenant) return;

        $tenant['categories'] = $db->table('mstenantcategory')
            ->join('mscategory', 'mscategory.id', '=', 'mstenantcategory.categoryid')
            ->where('mstenantcategory.tenantid', $tenantId)
            ->orderBy('mscategory.name')
            ->pluck('mscategory.name')
            ->implode(' | ') ?: null;

        $last = (array) $db->table('trtenanthistory')->where('tenantid', $tenantId)->orderByDesc('id')->first();

        $changed = $last
            ? array_filter(array_keys(self::FIELDS), fn ($f) => (string) $tenant[$f] !== (string) $last[$f])
            : [];
        if ($last && ! $changed) return;

        $changes = array_values(array_map(fn ($f) => [
            'field' => self::FIELDS[$f],
            'from'  => self::display($f, $last[$f]),
            'to'    => self::display($f, $tenant[$f]),
        ], $changed));

        $db->table('trtenanthistory')->insert(Arr::only($tenant, array_merge($columns, ['categories'])) + [
            'tenantid'         => $tenantId,
            'action'           => $action ?? ($last ? 'EXTERNAL' : 'BASELINE'),
            'changes'          => $last ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
            'created_user'     => $action ? (Auth::user()->username ?? 'system') : ($tenant['lastupdate_user'] ?? $tenant['created_user']),
            'created_datetime' => $action ? now() : ($tenant['lastupdate_datetime'] ?? $tenant['created_datetime'] ?? now()),
        ]);
    }

    /** Names are resolved when recorded, so history reads the same after a rename. */
    private static function display(string $field, $value): ?string
    {
        if ($value === null || $value === '') return null;
        if ($field === 'status') return self::STATUSES[$value] ?? $value;
        if (isset(self::LOOKUPS[$field])) {
            [$table, $column] = self::LOOKUPS[$field];

            return DB::connection('mysql5')->table($table)->where('id', $value)->value($column) ?? "#{$value}";
        }

        return (string) $value;
    }
}
