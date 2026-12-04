<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Models\MsProject;
use App\Models\MsProjectStatus;
use App\Models\MsTaskTag;
use App\Models\MsTeam;
use App\Models\TrFavorite;
use App\Models\TrProject;
use App\Models\TrProjectMessage;
use App\Models\TrProjectPic;
use App\Models\TrProjectStatusTeam;
use App\Models\TrProjectTag;
use App\Models\TrProjectTask;
use App\Models\TrProjectTeam;
use App\Models\TrTeamMember;
use App\Models\User;
use App\Services\PmActivityLogger;
use App\Services\PmChatNotify;
use App\Services\PmChatUnread;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

class PmProjectController extends Controller
{
    use HasAutonbr;

    // Second number inside a Team's /projects/{eid} hash — see show().
    private const TEAM_EID_TAG = 1;

    private function hasProjectAccess(): bool
    {
        return (bool) Auth::user()?->hasProjectAccess();
    }

    // PROADMINACCESS holders see every Team/Project module-wide, bypassing
    // the usual "must be an explicit tr_team_member" scoping.
    private function hasAdminAccess(): bool
    {
        return (bool) Auth::user()?->hasRole('PROADMINACCESS');
    }

    // CAPTACCESS holders see every Team/Project and all their tasks too,
    // but cannot manage them (that stays PROADMINACCESS work).
    private function canSeeAll(): bool
    {
        return $this->hasAdminAccess() || (bool) Auth::user()?->hasRole('CAPTACCESS');
    }

    private function canBrowse(): bool
    {
        return $this->hasProjectAccess() || $this->canSeeAll();
    }

    // Anyone with Project access can create a Project. Managing one (edit, stage,
    // link, archive, portfolio stages) is PROADMINACCESS work; otherwise
    // the others work on Tasks (see RequiresTaskAccess).
    private function canManageProjects(): bool
    {
        return $this->hasAdminAccess();
    }

    private function assertCanManageProjects(): void
    {
        abort_unless($this->canManageProjects(), 403, 'Only Project admins (PROADMINACCESS) can change projects.');
    }

    // Teams the current user can see Projects for. PROADMINACCESS holders
    // get every active Team; everyone else must have Project access (module
    // access) and be an explicit tr_team_member (Captain or Member) of the
    // Team — Teams are not department-scoped like the old ms_group.
    // Teams the user is an explicit member of — admins get no bypass. Used
    // for linking a NEW Project to Teams.
    private function memberTeamIds()
    {
        return TrTeamMember::where('status', 'A')
            ->whereRaw('lower(username) = ?', [strtolower(trim(Auth::user()->username))])
            ->pluck('team_id');
    }

    private function myTeams()
    {
        $user = Auth::user();

        if ($this->canSeeAll()) {
            return MsTeam::where('status', 'A')->orderBy('team_name')->get();
        }

        if (!$this->hasProjectAccess()) {
            return collect();
        }

        $teamIds = TrTeamMember::where('status', 'A')
            ->whereRaw('lower(username) = ?', [strtolower(trim($user->username))])
            ->pluck('team_id');

        return MsTeam::where('status', 'A')
            ->whereIn('team_id', $teamIds)
            ->orderBy('team_name')
            ->get();
    }

    // A Project can be linked to Teams, individual people (USER PICs), or
    // both — access comes via any of: a shared Team, being a USER PIC, or
    // having created it.
    private function assertTeamAccess(MsProject $project): void
    {
        $teamIds = $this->myTeams()->pluck('team_id');
        $projectTeamIds = $project->teams->pluck('team_id');
        $me = strtolower(trim(Auth::user()->username));

        abort_unless(
            $teamIds->intersect($projectTeamIds)->isNotEmpty()
                || $project->picUsernames()->contains($me)
                || strtolower(trim((string) $project->created_by)) === $me
                || $this->canSeeAll(),
            403
        );
    }

    // Every Project the current user can see — linked to one of their
    // Teams, or naming them as a USER PIC, or created by them. Projects
    // don't have to have a Team, so Team-only scoping would lose those.
    private function myProjectIds(?string $teamId = null)
    {
        if ($teamId) {
            return TrProjectTeam::where('status', 'A')->where('team_id', $teamId)->pluck('project_id')->unique();
        }

        if ($this->canSeeAll()) {
            return MsProject::where('status', 'A')->pluck('project_id');
        }

        $me = strtolower(trim(Auth::user()->username));

        return TrProjectTeam::where('status', 'A')
            ->whereIn('team_id', $this->myTeams()->pluck('team_id'))
            ->pluck('project_id')
            ->merge(TrProjectPic::where('status', 'A')
                ->where('pic_type', 'USER')
                ->whereRaw('lower(trim(ref_id)) = ?', [$me])
                ->pluck('project_id'))
            ->merge(MsProject::where('status', 'A')
                ->whereRaw('lower(trim(created_by)) = ?', [$me])
                ->pluck('project_id'))
            ->unique()
            ->values();
    }

    // Union of member usernames across every Team linked to the Project,
    // plus individually-picked PIC people and the creator — the eligible
    // PIC/assignee/mention pool.
    private function eligibleUsernames(MsProject $project)
    {
        $teamIds = $project->teams->pluck('team_id');

        // One query for every linked Team's active members (callers match
        // these against ms_user themselves, so no per-Team user join here).
        $members = $teamIds->isEmpty() ? collect() : TrTeamMember::whereIn('team_id', $teamIds)
            ->where('status', 'A')->pluck('username');

        return $members
            ->map(fn ($u) => strtolower(trim($u)))
            ->merge($project->picUsernames())
            ->push(strtolower(trim((string) $project->created_by)))
            ->filter()
            ->unique();
    }

    public function index()
    {
        abort_unless($this->canBrowse(), 403);

        return view('pages.projectmanagement.projects', ['initialTab' => 'kanban', 'canCreateProject' => $this->canBrowse(), ...$this->guessLanding()]);
    }

    public function kanban()
    {
        abort_unless($this->canBrowse(), 403);

        return view('pages.projectmanagement.projects', ['initialTab' => 'kanban', 'canCreateProject' => $this->canBrowse(), ...$this->guessLanding()]);
    }

    // What the page will most likely land on: the user's first starred Team,
    // else their first starred Project (the sidebar lists starred Teams first).
    // Only a hint so the browser can start that board's request in parallel
    // with the sidebar request instead of waiting for it — the client
    // re-checks it against the real sidebar and discards a wrong guess.
    private function guessLanding(): array
    {
        $favorites = $this->myFavorites();
        $teamId = $favorites->where('fav_type', 'TEAM')->first()?->ref_id;

        return [
            'guessTeamId' => $teamId,
            'guessProjectId' => $teamId ? null : $favorites->where('fav_type', 'PROJECT')->first()?->ref_id,
        ];
    }

    // Kept at /projects/gantt for old bookmarks — the Gantt tab was
    // replaced by the Calendar (week/month) tab.
    public function gantt()
    {
        abort_unless($this->canBrowse(), 403);

        return view('pages.projectmanagement.projects', ['initialTab' => 'calendar', 'canCreateProject' => $this->canBrowse()]);
    }

    // Starred Teams/Projects (username-scoped) — drives the sidebar's "pin
    // favorites to the top" behavior in boardData().
    private function myFavorites()
    {
        $username = strtolower(trim(Auth::user()->username));

        return TrFavorite::whereRaw('lower(username) = ?', [$username])->get();
    }

    // Kanban columns enabled for a scope: the given Team, or — when no
    // Team is selected — the union of every status enabled across all of
    // the user's Teams, so the combined "all my Teams" board shows
    // whatever any of them use.
    private function enabledStatusIds($teamId, $teamIds)
    {
        return TrProjectStatusTeam::where('status', 'A')
            ->whereIn('team_id', $teamId ? [$teamId] : $teamIds)
            ->pluck('status_id')
            ->unique();
    }

    // Tags share the same "master" list as Task tags (ms_task_tag) — typing
    // a new one on a Project both tags it and registers it for Tasks' (and
    // other Projects') pickers to reuse, exact typed text preserved and
    // matched/deduped via a normalized tag_id.
    private function syncProjectTags(string $projectId, array $tagNames, string $username, $now): void
    {
        TrProjectTag::where('project_id', $projectId)->update(['status' => 'X']);

        foreach (collect($tagNames)->map(fn ($t) => trim($t))->filter()->unique(fn ($t) => strtolower($t)) as $tagName) {
            $tagId = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $tagName));
            if ($tagId === '') {
                continue;
            }

            $tag = MsTaskTag::where('tag_id', $tagId)->first();

            if ($tag) {
                if ($tag->tag_name !== $tagName) {
                    $tag->update(['tag_name' => $tagName, 'updated_by' => $username, 'updated_at' => $now]);
                }
            } else {
                MsTaskTag::create([
                    'tag_id' => $tagId,
                    'tag_name' => $tagName,
                    'color' => '#6366F1',
                    'status' => 'A',
                    'created_by' => $username,
                    'created_at' => $now,
                ]);
            }

            $existingLink = TrProjectTag::where('project_id', $projectId)->where('tag_id', $tagId)->first();
            if ($existingLink) {
                $existingLink->update(['status' => 'A']);
            } else {
                TrProjectTag::create(['project_id' => $projectId, 'tag_id' => $tagId, 'status' => 'A']);
            }
        }
    }

    // Team list for a Project — deactivate-then-reactivate-or-create, same
    // dance as syncProjectTags()/syncProjectPics().
    private function syncProjectTeams(string $projectId, array $teamIds, string $addedBy, $now): void
    {
        TrProjectTeam::where('project_id', $projectId)->update(['status' => 'X']);

        foreach (collect($teamIds)->unique() as $teamId) {
            $existing = TrProjectTeam::where('project_id', $projectId)->where('team_id', $teamId)->first();

            if ($existing) {
                $existing->update(['status' => 'A']);
            } else {
                TrProjectTeam::create([
                    'project_id' => $projectId,
                    'team_id' => $teamId,
                    'added_by' => $addedBy,
                    'added_at' => $now,
                    'status' => 'A',
                ]);
            }
        }
    }

    // PIC list for a Project — a PIC entry can be a whole Team or an
    // individual person. Each $entries item is ['pic_type' => 'TEAM'|'USER',
    // 'ref_id' => team_id or username]. Same deactivate-then-reactivate-or-
    // create dance as syncProjectTags()/syncProjectTeams().
    private function syncProjectPics(string $projectId, array $entries, string $addedBy, $now): void
    {
        TrProjectPic::where('project_id', $projectId)->update(['status' => 'X']);

        $seen = collect();

        foreach ($entries as $entry) {
            $picType = strtoupper((string) ($entry['pic_type'] ?? ''));
            $refId = trim((string) ($entry['ref_id'] ?? ''));

            if (!in_array($picType, ['TEAM', 'USER'], true) || $refId === '') {
                continue;
            }

            $dedupeKey = $picType.':'.strtolower($refId);
            if ($seen->contains($dedupeKey)) {
                continue;
            }
            $seen->push($dedupeKey);

            $existing = TrProjectPic::where('project_id', $projectId)
                ->where('pic_type', $picType)
                ->where('ref_id', $refId)
                ->first();

            if ($existing) {
                $existing->update(['status' => 'A']);
            } else {
                TrProjectPic::create([
                    'project_id' => $projectId,
                    'pic_type' => $picType,
                    'ref_id' => $refId,
                    'added_by' => $addedBy,
                    'added_at' => $now,
                    'status' => 'A',
                ]);
            }
        }
    }

    // Validates a raw pic entries payload against the Project's own
    // (about-to-be-saved) team_ids: a TEAM entry must be one of those
    // teams, a USER entry must have Project access (org-wide, not
    // constrained to those teams' membership — see User::projectAccessUsernames()).
    private function validatePicEntries($entries, array $teamIds): void
    {
        $accessUsernames = User::projectAccessUsernames();

        foreach ($entries as $entry) {
            $picType = strtoupper((string) ($entry['pic_type'] ?? ''));
            $refId = trim((string) ($entry['ref_id'] ?? ''));

            if ($picType === 'TEAM') {
                abort_unless(in_array($refId, $teamIds, true), 422, 'PIC Team must be one of the Project\'s linked Teams.');
            } else {
                abort_unless($accessUsernames->contains(strtolower($refId)), 422, 'PIC must hold Project access.');
            }
        }
    }

    // A Project needs at least one Team or one person — either alone is
    // fine (people-only or Team-only), but not neither.
    private function assertHasTeamOrPerson($teamIds, array $picEntries): void
    {
        $hasPerson = collect($picEntries)->contains(fn ($e) => strtoupper((string) ($e['pic_type'] ?? '')) === 'USER' && trim((string) ($e['ref_id'] ?? '')) !== '');
        abort_unless($teamIds->isNotEmpty() || $hasPerson, 422, 'Pick at least one Team or person for this project.');
    }

    // People half of the Team(s) & PIC picker (New/Edit Project modal) —
    // every active user with Project access, org-wide.
    public function picUsers()
    {
        abort_unless($this->canBrowse(), 403);

        $users = User::whereIn(DB::raw('lower(username)'), User::projectAccessUsernames()->all())
            ->where('status', 'A')
            ->orderBy('name')
            ->get(['username', 'name']);

        return response()->json($users);
    }

    // Resolve a TrProjectPic row into its display shape — a TEAM entry
    // shows the Team's name, a USER entry shows the person's name/avatar.
    // Shared by boardData() and detail().
    private function resolvePic(TrProjectPic $pic, $picUsers, $teamNames): array
    {
        if ($pic->isTeam()) {
            return [
                'pic_type' => 'TEAM',
                'team_id' => $pic->ref_id,
                'name' => $teamNames->get($pic->ref_id)?->team_name ?? $pic->ref_id,
            ];
        }

        $user = $picUsers->get(strtolower(trim($pic->ref_id)));

        return [
            'pic_type' => 'USER',
            'username' => $pic->ref_id,
            'name' => $user->name ?? $pic->ref_id,
            'photo_url' => $user?->profile_photo_url,
        ];
    }

    // What a Project looks like to a human, for the before/after activity diff.
    private function projectSnapshot(MsProject $project): array
    {
        $pics = TrProjectPic::where('project_id', $project->project_id)->where('status', 'A')->get();
        $tagIds = TrProjectTag::where('project_id', $project->project_id)->where('status', 'A')->pluck('tag_id');

        return [
            'project_name' => $project->project_name,
            'project_description' => $project->project_description,
            'start_date' => PmActivityLogger::formatDate($project->start_date),
            'end_date' => PmActivityLogger::formatDate($project->end_date),
            'status' => MsProjectStatus::where('status_id', $project->status_id)->value('status_name') ?? $project->status_id,
            'teams' => PmActivityLogger::teamNames(TrProjectTeam::where('project_id', $project->project_id)->where('status', 'A')->pluck('team_id')),
            'pics' => array_merge(
                array_map(fn ($n) => "{$n} (Team)", PmActivityLogger::teamNames($pics->where('pic_type', 'TEAM')->pluck('ref_id'))),
                PmActivityLogger::userNames($pics->where('pic_type', 'USER')->pluck('ref_id'))
            ),
            'tags' => MsTaskTag::whereIn('tag_id', $tagIds)->pluck('tag_name')->all(),
        ];
    }

    private const PROJECT_LABELS = [
        'project_name' => 'Name',
        'project_description' => 'Description',
        'start_date' => 'Start date',
        'end_date' => 'End date',
        'status' => 'Status',
        'teams' => 'Teams',
        'pics' => 'PIC',
        'tags' => 'Tags',
    ];

    // Board header → History: everything that happened in this Project
    // and its tasks (chat and files included), newest first. Tasks behind a
    // lock the viewer can't open are left out entirely.
    public function history(string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);

        $all = TrProjectTask::where('project_id', $projectId)->get(['task_id', 'parent_task_id', 'task_name', 'is_locked']);
        $canOpen = TrProjectTask::accessMap($all, Auth::user());

        $tasks = $all->filter(fn ($t) => $canOpen[$t->task_id])
            ->mapWithKeys(fn ($t) => [$t->task_id => ['name' => $t->task_name, 'parent' => (bool) $t->parent_task_id]])
            ->all();

        return response()->json(['items' => PmActivityLogger::feed('PROJECT', $projectId, $tasks, 'TSK', true, 'PRJ')]);
    }

    // Master tag palette — shared by the New Project / Add Card Tags picker.
    // Not scoped to a Project since it also needs to work while creating one.
    public function tags()
    {
        abort_unless($this->canBrowse(), 403);

        return response()->json(MsTaskTag::where('status', 'A')->orderBy('tag_name')->get(['tag_id', 'tag_name', 'color']));
    }

    // Shared data feed for both portfolio views (Kanban / Gantt).
    public function boardData(Request $request)
    {
        // Same gate as the pages that call this feed — it used to have none,
        // so any logged-in user could read it directly.
        abort_unless($this->canBrowse(), 403);

        $teams = $this->myTeams();
        $teamIds = $teams->pluck('team_id');

        $teamId = $request->query('team_id');

        // Narrowing to one Team is only for that Team's members and module
        // admins — myTeams() covers both.
        abort_if(
            $teamId && !$teamIds->contains($teamId),
            403,
            'You are not a member of this Team.'
        );

        // Projects linked to (any of) the user's Teams, naming them as a
        // PIC, or created by them — optionally narrowed to one Team.
        // A module-wide admin on the unscoped board sees every active
        // Project, so skip the separate "which ids" round trip.
        $projectsQuery = MsProject::where('status', 'A');
        if ($teamId || !$this->canSeeAll()) {
            $projectsQuery->whereIn('project_id', $this->myProjectIds($teamId));
        }
        $projects = $projectsQuery->orderBy('start_date')->get();
        $onBoardIds = $projects->pluck('project_id');

        // An empty IN () list still costs a database round trip, so the
        // lookups below are skipped when there is nothing to look up.
        $projectTeams = $onBoardIds->isEmpty() ? collect() : TrProjectTeam::where('status', 'A')
            ->whereIn('project_id', $onBoardIds)
            ->get()
            ->groupBy('project_id');
        $teamLookupIds = $projectTeams->flatten()->pluck('team_id')->unique();
        $teamNames = $teamLookupIds->isEmpty() ? collect() : MsTeam::whereIn('team_id', $teamLookupIds)
            ->get(['team_id', 'team_name'])
            ->keyBy('team_id');

        $allStatuses = MsProjectStatus::where('status', 'A')->orderBy('sort_order')->get();
        $enabledIds = $this->enabledStatusIds($teamId, $teamIds);
        // Team-less (people-only) Projects have no tr_project_status_team
        // row to enable their column — make sure every visible Project's
        // own status still gets one on the unscoped board.
        if (!$teamId) {
            $enabledIds = $enabledIds->merge($projects->pluck('status_id')->filter())->unique();
        }
        $statuses = $allStatuses->whereIn('status_id', $enabledIds->all())->values();
        $availableStatuses = $allStatuses->reject(fn ($s) => $enabledIds->contains($s->status_id))->values();

        $favorites = $this->myFavorites();
        $favoriteTeamIds = $favorites->where('fav_type', 'TEAM')->pluck('ref_id');
        $favoriteProjectIds = $favorites->where('fav_type', 'PROJECT')->pluck('ref_id');

        $pics = $onBoardIds->isEmpty() ? collect() : TrProjectPic::where('status', 'A')
            ->whereIn('project_id', $onBoardIds)
            ->get()
            ->groupBy('project_id');

        $picUsernames = $pics->flatten()->where('pic_type', 'USER')->pluck('ref_id')->map(fn ($u) => strtolower(trim($u)))->unique();
        $picUsers = $picUsernames->isEmpty() ? collect() : User::whereIn(DB::raw('lower(username)'), $picUsernames->all())
            ->get(['username', 'name'])
            ->keyBy(fn ($u) => strtolower(trim($u->username)));

        $projectTags = $onBoardIds->isEmpty() ? collect() : TrProjectTag::where('status', 'A')
            ->whereIn('project_id', $onBoardIds)
            ->get()
            ->groupBy('project_id');
        $tagLookupIds = $projectTags->flatten()->pluck('tag_id')->unique();
        $tagMaster = $tagLookupIds->isEmpty() ? collect() : MsTaskTag::whereIn('tag_id', $tagLookupIds)
            ->get(['tag_id', 'tag_name', 'color'])
            ->keyBy('tag_id');

        // Member counts for the landing list — one grouped query for all Teams.
        $memberCounts = $teamIds->isEmpty() ? collect() : TrTeamMember::where('status', 'A')
            ->whereIn('team_id', $teamIds)
            ->selectRaw('team_id, count(*) as total')
            ->groupBy('team_id')
            ->pluck('total', 'team_id');

        $memberTeamIds = $this->memberTeamIds();
        $teamsOut = $teams->map(fn ($t) => [
            'team_id' => $t->team_id,
            'is_member' => $memberTeamIds->contains($t->team_id),
            'eid' => Hashids::encode($t->id, self::TEAM_EID_TAG),
            'team_name' => $t->team_name,
            'member_count' => (int) ($memberCounts[$t->team_id] ?? 0),
            'is_favorite' => $favoriteTeamIds->contains($t->team_id),
        ])->sortByDesc('is_favorite')->values();

        $projectsOut = $projects->map(fn ($p) => [
            'project_id' => $p->project_id,
            'eid' => Hashids::encode($p->id),
            'teams' => ($projectTeams->get($p->project_id) ?? collect())->map(fn ($pt) => [
                'team_id' => $pt->team_id,
                'team_name' => $teamNames->get($pt->team_id)?->team_name,
            ])->values(),
            'project_name' => $p->project_name,
            'project_description' => $p->project_description,
            'start_date' => optional($p->start_date)->toDateString(),
            'end_date' => optional($p->end_date)->toDateString(),
            'status_id' => $p->status_id,
            'progress_percent' => (float) $p->progress_percent,
            'is_favorite' => $favoriteProjectIds->contains($p->project_id),
            'pics' => ($pics->get($p->project_id) ?? collect())
                ->map(fn ($pic) => $this->resolvePic($pic, $picUsers, $teamNames))
                ->values(),
            'tags' => ($projectTags->get($p->project_id) ?? collect())
                ->map(fn ($pt) => $tagMaster->get($pt->tag_id))
                ->filter()
                ->values(),
        ])->sortByDesc('is_favorite')->values();

        return response()->json([
            'teams' => $teamsOut,
            'statuses' => $statuses,
            'availableStatuses' => $availableStatuses,
            'projects' => $projectsOut,
        ]);
    }

    // Unread chat counts for the sidebar's Teams / Projects, the Message tab
    // and its chat list. Polled by the board page.
    public function chatUnread()
    {
        abort_unless($this->canBrowse(), 403);

        $unread = PmChatUnread::forUser(Auth::user(), $this->myTeams()->pluck('team_id'), $this->myProjectIds()->values());

        // Chats the user turned down ('mentions' | 'mute').
        $levels = PmChatNotify::forUser(Auth::user()->username)
            ->reject(fn ($row) => $row->level === 'all')
            ->map(fn ($row) => $row->level);

        // Cast so an empty list still reaches the page as an object.
        return response()->json([
            'boards' => (object) $unread['boards'],
            'threads' => (object) $unread['threads'],
            'quiet' => $unread['quiet'],
            'levels' => (object) $levels->all(),
        ]);
    }

    // The user's notification setting for one chat thread.
    public function chatNotify(Request $request)
    {
        abort_unless($this->canBrowse(), 403);

        $request->validate([
            'doctype' => ['required', 'string', 'in:'.implode(',', TrProjectMessage::DOCTYPES)],
            'refnbr' => ['required', 'string', 'max:20'],
            'level' => ['required', 'string', 'in:'.implode(',', PmChatNotify::LEVELS)],
        ]);
        TrProjectTask::abortUnlessAccessible($request->doctype, $request->refnbr);

        $username = strtolower(trim((string) Auth::user()->username));

        try {
            PmChatNotify::set($username, $request->doctype, $request->refnbr, $request->level);
        } catch (QueryException $e) {
            report($e);

            return response()->json(['success' => false, 'message' => 'Notification settings are not available yet.'], 503);
        }

        // Rebuild the bell now instead of after its cache expires.
        Cache::forget('doc_notif_'.$username);

        return response()->json(['success' => true]);
    }

    // The user has seen a chat thread up to message {last_id}.
    public function chatRead(Request $request)
    {
        abort_unless($this->canBrowse(), 403);

        $request->validate([
            'doctype' => ['required', 'string', 'in:'.implode(',', TrProjectMessage::DOCTYPES)],
            'refnbr' => ['required', 'string', 'max:20'],
            'last_id' => ['required', 'integer', 'min:1'],
        ]);
        TrProjectTask::abortUnlessAccessible($request->doctype, $request->refnbr);

        PmChatUnread::markRead(Auth::user(), $request->doctype, $request->refnbr, (int) $request->last_id);

        return response()->json(['success' => true]);
    }

    // Toggle a "My Favorite" star for a Team or Project in the sidebar.
    public function toggleFavorite(Request $request)
    {
        abort_unless($this->canBrowse(), 403);

        $request->validate([
            'fav_type' => ['required', 'string', 'in:TEAM,PROJECT'],
            'ref_id' => ['required', 'string'],
        ]);

        if ($request->fav_type === 'TEAM') {
            abort_unless($this->myTeams()->pluck('team_id')->contains($request->ref_id), 403);
        } else {
            $project = MsProject::where('project_id', $request->ref_id)->firstOrFail();
            $this->assertTeamAccess($project);
        }

        $username = Auth::user()->username;

        $existing = TrFavorite::whereRaw('lower(username) = ?', [strtolower(trim($username))])
            ->where('fav_type', $request->fav_type)
            ->where('ref_id', $request->ref_id)
            ->first();

        if ($existing) {
            $existing->delete();
            $isFavorite = false;
        } else {
            TrFavorite::create([
                'username' => $username,
                'fav_type' => $request->fav_type,
                'ref_id' => $request->ref_id,
                'created_at' => now(),
            ]);
            $isFavorite = true;
        }

        return response()->json(['success' => true, 'is_favorite' => $isFavorite]);
    }

    public function store(Request $request)
    {
        abort_unless($this->canBrowse(), 403);

        $request->validate([
            'team_ids' => ['nullable', 'array'],
            'team_ids.*' => ['string', 'exists:pgsql5.ms_team,team_id'],
            'project_name' => ['required', 'string', 'max:255'],
            'project_description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'pics' => ['nullable', 'array'],
            'pics.*.pic_type' => ['required_with:pics', 'string', 'in:TEAM,USER'],
            'pics.*.ref_id' => ['required_with:pics', 'string'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'status_id' => ['nullable', 'string', 'exists:pgsql5.ms_project_status,status_id'],
        ]);

        $teamIds = collect($request->input('team_ids', []))->unique()->values();
        // myTeams(): the user's own Teams, or every Team for PROADMINACCESS.
        $myTeamIds = $this->myTeams()->pluck('team_id');
        abort_unless($teamIds->every(fn ($t) => $myTeamIds->contains($t)), 403, 'You can only link Teams you have access to.');

        $picEntries = $request->input('pics', []);
        $this->validatePicEntries($picEntries, $teamIds->all());
        $this->assertHasTeamOrPerson($teamIds, $picEntries);

        $username = Auth::user()->username;
        $now = now();
        $statusId = $request->status_id
            ?? (MsProjectStatus::where('status_id', 'NOTSTARTED')->exists() ? 'NOTSTARTED' : null);

        $auto = $this->nextAutonbr('PRJ', (int) $now->year, $now->format('m'), $username, 'Project');
        $projectId = 'PRJ'.substr((string) $now->year, 2).$now->format('m').sprintf('%04d', $auto['next']);

        $project = DB::connection('pgsql5')->transaction(function () use ($request, $projectId, $username, $now, $statusId, $teamIds, $picEntries) {
            $project = MsProject::create([
                'project_id' => $projectId,
                'project_name' => $request->project_name,
                'project_description' => $request->project_description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'status_id' => $statusId,
                'progress_percent' => 0,
                'status' => 'A',
                'created_by' => $username,
                'created_at' => $now,
            ]);

            $this->syncProjectTeams($projectId, $teamIds->all(), $username, $now);

            $this->syncProjectPics($projectId, $picEntries, $username, $now);

            $this->syncProjectTags($projectId, $request->input('tags', []), $username, $now);

            // Guarantee the Project's own status has a Kanban column on
            // every linked Team's board — matters the first time a brand
            // new Team (with no columns enabled yet) creates its first Project.
            if ($statusId) {
                foreach ($teamIds as $teamId) {
                    TrProjectStatusTeam::firstOrCreate(
                        ['status_id' => $statusId, 'team_id' => $teamId],
                        ['status' => 'A', 'created_by' => $username, 'created_at' => $now]
                    );
                }
            }

            // The Project's own Task-board columns start from the same
            // defaults a new Team gets (MsProjectTaskStatus::DEFAULTS), so a
            // task added right after creating the Project always lands on a
            // visible column. They are this Project's own rows: rename, add
            // or delete them from the board afterwards.
            foreach (\App\Models\MsProjectTaskStatus::DEFAULTS as [$id, $name, $color, $order]) {
                \App\Models\MsProjectTaskStatus::create([
                    'status_id' => $id,
                    'project_id' => $projectId,
                    'status_name' => $name,
                    'color' => $color,
                    'sort_order' => $order,
                    'status' => 'A',
                    'created_by' => $username,
                    'created_at' => $now,
                ]);
            }

            return $project;
        });

        PmActivityLogger::log('PROJECT', $project->project_id, null, 'created', 'created the project',
            PmActivityLogger::diff([], $this->projectSnapshot($project), array_diff_key(self::PROJECT_LABELS, array_flip(['project_name', 'project_description']))));

        return response()->json(['success' => true, 'message' => 'Project created successfully', 'project_id' => $project->project_id]);
    }

    // /projects/{eid} — a Team's or a Project's own board. Mirrors this app's
    // /showticket/{eid} convention: a Hashids-encoded numeric id in the URL,
    // not the business key. Team and Project ids overlap, so a Team's eid
    // also encodes TEAM_EID_TAG (see boardData()).
    public function show(string $eid)
    {
        abort_unless($this->canBrowse(), 403);

        $parts = Hashids::decode($eid);
        $isTeam = count($parts) === 2 && $parts[1] === self::TEAM_EID_TAG;
        abort_unless($isTeam || count($parts) === 1, 404);

        if ($isTeam) {
            $team = MsTeam::where('id', $parts[0])->where('status', 'A')->firstOrFail();
            abort_unless($team->isAccessibleBy(Auth::user()), 403);
            $scope = ['openTeamId' => $team->team_id];
        } else {
            $project = MsProject::where('id', $parts[0])->where('status', 'A')->firstOrFail();
            $this->assertTeamAccess($project);
            $scope = ['openProjectBoardId' => $project->project_id];
        }

        return view('pages.projectmanagement.projects', [
            'initialTab' => 'kanban',
            'canCreateProject' => $this->canBrowse(),
            ...$scope,
        ]);
    }

    // /project-chat/{eid} — deep link (bell notifications) straight into a
    // Project board's Message tab. Same 'PRJ' thread as the Project Detail
    // modal's Chat tab.
    public function chat(string $eid)
    {
        abort_unless($this->canBrowse(), 403);

        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(!$id, 404);

        $project = MsProject::where('id', $id)->where('status', 'A')->firstOrFail();
        $this->assertTeamAccess($project);

        return view('pages.projectmanagement.projects', [
            'initialTab' => 'message',
            'canCreateProject' => $this->canBrowse(),
            'openProjectBoardId' => $project->project_id,
        ]);
    }

    // JSON data for the Project detail modal — full detail unlike boardData()'s
    // flat portfolio-card fields.
    public function detail(string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);

        // The Task board only needs the PIC picker's pool (Teams + eligible
        // people), not the rest of the Overview — skip the ~10 other
        // lookups it would otherwise pay for on every board load.
        if (request()->boolean('lite')) {
            $teamIds = $project->teams->pluck('team_id');
            $usernames = $this->eligibleUsernames($project);

            return response()->json([
                'teams' => $teamIds->isEmpty() ? [] : MsTeam::whereIn('team_id', $teamIds)->get(['team_id', 'team_name'])->values(),
                'eligible_users' => $usernames->isEmpty() ? [] : User::whereIn(DB::raw('lower(username)'), $usernames->all())
                    ->orderBy('name')->get(['username', 'name'])
                    ->map(fn ($u) => ['username' => $u->username, 'name' => $u->name])->values(),
            ]);
        }

        $linkableProjectIds = $this->myProjectIds()
            ->reject(fn ($id) => $id === $project->project_id);

        $linkableProjects = MsProject::where('status', 'A')
            ->whereIn('project_id', $linkableProjectIds)
            ->orderBy('project_name')
            ->get(['project_id', 'project_name']);

        $linkedProjects = $project->linkedProjects();

        $teamIds = $project->teams->pluck('team_id');
        $teams = MsTeam::whereIn('team_id', $teamIds)->get();
        $teamNames = $teams->keyBy('team_id');
        $eligibleUsers = User::whereIn(DB::raw('lower(username)'), $this->eligibleUsernames($project)->all())
            ->orderBy('name')
            ->get(['username', 'name']);

        $status = MsProjectStatus::where('status_id', $project->status_id)->first();

        $pics = TrProjectPic::where('project_id', $project->project_id)->where('status', 'A')->get();
        $picUsernames = $pics->where('pic_type', 'USER')->pluck('ref_id')->map(fn ($u) => strtolower(trim($u)));
        $picUsers = User::whereIn(DB::raw('lower(username)'), $picUsernames->all())
            ->get(['username', 'name'])
            ->keyBy(fn ($u) => strtolower(trim($u->username)));

        $tags = TrProjectTag::where('project_id', $project->project_id)->where('status', 'A')->get();
        $tagMaster = MsTaskTag::whereIn('tag_id', $tags->pluck('tag_id'))->get(['tag_id', 'tag_name', 'color'])->keyBy('tag_id');

        // Same "done" definition as the Sub Task tab's flat list
        // (progress_percent >= 100), restricted to top-level Tasks so the
        // header's "X of Y subtasks" agrees with recalcProjectProgress().
        $taskProgress = TrProjectTask::where('project_id', $project->project_id)
            ->where('status', 'A')
            ->whereNull('parent_task_id')
            ->pluck('progress_percent');

        return response()->json([
            'project_id' => $project->project_id,
            'eid' => Hashids::encode($project->id),
            'project_name' => $project->project_name,
            'project_description' => $project->project_description,
            'start_date' => optional($project->start_date)->format('d M Y'),
            'end_date' => optional($project->end_date)->format('d M Y'),
            'start_date_raw' => optional($project->start_date)->toDateString(),
            'end_date_raw' => optional($project->end_date)->toDateString(),
            'progress_percent' => (float) $project->progress_percent,
            'subtask_total' => $taskProgress->count(),
            'subtask_done' => $taskProgress->filter(fn ($p) => (float) $p >= 100)->count(),
            'teams' => $teams->map(fn ($t) => ['team_id' => $t->team_id, 'team_name' => $t->team_name])->values(),
            'status' => $status ? ['status_id' => $status->status_id, 'status_name' => $status->status_name, 'color' => $status->color] : null,
            'pics' => $pics->map(fn ($pic) => $this->resolvePic($pic, $picUsers, $teamNames))->values(),
            'tags' => $tags->map(fn ($t) => $tagMaster->get($t->tag_id))->filter()->values(),
            'linked_projects' => $linkedProjects->map(fn ($lp) => [
                'project_id' => $lp->project_id,
                'project_name' => $lp->project_name,
            ]),
            'linkable_projects' => $linkableProjects->map(fn ($lp) => [
                'project_id' => $lp->project_id,
                'project_name' => $lp->project_name,
            ]),
            'eligible_users' => $eligibleUsers->map(fn ($u) => ['username' => $u->username, 'name' => $u->name]),
        ]);
    }

    public function update(Request $request, string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);
        $this->assertCanManageProjects();

        $request->validate([
            'project_name' => ['required', 'string', 'max:255'],
            'project_description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status_id' => ['nullable', 'string', 'exists:pgsql5.ms_project_status,status_id'],
            'team_ids' => ['nullable', 'array'],
            'team_ids.*' => ['string', 'exists:pgsql5.ms_team,team_id'],
            'pics' => ['nullable', 'array'],
            'pics.*.pic_type' => ['required_with:pics', 'string', 'in:TEAM,USER'],
            'pics.*.ref_id' => ['required_with:pics', 'string'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
        ]);

        $teamIds = collect($request->input('team_ids', []))->unique()->values();
        $myTeamIds = $this->myTeams()->pluck('team_id');
        abort_unless($teamIds->every(fn ($t) => $myTeamIds->contains($t)) || $this->hasAdminAccess(), 403);

        $picEntries = $request->input('pics', []);
        $this->validatePicEntries($picEntries, $teamIds->all());
        $this->assertHasTeamOrPerson($teamIds, $picEntries);

        $username = Auth::user()->username;
        $now = now();
        $before = $this->projectSnapshot($project);

        DB::connection('pgsql5')->transaction(function () use ($project, $request, $projectId, $username, $now, $teamIds, $picEntries) {
            $project->update([
                'project_name' => $request->project_name,
                'project_description' => $request->project_description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'status_id' => $request->status_id ?? $project->status_id,
                'updated_by' => $username,
                'updated_at' => $now,
            ]);

            $this->syncProjectTeams($projectId, $teamIds->all(), $username, $now);
            $this->syncProjectPics($projectId, $picEntries, $username, $now);
            $this->syncProjectTags($projectId, $request->input('tags', []), $username, $now);
        });

        $changes = PmActivityLogger::diff($before, $this->projectSnapshot($project->fresh()), self::PROJECT_LABELS, ['project_description']);
        if ($changes) {
            PmActivityLogger::log('PROJECT', $projectId, null, 'updated', 'updated the project', $changes);
        }

        return response()->json(['success' => true, 'message' => 'Project updated successfully']);
    }

    // Drag-and-drop status change on the portfolio Kanban.
    public function updateStatus(Request $request, string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);
        $this->assertCanManageProjects();

        $request->validate(['status_id' => ['required', 'string', 'exists:pgsql5.ms_project_status,status_id']]);

        $oldStatus = $project->status_id;
        $project->update([
            'status_id' => $request->status_id,
            'updated_by' => Auth::user()->username,
            'updated_at' => now(),
        ]);

        if ($oldStatus !== $request->status_id) {
            $names = MsProjectStatus::whereIn('status_id', [$oldStatus, $request->status_id])->pluck('status_name', 'status_id');
            PmActivityLogger::log('PROJECT', $projectId, null, 'status', 'moved the project', [[
                'label' => 'Status',
                'from' => $names->get($oldStatus, $oldStatus ?? '—'),
                'to' => $names->get($request->status_id, $request->status_id),
            ]]);
        }

        return response()->json(['success' => true]);
    }

    public function destroy(string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);
        $this->assertCanManageProjects();

        $username = Auth::user()->username;
        $now = now();

        // Archiving a Project takes its whole Task/Subtask tree with it. They
        // share one updated_at so ProjectArchiveController::restoreProject()
        // can bring back exactly this cascade, while a Task archived on its own
        // earlier (older timestamp) stays archived. Assignees are left alone
        // so a restore brings the Tasks back intact.
        DB::connection('pgsql5')->transaction(function () use ($project, $username, $now) {
            $project->update(['status' => 'X', 'updated_by' => $username, 'updated_at' => $now]);

            TrProjectTask::where('project_id', $project->project_id)->where('status', 'A')
                ->update(['status' => 'X', 'updated_by' => $username, 'updated_at' => $now]);
        });

        PmActivityLogger::log('PROJECT', $project->project_id, null, 'archived', 'archived the project');

        return response()->json(['success' => true, 'message' => 'Project archived successfully']);
    }

    // Global "master" status list ("+ Add status" on the portfolio Kanban).
    // The picker on the front end offers existing master entries, but also
    // accepts free text — matched here by a normalized status_id so "In
    // progress" and "in Progress" resolve to the same row. The exact text
    // last typed is what gets saved/kept as status_name (no case-
    // normalizing it away). Enabling it links it to the current Team scope
    // (or every one of the user's Teams, if no single Team is selected) via
    // tr_project_status_team — it doesn't touch other Teams' boards.
    public function storeStatus(Request $request)
    {
        $this->assertCanManageProjects();

        $request->validate([
            'status_name' => ['required', 'string', 'max:100'],
            'team_id' => ['nullable', 'string', 'exists:pgsql5.ms_team,team_id'],
        ]);

        $myTeamIds = $this->myTeams()->pluck('team_id');

        if ($request->team_id) {
            abort_unless($myTeamIds->contains($request->team_id), 403);
            $targetTeamIds = collect([$request->team_id]);
        } else {
            $targetTeamIds = $myTeamIds;
        }

        abort_if($targetTeamIds->isEmpty(), 422, 'No Team to add this status to.');

        $statusName = trim($request->status_name);
        $statusId = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $statusName));
        abort_if($statusId === '', 422, 'Status name must contain at least one letter or number.');

        $status = MsProjectStatus::where('status_id', $statusId)->first();

        if ($status) {
            if ($status->status_name !== $statusName) {
                $status->update([
                    'status_name' => $statusName,
                    'updated_by' => Auth::user()->username,
                    'updated_at' => now(),
                ]);
            }
        } else {
            $nextOrder = (int) MsProjectStatus::max('sort_order') + 1;

            $status = MsProjectStatus::create([
                'status_id' => $statusId,
                'status_name' => $statusName,
                'color' => $request->input('color', '#6366F1'),
                'sort_order' => $nextOrder,
                'status' => 'A',
                'created_by' => Auth::user()->username,
                'created_at' => now(),
            ]);
        }

        foreach ($targetTeamIds as $teamId) {
            TrProjectStatusTeam::firstOrCreate(
                ['status_id' => $statusId, 'team_id' => $teamId],
                ['status' => 'A', 'created_by' => Auth::user()->username, 'created_at' => now()]
            );
        }

        return response()->json(['success' => true, 'status' => $status]);
    }

    // ── Project-to-project linking ──────────────────────────────────────
    public function link(Request $request, string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);
        $this->assertCanManageProjects();

        $request->validate(['linked_project_id' => ['required', 'string', 'exists:pgsql5.ms_project,project_id', 'different:project_id']]);

        $linkedId = $request->linked_project_id;

        $exists = TrProject::where('status', 'A')
            ->where(function ($q) use ($projectId, $linkedId) {
                $q->where(['project_id' => $projectId, 'linked_project_id' => $linkedId])
                  ->orWhere(['project_id' => $linkedId, 'linked_project_id' => $projectId]);
            })->exists();

        if (!$exists) {
            TrProject::create([
                'project_id' => $projectId,
                'linked_project_id' => $linkedId,
                'status' => 'A',
                'created_by' => Auth::user()->username,
                'created_at' => now(),
            ]);

            $this->logLink($projectId, $linkedId, 'linked');
        }

        return response()->json(['success' => true, 'message' => 'Projects linked successfully']);
    }

    public function unlink(Request $request, string $projectId, string $linkedProjectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);
        $this->assertCanManageProjects();

        TrProject::where('status', 'A')
            ->where(function ($q) use ($projectId, $linkedProjectId) {
                $q->where(['project_id' => $projectId, 'linked_project_id' => $linkedProjectId])
                  ->orWhere(['project_id' => $linkedProjectId, 'linked_project_id' => $projectId]);
            })
            ->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);

        $this->logLink($projectId, $linkedProjectId, 'unlinked');

        return response()->json(['success' => true, 'message' => 'Projects unlinked successfully']);
    }

    // A link is two-way, so it goes into both Projects' history.
    private function logLink(string $projectId, string $otherId, string $action): void
    {
        $names = MsProject::whereIn('project_id', [$projectId, $otherId])->pluck('project_name', 'project_id');
        $verb = $action === 'linked' ? 'linked this project with' : 'unlinked this project from';

        PmActivityLogger::log('PROJECT', $projectId, null, $action, "{$verb} \"{$names->get($otherId, $otherId)}\"");
        PmActivityLogger::log('PROJECT', $otherId, null, $action, "{$verb} \"{$names->get($projectId, $projectId)}\"");
    }

    // @mention autocomplete for a Project's chat — eligible members across
    // every linked Team.
    public function mentionableUsers(string $projectId)
    {
        $project = MsProject::where('project_id', $projectId)->firstOrFail();
        $this->assertTeamAccess($project);

        $usernames = $this->eligibleUsernames($project)
            ->reject(fn ($u) => $u === strtolower(Auth::user()->username));

        $users = User::whereIn(DB::raw('lower(username)'), $usernames->all())->get(['username', 'name']);

        return response()->json($users->map(fn ($u) => ['username' => $u->username, 'name' => $u->name]));
    }
}
