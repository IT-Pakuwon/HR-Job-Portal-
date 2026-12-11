<?php

namespace App\Http\Controllers;

use Laravel\Socialite\Facades\Socialite;
use App\Models\UserGoogle;
use App\Models\Task;
use Carbon\Carbon;

class GoogleCalendarController extends Controller
{
    public function redirect()
    {
        // Optional ?return=/some/page — where to land after Google sends the user back (same-site paths only).
        $return = (string) request('return');
        if ($return !== '' && str_starts_with($return, '/') && ! str_starts_with($return, '//')) {
            session(['google_calendar_return' => $return]);
        }

        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/calendar'])
            ->with([
                'access_type' => 'offline',
                'prompt' => 'consent',
            ])
            ->redirect();
    }


    public function callback()
    {
        $googleUser = Socialite::driver('google')->user();

        if (!auth()->check()) {
            return redirect('/login');
        }

        $username = auth()->user()->username;

        UserGoogle::updateOrCreate(
            [
                'username' => $username,
                'deleted_at' => null,
            ],
            [
                'google_account_email' => $googleUser->email,
                'access_token' => encrypt($googleUser->token),
                'refresh_token' => encrypt($googleUser->refreshToken),
                'token_expiry' => now()->addSeconds($googleUser->expiresIn),
                'created_by' => $username,
                'updated_by' => $username,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        if ($return = session()->pull('google_calendar_return')) {
            return redirect($return);
        }

        return redirect()->route('modules'); // ✅ YOUR PAGE
    }

    public function disconnect()
    {
            $username = auth()->user()->username;

            // 1️⃣ Soft-delete Google connection (disconnect account)
            UserGoogle::where('username', $username)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => now(),
                    'deleted_by' => $username,
                ]);

            // 2️⃣ STOP syncing future updates (DO NOT DELETE TASKS)
            Task::where('created_by', $username)
                ->where('sync_to_google', true)
                ->update([
                    'sync_to_google' => true,
                    'updated_by' => $username,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Google Calendar disconnected',
            ]);
    }

}
