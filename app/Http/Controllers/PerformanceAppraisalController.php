<?php

namespace App\Http\Controllers;

use App\Models\MsHrApproval;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\ViewUsersTalenta;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

class PerformanceAppraisalController extends Controller
{
    public function index()
    {
        $planning = null;
        $planningError = false;
        $names = collect();
        $employees = collect();
        $aspects = collect();
        $uoms = collect();
        $periods = collect();
        $competencies = collect();
        $approvalLines = collect();
        $unavailableByYear = [];
        $monitoring = null;
        $monitoringError = false;
        $planningYears = $monitoringYears = $yearEndYears = collect();
        $planningPeriod = request()->query('planning_period');
        $monitoringPeriod = request()->query('monitoring_period');
        $yearEndPeriod = request()->query('year_end_period');
        // Default to the current year; an explicit empty value ("Semua periode") means all years.
        foreach (['planning_period' => 'planningPeriod', 'monitoring_period' => 'monitoringPeriod', 'year_end_period' => 'yearEndPeriod'] as $queryKey => $periodName) {
            if (!request()->query->has($queryKey)) $$periodName = (string) now('Asia/Jakarta')->year;
            if (!is_string($$periodName) || !preg_match('/^\d{4}$/', $$periodName)) $$periodName = null;
            request()->query->set($queryKey, $$periodName ?? '');
        }
        $npk = trim((string) auth()->user()->npk);
        $username = trim((string) auth()->user()->username);

        try {
            $employeeIds = collect();
            if ($npk !== '') {
                $employeeIds = \App\Services\HrApprovalIdentity::npks(MsHrApproval::where(function ($query) use ($npk, $username) {
                    foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) {
                        $query->orWhereIn($column, array_filter([$npk, $username]));
                    }
                })->pluck('employee_id'))->push($npk)->filter()->unique()->values();
            }

            $planningIdentifiers = \App\Services\HrApprovalIdentity::identifiers($employeeIds);
            $planningQuery = MsHrTargetappraisalHdr::query()
                ->where(fn ($query) => $query->whereNull('status')->orWhere('status', '<>', 'X'))
                ->where(function ($query) use ($planningIdentifiers) {
                    if ($planningIdentifiers->isEmpty()) {
                        $query->whereRaw('1 = 0');
                    }
                    foreach ($planningIdentifiers as $employeeId) {
                        $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [(string) $employeeId]);
                    }
                });
            $planningYears = (clone $planningQuery)->whereNotNull('periode')->distinct()->orderByDesc('periode')->pluck('periode');
            $planning = (clone $planningQuery)->when(is_scalar($planningPeriod) && $planningPeriod !== '', fn ($q) => $q->where('periode', $planningPeriod))
                ->orderByRaw('periode DESC NULLS LAST')->orderByDesc('template_id')->orderByDesc('id')->paginate(15)->withQueryString()->appends(['tab' => 'planning']);

            $ids = $planning->getCollection()->flatMap(fn ($row) => array_map('trim', explode(',', (string) $row->employee_id)))
                ->filter()->unique()->values();
            if ($ids->isNotEmpty()) {
                $resolvedIds = \App\Services\HrApprovalIdentity::npks($ids);
                $names = ViewUsersTalenta::whereIn('employee_id', $resolvedIds)->get(['employee_id', 'first_name', 'last_name'])
                    ->mapWithKeys(fn ($employee) => [$employee->employee_id => trim($employee->first_name.' '.$employee->last_name)]);
                foreach (\App\Services\HrApprovalIdentity::usernames($resolvedIds) as $id => $login) if ($names->has($id)) $names->put($login, $names->get($id));
            }
            $employees = ViewUsersTalenta::whereIn('employee_id', $employeeIds)->where('status_talenta', 'Active')
                ->orderBy('first_name')->get(['employee_id', 'first_name', 'last_name', 'job_level']);
            $employeeNpks = $employees->pluck('employee_id')->map(fn ($id) => (string) $id)->unique()->values();
            $employeeUsernames = \App\Services\HrApprovalIdentity::usernames($employeeNpks);
            $idToNpk = $employeeNpks->mapWithKeys(fn ($id) => [$id => $id]);
            foreach ($employeeUsernames as $id => $login) $idToNpk->put($login, (string) $id);
            if ($idToNpk->isNotEmpty()) {
                $existing = MsHrTargetappraisalHdr::query()->where(function ($query) use ($idToNpk) {
                    foreach ($idToNpk->keys() as $identifier) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [(string) $identifier]);
                })->where(fn ($query) => $query->whereNull('status')->orWhereNotIn('status', ['R', 'X']))->get(['employee_id', 'periode']);
                foreach ($existing as $header) {
                    foreach (explode(',', (string) $header->employee_id) as $identifier) {
                        $employeeId = $idToNpk->get(trim($identifier));
                        if ($employeeId !== null) $unavailableByYear[(string) $header->periode][(string) $employeeId] = true;
                    }
                }
            }
            $approvalLines = MsHrApproval::whereIn('employee_id', \App\Services\HrApprovalIdentity::identifiers($employees->pluck('employee_id')))->where('status', 'A')->get(['employee_id', 'approval_line1', 'approval_line2', 'approval_line3', 'approval_line4']);
            $approverIds = $approvalLines->flatMap(fn ($line) => [$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->unique();
            $approvers = \App\Models\User::whereIn('username', $approverIds)->orWhereIn('npk', $approverIds)->get(['username', 'npk', 'name']);
            $approverNames = collect();
            foreach ($approvers as $approver) {
                if ($approver->username) $approverNames->put($approver->username, $approver->name);
                if ($approver->npk) $approverNames->put($approver->npk, $approver->name);
            }
            $approvalLines = $approvalLines->mapWithKeys(fn ($line) => [$idToNpk->get((string) $line->employee_id, (string) $line->employee_id) => collect([$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->map(fn ($id) => ['id' => $id, 'name' => $approverNames->get($id) ?: $id])->values()]);
            $aspects = \App\Models\MsHrAspect::where('status', 'A')->orderBy('aspect_name')->get();
            $uoms = \App\Models\MsHrUom::where('status', 'A')->orderBy('uom_name')->get();
            $periods = \App\Models\MsHrPeriode::where('status', 'A')->orderByDesc('periode')->get();
            $permissions = app(\App\Services\PlanningActions::class)->listPermissions($planning->getCollection(), $employeeIds);
            foreach ($planning as $header) {
                $header->can_delete = $permissions[$header->id]['delete'];
                $header->can_copy = $permissions[$header->id]['copy'];
            }
            $levels = $employees->pluck('job_level')->filter()->unique()->values();
            if ($levels->isNotEmpty()) {
                $competencies = \Illuminate\Support\Facades\DB::connection('pgsql5')->table('ms_hr_competency as c')
                    ->join('ms_hr_competency_joblevel as j', function ($join) {
                        $join->on('c.competency_id', '=', 'j.competency_id')->on('c.group', '=', 'j.group');
                    })->join('ms_hr_legend_competency_joblevel as l', function ($join) {
                        $join->on('j.competency_id', '=', 'l.competency_id')->on('j.group', '=', 'l.group')->on('j.competency_level', '=', 'l.competency_level');
                    })->where('c.status', 'A')->whereIn('j.job_level', $levels)
                    ->where(function ($query) {
                        $query->where(fn ($q) => $q->where('c.group', 'staff')->where('c.type', 4))
                            ->orWhere(fn ($q) => $q->where('c.group', 'manager')->whereIn('c.type', [5, 6]));
                    })->orderBy('c.competency_id')
                    ->get(['j.job_level', 'c.competency_id', 'c.competency_name', 'c.group', 'c.type', 'j.competency_level', 'l.competency_level_name', 'l.legend_description']);
            }
        } catch (\Throwable $exception) {
            Log::warning('Unable to load performance planning list', ['exception' => $exception]);
            $planningError = true;
        }

        try {
            $monitoringQuery = app(\App\Services\MonitoringVisibility::class)->query(auth()->user())
                ->where(fn ($query) => $query->whereNull('status_monitoring')->orWhere('status_monitoring', '<>', 'X'));
            $monitoringYears = (clone $monitoringQuery)->whereNotNull('periode')->distinct()->orderByDesc('periode')->pluck('periode');
            $monitoring = (clone $monitoringQuery)->when(is_scalar($monitoringPeriod) && $monitoringPeriod !== '', fn ($q) => $q->where('periode', $monitoringPeriod))
                ->orderByRaw('periode DESC NULLS LAST')->orderByRaw("regexp_replace(docid, '^(MNR|YER)', '') DESC")->orderByDesc('id')
                ->paginate(15, ['*'], 'monitoring_page')->withQueryString()->appends(['tab' => 'monitoring']);
        } catch (\Throwable $exception) {
            Log::warning('Unable to load performance monitoring list', ['exception' => $exception]);
            $monitoringError = true;
        }

        $yearEnd = null; $yearEndError = false; $yearEndCandidates = collect();
        try {
            $yearEndQuery = app(\App\Services\YearEndVisibility::class)->query(auth()->user())
                ->where(fn ($query) => $query->whereNull('status_yearendreview')->orWhere('status_yearendreview', '<>', 'X'));
            $yearEndCandidates = (clone $yearEndQuery)->where('status_yearendreview', 'H')->where('status_monitoring', 'C')->orderBy('first_name')->get(['id', 'docid', 'first_name', 'last_name', 'employee_id', 'periode']);
            $yearEndYears = (clone $yearEndQuery)->whereNotNull('periode')->distinct()->orderByDesc('periode')->pluck('periode');
            $yearEnd = (clone $yearEndQuery)->when(is_scalar($yearEndPeriod) && $yearEndPeriod !== '', fn ($q) => $q->where('periode', $yearEndPeriod))
                ->orderByRaw('periode DESC NULLS LAST')->orderByRaw("regexp_replace(docid, '^(MNR|YER)', '') DESC")->orderByDesc('id')
                ->paginate(15, ['*'], 'year_end_page')->withQueryString()->appends(['tab' => 'year-end']);
        } catch (\Throwable $exception) {
            Log::warning('Unable to load year-end review list', ['exception' => $exception]);
            $yearEndError = true;
        }

        return view('pages.performance-management.appraisals', compact('planning', 'planningError', 'names', 'employees', 'aspects', 'uoms', 'periods', 'competencies', 'approvalLines', 'monitoring', 'monitoringError', 'yearEnd', 'yearEndError', 'yearEndCandidates', 'unavailableByYear', 'planningYears', 'monitoringYears', 'yearEndYears'));
    }

    private function planningForAction(Request $request, string $hash)
    {
        $user = $request->user();
        $roles = \App\Models\SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        abort_unless(\App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()
            && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $ids = Hashids::decode($hash);
        abort_unless(count($ids) === 1 && Hashids::encode($ids[0]) === $hash, 404);
        $header = MsHrTargetappraisalHdr::findOrFail($ids[0]);
        $allowed = app(\App\Services\PlanningActions::class)->allowed($user);
        abort_if(app(\App\Services\PlanningActions::class)->employees($header)->intersect($allowed)->isEmpty(), 403);
        return [$header, $allowed];
    }

    public function copyPlanning(Request $request, string $hash)
    {
        [$header, $allowed] = $this->planningForAction($request, $hash);
        $employees = app(\App\Services\PlanningActions::class)->copyEmployees($header, $allowed);
        $employees = ViewUsersTalenta::whereIn('employee_id', $employees)->where('status_talenta', 'Active')->pluck('employee_id')->map(fn ($id) => (string) $id);
        abort_if($employees->isEmpty(), 422, 'Template tidak tersedia untuk disalin pada periode berikutnya.');
        $db = DB::connection('pgsql5');
        $rows = $db->table('ms_hr_targetappraisal_det')->where('template_id', $header->template_id)->orderBy('no')->get()->map(fn ($row, $index) => [
            'id' => $index + 1, 'aspect' => (string) $row->aspect_id, 'description' => $row->job_descr, 'indicator' => $row->indicator,
            'target' => $row->target, 'uom' => (string) $row->uom_id, 'weight' => (float) $row->value_pct,
        ]);
        $development = $db->table('tr_hr_development')->where('docid', $header->template_id)->get()->map(fn ($row, $index) => [
            'id' => $index + 1, 'area' => $row->developmentarea_descr, 'plan' => $row->developmentplan_descr, 'result' => $row->hasildevelopment,
        ]);
        return response()->json(['year' => (string) ((int) $header->periode + 1), 'employees' => $employees->values(), 'rows' => $rows, 'development' => $development]);
    }

    public function deletePlanning(Request $request, string $hash)
    {
        [$header, $allowed] = $this->planningForAction($request, $hash);
        $policy = app(\App\Services\PlanningActions::class);
        $db = DB::connection('pgsql5');
        $approvalDb = DB::connection('pgsql2');
        $approvalDb->beginTransaction();
        try {
            $db->transaction(function () use ($db, $header, $allowed, $policy, $request) {
                $db->select("select pg_advisory_xact_lock(hashtext('performance_planning_create'))");
                $locked = MsHrTargetappraisalHdr::whereKey($header->id)->lockForUpdate()->firstOrFail();
                abort_if($locked->status === 'X', 422, 'Planning sudah dihapus.');
                abort_unless($policy->canDelete($locked, $allowed), 422, 'Planning tidak dapat dihapus karena sudah digunakan untuk Monitoring atau Year-End.');
                \App\Models\TrApproval::where('refnbr', $locked->template_id)->where('aprv_doctype', 'PLN')->where('status', 'P')->update(['status' => 'X', 'updated_by' => $request->user()->username]);
                $locked->status = 'X';
                $locked->updated_user = $request->user()->username;
                $locked->save();
            });
            $approvalDb->commit();
        } catch (\Throwable $exception) {
            if ($approvalDb->transactionLevel()) $approvalDb->rollBack();
            throw $exception;
        }
        return response()->json(['message' => 'Planning berhasil dihapus.']);
    }

    public function storeDraft(Request $request)
    {
        $user = $request->user();
        $roles = \App\Models\SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        abort_unless(\App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()
            && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $data = $request->validate([
            'employees' => 'required|array|min:1', 'employees.*' => 'required|string|distinct',
            'year' => 'required|integer', 'rows' => 'required|array|min:1',
            'rows.*.aspect' => 'required|string', 'rows.*.description' => 'required|string', 'rows.*.indicator' => 'required|string',
            'rows.*.target' => 'required|numeric|gt:0', 'rows.*.uom' => 'required|string', 'rows.*.weight' => 'required|numeric|gt:0|max:100',
            'development' => 'array', 'development.*.area' => 'nullable|string', 'development.*.plan' => 'nullable|string', 'development.*.result' => 'nullable|string',
            'submit_approval' => 'boolean',
        ]);
        if (abs(collect($data['rows'])->sum('weight') - 100) > 0.001) {
            throw ValidationException::withMessages(['rows' => 'Total bobot KPI harus 100%.']);
        }
        foreach ($data['development'] ?? [] as $row) {
            $filled = collect([$row['area'] ?? '', $row['plan'] ?? '', $row['result'] ?? ''])->filter(fn ($value) => trim($value) !== '')->count();
            if ($filled && $filled !== 3) throw ValidationException::withMessages(['development' => 'Lengkapi seluruh kolom pada setiap baris IDP.']);
        }
        $npk = trim((string) $user->npk);
        abort_if($npk === '', 403);
        $allowed = \App\Services\HrApprovalIdentity::npks(MsHrApproval::where(function ($q) use ($npk, $user) {
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) $q->orWhereIn($column, array_filter([$npk, $user->username]));
        })->pluck('employee_id'))->push($npk)->map(fn ($id) => (string) $id);
        $employeeSnapshots = ViewUsersTalenta::whereIn('employee_id', $data['employees'])->where('status_talenta', 'Active')->get(['employee_id', 'branch', 'organization_name', 'job_position', 'job_level'])->groupBy(fn ($employee) => (string) $employee->employee_id);
        abort_if(collect($data['employees'])->diff($allowed)->isNotEmpty() || collect($data['employees'])->diff($employeeSnapshots->keys())->isNotEmpty(), 403);
        if ($employeeSnapshots->contains(fn ($rows) => $rows->count() !== 1)) throw ValidationException::withMessages(['employees' => 'Data karyawan tidak unik. Hubungi administrator.']);
        $usernames = \App\Services\HrApprovalIdentity::usernames(collect($data['employees']));
        if (collect($data['employees'])->diff($usernames->keys())->isNotEmpty()) throw ValidationException::withMessages(['employees' => 'Username karyawan tidak ditemukan atau tidak unik. Hubungi administrator.']);
        if (!\App\Models\MsHrPeriode::where('periode', $data['year'])->where('status', 'A')->exists()) throw ValidationException::withMessages(['year' => 'Periode tidak aktif atau tidak tersedia.']);
        if (collect($data['rows'])->pluck('aspect')->diff(\App\Models\MsHrAspect::where('status', 'A')->pluck('aspect_id'))->isNotEmpty() || collect($data['rows'])->pluck('uom')->diff(\App\Models\MsHrUom::where('status', 'A')->pluck('uom_id'))->isNotEmpty()) throw ValidationException::withMessages(['rows' => 'Aspek atau UOM tidak valid.']);
        $submit = (bool) ($data['submit_approval'] ?? false);
        $approvalByEmployee = [];
        if ($submit) {
            $originCompany = trim((string) $user->origin_cpny_id);
            $originDepartment = trim((string) $user->origin_department_id);
            if ($originCompany === '' || $originDepartment === '' || mb_strlen($originCompany) > 10 || mb_strlen($originDepartment) > 10 || str_contains($originCompany, ',') || str_contains($originDepartment, ',')) {
                throw ValidationException::withMessages(['employees' => 'Company atau department asal pengguna belum tersedia atau tidak valid. Hubungi administrator.']);
            }
            foreach ($data['employees'] as $employee) {
                $matches = MsHrApproval::where('status', 'A')->whereIn('employee_id', [$employee, $usernames[$employee]])->get();
                if ($matches->count() !== 1 || !trim((string) $matches->first()->approval_line1)) throw ValidationException::withMessages(['employees' => "Jalur approval untuk {$employee} tidak tersedia atau tidak unik."]);
                $chain = collect([$matches->first()->approval_line1, $matches->first()->approval_line2, $matches->first()->approval_line3, $matches->first()->approval_line4])->map(fn ($value) => trim((string) $value));
                $emptySeen = false; $resolved = [];
                foreach ($chain as $value) {
                    if ($value === '') { $emptySeen = true; continue; }
                    if ($emptySeen) throw ValidationException::withMessages(['employees' => "Jalur approval {$employee} tidak berurutan."]);
                    $accounts = \App\Models\User::where('status', 'A')->where(fn ($q) => $q->where('username', $value)->orWhere('npk', $value))->get(['username', 'name']);
                    if ($accounts->pluck('username')->unique()->count() !== 1) throw ValidationException::withMessages(['employees' => "Approver {$value} tidak ditemukan atau tidak unik."]);
                    $resolved[] = $accounts->first();
                }
                $approvalByEmployee[$employee] = $resolved;
            }
        }
        $db = DB::connection('pgsql5');
        $created = [];
        $approvalDb = DB::connection('pgsql2');
        $approvalDb->beginTransaction();
        try {
        $db->transaction(function () use ($db, $approvalDb, $data, $npk, $usernames, $employeeSnapshots, $submit, $approvalByEmployee, $user, &$created) {
            $db->select("select pg_advisory_xact_lock(hashtext('performance_planning_create'))");
            foreach ($data['employees'] as $employee) {
                if ($db->table('ms_hr_targetappraisal_hdr')->where('periode', $data['year'])->where(fn ($query) => $query->whereNull('status')->orWhereNotIn('status', ['R', 'X']))->where(function ($query) use ($employee, $usernames) {
                    foreach ([$employee, $usernames[$employee]] as $identifier) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$identifier]);
                })->exists()) throw ValidationException::withMessages(['employees' => "Planning untuk karyawan {$employee} pada periode ini sudah ada."]);
            }
            $numberYear = (int) now('Asia/Jakarta')->year;
            foreach ($data['employees'] as $employee) {
                $id = app(\App\Services\PerformanceNumber::class)->next('PLN', $numberYear, $user->username, fn ($candidate) =>
                    $db->table('ms_hr_targetappraisal_hdr')->where('template_id', $candidate)->exists()
                    || $db->table('ms_hr_targetappraisal_det')->where('template_id', $candidate)->exists()
                    || $db->table('tr_hr_development')->where('docid', $candidate)->exists()
                    || $approvalDb->table('tr_approval')->where('aprv_doctype', 'PLN')->where('refnbr', $candidate)->exists()
                    || $approvalDb->table('tr_attachment')->where('doctype', 'PLN')->where('refnbr', $candidate)->exists()
                    || $approvalDb->table('tr_message')->where('doctype', 'PLN')->where('refnbr', $candidate)->exists());
                $audit = ['created_user' => $user->username, 'updated_user' => $user->username, 'created_at' => now(), 'updated_at' => now()];
                $snapshot = $employeeSnapshots->get($employee)->first();
                $headerId = $db->table('ms_hr_targetappraisal_hdr')->insertGetId($audit + ['template_id' => $id, 'templatedate' => now()->toDateString(), 'periode' => $data['year'], 'branch' => $snapshot->branch, 'organization_name' => $snapshot->organization_name, 'job_position' => $snapshot->job_position, 'job_level' => $snapshot->job_level, 'employee_id' => $usernames[$employee], 'revisi' => 0, 'status' => $submit ? 'P' : 'H']);
                foreach ($data['rows'] as $index => $row) $db->table('ms_hr_targetappraisal_det')->insert($audit + ['template_id' => $id, 'no' => $index + 1, 'aspect_id' => $row['aspect'], 'job_descr' => $row['description'], 'indicator' => $row['indicator'], 'target' => $row['target'], 'uom_id' => $row['uom'], 'value_pct' => $row['weight'], 'polarisasi' => 'Positif']);
                foreach ($data['development'] ?? [] as $row) if (trim($row['area'] ?? '') !== '') $db->table('tr_hr_development')->insert($audit + ['docid' => $id, 'revisi' => 0, 'developmentarea_descr' => $row['area'], 'developmentplan_descr' => $row['plan'], 'hasildevelopment' => $row['result']]);
                if ($submit) {
                    foreach ($approvalByEmployee[$employee] as $index => $approver) {
                        \App\Models\TrApproval::create(['refnbr' => $id, 'aprv_leveling' => $index + 1, 'aprv_doctype' => 'PLN', 'aprv_cpnyid' => $user->origin_cpny_id, 'aprv_departementid' => $user->origin_department_id, 'aprv_username' => $approver->username, 'aprv_name' => $approver->name, 'aprv_type' => 'Normal', 'aprv_datebefore' => $index === 0 ? now() : null, 'status' => 'P', 'created_by' => $user->username]);
                    }
                }
                $created[] = ['id' => $headerId, 'docid' => $id];
            }
        });
        $approvalDb->commit();
        } catch (\Throwable $exception) {
            if ($approvalDb->transactionLevel()) $approvalDb->rollBack();
            if ($submit && $created) $db->table('ms_hr_targetappraisal_hdr')->whereIn('template_id', array_column($created, 'docid'))->where('status', 'P')->update(['status' => 'H']);
            throw $exception;
        }
        $emailWarning = false;
        if ($submit) foreach ($created as $document) {
            try {
                $sent = app(ApprovalController::class)->notifyFirstApprover($document['docid'], 'PLN', 'P', 'Performance Planning', route('performance-management.appraisals.planning.show', Hashids::encode($document['id'])), ['createdby' => $user->username, 'info' => 'Planning '.$data['year']]);
                if (!$sent) $emailWarning = true;
            } catch (\Throwable $exception) {
                Log::warning('Planning approval email failed', ['docid' => $document['docid'], 'exception' => $exception]);
                $emailWarning = true;
            }
        }
        return response()->json(['message' => $submit ? 'Planning berhasil dikirim untuk approval.' : 'Planning berhasil disimpan sebagai draft.', 'email_warning' => $emailWarning]);
    }

    public function updatePlanningDraft(Request $request, string $hash)
    {
        [$header, $allowed] = $this->planningForAction($request, $hash);
        $policy = app(\App\Services\PlanningActions::class);
        $employees = $policy->employees($header);
        abort_unless(in_array($header->status, ['H', null], true) && $employees->isNotEmpty() && $employees->diff($allowed)->isEmpty(), 403);
        $data = $request->validate([
            'rows' => 'required|array|min:1', 'rows.*.id' => 'nullable|integer|distinct',
            'rows.*.aspect' => 'required|string', 'rows.*.description' => 'required|string', 'rows.*.indicator' => 'required|string',
            'rows.*.target' => 'required|numeric|gt:0', 'rows.*.uom' => 'required|string', 'rows.*.weight' => 'required|numeric|gt:0|max:100',
            'development' => 'present|array', 'development.*.id' => 'nullable|integer|distinct', 'development.*.area' => 'nullable|string', 'development.*.plan' => 'nullable|string', 'development.*.result' => 'nullable|string', 'submit_approval' => 'boolean',
        ]);
        if (abs(collect($data['rows'])->sum('weight') - 100) > 0.001) throw ValidationException::withMessages(['rows' => 'Total bobot KPI harus 100%.']);
        foreach ($data['development'] as $row) {
            $filled = collect([$row['area'] ?? '', $row['plan'] ?? '', $row['result'] ?? ''])->filter(fn ($value) => trim($value) !== '')->count();
            if ($filled && $filled !== 3) throw ValidationException::withMessages(['development' => 'Lengkapi seluruh kolom pada setiap baris IDP.']);
        }
        if (collect($data['rows'])->pluck('aspect')->diff(\App\Models\MsHrAspect::where('status', 'A')->pluck('aspect_id'))->isNotEmpty() || collect($data['rows'])->pluck('uom')->diff(\App\Models\MsHrUom::where('status', 'A')->pluck('uom_id'))->isNotEmpty()) throw ValidationException::withMessages(['rows' => 'Aspek atau UOM tidak valid.']);
        $submit = (bool) ($data['submit_approval'] ?? false); $approvers = []; $user = $request->user();
        if ($submit) {
            foreach (['origin_cpny_id', 'origin_department_id'] as $field) if (!trim((string) $user->$field) || mb_strlen($user->$field) > 10 || str_contains($user->$field, ',')) throw ValidationException::withMessages(['employees' => 'Company atau department asal pengguna tidak valid.']);
            if ($employees->count() !== 1) throw ValidationException::withMessages(['employees' => 'Submit untuk draft dengan lebih dari satu karyawan belum tersedia.']);
            $identifiers = \App\Services\HrApprovalIdentity::identifiers($employees);
            $lines = MsHrApproval::where('status', 'A')->whereIn('employee_id', $identifiers)->get();
            if ($lines->count() !== 1 || !trim((string) $lines->first()->approval_line1)) throw ValidationException::withMessages(['employees' => 'Jalur approval tidak tersedia atau tidak unik.']);
            $empty = false;
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) {
                $value = trim((string) $lines->first()->$column);
                if ($value === '') { $empty = true; continue; }
                if ($empty) throw ValidationException::withMessages(['employees' => 'Jalur approval tidak berurutan.']);
                $accounts = \App\Models\User::where('status', 'A')->where(fn ($q) => $q->where('username', $value)->orWhere('npk', $value))->get(['username', 'name']);
                if ($accounts->pluck('username')->unique()->count() !== 1) throw ValidationException::withMessages(['employees' => 'Approver tidak ditemukan atau tidak unik.']);
                $approvers[] = $accounts->first();
            }
        }
        $db = DB::connection('pgsql5'); $approvalDb = DB::connection('pgsql2'); $hrCommitted = false;
        if ($submit) $approvalDb->beginTransaction();
        try {
            $db->transaction(function () use ($db, $header, $data, $policy, $allowed, $user, $submit, $approvers) {
                $locked = MsHrTargetappraisalHdr::whereKey($header->id)->lockForUpdate()->firstOrFail();
                $ids = $policy->employees($locked);
                abort_unless(in_array($locked->status, ['H', null], true) && $ids->isNotEmpty() && $ids->diff($allowed)->isEmpty(), 409, 'Status atau akses Planning sudah berubah.');
                foreach (['rows' => ['ms_hr_targetappraisal_det', 'template_id'], 'development' => ['tr_hr_development', 'docid']] as $key => [$table, $reference]) {
                    $query = $db->table($table)->where($reference, $locked->template_id);
                    if ($key === 'development') $query->where('revisi', $locked->revisi ?? 0);
                    $current = $query->pluck('id')->map(fn ($id) => (int) $id);
                    $submitted = collect($data[$key])->pluck('id')->filter(fn ($id) => $id !== null)->map(fn ($id) => (int) $id);
                    if ($submitted->diff($current)->isNotEmpty()) throw ValidationException::withMessages([$key => 'Data telah berubah. Muat ulang halaman.']);
                    $remove = $current->diff($submitted);
                    if ($remove->isNotEmpty()) $db->table($table)->where($reference, $locked->template_id)->whereIn('id', $remove)->delete();
                    foreach ($data[$key] as $index => $row) {
                        if ($key === 'development' && trim((string) ($row['area'] ?? '')) === '') { if (!empty($row['id'])) $db->table($table)->where($reference, $locked->template_id)->where('id', $row['id'])->delete(); continue; }
                        $values = $key === 'rows' ? ['no' => $index + 1, 'aspect_id' => $row['aspect'], 'job_descr' => $row['description'], 'indicator' => $row['indicator'], 'target' => $row['target'], 'uom_id' => $row['uom'], 'value_pct' => $row['weight']] : ['developmentarea_descr' => $row['area'], 'developmentplan_descr' => $row['plan'], 'hasildevelopment' => $row['result']];
                        $values += ['updated_user' => $user->username, 'updated_at' => now()];
                        if (!empty($row['id'])) $db->table($table)->where($reference, $locked->template_id)->where('id', $row['id'])->update($values);
                        else $db->table($table)->insert($values + [$reference => $locked->template_id, 'created_user' => $user->username, 'created_at' => now()] + ($key === 'rows' ? ['polarisasi' => 'Positif'] : ['revisi' => $locked->revisi ?? 0]));
                    }
                }
                $locked->update(['status' => $submit ? 'P' : 'H', 'updated_user' => $user->username, 'updated_at' => now()]);
                if ($submit) {
                    if (\App\Models\TrApproval::where('refnbr', $locked->template_id)->where('aprv_doctype', 'PLN')->where('status', 'P')->exists()) throw ValidationException::withMessages(['employees' => 'Planning sudah memiliki approval yang aktif.']);
                    foreach ($approvers as $i => $approver) \App\Models\TrApproval::create(['refnbr' => $locked->template_id, 'aprv_leveling' => $i + 1, 'aprv_doctype' => 'PLN', 'aprv_cpnyid' => $user->origin_cpny_id, 'aprv_departementid' => $user->origin_department_id, 'aprv_username' => $approver->username, 'aprv_name' => $approver->name, 'aprv_type' => 'Normal', 'aprv_datebefore' => $i === 0 ? now() : null, 'status' => 'P', 'created_by' => $user->username]);
                }
            });
            $hrCommitted = true; if ($submit) $approvalDb->commit();
        } catch (\Throwable $e) {
            if ($submit && $approvalDb->transactionLevel()) $approvalDb->rollBack();
            if ($submit && $hrCommitted) MsHrTargetappraisalHdr::whereKey($header->id)->where('status', 'P')->update(['status' => 'H']);
            throw $e;
        }
        $warning = false;
        if ($submit) try { $warning = !app(ApprovalController::class)->notifyFirstApprover($header->template_id, 'PLN', 'P', 'Performance Planning', route('performance-management.appraisals.planning.show', $hash)); } catch (\Throwable $e) { report($e); $warning = true; }
        return response()->json(['message' => $submit ? 'Planning berhasil dikirim untuk approval.' : 'Draft Planning berhasil disimpan.', 'email_warning' => $warning]);
    }

    public function showPlanning(Request $request, string $hash)
    {
        $trackingRead = app(\App\Services\TrackingAppraisalAccess::class)->canRead($request);
        $roles = \App\Models\SysUserRole::where('username', $request->user()->username)->where('status', 'A')->pluck('role_id');
        abort_unless($trackingRead || \App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists()
            && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $decoded = Hashids::decode($hash);
        abort_unless(count($decoded) === 1 && Hashids::encode($decoded[0]) === $hash, 404);
        $npk = trim((string) $request->user()->npk);
        abort_if(!$trackingRead && $npk === '', 403);
        $allowed = \App\Services\HrApprovalIdentity::npks(MsHrApproval::where(function ($q) use ($npk, $request) {
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) $q->orWhereIn($column, array_filter([$npk, $request->user()->username]));
        })->pluck('employee_id'))->push($npk)->filter()->unique();
        $allowedNpks = $allowed;
        $allowed = \App\Services\HrApprovalIdentity::identifiers($allowed);
        $planningQuery = MsHrTargetappraisalHdr::query();
        if (!$trackingRead) $planningQuery->where(function ($query) use ($allowed) {
            $query->whereRaw('1 = 0');
            foreach ($allowed as $employeeId) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [(string) $employeeId]);
        });
        $planning = $planningQuery->findOrFail($decoded[0]);

        if (!$request->expectsJson()) {
            return $this->index()->with('initialPlanningHash', $hash);
        }
        $ids = collect(explode(',', (string) $planning->employee_id))->map(fn ($id) => trim($id))->filter()->values();
        $resolvedIds = \App\Services\HrApprovalIdentity::npks($ids);
        $employees = ViewUsersTalenta::whereIn('employee_id', $resolvedIds)->get(['employee_id', 'first_name', 'last_name', 'branch', 'organization_name', 'job_position', 'job_level']);
        $names = $employees->mapWithKeys(fn ($employee) => [$employee->employee_id => trim($employee->first_name.' '.$employee->last_name)]);
        foreach (\App\Services\HrApprovalIdentity::usernames($resolvedIds) as $id => $login) if ($names->has($id)) $names->put($login, $names->get($id));
        $employeeInfo = fn ($field, $snapshot) => trim((string) $snapshot) !== ''
            ? $snapshot : $employees->pluck($field)->map(fn ($value) => trim((string) $value))->filter()->unique()->join(', ');
        $details = \App\Models\MsHrTargetappraisalDet::where('template_id', $planning->template_id)->orderBy('no')->get();
        $aspects = \App\Models\MsHrAspect::whereIn('aspect_id', $details->pluck('aspect_id'))->pluck('aspect_name', 'aspect_id');
        $uoms = \App\Models\MsHrUom::whereIn('uom_id', $details->pluck('uom_id'))->pluck('uom_name', 'uom_id');
        $development = \App\Models\TrHrDevelopment::where('docid', $planning->template_id)->where('revisi', $planning->revisi ?? 0)->orderBy('id')->get();
        $approvalTimeline = \App\Models\TrApproval::where('refnbr', $planning->template_id)
            ->where('aprv_doctype', 'PLN')->orderBy('aprv_leveling')->orderBy('id')
            ->get(['aprv_leveling', 'aprv_name', 'aprv_username', 'status', 'aprv_datebefore', 'aprv_dateafter', 'aprv_purpose']);
        $history = app(\App\Services\PerformanceHistory::class)->previous($request->user(), $planning->periode, $resolvedIds->intersect($allowedNpks));
        $attachments = \App\Models\TrAttachment::where('refnbr', $planning->template_id)->where('doctype', 'PLN')->where('status', 'A')->orderBy('id')->get(['id', 'attachment_name', 'extention', 'created_by', 'created_at']);
        $messages = \App\Models\TrMessage::where('refnbr', $planning->template_id)->where('doctype', 'PLN')->whereIn('status', ['A', 'I', 'R', 'D'])->where(fn ($q) => $q->whereNull('message_type')->orWhere('message_type', '<>', 'Private'))->orderBy('id')->get(['name', 'username', 'message', 'message_date', 'created_at']);
        $comments = $messages->filter(fn ($row) => trim((string) $row->message) !== '')->map(fn ($row) => ['name' => $row->name ?: $row->username, 'message' => $row->message, 'date' => $row->message_date ?: $row->created_at]);
        $comments = $comments->concat($approvalTimeline->filter(fn ($row) => in_array($row->status, ['D', 'R'], true) && trim((string) $row->aprv_purpose) !== '')->map(fn ($row) => ['name' => $row->aprv_name ?: $row->aprv_username, 'message' => $row->aprv_purpose, 'date' => $row->aprv_dateafter]))->sortBy('date')->values();
        $active = $approvalTimeline->first(fn ($line) => $line->status === 'P' && $line->aprv_datebefore !== null);
        $canApprove = $planning->status === 'P' && $active && in_array(strtolower(trim($request->user()->username)), app(ApprovalController::class)->normalizeApproverList($active->aprv_username), true);
        $status = match ($planning->status) { 'P' => (int) $planning->periode < 2026 ? 'Completed' : 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'X' => 'Cancel', 'D' => 'Revise', default => 'Draft' };
        return response()->json([
            'planning' => ['template_id' => $planning->template_id, 'date' => $planning->templatedate, 'period' => $planning->periode,
                'employees' => $ids->map(fn ($id) => $names->get($id) ?: $id)->join(', '), 'employee_ids' => $resolvedIds->values(), 'status' => $status,
                'branch' => $employeeInfo('branch', $planning->branch),
                'organization' => $employeeInfo('organization_name', $planning->organization_name),
                'position' => $employeeInfo('job_position', $planning->job_position),
                'level' => $employeeInfo('job_level', $planning->job_level)],
            'details' => $details->map(fn ($detail) => ['id' => $detail->id, 'aspect_id' => $detail->aspect_id, 'uom_id' => $detail->uom_id, 'no' => $detail->no, 'aspect' => $aspects[$detail->aspect_id] ?? $detail->aspect_id,
                'description' => $detail->job_descr, 'indicator' => $detail->indicator, 'target' => $detail->target,
                'uom' => $uoms[$detail->uom_id] ?? $detail->uom_id, 'weight' => $detail->value_pct, 'polarity' => $detail->polarisasi]),
            'development' => $development->map(fn ($item) => ['id' => $item->id, 'area' => $item->developmentarea_descr, 'plan' => $item->developmentplan_descr, 'result' => $item->hasildevelopment]),
            'approvals' => $approvalTimeline,
            'timeline' => $approvalTimeline->map(fn ($row) => ['level' => $row->aprv_leveling, 'name' => $row->aprv_name ?: $row->aprv_username, 'status' => $row->status, 'date' => $row->aprv_dateafter ?: $row->aprv_datebefore])->values(),
            'history' => $history,
            'attachments' => $attachments->map(fn ($row) => ['name' => $row->attachment_name.($row->extention ? '.'.$row->extention : ''), 'doctype' => 'PLN', 'created_by' => $row->created_by, 'date' => $row->created_at, 'url' => route('performance-management.appraisals.planning.attachment', ['hash' => $hash, 'attachment' => $row->id])])->values(),
            'comments' => $comments, 'can_upload' => !$trackingRead, 'tracking_readonly' => $trackingRead,
            'can_edit' => !$trackingRead && in_array($planning->status, ['H', null], true) && $resolvedIds->isNotEmpty() && $resolvedIds->diff($allowedNpks)->isEmpty(),
            'can_approve' => !$trackingRead && (bool) $canApprove,
        ]);
    }

    public function uploadPlanningAttachments(Request $request, string $hash)
    {
        [$planning] = $this->planningForAction($request, $hash);
        $request->validate(['attachments' => 'required|array|min:1|max:10', 'attachments.*' => 'required|file|max:10240']);
        $user = $request->user();
        app(TrAttachmentController::class)->uploadInternal(['refnbr' => $planning->template_id, 'doctype' => 'PLN', 'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id, 'base_folder' => 'att-performance-management/planning', 'created_by' => $user->username], $request->file('attachments'));
        return response()->json(['message' => 'Lampiran berhasil diunggah.']);
    }

    public function addPlanningComment(Request $request, string $hash)
    {
        [$planning] = $this->planningForAction($request, $hash);
        $data = $request->validate(['comment' => 'required|string|max:500']);
        $message = trim($data['comment']);
        if ($message === '') throw ValidationException::withMessages(['comment' => 'Komentar tidak boleh kosong.']);
        $user = $request->user();
        \App\Models\TrMessage::create(['refnbr' => $planning->template_id, 'doctype' => 'PLN', 'message_date' => now(), 'username' => $user->username, 'name' => $user->name ?: $user->username, 'message' => $message, 'status' => 'A', 'created_by' => $user->username, 'updated_by' => $user->username]);
        return response()->json(['message' => 'Komentar berhasil ditambahkan.']);
    }

    public function planningAttachment(Request $request, string $hash, int $attachment)
    {
        [$planning] = $this->planningForAction($request, $hash);
        $file = \App\Models\TrAttachment::whereKey($attachment)->where('refnbr', $planning->template_id)->where('doctype', 'PLN')->where('status', 'A')->firstOrFail();
        $config = config('filesystems.disks.gcs');
        try {
            $key = $config['key_file'];
            if (!\Illuminate\Support\Str::startsWith($key, ['/', 'C:\\', 'D:\\'])) $key = base_path($key);
            $storage = new \Google\Cloud\Storage\StorageClient(['projectId' => $config['project_id'], 'keyFilePath' => $key]);
            $url = $storage->bucket($config['bucket'])->object(rtrim($file->folder, '/').'/'.$file->filename)->signedUrl(new \DateTimeImmutable('+10 minutes'), ['version' => 'v4']);
        } catch (\Throwable $e) { report($e); abort(503, 'Lampiran belum dapat diakses.'); }
        return redirect()->away($url);
    }

    public function actOnPlanning(Request $request, string $hash, string $action)
    {
        abort_unless(in_array($action, ['approve', 'reject', 'revise'], true), 404);
        $validated = $request->validate(['note' => $action === 'approve' ? 'nullable|string|max:2000' : 'required|string|min:3|max:2000']);
        $request->headers->set('Accept', 'application/json');
        $detail = $this->showPlanning($request, $hash)->getData(true);
        abort_unless($detail['can_approve'], 403);
        $id = Hashids::decode($hash)[0];
        $planning = MsHrTargetappraisalHdr::findOrFail($id);
        abort_unless($planning->status === 'P', 422, 'Planning tidak menunggu approval.');
        $actor = $request->user();
        $controller = app(ApprovalController::class);
        $update = function ($status) use ($id, $actor) {
            $updated = MsHrTargetappraisalHdr::whereKey($id)->where('status', 'P')->update(['status' => $status, 'updated_user' => $actor->username, 'updated_at' => now()]);
            if (!$updated) throw new \RuntimeException('Status planning sudah berubah.');
        };
        if ($action === 'approve') {
            $result = $controller->approveStep($planning->template_id, 'PLN', $actor->username, $actor->name ?? $actor->username,
                fn () => $update('C'),
                function () use ($controller, $planning, $hash) {
                    $controller->notifyFirstApprover($planning->template_id, 'PLN', 'P', 'Performance Planning', route('performance-management.appraisals.planning.show', $hash));
                });
        } else {
            $callback = function () use ($update, $action, $planning, $actor, $validated) {
                $update($action === 'reject' ? 'R' : 'D');
                \App\Models\TrApproval::where('refnbr', $planning->template_id)->where('aprv_doctype', 'PLN')
                    ->where('status', $action === 'reject' ? 'R' : 'D')->where('aprv_username', $actor->username)
                    ->orderByDesc('id')->first()?->update(['aprv_purpose' => $validated['note']]);
            };
            $method = $action === 'reject' ? 'rejectStep' : 'reviseStep';
            $result = $controller->$method($planning->template_id, 'PLN', $actor->username, $actor->name ?? $actor->username, $callback);
        }
        if (!($result['ok'] ?? false)) return response()->json(['message' => $result['message'] ?? 'Approval gagal.'], 422);
        return response()->json(['message' => 'Tindakan approval berhasil disimpan.']);
    }
}
