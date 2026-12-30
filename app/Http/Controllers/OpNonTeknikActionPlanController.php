<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\TrApproval;
use App\Models\TrMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Operation Non Teknik > Action Plan.
 * A tree of any depth (Target > Sub target > Activity ...) kept in tr_action_plan (parent_id). Only a leaf is scheduled:
 * it has one plan_date, can be rescheduled (reason required, history in tr_action_plan_log), and is marked Done with a date.
 * The state of a leaf is derived: Done, Outstanding (still open after its date) or Upcoming (open, date today or later).
 * A parent only rolls up its leaves (progress, date range) on the screen.
 */
class OpNonTeknikActionPlanController extends Controller
{
    use UploadsToGcs, \App\Http\Controllers\Traits\ActionPlanImport;

    private const CONN = 'pgsql7';

    /** Every Done is a document (ACT + YY + MM + 5 digits) with its own approval line. */
    private const DOCTYPE = 'ACT';

    private const DOC_STATUS = ['P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'D' => 'Revise', 'X' => 'Cancelled'];

    /** Folder inside the GCS attachment bucket. */
    private const FILE_FOLDER = 'att-action-plan';

    private const FILE_MAX_KB = 5120;

    /** Top level counts as level 1. */
    private const MAX_DEPTH = 5;

    private function db()
    {
        return DB::connection(self::CONN);
    }

    /** Companies in the user's scope, his own first (the screens preselect the first one). */
    private function companies()
    {
        $own = collect(explode(',', (string) Auth::user()->cpny_id))->map(fn ($x) => trim($x))->filter()->all();
        $ids = array_values(Auth::user()->scopedCompanyIds());
        $ids = array_values(array_unique(array_merge(array_intersect($own, $ids), $ids)));

        return DB::connection('pgsql2')->table('ms_company')->where('status', 'A')->whereIn('cpny_id', $ids)
            ->get(['cpny_id', 'cpny_name'])
            ->sortBy(fn ($c) => array_search($c->cpny_id, $ids))->values();
    }

    /** Operation departments (IAM ms_department_opr): id => name. The plan is made per one of these. */
    private function opsDepartments(): array
    {
        return DB::connection('pgsql2')->table('ms_department_opr')->where('status', 'A')->whereNull('deleted_at')
            ->orderBy('department_name')->pluck('department_name', 'department_opr_id')->all();
    }

    /** OMACCESS, GMACCESS, DIRECTORACCESS, ACTIONPLANACCESS and admin look at every operation department (inside their companies); everyone else only at their own. */
    private function seesAllDepartments(): bool
    {
        $u = Auth::user();

        return (bool) ($u && ($u->isAdmin() || $u->hasFullDataScope() || $u->hasRole('OMACCESS') || $u->hasRole('GMACCESS') || $u->hasRole('DIRECTORACCESS') || $u->hasRole('ACTIONPLANACCESS')));
    }

    /** The operation departments the user belongs to: his IAM department(s) (users.department_id, comma separated) mapped through ms_department.department_opr_id, upper case. */
    private function ownDepartmentIds(): array
    {
        $iam = collect(explode(',', (string) Auth::user()->department_id))->map(fn ($x) => trim($x))->filter()->values();

        return DB::connection('pgsql2')->table('ms_department')->whereIn('department_id', $iam)->whereNotNull('department_opr_id')
            ->pluck('department_opr_id')->map(fn ($x) => strtoupper(trim($x)))->unique()->values()->all();
    }

    /** Operation departments this user may open (id => name), his own first. */
    private function departments(): array
    {
        $ops = $this->opsDepartments();
        $own = $this->ownDepartmentIds();
        $mine = array_filter($ops, fn ($name, $id) => in_array(strtoupper($id), $own, true), ARRAY_FILTER_USE_BOTH);

        return $this->seesAllDepartments() ? $mine + $ops : $mine;
    }

    /** Departments the user may change: admin all of them; only OPRNONTEKACCESS, and only its own department; the viewer roles only look. */
    private function editableDepartments(): array
    {
        $u = Auth::user();
        if (! $u) {
            return [];
        }
        if ($u->isAdmin()) {
            return array_keys($this->departments());
        }
        if (! $u->hasRole('OPRNONTEKACCESS')) {
            return [];
        }
        $own = $this->ownDepartmentIds();

        return array_values(array_filter(array_keys($this->departments()), fn ($id) => in_array(strtoupper($id), $own, true)));
    }

    private function canEdit(string $dept): bool
    {
        return in_array($dept, $this->editableDepartments(), true);
    }

    private function abortUnlessScope(string $cpny, string $dept): void
    {
        abort_unless($this->companies()->contains('cpny_id', $cpny), 403, 'You cannot open this company.');
        abort_unless(array_key_exists($dept, $this->departments()), 403, 'You cannot open this department.');
    }

    /** Item for a change: must be in the user's scope and the user must be allowed to edit its department. */
    private function itemForEdit(int $id): object
    {
        abort_unless(Auth::check(), 403);
        $item = $this->db()->table('tr_action_plan')->where('id', $id)->first();
        abort_unless($item, 404);
        $this->abortUnlessScope($item->cpny_id, $item->department_id);
        abort_unless($this->canEdit($item->department_id), 403, 'You have no access to change this department\'s action plan.');
        abort_if($item->status === 'X', 422, 'This item is cancelled.');

        return $item;
    }

    private function hasChildren(int $id): bool
    {
        return $this->db()->table('tr_action_plan')->where('parent_id', $id)->where('status', '!=', 'X')->exists();
    }

    private function depthOf(?int $id): int
    {
        $d = 0;
        while ($id && $d < 20) {
            $d++;
            $id = $this->db()->table('tr_action_plan')->where('id', $id)->value('parent_id');
        }

        return $d;
    }

    private function log(int $planId, string $action, ?string $old = null, ?string $new = null, ?string $remark = null, array $files = [], ?int $dateId = null): void
    {
        $this->db()->table('tr_action_plan_log')->insert([
            'plan_id' => $planId, 'date_id' => $dateId, 'action' => $action, 'old_date' => $old, 'new_date' => $new,
            'remark' => $remark, 'attachments' => $files ? json_encode($files) : null,
            'created_by' => Auth::user()->username, 'created_at' => now(),
        ]);
    }

    /** The Description of an update / done is rich text: keep simple formatting only, drop every other tag and attribute, and insist on some real text. */
    private function richRemark(string $html): string
    {
        $html = trim($html);
        if ($html !== '' && ! preg_match('/<\/?[a-z][^>]*>/i', $html)) {
            $html = '<p>'.str_replace("\n", '</p><p>', e($html)).'</p>';
        }
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><s><ol><ul><li><a>');
        $html = preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', function ($m) {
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
        }, $html);
        $text = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', $html)), ENT_QUOTES | ENT_HTML5));
        abort_if($text === '', 422, 'Please write a description.');
        abort_if(mb_strlen($text) > 2000, 422, 'The description is too long (at most 2000 characters).');

        return $html;
    }

    /** Validation rules for an update / done: a description and at least one file, 5 MB each. */
    private function evidenceRules(): array
    {
        return [
            'remark' => 'required|string|max:8000',
            'files' => 'required|array|min:1',
            'files.*' => 'file|max:'.self::FILE_MAX_KB,
        ];
    }

    private function evidenceMessages(): array
    {
        return [
            'remark.required' => 'Please write a description.',
            'files.required' => 'Please attach at least one file.',
            'files.min' => 'Please attach at least one file.',
            'files.*.max' => 'Each file must be 5 MB or smaller.',
            'files.*.uploaded' => 'A file could not be uploaded. Each file must be 5 MB or smaller.',
            'files.*.file' => 'A file could not be uploaded.',
        ];
    }

    /** Send the files to GCS; returns [{path, name, size}] for the log row. */
    private function uploadFiles(Request $request): array
    {
        $saved = [];
        try {
            foreach ((array) $request->file('files') as $f) {
                $saved[] = ['path' => $this->gcsUpload($f, self::FILE_FOLDER), 'name' => $f->getClientOriginalName(), 'size' => $f->getSize()];
            }
        } catch (\Throwable $e) {
            foreach ($saved as $s) {
                $this->gcsDelete($s['path']);
            }
            report($e);
            abort(422, 'The files could not be uploaded. Please try again.');
        }

        return $saved;
    }

    private function deleteUploaded(array $files): void
    {
        foreach ($files as $s) {
            $this->gcsDelete($s['path']);
        }
    }

    private function validDate(?string $d): bool
    {
        return (bool) $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    }

    private function inYear(string $date, int $year): void
    {
        abort_unless((int) substr($date, 0, 4) === $year, 422, "The date must be in the plan year $year.");
    }

    public function index()
    {
        abort_unless(Auth::check(), 403);
        $departments = $this->departments();

        return view('pages.opnonteknik.action-plan', [
            'companies' => $this->companies(),
            'departments' => collect($departments)->map(fn ($n, $id) => ['id' => $id, 'name' => $n])->values(),
            'editDepartments' => $this->editableDepartments(),
            'today' => now()->toDateString(),
            'year' => (int) now()->format('Y'),
            'maxDepth' => self::MAX_DEPTH,
            // what one submit can carry on this server; PHP drops files above these without saying so
            'maxUploadFiles' => (int) ini_get('max_file_uploads'),
            'maxUploadBytes' => ini_parse_quantity((string) ini_get('post_max_size')),
        ]);
    }

    /** Whole tree of a company + department + year, plus the counts and the plan years that exist. */
    /**
     * People who can be the PIC of a plan: active ms_user whose company list includes the company and whose IAM department(s)
     * are linked to this operation department (ms_department.department_opr_id). Returns [{username, name}], sorted by name.
     */
    private function picUsers(string $cpny, string $dept): array
    {
        $iam = DB::connection('pgsql2')->table('ms_department')->where('department_opr_id', $dept)->pluck('department_id')
            ->map(fn ($x) => strtoupper(trim($x)))->all();
        if (! $iam) {
            return [];
        }
        $users = \App\Models\User::where('status', 'A')
            ->where(function ($q) use ($iam) {
                foreach ($iam as $d) {
                    $q->orWhere('department_id', 'ilike', '%'.$d.'%');
                }
            })
            ->where('cpny_id', 'ilike', '%'.$cpny.'%')
            ->get(['username', 'name', 'cpny_id', 'department_id']);

        $tokens = fn ($s) => collect(explode(',', (string) $s))->map(fn ($x) => strtoupper(trim($x)))->filter()->all();

        return $users
            ->filter(fn ($u) => in_array(strtoupper($cpny), $tokens($u->cpny_id), true) && count(array_intersect($iam, $tokens($u->department_id))) > 0)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn ($u) => ['username' => $u->username, 'name' => $u->name])->values()->all();
    }

    /** A PIC must be somebody from that company + department list (empty = no PIC). */
    private function assertPic(?string $pic, string $cpny, string $dept): void
    {
        if ($pic === null || trim($pic) === '') {
            return;
        }
        $ok = collect($this->picUsers($cpny, $dept))->contains(fn ($u) => strcasecmp($u['username'], trim($pic)) === 0);
        abort_unless($ok, 422, 'Please pick the PIC from the list (people of this company and department).');
    }

    public function pics(Request $request): JsonResponse
    {
        abort_unless(Auth::check(), 403);
        $cpny = (string) $request->query('cpny_id');
        $dept = (string) $request->query('department_id');
        $this->abortUnlessScope($cpny, $dept);

        return response()->json($this->picUsers($cpny, $dept));
    }

    /** Public / company holidays of a year (date => name), for shading the calendar. */
    private function holidays(int $year): array
    {
        return \App\Models\SysCalendar::where('status', 'A')->whereNull('deleted_at')->where('internal_date_exception', true)
            ->whereBetween('date_calendar', ["$year-01-01", "$year-12-31"])->pluck('date_calendar_descr', 'date_calendar')
            ->mapWithKeys(fn ($d, $k) => [substr((string) $k, 0, 10) => $d])->all();
    }

    /**
     * The whole tree of a company + department + year as flat rows. A leaf carries its planned dates (each one its own occurrence:
     * state done / outstanding / upcoming) and an overall state: done when every date is done, outstanding when an open date is past,
     * upcoming otherwise, unscheduled when it has no date. plan_date of a leaf = the date that matters now (earliest overdue, else next).
     */
    private function planItems(string $cpny, string $dept, int $year)
    {
        $today = now()->toDateString();
        $rows = $this->db()->table('tr_action_plan')->where(['cpny_id' => $cpny, 'department_id' => $dept, 'plan_year' => $year])
            ->where('status', '!=', 'X')->orderBy('seq_no')->orderBy('id')->get();
        $byId = $rows->keyBy('id');
        $parents = $rows->pluck('parent_id')->filter()->unique()->flip();
        $dates = $rows->isEmpty() ? collect() : $this->db()->table('tr_action_plan_date')->whereIn('plan_id', $rows->pluck('id'))->where('status', '!=', 'X')
            ->orderBy('plan_date')->orderBy('id')->get()->groupBy('plan_id');
        // the approval document of a done date (ACT number + status), when it has one
        $docNos = $dates->flatMap(fn ($g) => $g->pluck('doc_no'))->filter()->unique()->values()->all();
        $docs = $docNos ? $this->db()->table('tr_action_plan_doc')->whereIn('doc_no', $docNos)->get(['id', 'doc_no', 'status'])->keyBy('doc_no') : collect();
        $returned = $this->returnedDocs($dates->flatten(1)->pluck('id')->all());
        $locked = array_flip($this->approvalStarted($docs->where('status', 'P')->pluck('doc_no')->all()));
        // PIC is a username: show the person's name
        $picNames = DB::connection('pgsql2')->table('ms_user')->whereIn(DB::raw('lower(username)'), $rows->pluck('pic')->filter()->map(fn ($p) => strtolower($p))->unique()->values()->all())
            ->pluck('name', 'username')->mapWithKeys(fn ($n, $u) => [strtolower($u) => $n])->all();

        return $rows->map(function ($r) use ($byId, $parents, $today, $picNames, $dates, $docs, $returned, $locked) {
            $path = [];
            for ($p = $r->parent_id, $i = 0; $p && isset($byId[$p]) && $i < 20; $p = $byId[$p]->parent_id, $i++) {
                array_unshift($path, $byId[$p]->name);
            }
            $leaf = ! isset($parents[$r->id]);
            $occ = [];
            $state = null;
            $planDate = null;
            $doneDate = null;
            if ($leaf) {
                $occ = $dates->get($r->id, collect())->map(fn ($d) => [
                    'id' => (int) $d->id, 'plan_date' => $d->plan_date, 'orig_date' => $d->orig_date, 'reschedule_count' => (int) $d->reschedule_count,
                    'done_date' => $d->done_date, 'done_remark' => $d->done_remark,
                    'doc_no' => $d->doc_no ?? null, 'doc_status' => isset($docs[$d->doc_no ?? '']) ? $docs[$d->doc_no]->status : null, 'doc_eid' => isset($docs[$d->doc_no ?? '']) ? Hashids::encode($docs[$d->doc_no]->id) : null,
                    'state' => $d->status === 'D' ? 'done' : ($d->plan_date < $today ? 'outstanding' : 'upcoming'),
                    'returned' => $returned[$d->id] ?? null,
                    // Reopen only while the document is still waiting and nobody has approved it
                    'locked' => isset($docs[$d->doc_no ?? '']) && ($docs[$d->doc_no]->status !== 'P' || isset($locked[$d->doc_no])),
                ])->values();
                $open = $occ->where('state', '!=', 'done');
                if ($occ->isEmpty()) {
                    $state = 'unscheduled';
                } elseif ($open->isEmpty()) {
                    $state = 'done';
                    $planDate = $occ->max('plan_date');
                    $doneDate = $occ->max('done_date');
                } else {
                    $late = $open->where('state', 'outstanding');
                    $state = $late->isNotEmpty() ? 'outstanding' : 'upcoming';
                    $planDate = ($late->isNotEmpty() ? $late : $open)->min('plan_date');
                }
                $occ = $occ->all();
            }

            return [
                'id' => (int) $r->id, 'parent_id' => $r->parent_id ? (int) $r->parent_id : null, 'name' => $r->name, 'pic' => $r->pic, 'pic_name' => $r->pic ? ($picNames[strtolower($r->pic)] ?? $r->pic) : null,
                'leaf' => $leaf, 'state' => $state, 'plan_date' => $planDate, 'done_date' => $doneDate, 'dates' => $occ,
                'reschedule_count' => collect($occ)->sum('reschedule_count'), 'path' => implode(' › ', $path),
            ];
        })->values();
    }

    /** The newest approval document of each date (date id => row). */
    private function latestDocs(array $dateIds)
    {
        return $dateIds ? $this->db()->table('tr_action_plan_doc')->whereIn('date_id', $dateIds)->orderBy('id')->get()->keyBy('date_id') : collect();
    }

    /** Dates whose Done came back from approval (Revise / Reject): what was sent, and why it was returned. */
    private function returnedDocs(array $dateIds): array
    {
        $docs = $this->latestDocs($dateIds)->whereIn('status', ['D', 'R']);
        if ($docs->isEmpty()) {
            return [];
        }
        $notes = TrMessage::where('doctype', self::DOCTYPE)->whereIn('message_type', ['REVISE', 'REJECT'])->whereIn('refnbr', $docs->pluck('doc_no')->all())
            ->whereNull('deleted_at')->orderBy('id')->get(['refnbr', 'name', 'message'])->keyBy('refnbr');

        return $docs->map(fn ($d) => [
            'status' => $d->status, 'doc_no' => $d->doc_no, 'doc_eid' => Hashids::encode($d->id),
            'done_date' => substr((string) $d->done_date, 0, 10), 'remark' => $d->remark,
            'files' => collect($d->attachments ? json_decode($d->attachments, true) : [])->map(fn ($f, $i) => ['i' => $i, 'name' => $f['name'], 'size' => $f['size'] ?? 0])->values(),
            'reason' => isset($notes[$d->doc_no]) ? $notes[$d->doc_no]->message : null,
            'by' => isset($notes[$d->doc_no]) ? $notes[$d->doc_no]->name : null,
        ])->all();
    }

    /** Every planned date of every leaf as one flat list (an item row + the date), for counts and the schedule. */
    private function occurrences($items)
    {
        return $items->where('leaf', true)->flatMap(fn ($i) => collect($i['dates'])->map(fn ($d) => [
            'item_id' => $i['id'], 'name' => $i['name'], 'path' => $i['path'], 'pic' => $i['pic'], 'pic_name' => $i['pic_name'],
        ] + $d))->values();
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless(Auth::check(), 403);
        $cpny = (string) $request->input('cpny_id');
        $dept = (string) $request->input('department_id');
        $year = (int) $request->input('year') ?: (int) now()->format('Y');
        $this->abortUnlessScope($cpny, $dept);
        $today = now()->toDateString();
        $items = $this->planItems($cpny, $dept, $year);
        $occ = $this->occurrences($items);

        return response()->json([
            'today' => $today, 'year' => $year, 'items' => $items, 'holidays' => $this->holidays($year),
            // counted per planned date; "unscheduled" = activities that have no date yet
            'counts' => [
                'outstanding' => $occ->where('state', 'outstanding')->count(),
                'upcoming' => $occ->where('state', 'upcoming')->count(),
                'done' => $occ->where('state', 'done')->count(),
                'revise' => $occ->where('returned.status', 'D')->count(),
                'reject' => $occ->where('returned.status', 'R')->count(),
                'unscheduled' => $items->where('leaf', true)->where('state', 'unscheduled')->count(),
                'total' => $occ->count(),
            ],
            'years' => $this->db()->table('tr_action_plan')->where(['cpny_id' => $cpny, 'department_id' => $dept])->distinct()->pluck('plan_year'),
        ]);
    }

    /** Printable yearly plan (A4 landscape): the tree with dates and status, then the schedule month by month. */
    public function pdf(Request $request)
    {
        abort_unless(Auth::check(), 403);
        $cpny = (string) $request->query('cpny_id');
        $dept = (string) $request->query('department_id');
        $year = (int) $request->query('year') ?: (int) now()->format('Y');
        $this->abortUnlessScope($cpny, $dept);

        $items = $this->planItems($cpny, $dept, $year);
        $kids = $items->groupBy(fn ($i) => $i['parent_id'] ?? 0);
        $rows = [];
        $walk = function ($parent, $prefix, $depth) use (&$walk, &$rows, $kids) {
            foreach ($kids->get($parent, collect())->values() as $idx => $i) {
                $num = $prefix ? $prefix.'.'.($idx + 1) : (string) ($idx + 1);
                $rows[] = ['num' => $num, 'depth' => $depth, 'i' => $i];
                $walk($i['id'], $num, $depth + 1);
            }
        };
        $walk(0, '', 0);

        $occ = $this->occurrences($items);
        $byMonth = $occ->sortBy('plan_date')->groupBy(fn ($o) => (int) substr($o['plan_date'], 5, 2));
        $deptName = $this->departments()[$dept] ?? $dept;

        return \PDF::loadView('pages.opnonteknik.pdf_action_plan', [
            'company' => $this->companies()->firstWhere('cpny_id', $cpny),
            'deptName' => $deptName, 'year' => $year, 'today' => now()->toDateString(), 'rows' => $rows, 'byMonth' => $byMonth,
            'counts' => [
                'total' => $occ->count(), 'done' => $occ->where('state', 'done')->count(),
                'outstanding' => $occ->where('state', 'outstanding')->count(), 'upcoming' => $occ->where('state', 'upcoming')->count(),
            ],
        ])->setPaper('a4', 'landscape')->stream("action_plan_{$dept}_{$year}.pdf");
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::check(), 403);
        $v = $request->validate([
            'cpny_id' => 'required|string|max:20', 'department_id' => 'required|string|max:50', 'plan_year' => 'required|integer|between:2000,2100',
            'parent_id' => 'nullable|integer', 'name' => 'required|string|max:250', 'pic' => 'nullable|string|max:100',
            'plan_dates' => 'nullable|array|max:60', 'plan_dates.*' => 'date_format:Y-m-d',
        ]);
        $this->abortUnlessScope($v['cpny_id'], $v['department_id']);
        abort_unless($this->canEdit($v['department_id']), 403, 'You have no access to change this department\'s action plan.');
        $this->assertPic($v['pic'] ?? null, $v['cpny_id'], $v['department_id']);
        $parentId = $v['parent_id'] ?? null;
        $year = (int) $v['plan_year'];
        $planDates = collect($v['plan_dates'] ?? [])->filter()->unique()->sort()->values();
        foreach ($planDates as $d) {
            $this->inYear($d, $year);
        }

        $id = $this->db()->transaction(function () use ($v, $parentId, $year, $planDates) {
            if ($parentId) {
                $parent = $this->db()->table('tr_action_plan')->where('id', $parentId)->lockForUpdate()->first();
                abort_unless($parent && $parent->cpny_id === $v['cpny_id'] && $parent->department_id === $v['department_id'] && (int) $parent->plan_year === $year && $parent->status !== 'X', 422, 'The parent item was not found.');
                abort_if($this->depthOf($parentId) >= self::MAX_DEPTH, 422, 'The plan can be at most '.self::MAX_DEPTH.' levels deep.');
                if (! $this->hasChildren($parentId)) {
                    $own = $this->db()->table('tr_action_plan_date')->where('plan_id', $parentId)->where('status', '!=', 'X');
                    abort_if((clone $own)->where('status', 'D')->exists(), 422, 'This activity already has completed dates, so it cannot get sub items.');
                    if ((clone $own)->exists()) {
                        // the first child turns a scheduled leaf into a parent: its open dates are dropped, the schedule now lives on its children
                        $this->db()->table('tr_action_plan_date')->where('plan_id', $parentId)->where('status', 'O')->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
                        $this->log($parentId, 'PARENT', null, null, 'Became a parent item; its dates were removed, the schedule moves to its children.');
                    }
                }
            }
            $seq = 1 + (int) $this->db()->table('tr_action_plan')->where(['cpny_id' => $v['cpny_id'], 'department_id' => $v['department_id'], 'plan_year' => $year])
                ->when($parentId, fn ($q) => $q->where('parent_id', $parentId), fn ($q) => $q->whereNull('parent_id'))->max('seq_no');
            $id = $this->db()->table('tr_action_plan')->insertGetId([
                'cpny_id' => $v['cpny_id'], 'department_id' => $v['department_id'], 'plan_year' => $year, 'parent_id' => $parentId, 'seq_no' => $seq,
                'name' => trim($v['name']), 'pic' => $v['pic'] ?? null, 'status' => 'O', 'created_by' => Auth::user()->username, 'created_at' => now(),
            ]);
            $this->log($id, 'CREATE');
            foreach ($planDates as $d) {
                $this->insertDate($id, $d);
            }

            return $id;
        });

        return response()->json(['success' => true, 'id' => $id]);
    }

    /** One planned date of an activity (+ its history line). */
    private function insertDate(int $planId, string $date): int
    {
        $did = $this->db()->table('tr_action_plan_date')->insertGetId([
            'plan_id' => $planId, 'plan_date' => $date, 'orig_date' => $date, 'status' => 'O', 'created_by' => Auth::user()->username, 'created_at' => now(),
        ]);
        $this->log($planId, 'SCHEDULE', null, $date, null, [], $did);

        return $did;
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->itemForEdit($id);
        $v = $request->validate([
            'name' => 'required|string|max:250', 'pic' => 'nullable|string|max:100',
            'plan_dates' => 'nullable|array|max:60', 'plan_dates.*' => 'date_format:Y-m-d',
        ]);
        // keeping the PIC the item already has is always fine (the person may have moved since); a new one must come from the list
        if (strcasecmp((string) ($v['pic'] ?? ''), (string) $item->pic) !== 0) {
            $this->assertPic($v['pic'] ?? null, $item->cpny_id, $item->department_id);
        }
        // more planned dates can be added here (an activity imported without a date, or one that needs extra dates); dates it already has are skipped
        $newDates = collect($v['plan_dates'] ?? [])->filter()->unique()->sort()->values();
        if ($newDates->isNotEmpty()) {
            abort_if($this->hasChildren($id), 422, 'Only an item without sub items has dates.');
            $newDates->each(fn ($d) => $this->inYear($d, (int) $item->plan_year));
        }
        $this->db()->transaction(function () use ($id, $v, $newDates) {
            $this->db()->table('tr_action_plan')->where('id', $id)->update([
                'name' => trim($v['name']), 'pic' => $v['pic'] ?? null, 'updated_by' => Auth::user()->username, 'updated_at' => now(),
            ]);
            $have = $this->db()->table('tr_action_plan_date')->where('plan_id', $id)->where('status', '!=', 'X')->pluck('plan_date')->map(fn ($d) => substr((string) $d, 0, 10))->all();
            foreach ($newDates->diff($have) as $d) {
                $this->insertDate($id, $d);
            }
        });

        return response()->json(['success' => true]);
    }

    /** A planned date (occurrence) that may be changed: the user may edit its department and it is not removed. Returns [occurrence, item]. */
    private function dateForEdit(int $did): array
    {
        abort_unless(Auth::check(), 403);
        $occ = $this->db()->table('tr_action_plan_date')->where('id', $did)->first();
        abort_unless($occ, 404);
        abort_if($occ->status === 'X', 422, 'This date was removed.');
        $item = $this->itemForEdit((int) $occ->plan_id);
        abort_if($this->hasChildren((int) $item->id), 422, 'Only an item without sub items has dates.');

        return [$occ, $item];
    }

    /** Add one more planned date to an activity. */
    public function addDate(Request $request, int $id): JsonResponse
    {
        $item = $this->itemForEdit($id);
        $v = $request->validate(['plan_date' => 'required|date_format:Y-m-d']);
        abort_if($this->hasChildren($id), 422, 'Only an item without sub items has dates.');
        $this->inYear($v['plan_date'], (int) $item->plan_year);
        abort_if($this->db()->table('tr_action_plan_date')->where('plan_id', $id)->where('status', '!=', 'X')->where('plan_date', $v['plan_date'])->exists(), 422, 'This activity already has that date.');
        $this->db()->transaction(fn () => $this->insertDate($id, $v['plan_date']));

        return response()->json(['success' => true]);
    }

    /** Move one planned date. The reason is required. */
    public function reschedule(Request $request, int $did): JsonResponse
    {
        [$occ, $item] = $this->dateForEdit($did);
        $v = $request->validate(['plan_date' => 'required|date_format:Y-m-d', 'remark' => 'required|string|max:1000'], ['remark.required' => 'Please give the reason for rescheduling.']);
        abort_if($occ->status === 'D', 422, 'This date is already done. Reopen it to reschedule.');
        abort_if($v['plan_date'] < now()->toDateString(), 422, 'Pick today or a later date.');
        $this->inYear($v['plan_date'], (int) $item->plan_year);
        abort_if($occ->plan_date === $v['plan_date'], 422, 'That is already the planned date.');
        abort_if($this->db()->table('tr_action_plan_date')->where('plan_id', $item->id)->where('status', '!=', 'X')->where('plan_date', $v['plan_date'])->exists(), 422, 'This activity already has that date.');

        $this->db()->transaction(function () use ($did, $occ, $item, $v) {
            $this->db()->table('tr_action_plan_date')->where('id', $did)->update([
                'plan_date' => $v['plan_date'], 'reschedule_count' => $occ->reschedule_count + 1, 'updated_by' => Auth::user()->username, 'updated_at' => now(),
            ]);
            $this->log((int) $item->id, 'RESCHEDULE', $occ->plan_date, $v['plan_date'], trim($v['remark']), [], $did);
        });

        return response()->json(['success' => true]);
    }

    public function done(Request $request, int $did)
    {
        [$occ, $item] = $this->dateForEdit($did);
        // coming back from approval: the files sent before can be kept (keep[] = their positions). Revise keeps its document number, Reject gets a new one.
        $prev = $this->latestDocs([$did])->get($did);
        // a done date can only be sent again after Revise
        abort_if($occ->status === 'D' && ($prev->status ?? null) !== 'D', 422, 'This date is already done.');
        $prev = $prev && in_array($prev->status, ['D', 'R'], true) ? $prev : null;
        $prevFiles = $prev && $prev->attachments ? json_decode($prev->attachments, true) : [];
        $kept = array_values(array_intersect_key($prevFiles, array_flip(array_map('intval', (array) $request->input('keep', [])))));
        $rules = $this->evidenceRules();
        if ($kept) {
            $rules['files'] = 'nullable|array';
        }
        $v = $request->validate(['done_date' => 'required|date_format:Y-m-d'] + $rules, $this->evidenceMessages());
        abort_if($v['done_date'] > now()->toDateString(), 422, 'The done date cannot be in the future.');
        $v['remark'] = $this->richRemark($v['remark']);

        $files = $this->uploadFiles($request);
        $docNo = null;
        $user = Auth::user()->username;
        try {
            // the date is done, its document is made and its approval line starts: all or nothing (no approval line = nothing is saved)
            $docId = $this->db()->transaction(function () use ($did, $occ, $item, $v, $files, $kept, $prev, $user, &$docNo) {
                // two people marking the same date: the second one waits here and is turned away
                $lock = $this->db()->table('tr_action_plan_date')->where('id', $did)->lockForUpdate()->first();
                abort_unless($lock && $lock->status === 'O', 422, 'This date was just changed by someone else. Reload and try again.');
                $all = array_merge($kept, $files);
                $this->db()->table('tr_action_plan_date')->where('id', $did)->update([
                    'status' => 'D', 'done_date' => $v['done_date'], 'done_remark' => $v['remark'], 'updated_by' => $user, 'updated_at' => now(),
                ]);
                $sent = ['status' => 'P', 'plan_date' => $occ->plan_date, 'done_date' => $v['done_date'], 'remark' => $v['remark'], 'attachments' => $all ? json_encode($all) : null];
                if ($prev && $prev->status === 'D') {
                    $docNo = $prev->doc_no;
                    $docId = (int) $prev->id;
                    $this->db()->table('tr_action_plan_doc')->where('id', $docId)->update($sent + ['updated_by' => $user, 'updated_at' => now()]);
                } else {
                    $docNo = $this->nextDocNo();
                    $docId = $this->db()->table('tr_action_plan_doc')->insertGetId($sent + [
                        'doc_no' => $docNo, 'cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year,
                        'plan_id' => $item->id, 'date_id' => $did, 'created_by' => $user, 'created_at' => now(),
                    ]);
                }
                $this->db()->table('tr_action_plan_date')->where('id', $did)->update(['doc_no' => $docNo]);
                $this->log((int) $item->id, 'DONE', $occ->plan_date, $v['done_date'], $v['remark'], $all, $did);
                try {
                    app(ApprovalController::class)->generateForDocument($docNo, self::DOCTYPE, $item->cpny_id, $item->department_id, $user, []);
                } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
                    abort(422, 'The approval line of this department is not set up yet (Manage Approval, doctype ACT). Nothing was saved.');
                }

                return $docId;
            });
        } catch (\Throwable $e) {
            $this->deleteUploaded($files);
            if ($docNo) {
                TrApproval::where(['refnbr' => $docNo, 'aprv_doctype' => self::DOCTYPE, 'status' => 'P'])->delete();
            }
            throw $e;
        }

        try {
            app(ApprovalController::class)->notifyFirstApprover($docNo, self::DOCTYPE, 'P', 'Action Plan', $this->docUrl($docId), $this->mailData($item, $user));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['success' => true, 'doc_no' => $docNo, 'eid' => Hashids::encode($docId)]);
    }

    /** Progress update on an open date: a description and the evidence files, kept in the history. */
    public function update_progress(Request $request, int $did): JsonResponse
    {
        [$occ, $item] = $this->dateForEdit($did);
        $request->validate($this->evidenceRules(), $this->evidenceMessages());
        abort_if($occ->status === 'D', 422, 'This date is already done.');
        $remark = $this->richRemark((string) $request->input('remark'));

        $files = $this->uploadFiles($request);
        try {
            $this->db()->transaction(function () use ($did, $occ, $item, $remark, $files) {
                $this->db()->table('tr_action_plan_date')->where('id', $did)->update(['updated_by' => Auth::user()->username, 'updated_at' => now()]);
                $this->log((int) $item->id, 'UPDATE', $occ->plan_date, null, $remark, $files, $did);
            });
        } catch (\Throwable $e) {
            $this->deleteUploaded($files);
            throw $e;
        }

        return response()->json(['success' => true]);
    }

    public function reopen(Request $request, int $did): JsonResponse
    {
        [$occ, $item] = $this->dateForEdit($did);
        abort_unless($occ->status === 'D', 422, 'Only a done date can be reopened.');
        $doc = ($occ->doc_no ?? null) ? $this->db()->table('tr_action_plan_doc')->where('doc_no', $occ->doc_no)->first() : null;
        abort_if($doc && $doc->status !== 'P', 422, $doc ? $doc->doc_no.' is '.(self::DOC_STATUS[$doc->status] ?? $doc->status).', so it cannot be reopened.' : '');
        abort_if($doc && $doc->status === 'P' && $this->approvalStarted([$doc->doc_no]), 422, 'An approver has already approved '.($doc->doc_no ?? '').', so it cannot be reopened.');
        $this->db()->transaction(function () use ($did, $occ, $item, $request, $doc) {
            $this->db()->table('tr_action_plan_date')->where('id', $did)->update([
                'status' => 'O', 'done_date' => null, 'done_remark' => null, 'doc_no' => null, 'updated_by' => Auth::user()->username, 'updated_at' => now(),
            ]);
            if ($doc) {
                // still waiting for approval: the document is cancelled with its open approval steps
                $cancelled = $this->db()->table('tr_action_plan_doc')->where('id', $doc->id)->where('status', 'P')->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
                abort_unless($cancelled > 0, 422, 'The approval of this date just changed. Reload and try again.');
                TrApproval::where(['refnbr' => $doc->doc_no, 'aprv_doctype' => self::DOCTYPE, 'status' => 'P'])->update(['status' => 'X']);
            }
            $this->log((int) $item->id, 'REOPEN', $occ->done_date, null, trim((string) $request->input('remark')) ?: null, [], $did);
        });

        return response()->json(['success' => true]);
    }

    /** Remove a planned date that is not done. */
    public function removeDate(int $did): JsonResponse
    {
        [$occ, $item] = $this->dateForEdit($did);
        abort_if($occ->status === 'D', 422, 'A done date cannot be removed. Reopen it first.');
        $this->db()->transaction(function () use ($did, $occ, $item) {
            $this->db()->table('tr_action_plan_date')->where('id', $did)->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
            $this->log((int) $item->id, 'REMOVE', $occ->plan_date, null, null, [], $did);
        });

        return response()->json(['success' => true]);
    }

    /** Open one attachment of a history entry through a short-lived signed GCS link. */
    public function file(int $id, int $log, int $n)
    {
        abort_unless(Auth::check(), 403);
        $item = $this->db()->table('tr_action_plan')->where('id', $id)->first();
        abort_unless($item, 404);
        $this->abortUnlessScope($item->cpny_id, $item->department_id);
        $row = $this->db()->table('tr_action_plan_log')->where(['id' => $log, 'plan_id' => $id])->first();
        $files = $row && $row->attachments ? json_decode($row->attachments, true) : [];
        abort_unless(isset($files[$n]) && str_starts_with($files[$n]['path'], self::FILE_FOLDER.'/') && ! str_contains($files[$n]['path'], '..'), 404);
        $url = $this->gcsSignedUrl($files[$n]['path'], 10);
        abort_unless($url, 404, 'The file is not available.');

        return redirect()->away($url);
    }

    /** Cancel an item with everything under it. Blocked when something below is already done. */
    public function cancel(int $id): JsonResponse
    {
        $item = $this->itemForEdit($id);
        $all = $this->db()->table('tr_action_plan')->where(['cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year])->where('status', '!=', 'X')->get();
        $ids = [$id];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($all->where('parent_id', $ids[$i]) as $c) {
                $ids[] = (int) $c->id;
            }
        }
        abort_if($this->db()->table('tr_action_plan_date')->whereIn('plan_id', $ids)->where('status', 'D')->exists(), 422, 'Something under this item is already done, so it cannot be cancelled.');

        $this->db()->transaction(function () use ($ids, $id) {
            $this->db()->table('tr_action_plan')->whereIn('id', $ids)->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
            $this->log($id, 'CANCEL', null, null, count($ids) > 1 ? 'Cancelled with '.(count($ids) - 1).' sub item(s).' : null);
        });

        return response()->json(['success' => true, 'cancelled' => count($ids)]);
    }

    /** Move an item one place up or down among the items under the same parent. */
    public function reorder(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['direction' => 'required|in:up,down']);
        $item = $this->itemForEdit($id);

        $this->db()->transaction(function () use ($item, $v) {
            $ids = $this->db()->table('tr_action_plan')
                ->where(['cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year])->where('status', '!=', 'X')
                ->when($item->parent_id, fn ($q) => $q->where('parent_id', $item->parent_id), fn ($q) => $q->whereNull('parent_id'))
                ->orderBy('seq_no')->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($x) => (int) $x)->all();
            $i = array_search((int) $item->id, $ids, true);
            $j = $v['direction'] === 'up' ? $i - 1 : $i + 1;
            abort_if($i === false || $j < 0 || $j >= count($ids), 422, 'It is already the '.($v['direction'] === 'up' ? 'first' : 'last').' one.');
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $pid) {
                $this->db()->table('tr_action_plan')->where('id', $pid)->update(['seq_no' => $n + 1]);
            }
            $this->log((int) $item->id, 'REORDER', null, null, 'Moved '.$v['direction'].'.');
        });

        return response()->json(['success' => true]);
    }

    /** Move an item (with everything under it) under another parent, or to the top level (parent_id empty). It goes last there. */
    public function move(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['parent_id' => 'nullable|integer']);
        $item = $this->itemForEdit($id);
        $newId = $v['parent_id'] ?? null;
        abort_if((int) ($newId ?? 0) === (int) ($item->parent_id ?? 0), 422, 'It is already there.');

        $this->db()->transaction(function () use ($item, $newId) {
            $all = $this->db()->table('tr_action_plan')->where(['cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year])
                ->where('status', '!=', 'X')->get()->keyBy('id');
            $kids = $all->groupBy('parent_id');
            $sub = [(int) $item->id];
            for ($i = 0; $i < count($sub); $i++) {
                foreach ($kids->get($sub[$i], collect()) as $k) {
                    $sub[] = (int) $k->id;
                }
            }
            $height = function (int $n) use (&$height, $kids) {
                return 1 + $kids->get($n, collect())->map(fn ($k) => $height((int) $k->id))->max();
            };

            $target = 'Top level';
            if ($newId) {
                $parent = $this->db()->table('tr_action_plan')->where('id', $newId)->lockForUpdate()->first();
                abort_unless($parent && $all->has($newId), 422, 'The new parent was not found.');
                abort_if(in_array((int) $newId, $sub, true), 422, 'An item cannot be moved under itself.');
                abort_if($this->depthOf((int) $newId) + $height((int) $item->id) > self::MAX_DEPTH, 422, 'The plan can be at most '.self::MAX_DEPTH.' levels deep.');
                if (! $this->hasChildren((int) $newId)) {
                    $own = $this->db()->table('tr_action_plan_date')->where('plan_id', $newId)->where('status', '!=', 'X');
                    abort_if((clone $own)->where('status', 'D')->exists(), 422, 'That activity already has completed dates, so it cannot get sub items.');
                    if ((clone $own)->exists()) {
                        // the first child turns a scheduled leaf into a parent: its open dates are dropped (same as adding a sub item)
                        $this->db()->table('tr_action_plan_date')->where('plan_id', $newId)->where('status', 'O')->update(['status' => 'X', 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
                        $this->log((int) $newId, 'PARENT', null, null, 'Became a parent item; its dates were removed, the schedule moves to its children.');
                    }
                }
                $target = $parent->name;
            }
            $from = $item->parent_id && $all->has($item->parent_id) ? $all[$item->parent_id]->name : 'Top level';
            $seq = 1 + (int) $this->db()->table('tr_action_plan')->where(['cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year])
                ->where('status', '!=', 'X')->when($newId, fn ($q) => $q->where('parent_id', $newId), fn ($q) => $q->whereNull('parent_id'))->max('seq_no');
            $this->db()->table('tr_action_plan')->where('id', $item->id)->update(['parent_id' => $newId, 'seq_no' => $seq, 'updated_by' => Auth::user()->username, 'updated_at' => now()]);
            $this->log((int) $item->id, 'MOVE', null, null, 'From: '.mb_substr($from, 0, 120).' / To: '.mb_substr($target, 0, 120));
        });

        return response()->json(['success' => true]);
    }
    public function history(int $id): JsonResponse
    {
        abort_unless(Auth::check(), 403);
        $item = $this->db()->table('tr_action_plan')->where('id', $id)->first();
        abort_unless($item, 404);
        $this->abortUnlessScope($item->cpny_id, $item->department_id);

        // the planned date each entry belongs to (its date as of now), so several dates of one activity can be told apart
        $dateOf = $this->db()->table('tr_action_plan_date')->where('plan_id', $id)->pluck('plan_date', 'id');

        return response()->json($this->db()->table('tr_action_plan_log')->where('plan_id', $id)->orderByDesc('id')
            ->get(['id', 'date_id', 'action', 'old_date', 'new_date', 'remark', 'attachments', 'created_by', 'created_at'])
            ->map(function ($r) use ($dateOf) {
                $r->for_date = $r->date_id ? ($dateOf[$r->date_id] ?? null) : null;
                $files = $r->attachments ? json_decode($r->attachments, true) : [];
                $r->files = collect($files)->map(fn ($f, $i) => ['i' => $i, 'name' => $f['name'], 'size' => $f['size']])->values();
                unset($r->attachments);

                return $r;
            }));
    }

    /* ---------------------------------------------------------------------------------------------------------
     * Approval document of a Done (doctype ACT)
     * --------------------------------------------------------------------------------------------------------- */

    /** ACT + YY + MM + 5 digit running number per month, e.g. ACT261200001. Call inside the transaction that saves the document. */
    private function nextDocNo(): string
    {
        $prefix = self::DOCTYPE.date('ym');
        $this->db()->select('select pg_advisory_xact_lock(?)', [770114]);
        $last = (int) $this->db()->table('tr_action_plan_doc')->where('doc_no', 'like', $prefix.'%')->max(DB::raw('substring(doc_no from '.(strlen($prefix) + 1).')::int'));

        return $prefix.str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }

    private function docUrl(int $docId): string
    {
        return url('/viewaction-plan/'.Hashids::encode($docId));
    }

    private function mailData(object $item, string $by): array
    {
        $dept = $this->opsDepartments()[$item->department_id] ?? $item->department_id;

        return [
            'info' => 'Action Plan '.$item->name, 'createdby' => $by, 'date' => now()->toDateTimeString(),
            'cpnyid' => $item->cpny_id, 'cpny_id' => $item->cpny_id, 'deptname' => $dept, 'department_id' => $item->department_id,
        ];
    }

    private function isDocApprover(?string $docNo): bool
    {
        $user = Auth::user();
        if (! $user || ! $docNo) {
            return false;
        }
        $ctl = app(ApprovalController::class);
        foreach (TrApproval::where(['refnbr' => $docNo, 'aprv_doctype' => self::DOCTYPE])->pluck('aprv_username') as $names) {
            if (in_array(strtolower($user->username), $ctl->normalizeApproverList($names), true)) {
                return true;
            }
        }

        return false;
    }

    /** The creator, anyone on its approval line, and people who may open that company + department. */
    private function canOpenDoc(object $doc): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (strcasecmp((string) $doc->created_by, (string) $user->username) === 0 || $this->isDocApprover($doc->doc_no)) {
            return true;
        }

        return $this->companies()->contains('cpny_id', $doc->cpny_id) && array_key_exists($doc->department_id, $this->departments());
    }

    private function docForView(string $eid): object
    {
        abort_unless(Auth::check(), 403);
        $id = Hashids::decode($eid)[0] ?? null;
        abort_if(! $id, 404);
        $doc = $this->db()->table('tr_action_plan_doc')->where('id', $id)->first();
        abort_unless($doc && $this->canOpenDoc($doc), 404);

        return $doc;
    }

    /** Which of these documents already have an approved step in their current round. */
    private function approvalStarted(array $docNos): array
    {
        if (! $docNos) {
            return [];
        }

        return TrApproval::where('aprv_doctype', self::DOCTYPE)->whereIn('refnbr', $docNos)->where('status', '!=', 'X')->orderBy('id')->get()
            ->groupBy('refnbr')->filter(fn ($rows) => $this->latestRound($rows->values())->contains('status', 'A'))->keys()->all();
    }

    /** Approval line of a document: only the latest round. */
    private function docApprovalRows(object $doc)
    {
        return $this->latestRound(TrApproval::where(['refnbr' => $doc->doc_no, 'aprv_doctype' => self::DOCTYPE])->where('status', '!=', 'X')->orderBy('id')->get());
    }

    /** A new round (after Revise) starts where the level stops going up. */
    private function latestRound($rows)
    {
        $start = 0;
        foreach ($rows as $i => $a) {
            if ($i > 0 && (int) $a->aprv_leveling <= (int) $rows[$i - 1]->aprv_leveling) {
                $start = $i;
            }
        }

        return $rows->slice($start)->values();
    }

    /** The page an approver opens from Waiting Approval. */
    public function showDoc(string $eid)
    {
        $doc = $this->docForView($eid);
        $item = $this->db()->table('tr_action_plan')->where('id', $doc->plan_id)->first();
        abort_unless($item, 404);
        $all = $this->db()->table('tr_action_plan')->where(['cpny_id' => $item->cpny_id, 'department_id' => $item->department_id, 'plan_year' => $item->plan_year])->get()->keyBy('id');
        $path = [];
        for ($p = $item->parent_id, $i = 0; $p && isset($all[$p]) && $i < 20; $p = $all[$p]->parent_id, $i++) {
            array_unshift($path, $all[$p]->name);
        }
        $files = collect($doc->attachments ? json_decode($doc->attachments, true) : [])->map(fn ($f, $n) => ['n' => $n, 'name' => $f['name'] ?? basename($f['path']), 'size' => $f['size'] ?? null,
            'url' => route('opnonteknik.ap.doc.file', ['id' => $doc->id, 'n' => $n]), 'image' => (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', (string) ($f['name'] ?? ''))])->values();
        $company = $this->companies()->firstWhere('cpny_id', $doc->cpny_id);
        $note = TrMessage::whereIn('message_type', ['REJECT', 'REVISE', 'CANCEL'])->where(['refnbr' => $doc->doc_no, 'doctype' => self::DOCTYPE])->whereNull('deleted_at')->orderByDesc('id')->first(['message', 'name', 'message_type']);

        // a resubmitted document is waiting again: the old Revise note no longer applies
        $note = in_array($doc->status, ['P', 'C'], true) ? null : $note;

        return view('pages.opnonteknik.action-plan-view', [
            'doc' => $doc, 'eid' => $eid, 'item' => $item, 'path' => implode(' › ', $path),
            'statusName' => self::DOC_STATUS[$doc->status] ?? $doc->status,
            'company' => $company ? $company->cpny_id.' - '.$company->cpny_name : $doc->cpny_id,
            'department' => $this->opsDepartments()[$doc->department_id] ?? $doc->department_id,
            'pic' => $item->pic ? (DB::connection('pgsql2')->table('ms_user')->whereRaw('lower(username) = ?', [strtolower($item->pic)])->value('name') ?: $item->pic) : null,
            'files' => $files,
            'approval' => $this->docApprovalRows($doc)->map(fn ($a) => $a->only(['aprv_leveling', 'aprv_name', 'aprv_dateafter', 'aprv_datebefore', 'status']))->values(),
            'canAct' => $doc->status === 'P' && app(ApprovalController::class)->assertUserCanAct($doc->doc_no, self::DOCTYPE, 'approve', Auth::user()->username)[0],
            'note' => $note ? ['type' => $note->message_type, 'text' => $note->message, 'by' => $note->name] : null,
        ]);
    }

    /** One evidence file of a document, through a short-lived signed link. */
    public function docFile(int $id, int $n)
    {
        abort_unless(Auth::check(), 403);
        $doc = $this->db()->table('tr_action_plan_doc')->where('id', $id)->first();
        abort_unless($doc && $this->canOpenDoc($doc), 404);
        $files = $doc->attachments ? json_decode($doc->attachments, true) : [];
        abort_unless(isset($files[$n]) && str_starts_with($files[$n]['path'], self::FILE_FOLDER.'/') && ! str_contains($files[$n]['path'], '..'), 404);
        $url = $this->gcsSignedUrl($files[$n]['path'], 10);
        abort_unless($url, 404, 'The file is not available.');

        return redirect()->away($url);
    }

    private function docActor(int $id): array
    {
        $user = Auth::user();
        abort_unless($user, 401);
        $doc = $this->db()->table('tr_action_plan_doc')->where('id', $id)->first();
        abort_unless($doc && $this->isDocApprover($doc->doc_no), 404);
        abort_unless($doc->status === 'P', 422, 'This document is not waiting for approval.');

        return [$doc, $user];
    }

    private function docResponse(array $result)
    {
        return ($result['ok'] ?? false)
            ? response()->json(['ok' => true, 'completed' => (bool) ($result['completed'] ?? false)])
            : response()->json(['message' => $result['message'] ?? 'Failed'], 422);
    }

    public function approveDoc(Request $request, int $id)
    {
        [$doc, $user] = $this->docActor($id);
        $item = $this->db()->table('tr_action_plan')->where('id', $doc->plan_id)->first();
        $ctl = app(ApprovalController::class);
        $url = $this->docUrl($doc->id);
        $mail = $this->mailData($item, $doc->created_by);

        $result = $ctl->approveStep(
            $doc->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username,
            function (string $refnbr, $now) use ($doc, $user) {
                $done = $this->db()->table('tr_action_plan_doc')->where('id', $doc->id)->where('status', 'P')->update(['status' => 'C', 'completed_by' => $user->username, 'completed_at' => $now, 'updated_by' => $user->username, 'updated_at' => $now]);
                abort_unless($done > 0, 422, 'The document just changed status.');
            },
            function ($next, $now) use ($ctl, $doc, $url, $mail) {
                $ctl->notifyFirstApprover($doc->doc_no, self::DOCTYPE, 'P', 'Action Plan', $url, $mail);
            },
            function (string $refnbr, $now) use ($ctl, $doc, $url, $mail) {
                $ctl->notifyRequesterOnStatus($doc->doc_no, 'Action Plan', 'C', $doc->created_by, $url, $mail);
            }
        );

        return $this->docResponse($result);
    }

    public function rejectDoc(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->endDoc($id, 'R', 'REJECT', trim((string) $request->input('reason')), 'reject');
    }

    public function reviseDoc(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->endDoc($id, 'D', 'REVISE', trim((string) $request->input('reason')), 'revise');
    }

    /** Reject / send back: only the approval status changes, the date stays Done. A revised one can be edited and sent again. */
    private function endDoc(int $id, string $newStatus, string $type, string $reason, string $step)
    {
        [$doc, $user] = $this->docActor($id);
        $item = $this->db()->table('tr_action_plan')->where('id', $doc->plan_id)->first();
        $ctl = app(ApprovalController::class);
        // the document and its date are saved before the approval commits: if that fails, the approval is rolled back too
        $apply = function (string $refnbr, $now) use ($doc, $user, $newStatus, $type, $reason) {
            $this->db()->transaction(function () use ($now, $doc, $user, $newStatus, $type, $reason) {
                $done = $this->db()->table('tr_action_plan_doc')->where('id', $doc->id)->where('status', 'P')->update(['status' => $newStatus, 'updated_by' => $user->username, 'updated_at' => $now]);
                abort_unless($done > 0, 422, 'The document just changed status.');
                $this->log((int) $doc->plan_id, $type, $doc->done_date, null, $doc->doc_no.': '.$reason, [], (int) $doc->date_id);
            });
        };
        $result = $step === 'reject'
            ? $ctl->rejectStep($doc->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, fn () => null, $apply)
            : $ctl->reviseStep($doc->doc_no, self::DOCTYPE, $user->username, $user->name ?? $user->username, $apply, true);
        if ($result['ok'] ?? false) {
            try {
                TrMessage::create([
                    'refnbr' => $doc->doc_no, 'doctype' => self::DOCTYPE, 'message_date' => now(), 'message_type' => $type,
                    'cpny_id' => $doc->cpny_id, 'department_id' => $doc->department_id,
                    'username' => $user->username, 'name' => $user->name, 'message' => $reason, 'status' => 'A',
                    'created_by' => $user->username, 'updated_by' => $user->username,
                ]);
                $ctl->notifyRequesterOnStatus($doc->doc_no, 'Action Plan', $newStatus, $doc->created_by, $this->docUrl($doc->id), $this->mailData($item, $doc->created_by));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->docResponse($result);
    }
}
