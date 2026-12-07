<?php

namespace App\Services;

use App\Models\MsHrApproval;
use App\Models\MsHrPeriode;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrHrAppraisal;
use Illuminate\Support\Collection;

class PlanningActions
{
    public function allowed($user): Collection
    {
        $npk = trim((string) $user->npk);
        if ($npk === '') return collect();
        return HrApprovalIdentity::npks(MsHrApproval::where(function ($q) use ($npk, $user) {
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) $q->orWhereIn($column, array_filter([$npk, $user->username]));
        })->pluck('employee_id'))->push($npk)->map(fn ($id) => (string) $id)->unique();
    }

    public function employees($header): Collection
    {
        return HrApprovalIdentity::npks(collect(explode(',', (string) $header->employee_id))->map(fn ($id) => trim($id))->filter());
    }

    public function canDelete($header, Collection $allowed): bool
    {
        $employees = $this->employees($header);
        if ($employees->isEmpty() || $employees->diff($allowed)->isNotEmpty()) return false;
        $ids = HrApprovalIdentity::identifiers($employees);
        return !TrHrAppraisal::where(function ($q) use ($ids) {
            foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
        })->where(function ($q) use ($header) {
            if ((int) $header->periode >= 2026) PerformanceDocument::monitoringQuery($q);
            else $q->where(fn ($inner) => $inner->where('docid', 'like', 'YER%')->orWhereRaw("docid ~ '^[0-9]+$'"))->where('status_yearendreview', 'C');
        })->exists();
    }

    public function copyEmployees($header, Collection $allowed): Collection
    {
        if ($header->status !== 'C' && !($header->status === 'P' && (int) $header->periode < 2026)) return collect();
        $year = (int) $header->periode + 1;
        $period = MsHrPeriode::where('periode', $year)->where('status', 'A')->first();
        $today = now('Asia/Jakarta')->toDateString();
        if (!$period || !$period->plan_start || !$period->plan_end || $today < substr((string) $period->plan_start, 0, 10) || $today > substr((string) $period->plan_end, 0, 10)) return collect();
        return $this->employees($header)->intersect($allowed)->filter(function ($employee) use ($year) {
            $ids = HrApprovalIdentity::identifiers(collect([$employee]));
            return !MsHrTargetappraisalHdr::where('periode', $year)->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<>', 'R'))->where(function ($q) use ($ids) {
                foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->exists();
        })->values();
    }
}
