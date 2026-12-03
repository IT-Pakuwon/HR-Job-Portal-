# PLAUD scheduler

Uses the three existing PostgreSQL tables only. No migrations. Active status follows this project's `A` convention (`config/plaud.php`). Set `PLAUD_DB_CONNECTION` to the existing PostgreSQL connection containing these tables (default `pgsql5`, which points to `db_das_test` in this project). Audit timestamps are populated; audit user IDs use existing database defaults/nulls because this is a system process.

The revised schema separates OAuth identity from the business username:

- `ms_plaud_account.account_email` must match the CLI `me` email (including a generated Google-login address when applicable). It is used for OAuth verification only, not written to transaction tables.
- `ms_plaud_account.plaud_username` is required for synchronization and identifies meetings by `plaud_username + plaud_file_id`; summaries use `plaud_username + plaud_file_id + summary_type`. Keep it stable to preserve upsert identity.
- `plaud_name` is copied from the account into both transaction tables and refreshed on sync, even when successful content is skipped.
- Summary `meeting_title` is copied from the meeting, preserving an existing title when the CLI listing has no title. `summary_title` remains NULL when no separate title is exposed by the CLI; no title or ID is invented.
- Account sessions are configured by exact plaud_username in `PLAUD_ACCOUNT_SESSIONS`. Neither the `account_password`, `account_name` nor `plaud_summary_id` columns from the earlier schema are required.

## Verified CLI contract

Implementation checked against installed official `@plaud-ai/cli` **0.3.15**, `dist/index.js`, on 2026-10-29. Official overview: https://support.plaud.ai/hc/en-us/articles/57751026815257-Plaud-CLI

- `files --page N --page-size 100`: fixed-width UTF-16 table, advertised row count and page footer. No JSON flag exists for `files`. Fetch until a short page; reject repeated IDs, malformed output and the 1000-page ceiling.
- ID uses a minimum width of 34 and can exceed it (real of_ IDs are 35 characters); the parser reads the entire ID token. Name width is 36 UTF-16 units and date width is 12, with two-space separators. CLI truncates long names and rounds hour durations to minutes. Stored titles/durations have this limitation; original display row is retained in `plaud_metadata`. Dates have day precision, not original recording timestamps.
- `transcript ID`: timestamped text below a heading. Missing transaction responses become PENDING.
- `summary ID`: first generated summary, rendered Markdown below a heading. Empty-note notices become PENDING. This representation exposes no structured summary ID/type/action items: `summary_type=DEFAULT`, `action_items=NULL`. Action items present in Markdown remain in `summary_content`.
- `me`: identity must contain an `email:` or `user_email:` line matching the database account. Unknown identity layouts fail closed.

## Isolated sessions

Do not enable the scheduler before configuring sessions. Integration never invokes login. An operator must already have authenticated each account in its own dedicated home under the same OS account as the scheduler. Set **both** HOME and USERPROFILE when manually preparing a dedicated session, then run the official CLI login there. Protect each home and its `.plaud/tokens.json` using filesystem permissions. Do not put tokens or account passwords in application config.

Set these environment variables (example paths must be replaced):

```dotenv
PLAUD_SYNC_ENABLED=false
PLAUD_CLI_BINARY=plaud
PLAUD_CLI_TIMEOUT=180
PLAUD_NODE_BINARY=node
PLAUD_CLI_ENTRYPOINT="C:/path/to/node_modules/@plaud-ai/cli/dist/index.js"
PLAUD_CLI_SOURCE_SHA256=<reviewed SHA256 of that exact index.js>
PLAUD_ACCOUNT_SESSIONS='{"plaudjkt1@pakuwon.com":{"home":"C:/Users/Williem-IT/plaud-sessions/plaudjkt1@pakuwon.com"},"plaudeph1@pakuwon.com":{"home":"C:/Users/Williem-IT/plaud-sessions/plaudeph1@pakuwon.com"}}'
```

Find the installed package entrypoint from the npm installation. Compute its hash with `Get-FileHash -Algorithm SHA256 <path>` (use lowercase hash) or `sha256sum <path>` after reviewing that version's session storage and commands. Set an explicit absolute entrypoint to bypass Windows npm shims. `PLAUD_CLI_BINARY` can alternatively be the absolute JS entrypoint if `PLAUD_CLI_ENTRYPOINT` is unset; bare `plaud` alone deliberately cannot pass verification. The pinned JS is executed using `PLAUD_NODE_BINARY` through Symfony Process, without a shell.

For every CLI operation, the integration validates the source hash/version/storage contract, rejects shared canonical home paths, probes Node `os.homedir()` under that account's environment, checks that an OAuth token file exists there, then runs `me` and verifies email. Changing HOME alone is never accepted as proof. Failed verification stops that account; it never falls back to the default session. Upgrading CLI requires reviewing its source and parser compatibility, updating the adapter/tests and hash.

Each configured home is the parent of `.plaud`, for example `C:/Users/Williem-IT/plaud-sessions/plaudjkt1@pakuwon.com/.plaud/tokens.json`. Numeric session keys are no longer supported. Existing first-account sessions may be copied into their username home without changing token contents; use a separate login for every other account.

To prepare the second account, open a new PowerShell terminal and run:

```powershell
$env:HOME = 'C:/Users/Williem-IT/plaud-sessions/plaudeph1@pakuwon.com'
$env:USERPROFILE = $env:HOME
node -p "require('os').homedir()"
plaud login
plaud me
```

Verify Node prints the second account home before logging in. Select the second Google/PLAUD account in the browser. Save the email shown by `me` in that account's `ms_plaud_account.account_email`, keeping `plaud_username` unchanged. Close this dedicated terminal after setup. The application never runs login automatically.

Session keys and `--username` use the exact `plaud_username` from the database; the ID remains an internal database identifier. `--account` remains available for compatibility and cannot be combined with `--username`.

```sh
php artisan config:clear
php artisan plaud:sync --username=plaudjkt1@pakuwon.com
php artisan plaud:sync --username=plaudeph1@pakuwon.com
php artisan plaud:sync --force
```

Manual commands remain available while scheduler is disabled. Once both accounts pass, set `PLAUD_SYNC_ENABLED=true` and rebuild config cache according to the deployment process. Existing system cron must invoke `php artisan schedule:run` every minute.

Scheduler runs daily at 07:00 Asia/Jakarta (WIB) with `withoutOverlapping`. A PostgreSQL session advisory lock also serializes all manual/scheduled runs, across all accounts and hosts using the same database. It has no lease expiration and is released on connection termination. Connection reconnection is disabled during sync to avoid continuing without the lock. Other applications writing these tables must honor the same identity rules/lock; no new unique constraints are added.

SUCCESS content is skipped unless `--force`. Empty/error responses preserve stored content. PENDING/PARTIAL/ERROR are retried. Account `last_sync_at` marks a completed listing pass, even if individual content fetches failed; incomplete listings do not update it. Meeting/summary timestamps track attempts; transcript timestamp tracks successful content fetches. Failures produce a nonzero exit and sanitized log context (`account_id`, recording ID, stage). Scheduler output goes to `storage/logs/plaud-sync.log`; Laravel logs contain account-level failures because the existing account table has no error column.

Run isolated tests without production database access:

```sh
php vendor/bin/phpunit tests/Unit/PlaudCliServiceTest.php
```

Parser recovery: rows created by the earlier 34-character ID bug are repaired in place only when their stored raw CLI row proves the full ID. Both meeting and summary keys are updated transactionally; conflicts require manual review. Metadata JSON uses literal Unicode for compatibility with the existing SQL_ASCII database.
