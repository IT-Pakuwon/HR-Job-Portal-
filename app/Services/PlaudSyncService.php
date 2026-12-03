<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PlaudSyncService
{
    public function __construct(private PlaudCliService $cli) {}

    public function sync(?int $accountId = null, bool $force = false, ?string $username = null): array
    {
        $counts = ['meetings_new' => 0, 'transcripts' => 0, 'summaries' => 0, 'errors' => 0];
        $db = DB::connection(config('plaud.connection'));
        if ($db->getDriverName() !== 'pgsql') {
            throw new RuntimeException('PLAUD sync requires PostgreSQL.');
        }
        // Session-scoped lock has no TTL; covers manual commands and every scheduler host.
        // Keep the original PDO so reconnects cannot silently lose mutual exclusion.
        $pdo = $db->getPdo();
        $locked = $pdo->query('SELECT pg_try_advisory_lock(72419, 51001)')->fetchColumn();
        if (! in_array($locked, [true, 1, '1', 't'], true)) {
            throw new RuntimeException('Another PLAUD synchronization is running.');
        }
        $db->setReconnector(function () {
            throw new RuntimeException('PLAUD lock connection lost; synchronization must restart.');
        });
        try {
            $accounts = $db->table('ms_plaud_account')->select(['id', 'account_email', 'plaud_username', 'plaud_name'])
                ->where('status', config('plaud.active_status'))->whereNull('deleted_at')
                ->when($accountId !== null, fn ($q) => $q->where('id', $accountId))
                ->when($username !== null, fn ($q) => $q->where('plaud_username', $username))->orderBy('id')->get();
            if (($accountId !== null || $username !== null) && $accounts->isEmpty()) {
                throw new RuntimeException('Active PLAUD account not found.');
            }
            foreach ($accounts as $account) {
                try {
                    if (trim($account->plaud_username ?? '') === '') {
                        throw new RuntimeException('PLAUD account plaud_username must be configured before synchronization.');
                    }
                    foreach ($this->cli->listFiles($account) as $file) {
                        try {
                            if ($db->getPdo() !== $pdo) {
                                throw new RuntimeException('PostgreSQL lock connection changed.');
                            }
                            $this->meeting($db, $account, $file, $force, $counts);
                        } catch (Throwable $e) {
                            $this->error($counts, $account, $file['id'], 'meeting', $e);
                            $db->table('tr_plaud_meeting')->where(['plaud_username' => $account->plaud_username, 'plaud_file_id' => $file['id']])
                                ->whereNull('deleted_at')->update(['sync_status' => 'ERROR', 'sync_error' => 'Meeting sync failed; see application log.', 'last_sync_at' => now()]);
                        }
                    }
                    $db->table('ms_plaud_account')->where('id', $account->id)
                        ->update(['last_sync_at' => now(), 'updated_at' => now()]);
                } catch (Throwable $e) {
                    $this->error($counts, $account, null, 'account', $e);
                }
            }
        } finally {
            $pdo->query('SELECT pg_advisory_unlock(72419, 51001)');
        }

        return $counts;
    }

    private function meeting($db, $account, array $file, bool $force, array &$counts): void
    {
        if (trim($account->plaud_username ?? '') === '') {
            throw new RuntimeException('PLAUD account plaud_username must be configured before synchronization.');
        }
        $key = ['plaud_username' => $account->plaud_username, 'plaud_file_id' => $file['id']];
        $this->repairTruncatedIdentity($db, $key);
        $query = $db->table('tr_plaud_meeting')->where($key);
        $existing = $query->first();
        if ($existing && $existing->deleted_at !== null) {
            return;
        }
        $data = ['last_sync_at' => now(), 'updated_at' => now(), 'plaud_name' => $account->plaud_name,
            'plaud_metadata' => json_encode($file, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)];
        foreach (['meeting_title' => 'title', 'meeting_date' => 'date', 'duration_seconds' => 'duration_seconds'] as $column => $field) {
            if ($file[$field] !== null && $file[$field] !== '') {
                $data[$column] = $file[$field];
            }
        }
        if (! $existing) {
            $data += ['created_at' => now(), 'status' => config('plaud.active_status'), 'sync_status' => 'PENDING', 'transcript_status' => 'PENDING'];
        }
        $db->table('tr_plaud_meeting')->updateOrInsert($key, $data);
        if (! $existing) {
            $counts['meetings_new']++;
        }
        $transcriptOk = $existing && $existing->transcript_status === 'SUCCESS' && trim($existing->transcript_content ?? '') !== '';
        $errors = [];
        if ($force || ! $transcriptOk) {
            try {
                $transcript = $this->cli->getTranscript($account, $file['id']);
                if ($transcript !== null && trim($transcript) !== '') {
                    $query->update(['transcript_content' => $transcript, 'transcript_format' => 'text',
                        'transcript_status' => 'SUCCESS', 'transcript_synced_at' => now()]);
                    $transcriptOk = true;
                    $counts['transcripts']++;
                } elseif (! $transcriptOk) {
                    $query->update(['transcript_status' => 'PENDING']);
                }
            } catch (Throwable $e) {
                $errors[] = 'Transcript fetch failed';
                if (! $transcriptOk) {
                    $query->update(['transcript_status' => 'ERROR']);
                }
                $this->error($counts, $account, $file['id'], 'transcript', $e);
            }
        }
        // The rendered summary command exposes no structured type, ID or action-items field.
        $summaryKey = $key + ['summary_type' => 'DEFAULT'];
        $summaryQuery = $db->table('tr_plaud_summary')->where($summaryKey);
        $summary = $summaryQuery->first();
        $summaryOk = $summary && $summary->sync_status === 'SUCCESS' && trim($summary->summary_content ?? '') !== '';
        if (! $summary || $summary->deleted_at === null) {
            $summaryData = ['plaud_name' => $account->plaud_name, 'updated_at' => now()];
            $title = $data['meeting_title'] ?? $existing->meeting_title ?? null;
            if ($title !== null && $title !== '') {
                $summaryData['meeting_title'] = $title;
            }
            if (! $summary) {
                $summaryData += ['status' => config('plaud.active_status'), 'sync_status' => 'PENDING', 'created_at' => now()];
            }
            $db->table('tr_plaud_summary')->updateOrInsert($summaryKey, $summaryData);
        }
        if ((! $summary || $summary->deleted_at === null) && ($force || ! $summaryOk)) {
            try {
                $result = $this->cli->getSummary($account, $file['id']);
                if ($result !== null && trim($result['content']) !== '') {
                    $items = $result['action_items'] ?? null;
                    $summaryQuery->update(['summary_content' => $result['content'], 'summary_format' => $result['format'],
                        'action_items' => is_array($items) ? json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
                        'sync_status' => 'SUCCESS', 'sync_error' => null, 'last_sync_at' => now(), 'updated_at' => now()]);
                    $summaryOk = true;
                    $counts['summaries']++;
                } else {
                    $pending = ['last_sync_at' => now(), 'updated_at' => now()];
                    if (! $summaryOk) {
                        $pending += ['sync_status' => 'PENDING', 'sync_error' => null];
                    }
                    $summaryQuery->update($pending);
                }
            } catch (Throwable $e) {
                $errors[] = 'Summary fetch failed';
                $summaryQuery->update(['sync_status' => $summaryOk ? 'SUCCESS' : 'ERROR',
                    'sync_error' => 'Summary fetch failed; verify isolated CLI session/network.', 'last_sync_at' => now(), 'updated_at' => now()]);
                $this->error($counts, $account, $file['id'], 'summary', $e);
            }
        }
        $state = $transcriptOk && $summaryOk && ! $errors ? 'SUCCESS'
            : (($transcriptOk || $summaryOk) ? 'PARTIAL' : ($errors ? 'ERROR' : 'PENDING'));
        $query->update(['sync_status' => $state, 'sync_error' => $errors ? implode('; ', $errors) : null,
            'last_sync_at' => now(), 'updated_at' => now()]);
    }

    private function repairTruncatedIdentity($db, array $key): void
    {
        if (strlen($key['plaud_file_id']) <= 34) {
            return;
        }
        $oldKey = array_replace($key, ['plaud_file_id' => substr($key['plaud_file_id'], 0, 34)]);
        $old = $db->table('tr_plaud_meeting')->where($oldKey)->whereNull('deleted_at')->first();
        if (! $old) {
            return;
        }
        $metadata = json_decode($old->plaud_metadata ?? '{}', true);
        if (! preg_match('/^  (\S+)  /', $metadata['raw'] ?? '', $match) || $match[1] !== $key['plaud_file_id']) {
            return;
        }
        $db->transaction(function () use ($db, $key, $oldKey) {
            if ($db->table('tr_plaud_meeting')->where($key)->exists()
                || $db->table('tr_plaud_summary')->where($key)->exists()) {
                throw new RuntimeException('Truncated PLAUD ID conflicts with an existing full ID; manual review required.');
            }
            $db->table('tr_plaud_meeting')->where($oldKey)->update(['plaud_file_id' => $key['plaud_file_id'], 'updated_at' => now()]);
            $db->table('tr_plaud_summary')->where($oldKey)->update(['plaud_file_id' => $key['plaud_file_id'], 'updated_at' => now()]);
        });
    }

    private function error(array &$counts, $account, ?string $fileId, string $stage, Throwable $exception): void
    {
        $counts['errors']++;
        Log::error('PLAUD sync failed; verify account session/configuration, CLI compatibility and database.',
            ['account_id' => $account->id, 'plaud_file_id' => $fileId, 'stage' => $stage,
                'reason' => get_class($exception) === RuntimeException::class ? $exception->getMessage() : get_class($exception)]);
    }
}
