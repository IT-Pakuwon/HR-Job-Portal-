<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Models\MsProjectStatus;
use App\Models\MsTeam;
use App\Models\MsTeamTaskStatus;
use App\Models\TrProjectStatusTeam;
use App\Models\TrTeamMember;
use App\Models\User;
use App\Services\PmActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

class TeamController extends Controller
{
    use HasAutonbr;

    // Only the Project admin can create a Team.
    private function canCreateTeam(): bool
    {
        return (bool) Auth::user()?->hasRole('PROADMINACCESS');
    }

    // Project users and the Project admin can browse.
    private function canView(): bool
    {
        return $this->canCreateTeam() || (bool) Auth::user()?->hasRole('PROJECTACCESS');
    }

    // Editing a Team (members, Captain, archive): its Captain or the Project
    // admin.
    private function canManage(MsTeam $team): bool
    {
        $user = Auth::user();

        return $team->isCaptain($user->username) || $user->hasRole('PROADMINACCESS');
    }

    // Only PROJECTACCESS holders can be put in a Team.
    private function projectAccessUsernames()
    {
        return SysUserRole::where('role_id', 'PROJECTACCESS')
            ->where('status', 'A')
            ->pluck('username')
            ->map(fn ($u) => strtolower(trim($u)))
            ->unique()
            ->values();
    }

    // People already in the Team may stay even if they lost the role, so an
    // old Team can still be saved.
    private function assertCanJoinTeam($members, $current = []): void
    {
        $lower = fn ($list) => collect($list)->map(fn ($u) => strtolower(trim($u)));

        $missing = $lower($members)
            ->diff($lower($current))
            ->diff($this->projectAccessUsernames());

        abort_if($missing->isNotEmpty(), 422, 'These people need Project access (PROJECTACCESS): ' . $missing->implode(', '));
    }

    // The Teams listed on All Team: the ones the user is a Captain or Member
    // of — every Team for the Project admin.
    private function visibleTeams()
    {
        $user = Auth::user();
        $query = MsTeam::where('status', 'A')->orderBy('team_name');

        if (!$user->hasRole('PROADMINACCESS')) {
            $query->whereIn('team_id', TrTeamMember::where('status', 'A')
                ->whereRaw('lower(trim(username)) = ?', [strtolower(trim($user->username))])
                ->select('team_id'));
        }

        return $query->get();
    }

    public function index()
    {
        abort_unless($this->canView(), 403);

        $canCreate = $this->canCreateTeam();

        return view('pages.team.all-team', compact('canCreate'));
    }

    // Same page as index(), but pre-opens a Team's detail modal — mirrors this
    // app's /showticket/{eid} convention: a Hashids-encoded numeric id in the
    // URL (not the raw ms_team.id or the human-readable team_id business key).
    public function show(string $eid)
    {
        abort_unless($this->canView(), 403);

        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(!$id, 404);

        $team = MsTeam::where('id', $id)->where('status', 'A')->firstOrFail();
        abort_unless($team->isAccessibleBy(Auth::user()), 403);

        $canCreate = $this->canCreateTeam();

        return view('pages.team.all-team', ['canCreate' => $canCreate, 'openTeamId' => $team->team_id]);
    }

    // JSON data for the read-only detail modal — full member list enriched
    // with ms_user info, unlike edit() which only returns bare usernames.
    public function detail(string $teamId)
    {
        $team = MsTeam::where('team_id', $teamId)->where('status', 'A')->firstOrFail();
        abort_unless($this->canView() && $team->isAccessibleBy(Auth::user()), 403);

        $memberRows = $team->members()->get();
        $usernames = $memberRows->pluck('username')->map(fn ($u) => strtolower(trim($u)));

        $users = User::whereIn(DB::raw('lower(username)'), $usernames->all())
            ->get(['username', 'name', 'origin_cpny_id', 'origin_department_id', 'jabatan'])
            ->keyBy(fn ($u) => strtolower(trim($u->username)));

        $members = $memberRows->map(function ($m) use ($users) {
            $u = $users->get(strtolower(trim($m->username)));

            return [
                'username' => $m->username,
                'member_role' => $m->member_role,
                'name' => $u->name ?? $m->username,
                'cpny_id' => $u->origin_cpny_id ?? null,
                'department_id' => $u->origin_department_id ?? null,
                'jabatan' => $u->jabatan ?? null,
            ];
        })->sortByDesc(fn ($m) => $m['member_role'] === 'CAPTAIN')->values();

        return response()->json([
            'team_id' => $team->team_id,
            'eid' => Hashids::encode($team->id),
            'team_name' => $team->team_name,
            'team_description' => $team->team_description,
            'members' => $members,
            'member_count' => $members->count(),
            'created_by' => $team->created_by,
            'created_at' => optional($team->created_at)->toDateTimeString(),
            'can_manage' => $this->canManage($team),
        ]);
    }

    public function json()
    {
        abort_unless($this->canView(), 403);

        $teams = $this->visibleTeams();

        $data = $teams->map(function ($team) {
            $captain = $team->captain();

            return [
                'team_id' => $team->team_id,
                'team_name' => $team->team_name,
                'team_description' => $team->team_description,
                'captain_username' => $captain?->username,
                'member_count' => $team->members()->count(),
                'can_manage' => $this->canManage($team),
                'created_by' => $team->created_by,
                'created_at' => optional($team->created_at)->toDateTimeString(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    // AJAX: live user search across ALL companies/departments — a Team is
    // deliberately not scoped like the old ms_group, so there is no
    // department-based candidate pool here, just a name/username search.
    public function searchUsers(Request $request)
    {
        abort_unless($this->canView(), 403);

        $term = trim((string) $request->query('q', ''));

        // Only people with Project access can be picked.
        $query = User::where('status', 'A')
            ->whereIn(DB::raw('lower(trim(username))'), $this->projectAccessUsernames()->all());

        if ($term !== '') {
            $like = '%' . strtolower($term) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(username) like ?', [$like]);
            });
        }

        $total = $query->count();

        $users = $query->orderBy('name')->limit(30)
            ->get(['username', 'name', 'origin_cpny_id as cpny_id', 'origin_department_id as department_id', 'jabatan']);

        return response()->json(['data' => $users, 'total' => $total]);
    }

    private function validateTeam(Request $request): void
    {
        $request->validate([
            'team_name' => ['required', 'string', 'max:255'],
            'team_description' => ['nullable', 'string'],
            'captain' => ['required', 'string', 'exists:pgsql2.ms_user,username'],
            'members' => ['nullable', 'array'],
            'members.*' => ['string', 'exists:pgsql2.ms_user,username'],
        ], ['captain.required' => 'Please choose a Captain for the Team.']);
    }

    // Everyone in the Team, the chosen Captain included, without duplicates.
    private function memberList(Request $request, string $captain)
    {
        return collect([$captain])
            ->merge($request->input('members', []))
            ->map(fn ($u) => trim($u))
            ->unique(fn ($u) => strtolower($u))
            ->values();
    }

    // Makes the Team's active rows match $members. Everything is deactivated
    // first so there is never a second active Captain (unique index).
    private function syncMembers(string $teamId, $members, string $captain, string $by, $now): void
    {
        TrTeamMember::where('team_id', $teamId)->update(['status' => 'X']);

        foreach ($members as $memberUsername) {
            $role = strtolower($memberUsername) === strtolower($captain) ? 'CAPTAIN' : 'MEMBER';

            $existing = TrTeamMember::where('team_id', $teamId)
                ->whereRaw('lower(trim(username)) = ?', [strtolower($memberUsername)])
                ->first();

            if ($existing) {
                $existing->update(['status' => 'A', 'member_role' => $role]);
            } else {
                TrTeamMember::create([
                    'team_id' => $teamId,
                    'username' => $memberUsername,
                    'member_role' => $role,
                    'added_by' => $by,
                    'added_at' => $now,
                    'status' => 'A',
                ]);
            }
        }
    }

    public function store(Request $request)
    {
        abort_unless($this->canCreateTeam(), 403);

        $this->validateTeam($request);
        $this->assertCanJoinTeam($this->memberList($request, trim($request->captain)));

        $username = Auth::user()->username;
        $now = now();

        $auto = $this->nextAutonbr('TEAM', (int) $now->year, $now->format('m'), $username, 'Team');
        $teamId = 'TEAM' . substr((string) $now->year, 2) . $now->format('m') . sprintf('%04d', $auto['next']);

        $captain = trim($request->captain);
        $members = $this->memberList($request, $captain);

        DB::connection('pgsql5')->transaction(function () use ($request, $teamId, $username, $now, $members, $captain) {
            MsTeam::create([
                'team_id' => $teamId,
                'team_name' => $request->team_name,
                'team_description' => $request->team_description,
                'status' => 'A',
                'created_by' => $username,
                'created_at' => $now,
            ]);

            $this->syncMembers($teamId, $members, $captain, $username, $now);

            // Give the new Team the standard Kanban columns to start with —
            // mirrors the default Task-board statuses seeded per Project.
            foreach (MsProjectStatus::where('status', 'A')->whereIn('status_id', ['NOTSTARTED', 'INPROGRESS', 'DONE'])->pluck('status_id') as $statusId) {
                TrProjectStatusTeam::firstOrCreate(
                    ['status_id' => $statusId, 'team_id' => $teamId],
                    ['status' => 'A', 'created_by' => $username, 'created_at' => $now]
                );
            }

            // Default Task-board columns for the Team's own Kanban — unlike
            // the Project-lifecycle statuses above, these are the Team's own
            // rows from the start (ms_team_task_status is already a genuine
            // per-team table), fully editable/deletable like any status the
            // Team adds itself.
            foreach (\App\Models\MsProjectTaskStatus::DEFAULTS as [$id, $name, $color, $order]) {
                MsTeamTaskStatus::create([
                    'status_id' => $id,
                    'team_id' => $teamId,
                    'status_name' => $name,
                    'color' => $color,
                    'sort_order' => $order,
                    'status' => 'A',
                    'created_by' => $username,
                    'created_at' => $now,
                ]);
            }
        });

        PmActivityLogger::log('TEAM', $teamId, null, 'created', 'created the team',
            PmActivityLogger::diff([], [
                'captain' => PmActivityLogger::userNames([$captain]),
                'members' => PmActivityLogger::userNames($members),
            ], ['captain' => 'Captain', 'members' => 'Members']));

        return response()->json([
            'success' => true,
            'message' => 'Team created successfully',
            'team_id' => $teamId,
        ]);
    }

    public function edit(string $teamId)
    {
        $team = MsTeam::where('team_id', $teamId)->firstOrFail();
        abort_unless($this->canView() && $team->isAccessibleBy(Auth::user()), 403);

        $names = $team->memberUsers()->keyBy(fn ($u) => strtolower(trim($u->username)));

        return response()->json([
            'team_id' => $team->team_id,
            'team_name' => $team->team_name,
            'team_description' => $team->team_description,
            'captain_username' => $team->captain()?->username,
            'members' => $team->members()->pluck('username')->map(fn ($u) => [
                'username' => $u,
                'name' => $names->get(strtolower(trim($u)))->name ?? $u,
            ]),
            'can_manage' => $this->canManage($team),
        ]);
    }

    public function update(Request $request, string $teamId)
    {
        $team = MsTeam::where('team_id', $teamId)->firstOrFail();
        abort_unless($this->canManage($team), 403);

        $this->validateTeam($request);

        $username = Auth::user()->username;
        $now = now();
        $captain = trim($request->captain);
        $members = $this->memberList($request, $captain);
        $this->assertCanJoinTeam($members, $team->members()->pluck('username'));

        $snapshot = fn (MsTeam $t) => [
            'team_name' => $t->team_name,
            'team_description' => $t->team_description,
            'captain' => PmActivityLogger::userNames($t->members()->where('member_role', 'CAPTAIN')->pluck('username')),
            'members' => PmActivityLogger::userNames($t->members()->pluck('username')),
        ];
        $before = $snapshot($team);

        DB::connection('pgsql5')->transaction(function () use ($team, $request, $username, $now, $members, $captain) {
            $team->update([
                'team_name' => $request->team_name,
                'team_description' => $request->team_description,
                'updated_by' => $username,
                'updated_at' => $now,
            ]);

            $this->syncMembers($team->team_id, $members, $captain, $username, $now);
        });

        $changes = PmActivityLogger::diff($before, $snapshot($team->fresh()),
            ['team_name' => 'Name', 'team_description' => 'Description', 'captain' => 'Captain', 'members' => 'Members'], ['team_description']);
        if ($changes) {
            PmActivityLogger::log('TEAM', $team->team_id, null, 'updated', 'updated the team', $changes);
        }

        return response()->json(['success' => true, 'message' => 'Team updated successfully']);
    }

    public function destroy(string $teamId)
    {
        $team = MsTeam::where('team_id', $teamId)->firstOrFail();
        abort_unless($this->canManage($team), 403);

        $team->update([
            'status' => 'X',
            'updated_by' => Auth::user()->username,
            'updated_at' => now(),
        ]);

        PmActivityLogger::log('TEAM', $team->team_id, null, 'archived', 'archived the team');

        return response()->json(['success' => true, 'message' => 'Team archived successfully']);
    }
}
