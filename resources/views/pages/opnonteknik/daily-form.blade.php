<x-app-layout>
    @include('pages.opnonteknik.partials.daily-styles')

    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntDailyForm({{ Illuminate\Support\Js::from(['departments' => $departments, 'myDepartments' => $myDepartments, 'companies' => $companies, 'maxDate' => $maxDate, 'startDate' => $startDate ?? null, 'editDeadline' => $editDeadline, 'reportId' => $reportId, 'urlData' => route('opnonteknik.daily.data'), 'urlSave' => route('opnonteknik.daily.save'), 'urlBase' => url('operation-non-teknik/daily'), 'urlEdit' => url('editdaily-parking'), 'urlView' => url('viewdaily-parking')]) }})" x-init="init()">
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
                        {{-- the report date is fixed (set in Master Setup > Daily Rule) and cannot be changed --}}
                        <div class="flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100" title="The report date is fixed">
                            <span x-text="dateLabel()"></span><i class="fa-solid fa-lock text-[0.625rem] text-gray-400"></i>
                        </div>
                    </div>
                    <div class="sm:border-l sm:border-gray-100 sm:pl-5 dark:sm:border-white/[0.06]">
                        <div class="mb-1 flex items-center gap-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400"><i class="fa-regular fa-clock text-[0.625rem]"></i> Created date</div>
                        <div class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="createdLabel()"></div>
                    </div>
                </div>
                {{-- where the Valet Reguler figures come from --}}
                <div x-show="d && d.vps && !d.vps.error && !frozen" class="flex items-center gap-2 border-t border-blue-100 bg-blue-50/60 px-5 py-2 text-xs text-blue-800 dark:border-white/[0.06] dark:bg-blue-500/10 dark:text-blue-200">
                    <i class="fa-solid fa-circle-info text-[0.6875rem]"></i>
                    <span>Valet Reguler is pulled from VPS: vehicles checked in and the amount paid on this date. Correct them if they differ.</span>
                </div>
            </div>

            <p x-show="!companies.length" class="rounded-xl border border-gray-200 bg-white p-6 text-center text-sm text-gray-500">None of your companies has master data yet. Ask the admin to set it up in Master Setup.</p>
            <p x-show="d && d.vps && d.vps.error" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">The VPS valet figures could not be loaded right now. Type the Valet Reguler values, or reload the page to try again.</p>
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
                        <div x-show="open.manpower" x-transition.opacity>
                        <template x-for="g in d.manpower" :key="g.emp_type">
                            <div class="border-b border-gray-100 last:border-b-0 dark:border-white/[0.06]">
                                {{-- group header: who it is, how many positions, and the group totals --}}
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 pb-2 pt-4">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base"
                                        :class="g.emp_type === 'Inhouse' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300' : 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300'">
                                        <i class="fa-solid" :class="g.emp_type === 'Inhouse' ? 'fa-user-tie' : 'fa-users'"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold leading-tight text-gray-900 dark:text-gray-100" x-text="g.emp_type"></div>
                                        <div class="text-xs text-gray-400"><span x-text="departments[dept]"></span> · <span x-text="g.positions.length + (g.positions.length === 1 ? ' position' : ' positions')"></span></div>
                                    </div>
                                    <div class="ml-auto flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex h-7 items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">Actual <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="sumGroup(g)"></b></span>
                                        <template x-if="g.emp_type === 'Outsource'">
                                            <span class="inline-flex h-7 items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">Contract <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="groupHasExisting(g) ? sumExisting(g) : '-'"></b></span>
                                        </template>
                                        <template x-if="g.emp_type === 'Outsource'">
                                            <span class="inline-flex h-7 items-center gap-1.5 rounded-lg px-2.5 font-semibold" :class="groupDiffChip(g)">Diff <b class="tabular-nums" x-text="groupDiffText(g)"></b></span>
                                        </template>
                                    </div>
                                </div>
                                <p x-show="!g.positions.length || !g.shifts.length" class="px-5 py-3 text-sm text-gray-400">No positions or shifts set up for this company in Master Setup.</p>
                                <div class="overflow-x-auto" x-show="g.positions.length && g.shifts.length">
                                    <table class="dd-table dd-grid" :class="g.emp_type === 'Outsource' ? 'min-w-[52rem]' : 'min-w-[40rem]'">
                                        <colgroup>
                                            <col style="width: 13rem">
                                            <template x-for="s in g.shifts" :key="s.id"><col></template>
                                            <col style="width: 6.5rem">
                                            <template x-if="g.emp_type === 'Outsource'"><col style="width: 6rem"></template>
                                            <template x-if="g.emp_type === 'Outsource'"><col style="width: 6rem"></template>
                                            <col style="width: 15rem">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th>Position</th>
                                                <template x-for="s in g.shifts" :key="s.id">
                                                    <th>
                                                        <div x-text="s.name"></div>
                                                        <div x-show="s.time" class="mt-0.5 text-[0.625rem] font-normal normal-case tracking-normal text-gray-400" x-text="s.time"></div>
                                                    </th>
                                                </template>
                                                <th>Actual<span class="dd-sub">Total Ploting</span></th>
                                                <template x-if="g.emp_type === 'Outsource'"><th>Contract<span class="dd-sub">Input</span></th></template>
                                                <template x-if="g.emp_type === 'Outsource'"><th>Diff<span class="dd-sub">Actual - Contract</span></th></template>
                                                <th class="dd-l">Note</th>
                                            </tr>
                                        </thead>
                                        <template x-for="grp in groupsOf(g)" :key="grp.name">
                                        <tbody>
                                            <tr x-show="grp.name"><td class="bg-gray-50 text-xs font-bold uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400" :colspan="g.shifts.length + (g.emp_type === 'Outsource' ? 5 : 3)" x-text="grp.name"></td></tr>
                                            <template x-for="p in grp.positions" :key="p.id">
                                                <tr>
                                                    <td class="font-medium text-gray-700 dark:text-gray-200" x-text="p.name"></td>
                                                    <template x-for="s in g.shifts" :key="s.id">
                                                        <td><input type="number" min="0" step="1" placeholder="-" class="dd-in" :class="miss(0, p.values[s.id]) ? 'dd-bad' : ''" x-model.number="p.values[s.id]" @input="dirty = true"></td>
                                                    </template>
                                                    <td><span class="dd-total" :class="sumPos(p) ? '' : 'dd-zero'" x-text="sumPos(p)"></span></td>
                                                    <template x-if="g.emp_type === 'Outsource'"><td><input type="number" min="0" step="1" placeholder="-" class="dd-in" :class="miss(0, p.existing) ? 'dd-bad' : ''" x-model.number="p.existing" @input="dirty = true"></td></template>
                                                    <template x-if="g.emp_type === 'Outsource'"><td><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template>
                                                    <td class="dd-l"><input type="text" maxlength="500" placeholder="Note" class="dd-in dd-wide" x-model="p.remark" @input="dirty = true"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </template>
                                        <tfoot>
                                            <tr>
                                                <td x-text="'Total ' + g.emp_type"></td>
                                                <template x-for="s in g.shifts" :key="s.id"><td x-text="sumShift(g, s)"></td></template>
                                                <td><span class="dd-total" x-text="sumGroup(g)"></span></td>
                                                <template x-if="g.emp_type === 'Outsource'"><td x-text="groupHasExisting(g) ? sumExisting(g) : '-'"></td></template>
                                                <template x-if="g.emp_type === 'Outsource'"><td><span class="dd-diff" :class="groupDiffClass(g)" x-text="groupDiffText(g)"></span></td></template>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </template>
                        </div>
                    </section>
                    {{-- 2. Quantity and 3. Income: one table under the other; a total per Type and a grand total --}}
                    <div x-show="step === 1" class="grid grid-cols-1 items-stretch gap-3 xl:grid-cols-2">
                        <template x-for="blk in [{ key: 'qty', title: 'Quantity', hint: '' }, { key: 'income', title: 'Income', hint: 'Auto rows are pulled in; correct them if they differ' }]" :key="blk.key">
                            <section class="flex h-full min-w-0 flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                                <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                                    <span class="dd-mark" :class="prog(blk.key).ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog(blk.key).ok ? '✓' : '…'"></span>
                                    <h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="blk.title"></h2>
                                    <span class="hidden truncate text-xs text-gray-400 md:inline" x-text="blk.hint"></span>
                                    <span class="dd-chip ml-auto" :class="prog(blk.key).ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog(blk.key).text"></span>
                                </header>
                                <div x-show="open[blk.key]" x-transition.opacity>
                                    <p x-show="!d[blk.key].length" class="px-5 py-4 text-sm text-gray-400">Nothing set up for this company in Master Setup.</p>
                                    <table class="dd-table dd-compact w-full" x-show="d[blk.key].length">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th class="dd-num" :class="blk.key === 'income' ? 'w-56' : 'w-40'" x-text="blk.key === 'income' ? 'Amount' : 'Qty'"></th>
                                            </tr>
                                        </thead>
                                        <template x-for="grp in d[blk.key]" :key="grp.id">
                                            <tbody>
                                                <tr class="dd-head">
                                                    <td x-text="grp.name"></td>
                                                    <td class="dd-num tabular-nums" x-text="fmt(groupSum(grp), blk.key)"></td>
                                                </tr>
                                                <template x-for="it in grp.items" :key="it.id">
                                                    <tr>
                                                        <td class="pl-8 text-gray-700 dark:text-gray-200">
                                                            <span x-text="it.name"></span>
                                                            <span x-show="it.is_auto" class="ml-1.5 rounded bg-gray-100 px-1.5 py-0.5 align-middle text-[0.625rem] font-semibold uppercase text-gray-500 dark:bg-white/10">auto</span>
                                                            <span x-show="it.vps && it.auto_value !== null" class="ml-2 text-xs text-gray-400">
                                                                <span x-text="'VPS ' + fmt(it.auto_value, blk.key)"></span>
                                                                <button type="button" x-show="differs(it) && !frozen" @click="useVps(it)" class="ml-1 font-medium text-blue-600 hover:underline">use VPS</button>
                                                            </span>
                                                        </td>
                                                        <td class="dd-num">
                                                            <template x-if="blk.key === 'income'">
                                                                <span class="relative ml-auto block w-full">
                                                                    <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400">Rp</span>
                                                                    <input type="text" inputmode="numeric" autocomplete="off" placeholder="0" class="dd-in dd-fld dd-money" :class="miss(1, it.value) ? 'dd-bad' : ''" :value="moneyText(it)" @input="setMoney(it, $event)">
                                                                </span>
                                                            </template>
                                                            <template x-if="blk.key !== 'income'">
                                                                <input type="number" min="0" step="1" placeholder="0" class="dd-in dd-fld" :class="miss(1, it.value) ? 'dd-bad' : ''" x-model.number="it.value" @input="dirty = true">
                                                            </template>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </template>
                                        <tfoot>
                                            <tr>
                                                <td>TOTAL <span class="font-normal normal-case text-gray-400" x-text="blk.title"></span></td>
                                                <td class="dd-num tabular-nums" x-text="fmt(grandSum(d[blk.key]), blk.key)"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </section>
                        </template>
                    </div>
                    {{-- 3b. Total Lot Parkir: only the lot of this day's type (Weekday, or Weekend / holiday) --}}
                    <section x-show="step === 2" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-gray-200 bg-white px-5 py-3.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-square-parking"></i></span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Total Lot Parkir</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="dayType() === 'Weekend' ? 'Weekend lot' + (holidayName() ? ' · ' + holidayName() : '') : 'Weekday lot'"></p>
                        </div>
                        <div class="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                            <template x-for="v in [['report_lot_car','Car'],['report_lot_motorcycle','Motorcycle'],['report_lot_truck','Box / Truck']]" :key="v[0]">
                                <label class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400" x-text="v[1]"></span>
                                    <input type="number" min="0" step="1" placeholder="0" class="dd-in dd-lot" :class="miss(2, d[v[0]]) ? 'dd-bad' : ''" x-model.number="d[v[0]]" @input="dirty = true">
                                </label>
                            </template>
                            <div class="flex items-center gap-2 border-l border-gray-200 pl-4 dark:border-white/10">
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Lot</span>
                                <b class="min-w-[3rem] text-right text-lg tabular-nums text-gray-800 dark:text-gray-100" x-text="lotTotal()"></b>
                                <span class="text-sm text-gray-400">lot</span>
                            </div>
                        </div>
                    </section>
                    {{-- 4. Statistik Lama Parkir + lots --}}
                    <section x-show="step === 2" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                            <span class="dd-mark" :class="prog('stat').ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog('stat').ok ? '✓' : '…'"></span>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Statistik Lama Parkir</h2>
                            <span class="hidden truncate text-xs text-gray-400 md:inline">Casual and Pass are counted separately</span>
                            <span class="dd-chip ml-auto" :class="prog('stat').ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog('stat').text"></span>
                        </header>
                        <div x-show="open.stat" x-transition.opacity>
                        <p x-show="!d.stat.columns.length" class="px-5 py-4 text-sm text-gray-400">No vehicle Types with Casual / Pass set up for this company in Master Setup.</p>
                        <div class="grid grid-cols-1 gap-3 p-3 lg:grid-cols-2" x-show="d.stat.columns.length">
                            {{-- Casual on the left, Pass on the right (one card each) --}}
                            <template x-for="k in statKinds()" :key="k">
                                <div class="min-w-0 overflow-hidden rounded-xl border border-gray-200 dark:border-white/[0.06]">
                                    <div class="flex items-center justify-between px-4 py-3">
                                        <span class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100"><i class="h-2.5 w-2.5 rounded-full" :class="k === 'Casual' ? 'bg-rose-500' : 'bg-emerald-500'"></i><span x-text="k"></span></span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Total <b class="ml-1 text-lg tabular-nums text-gray-900 dark:text-gray-100" x-text="statTabTotal(k)"></b></span>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="dd-table dd-grid min-w-[26rem]">
                                            <colgroup>
                                                <col style="width: 7rem">
                                                <template x-for="c in statCols(k)" :key="c.id"><col></template>
                                                <col style="width: 5.5rem">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th>Duration</th>
                                                    <template x-for="c in statCols(k)" :key="c.id"><th class="dd-num" x-text="c.vehicle"></th></template>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="b in d.stat.buckets" :key="b.code">
                                                    <tr>
                                                        <td class="whitespace-nowrap text-gray-700 dark:text-gray-200" x-text="b.label"></td>
                                                        <template x-for="c in statCols(k)" :key="c.id">
                                                            <td class="dd-num"><input type="number" min="0" step="1" class="dd-in" :class="miss(2, d.stat.values[b.code + '|' + c.id]) ? 'dd-bad' : ''" x-model.number="d.stat.values[b.code + '|' + c.id]" @input="dirty = true"></td>
                                                        </template>
                                                        <td><span class="dd-total" :class="statRow(b, k) ? '' : 'dd-zero'" x-text="statRow(b, k)"></span></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td>Total</td>
                                                    <template x-for="c in statCols(k)" :key="c.id"><td x-text="statCol(c)"></td></template>
                                                    <td><span class="dd-total" x-text="statAll(k)"></span></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </template>
                        </div>
                        </div>
                    </section>

                    {{-- 5. Parking Equipment --}}
                    <section x-show="step === 3" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                            <span class="dd-mark" :class="prog('equipment').ok ? 'dd-mark-ok' : 'dd-mark-todo'" x-text="prog('equipment').ok ? '✓' : '…'"></span>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Parking Equipment</h2>
                            <span class="dd-chip ml-auto" :class="prog('equipment').ok ? 'dd-chip-ok' : 'dd-chip-todo'" x-text="prog('equipment').text"></span>
                        </header>
                        <div x-show="open.equipment" x-transition.opacity>
                        <p x-show="!d.equipment.length" class="px-5 py-4 text-sm text-gray-400">No equipment set up for this company in Master Setup.</p>
                        <div class="overflow-x-auto" x-show="d.equipment.length">
                            <table class="dd-table dd-grid min-w-[44rem]">
                                <colgroup>
                                    <col>
                                    <col style="width: 8rem">
                                    <col style="width: 8rem">
                                    <col style="width: 8rem">
                                    <col style="width: 18rem">
                                </colgroup>
                                <thead>
                                    <tr><th>Item</th><th>Total QTY</th><th>Baik</th><th>Rusak</th><th class="dd-l">Note</th></tr>
                                </thead>
                                <tbody>
                                    <template x-for="e in d.equipment" :key="e.id">
                                        <tr>
                                            <td class="whitespace-nowrap text-gray-700 dark:text-gray-200" x-text="e.name"></td>
                                            <td class="dd-num font-semibold text-gray-700 dark:text-gray-200" x-text="equipTotal(e)"></td>
                                            <td class="dd-num"><input type="number" min="0" step="1" class="dd-in" :class="miss(3, e.baik) ? 'dd-bad' : ''" x-model.number="e.baik" @input="dirty = true"></td>
                                            <td class="dd-num"><input type="number" min="0" step="1" class="dd-in" :class="miss(3, e.rusak) ? 'dd-bad' : ''" x-model.number="e.rusak" @input="dirty = true"></td>
                                            <td class="dd-l"><input type="text" maxlength="500" placeholder="Note" class="dd-in dd-wide" x-model="e.remark" @input="dirty = true"></td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td>Total</td>
                                        <td class="dd-num" x-text="eqSum('total')"></td>
                                        <td class="dd-num" x-text="eqSum('baik')"></td>
                                        <td class="dd-num" x-text="eqSum('rusak')"></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        </div>
                    </section>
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
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.manpower.map(g => g.emp_type + ' ' + sumGroup(g)).join(' · ') + ' · Total ' + people()"></span>
                            <button type="button" @click.stop.prevent="goStep(0)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <template x-for="g in d.manpower" :key="g.emp_type"><div class="overflow-x-auto">
                            <table class="dd-table dd-grid dd-compact w-full min-w-[34rem]"><thead><tr><th>Position (<span x-text="g.emp_type"></span>)</th><template x-for="s in g.shifts" :key="s.id"><th x-text="s.name"></th></template><th>Actual</th><template x-if="g.emp_type === 'Outsource'"><th>Contract</th></template><template x-if="g.emp_type === 'Outsource'"><th>Diff</th></template><th class="dd-l">Note</th></tr></thead>
                            <tbody><template x-for="p in g.positions" :key="p.id"><tr><td x-text="p.name"></td><template x-for="s in g.shifts" :key="s.id"><td class="dd-num tabular-nums" x-text="show(p.values[s.id])"></td></template><td class="dd-num font-semibold" x-text="sumPos(p)"></td><template x-if="g.emp_type === 'Outsource'"><td class="dd-num tabular-nums" x-text="show(p.existing)"></td></template><template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template><td class="dd-l text-gray-600" x-text="p.remark || '-'"></td></tr></template></tbody>
                            <tfoot><tr><td x-text="'Total ' + g.emp_type"></td><template x-for="s in g.shifts" :key="s.id"><td class="dd-num" x-text="sumShift(g, s)"></td></template><td class="dd-num" x-text="sumGroup(g)"></td><template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="groupHasExisting(g) ? sumExisting(g) : '-'"></td></template><template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="groupDiffText(g)"></td></template><td></td></tr></tfoot></table></div></template>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-car"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Quantity & Income</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="grandSum(d.qty) + ' qty · ' + fmt(grandSum(d.income), 'income')"></span>
                            <button type="button" @click.stop.prevent="goStep(1)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <div class="grid grid-cols-1 items-start gap-3 xl:grid-cols-2">
                        <template x-for="blk in [{ key: 'qty', title: 'Quantity' }, { key: 'income', title: 'Income' }]" :key="blk.key"><table class="dd-table dd-grid dd-compact w-full"><thead><tr><th x-text="blk.title"></th><th class="dd-num" x-text="blk.key === 'income' ? 'Amount' : 'Qty'"></th></tr></thead>
                            <template x-for="grp in d[blk.key]" :key="grp.id"><tbody><tr class="dd-head"><td x-text="grp.name"></td><td class="dd-num tabular-nums" x-text="fmt(groupSum(grp), blk.key)"></td></tr><template x-for="it in grp.items" :key="it.id"><tr><td class="pl-6 text-gray-700" x-text="it.name"></td><td class="dd-num tabular-nums" x-text="blank(it.value) ? '-' : fmt(num(it.value), blk.key)"></td></tr></template></tbody></template>
                            <tfoot><tr><td>Total</td><td class="dd-num" x-text="fmt(grandSum(d[blk.key]), blk.key)"></td></tr></tfoot></table></template>
                        </div>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-clock"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Statistik Lama Parkir & Total Lot</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="'Total lot ' + lotTotal()"></span>
                            <button type="button" @click.stop.prevent="goStep(2)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <p class="text-sm text-gray-600">Lot: Car <b x-text="show(d.report_lot_car)"></b> · Motorcycle <b x-text="show(d.report_lot_motorcycle)"></b> · Box / Truck <b x-text="show(d.report_lot_truck)"></b> · Total <b x-text="lotTotal()"></b></p>
                        <div class="grid grid-cols-1 items-start gap-3 xl:grid-cols-2"><template x-for="k in statKinds()" :key="k"><table class="dd-table dd-grid dd-compact w-full"><thead><tr><th x-text="k"></th><template x-for="c in statCols(k)" :key="c.id"><th class="dd-num" x-text="c.vehicle"></th></template><th class="dd-num">Total</th></tr></thead>
                            <tbody><template x-for="b in d.stat.buckets" :key="b.code"><tr><td x-text="b.label"></td><template x-for="c in statCols(k)" :key="c.id"><td class="dd-num tabular-nums" x-text="show(d.stat.values[b.code + '|' + c.id])"></td></template><td class="dd-num font-semibold" x-text="statRow(b, k)"></td></tr></template></tbody>
                            <tfoot><tr><td>Total</td><template x-for="c in statCols(k)" :key="c.id"><td class="dd-num" x-text="statCol(c)"></td></template><td class="dd-num" x-text="statAll(k)"></td></tr></tfoot></table></template></div>
                        </div>
                    </details>
                    <details open class="group overflow-hidden rounded-lg border border-gray-200 dark:border-white/[0.08]">
                        <summary class="flex cursor-pointer select-none list-none items-center gap-3 bg-gray-50/70 px-4 py-2.5 hover:bg-gray-50 dark:bg-white/[0.03] [&::-webkit-details-marker]:hidden">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-200 dark:bg-white/10 dark:ring-white/10"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Parking Equipment</h3>
                            <span class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="d.equipment.length + ' items · ' + eqSum('rusak') + ' rusak'"></span>
                            <button type="button" @click.stop.prevent="goStep(3)" x-show="!frozen" class="ml-auto text-xs font-semibold text-blue-600 hover:underline">Edit</button>
                            <i class="fa-solid fa-chevron-down text-[0.625rem] text-gray-400 transition-transform group-open:rotate-180" :class="readonly ? 'ml-auto' : ''"></i>
                        </summary>
                        <div class="space-y-3 border-t border-gray-100 p-3 dark:border-white/[0.06]">
                        <table class="dd-table dd-grid dd-compact w-full"><thead><tr><th>Item</th><th class="dd-num">Total</th><th class="dd-num">Baik</th><th class="dd-num">Rusak</th><th class="dd-l">Note</th></tr></thead>
                        <tbody><template x-for="e in d.equipment" :key="e.id"><tr><td x-text="e.name"></td><td class="dd-num" x-text="equipTotal(e)"></td><td class="dd-num tabular-nums" x-text="show(e.baik)"></td><td class="dd-num tabular-nums" x-text="show(e.rusak)"></td><td class="dd-l text-gray-600" x-text="e.remark || '-'"></td></tr></template></tbody></table>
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
                            <div class="leading-tight"><div class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">Quantity</div><div class="text-sm font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="d ? grandSum(d.qty) : 0"></div></div>
                            <div class="leading-tight"><div class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">Income</div><div class="text-sm font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="d ? fmt(grandSum(d.income), 'income') : 'Rp 0'"></div></div>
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
        function opntDailyForm(cfg) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const num = v => (v === '' || v === null || v === undefined || isNaN(v)) ? 0 : Number(v);
            const blank = v => v === '' || v === null || v === undefined || (typeof v === 'number' && isNaN(v));

            return {
                blank, num,
                reportId: cfg.reportId,     // set on the edit page, empty on the create page
                departments: cfg.departments, myDepartments: cfg.myDepartments, createdDept: Object.keys(cfg.myDepartments || {})[0] || '', companies: cfg.companies, maxDate: cfg.maxDate, editDeadline: cfg.editDeadline,
                dept: Object.keys(cfg.departments)[0], cpny: '', date: cfg.startDate || cfg.maxDate,
                statTab: '',    // Casual / Pass tab of Statistik Lama Parkir
                last: null, d: null, loading: false, saving: false, dirty: false, errors: '',
                open: { manpower: true, qty: true, income: true, stat: true, equipment: true },   // every section starts open and can be collapsed
                toggle(k) { this.open[k] = !this.open[k]; },
                tried: {}, stepError: '',
                step: 0, steps: ['Man Power', 'Quantity & Income', 'Statistik & Lot', 'Equipment', 'Review'],   // the form is filled one step at a time
                reviewChecked: false,
                reviewOpen: false,

                init() {
                    if (!this.reportId) {
                        // the user's first company; with only one it is simply selected
                        this.cpny = (this.companies[0] || {}).cpny_id || '';
                    }
                    window.addEventListener('beforeunload', e => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
                    this.load();
                },
                pickDate() { if (!this.date || this.date > this.maxDate) this.date = this.maxDate; this.change(); },
                companyName() { const c = this.companies.find(x => x.cpny_id === this.cpny); return c ? c.cpny_id + ' - ' + c.cpny_name : this.cpny; },
                /* ---------- form ---------- */
                /** Company / tab changed: ask before throwing away typed numbers. */
                change() {
                    if (this.dirty && !confirm('Changing the company or the date clears what you have typed. Continue?')) {
                        if (this.last) { this.cpny = this.last.cpny; this.date = this.last.date; this.dept = this.last.dept; }
                        return;
                    }
                    this.step = 0; this.tried = {}; this.stepError = '';
                    this.load();
                },
                /** A new report or a Draft can be typed in (H-1 or earlier); a submitted or cancelled one is view only. */
                /** On the Add page a day that already has a report cannot be created again: open the existing one instead (one report per day). */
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
                /** Weekend / Weekday as the server says it (Saturday, Sunday or a holiday in the calendar); Sat/Sun until the form is loaded. */
                dayType() { if (this.d && this.d.day) return this.d.day.type; const w = new Date(this.date + 'T00:00:00').getDay(); return (w === 0 || w === 6) ? 'Weekend' : 'Weekday'; },
                lotComplete() { const d = this.d; return !!d && ['report_lot_car', 'report_lot_motorcycle', 'report_lot_truck'].every(k => d[k] !== '' && d[k] !== null && d[k] !== undefined); },
                lotTotal() { const d = this.d; return d ? ['report_lot_car', 'report_lot_motorcycle', 'report_lot_truck'].reduce((a, k) => a + (Number(d[k]) || 0), 0) : 0; },
                holidayName() { return (this.d && this.d.day && this.d.day.holiday) || ''; },

                async load() {
                    this.loading = true; this.errors = '';
                    const q = new URLSearchParams(this.reportId ? { report_id: this.reportId } : { cpny_id: this.cpny, department_id: this.dept, report_date: this.date });
                    const res = await fetch(cfg.urlData + '?' + q, { headers });
                    this.loading = false;
                    if (!res.ok) { this.d = null; let m = ''; try { m = (await res.json()).message || ''; } catch (e) {} this.errors = m || ('Could not load the form (' + res.status + ').'); return; }
                    const j = await res.json();
                    // every input needs a key up front, so typing into an empty cell is reactive
                    j.manpower.forEach(g => g.positions.forEach(p => { if (p.existing === null || p.existing === undefined) p.existing = ''; g.shifts.forEach(s => { if (p.values[s.id] === undefined) p.values[s.id] = ''; }); }));
                    j.stat.buckets.forEach(b => j.stat.columns.forEach(c => { const k = b.code + '|' + c.id; if (j.stat.values[k] === undefined) j.stat.values[k] = ''; }));
                    j.report_lot_car = j.report ? (j.report.lot_car ?? '') : ''; j.report_lot_motorcycle = j.report ? (j.report.lot_motorcycle ?? '') : ''; j.report_lot_truck = j.report ? (j.report.lot_truck ?? '') : '';
                                        this.cpny = j.scope.cpny_id; this.dept = j.scope.department_id; this.date = j.scope.report_date;
                    this.d = j; this.dirty = false;
                    const kinds = [...new Set(j.stat.columns.map(c => c.kind))];
                    if (!kinds.includes(this.statTab)) this.statTab = kinds[0] || '';
                    this.last = { cpny: this.cpny, date: this.date, dept: this.dept };
                },

                show(v) { return blank(v) ? '-' : v; },
                hasExisting(p) { return p.existing !== null && p.existing !== undefined && p.existing !== ''; },
                signed(x) { return x > 0 ? '+' + x : String(x); },
                diffClass(p) { if (!this.hasExisting(p)) return 'dd-diff-na'; const x = this.sumPos(p) - Number(p.existing); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                diffText(p) { return this.hasExisting(p) ? this.signed(this.sumPos(p) - Number(p.existing)) : '-'; },
                groupHasExisting(g) { return g.positions.some(p => this.hasExisting(p)); },
                sumExisting(g) { return g.positions.reduce((a, p) => a + (this.hasExisting(p) ? Number(p.existing) : 0), 0); },
                groupDiffClass(g) { if (!this.groupHasExisting(g)) return 'dd-diff-na'; const x = this.sumGroup(g) - this.sumExisting(g); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                /** Colors of the Diff chip in the group header: grey = no Existing yet, green = equal, red = short, amber = over. */
                groupDiffChip(g) {
                    if (!this.groupHasExisting(g)) return 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300';
                    const x = this.sumGroup(g) - this.sumExisting(g);
                    return x === 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : (x < 0 ? 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300');
                },
                groupDiffText(g) { return this.groupHasExisting(g) ? this.signed(this.sumGroup(g) - this.sumExisting(g)) : '-'; },
                differs(it) { return it.auto_value !== null && it.auto_value !== undefined && num(it.value) !== num(it.auto_value); },
                useVps(it) { it.value = it.auto_value; this.dirty = true; },
                /* ---------- progress of each section (header chip), fixed bar and review ---------- */
                people() { return this.d ? this.d.manpower.reduce((a, g) => a + this.sumGroup(g), 0) : 0; },
                statFilledRows() { return this.d.stat.buckets.filter(b => this.d.stat.columns.some(c => !blank(this.d.stat.values[b.code + '|' + c.id]))).length; },
                equipFilled() { return this.d.equipment.filter(e => !blank(e.baik) || !blank(e.rusak)).length; },
                prog(k) {
                    const d = this.d;
                    if (!d) return { ok: false, text: '' };
                    // a section is "done" (green tick) only when none of its boxes is empty
                    if (k === 'manpower') { const m = this.stepMissing(0); return { ok: m === 0, text: m ? m + ' empty' : this.d.manpower.map(g => g.emp_type + ' ' + this.sumGroup(g)).join(' · ') }; }
                    if (k === 'qty') { const m = d.qty.reduce((a, g) => a + g.items.filter(it => blank(it.value)).length, 0); return { ok: m === 0 && d.qty.length > 0, text: m ? m + ' empty' : this.fmt(this.grandSum(d.qty), 'qty') + ' total' }; }
                    if (k === 'income') { const m = d.income.reduce((a, g) => a + g.items.filter(it => blank(it.value)).length, 0); return { ok: m === 0 && d.income.length > 0, text: m ? m + ' empty' : this.fmt(this.grandSum(d.income), 'income') }; }
                    if (k === 'stat') { if (!d.stat.columns.length) return { ok: false, text: 'not set up' }; const m = d.stat.buckets.reduce((a, b) => a + d.stat.columns.filter(c => blank(d.stat.values[b.code + '|' + c.id])).length, 0); return { ok: m === 0, text: m ? m + ' empty' : 'complete' }; }
                    if (k === 'equipment') { const n = d.equipment.length; if (!n) return { ok: false, text: 'not set up' }; const m = this.stepMissing(3); return { ok: m === 0, text: m ? m + ' empty' : n + ' items' }; }
                    return { ok: false, text: '' };
                },
                /** Bar, left side: a short title and a line of detail about the save state. */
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
                saveStateText() {
                    if (this.dirty) return 'Unsaved changes';
                    const r = this.d && this.d.report;
                    if (!r) return 'Not saved yet';
                    const at = r.updated_at ? ' ' + String(r.updated_at).substring(11, 16) : '';
                    return (r.status === 'H' ? 'Draft saved' : r.status_name) + at + (r.created_by ? ' · created by ' + r.created_by : '');
                },
                /** The checks shown before submit. ok = nothing to look at; the user can still submit with warnings. */
                reviewItems() {
                    if (!this.d) return [];
                    const d = this.d, out = [], people = this.people();
                    out.push(people > 0 ? { ok: true, title: 'Man Power filled', detail: people + ' people in total', step: 0 } : { ok: false, title: 'Man Power is empty', detail: 'No head count was entered.', step: 0 });
                    const og = d.manpower.find(g => g.emp_type === 'Outsource');
                    if (og && og.positions.length) {
                        if (!this.groupHasExisting(og)) out.push({ ok: false, title: 'Outsource: Contract not entered', detail: 'The Diff cannot be worked out without the Contract head count.' });
                        else {
                            const a = this.sumGroup(og), e = this.sumExisting(og), x = a - e;
                            out.push(x === 0 ? { ok: true, title: 'Outsource: actual matches contract', detail: a + ' people' }
                                : { ok: false, title: 'Outsource: actual ' + a + ' vs contract ' + e, detail: 'Diff ' + this.signed(x) + '. Add a comment on the positions that differ.' });
                        }
                    }
                    [['qty', 'Quantity'], ['income', 'Income']].forEach(([key, label]) => {
                        d[key].forEach(g => g.items.forEach(it => {
                            if (it.vps && it.auto_value !== null && it.auto_value !== undefined && this.differs(it))
                                out.push({ ok: false, title: label + ' ' + g.name + ' ' + it.name + ' differs from VPS', detail: 'You typed ' + this.fmt(num(it.value), key) + ', VPS says ' + this.fmt(num(it.auto_value), key) + '.' });
                        }));
                        const n = this.grandSum(d[key]);
                        if (d[key].length) out.push(n > 0 ? { ok: true, title: label + ' filled', detail: this.fmt(n, key) } : { ok: false, title: label + ' is empty', detail: 'Nothing was entered.' });
                    });
                    if (d.stat.columns.length) {
                        const f = this.statFilledRows(), t = d.stat.buckets.length;
                        out.push(f === t ? { ok: true, title: 'Statistik Lama Parkir complete', detail: this.statKinds().map(k => k + ' ' + this.statTabTotal(k)).join(' · ') }
                            : { ok: false, title: 'Statistik Lama Parkir: ' + f + ' of ' + t + ' rows filled', detail: f === 0 ? 'Nothing was entered.' : 'Some duration rows are still empty.' });
                    }
                    const lot = this.lotComplete() ? this.lotTotal() : '';
                    out.push(!blank(lot) ? { ok: true, title: 'Total Lot Parkir filled', detail: this.fmt(num(lot), 'qty') + ' lot (' + this.dayType() + ')' } : { ok: false, title: 'Total Lot Parkir is empty', detail: this.dayType() + ' lot was not entered.' });
                    if (d.equipment.length) {
                        const f = this.equipFilled(), n = d.equipment.length;
                        out.push(f === n ? { ok: true, title: 'Parking Equipment complete', detail: n + ' items' } : { ok: false, title: 'Parking Equipment: ' + f + ' of ' + n + ' items filled', detail: f === 0 ? 'No Baik / Rusak was entered.' : 'Some items have no Baik / Rusak.' });
                    }
                    // each check knows the step it belongs to, so "Go to" can take the user there
                    const stepOf = t => /^(Man Power|Outsource)/.test(t) ? 0 : /^(Quantity|Income)/.test(t) ? 1 : /^(Statistik|Total Lot)/.test(t) ? 2 : /^Parking Equipment/.test(t) ? 3 : undefined;
                    return out.map(c => ({ ...c, step: stepOf(c.title) }));
                },
                reviewWarnings() { return this.reviewItems().filter(c => !c.ok).length; },
                /* ---------- steps ---------- */
                /** How many required boxes of a step are still empty. A typed 0 counts as filled; Note boxes are optional. */
                stepMissing(i) {
                    const d = this.d;
                    if (!d) return 0;
                    let n = 0;
                    if (i === 0) {
                        d.manpower.forEach(g => g.positions.forEach(p => {
                            g.shifts.forEach(s => { if (blank(p.values[s.id])) n++; });
                            if (g.emp_type === 'Outsource' && blank(p.existing)) n++;       // Existing is needed for the Diff
                        }));
                    } else if (i === 1) {
                        [...d.qty, ...d.income].forEach(g => g.items.forEach(it => { if (blank(it.value)) n++; }));
                    } else if (i === 2) {
                        d.stat.buckets.forEach(b => d.stat.columns.forEach(c => { if (blank(d.stat.values[b.code + '|' + c.id])) n++; }));
                        ['report_lot_car', 'report_lot_motorcycle', 'report_lot_truck'].forEach(k => { if (blank(d[k])) n++; });
                    } else if (i === 3) {
                        d.equipment.forEach(e => { if (blank(e.baik)) n++; if (blank(e.rusak)) n++; });
                    }
                    return n;
                },
                /** Empty boxes of a step that may be set to 0 in one go. Existing (the standard head count) is never auto-filled. */
                zeroFillable(i) { return this.stepMissing(i) - this.existingMissing(i); },
                existingMissing(i) {
                    if (i !== 0 || !this.d) return 0;
                    return this.d.manpower.reduce((a, g) => a + (g.emp_type === 'Outsource' ? g.positions.filter(p => blank(p.existing)).length : 0), 0);
                },
                fillZeros(i) {
                    const d = this.d, z = o => { for (const k of Object.keys(o)) if (blank(o[k])) o[k] = 0; };
                    if (!d) return;
                    if (i === 0) d.manpower.forEach(g => g.positions.forEach(p => z(p.values)));
                    else if (i === 1) [...d.qty, ...d.income].forEach(g => g.items.forEach(it => { if (blank(it.value)) it.value = 0; }));
                    else if (i === 2) { z(d.stat.values); ['report_lot_car', 'report_lot_motorcycle', 'report_lot_truck'].forEach(k => { if (blank(d[k])) d[k] = 0; }); }
                    else if (i === 3) d.equipment.forEach(e => { if (blank(e.baik)) e.baik = 0; if (blank(e.rusak)) e.rusak = 0; });
                    this.dirty = true; this.stepError = '';
                },
                stepOk(i) { return !!this.d && i < this.steps.length - 1 && this.stepMissing(i) === 0; },
                /** A box is outlined red once the user tried to leave its step with it empty. */
                miss(i, v) { return !!this.tried[i] && blank(v); },
                /** First step (before `upTo`) that is not completely filled, or -1. A submitted / cancelled report is only viewed, so nothing blocks it. */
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
                /** The user may not continue: show the step that is not complete and what is missing. */
                stopAt(i) {
                    const n = this.stepMissing(i);
                    this.tried = { ...this.tried, [i]: true };
                    this.step = i;
                    if (i === 2) {      // the Casual / Pass tab that still has an empty box
                        const t = this.statKinds().find(k => this.d.stat.columns.filter(c => c.kind === k).some(c => this.d.stat.buckets.some(b => blank(this.d.stat.values[b.code + '|' + c.id]))));
                        if (t) this.statTab = t;
                    }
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
                grandSum(groups) { return groups.reduce((a, g) => a + this.groupSum(g), 0); },
                statKinds() { return [...new Set(this.d.stat.columns.map(c => c.kind))]; },
                statCols(k) { return this.d.stat.columns.filter(c => c.kind === k); },
                statTabTotal(k) { return this.d.stat.columns.filter(c => c.kind === k).reduce((a, c) => a + this.statCol(c), 0); },
                statRow(b, k) { return this.statCols(k).reduce((a, c) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statCol(c) { return this.d.stat.buckets.reduce((a, b) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statAll(k) { return this.d.stat.buckets.reduce((a, b) => a + this.statRow(b, k), 0); },
                eqSum(k) { return this.d.equipment.reduce((a, e) => a + (k === 'total' ? this.equipTotal(e) : num(e[k])), 0); },
                groupSum(grp) { return grp.items.reduce((a, it) => a + num(it.value), 0); },
                fmt(v, key) { return key === 'income' ? 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : String(v); },
                /** Income inputs show 8.004.000; the value stays a plain number. */
                moneyText(it) { return (it.value === '' || it.value === null || it.value === undefined || isNaN(it.value)) ? '' : Number(it.value).toLocaleString('id-ID', { maximumFractionDigits: 2 }); },
                setMoney(it, e) {
                    const digits = e.target.value.replace(/[^0-9]/g, '');
                    it.value = digits === '' ? '' : Number(digits);
                    e.target.value = this.moneyText(it);
                    this.dirty = true;
                },
                groupsOf(g) { const out = []; g.positions.forEach(p => { const n = p.group || ''; let x = out[out.length - 1]; if (!x || x.name !== n) { x = { name: n, positions: [] }; out.push(x); } x.positions.push(p); }); return out; },
                sumPos(p) { return Object.values(p.values).reduce((a, v) => a + num(v), 0); },
                sumShift(g, s) { return g.positions.reduce((a, p) => a + num(p.values[s.id]), 0); },
                sumGroup(g) { return g.positions.reduce((a, p) => a + this.sumPos(p), 0); },
                equipTotal(e) { return num(e.baik) + num(e.rusak); },

                /** A failed save must be seen: the red line at the top is out of sight when the user is at the bottom bar, so it also pops up. */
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
                    this.saving = true; this.errors = '';
                    const d = this.d, body = { action, base_version: (d.report && d.report.version) || '', cpny_id: this.cpny, department_id: this.dept, created_department: this.createdDept, report_date: this.date, is_new: !this.reportId,
                        lot_car: blank(d.report_lot_car) ? '' : d.report_lot_car, lot_motorcycle: blank(d.report_lot_motorcycle) ? '' : d.report_lot_motorcycle, lot_truck: blank(d.report_lot_truck) ? '' : d.report_lot_truck,
                        manpower: [], notes: [], values: [], stat: [], equipment: [] };
                    d.manpower.forEach(g => g.positions.forEach(p => {
                        g.shifts.forEach(s => { if (!blank(p.values[s.id])) body.manpower.push({ position_id: p.id, shift_id: s.id, qty: p.values[s.id] }); });
                        if ((p.remark || '').trim() !== '' || !blank(p.existing)) body.notes.push({ position_id: p.id, remark: p.remark || '', existing: blank(p.existing) ? '' : p.existing });
                    }));
                    [...d.qty, ...d.income].forEach(grp => grp.items.forEach(it => { if (!blank(it.value)) body.values.push({ type_id: it.id, value: it.value }); }));
                    Object.entries(d.stat.values).forEach(([k, v]) => { if (!blank(v)) { const [bucket, type_id] = k.split('|'); body.stat.push({ bucket, type_id: Number(type_id), qty: v }); } });
                    d.equipment.forEach(e => { if (!blank(e.baik) || !blank(e.rusak) || (e.remark || '').trim() !== '') body.equipment.push({ equipment_id: e.id, baik: blank(e.baik) ? 0 : e.baik, rusak: blank(e.rusak) ? 0 : e.rusak, remark: e.remark || '' }); });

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
                        const skipped = out.skipped > 0;   // rows removed in Master Setup while the form was open: the user must see it, so no auto-close
                        window.ddSaved(out, action);
                    }
                    // a new report now has its own address, so a refresh stays on it
                    // a submitted report is read-only now, so it opens in the view page; a draft stays in the editor
                    if (action === 'submit') { setTimeout(() => window.location.replace(cfg.urlView + '/' + out.eid), 900); return; }
                    if (!this.reportId) { setTimeout(() => window.location.replace(cfg.urlEdit + '/' + out.eid), 900); return; }
                    await this.load();
                },

                /** Confirm dialog (SweetAlert when the page has it). */
                async ask(title, text, ok) {
                    if (!window.Swal) return confirm(title + ' ' + text);
                    return (await Swal.fire({ icon: 'question', title, text, showCancelButton: true, confirmButtonText: ok, cancelButtonText: 'Back' })).isConfirmed;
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
