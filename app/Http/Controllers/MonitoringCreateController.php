<?php

namespace App\Http\Controllers;

use App\Models\MsHrPeriode;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrHrAppraisal;
use App\Models\ViewUsersTalenta;
use App\Services\HrApprovalIdentity;
use App\Services\PlanningActions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringCreateController extends Controller
{
    private function context(Request $request): array
    {
        $user = $request->user();
        $roles = \App\Models\SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        abort_unless(\App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()
            && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $today = now('Asia/Jakarta')->toDateString();
        $period = MsHrPeriode::where('status', 'A')->whereDate('monitoring_start', '<=', $today)->whereDate('monitoring_end', '>=', $today)->orderByDesc('periode')->first();
        abort_unless($period, 422, 'Periode monitoring belum dibuka.');
        return [$period, app(PlanningActions::class)->allowed($user)];
    }

    public function options(Request $request)
    {
        [$period, $allowed] = $this->context($request);
        $employees = ViewUsersTalenta::whereIn('employee_id', $allowed)->where('status_talenta', 'Active');
        if ($period->duedate) $employees->whereDate('join_date', '<', $period->duedate);
        $employees = $employees->orderBy('first_name')->get(['employee_id', 'first_name', 'last_name', 'organization_name', 'job_position']);
        $employees = $employees->filter(function ($employee) use ($period) {
            $ids = HrApprovalIdentity::identifiers(collect([$employee->employee_id]));
            return !TrHrAppraisal::where('docid', 'like', 'MNR%')->where('periode', $period->periode)->where(function ($q) use ($ids) {
                foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->exists();
        })->map(fn ($e) => ['id' => (string) $e->employee_id, 'name' => trim($e->first_name.' '.$e->last_name), 'organization' => $e->organization_name, 'position' => $e->job_position])->values();
        return response()->json(['year' => (string) $period->periode, 'start' => substr((string) $period->start, 0, 10), 'end' => substr((string) $period->end, 0, 10), 'employees' => $employees]);
    }

    public function employee(Request $request)
    {
        $data = $request->validate(['employee' => 'required|string']);
        [$period, $allowed] = $this->context($request);
        abort_unless($allowed->contains($data['employee']), 403);
        $query = ViewUsersTalenta::where('employee_id', $data['employee'])->where('status_talenta', 'Active');
        if ($period->duedate) $query->whereDate('join_date', '<', $period->duedate);
        $employee = $query->firstOrFail();
        $ids = HrApprovalIdentity::identifiers(collect([$data['employee']]));
        $match = function ($q) use ($ids) { foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]); };
        abort_if(TrHrAppraisal::where('docid', 'like', 'MNR%')->where('periode', $period->periode)->where($match)->exists(), 422, 'Monitoring untuk karyawan ini sudah dibuat.');
        $header = MsHrTargetappraisalHdr::where('periode', $period->periode)->where('template_id', 'like', 'PLN%')->where($match)->orderByDesc('id')->first();
        abort_unless($header, 422, 'Planning untuk karyawan ini belum dibuat.');
        abort_unless($header->status === 'C', 422, 'Planning belum selesai diapprove.');
        $db = DB::connection('pgsql5');
        $kpis = $db->table('ms_hr_targetappraisal_det as d')->leftJoin('ms_hr_aspect as a', 'a.aspect_id', '=', 'd.aspect_id')->leftJoin('ms_hr_uom as u', 'u.uom_id', '=', 'd.uom_id')->where('d.template_id', $header->template_id)->orderBy('d.no')->get(['d.no', 'd.job_descr', 'd.indicator', 'd.target', 'd.value_pct', 'a.aspect_name', 'u.uom_name']);
        abort_if($kpis->isEmpty(), 422, 'KPI pada Planning belum tersedia.');
        $competencies = $db->table('ms_hr_competency as c')->join('ms_hr_competency_joblevel as j', function ($join) { $join->on('c.competency_id', '=', 'j.competency_id')->on('c.group', '=', 'j.group'); })->join('ms_hr_legend_competency_joblevel as l', function ($join) { $join->on('j.competency_id', '=', 'l.competency_id')->on('j.group', '=', 'l.group')->on('j.competency_level', '=', 'l.competency_level'); })->where('c.status', 'A')->where('j.job_level', $employee->job_level)->where(function ($q) { $q->where(fn ($x) => $x->where('c.group', 'staff')->where('c.type', 4))->orWhere(fn ($x) => $x->where('c.group', 'manager')->whereIn('c.type', [5, 6])); })->orderBy('c.competency_id')->get(['c.competency_id', 'c.competency_name', 'c.type', 'j.competency_level', 'l.competency_level_name', 'l.legend_description']);
        $development = $db->table('tr_hr_development')->where('docid', $header->template_id)->get(['developmentarea_descr', 'developmentplan_descr', 'hasildevelopment']);
        return response()->json(['employee' => ['name' => trim($employee->first_name.' '.$employee->last_name), 'company' => $employee->branch, 'department' => $employee->organization_name, 'position' => $employee->job_position, 'level' => $employee->job_level], 'kpis' => $kpis, 'competencies' => $competencies, 'development' => $development]);
    }
}
