<?php

namespace App\Http\Controllers;

use App\Models\MsHrPeriode;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\TrHrAppraisal;
use App\Models\ViewUsersTalenta;
use App\Services\HrApprovalIdentity;
use App\Services\PlanningActions;
use App\Services\PerformanceDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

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
        $employeeIds = $employees->pluck('employee_id')->map(fn ($id) => (string) $id)->unique();
        $idToNpk = $employeeIds->mapWithKeys(fn ($id) => [$id => $id]);
        foreach (HrApprovalIdentity::usernames($employeeIds) as $npk => $username) $idToNpk->put($username, (string) $npk);
        $existingIds = collect();
        if ($idToNpk->isNotEmpty()) {
            $existingIds = PerformanceDocument::monitoringQuery(TrHrAppraisal::query())->where(fn ($q) => $q->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'))->where('periode', $period->periode)->where(function ($q) use ($idToNpk) {
                foreach ($idToNpk->keys() as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
            })->pluck('employee_id')->flatMap(fn ($value) => array_map('trim', explode(',', (string) $value)))->map(fn ($id) => $idToNpk->get($id))->filter()->unique();
        }
        // Only people whose Planning for this period is already approved can get a Monitoring.
        $plannedIds = collect();
        if ($idToNpk->isNotEmpty()) {
            $plannedIds = MsHrTargetappraisalHdr::where('periode', $period->periode)->where('template_id', 'like', 'PLN%')->where('status', 'C')->where(function ($q) use ($idToNpk) {
                foreach ($idToNpk->keys() as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\s*,\s*'))", [$id]);
            })->pluck('employee_id')->flatMap(fn ($value) => array_map('trim', explode(',', (string) $value)))->map(fn ($id) => $idToNpk->get($id))->filter()->unique();
        }
        $employees = $employees->reject(fn ($employee) => $existingIds->contains((string) $employee->employee_id))
            ->filter(fn ($employee) => $plannedIds->contains((string) $employee->employee_id))
            ->map(fn ($e) => ['id' => (string) $e->employee_id, 'name' => trim($e->first_name.' '.$e->last_name), 'organization' => $e->organization_name, 'position' => $e->job_position])->values();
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
        abort_if(PerformanceDocument::monitoringQuery(TrHrAppraisal::query())->where(fn ($q) => $q->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'))->where('periode', $period->periode)->where($match)->exists(), 422, 'Monitoring untuk karyawan ini sudah dibuat.');
        $header = MsHrTargetappraisalHdr::where('periode', $period->periode)->where('template_id', 'like', 'PLN%')->where($match)->orderByDesc('id')->first();
        abort_unless($header, 422, 'Planning untuk karyawan ini belum dibuat.');
        abort_unless($header->status === 'C', 422, 'Planning belum selesai diapprove.');
        $db = DB::connection('pgsql5');
        $kpis = $db->table('ms_hr_targetappraisal_det as d')->leftJoin('ms_hr_aspect as a', 'a.aspect_id', '=', 'd.aspect_id')->leftJoin('ms_hr_uom as u', 'u.uom_id', '=', 'd.uom_id')->where('d.template_id', $header->template_id)->orderBy('d.no')->orderBy('d.id')->get(['d.id', 'd.no', 'd.aspect_id', 'd.uom_id', 'd.polarisasi', 'd.job_descr', 'd.indicator', 'd.target', 'd.value_pct', 'a.aspect_name', 'u.uom_name']);
        abort_if($kpis->isEmpty(), 422, 'KPI pada Planning belum tersedia.');
        $competencies = $db->table('ms_hr_competency as c')->join('ms_hr_competency_joblevel as j', function ($join) { $join->on('c.competency_id', '=', 'j.competency_id')->on('c.group', '=', 'j.group'); })->join('ms_hr_legend_competency_joblevel as l', function ($join) { $join->on('j.competency_id', '=', 'l.competency_id')->on('j.group', '=', 'l.group')->on('j.competency_level', '=', 'l.competency_level'); })->where('c.status', 'A')->where('j.job_level', $employee->job_level)->where(function ($q) { $q->where(fn ($x) => $x->where('c.group', 'staff')->where('c.type', 4))->orWhere(fn ($x) => $x->where('c.group', 'manager')->whereIn('c.type', [5, 6])); })->orderBy('c.competency_id')->get(['c.competency_id', 'c.competency_name', 'c.type', 'j.competency_level', 'l.competency_level_name', 'l.legend_description']);
        $development = $db->table('tr_hr_development')->where('docid', $header->template_id)->get(['developmentarea_descr', 'developmentplan_descr', 'hasildevelopment']);
        return response()->json(['employee' => ['name' => trim($employee->first_name.' '.$employee->last_name), 'company' => $employee->branch, 'department' => $employee->organization_name, 'position' => $employee->job_position, 'level' => $employee->job_level], 'kpis' => $kpis, 'competencies' => $competencies, 'development' => $development]);
    }

    public function store(Request $request)
    {
        $input = $request->validate(['employee' => 'required|string', 'start' => 'required|date', 'end' => 'required|date|after_or_equal:start', 'comment' => 'nullable|string', 'kpis' => 'required|array|min:1', 'kpis.*' => 'nullable|numeric|min:0', 'kpi_ids' => 'required|array', 'kpi_ids.*' => 'required|integer', 'competencies' => 'present|array', 'competencies.*' => 'nullable|numeric|min:0', 'competency_ids' => 'present|array', 'competency_ids.*' => 'required|string', 'submit_approval' => 'boolean']);
        [$period] = $this->context($request);
        $lookup = Request::create('/', 'GET', ['employee' => $input['employee']]);
        $lookup->setUserResolver(fn () => $request->user());
        $source = $this->employee($lookup)->getData(true);
        if (count($input['kpis']) !== count($source['kpis']) || count($input['competencies']) !== count($source['competencies']) || array_map('strval', $input['kpi_ids']) !== array_map('strval', array_column($source['kpis'], 'id')) || $input['competency_ids'] !== array_column($source['competencies'], 'competency_id')) throw ValidationException::withMessages(['kpis' => 'Data KPI atau kompetensi berubah. Muat ulang formulir.']);
        $submit = (bool) ($input['submit_approval'] ?? false);
        if ($submit && (collect($input['kpis'])->contains(fn ($v) => $v === null || $v === '') || collect($input['competencies'])->contains(fn ($v) => $v === null || $v === '' || (float) $v <= 0))) throw ValidationException::withMessages(['kpis' => 'Lengkapi pencapaian KPI dan kompetensi sebelum submit. Pencapaian kompetensi harus lebih dari 0.']);
        $user = $request->user();
        $username = HrApprovalIdentity::usernames(collect([$input['employee']]))->get($input['employee']);
        if (!$username) throw ValidationException::withMessages(['employee' => 'Username karyawan tidak ditemukan atau tidak unik.']);
        $approvers = [];
        if ($submit) {
            foreach (['origin_cpny_id', 'origin_department_id'] as $field) if (!trim((string) $user->$field) || mb_strlen($user->$field) > 10 || str_contains($user->$field, ',')) throw ValidationException::withMessages(['employee' => 'Company atau department asal pengguna tidak valid.']);
            $lines = \App\Models\MsHrApproval::where('status', 'A')->whereIn('employee_id', [$input['employee'], $username])->get();
            if ($lines->count() !== 1 || !trim((string) $lines->first()->approval_line1)) throw ValidationException::withMessages(['employee' => 'Jalur approval tidak tersedia atau tidak unik.']);
            $empty = false;
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) {
                $value = trim((string) $lines->first()->$column);
                if ($value === '') { $empty = true; continue; }
                if ($empty) throw ValidationException::withMessages(['employee' => 'Jalur approval tidak berurutan.']);
                $accounts = \App\Models\User::where('status', 'A')->where(fn ($q) => $q->where('username', $value)->orWhere('npk', $value))->get(['username', 'name']);
                if ($accounts->pluck('username')->unique()->count() !== 1) throw ValidationException::withMessages(['employee' => 'Approver tidak ditemukan atau tidak unik.']);
                $approvers[] = $accounts->first();
            }
        }
        $employee = ViewUsersTalenta::where('employee_id', $input['employee'])->firstOrFail();
        $db = DB::connection('pgsql5'); $approvalDb = DB::connection('pgsql2'); $created = null;
        $approvalDb->beginTransaction();
        try {
            $db->transaction(function () use ($db, $approvalDb, $input, $source, $user, $username, $employee, $period, $submit, $approvers, &$created) {
                $db->select("select pg_advisory_xact_lock(hashtext('performance_monitoring_create'))");
                $ids = HrApprovalIdentity::identifiers(collect([$input['employee']]));
                if (PerformanceDocument::monitoringQuery($db->table('tr_hr_appraisal'))->where(fn ($q) => $q->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'))->where('periode', $period->periode)->where(function ($q) use ($ids) { foreach ($ids as $id) $q->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]); })->exists()) throw ValidationException::withMessages(['employee' => 'Monitoring untuk karyawan ini sudah dibuat.']);
                $year = (int) now('Asia/Jakarta')->year;
                $docid = app(\App\Services\PerformanceNumber::class)->next('PM', $year, $user->username, fn ($id) =>
                    $db->table('tr_hr_appraisal')->whereIn('docid', [$id, 'MNR'.$id, 'YER'.$id])->exists()
                    || $approvalDb->table('tr_approval')->whereIn('refnbr', ['MNR'.$id, 'YER'.$id])->exists());
                $audit = ['created_user' => $user->username, 'updated_user' => $user->username, 'created_at' => now(), 'updated_at' => now()];
                $id = $db->table('tr_hr_appraisal')->insertGetId($audit + ['docid' => $docid, 'revisi' => 0, 'docdate' => now()->toDateString(), 'periode' => $period->periode, 'start_periode' => $input['start'], 'end_periode' => $input['end'], 'employee_id' => $username, 'user_id' => $employee->user_id, 'first_name' => $employee->first_name, 'last_name' => $employee->last_name, 'branch' => $employee->branch, 'organization_name' => $employee->organization_name, 'job_position' => $employee->job_position, 'job_level' => $employee->job_level, 'employee_comment' => $input['comment'] ?? null, 'status_monitoring' => $submit ? 'P' : 'H']);
                foreach ($source['kpis'] as $i => $row) $db->table('tr_hr_performance')->insert($audit + ['docid' => $docid, 'revisi' => 0, 'aspect_id' => $row['aspect_id'], 'job_descr' => $row['job_descr'], 'indicator' => $row['indicator'], 'target' => $row['target'], 'uom_id' => $row['uom_id'], 'value_pct' => $row['value_pct'], 'polarisasi' => $row['polarisasi'], 'monitoring_actual' => $input['kpis'][$i]]);
                foreach ($source['competencies'] as $i => $row) $db->table('tr_hr_competency')->insert($audit + ['docid' => $docid, 'revisi' => 0, 'competency_id' => $row['competency_id'], 'competency_descr' => $row['competency_name'], 'value_pct' => 20, 'pencapaian_value' => $input['competencies'][$i]]);
                foreach ($source['development'] as $row) $db->table('tr_hr_development')->insert($audit + ['docid' => $docid, 'revisi' => 0] + $row);
                if ($submit) foreach ($approvers as $i => $approver) \App\Models\TrApproval::create(['refnbr' => PerformanceDocument::monitoring($docid), 'aprv_leveling' => $i + 1, 'aprv_doctype' => 'MNR', 'aprv_cpnyid' => $user->origin_cpny_id, 'aprv_departementid' => $user->origin_department_id, 'aprv_username' => $approver->username, 'aprv_name' => $approver->name, 'aprv_type' => 'Normal', 'aprv_datebefore' => $i === 0 ? now() : null, 'status' => 'P', 'created_by' => $user->username]);
                $created = ['id' => $id, 'docid' => $docid];
            });
            $approvalDb->commit();
        } catch (\Throwable $e) {
            if ($approvalDb->transactionLevel()) $approvalDb->rollBack();
            if ($created) $db->table('tr_hr_appraisal')->where('id', $created['id'])->update(['status_monitoring' => 'H']);
            throw $e;
        }
        $warning = false;
        if ($submit) try { $warning = !app(ApprovalController::class)->notifyFirstApprover(PerformanceDocument::monitoring($created['docid']), 'MNR', 'P', 'Performance Monitoring', route('performance-management.appraisals.monitoring.show', Hashids::encode($created['id'])), ['createdby' => $user->username, 'info' => 'Monitoring '.$period->periode]); } catch (\Throwable $e) { report($e); $warning = true; }
        return response()->json(['message' => $submit ? 'Monitoring berhasil dikirim untuk approval.' : 'Monitoring berhasil disimpan sebagai draft.', 'email_warning' => $warning]);
    }
}
