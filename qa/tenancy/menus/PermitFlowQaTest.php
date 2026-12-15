<?php

namespace Tests\Feature\Qa;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

/**
 * QA: the life of a permit on all six screens (SIK, SIKMB, SIA, SIKFO, SIMBFO, SIKBFO) plus the Checker.
 * Every test seeds its own document and runs inside a rolled-back transaction. Test database only; mail driver is "array".
 */
class PermitFlowQaTest extends TestCase
{
    private const CONNECTIONS = ['mysql', 'mysql5', 'pgsql', 'pgsql2', 'pgsql7'];

    /** route key => [table, number column, date column, doctype, table to clone a row from] */
    private const TYPES = [
        'sik'    => ['trsik', 'siknbr', 'sikdate', 'SIK', 'trsik'],
        'simkb'  => ['trsimkb', 'simkbnbr', 'simkbdate', 'SIMKB', 'trsimkb'],
        'sia'    => ['trsia', 'sianbr', 'siadate', 'SIA', 'trsia'],
        'sikfo'  => ['trsikfo', 'siknbr', 'sikdate', 'SIKFO', 'trsik'],
        'simbfo' => ['trsimbfo', 'simkbnbr', 'simkbdate', 'SIMBFO', 'trsimkb'],
        'sikbfo' => ['trsikbfo', 'simkbnbr', 'simkbdate', 'SIKBFO', 'trsimkb'],
    ];

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::CONNECTIONS as $c) {
            DB::connection($c)->beginTransaction();
        }
        config(['logging.default' => 'null', 'mail.default' => 'array']);
    }

    protected function tearDown(): void
    {
        foreach (self::CONNECTIONS as $c) {
            while (DB::connection($c)->transactionLevel() > 0) {
                DB::connection($c)->rollBack();
            }
        }
        parent::tearDown();
    }

    // ------------------------------------------------------------------ helpers

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        foreach (User::query()->where('status', 'A')->limit(400)->get() as $u) {
            if ($u->isPrimaryAdmin()) {
                return $this->admin = $u;
            }
        }
        $this->fail('No primary admin.');
    }

    /** A pending document of the type, with approval steps for the given approvers. */
    private function seedDoc(string $key, array $approvers, array $over = []): array
    {
        [$table, $nbrCol, $dateCol, $doctype, $from] = self::TYPES[$key];
        $db = DB::connection('mysql5');
        $row = (array) $db->table($from)->orderByDesc('id')->first();
        $this->assertNotEmpty($row, "No {$from} row to copy.");
        $cols = array_map(fn ($c) => $c->Field, $db->select("show columns from `{$table}`"));
        $data = array_intersect_key($row, array_flip($cols));
        unset($data['id']);
        $nbr = 'QA' . substr($doctype, 0, 4) . random_int(100000, 999999);
        $today = now('Asia/Jakarta')->toDateString();
        $data = array_merge($data, [
            $nbrCol => $nbr, $dateCol => now()->format('Y-m-d H:i:s'), 'status' => 'P', 'siteid' => 'KK', 'tenantid' => 'TKK000001',
            'created_user' => 'tenant.leko', 'startdate' => $today, 'enddate' => now()->addDays(3)->toDateString(),
        ], $over);
        if (in_array('extendenddate', $cols, true)) {
            $data['extendenddate'] = null;
            $data['extendstartdate'] = null;
        }
        $id = $db->table($table)->insertGetId($data);

        foreach ($approvers as $i => $username) {
            $db->table('trapproval')->insert([
                'refnbr' => $nbr, 'doctype' => $doctype, 'siteid' => 'KK', 'departmentid' => $data['departmentid'] ?? 'TENANTRELATION',
                'nomor' => $i + 1, 'urutan' => $i + 1, 'username' => $username, 'accesstype' => 'Approve', 'conditiontype' => 'All',
                'progressapproval' => $i === 0 ? 1 : 0, 'aprvresult' => 'P', 'aprvtotalday' => 0, 'status' => 'A',
                'created_user' => 'tenant.leko', 'created_datetime' => now(), 'lastupdate_user' => 'tenant.leko', 'lastupdate_datetime' => now(),
            ]);
        }

        return ['id' => $id, 'nbr' => $nbr, 'eid' => Hashids::encode($id), 'table' => $table, 'doctype' => $doctype];
    }

    private function docStatus(array $d): string
    {
        return DB::connection('mysql5')->table($d['table'])->where('id', $d['id'])->value('status');
    }

    private function ok($r, string $label, int $code = 200): void
    {
        $e = $r->baseResponse->exception ?? null;
        $this->assertSame($code, $r->getStatusCode(), "{$label}: " . ($e ? $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : mb_substr($r->getContent(), 0, 250)));
    }

    public static function types(): array
    {
        return array_combine(array_keys(self::TYPES), array_map(fn ($k) => [$k], array_keys(self::TYPES)));
    }

    // ------------------------------------------------------------------ flows

    /** @dataProvider types */
    public function test_open_print_message_and_full_approval(string $key): void
    {
        $me = $this->admin()->username;
        $d = $this->seedDoc($key, [$me, $me]);
        $as = fn () => $this->actingAs($this->admin());
        $route = fn (string $n, array $p = []) => route("tenantsupport.{$key}" . ($n ? ".{$n}" : ''), $p);

        $list = $as()->getJson($key === 'simkb' ? route('tenantsupport.simkb.data', ['search' => $d['nbr'], 'allsites' => 1]) : $route('data', ['search' => $d['nbr'], 'allsites' => 1]));
        $this->ok($list, 'list');
        $this->assertStringContainsString($d['nbr'], $list->getContent(), 'The new document is not in the list.');

        $this->ok($as()->get($route('show', [$d['eid']])), 'detail page');
        $show = $as()->getJson($route('show', [$d['eid']]));
        $this->ok($show, 'detail data');
        $this->assertTrue($show->json('can.approve'), 'The approver of step 1 cannot approve.');
        $this->ok($as()->get($route('print', [$d['eid']])), 'print');
        $this->ok($as()->get($route('permit', [$d['eid']])), 'permit of a pending document', 403);
        $this->ok($as()->postJson($route('message', [$d['eid']]), ['message' => 'QA hello @tenant.leko']), 'message');
        $this->assertTrue(DB::connection('mysql5')->table('trmessage')->where('refnbr', $d['nbr'])->where('doctype', $d['doctype'])->exists(), 'Message saved under another doctype.');
        $this->ok($as()->postJson($route('upload', [$d['eid']]), []), 'upload without file', 422);

        $opts = $as()->getJson($route('approver-options', [$d['eid']]));
        $this->ok($opts, 'approver options');
        if ($extra = $opts->json('data.0.username')) {
            $this->ok($as()->postJson($route('approver', [$d['eid']]), ['username' => $extra, 'notes' => 'QA add']), 'add approver');
            $added = DB::connection('mysql5')->table('trapproval')->where('refnbr', $d['nbr'])->where('username', $extra)->first();
            $this->assertNotNull($added, 'Added approver not saved.');
            $this->assertSame('1.1', (string) $added->urutan);
            // hand the added step to the admin so the flow can be finished
            DB::connection('mysql5')->table('trapproval')->where('id', $added->id)->update(['username' => $me]);
        }

        $steps = DB::connection('mysql5')->table('trapproval')->where('refnbr', $d['nbr'])->where('aprvresult', 'P')->count();
        for ($i = 0; $i < $steps; $i++) {
            $this->assertSame('P', $this->docStatus($d), 'Completed before the last step.');
            $this->ok($as()->postJson($route('action', [$d['eid']]), ['action' => 'A']), 'approve step ' . ($i + 1));
        }
        $this->assertSame('C', $this->docStatus($d));
        $this->ok($as()->postJson($route('action', [$d['eid']]), ['action' => 'A']), 'approving a completed document', 409);

        $permit = $as()->get($route('permit', [$d['eid']]));
        $this->ok($permit, 'permit');
        $this->assertStringContainsString('application/pdf', $permit->headers->get('content-type'));
        $this->ok($this->get(URL::signedRoute("tenantsupport.{$key}.verify", ['eid' => $d['eid']])), 'public verify page');
        $this->ok($this->get("/verify/tenant-{$key}/{$d['eid']}"), 'unsigned verify link', 403);
        foreach (['xlsx', 'csv'] as $format) {
            $this->ok($as()->get($route('export', ['format' => $format, 'search' => $d['nbr'], 'allsites' => 1])), "export {$format}");
        }
    }

    /** @dataProvider types */
    public function test_revise_and_reject(string $key): void
    {
        $me = $this->admin()->username;
        $as = fn () => $this->actingAs($this->admin());

        foreach (['D' => 'H', 'R' => 'R'] as $action => $expected) {
            $d = $this->seedDoc($key, [$me, $me]);
            $url = route("tenantsupport.{$key}.action", $d['eid']);
            $this->ok($as()->postJson($url, ['action' => $action, 'notes' => '  ']), 'reason is required', 422);
            $this->ok($as()->postJson($url, ['action' => $action, 'notes' => 'QA reason']), "action {$action}");
            $this->assertSame($expected, $this->docStatus($d));
            $show = $as()->getJson(route("tenantsupport.{$key}.show", $d['eid']));
            $this->ok($show, 'detail after action');
            $this->assertFalse($show->json('can.approve'));
            $this->assertStringContainsString('QA reason', (string) $show->json('reason'));
            $this->ok($as()->postJson($url, ['action' => 'A']), 'approve after revise / reject', 409);
        }
    }

    /** @dataProvider types */
    public function test_someone_elses_turn_cannot_approve_or_add_an_approver(string $key): void
    {
        $d = $this->seedDoc($key, ['nobody.qa']);
        $as = fn () => $this->actingAs($this->admin());
        $this->ok($as()->postJson(route("tenantsupport.{$key}.action", $d['eid']), ['action' => 'A']), 'approve out of turn', 409);
        $this->ok($as()->getJson(route("tenantsupport.{$key}.approver-options", $d['eid'])), 'approver options out of turn', 403);
        $this->ok($as()->postJson(route("tenantsupport.{$key}.approver", $d['eid']), ['username' => 'x', 'notes' => 'y']), 'add approver out of turn', 403);
        $this->assertSame('P', $this->docStatus($d));
    }

    // ------------------------------------------------------------------ Checker TS

    public function test_checker_lists_looks_up_and_logs_check_in_and_out(): void
    {
        $as = fn () => $this->actingAs($this->admin());
        // key of the WPS tenant app's own link for each type
        $wps = ['sik' => 'showsik/', 'simkb' => 'showsimkb/', 'sia' => 'showsia/', 'sikfo' => 'showsik/fo-', 'simbfo' => 'showsimkb/in-', 'sikbfo' => 'showsimkb/out-'];
        $hash = new \Hashids\Hashids((string) config('services.wps.hashids_salt'), (int) config('services.wps.hashids_length'));
        $this->assertNotEmpty(config('services.wps.hashids_salt'), 'WPS_HASHIDS_SALT is not set.');
        foreach (self::TYPES as $key => [, , , $type]) {
            $d = $this->seedDoc($key, [], ['status' => 'C']);
            $list = $as()->getJson(route('tenantsupport.checker.list', ['search' => $d['nbr'], 'allsites' => 1]));
            $this->ok($list, 'checker list');
            $this->assertStringContainsString($d['nbr'], $list->getContent(), "{$type} completed permit missing from the checker.");

            $code = URL::signedRoute("tenantsupport.{$key}.verify", ['eid' => $d['eid']]);
            $look = $as()->postJson(route('tenantsupport.checker.lookup'), ['code' => $code]);
            $this->ok($look, "{$type} QR lookup");
            $this->assertSame('NONE', $look->json('state'));
            $this->assertSame([$type, $d['nbr']], [$look->json('type'), $look->json('number')]);
            $app = $as()->postJson(route('tenantsupport.checker.lookup'), ['code' => 'http://wps.test/' . $wps[$key] . $hash->encode($d['id'])]);
            $this->ok($app, "{$type} WPS app QR");
            $this->assertSame([$type, $d['nbr']], [$app->json('type'), $app->json('number')]);
            $filtered = $as()->getJson(route('tenantsupport.checker.list', ['type' => $type, 'search' => $d['nbr'], 'allsites' => 1]));
            $this->assertSame([$d['nbr']], array_column($filtered->json('data'), 'number'), "{$type} type filter");
            $this->ok($as()->postJson(route('tenantsupport.checker.lookup'), ['code' => $code . 'x']), 'tampered QR', 422);

            $pick = ['type' => $type, 'eid' => $d['eid']];
            $this->ok($as()->postJson(route('tenantsupport.checker.record'), $pick + ['action' => 'OUT']), 'out before in', 422);
            $this->ok($as()->postJson(route('tenantsupport.checker.record'), $pick + ['action' => 'IN', 'post' => 'POSKO']), 'posko in without people', 422);
            $this->ok($as()->postJson(route('tenantsupport.checker.record'), $pick + ['action' => 'IN', 'post' => 'SECURITY']), 'security in without PIC', 422);
            DB::connection('mysql5')->table('tr_ts_checkinout')->insert([
                'doctype' => $type, 'ref_id' => $d['id'], 'ref_nbr' => $d['nbr'], 'action' => 'IN', 'post' => 'POSKO', 'checked_by' => 'qa', 'checked_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            ]);
            $out = $as()->postJson(route('tenantsupport.checker.record'), $pick + ['action' => 'OUT', 'post' => 'POSKO']);
            $this->ok($out, 'check out');
            $this->assertSame('OUT', $out->json('state'));
            $this->assertSame(1, \App\Http\Controllers\TenantSupportCheckerController::permitLog($type, $d['id'])->where('action', 'OUT')->count(), "{$type} permit PDF check log");
        }
    }

    public function test_checker_refuses_a_wps_link_with_the_wrong_prefix(): void
    {
        foreach (['showsik/in-abc12345', 'showsimkb/fo-abc12345', 'showsia/out-abc12345'] as $path) {
            $this->ok($this->actingAs($this->admin())->postJson(route('tenantsupport.checker.lookup'), ['code' => "http://wps.test/{$path}"]), $path, 422);
        }
    }

    public function test_checker_refuses_a_permit_that_is_not_approved(): void
    {
        $d = $this->seedDoc('sik', []);
        $this->ok($this->actingAs($this->admin())->postJson(route('tenantsupport.checker.record'), ['type' => 'SIK', 'eid' => $d['eid'], 'action' => 'IN']), 'pending permit', 422);
    }
}
