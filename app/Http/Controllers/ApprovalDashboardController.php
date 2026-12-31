<?php

namespace App\Http\Controllers;

use App\Models\MsCompany;
use App\Models\TrApproval;
use App\Models\TrBookingCar;
use App\Models\TrCS;
use App\Models\TrKontrak;
use App\Models\TrLndTrainingRegistration;
use App\Models\TrRfp;
use App\Models\TrRfpNonPurch;
use App\Models\TrVoucherTaxi;
use App\Models\TrxVplReceive;
use App\Models\TrxVplSettlement;
use App\Models\TrxVplTransfer;
use App\Models\TrxVplUsage;
use App\Models\ViewDasAll;
use App\Models\ViewJobApply;
use App\Models\ViewtrPurch;
use App\Models\Viewtrxall;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Vinkla\Hashids\Facades\Hashids;

class ApprovalDashboardController extends Controller
{
    private const SHOW_TENANCY_APPROVALS = false;

    // doctype => [document table, number column, screen url, requester column, description column]
    // SIA has no requestname / workdescription: the PIC and the event type fill those two slots
    private const TENANCY_SOURCES = [
        'SIK' => ['trsik', 'siknbr', '/tenant-support/sik', 'requestname', 'workdescription'],
        'SIMKB' => ['trsimkb', 'simkbnbr', '/tenant-support/simkb', 'requestname', 'workdescription'],
        'SIA' => ['trsia', 'sianbr', '/tenant-support/sia', 'requestpenanggungjawab', 'eventtype'],
        'SIKFO' => ['trsikfo', 'siknbr', '/tenant-support/sikfo', 'requestname', 'workdescription'],
        'SIMKBFO' => ['trsimkbfo', 'simkbnbr', '/tenant-support/simkbfo', 'requestname', 'workdescription'],
    ];

    // screen url of a list row => [connection, table] that holds its creation time (the list views carry none)
    private const CREATED_SOURCES = [
        '/showpersonnels' => ['pgsql3', 'hr_trx_prf'],
        '/shownews' => ['pgsql3', 'trx_news'],
        '/showtasks' => ['pgsql3', 'task_trx_task'],
        '/showstos' => ['pgsql3', 'hr_ms_sto'],
        '/showchangestos' => ['pgsql3', 'hr_ms_request_change_sto'],
        '/showcareers' => ['mysql3', 'hr_trx_job_apply'],
        '/showsppbs' => ['pgsql', 'tr_sppb'],
        '/showsppjs' => ['pgsql', 'tr_sppj'],
        '/showsppks' => ['pgsql', 'tr_sppk'],
        '/showsppts' => ['pgsql', 'tr_sppt'],
        '/showcs' => ['pgsql', 'tr_cs'],
        '/showbudgets' => ['pgsql', 'ms_budget_hd'],
        '/showwos' => ['pgsql', 'tr_wo'],
        '/showspbs' => ['pgsql', 'tr_spb'],
        '/showreceipt' => ['pgsql', 'tr_receipt'],
        '/showbast' => ['pgsql', 'tr_bast'],
        '/showcalr' => ['pgsql', 'tr_calr'],
        '/showissue' => ['pgsql', 'tr_issue'],
        '/showitemreq' => ['pgsql', 'tr_item_req'],
        '/showimbudgets' => ['pgsql', 'tr_imbudget'],
        '/showrfp' => ['pgsql', 'tr_rfp'],
        '/showrfpnonpurch' => ['pgsql', 'tr_rfp_nonpurchase'],
        '/showimbudgetnonpurch' => ['pgsql', 'tr_imbudget_nonpurchase'],
        '/showcalrnonpurch' => ['pgsql', 'tr_calr_nonpurchase'],
        '/showitrecommendation' => ['pgsql5', 'tr_itrecommend'],
        '/showaccessrequest' => ['pgsql5', 'tr_access'],
        '/showticket' => ['pgsql5', 'tr_ticket'],
        '/showoprtekticket' => ['pgsql5', 'tr_ticket'],
        '/showparkingregistration' => ['pgsql5', 'tr_parking_registration'],
        '/viewdaily-parking' => ['pgsql7', 'tr_pkr_daily'],
        '/viewaction-plan' => ['pgsql7', 'tr_action_plan_doc'],
        '/showbookingcar' => ['pgsql5', 'tr_booking_car'],
        '/showvouchertaxi' => ['pgsql5', 'tr_voucher_taxi'],
        '/showtransfervp' => ['pgsql5', 'tr_vpl_transfer'],
        '/showreceivevp' => ['pgsql5', 'tr_vpl_receive'],
        '/showusagevp' => ['pgsql5', 'tr_vpl_usage'],
        '/showsettlementvp' => ['pgsql5', 'tr_vpl_settlement'],
        '/training-list/my' => ['pgsql5', 'tr_lnd_training_registration'],
    ];

    public function summaryJson(Request $request)
    {
        abort_unless($request->ajax(), 404);

        $waiting = $this->getApprovalCollection($request, 'P');

        $threeDaysAgo = now()->subDays(3)->toDateString();

        return response()->json([
            'data' => [
                'waiting' => $waiting->count(),

                'long_waiting' => $waiting
                    ->filter(fn ($row) => !empty($row['docdate'])
                        && substr($row['docdate'], 0, 10) <= $threeDaysAgo
                    )
                    ->count(),

                'approved_today' => $this->handledTodayCount($request, ['A']),

                'handled_today' => $this->handledTodayCount($request, ['A', 'R']),
            ],
        ]);
    }

    /**
     * Approval lines this user actually approved or rejected today (aprv_dateafter is stamped at the moment of the
     * action), so this is "what I did today" - not aprv_datebefore, which is when the line started waiting.
     * Feeds the Approved Today KPI (A) and "Your Progress" (A + R).
     */
    private function handledTodayCount(Request $request, array $statuses): int
    {
        $user = $request->user();

        if (!$user) {
            return 0;
        }

        $aprM = new TrApproval();
        $username = strtolower(trim((string) $user->username));

        return DB::connection($aprM->getConnectionName() ?: config('database.default'))
            ->table($aprM->getTable())
            ->whereRaw(
                "(',' || lower(regexp_replace(coalesce(aprv_username,''), '\s+', '', 'g')) || ',') like ?",
                ['%,'.$username.',%']
            )
            ->whereIn('status', $statuses)
            ->where('aprv_dateafter', '>=', now()->startOfDay())
            ->where('aprv_dateafter', '<', now()->addDay()->startOfDay())
            ->count();
    }

    // Every dashboard's Waiting Approval tab reads this: longest waiting first, rows without a date last.
    // Approval History (and the push sender) keep the collection's newest-first order.
    public function waitingJson(Request $request)
    {
        abort_unless($request->ajax(), 404);

        return response()->json([
            'data' => $this->getApprovalCollection($request, 'P')
                ->sortBy(fn ($r) => (string) (($r['docdate'] ?? '') ?: '9999'))
                ->values(),
        ]);
    }

    public function approveJson(Request $request)
    {
        abort_unless($request->ajax(), 404);

        return response()->json([
            'data' => $this->getApprovalCollection($request, 'A'),
        ]);
    }

    /**
     * The same Waiting Approval list the dashboard shows, for a given user outside an HTTP request
     * (used by the push-notification sender).
     */
    public function waitingForUser(\App\Models\User $user): Collection
    {
        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => $user);

        return $this->getApprovalCollection($request, 'P');
    }

    /**
     * Doctype prefixes (CS, PB, SIK ...) of the documents this user has approval lines for, with the company of the
     * line: all the doctype dropdowns need. Read from the document numbers, so no document list is built.
     */
    public function approvalDoctypes(Request $request, array $statuses = ['P', 'A']): Collection
    {
        $user = $request->user();

        if (!$user) {
            return collect();
        }

        $aprM = new TrApproval();

        $rows = $this->approvalLines(
            $aprM->getConnectionName() ?: config('database.default'),
            $aprM->getTable(),
            strtolower(trim((string) $user->username))
        )
            ->selectRaw("substring(upper(trim(refnbr)) from '^[A-Z]+') as doctype, aprv_cpnyid as cpnyid")
            ->distinct()
            ->whereIn('status', $statuses)
            ->get()
            ->map(fn ($r) => ['doctype' => $r->doctype, 'cpnyid' => $r->cpnyid]);

        foreach ($statuses as $status) {
            $rows = $rows->concat($this->getTenancyApprovals($request, $status)->map(fn ($r) => [
                'doctype' => preg_match('/^[A-Z]+/', (string) $r['docid'], $m) ? $m[0] : null,
                'cpnyid' => $r['cpnyid'],
            ]));
        }

        return $rows->filter(fn ($r) => !empty($r['doctype']))->values();
    }

    /** Changes only when the user's approved lines change: a cache key for numbers taken from Approval History. */
    public function historyFingerprint(Request $request): string
    {
        $username = strtolower(trim((string) $request->user()?->username));
        $aprM = new TrApproval();

        $lines = $this->approvalRowsFor($aprM->getConnectionName() ?: config('database.default'), $aprM->getTable(), $username, 'A')
            ->map(fn ($r) => json_encode($r))
            ->sort()
            ->implode('|');

        $tenancy = $this->getTenancyApprovals($request, 'A')->pluck('docid')->sort()->implode('|');

        return md5($username.'|'.$lines.'|'.$tenancy);
    }

    // The approval lines naming this user (the username column can hold a comma-separated list).
    private function approvalLines(string $conn, string $table, string $username): \Illuminate\Database\Query\Builder
    {
        return DB::connection($conn)
            ->table($table)
            ->whereRaw(
                "(',' || lower(regexp_replace(coalesce(aprv_username,''), '\s+', '', 'g')) || ',') like ?",
                ['%,'.$username.',%']
            )
            ->whereNotNull('aprv_datebefore');
    }

    // A user's approval lines for one status (the cheap first step of building the list).
    private function approvalRowsFor(string $conn, string $table, string $username, string $status): Collection
    {
        return $this->approvalLines($conn, $table, $username)
            ->select('refnbr', 'aprv_datebefore', 'aprv_cpnyid', 'aprv_departementid')
            ->where('status', $status)
            ->get();
    }

    /**
     * The list is expensive (it looks every document up across several big views) and one page load asks for it up
     * to three times (waiting + approved for the counters, then the list), and the push sender asks for every
     * subscribed user every minute. So the finished list is kept for a minute, keyed by a fingerprint of the user's
     * approval lines: approving, rejecting or receiving a document changes those lines and therefore skips the cache
     * at once. ?fresh=1 (manual refresh / pull-to-refresh) always rebuilds.
     */
    private function getApprovalCollection(Request $request, string $status): Collection
    {
        // tr_approval (pgsql2) + the Tenant Support SIK/SIMKB lines in trapproval (mysql5 / db_tenancy)
        return $this->getPgApprovalCollection($request, $status)
            ->concat($this->getTenancyApprovals($request, $status))
            ->sortByDesc(fn ($r) => $r['docdate'] ?? '')
            ->values();
    }

    /**
     * SIK / SIMKB approvals live in the Tenancy schema (connection mysql5, table trapproval), not in tr_approval.
     * Same rules the Tenant Support screens use: a pending step is accesstype=Approve, progressapproval=1,
     * aprvresult=P on an active (status A) line; an approved step is progressapproval=2, aprvresult=A.
     * The username column can hold a comma-separated list, hence FIND_IN_SET.
     *
     * The user's lines are read first, on their own: joining them straight to the document tables is slow, and most
     * users have no line at all. Documents are looked up only for the lines found, and the finished list is kept for
     * a minute under a fingerprint of those lines (same idea as the tr_approval list).
     */
    private function getTenancyApprovals(Request $request, string $status): Collection
    {
        // Tenancy (db_tenancy) approvals are hidden from the Approval Dashboard; set to true to show them again.
        if (!self::SHOW_TENANCY_APPROVALS) {
            return collect();
        }

        $user = $request->user();

        if (!$user) {
            return collect();
        }

        $doctype = strtoupper(trim((string) $request->get('doctype', '')));

        if ($doctype === 'ALL') {
            $doctype = '';
        }

        $username = strtolower(trim((string) $user->username));
        $types = array_keys(self::TENANCY_SOURCES);

        if ($doctype !== '') {
            $types = array_values(array_intersect($types, [$doctype]));
        }

        if (!$types) {
            return collect();
        }

        try {
            $lines = $this->tenancyApprovalLines($username, $types, $status);
        } catch (\Throwable $e) {
            Log::warning('approvalDashboard tenancy lines failed', ['err' => $e->getMessage()]);

            return collect();
        }

        if ($lines->isEmpty()) {
            return collect();
        }

        $key = 'apprten:'.md5($username.'|'.$status.'|'.$doctype.'|'.json_encode($lines));

        if (!$request->boolean('fresh') && ($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        [$built, $complete] = $this->buildTenancyApprovals($lines, $status);

        // a list with a failed lookup is shown once but not kept, so the next request tries again
        if ($complete) {
            Cache::put($key, $built, 60);
        }

        return $built;
    }

    // The tenancy approval lines naming this user for one status (the cheap first step).
    private function tenancyApprovalLines(string $username, array $types, string $status): Collection
    {
        return DB::connection('mysql5')
            ->table('trapproval')
            ->whereIn('doctype', $types)
            ->where('accesstype', 'Approve')
            ->where('status', 'A')
            ->where('progressapproval', $status === 'P' ? 1 : 2)
            ->where('aprvresult', $status === 'P' ? 'P' : 'A')
            ->whereRaw("FIND_IN_SET(?, REPLACE(username, ' ', '')) > 0", [$username])
            ->orderBy('id')
            ->get(['doctype', 'refnbr', 'siteid', 'aprvdatebefore', 'aprvdateafter']);
    }

    /** @return array{0: Collection, 1: bool} the list rows, and false when a document lookup failed */
    private function buildTenancyApprovals(Collection $lines, string $status): array
    {
        $out = collect();
        $complete = true;

        // msdepartment has one row per doctype/site; collapse to one name per department+site
        $deptNames = DB::connection('mysql5')->table('msdepartment')
            ->selectRaw('departmentid, siteid, min(departmentname) as departmentname')
            ->groupBy('departmentid', 'siteid');

        // the database compares these codes ignoring case and trailing spaces, so the PHP match must too
        $docKey = fn ($nbr, $site) => strtoupper(rtrim((string) $nbr)).'|'.strtoupper(rtrim((string) $site));
        $linesByType = $lines->groupBy(fn ($l) => strtoupper(rtrim((string) $l->doctype)));

        foreach (self::TENANCY_SOURCES as $type => [$docTable, $nbrCol, $url, $nameCol, $descCol]) {
            $typeLines = $linesByType->get($type);

            if (!$typeLines) {
                continue;
            }

            try {
                $docs = collect();

                foreach ($typeLines->pluck('refnbr')->unique()->chunk(900) as $chunk) {
                    $docs = $docs->concat(
                        DB::connection('mysql5')
                            ->table("{$docTable} as d")
                            ->leftJoin('mscompany as c', 'c.id', '=', 'd.companyid')
                            ->leftJoin('mstenant as tn', 'tn.tenantid', '=', 'd.tenantid')
                            ->leftJoinSub($deptNames, 'dp', function ($j) {
                                $j->on('dp.departmentid', '=', 'd.departmentid')->on('dp.siteid', '=', 'd.siteid');
                            })
                            ->whereIn("d.{$nbrCol}", $chunk->values()->all())
                            ->select([
                                'd.id', "d.{$nbrCol} as docid", 'd.siteid', 'd.companyid', 'c.companyname', 'd.departmentid', 'dp.departmentname', 'tn.storename',
                                "d.{$nameCol} as requestname", "d.{$descCol} as workdescription", 'd.created_user', 'd.created_datetime',
                            ])
                            ->get()
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('approvalDashboard tenancy fetch failed', ['type' => $type, 'err' => $e->getMessage()]);
                $complete = false;

                continue;
            }

            // documents raised by a tenant account show the tenant's name, not the login
            $userKey = fn ($username) => strtolower(trim((string) $username));
            $tenantUsers = collect();

            try {
                foreach ($docs->pluck('created_user')->filter()->unique()->chunk(900) as $chunk) {
                    $tenantUsers = $tenantUsers->union(
                        DB::connection('mysql5')->table('msusertenant')
                            ->whereIn('username', $chunk->values()->all())
                            ->get(['username', 'name'])
                            ->mapWithKeys(fn ($u) => [$userKey($u->username) => trim((string) $u->name)])
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('approvalDashboard tenant users failed', ['type' => $type, 'err' => $e->getMessage()]);
                $complete = false;
            }

            $docsByKey = $docs->groupBy(fn ($d) => $docKey($d->docid, $d->siteid));

            // SIK waiting for the requester's signed Safety Regulation: shown as its own status
            $safetyWait = collect();
            if ($type === 'SIK' && $status === 'P') {
                try {
                    $safetyWait = DB::connection('mysql5')->table('trsafetyreg')->where('doctype', 'SIK')->where('status', 'P')
                        ->whereIn('refnbr', $docs->pluck('docid')->unique()->values()->all())->get(['refnbr', 'siteid'])
                        ->mapWithKeys(fn ($g) => [$docKey($g->refnbr, $g->siteid) => true]);
                } catch (Throwable $e) {
                    Log::warning('approvalDashboard safety regulation lookup failed', ['err' => $e->getMessage()]);
                }
            }

            foreach ($typeLines as $line) {
                foreach ($docsByKey->get($docKey($line->refnbr, $line->siteid), []) as $r) {
                    $info = trim((string) $r->requestname);
                    $desc = trim(preg_replace('/\s+/', ' ', (string) $r->workdescription));

                    $out->push([
                        'hid' => Hashids::encode($r->id),
                        'docid' => $r->docid,
                        'docdate' => $status === 'P' ? $line->aprvdatebefore : $line->aprvdateafter,
                        'cpnyid' => trim((string) ($r->companyname ?: $r->companyid)),
                        'departementid' => trim((($r->departmentname ?: $r->departmentid).' - '.trim((string) $r->storename)), ' -'),
                        'infohd' => trim($info.($desc !== '' ? ' - '.mb_strimwidth($desc, 0, 120, '…') : ''), ' -'),
                        'created_user' => $r->created_user ?? null,
                        'created_name' => $tenantUsers->has($userKey($r->created_user))
                            ? (trim((string) $r->storename) ?: $tenantUsers->get($userKey($r->created_user)))
                            : null,
                        'url' => $url,
                        'query' => null,
                        'status' => $status,
                        'safety_wait' => $safetyWait->has($docKey($r->docid, $r->siteid)),
                    ] + $this->createdFields($r->created_datetime));
                }
            }
        }

        // one document may match several lines of the same user (e.g. extra approver levels)
        return [$this->attachCreatorNames($out->unique(fn ($r) => $r['docid'])->values()), $complete];
    }

    private function getPgApprovalCollection(Request $request, string $status): Collection
    {
        $user = $request->user();

        if (!$user) {
            return collect();
        }

        $aprM = new TrApproval();
        $username = strtolower(trim((string) $user->username));
        $rows = $this->approvalRowsFor($aprM->getConnectionName() ?: config('database.default'), $aprM->getTable(), $username, $status);

        if ($rows->isEmpty()) {
            return collect();
        }

        $doctype = strtoupper(trim((string) $request->get('doctype', '')));
        $key = 'apprcol:'.md5($username.'|'.$status.'|'.$doctype.'|'.json_encode($rows));

        // a forced refresh rebuilds, and the rebuilt list is stored for whatever asks next (e.g. the counters)
        if ($request->boolean('fresh')) {
            $built = $this->buildApprovalCollection($request, $status, $rows);
            Cache::put($key, $built, 60);

            return $built;
        }

        return Cache::remember($key, 60, fn () => $this->buildApprovalCollection($request, $status, $rows));
    }

    private function buildApprovalCollection(Request $request, string $status, ?Collection $approvalRows = null): Collection
    {
        $user = $request->user();

        if (!$user) {
            return collect();
        }

        $doctype = strtoupper(
            trim((string) $request->get('doctype', ''))
        );

        $doctype = $doctype === 'ALL'
            ? ''
            : $doctype;

        $trxM = new Viewtrxall();
        $appM = new ViewJobApply();
        $aprM = new TrApproval();
        $purchM = new ViewtrPurch();
        $dasM = new ViewDasAll();

        $trxConn = $trxM->getConnectionName() ?: config('database.default');
        $appConn = $appM->getConnectionName() ?: config('database.default');
        $aprConn = $aprM->getConnectionName() ?: config('database.default');
        $purchConn = $purchM->getConnectionName() ?: config('database.default');
        $dasConn = $dasM->getConnectionName() ?: config('database.default');

        $tblTrx = $trxM->getTable();
        $tblApp = $appM->getTable();
        $tblApr = $aprM->getTable();
        $tblPurch = $purchM->getTable();
        $tblDas = $dasM->getTable();

        $username = strtolower(
            trim((string) $user->username)
        );

        $approvalRows ??= $this->approvalRowsFor($aprConn, $tblApr, $username, $status);

        if ($approvalRows->isEmpty()) {
            return collect();
        }

        // Individual company/department codes aren't reliable enough to
        // disambiguate a duplicated refnbr: some approval lines are stamped
        // with the approver's own company/department rather than the
        // document's (e.g. BCR/IS), so an exact match would wrongly hide
        // legitimate approvals. Group Company ID (ms_company.group_cpny_id)
        // is stable across those cases and is still enough to tell apart
        // documents from genuinely different companies (e.g. PRF numbering
        // colliding between a JKT-group and an SBY-group company).
        $groupMap = DB::connection((new MsCompany())->getConnectionName() ?: config('database.default'))
            ->table((new MsCompany())->getTable())
            ->select('cpny_id', 'group_cpny_id')
            ->get()
            ->reduce(function ($map, $r) {
                $cpnyid = strtoupper(trim($r->cpny_id));
                $map[$cpnyid] = strtoupper(trim((string) $r->group_cpny_id)) ?: $cpnyid;

                return $map;
            }, []);

        $resolveGroup = function ($cpnyid) use ($groupMap) {
            $cpnyid = strtoupper(trim((string) $cpnyid));

            return $groupMap[$cpnyid] ?? $cpnyid;
        };

        // A refnbr is only unique within a company group — the same refnbr
        // can legitimately belong to two different documents from two
        // different company groups (e.g. PRF numbering). Key approvals by
        // refnbr+group so we resolve to the correct document.
        $approvalMap = $approvalRows
            ->groupBy(function ($r) use ($resolveGroup) {
                return strtoupper(trim($r->refnbr)).'|'.$resolveGroup($r->aprv_cpnyid);
            })
            ->map(function ($rows) {
                $latest = collect($rows)
                    ->sortByDesc(fn ($r) => $r->aprv_datebefore)
                    ->first();

                return [
                    'refnbr' => strtoupper(trim($latest->refnbr)),
                    'aprv_datebefore' => $latest->aprv_datebefore,
                    // company|department of every approval line, used to break ties when one
                    // docid still resolves to several documents inside the same group
                    'lines' => collect($rows)
                        ->map(fn ($r) => strtoupper(trim((string) $r->aprv_cpnyid)).'|'.strtoupper(trim((string) $r->aprv_departementid)))
                        ->unique()
                        ->values()
                        ->all(),
                ];
            });

        $docids = $approvalMap
            ->pluck('refnbr')
            ->unique()
            ->values();

        if ($doctype !== '') {
            $docids = $docids
                ->filter(function ($docid) use ($doctype) {
                    if (!preg_match('/^[A-Z]+/', $docid, $m)) {
                        return false;
                    }

                    return $m[0] === $doctype;
                })
                ->values();
        }

        if ($docids->isEmpty()) {
            return collect();
        }

        $selectCols = [
            'id',
            'cpnyid',
            'departementid',
            'infohd',
            'url',
            'docid',
            'created_user',
        ];

        $fetch = function (
            string $conn,
            string $table
        ) use (
            $docids,
            $selectCols
        ) {
            $out = collect();

            foreach ($docids->chunk(1200) as $chunk) {
                $rows = DB::connection($conn)
                    ->table($table)
                    ->whereIn('docid', $chunk->all())
                    ->select($selectCols)
                    ->get();

                $out = $out->concat($rows);
            }

            return $out;
        };

        $t0 = microtime(true);

        $data = collect()
            ->concat($fetch($trxConn, $tblTrx))
            ->concat($fetch($appConn, $tblApp));

        try {
            $data = $data->concat(
                $fetch($purchConn, $tblPurch)
            );
        } catch (\Throwable $e) {
            Log::warning('approvalJson purchasing failed', [
                'err' => $e->getMessage(),
            ]);
        }

        try {
            $data = $data->concat(
                $fetch($dasConn, $tblDas)
            );
        } catch (\Throwable $e) {
            Log::warning('approvalJson das failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // BCR (Booking Car) — may not exist in v_all_das; fetch directly
        try {
            $bcrDocids = $docids->filter(fn ($id) => str_starts_with($id, 'BCR'))->values();
            if ($bcrDocids->isNotEmpty()) {
                $bcrM = new TrBookingCar();
                $bcrConn = $bcrM->getConnectionName() ?: config('database.default');
                $bcrTable = $bcrM->getTable();
                $bcrRows = collect();
                foreach ($bcrDocids->chunk(1200) as $chunk) {
                    $bcrRows = $bcrRows->concat(
                        DB::connection($bcrConn)
                            ->table($bcrTable)
                            ->whereIn('docid', $chunk->all())
                            ->select(
                                'id',
                                'booking_date as docdate',
                                'cpny_id_site as cpnyid',
                                'department_id as departementid',
                                'purpose_descr as infohd',
                                'docid',
                                'created_by as created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showbookingcar']))
                    );
                }
                $data = $data->concat($bcrRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson BCR fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // VCR (Voucher Taxi) — may not exist in v_all_das; fetch directly
        try {
            $vcrDocids = $docids->filter(fn ($id) => str_starts_with($id, 'VCR'))->values();
            if ($vcrDocids->isNotEmpty()) {
                $vcrM = new TrVoucherTaxi();
                $vcrConn = $vcrM->getConnectionName() ?: config('database.default');
                $vcrTable = $vcrM->getTable();
                $vcrRows = collect();
                foreach ($vcrDocids->chunk(1200) as $chunk) {
                    $vcrRows = $vcrRows->concat(
                        DB::connection($vcrConn)
                            ->table($vcrTable)
                            ->whereIn('docid', $chunk->all())
                            ->select(
                                'id',
                                'voucher_date as docdate',
                                'cpny_id as cpnyid',
                                'department_id as departementid',
                                'purpose_descr as infohd',
                                'docid',
                                'created_by as created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showvouchertaxi']))
                    );
                }
                $data = $data->concat($vcrRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson VCR fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // CS (Comparison Sheet) — may not exist in views with correct url; fetch directly
        try {
            $csDocidsToFetch = $docids->filter(fn ($id) => str_starts_with($id, 'CS'))->values();
            if ($csDocidsToFetch->isNotEmpty()) {
                $csFetchM = new TrCS();
                $csFetchConn = $csFetchM->getConnectionName() ?: config('database.default');
                $csFetchTable = $csFetchM->getTable();
                $csFetchRows = collect();
                foreach ($csDocidsToFetch->chunk(1200) as $chunk) {
                    $csFetchRows = $csFetchRows->concat(
                        DB::connection($csFetchConn)
                            ->table($csFetchTable)
                            ->whereIn('csid', $chunk->all())
                            ->whereNull('deleted_at')
                            ->select('id', 'csdate as docdate', 'cpny_id as cpnyid', 'department_id as departementid', 'keperluan as infohd', 'csid as docid', 'created_by as created_user')
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showcs']))
                    );
                }
                $data = $data->concat($csFetchRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson CS fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // VPT (Voucher Product Transfer) — not in v_all_das/v_all_trx; fetch directly
        try {
            $vptDocids = $docids->filter(fn ($id) => str_starts_with($id, 'VPT'))->values();
            if ($vptDocids->isNotEmpty()) {
                $vptM = new TrxVplTransfer();
                $vptConn = $vptM->getConnectionName() ?: config('database.default');
                $vptTable = $vptM->getTable();
                $vptRows = collect();
                foreach ($vptDocids->chunk(1200) as $chunk) {
                    $vptRows = $vptRows->concat(
                        DB::connection($vptConn)
                            ->table($vptTable)
                            ->whereIn('transfer_id', $chunk->all())
                            ->select(
                                'id',
                                'transfer_date as docdate',
                                'cpnyid',
                                'department as departementid',
                                'transfer_remark as infohd',
                                'transfer_id as docid',
                                'created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showtransfervp']))
                    );
                }
                $data = $data->concat($vptRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson VPT fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // VPR (Voucher Product Receive) — not in v_all_das/v_all_trx; fetch directly
        try {
            $vprDocids = $docids->filter(fn ($id) => str_starts_with($id, 'VPR'))->values();
            if ($vprDocids->isNotEmpty()) {
                $vprM = new TrxVplReceive();
                $vprConn = $vprM->getConnectionName() ?: config('database.default');
                $vprTable = $vprM->getTable();
                $vprRows = collect();
                foreach ($vprDocids->chunk(1200) as $chunk) {
                    $vprRows = $vprRows->concat(
                        DB::connection($vprConn)
                            ->table($vprTable)
                            ->whereIn('receive_id', $chunk->all())
                            ->select(
                                'id',
                                'receive_date as docdate',
                                'cpnyid',
                                'department as departementid',
                                'receive_remark as infohd',
                                'receive_id as docid',
                                'created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showreceivevp']))
                    );
                }
                $data = $data->concat($vprRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson VPR fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // VPU (Voucher Product Usage) — not in v_all_das/v_all_trx; fetch directly
        try {
            $vpuDocids = $docids->filter(fn ($id) => str_starts_with($id, 'VPU'))->values();
            if ($vpuDocids->isNotEmpty()) {
                $vpuM = new TrxVplUsage();
                $vpuConn = $vpuM->getConnectionName() ?: config('database.default');
                $vpuTable = $vpuM->getTable();
                $vpuRows = collect();
                foreach ($vpuDocids->chunk(1200) as $chunk) {
                    $vpuRows = $vpuRows->concat(
                        DB::connection($vpuConn)
                            ->table($vpuTable)
                            ->whereIn('usage_id', $chunk->all())
                            ->select(
                                'id',
                                'usage_date as docdate',
                                'cpnyid',
                                'department as departementid',
                                'usage_remark as infohd',
                                'usage_id as docid',
                                'created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showusagevp']))
                    );
                }
                $data = $data->concat($vpuRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson VPU fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // VPS (Voucher Product Settlement) — not in v_all_das/v_all_trx; fetch directly
        try {
            $vpsDocids = $docids->filter(fn ($id) => str_starts_with($id, 'VPS'))->values();
            if ($vpsDocids->isNotEmpty()) {
                $vpsM = new TrxVplSettlement();
                $vpsConn = $vpsM->getConnectionName() ?: config('database.default');
                $vpsTable = $vpsM->getTable();
                $vpsRows = collect();
                foreach ($vpsDocids->chunk(1200) as $chunk) {
                    $vpsRows = $vpsRows->concat(
                        DB::connection($vpsConn)
                            ->table($vpsTable)
                            ->whereIn('settlement_id', $chunk->all())
                            ->select(
                                'id',
                                'settlement_date as docdate',
                                'cpnyid',
                                'department as departementid',
                                'settlement_remark as infohd',
                                'settlement_id as docid',
                                'created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showsettlementvp']))
                    );
                }
                $data = $data->concat($vpsRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson VPS fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // TRN (Training Registration) — not in v_all_das/v_all_trx; fetch directly
        try {
            $trnDocids = $docids->filter(fn ($id) => str_starts_with($id, 'TRN'))->values();
            if ($trnDocids->isNotEmpty()) {
                $trnM = new TrLndTrainingRegistration();
                $trnConn = $trnM->getConnectionName() ?: config('database.default');
                $trnTable = $trnM->getTable();
                $trnRows = collect();
                foreach ($trnDocids->chunk(1200) as $chunk) {
                    $trnRows = $trnRows->concat(
                        DB::connection($trnConn)
                            ->table("{$trnTable} as tr")
                            ->leftJoin('ms_lnd_training as evt', 'evt.training_id', '=', 'tr.training_id')
                            ->whereIn('tr.training_regist_id', $chunk->all())
                            ->whereNull('tr.deleted_at')
                            ->select(
                                'tr.id',
                                'tr.training_regist_date as docdate',
                                'tr.cpny_id as cpnyid',
                                'tr.department_id as departementid',
                                DB::raw("coalesce(evt.training_name, 'Training') || ' - ' || tr.user_registration as infohd"),
                                'tr.training_regist_id as docid',
                                'tr.created_by as created_user'
                            )
                            ->get()
                            ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/training-list/my']))
                    );
                }
                $data = $data->concat($trnRows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson TRN fetch failed', [
                'err' => $e->getMessage(),
            ]);
        }

        // DPKR (Daily Parking, Operation Non Teknik) — not in the shared views; fetch directly
        try {
            $dpkrDocids = $docids->filter(fn ($id) => str_starts_with($id, 'DPKR'))->values();
            foreach ($dpkrDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql7')->table('tr_pkr_daily')
                    ->whereIn('doc_no', $chunk->all())
                    ->select('id', 'report_date as docdate', 'cpny_id as cpnyid', 'department_id as departementid', 'doc_no as docid', 'created_by as created_user',
                        DB::raw("'Daily Parking ' || department_id || ' ' || report_date as infohd"))
                    ->get()
                    ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/viewdaily-parking']));
                $data = $data->concat($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson DPKR fetch failed', ['err' => $e->getMessage()]);
        }

        // DHK (Daily Housekeeping, Operation Non Teknik): same as DPKR
        try {
            $dhkDocids = $docids->filter(fn ($id) => str_starts_with($id, 'DHK'))->values();
            foreach ($dhkDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql7')->table('tr_hk_daily')
                    ->whereIn('doc_no', $chunk->all())
                    ->select('id', 'report_date as docdate', 'cpny_id as cpnyid', 'department_id as departementid', 'doc_no as docid', 'created_by as created_user',
                        DB::raw("'Daily Housekeeping ' || department_id || ' ' || report_date as infohd"))
                    ->get()
                    ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/viewdaily-housekeeping']));
                $data = $data->concat($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson DHK fetch failed', ['err' => $e->getMessage()]);
        }

        // ACT (Action Plan Done document, Operation Non Teknik): same as DPKR; the info line is the activity
        try {
            $apDocids = $docids->filter(fn ($id) => str_starts_with($id, 'ACT'))->values();
            foreach ($apDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql7')->table('tr_action_plan_doc as d')->leftJoin('tr_action_plan as p', 'p.id', '=', 'd.plan_id')
                    ->whereIn('d.doc_no', $chunk->all())
                    ->select('d.id', 'd.done_date as docdate', 'd.cpny_id as cpnyid', 'd.department_id as departementid', 'd.doc_no as docid', 'd.created_by as created_user',
                        DB::raw("d.doc_no || ' - Action Plan ' || d.department_id || ' - ' || coalesce(p.name, '') as infohd"))
                    ->get()
                    ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/viewaction-plan']));
                $data = $data->concat($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson ACT fetch failed', ['err' => $e->getMessage()]);
        }

        // DSC (Daily Security, Operation Non Teknik): same as DPKR
        try {
            $dscDocids = $docids->filter(fn ($id) => str_starts_with($id, 'DSC'))->values();
            foreach ($dscDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql7')->table('tr_sc_daily')
                    ->whereIn('doc_no', $chunk->all())
                    ->select('id', 'report_date as docdate', 'cpny_id as cpnyid', 'department_id as departementid', 'doc_no as docid', 'created_by as created_user',
                        DB::raw("'Daily Security ' || department_id || ' ' || report_date as infohd"))
                    ->get()
                    ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/viewdaily-security']));
                $data = $data->concat($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson DSC fetch failed', ['err' => $e->getMessage()]);
        }

        // TIR (Incident Report Log, Operation Non Teknik): same as DPKR, document table in db_opsys
        try {
            $tirDocids = $docids->filter(fn ($id) => str_starts_with($id, 'TIR'))->values();
            foreach ($tirDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql7')->table('tr_incident_report')
                    ->whereIn('incident_id', $chunk->all())
                    ->whereNull('deleted_at')
                    ->select('id', 'incident_date as docdate', 'cpny_id as cpnyid', 'department_opr_id as departementid', 'incident_id as docid', 'created_by as created_user',
                        DB::raw("'Incident Report ' || department_opr_id || ' - ' || coalesce(incident_place, '') as infohd"))
                    ->get()
                    ->map(fn ($r) => (object) array_merge((array) $r, ['url' => '/showcreateincidentreport']));
                $data = $data->concat($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson TIR fetch failed', ['err' => $e->getMessage()]);
        }

        // Planning headers live in pgsql5 and are not guaranteed to be in the shared views.
        try {
            $planningDocids = $docids->filter(fn ($id) => preg_match('/^PLN[0-9]+$/', $id))->values();
            if ($planningDocids->isNotEmpty()) {
                $headers = DB::connection('pgsql5')->table('ms_hr_targetappraisal_hdr')
                    ->whereIn('template_id', $planningDocids)->where('status', $status === 'P' ? 'P' : 'C')
                    ->get(['id', 'template_id', 'periode', 'created_user']);
                foreach ($headers as $header) {
                    $line = $approvalRows->first(fn ($r) => strtoupper(trim((string) $r->refnbr)) === strtoupper(trim((string) $header->template_id)));
                    if (!$line) continue;
                    $data->push((object) ['id' => $header->id, 'docid' => $header->template_id,
                        'cpnyid' => $line->aprv_cpnyid, 'departementid' => $line->aprv_departementid,
                        'infohd' => 'Performance Planning '.$header->periode, 'created_user' => $header->created_user,
                        'url' => '/showplanning']);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson planning fetch failed', ['err' => $e->getMessage()]);
        }

        try {
            $monitoringIds = $docids->filter(fn ($id) => preg_match('/^MNR[0-9]+$/', $id))->values();
            if ($monitoringIds->isNotEmpty()) {
                $storedIds = $monitoringIds->merge($monitoringIds->map(fn ($id) => substr($id, 3)))->unique();
                $headers = DB::connection('pgsql5')->table('tr_hr_appraisal')->whereIn('docid', $storedIds)->where('status_monitoring', $status === 'P' ? 'P' : 'C')->get(['id', 'docid', 'periode', 'created_user']);
                foreach ($headers as $header) {
                    $reference = \App\Services\PerformanceDocument::monitoring($header->docid);
                    $line = $approvalRows->first(fn ($r) => strtoupper(trim((string) $r->refnbr)) === strtoupper(trim($reference)));
                    if ($line) $data->push((object) ['id' => $header->id, 'docid' => $reference, 'cpnyid' => $line->aprv_cpnyid, 'departementid' => $line->aprv_departementid, 'infohd' => 'Performance Monitoring '.$header->periode, 'created_user' => $header->created_user, 'url' => '/showmonitoring']);
                }
            }
        } catch (\Throwable $e) { Log::warning('approvalJson monitoring fetch failed', ['err' => $e->getMessage()]); }

        try {
            $yearEndIds = $docids->filter(fn ($id) => preg_match('/^YER[0-9]+$/', $id))->values();
            if ($yearEndIds->isNotEmpty()) {
                $storedIds = $yearEndIds->merge($yearEndIds->map(fn ($id) => substr($id, 3)))->merge($yearEndIds->map(fn ($id) => 'MNR'.substr($id, 3)))->unique();
                $headers = DB::connection('pgsql5')->table('tr_hr_appraisal')->whereIn('docid', $storedIds)->where('status_yearendreview', $status === 'P' ? 'P' : 'C')->get(['id', 'docid', 'periode', 'created_user']);
                foreach ($headers as $header) {
                    $reference = \App\Services\PerformanceDocument::yearEnd($header->docid);
                    $line = $approvalRows->first(fn ($r) => strtoupper(trim((string) $r->refnbr)) === strtoupper(trim($reference)));
                    if ($line) $data->push((object) ['id' => $header->id, 'docid' => $reference, 'cpnyid' => $line->aprv_cpnyid, 'departementid' => $line->aprv_departementid, 'infohd' => 'Year-End Review '.$header->periode, 'created_user' => $header->created_user, 'url' => '/showyearend']);
                }
            }
        } catch (\Throwable $e) { Log::warning('approvalJson year-end fetch failed', ['err' => $e->getMessage()]); }

        try {
            $externalDocids = $docids->filter(fn ($id) => str_starts_with($id, 'TRF'))->values();
            foreach ($externalDocids->chunk(1200) as $chunk) {
                $rows = DB::connection('pgsql5')->table('tr_lnd_ext_training_registration')
                    ->whereIn('training_ext_id', $chunk->all())->whereNull('deleted_at')
                    ->select('id', 'training_ext_request_date as docdate', 'cpny_id as cpnyid',
                        'department_id as departementid', 'training_ext_topic as infohd',
                        'training_ext_id as docid', 'created_by as created_user')->get();
                $data = $data->concat($rows->map(fn ($row) => (object) array_merge((array) $row, ['url' => '/training-external/approval'])));
            }
        } catch (\Throwable $e) {
            Log::warning('approvalJson TRF fetch failed', ['err' => $e->getMessage()]);
        }

        $data = $data
            ->map(function ($r) use ($approvalMap, $status, $resolveGroup) {
                $docidKey = strtoupper(
                    trim($r->docid)
                );

                // Match on docid+company-group, not docid alone — a refnbr
                // can be shared by two different documents from two
                // different company groups (e.g. PRF numbering), so
                // docid-only matching could resolve to the wrong document.
                $compositeKey = $docidKey.'|'.$resolveGroup($r->cpnyid);

                $approval = $approvalMap->get($compositeKey);

                if (!$approval) {
                    return null;
                }

                // Eng Ticket (TOK) shares tr_ticket with the IT ticket module in
                // the v_all_trx view, which still points its url at the IT
                // module's /ticket route — override it to the Eng module's own.
                $url = str_starts_with($docidKey, 'TOK')
                    ? '/showoprtekticket'
                    : $r->url;

                // TRN's /training-list/my/{hid} route defaults to looking this
                // eid up among the registrant's own rows, which won't contain
                // an approver's pending item — ?tab=approvals tells the page
                // it needs to also check pendingApprovals() (merged into the
                // Registration List tab) to find and open this row instead.
                $query = str_starts_with($docidKey, 'TRN') ? '?tab=approvals' : null;

                return [
                    '_id' => $r->id,
                    'hid' => Hashids::encode($r->id),
                    'docid' => $r->docid,
                    'docdate' => $approval['aprv_datebefore'] ?? null,
                    'cpnyid' => $r->cpnyid,
                    'departementid' => $r->departementid,
                    'infohd' => $r->infohd,
                    'created_user' => $r->created_user ?? null,
                    'url' => $url,
                    'query' => $query,
                    'status' => $status,
                    // 2 = approval line's company+department match this document, 1 = company only, 0 = neither
                    '_rank' => in_array(strtoupper(trim((string) $r->cpnyid)).'|'.strtoupper(trim((string) $r->departementid)), $approval['lines'] ?? [], true)
                        ? 2
                        : (collect($approval['lines'] ?? [])->contains(fn ($l) => str_starts_with($l, strtoupper(trim((string) $r->cpnyid)).'|')) ? 1 : 0),
                ];
            })
            ->filter()
            // Same docid can exist for different applicants/documents within one group (e.g. JAP): put the
            // document that matches the approval line's company/department first so unique() keeps it.
            ->sortByDesc('_rank')
            // De-duplicate: the group match above already resolved which
            // document this approval belongs to, so any rows still sharing
            // a docid here are the same document surfacing from more than
            // one source view (e.g. CS/BCR/VCR also exist in v_all_das,
            // sometimes with a slightly different company code within the
            // same group) — keep one.
            ->unique(fn ($r) => strtoupper(trim($r['docid'])))
            ->map(function ($r) {
                unset($r['_rank']);

                return $r;
            })
            ->sortByDesc(fn ($r) => $r['docdate'] ?? '')
            ->values();

        $data = $this->attachCreatorNames($this->attachIMBudgetInfo($this->attachCreatedAt($data)));
        $data = $this->attachBudgetPurpose($data, $purchConn);

        if ($status === 'P') {
            $data = $this->attachWaitingApprovers($data, $aprConn, $tblApr, $resolveGroup);
        }

        Log::info('approvalDashboard', [
            'user' => $user->username,
            'status' => $status,
            'doctype' => $doctype ?: 'ALL',
            'rows' => $data->count(),
            'ms' => (int) ((microtime(true) - $t0) * 1000),
        ]);

        return $data;
    }

    /** Budget documents (BD) have no purpose text of their own: "Budget Department <budget's department> <perpost>". */
    private function attachBudgetPurpose(Collection $data, string $conn): Collection
    {
        $key = fn ($docid) => strtoupper(trim((string) $docid));
        $docids = $data->pluck('docid')->filter(fn ($id) => preg_match('/^BD\d/', $key($id)))->values();

        if ($docids->isEmpty()) {
            return $data;
        }

        try {
            $budgets = collect();

            foreach ($docids->chunk(1000) as $chunk) {
                $budgets = $budgets->concat(
                    DB::connection($conn)
                        ->table('ms_budget_hd')
                        ->whereIn('budget_id', $chunk->values()->all())
                        ->whereNull('deleted_at')
                        ->get(['budget_id', 'department_fin_id', 'perpost'])
                );
            }
        } catch (\Throwable $e) {
            Log::warning('approvalDashboard budget purpose failed', ['err' => $e->getMessage()]);

            return $data;
        }

        $budgets = $budgets->keyBy(fn ($b) => $key($b->budget_id));

        return $data->map(function ($r) use ($budgets, $key) {
            if ($budget = $budgets->get($key($r['docid']))) {
                $r['infohd'] = implode(' ', array_filter(['Budget Department', trim((string) $budget->department_fin_id), trim((string) $budget->perpost)]));
            }

            return $r;
        });
    }

    /** Adds `created_at` / `created_label` from each document's own table, and drops the temporary `_id`. */
    private function attachCreatedAt(Collection $data): Collection
    {
        $found = [];

        foreach ($data->groupBy('url') as $url => $rows) {
            if (!isset(self::CREATED_SOURCES[$url])) {
                continue;
            }

            [$conn, $table] = self::CREATED_SOURCES[$url];

            try {
                foreach ($rows->pluck('_id')->unique()->chunk(1000) as $chunk) {
                    $docs = DB::connection($conn)->table($table)->whereIn('id', $chunk->values()->all())->get(['id', 'created_at']);

                    foreach ($docs as $doc) {
                        $found[$url][$doc->id] = $doc->created_at;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('approvalDashboard created at failed', ['table' => $table, 'err' => $e->getMessage()]);
            }
        }

        return $data->map(function ($r) use ($found) {
            $createdAt = $found[$r['url']][$r['_id']] ?? null;
            unset($r['_id']);

            return $r + $this->createdFields($createdAt);
        });
    }

    /** `created_at` sorts as text, `created_label` is what the list shows. */
    private function createdFields($value): array
    {
        $at = substr((string) $value, 0, 16);

        return [
            'created_at' => $at ?: null,
            'created_label' => $at ? Carbon::parse($at)->format('d M Y H:i') : null,
        ];
    }

    /** Adds `created_name` (unless already set): the full name of the document's creator, or the username when there is no such portal user. */
    private function attachCreatorNames(Collection $data): Collection
    {
        $key = fn ($username) => strtolower(trim((string) $username));
        $usernames = $data->pluck('created_user')->map($key)->filter()->unique()->values();
        $names = collect();

        try {
            foreach ($usernames->chunk(1000) as $chunk) {
                $names = $names->union(
                    \App\Models\User::query()
                        ->whereIn(DB::raw('lower(username)'), $chunk->values()->all())
                        ->get(['username', 'name'])
                        ->mapWithKeys(fn ($u) => [$key($u->username) => $u->name])
                );
            }
        } catch (\Throwable $e) {
            Log::warning('approvalDashboard creator names failed', ['err' => $e->getMessage()]);
        }

        return $data->map(function ($r) use ($names, $key) {
            $r['created_name'] = ($r['created_name'] ?? null)
                ?: ($names->get($key($r['created_user'] ?? '')) ?: trim((string) ($r['created_user'] ?? '')));

            return $r;
        });
    }

    /**
     * Adds `waiting_for` to each pending document: the approver name(s) on the
     * line(s) currently holding it (status P and already activated via aprv_datebefore). Same refnbr+company-group
     * matching as the main list, since a refnbr can repeat across company groups.
     */
    private function attachWaitingApprovers(Collection $data, string $conn, string $table, \Closure $resolveGroup): Collection
    {
        if ($data->isEmpty()) {
            return $data;
        }

        $docids = $data->pluck('docid')->map(fn ($d) => strtoupper(trim($d)))->unique()->values()->all();

        try {
            $lines = DB::connection($conn)
                ->table($table)
                ->select('refnbr', 'aprv_cpnyid', 'aprv_username', 'aprv_name', 'aprv_leveling')
                ->whereIn(DB::raw('upper(trim(refnbr))'), $docids)
                ->where('status', 'P')
                ->whereNotNull('aprv_datebefore')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('attachWaitingApprovers failed', ['err' => $e->getMessage()]);

            return $data;
        }

        $me = strtolower(trim((string) auth()->user()?->username));

        $approversByKey = $lines
            ->groupBy(fn ($r) => strtoupper(trim($r->refnbr)).'|'.$resolveGroup($r->aprv_cpnyid))
            ->map(function ($rows) use ($me) {
                $out = [];

                foreach (collect($rows)->sortBy(fn ($r) => (float) $r->aprv_leveling) as $r) {
                    $users = array_values(array_filter(array_map(fn ($u) => strtolower(trim($u)), explode(',', (string) $r->aprv_username))));
                    $names = array_values(array_filter(array_map('trim', explode(',', (string) $r->aprv_name))));

                    if (!$names) {
                        $names = $users;
                    }

                    // username/name lists only pair up reliably when they have the same length
                    $paired = count($users) === count($names);

                    foreach ($names as $i => $name) {
                        $key = mb_strtolower($name);
                        $isMe = $paired && (($users[$i] ?? '') === $me);

                        if (isset($out[$key])) {
                            $out[$key]['me'] = $out[$key]['me'] || $isMe;
                        } else {
                            $out[$key] = ['name' => $name, 'me' => $isMe];
                        }
                    }
                }

                return array_values($out);
            });

        return $data->map(function ($r) use ($approversByKey, $resolveGroup) {
            $key = strtoupper(trim($r['docid'])).'|'.$resolveGroup($r['cpnyid']);
            $list = $approversByKey->get($key) ?: [];
            $r['waiting_approvers'] = $list;
            $r['waiting_for'] = $list ? implode(', ', array_column($list, 'name')) : null;

            return $r;
        });
    }

    /**
     * IM Budget can gate CS, RP (RFP Purchase), RFP/RCA (RFP Non-Purchase),
     * and KO (Kontrak) documents. CS/RP/RFP/RCA carry flag_imbudget /
     * imbudgetid / status_imbudget on their own header; KO has none of its
     * own — it inherits the status from the CS it was generated from
     * (tr_kontrak.csid), so that one needs a join instead of a direct read.
     */
    private function attachIMBudgetInfo(Collection $data): Collection
    {
        $directSources = [
            'CS' => [new TrCS(), 'csid'],
            'RP' => [new TrRfp(), 'rfp_id'],
            'RFP' => [new TrRfpNonPurch(), 'rfpnonpurchaseid'],
            'RCA' => [new TrRfpNonPurch(), 'rfpnonpurchaseid'],
        ];

        $imBudgetByDocid = collect();

        foreach ($directSources as $prefix => [$model, $keyColumn]) {
            $docids = $data
                ->filter(fn ($r) => str_starts_with(strtoupper($r['docid'] ?? ''), $prefix))
                ->pluck('docid')
                ->values();

            if ($docids->isEmpty()) {
                continue;
            }

            DB::connection($model->getConnectionName() ?: config('database.default'))
                ->table($model->getTable())
                ->whereIn($keyColumn, $docids->all())
                ->select("{$keyColumn} as docid", 'flag_imbudget', 'imbudgetid', 'status_imbudget')
                ->get()
                ->each(fn ($r) => $imBudgetByDocid->put(strtoupper(trim($r->docid)), $r));
        }

        $koDocids = $data
            ->filter(fn ($r) => str_starts_with(strtoupper($r['docid'] ?? ''), 'KO'))
            ->pluck('docid')
            ->values();

        if ($koDocids->isNotEmpty()) {
            $kM = new TrKontrak();

            $kontrakToCs = DB::connection($kM->getConnectionName() ?: config('database.default'))
                ->table($kM->getTable())
                ->whereIn('kontrakid', $koDocids->all())
                ->select('kontrakid', 'csid')
                ->get()
                ->keyBy(fn ($r) => strtoupper(trim($r->kontrakid)));

            $csIds = $kontrakToCs->pluck('csid')->filter()->unique()->values();

            if ($csIds->isNotEmpty()) {
                $csM = new TrCS();

                $csImBudget = DB::connection($csM->getConnectionName() ?: config('database.default'))
                    ->table($csM->getTable())
                    ->whereIn('csid', $csIds->all())
                    ->select('csid', 'flag_imbudget', 'imbudgetid', 'status_imbudget')
                    ->get()
                    ->keyBy(fn ($r) => strtoupper(trim($r->csid)));

                foreach ($kontrakToCs as $kontrakKey => $kontrak) {
                    $cs = $csImBudget->get(strtoupper(trim($kontrak->csid ?? '')));

                    if ($cs) {
                        $imBudgetByDocid->put($kontrakKey, $cs);
                    }
                }
            }
        }

        if ($imBudgetByDocid->isEmpty()) {
            return $data;
        }

        return $data->map(function ($r) use ($imBudgetByDocid) {
            $src = $imBudgetByDocid->get(strtoupper(trim($r['docid'] ?? '')));
            $r['flag_imbudget'] = $src?->flag_imbudget ?? null;
            $r['imbudgetid'] = $src?->imbudgetid ?? null;
            $r['status_imbudget'] = $src?->status_imbudget ?? null;

            return $r;
        })->values();
    }
}
