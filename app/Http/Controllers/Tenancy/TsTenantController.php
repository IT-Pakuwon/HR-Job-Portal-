<?php

namespace App\Http\Controllers\Tenancy;

use App\Http\Controllers\Controller;
use App\Models\Tenancy\TsCategory;
use App\Models\Tenancy\TsLocation;
use App\Models\Tenancy\TsTenant;
use App\Models\Tenancy\TsTenantCompany;
use App\Support\Countries;
use App\Support\TenantHistory;
use App\Support\TenantRelationScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Tenancy\TsTenantCorrespondent;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TsTenantController extends Controller
{
    private const DETAIL_FIELDS = ['unittype', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan', 'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact'];

    public function json()
    {
        $tenants = TsTenant::with([
                'tenantCompany:id,tenantcompanyname',
                'categories:mscategory.id,mscategory.name',
            ])
            ->select(['id', 'tenantid', 'storename', 'tenantcompanyid', 'siteid', 'unitid', 'picname', 'picphone', 'picemail', 'trpicname', 'trpicphone', 'trpicemail', 'status',
                'unittype', 'typestatus', 'brandorigin', 'brandtype', 'perusahaan',
                'perusahaan_alamat', 'lessee_name', 'lessee_phone', 'lessee_email', 'lessee_contact'])
            ->withCount('correspondents')
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->orderByDesc('id')
            ->get();

        $this->attachUnits($tenants);

        return response()->json(['data' => $tenants]);
    }

    /**
     * Excel of the tenants shown in the list (the screen posts their ids), in the layout of the unit import template plus
     * Tenant ID / Unit ID, so the units can be checked and matched.
     */
    public function export(Request $request)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->input('ids'))));
        $tenants = TsTenant::with(['categories:mscategory.id,mscategory.name', 'correspondents.type'])
            ->whereIn('id', $ids ?: [0])
            ->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()))
            ->orderBy('siteid')->orderBy('storename')->get();

        $units = DB::connection('mysql5')->table('msunit')->whereIn('unitid', $tenants->pluck('unitid')->filter()->unique()->values()->all())->get()->keyBy('unitid');
        $statuses = ['VACANT' => 'Vacant', 'FITOUT' => 'Under Fit Out', 'OPERATIONAL' => 'Operational', 'PULLOUT' => 'Pull Out', 'RENOVASI' => 'Renovasi', 'FUTURE' => 'Future Tenant'];

        $book = $this->buildTemplate($this->importMalls()->pluck('v')->all());
        $sheet = $book->getSheetByName('Data');
        $headers = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0];
        // the unit columns come from Master Unit, for checking only; their names must not match any import header
        foreach (['Type Unit (Master Unit)', 'Luas Unit (m2)', 'Status Unit (Master Unit)', 'Tenant ID', 'Unit ID'] as $extra) {
            $headers[] = $extra;
            $letter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->setCellValue($letter . '1', $extra);
            $sheet->getColumnDimension($letter)->setWidth(22);
            $sheet->getStyle($letter . '1')->getFont()->setBold(true);
        }

        $leases = DB::connection('mysql5')->table('mstenantlease')->whereIn('tenantid', $tenants->pluck('tenantid')->filter()->values()->all())
            ->where('is_current', 1)->where('status', 'A')->get()->keyBy('tenantid');
        $date = fn ($v) => $v ? substr((string) $v, 0, 10) : null;

        $n = 1;
        foreach ($tenants as $t) {
            $n++;
            $u = $units[$t->unitid] ?? null;
            $contact = fn (string $type) => $t->correspondents->filter(fn ($c) => strcasecmp((string) optional($c->type)->name, $type) === 0);
            // blanks are kept so the n-th name, phone and email stay the same person
            $join = fn ($list, string $col) => $list->pluck($col)->filter()->isEmpty() ? '' : $list->map(fn ($c) => trim((string) $c->$col))->implode(' / ');
            $lease = $leases[$t->tenantid] ?? null;
            $manager = $contact('Manager / Operational');
            $marketing = $contact('Marketing');
            $row = [
                'Mall' => trim((string) ($u->siteid ?? $t->siteid)),
                'Kode Unit' => $u ? ($u->unitname ?: $u->unitcode) : $t->getRawOriginal('unit'),
                'Lantai' => $u ? ($u->floorname ?: $u->floorcode) : null,
                'Type Unit (Master Unit)' => $u->unittype ?? null,
                'Luas Unit (m2)' => $u && $u->unitsize !== null ? (float) $u->unitsize : null,
                'Status Unit (Master Unit)' => $u ? ($statuses[$u->unitstatus] ?? $u->unitstatus) : null,
                'Nama Toko' => $t->storename,
                'Tanggal Mulai Sewa' => $date($lease->lease_start ?? null),
                'Tanggal Selesai Sewa' => $date($lease->lease_end ?? null),
                'Periode Sewa (Bulan)' => $lease->lease_months ?? null,
                'Nomor Memo' => $lease->memo_no ?? null,
                'Tanggal Memo' => $date($lease->memo_date ?? null),
                'Tanggal Serah Terima' => $date($lease->handover_date ?? null),
                'Category' => $t->categories->pluck('name')->implode('; '),
                'Tenant Type' => $t->unittype,
                'Type Status' => $t->typestatus,
                'Nama TR PIC' => $t->trpicname, 'Telepon TR PIC' => $t->trpicphone, 'Email TR PIC' => $t->trpicemail,
                'Brand Origin' => $t->brandorigin,
                'Brand Type' => $t->brandtype,
                'Nama Perusahaan (PT)' => $t->perusahaan,
                'Alamat Perusahaan' => $t->perusahaan_alamat,
                'Nama Penyewa' => $t->lessee_name,
                'Telpon Penyewa' => $t->lessee_phone,
                'Email Penyewa' => $t->lessee_email,
                'Contact Person Penyewa' => $t->lessee_contact,
                'Manager / Kepala Toko' => $join($manager, 'name'), 'Telepon Manager' => $join($manager, 'phone'), 'Email Manager' => $join($manager, 'email'),
                'Marketing' => $join($marketing, 'name'), 'Telepon Marketing' => $join($marketing, 'phone'), 'Email Marketing' => $join($marketing, 'email'),
                'Nama PIC' => $t->picname, 'Telepon PIC' => $t->picphone, 'Email PIC' => $t->picemail,
                'Tenant ID' => $t->tenantid, 'Unit ID' => $u->unitid ?? null,
            ];
            foreach ($headers as $i => $h) {
                if (($v = $row[$h] ?? null) === null || $v === '') continue;
                // always text: phone numbers keep their zeros and nothing typed by a user runs as a formula
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . $n, (string) $v, DataType::TYPE_STRING);
            }
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'Master_Tenant_' . now()->format('Ymd_His') . '.xlsx');
    }

    // ------------------------------------------------------------ Excel import (page: pick mall, upload, match the units, apply)

    /** Import contacts: correspondent type => [name, phone, email] headers of the sheet. */
    private const IMPORT_CONTACTS = [
        'Manager / Operational' => ['managerkepalatoko', 'teleponmanager', 'emailmanager'],
        'Marketing'             => ['marketing', 'teleponmarketing', 'emailmarketing'],
    ];

    /** Other header names of a tenant list => the header of the template. */
    private const IMPORT_ALIASES = [
        'tenantname' => 'namatoko', 'storename' => 'namatoko', 'unitno' => 'kodeunit', 'floor' => 'lantai',
        'unitstatus' => 'tenanttype', 'kategoristatus' => 'typestatus', 'perusahaan' => 'namaperusahaanpt',
    ];

    /** mstenant field => sheet header, for the plain text fields. */
    private const IMPORT_TEXT = [
        'storename' => 'namatoko', 'perusahaan' => 'namaperusahaanpt', 'perusahaan_alamat' => 'alamatperusahaan',
        'lessee_name' => 'namapenyewa', 'lessee_phone' => 'telponpenyewa', 'lessee_email' => 'emailpenyewa', 'lessee_contact' => 'contactpersonpenyewa',
        'picname' => 'namapic', 'picphone' => 'teleponpic', 'picemail' => 'emailpic',
        'trpicname' => 'namatrpic', 'trpicphone' => 'telepontrpic', 'trpicemail' => 'emailtrpic',
    ];

    private const IMPORT_LEASE = [
        'lease_start' => 'tanggalmulaisewa', 'lease_end' => 'tanggalselesaisewa', 'lease_months' => 'periodesewabulan',
        'memo_no' => 'nomormemo', 'memo_date' => 'tanggalmemo', 'handover_date' => 'tanggalserahterima',
    ];

    private const IMPORT_LABEL = [
        'storename' => 'Store Name', 'perusahaan' => 'Company', 'perusahaan_alamat' => 'Company Address', 'unittype' => 'Type', 'typestatus' => 'Type Status',
        'brandtype' => 'Brand Type', 'brandorigin' => 'Brand Origin', 'lessee_name' => 'Lessee', 'lessee_phone' => 'Lessee Phone', 'lessee_email' => 'Lessee Email',
        'lessee_contact' => 'Lessee Contact', 'picname' => 'PIC', 'picphone' => 'PIC Phone', 'picemail' => 'PIC Email', 'trpicname' => 'TR PIC',
        'trpicphone' => 'TR PIC Phone', 'trpicemail' => 'TR PIC Email', 'categories' => 'Category',
    ];

    private function importMalls()
    {
        $sites = TenantRelationScope::siteIds();

        return DB::connection('pgsql')->table('ms_site')->where('status', 'A')->where('site_fitout', true)->whereNotNull('tenancy_site_id')->orderBy('site_name')
            ->get(['site_name', 'tenancy_site_id'])
            ->map(fn ($m) => ['v' => trim((string) $m->tenancy_site_id), 'l' => $m->site_name])
            ->filter(fn ($m) => $m['v'] !== '' && ($sites === null || in_array($m['v'], array_map('trim', $sites), true)))->values();
    }

    public function importTemplate()
    {
        $book = $this->buildTemplate($this->importMalls()->pluck('v')->all());

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'Template_Master_Tenant.xlsx');
    }

    /** The Master Tenant template: mstenant, its lease and its correspondents. Mall + Kode Unit + Lantai only find the Master Unit. */
    public function buildTemplate(array $mallCodes): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        // header => [color, how to fill, example, dropdown values, free text allowed]
        $unit = 'FFDBEAFE'; $tenant = 'FFDCFCE7'; $lease = 'FFF3E8FF'; $contact = 'FFFEF9C3';
        $categories = TsCategory::where('type', TsTenant::CATEGORY_TYPE)->where('status', 'A')->orderBy('name')->pluck('name')->all();

        return TsUnitImportController::workbook([
            'Mall' => [$unit, 'Kode mall, pilih dari daftar. ' . TsUnitImportController::mallHint($mallCodes), '', $mallCodes],
            'Kode Unit' => [$unit, 'Wajib untuk tenant baru. Harus sama dengan unit di Master Unit.', 'L-108'],
            'Lantai' => [$unit, 'LG, UG, GF, B1, L1, L2, ...', 'LG'],
            'Nama Toko' => [$tenant, 'Wajib.', 'Contoh Store'],
            'Category' => [$tenant, 'Pilih dari daftar. Lebih dari satu: pisahkan dengan titik koma (;).', 'Food & Beverages', $categories, true],
            'Brand Type' => [$tenant, 'Pilih dari daftar.', 'Local', TsTenant::BRAND_TYPES],
            'Brand Origin' => [$tenant, 'Negara asal brand. Pilih dari daftar.', '', array_merge([Countries::HOME], Countries::FOREIGN)],
            'Tenant Type' => [$tenant, 'Tipe tenant saat ini. Pilih dari daftar.', 'Operational', $this->unitTypes()->all()],
            'Type Status' => [$tenant, 'Untuk Under Fit Out: Relokasi / Tenant Upcoming. Untuk Operational: Tenant Baru Buka / Buka Setelah Renovasi / Buka Setelah Relokasi.', ''],
            'Nama PIC' => [$contact, 'PIC tenant.', 'Sari'],
            'Telepon PIC' => [$contact, 'Ketik sebagai teks.', '081200000003'],
            'Email PIC' => [$contact, '', 'sari@contoh.co.id'],
            'Nama TR PIC' => [$contact, 'PIC Tenant Relation.', ''],
            'Telepon TR PIC' => [$contact, 'Ketik sebagai teks.', ''],
            'Email TR PIC' => [$contact, '', ''],
            'Nama Perusahaan (PT)' => [$tenant, 'Kosong: memakai nama toko.', 'PT Contoh Indonesia'],
            'Alamat Perusahaan' => [$tenant, '', 'Jl. Contoh No. 1, Jakarta'],
            'Nama Penyewa' => [$tenant, '', 'Bpk. Andi'],
            'Telpon Penyewa' => [$tenant, 'Ketik sebagai teks, diawali 0.', '081200000000'],
            'Email Penyewa' => [$tenant, '', 'andi@contoh.co.id'],
            'Contact Person Penyewa' => [$tenant, '', 'Ibu Sari'],
            'Tanggal Mulai Sewa' => [$lease, 'Format YYYY-MM-DD. Data sewa hanya untuk tenant baru.', '2026-01-01'],
            'Tanggal Selesai Sewa' => [$lease, 'Format YYYY-MM-DD.', '2028-12-31'],
            'Periode Sewa (Bulan)' => [$lease, 'Angka.', '36'],
            'Nomor Memo' => [$lease, '', ''],
            'Tanggal Memo' => [$lease, 'Format YYYY-MM-DD.', ''],
            'Tanggal Serah Terima' => [$lease, 'Format YYYY-MM-DD.', ''],
            'Manager / Kepala Toko' => [$contact, 'Nama. Menjadi Correspondent: Manager / Operational.', 'Budi'],
            'Telepon Manager' => [$contact, 'Ketik sebagai teks.', '081200000001'],
            'Email Manager' => [$contact, 'Wajib agar contact tersimpan.', 'budi@contoh.co.id'],
            'Marketing' => [$contact, 'Nama. Menjadi Correspondent: Marketing.', 'Rina'],
            'Telepon Marketing' => [$contact, 'Ketik sebagai teks.', '081200000002'],
            'Email Marketing' => [$contact, 'Wajib agar contact tersimpan.', 'rina@contoh.co.id'],
        ]);
    }

    public function importPage()
    {
        return view('pages.tenancy.tenant-import', ['mallOpts' => $this->importMalls(), 'countries' => array_merge([Countries::HOME], Countries::FOREIGN)]);
    }

    private function correspondentTypes()
    {
        return TsCategory::where('type', TsTenantCorrespondent::TYPE_CATEGORY)->where('status', 'A')->get(['id', 'name']);
    }

    private function scopedTenants()
    {
        return TsTenant::query()->when(TenantRelationScope::siteIds() !== null, fn ($q) => $q->whereIn('siteid', TenantRelationScope::siteIds()));
    }

    private function importNorm($v): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower((string) $v));
    }

    /** Category names found in a cell. The names contain commas themselves, so they are looked up, longest first. */
    private function importCategories(string $cell, $names): array
    {
        $found = [];
        foreach ($names->sortByDesc(fn ($n) => strlen($n)) as $name) {
            if (stripos($cell, $name) !== false) {
                $found[] = $name;
                $cell = str_ireplace($name, ' ', $cell);
            }
        }

        return $found;
    }

    private function importUnits(string $site): array
    {
        return DB::connection('mysql5')->table('msunit')->where('status', 'A')->where('siteid', $site)->orderBy('floorcode')->orderBy('unitcode')
            ->get(['unitid', 'unitcode', 'unitname', 'floorcode', 'floorname', 'ifca_trade_name', 'tenantid'])
            ->map(fn ($u) => [
                'id' => (string) $u->unitid, 'code' => (string) ($u->unitname ?: $u->unitcode), 'ifca' => (string) $u->unitcode, 'floor' => $u->floorname ?: $u->floorcode, 'floorcode' => $u->floorcode,
                'trade' => $u->ifca_trade_name, 'used' => (bool) $u->tenantid,
            ])->all();
    }

    /**
     * Reads the Excel (export, template or a tenant list) and returns one row per tenant: new or existing, the fields that would
     * be written, the unit it can take and the new correspondents. Nothing is saved here.
     */
    public function importPreview(Request $request)
    {
        $request->validate(['site' => ['required', 'string', 'max:10'], 'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240']]);
        $mall = $this->importMalls()->firstWhere('v', $request->site);
        abort_unless($mall, 422, 'Select a mall.');
        $site = $mall['v'];

        $sheet = Excel::toArray(new class {}, $request->file('file'))[0] ?? [];
        $map = array_map(fn ($h) => self::IMPORT_ALIASES[$this->importNorm($h)] ?? $this->importNorm($h), $sheet[0] ?? []);
        abort_unless(in_array('namatoko', $map, true), 422, 'The first row must be the headers, with "Nama Toko" or "Tenant Name".');

        $types = $this->correspondentTypes();
        $unitTypes = $this->unitTypes();
        $categories = TsCategory::where('type', TsTenant::CATEGORY_TYPE)->where('status', 'A')->pluck('name');
        $units = [$site => $this->importUnits($site)];
        $out = [];
        $claimed = [];

        foreach (array_slice($sheet, 1, null, true) as $i => $r) {
            $get = function (string $key) use ($map, $r) {
                $c = array_search($key, $map, true);

                return $c === false ? '' : trim((string) ($r[$c] ?? ''), " \t\n\r\"");
            };
            $store = $get('namatoko');
            $code = $get('tenantid');
            if ($store === '' && $code === '') continue;
            $mallCell = $get('mall');
            if ($code === '' && $mallCell !== '' && strcasecmp($mallCell, $mall['l']) !== 0 && strcasecmp($mallCell, $mall['v']) !== 0) continue;

            $row = [
                'row' => $i + 1, 'id' => null, 'tenant' => $store, 'kode' => $get('kodeunit'), 'floor' => $get('lantai'), 'site' => $site,
                'current' => null, 'can_link' => false, 'skip' => false, 'unit_id' => null, 'suggest' => [], 'contacts' => [], 'data' => [], 'changes' => [], 'problems' => [],
            ];

            // ---- the field values
            $data = [];
            foreach (self::IMPORT_TEXT as $field => $head) {
                $v = $get($head);
                if ($v === '') continue;
                if (str_ends_with($field, 'email')) {
                    $v = trim(explode('/', $v)[0]);
                    if (! filter_var($v, FILTER_VALIDATE_EMAIL)) { $row['problems'][] = self::IMPORT_LABEL[$field] . ' is not a valid email.'; continue; }
                } elseif (str_ends_with($field, 'phone')) {
                    $v = trim(mb_substr(preg_replace('/[^0-9+\-\s()]/', '', explode('/', $v)[0]), 0, 30));
                    if ($v === '') continue;
                }
                $data[$field] = mb_substr($v, 0, $field === 'perusahaan_alamat' ? 1000 : ($field === 'storename' || $field === 'perusahaan' ? 255 : 100));
            }

            $typeText = $get('tenanttype') ?: $get('status');
            $statusText = $get('typestatus');
            $type = match ($this->importNorm($typeText)) {
                'fitout', 'underfitout' => TsTenant::FIT_OUT_TYPE,
                'occupied', 'operational' => TsTenant::OCCUPIED_TYPE,
                'futuretenant' => TsTenant::FUTURE_TYPE,
                default => $unitTypes->first(fn ($t) => $this->importNorm($t) === $this->importNorm($typeText)),
            };
            if ($this->importNorm($statusText) === 'renovasi') { $type = TsTenant::RENOVASI_TYPE; $statusText = ''; }
            if ($type && $unitTypes->contains($type)) $data['unittype'] = $type;
            elseif ($typeText !== '') $row['problems'][] = 'Type "' . $typeText . '" is not in the Tenant Type list.';
            if ($statusText !== '') {
                $match = collect(TsTenant::TYPE_STATUSES[$data['unittype'] ?? ''] ?? [])->first(fn ($s) => $this->importNorm($s) === $this->importNorm($statusText));
                if ($match) $data['typestatus'] = $match;
                elseif ($this->importNorm($statusText) !== 'pullout') $row['problems'][] = 'Type Status "' . $statusText . '" does not fit the Type.';
            }

            $brandType = collect(TsTenant::BRAND_TYPES)->first(fn ($b) => strcasecmp($b, $get('brandtype')) === 0);
            $origin = $get('brandorigin');
            if ($brandType) {
                $data['brandtype'] = $brandType;
                if ($brandType === 'Local') $data['brandorigin'] = Countries::HOME;
                elseif (in_array($origin, Countries::FOREIGN, true)) $data['brandorigin'] = $origin;
                elseif ($origin !== '') {
                    $row['problems'][] = 'Brand Origin "' . $origin . '" does not fit ' . $brandType . ': pick the country.';
                    $row['origin_issue'] = true; // the page shows a country picker for this row
                }
            }
            if (($cell = $get('category')) !== '') {
                $names = $this->importCategories($cell, $categories);
                if ($names) $data['categories'] = $names;
                else $row['problems'][] = 'Category "' . $cell . '" is not in the list.';
            }

            // ---- new or existing tenant
            $tenant = null;
            if ($code !== '') {
                $tenant = $this->scopedTenants()->where('tenantid', $code)->first();
                if (! $tenant) { $row['problems'][] = 'Tenant ID not found.'; $row['skip'] = true; $out[] = $row; continue; }
            } else {
                $same = $this->scopedTenants()->where('siteid', $site)->where('storename', $store)->where('status', '<>', 'X')->get();
                if ($same->count() === 1) $tenant = $same->first();
                elseif ($same->count() > 1) { $row['problems'][] = 'Several tenants have this name: put the Tenant ID in the file.'; $row['skip'] = true; $out[] = $row; continue; }
            }

            // a Vacant / Pull Out tenant is saved with status V, like on the tenant form, so it needs the same right
            if ($this->importNorm($statusText) === 'pullout' && empty($data['unittype'])) $data['unittype'] = TsTenant::PULL_OUT_TYPE;
            if (in_array($data['unittype'] ?? null, [TsTenant::VACANT_TYPE, TsTenant::PULL_OUT_TYPE], true) && ! self::canSetVacant()) {
                $row['problems'][] = 'Only Tenant Relation or an admin can import Vacant / Pull Out rows.';
                $row['skip'] = true;
                $out[] = $row;
                continue;
            }

            $unitId = $get('unitid');
            if ($tenant) {
                $row['id'] = $tenant->id;
                $row['tenant'] = $tenant->storename;
                $row['site'] = trim((string) $tenant->siteid);
                $units[$row['site']] ??= $this->importUnits($row['site']);
                // only what differs is written; a blank cell never erases
                foreach ($data as $field => $v) {
                    $now = $field === 'categories' ? $tenant->categories()->pluck('mscategory.name')->all() : (string) $tenant->getAttribute($field);
                    $same = $field === 'categories' ? (! array_diff($v, $now) && ! array_diff($now, $v)) : $now === (string) $v;
                    if ($same) unset($data[$field]);
                }
                if ($tenant->unitid) {
                    $mine = collect($units[$row['site']])->firstWhere('id', (string) $tenant->unitid);
                    $row['current'] = $mine['code'] ?? $tenant->unitid;
                } elseif (! in_array($tenant->status, ['X', 'V'], true)) {
                    $row['can_link'] = true;
                }
            } else {
                $row['can_link'] = true;
                if ($store === '') { $row['problems'][] = 'No store name.'; $row['skip'] = true; }
                // lease data is written for new tenants only
                foreach (self::IMPORT_LEASE as $field => $head) {
                    $v = $get($head);
                    if ($v === '') continue;
                    $ok = match ($field) {
                        'lease_months' => ctype_digit($v) && $v >= 1 && $v <= 600,
                        'memo_no' => mb_strlen($v) <= 60,
                        default => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $v),
                    };
                    if ($ok) $data[$field] = $v;
                    else $row['problems'][] = 'Lease "' . $head . '" not read (dates as YYYY-MM-DD).';
                }
            }

            if ($row['can_link'] && ! $row['skip']) {
                // the exact code is picked; otherwise the closest by code and store name are suggested
                $future = ($data['unittype'] ?? $tenant?->unittype) === TsTenant::FUTURE_TYPE;
                $free = collect($units[$row['site']])->reject(fn ($u) => ($u['used'] && ! $future) || isset($claimed[$u['id']]));
                $exact = $free->filter(fn ($u) => ($unitId !== '' && $u['id'] === $unitId)
                    || ($unitId === '' && $row['kode'] !== '' && (strcasecmp($u['code'], $row['kode']) === 0 || strcasecmp($u['ifca'], $row['kode']) === 0)));
                // the same code on several floors: the floor of the row decides
                if ($exact->count() > 1 && $row['floor'] !== '') {
                    $level = fn ($f) => preg_match('/^(?:L|0)?0*(\d+)$/i', trim((string) $f), $m) ? $m[1] : strtoupper(trim((string) $f));
                    $exact = $exact->filter(fn ($u) => in_array($level($row['floor']), [$level($u['floor']), $level($u['floorcode'])], true));
                }
                if ($exact->count() === 1) {
                    $row['unit_id'] = $exact->first()['id'];
                    $claimed[$row['unit_id']] = true;
                }
                $row['suggest'] = $free->map(function ($u) use ($row) {
                    similar_text($this->importNorm($row['kode']), $this->importNorm($u['code']), $byCode);
                    similar_text($this->importNorm($row['tenant']), $this->importNorm($u['trade']), $byName);

                    return ['id' => $u['id'], 'score' => (int) round(max($row['kode'] !== '' ? $byCode : 0, $byName))];
                })->filter(fn ($s) => $s['score'] >= 50)->sortByDesc('score')->take(3)->values()->all();
            }

            foreach (self::IMPORT_CONTACTS as $typeName => [$n, $p, $e]) {
                if ($get($e) === '') {
                    if ($get($n) !== '' || $get($p) !== '') $row['problems'][] = $typeName . ': no email, contact not added.';
                    continue;
                }
                $ctype = $types->first(fn ($t) => strcasecmp($t->name, $typeName) === 0);
                if (! $ctype) continue;
                $split = fn (string $v) => preg_split('#(?:^|\s)/(?:\s|$)#', $v); // keeps empty places, also at the start or end
                $names = $split($get($n));
                $phones = $split($get($p));
                foreach ($split($get($e)) as $k => $email) {
                    $email = trim($email, " \t\n\r\"");
                    if ($email === '') continue;
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) { $row['problems'][] = $typeName . ': "' . $email . '" is not a valid email.'; continue; }
                    if ($tenant && $tenant->correspondents()->where('categoryid', $ctype->id)->where('email', $email)->exists()) continue;
                    $row['contacts'][] = [
                        'type' => $typeName, 'email' => $email,
                        'name' => mb_substr(trim($names[$k] ?? ''), 0, 100), 'phone' => mb_substr(trim($phones[$k] ?? ''), 0, 30),
                    ];
                }
            }

            $row['data'] = (object) $data;
            foreach ($data as $field => $v) {
                if (isset(self::IMPORT_LABEL[$field])) $row['changes'][] = self::IMPORT_LABEL[$field] . ': ' . (is_array($v) ? implode('; ', $v) : $v);
            }
            $out[] = $row;
        }

        return response()->json(['rows' => $out, 'units' => (object) $units]);
    }

    /** Saves the confirmed rows: creates the new tenants (on their unit) and updates the existing ones. */
    public function importApply(Request $request)
    {
        $fieldRules = [];
        foreach (array_keys(self::IMPORT_TEXT) as $f) $fieldRules['rows.*.data.' . $f] = ['nullable', 'string', 'max:' . ($f === 'perusahaan_alamat' ? 1000 : 255)];
        $input = $request->validate([
            'site'                    => ['required', 'string', 'max:10'],
            'rows'                    => ['required', 'array', 'max:2000'],
            'rows.*.row'              => ['required', 'integer'],
            'rows.*.id'               => ['nullable', 'integer'],
            'rows.*.unit_id'          => ['nullable', 'string', 'max:50'],
            'rows.*.data'             => ['nullable', 'array'],
            'rows.*.data.unittype'    => ['nullable', Rule::in($this->unitTypes()->all())],
            'rows.*.data.typestatus'  => ['nullable', 'string', 'max:50'],
            'rows.*.data.brandtype'   => ['nullable', Rule::in(TsTenant::BRAND_TYPES)],
            'rows.*.data.brandorigin' => ['nullable', 'string', 'max:60'],
            'rows.*.data.categories'  => ['nullable', 'array'],
            'rows.*.data.categories.*' => ['string'],
            'rows.*.data.lease_start' => ['nullable', 'date_format:Y-m-d'],
            'rows.*.data.lease_end'   => ['nullable', 'date_format:Y-m-d'],
            'rows.*.data.lease_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'rows.*.data.memo_no'     => ['nullable', 'string', 'max:60'],
            'rows.*.data.memo_date'   => ['nullable', 'date_format:Y-m-d'],
            'rows.*.data.handover_date' => ['nullable', 'date_format:Y-m-d'],
            'rows.*.contacts'         => ['nullable', 'array', 'max:20'],
            'rows.*.contacts.*.type'  => ['required', Rule::in(array_keys(self::IMPORT_CONTACTS))],
            'rows.*.contacts.*.email' => ['required', 'email', 'max:150'],
            'rows.*.contacts.*.name'  => ['nullable', 'string', 'max:100'],
            'rows.*.contacts.*.phone' => ['nullable', 'string', 'max:30'],
        ] + $fieldRules);

        $mall = $this->importMalls()->firstWhere('v', $input['site']);
        abort_unless($mall, 422, 'Select a mall.');
        $types = $this->correspondentTypes();
        $user = Auth::user()->username ?? 'system';
        $results = [];

        // validate() keeps only the keys that have a rule, so data is read back from it
        foreach ($input['rows'] as $row) {
            $data = array_filter($row['data'] ?? [], fn ($v) => $v !== null && $v !== '' && $v !== []);
            try {
                DB::connection('mysql5')->transaction(function () use ($row, $data, $mall, $types, $user) {
                    $unitId = (string) ($row['unit_id'] ?? '');
                    $columns = array_intersect_key($data, self::IMPORT_TEXT + ['unittype' => 1, 'typestatus' => 1, 'brandtype' => 1, 'brandorigin' => 1]);
                    if (isset($columns['unittype'])) $columns['unittype_categoryid'] = $this->categoryIdByName(TsTenant::UNIT_TYPE_CATEGORY, $columns['unittype']);
                    $categoryIds = empty($data['categories']) ? [] : TsCategory::where('type', TsTenant::CATEGORY_TYPE)->whereIn('name', $data['categories'])->pluck('id')->all();
                    $stamp = ['lastupdate_user' => $user, 'lastupdate_datetime' => now()];
                    $type = $data['unittype'] ?? null;

                    if (! empty($row['id'])) {
                        $tenant = $this->scopedTenants()->findOrFail($row['id']);
                        TenantHistory::beforeChange($tenant->id);
                        if ($type !== null && $tenant->status !== 'X') $columns['status'] = $this->statusForType($type, $tenant->unittype, $tenant->status);
                        if ($unitId !== '' && ! $tenant->unitid && ! in_array($tenant->status, ['X', 'V'], true)) {
                            $unit = $this->freeUnit($unitId, $tenant->id, ($type ?? $tenant->unittype) === TsTenant::FUTURE_TYPE);
                            abort_unless(trim((string) $unit->siteid) === trim((string) $tenant->siteid), 422, 'The unit is in another mall.');
                            $columns['unitid'] = $unit->unitid;
                        }
                        $tenant->update($columns + $stamp);
                        if ($categoryIds) $tenant->categories()->sync($categoryIds);
                        $action = 'UPDATE';
                    } else {
                        abort_unless(! empty($data['storename']), 422, 'No store name.');
                        abort_if($unitId === '', 422, 'A new tenant needs a unit.');
                        $unit = $this->freeUnit($unitId, null, $type === TsTenant::FUTURE_TYPE);
                        abort_unless(trim((string) $unit->siteid) === $mall['v'], 422, 'The unit is in another mall.');
                        abort_if($this->scopedTenants()->where('siteid', $mall['v'])->where('storename', $data['storename'])->where('unitid', $unit->unitid)->where('status', '<>', 'X')->exists(), 422, 'This tenant already exists on the unit.');

                        // the tenant company is the PT of the file, or the store name
                        $companyName = $data['perusahaan'] ?? $data['storename'];
                        $company = TsTenantCompany::where('tenantcompanyname', $companyName)->first()
                            ?? TsTenantCompany::create(['tenantcompanyname' => $companyName, 'status' => 'A', 'created_user' => $user, 'created_datetime' => now()] + $stamp);

                        $tenant = TsTenant::create($columns + [
                            'tenantid' => TsTenant::nextTenantId((string) $unit->siteid), 'tenantcompanyid' => $company->id,
                            'siteid' => $unit->siteid, 'cpny_id' => TenantRelationScope::mallCompanies()[trim((string) $unit->siteid)] ?? null,
                            'unitid' => $unit->unitid, 'status' => $this->statusForType($type, null, 'A'), 'created_user' => $user, 'created_datetime' => now(),
                        ] + $stamp);
                        $tenant->categories()->sync($categoryIds);
                        $action = 'CREATE';
                    }

                    $this->syncUnit($tenant->fresh());
                    if ($action === 'CREATE') {
                        TsTenantLeaseController::saveLease($tenant->fresh(), new Request(array_intersect_key($data, self::IMPORT_LEASE)));
                    }
                    foreach ($row['contacts'] ?? [] as $c) {
                        $ctype = $types->first(fn ($t) => strcasecmp($t->name, $c['type']) === 0);
                        if (! $ctype || $tenant->correspondents()->where('categoryid', $ctype->id)->where('email', $c['email'])->exists()) continue;
                        $tenant->correspondents()->create([
                            'categoryid' => $ctype->id, 'email' => $c['email'], 'name' => ($c['name'] ?? '') ?: null, 'phone' => ($c['phone'] ?? '') ?: null,
                            'status' => 'A', 'created_user' => $user, 'created_datetime' => now(),
                        ] + $stamp);
                    }
                    TenantHistory::afterChange($tenant->id, $action);
                });
                $results[] = ['row' => $row['row'], 'ok' => true];
            } catch (\Throwable $e) {
                report($e);
                $results[] = ['row' => $row['row'], 'ok' => false, 'message' => $e->getMessage()];
            }
        }

        return response()->json(['results' => $results]);
    }

    // ------------------------------------------------------------ Master Unit link

    /** unit_info (mall, floor, unit, size, type from Master Unit) on each tenant of the list; the legacy unit / size columns follow the unit. */
    private function attachUnits($tenants): void
    {
        $ids = $tenants->pluck('unitid')->filter()->unique()->values()->all();
        if (! $ids) return;

        $units = DB::connection('mysql5')->table('msunit')->whereIn('unitid', $ids)->get()->keyBy('unitid');
$malls = $this->mallNames($units->pluck('siteid')->all());
        foreach ($tenants as $t) {
            $u = $units[$t->unitid] ?? null;
            if (! $u) continue;
            $t->setAttribute('unit_info', $this->unitInfo($u, $malls[trim((string) $u->siteid)] ?? null));
            $t->setAttribute('unit', $u->unitname ?: $u->unitcode);
            $t->setAttribute('unitsize', $u->unitsize === null ? null : (float) $u->unitsize);
        }
    }

    /** Mall names by tenancy site id (mssite and Purchasing ms_site meet at ms_site.tenancy_site_id). */
    private function mallNames(array $siteIds): array
    {
        $siteIds = array_values(array_unique(array_filter(array_map(fn ($s) => trim((string) $s), $siteIds))));
        if (! $siteIds) return [];

        return DB::connection('pgsql')->table('ms_site')->whereIn(DB::raw('trim(tenancy_site_id)'), $siteIds)->selectRaw('trim(tenancy_site_id) as sid, site_name')->get()->pluck('site_name', 'sid')->all();
    }

    private function unitInfo($u, ?string $mall): array
    {
        return [
            'id' => $u->unitid, 'mall' => $mall, 'floor' => $u->floorname ?: $u->floorcode, 'unitcode' => $u->unitcode, 'unitname' => $u->unitname ?: $u->unitcode,
            'ifca_trade_name' => $u->ifca_trade_name, 'ifca_company' => $u->ifca_company, 'ifca_address' => $u->ifca_address, 'ifca_email' => $u->ifca_email,
            'unittype' => $u->unittype, 'unitsize' => $u->unitsize === null ? null : (float) $u->unitsize, 'siteid' => $u->siteid,
        ];
    }

    /** Master Units a tenant can be added to: active, in the user's sites, and without a tenant (plus the tenant's own unit on edit). */
    public function unitChoices(Request $request)
    {
        $current = (string) $request->query('current');
        $siteIds = TenantRelationScope::siteIds();
        $units = DB::connection('mysql5')->table('msunit as u')->where('u.status', 'A')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('u.siteid', $siteIds ?: ['-']))
            ->orderBy('u.siteid')->orderBy('u.floorcode')->orderBy('u.unitcode')->get();
        $malls = $this->mallNames($units->pluck('siteid')->all());
        // units that already have a tenant stay in the list: they can still get a Future (next) tenant
        $taken = DB::connection('mysql5')->table('mstenant')->whereIn('unitid', $units->pluck('unitid')->all())->where('status', '<>', 'X')
            ->whereRaw("coalesce(unittype, '') <> ?", [TsTenant::FUTURE_TYPE])->pluck('storename', 'unitid');

        return response()->json(['data' => $units->map(fn ($u) => $this->unitInfo($u, $malls[trim((string) $u->siteid)] ?? null) + ['occupied_by' => $taken[$u->unitid] ?? null])->values()]);
    }

    /** The unit a tenant is created in or moved to: active, inside the user's sites and not taken by another tenant. */
    private function freeUnit(string $unitId, ?int $tenantId, bool $future = false)
    {
        $unit = DB::connection('mysql5')->table('msunit')->where('unitid', $unitId)->where('status', 'A')->first();
        abort_unless($unit, 422, 'Select a Master Unit.');
        if ($unit->siteid) TenantRelationScope::abortUnless($unit->siteid);
        // a Future (next) tenant queues behind the current one, so it never needs a free unit
        $taken = ! $future && DB::connection('mysql5')->table('mstenant')->where('unitid', $unit->unitid)->where('status', '<>', 'X')
            ->whereRaw("coalesce(unittype, '') <> ?", [TsTenant::FUTURE_TYPE])
            ->when($tenantId, fn ($q) => $q->where('id', '<>', $tenantId))->exists();
        abort_if($taken, 422, 'This unit already has a tenant. Set the Type to Future to queue this one as the next tenant.');

        return $unit;
    }

    /** The unit's own status (Status Unit) that follows the tenant's Type; null = leave it. */
    private function unitStatusFor(?string $type, ?string $typeStatus): ?string
    {
        return match ($type) {
            TsTenant::FIT_OUT_TYPE  => 'FITOUT',
            TsTenant::RENOVASI_TYPE => 'RENOVASI',
            TsTenant::OCCUPIED_TYPE => 'OPERATIONAL',
            TsTenant::PULL_OUT_TYPE => 'PULLOUT',
            TsTenant::VACANT_TYPE   => 'VACANT',
            default                 => null,
        };
    }

    private function unitHistory(string $unitId, string $action, array $changes): void
    {
        DB::connection('mysql5')->table('trunithistory')->insert([
            'unitid' => $unitId, 'action' => $action, 'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE),
            'snapshot' => json_encode(array_map(fn ($c) => $c[1], $changes), JSON_UNESCAPED_UNICODE),
            'created_user' => Auth::user()->username ?? 'system', 'created_datetime' => now(),
        ]);
    }

    /** Puts the tenant on its unit and moves the unit's status with the tenant's Type; the unit history gets a row for each. */
    private function syncUnit(TsTenant $tenant): void
    {
        if (! $tenant->unitid) return;
        \App\Support\TenantUnit::syncTenantColumns($tenant->unitid);
        // a Future tenant does not take the unit; it only decides whether an empty unit shows as Future Tenant
        if ($tenant->unittype === TsTenant::FUTURE_TYPE) { $this->syncFutureStatus($tenant->unitid); return; }
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $tenant->unitid)->first();
        if (! $unit) return;

        $new = $this->unitStatusFor($tenant->unittype, $tenant->typestatus);
        $set = [];
        if ((string) $unit->tenantid !== (string) $tenant->tenantid) {
            $set['tenantid'] = $tenant->tenantid;
            $this->unitHistory($unit->unitid, 'TENANT_LINK', ['tenant' => [null, $tenant->storename]]);
        }
        if ($new !== null && $new !== $unit->unitstatus) {
            $set['unitstatus'] = $new;
            $this->unitHistory($unit->unitid, 'STATUS', ['unitstatus' => [$unit->unitstatus, $new]]);
        }
        if ($set) {
            $db->table('msunit')->where('id', $unit->id)->update($set + ['lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        }
    }

    /**
     * A unit without a current tenant is Vacant, or Future Tenant while a Future tenant is queued on it. A unit with a current tenant
     * keeps the status of that tenant (see syncUnit), so nothing changes here.
     */
    private function syncFutureStatus(string $unitId): void
    {
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $unitId)->first();
        if (! $unit || $unit->tenantid) return;

        $queued = $db->table('mstenant')->where('unitid', $unitId)->where('status', '<>', 'X')->where('unittype', TsTenant::FUTURE_TYPE)->exists();
        $target = $queued ? 'FUTURE' : 'VACANT';
        if ($unit->unitstatus === $target || ! in_array($unit->unitstatus, ['VACANT', 'FUTURE'], true)) return;

        $db->table('msunit')->where('id', $unit->id)->update(['unitstatus' => $target, 'lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        $this->unitHistory($unit->unitid, 'STATUS', ['unitstatus' => [$unit->unitstatus, $target]]);
    }

    /** The tenant leaves its unit (made inactive): the unit is vacant again (or Future Tenant when one is queued) and can get a new tenant. */
    private function releaseUnit(TsTenant $tenant): void
    {
        if (! $tenant->unitid) return;
        if ($tenant->unittype === TsTenant::FUTURE_TYPE) { $this->syncFutureStatus($tenant->unitid); return; }
        $db = DB::connection('mysql5');
        $unit = $db->table('msunit')->where('unitid', $tenant->unitid)->where('tenantid', $tenant->tenantid)->first();
        if (! $unit) return;

        $db->table('msunit')->where('id', $unit->id)->update(['tenantid' => null, 'unitstatus' => 'VACANT', 'lastupdate_user' => Auth::user()->username ?? 'system', 'lastupdate_datetime' => now()]);
        $this->unitHistory($unit->unitid, 'TENANT_UNLINK', ['tenant' => [$tenant->storename, null], 'unitstatus' => [$unit->unitstatus, 'VACANT']]);
        $this->syncFutureStatus($tenant->unitid);
    }


    public function options(Request $request)
    {
        $q = TsTenant::where('status', 'A')->orderBy('storename');
        if (TenantRelationScope::siteIds() !== null) $q->whereIn('siteid', TenantRelationScope::siteIds());

        return response()->json(['data' => $q->get(['id', 'tenantid', 'storename', 'siteid'])]);
    }

    /** Dropdown / suggestion values for the tenant form. */
    public function formOptions()
    {
        return response()->json([
            'categories'    => TsCategory::where('type', TsTenant::CATEGORY_TYPE)->where('status', 'A')->orderBy('name')->get(['id', 'name']),
            'unittypes'     => $this->unitTypes(),
            'doctypes'      => TsCategory::where('type', 'tenant_document')->where('status', 'A')->orderBy('id')->pluck('name'),
        ]);
    }

    /**
     * The optional form fields as saved. Type Status is cleared for a type without choices,
     * Brand Origin follows Brand Type, Close Date exists only while "Close ?" is ticked.
     */
    private function detailValues(Request $request): array
    {
        return array_merge($request->only(self::DETAIL_FIELDS), [
            'unittype_categoryid' => $this->categoryIdByName(TsTenant::UNIT_TYPE_CATEGORY, $request->input('unittype')),
            'typestatus'  => $request->input('typestatus'),
            'brandorigin' => match ($request->input('brandtype')) {
                'Local'         => Countries::HOME,
                'International' => $request->input('brandorigin'),
                default         => null,
            },
        ]);
    }

    /** mscategory.categoryid (the code) of a category found by Type and name (the name stays saved too); null when blank or unknown. */
    private function categoryIdByName(string $type, ?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : (TsCategory::where('type', $type)->where('name', $name)->value('categoryid') ?: null);
    }

    private function unitTypes()
    {
        return TsCategory::where('type', TsTenant::UNIT_TYPE_CATEGORY)->where('status', 'A')->orderBy('id')->pluck('name');
    }

    /**
     * Rules for the fields that are optional on the tenant form.
     * The tenant's current Type stays valid even if no longer listed, and so does its Type Status
     * while the Type is unchanged.
     */
    private function detailRules(?TsTenant $tenant = null): array
    {
        $type = request('unittype');
        $statuses = TsTenant::TYPE_STATUSES[$type ?? ''] ?? [];
        if ($tenant && $tenant->unittype === $type && $tenant->typestatus) $statuses[] = $tenant->typestatus;

        return [
            'unittype'       => ['nullable', Rule::in($this->unitTypes()->push($tenant?->unittype)->filter()->all())],
            'typestatus'     => ['nullable', Rule::in($statuses)],
            // only International sends a choice; for Local the value is set in detailValues()
            'brandorigin'    => ['nullable', Rule::when(request('brandtype') === 'International', Rule::in(Countries::FOREIGN))],
            'brandtype'      => ['nullable', Rule::in(TsTenant::BRAND_TYPES)],
            'perusahaan'     => 'nullable|string|max:255',
            'perusahaan_alamat' => 'nullable|string|max:1000',
            'lessee_name'    => 'nullable|string|max:100',
            'lessee_phone'   => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'lessee_email'   => 'nullable|email|max:150',
            'lessee_contact' => 'nullable|string|max:100',
            'categoryids'    => 'nullable|array',
            'categoryids.*'  => ['integer', Rule::exists('mysql5.mscategory', 'id')->where('type', TsTenant::CATEGORY_TYPE)],
        ];
    }

    /**
     * Status follows Type: Vacant sets status V, moving off Vacant sets it back to A.
     * Left alone when Type is not being changed.
     */
    private function statusForType(?string $newType, ?string $oldType, ?string $status): ?string
    {
        if ($newType === $oldType) return $status;

        $newStatus = $status;
        if (in_array($newType, [TsTenant::VACANT_TYPE, TsTenant::PULL_OUT_TYPE], true)) {
            $newStatus = 'V';
        } elseif ($status === 'V') {
            $newStatus = 'A';
        }

        if ($newStatus !== $status) {
            abort_unless(self::canSetVacant(), 403, 'Only Tenant Relation or an admin can set or remove Vacant.');
        }

        return $newStatus;
    }

    public function store(Request $request)
    {
        $request->validate([
            'tenantcompanyid' => 'required|exists:mysql5.mstenantcompany,id',
            'unitid'          => 'required|string|max:50',
            'storename'       => 'required|string|max:255',
            'picname'         => 'nullable|string|max:100',
            'picemail'        => 'nullable|email|max:150',
            'picphone'        => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'trpicname'       => 'nullable|string|max:100',
            'trpicemail'      => 'nullable|email|max:150',
            'trpicphone'      => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
        ] + $this->detailRules() + TsTenantLeaseController::rules());

        $status = $this->statusForType($request->input('unittype'), null, 'A');

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            $unit = $this->freeUnit((string) $request->unitid, null, $request->input('unittype') === TsTenant::FUTURE_TYPE);

            $tenant = TsTenant::create([
                'tenantid'            => TsTenant::nextTenantId((string) $unit->siteid),
                'storename'           => $request->storename,
                'tenantcompanyid'     => $request->tenantcompanyid,
                // the mall and the unit come from the Master Unit
                'siteid'              => $unit->siteid,
                'cpny_id'             => TenantRelationScope::mallCompanies()[trim((string) $unit->siteid)] ?? null,
                'unitid'              => $unit->unitid,
                'picname'             => $request->picname,
                'picphone'            => $request->picphone,
                'picemail'            => $request->picemail,
                'trpicname'           => $request->trpicname,
                'trpicphone'          => $request->trpicphone,
                'trpicemail'          => $request->trpicemail,
                'status'              => $status,
                'created_user'        => $loginUser->username ?? 'system',
                'created_datetime'    => now(),
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ] + $this->detailValues($request));
            $tenant->categories()->sync($request->input('categoryids', []));
            $this->syncUnit($tenant);
            TsTenantLeaseController::saveLease($tenant, $request);
            TenantHistory::afterChange($tenant->id, 'CREATE');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true, 'tenant' => $tenant]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            DB::connection('mysql5')->rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal menyimpan tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function currentUnitInfo(TsTenant $tenant): ?array
    {
        $u = $tenant->unitid ? DB::connection('mysql5')->table('msunit')->where('unitid', $tenant->unitid)->first() : null;

        return $u ? $this->unitInfo($u, ($this->mallNames([$u->siteid])[trim((string) $u->siteid)] ?? null)) : null;
    }

    public function edit($id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return response()->json([
            'id'              => $tenant->id,
            'tenantcompanyid' => $tenant->tenantcompanyid,
            'tenantid'        => $tenant->tenantid,
            'unitid'          => $tenant->unitid,
            'unit_info'       => $this->currentUnitInfo($tenant),
            'storename'       => $tenant->storename,
            'unit'            => $tenant->unit,
            'picname'         => $tenant->picname,
            'picphone'        => $tenant->picphone,
            'picemail'        => $tenant->picemail,
            'trpicname'       => $tenant->trpicname,
            'trpicphone'      => $tenant->trpicphone,
            'trpicemail'      => $tenant->trpicemail,
            'status'          => $tenant->status,
            'categories'      => $tenant->categories()->get(['mscategory.id', 'mscategory.name']),
        ] + $tenant->only(self::DETAIL_FIELDS));
    }

    public function update(Request $request, $id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        $request->validate([
            'tenantcompanyid' => 'required|exists:mysql5.mstenantcompany,id',
            'unitid'          => [$tenant->unitid ? 'nullable' : 'required', 'string', 'max:50'],
            'storename'       => 'required|string|max:255',
            'picname'         => 'nullable|string|max:100',
            'picemail'        => 'nullable|email|max:150',
            'picphone'        => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
            'trpicname'       => 'nullable|string|max:100',
            'trpicemail'      => 'nullable|email|max:150',
            'trpicphone'      => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]*$/'],
        ] + $this->detailRules($tenant) + TsTenantLeaseController::rules());

        $status = $this->statusForType($request->input('unittype'), $tenant->unittype, $tenant->status);

        DB::connection('mysql5')->beginTransaction();
        try {
            $loginUser = Auth::user();
            // the unit is fixed once chosen; only a tenant without one (old data) picks it now
            $toFuture = $request->input('unittype') === TsTenant::FUTURE_TYPE;
            $fromFuture = $tenant->unittype === TsTenant::FUTURE_TYPE;
            abort_if($toFuture && ! $fromFuture && $tenant->unittype !== null && $tenant->unitid, 422, 'A tenant that has been on the unit cannot be set back to Future.');
            $unit = $tenant->unitid ? null : $this->freeUnit((string) $request->unitid, $tenant->id, $toFuture);
            // a Future tenant that becomes the real tenant needs the unit to be free of another tenant
            if ($fromFuture && ! $toFuture && $tenant->unitid) $this->freeUnit((string) $tenant->unitid, $tenant->id);

            TenantHistory::beforeChange($tenant->id);
            $tenant->update($unit ? [
                'siteid' => $unit->siteid, 'cpny_id' => TenantRelationScope::mallCompanies()[trim((string) $unit->siteid)] ?? null, 'unitid' => $unit->unitid,
            ] : []);
            $tenant->update([
                'status'              => $status,
                'storename'           => $request->storename,
                'tenantcompanyid'     => $request->tenantcompanyid,
                'picname'             => $request->picname,
                'picphone'            => $request->picphone,
                'picemail'            => $request->picemail,
                'trpicname'           => $request->trpicname,
                'trpicphone'          => $request->trpicphone,
                'trpicemail'          => $request->trpicemail,
                'lastupdate_user'     => $loginUser->username ?? 'system',
                'lastupdate_datetime' => now(),
            ] + $this->detailValues($request));
            $tenant->categories()->sync($request->input('categoryids', []));
            $this->syncUnit($tenant->fresh());
            TsTenantLeaseController::saveLease($tenant->fresh(), $request);
            TenantHistory::afterChange($tenant->id, 'UPDATE');

            DB::connection('mysql5')->commit();
            return response()->json(['success' => true]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            DB::connection('mysql5')->rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::connection('mysql5')->rollBack();
            return response()->json([
                'error'   => 'Gagal update tenant',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /** Who may mark a tenant Vacant (status V) or bring a vacant one back. */
    public static function canSetVacant(): bool
    {
        $u = Auth::user();
        return (bool) ($u && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSTR')));
    }

    public function toggleStatus(Request $request, $id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);
        // V is set through Type = Vacant on the tenant form, not through this switch
        $newStatus = $request->validate(['status' => 'required|in:A,X'])['status'];
        if ($tenant->status === 'V') {
            abort_unless(self::canSetVacant(), 403);
        }

        $leavesVacant = in_array($tenant->unittype, [TsTenant::VACANT_TYPE, TsTenant::PULL_OUT_TYPE], true);

        // coming back needs the unit to be free; going inactive frees it
        if ($newStatus !== 'X' && $tenant->status === 'X' && $tenant->unitid) {
            $this->freeUnit((string) $tenant->unitid, $tenant->id, $tenant->unittype === TsTenant::FUTURE_TYPE);
        }

        DB::connection('mysql5')->transaction(function () use ($tenant, $newStatus, $leavesVacant) {
            TenantHistory::beforeChange($tenant->id);
            $tenant->update([
                'status'              => $newStatus,
                'unittype'            => $leavesVacant ? null : $tenant->unittype,
                'unittype_categoryid' => $leavesVacant ? null : $tenant->unittype_categoryid,
                'typestatus'          => $leavesVacant ? null : $tenant->typestatus,
                'lastupdate_user'     => Auth::user()->username ?? 'system',
                'lastupdate_datetime' => now(),
            ]);
            $tenant->refresh();
            $newStatus === 'X' ? $this->releaseUnit($tenant) : $this->syncUnit($tenant);
            TenantHistory::afterChange($tenant->id, 'STATUS');
        });

        return response()->json(['message' => 'Status updated']);
    }

    public function history($id)
    {
        $tenant = TsTenant::findOrFail($id);
        TenantRelationScope::abortUnless($tenant->siteid);

        return response()->json(['data' => TenantHistory::entries($tenant->id)]);
    }
}
