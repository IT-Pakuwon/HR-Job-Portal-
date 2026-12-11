<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TsCategoryController extends Controller
{
    public function json()
    {
        $categories = TsCategory::select(['id', 'categoryid', 'name', 'type', 'status'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $categories]);
    }

    public function options()
    {
        $categories = TsCategory::where('status', 'A')
            ->orderBy('name')
            ->get(['id', 'categoryid', 'name', 'type']);

        return response()->json(['data' => $categories]);
    }

    public function types()
    {
        $types = TsCategory::whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return response()->json(['data' => $types]);
    }

    /**
     * categoryid is the readable code of a category (like ms_category.categoryid in IAM), unique within its Type.
     * Other tables keep pointing at mscategory.id; this code is what people see and type.
     */
    private function rules(Request $request, ?int $ignoreId = null): array
    {
        $type = trim((string) $request->input('type'));

        return [
            'categoryid' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/',
                Rule::unique('mysql5.mscategory', 'categoryid')
                    ->where(fn ($q) => $type === '' ? $q->whereNull('type')->orWhere('type', '') : $q->where('type', $type))
                    ->ignore($ignoreId)],
            'name' => 'required|string|max:100',
            'type' => 'nullable|string|max:50',
        ];
    }

    private function messages(): array
    {
        return [
            'categoryid.regex'  => 'Category ID may only contain lower-case letters, numbers, _ and -.',
            'categoryid.unique' => 'This Category ID is already used in this Type.',
        ];
    }

    public function store(Request $request)
    {
        $request->merge(['categoryid' => strtolower(trim((string) $request->input('categoryid')))]);
        $data = $request->validate($this->rules($request), $this->messages());

        $user = Auth::user()->username ?? 'system';

        $category = TsCategory::create([
            'categoryid'          => $data['categoryid'],
            'name'                => $data['name'],
            'type'                => $data['type'] ?? null,
            'status'              => 'A',
            'created_user'        => $user,
            'created_datetime'    => now(),
            'lastupdate_user'     => $user,
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true, 'category' => $category]);
    }

    public function edit($id)
    {
        $category = TsCategory::findOrFail($id);

        return response()->json([
            'id'         => $category->id,
            'categoryid' => $category->categoryid,
            'name'       => $category->name,
            'type'       => $category->type,
            'status'     => $category->status,
        ]);
    }

    public function update(Request $request, $id)
    {
        $category = TsCategory::findOrFail($id);

        $request->merge(['categoryid' => strtolower(trim((string) $request->input('categoryid')))]);
        $data = $request->validate($this->rules($request, (int) $category->id), $this->messages());

        $category->update([
            'categoryid'          => $data['categoryid'],
            'name'                => $data['name'],
            'type'                => $data['type'] ?? null,
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function toggleStatus($id)
    {
        $category = TsCategory::findOrFail($id);

        $category->update([
            'status'              => request('status') === 'A' ? 'A' : 'X',
            'lastupdate_user'     => Auth::user()->username ?? 'system',
            'lastupdate_datetime' => now(),
        ]);

        return response()->json(['message' => 'Status updated']);
    }
}
