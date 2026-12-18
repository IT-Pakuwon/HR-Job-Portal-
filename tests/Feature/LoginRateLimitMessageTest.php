<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class LoginRateLimitMessageTest extends TestCase
{
    public function test_login_rate_limit_shows_remaining_time_and_keeps_retry_header(): void
    {
        $request = Request::create('/login', 'POST');
        $exception = new TooManyRequestsHttpException(180);

        $response = app(ExceptionHandler::class)->render($request, $exception);

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('180', $response->headers->get('Retry-After'));
        $this->assertStringContainsString('Silakan login kembali setelah 3 menit.', $response->getContent());
    }
}
