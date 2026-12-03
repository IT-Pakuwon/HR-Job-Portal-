<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class PlaudCliService
{
    public function listFiles($account): \Generator
    {
        $seen = [];
        for ($page = 1; $page <= 1000; $page++) {
            $output = $this->run($account, ['files', '--page', (string) $page, '--page-size', '100']);
            $files = $this->parseFiles($output, $page);
            foreach ($files as $file) {
                if (isset($seen[$file['id']])) {
                    throw new RuntimeException('PLAUD pagination returned a repeated recording; retry next run.');
                }
                $seen[$file['id']] = true;
                yield $file;
            }
            if (count($files) < 100) {
                return;
            }
        }
        throw new RuntimeException('PLAUD CLI page limit reached; listing is incomplete.');
    }

    public function getTranscript($account, $recordingId): ?string
    {
        $output = $this->run($account, ['transcript', $recordingId]);
        if (preg_match('/^No "transaction" transcript for this recording\.|^The "transaction" transcript is not available for this recording\./', $output)) {
            return null;
        }

        return $this->body($output, 'Transcript');
    }

    public function getSummary($account, $recordingId): ?array
    {
        $output = $this->run($account, ['summary', $recordingId]);
        if (preg_match('/^Summary not available for this recording\.|^No "auto_sum_note" note for this recording\./', $output)) {
            return null;
        }
        $body = $this->body($output, 'Summary');
        if ($body === null || str_starts_with($body, '(this note has no content yet')) {
            return null;
        }

        // Default CLI renders Markdown, not structured action items or note IDs.
        return ['type' => 'auto_sum_note', 'content' => $body, 'format' => 'markdown', 'action_items' => null];
    }

    public function parseFiles(string $output, int $page): array
    {
        if (! preg_match('/^Files on this page: (\d+)$/m', $output, $count)
            || ! preg_match('/^Page '.$page.'$/m', $output)) {
            throw new RuntimeException('Unrecognized PLAUD files output (expected CLI 0.3.15).');
        }
        $files = [];
        foreach (explode("\n", $output) as $line) {
            // padEnd(34) is a minimum width: real IDs such as of_<32 hex>
            // have 35 characters and must never be sliced to the header width.
            if (! preg_match('/^  ([a-zA-Z0-9_-]{16,})(?=  )/u', $line, $row)) {
                continue;
            }
            $id = $row[1];
            // Widths are JavaScript UTF-16 code units, not UTF-8 bytes.
            $tail = substr($line, 2 + max(34, strlen($id)) + 2);
            $utf16 = mb_convert_encoding($tail, 'UTF-16LE', 'UTF-8');
            $slice = fn ($start, $length) => trim(mb_convert_encoding(substr($utf16, $start * 2, $length * 2), 'UTF-8', 'UTF-16LE'));
            $date = $slice(38, 12);
            $duration = $slice(52, 30);
            if ($date !== '-' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                throw new RuntimeException('Unrecognized PLAUD recording date column.');
            }
            $seconds = null;
            if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/D', $duration, $m) && $duration !== '') {
                $seconds = (int) ($m[1] ?? 0) * 3600 + (int) ($m[2] ?? 0) * 60 + (int) ($m[3] ?? 0);
            }
            $files[] = ['id' => $id, 'title' => $slice(0, 36), 'date' => $date === '-' ? null : $date,
                'duration_seconds' => $seconds, 'raw' => $line];
        }
        if (count($files) !== (int) $count[1]) {
            throw new RuntimeException('PLAUD files rows did not match advertised count; refusing partial parsing.');
        }

        return $files;
    }

    protected function run($account, array $arguments): string
    {
        $username = $account->plaud_username ?? '';
        $session = $username !== '' ? (config('plaud.sessions')[$username] ?? null) : null;
        $home = is_array($session) ? realpath($session['home'] ?? '') : false;
        $entry = realpath(config('plaud.entrypoint') ?: config('plaud.binary'));
        $hash = strtolower(config('plaud.source_sha256') ?? '');
        if (! $home || ! $entry || ! $hash || ! hash_equals($hash, hash_file('sha256', $entry))) {
            throw new RuntimeException('PLAUD session isolation is unverified: configure account home and pinned CLI entrypoint/hash.');
        }
        foreach (config('plaud.sessions') as $otherUsername => $other) {
            if ((string) $otherUsername !== $username && realpath($other['home'] ?? '') === $home) {
                throw new RuntimeException('PLAUD accounts must not share a session home.');
            }
        }
        $source = file_get_contents($entry);
        if (! str_contains($source, 'appVersion: "0.3.15"') || ! str_contains($source, 'join2(homedir2(), ".plaud")')) {
            throw new RuntimeException('Unsupported PLAUD CLI build; reverify parser and session storage before upgrading.');
        }
        $env = ['HOME' => $home, 'USERPROFILE' => $home, 'NO_COLOR' => '1', 'FORCE_COLOR' => '0', 'PLAUD_NO_UPDATE_NOTIFIER' => '1'];
        $probe = $this->execute([config('plaud.node'), '-e', 'process.stdout.write(require("os").homedir())'], $env);
        if (realpath($probe) !== $home || ! is_file($home.'/.plaud/tokens.json')) {
            throw new RuntimeException('PLAUD isolated Node home or existing OAuth session could not be verified.');
        }
        $command = [config('plaud.node'), $entry];
        $identity = $this->execute([...$command, 'me'], $env);
        if (! preg_match('/^\s*(?:email|user_email):\s*(\S+)\s*$/mi', $identity, $match)
            || strcasecmp($match[1], $account->account_email) !== 0) {
            throw new RuntimeException('PLAUD OAuth account email mismatch or unverifiable identity.');
        }

        return $this->execute([...$command, ...$arguments], $env);
    }

    protected function execute(array $command, array $env): string
    {
        $process = new Process($command, base_path(), $env, null, config('plaud.timeout'));
        $process->run();
        if (! $process->isSuccessful()) {
            // Never persist stdout/stderr: they may contain tokens or meeting content.
            $details = $process->getErrorOutput();
            $code = preg_match('/\[([A-Z_]+)\]/', $details, $match) ? $match[1] : 'UNKNOWN';
            $status = preg_match('/(?:API error:|HTTP|Token refresh failed:)\s*(\d{3})\b/i', $details, $match) ? '; HTTP '.$match[1] : '';
            $operation = basename((string) ($command[1] ?? 'cli'));
            if (isset($command[2]) && in_array($command[2], ['me', 'files', 'transcript', 'summary'], true)) {
                $operation = $command[2];
            }
            throw new RuntimeException('PLAUD CLI '.$operation.' failed (exit '.$process->getExitCode().'; '.$code.$status.'); check isolated session authentication/network.');
        }

        return trim(preg_replace('/\x1b\[[0-9;]*m/', '', str_replace("\r\n", "\n", $process->getOutput())));
    }

    private function body(string $output, string $label): ?string
    {
        if ($output === '') {
            return null;
        }
        if (! preg_match('/^'.$label.':[^\n]*\n\s*\n([\s\S]*)$/', $output, $match)) {
            throw new RuntimeException('Unrecognized PLAUD '.strtolower($label).' output.');
        }

        return trim($match[1]) ?: null;
    }
}
