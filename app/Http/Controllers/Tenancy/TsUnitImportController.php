<?php

namespace App\Http\Controllers\Tenancy;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Master Unit > Import from Excel. The sheet rows are first kept in msunitimport (dbtenancy); a matching screen pairs every row
 * with an IFCA lot (suggested by floor + store name + area); "Create units" then makes the Master Units, keyed by the IFCA lot like
 * a unit added by hand. Rows with no IFCA lot can be created as manual units. Reuses the helpers of TsUnitController.
 */
class TsUnitImportController extends TsUnitController
{
    use \App\Http\Controllers\Traits\UploadsToGcs;

    /** normalized sheet header => msunitdetail column */
    private const DETAIL_HEADERS = [
        'listrikwatt' => 'electric_watt', 'kabeltufurukuran' => 'cable_tufur', 'airkotorjumlahtitik' => 'dirty_water_points',
        'airkotorinch' => 'dirty_water_inch', 'airbersihinch' => 'clean_water_inch', 'gasinch' => 'gas_inch',
        'exhaustcfm' => 'exhaust_cfm', 'freshaircfm' => 'fresh_air_cfm', 'sprinklertitik' => 'sprinkler_points',
        'smokedetectortitik' => 'smoke_detector_points', 'heatdetectortitik' => 'heat_detector_points',
        'hydrantboxunit' => 'hydrant_box_units', 'kabeltelepon' . 'line' => 'phone_cable_lines', 'ac' => 'ac_type', 'jumlahacunitvd' => 'ac_count',
        'civillantai' => 'civil_floor', 'civilkolom' => 'civil_column', 'civildinding' => 'civil_wall', 'civilceiling' => 'civil_ceiling',
        'civilfasad' => 'civil_facade', 'civilpintu' => 'civil_door',
    ];
    private const DECIMAL = ['electric_watt', 'exhaust_cfm', 'fresh_air_cfm'];
    private const INTEGER = ['dirty_water_points', 'sprinkler_points', 'smoke_detector_points', 'heat_detector_points', 'hydrant_box_units', 'phone_cable_lines'];
    private const STATUS = ['operational' => 'OPERATIONAL', 'occupied' => 'OPERATIONAL', 'underfitout' => 'FITOUT', 'fitout' => 'FITOUT', 'vacant' => 'VACANT', 'renovasi' => 'RENOVASI', 'pullout' => 'PULLOUT', 'futuretenant' => 'FUTURE'];

    private function table()
    {
        return $this->db()->table('msunitimport');
    }

    public function page()
    {
        $this->authorizeImport();

        return view('pages.tenancy.unit-import', ['malls' => $this->malls()->map(fn ($m) => ['id' => (string) $m->id, 'name' => $m->site_name])->values()]);
    }

    private function authorizeImport(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('ACCESSFITOUTADMIN') || $user->isPrimaryAdmin()), 403);
    }

    private function norm($v): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower((string) $v));
    }

    /** Sheet floor (L1, L2, LG, UG, B1) -> IFCA level_no (01, 02, LG, UG, B1). */
    private function ifcaLevel(?string $floor): string
    {
        $f = strtoupper(trim((string) $floor));

        return preg_match('/^L(\d+)$/', $f, $m) ? sprintf('%02d', (int) $m[1]) : $f;
    }

    /** A clean number only (1829.5, 1,829.5, 1.829,5, 1,5); "4 x 16" or "6600 watt" is not read. */
    private function num($v): ?float
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        if (preg_match('/^\d{1,3}((\.\d{3})+,\d+|(\.\d{3}){2,})$/', $v)) return (float) str_replace(['.', ','], ['', '.'], $v);
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $v)) return (float) str_replace(',', '', $v);
        if (preg_match('/^\d+,\d{1,2}$/', $v)) return (float) str_replace(',', '.', $v);

        return is_numeric($v) ? (float) $v : null;
    }

    /** One typed value of a field => [value to save, problem or null]. Nothing is replaced by a default here. */
    private function check(string $field, $raw, array $types, array $acs): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') return [null, null];
        $inList = fn (array $list) => collect($list)->first(fn ($x) => strcasecmp($x, $raw) === 0);

        if ($field === 'unittype' || $field === 'ac_type') {
            $v = $inList($field === 'unittype' ? $types : $acs);

            return [$v, $v === null ? '"' . $raw . '" is not in the list' : null];
        }
        if ($field === 'status') {
            $v = self::STATUS[$this->norm($raw)] ?? null;

            return [$v, $v === null ? '"' . $raw . '" is not a status' : null];
        }

        $integer = in_array($field, self::INTEGER, true);
        if ($field === 'area' || $integer || in_array($field, self::DECIMAL, true)) {
            $n = $this->num($raw);
            if ($n === null || $n < 0 || ($integer && $n != floor($n))) return [null, '"' . $raw . '" is not a ' . ($integer ? 'whole number' : 'number')];

            return [$integer ? (int) $n : $n, null];
        }
        if (Validator::make(['v' => $raw], ['v' => explode('|', self::DETAIL[$field])])->fails()) return [null, '"' . mb_substr($raw, 0, 30) . '..." is too long'];

        return [$raw, null];
    }

    /** A waiting row checked: what would be saved, what was typed, and the problems that hold it back. */
    private function rowCheck($r, array $types, array $acs): array
    {
        $detail = json_decode($r->detail_json ?: '{}', true) ?: [];
        $typed = ['unittype' => $r->unittype, 'status' => $r->status_text, 'area' => $detail['_area'] ?? ($r->area === null ? null : (string) (float) $r->area)];
        foreach (array_keys(self::DETAIL) as $c) $typed[$c] = isset($detail[$c]) ? (string) $detail[$c] : null;

        $values = []; $problems = [];
        foreach ($typed as $field => $raw) {
            [$values[$field], $problem] = $this->check($field, $raw, $types, $acs);
            if ($problem) $problems[$field] = $problem;
        }

        return [$values, $typed, $problems];
    }

    /** The fields of the row details panel. */
    private function fieldList(array $types, array $acs): array
    {
        $labels = [
            'unittype' => 'Type Unit', 'status' => 'Status', 'area' => 'Luas (m2)',
            'electric_watt' => 'Listrik (Watt)', 'cable_tufur' => 'Kabel Tufur', 'dirty_water_points' => 'Air Kotor (Titik)', 'dirty_water_inch' => 'Air Kotor (Inch)',
            'clean_water_inch' => 'Air Bersih (Inch)', 'gas_inch' => 'Gas (Inch)', 'exhaust_cfm' => 'Exhaust (CFM)', 'fresh_air_cfm' => 'Fresh Air (CFM)',
            'sprinkler_points' => 'Sprinkler (Titik)', 'smoke_detector_points' => 'Smoke Detector', 'heat_detector_points' => 'Heat Detector', 'hydrant_box_units' => 'Hydrant Box',
            'phone_cable_lines' => 'Kabel Telepon', 'ac_type' => 'AC', 'ac_count' => 'Jumlah AC', 'civil_floor' => 'Civil Lantai', 'civil_column' => 'Civil Kolom',
            'civil_wall' => 'Civil Dinding', 'civil_ceiling' => 'Civil Ceiling', 'civil_facade' => 'Civil Fasad', 'civil_door' => 'Civil Pintu',
        ];
        $options = ['unittype' => $types, 'ac_type' => $acs, 'status' => ['Operational', 'Under Fit Out', 'Vacant', 'Renovasi', 'Pull Out', 'Future Tenant']];

        return collect($labels)->map(fn ($l, $k) => ['k' => $k, 'l' => $l, 'options' => $options[$k] ?? null])->values()->all();
    }

    /** Row details: correct one value of a waiting row. An empty value leaves the field blank. */
    public function setValue(Request $request, int $id)
    {
        $this->authorizeImport();
        $input = $request->validate(['field' => ['required', \Illuminate\Validation\Rule::in(array_merge(['unittype', 'status', 'area'], array_keys(self::DETAIL)))], 'value' => ['nullable', 'string', 'max:100']]);
        $row = $this->table()->where('id', $id)->where('status', 'P')->first();
        abort_unless($row, 404);
        $this->mallOrFail($row->ms_site_id);

        $field = $input['field'];
        $value = trim((string) ($input['value'] ?? ''));
        $value = $value === '' ? null : $value;
        $detail = json_decode($row->detail_json ?: '{}', true) ?: [];
        $set = [];
        if ($field === 'unittype') $set['unittype'] = $value;
        elseif ($field === 'status') $set['status_text'] = $value;
        elseif ($field === 'area') {
            $set['area'] = $value === null ? null : $this->num($value);
            unset($detail['_area']);
            if ($value !== null && $set['area'] === null) $detail['_area'] = $value;
        } elseif ($value === null) unset($detail[$field]);
        else $detail[$field] = $value;

        $this->table()->where('id', $id)->update($set + ['detail_json' => json_encode($detail, JSON_UNESCAPED_UNICODE), 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);

        return response()->json(['ok' => true]);
    }

    private function text($v): ?string
    {
        if ($v === null || $v === '') return null;
        if (is_float($v)) return $v == floor($v) ? sprintf('%.0f', $v) : (string) $v;

        return trim((string) $v) === '' ? null : trim((string) $v);
    }

    // ---------------------------------------------------------------- template

    /** The mall codes (what msunit / mstenant keep in siteid) of the user's malls. */
    private function mallCodes(): array
    {
        return $this->malls()->map(fn ($m) => trim((string) $m->tenancy_site_id))->filter()->values()->all();
    }

    /** "GC = Gandaria City, ..." for the instruction sheet. */
    public static function mallHint(array $codes): string
    {
        return DB::connection('pgsql')->table('ms_site')->where('status', 'A')->where('site_fitout', true)->whereIn('tenancy_site_id', $codes)->orderBy('site_name')
            ->get(['site_name', 'tenancy_site_id'])->map(fn ($m) => trim($m->tenancy_site_id) . ' = ' . $m->site_name)->implode(', ');
    }

    public function template()
    {
        $this->authorizeImport();
        $book = $this->buildTemplate($this->mallCodes());

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'Template_Master_Unit.xlsx');
    }

    /** The Master Unit template: only msunit and msunitdetail fields. */
    public function buildTemplate(array $mallCodes): Spreadsheet
    {
        // header => [color, how to fill, example, dropdown values]
        $unit = 'FFDBEAFE'; $tech = 'FFF3E8FF'; $civil = 'FFDCFCE7';

        return self::workbook([
            'Mall' => [$unit, 'Wajib. Kode mall, pilih dari daftar. ' . self::mallHint($mallCodes), $mallCodes[0] ?? '', $mallCodes],
            'Kode Unit' => [$unit, 'Wajib. Nomor unit seperti di lapangan.', 'L-108'],
            'Lantai' => [$unit, 'Wajib. LG, UG, GF, B1, L1, L2, ...', 'LG'],
            'Type Unit' => [$unit, 'Pilih dari daftar.', 'Unit Retail', $this->unitTypes()],
            'Luas (m2)' => [$unit, 'Angka saja, tanpa pemisah ribuan (1829.5).', '47'],
            'Status' => [$unit, 'Wajib. Pilih dari daftar.', 'Operational', ['Operational', 'Under Fit Out', 'Vacant', 'Renovasi', 'Pull Out', 'Future Tenant']],
            'Listrik (Watt)' => [$tech, 'Angka.', '6600'],
            'Kabel Tufur (Ukuran)' => [$tech, '', '4 x 16 mm2'],
            'Air Kotor (Jumlah Titik)' => [$tech, 'Angka.', '2'],
            'Air Kotor (Inch)' => [$tech, '', '4'],
            'Air Bersih (Inch)' => [$tech, '', '3/4'],
            'Gas (Inch)' => [$tech, '', ''],
            'Exhaust (CFM)' => [$tech, 'Angka.', ''],
            'Fresh Air (CFM)' => [$tech, 'Angka.', ''],
            'Sprinkler (Titik)' => [$tech, 'Angka.', '4'],
            'Smoke Detector (Titik)' => [$tech, 'Angka.', '2'],
            'Heat Detector (Titik)' => [$tech, 'Angka.', ''],
            'Hydrant Box (Unit)' => [$tech, 'Angka.', ''],
            'Kabel Telepon (Line)' => [$tech, 'Angka.', '1'],
            'AC' => [$tech, 'Pilih dari daftar.', '', $this->categories('master_AC')],
            'Jumlah AC (unit/VD)' => [$tech, '', ''],
            'Civil Lantai' => [$civil, 'Fasilitas civil di dalam unit.', ''],
            'Civil Kolom' => [$civil, 'Fasilitas civil di dalam unit.', ''],
            'Civil Dinding' => [$civil, 'Fasilitas civil di dalam unit.', ''],
            'Civil Ceiling' => [$civil, 'Fasilitas civil di dalam unit.', ''],
            'Civil Fasad' => [$civil, 'Fasilitas civil di dalam unit.', ''],
            'Civil Pintu' => [$civil, 'Fasilitas civil di dalam unit.', ''],
        ]);
    }

    /** Sheet "Data" (read by the upload, header names must stay), "Petunjuk" (how to fill) and a hidden "Lists" (dropdown values). A 5th item "true" lets a dropdown cell take other text. */
    public static function workbook(array $cols): Spreadsheet
    {
        $book = new Spreadsheet();
        $data = $book->getActiveSheet()->setTitle('Data');
        $help = $book->createSheet()->setTitle('Petunjuk');
        $lists = $book->createSheet()->setTitle('Lists');
        $help->fromArray(['Kolom', 'Cara mengisi', 'Contoh'], null, 'A1');

        $i = 0; $listCol = 0;
        foreach ($cols as $head => $c) {
            $letter = Coordinate::stringFromColumnIndex(++$i);
            $data->setCellValue($letter . '1', $head);
            $data->getColumnDimension($letter)->setWidth(max(14, strlen($head) + 4));
            $data->getStyle($letter . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($c[0]);
            $data->getStyle($letter . '2:' . $letter . '1000')->getNumberFormat()->setFormatCode('@'); // text: phone numbers keep their digits
            $help->setCellValue('A' . ($i + 1), $head);
            $help->setCellValue('B' . ($i + 1), $c[1]);
            $help->setCellValueExplicit('C' . ($i + 1), $c[2], DataType::TYPE_STRING);

            if (! empty($c[3])) {
                $l = Coordinate::stringFromColumnIndex(++$listCol);
                foreach (array_values($c[3]) as $n => $v) $lists->setCellValueExplicit($l . ($n + 1), (string) $v, DataType::TYPE_STRING);
                $rule = (new DataValidation())->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                    ->setShowErrorMessage(empty($c[4]))->setError('Pilih dari daftar.')
                    ->setFormula1('Lists!$' . $l . '$1:$' . $l . '$' . count($c[3]));
                $data->setDataValidation($letter . '2:' . $letter . '1000', $rule);
            }
        }
        $data->getStyle('A1:' . $letter . '1')->getFont()->setBold(true);
        $data->freezePane('D2');
        $help->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (['A' => 28, 'B' => 55, 'C' => 30] as $l => $w) $help->getColumnDimension($l)->setWidth($w);
        $lists->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** Master Unit > Template: the units of the list (same filters) filled into the template; no units gives a blank template. */
    public function export(Request $request)
    {
        $this->authorizeImport();
        $units = $this->listQuery($request)->orderBy('u.siteid')->orderBy('u.floorcode')->orderBy('u.unitcode')->get(['u.*']);
        $details = [];
        foreach ($units->pluck('unitid')->chunk(1000) as $ids) {
            foreach ($this->db()->table('msunitdetail')->whereIn('unitid', $ids->all())->get() as $d) $details[$d->unitid] = $d;
        }
        $statuses = ['VACANT' => 'Vacant', 'FITOUT' => 'Under Fit Out', 'OPERATIONAL' => 'Operational', 'PULLOUT' => 'Pull Out', 'RENOVASI' => 'Renovasi', 'FUTURE' => 'Future Tenant'];

        $book = $this->buildTemplate($this->mallCodes());
        $sheet = $book->getSheetByName('Data');
        $headers = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0];
        $headers[] = 'Unit ID';
        $letter = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue($letter . '1', 'Unit ID');
        $sheet->getColumnDimension($letter)->setWidth(22);
        $sheet->getStyle($letter . '1')->getFont()->setBold(true);

        // reference columns to check the units against IFCA (ignored by the upload)
        $refs = [];
        foreach (['IFCA Lot', 'IFCA Nama Toko', 'IFCA Area (m2)', 'Selisih Area (m2)'] as $extra) {
            $headers[] = $extra;
            $refs[$extra] = $col = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->setCellValue($col . '1', $extra);
            $sheet->getColumnDimension($col)->setWidth(22);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $sheet->getStyle($col . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5E7EB');
        }
        $malls = $this->malls()->keyBy(fn ($m) => trim((string) $m->tenancy_site_id));
        $lots = [];

        $n = 1;
        foreach ($units as $u) {
            $n++;
            $site = trim((string) $u->siteid);
            $lots[$site] ??= isset($malls[$site]) ? $this->ifcaLots($malls[$site], '') : [];
            $manual = str_starts_with((string) $u->unitid, 'MAN-');
            $lot = $manual ? null : ($lots[$site][trim((string) $u->unitcode)] ?? null);
            // today's IFCA data; a lot that left IFCA falls back to what was saved with the unit
            $ifcaArea = $lot->area ?? $u->ifca_area;
            $sheet->setCellValueExplicit($refs['IFCA Lot'] . $n, $manual ? 'No IFCA lot' : (string) $u->unitcode, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit($refs['IFCA Nama Toko'] . $n, (string) ($lot->trade_name ?? $u->ifca_trade_name), DataType::TYPE_STRING);
            if ($ifcaArea !== null && $ifcaArea !== '') {
                $sheet->setCellValue($refs['IFCA Area (m2)'] . $n, (float) $ifcaArea);
                if ($u->unitsize !== null) $sheet->setCellValue($refs['Selisih Area (m2)'] . $n, round((float) $u->unitsize - (float) $ifcaArea, 2));
            }
            $row = [
                'Mall' => trim((string) $u->siteid),
                'Kode Unit' => $u->unitname ?: $u->unitcode,
                'Lantai' => $u->floorname ?: $u->floorcode,
                'Type Unit' => $u->unittype,
                'Luas (m2)' => $u->unitsize !== null ? (float) $u->unitsize : null,
                'Status' => $statuses[$u->unitstatus] ?? $u->unitstatus,
                'Unit ID' => $u->unitid,
            ];
            foreach ($headers as $i => $h) {
                $column = self::DETAIL_HEADERS[$this->norm($h)] ?? null;
                $v = $column ? ($details[$u->unitid]->$column ?? null) : ($row[$h] ?? null);
                if ($v === null || $v === '') continue;
                // always text: nothing typed by a user runs as a formula
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . $n, (string) $v, DataType::TYPE_STRING);
            }
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'Master_Unit_' . now()->format('Ymd_His') . '.xlsx');
    }

    // ------------------------------------------------------------------ upload

    public function uploadSheet(Request $request)
    {
        $this->authorizeImport();
        $request->validate(['site_id' => ['required', 'integer'], 'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240']]);
        $mall = $this->mallOrFail($request->site_id);
        $sheet = Excel::toArray(new class {}, $request->file('file'))[0] ?? [];

        $head = null; $map = [];
        foreach ($sheet as $i => $row) {
            $alias = ['unitno' => 'kodeunit', 'floor' => 'lantai', 'sizem' => 'luasm2', 'tenantname' => 'namatoko', 'unitstatus' => 'status'];
            $n = array_map(fn ($c) => $alias[$this->norm($c)] ?? $this->norm($c), $row);
            if (in_array('kodeunit', $n, true)) { $head = $i; $map = $n; break; }
        }
        abort_if($head === null, 422, 'The header row was not found. The first column names must be like the template (Mall, Kode Unit, Lantai, ...).');
        $col = fn ($key) => array_search($key, $map, true);
        $cKode = $col('kodeunit'); $cFloor = $col('lantai'); $cType = $col('typeunit'); $cArea = $col('luasm2'); $cStatus = $col('status');
        $cStore = $col('namatoko'); $cMall = $col('mall'); $cId = $col('unitid');

        $rows = []; $other = 0; $now = now(); $user = Auth::user()->username;
        $updates = []; $warnings = []; $seen = [];
        $site = trim((string) $mall->tenancy_site_id);
        $types = $this->unitTypes(); $acs = $this->categories('master_AC');
        foreach (array_slice($sheet, $head + 1, null, true) as $i => $r) {
            $kode = $this->text($r[$cKode] ?? null);
            $store = $cStore !== false ? $this->text($r[$cStore] ?? null) : null;
            if ($kode === null && $store === null) continue;
            // a row of the Template export that is already a Master Unit: compared, not staged
            $unit = $cId !== false && ($id = $this->text($r[$cId] ?? null)) !== null ? $this->db()->table('msunit')->where('unitid', $id)->where('status', 'A')->first() : null;
            if ($unit && trim((string) $unit->siteid) !== $site) { $other++; continue; }
            if (! $unit && $cMall !== false && $this->text($r[$cMall] ?? null) !== null && ! in_array($this->norm($r[$cMall]), [$this->norm($mall->tenancy_site_id), $this->norm($mall->site_name)], true)) { $other++; continue; }

            $detail = []; $tenant = [];
            foreach ($map as $c => $h) {
                if ($h === '' || in_array($c, [$cKode, $cFloor, $cType, $cArea, $cStatus, $cMall], true)) continue;
                if (isset(self::DETAIL_HEADERS[$h])) {
                    if (($v = $this->text($r[$c] ?? null)) !== null) $detail[self::DETAIL_HEADERS[$h]] = $v; // as typed, checked on the matching screen
                } elseif (($v = $this->text($r[$c] ?? null)) !== null) {
                    $tenant[$h] = $v;
                }
            }
            $areaText = $this->text($cArea !== false ? ($r[$cArea] ?? null) : null);
            $area = $this->num($areaText);
            if ($unit) {
                if (isset($seen[$unit->unitid])) { $warnings[] = 'Row ' . ($i + 1) . ': Unit ID ' . $unit->unitid . ' is in the file twice, only the first row is used.'; continue; }
                $seen[$unit->unitid] = true;
                $diff = $this->unitDiff($unit, [
                    'unitname' => $kode, 'floorname' => $this->text($cFloor !== false ? ($r[$cFloor] ?? null) : null), 'unittype' => $this->text($cType !== false ? ($r[$cType] ?? null) : null),
                    'unitsize' => $areaText, 'status' => $this->text($cStatus !== false ? ($r[$cStatus] ?? null) : null),
                    'detail' => $detail,
                ], $types, $acs);
                foreach ($diff['warnings'] as $w) $warnings[] = 'Row ' . ($i + 1) . ' (' . ($unit->unitname ?: $unit->unitcode) . '): ' . $w;
                if ($diff['changes']) $updates[] = ['unit' => $unit] + $diff;
                continue;
            }
            if ($areaText !== null && $area === null) $detail['_area'] = $areaText;
            $rows[] = [
                'ms_site_id' => $mall->id, 'rownum' => $i + 1, 'kode_unit' => $kode, 'floor_text' => $this->text($cFloor !== false ? ($r[$cFloor] ?? null) : null),
                'unittype' => $this->text($cType !== false ? ($r[$cType] ?? null) : null), 'area' => $area, 'status_text' => $this->text($cStatus !== false ? ($r[$cStatus] ?? null) : null),
                'store_name' => $store, 'detail_json' => json_encode($detail, JSON_UNESCAPED_UNICODE),
                'tenant_json' => json_encode($tenant, JSON_UNESCAPED_UNICODE), 'status' => 'P', 'created_user' => $user, 'created_datetime' => $now,
            ];
        }
        abort_if(! $rows && ! $updates, 422, trim('No new units or changes were found for ' . $mall->site_name . ' in this file. ' . implode(' ', array_slice($warnings, 0, 10))));

        // nothing is saved until the user has reviewed the changes on the existing units and ticked them
        if ($updates && ! $request->filled('apply_ids')) {
            return response()->json([
                'confirm' => true, 'new' => count($rows), 'warnings' => $warnings,
                'units' => array_map(fn ($u) => ['id' => $u['unit']->unitid, 'name' => $u['unit']->unitname ?: $u['unit']->unitcode, 'changes' => $u['changes']], $updates),
            ]);
        }
        $picked = array_flip((array) json_decode((string) $request->input('apply_ids', '[]'), true));
        $updates = array_values(array_filter($updates, fn ($u) => isset($picked[$u['unit']->unitid])));
        abort_if(! $rows && ! $updates, 422, 'Nothing was imported.');

        $file = $request->file('file');
        try {
            $gcsPath = $this->gcsUpload($file, 'att-unitimport/' . now()->year);
        } catch (\Throwable $e) {
            report($e);
            abort(500, 'The file could not be saved to storage, nothing was imported. Please try again.');
        }

        $this->db()->transaction(function () use ($mall, $rows, $updates, $file, $gcsPath, $user, $now) {
            $this->db()->table('msunitimportfile')->insert([
                'ms_site_id' => $mall->id, 'file_name' => $file->getClientOriginalName(), 'gcs_path' => $gcsPath,
                'row_count' => count($rows) + count($updates), 'created_user' => $user, 'created_datetime' => $now,
            ]);
            if ($rows) $this->table()->where('ms_site_id', $mall->id)->where('status', 'P')->delete(); // new rows replace the rows still waiting
            foreach (array_chunk($rows, 200) as $chunk) $this->table()->insert($chunk);
            foreach ($updates as $u) $this->applyUnitUpdate($u, $user, $now);
        });
        foreach ($updates as $u) \App\Support\TenantUnit::syncTenantColumns($u['unit']->unitid);

        return response()->json(['ok' => true, 'count' => count($rows), 'updated' => count($updates), 'other_mall' => $other, 'warnings' => array_slice($warnings, 0, 10)]);
    }

    /** What an exported row changes on its Master Unit. A blank cell never erases. */
    private function unitDiff($unit, array $in, array $types, array $acs): array
    {
        $header = []; $detail = []; $changes = []; $warnings = [];
        $change = function (array &$to, string $col, string $label, $new, $old) use (&$changes) {
            $to[$col] = $new;
            $changes[] = ['label' => $label, 'old' => (string) $old, 'new' => (string) $new];
        };
        $labels = collect($this->fieldList($types, $acs))->pluck('l', 'k');

        foreach (['unitname' => ['Kode Unit', 'unitcode', 150], 'floorname' => ['Lantai', 'floorcode', 100]] as $col => [$label, $fallback, $max]) {
            $now = (string) ($unit->$col ?: $unit->$fallback); // the value the export wrote
            if ($in[$col] !== null && $in[$col] !== $now) $change($header, $col, $label, mb_substr($in[$col], 0, $max), $now);
        }
        // the export writes the saved values as they are, so an untouched cell is never reported
        if ($in['unittype'] !== null && strcasecmp($in['unittype'], (string) $unit->unittype) !== 0) {
            [$v, $problem] = $this->check('unittype', $in['unittype'], $types, $acs);
            if ($problem) $warnings[] = 'Type Unit ' . $problem . '.';
            else $change($header, 'unittype', 'Type Unit', $v, $unit->unittype);
        }
        if ($in['unitsize'] !== null) {
            [$v, $problem] = $this->check('area', $in['unitsize'], $types, $acs);
            $old = $unit->unitsize === null ? null : round((float) $unit->unitsize, 2);
            if ($problem) $warnings[] = 'Luas ' . $problem . '.';
            elseif (round($v, 2) !== $old) $change($header, 'unitsize', 'Luas (m2)', round($v, 2), $old);
        }
        if ($in['status'] !== null && $in['status'] !== $unit->unitstatus) {
            [$v, $problem] = $this->check('status', $in['status'], $types, $acs);
            if ($problem) $warnings[] = 'Status ' . $problem . '.';
            elseif ($v !== $unit->unitstatus) {
                if ($unit->tenantid) $warnings[] = 'Status not changed: it follows the tenant of the unit.';
                else $change($header, 'unitstatus', 'Status', $v, $unit->unitstatus);
            }
        }

        $current = $this->detailRow($unit->unitid);
        foreach ($in['detail'] as $col => $raw) {
            $now = $current->$col ?? null;
            if ($now !== null && strcasecmp(trim((string) $now), (string) $raw) === 0) continue;
            [$v, $problem] = $this->check($col, $raw, $types, $acs);
            if ($problem) { $warnings[] = $labels[$col] . ' ' . $problem . '.'; continue; }
            if ($now !== null && is_numeric($now) && (is_int($v) || is_float($v)) && (float) $now === (float) $v) continue;
            $change($detail, $col, $labels[$col], $v, $now);
        }

        return compact('header', 'detail', 'changes', 'warnings');
    }

    /** Saves one confirmed update, with the same history a manual edit leaves. */
    private function applyUnitUpdate(array $u, string $user, $now): void
    {
        $id = $u['unit']->unitid;
        $stamp = ['lastupdate_user' => $user, 'lastupdate_datetime' => $now];
        $before = $this->tracked($u['unit'], $this->detailRow($id));

        $header = $u['header'];
        if (isset($header['unittype'])) $header['unittype_categoryid'] = $this->categoryIdByName('master_unit', $header['unittype']);
        $this->db()->table('msunit')->where('id', $u['unit']->id)->update($header + $stamp);

        $detail = $u['detail'];
        if (isset($detail['ac_type'])) $detail['ac_type_categoryid'] = $this->categoryIdByName('master_AC', $detail['ac_type']);
        if ($detail) {
            if ($this->detailRow($id)) $this->db()->table('msunitdetail')->where('unitid', $id)->update($detail + $stamp);
            else $this->db()->table('msunitdetail')->insert(['unitid' => $id, 'created_user' => $user, 'created_datetime' => $now] + $detail);
        }

        $after = $this->tracked($this->db()->table('msunit')->where('id', $u['unit']->id)->first(), $this->detailRow($id));
        $changes = [];
        foreach ($after as $k => $v) {
            if (($before[$k] ?? null) !== $v) $changes[$k] = [$before[$k] ?? null, $v];
        }
        if ($changes) $this->history($id, $u['header'] ? 'UPDATE' : 'DETAIL', $changes, $after);
    }

    // -------------------------------------------------------------------- data

    private function score(array $row, $lot, string $level): int
    {
        $a = $this->norm(preg_replace('/\b(gudang|store|toko)\b/i', '', (string) $row['store_name']));
        $b = $this->norm(preg_replace('/\b(gudang|store|toko)\b/i', '', (string) $lot->trade_name));
        $s = 0;
        if ($a !== '' && $b !== '') {
            similar_text($a, $b, $pct);
            $s += $pct * 0.65;
            if (min(strlen($a), strlen($b)) >= 4 && (str_contains($a, $b) || str_contains($b, $a))) $s += 20;
        }
        if (trim($lot->level_no) === $level) $s += 20;
        $x = (float) $row['area']; $y = (float) $lot->area;
        // area: the closer the better; an IFCA area of 1 m2 is only a placeholder, so it earns nothing
        if ($x > 5 && $y > 5) $s += (1 - min(1, abs($x - $y) / max($x, $y))) * 12;
        $s -= 6; // keeps a perfect name + floor + area at 100 while a name-only tie loses to the lot with the right area

        return (int) round(min(100, $s));
    }

    public function rows(Request $request)
    {
        $this->authorizeImport();
        $mall = $this->mallOrFail($request->query('site_id'));
        $lots = $this->ifcaLots($mall, '');
        $usedUnits = $this->db()->table('msunit')->where('status', 'A')->where('siteid', trim((string) $mall->tenancy_site_id))->pluck('unitid')->flip();
        $rows = $this->table()->where('ms_site_id', $mall->id)->orderBy('rownum')->get();
        $taken = $rows->where('status', 'P')->whereNotNull('matched_lot')->pluck('id', 'matched_lot');

        $types = $this->unitTypes(); $acs = $this->categories('master_AC');

        $out = [];
        foreach ($rows as $r) {
            $arr = (array) $r;
            [, $typed, $problems] = $this->rowCheck($r, $types, $acs);
            $sug = [];
            if ($r->status === 'P' && ! $r->matched_lot && ! $r->manual) {
                $level = $this->ifcaLevel($r->floor_text);
                foreach ($lots as $code => $lot) {
                    if ($usedUnits->has($code)) continue;
                    $sug[] = [$this->score($arr, $lot, $level), $code, $lot];
                }
                usort($sug, fn ($p, $q) => $q[0] <=> $p[0]);
                $sug = array_map(fn ($s) => ['lot' => $s[1], 'score' => $s[0], 'trade' => $s[2]->trade_name, 'level' => trim($s[2]->level_no), 'area' => $s[2]->area], array_slice($sug, 0, 3));
                $sug = array_values(array_filter($sug, fn ($s) => $s['score'] >= 35));
            }
            $out[] = [
                'id' => $r->id, 'rownum' => $r->rownum, 'kode' => $r->kode_unit, 'floor' => $r->floor_text, 'type' => $r->unittype, 'area' => $r->area,
                'status_text' => $r->status_text, 'store' => $r->store_name, 'tenant' => json_decode($r->tenant_json ?: '{}', true),
                'typed' => $typed, 'problems' => $r->status === 'P' ? (object) $problems : (object) [],
                'lot' => $r->matched_lot, 'manual' => (bool) $r->manual, 'state' => $r->status, 'unitid' => $r->unitid, 'note' => $r->note, 'suggest' => $sug,
            ];
        }

        return response()->json([
            'rows' => $out,
            'fields' => $this->fieldList($types, $acs),
            'lots' => collect($lots)->map(fn ($l, $code) => [
                'lot' => $code, 'level' => trim($l->level_no), 'trade' => $l->trade_name, 'area' => $l->area,
                'used' => $usedUnits->has($code), 'row' => $taken[$code] ?? null,
            ])->values(),
        ]);
    }

    // ------------------------------------------------------------------- match

    public function matchRow(Request $request, int $id)
    {
        $this->authorizeImport();
        $request->validate(['lot' => ['nullable', 'string', 'max:50'], 'manual' => ['nullable', 'boolean']]);
        $row = $this->table()->where('id', $id)->where('status', 'P')->first();
        abort_unless($row, 404);
        $mall = $this->mallOrFail($row->ms_site_id);

        $lot = trim((string) $request->lot);
        if ($lot !== '') {
            abort_unless(isset($this->ifcaLots($mall, '')[$lot]), 422, 'This lot does not exist in IFCA for this mall.');
            abort_if($this->db()->table('msunit')->where('status', 'A')->where('unitid', $lot)->exists(), 422, 'A Master Unit already exists for this lot.');
            abort_if($this->table()->where('ms_site_id', $row->ms_site_id)->where('status', 'P')->where('matched_lot', $lot)->where('id', '<>', $id)->exists(), 422, 'This lot is already matched to another row.');
        }
        $this->table()->where('id', $id)->update([
            'matched_lot' => $lot !== '' ? $lot : null, 'manual' => $lot === '' && $request->boolean('manual') ? 1 : 0,
            'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    /** Remove one waiting row (e.g. a duplicate in the sheet). Rows already created or skipped stay as the record. */
    public function deleteRow(int $id)
    {
        $this->authorizeImport();
        $row = $this->table()->where('id', $id)->where('status', 'P')->first();
        abort_unless($row, 404);
        $this->mallOrFail($row->ms_site_id);
        $this->table()->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    /** Accept the best suggestion of every unmatched row whose score is at least min (a lot is given to one row only). */
    public function accept(Request $request)
    {
        $this->authorizeImport();
        $request->validate(['site_id' => ['required', 'integer'], 'min' => ['required', 'integer', 'min:40', 'max:100']]);
        $mall = $this->mallOrFail($request->site_id);
        $lots = $this->ifcaLots($mall, '');
        $used = $this->db()->table('msunit')->where('status', 'A')->where('siteid', trim((string) $mall->tenancy_site_id))->pluck('unitid')->flip()->all();
        $rows = $this->table()->where('ms_site_id', $mall->id)->where('status', 'P')->orderBy('rownum')->get();
        foreach ($rows as $r) if ($r->matched_lot) $used[$r->matched_lot] = true;

        $cands = [];
        foreach ($rows->filter(fn ($r) => ! $r->matched_lot && ! $r->manual) as $r) {
            $level = $this->ifcaLevel($r->floor_text);
            foreach ($lots as $code => $lot) {
                if (isset($used[$code])) continue;
                $s = $this->score((array) $r, $lot, $level);
                if ($s >= (int) $request->min) $cands[] = [$s, $r->id, $code];
            }
        }
        usort($cands, fn ($a, $b) => $b[0] <=> $a[0]);
        $doneRow = []; $count = 0;
        foreach ($cands as [$s, $rid, $code]) {
            if (isset($doneRow[$rid]) || isset($used[$code])) continue;
            $doneRow[$rid] = true; $used[$code] = true; $count++;
            $this->table()->where('id', $rid)->update(['matched_lot' => $code, 'lastupdate_user' => Auth::user()->username, 'lastupdate_datetime' => now()]);
        }

        return response()->json(['ok' => true, 'count' => $count]);
    }

    public function clear(Request $request)
    {
        $this->authorizeImport();
        $request->validate(['site_id' => ['required', 'integer']]);
        $this->table()->where('ms_site_id', $this->mallOrFail($request->site_id)->id)->where('status', 'P')->delete();

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ create

    public function createUnits(Request $request)
    {
        $this->authorizeImport();
        $request->validate(['site_id' => ['required', 'integer']]);
        $mall = $this->mallOrFail($request->site_id);
        abort_if(trim((string) $mall->tenancy_site_id) === '', 422, 'This mall is not linked to a tenancy site yet (Master Site).');
        $lots = $this->ifcaLots($mall, '');
        $rows = $this->table()->where('ms_site_id', $mall->id)->where('status', 'P')->where(fn ($q) => $q->whereNotNull('matched_lot')->orWhere('manual', 1))->orderBy('rownum')->get();
        $user = Auth::user()->username;
        $types = $this->unitTypes();
        $acs = $this->categories('master_AC');
        $made = 0; $skipped = 0; $held = 0;

        foreach ($rows as $r) {
            $lot = $r->matched_lot ? ($lots[$r->matched_lot] ?? null) : null;
            $note = null;
            if ($r->matched_lot && ! $lot) $note = 'IFCA lot no longer exists.';
            elseif ($lot && $this->db()->table('msunit')->where('status', 'A')->where('unitid', trim($lot->lot_no))->exists()) $note = 'A Master Unit already exists for this lot.';
            if ($note) {
                $this->table()->where('id', $r->id)->update(['status' => 'S', 'note' => $note]);
                $skipped++;
                continue;
            }

            [$values, , $problems] = $this->rowCheck($r, $types, $acs);
            if ($problems) { $held++; continue; } // stays waiting until corrected or cleared in the row details
            $data = [
                '_mall' => $mall, '_lot' => $lot, 'floorname' => $r->floor_text ?: ($lot ? trim($lot->level_no) : 'FLOOR'),
                'unitname' => $r->kode_unit ?: $r->store_name ?: 'UNIT', 'unittype' => $values['unittype'],
                'detail' => array_intersect_key($values, self::DETAIL),
                'unitsize' => $values['area'] ?? ($lot->area ?? null),
            ];
            if (! $lot) {
                $base = 'MAN-' . trim((string) $mall->tenancy_site_id) . '-' . substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $data['unitname'])) ?: 'UNIT', 0, 30);
                $code = $base;
                for ($n = 2; $this->db()->table('msunit')->where('unitid', $code)->exists(); $n++) $code = $base . '-' . $n;
                $data['unitcode'] = $code;
                $data['floorcode'] = substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $data['floorname'])) ?: 'FLOOR', 0, 20);
            }
            $status = $values['status'] ?? 'VACANT'; // only a blank status reaches the default
            $now = now();

            $id = $this->db()->transaction(function () use ($data, $user, $now, $status, $r) {
                $id = trim($data['_lot'] ? $data['_lot']->lot_no : $data['unitcode']);
                $row = $this->ifcaColumns($data + ['unitcode' => $id]) + $this->editColumns($data) + ($data['_lot'] ? [] : ['store_name' => $r->store_name]); // the store name helps matching the unit to IFCA later
                if ($this->db()->table('msunit')->where('unitid', $id)->exists()) { // an earlier deleted unit comes back under the same id
                    $this->db()->table('msunit')->where('unitid', $id)->update($row + ['tenantid' => null, 'unitstatus' => $status, 'status' => 'A', 'lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
                } else {
                    $this->db()->table('msunit')->insert(['unitid' => $id] + $row + ['unitstatus' => $status, 'status' => 'A', 'created_user' => $user, 'created_datetime' => $now]);
                }
                $detail = $this->detailColumns($data);
                if ($this->detailRow($id)) {
                    $this->db()->table('msunitdetail')->where('unitid', $id)->update($detail + ['lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
                } else {
                    $this->db()->table('msunitdetail')->insert(['unitid' => $id, 'created_user' => $user, 'created_datetime' => $now] + $detail);
                }
                $this->history($id, 'CREATE', null, $this->tracked($this->db()->table('msunit')->where('unitid', $id)->first(), $this->detailRow($id)));

                return $id;
            });
            $this->table()->where('id', $r->id)->update(['status' => 'D', 'unitid' => $id, 'note' => null, 'lastupdate_user' => $user, 'lastupdate_datetime' => $now]);
            $made++;
        }

        return response()->json(['ok' => true, 'made' => $made, 'skipped' => $skipped, 'held' => $held]);
    }
}
