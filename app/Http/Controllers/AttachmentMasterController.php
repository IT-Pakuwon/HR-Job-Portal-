<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\UploadsVplAttachment;
use App\Models\Attachment;
use App\Models\MsCompany;
use App\Models\MsParkingKendaraan;
use App\Models\TrAttachment;
use App\Models\TrParkingRegistrationDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttachmentMasterController extends Controller
{
    use UploadsVplAttachment;

    // Legacy `attachment` (mysql2) rows merged into this list: VPL (VP*) and Project Task (TSK*) only.
    private function legacyScope($query)
    {
        return $query->where(function ($w) {
            $w->where('docid', 'like', 'VP%')->orWhere('docid', 'like', 'TSK%');
        });
    }

    public function index()
    {
        $companies = MsCompany::query()
            ->select('cpny_id', 'cpny_name')
            ->where('status', 'A')
            ->whereNull('deleted_at')
            ->orderBy('cpny_name')
            ->get();

        // DISTINCT over the whole table is slow, so cache the list briefly.
        $doctypes = Cache::remember('attachments-master.doctypes', 600, fn () => TrAttachment::query()
            ->whereNotNull('doctype')
            ->where('doctype', '<>', '')
            ->distinct()
            ->orderBy('doctype')
            ->pluck('doctype')
            ->all());

        $legacyDoctypes = Cache::remember('attachments-master.legacy-doctypes', 600, fn () => $this->legacyScope(Attachment::query())
            ->selectRaw('distinct substring(docid, 1, 3) as dt')
            ->pluck('dt')
            ->all());

        $doctypes = collect($doctypes)->merge($legacyDoctypes)->unique()->sort()->values()->all();

        return view('pages.attachmentsmaster.attachmentsmaster', compact('companies', 'doctypes'));
    }

    public function json(Request $request)
    {
        $cpnyId = (string) $request->get('cpny_id', '');
        $doctype = trim((string) $request->get('doctype', ''));
        $q = trim((string) $request->get('q', ''));
        $dtSearch = trim((string) data_get($request->get('search'), 'value', ''));
        $terms = array_values(array_filter([$q, $dtSearch], fn ($t) => $t !== ''));

        $dir = data_get($request->get('order'), '0.dir') === 'asc' ? 'asc' : 'desc';
        $colIdx = (int) data_get($request->get('order'), '0.column', -1);

        // ---- New: tr_attachment (pgsql2) ----
        $query = TrAttachment::query()
            ->select([
                'id', 'refnbr', 'doctype', 'attachment_date', 'cpny_id', 'department_id',
                'attachment_name', 'folder', 'filename', 'filesize', 'extention', 'status',
            ]);

        if ($cpnyId !== '') {
            $query->where('cpny_id', $cpnyId);
        }

        if ($doctype !== '') {
            $query->where('doctype', $doctype);
        }

        foreach ($terms as $term) {
            $query->where(function ($w) use ($term) {
                $w->where('refnbr', 'ilike', '%'.$term.'%')
                    ->orWhere('doctype', 'ilike', '%'.$term.'%')
                    ->orWhere('attachment_name', 'ilike', '%'.$term.'%')
                    ->orWhere('filename', 'ilike', '%'.$term.'%')
                    ->orWhere('folder', 'ilike', '%'.$term.'%')
                    ->orWhere('department_id', 'ilike', '%'.$term.'%')
                    ->orWhere('extention', 'ilike', '%'.$term.'%');
            });
        }

        // ---- Legacy: attachment (mysql2), VPL + TSK only. No company on this table. ----
        $legacy = $this->legacyScope(Attachment::query())
            ->select(['id', 'docid', 'name', 'attachfile', 'extention', 'status', 'created_at']);

        $legacyEnabled = $cpnyId === '';
        if ($doctype !== '') {
            $legacy->where('docid', 'like', $doctype.'%');
        }
        foreach ($terms as $term) {
            $legacy->where(function ($w) use ($term) {
                $w->where('docid', 'like', '%'.$term.'%')
                    ->orWhere('name', 'like', '%'.$term.'%')
                    ->orWhere('attachfile', 'like', '%'.$term.'%')
                    ->orWhere('extention', 'like', '%'.$term.'%');
            });
        }

        $totalNew = (clone $query)->count();
        $totalLegacy = $legacyEnabled ? (clone $legacy)->count() : 0;
        $total = $totalNew + $totalLegacy;

        // DataTables column index => DB column (0/1 are not orderable). Ordering applies within each source.
        $orderableNew = [
            2 => 'refnbr', 3 => 'doctype', 4 => 'attachment_date', 5 => 'cpny_id',
            6 => 'department_id', 7 => 'attachment_name', 8 => 'folder', 9 => 'filename',
            10 => 'filesize', 11 => 'extention', 12 => 'status',
        ];
        $orderableLegacy = [
            2 => 'docid', 3 => 'docid', 4 => 'created_at', 7 => 'name', 8 => 'attachfile',
            9 => 'attachfile', 11 => 'extention', 12 => 'status',
        ];

        if ($col = ($orderableNew[$colIdx] ?? null)) {
            $query->orderBy($col, $dir)->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }
        if ($col = ($orderableLegacy[$colIdx] ?? null)) {
            $legacy->orderBy($col, $dir)->orderByDesc('id');
        } else {
            $legacy->orderByDesc('id');
        }

        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 10);
        $length = $length < 0 ? 50000 : min($length, 50000); // -1 = export all

        // New rows first, then legacy rows.
        $newRows = collect();
        if ($start < $totalNew) {
            $take = min($length, $totalNew - $start);
            $newRows = $query->offset($start)->limit($take)->get()->map(fn ($row) => [
                'id' => $row->id,
                'source' => 'new',
                'refnbr' => $row->refnbr,
                'doctype' => $row->doctype,
                'attachment_date' => $row->attachment_date ? date('Y-m-d', strtotime($row->attachment_date)) : null,
                'cpny_id' => $row->cpny_id,
                'department_id' => $row->department_id,
                'attachment_name' => $row->attachment_name,
                'folder' => $row->folder,
                'filename' => $row->filename,
                'filesize' => $row->filesize,
                'extention' => $row->extention,
                'status' => $row->status,
                'can_open' => !empty($row->folder) && !empty($row->filename),
            ]);
        }

        $legacyRows = collect();
        $remaining = $length - $newRows->count();
        if ($legacyEnabled && $remaining > 0) {
            $legacyRows = $legacy->offset(max(0, $start - $totalNew))->limit($remaining)->get()
                ->map(function ($row) {
                    $file = (string) $row->attachfile;
                    $inGcs = str_contains($file, '/');

                    return [
                        'id' => $row->id,
                        'source' => 'legacy',
                        'refnbr' => $row->docid,
                        'doctype' => substr((string) $row->docid, 0, 3),
                        'attachment_date' => $row->created_at ? date('Y-m-d', strtotime($row->created_at)) : null,
                        'cpny_id' => null,
                        'department_id' => null,
                        'attachment_name' => $row->name,
                        'folder' => $inGcs ? dirname($file) : null,
                        'filename' => $inGcs ? basename($file) : $file,
                        'filesize' => null,
                        'extention' => $row->extention,
                        'status' => $row->status,
                        'can_open' => $inGcs, // GCS-backed (VPL); local-disk files have no viewer
                    ];
                });
        }

        return response()->json([
            'draw' => (int) $request->get('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $newRows->concat($legacyRows)->values(),
        ]);
    }

    public function toggleStatus(Request $request, $id)
    {
        $loginUser = Auth::user();

        if ($request->get('source') === 'legacy') {
            $row = $this->legacyScope(Attachment::query())->findOrFail($id);
            $row->status = $request->status;
            $row->save();
        } else {
            $row = TrAttachment::findOrFail($id);
            $row->update([
                'status' => $request->status,
                'updated_by' => $loginUser->username ?? 'system',
            ]);
        }

        return response()->json(['message' => 'Status updated']);
    }

    public function viewMasterAttachment(int $id)
    {
        $row = TrAttachment::findOrFail($id);
        abort_if(empty($row->folder) || empty($row->filename), 404);

        return redirect()->away($this->vplAttachmentBucket()
            ->object(rtrim($row->folder, '/').'/'.$row->filename)
            ->signedUrl(now()->addMinutes(10), ['version' => 'v4']));
    }

    public function replaceMasterAttachment(Request $request, int $id)
    {
        $request->validate([
            'source' => ['required', 'in:new,legacy'],
            'attachment' => ['required', 'file', 'max:10240'],
        ]);

        $isLegacy = $request->input('source') === 'legacy';
        $row = $isLegacy
            ? $this->legacyScope(Attachment::query())->findOrFail($id)
            : TrAttachment::findOrFail($id);
        $file = $request->file('attachment');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== '' && !preg_match('/\A[a-z0-9]{1,16}\z/', $extension)) {
            return response()->json(['message' => 'Ekstensi file tidak valid.'], 422);
        }

        $filename = Str::random(40).($extension !== '' ? '.'.$extension : '');
        $legacyPath = $isLegacy ? (string) $row->attachfile : '';
        $isLegacyLocal = $isLegacy && !str_contains($legacyPath, '/');

        if ($isLegacyLocal) {
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];
            if (!in_array($extension, $allowed, true)) {
                return response()->json(['message' => 'Jenis file ini tidak didukung untuk attachment legacy lokal.'], 422);
            }
            if (!$row->created_at) {
                return response()->json(['message' => 'Tahun attachment legacy tidak tersedia.'], 422);
            }
            $folder = public_path('attachments/'.$row->created_at->format('Y'));
            if (!is_dir($folder)) {
                return response()->json(['message' => 'Folder attachment legacy tidak ditemukan.'], 422);
            }
            $file->move($folder, $filename);
            $row->attachfile = $filename;
            $row->extention = $extension;
            $row->save();
        } else {
            $folder = $isLegacy ? dirname($legacyPath) : trim((string) $row->folder, '/');
            if ($folder === '' || $folder === '.') {
                return response()->json(['message' => 'Folder attachment tidak tersedia.'], 422);
            }
            $path = rtrim($folder, '/').'/'.$filename;
            $stream = fopen($file->getPathname(), 'r');
            try {
                $this->vplAttachmentBucket()->upload($stream, [
                    'name' => $path,
                    'predefinedAcl' => 'private',
                    'metadata' => [
                        'contentType' => $file->getMimeType(),
                        'metadata' => [
                            'original-name' => str_replace(['%', '\\', '/'], '', $file->getClientOriginalName()),
                        ],
                    ],
                ]);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($isLegacy) {
                $row->attachfile = $path;
                $row->extention = $extension;
                $row->save();
            } else {
                $row->update([
                    'filename' => $filename,
                    'filesize' => $file->getSize(),
                    'extention' => $extension,
                    'updated_by' => $request->user()->username,
                ]);
            }
        }

        return response()->json(['message' => 'Attachment berhasil diperbarui.']);
    }

    public function parkingJson(Request $request)
    {
        $query = TrParkingRegistrationDetail::query()->whereNull('deleted_at');
        $total = (clone $query)->count();
        $search = trim((string) data_get($request->input('search'), 'value', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('docid', 'ilike', '%'.$search.'%')
                    ->orWhere('nopol', 'ilike', '%'.$search.'%')
                    ->orWhere('username', 'ilike', '%'.$search.'%')
                    ->orWhere('nama', 'ilike', '%'.$search.'%');
            });
        }

        $filtered = (clone $query)->count();
        $columns = [1 => 'docid', 2 => 'nopol', 3 => 'username'];
        $order = $columns[(int) data_get($request->input('order'), '0.column', 0)] ?? 'id';
        $direction = data_get($request->input('order'), '0.dir') === 'asc' ? 'asc' : 'desc';
        $length = max(1, min((int) $request->input('length', 10), 100));

        $rows = $query->orderBy($order, $direction)->orderByDesc('id')
            ->offset(max(0, (int) $request->input('start', 0)))
            ->limit($length)
            ->get(['id', 'docid', 'nopol', 'username', 'nama', 'attach_stnk', 'attach_idcard', 'attach_bukti_bayar'])
            ->map(fn ($row) => [
                'id' => $row->id,
                'docid' => $row->docid,
                'nopol' => $row->nopol,
                'username' => $row->username,
                'nama' => $row->nama,
                'attach_stnk' => !empty($row->attach_stnk),
                'attach_idcard' => !empty($row->attach_idcard),
                'attach_bukti_bayar' => !empty($row->attach_bukti_bayar),
            ]);

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $rows,
        ]);
    }

    public function viewParkingAttachment(int $id, string $type)
    {
        $columns = ['stnk' => 'attach_stnk', 'idcard' => 'attach_idcard', 'bukti_bayar' => 'attach_bukti_bayar'];
        abort_unless(isset($columns[$type]), 404);
        $detail = TrParkingRegistrationDetail::whereNull('deleted_at')->findOrFail($id);
        $path = $detail->{$columns[$type]};
        abort_if(empty($path), 404);

        return redirect()->away($this->vplAttachmentBucket()->object($path)->signedUrl(
            now()->addMinutes(10),
            ['version' => 'v4']
        ));
    }

    public function updateParkingAttachments(Request $request, int $id)
    {
        $request->validate([
            'attach_stnk' => ['nullable', 'file', 'max:10240'],
            'attach_idcard' => ['nullable', 'file', 'max:10240'],
            'attach_bukti_bayar' => ['nullable', 'file', 'max:10240'],
        ]);

        $fields = ['attach_stnk' => 'STNK', 'attach_idcard' => 'IDCARD', 'attach_bukti_bayar' => 'BUKTIBAYAR'];
        if (!collect(array_keys($fields))->contains(fn ($field) => $request->hasFile($field))) {
            return response()->json(['message' => 'Pilih minimal satu attachment untuk diperbarui.'], 422);
        }

        return DB::connection('pgsql5')->transaction(function () use ($request, $id, $fields) {
            $detail = TrParkingRegistrationDetail::whereNull('deleted_at')->lockForUpdate()->findOrFail($id);
            $plates = array_values(array_unique(array_filter(array_map(
                fn ($nopol) => strtoupper(preg_replace('/\s+/', '', trim((string) $nopol))),
                [$detail->nopol, strtoupper(trim((string) $detail->parking_type)) === 'CHANGENOPOL' ? $detail->nopol_lama : null]
            ))));

            if (empty($plates) || empty($detail->site_id_parking) || empty($detail->worker_type)) {
                return response()->json(['message' => 'Data kendaraan pada detail tidak lengkap.'], 422);
            }

            $query = MsParkingKendaraan::whereNull('deleted_at')
                ->where('site_id_parking', $detail->site_id_parking)
                ->where('worker_type', $detail->worker_type)
                ->whereIn(DB::raw("UPPER(REGEXP_REPLACE(TRIM(nopol), '\\s+', '', 'g'))"), $plates);

            $username = trim((string) $detail->username);
            $usernameParts = explode('|', $username, 2);
            $username = trim($usernameParts[0]);
            if ($username !== '' && !in_array(strtoupper($username), ['PARKING', 'OPRVEHICLES'], true)) {
                $query->where('username', $username);
            } elseif (trim((string) $detail->nama) !== '') {
                $query->where('nama', $detail->nama);
            } else {
                return response()->json(['message' => 'Nama atau username kendaraan tidak tersedia.'], 422);
            }

            $masters = $query->lockForUpdate()->limit(2)->get();
            if ($masters->count() !== 1) {
                return response()->json(['message' => $masters->isEmpty()
                    ? 'Master kendaraan tidak ditemukan. Attachment belum diperbarui.'
                    : 'Ditemukan lebih dari satu master kendaraan yang cocok. Attachment belum diperbarui.'], 422);
            }

            $bucket = $this->vplAttachmentBucket();
            $updates = [];
            foreach ($fields as $field => $type) {
                if (!$request->hasFile($field)) {
                    continue;
                }
                $file = $request->file($field);
                $extension = strtolower((string) $file->getClientOriginalExtension());
                $extension = preg_replace('/[^a-z0-9]/', '', $extension);
                $path = 'att-parking-registration/PKR/'.now()->year.'/'.$type.'_'.$detail->id.'_'.Str::random(32).($extension !== '' ? '.'.$extension : '');
                $stream = fopen($file->getPathname(), 'r');
                try {
                    $bucket->upload($stream, [
                        'name' => $path,
                        'predefinedAcl' => 'private',
                        'metadata' => [
                            'contentType' => $file->getMimeType(),
                            'metadata' => [
                                'original-name' => str_replace(['%', '\\', '/'], '', $file->getClientOriginalName()),
                                'docid' => (string) $detail->docid,
                                'type' => $type,
                                'created_by' => (string) $request->user()->username,
                            ],
                        ],
                    ]);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $updates[$field] = $path;
            }

            $updates['updated_by'] = $request->user()->username;
            $updates['updated_at'] = now();
            $detail->update($updates);
            $masters->first()->update($updates);

            return response()->json(['message' => 'Attachment parking berhasil diperbarui.']);
        });
    }

    public function viewLegacy(int $id)
    {
        $attach = $this->legacyScope(Attachment::query())->where('id', $id)->firstOrFail();
        abort_unless(str_contains((string) $attach->attachfile, '/'), 404);

        return redirect()->away($this->vplAttachmentBucket()->object($attach->attachfile)->signedUrl(
            now()->addMinutes(15),
            ['version' => 'v4']
        ));
    }

    public function delete($id)
    {
        $attachment = TrAttachment::findOrFail($id);

        // Build file path
        $filePath = public_path($attachment->folder.'/'.$attachment->filename);

        // Delete physical file if exists
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Delete database record
        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully.',
        ]);
    }
}
