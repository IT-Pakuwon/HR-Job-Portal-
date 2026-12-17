<?php

namespace App\Http\Middleware;

use App\Jobs\EnrichActivityLog;
use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Jetstream\Agent;
use Throwable;

class CaptureAuthenticationActivity
{
    public function handle(Request $request, Closure $next)
    {
        $types = [
            'login' => 'login',
            'my-page/login' => 'login',
            'forgot-password' => 'password_reset_request',
            'reset-password' => 'password_reset',
            'my-page/forgot-password' => 'password_reset_request',
            'my-page/reset-password' => 'password_reset',
        ];
        $type = $request->isMethod('POST') ? ($types[$request->path()] ?? null) : null;
        if (! $type) {
            return $next($request);
        }

        $response = $next($request);
        try {
            $errors = in_array('errors', $request->session()->get('_flash.new', []), true)
                ? $request->session()->get('errors') : null;
            $failed = $response->getStatusCode() >= 400 || ($errors && $errors->any());
            if ($type === 'login' && ! $request->user()) {
                $failed = true;
            }

            $activity = ActivityLog::create(array_merge([
                'username' => mb_substr((string) ($request->input('login') ?? $request->input('email') ?? $request->input('u') ?? ''), 0, 255),
                'activity_type' => $type,
                'activity_status' => $failed ? 'failed' : ($type === 'password_reset_request' ? 'requested' : 'success'),
                'failure_reason' => $failed ? ($response->getStatusCode() === 429 ? 'rate_limited' : 'request_failed') : null,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
                'browser_language' => mb_substr((string) $request->header('Accept-Language'), 0, 255),
                'request_method' => $request->method(),
                'request_path' => '/'.$request->path(),
                'response_code' => $response->getStatusCode(),
            ], $this->deviceDetails((string) $request->userAgent())));
            EnrichActivityLog::dispatch($activity->getKey());
        } catch (Throwable $e) {
            try {
                Log::warning('Authentication activity logging failed', ['error' => $e->getMessage()]);
            } catch (Throwable $loggingError) {
                // A logging failure must not change the authentication response.
            }
        }

        return $response;
    }

    private function deviceDetails(string $userAgent): array
    {
        if ($userAgent === '') {
            return [];
        }

        $agent = new Agent();
        $agent->setUserAgent($userAgent);
        $browser = $agent->browser();
        $platform = $agent->platform();
        $browserVersion = $browser ? $agent->version($browser) : null;
        $osVersion = $platform ? $agent->version($platform) : null;
        if (! $osVersion && $platform === 'Windows' && preg_match('/Windows NT ([\d.]+)/i', $userAgent, $matches)) {
            $osVersion = $matches[1];
        }

        return [
            'device_type' => $agent->isTablet() ? 'tablet' : ($agent->isMobile() ? 'mobile' : 'desktop'),
            'operating_system' => $platform ?: null,
            'os_version' => $osVersion ?: null,
            'browser' => $browser ?: null,
            'browser_version' => $browserVersion ?: null,
        ];
    }
}
