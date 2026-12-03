<?php

namespace Tests\Unit;

use App\Services\PlaudCliService;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PlaudCliServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $container = new Container;
        $container->instance('config', new Repository(['plaud' => ['sessions' => [], 'binary' => 'plaud']]));
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        parent::tearDown();
    }

    private function page(int $page, int $count): string
    {
        $lines = ["Files on this page: $count", '', '  ID                                  NAME                                  DATE          DURATION'];
        for ($i = 0; $i < $count; $i++) {
            $lines[] = '  '.str_pad(sprintf('%032d', ($page - 1) * 100 + $i), 34).'  '
                .str_pad('Weekly review', 36).'  '.str_pad('2026-10-29', 12).'  1m05s';
        }

        return implode("\n", [...$lines, '', "Page $page"]);
    }

    public function test_actual_table_widths_and_duration_are_parsed(): void
    {
        $files = (new PlaudCliService)->parseFiles($this->page(1, 1), 1);
        $this->assertSame('Weekly review', $files[0]['title']);
        $this->assertSame('2026-10-29', $files[0]['date']);
        $this->assertSame(65, $files[0]['duration_seconds']);
    }

    public function test_malformed_or_incomplete_tables_fail_closed(): void
    {
        $this->expectException(RuntimeException::class);
        (new PlaudCliService)->parseFiles(str_replace('Files on this page: 1', 'Files on this page: 2', $this->page(1, 1)), 1);
    }

    public function test_real_35_character_id_is_preserved_and_columns_do_not_shift(): void
    {
        $id = 'of_d43bd0705353e9daed138231d5dd1f1b';
        $line = '  '.$id.'  '.str_pad('How to use Plaud', 36).'  '.str_pad('2026-04-24', 12).'  3m46s';
        $file = (new PlaudCliService)->parseFiles("Files on this page: 1\n\n$line\n\nPage 1", 1)[0];
        $this->assertSame($id, $file['id']);
        $this->assertSame('How to use Plaud', $file['title']);
        $this->assertSame('2026-04-24', $file['date']);
        $this->assertSame(226, $file['duration_seconds']);
    }

    public function test_recording_without_title_keeps_date_and_duration_columns(): void
    {
        $id = 'of_d43bd0705353e9daed138231d5dd1f1b';
        $line = '  '.$id.'  '.str_repeat(' ', 36).'  '.str_pad('2026-04-24', 12).'  3m46s';
        $file = (new PlaudCliService)->parseFiles("Files on this page: 1\n\n$line\n\nPage 1", 1)[0];
        $this->assertSame('', $file['title']);
        $this->assertSame('2026-04-24', $file['date']);
        $this->assertSame(226, $file['duration_seconds']);
    }

    public function test_all_pages_are_requested_until_short_page(): void
    {
        $cli = $this->fake([$this->page(1, 100), $this->page(2, 1)]);
        $this->assertCount(101, iterator_to_array($cli->listFiles((object) ['id' => 1])));
        $this->assertSame(['files', '--page', '2', '--page-size', '100'], $cli->calls[1]);
    }

    public function test_repeated_pages_are_rejected(): void
    {
        $cli = $this->fake([$this->page(1, 100), str_replace('Page 1', 'Page 2', $this->page(1, 100))]);
        $this->expectException(RuntimeException::class);
        iterator_to_array($cli->listFiles((object) ['id' => 1]));
    }

    public function test_unavailable_content_is_pending_instead_of_saved_as_content(): void
    {
        $cli = $this->fake(['No "transaction" transcript for this recording. Available: (none).', 'Summary not available for this recording.']);
        $this->assertNull($cli->getTranscript((object) [], 'id'));
        $this->assertNull($cli->getSummary((object) [], 'id'));
    }

    public function test_rendered_content_excludes_cli_heading_and_does_not_invent_action_items(): void
    {
        $cli = $this->fake(["Transcript: Weekly\n\n[00:01] Speaker: hello", "Summary: Weekly\n\n## Decisions\nApproved"]);
        $this->assertSame('[00:01] Speaker: hello', $cli->getTranscript((object) [], 'id'));
        $summary = $cli->getSummary((object) [], 'id');
        $this->assertSame("## Decisions\nApproved", $summary['content']);
        $this->assertNull($summary['action_items']);
    }

    public function test_unverified_session_never_starts_cli(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('session isolation is unverified');
        (new PlaudCliService)->getTranscript((object) ['id' => 1], 'id');
    }

    public function test_session_is_selected_by_username_and_numeric_id_is_not_a_fallback(): void
    {
        $home = sys_get_temp_dir().'/plaud-test-'.bin2hex(random_bytes(8));
        mkdir($home.'/.plaud', 0700, true);
        file_put_contents($home.'/.plaud/tokens.json', '{}');
        $entry = $home.'/index.js';
        file_put_contents($entry, 'appVersion: "0.3.15"; join2(homedir2(), ".plaud")');
        $username = 'plaudjkt1@pakuwon.com';
        config(['plaud.entrypoint' => $entry, 'plaud.source_sha256' => hash_file('sha256', $entry),
            'plaud.node' => 'node', 'plaud.sessions' => [$username => ['home' => $home]]]);
        $cli = new class extends PlaudCliService
        {
            public array $homes = [];

            protected function execute(array $command, array $env): string
            {
                $this->homes[] = $env['USERPROFILE'];

                return match ($command[1] === '-e' ? '-e' : $command[2]) {
                    '-e' => realpath($env['USERPROFILE']),
                    'me' => "User Info:\n  email: oauth@plaud.ai",
                    default => "Transcript: Test\n\nContent",
                };
            }
        };
        $account = (object) ['id' => 99, 'plaud_username' => $username, 'account_email' => 'oauth@plaud.ai'];
        try {
            $this->assertSame('Content', $cli->getTranscript($account, 'recording'));
            $this->assertSame([realpath($home), realpath($home), realpath($home)], $cli->homes);
            config(['plaud.sessions' => ['99' => ['home' => $home]]]);
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('session isolation is unverified');
            $cli->getTranscript($account, 'recording');
        } finally {
            unlink($entry);
            unlink($home.'/.plaud/tokens.json');
            rmdir($home.'/.plaud');
            rmdir($home);
        }
    }

    private function fake(array $outputs): PlaudCliService
    {
        return new class($outputs) extends PlaudCliService
        {
            public array $calls = [];

            public function __construct(private array $outputs) {}

            protected function run($account, array $arguments): string
            {
                $this->calls[] = $arguments;

                return array_shift($this->outputs);
            }
        };
    }
}
