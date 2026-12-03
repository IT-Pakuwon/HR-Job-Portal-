<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\MsHrApproval;
use App\Models\SysAccessRight;
use App\Models\SysUserRole;
use App\Models\User;
use App\Models\ViewUsersTalenta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class PerformanceMasterDataController extends Controller
{

    public function index(Request $request)
    {

        $departments = collect();
        $companies = collect();
        try {
            $active = ViewUsersTalenta::where('status_talenta', 'Active');
            $departments = (clone $active)->whereNotNull('organization_name')->distinct()->orderBy('organization_name')->pluck('organization_name');
            $companies = (clone $active)->whereNotNull('branch')->distinct()->orderBy('branch')->pluck('branch');
        } catch (\Throwable $e) {
            Log::warning('Unable to load KPI master data filters', ['exception' => $e]);
        }

        $roleIds = SysUserRole::where('username', auth()->user()->username)->where('status', 'A')->pluck('role_id');
        $canEdit = SysAccessRight::whereIn('role_id', $roleIds)->where('screen_id', 'PERFORMANCE_MASTER_DATA')
            ->where('access_name', 'EDIT')->where('access_right', true)->where('status', 'A')->exists();

        return view('pages.performance-management.master-data', compact('departments', 'companies', 'canEdit'));
    }

    /** DataTables server-side source (paged, or everything when per_page = -1). */
    public function approvalData(Request $request)
    {

        $query = $this->approvalQuery($request);
        $total = (clone $query)->count();
        $perPage = (int) $request->query('per_page', 10);
        if ($perPage > 0) {
            $query->forPage(max(1, (int) $request->query('page', 1)), $perPage);
        }

        return response()->json(['total' => $total, 'data' => $this->approvalRows($query->get())]);
    }

    public function approvalExport(Request $request, string $type)
    {
        abort_unless(in_array($type, ['xlsx', 'pdf'], true), 404);

        $rows = $this->approvalRows($this->approvalQuery($request)->get());
        $stamp = now()->format('Ymd_His');

        if ($type === 'xlsx') {
            $sheet = $rows->map(fn ($r) => [
                'NPK' => $r['employee_id'], 'Name' => $r['name'], 'Department' => $r['department'], 'Company' => $r['company'],
                'Line 1' => $r['lines'][0], 'Line 2' => $r['lines'][1], 'Line 3' => $r['lines'][2], 'Line 4' => $r['lines'][3],
                'Status' => $r['status'],
            ])->values();

            return Excel::download(new ArrayExport($sheet), "kpi_approval_{$stamp}.xlsx");
        }

        return Pdf::loadView('pages.performance-management.approval-pdf', ['rows' => $rows, 'filters' => $request->only(['approver', 'approver_line', 'department', 'company'])])
            ->setPaper('a4', 'landscape')
            ->download("kpi_approval_{$stamp}.pdf");
    }

    private function approvalQuery(Request $request)
    {
        $npk = trim((string) $request->query('npk', ''));
        $name = trim((string) $request->query('name', ''));
        $department = trim((string) $request->query('department', ''));
        $company = trim((string) $request->query('company', ''));

        $query = MsHrApproval::query()->orderBy('employee_id');
        $approver = trim((string) $request->query('approver', ''));
        if ($approver !== '') {
            $line = (int) $request->query('approver_line', 0);
            if ($line >= 1 && $line <= 4) {
                $query->where('approval_line'.$line, $approver);
            } else {
                $query->where(fn ($w) => $w->where('approval_line1', $approver)->orWhere('approval_line2', $approver)
                    ->orWhere('approval_line3', $approver)->orWhere('approval_line4', $approver));
            }
        }
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $matched = ViewUsersTalenta::where(fn ($w) => $w
                ->whereRaw("(COALESCE(first_name,'') || ' ' || COALESCE(last_name,'')) ILIKE ?", [$like])
                ->orWhereRaw('employee_id ILIKE ?', [$like])
                ->orWhereRaw('organization_name ILIKE ?', [$like])
                ->orWhereRaw('branch ILIKE ?', [$like]))->pluck('employee_id');
            $query->where(fn ($w) => $w->whereIn('employee_id', $matched)->orWhereRaw('employee_id::text ILIKE ?', [$like]));
        }
        if ($npk !== '') {
            $query->whereRaw('employee_id::text ILIKE ?', ['%'.$npk.'%']);
        }
        if ($name !== '' || $department !== '' || $company !== '') {
            $emp = ViewUsersTalenta::query();
            if ($name !== '') {
                $emp->whereRaw("(COALESCE(first_name,'') || ' ' || COALESCE(last_name,'')) ILIKE ?", ['%'.$name.'%']);
            }
            if ($department !== '') {
                $emp->where('organization_name', $department);
            }
            if ($company !== '') {
                $emp->where('branch', $company);
            }
            $query->whereIn('employee_id', $emp->pluck('employee_id'));
        }

        return $query;
    }

    private function approvalRows($approvals)
    {
        $ids = $approvals->flatMap(fn ($r) => [$r->employee_id, $r->approval_line1, $r->approval_line2, $r->approval_line3, $r->approval_line4])
            ->filter()->unique()->values();
        $people = ViewUsersTalenta::whereIn('employee_id', $ids)->get(['employee_id', 'first_name', 'last_name', 'organization_name', 'branch', 'approval_line'])
            ->keyBy(fn ($e) => (string) $e->employee_id);
        $nameOf = fn ($id) => $id && isset($people[(string) $id]) ? trim($people[(string) $id]->first_name.' '.$people[(string) $id]->last_name) : '';

        // Talenta keeps the approver as a Talenta user_id (-1 = none); resolve it to NPK + name.
        $talentaIds = $people->pluck('approval_line')->filter(fn ($v) => $v !== null && $v !== '' && (string) $v !== '-1')->unique()->values();
        $talentaApprovers = $talentaIds->isEmpty() ? collect() : ViewUsersTalenta::whereIn('user_id', $talentaIds)
            ->get(['user_id', 'employee_id', 'first_name', 'last_name'])->keyBy(fn ($e) => (string) $e->user_id);

        return $approvals->map(function ($r) use ($people, $nameOf, $talentaApprovers) {
            $emp = $people[(string) $r->employee_id] ?? null;
            $lineIds = array_map(fn ($v) => $v === null ? '' : trim((string) $v), [$r->approval_line1, $r->approval_line2, $r->approval_line3, $r->approval_line4]);
            $lines = array_map(fn ($id) => $id === '' ? '' : trim($nameOf($id).' ('.$id.')'), $lineIds);

            $ta = $emp ? ($talentaApprovers[(string) $emp->approval_line] ?? null) : null;
            $talenta = $ta ? ['id' => (string) $ta->employee_id, 'name' => trim($ta->first_name.' '.$ta->last_name)] : null;

            return [
                'employee_id' => (string) $r->employee_id,
                'name' => $nameOf($r->employee_id),
                'department' => $emp->organization_name ?? '',
                'company' => $emp->branch ?? '',
                'lines' => $lines,
                'line_ids' => $lineIds,
                'line_names' => array_map(fn ($id) => $id === '' ? '' : $nameOf($id), $lineIds),
                'talenta' => $talenta,
                'talenta_match' => $talenta ? $talenta['id'] === $lineIds[0] : ($lineIds[0] === ''),
                'status' => $r->status === 'A' ? 'Active' : 'Inactive',
            ];
        })->values();
    }

    /** Talenta chain for one employee: approval_line (Talenta user_id) -> that approver's own approval_line -> ... */
    public function approvalTalenta(Request $request)
    {
        $npk = trim((string) $request->query('employee_id', ''));
        $emp = ViewUsersTalenta::where('employee_id', $npk)->first(['user_id', 'employee_id', 'first_name', 'last_name', 'approval_line']);
        if (! $emp) {
            return response()->json(['message' => 'Employee not found in Talenta.'], 404);
        }

        $chain = [];
        $seen = [(string) $emp->user_id];
        $current = $emp;
        for ($level = 1; $level <= 4; $level++) {
            $uid = trim((string) $current->approval_line);
            if ($uid === '' || $uid === '-1' || in_array($uid, $seen, true)) {
                break;
            }
            $approver = ViewUsersTalenta::where('user_id', $uid)->first(['user_id', 'employee_id', 'first_name', 'last_name', 'job_position', 'approval_line']);
            if (! $approver) {
                break;
            }
            $seen[] = $uid;
            $chain[] = [
                'level' => $level,
                'id' => (string) $approver->employee_id,
                'name' => trim($approver->first_name.' '.$approver->last_name),
                'position' => (string) ($approver->job_position ?? ''),
            ];
            $current = $approver;
        }

        $row = MsHrApproval::where('employee_id', $npk)->first();
        $mine = $row ? array_map(fn ($v) => trim((string) $v), [$row->approval_line1, $row->approval_line2, $row->approval_line3, $row->approval_line4]) : ['', '', '', ''];

        return response()->json([
            'employee' => ['id' => (string) $emp->employee_id, 'name' => trim($emp->first_name.' '.$emp->last_name)],
            'chain' => $chain,
            'current' => $mine,
        ]);
    }
    /** Approver picker source: active users of db_iamsystem (ms_user) that have an NPK. */
    public function approvalUsers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $users = User::query()->where('status', 'A')->whereNotNull('npk')->where('npk', '!=', '')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw('name ILIKE ?', ['%'.$q.'%'])->orWhereRaw('npk ILIKE ?', ['%'.$q.'%'])->orWhereRaw('username ILIKE ?', ['%'.$q.'%'])))
            ->orderBy('name')->limit(30)->get(['npk', 'name', 'jabatan']);

        return response()->json(['results' => $users->map(fn ($u) => [
            'id' => (string) $u->npk,
            'text' => trim($u->name).' ('.$u->npk.')',
        ])->values()]);
    }

    public function approvalUpdate(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|string|max:50',
            'lines' => 'required|array|size:4',
            'lines.*' => 'nullable|string|max:50',
        ]);

        $lines = array_map(fn ($v) => trim((string) $v), array_values($data['lines']));
        $filled = array_filter($lines, fn ($v) => $v !== '');

        if (count($filled) !== count(array_unique($filled))) {
            return response()->json(['message' => 'The same approver cannot be used on more than one line.'], 422);
        }
        if (in_array($data['employee_id'], $filled, true)) {
            return response()->json(['message' => 'An employee cannot approve their own KPI.'], 422);
        }
        $seenEmpty = false;
        foreach ($lines as $v) {
            if ($v === '') {
                $seenEmpty = true;
            } elseif ($seenEmpty) {
                return response()->json(['message' => 'Fill the approval lines in order (no empty line before a filled one).'], 422);
            }
        }
        if ($filled) {
            $known = User::where('status', 'A')->whereIn('npk', $filled)->pluck('npk')->map(fn ($v) => (string) $v)->all();
            $unknown = array_values(array_diff($filled, $known));
            if ($unknown) {
                return response()->json(['message' => 'Approver not found among active users: '.implode(', ', $unknown)], 422);
            }
        }

        $row = MsHrApproval::where('employee_id', $data['employee_id'])->first();
        if (! $row) {
            return response()->json(['message' => 'Employee has no approval record.'], 404);
        }

        $row->update([
            'approval_line1' => $lines[0] ?: null,
            'approval_line2' => $lines[1] ?: null,
            'approval_line3' => $lines[2] ?: null,
            'approval_line4' => $lines[3] ?: null,
            'updated_user' => auth()->user()->username,
        ]);

        return response()->json(['ok' => true, 'row' => $this->approvalRows(collect([$row->fresh()]))->first()]);
    }
}
