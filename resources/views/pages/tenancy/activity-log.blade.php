<x-app-layout>
    @php
        $cards = [
            ['upcoming', 'Upcoming Event', '📅', 'blue'],
            ['past', 'Past Event', '🕘', 'yellow'],
            ['all', 'All', '📦', 'all'],
        ];
    @endphp

    <x-spp-form-styles />
    <x-it-modal-skin />
    <style>
        #talModal { --itm-icon: "\f1da"; }
        /* the date field is read only for typing, but it is a normal field to click */
        #talModal input.tal-date { padding-left: 2.5rem; padding-right: 4.5rem; background-color: #fff !important; color: #1f2937 !important; cursor: pointer; }
        .dark #talModal input.tal-date { background-color: #111827 !important; color: #f3f4f6 !important; }
        #talModal input.tal-money { padding-left: 2.75rem; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="tenantActivityLog()">
        <div class="mb-3 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($cards as [$key, $label, $icon, $tone])
                <x-status-card :key="$key" :label="$label" :icon="$icon" :tone="$tone" />
            @endforeach
        </div>

        <x-ts-list-assets />

        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Tenant Activity Log" hint="Catatan kegiatan tenant oleh Tenant Relation" icon="fa-clock-rotate-left">
                <x-ts-filter icon="fa-tags" class="w-56">
                    <select x-model="f.typeid" @change="reload()" class="ts-s2" title="Activity Type">
                        <option value="">All Activity Types</option>
                        @foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-layer-group" class="w-52">
                    <select x-model="f.floorid" @change="reload()" class="ts-s2" title="Floor">
                        <option value="">All Floors</option>
                        @foreach ($floors as $floor)<option value="{{ $floor->id }}">{{ $floor->floor }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <button type="button" @click="openCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i class="fa-solid fa-plus"></i> Tambah Activity Log
                </button>
            </x-ts-list-header>

            <div class="relative overflow-x-auto" x-ignore>
                <table id="activityLogTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Tenant Name</th>
                            <th class="px-4 py-3 text-left font-medium">Floor</th>
                            <th class="px-4 py-3 text-left font-medium">Activity Type</th>
                            <th class="px-4 py-3 text-left font-medium">Activity Description</th>
                            <th class="px-4 py-3 text-left font-medium">Pengunjung</th>
                            <th class="px-4 py-3 text-left font-medium">Chargeable</th>
                            <th class="px-4 py-3 text-left font-medium">Created By</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- View / create / edit popup: closes only through its buttons --}}
        <div id="talModal" x-show="mode" x-cloak class="itm sf-field fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="itm-dialog flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden bg-white dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="mode === 'view' ? 'Detail Tenant Activity Log' : (form.eid ? 'Ubah Tenant Activity Log' : 'Tambah Tenant Activity Log')"></h2>
                        <p x-text="mode === 'view' ? (current.tenant || '') : 'Field bertanda * wajib diisi.'"></p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="dismiss()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                {{-- View --}}
                <div x-show="mode === 'view'" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <div class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
                        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <template x-for="item in viewFields()" :key="item[0]">
                                <div class="min-w-0" :class="item[2] && 'sm:col-span-2'">
                                    <dt class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-500" x-text="item[0]"></dt>
                                    <dd class="whitespace-pre-line break-words text-gray-800 dark:text-gray-100" x-text="item[1]"></dd>
                                </div>
                            </template>
                        </dl>
                        <p class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-400 dark:border-white/10">
                            <span x-text="'Dibuat oleh ' + current.created_by + ', ' + current.created_at"></span>
                            <span x-show="current.updated_by" x-text="' · Diubah oleh ' + current.updated_by + ', ' + current.updated_at"></span>
                        </p>
                    </div>
                </div>

                {{-- Form --}}
                <form id="talForm" x-show="mode === 'form'" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="err" x-ref="err" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="err"></span>
                    </p>

                    <div class="itm-card grid items-start gap-4 border bg-white p-5 sm:grid-cols-2 dark:bg-white/[0.02]">
                        <div class="min-w-0">
                            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-gray-500">Tanggal <span class="text-red-500">*</span></span>
                            <div class="mb-2 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                                <template x-for="m in [['R', 'Rentang tanggal'], ['S', 'Tanggal tertentu']]" :key="m[0]">
                                    <button type="button" @click="setDateMode(m[0])" x-text="m[1]" :aria-pressed="form.date_mode === m[0]"
                                        class="h-8 rounded-md text-xs font-semibold transition"
                                        :class="form.date_mode === m[0] ? 'bg-white text-blue-600 shadow-sm dark:bg-blue-600 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"></button>
                                </template>
                            </div>
                            <div class="relative">
                                <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                                <input x-ref="date" type="text" readonly class="tal-date w-full" placeholder="Pilih tanggal" aria-label="Tanggal">
                                <span x-show="dayCount(form)" x-text="dayCount(form) + ' hari'" class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-blue-600 dark:text-blue-300"></span>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="talTenant" class="mb-1.5 block">Tenant Name <span class="text-red-500">*</span></label>
                            <select id="talTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                        </div>
                        <div class="min-w-0">
                            <label for="talFloor" class="mb-1.5 block">Floor</label>
                            <select id="talFloor" x-ref="floor" style="width: 100%"></select>
                        </div>
                        <div class="min-w-0">
                            <label for="talType" class="mb-1.5 block">Activity Type <span class="text-red-500">*</span></label>
                            <select id="talType" x-ref="type" style="width: 100%"></select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="talDescription" class="mb-1.5 block">Activity Description</label>
                            <textarea id="talDescription" x-model="form.description" rows="3" maxlength="5000" class="w-full px-3 py-2"></textarea>
                        </div>
                        <div class="min-w-0">
                            <label for="talVisitor" class="mb-1.5 block">Jumlah Pengunjung (orang)</label>
                            <input id="talVisitor" type="text" inputmode="numeric" maxlength="8" class="w-full" :value="form.visitor_count"
                                @input="form.visitor_count = $event.target.value = $event.target.value.replace(/\D/g, '')">
                        </div>
                        <div class="min-w-0">
                            <label for="talChargeable" class="mb-1.5 block">Chargeable</label>
                            <select id="talChargeable" x-ref="chargeable" style="width: 100%">
                                <option></option>
                                @foreach ($chargeable as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>

                        {{-- only for a charged activity --}}
                        <div class="min-w-0" x-show="form.chargeable === 'C'">
                            <label for="talChargeType" class="mb-1.5 block">Barter / Compensation <span class="text-red-500">*</span></label>
                            <select id="talChargeType" x-ref="chargeType" style="width: 100%">
                                <option></option>
                                @foreach ($chargeTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="min-w-0" x-show="form.chargeable === 'C'">
                            <label for="talNominal" class="mb-1.5 block">Nominal (Rp) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400">Rp</span>
                                <input id="talNominal" type="text" inputmode="numeric" maxlength="19" class="tal-money w-full" placeholder="0" :value="thousands(form.nominal)"
                                    @input="form.nominal = $event.target.value.replace(/\D/g, '').slice(0, 15); $event.target.value = thousands(form.nominal)">
                            </div>
                        </div>
                        <div class="sm:col-span-2" x-show="form.chargeable === 'C'">
                            <label for="talRemarks" class="mb-1.5 block">Remarks (produk / voucher)</label>
                            <textarea id="talRemarks" x-model="form.remarks" rows="3" maxlength="5000" class="w-full px-3 py-2"></textarea>
                        </div>
                    </div>
                </form>

                <div class="itm-foot flex items-center justify-between gap-3 px-5 py-3.5">
                    <div class="min-w-0">
                        <button type="button" x-show="mode === 'view' && current.can_edit" @click="remove()" :disabled="busy"
                            class="inline-flex items-center gap-2 border border-red-200 bg-red-50 px-4 text-sm text-red-700 transition hover:bg-red-100 disabled:opacity-60 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                            <i class="fa-solid fa-trash"></i> Hapus
                        </button>
                        <p x-show="mode === 'view' && !current.can_edit" class="text-xs text-gray-400"><i class="fa-solid fa-lock mr-1.5"></i>Hanya pembuat yang dapat mengubah atau menghapus</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="itm-btn" @click="cancel()" x-text="mode === 'view' ? 'Tutup' : 'Batal'"></button>
                        <button type="button" x-show="mode === 'view' && current.can_edit" class="itm-primary" @click="openEdit()"><i class="fa-solid fa-pen"></i> Ubah</button>
                        <button type="submit" form="talForm" x-show="mode === 'form'" class="itm-primary" :disabled="busy">
                            <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : 'Simpan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function tenantActivityLog() {
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cols = ['date', 'tenant', 'floor', 'activity_type', '', 'visitor_count', 'chargeable', 'created_by'];
            const baseUrl = '{{ route('tenantsupport.activitylog') }}';
            const dataUrl = '{{ route('tenantsupport.activitylog.data') }}';
            const tenantUrl = '{{ route('tenantsupport.activitylog.tenants') }}';
            const csrf = '{{ csrf_token() }}';
            // date-only maths in UTC, so the local time zone never moves a day
            const utc = (day) => new Date(day + 'T00:00:00Z');
            const pretty = (day) => utc(day).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
            const localDay = () => new Date().toLocaleDateString('en-CA'); // Y-m-d in local time
            const thousands = (v) => v === '' || v === null || v === undefined ? '' : Number(v).toLocaleString('id-ID');
            const dayCount = (r) => {
                if (r.date_mode === 'S') return (r.dates || []).length;
                return r.start_date && r.end_date ? Math.round((utc(r.end_date) - utc(r.start_date)) / 86400000) + 1 : 0;
            };
            const runsToday = (r) => {
                const today = localDay();
                return r.date_mode === 'S' ? r.dates.includes(today) : r.start_date <= today && today <= r.end_date;
            };
            const blank = () => ({ eid: '', date_mode: 'R', start_date: '', end_date: '', dates: [], tenantid: null, floorid: '', activitytypeid: '',
                description: '', visitor_count: '', chargeable: '', charge_type: '', nominal: '', remarks: '' });
            // library objects stay outside the Alpine data: a reactive proxy breaks them
            let dt = null;
            let picker = null;

            // the Date cell: the period (or the next chosen day), with the number of days under it
            const dateCell = (r) => {
                let text = pretty(r.start_date);
                if (r.date_mode === 'S') {
                    const next = r.dates.find((d) => d >= localDay()) || r.dates[r.dates.length - 1];
                    if (next) text = pretty(next) + (r.dates.length > 1 ? ' +' + (r.dates.length - 1) : '');
                } else if (r.end_date !== r.start_date) {
                    text += ' - ' + pretty(r.end_date);
                }
                const today = runsToday(r) ? '<span class="rounded-full bg-green-100 px-2 py-0.5 font-semibold text-green-700 dark:bg-green-500/10 dark:text-green-300">Hari ini</span>' : '';
                return `<span class="${window.listCls.doc}">${window.listDocText(esc(text))}</span>`
                    + `<span class="mt-1 flex items-center gap-2 whitespace-nowrap text-[11px] text-gray-400"><span>${dayCount(r)} hari</span>${today}</span>`;
            };

            return {
                types: @json($types),
                floors: @json($floors),
                f: { status: 'upcoming', typeid: '', floorid: '' },
                counts: {}, mode: null, current: {}, form: blank(), busy: false, err: '',
                thousands: thousands,
                dayCount: dayCount,

                init() {
                    const self = this;
                    dt = $('#activityLogTable').DataTable({
                        serverSide: true,
                        processing: true,
                        searchDelay: 400,
                        pageLength: 15,
                        lengthMenu: [[15, 25, 50, 100], [15, 25, 50, 100]],
                        order: [], // the server default: nearest upcoming first
                        dom: '<"dt-toolbar"l f>rtip',
                        ajax(d, cb) {
                            const o = d.order[0];
                            const p = new URLSearchParams({
                                ...self.f,
                                search: d.search.value || '',
                                sort: o ? cols[o.column] : '',
                                dir: o ? o.dir : '',
                                page: Math.floor(d.start / d.length) + 1,
                                per_page: d.length,
                            });
                            fetch(dataUrl + '?' + p, { headers: { Accept: 'application/json' } })
                                .then(r => r.ok ? r.json() : Promise.reject(r))
                                .then(j => {
                                    self.counts = j.counts;
                                    cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data });
                                })
                                .catch(() => cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [], error: 'Failed to load' }));
                        },
                        columns: [
                            { data: null, render: (v, t, r) => dateCell(r) },
                            { data: 'tenant', render: v => esc(v || '—') },
                            { data: 'floor', render: v => esc(v || '—') },
                            { data: 'activity_type', render: v => esc(v || '—') },
                            { data: 'description', orderable: false, render: v => `<span class="block max-w-xs truncate" title="${esc(v)}">${esc(v || '—')}</span>` },
                            { data: 'visitor_count', render: v => v === null ? '—' : thousands(v) },
                            { data: 'chargeable', render: (v, t, r) => !v ? '—'
                                : window.listBadge(v === 'C' ? 'green' : 'sky', esc(r.chargeable_label), true)
                                    + (v === 'C' ? `<span class="mt-1 block whitespace-nowrap text-[11px] text-gray-400">${esc(r.charge_type_label)} · Rp ${thousands(r.nominal)}</span>` : '') },
                            { data: 'created_by', render: v => esc(v || '—') },
                        ],
                    });
                    $('#activityLogTable tbody').on('click', 'tr', function () {
                        const r = dt.row(this).data();
                        if (r) self.openView(r);
                    });
                    this.$nextTick(() => this.initSelects());
                },
                reload(keepPage = false) { dt && dt.ajax.reload(null, !keepPage); },
                setStatus(s) { this.f.status = s; this.reload(); },

                async send(method, url, body) {
                    const res = await fetch(url, {
                        method: method,
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Permintaan gagal.');
                    return json;
                },

                // ---- view ----
                when(r) {
                    if (!r.start_date) return '';
                    if (r.date_mode === 'S') return r.dates.map(pretty).join(', ');
                    return r.start_date === r.end_date ? pretty(r.start_date) : pretty(r.start_date) + ' - ' + pretty(r.end_date);
                },
                // [label, value, full width]
                viewFields() {
                    const r = this.current;
                    if (!r.eid) return [];
                    return [
                        ['Tanggal', this.when(r) + ' (' + dayCount(r) + ' hari)', true],
                        ['Tenant Name', r.tenant || '-'],
                        ['Floor', r.floor || '-'],
                        ['Activity Type', r.activity_type || '-'],
                        ['Jumlah Pengunjung (orang)', r.visitor_count === null ? '-' : thousands(r.visitor_count)],
                        ['Activity Description', r.description || '-', true],
                        ['Chargeable', r.chargeable_label || '-', r.chargeable !== 'C'],
                        ...(r.chargeable === 'C' ? [
                            ['Barter / Compensation', r.charge_type_label || '-'],
                            ['Nominal (Rp)', 'Rp ' + thousands(r.nominal), true],
                            ['Remarks (produk / voucher)', r.remarks || '-', true],
                        ] : []),
                    ];
                },
                openView(row) {
                    this.current = JSON.parse(JSON.stringify(row));
                    this.err = '';
                    this.mode = 'view';
                },

                // ---- form ----
                initSelects() {
                    $(this.$refs.tenant).select2({
                        width: '100%',
                        placeholder: '— Pilih tenant · ketik untuk mencari —',
                        allowClear: true,
                        ajax: { url: tenantUrl, dataType: 'json', delay: 250, data: (p) => ({ q: p.term || '', page: p.page || 1 }) },
                        templateResult: (item) => item.meta
                            ? $('<div>').append($('<div class="truncate">').text(item.text), $('<div class="truncate text-xs opacity-60">').text(item.meta))
                            : item.text,
                        language: { searching: () => 'Mencari…', loadingMore: () => 'Memuat…', noResults: () => 'Tenant tidak ditemukan', errorLoading: () => 'Tenant gagal dimuat' },
                    })
                        .on('change', (e) => { this.form.tenantid = e.target.value ? Number(e.target.value) : null; })
                        // picking a tenant fills its floor
                        .on('select2:select', (e) => { if (e.params.data.floorid) this.setFloor(e.params.data.floorid); });

                    const plain = { width: '100%', placeholder: '— Pilih —', allowClear: true };
                    $(this.$refs.floor).select2(plain)
                        .on('change', (e) => { this.form.floorid = e.target.value || ''; });
                    $(this.$refs.type).select2({ ...plain, allowClear: false })
                        .on('change', (e) => { this.form.activitytypeid = e.target.value || ''; });
                    $(this.$refs.chargeable).select2({ ...plain, minimumResultsForSearch: Infinity })
                        .on('change', (e) => { this.form.chargeable = e.target.value || ''; });
                    $(this.$refs.chargeType).select2({ ...plain, minimumResultsForSearch: Infinity })
                        .on('change', (e) => { this.form.charge_type = e.target.value || ''; });
                },
                // active rows, plus the retired one an older entry still has
                fill(ref, rows, label, id) {
                    const $select = $(this.$refs[ref]);
                    $select.empty().append(new Option('', ''));
                    rows.filter((r) => r.status === 'A' || String(r.id) === String(id))
                        .forEach((r) => $select.append(new Option(r[label], r.id, false, String(r.id) === String(id))));
                    $select.trigger('change');
                },
                setFloor(id) { this.fill('floor', this.floors, 'floor', id); },
                setTenant(id, text) {
                    const $select = $(this.$refs.tenant);
                    $select.empty().append(new Option('', ''));
                    if (id) $select.append(new Option(text || 'Tenant #' + id, id, true, true));
                    $select.trigger('change');
                },

                // date field: one range, or any number of single days
                buildPicker() {
                    if (picker) picker.destroy();
                    this.$refs.date.value = ''; // or the new picker would read the old text as dates
                    const specific = this.form.date_mode === 'S';
                    const day = (d) => picker.formatDate(d, 'Y-m-d');
                    picker = flatpickr(this.$refs.date, {
                        mode: specific ? 'multiple' : 'range',
                        dateFormat: 'd M Y',
                        conjunction: ', ',
                        locale: { rangeSeparator: ' - ' },
                        disableMobile: true,
                        onChange: (selected) => {
                            if (specific) {
                                this.form.dates = selected.map(day).sort();
                                return;
                            }
                            this.form.start_date = selected.length ? day(selected[0]) : '';
                            this.form.end_date = selected.length ? day(selected[selected.length - 1]) : '';
                        },
                        // one click and close means a one-day activity (flatpickr would clear it)
                        onClose: (selected, text, instance) => {
                            if (!specific && selected.length === 1) instance.setDate([selected[0], selected[0]], true);
                        },
                    });
                    const parse = (d) => picker.parseDate(d, 'Y-m-d');
                    const chosen = specific ? this.form.dates : [this.form.start_date, this.form.end_date].filter(Boolean);
                    if (!chosen.length) return;
                    picker.setDate(chosen.map(parse), false);
                    // a one-day range reads as that single date
                    if (!specific && this.form.start_date === this.form.end_date) this.$refs.date.value = picker.formatDate(parse(this.form.start_date), 'd M Y');
                },
                setDateMode(mode) {
                    if (this.form.date_mode === mode) return;
                    if (mode === 'S') {
                        // a one-day range carries over; a longer one is picked again
                        this.form.dates = this.form.start_date && this.form.start_date === this.form.end_date ? [this.form.start_date] : [];
                    } else {
                        this.form.start_date = this.form.dates[0] || '';
                        this.form.end_date = this.form.dates[this.form.dates.length - 1] || '';
                    }
                    this.form.date_mode = mode;
                    this.buildPicker();
                },

                openForm(form, tenantText) {
                    this.err = '';
                    this.form = form;
                    this.mode = 'form';
                    // the selects report back to the form while they are filled, so read the values first
                    const { tenantid, floorid, activitytypeid, chargeable, charge_type } = form;
                    this.$nextTick(() => {
                        this.setTenant(tenantid, tenantText);
                        this.setFloor(floorid);
                        this.fill('type', this.types, 'name', activitytypeid);
                        $(this.$refs.chargeable).val(chargeable).trigger('change');
                        $(this.$refs.chargeType).val(charge_type).trigger('change');
                        this.buildPicker();
                    });
                },
                openCreate() {
                    const today = localDay();
                    this.openForm({ ...blank(), start_date: today, end_date: today }, '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.current[k] ?? '']));
                    form.tenantid = this.current.tenantid;
                    form.dates = [...this.current.dates];
                    this.openForm(form, this.current.tenant);
                },
                // Batal: leaving an edit goes back to the entry
                cancel() {
                    if (this.busy) return;
                    this.mode = this.mode === 'form' && this.form.eid ? 'view' : null;
                    if (picker) picker.close();
                },
                // X: always closes the popup
                dismiss() {
                    if (this.busy) return;
                    this.mode = null;
                    if (picker) picker.close();
                },
                fail(message) {
                    this.err = message;
                    this.$nextTick(() => this.$refs.err.scrollIntoView({ block: 'nearest' }));
                },
                async save() {
                    if (this.busy) return;
                    const { eid, ...data } = this.form;
                    if (!dayCount(data)) return this.fail('Pilih Tanggal.');
                    if (!data.tenantid) return this.fail('Pilih Tenant Name.');
                    if (!data.activitytypeid) return this.fail('Pilih Activity Type.');
                    if (data.chargeable === 'C' && !data.charge_type) return this.fail('Pilih Barter / Compensation.');
                    if (data.chargeable === 'C' && data.nominal === '') return this.fail('Isi Nominal.');
                    ['floorid', 'visitor_count', 'chargeable', 'charge_type', 'nominal'].forEach((k) => { if (data[k] === '') data[k] = null; });

                    this.busy = true;
                    this.err = '';
                    try {
                        const json = await this.send(eid ? 'PUT' : 'POST', eid ? baseUrl + '/' + eid : baseUrl, data);
                        toastr.success(json.message);
                        if (eid) {
                            this.openView(json.data);
                            this.reload(true);
                        } else {
                            this.mode = null;
                            // show the tab the new entry is in
                            const period = json.data.end_date < localDay() ? 'past' : 'upcoming';
                            if (this.f.status === 'all') this.reload();
                            else this.setStatus(period);
                        }
                    } catch (e) { this.fail(e.message); } finally { this.busy = false; }
                },
                async remove() {
                    const answer = await Swal.fire({
                        icon: 'warning',
                        title: 'Hapus activity log ini?',
                        text: [this.current.activity_type, this.current.tenant].filter(Boolean).join(' · '),
                        showCancelButton: true,
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc2626',
                    });
                    if (!answer.isConfirmed) return;

                    this.busy = true;
                    try {
                        const json = await this.send('DELETE', baseUrl + '/' + this.current.eid);
                        this.mode = null;
                        toastr.success(json.message);
                        this.reload(true);
                    } catch (e) {
                        toastr.error(e.message);
                    } finally {
                        this.busy = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>
