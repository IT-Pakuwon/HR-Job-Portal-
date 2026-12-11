<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TsSiteController extends Controller
{
    public function options()
    {
        $sites = TsSite::where('status', 'A')
            ->orderBy('sitename')
            ->get(['id', 'siteid', 'sitename']);

        return response()->json(['data' => $sites]);
    }

    public function siteTypes()
    {
        $types = TsSite::where('status', 'A')
            ->whereNotNull('sitetype')
            ->distinct()
            ->orderBy('sitetype')
            ->pluck('sitetype');

        return response()->json(['data' => $types]);
    }

    public function json()
    {
        $sites = TsSite::with('company:id,companyname')
            ->select(['id', 'siteid', 'sitename', 'sitetype', 'companyid', 'cpny_id', 'status'])
            ->orderByDesc('id')
            ->get();

        // the company code is the copy on mssite itself (kept in sync from the Purchasing site master)
        $names = $this->iamCompanyNames();
        $sites->each(fn ($site) => $site->setAttribute('cpny_name', $site->cpny_id ? ($names[$site->cpny_id] ?? $site->cpny_id) : null));

        return response()->json(['data' => $sites]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'siteid'          => 'required|string|max:5|unique:mysql5.mssite,siteid',
            'sitename'        => 'required|string|max:255',
            'sitetype'        => 'nullable|string|max:50',
            'ms_site_id'      => 'required|integer|exists:pgsql.ms_site,id',
            'sitecompanyname' => 'nullable|string|max:100',
            'siteaddress'     => 'nullable|string',
            'sitephone'       => 'nullable|string|max:100',
            'sitefax'         => 'nullable|string|max:100',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();

            $site = TsSite::create([
                'siteid'              => $request->siteid,
                'sitename'            => $request->sitename,
                'sitetype'            => $request->sitetype,
                'companyid'           => $this->legacyCompanyId($this->cpnyOfSite((int) $request->ms_site_id), null),
                'cpny_id'             => trim($this->cpnyOfSite((int) $request->ms_site_id)),
                'sitecompanyname'     => $request->sitecompanyname ?: ($this->iamCompanyNames()[$this->cpnyOfSite((int) $request->ms_site_id)] ?? null),
                'siteaddress'         => $request->siteaddress,
                'sitephone'           => $request->sitephone,
                'sitefax'             => $request->sitefax,
                'status'              => 'A',
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => now(),
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ]);

            $this->linkPurchasingSite($site->siteid, (int) $request->ms_site_id);

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true, 'site' => $site]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal menyimpan site',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function edit($id)
    {
        $site = TsSite::findOrFail($id);

        return response()->json([
            'id'              => $site->id,
            'siteid'          => $site->siteid,
            'sitename'        => $site->sitename,
            'sitetype'        => $site->sitetype,
            'companyid'       => $site->companyid,
            'ms_site_id'      => $this->linkedSites()[$site->siteid]->id ?? null,
            'sitecompanyname' => $site->sitecompanyname,
            'siteaddress'     => $site->siteaddress,
            'sitephone'       => $site->sitephone,
            'sitefax'         => $site->sitefax,
            'status'          => $site->status,
        ]);
    }

    public function update(Request $request, $id)
    {
        $site = TsSite::findOrFail($id);

        $request->validate([
            'siteid'          => 'required|string|max:5|unique:mysql5.mssite,siteid,' . $site->id,
            'sitename'        => 'required|string|max:255',
            'sitetype'        => 'nullable|string|max:50',
            'ms_site_id'      => 'required|integer|exists:pgsql.ms_site,id',
            'sitecompanyname' => 'nullable|string|max:100',
            'siteaddress'     => 'nullable|string',
            'sitephone'       => 'nullable|string|max:100',
            'sitefax'         => 'nullable|string|max:100',
        ]);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();

            $site->update([
                'siteid'              => $request->siteid,
                'sitename'            => $request->sitename,
                'sitetype'            => $request->sitetype,
                'companyid'           => $this->legacyCompanyId($this->cpnyOfSite((int) $request->ms_site_id), $site->companyid),
                'cpny_id'             => trim($this->cpnyOfSite((int) $request->ms_site_id)),
                'sitecompanyname'     => $request->sitecompanyname ?: ($this->iamCompanyNames()[$this->cpnyOfSite((int) $request->ms_site_id)] ?? null),
                'siteaddress'         => $request->siteaddress,
                'sitephone'           => $request->sitephone,
                'sitefax'             => $request->sitefax,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ]);

            $this->linkPurchasingSite($site->siteid, (int) $request->ms_site_id);

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update site',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /** Active mall sites of the Purchasing site master (ms_site, ticked Fit Out) for the Site form's "Site" dropdown; offices and hotels are not tenancy sites. A site that is already linked stays listed. */
    public function purchasingSites()
    {
        return response()->json(['data' => DB::connection('pgsql')->table('ms_site')->where('status', 'A')
            ->where(fn ($q) => $q->where('site_fitout', true)->orWhereNotNull('tenancy_site_id'))
            ->orderBy('cpny_id')->orderBy('siteid')->get(['id', 'cpny_id', 'siteid', 'site_name'])]);
    }

    /** tenancy site id => the ms_site row linked to it (ms_site.tenancy_site_id). */
    private function linkedSites(): array
    {
        return DB::connection('pgsql')->table('ms_site')->whereNotNull('tenancy_site_id')->where('status', 'A')->get(['id', 'cpny_id', 'tenancy_site_id'])->keyBy('tenancy_site_id')->all();
    }

    private function cpnyOfSite(int $msSiteId): string
    {
        return (string) DB::connection('pgsql')->table('ms_site')->where('id', $msSiteId)->value('cpny_id');
    }

    private function iamCompanyNames(): array
    {
        return DB::connection('pgsql2')->table('ms_company')->pluck('cpny_name', 'cpny_id')->all();
    }

    /**
     * mssite.companyid is still required and read by older screens and documents, so it keeps pointing at the tenancy company
     * whose name matches the chosen company; otherwise the site's current one (or the first company on a new site).
     */
    private function legacyCompanyId(string $cpny, ?int $current): int
    {
        $name = strtoupper(trim($this->iamCompanyNames()[$cpny] ?? ''));
        $legacy = DB::connection('mysql5')->table('mscompany')->whereRaw('UPPER(TRIM(companyname)) = ?', [$name])->value('id');

        return (int) ($legacy ?: $current ?: DB::connection('mysql5')->table('mscompany')->orderBy('id')->value('id'));
    }

    /** Points the chosen ms_site at this tenancy site; whichever site had it before loses the link. */
    private function linkPurchasingSite(string $tenancySite, int $msSiteId): void
    {
        $db = DB::connection('pgsql');
        $by = Auth::user()->username ?? 'system';

        $db->table('ms_site')->where('tenancy_site_id', $tenancySite)->where('id', '<>', $msSiteId)->update(['tenancy_site_id' => null, 'updated_by' => $by, 'updated_at' => now()]);
        $db->table('ms_site')->where('id', $msSiteId)->update(['tenancy_site_id' => $tenancySite, 'updated_by' => $by, 'updated_at' => now()]);
    }
    public function toggleStatus($id)
    {
        $site = TsSite::findOrFail($id);
        $newStatus = request('status'); // A / X

        $site->update([
            'status'              => $newStatus,
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Status updated']);
    }
}
