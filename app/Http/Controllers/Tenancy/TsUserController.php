<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TsUserController extends Controller
{
    /** ms_user.origin_cpny_id => tenancy site (mssite.siteid), from the Purchasing ms_site.tenancy_site_id link. */
    private function originSite(string $origin): ?string
    {
        foreach (\App\Support\TenantRelationScope::siteCompany() as $site => $cpnies) {
            if (in_array($origin, $cpnies, true)) {
                return $site;
            }
        }

        return null;
    }

    public function json()
    {
        $users = TsUser::select(['id', 'name', 'companyname', 'email', 'username', 'usertype', 'siteid', 'departmentid', 'status', 'is_admin'])
            ->orderByDesc('id')
            ->get();

        $sitesByUser = DB::connection('mysql5')->table('msusersite')
            ->where('status', 'A')
            ->orderBy('id')
            ->get(['username', 'siteid'])
            ->groupBy('username')
            ->map(fn ($rows) => $rows->pluck('siteid')->values());

        $users->each(function ($u) use ($sitesByUser) {
            $list = $u->usertype === 'SUPERADMIN' ? ($sitesByUser[$u->username] ?? collect()) : collect();
            if ($u->siteid) $list = collect([$u->siteid])->merge($list->reject(fn ($s) => $s === $u->siteid));
            $u->setAttribute('sites', $list->values());
        });

        return response()->json(['data' => $users]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:100',
            'companyname'  => 'nullable|string|max:100',
            'phone'        => 'nullable|string|max:50',
            'email'        => 'required|email|max:50|unique:mysql5.user,email',
            'username'     => 'required|string|max:50|unique:mysql5.user,username',
            'password'     => 'required|string|min:6',
            'usertype'     => 'required|string|max:50',
            'siteid'       => 'nullable|string|max:5|exists:mysql5.mssite,siteid',
            'siteids'      => 'nullable|array',
            'siteids.*'    => 'string|max:5|exists:mysql5.mssite,siteid',
            'departmentid' => 'nullable|string|max:50',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $siteIds = $this->resolveSiteIds($request);

            $user = TsUser::create([
                'name'                => $request->name,
                'companyname'         => $request->companyname,
                'phone'               => $request->phone,
                'email'               => $request->email,
                'username'            => $request->username,
                'password'            => Hash::make($request->password),
                'is_admin'            => $this->isAdminValue($request),
                'usertype'            => $request->usertype,
                'siteid'              => $siteIds[0] ?? null,
                'departmentid'        => $request->departmentid,
                'status'              => 'A',
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => now(),
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ]);

            $this->syncUserSites($user->username, $siteIds, $loginUser->username ?? 'system', $request->usertype === 'SUPERADMIN');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true, 'user' => $user]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal menyimpan user',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function edit($id)
    {
        $user = TsUser::findOrFail($id);

        return response()->json([
            'id'           => $user->id,
            'name'         => $user->name,
            'companyname'  => $user->companyname,
            'phone'        => $user->phone,
            'email'        => $user->email,
            'username'     => $user->username,
            'usertype'     => $user->usertype,
            'siteid'       => $user->siteid,
            'siteids'      => $user->usertype === 'SUPERADMIN'
                ? collect([$user->siteid])->filter()->merge(DB::connection('mysql5')->table('msusersite')->where('username', $user->username)->where('status', 'A')->orderBy('id')->pluck('siteid'))->unique()->values()
                : [],
            'departmentid' => $user->departmentid,
            'is_admin'     => (int) $user->is_admin,
            'status'       => $user->status,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = TsUser::findOrFail($id);

        $request->validate([
            'name'         => 'required|string|max:100',
            'companyname'  => 'nullable|string|max:100',
            'phone'        => 'nullable|string|max:50',
            'email'        => ['required', 'email', 'max:50', Rule::unique('mysql5.user', 'email')->ignore($user->id)],
            'username'     => ['required', 'string', 'max:50', Rule::unique('mysql5.user', 'username')->ignore($user->id)],
            'password'     => 'nullable|string|min:6',
            'usertype'     => 'required|string|max:50',
            'siteid'       => 'nullable|string|max:5|exists:mysql5.mssite,siteid',
            'siteids'      => 'nullable|array',
            'siteids.*'    => 'string|max:5|exists:mysql5.mssite,siteid',
            'departmentid' => 'nullable|string|max:50',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $siteIds = $this->resolveSiteIds($request);
            $oldUsername = $user->username;

            $data = [
                'name'                => $request->name,
                'companyname'         => $request->companyname,
                'phone'               => $request->phone,
                'email'               => $request->email,
                'username'            => $request->username,
                'usertype'            => $request->usertype,
                'is_admin'            => $this->isAdminValue($request, (int) $user->is_admin),
                'siteid'              => $siteIds[0] ?? null,
                'departmentid'        => $request->departmentid,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            if ($oldUsername !== $request->username) {
                DB::connection('mysql5')->table('msusersite')->where('username', $oldUsername)->update(['username' => $request->username]);
            }
            $this->syncUserSites($request->username, $siteIds, $loginUser->username ?? 'system', $request->usertype === 'SUPERADMIN');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update user',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        $user = TsUser::findOrFail($id);
        $newStatus = request()->validate(['status' => 'required|in:A,X'])['status'];

        $user->update([
            'status'              => $newStatus,
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Status updated']);
    }

    /**
     * user.is_admin: SUPERADMIN 3, TENANT 0; Tenant Relation / Fit Out 2 when "Is Admin" is ticked (sees every
     * document of the site in WPS), else 1; USER keeps 4 (checker) if it has it.
     */
    private function isAdminValue(Request $request, int $current = 0): int
    {
        return match ($request->usertype) {
            'SUPERADMIN' => 3,
            'TENANTRELATION', 'FITOUT' => $request->boolean('admin_flag') ? 2 : 1,
            'TENANT' => 0,
            default => $current === 4 ? 4 : 1,
        };
    }

    /**
     * SUPERADMIN may hold several sites (siteids[]); every other type keeps exactly one (siteid).
     * The first id becomes the user's primary/default site (user.siteid).
     */
    private function resolveSiteIds(Request $request): array
    {
        if ($request->usertype === 'SUPERADMIN') {
            $ids = array_values(array_unique(array_filter((array) $request->input('siteids', []))));
            if (! $ids && $request->filled('siteid')) $ids = [$request->siteid];
            return $ids;
        }

        return $request->filled('siteid') ? [$request->siteid] : [];
    }

    /**
     * Keeps legacy msusersite (username x site) in step with the user's sites.
     * Non-superadmins only get their rows rewritten when their single site actually changed,
     * so legacy multi-site rows of other types are never collapsed by an unrelated edit.
     */
    private function syncUserSites(string $username, array $siteIds, string $by, bool $multi = true): void
    {
        $db = DB::connection('mysql5');
        $existing = $db->table('msusersite')->where('username', $username)->where('status', 'A')->pluck('siteid')->all();

        if (! $siteIds) return;

        if (! $multi) {
            // single-site types: leave untouched unless the site really changed
            if (in_array($siteIds[0], $existing, true)) return;
            $db->table('msusersite')->where('username', $username)->delete();
            $existing = [];
        } else {
            $toRemove = array_diff($existing, $siteIds);
            if ($toRemove) {
                $db->table('msusersite')->where('username', $username)->whereIn('siteid', $toRemove)->delete();
            }
        }

        $names = $db->table('mssite')->whereIn('siteid', $siteIds)->pluck('sitename', 'siteid');
        foreach (array_diff($siteIds, $existing) as $sid) {
            $db->table('msusersite')->insert([
                'username'            => $username,
                'siteid'              => $sid,
                'sitename'            => $names[$sid] ?? null,
                'status'              => 'A',
                'created_user'        => $by,
                'created_datetime'    => now(),
                'lastupdate_user'     => $by,
                'lastupdate_datetime' => now(),
            ]);
        }
    }

    /** Only holders of the ACCESSTS role can open Tenancy Support, so only they may be copied. */
    private function accessTsUsernames()
    {
        return DB::connection('pgsql2')->table('sys_user_role')
            ->where('role_id', 'ACCESSTS')->where('status', 'A')
            ->select('username');
    }

    /**
     * Narrow a ms_user query to who may be copied as this type:
     *  - TENANTRELATION: users of the department TENANTRELATION itself (not the per-building "... TR" ones)
     *  - FITOUT: users of any department in the FITOUT group (FIT OUT, FIT OUT CIVIL / HVAC / MEP)
     *  - SUPERADMIN: holders of ACCESSTS
     *  - USER: any active ms_user
     * A department counts from ms_user.department_id or ms_user_dept.
     */
    private function limitCopyScope($query, ?string $usertype)
    {
        if (in_array($usertype, ['TENANTRELATION', 'FITOUT'], true)) {
            $depts = $usertype === 'TENANTRELATION'
                ? ['TENANTRELATION']
                : DB::connection('pgsql2')->table('ms_department')->where('department_fin_id', 'FITOUT')->where('status', 'A')->select('department_id');

            return $query->where(fn ($w) => $w
                ->whereIn('department_id', $depts)
                ->orWhereIn('username', DB::connection('pgsql2')->table('ms_user_dept')
                    ->where('status', 'A')->whereNull('deleted_at')->whereIn('department_id', $depts)->select('username')));
        }

        return $usertype === 'USER' ? $query : $query->whereIn('username', $this->accessTsUsernames());
    }

    /**
     * Active ms_user (pgsql2, the people who log in to this app) that have no tenancy user yet.
     * Matched by username, case-insensitive. Optional ?q= searches name/username/email.
     */
    public function msUsers(Request $request)
    {
        $taken = TsUser::pluck('username')->map(fn ($u) => mb_strtolower(trim($u)))->flip();
        $takenEmails = TsUser::pluck('email')->map(fn ($e) => mb_strtolower(trim($e)))->flip();

        $q = trim((string) $request->query('q', ''));
        $rows = DB::connection('pgsql2')->table('ms_user')
            ->where('status', 'A')
            ->whereNotNull('username')->where('username', '<>', '')
            ->tap(fn ($query) => $this->limitCopyScope($query, $request->query('usertype')))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $query->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(username) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like]));
            })
            ->orderBy('name')
            ->get(['username', 'name', 'email', 'phonenumber']);

        $data = $rows
            ->reject(fn ($r) => $taken->has(mb_strtolower(trim($r->username))))
            ->map(function ($r) use ($takenEmails) {
                $email = trim((string) $r->email);
                $problem = null;
                if ($email === '') $problem = 'No email';
                elseif (mb_strlen($email) > 50 || mb_strlen($r->username) > 50) $problem = 'Email/username too long';
                elseif ($takenEmails->has(mb_strtolower($email))) $problem = 'Email already used by another tenancy user';
                return [
                    'username' => $r->username,
                    'name'     => $r->name,
                    'email'    => $email,
                    'problem'  => $problem,
                ];
            })
            ->values();

        return response()->json(['data' => $data]);
    }

    /**
     * One-way copy ms_user -> tenancy user, by username. Never deletes, never writes back.
     * Existing tenancy rows are skipped (admin owns them). New rows get:
     *  - chosen usertype, random unusable password
     *  - site + company from ms_user.origin_cpny_id (ms_site.tenancy_site_id); SUPERADMIN gets every site
     *  - NO department: always left for an admin, and reported back in `needs`.
     */
    public function copyFromMsUser(Request $request)
    {
        $request->validate([
            'usernames'   => 'required|array|min:1|max:500',
            'usernames.*' => 'string|max:50',
            'usertype'    => 'required|in:SUPERADMIN,TENANTRELATION,USER,FITOUT', // TENANT is managed in tenancy, not copied. Non-USER types need ACCESSTS.
        ]);

        $by = Auth::user()->username ?? 'system';
        $created = [];
        $skipped = [];
        $needs   = [];

        $allSites     = DB::connection('mysql5')->table('mssite')->where('status', 'A')->orderBy('siteid')->pluck('siteid')->all();
        $companyNames = DB::connection('pgsql2')->table('ms_company')->pluck('cpny_name', 'cpny_id')->all();
        $validDepts   = $this->tenancyDepartments();
        $msDepts      = $this->userDepartments();

        $source = DB::connection('pgsql2')->table('ms_user')
            ->whereIn('username', $request->usernames)
            ->tap(fn ($query) => $this->limitCopyScope($query, $request->usertype))
            ->where('status', 'A')
            ->get(['username', 'name', 'email', 'phonenumber', 'origin_cpny_id', 'department_id'])
            ->keyBy('username');

        foreach (array_unique($request->usernames) as $username) {
            $src = $source[$username] ?? null;
            if (! $src) { $skipped[] = ['username' => $username, 'reason' => (match ($request->usertype) { 'USER' => 'Not an active ms_user', 'TENANTRELATION' => 'Not an active ms_user in a Tenant Relation department', 'FITOUT' => 'Not an active ms_user in a Fit Out department', default => 'Not an active ms_user with role ACCESSTS' })]; continue; }

            $email = trim((string) $src->email);
            if ($email === '' || mb_strlen($email) > 50) { $skipped[] = ['username' => $username, 'reason' => 'Missing or too-long email']; continue; }

            if (TsUser::whereRaw('lower(username) = ?', [mb_strtolower($username)])->exists()) {
                $skipped[] = ['username' => $username, 'reason' => 'Already in tenancy']; continue;
            }
            if (TsUser::whereRaw('lower(email) = ?', [mb_strtolower($email)])->exists()) {
                $skipped[] = ['username' => $username, 'reason' => 'Email already used by another tenancy user']; continue;
            }

            // Site / company follow the user's origin company; SUPERADMIN gets every site.
            $isSuper = $request->usertype === 'SUPERADMIN';
            $origin  = strtoupper(trim((string) $src->origin_cpny_id));
            $mapSite = $this->originSite($origin);
            $siteIds = $isSuper ? $allSites : ($mapSite && in_array($mapSite, $allSites, true) ? [$mapSite] : []);
            $primary = $mapSite ?? ($siteIds[0] ?? null);
            if ($isSuper && $primary && in_array($primary, $siteIds, true)) {
                $siteIds = array_values(array_unique(array_merge([$primary], $siteIds))); // primary site first
            }
            $companyName = $mapSite ? ($companyNames[$origin] ?? null) : null;
            $dept = TsUser::TYPE_DEPARTMENTS[$request->usertype]
                ?? $this->proposeDept(array_merge([$src->department_id], $msDepts[mb_strtolower(trim($username))] ?? []), $validDepts);

            try {
                DB::connection('mysql5')->transaction(function () use ($src, $email, $username, $request, $by, $siteIds, $companyName, $isSuper, $dept) {
                    TsUser::create([
                        'name'                => mb_substr((string) $src->name, 0, 100) ?: $username,
                        'companyname'         => $companyName,
                        'phone'               => $src->phonenumber ? mb_substr((string) $src->phonenumber, 0, 50) : null,
                        'email'               => $email,
                        'username'            => $username,
                        'password'            => Hash::make(Str::random(32)), // unusable; admin uses Reset Password if needed
                        'is_admin'            => $isSuper ? 3 : 1, // Tenant Relation / Fit Out admin is ticked afterwards
                        'usertype'            => $request->usertype,
                        'siteid'              => $siteIds[0] ?? null,
                        'departmentid'        => $dept, // from ms_user department when it exists in tenancy, else an admin fills it
                        'status'              => 'A',
                        'created_user'        => $by,
                        'created_datetime'    => now(),
                        'lastupdate_user'     => $by,
                        'lastupdate_datetime' => now(),
                    ]);
                    $this->syncUserSites($username, $siteIds, $by, $isSuper);
                });
                $created[] = $username;
                // Reminders for the admin: department is always empty; site/company only when origin company is unmapped.
                $todo = $dept ? [] : ['Department'];
                if (! $siteIds) $todo[] = 'Site';
                if (! $companyName) $todo[] = 'Company name';
                if ($todo) $needs[] = ['username' => $username, 'todo' => $todo, 'origin' => $origin ?: null];
            } catch (\Throwable $e) {
                $skipped[] = ['username' => $username, 'reason' => 'Error: ' . $e->getMessage()];
            }
        }

        return response()->json(['success' => true, 'created' => $created, 'skipped' => $skipped, 'needs' => $needs]);
    }

    /** Lower-case name without punctuation / extra spaces, so "Budi  Santoso." and "budi santoso" match. */
    private function normName(?string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower((string) $s))));
    }

    /**
     * Sites a user should have, from the user's companies (ms_user_cpny) through mssite.cpny_id.
     * Primary = the site of the user's origin company, else the first site of any of their companies.
     * Superadmin gets every site of their companies (primary first), everyone else only the primary.
     *
     * @return string[] site ids, primary first; [] when nothing can be derived
     */
    private function proposeSites(?string $origin, array $companies, bool $super): array
    {
        $companies = array_map(fn ($c) => strtoupper(trim($c)), $companies);
        $cpSites = [];
        foreach (\App\Support\TenantRelationScope::siteCompany() as $site => $cpnies) {
            if (array_intersect($cpnies, $companies)) $cpSites[] = $site;
        }

        $primary = $this->originSite(strtoupper(trim((string) $origin))) ?: ($cpSites[0] ?? null);
        if (! $primary) return [];

        return $super ? array_values(array_unique(array_merge([$primary], $cpSites))) : [$primary];
    }

    /** Active tenancy department ids (msdepartment has one row per site and doctype), lower-case => as written. */
    private function tenancyDepartments(): array
    {
        $out = [];
        foreach (DB::connection('mysql5')->table('msdepartment')->where('status', 'A')->distinct()->pluck('departmentid') as $d) {
            $out[mb_strtolower(trim($d))] = trim($d);
        }

        return $out;
    }

    /** username (lower-case) => active department ids from ms_user_dept (a user can belong to several). */
    private function userDepartments(): array
    {
        $out = [];
        try {
            foreach (DB::connection('pgsql2')->table('ms_user_dept')->where('status', 'A')->whereNull('deleted_at')->get(['username', 'department_id']) as $r) {
                $out[mb_strtolower(trim($r->username))][] = $r->department_id;
            }
        } catch (\Throwable $e) {
            // ms_user_dept unavailable: fall back to ms_user.department_id only
        }

        return $out;
    }

    /** First of the user's IAM departments that also exists in the tenancy department master (primary first), else null. */
    private function proposeDept(array $ids, array $valid): ?string
    {
        foreach ($ids as $id) {
            $k = mb_strtolower(trim((string) $id));
            if ($k !== '' && isset($valid[$k])) return $valid[$k];
        }

        return null;
    }

    /** username (lower-case) => active company codes, from ms_user_cpny. */
    private function userCompanies(): array
    {
        $out = [];
        foreach (\App\Models\Usercpny::where('status', 'A')->get(['username', 'cpny_id']) as $r) {
            $out[mb_strtolower(trim($r->username))][] = $r->cpny_id;
        }

        return $out;
    }

    /**
     * Sync preview: tenancy users (not TENANT) that need something:
     *  - username is not an active ms_user (suggested by exact name, or picked by hand), and/or
     *  - site differs from the site(s) of their ms_user companies.
     * Nothing is written here; the admin ticks the rows to apply.
     */
    public function syncPreview()
    {
        $source = DB::connection('pgsql2')->table('ms_user')
            ->where('status', 'A')->whereNotNull('username')->where('username', '<>', '')
            ->get(['username', 'name', 'email', 'origin_cpny_id', 'department_id']);

        $byUsername = $source->keyBy(fn ($r) => mb_strtolower(trim($r->username)));
        $byName = $source->groupBy(fn ($r) => $this->normName($r->name));
        $taken = TsUser::pluck('username')->map(fn ($u) => mb_strtolower(trim($u)))->flip();
        $companies = $this->userCompanies();
        $validDepts = $this->tenancyDepartments();
        $msDepts = $this->userDepartments();
        $msSites = DB::connection('mysql5')->table('msusersite')->where('status', 'A')->get(['username', 'siteid'])
            ->groupBy(fn ($r) => mb_strtolower(trim($r->username)))->map(fn ($g) => $g->pluck('siteid')->all());

        // proposed sites per ms_user, once for "single" and once for "superadmin"
        $info = [];
        foreach ($source as $r) {
            $k = mb_strtolower(trim($r->username));
            $one = $this->proposeSites($r->origin_cpny_id, $companies[$k] ?? [], false);
            if ($one) $info[$k] = ['p' => $one[0], 'a' => $this->proposeSites($r->origin_cpny_id, $companies[$k] ?? [], true)];
        }

        $rows = [];
        $alreadyOk = 0;
        foreach (TsUser::where('usertype', '<>', 'TENANT')->orderBy('name')->get() as $u) {
            $matched = $byUsername->has(mb_strtolower(trim($u->username)));
            $row = [
                'id' => $u->id, 'name' => $u->name, 'usertype' => $u->usertype, 'old' => $u->username,
                'new' => null, 'problem' => null, 'matched' => $matched,
            ];

            if ($matched) {
                $row['new'] = $u->username;
            } else {
                $cands = $byName[$this->normName($u->name)] ?? collect();
                if ($cands->count() === 1) {
                    $new = $cands->first()->username;
                    $row['new'] = $new;
                    if (mb_strlen($new) > 50) { $row['problem'] = 'Username too long'; $row['new'] = null; }
                    elseif ($taken->has(mb_strtolower(trim($new)))) { $row['problem'] = 'Username already used by another tenancy user'; $row['new'] = null; }
                } elseif ($cands->count() > 1) {
                    $row['problem'] = 'Several ms_user have this name';
                } else {
                    $row['problem'] = 'No ms_user with this name';
                }
            }

            $super = $u->usertype === 'SUPERADMIN';
            $cur = $super
                ? collect([$u->siteid])->filter()->merge($msSites[mb_strtolower(trim($u->username))] ?? [])->unique()->values()->all()
                : array_values(array_filter([$u->siteid]));
            $row['cur'] = $cur;

            $siteChange = false;
            if ($row['new'] && isset($info[mb_strtolower(trim($row['new']))])) {
                $prop = $super ? $info[mb_strtolower(trim($row['new']))]['a'] : [$info[mb_strtolower(trim($row['new']))]['p']];
                $siteChange = $super ? (array_diff($prop, $cur) || array_diff($cur, $prop) || ($cur[0] ?? null) !== $prop[0]) : (($cur[0] ?? null) !== $prop[0]);
            }

            $deptFill = null;
            if (! $u->departmentid && $row['new']) {
                $tk = mb_strtolower(trim($row['new']));
                $deptFill = $this->proposeDept(array_merge([$byUsername[$tk]->department_id ?? null], $msDepts[$tk] ?? []), $validDepts);
            }
            $row['dept'] = $deptFill;

            // name follows ms_user (exact compare, so a case-only difference counts too)
            $nameNew = null;
            if ($row['new']) {
                $s = $byUsername[mb_strtolower(trim($row['new']))] ?? null;
                $n = $s ? mb_substr(trim((string) $s->name), 0, 100) : '';
                if ($n !== '' && $n !== trim((string) $u->name)) $nameNew = $n;
            }
            $row['name_new'] = $nameNew;

            if ($matched && ! $siteChange && ! $deptFill && ! $nameNew) { $alreadyOk++; continue; }
            $rows[] = $row;
        }

        // needs a username first (suggested before unsuggested), then site-only
        usort($rows, fn ($a, $b) => [$a['matched'] ? 2 : ($a['new'] ? 0 : 1), $a['name']] <=> [$b['matched'] ? 2 : ($b['new'] ? 0 : 1), $b['name']]);

        // every active ms_user not yet used by a tenancy user, for the manual search (name / username / email)
        $candidates = $source
            ->reject(fn ($r) => $taken->has(mb_strtolower(trim($r->username))) || mb_strlen($r->username) > 50)
            ->sortBy(fn ($r) => mb_strtolower((string) $r->name))
            ->map(fn ($r) => ['username' => $r->username, 'name' => $r->name, 'email' => $r->email])
            ->values();

        return response()->json(['data' => $rows, 'already_ok' => $alreadyOk, 'candidates' => $candidates, 'info' => (object) $info]);
    }

    /**
     * Apply the ticked rows: username becomes the ms_user username (msusersite follows) and, when asked,
     * the site(s) are recomputed on the server from the ms_user companies.
     * Password is copied only for rows whose username changes, and only when asked for (it puts the IAM hash into dbtenancy).
     */
    public function syncApply(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1|max:500',
            'items.*.id' => 'required|integer',
            'items.*.username' => 'required|string|max:50',
            'site' => 'nullable|boolean',
            'name' => 'nullable|boolean',
            'password' => 'nullable|boolean',
        ]);

        $by = Auth::user()->username ?? 'system';
        $copyPassword = (bool) $request->boolean('password');
        $syncSite = (bool) $request->boolean('site');
        $syncName = (bool) $request->boolean('name');
        $updated = []; $skipped = [];

        $source = DB::connection('pgsql2')->table('ms_user')->where('status', 'A')
            ->whereNotNull('username')->get(['username', 'name', 'password', 'origin_cpny_id', 'department_id'])
            ->keyBy(fn ($r) => mb_strtolower(trim($r->username)));
        $companies = $this->userCompanies();
        $validDepts = $this->tenancyDepartments();
        $msDepts = $this->userDepartments();
        $picked = collect($request->items)->pluck('username', 'id');

        foreach (TsUser::whereIn('id', $picked->keys())->where('usertype', '<>', 'TENANT')->get() as $u) {
            $src = $source[mb_strtolower(trim($picked[$u->id]))] ?? null;
            if (! $src) { $skipped[] = $u->username . ': ' . $picked[$u->id] . ' is not an active ms_user'; continue; }
            $new = $src->username;
            $old = $u->username;
            $rename = mb_strtolower(trim($new)) !== mb_strtolower(trim($old));

            if ($rename && (mb_strlen($new) > 50 || TsUser::whereRaw('lower(username) = ?', [mb_strtolower($new)])->where('id', '<>', $u->id)->exists())) {
                $skipped[] = $old . ': username ' . $new . ' is taken'; continue;
            }

            $super = $u->usertype === 'SUPERADMIN';
            $sites = $syncSite ? $this->proposeSites($src->origin_cpny_id, $companies[mb_strtolower(trim($new))] ?? [], $super) : [];
            $dept = ! $u->departmentid ? $this->proposeDept(array_merge([$src->department_id], $msDepts[mb_strtolower(trim($new))] ?? []), $validDepts) : null;
            $srcName0 = mb_substr(trim((string) $src->name), 0, 100);
            $nameChanged = $syncName && $srcName0 !== '' && $srcName0 !== trim((string) $u->name);

            DB::connection('mysql5')->transaction(function () use ($u, $old, $new, $src, $rename, $copyPassword, $by, $sites, $super, $dept, $syncName) {
                $data = ['lastupdate_user' => $by, 'lastupdate_datetime' => now()];
                $srcName = mb_substr(trim((string) $src->name), 0, 100);
                if ($syncName && $srcName !== '' && $srcName !== trim((string) $u->name)) $data['name'] = $srcName;
                if ($rename) {
                    $data['username'] = $new;
                    if ($copyPassword && $src->password) $data['password'] = $src->password;
                }
                if ($sites) $data['siteid'] = $sites[0];
                if ($dept) $data["departmentid"] = $dept;
                $u->update($data);
                if ($rename) {
                    DB::connection('mysql5')->table('msusersite')->where('username', $old)->update(['username' => $new]);
                    $this->renameApprover($old, $new);
                }
                if ($sites) $this->syncUserSites($new, $sites, $by, $super);
            });

            $what = [];
            if ($rename) $what[] = $old . ' → ' . $new;
            if ($sites) $what[] = 'site ' . implode(', ', $sites);
            if ($dept) $what[] = 'department ' . $dept;
            if ($nameChanged) $what[] = 'name';
            $updated[] = ($what ? implode('; ', $what) : $old . ' (no change)');
        }

        return response()->json(['success' => true, 'updated' => $updated, 'skipped' => $skipped]);
    }

    /**
     * A renamed user must stay the approver: the approval master (msapproval) and the steps still waiting
     * (trapproval, result P) hold the username inside comma-separated lists. Finished steps keep the old name as history.
     */
    private function renameApprover(string $old, string $new): void
    {
        $db = DB::connection('mysql5');
        foreach (['msapproval' => false, 'trapproval' => true] as $table => $pendingOnly) {
            $q = $db->table($table)->whereRaw("FIND_IN_SET(?, REPLACE(username, ' ', '')) > 0", [$old]);
            if ($pendingOnly) $q->where('aprvresult', 'P');

            foreach ($q->get(['id', 'username']) as $r) {
                $parts = array_map(fn ($p) => strcasecmp(trim($p), $old) === 0 ? $new : trim($p), explode(',', (string) $r->username));
                $db->table($table)->where('id', $r->id)->update(['username' => implode(',', $parts)]);
            }
        }
    }

    /** Permanent delete (user row + its msusersite rows). Not for TENANT users, never your own account. */
    public function destroy($id)
    {
        $user = TsUser::findOrFail($id);

        if ($user->usertype === 'TENANT') {
            return response()->json(['message' => 'Tenant users are managed in Tenant User.'], 422);
        }
        if (mb_strtolower($user->username) === mb_strtolower((string) (Auth::user()->username ?? ''))) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        DB::connection('mysql5')->transaction(function () use ($user) {
            DB::connection('mysql5')->table('msusersite')->where('username', $user->username)->delete();
            $user->delete();
        });

        return response()->json(['success' => true]);
    }

    public function resetPassword($id)
    {
        $user = TsUser::findOrFail($id);

        $user->update([
            'password'            => Hash::make('pakuwon1234#'),
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Password reset successfully']);
    }
}
