<x-app-layout>
    @include('pages.opnonteknik.partials.daily-styles')

    <div class="max-w-9xl mx-auto w-full space-y-3 p-2" x-data="opntDailyView({{ Illuminate\Support\Js::from(['reportId' => $reportId, 'eid' => $eid, 'companies' => $companies, 'departments' => $departments, 'urlData' => route('opnonteknik.daily.data'), 'urlList' => route('opnonteknik.daily'), 'urlApproval' => url('approval'), 'urlAction' => url('operation-non-teknik/daily'), 'urlEdit' => url('editdaily-parking')]) }})" x-init="init()">

        <p x-show="loading" class="p-6 text-center text-sm text-gray-400">Loading...</p>
        <p x-show="error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700" x-text="error"></p>

        <template x-if="d && !loading">
            <div class="space-y-3">
                {{-- Header: document, meta and actions --}}
                <div class="flex flex-wrap items-start gap-x-6 gap-y-4 rounded-xl border border-gray-200 bg-white px-5 py-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="font-mono text-xl font-bold tracking-wide text-gray-900 dark:text-gray-100" x-text="d.report.doc_no"></h1>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass(d.report.status)" x-text="d.report.status_name"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="d.day.type === 'Weekend' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'" x-text="d.day.type + (d.day.holiday ? ' · ' + d.day.holiday : '')"></span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                            <span class="inline-flex items-center gap-1.5"><i class="fa-regular fa-building text-xs text-gray-400"></i><span x-text="companyName()"></span></span>
                            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-sitemap text-xs text-gray-400"></i><span x-text="cfg.departments[d.scope.department_id] || d.scope.department_id"></span></span>
                            <span class="inline-flex items-center gap-1.5"><i class="fa-regular fa-calendar text-xs text-gray-400"></i><span x-text="dateLabel()"></span></span>
                        </div>
                        <p class="mt-2 text-xs text-gray-400">
                            Last saved <span x-text="d.report.updated_at ? String(d.report.updated_at).substring(0, 16) : '-'"></span> by <span x-text="d.report.updated_by || '-'"></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a x-show="d.report.status === 'D'" :href="cfg.urlEdit + '/' + cfg.eid" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"><i class="fa-solid fa-pen text-xs"></i>Continue editing</a>
                        <a :href="cfg.urlList" class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10"><i class="fa-solid fa-arrow-left text-xs"></i>Back to list</a>
                    </div>
                </div>

                {{-- Approval: who has to approve, where it stands, and the buttons when it is the user's turn --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]" x-show="d.report.status !== 'D' || approval.length || d.report.note">
                    <div class="flex flex-wrap items-center gap-3 px-5 py-3.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-signature"></i></span>
                        <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Approval</h2>
                        <div class="flex flex-wrap items-center gap-2" x-show="approval.length">
                            <template x-for="(a, i) in approval" :key="i">
                                <div class="flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs" :class="stepTone(a)">
                                    <span class="font-bold" x-text="'L' + Number(a.aprv_leveling)"></span>
                                    <span class="font-semibold" x-text="a.aprv_name"></span>
                                    <span x-text="stepText(a)"></span>
                                </div>
                            </template>
                        </div>
                        <div class="ml-auto flex flex-wrap items-center gap-2" x-show="d.report.can_act">
                            <button type="button" @click="act('approve')" :disabled="busy" class="inline-flex h-9 items-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"><i class="fa-solid fa-check text-xs"></i>Approve</button>
                            <button type="button" @click="act('revise')" :disabled="busy" class="inline-flex h-9 items-center gap-2 rounded-lg bg-amber-400 px-4 text-sm font-semibold text-amber-950 shadow-sm transition hover:bg-amber-500 disabled:opacity-60"><i class="fa-solid fa-rotate-left text-xs"></i>Revise</button>
                            <button type="button" @click="act('reject')" :disabled="busy" class="inline-flex h-9 items-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-60"><i class="fa-solid fa-xmark text-xs"></i>Reject</button>
                        </div>
                    </div>
                    <p x-show="actError" class="border-t border-red-100 bg-red-50 px-5 py-2 text-sm text-red-700" x-text="actError"></p>
                    <p x-show="d.report.note" class="border-t border-gray-100 px-5 py-2.5 text-sm text-gray-600 dark:border-white/[0.06] dark:text-gray-300">
                        <b x-text="({ CANCEL: 'Cancelled', REJECT: 'Rejected', REVISE: 'Sent back for revision' })[d.report.note && d.report.note.type]"></b>
                        by <span x-text="d.report.note && d.report.note.by"></span>: <span x-text="d.report.note && d.report.note.text"></span>
                    </p>
                </div>

                {{-- Key figures: one row --}}
                <div class="grid grid-cols-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm md:grid-cols-5 dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <template x-for="(k, i) in kpis()" :key="k.label">
                        <div class="px-5 py-3.5" :class="i ? 'md:border-l border-gray-100 dark:border-white/[0.06]' : ''">
                            <div class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400" x-text="k.label"></div>
                            <div class="mt-0.5 text-xl font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="k.value"></div>
                        </div>
                    </template>
                </div>

                {{-- Section index: sticks to the top while scrolling --}}
                <div class="sticky top-0 z-20 -mx-0.5 bg-gray-50/90 px-0.5 py-1 backdrop-blur dark:bg-[#0b1220]/90">
                    <div class="flex gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                        <template x-for="s in sections" :key="s.id">
                            <button type="button" @click="goTo(s.id)" class="whitespace-nowrap rounded-lg px-3.5 py-1.5 text-sm font-semibold transition-colors"
                                :class="active === s.id ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-white/5'" x-text="s.label"></button>
                        </template>
                    </div>
                </div>

                {{-- Man Power --}}
                <section id="sec-manpower" class="scroll-mt-20 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-users"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Man Power</h2>
                        <span class="dd-chip dd-chip-ok ml-auto" x-text="people() + ' people'"></span>
                    </header>
                    <template x-for="g in d.manpower" :key="g.emp_type">
                        <div class="border-b border-gray-100 last:border-b-0 dark:border-white/[0.06]">
                            <div class="flex flex-wrap items-center gap-3 px-5 pb-2 pt-4">
                                <span class="text-sm font-bold text-gray-900 dark:text-gray-100" x-text="g.emp_type"></span>
                                <span class="text-xs text-gray-400" x-text="g.positions.length + (g.positions.length === 1 ? ' position' : ' positions')"></span>
                            </div>
                            <p x-show="!g.positions.length || !g.shifts.length" class="px-5 pb-3 text-sm text-gray-400">Nothing set up.</p>
                            <div class="overflow-x-auto" x-show="g.positions.length && g.shifts.length">
                                <table class="dd-table dd-grid" :class="g.emp_type === 'Outsource' ? 'min-w-[52rem]' : 'min-w-[40rem]'">
                                    <thead>
                                        <tr>
                                            <th>Position</th>
                                            <template x-for="s in g.shifts" :key="s.id">
                                                <th>
                                                    <div x-text="s.name"></div>
                                                    <div x-show="s.time" class="mt-0.5 text-[0.625rem] font-normal normal-case tracking-normal text-gray-400" x-text="s.time"></div>
                                                </th>
                                            </template>
                                            <th>Actual</th>
                                            <template x-if="g.emp_type === 'Outsource'"><th>Existing</th></template>
                                            <template x-if="g.emp_type === 'Outsource'"><th>Diff</th></template>
                                            <th class="dd-l">Comment</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="p in g.positions" :key="p.id">
                                            <tr>
                                                <td class="font-medium text-gray-700 dark:text-gray-200" x-text="p.name"></td>
                                                <template x-for="s in g.shifts" :key="s.id"><td class="dd-num tabular-nums" x-text="show(p.values[s.id])"></td></template>
                                                <td class="dd-num"><span class="dd-total" :class="sumPos(p) ? '' : 'dd-zero'" x-text="sumPos(p)"></span></td>
                                                <template x-if="g.emp_type === 'Outsource'"><td class="dd-num tabular-nums" x-text="show(p.existing)"></td></template>
                                                <template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template>
                                                <td class="dd-l text-gray-600 dark:text-gray-300" x-text="p.remark || '-'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td x-text="'Total ' + g.emp_type"></td>
                                            <template x-for="s in g.shifts" :key="s.id"><td class="dd-num" x-text="sumShift(g, s)"></td></template>
                                            <td class="dd-num"><span class="dd-total" x-text="sumGroup(g)"></span></td>
                                            <template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="groupHasExisting(g) ? sumExisting(g) : '-'"></td></template>
                                            <template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="groupDiffClass(g)" x-text="groupDiffText(g)"></span></td></template>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- Quantity and Income side by side, same height --}}
                <div id="sec-qtyinc" class="grid scroll-mt-20 grid-cols-1 items-stretch gap-3 xl:grid-cols-2">
                    <template x-for="blk in [{ key: 'qty', title: 'Quantity' }, { key: 'income', title: 'Income' }]" :key="blk.key">
                        <section class="flex h-full min-w-0 flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid" :class="blk.key === 'income' ? 'fa-coins' : 'fa-car'"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="blk.title"></h2>
                                <span class="dd-chip dd-chip-ok ml-auto" x-text="fmt(grandSum(d[blk.key]), blk.key)"></span>
                            </header>
                            <p x-show="!d[blk.key].length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                            <table class="dd-table dd-compact w-full" x-show="d[blk.key].length">
                                <thead><tr><th>Item</th><th class="dd-num" x-text="blk.key === 'income' ? 'Amount' : 'Qty'"></th></tr></thead>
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
                                                </td>
                                                <td class="dd-num tabular-nums" x-text="blank(it.value) ? '-' : fmt(num(it.value), blk.key)"></td>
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
                        </section>
                    </template>
                </div>

                {{-- Total Lot + Statistik Lama Parkir --}}
                <section id="sec-stat" class="scroll-mt-20 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-chart-simple"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Statistik Lama Parkir</h2>
                        <span class="ml-auto text-sm text-gray-500 dark:text-gray-400">Total Lot Parkir (<span x-text="d.day.type"></span>): <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="show(lot())"></b></span>
                    </header>
                    <p x-show="!d.stat.columns.length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                    <div class="flex gap-1 px-5 pt-3" x-show="d.stat.columns.length">
                        <template x-for="k in statKinds()" :key="k">
                            <button type="button" @click="statTab = k"
                                :class="statTab === k ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                                <span x-text="k"></span>
                                <span class="rounded-full px-2 py-0.5 text-[0.6875rem] font-bold tabular-nums" :class="statTab === k ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500 dark:bg-white/10'" x-text="statTabTotal(k)"></span>
                            </button>
                        </template>
                    </div>
                    <div class="overflow-x-auto" x-show="d.stat.columns.length">
                        <table class="dd-table dd-grid min-w-[32rem]">
                            <thead>
                                <tr>
                                    <th>Duration</th>
                                    <template x-for="c in statCols()" :key="c.id"><th class="dd-num" x-text="c.vehicle"></th></template>
                                    <th class="dd-num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="b in d.stat.buckets" :key="b.code">
                                    <tr>
                                        <td class="whitespace-nowrap text-gray-700 dark:text-gray-200" x-text="b.label"></td>
                                        <template x-for="c in statCols()" :key="c.id"><td class="dd-num tabular-nums" x-text="show(d.stat.values[b.code + '|' + c.id])"></td></template>
                                        <td class="dd-num"><span class="dd-total" :class="statRow(b) ? '' : 'dd-zero'" x-text="statRow(b)"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>Total</td>
                                    <template x-for="c in statCols()" :key="c.id"><td class="dd-num" x-text="statCol(c)"></td></template>
                                    <td class="dd-num"><span class="dd-total" x-text="statAll()"></span></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                {{-- Parking Equipment --}}
                <section id="sec-equip" class="scroll-mt-20 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-screwdriver-wrench"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Parking Equipment</h2>
                    </header>
                    <p x-show="!d.equipment.length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                    <div class="overflow-x-auto" x-show="d.equipment.length">
                        <table class="dd-table dd-grid min-w-[44rem]">
                            <thead><tr><th>Item</th><th class="dd-num">Total QTY</th><th class="dd-num">Baik</th><th class="dd-num">Rusak</th><th class="dd-l">Keterangan</th></tr></thead>
                            <tbody>
                                <template x-for="e in d.equipment" :key="e.id">
                                    <tr>
                                        <td class="whitespace-nowrap text-gray-700 dark:text-gray-200" x-text="e.name"></td>
                                        <td class="dd-num font-semibold text-gray-700 dark:text-gray-200" x-text="num(e.baik) + num(e.rusak)"></td>
                                        <td class="dd-num tabular-nums" x-text="show(e.baik)"></td>
                                        <td class="dd-num tabular-nums" x-text="show(e.rusak)"></td>
                                        <td class="dd-l text-gray-600 dark:text-gray-300" x-text="e.remark || '-'"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>Total</td>
                                    <td class="dd-num" x-text="d.equipment.reduce((a, e) => a + num(e.baik) + num(e.rusak), 0)"></td>
                                    <td class="dd-num" x-text="d.equipment.reduce((a, e) => a + num(e.baik), 0)"></td>
                                    <td class="dd-num" x-text="d.equipment.reduce((a, e) => a + num(e.rusak), 0)"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>
        </template>
    </div>

    <script>
        function opntDailyView(cfg) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            const blank = v => v === '' || v === null || v === undefined || (typeof v === 'number' && isNaN(v));
            const num = v => blank(v) || isNaN(v) ? 0 : Number(v);
            return {
                cfg, d: null, loading: false, error: '', statTab: '', approval: [], busy: false, actError: '',
                blank, num,
                async init() {
                    await this.load();
                },
                async load() {
                    this.loading = true;
                    const res = await fetch(cfg.urlData + '?' + new URLSearchParams({ report_id: cfg.reportId }), { headers });
                    this.loading = false;
                    if (!res.ok) { this.error = 'Could not load the report (' + res.status + ').'; return; }
                    this.d = await res.json();
                    this.approval = [];
                    if (this.d.report.status !== 'D') {
                        const a = await fetch(cfg.urlApproval + '/' + encodeURIComponent(this.d.report.doc_no) + '/DPKR', { headers });
                        if (a.ok) this.approval = this.lastRound(((await a.json()).data || []).filter(x => x.status !== 'X'));
                    }
                    this.statTab = this.statKinds()[0] || '';
                    window.addEventListener('scroll', () => this.spy(), true);
                },
                show(v) { return blank(v) ? '-' : v; },
                companyName() { const id = this.d.scope.cpny_id, c = cfg.companies.find(x => x.cpny_id === id); return c ? c.cpny_id + ' - ' + c.cpny_name : (this.d.company_name ? id + ' - ' + this.d.company_name : id); },
                dateLabel() { return new Date(this.d.scope.report_date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }); },
                statusClass(st) { return { C: 'bg-green-100 text-green-700', P: 'bg-blue-100 text-blue-700', R: 'bg-red-100 text-red-700', X: 'bg-gray-200 text-gray-600' }[st] || 'bg-yellow-100 text-yellow-700'; },
                /* ---------- approval ---------- */
                /** After a Revise the report is submitted again: show only the latest round (a round starts when the level does not go up). */
                lastRound(rows) {
                    let start = 0;
                    rows.forEach((a, i) => { if (i > 0 && Number(a.aprv_leveling) <= Number(rows[i - 1].aprv_leveling)) start = i; });
                    return rows.slice(start);
                },
                stepTone(a) {
                    if (a.status === 'A') return 'border-emerald-200 bg-emerald-50 text-emerald-700';
                    if (a.status === 'R') return 'border-red-200 bg-red-50 text-red-700';
                    if (a.status === 'D') return 'border-amber-200 bg-amber-50 text-amber-800';
                    return a.aprv_datebefore ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-gray-200 bg-gray-50 text-gray-500';
                },
                stepText(a) {
                    const at = a.aprv_dateafter ? ' · ' + String(a.aprv_dateafter).substring(0, 16).replace('T', ' ') : '';
                    return ({ A: 'Approved', R: 'Rejected', D: 'Revise' })[a.status] ? ({ A: 'Approved', R: 'Rejected', D: 'Revise' })[a.status] + at : (a.aprv_datebefore ? 'Waiting' : 'Not yet');
                },
                /** Approve / Revise / Reject; the last two ask for a reason. */
                async act(kind) {
                    let reason = '';
                    if (kind !== 'approve') {
                        if (window.Swal) {
                            const out = await Swal.fire({ icon: 'warning', title: (kind === 'reject' ? 'Reject ' : 'Revise ') + this.d.report.doc_no + '?', input: 'text', inputPlaceholder: 'Reason (required)',
                                inputValidator: v => (v && v.trim()) ? null : 'Please type the reason', showCancelButton: true, confirmButtonText: kind === 'reject' ? 'Reject' : 'Send back', confirmButtonColor: kind === 'reject' ? '#dc2626' : '#d97706' });
                            if (!out.isConfirmed) return;
                            reason = out.value;
                        } else { reason = prompt('Reason (required)') || ''; if (!reason.trim()) return; }
                    } else if (window.Swal) {
                        const out = await Swal.fire({ icon: 'question', title: 'Approve ' + this.d.report.doc_no + '?', showCancelButton: true, confirmButtonText: 'Approve', confirmButtonColor: '#059669' });
                        if (!out.isConfirmed) return;
                    } else if (!confirm('Approve ' + this.d.report.doc_no + '?')) return;
                    this.busy = true; this.actError = '';
                    const res = await fetch(cfg.urlAction + '/' + this.d.report.id + '/' + kind, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ reason }) });
                    this.busy = false;
                    if (!res.ok) { const j = await res.json().catch(() => ({})); this.actError = j.message || 'Could not ' + kind + ' (' + res.status + ').'; return; }
                    await this.load();
                },
                lot() { return this.d.day.type === 'Weekend' ? this.d.report.lot_weekend : this.d.report.lot_weekday; },
                sections: [
                    { id: 'sec-manpower', label: 'Man Power' }, { id: 'sec-qtyinc', label: 'Quantity & Income' },
                    { id: 'sec-stat', label: 'Statistik & Lot' }, { id: 'sec-equip', label: 'Equipment' },
                ],
                active: 'sec-manpower',
                goTo(id) { const el = document.getElementById(id); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); },
                /** Highlight the section that is nearest to the top while scrolling. */
                spy() {
                    let cur = this.sections[0].id;
                    this.sections.forEach(s => { const el = document.getElementById(s.id); if (el && el.getBoundingClientRect().top <= 140) cur = s.id; });
                    this.active = cur;
                },
                kpis() {
                    const d = this.d;
                    return [
                        { label: 'People', value: this.people() },
                        { label: 'Quantity', value: Number(this.grandSum(d.qty)).toLocaleString('id-ID') },
                        { label: 'Income', value: this.fmt(this.grandSum(d.income), 'income') },
                        { label: 'Total lot', value: this.show(this.lot()) },
                        { label: 'Equipment rusak', value: d.equipment.reduce((a, e) => a + num(e.rusak), 0) },
                    ];
                },
                eqSum(k) { return this.d.equipment.reduce((a, e) => a + num(e[k]), 0); },
                /* ---------- man power ---------- */
                sumPos(p) { return Object.values(p.values || {}).reduce((a, v) => a + num(v), 0); },
                sumShift(g, s) { return g.positions.reduce((a, p) => a + num(p.values[s.id]), 0); },
                sumGroup(g) { return g.positions.reduce((a, p) => a + this.sumPos(p), 0); },
                people() { return this.d.manpower.reduce((a, g) => a + this.sumGroup(g), 0); },
                hasExisting(p) { return !blank(p.existing); },
                signed(x) { return x > 0 ? '+' + x : String(x); },
                diffClass(p) { if (!this.hasExisting(p)) return 'dd-diff-na'; const x = this.sumPos(p) - Number(p.existing); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                diffText(p) { return this.hasExisting(p) ? this.signed(this.sumPos(p) - Number(p.existing)) : '-'; },
                groupHasExisting(g) { return g.positions.some(p => this.hasExisting(p)); },
                sumExisting(g) { return g.positions.reduce((a, p) => a + (this.hasExisting(p) ? Number(p.existing) : 0), 0); },
                groupDiffClass(g) { if (!this.groupHasExisting(g)) return 'dd-diff-na'; const x = this.sumGroup(g) - this.sumExisting(g); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                groupDiffText(g) { return this.groupHasExisting(g) ? this.signed(this.sumGroup(g) - this.sumExisting(g)) : '-'; },
                /* ---------- quantity / income ---------- */
                groupSum(grp) { return grp.items.reduce((a, it) => a + num(it.value), 0); },
                grandSum(groups) { return groups.reduce((a, g) => a + this.groupSum(g), 0); },
                fmt(v, key) { return key === 'income' ? 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : String(v); },
                /* ---------- statistik ---------- */
                statKinds() { return [...new Set(this.d.stat.columns.map(c => c.kind))]; },
                statCols() { return this.d.stat.columns.filter(c => c.kind === this.statTab); },
                statTabTotal(k) { return this.d.stat.columns.filter(c => c.kind === k).reduce((a, c) => a + this.statCol(c), 0); },
                statRow(b) { return this.statCols().reduce((a, c) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statCol(c) { return this.d.stat.buckets.reduce((a, b) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statAll() { return this.d.stat.buckets.reduce((a, b) => a + this.statRow(b), 0); },
            };
        }
    </script>
</x-app-layout>
