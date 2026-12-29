<?php

namespace App\Http\Controllers;

use App\Models\TrEmailCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
        $history = $request->input('view') === 'history';
        $query = TrEmailCustomer::query();
        if ($history) {
            $query->where('status', 'H');
        } else {
            $query->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'H');
            });
        }
        $archiveCutoff = $history ? null : (clone $query)->max('id');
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
            ->get(['id', 'emailto', 'emailcc', 'subject', 'status_email', 'created_at'])
            ->map(function ($row) {
                $data = $row->toArray();
                $data['created_at'] = $row->created_at
                    ? $row->created_at->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s')
                    : null;
                return $data;
            });
        return response()->json(['draw' => (int) $request->input('draw', 1), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows, 'archive_cutoff' => $archiveCutoff]);
    }

    public function moveHistory(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'action' => ['required', 'in:archive,restore'],
            'id' => ['nullable', 'integer', 'min:1', 'required_without:cutoff'],
            'cutoff' => ['nullable', 'integer', 'min:1', 'required_without:id', 'prohibited_if:action,restore'],
        ]);
        $query = TrEmailCustomer::query();
        if ($data['action'] === 'archive') {
            $query->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'H');
            })->where(function ($q) {
                $q->whereNull('status_email')->orWhereRaw('LOWER(TRIM(status_email)) <> ?', ['pending']);
            });
            $query->when(!empty($data['id']), fn ($q) => $q->where('id', $data['id']),
                fn ($q) => $q->where('id', '<=', $data['cutoff']));
        } else {
            $query->where('status', 'H')->where('id', $data['id']);
        }
        $count = $query->update([
            'status' => $data['action'] === 'archive' ? 'H' : 'A',
            'updated_user' => $request->user()->username,
            'updated_at' => now(),
        ]);

        return response()->json(['message' => $count.' email '.($data['action'] === 'archive' ? 'dipindahkan ke history.' : 'dikembalikan ke daftar aktif.'), 'count' => $count]);
    }

    public function template(Request $request)
    {
        $this->authorizeAdmin($request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Email');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(40);

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template_email_customer.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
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
            'from' => ['required', 'email', 'max:255'],
            'to' => ['required', 'string', 'max:200000'], 'cc' => ['nullable', 'string', 'max:10000'],
            'subject' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:50000'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ]);
        if (!config('mail.mailers.blast.host')) {
            return response()->json(['message' => 'SMTP email blast belum dikonfigurasi (BLAST_MAIL_HOST).'], 422);
        }
        $purifierConfig = \HTMLPurifier_Config::createDefault();
        $purifierConfig->set('Cache.DefinitionImpl', null);
        $purifierConfig->set('HTML.Allowed', 'p,br,strong,b,em,i,u,s,h1,h2,h3,ul,ol,li,a[href],blockquote');
        $purifierConfig->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $data['body'] = (new \HTMLPurifier($purifierConfig))->purify($data['body']);
        if (trim(html_entity_decode(strip_tags($data['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
            return response()->json(['message' => 'Message wajib diisi.'], 422);
        }
        $parse = static function ($value) {
            return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) $value)))));
        };
        $to = $parse($data['to']);
        $cc = $parse($data['cc'] ?? '');
        foreach (array_merge($to, $cc) as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return response()->json(['message' => 'Alamat email tidak valid: '.$email], 422);
        }
        if (!$to || count($to) > 100) return response()->json(['message' => 'Masukkan 1 sampai 100 penerima per pengiriman.'], 422);
        $from = $data['from'];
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
                Mail::mailer('blast')->html($data['body'], function ($message) use ($email, $cc, $data, $file, $from) {
                    $message->from($from)->to($email)->subject($data['subject']);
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
