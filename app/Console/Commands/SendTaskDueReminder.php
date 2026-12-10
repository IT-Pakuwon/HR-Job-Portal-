<?php

namespace App\Console\Commands;

use App\Models\TrProjectMessage;
use App\Models\TrProjectTask;
use App\Models\TrTeamTask;
use Illuminate\Console\Command;

// H-7 / H-3 reminder before a Team or Project task's end date. It writes one
// system notice into the task's chat (message_type S_DUE7 / S_DUE3); the bell
// and the push feed pick it up like any other task message, for the task's
// creator, assignees and Project owner / Team Captain.
class SendTaskDueReminder extends Command
{
    protected $signature = 'pm:task-due-reminder';
    protected $description = 'Post H-7 and H-3 reminders for Team / Project tasks that are about to reach their end date';

    private const OFFSETS = [7 => 'S_DUE7', 3 => 'S_DUE3'];

    // Status columns that mean the work is finished, so nothing is due any more.
    private const FINISHED_STATUS_IDS = ['DONE', 'CLOSED'];

    public function handle(): int
    {
        $created = 0;

        foreach ([['TSK', TrProjectTask::class], ['TTK', TrTeamTask::class]] as [$doctype, $model]) {
            foreach (self::OFFSETS as $days => $type) {
                $date = now()->addDays($days)->toDateString();

                $tasks = $model::query()
                    ->where('status', 'A')
                    ->whereNull('deleted_at')
                    ->whereDate('end_date', $date)
                    ->where(fn ($q) => $q->whereNull('progress_percent')->orWhere('progress_percent', '<', 100))
                    ->whereNotIn('status_id', self::FINISHED_STATUS_IDS)
                    ->get();

                foreach ($tasks as $task) {
                    $message = sprintf(
                        'Task "%s" ends on %s (H-%d).',
                        $task->task_name,
                        $task->end_date->format('d M Y'),
                        $days
                    );

                    // One notice per task, offset and end date: re-running the command
                    // is harmless, and a moved end date earns a fresh reminder.
                    $exists = TrProjectMessage::where('doctype', $doctype)
                        ->where('refnbr', $task->task_id)
                        ->where('message_type', $type)
                        ->where('message', $message)
                        ->exists();
                    if ($exists) {
                        continue;
                    }

                    TrProjectMessage::create([
                        'refnbr'       => $task->task_id,
                        'doctype'      => $doctype,
                        'message_date' => now(),
                        'message_type' => $type,
                        'username'     => 'system',
                        'name'         => 'System',
                        'message'      => $message,
                        'status'       => 'A',
                        'created_by'   => 'system',
                    ]);
                    $created++;
                }
            }
        }

        $this->info("Task due reminders created: {$created}");

        return self::SUCCESS;
    }
}
