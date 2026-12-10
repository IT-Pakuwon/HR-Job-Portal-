<?php

namespace App\Http\Controllers;

use App\Exports\ArrayExport;
use App\Models\MsHrApproval;
use App\Models\MsHrPeriode;
use App\Models\SysAccessRight;
use App\Models\SysUserRole;
use App\Models\TrHrNpkTransfer;
use App\Models\User;
use App\Models\ViewUsersTalenta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $fmt = fn ($p) => $p ? trim($p['name'].' ('.collect([$p['username'], $p['npk']])->filter()->implode(' - ').')') : '';

        if ($type === 'xlsx') {
            $sheet = $rows->map(fn ($r) => [
                'Name' => $r['name'], 'Username' => $r['username'], 'NPK' => $r['employee_id'],
                'Department' => $r['department'], 'Company' => $r['company'],
                'Line 1' => $fmt($r['line_people'][0]), 'Line 2' => $fmt($r['line_people'][1]),
                'Line 3' => $fmt($r['line_people'][2]), 'Line 4' => $fmt($r['line_people'][3]),
                'Status' => $r['status'],
            ])->values();

            return Excel::download(new ArrayExport($sheet), "kpi_approval_{$stamp}.xlsx");
        }

        $rows = $rows->map(function ($r) use ($fmt) {
            $r['lines'] = array_map($fmt, $r['line_people']);

            return $r;
        });

        return Pdf::loadView('pages.performance-management.approval-pdf', ['rows' => $rows, 'filters' => $request->only(['approver', 'approver_line', 'department', 'company'])])
            ->setPaper('a4', 'landscape')
            ->download("kpi_approval_{$stamp}.pdf");
    }

    /**
     * ms_hr_approval holds employees/approvers either as NPK or as ms_user username (mixed),
     * so every filter has to match both spellings of a person.
     */
    private function identsFor(array $values): array
    {
        $values = array_values(array_unique(array_filter(array_map('strval', $values), fn ($v) => $v !== '')));
        if (! $values) {
            return [];
        }
        $users = User::query()->where(fn ($w) => $w->whereIn('npk', $values)->orWhereIn('username', $values))->get(['username', 'npk']);

        return array_values(array_unique(array_merge($values, $users->pluck('username')->filter()->map('strval')->all(), $users->pluck('npk')->filter()->map('strval')->all())));
    }

    private function approvalQuery(Request $request)
    {
        $department = trim((string) $request->query('department', ''));
        $company = trim((string) $request->query('company', ''));
        $approver = trim((string) $request->query('approver', ''));
        $search = trim((string) $request->query('search', ''));

        $query = MsHrApproval::query()->orderBy('employee_id');

        if ($approver !== '') {
            $approverValues = \App\Services\HrApprovalIdentity::identifiers(collect([$approver]));
            $line = (int) $request->query('approver_line', 0);
            if ($line >= 1 && $line <= 4) {
                $query->whereIn('approval_line'.$line, $approverValues);
            } else {
                $query->where(fn ($w) => $w->whereIn('approval_line1', $approverValues)->orWhereIn('approval_line2', $approverValues)
                    ->orWhereIn('approval_line3', $approverValues)->orWhereIn('approval_line4', $approverValues));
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
            $query->where(fn ($w) => $w->whereIn('employee_id', \App\Services\HrApprovalIdentity::identifiers($matched))->orWhereRaw('employee_id::text ILIKE ?', [$like]));
        }
        if ($department !== '' || $company !== '') {
            $emp = ViewUsersTalenta::query();
            if ($department !== '') {
                $emp->where('organization_name', $department);
            }
            if ($company !== '') {
                $emp->where('branch', $company);
            }
            $query->whereIn('employee_id', \App\Services\HrApprovalIdentity::identifiers($emp->pluck('employee_id')));
        }

        return $query;
    }

    /** ident (username or NPK) => ['name','username','npk','department','company','ta_line'] */
    private function resolvePeople(array $idents): array
    {
        $idents = array_values(array_unique(array_filter(array_map('strval', $idents), fn ($v) => $v !== '')));
        if (! $idents) {
            return [];
        }

        $users = User::query()->where(fn ($w) => $w->whereIn('username', $idents)->orWhereIn('npk', $idents))
            ->orderByRaw("CASE WHEN status = 'A' THEN 0 ELSE 1 END")->get(['username', 'npk', 'name']);

        $people = [];
        foreach ($users as $u) {
            $p = ['name' => ucwords(strtolower(trim((string) $u->name))), 'username' => (string) $u->username, 'npk' => (string) ($u->npk ?? '')];
            $people[$p['username']] ??= $p;
            if ($p['npk'] !== '') {
                $people[$p['npk']] ??= $p;
            }
        }
        foreach ($idents as $i) {            // not a user: maybe a bare NPK known only to Talenta
            if (! isset($people[$i])) {
                $people[$i] = ['name' => '', 'username' => '', 'npk' => ctype_digit($i) ? $i : ''];
            }
        }

        $npks = collect($people)->pluck('npk')->filter()->unique()->values()->all();
        $talenta = $npks ? ViewUsersTalenta::whereIn('employee_id', $npks)
            ->get(['employee_id', 'first_name', 'last_name', 'organization_name', 'branch', 'approval_line'])->keyBy(fn ($e) => (string) $e->employee_id) : collect();

        foreach ($people as $ident => $p) {
            $t = $talenta[$p['npk']] ?? null;
            $people[$ident]['name'] = $t ? trim($t->first_name.' '.$t->last_name) : $p['name'];
            $people[$ident]['department'] = $t->organization_name ?? '';
            $people[$ident]['company'] = $t->branch ?? '';
            $people[$ident]['ta_line'] = $t->approval_line ?? null;
        }

        return $people;
    }

    private function approvalRows($approvals)
    {
        $ids = $approvals->flatMap(fn ($r) => [$r->employee_id, $r->approval_line1, $r->approval_line2, $r->approval_line3, $r->approval_line4])
            ->filter(fn ($id) => $id !== null && trim((string) $id) !== '')->map(fn ($id) => trim((string) $id))->unique()->values()->all();
        $people = $this->resolvePeople($ids);
        $talentaIds = collect($people)->pluck('ta_line')->filter(fn ($v) => $v !== null && $v !== '' && (string) $v !== '-1')->unique()->values();
        $talentaApprovers = $talentaIds->isEmpty() ? collect() : ViewUsersTalenta::whereIn('user_id', $talentaIds)
            ->get(['user_id', 'employee_id', 'first_name', 'last_name'])->keyBy(fn ($e) => (string) $e->user_id);
        $person = function ($value) use ($people) {
            $id = trim((string) $value);
            if ($id === '') return null;
            return ($people[$id] ?? ['name' => '', 'username' => '', 'npk' => '']) + ['raw' => $id];
        };

        return $approvals->map(function ($row) use ($people, $talentaApprovers, $person) {
            $key = trim((string) $row->employee_id);
            $employee = $person($key);
            $linePeople = array_map($person, [$row->approval_line1, $row->approval_line2, $row->approval_line3, $row->approval_line4]);
            $ta = $talentaApprovers[(string) ($people[$key]['ta_line'] ?? '')] ?? null;
            $talenta = $ta ? ['id' => (string) $ta->employee_id, 'name' => trim($ta->first_name.' '.$ta->last_name)] : null;
            $lineIds = array_map(fn ($p) => $p ? ($p['npk'] ?: $p['username'] ?: $p['raw']) : '', $linePeople);

            return [
                'key' => $employee['npk'] ?: $key,
                'employee_id' => $employee['npk'] ?: $key,
                'username' => $employee['username'],
                'name' => $employee['name'],
                'department' => $employee['department'] ?? '',
                'company' => $employee['company'] ?? '',
                'line_people' => $linePeople,
                'line_ids' => $lineIds,
                'line_names' => array_map(fn ($p) => $p['name'] ?? '', $linePeople),
                'talenta' => $talenta,
                'talenta_match' => $talenta ? $talenta['id'] === $lineIds[0] : ($lineIds[0] === ''),
                'status' => $row->status === 'A' ? 'Active' : 'Inactive',
            ];
        })->values();
    }

    /** Talenta chain for one employee: approval_line (Talenta user_id) -> that approver's own approval_line -> ... */
    public function approvalTalenta(Request $request)
    {
        $key = trim((string) $request->query('employee_id', ''));
        $me = $this->resolvePeople([$key])[$key] ?? null;
        $npk = $me['npk'] ?? '';
        $emp = $npk !== '' ? ViewUsersTalenta::where('employee_id', $npk)->first(['user_id', 'employee_id', 'first_name', 'last_name', 'approval_line']) : null;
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

        $row = MsHrApproval::whereIn('employee_id', \App\Services\HrApprovalIdentity::identifiers(collect([$npk])))->first();
        $mine = $row ? array_map(fn ($v) => $v ? (\App\Services\HrApprovalIdentity::npks(collect([$v]))->first() ?? $v) : '', [$row->approval_line1, $row->approval_line2, $row->approval_line3, $row->approval_line4]) : ['', '', '', ''];

        $currentPeople = $this->resolvePeople(array_filter($mine));
        $mineNames = array_map(fn ($id) => $id !== '' ? ($currentPeople[$id]['name'] ?? $id) : '', $mine);

        return response()->json([
            'employee' => ['id' => (string) $emp->employee_id, 'name' => trim($emp->first_name.' '.$emp->last_name)],
            'chain' => $chain,
            'current' => $mine,
            'current_names' => $mineNames,
        ]);
    }
    /** Approver picker source: users of db_iamsystem (ms_user) that are active there and in Talenta, with their department. */
    public function approvalUsers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $activeNpk = ViewUsersTalenta::where('status_talenta', 'Active')->select('employee_id');
        $users = User::query()->where('status', 'A')->whereNotNull('npk')->where('npk', '!=', '')
            ->whereIn('npk', $activeNpk)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->whereRaw('name ILIKE ?', ['%'.$q.'%'])->orWhereRaw('npk ILIKE ?', ['%'.$q.'%'])->orWhereRaw('username ILIKE ?', ['%'.$q.'%'])
                ->orWhereIn('npk', ViewUsersTalenta::whereRaw('organization_name ILIKE ?', ['%'.$q.'%'])->select('employee_id'))))
            ->orderBy('name')->limit(30)->get(['npk', 'name']);

        $dept = ViewUsersTalenta::whereIn('employee_id', $users->pluck('npk'))->pluck('organization_name', 'employee_id');

        return response()->json(['results' => $users->map(fn ($u) => [
            'id' => (string) $u->npk,
            'text' => trim($u->name).' ('.$u->npk.')',
            'dept' => (string) ($dept[(string) $u->npk] ?? ''),
        ])->values()]);
    }
    public function approvalUpdate(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|string|max:100',
            'lines' => 'required|array|size:4',
            'lines.*' => 'nullable|string|max:100',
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

        $employeeNpks = \App\Services\HrApprovalIdentity::npks(collect([$data['employee_id']]));
        $row = MsHrApproval::whereIn('employee_id', \App\Services\HrApprovalIdentity::identifiers($employeeNpks))->first();
        if (! $row) {
            return response()->json(['message' => 'Employee has no approval record.'], 404);
        }

        $usernameByNpk = User::whereIn('npk', $filled)->get(['npk', 'username'])->groupBy('npk');
        foreach ($filled as $npkValue) {
            if (($usernameByNpk[$npkValue] ?? collect())->pluck('username')->filter()->unique()->count() !== 1) return response()->json(['message' => 'Username approver tidak unik: '.$npkValue], 422);
        }
        $storedLines = array_map(fn ($line) => $line === '' ? null : $usernameByNpk[$line]->pluck('username')->filter()->unique()->first(), $lines);
        $row->update([
            'approval_line1' => $storedLines[0],
            'approval_line2' => $storedLines[1],
            'approval_line3' => $storedLines[2],
            'approval_line4' => $storedLines[3],
            'updated_user' => auth()->user()->username,
        ]);

        return response()->json(['ok' => true, 'row' => $this->approvalRows(collect([$row->fresh()]))->first()]);
    }

    // ───────────────────────── Update User (resigned employees) ─────────────────────────

    private const RE_NAME = "lower(btrim(coalesce(%1\$s.first_name,'') || ' ' || coalesce(%1\$s.last_name,'')))";

    private function resignedQuery(Request $request)
    {
        $q = ViewUsersTalenta::query()->where('status_talenta', 'Resigned')->orderByDesc('resign_date')->orderBy('employee_id');

        if (($d = trim((string) $request->query('department', ''))) !== '') {
            $q->where('organization_name', $d);
        }
        if (($c = trim((string) $request->query('company', ''))) !== '') {
            $q->where('branch', $c);
        }
        if (($search = trim((string) $request->query('search', ''))) !== '') {
            $like = '%'.$search.'%';
            $q->where(fn ($w) => $w->whereRaw("(COALESCE(first_name,'') || ' ' || COALESCE(last_name,'')) ILIKE ?", [$like])
                ->orWhereRaw('employee_id ILIKE ?', [$like])->orWhereRaw('organization_name ILIKE ?', [$like])->orWhereRaw('branch ILIKE ?', [$like]));
        }

        $state = (string) $request->query('state', '');
        if (in_array($state, ['rehired', 'pending', 'transferred'], true)) {
            $transferred = TrHrNpkTransfer::pluck('old_employee_id')->all();
            $rehired = "COALESCE(view_users_talenta.identity_number,'') <> '' AND EXISTS (SELECT 1 FROM view_users_talenta a WHERE a.status_talenta = 'Active'"
                .' AND a.identity_number = view_users_talenta.identity_number AND a.birth_date = view_users_talenta.birth_date'
                .' AND '.sprintf(self::RE_NAME, 'a').' = '.sprintf(self::RE_NAME, 'view_users_talenta').' AND a.employee_id <> view_users_talenta.employee_id)';
            if ($state === 'transferred') {
                $q->whereIn('employee_id', $transferred ?: ['__none__']);
            } else {
                $q->whereRaw($rehired);
                if ($state === 'pending') {
                    $q->whereNotIn('employee_id', $transferred ?: ['__none__']);
                }
            }
        }

        return $q;
    }

    private function normName($first, $last): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', trim((string) $first).' '.trim((string) $last))));
    }

    /** Active Talenta record of the same person (identity number + birth date + name) under a different NPK, per resigned NPK. */
    private function rehireMatches($resigned): array
    {
        $ids = $resigned->pluck('identity_number')->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $active = ViewUsersTalenta::where('status_talenta', 'Active')->whereIn('identity_number', $ids)
            ->get(['employee_id', 'user_id', 'first_name', 'last_name', 'birth_date', 'identity_number', 'job_position', 'organization_name', 'branch']);

        $out = [];
        foreach ($resigned as $r) {
            if (! $r->identity_number) {
                continue;
            }
            $hit = $active->first(fn ($a) => $a->identity_number === $r->identity_number
                && (string) $a->birth_date === (string) $r->birth_date
                && (string) $a->employee_id !== (string) $r->employee_id
                && $this->normName($a->first_name, $a->last_name) === $this->normName($r->first_name, $r->last_name));
            if ($hit) {
                $out[(string) $r->employee_id] = [
                    'npk' => (string) $hit->employee_id,
                    'name' => trim($hit->first_name.' '.$hit->last_name),
                    'position' => (string) ($hit->job_position ?? ''),
                    'department' => (string) ($hit->organization_name ?? ''),
                    'company' => (string) ($hit->branch ?? ''),
                ];
            }
        }

        return $out;
    }

    public function updateUserData(Request $request)
    {
        $query = $this->resignedQuery($request);
        $total = (clone $query)->count();
        $perPage = (int) $request->query('per_page', 10);
        if ($perPage > 0) {
            $query->forPage(max(1, (int) $request->query('page', 1)), $perPage);
        }
        $resigned = $query->get(['employee_id', 'user_id', 'first_name', 'last_name', 'birth_date', 'identity_number', 'organization_name', 'branch', 'job_position', 'resign_date']);
        $npks = $resigned->pluck('employee_id')->map('strval')->all();

        $usernames = $npks ? User::whereIn('npk', $npks)->pluck('username', 'npk') : collect();
        $approvals = $npks ? MsHrApproval::whereIn('employee_id', array_merge($npks, $usernames->values()->all()))->get(['employee_id', 'status']) : collect();
        $matches = $this->rehireMatches($resigned);
        $transfers = $npks ? TrHrNpkTransfer::whereIn('old_employee_id', $npks)->orderByDesc('id')->get()->unique('old_employee_id')->keyBy('old_employee_id') : collect();

        $rows = $resigned->map(function ($r) use ($usernames, $approvals, $matches, $transfers) {
            $npk = (string) $r->employee_id;
            $mine = $approvals->filter(fn ($a) => in_array((string) $a->employee_id, array_filter([$npk, (string) ($usernames[$npk] ?? '')]), true));
            $t = $transfers[$npk] ?? null;

            return [
                'employee_id' => $npk,
                'name' => trim($r->first_name.' '.$r->last_name),
                'username' => (string) ($usernames[$npk] ?? ''),
                'department' => (string) ($r->organization_name ?? ''),
                'company' => (string) ($r->branch ?? ''),
                'position' => (string) ($r->job_position ?? ''),
                'resign_date' => $r->resign_date ? substr((string) $r->resign_date, 0, 10) : '',
                'approval' => $mine->isEmpty() ? 'None' : ($mine->contains(fn ($a) => $a->status === 'A') ? 'Active' : 'Deactivated'),
                'match' => $matches[$npk] ?? null,
                'transfer' => $t ? ['new' => $t->new_employee_id, 'by' => $t->transferred_by, 'at' => substr((string) $t->transferred_at, 0, 16)] : null,
            ];
        })->values();

        return response()->json(['total' => $total, 'data' => $rows]);
    }

    /** Deactivate / reactivate the approval record of a resigned employee, so reports no longer pick it up. */
    public function updateUserDeactivate(Request $request)
    {
        $data = $request->validate(['employee_id' => 'required|string|max:100', 'active' => 'required|boolean']);
        $npk = $data['employee_id'];
        if (! ViewUsersTalenta::where('employee_id', $npk)->where('status_talenta', 'Resigned')->exists()) {
            return response()->json(['message' => 'Only resigned employees can be changed here.'], 422);
        }

        $n = MsHrApproval::whereIn('employee_id', $this->identsFor([$npk]))->update([
            'status' => $data['active'] ? 'A' : 'X',
            'updated_user' => auth()->user()->username,
            'updated_at' => now(),
        ]);
        if ($n === 0) {
            return response()->json(['message' => 'This employee has no approval record.'], 404);
        }

        return response()->json(['ok' => true, 'updated' => $n]);
    }

    /** Both sides of a transfer must really be the same person: old = Resigned, new = Active, same NIK + birth date + name. */
    private function transferPair(string $old, string $new): array
    {
        $o = ViewUsersTalenta::where('employee_id', $old)->where('status_talenta', 'Resigned')->first();
        $n = ViewUsersTalenta::where('employee_id', $new)->where('status_talenta', 'Active')->first();
        if (! $o || ! $n) {
            abort(response()->json(['message' => 'Old NPK must be a resigned employee and the new NPK an active one.'], 422));
        }
        if (trim((string) $o->identity_number) === '' || $o->identity_number !== $n->identity_number
            || (string) $o->birth_date !== (string) $n->birth_date
            || $this->normName($o->first_name, $o->last_name) !== $this->normName($n->first_name, $n->last_name)) {
            abort(response()->json(['message' => 'Name, date of birth and NIK of both NPKs do not match.'], 422));
        }
        if (TrHrNpkTransfer::where('old_employee_id', $old)->exists()) {
            abort(response()->json(['message' => 'This NPK has already been transferred.'], 422));
        }

        return [$o, $n];
    }

    private function transferCounts(string $old, string $new): array
    {
        $db = DB::connection('pgsql5');
        $tokens = "? = ANY(regexp_split_to_array(COALESCE(employee_id,''), '\\s*,\\s*'))";

        return [
            'approval_record' => MsHrApproval::whereIn('employee_id', $this->identsFor([$old]))->count(),
            'new_has_approval_record' => MsHrApproval::whereIn('employee_id', $this->identsFor([$new]))->exists(),
            'appraisals' => $db->table('tr_hr_appraisal')->where('employee_id', $old)->count(),
            'appraisals_history' => $db->table('tr_hr_appraisal_hist')->where('employee_id', $old)->count(),
            'target_templates' => $db->table('ms_hr_targetappraisal_hdr')->whereRaw($tokens, [$old])->count(),
        ];
    }

    public function updateUserTransferPreview(Request $request)
    {
        $data = $request->validate(['old' => 'required|string|max:100', 'new' => 'required|string|max:100']);
        [$o, $n] = $this->transferPair($data['old'], $data['new']);

        return response()->json([
            'old' => ['npk' => $data['old'], 'name' => trim($o->first_name.' '.$o->last_name), 'resign_date' => substr((string) $o->resign_date, 0, 10)],
            'new' => ['npk' => $data['new'], 'name' => trim($n->first_name.' '.$n->last_name), 'position' => (string) $n->job_position],
            'counts' => $this->transferCounts($data['old'], $data['new']),
        ]);
    }

    public function updateUserTransfer(Request $request)
    {
        $data = $request->validate(['old' => 'required|string|max:100', 'new' => 'required|string|max:100', 'note' => 'nullable|string|max:500']);
        [$o, $n] = $this->transferPair($data['old'], $data['new']);
        $old = $data['old'];
        $new = $data['new'];
        $by = auth()->user()->username;
        $counts = $this->transferCounts($old, $new);
        if ($counts['approval_record']) {
            return response()->json(['message' => 'Transfer approval belum tersedia setelah perpindahan database. Hubungi administrator.'], 409);
        }
        $db = DB::connection('pgsql5');

        $db->transaction(function () use ($db, $old, $new, $n, $o, $by, $counts, $data) {
            $stamp = ['updated_user' => $by, 'updated_at' => now()];

            $db->table('tr_hr_appraisal')->where('employee_id', $old)->update(['employee_id' => $new]);
            $db->table('tr_hr_appraisal_hist')->where('employee_id', $old)->update(['employee_id' => $new]);

            $db->update("UPDATE ms_hr_targetappraisal_hdr SET employee_id = array_to_string(ARRAY(
                    SELECT CASE WHEN btrim(t.x) = ? THEN ? ELSE btrim(t.x) END
                    FROM unnest(regexp_split_to_array(employee_id, '\\s*,\\s*')) WITH ORDINALITY AS t(x, o) ORDER BY t.o), ',')
                WHERE ? = ANY(regexp_split_to_array(COALESCE(employee_id,''), '\\s*,\\s*'))", [$old, $new, $old]);

            TrHrNpkTransfer::create([
                'old_employee_id' => $old, 'new_employee_id' => $new,
                'full_name' => trim($o->first_name.' '.$o->last_name), 'birth_date' => $o->birth_date, 'identity_number' => $o->identity_number,
                'old_user_id' => $o->user_id, 'new_user_id' => $n->user_id,
                'rows_affected' => json_encode($counts), 'note' => $data['note'] ?? null,
                'transferred_by' => $by, 'transferred_at' => now(),
            ]);
        });

        return response()->json(['ok' => true, 'counts' => $counts]);
    }

    public function updateUserHistory(Request $request)
    {
        $q = trim((string) $request->query('npk', ''));
        $rows = TrHrNpkTransfer::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('old_employee_id', $q)->orWhere('new_employee_id', $q)))
            ->orderByDesc('id')->limit(300)->get();

        return response()->json(['data' => $rows->map(fn ($r) => [
            'old' => $r->old_employee_id, 'new' => $r->new_employee_id, 'name' => $r->full_name,
            'by' => $r->transferred_by, 'at' => substr((string) $r->transferred_at, 0, 16), 'note' => $r->note,
            'counts' => json_decode((string) $r->rows_affected, true) ?: [],
        ])->values()]);
    }

    // ───────────────────────── Period (planning / monitoring / year-end windows) ─────────────────────────

    public function competencyData()
    {
        $competencies = \App\Models\MsHrCompetency::orderBy('group')->orderBy('competency_name')->get();
        return response()->json([
            'competencies' => $competencies,
            'levels' => \App\Models\MsHrCompetencyJoblevel::orderBy('job_level')->orderBy('competency_id')->get(),
            'legends' => \App\Models\MsHrLegendCompetencyJoblevel::orderBy('group')->orderBy('competency_id')->orderBy('competency_level')->get(),
            'job_levels' => ViewUsersTalenta::whereNotNull('job_level')->where('job_level', '<>', '')->distinct()->orderBy('job_level')->pluck('job_level'),
        ]);
    }

    public function competencySave(Request $request, string $kind)
    {
        abort_unless(in_array($kind, ['competency', 'level', 'legend'], true), 404);
        $rules = [
            'id' => 'nullable|integer', 'group' => 'required|in:staff,manager',
            'competency_id' => 'required|string|max:10',
        ];
        if ($kind === 'competency') $rules += ['competency_name' => 'required|string|max:50', 'type' => 'required|integer|between:1,6', 'status' => 'required|in:A,X'];
        if ($kind === 'level') $rules += ['job_level' => 'required|string|max:50', 'competency_level' => 'required|integer|between:1,5'];
        if ($kind === 'legend') $rules += ['competency_level' => 'required|integer|between:1,5', 'competency_level_name' => 'required|string|max:50', 'competency_descr' => 'nullable|string|max:255', 'legend_description' => 'required|string'];
        $data = $request->validate($rules);
        foreach (['competency_id', 'competency_name', 'job_level', 'competency_level_name', 'legend_description'] as $key) {
            if (isset($data[$key])) { $data[$key] = trim($data[$key]); if ($data[$key] === '') throw ValidationException::withMessages([$key => 'Field ini wajib diisi.']); }
        }
        $models = ['competency' => \App\Models\MsHrCompetency::class, 'level' => \App\Models\MsHrCompetencyJoblevel::class, 'legend' => \App\Models\MsHrLegendCompetencyJoblevel::class];
        $model = $models[$kind];
        $row = !empty($data['id']) ? $model::findOrFail($data['id']) : new $model();
        if ($row->exists && ((string) $row->competency_id !== $data['competency_id'] || $row->group !== $data['group'])) throw ValidationException::withMessages(['competency_id' => 'Kode dan group tidak dapat diubah setelah disimpan.']);
        if ($kind === 'competency' && !in_array([$data['group'], (int) $data['type']], [['staff', 4], ['manager', 5], ['manager', 6]], true)) throw ValidationException::withMessages(['type' => 'Gunakan Staff tipe 4 atau Manager tipe 5/6 untuk Performance Appraisal.']);
        $parent = null;
        if ($kind !== 'competency') {
            $parents = \App\Models\MsHrCompetency::where('group', $data['group'])->where('competency_id', $data['competency_id'])->get();
            if ($parents->count() !== 1) throw ValidationException::withMessages(['competency_id' => 'Competency harus tersedia dan unik untuk group ini.']);
            $parent = $parents->first();
        }
        $duplicate = $model::where('group', $data['group'])->where('competency_id', $data['competency_id'])->when($row->exists, fn ($q) => $q->where('id', '<>', $row->id));
        if ($kind === 'level') $duplicate->where('job_level', $data['job_level']);
        if ($kind === 'legend') $duplicate->where('competency_level', $data['competency_level']);
        if ($duplicate->exists()) throw ValidationException::withMessages(['competency_id' => 'Kombinasi data ini sudah ada.']);
        if ($kind === 'level' && !\App\Models\MsHrLegendCompetencyJoblevel::where('group', $data['group'])->where('competency_id', $data['competency_id'])->where('competency_level', $data['competency_level'])->exists()) throw ValidationException::withMessages(['competency_level' => 'Buat keterangan level dan target perilaku terlebih dahulu.']);
        if ($kind === 'legend' && $row->exists && (int) $row->competency_level !== (int) $data['competency_level'] && \App\Models\MsHrCompetencyJoblevel::where('group', $row->group)->where('competency_id', $row->competency_id)->where('competency_level', $row->competency_level)->exists()) throw ValidationException::withMessages(['competency_level' => 'Level sudah digunakan oleh job level dan tidak dapat diubah.']);
        $row->fill(collect($data)->except('id')->all());
        if ($kind === 'legend') { $row->competency_name = $parent->competency_name; $row->status = $row->status ?: 'A'; }
        if ($kind === 'level') $row->status = $row->status ?: 'A';
        if (!$row->exists) $row->created_user = $request->user()->username;
        $row->updated_user = $request->user()->username;
        $row->save();
        return response()->json(['ok' => true]);
    }

    public function referenceData(string $type)
    {
        abort_unless(in_array($type, ['aspect', 'uom'], true), 404);
        $model = $type === 'aspect' ? \App\Models\MsHrAspect::class : \App\Models\MsHrUom::class;
        $code = $type.'_id';
        $name = $type.'_name';
        return response()->json(['data' => $model::orderBy($name)->get()->map(fn ($row) => [
            'id' => $row->id, 'code' => $row->$code, 'name' => $row->$name,
            'description' => $type === 'uom' ? $row->uom_desc : null, 'status' => $row->status,
        ])]);
    }

    public function referenceSave(Request $request, string $type)
    {
        abort_unless(in_array($type, ['aspect', 'uom'], true), 404);
        $data = $request->validate([
            'id' => 'nullable|integer',
            'code' => 'required|string|max:'.($type === 'aspect' ? 25 : 10),
            'name' => 'required|string|max:'.($type === 'aspect' ? 255 : 20),
            'description' => 'nullable|string|max:50',
            'status' => 'required|in:A,X',
        ]);
        $code = trim($data['code']);
        $name = trim($data['name']);
        if ($code === '' || $name === '') throw ValidationException::withMessages(['name' => 'Kode dan nama wajib diisi.']);
        $model = $type === 'aspect' ? \App\Models\MsHrAspect::class : \App\Models\MsHrUom::class;
        $codeColumn = $type.'_id';
        $nameColumn = $type.'_name';
        if (!empty($data['id'])) {
            $row = $model::findOrFail($data['id']);
            if ($code !== (string) $row->$codeColumn) throw ValidationException::withMessages(['code' => 'Kode tidak dapat diubah karena digunakan oleh dokumen.']);
        } else {
            if ($model::whereRaw('LOWER('.$codeColumn.') = LOWER(?)', [$code])->exists()) throw ValidationException::withMessages(['code' => 'Kode sudah digunakan.']);
            $row = new $model();
            $row->$codeColumn = $code;
            if ($type === 'aspect') $row->created_user = $request->user()->username;
        }
        $row->$nameColumn = $name;
        $row->status = $data['status'];
        if ($type === 'uom') $row->uom_desc = isset($data['description']) ? trim($data['description']) : null;
        else $row->updated_user = $request->user()->username;
        $row->save();
        return response()->json(['ok' => true]);
    }

    private const PERIOD_PAIRS = [
        'start' => 'end', 'plan_start' => 'plan_end', 'monitoring_start' => 'monitoring_end', 'year_end_start' => 'year_end_end',
    ];

    public function periodData()
    {
        return response()->json(['data' => MsHrPeriode::orderByDesc('periode')->get()->map(fn ($r) => [
            'id' => $r->id, 'periode' => $r->periode, 'status' => $r->status, 'duedate' => $this->periodDate($r->duedate),
            'start' => $this->periodDate($r->start), 'end' => $this->periodDate($r->end),
            'plan_start' => $this->periodDate($r->plan_start), 'plan_end' => $this->periodDate($r->plan_end),
            'monitoring_start' => $this->periodDate($r->monitoring_start), 'monitoring_end' => $this->periodDate($r->monitoring_end),
            'year_end_start' => $this->periodDate($r->year_end_start), 'year_end_end' => $this->periodDate($r->year_end_end),
        ])]);
    }

    private function periodDate($value): ?string
    {
        return $value ? substr((string) $value, 0, 10) : null;
    }

    public function periodSave(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer', 'periode' => 'required|integer|between:2000,2100', 'status' => 'required|in:A,X', 'duedate' => 'nullable|date',
            'start' => 'required|date', 'end' => 'required|date',
            'plan_start' => 'nullable|date', 'plan_end' => 'nullable|date',
            'monitoring_start' => 'nullable|date', 'monitoring_end' => 'nullable|date',
            'year_end_start' => 'nullable|date', 'year_end_end' => 'nullable|date',
        ]);
        foreach (self::PERIOD_PAIRS as $from => $to) {
            if (empty($data[$from]) !== empty($data[$to])) {
                return response()->json(['message' => 'Fill both start and end dates, or leave both empty.'], 422);
            }
            if (! empty($data[$from]) && $data[$from] > $data[$to]) {
                return response()->json(['message' => 'A start date cannot be after its end date.'], 422);
            }
        }
        $dup = MsHrPeriode::where('periode', $data['periode'])->when($data['id'] ?? null, fn ($q, $id) => $q->where('id', '<>', $id))->exists();
        if ($dup) {
            return response()->json(['message' => 'This period year already exists.'], 422);
        }

        $username = auth()->user()->username;
        $fields = collect($data)->except('id')->all();
        if (! empty($data['id'])) {
            $row = MsHrPeriode::findOrFail($data['id']);
            $row->forceFill($fields + ['updated_user' => $username, 'updated_at' => now()])->save();
        } else {
            MsHrPeriode::create($fields + ['created_user' => $username, 'created_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }
}
