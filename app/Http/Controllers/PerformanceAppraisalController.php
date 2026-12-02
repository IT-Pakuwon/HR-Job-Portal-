<?php

namespace App\Http\Controllers;

use App\Models\MsHrApproval;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\ViewUsersTalenta;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        $npk = trim((string) auth()->user()->npk);

        try {
            $employeeIds = collect();
            if ($npk !== '') {
                $employeeIds = MsHrApproval::where(function ($query) use ($npk) {
                    $query->where('approval_line1', $npk)->orWhere('approval_line2', $npk)->orWhere('approval_line3', $npk);
                })->pluck('employee_id')->push($npk)->filter()->unique()->values();
            }

            $planning = MsHrTargetappraisalHdr::query()
                ->where(function ($query) use ($employeeIds) {
                    if ($employeeIds->isEmpty()) {
                        $query->whereRaw('1 = 0');
                    }
                    foreach ($employeeIds as $employeeId) {
                        $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [(string) $employeeId]);
                    }
                })->orderByDesc('id')->paginate(15)->withQueryString();

            $ids = $planning->getCollection()->flatMap(fn ($row) => array_map('trim', explode(',', (string) $row->employee_id)))
                ->filter()->unique()->values();
            if ($ids->isNotEmpty()) {
                $names = ViewUsersTalenta::whereIn('employee_id', $ids)->get(['employee_id', 'first_name', 'last_name'])
                    ->mapWithKeys(fn ($employee) => [$employee->employee_id => trim($employee->first_name.' '.$employee->last_name)]);
            }
            $employees = ViewUsersTalenta::whereIn('employee_id', $employeeIds)->where('status_talenta', 'Active')
                ->orderBy('first_name')->get(['employee_id', 'first_name', 'last_name', 'job_level']);
            $approvalLines = MsHrApproval::whereIn('employee_id', $employees->pluck('employee_id'))->where('status', 'A')->get(['employee_id', 'approval_line1', 'approval_line2', 'approval_line3', 'approval_line4']);
            $approverIds = $approvalLines->flatMap(fn ($line) => [$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->unique();
            $approvers = ViewUsersTalenta::whereIn('employee_id', $approverIds)->get(['employee_id', 'first_name', 'last_name'])->keyBy('employee_id');
            $approvalLines = $approvalLines->mapWithKeys(fn ($line) => [$line->employee_id => collect([$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->map(fn ($id) => ['id' => $id, 'name' => isset($approvers[$id]) ? trim($approvers[$id]->first_name.' '.$approvers[$id]->last_name) : $id])->values()]);
            $aspects = \App\Models\MsHrAspect::where('status', 'A')->orderBy('aspect_name')->get();
            $uoms = \App\Models\MsHrUom::where('status', 'A')->orderBy('uom_name')->get();
            $periods = \App\Models\MsHrPeriode::where('status', 'A')->orderByDesc('periode')->get();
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

        return view('pages.performance-management.appraisals', compact('planning', 'planningError', 'names', 'employees', 'aspects', 'uoms', 'periods', 'competencies', 'approvalLines'));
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
        $allowed = MsHrApproval::where(fn ($q) => $q->where('approval_line1', $npk)->orWhere('approval_line2', $npk)->orWhere('approval_line3', $npk))->pluck('employee_id')->push($npk)->map(fn ($id) => (string) $id);
        $active = ViewUsersTalenta::whereIn('employee_id', $data['employees'])->where('status_talenta', 'Active')->pluck('employee_id')->map(fn ($id) => (string) $id);
        abort_if(collect($data['employees'])->diff($allowed)->isNotEmpty() || collect($data['employees'])->diff($active)->isNotEmpty(), 403);
        if (!\App\Models\MsHrPeriode::where('periode', $data['year'])->where('status', 'A')->exists()) throw ValidationException::withMessages(['year' => 'Periode tidak aktif atau tidak tersedia.']);
        if (collect($data['rows'])->pluck('aspect')->diff(\App\Models\MsHrAspect::where('status', 'A')->pluck('aspect_id'))->isNotEmpty() || collect($data['rows'])->pluck('uom')->diff(\App\Models\MsHrUom::where('status', 'A')->pluck('uom_id'))->isNotEmpty()) throw ValidationException::withMessages(['rows' => 'Aspek atau UOM tidak valid.']);
        $db = DB::connection('pgsql5');
        $db->transaction(function () use ($db, $data, $npk) {
            $db->select("select pg_advisory_xact_lock(hashtext('performance_planning_create'))");
            foreach ($data['employees'] as $employee) {
                if ($db->table('ms_hr_targetappraisal_hdr')->where('periode', $data['year'])->whereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$employee])->exists()) throw ValidationException::withMessages(['employees' => "Planning untuk karyawan {$employee} pada periode ini sudah ada."]);
            }
            $max = (int) $db->table('ms_hr_targetappraisal_hdr')->whereRaw("template_id ~ '^PLN[0-9]+$'")->selectRaw("COALESCE(MAX(SUBSTRING(template_id FROM 4)::bigint), 0) as n")->value('n');
            foreach ($data['employees'] as $employee) {
                $id = 'PLN'.str_pad((string) ++$max, 6, '0', STR_PAD_LEFT);
                $audit = ['created_user' => $npk, 'updated_user' => $npk, 'created_at' => now(), 'updated_at' => now()];
                $db->table('ms_hr_targetappraisal_hdr')->insert($audit + ['template_id' => $id, 'templatedate' => now()->toDateString(), 'periode' => $data['year'], 'employee_id' => $employee, 'revisi' => 0, 'status' => 'H']);
                foreach ($data['rows'] as $index => $row) $db->table('ms_hr_targetappraisal_det')->insert($audit + ['template_id' => $id, 'no' => $index + 1, 'aspect_id' => $row['aspect'], 'job_descr' => $row['description'], 'indicator' => $row['indicator'], 'target' => $row['target'], 'uom_id' => $row['uom'], 'value_pct' => $row['weight'], 'polarisasi' => 'Positif']);
                foreach ($data['development'] ?? [] as $row) if (trim($row['area'] ?? '') !== '') $db->table('tr_hr_development')->insert($audit + ['docid' => $id, 'revisi' => 0, 'developmentarea_descr' => $row['area'], 'developmentplan_descr' => $row['plan'], 'hasildevelopment' => $row['result']]);
            }
        });
        return response()->json(['message' => 'Planning berhasil disimpan sebagai draft.']);
    }
}
