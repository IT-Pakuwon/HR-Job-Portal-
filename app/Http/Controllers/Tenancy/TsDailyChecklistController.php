<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\PicksTenants;
use App\Http\Controllers\Traits\TenantAttachmentRules;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\Tenancy\TsDailyChecklist;
use App\Models\Tenancy\TsFloor;
use App\Models\Tenancy\TsTenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Tenancy Support > Daily Checklist, for Tenant Relation (ACCESSTR) and admins.
 * Anyone who sees an entry may update its status (with an optional note); only the creator edits or cancels it.
 */
class TsDailyChecklistController extends Controller
{
    use PicksTenants;
    use UploadsToGcs;
    use TenantAttachmentRules;

    /** msattachment.doctype of the checklist files. */
    private const DOCTYPE = 'DCL';

    private function authorizeChecklist(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSTR') || $user->isPrimaryAdmin()), 403);
    }

    public function index()
    {
        $this->authorizeChecklist();

        $years = TsDailyChecklist::query()->visibleTo()->selectRaw('distinct year(checklist_date) y')->pluck('y')->map(fn ($y) => (int) $y)
            ->push((int) now()->year)->unique()->sortDesc()->values()->all();

        return view('pages.tenancy.daily-checklist', [
            'years'    => $years,
            'statuses' => TsDailyChecklist::STATUSES,
            // retired floors stay in the list so older entries still show theirs
            'sites'    => \App\Models\Tenancy\TsSite::query()->when(\App\Support\TenantRelationScope::filterSiteIds() !== null, fn ($q) => $q->whereIn('siteid', $this->ownSiteIds()))->orderBy('sitename')->get(['siteid', 'sitename']),
            'floors'   => TsFloor::query()->orderBy('order')->orderBy('id')->get(['id', 'floor', 'status']),
        ]);
    }

    /** Select2 search of the Tenant Name field. */
    public function tenantSearch(Request $request)
    {
        $this->authorizeChecklist();
        [$results, $more] = $this->searchTenants($this->searchTerm($request), max(1, (int) $request->query('page', 1)));

        return response()->json(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    /** Visible entries joined with the tenant and floor names. */
    private function base()
    {
        return TsDailyChecklist::query()
            ->visibleTo()
            ->leftJoin('mstenant', 'mstenant.tenantid', '=', 'tr_dailychecklist.tenantid')
            ->leftJoin('msunit as tu', 'tu.unitid', '=', 'mstenant.unitid')
            ->leftJoin('msfloor', 'msfloor.id', '=', 'tr_dailychecklist.floorid')
            ->select('tr_dailychecklist.*');
    }

    private function withNames($query)
    {
        return $query->addSelect('mstenant.storename', \App\Support\TenantUnit::selectName(), 'mstenant.siteid as tenant_siteid', 'msfloor.floor as floor_name');
    }

    private function isCreator(TsDailyChecklist $row): bool
    {
        return strcasecmp(trim((string) $row->created_user), trim((string) Auth::user()->username)) === 0;
    }

    private function shape(TsDailyChecklist $r, $names): array
    {
        $creator = $this->isCreator($r);

        return [
            'eid'          => Hashids::encode($r->id),
            'date'         => substr((string) $r->checklist_date, 0, 10),
            'pic'          => $r->pic,
            'tenantid'     => $r->tenantid ? (string) $r->tenantid : null,
            'tenant'       => $r->storename !== null ? $this->tenantLabel((new TsTenant())->forceFill(['storename' => $r->storename, 'unit' => $r->unit, 'siteid' => $r->tenant_siteid])) : '',
            'floorid'      => $r->floorid ? (int) $r->floorid : null,
            'floor'        => $r->floor_name ?? '',
            'subject'      => $r->subject,
            'description'  => $r->description ?? '',
            'remarks'      => $r->remarks ?? '',
            'status'       => $r->status,
            'status_label' => TsDailyChecklist::STATUSES[$r->status] ?? $r->status,
            'created_by'   => $names[$r->created_user] ?? $r->created_user,
            'created_at'   => substr((string) $r->created_datetime, 0, 16),
            'updated_by'   => $r->lastupdate_user ? ($names[$r->lastupdate_user] ?? $r->lastupdate_user) : null,
            'updated_at'   => $r->lastupdate_datetime ? substr((string) $r->lastupdate_datetime, 0, 16) : null,
            'can_status'   => $r->status !== 'X',
            'can_edit'     => $creator && $r->status !== 'X',
            'can_cancel'   => $creator && in_array($r->status, ['O', 'P'], true),
        ];
    }

    private function userNames($rows)
    {
        return User::query()
            ->whereIn('username', $rows->pluck('created_user')->merge($rows->pluck('lastupdate_user'))->filter()->unique()->values())
            ->pluck('name', 'username');
    }

    public function data(Request $request)
    {
        $this->authorizeChecklist();
        $request->validate(['year' => 'nullable|digits:4', 'floorid' => 'nullable|integer', 'siteid' => 'nullable|string|max:5', 'search' => 'nullable|string|max:200', 'status' => 'nullable|string', 'tenantid' => 'nullable|string']);

        $q = $this->base()->when(\App\Support\TenantRelationScope::adminMyList(), fn ($q) => $q->visibleTo(null, true));
        if ($request->filled('tenantid')) {
            $q->where('tr_dailychecklist.tenantid', $request->tenantid);
        }
        if ($request->filled('year')) {
            $q->whereBetween('tr_dailychecklist.checklist_date', [$request->year . '-01-01', $request->year . '-12-31']);
        }
        if ($request->filled('siteid')) {
            $q->where('mstenant.siteid', trim((string) $request->siteid));
        }
        if ($request->filled('floorid')) {
            $q->where('tr_dailychecklist.floorid', (int) $request->floorid);
        }
        if ($request->filled('search')) {
            $term = '%' . trim($request->search) . '%';
            $q->where(fn ($w) => $w->where('tr_dailychecklist.subject', 'like', $term)->orWhere('tr_dailychecklist.pic', 'like', $term)
                ->orWhere('tr_dailychecklist.description', 'like', $term)->orWhere('tr_dailychecklist.remarks', 'like', $term)
                ->orWhere('mstenant.storename', 'like', $term)->orWhere('tr_dailychecklist.created_user', 'like', $term));
        }

        // the cards count every status under the same filters
        $counts = (clone $q)->select('tr_dailychecklist.status')->selectRaw('count(*) n')->groupBy('tr_dailychecklist.status')->pluck('n', 'status');
        $counts = ['ALL' => (int) $counts->sum()]
            + collect(TsDailyChecklist::STATUSES)->mapWithKeys(fn ($label, $key) => [$key => (int) ($counts[$key] ?? 0)])->all();

        if ($request->filled('status') && $request->status !== 'ALL') {
            $q->where('tr_dailychecklist.status', $request->status);
        }

        $total   = (clone $q)->count();
        $all     = (int) $request->input('per_page') === -1; // "All"
        $perPage = $all ? 1000000 : min(max((int) $request->input('per_page', 10), 10), 100);
        $page    = $all ? 1 : max((int) $request->input('page', 1), 1);

        $sortable = [
            'date' => 'tr_dailychecklist.checklist_date', 'subject' => 'tr_dailychecklist.subject', 'tenant' => 'mstenant.storename',
            'floor' => 'msfloor.order', 'pic' => 'tr_dailychecklist.pic', 'status' => 'tr_dailychecklist.status', 'created_by' => 'tr_dailychecklist.created_user',
        ];
        if (isset($sortable[$request->sort])) {
            $q->orderBy($sortable[$request->sort], $request->dir === 'asc' ? 'asc' : 'desc');
        } else {
            $q->orderByDesc('tr_dailychecklist.checklist_date');
        }

        $rows = $this->withNames($q)->orderByDesc('tr_dailychecklist.id')->forPage($page, $perPage)->get();
        $names = $this->userNames($rows);

        return response()->json([
            'data'   => $rows->map(fn ($r) => $this->shape($r, $names))->values(),
            'counts' => $counts,
            'total'  => $total,
        ]);
    }

    private function find(string $eid): TsDailyChecklist
    {
        return $this->withNames($this->base())->where('tr_dailychecklist.id', Hashids::decode($eid)[0] ?? 0)->firstOrFail();
    }

    private function detail(int $id): array
    {
        $row = $this->withNames($this->base())->where('tr_dailychecklist.id', $id)->firstOrFail();

        $activities = DB::connection('mysql5')->table('tr_dailychecklist_activity')
            ->where('checklistid', $id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => [
                'type'  => $a->activitytype,
                'from'  => $a->status_from ? (TsDailyChecklist::STATUSES[$a->status_from] ?? $a->status_from) : null,
                'to'    => TsDailyChecklist::STATUSES[$a->status] ?? $a->status,
                'status' => $a->status,
                'note'  => (string) $a->note,
                'user'  => $a->created_name ?: $a->created_user,
                'time'  => substr((string) $a->created_datetime, 0, 16),
            ])->values();

        return $this->shape($row, $this->userNames(collect([$row]))) + ['activities' => $activities, 'attachments' => $this->attachments($row)];
    }

    // ---- attachments (msattachment, doctype DCL; images or video, max 5 MB: TenantAttachmentRules) ----

    /** msattachment.refnbr (13 characters): the checklist has no document number of its own. */
    private function refNbr(int $id): string
    {
        return self::DOCTYPE . str_pad((string) $id, 10, '0', STR_PAD_LEFT);
    }

    private function attachments(TsDailyChecklist $row)
    {
        $files = DB::connection('mysql5')->table('msattachment')
            ->where('doctype', self::DOCTYPE)->where('refnbr', $this->refNbr($row->id))->where('status', 'A')
            ->orderBy('id')->get(['id', 'name', 'fileextension', 'created_user', 'created_datetime']);
        $names = User::query()->whereIn('username', $files->pluck('created_user')->filter()->unique()->values())->pluck('name', 'username');
        $me = (string) Auth::user()->username;

        return $files->map(fn ($f) => [
            'eid'        => Hashids::encode($f->id),
            'name'       => $f->name . '.' . $f->fileextension,
            'is_image'   => in_array(strtolower($f->fileextension), ['jpg', 'jpeg', 'png'], true),
            'url'        => route('tenantsupport.dailychecklist.attachment', Hashids::encode($f->id)),
            'user'       => $names[$f->created_user] ?? $f->created_user,
            'time'       => substr((string) $f->created_datetime, 0, 16),
            // whoever uploaded a file may remove it
            'can_delete' => $row->status !== 'X' && strcasecmp((string) $f->created_user, $me) === 0,
        ])->values();
    }

    /** att-wps/<site>/DCL/<year>/<refnbr>/<random>.<ext> */
    public function upload(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $request->validate(['file' => 'required|file']);
        $row = $this->find($eid);
        abort_if($row->status === 'X', 409, 'Daily checklist ini sudah dibatalkan.');

        $file = $request->file('file');
        if ($error = $this->tenantUploadError($file)) {
            return response()->json(['message' => $file->getClientOriginalName() . ': ' . $error], 422);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $site = explode(',', (string) $row->siteids)[0] ?: 'GEN';
        $period = substr((string) $row->checklist_date, 0, 4);
        $refnbr = $this->refNbr($row->id);
        $stored = Str::random(32) . '.' . $ext;

        try {
            $this->gcsClient()->bucket(config('filesystems.disks.gcs.bucket'))
                ->upload(fopen($file->getRealPath(), 'r'), ['name' => $this->tenantObjectPath($site, self::DOCTYPE, $period, $refnbr, $stored)]);
        } catch (\Throwable $e) {
            Log::warning('Daily checklist upload failed: ' . $e->getMessage());

            return response()->json(['message' => 'File gagal diunggah, coba lagi.'], 500);
        }

        $user = Auth::user()->username;
        DB::connection('mysql5')->table('msattachment')->insert([
            'refnbr' => $refnbr, 'doctype' => self::DOCTYPE, 'siteid' => $site, 'period' => $period,
            'name' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 255), 'filename' => $stored, 'fileextension' => $ext, 'status' => 'A',
            'created_user' => $user, 'created_datetime' => now(), 'lastupdate_user' => $user, 'lastupdate_datetime' => now(),
        ]);

        return response()->json(['attachments' => $this->attachments($row)]);
    }

    /** The stored file and its checklist, only when the user may see that checklist. */
    private function findAttachment(string $aeid): array
    {
        $file = DB::connection('mysql5')->table('msattachment')
            ->where('id', Hashids::decode($aeid)[0] ?? 0)->where('doctype', self::DOCTYPE)->where('status', 'A')->first();
        abort_unless($file, 404);
        $row = $this->base()->where('tr_dailychecklist.id', (int) substr($file->refnbr, strlen(self::DOCTYPE)))->firstOrFail();

        return [$file, $row];
    }

    public function attachment(string $aeid)
    {
        $this->authorizeChecklist();
        [$file] = $this->findAttachment($aeid);

        $url = $this->gcsSignedUrl($this->tenantObjectPath($file->siteid, self::DOCTYPE, $file->period, $file->refnbr, $file->filename), 15);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    public function removeAttachment(string $aeid)
    {
        $this->authorizeChecklist();
        [$file, $row] = $this->findAttachment($aeid);
        abort_if($row->status === 'X', 409, 'Daily checklist ini sudah dibatalkan.');
        abort_unless(strcasecmp((string) $file->created_user, (string) Auth::user()->username) === 0, 403, 'Hanya pengunggah yang dapat menghapus file ini.');

        DB::connection('mysql5')->table('msattachment')->where('id', $file->id)
            ->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);

        return response()->json(['attachments' => $this->attachments($row)]);
    }

    public function show(string $eid)
    {
        $this->authorizeChecklist();

        return response()->json(['data' => $this->detail($this->find($eid)->id)]);
    }

    private function input(Request $request, ?TsDailyChecklist $row = null): array
    {
        $data = $request->validate([
            'date'        => 'required|date_format:Y-m-d',
            'tenantid'    => 'nullable|string|max:20',
            'floorid'     => 'nullable|integer',
            'subject'     => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'remarks'     => 'nullable|string|max:5000',
        ], [], [
            'date' => 'Date', 'tenantid' => 'Tenant Name', 'floorid' => 'Floor',
            'subject' => 'Subject', 'description' => 'Deskripsi', 'remarks' => 'Remarks',
        ]);

        // a tenant or floor already saved on the entry stays valid even if it was retired since
        $tenantId = $data['tenantid'] ?? null;
        $sameTenant = $row && (string) $row->tenantid === (string) $tenantId;
        $tenant = $tenantId && ! $sameTenant ? $this->tenants()->where('tenantid', $tenantId)->first() : null;
        abort_if($tenantId && ! $sameTenant && ! $tenant, 422, 'Tenant tersebut di luar akses Anda.');

        $floorId = $data['floorid'] ?? null;
        abort_if(
            $floorId && (int) $row?->floorid !== (int) $floorId && ! TsFloor::query()->where('id', $floorId)->where('status', 'A')->exists(),
            422,
            'Pilih Floor yang tersedia.'
        );

        $columns = [
            'checklist_date' => $data['date'],
            'tenantid'       => $tenantId,
            'floorid'        => $floorId,
            'subject'        => $data['subject'],
            'description'    => $data['description'] ?? null,
            'remarks'        => $data['remarks'] ?? null,
        ];

        // the sites that see the entry follow the tenant; without one, the creator's sites
        if (! $sameTenant) {
            $columns['siteids'] = $tenant ? $tenant->siteid : (implode(',', $this->ownSiteIds()) ?: null);
        }

        return $columns;
    }

    private function log(int $id, string $type, ?string $from, string $to, ?string $note = null): void
    {
        DB::connection('mysql5')->table('tr_dailychecklist_activity')->insert([
            'checklistid'      => $id,
            'activitytype'     => $type,
            'status_from'      => $from,
            'status'           => $to,
            'note'             => trim((string) $note) ?: null,
            'created_user'     => Auth::user()->username,
            'created_name'     => Auth::user()->name,
            'created_datetime' => now(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeChecklist();
        $status = $request->validate(['status' => 'required|in:' . implode(',', TsDailyChecklist::WORKING)], [], ['status' => 'Status'])['status'];
        $columns = $this->input($request);

        $id = DB::connection('mysql5')->transaction(function () use ($columns, $status) {
            $row = TsDailyChecklist::create($columns + [
                // PIC Checklist is whoever creates the entry; editing keeps it
                'pic'              => mb_substr(Auth::user()->name ?: Auth::user()->username, 0, 100),
                'status'           => $status,
                'created_user'     => Auth::user()->username,
                'created_datetime' => now(),
            ]);
            $this->log($row->id, 'Created', null, $status);

            return $row->id;
        });

        return response()->json(['message' => 'Daily checklist disimpan', 'data' => $this->detail($id)]);
    }

    /**
     * Runs a change on a locked row, so two people cannot move the same entry at once.
     * $change returns the columns to save after its own checks and writes the log.
     */
    private function change(string $eid, bool $creatorOnly, \Closure $change): int
    {
        $id = $this->find($eid)->id;

        DB::connection('mysql5')->transaction(function () use ($id, $creatorOnly, $change) {
            $row = TsDailyChecklist::query()->lockForUpdate()->findOrFail($id);
            abort_if($creatorOnly && ! $this->isCreator($row), 403, 'Hanya pembuat yang dapat mengubah atau membatalkannya.');
            abort_if($row->status === 'X', 409, 'Daily checklist ini sudah dibatalkan.');

            $row->update($change($row) + [
                'lastupdate_user'     => Auth::user()->username,
                'lastupdate_datetime' => now(),
            ]);
        });

        return $id;
    }

    public function update(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $columns = $this->input($request, $this->find($eid));

        $id = $this->change($eid, true, function (TsDailyChecklist $row) use ($columns) {
            $this->log($row->id, 'Edited', null, $row->status);

            return $columns;
        });

        return response()->json(['message' => 'Daily checklist diperbarui', 'data' => $this->detail($id)]);
    }

    public function updateStatus(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $in = $request->validate([
            'status' => 'required|in:' . implode(',', TsDailyChecklist::WORKING),
            'note'   => 'nullable|string|max:1000',
        ]);

        $id = $this->change($eid, false, function (TsDailyChecklist $row) use ($in) {
            abort_if($row->status === $in['status'], 409, 'Status sudah ' . TsDailyChecklist::STATUSES[$in['status']] . '.');
            $this->log($row->id, 'Status', $row->status, $in['status'], $in['note'] ?? null);

            return ['status' => $in['status']];
        });

        return response()->json(['message' => 'Status diperbarui', 'data' => $this->detail($id)]);
    }

    public function cancel(Request $request, string $eid)
    {
        $this->authorizeChecklist();
        $in = $request->validate(['note' => 'nullable|string|max:1000']);

        $id = $this->change($eid, true, function (TsDailyChecklist $row) use ($in) {
            abort_unless(in_array($row->status, ['O', 'P'], true), 409, 'Hanya yang Open atau In Progress yang dapat dibatalkan.');
            $this->log($row->id, 'Cancel', $row->status, 'X', $in['note'] ?? null);

            return ['status' => 'X'];
        });

        return response()->json(['message' => 'Daily checklist dibatalkan', 'data' => $this->detail($id)]);
    }
}
