<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\UploadsToGcs;
use App\Models\Tenancy\TsTenant;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Lease cycle of a tenant (Data Sewa, Data Memo Leasing, Jadwal Proyek Fit Out + PIC FO) in mstenantlease and the Fit Out documents in
 * mstenantdocument. Both point to mstenant.tenantid (the tenant code). The current cycle is the row with is_current = 1.
 * The lease fields are saved together with the tenant form (see saveLease); documents are uploaded one by one once the tenant exists.
 */
class TsTenantLeaseController extends Controller
{
    use UploadsToGcs;

    private const DOC_TYPE_CATEGORY = 'tenant_document';
    private const DOC_EXT = ['jpeg', 'jpg', 'png', 'pdf'];
    private const DOC_MAX_KB = 5120;
    private const LEASE_FIELDS = ['lease_start', 'lease_end', 'lease_months', 'negotiation_note', 'memo_no', 'memo_date', 'handover_date', 'project_start', 'project_weeks', 'project_end', 'pic_fo'];

    private static function db()
    {
        return DB::connection('mysql5');
    }

    /** Project duration choices in weeks (mscategory type project_duration; the number in the name). */
    public static function durations(): array
    {
        return self::db()->table('mscategory')->where('type', 'project_duration')->where('status', 'A')->pluck('name')
            ->map(fn ($n) => (int) $n)->filter(fn ($w) => $w > 0)->unique()->sort()->values()->all();
    }

    public static function rules(): array
    {
        return [
            'lease_start'   => 'nullable|date_format:Y-m-d',
            'lease_end'     => 'nullable|date_format:Y-m-d|after_or_equal:lease_start',
            'lease_months'  => 'nullable|integer|min:1|max:600',
            'negotiation_note' => 'nullable|string|max:500',
            'memo_no'       => 'nullable|string|max:60',
            'memo_date'     => 'nullable|date_format:Y-m-d',
            'handover_date' => 'nullable|date_format:Y-m-d',
            'project_start' => 'nullable|date_format:Y-m-d',
            'project_weeks' => ['nullable', 'integer', Rule::in(self::durations())],
            'project_end'   => 'nullable|date_format:Y-m-d|after_or_equal:project_start',
            'pic_fo'        => 'nullable|string|max:50',
        ];
    }

    /** Tenancy users of type FITOUT (Master User) of the mall: [['username' => , 'name' => ], ...]. */
    private static function foStaff(?string $siteId): array
    {
        $siteId = trim((string) $siteId);
        if ($siteId === '') return [];

        return self::db()->table('user')->where('usertype', 'FITOUT')->where('status', 'A')->where('siteid', $siteId)
            ->orderBy('name')->get(['username', 'name'])->map(fn ($u) => ['username' => $u->username, 'name' => $u->name])->all();
    }

    /** Called by the tenant store / update: writes the lease fields of the form to the current cycle (nothing when the form has none). */
    public static function saveLease(TsTenant $tenant, Request $request): void
    {
        if (! $tenant->tenantid || ! $request->hasAny(self::LEASE_FIELDS)) return;

        $row = [];
        foreach (self::LEASE_FIELDS as $f) {
            $v = $request->input($f);
            $row[$f] = ($v === null || trim((string) $v) === '') ? null : trim((string) $v);
        }
        if ($row['pic_fo'] && ! collect(self::foStaff($tenant->siteid))->contains('username', $row['pic_fo'])) {
            $current = self::db()->table('mstenantlease')->where('tenantid', $tenant->tenantid)->where('is_current', 1)->where('status', 'A')->value('pic_fo');
            if ($current !== $row['pic_fo']) {
                throw ValidationException::withMessages(['pic_fo' => 'PIC FO must be a Fit Out user (type FITOUT) of this mall.']);
            }
        }

        $user = Auth::user()->username ?? 'system';
        $q = self::db()->table('mstenantlease')->where('tenantid', $tenant->tenantid)->where('is_current', 1)->where('status', 'A');
        if ($q->exists()) {
            $q->update($row + ['lastupdate_user' => $user, 'lastupdate_datetime' => now()]);
        } elseif (array_filter($row, fn ($v) => $v !== null)) {
            self::db()->table('mstenantlease')->insert($row + ['tenantid' => $tenant->tenantid, 'is_current' => 1, 'status' => 'A', 'created_user' => $user, 'created_datetime' => now()]);
        }
    }

    private function tenant($id): TsTenant
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);
        abort_unless($tenant->tenantid, 422, 'This tenant has no tenant code yet.');

        return $tenant;
    }

    private function currentLease(TsTenant $tenant)
    {
        return self::db()->table('mstenantlease')->where('tenantid', $tenant->tenantid)->where('is_current', 1)->where('status', 'A')->first();
    }

    private function docs(TsTenant $tenant): array
    {
        return self::db()->table('mstenantdocument')->where('tenantid', $tenant->tenantid)->where('status', 'A')->orderBy('id')->get()->map(fn ($d) => [
            'eid' => Hashids::encode($d->id), 'doctype' => $d->doctype, 'name' => $d->filename, 'ext' => $d->fileext, 'size' => (int) $d->filesize,
            'url' => route('tenancy.master.tenants.documents.file', [$tenant->id, Hashids::encode($d->id)]),
        ])->all();
    }

    public function show($id)
    {
        $tenant = $this->tenant($id);
        $lease = $this->currentLease($tenant);

        return response()->json([
            'lease'    => $lease ? collect($lease)->only(self::LEASE_FIELDS)->all() : null,
            'docTypes' => self::db()->table('mscategory')->where('type', self::DOC_TYPE_CATEGORY)->where('status', 'A')->orderBy('id')->pluck('name'),
            'docs'     => $this->docs($tenant),
            'foStaff'  => self::foStaff($tenant->siteid),
        ]);
    }

    private function folder(TsTenant $tenant): string
    {
        $mall = DB::connection('pgsql')->table('ms_site')->whereRaw('trim(tenancy_site_id) = ?', [trim((string) $tenant->siteid)])->value('site_name');
        $clean = fn ($s) => trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 _-]+/', ' ', (string) $s))) ?: 'UNNAMED';

        return 'att-fitoutme/tenant/' . $clean($mall) . '/' . $clean($tenant->tenantid . ' ' . $tenant->storename);
    }

    public function upload(Request $request, $id)
    {
        $tenant = $this->tenant($id);
        $types = self::db()->table('mscategory')->where('type', self::DOC_TYPE_CATEGORY)->where('status', 'A')->pluck('categoryid', 'name');
        $request->validate([
            'doctype' => ['required', 'string', \Illuminate\Validation\Rule::in($types->keys()->all())],
            'file'    => ['required', 'file', 'max:' . self::DOC_MAX_KB],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::DOC_EXT, true)) {
            throw ValidationException::withMessages(['file' => 'Only .jpg, .jpeg, .png and .pdf files are allowed.']);
        }

        $size = $file->getSize();
        $path = $this->gcsUpload($file, $this->folder($tenant));
        self::db()->table('mstenantdocument')->insert([
            'tenantid' => $tenant->tenantid, 'leaseid' => $this->currentLease($tenant)->id ?? null,
            'doctype' => $request->doctype, 'doctype_categoryid' => $types[$request->doctype] ?? null,
            'filepath' => $path, 'filename' => $file->getClientOriginalName(), 'fileext' => $ext, 'filesize' => $size,
            'status' => 'A', 'created_user' => Auth::user()->username, 'created_datetime' => now(),
        ]);

        \App\Support\TenantHistory::record($tenant->id, 'DOCUMENT', [['field' => 'Document: ' . $request->doctype, 'from' => null, 'to' => $file->getClientOriginalName()]]);

        return response()->json(['docs' => $this->docs($tenant)]);
    }

    private function docRow(TsTenant $tenant, string $eid)
    {
        $docId = Hashids::decode($eid)[0] ?? null;
        $doc = $docId ? self::db()->table('mstenantdocument')->where('id', $docId)->where('tenantid', $tenant->tenantid)->where('status', 'A')->first() : null;
        abort_unless($doc, 404);

        return $doc;
    }

    public function destroyDoc($id, string $eid)
    {
        $tenant = $this->tenant($id);
        $doc = $this->docRow($tenant, $eid);
        self::db()->table('mstenantdocument')->where('id', $doc->id)->update(['status' => 'X', 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
        $this->gcsDelete($doc->filepath);
        \App\Support\TenantHistory::record($tenant->id, 'DOCUMENT', [['field' => 'Document: ' . $doc->doctype, 'from' => $doc->filename, 'to' => null]]);

        return response()->json(['docs' => $this->docs($tenant)]);
    }

    /** Streams a document (the bucket is private). */
    public function file($id, string $eid)
    {
        $tenant = $this->tenant($id);
        $doc = $this->docRow($tenant, $eid);
        $bytes = $this->gcsDownload($doc->filepath);
        abort_unless($bytes !== null, 404);

        $inline = in_array($doc->fileext, ['jpeg', 'jpg', 'png', 'pdf'], true);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';

        return response($bytes, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . addslashes($doc->filename) . '"',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }
}
