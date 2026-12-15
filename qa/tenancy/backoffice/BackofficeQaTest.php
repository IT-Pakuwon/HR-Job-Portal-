<?php

namespace Tests\Feature\Qa;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

/**
 * QA: the BACK-OFFICE side (this app): Tenancy Support > SIK / SIA / SIMKB / Complaint, and the data they read.
 *
 * It continues with the documents the tenant QA (wps/TenantPortalQaTest.php) created: qa/tenancy/out/state.json.
 * Test database only (dbtenancytest). After the last test the QA documents are removed (set QA_KEEP=1 to keep them).
 */
class BackofficeQaTest extends TestCase
{
    private static function stateFile(): string
    {
        return (getenv('QA_OUT') ?: 'D:/Project IT/HR-Job-Portal-/qa/tenancy/out') . '/state.json';
    }

    private function docs(string $type): array
    {
        $state = is_file(self::stateFile()) ? json_decode(file_get_contents(self::stateFile()), true) : [];

        return array_values(array_filter($state['docs'] ?? [], fn ($d) => $d['type'] === $type));
    }

    /** A pending (status P) QA document of the type, or skip the test when the tenant QA did not create one. */
    private function pendingDoc(string $type): array
    {
        $table = ['SIK' => 'trsik', 'SIA' => 'trsia', 'SIMKB' => 'trsimkb'][$type];
        foreach (array_reverse($this->docs($type)) as $d) {
            if (DB::connection('mysql5')->table($table)->where('id', $d['id'])->where('status', 'P')->exists()) {
                return $d;
            }
        }
        $this->markTestSkipped("No pending QA {$type} exists: run the tenant QA first.");
    }

    private function admin(): User
    {
        foreach (User::query()->limit(300)->get() as $u) {
            if ($u->isPrimaryAdmin()) {
                return $u;
            }
        }
        $this->fail('No primary admin user found in the test IAM database.');
    }

    private function asAdmin()
    {
        return $this->actingAs($this->admin());
    }

    // ------------------------------------------------------------------ database health

    public function test_all_tenancy_views_can_be_read(): void
    {
        $db = DB::connection('mysql5');
        $broken = [];
        foreach ($db->select('select table_name n from information_schema.views where table_schema = database()') as $v) {
            $n = $v->n ?? $v->N;
            try {
                $db->select("select * from `{$n}` limit 1");
            } catch (\Throwable $e) {
                $broken[] = $n;
            }
        }
        $this->assertSame([], $broken, 'Views that cannot be read: ' . implode(', ', $broken));
    }

    public function test_every_active_tenant_has_an_existing_unit(): void
    {
        $db = DB::connection('mysql5');
        $bad = $db->table('mstenant as t')->leftJoin('msunit as u', 'u.unitid', '=', 't.unitid')->where('t.status', '<>', 'X')->whereNull('u.id')->pluck('t.storename')->all();
        $this->assertSame([], $bad, 'Tenants without a Master Unit: ' . implode(', ', $bad));
    }

    public function test_tenant_users_point_to_existing_tenants(): void
    {
        $db = DB::connection('mysql5');
        $users = $db->table('user as u')->leftJoin('mstenant as t', 't.tenantid', '=', 'u.refid')->where('u.usertype', 'TENANT')->where('u.status', 'A')->whereNull('t.id')->count();
        $links = $db->table('msusertenant as l')->leftJoin('mstenant as t', 't.tenantid', '=', 'l.tenantid')->where('l.status', 'A')->whereNull('t.id')->count();
        $this->assertSame(0, $users + $links, "Active tenant login accounts pointing to a tenant that no longer exists: user.refid = {$users}, msusertenant.tenantid = {$links}.");
    }

    public function test_tenant_user_and_link_agree(): void
    {
        $db = DB::connection('mysql5');
        $bad = $db->table('user as u')->join('msusertenant as l', 'l.userid', '=', 'u.id')->where('u.usertype', 'TENANT')->whereColumn('u.refid', '<>', 'l.tenantid')->count();
        $this->assertSame(0, $bad, "{$bad} tenant accounts where user.refid and msusertenant.tenantid point to different tenants.");
    }

    public function test_documents_point_to_existing_tenants(): void
    {
        $db = DB::connection('mysql5');
        $out = [];
        foreach (['trsik' => 'SIK', 'trsia' => 'SIA', 'trsimkb' => 'SIMKB'] as $t => $label) {
            $n = $db->table("{$t} as d")->leftJoin('mstenant as m', 'm.tenantid', '=', 'd.tenantid')->whereNull('m.id')->count();
            if ($n) {
                $out[] = "{$label}: {$n}";
            }
        }
        $this->assertSame([], $out, 'Documents whose tenant no longer exists in mstenant (' . implode(', ', $out) . ').');
    }

    public function test_every_doc_type_has_approval_rules_with_active_approvers(): void
    {
        $db = DB::connection('mysql5');
        $problems = [];
        foreach (['SIK', 'SIA', 'SIMKB'] as $type) {
            $rules = $db->table('msapproval')->where('doctype', $type)->where('siteid', 'KK')->where('status', 'A')->get();
            if ($rules->isEmpty()) {
                $problems[] = "{$type}: no approval rule for site KK";
                continue;
            }
            foreach ($rules as $r) {
                $names = array_filter(array_map('trim', explode(',', $r->username)));
                $active = $db->table('user')->whereIn('username', $names)->where('status', 'A')->count();
                if (! $active) {
                    $problems[] = "{$type} step {$r->urutan}: none of the approvers (" . $r->username . ') is an active user';
                }
            }
        }
        $this->assertSame([], $problems, implode('; ', $problems));
    }

    public function test_site_setup_exists_for_every_active_site(): void
    {
        $db = DB::connection('mysql5');
        $problems = [];
        foreach ($db->table('mssite')->where('status', 'A')->pluck('siteid') as $site) {
            foreach (['SIK', 'SIA', 'SIMKB'] as $type) {
                if (! $db->table('msdepartment')->where('siteid', $site)->where('doctype', $type)->where('status', 'A')->exists()) {
                    $problems[] = "{$site}/{$type}: no department";
                }
                if (! $db->table('msworkhour')->where('siteid', $site)->where('doctype', $type)->where('status', 'A')->exists() && $type !== 'SIA') {
                    $problems[] = "{$site}/{$type}: no work hour";
                }
            }
            if (! $db->table('mslocation')->where('siteid', $site)->where('status', 'A')->exists()) {
                $problems[] = "{$site}: no location";
            }
        }
        $this->assertSame([], $problems, implode('; ', $problems));
    }

    // ------------------------------------------------------------------ back-office pages

    public function test_lists_and_data_endpoints_open(): void
    {
        foreach (['tenantsupport.sik', 'tenantsupport.sik.data', 'tenantsupport.sia', 'tenantsupport.sia.data', 'tenantsupport.sikmb', 'tenantsupport.simkb.data',
                  'tenantsupport.complaint', 'tenantsupport.complaint.data'] as $name) {
            $r = $this->asAdmin()->get(route($name));
            $this->assertSame(200, $r->getStatusCode(), "{$name} returned " . $r->getStatusCode());
        }
    }

    public function test_exports_open(): void
    {
        foreach (['tenantsupport.sik.export', 'tenantsupport.sia.export', 'tenantsupport.simkb.export'] as $name) {
            $r = $this->asAdmin()->get(route($name));
            $this->assertSame(200, $r->getStatusCode(), "{$name} returned " . $r->getStatusCode());
        }
    }

    public function test_pages_refuse_a_user_without_the_role(): void
    {
        $plain = null;
        foreach (User::query()->limit(400)->get() as $u) {
            if (! $u->isPrimaryAdmin() && ! $u->hasRole('ACCESSTS') && ! $u->hasRole('ACCESSTR')) {
                $plain = $u;
                break;
            }
        }
        if (! $plain) {
            $this->markTestSkipped('No user without ACCESSTS / ACCESSTR to test with.');
        }
        foreach (['tenantsupport.sik.data', 'tenantsupport.sia.data', 'tenantsupport.simkb.data', 'tenantsupport.complaint.data'] as $name) {
            $this->actingAs($plain)->get(route($name))->assertForbidden();
        }
    }

    public function test_tenant_created_documents_show_up_in_the_back_office(): void
    {
        foreach ([['SIK', 'tenantsupport.sik.data'], ['SIA', 'tenantsupport.sia.data'], ['SIMKB', 'tenantsupport.simkb.data']] as [$type, $route]) {
            $d = $this->pendingDoc($type);
            // allsites = the admin's "All List"; "My List" only holds the admin's own companies
            $r = $this->asAdmin()->getJson(route($route, ['search' => $d['nbr'], 'status' => 'ALL', 'allsites' => 1]));
            $r->assertOk();
            $this->assertStringContainsString($d['nbr'], json_encode($r->json()), "{$type} {$d['nbr']} created by the tenant is not in the back-office list.");
        }
    }

    public function test_document_detail_pages_open(): void
    {
        foreach ([['SIK', 'tenantsupport.sik.show'], ['SIA', 'tenantsupport.sia.show'], ['SIMKB', 'tenantsupport.simkb.show']] as [$type, $route]) {
            $d = $this->pendingDoc($type);
            $r = $this->asAdmin()->get(route($route, Hashids::encode($d['id'])));
            $this->assertSame(200, $r->getStatusCode(), "{$type} detail returned " . $r->getStatusCode());
        }
    }

    public function test_pending_document_cannot_get_a_permit_yet(): void
    {
        $wrong = [];
        foreach ([['SIK', 'tenantsupport.sik.permit'], ['SIA', 'tenantsupport.sia.permit'], ['SIMKB', 'tenantsupport.simkb.permit']] as [$type, $route]) {
            $d = $this->pendingDoc($type);
            $code = $this->asAdmin()->get(route($route, Hashids::encode($d['id'])))->getStatusCode();
            if (! in_array($code, [403, 404, 422], true)) {
                $wrong[] = "{$type} permit of a pending document returned {$code}";
            }
        }
        $this->assertSame([], $wrong, implode('; ', $wrong) . ' (the tenant app only prints a completed document).');
    }

    public function test_reject_needs_a_reason(): void
    {
        foreach ([['SIK', 'tenantsupport.sik.action'], ['SIA', 'tenantsupport.sia.action'], ['SIMKB', 'tenantsupport.simkb.action']] as [$type, $route]) {
            $d = $this->pendingDoc($type);
            $r = $this->asAdmin()->postJson(route($route, Hashids::encode($d['id'])), ['action' => 'R', 'notes' => '']);
            $this->assertSame(422, $r->getStatusCode(), "{$type}: rejecting without a reason returned " . $r->getStatusCode());
        }
    }

    public function test_back_office_message_on_a_document(): void
    {
        foreach ([['SIK', 'tenantsupport.sik.message', 'trsik'], ['SIA', 'tenantsupport.sia.message', 'trsia'], ['SIMKB', 'tenantsupport.simkb.message', 'trsimkb']] as [$type, $route]) {
            $d = $this->pendingDoc($type);
            $r = $this->asAdmin()->postJson(route($route, Hashids::encode($d['id'])), ['message' => 'QA back-office reply']);
            $this->assertContains($r->getStatusCode(), [200, 201], "{$type}: message returned " . $r->getStatusCode() . ' ' . substr($r->getContent(), 0, 200));
            $this->assertTrue(DB::connection('mysql5')->table('trmessage')->where('doctype', $type)->where('refnbr', $d['nbr'])->where('message', 'QA back-office reply')->exists(), "{$type}: message not saved.");
        }
    }

    /** Approve step by step as the real approvers; needs a back-office login (ms_user) for each approver. */
    public function test_approver_can_approve_a_sik(): void
    {
        $d = $this->pendingDoc('SIK');
        $db = DB::connection('mysql5');
        $step = $db->table('trapproval')->where('doctype', 'SIK')->where('refnbr', $d['nbr'])->where('status', 'A')->where('progressapproval', 1)->orderBy('nomor')->first();
        $this->assertNotNull($step, 'The SIK has no waiting approval step.');
        $names = array_filter(array_map('trim', explode(',', $step->username)));
        $user = null;
        foreach ($names as $n) {
            $u = User::where('username', $n)->first();
            if ($u && $u->hasRole('ACCESSTS')) {
                $user = $u;
                break;
            }
        }
        if (! $user) {
            $this->markTestSkipped('None of the approvers of step ' . $step->urutan . ' (' . $step->username . ') can log in to this app with the ACCESSTS role: approval cannot be exercised.');
        }
        $r = $this->actingAs($user)->postJson(route('tenantsupport.sik.action', Hashids::encode($d['id'])), ['action' => 'A', 'notes' => 'QA approve']);
        $this->assertSame(200, $r->getStatusCode(), 'Approve returned ' . $r->getStatusCode() . ' ' . substr($r->getContent(), 0, 200));
    }

    // ------------------------------------------------------------------ complaint

    public function test_complaint_back_office_flow(): void
    {
        $docs = $this->docs('COMPLAINT');
        if (! $docs) {
            $this->markTestSkipped('No QA complaint: run the tenant QA first.');
        }
        $c = end($docs);
        $eid = Hashids::encode($c['id']);
        $this->asAdmin()->get(route('tenantsupport.complaint.show', $eid))->assertOk();
        $this->asAdmin()->postJson(route('tenantsupport.complaint.message', $eid), ['message' => 'QA reply'])->assertSuccessful();
        $r = $this->asAdmin()->postJson(route('tenantsupport.complaint.action', $eid), ['action' => 'process']);
        $this->assertContains($r->getStatusCode(), [200, 409], 'Process returned ' . $r->getStatusCode() . ' ' . substr($r->getContent(), 0, 200));
        $this->asAdmin()->postJson(route('tenantsupport.complaint.action', $eid), ['action' => 'cancel', 'description' => ''])->assertStatus(422);
    }

    // ------------------------------------------------------------------ Master data of the QA tenant

    public function test_qa_tenant_master_data_is_complete(): void
    {
        $db = DB::connection('mysql5');
        $t = $db->table('mstenant')->where('id', 2209)->first();
        $this->assertNotNull($t);
        $missing = [];
        foreach (['storename', 'siteid', 'unitid', 'picname', 'picphone', 'picemail', 'tenantcompanyid'] as $f) {
            if (trim((string) $t->$f) === '') {
                $missing[] = $f;
            }
        }
        $this->assertSame([], $missing, 'Required master fields empty: ' . implode(', ', $missing));
        $this->assertTrue($db->table('msunit')->where('unitid', $t->unitid)->exists(), 'The unit of the QA tenant does not exist.');
    }

    // ------------------------------------------------------------------ cleanup (keep this test last)

    public function test_zz_cleanup_qa_documents(): void
    {
        if (getenv('QA_KEEP') === '1') {
            $this->markTestSkipped('QA_KEEP=1: documents kept.');
        }
        $db = DB::connection('mysql5');
        $state = is_file(self::stateFile()) ? json_decode(file_get_contents(self::stateFile()), true) : [];
        $removed = 0;
        foreach ($state['docs'] ?? [] as $d) {
            if ($d['type'] === 'COMPLAINT') {
                $db->table('tr_complaint_activity')->where('complaintnbr', $d['nbr'])->delete();
                $db->table('tr_complaint')->where('id', $d['id'])->delete();
            } else {
                $table = ['SIK' => 'trsik', 'SIA' => 'trsia', 'SIMKB' => 'trsimkb'][$d['type']];
                foreach (['tractivity', 'trapproval', 'trmessage', 'trextenddate', 'msattachment'] as $child) {
                    $db->table($child)->where('doctype', $d['type'])->where('refnbr', $d['nbr'])->delete();
                }
                $db->table('notifications')->where('data', 'like', '%' . $d['nbr'] . '%')->delete();
                $db->table($table)->where('id', $d['id'])->delete();
            }
            $removed++;
        }
        @unlink(self::stateFile());
        $this->assertGreaterThanOrEqual(0, $removed);
    }
}
