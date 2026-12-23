<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Date rule of the Daily reports (Parking / Housekeeping / Security), set per department in Operation Non Teknik > Master Setup > Daily Rule.
 *  - days_back: the report is filled for today minus this many days (0 = the day itself, 1 = H-1). It is the default and the latest date.
 *  - edit_days: a Draft can be edited until this many days after its report date; after that it can only be submitted as it is. Empty = no limit.
 */
class DailyReportRule
{
    /** Used when a department has no (active) row in the master, or the table does not exist yet. */
    private const DEFAULTS = [
        'CARPARK' => ['days_back' => 1, 'edit_days' => null],
        'HOUSEKEEPING' => ['days_back' => 0, 'edit_days' => 1],
        'SECURITY' => ['days_back' => 1, 'edit_days' => null],
    ];

    private static array $cache = [];

    public static function for(string $department): array
    {
        if (isset(self::$cache[$department])) {
            return self::$cache[$department];
        }
        $rule = self::DEFAULTS[$department] ?? ['days_back' => 1, 'edit_days' => null];
        try {
            $row = DB::connection('pgsql7')->table('ms_department_daily_rule')->where(['department_id' => $department, 'status' => 'A'])->first();
            if ($row) {
                $rule = ['days_back' => (int) $row->days_back, 'edit_days' => $row->edit_days === null ? null : (int) $row->edit_days];
            }
        } catch (\Throwable $e) {
            // the master table is not there yet: keep the defaults
        }

        return self::$cache[$department] = $rule;
    }

    /** Default date of a report and the latest date it may have. */
    public static function maxDate(string $department): string
    {
        return now()->subDays(self::for($department)['days_back'])->toDateString();
    }

    /** A Draft whose report date is before this date is frozen (submit only). Null = never frozen. */
    public static function editDeadline(string $department): ?string
    {
        $days = self::for($department)['edit_days'];

        return $days === null ? null : now()->subDays($days)->toDateString();
    }
}
