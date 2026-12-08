{{-- Shared Detail Modal — Sub Task tab (internally still `tab === 'tasks'`).
     For a Project (kind === 'project'): a flat checklist of its own
     top-level Tasks. For a Task/Team-Task or one of its own Subtasks (kind
     'task'/'subtask'): that entity's own immediate children, drillable to
     any depth (see the .subtask-row click handler in projects.blade.php).
     Either way: "X of Y completed" +
     Add subtask, checkbox rows below — see renderTaskTab()/openNewTask() in
     pmProjectShow(). #taskKanbanPanel/#taskGanttPanel stay in the DOM
     (hidden) since renderKanban()/renderGantt() in pmProjectShow() still
     target them if a board/timeline view is ever wired back in (Project
     mode only). In full screen, and for kind 'subtask', it shows alongside
     the other panels — see shows() in projects.blade.php. --}}
<div x-show="shows('tasks')">
    {{-- Viewing a Subtask: its children are Checklist items (name + checkbox
         only) — renderTaskTab() relabels this heading and swaps the "Add
         subtask" button for an inline add box. Task → Subtask → Checklist is
         the deepest the tree goes. --}}
    <div x-show="fullscreen || kind === 'subtask'" class="mb-4flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-indigo-500 dark:text-indigo-300">
        <i class="fas fa-list-check text-[0.625rem]"></i> <span id="subtaskTabHeading">Sub Tasks</span>
    </div>

    <div class="mb-4 flex items-center justify-between">
        <p id="taskListSummary" class="text-sm text-gray-500 dark:text-gray-400">0 of 0 subtasks completed</p>
        <div class="flex items-center gap-2">
            {{-- Sort of the subtask list (a Task's own subtasks only); "Manual" = drag rows to reorder. --}}
            <select id="subtaskSort" @change="renderTaskTab()" title="Sort subtasks" style="display:none"
                class="h-9 rounded-lg border border-gray-200 bg-white py-0 pl-3 pr-8 text-sm text-gray-600 focus:border-indigo-400 focus:outline-none focus:ring-0 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-300">
                <option value="manual">Manual (drag to reorder)</option>
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
                <option value="due_asc">Due date: soonest</option>
                <option value="due_desc">Due date: latest</option>
                <option value="start_asc">Start date: earliest</option>
                <option value="name_asc">Name A → Z</option>
                <option value="name_desc">Name Z → A</option>
                <option value="progress_asc">Progress: low → high</option>
                <option value="progress_desc">Progress: high → low</option>
            </select>
            <button id="addSubtaskBtn" @click="openNewTask()" class="inline-flex h-9 items-center gap-1.5 justify-center rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                <i class="fas fa-plus text-xs"></i> Add subtask
            </button>
        </div>
    </div>
    <div id="taskListPanel" class="space-y-2"></div>
    <div id="taskKanbanPanel" class="hidden overflow-x-auto"></div>
    <div id="taskGanttPanel" class="hidden"></div>
</div>
