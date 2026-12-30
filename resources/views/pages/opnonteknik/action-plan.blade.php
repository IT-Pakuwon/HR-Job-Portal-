<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntAp({{ Illuminate\Support\Js::from([
        'companies' => $companies, 'departments' => $departments, 'editDepartments' => $editDepartments, 'today' => $today, 'year' => $year, 'maxDepth' => $maxDepth, 'maxUploadFiles' => $maxUploadFiles, 'maxUploadBytes' => $maxUploadBytes,
        'urlData' => route('opnonteknik.ap.data'), 'urlStore' => route('opnonteknik.ap.store'), 'urlPics' => route('opnonteknik.ap.pics'), 'urlDate' => url('operation-non-teknik/action-plan/date'), 'urlItem' => url('operation-non-teknik/action-plan/item'),
    ]) }})" x-init="init()">

        {{-- Status cards (same card as the other lists): they also pick what is shown below --}}
        <div class="mb-3 grid auto-rows-fr grid-cols-2 gap-3" :class="counts.unscheduled > 0 ? 'lg:grid-cols-4 xl:grid-cols-7' : 'lg:grid-cols-3 xl:grid-cols-6'">
            <x-status-card key="plan" label="Plan" icon="📅" tone="all" active="tab" click="setTab" />
            <x-status-card key="outstanding" label="Outstanding" icon="⚠️" tone="red" active="tab" click="setTab" />
            <x-status-card key="upcoming" label="Upcoming" icon="⏳" tone="cyan" active="tab" click="setTab" />
            <x-status-card key="done" label="Done" icon="✅" tone="green" active="tab" click="setTab" />
            <x-status-card key="revise" label="Revise" icon="✏️" tone="yellow" active="tab" click="setTab" />
            <x-status-card key="reject" label="Reject" icon="⛔" tone="cancel" active="tab" click="setTab" />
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
                    <select x-model="cpny" @change="load()" x-show="companies.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Company">
                        <template x-for="c in companies" :key="c.cpny_id"><option :value="c.cpny_id" :selected="c.cpny_id === cpny" x-text="c.cpny_id + ' - ' + c.cpny_name"></option></template>
                    </select>
                    <select x-model="dept" @change="load()" x-show="departments.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Department">
                        <template x-for="d in departments" :key="d.id"><option :value="d.id" :selected="d.id === dept" x-text="d.name"></option></template>
                    </select>
                    <select x-model.number="year" @change="load()" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Plan year">
                        <template x-for="y in yearOptions" :key="y"><option :value="y" :selected="y === year" x-text="y"></option></template>
                    </select>
                    <a :href="importUrl" x-show="canEdit" class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 transition hover:border-blue-300 hover:text-blue-700" title="Import a plan from Excel"><i class="fa-solid fa-file-import mr-1.5 text-xs"></i>Import</a>
                    <button type="button" x-show="canEdit" @click="openAdd(null)" :disabled="!cpny || !dept"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-60">
                        <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Target
                    </button>
                </div>
            </div>

        {{-- Plan: tree on the left, calendar on the right --}}
        <div x-show="tab === 'plan'" class="overflow-x-auto rounded-b-xl">
            {{-- Calendar: the whole year as 12 months; a month opens big with the activity names --}}
            <div class="p-4">
                {{-- nothing planned yet --}}
                <div x-show="!items.length && !loading" class="flex flex-col items-center py-16 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400"><i class="fa-regular fa-calendar-plus"></i></span>
                    <p class="mt-3 text-base font-semibold text-gray-800 dark:text-gray-100">No plan for <span x-text="year"></span> yet</p>
                    <p class="mt-1 max-w-md text-sm text-gray-500">Start with a target, then add its activities with a date. They show up here on the calendar, month by month.</p>
                    <button type="button" x-show="canEdit" @click="openAdd(null)" class="mt-4 inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500"><i class="fa-solid fa-plus mr-2 text-xs"></i>Add Target</button>
                    <p x-show="!canEdit" class="mt-4 text-xs text-gray-400">You can only view this department's plan.</p>
                </div>

                <div x-show="items.length" class="grid items-start gap-4" :class="treeOpen ? 'lg:grid-cols-[minmax(300px,360px)_minmax(0,1fr)]' : 'lg:grid-cols-1'">
                    {{-- Targets and activities beside the calendar: progress per item, click one to see only its dates --}}
                    <aside x-show="treeOpen" class="rounded-lg border border-gray-200 dark:border-white/10">
                        <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 dark:border-white/10 dark:bg-white/[0.04]">
                            <span>Target / Activity</span>
                            <span class="flex items-center gap-2">
                                <button type="button" x-show="focus" @click="setFocus(null)" class="font-medium text-blue-600 hover:underline">Show all</button>
                                <button type="button" @click="setTree(false)" class="flex h-6 w-6 items-center justify-center rounded text-gray-400 transition hover:bg-gray-200 hover:text-gray-700 dark:hover:bg-white/10" title="Hide this list"><i class="fa-solid fa-angles-left text-[0.6875rem]"></i></button>
                            </span>
                        </div>
                        <div class="relative border-b border-gray-100 px-2 py-2 dark:border-white/10">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                            <input type="search" x-model="treeQ" @input.debounce.200ms="build()" placeholder="Search target, activity or PIC" class="h-9 w-full rounded-lg border border-gray-200 bg-white pl-8 pr-2 text-sm placeholder:text-gray-400 focus:border-blue-500 focus:outline-none dark:border-white/10 dark:bg-white/[0.04]">
                        </div>
                        {{-- activities still without a date: they need one --}}
                        <div x-show="noDateCount" class="border-b border-gray-100 px-2 py-2 dark:border-white/10">
                            <button type="button" @click="onlyNoDate = !onlyNoDate; build()" :aria-pressed="onlyNoDate" class="inline-flex h-8 items-center gap-2 rounded-full border px-3 text-xs font-medium transition" :class="onlyNoDate ? 'border-amber-300 bg-amber-50 text-amber-700 dark:bg-amber-500/10' : 'border-gray-200 text-gray-600 hover:border-amber-300 hover:text-amber-700 dark:border-white/10 dark:text-gray-300'">
                                <i class="h-2 w-2 rounded-full bg-amber-500"></i>No date<b class="font-semibold tabular-nums" x-text="noDateCount"></b>
                            </button>
                        </div>
                        <p x-show="!rows.length && treeQ" class="px-3 py-6 text-center text-sm text-gray-400">No match for "<span x-text="treeQ"></span>".</p>
                        <ul class="max-h-[75vh] divide-y divide-gray-100 overflow-y-auto overflow-x-hidden dark:divide-white/5">
                            <template x-for="r in rows" :key="r.id">
                                <li class="flex items-start gap-1 py-2 pr-2 text-sm" :class="focus === r.id ? 'bg-blue-50 dark:bg-blue-500/10' : (r.hasKids ? 'bg-slate-50/60' : '')" :style="'padding-left:' + (6 + (r.depth - 1) * 16) + 'px'">
                                    <button type="button" x-show="r.hasKids" @click="toggle(r.id)" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-100"><i class="fa-solid text-[0.625rem]" :class="collapsed[r.id] ? 'fa-chevron-right' : 'fa-chevron-down'"></i></button>
                                    <span x-show="!r.hasKids" class="inline-block w-5 shrink-0"></span>
                                    <button type="button" @click="setFocus(r.id)" class="min-w-0 grow whitespace-normal break-words text-left" :title="'Show only the dates of ' + r.item.name">
                                        <span :class="r.hasKids ? 'font-semibold text-gray-800 dark:text-gray-100' : 'text-gray-700 dark:text-gray-300'"><span class="mr-1 text-gray-400" x-text="r.num"></span><span x-text="r.item.name"></span></span>
                                        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-gray-500">
                                            <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="pct(r) + '%'"></b>
                                            <span x-text="'(' + r.sum.done + '/' + r.sum.total + ')'"></span>
                                            <span x-show="!r.hasKids" class="rounded px-1.5 py-px text-[0.6875rem] font-medium" :class="stateCls(r.item.state)" x-text="leafInfo(r.item)"></span>
                                            <span x-show="r.hasKids && r.sum.late" class="font-medium text-red-600" x-text="r.sum.late + ' late'"></span>
                                        </span>
                                    </button>
                                    <button type="button" @click.stop="toggleRowMenu($event, r.item)" class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-gray-400 transition hover:bg-slate-100 hover:text-blue-600 dark:hover:bg-white/10" :class="rowMenu && rowMenu.item.id === r.id ? 'bg-slate-100 text-blue-600' : ''" title="Actions"><i class="fa-solid fa-ellipsis"></i></button>
                                </li>
                            </template>
                        </ul>
                    </aside>
                    <template x-if="rowMenu">
                        <div>
                            <div class="fixed inset-0 z-[55]" @click="rowMenu = null" @keydown.escape.window="rowMenu = null"></div>
                            <div class="fixed z-[60] w-60 rounded-2xl border border-gray-100 bg-white p-1.5 shadow-xl ring-1 ring-black/5 dark:border-white/10 dark:bg-[#111a2e]" :style="'top:' + rowMenu.top + 'px;left:' + rowMenu.left + 'px'">
                                <p class="truncate px-2.5 pb-1.5 pt-1 text-xs font-medium text-gray-400" x-text="(nums[rowMenu.item.id] || '') + ' ' + rowMenu.item.name"></p>
                                <template x-for="(a, idx) in rowMenuItems(rowMenu.item)" :key="a.key">
                                    <div :class="idx > 0 && a.g !== rowMenuItems(rowMenu.item)[idx - 1].g ? 'mt-1 border-t border-gray-100 pt-1 dark:border-white/10' : ''">
                                        <button type="button" @click="runRowMenu(a.key, rowMenu.item)" class="group flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-left text-sm font-medium transition" :class="a.danger ? 'text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10' : 'text-gray-700 hover:bg-slate-50 dark:text-gray-200 dark:hover:bg-white/[0.06]'">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs transition" :class="a.danger ? 'bg-red-50 text-red-500 group-hover:bg-red-100 dark:bg-red-500/10' : 'bg-slate-100 text-gray-500 group-hover:bg-white group-hover:text-blue-600 dark:bg-white/10'"><i class="fa-solid" :class="a.icon"></i></span>
                                            <span x-text="a.label"></span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="min-w-0">


                        <div class="mb-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <button type="button" x-show="!treeOpen" @click="setTree(true)" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gray-200 text-gray-500 transition hover:border-blue-300 hover:text-blue-600 dark:border-white/10 dark:text-gray-300" title="Show the target list"><i class="fa-solid fa-angles-right text-xs"></i></button>
                                    <h3 class="truncate text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100"><span x-text="periodTitle"></span> <span class="font-normal text-gray-400" x-text="year"></span></h3>
                                    <div class="flex items-center gap-0.5" x-show="calMode !== 'year'">
                                        <button type="button" @click="step(-1)" :disabled="!canStep(-1)" class="flex h-8 w-8 items-center justify-center rounded-full text-gray-500 transition hover:bg-slate-100 hover:text-gray-900 disabled:opacity-30 dark:hover:bg-white/10" title="Previous"><i class="fa-solid fa-chevron-left text-xs"></i></button>
                                        <button type="button" @click="step(1)" :disabled="!canStep(1)" class="flex h-8 w-8 items-center justify-center rounded-full text-gray-500 transition hover:bg-slate-100 hover:text-gray-900 disabled:opacity-30 dark:hover:bg-white/10" title="Next"><i class="fa-solid fa-chevron-right text-xs"></i></button>
                                        <button type="button" x-show="+today.slice(0, 4) === year" @click="goToday()" class="ml-1 h-8 rounded-full bg-slate-100 px-3.5 text-xs font-semibold text-gray-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-gray-200">Today</button>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <select x-model="fPic" @change="rebuildEvents()" x-show="pics.length" class="h-9 rounded-full border border-gray-200 bg-white px-3 text-xs font-medium text-gray-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-300" title="Filter by PIC">
                                        <option value="">All PIC</option>
                                        <template x-for="p in pics" :key="p.u"><option :value="p.u" x-text="p.n"></option></template>
                                    </select>
                                    <button type="button" @click="onlyLate = !onlyLate; rebuildEvents()" class="inline-flex h-9 items-center gap-2 rounded-full border px-3.5 text-xs font-medium transition" :class="onlyLate ? 'border-red-200 bg-red-50 text-red-700' : 'border-gray-200 text-gray-600 hover:border-red-200 hover:text-red-600 dark:border-white/10 dark:text-gray-300'" :aria-pressed="onlyLate">
                                        <i class="h-2 w-2 rounded-full" :class="onlyLate ? 'bg-red-500' : 'bg-gray-300'"></i>Outstanding only
                                    </button>
                                    <div class="flex gap-0.5 rounded-full bg-slate-100 p-1 dark:bg-white/[0.05]">
                                        <template x-for="v in [['year', 'Year'], ['month', 'Month'], ['week', 'Week']]" :key="v[0]">
                                            <button type="button" @click="setCal(v[0])" class="h-7 rounded-full px-3.5 text-xs font-semibold transition" :class="calMode === v[0] ? 'bg-white text-blue-600 shadow-sm dark:bg-white/10' : 'text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'" x-text="v[1]"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-gray-500">
                                <span class="inline-flex items-center gap-2"><i class="h-2 w-2 rounded-full bg-red-500"></i><b class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="periodState('outstanding')"></b>outstanding</span>
                                <span class="inline-flex items-center gap-2"><i class="h-2 w-2 rounded-full bg-cyan-500"></i><b class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="periodState('upcoming')"></b>upcoming</span>
                                <span class="inline-flex items-center gap-2"><i class="h-2 w-2 rounded-full bg-green-500"></i><b class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="periodState('done')"></b>done</span>
                                <span class="inline-flex items-center gap-2"><i class="fa-solid fa-rotate text-[0.625rem] text-amber-500"></i><b class="font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="periodMoved"></b>rescheduled</span>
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

                        {{-- one month or one week, large, with the activity names (drag a chip to another day to reschedule) --}}
                        <template x-if="calMonth !== null">
                            <div>
                                <div class="grid grid-cols-[repeat(5,minmax(0,1fr))_repeat(2,minmax(0,0.6fr))] gap-px overflow-hidden rounded-2xl border border-gray-200 bg-gray-200/70 dark:border-white/10 dark:bg-white/10">
                                    <template x-for="w in weekdays" :key="w"><div class="bg-slate-50 px-3 py-2 text-left text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:bg-[#111a2e]" x-text="w"></div></template>
                                    <template x-for="c in (weekStart ? weekCells() : monthCells(calMonth))" :key="c.k">
                                        <div class="group min-w-0 p-2 transition" :class="[cellBg(c.date), weekStart ? 'min-h-[26rem]' : 'min-h-32']" @dragover.prevent="onDragOver(c.date)" @drop.prevent="dropOn(c.date)">
                                            <div class="mb-1.5 flex items-start justify-between gap-1" x-show="c.date">
                                                <span class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-lg px-1 text-sm font-semibold tabular-nums" :class="c.date === today ? 'bg-blue-600 text-white' : (holidays[c.date] ? 'text-red-600' : isWeekend(c.date) || c.date < today ? 'text-gray-400' : 'text-gray-800 dark:text-gray-200')" x-text="c.day"></span>
                                                <span x-show="holidays[c.date]" class="min-w-0 grow truncate pt-1 text-[0.625rem] font-medium text-red-600" :title="holidays[c.date]" x-text="holidays[c.date]"></span>
                                                <span class="ml-auto flex shrink-0 items-center">
                                                    <span x-show="(events[c.date] || []).length" class="px-1 pt-0.5 text-[0.625rem] font-medium text-gray-400" :class="canEdit ? 'group-hover:hidden' : ''" x-text="(events[c.date] || []).length"></span>
                                                    <button type="button" x-show="canEdit" @click="addOnDay(c.date)" class="hidden h-6 w-6 rounded-md bg-blue-50 text-blue-600 group-hover:block" title="Add an activity on this day"><i class="fa-solid fa-plus text-[0.625rem]"></i></button>
                                                </span>
                                            </div>
                                            <template x-for="e in (c.date ? (events[c.date] || []).slice(0, weekStart ? undefined : 3) : [])" :key="e.key">
                                                <button type="button" @click="openItem(e)" :draggable="canEdit && e.state !== 'done'" @dragstart="dragStart($event, e)" @dragend="dragEnd()" class="mb-1 flex w-full items-start gap-1.5 whitespace-normal rounded-lg px-1.5 py-1 text-left text-[0.71875rem] leading-snug transition" :class="[chipCls(e.state), canEdit && e.state !== 'done' ? 'cursor-grab active:cursor-grabbing' : '']" :title="moveTip(e)"><i class="mt-[0.3125rem] h-1.5 w-1.5 shrink-0 rounded-full" :class="dotCls(e.state)"></i><span class="min-w-0 break-words" :class="weekStart ? '' : 'line-clamp-2'" x-text="e.name"></span><i x-show="e.reschedule_count" class="fa-solid fa-rotate ml-auto mt-0.5 shrink-0 text-[0.625rem] text-amber-600" aria-label="Rescheduled"></i></button>
                                            </template>
                                            <button type="button" x-show="!weekStart && c.date && (events[c.date] || []).length > 3" @click="pickDay(c.date)" class="rounded-md px-1.5 py-0.5 text-[0.6875rem] font-medium text-gray-500 transition hover:bg-gray-100 hover:text-blue-600 dark:hover:bg-white/10" x-text="'+' + ((events[c.date] || []).length - 3) + ' more'"></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                    </div>
                </div>
            </div>

        </div>

        {{-- the day picked in the calendar (or "+n more"): a pop up --}}
        <div x-show="selDay" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click.self="selDay = null" @keydown.escape.window="if (selDay && !modal.open) selDay = null">
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-slate-900" role="dialog" aria-modal="true">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10">
                    <div class="flex items-center gap-3.5">
                        <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl" :class="holidays[selDay] ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-gray-700 dark:bg-white/10 dark:text-gray-200'">
                            <b class="text-lg font-semibold leading-none" x-text="selDay ? +selDay.slice(8, 10) : ''"></b>
                            <span class="mt-0.5 text-[0.625rem] font-semibold uppercase leading-none" x-text="selDay ? monthNames[+selDay.slice(5, 7) - 1].slice(0, 3) : ''"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="text-base font-semibold text-gray-900 dark:text-gray-100" x-text="selDay ? new Date(selDay + 'T00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : ''"></p>
                            <p class="mt-0.5 text-xs text-gray-500">
                                <span x-text="(events[selDay] || []).length ? (events[selDay] || []).length + ((events[selDay] || []).length > 1 ? ' activities' : ' activity') : 'Nothing scheduled'"></span>
                                <span x-show="holidays[selDay]" class="ml-1.5 font-medium text-red-600" x-text="'· ' + holidays[selDay]"></span>
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" x-show="canEdit" @click="addOnDay(selDay)" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200"><i class="fa-solid fa-plus text-[0.625rem]"></i>Add activity</button>
                        <button type="button" @click="selDay = null" class="flex h-9 w-9 items-center justify-center rounded-xl text-gray-400 transition hover:bg-slate-100 hover:text-gray-700 dark:hover:bg-white/10" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
                <div class="overflow-y-auto px-3 py-3">
                    <p x-show="!(events[selDay] || []).length" class="rounded-xl border border-dashed border-gray-200 px-3 py-8 text-center text-sm text-gray-400 dark:border-white/10">Nothing scheduled on this day.</p>
                    <ul class="space-y-1">
                        <template x-for="e in (events[selDay] || [])" :key="e.key">
                            <li>
                                <button type="button" @click="openItem(e)" class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-slate-50 dark:hover:bg-white/[0.05]">
                                    <i class="h-2 w-2 shrink-0 rounded-full" :class="dotCls(e.state)"></i>
                                    <span class="min-w-0 grow">
                                        <span class="block text-sm font-medium leading-snug text-gray-800 dark:text-gray-100" x-text="e.name"></span>
                                        <span class="mt-0.5 block truncate text-xs text-gray-400" :title="e.path" x-text="shortPath(e.path)"></span>
                                    </span>
                                    <span class="shrink-0 rounded-md px-2 py-1 text-xs font-medium" :class="stateCls(e.state)" x-text="stateText(e)"></span>
                                    <i class="fa-solid fa-chevron-right shrink-0 text-[0.625rem] text-gray-300 transition group-hover:text-gray-500"></i>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Outstanding / Upcoming / Done / Unscheduled lists --}}
        <div x-show="tab !== 'plan'" class="overflow-x-auto rounded-b-xl">
            <p x-show="!list.length && !loading" class="p-8 text-center text-sm text-gray-500" x-text="emptyText"></p>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    <style>
        /* rich text (Quill) in the dialog forms, and how saved rich text is shown */
        .ap-rich .ql-toolbar.ql-snow { border: 1px solid #e2e8f0; border-radius: .75rem .75rem 0 0; background: #f8fafc; padding: .375rem .5rem; }
        .ap-rich .ql-container.ql-snow { border: 1px solid #e2e8f0; border-top: 0; border-radius: 0 0 .75rem .75rem; font-family: inherit; font-size: .875rem; background: #f8fafc; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ap-rich .ql-editor { min-height: 7rem; max-height: 16rem; overflow-y: auto; padding: .625rem .875rem; line-height: 1.5; }
        .ap-rich .ql-editor.ql-blank::before { color: #94a3b8; font-style: normal; left: .875rem; }
        .ap-rich:focus-within .ql-container.ql-snow { background: #fff; border-color: #3b82f6; }
        .ap-rich:focus-within .ql-toolbar.ql-snow { border-color: #3b82f6; }
        .dark .ap-rich .ql-toolbar.ql-snow, .dark .ap-rich .ql-container.ql-snow { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .1); color: #e2e8f0; }
        .dark .ap-rich .ql-snow .ql-stroke { stroke: #94a3b8; } .dark .ap-rich .ql-snow .ql-fill { fill: #94a3b8; }
        .ap-out p { margin: 0; } .ap-out p + p { margin-top: .25rem; }
        .ap-out ol, .ap-out ul { margin: .25rem 0; padding-left: 1.25rem; }
        .ap-out li { display: list-item; list-style-type: decimal; } .ap-out ul li, .ap-out li[data-list="bullet"] { list-style-type: disc; } .ap-out li[data-list="ordered"] { list-style-type: decimal; }
        .ap-out a { color: #2563eb; text-decoration: underline; }
        /* dialog forms: flat, roomy fields with a soft focus ring, buttons in one footer row */
        .ap-modal form > div > label:first-child { display: block; margin-bottom: .375rem; font-size: .75rem; font-weight: 600; color: #475569; }
        .ap-modal form input[type=text], .ap-modal form input[type=date], .ap-modal form select, .ap-modal form textarea { width: 100%; border: 1px solid #e2e8f0; background-color: #f8fafc; border-radius: .75rem; font-size: .875rem; color: #0f172a; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ap-modal form input[type=text], .ap-modal form input[type=date], .ap-modal form select { height: 2.75rem; padding: 0 .875rem; }
        .ap-modal form textarea { padding: .625rem .875rem; line-height: 1.5; resize: vertical; }
        .ap-modal form input::placeholder, .ap-modal form textarea::placeholder { color: #94a3b8; }
        .ap-modal form input:focus, .ap-modal form select:focus, .ap-modal form textarea:focus { outline: none; background-color: #fff; border-color: #3b82f6; box-shadow: 0 0 0 3px rgb(59 130 246 / .15); }
        .ap-modal form > div:last-child { margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; }
        .ap-modal form > div:last-child > button { height: 2.5rem; border-radius: .75rem; padding: 0 1.25rem; font-size: .875rem; font-weight: 600; transition: background-color .15s, opacity .15s; }
        .ap-modal form > div:last-child > button[type=button] { border-color: transparent; background: #f1f5f9; color: #475569; }
        .ap-modal form > div:last-child > button[type=button]:hover { background: #e2e8f0; }
        .ap-modal form > .ap-note { border-radius: .75rem; background: #f8fafc; padding: .75rem .875rem; font-size: .8125rem; line-height: 1.5; color: #64748b; }
        .dark .ap-modal form input[type=text], .dark .ap-modal form input[type=date], .dark .ap-modal form select, .dark .ap-modal form textarea { border-color: rgb(255 255 255 / .1); background-color: rgb(255 255 255 / .04); color: #e2e8f0; }
        .dark .ap-modal form > div > label:first-child { color: #94a3b8; }
        .dark .ap-modal form > div:last-child { border-color: rgb(255 255 255 / .08); }
        .dark .ap-modal form > div:last-child > button[type=button] { background: rgb(255 255 255 / .08); color: #cbd5e1; }
        .dark .ap-modal form > .ap-note { background: rgb(255 255 255 / .04); color: #94a3b8; }
        .ap-dt { font-size: .875rem; }
        .ap-dt .ap-top, .ap-dt .ap-bottom { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; font-size: .8125rem; color: #6b7280; }
        .ap-dt .ap-top { margin-bottom: 1rem; } .ap-dt .ap-bottom { margin-top: 1rem; }
        .ap-dt .dataTables_length, .ap-dt .dataTables_filter, .ap-dt .dataTables_info, .ap-dt .dataTables_paginate { margin: 0 !important; padding: 0 !important; float: none !important; }
        .ap-dt .dataTables_length select { height: 2.25rem; margin: 0 .4rem; padding: 0 1.5rem 0 .6rem; border: 1px solid #e5e7eb; border-radius: .5rem; background-color: #fff; color: #374151; font-size: .875rem; outline: none; }
        .ap-dt .dataTables_filter label { position: relative; display: block; }
        .ap-dt .dataTables_filter input { width: 22rem; max-width: 100%; height: 2.25rem; margin: 0 !important; padding: 0 .75rem 0 2.1rem; border: 1px solid #e5e7eb; border-radius: .5rem; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='%239ca3af' stroke-width='2' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E") no-repeat .7rem center; font-size: .875rem; color: #374151; outline: none; }
        .ap-dt .dataTables_filter input:focus, .ap-dt .dataTables_length select:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96, 165, 250, .15); }
        .ap-dt table.dataTable { width: 100% !important; margin: 0 !important; border-collapse: separate; border-spacing: 0; }
        .ap-dt table.dataTable thead th { padding: .5rem .875rem; border-bottom: 1px solid #eef0f3; background: #fafafa; font-size: .6875rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #9ca3af; text-align: left !important; white-space: nowrap; }
        .ap-dt table.dataTable thead th:first-child { border-radius: .5rem 0 0 .5rem; } .ap-dt table.dataTable thead th:last-child { border-radius: 0 .5rem .5rem 0; }
        .ap-dt table.dataTable tbody td { padding: .75rem .875rem; border-bottom: 1px solid #f3f4f6; vertical-align: middle; text-align: left !important; background: transparent; }
        .ap-dt table.dataTable tbody tr:hover td { background: #f8fafc; }
        .ap-dt table.dataTable.no-footer { border-bottom: 0; }
        .ap-dt td.ap-act { width: 100%; max-width: 0; }
        .ap-dt td.ap-act .ap-name { padding: 0; border: 0; background: none; cursor: pointer; display: block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; color: #1f2937; text-align: left; }
        .ap-dt td.ap-act .ap-name:hover { color: #2563eb; }
        .ap-dt td.ap-act .ap-meta { display: flex; align-items: center; gap: .5rem; margin-top: .125rem; font-size: .75rem; color: #9ca3af; }
        .ap-dt td.ap-act .ap-path { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ap-dt td.ap-act .ap-moved { flex: none; padding: 0 .375rem; border-radius: .25rem; background: #fffbeb; color: #b45309; font-size: .6875rem; font-weight: 500; }
        .ap-dt td.ap-pic { white-space: nowrap; color: #6b7280; }
        .ap-dt td.ap-date { white-space: nowrap; }
        .ap-dt .ap-date-v { display: block; color: #374151; font-variant-numeric: tabular-nums; }
        .ap-dt .ap-chip { display: inline-flex; align-items: center; gap: .3rem; margin-top: .25rem; padding: .25rem .875rem; border-radius: 999px; font-size: .9375rem; font-weight: 500; white-space: nowrap; }
        .ap-dt .ap-chip::before { content: ""; width: .375rem; height: .375rem; border-radius: 50%; background: currentColor; }
        .ap-dt td.ap-appr { white-space: nowrap; }
        .ap-dt .ap-appr-ok { background: #dcfce7; color: #15803d; }
        .ap-dt .ap-appr-wait { background: #fef3c7; color: #92400e; }
        .ap-dt .ap-appr-no { display: block; margin-top: .375rem; font-family: ui-monospace, monospace; font-size: .9375rem; color: #6b7280; }
        .ap-dt .ap-appr-no:hover { color: #2563eb; text-decoration: underline; }
        .ap-dt .ap-appr-none { color: #9ca3af; }
        .ap-dt td.ap-btns { white-space: nowrap; }
        .ap-dt .ap-btns-in { display: flex; align-items: center; justify-content: flex-end; gap: .25rem; }
        .ap-dt .ap-btn { padding: .3125rem .625rem; border: 1px solid transparent; border-radius: .5rem; background: transparent; font-size: .75rem; font-weight: 500; color: #6b7280; line-height: 1; cursor: pointer; transition: background .15s, color .15s, border-color .15s; }
        .ap-dt .ap-btn:hover { background: #f3f4f6; color: #2563eb; }
        .ap-dt .ap-btn-line { border-color: #e5e7eb; color: #374151; } .ap-dt .ap-btn-line:hover { border-color: #93c5fd; background: #fff; }
        .ap-dt .ap-btn-done { border-color: #bbf7d0; background: #f0fdf4; color: #15803d; } .ap-dt .ap-btn-done:hover { background: #16a34a; border-color: #16a34a; color: #fff; }
        .ap-dt .dataTables_paginate .paginate_button { min-width: 2rem; margin: 0 .0625rem !important; padding: .375rem .625rem !important; border: 0 !important; border-radius: .5rem !important; background: transparent !important; box-shadow: none !important; font-size: .8125rem; color: #4b5563 !important; }
        .ap-dt .dataTables_paginate .paginate_button:hover { background: #f3f4f6 !important; color: #2563eb !important; }
        .ap-dt .dataTables_paginate .paginate_button.current, .ap-dt .dataTables_paginate .paginate_button.current:hover { background: #2563eb !important; color: #fff !important; font-weight: 600; }
        .ap-dt .dataTables_paginate .paginate_button.disabled, .ap-dt .dataTables_paginate .paginate_button.disabled:hover { opacity: .35; background: transparent !important; color: #6b7280 !important; cursor: default; }
        /* the global DataTables skin (layouts/datatable) centres / caps cells: force left alignment and full width for this list */
        .ap-dt table.dataTable tbody td, .ap-dt table.dataTable tbody td * { text-align: left !important; }
        .ap-dt table.dataTable tbody td.ap-act { display: table-cell !important; width: 100% !important; max-width: 0 !important; justify-items: start !important; line-height: 1.4 !important; font-size: .875rem !important; }
        .ap-dt table.dataTable tbody td.ap-act .ap-name { width: auto !important; margin: 0 !important; justify-content: flex-start !important; }
        .ap-dt table.dataTable tbody td.ap-act .ap-meta { justify-content: flex-start !important; }
        .ap-dt table.dataTable tbody td.ap-pic, .ap-dt table.dataTable tbody td.ap-date, .ap-dt table.dataTable tbody td.ap-appr, .ap-dt table.dataTable tbody td.ap-btns { max-width: none !important; line-height: 1.4 !important; font-size: .875rem !important; white-space: nowrap !important; }
        .ap-dt table.dataTable tbody td.ap-btns .ap-btns-in { justify-content: flex-end !important; }

        .ap-menu-btn { display: inline-flex; align-items: center; gap: .375rem; } .ap-menu-btn svg { transition: transform .15s; } .ap-menu-btn.open svg { transform: rotate(180deg); }
        .ap-pop { position: fixed; z-index: 60; min-width: 10rem; padding: .25rem; border: 1px solid #e5e7eb; border-radius: .625rem; background: #fff; box-shadow: 0 8px 24px rgba(15, 23, 42, .12); }
        .ap-pop button { display: block; width: 100%; padding: .5rem .75rem; border: 0; border-radius: .5rem; background: none; text-align: left; font-size: .8125rem; font-weight: 500; color: #374151; cursor: pointer; }
        .ap-pop button:hover { background: #f3f4f6; color: #2563eb; } .ap-pop button.ap-pop-done { color: #15803d; } .ap-pop button.ap-pop-done:hover { background: #f0fdf4; color: #15803d; }
        .ap-dt table.dataTable thead th.ap-btns { text-align: right !important; padding-right: 1.25rem; }
        .ap-dt .dataTables_empty { padding: 2rem !important; text-align: center !important; color: #9ca3af; }
        .ap-dt table.dataTable thead .sorting:before, .ap-dt table.dataTable thead .sorting:after { opacity: .25; }
    </style>
            {{-- DataTables owns this table (search, show entries, paging); Alpine skips it --}}
            <div x-show="list.length" class="px-4 pb-3 pt-3"><div x-ignore class="ap-dt">
                <table id="apTable" class="w-full text-sm"></table></div>
            </div>
        </div>

        </div>

        {{-- Item dialog: details and every action (add, edit, reschedule, done, reopen, cancel, history) --}}
        <div x-show="modal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="if (!(window.Swal && Swal.isVisible())) { menu ? menu = null : closeModal() }">
            <div class="ap-modal max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-7 shadow-xl dark:bg-[#0f172a]" @click="menu = null" @click.outside="if (!$event.target.closest('.swal2-container')) { menu ? menu = null : closeModal() }" @scroll="menu = null">
                <div class="mb-5 flex items-start justify-between gap-3.5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-lg" :class="modeStyle.cls"><i class="fa-solid" :class="modeStyle.icon"></i></span>
                    <div class="min-w-0 grow">
                        {{-- the path (Target > Sub target ...) sits above the name so you see where the item is --}}
                        <p x-show="modal.mode === 'view'" class="mb-0.5 line-clamp-1 text-xs font-medium text-gray-400" x-text="modalSub" :title="modalSub"></p>
                        <h3 class="text-xl font-semibold leading-snug tracking-tight text-gray-900 dark:text-gray-100" x-text="modalTitle"></h3>
                        <span x-show="modal.mode === 'view' && modal.item && modal.item.leaf" class="mt-1.5 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="modal.item ? stateCls(pickedDate ? pickedDate.state : modal.item.state) : ''"><i class="h-1.5 w-1.5 rounded-full bg-current"></i><span x-text="modal.item ? (pickedDate ? dateText(pickedDate) : stateText(modal.item)) : ''"></span></span>
                        <p x-show="modal.mode !== 'view'" class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-400" x-text="modalSub" :title="modalSub"></p>
                    </div>
                    <button type="button" @click="closeModal()" class="-mr-1 h-8 w-8 shrink-0 rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10" title="Close"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <p x-show="modal.error" class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" x-text="modal.error"></p>

                {{-- details --}}
                <div x-show="modal.mode === 'view' && modal.item" class="space-y-2 text-sm">
                    <template x-if="modal.item">
                        <div class="space-y-3">
                            <div class="mb-1 flex divide-x divide-gray-100 overflow-hidden rounded-xl border border-gray-200 dark:divide-white/10 dark:border-white/10">
                                <div class="min-w-0 flex-1 px-4 py-3">
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Person in charge</p>
                                    <div class="mt-1 flex items-center gap-2">
                                        <span class="min-w-0 truncate text-sm font-semibold" :class="(modal.item.pic_name || modal.item.pic) ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400'" x-text="modal.item.pic_name || modal.item.pic || 'Not assigned'"></span>
                                        <button type="button" x-show="canEdit && !(modal.item.pic_name || modal.item.pic)" @click="setMode('edit')" class="inline-flex h-6 shrink-0 items-center gap-1 rounded-md border border-gray-200 bg-white px-2 text-[0.6875rem] font-semibold text-gray-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-300"><i class="fa-solid fa-user-plus text-[0.5625rem]"></i>Assign</button>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1 px-4 py-3">
                                    <div class="flex items-center justify-between">
                                        <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Progress</p>
                                        <b class="text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="progress_(modal).pct + '%'"></b>
                                    </div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10"><div class="h-full rounded-full bg-green-500 transition-all" :style="'width:' + progress_(modal).pct + '%'"></div></div>
                                    <p class="mt-1.5 truncate text-xs text-gray-500" x-text="progress_(modal).text"></p>
                                </div>
                                <div x-show="!modal.item.leaf" class="min-w-0 flex-1 px-4 py-3">
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Status</p>
                                    <p class="mt-1 text-sm font-semibold" :class="modal.sum && modal.sum.late ? 'text-red-600' : 'text-green-600'" x-text="modal.sum && modal.sum.late ? modal.sum.late + ' outstanding' : 'On track'"></p>
                                </div>
                            </div>
                            {{-- a target / sub target: everything under it, click one to open it --}}
                            <div x-show="!modal.item.leaf">
                                <div class="flex items-center justify-between pb-2 pt-1">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Sub items <span class="font-normal text-gray-400" x-text="subTree.length"></span></span>
                                </div>
                                <ul class="max-h-72 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-200 dark:divide-white/5 dark:border-white/10">
                                    <template x-for="r in subTree" :key="r.item.id">
                                        <li>
                                            <button type="button" @click="openItem(r.item)" class="flex w-full items-start gap-2 py-2.5 pr-3 text-left transition hover:bg-slate-50 dark:hover:bg-white/[0.04]" :style="'padding-left:' + (12 + r.rel * 18) + 'px'">
                                                <span class="min-w-0 grow">
                                                    <span class="block text-sm" :class="r.item.leaf ? 'text-gray-700 dark:text-gray-300' : 'font-semibold text-gray-900 dark:text-gray-100'"><span class="mr-1 text-gray-400" x-text="r.num"></span><span x-text="r.item.name"></span></span>
                                                    <span class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-gray-500">
                                                        <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="r.pct + '%'"></b>
                                                        <span x-text="'(' + r.sum.done + '/' + r.sum.total + ')'"></span>
                                                        <span x-show="r.item.leaf" class="rounded px-1.5 py-px text-[0.6875rem] font-medium" :class="stateCls(r.item.state)" x-text="leafInfo(r.item)"></span>
                                                        <span x-show="!r.item.leaf && r.sum.late" class="font-medium text-red-600" x-text="r.sum.late + ' late'"></span>
                                                    </span>
                                                </span>
                                                <i class="fa-solid fa-chevron-right mt-1.5 text-[0.625rem] text-gray-300"></i>
                                            </button>
                                        </li>
                                    </template>
                                    <li x-show="!subTree.length" class="px-4 py-5 text-center text-sm text-gray-400">No sub items yet.</li>
                                </ul>
                            </div>
                            {{-- every planned date of the activity: each one is updated, rescheduled and marked done on its own --}}
                            <div x-show="modal.item.leaf">
                                <div class="flex items-center justify-between pb-2 pt-1">
                                    <span x-show="!pickedDate" class="text-sm font-semibold text-gray-800 dark:text-gray-100">Planned dates</span>
                                    {{-- opened from one date: that date, and the activity's other dates --}}
                                    <div x-show="pickedDate" class="flex gap-0.5 rounded-lg bg-slate-100 p-1 dark:bg-white/[0.05]" role="tablist">
                                        <button type="button" role="tab" @click="modal.dtab = 'this'; menu = null" :aria-selected="modal.dtab === 'this'" class="h-7 rounded-md px-3 text-xs font-medium transition" :class="modal.dtab === 'this' ? 'bg-white text-blue-600 shadow-sm dark:bg-white/10' : 'text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'" x-text="pickedDate ? fmt(pickedDate.plan_date) : ''"></button>
                                        <button type="button" role="tab" @click="modal.dtab = 'others'; menu = null" :aria-selected="modal.dtab === 'others'" class="h-7 rounded-md px-3 text-xs font-medium transition" :class="modal.dtab === 'others' ? 'bg-white text-blue-600 shadow-sm dark:bg-white/10' : 'text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'">Other dates <span class="text-gray-400" x-text="pickedDate ? modal.item.dates.length - 1 : ''"></span></button>
                                    </div>
                                    <button type="button" x-show="canEdit" @click="setMode('adddate')" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200"><i class="fa-solid fa-plus text-[0.625rem]"></i>Add date</button>
                                </div>
                                <p x-show="!modal.item.dates.length" class="rounded-xl border border-dashed border-gray-200 px-3 py-4 text-center text-sm text-gray-400 dark:border-white/10">No date yet.</p>
                                <p x-show="pickedDate && modal.dtab === 'others' && modal.item.dates.length === 1" class="rounded-xl border border-dashed border-gray-200 px-3 py-4 text-center text-sm text-gray-400 dark:border-white/10">This activity has no other date.</p>
                                <ul class="space-y-1.5">
                                    <template x-for="d in shownDates" :key="d.id">
                                        <li class="flex flex-wrap items-center gap-x-3 rounded-xl border border-gray-200 px-2.5 py-2.5 dark:border-white/10">
                                            <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-lg" :class="stateCls(d.state)">
                                                <b class="text-base font-semibold leading-none" x-text="+d.plan_date.slice(8, 10)"></b>
                                                <span class="mt-0.5 text-[0.5625rem] font-semibold uppercase leading-none" x-text="monthNames[+d.plan_date.slice(5, 7) - 1].slice(0, 3)"></span>
                                            </span>
                                            <span class="min-w-0 grow basis-0">
                                                <span class="block text-sm font-medium text-gray-800 dark:text-gray-100" x-text="fmt(d.plan_date)"></span>
                                                <span class="block break-words text-xs text-gray-500" x-text="(d.state === 'done' ? 'Done ' + fmt(d.done_date) + (d.done_remark ? ' · ' + plain(d.done_remark) : '') : dateText(d)) + (d.reschedule_count ? ' · moved ' + d.reschedule_count + '×' : '')"></span>
                                                <span x-show="d.returned && d.returned.reason" class="block break-words text-xs" :class="d.returned?.status === 'R' ? 'text-red-600' : 'text-orange-600'" x-text="d.returned ? (d.returned.by ? d.returned.by + ': ' : '') + (d.returned.reason || '') : ''"></span>
                                            </span>
                                            <span x-show="canEdit" class="flex shrink-0 items-center gap-1">
                                                <button type="button" x-show="d.state !== 'done' || d.returned?.status === 'D'" @click.stop="runMenu('done', d)" class="h-8 rounded-lg border border-green-600 bg-green-600 px-3.5 text-xs font-semibold text-white transition hover:bg-green-700" x-text="d.returned ? 'Edit & resubmit' : 'Done'"></button>
                                                <button type="button" x-show="d.state !== 'done'" @click.stop="runMenu('reschedule', d)" class="h-8 rounded-lg border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-transparent dark:text-gray-200">Reschedule</button>
                                                <button type="button" x-show="d.state === 'done' && !d.locked" @click.stop="runMenu('reopen', d)" class="h-8 rounded-lg border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-transparent dark:text-gray-200">Reopen</button>
                                                <button type="button" x-show="d.state !== 'done'" @click.stop="toggleMenu($event, d)" class="h-8 w-8 rounded-lg border border-gray-200 text-gray-500 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:text-gray-300" title="More"><i class="fa-solid fa-ellipsis"></i></button>
                                            </span>
                                            {{-- approval document: the whole row is the button --}}
                                            <a x-show="apprOf(d)" :href="apprOf(d) ? '/viewaction-plan/' + apprOf(d).eid : '#'" target="_blank" @click.stop title="Open the approval document" class="group mt-2.5 flex basis-full items-center gap-2.5 rounded-lg bg-slate-50 py-1.5 pl-3 pr-1.5 text-xs transition hover:bg-slate-100 dark:bg-white/[0.04] dark:hover:bg-white/[0.08]">
                                                <i class="fa-regular fa-file-lines text-gray-400"></i>
                                                <span class="font-semibold tabular-nums text-gray-800 dark:text-gray-100" x-text="apprOf(d)?.no"></span>
                                                <span class="rounded-full px-2 py-0.5 text-[0.625rem] font-semibold" :class="apprOf(d)?.cls" x-text="apprOf(d)?.label"></span>
                                                <span class="ml-auto inline-flex h-7 items-center gap-1.5 rounded-md border border-gray-200 bg-white px-3 font-semibold text-gray-700 transition group-hover:border-blue-300 group-hover:text-blue-600 dark:border-white/10 dark:bg-transparent dark:text-gray-200">View<i class="fa-solid fa-arrow-up-right-from-square text-[0.5625rem]"></i></span>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                                <ul x-show="modal.history" x-ref="history" class="space-y-1.5 text-xs text-gray-600">
                                    <template x-for="h in (modal.history || [])" :key="h.created_at + h.action">
                                        <li class="rounded bg-slate-50 px-2 py-1.5">
                                            <span class="font-semibold" x-text="h.action"></span>
                                            <span x-show="histText(h)" x-text="' · ' + histText(h)"></span>
                                            <span x-show="h.remark" class="ap-out mt-1 block text-gray-700" x-html="rich(h.remark)"></span>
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
                            {{-- footer: stays at the bottom of the dialog while the dates scroll --}}
                            <div x-show="canEdit || modal.item.leaf" class="sticky -bottom-7 z-10 -mx-7 -mb-7 flex flex-wrap items-center gap-2 rounded-b-2xl border-t border-gray-100 bg-white px-7 py-3.5 dark:border-white/10 dark:bg-[#0f172a]">
                                <button type="button" x-show="canEdit && !(modal.item.dates || []).some(d => d.state === 'done') && (modal.item.depth || 1) < maxDepth" @click="openAdd(modal.item)" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200"><i class="fa-solid fa-plus text-[0.625rem]"></i>Sub item</button>
                                <button type="button" x-show="canEdit" @click="setMode('edit')" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200"><i class="fa-solid fa-pen text-[0.625rem]"></i>Edit</button>
                                <span x-show="canEdit" class="relative" @click.outside="modal.more = false">
                                    <button type="button" @click.stop="modal.more = !modal.more" class="flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-300" title="More"><i class="fa-solid fa-ellipsis"></i></button>
                                    <div x-show="modal.more" x-cloak class="absolute bottom-full left-0 mb-1 w-40 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-[#111a2e]">
                                        <button type="button" @click="modal.more = false; setMode('cancel')" class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm text-red-600 transition hover:bg-red-50 dark:hover:bg-white/[0.06]"><i class="fa-solid fa-trash-can w-4 text-center text-xs"></i>Cancel item</button>
                                    </div>
                                </span>
                                <button type="button" x-show="modal.item.leaf" @click="loadHistory()" class="ml-auto inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200"><i class="fa-solid fa-clock-rotate-left mr-1.5 text-[0.625rem]"></i><span x-text="modal.history ? 'Hide history' : 'Show history'"></span></button>
                            </div>
                        </div>
                    </template>
                </div>

                <template x-if="menu">
                    <div class="fixed z-[60] w-44 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-[#111a2e]" :style="'top:' + menu.top + 'px;left:' + menu.left + 'px'" @click.stop>
                        <template x-for="a in menuItems(menu.date)" :key="a.key">
                            <button type="button" @click="runMenu(a.key, menu.date)" class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm transition hover:bg-slate-50 dark:hover:bg-white/[0.06]" :class="a.cls"><i class="fa-solid w-4 text-center text-xs" :class="a.icon"></i><span x-text="a.label"></span></button>
                        </template>
                    </div>
                </template>

                {{-- add / edit --}}
                <form x-show="modal.mode === 'add' || modal.mode === 'edit'" @submit.prevent="submit()" class="space-y-4">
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
                    <div x-show="modal.mode === 'edit' && modal.item && modal.item.leaf && (modal.item.dates || []).length">
                        <label class="mb-1 block text-xs font-medium text-gray-600">Planned dates <span class="font-normal text-gray-400">(<span x-text="(modal.item.dates || []).length"></span>)</span></label>
                        <div class="flex max-h-28 flex-wrap gap-1.5 overflow-y-auto">
                            <template x-for="d in (modal.item.dates || [])" :key="d.id">
                                <span class="inline-flex h-7 items-center rounded-md px-2 text-xs font-medium" :class="stateCls(d.state)" x-text="fmt(d.plan_date)"></span>
                            </template>
                        </div>
                        <p class="mt-1 text-xs text-gray-400">To move or finish a date, close this and use Reschedule / Done on that date.</p>
                    </div>
                    <div x-show="modal.mode === 'add' || (modal.mode === 'edit' && modal.item && modal.item.leaf)">
                        <label class="mb-1 block text-xs font-medium text-gray-600"><span x-text="modal.mode === 'edit' ? 'Add more dates' : 'Planned dates'"></span> <span class="font-normal text-gray-400">(one or more)</span></label>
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
                <form x-show="modal.mode === 'reschedule'" @submit.prevent="submit()" class="space-y-4">
                    <p class="ap-note" x-show="modalOcc">Now planned on <b class="text-gray-800 dark:text-gray-100" x-text="modalOcc ? fmt(modalOcc.plan_date) : ''"></b>.</p>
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
                <form x-show="modal.mode === 'adddate'" @submit.prevent="submit()" class="space-y-4">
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
                <form x-show="modal.mode === 'update'" @submit.prevent="submit()" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Description (required)</label>
                        @include('pages.opnonteknik.partials.action-plan-rich', ['placeholder' => 'What has been done so far?'])
                    </div>
                    @include('pages.opnonteknik.partials.action-plan-files')
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60" x-text="modal.busy ? 'Uploading...' : 'Save update'"></button>
                    </div>
                </form>

                {{-- done --}}
                <form x-show="modal.mode === 'done'" @submit.prevent="submit()" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Done on</label>
                        <input type="date" x-model="f.done_date" :max="today" class="h-10 w-full rounded-lg border border-gray-200 px-3 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Description (required)</label>
                        @include('pages.opnonteknik.partials.action-plan-rich', ['placeholder' => 'What was done?'])
                    </div>
                    @include('pages.opnonteknik.partials.action-plan-files')
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-green-600 px-5 text-sm font-medium text-white hover:bg-green-500 disabled:opacity-60" x-text="modal.busy ? 'Uploading...' : 'Mark done'"></button>
                    </div>
                </form>

                {{-- reopen --}}
                <form x-show="modal.mode === 'reopen'" @submit.prevent="submit()" class="space-y-4">
                    <p class="ap-note">This puts the activity back to open. If its date has passed it will show as outstanding.</p>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Remark</label>
                        <textarea x-model="f.remark" rows="2" maxlength="1000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:bg-white/[0.04]"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Reopen</button>
                    </div>
                </form>

                {{-- move under another parent --}}
                <form x-show="modal.mode === 'move'" @submit.prevent="submit()" class="space-y-4">
                    <p class="ap-note">Now under <b class="text-gray-800 dark:text-gray-100" x-text="modal.item && modal.item.parent_id && byId[modal.item.parent_id] ? byId[modal.item.parent_id].name : 'Top level'"></b>. It goes last in the new place, together with everything under it.</p>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Move under</label>
                        <select x-model="f.moveTo">
                            <option value="__" disabled>Choose the new place…</option>
                            <template x-for="o in moveTargets" :key="o.id"><option :value="o.id" :disabled="o.current" x-text="o.label"></option></template>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="setMode('view')" class="h-9 rounded-lg border border-gray-200 px-4 text-sm">Back</button>
                        <button type="submit" :disabled="modal.busy" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Move</button>
                    </div>
                </form>

                {{-- cancel --}}
                <form x-show="modal.mode === 'cancel'" @submit.prevent="submit()" class="space-y-4">
                    <p class="ap-note !bg-red-50 !text-red-700">Cancel this item<span x-show="modal.item && !modal.item.leaf"> and everything under it</span>? It disappears from the plan. This is not possible when something under it is already done.</p>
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
            let apDt = null, apSig = "", quills = []; // quills: the Description editors of the update / done forms // DataTable lives outside Alpine reactivity
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const fmt = d => d ? d.slice(8, 10) + ' ' + MONTHS[+d.slice(5, 7) - 1] + ' ' + d.slice(0, 4) : '';
            const utc = d => Date.UTC(+d.slice(0, 4), +d.slice(5, 7) - 1, +d.slice(8, 10));
            const diff = (a, b) => Math.round((utc(a) - utc(b)) / 864e5);

            return {
                companies: cfg.companies, departments: cfg.departments, today: cfg.today, maxDepth: cfg.maxDepth, urlItem: cfg.urlItem,
                cpny: cfg.companies.length ? cfg.companies[0].cpny_id : '', dept: cfg.departments.length ? cfg.departments[0].id : '', year: cfg.year, years: [],
                calMonth: null, weekStart: null, selDay: null, events: {}, focus: null, byId: {}, holidays: {}, picOptions: [], picKey: '', fPic: '', onlyLate: false, dragId: null, dragDate: null, loadedYear: null,
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                weekdays: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
                tab: 'plan', loading: false, items: [], counts: { plan: 0, outstanding: 0, upcoming: 0, done: 0, revise: 0, reject: 0, unscheduled: 0, total: 0 },
                rows: [], collapsed: {}, sums: {}, fmt, nums: {}, rowMenu: null, treeQ: '', onlyNoDate: false, noDateCount: 0, treeOpen: localStorage.getItem('apTree') !== '0',
                occs: [], occByDid: {},
                menu: null, modal: { open: false, mode: 'view', item: null, did: null, sum: null, parent: null, error: '', busy: false, history: null, more: false },
                f: { name: '', pic: '', dates: [''], plan_date: '', done_date: '', remark: '', files: [], moveTo: '__' },
                tabs: [{ key: 'plan', label: 'Plan' }, { key: 'outstanding', label: 'Outstanding' }, { key: 'upcoming', label: 'Upcoming' }, { key: 'done', label: 'Done' }, { key: 'revise', label: 'Revise' }, { key: 'reject', label: 'Reject' }, { key: 'unscheduled', label: 'Not scheduled' }],

                setTab(key) { this.tab = key; },
                init() { this.restorePick(); this.load(); for (const k of ['list', 'tab', 'canEdit']) this.$watch(k, () => this.$nextTick(() => this.renderDt())); },
                /** Company / department / year are remembered in this tab (shared with the Import page), so the URL stays clean. */
                restorePick() {
                    let p = {};
                    try { p = JSON.parse(sessionStorage.getItem('actionPlanPick')) || {}; } catch (e) {}
                    if (this.companies.some(c => c.cpny_id === p.cpny)) this.cpny = p.cpny;
                    if (this.departments.some(d => d.id === p.dept)) this.dept = p.dept;
                    if (p.year) this.year = +p.year;
                },
                savePick() { sessionStorage.setItem('actionPlanPick', JSON.stringify({ cpny: this.cpny, dept: this.dept, year: this.year })); },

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
                    const back = { revise: 'D', reject: 'R' }[this.tab];
                    const rows = this.occs.filter(o => back ? o.returned?.status === back : o.state === this.tab);
                    if (this.tab === 'done') return rows.sort((a, b) => (b.done_date || '').localeCompare(a.done_date || ''));
                    return rows.sort((a, b) => (a.plan_date || '').localeCompare(b.plan_date || ''));
                },
                /** The lists are a DataTable (search, show entries, paging); rebuilt only when the tab or edit rights change, otherwise refilled in place so the page stays. */
                /** Saved description -> safe html. Server already cleaned new ones; this also copes with old plain text and keeps only simple tags. */
                rich(s) {
                    s = String(s ?? '');
                    if (!/<\/?[a-z][^>]*>/i.test(s)) return this.esc(s).replace(/\n/g, '<br>');
                    const ok = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'OL', 'UL', 'LI', 'A']);
                    const out = n => [...n.childNodes].map(c => {
                        if (c.nodeType === 3) return this.esc(c.textContent);
                        if (c.nodeType !== 1) return '';
                        const t = c.tagName;
                        if (!ok.has(t)) return out(c);
                        if (t === 'BR') return '<br>';
                        const tag = t.toLowerCase();
                        let at = '';
                        if (t === 'A' && /^(https?:|mailto:)/i.test(c.getAttribute('href') || '')) at = ' href="' + this.esc(c.getAttribute('href')) + '" target="_blank" rel="noopener noreferrer"';
                        if (t === 'LI' && /^(bullet|ordered)$/.test(c.getAttribute('data-list') || '')) at = ' data-list="' + c.getAttribute('data-list') + '"';
                        return '<' + tag + at + '>' + out(c) + '</' + tag + '>';
                    }).join('');
                    return out(new DOMParser().parseFromString('<body>' + s, 'text/html').body);
                },
                plain(s) { return new DOMParser().parseFromString(this.rich(s).replace(/<\/(p|li)>/g, ' </$1>').replace(/<br>/g, ' '), 'text/html').body.textContent.replace(/\s+/g, ' ').trim(); },
                /** Turns an empty box into a Quill editor that keeps f.remark in step (html, or empty when there is no text). */
                mountQuill(el, placeholder) {
                    if (!window.Quill || el._q) return;
                    const q = new Quill(el, { theme: 'snow', placeholder, modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'clean']] } });
                    q.on('text-change', () => { this.f.remark = q.getText().trim() === '' ? '' : q.root.innerHTML; });
                    el._q = q; quills.push(q);
                },
                esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); },
                renderDt() {
                    if (this.tab === 'plan' || !window.jQuery || !jQuery.fn.dataTable) return;
                    const data = this.list;
                    if (!data.length) return;
                    const sig = this.tab + '|' + this.canEdit, done = this.tab === 'done', $t = jQuery('#apTable');
                    if (apDt && apSig !== sig) { apDt.destroy(); $t.empty(); apDt = null; }
                    if (apDt) { apDt.clear().rows.add(data).draw(false); apDt.columns.adjust(); return; }
                    apSig = sig;
                    const btn = (act, label, cls) => '<button type="button" data-act="' + act + '" class="ap-btn ' + cls + '">' + label + '</button>';
                    const cols = [
                        { title: 'Activity', data: null, className: 'ap-act', render: (d, t, i) => {
                            if (t !== 'display') return t === 'sort' ? i.name : [i.name, i.path, i.pic_name, i.pic].join(' ');
                            return '<button type="button" data-act="view" class="ap-name" title="' + this.esc(i.name) + '">' + this.esc(i.name) + '</button>'
                                + '<div class="ap-meta">' + (i.path ? '<span class="ap-path" title="' + this.esc(i.path) + '">' + this.esc(this.pathShort(i.path)) + '</span>' : '')
                                + (i.reschedule_count ? '<span class="ap-moved">moved ' + i.reschedule_count + '×</span>' : '') + '</div>'
                                + (i.returned && ['revise', 'reject'].includes(this.tab) ? '<div class="ap-meta"><a href="/viewaction-plan/' + this.esc(i.returned.doc_eid) + '" target="_blank">' + this.esc(i.returned.doc_no) + '</a><span class="ap-path" title="' + this.esc(i.returned.reason) + '">' + this.esc((i.returned.by ? i.returned.by + ': ' : '') + (i.returned.reason || '')) + '</span></div>' : '');
                        } },
                        { title: 'PIC', data: null, className: 'ap-pic', render: (d, t, i) => this.esc(i.pic_name || i.pic || '—') },
                        { title: done ? 'Done on' : 'Planned', data: null, className: 'ap-date', render: (d, t, i) => {
                            const raw = done ? i.done_date : i.plan_date;
                            if (t === 'sort') return raw || '';
                            if (t !== 'display') return [fmt(raw), raw, this.stateText(i)].join(' ');
                            return '<span class="ap-date-v">' + this.esc(fmt(raw)) + '</span><span class="ap-chip ' + this.stateCls(i.state) + '">' + this.esc(this.stateText(i)) + '</span>';
                        } },
                    ];
                    // Done list: where the approval of each Done stands, with its ACT number (opens the document)
                    if (done) cols.push({ title: 'Approval', data: null, className: 'ap-appr', render: (d, t, i) => {
                        const a = { C: ['Approved', 'ap-appr-ok'], P: ['Waiting approval', 'ap-appr-wait'], D: ['Revise', 'ap-appr-wait'], R: ['Rejected', 'bg-red-100 text-red-700'] }[i.doc_status];
                        if (t !== 'display') return a ? a[0] + ' ' + i.doc_no : '';
                        if (!a || !i.doc_eid) return '<span class="ap-appr-none">—</span>';
                        return '<span class="ap-chip ' + a[1] + '">' + a[0] + '</span><a class="ap-appr-no" href="/viewaction-plan/' + this.esc(i.doc_eid) + '" target="_blank">' + this.esc(i.doc_no) + ' <i class="fa-solid fa-arrow-up-right-from-square"></i></a>';
                    } });
                    if (this.canEdit) cols.push({ title: 'Action', data: null, orderable: false, searchable: false, className: 'ap-btns', render: (d, t, i) => {
                        if (t !== 'display') return '';
                        // done and already approved by somebody: nothing left to do
                        if (i.state === 'done' && i.locked && i.returned?.status !== 'D') return '<div class="ap-btns-in"><span class="ap-appr-none">—</span></div>';
                        return '<div class="ap-btns-in"><button type="button" data-act="menu" class="ap-btn ap-btn-line ap-menu-btn" aria-haspopup="true">Actions <svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m2 3.5 3 3 3-3"/></svg></button></div>';
                    } });
                    apDt = $t.DataTable({
                        data, columns: cols, rowId: 'key', autoWidth: false, order: [], pageLength: 10, lengthMenu: [10, 25, 50, 100],
                        language: { search: '', searchPlaceholder: 'Search activity, path, PIC or date', lengthMenu: 'Show _MENU_ entries', zeroRecords: 'No match for your search.' },
                        dom: '<"ap-top"lf>rt<"ap-bottom"ip>',
                    });
                    const closeMenu = () => { jQuery('.ap-pop').remove(); jQuery(document).off('.apmenu'); jQuery(window).off('.apmenu'); };
                    $t.off('click.ap').on('click.ap', '[data-act]', e => {
                        const el = e.currentTarget, row = apDt.row(jQuery(el).closest('tr')).data(), act = el.dataset.act;
                        if (!row) return;
                        if (act !== 'menu') return this.openItem(row, act === 'view' ? undefined : act);
                        e.stopPropagation();
                        const was = jQuery(el).hasClass('open');
                        closeMenu(); jQuery('.ap-menu-btn').removeClass('open');
                        if (was) return;
                        const items = !row.did ? [['adddate', 'Add date']] : row.state === 'done' ? (row.returned?.status === 'D' ? [['done', 'Edit & resubmit']] : [['reopen', 'Reopen']]) : [['update', 'Update'], ['reschedule', 'Reschedule'], ['done', row.returned ? 'Edit & resubmit' : 'Mark as done']];
                        const $m = jQuery('<div class="ap-pop" role="menu"></div>').append(items.map(([a, l]) => jQuery('<button type="button" role="menuitem"></button>').addClass(a === 'done' ? 'ap-pop-done' : '').text(l).on('click', () => { closeMenu(); jQuery(el).removeClass('open'); this.openItem(row, a); }))).appendTo('body');
                        const r = el.getBoundingClientRect(), h = $m.outerHeight(), w = $m.outerWidth();
                        $m.css({ top: (r.bottom + h + 8 > innerHeight ? r.top - h - 4 : r.bottom + 4), left: Math.max(8, r.right - w) });
                        jQuery(el).addClass('open');
                        const off = () => { closeMenu(); jQuery('.ap-menu-btn').removeClass('open'); };
                        jQuery(document).on('click.apmenu', off).on('keydown.apmenu', ev => { if (ev.key === 'Escape') off(); });
                        jQuery(window).on('scroll.apmenu resize.apmenu', off);
                    });
                },
                get modalOcc() { const m = this.modal; return m.item && m.did ? (m.item.dates || []).find(d => d.id === m.did) || null : null; },
                get emptyText() { return { outstanding: 'Nothing outstanding. Everything past its date is done.', upcoming: 'No upcoming schedule.', done: 'Nothing done yet.', revise: 'Nothing was sent back for revision.', reject: 'Nothing was rejected.', unscheduled: 'Every activity has a date.' }[this.tab] || ''; },
                get modalTitle() {
                    if (this.modal.mode === 'add') return this.modal.parent ? 'Add sub item' : 'Add target';
                    const t = { update: 'Add update', reschedule: 'Reschedule', done: 'Mark as done', reopen: 'Reopen', adddate: 'Add a date', cancel: 'Cancel item', edit: 'Edit', move: 'Move item' }[this.modal.mode];
                    if (t) return t;
                    return this.modal.item ? this.modal.item.name : '';
                },
                /** The round icon in the dialog header: one colour per kind of action. */
                get modeStyle() {
                    const m = { add: ['fa-plus', 'bg-blue-50 text-blue-600'], edit: ['fa-pen', 'bg-blue-50 text-blue-600'], adddate: ['fa-calendar-plus', 'bg-blue-50 text-blue-600'], reschedule: ['fa-calendar-day', 'bg-amber-50 text-amber-600'], update: ['fa-pen-to-square', 'bg-cyan-50 text-cyan-600'], done: ['fa-check', 'bg-green-50 text-green-600'], reopen: ['fa-rotate-left', 'bg-slate-100 text-slate-600'], cancel: ['fa-trash-can', 'bg-red-50 text-red-600'], move: ['fa-up-down-left-right', 'bg-violet-50 text-violet-600'] }[this.modal.mode] || null;
                    if (m) return { icon: m[0], cls: m[1] };
                    const it = this.modal.item;
                    if (!it || !it.leaf) return { icon: 'fa-sitemap', cls: 'bg-slate-100 text-slate-600' };
                    const st = (this.pickedDate ? this.pickedDate.state : it.state);
                    return { icon: { outstanding: 'fa-triangle-exclamation', done: 'fa-circle-check', upcoming: 'fa-hourglass-half' }[st] || 'fa-calendar', cls: { outstanding: 'bg-red-50 text-red-500', done: 'bg-green-50 text-green-600', upcoming: 'bg-cyan-50 text-cyan-600' }[st] || 'bg-slate-100 text-slate-600' };
                },
                get modalSub() {
                    if (this.modal.mode === 'add') return this.modal.parent ? 'Under: ' + this.modal.parent.name : this.deptName + ' · ' + this.year + ' · top level';
                    if (!this.modal.item) return '';
                    if (this.modal.mode === 'view') return this.modal.item.path || 'Top level';
                    return this.modal.item.name + (this.modalOcc && ['update', 'reschedule', 'done', 'reopen'].includes(this.modal.mode) ? ' · ' + fmt(this.modalOcc.plan_date) : '');
                },
                /** One line for an activity in the left panel: its next date, or how many dates it has. */
                leafInfo(i) {
                    if (i.state === 'done') return i.dates.length > 1 ? 'Done · ' + i.dates.length + ' dates' : 'Done';
                    if (!i.plan_date) return 'No date';
                    return (i.dates.length > 1 ? i.dates.length + ' dates · next ' : '') + fmt(i.plan_date) + ' · ' + this.stateText(i);
                },
                /** The approval document of a planned date (also the returned one of an open date), for its chip and button. */
                apprOf(d) {
                    const no = d.doc_no || d.returned?.doc_no, eid = d.doc_no ? d.doc_eid : d.returned?.doc_eid;
                    if (!no || !eid) return null;
                    const [label, cls] = { C: ['Approved', 'bg-green-100 text-green-700'], P: ['Waiting approval', 'bg-amber-100 text-amber-800'], R: ['Rejected', 'bg-red-100 text-red-700'], D: ['Revise', 'bg-orange-100 text-orange-700'] }[d.doc_no ? d.doc_status : d.returned.status] || ['', 'bg-gray-100 text-gray-600'];
                    return { no, eid, label, cls };
                },
                dateText(d) { return this.stateText({ leaf: true, state: d.state, plan_date: d.plan_date }); },
                /** What a history entry says about its date(s). */
                histText(h) {
                    const f = x => (x ? fmt(x) : '');
                    return {
                        SCHEDULE: f(h.new_date), RESCHEDULE: f(h.old_date) + ' → ' + f(h.new_date), DONE: 'date ' + f(h.old_date) + ', done ' + f(h.new_date),
                        UPDATE: 'date ' + f(h.old_date), REOPEN: 'date ' + f(h.for_date || h.old_date), REMOVE: 'date ' + f(h.old_date), REJECT: 'done ' + f(h.old_date), REVISE: 'done ' + f(h.old_date),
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
                /** Last two levels of the activity path; the full path stays in the tooltip. */
                pathShort(p) { const x = String(p || '').split(' › '); return x.length > 2 ? '… › ' + x.slice(-2).join(' › ') : p; },
                /** The last two levels of an outline path, the rest is folded into an ellipsis. */
                shortPath(p) { const a = String(p || '').split(' › ').filter(Boolean); return a.length > 2 ? '… › ' + a.slice(-2).join(' › ') : a.join(' › '); },
                stateCls(s) { return { done: 'bg-green-100 text-green-700', outstanding: 'bg-red-100 text-red-700', upcoming: 'bg-cyan-100 text-cyan-800', unscheduled: 'bg-gray-100 text-gray-500' }[s] || ''; },

                // week columns of the plan year: week of month = ceil((day + weekday of the 1st) / 7)
                async load() {
                    this.savePick();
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
                            this.loadedYear = this.year; this.selDay = null; this.weekStart = null;
                            this.calMonth = this.year === new Date().getFullYear() ? new Date().getMonth() : 0;
                        }
                        this.build();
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
                            return sums[n.id] = {
                                total: (n.dates || []).length, done: (n.dates || []).filter(d => d.state === 'done').length, late: (n.dates || []).filter(d => d.state === 'outstanding').length,
                            };
                        }
                        const s = { total: 0, done: 0, late: 0 };
                        ch.forEach(k => {
                            const c = roll(k, depth + 1);
                            s.total += c.total; s.done += c.done; s.late += c.late;
                        });
                        return sums[n.id] = s;
                    };
                    (kids[0] || []).forEach(n => roll(n, 1));
                    this.sums = sums;
                    // the number of every item (1, 1.2, 1.2.3 ...), also of the ones the left list has folded or filtered away
                    const nums = {};
                    const numWalk = (p, prefix) => (kids[p] || []).forEach((n, i) => { const num = prefix ? prefix + '.' + (i + 1) : String(i + 1); nums[n.id] = num; numWalk(n.id, num); });
                    numWalk(0, '');
                    this.nums = nums;
                    // search: keep what matches, the parents above it and the children under it (everything open)
                    const q = (this.treeQ || '').trim().toLowerCase();
                    let show = null;
                    if (q) {
                        show = new Set();
                        const down = n => { show.add(n.id); (kids[n.id] || []).forEach(down); };
                        this.items.forEach(i => {
                            if (!(i.name + ' ' + (i.pic_name || i.pic || '')).toLowerCase().includes(q)) return;
                            down(i);
                            for (let p = byId[i.parent_id]; p; p = byId[p.parent_id]) show.add(p.id);
                        });
                    }
                    // "No date": only the activities that still need a date (within the search), with the parents above them
                    const noDate = this.items.filter(i => !(kids[i.id] || []).length && !(i.dates || []).length);
                    this.noDateCount = noDate.length;
                    if (!noDate.length) this.onlyNoDate = false;
                    if (this.onlyNoDate) {
                        const found = show;
                        show = new Set();
                        noDate.filter(i => !found || found.has(i.id)).forEach(i => { for (let n = i; n; n = byId[n.parent_id]) show.add(n.id); });
                    }
                    const rows = [];
                    const walk = (parent, prefix) => (kids[parent] || []).forEach((n, idx) => {
                        const num = prefix ? prefix + '.' + (idx + 1) : String(idx + 1), hasKids = !!(kids[n.id] || []).length;
                        if (show && !show.has(n.id)) return;
                        rows.push({ id: n.id, item: n, depth: n.depth, num, hasKids, sum: sums[n.id] });
                        if (hasKids && (show || !this.collapsed[n.id])) walk(n.id, num);
                    });
                    walk(0, '');
                    this.rows = rows;
                    this.byId = byId;
                    // every planned date as one row: the activity's fields + that date's own state (this is what the calendar and the lists show)
                    this.occs = this.items.filter(i => i.leaf).flatMap(i => i.dates.map(d => ({ ...i, did: d.id, key: 'd' + d.id, plan_date: d.plan_date, orig_date: d.orig_date, reschedule_count: d.reschedule_count, done_date: d.done_date, done_remark: d.done_remark, doc_no: d.doc_no, doc_status: d.doc_status, doc_eid: d.doc_eid, returned: d.returned, locked: d.locked, state: d.state })));
                    this.occByDid = Object.fromEntries(this.occs.map(o => [o.did, o]));
                    if (this.focus && !byId[this.focus]) this.focus = null;
                    this.rebuildEvents();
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
                isWeekend(date) { if (!date) return false; const w = new Date(date + 'T00:00:00').getDay(); return w === 0 || w === 6; },
                /** Background of a day in the month view: holiday, weekend, or the day a dragged activity would land on. */
                cellBg(date) {
                    if (!date) return 'bg-slate-50 dark:bg-white/[0.02]';
                    if (this.dragDate === date) return 'bg-cyan-50 ring-2 ring-inset ring-cyan-500';
                    if (this.holidays[date]) return 'bg-red-50';
                    if (this.isWeekend(date)) return 'bg-slate-50 dark:bg-white/[0.02]';
                    if (date === this.today) return 'bg-blue-50/50 dark:bg-blue-500/10';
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
                get importUrl() { return '{{ route('opnonteknik.ap.import') }}'; },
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
                    const base = s === 'outstanding' ? 'bg-red-500 font-semibold text-white' : s === 'upcoming' ? 'bg-cyan-600 font-semibold text-white' : s === 'done' ? 'bg-green-500 font-semibold text-white' : (this.holidays[date] ? 'bg-red-50 font-semibold text-red-600 hover:bg-red-100' : this.isWeekend(date) ? 'bg-slate-50 text-gray-400 hover:bg-slate-100' : 'text-gray-600 hover:bg-slate-100 dark:text-gray-300');
                    return base + (date === this.today ? ' ring-2 ring-sky-500 ring-offset-1' : '') + (date === this.selDay ? ' outline-2 outline-gray-800' : '');
                },
                dayTip(date) { const e = (date && this.events[date]) || []; return [this.holidays[date], ...e.map(i => i.name)].filter(Boolean).join('\n'); },
                chipCls(s) { return { done: 'bg-green-50/70 text-gray-500 line-through hover:bg-green-100 dark:bg-green-500/10 dark:text-gray-400', outstanding: 'bg-red-50/60 text-gray-800 hover:bg-red-100 dark:bg-red-500/10 dark:text-gray-200', upcoming: 'bg-cyan-50/70 text-gray-800 hover:bg-cyan-100 dark:bg-cyan-500/10 dark:text-gray-200' }[s] || 'bg-gray-50 text-gray-700'; },
                dotCls(s) { return { done: 'bg-green-500', outstanding: 'bg-red-500', upcoming: 'bg-cyan-500' }[s] || 'bg-gray-400'; },
                pickDay(date) { this.selDay = date; },
                openMonth(m) { this.calMonth = m; this.weekStart = null; this.selDay = null; },

                /* Year / Month / Week. A week is weekStart (its Monday); calMonth is then the month it mostly falls in. */
                get calMode() { return this.weekStart ? 'week' : (this.calMonth === null ? 'year' : 'month'); },
                ymd(d) { const pad = n => String(n).padStart(2, '0'); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); },
                addDays(date, n) { const [y, m, d] = date.split('-').map(Number); return this.ymd(new Date(y, m - 1, d + n)); },
                monday(date) { const [y, m, d] = date.split('-').map(Number); return this.addDays(date, -((new Date(y, m - 1, d).getDay() + 6) % 7)); },
                weekDates() { return [0, 1, 2, 3, 4, 5, 6].map(i => this.addDays(this.weekStart, i)); },
                weekCells() { return this.weekDates().map(d => ({ k: 'w' + d, date: +d.slice(0, 4) === this.year ? d : null, day: +d.slice(8, 10) })); },
                openWeek(date) {
                    this.weekStart = this.monday(date);
                    const mid = this.addDays(this.weekStart, 3), y = +mid.slice(0, 4);
                    this.calMonth = y < this.year ? 0 : (y > this.year ? 11 : +mid.slice(5, 7) - 1);
                    this.selDay = null;
                },
                setCal(mode) {
                    if (mode === this.calMode) return;
                    const thisYear = +this.today.slice(0, 4) === this.year;
                    const month = this.calMonth ?? (thisYear ? +this.today.slice(5, 7) - 1 : 0);
                    if (mode === 'year') { this.calMonth = null; this.weekStart = null; this.selDay = null; return; }
                    if (mode === 'month') { this.openMonth(month); return; }
                    // week: the picked day, else today when it is in the month on screen, else the month's first week
                    const inMonth = thisYear && +this.today.slice(5, 7) - 1 === month;
                    this.openWeek(this.selDay || (inMonth ? this.today : this.year + '-' + String(month + 1).padStart(2, '0') + '-01'));
                },
                canStep(n) {
                    if (!this.weekStart) return n < 0 ? this.calMonth > 0 : this.calMonth < 11;
                    return n < 0 ? this.weekStart > this.year + '-01-01' : this.addDays(this.weekStart, 6) < this.year + '-12-31';
                },
                step(n) {
                    if (!this.canStep(n)) return;
                    this.weekStart ? this.openWeek(this.addDays(this.weekStart, n * 7)) : this.openMonth(this.calMonth + n);
                },
                goToday() { this.weekStart ? this.openWeek(this.today) : this.openMonth(+this.today.slice(5, 7) - 1); },
                get periodTitle() {
                    if (this.calMode === 'year') return 'Year';
                    if (this.calMode === 'month') return this.monthNames[this.calMonth];
                    const d = this.weekDates(), label = x => +x.slice(8, 10) + ' ' + this.monthNames[+x.slice(5, 7) - 1].slice(0, 3);
                    return label(d[0]) + ' – ' + label(d[6]);
                },
                /** How many planned dates on screen are in a state. */
                periodState(state) { return this.periodEvents.filter(i => i.state === state).length; },
                get periodMoved() { return this.periodEvents.filter(i => i.reschedule_count).length; },
                get periodEvents() {
                    let days = Object.keys(this.events);
                    if (this.calMode === 'week') { const w = this.weekDates(); days = days.filter(d => w.includes(d)); }
                    else { const p = this.year + (this.calMode === 'month' ? '-' + String(this.calMonth + 1).padStart(2, '0') : ''); days = days.filter(d => d.startsWith(p)); }
                    return days.flatMap(d => this.events[d]);
                },
                moveTip(e) { return e.name + (e.reschedule_count ? '\nRescheduled ' + e.reschedule_count + '×' + (e.orig_date && e.orig_date !== e.plan_date ? ', first planned ' + fmt(e.orig_date) : '') : ''); },
                size(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
                /** Add files to the form: 5 MB each at most, any number as long as the server accepts them in one submit. */
                pickFiles(e) {
                    this.modal.error = '';
                    for (const file of e.target.files) {
                        if (file.size > 5 * 1024 * 1024) { this.modal.error = '"' + file.name + '" is bigger than 5 MB.'; continue; }
                        if (cfg.maxUploadFiles && this.f.files.length >= cfg.maxUploadFiles) { this.modal.error = 'The server accepts at most ' + cfg.maxUploadFiles + ' files in one submit.'; break; }
                        // 1 MB is left for the description and the form itself
                        if (cfg.maxUploadBytes && this.f.files.reduce((n, x) => n + x.size, file.size) > cfg.maxUploadBytes - 1048576) { this.modal.error = 'The server accepts at most ' + this.size(cfg.maxUploadBytes - 1048576) + ' in one submit. "' + file.name + '" was not added.'; break; }
                        this.f.files.push(file);
                    }
                    e.target.value = '';
                },
                removeFile(idx) { this.f.files.splice(idx, 1); },
                toggle(id) { this.collapsed[id] = !this.collapsed[id]; this.build(); },
                setTree(on) { this.treeOpen = on; localStorage.setItem('apTree', on ? '1' : '0'); },

                // ---- dialog
                /** Opens an activity. x is the activity or one of its dates (a calendar chip / list row): then that date is the one acted on. */
                openItem(x, mode) {
                    const item = this.byId[x.id] || x;
                    this.modal = { open: true, mode: 'view', item, did: x.did || null, picked: x.did || null, dtab: 'this', sum: this.sums[item.id] || null, parent: null, error: '', busy: false, history: null, more: false };
                    if (mode && this.canEdit) this.setMode(mode, x.did || null);
                },
                openAdd(parent) {
                    this.f = { name: '', pic: '', dates: [''], plan_date: '', done_date: '', remark: '', files: [] };
                    this.modal = { open: true, mode: 'add', item: null, did: null, sum: null, parent, error: '', busy: false, history: null, more: false };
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
                    this.menu = null; this.modal.mode = mode; this.modal.error = '';
                    quills.forEach(q => q.setText(''));
                    this.f = { name: i ? i.name : '', pic: i ? (i.pic || '') : '', dates: [''], plan_date: '', done_date: this.today, remark: '', files: [], moveTo: '__', kept: [] };
                    const back = mode === 'done' && this.modalOcc ? this.modalOcc.returned : null;
                    if (back) {
                        Object.assign(this.f, { done_date: back.done_date, remark: back.remark || '', kept: [...back.files] });
                        this.$nextTick(() => quills.forEach(q => q.clipboard.dangerouslyPasteHTML(this.rich(back.remark), 'api')));
                    }
                },
                /** The date the dialog was opened from (null when opened from the activity itself, or after it was removed). */
                get pickedDate() { const m = this.modal; return (m.item && m.picked && (m.item.dates || []).find(d => d.id === m.picked)) || null; },
                get shownDates() {
                    const all = (this.modal.item && this.modal.item.dates) || [], p = this.pickedDate;
                    return !p ? all : (this.modal.dtab === 'this' ? [p] : all.filter(d => d.id !== p.id));
                },
                progress_(m) {
                    const i = m.item;
                    if (!i) return { text: '', pct: 0 };
                    const done = i.leaf ? i.dates.filter(d => d.state === 'done').length : (m.sum ? m.sum.done : 0);
                    const total = i.leaf ? i.dates.length : (m.sum ? m.sum.total : 0);
                    return { text: total ? done + ' of ' + total + (i.leaf ? ' dates done' : ' activities done') : 'No date yet', pct: total ? Math.round(done * 100 / total) : 0 };
                },
                /** The "..." of a tree row: what can be done with that target / sub target / activity. */
                toggleRowMenu(e, item) {
                    if (this.rowMenu && this.rowMenu.item.id === item.id) { this.rowMenu = null; return; }
                    const r = e.currentTarget.getBoundingClientRect(), h = this.rowMenuItems(item).length * 44 + 64;
                    this.rowMenu = { item, left: Math.min(r.right - 240, window.innerWidth - 248), top: r.bottom + h + 8 > window.innerHeight ? r.top - h - 4 : r.bottom + 4 };
                },
                rowMenuItems(item) {
                    const out = [{ key: 'view', label: 'Details', icon: 'fa-eye', g: 0 }];
                    if (!this.canEdit) return out;
                    // a sub item turns an activity into a parent, so it is not offered once one of its dates is done, nor below the deepest level
                    if (!(item.dates || []).some(d => d.state === 'done') && (item.depth || 1) < this.maxDepth) out.push({ key: 'add', label: 'Add sub item', icon: 'fa-plus', g: 1 });
                    out.push({ key: 'edit', label: 'Edit', icon: 'fa-pen', g: 1 });
                    const sib = this.items.filter(x => (x.parent_id || 0) === (item.parent_id || 0)), at = sib.findIndex(x => x.id === item.id);
                    if (at > 0) out.push({ key: 'up', label: 'Move up', icon: 'fa-arrow-up', g: 2 });
                    if (at >= 0 && at < sib.length - 1) out.push({ key: 'down', label: 'Move down', icon: 'fa-arrow-down', g: 2 });
                    if (this.moveOptions(item).length > 1) out.push({ key: 'move', label: 'Move to…', icon: 'fa-up-down-left-right', g: 2 });
                    out.push({ key: 'cancel', label: 'Delete', icon: 'fa-trash-can', danger: true, g: 3 });
                    return out;
                },
                async reorder(item, dir) {
                    const res = await fetch(cfg.urlItem + '/' + item.id + '/reorder', { method: 'POST', headers, body: JSON.stringify({ direction: dir }) });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) { if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: j.message || 'Could not move it.', timer: 3000, showConfirmButton: false }); return; }
                    await this.load();
                },
                /** Where an item can go: the top level and every item that is not itself or under it, within the depth limit, without completed dates of its own. */
                moveOptions(item) {
                    const kids = {};
                    this.items.forEach(i => (kids[i.parent_id || 0] = kids[i.parent_id || 0] || []).push(i));
                    const height = n => 1 + Math.max(0, ...(kids[n.id] || []).map(height));
                    const h = height(item), out = [{ id: '', label: 'Top level (no parent)', current: !item.parent_id }];
                    const walk = (pid, prefix, skip) => (kids[pid] || []).forEach((n, idx) => {
                        const num = prefix ? prefix + '.' + (idx + 1) : String(idx + 1), bad = skip || n.id === item.id;
                        const hasDone = !(kids[n.id] || []).length && (n.dates || []).some(d => d.state === 'done');
                        if (!bad && (n.depth || 1) + h <= this.maxDepth && !hasDone) out.push({ id: String(n.id), current: n.id === item.parent_id, label: '\u00a0\u00a0'.repeat((n.depth || 1) - 1) + num + ' ' + n.name + (n.id === item.parent_id ? '  (current)' : '') });
                        walk(n.id, num, bad);
                    });
                    walk(0, '', false);
                    return out;
                },
                /** Everything under the item in the dialog, in tree order, for the Sub items list. */
                get subTree() {
                    const it = this.modal.item;
                    if (!it) return [];
                    const kids = {};
                    this.items.forEach(i => (kids[i.parent_id || 0] = kids[i.parent_id || 0] || []).push(i));
                    const out = [], walk = (p, rel) => (kids[p] || []).forEach(n => {
                        const sum = this.sums[n.id] || { total: 0, done: 0, late: 0 };
                        out.push({ item: n, rel, num: this.nums[n.id] || '', sum, pct: sum.total ? Math.round(sum.done * 100 / sum.total) : 0 });
                        walk(n.id, rel + 1);
                    });
                    walk(it.id, 0);
                    return out;
                },
                get moveTargets() { return this.modal.item ? this.moveOptions(this.modal.item) : []; },
                runRowMenu(key, item) {
                    this.rowMenu = null;
                    if (key === 'add') return this.openAdd(item);
                    if (key === 'up' || key === 'down') return this.reorder(item, key);
                    this.openItem(item, key === 'view' ? undefined : key);
                },
                toggleMenu(e, d) {
                    if (this.menu && this.menu.date.id === d.id) { this.menu = null; return; }
                    const r = e.currentTarget.getBoundingClientRect(), h = d.state === 'done' ? 48 : 160;
                    this.menu = { date: d, left: r.right - 176, top: r.bottom + h + 8 > window.innerHeight ? r.top - h - 4 : r.bottom + 4 };
                },
                menuItems(d) {
                    if (d.state === 'done') return [{ key: 'reopen', label: 'Reopen', icon: 'fa-rotate-left', cls: 'text-gray-700 dark:text-gray-200' }];
                    // Done and Reschedule are buttons on the row itself, so the menu only holds the rest
                    return [
                        { key: 'update', label: 'Add update', icon: 'fa-pen', cls: 'text-gray-700 dark:text-gray-200' },
                        { key: 'remove', label: 'Remove date', icon: 'fa-trash', cls: 'text-red-600' },
                    ];
                },
                runMenu(key, d) { this.menu = null; key === 'remove' ? this.removeDate(d) : this.setMode(key, d.id); },
                /** "Are you sure?" before anything is saved, styled like the dialog it sits on. */
                async ask(title, text, button, danger) {
                    if (!window.Swal) return confirm(title + ' ' + text);
                    const btn = 'h-10 flex-1 rounded-lg text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 ';
                    const r = await Swal.fire({
                        title, text, showCancelButton: true, confirmButtonText: button, cancelButtonText: 'Back', reverseButtons: true, buttonsStyling: false, width: '22rem',
                        iconHtml: '<i class="fa-solid ' + (danger ? 'fa-triangle-exclamation' : 'fa-check') + '"></i>',
                        customClass: {
                            popup: 'rounded-2xl! p-6! shadow-xl!',
                            icon: 'm-0! mx-auto! flex! h-12! w-12! items-center! justify-center! rounded-full! border-0! text-lg! ' + (danger ? 'bg-red-50! text-red-600!' : 'bg-blue-50! text-blue-600!'),
                            title: 'p-0! pt-4! text-lg! font-semibold! leading-snug! text-gray-900! dark:text-gray-100!',
                            htmlContainer: 'm-0! mt-1.5! break-words p-0! text-sm! text-gray-500!',
                            actions: 'mt-5! flex w-full! flex-nowrap! gap-2',
                            cancelButton: btn + 'border border-gray-200 text-gray-600 hover:bg-gray-50 focus-visible:ring-gray-300 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5',
                            confirmButton: btn + 'text-white ' + (danger ? 'bg-red-600 hover:bg-red-500 focus-visible:ring-red-500' : 'bg-blue-600 hover:bg-blue-500 focus-visible:ring-blue-500'),
                        },
                    });
                    return r.isConfirmed;
                },
                /** Success note in the corner (the app's toast style), so it does not cover the calendar. */
                saved(text) { if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: text, timer: 2200, timerProgressBar: true, showConfirmButton: false }); },
                async removeDate(d) {
                    if (!await this.ask('Remove this date?', fmt(d.plan_date), 'Yes, remove', true)) return;
                    this.modal.error = '';
                    const res = await fetch(cfg.urlDate + '/' + d.id + '/remove', { method: 'POST', headers, body: '{}' });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) { this.modal.error = j.message || 'Could not remove the date.'; return; }
                    const id = this.modal.item.id;
                    await this.load();
                    this.modal.item = this.byId[id] || this.modal.item; this.modal.did = null; this.modal.history = null;
                    this.saved('Date removed');
                },
                closeModal() { this.modal.open = false; this.menu = null; },
                async loadHistory() {
                    if (this.modal.history) { this.modal.history = null; return; }
                    const res = await fetch(cfg.urlItem + '/' + this.modal.item.id + '/history', { headers });
                    this.modal.history = res.ok ? await res.json() : [];
                    this.$nextTick(() => this.$refs.history && this.$refs.history.scrollIntoView({ behavior: 'smooth', block: 'center' }));
                },
                evidence(extra) {
                    const fd = new FormData();
                    Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
                    fd.append('remark', this.f.remark);
                    if (this.modal.mode === 'done') (this.f.kept || []).forEach(k => fd.append('keep[]', k.i));
                    this.f.files.forEach(file => fd.append('files[]', file));
                    return fd;
                },
                async submit() {
                    const m = this.modal, i = m.item;
                    const call = {
                        add: ['POST', cfg.urlStore, { cpny_id: this.cpny, department_id: this.dept, plan_year: this.year, parent_id: m.parent ? m.parent.id : null, name: this.f.name, pic: this.f.pic || null, plan_dates: [...new Set(this.f.dates.filter(Boolean))] }],
                        edit: ['PUT', i && cfg.urlItem + '/' + i.id, { name: this.f.name, pic: this.f.pic || null, plan_dates: i && i.leaf ? [...new Set(this.f.dates.filter(Boolean))] : [] }],
                        adddate: ['POST', i && cfg.urlItem + '/' + i.id + '/date', { plan_date: this.f.plan_date }],
                        reschedule: ['POST', m.did && cfg.urlDate + '/' + m.did + '/reschedule', { plan_date: this.f.plan_date, remark: this.f.remark }],
                        done: ['POST', m.did && cfg.urlDate + '/' + m.did + '/done', this.evidence({ done_date: this.f.done_date })],
                        update: ['POST', m.did && cfg.urlDate + '/' + m.did + '/progress', this.evidence({})],
                        reopen: ['POST', m.did && cfg.urlDate + '/' + m.did + '/reopen', { remark: this.f.remark }],
                        cancel: ['POST', i && cfg.urlItem + '/' + i.id + '/cancel', {}],
                        move: ['POST', i && cfg.urlItem + '/' + i.id + '/move', { parent_id: this.f.moveTo ? +this.f.moveTo : null }],
                    }[m.mode];
                    if (!call) return;
                    if (m.mode === 'move' && this.f.moveTo === '__') { m.error = 'Choose where to move it.'; return; }
                    if (!call[1]) { m.error = 'Pick the date first (go Back and use the buttons on a date).'; return; }
                    if ((m.mode === 'done' || m.mode === 'update') && !this.f.files.length && !(m.mode === 'done' && (this.f.kept || []).length)) { m.error = 'Please attach at least one file.'; return; }
                    if (m.busy) return;
                    m.busy = true; m.error = '';
                    const [title, button, done] = {
                        add: ['Save this item?', 'Yes, save', 'Saved'], edit: ['Save the changes?', 'Yes, save', 'Saved'],
                        adddate: ['Add this date?', 'Yes, add', 'Date added'], reschedule: ['Move to the new date?', 'Yes, move', 'Rescheduled'],
                        done: ['Mark as done? It goes to approval.', 'Yes, done', 'Marked done, sent for approval'], update: ['Save this update?', 'Yes, save', 'Update saved'],
                        reopen: ['Reopen this date?', 'Yes, reopen', 'Reopened'], cancel: ['Cancel this item?', 'Yes, cancel it', 'Item cancelled'], move: ['Move this item?', 'Yes, move', 'Moved'],
                    }[m.mode];
                    const what = (i && m.mode !== 'add' ? i.name : this.f.name) + (['reschedule', 'adddate'].includes(m.mode) && this.f.plan_date ? ' · ' + fmt(this.f.plan_date) : '');
                    if (!await this.ask(title, what, button, m.mode === 'cancel')) { m.busy = false; return; }
                    try {
                        // update / done carry files, so they go as multipart form data (no JSON content type)
                        const multipart = call[2] instanceof FormData;
                        const h = { ...headers }; if (multipart) delete h['Content-Type'];
                        const res = await fetch(call[1], { method: call[0], headers: h, body: multipart ? call[2] : JSON.stringify(call[2]) });
                        const j = await res.json().catch(() => ({}));
                        if (!res.ok) { m.error = j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Could not save.'); return; }
                        this.closeModal();
                        this.saved(done);
                        await this.load();
                    } catch (e) { m.error = 'Network error. Please try again.'; } finally { m.busy = false; }
                },
            };
        }
    </script>
</x-app-layout>
