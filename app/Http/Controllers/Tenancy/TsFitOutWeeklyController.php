<?php

namespace App\Http\Controllers\Tenancy;

use App\Support\TenantRelationScope;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Facades\Excel;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Fit Out Log > Report Detail FO: the weekly report (Saturday to Friday) in three views, built from the Daily Reports.
 *   G  General  every unit in Fit Out / Renovation / Pull Out of a mall
 *   T  Tenant   one unit, day by day, with the checklist, a chart and a summary
 *   P  PIC FO   the units of one PIC FO
 * The preview is a draft; "Simpan" stores it as the next version (tr_fitout_weekly_report) so it can be opened again as it was.
 * Rule of the numbers: "% Akhir" / photo / note / date of a unit come from the LAST Daily Report inside the week (not an average);
 * "% Awal" is the progress at the end of the week before (0 when there was none).
 */
class TsFitOutWeeklyController extends Controller
{
    private const STATUS = ['FITOUT' => 'UNDER FIT OUT', 'RENOVASI' => 'RENOVATION', 'PULLOUT' => 'PULL OUT'];
    private const TYPES = ['G' => 'General', 'T' => 'Tenant', 'P' => 'PIC FO'];
    private const ITEM_STATUS = ['N' => 'Belum Mulai', 'P' => 'On Progress', 'D' => 'Selesai'];
    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    private const DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    private const MONTHS = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private function authorizeScreen(): void
    {
        $u = Auth::user();
        abort_unless($u && $u->canScreen('TSFITOUTREPORT') && ($u->isPrimaryAdmin() || $u->hasRole('ACCESSFITOUTADMIN') || $u->hasRole('ACCESSFITOUT')), 403);
    }

    /** Sites the user may report on: null = every site (admin / ACCESSFITOUTADMIN), otherwise only the sites of the user's companies (ACCESSFITOUT). */
    private function allowedSites(): ?array
    {
        $sites = TenantRelationScope::siteIds();

        return $sites === null ? null : array_map('trim', $sites);
    }

    private function my() { return DB::connection('mysql5'); }
    private function ops() { return DB::connection('pgsql7'); }

    private function unitEid(string $id): string { return Hashids::encodeHex(bin2hex($id)); }

    private function unitId(string $eid): ?string
    {
        $hex = Hashids::decodeHex($eid);

        return $hex !== '' && ctype_xdigit($hex) && strlen($hex) % 2 === 0 ? hex2bin($hex) : null;
    }

    private function mallNames(): array
    {
        return DB::connection('pgsql')->table('ms_site')->whereNotNull('tenancy_site_id')->get(['tenancy_site_id', 'site_name'])
            ->mapWithKeys(fn ($s) => [trim($s->tenancy_site_id) => $s->site_name])->all();
    }

    /** Saturday .. Friday around a date. @return array{0: Carbon, 1: Carbon} */
    private function week(string $date): array
    {
        $d = Carbon::parse($date)->startOfDay();
        while ($d->dayOfWeek !== Carbon::SATURDAY) {
            $d->subDay();
        }

        return [$d, $d->copy()->addDays(6)];
    }

    /** The period of a report: the chosen range (from .. to, at most 62 days), or the Saturday..Friday week around the date. */
    private function period(string $date, ?string $to = null): array
    {
        if (! $to) return $this->week($date);
        $s = Carbon::parse($date)->startOfDay();
        $e = Carbon::parse($to)->startOfDay();
        abort_if($e->lt($s), 422, 'The end date must be on or after the start date.');
        abort_if($s->diffInDays($e) > 61, 422, 'Choose a period of at most 62 days.');

        return [$s, $e];
    }

    private function fmt(Carbon $d, bool $dayName = true): string
    {
        return ($dayName ? self::DAYS[$d->dayOfWeek] . ', ' : '') . $d->day . ' ' . self::MONTHS[$d->month] . ' ' . $d->year;
    }

    private function weekLabel(Carbon $s, Carbon $e): string
    {
        $week = $s->dayOfWeek === Carbon::SATURDAY && $s->diffInDays($e) === 6;

        return ($week ? 'Weekly Report: ' : 'Report Periode: ') . $this->fmt($s) . ' – ' . $this->fmt($e);
    }

    // ---------------------------------------------------------------- data

    private function units(string $site, ?string $pic = null, ?string $unitId = null)
    {
        $q = $this->my()->table('msunit as u')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->leftJoin('mstenantlease as l', fn ($j) => $j->on('l.tenantid', '=', 't.tenantid')->where('l.is_current', 1)->where('l.status', 'A'))
            ->where('u.status', 'A')->whereIn('u.unitstatus', array_keys(self::STATUS))->whereRaw('TRIM(u.siteid) = ?', [$site])
            ->select('u.unitid', 'u.unitcode', 'u.floorname', 'u.siteid', 'u.unittype', 'u.unittype_categoryid', 'u.unitstatus', 'u.tenantid',
                't.storename', 'l.pic_fo', 'l.project_start', 'l.project_end')
            ->orderBy('u.floorname')->orderBy('u.unitcode');
        if ($pic !== null) $q->where('l.pic_fo', $pic);
        if ($unitId !== null) $q->where('u.unitid', $unitId);

        return $q->get();
    }

    private function names(array $usernames): array
    {
        $usernames = array_values(array_filter(array_unique($usernames)));

        return $usernames ? $this->my()->table('user')->whereIn('username', $usernames)->pluck('name', 'username')->all() : [];
    }

    /** One row per unit: progress before the week, at the end of it, and the last report of the week. */
    private function rows(Collection $units, Carbon $start, Carbon $end): array
    {
        if ($units->isEmpty()) return [];
        $s = $start->toDateString();
        $all = $this->ops()->table('tr_daily_report')->where('status', 'A')->whereIn('unit_id', $units->pluck('unitid')->all())
            ->where('report_date', '<=', $end->toDateString())->orderBy('report_date')->orderBy('id')
            ->get(['id', 'unit_id', 'tenant_id', 'report_date', 'progress', 'notes', 'created_by'])->groupBy('unit_id');

        $perUnit = [];
        foreach ($units as $u) {
            $reps = ($all[$u->unitid] ?? collect())->filter(fn ($r) => $r->tenant_id === $u->tenantid)->values();
            $perUnit[$u->unitid] = ['before' => $reps->where('report_date', '<', $s)->last(), 'week' => $reps->where('report_date', '>=', $s)->values()];
        }
        $lastIds = collect($perUnit)->map(fn ($p) => $p['week']->last()?->id)->filter()->values()->all();
        $photos = $lastIds ? $this->ops()->table('tr_daily_report_photo')->where('status', 'A')->whereIn('report_id', $lastIds)->orderBy('id')->get(['id', 'report_id'])->groupBy('report_id') : collect();
        $names = $this->names(array_merge($units->pluck('pic_fo')->all(), collect($perUnit)->map(fn ($p) => $p['week']->last()?->created_by)->filter()->all()));

        return $units->map(function ($u) use ($perUnit, $photos, $names) {
            $p = $perUnit[$u->unitid];
            $last = $p['week']->last();
            $awal = $p['before'] ? (int) $p['before']->progress : 0;
            $akhir = $last ? (int) $last->progress : $awal;
            $ph = $last ? ($photos[$last->id] ?? collect()) : collect();

            return [
                'unit_eid' => $this->unitEid($u->unitid), 'unit' => $u->unitcode, 'tenant' => $u->storename ?: '-', 'floor' => $u->floorname, 'type' => $u->unittype,
                'status' => self::STATUS[$u->unitstatus] ?? $u->unitstatus, 'pic_username' => $u->pic_fo, 'pic' => $u->pic_fo ? ($names[$u->pic_fo] ?? $u->pic_fo) : null,
                'awal' => $awal, 'akhir' => $akhir, 'selisih' => $akhir - $awal, 'stuck' => $akhir - $awal === 0 && $akhir < 100,
                'reports' => $p['week']->count(), 'no_report' => ! $last,
                'last_date' => $last?->report_date, 'last_by' => $last ? ($names[$last->created_by] ?? $last->created_by) : null,
                'photos' => $ph->count(), 'photo_url' => $ph->isNotEmpty() ? route('tenantsupport.dailyreport.photo', Hashids::encode($ph->first()->id)) : null,
                'notes' => $last?->notes,
            ];
        })->values()->all();
    }

    private function general(string $site, Carbon $s, Carbon $e, ?string $pic = null): array
    {
        $rows = $this->rows($this->units($site, $pic), $s, $e);
        $c = collect($rows);

        return [
            'rows' => $rows,
            'kpi' => [
                'total' => $c->count(),
                'avg' => $c->count() ? (int) round($c->avg('akhir')) : 0,
                'no_report' => $c->where('no_report', true)->count(),
                'stuck' => $c->where('stuck', true)->count(),
                'reports' => $c->sum('reports'),
                'avg_rise' => $c->count() ? round($c->avg('selisih'), 1) : 0,
            ],
        ];
    }

    private function tenant(string $site, Carbon $s, Carbon $e, string $unitId): ?array
    {
        $unit = $this->units($site, null, $unitId)->first();
        if (! $unit) return null;
        $today = Carbon::today();
        $reps = $this->ops()->table('tr_daily_report')->where('status', 'A')->where('unit_id', $unit->unitid)->where('tenant_id', (string) $unit->tenantid)
            ->where('report_date', '<=', $e->toDateString())->orderBy('report_date')->get(['id', 'report_date', 'progress', 'notes', 'created_by']);
        $ids = $reps->where('report_date', '>=', $s->toDateString())->pluck('id')->all();
        $items = $ids ? $this->ops()->table('tr_daily_report_item')->whereIn('report_id', $ids)->orderBy('sort_no')->get()->groupBy('report_id') : collect();
        $photos = $ids ? $this->ops()->table('tr_daily_report_photo')->where('status', 'A')->whereIn('report_id', $ids)->orderBy('id')->get(['id', 'report_id', 'item_id'])->groupBy('report_id') : collect();
        $names = $this->names(array_merge([$unit->pic_fo], $reps->pluck('created_by')->all()));
        $checklist = $this->ops()->table('ms_unit_checklist_item as i')->join('ms_unit_checklist_type as x', 'x.item_id', '=', 'i.id')
            ->where('i.status', 'A')->where('x.unittype_categoryid', trim((string) $unit->unittype_categoryid))->count();

        $before = $reps->where('report_date', '<', $s->toDateString())->last();
        $carry = $before ? (int) $before->progress : 0;
        $awal = $carry;
        $start = $unit->project_start ? Carbon::parse($unit->project_start)->startOfDay() : null;
        $days = [];
        $effective = 0;
        $reportedWork = 0;
        for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
            $r = $reps->firstWhere('report_date', $d->toDateString());
            $weekend = in_array($d->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);
            if ($r) $carry = (int) $r->progress;
            if (! $weekend && (! $start || $d->gte($start)) && $d->lte($today)) {
                $effective++;
                if ($r) $reportedWork++;
            }
            $its = $r ? ($items[$r->id] ?? collect()) : collect();
            $days[] = [
                'date' => $d->toDateString(), 'label' => $this->fmt($d), 'short' => self::DAYS_SHORT[$d->dayOfWeek],
                'kind' => $weekend ? 'Akhir Pekan – ' . self::DAYS[$d->dayOfWeek] : 'Hari Kerja', 'weekend' => $weekend,
                'has' => (bool) $r, 'progress' => $carry, 'carried' => ! $r,
                'items' => $its->map(fn ($i) => ['name' => $i->item_name, 'status' => $i->item_status, 'label' => self::ITEM_STATUS[$i->item_status] ?? $i->item_status])->values()->all(),
                'done' => $its->where('item_status', 'D')->count(), 'on' => $its->where('item_status', 'P')->count(), 'total' => $its->count(),
                'photos' => $r ? ($photos[$r->id] ?? collect())->count() : 0,
                'photo_urls' => $r ? ($photos[$r->id] ?? collect())->take(3)->map(fn ($p) => route('tenantsupport.dailyreport.photo', Hashids::encode($p->id)))->values()->all() : [],
                'notes' => $r?->notes, 'by' => $r ? ($names[$r->created_by] ?? $r->created_by) : null,
            ];
        }

        // checklist items finished this week and not before
        $lastWeek = $reps->where('report_date', '>=', $s->toDateString())->last();
        $doneNow = $lastWeek ? ($items[$lastWeek->id] ?? collect())->where('item_status', 'D')->pluck('item_name')->all() : [];
        $doneBefore = $before ? $this->ops()->table('tr_daily_report_item')->where('report_id', $before->id)->where('item_status', 'D')->pluck('item_name')->all() : [];
        $akhir = $days[6]['progress'];
        $weekNo = $start ? max(1, (int) floor($start->diffInDays($s, false) / 7) + 1) : null;

        return [
            'head' => [
                'unit' => $unit->unitcode, 'tenant' => $unit->storename, 'floor' => $unit->floorname, 'type' => $unit->unittype, 'items' => $checklist,
                'pic' => $unit->pic_fo ? ($names[$unit->pic_fo] ?? $unit->pic_fo) : null, 'status' => self::STATUS[$unit->unitstatus] ?? $unit->unitstatus,
                'week_no' => $weekNo, 'target' => $unit->project_end ? substr((string) $unit->project_end, 0, 10) : null,
            ],
            'days' => $days,
            'sum' => [
                'awal' => $awal, 'akhir' => $akhir, 'rise' => $akhir - $awal, 'reports' => count($ids), 'effective' => $effective,
                'reported_work' => $reportedWork, 'missed' => max(0, $effective - $reportedWork),
                'finished' => array_values(array_diff($doneNow, $doneBefore)),
            ],
        ];
    }

    private function build(string $type, string $site, string $date, string $scope, ?string $to = null): array
    {
        [$s, $e] = $this->period($date, $to);
        $mall = $this->mallNames()[$site] ?? $site;
        $base = ['type' => $type, 'type_label' => self::TYPES[$type], 'site' => $site, 'mall' => $mall, 'week_start' => $s->toDateString(), 'week_end' => $e->toDateString(), 'label' => $this->weekLabel($s, $e)];

        if ($type === 'T') {
            $id = $this->unitId($scope);
            $data = $id ? $this->tenant($site, $s, $e, $id) : null;
            abort_unless($data, 422, 'Pick a tenant that is in Fit Out, Renovation or Pull Out.');

            return $base + $data + ['title' => 'Weekly Report Tenant — ' . $data['head']['unit'] . ' (' . $data['head']['tenant'] . ')'];
        }
        if ($type === 'P') {
            abort_unless($scope !== '', 422, 'Pick a PIC Fit Out.');
            $pic = $this->names([$scope])[$scope] ?? $scope;

            return $base + $this->general($site, $s, $e, $scope) + ['scope_name' => $pic, 'title' => 'Weekly Report PIC FO — ' . $pic];
        }

        return $base + $this->general($site, $s, $e) + ['scope_name' => 'Semua PIC FO', 'title' => 'Weekly Report General — Semua Tenant (' . $mall . ')'];
    }

    private function params(Request $r): array
    {
        $d = $r->validate([
            'type' => ['required', 'in:G,T,P'], 'site' => ['required', 'string', 'max:20'], 'date' => ['required', 'date_format:Y-m-d'], 'date_to' => ['nullable', 'date_format:Y-m-d'],
            'scope' => ['nullable', 'string', 'max:100'], 'v' => ['nullable', 'integer', 'min:1'],
        ]);

        $allowed = $this->allowedSites();
        abort_if($allowed !== null && ! in_array(trim($d['site']), $allowed, true), 403, 'You have no access to this site.');

        return [$d['type'], trim($d['site']), $d['date'], (string) ($d['scope'] ?? ''), isset($d['v']) ? (int) $d['v'] : null, $d['date_to'] ?? null];
    }

    /** Versions are kept per type + mall + start date + scope; a custom range adds its end date to the scope so it never mixes with the week. */
    private function scopeKey(string $type, string $scope, ?string $to = null): string
    {
        $key = $type === 'T' ? (string) $this->unitId($scope) : ($type === 'P' ? $scope : '');

        return $to ? $key . '|' . $to : $key;
    }

    private function versions(string $type, string $site, string $weekStart, string $scopeKey): Collection
    {
        return $this->ops()->table('tr_fitout_weekly_report')->where('report_type', $type)->where('site_id', $site)->where('week_start', $weekStart)->where('scope', $scopeKey)
            ->orderByDesc('version')->get(['version', 'created_by', 'created_at'])->map(fn ($v) => ['v' => (int) $v->version, 'by' => $v->created_by, 'at' => substr((string) $v->created_at, 0, 16)]);
    }

    /** The report to show or export: a saved version, or the live draft. */
    private function resolve(Request $request): array
    {
        [$type, $site, $date, $scope, $v, $to] = $this->params($request);
        [$s] = $this->period($date, $to);
        $key = $this->scopeKey($type, $scope, $to);
        if ($v) {
            $row = $this->ops()->table('tr_fitout_weekly_report')->where('report_type', $type)->where('site_id', $site)->where('week_start', $s->toDateString())->where('scope', $key)->where('version', $v)->first();
            abort_unless($row, 404);

            return [json_decode($row->payload, true), $v, $type, $site, $s->toDateString(), $key];
        }

        return [$this->build($type, $site, $date, $scope, $to), null, $type, $site, $s->toDateString(), $key];
    }

    // ---------------------------------------------------------------- endpoints

    public function index()
    {
        $this->authorizeScreen();

        return view('pages.tenancy.report-detail-fo');
    }

    /** Malls with units in Fit Out, and per mall its tenants and PIC FO. */
    public function options()
    {
        $this->authorizeScreen();
        $units = $this->my()->table('msunit as u')
            ->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->leftJoin('mstenantlease as l', fn ($j) => $j->on('l.tenantid', '=', 't.tenantid')->where('l.is_current', 1)->where('l.status', 'A'))
            ->where('u.status', 'A')->whereIn('u.unitstatus', array_keys(self::STATUS))
            ->when($this->allowedSites() !== null, fn ($q) => $q->whereIn('u.siteid', $this->allowedSites() ?: ['']))
            ->orderBy('u.unitcode')->get(['u.unitid', 'u.unitcode', 'u.siteid', 'u.unitstatus', 't.storename', 'l.pic_fo']);
        $mallNames = $this->mallNames();
        $fitoutUsers = $this->my()->table('user')->where('usertype', 'FITOUT')->where('status', 'A')->get(['username', 'name', 'email', 'siteid']);
        $names = $this->names($units->pluck('pic_fo')->all());

        $malls = $units->groupBy(fn ($u) => trim($u->siteid))->map(function ($us, $site) use ($mallNames, $fitoutUsers, $names) {
            $pics = collect($fitoutUsers)->filter(fn ($p) => trim($p->siteid) === $site)->mapWithKeys(fn ($p) => [$p->username => $p->name . ($p->email ? ' (' . $p->email . ')' : '')]);
            foreach ($us->pluck('pic_fo')->filter()->unique() as $p) {
                if (! $pics->has($p)) $pics[$p] = $names[$p] ?? $p;
            }

            return [
                'id' => $site, 'name' => $mallNames[$site] ?? $site,
                'tenants' => $us->map(fn ($u) => ['eid' => $this->unitEid($u->unitid), 'label' => $u->unitcode . ' — ' . ($u->storename ?: '-') . ' (' . (self::STATUS[$u->unitstatus] ?? $u->unitstatus) . ')'])->values(),
                'pics' => $pics->map(fn ($label, $user) => ['username' => $user, 'label' => $label])->values(),
            ];
        })->sortBy('name')->values();

        return response()->json(['malls' => $malls, 'today' => Carbon::today()->toDateString()]);
    }

    public function preview(Request $request)
    {
        $this->authorizeScreen();
        [$data, $v, $type, $site, $ws, $key] = $this->resolve($request);

        return response()->json(['data' => $data, 'saved_version' => $v, 'versions' => $this->versions($type, $site, $ws, $key), 'next_version' => ($this->versions($type, $site, $ws, $key)->max('v') ?? 0) + 1]);
    }

    public function export(Request $request)
    {
        $this->authorizeScreen();
        $format = $request->validate(['format' => ['required', 'in:xlsx,pdf']])['format'];
        [$d, $v] = $this->resolve($request);
        $name = $d['title'] . ' ' . $d['week_start'] . ($d['week_start'] !== $d['week_end'] ? ' - ' . $d['week_end'] : '') . ($v ? ' v' . $v : '');

        if ($format === 'pdf') {
            return Pdf::loadView('pages.tenancy.pdf.fitout-weekly', ['d' => $d, 'v' => $v])->setPaper('a4', 'landscape')->download($name . '.pdf');
        }

        $sheet = $this->sheet($d, $v);

        return Excel::download(new class($sheet) implements FromArray, ShouldAutoSize {
            public function __construct(private array $rows) {}
            public function array(): array { return $this->rows; }
        }, $name . '.xlsx');
    }

    /** A note that starts with = + - @ would run as a formula in Excel. */
    private function safe($v)
    {
        return is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    private function sheet(array $d, ?int $v): array
    {
        $out = [[$d['title']], [$d['label'] . ($v ? '  ·  v' . $v : '  ·  draft')], ['Mall', $d['mall']], []];
        if ($d['type'] === 'T') {
            $h = $d['head'];
            $out[] = ['Unit', $h['unit'], 'Tenant', $h['tenant'], 'Lantai', $h['floor'], 'Tipe', $h['type'] . ' (' . $h['items'] . ' item)', 'PIC FO', $h['pic'] ?? '-', 'Minggu ke', $h['week_no'] ?? '-', 'Target selesai', $h['target'] ?? '-'];
            $out[] = [];
            $out[] = ['Tanggal', 'Hari', '% Progress', 'Dari laporan?', 'Item selesai', 'Item on progress', 'Item total', 'Foto', 'Catatan', 'PIC FO'];
            foreach ($d['days'] as $x) {
                $out[] = [$x['date'], $x['kind'], $x['progress'] . '%', $x['has'] ? 'Ya' : 'Tidak ada laporan', $x['done'], $x['on'], $x['total'], $x['photos'], $this->safe($x['notes']), $x['by'] ?? '-'];
            }
            $m = $d['sum'];
            $out[] = [];
            $out[] = ['% Awal minggu', $m['awal'] . '%', '% Akhir minggu', $m['akhir'] . '%', 'Total kenaikan', ($m['rise'] >= 0 ? '+' : '') . $m['rise'] . '%', 'Laporan masuk', $m['reports'], 'Kepatuhan PIC (hari kerja)', $m['reported_work'] . '/' . $m['effective'], 'Bolos', $m['missed']];
            $out[] = ['Item baru selesai minggu ini', implode(', ', $m['finished']) ?: '-'];

            return $out;
        }
        $k = $d['kpi'];
        $out[] = $d['type'] === 'P'
            ? ['PIC FO', $d['scope_name'], 'Tenant dipegang', $k['total'], 'Laporan seminggu', $k['reports'], 'Tenant bolong', $k['no_report'], 'Rata-rata kenaikan', $k['avg_rise'] . '%']
            : ['Cakupan', $d['scope_name'], 'Total tenant aktif', $k['total'], 'Rata-rata progress akhir', $k['avg'] . '%', 'Tanpa laporan minggu ini', $k['no_report'], 'Stuck', $k['stuck']];
        $out[] = [];
        $out[] = ['#', 'Unit', 'Tenant', 'Lantai', 'Tipe', 'Status', 'PIC FO', '% Awal', '% Akhir', 'Selisih %', 'Tanggal Laporan Terakhir', 'Foto Terakhir', 'Catatan Terakhir'];
        foreach ($d['rows'] as $i => $r) {
            $out[] = [$i + 1, $r['unit'], $r['tenant'], $r['floor'], $r['type'], $r['status'], $r['pic'] ?? '-- Belum Ditugaskan --', $r['awal'] . '%', $r['akhir'] . '%',
                ($r['selisih'] >= 0 ? '+' : '') . $r['selisih'] . '%' . ($r['stuck'] ? ' (Stuck)' : ''), $r['last_date'] ?? '-', $r['photos'] ?: '-', $this->safe($r['no_report'] ? 'Tidak Ada Laporan Minggu Ini' : $r['notes'])];
        }

        return $out;
    }
}
