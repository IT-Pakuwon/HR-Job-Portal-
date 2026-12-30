<x-app-layout>
    @include('pages.opnonteknik.partials.daily-styles')
    @include('pages.opnonteknik.partials.daily-rich')

    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntHkForm({{ Illuminate\Support\Js::from(['departments' => $departments, 'myDepartments' => $myDepartments, 'companies' => $companies, 'maxDate' => $maxDate, 'startDate' => $startDate ?? null, 'editDeadline' => $editDeadline, 'reportId' => $reportId, 'urlData' => route('opnonteknik.hk.data'), 'urlSave' => route('opnonteknik.hk.save'), 'urlPhoto' => route('opnonteknik.hk.photo'), 'urlBase' => url('operation-non-teknik/housekeeping'), 'urlEdit' => url('editdaily-housekeeping'), 'urlView' => url('viewdaily-housekeeping')]) }})" x-init="init()">
        <div>
            <div class="mb-3 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                {{-- Title row: the document and where it stands --}}
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 pb-3 pt-4">
                    <h1 class="font-mono text-lg font-bold tracking-wide text-gray-900 dark:text-gray-100" x-text="d && d.report ? d.report.doc_no : 'New report'"></h1>
                    <span x-show="d && d.report" class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="d && d.report ? statusClass(d.report.status) : ''" x-text="d && d.report ? d.report.status_name : ''"></span>
                    <span x-show="d && !d.report" class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">Not saved yet</span>
                    <span x-show="date === maxDate" class="rounded-full bg-blue-600 px-2.5 py-0.5 text-xs font-bold text-white" title="Default report date">Default date</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="dayType() === 'Weekend' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'" x-text="dayType() + (holidayName() ? ' · ' + holidayName() : '')"></span>
                    <span class="ml-auto inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600" x-show="dirty"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Unsaved changes</span>
                </div>
                {{-- Facts: company, report date, created --}}
                <div class="grid grid-cols-1 gap-y-3 border-t border-gray-100 px-5 py-3.5 sm:grid-cols-4 dark:border-white/[0.06]">
                    <div class="min-w-0 sm:pr-5">
                        <div class="mb-1 flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400"><i class="fa-regular fa-building text-[0.625rem]"></i> Company</div>
                        <select x-model="cpny" x-show="!reportId && companies.length > 1" @change="change()" class="dd-field h-9 w-full max-w-sm font-medium">
                            <template x-for="c in companies" :key="c.cpny_id">
                                <option :value="c.cpny_id" x-text="c.cpny_id + ' - ' + c.cpny_name"></option>
                            </template>
                        </select>
                        <div x-show="reportId || companies.length <= 1" class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="companyName()"></div>
                    </div>
                    <div class="sm:border-l sm:border-gray-100 sm:px-5 dark:sm:border-white/[0.06]">
                        <div class="mb-1 flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400"><i class="fa-regular fa-folder-open text-[0.625rem]"></i> Department</div>
                        <div class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100" x-show="reportId || Object.keys(myDepartments).length <= 1" x-text="reportId ? ((d && d.report && d.report.created_department) || '-') : (myDepartments[createdDept] || '-')"></div>
                        <select x-show="!reportId && Object.keys(myDepartments).length > 1" x-model="createdDept" title="Your department" class="dd-field h-9 w-full max-w-xs font-medium">
                            <template x-for="(n, id) in myDepartments" :key="id"><option :value="id" x-text="n"></option></template>
                        </select>
                    </div>
                    <div class="sm:border-l sm:border-gray-100 sm:px-5 dark:sm:border-white/[0.06]">
                        <div class="mb-1 flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400"><i class="fa-regular fa-calendar text-[0.625rem]"></i> Report date</div>
                        {{-- the report date is fixed (today for a new report) and cannot be changed --}}
                        <div class="flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100" title="The report date is fixed">
                            <span x-text="dateLabel()"></span><i class="fa-solid fa-lock text-[0.625rem] text-gray-400"></i>
                        </div>
                    </div>
                    <div class="sm:border-l sm:border-gray-100 sm:pl-5 dark:sm:border-white/[0.06]">
                        <div class="mb-1 flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400"><i class="fa-regular fa-clock text-[0.625rem]"></i> Created date</div>
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="createdLabel()"></div>
                    </div>
                </div>
            </div>

            <p x-show="!companies.length" class="rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500">None of your companies has master data yet. Ask the admin to set it up in Master Setup.</p>
            <p x-show="!frozen && d && d.report && d.report.note && ['H', 'D'].includes(d.report.status)" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800"><b>Sent back for revision</b> by <span x-text="d.report.note && d.report.note.by"></span>: <span x-text="d.report.note && d.report.note.text"></span></p>
            <div x-show="alreadyExists" class="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>A report for this company and date already exists (<b class="font-mono" x-text="d && d.report ? d.report.doc_no : ''"></b>, <span x-text="d && d.report ? d.report.status_name : ''"></span>). Only one report per day: <span x-text="existingIsDraft() ? 'continue editing the Draft.' : 'open it to view.'"></span></span>
                <a :href="existingUrl()" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700" x-text="existingIsDraft() ? 'Edit the Draft' : 'Open the report'"></a>
            </div>
            <p x-show="readonly && d && !alreadyExists" class="mb-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-600" x-text="lockedNote()"></p>
            <p x-show="submitOnly" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">This Draft can no longer be edited. You can only submit it as it is.</p>
            <p x-show="errors" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700" x-text="errors"></p>
            <p x-show="loading" class="p-6 text-center text-sm text-gray-400">Loading...</p>

            {{-- Steps: one block at a time, a mark shows which are filled --}}
            <div x-show="d && !loading" x-ref="stepper" class="mb-3 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <div class="flex items-center gap-1 overflow-x-auto">
                    <template x-for="(st, i) in steps" :key="i">
                        <div class="flex items-center gap-1" :class="i < steps.length - 1 ? 'flex-1' : ''">
                            <button type="button" @click="goStep(i)" class="flex shrink-0 items-center gap-2 rounded-lg px-1.5 py-1 text-sm font-semibold transition-colors"
                                :class="step === i ? 'text-gray-900 dark:text-white' : (stepOk(i) ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-400 hover:text-gray-600')">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold"
                                    :class="step === i ? 'bg-blue-600 text-white' : (stepOk(i) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-white/10')"
                                    x-text="(stepOk(i) && step !== i) ? '✓' : i + 1"></span>
                                <span :class="step === i ? '' : 'hidden md:inline'" x-text="st"></span>
                            </button>
                            <span x-show="i < steps.length - 1" class="mx-1 hidden h-0.5 min-w-[1rem] flex-1 rounded sm:block" :class="stepOk(i) ? 'bg-emerald-200' : 'bg-gray-200 dark:bg-white/10'"></span>
                        </div>
                    </template>
                </div>
            </div>
            <div x-show="d && !loading && !frozen && step < steps.length - 1 && stepMissing(step) > 0" class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm text-gray-600 dark:border-white/10 dark:bg-[#0f172a] dark:text-gray-300">
                <span><b class="tabular-nums" x-text="stepMissing(step)"></b> empty box<span x-show="stepMissing(step) !== 1">es</span> in this step<span x-show="existingMissing(step) > 0"> (<span x-text="existingMissing(step)"></span> Contract to type)</span>.</span>
                <button type="button" x-show="zeroFillable(step) > 0" @click="fillZeros(step)" class="ml-auto inline-flex items-center gap-1.5 rounded-md bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200"><i class="fa-solid fa-fill-drip text-[0.625rem]"></i>Fill the empty boxes with min. 0</button>
            </div>
            <p x-show="stepError && stepMissing(step) > 0" class="mb-3 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700"><i class="fa-solid fa-circle-exclamation mt-0.5"></i><span x-text="stepError"></span></p>
            <template x-if="d && !loading">
                <fieldset :disabled="frozen" class="m-0 min-w-0 space-y-3 border-0 p-0">


                    {{-- 1. Man Power --}}
                    <section x-show="step === 0" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                            <span class="dd-mark" :class="prog('manpower').ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog('manpower').ok ? '✓' : '…'"></span>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Man Power</h2>
                            <span class="hidden truncate text-xs text-gray-400 md:inline">Head count per position and shift</span>
                            <span class="dd-chip ml-auto" :class="prog('manpower').ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog('manpower').text"></span>
                        </header>
                        <template x-for="g in d.manpower" :key="g.emp_type">
                            <div class="border-b border-gray-100 last:border-b-0 dark:border-white/[0.06]">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 pb-2 pt-4">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base"
                                        :class="g.emp_type === 'Inhouse' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300' : 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300'">
                                        <i class="fa-solid" :class="g.emp_type === 'Inhouse' ? 'fa-user-tie' : 'fa-users'"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold leading-tight text-gray-900 dark:text-gray-100" x-text="g.emp_type"></div>
                                        <div class="text-xs text-gray-400"><span x-text="departments[dept]"></span> · <span x-text="allPos(g).length + ' positions'"></span></div>
                                    </div>
                                    <div class="ml-auto flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex h-7 items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">Actual <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="sumList(allPos(g))"></b></span>
                                        <template x-if="g.emp_type === 'Outsource'"><span class="inline-flex h-7 items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">Contract <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="listHasEx(allPos(g)) ? sumEx(allPos(g)) : '-'"></b></span></template>
                                        <template x-if="g.emp_type === 'Outsource'"><span class="inline-flex h-7 items-center gap-1.5 rounded-lg px-2.5 font-semibold" :class="listDiffChip(allPos(g))">Diff <b class="tabular-nums" x-text="listDiffText(allPos(g))"></b></span></template>
                                    </div>
                                </div>
                                <p x-show="!g.groups.length || !g.shifts.length" class="px-5 py-3 text-sm text-gray-400">No positions or shifts set up for this company in Master Setup.</p>
                                <div class="overflow-x-auto" x-show="g.groups.length && g.shifts.length">
                                    <table class="dd-table dd-grid" :class="g.emp_type === 'Outsource' ? 'min-w-[56rem]' : 'min-w-[44rem]'">
                                        <colgroup>
                                            <col style="width: 13rem">
                                            <template x-for="s in g.shifts" :key="s.id"><col></template>
                                            <col style="width: 7rem">
                                            <template x-if="g.emp_type === 'Outsource'"><col style="width: 6rem"></template>
                                            <template x-if="g.emp_type === 'Outsource'"><col style="width: 6rem"></template>
                                            <col style="width: 15rem">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th>Description</th>
                                                <template x-for="s in g.shifts" :key="s.id">
                                                    <th><div x-text="s.name"></div><div x-show="s.time" class="mt-0.5 text-[0.625rem] font-normal normal-case tracking-normal text-gray-400" x-text="s.time"></div></th>
                                                </template>
                                                <th>Actual<span class="dd-sub">Total Ploting</span></th>
                                                <template x-if="g.emp_type === 'Outsource'"><th>Contract<span class="dd-sub">Input</span></th></template>
                                                <template x-if="g.emp_type === 'Outsource'"><th>Diff<span class="dd-sub">Actual - Contract</span></th></template>
                                                <th class="dd-l">Note</th>
                                            </tr>
                                        </thead>
                                        <template x-for="grp in g.groups" :key="grp.name">
                                            <tbody>
                                                <tr class="dd-head"><td :colspan="g.shifts.length + (g.emp_type === 'Outsource' ? 5 : 3)" x-text="grp.name"></td></tr>
                                                <template x-for="p in grp.positions" :key="p.id">
                                                    <tr>
                                                        <td class="pl-6 font-medium text-gray-700 dark:text-gray-200" x-text="p.name"></td>
                                                        <template x-for="s in g.shifts" :key="s.id">
                                                            <td><input type="number" min="0" step="1" placeholder="-" class="dd-in" :class="miss(0, p.values[s.id]) ? 'dd-bad' : ''" x-model.number="p.values[s.id]" @input="dirty = true"></td>
                                                        </template>
                                                        <td><span class="dd-total" :class="sumPos(p) ? '' : 'dd-zero'" x-text="sumPos(p)"></span></td>
                                                        <template x-if="g.emp_type === 'Outsource'"><td><input type="number" min="0" step="1" placeholder="-" class="dd-in" :class="miss(0, p.existing) ? 'dd-bad' : ''" x-model.number="p.existing" @input="dirty = true"></td></template>
                                                        <template x-if="g.emp_type === 'Outsource'"><td><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template>
                                                        <td class="dd-l"><input type="text" maxlength="500" placeholder="Note" class="dd-in dd-wide" x-model="p.remark" @input="dirty = true"></td>
                                                    </tr>
                                                </template>
                                                <tr class="font-semibold" x-show="g.groups.length > 1">
                                                    <td class="pl-6 text-sm text-gray-600 dark:text-gray-300" x-text="'Total ' + grp.name"></td>
                                                    <template x-for="s in g.shifts" :key="s.id"><td x-text="sumShiftIn(grp.positions, s)"></td></template>
                                                    <td><span class="dd-total" x-text="sumList(grp.positions)"></span></td>
                                                    <template x-if="g.emp_type === 'Outsource'"><td x-text="listHasEx(grp.positions) ? sumEx(grp.positions) : '-'"></td></template>
                                                    <template x-if="g.emp_type === 'Outsource'"><td><span class="dd-diff" :class="listDiffClass(grp.positions)" x-text="listDiffText(grp.positions)"></span></td></template>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </template>
                                        <tfoot>
                                            <tr>
                                                <td x-text="'Total ' + g.emp_type"></td>
                                                <template x-for="s in g.shifts" :key="s.id"><td x-text="sumShiftIn(allPos(g), s)"></td></template>
                                                <td><span class="dd-total" x-text="sumList(allPos(g))"></span></td>
                                                <template x-if="g.emp_type === 'Outsource'"><td x-text="listHasEx(allPos(g)) ? sumEx(allPos(g)) : '-'"></td></template>
                                                <template x-if="g.emp_type === 'Outsource'"><td><span class="dd-diff" :class="listDiffClass(allPos(g))" x-text="listDiffText(allPos(g))"></span></td></template>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </section>

                    {{-- 2. Consumable --}}
                    <section x-show="step === 1" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                            <span class="dd-mark" :class="prog('consumable').ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog('consumable').ok ? '✓' : '…'"></span>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Consumable</h2>
                            <span class="hidden truncate text-xs text-gray-400 md:inline">Ending Stock = Balance + Pengiriman - Daily. Balance starts from the last report's Ending Stock.</span>
                            <span class="dd-chip ml-auto" :class="prog('consumable').ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog('consumable').text"></span>
                        </header>
                        <p x-show="!d.items.CONSUMABLE.length" class="px-5 py-4 text-sm text-gray-400">No consumable items set up for this company in Master Setup (Item).</p>
                        <div class="overflow-x-auto" x-show="d.items.CONSUMABLE.length">
                            <table class="dd-table dd-grid min-w-[46rem]">
                                <colgroup><col><col style="width: 11rem"><col style="width: 10rem"><col style="width: 10rem"><col style="width: 9rem"><col style="width: 18rem"></colgroup>
                                <thead><tr><th>Item</th><th class="whitespace-normal! leading-tight">Balance Stock<br>Warehouse</th><th>Pengiriman</th><th>Daily</th><th class="whitespace-nowrap">Ending Stock</th><th class="dd-l">Note</th></tr></thead>
                                <template x-for="grp in consumableGroups()" :key="grp.name">
                                    <tbody>
                                        <tr class="dd-head" x-show="grp.name && consumableGroups().length > 1"><td colspan="6" x-text="grp.name"></td></tr>
                                        <template x-for="i in grp.items" :key="i.id">
                                            <tr>
                                                <td class="font-medium text-gray-700 dark:text-gray-200" x-text="i.name"></td>
                                                <td><input type="number" min="0" step="any" placeholder="-" class="dd-in" :class="miss(1, i.balance) ? 'dd-bad' : ''" x-model.number="i.balance" @input="dirty = true"></td>
                                                <td><input type="number" min="0" step="any" placeholder="-" class="dd-in" :class="miss(1, i.delivery) ? 'dd-bad' : ''" x-model.number="i.delivery" @input="dirty = true"></td>
                                                <td><input type="number" min="0" step="any" placeholder="-" class="dd-in" :class="miss(1, i.daily) ? 'dd-bad' : ''" x-model.number="i.daily" @input="dirty = true"></td>
                                                <td><span class="dd-total" :class="ending(i) < 0 ? 'text-red-600' : ''" x-text="ending(i)"></span></td>
                                                <td class="dd-l"><input type="text" maxlength="500" placeholder="Note" class="dd-in dd-wide" x-model="i.remark" @input="dirty = true"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </template>
                            </table>
                        </div>
                    </section>

                    {{-- 3. Garbage Handling + Pest Findings --}}
                    <div x-show="step === 2" class="grid grid-cols-1 items-start gap-3 xl:grid-cols-2">
                        <template x-for="blk in [{ key: 'GARBAGE', title: 'Garbage Handling', col: 'Qty' }, { key: 'PEST', title: 'Pest Findings', col: 'Total' }]" :key="blk.key">
                            <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                                <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                                    <span class="dd-mark" :class="prog(blk.key).ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog(blk.key).ok ? '✓' : '…'"></span>
                                    <h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="blk.title"></h2>
                                    <span class="dd-chip ml-auto" :class="prog(blk.key).ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog(blk.key).text"></span>
                                </header>
                                <p x-show="!d.items[blk.key].length" class="px-5 py-4 text-sm text-gray-400">Nothing set up for this company in Master Setup (Item).</p>
                                <div class="overflow-x-auto" x-show="d.items[blk.key].length">
                                    <table class="dd-table dd-grid w-full min-w-[26rem]">
                                        <colgroup><col><col style="width: 9rem"><col style="width: 14rem"></colgroup>
                                        <thead><tr><th>Item</th><th x-text="blk.col"></th><th class="dd-l">Note</th></tr></thead>
                                        <tbody>
                                            <template x-for="i in d.items[blk.key]" :key="i.id">
                                                <tr>
                                                    <td class="font-medium text-gray-700 dark:text-gray-200" x-text="i.name"></td>
                                                    <td>
                                                        <div class="flex items-center justify-end gap-1.5">
                                                            <input type="number" min="0" step="any" placeholder="-" class="dd-in" :class="miss(2, i.qty) ? 'dd-bad' : ''" x-model.number="i.qty" @input="dirty = true">
                                                            <span x-show="i.unit" class="w-7 shrink-0 text-xs text-gray-400" x-text="i.unit"></span>
                                                        </div>
                                                    </td>
                                                    <td class="dd-l"><input type="text" maxlength="500" placeholder="Note" class="dd-in dd-wide" x-model="i.remark" @input="dirty = true"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                        <tfoot x-show="blk.key === 'PEST'"><tr><td>Total</td><td class="dd-num" x-text="sumQty(d.items.PEST)"></td><td></td></tr></tfoot>
                                    </table>
                                </div>
                            </section>
                        </template>
                    </div>

                    {{-- 4. A-D: RKB, Glitch, Daily Briefing, Training (free rows with photos; nothing here is required) --}}
                    <div x-show="step === 3" class="flex flex-col gap-3">
                        <template x-for="(def, di) in d.line_defs" :key="def.key">
                            <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                                <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-xs font-bold text-gray-500 dark:bg-white/10 dark:text-gray-300" x-text="['A', 'B', 'C', 'D'][di]"></span>
                                    <h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="def.label"></h2>
                                    <span class="hidden truncate text-xs text-gray-400 md:inline" x-text="def.key === 'GLITCH' ? 'e.g. Pelanggaran petugas Outsource / Inhouse: berperilaku tidak sopan, atribut tidak lengkap, etc.' : (def.fixed ? 'One row per shift' : '')"></span>
                                    <span class="dd-chip dd-chip-ok ml-auto" x-text="filledLines(def.key) + ' filled'"></span>
                                </header>
                                <div class="overflow-x-auto">
                                    <table class="dd-table dd-grid dd-report w-full min-w-[44rem]">
                                        <colgroup>
                                            <col style="width: 3rem">
                                            <col :style="def.fixed ? 'width: 8rem' : ''">
                                            <col :style="def.fixed ? '' : 'width: 24rem'">
                                            <col :style="def.fixed ? 'width: 24rem' : ''">
                                            <col x-show="!def.fixed" style="width: 3rem">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th class="dd-l" x-text="def.fixed ? 'Item' : 'Deskripsi'"></th>
                                                <th class="dd-l" x-text="def.fixed ? 'Activity' : 'Foto'"></th>
                                                <th class="dd-l" x-text="def.fixed ? 'Attachment' : 'Note'"></th>
                                                <th x-show="!def.fixed"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(r, ri) in d.lines[def.key]" :key="r._k">
                                                <tr class="align-top">
                                                    <td class="dd-num pt-3" x-text="ri + 1"></td>
                                                    {{-- fixed rows: label + activity + photos; free rows: description + photos + remark --}}
                                                    <td class="dd-l">
                                                        <template x-if="def.fixed"><div class="pt-2 font-medium text-gray-700 dark:text-gray-200" x-text="r.label"></div></template>
                                                        <template x-if="!def.fixed"><div class="dd-rich" x-init="const q = ddRich($el, r, def.key === 'GLITCH' ? 'e.g. Pelanggaran petugas Outsource / Inhouse' : 'Deskripsi pekerjaan', () => dirty = true); if (q) { q.enable(!frozen); $watch('frozen', v => q.enable(!v)) }"><div x-ignore></div></div></template>
                                                    </td>
                                                    <td class="dd-l">
                                                        <template x-if="def.fixed"><div class="dd-rich" x-init="const q = ddRich($el, r, 'What was done / discussed', () => dirty = true); if (q) { q.enable(!frozen); $watch('frozen', v => q.enable(!v)) }"><div x-ignore></div></div></template>
                                                        <template x-if="!def.fixed">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <template x-for="(p, pi) in r.photos" :key="p.path"><div class="relative"><template x-if="isImg(p)"><a :href="p.url" target="_blank" rel="noopener"><img :src="p.url" class="h-14 w-14 rounded-md border border-gray-200 object-cover dark:border-white/10"></a></template><template x-if="!isImg(p)"><a :href="p.url" target="_blank" rel="noopener" :title="p.name" class="flex h-14 w-24 flex-col items-center justify-center gap-0.5 rounded-md border border-gray-200 bg-gray-50 px-1 text-gray-500 hover:text-blue-600 dark:border-white/10 dark:bg-white/5"><i class="fa-regular fa-file-lines"></i><span class="w-full truncate text-center text-[0.625rem]" x-text="p.name"></span></a></template><button type="button" @click="r.photos.splice(pi, 1); dirty = true" class="absolute -right-1.5 -top-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[0.5625rem] text-white" title="Remove photo">×</button></div></template>
                                                                <label x-show="r.photos.length < 50 && !frozen" class="flex h-14 w-14 cursor-pointer flex-col items-center justify-center rounded-md border border-dashed border-gray-300 text-gray-400 hover:border-blue-400 hover:text-blue-500" :class="r._up ? 'opacity-50' : ''" :title="def.fixed ? 'Add photos or files (several at once, 5 MB each)' : 'Add photos (several at once, 5 MB each)'">
                                                                    <i class="fa-solid" :class="r._up ? 'fa-spinner fa-spin' : 'fa-camera'"></i>
                                                                    <input type="file" :accept="def.fixed ? '' : 'image/*'" multiple class="hidden" @change="addPhoto(r, $event)">
                                                                </label>
                                                            </div>
                                                        </template>
                                                    </td>
                                                    <td class="dd-l">
                                                        <template x-if="def.fixed">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <template x-for="(p, pi) in r.photos" :key="p.path"><div class="relative"><template x-if="isImg(p)"><a :href="p.url" target="_blank" rel="noopener"><img :src="p.url" class="h-14 w-14 rounded-md border border-gray-200 object-cover dark:border-white/10"></a></template><template x-if="!isImg(p)"><a :href="p.url" target="_blank" rel="noopener" :title="p.name" class="flex h-14 w-24 flex-col items-center justify-center gap-0.5 rounded-md border border-gray-200 bg-gray-50 px-1 text-gray-500 hover:text-blue-600 dark:border-white/10 dark:bg-white/5"><i class="fa-regular fa-file-lines"></i><span class="w-full truncate text-center text-[0.625rem]" x-text="p.name"></span></a></template><button type="button" @click="r.photos.splice(pi, 1); dirty = true" class="absolute -right-1.5 -top-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[0.5625rem] text-white" title="Remove photo">×</button></div></template>
                                                                <label x-show="r.photos.length < 50 && !frozen" class="flex h-14 w-14 cursor-pointer flex-col items-center justify-center rounded-md border border-dashed border-gray-300 text-gray-400 hover:border-blue-400 hover:text-blue-500" :class="r._up ? 'opacity-50' : ''" :title="def.fixed ? 'Add photos or files (several at once, 5 MB each)' : 'Add photos (several at once, 5 MB each)'">
                                                                    <i class="fa-solid" :class="r._up ? 'fa-spinner fa-spin' : 'fa-camera'"></i>
                                                                    <input type="file" :accept="def.fixed ? '' : 'image/*'" multiple class="hidden" @change="addPhoto(r, $event)">
                                                                </label>
                                                            </div>
                                                        </template>
                                                        <template x-if="!def.fixed"><textarea rows="2" maxlength="5000" :placeholder="def.key === 'GLITCH' ? 'e.g. Berperilaku tidak sopan, atribut tidak lengkap' : 'Note'" class="dd-in dd-wide dd-area" x-model="r.remark" @input="dirty = true"></textarea></template>
                                                    </td>
                                                    <td x-show="!def.fixed" class="pt-2"><button type="button" @click="removeLine(def.key, ri)" class="text-gray-400 hover:text-red-600" title="Remove row"><i class="fa-solid fa-trash-can"></i></button></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="border-t border-gray-100 px-5 py-2.5 dark:border-white/[0.06]" x-show="!def.fixed && !frozen">
                                    <button type="button" @click="addLine(def.key)" class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:underline"><i class="fa-solid fa-plus text-xs"></i>Add row</button>
                                </div>
                            </section>
                        </template>
                    </div>
                </fieldset>
            </template>

            {{-- Step 5: review and submit --}}
            <section x-show="d && !loading && step === 4" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <header @click="reviewOpen = !reviewOpen" class="flex cursor-pointer select-none items-center gap-3 px-5 py-3 dark:border-white/[0.06]" :class="reviewOpen && 'border-b border-gray-100'">
                    <span class="dd-mark" :class="reviewWarnings() ? 'dd-mark-todo' : 'dd-mark-ok'" x-text="reviewWarnings() ? '!' : '✓'"></span>
                    <h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="readonly ? 'Summary' : 'Check before you submit'"></h2>
                    <span class="dd-chip ml-auto" :class="reviewWarnings() ? 'dd-chip-todo' : 'dd-chip-ok'" x-text="reviewWarnings() ? reviewWarnings() + ' to look at' : 'all good'"></span>
                    <span class="flex items-center gap-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400"><span x-text="reviewOpen ? 'Hide details' : 'Show details'"></span><i class="fa-solid fa-chevron-down text-[0.625rem] transition-transform" :class="reviewOpen && 'rotate-180'"></i></span>
                </header>
                <div class="px-5 py-1" x-show="reviewOpen || readonly">
                    <template x-for="(c, i) in reviewItems()" :key="i">
                        <div class="flex gap-3 border-b border-gray-100 py-3 last:border-b-0 dark:border-white/10">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-bold" :class="c.ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'" x-text="c.ok ? '✓' : '!'"></span>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="c.title"></div>
                                <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="c.detail"></div>
                            </div>
                            <button type="button" x-show="c.step !== undefined && !c.ok" @click="goStep(c.step)" class="shrink-0 self-start text-xs font-semibold text-blue-600 hover:underline">Go to</button>
                        </div>
                    </template>
                </div>
                <div class="space-y-6 border-t border-gray-100 px-5 py-4 dark:border-white/[0.06]">
                    <div class="flex items-center gap-3"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">What you entered</p>
                        <span class="ml-auto flex gap-3 text-xs font-semibold text-gray-500"><button type="button" @click="$root.querySelectorAll('details.group').forEach(x => x.open = true)" class="hover:text-gray-800">Expand all</button><button type="button" @click="$root.querySelectorAll('details.group').forEach(x => x.open = false)" class="hover:text-gray-800">Collapse all</button></span></div>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-users"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Man Power</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.manpower.map(g => g.emp_type + ' ' + sumList(allPos(g))).join(' · ') + ' · Total ' + people()"></span>
                            <button type="button" @click.stop.prevent="goStep(0)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <template x-for="g in d.manpower" :key="g.emp_type"><div class="overflow-x-auto">
                            <table class="dd-table dd-grid dd-compact w-full min-w-[34rem]"><thead><tr><th>Description (<span x-text="g.emp_type"></span>)</th><template x-for="s in g.shifts" :key="s.id"><th x-text="s.name"></th></template><th>Actual</th><template x-if="g.emp_type === 'Outsource'"><th>Contract</th></template><template x-if="g.emp_type === 'Outsource'"><th>Diff</th></template><th class="dd-l">Note</th></tr></thead>
                            <template x-for="grp in g.groups" :key="grp.name"><tbody><tr class="dd-head"><td :colspan="g.shifts.length + (g.emp_type === 'Outsource' ? 5 : 3)" x-text="grp.name"></td></tr><template x-for="p in grp.positions" :key="p.id"><tr><td class="pl-6" x-text="p.name"></td><template x-for="s in g.shifts" :key="s.id"><td class="dd-num tabular-nums" x-text="show(p.values[s.id])"></td></template><td class="dd-num font-semibold" x-text="sumPos(p)"></td><template x-if="g.emp_type === 'Outsource'"><td class="dd-num tabular-nums" x-text="show(p.existing)"></td></template><template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template><td class="dd-l text-gray-600" x-text="p.remark || '-'"></td></tr></template>
                            <tr class="font-semibold" x-show="g.groups.length > 1"><td class="pl-6 text-gray-600" x-text="'Total ' + grp.name"></td><template x-for="s in g.shifts" :key="s.id"><td class="dd-num" x-text="sumShiftIn(grp.positions, s)"></td></template><td class="dd-num" x-text="sumList(grp.positions)"></td><template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="listHasEx(grp.positions) ? sumEx(grp.positions) : '-'"></td></template><template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="listDiffClass(grp.positions)" x-text="listDiffText(grp.positions)"></span></td></template><td></td></tr></tbody></template>
                            <tfoot><tr><td x-text="'Total ' + g.emp_type"></td><template x-for="s in g.shifts" :key="s.id"><td class="dd-num" x-text="sumShiftIn(allPos(g), s)"></td></template><td class="dd-num" x-text="sumList(allPos(g))"></td><template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="listHasEx(allPos(g)) ? sumEx(allPos(g)) : '-'"></td></template><template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="listDiffClass(allPos(g))" x-text="listDiffText(allPos(g))"></span></td></template><td></td></tr></tfoot></table></div></template>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-pump-soap"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Consumable</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.items.CONSUMABLE.length + ' items'"></span>
                            <button type="button" @click.stop.prevent="goStep(1)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <table class="dd-table dd-grid dd-compact w-full"><thead><tr><th>Item</th><th class="dd-num">Balance Stock</th><th class="dd-num">Pengiriman</th><th class="dd-num">Daily</th><th class="dd-num">Ending Stock</th><th class="dd-l">Note</th></tr></thead>
                        <tbody><template x-for="i in d.items.CONSUMABLE" :key="i.id"><tr><td x-text="i.name"></td><td class="dd-num tabular-nums" x-text="show(i.balance)"></td><td class="dd-num tabular-nums" x-text="show(i.delivery)"></td><td class="dd-num tabular-nums" x-text="show(i.daily)"></td><td class="dd-num font-semibold" x-text="ending(i)"></td><td class="dd-l text-gray-600" x-text="i.remark || '-'"></td></tr></template></tbody></table>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-dumpster"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Garbage Handling</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.items.GARBAGE.map(i => show(i.qty) + ' ' + (i.unit || '')).join(' · ')"></span>
                            <button type="button" @click.stop.prevent="goStep(2)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <table class="dd-table dd-grid dd-compact w-full"><thead><tr><th>Item</th><th class="dd-num">Qty</th><th class="dd-l">Note</th></tr></thead>
                        <tbody><template x-for="i in d.items.GARBAGE" :key="i.id"><tr><td x-text="i.name"></td><td class="dd-num tabular-nums"><span x-text="show(i.qty)"></span> <span class="text-xs text-gray-400" x-text="i.unit || ''"></span></td><td class="dd-l text-gray-600" x-text="i.remark || '-'"></td></tr></template></tbody></table>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-bug"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Pest Findings</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="'Total ' + sumQty(d.items.PEST)"></span>
                            <button type="button" @click.stop.prevent="goStep(2)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <table class="dd-table dd-grid dd-compact w-full"><thead><tr><th>Item</th><th class="dd-num">Total</th><th class="dd-l">Note</th></tr></thead>
                        <tbody><template x-for="i in d.items.PEST" :key="i.id"><tr><td x-text="i.name"></td><td class="dd-num tabular-nums"><span x-text="show(i.qty)"></span> <span class="text-xs text-gray-400" x-text="i.unit || ''"></span></td><td class="dd-l text-gray-600" x-text="i.remark || '-'"></td></tr></template></tbody></table>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-clipboard-list"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Reports A - D</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.line_defs.reduce((a, x) => a + filledLines(x.key), 0) + ' rows · ' + photoCount() + ' photos'"></span>
                            <button type="button" @click.stop.prevent="goStep(3)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <p x-show="!d.line_defs.some(x => filledLines(x.key))" class="text-sm text-gray-400">No row was filled.</p>
                        <template x-for="(def, di) in d.line_defs" :key="def.key"><div x-show="filledLines(def.key)">
                            <div class="mb-1 text-xs font-semibold text-gray-500" x-text="['A', 'B', 'C', 'D'][di] + '. ' + def.label"></div>
                            <table class="dd-table dd-grid dd-report dd-compact w-full"><thead><tr><th class="w-12">No</th><th class="dd-l" x-text="def.fixed ? 'Item' : 'Deskripsi'"></th><th class="dd-l" x-text="def.fixed ? 'Activity' : 'Note'"></th><th class="dd-l">Photos</th></tr></thead>
                            <tbody><template x-for="(r, ri) in d.lines[def.key].filter(x => (x.description || '').trim() || (x.remark || '').trim() || x.photos.length)" :key="r._k"><tr class="align-top"><td class="dd-num" x-text="ri + 1"></td><td class="dd-l"><span x-show="def.fixed" x-text="r.label"></span><div x-show="!def.fixed" class="dd-html break-words" x-html="r.description || '-'"></div></td><td class="dd-l text-gray-600"><div x-show="def.fixed" class="dd-html break-words" x-html="r.description || '-'"></div><div x-show="!def.fixed" class="whitespace-pre-line" x-text="r.remark || '-'"></div></td><td class="dd-l"><div class="flex flex-wrap gap-1"><template x-for="p in r.photos" :key="p.path"><a :href="p.url" target="_blank" rel="noopener" :title="p.name"><img x-show="isImg(p)" :src="p.url" class="h-10 w-10 rounded border border-gray-200 object-cover"><span x-show="!isImg(p)" class="inline-flex h-10 max-w-[8rem] items-center gap-1 rounded border border-gray-200 bg-gray-50 px-2 text-xs text-gray-600"><i class="fa-regular fa-file-lines"></i><span class="truncate" x-text="p.name"></span></span></a></template><span x-show="!r.photos.length" class="text-gray-400">-</span></div></td></tr></template></tbody></table></div></template>
                        </div>
                    </details>
                </div>
                <div class="border-t border-gray-100 px-5 py-3 dark:border-white/[0.06]" x-show="!frozen && reviewWarnings() > 0">
                    
                    <p class="text-xs text-amber-700">The points above are warnings only; you can still submit if the figures are correct.</p>
                </div>
            </section>
            {{-- Fixed action bar: save state, the main totals and the actions are always in reach --}}
            <div x-show="d && !loading" class="sticky bottom-3 z-30 mt-3">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-[0_12px_32px_rgba(15,23,42,0.16)] dark:border-white/10 dark:bg-[#0f172a]">
                    {{-- a thin line: how far through the steps the user is --}}
                    <div class="h-1 bg-gray-100 dark:bg-white/10"><div class="h-full rounded-r bg-blue-600 transition-all duration-300" :style="'width:' + ((step + 1) / steps.length * 100) + '%'"></div></div>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                        {{-- save state --}}
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm"
                                :class="dirty ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10' : (d && d.report ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10' : 'bg-gray-100 text-gray-400 dark:bg-white/10')">
                                <i class="fa-solid" :class="dirty ? 'fa-pen' : (d && d.report ? 'fa-check' : 'fa-file')"></i>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <div class="text-sm font-bold" :class="dirty ? 'text-amber-700 dark:text-amber-300' : 'text-gray-900 dark:text-gray-100'" x-text="saveStateTitle()"></div>
                                <div class="truncate text-xs text-gray-400" x-text="saveStateDetail()"></div>
                            </div>
                        </div>
                        {{-- the main totals --}}
                        <div class="hidden items-center gap-6 border-l border-gray-100 pl-6 sm:flex dark:border-white/10">
                            <div class="leading-tight"><div class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">People</div><div class="text-sm font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="people()"></div></div>
                            <div class="leading-tight"><div class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">Pest findings</div><div class="text-sm font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="d ? sumQty(d.items.PEST) : 0"></div></div>
                            <div class="leading-tight"><div class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">Photos</div><div class="text-sm font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="photoCount()"></div></div>
                        </div>
                        {{-- actions --}}
                        <div class="ml-auto flex flex-wrap items-center gap-2">
                            <span class="mr-1 hidden text-xs font-medium text-gray-400 md:inline" x-text="'Step ' + (step + 1) + ' of ' + steps.length"></span>
                            <button type="button" @click="cancelReport()" x-show="canCancel" :disabled="saving" title="Cancel this report"
                                class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-red-600 transition hover:bg-red-50 disabled:opacity-60 dark:hover:bg-red-500/10">
                                <i class="fa-solid fa-ban mr-2 text-xs"></i>Cancel report
                            </button>
                            <button type="button" @click="save('draft')" x-show="!frozen" :disabled="saving || !d"
                                class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:opacity-60 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-white/10">
                                <i class="fa-regular fa-floppy-disk mr-2 text-xs"></i><span x-text="saving ? 'Saving...' : 'Save Draft'"></span>
                            </button>
                            <span class="mx-1 hidden h-6 w-px bg-gray-200 sm:block dark:bg-white/10" x-show="step > 0 || step < steps.length - 1"></span>
                            <button type="button" @click="back()" x-show="step > 0" :disabled="saving"
                                class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-gray-600 transition hover:bg-gray-100 disabled:opacity-60 dark:text-gray-300 dark:hover:bg-white/10">
                                <i class="fa-solid fa-arrow-left mr-2 text-xs"></i>Back
                            </button>
                            <button type="button" @click="submitConfirmed()" x-show="step === steps.length - 1 && !readonly" :disabled="saving || !d"
                                class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 disabled:opacity-60">
                                <i class="fa-solid fa-paper-plane mr-2 text-xs"></i><span x-text="saving ? 'Saving...' : 'Submit report'"></span>
                            </button>
                            <button type="button" @click="next()" x-show="step < steps.length - 1" :disabled="saving || !d"
                                class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 disabled:opacity-60">
                                <span x-text="step === steps.length - 2 ? 'Review' : 'Next'"></span><i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        function opntHkForm(cfg) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const num = v => (v === '' || v === null || v === undefined || isNaN(v)) ? 0 : Number(v);
            const blank = v => v === '' || v === null || v === undefined || (typeof v === 'number' && isNaN(v));
            let seq = 0;

            return {
                reportId: cfg.reportId,     // set on the edit page, empty on the create page
                departments: cfg.departments, myDepartments: cfg.myDepartments, createdDept: Object.keys(cfg.myDepartments || {})[0] || '', companies: cfg.companies, maxDate: cfg.maxDate, editDeadline: cfg.editDeadline,
                dept: Object.keys(cfg.departments)[0], cpny: '', date: cfg.startDate || cfg.maxDate,
                last: null, d: null, loading: false, saving: false, dirty: false, errors: '',
                tried: {}, stepError: '',
                step: 0, steps: ['Man Power', 'Consumable', 'Garbage & Pest', 'Reports A - D', 'Review'],
                reviewChecked: false,
                reviewOpen: false,

                init() {
                    if (!this.reportId) this.cpny = (this.companies[0] || {}).cpny_id || '';
                    window.addEventListener('beforeunload', e => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
                    this.load();
                },
                companyName() { const c = this.companies.find(x => x.cpny_id === this.cpny); return c ? c.cpny_id + ' - ' + c.cpny_name : this.cpny; },
                change() {
                    if (this.dirty && !confirm('Changing the company clears what you have typed. Continue?')) {
                        if (this.last) { this.cpny = this.last.cpny; this.date = this.last.date; this.dept = this.last.dept; }
                        return;
                    }
                    this.step = 0; this.tried = {}; this.stepError = '';
                    this.load();
                },
                get alreadyExists() { return !!(!this.reportId && this.d && this.d.report); },
                existingIsDraft() { return !!(this.d && this.d.report && ['H', 'D'].includes(this.d.report.status)); },
                existingUrl() { const r = this.d && this.d.report; return r ? (['H', 'D'].includes(r.status) ? cfg.urlEdit : cfg.urlView) + '/' + r.eid : '#'; },
                get submitOnly() { return !!(!this.alreadyExists && this.d && this.d.report && this.d.report.status === 'H' && !this.d.report.redo && this.editDeadline && this.date < this.editDeadline); },
                get frozen() { return this.readonly || this.submitOnly; },
                get readonly() { return this.alreadyExists || !(this.d && this.date <= this.maxDate && (!this.d.report || ['H', 'D'].includes(this.d.report.status))); },
                get canCancel() { return !!(this.d && this.d.report && ['H', 'D', 'P'].includes(this.d.report.status)); },
                statusClass(st) { return { D: 'bg-orange-100 text-orange-700', C:  'bg-green-100 text-green-700', P: 'bg-blue-100 text-blue-700', R: 'bg-red-100 text-red-700', X: 'bg-gray-200 text-gray-600' }[st] || 'bg-yellow-100 text-yellow-700'; },
                lockedNote() {
                    const r = this.d && this.d.report;
                    if (r && r.status === 'P') return 'This report is waiting for approval and cannot be edited. Use Cancel if it has to be redone.';
                    if (r && r.status === 'C') return 'This report is completed (fully approved) and locked.';
                    if (r && r.status === 'R') return 'This report was rejected' + (r.note ? ': ' + r.note.text : '.');
                    if (r && r.status === 'X') return 'This report was cancelled' + (r.note ? ': ' + r.note.text : '.');
                    return 'This report cannot be edited.';
                },
                dateLabel() { return new Date(this.date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }); },
                createdLabel() {
                    const c = this.d && this.d.report && this.d.report.created_at;
                    const dt = c ? new Date(String(c).replace(' ', 'T')) : new Date();
                    return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + (c ? ' ' + String(c).substring(11, 16) : '');
                },
                dayType() { if (this.d && this.d.day) return this.d.day.type; const w = new Date(this.date + 'T00:00:00').getDay(); return (w === 0 || w === 6) ? 'Weekend' : 'Weekday'; },
                holidayName() { return (this.d && this.d.day && this.d.day.holiday) || ''; },

                async load() {
                    this.loading = true; this.errors = '';
                    const q = new URLSearchParams(this.reportId ? { report_id: this.reportId } : { cpny_id: this.cpny, department_id: this.dept, report_date: this.date });
                    const res = await fetch(cfg.urlData + '?' + q, { headers });
                    this.loading = false;
                    if (!res.ok) { this.d = null; this.errors = 'Could not load the form (' + res.status + ').'; return; }
                    const j = await res.json();
                    // every input needs a key up front, so typing into an empty cell is reactive
                    j.manpower.forEach(g => g.groups.forEach(grp => grp.positions.forEach(p => g.shifts.forEach(s => { if (p.values[s.id] === undefined) p.values[s.id] = ''; }))));
                    // free rows: a new report starts with a few empty rows to type in (an empty row is not saved)
                    j.line_defs.forEach(def => {
                        const rows = j.lines[def.key];
                        if (!def.fixed && !rows.length) for (let i = 0; i < (def.key === 'RKB' ? 4 : 1); i++) rows.push({ label: '', description: '', remark: '', photos: [] });
                        rows.forEach(r => { r._k = ++seq; r._up = false; });
                    });
                    this.cpny = j.scope.cpny_id; this.dept = j.scope.department_id; this.date = j.scope.report_date;
                    this.d = j; this.dirty = false;
                    this.last = { cpny: this.cpny, date: this.date, dept: this.dept };
                },

                isImg(p) { return /\.(jpe?g|png|webp|gif)$/i.test(String((p && (p.name || p.path)) || "")); },
                show(v) { return blank(v) ? '-' : v; },
                /* ---------- man power ---------- */
                allPos(g) { return g.groups.flatMap(x => x.positions); },
                sumPos(p) { return Object.values(p.values).reduce((a, v) => a + num(v), 0); },
                hasExisting(p) { return p.existing !== null && p.existing !== undefined && p.existing !== ''; },
                signed(x) { return x > 0 ? '+' + x : String(x); },
                dcls(x) { return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                diffClass(p) { return this.hasExisting(p) ? this.dcls(this.sumPos(p) - Number(p.existing)) : 'dd-diff-na'; },
                diffText(p) { return this.hasExisting(p) ? this.signed(this.sumPos(p) - Number(p.existing)) : '-'; },
                listHasEx(list) { return list.some(p => this.hasExisting(p)); },
                sumEx(list) { return list.reduce((a, p) => a + (this.hasExisting(p) ? Number(p.existing) : 0), 0); },
                listDiffClass(list) { return this.listHasEx(list) ? this.dcls(this.sumList(list) - this.sumEx(list)) : 'dd-diff-na'; },
                listDiffText(list) { return this.listHasEx(list) ? this.signed(this.sumList(list) - this.sumEx(list)) : '-'; },
                listDiffChip(list) {
                    if (!this.listHasEx(list)) return 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300';
                    const x = this.sumList(list) - this.sumEx(list);
                    return x === 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : (x < 0 ? 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300');
                },
                sumList(list) { return list.reduce((a, p) => a + this.sumPos(p), 0); },
                sumShiftIn(list, s) { return list.reduce((a, p) => a + num(p.values[s.id]), 0); },
                people() { return this.d ? this.d.manpower.reduce((a, g) => a + this.sumList(this.allPos(g)), 0) : 0; },
                /* ---------- items ---------- */
                ending(i) { return num(i.balance) + num(i.delivery) - num(i.daily); },
                sumQty(list) { return list.reduce((a, i) => a + num(i.qty), 0); },
                consumableGroups() {
                    const out = [];
                    this.d.items.CONSUMABLE.forEach(i => { const n = i.category || ''; let g = out.find(x => x.name === n); if (!g) { g = { name: n, items: [] }; out.push(g); } g.items.push(i); });
                    return out;
                },
                /* ---------- A-D rows ---------- */
                filledLines(key) { return this.d.lines[key].filter(r => (r.description || '').trim() || (r.remark || '').trim() || r.photos.length).length; },
                photoCount() { return this.d ? this.d.line_defs.reduce((a, x) => a + this.d.lines[x.key].reduce((b, r) => b + r.photos.length, 0), 0) : 0; },
                addLine(key) { this.d.lines[key].push({ label: '', description: '', remark: '', photos: [], _k: ++seq, _up: false }); this.dirty = true; },
                removeLine(key, i) { this.d.lines[key].splice(i, 1); this.dirty = true; },
                async addPhoto(row, ev) {
                    const files = [...ev.target.files];
                    ev.target.value = '';
                    if (!files.length) return;
                    const MAX = 50, problems = [];
                    row._up = true;
                    for (const f of files) {
                        if (row.photos.length >= MAX) { problems.push('Only ' + MAX + ' photos per row. "' + f.name + '" was not added.'); continue; }
                        if (f.size > 5 * 1024 * 1024) { problems.push('"' + f.name + '" is bigger than 5 MB.'); continue; }
                        const fd = new FormData(); fd.append('photo', f);
                        try {
                            const res = await fetch(cfg.urlPhoto, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
                            const j = await res.json().catch(() => ({}));
                            if (!res.ok) problems.push('"' + f.name + '": ' + (j.errors ? Object.values(j.errors)[0][0] : (j.message || 'upload failed (' + res.status + ')')));
                            else { row.photos.push({ path: j.path, name: j.name, url: j.url }); this.dirty = true; }
                        } catch (e) { problems.push('"' + f.name + '": upload failed, check the connection.'); }
                    }
                    row._up = false;
                    if (problems.length) this.saveFailed(problems.join(' '));
                },
                /* ---------- progress, review ---------- */
                prog(k) {
                    const d = this.d;
                    if (!d) return { ok: false, text: '' };
                    if (k === 'manpower') { const m = this.stepMissing(0); return { ok: m === 0, text: m ? m + ' empty' : d.manpower.map(g => g.emp_type + ' ' + this.sumList(this.allPos(g))).join(' · ') }; }
                    if (k === 'consumable') { if (!d.items.CONSUMABLE.length) return { ok: false, text: 'not set up' }; const m = this.stepMissing(1); return { ok: m === 0, text: m ? m + ' empty' : d.items.CONSUMABLE.length + ' items' }; }
                    const list = d.items[k] || [];
                    if (!list.length) return { ok: false, text: 'not set up' };
                    const m = list.filter(i => blank(i.qty)).length;
                    return { ok: m === 0, text: m ? m + ' empty' : 'complete' };
                },
                saveStateTitle() {
                    const r = this.d && this.d.report;
                    if (this.dirty) return 'Unsaved changes';
                    if (!r) return 'Not saved yet';
                    return r.status === 'H' ? 'Draft saved' : r.status_name;
                },
                saveStateDetail() {
                    const r = this.d && this.d.report;
                    if (this.dirty) return r ? 'Save Draft to keep them' : 'Nothing is saved until you press Save Draft';
                    if (!r) return 'Fill the steps, then Save Draft';
                    return (r.updated_at ? String(r.updated_at).substring(11, 16) : '') + (r.created_by ? ' · created by ' + r.created_by : '');
                },
                reviewItems() {
                    if (!this.d) return [];
                    const d = this.d, out = [], people = this.people();
                    out.push(people > 0 ? { ok: true, title: 'Man Power filled', detail: people + ' people in total', step: 0 } : { ok: false, title: 'Man Power is empty', detail: 'No head count was entered.', step: 0 });
                    const neg = d.items.CONSUMABLE.filter(i => this.ending(i) < 0);
                    if (d.items.CONSUMABLE.length) out.push(neg.length ? { ok: false, title: 'Consumable: negative Ending Stock', detail: neg.map(i => i.name).join(', ') + ' - Daily is bigger than Balance + Pengiriman.', step: 1 } : { ok: true, title: 'Consumable filled', detail: d.items.CONSUMABLE.length + ' items', step: 1 });
                    d.items.GARBAGE.forEach(i => out.push({ ok: !blank(i.qty), title: 'Garbage Handling: ' + i.name, detail: blank(i.qty) ? 'No quantity entered.' : i.qty + ' ' + (i.unit || ''), step: 2 }));
                    if (d.items.PEST.length) out.push({ ok: true, title: 'Pest Findings', detail: this.sumQty(d.items.PEST) + ' found in total', step: 2 });
                    const rows = d.line_defs.reduce((a, x) => a + this.filledLines(x.key), 0);
                    out.push({ ok: true, title: 'Reports A - D', detail: rows ? rows + ' rows, ' + this.photoCount() + ' photos' : 'No row was filled (optional).', step: 3 });
                    return out;
                },
                reviewWarnings() { return this.reviewItems().filter(c => !c.ok).length; },
                /* ---------- steps ---------- */
                stepMissing(i) {
                    const d = this.d;
                    if (!d) return 0;
                    let n = 0;
                    if (i === 0) d.manpower.forEach(g => g.groups.forEach(grp => grp.positions.forEach(p => {
                        g.shifts.forEach(s => { if (blank(p.values[s.id])) n++; });
                        if (g.emp_type === 'Outsource' && blank(p.existing)) n++;       // Contract is needed for the Diff
                    })));
                    else if (i === 1) d.items.CONSUMABLE.forEach(it => { ['balance', 'delivery', 'daily'].forEach(k => { if (blank(it[k])) n++; }); });
                    else if (i === 2) [...d.items.GARBAGE, ...d.items.PEST].forEach(it => { if (blank(it.qty)) n++; });
                    return n;
                },
                zeroFillable(i) { return this.stepMissing(i); },
                fillZeros(i) {
                    const d = this.d;
                    if (!d) return;
                    if (i === 0) d.manpower.forEach(g => g.groups.forEach(grp => grp.positions.forEach(p => g.shifts.forEach(s => { if (blank(p.values[s.id])) p.values[s.id] = 0; }))));
                    else if (i === 1) d.items.CONSUMABLE.forEach(it => ['balance', 'delivery', 'daily'].forEach(k => { if (blank(it[k])) it[k] = 0; }));
                    else if (i === 2) [...d.items.GARBAGE, ...d.items.PEST].forEach(it => { if (blank(it.qty)) it.qty = 0; });
                    this.dirty = true; this.stepError = '';
                },
                existingMissing() { return 0; },
                stepOk(i) { return !!this.d && i < this.steps.length - 1 && this.stepMissing(i) === 0; },
                miss(i, v) { return !!this.tried[i] && blank(v); },
                firstIncomplete(upTo) {
                    if (this.frozen) return -1;
                    for (let i = 0; i < upTo; i++) if (this.stepMissing(i) > 0) return i;
                    return -1;
                },
                goStep(i) {
                    i = Math.max(0, Math.min(this.steps.length - 1, i));
                    if (i > this.step) {
                        const bad = this.firstIncomplete(i);
                        if (bad !== -1) { this.stopAt(bad); return; }
                    }
                    this.stepError = '';
                    this.step = i;
                    if (this.step === this.steps.length - 1) { this.reviewChecked = false; this.reviewOpen = false; }
                    this.scrollToStepper();
                },
                stopAt(i) {
                    const n = this.stepMissing(i);
                    this.tried = { ...this.tried, [i]: true };
                    this.step = i;
                    this.stepError = n + ' box' + (n === 1 ? ' is' : 'es are') + ' still empty in ' + this.steps[i] + '. Fill every box to continue (type 0 when there is none).';
                    this.$nextTick(() => { const el = document.querySelector('.dd-bad'); if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); else this.scrollToStepper(); });
                },
                scrollToStepper() { this.$nextTick(() => { const el = this.$refs.stepper; if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }); },
                next() { this.goStep(this.step + 1); },
                back() { this.goStep(this.step - 1); },
                async submitConfirmed() {
                    const bad = this.firstIncomplete(this.steps.length - 1);
                    if (bad !== -1) { this.stopAt(bad); return; }
                    await this.save('submit');
                },

                saveFailed(msg) {
                    this.errors = msg;
                    const stale = /out of date|changed after you opened/i.test(msg);
                    if (window.Swal) {
                        Swal.fire({ icon: 'error', title: 'Not saved', text: msg, showCancelButton: stale, confirmButtonText: stale ? 'Reload the page' : 'OK', cancelButtonText: 'Stay here' })
                            .then(r => { if (stale && r.isConfirmed) { this.dirty = false; window.location.reload(); } });
                    } else { alert(msg); }
                    this.scrollToStepper();
                },
                async save(action) {
                    if (!this.d || this.saving) return;
                    if (this.d.line_defs.some(x => this.d.lines[x.key].some(r => r._up))) { this.saveFailed('A photo is still uploading. Wait a moment and save again.'); return; }
                    this.saving = true; this.errors = '';
                    const d = this.d, body = { action, base_version: (d.report && d.report.version) || '', cpny_id: this.cpny, department_id: this.dept, created_department: this.createdDept, report_date: this.date, is_new: !this.reportId,
                        manpower: [], notes: [], items: [], lines: [] };
                    d.manpower.forEach(g => g.groups.forEach(grp => grp.positions.forEach(p => {
                        g.shifts.forEach(s => { if (!blank(p.values[s.id])) body.manpower.push({ position_id: p.id, shift_id: s.id, qty: p.values[s.id] }); });
                        if ((p.remark || '').trim() !== '' || !blank(p.existing)) body.notes.push({ position_id: p.id, remark: p.remark || '', existing: blank(p.existing) ? '' : p.existing });
                    })));
                    ['CONSUMABLE', 'GARBAGE', 'PEST'].forEach(sec => d.items[sec].forEach(i => {
                        if (!blank(i.balance) || !blank(i.delivery) || !blank(i.daily) || !blank(i.qty) || (i.remark || '').trim() !== '')
                            body.items.push({ item_id: i.id, balance: i.balance, delivery: i.delivery, daily: i.daily, qty: i.qty, remark: i.remark || '' });
                    }));
                    d.line_defs.forEach(def => d.lines[def.key].forEach(r => body.lines.push({ section: def.key, label: r.label || '', description: r.description || '', remark: r.remark || '', photos: r.photos.map(p => ({ path: p.path, name: p.name })) })));

                    let res;
                    try { res = await fetch(cfg.urlSave, { method: 'POST', headers, body: JSON.stringify(body) }); }
                    catch (e) { this.saving = false; this.saveFailed('Could not reach the server. Check the connection and press Save Draft again.'); return; }
                    this.saving = false;
                    if (res.status === 422 || res.status === 403) {
                        const j = await res.json().catch(() => ({}));
                        const first = j.errors ? Object.values(j.errors)[0][0] : null;
                        this.saveFailed(first || j.message || 'Could not save.');
                        return;
                    }
                    if (res.status === 419) { this.saveFailed('Your session has expired. Reload the page and log in again, then fill the form once more.'); return; }
                    if (!res.ok) { this.saveFailed('Could not save (' + res.status + ').'); return; }
                    const out = await res.json();
                    this.dirty = false;
                    if (window.Swal) {
                        const skipped = out.skipped > 0;
                        window.ddSaved(out, action);
                    }
                    if (action === 'submit') { setTimeout(() => window.location.replace(cfg.urlView + '/' + out.eid), 900); return; }
                    if (!this.reportId) { setTimeout(() => window.location.replace(cfg.urlEdit + '/' + out.eid), 900); return; }
                    await this.load();
                },

                async cancelReport() {
                    const r = this.d && this.d.report;
                    if (!r) return;
                    let reason = '';
                    if (window.Swal) {
                        const out = await Swal.fire({ icon: 'warning', title: 'Cancel ' + r.doc_no + '?', input: 'text', inputPlaceholder: 'Reason (optional)',
                            showCancelButton: true, confirmButtonText: 'Cancel report', cancelButtonText: 'Keep it', confirmButtonColor: '#dc2626' });
                        if (!out.isConfirmed) return;
                        reason = out.value || '';
                    } else if (!confirm('Cancel ' + r.doc_no + '?')) return;
                    this.saving = true; this.errors = '';
                    const res = await fetch(cfg.urlBase + '/' + r.id + '/cancel', { method: 'POST', headers, body: JSON.stringify({ reason }) });
                    this.saving = false;
                    if (!res.ok) { const j = await res.json().catch(() => ({})); this.errors = j.message || 'Could not cancel (' + res.status + ').'; return; }
                    this.dirty = false;
                    await this.load();
                },
            };
        }
    </script>
</x-app-layout>
