<?php

namespace App\Services;

use App\Models\MsHrTargetappraisalHdr;
use Illuminate\Support\Collection;
use Vinkla\Hashids\Facades\Hashids;

class PerformanceHistory
{
    public function previous($user, $period, Collection $employees): Collection
    {
        if ($period === null || $period === '') return collect();

        $identifiers = HrApprovalIdentity::identifiers(HrApprovalIdentity::npks($employees));
        if ($identifiers->isEmpty()) return collect();
        $matchEmployees = function ($query) use ($identifiers) {
            $query->whereRaw('1 = 0');
            foreach ($identifiers as $id) {
                $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            }
        };

        // Planning's detail endpoint grants access to the user's own and assigned employees.
        $allowed = HrApprovalIdentity::identifiers(app(PlanningActions::class)->allowed($user));
        $planningIds = $identifiers->intersect($allowed);
        $planning = collect();
        if ($planningIds->isNotEmpty()) {
            $planning = MsHrTargetappraisalHdr::where('periode', '<', $period)->where(function ($query) use ($planningIds) {
                $query->whereRaw('1 = 0');
                foreach ($planningIds as $id) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->get(['id', 'template_id', 'periode'])->map(fn ($row) => [
                'docid' => $row->template_id, 'periode' => $row->periode,
                'url' => route('performance-management.appraisals.planning.show', Hashids::encode($row->id)),
            ]);
        }

        $monitoring = app(MonitoringVisibility::class)->query($user)->where('periode', '<', $period)
            ->where($matchEmployees)->get(['id', 'docid', 'periode'])->map(fn ($row) => [
                'docid' => PerformanceDocument::monitoring($row->docid), 'periode' => $row->periode,
                'url' => route('performance-management.appraisals.monitoring.show', Hashids::encode($row->id)),
            ]);

        $yearEnd = app(YearEndVisibility::class)->query($user)->where('periode', '<', $period)
            ->where($matchEmployees)->where(fn ($query) => $query->where('docid', 'like', 'YER%')
                ->orWhere(fn ($q) => $q->whereNotNull('status_yearendreview')->where('status_yearendreview', '<>', 'H')))
            ->get(['id', 'docid', 'periode'])->map(fn ($row) => [
                'docid' => PerformanceDocument::yearEnd($row->docid), 'periode' => $row->periode,
                'url' => route('performance-management.appraisals.year-end.show', Hashids::encode($row->id)),
            ]);

        return $planning->concat($monitoring)->concat($yearEnd)->sort(function ($a, $b) {
            return ((int) $b['periode'] <=> (int) $a['periode']) ?: strcmp($b['docid'], $a['docid']);
        })->values();
    }
}
