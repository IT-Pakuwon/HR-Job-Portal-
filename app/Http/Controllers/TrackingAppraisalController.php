<?php

namespace App\Http\Controllers;

use App\Models\MsHrPeriode;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrApproval;
use App\Models\TrHrAppraisal;
use App\Models\ViewUsersTalenta;
use App\Services\HrApprovalIdentity;
use App\Services\PerformanceDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

class TrackingAppraisalController extends Controller
{
    public function index()
    {
        $periods = MsHrPeriode::orderByDesc('periode')->pluck('periode')->push((int) now('Asia/Jakarta')->year)->filter()->unique()->sortDesc()->values();
        $employmentStatuses = ViewUsersTalenta::whereNotNull('employment_status')->where('employment_status', '<>', '')->distinct()->orderBy('employment_status')->pluck('employment_status');
        return view('pages.performance-management.tracking', compact('periods', 'employmentStatuses'));
    }

    public function data(Request $request)
    {
        $input = $request->validate(['stage' => 'required|in:planning,monitoring,year-end', 'period' => 'nullable|integer|between:1900,2100', 'step' => 'nullable|in:0,1,2,3,4,5', 'employment_status' => 'nullable|string|max:100', 'search' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $stage = $input['stage']; $period = $input['period'] ?? null; $step = $input['step'] ?? null; $search = trim($input['search'] ?? '');
        if ($stage === 'planning' && $step === '0') {
            if (!$period) return response()->json(['data' => [], 'total' => 0, 'last_page' => 1, 'page' => 1]);
            $identifiers = MsHrTargetappraisalHdr::where('periode', $period)->pluck('employee_id')->flatMap(fn ($v) => explode(',', (string) $v))->map(fn ($v) => trim($v))->filter()->unique();
            $excluded = HrApprovalIdentity::npks($identifiers);
            $users = ViewUsersTalenta::where('status_talenta', 'Active')->whereNotIn('employee_id', $excluded)->whereNotNull('employee_id')
                ->whereDate('join_date', '<', $period.'-01-01')
                ->when($input['employment_status'] ?? null, fn ($q, $v) => $q->where('employment_status', $v))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw("concat_ws(' ', first_name, last_name) ILIKE ?", ['%'.$search.'%'])->orWhere('employee_id', 'ILIKE', '%'.$search.'%')->orWhere('organization_name', 'ILIKE', '%'.$search.'%')->orWhere('branch', 'ILIKE', '%'.$search.'%')))
                ->orderBy('first_name')->orderBy('employee_id')->paginate(15);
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
        $rows = $query->orderByRaw('periode DESC NULLS LAST')->orderByDesc($planning ? 'template_id' : 'docid')->orderByDesc('id')->paginate(15);
        $ids = $rows->getCollection()->flatMap(fn ($r) => array_map('trim', explode(',', (string) $r->employee_id)))->filter()->unique();
        $npks = HrApprovalIdentity::npks($ids); $users = ViewUsersTalenta::whereIn('employee_id', $npks)->get()->keyBy('employee_id');
        $usernameToNpk = \App\Models\User::whereIn('username', $ids)->get(['username','npk'])->groupBy('username')->map(fn ($group) => $group->pluck('npk')->filter()->unique())->filter(fn ($values) => $values->count() === 1)->map(fn ($values) => $values->first());
        $references = $rows->getCollection()->map(fn ($r) => $planning ? $r->template_id : ($stage === 'monitoring' ? PerformanceDocument::monitoring($r->docid) : PerformanceDocument::yearEnd($r->docid)));
        $doctype = $planning ? 'PLN' : ($stage === 'monitoring' ? 'MNR' : 'YER');
        $approvals = TrApproval::whereIn('refnbr', $references)->where('aprv_doctype', $doctype)->orderBy('aprv_leveling')->orderBy('id')->get()->groupBy('refnbr');
        $data = $rows->getCollection()->map(function ($r) use ($users, $usernameToNpk, $planning, $stage, $statusColumn, $approvals) {
            $people = collect(explode(',', (string) $r->employee_id))->map(fn ($id) => trim($id))->filter()->map(fn ($id) => $users->get($usernameToNpk->get($id, $id)))->filter();
            $docid = $planning ? $r->template_id : ($stage === 'monitoring' ? PerformanceDocument::monitoring($r->docid) : PerformanceDocument::yearEnd($r->docid));
            $lines = $approvals->get($docid, collect()); $active = $lines->first(fn ($line) => $line->status === 'P' && $line->aprv_datebefore !== null) ?: $lines->first();
            $status = $r->$statusColumn; if ($planning && $status === 'P' && (int) $r->periode < 2026) $status = 'C';
            return ['docid' => $docid, 'detail_url' => route($planning ? 'performance-management.appraisals.planning.show' : ($stage === 'monitoring' ? 'performance-management.appraisals.monitoring.show' : 'performance-management.appraisals.year-end.show'), ['hash' => Hashids::encode($r->id), 'tracking' => 1]), 'name' => $people->map(fn ($u) => trim($u->first_name.' '.$u->last_name))->filter()->join(', ') ?: ($planning ? $r->employee_id : trim($r->first_name.' '.$r->last_name)), 'period' => $r->periode, 'branch' => $r->branch ?: $people->pluck('branch')->filter()->unique()->join(', '), 'department' => $r->organization_name ?: $people->pluck('organization_name')->filter()->unique()->join(', '), 'employment_status' => $people->pluck('employment_status')->filter()->unique()->join(', '), 'join_date' => $people->pluck('join_date')->filter()->unique()->join(', '), 'approval' => $active?->aprv_name ?: '-', 'status' => ['H'=>'Draft','P'=>'On Progress','C'=>'Completed','R'=>'Rejected','D'=>'Revise','X'=>'Cancel'][$status] ?? 'Draft'];
        });
        return response()->json(['data' => $data, 'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'page' => $rows->currentPage()]);
    }

    public function detail(string $stage, string $hash)
    {
        abort_unless(in_array($stage, ['planning','monitoring','year-end'], true), 404);
        $ids = Hashids::decode($hash); abort_unless(count($ids) === 1 && Hashids::encode($ids[0]) === $hash, 404);
        $db = DB::connection('pgsql5'); $planning = $stage === 'planning';
        if ($planning) {
            $doc = MsHrTargetappraisalHdr::findOrFail($ids[0]); $ref = $doc->template_id;
            $kpis = $db->table('ms_hr_targetappraisal_det')->where('template_id', $ref)->orderBy('no')->get();
        } else {
            $query = TrHrAppraisal::query();
            if ($stage === 'monitoring') PerformanceDocument::monitoringQuery($query);
            else $query->where(fn ($q) => $q->where('docid', 'like', 'YER%')->orWhere(fn ($x) => PerformanceDocument::monitoringQuery($x)->where('status_monitoring', 'C')));
            $doc = $query->findOrFail($ids[0]); $ref = $doc->docid;
            $kpis = $db->table('tr_hr_performance')->where('docid', $ref)->orderBy('id')->get();
        }
        $aspects = $db->table('ms_hr_aspect')->whereIn('aspect_id', $kpis->pluck('aspect_id')->filter())->pluck('aspect_name', 'aspect_id');
        $uoms = $db->table('ms_hr_uom')->whereIn('uom_id', $kpis->pluck('uom_id')->filter())->pluck('uom_name', 'uom_id');
        $docid = $planning ? $ref : ($stage === 'monitoring' ? PerformanceDocument::monitoring($ref) : PerformanceDocument::yearEnd($ref));
        $competencies = $planning ? collect() : $db->table('tr_hr_competency')->where('docid', $ref)->orderBy('id')->get(['competency_descr', 'pencapaian_value', 'pencapaian_actual_value']);
        return response()->json(['docid' => $docid, 'period' => $doc->periode, 'employee' => $doc->employee_id, 'competencies' => $competencies, 'kpis' => $kpis->map(fn ($r) => ['aspect' => $aspects[$r->aspect_id] ?? $r->aspect_id, 'description' => $r->job_descr, 'indicator' => $r->indicator, 'target' => $r->target, 'uom' => $uoms[$r->uom_id] ?? $r->uom_id, 'weight' => $r->value_pct, 'monitoring' => $planning ? null : $r->monitoring_actual, 'actual' => $planning ? null : $r->actual]), 'development' => $db->table('tr_hr_development')->where('docid', $ref)->when($planning, fn ($q) => $q->where('revisi', $doc->revisi ?? 0))->orderBy('id')->get(['developmentarea_descr','developmentplan_descr','hasildevelopment'])]);
    }
}
