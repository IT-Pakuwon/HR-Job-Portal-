<?php

return [
    'enabled' => env('PLAUD_SYNC_ENABLED', false),
    'binary' => env('PLAUD_CLI_BINARY', 'plaud'),
    'timeout' => (int) env('PLAUD_CLI_TIMEOUT', 180),
    'connection' => env('PLAUD_DB_CONNECTION', 'pgsql5'),
    'active_status' => 'A',
    // Explicit Node entrypoint avoids ambiguous npm/PowerShell shims on Windows.
    'node' => env('PLAUD_NODE_BINARY', 'node'),
    'entrypoint' => env('PLAUD_CLI_ENTRYPOINT'),
    'source_sha256' => env('PLAUD_CLI_SOURCE_SHA256'),
    // Private JSON map keyed by ms_plaud_account.plaud_username; no OAuth tokens here.
    'sessions' => json_decode(env('PLAUD_ACCOUNT_SESSIONS', '{}'), true) ?: [],
];
