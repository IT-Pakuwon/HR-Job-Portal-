<x-app-layout>
    <div class="mx-auto w-full max-w-none p-4 sm:p-6"
         x-data="{ tab: (location.hash || '#approval').replace('#', '') }"
         x-init="$watch('tab', v => history.replaceState(null, '', '#' + v))">
        <div class="flex flex-col gap-4 md:flex-row md:items-start">
            {{-- Sidebar --}}
            <nav class="w-full shrink-0 rounded-xl border border-slate-200 bg-white p-2 dark:border-white/10 dark:bg-gray-900 md:w-60" aria-label="Master Data menu">
                <div class="border-b border-slate-100 px-3 pb-3 pt-2 dark:border-white/10">
                    <p class="text-[0.6875rem] font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">Performance Management</p>
                    <h1 class="mt-1 text-lg font-bold tracking-tight text-slate-900 dark:text-white">Master Data</h1>
                </div>
                <ul class="mt-2 flex gap-1 md:flex-col">
                    @foreach ([
                        ['approval', 'Approval', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                        ['update-user', 'Update User', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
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
                                    <th class="px-4 py-3 text-left font-medium" title="Approver in Talenta (view_users_talenta)">Talenta</th>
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
                        <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900 dark:text-white">Edit approval line</h3>
                                    <p id="apprModalEmp" class="mt-0.5 text-sm text-slate-500 dark:text-slate-400"></p>
                                </div>
                                <button type="button" class="appr-close text-slate-400 hover:text-slate-600" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
                            </div>

                            <div id="apprTalentaBox" class="mt-4 flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-white/10 dark:bg-white/5">
                                <div class="min-w-0">
                                    <div class="text-[0.6875rem] font-semibold uppercase tracking-wide text-slate-400">Approver in Talenta</div>
                                    <div id="apprTalentaText" class="truncate text-slate-700 dark:text-slate-200"></div>
                                </div>
                                <button type="button" id="apprUseTalenta" class="shrink-0 rounded-md border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-600 hover:text-white">Use as Line 1</button>
                            </div>

                            <div class="mt-4 space-y-3">
                                @foreach ([1, 2, 3, 4] as $n)
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Line {{ $n }}</label>
                                        <select class="appr-line w-full" data-line="{{ $n - 1 }}"></select>
                                    </div>
                                @endforeach
                            </div>

                            <p id="apprErr" class="mt-3 hidden text-sm text-red-600"></p>

                            <div class="mt-5 flex justify-end gap-2">
                                <button type="button" class="appr-close inline-flex h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300">Cancel</button>
                                <button type="button" id="apprSave" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-60">Save</button>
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
                            const line = v => v ? esc(v) : dash;
                            const query = () => new URLSearchParams($form.serialize());

                            const pickUrl = @json(route('performance-management.master-data.approval-users'));
                            $('#apprApprover').select2({
                                width: '100%', dropdownCssClass: 'sppb-s2-dropdown', placeholder: 'Any approver', allowClear: true,
                                ajax: { url: pickUrl, delay: 250, dataType: 'json', data: p => ({ q: p.term || '' }), processResults: j => j },
                            });

                            const dt = $('#apprTable').DataTable({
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
                                    { data: null, render: (v, t, r) => `<div class="font-medium text-slate-800 dark:text-slate-100">${esc(r.name) || '-'}</div><div class="text-xs text-slate-400">${esc(r.employee_id)}</div>` },
                                    { data: 'department', render: line },
                                    { data: 'company', render: line },
                                    { data: 'lines.0', render: line },
                                    { data: 'lines.1', render: line },
                                    { data: 'lines.2', render: line },
                                    { data: 'lines.3', render: line },
                                    { data: 'talenta', render: (v, t, r) => v
                                        ? `<div class="${r.talenta_match ? '' : 'text-amber-700 dark:text-amber-300'}">${esc(v.name)}</div><div class="text-xs text-slate-400">${esc(v.id)}${r.talenta_match ? '' : ' · differs from Line 1'}</div>`
                                        : dash },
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
                                    placeholder: 'Search name / NPK', allowClear: true, minimumInputLength: 0,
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
                                $lines.each(function (i) { setLine($(this), r.line_ids[i], r.line_names[i]); });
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
                                    body: JSON.stringify({ employee_id: editing.employee_id, lines: $lines.map(function () { return $(this).val() || ''; }).get() }),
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
                                fetch(talentaUrl + '?' + new URLSearchParams({ employee_id: r.employee_id }), { headers: { Accept: 'application/json' } })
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
                                                : '<span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[0.6875rem] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">' + (mine ? 'Differs' : 'Not set') + '</span>';
                                            const sub = ok ? '' : '<div class="mt-1 text-[0.6875rem] text-amber-600 dark:text-amber-400">Line ' + c.level + ' now: ' + (mine ? esc(mine) : 'empty') + '</div>';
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

                <section x-show="tab === 'update-user'" x-cloak class="p-5 sm:p-6">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Update User</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pembaruan data user KPI.</p>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
