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
        'unittype' => 'Type', 'typestatus' => 'Type Status', 
        'status' => 'Status', 'storename' => 'Store Name',
        'unitid' => 'Unit Code',
        'categories' => 'Category', 'brandtype' => 'Brand Type', 'brandorigin' => 'Brand Origin',
        'tenantcompanyid' => 'Tenant Company', 'perusahaan' => 'Perusahaan',
        'picname' => 'PIC Fit Out Name', 'picphone' => 'PIC Fit Out WhatsApp', 'picemail' => 'PIC Fit Out Email',
        'trpicname' => 'PIC TR Name', 'trpicphone' => 'PIC TR WhatsApp', 'trpicemail' => 'PIC TR Email',
        'tenanttype' => 'Tenant Type', 'perusahaan_alamat' => 'Company Address', 'lessee_name' => 'Lessee Name', 'lessee_phone' => 'Lessee Phone',
        'lessee_email' => 'Lessee Email', 'lessee_contact' => 'Lessee Contact Person',
        'is_warned' => 'Warning', 'warning_reason' => 'Warning Reason', 'allow_sik' => 'Allow SIK', 'allow_sia' => 'Allow SIA',
        'allow_simkb_in' => 'Allow SIMKB In', 'allow_simkb_out' => 'Allow SIMKB Out', 'allow_simkb_inout' => 'Allow SIMKB In/Out',
    ] + self::LEASE;

    /** Yes/No fields. */
    private const FLAGS = ['is_warned', 'allow_sik', 'allow_sia', 'allow_simkb_in', 'allow_simkb_out', 'allow_simkb_inout'];

    /** Lease data kept in mstenantlease (the current lease of the tenant) => label. */
    private const LEASE = [
        'lease_start' => 'Lease Start', 'lease_end' => 'Lease End', 'lease_months' => 'Lease Period (Months)',
        'negotiation_note' => 'Negotiation Note', 'memo_no' => 'Memo No.', 'memo_date' => 'Memo Date', 'handover_date' => 'Handover Date',
        'project_start' => 'Project Target Start', 'project_weeks' => 'Project Duration (Weeks)', 'project_end' => 'Project Target End',
        'pic_fo' => 'PIC FO',
    ];

    /** Fields stored as an id: [table, column shown] */
    private const LOOKUPS = [
        'tenantcompanyid' => ['mstenantcompany', 'tenantcompanyname'],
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
        $code = DB::connection('mysql5')->table('mstenant')->where('id', $tenantId)->value('tenantid');

        return DB::connection('mysql5')->table('trtenanthistory')
            ->where('tenantid', $code)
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

    /** Records an event that is not a field change (e.g. a document), with the state as it is now. */
    public static function record(int $tenantId, string $action, array $changes): void
    {
        self::write($tenantId, null);
        self::write($tenantId, $action, $changes);
    }

    /**
     * @param string|null $action null = recording a state that already exists
     * @param array|null $forced changes to list as they are (field/from/to), saved even if no field changed
     */
    private static function write(int $tenantId, ?string $action, ?array $forced = null): void
    {
        $db = DB::connection('mysql5');
        $columns = array_merge(['siteid'], array_values(array_diff(array_keys(self::FIELDS), ['categories'])));

        $tenant = (array) $db->table('mstenant')->where('id', $tenantId)->first(array_merge(
            array_diff($columns, array_keys(self::LEASE)), ['tenantid', 'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime']
        ));
        if (! $tenant) return;

        $code = $tenant['tenantid'] ?? null;
        $lease = $code ? (array) $db->table('mstenantlease')->where('tenantid', $code)->where('is_current', 1)->where('status', 'A')->first(array_keys(self::LEASE)) : [];
        foreach (array_keys(self::LEASE) as $f) $tenant[$f] = $lease[$f] ?? null;

        $tenant['categories'] = $db->table('mstenantcategory')
            ->join('mscategory', 'mscategory.id', '=', 'mstenantcategory.categoryid')
            ->where('mstenantcategory.tenantid', $code)
            ->orderBy('mscategory.name')
            ->pluck('mscategory.name')
            ->implode(' | ') ?: null;

        $last = (array) $db->table('trtenanthistory')->where('tenantid', $code)->orderByDesc('id')->first();

        $changed = $last
            ? array_filter(array_keys(self::FIELDS), fn ($f) => (string) $tenant[$f] !== (string) $last[$f])
            : [];
        if ($last && ! $changed && $forced === null) return;

        $changes = $forced ?? array_values(array_map(fn ($f) => [
            'field' => self::FIELDS[$f],
            'from'  => self::display($f, $last[$f]),
            'to'    => self::display($f, $tenant[$f]),
        ], $changed));

        $db->table('trtenanthistory')->insert(Arr::only($tenant, array_merge($columns, ['categories'])) + [
            'tenantid'         => $code,
            'action'           => $action ?? ($last ? 'EXTERNAL' : 'BASELINE'),
            'changes'          => ($last || $forced !== null) ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
            'created_user'     => $action ? (Auth::user()->username ?? 'system') : ($tenant['lastupdate_user'] ?? $tenant['created_user']),
            'created_datetime' => $action ? now() : ($tenant['lastupdate_datetime'] ?? $tenant['created_datetime'] ?? now()),
        ]);
    }

    /** Names are resolved when recorded, so history reads the same after a rename. */
    private static function display(string $field, $value): ?string
    {
        if ($value === null || $value === '') return null;
        if (in_array($field, self::FLAGS, true)) return $value ? 'Yes' : 'No';
        if ($field === 'status') return self::STATUSES[$value] ?? $value;
        if (isset(self::LOOKUPS[$field])) {
            [$table, $column] = self::LOOKUPS[$field];

            return DB::connection('mysql5')->table($table)->where('id', $value)->value($column) ?? "#{$value}";
        }

        return (string) $value;
    }
}
