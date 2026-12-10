<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Support\TenancySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** Generic CRUD over the legacy tenancy master tables described in App\Support\TenancySettings. */
class TsSettingController extends Controller
{
    /** The tables this screen manages; Master Data FO overrides these three. */
    protected function defs(): array
    {
        return TenancySettings::all();
    }

    protected function def(string $key): array
    {
        return TenancySettings::get($key);
    }

    protected function authorizeAccess(): void
    {
        abort_unless((bool) Auth::user()?->isPrimaryAdmin(), 403);
    }

    protected function baseUrl(): string
    {
        return url('tenancy/settings');
    }

    private function db(array $d = [])
    {
        return DB::connection($d['conn'] ?? 'mysql5');
    }

    public function index()
    {
        $this->authorizeAccess();

        $defs = collect($this->defs())->map(fn ($d, $k) => [
            'key' => $k, 'label' => $d['label'], 'group' => $d['group'], 'icon' => $d['icon'],
            'desc' => $d['desc'], 'fields' => $d['fields'],
        ])->values()->all();

        return view('pages.tenancy.settings', ['defs' => $defs, 'base' => $this->baseUrl()]);
    }

    /** Dropdown sources + datalist suggestions for the form. */
    public function lookups()
    {
        $db = $this->db();

        $suggest = [];
        foreach ($this->defs() as $key => $d) {
            foreach ($d['fields'] as $f) {
                if (! empty($f['suggest'])) {
                    $suggest[$key][$f['name']] = $this->db($d)->table($d['table'])->whereNotNull($f['name'])->where($f['name'], '<>', '')
                        ->distinct()->orderBy($f['name'])->limit(50)->pluck($f['name']);
                }
            }
        }

        return response()->json([
            'sites'       => $db->table('mssite')->where('status', 'A')->orderBy('sitename')->get(['siteid', 'sitename']),
            'doctypes'    => $db->table('msdoctype')->where('status', 'A')->orderBy('doctype')->get(['doctype', 'documentname']),
            'departments' => $db->table('msdepartment')->where('status', 'A')->whereNotNull('departmentid')->distinct()->orderBy('departmentid')->pluck('departmentid'),
            'companies'   => DB::connection('pgsql2')->table('ms_company')->where('status', 'A')->orderBy('cpny_name')->get(['cpny_id', 'cpny_name']),
            'suggest'     => $suggest,
        ]);
    }

    public function json(string $key)
    {
        $d = $this->def($key);
        $cols = array_merge(['id'], array_column($d['fields'], 'name'), ['status']);

        return response()->json(['data' => $this->db($d)->table($d['table'])->orderByDesc('id')->get($cols)]);
    }

    public function edit(string $key, $id)
    {
        $d = $this->def($key);
        $row = $this->db($d)->table($d['table'])->where('id', $id)->first();
        abort_unless($row, 404);

        return response()->json($row);
    }

    public function store(Request $request, string $key)
    {
        $d = $this->def($key);
        $data = $request->validate($this->rules($d));
        $this->checkUnique($d, $data, null);

        $by = Auth::user()->username ?? 'system';
        $row = $this->clean($d, $data) + ['status' => 'A'] + $this->audit($d, $by, true);

        $id = $this->db($d)->table($d['table'])->insertGetId($row);

        return response()->json(['success' => true, 'id' => $id]);
    }

    public function update(Request $request, string $key, $id)
    {
        $d = $this->def($key);
        abort_unless($this->db($d)->table($d['table'])->where('id', $id)->exists(), 404);

        $data = $request->validate($this->rules($d));
        $this->checkUnique($d, $data, $id);

        $this->db($d)->table($d['table'])->where('id', $id)->update($this->clean($d, $data) + $this->audit($d, Auth::user()->username ?? 'system', false));

        return response()->json(['success' => true]);
    }

    public function toggleStatus(Request $request, string $key, $id)
    {
        $d = $this->def($key);
        $request->validate(['status' => ['required', Rule::in(['A', 'X'])]]);

        $this->db($d)->table($d['table'])->where('id', $id)->update(['status' => $request->status] + $this->audit($d, Auth::user()->username ?? 'system', false));

        return response()->json(['message' => 'Status updated']);
    }

    /** Audit columns: the legacy tables use created_user/lastupdate_*, tables on PostgreSQL use created_by/updated_*. */
    private function audit(array $d, string $by, bool $creating): array
    {
        if (($d['audit'] ?? 'legacy') === 'pg') {
            return ($creating ? ['created_by' => $by, 'created_at' => now()] : []) + ['updated_by' => $by, 'updated_at' => now()];
        }

        return ($creating ? ['created_user' => $by, 'created_datetime' => now()] : []) + ['lastupdate_user' => $by, 'lastupdate_datetime' => now()];
    }

    private function rules(array $d): array
    {
        $rules = [];
        foreach ($d['fields'] as $f) {
            $r = [$f['required'] ? 'required' : 'nullable'];
            switch ($f['type']) {
                case 'integer': $r[] = 'integer'; break;
                case 'number':  $r[] = 'numeric'; break;
                case 'time':    $r[] = 'date_format:H:i,H:i:s'; break;
                case 'yesno':   $r[] = 'boolean'; break;
                case 'company': $r[] = 'string'; $r[] = 'max:20'; $r[] = 'exists:pgsql2.ms_company,cpny_id'; break;
                case 'site':    $r[] = 'string'; $r[] = 'max:5'; $r[] = 'exists:mysql5.mssite,siteid'; break;
                case 'doctype': $r[] = 'string'; $r[] = 'max:5'; $r[] = 'exists:mysql5.msdoctype,doctype'; break;
                default:        $r[] = 'string'; if (! empty($f['max'])) $r[] = 'max:' . $f['max'];
            }
            $rules[$f['name']] = $r;
        }

        return $rules;
    }

    private function checkUnique(array $d, array $data, $ignoreId): void
    {
        foreach ($d['unique'] ?? [] as $cols) {
            $cols = (array) $cols;
            $col = implode(' + ', $cols);
            $q = $this->db($d)->table($d['table']);
            foreach ($cols as $c) {
                $q->where($c, $data[$c] ?? null);
            }
            if ($ignoreId) $q->where('id', '<>', $ignoreId);
            if ($q->exists()) {
                abort(response()->json(['message' => 'The ' . $col . ' already exists.', 'errors' => [$col => ['Already exists']]], 422));
            }
        }
    }

    /** Only known fields; empty strings become NULL. */
    private function clean(array $d, array $data): array
    {
        $out = [];
        foreach ($d['fields'] as $f) {
            $v = $data[$f['name']] ?? null;
            $out[$f['name']] = ($v === '' ? null : $v);
        }

        return $out;
    }
}
