<?php

namespace Tests\Feature\Qa;

use App\Http\Controllers\Tenancy\TsDailyReportController;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

/**
 * QA: the FIT OUT LOG module (Tenancy Support > Fit Out Log): Mall Map, Daily Report PIC Fit Out, and what they depend on
 * (Master Unit, Unit Checklist, tenant lease / PIC FO, menu + access rights).
 *
 * Runs against the real test databases (dbtenancytest, db_opsys_test, db_iamsystem_test2, GCS test bucket). Everything a test changes
 * is put back in tearDown (unit type / status, lease PIC FO, temporary roles, reports + photos, checklist matrix).
 * Mail is never sent (MAIL_MAILER=array).
 */
class FitOutLogQaTest extends TestCase
{
    private const UNIT = 'MKK000LG000022';
    private const PIC_USER = 'rosiria';            // gets ACCESSFITOUT only while a test runs
    private const MALLADMIN_USER = 'shofwaqonita'; // gets ACCESSFITOUTADMIN only while a test runs
    private const PLAIN_USER = 'melisarosanti';    // no Fit Out role at all

    private array $snap = [];
    private array $tempRoles = [];
    private array $existingReports = [];
    private array $matrix = [];
    private int $logFrom = 0;
    private int $weeklyFrom = 0;

    // ------------------------------------------------------------------ plumbing

    protected function setUp(): void
    {
        parent::setUp();
        $my = DB::connection('mysql5');
        $this->snap = [
            'unit'  => (array) $my->table('msunit')->where('unitid', self::UNIT)->first(),
            'lease' => (array) $my->table('mstenantlease')->where('tenantid', 'TKK000001')->where('is_current', 1)->where('status', 'A')->first(),
        ];
        $this->existingReports = DB::connection('pgsql7')->table('tr_daily_report')->pluck('id')->all();
        $this->logFrom = (int) DB::connection('pgsql7')->table('tr_daily_report_log')->max('id');
        $this->weeklyFrom = (int) DB::connection('pgsql7')->table('tr_fitout_weekly_report')->max('id');
        $this->matrix = [
            'items' => DB::connection('pgsql7')->table('ms_unit_checklist_item')->get()->map(fn ($r) => (array) $r)->all(),
            'links' => DB::connection('pgsql7')->table('ms_unit_checklist_type')->get()->map(fn ($r) => (array) $r)->all(),
        ];
    }

    protected function tearDown(): void
    {
        $my = DB::connection('mysql5');
        $ops = DB::connection('pgsql7');
        // reports + photos made by the test
        $new = $ops->table('tr_daily_report')->whereNotIn('id', $this->existingReports ?: [0])->pluck('id')->all();
        if ($new) {
            $ctl = new TsDailyReportController;
            $del = new \ReflectionMethod($ctl, 'gcsDelete');
            $del->setAccessible(true);
            foreach ($ops->table('tr_daily_report_photo')->whereIn('report_id', $new)->pluck('filepath') as $path) {
                try { $del->invoke($ctl, $path); } catch (\Throwable $e) {}
            }
            $ops->table('tr_daily_report')->whereIn('id', $new)->delete();
        }
        $ops->table('tr_daily_report_log')->where('id', '>', $this->logFrom)->delete();
        $ops->table('tr_fitout_weekly_report')->where('id', '>', $this->weeklyFrom)->delete();
        $ops->table('tr_fitout_backup_pic')->where('unit_id', self::UNIT)->delete();
        // unit + lease back to what they were
        if ($this->snap['unit'] ?? null) {
            $my->table('msunit')->where('unitid', self::UNIT)->update(array_intersect_key($this->snap['unit'], array_flip(['unittype', 'unittype_categoryid', 'unitstatus', 'tenantid', 'status'])));
        }
        if ($this->snap['lease'] ?? null) {
            $my->table('mstenantlease')->where('id', $this->snap['lease']['id'])->update(array_intersect_key($this->snap['lease'], array_flip(['pic_fo', 'project_start', 'project_end', 'project_weeks'])));
        }
        // checklist matrix back
        if ($this->matrix) {
            $ops->table('ms_unit_checklist_type')->delete();
            $ops->table('ms_unit_checklist_item')->delete();
            foreach ($this->matrix['items'] as $r) $ops->table('ms_unit_checklist_item')->insert($r);
            foreach ($this->matrix['links'] as $r) $ops->table('ms_unit_checklist_type')->insert($r);
        }
        // temporary roles
        foreach ($this->tempRoles as $id) {
            DB::connection('pgsql2')->table('sys_user_role')->where('id', $id)->delete();
        }
        $this->tempRoles = [];
        parent::tearDown();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function admin(): User
    {
        return $this->user('bedriamaail'); // super admin
    }

    private function withRole(string $username, string $role): User
    {
        $this->tempRoles[] = DB::connection('pgsql2')->table('sys_user_role')->insertGetId([
            'username' => $username, 'role_id' => $role, 'status' => 'A', 'created_by' => 'QA', 'created_at' => now(),
        ]);

        return $this->user($username);
    }

    private function eid(): string
    {
        return Hashids::encodeHex(bin2hex(self::UNIT));
    }

    private function setUnit(array $set): void
    {
        DB::connection('mysql5')->table('msunit')->where('unitid', self::UNIT)->update($set);
    }

    private function setType(?string $categoryId): void
    {
        $name = $categoryId ? DB::connection('mysql5')->table('mscategory')->where('type', 'master_unit')->where('categoryid', $categoryId)->value('name') : null;
        $this->setUnit(['unittype' => $name, 'unittype_categoryid' => $categoryId]);
    }

    private function setPic(?string $username): void
    {
        DB::connection('mysql5')->table('mstenantlease')->where('id', $this->snap['lease']['id'])->update(['pic_fo' => $username]);
    }

    /** A date inside the project that has no report yet. */
    private function freeDate(int $skip = 0): string
    {
        $start = Carbon::parse(substr((string) $this->snap['lease']['project_start'], 0, 10));
        $d = Carbon::today();
        while ($d->gte($start)) {
            if (! DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $d->toDateString())->where('status', 'A')->exists()) {
                if ($skip-- <= 0) return $d->toDateString();
            }
            $d->subDay();
        }
        $this->markTestSkipped('No free date between the project start and today.');
    }

    private function photo(string $name = 'a.jpg', int $kb = 50): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 40)->size($kb);
    }

    private function store(array $data, array $files = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin())->post(route('tenantsupport.dailyreport.store', $this->eid()), $data + $files, ['Accept' => 'application/json']);
    }

    private function show(?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin())->getJson(route('tenantsupport.dailyreport.show', $this->eid()));
    }

    private function units(?User $as = null): array
    {
        return $this->actingAs($as ?? $this->admin())->getJson(route('tenantsupport.dailyreport.units'))->json() ?? [];
    }

    // ------------------------------------------------------------------ menu, access

    public function test_fit_out_log_menu_has_mall_map_and_daily_report_with_working_routes(): void
    {
        $rows = DB::connection('pgsql2')->table('sys_menu')->where('parent_menu_id', 'TSFITOUTLOG')->where('status', 'A')->pluck('menu_route', 'menu_id')->all();
        $this->assertSame(['TSDAILYREPORT', 'TSFITOUTREPORT', 'TSMALLMAP'], collect($rows)->keys()->sort()->values()->all());
        foreach ($rows as $id => $route) {
            $this->assertNotEmpty($route, "Menu $id has no route");
            $this->assertTrue(\Route::has($route), "Menu $id points to a route that does not exist: $route");
        }
    }

    public function test_menu_roles_and_screen_access_rights_are_set(): void
    {
        $iam = DB::connection('pgsql2');
        foreach (['ACCESSFITOUT', 'ACCESSFITOUTADMIN'] as $role) {
            foreach (['TSMALLMAP', 'TSDAILYREPORT'] as $menu) {
                $this->assertTrue($iam->table('sys_role_menu')->where('role_id', $role)->where('menu_id', $menu)->where('status', 'A')->exists(), "$role has no menu $menu");
            }
            $this->assertTrue($iam->table('sys_access_right')->where('role_id', $role)->where('screen_id', 'TSDAILYREPORT')->where('access_name', 'VIEW')->where('access_right', true)->exists(), "$role has no VIEW right on TSDAILYREPORT");
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach ([route('tenantsupport.dailyreport'), route('tenantsupport.dailyreport.units'), route('tenantsupport.mallmap'), route('tenantsupport.unitchecklist.data')] as $url) {
            $this->get($url)->assertRedirect();
        }
    }

    public function test_user_without_a_fit_out_role_is_refused_everywhere(): void
    {
        $u = $this->user(self::PLAIN_USER);
        $this->actingAs($u)->get(route('tenantsupport.dailyreport'))->assertForbidden();
        $this->actingAs($u)->getJson(route('tenantsupport.dailyreport.units'))->assertForbidden();
        $this->actingAs($u)->getJson(route('tenantsupport.dailyreport.show', $this->eid()))->assertForbidden();
        $this->actingAs($u)->get(route('tenantsupport.dailyreport.export', ['format' => 'pdf']))->assertForbidden();
        $this->actingAs($u)->get(route('tenantsupport.mallmap'))->assertForbidden();
        $this->actingAs($u)->getJson(route('tenantsupport.mallmap.map', ['site_id' => 2, 'floor_id' => 72]))->assertForbidden();
        $this->actingAs($u)->getJson(route('tenantsupport.unitchecklist.data'))->assertForbidden();
    }

    // ------------------------------------------------------------------ Daily Report: list + checklist

    public function test_daily_report_page_and_list_open_for_admin(): void
    {
        $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport'))->assertOk()->assertSee('Daily Report PIC Fit Out');
        $row = collect($this->units())->firstWhere('unit', self::UNIT);
        $this->assertNotNull($row, 'The Fit Out unit is not in the list');
        foreach (['eid', 'mall', 'floor', 'tenant', 'status', 'pic', 'mine', 'last_progress', 'last_date', 'no_report', 'days_left', 'timeline_pct'] as $k) {
            $this->assertArrayHasKey($k, $row, "List row has no $k");
        }
    }

    public function test_only_fit_out_renovasi_and_pull_out_units_are_listed(): void
    {
        foreach (['FITOUT' => true, 'RENOVASI' => true, 'PULLOUT' => true, 'OPERATIONAL' => false, 'VACANT' => false] as $status => $listed) {
            $this->setUnit(['unitstatus' => $status]);
            $this->assertSame($listed, in_array(self::UNIT, array_column($this->units(), 'unit'), true), "Status $status should " . ($listed ? '' : 'not ') . 'be listed');
        }
    }

    public function test_inactive_unit_is_not_listed(): void
    {
        $this->setUnit(['status' => 'X']);
        $this->assertNotContains(self::UNIT, array_column($this->units(), 'unit'));
    }

    public function test_checklist_follows_the_type_unit(): void
    {
        $expect = ['unit_f_b' => 15, 'unit_retail' => 9, 'unit_health_beauty' => 11, 'island_unit_f_b' => 12, 'island_unit_retail' => 6, 'storage' => 0, 'pushcart' => 0, 'anchor' => 0];
        foreach ($expect as $type => $n) {
            $this->setType($type);
            $this->assertCount($n, $this->show()->assertOk()->json('checklist'), "Type $type should show $n checklist items");
        }
    }

    public function test_retail_checklist_has_exactly_the_agreed_items(): void
    {
        $this->setType('unit_retail');
        $this->assertSame(['SHOPFRONT', 'LANTAI', 'DINDING', 'CEILING', 'FIXTURE', 'ELECTRICAL', 'AIR CONDITIONING', 'SPRINKLER', 'FIRE ALARM'], array_column($this->show()->json('checklist'), 'name'));
    }

    public function test_island_retail_has_six_items_and_only_three_statuses(): void
    {
        $this->setType('island_unit_retail');
        $d = $this->show()->json();
        $this->assertSame(['SHOPFRONT', 'LANTAI', 'DINDING', 'CEILING', 'FIXTURE', 'ELECTRICAL'], array_column($d['checklist'], 'name'));
        $this->assertSame(['N', 'P', 'D'], array_keys($d['item_status']), 'Belum Mulai / On Progress / Selesai only (no N/A)');
    }

    public function test_unit_without_type_has_no_checklist_and_says_so(): void
    {
        $this->setType(null);
        $d = $this->show()->json();
        $this->assertSame([], $d['checklist']);
        $this->assertTrue($d['type_missing']);
    }

    public function test_timeline_numbers_are_sane(): void
    {
        $d = $this->show()->json();
        $this->assertNotNull($d['start']);
        $this->assertNotNull($d['end']);
        $this->assertGreaterThanOrEqual(0, $d['timeline_pct']);
        $this->assertLessThanOrEqual(100, $d['timeline_pct']);
        $this->assertSame((int) Carbon::today()->diffInDays(Carbon::parse($d['end']), false), $d['days_left']);
    }

    // ------------------------------------------------------------------ Daily Report: validation

    public function test_report_needs_progress_between_0_and_100(): void
    {
        $date = $this->freeDate();
        foreach ([null, -1, 101, 'abc'] as $bad) {
            $this->store(['report_date' => $date, 'progress' => $bad], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('progress');
        }
    }

    public function test_report_needs_at_least_one_general_photo(): void
    {
        $this->setType('storage');
        $this->store(['report_date' => $this->freeDate(), 'progress' => 10])->assertStatus(422)->assertJsonValidationErrors('photos');
    }

    public function test_report_date_rules(): void
    {
        $this->setType('storage');
        $this->store(['progress' => 10], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('report_date');
        $this->store(['report_date' => 'nope', 'progress' => 10], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('report_date');
        $this->store(['report_date' => Carbon::tomorrow()->toDateString(), 'progress' => 10], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('report_date');
        $before = Carbon::parse(substr((string) $this->snap['lease']['project_start'], 0, 10))->subDay()->toDateString();
        $this->store(['report_date' => $before, 'progress' => 10], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('report_date');
    }

    public function test_photo_over_5_mb_and_wrong_file_type_are_refused(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $this->store(['report_date' => $date, 'progress' => 10], ['photos' => [$this->photo('big.jpg', 5121)]])->assertStatus(422)->assertJsonValidationErrors('photos.0');
        $this->store(['report_date' => $date, 'progress' => 10], ['photos' => [UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream')]])->assertStatus(422);
        $this->assertSame(0, DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->count());
    }

    public function test_photo_of_exactly_5_mb_is_accepted(): void
    {
        $this->setType('storage');
        $this->store(['report_date' => $this->freeDate(), 'progress' => 10], ['photos' => [$this->photo('five.jpg', 5120)]])->assertOk();
    }

    public function test_selesai_item_needs_a_photo_and_unknown_status_is_refused(): void
    {
        $this->setType('island_unit_retail');
        $items = $this->show()->json('checklist');
        $date = $this->freeDate();
        $this->store(['report_date' => $date, 'progress' => 20, 'items' => [$items[0]['id'] => ['status' => 'D']]], ['photos' => [$this->photo()]])
            ->assertStatus(422)->assertJsonValidationErrors('items.' . $items[0]['id']);
        $this->store(['report_date' => $date, 'progress' => 20, 'items' => [$items[0]['id'] => ['status' => 'X']]], ['photos' => [$this->photo()]])
            ->assertStatus(422)->assertJsonValidationErrors('items.' . $items[0]['id'] . '.status');
        $this->assertSame(0, DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->count(), 'A refused report must not be saved');
    }

    // ------------------------------------------------------------------ Daily Report: save, edit, one per day

    public function test_full_report_is_saved_with_items_and_photos_and_shows_in_history(): void
    {
        $this->setType('island_unit_retail');
        $items = $this->show()->json('checklist');
        $this->assertCount(6, $items);
        $date = $this->freeDate();
        $payload = ['report_date' => $date, 'progress' => 35, 'notes' => 'QA general note', 'items' => []];
        foreach ($items as $i => $it) {
            $payload['items'][$it['id']] = ['status' => ['N', 'P', 'D'][$i % 3], 'notes' => 'n' . $i];
        }
        $files = ['photos' => [$this->photo('g1.jpg'), $this->photo('g2.png')], 'item_photos' => []];
        foreach ($items as $i => $it) {
            if ($i % 3 === 2) $files['item_photos'][$it['id']] = [$this->photo('i' . $i . '.jpg')];
        }
        $res = $this->store($payload, $files)->assertOk()->json();
        $report = collect($res['reports'])->firstWhere('date', $date);
        $this->assertNotNull($report);
        $this->assertSame(35, $report['progress']);
        $this->assertCount(6, $report['items']);
        $this->assertCount(2 + count($files['item_photos']), $report['photos']);
        $this->assertCount(2, array_filter($report['photos'], fn ($p) => $p['item_id'] === null), 'general photos');
        $again = collect($this->show()->json('reports'))->firstWhere('date', $date);
        $this->assertSame($report['id'], $again['id']);
        $this->assertSame('bedriamaail', $again['by']);
    }

    public function test_storage_and_pushcart_save_with_photo_and_notes_only(): void
    {
        foreach (['storage', 'pushcart'] as $i => $type) {
            $this->setType($type);
            $date = $this->freeDate($i);
            $res = $this->store(['report_date' => $date, 'progress' => 50, 'notes' => 'no checklist', 'items' => [999 => ['status' => 'D']]], ['photos' => [$this->photo()]])->assertOk()->json();
            $this->assertSame([], collect($res['reports'])->firstWhere('date', $date)['items'], "$type has no checklist rows");
        }
    }

    public function test_item_ids_that_are_not_in_the_checklist_are_ignored(): void
    {
        $this->setType('island_unit_retail');
        $date = $this->freeDate();
        $res = $this->store(['report_date' => $date, 'progress' => 10, 'items' => [123456 => ['status' => 'N']]], ['photos' => [$this->photo()]])->assertOk()->json();
        $row = collect($res['reports'])->firstWhere('date', $date);
        $this->assertCount(6, $row['items']);
        $this->assertNotContains(123456, array_column($row['items'], 'item_id'));
    }

    public function test_only_one_report_per_unit_per_day(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $this->store(['report_date' => $date, 'progress' => 10], ['photos' => [$this->photo()]])->assertOk();
        $this->store(['report_date' => $date, 'progress' => 20], ['photos' => [$this->photo()]])->assertStatus(422)->assertJsonValidationErrors('report_date');
        $this->assertSame(1, DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->where('status', 'A')->count());
    }

    public function test_database_itself_refuses_a_second_active_report_on_a_day(): void
    {
        $date = $this->freeDate();
        $row = ['site_id' => 'KK', 'unit_id' => self::UNIT, 'unit_code' => self::UNIT, 'report_date' => $date, 'progress' => 1, 'status' => 'A', 'created_by' => 'QA', 'created_at' => now()];
        $ops = DB::connection('pgsql7');
        $ops->table('tr_daily_report')->insert($row);
        $this->expectException(\Illuminate\Database\QueryException::class);
        $ops->table('tr_daily_report')->insert($row);
    }

    public function test_database_refuses_progress_outside_0_100(): void
    {
        try {
            DB::connection('pgsql7')->table('tr_daily_report')->insert(['unit_id' => self::UNIT, 'report_date' => $this->freeDate(), 'progress' => 150, 'status' => 'A', 'created_at' => now()]);
            $this->fail('progress 150 was accepted');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('ck_tr_daily_report_progress', $e->getMessage());
        }
    }

    public function test_report_can_be_edited_and_a_photo_removed(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $first = $this->store(['report_date' => $date, 'progress' => 10, 'notes' => 'v1'], ['photos' => [$this->photo('a.jpg'), $this->photo('b.jpg')]])->assertOk()->json();
        $rep = collect($first['reports'])->firstWhere('date', $date);
        $this->assertCount(2, $rep['photos']);
        $url = route('tenantsupport.dailyreport.update', [$this->eid(), $rep['id']]);

        $res = $this->actingAs($this->admin())->post($url, ['progress' => 60, 'notes' => 'v2', 'remove_photos' => [$rep['photos'][0]['id']]], ['Accept' => 'application/json'])->assertOk()->json();
        $upd = collect($res['reports'])->firstWhere('date', $date);
        $this->assertSame(60, $upd['progress']);
        $this->assertSame('v2', $upd['notes']);
        $this->assertCount(1, $upd['photos']);
        $this->assertSame($date, $upd['date'], 'The date of a report does not change on edit');

        $this->actingAs($this->admin())->post($url, ['progress' => 60, 'remove_photos' => [$upd['photos'][0]['id']]], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->actingAs($this->admin())->post($url, ['progress' => 70, 'remove_photos' => [$upd['photos'][0]['id']], 'photos' => [$this->photo('c.jpg')]], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_unknown_report_cannot_be_edited(): void
    {
        $this->actingAs($this->admin())->post(route('tenantsupport.dailyreport.update', [$this->eid(), Hashids::encode(99999999)]), ['progress' => 5], ['Accept' => 'application/json'])->assertNotFound();
    }

    // ------------------------------------------------------------------ Daily Report: who may write

    public function test_the_pic_fo_of_the_unit_can_write_and_sees_only_own_units(): void
    {
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setType('storage');
        $this->setPic(self::PIC_USER);
        $pic = $this->user(self::PIC_USER);
        $units = collect($this->units($pic));
        $this->assertSame([self::UNIT], $units->pluck('unit')->all());
        $this->assertTrue($units[0]['mine']);
        $this->assertTrue($this->show($pic)->json('can_write'));
        $this->store(['report_date' => $this->freeDate(), 'progress' => 15], ['photos' => [$this->photo()]], $pic)->assertOk();
    }

    public function test_another_pic_fo_cannot_see_or_write_a_unit_that_is_not_theirs(): void
    {
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setType('storage');
        $this->setPic('someone.else');
        $pic = $this->user(self::PIC_USER);
        $this->assertSame([], $this->units($pic));
        $this->show($pic)->assertNotFound();
        $this->store(['report_date' => $this->freeDate(), 'progress' => 15], ['photos' => [$this->photo()]], $pic)->assertNotFound();
        $this->assertSame(0, DB::connection('pgsql7')->table('tr_daily_report')->whereNotIn('id', $this->existingReports ?: [0])->count());
    }

    public function test_another_pic_fo_cannot_edit_the_report_of_a_unit_that_is_not_theirs(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $rid = collect($this->store(['report_date' => $date, 'progress' => 10], ['photos' => [$this->photo()]])->json('reports'))->firstWhere('date', $date)['id'];
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $pic = $this->user(self::PIC_USER);
        $this->actingAs($pic)->post(route('tenantsupport.dailyreport.update', [$this->eid(), $rid]), ['progress' => 99], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame(10, (int) DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->value('progress'));
    }

    public function test_mall_admin_sees_every_unit_but_cannot_write(): void
    {
        $this->withRole(self::MALLADMIN_USER, 'ACCESSFITOUTADMIN');
        $this->setType('storage');
        $this->setPic('someone.else');
        $adm = $this->user(self::MALLADMIN_USER);
        $this->assertContains(self::UNIT, array_column($this->units($adm), 'unit'));
        $this->assertFalse($this->show($adm)->assertOk()->json('can_write'));
        $this->store(['report_date' => $this->freeDate(), 'progress' => 15], ['photos' => [$this->photo()]], $adm)->assertForbidden();
    }

    public function test_super_admin_can_write_any_unit(): void
    {
        $this->setType('storage');
        $this->setPic('someone.else');
        $this->assertTrue($this->show()->json('can_write'));
        $this->store(['report_date' => $this->freeDate(), 'progress' => 15], ['photos' => [$this->photo()]])->assertOk();
    }

    public function test_cannot_write_when_the_unit_is_no_longer_fit_out(): void
    {
        $this->setType('storage');
        $this->setUnit(['unitstatus' => 'OPERATIONAL']);
        $this->show()->assertNotFound();
        $this->store(['report_date' => $this->freeDate(), 'progress' => 15], ['photos' => [$this->photo()]])->assertNotFound();
    }

    public function test_photos_are_only_served_to_people_who_may_see_the_unit(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $url = collect($this->store(['report_date' => $date, 'progress' => 10], ['photos' => [$this->photo()]])->json('reports'))->firstWhere('date', $date)['photos'][0]['url'];
        $this->actingAs($this->admin())->get($url)->assertOk();
        $this->actingAs($this->user(self::PLAIN_USER))->get($url)->assertForbidden();
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $this->actingAs($this->user(self::PIC_USER))->get($url)->assertForbidden();
        $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.photo', 'nonsense'))->assertNotFound();
    }

    // ------------------------------------------------------------------ Daily Report: late label, history

    public function test_unit_without_report_is_flagged_and_a_fresh_report_clears_the_flag(): void
    {
        $this->setType('storage');
        $row = collect($this->units())->firstWhere('unit', self::UNIT);
        if ($row['last_date'] === null) {
            $this->assertTrue($row['no_report'], 'No report and the project started more than 2 days ago: flag "Tidak Ada Laporan 2 Hari"');
        }
        $today = Carbon::today()->toDateString();
        if (DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $today)->where('status', 'A')->exists()) {
            $this->markTestSkipped('A real report exists for today.');
        }
        $this->store(['report_date' => $today, 'progress' => 25], ['photos' => [$this->photo()]])->assertOk();
        $row = collect($this->units())->firstWhere('unit', self::UNIT);
        $this->assertFalse($row['no_report']);
        $this->assertSame(25, $row['last_progress']);
        $this->assertSame($today, $row['last_date']);
    }

    public function test_a_report_two_days_old_is_flagged(): void
    {
        $this->setType('storage');
        $old = Carbon::today()->subDays(2)->toDateString();
        if ($old < substr((string) $this->snap['lease']['project_start'], 0, 10)) $this->markTestSkipped('The project started less than 2 days ago.');
        if (DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('status', 'A')->where('report_date', '>=', $old)->exists()) $this->markTestSkipped('A real recent report exists.');
        $this->store(['report_date' => $old, 'progress' => 5], ['photos' => [$this->photo()]])->assertOk();
        $row = collect($this->units())->firstWhere('unit', self::UNIT);
        $this->assertTrue($row['no_report']);
        $this->assertSame(2, $row['days_since']);
    }

    public function test_history_is_newest_first(): void
    {
        $this->setType('storage');
        $a = $this->freeDate(1);
        $b = $this->freeDate(0);
        $this->store(['report_date' => $a, 'progress' => 10], ['photos' => [$this->photo()]])->assertOk();
        $this->store(['report_date' => $b, 'progress' => 20], ['photos' => [$this->photo()]])->assertOk();
        $dates = array_column($this->show()->json('reports'), 'date');
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates);
    }

    public function test_history_does_not_show_reports_of_a_previous_tenant_of_the_unit(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $this->store(['report_date' => $date, 'progress' => 10], ['photos' => [$this->photo()]])->assertOk();
        $this->setUnit(['tenantid' => 'TOTHER000001']);
        $shown = array_column($this->show()->json('reports') ?? [], 'date');
        $this->assertNotContains($date, $shown, 'A new tenant of the unit sees the report of the tenant before');
    }

    // ------------------------------------------------------------------ Daily Report: weekly export

    public function test_weekly_export_pdf_and_excel(): void
    {
        $this->setType('storage');
        $this->store(['report_date' => $this->freeDate(), 'progress' => 40, 'notes' => 'export me'], ['photos' => [$this->photo()]])->assertOk();
        $pdf = $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.export', ['format' => 'pdf']))->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
        $xlsx = $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.export', ['format' => 'xlsx']))->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));
    }

    public function test_weekly_export_rejects_bad_input(): void
    {
        $this->actingAs($this->admin())->getJson(route('tenantsupport.dailyreport.export', ['format' => 'doc']))->assertStatus(422);
        $this->actingAs($this->admin())->getJson(route('tenantsupport.dailyreport.export', ['format' => 'pdf', 'from' => '2026-12-10', 'to' => '2026-12-01']))->assertStatus(422);
        $this->actingAs($this->admin())->getJson(route('tenantsupport.dailyreport.export', ['format' => 'pdf', 'from' => '2025-01-01', 'to' => '2026-12-01']))->assertStatus(422);
    }

    public function test_excel_export_does_not_turn_notes_into_formulas(): void
    {
        $this->setType('storage');
        $this->store(['report_date' => $this->freeDate(), 'progress' => 40, 'notes' => '=1+1'], ['photos' => [$this->photo()]])->assertOk();
        $res = $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.export', ['format' => 'xlsx']))->assertOk();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet();
        $found = false;
        foreach ($sheet->getRowIterator(2) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                if (str_contains((string) $cell->getValue(), '1+1')) {
                    $found = true;
                    $this->assertNotSame('f', $cell->getDataType(), 'A note that starts with = is exported as a formula');
                }
            }
        }
        $this->assertTrue($found, 'The note is not in the export');
    }

    public function test_export_for_a_pic_holds_only_own_units(): void
    {
        $this->setType('storage');
        $this->store(['report_date' => $this->freeDate(), 'progress' => 40], ['photos' => [$this->photo()]])->assertOk();
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $res = $this->actingAs($this->user(self::PIC_USER))->get(route('tenantsupport.dailyreport.export', ['format' => 'xlsx']))->assertOk();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(1, $sheet->getHighestRow(), 'A PIC exports reports of units that are not theirs');
    }

    // ------------------------------------------------------------------ Unit Checklist master

    public function test_unit_checklist_master_returns_types_and_items(): void
    {
        $d = $this->actingAs($this->admin())->getJson(route('tenantsupport.unitchecklist.data'))->assertOk()->json();
        $this->assertGreaterThanOrEqual(7, count($d['types']));
        $this->assertCount(15, $d['items']);
        $f = collect($d['items'])->firstWhere('name', 'SHOPFRONT');
        $this->assertEqualsCanonicalizing(['unit_f_b', 'unit_retail', 'unit_health_beauty', 'island_unit_f_b', 'island_unit_retail'], $f['types']);
    }

    public function test_unit_checklist_matrix_matches_the_agreed_counts(): void
    {
        $d = $this->actingAs($this->admin())->getJson(route('tenantsupport.unitchecklist.data'))->json();
        $count = fn ($t) => collect($d['items'])->filter(fn ($i) => in_array($t, $i['types'], true))->count();
        $this->assertSame(15, $count('unit_f_b'));
        $this->assertSame(9, $count('unit_retail'));
        $this->assertSame(11, $count('unit_health_beauty'));
        $this->assertSame(12, $count('island_unit_f_b'));
        $this->assertSame(6, $count('island_unit_retail'));
        $this->assertSame(0, $count('storage') + $count('pushcart'));
    }

    public function test_unit_checklist_save_validation(): void
    {
        $url = route('tenantsupport.unitchecklist.save');
        $this->actingAs($this->admin())->putJson($url, [])->assertStatus(422);
        $this->actingAs($this->admin())->putJson($url, ['items' => [['name' => '', 'types' => []]]])->assertStatus(422);
        $this->actingAs($this->admin())->putJson($url, ['items' => [['name' => 'A', 'types' => []], ['name' => 'a', 'types' => []]]])->assertStatus(422);
        $this->assertSame(15, DB::connection('pgsql7')->table('ms_unit_checklist_item')->where('status', 'A')->count(), 'A refused save must not change the master');
    }

    public function test_unit_checklist_save_adds_renames_removes_and_ignores_unknown_types(): void
    {
        $d = $this->actingAs($this->admin())->getJson(route('tenantsupport.unitchecklist.data'))->json();
        $items = array_map(fn ($i) => ['id' => $i['id'], 'name' => $i['name'], 'types' => $i['types']], $d['items']);
        $items[0]['name'] = 'SHOPFRONT QA';
        $items = array_slice($items, 0, 14);
        $items[] = ['id' => null, 'name' => 'QA NEW ITEM', 'types' => ['storage', 'not_a_type']];
        $res = $this->actingAs($this->admin())->putJson(route('tenantsupport.unitchecklist.save'), ['items' => $items])->assertOk()->json();
        $this->assertCount(15, $res['items']);
        $this->assertSame('SHOPFRONT QA', $res['items'][0]['name']);
        $new = collect($res['items'])->firstWhere('name', 'QA NEW ITEM');
        $this->assertSame(['storage'], $new['types'], 'Unknown types are dropped');
        $this->setType('storage');
        $this->assertSame(['QA NEW ITEM'], array_column($this->show()->json('checklist'), 'name'));
    }

    // ------------------------------------------------------------------ Mall Map

    private function mapIds(): array
    {
        $m = DB::connection('pgsql7')->table('ms_mall_map')->where('status', 'A')->first();
        $this->assertNotNull($m, 'No active Mall Map in the test database');

        return [(int) $m->site_id, (int) $m->floor_id, (int) $m->id];
    }

    public function test_mall_map_page_and_map_data(): void
    {
        [$site, $floor] = $this->mapIds();
        $this->actingAs($this->admin())->get(route('tenantsupport.mallmap'))->assertOk()->assertSee('Mall Map');
        $d = $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => $floor]))->assertOk()->json();
        $this->assertNotNull($d['map']);
        $this->assertNotEmpty($d['map']['url']);
        foreach ($d['pins'] as $p) {
            foreach (['eid', 'tenantid', 'tenant', 'x', 'y', 'color'] as $k) $this->assertArrayHasKey($k, $p);
            $this->assertGreaterThanOrEqual(0, $p['x']);
            $this->assertLessThanOrEqual(100, $p['x']);
        }
    }

    public function test_mall_map_refuses_a_mall_or_floor_that_does_not_exist(): void
    {
        [$site, $floor] = $this->mapIds();
        $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => 999999, 'floor_id' => $floor]))->assertForbidden();
        $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => 999999]))->assertStatus(422);
    }

    public function test_mall_map_pin_of_the_fit_out_tenant_is_there_with_a_known_colour(): void
    {
        [$site, $floor] = $this->mapIds();
        $d = $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => $floor]))->json();
        $pin = collect($d['pins'])->firstWhere('tenantid', 'TKK000001');
        $this->assertNotNull($pin, 'The pin of WARUNG LEKO is not on the map');
        $this->assertContains($pin['color'], ['FITOUT', 'RENOVASI', 'PULLOUT', 'OPERATIONAL', 'VACANT']);
    }

    public function test_pin_detail_opens_for_the_unit_and_tenant(): void
    {
        $pin = DB::connection('pgsql7')->table('ms_mall_map_pin')->where('status', 'A')->first();
        $this->assertNotNull($pin);
        $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.pin.detail', Hashids::encode($pin->id)))->assertOk()->assertJsonStructure(['unit', 'tenant']);
        $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.pin.detail', 'nonsense'))->assertNotFound();
    }

    public function test_pin_validation_and_duplicate_tenant(): void
    {
        [, , $mapId] = $this->mapIds();
        $map = Hashids::encode($mapId);
        $url = route('tenantsupport.mallmap.pin.store');
        $this->actingAs($this->admin())->postJson($url, [])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['map' => $map, 'tenantid' => 'TKK000001', 'x' => 150, 'y' => 10, 'color' => 'FITOUT'])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['map' => $map, 'tenantid' => 'TKK000001', 'x' => 10, 'y' => 10, 'color' => 'PURPLE'])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['map' => $map, 'tenantid' => 'TKK000001', 'x' => 10, 'y' => 10, 'color' => 'FITOUT'])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['map' => $map, 'tenantid' => 'NOPE', 'x' => 10, 'y' => 10, 'color' => 'FITOUT'])->assertStatus(422);
    }

    public function test_pin_can_be_moved_and_put_back(): void
    {
        $pin = DB::connection('pgsql7')->table('ms_mall_map_pin')->where('status', 'A')->first();
        $eid = Hashids::encode($pin->id);
        try {
            $r = $this->actingAs($this->admin())->putJson(route('tenantsupport.mallmap.pin.update', $eid), ['x' => 12.5, 'y' => 33.3, 'color' => $pin->color])->assertOk()->json();
            $this->assertEqualsWithDelta(12.5, $r['x'], 0.001);
        } finally {
            DB::connection('pgsql7')->table('ms_mall_map_pin')->where('id', $pin->id)->update(['pos_x' => $pin->pos_x, 'pos_y' => $pin->pos_y, 'color' => $pin->color, 'updated_by' => $pin->updated_by, 'updated_at' => $pin->updated_at]);
            DB::connection('mysql5')->table('msunit')->where('unitid', self::UNIT)->update(array_intersect_key($this->snap['unit'], array_flip(['pos_x', 'pos_y'])));
        }
        $this->actingAs($this->admin())->putJson(route('tenantsupport.mallmap.pin.update', $eid), ['x' => 500, 'y' => 1, 'color' => 'FITOUT'])->assertStatus(422);
    }

    public function test_tenant_search_for_pins_skips_tenants_already_pinned(): void
    {
        [$site, $floor] = $this->mapIds();
        $r = $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.tenants', ['site_id' => $site, 'floor_id' => $floor, 'q' => 'LEKO']))->assertOk()->json();
        $this->assertNotContains('TKK000001', array_column($r, 'id'), 'A tenant that already has a pin on this floor is offered again');
    }

    public function test_mall_map_deep_links_open_the_right_floor_and_panel(): void
    {
        [$site, $floor, $mapId] = $this->mapIds();
        $pin = DB::connection('pgsql7')->table('ms_mall_map_pin')->where('status', 'A')->where('map_id', $mapId)->first();
        $this->assertNotNull($pin, 'The active map has no pin');
        $eid = Hashids::encode($pin->id);
        foreach (['tenantsupport.mallmap.view' => 'view', 'tenantsupport.mallmap.edittenant' => 'edit-tenant', 'tenantsupport.mallmap.editunit' => 'edit-unit'] as $route => $mode) {
            $res = $this->actingAs($this->admin())->get(route($route, $eid))->assertOk();
            $res->assertSee('"mode":"' . $mode . '"', false);
            $res->assertSee('"eid":"' . $eid . '"', false);
            $res->assertSee('"cpny":"' . $site . '"', false);
            $res->assertSee('"floor":"' . $floor . '"', false);
        }
        $this->actingAs($this->admin())->get(route('tenantsupport.mallmap.view', 'nonsense'))->assertNotFound();
        $this->actingAs($this->user(self::PLAIN_USER))->get(route('tenantsupport.mallmap.view', $eid))->assertForbidden();
        $this->assertStringEndsWith('/tenant-support/mall-map/view/' . $eid, route('tenantsupport.mallmap.view', $eid));
        $this->assertStringEndsWith('/tenant-support/mall-map/edit-tenant/' . $eid, route('tenantsupport.mallmap.edittenant', $eid));
        $this->assertStringEndsWith('/tenant-support/mall-map/edit-unit/' . $eid, route('tenantsupport.mallmap.editunit', $eid));
    }

    public function test_mall_map_picture_is_served_only_to_fit_out_users(): void
    {
        [, , $mapId] = $this->mapIds();
        $this->actingAs($this->user(self::PLAIN_USER))->get(route('tenantsupport.mallmap.image', Hashids::encode($mapId)))->assertForbidden();
    }

    // ------------------------------------------------------------------ round 2: cancel, comments, status, archive, backup PIC, lock, PDF

    private function makeReport(string $date, int $progress = 10): string
    {
        $res = $this->store(['report_date' => $date, 'progress' => $progress], ['photos' => [$this->photo()]])->assertOk()->json();

        return collect($res['reports'])->firstWhere('date', $date)['id'];
    }

    public function test_pic_can_cancel_a_report_with_a_reason_and_the_day_is_free_again(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $rid = $this->makeReport($date);
        $url = route('tenantsupport.dailyreport.cancel', [$this->eid(), $rid]);
        $this->actingAs($this->admin())->postJson($url, [])->assertStatus(422)->assertJsonValidationErrors('reason');
        $res = $this->actingAs($this->admin())->postJson($url, ['reason' => 'Wrong unit'])->assertOk()->json();
        $this->assertNotContains($date, array_column($res['reports'], 'date'));
        $row = DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->first();
        $this->assertSame('X', $row->status);
        $this->assertSame('Wrong unit', $row->cancel_reason);
        $this->assertTrue(DB::connection('pgsql7')->table('tr_daily_report_log')->where('report_id', $row->id)->where('action', 'CANCEL')->exists(), 'No audit entry');
        $this->makeReport($date, 20); // the day can be reported again
    }

    public function test_mall_admin_and_other_pic_cannot_cancel(): void
    {
        $this->setType('storage');
        $rid = $this->makeReport($this->freeDate());
        $url = route('tenantsupport.dailyreport.cancel', [$this->eid(), $rid]);
        $this->withRole(self::MALLADMIN_USER, 'ACCESSFITOUTADMIN');
        $this->actingAs($this->user(self::MALLADMIN_USER))->postJson($url, ['reason' => 'nope'])->assertForbidden();
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $this->actingAs($this->user(self::PIC_USER))->postJson($url, ['reason' => 'nope'])->assertNotFound();
    }

    public function test_old_reports_are_locked_for_the_pic_but_not_for_super_admin(): void
    {
        $this->setType('storage');
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic(self::PIC_USER);
        $old = Carbon::today()->subDays(5);
        if ($old->lt(Carbon::parse(substr((string) $this->snap['lease']['project_start'], 0, 10)))) $this->markTestSkipped('The project started less than 5 days ago.');
        $id = DB::connection('pgsql7')->table('tr_daily_report')->insertGetId(['site_id' => 'KK', 'unit_id' => self::UNIT, 'unit_code' => self::UNIT, 'tenant_id' => 'TKK000001', 'report_date' => $old->toDateString(), 'progress' => 5, 'status' => 'A', 'created_by' => 'QA', 'created_at' => now()]);
        $rid = Hashids::encode($id);
        $pic = $this->user(self::PIC_USER);
        $this->assertTrue(collect($this->show($pic)->json('reports'))->firstWhere('id', $rid)['locked']);
        $this->actingAs($pic)->post(route('tenantsupport.dailyreport.update', [$this->eid(), $rid]), ['progress' => 9], ['Accept' => 'application/json'])->assertForbidden();
        $this->actingAs($pic)->postJson(route('tenantsupport.dailyreport.cancel', [$this->eid(), $rid]), ['reason' => 'late'])->assertForbidden();
        $this->actingAs($this->admin())->post(route('tenantsupport.dailyreport.update', [$this->eid(), $rid]), ['progress' => 9, 'photos' => [$this->photo()]], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_mall_admin_comments_and_pic_cannot(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $rid = $this->makeReport($date);
        $url = route('tenantsupport.dailyreport.comment', [$this->eid(), $rid]);
        $this->withRole(self::MALLADMIN_USER, 'ACCESSFITOUTADMIN');
        $adm = $this->user(self::MALLADMIN_USER);
        $this->actingAs($adm)->postJson($url, ['kind' => 'R'])->assertStatus(422)->assertJsonValidationErrors('body');
        $this->actingAs($adm)->postJson($url, ['kind' => 'Z', 'body' => 'x'])->assertStatus(422);
        $this->actingAs($adm)->postJson($url, ['kind' => 'S'])->assertOk();
        $res = $this->actingAs($adm)->postJson($url, ['kind' => 'R', 'body' => 'Photo is blurry'])->assertOk()->json();
        $rep = collect($res['reports'])->firstWhere('date', $date);
        $this->assertCount(2, $rep['comments']);
        $this->assertTrue($rep['revise_open'], 'A revise request is open until the PIC edits the report');
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic(self::PIC_USER);
        $this->actingAs($this->user(self::PIC_USER))->postJson($url, ['kind' => 'S'])->assertForbidden();
        // the PIC sees the revise request in the bell until the report is edited
        $items = \App\Http\Controllers\FitOutDashboardController::remindersFor($this->user(self::PIC_USER))->pluck('label')->all();
        $this->assertContains('Report: Revise This', $items);
        $this->actingAs($this->admin())->post(route('tenantsupport.dailyreport.update', [$this->eid(), $rid]), ['progress' => 15, 'photos' => [$this->photo()]], ['Accept' => 'application/json'])->assertOk();
        $this->assertFalse(collect($this->show()->json('reports'))->firstWhere('date', $date)['revise_open']);
    }

    public function test_status_can_only_change_at_100_percent_by_the_pic(): void
    {
        $this->setType('storage');
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic(self::PIC_USER);
        $pic = $this->user(self::PIC_USER);
        $url = route('tenantsupport.dailyreport.status', $this->eid());
        $this->actingAs($pic)->postJson($url, ['status' => 'OPERATIONAL'])->assertStatus(422);       // no report yet
        [$newer, $older] = [$this->freeDate(0), $this->freeDate(1)];
        $this->store(['report_date' => $older, 'progress' => 90], ['photos' => [$this->photo()]], $pic)->assertOk();
        $this->actingAs($pic)->postJson($url, ['status' => 'OPERATIONAL'])->assertStatus(422);       // 90%
        $this->assertFalse($this->show($pic)->json('ready'));
        $this->store(['report_date' => $newer, 'progress' => 100], ['photos' => [$this->photo()]], $pic)->assertOk();
        $this->assertTrue($this->show($pic)->json('ready'));
        $this->actingAs($pic)->postJson($url, ['status' => 'FITOUT'])->assertStatus(422);            // only the way out
        $this->actingAs($pic)->postJson($url, ['status' => 'VACANT'])->assertStatus(422);
        $this->withRole(self::MALLADMIN_USER, 'ACCESSFITOUTADMIN');
        $this->actingAs($this->user(self::MALLADMIN_USER))->postJson($url, ['status' => 'OPERATIONAL'])->assertForbidden(); // the admin cannot
        $this->actingAs($pic)->postJson($url, ['status' => 'OPERATIONAL'])->assertOk();
        $this->assertSame('OPERATIONAL', DB::connection('mysql5')->table('msunit')->where('unitid', self::UNIT)->value('unitstatus'));
        $this->assertTrue(DB::connection('pgsql7')->table('tr_daily_report_log')->where('unit_id', self::UNIT)->where('action', 'STATUS')->exists());
    }

    public function test_unit_that_left_fit_out_stays_readable_in_the_archive_but_not_writable(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $this->makeReport($date, 100);
        $this->setUnit(['unitstatus' => 'OPERATIONAL']);
        $this->assertNotContains(self::UNIT, array_column($this->units(), 'unit'), 'Not in the active list');
        $arch = $this->actingAs($this->admin())->getJson(route('tenantsupport.dailyreport.units', ['archive' => 1]))->json();
        $this->assertContains(self::UNIT, array_column($arch, 'unit'));
        $d = $this->show()->assertOk()->json();
        $this->assertTrue($d['archived']);
        $this->assertFalse($d['can_write']);
        $this->assertFalse($d['can_status']);
        $this->assertContains($date, array_column($d['reports'], 'date'));
        $this->store(['report_date' => $this->freeDate(1), 'progress' => 5], ['photos' => [$this->photo()]])->assertNotFound();
        $url = collect($d['reports'])->firstWhere('date', $date)['photos'][0]['url'];
        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_backup_pic_can_write_only_between_the_dates(): void
    {
        $this->setType('storage');
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $url = route('tenantsupport.dailyreport.backup', $this->eid());
        $today = Carbon::today()->toDateString();
        $this->actingAs($this->admin())->postJson($url, ['username' => 'nobody.here', 'start_date' => $today, 'end_date' => $today])->assertStatus(422)->assertJsonValidationErrors('username');
        $this->actingAs($this->admin())->postJson($url, ['username' => self::PIC_USER, 'start_date' => $today, 'end_date' => Carbon::yesterday()->toDateString()])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['username' => self::PLAIN_USER, 'start_date' => $today, 'end_date' => $today])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($url, ['username' => self::PIC_USER, 'start_date' => Carbon::tomorrow()->toDateString(), 'end_date' => Carbon::tomorrow()->toDateString()])->assertOk();
        $bak = $this->user(self::PIC_USER);
        $this->assertSame([], $this->units($bak), 'Not yet: the backup starts tomorrow');
        $this->actingAs($this->admin())->postJson($url, ['username' => self::PIC_USER, 'start_date' => $today, 'end_date' => $today])->assertOk();
        $this->assertSame([self::UNIT], array_column($this->units($bak), 'unit'));
        $this->assertTrue($this->show($bak)->json('can_write'));
        $this->store(['report_date' => $this->freeDate(), 'progress' => 12], ['photos' => [$this->photo()]], $bak)->assertOk();
        $this->assertSame(1, DB::connection('pgsql7')->table('tr_fitout_backup_pic')->where('unit_id', self::UNIT)->where('status', 'A')->count(), 'One active backup per unit');
        $this->actingAs($this->admin())->deleteJson($url)->assertOk();
        $this->assertSame([], $this->units($bak));
    }

    public function test_single_report_pdf(): void
    {
        $this->setType('island_unit_retail');
        $date = $this->freeDate();
        $rid = $this->makeReport($date, 30);
        $res = $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.pdf', [$this->eid(), $rid]))->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->actingAs($this->user(self::PLAIN_USER))->get(route('tenantsupport.dailyreport.pdf', [$this->eid(), $rid]))->assertForbidden();
        $this->actingAs($this->admin())->get(route('tenantsupport.dailyreport.pdf', [$this->eid(), 'nonsense']))->assertNotFound();
    }

    public function test_new_tenant_can_report_on_a_day_the_old_tenant_already_has(): void
    {
        $this->setType('storage');
        $date = $this->freeDate();
        $this->makeReport($date);
        $this->setUnit(['tenantid' => 'TOTHER000001']);
        // the unique index is per unit + tenant + day
        DB::connection('pgsql7')->table('tr_daily_report')->insert(['site_id' => 'KK', 'unit_id' => self::UNIT, 'unit_code' => self::UNIT, 'tenant_id' => 'TOTHER000001', 'report_date' => $date, 'progress' => 1, 'status' => 'A', 'created_at' => now()]);
        $this->assertSame(2, DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $date)->where('status', 'A')->count());
    }

    public function test_mall_map_pin_carries_progress_and_late_flag_of_a_fit_out_unit(): void
    {
        $this->setType('storage');
        $this->makeReport(Carbon::today()->toDateString() === $this->freeDate() ? Carbon::today()->toDateString() : $this->freeDate(), 44);
        [$site, $floor] = $this->mapIds();
        $pin = collect($this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => $floor]))->json('pins'))->firstWhere('tenantid', 'TKK000001');
        $this->assertNotNull($pin['fo'], 'A Fit Out unit has progress data on its pin');
        foreach (['progress', 'days_since', 'late', 'last'] as $k) $this->assertArrayHasKey($k, $pin['fo']);
        $this->setUnit(['unitstatus' => 'OPERATIONAL']);
        $pin = collect($this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => $floor]))->json('pins'))->firstWhere('tenantid', 'TKK000001');
        $this->assertNull($pin['fo'], 'No progress overlay for an operational unit');
    }

    public function test_fit_out_dashboard_numbers_and_list(): void
    {
        $this->setType('storage');
        $h = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        $sum = $this->actingAs($this->admin())->getJson(route('fitout-dashboard.summary-json'), $h)->assertOk()->json('data');
        $this->assertSame(['units', 'late', 'overdue'], array_keys($sum));
        $this->assertGreaterThanOrEqual($sum['late'], $sum['units']);
        $list = $this->actingAs($this->admin())->getJson(route('fitout-dashboard.reminder-json', ['type' => 'ALL']), $h)->assertOk()->json();
        $this->assertSame($sum['units'], $list['total']);
        $this->actingAs($this->admin())->getJson(route('fitout-dashboard.reminder-json'))->assertNotFound(); // ajax only
        $this->actingAs($this->user(self::PLAIN_USER))->getJson(route('fitout-dashboard.reminder-json'), $h)->assertForbidden();
        // a PIC with no unit sees nothing
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic('someone.else');
        $this->assertSame(0, $this->actingAs($this->user(self::PIC_USER))->getJson(route('fitout-dashboard.reminder-json', ['type' => 'ALL']), $h)->json('total'));
    }

    public function test_bell_reminder_for_a_unit_without_report(): void
    {
        $this->setType('storage');
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->setPic(self::PIC_USER);
        $items = \App\Http\Controllers\FitOutDashboardController::remindersFor($this->user(self::PIC_USER));
        if (DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('status', 'A')->where('report_date', '>=', Carbon::today()->subDay()->toDateString())->exists()) $this->markTestSkipped('A real recent report exists.');
        $this->assertContains('Daily Report Missing', $items->pluck('label')->all());
        $this->setPic('someone.else');
        $this->assertSame([], \App\Http\Controllers\FitOutDashboardController::remindersFor($this->user(self::PIC_USER))->all(), 'Another PIC gets no reminder for this unit');
    }

    // ------------------------------------------------------------------ Report Detail FO (weekly General / Tenant / PIC FO)

    private function seedWeek(): void
    {
        $this->setType('island_unit_retail');
        foreach (['2026-12-03' => 20, '2026-12-08' => 50, '2026-12-10' => 60] as $d => $p) {
            if (DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $d)->where('status', 'A')->exists()) $this->markTestSkipped("A real report exists on $d.");
            $this->store(['report_date' => $d, 'progress' => $p, 'notes' => "note $p"], ['photos' => [$this->photo()]])->assertOk();
        }
    }

    private function weekly(array $q, string $route = 'preview', ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin())->getJson(route('tenantsupport.fitoutreport.' . $route, $q));
    }

    public function test_report_detail_menu_page_and_access(): void
    {
        $this->assertTrue(DB::connection('pgsql2')->table('sys_menu')->where('menu_id', 'TSFITOUTREPORT')->where('status', 'A')->exists());
        $this->assertTrue(\Route::has(DB::connection('pgsql2')->table('sys_menu')->where('menu_id', 'TSFITOUTREPORT')->value('menu_route')));
        $this->actingAs($this->admin())->get(route('tenantsupport.fitoutreport'))->assertOk()->assertSee('Report Detail FO');
        $this->actingAs($this->user(self::PLAIN_USER))->get(route('tenantsupport.fitoutreport'))->assertForbidden();
        $this->withRole(self::PIC_USER, 'ACCESSFITOUT');
        $this->actingAs($this->user(self::PIC_USER))->getJson(route('tenantsupport.fitoutreport.options'))->assertForbidden(); // PIC role has no access to this report
        $o = $this->actingAs($this->admin())->getJson(route('tenantsupport.fitoutreport.options'))->assertOk()->json();
        $kk = collect($o['malls'])->firstWhere('id', 'KK');
        $this->assertNotNull($kk);
        $this->assertContains($this->eid(), array_column($kk['tenants'], 'eid'));
    }

    public function test_general_week_numbers_are_taken_from_the_last_report_of_the_week(): void
    {
        $this->seedWeek();
        $d = $this->weekly(['type' => 'G', 'site' => 'KK', 'date' => '2026-12-11'])->assertOk()->json('data');
        $this->assertSame('2026-12-05', $d['week_start']);
        $this->assertSame('2026-12-11', $d['week_end']);
        $row = collect($d['rows'])->firstWhere('unit', self::UNIT);
        $this->assertSame(20, $row['awal'], '% Awal = the last report before the week');
        $this->assertSame(60, $row['akhir'], '% Akhir = the last report in the week (not an average)');
        $this->assertSame(40, $row['selisih']);
        $this->assertFalse($row['no_report']);
        $this->assertFalse($row['stuck']);
        $this->assertSame('note 60', $row['notes']);
        $this->assertSame('2026-12-10', $row['last_date']);
        $this->assertSame(2, $row['reports']);
        $this->assertSame(1, $row['photos']);
        $this->assertSame(count($d['rows']), $d['kpi']['total']);
        // any day of the week gives the same week (Saturday to Friday)
        foreach (['2026-12-05', '2026-12-07', '2026-12-11'] as $day) {
            $this->assertSame('2026-12-05', $this->weekly(['type' => 'G', 'site' => 'KK', 'date' => $day])->json('data.week_start'));
        }
        $this->assertSame('2026-12-12', $this->weekly(['type' => 'G', 'site' => 'KK', 'date' => '2026-12-12'])->json('data.week_start'));
    }

    public function test_general_week_without_a_report_is_flagged_and_stuck(): void
    {
        $this->setType('storage');
        $d = $this->weekly(['type' => 'G', 'site' => 'KK', 'date' => '2026-11-27'])->assertOk()->json('data'); // week 21-27 Nov, before the project
        $row = collect($d['rows'])->firstWhere('unit', self::UNIT);
        $this->assertTrue($row['no_report']);
        $this->assertSame(0, $row['selisih']);
        $this->assertTrue($row['stuck']);
        $this->assertGreaterThanOrEqual(1, $d['kpi']['no_report']);
        $this->assertGreaterThanOrEqual(1, $d['kpi']['stuck']);
    }

    public function test_tenant_week_day_by_day_with_carried_progress_and_summary(): void
    {
        $this->seedWeek();
        $d = $this->weekly(['type' => 'T', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => $this->eid()])->assertOk()->json('data');
        $this->assertCount(7, $d['days']);
        $this->assertSame(['2026-12-05', '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11'], array_column($d['days'], 'date'));
        $by = collect($d['days'])->keyBy('date');
        $this->assertTrue($by['2026-12-05']['weekend']);
        $this->assertStringStartsWith('Akhir Pekan', $by['2026-12-05']['kind']);
        $this->assertSame('Hari Kerja', $by['2026-12-07']['kind']);
        $this->assertSame([20, 20, 20, 50, 50, 60, 60], array_column($d['days'], 'progress'), 'No report: the last progress before it carries on');
        $this->assertTrue($by['2026-12-09']['carried']);
        $this->assertTrue($by['2026-12-10']['has']);
        $this->assertCount(6, $by['2026-12-10']['items'], 'Island Retail has 6 checklist items');
        $s = $d['sum'];
        $this->assertSame([20, 60, 40, 2], [$s['awal'], $s['akhir'], $s['rise'], $s['reports']]);
        $this->assertSame(5, $s['effective'], 'Monday to Friday, all after the project start');
        $this->assertSame(2, $s['reported_work']);
        $this->assertSame(3, $s['missed']);
        $this->assertSame(6, $d['head']['items']);
        $this->assertSame('2026-12-22', $d['head']['target']);
        $this->assertSame(1, $d['head']['week_no'], 'Started 2026-12-01: the week of 5 Dec is still week 1');
    }

    public function test_tenant_week_needs_a_unit_in_fit_out(): void
    {
        $this->weekly(['type' => 'T', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => 'nonsense'])->assertStatus(422);
        $this->weekly(['type' => 'T', 'site' => 'KK', 'date' => '2026-12-11'])->assertStatus(422);
        $this->setUnit(['unitstatus' => 'OPERATIONAL']);
        $this->weekly(['type' => 'T', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => $this->eid()])->assertStatus(422);
    }

    public function test_pic_week_lists_only_the_units_of_that_pic(): void
    {
        $this->seedWeek();
        $this->setPic('rosiria');
        $mine = $this->weekly(['type' => 'P', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => 'rosiria'])->assertOk()->json('data');
        $this->assertSame([self::UNIT], array_column($mine['rows'], 'unit'));
        $this->assertSame(1, $mine['kpi']['total']);
        $this->assertSame(2, $mine['kpi']['reports']);
        $this->assertSame(40.0, (float) $mine['kpi']['avg_rise']);
        $other = $this->weekly(['type' => 'P', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => 'nobody'])->assertOk()->json('data');
        $this->assertSame([], $other['rows']);
        $this->weekly(['type' => 'P', 'site' => 'KK', 'date' => '2026-12-11'])->assertStatus(422);
    }

    public function test_weekly_report_validation(): void
    {
        $this->weekly(['type' => 'X', 'site' => 'KK', 'date' => '2026-12-11'])->assertStatus(422);
        $this->weekly(['type' => 'G', 'date' => '2026-12-11'])->assertStatus(422);
        $this->weekly(['type' => 'G', 'site' => 'KK', 'date' => '11-12-2026'])->assertStatus(422);
    }

    public function test_saving_makes_versions_and_an_old_version_stays_as_it_was(): void
    {
        $this->seedWeek();
        $q = ['type' => 'G', 'site' => 'KK', 'date' => '2026-12-11'];
        $p = $this->weekly($q)->json();
        $this->assertNull($p['saved_version']);
        $this->assertSame(1, $p['next_version']);
        $this->actingAs($this->admin())->postJson(route('tenantsupport.fitoutreport.save'), $q)->assertOk()->assertJson(['version' => 1]);
        // the data changes after v1 was saved
        $rid = collect($this->show()->json('reports'))->firstWhere('date', '2026-12-10')['id'];
        $this->actingAs($this->admin())->post(route('tenantsupport.dailyreport.update', [$this->eid(), $rid]), ['progress' => 80, 'photos' => [$this->photo()]], ['Accept' => 'application/json'])->assertOk();
        $this->actingAs($this->admin())->postJson(route('tenantsupport.fitoutreport.save'), $q)->assertOk()->assertJson(['version' => 2]);
        $v1 = $this->weekly($q + ['v' => 1])->json();
        $v2 = $this->weekly($q + ['v' => 2])->json();
        $this->assertSame(1, $v1['saved_version']);
        $this->assertSame(60, collect($v1['data']['rows'])->firstWhere('unit', self::UNIT)['akhir'], 'v1 is the report as it was saved');
        $this->assertSame(80, collect($v2['data']['rows'])->firstWhere('unit', self::UNIT)['akhir']);
        $this->assertSame([2, 1], array_column($this->weekly($q)->json('versions'), 'v'));
        $this->weekly($q + ['v' => 9])->assertNotFound();
        // another scope has its own numbering
        $this->assertSame(1, $this->actingAs($this->admin())->postJson(route('tenantsupport.fitoutreport.save'), ['type' => 'T', 'site' => 'KK', 'date' => '2026-12-11', 'scope' => $this->eid()])->json('version'));
    }

    public function test_weekly_export_pdf_and_excel_for_each_view(): void
    {
        $this->seedWeek();
        foreach ([['G', ''], ['T', $this->eid()], ['P', 'rosiria']] as [$type, $scope]) {
            $q = ['type' => $type, 'site' => 'KK', 'date' => '2026-12-11', 'scope' => $scope];
            $pdf = $this->actingAs($this->admin())->get(route('tenantsupport.fitoutreport.export', $q + ['format' => 'pdf']))->assertOk();
            $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
            $x = $this->actingAs($this->admin())->get(route('tenantsupport.fitoutreport.export', $q + ['format' => 'xlsx']))->assertOk();
            $this->assertStringContainsString('spreadsheetml', $x->headers->get('Content-Type'));
        }
        $this->actingAs($this->admin())->getJson(route('tenantsupport.fitoutreport.export', ['type' => 'G', 'site' => 'KK', 'date' => '2026-12-11', 'format' => 'doc']))->assertStatus(422);
    }

    public function test_weekly_excel_does_not_turn_a_note_into_a_formula(): void
    {
        $this->setType('storage');
        $d = '2026-12-10';
        if (DB::connection('pgsql7')->table('tr_daily_report')->where('unit_id', self::UNIT)->where('report_date', $d)->where('status', 'A')->exists()) $this->markTestSkipped('A real report exists.');
        $this->store(['report_date' => $d, 'progress' => 10, 'notes' => '=1+1'], ['photos' => [$this->photo()]])->assertOk();
        $res = $this->actingAs($this->admin())->get(route('tenantsupport.fitoutreport.export', ['type' => 'G', 'site' => 'KK', 'date' => '2026-12-11', 'format' => 'xlsx']))->assertOk();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($res->baseResponse->getFile()->getPathname())->getActiveSheet();
        foreach ($sheet->getRowIterator() as $row) foreach ($row->getCellIterator() as $cell) {
            if (str_contains((string) $cell->getValue(), '1+1')) $this->assertNotSame('f', $cell->getDataType());
        }
        $this->assertTrue(true);
    }

    // ------------------------------------------------------------------ data health of the module

    public function test_every_fit_out_unit_has_a_tenant_a_lease_dates_a_pic_fo_and_a_type(): void
    {
        $bad = [];
        $rows = DB::connection('mysql5')->table('msunit as u')->leftJoin('mstenant as t', 't.tenantid', '=', 'u.tenantid')
            ->leftJoin('mstenantlease as l', fn ($j) => $j->on('l.tenantid', '=', 't.tenantid')->where('l.is_current', 1)->where('l.status', 'A'))
            ->where('u.status', 'A')->whereIn('u.unitstatus', ['FITOUT', 'RENOVASI', 'PULLOUT'])->get(['u.unitid', 'u.unittype_categoryid', 't.tenantid', 'l.pic_fo', 'l.project_start', 'l.project_end']);
        foreach ($rows as $r) {
            if (! $r->tenantid) $bad[] = "{$r->unitid}: no tenant";
            elseif (! $r->pic_fo) $bad[] = "{$r->unitid}: no PIC FO";
            if ($r->project_start && $r->project_end && $r->project_end < $r->project_start) $bad[] = "{$r->unitid}: project end before start";
            if (! $r->project_start) $bad[] = "{$r->unitid}: no project start date";
            if (! $r->unittype_categoryid) $bad[] = "{$r->unitid}: no Type Unit (no checklist)";
        }
        $this->assertSame([], $bad, implode('; ', $bad));
    }

    public function test_pic_fo_of_every_lease_is_a_user_who_can_log_in(): void
    {
        $bad = [];
        foreach (DB::connection('mysql5')->table('mstenantlease')->where('is_current', 1)->where('status', 'A')->whereNotNull('pic_fo')->pluck('pic_fo', 'tenantid') as $tenant => $pic) {
            if (! DB::connection('pgsql2')->table('ms_user')->where('username', $pic)->where('status', 'A')->exists()) $bad[] = "$tenant: $pic is not an active login user";
        }
        $this->assertSame([], $bad, implode('; ', $bad));
    }

    public function test_pic_fo_is_a_fit_out_user_of_the_mall(): void
    {
        $bad = [];
        $rows = DB::connection('mysql5')->table('mstenantlease as l')->join('mstenant as t', 't.tenantid', '=', 'l.tenantid')
            ->where('l.is_current', 1)->where('l.status', 'A')->whereNotNull('l.pic_fo')->get(['l.pic_fo', 't.tenantid', 't.siteid']);
        foreach ($rows as $r) {
            $ok = DB::connection('mysql5')->table('user')->where('username', $r->pic_fo)->where('usertype', 'FITOUT')->where('status', 'A')->where('siteid', $r->siteid)->exists();
            if (! $ok) $bad[] = "{$r->tenantid}: {$r->pic_fo} is not a FITOUT user of site {$r->siteid} (the lease form would refuse this PIC)";
        }
        $this->assertSame([], $bad, implode('; ', $bad));
    }

    public function test_reports_point_to_existing_units(): void
    {
        $ops = DB::connection('pgsql7');
        $units = DB::connection('mysql5')->table('msunit')->pluck('unitid')->all();
        $this->assertSame(0, $ops->table('tr_daily_report')->whereNotIn('unit_id', $units ?: ['-'])->count(), 'Reports of units that no longer exist');
        $this->assertSame(0, (int) $ops->table('tr_daily_report_item')->whereNotIn('report_id', $ops->table('tr_daily_report')->select('id'))->count());
    }

    public function test_active_pins_point_to_existing_tenants_with_a_unit(): void
    {
        $bad = [];
        foreach (DB::connection('pgsql7')->table('ms_mall_map_pin')->where('status', 'A')->get() as $p) {
            $t = DB::connection('mysql5')->table('mstenant')->where('tenantid', $p->tenant_id)->first();
            if (! $t) { $bad[] = "pin {$p->id}: tenant {$p->tenant_id} does not exist"; continue; }
            if (! $t->unitid) $bad[] = "pin {$p->id}: tenant {$p->tenant_id} has no unit";
        }
        $this->assertSame([], $bad, implode('; ', $bad));
    }

    public function test_unit_status_and_pin_colour_agree_for_pinned_units(): void
    {
        [$site, $floor] = $this->mapIds();
        $pins = $this->actingAs($this->admin())->getJson(route('tenantsupport.mallmap.map', ['site_id' => $site, 'floor_id' => $floor]))->json('pins');
        foreach ($pins as $p) {
            $unit = DB::connection('mysql5')->table('msunit')->where('tenantid', $p['tenantid'])->where('status', 'A')->first();
            if ($unit) $this->assertSame($unit->unitstatus, $p['color'], "Pin of {$p['tenant']} is {$p['color']} but its unit is {$unit->unitstatus}");
        }
        $this->assertTrue(true);
    }

    public function test_checklist_master_has_no_duplicate_names_and_every_item_is_used(): void
    {
        $ops = DB::connection('pgsql7');
        $names = $ops->table('ms_unit_checklist_item')->where('status', 'A')->pluck('name')->map(fn ($n) => mb_strtoupper($n))->all();
        $this->assertSame(count($names), count(array_unique($names)));
        $unused = $ops->table('ms_unit_checklist_item as i')->leftJoin('ms_unit_checklist_type as x', 'x.item_id', '=', 'i.id')->where('i.status', 'A')->whereNull('x.id')->pluck('i.name')->all();
        $this->assertSame([], $unused, 'Items that no Type Unit uses: ' . implode(', ', $unused));
    }
}
