<?php

namespace Tests\Feature\Qa;

use App\Models\User;
use App\Support\TenantRelationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

/**
 * QA: what a user can do on the TR Log screens (Complaint, Tenant Activity, Violation, Daily Checklist, Calendar Event)
 * and on Master Data. Every test runs inside a rolled-back transaction. Test database only; no mail leaves the machine,
 * and no file is put in storage.
 */
class LogAndMasterQaTest extends TestCase
{
    private const CONNECTIONS = ['mysql', 'mysql5', 'pgsql', 'pgsql2', 'pgsql7'];
    private const TENANT = 'TKK000001';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::CONNECTIONS as $c) {
            DB::connection($c)->beginTransaction();
        }
        config(['logging.default' => 'null', 'mail.default' => 'array', 'mail.mailers.blast' => ['transport' => 'array', 'host' => 'qa.invalid'],
            'mail.blast_from_domains' => 'qa.invalid', 'mail.blast_from' => ['address' => 'no-reply@qa.invalid', 'name' => 'QA']]);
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

    /** Tenant Relation users whose companies include mall KK: [0] writes, [1] is "somebody else". */
    private function tr(int $n = 0): User
    {
        $found = [];
        foreach (DB::connection('pgsql2')->table('sys_user_role')->where('role_id', 'ACCESSTR')->where('status', 'A')->pluck('username') as $name) {
            $u = User::where('username', $name)->where('status', 'A')->first();
            if ($u && ! $u->isPrimaryAdmin() && in_array('KK', TenantRelationScope::companySiteIds($u), true)) {
                $found[] = $u;
            }
        }
        $this->assertArrayHasKey($n, $found, 'Not enough Tenant Relation users with access to mall KK.');

        return $found[$n];
    }

    private function admin(): User
    {
        foreach (User::query()->where('status', 'A')->limit(400)->get() as $u) {
            if ($u->isPrimaryAdmin()) {
                return $u;
            }
        }
        $this->fail('No primary admin.');
    }

    private function as(User $u)
    {
        return $this->actingAs($u);
    }

    private function ok($r, string $label, int $code = 200): void
    {
        $e = $r->baseResponse->exception ?? null;
        $this->assertSame($code, $r->getStatusCode(), "{$label}: " . ($e ? $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : mb_substr($r->getContent(), 0, 300)));
    }

    private function category(string $type): int
    {
        $id = (int) DB::connection('mysql5')->table('mscategory')->where('type', $type)->where('status', 'A')->value('id');
        if (! $id) {
            $id = (int) DB::connection('mysql5')->table('mscategory')->insertGetId(['type' => $type, 'categoryid' => 'qa', 'name' => 'QA ' . $type, 'status' => 'A']);
        }

        return $id;
    }

    private function day(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    private function sorts($user, string $route, array $keys): void
    {
        foreach ($keys as $key) {
            foreach (['asc', 'desc'] as $dir) {
                $this->ok($this->as($user)->getJson(route($route, ['sort' => $key, 'dir' => $dir, 'per_page' => -1, 'status' => 'all'])), "{$route} sort {$key} {$dir}");
            }
        }
    }

    // ------------------------------------------------------------------ Violation Log

    public function test_violation_log_add_view_edit_delete(): void
    {
        $me = $this->tr();
        $form = ['date' => $this->day(0), 'tenantid' => self::TENANT, 'categoryid' => $this->category('TYPE_VIOLATION'), 'take_action' => 'C', 'charge_amount' => 150000, 'remarks' => 'QA violation'];
        $this->ok($this->as($me)->get(route('tenantsupport.violationlog')), 'page');
        $this->ok($this->as($me)->postJson(route('tenantsupport.violationlog.store'), array_diff_key($form, ['charge_amount' => 1])), 'charge without amount', 422);
        $r = $this->as($me)->postJson(route('tenantsupport.violationlog.store'), $form);
        $this->ok($r, 'store');
        $eid = $r->json('data.eid');
        $this->assertSame(150000, $r->json('data.charge_amount'));
        $this->assertNotSame('', $r->json('data.tenant_name'));
        $this->assertMatchesRegularExpression('/^VIO/', $r->json('data.docnbr'));

        $list = $this->as($me)->getJson(route('tenantsupport.violationlog.data', ['search' => 'QA violation', 'status' => 'C']));
        $this->ok($list, 'data');
        $this->assertContains($eid, array_column($list->json('data'), 'eid'));
        $this->sorts($me, 'tenantsupport.violationlog.data', ['docnbr', 'date', 'tenant', 'floor', 'category', 'take_action', 'created_by']);
        $this->ok($this->as($me)->get(route('tenantsupport.violationlog.show', $eid)), 'its own address');
        $this->ok($this->as($me)->getJson(route('tenantsupport.violationlog.tenants', ['q' => 'leko'])), 'tenant search');

        $other = $this->tr(1);
        $this->ok($this->as($other)->putJson(route('tenantsupport.violationlog.update', $eid), $form), 'edit by somebody else', 403);
        $this->ok($this->as($other)->deleteJson(route('tenantsupport.violationlog.destroy', $eid)), 'delete by somebody else', 403);
        $this->ok($this->as($me)->putJson(route('tenantsupport.violationlog.update', $eid), ['remarks' => 'edited', 'take_action' => collect(array_keys(\App\Models\Tenancy\TsTenantViolation::ACTIONS))->first(fn ($a) => $a !== 'C')] + $form), 'edit any action');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.violationlog.destroy', $eid)), 'delete');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.violationlog.destroy', $eid)), 'delete twice', 404);

        $old = $this->as($me)->postJson(route('tenantsupport.violationlog.store'), ['date' => $this->day(-30)] + $form)->json('data.eid');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.violationlog.destroy', $old)), 'delete after H+7', 403);
    }

    // ------------------------------------------------------------------ Tenant Activity Log

    public function test_activity_log_add_view_edit_delete(): void
    {
        $me = $this->tr();
        $form = ['date_mode' => 'R', 'start_date' => $this->day(1), 'end_date' => $this->day(2), 'tenantid' => self::TENANT,
            'activitytypeid' => $this->category('TYPE_ACTIVITY'), 'description' => 'QA activity', 'visitor_count' => 10, 'chargeable' => 'C'];
        $this->ok($this->as($me)->get(route('tenantsupport.activitylog')), 'page');
        $this->ok($this->as($me)->postJson(route('tenantsupport.activitylog.store'), $form), 'chargeable without type and nominal', 422);
        $form += ['charge_type' => array_key_first(\App\Models\Tenancy\TsTenantActivity::CHARGE_TYPES), 'nominal' => 5000, 'remarks' => 'x'];
        $this->ok($this->as($me)->postJson(route('tenantsupport.activitylog.store'), ['end_date' => $this->day(0)] + $form), 'end before start', 422);
        $r = $this->as($me)->postJson(route('tenantsupport.activitylog.store'), $form);
        $this->ok($r, 'store range');
        $eid = $r->json('data.eid');

        $days = $this->as($me)->postJson(route('tenantsupport.activitylog.store'), ['date_mode' => 'S', 'dates' => [$this->day(5), $this->day(3)]] + $form);
        $this->ok($days, 'store specific dates');
        $this->assertSame([$this->day(3), $this->day(5)], $days->json('data.dates'));

        foreach (['upcoming', 'past', 'all'] as $period) {
            $this->ok($this->as($me)->getJson(route('tenantsupport.activitylog.data', ['status' => $period, 'search' => 'QA activity'])), "tab {$period}");
        }
        $this->sorts($me, 'tenantsupport.activitylog.data', ['docnbr', 'date', 'tenant', 'floor', 'activity_type', 'visitor_count', 'chargeable', 'created_by']);
        $this->ok($this->as($me)->get(route('tenantsupport.activitylog.show', $eid)), 'its own address');

        $this->ok($this->as($this->tr(1))->putJson(route('tenantsupport.activitylog.update', $eid), $form), 'edit by somebody else', 403);
        $this->ok($this->as($me)->putJson(route('tenantsupport.activitylog.update', $eid), ['chargeable' => null] + $form), 'edit');
        $this->assertNull(DB::connection('mysql5')->table('tr_tenantactivity')->where('id', Hashids::decode($eid)[0])->value('nominal'), 'Nominal stays after Chargeable is cleared.');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.activitylog.destroy', $eid)), 'delete');

        $past = $this->as($me)->postJson(route('tenantsupport.activitylog.store'), ['start_date' => $this->day(-3), 'end_date' => $this->day(-2)] + $form)->json('data.eid');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.activitylog.destroy', $past)), 'delete a past activity', 403);
    }

    // ------------------------------------------------------------------ Daily Checklist

    public function test_daily_checklist_add_status_edit_cancel(): void
    {
        $me = $this->tr();
        $form = ['date' => $this->day(0), 'tenantid' => self::TENANT, 'subject' => 'QA checklist', 'description' => 'd', 'status' => 'O'];
        $this->ok($this->as($me)->get(route('tenantsupport.dailychecklist')), 'page');
        $this->ok($this->as($me)->postJson(route('tenantsupport.dailychecklist.store'), ['subject' => ''] + $form), 'empty subject', 422);
        $r = $this->as($me)->postJson(route('tenantsupport.dailychecklist.store'), $form);
        $this->ok($r, 'store');
        $eid = $r->json('data.eid');
        $this->assertSame($me->name, $r->json('data.pic'));
        $this->ok($this->as($me)->getJson(route('tenantsupport.dailychecklist.show', $eid)), 'detail');
        $list = $this->as($me)->getJson(route('tenantsupport.dailychecklist.data', ['search' => 'QA checklist', 'year' => now()->year, 'siteid' => 'KK']));
        $this->ok($list, 'data');
        $this->assertContains($eid, array_column($list->json('data'), 'eid'));
        $this->sorts($me, 'tenantsupport.dailychecklist.data', ['date', 'subject', 'tenant', 'floor', 'pic', 'status', 'created_by']);

        $other = $this->tr(1);
        $this->ok($this->as($other)->putJson(route('tenantsupport.dailychecklist.update', $eid), $form), 'edit by somebody else', 403);
        $this->ok($this->as($other)->postJson(route('tenantsupport.dailychecklist.status', $eid), ['status' => 'P', 'note' => 'n']), 'status by somebody else');
        $this->ok($this->as($other)->postJson(route('tenantsupport.dailychecklist.status', $eid), ['status' => 'P']), 'same status again', 409);
        $this->ok($this->as($me)->putJson(route('tenantsupport.dailychecklist.update', $eid), ['subject' => 'QA edited'] + $form), 'edit');
        $bad = \Illuminate\Http\UploadedFile::fake()->create('x.exe', 10);
        $this->ok($this->as($me)->post(route('tenantsupport.dailychecklist.upload', $eid), ['file' => $bad], ['Accept' => 'application/json']), 'wrong file type', 422);
        $this->ok($this->as($me)->postJson(route('tenantsupport.dailychecklist.cancel', $eid), ['note' => 'QA']), 'cancel');
        $this->ok($this->as($me)->postJson(route('tenantsupport.dailychecklist.status', $eid), ['status' => 'O']), 'status after cancel', 409);
    }

    // ------------------------------------------------------------------ Calendar Event

    public function test_calendar_event_add_edit_delete(): void
    {
        $me = $this->tr();
        $form = ['title' => 'QA event', 'categoryid' => $this->category('TYPE_EVENT'), 'date_mode' => 'R', 'start_date' => $this->day(1), 'end_date' => $this->day(2),
            'color' => array_key_first(\App\Models\Tenancy\TsTenantEvent::COLORS), 'tenantid' => self::TENANT];
        $range = ['start' => $this->day(-10), 'end' => $this->day(30)];
        $this->ok($this->as($me)->get(route('tenantsupport.calendar')), 'page');
        $this->ok($this->as($me)->postJson(route('tenantsupport.calendar.store'), ['tenantid' => null] + $form), 'no tenant', 422);
        $this->ok($this->as($me)->postJson(route('tenantsupport.calendar.store'), $form), 'store one tenant');
        $this->ok($this->as($me)->postJson(route('tenantsupport.calendar.store'), ['title' => 'QA all', 'tenantid' => null, 'all_tenants' => 1] + $form), 'store all tenants');
        $this->ok($this->as($me)->postJson(route('tenantsupport.calendar.store'), ['title' => 'QA days', 'date_mode' => 'S', 'dates' => [$this->day(4)]] + $form), 'store specific dates');

        $data = $this->as($me)->getJson(route('tenantsupport.calendar.data', $range + ['tenantid' => self::TENANT, 'siteid' => 'KK']));
        $this->ok($data, 'data');
        $events = collect($data->json('data'));
        foreach (['QA event', 'QA all', 'QA days'] as $title) {
            $this->assertNotNull($events->firstWhere('title', $title), "{$title} missing from the calendar of its tenant.");
        }
        $eid = $events->firstWhere('title', 'QA event')['eid'];
        $this->ok($this->as($this->tr(1))->deleteJson(route('tenantsupport.calendar.destroy', $eid)), 'delete by somebody else', 403);
        $this->ok($this->as($me)->putJson(route('tenantsupport.calendar.update', $eid), ['title' => 'QA moved'] + $form), 'edit');
        $this->ok($this->as($me)->deleteJson(route('tenantsupport.calendar.destroy', $eid)), 'delete');
    }

    // ------------------------------------------------------------------ Complaint Log

    public function test_complaint_process_update_message_complete_and_cancel(): void
    {
        $me = $this->tr();
        $db = DB::connection('mysql5');
        $seed = function (string $nbr) use ($db) {
            $row = (array) $db->table('tr_complaint')->orderByDesc('id')->first();
            unset($row['id']);

            return $db->table('tr_complaint')->insertGetId(['complaintnbr' => $nbr, 'status' => 'C', 'siteid' => 'KK', 'tenantid' => self::TENANT, 'woid' => null,
                'resolved_date' => null, 'complaintdate' => now()->format('Y-m-d H:i:s'), 'created_user' => 'tenant.leko'] + $row);
        };
        $eid = Hashids::encode($seed('QACMP0001'));
        $act = fn (string $e, array $in) => $this->as($me)->postJson(route('tenantsupport.complaint.action', $e), $in);

        $this->ok($this->as($me)->get(route('tenantsupport.complaint')), 'page');
        $list = $this->as($me)->getJson(route('tenantsupport.complaint.data', ['search' => 'QACMP0001', 'year' => now()->year]));
        $this->ok($list, 'data');
        $this->assertSame('QACMP0001', $list->json('data.0.complaintnbr'));
        foreach (['complaintnbr', 'complaintdate', 'sitename', 'storename', 'category', 'description', 'created_user', 'woid', 'status'] as $sort) {
            $this->ok($this->as($me)->getJson(route('tenantsupport.complaint.data', ['sort' => $sort, 'status' => 'W'])), "sort {$sort}");
        }
        $this->ok($this->as($me)->getJson(route('tenantsupport.complaint.show', $eid)), 'detail');
        $this->ok($act($eid, ['action' => 'process', 'activity_date' => $this->day(3)]), 'future process date', 422);
        $this->ok($act($eid, ['action' => 'process']), 'process');
        $this->ok($act($eid, ['action' => 'process']), 'process twice', 409);
        $this->ok($this->as($me)->postJson(route('tenantsupport.complaint.update', $eid), ['category' => $this->category('Complaint')]), 'update category');
        $this->ok($this->as($me)->postJson(route('tenantsupport.complaint.message', $eid), ['message' => 'QA']), 'message');
        $this->ok($act($eid, ['action' => 'complete']), 'complete without note', 422);
        $this->ok($act($eid, ['action' => 'complete', 'description' => 'done']), 'complete');
        $this->ok($this->as($me)->postJson(route('tenantsupport.complaint.update', $eid), ['category' => 1]), 'update after complete', 409);

        $second = Hashids::encode($seed('QACMP0002'));
        $this->ok($act($second, ['action' => 'cancel', 'description' => 'QA']), 'cancel');
    }

    // ------------------------------------------------------------------ Master Data

    public function test_master_location_and_floor(): void
    {
        $admin = $this->admin();
        $r = $this->as($admin)->postJson(route('tenancy.master.locations.store'), ['locationname' => 'QA Loc', 'siteid' => 'KK']);
        $this->ok($r, 'location store');
        $id = $r->json('location.id');
        $this->ok($this->as($admin)->getJson(route('tenancy.master.locations.edit', $id)), 'location edit');
        $this->ok($this->as($admin)->putJson(route('tenancy.master.locations.update', $id), ['locationname' => 'QA Loc 2', 'siteid' => 'KK']), 'location update');
        $this->ok($this->as($admin)->putJson(route('tenancy.master.locations.toggle-status', $id), ['status' => 'X']), 'location off');

        $sitetype = DB::connection('mysql5')->table('mssite')->whereNotNull('sitetype')->value('sitetype');
        $r = $this->as($admin)->postJson(route('tenancy.master.floors.store'), ['sitetype' => $sitetype, 'floor' => 'QA Floor', 'order' => 99]);
        $this->ok($r, 'floor store');
        $id = $r->json('floor.id');
        $this->ok($this->as($admin)->getJson(route('tenancy.master.floors.edit', $id)), 'floor edit');
        $this->ok($this->as($admin)->putJson(route('tenancy.master.floors.update', $id), ['sitetype' => $sitetype, 'floor' => 'QA Floor 2', 'order' => 98]), 'floor update');
        $this->ok($this->as($admin)->putJson(route('tenancy.master.floors.toggle-status', $id), ['status' => 'X']), 'floor off');

        // Tenant Relation reads these for the tenant form, but the Location / Floor master stays with the admin
        $this->ok($this->as($this->tr())->getJson(route('tenancy.master.locations.options')), 'TR reads locations');
        $this->ok($this->as($this->tr())->postJson(route('tenancy.master.locations.store'), ['locationname' => 'x', 'siteid' => 'KK']), 'TR cannot add locations', 403);
    }

    public function test_master_tenant_edit_toggle_lease_history_and_correspondents(): void
    {
        $me = $this->tr();
        $id = (int) DB::connection('mysql5')->table('mstenant')->where('tenantid', self::TENANT)->value('id');
        foreach (['json', 'options', 'form-options', 'units'] as $n) {
            $this->ok($this->as($me)->getJson(route("tenancy.master.tenants.{$n}")), "tenants {$n}");
        }
        $this->ok($this->as($me)->getJson(route('tenancy.master.tenant-companies.options')), 'companies');
        $edit = $this->as($me)->getJson(route('tenancy.master.tenants.edit', $id));
        $this->ok($edit, 'edit form');
        $form = array_filter($edit->json(), fn ($v) => ! is_array($v) && $v !== null);
        $form['categoryids'] = array_column($edit->json('categories') ?? [], 'id');
        $this->ok($this->as($me)->putJson(route('tenancy.master.tenants.update', $id), ['storename' => 'QA RENAMED'] + $form), 'save the form as loaded');
        $this->assertSame('QA RENAMED', DB::connection('mysql5')->table('mstenant')->where('id', $id)->value('storename'));
        $this->ok($this->as($me)->getJson(route('tenancy.master.tenants.history', $id)), 'history');
        $this->ok($this->as($me)->getJson(route('tenancy.master.tenants.lease', $id)), 'lease');
        $this->ok($this->as($me)->putJson(route('tenancy.master.tenants.toggle-status', $id), ['status' => 'X']), 'deactivate');
        $this->ok($this->as($me)->putJson(route('tenancy.master.tenants.toggle-status', $id), ['status' => 'A']), 'reactivate');

        $type = $this->category('TYPE CORRESPONDENT');
        $this->ok($this->as($me)->postJson(route('tenancy.master.tenants.correspondents.store', $id), ['categoryid' => $type, 'email' => 'bad']), 'bad email', 422);
        $this->ok($this->as($me)->postJson(route('tenancy.master.tenants.correspondents.store', $id), ['categoryid' => $type, 'name' => 'QA', 'email' => 'qa@qa.invalid']), 'add contact');
        $cid = DB::connection('mysql5')->table('mstenantcorrespondent')->where('email', 'qa@qa.invalid')->value('id');
        $this->ok($this->as($me)->getJson(route('tenancy.master.tenants.correspondents.index', $id)), 'contacts');
        $this->ok($this->as($me)->putJson(route('tenancy.master.tenants.correspondents.update', [$id, $cid]), ['categoryid' => $type, 'email' => 'qa2@qa.invalid']), 'edit contact');
        $this->ok($this->as($me)->deleteJson(route('tenancy.master.tenants.correspondents.destroy', [$id, $cid])), 'remove contact');
    }

    public function test_master_tenant_create(): void
    {
        $me = $this->admin(); // the free unit may be in any mall
        $db = DB::connection('mysql5');
        $choices = $this->as($me)->getJson(route('tenancy.master.tenants.units'))->json('data');
        $free = collect($choices)->firstWhere('occupied_by', null);
        if (! $free) {
            $this->markTestSkipped('No free Master Unit to create a tenant on.');
        }
        $form = ['tenantcompanyid' => $db->table('mstenantcompany')->value('id'), 'unitid' => $free['id'], 'storename' => 'QA NEW STORE', 'picname' => 'QA', 'picphone' => '0811'];
        $r = $this->as($me)->postJson(route('tenancy.master.tenants.store'), $form);
        $this->ok($r, 'create');
        $code = $r->json('tenant.tenantid');
        $this->assertSame($code, $db->table('msunit')->where('unitid', $free['id'])->value('tenantid'), 'The unit does not point to its new tenant.');
        $this->ok($this->as($me)->postJson(route('tenancy.master.tenants.store'), ['storename' => 'QA SECOND'] + $form), 'unit already taken', 422);
    }

    public function test_master_warning_reaches_the_checker(): void
    {
        $me = $this->tr();
        $id = (int) DB::connection('mysql5')->table('mstenant')->where('tenantid', self::TENANT)->value('id');
        DB::connection('mysql5')->table('mstenant')->where('id', $id)->update(['is_warned' => 0, 'warning_reason' => null]);
        $this->ok($this->as($me)->getJson(route('tenancy.master.tenant-warnings.json')), 'list');
        $this->ok($this->as($me)->postJson(route('tenancy.master.tenant-warnings.warn', $id), ['reason' => 'QA late rent']), 'warn');
        $this->ok($this->as($me)->postJson(route('tenancy.master.tenant-warnings.warn', $id), ['reason' => 'again']), 'warn twice', 422);
        $show = $this->as($me)->getJson(route('tenancy.master.tenant-warnings.show', $id));
        $this->ok($show, 'manage');
        $this->assertNotEmpty($show->json('history'));
        $this->ok($this->as($me)->putJson(route('tenancy.master.tenant-warnings.documents', $id), ['allow_sik' => 0, 'allow_sia' => 1, 'allow_simkb_in' => 1, 'allow_simkb_out' => 1, 'allow_simkb_inout' => 1]), 'allowed documents');

        // the gate sees the warning, with who issued it and when
        $method = new \ReflectionMethod(\App\Http\Controllers\TenantSupportCheckerController::class, 'tenantWarning');
        $method->setAccessible(true);
        $warning = $method->invoke(new \App\Http\Controllers\TenantSupportCheckerController(), self::TENANT);
        $this->assertSame('QA late rent', $warning['reason']);
        $this->assertSame($me->username, $warning['by'], 'The Checker does not show who issued the warning.');
        $this->assertNotNull($warning['at']);

        $this->ok($this->as($me)->postJson(route('tenancy.master.tenant-warnings.clear', $id), ['clear_reason' => 'QA paid']), 'clear');
        $this->assertSame(1, (int) DB::connection('mysql5')->table('mstenant')->where('id', $id)->value('allow_sik'));
    }

    public function test_master_user_tenant(): void
    {
        $me = $this->tr();
        $form = ['tenantid' => self::TENANT, 'usertype' => 'TENANT', 'name' => 'QA User', 'email' => 'qa.user@qa.invalid', 'username' => 'qa.user.menu', 'password' => 'Secret@123'];
        $this->ok($this->as($me)->postJson(route('tenancy.master.user-tenants.store'), ['password' => '1'] + $form), 'short password', 422);
        $r = $this->as($me)->postJson(route('tenancy.master.user-tenants.store'), $form);
        $this->ok($r, 'create');
        $id = $r->json('user_tenant.id');
        $this->assertArrayNotHasKey('password', $r->json('user_tenant'), 'The password hash is sent back to the browser.');
        $this->ok($this->as($me)->postJson(route('tenancy.master.user-tenants.store'), $form), 'same username', 422);
        $this->ok($this->as($me)->getJson(route('tenancy.master.user-tenants.json', ['usertype' => 'TENANT'])), 'list');
        $this->ok($this->as($me)->getJson(route('tenancy.master.user-tenants.edit', $id)), 'edit form');
        $this->ok($this->as($me)->putJson(route('tenancy.master.user-tenants.update', $id), ['name' => 'QA User 2', 'password' => null] + $form), 'update');
        $this->ok($this->as($me)->putJson(route('tenancy.master.user-tenants.toggle-status', $id), ['status' => 'X']), 'deactivate');
        $this->assertSame('X', DB::connection('mysql5')->table('user')->where('username', 'qa.user.menu')->value('status'));
    }

    public function test_master_email_blast(): void
    {
        Mail::fake();
        $me = $this->tr();
        $this->ok($this->as($me)->getJson(route('tenancy.master.email-blasts.recipients')), 'recipients');
        $form = ['from_name' => 'QA', 'from_email' => 'no-reply@qa.invalid', 'subject' => 'QA', 'body' => '<p>Hello</p>', 'scope' => 'selected', 'extra' => ['a@qa.invalid']];
        $this->ok($this->as($me)->postJson(route('tenancy.master.email-blasts.store'), ['from_email' => 'x@elsewhere.com'] + $form), 'foreign sender', 422);
        $r = $this->as($me)->postJson(route('tenancy.master.email-blasts.store'), $form);
        $this->ok($r, 'save blast');
        $this->ok($this->as($me)->getJson(route('tenancy.master.email-blasts.index')), 'history');
        $this->ok($this->as($this->tr(1))->postJson(route('tenancy.master.email-blasts.send', $r->json('id'))), 'send by somebody else', 403);
        $this->ok($this->as($me)->postJson(route('tenancy.master.email-blasts.send', $r->json('id'))), 'send');
    }

    public function test_master_data_page_opens_per_role(): void
    {
        $this->ok($this->as($this->tr())->get(route('tenantsupport.master')), 'Master Data as Tenant Relation');
        $this->ok($this->as($this->admin())->get(route('tenantsupport.master')), 'Master Data as admin');
    }
}
