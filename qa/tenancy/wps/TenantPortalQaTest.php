<?php

namespace Tests\Feature\Qa;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * QA: the TENANT side (WPS app): login, SIK, SIA, SIMKB, Complaint.
 *
 * Runs against the TEST database (dbtenancytest) with the QA tenant user created for the current tenant (WARUNG LEKO).
 * Everything it creates is tagged "QA-<run>" and listed in qa/tenancy/out/state.json, so the back-office QA can continue
 * with the same documents and the cleanup can remove them. MAIL_MAILER=array (phpunit.xml): nothing is sent.
 *
 * Run: see qa/tenancy/run.ps1
 */
class TenantPortalQaTest extends TestCase
{
    private const USERNAME = 'tenant.leko';
    private const EMAIL = 'tenant.leko@example.test';
    private const PASSWORD = 'Tenant@12345';
    private const TENANT_ID = 2209;
    private const TENANT_CODE = 'TKK000001';
    private const SITE = 'KK';

    private static array $created = [];
    private static string $tag = '';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$tag = 'QA-' . date('Ymd-His');
    }

    public static function tearDownAfterClass(): void
    {
        $dir = dirname(__DIR__, 1);
        $out = (getenv('QA_OUT') ?: 'D:/Project IT/HR-Job-Portal-/qa/tenancy/out') . '/state.json';
        @mkdir(dirname($out), 0777, true);
        $old = is_file($out) ? (json_decode(file_get_contents($out), true) ?: []) : [];
        file_put_contents($out, json_encode(['tag' => self::$tag, 'docs' => array_merge($old['docs'] ?? [], self::$created)], JSON_PRETTY_PRINT));
        parent::tearDownAfterClass();
    }

    // ------------------------------------------------------------------ helpers

    /**
     * WPS's phpunit.xml forces an in-memory SQLite database so RefreshDatabase tests can't wipe a real one.
     * This test never migrates or truncates and needs the real TEST database, so it takes the name from .env itself.
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $env = \Dotenv\Dotenv::parse((string) file_get_contents($app->basePath('.env')));
        $database = $env['DB_DATABASE'] ?? '';
        if (! str_ends_with($database, 'test')) {
            throw new \RuntimeException("QA refuses to run: WPS .env points at '{$database}', not a test database.");
        }
        $app['config']->set('database.default', $env['DB_CONNECTION'] ?? 'mysql');
        $app['config']->set('database.connections.mysql.database', $database);
        $app['db']->purge('mysql');

        return $app;
    }

    private ?string $oldHash = null;

    /** The QA account's password may have been changed by hand: set the QA one for the test, restore it in tearDown. */
    protected function setUp(): void
    {
        parent::setUp();
        $row = DB::table('user')->where('username', self::USERNAME)->first();
        if ($row && ! \Illuminate\Support\Facades\Hash::check(self::PASSWORD, $row->password)) {
            $this->oldHash = $row->password;
            DB::table('user')->where('id', $row->id)->update(['password' => bcrypt(self::PASSWORD)]);
        }
    }

    protected function tearDown(): void
    {
        if ($this->oldHash !== null) {
            DB::table('user')->where('username', self::USERNAME)->update(['password' => $this->oldHash]);
            $this->oldHash = null;
        }
        parent::tearDown();
    }

    /** First active work hour of the doctype for the QA site (the ids change when the master data is edited). */
    private function workHourId(string $doctype): int
    {
        return (int) DB::table('msworkhour')->where('siteid', self::SITE)->where('doctype', $doctype)->where('status', 'A')->orderBy('id')->value('id');
    }

    private function tenantUser(): User
    {
        $u = User::where('username', self::USERNAME)->first();
        $this->assertNotNull($u, 'QA tenant user ' . self::USERNAME . ' does not exist (run step 2 of the QA setup).');

        return $u;
    }

    private function asTenant()
    {
        return $this->actingAs($this->tenantUser());
    }

    private function future(int $days): string
    {
        return now()->addDays($days)->format('Y-m-d');
    }

    private function track(string $type, string $table, string $col, string $needle): ?object
    {
        $row = DB::table($table)->where($col, 'like', "%{$needle}%")->orderByDesc('id')->first();
        if ($row) {
            self::$created[] = ['type' => $type, 'id' => $row->id, 'nbr' => $row->{match ($type) { 'SIK' => 'siknbr', 'SIA' => 'sianbr', 'SIMKB' => 'simkbnbr', default => 'complaintnbr' }}];
        }

        return $row;
    }

    private function sikPayload(array $over = []): array
    {
        return array_merge([
            'siteid' => self::SITE, 'departmentid' => 'TENANTRELATION', 'locationid' => 1, 'tenantid' => self::TENANT_CODE,
            'requestname' => 'QA Tenant', 'requestpenanggungjawab' => 'x', 'requestphone' => '0', 'requestalamat' => 'QA',
            'requestemail' => self::EMAIL, 'startdate' => $this->future(1), 'enddate' => $this->future(3), 'workhourid' => $this->workHourId('SIK'),
            'workdescription' => 'Pekerjaan ' . self::$tag, 'workerdescription' => '2 orang',
        ], $over);
    }

    private function siaPayload(array $over = []): array
    {
        return array_merge([
            'siteid' => self::SITE, 'departmentid' => 'TENANTRELATION', 'locationid' => 1, 'tenantid' => self::TENANT_CODE,
            'requestpenanggungjawab' => 'x', 'requestphone' => '0', 'requestemail' => self::EMAIL,
            'startdate' => $this->future(2), 'enddate' => $this->future(2), 'starttime' => '10:00', 'endtime' => '12:00',
            'eventtype' => 'Grand opening ' . self::$tag, 'eventlocation' => 'Depan toko', 'eventguests' => '50 orang',
            'coordinatorname' => 'QA Koordinator', 'picsecurity' => 'QA Security', 'picengineering' => 'QA Engineering',
            'organizername' => 'QA EO', 'organizerpic' => 'QA EO PIC', 'agreeterms' => 1,
        ], $over);
    }

    private function simkbPayload(array $over = []): array
    {
        return array_merge([
            'siteid' => self::SITE, 'departmentid' => 'TENANTRELATION', 'locationid' => 1, 'tenantid' => self::TENANT_CODE,
            'requestname' => 'QA Tenant', 'requestpenanggungjawab' => 'x', 'requestphone' => '0', 'requestemail' => self::EMAIL, 'requestalamat' => 'QA',
            'simkbtypeid' => 'Masuk', 'startdate' => $this->future(1), 'enddate' => $this->future(2), 'workhourid' => $this->workHourId('SIMKB'), 'gateid' => 'B3CL',
            'workdescription' => 'Barang masuk ' . self::$tag, 'workerdescription' => '2 orang',
        ], $over);
    }

    /** Run $fn with the tenant's permission flags changed, always restoring them. */
    private function withTenantFlags(array $flags, callable $fn): void
    {
        $orig = (array) DB::table('mstenant')->where('id', self::TENANT_ID)->first(array_keys($flags));
        DB::table('mstenant')->where('id', self::TENANT_ID)->update($flags);
        try {
            $fn();
        } finally {
            DB::table('mstenant')->where('id', self::TENANT_ID)->update($orig);
        }
    }

    // ------------------------------------------------------------------ 1. login

    public function test_login_page_opens(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_login_with_username(): void
    {
        $this->post('/login', ['login' => self::USERNAME, 'password' => self::PASSWORD])->assertRedirect();
        $this->assertAuthenticatedAs($this->tenantUser());
    }

    public function test_login_with_email(): void
    {
        $this->post('/login', ['login' => self::EMAIL, 'password' => self::PASSWORD])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_login_wrong_password_is_refused(): void
    {
        $this->from('/login')->post('/login', ['login' => self::USERNAME, 'password' => 'wrong-password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_unknown_user_is_refused(): void
    {
        $this->post('/login', ['login' => 'no.such.user', 'password' => 'x'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_empty_fields_are_refused(): void
    {
        $this->post('/login', [])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_login_inactive_tenant_user_is_refused(): void
    {
        $id = DB::table('user')->insertGetId([
            'name' => 'QA Inactive', 'siteid' => self::SITE, 'email' => 'qa.inactive@example.test', 'username' => 'qa.inactive', 'password' => bcrypt('Tenant@12345'),
            'usertype' => 'TENANT', 'status' => 'X', 'refid' => self::TENANT_CODE, 'created_user' => 'qa', 'created_datetime' => now(),
        ]);
        try {
            $this->post('/login', ['login' => 'qa.inactive', 'password' => 'Tenant@12345'])->assertSessionHasErrors('login');
            $this->assertGuest();
        } finally {
            DB::table('user')->where('id', $id)->delete();
        }
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => self::USERNAME, 'password' => 'bad' . $i]);
        }
        $this->post('/login', ['login' => self::USERNAME, 'password' => self::PASSWORD])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->asTenant()->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_guest_is_sent_to_login(): void
    {
        foreach (['/dashboard', '/sik', '/sia', '/simkb', '/complaints'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_tenant_user_is_linked_to_its_tenant(): void
    {
        $u = $this->tenantUser();
        $this->assertSame('TENANT', $u->usertype);
        $this->assertSame(self::TENANT_CODE, (string) $u->refid, 'user.refid must be the tenant code (mstenant.tenantid): WPS reads the tenant through it.');
        $this->assertNotNull($u->store(), 'msusertenant link (userid -> tenantid) is missing.');
        $this->assertSame(self::TENANT_CODE, (string) $u->store()->tenantid, 'msusertenant.tenantid and user.refid point to different tenants.');
        $this->assertSame('WARUNG LEKO', Tenant::where('tenantid', $u->refid)->first()->storename);
    }

    public function test_dashboard_opens_for_tenant(): void
    {
        $this->asTenant()->get('/dashboard')->assertOk();
    }

    public function test_pages_open_for_tenant(): void
    {
        foreach (['/sik', '/sia', '/simkb', '/complaints', '/notifications', '/profile', '/manual-book'] as $url) {
            $this->asTenant()->get($url)->assertOk();
        }
    }

    public function test_create_forms_open_for_tenant(): void
    {
        foreach (['/sik/create', '/sia/create', '/simkb/create'] as $url) {
            $this->asTenant()->get($url)->assertOk();
        }
        $this->asTenant()->get('/complaints/create', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }


    public function test_tenant_unit_and_floor_are_available_for_documents(): void
    {
        $t = Tenant::find(self::TENANT_ID);
        $this->assertNotEmpty($t->unit, 'Tenant->unit is empty: WPS still reads mstenant.unit, which was dropped (the unit now comes from msunit by unitid). Documents, PDFs, sidebar and profile show no unit.');
        $this->assertNotEmpty($t->floor?->floor, 'Tenant->floor is empty: WPS still reads mstenant.floorid, which was dropped (the floor now comes from msunit).');
    }

    public function test_tenant_sidebar_and_profile_show_the_unit(): void
    {
        $this->asTenant()->get('/profile')->assertOk()->assertSee('LG', false);
    }

    // ------------------------------------------------------------------ 2. SIK

    public function test_sik_empty_form_is_rejected(): void
    {
        $this->asTenant()->post('/sik', [])->assertSessionHasErrors(['siteid', 'locationid', 'tenantid', 'startdate', 'enddate', 'workhourid', 'workdescription']);
    }

    public function test_sik_dates_are_validated(): void
    {
        $this->asTenant()->post('/sik', $this->sikPayload(['startdate' => now()->subDay()->format('Y-m-d')]))->assertSessionHasErrors('startdate');
        $this->asTenant()->post('/sik', $this->sikPayload(['startdate' => $this->future(5), 'enddate' => $this->future(3)]))->assertSessionHasErrors('enddate');
        $this->asTenant()->post('/sik', $this->sikPayload(['enddate' => $this->future(40)]))->assertSessionHasErrors('enddate');
    }

    public function test_sik_for_another_store_is_rejected(): void
    {
        $other = DB::table('mstenant')->where('id', self::TENANT_ID)->first();
        $other = (array) $other;
        unset($other['id']);
        $other['tenantid'] = 'TKK999999'; unset($other['uniq_unit']);
        $other['storename'] = 'QA OTHER STORE';
        $other['unitid'] = null;
        $otherId = DB::table('mstenant')->insertGetId($other);
        try {
            $this->asTenant()->post('/sik', $this->sikPayload(['tenantid' => 'TKK999999']))->assertSessionHasErrors('tenantid');
        } finally {
            DB::table('mstenant')->where('id', $otherId)->delete();
        }
    }

    public function test_sik_blocked_when_tenant_is_warned_or_not_allowed(): void
    {
        $this->withTenantFlags(['is_warned' => 1, 'warning_reason' => 'QA warning'], function () {
            $this->asTenant()->post('/sik', $this->sikPayload())->assertSessionHasErrors('tenantid');
            $this->asTenant()->get('/sik/create')->assertStatus(302);
        });
        $this->withTenantFlags(['allow_sik' => 0], function () {
            $this->asTenant()->post('/sik', $this->sikPayload())->assertSessionHasErrors('tenantid');
        });
    }

    public function test_sik_create_show_message_print_and_cancel(): void
    {
        $r = $this->asTenant()->post('/sik', $this->sikPayload(['workdescription' => 'Pekerjaan ' . self::$tag . ' A']));
        $r->assertSessionHasNoErrors()->assertRedirect();
        $row = $this->track('SIK', 'trsik', 'workdescription', self::$tag . ' A');
        $this->assertNotNull($row, 'SIK row was not saved.');
        $this->assertSame('P', $row->status);
        $this->assertSame(self::TENANT_CODE, (string) $row->tenantid);
        $this->assertSame('tenant.leko', $row->created_user);
        $this->assertSame('Williem Halim', $row->requestpenanggungjawab, 'PIC must come from the tenant master.');
        $this->assertMatchesRegularExpression('/^SIK/', $row->siknbr);
        $this->assertGreaterThan(0, DB::table('trapproval')->where('doctype', 'SIK')->where('refnbr', $row->siknbr)->where('status', 'A')->count(), 'No approval steps were created.');
        $this->assertGreaterThan(0, DB::table('tractivity')->where('doctype', 'SIK')->where('refnbr', $row->siknbr)->count(), 'No activity logged.');

        $eid = hash_id($row->id);
        $this->asTenant()->get("/showsik/{$eid}")->assertOk()->assertSee($row->siknbr);
        $this->assertContains($this->asTenant()->get('/sik/' . hash_id($row->id) . '/print')->getStatusCode(), [403, 404], 'A pending document must not print.');
        $this->asTenant()->get('/sik')->assertOk()->assertSee($row->siknbr);

        $this->asTenant()->post('/sik/' . hash_id($row->id) . '/messages', ['message' => 'QA hello'])->assertRedirect();
        $this->assertTrue(DB::table('trmessage')->where('doctype', 'SIK')->where('refnbr', $row->siknbr)->where('message', 'QA hello')->exists(), 'Message not saved.');
        $this->asTenant()->post('/sik/' . hash_id($row->id) . '/messages', ['message' => ''])->assertSessionHasErrors('message');

        // a second document is cancelled; the first stays pending for the back-office QA
        $this->asTenant()->post('/sik', $this->sikPayload(['workdescription' => 'Pekerjaan ' . self::$tag . ' B']))->assertSessionHasNoErrors();
        $b = $this->track('SIK', 'trsik', 'workdescription', self::$tag . ' B');
        $this->assertNotNull($b);
        $this->asTenant()->post('/sik/' . hash_id($b->id) . '/cancel')->assertRedirect();
        $this->assertSame('X', DB::table('trsik')->where('id', $b->id)->value('status'), 'Owner cancel did not set status X.');
    }

    public function test_sik_of_another_requester_cannot_be_opened(): void
    {
        $other = DB::table('trsik')->where('tenantid', '!=', self::TENANT_CODE)->orderByDesc('id')->first();
        if (! $other) {
            $this->markTestSkipped('No SIK of another store in the test DB.');
        }
        $this->asTenant()->get('/showsik/' . hash_id($other->id))->assertForbidden();
        $this->asTenant()->post('/sik/' . hash_id($other->id) . '/messages', ['message' => 'x'])->assertForbidden();
    }

    public function test_documents_of_another_user_of_the_same_store_are_not_visible(): void
    {
        foreach (['trsik' => '/showsik/', 'trsia' => '/showsia/', 'trsimkb' => '/showsimkb/'] as $table => $show) {
            $doc = DB::table($table)->where('tenantid', self::TENANT_CODE)->where('created_user', '!=', self::USERNAME)->orderByDesc('id')->first();
            if (! $doc) {
                $this->markTestSkipped("No {$table} of this store created by another user.");
            }
            $this->asTenant()->get($show . hash_id($doc->id))->assertForbidden();
        }
    }

    // ------------------------------------------------------------------ 3. SIA

    public function test_sia_empty_form_is_rejected(): void
    {
        $this->asTenant()->post('/sia', [])->assertSessionHasErrors(['siteid', 'tenantid', 'startdate', 'starttime', 'eventtype', 'agreeterms']);
    }

    public function test_sia_blocked_when_not_allowed(): void
    {
        $this->withTenantFlags(['allow_sia' => 0], function () {
            $this->asTenant()->post('/sia', $this->siaPayload())->assertSessionHasErrors('tenantid');
        });
    }

    public function test_sia_create_show_print_and_cancel(): void
    {
        $this->asTenant()->post('/sia', $this->siaPayload(['eventtype' => 'Opening ' . self::$tag . ' A']))->assertSessionHasNoErrors()->assertRedirect();
        $row = $this->track('SIA', 'trsia', 'eventtype', self::$tag . ' A');
        $this->assertNotNull($row, 'SIA row was not saved.');
        $this->assertSame('P', $row->status);
        $this->assertGreaterThan(0, DB::table('trapproval')->where('doctype', 'SIA')->where('refnbr', $row->sianbr)->where('status', 'A')->count(), 'No approval steps were created.');
        $this->asTenant()->get('/showsia/' . hash_id($row->id))->assertOk();
        $this->assertContains($this->asTenant()->get('/sia/' . hash_id($row->id) . '/print')->getStatusCode(), [403, 404], 'A pending document must not print.');
        $this->asTenant()->post('/sia/' . hash_id($row->id) . '/messages', ['message' => 'QA hello SIA'])->assertRedirect();

        $this->asTenant()->post('/sia', $this->siaPayload(['eventtype' => 'Opening ' . self::$tag . ' B']))->assertSessionHasNoErrors();
        $b = $this->track('SIA', 'trsia', 'eventtype', self::$tag . ' B');
        $this->assertNotNull($b);
        $this->asTenant()->post('/sia/' . hash_id($b->id) . '/cancel')->assertRedirect();
        $this->assertSame('X', DB::table('trsia')->where('id', $b->id)->value('status'));
    }

    // ------------------------------------------------------------------ 4. SIMKB

    public function test_simkb_empty_form_is_rejected(): void
    {
        $this->asTenant()->post('/simkb', [])->assertSessionHasErrors(['siteid', 'tenantid', 'simkbtypeid', 'gateid', 'workhourid', 'workdescription']);
    }

    public function test_simkb_needs_exit_description_for_in_and_out(): void
    {
        $this->asTenant()->post('/simkb', $this->simkbPayload(['simkbtypeid' => 'Masuk & Keluar']))->assertSessionHasErrors('workdescription_keluar');
    }

    public function test_simkb_event_fields_are_required_when_event(): void
    {
        $this->asTenant()->post('/simkb', $this->simkbPayload(['isevent' => 1]))->assertSessionHasErrors(['namaevent', 'periodeawalevent', 'periodeakhirevent', 'lokasievent']);
    }

    public function test_simkb_blocked_per_type(): void
    {
        $this->withTenantFlags(['allow_simkb_in' => 0], function () {
            $this->asTenant()->post('/simkb', $this->simkbPayload(['simkbtypeid' => 'Masuk']))->assertSessionHasErrors();
        });
        $this->withTenantFlags(['allow_simkb_in' => 0, 'allow_simkb_out' => 0, 'allow_simkb_inout' => 0], function () {
            $this->asTenant()->post('/simkb', $this->simkbPayload())->assertSessionHasErrors();
        });
    }

    public function test_simkb_create_show_print_and_cancel(): void
    {
        $this->asTenant()->post('/simkb', $this->simkbPayload(['workdescription' => 'Barang masuk ' . self::$tag . ' A']))->assertSessionHasNoErrors()->assertRedirect();
        $row = $this->track('SIMKB', 'trsimkb', 'workdescription', self::$tag . ' A');
        $this->assertNotNull($row, 'SIMKB row was not saved.');
        $this->assertSame('P', $row->status);
        $this->assertGreaterThan(0, DB::table('trapproval')->where('doctype', 'SIMKB')->where('refnbr', $row->simkbnbr)->where('status', 'A')->count(), 'No approval steps were created.');
        $this->asTenant()->get('/showsimkb/' . hash_id($row->id))->assertOk();
        $this->assertContains($this->asTenant()->get('/simkb/' . hash_id($row->id) . '/print')->getStatusCode(), [403, 404], 'A pending document must not print.');
        $this->asTenant()->post('/simkb/' . hash_id($row->id) . '/messages', ['message' => 'QA hello SIMKB'])->assertRedirect();

        // Masuk & Keluar
        $this->asTenant()->post('/simkb', $this->simkbPayload(['simkbtypeid' => 'Masuk & Keluar', 'workdescription' => 'Barang masuk ' . self::$tag . ' B', 'workdescription_keluar' => 'Barang keluar']))->assertSessionHasNoErrors();
        $b = $this->track('SIMKB', 'trsimkb', 'workdescription', self::$tag . ' B');
        $this->assertNotNull($b);
        $this->asTenant()->post('/simkb/' . hash_id($b->id) . '/cancel')->assertRedirect();
        $this->assertSame('X', DB::table('trsimkb')->where('id', $b->id)->value('status'));
    }

    // ------------------------------------------------------------------ 5. Complaint

    public function test_complaint_is_validated(): void
    {
        $this->asTenant()->post('/complaints', [])->assertSessionHasErrors(['categoryid', 'description']);
        $this->asTenant()->post('/complaints', ['categoryid' => 99999, 'description' => 'x'])->assertSessionHasErrors('categoryid');
    }

    public function test_complaint_create_and_show(): void
    {
        $this->asTenant()->post('/complaints', ['categoryid' => 8, 'description' => 'QA complaint ' . self::$tag])->assertSessionHasNoErrors()->assertRedirect();
        $row = $this->track('COMPLAINT', 'tr_complaint', 'description', self::$tag);
        $this->assertNotNull($row, 'Complaint was not saved.');
        $this->assertSame(self::TENANT_CODE, (string) $row->tenantid);
        $this->assertSame(self::SITE, $row->siteid);
        $this->assertNotNull($row->floorid, 'tr_complaint.floorid is empty: WPS reads the floor from mstenant.floorid, which no longer exists (the floor now comes from msunit).');
        $this->assertTrue(DB::table('tr_complaint_activity')->where('complaintnbr', $row->complaintnbr)->exists(), 'No activity row for the new complaint.');
        $this->asTenant()->get('/complaints/' . hash_id($row->id))->assertOk()->assertSee($row->complaintnbr);
        $this->asTenant()->get('/complaints')->assertOk()->assertSee($row->complaintnbr);
    }

    public function test_complaint_of_another_tenant_cannot_be_opened(): void
    {
        $other = DB::table('tr_complaint')->where('tenantid', '!=', self::TENANT_CODE)->orderByDesc('id')->first();
        $this->assertNotNull($other, 'No complaint of another tenant to test with.');
        $this->assertContains($this->asTenant()->get('/complaints/' . hash_id($other->id))->getStatusCode(), [403, 404]);
    }
}
