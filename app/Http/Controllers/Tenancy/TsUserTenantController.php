<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsUser;
use App\Models\Tenancy\TsUserTenant;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TsUserTenantController extends Controller
{
    /** TENANT = the tenant's own staff; TENANTFO = the tenant's fit-out side (contractor / project manager). */
    public const USER_TYPES = ['TENANT' => 'Tenant', 'TENANTFO' => 'Tenant Fit Out'];

    public function json()
    {
        $userTenants = TsUserTenant::with('tenant:id,tenantid,storename')
            ->select(['id', 'tenantid', 'name', 'companyname', 'email', 'phone', 'username', 'usertype', 'status'])
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->when(request('usertype') === 'TENANTFO', fn ($q) => $q->where('usertype', 'TENANTFO'))
            ->when(request('usertype') === 'TENANT', fn ($q) => $q->where(fn ($w) => $w->where('usertype', 'TENANT')->orWhereNull('usertype')))
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $userTenants]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tenantid'    => 'required|exists:mysql5.mstenant,tenantid',
            'usertype'    => ['required', Rule::in(array_keys(self::USER_TYPES))],
            'name'        => 'required|string|max:100',
            'companyname' => 'nullable|string|max:100',
            'email'       => 'required|email|max:50',
            'phone'       => 'nullable|string|max:50',
            'username'    => 'required|string|max:50|unique:mysql5.user,username',
            'password'    => 'required|string|min:8',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $tenant = TsTenant::where('tenantid', $request->tenantid)->firstOrFail();
            TenantRelationScope::abortUnless($tenant->siteid);
            $hashed = Hash::make($request->password);
            $now = now();

            $user = TsUser::create([
                'name'                => $request->name,
                'companyname'         => $request->companyname,
                'phone'               => $request->phone,
                'email'               => $request->email,
                'username'            => $request->username,
                'password'            => $hashed,
                'is_admin'            => 0,
                'usertype'            => $request->usertype,
                'siteid'              => $tenant->siteid,
                'refid'               => $tenant->tenantid,
                'status'              => 'A',
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => $now,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => $now,
            ]);

            $userTenant = TsUserTenant::create([
                'name'                => $request->name,
                'companyname'         => $request->companyname,
                'phone'               => $request->phone,
                'email'               => $request->email,
                'username'            => $request->username,
                'password'            => $hashed,
                'userid'              => $user->id,
                'siteid'              => $tenant->siteid,
                'usertype'            => $request->usertype,
                'tenantid'            => $tenant->tenantid,
                'status'              => 'A',
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => $now,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => $now,
            ]);

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true, 'user_tenant' => $userTenant]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal menyimpan user tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function edit($id)
    {
        $userTenant = TsUserTenant::findOrFail($id);
        TenantRelationScope::abortUnless($userTenant->siteid);

        return response()->json([
            'id'          => $userTenant->id,
            'tenantid'    => $userTenant->tenantid,
            'name'        => $userTenant->name,
            'companyname' => $userTenant->companyname,
            'email'       => $userTenant->email,
            'phone'       => $userTenant->phone,
            'username'    => $userTenant->username,
            'usertype'    => $userTenant->usertype,
            'status'      => $userTenant->status,
        ]);
    }

    public function update(Request $request, $id)
    {
        $userTenant = TsUserTenant::findOrFail($id);
        TenantRelationScope::abortUnless($userTenant->siteid);

        $request->validate([
            'tenantid'    => 'required|exists:mysql5.mstenant,tenantid',
            'usertype'    => ['required', Rule::in(array_keys(self::USER_TYPES))],
            'name'        => 'required|string|max:100',
            'companyname' => 'nullable|string|max:100',
            'email'       => 'required|email|max:50',
            'phone'       => 'nullable|string|max:50',
            'username'    => ['required', 'string', 'max:50', Rule::unique('mysql5.user', 'username')->ignore($userTenant->userid)],
            'password'    => 'nullable|string|min:8',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $tenant = TsTenant::where('tenantid', $request->tenantid)->firstOrFail();
            TenantRelationScope::abortUnless($tenant->siteid);
            $now = now();

            $shared = [
                'name'                => $request->name,
                'companyname'         => $request->companyname,
                'phone'               => $request->phone,
                'email'               => $request->email,
                'username'            => $request->username,
                'siteid'              => $tenant->siteid,
                'usertype'            => $request->usertype,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => $now,
            ];

            if ($request->filled('password')) {
                $shared['password'] = Hash::make($request->password);
            }

            TsUser::where('id', $userTenant->userid)->update($shared + ['refid' => $tenant->tenantid]);
            $userTenant->update($shared + ['tenantid' => $tenant->tenantid]);

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update user tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        $userTenant = TsUserTenant::findOrFail($id);
        TenantRelationScope::abortUnless($userTenant->siteid);
        $newStatus = request()->validate(['status' => 'required|in:A,X'])['status'];
        $loginUser = Auth::user();
        $now = now();

        DB::connection('mysql5')->beginTransaction();
        try {
            TsUser::where('id', $userTenant->userid)->update([
                'status'              => $newStatus,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => $now,
            ]);

            $userTenant->update([
                'status'              => $newStatus,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => $now,
            ]);

            DB::connection('mysql5')->commit();
            return response()->json(['message' => 'Status updated']);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update status',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
