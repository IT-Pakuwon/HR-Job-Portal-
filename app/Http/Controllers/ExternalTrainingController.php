<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Models\MsLndVendor;
use App\Models\MsLndExtTrainingIkdin;
use App\Models\MsDepartment;
use App\Models\User;
use App\Models\TrApproval;
use App\Models\TrLndExtTrainingDetailRegistration;
use App\Models\TrLndExtTrainingFeedbackAnswer;
use App\Models\TrLndExtTrainingIkdin;
use App\Models\TrLndExtTrainingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ExternalTrainingController extends Controller
{
    use HasAutonbr;

    private function visibleRegistrations(Request $request)
    {
        $user = $request->user();
        $query = TrLndExtTrainingRegistration::query()->whereNull('deleted_at');
        if (!$user->hasRole('HCDEVACCESS') && !$user->isPrimaryAdmin()) {
            $approvalIds = TrApproval::query()->where('aprv_doctype', 'TRF')
                ->where('aprv_username', 'ilike', '%'.$user->username.'%')->get(['refnbr', 'aprv_username'])
                ->filter(function ($approval) use ($user) {
                    $names = array_map('trim', preg_split('/[;,]/', (string) $approval->aprv_username));
                    return in_array(mb_strtolower($user->username), array_map('mb_strtolower', $names), true);
                })->pluck('refnbr')->unique()->all();
            $query->where(function ($q) use ($user, $approvalIds) {
                $q->where('user_peminta', $user->username)->orWhere('created_by', $user->username)
                    ->orWhereIn('training_ext_id', $approvalIds);
            });
        }
        return $query;
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $view = $request->query('view', 'training');
        if (!in_array($view, ['training', 'ikdin', 'feedback'], true)) {
            $view = 'training';
        }
        if ($view === 'training') {
            $query = $this->visibleRegistrations($request);
            $searchFields = ['training_ext_id', 'training_ext_topic', 'training_ext_vendorname', 'user_peminta'];
        } else {
            $query = ($view === 'ikdin' ? TrLndExtTrainingIkdin::query() : TrLndExtTrainingFeedbackAnswer::query())
                ->whereNull('deleted_at');
            $user = $request->user();
            if (!$user->hasRole('HCDEVACCESS') && !$user->isPrimaryAdmin()) {
                $query->where('user_training_ext', $user->username);
            }
            $searchFields = $view === 'ikdin'
                ? ['ikdin_id', 'training_ext_id', 'user_training_ext']
                : ['training_ext_id', 'user_training_ext', 'question_text'];
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search, $searchFields) {
                foreach ($searchFields as $field) {
                    $q->orWhere($field, 'ilike', '%'.$search.'%');
                }
            });
        }
        $trainings = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $vendors = $view === 'training'
            ? MsLndVendor::query()->whereNull('deleted_at')->where('status', 'A')->orderBy('vendor_name')->get(['vendor_id', 'vendor_name'])
            : collect();
        $ikdinRules = $view === 'training'
            ? MsLndExtTrainingIkdin::query()->whereNull('deleted_at')->where('status', 'A')
                ->orderBy('ikdin_cost_start')->get(['ikdin_cost_start', 'ikdin_cost_end', 'ikdin_duration_month'])
            : collect();
        $departments = $view === 'training'
            ? MsDepartment::query()->where('status', 'A')->orderBy('department_name')->get(['department_id', 'department_name'])
            : collect();
        $draft = null;
        if ($view === 'training' && $request->filled('edit')) {
            $request->validate(['edit' => ['integer', 'min:1']]);
            $draft = TrLndExtTrainingRegistration::whereNull('deleted_at')->where('created_by', $request->user()->username)
                ->where('status', 'D')->findOrFail($request->query('edit'));
            $draft->participants = TrLndExtTrainingDetailRegistration::where('training_ext_id', $draft->training_ext_id)
                ->whereNull('deleted_at')->orderBy('id')->get(['user_training_ext', 'department_id', 'cost_training_ext']);
        }
        return view('pages.training_external.index', compact('trainings', 'search', 'view', 'vendors', 'ikdinRules', 'departments', 'draft'));
    }

    public function users(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        if (mb_strlen($search) < 2) return response()->json(['data' => []]);

        $users = User::query()->where('status', 'A')->where(function ($query) use ($search) {
            $query->where('username', 'ilike', '%'.$search.'%')->orWhere('name', 'ilike', '%'.$search.'%');
        })->orderBy('name')->limit(30)->get(['username', 'name', 'origin_department_id']);
        return response()->json(['data' => $users]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:draft,submit'],
            'draft_id' => ['nullable', 'integer', 'min:1'],
            'cpny_id' => ['required', 'string', 'max:10'],
            'department_id' => ['required', 'string', 'max:25'],
            'training_ext_request_date' => ['required', 'date'],
            'training_ext_budget' => ['required', 'in:Budgeted,Unbudgeted'],
            'training_ext_topic' => ['required', 'string', 'max:255'],
            'training_ext_vendorname' => ['required', 'string', 'max:100'],
            'training_ext_speaker' => ['nullable', 'string', 'max:1000'],
            'training_ext_start' => ['required', 'date'],
            'training_ext_end' => ['required', 'date', 'after_or_equal:training_ext_start'],
            'training_ext_place' => ['required', 'string', 'max:1000'],
            'training_ext_purpose' => ['required', 'string', 'max:255'],
            'training_ext_descr' => ['nullable', 'string', 'max:10000'],
            'participants' => ['required', 'array', 'min:1', 'max:100'],
            'participants.*.username' => ['required', 'string', 'max:50', 'distinct'],
            'participants.*.department_id' => ['required', 'string', 'max:25'],
            'participants.*.cost' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);
        $user = $request->user();
        if (!$user->isPrimaryAdmin() && !$user->hasFullDataScope()) {
            if (!in_array($data['cpny_id'], $user->scopedCompanyIds(), true) || !in_array($data['department_id'], $user->scopedDepartmentIds(), true)) {
                throw ValidationException::withMessages(['cpny_id' => 'Company atau department tidak sesuai dengan akses Anda.']);
            }
        }
        $users = User::query()->where('status', 'A')->whereIn('username', array_column($data['participants'], 'username'))->get(['username', 'origin_cpny_id'])->keyBy('username');
        $departments = MsDepartment::query()->where('status', 'A')->whereIn('department_id', array_column($data['participants'], 'department_id'))->pluck('department_id')->all();
        foreach ($data['participants'] as $participant) {
            if (!$users->has($participant['username']) || !in_array($participant['department_id'], $departments, true)) {
                throw ValidationException::withMessages(['participants' => 'Peserta atau department tidak ditemukan atau tidak aktif.']);
            }
        }
        if ($data['action'] === 'submit') {
            app(ApprovalController::class)->loadLines('TRF', $data['cpny_id'], $data['department_id']);
        }
        $now = now();
        $draftId = $data['draft_id'] ?? null;
        if ($draftId) {
            $docId = TrLndExtTrainingRegistration::whereNull('deleted_at')->where('created_by', $user->username)
                ->where('status', 'D')->findOrFail($draftId)->training_ext_id;
        } else {
            $auto = $this->nextAutonbr('TRF', (int) $now->year, $now->format('m'), $user->username, 'Training External');
            $docId = 'TRF'.$now->format('ym').sprintf('%04d', $auto['next']);
            if (TrLndExtTrainingRegistration::where('training_ext_id', $docId)->exists()) {
                throw ValidationException::withMessages(['training_ext_id' => 'Nomor TRF sudah digunakan. Periksa setup autonumber.']);
            }
        }
        $approvalCreated = false;
        try {
            $training = DB::connection('pgsql5')->transaction(function () use ($data, $user, $users, $now, $docId, $draftId, &$approvalCreated) {
                $db = DB::connection('pgsql5');
                $draft = $draftId ? TrLndExtTrainingRegistration::whereNull('deleted_at')->where('created_by', $user->username)
                    ->where('status', 'D')->lockForUpdate()->findOrFail($draftId) : null;
                if ($draft) {
                    TrLndExtTrainingDetailRegistration::where('training_ext_id', $docId)->whereNull('deleted_at')
                        ->update(['deleted_at' => $now, 'deleted_by' => $user->username, 'updated_by' => $user->username]);
                }
                $db->select('SELECT pg_advisory_xact_lock(hashtext(?))', ['lnd_external_vendor']);
                $vendorName = trim($data['training_ext_vendorname']);
                $vendor = MsLndVendor::query()->whereNull('deleted_at')->where('status', 'A')
                    ->whereRaw('LOWER(TRIM(vendor_name)) = ?', [mb_strtolower($vendorName)])->first();
                if (!$vendor) {
                    $last = (int) $db->table('ms_lnd_vendor')->where('vendor_id', '~', '^VND[0-9]{6}$')
                        ->selectRaw('MAX(CAST(SUBSTRING(vendor_id FROM 4) AS integer)) as last_number')->first()->last_number;
                    if ($last >= 999999) throw ValidationException::withMessages(['training_ext_vendorname' => 'Nomor vendor sudah mencapai batas.']);
                    $vendor = MsLndVendor::create(['vendor_id' => 'VND'.sprintf('%06d', $last + 1), 'vendor_name' => $vendorName, 'status' => 'A', 'created_by' => $user->username]);
                }
                $total = array_sum(array_column($data['participants'], 'cost'));
                $rules = MsLndExtTrainingIkdin::query()->where('status', 'A')->whereNull('deleted_at')->get();
                $hasIkdin = false;
                foreach ($data['participants'] as $participant) {
                    $requiresIkdin = $rules->contains(fn ($rule) => $participant['cost'] >= (float) $rule->ikdin_cost_start && ($rule->ikdin_cost_end === null || $participant['cost'] <= (float) $rule->ikdin_cost_end));
                    $hasIkdin = $hasIkdin || $requiresIkdin;
                    TrLndExtTrainingDetailRegistration::create([
                        'training_ext_id' => $docId, 'cpny_id' => trim((string) $users[$participant['username']]->origin_cpny_id) ?: $data['cpny_id'], 'department_id' => $participant['department_id'],
                        'user_training_ext' => $participant['username'], 'dpp_training_ext' => $participant['cost'],
                        'tax_training_ext' => 0, 'cost_training_ext' => $participant['cost'], 'status' => 'A', 'created_by' => $user->username,
                    ]);
                }
                $header = [
                    'training_ext_id' => $docId, 'training_ext_request_date' => $data['training_ext_request_date'],
                    'cpny_id' => $data['cpny_id'], 'department_id' => $data['department_id'], 'user_peminta' => $user->username,
                    'training_ext_budget' => $data['training_ext_budget'], 'training_ext_topic' => $data['training_ext_topic'],
                    'training_ext_vendorid' => $vendor->vendor_id, 'training_ext_vendorname' => $vendor->vendor_name,
                    'training_ext_speaker' => $data['training_ext_speaker'] ?? null, 'training_ext_start' => $data['training_ext_start'],
                    'training_ext_end' => $data['training_ext_end'], 'training_ext_place' => $data['training_ext_place'],
                    'training_ext_purpose' => $data['training_ext_purpose'], 'training_ext_descr' => $data['training_ext_descr'] ?? null,
                    'training_ext_total_cost_dpp' => $total, 'training_ext_total_cost_tax' => 0, 'training_ext_total_cost' => $total,
                    'process_training_ext_ikdin' => $hasIkdin, 'status' => $data['action'] === 'submit' ? 'P' : 'D',
                ];
                if ($draft) {
                    $draft->update($header + ['updated_by' => $user->username]);
                    $training = $draft;
                } else {
                    $training = TrLndExtTrainingRegistration::create($header + ['created_by' => $user->username]);
                }
                if ($data['action'] === 'submit') {
                    if (TrApproval::where('refnbr', $docId)->where('aprv_doctype', 'TRF')->exists()) {
                        throw ValidationException::withMessages(['approval' => 'Approval untuk nomor TRF ini sudah ada. Periksa autonumber.']);
                    }
                    [, $approvalCount] = app(ApprovalController::class)->generateForDocument($docId, 'TRF', $data['cpny_id'], $data['department_id'], $user->username, ['grand_total' => $total], $now);
                    $approvalCreated = true;
                    if (!$approvalCount) throw ValidationException::withMessages(['approval' => 'Approval yang sesuai tidak ditemukan.']);
                }
                return $training;
            });
        } catch (\Throwable $e) {
            if ($approvalCreated) {
                try { TrApproval::where('refnbr', $docId)->where('aprv_doctype', 'TRF')->delete(); }
                catch (\Throwable $cleanupError) { Log::critical('External training approval cleanup failed', ['docid' => $docId, 'exception' => $cleanupError]); }
            }
            throw $e;
        }
        $message = $data['action'] === 'submit' ? 'Registrasi berhasil dikirim untuk approval.' : 'Draft berhasil disimpan.';
        if ($data['action'] === 'submit') {
            try {
                $sent = app(ApprovalController::class)->notifyFirstApprover($docId, 'TRF', 'P', 'Training External', route('training-external.show', $training->id), ['info' => $training->training_ext_topic, 'createdby' => $user->name, 'date' => $now->toDateTimeString()]);
                if (!$sent) $message .= ' Email tidak terkirim karena approver belum memiliki notification email.';
            } catch (\Throwable $e) {
                Log::error('External training approval email failed', ['docid' => $docId, 'exception' => $e]);
                $message .= ' Email notifikasi gagal dikirim.';
            }
        }
        return response()->json(['message' => $message, 'training_ext_id' => $docId, 'id' => $training->id]);
    }

    public function show(Request $request, int $id)
    {
        $training = $this->visibleRegistrations($request)->findOrFail($id);
        $participants = TrLndExtTrainingDetailRegistration::query()
            ->where('training_ext_id', $training->training_ext_id)
            ->whereNull('deleted_at')->orderBy('id')->get();
        $approvals = TrApproval::query()->where('aprv_doctype', 'TRF')->where('refnbr', $training->training_ext_id)
            ->orderByRaw('CAST(aprv_leveling AS numeric)')->orderBy('id')->get();
        $active = $approvals->first(fn ($row) => $row->status === 'P' && $row->aprv_datebefore !== null);
        $canApprove = $active && in_array(mb_strtolower($request->user()->username),
            array_map(fn ($name) => mb_strtolower(trim($name)), preg_split('/[;,]/', (string) $active->aprv_username)), true);
        return view('pages.training_external.show', compact('training', 'participants', 'approvals', 'canApprove'));
    }

    public function approvalLink(string $hash)
    {
        $id = \Vinkla\Hashids\Facades\Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);
        return redirect()->route('training-external.show', $id);
    }

    public function approval(Request $request, int $id)
    {
        $data = $request->validate(['action' => ['required', 'in:approve,reject'], 'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:2000']]);
        $training = $this->visibleRegistrations($request)->where('status', 'P')->findOrFail($id);
        $user = $request->user();
        $controller = app(ApprovalController::class);
        $url = route('training-external.show', $training->id);
        $result = DB::connection('pgsql5')->transaction(function () use ($data, $id, $user, $controller) {
            $locked = TrLndExtTrainingRegistration::where('status', 'P')->lockForUpdate()->findOrFail($id);
            if ($data['action'] === 'approve') {
                $result = $controller->approveStep($locked->training_ext_id, 'TRF', $user->username, $user->name ?: $user->username,
                    function ($docId, $now) use ($user) {
                        $updated = TrLndExtTrainingRegistration::where('training_ext_id', $docId)->where('status', 'P')->update([
                            'status' => 'C', 'completed_by' => $user->username, 'completed_at' => $now, 'updated_by' => $user->username,
                        ]);
                        if ($updated !== 1) throw new \RuntimeException('Status training tidak dapat diperbarui.');
                    });
            } else {
                $result = $controller->rejectStep($locked->training_ext_id, 'TRF', $user->username, $user->name ?: $user->username,
                    function () {},
                    function ($docId, $now) use ($user, $data) {
                        $updated = TrLndExtTrainingRegistration::where('training_ext_id', $docId)->where('status', 'P')->update([
                            'status' => 'R', 'training_ext_reject' => true, 'training_ext_reject_reason' => $data['reason'],
                            'training_ext_reject_user' => $user->username, 'training_ext_reject_datetime' => $now, 'updated_by' => $user->username,
                        ]);
                        if ($updated !== 1) throw new \RuntimeException('Status training tidak dapat diperbarui.');
                    });
            }
            if (!$result['ok']) throw ValidationException::withMessages(['approval' => $result['message'] ?? 'Approval gagal diproses.']);
            return $result;
        });
        $message = 'Approval berhasil diproses.';
        try {
            if ($data['action'] === 'reject') {
                $controller->notifyRequesterOnStatus($training->training_ext_id, 'Training External', 'R', $training->created_by, $url);
            } elseif (!empty($result['completed'])) {
                $controller->notifyRequesterOnStatus($training->training_ext_id, 'Training External', 'C', $training->created_by, $url);
            } else {
                $controller->notifyFirstApprover($training->training_ext_id, 'TRF', 'P', 'Training External', $url, ['info' => $training->training_ext_topic]);
            }
        } catch (\Throwable $e) {
            Log::error('External training approval notification failed', ['docid' => $training->training_ext_id, 'exception' => $e]);
            $message .= ' Email notifikasi gagal dikirim.';
        }
        return redirect($url)->with('success', $message);
    }

    public function submitDraft(Request $request, int $id)
    {
        $training = TrLndExtTrainingRegistration::whereNull('deleted_at')->where('created_by', $request->user()->username)->where('status', 'D')->findOrFail($id);
        $controller = app(ApprovalController::class);
        try {
            $controller->loadLines('TRF', $training->cpny_id, $training->department_id);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return redirect()->route('training-external.show', $id)->with('error', $e->getMessage());
        }
        $generated = false;
        try {
            DB::connection('pgsql5')->transaction(function () use ($id, $request, $controller, &$generated) {
                $locked = TrLndExtTrainingRegistration::whereNull('deleted_at')->where('created_by', $request->user()->username)->where('status', 'D')->lockForUpdate()->findOrFail($id);
                if (TrApproval::where('refnbr', $locked->training_ext_id)->where('aprv_doctype', 'TRF')->exists()) {
                    throw ValidationException::withMessages(['approval' => 'Approval untuk dokumen ini sudah ada.']);
                }
                [, $approvalCount] = $controller->generateForDocument($locked->training_ext_id, 'TRF', $locked->cpny_id, $locked->department_id,
                    $request->user()->username, ['grand_total' => (float) $locked->training_ext_total_cost], now());
                $generated = true;
                if (!$approvalCount) throw ValidationException::withMessages(['approval' => 'Approval yang sesuai tidak ditemukan.']);
                $locked->update(['status' => 'P', 'updated_by' => $request->user()->username]);
            });
        } catch (\Throwable $e) {
            if ($generated) {
                try { TrApproval::where('refnbr', $training->training_ext_id)->where('aprv_doctype', 'TRF')->delete(); }
                catch (\Throwable $cleanupError) { Log::critical('External training approval cleanup failed', ['docid' => $training->training_ext_id, 'exception' => $cleanupError]); }
            }
            throw $e;
        }
        $message = 'Draft berhasil dikirim untuk approval.';
        try {
            $sent = $controller->notifyFirstApprover($training->training_ext_id, 'TRF', 'P', 'Training External', route('training-external.show', $id), ['info' => $training->training_ext_topic]);
            if (!$sent) $message .= ' Approver belum memiliki notification email.';
        } catch (\Throwable $e) {
            Log::error('External training approval email failed', ['docid' => $training->training_ext_id, 'exception' => $e]);
            $message .= ' Email notifikasi gagal dikirim.';
        }
        return redirect()->route('training-external.show', $id)->with('success', $message);
    }
}
