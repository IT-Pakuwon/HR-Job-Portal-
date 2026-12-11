<x-app-layout>
    <x-spp-list-styles />
    <div class="max-w-9xl mx-auto w-full p-2">
        @if(session('error'))<div role="alert" class="mb-2 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif
        @php
            $tabs = [
                'jobs' => ['Vendor Jobs', '📄', 'blue'],
                'onprogress' => ['On Progress', '⏳', 'yellow'],
                'rejected' => ['Rejected', '⛔️', 'red'],
                'revised' => ['Revised', '✏️', 'blue'],
                'completed' => ['Completed', '✅', 'green'],
                'all' => ['All', '📄', 'all'],
                'rating' => ['All Vendor Rating', '⭐', 'blue'],
            ];
            $statusCards = [];
            foreach ($tabs as $scope => [$label, $icon, $tone]) {
                $statusCards[] = [['data-scope' => $scope, 'aria-selected' => $scope === 'jobs' ? 'true' : 'false'], $label, $icon, $tone, number_format($stats[$scope]), $scope === 'jobs', null, 'evaluation-tab', true];
            }
        @endphp
        <x-status-filter-cards :custom="$statusCards" />

        <div class="dt-pretty mt-2 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-list-page-header title="Penilaian Vendor — Jobs" subtitle="Pilih pekerjaan SPK atau kontrak untuk membuat penilaian vendor." title-id="evaluation-title">
                <form id="evaluation-filters" class="flex flex-wrap items-center gap-3">
                    <div class="sppb-f relative w-56"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg></span>
                        <select name="vendor" aria-label="Vendor" class="w-full">
                            <option value="">All Vendor</option>
                            @foreach($vendors as $vendor)<option value="{{ $vendor }}">{{ $vendor }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sppb-f relative w-44"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-5 5a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z" /></svg></span>
                        <select name="source_type" aria-label="Type" class="w-full">
                            <option value="">SPK & Kontrak</option><option value="SPK">SPK</option><option value="KONTRAK">Kontrak</option>
                        </select>
                    </div>
                    <div class="relative w-40"><input type="date" name="start_date" aria-label="Mulai periode" title="Mulai periode" class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-700 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"></div>
                    <div class="relative w-40"><input type="date" name="end_date" aria-label="Akhir periode" title="Akhir periode" class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-700 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"></div>
                    <button type="reset" class="inline-flex h-10 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-600 shadow-sm transition hover:-translate-y-0.5 hover:bg-gray-50 hover:shadow-md active:translate-y-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">Reset</button>
                </form>
            </x-list-page-header>
            <p id="list-error" role="alert" class="hidden px-5 py-3 text-sm text-red-600"></p>
            <div id="evaluation-table-wrap" class="overflow-x-auto">
                <table id="evaluation-table" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                        <tr class="text-left">
                            <th>Action</th><th>Type</th><th>SPK / Contract No.</th><th>Work / Contract Period</th><th>SPPBJKT No.</th><th>Company</th><th>Department</th><th>Vendor</th>
                            <th>Job</th><th>Evaluation Start</th><th>Evaluation End</th><th>Period</th><th>Created By</th><th>Status</th><th>Score</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div id="vendor-rating" hidden class="vendor-rating-layout">
                <section class="vendor-rating-vendors"><div class="vendor-rating-heading"><strong>Vendor</strong><span id="vendor-rating-total" class="vendor-rating-count"></span></div><input id="vendor-rating-search" type="search" placeholder="Cari vendor..." aria-label="Cari vendor" class="vendor-rating-search"><div id="vendor-rating-list" class="vendor-rating-list"></div></section>
                <section class="vendor-rating-documents"><div class="vendor-rating-heading"><div><strong id="vendor-rating-name">Pilih vendor</strong><p class="vendor-rating-subtitle">Dokumen evaluasi diurutkan berdasarkan nilai terendah</p></div></div><div id="vendor-rating-detail" class="vendor-rating-detail"></div></section>
            </div>
        </div>
    </div>
    <style>
        #evaluation-table{min-width:2050px!important;table-layout:auto}
        #evaluation-table td{vertical-align:top;padding:12px 16px;overflow-wrap:normal;word-break:normal}
        #evaluation-table th{padding:12px 16px;font-weight:500;text-align:left;white-space:nowrap}
        #evaluation-table .evaluation-type{min-width:90px;white-space:nowrap}
        #evaluation-table .evaluation-vendor{min-width:220px;max-width:300px;overflow-wrap:break-word}
        #evaluation-table .evaluation-job{min-width:320px;max-width:480px;overflow-wrap:break-word}
        .vendor-rating-layout:not([hidden]){display:grid;grid-template-columns:minmax(260px,30%) minmax(0,1fr);min-height:360px;--vr-line:#e2e8f0;--vr-muted:#64748b;--vr-ink:#1e293b;--vr-hover:#f1f5f9;--vr-accent:var(--color-sky-600,#0284c7);--vr-accent-bg:var(--color-sky-50,#f0f9ff);--vr-field:#fff}
        .dark .vendor-rating-layout{--vr-line:rgba(255,255,255,.08);--vr-muted:#94a3b8;--vr-ink:#e2e8f0;--vr-hover:rgba(255,255,255,.05);--vr-accent:var(--color-sky-300,#7dd3fc);--vr-accent-bg:rgba(56,189,248,.12);--vr-field:rgba(255,255,255,.04)}
        .vendor-rating-vendors{border-right:1px solid var(--vr-line);padding:20px}.vendor-rating-documents{padding:20px 28px}
        .vendor-rating-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;color:var(--vr-ink);font-size:14px}.vendor-rating-heading strong{font-weight:600}
        .vendor-rating-count{font-size:12px;color:var(--vr-muted)}.vendor-rating-subtitle{margin:4px 0 0;font-size:12px;color:var(--vr-muted)}
        .vendor-rating-search{width:100%;border:1px solid var(--vr-line);border-radius:8px;background:var(--vr-field);color:var(--vr-ink);padding:9px 12px;font-size:13px;outline:0}.vendor-rating-search::placeholder{color:var(--vr-muted)}.vendor-rating-search:focus{border-color:var(--vr-accent)}
        .vendor-rating-list{max-height:550px;overflow:auto;margin-top:12px;display:flex;flex-direction:column;gap:2px}
        .vendor-rating-item{display:flex;width:100%;justify-content:space-between;align-items:center;gap:10px;border:0;border-left:2px solid transparent;border-radius:6px;background:transparent;padding:10px 12px;text-align:left;font-size:13px;color:var(--vr-ink);cursor:pointer;transition:background .15s}
        .vendor-rating-item:hover{background:var(--vr-hover)}.vendor-rating-item.is-active{background:var(--vr-accent-bg);border-left-color:var(--vr-accent);color:var(--vr-accent);font-weight:600}
        .vendor-rating-item small{white-space:nowrap;color:var(--vr-muted);font-weight:400;font-size:11px}
        .vendor-rating-detail table{width:100%;border-collapse:collapse;text-align:left;font-size:13px;color:var(--vr-ink)}.vendor-rating-detail th,.vendor-rating-detail td{padding:12px;border-bottom:1px solid var(--vr-line)}
        .vendor-rating-detail th{color:var(--vr-muted);font-size:11px;font-weight:500;letter-spacing:.04em;text-transform:uppercase}.vendor-rating-detail tbody tr:hover{background:var(--vr-hover)}.vendor-rating-detail td.vr-score{font-weight:600;font-variant-numeric:tabular-nums}
        .vendor-rating-doc-link{color:var(--vr-accent);font-weight:600}.vendor-rating-doc-link:hover{text-decoration:underline}.vendor-rating-empty{padding:18px;color:var(--vr-muted);font-size:13px}
        @media(max-width:700px){.vendor-rating-layout:not([hidden]){grid-template-columns:1fr}.vendor-rating-vendors{border-right:0;border-bottom:1px solid var(--vr-line)}.vendor-rating-list{max-height:240px}}
    </style>
    <script>
        $(function () {
            let scope = 'jobs';
            const filters = document.getElementById('evaluation-filters');
            const escape = value => $('<span>').text(value ?? '').html();
            const text = $.fn.dataTable.render.text();
            let ratingGroups = [], selectedRatingVendor = null, ratingRequest = 0;
            const ratingPanel = document.getElementById('vendor-rating');
            const ratingList = document.getElementById('vendor-rating-list');
            const ratingDetail = document.getElementById('vendor-rating-detail');
            const ratingName = document.getElementById('vendor-rating-name');
            const ratingSearch = document.getElementById('vendor-rating-search');
            function showRatingDetails(group) {
                selectedRatingVendor = group.key; ratingName.textContent = group.name;
                ratingDetail.replaceChildren();
                const table = document.createElement('table');
                const head = document.createElement('thead'); const header = document.createElement('tr');
                ['Doc ID', 'Nilai VE', 'Status'].forEach(label => { const th = document.createElement('th'); th.textContent = label; header.append(th); });
                head.append(header); table.append(head);
                const tbody = document.createElement('tbody');
                group.documents.forEach(doc => {
                    const row = document.createElement('tr'); const id = document.createElement('td');
                    const link = document.createElement('a'); link.className = 'vendor-rating-doc-link'; link.href = doc.url; link.textContent = doc.docid; id.append(link);
                    const score = document.createElement('td'); score.className = 'vr-score'; score.textContent = doc.score == null ? '—' : Number(doc.score).toFixed(2);
                    const status = document.createElement('td'); status.innerHTML = doc.status ? statusBadge(doc.status) : '—';
                    row.append(id, score, status); tbody.append(row);
                });
                table.append(tbody); ratingDetail.append(table); renderRatingVendors();
            }
            function renderRatingVendors() {
                ratingList.replaceChildren();
                const search = ratingSearch.value.trim().toLocaleLowerCase();
                const matches = ratingGroups.filter(group => group.name.toLocaleLowerCase().includes(search));
                if (!matches.length) { const empty = document.createElement('p'); empty.className = 'vendor-rating-empty'; empty.textContent = 'Tidak ada vendor yang sesuai.'; ratingList.append(empty); }
                matches.forEach(group => {
                    const button = document.createElement('button'); button.type = 'button'; button.className = 'vendor-rating-item' + (group.key === selectedRatingVendor ? ' is-active' : '');
                    const label = document.createElement('span'); label.textContent = group.name;
                    const count = document.createElement('small'); count.textContent = group.documents.length + ' dokumen';
                    button.append(label, count); button.addEventListener('click', () => showRatingDetails(group)); ratingList.append(button);
                });
            }
            async function loadRatings() {
                const sequence = ++ratingRequest; ratingDetail.textContent = 'Memuat data...';
                try {
                    const params = new URLSearchParams(new FormData(filters));
                    const response = await fetch(@json(route('evaluasivendor.ratings')) + '?' + params, {headers: {'Accept': 'application/json'}});
                    if (!response.ok) throw new Error('Daftar rating gagal dimuat. Periksa filter tanggal.');
                    const result = await response.json(); if (sequence !== ratingRequest) return;
                    const groups = new Map();
                    result.data.forEach(doc => { const key = doc.vendor; if (!groups.has(key)) groups.set(key, {key, name: doc.vendor, documents: []}); groups.get(key).documents.push(doc); });
                    ratingGroups = [...groups.values()]; document.getElementById('vendor-rating-total').textContent = ratingGroups.length + ' vendor';
                    const selected = ratingGroups.find(group => group.key === selectedRatingVendor) || ratingGroups[0];
                    if (selected) showRatingDetails(selected); else { selectedRatingVendor = null; ratingName.textContent = 'Pilih vendor'; ratingDetail.textContent = 'Belum ada penilaian vendor.'; renderRatingVendors(); }
                } catch (error) { if (sequence === ratingRequest) { ratingDetail.textContent = error.message; } }
            }
            ratingSearch.addEventListener('input', renderRatingVendors);
            const statusColors = {
                'On Progress': ['bg-yellow-50 text-yellow-700 ring-yellow-200 dark:bg-yellow-500/10 dark:text-yellow-300 dark:ring-yellow-500/30', 'bg-yellow-500'],
                'Revised': ['bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/30', 'bg-blue-500'],
                'Rejected': ['bg-red-50 text-red-700 ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/30', 'bg-red-500'],
                'Completed': ['bg-green-50 text-green-700 ring-green-200 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/30', 'bg-green-500']
            };
            const statusBadge = value => {
                const [tone, dot] = statusColors[value] || ['bg-slate-50 text-slate-600 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10', 'bg-slate-400'];
                return `<span class="inline-flex min-w-[116px] items-center justify-center gap-2 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ${tone}"><span class="h-1.5 w-1.5 rounded-full ${dot}"></span>${escape(value)}</span>`;
            };
            // A later contract period cannot be opened before the earlier one is filled: explain instead of opening the form.
            document.addEventListener('click', event => {
                const link = event.target.closest('[data-eval-blocked]');
                if (!link) return;
                event.preventDefault();
                Swal.fire({icon: 'warning', title: 'Fill the previous period first', text: link.dataset.evalBlocked, confirmButtonText: 'OK'});
            });
            const monthNames =['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const prettyDate = value => {
                const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '');
                return m && monthNames[+m[2] - 1] ? (+m[3]) + ' ' + monthNames[+m[2] - 1] + ' ' + m[1] : (value || '—');
            };
            const table = $('#evaluation-table').DataTable({
                dom: '<"dt-toolbar"l f>rtip',
                processing: true, serverSide: true, pageLength: 10, order: [],
                ajax: {url: @json(route('evaluasivendor.json')), data: function (data) {
                    data.scope = scope;
                    new FormData(filters).forEach((value, key) => data[key] = value);
                }, error: function () {
                    $('#list-error').removeClass('hidden').text('Daftar gagal dimuat. Periksa filter tanggal atau muat ulang halaman.');
                }},
                columns: [
                    {data: 'url', orderable: false, searchable: false, render: (url, type, row) => type === 'display'
                        ? (scope === 'jobs'
                            ? `<a class="inline-flex h-8 items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-blue-100 bg-blue-50 px-3 text-[0.8125rem] font-semibold text-blue-700 transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-600 hover:bg-blue-600 hover:text-white hover:shadow-md dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300" href="${escape(url)}"${row.blocked ? ` data-eval-blocked="Period ${escape(row.first_period_no)} has not been evaluated yet. Please fill Period ${escape(row.first_period_no)} first before Period ${escape(row.period_no)}."` : ''}><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.5a.56.56 0 011.04 0l2.13 5.11 5.52.44c.5.04.7.66.32.99l-4.2 3.6 1.28 5.38c.12.49-.41.88-.84.62L12 16.8l-4.73 2.84c-.43.26-.96-.13-.84-.62l1.28-5.38-4.2-3.6a.56.56 0 01.32-.99l5.52-.44 2.13-5.11z"/></svg>Evaluate</a>`
                            : `<a class="group/doc inline-flex min-w-[140px] items-center gap-2 rounded-md border border-blue-100 bg-blue-50 px-3 py-1 text-[0.8125rem] font-semibold leading-6 tracking-wide text-blue-700 tabular-nums transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-600 hover:bg-blue-600 hover:text-white hover:shadow-md active:translate-y-0 active:scale-95 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-600 dark:hover:text-white" href="${escape(url)}"><span class="text-xs opacity-80 transition-transform duration-300 group-hover/doc:scale-125 group-hover/doc:opacity-100 group-hover/doc:-rotate-6"><i class="fa-regular fa-file-lines"></i></span><span>${escape(row.evaluation_no)}</span></a>`) : row.evaluation_no || url},
                    {data: 'source_type', className: 'evaluation-type', render: text},
                    {data: 'document_no', render: (value, type, row) => type === 'display'
                        ? `<strong>${escape(value)}</strong>` : value},
                    {data: null, orderable: false, searchable: false, defaultContent: '—', render: (value, type, row) => type === 'display' ? '<span class="whitespace-nowrap tabular-nums">' + escape(prettyDate(row.work_start || row.start_date)) + ' – ' + escape(prettyDate(row.work_end || row.end_date)) + '</span>' : ''},
                    {data: 'sppbjktid', defaultContent: '', render: text},
                    {data: 'cpny_id', defaultContent: '', render: text},
                    {data: 'department_id', defaultContent: '', render: text},
                    {data: 'vendorname', className: 'evaluation-vendor', defaultContent: '', render: text},
                    {data: 'keperluan', className: 'evaluation-job', defaultContent: '', render: text},
                    {data: 'start_date', defaultContent: '—', render: (value, type) => type === 'display' ? escape(prettyDate(value)) : value},
                    {data: 'end_date', defaultContent: '—', render: (value, type) => type === 'display' ? escape(prettyDate(value)) : value},
                    {data: 'period_no', orderable: false, searchable: false, defaultContent: '—', render: (value, type) => value ? (type === 'display' ? 'Period ' + escape(value) : value) : '—'},
                    {data: 'created_by', defaultContent: '', render: text},
                    {data: 'status', visible: false, render: (value, type) => type === 'display'
                        ? statusBadge(value) : value},
                    {data: 'score', visible: false, orderable: false, render: value => value == null ? '—' : Number(value).toFixed(2)}
                ],
                language: {emptyTable: 'Belum ada data penilaian vendor.', zeroRecords: 'Tidak ada data yang sesuai filter.'}
            });
            $('.evaluation-tab').on('click', function () {
                scope = this.dataset.scope;
                ratingPanel.hidden = scope !== 'rating';
                document.getElementById('evaluation-table-wrap').hidden = scope === 'rating';
                table.order([]);
                $(table.column(0).header()).text(scope === 'jobs' ? 'Action' : 'Doc ID');
                table.columns([4]).visible(scope === 'jobs', false);
                table.columns([13, 14]).visible(scope !== 'jobs', false);
                table.columns.adjust();
                $('.evaluation-tab').attr('aria-selected', 'false').removeClass('active');
                $(this).attr('aria-selected', 'true').addClass('active');
                $('#evaluation-title').text('Penilaian Vendor — ' + $(this).find('p').first().text());
                $('#list-error').addClass('hidden');
                if (scope === 'rating') loadRatings(); else table.ajax.reload();
            });
            $(filters).on('submit', e => e.preventDefault()).on('change', () => { $('#list-error').addClass('hidden'); if (scope === 'rating') loadRatings(); else table.ajax.reload(); });
            $(filters).find('select').select2({dropdownCssClass: 'sppb-s2-dropdown', width: '100%', minimumResultsForSearch: 8});
            $(filters).on('reset', () => setTimeout(() => { $(filters).find('select').trigger('change.select2'); $('#list-error').addClass('hidden'); if (scope === 'rating') loadRatings(); else table.ajax.reload(); }, 0));
        });
    </script>
</x-app-layout>
