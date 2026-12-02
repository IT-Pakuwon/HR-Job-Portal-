<?php

namespace Tests\Feature;

use App\Http\Controllers\EvaluasiVendorController;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VendorJobsEndDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::create(2026, 12, 1, 12, 0, 0, 'Asia/Jakarta'));
        $db = DB::connection('pgsql');
        $db->beginTransaction();
        foreach (['tr_po', 'tr_kontrak', 'tr_vendor_perfomance'] as $table) {
            $db->statement('CREATE TEMP TABLE '.$table.' (LIKE public.'.$table.') ON COMMIT DROP');
        }
        $user = \Mockery::mock(User::class)->makePartial();
        $user->cpny_id = 'TEST';
        $user->department_id = 'ENG';
        $user->shouldReceive('hasRole')->with('VEACCESS')->andReturn(false);
        $request = Request::create('/evaluasivendor');
        $this->app->instance('request', $request);
        $request->setUserResolver(fn () => $user);
    }

    protected function tearDown(): void
    {
        DB::connection('pgsql')->rollBack();
        parent::tearDown();
    }

    public function test_jobs_and_source_allow_end_dates_from_30_days_ago_for_spk_and_contract(): void
    {
        $db = DB::connection('pgsql');
        foreach (['2026-10-31', '2026-11-01', '2026-12-15'] as $index => $date) {
            $db->table('tr_po')->insert(['id' => $index + 1, 'ponbr' => 'SPK'.$index, 'cpny_id' => 'TEST',
                'department_id' => 'ENG', 'potype' => 'SPK', 'status' => 'P', 'spkendtworkingdate' => $date]);
            $db->table('tr_kontrak')->insert(['id' => $index + 1, 'kontrakid' => 'KT'.$index, 'cpny_id' => 'TEST',
                'department_id' => 'ENG', 'status' => 'P', 'enddate' => $date]);
        }
        $controller = new EvaluasiVendorController();
        $jobs = (new \ReflectionMethod($controller, 'jobs'))->invoke($controller)->get();
        $this->assertEqualsCanonicalizing(['SPK1', 'SPK2', 'KT1', 'KT2'], $jobs->pluck('document_no')->all());

        $source = new \ReflectionMethod($controller, 'source');
        foreach (['SPK', 'KONTRAK'] as $type) {
            $this->assertSame(2, $source->invoke($controller, $type, 2)->id);
            try {
                $source->invoke($controller, $type, 1);
                $this->fail('Dokumen yang berakhir lebih dari 30 hari lalu harus dikecualikan.');
            } catch (ModelNotFoundException $e) {
                $this->assertNotNull($e);
            }
        }
    }

    public function test_default_order_uses_ascending_end_date_and_column_sort_can_override_it(): void
    {
        foreach (['2026-11-10', '2026-12-02', '2026-11-30', '2026-12-01'] as $index => $date) {
            DB::connection('pgsql')->table('tr_po')->insert(['id' => $index + 1, 'ponbr' => 'SPK'.$index,
                'cpny_id' => 'TEST', 'department_id' => 'ENG', 'potype' => 'SPK', 'status' => 'P', 'spkendtworkingdate' => $date]);
        }
        $controller = new EvaluasiVendorController();
        $request = request();
        $request->merge(['scope' => 'jobs']);
        $response = $controller->jsonEvaluasi($request)->getData(true);
        $this->assertSame(['SPK0', 'SPK2', 'SPK3', 'SPK1'], array_column($response['data'], 'document_no'));

        $request->merge(['order' => [['column' => 2, 'dir' => 'asc']]]);
        $response = $controller->jsonEvaluasi($request)->getData(true);
        $this->assertSame(['SPK0', 'SPK1', 'SPK2', 'SPK3'], array_column($response['data'], 'document_no'));
    }

    public function test_vendor_ratings_are_scoped_filtered_and_sorted_by_score(): void
    {
        $rows = [
            [1, 'VE1', 'TEST', 'ENG', 'Vendor A', 'SPK', 100],
            [2, 'VE2', 'TEST', 'ENG', 'Vendor A', 'KONTRAK', 60],
            [3, 'VE3', 'TEST', 'OTHER', 'Vendor A', 'SPK', 40],
            [4, 'VE4', 'OTHER', 'ENG', 'Vendor A', 'SPK', 20],
            [5, 'VE5', 'TEST', 'ENG', 'Vendor B', 'SPK', 80],
        ];
        foreach ($rows as [$id, $doc, $company, $department, $vendor, $type, $score]) {
            DB::connection('pgsql')->table('tr_vendor_perfomance')->insert([
                'id' => $id, 'vendor_perfomance_id' => $doc, 'cpny_id' => $company, 'department_id' => $department,
                'vendorname' => $vendor, 'vendor_perfomance_type' => $type, 'template_vpe_aspect_grandtotal_score' => $score,
                'vendor_perfomance_start_date' => '2026-01-01', 'vendor_perfomance_end_date' => '2026-12-31', 'status' => 'C',
            ]);
        }
        $controller = new EvaluasiVendorController();
        $request = request();
        $request->merge(['vendor' => 'Vendor A']);
        $response = $controller->ratingsEvaluasi($request)->getData(true);
        $this->assertSame(['VE2', 'VE1'], array_column($response['data'], 'docid'));
        $request->merge(['source_type' => 'SPK']);
        $response = $controller->ratingsEvaluasi($request)->getData(true);
        $this->assertSame(['VE1'], array_column($response['data'], 'docid'));
    }
}
