<?php

namespace App\Services;

use App\Models\TrProjectMessage;
use App\Models\TrProjectTask;
use App\Models\TrTeamTask;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Unread messages of the Project module chats, tracked per user and thread
// in tr_project_message_read (database/sql/tr_project_message_read.sql).
class PmChatUnread
{
    private const TABLE = 'tr_project_message_read';

    // Messages older than this never count as unread.
    private const DAYS = 30;

    /**
     * Unread counts for the given boards, limited to the Task chats the user
     * takes part in (same rule as the Message tab's chat list).
     *
     * @return array{boards: array<string,int>, threads: array<string,int>, quiet: list<string>}
     *                                                                                           boards:  'TEAM/{team_id}' | 'PRJ/{project_id}' => total, Task chats included
     *                                                                                           threads: '{doctype}/{refnbr}' => count
     *                                                                                           quiet:   threads left out of the totals by the user's settings
     */
    public static function forUser(User $user, Collection $teamIds, Collection $projectIds): array
    {
        $boards = [];
        $threads = [];
        $quiet = [];

        $settings = PmChatNotify::forUser(self::username($user));

        try {
            $counts = self::unreadCounts(self::username($user));
        } catch (QueryException $e) {
            // Most likely the table hasn't been created yet. Logged hourly,
            // not on every poll.
            if (Cache::add('pm_chat_unread_error', true, now()->addHour())) {
                Log::warning('PmChatUnread: could not read unread counts', ['err' => $e->getMessage()]);
            }

            return compact('boards', 'threads', 'quiet');
        }

        // A quiet chat keeps its own count, but adds to its board's total only
        // what the user still wants to hear about.
        $add = function (string $board, string $thread, object $row) use (&$boards, &$threads, &$quiet, $settings) {
            $threads[$thread] = (int) $row->total;
            $counted = match ($settings->get($thread)->level ?? 'all') {
                'mute' => 0,
                'mentions' => (int) $row->mentions,
                default => (int) $row->total,
            };
            if ($counted) {
                $boards[$board] = ($boards[$board] ?? 0) + $counted;
            } else {
                $quiet[] = $thread;
            }
        };

        foreach (['TEAM' => $teamIds, 'PRJ' => $projectIds] as $doctype => $ids) {
            foreach ($counts->get($doctype, collect()) as $row) {
                if ($ids->contains($row->refnbr)) {
                    $add("$doctype/$row->refnbr", "$doctype/$row->refnbr", $row);
                }
            }
        }

        $taskChats = [
            'TSK' => [TrProjectTask::class, 'project_id', 'PRJ', $projectIds, ['A']],
            'TTK' => [TrTeamTask::class, 'team_id', 'TEAM', $teamIds, ['A', 'C']],
        ];

        foreach ($taskChats as $doctype => [$model, $boardColumn, $boardType, $boardIds, $statuses]) {
            $rows = $counts->get($doctype, collect())->keyBy('refnbr');
            if ($rows->isEmpty()) {
                continue;
            }

            $unreadBoards = $model::whereIn('task_id', $rows->keys()->all())
                ->whereIn($boardColumn, $boardIds->values()->all())
                ->pluck($boardColumn)->unique();
            if ($unreadBoards->isEmpty()) {
                continue;
            }

            // Whole boards: locks and chat audiences follow parent Tasks.
            foreach ($model::whereIn($boardColumn, $unreadBoards->all())->whereIn('status', $statuses)->get()->groupBy($boardColumn) as $boardId => $tasks) {
                $canOpen = $doctype === 'TTK' ? $model::readMap($tasks, $user, $boardId) : $model::accessMap($tasks, $user);
                $audiences = PmChatAccess::audiences($doctype, $tasks);
                $byId = $tasks->keyBy('task_id');

                foreach ($tasks as $task) {
                    $row = $rows->get($task->task_id);
                    // A row whose parent also has a parent is a checklist item: no chat.
                    if (!$row || $byId->get($task->parent_task_id)?->parent_task_id) {
                        continue;
                    }
                    if (($canOpen === null || ($canOpen[$task->task_id] ?? false))
                        && PmChatAccess::includes($audiences->get($task->task_id), $user)) {
                        $add("$boardType/$boardId", "$doctype/$task->task_id", $row);
                    }
                }
            }
        }

        return compact('boards', 'threads', 'quiet');
    }

    // Moves the user's read position in a thread forward, never back.
    public static function markRead(User $user, string $doctype, string $refnbr, int $lastId): void
    {
        DB::connection('pgsql5')->statement(
            'INSERT INTO '.self::TABLE.' (username, doctype, refnbr, last_read_id, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (username, doctype, refnbr) DO UPDATE
             SET last_read_id = GREATEST('.self::TABLE.'.last_read_id, EXCLUDED.last_read_id),
                 updated_at = EXCLUDED.updated_at',
            [self::username($user), $doctype, $refnbr, $lastId, now()]
        );
    }

    /**
     * "Seen by" of every message of a thread: message id => [{username, name}],
     * from each user's read position. The sender is left out. People holding
     * PROADMINACCESS are listed only when they are part of the
     * thread themselves (Team member, Project PIC / Team member, Task assignee):
     * those roles can open any chat, so their reading says nothing.
     */
    public static function seenBy(string $doctype, string $refnbr, $messages): array
    {
        $doctype = strtoupper($doctype);
        if (! in_array($doctype, TrProjectMessage::DOCTYPES, true) || $messages->isEmpty()) {
            return [];
        }

        try {
            $reads = DB::connection('pgsql5')->table(self::TABLE)
                ->where('doctype', $doctype)->where('refnbr', $refnbr)->get(['username', 'last_read_id']);
        } catch (QueryException $e) {
            return [];
        }
        if ($reads->isEmpty()) {
            return [];
        }

        $names = $reads->pluck('username')->map(fn ($u) => strtolower(trim($u)))->unique()->values()->all();
        $users = User::whereIn(DB::raw('lower(username)'), $names)->get(['username', 'name'])
            ->keyBy(fn ($u) => strtolower(trim($u->username)));

        $privileged = \App\Models\SysUserRole::whereIn(DB::raw('lower(username)'), $names)->where('status', 'A')
            ->whereIn('role_id', ['PROADMINACCESS'])->pluck('username')
            ->map(fn ($u) => strtolower(trim($u)))->unique();

        $assigned = $privileged->isEmpty() ? collect() : self::threadPeople($doctype, $refnbr);

        $readers = $reads->map(fn ($r) => (object) ['u' => strtolower(trim($r->username)), 'id' => (int) $r->last_read_id])
            ->filter(fn ($r) => $users->has($r->u) && (! $privileged->contains($r->u) || $assigned->contains($r->u)))
            ->values();

        $out = [];
        foreach ($messages as $m) {
            $sender = strtolower(trim((string) $m->username));
            $out[$m->id] = $readers->filter(fn ($r) => $r->id >= (int) $m->id && $r->u !== $sender)
                ->map(fn ($r) => ['username' => $users[$r->u]->username, 'name' => $users[$r->u]->name])->values()->all();
        }

        return $out;
    }

    // Lowercase usernames that belong to a thread: its Team members, Project
    // PICs / linked Team members / creator, or a Task's assignees.
    private static function threadPeople(string $doctype, string $refnbr): Collection
    {
        $lower = fn ($c) => collect($c)->map(fn ($u) => strtolower(trim((string) $u)))->filter()->unique()->values();

        switch ($doctype) {
            case 'TEAM':
                return $lower(\App\Models\TrTeamMember::where('team_id', $refnbr)->where('status', 'A')->pluck('username'));

            case 'PRJ':
                $project = \App\Models\MsProject::where('project_id', $refnbr)->first();
                if (! $project) {
                    return collect();
                }
                $teamIds = \App\Models\TrProjectTeam::where('project_id', $refnbr)->where('status', 'A')->pluck('team_id');

                return $lower($project->picUsernames()
                    ->concat(\App\Models\TrTeamMember::whereIn('team_id', $teamIds)->where('status', 'A')->pluck('username'))
                    ->push($project->created_by));

            case 'TSK':
                $task = TrProjectTask::where('task_id', $refnbr)->first();

                return $task ? $lower(PmChatAccess::bubblePeople('TSK', $task)->pluck('username')) : collect();

            default: // TTK
                $task = TrTeamTask::where('task_id', $refnbr)->first();

                return $task ? $lower(PmChatAccess::bubblePeople('TTK', $task)->pluck('username')) : collect();
        }
    }

    // doctype => rows of (doctype, refnbr, total, mentions) newer than what was read.
    private static function unreadCounts(string $username): Collection
    {
        $db = DB::connection('pgsql5');

        $start = $db->table(self::TABLE)
            ->where('username', $username)->where('doctype', '*')->value('last_read_id');

        if ($start === null) {
            $start = (int) $db->table('tr_project_message')->max('id');
            $db->table(self::TABLE)->insertOrIgnore([
                'username' => $username, 'doctype' => '*', 'refnbr' => '*',
                'last_read_id' => $start, 'updated_at' => now(),
            ]);
        }

        return $db->table('tr_project_message as m')
            ->leftJoin(self::TABLE.' as r', fn ($join) => $join
                ->on('r.doctype', '=', 'm.doctype')
                ->on('r.refnbr', '=', 'm.refnbr')
                ->where('r.username', '=', $username))
            ->whereIn('m.doctype', TrProjectMessage::DOCTYPES)
            ->where('m.status', 'A')
            ->where('m.id', '>', $start)
            ->whereRaw('m.id > coalesce(r.last_read_id, 0)')
            ->where('m.message_date', '>=', now()->subDays(self::DAYS))
            ->whereRaw("lower(trim(coalesce(m.username, ''))) <> ?", [$username])
            ->where(fn ($q) => $q->whereNull('m.message_type')->orWhere('m.message_type', '!=', 'Private'))
            ->groupBy('m.doctype', 'm.refnbr')
            // Same rule as PmChatNotify::mentions().
            ->selectRaw(
                'm.doctype, m.refnbr, count(*) as total, count(*) filter (where m.message ~* ?) as mentions',
                ['@'.preg_quote($username).'(?![[:alnum:]_]|\.[[:alnum:]_])']
            )
            ->get()
            ->groupBy('doctype');
    }

    private static function username(User $user): string
    {
        return strtolower(trim((string) $user->username));
    }
}
