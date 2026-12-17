<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Vinkla\Hashids\Facades\Hashids;

/** Checker TS: scan the QR on a SIK / SIMKB / SIA / Fit Out permit and log Check In / Out at Posko FCC / Security. */
class TenantSupportCheckerController extends Controller
{
    use Traits\UploadsToGcs;

    /** Security photos / videos live in msattachment under this doctype, so no permit or WPS attachment list ever shows them. */
    private const MEDIA_DOCTYPE = 'CHK';
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png'];
    private const PEOPLE_MAX = 30;                     // people (name + photo) in one Posko FCC Check In
    private const VIDEO_EXT = ['mp4', 'mov', 'webm', 'm4v', '3gp'];
    private const MEDIA_MAX_BYTES = 5 * 1024 * 1024;   // the browser shrinks photos / videos to fit; a video is at most 15 s (checked in the browser)
    private const CHECKIN_MAX_FILES = 10;              // photos / videos sent with one Security Check In

    /** Same bucket as the SIK / SIMKB / SIA attachments (GCS_BUCKET). */
    private function mediaBucket()
    {
        return $this->gcsClient()->bucket(config('filesystems.disks.gcs.bucket'));
    }

    /** Same layout as the other attachments, with its own CHK folder: att-wps/<siteid>/CHK/<year>/<permit number>/<file>. */
    private function mediaObject($att): string
    {
        return "att-wps/{$att->siteid}/" . self::MEDIA_DOCTYPE . "/{$att->period}/{$att->refnbr}/{$att->filename}";
    }

    /** SIKFO / SIMKBFO are the Fit Out permits: own tables, same columns as SIK / SIMKB. */
    private const TYPES = [
        'SIK'    => ['table' => 'viewtrsik',    'nbr' => 'siknbr',   'date' => 'sikdate'],
        'SIMKB'  => ['table' => 'viewtrsimkb',  'nbr' => 'simkbnbr', 'date' => 'simkbdate'],
        'SIA'    => ['table' => 'viewtrsia',    'nbr' => 'sianbr',   'date' => 'siadate'],
        'SIKFO'  => ['table' => 'viewtrsikfo',  'nbr' => 'siknbr',   'date' => 'sikdate'],
        'SIMKBFO' => ['table' => 'viewtrsimkbfo', 'nbr' => 'simkbnbr', 'date' => 'simkbdate'],
    ];

    /** The WPS tenant app's own links: /show{sik|simkb|sia}/{key}, a Fit Out key carries a prefix. */
    private const WPS_LINKS = ['sik/' => 'SIK', 'sik/fo-' => 'SIKFO', 'simkb/' => 'SIMKB', 'simkb/fo-' => 'SIMKBFO', 'simkb/in-' => 'SIMKBFO', 'simkb/out-' => 'SIMKBFO', 'sia/' => 'SIA'];

    /** Tenant Relation permits (two posts, people / photos) and Fit Out permits (Posko FCC only, plain Check In / Out). */
    private const TR_TYPES = ['SIK', 'SIMKB', 'SIA'];
    private const FO_TYPES = ['SIKFO', 'SIMKBFO'];

    /** Posts a Check In / Out is made at; each scan is stored with its post. */
    public const POSTS = ['POSKO' => 'Posko FCC', 'SECURITY' => 'Security'];

    /**
     * Posts the current user may work at.
     * POSKO: ACCESSCHECKERTS role, or a legacy tenancy user of type CHECKER (same username). SECURITY: ACCESSCHECKERSEC role. Admin: both.
     */
    private function allowedPosts(): array
    {
        $user = Auth::user();
        if (! $user) return [];
        if ($user->isPrimaryAdmin()) return array_keys(self::POSTS);

        $posts = [];
        if ($user->hasRole('ACCESSCHECKERTS')
            || DB::connection('mysql5')->table('user')->where('username', $user->username)->where('usertype', 'CHECKER')->where('status', 'A')->exists()) {
            $posts[] = 'POSKO';
        }
        if ($user->hasRole('ACCESSCHECKERSEC')) $posts[] = 'SECURITY';

        return $posts;
    }

    private function authorizeChecker(): void
    {
        abort_unless($this->allowedPosts(), 403);
    }

    /** The post this request acts as: the one asked for if the user may use it, else their first post. */
    private function postFor(Request $request): string
    {
        $allowed = $this->allowedPosts();
        $want = strtoupper((string) $request->input('post'));

        return in_array($want, $allowed, true) ? $want : $allowed[0];
    }

    /**
     * The post a permit is checked at: a Fit Out permit only at Posko FCC (null when the user has no Posko FCC access),
     * any other permit at the user's chosen post.
     */
    private function postForPermit(string $type, Request $request): ?string
    {
        if (! in_array($type, self::FO_TYPES, true)) return $this->postFor($request);

        return in_array('POSKO', $this->allowedPosts(), true) ? 'POSKO' : null;
    }

    private const FO_ONLY_POSKO = 'Fit Out permits are checked at Posko FCC only.';

    public function index()
    {
        $this->authorizeChecker();

        return view('pages.tenancy.checker', [
            'posts' => collect($this->allowedPosts())->mapWithKeys(fn ($p) => [$p => self::POSTS[$p]])->all(),
            'sites' => DB::connection('mysql5')->table('mssite')->orderBy('siteid')
                ->when(\App\Support\TenantRelationScope::filterSiteIds() !== null, fn ($q) => $q->whereIn('siteid', \App\Support\TenantRelationScope::filterSiteIds()))
                ->get(['siteid', 'sitename']),
        ]);
    }

    /** Completed permits of every type (all tenants), with each permit's current check state. */
    public function listing(Request $request)
    {
        $this->authorizeChecker();

        $db = DB::connection('mysql5');
        $q = null;
        foreach (self::TYPES as $type => $t) {
            $sel = $db->table($t['table'])->where('status', 'C')->selectRaw(
                "'{$type}' as type, id, tenantid, {$t['nbr']} as number, {$t['date']} as permit_date, siteid, sitename, companyname, storename, requestname, startdate, enddate, coalesce(extendenddate, enddate) as end_date");
            $q = $q ? $q->unionAll($sel) : $sel;
        }
        $u = $db->query()->fromSub($q, 'u');
        // own company sites only; the admin's "All List" lifts it
        if (($own = \App\Support\TenantRelationScope::listSiteIds()) !== null) $u->whereIn('siteid', $own ?: ['']);
        if ($request->filled('tenantid')) $u->where('tenantid', $request->tenantid);

        $years = (clone $u)->selectRaw('distinct year(permit_date) y')->orderByDesc('y')->pluck('y')->map(fn ($y) => (int) $y)->all();
        $cur = (int) now('Asia/Jakarta')->year;
        if (! in_array($cur, $years)) array_unshift($years, $cur);

        if ($request->filled('year')) $u->whereBetween('permit_date', [$request->year . '-01-01 00:00:00', $request->year . '-12-31 23:59:59']);
        // TR / FO: the two lists of the screen; a permit type inside the group narrows it further
        $group = $request->input('group') === 'FO' ? self::FO_TYPES : self::TR_TYPES;
        $u->whereIn('type', $group);
        if (in_array($request->type, $group, true)) $u->where('type', $request->type);
        if ($request->filled('siteid')) $u->where('siteid', $request->siteid);
        if ($request->boolean('today')) { $d = now('Asia/Jakarta')->toDateString(); $u->where('startdate', '<=', $d)->where('end_date', '>=', $d); }
        if (is_string($request->search) && $request->filled('search')) {
            $t = '%' . trim($request->search) . '%';
            $u->where(fn ($w) => $w->where('number', 'like', $t)->orWhere('storename', 'like', $t)->orWhere('companyname', 'like', $t)->orWhere('requestname', 'like', $t));
        }

        $total = (clone $u)->count();
        $rows  = $u->orderByDesc('permit_date')->orderByDesc('id')->forPage(max((int) $request->input('page', 1), 1), 10)->get();

        // Latest check action per permit on this page, at the user's current post.
        $last = [];
        $post = $this->postFor($request);
        foreach ($rows->groupBy('type') as $type => $g) {
            foreach (DB::connection('mysql5')->table('tr_ts_checkinout')->where('doctype', $type)->where('post', in_array($type, self::FO_TYPES, true) ? 'POSKO' : $post)->whereIn('ref_id', $g->pluck('id'))
                ->orderBy('checked_at')->orderBy('id')->get() as $l) $last[$type . $l->ref_id] = $l;
        }
        $today = now('Asia/Jakarta')->toDateString();
        // tenants on this page that are under warning
        $warned = DB::connection('mysql5')->table('mstenant')->whereIn('tenantid', $rows->pluck('tenantid')->filter()->unique())->where('is_warned', 1)->pluck('tenantid')->flip();

        return response()->json(['total' => $total, 'per_page' => 10, 'years' => $years, 'data' => $rows->map(function ($r) use ($last, $today, $warned) {
            $l = $last[$r->type . $r->id] ?? null;
            return [
                'warned' => $warned->has($r->tenantid),
                'type' => $r->type, 'eid' => Hashids::encode($r->id), 'number' => $r->number, 'site' => $r->sitename,
                'company' => $r->companyname, 'store' => $r->storename, 'requester' => $r->requestname,
                'start' => $r->startdate, 'end' => $r->end_date, 'in_period' => $today >= $r->startdate && $today <= $r->end_date,
                'state' => ! $l ? 'NONE' : ($l->action === 'OUT' ? 'OUT' : (substr($l->checked_at, 0, 10) === $today ? 'IN' : 'STALE')),
                'last_at' => $l ? substr($l->checked_at, 0, 16) : null,
            ];
        })->values()]);
    }

    /** Parse scanned QR text (signed verify URL), validate the signature and return the permit + its check log. */
    public function lookup(Request $request)
    {
        $this->authorizeChecker();
        $permit = $this->resolve($request);
        if (is_string($permit)) return response()->json(['message' => $permit], 422);

        $post = $this->postForPermit($permit['type'], $request);
        if (! $post) return response()->json(['message' => self::FO_ONLY_POSKO], 403);

        return response()->json($this->payload($permit['type'], $permit['row'], $post));
    }

    public function record(Request $request)
    {
        $this->authorizeChecker();
        $request->validate(['action' => 'required|in:IN,OUT', 'notes' => 'nullable|string|max:255']);

        $permit = $this->resolve($request);
        if (is_string($permit)) return response()->json(['message' => $permit], 422);

        $type = $permit['type'];
        $row  = $permit['row'];
        $nbr  = $row->{self::TYPES[$type]['nbr']};
        if ($row->status !== 'C') return response()->json(['message' => "Permit {$nbr} is not approved (status {$row->status})."], 422);

        // In / Out rules are per post: Security checking a visitor in does not check them in at Posko, and vice versa.
        $post  = $this->postForPermit($type, $request);
        if (! $post) return response()->json(['message' => self::FO_ONLY_POSKO], 403);
        $fo    = in_array($type, self::FO_TYPES, true);   // Fit Out: just Check In / Out, nothing to fill in
        $last  = $this->log($type, $row->id)->where('post', $post)->last();
        $today = now('Asia/Jakarta')->toDateString();
        if ($request->action === 'IN') {
            if ($today < $row->startdate || $today > max($row->enddate, $row->extendenddate ?? '')) {
                return response()->json(['message' => 'Today is outside the permit period.'], 422);
            }
            // A forgotten Check Out from an earlier day does not block today's Check In (one visit per day).
            if ($last && $last->action === 'IN' && substr($last->checked_at, 0, 10) === $today) {
                return response()->json(['message' => 'Already checked in today. Check Out first.'], 422);
            }
        }
        if ($request->action === 'OUT' && (! $last || $last->action === 'OUT')) {
            return response()->json(['message' => 'Not checked in yet.'], 422);
        }

        $entry = [
            'doctype' => $type, 'ref_id' => $row->id, 'ref_nbr' => $nbr, 'action' => $request->action, 'post' => $post,
            'checked_by' => Auth::user()->username, 'checked_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'notes' => $request->input('notes') ?: null,
        ];

        // Security Check In also records the PIC on site and at least one photo / video.
        if (! $fo && $post === 'SECURITY' && $request->action === 'IN') {
            $request->validate([
                'pic_name'    => 'required|string|max:100',
                'pic_company' => 'required|string|max:150',
                'files'       => 'required|array|max:' . self::CHECKIN_MAX_FILES,
                'files.*'     => 'required|file',
            ], [
                'files.required' => 'Add at least one photo or video.',
                'files.max'      => 'Up to ' . self::CHECKIN_MAX_FILES . ' photos / videos per Check In.',
            ], ['pic_name' => 'PIC Name', 'pic_company' => 'PIC Company']);

            $files = array_values($request->file('files'));
            foreach ($files as $file) {
                if ($error = $this->mediaError($file)) return response()->json(['message' => $error], 422);
            }

            // All files go to the bucket first; the rows are written only when every upload worked.
            $attachments = [];
            try {
                foreach ($files as $file) $attachments[] = $this->putMedia($file, $row, $nbr);

                $db = DB::connection('mysql5');
                $db->transaction(function () use ($db, $attachments, $entry, $request) {
                    $ids = array_map(fn ($a) => $db->table('msattachment')->insertGetId($a), $attachments);
                    $db->table('tr_ts_checkinout')->insert($entry + [
                        'pic_name' => $request->input('pic_name'), 'pic_company' => $request->input('pic_company'), 'media_ids' => implode(',', $ids),
                    ]);
                });
            } catch (\Throwable $e) {
                report($e);
                foreach ($attachments as $a) {
                    try {
                        $this->mediaBucket()->object($this->mediaObject((object) $a))->delete();
                    } catch (\Throwable $ignored) {
                        // bucket unreachable: the file stays, but no row points to it
                    }
                }

                return response()->json(['message' => 'Check In was not saved. Please try again or contact IT.'], 500);
            }
        } elseif (! $fo && $post === 'POSKO' && $request->action === 'IN') {
            // Posko FCC Check In records each person who comes in (name + phone; names start from the permit's worker list)
            // plus a shared set of photos for the whole group, uploaded in bulk (not one per person).
            $people = json_decode((string) $request->input('people', '[]'), true);
            if (! is_array($people) || ! count($people)) return response()->json(['message' => 'Add at least one person.'], 422);
            if (count($people) > self::PEOPLE_MAX) return response()->json(['message' => 'Up to ' . self::PEOPLE_MAX . ' people per Check In.'], 422);

            $request->validate([
                'files'   => 'required|array|max:' . self::CHECKIN_MAX_FILES,
                'files.*' => 'required|file',
            ], [
                'files.required' => 'Add at least one photo.',
                'files.max'      => 'Up to ' . self::CHECKIN_MAX_FILES . ' photos per Check In.',
            ]);
            $files = array_values($request->file('files'));
            foreach ($files as $file) {
                if (! in_array(strtolower($file->getClientOriginalExtension()), self::IMAGE_EXT, true)) return response()->json(['message' => 'The photos must be images (JPG, JPEG or PNG).'], 422);
                if ($error = $this->mediaError($file)) return response()->json(['message' => $error], 422);
            }

            $clean = [];
            foreach (array_values($people) as $i => $p) {
                $name = trim((string) ($p['name'] ?? ''));
                if ($name === '' || mb_strlen($name) > 100) return response()->json(['message' => 'Person ' . ($i + 1) . ': fill in the name (max 100 characters).'], 422);
                $phone = trim((string) ($p['phone'] ?? ''));
                if (! preg_match('/^\+?[0-9][0-9 ()-]{5,28}$/', $phone)) return response()->json(['message' => "{$name}: fill in a valid phone number."], 422);
                $clean[] = ['name' => $name, 'phone' => $phone, 'from_permit' => ! empty($p['from_permit']) ? 1 : 0];
            }

            // All photos go to the bucket first; the rows are written only when every upload worked.
            $attachments = [];
            try {
                foreach ($files as $file) $attachments[] = $this->putMedia($file, $row, $nbr);

                $db  = DB::connection('mysql5');
                $now = now('Asia/Jakarta')->format('Y-m-d H:i:s');
                $db->transaction(function () use ($db, $attachments, $clean, $entry, $now) {
                    $ids     = array_map(fn ($a) => $db->table('msattachment')->insertGetId($a), $attachments);
                    $checkId = $db->table('tr_ts_checkinout')->insertGetId($entry + ['media_ids' => implode(',', $ids)]);
                    foreach ($clean as $c) {
                        $db->table('tr_ts_checkinout_person')->insert([
                            'checkinout_id' => $checkId, 'name' => $c['name'], 'phone' => $c['phone'], 'from_permit' => $c['from_permit'],
                            'created_user' => $entry['checked_by'], 'created_datetime' => $now,
                        ]);
                    }
                });
            } catch (\Throwable $e) {
                report($e);
                foreach ($attachments as $a) {
                    try {
                        $this->mediaBucket()->object($this->mediaObject((object) $a))->delete();
                    } catch (\Throwable $ignored) {
                        // bucket unreachable: the file stays, but no row points to it
                    }
                }

                return response()->json(['message' => 'Check In was not saved. Please try again or contact IT.'], 500);
            }
        } else {
            DB::connection('mysql5')->table('tr_ts_checkinout')->insert($entry);
        }

        return response()->json($this->payload($type, $row, $post));
    }

    /** PIC name / number kept on the tenant master (Tenancy Support > Master Data). */
    private function tenantPic($tenantId): array
    {
        $t = $tenantId ? DB::connection('mysql5')->table('mstenant')->where('tenantid', $tenantId)->first(['picname', 'picphone']) : null;

        return ['name' => trim((string) ($t->picname ?? '')) ?: null, 'phone' => trim((string) ($t->picphone ?? '')) ?: null];
    }

    /** The tenant's active warning (set under Tenancy Support > Master Data > Warning), or null. Shown to the checker; it does not block Check In / Out. */
    private function tenantWarning($tenantId): ?array
    {
        if (! $tenantId) return null;
        try {
            $db = DB::connection('mysql5');
            $t  = $db->table('mstenant')->where('tenantid', $tenantId)->where('is_warned', 1)->first(['tenantid', 'warning_reason']);
            if (! $t) return null;
            $w = $db->table('trtenantwarning')->where('tenantid', $t->tenantid)->where('status', 'A')->orderByDesc('id')->first();

            return [
                'reason' => $t->warning_reason ?: ($w->reason ?? null) ?: 'This tenant is under warning.',
                'by'     => $w->issued_user ?? null,
                'at'     => isset($w->issued_datetime) ? substr($w->issued_datetime, 0, 16) : null,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** The permit's worker list as typed (the base table keeps the line breaks, its view does not). */
    private function workerText(string $type, $r): ?string
    {
        if ($type === 'SIA') return null;
        try {
            return DB::connection('mysql5')->table(substr(self::TYPES[$type]['table'], 4))->where('id', $r->id)->value('workerdescription');
        } catch (\Throwable $e) {
            return $r->workerdescription ?? null;
        }
    }

    /** Names from the permit's worker list ("1. Willeim" per line) for the Posko FCC Check In form. */
    private function workerNames(?string $text): array
    {
        $names = [];
        // one name per line, or "1. A 2. B 3. C" on one line (the permit views flatten line breaks to spaces)
        foreach (preg_split('/\r?\n|\s+(?=\d+\s*[.)]\s)/', (string) $text) as $line) {
            $n = trim(preg_replace('/^\s*\d+\s*[.)-]\s*/', '', $line));
            if ($n !== '' && ! in_array(mb_strtolower($n), array_map('mb_strtolower', $names), true)) $names[] = mb_substr($n, 0, 100);
        }

        return array_slice($names, 0, self::PEOPLE_MAX);
    }

    /** People of each Posko FCC Check In: checkinout_id => [{name, from_permit, photo}]. */
    private function people(array $checkIds, string $nbr): array
    {
        if (! $checkIds) return [];
        try {
            $db   = DB::connection('mysql5');
            $rows = $db->table('tr_ts_checkinout_person')->whereIn('checkinout_id', $checkIds)->orderBy('id')->get();
            $atts = $db->table('msattachment')->whereIn('id', $rows->pluck('attachment_id')->filter()->all())->where('status', 'A')->pluck('fileextension', 'id');
            $out  = [];
            foreach ($rows as $p) {
                $eid = $p->attachment_id && isset($atts[$p->attachment_id]) ? Hashids::encode($p->attachment_id) : null;
                $out[$p->checkinout_id][] = [
                    'name' => $p->name, 'phone' => $p->phone ?? null, 'from_permit' => (bool) $p->from_permit,
                    'photo' => $eid ? route('tenantsupport.checker.media', $eid, false) : null,
                ];
            }

            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Security evidence for one permit: photos / videos taken at the gate. Only the Security post adds them; every checker sees them. */
    private function media(string $nbr): array
    {
        try {
            return DB::connection('mysql5')->table('msattachment')->where('doctype', self::MEDIA_DOCTYPE)->where('refnbr', $nbr)->where('status', 'A')
                ->whereNotIn('id', fn ($q) => $q->select('attachment_id')->from('tr_ts_checkinout_person')->whereNotNull('attachment_id'))
                ->orderByDesc('created_datetime')->orderByDesc('id')->get()->map(fn ($a) => [
                    'id'   => Hashids::encode($a->id),
                    'can_delete' => $this->canDeleteMedia($a),
                    'url'  => route('tenantsupport.checker.media', Hashids::encode($a->id), false),
                    'name' => $a->name . '.' . $a->fileextension,
                    'kind' => in_array($a->fileextension, self::VIDEO_EXT, true) ? 'video' : 'image',
                    'by'   => $a->created_user, 'at' => substr($a->created_datetime, 0, 16),
                ])->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Add a photo / video to a permit (Security post only). */
    public function uploadMedia(Request $request)
    {
        $this->authorizeChecker();
        if ($this->postFor($request) !== 'SECURITY') {
            return response()->json(['message' => 'Only the Security post can add photos or videos.'], 403);
        }
        $request->validate(['file' => 'required|file']);

        $permit = $this->resolve($request);
        if (is_string($permit)) return response()->json(['message' => $permit], 422);
        if (in_array($permit['type'], self::FO_TYPES, true)) return response()->json(['message' => 'Fit Out permits have no photos or videos.'], 403);
        $row = $permit['row'];
        if ($row->status !== 'C') return response()->json(['message' => 'Permit is not approved.'], 422);

        $file = $request->file('file');
        if ($error = $this->mediaError($file)) return response()->json(['message' => $error], 422);

        $type = $permit['type'];
        $nbr  = $row->{self::TYPES[$type]['nbr']};
        try {
            $attachment = $this->putMedia($file, $row, $nbr);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not save the file to the storage bucket. Please try again or contact IT.'], 500);
        }
        DB::connection('mysql5')->table('msattachment')->insert($attachment);

        return response()->json($this->payload($type, $row, 'SECURITY'));
    }

    /** Why a photo / video cannot be accepted, or null. */
    private function mediaError($file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::IMAGE_EXT, true) && ! in_array($ext, self::VIDEO_EXT, true)) {
            return 'Only image (JPG, JPEG, PNG) or video (MP4, MOV, WEBM) files are allowed.';
        }

        return $file->getSize() > self::MEDIA_MAX_BYTES ? 'File is too large (max 5 MB).' : null;
    }

    /** Upload one photo / video to the bucket and return its msattachment row (the caller inserts it). */
    private function putMedia($file, $permitRow, string $nbr): array
    {
        $ext  = strtolower($file->getClientOriginalExtension());
        $user = Auth::user()->username;
        $now  = now('Asia/Jakarta')->format('Y-m-d H:i:s');
        $row  = [
            'refnbr' => $nbr, 'doctype' => self::MEDIA_DOCTYPE, 'siteid' => $permitRow->siteid, 'period' => now('Asia/Jakarta')->year,
            'name' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 200, ''), 'filename' => Str::random(32) . '.' . $ext, 'fileextension' => $ext, 'status' => 'A',
            'created_user' => $user, 'created_datetime' => $now, 'lastupdate_user' => $user, 'lastupdate_datetime' => $now,
        ];
        $this->mediaBucket()->upload(fopen($file->getRealPath(), 'r'), ['name' => $this->mediaObject((object) $row)]);

        return $row;
    }

    /** Short-lived signed link to one Security photo / video. */
    public function mediaFile(string $aeid)
    {
        $this->authorizeChecker();
        $id  = Hashids::decode($aeid)[0] ?? null;
        $att = $id ? DB::connection('mysql5')->table('msattachment')->where('id', $id)->where('doctype', self::MEDIA_DOCTYPE)->where('status', 'A')->first() : null;
        abort_unless($att, 404);

        try {
            $url = $this->mediaBucket()->object($this->mediaObject($att))->signedUrl(new \DateTimeImmutable('+15 minutes'), ['version' => 'v4']);
        } catch (\Throwable $e) {
            $url = null;
        }
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** The uploader may delete their own photo / video; admin may delete any. */
    private function canDeleteMedia($att): bool
    {
        $user = Auth::user();

        return $user && ($att->created_user === $user->username || $user->isPrimaryAdmin());
    }

    /** Remove a Security photo / video: the row is switched off and the file is deleted from the bucket. */
    public function deleteMedia(Request $request, string $aeid)
    {
        $this->authorizeChecker();
        $id  = Hashids::decode($aeid)[0] ?? null;
        $db  = DB::connection('mysql5');
        $att = $id ? $db->table('msattachment')->where('id', $id)->where('doctype', self::MEDIA_DOCTYPE)->where('status', 'A')->first() : null;
        if (! $att) return response()->json(['message' => 'File not found.'], 404);
        if (! $this->canDeleteMedia($att)) return response()->json(['message' => 'Only the person who uploaded this can delete it.'], 403);

        $db->table('msattachment')->where('id', $id)->update([
            'status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);
        try {
            $this->mediaBucket()->object($this->mediaObject($att))->delete();
        } catch (\Throwable $e) {
            // already gone / bucket unreachable: the row is off, nothing is shown
        }

        $permit = $this->resolve($request);
        if (is_string($permit)) return response()->json(['message' => $permit], 422);

        return response()->json($this->payload($permit['type'], $permit['row'], $this->postForPermit($permit['type'], $request) ?? $this->postFor($request)));
    }

    /** Returns ['type','row'] or an error message. */
    private function resolve(Request $request)
    {
        // Picked from the completed-permit list (checker is already authorised): no QR needed.
        if ($request->filled('type') && $request->filled('eid')) {
            $type = strtoupper((string) $request->type);
            $id   = Hashids::decode((string) $request->eid)[0] ?? null;
            $row  = ($id && isset(self::TYPES[$type])) ? DB::connection('mysql5')->table(self::TYPES[$type]['table'])->where('id', $id)->first() : null;

            return $row ? ['type' => $type, 'row' => $row] : 'Permit not found.';
        }

        $code = trim((string) $request->input('code'));

        // QR from the WPS tenant app: its own detail link, hashed with the WPS salt (no signature; checker is already authorised)
        if (preg_match('#/show((?:sik|simkb|sia)/(?:fo-|in-|out-)?)([A-Za-z0-9]+)(?![A-Za-z0-9-])#i', $code, $m)) {
            $salt = config('services.wps.hashids_salt');
            if (! $salt) return 'WPS QR links are not configured (WPS_HASHIDS_SALT).';
            $type = self::WPS_LINKS[strtolower($m[1])] ?? null;
            if (! $type) return 'Not a permit QR code.';
            $id   = (new \Hashids\Hashids($salt, (int) config('services.wps.hashids_length')))->decode($m[2])[0] ?? null;
            // QR codes printed before SIMBFO / SIKBFO became SIMKBFO carry the old table's id
            $id   = $id ? $this->legacyFitOutId(['simkb/in-' => 'trsimbfo', 'simkb/out-' => 'trsikbfo'][strtolower($m[1])] ?? null, $id) : null;
            $row  = $id ? DB::connection('mysql5')->table(self::TYPES[$type]['table'])->where('id', $id)->first() : null;

            return $row ? ['type' => $type, 'row' => $row] : 'Permit not found.';
        }

        if ($code === '' || ! preg_match('#/verify/tenant-(sikfo|simkbfo|simbfo|sikbfo|sik|simkb|sia)/([A-Za-z0-9]+)#i', $code, $m)) {
            return 'Not a permit QR code.';
        }
        if (! URL::hasValidSignature(Request::create($code))) return 'Invalid or tampered QR code.';

        $type = strtoupper($m[1]);
        $id   = Hashids::decode($m[2])[0] ?? null;
        if (in_array($type, ['SIMBFO', 'SIKBFO'], true)) {   // printed before the merge into SIMKBFO
            $id   = $id ? $this->legacyFitOutId('tr' . strtolower($type), $id) : null;
            $type = 'SIMKBFO';
        }
        $row  = $id ? DB::connection('mysql5')->table(self::TYPES[$type]['table'])->where('id', $id)->first() : null;

        return $row ? ['type' => $type, 'row' => $row] : 'Permit not found.';
    }

    /** The SIMKBFO id of a document that was SIMBFO (trsimbfo) or SIKBFO (trsikbfo); the id itself when not legacy. */
    private function legacyFitOutId(?string $legacyTable, $id)
    {
        if (! $legacyTable) return $id;

        return DB::connection('mysql5')->table('trsimkbfo')->where('legacy_ref', $legacyTable . ':' . $id)->value('id');
    }

    private function log(string $type, $refId)
    {
        return DB::connection('mysql5')->table('tr_ts_checkinout')->where('doctype', $type)->where('ref_id', $refId)
            ->orderBy('checked_at')->orderBy('id')->get();
    }

    private function payload(string $type, $r, string $post): array
    {
        $nbr = $r->{self::TYPES[$type]['nbr']};
        $log = $this->log($type, $r->id);   // every post, so the log shows who scanned where
        $last = $log->where('post', $post)->last();   // but the state / rules follow the user's own post
        $today = now('Asia/Jakarta')->toDateString();
        $start = $r->startdate;
        $end   = max($r->enddate, $r->extendenddate ?? '');
        $media = $this->media($nbr);
        $people = $this->people($log->pluck('id')->all(), $nbr);

        return [
            'type' => $type, 'simple' => in_array($type, self::FO_TYPES, true), 'number' => $nbr, 'status' => $r->status, 'approved' => $r->status === 'C',
            'in_period' => $today >= $start && $today <= $end,
            'site' => $r->sitename, 'company' => $r->companyname, 'store' => $r->storename,
            'requester' => $r->requestname, 'start' => $start, 'end' => $end, 'workhour' => $r->workhour ?? (isset($r->starttime) ? substr($r->starttime, 0, 5) . ' - ' . substr($r->endtime, 0, 5) : null),
            // IN = inside now; STALE = checked in on an earlier day and never checked out (new day may Check In again).
            'state' => ! $last ? 'NONE' : ($last->action === 'OUT' ? 'OUT' : (substr($last->checked_at, 0, 10) === $today ? 'IN' : 'STALE')),
            'post' => $post, 'post_label' => self::POSTS[$post],
            'can_upload' => $post === 'SECURITY' && $r->status === 'C', 'media' => $media,
            'warning' => $this->tenantWarning($r->tenantid ?? null),
            'pic' => $this->tenantPic($r->tenantid ?? null),
            'workers' => $this->workerNames($this->workerText($type, $r)),
            'log' => $log->map(function ($l) use ($media, $people) {
                $ids = array_map(fn ($id) => Hashids::encode((int) $id), array_filter(explode(',', (string) ($l->media_ids ?? ''))));

                return [
                    'action' => $l->action, 'post' => $l->post, 'post_label' => self::POSTS[$l->post] ?? $l->post, 'at' => substr($l->checked_at, 0, 16), 'by' => $l->checked_by, 'notes' => $l->notes,
                    'pic_name' => $l->pic_name ?? null, 'pic_company' => $l->pic_company ?? null,
                    'people' => $people[$l->id] ?? [],
                    'media' => array_values(array_filter($media, fn ($m) => in_array($m['id'], $ids, true))),
                ];
            })->values(),
        ];
    }

    /** Check In / Out lines printed in the permit's Posko FCC box (Posko scans only; Security scans have their own post). */
    public static function permitLog(string $type, $refId)
    {
        try {
            return DB::connection('mysql5')->table('tr_ts_checkinout')->where('doctype', $type)->where('ref_id', $refId)->where('post', 'POSKO')
                ->orderBy('checked_at')->orderBy('id')->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }
}
