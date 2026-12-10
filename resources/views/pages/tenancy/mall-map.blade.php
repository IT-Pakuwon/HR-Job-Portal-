<x-app-layout>
    @php
        $field = 'h-10 w-full rounded-lg border border-gray-200 bg-white pl-9 pr-10 text-sm truncate text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
        $caption = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
        $btn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
    @endphp

    <style>
        .mm-pin { position: absolute; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 9999px; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(15,23,42,.45); cursor: grab; touch-action: none; transition: transform .12s; }
        .mm-pin:hover { transform: scale(1.2); z-index: 5; }
        .mm-pin.mm-drag { cursor: grabbing; transform: scale(1.3); z-index: 10; }
        .mm-pin.mm-sel { outline: 3px solid #dc2626; outline-offset: 2px; z-index: 9; }
        .mm-pend { position: absolute; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 9999px; border: 2px dashed #2563eb; background: rgba(37,99,235,.18); z-index: 8; }
        .mm-tag { position: absolute; transform: translate(-50%, 0); margin-top: 14px; max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-radius: 6px; background: #0f172a; color: #fff; padding: 1px 6px; font-size: 11px; font-weight: 600; pointer-events: none; z-index: 11; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="mallMap()" x-init="init()">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Mall Map" hint="Upload denah tiap lantai dan pasang pin tenant" icon="fa-map-location-dot">
                <div class="relative w-60">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-building"></i></span>
                    <select x-model="cpny" @change="floor = ''; load()" class="{{ $field }}" title="Mall">
                        <option value="">Pilih Mall</option>
                        @foreach ($malls as $mall)<option value="{{ $mall->id }}">{{ $mall->site_name }}</option>@endforeach
                    </select>
                </div>
                <div class="relative w-full sm:w-80">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-layer-group"></i></span>
                    <select x-model="floor" @change="load()" class="{{ $field }}" title="Floor">
                        <option value="">Pilih Lantai</option>
                        <template x-for="f in (floorsByMall[cpny] || [])" :key="f.id"><option :value="f.id" :selected="f.id === floor" x-text="f.name"></option></template>
                    </select>
                </div>
                <input type="file" x-ref="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="upload($event)">
                <button type="button" :disabled="!ready || busy" @click="$refs.file.click()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-40">
                    <i class="fa-solid fa-upload"></i> <span x-text="map ? 'Ganti Denah' : 'Upload Denah'"></span>
                </button>
                <button type="button" x-show="map" @click="removeMap()" :disabled="busy" class="{{ $btn }} text-red-600!" title="Hapus denah beserta pin">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </x-ts-list-header>

            {{-- legend --}}
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-gray-100 px-5 py-2.5 text-xs text-gray-600 dark:border-white/[0.06] dark:text-gray-300">
                <template x-for="c in colors" :key="c.key">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full" :style="'background:' + c.hex"></span><span x-text="c.label"></span></span>
                </template>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-red-600/20 ring-2 ring-red-600"></span>Unit Terpilih</span>
            </div>

            <div class="grid gap-4 p-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                {{-- canvas --}}
                <div class="min-w-0">
                    <div x-show="!ready" class="flex h-72 items-center justify-center rounded-xl border border-dashed border-gray-300 text-sm text-gray-500 dark:border-white/10">
                        Pilih Mall dan Lantai terlebih dahulu.
                    </div>
                    <div x-show="ready && !map" x-cloak class="flex h-72 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-gray-300 text-sm text-gray-500 dark:border-white/10">
                        <i class="fa-regular fa-image text-3xl text-gray-300"></i>
                        <p x-text="loading ? 'Memuat…' : 'Belum ada denah untuk lantai ini.'"></p>
                        <button type="button" x-show="!loading" @click="$refs.file.click()" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Upload Denah</button>
                    </div>

                    <div x-show="map" x-cloak>
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <button type="button" @click="toggleAdd()" :class="addMode ? 'bg-blue-600! text-white! border-blue-600!' : ''" class="{{ $btn }}">
                                <i class="fa-solid fa-location-dot"></i> <span x-text="addMode ? 'Klik di denah…' : 'Tambah Pin'"></span>
                            </button>
                            <div class="ml-auto flex items-center gap-1">
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(-0.25)" title="Perkecil"><i class="fa-solid fa-minus"></i></button>
                                <span class="w-14 text-center text-sm font-semibold text-gray-700 dark:text-gray-200" x-text="Math.round(zoom * 100) + '%'"></span>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(0.25)" title="Perbesar"><i class="fa-solid fa-plus"></i></button>
                                <button type="button" class="{{ $btn }}" @click="zoom = 1" title="Sesuaikan lebar">Fit</button>
                            </div>
                        </div>
                        <div x-ref="viewport" class="relative h-[72vh] overflow-auto rounded-xl border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"
                            @wheel.ctrl.prevent="zoomBy($event.deltaY < 0 ? 0.15 : -0.15)">
                            <div x-ref="stage" class="relative select-none" :style="'width:' + (zoom * 100) + '%'" :class="addMode ? 'cursor-crosshair' : ''" @click="stageClick($event)">
                                <img :src="map && map.url" alt="Mall map" class="block w-full" draggable="false">
                                <template x-for="p in pins" :key="p.eid">
                                    <div class="mm-pin" :class="{ 'mm-sel': sel && sel.eid === p.eid, 'mm-drag': drag && drag.eid === p.eid }"
                                        :style="'left:' + p.x + '%;top:' + p.y + '%;background:' + hex(p.color)" :title="p.tenant + (p.unit ? ' - ' + p.unit : '')"
                                        @pointerdown.stop.prevent="dragStart($event, p)" @pointermove="dragMove($event)" @pointerup="dragEnd($event)" @click.stop></div>
                                </template>
                                <template x-if="sel">
                                    <div class="mm-tag" :style="'left:' + sel.x + '%;top:' + sel.y + '%'" x-text="sel.tenant + (sel.unit ? ' - ' + sel.unit : '')"></div>
                                </template>
                                <div x-show="pend" class="mm-pend" :style="pend ? 'left:' + pend.x + '%;top:' + pend.y + '%' : ''"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- side panel --}}
                <div class="space-y-3" x-show="map" x-cloak>
                    {{-- new pin --}}
                    <div x-show="pend" class="rounded-xl border border-blue-200 bg-blue-50/50 p-3 dark:border-blue-500/30 dark:bg-blue-500/5">
                        <p class="{{ $caption }} mb-2">Pin baru</p>
                        <input type="text" x-model="q" @input.debounce.300ms="searchTenants()" placeholder="Cari tenant / unit…"
                            class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <div class="mt-2 max-h-48 overflow-y-auto rounded-lg border border-gray-200 bg-white dark:border-white/10 dark:bg-white/5">
                            <template x-for="t in results" :key="t.id">
                                <button type="button" @click="pick(t)" :class="pend && pend.tenant && pend.tenant.id === t.id ? 'bg-blue-50 dark:bg-blue-500/10' : ''"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-gray-100 dark:hover:bg-white/5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="'background:' + hex(t.color)"></span><span class="truncate" x-text="t.text"></span>
                                </button>
                            </template>
                            <p x-show="!results.length" class="px-3 py-3 text-xs text-gray-500" x-text="searching ? 'Mencari…' : 'Tidak ada tenant.'"></p>
                        </div>
                        <p class="{{ $caption }} mb-1.5 mt-3">Warna</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="c in colors" :key="c.key">
                                <button type="button" @click="pend.color = c.key" :title="c.label" class="h-7 w-7 rounded-full border-2 border-white shadow ring-offset-1"
                                    :class="pend && pend.color === c.key ? 'ring-2 ring-blue-600' : ''" :style="'background:' + c.hex"></button>
                            </template>
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button type="button" @click="savePin()" :disabled="!pend || !pend.tenant || busy" class="h-9 flex-1 rounded-lg bg-blue-600 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">Simpan Pin</button>
                            <button type="button" @click="cancelPend()" class="{{ $btn }} h-9">Batal</button>
                        </div>
                    </div>

                    {{-- selected pin --}}
                    <div x-show="sel && !pend" class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                        <p class="{{ $caption }} mb-1">Pin terpilih</p>
                        <p class="break-words text-sm font-bold text-gray-900 dark:text-white" x-text="sel && sel.tenant"></p>
                        <p class="text-xs text-gray-500" x-text="sel && sel.unit ? 'Unit ' + sel.unit : ''"></p>
                        <p class="{{ $caption }} mb-1.5 mt-3">Warna</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="c in colors" :key="c.key">
                                <button type="button" @click="recolor(c.key)" :title="c.label" class="h-7 w-7 rounded-full border-2 border-white shadow"
                                    :class="sel && sel.color === c.key ? 'ring-2 ring-blue-600 ring-offset-1' : ''" :style="'background:' + c.hex"></button>
                            </template>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Seret pin di denah untuk memindahkan.</p>
                        <button type="button" @click="removePin()" class="mt-3 h-9 w-full rounded-lg border border-red-200 text-sm font-semibold text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:hover:bg-red-500/10">
                            <i class="fa-solid fa-trash mr-1"></i> Hapus Pin
                        </button>
                    </div>

                    {{-- pin list --}}
                    <div class="rounded-xl border border-gray-200 dark:border-white/10">
                        <div class="flex items-center justify-between border-b border-gray-100 px-3 py-2 dark:border-white/[0.06]">
                            <p class="{{ $caption }}">Daftar Pin</p>
                            <span class="text-xs font-semibold text-gray-500" x-text="pins.length"></span>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            <template x-for="p in pins" :key="p.eid">
                                <button type="button" @click="select(p, true)" :class="sel && sel.eid === p.eid ? 'bg-red-50 dark:bg-red-500/10' : ''"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-gray-100 dark:hover:bg-white/5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="'background:' + hex(p.color)"></span>
                                    <span class="truncate" x-text="p.tenant + (p.unit ? ' - ' + p.unit : '')"></span>
                                </button>
                            </template>
                            <p x-show="!pins.length" class="px-3 py-4 text-center text-xs text-gray-500">Belum ada pin. Klik “Tambah Pin”, lalu klik posisi tenant di denah.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function mallMap() {
            const csrf = '{{ csrf_token() }}';
            const U = {
                map: @json(route('tenantsupport.mallmap.map')),
                upload: @json(route('tenantsupport.mallmap.upload')),
                tenants: @json(route('tenantsupport.mallmap.tenants')),
                pin: @json(route('tenantsupport.mallmap.pin.store')),
                base: @json(url('tenant-support/mall-map')),
            };
            const json = async (url, opt = {}) => {
                const res = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(opt.json ? { 'Content-Type': 'application/json' } : {}), ...(opt.headers || {}) }, body: opt.json ? JSON.stringify(opt.json) : opt.body });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Terjadi kesalahan (' + res.status + ').');
                return data;
            };
            const clamp = v => Math.min(100, Math.max(0, Math.round(v * 100000) / 100000));

            return {
                colors: @json($colors),
                mallIds: @json($malls->pluck('id')->map(fn ($c) => (string) $c)->values()),
                floorsByMall: @json($floors),
                cpny: '', floor: '', map: null, pins: [], sel: null, pend: null, addMode: false,
                zoom: 1, loading: false, busy: false, q: '', results: [], searching: false, drag: null,

                get ready() { return !!(this.cpny && this.floor); },
                init() {
                    try { const s = JSON.parse(localStorage.getItem('mallmap2') || '{}'); this.cpny = this.mallIds.includes(s.cpny) ? s.cpny : ''; this.floor = (this.floorsByMall[this.cpny] || []).some(f => f.id === String(s.floor)) ? String(s.floor) : ''; } catch (e) {}
                    if (this.ready) this.load();
                },
                hex(k) { return (this.colors.find(c => c.key === k) || { hex: '#64748b' }).hex; },
                err(e) { alert(e.message || e); },

                async load() {
                    this.cancelPend(); this.sel = null; this.map = null; this.pins = []; this.zoom = 1;
                    if (!this.ready) return;
                    localStorage.setItem('mallmap2', JSON.stringify({ cpny: this.cpny, floor: this.floor }));
                    this.loading = true;
                    try { this.apply(await json(U.map + '?site_id=' + encodeURIComponent(this.cpny) + '&floor_id=' + this.floor)); }
                    catch (e) { this.err(e); } finally { this.loading = false; }
                },
                apply(d) { this.map = d.map; this.pins = d.pins; },

                async upload(ev) {
                    const file = ev.target.files[0]; ev.target.value = '';
                    if (!file || !this.ready) return;
                    if (this.map && !confirm('Ganti denah lantai ini? Pin yang sudah ada tetap dipertahankan.')) return;
                    const fd = new FormData(); fd.append('site_id', this.cpny); fd.append('floor_id', this.floor); fd.append('image', file);
                    this.busy = true;
                    try { this.apply(await json(U.upload, { method: 'POST', body: fd })); this.sel = null; }
                    catch (e) { this.err(e); } finally { this.busy = false; }
                },
                async removeMap() {
                    if (!this.map || !confirm('Hapus denah ini beserta semua pin-nya?')) return;
                    this.busy = true;
                    try { await json(U.base + '/map/' + this.map.eid, { method: 'DELETE' }); this.map = null; this.pins = []; this.sel = null; this.cancelPend(); }
                    catch (e) { this.err(e); } finally { this.busy = false; }
                },

                zoomBy(d) { this.zoom = Math.min(4, Math.max(0.5, Math.round((this.zoom + d) * 100) / 100)); },

                // add
                toggleAdd() { this.addMode = !this.addMode; if (!this.addMode) this.cancelPend(); this.sel = null; },
                pct(ev) {
                    const r = this.$refs.stage.getBoundingClientRect();
                    return { x: clamp((ev.clientX - r.left) / r.width * 100), y: clamp((ev.clientY - r.top) / r.height * 100) };
                },
                stageClick(ev) {
                    if (!this.addMode) { this.sel = null; return; }
                    const c = this.pct(ev);
                    this.pend = { ...c, tenant: null, color: 'VACANT' };
                    this.q = ''; this.searchTenants();
                },
                cancelPend() { this.pend = null; this.addMode = false; this.results = []; this.q = ''; },
                async searchTenants() {
                    this.searching = true;
                    try {
                        const p = new URLSearchParams({ site_id: this.cpny, floor_id: this.floor, q: this.q });
                        this.results = await json(U.tenants + '?' + p);
                    } catch (e) { this.results = []; } finally { this.searching = false; }
                },
                pick(t) { this.pend.tenant = t; this.pend.color = t.color; },
                async savePin() {
                    if (!this.pend || !this.pend.tenant) return;
                    this.busy = true;
                    try {
                        const p = await json(U.pin, { method: 'POST', json: { map: this.map.eid, tenantid: this.pend.tenant.id, x: this.pend.x, y: this.pend.y, color: this.pend.color } });
                        this.pins.push(p); this.sel = p; this.cancelPend();
                    } catch (e) { this.err(e); } finally { this.busy = false; }
                },

                // select / edit
                select(p, scroll) {
                    this.sel = p; this.cancelPend();
                    if (scroll) this.$nextTick(() => {
                        const vp = this.$refs.viewport, st = this.$refs.stage;
                        vp.scrollTo({ left: st.offsetWidth * p.x / 100 - vp.clientWidth / 2, top: st.offsetHeight * p.y / 100 - vp.clientHeight / 2, behavior: 'smooth' });
                    });
                },
                async recolor(color) {
                    if (!this.sel || this.sel.color === color) return;
                    const p = this.sel, old = p.color; p.color = color;
                    try { await json(U.base + '/pin/' + p.eid, { method: 'PUT', json: { x: p.x, y: p.y, color } }); }
                    catch (e) { p.color = old; this.err(e); }
                },
                async removePin() {
                    if (!this.sel || !confirm('Hapus pin ' + this.sel.tenant + '?')) return;
                    const p = this.sel;
                    try { await json(U.base + '/pin/' + p.eid, { method: 'DELETE' }); this.pins = this.pins.filter(x => x.eid !== p.eid); this.sel = null; }
                    catch (e) { this.err(e); }
                },

                // drag and drop
                dragStart(ev, p) {
                    this.select(p);
                    this.drag = { eid: p.eid, sx: ev.clientX, sy: ev.clientY, ox: p.x, oy: p.y, moved: false };
                    ev.currentTarget.setPointerCapture(ev.pointerId);
                },
                dragMove(ev) {
                    if (!this.drag) return;
                    if (!this.drag.moved && Math.hypot(ev.clientX - this.drag.sx, ev.clientY - this.drag.sy) < 4) return;
                    this.drag.moved = true;
                    const c = this.pct(ev), p = this.pins.find(x => x.eid === this.drag.eid);
                    if (p) { p.x = c.x; p.y = c.y; }
                },
                async dragEnd(ev) {
                    const d = this.drag; this.drag = null;
                    if (!d || !d.moved) return;
                    const p = this.pins.find(x => x.eid === d.eid);
                    try { await json(U.base + '/pin/' + p.eid, { method: 'PUT', json: { x: p.x, y: p.y, color: p.color } }); }
                    catch (e) { p.x = d.ox; p.y = d.oy; this.err(e); }
                },
            };
        }
    </script>
</x-app-layout>
