<?php

namespace App\Http\Middleware;

use App\Models\SysAccessRight;
use App\Models\SysUserRole;
use App\Models\TrApproval;
use Closure;

/**
 * Incident Report Log: the normal screen access right, OR being named as an approver on an incident report.
 * Approvers reach a report from the Approval Dashboard without needing the menu role.
 */
class IncidentAccessMiddleware
{
    public function handle($request, Closure $next, string $screenId, string $action)
    {
        if (! auth()->check()) {
            return redirect()->guest(route('login'));
        }

        $username = auth()->user()->username;

        $roleIds = SysUserRole::where('username', $username)->where('status', 'A')->pluck('role_id');

        $hasRight = SysAccessRight::whereIn('role_id', $roleIds)
            ->where('screen_id', $screenId)
            ->where('access_name', $action)
            ->where('access_right', true)
            ->where('status', 'A')
            ->exists();

        if (! $hasRight && ! $this->isIncidentApprover($username)) {
            abort(403, 'Forbidden');
        }

        return $next($request);
    }

    private function isIncidentApprover(string $username): bool
    {
        return TrApproval::query()
            ->where('aprv_doctype', 'TIR')
            ->where('status', '<>', 'X')
            ->get(['aprv_username'])
            ->contains(function ($row) use ($username) {
                $names = array_map('strtolower', array_map('trim', preg_split('/[;,]/', (string) $row->aprv_username)));

                return in_array(strtolower($username), $names, true);
            });
    }
}
