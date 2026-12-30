<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasAutonbr;
use App\Models\MsCategory;
use App\Models\MsCompany;
use App\Models\MsSite;
use App\Models\MsDepartmentOpr;
use App\Models\SysAccessRight;
use App\Models\SysUserRole;
use App\Models\TrApproval;
use App\Models\TrIncidentActivity;
use App\Models\TrIncidentReport;
use App\Models\TrIncidentReportAttachment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;
use Yajra\DataTables\Facades\DataTables;

/**
 * Incident Report Log (doctype TIR), under the Operation Teknik menu.
 *
 * Lifecycle: CREATED -> IN_APPROVAL -> APPROVED | REJECTED (approver reject) | CANCEL (creator) | REVISION (sent back, creator edits and resubmits).
 * The creator may edit the report ONLY while it is still CREATED: the first
 * action of any kind (progress update, an approval decision, cancel) moves it
 * out of CREATED and so locks it. The approval chain is generated on submit
 * (ms_approval lines, doctype TIR, per company + Type Incident).
 */
class IncidentReportController extends Controller
{
    use HasAutonbr;

    protected const DOCTYPE = 'TIR';

    protected const CATEGORY_TYPE = 'Incident_report';

    /** Short site code used in the Berita Acara number (GC = Gandaria City). Sites not listed use their site id. */
    protected const SITE_PREFIX = ['AW' => 'GC'];

    /** Fields saved as sanitised rich text. */
    /** Sub categories are ms_category rows of this type; `groups` holds the parent categoryid. */
    protected const SUBCATEGORY_TYPE = 'Incident_subreport';

    protected const RICH_FIELDS = ['chronology', 'preliminary_analysis', 'disposition', 'action_taken', 'follow_up_action'];

    /* ------------------------------------------------------------------ */
    /* helpers                                                             */
    /* ------------------------------------------------------------------ */

    /** OM / GM / Director see every report of their company; other roles see only their own. */
    protected const VIEW_ALL_ROLES = ['OMACCESS', 'GMACCESS', 'DIRECTORACCESS'];

    protected function canViewAll(): bool
    {
        return SysUserRole::where('username', auth()->user()->username)->where('status', 'A')
            ->whereIn('role_id', self::VIEW_ALL_ROLES)->exists();
    }

    protected function userCompanyIds(): array
    {
        return collect(explode(',', (string) auth()->user()->cpny_id))
            ->map(fn ($c) => trim($c))->filter()->values()->all();
    }

    /** Departments that use Incident Report (ms_department_opr.incident_report). */
    protected function incidentDepartments(): \Illuminate\Database\Eloquent\Builder
    {
        return MsDepartmentOpr::where('status', 'A')->where('incident_report', true)->orderBy('department_name');
    }

    /**
     * Type Incident ids the user may file under: users.department_id (comma separated) mapped through
     * ms_department.department_opr_id, limited to departments that use Incident Report. Admins may use all of those.
     */
    protected function userTypeIds(): array
    {
        $enabled = $this->incidentDepartments()->pluck('department_opr_id');

        if (auth()->user()->isAdmin()) {
            return $enabled->all();
        }

        $iam = collect(explode(',', (string) auth()->user()->department_id))->map(fn ($d) => trim($d))->filter()->values();

        return DB::connection('pgsql2')->table('ms_department')->whereIn('department_id', $iam)->whereNotNull('department_opr_id')
            ->pluck('department_opr_id')->map(fn ($d) => trim($d))->intersect($enabled)->unique()->values()->all();
    }

    /** A report may only be filed under the user's own Type Incident; an edited report may keep the one it has. */
    protected function checkType(Request $request, ?TrIncidentReport $report = null): void
    {
        $type = (string) $request->department_opr_id;

        if ($type !== (string) $report?->department_opr_id && ! in_array($type, $this->userTypeIds(), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['department_opr_id' => 'This Type Incident is not one of your departments.']);
        }
    }

    /** Jenis Kejadian must be an active one of the chosen Type Incident (or of none); an edited report may keep its own. */
    protected function checkCategory(Request $request, ?TrIncidentReport $report = null): void
    {
        $kept = $report && $request->category_id === $report->category_id && $request->department_opr_id === $report->department_opr_id;

        $valid = $kept || MsCategory::where('type', self::CATEGORY_TYPE)->where('categoryid', $request->category_id)->where('status', 'A')
            ->where(fn ($q) => $q->whereNull('groups')->orWhere('groups', '')->orWhere('groups', $request->department_opr_id))
            ->exists();

        if (! $valid) {
            throw \Illuminate\Validation\ValidationException::withMessages(['category_id' => 'This Jenis Kejadian does not belong to the chosen Type Incident.']);
        }
    }

    protected function findByHash(string $hash): TrIncidentReport
    {
        $id = Hashids::decode($hash)[0] ?? null;
        abort_if(! $id, 404);

        return TrIncidentReport::findOrFail($id);
    }

    protected function matchesApprover(?string $list, string $username): bool
    {
        $names = array_map('strtolower', array_map('trim', preg_split('/[;,]/', (string) $list)));

        return in_array(strtolower($username), $names, true);
    }

    protected function isActiveApprover(TrIncidentReport $r): bool
    {
        $username = auth()->user()->username;

        return TrApproval::query()
            ->where('refnbr', $r->incident_id)
            ->where('aprv_doctype', self::DOCTYPE)
            ->where('status', 'P')
            ->whereNotNull('aprv_datebefore')
            ->get()
            ->contains(fn ($row) => $this->matchesApprover($row->aprv_username, $username));
    }

    protected function isApproverAnywhere(TrIncidentReport $r): bool
    {
        $username = auth()->user()->username;

        return TrApproval::query()
            ->where('refnbr', $r->incident_id)
            ->where('aprv_doctype', self::DOCTYPE)
            ->get()
            ->contains(fn ($row) => $this->matchesApprover($row->aprv_username, $username));
    }

    protected function hasApprovalLine(TrIncidentReport $r): bool
    {
        return TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', 'P')->exists();
    }

    protected function actionsFor(TrIncidentReport $r): array
    {
        $user = auth()->user();
        $isCreator = $r->created_by === $user->username;
        $open = $r->status === 'P';
        $sameCompany = $this->canViewAll() && in_array($r->cpny_id, $this->userCompanyIds(), true);
        $activeApprover = $open && $r->status_pekerjaan === 'IN_APPROVAL' && $this->isActiveApprover($r);

        return [
            'can_view' => $isCreator || $sameCompany || $this->isApproverAnywhere($r),
            // Editable only until the first action is taken.
            'can_edit' => $isCreator && $open && in_array($r->status_pekerjaan, ['CREATED', 'REVISION'], true),
            'can_submit' => $isCreator && $open && in_array($r->status_pekerjaan, ['CREATED', 'PROGRESS', 'REVISION'], true),
            // Progress is worked on before the report goes to approval; it closes once it is submitted.
            'can_progress' => $open && in_array($r->status_pekerjaan, ['CREATED', 'PROGRESS', 'REVISION'], true) && ($isCreator || $sameCompany),
            'can_approve' => $activeApprover,
            'can_revise' => $activeApprover,
            // The active approver may add sub-level approvers (N.1, N.2 ...) after their own level.
            'can_extend' => $activeApprover,
            // The Berita Acara PDF exists once every approval level has signed off.
            'can_pdf' => $r->status_pekerjaan === 'APPROVED',
            // The creator can keep adding files until the report is cancelled.
            'can_attach' => $isCreator && $r->status !== 'X',
            // The creator may cancel only while no approval is running (not yet submitted, or sent back for revision).
            'can_cancel' => $isCreator && $open && $r->status_pekerjaan !== 'IN_APPROVAL',
        ];
    }

    protected function logActivity(TrIncidentReport $r, string $summary, ?string $descr = null): void
    {
        TrIncidentActivity::create([
            'incident_id' => $r->incident_id,
            'activity_date' => now(),
            'summary' => $summary,
            'descr' => $descr,
            'status_pekerjaan' => $r->status_pekerjaan,
            'created_by' => auth()->user()->username ?? 'system',
        ]);
    }

    protected function uploadFiles(Request $request, TrIncidentReport $r): array
    {
        $files = array_values((array) $request->file('attachments'));
        $failed = [];
        if (! $files) {
            return $failed;
        }

        // One note covers the whole upload; the files of one upload share a batch id.
        $note = trim((string) $request->input('attachment_note', '')) ?: null;
        $batch = (string) \Illuminate\Support\Str::uuid();

        foreach ($files as $file) {
            try {
                $res = app(TrAttachmentController::class)->uploadInternal([
                    'refnbr' => $r->incident_id,
                    'doctype' => self::DOCTYPE,
                    'cpny_id' => $r->cpny_id,
                    'department_id' => $r->department_opr_id,
                    'base_folder' => 'att-ticket/tir',
                    'created_by' => auth()->user()->username,
                ], [$file]);

                foreach ($res['items'] as $item) {
                    TrIncidentReportAttachment::create([
                        'incident_id' => $r->incident_id,
                        'attachment_id' => $item['id'],
                        'batch_id' => $batch,
                        'note' => $note,
                        'created_by' => auth()->user()->username,
                    ]);
                }
            } catch (\Throwable $e) {
                $failed[] = $file->getClientOriginalName();
                \Log::error('Incident report saved but attachment upload failed', [
                    'incident_id' => $r->incident_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $failed;
    }

    /** A success answer that also names the files that could not be uploaded. */
    protected function savedResponse(string $message, array $failed): \Illuminate\Http\JsonResponse
    {
        if (! $failed) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return response()->json(['success' => true, 'warning' => true, 'message' => $message.' These files were NOT uploaded, please attach them again: '.implode(', ', $failed)]);
    }

    /** Notes edited on earlier uploads: existing_notes[batch_id] => text ("x<id>" = file without a note row yet). */
    protected function saveExistingNotes(Request $request, TrIncidentReport $r): void
    {
        foreach ((array) $request->input('existing_notes', []) as $key => $note) {
            $note = trim((string) $note) ?: null;
            $key = (string) $key;

            if (str_starts_with($key, 'x')) {
                $row = TrIncidentReportAttachment::firstOrNew(['incident_id' => $r->incident_id, 'attachment_id' => (int) substr($key, 1)]);
                if (! $row->exists && $note === null) {
                    continue;
                }
                $row->batch_id = $row->batch_id ?: 'X'.substr($key, 1);
                $row->note = $note;
                $row->created_by = $row->created_by ?: auth()->user()->username;
                $row->updated_at = now();
                $row->save();

                continue;
            }

            TrIncidentReportAttachment::where('incident_id', $r->incident_id)->where('batch_id', $key)
                ->update(['note' => $note, 'updated_by' => auth()->user()->username, 'updated_at' => now()]);
        }
    }
    protected function cleanRichInput(Request $request): void
    {
        $clean = [];
        foreach (self::RICH_FIELDS as $f) {
            if (! $request->has($f)) {
                continue;
            }
            $v = trim((string) $request->input($f));
            if ($v !== '' && ! preg_match('/<\/?[a-z][^>]*>/i', $v)) {
                $v = '<p>'.str_replace("\n", '</p><p>', e($v)).'</p>';
            }
            $v = strip_tags($v, '<p><br><strong><b><em><i><u><s><ol><ul><li><a><h2><h3><blockquote>');
            $v = preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', function ($m) {
                if ($m[1] === '/') {
                    return '</'.strtolower($m[2]).'>';
                }
                $tag = strtolower($m[2]);
                $attrs = '';
                if ($tag === 'a' && preg_match('/href\s*=\s*"((?:https?:|mailto:)[^"]*)"/i', $m[3], $h)) {
                    $attrs = ' href="'.e(html_entity_decode($h[1])).'" target="_blank" rel="noopener noreferrer"';
                }
                if ($tag === 'li' && preg_match('/data-list\s*=\s*"(bullet|ordered)"/i', $m[3], $d)) {
                    $attrs = ' data-list="'.strtolower($d[1]).'"';
                }

                return '<'.$tag.$attrs.'>';
            }, $v);
            $text = trim(html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5));
            $clean[$f] = $text === '' ? null : $v;
        }
        $request->merge($clean);
    }

    /** Site (ms_site) picked on the form decides the company; it must belong to one of the user's companies. */
    protected function resolveSite(Request $request): void
    {
        $site = MsSite::where('siteid', $request->site_id)->where('status', 'A')->first();
        abort_unless($site && in_array(trim((string) $site->cpny_id), $this->userCompanyIds(), true), 403, 'Invalid site.');
        $request->merge(['cpny_id' => trim((string) $site->cpny_id)]);
    }

    /** Required when the chosen category has sub categories; a report may keep its own one after it is deactivated. */
    protected function checkSubCategory(Request $request, ?TrIncidentReport $report = null): void
    {
        $subs = MsCategory::where('type', self::SUBCATEGORY_TYPE)->where('groups', $request->category_id)->get(['categoryid', 'status']);
        $allowed = $subs->filter(fn ($s) => $s->status === 'A' || $s->categoryid === $report?->sub_category_id)->pluck('categoryid');
        $picked = (string) $request->input('sub_category_id', '');

        $error = match (true) {
            $picked === '' => $allowed->isNotEmpty() ? 'Sub Category is required.' : null,
            ! $allowed->contains($picked) => 'This Sub Category does not belong to the chosen Jenis Kejadian.',
            default => null,
        };

        if ($error) {
            throw \Illuminate\Validation\ValidationException::withMessages(['sub_category_id' => $error]);
        }
    }

    /** Sub category names by ID (inactive ones included, old reports still show theirs). */
    protected function subCategoryNames(): \Illuminate\Support\Collection
    {
        return MsCategory::where('type', self::SUBCATEGORY_TYPE)->pluck('category_name', 'categoryid');
    }

    /** Makes the category's sub categories match the textarea of Setup (one name per line). */
    protected function syncSubCategories(string $categoryid, ?string $text): void
    {
        $names = collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($n) => mb_substr(trim($n), 0, 100))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->values();

        $user = auth()->user()->username;
        $existing = MsCategory::where('type', self::SUBCATEGORY_TYPE)->where('groups', $categoryid)->get()
            ->keyBy(fn ($s) => mb_strtolower($s->category_name));

        $next = (int) MsCategory::withTrashed()->where('type', self::SUBCATEGORY_TYPE)->pluck('categoryid')
            ->map(fn ($id) => (int) substr($id, 6))->max();

        foreach ($names as $name) {
            if ($row = $existing->pull(mb_strtolower($name))) {
                $row->update(['category_name' => $name, 'status' => 'A', 'updated_by' => $user]);

                continue;
            }

            MsCategory::create([
                'doctype' => self::DOCTYPE,
                'categoryid' => 'TIRSUB'.str_pad((string) ++$next, 4, '0', STR_PAD_LEFT),
                'category_name' => $name,
                'groups' => $categoryid,
                'type' => self::SUBCATEGORY_TYPE,
                'status' => 'A',
                'created_by' => $user,
            ]);
        }

        // Removed lines: keep the row (inactive) when a report uses it, so its name stays readable.
        foreach ($existing as $row) {
            if (TrIncidentReport::where('sub_category_id', $row->categoryid)->exists()) {
                $row->update(['status' => 'I', 'updated_by' => $user]);

                continue;
            }

            $row->forceFill(['deleted_by' => $user])->save();
            $row->delete();
        }
    }

    protected function rules(): array
    {
        return [
            'incident_date' => 'required|date',
            'site_id' => 'required',
            'department_opr_id' => 'required',
            'category_id' => 'required',
            'sub_category_id' => 'nullable|string|max:30',
            'report_time' => 'nullable|date_format:H:i',
            'incident_time' => 'nullable|date_format:H:i',
            'incident_place' => 'required|max:255',
            'suspect' => 'nullable',
            'victim_human' => 'nullable|boolean',
            'victim_human_descr' => 'nullable',
            'victim_object' => 'nullable|boolean',
            'victim_object_descr' => 'nullable',
            'witness' => 'nullable',
            'chronology' => 'required',
            'preliminary_analysis' => 'nullable',
            'attachments.*' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,gif,webp,heic,pdf,doc,docx,xls,xlsx,mp4,mov,avi,mkv,webm,3gp',
            'attachment_note' => 'nullable|string|max:1000',
            'existing_notes.*' => 'nullable|string|max:1000',
        ];
    }

    protected function fieldsFrom(Request $request): array
    {
        $human = $request->boolean('victim_human');
        $object = $request->boolean('victim_object');

        return [
            'incident_date' => Carbon::parse($request->incident_date)->toDateString(),
            'site_id' => $request->site_id,
            'cpny_id' => $request->cpny_id,
            'department_opr_id' => $request->department_opr_id,
            'category_id' => $request->category_id,
            'sub_category_id' => $request->filled('sub_category_id') ? $request->sub_category_id : null,
            'report_time' => $request->filled('report_time') ? $request->report_time : null,
            'incident_time' => $request->filled('incident_time') ? $request->incident_time : null,
            'incident_place' => $request->incident_place,
            'suspect' => $request->suspect,
            'victim_human' => $human,
            'victim_human_descr' => $human ? $request->victim_human_descr : null,
            'victim_object' => $object,
            'victim_object_descr' => $object ? $request->victim_object_descr : null,
            'witness' => $request->witness,
            'chronology' => $request->chronology,
            'preliminary_analysis' => $request->preliminary_analysis,
        ];
    }

    /* ------------------------------------------------------------------ */
    /* pages + lists                                                       */
    /* ------------------------------------------------------------------ */

    /** List page; the create / edit / show URLs open the matching modal on top of it ($mode: list|create|edit|show). */
    public function index(Request $request)
    {
        // Read by name: /createincidentreport has no {eid}, so positional arguments would put the mode into $eid.
        $eid = $request->route('eid');
        $mode = $request->route('mode') ?? 'list';

        return view('pages.incident-report.index', ['openEid' => $eid, 'openMode' => $mode, 'canSetup' => $this->canSetup()]);
    }

    /* ------------------------------------------------------------------ */
    /* Setup: Jenis Kejadian categories (ms_category, type Incident_report) */
    /* ------------------------------------------------------------------ */

    protected function canSetup(): bool
    {
        $roles = SysUserRole::where('username', auth()->user()->username)->where('status', 'A')->pluck('role_id');

        return SysAccessRight::whereIn('role_id', $roles)
            ->where('screen_id', 'OPNTINCIDENT')
            ->where('access_name', 'SETUP')
            ->where('access_right', true)
            ->where('status', 'A')
            ->exists();
    }

    public function setup()
    {
        abort_unless($this->canSetup(), 403, 'You do not have access to Incident Report Setup.');

        return view('pages.incident-report.setup', [
            'departments' => $this->incidentDepartments()->get(['department_opr_id', 'department_name']),
        ]);
    }

    public function categoryJson()
    {
        abort_unless($this->canSetup(), 403);

        $depts = MsDepartmentOpr::pluck('department_name', 'department_opr_id');
        $used = TrIncidentReport::query()->selectRaw('category_id, count(*) as n')->groupBy('category_id')->pluck('n', 'category_id');

        $subs = MsCategory::where('type', self::SUBCATEGORY_TYPE)->where('status', 'A')->orderBy('categoryid')
            ->get(['category_name', 'groups'])->groupBy('groups');

        return DataTables::eloquent(MsCategory::query()->where('type', self::CATEGORY_TYPE))
            ->addIndexColumn()
            ->addColumn('department_name', fn ($c) => $c->groups ? ($depts[$c->groups] ?? $c->groups) : 'All')
            ->addColumn('used', fn ($c) => (int) ($used[$c->categoryid] ?? 0))
            ->addColumn('sub_categories', fn ($c) => isset($subs[$c->categoryid]) ? $subs[$c->categoryid]->pluck('category_name')->all() : [])
            ->addColumn('status_badge', fn ($c) => $c->status === 'A'
                ? '<span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">Active</span>'
                : '<span class="rounded-full bg-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-600">Inactive</span>')
            // Raw values: the table escapes on display, and Edit must get the real text back.
            ->escapeColumns([])
            ->toJson();
    }

    public function categoryStore(Request $request)
    {
        abort_unless($this->canSetup(), 403);

        $request->validate([
            'department_opr_id' => 'required',
            'categoryid' => ['required', 'max:30', 'regex:/^[A-Za-z0-9_]+$/'],
            'category_name' => 'required|max:100',
            'status' => 'required|in:A,I',
            'sub_categories' => 'nullable|string|max:5000',
        ]);

        abort_unless($this->incidentDepartments()->where('department_opr_id', $request->department_opr_id)->exists(), 422, 'Invalid department.');

        $code = strtoupper(trim($request->categoryid));

        if (MsCategory::withTrashed()->where('type', self::CATEGORY_TYPE)->where('categoryid', $code)->exists()) {
            return response()->json(['success' => false, 'message' => "Category ID \"{$code}\" already exists."], 422);
        }

        MsCategory::create([
            'doctype' => self::DOCTYPE,
            'categoryid' => $code,
            'category_name' => trim($request->category_name),
            'groups' => $request->department_opr_id,
            'type' => self::CATEGORY_TYPE,
            'status' => $request->status,
            'created_by' => auth()->user()->username,
        ]);

        $this->syncSubCategories($code, $request->sub_categories);

        return response()->json(['success' => true, 'message' => 'Category added.']);
    }

    public function categoryUpdate(Request $request, string $categoryid)
    {
        abort_unless($this->canSetup(), 403);

        $request->validate([
            'department_opr_id' => 'required',
            'category_name' => 'required|max:100',
            'status' => 'required|in:A,I',
            'sub_categories' => 'nullable|string|max:5000',
        ]);

        // The Category ID is what reports store, so it is never changed here.
        MsCategory::where('type', self::CATEGORY_TYPE)->where('categoryid', $categoryid)->firstOrFail()->update([
            'category_name' => trim($request->category_name),
            'groups' => $request->department_opr_id,
            'status' => $request->status,
            'updated_by' => auth()->user()->username,
        ]);

        $this->syncSubCategories($categoryid, $request->sub_categories);

        return response()->json(['success' => true, 'message' => 'Category updated.']);
    }

    public function categoryDestroy(string $categoryid)
    {
        abort_unless($this->canSetup(), 403);

        $cat = MsCategory::where('type', self::CATEGORY_TYPE)->where('categoryid', $categoryid)->firstOrFail();

        $n = TrIncidentReport::where('category_id', $categoryid)->count();
        if ($n > 0) {
            return response()->json(['success' => false, 'message' => "This category is used by {$n} incident report(s). Set it to Inactive instead."], 422);
        }

        $this->syncSubCategories($categoryid, null);

        $cat->forceFill(['deleted_by' => auth()->user()->username])->save();
        $cat->delete();

        return response()->json(['success' => true, 'message' => 'Category deleted.']);
    }

    public function formOptions()
    {
        $companies = MsCompany::query()
            ->where('status', 'A')
            ->whereIn('cpny_id', $this->userCompanyIds())
            ->orderBy('cpny_name')
            ->get(['cpny_id', 'cpny_name']);

        $sites = MsSite::query()
            ->where('status', 'A')
            ->whereIn('cpny_id', $this->userCompanyIds())
            ->orderBy('site_name')
            ->get(['siteid', 'site_name', 'cpny_id']);

        // All active ones, so an existing report can still show its own; the dropdowns offer only incident_report ones.
        $types = MsDepartmentOpr::query()
            ->where('status', 'A')
            ->orderBy('department_name')
            ->get(['department_opr_id', 'department_name', 'incident_report']);

        $categories = MsCategory::query()
            ->where('type', self::CATEGORY_TYPE)
            ->where('status', 'A')
            ->orderBy('category_name')
            ->get(['categoryid', 'category_name', 'groups']);

        $subcategories = MsCategory::query()
            ->where('type', self::SUBCATEGORY_TYPE)
            ->orderBy('categoryid')
            ->get(['categoryid', 'category_name', 'groups', 'status']);

        return response()->json([
            'companies' => $companies,
            'sites' => $sites,
            'types' => $types,
            'my_types' => $this->userTypeIds(),
            'categories' => $categories,
            'subcategories' => $subcategories,
        ]);
    }

    protected function visibleQuery()
    {
        $user = auth()->user();
        $companies = $this->canViewAll() ? $this->userCompanyIds() : [];

        $approverRefs = TrApproval::query()
            ->where('aprv_doctype', self::DOCTYPE)
            ->get(['refnbr', 'aprv_username'])
            ->filter(fn ($a) => $this->matchesApprover($a->aprv_username, $user->username))
            ->pluck('refnbr')
            ->unique()->values()->all();

        return TrIncidentReport::query()->where(function ($q) use ($user, $companies, $approverRefs) {
            $q->where('created_by', $user->username);
            if ($companies) {
                $q->orWhereIn('cpny_id', $companies);
            }
            if ($approverRefs) {
                $q->orWhereIn('incident_id', $approverRefs);
            }
        });
    }

    public function counts()
    {
        $rows = $this->visibleQuery()
            ->selectRaw('status_pekerjaan, count(*) as total')
            ->groupBy('status_pekerjaan')
            ->pluck('total', 'status_pekerjaan');

        return response()->json([
            'all' => $rows->sum(),
            'created' => (int) ($rows['CREATED'] ?? 0),
            'progress' => (int) ($rows['PROGRESS'] ?? 0),
            'in_approval' => (int) ($rows['IN_APPROVAL'] ?? 0),
            'approved' => (int) ($rows['APPROVED'] ?? 0),
            'revision' => (int) ($rows['REVISION'] ?? 0),
            'rejected' => (int) ($rows['REJECTED'] ?? 0),
            'cancel' => (int) ($rows['CANCEL'] ?? 0),
        ]);
    }

    public function json(Request $request)
    {
        $query = $this->visibleQuery();

        if ($request->filled('status_pekerjaan')) {
            $query->where('status_pekerjaan', $request->status_pekerjaan);
        }
        if ($request->filled('department_opr_id')) {
            $query->where('department_opr_id', $request->department_opr_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('incident_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('incident_date', '<=', $request->date_to);
        }
        $types = MsDepartmentOpr::pluck('department_name', 'department_opr_id');
        $sites = MsSite::pluck('site_name', 'siteid');
        $cats = MsCategory::where('type', self::CATEGORY_TYPE)->pluck('category_name', 'categoryid');

        $subCats = $this->subCategoryNames();

        return DataTables::eloquent($query)
            // Every column is escaped by its renderer in datatable.js; escaping here too shows "&amp;".
            ->escapeColumns([])
            // Sites live on another connection, so match the name there and filter by id.
            ->filterColumn('site_id', function ($q, $keyword) {
                $q->whereIn('site_id', MsSite::where('site_name', 'ilike', '%'.$keyword.'%')->pluck('siteid')->all());
            })
            ->addColumn('eid', fn ($r) => Hashids::encode($r->id))
            ->addColumn('actions', fn ($r) => $this->actionsFor($r))
            ->addColumn('incident_date_fmt', fn ($r) => optional($r->incident_date)->format('d M Y'))
            ->addColumn('type_name', fn ($r) => $types[$r->department_opr_id] ?? $r->department_opr_id)
            ->addColumn('site_name', fn ($r) => $sites[$r->site_id] ?? ($r->site_id ?: '-'))
            ->addColumn('category_name', fn ($r) => $cats[$r->category_id] ?? $r->category_id)
            ->addColumn('sub_category_name', fn ($r) => $subCats[$r->sub_category_id] ?? '')
            ->addColumn('victim', function ($r) {
                return collect([$r->victim_human ? 'Manusia' : null, $r->victim_object ? 'Benda' : null])
                    ->filter()->implode(' + ') ?: '-';
            })
            ->orderColumn('incident_id', 'incident_id $1')
            ->toJson();
    }

    /* ------------------------------------------------------------------ */
    /* create / edit                                                       */
    /* ------------------------------------------------------------------ */

    public function store(Request $request)
    {
        $this->cleanRichInput($request);
        $request->validate($this->rules());

        $this->checkType($request);
        $this->checkCategory($request);
        $this->checkSubCategory($request);
        $this->resolveSite($request);

        $user = $request->user();
        $username = $user->username ?? 'system';
        $dt = Carbon::now();
        $month = str_pad($dt->month, 2, '0', STR_PAD_LEFT);

        DB::connection('pgsql7')->beginTransaction();

        try {
            $auto = $this->nextAutonbr(self::DOCTYPE, (int) $dt->year, $month, $username, 'Incident Report');

            // TIR + yymm + 5 digit running number, e.g. TIR261200001
            $incidentId = self::DOCTYPE.substr((string) $dt->year, 2).$month.sprintf('%05d', (int) $auto['next']);

            $report = TrIncidentReport::create($this->fieldsFrom($request) + [
                'incident_id' => $incidentId,
                'status' => 'P',
                'status_pekerjaan' => 'CREATED',
                'created_by' => $username,
            ]);

            $this->logActivity($report, 'Incident Report Created', $report->chronology);

            DB::connection('pgsql7')->commit();
        } catch (\Throwable $th) {
            DB::connection('pgsql7')->rollBack();

            return response()->json(['success' => false, 'message' => $th->getMessage()], 500);
        }

        $failed = $this->uploadFiles($request, $report);

        return $this->savedResponse('Incident report '.$report->incident_id.' saved. Use Actions > Submit Report to start the approval.', $failed);
    }

    public function update(Request $request, $hash)
    {
        $report = $this->findByHash($hash);

        abort_unless($this->actionsFor($report)['can_edit'], 403, 'This report can no longer be edited.');

        $this->cleanRichInput($request);
        $request->validate($this->rules());
        $this->checkType($request, $report);
        $this->checkCategory($request, $report);
        $this->checkSubCategory($request, $report);
        $this->resolveSite($request);

        DB::connection('pgsql7')->beginTransaction();

        try {
            $report->update($this->fieldsFrom($request) + ['updated_by' => auth()->user()->username]);

            $this->logActivity($report, 'Incident Report Edited');

            DB::connection('pgsql7')->commit();
        } catch (\Throwable $th) {
            DB::connection('pgsql7')->rollBack();

            return response()->json(['success' => false, 'message' => $th->getMessage()], 500);
        }

        $this->saveExistingNotes($request, $report);
        $failed = $this->uploadFiles($request, $report);

        return $this->savedResponse('Incident report updated.', $failed);
    }

    /* ------------------------------------------------------------------ */
    /* detail                                                              */
    /* ------------------------------------------------------------------ */

    public function detail($hash)
    {
        $r = $this->findByHash($hash);
        $actions = $this->actionsFor($r);

        abort_unless($actions['can_view'], 403, 'You do not have access to this incident report.');

        $attachments = app(TrAttachmentController::class)
            ->listAttachments(request(), self::DOCTYPE, $r->incident_id)
            ->getData(true)['attachments'] ?? [];
        $meta = TrIncidentReportAttachment::where('incident_id', $r->incident_id)->get()->keyBy('attachment_id');
        $attachments = array_map(fn ($a) => $a + [
            'note' => $meta[$a['id']]->note ?? '',
            'batch_id' => $meta[$a['id']]->batch_id ?? ('x'.$a['id']),
        ], $attachments);

        $approval = app(ApprovalController::class)
            ->getApprovalByDocument($r->incident_id, self::DOCTYPE)
            ->getData(true)['data'] ?? [];
        // Added approvers (1.1, 1.2 ...) are created later than the rest, so order strictly by level.
        usort($approval, fn ($a, $b) => (float) ($a['aprv_leveling'] ?? 0) <=> (float) ($b['aprv_leveling'] ?? 0));

        $data = $r->toArray();
        $data['eid'] = Hashids::encode($r->id);
        $data['incident_date'] = optional($r->incident_date)->format('Y-m-d');
        $data['report_time'] = $r->report_time ? substr((string) $r->report_time, 0, 5) : null;
        $data['incident_time'] = $r->incident_time ? substr((string) $r->incident_time, 0, 5) : null;
        $data['type_name'] = MsDepartmentOpr::where('department_opr_id', $r->department_opr_id)->value('department_name');
        $data['category_name'] = MsCategory::where('type', self::CATEGORY_TYPE)->where('categoryid', $r->category_id)->value('category_name');
        $data['sub_category_name'] = $this->subCategoryNames()[$r->sub_category_id] ?? null;
        $data['cpny_name'] = MsCompany::where('cpny_id', $r->cpny_id)->value('cpny_name');
        $data['site_name'] = $r->site_id ? MsSite::where('siteid', $r->site_id)->value('site_name') : null;

        return response()->json([
            'success' => true,
            'data' => [
                'report' => $data,
                'attachments' => $attachments,
                'approval' => $approval,
                'activities' => $r->activities->map(fn ($a) => [
                    'summary' => $a->summary,
                    'descr' => $a->descr,
                    'created_by' => $a->created_by,
                    'at' => optional($a->activity_date)->format('d M Y H:i'),
                ])->values(),
                'actions' => $actions,
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* actions: update progress / approval / cancel                        */
    /* ------------------------------------------------------------------ */

    public function submit(Request $request, $hash)
    {
        $r = $this->findByHash($hash);

        abort_unless($this->actionsFor($r)['can_submit'], 403, 'This report cannot be submitted.');

        $ctl = app(ApprovalController::class);
        $user = auth()->user();

        // Throws a readable message when no approval line is set up for this company + Type Incident.
        $ctl->loadLines(self::DOCTYPE, $r->cpny_id, $r->department_opr_id);

        DB::connection('pgsql7')->beginTransaction();

        try {
            $resubmit = $r->status_pekerjaan === 'REVISION';
            // Archive the previous (revised) chain so the Approval tab shows the new one only.
            TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', '<>', 'X')->update(['status' => 'X']);
            $ctl->generateForDocument($r->incident_id, self::DOCTYPE, $r->cpny_id, $r->department_opr_id, $user->username, [], now());
            $r->update(['status_pekerjaan' => 'IN_APPROVAL', 'updated_by' => $user->username]);
            $this->logActivity($r, $resubmit ? 'Resubmitted for Approval' : 'Submitted for Approval', $request->filled('note') ? $request->note : null);
            DB::connection('pgsql7')->commit();
        } catch (\Throwable $th) {
            DB::connection('pgsql7')->rollBack();

            return response()->json(['success' => false, 'message' => $th->getMessage()], 500);
        }

        try {
            $ctl->notifyFirstApprover(
                $r->incident_id,
                self::DOCTYPE,
                'P',
                'Incident Report',
                url('/showcreateincidentreport/'.Hashids::encode($r->id)),
                [
                    'info' => $r->incident_place,
                    'createdby' => $r->created_by,
                    'date' => now()->toDateTimeString(),
                ]
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['success' => true, 'message' => 'Report submitted. Approval has started.']);
    }
    public function progress(Request $request, $hash)
    {
        $r = $this->findByHash($hash);

        abort_unless($this->actionsFor($r)['can_progress'], 403);
        $this->cleanRichInput($request);

        $request->validate([
            'disposition' => 'nullable',
            'action_taken' => 'nullable',
            'follow_up_action' => 'nullable',
            'attachments.*' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,gif,webp,heic,pdf,doc,docx,xls,xlsx,mp4,mov,avi,mkv,webm,3gp',
        ]);

        // Neither part is mandatory, but an update must carry something: a part or a file.
        abort_unless($request->filled('disposition') || $request->filled('action_taken') || $request->filled('follow_up_action') || $request->hasFile('attachments'), 422, 'Nothing to update. Fill in a part or attach a file.');

        // First action locks the report for editing; later ones keep the current stage.
        if ($r->status_pekerjaan === 'CREATED') {
            $r->update(['status_pekerjaan' => 'PROGRESS', 'updated_by' => auth()->user()->username]);
        }

        $changes = ['updated_by' => auth()->user()->username];
        $log = '';
        if ($request->filled('disposition')) {
            $changes['disposition'] = $request->disposition;
            $log .= '<p><strong>Rekomendasi dari sisi keamanan</strong></p>'.$request->disposition;
        }
        if ($request->filled('action_taken')) {
            $changes['action_taken'] = $request->action_taken;
            $log .= '<p><strong>Langkah-langkah penyelesaian</strong></p>'.$request->action_taken;
        }
        if ($request->filled('follow_up_action')) {
            $changes['follow_up_action'] = $request->follow_up_action;
            $log .= '<p><strong>Tindakan lanjutan pasca kejadian</strong></p>'.$request->follow_up_action;
        }
        $r->update($changes);

        $this->logActivity($r, 'Progress Update', $log ?: 'Attachment added.');
        $failed = $this->uploadFiles($request, $r);

        return $this->savedResponse('Progress updated.', $failed);
    }

    public function approve(Request $request, $hash)
    {
        $r = $this->findByHash($hash);
        $user = auth()->user();
        $docUrl = url('/showcreateincidentreport/'.Hashids::encode($r->id));
        $ctl = app(ApprovalController::class);

        $result = $ctl->approveStep(
            $r->incident_id,
            self::DOCTYPE,
            $user->username,
            $user->name,
            function (string $refnbr, Carbon $now) use ($r, $user, $docUrl, $ctl, $request) {
                $this->saveWithReportNo($r, $now, ['status' => 'C', 'status_pekerjaan' => 'APPROVED', 'updated_by' => $user->username]);
                $this->logActivity($r, 'Approved', trim('All approval levels have approved this incident report.'.($request->filled('note') ? "\n".$request->note : '')));

                try {
                    $ctl->notifyRequesterOnStatus($r->incident_id, 'Incident Report', 'A', $r->created_by, $docUrl, [
                        'cpnyid' => $r->cpny_id,
                        'deptname' => $r->department_opr_id,
                        'info' => $r->incident_place,
                    ]);
                } catch (\Throwable $e) {
                    report($e);
                }
            },
            function ($next, Carbon $now) use ($r, $user, $docUrl, $ctl, $request) {
                $r->update(['status_pekerjaan' => 'IN_APPROVAL', 'updated_by' => $user->username]);
                $this->logActivity($r, 'Approved (level done)', $request->filled('note') ? $request->note : null);

                $ctl->notifyFirstApprover($r->incident_id, self::DOCTYPE, 'P', 'Incident Report', $docUrl, [
                    'info' => $r->incident_place,
                    'createdby' => $r->created_by,
                    'date' => $now->toDateTimeString(),
                ]);
            }
        );

        if (! $result['ok']) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Approve failed'], 403);
        }

        return response()->json(['success' => true, 'message' => 'Incident report approved.']);
    }

    /** Users the active approver may add: active OPRNONTEKACCESS holders of the report's company, not already on this document's line. */
    protected function extendCandidates(TrIncidentReport $r): \Illuminate\Support\Collection
    {
        $onLine = TrApproval::query()
            ->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', '<>', 'X')
            ->pluck('aprv_username')
            ->flatMap(fn ($v) => preg_split('/[;,]/', (string) $v))
            ->map(fn ($v) => strtolower(trim($v)))->filter()->all();

        return DB::connection('pgsql2')->table('ms_user as u')
            ->join('sys_user_role as ur', 'ur.username', '=', 'u.username')
            ->where('ur.role_id', 'OPRNONTEKACCESS')->where('ur.status', 'A')
            ->where('u.status', 'A')
            ->whereNull('ur.deleted_at')
            ->select('u.username', 'u.name', 'u.cpny_id')->distinct()->orderBy('u.name')->get()
            ->reject(fn ($u) => in_array(strtolower($u->username), $onLine, true))
            // only people of the report's company (users.cpny_id is comma separated)
            ->filter(fn ($u) => in_array(strtoupper(trim((string) $r->cpny_id)), array_map(fn ($c) => strtoupper(trim($c)), explode(',', (string) $u->cpny_id)), true))
            ->map(fn ($u) => (object) ['username' => $u->username, 'name' => $u->name])
            ->values();
    }

    public function approverOptions($hash)
    {
        $r = $this->findByHash($hash);
        abort_unless($this->actionsFor($r)['can_extend'], 403, 'Only the active approver can add approvers.');

        // Where the new approver will land, shown in the Add approver modal.
        $rows = TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', '<>', 'X')->get();
        $active = $rows->where('status', 'P')->filter(fn ($x) => $x->aprv_datebefore)->sortBy(fn ($x) => (float) $x->aprv_leveling)->first();
        $preview = null;
        if ($active) {
            $fmt = fn ($v) => (string) (float) $v;
            $base = floor((float) $active->aprv_leveling);
            $max = $rows->map(fn ($x) => (float) $x->aprv_leveling)->filter(fn ($l) => $l >= $base && $l < $base + 1)->max();
            $next = $rows->where('status', 'P')->filter(fn ($x) => (float) $x->aprv_leveling >= $base + 1)->sortBy(fn ($x) => (float) $x->aprv_leveling)->first();
            $preview = [
                'level' => $fmt(round($max + 0.1, 1)),
                'full' => round($max + 0.1, 1) >= $base + 1,
                'after' => 'Level '.$fmt($active->aprv_leveling).' - '.$active->aprv_name,
                'before' => $next ? 'Level '.$fmt($next->aprv_leveling).' - '.$next->aprv_name : 'Final approval',
            ];
        }

        return response()->json(['success' => true, 'data' => $this->extendCandidates($r), 'preview' => $preview]);
    }

    public function addApprover(Request $request, $hash)
    {
        $r = $this->findByHash($hash);
        $user = auth()->user();
        $request->validate(['username' => 'required|string']);
        abort_unless($this->actionsFor($r)['can_extend'], 403, 'Only the active approver can add approvers.');

        $pick = $this->extendCandidates($r)->first(fn ($u) => strtolower($u->username) === strtolower($request->username));
        if (! $pick) {
            return response()->json(['success' => false, 'message' => 'This user cannot be added (needs OPRNONTEKACCESS and must not already be on the approval line).'], 422);
        }

        $err = null;
        $newLevel = null;
        DB::connection('pgsql2')->transaction(function () use ($r, $user, $pick, &$err, &$newLevel) {
            $rows = TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)
                ->where('status', '<>', 'X')->lockForUpdate()->get();
            $active = $rows->where('status', 'P')->filter(fn ($x) => $x->aprv_datebefore)
                ->sortBy(fn ($x) => (float) $x->aprv_leveling)->first();
            if (! $active) { $err = 'No active approval step.'; return; }

            $base = floor((float) $active->aprv_leveling);
            $max = $rows->map(fn ($x) => (float) $x->aprv_leveling)->filter(fn ($l) => $l >= $base && $l < $base + 1)->max();
            $newLevel = round($max + 0.1, 1);
            if ($newLevel >= $base + 1) { $err = 'Level '.(int) $base.' already has the maximum of 9 added approvers.'; return; }

            TrApproval::create([
                'refnbr' => $r->incident_id,
                'aprv_leveling' => $newLevel,
                'aprv_doctype' => self::DOCTYPE,
                'aprv_cpnyid' => $active->aprv_cpnyid,
                'aprv_departementid' => $active->aprv_departementid,
                'aprv_username' => $pick->username,
                'aprv_name' => $pick->name,
                'aprv_type' => $active->aprv_type,
                'aprv_condition' => 'Extend',
                'aprv_start_nominal' => 0,
                'aprv_end_nominal' => 0,
                'aprv_datebefore' => null,
                'aprv_dateafter' => null,
                'status' => 'P',
                'created_by' => $user->username,
            ]);
        });

        if ($err) {
            return response()->json(['success' => false, 'message' => $err], 422);
        }
        $this->logActivity($r, 'Approval Line Extended', $pick->name.' added as level '.rtrim(rtrim(number_format($newLevel, 1), '0'), '.').' by '.$user->name);

        return response()->json(['success' => true, 'message' => $pick->name.' added as level '.number_format($newLevel, 1).'.']);
    }

    /* ------------------------------------------------------------------ */
    /* PDF: Berita Acara Kejadian (available once fully approved)          */
    /* ------------------------------------------------------------------ */

    /**
     * Berita Acara number, e.g. "GCIR - 03 / 12 / 26": {site}IR, running number per site and month (reset monthly), month, year.
     * Issued when the report is fully approved, so cancelled reports never leave gaps.
     */
    protected function nextReportNo(TrIncidentReport $r, ?Carbon $at = null): string
    {
        $at = $at ?: now();
        $siteId = strtoupper(trim((string) ($r->site_id ?: $r->cpny_id)));
        $site = self::SITE_PREFIX[$siteId] ?? $siteId;
        $tail = ' / '.$at->format('m').' / '.$at->format('y');
        $head = $site.'IR - ';

        $max = TrIncidentReport::query()
            ->where('report_no', 'like', $head.'%'.$tail)
            ->pluck('report_no')
            ->map(fn ($n) => (int) trim(explode(' / ', substr($n, strlen($head)))[0]))
            ->max() ?? 0;

        return $head.str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT).$tail;
    }

    /**
     * Saves $changes together with the next Berita Acara number. The lock is held until the
     * transaction commits, so two reports of one site can never read the same last number.
     */
    protected function saveWithReportNo(TrIncidentReport $r, Carbon $at, array $changes = []): void
    {
        DB::connection('pgsql7')->transaction(function () use ($r, $at, $changes) {
            DB::connection('pgsql7')->select('SELECT pg_advisory_xact_lock(hashtext(?))', ['tir-report-no:'.($r->site_id ?: $r->cpny_id)]);

            // Another request may have numbered this report while we waited for the lock.
            $reportNo = TrIncidentReport::whereKey($r->id)->value('report_no') ?: $this->nextReportNo($r, $at);

            $r->update($changes + ['report_no' => $reportNo]);
        });
    }

    /** Quill output -> plain HTML dompdf renders well: real bullet/number lists, alignment as inline style. */
    protected function pdfRich(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '' || $html === '<p><br></p>') {
            return '';
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="tirroot">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xp = new \DOMXPath($dom);

        // Quill 2 writes every list as <ol><li data-list="bullet|ordered">: split each into proper ul / ol runs.
        foreach (iterator_to_array($xp->query('//ol|//ul')) as $list) {
            $items = [];
            foreach ($list->childNodes as $li) {
                if ($li instanceof \DOMElement && $li->nodeName === 'li') {
                    $items[] = $li;
                }
            }
            if (! $items) {
                continue;
            }
            $runs = [];
            foreach ($items as $li) {
                $kind = $li->getAttribute('data-list') ?: ($list->nodeName === 'ul' ? 'bullet' : 'ordered');
                if (! $runs || end($runs)['kind'] !== $kind) {
                    $runs[] = ['kind' => $kind, 'items' => []];
                }
                $runs[count($runs) - 1]['items'][] = $li;
            }
            foreach ($runs as $run) {
                $el = $dom->createElement($run['kind'] === 'bullet' ? 'ul' : 'ol');
                foreach ($run['items'] as $li) {
                    $li->removeAttribute('data-list');
                    $el->appendChild($li);
                }
                $list->parentNode->insertBefore($el, $list);
            }
            $list->parentNode->removeChild($list);
        }

        foreach ($xp->query('//*[@class]') as $el) {
            $cls = $el->getAttribute('class');
            if (preg_match('/ql-align-(center|right|justify)/', $cls, $m)) {
                $el->setAttribute('style', trim($el->getAttribute('style').';text-align:'.$m[1], ';'));
            }
            if (preg_match('/ql-indent-(\d)/', $cls, $m)) {
                $el->setAttribute('style', trim($el->getAttribute('style').';margin-left:'.($m[1] * 18).'px', ';'));
            }
            $el->removeAttribute('class');
        }

        $root = $dom->getElementById('tirroot') ?: $xp->query('//div[@id="tirroot"]')->item(0);
        $out = '';
        foreach ($root->childNodes as $n) {
            $out .= $dom->saveHTML($n);
        }

        // Blank paragraphs typed as spacing only waste room on paper.
        $out = preg_replace('#<p>(\s|<br\s*/?>|&nbsp;|\xC2\xA0)*</p>#iu', '', $out);

        return trim($out);
    }

    /** Photo as a small base64 JPEG so dompdf never has to fetch a signed URL or hold a 12 MP picture. */
    protected function pdfImage(string $bytes): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        // Phones store the photo unrotated and put the orientation in EXIF, which GD ignores.
        if (function_exists('exif_read_data') && str_starts_with($bytes, "\xFF\xD8")) {
            $stream = fopen('php://temp', 'r+');
            fwrite($stream, $bytes);
            rewind($stream);
            $angle = [3 => 180, 6 => 270, 8 => 90][(int) (@exif_read_data($stream)['Orientation'] ?? 1)] ?? 0;
            fclose($stream);
            if ($angle) {
                $img = imagerotate($img, $angle, 0);
            }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = 900;
        if ($w > $max) {
            $nh = (int) round($h * $max / $w);
            $dst = imagecreatetruecolor($max, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $max, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } else {
            $dst = imagecreatetruecolor($w, $h);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopy($dst, $img, 0, 0, 0, 0, $w, $h);
            imagedestroy($img);
            $img = $dst;
        }
        ob_start();
        imagejpeg($img, null, 80);
        $jpg = ob_get_clean();
        imagedestroy($img);

        return 'data:image/jpeg;base64,'.base64_encode($jpg);
    }

    public function pdf($hash)
    {
        $r = $this->findByHash($hash);
        abort_unless($this->actionsFor($r)['can_view'], 403, 'You do not have access to this incident report.');
        abort_unless($r->status_pekerjaan === 'APPROVED', 403, 'The PDF is available once the report is fully approved.');

        // Reports approved before numbering existed get their number the first time the PDF is opened.
        if (! $r->report_no) {
            $signed = TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', 'A')->max('aprv_dateafter');
            $this->saveWithReportNo($r, $signed ? Carbon::parse($signed) : now());
        }

        $id = Carbon::parse($r->incident_date)->locale('id');
        $hm = fn ($t) => $t ? str_replace(':', '.', substr((string) $t, 0, 5)).' WIB' : null;
        $day = $id->translatedFormat('l, d F Y');

        // Photos grouped by upload batch; the batch note is the caption. Other files are only listed.
        $meta = TrIncidentReportAttachment::where('incident_id', $r->incident_id)->get()->keyBy('attachment_id');
        $rows = \App\Models\TrAttachment::where('refnbr', $r->incident_id)->where('doctype', self::DOCTYPE)->where('status', 'A')->orderBy('id')->get();
        $groups = [];
        $files = [];
        if ($rows->isNotEmpty()) {
            $cfg = config('filesystems.disks.gcs');
            $key = $cfg['key_file'];
            if (! \Illuminate\Support\Str::startsWith($key, ['/', 'C:\\', 'D:\\'])) {
                $key = base_path($key);
            }
            $bucket = (new \Google\Cloud\Storage\StorageClient(['projectId' => $cfg['project_id'], 'keyFilePath' => $key]))->bucket($cfg['bucket']);
            foreach ($rows as $a) {
                if (! preg_match('/^(jpe?g|png|gif|webp)$/i', (string) $a->extention)) {
                    $files[] = $a->attachment_name.'.'.$a->extention;

                    continue;
                }
                try {
                    $src = $this->pdfImage($bucket->object(rtrim($a->folder, '/').'/'.$a->filename)->downloadAsString());
                } catch (\Throwable $e) {
                    report($e);
                    $src = null;
                }
                if (! $src) {
                    continue;
                }
                $bid = $meta[$a->id]->batch_id ?? ('x'.$a->id);
                $groups[$bid]['note'] = $meta[$a->id]->note ?? '';
                $groups[$bid]['images'][] = $src;
            }
        }

        $lines = TrApproval::query()->where('refnbr', $r->incident_id)->where('aprv_doctype', self::DOCTYPE)->where('status', 'A')->get()
            ->sortBy(fn ($x) => (float) $x->aprv_leveling)->values();
        $names = DB::connection('pgsql2')->table('ms_user')->whereIn('username', array_filter([$r->created_by]))->pluck('name', 'username');
        $doneAt = $lines->max('aprv_dateafter');

        $victims = [
            'human' => $r->victim_human ? ($r->victim_human_descr ?: 'Ada') : '-',
            'object' => $r->victim_object ? ($r->victim_object_descr ?: 'Ada') : '-',
        ];

        $formNo = ['SECURITY' => 'SEC-CL-F-27'][$r->department_opr_id] ?? '';
        $typeName = MsDepartmentOpr::where('department_opr_id', $r->department_opr_id)->value('department_name');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pages.incident-report.pdf', [
            'r' => $r,
            'formNo' => $formNo,
            'typeName' => $typeName,
            'categoryName' => MsCategory::where('type', self::CATEGORY_TYPE)->where('categoryid', $r->category_id)->value('category_name'),
            'subCategoryName' => $this->subCategoryNames()[$r->sub_category_id] ?? null,
            'day' => $day,
            'reportTime' => $hm($r->report_time),
            'incidentTime' => $hm($r->incident_time),
            'victims' => $victims,
            'chronology' => $this->pdfRich($r->chronology),
            'actionTaken' => $this->pdfRich($r->action_taken),
            'analysis' => $this->pdfRich($r->preliminary_analysis),
            'followUp' => $this->pdfRich($r->follow_up_action),
            'disposition' => $this->pdfRich($r->disposition),
            'groups' => array_values($groups),
            'files' => $files,
            'creatorName' => $names[$r->created_by] ?? $r->created_by,
            'lines' => $lines,
            'signDate' => ($doneAt ? Carbon::parse($doneAt) : now())->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('a4')->stream('Berita-Acara-'.$r->incident_id.'.pdf');
    }

    public function reject(Request $request, $hash)
    {
        $r = $this->findByHash($hash);
        $user = auth()->user();

        $request->validate(['reason' => 'required']);

        $docUrl = url('/showcreateincidentreport/'.Hashids::encode($r->id));
        $ctl = app(ApprovalController::class);

        $result = $ctl->rejectStep(
            $r->incident_id,
            self::DOCTYPE,
            $user->username,
            $user->name,
            function (string $refnbr, Carbon $now) use ($r, $docUrl, $ctl) {
                try {
                    $ctl->notifyRequesterOnStatus($r->incident_id, 'Incident Report', 'R', $r->created_by, $docUrl, [
                        'cpnyid' => $r->cpny_id,
                        'deptname' => $r->department_opr_id,
                        'info' => $r->incident_place,
                    ]);
                } catch (\Throwable $e) {
                    report($e);
                }
            },
            // Runs before the approval commits: if the report cannot be saved, the approval is rolled back too.
            function () use ($r, $user, $request) {
                DB::connection('pgsql7')->transaction(function () use ($r, $user, $request) {
                    $r->update(['status' => 'X', 'status_pekerjaan' => 'REJECTED', 'cancel_reason' => $request->reason, 'updated_by' => $user->username]);
                    $this->logActivity($r, 'Rejected - Report Cancelled', $request->reason);
                });
            }
        );

        if (! $result['ok']) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Reject failed'], 403);
        }

        return response()->json(['success' => true, 'message' => 'Incident report rejected and cancelled.']);
    }

    public function revise(Request $request, $hash)
    {
        $r = $this->findByHash($hash);
        $user = auth()->user();

        $request->validate(['reason' => 'required']);

        $docUrl = url('/showcreateincidentreport/'.Hashids::encode($r->id));
        $ctl = app(ApprovalController::class);

        $result = $ctl->reviseStep(
            $r->incident_id,
            self::DOCTYPE,
            $user->username,
            $user->name,
            function (string $refnbr, Carbon $now) use ($r, $user, $request, $docUrl, $ctl) {
                DB::connection('pgsql7')->transaction(function () use ($r, $user, $request) {
                    $r->update(['status_pekerjaan' => 'REVISION', 'updated_by' => $user->username]);
                    $this->logActivity($r, 'Revision Requested', $request->reason);
                });

                try {
                    $ctl->notifyRequesterOnStatus($r->incident_id, 'Incident Report', 'D', $r->created_by, $docUrl, [
                        'cpnyid' => $r->cpny_id,
                        'deptname' => $r->department_opr_id,
                        'info' => $r->incident_place,
                    ]);
                } catch (\Throwable $e) {
                    report($e);
                }
            },
            true // commit the approval only after the report is saved
        );

        if (! $result['ok']) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Revise failed'], 403);
        }

        return response()->json(['success' => true, 'message' => 'Sent back to the creator for revision.']);
    }
    public function attach(Request $request, $hash)
    {
        $r = $this->findByHash($hash);

        abort_unless($this->actionsFor($r)['can_attach'], 403, 'Attachments can no longer be added to this report.');

        $request->validate([
            'attachments' => 'required|array|min:1',
            'attachments.*' => 'file|max:5120|mimes:jpg,jpeg,png,gif,webp,heic,pdf,doc,docx,xls,xlsx,mp4,mov,avi,mkv,webm,3gp',
            'attachment_note' => 'nullable|string|max:1000',
        ]);

        $failed = $this->uploadFiles($request, $r);
        $done = count((array) $request->file('attachments')) - count($failed);
        if ($done < 1) {
            return response()->json(['success' => false, 'message' => 'The upload failed. Please try again.'], 500);
        }
        $this->logActivity($r, 'Attachment Added', $done.' file(s) attached.');

        return $this->savedResponse('Attachment uploaded.', $failed);
    }
    public function cancel(Request $request, $hash)
    {
        $r = $this->findByHash($hash);

        abort_unless($this->actionsFor($r)['can_cancel'], 403);

        $request->validate(['reason' => 'required']);

        DB::connection('pgsql7')->transaction(function () use ($r, $request) {
            $r->update([
                'status' => 'X',
                'status_pekerjaan' => 'CANCEL',
                'cancel_reason' => $request->reason,
                'updated_by' => auth()->user()->username,
            ]);
            $this->logActivity($r, 'Cancelled', $request->reason);
        });

        // Close any still-pending approval lines.
        TrApproval::query()
            ->where('refnbr', $r->incident_id)
            ->where('aprv_doctype', self::DOCTYPE)
            ->where('status', 'P')
            ->update(['status' => 'X']);

        return response()->json(['success' => true, 'message' => 'Incident report cancelled.']);
    }
}
