<?php

namespace App\Services;

use App\Models\MsHrTargetappraisalHdr;
use App\Models\SysMenu;
use App\Models\SysRoleMenu;
use App\Models\SysUserRole;

class PlanningAccess
{
    public function canOpenReference(string $reference, $user): bool
    {
        if (!$user || trim($reference) === '') return false;
        $roles = SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        if (!SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists() || !SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()) return false;
        $docs = MsHrTargetappraisalHdr::where('template_id', $reference)->get(['id', 'employee_id']);
        if ($docs->count() !== 1) return false;
        $policy = app(PlanningActions::class);
        return $policy->employees($docs->first())->intersect($policy->allowed($user))->isNotEmpty();
    }
}
