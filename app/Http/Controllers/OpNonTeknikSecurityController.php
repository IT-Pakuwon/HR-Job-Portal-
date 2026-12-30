<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\SysCalendar;
use App\Models\TrApproval;
use App\Models\TrMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Traits\RejectedJobList;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Operation Non Teknik > Daily Security (doctype DSC).
 * Same flow as Daily Parking: one report per company + department + day, rows come from Master Setup
 * (Position with its group, Shift, Item), the user only types the numbers. Approval, notes and attachments work the same way.
 */
class OpNonTeknikSecurityController extends Controller
{
    use RejectedJobList, \App\Http\Controllers\Traits\DailySavedRows;
    use UploadsToGcs;

    private const JOB_TABLE = 'tr_sc_daily';

    private const CONN = 'pgsql7';

    private const DEPARTMENTS = ['SECURITY' => 'Security'];

    private const EMP_TYPES = ['Inhouse', 'Outsource'];

    private const DOCTYPE = 'DSC';

    /** Report status: H Draft, D Revise (sent back by an approver, the creator edits it), P On Progress, C Completed, R Rejected, X Cancelled. */
    private const STATUS = ['H' => 'Draft', 'D' => 'Revise', 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'X' => 'Cancelled'];

    /** Item master sections: every item is counted as Ok / Tidak Ok. section => title shown on the form. */
    private const SECTIONS = [
        'ACCESS' => 'Building Access',
        'EQ_IN' => 'Perlengkapan Ring Dalam',
        'EQ_OUT' => 'Perlengkapan Ring Luar',
        'EQUIPMENT' => 'Equipment',
    ];

    /**
     * Free rows of the report: key => [label, fixed labels (one row each) or null for rows the user adds].
     * 'category' rows (Incident) keep a typed Category in the label column; 'start' = rows a new report starts with.
     */
    private const LINES = [
        'GLITCH' => ['label' => 'Glitch', 'fixed' => null, 'category' => false],
        'INCIDENT' => ['label' => 'Incident', 'fixed' => null, 'category' => true, 'start' => ['Kriminalitas', 'Kecelakaan']],
        'BRIEFING' => ['label' => 'Daily Briefing', 'fixed' => ['Shift 1', 'Shift 2', 'Shift 3'], 'category' => false],
    ];

    /** Item sections that carry a vendor => the column of tr_sc_daily holding its name. */
    private const VENDOR_COLUMNS = ['EQ_IN' => 'vendor_in', 'EQ_OUT' => 'vendor_out'];

    private const PHOTO_MAX_BYTES = 5 * 1024 * 1024;

    private const PHOTOS_PER_ROW = 50;

    /** Folder inside the GCS attachment bucket. */
    private const PHOTO_FOLDER = 'att-daily-department-rpt/sec';

    public const ATTACHMENT_MAX_BYTES = 5 * 1024 * 1024;

    /** The report date comes from Master Setup > Daily Rule: default and latest date of a report. */
    private function maxDate(): string
    {
        return \App\Support\DailyReportRule::maxDate('SECURITY');
    }

    /** A Draft with a report date before this is frozen: submit only, no edit. Null = no limit. */
    private function editDeadline(): ?string
    {
        return \App\Support\DailyReportRule::editDeadline('SECURITY');
    }

    /** Who may edit / cancel / upload to a report: anyone of the same company and department (USERACCESS), plus the creator. */
    private function canEditReport(object $report): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        $same = $user->hasRole('USERACCESS') && $this->companies()->contains('cpny_id', $report->cpny_id) && $this->inMyDepartment([$report->department_id]);

        return $same || strcasecmp((string) $report->created_by, (string) $user->username) === 0;
    }

    private function db()
    {
        return DB::connection(self::CONN);
    }

    /** View-only access to every report: the primary admin (any company), OM and GM (the reports of their own companies; the list is already limited to them). */
    private function seesAllReports(?string $cpny = null): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->isPrimaryAdmin()) {
            return true;
        }

        return ($user->hasRole('OMACCESS') || $user->hasRole('GMACCESS')) && ($cpny === null || $this->companies()->contains('cpny_id', $cpny));
    }

    /** May fill reports: USERACCESS in this screen's department. Everyone else can open the screen but only sees reports they approve. */
    private function canFill(): bool
    {
        $user = Auth::user();

        return (bool) ($user && $user->hasRole('USERACCESS') && $this->inMyDepartment(array_keys(self::DEPARTMENTS)));
    }

    /** Keep only the rows whose approval line includes the user (one query for all rows). */
    private function onlyMyApprovals($rows)
    {
        if ($rows->isEmpty()) {
            return $rows;
        }
        $me = strtolower(Auth::user()->username);
        $ctl = app(ApprovalController::class);
        $mine = TrApproval::where('aprv_doctype', self::DOCTYPE)->whereIn('refnbr', $rows->pluck('doc_no')->all())->get(['refnbr', 'aprv_username'])
            ->filter(fn ($a) => in_array($me, $ctl->normalizeApproverList($a->aprv_username), true))->pluck("refnbr")->unique()->all();

        return $rows->filter(fn ($r) => in_array($r->doc_no, $mine, true) || strcasecmp((string) $r->created_by, $me) === 0)->values();
    }

    /** Departments the user belongs to (id => name): the creator picks which one the report is created from when there is more than one. */
    private function myDepartments(): array
    {
        $ids = Auth::user()->scopedDepartmentIds();
        $names = \App\Models\MsDepartment::whereIn('department_id', $ids)->pluck('department_name', 'department_id')->all();

        return collect($ids)->mapWithKeys(fn ($id) => [$id => $names[$id] ?? $id])->all();
    }

    /** The chosen creator department when it is one of the user's own, else the first one. */
    private function creatorDepartment(Request $request): string
    {
        $mine = array_keys($this->myDepartments());
        $pick = (string) $request->input('created_department');

        return in_array($pick, $mine, true) ? $pick : (string) ($mine[0] ?? '');
    }

    /** Name of a department id (the creator's department shown on a saved report). */
    private function departmentLabel(?string $id): string
    {
        $id = trim((string) $id);

        return $id === '' ? '' : (string) (\App\Models\MsDepartment::where('department_id', $id)->value('department_name') ?? $id);
    }

    private function authorizeAccess(): void
    {
        abort_unless(Auth::check(), 403);
    }

    /** The user's own department (users.department_id, comma separated; full-scope roles have every department) covers one of these department ids. */
    private function inMyDepartment(array $departments): bool
    {
        $mine = Auth::user()->scopedDepartmentIds();

        return count(array_intersect(array_map('strtoupper', $departments), array_map('strtoupper', $mine))) > 0;
    }

    private function isApprover(?string $docNo): bool
    {
        $user = Auth::user();
        if (! $user || ! $docNo) {
            return false;
        }
        $ctl = app(ApprovalController::class);
        foreach (TrApproval::where(['refnbr' => $docNo, 'aprv_doctype' => self::DOCTYPE])->pluck('aprv_username') as $names) {
            if (in_array(strtolower($user->username), $ctl->normalizeApproverList($names), true)) {
                return true;
            }
        }

        return false;
    }

    private function canOpen(object $report): bool
    {
        $user = Auth::user();
        $own = $user && $user->hasRole('USERACCESS') && $this->companies()->contains('cpny_id', $report->cpny_id) && $this->inMyDepartment([$report->department_id]);
        $mine = $user && strcasecmp((string) $report->created_by, (string) $user->username) === 0;

        return $own || $mine || $this->seesAllReports($report->cpny_id) || $this->isApprover($report->doc_no);
    }

    /** Called by the shared attachment upload for doctype DSC: only the creator uploads, 5 MB per file. */
    public static function checkAttachmentUpload(Request $request, string $docNo): ?\Illuminate\Http\JsonResponse
    {
        $report = DB::connection(self::CONN)->table('tr_sc_daily')->where('doc_no', $docNo)->first();
        if (! $report || ! app(static::class)->canEditReport($report)) {
            return response()->json(['success' => false, 'message' => 'Only people of the same company and department can upload attachments to this report.'], 403);
        }
        foreach ((array) $request->file('attachments') as $f) {
            if ($f && $f->getSize() > self::ATTACHMENT_MAX_BYTES) {
                return response()->json(['success' => false, 'message' => '"'.$f->getClientOriginalName().'" is bigger than 5 MB.'], 422);
            }
        }

        return null;
    }

    /** Companies this user may fill, in the order of the user's own company list. */
    private function companies()
    {
        $ids = array_values(Auth::user()->scopedCompanyIds());

        return DB::connection('pgsql2')->table('ms_company')->where('status', 'A')->whereIn('cpny_id', $ids)
            ->get(['cpny_id', 'cpny_name'])
            ->sortBy(fn ($c) => array_search($c->cpny_id, $ids))->values();
    }

    private function holidays(string $from, string $to)
    {
        return SysCalendar::where('status', 'A')->whereNull('deleted_at')->where('internal_date_exception', true)
            ->whereBetween('date_calendar', [$from, $to])->pluck('date_calendar_descr', 'date_calendar')
            ->mapWithKeys(fn ($d, $k) => [substr((string) $k, 0, 10) => $d]);
    }

    private function dayInfo(string $date, $holidays = null): array
    {
        $holiday = ($holidays ?? $this->holidays($date, $date))->get($date);
        $w = (int) date('w', strtotime($date));

        return ['type' => ($w === 0 || $w === 6 || $holiday) ? 'Weekend' : 'Weekday', 'holiday' => $holiday];
    }

    /** Company ids that have Security master data in Master Setup. */
    private function withMasters(): array
    {
        $dept = array_key_first(self::DEPARTMENTS);

        return collect(['ms_department_position', 'ms_department_shift', 'ms_department_item'])
            ->flatMap(fn ($t) => $this->db()->table($t)->where(['status' => 'A', 'department_id' => $dept])->distinct()->pluck('cpny_id'))
            ->unique()->values()->all();
    }

    private function scope(Request $request): array
    {
        $cpny = (string) $request->input('cpny_id');
        $dept = (string) $request->input('department_id');
        $date = (string) $request->input('report_date');

        abort_unless($this->companies()->contains('cpny_id', $cpny), 403, 'You cannot fill this company.');
        abort_unless(isset(self::DEPARTMENTS[$dept]), 422, 'Unknown department.');
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false, 422, 'Pick a valid date.');

        return [$cpny, $dept, $date];
    }

    public function index()
    {
        abort_unless(Auth::check(), 403);

        return view('pages.opnonteknik.security', [
            'canFill' => $this->canFill(),
            'companies' => $this->companies(),
            'today' => now()->toDateString(),
            'monthStart' => now()->startOfMonth()->toDateString(),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorizeAccess();
        abort_unless($this->canFill(), 403, 'Only users of this department can create a report.');

        return $this->formView(null, null, (string) $request->query('cpny', ''), $this->startDate($request->query('date')));
    }

    /** Before the Add page opens: which companies already have a live report for H-1 (one report per company + day). */
    public function check()
    {
        $this->authorizeAccess();
        $date = $this->maxDate();
        $dept = array_key_first(self::DEPARTMENTS);
        $ok = $this->withMasters();
        $companies = $this->companies()->filter(fn ($c) => in_array($c->cpny_id, $ok, true))->values();
        $reports = $this->db()->table('tr_sc_daily')->where(['department_id' => $dept, 'report_date' => $date])
            ->whereIn('cpny_id', $companies->pluck('cpny_id'))->whereNotIn('status', ['X', 'R'])->get()->keyBy('cpny_id');

        return response()->json([
            'date' => $date,
            'companies' => $companies->map(function ($c) use ($reports) {
                $r = $reports[$c->cpny_id] ?? null;

                return ['cpny_id' => $c->cpny_id, 'cpny_name' => $c->cpny_name, 'report' => $r ? [
                    'doc_no' => $r->doc_no, 'status' => $r->status, 'status_name' => self::STATUS[$r->status] ?? $r->status, 'eid' => Hashids::encode($r->id),
                ] : null];
            })->values(),
        ]);
    }

    public function edit(string $eid)
    {
        $this->authorizeAccess();
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->companies()->contains('cpny_id', $report->cpny_id), 404);

        abort_unless($this->canEditReport($report), 403, "Only people of the same company and department (or the creator, ".$report->created_by.") can edit this report.");
        return $this->formView((int) $id, $report->cpny_id);
    }

    public function show(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->canOpen($report), 404);

        return view('pages.opnonteknik.security-view', [
            'departments' => self::DEPARTMENTS,
            'companies' => $this->companies()->values(),
            'reportId' => (int) $id,
            'eid' => $eid,
            'initial' => $this->data(new Request(['report_id' => $id, 'view' => 1]))->getData(),
            'approvalRows' => $this->approvalRows($report)->map(fn ($a) => $a->only(['aprv_leveling', 'aprv_name', 'aprv_dateafter', 'aprv_datebefore', 'status']))->values(),
            'status' => $report->status,
            'canAct' => $report->status === 'P' && app(ApprovalController::class)->assertUserCanAct($report->doc_no, self::DOCTYPE, 'approve', Auth::user()->username)[0],
            'isCreator' => $this->canEditReport($report),
        ]);
    }

    /** Approval line of a report: only the latest round; empty for a Draft. */
    private function approvalRows(object $report)
    {
        if (in_array($report->status, ['H', 'D'], true)) {
            return collect();
        }
        $rows = TrApproval::where(['refnbr' => $report->doc_no, 'aprv_doctype' => self::DOCTYPE])->where('status', '!=', 'X')->orderBy('id')->get();
        $start = 0;
        foreach ($rows as $i => $a) {
            if ($i > 0 && (int) $a->aprv_leveling <= (int) $rows[$i - 1]->aprv_leveling) {
                $start = $i;
            }
        }

        return $rows->slice($start)->values();
    }

    public function pdf(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->canOpen($report), 404);

        $d = $this->data(new Request(['report_id' => $id, 'view' => 1]))->getData(true);
        $notes = TrMessage::where(['refnbr' => $report->doc_no, 'doctype' => self::DOCTYPE, 'message_type' => 'NOTE'])->whereNull('deleted_at')->orderBy('id')->get(['name', 'username', 'message', 'message_date', 'created_at'])
            ->each(fn ($n) => $n->message = self::cleanNoteHtml((string) $n->message));

        return \PDF::loadView('pages.opnonteknik.pdf_security', [
            'd' => $d,
            'approval' => $this->approvalRows($report),
            'notes' => $notes,
            'dept' => self::DEPARTMENTS[$report->department_id] ?? $report->department_id,
        ])->setPaper('a4', 'portrait')->stream("daily_security_{$report->doc_no}.pdf");
    }

    private function formView(?int $reportId, ?string $keepCompany = null, string $firstCompany = '', ?string $startDate = null)
    {
        $ok = $this->withMasters();
        $list = $this->companies()->filter(fn ($c) => in_array($c->cpny_id, $ok, true) || $c->cpny_id === $keepCompany)->values();
        if ($firstCompany !== '') {
            $list = $list->sortBy(fn ($c) => $c->cpny_id === $firstCompany ? 0 : 1)->values();
        }

        return view('pages.opnonteknik.security-form', [
            'departments' => self::DEPARTMENTS,
            'myDepartments' => $this->myDepartments(),
            'companies' => $list,
            'maxDate' => $this->maxDate(),
            'startDate' => $startDate,
            'editDeadline' => $this->editDeadline(),
            'reportId' => $reportId,
        ]);
    }

    public function list(Request $request)
    {
        abort_unless(Auth::check(), 403);
        $companies = $this->companies()->keyBy('cpny_id');
        $cpny = (string) $request->input('cpny_id');
        abort_unless($cpny === '' || $companies->has($cpny), 403, 'You cannot see this company.');
        $from = (string) $request->input('from');
        $to = (string) $request->input('to');
        foreach ([$from, $to] as $d) {
            abort_unless($d === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false), 422, 'Pick a valid date.');
        }

        $rows = $this->db()->table('tr_sc_daily as r')
            ->whereIn('r.cpny_id', $cpny !== '' ? [$cpny] : $companies->keys()->all())
            ->when($from !== '', fn ($q) => $q->where('r.report_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->where('r.report_date', '<=', $to))
            ->orderByDesc('r.report_date')->orderBy('r.cpny_id')->limit(2000)
            ->get(['r.id', 'r.doc_no', 'r.status', 'r.cpny_id', 'r.department_id', 'r.report_date', 'r.created_by', 'r.created_at', 'r.updated_by', 'r.updated_at', 'r.created_department',
                DB::raw('(select coalesce(sum(m.qty), 0) from tr_sc_daily_manpower m where m.report_id = r.id) as manpower')]);

        if (! $this->canFill() && ! $this->seesAllReports()) {
            $rows = $this->onlyMyApprovals($rows);
        }

        $holidays = $rows->isEmpty() ? collect() : $this->holidays($rows->min('report_date'), $rows->max('report_date'));

        $deptNames = \App\Models\MsDepartment::whereIn('department_id', $rows->pluck('created_department')->filter()->unique()->all())->pluck('department_name', 'department_id');

        return response()->json(['rows' => $rows->map(function ($r) use ($companies, $holidays, $deptNames) {
            $day = $this->dayInfo($r->report_date, $holidays);

            return [
                'id' => $r->id, 'eid' => Hashids::encode($r->id), 'doc_no' => $r->doc_no, 'status' => $r->status, 'status_name' => self::STATUS[$r->status] ?? $r->status, 'cpny_id' => $r->cpny_id, 'company' => $r->cpny_id.' - '.($companies[$r->cpny_id]->cpny_name ?? ''),
                'created_department' => $r->created_department ? ($deptNames[$r->created_department] ?? $r->created_department) : '', 'department_id' => $r->department_id, 'department' => self::DEPARTMENTS[$r->department_id] ?? $r->department_id,
                'report_date' => $r->report_date, 'day' => date('D', strtotime($r->report_date)), 'day_type' => $day['type'], 'holiday' => $day['holiday'],
                'manpower' => (int) $r->manpower,
                'created_by' => $r->created_by, 'saved_at' => $r->updated_at ?? $r->created_at,
            ];
        })->values()]);
    }

    /** The form for one company + department + day: the master rows plus whatever was saved. */
    public function data(Request $request)
    {
        if ($request->filled('report_id')) {
            $report = $this->db()->table('tr_sc_daily')->where('id', (int) $request->input('report_id'))->first();
            abort_unless($report && $this->canOpen($report), 404);
            [$cpny, $dept, $date] = [$report->cpny_id, $report->department_id, $report->report_date];
        } else {
            $this->authorizeAccess();
            [$cpny, $dept, $date] = $this->scope($request);
            $report = $this->db()->table('tr_sc_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereNotIn('status', ['X', 'R'])->first();
            abort_unless(! $report || $this->canOpen($report), 403, "A report for this day already exists, created by ".$report?->created_by.".");
        }
        $rid = $report?->id;

        // ---- Man Power: Inhouse / Outsource, each split in groups (Security, Cleaning Mall, Landscape ...)
        $mpValues = $rid ? $this->db()->table('tr_sc_daily_manpower')->where('report_id', $rid)->get()->groupBy('position_id') : collect();
        $mpNotes = $rid ? $this->db()->table('tr_sc_daily_manpower_note')->where('report_id', $rid)->get()->keyBy('position_id') : collect();
        $manpower = [];
        foreach (self::EMP_TYPES as $emp) {
            $shifts = $this->masterRows('ms_department_shift', ['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp], $mpValues->flatten(1)->pluck('shift_id'), $report)
                ->orderBy('sort_no')->orderBy('id')->get(['id', 'shift_name', 'is_off', 'time_from', 'time_to']);
            $positions = $this->masterRows('ms_department_position', ['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp], $mpValues->keys()->merge($mpNotes->keys()), $report)
                ->orderBy('sort_no')->orderBy('id')->get(['id', 'position_name', 'group_name']);
            $groups = [];
            foreach ($positions->groupBy(fn ($p) => $p->group_name ?: $emp) as $name => $rows) {
                $groups[] = ['name' => (string) $name, 'positions' => $rows->map(function ($p) use ($mpValues, $mpNotes) {
                    $vals = [];
                    foreach ($mpValues->get($p->id, collect()) as $v) {
                        $vals[$v->shift_id] = (int) $v->qty;
                    }

                    return ['id' => $p->id, 'name' => $p->position_name, 'values' => (object) $vals, 'remark' => $mpNotes[$p->id]->remark ?? '', 'existing' => (isset($mpNotes[$p->id]) && $mpNotes[$p->id]->existing_total !== null) ? (int) $mpNotes[$p->id]->existing_total : ''];
                })->values()];
            }
            $manpower[] = [
                'emp_type' => $emp,
                'shifts' => $shifts->map(fn ($s) => [
                    'id' => $s->id, 'name' => $s->shift_name, 'is_off' => (bool) $s->is_off,
                    'time' => ($s->time_from && $s->time_to) ? str_replace(':', '.', substr($s->time_from, 0, 5)).'-'.str_replace(':', '.', substr($s->time_to, 0, 5)) : '',
                ])->values(),
                'groups' => $groups,
            ];
        }

        // ---- Items: Building Access / Perlengkapan Ring Dalam / Ring Luar / Equipment (each counted Ok / Tidak Ok)
        $saved = $rid ? $this->db()->table('tr_sc_daily_item')->where('report_id', $rid)->get()->keyBy('item_id') : collect();
        $items = [];
        foreach (array_keys(self::SECTIONS) as $sec) {
            $rows = $this->masterRows('ms_department_item', ['cpny_id' => $cpny, 'department_id' => $dept, 'section' => $sec], $saved->keys(), $report)
                ->orderBy('sort_no')->orderBy('id')->get(['id', 'item_name']);
            $items[$sec] = $rows->map(function ($i) use ($saved) {
                $s = $saved[$i->id] ?? null;
                $n = fn ($v) => ($v === null || $v === '') ? '' : (float) $v;

                return ['id' => $i->id, 'name' => $i->item_name, 'ok' => $s ? $n($s->ok_qty) : '', 'notok' => $s ? $n($s->notok_qty) : '', 'remark' => $s->remark ?? ''];
            })->values();
        }

        // ---- Glitch / Incident / Daily Briefing rows
        $savedLines = $rid ? $this->db()->table('tr_sc_daily_line')->where('report_id', $rid)->orderBy('line_no')->orderBy('id')->get()->groupBy('section') : collect();
        $lines = [];
        foreach (self::LINES as $key => $def) {
            $rows = $savedLines->get($key, collect());
            $map = fn ($r) => [
                'label' => $r->label ?? '', 'sub_label' => $r->sub_label ?? '', 'description' => (string) $r->description, 'remark' => (string) $r->remark,
                'photos' => collect(json_decode($r->photos ?: '[]', true))->map(fn ($p) => $p + ['url' => $this->photoUrl($p['path'] ?? '')])->values(),
            ];
            if ($def['fixed']) {
                $byLabel = $rows->keyBy('label');
                $lines[$key] = collect($def['fixed'])->map(fn ($l) => isset($byLabel[$l]) ? $map($byLabel[$l]) : ['label' => $l, 'sub_label' => '', 'description' => '', 'remark' => '', 'photos' => []])->values();
            } else {
                $lines[$key] = $rows->map($map)->values();
            }
        }

        // Incident categories come from Master Setup > Category (the fixed starter names only if the master has none)
        $categories = $this->db()->table('ms_department_category')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'status' => 'A'])
            ->orderBy('sort_no')->orderBy('id')->get(['category_name', 'sub_categories']);
        $subCategories = $categories->mapWithKeys(fn ($c) => [$c->category_name => collect(explode(',', (string) $c->sub_categories))->map(fn ($s) => trim($s))->filter()->values()->all()]);
        $categories = $categories->pluck('category_name')->all();

        return response()->json([
            'scope' => ['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date],
            'company_name' => DB::connection('pgsql2')->table('ms_company')->where('cpny_id', $cpny)->value('cpny_name'),
            'day' => $this->dayInfo($date),
            'report' => $report ? [
                'id' => $report->id, 'doc_no' => $report->doc_no, 'status' => $report->status, 'status_name' => self::STATUS[$report->status] ?? $report->status,
                'eid' => Hashids::encode($report->id), 'note' => $this->lastNote($report->doc_no, $report->status),
                'can_note' => ! in_array($report->status, ['H', 'D'], true) && $this->isApprover($report->doc_no),
                'can_act' => $report->status === 'P' && app(ApprovalController::class)->assertUserCanAct($report->doc_no, self::DOCTYPE, 'approve', Auth::user()->username)[0],
                'created_by' => $report->created_by, 'created_at' => $report->created_at,
                'created_department' => $this->departmentLabel($report->created_department ?? null),
                'is_creator' => $this->canEditReport($report),
                'redo' => $this->replacesRejected($cpny, $dept, $date),
                'updated_by' => $report->updated_by ?? $report->created_by, 'updated_at' => $report->updated_at ?? $report->created_at, 'version' => (string) ($report->updated_at ?? $report->created_at),
            ] : null,
            'manpower' => $manpower,
            'items' => $items,
            'vendors' => $vendors = $this->activeVendors($cpny, $dept),
            // a new report gets the vendor filled in when the Ring has only one
            'vendor' => collect(self::VENDOR_COLUMNS)->map(fn ($col, $sec) => $report ? (string) ($report->{$col} ?? '') : (count($vendors[$sec]) === 1 ? $vendors[$sec][0] : '')),
            'lines' => $lines,
            'line_defs' => collect(self::LINES)->map(fn ($d, $k) => ['key' => $k, 'label' => $d['label'], 'fixed' => (bool) $d['fixed'], 'category' => $d['category'], 'start' => ($d['category'] && $categories) ? $categories : ($d['start'] ?? [])])->values(),
            'categories' => $categories,
            'sub_categories' => (object) $subCategories->all(),
            'incidents' => $this->completedIncidents($cpny, $date),
            'section_titles' => self::SECTIONS,
        ]);
    }

    /**
     * B. Incident also lists the Incident Report Log (TIR) documents of this company and day that are Completed (fully approved),
     * type Security. They are read live, never copied into the daily report, so a report approved later still shows up.
     */
    private function completedIncidents(string $cpny, string $date): array
    {
        $rows = \App\Models\TrIncidentReport::where(['cpny_id' => $cpny, 'department_opr_id' => 'SECURITY', 'status' => 'C'])
            ->whereDate('incident_date', $date)->orderBy('incident_time')->orderBy('incident_id')->get();
        if ($rows->isEmpty()) {
            return [];
        }
        $names = DB::connection('pgsql2')->table('ms_category')->whereIn('categoryid', $rows->pluck('category_id')->merge($rows->pluck('sub_category_id'))->filter()->unique()->values()->all())
            ->whereIn('type', ['Incident_report', 'Incident_subreport'])->pluck('category_name', 'categoryid');

        return $rows->map(function ($r) use ($names) {
            $story = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>'], "\n", (string) $r->chronology)), ENT_QUOTES | ENT_HTML5));
            $where = implode(' · ', array_filter([substr((string) $r->incident_time, 0, 5), $r->incident_place]));

            return [
                'doc_no' => $r->incident_id, 'url' => url('/showincidentreport/'.Hashids::encode($r->id)),
                'label' => $names[$r->category_id] ?? $r->category_id, 'sub_label' => $names[$r->sub_category_id] ?? '',
                'description' => trim($where."\n".\Illuminate\Support\Str::limit($story, 600)),
            ];
        })->all();
    }

    /** Upload one photo or file of a row (Glitch, Incident, Briefing). It is stored on the public disk; the path travels with the row when the report is saved. */
    public function photo(Request $request)
    {
        $this->authorizeAccess();
        // only people who can fill or edit a report: this department's users, or the creator of one
        abort_unless($this->canFill() || $this->db()->table('tr_sc_daily')->whereRaw('lower(created_by) = ?', [strtolower(Auth::user()->username)])->exists(), 403, 'You cannot upload to Daily Security.');
        $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,zip', 'max:'.(self::PHOTO_MAX_BYTES / 1024)]], ['photo.max' => 'A file can be 5 MB at most.', 'photo.mimes' => 'Only photos (jpg, png, webp, gif) or files (pdf, doc, docx, xls, xlsx, ppt, pptx, csv, txt, zip).']);
        $file = $request->file('photo');
        $path = $this->gcsUpload($file, self::PHOTO_FOLDER);

        return response()->json(['ok' => true, 'path' => $path, 'name' => $file->getClientOriginalName(), 'url' => $this->photoUrl($path)]);
    }

    /** Browser URL of a row photo: GCS signed link; photos saved before the GCS move are still on the local public disk. */
    private function photoUrl(string $path): ?string
    {
        if ($path !== '' && is_file(storage_path('app/public/'.$path))) {
            return '/storage/'.ltrim($path, '/');
        }

        return $this->gcsSignedUrl($path, 180);
    }

    /** Image source for the PDF: local file path, or the GCS bytes as a data URI. */
    public function photoPdfSrc(string $path): ?string
    {
        if ($path !== '' && is_file(storage_path('app/public/'.$path))) {
            return storage_path('app/public/'.$path);
        }
        $bytes = $this->gcsDownload($path);

        return $bytes ? 'data:'.((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg').';base64,'.base64_encode($bytes) : null;
    }

    /** Vendor names of Master Setup > Vendor for this company and department, per Ring section. */
    private function activeVendors(string $cpny, string $dept): array
    {
        $rows = $this->db()->table('ms_department_vendor')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'status' => 'A'])
            ->orderBy('sort_no')->orderBy('id')->get(['section', 'vendor_name']);

        return collect(self::VENDOR_COLUMNS)->map(fn ($col, $sec) => $rows->where('section', $sec)->pluck('vendor_name')->values()->all())->all();
    }

    public function save(Request $request)
    {
        $this->authorizeAccess();
        [$cpny, $dept, $date] = $this->scope($request);
        abort_unless($date <= $this->maxDate(), 422, 'The report date cannot be later than '.$this->maxDate().'.');
        $submit = $request->input('action') === 'submit';
        // a Draft past its edit period is frozen: submit only, no edit
        $frozen = $this->editDeadline() !== null && $date < $this->editDeadline()
            && ! $this->db()->table('tr_sc_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereIn('status', ['D', 'R'])->exists();   // a revised report, and the redo of a rejected one, stay open
        abort_if($frozen && ! $submit, 422, 'This Draft can no longer be edited. You can only submit it as it is.');

        $request->validate([
            'manpower' => ['array'], 'manpower.*.position_id' => ['required', 'integer'], 'manpower.*.shift_id' => ['required', 'integer'], 'manpower.*.qty' => ['required', 'integer', 'min:0'],
            'notes' => ['array'], 'notes.*.position_id' => ['required', 'integer'], 'notes.*.remark' => ['nullable', 'string', 'max:500'], 'notes.*.existing' => ['nullable', 'integer', 'min:0'],
            'items' => ['array'], 'items.*.item_id' => ['required', 'integer'],
            'items.*.ok' => ['nullable', 'numeric', 'min:0'], 'items.*.notok' => ['nullable', 'numeric', 'min:0'], 'items.*.remark' => ['nullable', 'string', 'max:500'],
            'vendor' => ['array'], 'vendor.*' => ['nullable', 'string', 'max:150'],
            'lines' => ['array'], 'lines.*.section' => ['required', 'string'], 'lines.*.label' => ['nullable', 'string', 'max:100'], 'lines.*.sub_label' => ['nullable', 'string', 'max:150'],
            'lines.*.description' => ['nullable', 'string', 'max:5000'], 'lines.*.remark' => ['nullable', 'string', 'max:5000'],
            'lines.*.photos' => ['nullable', 'array', 'max:'.self::PHOTOS_PER_ROW], 'lines.*.photos.*.path' => ['required', 'string', 'max:300'], 'lines.*.photos.*.name' => ['nullable', 'string', 'max:200'],
        ]);

        // every id must be a master row of this company (and department); rows whose master row is gone are skipped and counted
        $okPos = $this->db()->table('ms_department_position')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $okShift = $this->db()->table('ms_department_shift')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $okItem = $this->db()->table('ms_department_item')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $skipped = 0;
        $keep = function (string $list, array $rules) use ($request, &$skipped) {
            $rows = collect($request->input($list, []));
            $kept = $rows->filter(function ($r) use ($rules) {
                foreach ($rules as $key => $allowed) {
                    if (! in_array($r[$key] ?? null, $allowed)) {
                        return false;
                    }
                }

                return true;
            })->values()->all();
            $skipped += $rows->count() - count($kept);
            $request->merge([$list => $kept]);
        };
        $keep('manpower', ['position_id' => $okPos, 'shift_id' => $okShift]);
        $keep('notes', ['position_id' => $okPos]);
        $keep('items', ['item_id' => $okItem]);
        $keep('lines', ['section' => array_keys(self::LINES)]);
        // a photo path must be one this module stored
        foreach ($request->input('lines', []) as $i => $l) {
            foreach ($l['photos'] ?? [] as $p) {
                abort_unless(str_starts_with($p['path'], self::PHOTO_FOLDER.'/') && ! str_contains($p['path'], '..'), 422, 'Invalid photo.');
            }
        }
        if ($submit && ! $frozen) {
            $missing = $this->missingForSubmit($request, $cpny, $dept);
            if ($missing !== null) {
                throw ValidationException::withMessages(['_' => $missing]);
            }
        }

        $user = Auth::user()->username;
        [$rid, $docNo] = DB::connection(self::CONN)->transaction(function () use ($request, $cpny, $dept, $date, $user, $frozen) {
            $db = $this->db();
            $existing = $db->table('tr_sc_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereNotIn('status', ['X', 'R'])->lockForUpdate()->first();
            if ($existing && $request->boolean('is_new')) {
                throw ValidationException::withMessages(['_' => 'A report for this date already exists ('.$existing->doc_no.'). Open it from the list and edit it.']);
            }
            if ($existing && ! in_array($existing->status, ['H', 'D'], true)) {
                throw ValidationException::withMessages(['_' => 'This report is already '.strtolower(self::STATUS[$existing->status]).' and can no longer be changed.']);
            }
            if ($existing) {
                if (! $this->canEditReport($existing)) {
                    throw ValidationException::withMessages(['_' => 'This Draft belongs to '.$existing->created_by.'. Only people of the same company and department can change it.']);
                }
                if ($request->has('base_version') && (string) $request->input('base_version') !== (string) ($existing->updated_at ?? $existing->created_at)) {
                    throw ValidationException::withMessages(['_' => 'This report was changed after you opened it. Reload the page and try again.']);
                }
                $rid = $existing->id;
                $docNo = $existing->doc_no;
                $db->table('tr_sc_daily')->where('id', $rid)->update(['updated_by' => $user, 'updated_at' => now()]);
            } else {
                if (! $this->canFill()) {
                    throw ValidationException::withMessages(['_' => 'Only users of this department can create a report.']);
                }
                if ($frozen) {
                    throw ValidationException::withMessages(['_' => 'There is no Draft for this date, and a report can no longer be created for it.']);
                }
                $docNo = $this->nextDocNo($date);
                try {
                    $rid = $db->table('tr_sc_daily')->insertGetId(['doc_no' => $docNo, 'status' => 'H', 'cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date, 'created_by' => $user, 'created_at' => now()] + (\Illuminate\Support\Facades\Schema::connection(self::CONN)->hasColumn('tr_sc_daily', 'created_department') ? ['created_department' => $this->creatorDepartment($request)] : []));
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    throw ValidationException::withMessages(['_' => 'A report for this date was just created by someone else. Open it from the list and edit it.']);
                }
            }

            if ($frozen) {
                return [$rid, $docNo]; // submit as it is: the saved rows stay untouched
            }

            // only a name of the Vendor master (also one switched off since it was picked)
            $known = $db->table('ms_department_vendor')->where(['cpny_id' => $cpny, 'department_id' => $dept])->get(['section', 'vendor_name']);
            $db->table('tr_sc_daily')->where('id', $rid)->update(collect(self::VENDOR_COLUMNS)->mapWithKeys(function ($col, $sec) use ($request, $known) {
                $name = (string) $request->input('vendor.'.$sec);

                return [$col => $known->where('section', $sec)->contains('vendor_name', $name) ? $name : null];
            })->all());

            foreach (['tr_sc_daily_manpower', 'tr_sc_daily_manpower_note', 'tr_sc_daily_item', 'tr_sc_daily_line'] as $t) {
                $db->table($t)->where('report_id', $rid)->delete();
            }
            $ins = fn ($table, $rows) => $rows ? $db->table($table)->insert($rows) : null;
            $ins('tr_sc_daily_manpower', collect($request->input('manpower', []))->map(fn ($r) => ['report_id' => $rid, 'position_id' => $r['position_id'], 'shift_id' => $r['shift_id'], 'qty' => $r['qty']])->all());
            $ins('tr_sc_daily_manpower_note', collect($request->input('notes', []))
                ->map(fn ($r) => ['report_id' => $rid, 'position_id' => $r['position_id'], 'remark' => trim((string) ($r['remark'] ?? '')) ?: null, 'existing_total' => (isset($r['existing']) && $r['existing'] !== '') ? (int) $r['existing'] : null])
                ->filter(fn ($r) => $r['remark'] !== null || $r['existing_total'] !== null)->values()->all());
            $num = fn ($v) => ($v === null || $v === '') ? null : (float) $v;
            $ins('tr_sc_daily_item', collect($request->input('items', []))->map(fn ($r) => [
                'report_id' => $rid, 'item_id' => $r['item_id'], 'ok_qty' => $num($r['ok'] ?? null), 'notok_qty' => $num($r['notok'] ?? null),
                'remark' => trim((string) ($r['remark'] ?? '')) ?: null,
            ])->all());
            $lineNo = [];
            $ins('tr_sc_daily_line', collect($request->input('lines', []))->map(function ($r) use ($rid, &$lineNo) {
                $sec = $r['section'];
                $fixed = self::LINES[$sec]['fixed'];
                $label = $fixed ? ($r['label'] ?? null) : (self::LINES[$sec]['category'] ? (mb_substr(trim((string) ($r['label'] ?? '')), 0, 100) ?: null) : null);
                $subLabel = self::LINES[$sec]['category'] && $label !== null ? (trim((string) ($r['sub_label'] ?? '')) ?: null) : null;
                $desc = trim((string) ($r['description'] ?? ''));
                $remark = trim((string) ($r['remark'] ?? ''));
                $photos = collect($r['photos'] ?? [])->map(fn ($p) => ['path' => $p['path'], 'name' => $p['name'] ?? basename($p['path'])])->values()->all();
                if ($fixed && ! in_array($label, $fixed, true)) {
                    return null;
                }
                if ($desc === '' && $remark === '' && ! $photos && $subLabel === null) {
                    return null;    // an empty row is not saved; a picked Sub Category counts, a prefilled Category alone does not
                }
                $lineNo[$sec] = ($lineNo[$sec] ?? 0) + 1;

                return ['report_id' => $rid, 'section' => $sec, 'line_no' => $lineNo[$sec], 'label' => $label, 'sub_label' => $subLabel, 'description' => $desc ?: null, 'remark' => $remark ?: null, 'photos' => json_encode($photos)];
            })->filter()->values()->all());

            return [$rid, $docNo];
        });

        $status = 'H';
        if ($submit) {
            try {
                app(ApprovalController::class)->generateForDocument($docNo, self::DOCTYPE, $cpny, $dept, $user, []);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
                return response()->json(['message' => ($e->getMessage() ?: 'The approval line is not set up.').' The report is saved as Draft.'], 422);
            }
            try {
                $this->db()->table('tr_sc_daily')->where('id', $rid)->whereIn('status', ['H', 'D'])->update(['status' => 'P', 'updated_by' => $user, 'updated_at' => now()]);
                $status = 'P';
            } catch (\Throwable $e) {
                TrApproval::where(['refnbr' => $docNo, 'aprv_doctype' => self::DOCTYPE, 'status' => 'P'])->delete();
                throw $e;
            }
        }

        if ($status === 'P') {
            $this->mailFirstApprover($docNo, $cpny, $dept, $date, $user, Hashids::encode($rid));
        }

        return response()->json(['ok' => true, 'id' => $rid, 'eid' => Hashids::encode($rid), 'doc_no' => $docNo, 'status' => $status, 'skipped' => $skipped]);
    }

    /** Server-side twin of the form's checks: every number box of the report must be filled (Glitch / Incident / Briefing rows are free). Returns a message, or null when complete. */
    private function missingForSubmit(Request $request, string $cpny, string $dept): ?string
    {
        $db = $this->db();
        $mp = collect($request->input('manpower', []))->map(fn ($r) => $r['position_id'].'|'.$r['shift_id'])->flip();
        $notes = collect($request->input('notes', []))->keyBy('position_id');
        $items = collect($request->input('items', []))->keyBy('item_id');
        $miss = ['Man Power' => 0] + array_fill_keys(array_values(self::SECTIONS), 0);
        $blank = fn ($v) => $v === null || $v === '';

        foreach (self::EMP_TYPES as $emp) {
            $shifts = $db->table('ms_department_shift')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp, 'status' => 'A'])->pluck('id');
            foreach ($db->table('ms_department_position')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp, 'status' => 'A'])->pluck('id') as $pid) {
                foreach ($shifts as $sid) {
                    if (! $mp->has($pid.'|'.$sid)) {
                        $miss['Man Power']++;
                    }
                }
                if ($emp === 'Outsource' && (string) ($notes[$pid]['existing'] ?? '') === '') {
                    $miss['Man Power']++;
                }
            }
        }
        // a vendor is needed for a Ring once the Vendor master has one for it
        foreach ($this->activeVendors($cpny, $dept) as $sec => $names) {
            $hasItems = $db->table('ms_department_item')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'status' => 'A', 'section' => $sec])->exists();
            if ($names && $hasItems && (string) $request->input('vendor.'.$sec) === '') {
                $miss[self::SECTIONS[$sec]]++;
            }
        }
        foreach ($db->table('ms_department_item')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'status' => 'A'])->whereIn('section', array_keys(self::SECTIONS))->get(['id', 'section']) as $i) {
            $row = $items[$i->id] ?? [];
            if ($blank($row['ok'] ?? null) || $blank($row['notok'] ?? null)) {
                $miss[self::SECTIONS[$i->section]]++;
            }
        }
        $bad = collect($miss)->filter()->map(fn ($n, $k) => "$k ($n empty)")->values();

        return $bad->isEmpty() ? null : 'Fill every box before submitting (type 0 when there is none): '.$bad->implode(', ').'.';
    }

    public function cancel(Request $request, int $id)
    {
        $this->authorizeAccess();
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->companies()->contains('cpny_id', $report->cpny_id), 404);
        abort_unless(in_array($report->status, ['H', 'D', 'P'], true), 422, 'Only a Draft or an On Progress report can be cancelled.');

        $user = Auth::user();
        abort_unless($this->canEditReport($report), 403, 'Only people of the same company and department (or the creator, '.$report->created_by.') can cancel this report.');
        $done = $this->db()->table('tr_sc_daily')->where('id', $id)->whereIn('status', ['H', 'D', 'P'])->update(['status' => 'X', 'updated_by' => $user->username, 'updated_at' => now()]);
        abort_unless($done > 0, 422, 'The report just changed status and can no longer be cancelled.');
        TrApproval::where(['refnbr' => $report->doc_no, 'aprv_doctype' => self::DOCTYPE, 'status' => 'P'])->update(['status' => 'X']);
        $this->note($report, 'CANCEL', trim((string) $request->input('reason')));

        return response()->json(['ok' => true, 'doc_no' => $report->doc_no]);
    }

    private function actor(int $id): array
    {
        $user = Auth::user();
        abort_unless($user, 401);
        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->isApprover($report->doc_no), 404);
        abort_unless($report->status === 'P', 422, 'This report is not waiting for approval.');

        return [$report, $user];
    }

    private function docUrl(object $report): string
    {
        return url('/viewdaily-security/'.Hashids::encode($report->id));
    }

    private function mailData(object $report): array
    {
        return [
            'info' => 'Daily Security '.$report->report_date, 'createdby' => $report->created_by, 'date' => now()->toDateTimeString(),
            'cpnyid' => $report->cpny_id, 'cpny_id' => $report->cpny_id, 'deptname' => self::DEPARTMENTS[$report->department_id] ?? $report->department_id, 'department_id' => $report->department_id,
        ];
    }

    private function mailFirstApprover(string $docNo, string $cpny, string $dept, string $date, string $user, string $eid): void
    {
        try {
            $report = (object) ['doc_no' => $docNo, 'cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date, 'created_by' => $user];
            app(ApprovalController::class)->notifyFirstApprover($docNo, self::DOCTYPE, 'P', 'Daily Security', url('/viewdaily-security/'.$eid), $this->mailData($report));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function approve(Request $request, int $id)
    {
        [$report, $user] = $this->actor($id);
        $ctl = app(ApprovalController::class);
        $url = $this->docUrl($report);

        $result = $ctl->approveStep(
            $report->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username,
            function (string $refnbr, $now) use ($report, $user) {
                $done = $this->db()->table('tr_sc_daily')->where('id', $report->id)->where('status', 'P')->update(['status' => 'C', 'completed_by' => $user->username, 'completed_at' => $now, 'updated_by' => $user->username, 'updated_at' => $now]);
                abort_unless($done > 0, 422, 'The report just changed status.');
            },
            function ($next, $now) use ($ctl, $report, $url) {
                try {
                    $ctl->notifyFirstApprover($report->doc_no, self::DOCTYPE, 'P', 'Daily Security', $url, $this->mailData($report));
                } catch (\Throwable $e) {
                    report($e);
                }
            },
            function (string $refnbr, $now) use ($ctl, $report, $url) {
                try {
                    $ctl->notifyRequesterOnStatus($report->doc_no, 'Daily Security', 'C', $report->created_by, $url, $this->mailData($report));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        );

        return $this->actionResponse($result);
    }

    private static function cleanNoteHtml(string $html): string
    {
        $html = strip_tags($html, '<b><strong><i><em><u><s><strike><ul><ol><li><br><p><div>');

        return trim(preg_replace('/<(\/?)(b|strong|i|em|u|s|strike|ul|ol|li|br|p|div)\b[^>]*>/i', '<$1$2>', $html));
    }

    public function addNote(Request $request, int $id)
    {
        $request->validate(['note' => ['required', 'string', 'max:5000']]);
        $report = $this->db()->table('tr_sc_daily')->where('id', $id)->first();
        abort_unless($report && $this->isApprover($report->doc_no), 403, 'Only an approver of this report can add a note.');
        abort_if(in_array($report->status, ['H', 'D'], true), 422, 'Notes can be added once the report is submitted.');
        $html = self::cleanNoteHtml((string) $request->input('note'));
        abort_if(trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</div>', '</li>'], ' ', $html)))) === '', 422, 'Write a note first.');
        $this->note($report, 'NOTE', $html);

        return response()->json(['ok' => true]);
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->endApproval($id, 'R', 'REJECT', trim((string) $request->input('reason')), 'reject');
    }

    public function revise(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->endApproval($id, 'D', 'REVISE', trim((string) $request->input('reason')), 'revise');
    }

    private function endApproval(int $id, string $newStatus, string $noteType, string $reason, string $step)
    {
        [$report, $user] = $this->actor($id);
        $ctl = app(ApprovalController::class);
        // the report is saved before the approval commits: if that fails, the approval is rolled back too
        $apply = function (string $refnbr, $now) use ($report, $user, $newStatus) {
            $done = $this->db()->table('tr_sc_daily')->where('id', $report->id)->where('status', 'P')->update(['status' => $newStatus, 'updated_by' => $user->username, 'updated_at' => $now]);
            abort_unless($done > 0, 422, 'The report just changed status.');
        };
        $result = $step === 'reject'
            ? $ctl->rejectStep($report->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, fn () => null, $apply)
            : $ctl->reviseStep($report->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, $apply, true);
        if ($result['ok'] ?? false) {
            try {
                $this->note($report, $noteType, $reason, $user);
                $ctl->notifyRequesterOnStatus($report->doc_no, 'Daily Security', $newStatus, $report->created_by, $this->docUrl($report), $this->mailData($report));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->actionResponse($result);
    }

    private function actionResponse(array $result)
    {
        return ($result['ok'] ?? false)
            ? response()->json(['ok' => true, 'completed' => (bool) ($result['completed'] ?? false)])
            : response()->json(['message' => $result['message'] ?? 'Failed'], 422);
    }

    private function note(object $report, string $type, string $text, $user = null): void
    {
        if ($text === '') {
            return;
        }
        $user = $user ?? Auth::user();
        TrMessage::create([
            'refnbr' => $report->doc_no, 'doctype' => self::DOCTYPE, 'message_date' => now(), 'message_type' => $type,
            'cpny_id' => $report->cpny_id, 'department_id' => $report->department_id,
            'username' => $user->username, 'name' => $user->name, 'message' => $text, 'status' => 'A',
            'created_by' => $user->username, 'updated_by' => $user->username,
        ]);
    }

    private function lastNote(?string $docNo, string $status): ?array
    {
        $type = ['X' => 'CANCEL', 'R' => 'REJECT', 'D' => 'REVISE'][$status] ?? null;
        if (! $docNo || ! $type) {
            return null;
        }
        $m = TrMessage::where(['refnbr' => $docNo, 'doctype' => self::DOCTYPE, 'message_type' => $type])->whereNull('deleted_at')->orderByDesc('id')->first(['message', 'name', 'created_at']);

        return $m ? ['type' => $type, 'text' => $m->message, 'by' => $m->name, 'at' => (string) $m->created_at] : null;
    }

    /** DSC + YY + MM + 5 digit running number per month, e.g. DSC261200001. Call inside the save transaction. */
    private function nextDocNo(string $date): string
    {
        $prefix = 'DSC'.date('ym', strtotime($date));
        $this->db()->select('select pg_advisory_xact_lock(?)', [770113]);
        $last = (int) $this->db()->table('tr_sc_daily')->where('doc_no', 'like', $prefix.'%')->max(DB::raw('substring(doc_no from 8)::int'));

        return $prefix.str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }
}
