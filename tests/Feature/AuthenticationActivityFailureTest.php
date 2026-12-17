<?php

namespace Tests\Feature;

use App\Http\Middleware\CaptureAuthenticationActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class AuthenticationActivityFailureTest extends TestCase
{
    public function test_login_response_survives_activity_database_and_logger_failures(): void
    {
        DB::purge('pgsql8');
        config(['database.connections.pgsql8.driver' => 'invalid-test-driver']);
        Log::shouldReceive('warning')->once()->andThrow(new RuntimeException('Logger unavailable'));

        $request = Request::create('/login', 'POST', ['login' => 'test-user']);
        $request->setLaravelSession(new Store('test', new ArraySessionHandler(120)));
        $request->setUserResolver(fn () => (object) ['username' => 'test-user']);
        $response = new Response('logged in', 200);

        $actual = (new CaptureAuthenticationActivity())->handle($request, fn () => $response);

        $this->assertSame($response, $actual);
        $this->assertSame('logged in', $actual->getContent());
    }
}
