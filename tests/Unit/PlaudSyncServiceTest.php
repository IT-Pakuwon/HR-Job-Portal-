<?php

namespace Tests\Unit;

use App\Services\PlaudCliService;
use App\Services\PlaudSyncService;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class PlaudSyncServiceTest extends TestCase
{
    private SQLiteConnection $db;

    private PlaudCliService $cli;

    private array $counts = ['meetings_new' => 0, 'transcripts' => 0, 'summaries' => 0, 'errors' => 0];

    protected function setUp(): void
    {
        parent::setUp();
        $container = new Container;
        $container->instance('config', new Repository(['plaud' => ['active_status' => 'A']]));
        Container::setInstance($container);
        Facade::setFacadeApplication($container);
        Log::swap(new NullLogger);
        $this->db = new SQLiteConnection(new \PDO('sqlite::memory:'));
        // Disposable test tables only; no application migrations or real DB access.
        $this->db->getSchemaBuilder()->create('tr_plaud_meeting', function (Blueprint $t) {
            $t->increments('id');
            foreach (['plaud_username', 'plaud_name', 'plaud_file_id', 'meeting_title', 'meeting_date', 'duration_seconds', 'transcript_content',
                'transcript_format', 'transcript_status', 'transcript_synced_at', 'sync_status', 'last_sync_at', 'sync_error',
                'plaud_metadata', 'status', 'created_at', 'updated_at', 'deleted_at'] as $column) {
                $t->text($column)->nullable();
            }
        });
        $this->db->getSchemaBuilder()->create('tr_plaud_summary', function (Blueprint $t) {
            $t->increments('id');
            foreach (['plaud_username', 'plaud_name', 'meeting_title', 'plaud_file_id', 'summary_type', 'summary_content', 'summary_format', 'action_items',
                'sync_status', 'sync_error', 'last_sync_at', 'status', 'created_at', 'updated_at', 'deleted_at'] as $column) {
                $t->text($column)->nullable();
            }
        });
        $this->cli = new class extends PlaudCliService
        {
            public ?string $transcript = 'Transcript content';

            public ?array $summary = ['content' => 'Summary content', 'format' => 'markdown', 'action_items' => ['Send proposal']];

            public int $calls = 0;

            public bool $failTranscript = false;

            public function getTranscript($account, $recordingId): ?string
            {
                $this->calls++;
                if ($this->failTranscript) {
                    throw new \RuntimeException('Test CLI failure');
                }

                return $this->transcript;
            }

            public function getSummary($account, $recordingId): ?array
            {
                $this->calls++;

                return $this->summary;
            }
        };
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        parent::tearDown();
    }

    private function sync(string $username = 'one@example.com', bool $force = false, ?string $name = 'Plaud IT'): void
    {
        $method = new \ReflectionMethod(PlaudSyncService::class, 'meeting');
        $method->invokeArgs(new PlaudSyncService($this->cli), [$this->db, (object) ['id' => 1, 'plaud_username' => $username, 'account_email' => 'oauth@plaud.ai', 'plaud_name' => $name],
            ['id' => 'same-recording', 'title' => 'Weekly', 'date' => '2026-10-29', 'duration_seconds' => 65], $force, &$this->counts]);
    }

    public function test_success_is_idempotent_and_scoped_by_account(): void
    {
        $this->sync();
        $this->sync();
        $this->assertSame(2, $this->cli->calls);
        $this->assertSame(1, $this->db->table('tr_plaud_meeting')->count());
        $this->assertSame(['Send proposal'], json_decode($this->db->table('tr_plaud_summary')->value('action_items'), true));
        $this->sync('two@example.com');
        $this->assertSame(2, $this->db->table('tr_plaud_meeting')->count());
        $this->assertSame(2, $this->db->table('tr_plaud_summary')->count());
    }

    public function test_username_name_and_summary_meeting_title_follow_new_schema(): void
    {
        $this->sync();
        $meeting = $this->db->table('tr_plaud_meeting')->first();
        $summary = $this->db->table('tr_plaud_summary')->first();
        $this->assertSame('one@example.com', $meeting->plaud_username);
        $this->assertSame($meeting->plaud_username, $summary->plaud_username);
        $this->assertSame('Plaud IT', $meeting->plaud_name);
        $this->assertSame('Plaud IT', $summary->plaud_name);
        $this->assertSame('Weekly', $summary->meeting_title);
        $this->assertSame('DEFAULT', $summary->summary_type);

        $this->sync(name: 'Updated name');
        $this->assertSame('Updated name', $this->db->table('tr_plaud_meeting')->value('plaud_name'));
        $this->assertSame('Updated name', $this->db->table('tr_plaud_summary')->value('plaud_name'));
        $this->assertSame(2, $this->cli->calls);
    }

    public function test_missing_username_is_rejected_before_writing_or_fetching_content(): void
    {
        try {
            $this->sync('');
            $this->fail('Missing username must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('plaud_username', $e->getMessage());
        }
        $this->assertSame(0, $this->cli->calls);
        $this->assertSame(0, $this->db->table('tr_plaud_meeting')->count());
        $this->assertSame(0, $this->db->table('tr_plaud_summary')->count());
    }

    public function test_partial_content_is_retried_without_refetching_success(): void
    {
        $this->cli->summary = null;
        $this->sync();
        $this->assertSame('PARTIAL', $this->db->table('tr_plaud_meeting')->value('sync_status'));
        $this->assertSame('PENDING', $this->db->table('tr_plaud_summary')->value('sync_status'));
        $this->cli->summary = ['content' => 'Ready', 'format' => 'markdown'];
        $this->sync();
        $this->assertSame(3, $this->cli->calls);
        $this->assertSame('SUCCESS', $this->db->table('tr_plaud_meeting')->value('sync_status'));
        $this->assertSame(1, $this->counts['meetings_new']);
    }

    public function test_force_empty_responses_preserve_successful_content(): void
    {
        $this->sync();
        $this->cli->transcript = null;
        $this->cli->summary = null;
        $this->sync(force: true);
        $this->assertSame('Transcript content', $this->db->table('tr_plaud_meeting')->value('transcript_content'));
        $this->assertSame('Summary content', $this->db->table('tr_plaud_summary')->value('summary_content'));
        $this->assertSame('SUCCESS', $this->db->table('tr_plaud_meeting')->value('sync_status'));
        $this->assertSame(4, $this->cli->calls);
    }

    public function test_transcript_failure_still_fetches_summary_and_retries_next_run(): void
    {
        $this->cli->failTranscript = true;
        $this->sync();
        $this->assertSame('ERROR', $this->db->table('tr_plaud_meeting')->value('transcript_status'));
        $this->assertSame('SUCCESS', $this->db->table('tr_plaud_summary')->value('sync_status'));
        $this->assertSame(1, $this->counts['errors']);
        $this->cli->failTranscript = false;
        $this->sync();
        $this->assertSame('SUCCESS', $this->db->table('tr_plaud_meeting')->value('sync_status'));
        $this->assertSame(3, $this->cli->calls);
    }

    public function test_truncated_ids_are_repaired_in_both_tables_without_duplicate_rows(): void
    {
        $id = 'of_d43bd0705353e9daed138231d5dd1f1b';
        $old = substr($id, 0, 34);
        $this->db->table('tr_plaud_meeting')->insert(['plaud_username' => 'one@example.com', 'plaud_file_id' => $old,
            'plaud_metadata' => json_encode(['raw' => '  '.$id.'  How to use Plaud']), 'sync_status' => 'ERROR']);
        $this->db->table('tr_plaud_summary')->insert(['plaud_username' => 'one@example.com', 'plaud_file_id' => $old,
            'summary_type' => 'DEFAULT', 'sync_status' => 'ERROR']);
        $method = new \ReflectionMethod(PlaudSyncService::class, 'meeting');
        $method->invokeArgs(new PlaudSyncService($this->cli), [$this->db, (object) ['id' => 1, 'plaud_username' => 'one@example.com', 'account_email' => 'oauth@plaud.ai', 'plaud_name' => 'Plaud IT'],
            ['id' => $id, 'title' => 'How to use Plaud…', 'date' => '2026-04-24', 'duration_seconds' => 226], false, &$this->counts]);
        $this->assertSame(1, $this->db->table('tr_plaud_meeting')->count());
        $this->assertSame($id, $this->db->table('tr_plaud_meeting')->value('plaud_file_id'));
        $this->assertSame($id, $this->db->table('tr_plaud_summary')->value('plaud_file_id'));
        $this->assertSame('SUCCESS', $this->db->table('tr_plaud_meeting')->value('sync_status'));
        $this->assertStringContainsString('…', $this->db->table('tr_plaud_meeting')->value('plaud_metadata'));
        $this->assertSame(0, $this->counts['meetings_new']);
    }
}
