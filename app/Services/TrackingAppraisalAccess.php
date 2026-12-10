<?php

namespace App\Services;

use App\Models\SysAccessRight;
use App\Models\SysUserRole;
use Illuminate\Http\Request;

class TrackingAppraisalAccess
{
    public function canRead(Request $request): bool
    {
        if (!$request->isMethod('GET') || !$request->boolean('tracking') || !$request->user()) return false;
        $roles = SysUserRole::where('username', $request->user()->username)->where('status', 'A')->select('role_id');
        return SysAccessRight::whereIn('role_id', $roles)->where('screen_id', 'PERFORMANCE_MASTER_DATA')->where('access_name', 'VIEW')->where('access_right', true)->where('status', 'A')->exists();
    }
}
