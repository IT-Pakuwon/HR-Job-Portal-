<x-app-layout>
    <x-ts-list-assets />
    @include('pages.opnonteknik.partials.daily-styles')

    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntDailyList({{ Illuminate\Support\Js::from(['companies' => $companies, 'today' => $today, 'monthStart' => $monthStart, 'urlList' => route('opnonteknik.daily.list'), 'urlCreate' => route('opnonteknik.daily.create'), 'urlCheck' => route('opnonteknik.daily.check'), 'urlJobs' => route('opnonteknik.daily.jobs'), 'urlEdit' => url('editdaily-parking'), 'urlView' => url('viewdaily-parking')]) }})" x-init="init()">
        <div class="mb-3 grid auto-rows-fr grid-cols-2 gap-3 lg:grid-cols-7">
            <x-status-card key="all" label="All" icon="📦" tone="all" />
            <x-status-card key="H" label="Draft" icon="📝" tone="yellow" />
            <x-status-card key="D" label="Revise" icon="✏️" tone="violet" />
            <x-status-card key="P" label="On Progress" icon="⏳" tone="blue" />
            <x-status-card key="C" label="Completed" icon="✅" tone="green" />
            <x-status-card key="R" label="Rejected" icon="⛔" tone="red" />
            <x-status-card key="X" label="Cancelled" icon="🚫" tone="all" />
        </div>
        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-col gap-3 rounded-t-xl border-b border-gray-100 px-5 py-3.5 dark:border-white/[0.06] xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-solid fa-clipboard-list"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100">Daily Parking</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Daily reports per company. Open one to edit it, or add today's report.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 max-sm:flex-col max-sm:items-stretch max-sm:*:w-full!">
                    <x-ts-filter icon="fa-building" class="w-56" x-show="companies.length > 1">
                        <select x-model="lf.cpny" @change="loadList()" class="ts-s2" title="Company">
                            <option value="">All Companies</option>
                            @foreach ($companies as $c)<option value="{{ $c->cpny_id }}">{{ $c->cpny_id }} - {{ $c->cpny_name }}</option>@endforeach
                        </select>
                    </x-ts-filter>
                    <x-ts-filter icon="fa-calendar" class="w-44">
                        <input type="date" x-model="lf.from" @change="loadList()" title="From" class="h-10 w-full rounded-lg border border-gray-200 bg-slate-50 pl-9 pr-2 text-[0.8125rem] font-medium text-slate-700 transition hover:border-sky-300 hover:bg-white focus:border-sky-600 focus:bg-white focus:outline-none focus:ring-3 focus:ring-sky-600/15 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200">
                    </x-ts-filter>
                    <x-ts-filter icon="fa-calendar-check" class="w-44">
                        <input type="date" x-model="lf.to" @change="loadList()" title="To" class="h-10 w-full rounded-lg border border-gray-200 bg-slate-50 pl-9 pr-2 text-[0.8125rem] font-medium text-slate-700 transition hover:border-sky-300 hover:bg-white focus:border-sky-600 focus:bg-white focus:outline-none focus:ring-3 focus:ring-sky-600/15 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200">
                    </x-ts-filter>
                    @if ($canFill)
                    <button type="button" @click="addNew()" :disabled="!companies.length"
                        class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-60">
                        <i class="fa-solid fa-plus mr-2 text-xs"></i>Add
                    </button>
                    @endif
                </div>
            </div>
            <div x-show="jobs.length" x-cloak class="border-b border-red-100 bg-red-50/60 px-5 py-3 dark:border-red-500/20 dark:bg-red-500/5">
                <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-red-700 dark:text-red-300"><i class="fa-solid fa-list-check"></i> Job List <span class="rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white" x-text="jobs.length"></span> <span class="text-xs font-normal text-red-600/80 dark:text-red-300/80">Rejected reports to create again</span></div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="j in jobs" :key="j.cpny_id + j.date">
                        <a :href="cfg.urlCreate + '?cpny=' + encodeURIComponent(j.cpny_id) + '&date=' + j.date" class="block min-w-56 max-w-sm rounded-lg border border-red-200 bg-white px-3 py-2 text-left text-xs transition hover:border-red-400 dark:border-red-500/30 dark:bg-white/[0.04]">
                            <div class="font-semibold text-gray-800 dark:text-gray-100"><span x-text="j.date"></span> · <span x-text="j.cpny_id + ' - ' + j.cpny_name"></span></div>
                            <div class="text-gray-500" x-text="j.doc_no + (j.by ? ' · rejected by ' + j.by : '')"></div>
                            <div x-show="j.reason" class="mt-0.5 line-clamp-2 text-red-700 dark:text-red-300" x-text="j.reason"></div>
                            <div class="mt-1 font-semibold text-blue-600">Create again <i class="fa-solid fa-arrow-right text-[0.65rem]"></i></div>
                        </a>
                    </template>
                </div>
            </div>
            <p x-show="!companies.length" class="p-6 text-center text-sm text-gray-500">No company is assigned to your account.</p>
            <div class="relative overflow-x-auto" x-ignore>
                <table id="opntdTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm"></table>
            </div>
        </div>

    </div>

    <script>
        function opntDailyList(cfg) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const esc = v => $('<div>').text(v === null || v === undefined ? '' : v).html();
            // kept outside the Alpine state: a reactive proxy around a DataTable breaks it
            let dt = null;
            let listRows = [];

            return {
                f: { status: 'P' }, counts: { all: 0, H: 0, D: 0, P: 0, C: 0, R: 0, X: 0 },
                companies: cfg.companies, today: cfg.today,
                jobs: [], cfg,
                lf: { cpny: '', from: cfg.monthStart, to: cfg.today },

                init() {
                    this.loadJobs();
                    $('#opntdTable').on('click', 'tbody tr', function (e) {
                        const row = dt && dt.row(this).data();
                        if (!row) return;
                        // a Draft opens the editor (the eye opens the view); every other status opens the view
                        const view = !['H', 'D'].includes(row.status) || $(e.target).closest('.js-view').length;
                        window.location.href = (view ? cfg.urlView : cfg.urlEdit) + '/' + row.eid;
                    });
                    this.loadList();
                },
                /** Add: one report per company and day, so a company that already has a report for the day is stopped here with a pop up, before the form opens. */
                async addNew() {
                    let j = null;
                    try { const res = await fetch(cfg.urlCheck, { headers }); if (res.ok) j = await res.json(); } catch (e) { /* the form still checks on save */ }
                    const free = j ? j.companies.filter(c => !c.report) : [];
                    const used = j ? j.companies.filter(c => c.report) : [];
                    if (!j || free.length) { window.location.href = cfg.urlCreate + (free.length && used.length ? '?cpny=' + encodeURIComponent(free[0].cpny_id) : ''); return; }
                    if (!used.length) return;
                    const link = c => (['H', 'D'].includes(c.report.status) ? cfg.urlEdit : cfg.urlView) + '/' + c.report.eid;
                    const day = new Date(j.date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
                    const rows = used.map(c => '<div style="margin-top:10px;text-align:left"><b>' + esc(c.cpny_id + ' - ' + c.cpny_name) + '</b><br>' + esc(c.report.doc_no) + ' · ' + esc(c.report.status_name) + ' · <a href="' + link(c) + '" style="color:#2563eb;font-weight:600">' + (['H', 'D'].includes(c.report.status) ? 'Edit the Draft' : 'Open the report') + '</a></div>').join('');
                    if (window.Swal) Swal.fire({ icon: 'info', title: 'Report already created', html: 'The report for <b>' + esc(day) + '</b> already exists. Only one report per day.' + rows, confirmButtonText: 'OK' });
                    else if (confirm('The report for ' + day + ' already exists (' + used[0].report.doc_no + '). Open it?')) window.location.href = link(used[0]);
                },
                /* ---------- listing ---------- */
                async loadJobs() {
                    try { const res = await fetch(cfg.urlJobs, { headers }); if (res.ok) this.jobs = (await res.json()).jobs || []; } catch (e) { /* the list still works without it */ }
                },
                async loadList() {
                    const q = new URLSearchParams({ cpny_id: this.lf.cpny, from: this.lf.from, to: this.lf.to });
                    const res = await fetch(cfg.urlList + '?' + q, { headers });
                    listRows = res.ok ? (await res.json()).rows : [];
                    this.counts = { all: listRows.length, H: 0, D: 0, P: 0, C: 0, R: 0, X: 0 };
                    listRows.forEach(r => { if (this.counts[r.status] !== undefined) this.counts[r.status]++; });
                    this.renderList();
                },
                setStatus(key) { this.f.status = key; this.renderList(); },
                renderList() {
                    if (dt) { dt.destroy(); dt = null; }
                    const $t = $('#opntdTable').empty();
                    const rows = this.f.status === 'all' ? listRows : listRows.filter(r => r.status === this.f.status);
                    const tone = { H: 'yellow', D: 'orange', P: 'blue', C: 'green', R: 'red', X: 'slate' };
                    const columns = [
                        { title: 'Doc No', data: 'doc_no', render: (v, type, r) => {
                            if (type !== 'display') return v;
                            // Draft: the number opens the edit page and an eye button opens the read-only view; others: the number opens the view
                            const draft = ['H', 'D'].includes(r.status);
                            return '<div class="flex items-center gap-2.5"><span class="' + (draft ? window.listCls.docEdit : window.listCls.doc) + '">' + window.listDocText(esc(v), draft) + '</span>'
                                + (draft ? '<button type="button" class="js-view ' + window.listCls.view + '" title="View"><i class="fas fa-eye"></i></button>' : '') + '</div>';
                        } },
                        { title: 'Date', data: 'report_date', render: (v, type, r) => type === 'display' ? '<span class="font-medium">' + esc(v) + '</span> <span class="text-xs text-gray-400">' + esc(r.day) + '</span>' : v },
                        { title: 'Day', data: 'day_type', render: (v, type, r) => type === 'display' ? '<div class="flex flex-col items-start gap-1">' + window.listBadge(v === 'Weekend' ? 'orange' : 'slate', v) + (r.holiday ? '<span class="max-w-[11rem] text-[0.6875rem] font-medium leading-tight text-red-500"><i class="fa-solid fa-calendar-day mr-1 text-[0.5625rem]"></i>' + esc(r.holiday) + '</span>' : '') + '</div>' : v },
                        { title: 'Company', data: 'company', render: (v, type) => type === 'display' ? esc(v) : v },
                        { title: 'Department', data: 'created_department', defaultContent: '-', render: (v) => v ? esc(v) : '-' },
                        { title: 'Man Power', data: 'manpower', className: 'text-center tabular-nums' },
                        { title: 'Status', data: 'status_name', render: (v, type, r) => type === 'display' ? window.listBadge(tone[r.status] || 'slate', v) : v },
                        { title: 'Created by', data: 'created_by', defaultContent: '-', render: (v) => v ? esc(v) : '-' },
                        { title: 'Saved at', data: 'saved_at', defaultContent: '-', render: (v) => v ? String(v).substring(0, 16) : '-' },
                    ];
                    const th = 'px-4 py-3 text-left font-medium';
                    $t.append('<thead><tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">'
                        + columns.map(c => '<th class="' + th + (c.className && c.className.indexOf('text-center') > -1 ? ' !text-center' : '') + '">' + esc(c.title) + '</th>').join('') + '</tr></thead><tbody></tbody>');
                    dt = $t.DataTable({
                        data: rows, columns, order: [[1, 'desc'], [0, 'desc']], pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                        dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                        language: { emptyTable: 'No report yet. Use Add to create one.' },
                        createdRow: (tr, r) => { if (r.status === 'X') $(tr).addClass('opacity-60'); },
                    });
                },

            };
        }
    </script>
</x-app-layout>
