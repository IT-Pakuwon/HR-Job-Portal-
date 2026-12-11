<?php

namespace App\Services;

use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrApproval;
use App\Models\TrHrAppraisal;
use App\Models\ViewUsersTalenta;
use Illuminate\Http\Request;
use Vinkla\Hashids\Facades\Hashids;

class AppraisalTrackingData
{
    public function data(Request $request, int $perPage = 15, ?int $currentPage = null)
    {
        $input = $request->validate(['stage' => 'required|in:planning,monitoring,year-end,performance,all', 'period' => 'nullable|integer|between:1900,2100', 'step' => 'nullable|in:0,1,2,3,4,5', 'employment_status' => 'nullable|string|max:100', 'branch' => 'nullable|string|max:255', 'search' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $stage = $input['stage']; $period = $input['period'] ?? null; $step = $input['step'] ?? null; $search = trim($input['search'] ?? '');
        if ($stage === 'all') return $this->allStages($input, $perPage, $currentPage);
        if ($stage === 'planning' && $step === '0') {
            if (!$period) return response()->json(['data' => [], 'total' => 0, 'last_page' => 1, 'page' => 1]);
            $identifiers = MsHrTargetappraisalHdr::where('periode', $period)->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['R', 'X']))->pluck('employee_id')->flatMap(fn ($v) => explode(',', (string) $v))->map(fn ($v) => trim($v))->filter()->unique();
            $excluded = HrApprovalIdentity::npks($identifiers);
            $users = ViewUsersTalenta::where('status_talenta', 'Active')->whereNotIn('employee_id', $excluded)->whereNotNull('employee_id')
                ->whereDate('join_date', '<', $period.'-01-01')
                ->when($input['employment_status'] ?? null, fn ($q, $v) => $q->where('employment_status', $v))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw("concat_ws(' ', first_name, last_name) ILIKE ?", ['%'.$search.'%'])->orWhere('employee_id', 'ILIKE', '%'.$search.'%')->orWhere('organization_name', 'ILIKE', '%'.$search.'%')->orWhere('branch', 'ILIKE', '%'.$search.'%')))
                ->orderBy('first_name')->orderBy('employee_id')->paginate($perPage, ['*'], 'page', $currentPage);
            return response()->json(['data' => $users->getCollection()->map(fn ($u) => ['docid' => null, 'name' => trim($u->first_name.' '.$u->last_name), 'period' => $period, 'branch' => $u->branch, 'department' => $u->organization_name, 'employment_status' => $u->employment_status, 'join_date' => $u->join_date, 'approval' => '-', 'status' => 'Belum Create Planning'])->values(), 'total' => $users->total(), 'last_page' => $users->lastPage(), 'page' => $users->currentPage()]);
        }
        $planning = $stage === 'planning';
        $query = $planning ? MsHrTargetappraisalHdr::query() : TrHrAppraisal::query();
        if (!$planning) {
            if ($stage === 'monitoring') PerformanceDocument::monitoringQuery($query);
            else $query->where(fn ($q) => $q->where('docid', 'like', 'YER%')->orWhere(fn ($x) => PerformanceDocument::monitoringQuery($x)->where('status_monitoring', 'C')));
        }
        $statusColumn = $planning ? 'status' : ($stage === 'monitoring' ? 'status_monitoring' : 'status_yearendreview');
        $status = ['1' => 'H', '2' => 'P', '3' => 'C', '4' => 'R', '5' => 'D'][$step ?? ''] ?? null;
        if ($status === 'H') $query->where(fn ($q) => $q->where($statusColumn, 'H')->orWhereNull($statusColumn));
        elseif ($planning && $status === 'C') $query->where(fn ($q) => $q->where('status', 'C')->orWhere(fn ($x) => $x->where('status', 'P')->where('periode', '<', 2026)));
        elseif ($planning && $status === 'P') $query->where('status', 'P')->where(fn ($q) => $q->where('periode', '>=', 2026)->orWhereNull('periode'));
        elseif ($status) $query->where($statusColumn, $status);
        if ($period) $query->where('periode', $period);
        $applyEmployees = function ($q, $ids) {
            $q->whereRaw('1 = 0');
            foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
        };
        if ($stage === 'performance' && !empty($input['branch'])) {
            $branchIds = HrApprovalIdentity::identifiers(ViewUsersTalenta::where('branch', $input['branch'])->pluck('employee_id'));
            $query->where(function ($q) use ($input, $branchIds, $applyEmployees) {
                $q->where('branch', $input['branch'])->orWhere(function ($fallback) use ($branchIds, $applyEmployees) {
                    $fallback->where(fn ($empty) => $empty->whereNull('branch')->orWhere('branch', ''))
                        ->where(fn ($employees) => $applyEmployees($employees, $branchIds));
                });
            });
        }
        if (!empty($input['employment_status'])) {
            $employmentIds = HrApprovalIdentity::identifiers(ViewUsersTalenta::where('employment_status', $input['employment_status'])->pluck('employee_id'));
            $query->where(fn ($q) => $applyEmployees($q, $employmentIds));
        }
        if ($search !== '') {
            $matched = ViewUsersTalenta::where(fn ($q) => $q->whereRaw("concat_ws(' ', first_name, last_name) ILIKE ?", ['%'.$search.'%'])->orWhere('employee_id', 'ILIKE', '%'.$search.'%')->orWhere('organization_name', 'ILIKE', '%'.$search.'%')->orWhere('branch', 'ILIKE', '%'.$search.'%'))->pluck('employee_id');
            $matchedUsers = \App\Models\User::where('username', 'ILIKE', '%'.$search.'%')->pluck('npk');
            $ids = HrApprovalIdentity::identifiers($matched->merge($matchedUsers));
            $documentSearch = preg_replace('/^(MNR|YER)/i', '', $search);
            $query->where(function ($q) use ($ids, $search, $documentSearch, $planning, $applyEmployees) {
                $applyEmployees($q, $ids);
                $q->orWhere($planning ? 'template_id' : 'docid', 'ILIKE', '%'.$search.'%');
                if (!$planning && $documentSearch !== $search && $documentSearch !== '') $q->orWhere('docid', 'ILIKE', '%'.$documentSearch.'%');
            });
        }
        $rows = $query->orderByRaw('periode DESC NULLS LAST')->orderByDesc($planning ? 'template_id' : 'docid')->orderByDesc('id')->paginate($perPage, ['*'], 'page', $currentPage);
        $ids = $rows->getCollection()->flatMap(fn ($r) => array_map('trim', explode(',', (string) $r->employee_id)))->filter()->unique();
        $npks = HrApprovalIdentity::npks($ids); $users = ViewUsersTalenta::whereIn('employee_id', $npks)->get()->keyBy('employee_id');
        $usernameToNpk = \App\Models\User::whereIn('username', $ids)->get(['username','npk'])->groupBy('username')->map(fn ($group) => $group->pluck('npk')->filter()->unique())->filter(fn ($values) => $values->count() === 1)->map(fn ($values) => $values->first());
        $references = $rows->getCollection()->map(fn ($r) => $planning ? $r->template_id : ($stage === 'monitoring' ? PerformanceDocument::monitoring($r->docid) : PerformanceDocument::yearEnd($r->docid)));
        $doctype = $planning ? 'PLN' : ($stage === 'monitoring' ? 'MNR' : 'YER');
        $approvals = TrApproval::whereIn('refnbr', $references)->where('aprv_doctype', $doctype)->orderBy('aprv_leveling')->orderBy('id')->get()->groupBy('refnbr');
        $data = $rows->getCollection()->map(function ($r) use ($users, $usernameToNpk, $planning, $stage, $statusColumn, $approvals) {
            $people = collect(explode(',', (string) $r->employee_id))->map(fn ($id) => trim($id))->filter()->map(fn ($id) => $users->get($usernameToNpk->get($id, $id)))->filter();
            if ($stage === 'performance') return ['npk' => $people->pluck('employee_id')->filter()->join(', ') ?: $r->employee_id, 'name' => $people->map(fn ($u) => trim($u->first_name.' '.$u->last_name))->filter()->join(', ') ?: trim($r->first_name.' '.$r->last_name), 'period' => $r->periode, 'branch' => $r->branch ?: $people->pluck('branch')->filter()->unique()->join(', '), 'department' => $r->organization_name ?: $people->pluck('organization_name')->filter()->unique()->join(', '), 'employment_status' => $people->pluck('employment_status')->filter()->unique()->join(', '), 'performance_score' => $r->performance_score, 'competency_score' => $r->competency_score, 'total_score' => $r->total_score];
            $docid = $planning ? $r->template_id : ($stage === 'monitoring' ? PerformanceDocument::monitoring($r->docid) : PerformanceDocument::yearEnd($r->docid));
            $lines = $approvals->get($docid, collect()); $active = $lines->first(fn ($line) => $line->status === 'P' && $line->aprv_datebefore !== null) ?: $lines->first();
            $status = $r->$statusColumn; if ($planning && $status === 'P' && (int) $r->periode < 2026) $status = 'C';
            return ['docid' => $docid, 'detail_url' => route($planning ? 'performance-management.appraisals.planning.show' : ($stage === 'monitoring' ? 'performance-management.appraisals.monitoring.show' : 'performance-management.appraisals.year-end.show'), ['hash' => Hashids::encode($r->id), 'tracking' => 1]), 'name' => $people->map(fn ($u) => trim($u->first_name.' '.$u->last_name))->filter()->join(', ') ?: ($planning ? $r->employee_id : trim($r->first_name.' '.$r->last_name)), 'period' => $r->periode, 'branch' => $r->branch ?: $people->pluck('branch')->filter()->unique()->join(', '), 'department' => $r->organization_name ?: $people->pluck('organization_name')->filter()->unique()->join(', '), 'employment_status' => $people->pluck('employment_status')->filter()->unique()->join(', '), 'join_date' => $people->pluck('join_date')->filter()->unique()->join(', '), 'approval' => $active?->aprv_name ?: '-', 'status' => ['H'=>'Draft','P'=>'On Progress','C'=>'Completed','R'=>'Rejected','D'=>'Revise','X'=>'Cancel'][$status] ?? 'Draft'];
        });
        return response()->json(['data' => $data, 'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'page' => $rows->currentPage()]);
    }

    private function allStages(array $input, int $perPage, ?int $currentPage)
    {
        $period = $input['period'] ?? null;
        $search = mb_strtolower(trim($input['search'] ?? ''));
        $employeeStatus = $input['employment_status'] ?? null;
        $planning = MsHrTargetappraisalHdr::query()->when($period, fn ($q) => $q->where('periode', $period))
            ->orderByDesc('id')->get(['id', 'employee_id', 'periode', 'branch', 'organization_name', 'status']);
        $appraisals = TrHrAppraisal::query()->when($period, fn ($q) => $q->where('periode', $period))
            ->orderByDesc('id')->get(['id', 'docid', 'employee_id', 'periode', 'branch', 'organization_name', 'first_name', 'last_name', 'status_monitoring', 'status_yearendreview']);
        $identifiers = $planning->concat($appraisals)->flatMap(fn ($row) => explode(',', (string) $row->employee_id))
            ->map(fn ($id) => trim($id))->filter()->unique()->values();
        $users = \App\Models\User::whereIn('username', $identifiers)->get(['username', 'npk'])->groupBy('username');
        $canonical = $identifiers->mapWithKeys(function ($id) use ($users) {
            $npks = ($users->get($id) ?? collect())->pluck('npk')->filter()->unique();
            return [$id => $npks->count() === 1 ? (string) $npks->first() : $id];
        });
        $employees = ViewUsersTalenta::whereIn('employee_id', $canonical->values()->unique())->get(['employee_id', 'first_name', 'last_name', 'branch', 'organization_name', 'employment_status'])->keyBy(fn ($u) => (string) $u->employee_id);
        $grouped = [];
        $label = fn ($status) => ['H' => 'Draft', 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'D' => 'Revise', 'X' => 'Cancel'][$status] ?? 'Draft';
        $add = function ($record, string $stage, $status) use (&$grouped, $canonical, $employees, $label) {
            foreach (array_unique(array_filter(array_map('trim', explode(',', (string) $record->employee_id)))) as $id) {
                $employeeId = $canonical->get($id, $id);
                $key = $employeeId.'|'.(string) $record->periode;
                $person = $employees->get($employeeId);
                if (!isset($grouped[$key])) {
                    $grouped[$key] = ['employee' => $person ? trim($person->first_name.' '.$person->last_name) : ($record->first_name ?? '') . ' ' . ($record->last_name ?? ''),
                        'employee_id' => $employeeId, 'period' => $record->periode, 'branch' => $record->branch ?: ($person->branch ?? ''),
                        'department' => $record->organization_name ?: ($person->organization_name ?? ''), 'employment_status' => $person->employment_status ?? '',
                        'planning_status' => null, 'monitoring_status' => null, 'year_end_status' => null];
                    if (trim($grouped[$key]['employee']) === '') $grouped[$key]['employee'] = $employeeId;
                }
                $column = $stage.'_status';
                if ($grouped[$key][$column] === null) $grouped[$key][$column] = $label($status);
            }
        };
        foreach ($planning as $row) {
            $status = $row->status === 'P' && (int) $row->periode < 2026 ? 'C' : $row->status;
            $add($row, 'planning', $status);
        }
        foreach ($appraisals as $row) {
            $doc = (string) $row->docid;
            if (str_starts_with($doc, 'MNR') || ctype_digit($doc)) $add($row, 'monitoring', $row->status_monitoring);
            if (str_starts_with($doc, 'YER') || ((str_starts_with($doc, 'MNR') || ctype_digit($doc)) && $row->status_monitoring === 'C')) $add($row, 'year_end', $row->status_yearendreview);
        }
        $rows = collect(array_values($grouped))->filter(function ($row) use ($search, $employeeStatus) {
            if ($employeeStatus && $row['employment_status'] !== $employeeStatus) return false;
            return $search === '' || str_contains(mb_strtolower(implode(' ', [$row['employee'], $row['employee_id'], $row['branch'], $row['department']])), $search);
        })->sort(function ($a, $b) {
            return ((int) $b['period'] <=> (int) $a['period']) ?: strcasecmp($a['employee'], $b['employee']) ?: strcmp($a['employee_id'], $b['employee_id']);
        })->values();
        $page = max(1, $currentPage ?? (int) request('page', 1));
        return response()->json(['data' => $rows->forPage($page, $perPage)->values(), 'total' => $rows->count(), 'last_page' => max(1, (int) ceil($rows->count() / $perPage)), 'page' => $page]);
    }

}
