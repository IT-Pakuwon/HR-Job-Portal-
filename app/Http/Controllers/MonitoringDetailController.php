<?php

namespace App\Http\Controllers;

use App\Models\TrApproval;
use App\Models\TrHrAppraisal;
use App\Services\MonitoringVisibility;
use App\Services\HrApprovalIdentity;
use App\Services\PlanningActions;
use App\Services\PerformanceDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

class MonitoringDetailController extends Controller
{
    private function document(Request $request, string $hash): TrHrAppraisal
    {
        $roles = \App\Models\SysUserRole::where('username', $request->user()->username)->where('status', 'A')->pluck('role_id');
        abort_unless(\App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists() && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $ids = Hashids::decode($hash);
        abort_unless(count($ids) === 1 && Hashids::encode($ids[0]) === $hash, 404);
        $doc = PerformanceDocument::monitoringQuery(TrHrAppraisal::query())->findOrFail($ids[0]);
        $visible = app(MonitoringVisibility::class)->query($request->user())->whereKey($doc->id)->exists();
        $approval = !$visible && TrApproval::where('refnbr', PerformanceDocument::monitoring($doc->docid))->where('aprv_doctype', 'MNR')->whereRaw("(',' || lower(regexp_replace(coalesce(aprv_username,''), '\\s+', '', 'g')) || ',') like ?", ['%,'.strtolower(trim($request->user()->username)).',%'])->exists();
        abort_unless($visible || $approval, 403);
        return $doc;
    }

    public function show(Request $request, string $hash)
    {
        $doc = $this->document($request, $hash);
        if (!$request->expectsJson()) {
            return app(PerformanceAppraisalController::class)->index()->with('initialMonitoringHash', $hash);
        }
        $db = DB::connection('pgsql5');
        $kpis = $db->table('tr_hr_performance')->where('docid', $doc->docid)->orderBy('id')->get();
        $competencies = $db->table('tr_hr_competency')->where('docid', $doc->docid)->orderBy('id')->get();
        $development = $db->table('tr_hr_development')->where('docid', $doc->docid)->orderBy('id')->get();
        $timeline = TrApproval::where('refnbr', PerformanceDocument::monitoring($doc->docid))->where('aprv_doctype', 'MNR')->orderBy('aprv_leveling')->orderBy('id')->get();
        $reference = PerformanceDocument::monitoring($doc->docid);
        $employeeIds = HrApprovalIdentity::identifiers(HrApprovalIdentity::npks(collect(explode(',', (string) $doc->employee_id))->map(fn ($id) => trim($id))->filter()));
        $history = $doc->periode === null ? collect() : TrHrAppraisal::where('periode', '<', $doc->periode)->where(function ($query) use ($employeeIds) {
            $query->whereRaw('1 = 0');
            foreach ($employeeIds as $id) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]);
        })->orderByDesc('periode')->orderByDesc('id')->get(['id', 'docid', 'periode', 'status_yearendreview']);
        $attachments = \App\Models\TrAttachment::where('refnbr', $reference)->where('doctype', 'MNR')->where('status', 'A')->orderBy('id')->get(['id', 'attachment_name', 'extention', 'created_by', 'created_at']);
        $messages = \App\Models\TrMessage::where('refnbr', $reference)->where('doctype', 'MNR')->whereIn('status', ['A', 'I', 'R', 'D'])->where(fn ($q) => $q->whereNull('message_type')->orWhere('message_type', '<>', 'Private'))->orderBy('id')->get(['name', 'username', 'message', 'message_date', 'created_at']);
        $comments = $messages->filter(fn ($row) => trim((string) $row->message) !== '')->map(fn ($row) => ['name' => $row->name ?: $row->username, 'message' => $row->message, 'date' => $row->message_date ?: $row->created_at]);
        $comments = $comments->concat($timeline->filter(fn ($row) => in_array($row->status, ['D', 'R'], true) && trim((string) $row->aprv_purpose) !== '')->map(fn ($row) => ['name' => $row->aprv_name ?: $row->aprv_username, 'message' => $row->aprv_purpose, 'date' => $row->aprv_dateafter ?: $row->updated_at]))->sortBy('date')->values();
        $active = $timeline->first(fn ($line) => $line->status === 'P' && $line->aprv_datebefore !== null);
        $canApprove = $doc->status_monitoring === 'P' && $active && in_array(strtolower(trim($request->user()->username)), app(ApprovalController::class)->normalizeApproverList($active->aprv_username), true);
        $canEdit = $this->canEdit($doc, $request->user());
        $employeeNpk = HrApprovalIdentity::npks(collect([$doc->employee_id]))->first();
        $line = \App\Models\MsHrApproval::where('status', 'A')->whereIn('employee_id', array_filter([$doc->employee_id, $employeeNpk]))->first();
        $approvers = $line ? collect([$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->values() : collect();
        $aspects = $db->table('ms_hr_aspect')->whereIn('aspect_id', $kpis->pluck('aspect_id')->filter())->pluck('aspect_name', 'aspect_id');
        $uoms = $db->table('ms_hr_uom')->whereIn('uom_id', $kpis->pluck('uom_id')->filter())->pluck('uom_name', 'uom_id');
        $competencyInfo = $db->table('ms_hr_competency as c')->join('ms_hr_competency_joblevel as j', function ($join) { $join->on('c.competency_id', '=', 'j.competency_id')->on('c.group', '=', 'j.group'); })->join('ms_hr_legend_competency_joblevel as l', function ($join) { $join->on('j.competency_id', '=', 'l.competency_id')->on('j.group', '=', 'l.group')->on('j.competency_level', '=', 'l.competency_level'); })->where('c.status', 'A')->where('j.job_level', $doc->job_level)->whereIn('c.competency_id', $competencies->pluck('competency_id')->filter())->where(function ($q) { $q->where(fn ($x) => $x->where('c.group', 'staff')->where('c.type', 4))->orWhere(fn ($x) => $x->where('c.group', 'manager')->whereIn('c.type', [5, 6])); })->get(['c.competency_id', 'c.type', 'j.competency_level', 'l.competency_level_name', 'l.legend_description'])->keyBy('competency_id');
        return response()->json([
            'document' => ['docid' => PerformanceDocument::monitoring($doc->docid), 'employee' => trim($doc->first_name.' '.$doc->last_name) ?: $doc->employee_id, 'periode' => $doc->periode, 'start' => $doc->start_periode, 'end' => $doc->end_periode, 'branch' => $doc->branch, 'department' => $doc->organization_name, 'position' => $doc->job_position, 'level' => $doc->job_level, 'status' => $doc->status_monitoring, 'comment' => $doc->employee_comment],
            'kpis' => $kpis->map(fn ($row) => ['aspect' => $aspects[$row->aspect_id] ?? $row->aspect_id, 'description' => $row->job_descr, 'indicator' => $row->indicator, 'target' => $row->target, 'uom' => $uoms[$row->uom_id] ?? $row->uom_id, 'weight' => $row->value_pct, 'achievement' => $row->monitoring_actual])->values(),
            'competencies' => $competencies->map(function ($row) use ($competencyInfo) { $info = $competencyInfo->get($row->competency_id); return ['name' => $row->competency_descr, 'type' => $info?->type == 6 ? 'Kepemimpinan' : ($info ? 'Inti' : '-'), 'level' => $row->competency_id === 'INY' ? 'N/A' : ($info?->competency_level ?? '-'), 'level_name' => $row->competency_id === 'INY' ? 'N/A' : ($info?->competency_level_name ?? '-'), 'behavior' => $info?->legend_description, 'achievement' => $row->pencapaian_value]; })->values(),
            'development' => $development->map(fn ($row) => ['area' => $row->developmentarea_descr, 'plan' => $row->developmentplan_descr, 'result' => $row->hasildevelopment])->values(),
            'timeline' => $timeline->map(fn ($row) => ['level' => $row->aprv_leveling, 'name' => $row->aprv_name ?: $row->aprv_username, 'status' => $row->status, 'date' => $row->aprv_dateafter ?: $row->aprv_datebefore])->values(),
            'history' => $history->map(function ($row) { $yearEnd = str_starts_with((string) $row->docid, 'YER') || (ctype_digit((string) $row->docid) && $row->status_yearendreview === 'C'); return ['docid' => $yearEnd ? PerformanceDocument::yearEnd($row->docid) : PerformanceDocument::monitoring($row->docid), 'periode' => $row->periode, 'url' => $yearEnd ? null : route('performance-management.appraisals.monitoring.show', Hashids::encode($row->id))]; })->values(),
            'attachments' => $attachments->map(fn ($row) => ['name' => $row->attachment_name.($row->extention ? '.'.$row->extention : ''), 'doctype' => 'MNR', 'created_by' => $row->created_by, 'date' => $row->created_at, 'url' => route('performance-management.appraisals.monitoring.attachment', ['hash' => $hash, 'attachment' => $row->id])])->values(),
            'comments' => $comments,
            'can_approve' => (bool) $canApprove, 'can_edit' => $canEdit, 'can_upload' => true, 'approvers' => $approvers,
        ]);
    }

    public function uploadAttachments(Request $request, string $hash)
    {
        $doc = $this->document($request, $hash);
        $request->validate(['attachments' => 'required|array|min:1|max:10', 'attachments.*' => 'required|file|max:10240']);
        $user = $request->user();
        app(TrAttachmentController::class)->uploadInternal([
            'refnbr' => PerformanceDocument::monitoring($doc->docid), 'doctype' => 'MNR',
            'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id,
            'base_folder' => 'att-performance-management/monitoring', 'created_by' => $user->username,
        ], $request->file('attachments'));
        return response()->json(['message' => 'Lampiran berhasil diunggah.']);
    }

    public function addComment(Request $request, string $hash)
    {
        $doc = $this->document($request, $hash);
        $data = $request->validate(['comment' => 'required|string|max:500']);
        $message = trim($data['comment']);
        if ($message === '') throw ValidationException::withMessages(['comment' => 'Komentar tidak boleh kosong.']);
        $user = $request->user();
        \App\Models\TrMessage::create(['refnbr' => PerformanceDocument::monitoring($doc->docid), 'doctype' => 'MNR', 'message_date' => now(), 'username' => $user->username, 'name' => $user->name ?: $user->username, 'message' => $message, 'status' => 'A', 'created_by' => $user->username, 'updated_by' => $user->username]);
        return response()->json(['message' => 'Komentar berhasil ditambahkan.']);
    }

    public function attachment(Request $request, string $hash, int $attachment)
    {
        $doc = $this->document($request, $hash);
        $file = \App\Models\TrAttachment::whereKey($attachment)->where('refnbr', PerformanceDocument::monitoring($doc->docid))->where('doctype', 'MNR')->where('status', 'A')->firstOrFail();
        $config = config('filesystems.disks.gcs');
        try {
            $key = $config['key_file'];
            if (!\Illuminate\Support\Str::startsWith($key, ['/', 'C:\\', 'D:\\'])) $key = base_path($key);
            $storage = new \Google\Cloud\Storage\StorageClient(['projectId' => $config['project_id'], 'keyFilePath' => $key]);
            $url = $storage->bucket($config['bucket'])->object(rtrim($file->folder, '/').'/'.$file->filename)->signedUrl(new \DateTimeImmutable('+10 minutes'), ['version' => 'v4']);
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Lampiran belum dapat diakses.');
        }
        return redirect()->away($url);
    }

    private function canEdit(TrHrAppraisal $doc, $user): bool
    {
        if ($doc->status_monitoring !== 'H') return false;
        $allowed = HrApprovalIdentity::identifiers(app(PlanningActions::class)->allowed($user));
        return $allowed->contains((string) $doc->employee_id) || in_array((string) $doc->created_user, array_filter([$user->username, $user->npk]), true);
    }

    public function saveDraft(Request $request, string $hash)
    {
        $input = $request->validate(['comment' => 'nullable|string', 'kpis' => 'present|array', 'kpis.*' => 'nullable|numeric|min:0', 'competencies' => 'present|array', 'competencies.*' => 'nullable|numeric|min:0', 'submit_approval' => 'boolean']);
        $doc = $this->document($request, $hash); $user = $request->user();
        abort_unless($this->canEdit($doc, $user), 403);
        $db = DB::connection('pgsql5');
        $kpis = $db->table('tr_hr_performance')->where('docid', $doc->docid)->orderBy('id')->get();
        $competencies = $db->table('tr_hr_competency')->where('docid', $doc->docid)->orderBy('id')->get();
        if (!$kpis->count() || count($input['kpis']) !== $kpis->count() || count($input['competencies']) !== $competencies->count()) throw ValidationException::withMessages(['kpis' => 'Data KPI atau kompetensi berubah. Muat ulang halaman.']);
        $submit = (bool) ($input['submit_approval'] ?? false); $approvers = [];
        if ($submit) {
            if (collect($input['kpis'])->contains(fn ($v) => $v === null || $v === '') || collect($input['competencies'])->contains(fn ($v) => $v === null || $v === '' || (float) $v <= 0)) throw ValidationException::withMessages(['kpis' => 'Lengkapi pencapaian KPI dan kompetensi sebelum submit.']);
            $today = now('Asia/Jakarta')->toDateString();
            if (!\App\Models\MsHrPeriode::where('periode', $doc->periode)->where('status', 'A')->whereDate('monitoring_start', '<=', $today)->whereDate('monitoring_end', '>=', $today)->exists()) throw ValidationException::withMessages(['period' => 'Periode Monitoring belum dibuka.']);
            foreach (['origin_cpny_id', 'origin_department_id'] as $field) if (!trim((string) $user->$field) || mb_strlen($user->$field) > 10 || str_contains($user->$field, ',')) throw ValidationException::withMessages(['employee' => 'Company atau department asal pengguna tidak valid.']);
            $npk = HrApprovalIdentity::npks(collect([$doc->employee_id]))->first();
            $lines = \App\Models\MsHrApproval::where('status', 'A')->whereIn('employee_id', array_filter([$doc->employee_id, $npk]))->get();
            if ($lines->count() !== 1 || !trim((string) $lines->first()->approval_line1)) throw ValidationException::withMessages(['employee' => 'Jalur approval tidak tersedia atau tidak unik.']);
            $empty = false;
            foreach (['approval_line1', 'approval_line2', 'approval_line3', 'approval_line4'] as $column) {
                $value = trim((string) $lines->first()->$column);
                if ($value === '') { $empty = true; continue; }
                if ($empty) throw ValidationException::withMessages(['employee' => 'Jalur approval tidak berurutan.']);
                $accounts = \App\Models\User::where('status', 'A')->where(fn ($q) => $q->where('username', $value)->orWhere('npk', $value))->get(['username', 'name']);
                if ($accounts->pluck('username')->unique()->count() !== 1) throw ValidationException::withMessages(['employee' => 'Approver tidak ditemukan atau tidak unik.']);
                $approvers[] = $accounts->first();
            }
        }
        $approvalDb = DB::connection('pgsql2'); $hrCommitted = false; if ($submit) $approvalDb->beginTransaction();
        try {
            $db->transaction(function () use ($db, $doc, $input, $kpis, $competencies, $user, $submit, $approvers) {
                $locked = TrHrAppraisal::whereKey($doc->id)->lockForUpdate()->firstOrFail();
                abort_unless($this->canEdit($locked, $user), 409, 'Status Monitoring sudah berubah.');
                foreach ($kpis as $i => $row) $db->table('tr_hr_performance')->where('id', $row->id)->update(['monitoring_actual' => $input['kpis'][$i], 'updated_user' => $user->username, 'updated_at' => now()]);
                foreach ($competencies as $i => $row) $db->table('tr_hr_competency')->where('id', $row->id)->update(['pencapaian_value' => $input['competencies'][$i], 'updated_user' => $user->username, 'updated_at' => now()]);
                $locked->update(['employee_comment' => $input['comment'] ?? null, 'status_monitoring' => $submit ? 'P' : 'H', 'updated_user' => $user->username]);
                if ($submit) foreach ($approvers as $i => $approver) TrApproval::create(['refnbr' => PerformanceDocument::monitoring($doc->docid), 'aprv_leveling' => $i + 1, 'aprv_doctype' => 'MNR', 'aprv_cpnyid' => $user->origin_cpny_id, 'aprv_departementid' => $user->origin_department_id, 'aprv_username' => $approver->username, 'aprv_name' => $approver->name, 'aprv_type' => 'Normal', 'aprv_datebefore' => $i === 0 ? now() : null, 'status' => 'P', 'created_by' => $user->username]);
            });
            $hrCommitted = true;
            if ($submit) $approvalDb->commit();
        } catch (\Throwable $e) {
            if ($submit && $approvalDb->transactionLevel()) $approvalDb->rollBack();
            if ($submit && $hrCommitted) TrHrAppraisal::whereKey($doc->id)->where('status_monitoring', 'P')->update(['status_monitoring' => 'H']);
            throw $e;
        }
        $warning = false;
        if ($submit) try { $warning = !app(ApprovalController::class)->notifyFirstApprover(PerformanceDocument::monitoring($doc->docid), 'MNR', 'P', 'Performance Monitoring', route('performance-management.appraisals.monitoring.show', $hash)); } catch (\Throwable $e) { report($e); $warning = true; }
        return response()->json(['message' => $submit ? 'Monitoring berhasil dikirim untuk approval.' : 'Draft berhasil disimpan.', 'email_warning' => $warning]);
    }

    public function action(Request $request, string $hash, string $action)
    {
        abort_unless(in_array($action, ['approve', 'revise', 'reject'], true), 404);
        $data = $request->validate(['note' => $action === 'approve' ? 'nullable|string|max:2000' : 'required|string|min:3|max:2000']);
        $doc = $this->document($request, $hash);
        abort_unless($doc->status_monitoring === 'P', 422, 'Monitoring tidak menunggu approval.');
        $user = $request->user(); $controller = app(ApprovalController::class);
        $update = function ($status) use ($doc, $user) {
            if (!TrHrAppraisal::whereKey($doc->id)->where('status_monitoring', 'P')->update(['status_monitoring' => $status, 'updated_user' => $user->username, 'updated_at' => now()])) throw new \RuntimeException('Status Monitoring sudah berubah.');
        };
        if ($action === 'approve') {
            $result = $controller->approveStep(PerformanceDocument::monitoring($doc->docid), 'MNR', $user->username, $user->name ?? $user->username, fn () => $update('C'), fn () => $controller->notifyFirstApprover(PerformanceDocument::monitoring($doc->docid), 'MNR', 'P', 'Performance Monitoring', route('performance-management.appraisals.monitoring.show', $hash)));
        } else {
            $method = $action === 'reject' ? 'rejectStep' : 'reviseStep';
            $result = $controller->$method(PerformanceDocument::monitoring($doc->docid), 'MNR', $user->username, $user->name ?? $user->username, function () use ($update, $action, $doc, $user, $data) {
                $update($action === 'reject' ? 'R' : 'H');
                TrApproval::where('refnbr', PerformanceDocument::monitoring($doc->docid))->where('aprv_doctype', 'MNR')->where('status', $action === 'reject' ? 'R' : 'D')->where('aprv_username', $user->username)->orderByDesc('id')->first()?->update(['aprv_purpose' => $data['note']]);
            });
        }
        if (!($result['ok'] ?? false)) return response()->json(['message' => $result['message'] ?? 'Approval gagal.'], 422);
        return response()->json(['message' => 'Tindakan approval berhasil disimpan.']);
    }
}
