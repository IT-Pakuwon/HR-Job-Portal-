<?php

namespace App\Services;

use App\Models\SysUserPref;
use App\Models\ViewUsersTalenta;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

// Birthdays come from view_users_talenta (matched by NPK); "today" is Jakarta time.
class Birthday
{
    // sys_user_pref row holding the date the user pressed "Thank you", so it is gone on every device.
    private const SEEN_KEY = 'birthday_seen';

    public static function seen($user): bool
    {
        try {
            return SysUserPref::where('username', $user->username)->where('pref_key', self::SEEN_KEY)
                ->value('pref_value') === now('Asia/Jakarta')->toDateString();
        } catch (\Throwable $e) {
            return false; // table not created yet: the browser still remembers
        }
    }

    public static function markSeen($user): void
    {
        $user->savePref(self::SEEN_KEY, now('Asia/Jakarta')->toDateString());
    }

    /** Born 29 Feb: celebrated on 28 Feb in a non-leap year. */
    public static function isToday(Carbon $born): bool
    {
        $today = now('Asia/Jakarta');
        $day = $born->format('m-d');

        return $day === $today->format('m-d')
            || ($day === '02-29' && !$today->isLeapYear() && $today->format('m-d') === '02-28');
    }

    /** Asked on every page, so the answer is cached for the day. */
    public static function forUser($user): bool
    {
        $npk = trim((string) $user?->npk);
        if ($npk === '') {
            return false;
        }

        try {
            return Cache::remember(
                'birthday:' . now('Asia/Jakarta')->toDateString() . ':' . $npk,
                now('Asia/Jakarta')->endOfDay(),
                function () use ($npk) {
                    $birthDate = ViewUsersTalenta::where('employee_id', $npk)->value('birth_date');

                    return $birthDate && self::isToday(Carbon::parse($birthDate));
                }
            );
        } catch (\Throwable $e) {
            return false; // Talenta unreachable must never break a page
        }
    }
}
