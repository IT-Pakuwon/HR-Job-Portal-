<x-app-layout>
    @php
        $cards = [
            ['ALL', 'All', '📦', 'all'],
            ['C', 'Charge', '💰', 'red'],
            ['W', 'Warning', '⚠️', 'yellow'],
        ];
    @endphp

    <x-spp-form-styles />
    <x-it-modal-skin />
    <style>
        #tvlModal { --itm-icon: "\f067"; }
        #tvlModal.tvl-edit { --itm-icon: "\f304"; }
        #tvlModal.tvl-view { --itm-icon: "\f06e"; }
        #tvlModal input[type="date"] { width: 100%; }
        /* Take Action: each choice keeps its own colour, in the list and once chosen */
        .select2-dropdown .select2-results__option:has(> .tvl-opt) { font-weight: 700; }
        .select2-dropdown .select2-results__option:has(> .tvl-C) { background: #d63036 !important; color: #fff !important; }
        .select2-dropdown .select2-results__option:has(> .tvl-W) { background: #ffe27a !important; color: #5b4300 !important; }
        .select2-dropdown .select2-results__option--highlighted:has(> .tvl-opt) { box-shadow: inset 4px 0 0 #111827; filter: brightness(.94); }
        .tvl-pill { display: inline-block; border-radius: 9999px; padding: 0 .75rem; font-size: .75rem; font-weight: 700; line-height: 1.5rem; }
        .tvl-pill.tvl-C { background: #d63036; color: #fff; }
        .tvl-pill.tvl-W { background: #ffe27a; color: #5b4300; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="violationLog()">
        <div class="mb-3 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($cards as [$key, $label, $icon, $tone])
                <x-status-card :key="$key" :label="$label" :icon="$icon" :tone="$tone" />
            @endforeach
        </div>

        <x-ts-list-assets />

        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Violation Log" hint="Catatan pelanggaran tenant oleh Tenant Relation" icon="fa-triangle-exclamation">
                <x-ts-filter icon="fa-tags" class="w-56">
                    <select x-model="f.categoryid" @change="reload()" class="ts-s2" title="Violation Category">
                        <option value="">All Categories</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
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
                    <i class="fa-solid fa-plus"></i> Tambah Violation
                </button>
            </x-ts-list-header>

            <div class="relative overflow-x-auto" x-ignore>
                <table id="violationLogTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Tenant Name</th>
                            <th class="px-4 py-3 text-left font-medium">Floor</th>
                            <th class="px-4 py-3 text-left font-medium">Violation Category</th>
                            <th class="px-4 py-3 text-left font-medium">Take Action</th>
                            <th class="px-4 py-3 text-left font-medium">Remarks</th>
                            <th class="px-4 py-3 text-left font-medium">Foto</th>
                            <th class="px-4 py-3 text-left font-medium">Created By</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        @php
            $card = 'itm-card border bg-white p-4 dark:bg-white/[0.02]';
            $badge = 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300';
            $caption = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
            $thumb = 'group relative h-24 w-24 overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5';
        @endphp

        {{-- View / create / edit popup: closes only through its buttons --}}
        <div id="tvlModal" x-show="mode" x-cloak class="itm sf-field fixed inset-0 z-[60] flex items-center justify-center p-4"
            :class="mode === 'view' ? 'tvl-view' : (form.eid ? 'tvl-edit' : '')">
            <div class="itm-dialog flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden bg-white dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="mode === 'view' ? 'Detail Violation' : (form.eid ? 'Ubah Violation' : 'Tambah Violation')"></h2>
                        <p x-text="mode === 'view' ? 'Informasi pelanggaran tenant' : 'Field bertanda * wajib diisi.'"></p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="dismiss()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                {{-- View --}}
                <div x-show="mode === 'view'" class="itm-body min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                    <div class="{{ $card }} flex items-center gap-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-600 text-lg font-bold text-white shadow-sm" x-text="initials(current.tenant_name)"></span>
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-lg font-bold leading-6 text-gray-900 dark:text-white" x-text="current.tenant_name || '-'"></p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="current.tenant_info"></p>
                        </div>
                        <span class="tvl-pill shrink-0" :class="'tvl-' + current.take_action" x-text="current.action_label"></span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="{{ $card }} flex min-w-0 items-center gap-3">
                            <span class="{{ $badge }}"><i class="fa-solid fa-calendar-days"></i></span>
                            <div class="min-w-0">
                                <p class="{{ $caption }}">Date</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="current.date ? pretty(current.date) : '-'"></p>
                            </div>
                        </div>
                        <div class="{{ $card }} flex min-w-0 items-center gap-3">
                            <span class="{{ $badge }}"><i class="fa-solid fa-layer-group"></i></span>
                            <div class="min-w-0">
                                <p class="{{ $caption }}">Floor</p>
                                <p class="break-words text-sm font-bold text-gray-800 dark:text-gray-100" x-text="current.floor || '-'"></p>
                            </div>
                        </div>
                        <div class="{{ $card }} flex min-w-0 items-center gap-3">
                            <span class="{{ $badge }}"><i class="fa-solid fa-tag"></i></span>
                            <div class="min-w-0">
                                <p class="{{ $caption }}">Violation Category</p>
                                <p class="break-words text-sm font-bold text-gray-800 dark:text-gray-100" x-text="current.category || '-'"></p>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $card }}">
                        <p class="{{ $caption }} mb-2"><i class="fa-solid fa-align-left mr-1.5 text-blue-600 dark:text-blue-300"></i>Remarks</p>
                        <p class="whitespace-pre-line break-words text-sm leading-6" :class="current.remarks ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400'"
                            x-text="current.remarks || '-'"></p>
                    </div>

                    <div class="{{ $card }}">
                        <p class="{{ $caption }} mb-2"><i class="fa-solid fa-camera mr-1.5 text-blue-600 dark:text-blue-300"></i>Foto</p>
                        <p x-show="!(current.photos || []).length" class="text-sm text-gray-400">Tidak ada foto.</p>
                        <div class="flex flex-wrap gap-3">
                            <template x-for="p in current.photos || []" :key="p.aeid">
                                <a :href="p.url" target="_blank" rel="noopener" class="{{ $thumb }}" :title="p.name">
                                    <img :src="p.url" :alt="p.name" class="h-full w-full object-cover transition group-hover:scale-105">
                                </a>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-x-5 gap-y-1 px-1 text-xs text-gray-400">
                        <span><i class="fa-solid fa-user-pen mr-1.5"></i><span x-text="'Dibuat oleh ' + current.created_by + ', ' + current.created_at"></span></span>
                        <span x-show="current.updated_by"><i class="fa-solid fa-clock-rotate-left mr-1.5"></i><span x-text="'Diubah oleh ' + current.updated_by + ', ' + current.updated_at"></span></span>
                    </div>
                </div>

                {{-- Form --}}
                <form id="tvlForm" x-show="mode === 'form'" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="err" x-ref="err" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="err"></span>
                    </p>

                    <div class="{{ $card }}">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label for="tvlDate" class="mb-1.5 block">Date <span class="text-red-500">*</span></label>
                                <input id="tvlDate" type="date" x-model="form.date">
                            </div>
                            <div class="min-w-0">
                                <label for="tvlTenant" class="mb-1.5 block">Tenant Name <span class="text-red-500">*</span></label>
                                <select id="tvlTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                            </div>
                            <div class="min-w-0">
                                <label for="tvlFloor" class="mb-1.5 block">Floor</label>
                                <select id="tvlFloor" x-ref="floor" style="width: 100%"></select>
                            </div>
                            <div class="min-w-0">
                                <label for="tvlCategory" class="mb-1.5 block">Violation Category <span class="text-red-500">*</span></label>
                                <select id="tvlCategory" x-ref="category" style="width: 100%"></select>
                                @if ($categories->where('status', 'A')->isEmpty())
                                    <p class="mt-1 text-[0.6875rem] text-amber-600">Belum ada Violation Category. Hubungi admin untuk menambahkannya.</p>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <label for="tvlAction" class="mb-1.5 block">Take Action <span class="text-red-500">*</span></label>
                                <select id="tvlAction" x-ref="action" style="width: 100%">
                                    <option></option>
                                    @foreach ($actions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="min-w-0 sm:col-span-2">
                                <label for="tvlRemarks" class="mb-1.5 block">Remarks</label>
                                <textarea id="tvlRemarks" x-model="form.remarks" rows="4" maxlength="5000" class="w-full px-3 py-2"></textarea>
                            </div>
                            <div class="min-w-0 sm:col-span-2">
                                <span class="mb-1.5 block text-sm font-semibold text-gray-700 dark:text-gray-200">Foto <span class="font-normal text-gray-400">(opsional)</span></span>
                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="button" @click="$refs.file.click()" :disabled="photoCount() >= maxPhotos || shrinking"
                                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
                                        <i class="fa-solid" :class="shrinking ? 'fa-circle-notch fa-spin' : 'fa-upload'"></i> Upload foto
                                    </button>
                                    <span class="text-sm text-gray-500 dark:text-gray-400" x-text="photoCount() + ' foto'"></span>
                                    <span class="text-[0.6875rem] text-gray-400" x-text="'JPG / PNG, maksimal ' + maxPhotos + ' foto'"></span>
                                    <input x-ref="file" type="file" accept="image/jpeg,image/png" multiple class="hidden" @change="addPhotos($event)">
                                </div>
                                <div x-show="photoCount()" class="mt-3 flex flex-wrap gap-3">
                                    <template x-for="p in form.photos" :key="p.aeid">
                                        <div class="{{ $thumb }}">
                                            <img :src="p.url" :alt="p.name" class="h-full w-full object-cover">
                                            <button type="button" @click="removeSaved(p.aeid)" aria-label="Hapus foto"
                                                class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-xs text-white shadow"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    </template>
                                    <template x-for="p in added" :key="p.key">
                                        <div class="{{ $thumb }}">
                                            <img :src="p.url" :alt="p.name" class="h-full w-full object-cover">
                                            <button type="button" @click="removeAdded(p.key)" aria-label="Hapus foto"
                                                class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-xs text-white shadow"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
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
                        <button type="submit" form="tvlForm" x-show="mode === 'form'" class="itm-primary" :disabled="busy || shrinking">
                            <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : (form.eid ? 'Simpan perubahan' : 'Simpan')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function violationLog() {
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cols = ['date', 'tenant', 'floor', 'category', 'take_action', '', '', 'created_by'];
            const baseUrl = '{{ route('tenantsupport.violationlog') }}';
            const dataUrl = '{{ route('tenantsupport.violationlog.data') }}';
            const tenantUrl = '{{ route('tenantsupport.violationlog.tenants') }}';
            const csrf = '{{ csrf_token() }}';
            // date-only maths in UTC, so the local time zone never moves a day
            const pretty = (day) => new Date(day + 'T00:00:00Z').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
            const localDay = () => new Date().toLocaleDateString('en-CA'); // Y-m-d in local time
            const blank = () => ({ eid: '', date: localDay(), tenantid: null, floorid: '', categoryid: '', take_action: '', remarks: '', photos: [], remove_photos: [] });
            // library objects and files stay outside the Alpine data: a reactive proxy breaks them
            let dt = null;
            const files = new Map(); // key => File of a photo not saved yet
            let nextKey = 0;

            // a phone photo is several MB: send it at most 1920 px wide as JPEG
            const shrink = async (file) => {
                if (file.size <= 1024 * 1024) return file;
                try {
                    const image = await createImageBitmap(file);
                    const scale = Math.min(1, 1920 / Math.max(image.width, image.height));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(image.width * scale);
                    canvas.height = Math.round(image.height * scale);
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
                    const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
                    return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
                } catch (e) {
                    return file;
                }
            };

            return {
                categories: @json($categories),
                floors: @json($floors),
                maxPhotos: {{ (int) $maxPhotos }},
                f: { status: 'ALL', categoryid: '', floorid: '' },
                counts: {}, mode: null, current: blank(), form: blank(), added: [], busy: false, shrinking: false, err: '',
                pretty: pretty,

                init() {
                    const self = this;
                    dt = $('#violationLogTable').DataTable({
                        serverSide: true,
                        processing: true,
                        searchDelay: 400,
                        pageLength: 15,
                        lengthMenu: [[15, 25, 50, 100], [15, 25, 50, 100]],
                        order: [], // the server default: newest first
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
                            { data: 'date', render: v => `<span class="${window.listCls.doc}">${window.listDocText(esc(pretty(v)))}</span>` },
                            { data: 'tenant', render: v => esc(v || '—') },
                            { data: 'floor', render: v => esc(v || '—') },
                            { data: 'category', render: v => esc(v || '—') },
                            { data: 'take_action', render: (v, t, r) => window.listBadge(v === 'C' ? 'red' : 'yellow', esc(r.action_label), true) },
                            { data: 'remarks', orderable: false, render: v => `<span class="block max-w-xs truncate" title="${esc(v)}">${esc(v || '—')}</span>` },
                            { data: 'photos', orderable: false, render: v => v.length ? `<span class="whitespace-nowrap"><i class="fa-solid fa-camera mr-1 text-gray-400"></i>${v.length}</span>` : '—' },
                            { data: 'created_by', render: v => esc(v || '—') },
                        ],
                    });
                    $('#violationLogTable tbody').on('click', 'tr', function () {
                        const r = dt.row(this).data();
                        if (r) self.openView(r);
                    });
                    this.$nextTick(() => this.initSelects());
                },
                reload(keepPage = false) { dt && dt.ajax.reload(null, !keepPage); },
                setStatus(s) { this.f.status = s; this.reload(); },

                async send(url, body) {
                    const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: body });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Permintaan gagal.');
                    return json;
                },

                // ---- view ----
                initials(name) {
                    return String(name || '').trim().split(/\s+/).slice(0, 2).map((w) => w.charAt(0)).join('').toUpperCase();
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
                    $(this.$refs.category).select2({ ...plain, allowClear: false })
                        .on('change', (e) => { this.form.categoryid = e.target.value || ''; });
                    const coloured = (cls) => (item) => item.id ? $('<span>').addClass(cls + ' tvl-' + item.id).text(item.text) : item.text;
                    $(this.$refs.action).select2({ ...plain, allowClear: false, minimumResultsForSearch: Infinity, templateResult: coloured('tvl-opt'), templateSelection: coloured('tvl-pill') })
                        .on('change', (e) => { this.form.take_action = e.target.value || ''; });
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

                // ---- photos ----
                photoCount() { return (this.form.photos || []).length + this.added.length; },
                async addPhotos(event) {
                    const chosen = [...event.target.files].filter((f) => ['image/jpeg', 'image/png'].includes(f.type));
                    const rejected = event.target.files.length - chosen.length;
                    event.target.value = '';
                    this.err = rejected ? 'Foto harus berupa JPG atau PNG.' : '';
                    const form = this.form;
                    this.shrinking = true;
                    for (const original of chosen) {
                        if (this.photoCount() >= this.maxPhotos) { this.err = 'Maksimal ' + this.maxPhotos + ' foto.'; break; }
                        const file = await shrink(original);
                        if (this.form !== form || this.mode !== 'form') break; // the form was closed meanwhile
                        if (file.size > 5 * 1024 * 1024) { this.err = 'Ukuran foto maksimal 5 MB.'; continue; }
                        const key = ++nextKey;
                        files.set(key, file);
                        this.added.push({ key: key, name: file.name, url: URL.createObjectURL(file) });
                    }
                    this.shrinking = false;
                },
                removeAdded(key) {
                    const photo = this.added.find((p) => p.key === key);
                    if (photo) URL.revokeObjectURL(photo.url);
                    files.delete(key);
                    this.added = this.added.filter((p) => p.key !== key);
                },
                removeSaved(aeid) {
                    this.form.photos = this.form.photos.filter((p) => p.aeid !== aeid);
                    this.form.remove_photos.push(aeid);
                },
                clearAdded() {
                    this.added.forEach((p) => URL.revokeObjectURL(p.url));
                    this.added = [];
                    files.clear();
                },

                openForm(form, tenantText) {
                    this.err = '';
                    this.clearAdded();
                    this.form = form;
                    this.mode = 'form';
                    // the selects report back to the form while they are filled, so read the values first
                    const { tenantid, floorid, categoryid, take_action } = form;
                    this.$nextTick(() => {
                        this.setTenant(tenantid, tenantText);
                        this.setFloor(floorid);
                        this.fill('category', this.categories, 'name', categoryid);
                        $(this.$refs.action).val(take_action || '').trigger('change');
                    });
                },
                openCreate() {
                    this.openForm(blank(), '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.current[k] ?? '']));
                    form.tenantid = this.current.tenantid;
                    form.photos = this.current.photos.map((p) => ({ ...p }));
                    form.remove_photos = [];
                    this.openForm(form, this.current.tenant);
                },
                // Batal: leaving an edit goes back to the entry
                cancel() {
                    if (this.busy) return;
                    this.mode = this.mode === 'form' && this.form.eid ? 'view' : null;
                    this.clearAdded();
                },
                // X: always closes the popup
                dismiss() {
                    if (this.busy) return;
                    this.mode = null;
                    this.clearAdded();
                },
                fail(message) {
                    this.err = message;
                    this.$nextTick(() => this.$refs.err.scrollIntoView({ block: 'nearest' }));
                },
                async save() {
                    if (this.busy || this.shrinking) return;
                    const data = this.form;
                    if (!data.date) return this.fail('Pilih Date.');
                    if (!data.tenantid) return this.fail('Pilih Tenant Name.');
                    if (!data.categoryid) return this.fail('Pilih Violation Category.');
                    if (!data.take_action) return this.fail('Pilih Take Action.');

                    const body = new FormData();
                    ['date', 'tenantid', 'floorid', 'categoryid', 'take_action', 'remarks'].forEach((k) => body.append(k, data[k] ?? ''));
                    this.added.forEach((p) => body.append('photos[]', files.get(p.key)));
                    data.remove_photos.forEach((aeid) => body.append('remove_photos[]', aeid));
                    const eid = data.eid;
                    if (eid) body.append('_method', 'PUT'); // files only arrive with a POST

                    this.busy = true;
                    this.err = '';
                    try {
                        const json = await this.send(eid ? baseUrl + '/' + eid : baseUrl, body);
                        toastr.success(json.message);
                        this.clearAdded();
                        if (eid) {
                            this.openView(json.data);
                            this.reload(true);
                        } else {
                            this.mode = null;
                            // show a tab the new entry is in
                            if (this.f.status === 'ALL') this.reload();
                            else this.setStatus(json.data.take_action);
                        }
                    } catch (e) { this.fail(e.message); } finally { this.busy = false; }
                },
                async remove() {
                    const answer = await Swal.fire({
                        icon: 'warning',
                        title: 'Hapus violation ini?',
                        text: [this.current.category, this.current.tenant].filter(Boolean).join(' · '),
                        showCancelButton: true,
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc2626',
                    });
                    if (!answer.isConfirmed) return;

                    this.busy = true;
                    try {
                        const body = new FormData();
                        body.append('_method', 'DELETE');
                        const json = await this.send(baseUrl + '/' + this.current.eid, body);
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
