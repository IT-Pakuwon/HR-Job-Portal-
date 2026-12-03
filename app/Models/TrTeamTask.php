<?php

namespace App\Models;

use App\Models\Concerns\LocksSubtree;
use Illuminate\Database\Eloquent\Model;

class TrTeamTask extends Model
{
    use LocksSubtree;

    protected $connection = 'pgsql5';
    protected $table = 'tr_team_task';

    protected $fillable = [
        'task_id',
        'team_id',
        'parent_task_id',
        'task_name',
        'task_description',
        'start_date',
        'end_date',
        'status_id',
        'progress_percent',
        'status',
        'is_locked',
        'locked_by',
        'locked_at',
        'cover_attachment_id',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
        'deleted_by',
        'deleted_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];

    public function team()
    {
        return $this->belongsTo(MsTeam::class, 'team_id', 'team_id');
    }

    // Self-referencing, unlimited depth — same shape as TrProjectTask.
    public function children()
    {
        return $this->hasMany(self::class, 'parent_task_id', 'task_id')
            ->where('status', 'A');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_task_id', 'task_id');
    }

    // status_id is only unique combined with team_id — same reasoning as
    // TrProjectTask::taskStatus().
    public function taskStatus()
    {
        return MsTeamTaskStatus::where('team_id', $this->team_id)
            ->where('status_id', $this->status_id)
            ->first();
    }

    public function assignees()
    {
        return $this->hasMany(TrTeamTaskAssignee::class, 'task_id', 'task_id')
            ->where('status', 'A');
    }

    // task_id => lowercase usernames who count as assigned. A Team Task is
    // assigned to people only (no PIC Teams). A caller that already loaded the
    // assignee rows (grouped by task_id) can pass them in.
    public static function effectiveAssigneeMap($taskIds, $direct = null)
    {
        $taskIds = collect($taskIds)->values();

        $direct ??= $taskIds->isEmpty() ? collect() : TrTeamTaskAssignee::whereIn('task_id', $taskIds)->where('status', 'A')
            ->get(['task_id', 'username'])->groupBy('task_id');

        return $taskIds->mapWithKeys(fn ($id) => [$id => ($direct->get($id) ?? collect())
            ->pluck('username')
            ->map(fn ($u) => strtolower(trim($u)))
            ->filter()->unique()->values()]);
    }
}
