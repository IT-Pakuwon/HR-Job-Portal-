<?php

namespace App\Services;

use App\Models\TrProjectTask;
use App\Models\TrTeamTask;
use App\Models\UserGoogle;
use Carbon\Carbon;
use Google_Service_Calendar_Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Vinkla\Hashids\Facades\Hashids;

// One-way push of a user's ASSIGNED Tasks / Subtasks (Project and Team boards) to
// their own Google Calendar as all-day events. Reconciles instead of hooking every
// board mutation: it works out the events the user should have, compares them with
// tr_pm_google_event, then creates / updates / deletes the difference. Safe to run
// as often as wanted (button, save, scheduler). See database/sql/pm_google_sync.sql.
class PmGoogleCalendarSync
{
    private const CONN = 'pgsql5';

    public static function settings(string $username): array
    {
        $row = DB::connection(self::CONN)->table('ms_user_pm_google_sync')->where('username', $username)->first();

        return [
            'task' => (bool) ($row->sync_task ?? false),
            'subtask' => (bool) ($row->sync_subtask ?? false),
            'last_synced_at' => $row->last_synced_at ?? null,
            'last_error' => $row->last_error ?? null,
        ];
    }

    public static function saveSettings(string $username, bool $task, bool $subtask): void
    {
        DB::connection(self::CONN)->table('ms_user_pm_google_sync')->updateOrInsert(
            ['username' => $username],
            ['sync_task' => $task, 'sync_subtask' => $subtask, 'updated_at' => now()]
        );
    }

    public static function google(string $username): ?UserGoogle
    {
        return UserGoogle::where('username', $username)->whereNull('deleted_at')->first();
    }

    // Every user who turned sync on (for the scheduler).
    public static function enabledUsernames(): array
    {
        return DB::connection(self::CONN)->table('ms_user_pm_google_sync')
            ->where(fn ($q) => $q->where('sync_task', true)->orWhere('sync_subtask', true))
            ->orWhereIn('username', DB::connection(self::CONN)->table('tr_pm_google_event')->select('username'))
            ->pluck('username')->unique()->values()->all();
    }

    // The events $username should have right now: key "SRC|task_id" => payload.
    public static function desired(string $username, bool $task, bool $subtask): array
    {
        if (! $task && ! $subtask) {
            return [];
        }

        $db = DB::connection(self::CONN);
        $me = strtolower(trim($username));
        $teamIds = $db->table('tr_team_member')->whereRaw('lower(username) = ?', [$me])->where('status', 'A')->pluck('team_id');

        $out = [];
        $wanted = fn ($parent) => $parent === null ? $task : $subtask;

        // ---- Project tasks (assigned directly, or through an assigned Team) ----
        $ids = $db->table('tr_project_task_assignee')->whereRaw('lower(username) = ?', [$me])->where('status', 'A')->pluck('task_id')
            ->merge($teamIds->isEmpty() ? [] : $db->table('tr_project_task_team')->whereIn('team_id', $teamIds)->where('status', 'A')->pluck('task_id'))
            ->unique()->values();

        foreach ($ids->chunk(500) as $chunk) {
            $rows = TrProjectTask::whereIn('task_id', $chunk)->where('status', 'A')
                ->where(fn ($q) => $q->whereNotNull('start_date')->orWhereNotNull('end_date'))->get();
            $projects = $db->table('ms_project')->whereIn('project_id', $rows->pluck('project_id')->unique())->where('status', 'A')->pluck('project_name', 'project_id');
            $parents = $db->table('tr_project_task')->whereIn('task_id', $rows->pluck('parent_task_id')->filter()->unique())->pluck('task_name', 'task_id');

            foreach ($rows as $t) {
                if (! $wanted($t->parent_task_id) || ! isset($projects[$t->project_id])) {
                    continue;
                }
                $out['TSK|'.$t->task_id] = self::payload($t, 'Project', $projects[$t->project_id], $parents[$t->parent_task_id] ?? null,
                    route('project-task.show', Hashids::encode($t->id, TrProjectTask::EID_TAG)));
            }
        }

        // ---- Team tasks ----
        $ids = $db->table('tr_team_task_assignee')->whereRaw('lower(username) = ?', [$me])->where('status', 'A')->pluck('task_id')->unique()->values();

        foreach ($ids->chunk(500) as $chunk) {
            $rows = TrTeamTask::whereIn('task_id', $chunk)->where('status', 'A')
                ->where(fn ($q) => $q->whereNotNull('start_date')->orWhereNotNull('end_date'))->get();
            $teams = $db->table('ms_team')->whereIn('team_id', $rows->pluck('team_id')->unique())->where('status', 'A')->pluck('team_name', 'team_id');
            $parents = $db->table('tr_team_task')->whereIn('task_id', $rows->pluck('parent_task_id')->filter()->unique())->pluck('task_name', 'task_id');

            foreach ($rows as $t) {
                if (! $wanted($t->parent_task_id) || ! isset($teams[$t->team_id])) {
                    continue;
                }
                $out['TTK|'.$t->task_id] = self::payload($t, 'Team', $teams[$t->team_id], $parents[$t->parent_task_id] ?? null,
                    route('task.show', Hashids::encode($t->id)));
            }
        }

        return $out;
    }

    private static function payload($t, string $kind, string $owner, ?string $parentName, string $url): array
    {
        $start = Carbon::parse($t->start_date ?? $t->end_date)->startOfDay();
        $end = Carbon::parse($t->end_date ?? $t->start_date)->startOfDay();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $level = $t->parent_task_id === null ? 'Task' : 'Subtask';
        $desc = $level.' · '.$kind.': '.$owner
            .($parentName ? "\nUnder: ".$parentName : '')
            .(isset($t->progress_percent) ? "\nProgress: ".(int) $t->progress_percent.'%' : '')
            ."\n\nOpen in the app: ".$url;

        $p = [
            'summary' => '['.$owner.'] '.$t->task_name,
            'description' => $desc,
            'start' => $start->toDateString(),
            'end' => $end->copy()->addDay()->toDateString(), // all-day end is exclusive
        ];
        $p['fingerprint'] = md5(json_encode($p));

        return $p;
    }

    // Brings Google in line with what the user should have. Does at most $maxOps
    // Google calls and reports how many changes are still waiting, so a first sync
    // of hundreds of items can run across several short requests.
    public static function syncUser(string $username, int $maxOps = 40): array
    {
        $result = ['created' => 0, 'updated' => 0, 'deleted' => 0, 'remaining' => 0, 'error' => null];
        $google = self::google($username);

        if (! $google) {
            $result['error'] = 'Google Calendar is not connected.';

            return $result;
        }

        $db = DB::connection(self::CONN);
        $set = self::settings($username);

        try {
            $service = GoogleCalendarService::make($google);
            $want = self::desired($username, $set['task'], $set['subtask']);
            $have = $db->table('tr_pm_google_event')->where('username', $username)->get()->keyBy(fn ($r) => $r->source.'|'.$r->task_id);

            $ops = 0;

            // Remove events that should no longer exist (un-assigned, cancelled, undated, level unchecked).
            foreach ($have as $key => $row) {
                if (isset($want[$key])) {
                    continue;
                }
                if ($ops >= $maxOps) {
                    $result['remaining']++;
                    continue;
                }
                $ops++;
                try {
                    $service->events->delete('primary', $row->google_event_id);
                } catch (\Throwable $e) {
                    if (! in_array((int) $e->getCode(), [404, 410], true)) {
                        throw $e;
                    }
                }
                $db->table('tr_pm_google_event')->where('id', $row->id)->delete();
                $result['deleted']++;
            }

            foreach ($want as $key => $p) {
                $row = $have[$key] ?? null;
                if ($row && $row->fingerprint === $p['fingerprint']) {
                    continue;
                }
                if ($ops >= $maxOps) {
                    $result['remaining']++;
                    continue;
                }
                $ops++;
                [$src, $taskId] = explode('|', $key, 2);

                $event = new Google_Service_Calendar_Event([
                    'summary' => $p['summary'],
                    'description' => $p['description'],
                    'start' => ['date' => $p['start']],
                    'end' => ['date' => $p['end']],
                ]);

                $eventId = null;
                if ($row) {
                    try {
                        $service->events->update('primary', $row->google_event_id, $event);
                        $eventId = $row->google_event_id;
                        $result['updated']++;
                    } catch (\Throwable $e) {
                        // Deleted by the user in Google: fall through and create it again.
                        if (! in_array((int) $e->getCode(), [404, 410], true)) {
                            throw $e;
                        }
                    }
                }
                if (! $eventId) {
                    $eventId = $service->events->insert('primary', $event)->getId();
                    $result['created']++;
                }

                $db->table('tr_pm_google_event')->updateOrInsert(
                    ['username' => $username, 'source' => $src, 'task_id' => $taskId],
                    ['google_event_id' => $eventId, 'fingerprint' => $p['fingerprint'], 'synced_at' => now()]
                );
            }

            $db->table('ms_user_pm_google_sync')->where('username', $username)
                ->update(['last_synced_at' => now(), 'last_error' => null]);
        } catch (\Throwable $e) {
            Log::warning('PM Google sync failed', ['user' => $username, 'e' => $e->getMessage()]);
            $result['error'] = 'Google sync failed: '.mb_substr($e->getMessage(), 0, 200);
            $db->table('ms_user_pm_google_sync')->where('username', $username)
                ->update(['last_error' => $result['error']]);
        }

        return $result;
    }
}
