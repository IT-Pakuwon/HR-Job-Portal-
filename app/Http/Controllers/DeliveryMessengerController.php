<?php

namespace App\Http\Controllers;

use App\Models\MsDeliveryCategory;
use App\Models\TrDeliveryRequest;
use App\Models\TrDeliveryRequestDetail;
use Illuminate\Http\Request;

class DeliveryMessengerController extends Controller
{
    use \App\Http\Controllers\Traits\HasAutonbr;

    private function nextDeliveryNumber(string $username): string
    {
        $now = now('Asia/Jakarta');
        $year = (int) $now->year;
        $month = $now->format('m');
        return \Illuminate\Support\Facades\DB::connection('pgsql2')->transaction(function () use ($year, $month, $username) {
            \Illuminate\Support\Facades\DB::connection('pgsql2')->select('select pg_advisory_xact_lock(hashtext(?))', ['delivery_autonbr_'.$year.'_'.$month]);
            do {
                $auto = $this->nextAutonbr('DLV', $year, $month, $username, 'Delivery Messenger');
                if ($auto['next'] > 999) throw \Illuminate\Validation\ValidationException::withMessages(['number' => 'Nomor Delivery untuk bulan ini sudah penuh.']);
                $number = 'DLV'.substr((string) $year, -2).$month.sprintf('%03d', $auto['next']);
            } while (TrDeliveryRequest::where('deliveryreqid', $number)->exists());
            return $number;
        });
    }
    public function listing(Request $request)
    {
        $input = $request->validate(['search' => 'nullable|string|max:100']);
        $rows = TrDeliveryRequest::whereNull('deleted_at')->when($input['search'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w->where('deliveryreqid', 'ilike', '%'.$search.'%')->orWhere('user_peminta', 'ilike', '%'.$search.'%')->orWhere('deliveryreq_descr', 'ilike', '%'.$search.'%')))->orderByDesc('deliveryreqdate')->orderByDesc('id')->paginate(15);
        $categories = MsDeliveryCategory::whereIn('deliveryreq_categoryid', $rows->pluck('deliveryreq_categoryid')->filter()->unique())->pluck('deliveryreq_category_name', 'deliveryreq_categoryid');
        $rows->getCollection()->transform(fn ($row) => ['id' => $row->id, 'docid' => $row->deliveryreqid, 'date' => $row->deliveryreqdate?->format('Y-m-d'), 'category' => $categories[$row->deliveryreq_categoryid] ?? $row->deliveryreq_categoryid, 'requester' => $row->user_peminta, 'description' => $row->deliveryreq_descr, 'status' => $row->status]);
        return response()->json($rows);
    }

    public function importTemplate()
    {
        return response()->streamDownload(function () {
            $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Delivery');
            $sheet->fromArray([
                ['tanggal', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'],
                ['2026-12-17', 'Pengiriman barang kantor', 'Budi Santoso', 'Jl. Contoh No. 10, Jakarta', 'REF-001', 'Mohon diterima oleh bagian umum'],
                ['2026-12-17', 'Pengiriman dokumen', 'Siti Rahma', 'Jl. Contoh No. 25, Jakarta', 'REF-002', 'Dokumen kontrak'],
            ]);
            $sheet->getStyle('A1:G1')->getFont()->setBold(true);
            foreach (range('A', 'G') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
            $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'template_delivery.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120']);
        $user = $request->user();
        try { $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false); }
        catch (\Throwable $e) { throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'File tidak dapat dibaca. Gunakan template Excel.']); }
        $expected = ['tanggal', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'];
        $legacy = ['tanggal', 'kode_kategori', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'];
        $header = array_map(fn ($v) => mb_strtolower(trim((string) $v)), array_shift($sheet) ?? []);
        while (count($header) && end($header) === '') array_pop($header);
        if ($header !== $expected && $header !== $legacy) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Kolom file tidak sesuai template.']);
        $rows = [];
        foreach ($sheet as $i => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
            if ($header === $expected) array_splice($row, 1, 0, [null]);
            $row = array_pad($row, 7, null); $date = trim((string) $row[0]);
            $validDate = \DateTime::createFromFormat('!Y-m-d', $date);
            if (!$validDate || $validDate->format('Y-m-d') !== $date || !trim((string) $row[3]) || !trim((string) $row[4]) || mb_strlen((string) $row[5]) > 100) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Baris '.($i + 2).' tidak valid. Pastikan tanggal YYYY-MM-DD, penerima dan alamat terisi, serta referensi maksimal 100 karakter.']);
            $rows[] = $row;
        }
        if (!$rows) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'File tidak berisi data.']);
        if (count($rows) > 1000) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Maksimal 1.000 baris per import.']);
        if (collect($rows)->map(fn ($row) => trim((string) $row[0]))->unique()->count() !== 1) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Tanggal harus sama untuk seluruh baris dalam satu dokumen.']);
        $token = bin2hex(random_bytes(24));
        $request->session()->put('delivery_import', ['token' => $token, 'user' => $user->username, 'rows' => $rows]);
        return response()->json(['token' => $token, 'rows' => $rows]);
    }

    public function confirmImport(Request $request)
    {
        $request->validate(['token' => 'required|string', 'company' => 'required|string|max:10', 'department' => 'required|string|max:25', 'category' => 'required|string|max:50']);
        $preview = $request->session()->get('delivery_import');
        if (!$preview || !hash_equals($preview['token'], $request->token) || $preview['user'] !== $request->user()->username) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Preview tidak tersedia atau sudah digunakan. Silakan unggah ulang file.']);
        $user = $request->user();
        if (!\App\Models\Usercpny::where('username', $user->username)->where('cpny_id', $request->company)->exists() || !\App\Models\Userdept::where('username', $user->username)->where('department_id', $request->department)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['company' => 'Company atau department tidak tersedia untuk akun Anda.']);
        if (!MsDeliveryCategory::where('status', 'A')->whereNull('deleted_at')->where('deliveryreq_categoryid', $request->category)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['category' => 'Kategori tidak tersedia atau sudah tidak aktif.']);
        $lock = \Illuminate\Support\Facades\Cache::lock('delivery-import-'.$preview['token'], 120);
        if (!$lock->get()) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Import sedang diproses.']);
        try {
        if (!\Illuminate\Support\Facades\Cache::add('delivery-import-used-'.$preview['token'], true, now()->addHours(2))) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Preview ini sudah digunakan.']);
        $request->session()->forget('delivery_import');
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($preview, $user, $request) {
            $number = $this->nextDeliveryNumber($user->username);
            $identity = ['deliveryreqid' => $number, 'cpny_id' => $request->company, 'department_id' => $request->department, 'user_peminta' => $user->username, 'created_by' => $user->username, 'updated_by' => $user->username, 'status' => 'H'];
            $first = $preview['rows'][0];
            TrDeliveryRequest::create($identity + ['deliveryreqdate' => trim((string) $first[0]), 'deliveryreq_categoryid' => $request->category, 'deliveryreq_descr' => $first[2]]);
            foreach ($preview['rows'] as $index => $row) {
                $description = collect([$row[2] ?? null, $row[6] ?? null])->filter(fn ($value) => trim((string) $value) !== '')->unique()->implode(' — ');
                TrDeliveryRequestDetail::create($identity + ['deliveryreqno' => $index + 1, 'deliveryreq_penerima' => trim((string) $row[3]), 'deliveryreq_address' => trim((string) $row[4]), 'deliveryreq_refnbr' => $row[5], 'deliveryreq_descr' => $description ?: null]);
            }
        });
        } catch (\Throwable $e) { if (!($e instanceof \Illuminate\Validation\ValidationException && isset($e->errors()['file']) && $e->errors()['file'][0] === 'Preview ini sudah digunakan.')) { \Illuminate\Support\Facades\Cache::forget('delivery-import-used-'.$preview['token']); $request->session()->put('delivery_import', $preview); } throw $e; } finally { $lock->release(); }
        return response()->json(['message' => '1 dokumen dengan '.count($preview['rows']).' detail berhasil diimport.']);
    }
    public function index()
    {
        $categories = MsDeliveryCategory::where('status', 'A')->whereNull('deleted_at')->orderBy('deliveryreq_category_name')->get();
        $companies = \App\Models\Usercpny::where('ms_user_cpny.username', auth()->user()->username)->leftJoin('ms_company', 'ms_user_cpny.cpny_id', '=', 'ms_company.cpny_id')->get(['ms_user_cpny.cpny_id', 'ms_company.cpny_name'])->unique('cpny_id');
        $departments = \App\Models\Userdept::where('ms_user_dept.username', auth()->user()->username)->leftJoin('ms_department', 'ms_user_dept.department_id', '=', 'ms_department.department_id')->get(['ms_user_dept.department_id', 'ms_department.department_name'])->unique('department_id');
        return view('pages.delivery-messenger.index', compact('categories', 'companies', 'departments'));
    }

    public function setup()
    {
        return view('pages.delivery-messenger.setup', ['categories' => MsDeliveryCategory::whereNull('deleted_at')->orderBy('deliveryreq_category_name')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['deliveryreq_categoryid' => 'required|string|max:50|unique:pgsql5.ms_delivery_category,deliveryreq_categoryid', 'deliveryreq_category_name' => 'required|string|max:100', 'status' => 'required|in:A,I']);
        MsDeliveryCategory::create($data + ['created_by' => $request->user()->username, 'updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Kategori berhasil ditambahkan.']);
    }

    public function updateCategory(Request $request, int $id)
    {
        $data = $request->validate(['deliveryreq_category_name' => 'required|string|max:100', 'status' => 'required|in:A,I']);
        $category = MsDeliveryCategory::whereNull('deleted_at')->findOrFail($id);
        $category->update($data + ['updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Kategori berhasil diperbarui.']);
    }

    public function updateCategoryStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:A,I']);
        $category = MsDeliveryCategory::whereNull('deleted_at')->findOrFail($id);
        $category->update(['status' => $data['status'], 'updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Status kategori berhasil diperbarui.', 'status' => $category->status]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['deliveryreqdate' => 'required|date', 'deliveryreq_categoryid' => 'required|string|max:50', 'deliveryreq_descr' => 'nullable|string', 'details' => 'required|array|min:1', 'details.*.deliveryreq_penerima' => 'required|string', 'details.*.deliveryreq_address' => 'required|string', 'details.*.deliveryreq_refnbr' => 'nullable|string|max:100', 'details.*.deliveryreq_descr' => 'nullable|string']);
        if (!MsDeliveryCategory::where('deliveryreq_categoryid', $data['deliveryreq_categoryid'])->where('status', 'A')->whereNull('deleted_at')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['deliveryreq_categoryid' => 'Kategori tidak tersedia.']);
        $user = $request->user();
        $number = $this->nextDeliveryNumber($user->username);
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($data, $user, $number) {
            $audit = ['created_by' => $user->username, 'updated_by' => $user->username];
            $identity = ['deliveryreqid' => $number, 'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id, 'user_peminta' => $user->username];
            TrDeliveryRequest::create($audit + $identity + ['deliveryreqdate' => $data['deliveryreqdate'], 'deliveryreq_categoryid' => $data['deliveryreq_categoryid'], 'deliveryreq_descr' => $data['deliveryreq_descr'] ?? null, 'status' => 'H']);
            foreach ($data['details'] as $index => $detail) TrDeliveryRequestDetail::create($audit + $identity + $detail + ['deliveryreqno' => $index + 1, 'status' => 'H']);
        });
        return response()->json(['message' => 'Delivery berhasil dibuat.', 'docid' => $number]);
    }

    public function events(Request $request)
    {
        $input = $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $rows = TrDeliveryRequest::query()->whereNull('deleted_at')->whereDate('deliveryreqdate', '>=', $input['start'])
            ->whereDate('deliveryreqdate', '<', $input['end'])->orderBy('deliveryreqdate')->get();
        $categories = MsDeliveryCategory::whereIn('deliveryreq_categoryid', $rows->pluck('deliveryreq_categoryid')->filter()->unique())
            ->pluck('deliveryreq_category_name', 'deliveryreq_categoryid');
        return response()->json($rows->map(fn ($row) => [
            'id' => $row->id, 'title' => ($row->deliveryreqid ?: 'Delivery').' - '.($categories[$row->deliveryreq_categoryid] ?? 'Pengiriman'),
            'start' => $row->deliveryreqdate->format('Y-m-d'), 'allDay' => true,
            'extendedProps' => ['requester' => $row->user_peminta, 'status' => $row->status, 'description' => $row->deliveryreq_descr],
        ])->values());
    }

    public function show(int $id)
    {
        $header = TrDeliveryRequest::whereNull('deleted_at')->findOrFail($id);
        $category = MsDeliveryCategory::where('deliveryreq_categoryid', $header->deliveryreq_categoryid)->value('deliveryreq_category_name');
        $details = $header->deliveryreqid ? TrDeliveryRequestDetail::where('deliveryreqid', $header->deliveryreqid)->whereNull('deleted_at')->orderBy('deliveryreqno')->orderBy('id')
            ->get(['deliveryreqno', 'deliveryreq_refnbr', 'deliveryreq_penerima', 'deliveryreq_address', 'deliveryreq_descr', 'status', 'status_pekerjaan', 'pic_delivery']) : collect();
        $timeline = \App\Models\TrApproval::where('refnbr', $header->deliveryreqid)->where('aprv_doctype', 'DLV')->orderBy('aprv_leveling')->get(['aprv_leveling', 'aprv_name', 'aprv_username', 'status', 'aprv_datebefore', 'aprv_dateafter']);
        return response()->json(['header' => $header, 'category' => $category, 'details' => $details, 'timeline' => $timeline, 'can_submit' => $header->status === 'H' && $header->created_by === auth()->user()->username]);
    }

    public function submitApproval(Request $request, int $id)
    {
        $user = $request->user();
        $iam = \Illuminate\Support\Facades\DB::connection('pgsql2');
        $iam->beginTransaction();
        try {
            $document = \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($id, $user) {
                $header = TrDeliveryRequest::whereNull('deleted_at')->whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($header->created_by === $user->username, 403);
                abort_unless($header->status === 'H', 422, 'Hanya dokumen Draft yang dapat dikirim untuk approval.');
                abort_unless(TrDeliveryRequestDetail::where('deliveryreqid', $header->deliveryreqid)->whereNull('deleted_at')->exists(), 422, 'Detail pengiriman belum tersedia.');
                app(ApprovalController::class)->generateForDocument($header->deliveryreqid, 'DLV', $header->cpny_id, $header->department_id, $user->username);
                $header->update(['status' => 'P', 'updated_by' => $user->username]);
                return $header;
            });
            $iam->commit();
        } catch (\Throwable $e) {
            if ($iam->transactionLevel()) $iam->rollBack();
            throw $e;
        }
        return response()->json(['message' => 'Delivery '.$document->deliveryreqid.' berhasil dikirim untuk approval.']);
    }
}
