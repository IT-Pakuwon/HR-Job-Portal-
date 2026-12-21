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
    <div x-show="fullscreen || kind === 'subtask'" class="mb-1 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-indigo-500 dark:text-indigo-300">
        <i class="fas fa-list-check text-[0.625rem]"></i> <span id="subtaskTabHeading">Sub Tasks</span>
    </div>

    <div class="mb-4 flex items-center justify-between">
        <p id="taskListSummary" class="text-sm text-gray-500 dark:text-gray-400">0 of 0 subtasks completed</p>
        <div class="flex items-center gap-2">
            {{-- Sort of the subtask list (a Task's own subtasks only); "Manual" = drag rows to reorder.
                 A sort icon opens a small menu; the hidden #subtaskSort stays the single source of the chosen value. --}}
            <div id="subtaskSortWrap" class="relative" style="display:none"
                x-data="{ open: false, cur: localStorage.getItem('pm_subtask_sort') || 'manual',
                    opts: [
                        { g: 'Order', v: 'manual', l: 'Manual (drag to reorder)', i: 'fa-grip-vertical' },
                        { v: 'newest', l: 'Newest first', i: 'fa-arrow-down-wide-short' },
                        { v: 'oldest', l: 'Oldest first', i: 'fa-arrow-up-wide-short' },
                        { g: 'Date', v: 'due_asc', l: 'Due date: soonest', i: 'fa-calendar-day' },
                        { v: 'due_desc', l: 'Due date: latest', i: 'fa-calendar-day' },
                        { v: 'start_asc', l: 'Start date: earliest', i: 'fa-calendar-plus' },
                        { g: 'Name', v: 'name_asc', l: 'Name A → Z', i: 'fa-arrow-down-a-z' },
                        { v: 'name_desc', l: 'Name Z → A', i: 'fa-arrow-up-z-a' },
                        { g: 'Progress', v: 'progress_asc', l: 'Progress: low → high', i: 'fa-chart-simple' },
                        { v: 'progress_desc', l: 'Progress: high → low', i: 'fa-chart-simple' },
                    ],
                    pick(v) { const s = document.getElementById('subtaskSort'); s.value = v; this.cur = v; this.open = false; renderTaskTab(); } }"
                @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" @click="cur = localStorage.getItem('pm_subtask_sort') || cur; open = !open" title="Sort subtasks"
                    class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border bg-white text-sm shadow-sm transition hover:bg-gray-50 dark:bg-white/[0.04] dark:hover:bg-white/[0.08]"
                    :class="open || cur !== 'manual' ? 'border-indigo-300 text-indigo-600 dark:border-indigo-500/40 dark:text-indigo-300' : 'border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-300'">
                    <i class="fas fa-sort"></i>
                    <span x-show="cur !== 'manual'" class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-indigo-500 ring-2 ring-white dark:ring-[#0f172a]"></span>
                </button>
                <div x-show="open" x-cloak x-transition.opacity.duration.100ms
                    class="absolute right-0 z-30 mt-1.5 w-60 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
                    <template x-for="o in opts" :key="o.v">
                        <div>
                            <p x-show="o.g" class="px-2.5 pb-1 pt-2 text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400" x-text="o.g"></p>
                            <button type="button" @click="pick(o.v)"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left text-sm transition"
                                :class="cur === o.v ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.04]'">
                                <i class="fas w-4 text-center text-xs" :class="[o.i, cur === o.v ? '' : 'text-gray-400']"></i>
                                <span class="flex-1" x-text="o.l"></span>
                                <i x-show="cur === o.v" class="fas fa-check text-xs"></i>
                            </button>
                        </div>
                    </template>
                </div>
                <select id="subtaskSort" class="hidden" tabindex="-1" aria-hidden="true">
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
            </div>
            <button id="addSubtaskBtn" @click="openNewTask()" class="inline-flex h-9 items-center gap-1.5 justify-center rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">
                <i class="fas fa-plus text-xs"></i> Add subtask
            </button>
        </div>
    </div>
    <div id="taskListPanel" class="space-y-2"></div>
    <div id="taskKanbanPanel" class="hidden overflow-x-auto"></div>
    <div id="taskGanttPanel" class="hidden"></div>
</div>
