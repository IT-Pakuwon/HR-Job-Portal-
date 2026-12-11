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
        $roles = \App\Models\SysUserRole::where('username', auth()->user()->username)->where('status', 'A')->select('role_id');
        $canReopen = \App\Models\SysAccessRight::whereIn('role_id', $roles)->where('screen_id', 'PERFORMANCE_MASTER_DATA')->where('access_name', 'EDIT')->where('access_right', true)->where('status', 'A')->exists();
        return view('pages.performance-management.tracking', compact('periods', 'employmentStatuses', 'reportMode', 'canReopen'));
    }

    public function data(Request $request, \App\Services\AppraisalTrackingData $data)
    {
        return $data->data($request);
    }

    public function reopen(Request $request)
    {
        $data = $request->validate(['employee_id' => 'required|string|max:100', 'period' => 'required|integer|between:1900,2100']);
        $employee = trim($data['employee_id']);
        $npks = \App\Services\HrApprovalIdentity::npks(collect([$employee]));
        $identifiers = \App\Services\HrApprovalIdentity::identifiers($npks)->push($employee)->filter()->unique()->values();
        $match = function ($query) use ($identifiers) {
            $query->whereRaw('1 = 0');
            foreach ($identifiers as $id) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
        };
        $hr = DB::connection('pgsql5'); $approval = DB::connection('pgsql2');
        $approval->beginTransaction();
        try {
            $count = $hr->transaction(function () use ($hr, $approval, $data, $npks, $match, $request) {
                $hr->select("select pg_advisory_xact_lock(hashtext('performance_planning_create'))");
                $planning = MsHrTargetappraisalHdr::where('periode', $data['period'])->where($match)->lockForUpdate()->get();
                $appraisals = TrHrAppraisal::where('periode', $data['period'])->where($match)->lockForUpdate()->get();
                if ($planning->isEmpty() && $appraisals->isEmpty()) abort(404, 'Dokumen karyawan tidak ditemukan.');
                $raw = $planning->concat($appraisals)->flatMap(fn ($doc) => explode(',', (string) $doc->employee_id))->map(fn ($id) => trim($id))->filter()->unique();
                if (\App\Services\HrApprovalIdentity::npks($raw)->diff($npks)->isNotEmpty()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['employee_id' => 'Ada dokumen yang digunakan bersama karyawan lain. Reopen tidak dapat dilakukan per karyawan untuk dokumen tersebut.']);
                }
                $username = $request->user()->username;
                $planningRefs = $planning->pluck('template_id')->filter()->unique()->values();
                $monitoringRefs = $appraisals->pluck('docid')->filter()->map(fn ($id) => PerformanceDocument::monitoring((string) $id))->unique()->values();
                $yearEndRefs = $appraisals->pluck('docid')->filter()->map(fn ($id) => PerformanceDocument::yearEnd((string) $id))->unique()->values();
                foreach (['PLN' => $planningRefs, 'MNR' => $monitoringRefs, 'YER' => $yearEndRefs] as $type => $refs) {
                    if ($refs->isNotEmpty()) $approval->table('tr_approval')->where('aprv_doctype', $type)->whereIn('refnbr', $refs)->where('status', 'P')->update(['status' => 'X', 'updated_by' => $username, 'updated_at' => now()]);
                }
                if ($planning->isNotEmpty()) MsHrTargetappraisalHdr::whereIn('id', $planning->pluck('id'))->update(['status' => 'X', 'updated_user' => $username, 'updated_at' => now()]);
                if ($appraisals->isNotEmpty()) TrHrAppraisal::whereIn('id', $appraisals->pluck('id'))->update(['status_monitoring' => 'X', 'status_yearendreview' => 'X', 'updated_user' => $username, 'updated_at' => now()]);
                return $planning->count() + $appraisals->count();
            });
            $approval->commit();
        } catch (\Throwable $e) {
            if ($approval->transactionLevel()) $approval->rollBack();
            throw $e;
        }
        return response()->json(['message' => "Reopen berhasil. {$count} dokumen dibatalkan dan Planning dapat dibuat kembali sesuai periode aktif."]);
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
