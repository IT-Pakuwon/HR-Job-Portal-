<?php

namespace App\Services;

use App\Models\TrMessage;
use App\Models\TrProjectMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// A user's notification setting per Project module chat thread, kept in
// tr_project_message_notify (database/sql/tr_project_message_notify.sql).
class PmChatNotify
{
    private const TABLE = 'tr_project_message_notify';

    // Loudest first.
    public const LEVELS = ['all', 'mentions', 'mute'];

    /**
     * The user's saved settings, keyed '{doctype}/{refnbr}'. A thread
     * without one is on 'all'.
     *
     * @return Collection<string,object{level:string,notify_after_id:int}>
     */
    public static function forUser(string $username): Collection
    {
        try {
            return DB::connection('pgsql5')->table(self::TABLE)
                ->where('username', self::normalize($username))
                ->get(['doctype', 'refnbr', 'level', 'notify_after_id'])
                ->keyBy(fn ($row) => "$row->doctype/$row->refnbr");
        } catch (QueryException $e) {
            self::logUnavailable($e);

            return collect();
        }
    }

    // Whether a chat message should still notify the user under a thread's setting.
    public static function allows(?object $setting, object $message, string $username): bool
    {
        if (! $setting) {
            return true;
        }
        if ((int) $message->id <= (int) $setting->notify_after_id) {
            return false;
        }

        return match ($setting->level) {
            'mute' => false,
            'mentions' => self::mentions((string) $message->message, $username),
            default => true,
        };
    }

    // Whether the message @mentions this user. A full stop right after the
    // name ends the sentence; one followed by letters is part of a longer name.
    public static function mentions(string $message, string $username): bool
    {
        $text = preg_replace(TrMessage::FILE_MARKER_PATTERN, '', $message);

        return (bool) preg_match('/@' . preg_quote(self::normalize($username), '/') . '(?!\w|\.\w)/i', $text);
    }

    // Throws a QueryException while the table doesn't exist.
    public static function set(string $username, string $doctype, string $refnbr, string $level): void
    {
        $username = self::normalize($username);
        $db = DB::connection('pgsql5');
        $current = $db->table(self::TABLE)
            ->where(compact('username', 'doctype', 'refnbr'))
            ->first(['level', 'notify_after_id']);

        $afterId = (int) ($current->notify_after_id ?? 0);
        $louder = array_search($level, self::LEVELS) < array_search($current->level ?? 'all', self::LEVELS);
        if ($louder) {
            $afterId = (int) TrProjectMessage::where('doctype', $doctype)->where('refnbr', $refnbr)->max('id');
        }

        $db->table(self::TABLE)->upsert(
            [[
                'username' => $username, 'doctype' => $doctype, 'refnbr' => $refnbr,
                'level' => $level, 'notify_after_id' => $afterId, 'updated_at' => now(),
            ]],
            ['username', 'doctype', 'refnbr'],
            ['level', 'notify_after_id', 'updated_at']
        );
    }

    // Everyone's settings follow Tasks that get a new id when moved.
    public static function moveThreads(string $fromDoctype, string $toDoctype, array $idMap): void
    {
        try {
            foreach ($idMap as $old => $new) {
                DB::connection('pgsql5')->table(self::TABLE)
                    ->where('doctype', $fromDoctype)->where('refnbr', $old)
                    ->update(['doctype' => $toDoctype, 'refnbr' => $new]);
            }
        } catch (QueryException $e) {
            self::logUnavailable($e);
        }
    }

    // Most likely the table hasn't been created yet. Logged hourly, not on
    // every poll.
    private static function logUnavailable(QueryException $e): void
    {
        if (Cache::add('pm_chat_notify_error', true, now()->addHour())) {
            Log::warning('PmChatNotify: could not reach notification settings', ['err' => $e->getMessage()]);
        }
    }

    private static function normalize(string $username): string
    {
        return strtolower(trim($username));
    }
}
