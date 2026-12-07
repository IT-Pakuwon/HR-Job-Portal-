<?php

namespace App\Services;

use App\Models\TrApproval;
use App\Models\TrHrAppraisal;

class MonitoringVisibility
{
    public function query($user)
    {
        $identities = HrApprovalIdentity::identifiers(collect([$user->npk]))->push((string) $user->username)->filter()->unique();
        $employeeIdentifiers = HrApprovalIdentity::identifiers(app(PlanningActions::class)->allowed($user))->merge($identities)->unique();
        $approvedDocs = TrApproval::where('status', 'A')
            ->whereRaw("(',' || lower(regexp_replace(coalesce(aprv_username,''), '\\s+', '', 'g')) || ',') like ?", ['%,'.strtolower(trim((string) $user->username)).',%'])
            ->pluck('refnbr');

        $storedApprovedDocs = $approvedDocs->merge($approvedDocs->filter(fn ($id) => preg_match('/^MNR[0-9]+$/', $id))->map(fn ($id) => substr($id, 3)))->unique();
        return PerformanceDocument::monitoringQuery(TrHrAppraisal::query())
            ->where(function ($query) use ($identities, $employeeIdentifiers, $storedApprovedDocs) {
                $query->whereRaw('1 = 0');
                foreach ($employeeIdentifiers as $id) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
                foreach ($identities as $id) $query->orWhere('created_user', $id);
                if ($storedApprovedDocs->isNotEmpty()) $query->orWhereIn('docid', $storedApprovedDocs);
            });
    }
}
