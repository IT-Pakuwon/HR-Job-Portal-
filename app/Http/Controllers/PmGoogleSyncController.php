<?php

namespace App\Http\Controllers;

use App\Services\PmGoogleCalendarSync;
use Illuminate\Http\Request;

// "Add to my Google Calendar" on the Project Management By Calendar tab.
class PmGoogleSyncController extends Controller
{
    // Limited to the literal "admin" role (not adminsby).
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isPrimaryAdmin(), 403, 'Google Calendar sync is only available to admins.');

            return $next($request);
        });
    }

    public function show()
    {
        $username = auth()->user()->username;

        return response()->json(
            ['connected' => (bool) PmGoogleCalendarSync::google($username)]
            + PmGoogleCalendarSync::settings($username)
        );
    }

    // Save which levels to push, then start syncing.
    public function save(Request $request)
    {
        $data = $request->validate(['task' => 'required|boolean', 'subtask' => 'required|boolean']);
        $username = auth()->user()->username;

        abort_unless(PmGoogleCalendarSync::google($username), 422, 'Connect your Google account first.');

        PmGoogleCalendarSync::saveSettings($username, (bool) $data['task'], (bool) $data['subtask']);

        return response()->json(PmGoogleCalendarSync::syncUser($username));
    }

    // Called again by the page while "remaining" > 0.
    public function run()
    {
        return response()->json(PmGoogleCalendarSync::syncUser(auth()->user()->username));
    }
}
