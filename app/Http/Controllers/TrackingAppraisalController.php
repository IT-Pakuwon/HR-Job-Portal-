<?php

namespace App\Http\Controllers;

use App\Models\MsHrPeriode;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrHrAppraisal;
use App\Models\ViewUsersTalenta;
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
        $reportMode = false;
        return view('pages.performance-management.tracking', compact('periods', 'employmentStatuses', 'reportMode'));
    }

    public function data(Request $request, \App\Services\AppraisalTrackingData $data)
    {
        return $data->data($request);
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
