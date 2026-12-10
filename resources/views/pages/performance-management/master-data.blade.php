<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2"
         x-data="{ tab: (location.hash || '#approval').replace('#', '') }"
         x-init="$watch('tab', v => history.replaceState(null, '', '#' + v))">
        <div class="flex flex-col gap-4 md:flex-row md:items-start">
            {{-- Sidebar --}}
            <nav class="w-full shrink-0 rounded-xl border border-slate-200 bg-white p-2 dark:border-white/10 dark:bg-gray-900 md:w-60" aria-label="Master Data menu">
                <div class="border-b border-slate-100 px-3 pb-3 pt-2 dark:border-white/10">
                    <p class="text-[0.6875rem] font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">Performance Management</p>
                    <h1 class="mt-1 text-lg font-bold tracking-tight text-slate-900 dark:text-white">Master Data</h1>
                </div>
                <ul class="mt-2 flex flex-wrap gap-1 md:flex-col">
                    @foreach ([
                        ['approval', 'Approval', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                        ['update-user', 'Update User', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                        ['period', 'Period', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
                        ['aspect', 'Aspect', 'M4 6h16M4 12h16M4 18h16'],
                        ['uom', 'UOM', 'M3 8h18M3 16h18M7 5v6m5 2v6m5-14v6'],
                        ['competency', 'Competency', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                    ] as [$key, $label, $icon])
                        <li class="flex-1 md:flex-none">
                            <button type="button" @click="tab = '{{ $key }}'"
                                    :class="tab === '{{ $key }}'
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white'"
                                    class="group relative flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition-all duration-200 ease-out hover:translate-x-1">
                                <span class="absolute inset-y-2 left-0 w-1 origin-center rounded-full bg-blue-600 transition-transform duration-200 dark:bg-blue-400"
                                      :class="tab === '{{ $key }}' ? 'scale-y-100' : 'scale-y-0 group-hover:scale-y-50'"></span>
                                <svg class="h-5 w-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                <span>{{ $label }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Content --}}
            <div class="dt-pretty min-w-0 flex-1 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <section x-show="tab === 'approval'">
                    <div x-ignore>
                    <x-ts-list-header title="Approval" hint="Approval line per karyawan (ms_hr_approval)" icon="fa-user-check" />
                    <div id="apprExportSrc" class="hidden">
                        <a id="apprXlsx" href="#" class="inline-flex h-10 items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-600 hover:text-white active:scale-95 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fa-solid fa-file-excel text-xs"></i>Excel</a>
                        <a id="apprPdf" href="#" class="inline-flex h-10 items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 text-sm font-semibold text-red-600 transition hover:bg-red-600 hover:text-white active:scale-95 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"><i class="fa-solid fa-file-pdf text-xs"></i>PDF</a>
                    </div>

                    @php($inp = 'h-10 w-full rounded-[.625rem] border border-slate-200 bg-slate-50 pl-9 pr-3 text-[.8125rem] font-medium text-slate-700 placeholder:font-normal placeholder:text-slate-400 transition hover:border-sky-300 hover:bg-white focus:border-sky-600 focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-sky-600/15 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 dark:focus:bg-white/10')
                    @php($btn = 'inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition active:scale-95')
                    <x-ts-list-assets />
                    <style>
                        .dt-pretty #apprTable thead th, .dt-pretty #apprTable tbody td, .dt-pretty #apprTable tbody td * { text-align: left !important; }
                        .dt-pretty #apprTable tbody td .flex { justify-content: flex-start; }
                    </style>
                    <form id="apprFilter" class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <x-ts-filter icon="fa-user-check" class="min-w-[14rem] flex-[1.6]">
                            <select name="approver" id="apprApprover" title="Approver"></select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-list-ol" class="min-w-[10rem] flex-1">
                            <select name="approver_line" class="ts-s2" title="Approver position">
                                <option value="">Any line</option>
                                <option value="1">Line 1 only</option>
                                <option value="2">Line 2 only</option>
                                <option value="3">Line 3 only</option>
                                <option value="4">Line 4 only</option>
                            </select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-sitemap" class="min-w-[14rem] flex-[1.4]">
                            <select name="department" class="ts-s2">
                                <option value="">All Department</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-building" class="min-w-[14rem] flex-[1.4]">
                            <select name="company" class="ts-s2">
                                <option value="">All Company</option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <button type="submit" class="{{ $btn }} border-transparent bg-blue-600 text-white hover:bg-blue-500"><i class="fa-solid fa-magnifying-glass text-xs"></i>Filter</button>
                        <button type="button" id="apprReset" class="{{ $btn }} border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"><i class="fa-solid fa-rotate-left text-xs"></i>Reset</button>
                    </form>

                    <div class="relative overflow-x-auto">
                        <table id="apprTable" class="w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                    <th class="px-4 py-3 text-left font-medium">Action</th>
                                    <th class="px-4 py-3 text-left font-medium">Employee</th>
                                    <th class="px-4 py-3 text-left font-medium">Department</th>
                                    <th class="px-4 py-3 text-left font-medium">Company</th>
                                    <th class="px-4 py-3 text-left font-medium">Line 1</th>
                                    <th class="px-4 py-3 text-left font-medium">Line 2</th>
                                    <th class="px-4 py-3 text-left font-medium">Line 3</th>
                                    <th class="px-4 py-3 text-left font-medium">Line 4</th>
                                    <th class="px-4 py-3 text-left font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div id="apprViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                            <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-white/10">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white"><i class="fa-solid fa-sitemap"></i></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Approval line in Talenta</h3>
                                    <p id="apprViewEmp" class="mt-0.5 truncate text-sm text-slate-500 dark:text-slate-400"></p>
                                </div>
                                <button type="button" class="appr-view-close -mr-1 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <div class="px-6 py-5">
                                <p id="apprViewSummary" class="mb-4 hidden text-xs font-medium text-slate-500 dark:text-slate-400"></p>
                                <div id="apprViewBody"></div>
                            </div>
                            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                <button type="button" class="appr-view-close inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:bg-transparent dark:text-slate-300">Close</button>
                                @if ($canEdit)
                                    <button type="button" id="apprViewApply" class="hidden h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500 active:scale-95"><i class="fa-solid fa-pen text-xs"></i>Edit with these lines</button>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($canEdit)
                    <div id="apprModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                            <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-white/10">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white"><i class="fa-solid fa-user-pen"></i></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Edit approval line</h3>
                                    <p id="apprModalEmp" class="mt-0.5 truncate text-sm text-slate-500 dark:text-slate-400"></p>
                                </div>
                                <button type="button" class="appr-close -mr-1 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>

                            <div class="px-6 py-5">
                                <div id="apprTalentaBox" class="flex items-center justify-between gap-3 rounded-xl border border-sky-100 bg-sky-50/60 px-4 py-3 dark:border-sky-500/20 dark:bg-sky-500/5">
                                    <div class="min-w-0">
                                        <div class="text-[0.6875rem] font-semibold uppercase tracking-wider text-sky-700/70 dark:text-sky-300/70">Approver in Talenta</div>
                                        <div id="apprTalentaText" class="mt-0.5 truncate text-sm font-medium text-slate-700 dark:text-slate-200"></div>
                                    </div>
                                    <button type="button" id="apprUseTalenta" class="shrink-0 rounded-lg border border-sky-200 bg-white px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-600 hover:text-white active:scale-95 dark:border-sky-500/30 dark:bg-transparent dark:text-sky-300">Use as Line 1</button>
                                </div>

                                <div class="mt-5 space-y-4">
                                    @foreach ([1, 2, 3, 4] as $n)
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">{{ $n }}</span>
                                            <div class="min-w-0 flex-1">
                                                <div class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-slate-400">Line {{ $n }}</div>
                                                <x-ts-filter icon="fa-user-check">
                                                    <select class="appr-line w-full" data-line="{{ $n - 1 }}"></select>
                                                </x-ts-filter>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <p id="apprErr" class="mt-4 hidden rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300"></p>
                            </div>

                            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                <button type="button" class="appr-close inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:bg-transparent dark:text-slate-300">Cancel</button>
                                <button type="button" id="apprSave" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 active:scale-95 disabled:opacity-60"><i class="fa-solid fa-check text-xs"></i>Save</button>
                            </div>
                        </div>
                    </div>
                    @endif

                    <script>
                        $(function () {
                            const dataUrl = @json(route('performance-management.master-data.approval-data'));
                            const exportUrl = @json(url('/performance-management/master-data/approval-export'));
                            const $form = $('#apprFilter');
                            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                            const dash = '<span class="text-slate-300">-</span>';
                            // Name on top, "username - NPK" below (ms_hr_approval mixes both spellings)
                            const ids = p => [p.username, p.npk].filter((v, i, a) => v && a.indexOf(v) === i).join(' - ');
                            const person = p => p && (p.name || ids(p))
                                ? `<div class="font-medium text-slate-800 dark:text-slate-100">${esc(p.name) || esc(ids(p))}</div>${p.name && ids(p) ? `<div class="text-xs text-slate-400">${esc(ids(p))}</div>` : ''}`
                                : (p ? esc(p.raw) : dash);
                            const line = v => v ? esc(v) : dash;
                            const lineCol = i => ({ data: 'line_people.' + i, render: v => person(v) });
                            const query = () => new URLSearchParams($form.serialize());

                            const pickUrl = @json(route('performance-management.master-data.approval-users'));
                            // dropdown row: name (NPK) with the department underneath
                            const pickRow = o => {
                                if (!o.id) return o.text;
                                const $r = $('<div></div>');
                                $('<div class="text-sm"></div>').text(o.text).appendTo($r);
                                if (o.dept) $('<div class="text-xs text-slate-400"></div>').text(o.dept).appendTo($r);
                                return $r;
                            };
                            $('#apprApprover').select2({
                                width: '100%', dropdownCssClass: 'sppb-s2-dropdown', placeholder: 'Any approver', allowClear: true, templateResult: pickRow,
                                ajax: { url: pickUrl, delay: 250, dataType: 'json', data: p => ({ q: p.term || '' }), processResults: j => j },
                            });

                            const dt = $('#apprTable').DataTable({
                                drawCallback() { $(this.api().table().container()).find('thead th, tbody td, tbody td *').each(function () { this.style.setProperty('text-align', 'left', 'important'); }); },
                                serverSide: true,
                                processing: true,
                                ordering: false,
                                searching: true,
                                searchDelay: 400,
                                language: { search: '', searchPlaceholder: 'Search…' },
                                pageLength: 10,
                                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                                dom: '<"dt-toolbar"l<"appr-export">f>rtip',
                                initComplete() { $('#apprTable').closest('.dt-pretty').find('.appr-export').addClass('flex items-center gap-2 mr-auto').append($('#apprExportSrc').children().removeClass('hidden')); },
                                ajax(d, cb) {
                                    const p = query();
                                    p.set('page', d.length > 0 ? Math.floor(d.start / d.length) + 1 : 1);
                                    p.set('per_page', d.length);
                                    p.set('search', d.search.value || '');
                                    fetch(dataUrl + '?' + p, { headers: { Accept: 'application/json' } })
                                        .then(r => r.ok ? r.json() : Promise.reject(r))
                                        .then(j => cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data }))
                                        .catch(() => cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [], error: 'Failed to load' }));
                                },
                                columns: [
                                    { data: null, orderable: false, render: () => `<div class="flex items-center gap-1.5 whitespace-nowrap">
                                        @if ($canEdit)<button type="button" class="appr-edit ${window.tsEditCls || ''}" title="Edit approval line"><i class="fa-solid fa-pen"></i></button>@endif
                                        <button type="button" class="appr-view ${window.listCls ? window.listCls.view : ''}" title="Look up approval line in Talenta"><i class="fa-solid fa-magnifying-glass"></i></button>
                                    </div>` },
                                    { data: null, render: (v, t, r) => person({ name: r.name, username: r.username, npk: r.employee_id, raw: r.key }) },
                                    { data: 'department', render: line },
                                    { data: 'company', render: line },
                                    lineCol(0),
                                    lineCol(1),
                                    lineCol(2),
                                    lineCol(3),
                                    { data: 'status', render: (v) => window.listBadge ? window.listBadge(v === 'Active' ? 'green' : 'red', esc(v), true) : esc(v) },
                                ],
                            });

                            $form.on('submit', e => { e.preventDefault(); dt.ajax.reload(); });
                            $('#apprReset').on('click', () => {
                                $form[0].reset();
                                $('#apprApprover').empty().trigger('change');
                                $form.find('select.ts-s2').val('').trigger('change');
                                dt.ajax.reload();
                            });
                            @if ($canEdit)
                            const usersUrl = @json(route('performance-management.master-data.approval-users'));
                            const updateUrl = @json(route('performance-management.master-data.approval-update'));
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                            const $modal = $('#apprModal');
                            const $lines = $modal.find('select.appr-line');
                            let editing = null;

                            $lines.each(function () {
                                $(this).select2({
                                    width: '100%', dropdownParent: $modal, dropdownCssClass: 'sppb-s2-dropdown',
                                    placeholder: 'Search name / NPK / department', allowClear: true, minimumInputLength: 0, templateResult: pickRow,
                                    ajax: { url: usersUrl, delay: 250, dataType: 'json', data: p => ({ q: p.term || '' }), processResults: j => j },
                                });
                            });
                            const setLine = ($s, id, name) => {
                                $s.empty();
                                if (id) $s.append(new Option((name ? name + ' (' + id + ')' : id), id, true, true));
                                $s.trigger('change');
                            };
                            const showModal = on => $modal.toggleClass('hidden', !on).toggleClass('flex', on);
                            const showErr = m => $('#apprErr').text(m || '').toggleClass('hidden', !m);

                            $('#apprTable tbody').on('click', '.appr-edit', function () {
                                const r = dt.row($(this).closest('tr')).data();
                                if (!r) return;
                                editing = r;
                                $('#apprModalEmp').text((r.name || '-') + ' (' + r.employee_id + ')');
                                $lines.each(function (i) { const p = (r.line_people || [])[i]; setLine($(this), p ? (p.npk || p.username || p.raw) : '', p ? p.name : ''); });
                                $('#apprTalentaText').text(r.talenta ? r.talenta.name + ' (' + r.talenta.id + ')' : 'No approver in Talenta');
                                $('#apprUseTalenta').toggle(!!r.talenta);
                                showErr('');
                                showModal(true);
                            });
                            $('#apprViewApply').on('click', function () {
                                if (!viewed?.chain) return;
                                const r = viewed;
                                editing = r;
                                $('#apprModalEmp').text((r.name || '-') + ' (' + r.employee_id + ')');
                                $lines.each(function (i) { const c = r.chain[i]; setLine($(this), c ? c.id : '', c ? c.name : ''); });
                                $('#apprTalentaText').text(r.chain.length ? r.chain.map(c => c.name).join(' → ') : 'No approver in Talenta');
                                $('#apprUseTalenta').toggle(!!r.talenta);
                                showErr('');
                                showView(false);
                                showModal(true);
                            });
                            $('#apprUseTalenta').on('click', () => { if (editing?.talenta) setLine($lines.eq(0), editing.talenta.id, editing.talenta.name); });
                            $modal.on('click', e => { if (e.target === $modal[0]) showModal(false); });
                            $modal.find('.appr-close').on('click', () => showModal(false));
                            $(document).on('keydown', e => { if (e.key === 'Escape') showModal(false); });

                            $('#apprSave').on('click', function () {
                                const btn = this;
                                btn.disabled = true; showErr('');
                                fetch(updateUrl, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                                    body: JSON.stringify({ employee_id: editing.key, lines: $lines.map(function () { return $(this).val() || ''; }).get() }),
                                }).then(async r => {
                                    const j = await r.json().catch(() => ({}));
                                    if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Failed to save'));
                                    showModal(false);
                                    dt.ajax.reload(null, false);
                                }).catch(e => showErr(e.message)).finally(() => { btn.disabled = false; });
                            });
                            @endif
                            const talentaUrl = @json(route('performance-management.master-data.approval-talenta'));
                            const $vm = $('#apprViewModal');
                            const showView = on => $vm.toggleClass('hidden', !on).toggleClass('flex', on);
                            let viewed = null;
                            $('#apprTable tbody').on('click', '.appr-view', function () {
                                const r = dt.row($(this).closest('tr')).data();
                                if (!r) return;
                                viewed = r;
                                $('#apprViewEmp').text((r.name || '-') + ' (' + r.employee_id + ')');
                                $('#apprViewSummary').addClass('hidden');
                                $('#apprViewBody').html('<p class="text-sm text-slate-400">Loading…</p>');
                                $('#apprViewApply').addClass('hidden').removeClass('inline-flex');
                                showView(true);
                                fetch(talentaUrl + '?' + new URLSearchParams({ employee_id: r.key }), { headers: { Accept: 'application/json' } })
                                    .then(async res => { const j = await res.json().catch(() => ({})); if (!res.ok) throw new Error(j.message || 'Failed to load'); return j; })
                                    .then(j => {
                                        viewed.chain = j.chain;
                                        if (!j.chain.length) { $('#apprViewBody').html('<p class="text-sm text-slate-500">No approval line set in Talenta.</p>'); return; }
                                        const total = j.chain.length;
                                        const matches = j.chain.filter(c => j.current[c.level - 1] === c.id).length;
                                        $('#apprViewSummary').removeClass('hidden').text(matches === total ? 'All ' + total + ' lines match the current approval line.' : matches + ' of ' + total + ' lines match the current approval line.');
                                        const initials = n => (n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
                                        $('#apprViewBody').html(j.chain.map((c, i) => {
                                            const mine = j.current[c.level - 1];
                                            const ok = mine === c.id;
                                            const chip = ok
                                                ? '<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[0.6875rem] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30"><i class="fa-solid fa-check text-[0.625rem]"></i>Matches</span>'
                                                : '<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[0.6875rem] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">' + (j.current_names[c.level - 1] ? 'Differs' : 'Not set') + '</span>';
                                            const sub = ok ? '' : '<div class="mt-1 text-[0.6875rem] text-amber-600 dark:text-amber-400">Line ' + c.level + ' now: ' + (j.current_names[c.level - 1] ? esc(j.current_names[c.level - 1]) : 'empty') + '</div>';
                                            const last = i === total - 1;
                                            return `<div class="relative flex gap-3 ${last ? '' : 'pb-4'}">
                                                ${last ? '' : '<span class="absolute left-[1.125rem] top-10 bottom-0 w-px bg-slate-200 dark:bg-white/10"></span>'}
                                                <span class="relative z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-700 ring-4 ring-white dark:bg-blue-500/10 dark:text-blue-300 dark:ring-gray-900">${esc(initials(c.name))}</span>
                                                <div class="min-w-0 flex-1 pt-0.5">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <div class="text-[0.6875rem] font-semibold uppercase tracking-wider text-slate-400">Line ${c.level}</div>
                                                            <div class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">${esc(c.name)}</div>
                                                            <div class="truncate text-xs text-slate-500 dark:text-slate-400">${esc(c.position) || '-'} · <span class="tabular-nums">${esc(c.id)}</span></div>
                                                        </div>
                                                        ${chip}
                                                    </div>${sub}
                                                </div>
                                            </div>`;
                                        }).join(''));
                                        $('#apprViewApply').removeClass('hidden').addClass('inline-flex');
                                    })
                                    .catch(e => $('#apprViewBody').html('<p class="text-sm text-red-600">' + esc(e.message) + '</p>'));
                            });
                            $vm.on('click', e => { if (e.target === $vm[0]) showView(false); });
                            $vm.find('.appr-view-close').on('click', () => showView(false));
                            $(document).on('keydown', e => { if (e.key === 'Escape') showView(false); });
                            $('#apprXlsx').on('click', function () { this.href = exportUrl + '/xlsx?' + query() + '&search=' + encodeURIComponent(dt.search()); });
                            $('#apprPdf').on('click', function () { this.href = exportUrl + '/pdf?' + query() + '&search=' + encodeURIComponent(dt.search()); });
                        });
                    </script>
                    </div>
                </section>

                <section x-show="tab === 'update-user'" x-cloak>
                    <div x-ignore>
                    <x-ts-list-header title="Update User" hint="Resigned employees from Talenta: deactivate their approval record, or move their data to a new NPK" icon="fa-user-clock" />

                    <form id="uuFilter" class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <x-ts-filter icon="fa-sitemap" class="min-w-[14rem] flex-[1.4]">
                            <select name="department" class="ts-s2">
                                <option value="">All Department</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-building" class="min-w-[14rem] flex-[1.4]">
                            <select name="company" class="ts-s2">
                                <option value="">All Company</option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-user-check" class="min-w-[14rem] flex-[1.2]">
                            <select name="state" class="ts-s2">
                                <option value="">All Resigned</option>
                                <option value="rehired">Rehired (new NPK found)</option>
                                <option value="pending">Rehired, not transferred yet</option>
                                <option value="transferred">NPK transferred</option>
                            </select>
                        </x-ts-filter>
                        <button type="submit" class="{{ $btn }} border-transparent bg-blue-600 text-white hover:bg-blue-500"><i class="fa-solid fa-magnifying-glass text-xs"></i>Filter</button>
                        <button type="button" id="uuReset" class="{{ $btn }} border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"><i class="fa-solid fa-rotate-left text-xs"></i>Reset</button>
                    </form>

                    <div id="uuExportSrc" class="hidden">
                        <button type="button" id="uuHistoryAll" class="{{ $btn }} border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"><i class="fa-solid fa-clock-rotate-left text-xs"></i>NPK history</button>
                    </div>

                    <div class="relative overflow-x-auto">
                        <table id="uuTable" class="w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                    <th class="px-4 py-3 text-left font-medium">Action</th>
                                    <th class="px-4 py-3 text-left font-medium">Employee</th>
                                    <th class="px-4 py-3 text-left font-medium">Employee ID</th>
                                    <th class="px-4 py-3 text-left font-medium">New ID</th>
                                    <th class="px-4 py-3 text-left font-medium">Resigned</th>
                                    <th class="px-4 py-3 text-left font-medium">Approval record</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <style>.dt-pretty #uuTable thead th, .dt-pretty #uuTable tbody td, .dt-pretty #uuTable tbody td * { text-align: left !important; }
                    .dt-pretty #uuTable tbody td .flex { justify-content: flex-start; }</style>

                    {{-- Transfer NPK --}}
                    <div id="uuTransferModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                        <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                            <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-white/10">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white"><i class="fa-solid fa-right-left"></i></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Transfer to new NPK</h3>
                                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Same name, date of birth and NIK, new Employee ID.</p>
                                </div>
                                <button type="button" class="uu-close -mr-1 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <div class="px-6 py-5">
                                <div id="uuTransferBody" class="text-sm text-slate-500">Loading…</div>
                                <label class="mt-4 block text-[0.6875rem] font-semibold uppercase tracking-wider text-slate-400">Note (optional)</label>
                                <input type="text" id="uuNote" maxlength="500" class="mt-1 h-10 w-full rounded-[.625rem] border border-slate-200 bg-slate-50 px-3 text-[.8125rem] text-slate-700 focus:border-sky-600 focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-sky-600/15 dark:border-white/10 dark:bg-white/5 dark:text-gray-200" placeholder="e.g. Rehired as contract staff">
                                <p id="uuErr" class="mt-4 hidden rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-600"></p>
                            </div>
                            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                <button type="button" class="uu-close inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:bg-transparent dark:text-slate-300">Cancel</button>
                                <button type="button" id="uuConfirm" class="hidden h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 active:scale-95 disabled:opacity-60"><i class="fa-solid fa-check text-xs"></i>Transfer NPK</button>
                            </div>
                        </div>
                    </div>

                    {{-- History --}}
                    <div id="uuHistoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                        <div class="flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                            <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-white/10">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white"><i class="fa-solid fa-clock-rotate-left"></i></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">NPK transfer history</h3>
                                    <p id="uuHistoryHint" class="mt-0.5 text-sm text-slate-500 dark:text-slate-400"></p>
                                </div>
                                <button type="button" class="uu-close -mr-1 flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <div id="uuHistoryBody" class="overflow-y-auto px-6 py-4"></div>
                        </div>
                    </div>

                    <script>
                        $(function () {
                            const dataUrl = @json(route('performance-management.master-data.update-user-data'));
                            const historyUrl = @json(route('performance-management.master-data.update-user-history'));
                            const previewUrl = @json(route('performance-management.master-data.update-user-transfer-preview'));
                            const transferUrl = @json(route('performance-management.master-data.update-user-transfer'));
                            const deactivateUrl = @json(route('performance-management.master-data.update-user-deactivate'));
                            const canEdit = @json((bool) $canEdit);
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                            const dash = '<span class="text-slate-300">-</span>';
                            const $form = $('#uuFilter');
                            const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) })
                                .then(async r => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Request failed')); return j; });
                            const modal = ($m, on) => $m.toggleClass('hidden', !on).toggleClass('flex', on);
                            const btnCls = (extra) => 'inline-flex h-8 w-8 items-center justify-center rounded-md border text-xs transition-all duration-200 hover:-translate-y-0.5 hover:text-white hover:shadow-md active:translate-y-0 active:scale-90 ' + extra;
                            const badge = (tone, text) => window.listBadge ? window.listBadge(tone, esc(text), true) : esc(text);

                            const dt = $('#uuTable').DataTable({
                                drawCallback() { $(this.api().table().container()).find('thead th, tbody td, tbody td *').each(function () { this.style.setProperty('text-align', 'left', 'important'); }); },
                                serverSide: true, processing: true, ordering: false, searching: true, searchDelay: 400, pageLength: 10,
                                language: { search: '', searchPlaceholder: 'Search…' },
                                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                                dom: '<"dt-toolbar"l<"uu-extra">f>rtip',
                                initComplete() { $('#uuTable').closest('.dt-pretty').find('.uu-extra').addClass('flex items-center gap-2 mr-auto').append($('#uuExportSrc').children().removeClass('hidden')); },
                                ajax(d, cb) {
                                    const p = new URLSearchParams($form.serialize());
                                    p.set('page', d.length > 0 ? Math.floor(d.start / d.length) + 1 : 1);
                                    p.set('per_page', d.length);
                                    p.set('search', d.search.value || '');
                                    fetch(dataUrl + '?' + p, { headers: { Accept: 'application/json' } })
                                        .then(r => r.ok ? r.json() : Promise.reject(r))
                                        .then(j => cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data }))
                                        .catch(() => cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [], error: 'Failed to load' }));
                                },
                                columns: [
                                    { data: null, render: (v, t, r) => {
                                        const b = [];
                                        if (canEdit && r.approval === 'Active') b.push(`<button type="button" class="uu-off ${btnCls('border-red-100 bg-red-50 text-red-600 hover:border-red-600 hover:bg-red-600')}" title="Deactivate approval record"><i class="fa-solid fa-user-slash"></i></button>`);
                                        if (canEdit && r.approval === 'Deactivated') b.push(`<button type="button" class="uu-on ${btnCls('border-emerald-200 bg-emerald-50 text-emerald-700 hover:border-emerald-600 hover:bg-emerald-600')}" title="Reactivate approval record"><i class="fa-solid fa-rotate-left"></i></button>`);
                                        if (canEdit && r.match && !r.transfer) b.push(`<button type="button" class="uu-transfer ${btnCls('border-amber-200 bg-amber-50 text-amber-800 hover:border-amber-500 hover:bg-amber-500')}" title="Transfer to new NPK"><i class="fa-solid fa-right-left"></i></button>`);
                                        if (r.transfer) b.push(`<button type="button" class="uu-hist ${btnCls('border-blue-100 bg-blue-50 text-blue-700 hover:border-blue-600 hover:bg-blue-600')}" title="NPK history"><i class="fa-solid fa-clock-rotate-left"></i></button>`);
                                        return `<div class="flex items-center gap-1.5 whitespace-nowrap">${b.join('') || dash}</div>`;
                                    } },
                                    { data: 'name', render: v => `<span class="font-medium text-slate-800 dark:text-slate-100">${esc(v)}</span>` },
                                    { data: 'employee_id', render: (v, t, r) => `<div class="tabular-nums font-medium text-slate-800 dark:text-slate-100">${esc(v)}</div>`
                                        + (r.department ? `<div class="text-xs text-slate-500">${esc(r.department)}</div>` : '')
                                        + (r.company ? `<div class="text-xs text-slate-400">${esc(r.company)}</div>` : '') },
                                    { data: null, render: (v, t, r) => r.transfer
                                        ? `<div class="tabular-nums font-medium text-emerald-700 dark:text-emerald-300">${esc(r.transfer.new)}</div><div class="text-xs text-slate-400">Transferred by ${esc(r.transfer.by)} · ${esc(r.transfer.at)}</div>`
                                        : (r.match ? `<div class="tabular-nums font-medium text-amber-700 dark:text-amber-300">${esc(r.match.npk)}</div>`
                                            + (r.match.department ? `<div class="text-xs text-slate-500">${esc(r.match.department)}</div>` : '')
                                            + (r.match.company ? `<div class="text-xs text-slate-400">${esc(r.match.company)}</div>` : '') : dash) },
                                    { data: 'resign_date', render: v => v ? esc(v) : dash },
                                    { data: 'approval', render: v => v === 'Active' ? badge('green', 'Active') : (v === 'Deactivated' ? badge('red', 'Deactivated') : dash) },
                                ],
                            });
                            if (window.ResizeObserver) new ResizeObserver(() => dt.columns.adjust()).observe(document.getElementById('uuTable').parentElement);

                            $form.on('submit', e => { e.preventDefault(); dt.ajax.reload(); });
                            $('#uuReset').on('click', () => { $form[0].reset(); $form.find('select.ts-s2').val('').trigger('change'); dt.ajax.reload(); });

                            const rowOf = el => dt.row($(el).closest('tr')).data();
                            const toggle = (r, active) => {
                                const msg = active ? `Reactivate the approval record of ${r.name} (${r.employee_id})?` : `Deactivate the approval record of ${r.name} (${r.employee_id})?\nThey will no longer appear in reports.`;
                                if (!confirm(msg)) return;
                                post(deactivateUrl, { employee_id: r.employee_id, active: active }).then(() => dt.ajax.reload(null, false)).catch(e => alert(e.message));
                            };
                            $('#uuTable tbody').on('click', '.uu-off', function () { const r = rowOf(this); if (r) toggle(r, false); });
                            $('#uuTable tbody').on('click', '.uu-on', function () { const r = rowOf(this); if (r) toggle(r, true); });

                            // ── transfer ──
                            const $tm = $('#uuTransferModal');
                            let pair = null;
                            const labels = { approval_record: 'Approval record', appraisals: 'Appraisals', appraisals_history: 'Appraisal history', target_templates: 'Target templates' };
                            const showErr = m => $('#uuErr').text(m || '').toggleClass('hidden', !m);
                            $('#uuTable tbody').on('click', '.uu-transfer', function () {
                                const r = rowOf(this);
                                if (!r || !r.match) return;
                                pair = { old: r.employee_id, new: r.match.npk };
                                $('#uuTransferBody').html('<p class="text-sm text-slate-400">Loading…</p>');
                                $('#uuConfirm').addClass('hidden').removeClass('inline-flex');
                                $('#uuNote').val(''); showErr('');
                                modal($tm, true);
                                fetch(previewUrl + '?' + new URLSearchParams(pair), { headers: { Accept: 'application/json' } })
                                    .then(async res => { const j = await res.json().catch(() => ({})); if (!res.ok) throw new Error(j.message || 'Failed to load'); return j; })
                                    .then(j => {
                                        const card = (t, p, sub) => `<div class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 dark:border-white/10"><div class="text-[0.6875rem] font-semibold uppercase tracking-wider text-slate-400">${t}</div><div class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">${esc(p.name)}</div><div class="text-xs text-slate-500">${esc(p.npk)}${sub ? ' · ' + esc(sub) : ''}</div></div>`;
                                        const rows = Object.entries(labels).map(([k, l]) => `<li class="flex justify-between"><span>${l}</span><span class="font-semibold tabular-nums">${j.counts[k]}</span></li>`).join('');
                                        $('#uuTransferBody').html(`<div class="flex items-center gap-3">${card('Old NPK (resigned)', j.old, j.old.resign_date)}<i class="fa-solid fa-arrow-right text-slate-300"></i>${card('New NPK', j.new, j.new.position)}</div>
                                            <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-slate-400">Rows that will be updated</p>
                                            <ul class="mt-2 space-y-1 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">${rows}</ul>
                                            ${j.counts.new_has_approval_record ? '<p class="mt-3 text-xs text-amber-700">The new NPK already has an approval record. It stays as it is, and the old record is deactivated instead of renamed.</p>' : ''}`);
                                        $('#uuConfirm').removeClass('hidden').addClass('inline-flex');
                                    })
                                    .catch(e => $('#uuTransferBody').html('<p class="text-sm text-red-600">' + esc(e.message) + '</p>'));
                            });
                            $('#uuConfirm').on('click', function () {
                                const btn = this; btn.disabled = true; showErr('');
                                post(transferUrl, { ...pair, note: $('#uuNote').val() })
                                    .then(() => { modal($tm, false); dt.ajax.reload(null, false); })
                                    .catch(e => showErr(e.message)).finally(() => { btn.disabled = false; });
                            });

                            // ── history ──
                            const $hm = $('#uuHistoryModal');
                            const openHistory = npk => {
                                $('#uuHistoryHint').text(npk ? 'NPK ' + npk : 'All transfers');
                                $('#uuHistoryBody').html('<p class="text-sm text-slate-400">Loading…</p>');
                                modal($hm, true);
                                fetch(historyUrl + '?' + new URLSearchParams(npk ? { npk } : {}), { headers: { Accept: 'application/json' } })
                                    .then(r => r.ok ? r.json() : Promise.reject())
                                    .then(j => {
                                        if (!j.data.length) { $('#uuHistoryBody').html('<p class="text-sm text-slate-500">No NPK transfers yet.</p>'); return; }
                                        $('#uuHistoryBody').html(`<table class="w-full text-sm"><thead><tr class="text-left text-[0.6875rem] uppercase tracking-wider text-slate-400"><th class="pb-2 pr-3">When</th><th class="pb-2 pr-3">Name</th><th class="pb-2 pr-3">NPK</th><th class="pb-2 pr-3">By</th><th class="pb-2">Rows</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-white/5">`
                                            + j.data.map(h => `<tr class="align-top"><td class="py-2 pr-3 whitespace-nowrap text-slate-500">${esc(h.at)}</td><td class="py-2 pr-3 font-medium text-slate-800 dark:text-slate-100">${esc(h.name)}${h.note ? `<div class="text-xs font-normal text-slate-400">${esc(h.note)}</div>` : ''}</td><td class="py-2 pr-3 whitespace-nowrap"><span class="text-slate-500">${esc(h.old)}</span> <i class="fa-solid fa-arrow-right mx-1 text-xs text-slate-300"></i> <span class="font-semibold text-emerald-700">${esc(h.new)}</span></td><td class="py-2 pr-3 whitespace-nowrap text-slate-500">${esc(h.by)}</td><td class="py-2 text-xs text-slate-400">${Object.entries(labels).filter(([k]) => h.counts[k]).map(([k, l]) => esc(l) + ' ' + h.counts[k]).join(', ') || '-'}</td></tr>`).join('')
                                            + '</tbody></table>');
                                    })
                                    .catch(() => $('#uuHistoryBody').html('<p class="text-sm text-red-600">Failed to load.</p>'));
                            };
                            $('#uuTable tbody').on('click', '.uu-hist', function () { const r = rowOf(this); if (r) openHistory(r.employee_id); });
                            $(document).on('click', '#uuHistoryAll', () => openHistory(''));

                            $('.uu-close').on('click', function () { modal($(this).closest('.fixed'), false); });
                            $tm.add($hm).on('click', function (e) { if (e.target === this) modal($(this), false); });
                            $(document).on('keydown', e => { if (e.key === 'Escape') { modal($tm, false); modal($hm, false); } });
                        });
                    </script>
                    </div>
                </section>

                <section x-show="tab === 'period'" x-cloak>
                    <div x-ignore>
                    <x-ts-list-header title="Period" hint="Planning, Monitoring and Year-End windows per year (ms_hr_periode)" icon="fa-calendar-days" />
                    <x-ts-list-assets />
                    <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                        <p class="text-sm text-slate-500">Create and Copy Template only work while today is inside the window and the period is Active.</p>
                        @if ($canEdit)
                            <button type="button" id="pdAdd" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border border-transparent bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500 active:scale-95"><i class="fa-solid fa-plus text-xs"></i>Add period</button>
                        @endif
                    </div>
                    <div class="relative overflow-x-auto">
                        <table id="pdTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                    <th class="px-4 py-3 text-left font-medium">Year</th>
                                    <th class="px-4 py-3 text-left font-medium">Status</th>
                                    <th class="px-4 py-3 text-left font-medium">Planning</th>
                                    <th class="px-4 py-3 text-left font-medium">Monitoring</th>
                                    <th class="px-4 py-3 text-left font-medium">Year-End</th>
                                    <th class="px-4 py-3 text-left font-medium">Period</th>
                                    @if ($canEdit)<th class="px-4 py-3 text-left font-medium">Action</th>@endif
                                </tr>
                            </thead>
                            <tbody id="pdBody"><tr><td colspan="7" class="px-4 py-6 text-slate-400">Loading…</td></tr></tbody>
                        </table>
                    </div>

                    <div id="pdModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
                        <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10">
                                <h3 id="pdTitle" class="text-base font-bold tracking-tight text-slate-900 dark:text-white">Period</h3>
                                <button type="button" class="pd-close flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <form id="pdForm" class="grid grid-cols-1 gap-4 px-6 py-5 sm:grid-cols-2">
                                <input type="hidden" name="id">
                                @php($pin = 'mt-1 h-10 w-full rounded-[.625rem] border border-slate-200 bg-slate-50 px-3 text-[.8125rem] text-slate-700 focus:border-sky-600 focus:bg-white focus:outline-none')
                                @php($plb = 'block text-[0.6875rem] font-semibold uppercase tracking-wider text-slate-400')
                                <label class="{{ $plb }}">Year<input type="number" name="periode" min="2000" max="2100" required class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Status
                                    <select name="status" class="{{ $pin }}"><option value="A">Active</option><option value="X">Inactive</option></select>
                                </label>
                                <label class="{{ $plb }}">Period start<input type="date" name="start" required class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Period end<input type="date" name="end" required class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Planning start<input type="date" name="plan_start" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Planning end<input type="date" name="plan_end" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Monitoring start<input type="date" name="monitoring_start" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Monitoring end<input type="date" name="monitoring_end" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Year-End start<input type="date" name="year_end_start" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Year-End end<input type="date" name="year_end_end" class="{{ $pin }}"></label>
                                <label class="{{ $plb }}">Due date<input type="date" name="duedate" class="{{ $pin }}"></label>
                                <p id="pdErr" class="hidden rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-600 sm:col-span-2"></p>
                            </form>
                            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                <button type="button" class="pd-close inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                                <button type="button" id="pdSave" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 active:scale-95 disabled:opacity-60">Save</button>
                            </div>
                        </div>
                    </div>

                    <script>
                        (function () {
                            const dataUrl = @json(route('performance-management.master-data.period-data'));
                            const saveUrl = @json(route('performance-management.master-data.period-save'));
                            const canEdit = @json((bool) $canEdit);
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                            const body = document.getElementById('pdBody'), modal = document.getElementById('pdModal'), form = document.getElementById('pdForm');
                            const err = document.getElementById('pdErr'), save = document.getElementById('pdSave');
                            const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
                            const range = (a, b) => a && b ? `${esc(a)} → ${esc(b)}` : '<span class="text-slate-300">—</span>';
                            const today = new Date(Date.now() + 7 * 3600e3).toISOString().slice(0, 10);
                            const open = (a, b) => a && b && today >= a && today <= b ? ' <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[0.6875rem] font-semibold text-emerald-700">open</span>' : '';
                            let rows = [];
                            const show = on => { modal.classList.toggle('hidden', !on); modal.classList.toggle('flex', on); };
                            const load = () => fetch(dataUrl, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(j => {
                                rows = j.data;
                                body.innerHTML = rows.length ? rows.map((r, i) => `<tr class="border-b border-gray-100">
                                    <td class="px-4 py-3 font-semibold">${esc(r.periode)}</td>
                                    <td class="px-4 py-3">${r.status === 'A' ? 'Active' : 'Inactive'}</td>
                                    <td class="px-4 py-3">${range(r.plan_start, r.plan_end)}${open(r.plan_start, r.plan_end)}</td>
                                    <td class="px-4 py-3">${range(r.monitoring_start, r.monitoring_end)}${open(r.monitoring_start, r.monitoring_end)}</td>
                                    <td class="px-4 py-3">${range(r.year_end_start, r.year_end_end)}${open(r.year_end_start, r.year_end_end)}</td>
                                    <td class="px-4 py-3">${range(r.start, r.end)}</td>
                                    ${canEdit ? `<td class="px-4 py-3"><button type="button" class="pd-edit ${window.tsEditCls || ''}" data-i="${i}" title="Edit period"><i class="fa-solid fa-pen"></i></button></td>` : ''}
                                </tr>`).join('') : '<tr><td colspan="7" class="px-4 py-6 text-slate-400">No period yet.</td></tr>';
                            });
                            const fill = r => { form.reset(); err.classList.add('hidden'); Object.keys(r || {}).forEach(k => { if (form.elements[k]) form.elements[k].value = r[k] ?? ''; }); };
                            body.addEventListener('click', e => { const b = e.target.closest('.pd-edit'); if (!b) return; fill(rows[b.dataset.i]); document.getElementById('pdTitle').textContent = 'Edit period ' + rows[b.dataset.i].periode; show(true); });
                            document.getElementById('pdAdd')?.addEventListener('click', () => { fill({ status: 'A' }); document.getElementById('pdTitle').textContent = 'Add period'; show(true); });
                            modal.querySelectorAll('.pd-close').forEach(b => b.addEventListener('click', () => show(false)));
                            save.addEventListener('click', () => {
                                if (!form.reportValidity()) return;
                                save.disabled = true; err.classList.add('hidden');
                                const payload = Object.fromEntries([...new FormData(form)].map(([k, v]) => [k, v === '' ? null : v]));
                                fetch(saveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(payload) })
                                    .then(async r => { const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.message || Object.values(j.errors || {})[0]?.[0] || 'Failed to save.'); show(false); return load(); })
                                    .catch(e => { err.textContent = e.message; err.classList.remove('hidden'); })
                                    .finally(() => { save.disabled = false; });
                            });
                            load();
                        })();
                    </script>
                    </div>
                </section>
                @include('pages.performance-management.partials.master-references')
                @include('pages.performance-management.partials.master-competency')
            </div>
        </div>
    </div>
</x-app-layout>
