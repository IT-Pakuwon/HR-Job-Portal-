<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantCorrespondent;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Extra contacts of a tenant (besides the PIC), managed from the tenant list. */
class TsTenantCorrespondentController extends Controller
{
    public function index($id)
    {
        $correspondents = $this->tenant($id)->correspondents()
            ->with('type:id,name')
            ->orderBy('categoryid')
            ->orderBy('name')
            ->get(['id', 'tenantid', 'categoryid', 'name', 'phone', 'email']);

        $types = TsCategory::where('type', TsTenantCorrespondent::TYPE_CATEGORY)
            ->where('status', 'A')
            ->orderBy('id')
            ->get(['id', 'name']);

        return response()->json(['data' => $correspondents, 'types' => $types]);
    }

    public function store(Request $request, $id)
    {
        $tenant = $this->tenant($id);
        $data = $this->validated($request);
        $user = Auth::user()->username ?? 'system';

        $tenant->correspondents()->create($data + [
            'status'              => 'A',
            'created_user'        => $user,
            'created_datetime'    => now(),
            'lastupdate_user'     => $user,
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function update(Request $request, $id, $correspondentId)
    {
        $correspondent = $this->tenant($id)->correspondents()->findOrFail($correspondentId);

        $correspondent->update($this->validated($request, (int) $correspondent->categoryid) + [
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function destroy($id, $correspondentId)
    {
        $correspondent = $this->tenant($id)->correspondents()->findOrFail($correspondentId);

        $correspondent->update([
            'status'              => 'X',
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    private function tenant($id): TsTenant
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return $tenant;
    }

    /** $currentType stays valid even if its category was deactivated since. */
    private function validated(Request $request, ?int $currentType = null): array
    {
        $activeType = Rule::exists('mysql5.mscategory', 'id')->where(function ($query) use ($currentType) {
            $query->where('type', TsTenantCorrespondent::TYPE_CATEGORY)
                ->where(fn ($q) => $q->where('status', 'A')->orWhere('id', $currentType));
        });

        return $request->validate([
            'categoryid' => ['required', 'integer', $activeType],
            'name'       => 'nullable|string|max:100',
            'phone'      => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'email'      => 'required|email|max:150',
        ], [], ['categoryid' => 'type']);
    }
}
