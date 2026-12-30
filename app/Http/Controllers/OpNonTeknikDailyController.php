<?php

namespace App\Http\Controllers;

use App\Models\SysCalendar;
use App\Models\TrApproval;
use App\Models\TrMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Traits\RejectedJobList;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Operation Non Teknik > Daily Parking.
 * One report per company + department + day. The rows of every block come from Master Setup;
 * the user only types the numbers. Tab 1 = Car Park (department CARPARK).
 */
class OpNonTeknikDailyController extends Controller
{
    use RejectedJobList, \App\Http\Controllers\Traits\DailySavedRows;

    private const JOB_TABLE = 'tr_pkr_daily';

    private const CONN = 'pgsql7';

    /** Tabs of the page: department_id => label. More departments can be added here later. */
    private const DEPARTMENTS = ['CARPARK' => 'Car Park'];

    /** Statistik Lama Parkir duration rows (fixed). */
    private const BUCKETS = [
        ['code' => '0-1', 'label' => '0 - 1 Jam'],
        ['code' => '1-2', 'label' => '1 - 2 Jam'],
        ['code' => '2-3', 'label' => '2 - 3 Jam'],
        ['code' => '3-4', 'label' => '3 - 4 Jam'],
        ['code' => '4-5', 'label' => '4 - 5 Jam'],
        ['code' => '5-10', 'label' => '5 - 10 Jam'],
        ['code' => '10+', 'label' => '> 10 Jam'],
    ];

    private const EMP_TYPES = ['Inhouse', 'Outsource'];

    /** tr_message.doctype of a Daily Parking report. */
    private const DOCTYPE = 'DPKR';

    /** The report date comes from Master Setup > Daily Rule: default and latest date of a report. */
    private function maxDate(): string
    {
        return \App\Support\DailyReportRule::maxDate('CARPARK');
    }

    /** A Draft with a report date before this is frozen: submit only, no edit. Null = no limit. */
    private function editDeadline(): ?string
    {
        return \App\Support\DailyReportRule::editDeadline('CARPARK');
    }

    /** VPS valet system (BigQuery ifca-pkwjakarta.valet_parking): company => places_id. AW = Gandaria City, EP = Kota Kasablanka (KK), GPS = Pakuwon Mall Bekasi. */
    private const VPS_PLACE = ['AW' => 2, 'EP' => 1, 'GPS' => 6];

    /** Report status: H Draft, D Revise (sent back by an approver, the creator edits it), P On Progress (waiting approval), C Completed (fully approved), R Rejected, X Cancelled. */
    private const STATUS = ['H' => 'Draft', 'D' => 'Revise', 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'X' => 'Cancelled'];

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

    /** The user is on the approval line of this document (any level, any state). */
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

    /** Who may open one report: a user of its company (USERACCESS) or one of its approvers. */
    private function canOpen(object $report): bool
    {
        $user = Auth::user();
        $own = $user && $user->hasRole('USERACCESS') && $this->companies()->contains('cpny_id', $report->cpny_id) && $this->inMyDepartment([$report->department_id]);
        $mine = $user && strcasecmp((string) $report->created_by, (string) $user->username) === 0;

        return $own || $mine || $this->seesAllReports($report->cpny_id) || $this->isApprover($report->doc_no);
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

    /** Largest attachment of a Daily Parking report, in bytes (5 MB each file). */
    public const ATTACHMENT_MAX_BYTES = 5 * 1024 * 1024;

    /**
     * Called by the shared attachment upload for doctype DPKR: only the creator of the report may upload, and every file is at most 5 MB.
     * Returns the error response, or null when the upload may go on.
     */
    public static function checkAttachmentUpload(Request $request, string $docNo): ?\Illuminate\Http\JsonResponse
    {
        $report = DB::connection(self::CONN)->table('tr_pkr_daily')->where('doc_no', $docNo)->first();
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

    /**
     * Companies this user may fill: the user's own company list (the app-wide scope, so a full-scope role sees all),
     * kept in the order of that list so the first one is the user's main company.
     */
    private function companies()
    {
        $ids = array_values(Auth::user()->scopedCompanyIds());

        return DB::connection('pgsql2')->table('ms_company')->where('status', 'A')->whereIn('cpny_id', $ids)
            ->get(['cpny_id', 'cpny_name'])
            ->sortBy(fn ($c) => array_search($c->cpny_id, $ids))->values();
    }

    /** Holidays (national holiday / collective leave) of the app's calendar sys_calendar_exception, keyed by Y-m-d. */
    private function holidays(string $from, string $to)
    {
        return SysCalendar::where('status', 'A')->whereNull('deleted_at')->where('internal_date_exception', true)
            ->whereBetween('date_calendar', [$from, $to])->pluck('date_calendar_descr', 'date_calendar')
            ->mapWithKeys(fn ($d, $k) => [substr((string) $k, 0, 10) => $d]);
    }

    /** Weekend = Saturday, Sunday or a holiday in the calendar; everything else is a Weekday. */
    private function dayInfo(string $date, $holidays = null): array
    {
        $holiday = ($holidays ?? $this->holidays($date, $date))->get($date);
        $w = (int) date('w', strtotime($date));

        return ['type' => ($w === 0 || $w === 6 || $holiday) ? 'Weekend' : 'Weekday', 'holiday' => $holiday];
    }

    /**
     * Valet figures of one day from VPS (BigQuery valet_parking_valets_src): vehicles checked in that day
     * and the amount paid that day. Cancelled and deleted tickets are left out. Null when the company has no valet in VPS.
     * ['error' => true] when BigQuery cannot be reached, so the form still opens and the user types the figures.
     */
    private function valetFromVps(string $cpny, string $date): ?array
    {
        $place = self::VPS_PLACE[$cpny] ?? null;
        if (! $place) {
            return null;
        }

        try {
            return Cache::remember("opnt_vps_valet3:{$place}:{$date}", now()->addMinutes(5), function () use ($place, $date) {
                $rows = app(\App\Services\BigQueryService::class)->query(
                    'SELECT COUNTIF(checkin_date = DATE(@d)) AS qty,
                            IFNULL(SUM(IF(payment_date = DATE(@d), CAST(service_amount AS FLOAT64), 0)), 0) AS amount,
                            IFNULL(SUM(IF(payment_date = DATE(@d), CAST(parking_amount AS FLOAT64) - IFNULL(CAST(voucher_amount AS FLOAT64), 0), 0)), 0) AS parking,
                            IFNULL(SUM(IF(payment_date = DATE(@d), CAST(lost_ticket_amount AS FLOAT64), 0)), 0) AS lost
                     FROM `ifca-pkwjakarta.valet_parking.valet_parking_valets_src`
                     WHERE places_id = @p AND deleted_at IS NULL AND TRIM(status) <> \'CANCEL\' AND (checkin_date = DATE(@d) OR payment_date = DATE(@d))',
                    ['d' => $date, 'p' => $place]
                );

                return ['place' => $place, 'qty' => (int) ($rows[0]['qty'] ?? 0), 'amount' => round((float) ($rows[0]['amount'] ?? 0)),
                    'parking' => round((float) ($rows[0]['parking'] ?? 0)), 'lost' => round((float) ($rows[0]['lost'] ?? 0))];
            });
        } catch (\Throwable $e) {
            Log::warning('Daily Parking: VPS valet lookup failed', ['company' => $cpny, 'date' => $date, 'error' => $e->getMessage()]);

            return ['error' => true];
        }
    }

    /** Company ids that have master data set up in Master Setup. */
    private function withMasters(): array
    {
        return collect(['ms_department_position', 'ms_department_shift', 'ms_parking_type', 'ms_pk_equipment'])
            ->flatMap(fn ($t) => $this->db()->table($t)->where('status', 'A')->distinct()->pluck('cpny_id'))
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

        return view('pages.opnonteknik.daily', [
            'canFill' => $this->canFill(),
            'departments' => self::DEPARTMENTS,
            'companies' => $this->companies(),
            'today' => now()->toDateString(),
            'monthStart' => now()->startOfMonth()->toDateString(),
        ]);
    }

    /** Add: a blank report for today (/createdaily-parking). */
    public function create(Request $request)
    {
        $this->authorizeAccess();
        abort_unless($this->canFill(), 403, 'Only users of this department can create a report.');

        return $this->formView(null, null, (string) $request->query('cpny', ''), $this->startDate($request->query('date')));
    }

    /**
     * Before the Add page opens: which of the user's companies already have a live report for the report date (H-1).
     * One report per company + department + day, so a company that has one cannot be added again.
     */
    public function check()
    {
        $this->authorizeAccess();
        $date = $this->maxDate();
        $dept = array_key_first(self::DEPARTMENTS);
        $ok = $this->withMasters();
        $companies = $this->companies()->filter(fn ($c) => in_array($c->cpny_id, $ok, true))->values();
        $reports = $this->db()->table('tr_pkr_daily')->where(['department_id' => $dept, 'report_date' => $date])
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

    /** Edit / view one report (/editdaily-parking/{eid}). */
    public function edit(string $eid)
    {
        $this->authorizeAccess();
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
        abort_unless($report && $this->companies()->contains('cpny_id', $report->cpny_id), 404);

        abort_unless($this->canEditReport($report), 403, "Only people of the same company and department (or the creator, ".$report->created_by.") can edit this report.");
        return $this->formView((int) $id, $report->cpny_id);
    }

    /** Read-only view of one report (/viewdaily-parking/{eid}). */
    public function show(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
        abort_unless($report && $this->canOpen($report), 404);

        return view('pages.opnonteknik.daily-view', [
            'departments' => self::DEPARTMENTS,
            'companies' => $this->companies()->values(),
            'reportId' => (int) $id,
            'eid' => $eid,
            // the page opens with its data (no second request): same payload as data()
            'initial' => $this->data(new Request(['report_id' => $id, 'view' => 1]))->getData(),
            'approvalRows' => $this->approvalRows($report)->map(fn ($a) => $a->only(['aprv_leveling', 'aprv_name', 'aprv_dateafter', 'aprv_datebefore', 'status']))->values(),
            // for <x-approval-actions> in the breadcrumb: Approve / Revise / Reject only when it is this user's turn, Edit for the creator of a Draft
            'status' => $report->status,
            'canAct' => $report->status === 'P' && app(ApprovalController::class)->assertUserCanAct($report->doc_no, self::DOCTYPE, 'approve', Auth::user()->username)[0],
            'isCreator' => $this->canEditReport($report),
        ]);
    }

    /** Approval line of a report: only the latest round (a new round starts when the level does not go up, e.g. after a Revise); empty for a Draft. */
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

    /** PDF of one report (/operation-non-teknik/daily/pdf/{eid}): the same figures as the detail page, plus the approval line. */
    public function pdf(string $eid)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
        abort_unless($report && $this->canOpen($report), 404);

        $d = $this->data(new Request(['report_id' => $id, 'view' => 1]))->getData(true);

        $approval = $this->approvalRows($report);
        $notes = TrMessage::where(['refnbr' => $report->doc_no, 'doctype' => self::DOCTYPE, 'message_type' => 'NOTE'])->whereNull('deleted_at')->orderBy('id')->get(['name', 'username', 'message', 'message_date', 'created_at'])
            ->each(fn ($n) => $n->message = self::cleanNoteHtml((string) $n->message));

        return \PDF::loadView('pages.opnonteknik.pdf_daily', [
            'd' => $d,
            'approval' => $approval,
            'notes' => $notes,
            'dept' => self::DEPARTMENTS[$report->department_id] ?? $report->department_id,
        ])->setPaper('a4', 'portrait')->stream("daily_parking_{$report->doc_no}.pdf");
    }

    private function formView(?int $reportId, ?string $keepCompany = null, string $firstCompany = '', ?string $startDate = null)
    {
        $ok = $this->withMasters();
        $list = $this->companies()->filter(fn ($c) => in_array($c->cpny_id, $ok, true) || $c->cpny_id === $keepCompany)->values();
        if ($firstCompany !== '') {
            $list = $list->sortBy(fn ($c) => $c->cpny_id === $firstCompany ? 0 : 1)->values();   // the company picked on the list opens first
        }

        return view('pages.opnonteknik.daily-form', [
            'departments' => self::DEPARTMENTS,
            'myDepartments' => $this->myDepartments(),
            'companies' => $list,
            'maxDate' => $this->maxDate(),
            'startDate' => $startDate,
            'editDeadline' => $this->editDeadline(),
            'reportId' => $reportId,
        ]);
    }

    /** Listing: saved reports of the user's companies, newest day first. */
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

        $rows = $this->db()->table('tr_pkr_daily as r')
            ->whereIn('r.cpny_id', $cpny !== '' ? [$cpny] : $companies->keys()->all())
            ->when($from !== '', fn ($q) => $q->where('r.report_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->where('r.report_date', '<=', $to))
            ->orderByDesc('r.report_date')->orderBy('r.cpny_id')->limit(2000)
            ->get(['r.id', 'r.doc_no', 'r.status', 'r.cpny_id', 'r.department_id', 'r.report_date', 'r.created_by', 'r.created_at', 'r.updated_by', 'r.updated_at', 'r.created_department',
                DB::raw('(select coalesce(sum(m.qty), 0) from tr_pkr_daily_manpower m where m.report_id = r.id) as manpower')]);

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
            // opened from the listing (or by an approver)
            $report = $this->db()->table('tr_pkr_daily')->where('id', (int) $request->input('report_id'))->first();
            abort_unless($report && $this->canOpen($report), 404);
            [$cpny, $dept, $date] = [$report->cpny_id, $report->department_id, $report->report_date];
        } else {
            $this->authorizeAccess();
            [$cpny, $dept, $date] = $this->scope($request);
            // a Cancelled report frees the day, so only a live one counts
            $report = $this->db()->table('tr_pkr_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereNotIn('status', ['X', 'R'])->first();
            abort_unless(! $report || $this->canOpen($report), 403, 'A report for this day already exists, created by '.$report?->created_by.'.');
        }
        $rid = $report?->id;

        // ---- Man Power
        $mpValues = $rid ? $this->db()->table('tr_pkr_daily_manpower')->where('report_id', $rid)->get()->groupBy('position_id') : collect();
        $mpNotes = $rid ? $this->db()->table('tr_pkr_daily_manpower_note')->where('report_id', $rid)->get()->keyBy('position_id') : collect();
        $groups = [];
        foreach (self::EMP_TYPES as $emp) {
            $shifts = $this->masterRows('ms_department_shift', ['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp], $mpValues->flatten(1)->pluck('shift_id'), $report)
                ->orderBy('sort_no')->orderBy('id')->get(['id', 'shift_name', 'is_off', 'time_from', 'time_to']);
            $positions = $this->masterRows('ms_department_position', ['cpny_id' => $cpny, 'department_id' => $dept, 'emp_type' => $emp], $mpValues->keys()->merge($mpNotes->keys()), $report)
                ->orderBy('sort_no')->orderBy('id')->get(['id', 'position_name', 'group_name']);
            $groups[] = [
                'emp_type' => $emp,
                'shifts' => $shifts->map(fn ($s) => [
                    'id' => $s->id, 'name' => $s->shift_name, 'is_off' => (bool) $s->is_off,
                    // shown under the name, e.g. 15.00-23.00 (empty for Off and for shifts without hours)
                    'time' => ($s->time_from && $s->time_to) ? str_replace(':', '.', substr($s->time_from, 0, 5)).'-'.str_replace(':', '.', substr($s->time_to, 0, 5)) : '',
                ])->values(),
                'positions' => $positions->map(function ($p) use ($mpValues, $mpNotes) {
                    $vals = [];
                    foreach ($mpValues->get($p->id, collect()) as $v) {
                        $vals[$v->shift_id] = (int) $v->qty;
                    }

                    $note = $mpNotes[$p->id] ?? null;

                    // 'existing' is typed by the user each day
                    return ['id' => $p->id, 'name' => $p->position_name, 'group' => (string) ($p->group_name ?? ''), 'values' => (object) $vals, 'remark' => $note->remark ?? '', 'existing' => ($note && $note->existing_total !== null) ? (int) $note->existing_total : ''];
                })->values(),
            ];
        }

        // ---- Quantity / Income (Types with their Sub Types)
        $saved = $rid ? $this->db()->table('tr_pkr_daily_value')->where('report_id', $rid)->pluck('value', 'type_id') : collect();
        // Valet > Regular / Casual Regular Valet / Lost Ticket Valet come from VPS; it fills an empty item of a new report or a Draft of today (the user can still change it)
        // (the read-only page and the PDF pass view=1: they show the saved figures, so the slow BigQuery call is skipped)
        $vps = $request->boolean('view') ? null : $this->valetFromVps($cpny, $date);
        $prefill = ! $report && $date <= $this->maxDate();
        $tree = fn (string $section) => $this->typeTree($cpny, $section, $saved, $section === 'QTY' ? 'qty' : 'amount', $vps, $prefill, $report);
        $qty = $tree('QTY');

        // ---- Statistik Lama Parkir: Casual / Pass of every Quantity Type that has them (CAR, Motorcycle, Box / Truck)
        $statColumns = [];
        foreach ($qty as $group) {
            foreach ($group['items'] as $it) {
                if (in_array(strtolower($it['name']), ['casual', 'pass'], true)) {
                    $statColumns[] = ['id' => $it['id'], 'label' => $group['name'].' '.$it['name'], 'vehicle' => $group['name'], 'kind' => $it['name']];
                }
            }
        }
        $statValues = [];
        if ($rid) {
            foreach ($this->db()->table('tr_pkr_daily_stat')->where('report_id', $rid)->get() as $r) {
                $statValues[$r->bucket.'|'.$r->type_id] = (int) $r->qty;
            }
        }

        // ---- Parking Equipment
        $eqSaved = $rid ? $this->db()->table('tr_pkr_daily_equipment')->where('report_id', $rid)->get()->keyBy('equipment_id') : collect();
        $equipment = $this->masterRows('ms_pk_equipment', ['cpny_id' => $cpny, 'department_id' => $dept], $eqSaved->keys(), $report)
            ->orderBy('sort_no')->orderBy('id')->get(['id', 'equipment_name'])
            ->map(fn ($e) => [
                'id' => $e->id, 'name' => $e->equipment_name,
                'baik' => $eqSaved[$e->id]->baik ?? '', 'rusak' => $eqSaved[$e->id]->rusak ?? '', 'remark' => $eqSaved[$e->id]->remark ?? '',
            ])->values();

        return response()->json([
            'scope' => ['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date],
            'company_name' => DB::connection('pgsql2')->table('ms_company')->where('cpny_id', $cpny)->value('cpny_name'),
            'day' => $this->dayInfo($date),
            'vps' => $vps === null ? null : (isset($vps['error']) ? ['error' => true] : ['qty' => $vps['qty'], 'amount' => $vps['amount']]),
            'report' => $report ? [
                'id' => $report->id, 'doc_no' => $report->doc_no, 'status' => $report->status, 'status_name' => self::STATUS[$report->status] ?? $report->status,
                'eid' => Hashids::encode($report->id), 'note' => $this->lastNote($report->doc_no, $report->status),
                'can_note' => ! in_array($report->status, ['H', 'D'], true) && $this->isApprover($report->doc_no),   // approvers write notes (Notes tab)
                'can_act' => $report->status === 'P' && app(ApprovalController::class)->assertUserCanAct($report->doc_no, self::DOCTYPE, 'approve', Auth::user()->username)[0],
                'lot_weekday' => $report->lot_weekday, 'lot_weekend' => $report->lot_weekend, 'lot_car' => $report->lot_car ?? null, 'lot_motorcycle' => $report->lot_motorcycle ?? null, 'lot_truck' => $report->lot_truck ?? null,                'created_by' => $report->created_by, 'created_at' => $report->created_at,
                'created_department' => $this->departmentLabel($report->created_department ?? null),
                'is_creator' => $this->canEditReport($report),
                'redo' => $this->replacesRejected($cpny, $dept, $date),   // only the creator uploads attachments
                'updated_by' => $report->updated_by ?? $report->created_by, 'updated_at' => $report->updated_at ?? $report->created_at, 'version' => (string) ($report->updated_at ?? $report->created_at),
            ] : null,
            'manpower' => $groups,
            'qty' => $qty,
            'income' => $tree('INC'),
            'stat' => ['buckets' => self::BUCKETS, 'columns' => $statColumns, 'values' => (object) $statValues],
            'equipment' => $equipment,
        ]);
    }

    /** Active Types of a section with their active Sub Types and the saved value of each. */
    private function typeTree(string $cpny, string $section, $saved, string $vpsKey = 'qty', ?array $vps = null, bool $prefill = false, ?object $report = null): array
    {
        // the Sub Types the report has a value for, and their Types
        $used = collect($saved)->keys();
        $used = $used->merge($this->db()->table('ms_parking_type')->whereIn('id', $used->all())->pluck('parent_id'));
        $rows = $this->masterRows('ms_parking_type', ['cpny_id' => $cpny, 'section' => $section], $used, $report)
            ->orderBy('sort_no')->orderBy('id')->get();
        $out = [];
        foreach ($rows->whereNull('parent_id') as $h) {
            $items = $rows->where('parent_id', $h->id)->map(function ($i) use ($saved, $vps, $vpsKey, $prefill) {
                // Quantity: vehicles in. Income: Regular = service amount, Casual Regular Valet = parking amount minus voucher amount, Lost Ticket Valet = lost ticket amount
                $key = $vpsKey === 'qty' ? ($i->auto_source === 'VPS_VALET' ? 'qty' : null)
                    : ['VPS_VALET' => 'amount', 'VPS_VALET_PARKING' => 'parking', 'VPS_VALET_LOST' => 'lost'][$i->auto_source] ?? null;
                $fromVps = $key && $vps && ! isset($vps['error']) ? ($vps[$key] ?? null) : null;

                return [
                    'id' => $i->id, 'name' => $i->type_name, 'is_auto' => (bool) $i->is_auto,
                    'vps' => $key !== null,                            // this item is pulled from VPS
                    'auto_value' => $fromVps,                           // what VPS says for the day (null when unavailable)
                    'value' => isset($saved[$i->id]) ? (float) $saved[$i->id] : (($prefill && $fromVps !== null) ? $fromVps : ''),
                ];
            })->values()->all();
            if ($items) {
                $out[] = ['id' => $h->id, 'name' => $h->type_name, 'items' => $items];
            }
        }

        return $out;
    }

    public function save(Request $request)
    {
        $this->authorizeAccess();
        [$cpny, $dept, $date] = $this->scope($request);
        // never D-Day or later; H-1 and earlier days are fine (a cancelled / rejected day can be filled again later)
        abort_unless($date <= $this->maxDate(), 422, 'The report date cannot be later than '.$this->maxDate().'.');
        $submit = $request->input('action') === 'submit';
        // a Draft past its edit period is frozen: submit only, no edit
        $frozen = $this->editDeadline() !== null && $date < $this->editDeadline()
            && ! $this->db()->table('tr_pkr_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereIn('status', ['D', 'R'])->exists();   // a revised report, and the redo of a rejected one, stay open
        abort_if($frozen && ! $submit, 422, 'This Draft can no longer be edited. You can only submit it as it is.');

        $request->validate([
            'lot_weekday' => ['nullable', 'integer', 'min:0'],
            'lot_weekend' => ['nullable', 'integer', 'min:0'],
            'lot_car' => ['nullable', 'integer', 'min:0'], 'lot_motorcycle' => ['nullable', 'integer', 'min:0'], 'lot_truck' => ['nullable', 'integer', 'min:0'],
            'manpower' => ['array'], 'manpower.*.position_id' => ['required', 'integer'], 'manpower.*.shift_id' => ['required', 'integer'], 'manpower.*.qty' => ['required', 'integer', 'min:0'],
            'notes' => ['array'], 'notes.*.position_id' => ['required', 'integer'], 'notes.*.remark' => ['nullable', 'string', 'max:500'], 'notes.*.existing' => ['nullable', 'integer', 'min:0'],
            'values' => ['array'], 'values.*.type_id' => ['required', 'integer'], 'values.*.value' => ['required', 'numeric', 'min:0'],
            'stat' => ['array'], 'stat.*.bucket' => ['required', 'string'], 'stat.*.type_id' => ['required', 'integer'], 'stat.*.qty' => ['required', 'integer', 'min:0'],
            'equipment' => ['array'], 'equipment.*.equipment_id' => ['required', 'integer'],
            'equipment.*.baik' => ['nullable', 'integer', 'min:0'], 'equipment.*.rusak' => ['nullable', 'integer', 'min:0'], 'equipment.*.remark' => ['nullable', 'string', 'max:500'],
        ]);

        // every id must be a master row of this company (and department)
        $okPos = $this->db()->table('ms_department_position')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $okShift = $this->db()->table('ms_department_shift')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $okType = $this->db()->table('ms_parking_type')->where('cpny_id', $cpny)->whereNotNull('parent_id')->pluck('id')->all();
        $okEq = $this->db()->table('ms_pk_equipment')->where(['cpny_id' => $cpny, 'department_id' => $dept])->pluck('id')->all();
        $okBucket = array_column(self::BUCKETS, 'code');
        // rows whose master row is gone (removed / switched off in Master Setup after the form was opened) are skipped, never written;
        // the user is told how many. Ids of another company are dropped the same way.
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
        $keep('values', ['type_id' => $okType]);
        $keep('stat', ['type_id' => $okType, 'bucket' => $okBucket]);
        $keep('equipment', ['equipment_id' => $okEq]);
        if ($submit && ! $frozen) {
            $missing = $this->missingForSubmit($request, $cpny, $dept, $date);
            if ($missing !== null) {
                throw ValidationException::withMessages(['_' => $missing]);
            }
        }

        $user = Auth::user()->username;
        [$rid, $docNo] = DB::connection(self::CONN)->transaction(function () use ($request, $cpny, $dept, $date, $user, $frozen) {
            $db = $this->db();
            $lotParts = [];
            foreach (['lot_car', 'lot_motorcycle', 'lot_truck'] as $k) {
                $v = $request->input($k);
                $lotParts[$k] = ($v === null || $v === '') ? null : (int) $v;
            }
            $lotTotal = in_array(null, $lotParts, true) ? null : array_sum($lotParts);   // Total Lot = Car + Motorcycle + Box/Truck
            $isWeekend = $this->dayInfo($date)['type'] === 'Weekend';
            $header = $lotParts + ['lot_weekday' => $isWeekend ? null : $lotTotal, 'lot_weekend' => $isWeekend ? $lotTotal : null];
            $existing = $db->table('tr_pkr_daily')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date])->whereNotIn('status', ['X', 'R'])->lockForUpdate()->first();
            // one report per company + department + day: the Add page cannot create a second one, the Draft is edited instead
            if ($existing && $request->boolean('is_new')) {
                throw ValidationException::withMessages(['_' => 'A report for this date already exists ('.$existing->doc_no.'). Open it from the list and edit it.']);
            }
            if ($existing && ! in_array($existing->status, ['H', 'D'], true)) {
                throw ValidationException::withMessages(['_' => 'This report is already '.strtolower(self::STATUS[$existing->status]).' and can no longer be changed.']);
            }
            if ($existing) {
                // only the creator changes a Draft (a revised one goes back to its creator)
                if (! $this->canEditReport($existing)) {
                    throw ValidationException::withMessages(['_' => 'This Draft belongs to '.$existing->created_by.'. Only people of the same company and department can change it.']);
                }
                // saved by another tab / session after this form was loaded
                if ($request->has('base_version') && (string) $request->input('base_version') !== (string) ($existing->updated_at ?? $existing->created_at)) {
                    throw ValidationException::withMessages(['_' => 'This report was changed after you opened it. Reload the page and try again.']);
                }
                $rid = $existing->id;
                $docNo = $existing->doc_no;
                $db->table('tr_pkr_daily')->where('id', $rid)->update(($frozen ? [] : $header) + ['updated_by' => $user, 'updated_at' => now()]);
            } else {
                if (! $this->canFill()) {
                    throw ValidationException::withMessages(['_' => 'Only users of this department can create a report.']);
                }
                if ($frozen) {
                    throw ValidationException::withMessages(['_' => 'There is no Draft for this date, and a report can no longer be created for it.']);
                }
                $docNo = $this->nextDocNo($date);
                try {
                    $rid = $db->table('tr_pkr_daily')->insertGetId($header + ['doc_no' => $docNo, 'status' => 'H', 'cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date, 'created_by' => $user, 'created_at' => now()] + (\Illuminate\Support\Facades\Schema::connection(self::CONN)->hasColumn('tr_pkr_daily', 'created_department') ? ['created_department' => $this->creatorDepartment($request)] : []));
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    // someone saved the same company + day at the same moment (one report per day)
                    throw ValidationException::withMessages(['_' => 'A report for this date was just created by someone else. Open it from the list and edit it.']);
                }
            }

            if ($frozen) {
                return [$rid, $docNo]; // submit as it is: the saved rows stay untouched
            }

            foreach (['tr_pkr_daily_manpower', 'tr_pkr_daily_manpower_note', 'tr_pkr_daily_value', 'tr_pkr_daily_stat', 'tr_pkr_daily_equipment'] as $t) {
                $db->table($t)->where('report_id', $rid)->delete();
            }
            $ins = fn ($table, $rows) => $rows ? $db->table($table)->insert($rows) : null;
            $ins('tr_pkr_daily_manpower', collect($request->input('manpower', []))->map(fn ($r) => ['report_id' => $rid, 'position_id' => $r['position_id'], 'shift_id' => $r['shift_id'], 'qty' => $r['qty']])->all());
            // per position: the comment and the Existing head count the user typed (only when one of them is filled)
            $ins('tr_pkr_daily_manpower_note', collect($request->input('notes', []))
                ->map(fn ($r) => ['report_id' => $rid, 'position_id' => $r['position_id'], 'remark' => trim((string) ($r['remark'] ?? '')) ?: null, 'existing_total' => (isset($r['existing']) && $r['existing'] !== '') ? (int) $r['existing'] : null])
                ->filter(fn ($r) => $r['remark'] !== null || $r['existing_total'] !== null)->values()->all());
            $ins('tr_pkr_daily_value', collect($request->input('values', []))->map(fn ($r) => ['report_id' => $rid, 'type_id' => $r['type_id'], 'value' => $r['value']])->all());
            $ins('tr_pkr_daily_stat', collect($request->input('stat', []))->map(fn ($r) => ['report_id' => $rid, 'bucket' => $r['bucket'], 'type_id' => $r['type_id'], 'qty' => $r['qty']])->all());
            $ins('tr_pkr_daily_equipment', collect($request->input('equipment', []))->map(fn ($r) => [
                'report_id' => $rid, 'equipment_id' => $r['equipment_id'], 'baik' => (int) ($r['baik'] ?? 0), 'rusak' => (int) ($r['rusak'] ?? 0), 'remark' => trim((string) ($r['remark'] ?? '')) ?: null,
            ])->all());

            return [$rid, $docNo];
        });

        // Submit is a second step after the Draft is safely stored, so a missing approval line never loses what was typed.
        // The approval rows live on another connection: they are removed again if the status change fails.
        $status = 'H';
        if ($submit) {
            try {
                // the approval line of this company + department (ms_approval, doctype DPKR)
                app(ApprovalController::class)->generateForDocument($docNo, self::DOCTYPE, $cpny, $dept, $user, []);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
                return response()->json(['message' => ($e->getMessage() ?: 'The approval line is not set up.').' The report is saved as Draft.'], 422);
            }
            try {
                $this->db()->table('tr_pkr_daily')->where('id', $rid)->whereIn('status', ['H', 'D'])->update(['status' => 'P', 'updated_by' => $user, 'updated_at' => now()]);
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

    /** Server-side twin of the form's step checks: every box of the report must be filled. Returns a message, or null when complete. */
    private function missingForSubmit(Request $request, string $cpny, string $dept, string $date): ?string
    {
        $db = $this->db();
        $keys = fn (string $list, callable $key) => collect($request->input($list, []))->map($key)->flip();
        $mp = $keys('manpower', fn ($r) => $r['position_id'].'|'.$r['shift_id']);
        $notes = collect($request->input('notes', []))->keyBy('position_id');
        $miss = ['Man Power' => 0, 'Quantity / Income' => 0, 'Statistik Lama Parkir' => 0, 'Total Lot Parkir' => 0, 'Parking Equipment' => 0];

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

        $vals = $keys('values', fn ($r) => $r['type_id']);
        $types = $db->table('ms_parking_type')->where(['cpny_id' => $cpny, 'status' => 'A'])->whereIn('section', ['QTY', 'INC'])->get();
        // sub types whose Type (parent) is active too, as the form shows them
        $subs = $types->whereNotNull('parent_id')->filter(fn ($t) => $types->contains('id', $t->parent_id));
        foreach ($subs as $t) {
            if (! $vals->has($t->id)) {
                $miss['Quantity / Income']++;
            }
        }

        $stat = $keys('stat', fn ($r) => $r['bucket'].'|'.$r['type_id']);
        foreach ($subs->where('section', 'QTY')->filter(fn ($t) => in_array(strtolower($t->type_name), ['casual', 'pass'], true)) as $t) {
            foreach (self::BUCKETS as $b) {
                if (! $stat->has($b['code'].'|'.$t->id)) {
                    $miss['Statistik Lama Parkir']++;
                }
            }
        }

        if (blank($request->input('lot_car')) || blank($request->input('lot_motorcycle')) || blank($request->input('lot_truck'))) {
            $miss['Total Lot Parkir']++;
        }

        $eq = $keys('equipment', fn ($r) => $r['equipment_id']);
        foreach ($db->table('ms_pk_equipment')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'status' => 'A'])->pluck('id') as $id) {
            if (! $eq->has($id)) {
                $miss['Parking Equipment']++;
            }
        }

        $bad = collect($miss)->filter()->map(fn ($n, $k) => "$k ($n empty)")->values();

        return $bad->isEmpty() ? null : 'Fill every box before submitting (type 0 when there is none): '.$bad->implode(', ').'.';
    }

    /** Cancel a Draft or an On Progress report (its open approval steps are cancelled too). The day is free again for a new report. */
    public function cancel(Request $request, int $id)
    {
        $this->authorizeAccess();
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
        abort_unless($report && $this->companies()->contains('cpny_id', $report->cpny_id), 404);
        abort_unless(in_array($report->status, ['H', 'D', 'P'], true), 422, 'Only a Draft or an On Progress report can be cancelled.');

        $user = Auth::user();
        abort_unless($this->canEditReport($report), 403, 'Only people of the same company and department (or the creator, '.$report->created_by.') can cancel this report.');
        // guarded by the status, so it cannot overwrite an approval that completed at the same moment
        $done = $this->db()->table('tr_pkr_daily')->where('id', $id)->whereIn('status', ['H', 'D', 'P'])->update(['status' => 'X', 'updated_by' => $user->username, 'updated_at' => now()]);
        abort_unless($done > 0, 422, 'The report just changed status and can no longer be cancelled.');
        TrApproval::where(['refnbr' => $report->doc_no, 'aprv_doctype' => self::DOCTYPE, 'status' => 'P'])->update(['status' => 'X']);
        $this->note($report, 'CANCEL', trim((string) $request->input('reason')));

        return response()->json(['ok' => true, 'doc_no' => $report->doc_no]);
    }

    /** Approver action. Returns [report, user]; the user must be the approver whose turn it is (checked again by ApprovalController). */
    private function actor(int $id): array
    {
        $user = Auth::user();
        abort_unless($user, 401);
        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
        abort_unless($report && $this->isApprover($report->doc_no), 404);
        abort_unless($report->status === 'P', 422, 'This report is not waiting for approval.');

        return [$report, $user];
    }

    private function docUrl(object $report): string
    {
        return url('/viewdaily-parking/'.Hashids::encode($report->id));
    }

    private function mailData(object $report): array
    {
        return [
            'info' => 'Daily Parking '.$report->report_date, 'createdby' => $report->created_by, 'date' => now()->toDateTimeString(),
            'cpnyid' => $report->cpny_id, 'cpny_id' => $report->cpny_id, 'deptname' => self::DEPARTMENTS[$report->department_id] ?? $report->department_id, 'department_id' => $report->department_id,
        ];
    }

    /** Mail to the approver of the first level; a mail problem never fails the save. */
    private function mailFirstApprover(string $docNo, string $cpny, string $dept, string $date, string $user, string $eid): void
    {
        try {
            $report = (object) ['doc_no' => $docNo, 'cpny_id' => $cpny, 'department_id' => $dept, 'report_date' => $date, 'created_by' => $user];
            app(ApprovalController::class)->notifyFirstApprover($docNo, self::DOCTYPE, 'P', 'Daily Parking', url('/viewdaily-parking/'.$eid), $this->mailData($report));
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
            // last level approved: the report is Completed
            function (string $refnbr, $now) use ($report, $user) {
                $done = $this->db()->table('tr_pkr_daily')->where('id', $report->id)->where('status', 'P')->update(['status' => 'C', 'completed_by' => $user->username, 'completed_at' => $now, 'updated_by' => $user->username, 'updated_at' => $now]);
                abort_unless($done > 0, 422, 'The report just changed status.');
            },
            // next level: mail its approver
            function ($next, $now) use ($ctl, $report, $url) {
                try {
                    $ctl->notifyFirstApprover($report->doc_no, self::DOCTYPE, 'P', 'Daily Parking', $url, $this->mailData($report));
                } catch (\Throwable $e) {
                    report($e);
                }
            },
            // completed: tell the creator
            function (string $refnbr, $now) use ($ctl, $report, $url) {
                try {
                    $ctl->notifyRequesterOnStatus($report->doc_no, 'Daily Parking', 'C', $report->created_by, $url, $this->mailData($report));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        );

        return $this->actionResponse($result);
    }

    /** A note keeps only simple formatting (bold, italic, underline, strike, lists, line breaks); every other tag and every attribute is removed. */
    private static function cleanNoteHtml(string $html): string
    {
        $html = strip_tags($html, '<b><strong><i><em><u><s><strike><ul><ol><li><br><p><div>');

        return trim(preg_replace('/<(\/?)(b|strong|i|em|u|s|strike|ul|ol|li|br|p|div)\b[^>]*>/i', '<$1$2>', $html));
    }

    /** An approver on the line writes a note about the report (tr_message, message_type NOTE; shown in the Notes tab and the PDF). */
    public function addNote(Request $request, int $id)
    {
        $request->validate(['note' => ['required', 'string', 'max:5000']]);
        $report = $this->db()->table('tr_pkr_daily')->where('id', $id)->first();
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

    /** Revise: the report goes back to Draft so its creator can correct it and submit again. */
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
            $done = $this->db()->table('tr_pkr_daily')->where('id', $report->id)->where('status', 'P')->update(['status' => $newStatus, 'updated_by' => $user->username, 'updated_at' => $now]);
            abort_unless($done > 0, 422, 'The report just changed status.');
        };
        $result = $step === 'reject'
            ? $ctl->rejectStep($report->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, fn () => null, $apply)
            : $ctl->reviseStep($report->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, $apply, true);
        if ($result['ok'] ?? false) {
            try {
                $this->note($report, $noteType, $reason, $user);
                $ctl->notifyRequesterOnStatus($report->doc_no, 'Daily Parking', $newStatus, $report->created_by, $this->docUrl($report), $this->mailData($report));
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

    /** Reasons live in tr_message like the other modules (doctype DPKR, refnbr = doc no, message_type CANCEL / REJECT / REVISE). */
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

    /** The reason behind the current status: Cancelled -> CANCEL, Rejected -> REJECT, sent back (Revise) -> REVISE. */
    private function lastNote(?string $docNo, string $status): ?array
    {
        $type = ['X' => 'CANCEL', 'R' => 'REJECT', 'D' => 'REVISE'][$status] ?? null;
        if (! $docNo || ! $type) {
            return null;
        }
        $m = TrMessage::where(['refnbr' => $docNo, 'doctype' => self::DOCTYPE, 'message_type' => $type])->whereNull('deleted_at')->orderByDesc('id')->first(['message', 'name', 'created_at']);

        return $m ? ['type' => $type, 'text' => $m->message, 'by' => $m->name, 'at' => (string) $m->created_at] : null;
    }

    /** DPKR + YY + MM + 5 digit running number per month, e.g. DPKR261200001. Call inside the save transaction. */
    private function nextDocNo(string $date): string
    {
        $prefix = 'DPKR'.date('ym', strtotime($date));
        // one number at a time, so two users saving together never get the same one
        $this->db()->select('select pg_advisory_xact_lock(?)', [770112]);
        $last = (int) $this->db()->table('tr_pkr_daily')->where('doc_no', 'like', $prefix.'%')->max(DB::raw('substring(doc_no from 9)::int'));

        return $prefix.str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }
}
