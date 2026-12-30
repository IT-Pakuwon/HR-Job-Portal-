<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Vinkla\Hashids\Facades\Hashids;
use Illuminate\Support\Str;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

use App\Models\TrKontrak;
use App\Models\TrRfp;
use App\Models\TrAttachment;
use App\Models\TrCS;
use App\Models\TrSPPB;
use App\Models\TrSPPJ;
use App\Models\TrSPPK;
use App\Models\TrSPPT;
use App\Models\SysUserRole;
use Illuminate\Validation\Rule;
use App\Models\MsKontrakCategory;
use App\Models\TrBQCSDetail;
use App\Models\MsVendor;
use App\Models\TrCSdetail;
use App\Models\TrPOReuse;
use App\Models\TrKontrakBudget;
use App\Models\BudgetDetail;
use App\Models\Usercpny;
use App\Models\Userbusinessunit;

class KontrakController extends Controller
{
    /** Halaman index */
    public function index()
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $u = $user->username ?? '';

        $cpnyList = $user->scopedCompanyIds();

        $isFinanceAccess = SysUserRole::where('username', $u)
            ->where('role_id', 'FINACCESS')
            ->exists();
        $hasCostCtrlAccess = SysUserRole::where('username', $u)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        return view('pages.kontrak.kontrak', [
            'companies'       => $cpnyList,
            'isFinanceAccess' => $isFinanceAccess,
            'hasCostCtrlAccess' => $hasCostCtrlAccess,
            'loginUser'       => $u,
        ]);
    }

    /** DataTables server-side */
    public function json(Request $req)
    {
        $user = Auth::user();
        $u    = $user->username ?? '';

        $tab     = strtolower((string) $req->query('tab', 'my'));         // my | all | finance
        $status  = strtoupper(trim((string) $req->query('status', '')));  // optional
        $company = strtoupper(trim((string) $req->query('company', ''))); // optional
        $creator = trim((string) $req->query('creator', ''));             // optional
        $budgetStatus = strtolower(trim((string) $req->query('budget_status', 'need'))); // need | done

        // company list user
        $cpnyList = $user->scopedCompanyIds();

        $isFinanceAccess = SysUserRole::where('username', $u)
            ->where('role_id', 'FINACCESS')
            ->exists();
        $hasCostCtrlAccess = SysUserRole::where('username', $u)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        if ($tab === 'finance' && !$hasCostCtrlAccess) {
            $tab = $isFinanceAccess ? 'all' : 'my';
        }

        $base = TrKontrak::query();

        // ===== filter company user (selalu) =====
        if (!empty($cpnyList)) {
            $base->whereIn('cpny_id', $cpnyList);
        }

        // ===== filter company dropdown (optional) =====
        if ($company !== '') {
            if (in_array($company, $cpnyList, true)) {
                $base->where('cpny_id', $company);
            }
        }

        // ===== tab behavior =====
        if ($tab === 'finance') {
            $budgetExists = function ($q) {
                $q->select(DB::raw(1))
                    ->from('tr_kontrak_budget as kb')
                    ->whereColumn('kb.kontrakid', 'tr_kontrak.kontrakid')
                    ->where(function ($qq) {
                        $qq->whereNull('kb.status')
                            ->orWhere('kb.status', '<>', 'X');
                    });
            };

            if ($budgetStatus === 'done') {
                $base->whereExists($budgetExists);
            } else {
                $base->whereNotExists($budgetExists);
            }
        } elseif ($tab === 'my') {
            // creator filter: non-fin selalu dirinya sendiri
            if (!$isFinanceAccess && !$user->hasFullDataScope()) {
                $base->where('created_by', $u);
            } else {
                // finance boleh filter creator (kalau diisi)
                if ($creator !== '') {
                    $base->where('created_by', $creator);
                }
            }

            // status filter (My saja)
            if ($status !== '') {
                // silakan sesuaikan status yang valid untuk kontrak di sistem kamu
                $allowed = ['H','P','O','C','X','D'];
                if (in_array($status, $allowed, true)) {
                    $base->where('status', $status);
                }
            }
        } else {
            // all: tidak filter creator
        }

        return $this->buildJsonTrKontrak($req, $base);
    }

    /** Builder hasil JSON */
    private function buildJsonTrKontrak(Request $req, $base)
    {
        $draw   = (int) $req->input('draw', 1);
        $start  = (int) $req->input('start', 0);
        $length = (int) $req->input('length', 25);
        $search = trim((string) $req->input('search.value', ''));

        $loginUser = Auth::user()->username ?? '';

        $t = (new TrKontrak)->getTable(); // "tr_kontrak"

        // urutan kolom sesuai tabel di view
        $columns = [
            0 => "$t.kontrakid",
            1 => "$t.kontrakdate",
            2 => "$t.cpny_id",
            3 => "$t.kontraktype",
            4 => "$t.kontrakcategory",
            5 => "$t.vendorname",
            6 => "$t.startdate",
            7 => "$t.enddate",
            8 => "$t.created_by",
            9 => "$t.status",
        ];

        $orderIdx = (int) $req->input('order.0.column', 1);
        $orderDir = $req->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $orderCol = $columns[$orderIdx] ?? "$t.kontrakdate";

        if ($search !== '') {
            $base->where(function ($q) use ($search, $t) {
                $q->where("$t.kontrakid", 'ilike', "%{$search}%")
                  ->orWhere("$t.vendorname", 'ilike', "%{$search}%")
                  ->orWhere("$t.created_by", 'ilike', "%{$search}%")
                  ->orWhereRaw("CAST($t.cpny_id AS TEXT) ILIKE ?", ["%{$search}%"])
                  ->orWhereRaw("CAST($t.kontraktype AS TEXT) ILIKE ?", ["%{$search}%"])
                  ->orWhereRaw("CAST($t.kontrakcategory AS TEXT) ILIKE ?", ["%{$search}%"])
                  ->orWhereRaw("TO_CHAR($t.kontrakdate,'YYYY-MM-DD') ILIKE ?", ["%{$search}%"])
                  ->orWhereRaw("TO_CHAR($t.startdate,'YYYY-MM-DD') ILIKE ?", ["%{$search}%"])
                  ->orWhereRaw("TO_CHAR($t.enddate,'YYYY-MM-DD') ILIKE ?", ["%{$search}%"]);
            });
        }

        $recordsTotal    = (clone $base)->count();
        $recordsFiltered = (clone $base)->count();

        $rows = $base->select(
            "$t.id",
            "$t.kontrakid",
            "$t.kontrakdate",
            "$t.cpny_id",
            "$t.kontraktype",
            "$t.kontrakcategory",
            "$t.vendorname",
            "$t.startdate",
            "$t.enddate",
            "$t.created_by",
            "$t.status"
        )
        ->orderBy($orderCol, $orderDir)
        ->orderBy("$t.kontrakid", 'desc')
        ->skip($start)->take($length)
        ->get();

        $rows->transform(function ($r) use ($loginUser) {
            $r->eid = Hashids::encode($r->id);

            $st = strtoupper((string)($r->status ?? ''));
            $statusText  = $st !== '' ? $st : 'Unknown';
            $statusClass = 'bg-gray-200/60 text-gray-700 border border-gray-500/40';

            switch ($st) {
                case 'H':
                    $statusText  = 'Unsend';
                    $statusClass = 'bg-blue-100 text-blue-700 border-blue-200';
                    break;
                case 'P':
                    $statusText  = 'On Progress';
                    $statusClass = 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800/30 dark:text-yellow-300 border-yellow-200';
                    break;
                case 'C':
                    $statusText  = 'Completed';
                    $statusClass = 'bg-emerald-100 text-emerald-700 border-emerald-200';
                    break;
            }

            $r->status_label = $statusText;
            $r->status_class = $statusClass;

            // ===== tambah flag owner =====
            $r->is_owner = strtolower((string)($r->created_by ?? '')) === strtolower((string)$loginUser);

            unset($r->id);
            return $r;
        });


        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows,
        ]);
    }

    public function createKontrak($hash)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        // Header Kontrak
        $kontrak = TrKontrak::findOrFail($id);

        // -------- Ambil lampiran dari tr_attachment & buat Signed URL --------
        // IMPORTANT: pastikan refnbr attachment kontrak = kontrakid
        $rows = TrAttachment::where('refnbr', $kontrak->kontrakid)
            ->where('status', 'A')
            ->orderBy('created_at', 'desc')
            ->get();

        $config = config('filesystems.disks.gcs');
        $keyFilePath = $config['key_file'];
        if (!Str::startsWith($keyFilePath, ['/','C:\\','D:\\'])) {
            $keyFilePath = base_path($keyFilePath);
        }

        $storage = new StorageClient([
            'projectId'   => $config['project_id'],
            'keyFilePath' => $keyFilePath,
        ]);
        $bucket = $storage->bucket($config['bucket']);

        $attachment = $rows->map(function ($r) use ($bucket) {
            $objectPath = rtrim($r->folder, '/') . '/' . $r->filename;
            $object     = $bucket->object($objectPath);

            $signedUrl = null;
            try {
                $signedUrl = $object->signedUrl(
                    new \DateTimeImmutable('+10 minutes'),
                    ['version' => 'v4']
                );
            } catch (\Throwable $e) {
                \Log::warning('Signed URL gagal', ['path' => $objectPath, 'error' => $e->getMessage()]);
            }

            return (object) [
                'id'           => $r->id,
                'display_name' => $r->attachment_name,
                'created_by'   => $r->created_by,
                'created_at'   => $r->created_at,
                'url'          => $signedUrl,
                'folder'       => $r->folder,
                'filename'     => $r->filename,
                'extention'    => $r->extention,
                'size'         => $r->filesize,
            ];
        });

        // ===== link SPPB/J/K/T =====
        $sppbUrl = null;
        if (!empty($kontrak->sppbjktid)) {
            $prefix = strtoupper(substr((string) $kontrak->sppbjktid, 0, 2));
            $srcId = null;

            if ($prefix === 'PB') {
                $srcId = TrSPPB::where('sppbid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PJ') {
                $srcId = TrSPPJ::where('sppjid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PK') {
                $srcId = TrSPPK::where('sppkid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PT') {
                $srcId = TrSPPT::where('spptid', $kontrak->sppbjktid)->value('id');
            }

            $routeMap = [
                'PB' => 'showsppbs',
                'PJ' => 'showsppjs',
                'PK' => 'showsppks',
                'PT' => 'showsppts',
            ];

            if ($srcId && isset($routeMap[$prefix])) {
                $sppbHash = Hashids::encode($srcId);
                $sppbUrl  = url("/{$routeMap[$prefix]}/{$sppbHash}");
            }
        }

        // ===== link CS =====
        $csUrl = null;
        if (!empty($kontrak->csid)) {
            $csId = TrCS::where('csid', $kontrak->csid)->value('id');
            if ($csId) {
                $csHash = Hashids::encode($csId);
                $csUrl  = url("/showcs/{$csHash}");
            }
        }

        $users = \App\Models\User::select('username','name')
            ->where('status', 'A') // kalau ada
            ->orderBy('username')
            ->get();

        $kontrakCategories = $this->getKontrakCategories();

         // ===== Detail Kontrak (TrBQCSDetail) =====
        $detailQ = TrBQCSDetail::query();

        // Paling aman: filter by bqid + csid kalau tersedia
        if (!empty($kontrak->bqid)) {
            $detailQ->where('bqid', $kontrak->bqid);
        }

        if (!empty($kontrak->csid)) {
            $detailQ->where('csid', $kontrak->csid);
        }

        // Fallback kalau ternyata kontrak tidak punya bqid/csid
        // (sesuaikan jika di data kamu relasinya pakai kontrak_bq_id)
        if (empty($kontrak->bqid) && empty($kontrak->csid)) {
            $detailQ->where('kontrak_bq_id', $kontrak->kontrakid);
        }

        $details = $detailQ
            ->orderBy('bq_no')
            ->orderBy('bq_line_no')
            ->get();

        return view('pages.kontrak.createkontrak', [
            'kontrak'    => $kontrak,
            'attachment' => $attachment,
            'hash'       => $hash,
            'sppbUrl'    => $sppbUrl,
            'csUrl'      => $csUrl,
            'users'      => $users,
            'kontrakCategories' => $kontrakCategories,
            'details'    => $details,
        ]);
    }

    public function showKontrak($hash)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        // Header Kontrak
        $kontrak = TrKontrak::findOrFail($id);

        // -------- Ambil lampiran dari tr_attachment & buat Signed URL --------
        // IMPORTANT: pastikan refnbr attachment kontrak = kontrakid
        $rows = TrAttachment::where('refnbr', $kontrak->kontrakid)
            ->where('status', 'A')
            ->orderBy('created_at', 'desc')
            ->get();

        $config = config('filesystems.disks.gcs');
        $keyFilePath = $config['key_file'];
        if (!Str::startsWith($keyFilePath, ['/','C:\\','D:\\'])) {
            $keyFilePath = base_path($keyFilePath);
        }

        $storage = new StorageClient([
            'projectId'   => $config['project_id'],
            'keyFilePath' => $keyFilePath,
        ]);
        $bucket = $storage->bucket($config['bucket']);

        $attachment = $rows->map(function ($r) use ($bucket) {
            $objectPath = rtrim($r->folder, '/') . '/' . $r->filename;
            $object     = $bucket->object($objectPath);

            $signedUrl = null;
            try {
                $signedUrl = $object->signedUrl(
                    new \DateTimeImmutable('+10 minutes'),
                    ['version' => 'v4']
                );
            } catch (\Throwable $e) {
                \Log::warning('Signed URL gagal', ['path' => $objectPath, 'error' => $e->getMessage()]);
            }

            return (object) [
                'id'           => $r->id,
                'display_name' => $r->attachment_name,
                'created_by'   => $r->created_by,
                'created_at'   => $r->created_at,
                'url'          => $signedUrl,
                'folder'       => $r->folder,
                'filename'     => $r->filename,
                'extention'    => $r->extention,
                'size'         => $r->filesize,
            ];
        });

        // ===== link SPPB/J/K/T =====
        $sppbUrl = null;
        if (!empty($kontrak->sppbjktid)) {
            $prefix = strtoupper(substr((string) $kontrak->sppbjktid, 0, 2));
            $srcId = null;

            if ($prefix === 'PB') {
                $srcId = TrSPPB::where('sppbid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PJ') {
                $srcId = TrSPPJ::where('sppjid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PK') {
                $srcId = TrSPPK::where('sppkid', $kontrak->sppbjktid)->value('id');
            } elseif ($prefix === 'PT') {
                $srcId = TrSPPT::where('spptid', $kontrak->sppbjktid)->value('id');
            }

            $routeMap = [
                'PB' => 'showsppbs',
                'PJ' => 'showsppjs',
                'PK' => 'showsppks',
                'PT' => 'showsppts',
            ];

            if ($srcId && isset($routeMap[$prefix])) {
                $sppbHash = Hashids::encode($srcId);
                $sppbUrl  = url("/{$routeMap[$prefix]}/{$sppbHash}");
            }
        }

        // ===== link CS =====
        $csUrl = null;
        if (!empty($kontrak->csid)) {
            $csId = TrCS::where('csid', $kontrak->csid)->value('id');
            if ($csId) {
                $csHash = Hashids::encode($csId);
                $csUrl  = url("/showcs/{$csHash}");
            }
        }

        $users = \App\Models\User::select('username','name')
            ->where('status', 'A') // kalau ada
            ->orderBy('username')
            ->get();

        $kontrakCategories = $this->getKontrakCategories();

        // ===== Detail Kontrak (TrBQCSDetail) =====
        $detailQ = TrBQCSDetail::query();

        // Paling aman: filter by bqid + csid kalau tersedia
        if (!empty($kontrak->bqid)) {
            $detailQ->where('bqid', $kontrak->bqid);
        }

        if (!empty($kontrak->csid)) {
            $detailQ->where('csid', $kontrak->csid);
        }

        // Fallback kalau ternyata kontrak tidak punya bqid/csid
        // (sesuaikan jika di data kamu relasinya pakai kontrak_bq_id)
        if (empty($kontrak->bqid) && empty($kontrak->csid)) {
            $detailQ->where('kontrak_bq_id', $kontrak->kontrakid);
        }

        $details = $detailQ
            ->orderBy('bq_no')
            ->orderBy('bq_line_no')
            ->get();

        $payments = TrRfp::query()
            ->where('kontrak_id', $kontrak->kontrakid)
            ->where('cpny_id', $kontrak->cpny_id)
            ->orderBy('period_payment')
            ->orderBy('rfp_date')
            ->orderBy('rfp_id')
            ->get([
                'id', 'period_payment', 'rfp_id', 'rfp_date', 'ir_note',
                'rfp_base_amount', 'rfp_tax_amount', 'rfp_amount',
            ]);

        $kontrakBudgets = TrKontrakBudget::query()
            ->where('kontrakid', $kontrak->kontrakid)
            ->where('cpny_id', $kontrak->cpny_id)
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhere('status', '<>', 'X');
            })
            ->orderBy('budget_perpost')
            ->orderBy('budget_account_id')
            ->get();

        $aksesCc = SysUserRole::where('username', $user->username)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        $userCpny = Usercpny::query()
            ->where('username', $user->username)
            ->where('status', 'A')
            ->pluck('cpny_id')
            ->values();

        $userBu = Userbusinessunit::query()
            ->where('username', $user->username)
            ->where('status', 'A')
            ->get(['cpny_id', 'business_unit_id']);

        $userDeptFin = BudgetDetail::query()
            ->whereIn('cpny_id', $userCpny)
            ->where('status', 'C')
            ->whereNotNull('department_fin_id')
            ->select('cpny_id', 'business_unit_id', 'department_fin_id')
            ->distinct()
            ->orderBy('cpny_id')
            ->orderBy('business_unit_id')
            ->orderBy('department_fin_id')
            ->get();
       
        return view('pages.kontrak.showkontrak', [
            'kontrak'    => $kontrak,
            'attachment' => $attachment,
            'hash'       => $hash,
            'sppbUrl'    => $sppbUrl,
            'csUrl'      => $csUrl,
            'users'      => $users,
            'kontrakCategories' => $kontrakCategories,
            'details'    => $details,
            'kontrakBudgets' => $kontrakBudgets,
            'payments' => $payments,
            'aksesCc' => $aksesCc,
            'userCpny' => $userCpny,
            'userBu' => $userBu,
            'userDeptFin' => $userDeptFin,
            // 'vendorMap'  => $vendorMap,
        ]);
    }

    public function kontrakBudgetOptions(Request $request, string $hash)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $user = Auth::user();
        abort_if(!$user, 401);

        $hasAccess = SysUserRole::where('username', $user->username)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        if (!$hasAccess) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $cpnyId = trim((string) $request->get('cpnyid', ''));
        $buId = trim((string) $request->get('business_unit_id', ''));
        $deptFinId = trim((string) $request->get('deptid', ''));
        $search = trim((string) $request->get('search', ''));
        $page = max((int) $request->get('page', 1), 1);
        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

        if ($cpnyId === '' || $buId === '' || $deptFinId === '') {
            return response()->json([
                'data' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
            ]);
        }

        $allowedCpny = Usercpny::query()
            ->where('username', $user->username)
            ->where('status', 'A')
            ->where('cpny_id', $cpnyId)
            ->exists();

        $allowedBu = Userbusinessunit::query()
            ->where('username', $user->username)
            ->where('status', 'A')
            ->where('cpny_id', $cpnyId)
            ->where('business_unit_id', $buId)
            ->exists();

        if (!$allowedCpny || !$allowedBu) {
            return response()->json(['message' => 'Budget filter is outside your access.'], 403);
        }

        $query = BudgetDetail::query()
            ->from('ms_budget as b')
            ->leftJoin('ms_coa as c', function ($join) {
                $join->on('c.account_id', '=', 'b.account_id')
                    ->on('c.cpny_id', '=', 'b.cpny_id');
            })
            ->where('b.status', 'C')
            ->where('b.cpny_id', $cpnyId)
            ->where('b.business_unit_id', $buId)
            ->where('b.department_fin_id', $deptFinId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('b.account_id', 'ilike', "%{$search}%")
                    ->orWhere('c.account_descr', 'ilike', "%{$search}%")
                    ->orWhere('b.activity_id', 'ilike', "%{$search}%")
                    ->orWhere('b.activity_descr', 'ilike', "%{$search}%")
                    ->orWhere('b.activity_detail', 'ilike', "%{$search}%")
                    ->orWhere('b.perpost', 'ilike', "%{$search}%");
            });
        }

        $total = (clone $query)->count();

        $rows = $query
            ->orderBy('b.account_id')
            ->orderBy('b.activity_descr')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get([
                'b.cpny_id',
                'b.business_unit_id',
                'b.department_fin_id',
                'b.account_id',
                'c.account_descr',
                'b.activity_id',
                'b.activity_descr',
                'b.activity_detail',
                'b.perpost',
            ]);

        return response()->json([
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    public function storeKontrakBudget(Request $request, string $hash)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $user = Auth::user();
        abort_if(!$user, 401);

        $hasAccess = SysUserRole::where('username', $user->username)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'budget_cpny_id' => ['required', 'string'],
            'budget_business_unit_id' => ['required', 'string'],
            'budget_department_fin_id' => ['required', 'string'],
            'budget_account_id' => ['required', 'string'],
            'budget_activity_id' => ['nullable', 'string'],
            'budget_activity_descr' => ['required', 'string'],
            'budget_perpost' => ['nullable', 'string'],
        ]);

        $kontrak = TrKontrak::findOrFail($id);
        $username = $user->username ?? $user->name;

        $budgetExists = BudgetDetail::query()
            ->where('status', 'C')
            ->where('cpny_id', $validated['budget_cpny_id'])
            ->where('business_unit_id', $validated['budget_business_unit_id'])
            ->where('department_fin_id', $validated['budget_department_fin_id'])
            ->where('account_id', $validated['budget_account_id'])
            ->where('activity_descr', $validated['budget_activity_descr'])
            ->when(!empty($validated['budget_perpost']), fn ($q) => $q->where('perpost', $validated['budget_perpost']))
            ->exists();

        if (!$budgetExists) {
            return response()->json(['success' => false, 'message' => 'Budget tidak ditemukan.'], 422);
        }

        $duplicate = TrKontrakBudget::query()
            ->where('kontrakid', $kontrak->kontrakid)
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhere('status', '<>', 'X');
            })
            ->where('budget_cpny_id', $validated['budget_cpny_id'])
            ->where('budget_business_unit_id', $validated['budget_business_unit_id'])
            ->where('budget_department_fin_id', $validated['budget_department_fin_id'])
            ->where('budget_account_id', $validated['budget_account_id'])
            ->where('budget_activity_descr', $validated['budget_activity_descr'])
            ->when(!empty($validated['budget_perpost']), fn ($q) => $q->where('budget_perpost', $validated['budget_perpost']))
            ->first();

        if ($duplicate) {
            return response()->json(['success' => false, 'message' => 'Budget sudah ada.'], 422);
        }

        $budget = TrKontrakBudget::create([
            'kontrakid' => $kontrak->kontrakid,
            'cpny_id' => $kontrak->cpny_id,
            'csid' => $kontrak->csid,
            'sppbjktid' => $kontrak->sppbjktid,
            'department_id' => $kontrak->department_id,
            'budget_perpost' => $validated['budget_perpost'] ?? null,
            'budget_cpny_id' => $validated['budget_cpny_id'],
            'budget_business_unit_id' => $validated['budget_business_unit_id'],
            'budget_department_fin_id' => $validated['budget_department_fin_id'],
            'budget_account_id' => $validated['budget_account_id'],
            'budget_activity_id' => $validated['budget_activity_id'] ?? null,
            'budget_activity_descr' => $validated['budget_activity_descr'],
            'status' => 'A',
            'created_by' => $username,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Budget berhasil ditambahkan.',
            'budget' => $budget,
        ]);
    }

    public function deleteKontrakBudget(Request $request, string $hash, int $budgetId)
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $user = Auth::user();
        abort_if(!$user, 401);

        $hasAccess = SysUserRole::where('username', $user->username)
            ->where('role_id', 'COSTCTRLACCESS')
            ->exists();

        if (!$hasAccess) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $kontrak = TrKontrak::findOrFail($id);

        $budget = TrKontrakBudget::query()
            ->where('id', $budgetId)
            ->where('kontrakid', $kontrak->kontrakid)
            ->firstOrFail();

        $budget->status = 'X';
        $budget->deleted_by = $user->username ?? $user->name;
        $budget->deleted_at = now();
        $budget->updated_by = $user->username ?? $user->name;
        $budget->updated_at = now();
        $budget->save();

        return response()->json([
            'success' => true,
            'message' => 'Budget berhasil dihapus.',
        ]);
    }

    public function submitKontrak(Request $request, string $kontrakid)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $kontrak = TrKontrak::where('kontrakid', $kontrakid)->first();
        if (!$kontrak) {
            return response()->json(['success' => false, 'message' => 'Kontrak not found'], 404);
        }

        // hanya bisa submit jika HOLD
        if (($kontrak->status ?? '') !== 'H') {
            return response()->json(['success' => false, 'message' => 'Dokumen hanya bisa di-Submit jika status = HOLD (H).'], 422);
        }

        // optional: hanya owner yang boleh submit
        $createdBy = $kontrak->created_by ?? null;
        if ($createdBy && strtolower((string)$createdBy) !== strtolower((string)($user->username ?? ''))) {
            return response()->json(['success' => false, 'message' => 'Anda tidak punya akses untuk submit dokumen ini.'], 403);
        }

        $v = Validator::make($request->all(), [
            // 'kontraktype'     => 'required|in:New,Adjustment',
            'kontrakcategory' => [
                'required',
                'string',
                'max:100',
                function ($attribute, $value, $fail) {
                    $ok = MsKontrakCategory::query()
                        ->where('status', 'A')
                        ->where('kontrakcategory', $value)
                        ->exists();

                    if (!$ok) {
                        $fail('Kontrak Category tidak valid / tidak aktif.');
                    }
                },
            ],
            // 'kontrakdate'     => 'required|date',
            'startdate'       => 'required|date',
            'enddate'         => 'required|date|after_or_equal:startdate',           
            'kontraknote'     => 'nullable|string|max:5000',
            'nosk'            => 'nullable|string|max:255',
        ], [
            'enddate.after_or_equal' => 'End Date harus >= Start Date.',
            'user_approval.required' => 'User Approval wajib dipilih.',
            'kontrakcategory.exists' => 'Kontrak Category tidak valid / tidak aktif.',
        ]);

        if ($v->fails()) {
            return response()->json([
                'success' => false,
                'message' => $v->errors()->first(),
                'errors'  => $v->errors(),
            ], 422);
        }

        $now = Carbon::now();

        // $kontrak->kontraktype     = $request->kontraktype;
        $kontrak->kontrakcategory = $request->kontrakcategory;
        // $kontrak->kontrakdate     = $now;
        $kontrak->startdate       = $request->startdate;
        $kontrak->enddate         = $request->enddate;
        $kontrak->nosk            = $request->nosk;
        // $kontrak->user_approval   = $request->user_approval; // ⬅️ simpan ini
        $kontrak->kontaknote      = $request->kontraknote;

        $kontrak->submitdate      = $now;
        $kontrak->status          = 'P';
        $kontrak->updated_by      = $user->username ?? null;
        $kontrak->updated_at      = $now;
        $kontrak->save();

        $stagingRes = app(\App\Http\Controllers\Integration\AcumVmsKontrakSubmitController::class)
            ->runByKontrak(
                $kontrak->kontrakid,
                $kontrak->cpny_id,
                $user->username ?? 'system'
            );

        \Log::info('[ACUMVMS STAGING KONTRAK RESULT]', [
            'kontrakid' => $kontrak->kontrakid,
            'cpny_id'   => $kontrak->cpny_id,
            'run_by'    => $user->username ?? 'system',
            'result'    => $stagingRes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Submit berhasil.',
        ]);
    }

    public function editKontrak(string $eid)
    {
        $user = auth()->user();
        abort_if(!$user, 401);

        $id = \Vinkla\Hashids\Facades\Hashids::decode($eid)[0] ?? null;
        abort_if(!$id, 404);

        $kontrak = TrKontrak::findOrFail($id);

        // dd($kontrak);

        // hanya owner boleh edit
        $createdBy = strtolower((string)($kontrak->created_by ?? ''));
        $username  = strtolower((string)($user->username ?? ''));

        abort_if($createdBy !== $username, 403, 'Forbidden');

        // 👉 SET STATUS KE HOLD
        if ($kontrak->status !== 'H') {
            $kontrak->status     = 'H';
            $kontrak->updated_by = $user->username;
            $kontrak->updated_at = now();
            $kontrak->save();
        }

        // redirect ke halaman create/edit
        return redirect()->to('/createkontrak/' . $eid);
    }

    private function getKontrakCategories()
    {
        return MsKontrakCategory::query()
            ->where('status', 'A') // kalau status aktif kamu beda, ganti di sini
            ->orderBy('kontrakcategory')
            ->get(['kontrakcategory', 'kontrakcategory_descr']);
    }

    private function isOwnerKontrak(TrKontrak $kontrak, $user): bool
    {
        if (!$user) return false;

        $createdBy = (string)($kontrak->created_by ?? '');
        $u1 = strtolower($user->username ?? '');
        $u2 = strtolower($user->name ?? '');
        $u3 = strtolower($user->email ?? '');

        $cb = strtolower($createdBy);
        return $cb !== '' && ($cb === $u1 || $cb === $u2 || $cb === $u3);
    }

    public function terminate(string $eid, Request $request)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(!$id, 404);

        $user = $request->user();
        abort_if(!$user, 403);

        $kontrak = TrKontrak::query()->findOrFail($id);

        abort_if(!$this->isOwnerKontrak($kontrak, $user), 403);

        // optional: batasi status yang boleh di-terminate
        // abort_if(in_array(strtoupper((string)$kontrak->status), ['C'], true), 422);

        $username = $user->username ?? $user->name ?? 'system';

        $kontrak->status     = 'T';
        $kontrak->updated_by = $username;
        $kontrak->updated_at = now();
        $kontrak->save();

        return back()->with('success', 'Kontrak berhasil di-Terminate (status T).');
    }

    public function reuse(string $eid, Request $request)
    {
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(!$id, 404);

        $user = $request->user();
        abort_if(!$user, 403);

        $kontrak = TrKontrak::query()->findOrFail($id);

        abort_if(!$this->isOwnerKontrak($kontrak, $user), 403);

        $username = $user->username ?? $user->name ?? 'system';

        DB::transaction(function () use ($kontrak, $username) {
            // 1) ambil detail CS
            $csid = (string)($kontrak->csid ?? '');
            if ($csid === '') {
                abort(422, 'CS ID kosong. Tidak bisa Reuse.');
            }

            $csDetails = TrCSdetail::query()
                ->where('csid', $csid)
                ->get();

            if ($csDetails->isEmpty()) {
                abort(422, "Tidak ada TrCSdetail untuk CS ID: {$csid}");
            }

            TrPOReuse::where('ponbr', $kontrak->kontrakid)->where('csid', $kontrak->csid)->delete();
            // 2) insert ke TrPOReuse
            foreach ($csDetails as $d) {
                TrPOReuse::create([
                    'cpny_id' => $kontrak->cpny_id,

                    // ✅ ponbr diisi kontrakid (sesuai request kamu)
                    'ponbr'   => $kontrak->kontrakid,
                    'po_no'   => null,

                    'csid'      => $kontrak->csid,
                    'sppbjktid' => $kontrak->sppbjktid,
                    'cs_no'     => $d->cs_no,
                    'sppbjkt_no'=> $d->sppbjkt_no,

                    'inventory_type'      => $d->inventory_type,
                    'inventory_sub_type'  => $d->inventory_sub_type,
                    'inventory_category'  => $d->inventory_category,
                    'inventoryid'         => $d->inventoryid,
                    'inventory_descr'     => $d->inventory_descr,

                    'qty'       => $d->qty,
                    'uom'       => $d->uom,
                    'siteid'    => $d->siteid,

                    'type_multiplier' => $d->type_multiplier,
                    'base_multiplier' => $d->base_multiplier,
                    'base_qty'        => $d->base_qty,
                    'base_uom'        => $d->base_uom,

                    'budget_perpost'           => $d->budget_perpost,
                    'budget_cpny_id'           => $d->budget_cpny_id,
                    'budget_business_unit_id'  => $d->budget_business_unit_id,
                    'budget_department_fin_id' => $d->budget_department_fin_id,
                    'budget_account_id'        => $d->budget_account_id,
                    'budget_activity_id'       => $d->budget_activity_id,
                    'budget_activity_descr'    => $d->budget_activity_descr,

                    // default qty tracking
                    'openordered'       => $d->qty, // atau base_qty, sesuai logika kamu
                    'ordered'           => 0,
                    'rejectordered'     => 0,
                    'completeordered'   => 0,

                    'status'     => 'D', // karena reuse
                    'created_by' => $username,
                    'created_at' => now(),
                    'updated_by' => $username,
                    'updated_at' => now(),
                ]);
            }

            // 3) update status kontrak -> D
            $kontrak->status     = 'D';
            $kontrak->updated_by = $username;
            $kontrak->updated_at = now();
            $kontrak->save();
        });

        return back()->with('success', 'Kontrak berhasil di-Reuse (status D) dan TrPOReuse berhasil diinsert.');
    }


}
