<x-app-layout>
    <x-spp-form-styles />
    <x-it-modal-skin />
    <x-ga-styles />
    {{-- header filter look (Site dropdown): icon on the left, text clear of it --}}
    <x-spp-list-styles />
    <style>
        /* event cards take the colour picked for the event */
        .tse-ev { --ga-bg: color-mix(in srgb, var(--ga-bar) 12%, #fff); --ga-fg: color-mix(in srgb, var(--ga-bar) 70%, #000); }
        .dark .tse-ev { --ga-bg: color-mix(in srgb, var(--ga-bar) 30%, #0f172a); --ga-fg: color-mix(in srgb, var(--ga-bar) 25%, #fff); }
        .tse-cal .fc .fc-list-event { cursor: pointer; }
        .dark .tse-cal .fc .fc-list-day-cushion { background: #1f2937; }
        .dark .tse-cal .fc .fc-list-event:hover td { background: rgba(255, 255, 255, .04); }

        /* weekly: one tall row */
        .tse-cal.fc-modern .fc .fc-dayGridWeek-view .fc-daygrid-day-frame { min-height: max(18rem, calc(100vh - 320px)); }

        /* yearly: twelve small months */
        .tse-cal.fc-modern .fc .fc-multimonth .fc-daygrid-day-frame { min-height: 3.25rem; padding: 2px; }
        .tse-cal.fc-modern .fc .fc-multimonth .fc-daygrid-day-number { min-width: 1.25rem; height: 1.25rem; font-size: 0.6875rem; }
        .tse-cal.fc-modern .fc .fc-multimonth .fc-event.ga-ev { margin-top: 2px !important; padding: 0 3px !important; }
        .tse-cal .fc .fc-multimonth .ga-ev__name { font-size: 0.625rem; }
        .tse-cal .fc .fc-multimonth .ga-ev__route { display: none; }
        .dark .tse-cal .fc .fc-multimonth, .dark .tse-cal .fc .fc-multimonth-title, .dark .tse-cal .fc .fc-multimonth-header-table { background: transparent; }

        /* popup */
        #tsEventModal { --itm-icon: "\f073"; }
        /* the date field is read only for typing, but it is a normal field to click */
        #tsEventModal input.tse-date { padding-left: 2.5rem; background-color: #fff !important; color: #1f2937 !important; cursor: pointer; }
        .dark #tsEventModal input.tse-date { background-color: #111827 !important; color: #f3f4f6 !important; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="tsCalendar()">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Calendar Event" hint="Jadwal kegiatan Tenant Relation: klik tanggal untuk menambah" icon="fa-calendar-days">
                <x-ts-all-list model="flt" site="siteId" change="refilter()" />
                <x-ts-filter icon="fa-building" class="w-52">
                    <select x-ref="siteFilter" title="Site">
                        <option value="">All Sites</option>
                        @foreach ($sites as $s)<option value="{{ $s->siteid }}">{{ $s->sitename }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <button type="button" @click="openCreate(isMobile ? key(selected) : '')"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i class="fa-solid fa-plus"></i> Tambah kegiatan
                </button>
            </x-ts-list-header>

            {{-- Phones: week strip, the chosen day's events below; tap the month name for the month grid --}}
            <div x-show="isMobile" x-cloak class="mx-3 mt-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gray-100 dark:bg-gray-800 dark:ring-gray-700">
                <div class="mb-2 flex items-center justify-between">
                    <button type="button" @click="shift(-1)" class="h-8 w-8 rounded-full text-gray-500 active:bg-gray-100 dark:active:bg-gray-700" aria-label="Sebelumnya">‹</button>
                    <button type="button" @click="toggleMonth()" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-900 dark:text-white">
                        <span x-text="stripTitle"></span>
                        <i class="fa-solid text-[0.625rem] text-gray-400" :class="monthMode ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                    </button>
                    <button type="button" @click="shift(1)" class="h-8 w-8 rounded-full text-gray-500 active:bg-gray-100 dark:active:bg-gray-700" aria-label="Berikutnya">›</button>
                </div>
                <div x-show="!monthMode" class="grid grid-cols-7 text-center">
                    <template x-for="d in weekDays" :key="d.key">
                        <button type="button" @click="pickDay(d.date)" class="flex flex-col items-center gap-1 py-1">
                            <span class="text-[0.6875rem] text-gray-500 dark:text-gray-400" x-text="d.label"></span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl text-base"
                                :class="d.selected ? 'bg-sky-100 font-semibold text-sky-700 dark:bg-sky-900/40 dark:text-sky-200' : (d.today ? 'font-semibold text-red-500' : 'text-gray-800 dark:text-gray-200')"
                                x-text="d.num"></span>
                            <span class="h-1 w-1 rounded-full" :class="d.hasEvent ? 'bg-sky-600' : 'bg-transparent'"></span>
                        </button>
                    </template>
                </div>
                <div class="mt-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                    <span x-text="selectedTitle"></span>
                    <button type="button" @click="pickDay(new Date())" class="font-semibold text-sky-600">Today</button>
                </div>
            </div>

            <div class="p-4">
                <div class="tse-cal fc-skin fc-modern">
                    <div x-ref="cal"></div>
                </div>
            </div>
        </div>

        {{-- View / create / edit popup: closes only through its buttons --}}
        <div id="tsEventModal" x-show="mode" x-cloak class="itm sf-field fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="itm-dialog flex max-h-[94vh] w-full flex-col overflow-hidden bg-white dark:bg-[#0f172a]"
                :class="mode === 'view' ? 'max-w-2xl' : 'max-w-5xl'">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="mode === 'view' ? 'Detail kegiatan' : (form.eid ? 'Ubah kegiatan' : 'Tambah kegiatan')"></h2>
                        <p x-text="mode === 'view' ? 'Informasi kegiatan di kalender' : 'Simpan jadwal ke kalender dan pengingat notifikasi.'"></p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="dismiss()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                {{-- View --}}
                <div x-show="mode === 'view'" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <div class="itm-card overflow-hidden border bg-white dark:bg-white/[0.02]">
                        <div class="h-1.5" :style="'background:' + current.color"></div>
                        <div class="space-y-4 p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="min-w-0 break-words text-lg font-bold text-gray-900 dark:text-white" x-text="current.title"></h3>
                                <span class="inline-flex shrink-0 items-center gap-2 rounded-full bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-200 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10">
                                    <span class="h-2 w-2 rounded-full" :style="'background:' + current.color"></span>
                                    <span x-text="categoryName(current.categoryid)"></span>
                                </span>
                            </div>
                            <dl class="grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 text-sm sm:grid-cols-2 dark:border-white/10">
                                <div class="sm:col-span-2">
                                    <dt class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Tanggal kegiatan</dt>
                                    <dd class="text-gray-800 dark:text-gray-100" x-text="when(current)"></dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Lokasi</dt>
                                    <dd class="break-words text-gray-800 dark:text-gray-100" x-text="current.location || '-'"></dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Tenant</dt>
                                    <dd class="break-words text-gray-800 dark:text-gray-100" :class="current.tenant_name && 'font-semibold'" x-text="current.tenant_name || current.tenant || 'Tidak terkait tenant'"></dd>
                                    <dd x-show="current.tenant_info" class="break-words text-xs text-gray-500 dark:text-gray-400" x-text="current.tenant_info"></dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Deskripsi</dt>
                                    <dd class="whitespace-pre-line break-words text-gray-800 dark:text-gray-100" x-text="current.description || '-'"></dd>
                                </div>
                            </dl>
                            <p class="border-t border-gray-100 pt-3 text-xs text-gray-400 dark:border-white/10">
                                <span x-text="'Dibuat oleh ' + current.created_by + ', ' + current.created_at"></span>
                                <span x-show="current.updated_by" x-text="' · Diubah oleh ' + current.updated_by + ', ' + current.updated_at"></span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Form --}}
                <form id="tsEventForm" x-show="mode === 'form'" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="err" x-ref="err" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="err"></span>
                    </p>

                    <div class="grid items-start gap-4 lg:grid-cols-12">
                        {{-- what --}}
                        <div class="itm-card min-w-0 border bg-white p-4 lg:col-span-7 dark:bg-white/[0.02]">
                            <div class="mb-4 flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-pen-to-square"></i></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Informasi kegiatan</p>
                                    <p class="text-xs text-gray-400">Judul, jenis, tempat dan tenant terkait</p>
                                </div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="tseTitle" class="mb-1.5 block">Judul Kegiatan <span class="text-red-500">*</span></label>
                                    <input id="tseTitle" x-ref="title" type="text" x-model="form.title" maxlength="200" required class="w-full" placeholder="mis. Inspeksi area food court">
                                </div>
                                <div class="min-w-0">
                                    <label for="tseCategory" class="mb-1.5 block">Jenis Kegiatan <span class="text-red-500">*</span></label>
                                    <select id="tseCategory" x-ref="category" style="width: 100%"></select>
                                </div>
                                <div class="min-w-0">
                                    <label for="tseLocation" class="mb-1.5 block">Lokasi</label>
                                    <input id="tseLocation" type="text" x-model="form.location" maxlength="200" class="w-full" placeholder="Area / meeting point">
                                </div>
                                <div class="min-w-0 sm:col-span-2">
                                    <label for="tseTenant" class="mb-1.5 block">Tenant Name <span class="text-red-500">*</span></label>
                                    <select id="tseTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="tseDescription" class="mb-1.5 block">Deskripsi</label>
                                    <textarea id="tseDescription" x-model="form.description" rows="5" maxlength="5000" class="w-full px-3 py-2" placeholder="Detail kegiatan, kebutuhan atau catatan inspeksi..."></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- when and how it shows --}}
                        <div class="min-w-0 space-y-4 lg:col-span-5">
                            <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                                <div class="mb-4 flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-calendar-days"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Jadwal</p>
                                        <p class="text-xs text-gray-400" x-text="form.date_mode === 'S' ? 'Pilih satu atau beberapa hari' : 'Pilih tanggal mulai dan selesai'"></p>
                                    </div>
                                </div>

                                <span class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Tanggal Kegiatan <span class="text-red-500">*</span></span>
                                <div class="mb-2 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                                    <template x-for="m in [['R', 'Rentang tanggal'], ['S', 'Tanggal tertentu']]" :key="m[0]">
                                        <button type="button" @click="setDateMode(m[0])" x-text="m[1]" :aria-pressed="form.date_mode === m[0]"
                                            class="h-8 rounded-md text-xs font-semibold transition"
                                            :class="form.date_mode === m[0] ? 'bg-white text-blue-600 shadow-sm dark:bg-blue-600 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"></button>
                                    </template>
                                </div>
                                <div class="relative">
                                    <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                                    <input x-ref="date" type="text" readonly class="tse-date w-full" placeholder="Pilih tanggal" aria-label="Tanggal Kegiatan">
                                </div>

                                <span class="mb-1.5 mt-4 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Warna penanda
                                    <span class="font-medium normal-case tracking-normal text-gray-400" x-text="'· ' + (colors[form.color] || '')"></span></span>
                                <div class="grid grid-cols-6 justify-items-center gap-y-3 rounded-lg border border-gray-100 bg-gray-50/70 px-2 py-3 dark:border-white/10 dark:bg-white/[0.02]">
                                    <template x-for="(name, hex) in colors" :key="hex">
                                        <button type="button" @click="form.color = hex" :title="name" :aria-label="name" :aria-pressed="form.color === hex"
                                            class="flex h-7 w-7 items-center justify-center rounded-full text-[0.6875rem] text-white transition hover:scale-110"
                                            :style="'background:' + hex + (form.color === hex ? '; box-shadow: 0 0 0 2px #fff, 0 0 0 4px ' + hex : '')">
                                            <i class="fa-solid fa-check" x-show="form.color === hex"></i>
                                        </button>
                                    </template>
                                </div>

                                <label for="tseCreator" class="mb-1.5 mt-4 block">Created by</label>
                                <input id="tseCreator" type="text" readonly tabindex="-1" class="w-full" :value="form.eid ? current.created_by : me">
                            </div>

                            <div class="flex items-start gap-2.5 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-300">
                                <i class="fa-solid fa-bell mt-0.5"></i>
                                <p>Kegiatan mendatang dan yang sedang berlangsung otomatis muncul sebagai pengingat di Notifikasi.</p>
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
                        <p x-show="mode === 'view' && !current.can_edit" class="text-xs text-gray-400"><i class="fa-solid fa-lock mr-1.5"></i><template x-if="current.eid && String(current.eid).startsWith('fo-')"><span>Mengikuti Target End Fit Out di Master Tenant, ubah di sana</span></template><template x-if="!(current.eid && String(current.eid).startsWith('fo-'))"><span>Hanya pembuat yang dapat mengubah atau menghapus</span></template></p>
                        <p x-show="mode === 'form'" class="text-xs text-gray-400"><span class="text-red-500">*</span> Wajib diisi</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="itm-btn" @click="cancel()" x-text="mode === 'view' ? 'Tutup' : 'Batal'"></button>
                        <button type="button" x-show="mode === 'view' && current.can_edit" class="itm-primary" @click="openEdit()"><i class="fa-solid fa-pen"></i> Ubah</button>
                        <button type="submit" form="tsEventForm" x-show="mode === 'form'" class="itm-primary" :disabled="busy">
                            <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : 'Simpan kegiatan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function tsCalendar() {
            // library objects stay outside the Alpine data: a reactive proxy breaks them
            let calendar = null;
            let picker = null;
            const baseUrl = '{{ route('tenantsupport.calendar') }}';
            const dataUrl = '{{ route('tenantsupport.calendar.data') }}';
            const tenantUrl = '{{ route('tenantsupport.calendar.tenants') }}';
            const csrf = '{{ csrf_token() }}';
            const params = new URLSearchParams(location.search);
            let openEid = params.get('event'); // opened from a notification

            // date-only maths in UTC, so the local time zone never moves a day
            const addDays = (day, n) => {
                const d = new Date(day + 'T00:00:00Z');
                d.setUTCDate(d.getUTCDate() + n);
                return d.toISOString().slice(0, 10);
            };
            const localDay = (d) => d.toLocaleDateString('en-CA'); // Y-m-d in local time
            const pretty = (day) => new Date(day + 'T00:00:00Z').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
            const blank = () => ({ eid: '', title: '', categoryid: '', date_mode: 'R', start_date: '', end_date: '', dates: [], location: '', color: '', tenantid: null, all_tenants: false, description: '' });

            return {
                categories: @json($categories),
                colors: @json($colors),
                me: @json(auth()->user()->name),
                mode: null,
                current: {},
                form: blank(),
                busy: false,
                err: '',

                // phone week strip
                siteId: '',
                flt: { allsites: '', tenantid: '' },
                refilter() { calendar && calendar.refetchEvents(); this.loadDots(); },
                isMobile: window.innerWidth < 640,
                selected: new Date(),
                monthMode: false,
                dots: {},

                key(d) { return localDay(d); },
                startOfWeek(d) {
                    const x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
                    x.setDate(x.getDate() - ((x.getDay() + 6) % 7)); // Monday first
                    return x;
                },
                get weekDays() {
                    const start = this.startOfWeek(this.selected);
                    const today = this.key(new Date()), sel = this.key(this.selected);
                    return ['M', 'Tu', 'W', 'Th', 'F', 'Sa', 'Su'].map((label, i) => {
                        const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                        const k = this.key(date);
                        return { key: k, date, label, num: date.getDate(), selected: k === sel, today: k === today, hasEvent: !!this.dots[k] };
                    });
                },
                get stripTitle() { return this.selected.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }); },
                get selectedTitle() { return this.selected.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }); },
                pickDay(date) {
                    this.selected = date;
                    this.monthMode = false;
                    calendar.changeView('listDay', date);
                    this.loadDots();
                },
                shift(n) {
                    const d = this.selected;
                    if (this.monthMode) {
                        this.selected = new Date(d.getFullYear(), d.getMonth() + n, 1);
                        calendar.gotoDate(this.selected);
                    } else {
                        this.pickDay(new Date(d.getFullYear(), d.getMonth(), d.getDate() + 7 * n));
                    }
                },
                toggleMonth() {
                    this.monthMode = !this.monthMode;
                    calendar.changeView(this.monthMode ? 'dayGridMonth' : 'listDay', this.selected);
                    this.loadDots();
                },
                // dots under the days of the strip that have an event
                async loadDots() {
                    const from = this.key(this.startOfWeek(this.selected)), to = addDays(from, 7);
                    try {
                        const res = await fetch(dataUrl + '?' + new URLSearchParams({ start: from, end: to, siteid: this.siteId, ...this.flt }), { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const map = {};
                        (await res.json()).data.forEach((r) => {
                            const days = r.date_mode === 'S' ? r.dates : Array.from({ length: 60 }, (_, i) => addDays(r.start_date, i)).filter((d) => d <= r.end_date);
                            days.forEach((d) => { if (d >= from && d < to) map[d] = true; });
                        });
                        this.dots = map;
                    } catch (e) { /* the dots are optional */ }
                },

                categoryName(id) {
                    if (Number(id) === 0) return 'Master Tenant';
                    return this.categories.find((c) => c.id === Number(id))?.name || '';
                },
                when(e) {
                    if (!e.start_date) return '';
                    if (e.date_mode === 'S') return e.dates.map(pretty).join(', ');
                    return e.start_date === e.end_date ? pretty(e.start_date) : pretty(e.start_date) + ' - ' + pretty(e.end_date);
                },

                init() {
                    this.$nextTick(() => {
                        this.initSelects();

                        calendar = new FullCalendar.Calendar(this.$refs.cal, {
                            initialView: this.isMobile ? 'listDay' : 'dayGridMonth',
                            initialDate: /^\d{4}-\d{2}-\d{2}$/.test(params.get('date') || '') ? params.get('date') : undefined,
                            headerToolbar: this.isMobile ? false : { left: 'prev,next today', center: 'title', right: 'dayGridWeek,dayGridMonth,multiMonthYear,listMonth' },
                            dateClick: (info) => { if (this.isMobile) this.pickDay(info.date); },
                            buttonText: { today: 'Today' },
                            views: {
                                dayGridWeek: { buttonText: 'Weekly', dayMaxEvents: false },
                                dayGridMonth: { buttonText: 'Monthly' },
                                multiMonthYear: { buttonText: 'Yearly', dayMaxEvents: 2 },
                                listMonth: { buttonText: 'List' },
                            },
                            height: 'auto',
                            firstDay: 1,
                            dayMaxEvents: 4,
                            selectable: !this.isMobile,
                            eventDisplay: 'block',
                            noEventsContent: 'Belum ada kegiatan pada periode ini',
                            events: (info, success, failure) => this.load(info, success, failure),
                            select: (info) => {
                                // all-day selections end on the following day (exclusive)
                                this.openCreate(info.startStr.slice(0, 10), addDays(info.endStr.slice(0, 10), -1));
                                calendar.unselect();
                            },
                            eventClick: (info) => this.openView(info.event.extendedProps.row),
                            eventClassNames: (arg) => arg.view.type.startsWith('list') ? [] : ['ga-ev', 'tse-ev'],
                            eventContent: (arg) => {
                                const row = arg.event.extendedProps.row;
                                if (!row || arg.view.type.startsWith('list')) return true;
                                const el = (cls, text) => Object.assign(document.createElement('div'), { className: cls, textContent: text });
                                const body = el('ga-ev__body', '');
                                const head = el('ga-ev__head', '');
                                head.append(el('ga-ev__name', row.title));
                                // the tenant name when there is one tenant, otherwise "Semua tenant" or the place
                                const who = row.tenant_name || (row.all_tenants ? 'Semua tenant' : row.location);
                                body.append(head, el('ga-ev__route', [who, this.categoryName(row.categoryid)].filter(Boolean).join(' · ')));
                                return { domNodes: [body] };
                            },
                            eventDidMount: (arg) => {
                                const row = arg.event.extendedProps.row;
                                if (!row) return;
                                arg.el.style.setProperty('--ga-bar', row.color);
                                arg.el.title = [row.title, this.categoryName(row.categoryid), this.when(row), row.location, row.tenant].filter(Boolean).join('\n');
                            },
                        });
                        calendar.render();
                        if (this.isMobile) {
                            const d = params.get('date');
                            if (/^\d{4}-\d{2}-\d{2}$/.test(d || '')) this.selected = new Date(d + 'T00:00:00');
                            this.loadDots();
                        }
                        // the sidebar changes the width without resizing the window
                        new ResizeObserver(() => requestAnimationFrame(() => calendar.updateSize())).observe(this.$refs.cal.parentElement);
                    });
                },

                async load(info, success, failure) {
                    try {
                        const from = info.startStr.slice(0, 10), to = info.endStr.slice(0, 10);
                        const res = await fetch(dataUrl + '?' + new URLSearchParams({ start: from, end: to, siteid: this.siteId, ...this.flt }), { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const rows = (await res.json()).data;

                        success(rows.flatMap((r) => {
                            // the List view prints this title; the other views draw their own card
                            const title = [r.title, r.tenant_name].filter(Boolean).join(' · ');
                            const base = { title: title, allDay: true, color: r.color, extendedProps: { row: r } };
                            // specific dates: one entry per chosen day
                            if (r.date_mode === 'S') {
                                return r.dates.filter((d) => d >= from && d < to).map((d) => ({ ...base, id: r.eid + d, start: d }));
                            }
                            return [{ ...base, id: r.eid, start: r.start_date, end: addDays(r.end_date, 1) }];
                        }));

                        if (openEid) {
                            const row = rows.find((r) => r.eid === openEid);
                            openEid = null;
                            history.replaceState(null, '', location.pathname);
                            if (row) this.openView(row);
                            else toastr.info('Kegiatan tersebut sudah tidak tersedia.');
                        }
                    } catch (e) {
                        toastr.error('Kegiatan gagal dimuat.');
                        failure(e);
                    }
                },

                initSelects() {
                    $(this.$refs.siteFilter).select2({ width: '100%', minimumResultsForSearch: 8, dropdownCssClass: 'sppb-s2-dropdown' })
                        .on('change', (e) => { this.siteId = e.target.value; calendar && calendar.refetchEvents(); this.loadDots(); });
                    $(this.$refs.category).select2({ width: '100%', placeholder: 'Pilih jenis kegiatan', minimumResultsForSearch: 8 })
                        .on('change', (e) => { this.form.categoryid = e.target.value; });
                    $(this.$refs.tenant).select2({
                        width: '100%',
                        placeholder: 'Pilih tenant',
                        ajax: {
                            url: tenantUrl,
                            dataType: 'json',
                            delay: 250,
                            data: (p) => ({ q: p.term || '', page: p.page || 1 }),
                        },
                        // name on the first line, site and tenant company under it
                        templateResult: (item) => item.meta
                            ? $('<div>').append($('<div class="truncate">').text(item.text), $('<div class="truncate text-xs opacity-60">').text(item.meta))
                            : item.text,
                        language: {
                            searching: () => 'Mencari…',
                            loadingMore: () => 'Memuat…',
                            noResults: () => 'Tenant tidak ditemukan',
                            errorLoading: () => 'Tenant gagal dimuat',
                        },
                    })
                        .on('select2:open', () => $('.select2-container--open .select2-search__field').attr('placeholder', 'Cari tenant, unit, perusahaan atau site…'))
                        .on('change', (e) => {
                            this.form.all_tenants = e.target.value === 'all';
                            this.form.tenantid = this.form.all_tenants || !e.target.value ? null : e.target.value;
                        });
                },
                // active types, plus the retired one an older event still has
                setCategory(id) {
                    const $select = $(this.$refs.category);
                    $select.empty().append(new Option('', ''));
                    this.categories
                        .filter((c) => c.status === 'A' || String(c.id) === String(id))
                        .forEach((c) => $select.append(new Option(c.name, c.id, false, String(c.id) === String(id))));
                    $select.trigger('change');
                },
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
                        // one click and close means a one-day event (flatpickr would clear it)
                        onClose: (selected, text, instance) => {
                            if (!specific && selected.length === 1) instance.setDate([selected[0], selected[0]], true);
                        },
                    });
                    const parse = (d) => picker.parseDate(d, 'Y-m-d');
                    const chosen = specific ? this.form.dates : [this.form.start_date, this.form.end_date].filter(Boolean);
                    if (chosen.length) picker.setDate(chosen.map(parse), false);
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

                openView(row) {
                    this.current = JSON.parse(JSON.stringify(row));
                    this.err = '';
                    this.mode = 'view';
                },
                openForm(form, tenantText) {
                    this.err = '';
                    this.form = form;
                    this.mode = 'form';
                    this.$nextTick(() => {
                        this.setCategory(form.categoryid);
                        this.setTenant(form.all_tenants ? 'all' : form.tenantid, tenantText);
                        this.buildPicker();
                        this.$refs.title.focus();
                    });
                },
                openCreate(start = '', end = '') {
                    const day = start || localDay(new Date());
                    const types = this.categories.filter((c) => c.status === 'A');
                    this.openForm({
                        ...blank(),
                        categoryid: types.length ? String(types[0].id) : '',
                        start_date: day,
                        end_date: end || day,
                        color: Object.keys(this.colors)[0],
                    }, '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.current[k]]));
                    form.categoryid = String(form.categoryid);
                    form.dates = [...form.dates];
                    this.openForm(form, this.current.tenant);
                },
                // Batal: leaving an edit goes back to the event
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

                fail(message) {
                    this.err = message;
                    this.$nextTick(() => this.$refs.err.scrollIntoView({ block: 'nearest' }));
                },

                async save() {
                    if (this.busy) return;
                    const { eid, ...data } = this.form;
                    if (!data.categoryid) return this.fail('Pilih jenis kegiatan.');
                    if (!data.all_tenants && !data.tenantid) return this.fail('Pilih tenant (atau Semua tenant).');
                    const first = data.date_mode === 'S' ? data.dates[0] : data.start_date;
                    if (!first) return this.fail('Pilih tanggal kegiatan.');

                    this.busy = true;
                    this.err = '';
                    try {
                        const json = await this.send(eid ? 'PUT' : 'POST', eid ? baseUrl + '/' + eid : baseUrl, data);
                        this.mode = null;
                        toastr.success(json.message);
                        // show the saved event if it falls outside the visible period
                        if (this.isMobile && !this.monthMode) {
                            this.pickDay(new Date(first + 'T00:00:00'));
                        } else if (first < localDay(calendar.view.currentStart) || first >= localDay(calendar.view.currentEnd)) {
                            calendar.gotoDate(first);
                        }
                        calendar.refetchEvents();
                        if (this.isMobile) this.loadDots();
                    } catch (e) {
                        this.fail(e.message);
                    } finally {
                        this.busy = false;
                    }
                },

                async remove() {
                    const answer = await Swal.fire({
                        icon: 'warning',
                        title: 'Hapus kegiatan ini?',
                        text: this.current.title,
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
                        calendar.refetchEvents();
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
