<?php

namespace App\Http\Controllers;

use App\Models\TrEmailCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CustomerEmailController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->isPrimaryAdmin(), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);
        $length = min(max((int) $request->input('length', 10), 1), 100);
        $start = max((int) $request->input('start', 0), 0);
        $search = trim((string) $request->input('search.value', ''));
        $query = TrEmailCustomer::query();
        $total = (clone $query)->count();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['emailto', 'emailcc', 'subject', 'status_email'] as $field) {
                    $q->orWhere($field, 'ilike', '%'.$search.'%');
                }
            });
        }
        $filtered = (clone $query)->count();
        $rows = $query->orderByDesc('id')->offset($start)->limit($length)
            ->get(['id', 'emailto', 'emailcc', 'subject', 'status_email', 'created_at']);
        return response()->json(['draw' => (int) $request->input('draw', 1), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows]);
    }

    public function import(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']]);
        try {
            $reader = IOFactory::createReaderForFile($request->file('file')->getRealPath());
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($request->file('file')->getRealPath());
            $emails = [];
            $invalid = [];
            foreach ($sheet->getActiveSheet()->getRowIterator() as $row) {
                $number = $row->getRowIndex();
                $value = trim((string) $sheet->getActiveSheet()->getCell('A'.$number)->getValue());
                if ($value === '' || ($number === 1 && in_array(strtolower($value), ['email', 'emailto', 'email to'], true))) continue;
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) $invalid[] = $number;
                else $emails[strtolower($value)] = $value;
                if ($number > 10000) throw new \RuntimeException('Maksimal 10.000 baris.');
            }
            $sheet->disconnectWorksheets();
            return response()->json(['emails' => array_values($emails), 'invalid_rows' => $invalid]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'File Excel tidak dapat dibaca. Pastikan format file benar dan maksimal 10.000 baris.'], 422);
        }
    }

    public function send(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'to' => ['required', 'string', 'max:200000'], 'cc' => ['nullable', 'string', 'max:10000'],
            'subject' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:50000'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ]);
        $parse = static function ($value) {
            return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) $value)))));
        };
        $to = $parse($data['to']);
        $cc = $parse($data['cc'] ?? '');
        foreach (array_merge($to, $cc) as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return response()->json(['message' => 'Alamat email tidak valid: '.$email], 422);
        }
        if (!$to || count($to) > 100) return response()->json(['message' => 'Masukkan 1 sampai 100 penerima per pengiriman.'], 422);
        $from = config('mail.from.address');
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) return response()->json(['message' => 'Email pengirim aplikasi belum dikonfigurasi.'], 422);
        $file = $request->file('attachment');
        $path = $file ? $file->store('customer-email-attachments', 'local') : null;
        $sent = 0;
        $failed = 0;
        foreach ($to as $email) {
            $record = TrEmailCustomer::create([
                'emailto' => $email, 'emailcc' => implode(', ', $cc), 'subject' => $data['subject'],
                'descr' => $data['body'], 'attachment' => $path, 'status_email' => 'pending',
                'emailfrom' => $from, 'created_user' => $request->user()->username, 'status' => 'A',
            ]);
            try {
                Mail::raw($data['body'], function ($message) use ($email, $cc, $data, $file) {
                    $message->to($email)->subject($data['subject']);
                    if ($cc) $message->cc($cc);
                    if ($file) $message->attach($file->getRealPath(), ['as' => $file->getClientOriginalName(), 'mime' => $file->getMimeType()]);
                });
                $record->update(['status_email' => 'success', 'updated_user' => $request->user()->username]);
                $sent++;
            } catch (\Throwable $e) {
                $record->update(['status_email' => 'failed', 'updated_user' => $request->user()->username]);
                Log::error('Customer email failed', ['id' => $record->id, 'error' => $e->getMessage()]);
                $failed++;
            }
        }
        return response()->json(['message' => "Terkirim: {$sent}. Gagal: {$failed}.", 'sent' => $sent, 'failed' => $failed]);
    }
}
