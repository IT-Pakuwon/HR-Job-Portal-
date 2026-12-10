<?php

namespace Tests\Feature;

use App\Http\Controllers\EvaluasiVendorController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class VendorEvaluationApproverAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['pgsql' => 'tr_vendor_perfomance', 'pgsql2' => 'tr_approval'] as $connection => $table) {
            $db = DB::connection($connection); $db->beginTransaction();
            $db->statement('CREATE TEMP TABLE '.$table.' (LIKE public.'.$table.') ON COMMIT DROP');
        }
        DB::connection('pgsql')->table('tr_vendor_perfomance')->insert([
            'id' => 1, 'vendor_perfomance_id' => 'VE1', 'cpny_id' => 'GPS', 'department_id' => 'MEP', 'status' => 'P',
        ]);
        $user = \Mockery::mock(User::class)->makePartial();
        $user->username = 'djohari'; $user->cpny_id = 'AW'; $user->department_id = 'IT';
        $user->shouldReceive('hasRole')->with('VEACCESS')->andReturn(false);
        $request = Request::create('/showevaluasivendor/example');
        $this->app->instance('request', $request); $request->setUserResolver(fn () => $user);
    }

    protected function tearDown(): void
    {
        DB::connection('pgsql2')->rollBack(); DB::connection('pgsql')->rollBack();
        parent::tearDown();
    }

    private function addApproval(array $overrides = []): void
    {
        DB::connection('pgsql2')->table('tr_approval')->insert(array_merge([
            'id' => 1, 'refnbr' => 'VE1', 'aprv_doctype' => 'VE', 'aprv_cpnyid' => 'GPS',
            'aprv_departementid' => 'MEP', 'aprv_username' => 'other; DJOHARI', 'status' => 'P',
        ], $overrides));
    }

    private function accessible()
    {
        return (new \ReflectionMethod(EvaluasiVendorController::class, 'accessibleEvaluation'))->invoke(new EvaluasiVendorController(), 1);
    }

    public function test_assigned_approver_can_open_document_outside_company_and_department(): void
    {
        $this->addApproval();
        $this->assertSame('VE1', $this->accessible()->vendor_perfomance_id);
    }

    public function test_username_substring_does_not_grant_access(): void
    {
        $this->addApproval(['aprv_username' => 'djoharix']);
        $this->expectException(HttpException::class);
        $this->accessible();
    }

    public function test_approval_for_different_department_does_not_grant_access(): void
    {
        $this->addApproval(['aprv_departementid' => 'OTHER']);
        $this->expectException(HttpException::class);
        $this->accessible();
    }

    public function test_cancelled_approval_does_not_grant_access(): void
    {
        $this->addApproval(['status' => 'X']);
        $this->expectException(HttpException::class);
        $this->accessible();
    }
}
