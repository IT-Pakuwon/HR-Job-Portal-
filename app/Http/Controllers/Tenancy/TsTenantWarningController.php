<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsTenant;
use App\Support\TenantHistory;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Tenant warning + allowed documents.
 * Warnings: ACCESSTR, ACCESSFINTS, ACCESSFITOUTADMIN, ACCESSFITOUT, admin.
 * Allowed documents are split by who handles them: SIK / SIA / SIMKB by Finance (ACCESSFINTS),
 * SIKFO / SIMKBFO by ACCESSFITOUTADMIN and ACCESSFITOUT. ACCESSTR and admin handle SIK / SIA / SIMKB only.
 * Enforcement (blocking SIK / SIMKB creation) happens in the tenant-facing app, which reads mstenant.
 */
class TsTenantWarningController extends Controller
{
    public static function canWarn(): bool
    {
        $u = Auth::user();

        return (bool) ($u && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSTR') || $u->hasRole('ACCESSFINTS') || $u->hasRole('ACCESSFITOUTADMIN') || $u->hasRole('ACCESSFITOUT')));
    }

    /** SIK / SIA / SIMKB: Finance, Tenant Relation, admin. */
    public static function canDocumentsTr(): bool
    {
        $u = Auth::user();

        return (bool) ($u && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSTR') || $u->hasRole('ACCESSFINTS')));
    }

    /** SIKFO / SIMKBFO (Masuk = allow_simbfo, Keluar = allow_sikbfo; Masuk & Keluar needs both): only the Fit Out roles (Tenant Relation and admin see them read-only). */
    public static function canDocumentsFo(): bool
    {
        $u = Auth::user();

        return (bool) ($u && ($u->hasRole('ACCESSFITOUTADMIN') || $u->hasRole('ACCESSFITOUT')));
    }

    public static function canDocuments(): bool
    {
        return self::canDocumentsTr() || self::canDocumentsFo();
    }

    private function tenantOrFail($id): TsTenant
    {
        abort_unless(self::canWarn(), 403);
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return $tenant;
    }

    private const TR_FIELDS = [
        'allow_sik' => 'SIK', 'allow_sia' => 'SIA',
        'allow_simkb_in' => 'SIMKB Masuk', 'allow_simkb_out' => 'SIMKB Keluar', 'allow_simkb_inout' => 'SIMKB Masuk & Keluar',
    ];

    private const FO_FIELDS = [
        'allow_sikfo' => 'SIK FO', 'allow_simbfo' => 'SIMKB FO (Masuk)', 'allow_sikbfo' => 'SIMKB FO (Keluar)',
    ];

    private const DOC_FIELDS = self::TR_FIELDS + self::FO_FIELDS;

    /** Writes what changed in the allowed documents to the history. A missing log table never stops the real change. */
    private function logDocs(?string $tenantId, object|array $before, array $after, string $source, string $user): void
    {
        $before = (array) $before;
        $parts = [];
        foreach (self::DOC_FIELDS as $f => $label) {
            if (isset($after[$f]) && (int) ($before[$f] ?? 1) !== (int) $after[$f]) {
                $parts[] = $label.': '.((int) $after[$f] ? 'blocked → allowed' : 'allowed → blocked');
            }
        }
        if (! $parts) return;

        try {
            DB::connection('mysql5')->table('trtenantdoclog')->insert([
                'tenantid' => $tenantId, 'source' => $source, 'summary' => implode('; ', $parts),
                'created_user' => $user, 'created_datetime' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function json()
    {
        abort_unless(self::canWarn(), 403);

        $tenants = TsTenant::with([
                'tenantCompany:id,tenantcompanyname',
            ])
            ->where('status', 'A')
            ->select(['id', 'storename', 'tenantcompanyid', 'siteid', 'unitid', 'is_warned', 'warning_reason', 'allow_sik', 'allow_sia', 'allow_simkb_in', 'allow_simkb_out', 'allow_simkb_inout', 'allow_sikfo', 'allow_simbfo', 'allow_sikbfo'])
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->orderByDesc('is_warned')
            ->orderBy('storename')
            ->get();

        TsTenant::primeUnits($tenants);
        foreach ($tenants as $t) {
            $t->setAttribute('unit', $t->unit);
            $t->setAttribute('floor', $t->unitRow()->floorname ?? $t->unitRow()->floorcode ?? null);
        }

        return response()->json(['data' => $tenants]);
    }

    /** One tenant + its warning history, for the Manage modal. */
    public function show($id)
    {
        $t = $this->tenantOrFail($id);
        $t->load(['tenantCompany:id,tenantcompanyname']);
        $unitRow = $t->unitRow();

        $history = DB::connection('mysql5')->table('trtenantwarning')
            ->where('tenantid', $t->tenantid)->orderByDesc('id')->limit(100)->get();
        try {
            $docLog = DB::connection('mysql5')->table('trtenantdoclog')
                ->where('tenantid', $t->tenantid)->orderByDesc('id')->limit(100)->get();
        } catch (\Throwable $e) {
            $docLog = collect();   // table not created yet
        }

        return response()->json([
            'id'             => $t->id,
            'storename'      => $t->storename,
            'company'        => $t->tenantCompany?->tenantcompanyname,
            'place'          => collect([$unitRow ? ($unitRow->floorname ?: $unitRow->floorcode) : null, $t->unit])->filter()->implode(' · '),
            'is_warned'      => (int) $t->is_warned,
            'warning_reason' => $t->warning_reason,
            'allow_sik'      => (int) $t->allow_sik,
            'allow_sia'      => (int) $t->allow_sia,
            'allow_simkb_in'    => (int) $t->allow_simkb_in,
            'allow_simkb_out'   => (int) $t->allow_simkb_out,
            'allow_simkb_inout' => (int) $t->allow_simkb_inout,
            'allow_sikfo'    => (int) $t->allow_sikfo,
            'allow_simbfo'   => (int) $t->allow_simbfo,
            'allow_sikbfo'   => (int) $t->allow_sikbfo,
            'can_documents'  => self::canDocuments(),
            'can_docs_tr'    => self::canDocumentsTr(),
            'can_docs_fo'    => self::canDocumentsFo(),
            'history'        => $history,
            'doc_log'        => $docLog,
        ]);
    }

    public function warn(Request $request, $id)
    {
        $this->tenantOrFail($id);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $user = Auth::user()->username ?? 'system';
        $db = DB::connection('mysql5');
        TenantHistory::beforeChange((int) $id);

        $error = $db->transaction(function () use ($db, $id, $data, $user) {
            $t = $db->table('mstenant')->where('id', $id)->lockForUpdate()->first();
            if ($t->is_warned) return 'This tenant already has an active warning.';

            $now = now();
            $db->table('trtenantwarning')->insert([
                'tenantid' => $t->tenantid, 'reason' => trim($data['reason']), 'status' => 'A',
                'issued_user' => $user, 'issued_datetime' => $now,
            ]);
            $db->table('mstenant')->where('id', $id)->update([
                'is_warned' => 1, 'warning_reason' => trim($data['reason']),
                'lastupdate_user' => $user, 'lastupdate_datetime' => $now,
            ]);

            return null;
        });
        if (! $error) TenantHistory::afterChange((int) $id, 'WARNING');

        return $error ? response()->json(['message' => $error], 422) : response()->json(['success' => true]);
    }

    public function clear(Request $request, $id)
    {
        $this->tenantOrFail($id);
        $data = $request->validate(['clear_reason' => 'required|string|max:500']);
        $user = Auth::user()->username ?? 'system';
        $db = DB::connection('mysql5');
        TenantHistory::beforeChange((int) $id);

        $error = $db->transaction(function () use ($db, $id, $data, $user) {
            $t = $db->table('mstenant')->where('id', $id)->lockForUpdate()->first();
            if (! $t->is_warned) return 'This tenant has no active warning.';

            $now = now();
            $db->table('trtenantwarning')->where('tenantid', $t->tenantid)->where('status', 'A')->update([
                'status' => 'C', 'cleared_user' => $user, 'cleared_datetime' => $now, 'clear_reason' => trim($data['clear_reason']),
            ]);
            // a cleared tenant is back to normal: every document can be created again
            $all = array_fill_keys(array_keys(self::DOC_FIELDS), 1);
            $db->table('mstenant')->where('id', $id)->update([
                'is_warned' => 0, 'warning_reason' => null,
                'lastupdate_user' => $user, 'lastupdate_datetime' => $now,
            ] + $all);
            $this->logDocs($t->tenantid, $t, $all, 'CLEAR', $user);

            return null;
        });
        if (! $error) TenantHistory::afterChange((int) $id, 'WARNING');

        return $error ? response()->json(['message' => $error], 422) : response()->json(['success' => true]);
    }

    public function documents(Request $request, $id)
    {
        abort_unless(self::canDocuments(), 403);
        $tenant = $this->tenantOrFail($id);

        // each person only changes the documents they handle; the rest of the request is ignored
        $fields = array_merge(
            self::canDocumentsTr() ? array_keys(self::TR_FIELDS) : [],
            self::canDocumentsFo() ? array_keys(self::FO_FIELDS) : [],
        );
        $data = $request->validate(array_fill_keys($fields, 'required|boolean'));

        $user = Auth::user()->username ?? 'system';
        TenantHistory::beforeChange((int) $tenant->id);
        $before = $tenant->only($fields);
        $tenant->update(array_map('intval', $data) + [
            'lastupdate_user'     => $user,
            'lastupdate_datetime' => now(),
        ]);
        $this->logDocs($tenant->tenantid, $before, array_map('intval', $data), 'MANUAL', $user);
        TenantHistory::afterChange((int) $tenant->id, 'WARNING');

        return response()->json(['success' => true]);
    }
}
