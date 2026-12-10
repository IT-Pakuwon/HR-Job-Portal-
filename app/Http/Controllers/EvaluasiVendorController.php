<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\MsTemplateVendorPerfomance;
use App\Models\MsTemplateVendorPerfomanceDetail;
use App\Models\MsTemplateVendorPerfomanceScore;
use App\Models\TrKontrak;
use App\Models\TrPO;
use App\Models\TrApproval;
use App\Models\TrAttachment;
use App\Models\TrVendorPerfomance;
use App\Models\TrVendorPerfomanceDetail;
use App\Models\User;
use App\Services\VendorEvaluationScoring;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

class EvaluasiVendorController extends Controller
{
    use HasAutonbr;
    use UploadsToGcs;

    private function showUrlEvaluasi(int $id): string
    {
        return route('showevaluasivendor', Hashids::encode($id));
    }

    /** Vendor Jobs only list SPK / contract periods ending on or after this date. */
    public const JOBS_FROM = '2026-11-01';

    public const STATUSES =['P' => 'On Progress', 'R' => 'Rejected', 'D' => 'Revised', 'C' => 'Completed'];

    private function scopeEvaluasi($query, string $prefix = '')
    {
        $user = request()->user();
        $ids = fn ($value) => array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn ($id) => $id !== ''));
        $query->whereIn($prefix.'cpny_id', $ids($user->cpny_id));
        if ($user->hasRole('VEACCESS')) {
            return $query;
        }
        return $query->whereIn($prefix.'department_id', $ids($user->department_id));
    }

    /** Creator of the SPPB/SPPJ/SPPK/SPPT document (by sppbjktid); falls back to the SPK/contract creator. */
    private function sppbjktCreator(string $table): string
    {
        $lookup = fn (string $sppTable, string $key) => "(SELECT x.created_by FROM {$sppTable} x WHERE x.{$key} = {$table}.sppbjktid LIMIT 1)";
        return 'COALESCE('.$lookup('tr_sppb', 'sppbid').', '.$lookup('tr_sppj', 'sppjid').', '.$lookup('tr_sppk', 'sppkid').', '
            .$lookup('tr_sppt', 'spptid').", {$table}.created_by) as created_by";
    }

    /** Creator per SPPB/SPPJ/SPPK/SPPT number, looked up once for the rows on the page instead of per source row. */
    private function sppbjktCreators(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        $map = [];
        if (!$ids) {
            return $map;
        }
        foreach ([['tr_sppb', 'sppbid'], ['tr_sppj', 'sppjid'], ['tr_sppk', 'sppkid'], ['tr_sppt', 'spptid']] as [$table, $key]) {
            foreach (DB::connection('pgsql')->table($table)->whereIn($key, $ids)->pluck('created_by', $key) as $id => $by) {
                $map[$id] ??= $by;
            }
        }
        return $map;
    }

    private function sources(bool $withCreator = false)
    {
        $creator = fn (string $table) => $withCreator ? $this->sppbjktCreator($table) : "{$table}.created_by as created_by";
        $earliestEndDate = Carbon::now('Asia/Jakarta')->subDays(30)->toDateString();
        $po = TrPO::query()->selectRaw("id as source_id, 'SPK' as source_type, ponbr as document_no, sppbjktid, cpny_id, department_id, vendorid, vendorname, keperluan, spkstartworkingdate as start_date, spkendtworkingdate as end_date, ".$creator('tr_po').", status, NULL::int as period_no, NULL::int as first_period_no, spkstartworkingdate as work_start, spkendtworkingdate as work_end")
            ->where('potype', 'SPK')->whereNull('deleted_at')->whereIn('status', ['P', 'C'])
            ->whereDate('spkendtworkingdate', '>=', $earliestEndDate)
            ->whereDate('spkendtworkingdate', '>=', self::JOBS_FROM)
            // SPK can only be evaluated once the work has ended (and up to 30 days after): not-yet-ended SPKs are not jobs.
            ->whereDate('spkendtworkingdate', '<', Carbon::now('Asia/Jakarta')->toDateString());
        // KONTRAK: one row per already-ended, unfilled 30-day period (period_no). first_period_no is the earliest one of the
        // contract: only that one may be filled, later periods are listed but blocked until the earlier ones are done.
        $kontrak = TrKontrak::query()->selectRaw("id, kontrakid, sppbjktid, cpny_id, department_id, vendorid, vendorname, keperluan, startdate::date as sd, enddate::date as ed, ".$creator('tr_kontrak').", status")
            ->whereNull('deleted_at')->whereIn('status', ['P', 'C'])
            ->whereDate('enddate', '>=', $earliestEndDate);
        $contract = DB::connection('pgsql')->query()->fromSub($kontrak, 'k')
            ->crossJoin(DB::raw('LATERAL generate_series(1, CEIL((k.ed - k.sd + 1) / 30.0)::int) AS g(n)'))
            ->whereRaw('LEAST(k.sd + 30 * g.n - 1, k.ed) < CURRENT_DATE')
            // Only periods ending on/after the cut-off; applied before the window so the earliest shown period is the one to fill.
            ->whereRaw('LEAST(k.sd + 30 * g.n - 1, k.ed) >= ?', [self::JOBS_FROM])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM tr_vendor_perfomance e WHERE e.vendor_perfomance_type = 'KONTRAK' AND e.ponbr = k.kontrakid
                AND e.cpny_id IS NOT DISTINCT FROM k.cpny_id AND e.deleted_at IS NULL AND e.vendor_perfomance_start_date::date = k.sd + 30 * (g.n - 1))")
            ->selectRaw("k.id as source_id, 'KONTRAK' as source_type, k.kontrakid as document_no, k.sppbjktid, k.cpny_id, k.department_id, k.vendorid, k.vendorname, k.keperluan, (k.sd + 30 * (g.n - 1)) as start_date, LEAST(k.sd + 30 * g.n - 1, k.ed) as end_date, k.created_by, k.status, g.n as period_no, MIN(g.n) OVER (PARTITION BY k.id, k.cpny_id, k.department_id, k.sppbjktid) as first_period_no, k.sd as work_start, k.ed as work_end");
        return $this->scopeEvaluasi(DB::connection('pgsql')->query()->fromSub($po->unionAll($contract), 'jobs'), 'jobs.');
    }

    /** SPPB/SPPJ/SPPK/SPPT numbers where the current user is the Level 1 approver (they fill the evaluation). */
    private function level1Sppbjkt(): array
    {
        return TrApproval::query()->where('aprv_username', request()->user()->username)
            ->whereRaw('CAST(aprv_leveling AS numeric) = 1')->whereIn('aprv_doctype', ['PB', 'PJ', 'PK', 'PT'])
            ->whereNotNull('refnbr')->distinct()->pluck('refnbr')->all();
    }

    private function jobs(bool $withCreator = false)
    {
        $sources = $this->sources($withCreator);
        if (!request()->user()->isPrimaryAdmin()) {
            $sources->whereIn('jobs.sppbjktid', $this->level1Sppbjkt());
        }
        return $sources->where(function ($jobs) {
            // KONTRAK: shown while it has an unfilled, already-ended 30-day period (periods must be filled in order).
            $jobs->where(function ($contract) {
                $contract->where('jobs.source_type', 'KONTRAK')->whereNotNull('jobs.period_no');
            })->orWhere(function ($spk) {
                $spk->where('jobs.source_type', 'SPK')->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('tr_vendor_perfomance as e')
                        ->whereColumn('e.vendor_perfomance_type', 'jobs.source_type')
                        ->whereColumn('e.ponbr', 'jobs.document_no')
                        ->whereRaw('e.cpny_id IS NOT DISTINCT FROM jobs.cpny_id')
                        ->whereNull('e.deleted_at');
                });
            });
        });
    }

    private function evaluations()
    {
        return $this->scopeEvaluasi(TrVendorPerfomance::query()->whereNull('deleted_at'));
    }

    /** Allow an assigned approver to access this document even across departments or companies. */
    private function accessibleEvaluation(int $id, bool $lock = false): TrVendorPerfomance
    {
        $scoped = $this->evaluations();
        if ($lock) $scoped->lockForUpdate();
        $evaluation = $scoped->find($id);
        if ($evaluation) return $evaluation;

        $query = TrVendorPerfomance::query()->whereNull('deleted_at');
        if ($lock) $query->lockForUpdate();
        $evaluation = $query->findOrFail($id);
        $username = strtolower(trim((string) request()->user()->username));
        abort_if($username === '', 404);
        $approvers = TrApproval::query()->where('refnbr', $evaluation->vendor_perfomance_id)
            ->where('aprv_doctype', 'VE')->where('aprv_cpnyid', $evaluation->cpny_id)
            ->where('aprv_departementid', $evaluation->department_id)->where('status', '<>', 'X')
            ->pluck('aprv_username');
        $approvalCtl = app(ApprovalController::class);
        abort_unless($approvers->contains(fn ($names) => in_array($username, $approvalCtl->normalizeApproverList($names), true)), 404);
        return $evaluation;
    }

    public function indexEvaluasi()
    {
        $counts = $this->evaluations()->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status');
        $stats = ['jobs' => $this->jobs()->count(), 'onprogress' => (int) ($counts['P'] ?? 0),
            'rejected' => (int) ($counts['R'] ?? 0), 'revised' => (int) ($counts['D'] ?? 0),
            'completed' => (int) ($counts['C'] ?? 0), 'all' => $counts->sum(),
            'rating' => $this->evaluations()->whereNotNull('vendorname')->distinct()->count('vendorname')];
        $vendors = $this->sources()->select('vendorname')->whereNotNull('vendorname')->distinct()->pluck('vendorname')
            ->merge($this->evaluations()->whereNotNull('vendorname')->distinct()->pluck('vendorname'))->unique()->sort()->values();

        return view('pages.evaluasivendor.index', compact('stats', 'vendors'));
    }

    /**
     * Vendor evaluations a user still has to fill (same list as the Jobs tab), for the bell notification.
     * Works outside a web request too (scheduler refresh): the user is passed in, not read from the request.
     * Primary admins and users without Evaluasi Vendor access get nothing.
     */
    public static function waitingFor(\App\Models\User $user): \Illuminate\Support\Collection
    {
        if ($user->isPrimaryAdmin()) {
            return collect();
        }
        $roleIds = \App\Models\SysUserRole::where('username', $user->username)->where('status', 'A')->pluck('role_id');
        $allowed = \App\Models\SysAccessRight::whereIn('role_id', $roleIds)->where('screen_id', 'EVALVENDOR')
            ->where('access_name', 'VIEW')->where('access_right', true)->where('status', 'A')->exists();
        if (!$allowed) {
            return collect();
        }

        $request = request();
        $original = $request->getUserResolver();
        $request->setUserResolver(fn () => $user);
        try {
            return (new self)->jobs()->orderBy('end_date')->get();
        } finally {
            $request->setUserResolver($original);
        }
    }

    /** Dashboard panel "Waiting Evaluation Vendor": the same Jobs list the user sees on the Evaluasi Vendor screen. */
    public function waitingJsonEvaluasi(Request $request)
    {
        abort_unless($request->ajax(), 404);

        $data = $this->jobs()->orderBy('end_date')->orderBy('source_id')->limit(500)->get()->map(function ($row) {
            $fmt = fn ($d) => $d ? Carbon::parse($d)->format('j M Y') : null;
            $overdue = $row->end_date && Carbon::parse($row->end_date)->lt(Carbon::today('Asia/Jakarta'));

            return [
                'docid' => $row->document_no,
                'source_type' => $row->source_type,
                'period_no' => $row->period_no,
                'blocked' => $row->first_period_no !== null && (int) $row->period_no > (int) $row->first_period_no,
                'first_period_no' => $row->first_period_no,
                'cpny_id' => $row->cpny_id,
                'department_id' => $row->department_id,
                'vendorname' => $row->vendorname,
                'keperluan' => $row->keperluan,
                'period_start' => $fmt($row->start_date),
                'period_end' => $fmt($row->end_date),
                'overdue' => $overdue,
                'url' => route('evaluasivendor.create', ['source_type' => $row->source_type, 'source_id' => $row->source_id, 'period' => $row->period_no]),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function ratingsEvaluasi(Request $request)
    {
        $filters = $request->validate([
            'vendor' => 'nullable|string|max:255', 'source_type' => ['nullable', Rule::in(['SPK', 'KONTRAK'])],
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d'.($request->filled('start_date') ? '|after_or_equal:start_date' : ''),
        ]);
        $query = $this->evaluations()->whereNotNull('vendorname');
        if (!empty($filters['vendor'])) $query->where('vendorname', $filters['vendor']);
        if (!empty($filters['source_type'])) $query->where('vendor_perfomance_type', $filters['source_type']);
        if (!empty($filters['start_date'])) $query->whereDate('vendor_perfomance_start_date', '>=', $filters['start_date']);
        if (!empty($filters['end_date'])) $query->whereDate('vendor_perfomance_end_date', '<=', $filters['end_date']);

        $rows = $query->orderBy('vendorname')->orderByRaw('template_vpe_aspect_grandtotal_score ASC NULLS LAST')
            ->orderBy('vendor_perfomance_id')->orderBy('id')->get();
        return response()->json(['data' => $rows->map(fn ($row) => [
            'vendor' => $row->vendorname, 'vendorid' => $row->vendorid,
            'docid' => $row->vendor_perfomance_id, 'score' => $row->template_vpe_aspect_grandtotal_score,
            'status' => self::STATUSES[$row->status] ?? $row->status, 'url' => $this->showUrlEvaluasi($row->id),
        ])]);
    }

    public function jsonEvaluasi(Request $request)
    {
        $filters = $request->validate([
            'scope' => ['nullable', Rule::in(['jobs', 'onprogress', 'rejected', 'revised', 'completed', 'all'])],
            'source_type' => ['nullable', Rule::in(['SPK', 'KONTRAK'])],
            'vendor' => 'nullable|string|max:255', 'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d'.($request->filled('start_date') ? '|after_or_equal:start_date' : ''),
        ]);
        $jobs = ($filters['scope'] ?? 'jobs') === 'jobs';
        $search = mb_substr(trim((string) $request->input('search.value', '')), 0, 200);
        // The SPP-document creator is only needed inside the query to search/sort by it; otherwise it is resolved for the page rows below.
        $creatorInQuery = $jobs && ($search !== '' || (int) $request->input('order.0.column', -1) === 12);
        $query = $jobs ? $this->jobs($creatorInQuery) : $this->evaluations();
        $status = ['onprogress' => 'P', 'rejected' => 'R', 'revised' => 'D', 'completed' => 'C'][$filters['scope'] ?? 'jobs'] ?? null;
        if ($status) {
            $query->where('status', $status);
        }
        $total = (clone $query)->count();
        $typeColumn = $jobs ? 'source_type' : 'vendor_perfomance_type';
        $documentColumn = $jobs ? 'document_no' : 'ponbr';
        $startColumn = $jobs ? 'start_date' : 'vendor_perfomance_start_date';
        $endColumn = $jobs ? 'end_date' : 'vendor_perfomance_end_date';
        if (!empty($filters['vendor'])) {
            $query->where('vendorname', $filters['vendor']);
        }
        if (!empty($filters['source_type'])) {
            $query->where($typeColumn, $filters['source_type']);
        }
        if (!empty($filters['start_date'])) {
            $query->whereDate($startColumn, '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate($endColumn, '<=', $filters['end_date']);
        }
        $unfiltered = empty($filters['vendor']) && empty($filters['source_type']) && empty($filters['start_date']) && empty($filters['end_date']) && $search === '';
        if ($search !== '') {
            $query->where(function ($q) use ($search, $documentColumn, $jobs) {
                if ($jobs) {
                    $q->orWhere('sppbjktid', 'ilike', '%'.$search.'%');
                }
                foreach ([$documentColumn, 'cpny_id', 'department_id', 'vendorname', 'keperluan', 'created_by'] as $column) {
                    $q->orWhere($column, 'ilike', '%'.$search.'%');
                }
                if (!$jobs) {
                    $q->orWhere('vendor_perfomance_id', 'ilike', '%'.$search.'%');
                }
            });
        }
        $filtered = $unfiltered ? $total : (clone $query)->count();
        $columns = [1 => $typeColumn, 2 => $documentColumn, 3 => $startColumn, 4 => $startColumn, 5 => $jobs ? 'sppbjktid' : $documentColumn, 6 => 'cpny_id', 7 => 'department_id', 8 => 'vendorname',
            9 => 'keperluan', 10 => $startColumn, 11 => $endColumn, 12 => 'created_by', 13 => 'status'];
        if ($jobs && !$request->has('order.0.column')) {
            $query->orderBy('end_date', 'asc');
        } else {
            $order = $columns[(int) $request->input('order.0.column', 2)] ?? $documentColumn;
            $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
            $query->orderBy($order, $direction);
        }
        $rows = $query->orderBy($jobs ? 'source_id' : 'id')
            ->offset(max(0, (int) $request->input('start', 0)))
            ->limit(min(100, max(1, (int) $request->input('length', 10))))->get();
        if ($jobs && !$creatorInQuery) {
            $creators = $this->sppbjktCreators($rows->pluck('sppbjktid')->all());
            foreach ($rows as $row) {
                $row->created_by = $creators[$row->sppbjktid] ?? $row->created_by;
            }
        }
        $names = \App\Models\User::whereIn('username', $rows->pluck('created_by')->filter()->unique()->values())
            ->pluck('name', 'username');
        // Saved evaluations: derive the contract period (30-day blocks) and the contract range from the contract itself.
        $contracts = $jobs ? collect() : TrKontrak::whereIn('kontrakid', $rows->where('vendor_perfomance_type', 'KONTRAK')->pluck('ponbr')->filter()->unique()->values())
            ->get(['kontrakid', 'startdate', 'enddate'])->keyBy('kontrakid');
        $rows = $rows->map(function ($row) use ($jobs, $names, $contracts) {
            $evalPeriod = $evalWorkStart = $evalWorkEnd = null;
            if (!$jobs && $row->vendor_perfomance_type === 'KONTRAK' && ($contract = $contracts->get($row->ponbr)) && $row->vendor_perfomance_start_date && $contract->startdate) {
                $cStart = Carbon::parse($contract->startdate)->startOfDay();
                $evalPeriod = max(1, intdiv($cStart->diffInDays(Carbon::parse($row->vendor_perfomance_start_date)->startOfDay(), false), 30) + 1);
                $evalWorkStart = $cStart->toDateString();
                $evalWorkEnd = $contract->enddate ? Carbon::parse($contract->enddate)->toDateString() : null;
            }
            return [
                'source_type' => $jobs ? $row->source_type : $row->vendor_perfomance_type,
                'document_no' => $jobs ? $row->document_no : $row->ponbr,
                'evaluation_no' => $jobs ? null : $row->vendor_perfomance_id,
                'sppbjktid' => $jobs ? $row->sppbjktid : null, 'period_no' => $jobs ? $row->period_no : $evalPeriod, 'work_start' => $jobs ? $row->work_start : $evalWorkStart, 'work_end' => $jobs ? $row->work_end : $evalWorkEnd,
                'cpny_id' => $row->cpny_id, 'department_id' => $row->department_id,
                'vendorname' => $row->vendorname, 'keperluan' => $row->keperluan,
                'start_date' => $jobs ? $row->start_date : $row->vendor_perfomance_start_date,
                'end_date' => $jobs ? $row->end_date : $row->vendor_perfomance_end_date,
                'created_by' => $names[$row->created_by] ?? $row->created_by, 'status' => self::STATUSES[$row->status] ?? $row->status,
                'score' => $jobs ? null : $row->template_vpe_aspect_grandtotal_score,
                'blocked' => $jobs && $row->first_period_no !== null && (int) $row->period_no > (int) $row->first_period_no,
                'first_period_no' => $jobs ? $row->first_period_no : null,
                'url' => $jobs ? route('evaluasivendor.create', ['source_type' => $row->source_type, 'source_id' => $row->source_id, 'period' => $row->period_no])
                    : ($row->status === 'D' ? route('editevaluasivendor', Hashids::encode($row->id)) : $this->showUrlEvaluasi($row->id)),
            ];
        });

        return response()->json(['draw' => (int) $request->input('draw', 1), 'recordsTotal' => $total,
            'recordsFiltered' => $filtered, 'data' => $rows]);
    }

    private function source(string $type, int $id, bool $lock = false)
    {
        abort_unless(in_array($type, ['SPK', 'KONTRAK'], true), 404);
        $query = ($type === 'SPK' ? TrPO::query() : TrKontrak::query())
            ->whereNull('deleted_at')->whereIn('status', ['P', 'C']);
        $earliestEndDate = Carbon::now('Asia/Jakarta')->subDays(30)->toDateString();
        if ($type === 'SPK') {
            $query->where('potype', 'SPK')->whereDate('spkendtworkingdate', '>=', $earliestEndDate)
                ->whereDate('spkendtworkingdate', '<', Carbon::now('Asia/Jakarta')->toDateString());
        } else {
            $query->whereDate('enddate', '>=', $earliestEndDate);
        }
        $this->scopeEvaluasi($query);
        if (!request()->user()->isPrimaryAdmin()) {
            $query->whereIn('sppbjktid', $this->level1Sppbjkt());
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->findOrFail($id);
    }

    public function createEvaluasi(Request $request)
    {
        $data = $request->validate(['source_type' => ['required', Rule::in(['SPK', 'KONTRAK'])], 'source_id' => 'required|integer|min:1', 'period' => 'nullable|integer|min:1']);
        $source = $this->source($data['source_type'], $data['source_id']);
        // Contract periods must be filled in order: a later period cannot be opened while an earlier one is still empty.
        if ($data['source_type'] === 'KONTRAK' && !empty($data['period']) && ($earliest = $this->contractPeriod($source))) {
            $firstNo = intdiv(Carbon::parse($source->getRawOriginal('startdate'))->startOfDay()->diffInDays(Carbon::parse($earliest[0])->startOfDay()), 30) + 1;
            if ((int) $data['period'] > $firstNo) {
                // Not a ValidationException: on a GET it redirects "back", which can be a background JSON fetch (e.g. /my-document-notifications).
                return redirect('/evaluasivendor')->with('error', "Period {$firstNo} has not been evaluated yet. Please fill Period {$firstNo} first before Period {$data['period']}.");
            }
        }
        $evaluation = new TrVendorPerfomance($this->sourceFields($source, $data['source_type']));
        $evaluation->vendor_perfomance_date = now()->toDateString();
        $evaluation->status = 'P';
        $templates = MsTemplateVendorPerfomance::query()->whereNull('cpny_id')->whereNull('department_id')
            ->whereNull('deleted_at')->where('status', 'A')->select('template_vpe_id', 'template_vpe_descr')
            ->distinct()->orderBy('template_vpe_descr')->get();
        return view('pages.evaluasivendor.form', ['evaluation' => $evaluation, 'templates' => $templates,
            'details' => collect(), 'sourceId' => $source->id, 'editable' => true, 'statuses' => self::STATUSES]);
    }

    /** Earliest unfilled 30-day period of a contract that has already ended, as [start, end] dates; null if none is due. */
    private function contractPeriod($kontrak): ?array
    {
        $start = Carbon::parse($kontrak->getRawOriginal('startdate'))->startOfDay();
        $end = Carbon::parse($kontrak->getRawOriginal('enddate'))->startOfDay();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $filled = TrVendorPerfomance::query()->whereNull('deleted_at')->where('vendor_perfomance_type', 'KONTRAK')
            ->where('ponbr', $kontrak->kontrakid)->where('cpny_id', $kontrak->cpny_id)->pluck('vendor_perfomance_start_date')
            ->map(fn ($date) => substr((string) $date, 0, 10))->all();
        for ($n = 0; $start->copy()->addDays(30 * $n)->lte($end); $n++) {
            $periodStart = $start->copy()->addDays(30 * $n);
            $periodEnd = $periodStart->copy()->addDays(29)->min($end);
            if ($periodEnd->gte($today)) {
                return null;
            }
            // Same cut-off as jobs(): periods that ended before JOBS_FROM are not jobs, so they never block a later period.
            if ($periodEnd->toDateString() < self::JOBS_FROM) {
                continue;
            }
            if (!in_array($periodStart->toDateString(), $filled, true)) {
                return [$periodStart->toDateString(), $periodEnd->toDateString()];
            }
        }
        return null;
    }

    private function sourceFields($source, string $type): array
    {
        $period = null;
        if ($type === 'KONTRAK' && !($period = $this->contractPeriod($source))) {
            throw ValidationException::withMessages(['source_id' => 'Belum ada periode kontrak yang perlu dinilai.']);
        }
        return ['vendor_perfomance_type' => $type, 'ponbr' => $type === 'SPK' ? $source->ponbr : $source->kontrakid,
            'cpny_id' => $source->cpny_id, 'department_id' => $source->department_id, 'csid' => $source->csid,
            'sppbjktid' => $source->sppbjktid, 'user_peminta' => $source->user_peminta,
            'vendorid' => $source->vendorid, 'vendorname' => $source->vendorname, 'keperluan' => $source->keperluan,
            'vendor_perfomance_start_date' => $type === 'SPK' ? $source->getRawOriginal('spkstartworkingdate') : $period[0],
            'vendor_perfomance_end_date' => $type === 'SPK' ? $source->getRawOriginal('spkendtworkingdate') : $period[1]];
    }

    private function master(string $template): array
    {
        $scope = fn ($query) => $query->where('template_vpe_id', $template)->whereNull('cpny_id')->whereNull('department_id')
            ->where('status', 'A')->whereNull('deleted_at');
        $aspects = $scope(MsTemplateVendorPerfomance::query())->orderBy('template_vpe_aspect_id')->get();
        abort_if($aspects->isEmpty(), 404, 'Template evaluasi tidak ditemukan.');
        $details = $scope(MsTemplateVendorPerfomanceDetail::query())->orderBy('template_vpe_subaspect_id')->get()->map(fn ($row) => [
            'template_vpe_aspect_id' => $row->template_vpe_aspect_id,
            'template_vpe_aspect_descr' => $row->template_vpe_aspect_descr,
            'template_vpe_subaspect_id' => $row->template_vpe_subaspect_id,
            'template_vpe_subaspect_descr' => $row->template_vpe_subaspect_descr,
            'template_vpe_subaspect_kriteria' => $row->template_vpe_subaspect_kriteria,
            'template_vpe_subaspect_note' => $row->template_vpe_subaspect_note,
            'template_vpe_subaspect_bobot' => $row->template_vpe_aspect_bobot,
        ])->all();
        $scale = $scope(MsTemplateVendorPerfomanceScore::query())->get()->mapWithKeys(fn ($row) => [
            $row->template_vpe_aspect_id.':'.(int) $row->template_vpe_aspect_score => (float) $row->template_vpe_aspect_nilai,
        ])->all();
        if (!$details || abs(array_sum(array_column($details, 'template_vpe_subaspect_bobot')) - 100) > 0.001) {
            throw ValidationException::withMessages(['template_vpe_id' => 'Bobot master template harus berjumlah 100%.']);
        }
        return ['description' => $aspects->first()->template_vpe_descr, 'details' => $details, 'scale' => $scale];
    }

    public function templateEvaluasi(string $template)
    {
        return response()->json($this->master($template));
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate(array_merge([
            'vendor_perfomance_date' => 'required|date_format:Y-m-d',
            'vendor_perfomance_start_date' => 'required|date_format:Y-m-d',
            'vendor_perfomance_end_date' => 'required|date_format:Y-m-d|after_or_equal:vendor_perfomance_start_date',
            'vendor_perfomance_note' => 'required|string|max:10000',
            'ratings' => 'required|array', 'ratings.*' => 'required|integer|between:1,5',
            'template_vpe_id' => 'required|string|max:50',
            'notes' => 'nullable|array', 'notes.*' => 'nullable|string|max:10000',
            'attachments' => 'nullable|array', 'attachments.*' => 'array|max:10',
            'attachments.*.*' => 'required|file|max:10240',
            'remove_attachments' => 'nullable|array', 'remove_attachments.*' => 'integer|distinct',
        ], $creating ? ['source_type' => ['required', Rule::in(['SPK', 'KONTRAK'])],
            'source_id' => 'required|integer|min:1'] : []), [
            'template_vpe_id.required' => 'Jenis Pekerjaan wajib dipilih.',
            'vendor_perfomance_note.required' => 'Catatan Evaluasi wajib diisi.',
            'ratings.required' => 'Seluruh skor penilaian wajib diisi.',
            'ratings.*.required' => 'Skor pada setiap subaspek wajib diisi.',
            'ratings.*.integer' => 'Skor harus berupa angka 1 sampai 5.',
            'ratings.*.between' => 'Skor harus antara 1 sampai 5.',
        ]);
    }

    public function storeEvaluasi(Request $request, VendorEvaluationScoring $scoring)
    {
        $data = $this->validated($request, true);
        $doctype = 'VE';
        $username = $request->user()->username;
        $dt = Carbon::now('Asia/Jakarta');
        $year = (int) $dt->year;
        $month = $dt->format('m');
        /** @var ApprovalController $approvalCtl */
        $approvalCtl = app(ApprovalController::class);

        // Autonbr and TrApproval use pgsql2; keep its locks and writes transactional too.
        $uploadedPaths = [];
        try {
        $id = DB::connection('pgsql2')->transaction(function () use ($data, $request, $scoring, $doctype, $username, $dt, $year, $month, $approvalCtl, &$uploadedPaths) {
            return DB::connection('pgsql')->transaction(function () use ($data, $request, $scoring, $doctype, $username, $dt, $year, $month, $approvalCtl, &$uploadedPaths) {
                $source = $this->source($data['source_type'], $data['source_id'], true);
                $fields = $this->sourceFields($source, $data['source_type']);
                $duplicate = $fields['vendor_perfomance_type'] === 'SPK' && TrVendorPerfomance::query()
                    ->whereNull('deleted_at')->where('vendor_perfomance_type', 'SPK')
                    ->where('ponbr', $fields['ponbr'])->where('cpny_id', $fields['cpny_id'])->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['source_id' => 'Pekerjaan ini sudah memiliki penilaian vendor.']);
                }
                $master = $this->master($data['template_vpe_id']);
                $result = $scoring->calculate($master['details'], $data['ratings'], $master['scale']);
                foreach ($result['details'] as &$detail) {
                    $detail['template_vpe_subaspect_note'] = $data['notes'][$detail['template_vpe_subaspect_id']] ?? $detail['template_vpe_subaspect_note'];
                }
                unset($detail);
                $approvalCtl->loadLines($doctype, $source->cpny_id, $source->department_id);

                // Also serialize the first allocation, when no VE counter row exists yet.
                DB::connection('pgsql2')->select('SELECT pg_advisory_xact_lock(hashtext(?))', ["autonbr:{$doctype}:{$year}:{$month}"]);
                $auto = $this->nextAutonbr($doctype, $year, $month, $username, 'Evaluasi Vendor');
                $docid = $doctype.substr((string) $year, 2).$month.sprintf('%04d', (int) $auto['next']);
                $evaluation = new TrVendorPerfomance(array_merge($fields, $this->inputFields($data), $fields['vendor_perfomance_type'] === 'KONTRAK'
                    ? ['vendor_perfomance_start_date' => $fields['vendor_perfomance_start_date'], 'vendor_perfomance_end_date' => $fields['vendor_perfomance_end_date']] : [], [
                    'vendor_perfomance_id' => $docid,
                    'template_vpe_id' => $data['template_vpe_id'], 'template_vpe_descr' => $master['description'],
                    'template_vpe_aspect_grandtotal_score' => $result['total'], 'template_vpe_aspect_result' => $result['result'],
                    'status' => 'P', 'created_by' => $request->user()->username, 'updated_by' => $request->user()->username,
                ]));
                $evaluation->save();
                $this->saveDetails($evaluation, $result['details'], $request->user()->username);
                $this->saveAttachmentsEvaluasi($evaluation, $data['attachments'] ?? [], $username, $uploadedPaths);
                $approvalCtl->generateForDocument(
                    $docid,
                    $doctype,
                    $source->cpny_id,
                    $source->department_id,
                    $username,
                    ['ignore_nominal' => true],
                    $dt
                );
                $this->notifyApprovalEvaluasi($approvalCtl, $evaluation, $doctype, $dt);
                return $evaluation->id;
            });
        });
        } catch (\Throwable $e) {
            foreach ($uploadedPaths as $path) $this->gcsDelete($path);
            throw $e;
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Penilaian vendor berhasil diajukan untuk approval.',
                'redirect' => $this->showUrlEvaluasi($id)]);
        }
        return redirect($this->showUrlEvaluasi($id))->with('success', 'Penilaian vendor berhasil diajukan untuk approval.');
    }

    private function inputFields(array $data): array
    {
        return array_intersect_key($data, array_flip(['vendor_perfomance_date', 'vendor_perfomance_start_date',
            'vendor_perfomance_end_date', 'vendor_perfomance_note']));
    }

    private function detailQuery(TrVendorPerfomance $evaluation)
    {
        return TrVendorPerfomanceDetail::query()->where('vendor_perfomance_id', $evaluation->vendor_perfomance_id)
            ->where('cpny_id', $evaluation->cpny_id)->where('ponbr', $evaluation->ponbr)
            ->where('vendor_perfomance_type', $evaluation->vendor_perfomance_type);
    }

    private function saveDetails(TrVendorPerfomance $evaluation, array $details, string $username): void
    {
        foreach ($details as $detail) {
            TrVendorPerfomanceDetail::create(array_merge($detail, [
                'vendor_perfomance_id' => $evaluation->vendor_perfomance_id,
                'vendor_perfomance_type' => $evaluation->vendor_perfomance_type,
                'ponbr' => $evaluation->ponbr, 'cpny_id' => $evaluation->cpny_id,
                'template_vpe_id' => $evaluation->template_vpe_id, 'status' => $evaluation->status,
                'created_by' => $username, 'updated_by' => $username,
            ]));
        }
    }

    private function attachmentsEvaluasi(TrVendorPerfomance $evaluation)
    {
        return TrAttachment::query()->where('refnbr', $evaluation->vendor_perfomance_id)
            ->where('doctype', 'VE')->where('cpny_id', $evaluation->cpny_id)
            ->where('department_id', $evaluation->department_id)->where('status', 'A')
            ->whereNull('deleted_at');
    }

    private function attachmentListEvaluasi(TrVendorPerfomance $evaluation, $details): array
    {
        $hash = Hashids::encode($evaluation->id);
        return $this->attachmentsEvaluasi($evaluation)->whereIn('reference_id', $details->pluck('id')->map(fn ($id) => (string) $id)->all())
            ->get()->groupBy('reference_id')->map(fn ($items) => $items->map(fn ($item) => [
                'id' => $item->id, 'name' => $item->attachment_name.($item->extention ? '.'.$item->extention : ''),
                'url' => route('evaluasivendor.attachment', ['hash' => $hash, 'attachment' => $item->id]),
            ])->values()->all())->all();
    }

    private function saveAttachmentsEvaluasi(TrVendorPerfomance $evaluation, array $attachments, string $username, array &$uploadedPaths): void
    {
        $details = $this->detailQuery($evaluation)->get()->keyBy('template_vpe_subaspect_id');
        foreach ($attachments as $subaspect => $files) {
            $detail = $details->get($subaspect);
            if (!$detail) throw ValidationException::withMessages(['attachments' => 'Attachment tidak sesuai dengan detail penilaian.']);
            foreach ($files as $file) {
                $path = $this->gcsUpload($file, 'att-evaluasivendor/'.now()->year);
                $uploadedPaths[] = $path;
                $original = str_replace(['/', '\\'], '', $file->getClientOriginalName());
                TrAttachment::create([
                    'refnbr' => $evaluation->vendor_perfomance_id, 'reference_id' => (string) $detail->id,
                    'doctype' => 'VE', 'attachment_date' => now(), 'cpny_id' => $evaluation->cpny_id,
                    'department_id' => $evaluation->department_id, 'attachment_name' => pathinfo($original, PATHINFO_FILENAME),
                    'folder' => dirname($path), 'filename' => basename($path), 'filesize' => $file->getSize(),
                    'extention' => $file->getClientOriginalExtension(), 'status' => 'A', 'created_by' => $username,
                ]);
            }
        }
    }

    public function attachmentEvaluasi(string $hash, int $attachment)
    {
        $evaluation = $this->commentDocumentEvaluasi($hash);
        $item = $this->attachmentsEvaluasi($evaluation)->findOrFail($attachment);
        abort_unless($this->detailQuery($evaluation)->where('id', $item->reference_id)->exists(), 404);
        $url = $this->gcsSignedUrl(trim($item->folder, '/').'/'.$item->filename);
        abort_unless($url, 503, 'Attachment belum dapat dibuka.');
        return redirect()->away($url);
    }

    public function legacyShowEvaluasi(int $id)
    {
        $this->accessibleEvaluation($id);
        return redirect($this->showUrlEvaluasi($id));
    }

    public function showEvaluasi(string $hash)
    {
        $decoded = Hashids::decode($hash);
        abort_unless(count($decoded) === 1, 404);
        $id = (int) $decoded[0];
        $evaluation = $this->accessibleEvaluation($id);
        $details = $this->detailQuery($evaluation)->orderBy('template_vpe_subaspect_id')->get();
        $approvals = TrApproval::query()->where('refnbr', $evaluation->vendor_perfomance_id)
            ->where('aprv_doctype', 'VE')->where('aprv_cpnyid', $evaluation->cpny_id)
            ->where('aprv_departementid', $evaluation->department_id)
            ->orderByRaw('CAST(aprv_leveling AS numeric) ASC')->get();

        $active = $approvals->where('status', 'P')->firstWhere('aprv_datebefore', '!=', null)
            ?? $approvals->where('status', 'P')->first();
        $isApprover = $evaluation->status === 'P' && $active
            && in_array(strtolower(request()->user()->username), app(ApprovalController::class)->normalizeApproverList($active->aprv_username), true);
        $isSpk = $evaluation->vendor_perfomance_type === 'SPK';
        $sourceId = ($isSpk ? TrPO::query()->where('potype', 'SPK')->where('ponbr', $evaluation->ponbr)
            : TrKontrak::query()->where('kontrakid', $evaluation->ponbr))
            ->where('cpny_id', $evaluation->cpny_id)->whereNull('deleted_at')->value('id');
        $sourceUrl = $sourceId ? url(($isSpk ? '/showpo/' : '/showkontrak/').Hashids::encode($sourceId)) : null;
        return view('pages.evaluasivendor.showevaluasivendor', [
            'evaluation' => $evaluation, 'details' => $details, 'approvals' => $approvals,
            'statuses' => self::STATUSES, 'isApprover' => $isApprover, 'hash' => $hash,
            'sourceUrl' => $sourceUrl, 'sourceLabel' => $isSpk ? 'ponbr' : 'Kontrak No',
            'attachments' => $this->attachmentListEvaluasi($evaluation, $details),
        ]);
    }

    public function editHashEvaluasi(string $hash)
    {
        $decoded = Hashids::decode($hash);
        abort_unless(count($decoded) === 1, 404);
        return $this->editEvaluasi((int) $decoded[0]);
    }

    public function editEvaluasi(int $id)
    {
        $evaluation = $this->evaluations()->findOrFail($id);
        abort_unless(in_array($evaluation->status, ['P', 'D']), 409, 'Penilaian sudah ditutup dan tidak dapat diubah.');
        $details = $this->detailQuery($evaluation)->orderBy('template_vpe_subaspect_id')->get();
        $templates = MsTemplateVendorPerfomance::query()->whereNull('cpny_id')->whereNull('department_id')
            ->whereNull('deleted_at')->where('status', 'A')->select('template_vpe_id', 'template_vpe_descr')
            ->distinct()->orderBy('template_vpe_descr')->get();
        return view('pages.evaluasivendor.editevaluasivendor', ['evaluation' => $evaluation, 'details' => $details,
            'templates' => $templates, 'sourceId' => null, 'editable' => true, 'statuses' => self::STATUSES,
            'attachments' => $this->attachmentListEvaluasi($evaluation, $details)]);
    }

    public function printEvaluasi(string $hash)
    {
        $evaluation = $this->commentDocumentEvaluasi($hash);
        $details = $this->detailQuery($evaluation)->orderBy('template_vpe_subaspect_id')->get();
        $approvals = TrApproval::query()->where('refnbr', $evaluation->vendor_perfomance_id)
            ->where('aprv_doctype', 'VE')->where('aprv_cpnyid', $evaluation->cpny_id)
            ->where('aprv_departementid', $evaluation->department_id)->where('status', '<>', 'X')
            ->orderBy('created_at')->orderByRaw('CAST(aprv_leveling AS numeric) ASC')->orderBy('id')->get();
        $creatorName = User::query()->where('username', $evaluation->created_by)->value('name') ?: $evaluation->created_by;

        return \PDF::loadView('pages.evaluasivendor.pdf_evaluasivendor', [
            'evaluation' => $evaluation, 'details' => $details, 'approvals' => $approvals,
            'creatorName' => $creatorName, 'statuses' => self::STATUSES,
        ])->setPaper('A4', 'portrait')->stream('Evaluasi_Vendor_'.$evaluation->vendor_perfomance_id.'.pdf');
    }

    private function commentDocumentEvaluasi(string $hash): TrVendorPerfomance
    {
        $decoded = Hashids::decode($hash);
        abort_unless(count($decoded) === 1, 404);
        return $this->accessibleEvaluation((int) $decoded[0]);
    }

    public function commentsEvaluasi(string $hash)
    {
        $evaluation = $this->commentDocumentEvaluasi($hash);
        return app(SendCommentController::class)->fetchComments('VE', $evaluation->vendor_perfomance_id);
    }

    public function storeCommentEvaluasi(Request $request, string $hash)
    {
        $evaluation = $this->commentDocumentEvaluasi($hash);
        $request->validate(['comment' => 'required|string|max:500']);
        return app(SendCommentController::class)->storeComment($request, 'VE', $evaluation->vendor_perfomance_id);
    }

    public function updateEvaluasi(Request $request, int $id, VendorEvaluationScoring $scoring)
    {
        $data = $this->validated($request, false);
        $doctype = 'VE';
        $username = $request->user()->username;
        $dt = Carbon::now('Asia/Jakarta');
        /** @var ApprovalController $approvalCtl */
        $approvalCtl = app(ApprovalController::class);
        $uploadedPaths = [];
        try {
        DB::connection('pgsql2')->transaction(function () use ($id, $data, $scoring, $request, $doctype, $username, $dt, $approvalCtl, &$uploadedPaths) {
            DB::connection('pgsql')->transaction(function () use ($id, $data, $scoring, $request, $doctype, $username, $dt, $approvalCtl, &$uploadedPaths) {
                $evaluation = $this->evaluations()->lockForUpdate()->findOrFail($id);
                abort_unless(in_array($evaluation->status, ['P', 'D']), 409, 'Penilaian sudah ditutup dan tidak dapat diubah.');
                $approvalCtl->loadLines($doctype, $evaluation->cpny_id, $evaluation->department_id);
                // Keep recorded criteria unless the user explicitly selects another template.
                $details = $this->detailQuery($evaluation)->get();
                $templateChanged = $data['template_vpe_id'] !== $evaluation->template_vpe_id;
                $attachmentQuery = $this->attachmentsEvaluasi($evaluation)->whereIn('reference_id', $details->pluck('id')->map(fn ($id) => (string) $id)->all());
                $removeIds = $data['remove_attachments'] ?? [];
                if (count($removeIds) !== (clone $attachmentQuery)->whereIn('id', $removeIds)->count()) {
                    throw ValidationException::withMessages(['attachments' => 'Attachment yang dipilih tidak ditemukan pada penilaian ini.']);
                }
                if ($templateChanged && (clone $attachmentQuery)->whereNotIn('id', $removeIds)->exists()) {
                    throw ValidationException::withMessages(['template_vpe_id' => 'Hapus attachment detail lama terlebih dahulu sebelum mengganti template.']);
                }
                if ($removeIds) (clone $attachmentQuery)->whereIn('id', $removeIds)->update(['status' => 'X', 'updated_by' => $username, 'updated_at' => now()]);
                $master = $this->master($data['template_vpe_id']);
                $result = $scoring->calculate($templateChanged ? $master['details'] : $details->toArray(), $data['ratings'], $master['scale']);
                $evaluation->fill(array_merge($this->inputFields($data), $evaluation->vendor_perfomance_type === 'KONTRAK'
                    ? ['vendor_perfomance_start_date' => $evaluation->getRawOriginal('vendor_perfomance_start_date'), 'vendor_perfomance_end_date' => $evaluation->getRawOriginal('vendor_perfomance_end_date')] : [], ['status' => 'P',
                    'template_vpe_id' => $data['template_vpe_id'],
                    'template_vpe_descr' => $templateChanged ? $master['description'] : $evaluation->template_vpe_descr,
                    'template_vpe_aspect_grandtotal_score' => $result['total'], 'template_vpe_aspect_result' => $result['result'],
                    'updated_by' => $request->user()->username]))->save();
                if ($templateChanged) {
                    $this->detailQuery($evaluation)->delete();
                    foreach ($result['details'] as &$detail) {
                        $detail['template_vpe_subaspect_note'] = $data['notes'][$detail['template_vpe_subaspect_id']] ?? $detail['template_vpe_subaspect_note'];
                    }
                    unset($detail);
                    $this->saveDetails($evaluation, $result['details'], $username);
                } else {
                    foreach ($result['details'] as $detail) {
                    $this->detailQuery($evaluation)->where('id', $detail['id'])->update([
                        'template_vpe_subaspect_score' => $detail['template_vpe_subaspect_score'],
                        'template_vpe_subaspect_nilai' => $detail['template_vpe_subaspect_nilai'],
                        'template_vpe_subaspect_note' => $data['notes'][$detail['template_vpe_subaspect_id']] ?? $detail['template_vpe_subaspect_note'],
                        'status' => 'P', 'updated_by' => $request->user()->username, 'updated_at' => now(),
                    ]);
                    }
                }
                $this->saveAttachmentsEvaluasi($evaluation, $data['attachments'] ?? [], $username, $uploadedPaths);
                $approvalCtl->generateForDocument(
                    $evaluation->vendor_perfomance_id,
                    $doctype,
                    $evaluation->cpny_id,
                    $evaluation->department_id,
                    $username,
                    ['ignore_nominal' => true],
                    $dt
                );
                $this->notifyApprovalEvaluasi($approvalCtl, $evaluation, $doctype, $dt);
            });
        });
        } catch (\Throwable $e) {
            foreach ($uploadedPaths as $path) $this->gcsDelete($path);
            throw $e;
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Penilaian vendor berhasil diperbarui dan diajukan untuk approval.',
                'redirect' => $this->showUrlEvaluasi($id)]);
        }
        return redirect($this->showUrlEvaluasi($id))->with('success', 'Penilaian vendor berhasil diperbarui dan diajukan untuk approval.');
    }

    private function notifyApprovalEvaluasi(ApprovalController $approvalCtl, TrVendorPerfomance $evaluation, string $doctype, Carbon $dt): void
    {
        $approvalCtl->notifyFirstApprover(
            $evaluation->vendor_perfomance_id,
            $doctype,
            $evaluation->status,
            'Evaluasi Vendor',
            $this->showUrlEvaluasi($evaluation->id),
            [
                'info' => $evaluation->keperluan,
                'createdby' => $evaluation->created_by,
                'date' => $dt->toDateTimeString(),
            ]
        );
    }

    public function statusEvaluasi(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['C', 'R', 'D'])],
            'comment' => 'required_if:status,R,D|nullable|string|max:10000']);
        return $this->processApprovalEvaluasi($request, $id, $data['status'], $data['comment'] ?? null);
    }

    public function approvalEvaluasi(Request $request, string $hash, string $action)
    {
        $decoded = Hashids::decode($hash);
        abort_unless(count($decoded) === 1, 404);
        $status = ['approve' => 'C', 'revise' => 'D', 'reject' => 'R'][$action] ?? null;
        abort_unless($status, 404);
        $data = $request->validate(['comment' => ($status === 'C' ? 'nullable' : 'required').'|string|max:10000']);
        return $this->processApprovalEvaluasi($request, (int) $decoded[0], $status, $data['comment'] ?? null);
    }

    private function processApprovalEvaluasi(Request $request, int $id, string $status, ?string $comment)
    {
        DB::connection('pgsql2')->transaction(function () use ($id, $status, $comment, $request) {
            DB::connection('pgsql')->transaction(function () use ($id, $status, $comment, $request) {
                $evaluation = $this->accessibleEvaluation($id, true);
                abort_unless($evaluation->status === 'P', 409, 'Hanya penilaian On Progress yang dapat diproses.');
                $ctl = app(ApprovalController::class);
                $action = ['C' => 'approve', 'D' => 'revise', 'R' => 'reject'][$status];
                [$allowed, , $message] = $ctl->assertUserCanAct($evaluation->vendor_perfomance_id, 'VE', $action, $request->user()->username);
                abort_unless($allowed, 403, $message ?: 'Anda bukan approver aktif.');
                $apply = function () use ($evaluation, $status, $comment, $request) {
                    $evaluation->fill(['status' => $status, 'updated_by' => $request->user()->username,
                        'template_vpe_aspect_comment' => $comment ?? $evaluation->template_vpe_aspect_comment])->save();
                    $this->detailQuery($evaluation)->update(['status' => $status, 'updated_by' => $request->user()->username, 'updated_at' => now()]);
                };
                $args = [$evaluation->vendor_perfomance_id, 'VE', $request->user()->username, $request->user()->name ?: $request->user()->username];
                $result = match ($status) {
                    'C' => $ctl->approveStep(...[...$args, $apply, function () use ($ctl, $evaluation) {
                        $this->notifyApprovalEvaluasi($ctl, $evaluation, 'VE', Carbon::now('Asia/Jakarta'));
                    }]),
                    'D' => $ctl->reviseStep(...[...$args, $apply]),
                    'R' => $ctl->rejectStep(...[...$args, $apply]),
                };
                if (!$result['ok']) {
                    throw ValidationException::withMessages(['approval' => $result['message'] ?? 'Approval gagal diproses.']);
                }
            });
        });
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Proses approval berhasil.', 'redirect' => $this->showUrlEvaluasi($id)]);
        }
        return redirect($this->showUrlEvaluasi($id))->with('success', 'Proses approval berhasil.');
    }
}
