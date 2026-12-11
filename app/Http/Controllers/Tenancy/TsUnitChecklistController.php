<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tenancy Support > Master Data > Unit Checklist: which checklist items apply to which Type Unit.
 * Items + matrix live in db_opsys (pgsql7): ms_unit_checklist_item, ms_unit_checklist_type (item x unittype_categoryid).
 * Type Units come from dbtenancy (mysql5) mscategory type master_unit.
 */
class TsUnitChecklistController extends Controller
{
    private function authorizeChecklist(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canScreen('TSUNITCHECKLIST'), 403);
    }

    private function db()
    {
        return DB::connection('pgsql7');
    }

    public function data()
    {
        $this->authorizeChecklist();

        $types = DB::connection('mysql5')->table('mscategory')->where('type', 'master_unit')->where('status', 'A')->orderBy('id')
            ->get(['categoryid', 'name'])->map(fn ($t) => ['id' => trim($t->categoryid), 'name' => $t->name])->values();

        $links = $this->db()->table('ms_unit_checklist_type')->get(['item_id', 'unittype_categoryid'])->groupBy('item_id');
        $items = $this->db()->table('ms_unit_checklist_item')->where('status', 'A')->orderBy('sort_no')->orderBy('id')->get()
            ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'types' => ($links[$i->id] ?? collect())->pluck('unittype_categoryid')->values()]);

        return response()->json(['types' => $types, 'items' => $items]);
    }

    public function save(Request $request)
    {
        $this->authorizeChecklist();
        $data = $request->validate([
            'items'         => ['present', 'array', 'max:200'],
            'items.*.id'    => ['nullable', 'integer'],
            'items.*.name'  => ['required', 'string', 'max:100'],
            'items.*.types' => ['nullable', 'array'],
            'items.*.types.*' => ['string', 'max:100'],
        ]);

        $typeIds = DB::connection('mysql5')->table('mscategory')->where('type', 'master_unit')->where('status', 'A')->pluck('categoryid')->map(fn ($c) => trim($c))->all();
        $names = [];
        foreach ($data['items'] as $i => $row) {
            $key = mb_strtoupper(trim($row['name']));
            if (isset($names[$key])) {
                throw ValidationException::withMessages(["items.$i.name" => 'Item "' . trim($row['name']) . '" is listed twice.']);
            }
            $names[$key] = true;
        }

        $user = Auth::user()->username ?? 'system';
        $now = now();
        $this->db()->transaction(function () use ($data, $typeIds, $user, $now) {
            $keep = [];
            foreach (array_values($data['items']) as $sort => $row) {
                $name = trim($row['name']);
                $exists = ! empty($row['id']) && $this->db()->table('ms_unit_checklist_item')->where('id', $row['id'])->where('status', 'A')->exists();
                if ($exists) {
                    $id = (int) $row['id'];
                    $this->db()->table('ms_unit_checklist_item')->where('id', $id)->update(['name' => $name, 'sort_no' => $sort + 1, 'updated_by' => $user, 'updated_at' => $now]);
                } else {
                    $id = $this->db()->table('ms_unit_checklist_item')->insertGetId(['name' => $name, 'sort_no' => $sort + 1, 'status' => 'A', 'created_by' => $user, 'created_at' => $now]);
                }
                $keep[] = $id;

                $this->db()->table('ms_unit_checklist_type')->where('item_id', $id)->delete();
                $types = array_values(array_intersect(array_unique($row['types'] ?? []), $typeIds));
                if ($types) {
                    $this->db()->table('ms_unit_checklist_type')->insert(array_map(fn ($t) => ['item_id' => $id, 'unittype_categoryid' => $t, 'created_by' => $user, 'created_at' => $now], $types));
                }
            }
            // items removed from the screen are switched off (kept for history), their links dropped
            $gone = $this->db()->table('ms_unit_checklist_item')->where('status', 'A')->whereNotIn('id', $keep)->pluck('id')->all();
            if ($gone) {
                $this->db()->table('ms_unit_checklist_type')->whereIn('item_id', $gone)->delete();
                $this->db()->table('ms_unit_checklist_item')->whereIn('id', $gone)->update(['status' => 'X', 'updated_by' => $user, 'updated_at' => $now]);
            }
        });

        return $this->data();
    }
}
