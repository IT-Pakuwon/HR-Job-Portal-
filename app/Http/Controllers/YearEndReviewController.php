<?php

namespace App\Http\Controllers;

use App\Models\TrHrAppraisal;
use App\Services\HrApprovalIdentity;
use App\Services\PerformanceDocument;
use App\Services\PlanningActions;
use App\Services\YearEndVisibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

class YearEndReviewController extends Controller
{
    private function document(Request $request, string $hash): TrHrAppraisal
    {
        $roles = \App\Models\SysUserRole::where('username', $request->user()->username)->where('status', 'A')->pluck('role_id');
        abort_unless(\App\Models\SysRoleMenu::whereIn('role_id', $roles)->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists() && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);
        $ids = Hashids::decode($hash);
        abort_unless(count($ids) === 1 && Hashids::encode($ids[0]) === $hash, 404);
        $doc = TrHrAppraisal::findOrFail($ids[0]);
        $visible = app(YearEndVisibility::class)->query($request->user())->whereKey($doc->id)->exists();
        $assigned = !$visible && \App\Models\TrApproval::where('refnbr', PerformanceDocument::yearEnd($doc->docid))->where('aprv_doctype', 'YER')->whereRaw("(',' || lower(regexp_replace(coalesce(aprv_username,''), '\\s+', '', 'g')) || ',') like ?", ['%,'.strtolower(trim($request->user()->username)).',%'])->exists();
        abort_unless($visible || $assigned, 403);
        return $doc;
    }

    private function canEdit(TrHrAppraisal $doc, $user): bool
    {
        if ($doc->status_yearendreview !== 'H') return false;
        $allowed = HrApprovalIdentity::identifiers(app(PlanningActions::class)->allowed($user));
        return $allowed->contains((string) $doc->employee_id) || in_array((string) $doc->created_user, array_filter([$user->username, $user->npk]), true);
    }

    public function show(Request $request, string $hash)
    {
        $doc = $this->document($request, $hash);
        if (!$request->expectsJson()) return app(PerformanceAppraisalController::class)->index()->with('initialYearEndHash', $hash);
        $db = DB::connection('pgsql5');
        $kpis = $db->table('tr_hr_performance')->where('docid', $doc->docid)->orderBy('id')->get();
        $competencies = $db->table('tr_hr_competency')->where('docid', $doc->docid)->orderBy('id')->get();
        $development = $db->table('tr_hr_development')->where('docid', $doc->docid)->orderBy('id')->get();
        $aspects = $db->table('ms_hr_aspect')->whereIn('aspect_id', $kpis->pluck('aspect_id')->filter())->pluck('aspect_name', 'aspect_id');
        $uoms = $db->table('ms_hr_uom')->whereIn('uom_id', $kpis->pluck('uom_id')->filter())->pluck('uom_name', 'uom_id');
        $competencyInfo = $db->table('ms_hr_competency as c')->join('ms_hr_competency_joblevel as j', function ($join) { $join->on('c.competency_id', '=', 'j.competency_id')->on('c.group', '=', 'j.group'); })->join('ms_hr_legend_competency_joblevel as l', function ($join) { $join->on('j.competency_id', '=', 'l.competency_id')->on('j.group', '=', 'l.group')->on('j.competency_level', '=', 'l.competency_level'); })->where('c.status', 'A')->where('j.job_level', $doc->job_level)->whereIn('c.competency_id', $competencies->pluck('competency_id')->filter())->where(function ($q) { $q->where(fn ($x) => $x->where('c.group', 'staff')->where('c.type', 4))->orWhere(fn ($x) => $x->where('c.group', 'manager')->whereIn('c.type', [5, 6])); })->get(['c.competency_id', 'c.type', 'j.competency_level', 'l.competency_level_name', 'l.legend_description'])->keyBy('competency_id');
        $timeline = \App\Models\TrApproval::where('refnbr', PerformanceDocument::yearEnd($doc->docid))->where('aprv_doctype', 'YER')->orderBy('aprv_leveling')->orderBy('id')->get();
        $active = $timeline->first(fn ($line) => $line->status === 'P' && $line->aprv_datebefore !== null);
        $canApprove = $doc->status_yearendreview === 'P' && $active && in_array(strtolower(trim($request->user()->username)), app(ApprovalController::class)->normalizeApproverList($active->aprv_username), true);
        $npk = HrApprovalIdentity::npks(collect([$doc->employee_id]))->first();
        $line = \App\Models\MsHrApproval::where('status', 'A')->whereIn('employee_id', array_filter([$doc->employee_id, $npk]))->first();
        $approvers = $line ? collect([$line->approval_line1, $line->approval_line2, $line->approval_line3, $line->approval_line4])->filter()->values() : collect();
        $reference = PerformanceDocument::yearEnd($doc->docid);
        $attachments = \App\Models\TrAttachment::where('refnbr', $reference)->where('doctype', 'YER')->where('status', 'A')->orderBy('id')->get(['id', 'attachment_name', 'extention', 'created_by', 'created_at']);
        $messages = \App\Models\TrMessage::where('refnbr', $reference)->where('doctype', 'YER')->whereIn('status', ['A', 'I', 'R', 'D'])->where(fn ($q) => $q->whereNull('message_type')->orWhere('message_type', '<>', 'Private'))->orderBy('id')->get(['name', 'username', 'message', 'message_date', 'created_at']);
        $comments = $messages->filter(fn ($row) => trim((string) $row->message) !== '')->map(fn ($row) => ['name' => $row->name ?: $row->username, 'message' => $row->message, 'date' => $row->message_date ?: $row->created_at]);
        $comments = $comments->concat($timeline->filter(fn ($row) => in_array($row->status, ['D', 'R'], true) && trim((string) $row->aprv_purpose) !== '')->map(fn ($row) => ['name' => $row->aprv_name ?: $row->aprv_username, 'message' => $row->aprv_purpose, 'date' => $row->aprv_dateafter ?: $row->updated_at]))->sortBy('date')->values();
        $employeeIds = HrApprovalIdentity::identifiers(HrApprovalIdentity::npks(collect(explode(',', (string) $doc->employee_id))->map(fn ($id) => trim($id))->filter()));
        $history = $doc->periode === null ? collect() : app(YearEndVisibility::class)->query($request->user())->where('periode', '<', $doc->periode)->where(function ($query) use ($employeeIds) { $query->whereRaw('1 = 0'); foreach ($employeeIds as $id) $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [$id]); })->orderByDesc('periode')->orderByDesc('id')->get(['id', 'docid', 'periode']);
        return response()->json([
            'document' => ['docid' => PerformanceDocument::yearEnd($doc->docid), 'employee' => trim($doc->first_name.' '.$doc->last_name) ?: $doc->employee_id, 'periode' => $doc->periode, 'branch' => $doc->branch, 'department' => $doc->organization_name, 'position' => $doc->job_position, 'status' => $doc->status_yearendreview, 'employee_comment' => $doc->employee_comment, 'performance_score' => $doc->performance_score, 'competency_score' => $doc->competency_score, 'total_score' => $doc->total_score, 'total_description' => $doc->total_score_description],
            'kpis' => $kpis->map(fn ($row) => ['id' => $row->id, 'aspect' => $aspects[$row->aspect_id] ?? $row->aspect_id, 'description' => $row->job_descr, 'indicator' => $row->indicator, 'target' => $row->target, 'uom' => $uoms[$row->uom_id] ?? $row->uom_id, 'weight' => $row->value_pct, 'monitoring' => $row->monitoring_actual, 'actual' => $row->actual, 'rating' => $row->rating_value, 'rating_description' => $row->rating_value_desc, 'score' => $row->value_score])->values(),
            'competencies' => $competencies->map(function ($row) use ($competencyInfo) { $info = $competencyInfo->get($row->competency_id); return ['id' => $row->id, 'name' => $row->competency_descr, 'type' => $info?->type == 6 ? 'Kepemimpinan' : ($info ? 'Inti' : '-'), 'level' => $row->competency_id === 'INY' ? 'N/A' : ($info?->competency_level ?? '-'), 'level_name' => $row->competency_id === 'INY' ? 'N/A' : ($info?->competency_level_name ?? '-'), 'behavior' => $info?->legend_description, 'monitoring' => $row->pencapaian_value, 'actual' => $row->pencapaian_actual_value, 'rating' => $row->rating_value, 'rating_description' => $row->rating_value_desc]; })->values(),
            'development' => $development->map(fn ($row) => ['area' => $row->developmentarea_descr, 'plan' => $row->developmentplan_descr, 'result' => $row->hasildevelopment])->values(),
            'timeline' => $timeline->map(fn ($row) => ['level' => $row->aprv_leveling, 'name' => $row->aprv_name ?: $row->aprv_username, 'status' => $row->status, 'date' => $row->aprv_dateafter ?: $row->aprv_datebefore])->values(),
            'history' => $history->map(fn ($row) => ['docid' => PerformanceDocument::yearEnd($row->docid), 'periode' => $row->periode, 'url' => route('performance-management.appraisals.year-end.show', Hashids::encode($row->id))])->values(),
            'attachments' => $attachments->map(fn ($row) => ['name' => $row->attachment_name.($row->extention ? '.'.$row->extention : ''), 'doctype' => 'YER', 'created_by' => $row->created_by, 'date' => $row->created_at, 'url' => route('performance-management.appraisals.year-end.attachment', ['hash' => $hash, 'attachment' => $row->id])])->values(),
            'comments' => $comments, 'can_upload' => true,
            'approvers' => $approvers, 'can_approve' => (bool) $canApprove,
            'can_edit' => $this->canEdit($doc, $request->user()),
        ]);
    }

    public function uploadAttachments(Request $request, string $hash)
    {
        $doc = $this->document($request, $hash);
        $request->validate(['attachments' => 'required|array|min:1|max:10', 'attachments.*' => 'required|file|max:10240']);
        $user = $request->user();
        app(TrAttachmentController::class)->uploadInternal([
            'refnbr' => PerformanceDocument::yearEnd($doc->docid), 'doctype' => 'YER',
            'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id,
            'base_folder' => 'att-performance-management/year-end', 'created_by' => $user->username,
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
        \App\Models\TrMessage::create(['refnbr' => PerformanceDocument::yearEnd($doc->docid), 'doctype' => 'YER', 'message_date' => now(), 'username' => $user->username, 'name' => $user->name ?: $user->username, 'message' => $message, 'status' => 'A', 'created_by' => $user->username, 'updated_by' => $user->username]);
        return response()->json(['message' => 'Komentar berhasil ditambahkan.']);
    }

    public function attachment(Request $request, string $hash, int $attachment)
    {
        $doc = $this->document($request, $hash);
        $file = \App\Models\TrAttachment::whereKey($attachment)->where('refnbr', PerformanceDocument::yearEnd($doc->docid))->where('doctype', 'YER')->where('status', 'A')->firstOrFail();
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

    public function preview(Request $request, string $hash)
    {
        $input = $request->validate(['kpis' => 'present|array|min:1', 'kpis.*.id' => 'required|integer', 'kpis.*.actual' => 'nullable|numeric|min:0', 'competencies' => 'present|array', 'competencies.*.id' => 'required|integer', 'competencies.*.actual' => 'nullable|numeric|min:0']);
        $doc = $this->document($request, $hash);
        abort_unless($this->canEdit($doc, $request->user()), 403);
        $db = DB::connection('pgsql5');
        $kpis = $db->table('tr_hr_performance')->where('docid', $doc->docid)->orderBy('id')->get();
        $competencies = $db->table('tr_hr_competency')->where('docid', $doc->docid)->orderBy('id')->get();
        foreach (['kpis' => $kpis, 'competencies' => $competencies] as $key => $rows) {
            if ($rows->pluck('id')->map(fn ($id) => (int) $id)->all() !== array_map('intval', array_column($input[$key], 'id'))) throw ValidationException::withMessages([$key => 'Data berubah. Muat ulang formulir.']);
        }
        return response()->json(app(\App\Services\YearEndScoring::class)->calculate($kpis, $competencies, $input, $db->table('ms_hr_rating')->orderBy('id')->get()));
    }

    public function save(Request $request, string $hash)
    {
        $input = $request->validate(['kpis' => 'present|array|min:1', 'kpis.*.id' => 'required|integer', 'kpis.*.actual' => 'nullable|numeric|min:0', 'competencies' => 'present|array', 'competencies.*.id' => 'required|integer', 'competencies.*.actual' => 'nullable|numeric|min:0', 'submit_approval' => 'boolean', 'employee_comment' => 'nullable|string']);
        $doc = $this->document($request, $hash); $user = $request->user();
        abort_unless($this->canEdit($doc, $user), 403);
        $submit = (bool) ($input['submit_approval'] ?? false); $approvers = [];
        if ($submit) {
            foreach (['kpis', 'competencies'] as $key) foreach ($input[$key] as $row) if (($row['actual'] ?? null) === null || $row['actual'] === '' || ($key === 'competencies' && (float) $row['actual'] <= 0)) throw ValidationException::withMessages([$key => 'Lengkapi pencapaian KPI dan kompetensi sebelum submit.']);
            $today = now('Asia/Jakarta')->toDateString();
            if (!\App\Models\MsHrPeriode::where('periode', $doc->periode)->where('status', 'A')->whereDate('year_end_start', '<=', $today)->whereDate('year_end_end', '>=', $today)->exists()) throw ValidationException::withMessages(['period' => 'Periode Year-End belum dibuka.']);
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
        $db = DB::connection('pgsql5'); $approvalDb = DB::connection('pgsql2'); $hrCommitted = false;
        if ($submit) $approvalDb->beginTransaction();
        try {
            $db->transaction(function () use ($db, $doc, $input, $user, $submit, $approvers) {
                $locked = TrHrAppraisal::whereKey($doc->id)->lockForUpdate()->firstOrFail();
                abort_unless($this->canEdit($locked, $user), 409, 'Status Year-End sudah berubah.');
                $kpis = $db->table('tr_hr_performance')->where('docid', $doc->docid)->orderBy('id')->get();
                $competencies = $db->table('tr_hr_competency')->where('docid', $doc->docid)->orderBy('id')->get();
                foreach (['kpis' => $kpis, 'competencies' => $competencies] as $key => $rows) if ($rows->pluck('id')->map(fn ($id) => (int) $id)->all() !== array_map('intval', array_column($input[$key], 'id'))) throw ValidationException::withMessages([$key => 'Data berubah. Muat ulang formulir.']);
                $score = app(\App\Services\YearEndScoring::class)->calculate($kpis, $competencies, $input, $db->table('ms_hr_rating')->orderBy('id')->get());
                foreach ($kpis as $i => $row) $db->table('tr_hr_performance')->where('id', $row->id)->update($score['performance'][$i] + ['updated_user' => $user->username, 'updated_at' => now()]);
                foreach ($competencies as $i => $row) $db->table('tr_hr_competency')->where('id', $row->id)->update($score['competency'][$i] + ['updated_user' => $user->username, 'updated_at' => now()]);
                $updates = ['performance_score' => $score['performanceScore'], 'competency_score' => $score['competencyScore'], 'total_score' => $score['total'], 'total_score_description' => $score['description'], 'status_yearendreview' => $submit ? 'P' : 'H', 'updated_user' => $user->username];
                if (array_key_exists('employee_comment', $input)) $updates['employee_comment'] = $input['employee_comment'];
                $locked->update($updates);
                if ($submit) foreach ($approvers as $i => $approver) \App\Models\TrApproval::create(['refnbr' => PerformanceDocument::yearEnd($doc->docid), 'aprv_leveling' => $i + 1, 'aprv_doctype' => 'YER', 'aprv_cpnyid' => $user->origin_cpny_id, 'aprv_departementid' => $user->origin_department_id, 'aprv_username' => $approver->username, 'aprv_name' => $approver->name, 'aprv_type' => 'Normal', 'aprv_datebefore' => $i === 0 ? now() : null, 'status' => 'P', 'created_by' => $user->username]);
            });
            $hrCommitted = true; if ($submit) $approvalDb->commit();
        } catch (\Throwable $e) {
            if ($submit && $approvalDb->transactionLevel()) $approvalDb->rollBack();
            if ($submit && $hrCommitted) TrHrAppraisal::whereKey($doc->id)->where('status_yearendreview', 'P')->update(['status_yearendreview' => 'H']);
            throw $e;
        }
        $warning = false;
        if ($submit) try { $warning = !app(ApprovalController::class)->notifyFirstApprover(PerformanceDocument::yearEnd($doc->docid), 'YER', 'P', 'Year-End Review', route('performance-management.appraisals.year-end.show', $hash)); } catch (\Throwable $e) { report($e); $warning = true; }
        return response()->json(['message' => $submit ? 'Year-End berhasil dikirim untuk approval.' : 'Draft Year-End berhasil disimpan.', 'email_warning' => $warning]);
    }
    public function action(Request $request, string $hash, string $action)
    {
        abort_unless(in_array($action, ['approve', 'revise', 'reject'], true), 404);
        $data = $request->validate(['note' => $action === 'approve' ? 'nullable|string|max:2000' : 'required|string|min:3|max:2000']);
        $doc = $this->document($request, $hash);
        abort_unless($doc->status_yearendreview === 'P', 422, 'Year-End tidak menunggu approval.');
        $user = $request->user(); $controller = app(ApprovalController::class);
        $update = function ($status) use ($doc, $user) {
            if (!TrHrAppraisal::whereKey($doc->id)->where('status_yearendreview', 'P')->update(['status_yearendreview' => $status, 'updated_user' => $user->username, 'updated_at' => now()])) throw new \RuntimeException('Status Year-End sudah berubah.');
        };
        if ($action === 'approve') {
            $result = $controller->approveStep(PerformanceDocument::yearEnd($doc->docid), 'YER', $user->username, $user->name ?? $user->username, fn () => $update('C'), fn () => $controller->notifyFirstApprover(PerformanceDocument::yearEnd($doc->docid), 'YER', 'P', 'Year-End Review', route('performance-management.appraisals.year-end.show', $hash)));
        } else {
            $method = $action === 'reject' ? 'rejectStep' : 'reviseStep';
            $result = $controller->$method(PerformanceDocument::yearEnd($doc->docid), 'YER', $user->username, $user->name ?? $user->username, function () use ($update, $action, $doc, $user, $data) {
                $update($action === 'reject' ? 'R' : 'H');
                \App\Models\TrApproval::where('refnbr', PerformanceDocument::yearEnd($doc->docid))->where('aprv_doctype', 'YER')->where('status', $action === 'reject' ? 'R' : 'D')->where('aprv_username', $user->username)->orderByDesc('id')->first()?->update(['aprv_purpose' => $data['note']]);
            });
        }
        if (!($result['ok'] ?? false)) return response()->json(['message' => $result['message'] ?? 'Approval gagal.'], 422);
        return response()->json(['message' => 'Tindakan approval berhasil disimpan.']);
    }
}
