<?php

namespace App\Http\Controllers;

use App\Models\MsDeliveryCategory;
use App\Models\TrDeliveryRequest;
use App\Models\TrDeliveryRequestDetail;
use Illuminate\Http\Request;

class DeliveryMessengerController extends Controller
{
    use \App\Http\Controllers\Traits\HasAutonbr;

    private function decodeDocumentId(string $hash): int
    {
        $ids = \Vinkla\Hashids\Facades\Hashids::decode($hash);
        abort_unless(count($ids) === 1 && \Vinkla\Hashids\Facades\Hashids::encode($ids[0]) === $hash, 404);
        return (int) $ids[0];
    }

    private function nextDeliveryNumber(string $username): string
    {
        $now = now('Asia/Jakarta');
        $year = (int) $now->year;
        $month = $now->format('m');
        return \Illuminate\Support\Facades\DB::connection('pgsql2')->transaction(function () use ($year, $month, $username) {
            \Illuminate\Support\Facades\DB::connection('pgsql2')->select('select pg_advisory_xact_lock(hashtext(?))', ['delivery_autonbr_'.$year.'_'.$month]);
            do {
                $auto = $this->nextAutonbr('DLV', $year, $month, $username, 'Delivery Messenger');
                if ($auto['next'] > 9999) throw \Illuminate\Validation\ValidationException::withMessages(['number' => 'Nomor Delivery untuk bulan ini sudah penuh.']);
                $number = 'DLV'.substr((string) $year, -2).$month.sprintf('%04d', $auto['next']);
            } while (TrDeliveryRequest::where('deliveryreqid', $number)->exists());
            return $number;
        });
    }
    public function listing(Request $request)
    {
        $input = $request->validate(['search' => 'nullable|string|max:100', 'status' => 'nullable|in:H,P,D,R,C']);
        $base = TrDeliveryRequest::whereNull('deleted_at')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<>', 'X'))->when($input['search'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w->where('deliveryreqid', 'ilike', '%'.$search.'%')->orWhere('user_peminta', 'ilike', '%'.$search.'%')->orWhere('deliveryreq_descr', 'ilike', '%'.$search.'%')));
        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $rows = (clone $base)->when($input['status'] ?? null, fn ($q, $status) => $q->where('status', $status))->orderByDesc('deliveryreqdate')->orderByDesc('id')->paginate(15);
        $categories = MsDeliveryCategory::whereIn('deliveryreq_categoryid', $rows->pluck('deliveryreq_categoryid')->filter()->unique())->pluck('deliveryreq_category_name', 'deliveryreq_categoryid');
        $rows->getCollection()->transform(fn ($row) => ['id' => \Vinkla\Hashids\Facades\Hashids::encode($row->id), 'docid' => $row->deliveryreqid, 'date' => $row->deliveryreqdate?->format('Y-m-d'), 'category' => $categories[$row->deliveryreq_categoryid] ?? $row->deliveryreq_categoryid, 'requester' => $row->user_peminta, 'description' => $row->deliveryreq_descr, 'status' => $row->status]);
        return response()->json($rows->toArray() + ['counts' => ['all' => $counts->sum(), 'H' => (int) ($counts['H'] ?? 0), 'P' => (int) ($counts['P'] ?? 0), 'D' => (int) ($counts['D'] ?? 0), 'R' => (int) ($counts['R'] ?? 0), 'C' => (int) ($counts['C'] ?? 0)]]);
    }

    public function importTemplate()
    {
        return response()->streamDownload(function () {
            $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Delivery');
            $sheet->fromArray([
                ['schedule_date', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'],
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
        try {
            $worksheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath())->getActiveSheet();
            $sheet = $worksheet->toArray(null, true, true, false);
            foreach ($sheet as $index => &$values) {
                if ($index === 0) continue;
                $cell = $worksheet->getCell('A'.($index + 1));
                if (is_numeric($cell->getValue()) && \PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
                    $values[0] = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($cell->getValue())->format('Y-m-d');
                }
            }
            unset($values);
        }
        catch (\Throwable $e) { throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'File tidak dapat dibaca. Gunakan template Excel.']); }
        $expected = ['schedule_date', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'];
        $previous = ['tanggal', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'];
        $legacy = ['tanggal', 'kode_kategori', 'keterangan', 'penerima', 'alamat', 'referensi', 'keterangan_detail'];
        $header = array_map(fn ($v) => mb_strtolower(trim((string) $v)), array_shift($sheet) ?? []);
        while (count($header) && end($header) === '') array_pop($header);
        if ($header !== $expected && $header !== $previous && $header !== $legacy) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Kolom file tidak sesuai template.']);
        $rows = [];
        foreach ($sheet as $i => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
            if ($header === $expected || $header === $previous) array_splice($row, 1, 0, [null]);
            $row = array_pad($row, 7, null); $date = trim((string) $row[0]);
            $validDate = \DateTime::createFromFormat('!Y-m-d', $date);
            if (!$validDate || $validDate->format('Y-m-d') !== $date || !trim((string) $row[3]) || !trim((string) $row[4]) || mb_strlen((string) $row[5]) > 100) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Baris '.($i + 2).' tidak valid. Pastikan tanggal YYYY-MM-DD, penerima dan alamat terisi, serta referensi maksimal 100 karakter.']);
            $rows[] = $row;
        }
        if (!$rows) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'File tidak berisi data.']);
        if (count($rows) > 1000) throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Maksimal 1.000 baris per import.']);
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
            TrDeliveryRequest::create($identity + ['deliveryreqdate' => now('Asia/Jakarta')->toDateString(), 'deliveryreq_categoryid' => $request->category, 'deliveryreq_descr' => $first[2]]);
            foreach ($preview['rows'] as $index => $row) {
                $description = collect([$row[2] ?? null, $row[6] ?? null])->filter(fn ($value) => trim((string) $value) !== '')->unique()->implode(' — ');
                TrDeliveryRequestDetail::create($identity + ['deliveryreqno' => $index + 1, 'schedule_date' => trim((string) $row[0]), 'deliveryreq_penerima' => trim((string) $row[3]), 'deliveryreq_address' => trim((string) $row[4]), 'deliveryreq_refnbr' => $row[5], 'deliveryreq_descr' => $description ?: null]);
            }
        });
        } catch (\Throwable $e) { if (!($e instanceof \Illuminate\Validation\ValidationException && isset($e->errors()['file']) && $e->errors()['file'][0] === 'Preview ini sudah digunakan.')) { \Illuminate\Support\Facades\Cache::forget('delivery-import-used-'.$preview['token']); $request->session()->put('delivery_import', $preview); } throw $e; } finally { $lock->release(); }
        return response()->json(['message' => '1 dokumen dengan '.count($preview['rows']).' detail berhasil diimport.']);
    }
    private function canAssignMessenger(): bool
    {
        return \App\Models\SysUserRole::where('username', auth()->user()->username)
            ->where('role_id', 'ACCASIGNMSGR')->where('status', 'A')->exists();
    }

    private function canCheckMessenger(): bool
    {
        return \App\Models\SysUserRole::where('username', auth()->user()->username)
            ->where('role_id', 'ACCCHECKMSGR')->where('status', 'A')->exists();
    }

    public function deliveryJobs(Request $request)
    {
        abort_unless($this->canCheckMessenger(), 403);
        $input = $request->validate(['state' => 'nullable|in:pending,done']);
        $query = \Illuminate\Support\Facades\DB::connection('pgsql5')->table('tr_delivery_request_detail as d')
            ->join('tr_delivery_request as h', 'h.deliveryreqid', '=', 'd.deliveryreqid')
            ->where('h.status', 'C')->whereNull('h.deleted_at')->whereNull('d.deleted_at')
            ->where('d.pic_delivery', $request->user()->username);
        $pendingCount = (clone $query)->where(fn ($q) => $q->whereNull('d.status_pekerjaan')->orWhere('d.status_pekerjaan', '<>', 'C'))->count();
        $query->when(($input['state'] ?? 'pending') === 'done',
            fn ($q) => $q->where('d.status_pekerjaan', 'C'),
            fn ($q) => $q->where(fn ($q) => $q->whereNull('d.status_pekerjaan')->orWhere('d.status_pekerjaan', '<>', 'C')));
        $rows = $query->orderBy('d.schedule_date')->orderBy('d.id')->paginate(15, ['d.id', 'd.deliveryreqid', 'd.deliveryreq_penerima', 'd.deliveryreq_address', 'd.deliveryreq_descr', 'd.schedule_date', 'd.pic_delivery_datetime', 'd.deliveryreq_latitude', 'd.deliveryreq_longitude']);
        return response()->json($rows->toArray() + ['pending_count' => $pendingCount]);
    }

    public function completeDelivery(Request $request, int $id)
    {
        abort_unless($this->canCheckMessenger(), 403);
        $data = $request->validate(['latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180']);
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($request, $id, $data) {
            $detail = TrDeliveryRequestDetail::whereNull('deleted_at')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($detail->pic_delivery === $request->user()->username, 403);
            $header = TrDeliveryRequest::where('deliveryreqid', $detail->deliveryreqid)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            abort_unless($header->status === 'C', 422, 'Dokumen belum disetujui.');
            abort_if($detail->status_pekerjaan === 'C', 422, 'Pengiriman sudah diserahkan.');
            $now = now('Asia/Jakarta');
            $detail->update(['status_pekerjaan' => 'C', 'pic_delivery_datetime' => $now, 'deliveryreq_latitude' => $data['latitude'], 'deliveryreq_longitude' => $data['longitude'], 'completed_by' => $request->user()->username, 'completed_at' => $now, 'updated_by' => $request->user()->username]);
            $remaining = TrDeliveryRequestDetail::where('deliveryreqid', $header->deliveryreqid)->whereNull('deleted_at')->where(fn ($q) => $q->whereNull('status_pekerjaan')->orWhere('status_pekerjaan', '<>', 'C'))->exists();
            if (!$remaining) $header->update(['status_pekerjaan' => 'C', 'updated_by' => $request->user()->username]);
        });
        return response()->json(['message' => 'Pengiriman berhasil ditandai sudah diserahkan.']);
    }

    public function assignList(Request $request)
    {
        abort_unless($this->canAssignMessenger(), 403);
        $input = $request->validate(['search' => 'nullable|string|max:100', 'assignment' => 'nullable|in:unassigned,assigned,done']);
        $search = $input['search'] ?? null;
        $assignment = $input['assignment'] ?? 'unassigned';
        $query = \Illuminate\Support\Facades\DB::connection('pgsql5')->table('tr_delivery_request_detail as d')
            ->join('tr_delivery_request as h', 'h.deliveryreqid', '=', 'd.deliveryreqid')
            ->where('h.status', 'C')->whereNull('h.deleted_at')->whereNull('d.deleted_at')
            ->when($assignment === 'done', fn ($q) => $q->where('d.status_pekerjaan', 'C')->whereNotNull('d.pic_delivery_datetime'), function ($q) use ($assignment) {
                $q->where(fn ($q) => $q->whereNull('d.status_pekerjaan')->orWhere('d.status_pekerjaan', '<>', 'C')->orWhereNull('d.pic_delivery_datetime'));
                if ($assignment === 'assigned') {
                    $q->whereNotNull('d.pic_delivery')->whereRaw("TRIM(d.pic_delivery) <> ''");
                } else {
                    $q->where(fn ($q) => $q->whereNull('d.pic_delivery')->orWhereRaw("TRIM(d.pic_delivery) = ''"));
                }
            })
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('h.deliveryreqid', 'ilike', '%'.$search.'%')->orWhere('d.deliveryreq_penerima', 'ilike', '%'.$search.'%')->orWhere('d.deliveryreq_address', 'ilike', '%'.$search.'%')))
            ->select('d.id', 'd.deliveryreqid', 'd.deliveryreq_penerima', 'd.deliveryreq_address', 'd.schedule_date', 'd.pic_delivery', 'd.status_pekerjaan', 'd.pic_delivery_datetime', 'd.deliveryreq_latitude', 'd.deliveryreq_longitude')
            ->orderBy('d.schedule_date')->orderBy('d.id');
        return response()->json($query->paginate(15));
    }

    public function assignUsers()
    {
        abort_unless($this->canAssignMessenger(), 403);
        $usernames = \App\Models\SysUserRole::where('role_id', 'ACCCHECKMSGR')->where('status', 'A')->select('username');
        return response()->json(\App\Models\User::where('status', 'A')->whereIn('username', $usernames)->orderBy('name')->get(['username', 'name']));
    }

    public function assignMessenger(Request $request)
    {
        abort_unless($this->canAssignMessenger(), 403);
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|distinct',
            'username' => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::exists('pgsql2.ms_user', 'username')->where('status', 'A')],
        ]);
        if (!\App\Models\SysUserRole::where('username', $data['username'])->where('role_id', 'ACCCHECKMSGR')->where('status', 'A')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['username' => 'PIC harus memiliki role messenger yang aktif.']);
        }
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($data, $request) {
            $details = TrDeliveryRequestDetail::whereIn('id', $data['ids'])->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->get();
            abort_unless($details->count() === count($data['ids']), 422, 'Sebagian detail tidak tersedia. Muat ulang daftar.');
            $documents = $details->pluck('deliveryreqid')->unique()->sort()->values();
            $headers = TrDeliveryRequest::whereIn('deliveryreqid', $documents)->whereNull('deleted_at')->orderBy('deliveryreqid')->lockForUpdate()->get();
            abort_unless($headers->count() === $documents->count() && $headers->every(fn ($header) => $header->status === 'C'), 422, 'Hanya dokumen yang sudah disetujui yang dapat ditugaskan.');
            abort_if($details->contains(fn ($detail) => $detail->status_pekerjaan === 'C' && $detail->pic_delivery_datetime !== null), 422, 'Pengiriman yang sudah selesai tidak dapat diubah penugasannya.');
            foreach ($headers as $header) {
                if ($header->status_pekerjaan !== 'C') {
                    $header->update(['status_pekerjaan' => 'P', 'updated_by' => $request->user()->username]);
                }
            }
            foreach ($details as $detail) {
                $detail->update(['pic_delivery' => $data['username'], 'status_pekerjaan' => trim((string) $detail->pic_delivery) === '' ? 'P' : ($detail->status_pekerjaan ?: 'P'), 'updated_by' => $request->user()->username]);
            }
        });
        return response()->json(['message' => 'Messenger berhasil ditugaskan.']);
    }

    public function index()
    {
        $categories = MsDeliveryCategory::where('status', 'A')->whereNull('deleted_at')->orderBy('deliveryreq_category_name')->get();
        $companies = \App\Models\Usercpny::where('ms_user_cpny.username', auth()->user()->username)->leftJoin('ms_company', 'ms_user_cpny.cpny_id', '=', 'ms_company.cpny_id')->get(['ms_user_cpny.cpny_id', 'ms_company.cpny_name'])->unique('cpny_id');
        $departments = \App\Models\Userdept::where('ms_user_dept.username', auth()->user()->username)->leftJoin('ms_department', 'ms_user_dept.department_id', '=', 'ms_department.department_id')->get(['ms_user_dept.department_id', 'ms_department.department_name'])->unique('department_id');
        return view('pages.delivery-messenger.index', compact('categories', 'companies', 'departments'))->with('canAssignMessenger', $this->canAssignMessenger())->with('canCheckMessenger', $this->canCheckMessenger());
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
        $data = $request->validate(['deliveryreqdate' => 'required|date', 'deliveryreq_categoryid' => 'required|string|max:50', 'deliveryreq_descr' => 'nullable|string', 'details' => 'required|array|min:1', 'details.*.deliveryreq_penerima' => 'required|string', 'details.*.deliveryreq_address' => 'required|string', 'details.*.deliveryreq_refnbr' => 'nullable|string|max:100', 'details.*.deliveryreq_descr' => 'nullable|string', 'details.*.schedule_date' => 'nullable|date']);
        if (!MsDeliveryCategory::where('deliveryreq_categoryid', $data['deliveryreq_categoryid'])->where('status', 'A')->whereNull('deleted_at')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['deliveryreq_categoryid' => 'Kategori tidak tersedia.']);
        $user = $request->user();
        $number = $this->nextDeliveryNumber($user->username);
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($data, $user, $number) {
            $audit = ['created_by' => $user->username, 'updated_by' => $user->username];
            $identity = ['deliveryreqid' => $number, 'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id, 'user_peminta' => $user->username];
            TrDeliveryRequest::create($audit + $identity + ['deliveryreqdate' => now('Asia/Jakarta')->toDateString(), 'deliveryreq_categoryid' => $data['deliveryreq_categoryid'], 'deliveryreq_descr' => $data['deliveryreq_descr'] ?? null, 'status' => 'H']);
            foreach ($data['details'] as $index => $detail) TrDeliveryRequestDetail::create($audit + $identity + $detail + ['deliveryreqno' => $index + 1, 'status' => 'H']);
        });
        return response()->json(['message' => 'Delivery berhasil dibuat.', 'docid' => $number]);
    }

    public function events(Request $request)
    {
        $input = $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $rows = \Illuminate\Support\Facades\DB::connection('pgsql5')->table('tr_delivery_request_detail as d')
            ->join('tr_delivery_request as h', 'h.deliveryreqid', '=', 'd.deliveryreqid')
            ->whereNull('d.deleted_at')->whereNull('h.deleted_at')->where(fn ($q) => $q->whereNull('h.status')->orWhere('h.status', '<>', 'X'))->whereDate('d.schedule_date', '>=', $input['start'])->whereDate('d.schedule_date', '<', $input['end'])
            ->select('h.id', 'h.deliveryreqid', 'h.user_peminta', 'h.status', 'd.schedule_date')
            ->selectRaw('COUNT(*) as detail_count')->groupBy('h.id', 'h.deliveryreqid', 'h.user_peminta', 'h.status', 'd.schedule_date')->orderBy('d.schedule_date')->get();
        return response()->json($rows->map(fn ($row) => [
            'id' => \Vinkla\Hashids\Facades\Hashids::encode($row->id), 'title' => ($row->deliveryreqid ?: 'Delivery').' ('.$row->detail_count.' penerima)',
            'start' => $row->schedule_date, 'allDay' => true,
            'extendedProps' => ['requester' => $row->user_peminta, 'status' => $row->status],
        ])->values());
    }

    public function showPage(string $hash)
    {
        $this->decodeDocumentId($hash);
        return $this->index()->with('initialDeliveryHash', $hash);
    }

    public function show(string $hash)
    {
        $header = TrDeliveryRequest::whereNull('deleted_at')->findOrFail($this->decodeDocumentId($hash));
        $category = MsDeliveryCategory::where('deliveryreq_categoryid', $header->deliveryreq_categoryid)->value('deliveryreq_category_name');
        $details = $header->deliveryreqid ? TrDeliveryRequestDetail::where('deliveryreqid', $header->deliveryreqid)->whereNull('deleted_at')->orderBy('deliveryreqno')->orderBy('id')
            ->get(['deliveryreqno', 'deliveryreq_refnbr', 'deliveryreq_penerima', 'deliveryreq_address', 'schedule_date', 'deliveryreq_descr', 'status', 'status_pekerjaan', 'pic_delivery', 'pic_delivery_datetime', 'deliveryreq_latitude', 'deliveryreq_longitude']) : collect();
        $timeline = \App\Models\TrApproval::where('refnbr', $header->deliveryreqid)->where('aprv_doctype', 'DLV')->orderBy('aprv_leveling')->get(['aprv_leveling', 'aprv_name', 'aprv_username', 'status', 'aprv_datebefore', 'aprv_dateafter']);
        $headerData = $header->toArray();
        $headerData['id'] = $hash;
        $canApprove = false;
        if ($header->status === 'P') {
            $pending = $timeline->where('status', 'P');
            $active = $pending->first(fn ($line) => $line->aprv_datebefore !== null) ?: $pending->sortBy(fn ($line) => (float) $line->aprv_leveling)->first();
            $canApprove = $active && in_array(strtolower(auth()->user()->username), app(ApprovalController::class)->normalizeApproverList($active->aprv_username), true);
        }
        return response()->json(['header' => $headerData, 'category' => $category, 'details' => $details, 'timeline' => $timeline, 'can_submit' => in_array($header->status, ['H', 'D'], true) && $header->created_by === auth()->user()->username, 'can_cancel' => in_array($header->status, ['H', 'D'], true) && $header->created_by === auth()->user()->username, 'can_approve' => $canApprove]);
    }

    public function cancel(Request $request, string $hash)
    {
        $id = $this->decodeDocumentId($hash);
        $user = $request->user();
        $iam = \Illuminate\Support\Facades\DB::connection('pgsql2');
        $iam->beginTransaction();
        try {
            \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($id, $user) {
                $header = TrDeliveryRequest::whereNull('deleted_at')->whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($header->created_by === $user->username, 403);
                abort_unless(in_array($header->status, ['H', 'D'], true), 422, 'Hanya dokumen Draft atau Revise yang dapat dibatalkan.');
                \App\Models\TrApproval::where('refnbr', $header->deliveryreqid)->where('aprv_doctype', 'DLV')->where('status', 'P')->update(['status' => 'X', 'updated_by' => $user->username]);
                $header->update(['status' => 'X', 'updated_by' => $user->username]);
            });
            $iam->commit();
        } catch (\Throwable $e) {
            if ($iam->transactionLevel()) $iam->rollBack();
            throw $e;
        }
        return response()->json(['message' => 'Dokumen berhasil dibatalkan.']);
    }

    public function submitApproval(Request $request, string $hash)
    {
        $id = $this->decodeDocumentId($hash);
        $user = $request->user();
        $iam = \Illuminate\Support\Facades\DB::connection('pgsql2');
        $iam->beginTransaction();
        try {
            $document = \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($id, $user) {
                $header = TrDeliveryRequest::whereNull('deleted_at')->whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($header->created_by === $user->username, 403);
                abort_unless(in_array($header->status, ['H', 'D'], true), 422, 'Hanya dokumen Draft atau Revise yang dapat dikirim untuk approval.');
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

    public function approvalAction(Request $request, string $hash, string $action)
    {
        $data = $request->validate(['comment' => $action === 'approve' ? 'nullable|string|max:2000' : 'required|string|max:2000']);
        $id = $this->decodeDocumentId($hash);
        $user = $request->user();
        $iam = \Illuminate\Support\Facades\DB::connection('pgsql2');
        $iam->beginTransaction();
        try {
            \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($id, $user, $action, $data) {
                $header = TrDeliveryRequest::whereNull('deleted_at')->whereKey($id)->lockForUpdate()->firstOrFail();
                abort_unless($header->status === 'P', 422, 'Dokumen tidak sedang menunggu approval.');
                $approval = app(ApprovalController::class);
                [$allowed, $current, $message] = $approval->assertUserCanAct($header->deliveryreqid, 'DLV', $action, $user->username);
                abort_unless($allowed, 403, $message ?: 'Anda bukan approver aktif.');
                $update = function ($ref, $now) use ($header, $user, $action) {
                    $header->update(['status' => ['approve' => 'C', 'revise' => 'D', 'reject' => 'R'][$action], 'updated_by' => $user->username, 'updated_at' => $now]);
                };
                $result = match ($action) {
                    'approve' => $approval->approveStep($header->deliveryreqid, 'DLV', $user->username, $user->name ?: $user->username, $update),
                    'revise' => $approval->reviseStep($header->deliveryreqid, 'DLV', $user->username, $user->name ?: $user->username, $update, true),
                    'reject' => $approval->rejectStep($header->deliveryreqid, 'DLV', $user->username, $user->name ?: $user->username, $update),
                    default => abort(404),
                };
                abort_unless($result['ok'], 422, $result['message'] ?? 'Approval gagal diproses.');
                if ($action !== 'approve') \App\Models\TrApproval::whereKey($current->id)->update(['aprv_purpose' => trim($data['comment'])]);
            });
            $iam->commit();
        } catch (\Throwable $e) {
            if ($iam->transactionLevel()) $iam->rollBack();
            throw $e;
        }
        return response()->json(['message' => 'Approval berhasil diproses.']);
    }
}
