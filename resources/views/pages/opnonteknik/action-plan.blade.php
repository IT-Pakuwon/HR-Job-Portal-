<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntAp({{ Illuminate\Support\Js::from([
        'companies' => $companies, 'departments' => $departments, 'editDepartments' => $editDepartments, 'today' => $today, 'year' => $year, 'maxDepth' => $maxDepth,
        'urlData' => route('opnonteknik.ap.data'), 'urlStore' => route('opnonteknik.ap.store'), 'urlPdf' => route('opnonteknik.ap.pdf'), 'urlPics' => route('opnonteknik.ap.pics'), 'urlDate' => url('operation-non-teknik/action-plan/date'), 'urlItem' => url('operation-non-teknik/action-plan/item'),
    ]) }})" x-init="init()">

        {{-- Status cards (same card as the other lists): they also pick what is shown below --}}
        <div class="mb-3 grid auto-rows-fr grid-cols-2 gap-3" :class="counts.unscheduled > 0 ? 'lg:grid-cols-5' : 'lg:grid-cols-4'">
            <x-status-card key="plan" label="Plan" icon="📅" tone="all" active="tab" click="setTab" />
            <x-status-card key="outstanding" label="Outstanding" icon="⚠️" tone="red" active="tab" click="setTab" />
            <x-status-card key="upcoming" label="Upcoming" icon="⏳" tone="cyan" active="tab" click="setTab" />
            <x-status-card key="done" label="Done" icon="✅" tone="green" active="tab" click="setTab" />
            <div x-show="counts.unscheduled > 0" class="contents"><x-status-card key="unscheduled" label="Not scheduled" icon="📝" tone="yellow" active="tab" click="setTab" /></div>
        </div>
        <p x-show="!companies.length || !departments.length" class="mb-3 rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500">No company or department is assigned to your account.</p>

        {{-- One card: header with filters, then the plan or the list --}}
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-col gap-3 rounded-t-xl border-b border-gray-100 px-5 py-3.5 dark:border-white/[0.06] xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-solid fa-list-check"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100">Action Plan <span x-text="year"></span><span class="ml-1 font-medium text-gray-400" x-show="deptName" x-text="'· ' + deptName"></span></h2>
                        <div class="mt-1 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <span class="relative block h-1.5 w-32 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10"><span class="absolute inset-y-0 left-0 rounded-full bg-green-500 transition-all" :style="'width:' + progress + '%'"></span></span>
                            <span><b class="font-semibold text-gray-700 dark:text-gray-200"><span x-text="progress"></span>%</b> · <span x-text="counts.done"></span> of <span x-text="counts.total"></span> activities done</span>
                            <span x-show="loading" class="text-gray-400">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 max-sm:flex-col max-sm:items-stretch max-sm:*:w-full!">
                    <div x-show="tab === 'plan'" class="inline-flex h-10 overflow-hidden rounded-lg border border-gray-200 bg-slate-50 text-[0.8125rem] font-medium dark:border-white/10 dark:bg-white/[0.04]">
                        <button type="button" @click="view = 'calendar'" class="px-3 transition" :class="view === 'calendar' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-white'"><i class="fa-regular fa-calendar mr-1.5 text-xs"></i>Calendar</button>
                        <button type="button" @click="view = 'grid'" class="px-3 transition" :class="view === 'grid' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-white'"><i class="fa-solid fa-table-cells mr-1.5 text-xs"></i>Grid</button>
                    </div>
                    <select x-model="cpny" @change="load()" x-show="companies.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Company">
                        <template x-for="c in companies" :key="c.cpny_id"><option :value="c.cpny_id" x-text="c.cpny_id + ' - ' + c.cpny_name"></option></template>
                    </select>
                    <select x-model="dept" @change="load()" x-show="departments.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Department">
                        <template x-for="d in departments" :key="d.id"><option :value="d.id" x-text="d.name"></option></template>
                    </select>
                    <select x-model.number="year" @change="load()" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Plan year">
                        <template x-for="y in yearOptions" :key="y"><option :value="y" :selected="y === year" x-text="y"></option></template>
                    </select>
                    <a :href="exportUrl" x-show="cpny && dept" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 transition hover:border-blue-300 hover:text-blue-700" title="Download the plan as Excel"><i class="fa-solid fa-file-export mr-1.5 text-xs"></i>Export</a>
                    <a :href="importUrl" x-show="canEdit" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 transition hover:border-blue-300 hover:text-blue-700" title="Import a plan from Excel"><i class="fa-solid fa-file-import mr-1.5 text-xs"></i>Import</a>
                    <a :href="pdfUrl" target="_blank" rel="noopener" x-show="cpny && dept" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 transition hover:border-sky-300 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Print the yearly plan as PDF"><i class="fa-solid fa-file-pdf mr-1.5 text-xs"></i>PDF</a>
                    <button type="button" x-show="canEdit" @click="openAdd(null)" :disabled="!cpny || !dept"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-60">
                        <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Target
                    </button>
                </div>
            </div>

        {{-- Plan: tree on the left, weeks of the year on the right --}}
        <div x-show="tab === 'plan'" class="overflow-x-auto rounded-b-xl">
            {{-- Calendar: the whole year as 12 months; a month opens big with the activity names --}}
            <div x-show="view === 'calendar'" class="p-4">
                {{-- nothing planned yet --}}
                <div x-show="!items.length && !loading" class="flex flex-col items-center py-16 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400"><i class="fa-regular fa-calendar-plus"></i></span>
                    <p class="mt-3 text-base font-semibold text-gray-800 dark:text-gray-100">No plan for <span x-text="year"></span> yet</p>
                    <p class="mt-1 max-w-md text-sm text-gray-500">Start with a target, then add its activities with a date. They show up here on the calendar, month by month.</p>
                    <button type="button" x-show="canEdit" @click="openAdd(null)" class="mt-4 inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500"><i class="fa-solid fa-plus mr-2 text-xs"></i>Add Target</button>
                    <p x-show="!canEdit" class="mt-4 text-xs text-gray-400">You can only view this department's plan.</p>
                </div>

                <div x-show="items.length" class="grid items-start gap-4 lg:grid-cols-[minmax(300px,360px)_minmax(0,1fr)]">
                    {{-- Targets and activities beside the calendar: progress per item, click one to see only its dates --}}
                    <aside class="rounded-lg border border-gray-200 dark:border-white/10">
                        <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 dark:border-white/10 dark:bg-white/[0.04]">
                            <span>Target / Activity</span>
                            <button type="button" x-show="focus" @click="setFocus(null)" class="font-medium text-blue-600 hover:underline">Show all</button>
                        </div>
                        <ul class="max-h-[75vh] divide-y divide-gray-100 overflow-y-auto dark:divide-white/5">
                            <template x-for="r in rows" :key="r.id">
                                <li class="flex items-start gap-1 py-2 pr-2 text-sm" :class="focus === r.id ? 'bg-blue-50 dark:bg-blue-500/10' : (r.hasKids ? 'bg-slate-50/60' : '')" :style="'padding-left:' + (6 + (r.depth - 1) * 16) + 'px'">
                                    <button type="button" x-show="r.hasKids" @click="toggle(r.id)" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-100"><i class="fa-solid text-[0.625rem]" :class="collapsed[r.id] ? 'fa-chevron-right' : 'fa-chevron-down'"></i></button>
                                    <span x-show="!r.hasKids" class="inline-block w-5 shrink-0"></span>
                                    <button type="button" @click="setFocus(r.id)" class="min-w-0 grow text-left" :title="'Show only the dates of ' + r.item.name">
                                        <span :class="r.hasKids ? 'font-semibold text-gray-800 dark:text-gray-100' : 'text-gray-700 dark:text-gray-300'"><span class="mr-1 text-gray-400" x-text="r.num"></span><span x-text="r.item.name"></span></span>
                                        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-gray-500">
                                            <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="pct(r) + '%'"></b>
                                            <span x-text="'(' + r.sum.done + '/' + r.sum.total + ')'"></span>
                                            <span x-show="!r.hasKids" class="rounded px-1.5 py-px text-[0.6875rem] font-medium" :class="stateCls(r.item.state)" x-text="leafInfo(r.item)"></span>
                                            <span x-show="r.hasKids && r.sum.late" class="font-medium text-red-600" x-text="r.sum.late + ' late'"></span>
                                        </span>
                                    </button>
                                    <button type="button" @click="openItem(r.item)" class="mt-0.5 shrink-0 rounded px-1.5 text-gray-400 hover:text-blue-600" title="Details"><i class="fa-solid fa-ellipsis"></i></button>
                                </li>
                            </template>
                        </ul>
                    </aside>

                    <div class="min-w-0">
                        {{-- month strip (count per month, red dot = something outstanding) + filters --}}
                        <div class="mb-3 flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="calMonth = null; selDay = null" class="h-8 rounded-lg border px-3 text-xs font-medium transition" :class="calMonth === null ? 'border-transparent bg-blue-600 text-white' : 'border-gray-200 text-gray-600 hover:border-blue-300'"><i class="fa-solid fa-table-cells-large mr-1 text-[0.625rem]"></i>Year</button>
                            <template x-for="m in 12" :key="m">
                                <button type="button" @click="openMonth(m - 1)" class="relative h-8 rounded-lg border px-2.5 text-xs font-medium transition" :class="calMonth === m - 1 ? 'border-transparent bg-blue-600 text-white' : 'border-gray-200 text-gray-600 hover:border-blue-300'">
                                    <span x-text="monthNames[m - 1].slice(0, 3)"></span><span x-show="monthCount(m - 1)" class="ml-1 opacity-70" x-text="monthCount(m - 1)"></span>
                                    <i x-show="monthLate(m - 1)" class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-red-500"></i>
                                </button>
                            </template>
                            <div class="ml-auto flex flex-wrap items-center gap-2">
                                <select x-model="fPic" @change="rebuildEvents()" x-show="pics.length" class="h-8 rounded-lg border border-gray-200 bg-slate-50 px-2 text-xs font-medium text-slate-700" title="Filter by PIC">
                                    <option value="">All PIC</option>
                                    <template x-for="p in pics" :key="p.u"><option :value="p.u" x-text="p.n"></option></template>
                                </select>
                                <label class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 text-xs font-medium text-gray-600 hover:border-red-300" :class="onlyLate ? 'border-red-400 bg-red-50 text-red-700' : ''">
                                    <input type="checkbox" x-model="onlyLate" @change="rebuildEvents()" class="h-3.5 w-3.5 rounded border-gray-300 text-red-600">Outstanding only
                                </label>
                            </div>
                        </div>

                        {{-- year: 12 small months --}}
                        <template x-if="calMonth === null">
                            <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                                <template x-for="m in 12" :key="m">
                                    <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                                        <button type="button" @click="openMonth(m - 1)" class="mb-2 flex w-full items-center justify-between text-left hover:text-blue-600">
                                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="monthNames[m - 1]"></span>
                                            <span class="text-xs text-gray-400" x-text="monthCount(m - 1) ? monthCount(m - 1) + ' scheduled' : ''"></span>
                                        </button>
                                        <div class="grid grid-cols-7 gap-0.5 text-center text-[0.625rem] font-medium text-gray-400">
                                            <template x-for="w in weekdays" :key="w"><span x-text="w"></span></template>
                                        </div>
                                        <div class="mt-0.5 grid grid-cols-7 gap-0.5">
                                            <template x-for="c in monthCells(m - 1)" :key="c.k">
                                                <button type="button" :disabled="!c.date" @click="c.date && pickDay(c.date)" :title="dayTip(c.date)" class="relative h-7 rounded text-xs transition" :class="dayCls(c.date)">
                                                    <span x-text="c.day"></span>
                                                    <span x-show="c.date && (events[c.date] || []).length > 1" class="absolute -right-0.5 -top-0.5 flex h-3 min-w-3 items-center justify-center rounded-full bg-gray-800 px-0.5 text-[0.5rem] font-bold leading-none text-white" x-text="(events[c.date] || []).length"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- one month, large, with the activity names (drag a chip to another day to reschedule) --}}
                        <template x-if="calMonth !== null">
                            <div>
                                <div class="mb-3 flex items-center gap-2">
                                    <button type="button" @click="calMonth = Math.max(0, calMonth - 1)" :disabled="calMonth === 0" class="h-8 w-8 rounded-lg border border-gray-200 text-gray-600 hover:border-blue-300 disabled:opacity-40"><i class="fa-solid fa-chevron-left text-xs"></i></button>
                                    <h3 class="min-w-40 text-center text-base font-bold text-gray-800 dark:text-gray-100" x-text="monthNames[calMonth] + ' ' + year"></h3>
                                    <button type="button" @click="calMonth = Math.min(11, calMonth + 1)" :disabled="calMonth === 11" class="h-8 w-8 rounded-lg border border-gray-200 text-gray-600 hover:border-blue-300 disabled:opacity-40"><i class="fa-solid fa-chevron-right text-xs"></i></button>
                                    <span class="ml-2 hidden text-xs text-gray-400 sm:inline" x-show="canEdit">Drag an activity to another day to reschedule it. Hover a day and press + to add one.</span>
                                </div>
                                <div class="grid grid-cols-7 gap-px overflow-hidden rounded-lg border border-gray-200 bg-gray-200 dark:border-white/10 dark:bg-white/10">
                                    <template x-for="w in weekdays" :key="w"><div class="bg-slate-50 py-1.5 text-center text-xs font-semibold text-slate-500 dark:bg-[#111a2e]" x-text="w"></div></template>
                                    <template x-for="c in monthCells(calMonth)" :key="c.k">
                                        <div class="group min-h-28 p-1.5 transition" :class="cellBg(c.date)" @dragover.prevent="onDragOver(c.date)" @drop.prevent="dropOn(c.date)">
                                            <div class="mb-1 flex items-start justify-between gap-1" x-show="c.date">
                                                <span class="inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full px-1 text-xs" :class="c.date === today ? 'bg-blue-600 font-bold text-white' : (isWeekend(c.date) ? 'text-gray-400' : 'text-gray-600')" x-text="c.day"></span>
                                                <span x-show="holidays[c.date]" class="min-w-0 grow truncate pt-1 text-[0.625rem] font-medium text-amber-700" :title="holidays[c.date]" x-text="holidays[c.date]"></span>
                                                <button type="button" x-show="canEdit" @click="addOnDay(c.date)" class="invisible h-6 w-6 shrink-0 rounded text-gray-400 hover:bg-gray-100 hover:text-blue-600 group-hover:visible" title="Add an activity on this day"><i class="fa-solid fa-plus text-[0.625rem]"></i></button>
                                            </div>
                                            <template x-for="e in (c.date ? (events[c.date] || []).slice(0, 3) : [])" :key="e.key">
                                                <button type="button" @click="openItem(e)" :draggable="canEdit && e.state !== 'done'" @dragstart="dragStart($event, e)" @dragend="dragEnd()" class="mb-0.5 block w-full truncate rounded px-1.5 py-0.5 text-left text-[0.6875rem] font-medium" :class="[chipCls(e.state), canEdit && e.state !== 'done' ? 'cursor-grab active:cursor-grabbing' : '']" :title="e.name" x-text="e.name"></button>
                                            </template>
                                            <button type="button" x-show="c.date && (events[c.date] || []).length > 3" @click="pickDay(c.date)" class="text-[0.6875rem] font-medium text-blue-600 hover:underline" x-text="'+' + ((events[c.date] || []).length - 3) + ' more'"></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- the day picked in the year view (or "+n more") --}}
                        <div x-show="selDay" class="mt-4 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100"><span x-text="fmt(selDay)"></span><span x-show="holidays[selDay]" class="ml-2 text-xs font-medium text-amber-700" x-text="holidays[selDay]"></span></p>
                                <div class="flex items-center gap-2">
                                    <button type="button" x-show="canEdit" @click="addOnDay(selDay)" class="rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:border-blue-300 hover:text-blue-600"><i class="fa-solid fa-plus mr-1 text-[0.625rem]"></i>Add activity</button>
                                    <button type="button" @click="selDay = null" class="text-gray-400 hover:text-gray-700"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </div>
                            <p x-show="!(events[selDay] || []).length" class="text-sm text-gray-400">Nothing scheduled on this day.</p>
                            <ul class="space-y-1">
                                <template x-for="e in (events[selDay] || [])" :key="e.key">
                                    <li>
                                        <button type="button" @click="openItem(e)" class="flex w-full items-center justify-between gap-3 rounded px-2 py-1.5 text-left text-sm hover:bg-slate-50 dark:hover:bg-white/[0.04]">
                                            <span class="min-w-0"><span class="block truncate font-medium text-gray-800 dark:text-gray-100" x-text="e.name"></span><span class="block truncate text-xs text-gray-400" x-text="e.path"></span></span>
                                            <span class="shrink-0 rounded px-1.5 py-0.5 text-xs font-medium" :class="stateCls(e.state)" x-text="stateText(e)"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-4 text-[0.6875rem] text-gray-500">
                            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-cyan-600"></i>Upcoming</span>
                            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-red-500"></i>Outstanding</span>
                            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-green-500"></i>Done</span>
                            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-amber-100 ring-1 ring-amber-300"></i>Holiday</span>
                            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-slate-100 ring-1 ring-slate-300"></i>Weekend</span>
                        </div>
                    </div>
                </div>
            </div>

            <p x-show="view === 'grid' && !rows.length && !loading" class="p-8 text-center text-sm text-gray-500">No plan for this year yet. <span x-show="canEdit">Press Add Target to start.</span></p>
            <table x-show="view === 'grid' && rows.length" class="border-separate border-spacing-0 text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 dark:bg-white/[0.04]">
                        <th rowspan="2" class="sticky left-0 z-20 min-w-[340px] border-b border-r border-gray-200 bg-slate-50 px-3 py-2 text-left font-semibold dark:bg-[#111a2e]">Target / Activity</th>
                        <th rowspan="2" class="min-w-[90px] border-b border-r border-gray-200 px-2 text-left font-semibold">PIC</th>
                        <th rowspan="2" class="min-w-[96px] border-b border-r border-gray-200 px-2 text-left font-semibold">Status</th>
                        <template x-for="m in months" :key="m.name"><th :colspan="m.weeks" class="border-b border-l border-gray-200 px-1 py-1.5 text-center font-semibold" x-text="m.name"></th></template>
                    </tr>
                    <tr class="bg-slate-50 text-slate-500 dark:bg-white/[0.04]">
                        <template x-for="c in cols" :key="c.i"><th class="h-6 min-w-[26px] border-b border-gray-200 text-center font-medium" :class="[c.first ? 'border-l' : '', c.i === todayCol ? 'text-blue-600' : '']" x-text="c.w"></th></template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in rows" :key="r.id">
                        <tr class="group">
                            <td class="sticky left-0 z-10 border-b border-r border-gray-100 bg-white py-1.5 pr-3 dark:border-white/5 dark:bg-[#0f172a]" :class="r.hasKids ? 'font-semibold text-gray-800 dark:text-gray-100' : 'text-gray-700 dark:text-gray-300'" :style="'padding-left:' + (8 + (r.depth - 1) * 18) + 'px'">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" x-show="r.hasKids" @click="toggle(r.id)" class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-100"><i class="fa-solid text-[0.625rem]" :class="collapsed[r.id] ? 'fa-chevron-right' : 'fa-chevron-down'"></i></button>
                                    <span x-show="!r.hasKids" class="inline-block w-5 shrink-0"></span>
                                    <span class="shrink-0 text-gray-400" x-text="r.num"></span>
                                    <button type="button" @click="openItem(r.item)" class="min-w-0 truncate text-left hover:text-blue-600 hover:underline" :title="r.item.name" x-text="r.item.name"></button>
                                </div>
                            </td>
                            <td class="border-b border-r border-gray-100 px-2 text-gray-500 dark:border-white/5" x-text="r.item.pic_name || r.item.pic || ''"></td>
                            <td class="whitespace-nowrap border-b border-r border-gray-100 px-2 dark:border-white/5">
                                <span x-show="!r.hasKids" class="rounded px-1.5 py-0.5 text-[0.6875rem] font-medium" :class="stateCls(r.item.state)" x-text="stateText(r.item)"></span>
                                <span x-show="r.hasKids" class="text-gray-600"><span x-text="r.sum.done + '/' + r.sum.total"></span><span x-show="r.sum.late" class="ml-1 font-medium text-red-600" x-text="'· ' + r.sum.late + ' late'"></span></span>
                            </td>
                            <template x-for="c in cols" :key="c.i">
                                <td class="h-8 min-w-[26px] border-b border-gray-100 text-center text-[0.6875rem] dark:border-white/5" :class="[c.first ? 'border-l' : '', (r.cells[c.i] && r.cells[c.i].cls) || (c.i === todayCol ? 'bg-sky-50' : '')]" :title="r.cells[c.i] ? r.cells[c.i].tip : ''" x-text="r.cells[c.i] ? r.cells[c.i].txt : ''"></td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
            <div x-show="view === 'grid' && rows.length" class="flex flex-wrap items-center gap-4 border-t border-gray-100 px-4 py-2 text-[0.6875rem] text-gray-500">
                <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-cyan-600"></i>Upcoming</span>
                <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-red-500"></i>Outstanding</span>
                <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-green-500"></i>Done (day it was finished)</span>
                <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm bg-slate-200"></i>Rescheduled from</span>
                <span>The number in a cell is the day of the month. Columns are the weeks of each month.</span>
            </div>
        </div>

        {{-- Outstanding / Upcoming / Done / Unscheduled lists --}}
        <div x-show="tab !== 'plan'" class="overflow-x-auto rounded-b-xl">
            <p x-show="!list.length && !loading" class="p-8 text-center text-sm text-gray-500" x-text="emptyText"></p>
            <table x-show="list.length" class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-600 dark:bg-white/[0.04]">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Activity</th>
                        <th class="px-3 py-2 text-left font-semibold">PIC</th>
                        <th class="px-3 py-2 text-left font-semibold" x-text="tab === 'done' ? 'Done on' : 'Planned'"></th>
                        <th class="px-3 py-2 text-left font-semibold">When</th>
                        <th class="px-3 py-2 text-center font-semibold">Rescheduled</th>
                        <th class="px-3 py-2 text-right font-semibold" x-show="canEdit">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="i in list" :key="i.key">
                        <tr class="border-t border-gray-100 hover:bg-slate-50 dark:border-white/5 dark:hover:bg-white/[0.03]">
                            <td class="px-3 py-2">
                                <button type="button" @click="openItem(i)" class="text-left font-medium text-gray-800 hover:text-blue-600 dark:text-gray-100" x-text="i.name"></button>
                                <p class="text-xs text-gray-400" x-show="i.path" x-text="i.path"></p>
                            </td>
                            <td class="px-3 py-2 text-gray-500" x-text="i.pic_name || i.pic || ''"></td>
                            <td class="whitespace-nowrap px-3 py-2" x-text="fmt(tab === 'done' ? i.done_date : i.plan_date)"></td>
                            <td class="whitespace-nowrap px-3 py-2"><span class="rounded px-1.5 py-0.5 text-xs font-medium" :class="stateCls(i.state)" x-text="stateText(i)"></span></td>
                            <td class="px-3 py-2 text-center text-gray-500"><span x-text="i.reschedule_count || ''"></span><span x-show="i.reschedule_count" class="ml-0.5 text-xs">×</span></td>
                            <td class="whitespace-nowrap px-3 py-2 text-right" x-show="canEdit">
                                <button type="button" x-show="!i.did" @click="openItem(i, 'adddate')" class="rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:border-blue-300 hover:text-blue-600">Add date</button>
                                <button type="button" x-show="i.did && i.state !== 'done'" @click="openItem(i, 'reschedule')" class="mr-1 rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:border-blue-300 hover:text-blue-600">Reschedule</button>
                                <button type="button" x-show="i.did && i.state !== 'done'" @click="openItem(i, 'update')" class="mr-1 rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:border-blue-300 hover:text-blue-600">Update</button>
                                <button type="button" x-show="i.did && i.state !== 'done'" @click="openItem(i, 'done')" class="rounded border border-green-200 px-2.5 py-1 text-xs font-medium text-green-700 hover:bg-green-50">Done</button>
                                <button type="button" x-show="i.did && i.state === 'done'" @click="openItem(i, 'reopen')" class="rounded border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:border-blue-300">Reopen</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        </div>

        {{-- Item dialog: details and every action (add, edit, reschedule, done, reopen, cancel, history) --}}
        <div x-show="modal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="closeModal()">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-xl dark:bg-[#0f172a]" @click.outside="closeModal()">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs text-gray-400" x-text="modalSub"></p>
                        <h3 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="modalTitle"></h3>
                    </div>
                    <button type="button" @click="closeModal()" class="text-gray-400 hover:text-gray-700"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <p x-show="modal.error" class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-text="modal.error"></p>

                {{-- details --}}
                <div x-show="modal.mode === 'view' && modal.item" class="space-y-2 text-sm">
                    <template x-if="modal.item">
                        <div class="space-y-2">
                            <div class="grid grid-cols-3 gap-y-1.5">
                                <span class="text-gray-500">PIC</span><span class="col-span-2" x-text="modal.item.pic_name || modal.item.pic || '-'"></span>
                                <template x-if="modal.item.leaf">
                                    <span class="contents">
                                        <span class="text-gray-500">Status</span><span class="col-span-2"><span class="rounded px-1.5 py-0.5 text-xs font-medium" :class="stateCls(modal.item.state)" x-text="stateText(modal.item)"></span></span>
                                        <span class="text-gray-500">Progress</span><span class="col-span-2" x-text="modal.item.dates.length ? modal.item.dates.filter(d => d.state === 'done').length + ' of ' + modal.item.dates.length + ' dates done' : 'No date yet'"></span>
                                    </span>
                                </template>
                                <template x-if="!modal.item.leaf"><span class="contents"><span class="text-gray-500">Progress</span><span class="col-span-2" x-text="modal.sum ? modal.sum.done + ' of ' + modal.sum.total + ' activities done' + (modal.sum.late ? ', ' + modal.sum.late + ' outstanding' : '') : ''"></span></span></template>
                            </div>
                            {{-- every planned date of the activity: each one is updated, rescheduled and marked done on its own --}}
                            <div x-show="modal.item.leaf" class="rounded-lg border border-gray-200 dark:border-white/10">
                                <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-white/10 dark:bg-white/[0.04]">
                                    <span>Planned dates</span>
                                    <button type="button" x-show="canEdit" @click="setMode('adddate')" class="font-medium text-blue-600 hover:underline"><i class="fa-solid fa-plus mr-1 text-[0.625rem]"></i>Add date</button>
                                </div>
                                <p x-show="!modal.item.dates.length" class="px-3 py-3 text-sm text-gray-400">No date yet.</p>
                                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                                    <template x-for="d in modal.item.dates" :key="d.id">
                                        <li class="flex flex-wrap items-center gap-x-2 gap-y-1 px-3 py-2 text-sm" :class="modal.did === d.id ? 'bg-blue-50 dark:bg-blue-500/10' : ''">
                                            <span class="min-w-24 font-medium text-gray-800 dark:text-gray-100" x-text="fmt(d.plan_date)"></span>
                                            <span class="rounded px-1.5 py-0.5 text-xs font-medium" :class="stateCls(d.state)" x-text="dateText(d)"></span>
                                            <span x-show="d.reschedule_count" class="text-xs text-gray-400" x-text="'moved ' + d.reschedule_count + '×'"></span>
                                            <span x-show="canEdit" class="ml-auto flex flex-wrap gap-1">
                                                <button type="button" x-show="d.state !== 'done'" @click="setMode('update', d.id)" class="rounded border border-gray-200 px-2 py-0.5 text-xs font-medium hover:border-blue-300 hover:text-blue-600">Update</button>
                                                <button type="button" x-show="d.state !== 'done'" @click="setMode('reschedule', d.id)" class="rounded border border-gray-200 px-2 py-0.5 text-xs font-medium hover:border-blue-300 hover:text-blue-600">Reschedule</button>
                                                <button type="button" x-show="d.state !== 'done'" @click="setMode('done', d.id)" class="rounded border border-green-200 px-2 py-0.5 text-xs font-medium text-green-700 hover:bg-green-50">Done</button>
                                                <button type="button" x-show="d.state === 'done'" @click="setMode('reopen', d.id)" class="rounded border border-gray-200 px-2 py-0.5 text-xs font-medium hover:border-blue-300">Reopen</button>
                                                <button type="button" x-show="d.state !== 'done'" @click="removeDate(d)" class="rounded px-1.5 py-0.5 text-xs text-gray-400 hover:text-red-600" title="Remove this date"><i class="fa-solid fa-xmark"></i></button>
                                            </span>
                                            <p x-show="d.state === 'done'" class="basis-full text-xs text-gray-500" x-text="'Done ' + fmt(d.done_date) + (d.done_remark ? ' · ' + d.done_remark : '')"></p>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            <div x-show="canEdit" class="flex flex-wrap gap-2 pt-2">
                                <button type="button" x-show="!(modal.item.dates || []).some(d => d.state === 'done') && (modal.item.depth || 1) < maxDepth" @click="openAdd(modal.item)" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium hover:border-blue-300 hover:text-blue-600">+ Sub item</button>
                                <button type="button" @click="setMode('edit')" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium hover:border-blue-300">Edit</button>
                                <button type="button" @click="setMode('cancel')" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Cancel item</button>
                            </div>
                            <div x-show="modal.item.leaf" class="border-t border-gray-100 pt-2">
                                <button type="button" @click="loadHistory()" class="text-xs font-medium text-blue-600 hover:underline" x-text="modal.history ? 'Hide history' : 'Show history'"></button>
                                <ul x-show="modal.history" class="mt-2 space-y-1.5 text-xs text-gray-600">
                                    <template x-for="h in (modal.history || [])" :key="h.created_at + h.action">
                                        <li class="rounded bg-slate-50 px-2 py-1.5">
                                            <span class="font-semibold" x-text="h.action"></span>
                                            <span x-show="histText(h)" x-text="' · ' + histText(h)"></span>
                                            <span x-show="h.remark" class="whitespace-pre-line" x-text="' · ' + h.remark"></span>
                                            <span x-show="h.files && h.files.length" class="mt-1 flex flex-wrap gap-1.5">
                                                <template x-for="fl in h.files" :key="fl.i">
                                                    <a :href="urlItem + '/' + modal.item.id + '/file/' + h.id + '/' + fl.i" target="_blank" rel="noopener" class="inline-flex max-w-full items-center gap-1 rounded border border-gray-200 bg-white px-1.5 py-0.5 text-blue-600 hover:border-blue-300">
                                                        <i class="fa-solid fa-paperclip text-[0.625rem]"></i><span class="truncate" x-text="fl.name + ' (' + size(fl.size) + ')'"></span>
                                                    </a>
                                                </template>
                                            </span>
                                            <span class="block text-gray-400" x-text="h.created_by + ' · ' + String(h.created_at).slice(0, 16)"></span>
                                        </li>
                                    </template>
                                    <li x-show="modal.history && !modal.history.length" class="text-gray-400">No history.</li>
                                </ul>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- add / edit --}}
                <form x-show="modal.mode === 'add' || modal.mode === 'edit'" @submit.prevent="submit()" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Name</label>
                        <input type="text" x-model="f.name" maxlength="250" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]" placeholder="Target or activity name">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">PIC <span class="font-normal text-gray-400">(<span x-text="cpny"></span> · <span x-text="deptName"></span>)</span></label>
                        <select x-model="f.pic" class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                            <option value="">Person in charge (optional)</option>
                            <template x-if="f.pic && !picOptions.some(p => p.username.toLowerCase() === f.pic.toLowerCase())"><option :value="f.pic" x-text="(modal.item && modal.item.pic_name) || f.pic"></option></template>
                            <template x-for="p in picOptions" :key="p.username"><option :value="p.username" :selected="p.username === f.pic" x-text="p.name"></option></template>
                        </select>
                        <p x-show="!picOptions.length" class="mt-1 text-xs text-gray-400">No active user found for this company and department.</p>
                    </div>
                    <div x-show="modal.mode === 'add'">
                        <label class="mb-1 block text-xs font-medium text-gray-600">Planned dates <span class="font-normal text-gray-400">(one or more)</span></label>
                        <div class="space-y-1.5">
                            <template x-for="(d, idx) in f.dates" :key="idx">
                                <div class="flex items-center gap-2">
                                    <input type="date" x-model="f.dates[idx]" :min="year + '-01-01'" :max="year + '-12-31'" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                                    <button type="button" x-show="f.dates.length > 1" @click="f.dates.splice(idx, 1)" class="h-10 w-10 shrink-0 rounded-lg border border-gray-200 text-gray-400 hover:border-red-300 hover:text-red-600" title="Remove this date"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="f.dates.push('')" class="mt-2 text-xs font-medium text-blue-600 hover:underline"><i class="fa-solid fa-plus mr-1 text-[0.625rem]"></i>Add another date</button>
                        <p class="mt-1 text-xs text-gray-400">Leave it empty for a target that will get sub items, or to set the dates later. Every date is followed up on its own.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="closeModal()" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Close</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Save</button>
                    </div>
                </form>

                {{-- reschedule --}}
                <form x-show="modal.mode === 'reschedule'" @submit.prevent="submit()" class="space-y-3">
                    <p class="text-sm text-gray-600" x-show="modalOcc">Now planned on <b x-text="modalOcc ? fmt(modalOcc.plan_date) : ''"></b>.</p>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">New date</label>
                        <input type="date" x-model="f.plan_date" :min="today > year + '-01-01' ? today : year + '-01-01'" :max="year + '-12-31'" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Reason (required)</label>
                        <textarea x-model="f.remark" rows="2" maxlength="1000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Save date</button>
                    </div>
                </form>

                {{-- add one more planned date --}}
                <form x-show="modal.mode === 'adddate'" @submit.prevent="submit()" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">New planned date</label>
                        <input type="date" x-model="f.plan_date" :min="year + '-01-01'" :max="year + '-12-31'" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                        <p class="mt-1 text-xs text-gray-400">It is followed up on its own: updated, rescheduled and marked done separately from the other dates.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Add date</button>
                    </div>
                </form>

                {{-- update (progress) --}}
                <form x-show="modal.mode === 'update'" @submit.prevent="submit()" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Description (required)</label>
                        <textarea x-model="f.remark" rows="3" maxlength="1000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]" placeholder="What has been done so far?"></textarea>
                    </div>
                    @include('pages.opnonteknik.partials.action-plan-files')
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60" x-text="modal.busy ? 'Uploading...' : 'Save update'"></button>
                    </div>
                </form>

                {{-- done --}}
                <form x-show="modal.mode === 'done'" @submit.prevent="submit()" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Done on</label>
                        <input type="date" x-model="f.done_date" :max="today" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Description (required)</label>
                        <textarea x-model="f.remark" rows="3" maxlength="1000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]"></textarea>
                    </div>
                    @include('pages.opnonteknik.partials.action-plan-files')
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-green-600 px-5 text-sm font-medium text-white hover:bg-green-500 disabled:opacity-60" x-text="modal.busy ? 'Uploading...' : 'Mark done'"></button>
                    </div>
                </form>

                {{-- reopen --}}
                <form x-show="modal.mode === 'reopen'" @submit.prevent="submit()" class="space-y-3">
                    <p class="text-sm text-gray-600">This puts the activity back to open. If its date has passed it will show as outstanding.</p>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Remark</label>
                        <textarea x-model="f.remark" rows="2" maxlength="1000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Reopen</button>
                    </div>
                </form>

                {{-- cancel --}}
                <form x-show="modal.mode === 'cancel'" @submit.prevent="submit()" class="space-y-3">
                    <p class="text-sm text-gray-600">Cancel this item<span x-show="modal.item && !modal.item.leaf"> and everything under it</span>? It disappears from the plan. This is not possible when something under it is already done.</p>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-red-600 px-5 text-sm font-medium text-white hover:bg-red-500 disabled:opacity-60">Cancel item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function opntAp(cfg) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const fmt = d => d ? d.slice(8, 10) + ' ' + MONTHS[+d.slice(5, 7) - 1] + ' ' + d.slice(0, 4) : '';
            const utc = d => Date.UTC(+d.slice(0, 4), +d.slice(5, 7) - 1, +d.slice(8, 10));
            const diff = (a, b) => Math.round((utc(a) - utc(b)) / 864e5);

            return {
                companies: cfg.companies, departments: cfg.departments, today: cfg.today, maxDepth: cfg.maxDepth, urlItem: cfg.urlItem,
                cpny: cfg.companies.length ? cfg.companies[0].cpny_id : '', dept: cfg.departments.length ? cfg.departments[0].id : '', year: cfg.year, years: [],
                view: 'calendar', calMonth: null, selDay: null, events: {}, focus: null, byId: {}, holidays: {}, picOptions: [], picKey: '', fPic: '', onlyLate: false, dragId: null, dragDate: null, loadedYear: null,
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                weekdays: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
                tab: 'plan', loading: false, items: [], counts: { plan: 0, outstanding: 0, upcoming: 0, done: 0, unscheduled: 0, total: 0 },
                rows: [], cols: [], months: [], todayCol: -1, collapsed: {}, sums: {}, fmt,
                occs: [], occByDid: {},
                modal: { open: false, mode: 'view', item: null, did: null, sum: null, parent: null, error: '', busy: false, history: null },
                f: { name: '', pic: '', dates: [''], plan_date: '', done_date: '', remark: '', files: [] },
                tabs: [{ key: 'plan', label: 'Plan' }, { key: 'outstanding', label: 'Outstanding' }, { key: 'upcoming', label: 'Upcoming' }, { key: 'done', label: 'Done' }, { key: 'unscheduled', label: 'Not scheduled' }],

                setTab(key) { this.tab = key; },
                init() { this.buildCols(); this.load(); },

                /** Changing is per department: your own (admin: any); OMACCESS only looks at the others. */
                get deptName() { const d = this.departments.find(x => x.id === this.dept); return d ? d.name : ''; },
                get canEdit() { return cfg.editDepartments.includes(this.dept); },
                get yearOptions() {
                    const cur = new Date().getFullYear();
                    return [...new Set([...this.years.map(Number), cur - 1, cur, cur + 1, this.year])].sort();
                },
                get progress() { return this.counts.total ? Math.round(this.counts.done * 100 / this.counts.total) : 0; },
                get next7() { return this.occs.filter(o => o.state === 'upcoming' && diff(o.plan_date, this.today) <= 7).length; },
                /** The lists work per planned date (an activity with 3 dates appears up to 3 times); "Not scheduled" lists activities without any date. */
                get list() {
                    if (this.tab === 'unscheduled') return this.items.filter(i => i.leaf && i.state === 'unscheduled').map(i => ({ ...i, key: 'a' + i.id }));
                    const rows = this.occs.filter(o => o.state === this.tab);
                    if (this.tab === 'done') return rows.sort((a, b) => (b.done_date || '').localeCompare(a.done_date || ''));
                    return rows.sort((a, b) => (a.plan_date || '').localeCompare(b.plan_date || ''));
                },
                get modalOcc() { const m = this.modal; return m.item && m.did ? (m.item.dates || []).find(d => d.id === m.did) || null : null; },
                get emptyText() { return { outstanding: 'Nothing outstanding. Everything past its date is done.', upcoming: 'No upcoming schedule.', done: 'Nothing done yet.', unscheduled: 'Every activity has a date.' }[this.tab] || ''; },
                get modalTitle() {
                    if (this.modal.mode === 'add') return this.modal.parent ? 'Add sub item' : 'Add target';
                    return this.modal.item ? this.modal.item.name : '';
                },
                get modalSub() {
                    if (this.modal.mode === 'add') return this.modal.parent ? 'Under: ' + this.modal.parent.name : this.deptName + ' · ' + this.year + ' · top level';
                    if (!this.modal.item) return '';
                    const label = { update: 'Add update', reschedule: 'Reschedule', done: 'Mark done', reopen: 'Reopen', adddate: 'Add a date', cancel: 'Cancel', edit: 'Edit' }[this.modal.mode];
                    if (!label) return this.modal.item.path || 'Top level';
                    return label + (this.modalOcc && ['update', 'reschedule', 'done', 'reopen'].includes(this.modal.mode) ? ' · ' + fmt(this.modalOcc.plan_date) : '');
                },
                /** One line for an activity in the left panel: its next date, or how many dates it has. */
                leafInfo(i) {
                    if (i.state === 'done') return i.dates.length > 1 ? 'Done · ' + i.dates.length + ' dates' : 'Done';
                    if (!i.plan_date) return 'No date';
                    return (i.dates.length > 1 ? i.dates.length + ' dates · next ' : '') + fmt(i.plan_date) + ' · ' + this.stateText(i);
                },
                dateText(d) { return this.stateText({ leaf: true, state: d.state, plan_date: d.plan_date }); },
                /** What a history entry says about its date(s). */
                histText(h) {
                    const f = x => (x ? fmt(x) : '');
                    return {
                        SCHEDULE: f(h.new_date), RESCHEDULE: f(h.old_date) + ' → ' + f(h.new_date), DONE: 'date ' + f(h.old_date) + ', done ' + f(h.new_date),
                        UPDATE: 'date ' + f(h.old_date), REOPEN: 'date ' + f(h.for_date || h.old_date), REMOVE: 'date ' + f(h.old_date),
                    }[h.action] || '';
                },

                stateText(i) {
                    if (!i.leaf) return '';
                    if (i.state === 'done') return 'Done';
                    if (i.state === 'unscheduled') return 'No date';
                    const d = diff(i.plan_date, this.today);
                    if (i.state === 'outstanding') return Math.abs(d) + (Math.abs(d) === 1 ? ' day late' : ' days late');
                    return d === 0 ? 'Today' : (d === 1 ? 'Tomorrow' : 'In ' + d + ' days');
                },
                stateCls(s) { return { done: 'bg-green-100 text-green-700', outstanding: 'bg-red-100 text-red-700', upcoming: 'bg-cyan-100 text-cyan-800', unscheduled: 'bg-gray-100 text-gray-500' }[s] || ''; },

                // week columns of the plan year: week of month = ceil((day + weekday of the 1st) / 7)
                buildCols() {
                    this.months = []; this.cols = []; this.firstDow = []; this.monthStart = [];
                    let i = 0;
                    for (let m = 0; m < 12; m++) {
                        const dow = new Date(this.year, m, 1).getDay(), days = new Date(this.year, m + 1, 0).getDate(), weeks = Math.ceil((days + dow) / 7);
                        this.firstDow.push(dow); this.monthStart.push(i);
                        this.months.push({ name: MONTHS[m], weeks });
                        for (let w = 1; w <= weeks; w++) this.cols.push({ i: i++, w, first: w === 1 });
                    }
                    this.todayCol = this.colOf(this.today);
                },
                colOf(d) {
                    if (!d || +d.slice(0, 4) !== this.year) return -1;
                    const m = +d.slice(5, 7) - 1;
                    return this.monthStart[m] + Math.ceil((+d.slice(8, 10) + this.firstDow[m]) / 7) - 1;
                },

                async load() {
                    if (!this.cpny || !this.dept) return;
                    this.loadPics();
                    this.loading = true;
                    try {
                        const q = new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept, year: this.year });
                        const res = await fetch(cfg.urlData + '?' + q, { headers });
                        const j = await res.json();
                        if (!res.ok) throw new Error(j.message || 'Could not load the plan.');
                        this.year = j.year; this.today = j.today; this.items = j.items; this.counts = { ...j.counts, plan: j.counts.total }; this.years = j.years;
                        this.holidays = j.holidays || {};
                        // month first: open on the current month of this year (January for another year); the year view is one click away
                        if (this.loadedYear !== this.year) {
                            this.loadedYear = this.year; this.selDay = null;
                            this.calMonth = this.year === new Date().getFullYear() ? new Date().getMonth() : 0;
                        }
                        this.buildCols(); this.build();
                    } catch (e) { alert(e.message); } finally { this.loading = false; }
                },

                // tree: roll every parent up from its leaves, then flatten (collapsed parents hide their children)
                build() {
                    const kids = {}, byId = {};
                    this.items.forEach(i => { byId[i.id] = i; (kids[i.parent_id || 0] = kids[i.parent_id || 0] || []).push(i); });
                    const sums = {};
                    const roll = (n, depth) => {
                        n.depth = depth;
                        const ch = kids[n.id] || [];
                        if (!ch.length) {
                            // a leaf counts its planned dates: 2 of 3 dates done = 67%
                            const cs = (n.dates || []).map(d => this.colOf(d.plan_date)).filter(c => c >= 0);
                            return sums[n.id] = {
                                total: (n.dates || []).length, done: (n.dates || []).filter(d => d.state === 'done').length, late: (n.dates || []).filter(d => d.state === 'outstanding').length,
                                min: cs.length ? Math.min(...cs) : -1, max: cs.length ? Math.max(...cs) : -1,
                            };
                        }
                        const s = { total: 0, done: 0, late: 0, min: -1, max: -1 };
                        ch.forEach(k => {
                            const c = roll(k, depth + 1);
                            s.total += c.total; s.done += c.done; s.late += c.late;
                            if (c.min >= 0) s.min = s.min < 0 ? c.min : Math.min(s.min, c.min);
                            if (c.max >= 0) s.max = Math.max(s.max, c.max);
                        });
                        return sums[n.id] = s;
                    };
                    (kids[0] || []).forEach(n => roll(n, 1));
                    this.sums = sums;
                    const rows = [];
                    const walk = (parent, prefix) => (kids[parent] || []).forEach((n, idx) => {
                        const num = prefix ? prefix + '.' + (idx + 1) : String(idx + 1), hasKids = !!(kids[n.id] || []).length;
                        rows.push({ id: n.id, item: n, depth: n.depth, num, hasKids, sum: sums[n.id], cells: this.cellsOf(n, sums[n.id], hasKids) });
                        if (hasKids && !this.collapsed[n.id]) walk(n.id, num);
                    });
                    walk(0, '');
                    this.rows = rows;
                    this.byId = byId;
                    // every planned date as one row: the activity's fields + that date's own state (this is what the calendar and the lists show)
                    this.occs = this.items.filter(i => i.leaf).flatMap(i => i.dates.map(d => ({ ...i, did: d.id, key: 'd' + d.id, plan_date: d.plan_date, orig_date: d.orig_date, reschedule_count: d.reschedule_count, done_date: d.done_date, done_remark: d.done_remark, state: d.state })));
                    this.occByDid = Object.fromEntries(this.occs.map(o => [o.did, o]));
                    if (this.focus && !byId[this.focus]) this.focus = null;
                    this.rebuildEvents();
                },
                cellsOf(n, s, hasKids) {
                    const cells = {};
                    if (hasKids) {
                        if (s.min >= 0) for (let c = s.min; c <= s.max; c++) cells[c] = { cls: 'bg-slate-200', txt: '', tip: '' };
                        return cells;
                    }
                    const day = d => String(+d.slice(8, 10));
                    // one cell per planned date (a done date also gets a solid green cell on the day it was finished)
                    (n.dates || []).forEach(d => {
                        if (d.orig_date && d.orig_date !== d.plan_date && this.colOf(d.orig_date) >= 0) cells[this.colOf(d.orig_date)] = { cls: 'bg-slate-200 text-slate-500 line-through', txt: day(d.orig_date), tip: 'First planned ' + fmt(d.orig_date) };
                    });
                    (n.dates || []).forEach(d => {
                        if (this.colOf(d.plan_date) >= 0) {
                            const cls = { done: 'bg-green-100 text-green-700', outstanding: 'bg-red-500 text-white font-semibold', upcoming: 'bg-cyan-600 text-white font-semibold' }[d.state];
                            cells[this.colOf(d.plan_date)] = { cls, txt: day(d.plan_date), tip: 'Planned ' + fmt(d.plan_date) };
                        }
                        if (d.state === 'done' && d.done_date && this.colOf(d.done_date) >= 0) cells[this.colOf(d.done_date)] = { cls: 'bg-green-500 text-white font-semibold', txt: day(d.done_date), tip: 'Done ' + fmt(d.done_date) };
                    });
                    return cells;
                },
                // ---- calendar (weeks start on Monday)
                /** Every dated activity on its planned day; with a target picked in the left panel, only that target's (and its sub items') dates. */
                rebuildEvents() {
                    const inFocus = i => { if (!this.focus) return true; for (let n = i, k = 0; n && k < 20; n = this.byId[n.parent_id], k++) if (n.id === this.focus) return true; return false; };
                    const ev = {};
                    this.occs.filter(o => inFocus(o) && (!this.fPic || o.pic === this.fPic) && (!this.onlyLate || o.state === 'outstanding'))
                        .forEach(o => { (ev[o.plan_date] = ev[o.plan_date] || []).push(o); });
                    this.events = ev;
                },
                /** PIC filter above the calendar: the people who actually have activities (username + name). */
                get pics() {
                    const m = new Map();
                    this.items.filter(i => i.leaf && i.pic).forEach(i => m.set(i.pic, i.pic_name || i.pic));
                    return [...m].map(([u, n]) => ({ u, n })).sort((a, b) => a.n.localeCompare(b.n));
                },
                /** PIC choices of the form: ms_user of the selected company and department, loaded when either changes. */
                async loadPics() {
                    const key = this.cpny + '|' + this.dept;
                    if (!this.cpny || !this.dept || this.picKey === key) return;
                    this.picKey = key; this.picOptions = [];
                    try {
                        const res = await fetch(cfg.urlPics + '?' + new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept }), { headers });
                        if (res.ok && this.picKey === key) this.picOptions = await res.json();
                    } catch (e) { /* the form still works without a PIC */ }
                },
                monthLate(m) { const p = this.year + '-' + String(m + 1).padStart(2, '0'); return Object.keys(this.events).some(d => d.startsWith(p) && this.events[d].some(i => i.state === 'outstanding')); },
                isWeekend(date) { if (!date) return false; const w = new Date(date + 'T00:00:00').getDay(); return w === 0 || w === 6; },
                /** Background of a day in the month view: holiday, weekend, or the day a dragged activity would land on. */
                cellBg(date) {
                    if (!date) return 'bg-slate-50 dark:bg-white/[0.02]';
                    if (this.dragDate === date) return 'bg-cyan-50 ring-2 ring-inset ring-cyan-500';
                    if (this.holidays[date]) return 'bg-amber-50';
                    if (this.isWeekend(date)) return 'bg-slate-50 dark:bg-white/[0.02]';
                    return 'bg-white dark:bg-[#0f172a]';
                },
                /** + on a day: add an activity dated that day, under the target picked on the left when there is one. */
                addOnDay(date) {
                    if (!this.canEdit || !date) return;
                    const f = this.focus ? this.byId[this.focus] : null;
                    const parent = f && !(f.dates || []).some(d => d.state === 'done') && (f.depth || 1) < this.maxDepth ? f : null;
                    this.openAdd(parent);
                    this.f.dates = [date];
                },
                dragStart(e, occ) {
                    if (!this.canEdit || occ.state === 'done') { e.preventDefault(); return; }
                    this.dragId = occ.did; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(occ.did));
                },
                dragEnd() { this.dragId = null; this.dragDate = null; },
                onDragOver(date) { this.dragDate = this.dragId && date && date >= this.today ? date : null; },
                /** Dropping an activity on another day opens the reschedule form with that date; the reason is still asked. */
                dropOn(date) {
                    const occ = this.dragId ? this.occByDid[this.dragId] : null;
                    this.dragEnd();
                    if (!occ || !date || date < this.today || date === occ.plan_date) return;
                    this.openItem(occ, 'reschedule');
                    this.f.plan_date = date;
                },
                get exportUrl() { return '{{ route('opnonteknik.ap.export') }}?' + new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept, year: this.year }); },
                get importUrl() { return '{{ route('opnonteknik.ap.import') }}?' + new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept, year: this.year }); },
                get pdfUrl() { return cfg.urlPdf + '?' + new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept, year: this.year }); },
                setFocus(id) { this.focus = this.focus === id ? null : id; this.selDay = null; this.rebuildEvents(); },
                pct(r) { return r.sum.total ? Math.round(r.sum.done * 100 / r.sum.total) : 0; },
                monthCells(m) {
                    const first = (new Date(this.year, m, 1).getDay() + 6) % 7, days = new Date(this.year, m + 1, 0).getDate(), cells = [];
                    const pad = n => String(n).padStart(2, '0');
                    for (let i = 0; i < first; i++) cells.push({ k: 'b' + i, date: null, day: '' });
                    for (let d = 1; d <= days; d++) cells.push({ k: 'd' + d, date: this.year + '-' + pad(m + 1) + '-' + pad(d), day: d });
                    while (cells.length % 7) cells.push({ k: 'e' + cells.length, date: null, day: '' });
                    return cells;
                },
                monthCount(m) { const p = this.year + '-' + String(m + 1).padStart(2, '0'); return Object.keys(this.events).filter(d => d.startsWith(p)).reduce((n, d) => n + this.events[d].length, 0); },
                dayState(date) {
                    const e = (date && this.events[date]) || [];
                    return e.some(i => i.state === 'outstanding') ? 'outstanding' : e.some(i => i.state === 'upcoming') ? 'upcoming' : e.length ? 'done' : '';
                },
                dayCls(date) {
                    if (!date) return 'invisible';
                    const s = this.dayState(date);
                    const base = s === 'outstanding' ? 'bg-red-500 font-semibold text-white' : s === 'upcoming' ? 'bg-cyan-600 font-semibold text-white' : s === 'done' ? 'bg-green-500 font-semibold text-white' : (this.holidays[date] ? 'bg-amber-50 font-medium text-amber-700 hover:bg-amber-100' : this.isWeekend(date) ? 'bg-slate-50 text-gray-400 hover:bg-slate-100' : 'text-gray-600 hover:bg-slate-100 dark:text-gray-300');
                    return base + (date === this.today ? ' ring-2 ring-sky-500 ring-offset-1' : '') + (date === this.selDay ? ' outline-2 outline-gray-800' : '');
                },
                dayTip(date) { const e = (date && this.events[date]) || []; return [this.holidays[date], ...e.map(i => i.name)].filter(Boolean).join('\n'); },
                chipCls(s) { return { done: 'bg-green-100 text-green-800', outstanding: 'bg-red-100 text-red-800', upcoming: 'bg-cyan-100 text-cyan-800' }[s] || 'bg-gray-100 text-gray-700'; },
                pickDay(date) { this.selDay = date; },
                openMonth(m) { this.calMonth = m; this.selDay = null; },
                size(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
                /** Add files to the form: each one 5 MB at most, 10 per update. */
                pickFiles(e) {
                    this.modal.error = '';
                    for (const file of e.target.files) {
                        if (file.size > 5 * 1024 * 1024) { this.modal.error = '"' + file.name + '" is bigger than 5 MB.'; continue; }
                        if (this.f.files.length >= 10) { this.modal.error = 'You can attach at most 10 files.'; break; }
                        this.f.files.push(file);
                    }
                    e.target.value = '';
                },
                removeFile(idx) { this.f.files.splice(idx, 1); },
                toggle(id) { this.collapsed[id] = !this.collapsed[id]; this.build(); },

                // ---- dialog
                /** Opens an activity. x is the activity or one of its dates (a calendar chip / list row): then that date is the one acted on. */
                openItem(x, mode) {
                    const item = this.byId[x.id] || x;
                    this.modal = { open: true, mode: 'view', item, did: x.did || null, sum: this.sums[item.id] || null, parent: null, error: '', busy: false, history: null };
                    if (mode && this.canEdit) this.setMode(mode, x.did || null);
                },
                openAdd(parent) {
                    this.f = { name: '', pic: '', dates: [''], plan_date: '', done_date: '', remark: '', files: [] };
                    this.modal = { open: true, mode: 'add', item: null, did: null, sum: null, parent, error: '', busy: false, history: null };
                },
                /** Switch the dialog to a form. update / reschedule / done / reopen act on one planned date (did). */
                setMode(mode, did) {
                    const i = this.modal.item;
                    if (did) this.modal.did = did;
                    // an activity with a single open date needs no choosing
                    if (!this.modal.did && i && i.leaf && ['update', 'reschedule', 'done'].includes(mode)) {
                        const open = (i.dates || []).filter(d => d.state !== 'done');
                        if (open.length === 1) this.modal.did = open[0].id;
                    }
                    this.modal.mode = mode; this.modal.error = '';
                    this.f = { name: i ? i.name : '', pic: i ? (i.pic || '') : '', dates: [''], plan_date: '', done_date: this.today, remark: '', files: [] };
                },
                async removeDate(d) {
                    if (!confirm('Remove the date ' + fmt(d.plan_date) + '?')) return;
                    this.modal.error = '';
                    const res = await fetch(cfg.urlDate + '/' + d.id + '/remove', { method: 'POST', headers, body: '{}' });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) { this.modal.error = j.message || 'Could not remove the date.'; return; }
                    const id = this.modal.item.id;
                    await this.load();
                    this.modal.item = this.byId[id] || this.modal.item; this.modal.did = null; this.modal.history = null;
                },
                closeModal() { this.modal.open = false; },
                async loadHistory() {
                    if (this.modal.history) { this.modal.history = null; return; }
                    const res = await fetch(cfg.urlItem + '/' + this.modal.item.id + '/history', { headers });
                    this.modal.history = res.ok ? await res.json() : [];
                },
                evidence(extra) {
                    const fd = new FormData();
                    Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
                    fd.append('remark', this.f.remark);
                    this.f.files.forEach(file => fd.append('files[]', file));
                    return fd;
                },
                async submit() {
                    const m = this.modal, i = m.item;
                    const call = {
                        add: ['POST', cfg.urlStore, { cpny_id: this.cpny, department_id: this.dept, plan_year: this.year, parent_id: m.parent ? m.parent.id : null, name: this.f.name, pic: this.f.pic || null, plan_dates: [...new Set(this.f.dates.filter(Boolean))] }],
                        edit: ['PUT', i && cfg.urlItem + '/' + i.id, { name: this.f.name, pic: this.f.pic || null }],
                        adddate: ['POST', i && cfg.urlItem + '/' + i.id + '/date', { plan_date: this.f.plan_date }],
                        reschedule: ['POST', m.did && cfg.urlDate + '/' + m.did + '/reschedule', { plan_date: this.f.plan_date, remark: this.f.remark }],
                        done: ['POST', m.did && cfg.urlDate + '/' + m.did + '/done', this.evidence({ done_date: this.f.done_date })],
                        update: ['POST', m.did && cfg.urlDate + '/' + m.did + '/progress', this.evidence({})],
                        reopen: ['POST', m.did && cfg.urlDate + '/' + m.did + '/reopen', { remark: this.f.remark }],
                        cancel: ['POST', i && cfg.urlItem + '/' + i.id + '/cancel', {}],
                    }[m.mode];
                    if (!call) return;
                    if (!call[1]) { m.error = 'Pick the date first (go Back and use the buttons on a date).'; return; }
                    if ((m.mode === 'done' || m.mode === 'update') && !this.f.files.length) { m.error = 'Please attach at least one file.'; return; }
                    m.busy = true; m.error = '';
                    try {
                        // update / done carry files, so they go as multipart form data (no JSON content type)
                        const multipart = call[2] instanceof FormData;
                        const h = { ...headers }; if (multipart) delete h['Content-Type'];
                        const res = await fetch(call[1], { method: call[0], headers: h, body: multipart ? call[2] : JSON.stringify(call[2]) });
                        const j = await res.json().catch(() => ({}));
                        if (!res.ok) { m.error = j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Could not save.'); return; }
                        this.closeModal();
                        await this.load();
                    } catch (e) { m.error = 'Network error. Please try again.'; } finally { m.busy = false; }
                },
            };
        }
    </script>
</x-app-layout>
