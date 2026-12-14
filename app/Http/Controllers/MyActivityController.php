<?php

namespace App\Http\Controllers;

use App\Models\TrAttachment;
use App\Models\TrMessage;
use App\Models\TrProjectMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Vinkla\Hashids\Facades\Hashids;

// Backs the "My Message" / "My Document" panels shown on every dashboard
// (components/multidashboard/my-activity.blade.php).
class MyActivityController extends Controller
{
    // Same four consolidated docid -> url views GlobalSearchController uses.
    private const VIEWS = [
        ['connection' => 'pgsql3', 'table' => 'view_trx_career'],
        ['connection' => 'mysql3', 'table' => 'v_job_apply_with_posting'],
        ['connection' => 'pgsql',  'table' => 'v_tr_purch'],
        ['connection' => 'pgsql5', 'table' => 'v_all_das'],
    ];

    // url (not doctype) is the unique key — "ACR" covers several modules.
    private const URL_LABELS = [
        '/showstos' => 'STO', '/shownews' => 'News', '/showtasks' => 'Task',
        '/showchangestos' => 'Change STO', '/showpersonnels' => 'Personnel',
        '/showcareers' => 'Career Applicant', '/showimbudgets' => 'IM Budget',
        '/showimbudgetnonpurch' => 'IM Budget (Non Purch)', '/showrfp' => 'RFP',
        '/showrfpnonpurch' => 'RFP (Non Purch)', '/showsppts' => 'SPPT',
        '/showsppjs' => 'SPPJ', '/showsppbs' => 'SPPB', '/showsppks' => 'SPPK',
        '/showcalr' => 'CALR', '/showcalrnonpurch' => 'CALR (Non Purch)',
        '/showbast' => 'BAST', '/showbudgets' => 'Budget', '/showwos' => 'Work Order',
        '/showevaluasivendor' => 'Evaluasi Vendor',
        '/showreceipt' => 'Goods Receipt', '/showissue' => 'Issue', '/showspbs' => 'SPB',
        '/showitemreq' => 'Item Request', '/showcs' => 'CS',
        '/showparkingregistration' => 'Parking Registration',
        '/showitrecommendation' => 'IT Recommendation',
        '/showaccessrequest' => 'Access Request', '/showbookingcar' => 'Booking Car',
        '/showvouchertaxi' => 'Voucher Taxi', '/showticket' => 'Ticket',
    ];

    private const STATUS_LABELS = [
        'H' => 'Hold', 'P' => 'In Approval', 'D' => 'Revised', 'R' => 'Rejected',
        'C' => 'Completed', 'X' => 'Cancelled', 'W' => 'Waiting', 'F' => 'Finished',
        'U' => 'Unposted', 'I' => 'In Progress', 'A' => 'Active',
    ];

    // Same letter, different meaning per module — these win over STATUS_LABELS.
    private const STATUS_BY_URL = [
        // GA closed it without assigning a car (Cancel by User / Handle by Taxi / Unserved Request)
        '/showbookingcar'       => ['U' => 'Unserved'],
        '/showitrecommendation' => ['W' => 'Pending Review'],
    ];

    private const PAGE_SIZES = [10, 25, 50, 100];

    private int $perPage = 10;

    // Documents come from four separate databases, so they are merged in memory and
    // paged from that: newest N per view is plenty for one person's own documents.
    private const DOC_FETCH_LIMIT = 500;

    // GET /my-activity/documents?q=&type=
    public function documents(Request $request)
    {
        $username = $this->username($request);
        if (!$username) return response()->json(['data' => [], 'types' => []], 401);
        $this->perPage = $this->perPage($request);

        $q    = trim((string) $request->query('q'));
        $type = trim((string) $request->query('type'));
        $stat = strtoupper(trim((string) $request->query('status')));

        $rows = collect();

        foreach (self::VIEWS as $view) {
            try {
                $driver = config("database.connections.{$view['connection']}.driver");
                $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

                $query = DB::connection($view['connection'])->table($view['table'])
                    ->whereRaw("lower(trim(coalesce(created_user,''))) = ?", [$username]);

                if ($q !== '') {
                    $query->where(fn ($w) => $w->where('docid', $likeOp, "%{$q}%")
                        ->orWhere('infohd', $likeOp, "%{$q}%"));
                }

                $rows = $rows->concat($query->orderByDesc('docdate')->limit(self::DOC_FETCH_LIMIT)->get());
            } catch (\Throwable $e) {
                Log::warning('MyActivityController: document view failed', [
                    'table' => $view['table'], 'err' => $e->getMessage(),
                ]);
            }
        }

        $all = $rows->unique('docid')->map(fn ($r) => [
            'docid'  => $r->docid,
            'doctype' => strtoupper(trim((string) $r->doctype)),
            'company' => $r->cpnyid,
            'dept'   => $r->departementid,
            'type'   => self::URL_LABELS[$r->url] ?? $r->doctype,
            'status' => $this->statusLabel($r->status, $r->url),
            'code'   => strtoupper(trim((string) $r->status)),
            'info'   => $this->plain($r->infohd, 100),
            'date'   => $r->docdate,
            'href'   => rtrim($r->url, '/') . '/' . Hashids::encode($r->id),
        ]);

        $types = $all->pluck('type')->unique()->sort()->values();

        $statuses = $all->unique(fn ($r) => $r['code'] . '|' . $r['status'])->sortBy('status')
            ->map(fn ($r) => ['code' => $r['code'], 'label' => $r['status']])->values();

        if ($type !== '') $all = $all->where('type', $type);
        if ($stat !== '') $all = $all->where('code', $stat);

        $all   = $all->sortByDesc('date')->values();
        $total = $all->count();
        $page  = $this->page($request, $total);

        return response()->json([
            'data'  => $all->slice(($page - 1) * $this->perPage, $this->perPage)->values(),
            'types' => $types,
            'statuses' => $statuses,
        ] + $this->pageMeta($page, $total));
    }

    // GET /my-activity/track?docid= — where one of the user's OWN documents sits in its approval chain.
    // Only the creator can ask. Reads the modern approval lines (tr_approval); a document handled by the legacy
    // engine has none, so the answer is simply an empty list.
    public function track(Request $request)
    {
        $username = $this->username($request);
        if (!$username) return response()->json(['steps' => []], 401);

        $docid = trim((string) $request->query('docid'));
        if ($docid === '') return response()->json(['steps' => []], 422);

        $own = false;
        foreach (self::VIEWS as $view) {
            try {
                $own = DB::connection($view['connection'])->table($view['table'])
                    ->where('docid', $docid)
                    ->whereRaw("lower(trim(coalesce(created_user,''))) = ?", [$username])
                    ->exists();
            } catch (\Throwable $e) {
                Log::warning('MyActivityController: track lookup failed', ['table' => $view['table'], 'err' => $e->getMessage()]);
            }
            if ($own) break;
        }
        if (!$own) return response()->json(['steps' => []], 404);

        $labels = ['P' => 'Waiting', 'A' => 'Approved', 'R' => 'Rejected', 'D' => 'Revised'];

        try {
            $lines = \App\Models\TrApproval::where('refnbr', $docid)
                ->where('status', '<>', 'X')
                ->orderBy('aprv_leveling')->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('MyActivityController: track failed', ['docid' => $docid, 'err' => $e->getMessage()]);

            return response()->json(['steps' => []]);
        }

        $currentFound = false;
        $steps = $lines->map(function ($l) use ($labels, &$currentFound) {
            $code = strtoupper(trim((string) $l->status));
            // the first pending line that has already been handed to its approver is "where the document is now"
            $current = !$currentFound && $code === 'P' && !empty($l->aprv_datebefore);
            if ($current) $currentFound = true;

            return [
                'level'   => $l->aprv_leveling,
                'name'    => $l->aprv_name ?: $l->aprv_username,
                'status'  => $labels[$code] ?? ($code ?: '-'),
                'code'    => $code,
                'current' => $current,
                'since'   => $l->aprv_datebefore,
                'date'    => $l->aprv_dateafter,
            ];
        })->values();

        return response()->json(['docid' => $docid, 'steps' => $steps]);
    }

    // GET /my-activity/waiting-count — does anything wait for this user's approval? Decides the dashboards' default tab.
    // Deliberately NOT the full Waiting Approval list (that looks documents up across several big views): it only asks
    // whether the user has a pending approval line, which is one indexed query per source, so it never slows the page.
    public function waitingCount(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['count' => null], 401);

        $username = strtolower(trim((string) $user->username));

        try {
            $apr = new \App\Models\TrApproval();
            $has = DB::connection($apr->getConnectionName() ?: config('database.default'))
                ->table($apr->getTable())
                ->whereRaw("(',' || lower(regexp_replace(coalesce(aprv_username,''), '\s+', '', 'g')) || ',') like ?", ['%,' . $username . ',%'])
                ->whereNotNull('aprv_datebefore')
                ->where('status', 'P')
                ->exists();

            // Tenant Support SIK / SIMKB / SIA keep their lines in the Tenancy schema
            if (!$has) {
                $has = DB::connection('mysql5')->table('trapproval')
                    ->whereIn('doctype', ['SIK', 'SIMKB', 'SIA', 'SIKFO', 'SIMBFO', 'SIKBFO'])
                    ->where('accesstype', 'Approve')->where('status', 'A')
                    ->where('progressapproval', 1)->where('aprvresult', 'P')
                    ->whereRaw("FIND_IN_SET(?, REPLACE(username, ' ', '')) > 0", [$username])
                    ->exists();
            }
        } catch (\Throwable $e) {
            Log::warning('MyActivityController: waiting check failed', ['err' => $e->getMessage()]);
            return response()->json(['count' => null]);
        }

        return response()->json(['count' => $has ? 1 : 0]);
    }

    // GET /my-activity/messages?q=&scope=mine|others&type=&from=&to=
    //   type = doctype, from / to = comment date range (Y-m-d, inclusive)
    //   mine   = comments the user wrote (anywhere)
    //   others = comments other people wrote on documents the user created
    public function messages(Request $request)
    {
        $username = $this->username($request);
        if (!$username) return response()->json(['data' => []], 401);
        $this->perPage = $this->perPage($request);

        $q      = trim((string) $request->query('q'));
        $others = $request->query('scope') === 'others';
        $type   = strtoupper(trim((string) $request->query('type')));
        $from   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('from')) ? $request->query('from') : null;
        $to     = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('to')) ? $request->query('to') : null;

        // The Project module keeps its chat in its own table (another database).
        // "others" is about the user's own documents (VIEWS), which never
        // include Project module records.
        $sources = $others ? [TrMessage::class] : [TrMessage::class, TrProjectMessage::class];
        $ownDocIds = $others ? $this->ownDocIds($username) : [];

        $bases = collect($sources)->map(function ($model) use ($others, $ownDocIds, $username) {
            $query = $model::where('status', 'A')
                ->where(fn ($w) => $w->whereNull('message_type')
                    ->orWhere('message_type', 'not like', 'S\_%'));  // skip system events

            if ($others) {
                // only comments the user hasn't opened yet (table missing = show all)
                if ($this->readTableExists()) {
                    $query->whereNotExists(fn ($n) => $n->selectRaw('1')->from('tr_message_read as r')
                        ->whereColumn('r.message_id', 'tr_message.id')->where('r.username', $username));
                }
                $query->whereRaw("lower(trim(coalesce(username,''))) <> ?", [$username])
                    ->whereIn('refnbr', $ownDocIds);
                // someone else's Private comment is not for the document owner to see
                $query->where(fn ($w) => $w->whereNull('message_type')->orWhere('message_type', '!=', 'Private'));
            } else {
                $query->whereRaw("lower(trim(coalesce(username,''))) = ?", [$username]);
            }

            return $query;
        });

        // doctypes the user can filter by: every doctype in this scope, before search / date / type filters
        $types = $bases->flatMap(fn ($query) => (clone $query)->whereNotNull('doctype')->distinct()->pluck('doctype'))
            ->map(fn ($d) => strtoupper(trim((string) $d)))->filter()->unique()->sort()->values();

        $queries = $bases->map(function ($base) use ($q, $type, $from, $to) {
            $query = clone $base;
            if ($q !== '') {
                $query->where(fn ($w) => $w->where('message', 'ilike', "%{$q}%")
                    ->orWhere('refnbr', 'ilike', "%{$q}%"));
            }
            if ($type !== '') $query->whereRaw('upper(trim(doctype)) = ?', [$type]);
            if ($from) $query->whereDate('message_date', '>=', $from);
            if ($to) $query->whereDate('message_date', '<=', $to);

            return $query;
        });

        $total = $queries->sum(fn ($query) => (clone $query)->count());
        $page  = $this->page($request, $total);

        // Newest page*perPage of each source is enough to cut this page from.
        $messages = $queries
            ->flatMap(fn ($query) => $query->orderByDesc('message_date')->orderByDesc('id')
                ->limit($page * $this->perPage)
                ->get(['id', 'refnbr', 'doctype', 'cpny_id', 'department_id', 'message_date', 'message_type', 'message', 'username', 'name']))
            ->sortBy([['message_date', 'desc'], ['id', 'desc']])
            ->slice(($page - 1) * $this->perPage, $this->perPage)
            ->values();

        // Resolve each commented document's link/type/status in one pass per view.
        $docs = $this->resolveDocuments($messages->pluck('refnbr')->filter()->unique()->values());

        $data = $messages->map(function ($m) use ($docs) {
            $doc = $docs->get($m->refnbr);

            return [
                // ids repeat between the two tables, and the list keys on them
                'id'      => $m instanceof TrProjectMessage ? 'pm-' . $m->id : $m->id,
                'docid'   => $m->refnbr,
                'company' => $m->cpny_id ?: ($doc['company'] ?? null),
                'dept'    => $m->department_id ?: ($doc['dept'] ?? null),
                'type'    => $doc['type'] ?? $m->doctype,
                'private' => $m->message_type === 'Private',
                'by'      => trim((string) ($m->name ?: $m->username)),
                'text'    => Str::limit(TrMessage::plainText(strip_tags((string) $m->message)), 220),
                'date'    => $m->message_date,
                'href'    => $doc['href'] ?? null,
            ];
        });

        return response()->json(['data' => $data, 'types' => $types] + $this->pageMeta($page, $total));
    }

    // POST /my-activity/messages/read  ids[]=…  |  all=1
    // Marks "From Others" comments as read so they drop out of the list.
    public function markMessagesRead(Request $request)
    {
        $username = $this->username($request);
        if (!$username) return response()->json(['success' => false], 401);
        if (!$this->readTableExists()) return response()->json(['success' => false, 'message' => 'tr_message_read table missing'], 503);

        $ids = collect((array) $request->input('ids'))->filter(fn ($i) => is_numeric($i))->map(fn ($i) => (int) $i)->unique()->values();

        if ($request->boolean('all')) {
            $ids = TrMessage::where('status', 'A')
                ->where(fn ($w) => $w->whereNull('message_type')->orWhere('message_type', 'not like', 'S\_%'))
                ->where(fn ($w) => $w->whereNull('message_type')->orWhere('message_type', '!=', 'Private'))
                ->whereRaw("lower(trim(coalesce(username,''))) <> ?", [$username])
                ->whereIn('refnbr', $this->ownDocIds($username))
                ->pluck('id');
        }

        $ids->chunk(500)->each(fn ($chunk) => DB::connection('pgsql2')->table('tr_message_read')->insertOrIgnore(
            $chunk->map(fn ($id) => ['username' => $username, 'message_id' => $id, 'read_at' => now()])->all()
        ));

        return response()->json(['success' => true, 'count' => $ids->count()]);
    }

    private function readTableExists(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::connection('pgsql2')->hasTable('tr_message_read');
    }

    // GET /my-activity/files?q=&ext=
    // Every file the user attached anywhere (tr_attachment is the shared upload table).
    public function files(Request $request)
    {
        $username = $this->username($request);
        if (!$username) return response()->json(['data' => [], 'exts' => []], 401);
        $this->perPage = $this->perPage($request);

        $q   = trim((string) $request->query('q'));
        $ext = strtolower(trim((string) $request->query('ext')));

        $base = TrAttachment::whereRaw("lower(trim(coalesce(created_by,''))) = ?", [$username])
            ->where('status', 'A')
            ->where(fn ($w) => $w->whereNull('doctype')->orWhere('doctype', '!=', 'AVATAR'));  // profile photo isn't a "file"

        $exts = (clone $base)->whereNotNull('extention')->where('extention', '!=', '')
            ->distinct()->pluck('extention')->map(fn ($e) => strtolower($e))->unique()->sort()->values();

        $query = clone $base;
        if ($ext !== '') $query->whereRaw('lower(extention) = ?', [$ext]);
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('attachment_name', 'ilike', "%{$q}%")
                ->orWhere('refnbr', 'ilike', "%{$q}%"));
        }

        $total = (clone $query)->count();
        $page  = $this->page($request, $total);

        $files = $query->orderByDesc('id')->forPage($page, $this->perPage)
            ->get(['id', 'refnbr', 'doctype', 'cpny_id', 'department_id', 'attachment_name', 'extention', 'filesize', 'created_at']);

        $docs = $this->resolveDocuments($files->pluck('refnbr')->filter()->unique()->values());

        $data = $files->map(function ($f) use ($docs) {
            $doc = $docs->get($f->refnbr);

            return [
                'id'      => $f->id,
                'name'    => $f->attachment_name . ($f->extention ? '.' . $f->extention : ''),
                'ext'     => strtolower((string) $f->extention),
                'size'    => $f->filesize,
                'docid'   => $f->refnbr,
                'company' => $f->cpny_id ?: ($doc['company'] ?? null),
                'dept'    => $f->department_id ?: ($doc['dept'] ?? null),
                'type'    => $doc['type'] ?? $f->doctype,
                'date'    => optional($f->created_at)->toDateTimeString(),
                'href'    => $doc['href'] ?? null,
                'file'    => route('attachments.stream', $f->id),
            ];
        });

        return response()->json(['data' => $data, 'exts' => $exts] + $this->pageMeta($page, $total));
    }

    // Doc ids of everything the user created, across the same four views documents() reads.
    private function ownDocIds(string $username): array
    {
        $ids = [];

        foreach (self::VIEWS as $view) {
            try {
                $found = DB::connection($view['connection'])->table($view['table'])
                    ->whereRaw("lower(trim(coalesce(created_user,''))) = ?", [$username])
                    ->orderByDesc('docdate')->limit(self::DOC_FETCH_LIMIT)->pluck('docid');

                foreach ($found as $id) $ids[$id] = true;
            } catch (\Throwable $e) {
                Log::warning('MyActivityController: own docs failed', [
                    'table' => $view['table'], 'err' => $e->getMessage(),
                ]);
            }
        }

        return array_keys($ids);
    }

    // Requested page, clamped to 1..last so a stale page number after a new filter still lands on data.
    private function page(Request $request, int $total): int
    {
        $last = max(1, (int) ceil($total / $this->perPage));

        return min(max(1, (int) $request->query('page', 1)), $last);
    }

    private function pageMeta(int $page, int $total): array
    {
        return [
            'page'      => $page,
            'last_page' => max(1, (int) ceil($total / $this->perPage)),
            'total'     => $total,
            'from'      => $total ? ($page - 1) * $this->perPage + 1 : 0,
            'to'        => min($page * $this->perPage, $total),
        ];
    }

    private function resolveDocuments($docids)
    {
        $map = collect();
        if ($docids->isEmpty()) return $map;

        foreach (self::VIEWS as $view) {
            try {
                $found = DB::connection($view['connection'])->table($view['table'])
                    ->whereIn('docid', $docids->all())
                    ->get(['id', 'docid', 'doctype', 'url', 'cpnyid', 'departementid']);

                foreach ($found as $r) {
                    $map[$r->docid] ??= [
                        'type' => self::URL_LABELS[$r->url] ?? $r->doctype,
                        'href' => rtrim($r->url, '/') . '/' . Hashids::encode($r->id),
                        'company' => $r->cpnyid,
                        'dept'    => $r->departementid,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('MyActivityController: resolve failed', [
                    'table' => $view['table'], 'err' => $e->getMessage(),
                ]);
            }
        }

        return $map;
    }

    private function perPage(Request $request): int
    {
        $n = (int) $request->query('per_page', 10);

        return in_array($n, self::PAGE_SIZES, true) ? $n : 10;
    }

    private function username(Request $request): ?string
    {
        $u = $request->user()?->username;

        return $u ? strtolower(trim($u)) : null;
    }

    private function statusLabel(?string $code, ?string $url = null): string
    {
        $code = strtoupper(trim((string) $code));

        return self::STATUS_BY_URL[$url][$code] ?? self::STATUS_LABELS[$code] ?? ($code ?: '-');
    }

    // Some columns hold rich text with inline base64 images — strip and cap.
    private function plain(?string $value, int $max): ?string
    {
        if ($value === null || $value === '') return $value;

        return Str::limit(trim(strip_tags($value)), $max);
    }
}
