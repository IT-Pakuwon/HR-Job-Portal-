<x-app-layout>
    @php
        $field = 'h-10 w-full rounded-lg border border-gray-200 bg-white pl-9 pr-10 text-sm truncate text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
        $caption = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
        $btn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
    @endphp

    <style>
        .mm-pin { position: absolute; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 9999px; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(15,23,42,.45); cursor: grab; touch-action: none; transition: transform .12s; }
        .mm-pin.mm-fixed { cursor: pointer; }
        .mm-pin:hover { transform: scale(1.2); z-index: 5; }
        .mm-pin.mm-drag { cursor: grabbing; transform: scale(1.3); z-index: 10; }
        .mm-pin.mm-sel { outline: 3px solid #dc2626; outline-offset: 2px; z-index: 9; }
        .mm-pend { position: absolute; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 9999px; border: 2px dashed #2563eb; background: rgba(37,99,235,.18); z-index: 8; }
        .mm-tag { position: absolute; transform: translate(-50%, 0); margin-top: 14px; max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-radius: 6px; background: #0f172a; color: #fff; padding: 1px 6px; font-size: 11px; font-weight: 600; pointer-events: none; z-index: 11; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="mallMap()" x-init="init()">
        <div x-ref="card" :class="fs ? 'overflow-y-auto' : ''" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            {{-- confirmation popup (inside the card so it also shows in full screen) --}}
            <div x-show="dlg" x-cloak x-transition.opacity @keydown.escape.window="dlg && answer(false)" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4">
                <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl dark:bg-[#0f172a]" @click.outside="dlg && answer(false)">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" :class="dlg && dlg.danger ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'"><i class="fa-solid" :class="dlg && dlg.danger ? 'fa-trash' : 'fa-circle-question'"></i></span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="dlg && dlg.title"></p>
                            <p class="mt-1 break-words text-sm text-gray-500 dark:text-gray-300" x-text="dlg && dlg.msg"></p>
                        </div>
                    </div>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" @click="answer(false)" class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">Cancel</button>
                        <button type="button" @click="answer(true)" class="inline-flex h-9 items-center rounded-lg px-4 text-sm font-semibold text-white" :class="dlg && dlg.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700'" x-text="dlg && dlg.ok"></button>
                    </div>
                </div>
            </div>
            <x-ts-list-header title="Mall Map" hint="Upload a floor plan for each floor and pin the tenants" icon="fa-map-location-dot">
                <div class="relative w-60">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-building"></i></span>
                    <select x-model="cpny" @change="floor = ''; load()" class="{{ $field }}" title="Mall">
                        <option value="">Select Mall</option>
                        @foreach ($malls as $mall)<option value="{{ $mall->id }}">{{ $mall->site_name }}</option>@endforeach
                    </select>
                </div>
                <div class="relative w-full sm:w-80" x-data="{ open: false, term: '' }" @click.outside="open = false" @keydown.escape="open = false">
                    <span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-layer-group"></i></span>
                    <button type="button" title="Floor" @click="open = !open; term = ''; if (open) $nextTick(() => $refs.floorSearch.focus())"
                        class="{{ $field }} relative flex items-center text-left" :class="!cpny ? 'opacity-60' : ''" :disabled="!cpny">
                        <span class="block truncate" :class="floor ? '' : 'text-gray-400'" x-text="((floorsByMall[cpny] || []).find(f => f.id === floor) || {}).name || 'Select Floor'"></span>
                        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400"></i>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity class="absolute left-0 right-0 z-30 mt-1 rounded-xl border border-gray-200 bg-white p-2 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
                        <input type="text" x-ref="floorSearch" x-model="term" placeholder="Search floor…" autocomplete="off"
                            class="mb-2 h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <div class="max-h-64 overflow-y-auto">
                            <template x-for="f in (floorsByMall[cpny] || []).filter(f => f.name.toLowerCase().includes(term.trim().toLowerCase()))" :key="f.id">
                                <button type="button" @click="floor = f.id; open = false; load()"
                                    :class="f.id === floor ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/10' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5'"
                                    class="block w-full truncate rounded-lg px-3 py-2 text-left text-sm" x-text="f.name"></button>
                            </template>
                            <p x-show="!(floorsByMall[cpny] || []).some(f => f.name.toLowerCase().includes(term.trim().toLowerCase()))" class="px-3 py-2 text-sm text-gray-400">No floor found</p>
                        </div>
                    </div>
                </div>
                <input type="file" x-ref="file" accept="image/png,image/jpeg,image/webp,application/pdf,.pdf" class="hidden" @change="upload($event)">
            </x-ts-list-header>

            {{-- legend --}}
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-gray-100 px-5 py-2.5 text-xs text-gray-600 dark:border-white/[0.06] dark:text-gray-300">
                <template x-for="c in colors" :key="c.key">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full" :style="'background:' + c.hex"></span><span x-text="c.label"></span></span>
                </template>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-red-600/20 ring-2 ring-red-600"></span>Selected Unit</span>
            </div>

            <div class="grid gap-4 p-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                {{-- canvas --}}
                <div class="min-w-0">
                    <div x-show="!ready" class="flex h-72 items-center justify-center rounded-xl border border-dashed border-gray-300 text-sm text-gray-500 dark:border-white/10">
                        Select a mall and a floor first.
                    </div>
                    <div x-show="ready && !map && !staged" x-cloak class="flex h-72 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-gray-300 text-sm text-gray-500 dark:border-white/10">
                        <i class="fa-regular fa-image text-3xl text-gray-300"></i>
                        <p x-text="loading ? 'Loading…' : 'No floor plan for this floor yet.'"></p>
                        <button type="button" x-show="!loading" @click="$refs.file.click()" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Upload Floor Plan</button>
                    </div>

                    <div x-show="map || staged" x-cloak>
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <template x-if="!staged">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="toggleAdd()" :disabled="busy || editing" :class="addMode ? 'bg-blue-600! text-white! border-blue-600!' : ''" class="{{ $btn }}">
                                        <i class="fa-solid fa-location-dot"></i> <span x-text="addMode ? 'Click on the plan…' : 'Add Pin'"></span>
                                    </button>
                                    <button type="button" @click="$refs.file.click()" :disabled="busy" class="{{ $btn }}"><i class="fa-solid fa-upload"></i> Replace Floor Plan</button>
                                    <button type="button" @click="removeMap()" :disabled="busy" class="{{ $btn }} text-red-600!" title="Delete the floor plan and its pins"><i class="fa-solid fa-trash"></i> Delete</button>
                                </div>
                            </template>
                            <template x-if="staged">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="max-w-xs truncate rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300" x-text="'Not saved: ' + staged.name"></span>
                                    <button type="button" @click="saveStaged()" :disabled="busy" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40"><i class="fa-solid fa-floppy-disk"></i> <span x-text="busy ? 'Saving…' : 'Save Floor Plan'"></span></button>
                                    <button type="button" @click="$refs.file.click()" :disabled="busy" class="{{ $btn }}"><i class="fa-solid fa-rotate"></i> Choose Another</button>
                                    <button type="button" @click="cancelStaged()" :disabled="busy" class="{{ $btn }}">Cancel</button>
                                    <span class="text-xs text-gray-500">Save the floor plan before adding pins.</span>
                                </div>
                            </template>
                            <div class="ml-auto flex items-center gap-1">
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(-0.25)" title="Zoom out"><i class="fa-solid fa-minus"></i></button>
                                <span class="w-14 text-center text-sm font-semibold text-gray-700 dark:text-gray-200" x-text="Math.round(zoom * 100) + '%'"></span>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(0.25)" title="Zoom in"><i class="fa-solid fa-plus"></i></button>
                                <button type="button" class="{{ $btn }}" @click="fit()" title="Fit to screen">Fit</button>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="toggleFs()" :title="fs ? 'Exit full screen' : 'Full screen'"><i class="fa-solid" :class="fs ? 'fa-compress' : 'fa-expand'"></i></button>
                            </div>
                        </div>
                        <div x-ref="viewport" class="relative h-[70vh] overflow-auto rounded-xl border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"
                            @wheel.ctrl.prevent="zoomBy($event.deltaY < 0 ? 0.15 : -0.15)">
                            <div x-ref="stage" class="relative mx-auto select-none" :style="'width:' + (zoom * 100) + '%'" :class="addMode ? 'cursor-crosshair' : ''" @click="stageClick($event)">
                                <img x-ref="img" @load="fit()" :src="staged ? staged.url : (map && map.url)" alt="Mall map" class="block w-full" draggable="false">
                                <template x-for="p in (staged ? [] : pins)" :key="p.eid">
                                    <div class="mm-pin" :class="{ 'mm-sel': sel && sel.eid === p.eid, 'mm-drag': drag && drag.eid === p.eid, 'mm-fixed': !(editing && sel && sel.eid === p.eid) }"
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
                <div class="space-y-3" x-show="map && !staged" x-cloak>
                    {{-- new pin --}}
                    <div x-show="pend" class="rounded-xl border border-blue-200 bg-blue-50/50 p-3 dark:border-blue-500/30 dark:bg-blue-500/5">
                        <p class="{{ $caption }} mb-2">New pin</p>
                        <input type="text" x-model="q" @input.debounce.300ms="searchTenants()" placeholder="Search tenant / unit…"
                            class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <div class="mt-2 max-h-48 overflow-y-auto rounded-lg border border-gray-200 bg-white dark:border-white/10 dark:bg-white/5">
                            <template x-for="t in results" :key="t.id">
                                <button type="button" @click="pick(t)" :class="pend && pend.tenant && pend.tenant.id === t.id ? 'bg-blue-50 dark:bg-blue-500/10' : ''"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-gray-100 dark:hover:bg-white/5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="'background:' + hex(t.color)"></span><span class="truncate" x-text="t.text"></span>
                                </button>
                            </template>
                            <p x-show="!results.length" class="px-3 py-3 text-xs text-gray-500" x-text="searching ? 'Searching…' : 'No tenants found.'"></p>
                        </div>
                        <p class="{{ $caption }} mb-1.5 mt-3">Colour</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="c in colors" :key="c.key">
                                <button type="button" @click="pend.color = c.key" :title="c.label" class="h-7 w-7 rounded-full border-2 border-white shadow ring-offset-1"
                                    :class="pend && pend.color === c.key ? 'ring-2 ring-blue-600' : ''" :style="'background:' + c.hex"></button>
                            </template>
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button type="button" @click="savePin()" :disabled="!pend || !pend.tenant || busy" class="h-9 flex-1 rounded-lg bg-blue-600 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">Save Pin</button>
                            <button type="button" @click="cancelPend()" class="{{ $btn }} h-9">Cancel</button>
                        </div>
                    </div>

                    {{-- selected pin --}}
                    <div x-show="sel && !pend" x-cloak class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between gap-2 px-4 pt-3">
                            <p class="{{ $caption }}">Selected pin <span x-show="dirty" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[0.625rem] font-semibold normal-case tracking-normal text-amber-700">Unsaved</span></p>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-0.5 text-[0.6875rem] font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                <span class="h-2 w-2 rounded-full" :style="'background:' + (sel ? hex(sel.color) : '#64748b')"></span>
                                <span x-text="sel ? ((colors.find(c => c.key === sel.color) || {}).label || '') : ''"></span>
                            </span>
                        </div>
                        <div class="px-4 pb-3 pt-2">
                            <p class="break-words text-base font-semibold leading-snug text-gray-900 dark:text-white" x-text="sel && sel.tenant"></p>
                            <p class="mt-0.5 text-xs text-gray-500" x-show="sel && sel.unit" x-text="sel && sel.unit ? 'Unit ' + sel.unit : ''"></p>
                        </div>

                        <div x-show="editing" x-cloak class="border-t border-gray-100 bg-blue-50/50 px-4 py-3 dark:border-white/[0.06] dark:bg-blue-500/5">
                            <p class="{{ $caption }} mb-2">Colour</p>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="c in colors" :key="c.key">
                                    <button type="button" @click="recolor(c.key)" :title="c.label" class="h-7 w-7 rounded-full border-2 border-white shadow-sm transition hover:scale-110"
                                        :class="sel && sel.color === c.key ? 'ring-2 ring-blue-600 ring-offset-1' : ''" :style="'background:' + c.hex"></button>
                                </template>
                            </div>
                            <p class="mt-2.5 text-xs text-blue-700 dark:text-blue-300"><i class="fa-solid fa-arrows-up-down-left-right mr-1"></i>Drag the pin on the plan, then click Save to lock it.</p>
                        </div>

                        <div class="flex items-center gap-2 border-t border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                            <button type="button" x-show="!editing" @click="askEdit()" class="{{ $btn }} h-9 flex-1"><i class="fa-solid fa-pen"></i> Edit</button>
                            <template x-if="editing">
                                <div class="flex flex-1 items-center gap-2">
                                    <button type="button" @click="saveEdit()" :disabled="busy" class="inline-flex h-9 flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">
                                        <i class="fa-solid fa-floppy-disk"></i> <span x-text="busy ? 'Saving…' : 'Save'"></span>
                                    </button>
                                    <button type="button" @click="revertEdit()" :disabled="busy" class="{{ $btn }} h-9">Cancel</button>
                                </div>
                            </template>
                            <button type="button" @click="removePin()" :disabled="editing || busy" title="Delete pin" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 text-red-600 transition hover:bg-red-50 disabled:opacity-40 dark:border-red-500/30 dark:hover:bg-red-500/10">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>

                    {{-- pin list --}}
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between px-4 py-2.5">
                            <p class="{{ $caption }}">Pin List</p>
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300" x-text="pins.length"></span>
                        </div>
                        <div class="max-h-96 divide-y divide-gray-100 overflow-y-auto border-t border-gray-100 dark:divide-white/[0.06] dark:border-white/[0.06]">
                            <template x-for="p in pins" :key="p.eid">
                                <button type="button" @click="select(p, true)"
                                    :class="sel && sel.eid === p.eid ? 'border-l-blue-600 bg-blue-50/60 dark:bg-blue-500/10' : 'border-l-transparent hover:bg-gray-50 dark:hover:bg-white/5'"
                                    class="flex w-full items-center gap-3 border-l-[3px] px-4 py-2.5 text-left">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="'background:' + hex(p.color)"></span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-gray-900 dark:text-gray-100" x-text="p.tenant"></span>
                                        <span class="block truncate text-xs text-gray-500" x-show="p.unit" x-text="p.unit"></span>
                                    </span>
                                </button>
                            </template>
                            <p x-show="!pins.length" class="px-4 py-6 text-center text-xs text-gray-500">No pins yet. Click “Add Pin”, then click the tenant’s position on the plan.</p>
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
                zoom: 1, loading: false, busy: false, q: '', results: [], searching: false, dlg: null, editing: false, editOrig: null, staged: null, fs: false, drag: null,

                get ready() { return !!(this.cpny && this.floor); },
                init() {
                    window.addEventListener('resize', () => this.fit());
                    this.$watch('sel', () => { if (this.editing && (!this.sel || this.sel.eid !== this.editOrig.eid)) this.revertEdit(); });
                    document.addEventListener('fullscreenchange', () => { this.fs = !!document.fullscreenElement; setTimeout(() => this.fit(), 150); });
                    try { const s = JSON.parse(localStorage.getItem('mallmap2') || '{}'); this.cpny = this.mallIds.includes(s.cpny) ? s.cpny : ''; this.floor = (this.floorsByMall[this.cpny] || []).some(f => f.id === String(s.floor)) ? String(s.floor) : ''; } catch (e) {}
                    if (this.ready) this.load();
                },
                /** Zoom is the picture width in percent of the viewport; Fit = the whole picture visible, so the height decides when it is the tighter side. */
                fit() {
                    const img = this.$refs.img, vp = this.$refs.viewport;
                    if (vp) { vp.style.height = Math.max(320, window.innerHeight - (vp.getBoundingClientRect().top + window.scrollY) - 20) + 'px'; }
                    if (!img || !vp || !img.naturalWidth || !vp.clientWidth) { this.zoom = 1; return; }
                    const ratio = img.naturalHeight / img.naturalWidth;
                    this.zoom = Math.max(0.1, Math.min(1, (vp.clientHeight - 4) / (vp.clientWidth * ratio)));
                    vp.scrollTo(0, 0);
                },
                ask(o) { return new Promise(res => { this.dlg = { ...o, resolve: res }; }); },
                answer(v) { const d = this.dlg; this.dlg = null; if (d) d.resolve(v); },
                get dirty() { const o = this.editOrig, p = this.sel; return !!(this.editing && o && p && (p.x !== o.x || p.y !== o.y || p.color !== o.color)); },
                async askEdit() {
                    if (this.editing || !this.sel) return;
                    if (await this.ask({ title: 'Edit this pin?', msg: 'You will be able to move ' + this.sel.tenant + ' on the plan and change its colour. Nothing is kept until you click Save.', ok: 'Edit' })) {
                        this.editOrig = { eid: this.sel.eid, x: this.sel.x, y: this.sel.y, color: this.sel.color }; this.editing = true;
                    }
                },
                revertEdit() {
                    const o = this.editOrig, p = o && this.pins.find(x => x.eid === o.eid);
                    if (p) { p.x = o.x; p.y = o.y; p.color = o.color; }
                    this.editing = false; this.editOrig = null;
                },
                async saveEdit() {
                    const p = this.sel; if (!this.editing || !p) return;
                    this.busy = true;
                    try { await json(U.base + '/pin/' + p.eid, { method: 'PUT', json: { x: p.x, y: p.y, color: p.color } }); this.editing = false; this.editOrig = null; }
                    catch (e) { this.err(e); } finally { this.busy = false; }
                },
                hex(k) { return (this.colors.find(c => c.key === k) || { hex: '#64748b' }).hex; },
                err(e) { alert(e.message || e); },

                async load() {
                    this.dropStaged(); this.cancelPend(); this.sel = null; this.map = null; this.pins = []; this.zoom = 1;
                    if (!this.ready) return;
                    localStorage.setItem('mallmap2', JSON.stringify({ cpny: this.cpny, floor: this.floor }));
                    this.loading = true;
                    try { this.apply(await json(U.map + '?site_id=' + encodeURIComponent(this.cpny) + '&floor_id=' + this.floor)); }
                    catch (e) { this.err(e); } finally { this.loading = false; }
                },
                apply(d) { this.map = d.map; this.pins = d.pins; },

                /** A PDF is drawn to a PNG in the browser (pdf.js, same CDN as the PDF viewer); pins are in percent so they follow the picture. */
                async pdfToPng(file) {
                    const BASE = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38';
                    const pdfjs = await import(BASE + '/legacy/build/pdf.min.mjs');
                    pdfjs.GlobalWorkerOptions.workerSrc = BASE + '/legacy/build/pdf.worker.min.mjs';
                    const pdf = await pdfjs.getDocument({ data: await file.arrayBuffer() }).promise;
                    let n = 1;
                    if (pdf.numPages > 1) {
                        n = parseInt(prompt('This PDF has ' + pdf.numPages + ' pages. Which page should be used as the floor plan?', '1'), 10);
                        if (!n || n < 1 || n > pdf.numPages) return null;
                    }
                    const page = await pdf.getPage(n);
                    const base = page.getViewport({ scale: 1 });
                    const view = page.getViewport({ scale: Math.min(4, 3000 / base.width) });
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(view.width); canvas.height = Math.round(view.height);
                    const ctx = canvas.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
                    await page.render({ canvasContext: ctx, viewport: view }).promise;
                    const blob = await new Promise(r => canvas.toBlob(r, 'image/png'));
                    return new File([blob], file.name.replace(/\.pdf$/i, '') + '.png', { type: 'image/png' });
                },
                /** Picking a file only previews it; nothing is stored until "Save Floor Plan". */
                async upload(ev) {
                    let file = ev.target.files[0]; ev.target.value = '';
                    if (!file || !this.ready) return;
                    this.busy = true;
                    try {
                        if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) { file = await this.pdfToPng(file); if (!file) return; }
                        this.dropStaged(); this.cancelPend(); this.sel = null; this.zoom = 1;
                        this.staged = { file, name: file.name, url: URL.createObjectURL(file) };
                    } catch (e) { this.err(e); } finally { this.busy = false; }
                },
                dropStaged() { if (this.staged) URL.revokeObjectURL(this.staged.url); this.staged = null; },
                cancelStaged() { this.dropStaged(); },
                async saveStaged() {
                    if (!this.staged || !this.ready) return;
                    if (this.map && !(await this.ask({ title: 'Replace floor plan?', msg: 'The current floor plan of this floor will be replaced. Existing pins are kept.', ok: 'Replace' }))) return;
                    const fd = new FormData(); fd.append('site_id', this.cpny); fd.append('floor_id', this.floor); fd.append('image', this.staged.file);
                    this.busy = true;
                    try { this.apply(await json(U.upload, { method: 'POST', body: fd })); this.dropStaged(); this.sel = null; }
                    catch (e) { this.err(e); } finally { this.busy = false; }
                },
                toggleFs() { if (document.fullscreenElement) document.exitFullscreen(); else this.$refs.card.requestFullscreen().catch(e => this.err(e)); },
                async removeMap() {
                    if (!this.map || !(await this.ask({ title: 'Delete floor plan?', msg: 'The floor plan and all its pins will be deleted.', ok: 'Delete', danger: true }))) return;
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
                    if (this.staged || this.editing) return;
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
                    if (this.editing && (!this.sel || this.sel.eid !== p.eid)) return; // finish (Save / Cancel) the edit first
                    this.sel = p; this.cancelPend();
                    if (scroll) this.$nextTick(() => {
                        const vp = this.$refs.viewport, st = this.$refs.stage;
                        vp.scrollTo({ left: st.offsetWidth * p.x / 100 - vp.clientWidth / 2, top: st.offsetHeight * p.y / 100 - vp.clientHeight / 2, behavior: 'smooth' });
                    });
                },
                recolor(color) { if (this.editing && this.sel) this.sel.color = color; },
                async removePin() {
                    if (!this.sel || !(await this.ask({ title: 'Delete pin?', msg: 'The pin of ' + this.sel.tenant + ' will be removed from this map.', ok: 'Delete', danger: true }))) return;
                    const p = this.sel;
                    try { await json(U.base + '/pin/' + p.eid, { method: 'DELETE' }); this.pins = this.pins.filter(x => x.eid !== p.eid); this.sel = null; }
                    catch (e) { this.err(e); }
                },

                // drag and drop
                dragStart(ev, p) {
                    if (!this.editing) { this.select(p); return; } // pins only move in edit mode
                    if (!this.sel || this.sel.eid !== p.eid) return;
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
                dragEnd(ev) { this.drag = null; }, // the new position is only kept by Save
            };
        }
    </script>
</x-app-layout>
