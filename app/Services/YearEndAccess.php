<?php

namespace App\Services;

use App\Models\SysMenu;
use App\Models\SysRoleMenu;
use App\Models\SysUserRole;
use App\Models\TrApproval;
use App\Models\TrHrAppraisal;

class YearEndAccess
{
    public function canOpenReference(string $reference, $user): bool
    {
        if (!$user || !preg_match('/^YER[0-9]+$/', $reference)) return false;
        $roles = SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        if (!SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists() || !SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()) return false;
        $docs = TrHrAppraisal::whereIn('docid', [$reference, substr($reference, 3), 'MNR'.substr($reference, 3)])->get(['id', 'docid']);
        if ($docs->count() !== 1) return false;
        if (app(YearEndVisibility::class)->query($user)->whereKey($docs->first()->id)->exists()) return true;
        return TrApproval::where('refnbr', $reference)->where('aprv_doctype', 'YER')->whereRaw("(',' || lower(regexp_replace(coalesce(aprv_username,''), '\\s+', '', 'g')) || ',') like ?", ['%,'.strtolower(trim((string) $user->username)).',%'])->exists();
    }

}
