<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\DepartmentHR;
use App\Models\Division;
use App\Models\MsCompany;
use App\Models\MsDepartment;
use App\Models\SysRole;
use App\Models\SysScreen;
use App\Models\SysUserRole;
use App\Models\User;
use App\Models\Userbusinessunit;
use App\Models\Usercpny;
use App\Models\UserDas;
use App\Models\Userdept;
use App\Models\Userdivision;
use App\Models\ViewUsersTalenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UsersController extends Controller
{
    /**
     * adminsby may only assign these RBAC roles to a user.
     */
    private const SBY_ALLOWED_ROLE_IDS = ['RECACCALLDEPT', 'RECACCESS', 'RECDIRACCESS'];

    private function isSbyContext(): bool
    {
        return request()->routeIs('users-sby*');
    }

    /**
     * Talenta Live (view_users_talenta) status_talenta keyed by employee_id (NPK) —
     * same pgsql2 connection as ms_user, so this is matched in PHP rather than a
     * cross-database join. Used to show each ms_user row's current Talenta
     * employment status (e.g. Resigned) without touching ms_user.status itself.
     */
    private function talentaStatusByNpk()
    {
        return ViewUsersTalenta::query()
            ->whereNotNull('employee_id')
            ->where('employee_id', '!=', '')
            ->get(['employee_id', 'status_talenta'])
            ->keyBy('employee_id');
    }

    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $company = MsCompany::select(['cpny_id', 'cpny_name', 'group_cpny_id'])->where('status', 'A')->get();

        // Add/Edit modal's Access Scope department list: SBY users are managed against
        // hr_ms_department (scoped by group_cpny_id), not the shared ms_department master.
        $department = $this->isSbyContext()
            ? DepartmentHR::select(['department_id', 'department_name'])
                ->where('status', 'A')
                ->where('group_cpny_id', 'SBY')
                ->get()
            : MsDepartment::select(['department_id', 'department_name'])->where('status', 'A')->get();

        // Scoped lists for the Filter Company / Filter Department dropdowns only
        // (the Access Scope selects inside the Add/Edit modal keep the full, unscoped lists above).
        $filterGroupCpnyId = $this->isSbyContext() ? 'SBY' : 'JKT';

        $filterCompanies = MsCompany::select(['cpny_id', 'cpny_name'])
            ->where('status', 'A')
            ->where('group_cpny_id', $filterGroupCpnyId)
            ->orderBy('cpny_id')
            ->get();

        $filterDepartmentIds = User::where('group_cpny_id', $filterGroupCpnyId)
            ->whereNotNull('department_id')
            ->where('department_id', '!=', '')
            ->pluck('department_id')
            ->flatMap(fn ($csv) => explode(',', $csv))
            ->map(fn ($id) => trim($id))
            ->filter()
            ->unique();

        $filterDepartments = MsDepartment::select(['department_id', 'department_name'])
            ->where('status', 'A')
            ->whereIn('department_id', $filterDepartmentIds)
            ->orderBy('department_id')
            ->get();

        // $businessUnits = BusinessUnit::select('business_unit_id')->where('status', 'A')->get();
        $businessUnits = BusinessUnit::select(['business_unit_id', 'business_unit_name'])
            ->where('status', 'A')
            ->distinct()
            ->get();

        $divisions = Division::select(['division_id', 'division_name', 'group_cpny_id'])
            ->where('status', 'A')
            ->orderBy('division_name')
            ->get();

        $roles = SysRole::where('status', 'A')
            ->when($this->isSbyContext(), fn ($q) => $q->whereIn('role_id', self::SBY_ALLOWED_ROLE_IDS))
            ->orderBy('role_id')
            ->get();

        $screens = SysScreen::query()
            ->where('status', 'A')
            ->where('application_id', 'DASHBOARD')
            ->whereIn('screen_id', array_keys(MultiDashboardController::DASHBOARD_COMPONENTS))
            ->orderBy('screen_name')

            ->get([
                'screen_id',
                'screen_name',
            ]);

        return view(
            'pages.users.users',
            compact(
                'company',
                'department',
                'filterCompanies',
                'filterDepartments',
                'businessUnits',
                'divisions',
                'roles',
                'screens'
            )
        );
    }

    public function json()
    {
        $users = User::select([
            'id',
            'name',
            'username',
            'email',
            'cpny_id',
            'department_id',
            'business_unit_id',
            'division_id',
            'jabatan',
            'npk',
            'homepage',
            'status',
        ])
            ->where('status', 'A')
            ->where('group_cpny_id', $this->isSbyContext() ? 'SBY' : 'JKT')
            ->orderByDesc('id')
            ->get();

        $talentaByNpk = $this->talentaStatusByNpk();

        $users->each(function ($u) use ($talentaByNpk) {
            $u->talenta_status = $u->npk ? ($talentaByNpk->get($u->npk)->status_talenta ?? null) : null;
        });

        return response()->json(['data' => $users]);
    }

    public function inactiveJson()
    {
        $users = User::select([
            'id',
            'name',
            'username',
            'email',
            'cpny_id',
            'department_id',
            'business_unit_id',
            'division_id',
            'jabatan',
            'npk',
            'homepage',
            'status',
        ])
            ->where('status', '!=', 'A')
            ->where('group_cpny_id', $this->isSbyContext() ? 'SBY' : 'JKT')
            ->orderByDesc('id')
            ->get();

        $talentaByNpk = $this->talentaStatusByNpk();
        $users->each(function ($u) use ($talentaByNpk) {
            $u->talenta_status = $u->npk ? ($talentaByNpk->get($u->npk)->status_talenta ?? null) : null;
        });

        return response()->json(['data' => $users]);
    }

    /**
     * "Setup User" tab: three clean-up lists over active users — username still equal to the
     * NPK, email still a @gmail.com address, and origin company/department still empty
     * (with the Talenta-derived suggestion when the NPK matches a Talenta row).
     */
    public function setupJson()
    {
        $users = User::select(['id', 'name', 'username', 'email', 'npk', 'cpny_id', 'origin_cpny_id', 'origin_department_id', 'status'])
            ->where('status', 'A')
            ->where('group_cpny_id', $this->isSbyContext() ? 'SBY' : 'JKT')
            ->orderBy('name')
            ->get();

        $strip = fn ($v) => ltrim(strtolower(trim((string) $v)), '0');

        // Username is still an NPK-style number: equals the NPK, or is digits only.
        // Suggested replacement = first name + last name, lowercase, letters/digits only.
        $suggest = function ($name) {
            $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
            $pick = count($words) > 1 ? [$words[0], end($words)] : $words;

            return strtolower(preg_replace('/[^a-z0-9]/i', '', implode('', $pick)));
        };
        $npk = $users->filter(fn ($u) => preg_match('/^\d+$/', trim((string) $u->username))
            || (trim((string) $u->npk) !== '' && $strip($u->username) === $strip($u->npk)))
            ->map(function ($u) use ($suggest) {
                $s = $suggest($u->name);

                return $u->toArray() + [
                    'suggested_username' => $s,
                    'suggested_taken' => $s !== '' && User::where('username', $s)->where('id', '!=', $u->id)->exists(),
                ];
            })->values();

        $gmail = $users->filter(fn ($u) => (bool) preg_match('/@(gmail|googlemail)\.com\s*$/i', (string) $u->email))->values();

        $overview = collect(app(UserDataSyncController::class)->buildOverview()['rows'])->keyBy('id');
        // listed when: NPK empty (look it up by name), origin empty, or origin differs from the Talenta record (matched by NPK or name)
        $origin = $users->map(function ($u) use ($overview) {
            $o = $overview->get($u->id);
            $fill = $this->originFill($u, $o);

            return $u->toArray() + [
                'talenta' => $o['talenta'] ?? null,
                'talenta_via' => $o['via'] ?? null,
                'fill_npk' => $fill['npk'] ?? null,
                'fill_cpny' => $fill['origin_cpny_id'] ?? null,
                'fill_dept' => $fill['origin_department_id'] ?? null,
                'can_sync' => (bool) $fill,
                'npk_empty' => trim((string) $u->npk) === '',
            ];
        })->filter(fn ($r) => $r['npk_empty']
            || trim((string) $r['origin_cpny_id']) === '' || trim((string) $r['origin_department_id']) === ''
            || $r['can_sync'])->values();

        return response()->json(['npk' => $npk, 'gmail' => $gmail, 'origin' => $origin]);
    }

    /**
     * What Sync would write for one account, from its Talenta match (by NPK or by name):
     * the NPK only when empty (and not held by another account), origin company/department
     * when empty or different from Talenta. The admin confirms each row in the modal first.
     */
    private function originFill($u, ?array $o): array
    {
        $s = $o['suggested'] ?? null;
        if (!$s) {
            return [];
        }
        $fill = [];
        $newNpk = trim((string) ($s['npk'] ?? ''));
        if (trim((string) $u->npk) === '' && $newNpk !== ''
            && !User::where('npk', $newNpk)->where('id', '!=', $u->id)->exists()) {
            $fill['npk'] = $newNpk;
        }
        foreach (['origin_cpny_id', 'origin_department_id'] as $f) {
            if (!empty($s[$f]) && trim((string) $u->{$f}) !== $s[$f]) {
                $fill[$f] = $s[$f];
            }
        }

        return $fill;
    }

    /** Apply the Talenta values (see originFill) to the chosen accounts. */
    public function setupSyncOrigin(Request $request)
    {
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);

        $overview = collect(app(UserDataSyncController::class)->buildOverview()['rows'])->keyBy('id');
        $me = Auth::user()->username ?? 'system';
        $done = 0;

        foreach (User::whereIn('id', $request->ids)->get() as $u) {
            $fill = $this->originFill($u, $overview->get($u->id));
            if ($fill) {
                $u->update($fill + ['updated_by' => $me]);
                ++$done;
            }
        }

        return response()->json(['message' => "{$done} account(s) updated from Talenta.", 'count' => $done]);
    }

    public function duplicatesJson()
    {
        $emailKeys = User::query()
            ->select(DB::raw('LOWER(TRIM(email)) as key_val'))
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->groupBy(DB::raw('LOWER(TRIM(email))'))
            ->havingRaw('COUNT(*) > 1')
            ->pluck('key_val');

        $usernameKeys = User::query()
            ->select(DB::raw('LOWER(TRIM(username)) as key_val'))
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->groupBy(DB::raw('LOWER(TRIM(username))'))
            ->havingRaw('COUNT(*) > 1')
            ->pluck('key_val');

        $npkKeys = User::query()
            ->select('npk')
            ->whereNotNull('npk')
            ->where('npk', '!=', '')
            ->groupBy('npk')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('npk');

        if ($emailKeys->isEmpty() && $usernameKeys->isEmpty() && $npkKeys->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $users = User::query()
            ->select([
                'id',
                'name',
                'username',
                'email',
                'npk',
                'cpny_id',
                'department_id',
                'business_unit_id',
                'jabatan',
                'status',
                'created_at',
            ])
            ->where(function ($q) use ($emailKeys, $usernameKeys, $npkKeys) {
                if ($emailKeys->isNotEmpty()) {
                    $q->orWhereIn(DB::raw('LOWER(TRIM(email))'), $emailKeys);
                }
                if ($usernameKeys->isNotEmpty()) {
                    $q->orWhereIn(DB::raw('LOWER(TRIM(username))'), $usernameKeys);
                }
                if ($npkKeys->isNotEmpty()) {
                    $q->orWhereIn('npk', $npkKeys);
                }
            })
            ->where('group_cpny_id', $this->isSbyContext() ? 'SBY' : 'JKT')
            ->orderByRaw('LOWER(TRIM(email)) ASC NULLS LAST, LOWER(TRIM(username)) ASC NULLS LAST')
            ->get();

        $talentaByNpk = $this->talentaStatusByNpk();

        $users = $users->map(function ($u) use ($emailKeys, $usernameKeys, $npkKeys, $talentaByNpk) {
            $u->talenta_status = $u->npk ? ($talentaByNpk->get($u->npk)->status_talenta ?? null) : null;
            $emailKey = $u->email ? mb_strtolower(trim($u->email)) : null;
            $usernameKey = $u->username ? mb_strtolower(trim($u->username)) : null;

            $reasons = [];
            if ($emailKey && $emailKeys->contains($emailKey)) {
                $reasons[] = 'Email';
            }
            if ($usernameKey && $usernameKeys->contains($usernameKey)) {
                $reasons[] = 'Username';
            }
            if ($u->npk && $npkKeys->contains($u->npk)) {
                $reasons[] = 'NPK';
            }

            $u->duplicate_reason = implode(', ', $reasons);
            $u->group_key = $emailKey ?: ($usernameKey ?: $u->npk);

            return $u;
        });

        return response()->json(['data' => $users->values()]);
    }

    public function store(Request $request)
    {
        $isSby = $this->isSbyContext();

        $request->validate([
            'name' => 'required',
            'email' => 'required',
            'group_cpny_id' => 'nullable|string',
            'cpny_id' => 'required|array',
            'department_id' => 'nullable|array',
            'division_id' => 'nullable|array',
            'business_unit_id' => 'nullable|array',
            'homepage' => 'nullable|string',
            'jabatan' => 'required',
            'role' => 'required|array',
            'role_ids' => 'nullable|array',
            'origin_cpny_id' => 'nullable|string',
            'origin_department_id' => 'nullable|string',
        ]);
        DB::beginTransaction();
        try {
            $loginUser = Auth::user();

            $groupCpnyId = $isSby ? 'SBY' : $request->group_cpny_id;

            $companyIdsString = implode(',', $request->cpny_id);
            $deptIdsString = implode(',', $request->department_id ?? []);
            $businessUnitIdsString = implode(',', $request->business_unit_id ?? []);
            $divisionIdsString = implode(',', $request->division_id ?? []);
            $roles = $isSby ? array_values(array_intersect($request->role, ['user', 'adminsby'])) : $request->role;
            $roleString = implode(',', $roles);

            $email = $request->email;
            $username = $request->filled('username')
                ? trim($request->username)
                : explode('@', $email)[0];

            $password = Hash::make('pakuwon1234#');

            $user = User::create([
                'name' => strtoupper($request->name),
                'email' => $email,
                'username' => $username,
                'cpny_id' => $companyIdsString,
                'group_cpny_id' => $groupCpnyId,
                'department_id' => $deptIdsString,
                'division_id' => $divisionIdsString,
                'business_unit_id' => $businessUnitIdsString,
                'homepage' => $request->homepage,
                'jabatan' => $request->jabatan,
                'password' => $password,
                'user_role' => $roleString, // user/admin (level UI)
                'notification_email' => $email,
                'npk' => $request->npk,
                'origin_cpny_id' => $request->origin_cpny_id,
                'origin_department_id' => $request->origin_department_id,
                'created_by' => $loginUser->username,
                'status' => 'A',
            ]);

            // USERCPNY
            foreach ($request->cpny_id as $cpny) {
                Usercpny::create([
                    'username' => $username,
                    'cpny_id' => $cpny,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            // USERDEPT
            foreach ($request->department_id ?? [] as $dept) {
                Userdept::create([
                    'username' => $username,
                    'department_id' => $dept,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            // USERDIVISION
            foreach ($request->division_id ?? [] as $div) {
                Userdivision::create([
                    'username' => $username,
                    'division_id' => $div,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            // USERBUSINESSUNIT (dengan cpny_id)
            $buIds = $request->business_unit_id ?? [];

            // ambil mapping cpny_id per business_unit_id (1 query)
            $buCpnyMap = BusinessUnit::query()
                ->whereIn('business_unit_id', $buIds)
                ->pluck('cpny_id', 'business_unit_id'); // [business_unit_id => cpny_id]

            // insert rows
            foreach ($buIds as $bu) {
                $cpnyIdForBu = $buCpnyMap[$bu] ?? null; // kalau tidak ketemu, null

                Userbusinessunit::create([
                    'username' => $username,
                    'cpny_id' => $cpnyIdForBu,
                    'business_unit_id' => $bu,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            // ✅ SYS_USER_ROLE – simpan roles RBAC
            $roleIds = $isSby
                ? array_values(array_intersect($request->role_ids ?? [], self::SBY_ALLOWED_ROLE_IDS))
                : ($request->role_ids ?? []);

            foreach ($roleIds as $roleId) {
                SysUserRole::create([
                    'username' => $username,
                    'role_id' => $roleId,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            DB::commit();

            return response()->json(['success' => true, 'user' => $user]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Gagal menyimpan user', 'message' => $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);

        if ($this->isSbyContext() && $user->group_cpny_id !== 'SBY') {
            abort(403);
        }

        // ambil semua role user ini dari sys_user_role
        $userRoles = SysUserRole::where('username', $user->username)
            ->where('status', 'A')
            ->pluck('role_id')
            ->toArray();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'npk' => $user->npk,
            'jabatan' => $user->jabatan,
            'role' => array_values(array_filter(explode(',', $user->user_role ?? ''), fn ($v) => $v !== '')),
            'homepage' => $user->homepage,
            'cpny_id' => array_values(array_filter(explode(',', $user->cpny_id ?? ''), fn ($v) => $v !== '')),
            'group_cpny_id' => $user->group_cpny_id,
            'origin_cpny_id' => $user->origin_cpny_id,
            'origin_department_id' => $user->origin_department_id,
            'department_id' => array_values(array_filter(explode(',', $user->department_id ?? ''), fn ($v) => $v !== '')),
            'division_id' => array_values(array_filter(explode(',', (string) ($user->division_id ?? '')), fn ($v) => $v !== '')),
            'business_unit_id' => array_values(array_filter(explode(',', $user->business_unit_id ?? ''), fn ($v) => $v !== '')),
            'role_ids' => $userRoles,
        ]);
    }

    public function update(Request $request, $id)
    {
        $isSby = $this->isSbyContext();

        $request->validate([
            'name' => 'required',
            'email' => 'required',
            'group_cpny_id' => 'nullable|string',
            'cpny_id' => 'required|array',
            'department_id' => 'nullable|array',
            'division_id' => 'nullable|array',
            'business_unit_id' => 'nullable|array',
            'homepage' => 'nullable|string',
            'jabatan' => 'required',
            'role' => 'required|array',
            'role_ids' => 'nullable|array',
            'origin_cpny_id' => 'nullable|string',
            'origin_department_id' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $loginUser = Auth::user();

            $user = User::findOrFail($id);

            if ($isSby && $user->group_cpny_id !== 'SBY') {
                abort(403);
            }

            $groupCpnyId = $isSby ? 'SBY' : $request->group_cpny_id;

            $oldUsername = $user->username;
            $newUsername = $request->filled('username')
                ? trim($request->username)
                : $oldUsername;

            $companyIdsString = implode(',', $request->cpny_id);
            $deptIdsString = implode(',', $request->department_id ?? []);
            $divisionIdsString = implode(',', $request->division_id ?? []);
            $businessUnitIdsString = implode(',', $request->business_unit_id ?? []);
            $roles = $isSby ? array_values(array_intersect($request->role, ['user', 'adminsby'])) : $request->role;
            $roleString = implode(',', $roles);

            $updateData = [
                'name' => strtoupper($request->name),
                'email' => $request->email,
                'cpny_id' => $companyIdsString,
                'group_cpny_id' => $groupCpnyId,
                'department_id' => $deptIdsString,
                'division_id' => $divisionIdsString,
                'business_unit_id' => $businessUnitIdsString,
                'homepage' => $request->homepage,
                'user_role' => $roleString,
                'npk' => $request->npk,
                'jabatan' => $request->jabatan,
                'origin_cpny_id' => $request->origin_cpny_id,
                'origin_department_id' => $request->origin_department_id,
                'updated_by' => $loginUser->username,
            ];

            if (config('app.name') === 'Pakuwon System') {
                $updateData['notification_email'] = $request->email;
            }

            if ($newUsername !== $oldUsername) {
                $updateData['username'] = $newUsername;
                // Cascade username ke tabel terkait sebelum delete/insert
                SysUserRole::where('username', $oldUsername)->update(['username' => $newUsername]);
            }

            $user->update($updateData);

            // DELETE OLD ACCESS (company / dept)
            Usercpny::where('username', $oldUsername)->delete();
            Userdept::where('username', $oldUsername)->delete();
            Userdivision::where('username', $oldUsername)->delete();
            Userbusinessunit::where('username', $oldUsername)->delete();

            foreach ($request->cpny_id as $cpny) {
                Usercpny::create([
                    'username' => $newUsername,
                    'cpny_id' => $cpny,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            foreach ($request->department_id ?? [] as $dept) {
                Userdept::create([
                    'username' => $newUsername,
                    'department_id' => $dept,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            foreach ($request->division_id ?? [] as $div) {
                Userdivision::create([
                    'username' => $newUsername,
                    'division_id' => $div,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            $buIds = $request->business_unit_id ?? [];
            $buCpnyMap = BusinessUnit::query()
                ->whereIn('business_unit_id', $buIds)
                ->pluck('cpny_id', 'business_unit_id');

            foreach ($buIds as $bu) {
                $cpnyIdForBu = $buCpnyMap[$bu] ?? null;

                Userbusinessunit::create([
                    'username' => $newUsername,
                    'cpny_id' => $cpnyIdForBu,
                    'business_unit_id' => $bu,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            // ✅ RESET + INSERT ULANG SYS_USER_ROLE
            SysUserRole::where('username', $newUsername)->delete();

            $roleIds = $isSby
                ? array_values(array_intersect($request->role_ids ?? [], self::SBY_ALLOWED_ROLE_IDS))
                : ($request->role_ids ?? []);

            foreach ($roleIds as $roleId) {
                SysUserRole::create([
                    'username' => $newUsername,
                    'role_id' => $roleId,
                    'status' => 'A',
                    'created_by' => $loginUser->username,
                ]);
            }

            DB::commit();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Gagal update user', 'message' => $e->getMessage()], 500);
        }
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        $user->update(['status' => request('status')]);

        return response()->json(['message' => 'Status updated']);
    }

    /**
     * Bulk-deactivate ms_user rows selected via the Users List checkboxes (e.g. the
     * set of rows Talenta Status flags as Resigned) — same effect as toggleStatus()'s
     * switch, just applied to many ids in one request instead of one at a time.
     */
    public function bulkDeactivate(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $count = User::whereIn('id', $request->ids)
            ->update([
                'status' => 'X',
                'updated_by' => Auth::user()->username ?? 'system',
            ]);

        return response()->json(['success' => true, 'count' => $count]);
    }

    public function updateDarkmode(Request $request)
    {
        $request->validate([
            'is_darkmode' => ['required', 'boolean'],
        ]);

        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $authUser->update(['is_darkmode' => $request->boolean('is_darkmode')]);

        return response()->json([
            'message' => 'Theme preference updated',
            'is_darkmode' => $authUser->is_darkmode,
        ]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'New password must be different from your current password',
        ]);

        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if (!Hash::check($request->current_password, $authUser->password)) {
            return response()->json(['message' => 'Current password does not match'], 422);
        }

        DB::beginTransaction();
        try {
            $newHash = Hash::make($request->password);

            // 1) update password di sistem utama (pgsql2 ms_user)
            $authUser->password = $newHash;
            $authUser->updated_by = $authUser->username ?? $authUser->name ?? 'system';
            $authUser->updated_at = now();
            $authUser->save();

            // 2) update password di DAS (mysql2 users)
            //    prioritas match by email, fallback by username
            $das = UserDas::query()
                ->where('username', $authUser->username)
                ->first();

            if (!$das && !empty($authUser->username)) {
                $das = UserDas::query()
                    ->where('username', $authUser->username)
                    ->first();
            }

            // DAS sync is optional: some users (e.g. group_cpny_id SBY) have no DAS account
            if ($das) {
                $das->password = $newHash;
                $das->save();
            }

            DB::commit();

            return response()->json(['message' => 'Password updated successfully']);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal update password (sinkronisasi ke DAS gagal).',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updatePassword_xxx(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($request->current_password, auth()->user()->password)) {
            return response()->json(['message' => 'Current password does not match'], 422);
        }

        $user = auth()->user();
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['message' => 'Password updated successfully']);
    }

    /**
     * 🔑 Login as user yang dipilih.
     */
    public function impersonate($id)
    {
        $currentUser = Auth::user();
        $currentRoles = array_map('trim', explode(',', $currentUser->user_role ?? ''));
        $isAdmin = in_array('admin', $currentRoles, true);
        $isAdminSby = in_array('adminsby', $currentRoles, true);

        if (!$currentUser || (!$isAdmin && !$isAdminSby)) {
            abort(403, 'Unauthorized');
        }

        if (session()->has('impersonate_original_username')) {
            abort(403, 'Already impersonating a user. Return to your account first.');
        }

        $targetUser = User::findOrFail($id);

        // adminsby may only impersonate SBY-scoped users, via the /users-sby route
        if (!$isAdmin && (!$this->isSbyContext() || $targetUser->group_cpny_id !== 'SBY')) {
            abort(403, 'Unauthorized');
        }

        session(['impersonate_original_username' => $currentUser->username]);

        Auth::login($targetUser);

        Log::info('User impersonation started', [
            'admin_id' => $currentUser->id,
            'admin' => $currentUser->username,
            'target_id' => $targetUser->id,
            'target' => $targetUser->username,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Now logged in as '.$targetUser->username,
            'redirect' => route('dashboard'),
        ]);
    }

    /**
     * 🔙 Kembali ke akun admin setelah Login As.
     */
    public function stopImpersonate()
    {
        $originalUsername = session('impersonate_original_username');

        if (!$originalUsername) {
            abort(403, 'Not currently impersonating a user.');
        }

        $impersonatedUser = Auth::user();
        $originalUser = User::where('username', $originalUsername)->firstOrFail();

        session()->forget('impersonate_original_username');

        Auth::login($originalUser);

        Log::info('User impersonation ended', [
            'admin_id' => $originalUser->id,
            'admin' => $originalUser->username,
            'target_id' => $impersonatedUser?->id,
            'target' => $impersonatedUser?->username,
        ]);

        return redirect()->route('dashboard')->with('success', 'Returned to your account.');
    }

    /**
     * 🔁 Reset password user ke default: pakuwon1234#.
     */
    public function resetPassword($id)
    {
        $currentUser = Auth::user();

        // Hanya admin yang boleh reset password
        if (!$currentUser || !in_array('admin', array_map('trim', explode(',', $currentUser->user_role ?? '')), true)) {
            abort(403, 'Unauthorized');
        }

        $user = User::findOrFail($id);
        $user->password = Hash::make('pakuwon1234#');
        $user->updated_by = $currentUser->username;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil di-reset ke default.',
        ]);
    }

    /**
     * 🗑️ Hard delete: permanently remove a user and its related access rows.
     */
    public function destroy($id)
    {
        $currentUser = Auth::user();

        if (!$currentUser || !in_array('admin', array_map('trim', explode(',', $currentUser->user_role ?? '')), true)) {
            abort(403, 'Unauthorized');
        }

        $user = User::findOrFail($id);

        if ($user->id === $currentUser->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        DB::beginTransaction();
        try {
            $username = $user->username;

            Usercpny::where('username', $username)->delete();
            Userdept::where('username', $username)->delete();
            Userdivision::where('username', $username)->delete();
            Userbusinessunit::where('username', $username)->delete();
            SysUserRole::where('username', $username)->delete();

            $user->delete();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'User permanently deleted.']);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal menghapus user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
