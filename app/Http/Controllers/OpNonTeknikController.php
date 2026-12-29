<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpNonTeknikController extends Controller
{
    private const CONN = 'pgsql7';

    /**
     * Master definitions for Master Setup. One generic list/add/edit/switch endpoint serves all of them.
     * Field types: text, number, time, bool, select (static options) or select + lookup (rows of another master).
     */
    private function masters(): array
    {
        return [
            'position' => ['label' => 'Position', 'icon' => 'fa-user-tie', 'table' => 'ms_department_position',
                'hint' => 'Positions per department, used in Man Power.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'emp_type', 'label' => 'Type', 'type' => 'select', 'required' => true, 'options' => ['Inhouse', 'Outsource']],
                    ['name' => 'group_name', 'label' => 'Group', 'type' => 'text', 'max' => 100],
                    ['name' => 'position_name', 'label' => 'Position', 'type' => 'text', 'required' => true, 'max' => 100, 'unique_with' => ['cpny_id', 'department_id', 'emp_type', 'group_name']],
                ]],
            'shift' => ['label' => 'Shift', 'icon' => 'fa-clock', 'table' => 'ms_department_shift',
                'hint' => 'Shift columns of Man Power, per employment type.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'emp_type', 'label' => 'Type', 'type' => 'select', 'required' => true, 'options' => ['Inhouse', 'Outsource']],
                    ['name' => 'shift_name', 'label' => 'Shift', 'type' => 'text', 'required' => true, 'max' => 100, 'unique_with' => ['cpny_id', 'department_id', 'emp_type']],
                    ['name' => 'time_from', 'label' => 'From', 'type' => 'time'],
                    ['name' => 'time_to', 'label' => 'To', 'type' => 'time'],
                    ['name' => 'is_off', 'label' => 'Off day', 'type' => 'bool'],
                ]],
            'type' => ['label' => 'Type', 'icon' => 'fa-layer-group', 'table' => 'ms_parking_type',
                'hint' => 'Types (header rows) and the Sub Types under them, for Quantity and Income. Leave Parent empty to add a Type; pick a Parent to add a Sub Type. "Auto" values are pulled from another system and can be edited by the user.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'section', 'label' => 'Section', 'type' => 'select', 'required' => true, 'options' => ['QTY' => 'Quantity', 'INC' => 'Income']],
                    ['name' => 'parent_id', 'label' => 'Parent Type', 'type' => 'select', 'lookup' => 'type', 'headers_only' => true],
                    ['name' => 'type_name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 100, 'unique_with' => ['cpny_id', 'section', 'parent_id']],
                    ['name' => 'is_auto', 'label' => 'Auto', 'type' => 'bool'],
                    ['name' => 'auto_source', 'label' => 'Auto source', 'type' => 'select', 'options' => ['VPS_VALET' => 'VPS Valet (Quantity = vehicles in, Income = service amount)', 'VPS_VALET_PARKING' => 'VPS Valet - Parking amount (Income)', 'VPS_VALET_LOST' => 'VPS Valet - Lost ticket amount (Income)']],
                ],
                // the list reads as: Section | Type | Sub Type (a Type row has no Sub Type)
                'columns' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'source' => 'company'],
                    ['name' => 'section', 'label' => 'Section', 'type' => 'select', 'options' => ['QTY' => 'Quantity', 'INC' => 'Income']],
                    ['name' => 'type_label', 'label' => 'Type', 'type' => 'text'],
                    ['name' => 'subtype_label', 'label' => 'Sub Type', 'type' => 'text'],
                    ['name' => 'is_auto', 'label' => 'Auto', 'type' => 'bool'],
                ]],
            'item' => ['label' => 'Item', 'icon' => 'fa-boxes-stacked', 'table' => 'ms_department_item',
                'hint' => 'Daily Housekeeping rows: Consumable (stock), Garbage Handling (with its unit, e.g. kg / rit) and Pest Findings. Category groups Consumable items (Equipment, Chemical, Machinery ...). Daily Security rows: Building Access (set per mall), Perlengkapan Ring Dalam / Ring Luar and Equipment, each counted Ok / Tidak Ok.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'section', 'label' => 'Section', 'type' => 'select', 'required' => true, 'options' => ['CONSUMABLE' => 'Consumable', 'GARBAGE' => 'Garbage Handling', 'PEST' => 'Pest Findings', 'ACCESS' => 'Building Access', 'EQ_IN' => 'Perlengkapan Ring Dalam', 'EQ_OUT' => 'Perlengkapan Ring Luar', 'EQUIPMENT' => 'Equipment']],
                    ['name' => 'item_name', 'label' => 'Item', 'type' => 'text', 'required' => true, 'max' => 150, 'unique_with' => ['cpny_id', 'department_id', 'section']],
                    ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'max' => 100],
                    ['name' => 'unit', 'label' => 'Unit', 'type' => 'text', 'max' => 20],
                ]],
            'category' => ['label' => 'Category', 'icon' => 'fa-tags', 'table' => 'ms_department_category',
                'hint' => 'Daily Security > Incident: the categories to pick from, each with its own sub categories (separate them with commas). A new report starts with one Incident row per category.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'category_name', 'label' => 'Category', 'type' => 'text', 'required' => true, 'max' => 100, 'unique_with' => ['cpny_id', 'department_id']],
                    ['name' => 'sub_categories', 'label' => 'Sub Category (separate with commas)', 'type' => 'text', 'max' => 2000],
                ]],
            'vendor' => ['label' => 'Vendor', 'icon' => 'fa-handshake', 'table' => 'ms_department_vendor',
                'hint' => 'Daily Security: the vendors of Perlengkapan Ring Dalam / Ring Luar. A Ring with one vendor gets it filled in on a new report.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'section', 'label' => 'Section', 'type' => 'select', 'required' => true, 'options' => ['EQ_IN' => 'Perlengkapan Ring Dalam', 'EQ_OUT' => 'Perlengkapan Ring Luar']],
                    ['name' => 'vendor_name', 'label' => 'Vendor', 'type' => 'text', 'required' => true, 'max' => 150, 'unique_with' => ['cpny_id', 'department_id', 'section']],
                ]],
            'rule' => ['label' => 'Daily Rule', 'icon' => 'fa-calendar-check', 'table' => 'ms_department_daily_rule', 'no_company' => true,
                'hint' => 'Daily Parking / Housekeeping / Security: which date a report is made for and how long a Draft can still be edited. Report date = today minus "Days back" (0 = the same day, 1 = H-1). "Edit until" = days after the report date a Draft can still be edited; after that it can only be submitted as it is. Leave it empty for no limit. Applies to every company.',
                'fields' => [
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department', 'unique_plain' => true],
                    ['name' => 'days_back', 'label' => 'Days back (0 = same day, 1 = H-1)', 'type' => 'int', 'required' => true],
                    ['name' => 'edit_days', 'label' => 'Edit until (days after report date, empty = no limit)', 'type' => 'int'],
                ]],
            'equipment' => ['label' => 'Equipment', 'icon' => 'fa-toolbox', 'table' => 'ms_pk_equipment',
                'hint' => 'Items of Parking Equipment.',
                'fields' => [
                    ['name' => 'cpny_id', 'label' => 'Company', 'type' => 'select', 'required' => true, 'source' => 'company'],
                    ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'source' => 'department'],
                    ['name' => 'equipment_name', 'label' => 'Item', 'type' => 'text', 'required' => true, 'max' => 150, 'unique_with' => ['cpny_id', 'department_id']],
                    ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'max' => 100],
                ]],
        ];
    }

    private function authorizeAccess(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole('ADMINACCESS'), 403);
    }

    private function def(string $key): array
    {
        $masters = $this->masters();
        abort_unless(isset($masters[$key]), 404);

        return $masters[$key];
    }

    /** Operation Non Teknik > Master Setup. */
    public function master()
    {
        $this->authorizeAccess();

        $tabs = [];
        foreach ($this->masters() as $key => $m) {
            $tabs[$key] = ['label' => $m['label'], 'icon' => $m['icon'], 'hint' => $m['hint'], 'fields' => $m['fields'], 'columns' => $m['columns'] ?? $m['fields']];
        }

        return view('pages.opnonteknik.master', ['tabs' => $tabs, 'companies' => $this->companies(), 'departments' => $this->sourceOptions('department')]);
    }

    public function masterList(Request $request, string $key)
    {
        $this->authorizeAccess();
        $def = $this->def($key);
        $cpny = ! empty($def['no_company']) ? null : $this->companyOrNull($request);

        $rows = $this->scoped($def, $cpny)->when(empty($def['no_company']), fn ($q) => $q->orderBy('cpny_id'))->orderBy('sort_no')->orderBy('id')->get();
        if ($def['table'] === 'ms_parking_type') {
            $rows = $this->inTreeOrder($rows);
            $byId = $rows->keyBy('id');
            foreach ($rows as $row) {
                $parent = $row->parent_id ? ($byId[$row->parent_id] ?? null) : null;
                $row->type_label = $parent ? $parent->type_name : $row->type_name;
                $row->subtype_label = $parent ? $row->type_name : '';
            }
        }

        $lookups = [];
        foreach ($def['fields'] as $f) {
            if (! empty($f['source'])) {
                $lookups[$f['name']] = $this->sourceOptions($f['source']);
            } elseif (! empty($f['lookup'])) {
                $lk = $this->def($f['lookup']);
                $lookups[$f['name']] = $this->scoped($lk, $cpny)->where('status', 'A')->when(! empty($f['headers_only']), fn ($q) => $q->whereNull('parent_id'))->orderBy('sort_no')->orderBy('id')->get()
                    ->map(fn ($r) => ['value' => $r->id, 'label' => ($cpny === null ? $r->cpny_id.' · ' : '').$r->section.' · '.$r->type_name])
                    ->values();
            }
        }

        return response()->json(['rows' => $rows, 'lookups' => $lookups]);
    }

    public function masterStore(Request $request, string $key)
    {
        $this->authorizeAccess();
        $def = $this->def($key);
        $cpny = ! empty($def['no_company']) ? null : $this->company($request);
        $data = $request->validate($this->rules($def, null, $cpny));
        $this->checkParent($def, $data);

        $payload = $this->payload($def, $data) + [
            'status' => 'A',
            'sort_no' => (int) ($data['sort_no'] ?? 0) ?: ((int) $this->scoped($def, $cpny)->max('sort_no') + 1),
            'created_by' => Auth::user()->username,
            'created_at' => now(),
        ];
        DB::connection(self::CONN)->table($def['table'])->insert($payload);

        return response()->json(['ok' => true]);
    }

    public function masterUpdate(Request $request, string $key, int $id)
    {
        $this->authorizeAccess();
        $def = $this->def($key);
        $cpny = ! empty($def['no_company']) ? null : $this->company($request);
        abort_unless(DB::connection(self::CONN)->table($def['table'])->where('id', $id)->exists(), 404);
        $data = $request->validate($this->rules($def, $id, $cpny));
        $this->checkParent($def, $data, $id);

        $payload = $this->payload($def, $data) + ['updated_by' => Auth::user()->username, 'updated_at' => now()];
        if (array_key_exists('sort_no', $data) && $data['sort_no'] !== null) {
            $payload['sort_no'] = (int) $data['sort_no'];
        }
        DB::connection(self::CONN)->table($def['table'])->where('id', $id)->update($payload);

        return response()->json(['ok' => true]);
    }

    /** Switch a master row active / inactive (rows are never deleted). */
    public function masterToggle(Request $request, string $key, int $id)
    {
        $this->authorizeAccess();
        $def = $this->def($key);
        $row = DB::connection(self::CONN)->table($def['table'])->where('id', $id)->first();
        abort_unless($row, 404);

        DB::connection(self::CONN)->table($def['table'])->where('id', $id)->update([
            'status' => $row->status === 'A' ? 'I' : 'A',
            'updated_by' => Auth::user()->username,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    private function rules(array $def, ?int $id, ?string $cpny): array
    {
        $rules = ['sort_no' => ['nullable', 'integer', 'min:0']];
        foreach ($def['fields'] as $f) {
            $r = [empty($f['required']) ? 'nullable' : 'required'];
            switch ($f['type']) {
                case 'text': $r[] = 'string'; $r[] = 'max:'.($f['max'] ?? 255); break;
                case 'number': $r[] = 'numeric'; $r[] = 'min:0'; break;
                case 'int': $r[] = 'integer'; $r[] = 'min:0'; break;
                case 'time': $r[] = 'date_format:H:i'; break;
                case 'bool': $r = ['nullable', 'boolean']; break;
                case 'select':
                    if (! empty($f['source'])) {
                        $src = $f['source'] === 'company' ? ['ms_company', 'cpny_id'] : ['ms_department', 'department_id'];
                        $r[] = Rule::exists('pgsql2.'.$src[0], $src[1])->where('status', 'A');
                    } elseif (! empty($f['lookup'])) {
                        $lk = $this->def($f['lookup']);
                        $r[] = Rule::exists(self::CONN.'.'.$lk['table'], 'id')->where(function ($q) use ($f, $cpny) {
                            if ($cpny !== null) {
                                $q->where('cpny_id', $cpny);
                            }
                            if (! empty($f['headers_only'])) {
                                $q->whereNull('parent_id');
                            }
                        });
                    } else {
                        $opts = $f['options'];
                        $r[] = Rule::in(array_is_list($opts) ? $opts : array_keys($opts));
                    }
                    break;
            }
            if (! empty($f['unique_with'])) {
                $r[] = Rule::unique(self::CONN.'.'.$def['table'], $f['name'])->ignore($id)->where(function ($q) use ($f) {
                    foreach ($f['unique_with'] as $k) {
                        $q->where($k, request()->input($k));
                    }
                });
            }
            if (! empty($f['unique_plain'])) {
                $r[] = Rule::unique(self::CONN.'.'.$def['table'], $f['name'])->ignore($id);
            }
            if (! empty($f['unique'])) {
                $r[] = Rule::unique(self::CONN.'.'.$def['table'], $f['name'])->ignore($id)->where(fn ($q) => $q->where('cpny_id', $cpny));
            }
            $rules[$f['name']] = $r;
        }

        return $rules;
    }


    private function scoped(array $def, ?string $cpny)
    {
        $q = DB::connection(self::CONN)->table($def['table']);
        if ($cpny === null) {
            return $q;
        }
        return $q->where('cpny_id', $cpny);
    }

    /** Dropdown rows that come from the IAM DB: company (ms_company) or department (ms_department). */
    private function sourceOptions(string $source)
    {
        $q = DB::connection('pgsql2');
        if ($source === 'company') {
            return $q->table('ms_company')->where('status', 'A')->orderBy('cpny_id')->get(['cpny_id', 'cpny_name'])
                ->map(fn ($r) => ['value' => $r->cpny_id, 'label' => $r->cpny_id.' - '.$r->cpny_name])->values();
        }

        return $q->table('ms_department')->where('status', 'A')->orderBy('department_name')->get(['department_id', 'department_name'])
            ->map(fn ($r) => ['value' => $r->department_id, 'label' => $r->department_name])->values();
    }

    /** Active companies from the IAM DB (ms_company). */
    private function companies()
    {
        return DB::connection('pgsql2')->table('ms_company')->where('status', 'A')
            ->orderBy('cpny_id')->get(['cpny_id', 'cpny_name']);
    }

    /** Company filter of the list: empty = all companies. */
    private function companyOrNull(Request $request): ?string
    {
        return (string) $request->input('cpny_id', $request->query('cpny_id', '')) === '' ? null : $this->company($request);
    }

    private function company(Request $request): string
    {
        $cpny = (string) $request->input('cpny_id', $request->query('cpny_id', ''));
        abort_unless($cpny !== '' && DB::connection('pgsql2')->table('ms_company')->where('cpny_id', $cpny)->where('status', 'A')->exists(), 422, 'Select a company.');

        return $cpny;
    }

    private function checkParent(array $def, array $data, ?int $id = null): void
    {
        if ($def['table'] !== 'ms_parking_type' || empty($data['parent_id'])) {
            return;
        }
        $parent = DB::connection(self::CONN)->table($def['table'])->where('id', $data['parent_id'])->first();
        $err = null;
        if ($id !== null && (int) $data['parent_id'] === $id) {
            $err = 'A Type cannot be its own parent.';
        } elseif ($parent && ($parent->cpny_id !== $data['cpny_id'] || $parent->section !== $data['section'])) {
            $err = 'The parent Type must be in the same company and section.';
        } elseif ($id !== null && DB::connection(self::CONN)->table($def['table'])->where('parent_id', $id)->exists()) {
            $err = 'This Type has Sub Types, so it cannot become a Sub Type.';
        }
        if ($err) {
            throw ValidationException::withMessages(['parent_id' => $err]);
        }
    }

    /** Company, section, then each Type (header) followed by its Sub Types. */
    private function inTreeOrder($rows)
    {
        $byId = $rows->keyBy('id');
        $root = fn ($r) => $r->parent_id && isset($byId[$r->parent_id]) ? $byId[$r->parent_id] : $r;

        return $rows->sortBy(fn ($r) => sprintf('%s|%s|%06d|%010d|%d|%06d|%010d', $r->cpny_id, $r->section === 'QTY' ? 0 : 1, $root($r)->sort_no, $root($r)->id, $r->parent_id ? 1 : 0, $r->sort_no, $r->id))->values();
    }

    private function payload(array $def, array $data): array
    {
        $out = [];
        foreach ($def['fields'] as $f) {
            $v = $data[$f['name']] ?? null;
            $out[$f['name']] = match ($f['type']) {
                'bool' => (bool) $v,
                'text' => $v === null ? null : trim($v),
                default => ($v === '' ? null : $v),
            };
        }

        if (array_key_exists('parent_id', $out) && $out['parent_id'] === null && array_key_exists('is_auto', $out)) {
            $out['is_auto'] = false;
        }

        return $out;
    }
}
