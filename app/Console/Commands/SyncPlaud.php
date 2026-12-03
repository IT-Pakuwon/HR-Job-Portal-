<?php

namespace App\Console\Commands;

use App\Services\PlaudSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncPlaud extends Command
{
    protected $signature = 'plaud:sync {--account= : Active account ID} {--username= : Active plaud_username} {--force : Refresh successful content}';

    protected $description = 'Sync PLAUD meetings, transcripts and summaries using isolated OAuth sessions';

    public function handle(PlaudSyncService $sync): int
    {
        $account = $this->option('account');
        $username = $this->option('username');
        if ($username !== null && (trim($username) === '' || $account !== null)) {
            $this->error('Use --username with a nonempty plaud_username, without --account.');

            return self::INVALID;
        }
        if ($account !== null && (! ctype_digit($account) || (int) $account < 1)) {
            $this->error('--account must be a positive integer.');

            return self::INVALID;
        }
        try {
            $counts = $sync->sync($account === null ? null : (int) $account, (bool) $this->option('force'), $username);
            $this->table(['Meeting baru', 'Transcript berhasil', 'Summary berhasil', 'Error'], [array_values($counts)]);

            return $counts['errors'] ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $e) {
            $reason = get_class($e) === \RuntimeException::class ? $e->getMessage() : 'Check database connectivity and application configuration.';
            $this->error('PLAUD sync could not complete: '.$reason);

            return self::FAILURE;
        }
    }
}
