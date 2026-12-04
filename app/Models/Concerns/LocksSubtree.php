<?php

namespace App\Models\Concerns;

// Private ("locked") Tasks, shared by Project Tasks and Team Tasks. A lock
// covers the task's whole subtree, but being assigned always gets you into your
// own task. The using model supplies effectiveAssigneeMap($taskIds): task_id =>
// lowercase usernames who count as assigned.
trait LocksSubtree
{
    // Only PROADMINACCESS gets through a lock regardless of assignment — the
    // recovery path if a locked task ends up with nobody left assigned to it.
    // (The plain admin role does not.)
    public static function bypassesLock($user): bool
    {
        return $user && ($user->hasRole('PROADMINACCESS') || $user->hasRole('CAPTACCESS'));
    }

    // $user can open this task unless there is a lock on it or above it with no
    // assignment of theirs at or below that lock (on the path down to this
    // task). So a Subtask's assignee can open and update it, and everything
    // under it, even when it or a parent is locked. Says nothing about
    // Project / Team membership — that's isAccessibleBy() on MsProject / MsTeam.
    public function isAccessibleBy($user): bool
    {
        return $this->usersWhoCanOpen(collect([$user]))->isNotEmpty();
    }

    // The subset of $users who get past this task's locks (all of them when
    // nothing on the path is locked).
    public function usersWhoCanOpen($users)
    {
        $path = $this->pathToRoot();

        if (!$path->contains(fn ($node) => $node->is_locked)) {
            return $users;
        }

        $assigned = self::effectiveAssigneeMap($path->pluck('task_id'));

        return $users->filter(function ($user) use ($path, $assigned) {
            if (self::bypassesLock($user)) {
                return true;
            }

            $username = strtolower(trim((string) $user?->username));

            // From this task upwards: an assignment met first opens it, a
            // lock met first shuts it.
            foreach ($path as $node) {
                if ($assigned->get($node->task_id)->contains($username)) {
                    return true;
                }
                if ($node->is_locked) {
                    return false;
                }
            }

            return true;
        });
    }

    // This task and its parents, nearest first.
    private function pathToRoot()
    {
        $path = collect();

        for ($node = $this; $node && !$path->has($node->task_id);) {
            $path->put($node->task_id, $node);
            $node = $node->parent_task_id
                ? self::where('task_id', $node->parent_task_id)->first()
                : null;
        }

        return $path->values();
    }

    // Bulk isAccessibleBy() over one board's tasks: task_id => bool.
    // Parents outside $tasks are treated as open, same as the board.
    public static function accessMap($tasks, $user): array
    {
        $byId = collect($tasks)->keyBy('task_id');
        // Nothing locked (or an admin): no assignee lookups needed.
        $open = self::bypassesLock($user) || !$byId->contains(fn ($t) => $t->is_locked);
        $me = strtolower(trim((string) $user?->username));
        $effective = $open ? collect() : self::effectiveAssigneeMap($byId->keys());
        $canOpen = [];

        $resolve = function ($taskId) use (&$resolve, &$canOpen, $byId, $effective, $me, $open) {
            if (array_key_exists($taskId, $canOpen)) {
                return $canOpen[$taskId];
            }
            $canOpen[$taskId] = true; // cycle guard
            $t = $byId->get($taskId);

            if ($open || $effective->get($taskId)->contains($me)) {
                $ok = true;
            } elseif ($t->is_locked) {
                $ok = false;
            } else {
                $ok = !($t->parent_task_id && $byId->has($t->parent_task_id)) || $resolve($t->parent_task_id);
            }

            return $canOpen[$taskId] = $ok;
        };

        return $byId->keys()->mapWithKeys(fn ($id) => [$id => $resolve($id)])->all();
    }
}
