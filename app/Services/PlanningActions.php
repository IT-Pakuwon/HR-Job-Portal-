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
        if (!in_array($header->status, ['D', 'H'], true)) return false;
        $employees = $this->employees($header);
        if ($employees->isEmpty() || $employees->diff($allowed)->isNotEmpty()) return false;
        $ids = HrApprovalIdentity::identifiers($employees);
        return !TrHrAppraisal::where(fn ($q) => $q->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'))->where(function ($q) use ($ids) {
            foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
        })->where(function ($q) use ($header) {
            if ((int) $header->periode >= 2026) PerformanceDocument::monitoringQuery($q);
            else $q->where(fn ($inner) => $inner->where('docid', 'like', 'YER%')->orWhereRaw("docid ~ '^[0-9]+$'"))->where('status_yearendreview', 'C');
        })->exists();
    }

    /** Calculate list action visibility in batches; mutations still use the individual checks. */
    public function listPermissions(Collection $headers, Collection $allowed): array
    {
        if ($headers->isEmpty()) return [];
        $raw = $headers->flatMap(fn ($header) => array_map('trim', explode(',', (string) $header->employee_id)))->filter()->unique()->values();
        $users = \App\Models\User::whereIn('username', $raw)->get(['username', 'npk'])->groupBy('username');
        $canonical = $raw->mapWithKeys(function ($id) use ($users) {
            $npks = ($users->get($id) ?? collect())->pluck('npk')->filter()->unique();
            return [$id => $npks->count() === 1 ? (string) $npks->first() : (string) $id];
        });
        $allNpks = $canonical->values()->unique();
        $identifiers = $allNpks->mapWithKeys(fn ($id) => [(string) $id => (string) $id]);
        foreach (HrApprovalIdentity::usernames($allNpks) as $npk => $username) $identifiers->put((string) $username, (string) $npk);
        $monitoring = []; $completedYearEnd = [];
        if ($identifiers->isNotEmpty()) {
            $docs = TrHrAppraisal::where(fn ($q) => $q->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'))->where(function ($q) use ($identifiers) {
                foreach ($identifiers->keys() as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->get(['employee_id', 'docid', 'status_yearendreview']);
            foreach ($docs as $doc) {
                $id = (string) $doc->docid;
                $isMonitoring = str_starts_with($id, 'MNR') || ctype_digit($id);
                $isCompletedYearEnd = (str_starts_with($id, 'YER') || ctype_digit($id)) && $doc->status_yearendreview === 'C';
                foreach (explode(',', (string) $doc->employee_id) as $value) {
                    $npk = $identifiers->get(trim($value));
                    if ($npk === null) continue;
                    if ($isMonitoring) $monitoring[$npk] = true;
                    if ($isCompletedYearEnd) $completedYearEnd[$npk] = true;
                }
            }
        }
        $years = $headers->filter(fn ($h) => $h->status === 'C' || ($h->status === 'P' && (int) $h->periode < 2026))->map(fn ($h) => (int) $h->periode + 1)->unique();
        $periods = MsHrPeriode::where('status', 'A')->whereIn('periode', $years)->get()->groupBy('periode');
        $today = now('Asia/Jakarta')->toDateString();
        $openYears = $years->filter(function ($year) use ($periods, $today) {
            $period = ($periods->get($year) ?? collect())->first();
            return $period && $period->plan_start && $period->plan_end && $today >= substr((string) $period->plan_start, 0, 10) && $today <= substr((string) $period->plan_end, 0, 10);
        });
        $unavailable = [];
        if ($identifiers->isNotEmpty() && $openYears->isNotEmpty()) {
            $existing = MsHrTargetappraisalHdr::whereIn('periode', $openYears)->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['R', 'X']))->where(function ($q) use ($identifiers) {
                foreach ($identifiers->keys() as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->get(['periode', 'employee_id']);
            foreach ($existing as $row) foreach (explode(',', (string) $row->employee_id) as $value) {
                $npk = $identifiers->get(trim($value));
                if ($npk !== null) $unavailable[(string) $row->periode][$npk] = true;
            }
        }
        $result = [];
        foreach ($headers as $header) {
            $employees = collect(explode(',', (string) $header->employee_id))->map(fn ($id) => trim($id))->filter()->map(fn ($id) => $canonical->get($id, $id))->unique()->values();
            $authorized = $employees->isNotEmpty() && $employees->diff($allowed)->isEmpty();
            $blocked = (int) $header->periode >= 2026 ? $monitoring : $completedYearEnd;
            $canDelete = in_array($header->status, ['D', 'H'], true) && $authorized && !$employees->contains(fn ($id) => isset($blocked[$id]));
            $nextYear = (int) $header->periode + 1;
            $canCopy = ($header->status === 'C' || ($header->status === 'P' && (int) $header->periode < 2026)) && $openYears->contains($nextYear)
                && $employees->intersect($allowed)->contains(fn ($id) => !isset($unavailable[(string) $nextYear][$id]));
            $result[$header->id] = ['delete' => $canDelete, 'copy' => $canCopy];
        }
        return $result;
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
            return !MsHrTargetappraisalHdr::where('periode', $year)->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['R', 'X']))->where(function ($q) use ($ids) {
                foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->exists();
        })->values();
    }
}
