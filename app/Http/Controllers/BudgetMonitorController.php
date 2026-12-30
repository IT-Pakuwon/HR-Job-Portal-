<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\MsActivity;
use App\Models\MsCoa;
use App\Models\BudgetDetail; // ms_budget
use App\Models\TrBudget;     // tr_budget
use App\Models\SysUserRole;  // pgsql2.sys_user_role
use App\Models\User;         // pgsql2.ms_user
use App\Models\MsDepartment; // pgsql2.ms_department
use App\Models\TrCS;
use App\Models\TrSPB;
use App\Models\TrIssue;
use App\Models\TrSPPB;
use App\Models\TrPO;
use App\Models\TrReceipt;
use App\Models\TrIMBudget;
use App\Models\TrWO;
use App\Models\TrRfp;
use App\Models\TrRfpNonPurch;
use App\Models\TrCalr;
use App\Models\TrCalrNonPurch;
use Vinkla\Hashids\Facades\Hashids;

class BudgetMonitorController extends Controller
{
    private function csvToArray($val): array
    {
        if ($val === null) return [];
        $s = trim((string) $val);
        if ($s === '') return [];
        return collect(explode(',', $s))
            ->map(fn($x) => strtoupper(trim($x)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function hasRole(string $username, string $roleId): bool
    {
        return SysUserRole::query()
            ->where('username', $username)
            ->where('role_id', $roleId)
            ->where(function ($q) {
                // kalau kolom status tidak selalu ada / tidak dipakai, ini tetap aman
                $q->whereNull('status')->orWhere('status', 'A');
            })
            ->exists();
    }

    /**
     * Return policy akses budget monitor
     * - costctrl: bebas
     * - useraccess: dibatasi ms_user
     */
    private function getAccessPolicy($authUser): array
    {
        $username = $authUser->username ?? $authUser->name ?? null;

        $isCostCtrl  = $username ? $this->hasRole($username, 'COSTCTRLACCESS') : false;
        $isUserAccess = $username ? $this->hasRole($username, 'USERACCESS') : false;
        $isFullScope = $authUser && $authUser->hasFullDataScope();

        // Default: kalau bukan COSTCTRL, tapi USERACCESS -> apply filter.
        // Kalau dua-duanya false, kamu bisa pilih:
        // - treat as USERACCESS dengan filter user
        // - atau abort 403
        // Saya pilih: kalau tidak COSTCTRL, tetap dibatasi user (lebih aman).
        // FULLSCOPE (e.g. DIRECTORACCESS): no hard limit at all, only optional dropdown filters.
        $mode = $isFullScope ? 'FULLSCOPE' : ($isCostCtrl ? 'COSTCTRL' : 'USERACCESS');

        // Ambil user full record (pgsql2.ms_user) supaya pasti dapat cpny_id dll
        $u = User::query()->where('username', $username)->first();
 
        // $allowedCpny = $this->csvToArray(optional($u)->cpny_id);
        // $allowedBU   = $this->csvToArray(optional($u)->business_unit_id);
        // $allowedDept = $this->csvToArray(optional($u)->department_id); // dipakai untuk department_fin_id
        $allowedCpny    = $this->csvToArray(optional($u)->cpny_id);
        $allowedBU      = $this->csvToArray(optional($u)->business_unit_id);
        $allowedDeptRaw = $this->csvToArray(optional($u)->department_id);

        // mapping ms_user.department_id -> ms_department.department_fin_id
        $allowedDept = $this->mapDeptUserToFin($allowedDeptRaw);

        return [
            'mode'          => $mode, // COSTCTRL / USERACCESS
            'username'      => $username,
            'allowed_cpny'  => $allowedCpny,
            'allowed_bu'    => $allowedBU,
            'allowed_dept'  => $allowedDept,
        ];
    }

    private function applyUserAccessFilters($q, array $policy, Request $request, bool $useRequestFilters = true)
    {
        // FULLSCOPE (e.g. DIRECTORACCESS): no hard limit, only optional dropdown filters.
        if (($policy['mode'] ?? '') === 'FULLSCOPE') {
            if ($useRequestFilters) {
                if ($request->filled('cpny_id')) {
                    $q->where('cpny_id', $request->cpny_id);
                }

                if ($request->filled('business_unit_id')) {
                    $q->where('business_unit_id', $request->business_unit_id);
                }

                if ($request->filled('department_fin_id')) {
                    $q->where('department_fin_id', $request->department_fin_id);
                }
            }

            return $q;
        }

        // Kalau COSTCTRL, pakai filter request normal (tidak dipaksa)
        if (($policy['mode'] ?? '') === 'COSTCTRL') {

            // ✅ HARD LIMIT COSTCTRL by user cpny & BU
            $allowedCpny = $policy['allowed_cpny'] ?? [];
            $allowedBU   = $policy['allowed_bu'] ?? [];

            if (!empty($allowedCpny)) $q->whereIn('cpny_id', $allowedCpny);
            if (!empty($allowedBU))   $q->whereIn('business_unit_id', $allowedBU);

            // ✅ Apply request filters (dan validasi harus termasuk allowed)
            if ($useRequestFilters) {

                if ($request->filled('cpny_id')) {
                    if (!empty($allowedCpny) && !in_array(strtoupper($request->cpny_id), $allowedCpny, true)) {
                        $q->whereRaw('1=0'); // di luar hak user
                        return $q;
                    }
                    $q->where('cpny_id', $request->cpny_id);
                }

                if ($request->filled('business_unit_id')) {
                    if (!empty($allowedBU) && !in_array(strtoupper($request->business_unit_id), $allowedBU, true)) {
                        $q->whereRaw('1=0');
                        return $q;
                    }
                    $q->where('business_unit_id', $request->business_unit_id);
                }

                // Department tetap bebas (sesuai dropdown)
                if ($request->filled('department_fin_id')) {
                    $q->where('department_fin_id', $request->department_fin_id);
                }
            }

            return $q;
        }

        // USERACCESS: batasi by allowed list dari ms_user
        $allowedCpny = $policy['allowed_cpny'] ?? [];
        $allowedBU   = $policy['allowed_bu'] ?? [];
        $allowedDept = $policy['allowed_dept'] ?? [];

        // 1) Hard-limit by allowed list
        if (!empty($allowedCpny)) $q->whereIn('cpny_id', $allowedCpny);
        if (!empty($allowedBU))   $q->whereIn('business_unit_id', $allowedBU);
        if (!empty($allowedDept)) $q->whereIn('department_fin_id', $allowedDept);

        // 2) Jika user memilih filter dropdown, kita intersect dengan allowed
        if ($useRequestFilters) {
            if ($request->filled('cpny_id') && !empty($allowedCpny)) {
                if (!in_array(strtoupper($request->cpny_id), $allowedCpny, true)) {
                    // pilihannya bukan miliknya → force kosong (tidak ada data)
                    $q->whereRaw('1=0');
                    return $q;
                }
                $q->where('cpny_id', $request->cpny_id);
            }

            if ($request->filled('business_unit_id') && !empty($allowedBU)) {
                if (!in_array(strtoupper($request->business_unit_id), $allowedBU, true)) {
                    $q->whereRaw('1=0');
                    return $q;
                }
                $q->where('business_unit_id', $request->business_unit_id);
            }

            if ($request->filled('department_fin_id') && !empty($allowedDept)) {
                if (!in_array(strtoupper($request->department_fin_id), $allowedDept, true)) {
                    $q->whereRaw('1=0');
                    return $q;
                }
                $q->where('department_fin_id', $request->department_fin_id);
            }
        }

        return $q;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $policy = $this->getAccessPolicy($user);

        // Tahun list (ms_budget.perpost dan tr_budget.perpost_year)
        $yearsFromBudget = BudgetDetail::query()
            ->selectRaw("DISTINCT LEFT(perpost::text, 4) AS year")            
            ->whereNotNull('perpost')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->filter()
            ->values();

        $yearsFromTrx = TrBudget::query()
            ->selectRaw("DISTINCT perpost_year::text AS year")
            ->whereNotNull('perpost_year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->filter()
            ->values();

        $years = $yearsFromBudget->merge($yearsFromTrx)->unique()->values();

        // Companies (dropdown) - apply policy
        $companiesQ = BudgetDetail::query()
            ->select('cpny_id')           
            ->whereNotNull('cpny_id');

        $companiesQ = $this->applyUserAccessFilters($companiesQ, $policy, $request, false);

        $companies = $companiesQ->distinct()->orderBy('cpny_id')->pluck('cpny_id');

        // Untuk view: default selection (USERACCESS auto pick jika hanya 1 / atau sesuai ms_user)
        $defaultCpny = '';
        $defaultBU   = '';
        $defaultDept = '';

        // if (($policy['mode'] ?? '') === 'USERACCESS') {
        //     if (count($policy['allowed_cpny'] ?? []) === 1) $defaultCpny = $policy['allowed_cpny'][0];
        //     if (count($policy['allowed_bu'] ?? []) === 1)   $defaultBU   = $policy['allowed_bu'][0];
        //     if (count($policy['allowed_dept'] ?? []) === 1) $defaultDept = $policy['allowed_dept'][0];
        // }
        if (($policy['mode'] ?? '') === 'USERACCESS') {
            $defaultCpny = $policy['allowed_cpny'][0] ?? '';
            $defaultBU   = $policy['allowed_bu'][0] ?? '';
            $defaultDept = $policy['allowed_dept'][0] ?? '';
        }

        return view('pages.budgets.monitor', [
            'years'        => $years,
            'companies'    => $companies,

            // tambahan untuk USERACCESS
            'accessMode'   => $policy['mode'],
            'allowedCpny'  => $policy['allowed_cpny'] ?? [],
            'allowedBU'    => $policy['allowed_bu'] ?? [],
            'allowedDept'  => $policy['allowed_dept'] ?? [],

            'defaultCpny'  => $defaultCpny,
            'defaultBU'    => $defaultBU,
            'defaultDept'  => $defaultDept,
        ]);
    }

    /* =========================
     * OPTIONS (dropdown)
     * ========================= */

    public function companies(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['data' => []]);

        $policy = $this->getAccessPolicy($user);

        $q = BudgetDetail::query()
            ->select('cpny_id')            
            ->whereNotNull('cpny_id');

        $q = $this->applyUserAccessFilters($q, $policy, $request, false);

        $rows = $q->distinct()->orderBy('cpny_id')->get();

        return response()->json(['data' => $rows]);
    }

    public function businessUnits(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['data' => []]);

        $policy = $this->getAccessPolicy($user);

        $q = BudgetDetail::query()
            ->select('business_unit_id')            
            ->whereNotNull('business_unit_id');

        // apply policy hard limit + also allow cpny filter (intersect)
        $q = $this->applyUserAccessFilters($q, $policy, $request, true);

        // NOTE: applyUserAccessFilters sudah meng-handle cpny_id/business_unit_id/department_fin_id,
        // tapi untuk endpoint BU, filter department_fin_id tidak diperlukan; tetap aman.

        $rows = $q->distinct()->orderBy('business_unit_id')->get();

        return response()->json(['data' => $rows]);
    }

    public function departments(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['data' => []]);

        $policy = $this->getAccessPolicy($user);

        $q = BudgetDetail::query()
            ->select('department_fin_id')            
            ->whereNotNull('department_fin_id');

        $q = $this->applyUserAccessFilters($q, $policy, $request, true);

        $rows = $q->distinct()->orderBy('department_fin_id')->get();

        return response()->json(['data' => $rows]);
    }

    /* =========================
     * MASTER BUDGET (kiri)
     * ========================= */

    public function masterJson(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['data' => [], 'totals' => []]);

        $policy = $this->getAccessPolicy($user);

        $q = BudgetDetail::query()
            ->select([
                'account_id',
                'activity_id',
                'activity_descr',
                'activity_detail',
                'totalbudget',
                'totalbudget_add',
                'total_reserve',
                'total_used',
            ])
            ->where('status', 'C');   // ✅ TAMBAHKAN INI

        if ($request->filled('year')) {
            $q->whereRaw("LEFT(perpost::text, 4) = ?", [$request->year]);
        }

        $q = $this->applyUserAccessFilters($q, $policy, $request, true);

        $rows = $q->orderBy('account_id')
                ->orderBy('activity_id')
                ->get();

        $totals = [
            'totalbudget'       => (float) $rows->sum('totalbudget'),
            'totalbudget_add'   => (float) $rows->sum('totalbudget_add'),
            'total_reserve'     => (float) $rows->sum('total_reserve'),
            'total_used'        => (float) $rows->sum('total_used'),
            'total_remaining'   => (float) $rows->sum(function($r) {
                return (float) ($r->totalbudget ?? 0)
                    + (float) ($r->totalbudget_add ?? 0)
                    - (float) ($r->total_reserve ?? 0)
                    - (float) ($r->total_used ?? 0);
            }),
        ];

        return response()->json([
            'data'   => $rows,
            'totals' => $totals,
        ]);
    }

    /* =========================
     * TRX BUDGET (kanan)
     * ========================= */

    public function trxJson(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['data' => [], 'totals' => []]);

        $policy = $this->getAccessPolicy($user);

        $q = TrBudget::query()
            ->select([
                'refnbr',
                'doctype',
                'spbid',
                'issueid',
                'sppbjktid',
                'csid',
                'ponbr',
                'submitdate',
                'account_id',
                'activity_id',
                'activity_descr',
                'cpny_id',
                'budget_flow',
                'transaction_source',
                'budget_amount',
            ]);

        if ($request->filled('year')) {
            $q->where('perpost_year', (int) $request->year);
        }

        // TrBudget tidak punya department_fin_id? di kode kamu iya dipakai.
        // Kalau kolomnya sama, lanjut. Kalau beda, bilang ya nanti saya mapping.
        if (($policy['mode'] ?? '') === 'USERACCESS') {
            $allowedCpny = $policy['allowed_cpny'] ?? [];
            $allowedBU   = $policy['allowed_bu'] ?? [];
            $allowedDept = $policy['allowed_dept'] ?? [];

            if (!empty($allowedCpny)) $q->whereIn('cpny_id', $allowedCpny);
            if (!empty($allowedBU))   $q->whereIn('business_unit_id', $allowedBU);
            if (!empty($allowedDept)) $q->whereIn('department_fin_id', $allowedDept);
        }

        // apply request filters (intersect)
        if ($request->filled('cpny_id')) $q->where('cpny_id', $request->cpny_id);
        if ($request->filled('business_unit_id')) $q->where('business_unit_id', $request->business_unit_id);
        if ($request->filled('department_fin_id')) $q->where('department_fin_id', $request->department_fin_id);

        $rows = $q->orderByDesc('submitdate')->orderByDesc('refnbr')->get();

        // Activity name dari master activity (per company)
        $activityNames = MsActivity::query()
            ->whereIn('activity_id', $rows->pluck('activity_id')->filter()->unique()->values())
            ->get(['cpny_id', 'activity_id', 'activity_descr'])
            ->mapWithKeys(fn ($a) => [trim($a->cpny_id) . '|' . trim($a->activity_id) => $a->activity_descr]);

        // COA name dari ms_coa (per company)
        $accountNames = MsCoa::query()
            ->whereIn('account_id', $rows->pluck('account_id')->filter()->unique()->values())
            ->get(['cpny_id', 'account_id', 'account_descr'])
            ->mapWithKeys(fn ($c) => [trim($c->cpny_id) . '|' . trim($c->account_id) => $c->account_descr]);

        // Selalu tampilkan link; dokumen sumber dicari saat REF NO diklik.
        foreach ($rows as $row) {
            $row->activity_name = $activityNames[trim((string) $row->cpny_id) . '|' . trim((string) $row->activity_id)] ?? '';
            $row->account_name = $accountNames[trim((string) $row->cpny_id) . '|' . trim((string) $row->account_id)] ?? '';
            $row->document_url = route('budgetmonitor.document', ['refnbr' => $row->refnbr]);
        }

        $totals = [
            'budget_amount' => (float) $rows->sum('budget_amount')
        ];

        return response()->json([
            'data'   => $rows,
            'totals' => $totals,
        ]);
    }

    public function openDocument(Request $request, string $refnbr)
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $query = TrBudget::where('refnbr', $refnbr);
        $this->applyUserAccessFilters($query, $this->getAccessPolicy($user), $request, false);
        $transactions = $query->get(['refnbr', 'doctype', 'spbid', 'issueid', 'sppbjktid', 'csid', 'ponbr']);
        abort_if($transactions->isEmpty(), 404, 'Transaksi budget tidak ditemukan.');

        $documents = [
            'CS' => [TrCS::class, 'csid', 'csid', '/showcs/'],
            'RB' => [TrSPB::class, 'spbid', 'spbid', '/showspbs/'],
            'IS' => [TrIssue::class, 'issueid', 'issueid', '/showissue/'],
            'PB' => [TrSPPB::class, 'sppbjktid', 'sppbid', '/showsppbs/'],
            'PO' => [TrPO::class, 'ponbr', 'ponbr', '/showpo/'],
            'GR' => [TrReceipt::class, 'refnbr', 'receiptnbr', '/showreceipt/'],
            'IM' => [TrIMBudget::class, 'refnbr', 'imbudgetid', '/showimbudgets/'],
            'WO' => [TrWO::class, 'refnbr', 'woid', '/showwos/'],
            'RP' => [TrRfp::class, 'refnbr', 'rfp_id', '/showrfp/'],
            'RFP' => [TrRfpNonPurch::class, 'refnbr', 'rfpnonpurchaseid', '/showrfpnonpurch/'],
            'CA' => [TrCalr::class, 'refnbr', 'calrid', '/showcalr/'],
            'CAR' => [TrCalrNonPurch::class, 'refnbr', 'calrnonpurchaseid', '/showcalrnonpurch/'],
        ];

        foreach ($transactions as $transaction) {
            $type = strtoupper(trim((string) $transaction->doctype));
            $order = array_unique(array_merge([$type], array_keys($documents)));
            foreach ($order as $doctype) {
                if (!isset($documents[$doctype])) {
                    continue;
                }
                [$model, $sourceField, $documentField, $path] = $documents[$doctype];
                $sourceId = trim((string) ($transaction->{$sourceField} ?: $refnbr));
                if ($sourceId === '') {
                    continue;
                }
                $id = $model::where($documentField, $sourceId)->value('id');
                if ($id) {
                    return redirect(url($path . Hashids::encode($id)));
                }
            }
        }

        abort(404, 'Dokumen sumber untuk REF NO ini tidak ditemukan.');
    }

    private function mapDeptUserToFin(array $deptUserIds): array
    {
        $deptUserIds = collect($deptUserIds)
            ->map(fn($x) => strtoupper(trim($x)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($deptUserIds)) return [];

        $rows = MsDepartment::query()
            ->select('department_id', 'department_fin_id')
            ->whereIn('department_id', $deptUserIds)
            ->whereNotNull('department_fin_id')
            ->get();

        $mapped = $rows->pluck('department_fin_id')
            ->map(fn($x) => strtoupper(trim((string) $x)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // fallback: jika ada dept yang tidak ketemu mappingnya,
        // tetap ikutkan nilai aslinya
        return collect($mapped)
            ->merge($deptUserIds)
            ->map(fn($x) => strtoupper(trim((string) $x)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function mapDeptUserToFin_xxx(array $deptUserIds): array
    {
        $deptUserIds = collect($deptUserIds)
            ->map(fn($x) => strtoupper(trim($x)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($deptUserIds)) return [];

        // mapping department_id -> department_fin_id
        $rows = MsDepartment::query()
            ->select('department_fin_id')
            ->whereIn('department_id', $deptUserIds)
            ->whereNotNull('department_fin_id')
            ->get();

        return $rows->pluck('department_fin_id')
            ->map(fn($x) => strtoupper(trim((string)$x)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

}
