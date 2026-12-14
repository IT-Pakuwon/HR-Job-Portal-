<?php

namespace App\Support;

use Hashids\Hashids;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * SIK "Safety Regulation" (table trsafetyreg, tenancy DB). Extend Approval adding an approver of department SAFETY
 * generates a document the requester has to sign and upload again; until then that approver cannot approve.
 * The requester is told (WPS bell + email) when it is generated and again 3 and 7 days later while it is still missing.
 */
class SikSafetyReg
{
    /** Defaults used when a site has no row in Tenancy Setup > Settings > Safety Regulation. */
    public const DEFAULT_DEPT = 'SAFETY';
    public const DEFAULT_DAYS = [3, 7];

    /** Settings of a site (Tenancy Setup > Settings > Safety Regulation) with defaults filled in. */
    public static function config(?string $siteid): array
    {
        $row = null;
        try {
            if ($siteid) $row = self::db()->table('mssafetyreg')->where('siteid', $siteid)->where('status', 'A')->first();
        } catch (\Throwable $e) {
            // table not created yet: defaults
        }
        return [
            'dept'  => strtoupper(trim((string) ($row->departmentid ?? '')) ?: self::DEFAULT_DEPT),
            'posko' => ['name' => trim((string) ($row->posko_name ?? '')) ?: 'Posko', 'number' => self::joinNumbers((string) ($row->posko_number ?? ''))],
            'days'  => ['remind3' => (int) ($row->remind_day1 ?? self::DEFAULT_DAYS[0]), 'remind7' => (int) ($row->remind_day2 ?? self::DEFAULT_DAYS[1])],
        ];
    }

    /** "021-1, 021-2, 021-3" (commas, semicolons or new lines) -> "021-1, 021-2 atau 021-3". */
    private static function joinNumbers(string $raw): string
    {
        $n = array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $raw))));
        if (count($n) < 2) return $n[0] ?? '';
        $last = array_pop($n);

        return implode(', ', $n) . ' atau ' . $last;
    }

    public static function isSafety(?string $departmentId, ?string $siteid = null): bool
    {
        return strtoupper(trim((string) $departmentId)) === self::config($siteid)['dept'];
    }

    private static function db()
    {
        return DB::connection('mysql5');
    }

    /** The Safety Regulation of a permit that is still waiting for the signed upload, or null. */
    public static function pending(string $doctype, string $refnbr, string $siteid)
    {
        return self::db()->table('trsafetyreg')->where('doctype', $doctype)->where('refnbr', $refnbr)->where('siteid', $siteid)->where('status', 'P')->first();
    }

    /** Is this user in the Safety department? */
    public static function userIsSafety(string $username, ?string $siteid = null): bool
    {
        return self::isSafety(self::db()->table('user')->where('username', $username)->value('departmentid'), $siteid);
    }

    /** Link to the permit in the WPS tenant app (WPS ids are hashed with their own salt). */
    public static function wpsLink(string $refnbr, int $id): string
    {
        $hash = (new Hashids((string) config('services.wps.hashids_salt'), (int) config('services.wps.hashids_length')))->encode($id);

        return rtrim((string) config('services.wps.url'), '/') . '/showsik/' . $hash;
    }

    /**
     * Tell the requester: 'generated' right away, 'remind3' / 'remind7' as reminders. Never throws; the bell and
     * the mail are sent separately so one failing does not lose the other.
     */
    public static function notify(object $reg, string $kind): void
    {
        $subjects = [
            'generated' => 'Safety Regulation - mohon unduh, tandatangani, dan unggah kembali',
            'remind3'   => 'Pengingat (hari ke-{d}): upload Safety Regulation yang sudah ditandatangani',
            'remind7'   => 'Pengingat (hari ke-{d}): upload Safety Regulation yang sudah ditandatangani',
        ];

        try {
            $db  = self::db();
            $sik = $db->table('trsik')->where('siknbr', $reg->refnbr)->where('siteid', $reg->siteid)->first(['id', 'siknbr', 'siteid']);
            $to  = $db->table('user')->where('username', $reg->requester)->first(['id', 'name', 'email']);
            if (! $sik || ! $to) return;

            $subject = str_replace('{d}', (string) (self::config($reg->siteid)['days'][$kind] ?? ''), $subjects[$kind]) . ' - ' . $sik->siknbr;
            $line    = $kind === 'generated'
                ? "SIK {$sik->siknbr} memerlukan dokumen Safety Regulation. Unduh dari lampiran SIK, tandatangani, lalu unggah kembali agar persetujuan Safety dapat dilanjutkan."
                : "Dokumen Safety Regulation untuk SIK {$sik->siknbr} belum diunggah. Persetujuan Safety tertahan sampai dokumen yang sudah ditandatangani diunggah.";
            $link    = self::wpsLink($sik->siknbr, (int) $sik->id);

            // WPS bell: a Laravel database notification of the WPS app (same shape as DocumentStatusChanged)
            try {
                $now = now();
                $db->table('notifications')->insert([
                    'id' => (string) Str::uuid(), 'type' => 'App\\Notifications\\DocumentStatusChanged',
                    'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $to->id,
                    'data' => json_encode(['subject' => $subject, 'line' => $line, 'url' => $link], JSON_UNESCAPED_UNICODE),
                    'read_at' => null, 'created_at' => $now, 'updated_at' => $now,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Safety Regulation bell failed: ' . $e->getMessage());
            }

            if ($to->email) {
                try {
                    Mail::send('pages.tenancy.mail.safety-reg', [
                        'kind' => $kind, 'name' => $to->name, 'siknbr' => $sik->siknbr, 'site' => $sik->siteid, 'link' => $link,
                    ], fn ($m) => $m->to($to->email, $to->name)->subject($subject));
                } catch (\Throwable $e) {
                    Log::warning('Safety Regulation mail failed: ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Safety Regulation notify failed: ' . $e->getMessage());
        }
    }
}
