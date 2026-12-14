<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\UploadsToGcs;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Facades\Excel;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Daily Report PIC Fit Out.
 * A unit that is FITOUT / RENOVASI / PULLOUT has one PIC FO (mstenantlease.pic_fo of its current tenant). Only that PIC (or a super admin)
 * writes its Daily Report; one report per unit per day. ACCESSFITOUTADMIN / super admin see every unit and export the weekly report.
 * Reports live in db_opsys (pgsql7): tr_daily_report, tr_daily_report_item, tr_daily_report_photo. Units / leases are read from dbtenancy (mysql5).
 * The checklist of a unit comes from its Type Unit (msunit.unittype_categoryid) through Master Data > Unit Checklist.
 */
class TsDailyReportController extends Controller
{
    use UploadsToGcs;

    private const ACTIVE = ['FITOUT', 'RENOVASI', 'PULLOUT'];
    private const ITEM_STATUS = ['N' => 'Belum Mulai', 'P' => 'On Progress', 'D' => 'Selesai'];
    private const PHOTO_EXT = ['jpeg', 'jpg', 'png', 'webp'];
    private const PHOTO_MAX_KB = 5120; // 5 MB per photo
    /** a PIC can edit a report for this many days after its date (super admin: always) */
    private const EDIT_LOCK_DAYS = 3;
    /** statuses the PIC may move a finished unit to */
    private const STATUS_TARGETS = ['OPERATIONAL' => 'Operational', 'PULLOUT' => 'Pull Out', 'RENOVASI' => 'Renovasi'];
    private const COMMENT_KIND = ['S' => 'Seen', 'R' => 'Revise this', 'N' => 'Note'];

    private function authorizeScreen(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canScreen('TSDAILYREPORT'), 403);
    }

    private function mysql()
    {
        return DB::connection('mysql5');
    }

    private function ops()
    {
        return DB::connection('pgsql7');
    }

    private function isAdmin(): bool
    {
        $u = Auth::user();

        return $u->isPrimaryAdmin() || $u->hasRole('ACCESSFITOUTADMIN');
    }

    private function eidOf(?string $id): string
    {
        return Hashids::encodeHex(bin2hex((string) $id));
    }

    private function idOf(string $eid): ?string
    {
        $hex = Hashids::decodeHex($eid);

        return $hex !== '' && ctype_xdigit($hex) && strlen($hex) % 2 === 0 ? hex2bin($hex) : null;
    }

    /** Units the user is backup PIC for today (leave cover). */
    private function backupUnitIds(?string $username = null): array
    {
        $today = Carbon::today()->toDateString();

        return $this->ops()->table('tr_fitout_backup_pic')->where('status', 'A')->where('username', $username ?? Auth::user()->username)
            ->where('start_date', '<=', $today)->where('end_date', '>=', $today)->pluck('unit_id')->all();
    }

    /**
     * Fit Out units (status FITOUT / RENOVASI / PULLOUT) with tenant, current lease and PIC FO. The PIC (and his backup) only get their own.
     * $archive = the units that are no longer in Fit Out but have Daily Reports (read-only history).
     */
    private function unitQuery(bool $archive = false)
    {
        $q = $this->mysql()->table('msunit as u')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->leftJoin('mstenantlease as l', fn ($j) => $j->on('l.tenantid', '=', 't.tenantid')->where('l.is_current', 1)->where('l.status', 'A'))
            ->where('u.status', 'A')
            ->select('u.unitid', 'u.unitcode', 'u.unitname', 'u.floorname', 'u.siteid', 'u.unittype', 'u.unittype_categoryid', 'u.unitstatus', 'u.tenantid',
                't.storename', 'l.pic_fo', 'l.project_start', 'l.project_end', 'l.project_weeks', 'l.handover_date');
        if ($archive) {
            $q->whereNotIn('u.unitstatus', self::ACTIVE)
                ->whereIn('u.unitid', $this->ops()->table('tr_daily_report')->where('status', 'A')->distinct()->pluck('unit_id')->all() ?: ['-']);
        } else {
            $q->whereIn('u.unitstatus', self::ACTIVE);
        }
        if (! $this->isAdmin()) {
            $me = Auth::user()->username;
            $backup = $this->backupUnitIds();
            $q->where(fn ($w) => $w->where('l.pic_fo', $me)->when($backup, fn ($x) => $x->orWhereIn('u.unitid', $backup)));
        }

        return $q;
    }

    /** $archive: also a unit that left Fit Out (read-only). */
    private function unitOrFail(string $eid, bool $archive = true)
    {
        $id = $this->idOf($eid);
        $unit = $id ? $this->unitQuery()->where('u.unitid', $id)->first() : null;
        if (! $unit && $archive && $id) {
            $unit = $this->unitQuery(true)->where('u.unitid', $id)->first();
        }
        abort_unless($unit, 404);

        return $unit;
    }

    /** The PIC FO of the unit or the backup PIC of today (the mall admin and super admin are not). */
    private function isPic($unit): bool
    {
        $me = Auth::user()->username;

        return ($unit->pic_fo && $unit->pic_fo === $me) || in_array($unit->unitid, $this->backupUnitIds(), true);
    }

    private function canWrite($unit): bool
    {
        return in_array($unit->unitstatus, self::ACTIVE, true) && (Auth::user()->isPrimaryAdmin() || $this->isPic($unit));
    }

    private function mallNames(): array
    {
        return DB::connection('pgsql')->table('ms_site')->whereNotNull('tenancy_site_id')->get(['tenancy_site_id', 'site_name'])
            ->mapWithKeys(fn ($s) => [trim($s->tenancy_site_id) => $s->site_name])->all();
    }

    /** The checklist of a Type Unit, in order. Empty for a type with no checklist (Storage, Pushcart, ...) or a unit without type. */
    private function checklist(?string $typeId): array
    {
        $typeId = trim((string) $typeId);
        if ($typeId === '') return [];

        return $this->ops()->table('ms_unit_checklist_item as i')
            ->join('ms_unit_checklist_type as x', 'x.item_id', '=', 'i.id')
            ->where('i.status', 'A')->where('x.unittype_categoryid', $typeId)->orderBy('i.sort_no')->orderBy('i.id')
            ->get(['i.id', 'i.name'])->map(fn ($i) => ['id' => (int) $i->id, 'name' => $i->name])->all();
    }

    private function timeline($unit): array
    {
        $today = Carbon::today();
        $start = $unit->project_start ? Carbon::parse($unit->project_start)->startOfDay() : null;
        $end = $unit->project_end ? Carbon::parse($unit->project_end)->startOfDay() : null;
        $total = $start && $end ? max(1, $start->diffInDays($end)) : null;

        return [
            'start' => $start?->toDateString(), 'end' => $end?->toDateString(), 'weeks' => $unit->project_weeks,
            'days_left' => $end ? (int) $today->diffInDays($end, false) : null,
            'timeline_pct' => $total ? (int) max(0, min(100, round($start->diffInDays($today, false) / $total * 100))) : null,
        ];
    }

    private function photoUrl($p): string
    {
        return route('tenantsupport.dailyreport.photo', Hashids::encode($p->id));
    }

    private function locked(string $date): bool
    {
        return ! Auth::user()->isPrimaryAdmin() && Carbon::parse($date)->lt(Carbon::today()->subDays(self::EDIT_LOCK_DAYS));
    }

    private function log(string $action, ?int $reportId, string $unitId, ?string $note = null): void
    {
        $this->ops()->table('tr_daily_report_log')->insert(['report_id' => $reportId, 'unit_id' => $unitId, 'action' => $action, 'note' => $note, 'created_by' => Auth::user()->username, 'created_at' => now()]);
    }

    /** Reports of a unit, newest first, with items and photos. */
    private function reports(string $unitId, ?string $tenantId, int $limit = 90): array
    {
        // only the reports of the tenant that is in the unit now (a new tenant starts with an empty history)
        $rows = $this->ops()->table('tr_daily_report')->where('unit_id', $unitId)->where('tenant_id', (string) $tenantId)->where('status', 'A')->orderByDesc('report_date')->limit($limit)->get();
        if ($rows->isEmpty()) return [];
        $ids = $rows->pluck('id')->all();
        $items = $this->ops()->table('tr_daily_report_item')->whereIn('report_id', $ids)->orderBy('sort_no')->get()->groupBy('report_id');
        $photos = $this->ops()->table('tr_daily_report_photo')->whereIn('report_id', $ids)->where('status', 'A')->orderBy('id')->get()->groupBy('report_id');
        $comments = $this->ops()->table('tr_daily_report_comment')->whereIn('report_id', $ids)->orderBy('id')->get()->groupBy('report_id');

        return $rows->map(fn ($r) => [
            'id' => Hashids::encode($r->id), 'date' => $r->report_date, 'progress' => (int) $r->progress, 'notes' => $r->notes, 'by' => $r->created_by, 'locked' => $this->locked($r->report_date),
            'comments' => ($comments[$r->id] ?? collect())->map(fn ($c) => ['kind' => $c->kind, 'label' => self::COMMENT_KIND[$c->kind] ?? $c->kind, 'body' => $c->body, 'by' => $c->created_by, 'at' => substr((string) $c->created_at, 0, 16)])->values(),
            // a "Revise this" that is newer than the last edit of the report is still open
            'revise_open' => ($comments[$r->id] ?? collect())->contains(fn ($c) => $c->kind === 'R' && $c->created_at > ($r->updated_at ?: $r->created_at)),
            'items' => ($items[$r->id] ?? collect())->map(fn ($i) => ['item_id' => (int) $i->item_id, 'name' => $i->item_name, 'status' => $i->item_status, 'notes' => $i->notes])->values(),
            'photos' => ($photos[$r->id] ?? collect())->map(fn ($p) => ['id' => Hashids::encode($p->id), 'item_id' => $p->item_id ? (int) $p->item_id : null, 'url' => $this->photoUrl($p)])->values(),
        ])->values()->all();
    }

    // ---------------------------------------------------------------- pages / lists

    public function index()
    {
        $this->authorizeScreen();

        return view('pages.tenancy.daily-report', ['isAdmin' => $this->isAdmin()]);
    }

    /** Units with their last progress / report date. `mine` = the user is the PIC FO; `no_report` = no report for 2 days or more. */
    public function units(Request $request)
    {
        $this->authorizeScreen();
        $archive = $request->boolean('archive');
        $units = $this->unitQuery($archive)->orderBy('u.siteid')->orderBy('u.unitcode')->get();
        $malls = $this->mallNames();
        $last = $this->ops()->table('tr_daily_report')->where('status', 'A')->whereIn('unit_id', $units->pluck('unitid')->all() ?: ['-'])
            ->whereIn('tenant_id', $units->pluck('tenantid')->filter()->all() ?: ['-'])
            ->orderByDesc('report_date')->get(['unit_id', 'tenant_id', 'report_date', 'progress'])
            ->filter(fn ($r) => $r->tenant_id === ($units->firstWhere('unitid', $r->unit_id)->tenantid ?? null))->unique('unit_id')->keyBy('unit_id');
        $today = Carbon::today();
        $me = Auth::user()->username;

        return response()->json($units->map(function ($u) use ($last, $malls, $today, $me, $archive) {
            $l = $last[$u->unitid] ?? null;
            $since = $l ? (int) Carbon::parse($l->report_date)->diffInDays($today) : null;
            $started = $u->project_start ? Carbon::parse($u->project_start)->lte($today->copy()->subDays(2)) : true;

            return [
                'eid' => $this->eidOf($u->unitid), 'siteid' => trim((string) $u->siteid), 'mall' => $malls[trim($u->siteid)] ?? $u->siteid, 'unit' => $u->unitcode, 'floor' => $u->floorname, 'tenant' => $u->storename,
                'type' => $u->unittype, 'status' => $u->unitstatus, 'pic' => $u->pic_fo, 'mine' => $u->pic_fo === $me,
                'last_progress' => $l ? (int) $l->progress : null, 'last_date' => $l?->report_date, 'days_since' => $since,
                'no_report' => $archive ? false : ($l ? $since >= 2 : $started),
            ] + $this->timeline($u);
        })->values());
    }

    /** One unit: header, checklist of its type, reports (newest first). */
    public function show(string $eid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid);
        $checklist = $this->checklist($unit->unittype_categoryid);
        $reports = $this->reports($unit->unitid, $unit->tenantid);

        return response()->json([
            'eid' => $eid, 'unit' => $unit->unitcode, 'floor' => $unit->floorname, 'mall' => $this->mallNames()[trim($unit->siteid)] ?? $unit->siteid, 'tenant' => $unit->storename,
            'type' => $unit->unittype, 'type_missing' => ! trim((string) $unit->unittype_categoryid), 'status' => $unit->unitstatus, 'pic' => $unit->pic_fo,
            'can_write' => $this->canWrite($unit), 'checklist' => $checklist, 'item_status' => self::ITEM_STATUS,
            'reports' => $reports,
            'archived' => ! in_array($unit->unitstatus, self::ACTIVE, true),
            'ready' => $reports && $reports[0]['progress'] >= 100,
            'can_status' => in_array($unit->unitstatus, self::ACTIVE, true) && $this->isPic($unit),
            'status_targets' => self::STATUS_TARGETS,
            'can_comment' => $this->isAdmin(),
            'can_backup' => in_array($unit->unitstatus, self::ACTIVE, true) && ($this->isAdmin() || ($unit->pic_fo && $unit->pic_fo === Auth::user()->username)),
            'backup' => $this->ops()->table('tr_fitout_backup_pic')->where('unit_id', $unit->unitid)->where('status', 'A')->where('end_date', '>=', Carbon::today()->toDateString())->orderBy('start_date')->first(['username', 'start_date', 'end_date']),
            'log' => $this->ops()->table('tr_daily_report_log')->where('unit_id', $unit->unitid)->orderByDesc('id')->limit(30)->get(['action', 'note', 'created_by', 'created_at'])->map(fn ($l) => ['action' => $l->action, 'note' => $l->note, 'by' => $l->created_by, 'at' => substr((string) $l->created_at, 0, 16)])->values(),
        ] + $this->timeline($unit));
    }

    // ---------------------------------------------------------------- write

    public function store(Request $request, string $eid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->canWrite($unit), 403, 'Only the PIC Fit Out of this unit can write its Daily Report.');
        $date = $request->validate(['report_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']])['report_date'];
        $start = $unit->project_start ? substr((string) $unit->project_start, 0, 10) : null;
        if ($start && $date < $start) {
            throw ValidationException::withMessages(['report_date' => 'The date cannot be before the start of fit out (' . $start . ').']);
        }
        if ($this->ops()->table('tr_daily_report')->where('unit_id', $unit->unitid)->where('report_date', $date)->where('status', 'A')->exists()) {
            throw ValidationException::withMessages(['report_date' => 'This unit already has a Daily Report on ' . $date . '. Edit that report.']);
        }

        return $this->persist($request, $unit, null, $date);
    }

    public function update(Request $request, string $eid, string $rid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->canWrite($unit), 403, 'Only the PIC Fit Out of this unit can edit its Daily Report.');
        $id = Hashids::decode($rid)[0] ?? null;
        $report = $id ? $this->ops()->table('tr_daily_report')->where('id', $id)->where('unit_id', $unit->unitid)->where('status', 'A')->first() : null;
        abort_unless($report, 404);
        abort_if($this->locked($report->report_date), 403, 'This report is locked: a report can be edited for ' . self::EDIT_LOCK_DAYS . ' days after its date.');

        return $this->persist($request, $unit, $report, $report->report_date);
    }

    private function persist(Request $request, $unit, $report, string $date)
    {
        $request->validate([
            'progress'          => ['required', 'integer', 'min:0', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:2000'],
            'items'             => ['nullable', 'array'],
            'items.*.status'    => ['nullable', 'in:N,P,D'],
            'items.*.notes'     => ['nullable', 'string', 'max:1000'],
            'photos'            => ['nullable', 'array', 'max:20'],
            'photos.*'          => ['file', 'max:' . self::PHOTO_MAX_KB],
            'item_photos'       => ['nullable', 'array'],
            'item_photos.*'     => ['array', 'max:10'],
            'item_photos.*.*'   => ['file', 'max:' . self::PHOTO_MAX_KB],
            'remove_photos'     => ['nullable', 'array'],
            'remove_photos.*'   => ['string'],
        ], [
            'photos.*.max'          => 'Each photo must be 5 MB or less.',
            'item_photos.*.*.max'   => 'Each photo must be 5 MB or less.',
            'photos.*.file'         => 'Upload a photo file.',
            'item_photos.*.*.file'  => 'Upload a photo file.',
            'photos.max'            => 'At most 20 general photos.',
        ]);

        // photos kept (not removed), by checklist item (null = general)
        $remove = collect($request->input('remove_photos', []))->map(fn ($p) => Hashids::decode($p)[0] ?? null)->filter()->all();
        $kept = $report ? $this->ops()->table('tr_daily_report_photo')->where('report_id', $report->id)->where('status', 'A')->whereNotIn('id', $remove ?: [0])->get() : collect();
        $newGeneral = $request->file('photos', []);
        $newByItem = $request->file('item_photos', []);

        $errors = [];
        if ($kept->whereNull('item_id')->count() + count($newGeneral) < 1) {
            $errors['photos'] = 'Upload at least 1 general progress photo.';
        }
        foreach (array_merge($newGeneral, ...array_values($newByItem ?: [[]])) as $f) {
            if (! in_array(strtolower($f->getClientOriginalExtension()), self::PHOTO_EXT, true)) {
                $errors['photos'] = $f->getClientOriginalName() . ': only .jpeg, .jpg, .png and .webp photos are allowed.';
            }
        }
        $checklist = $this->checklist($unit->unittype_categoryid);
        $itemRows = [];
        foreach ($checklist as $sort => $c) {
            $in = $request->input('items.' . $c['id'], []);
            $st = $in['status'] ?? 'N';
            $count = $kept->where('item_id', $c['id'])->count() + count($newByItem[$c['id']] ?? []);
            if ($st === 'D' && $count < 1) {
                $errors['items.' . $c['id']] = $c['name'] . ': a photo is required when the status is Selesai.';
            }
            $itemRows[] = ['item_id' => $c['id'], 'item_name' => $c['name'], 'sort_no' => $sort + 1, 'item_status' => $st, 'notes' => trim((string) ($in['notes'] ?? '')) ?: null];
        }
        if ($errors) throw ValidationException::withMessages($errors);

        $user = Auth::user()->username;
        $now = now();
        $folder = 'att-fitoutme/dailyreport/' . $this->folderName($this->mallNames()[trim($unit->siteid)] ?? $unit->siteid) . '/' . $this->folderName($unit->unitcode) . '/' . $date;
        $removedPaths = [];

        $rid = $this->ops()->transaction(function () use ($request, $unit, $report, $date, $remove, $newGeneral, $newByItem, $itemRows, $user, $now, $folder, &$removedPaths) {
            $data = ['progress' => (int) $request->input('progress'), 'notes' => trim((string) $request->input('notes')) ?: null, 'updated_by' => $user, 'updated_at' => $now];
            if ($report) {
                $this->ops()->table('tr_daily_report')->where('id', $report->id)->update($data);
                $rid = $report->id;
                $removedPaths = $this->ops()->table('tr_daily_report_photo')->where('report_id', $rid)->whereIn('id', $remove ?: [0])->pluck('filepath')->all();
                $this->ops()->table('tr_daily_report_photo')->where('report_id', $rid)->whereIn('id', $remove ?: [0])->update(['status' => 'X']);
                $this->ops()->table('tr_daily_report_item')->where('report_id', $rid)->delete();
            } else {
                $rid = $this->ops()->table('tr_daily_report')->insertGetId($data + [
                    'site_id' => trim((string) $unit->siteid), 'unit_id' => $unit->unitid, 'unit_code' => $unit->unitcode, 'tenant_id' => $unit->tenantid,
                    'unittype_categoryid' => $unit->unittype_categoryid, 'report_date' => $date, 'status' => 'A', 'created_by' => $user, 'created_at' => $now,
                ]);
            }
            if ($itemRows) {
                $this->ops()->table('tr_daily_report_item')->insert(array_map(fn ($r) => $r + ['report_id' => $rid], $itemRows));
            }
            $addPhoto = function ($file, $itemId) use ($rid, $folder, $user, $now) {
                $size = $file->getSize();
                $this->ops()->table('tr_daily_report_photo')->insert([
                    'report_id' => $rid, 'item_id' => $itemId, 'filepath' => $this->gcsUpload($file, $folder), 'filename' => $file->getClientOriginalName(),
                    'filesize' => $size, 'status' => 'A', 'created_by' => $user, 'created_at' => $now,
                ]);
            };
            foreach ($newGeneral as $f) $addPhoto($f, null);
            $valid = collect($itemRows)->pluck('item_id')->all();
            foreach ($newByItem as $itemId => $files) {
                if (! in_array((int) $itemId, $valid, true)) continue;
                foreach ($files as $f) $addPhoto($f, (int) $itemId);
            }

            return $rid;
        });
        foreach ($removedPaths as $p) $this->gcsDelete($p);
        $this->log($report ? 'EDIT' : 'CREATE', (int) $rid, $unit->unitid, $date . ' - ' . (int) $request->input('progress') . '%');

        return response()->json(['ok' => true, 'id' => Hashids::encode($rid)] + $this->decodeShow($unit));
    }

    private function decodeShow($unit): array
    {
        return ['reports' => $this->reports($unit->unitid, $unit->tenantid)];
    }

    private function folderName(?string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]+/', ' ', (string) $name)));

        return $clean !== '' ? $clean : 'UNNAMED';
    }

    /** Streams a photo (the bucket is private); only to whoever can see the unit. */
    public function photo(string $pid)
    {
        $this->authorizeScreen();
        $id = Hashids::decode($pid)[0] ?? null;
        $photo = $id ? $this->ops()->table('tr_daily_report_photo as p')->join('tr_daily_report as r', 'r.id', '=', 'p.report_id')
            ->where('p.id', $id)->where('p.status', 'A')->first(['p.filepath', 'p.filename', 'r.unit_id']) : null;
        abort_unless($photo, 404);
        abort_unless($this->unitQuery()->where('u.unitid', $photo->unit_id)->exists() || $this->unitQuery(true)->where('u.unitid', $photo->unit_id)->exists() || $this->isAdmin(), 403);
        $bytes = $this->gcsDownload($photo->filepath);
        abort_unless($bytes !== null, 404);

        return response($bytes, 200, [
            'Content-Type'  => (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg',
            'Content-Disposition' => 'inline; filename="' . addslashes($photo->filename) . '"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    // ---------------------------------------------------------------- cancel, comment, status, backup PIC, single-report PDF

    private function reportOrFail($unit, string $rid, string $status = 'A')
    {
        $id = Hashids::decode($rid)[0] ?? null;
        $report = $id ? $this->ops()->table('tr_daily_report')->where('id', $id)->where('unit_id', $unit->unitid)->where('status', $status)->first() : null;
        abort_unless($report, 404);

        return $report;
    }

    /** Cancel a report (kept for the audit trail, the day is free again). */
    public function cancel(Request $request, string $eid, string $rid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->canWrite($unit), 403, 'Only the PIC Fit Out of this unit can cancel its Daily Report.');
        $report = $this->reportOrFail($unit, $rid);
        abort_if($this->locked($report->report_date), 403, 'This report is locked.');
        $reason = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']])['reason'];

        $this->ops()->table('tr_daily_report')->where('id', $report->id)->update(['status' => 'X', 'cancel_reason' => $reason, 'cancelled_by' => Auth::user()->username, 'cancelled_at' => now()]);
        $this->log('CANCEL', (int) $report->id, $unit->unitid, $report->report_date . ': ' . $reason);

        return response()->json(['ok' => true] + $this->decodeShow($unit));
    }

    /** The mall admin marks a report Seen, asks to Revise it, or leaves a Note. */
    public function comment(Request $request, string $eid, string $rid)
    {
        $this->authorizeScreen();
        abort_unless($this->isAdmin(), 403, 'Only the Fit Out admin can comment on a report.');
        $unit = $this->unitOrFail($eid);
        $report = $this->reportOrFail($unit, $rid);
        $data = $request->validate(['kind' => ['required', 'in:S,R,N'], 'body' => ['nullable', 'string', 'max:1000']]);
        if ($data['kind'] !== 'S' && trim((string) ($data['body'] ?? '')) === '') {
            throw ValidationException::withMessages(['body' => 'Write what the PIC should know.']);
        }
        $this->ops()->table('tr_daily_report_comment')->insert(['report_id' => $report->id, 'kind' => $data['kind'], 'body' => trim((string) ($data['body'] ?? '')) ?: null, 'created_by' => Auth::user()->username, 'created_at' => now()]);
        $this->log('COMMENT', (int) $report->id, $unit->unitid, self::COMMENT_KIND[$data['kind']] . ' on ' . $report->report_date);

        return response()->json(['ok' => true] + $this->decodeShow($unit));
    }

    /** Only the PIC moves the unit out of Fit Out, and only when the last report is at 100%. */
    public function changeStatus(Request $request, string $eid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->isPic($unit), 403, 'Only the PIC Fit Out of this unit can change its status.');
        $status = $request->validate(['status' => ['required', 'in:' . implode(',', array_keys(self::STATUS_TARGETS))]])['status'];
        $last = $this->reports($unit->unitid, $unit->tenantid, 1)[0] ?? null;
        if (! $last || $last['progress'] < 100) {
            throw ValidationException::withMessages(['status' => 'The status can be changed when the latest progress is 100%.']);
        }

        $this->mysql()->table('msunit')->where('unitid', $unit->unitid)->update(['unitstatus' => $status]);
        $this->log('STATUS', null, $unit->unitid, $unit->unitstatus . ' -> ' . $status);

        return response()->json(['ok' => true, 'status' => $status]);
    }

    /** Backup PIC for leave cover: the PIC (or the admin) names a user and the dates. */
    public function backup(Request $request, string $eid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->isAdmin() || ($unit->pic_fo && $unit->pic_fo === Auth::user()->username), 403, 'Only the PIC Fit Out or the admin can set a backup PIC.');
        $data = $request->validate(['username' => ['required', 'string', 'max:50'], 'start_date' => ['required', 'date_format:Y-m-d'], 'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date']]);
        $user = \App\Models\User::where('username', $data['username'])->where('status', 'A')->first();
        if (! $user || ! ($user->hasRole('ACCESSFITOUT') || $user->isPrimaryAdmin())) {
            throw ValidationException::withMessages(['username' => 'Pick an active user with the Fit Out role.']);
        }
        if ($user->username === $unit->pic_fo) {
            throw ValidationException::withMessages(['username' => 'This user is already the PIC of the unit.']);
        }
        $this->ops()->table('tr_fitout_backup_pic')->where('unit_id', $unit->unitid)->where('status', 'A')->update(['status' => 'X']);
        $this->ops()->table('tr_fitout_backup_pic')->insert(['unit_id' => $unit->unitid, 'username' => $user->username, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'status' => 'A', 'created_by' => Auth::user()->username, 'created_at' => now()]);
        $this->log('BACKUP', null, $unit->unitid, $user->username . ' ' . $data['start_date'] . ' to ' . $data['end_date']);

        return response()->json(['ok' => true]);
    }

    public function clearBackup(string $eid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid, false);
        abort_unless($this->isAdmin() || ($unit->pic_fo && $unit->pic_fo === Auth::user()->username), 403);
        $this->ops()->table('tr_fitout_backup_pic')->where('unit_id', $unit->unitid)->where('status', 'A')->update(['status' => 'X']);
        $this->log('BACKUP', null, $unit->unitid, 'removed');

        return response()->json(['ok' => true]);
    }

    /** One report as a PDF (to send to the tenant). Photos are shrunk into the file. */
    public function reportPdf(string $eid, string $rid)
    {
        $this->authorizeScreen();
        $unit = $this->unitOrFail($eid);
        $report = $this->reportOrFail($unit, $rid);
        $data = collect($this->reports($unit->unitid, $unit->tenantid, 400))->firstWhere('id', $rid);
        abort_unless($data, 404);

        $photos = $this->ops()->table('tr_daily_report_photo')->where('report_id', $report->id)->where('status', 'A')->orderBy('id')->limit(16)->get()
            ->map(function ($p) {
                $bytes = $this->gcsDownload($p->filepath);

                return $bytes === null ? null : ['item_id' => $p->item_id ? (int) $p->item_id : null, 'src' => 'data:' . ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg') . ';base64,' . base64_encode($bytes)];
            })->filter()->values();

        return Pdf::loadView('pages.tenancy.pdf.daily-report-single', [
            'unit' => $unit, 'mall' => $this->mallNames()[trim($unit->siteid)] ?? $unit->siteid, 'r' => $data, 'photos' => $photos, 'itemStatus' => self::ITEM_STATUS,
        ])->setPaper('a4')->download('Daily Report ' . $unit->unitcode . ' ' . $report->report_date . '.pdf');
    }

    // ---------------------------------------------------------------- weekly export

    private function exportRows(string $from, string $to): array
    {
        $units = $this->unitQuery()->get()->keyBy('unitid');
        // reports of units that were Fit Out; a report stays in the export even when the unit is no longer in the list for an admin
        $reports = $this->ops()->table('tr_daily_report')->where('status', 'A')->whereBetween('report_date', [$from, $to])
            ->whereIn('unit_id', $units->keys()->all() ?: ['-'])->orderBy('site_id')->orderBy('unit_code')->orderBy('report_date')->get();
        $items = $this->ops()->table('tr_daily_report_item')->whereIn('report_id', $reports->pluck('id')->all() ?: [0])->get()->groupBy('report_id');
        $malls = $this->mallNames();

        return $reports->map(function ($r) use ($units, $items, $malls) {
            $u = $units[$r->unit_id];
            $it = $items[$r->id] ?? collect();

            return [
                'date' => $r->report_date, 'mall' => $malls[trim($r->site_id)] ?? $r->site_id, 'unit' => $r->unit_code, 'floor' => $u->floorname, 'tenant' => $u->storename,
                'type' => $u->unittype, 'status' => $u->unitstatus, 'pic' => $u->pic_fo, 'progress' => (int) $r->progress,
                'done' => $it->where('item_status', 'D')->count(), 'total' => $it->count(),
                'onprogress' => $it->where('item_status', 'P')->pluck('item_name')->implode(', '),
                'notyet' => $it->where('item_status', 'N')->pluck('item_name')->implode(', '),
                'notes' => $this->safeCell($r->notes),
            ];
        })->all();
    }

    /** A text that starts with = + - @ would run as a formula in Excel: put an apostrophe in front. */
    private function safeCell(?string $v): ?string
    {
        return $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    public function export(Request $request)
    {
        $this->authorizeScreen();
        $data = $request->validate(['format' => ['required', 'in:pdf,xlsx'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $to = $data['to'] ?? Carbon::today()->toDateString();
        $from = $data['from'] ?? Carbon::parse($to)->subDays(6)->toDateString();
        abort_if(Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 92, 422, 'Pick at most 3 months.');
        $rows = $this->exportRows($from, $to);
        $head = ['Date', 'Mall', 'Unit', 'Floor', 'Tenant', 'Type Unit', 'Status Unit', 'PIC FO', 'Progress %', 'Items Done', 'Items Total', 'On Progress', 'Belum Mulai', 'Notes'];
        $name = 'Weekly Report Fit Out ' . $from . ' to ' . $to;

        if ($data['format'] === 'pdf') {
            return Pdf::loadView('pages.tenancy.pdf.daily-report-weekly', ['rows' => $rows, 'from' => $from, 'to' => $to])->setPaper('a4', 'landscape')->download($name . '.pdf');
        }

        $sheet = array_merge([$head], array_map(fn ($r) => array_values($r), $rows));

        return Excel::download(new class($sheet) implements FromArray, ShouldAutoSize {
            public function __construct(private array $rows) {}
            public function array(): array { return $this->rows; }
        }, $name . '.xlsx');
    }
}
