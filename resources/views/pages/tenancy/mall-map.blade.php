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
            <div x-show="!viewOnly" class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-gray-100 px-5 py-2.5 text-xs text-gray-600 dark:border-white/[0.06] dark:text-gray-300">
                <template x-for="c in colors" :key="c.key">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full" :style="'background:' + c.hex"></span><span x-text="c.label"></span></span>
                </template>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-red-600/20 ring-2 ring-red-600"></span>Selected Unit</span>
                <span class="ml-auto inline-flex items-center gap-2">
                    <select x-model="statusF" class="h-7 rounded-md border border-gray-300 bg-white px-2 text-xs dark:border-white/10 dark:bg-white/5"><option value="">All status</option><template x-for="c in colors" :key="c.key"><option :value="c.key" x-text="c.label"></option></template></select>
                    <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-red-700 dark:text-red-300"><input type="checkbox" x-model="lateOnly" class="rounded border-gray-300">No report 2+ days</label>
                </span>
            </div>

            <div class="grid gap-4 p-4" :class="viewOnly ? '' : 'lg:grid-cols-[minmax(0,1fr)_20rem]'">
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
                            <template x-if="!staged && !viewOnly">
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
                                <button type="button" x-show="!staged" @click="toggleView()" :class="viewOnly ? 'bg-blue-600! text-white! border-blue-600!' : ''" class="{{ $btn }}" :title="viewOnly ? 'Back to the pins and editing' : 'Show the floor plan without pins'"><i class="fa-solid" :class="viewOnly ? 'fa-pen' : 'fa-eye'"></i> <span x-text="viewOnly ? 'Show Pins' : 'View Map'"></span></button>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(-0.25)" title="Zoom out"><i class="fa-solid fa-minus"></i></button>
                                <span class="w-14 text-center text-sm font-semibold text-gray-700 dark:text-gray-200" x-text="Math.round(zoom * 100) + '%'"></span>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="zoomBy(0.25)" title="Zoom in"><i class="fa-solid fa-plus"></i></button>
                                <button type="button" class="{{ $btn }}" @click="fit()" title="Fit to screen">Fit</button>
                                <button type="button" class="{{ $btn }} w-10 px-0!" @click="toggleFs()" :title="fs ? 'Exit full screen' : 'Full screen'"><i class="fa-solid" :class="fs ? 'fa-compress' : 'fa-expand'"></i></button>
                            </div>
                        </div>
                        <div x-ref="viewport" class="relative h-[70vh] overflow-auto rounded-xl border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"
                            @wheel.prevent="wheelZoom($event)" @pointerdown="panStart($event)" @pointermove="panMove($event)" @pointerup="panEnd($event)" @pointercancel="panEnd($event)">
                            <div x-ref="stage" class="relative mx-auto select-none" :style="'width:' + (zoom * 100) + '%'" :class="addMode ? 'cursor-crosshair' : (editing ? '' : (pan && pan.moved ? 'cursor-grabbing' : 'cursor-grab'))" @click="stageClick($event)">
                                <img x-ref="img" @load="fit()" :src="staged ? staged.url : (map && map.url)" alt="Mall map" class="block w-full" draggable="false">
                                <template x-for="p in (staged || viewOnly ? [] : pins)" :key="p.eid">
                                    <div class="mm-pin" :class="{ 'opacity-20': !vis(p), 'mm-sel': sel && sel.eid === p.eid, 'mm-drag': drag && drag.eid === p.eid, 'mm-fixed': !(editing && sel && sel.eid === p.eid) }"
                                        :style="'left:' + p.x + '%;top:' + p.y + '%;background:' + hex(p.color)" :title="p.tenant + (p.unit ? ' - ' + p.unit : '') + (p.fo ? ' · ' + (p.fo.progress == null ? 'no report yet' : p.fo.progress + '%') + (p.fo.late ? ' · LATE' : '') : '')"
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
                <div class="space-y-3" x-show="map && !staged && !viewOnly" x-cloak>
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
                        <p class="mt-3 flex items-center gap-2 text-xs text-gray-500"><span class="h-3 w-3 shrink-0 rounded-full" :style="'background:' + hex(pend && pend.color)"></span>The pin colour follows the tenant's status (Master Tenant).</p>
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
                            <p class="mt-0.5 text-xs text-gray-500" x-show="sel && sel.info" x-text="sel && sel.info ? [sel.info.unit, sel.info.floor && ('Floor ' + sel.info.floor)].filter(Boolean).join(' · ') : ''"></p>
                            <p x-show="sel && sel.info && sel.info.warned" x-cloak class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 text-[0.6875rem] font-semibold text-red-700 dark:bg-red-500/10 dark:text-red-300"><i class="fa-solid fa-triangle-exclamation"></i> Tenant has a warning</p>
                            <dl class="mt-3 divide-y divide-gray-100 border-t border-gray-100 text-xs dark:divide-white/[0.06] dark:border-white/[0.06]">
                                <template x-for="r in selRows" :key="r[0]">
                                    <div class="flex items-start justify-between gap-3 py-1.5">
                                        <dt class="shrink-0 text-gray-500" x-text="r[0]"></dt>
                                        <dd class="break-words text-right font-medium text-gray-900 dark:text-gray-100" x-text="r[1]"></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>

                        <div x-show="!editing && sel && sel.info" x-cloak class="flex gap-2 border-t border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                            @if ($canUnit ?? false)
                            <a href="#" @click.prevent="openSheet('unit')" class="{{ $btn }} h-9 flex-1"><i class="fa-solid fa-door-open"></i> View Unit</a>
                            @endif
                            @if ($canTenant ?? false)
                            <a href="#" @click.prevent="openSheet('tenant')" class="{{ $btn }} h-9 flex-1"><i class="fa-solid fa-store"></i> View Tenant</a>
                            @endif
                        </div>

                        <div x-show="editing" x-cloak class="border-t border-gray-100 bg-blue-50/50 px-4 py-3 dark:border-white/[0.06] dark:bg-blue-500/5">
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
                            <template x-for="p in pins.filter(vis)" :key="p.eid">
                                <button type="button" @click="select(p, true)"
                                    :class="sel && sel.eid === p.eid ? 'border-l-blue-600 bg-blue-50/60 dark:bg-blue-500/10' : 'border-l-transparent hover:bg-gray-50 dark:hover:bg-white/5'"
                                    class="flex w-full items-center gap-3 border-l-[3px] px-4 py-2.5 text-left">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="'background:' + hex(p.color)"></span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-gray-900 dark:text-gray-100" x-text="p.tenant"></span>
                                        <span class="block truncate text-xs text-gray-500" x-show="p.unit" x-text="p.unit"></span>
                                        <span x-show="p.fo" class="mt-0.5 flex items-center gap-1.5 text-[0.6875rem] font-semibold"><span class="text-blue-700 dark:text-blue-300" x-text="p.fo && p.fo.progress != null ? p.fo.progress + '%' : 'No report'"></span><span x-show="p.fo && p.fo.late" class="rounded-full bg-red-50 px-1.5 py-0.5 text-red-700">Late</span></span>
                                    </span>
                                </button>
                            </template>
                            <p x-show="!pins.length" class="px-4 py-6 text-center text-xs text-gray-500">No pins yet. Click “Add Pin”, then click the tenant’s position on the plan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Unit and tenant data of the selected pin: read from one light endpoint, editable in place (no Master Data page, no modal) --}}
        <div x-show="sheet.open" x-cloak @keydown.escape.window="!dlg && requestClose()" x-effect="document.documentElement.style.overflow = sheet.open ? 'hidden' : ''" class="fixed inset-0 z-[60]">
            <div class="absolute inset-0 bg-black/30" x-show="sheet.open" x-transition.opacity @click="requestClose()"></div>
            <aside class="absolute inset-y-0 right-0 flex h-full w-full max-w-[640px] flex-col bg-white shadow-2xl dark:bg-[#0f172a]"
                x-show="sheet.open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
                <div class="shrink-0 px-5 pb-3 pt-4">
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-lg font-semibold leading-tight text-gray-900 dark:text-white" x-text="sheet.data ? sheet.data.name : (sel ? sel.tenant : '')"></p>
                            <p class="mt-0.5 truncate text-xs text-gray-500" x-text="sheet.data ? sheet.data.subtitle : ''"></p>
                        </div>
                        <button type="button" x-show="sheetPart && canEditSheet && !sheet.editing" @click="startEdit()" :title="'Edit ' + sheet.tab" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"><i class="fa-solid fa-pen text-[10px]"></i> Edit</button>
                        <button type="button" @click="requestClose()" title="Close (Esc)" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <span x-show="sheet.data && sheet.data.status" class="mt-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :style="'background:' + hex(sheet.data ? sheet.data.color : '') + '1f;color:' + hex(sheet.data ? sheet.data.color : '')">
                        <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + hex(sheet.data ? sheet.data.color : '')"></span><span x-text="sheet.data ? sheet.data.status : ''"></span>
                    </span>
                    <div x-show="sheetPart && sheetPart.kpis && !sheet.editing" class="mt-3 grid grid-cols-3 gap-2">
                        <template x-for="k in (sheetPart && sheetPart.kpis) || []" :key="k[0]">
                            <div class="min-w-0 rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                                <p class="text-[10px] font-medium uppercase tracking-wide text-gray-400" x-text="k[0]"></p>
                                <p class="truncate text-sm font-semibold" :class="k[1] === '-' ? 'text-gray-300' : 'text-gray-900 dark:text-white'" x-text="k[1]"></p>
                            </div>
                        </template>
                    </div>
                </div>
                <div x-show="sheet.data && sheet.data.unit && sheet.data.tenant" class="flex shrink-0 border-b border-gray-100 px-5 dark:border-white/[0.06]">
                    <button type="button" @click="switchTab('unit')" :class="sheet.tab === 'unit' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'" class="-mb-px flex-1 border-b-2 py-2.5 text-sm font-medium transition"><i class="fa-solid fa-door-open mr-1.5 text-xs"></i>Unit</button>
                    <button type="button" @click="switchTab('tenant')" :class="sheet.tab === 'tenant' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'" class="-mb-px flex-1 border-b-2 py-2.5 text-sm font-medium transition"><i class="fa-solid fa-store mr-1.5 text-xs"></i>Tenant</button>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-4">
                    <p x-show="sheet.loading" class="py-10 text-center text-sm text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Loading…</p>
                    <p x-show="sheet.err" x-text="sheet.err" class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
                    <p x-show="sheet.data && !sheet.loading && !sheetPart" class="py-10 text-center text-sm text-gray-500" x-text="'No ' + sheet.tab + ' data for this pin.'"></p>

                    {{-- view: filled rows only, empty ones on request; a section folds by its heading --}}
                    <template x-if="sheetPart && !sheet.editing">
                        <div class="space-y-3 pb-2">
                            <template x-for="g in sheetPart.groups" :key="g.title">
                                <section class="rounded-xl border border-gray-100 dark:border-white/[0.06]">
                                    <button type="button" @click="sheet.fold[g.title] = !sheet.fold[g.title]" class="flex w-full items-center justify-between px-4 py-2.5 text-left">
                                        <span class="text-xs font-semibold uppercase tracking-wide text-gray-500" x-text="g.title"></span>
                                        <span class="flex items-center gap-2 text-[11px] text-gray-400">
                                            <span x-show="!rowsOf(g).length">empty</span>
                                            <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="sheet.fold[g.title] ? '-rotate-90' : ''"></i>
                                        </span>
                                    </button>
                                    <div x-show="!sheet.fold[g.title]" class="border-t border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                                        <p x-show="!rowsOf(g).length" class="text-xs text-gray-400">Nothing filled in yet.</p>
                                        <dl :class="g.grid ? 'grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3' : 'space-y-2.5'" class="text-sm">
                                            <template x-for="(r, i) in rowsOf(g)" :key="i">
                                                <div :class="g.grid ? 'min-w-0' : 'flex items-start justify-between gap-4'">
                                                    <dt class="text-xs text-gray-500" :class="g.grid ? '' : 'shrink-0 pt-px'" x-text="r[0]"></dt>
                                                    <dd class="min-w-0 break-words font-medium" :class="[g.grid ? 'mt-0.5' : 'text-right', r[1] === '-' ? 'text-gray-300 dark:text-gray-600' : 'text-gray-900 dark:text-gray-100']">
                                                        <a x-show="r[2]" :href="r[2]" class="text-blue-600 hover:underline" x-text="r[1]"></a>
                                                        <span x-show="!r[2]" x-text="r[1]"></span>
                                                    </dd>
                                                </div>
                                            </template>
                                        </dl>
                                    </div>
                                </section>
                            </template>
                            <button type="button" x-show="emptyCount" @click="sheet.showEmpty = !sheet.showEmpty" class="w-full rounded-lg py-2 text-xs font-medium text-gray-500 hover:bg-gray-50 dark:hover:bg-white/5">
                                <span x-text="sheet.showEmpty ? 'Hide empty fields' : 'Show ' + emptyCount + ' empty fields'"></span>
                            </button>
                        </div>
                    </template>

                    {{-- edit: the values come from the master record; fixed identity on top, then the editable sections --}}
                    <template x-if="sheet.editing && sheet.form">
                        <div class="space-y-4 pb-2">
                            <div class="flex items-center gap-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                                <i class="fa-solid fa-pen-to-square"></i>
                                <span>Editing <b x-text="sheet.tab"></b> data. It is saved to Master <span x-text="sheet.tab === 'unit' ? 'Unit' : 'Tenant'"></span>.</span>
                            </div>
                            <template x-for="g in editGroups" :key="g.title">
                                <section class="rounded-xl border border-gray-100 p-4 dark:border-white/[0.06]">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500" x-text="g.title"></p>
                                    <p x-show="g.hint" class="mt-0.5 text-xs text-gray-400" x-text="g.hint"></p>
                                    <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-3.5">
                                        <template x-for="f in g.fields" :key="f.k">
                                            <label :class="f.wide ? 'col-span-2' : ''" class="block">
                                                <span class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400"><span x-text="f.label"></span><span x-show="f.req" class="text-red-500"> *</span></span>
                                                <div x-show="f.opts" class="relative">
                                                    <select :value="getF(f)" @change="setF(f, $event.target.value)" class="block h-10 w-full rounded-lg border border-gray-200 bg-gray-50/60 px-3 py-2 text-sm text-gray-900 placeholder-gray-300 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/10 dark:bg-white/5 dark:text-gray-100 h-10 cursor-pointer appearance-none pr-9" :class="[sheet.errors[f.k] ? 'border-red-400' : '', getF(f) ? '' : 'text-gray-400']">
                                                        <option value="">Select…</option>
                                                        <template x-for="o in optsOf(f)" :key="o"><option :value="o" :selected="o === getF(f)" x-text="o" class="text-gray-900"></option></template>
                                                    </select>
                                                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400"></i>
                                                </div>
                                                <textarea x-show="f.area" rows="3" :value="getF(f)" @input="setF(f, $event.target.value)" class="block w-full rounded-lg border border-gray-200 bg-gray-50/60 px-3 py-2 text-sm text-gray-900 placeholder-gray-300 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/10 dark:bg-white/5 dark:text-gray-100" :class="sheet.errors[f.k] ? 'border-red-400' : ''"></textarea>
                                                <div x-show="!f.opts && !f.area" class="relative">
                                                    <input :type="f.num ? 'number' : 'text'" :step="f.num ? 'any' : null" :min="f.num ? 0 : null" :placeholder="f.ph || ''" :value="getF(f)" @input="setF(f, $event.target.value)" class="block h-10 w-full rounded-lg border border-gray-200 bg-gray-50/60 px-3 py-2 text-sm text-gray-900 placeholder-gray-300 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/10 dark:bg-white/5 dark:text-gray-100" :class="[f.suf ? 'pr-14' : '', sheet.errors[f.k] ? 'border-red-400' : '']">
                                                    <span x-show="f.suf" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-400" x-text="f.suf"></span>
                                                </div>
                                                <span x-show="sheet.errors[f.k]" x-text="sheet.errors[f.k]" class="mt-1 block text-xs text-red-600"></span>
                                            </label>
                                        </template>
                                    </div>
                                </section>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- footer: only while editing --}}
                <div x-show="sheet.editing" class="flex shrink-0 flex-wrap items-center gap-2 border-t border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                    <p x-show="sheetDirty" class="w-full text-xs text-amber-600"><i class="fa-solid fa-circle text-[6px] align-middle"></i> Unsaved changes</p>
                    <button type="button" @click="saveSheet()" :disabled="sheet.saving || !sheetDirty" class="inline-flex h-9 flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">
                        <i class="fa-solid fa-floppy-disk"></i> <span x-text="sheet.saving ? 'Saving…' : 'Save changes'"></span>
                    </button>
                    <button type="button" @click="cancelEdit()" :disabled="sheet.saving" class="{{ $btn }} h-9">Cancel</button>
                </div>
            </aside>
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
                unit: @json(url('tenant-support/unit')),
                tenantEdit: @json(url('tenancy/master/tenants')),
                typeStatuses: @json(\App\Models\Tenancy\TsTenant::TYPE_STATUSES),
            };
            const json = async (url, opt = {}) => {
                const res = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(opt.json ? { 'Content-Type': 'application/json' } : {}), ...(opt.headers || {}) }, body: opt.json ? JSON.stringify(opt.json) : opt.body });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) { const er = new Error(data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Terjadi kesalahan (' + res.status + ').'); er.errors = Object.fromEntries(Object.entries(data.errors || {}).map(([k, v]) => [k.replace(/^detail\./, 'd.'), v[0]])); throw er; }
                return data;
            };
            const clamp = v => Math.min(100, Math.max(0, Math.round(v * 100000) / 100000));

            return {
                colors: @json($colors),
                mallIds: @json($malls->pluck('id')->map(fn ($c) => (string) $c)->values()),
                floorsByMall: @json($floors),
                statusF: '', lateOnly: false, cpny: '', floor: '', map: null, pins: [], sel: null, pend: null, addMode: false,
                zoom: 1, loading: false, busy: false, q: '', results: [], searching: false, dlg: null, editing: false, editOrig: null, staged: null, fs: false, viewOnly: false, drag: null, pan: null, panned: false, detailCache: {}, sheet: { open: false, tab: 'unit', loading: false, err: '', data: null, editing: false, saving: false, form: null, errors: {}, opts: {}, fold: {}, showEmpty: false },

                get ready() { return !!(this.cpny && this.floor); },
                init() {
                    window.addEventListener('resize', () => this.fit());
                    this.$watch('sel', () => { if (this.editing && (!this.sel || this.sel.eid !== this.editOrig.eid)) this.revertEdit(); });
                    document.addEventListener('fullscreenchange', () => { this.fs = !!document.fullscreenElement; setTimeout(() => this.fit(), 150); });
                    try { const s = JSON.parse(localStorage.getItem('mallmap2') || '{}'); this.cpny = this.mallIds.includes(s.cpny) ? s.cpny : ''; this.floor = (this.floorsByMall[this.cpny] || []).some(f => f.id === String(s.floor)) ? String(s.floor) : ''; } catch (e) {}
                    // the Unit / Tenant panel has its own address: /view/<pin>, /edit-tenant/<pin>, /edit-unit/<pin> (pin = hashid)
                    const deep = @json($deep ?? null);
                    this.$watch(() => this.urlFor(), u => { if (!this.urlLock && u !== location.pathname + location.search) history.pushState({}, '', u); });
                    window.addEventListener('popstate', () => this.applyUrl());
                    if (deep) { this.urlLock = true; this.cpny = deep.cpny; this.$nextTick(async () => { this.floor = deep.floor; await this.load(); await this.applyUrl(); this.urlLock = false; }); return; }
                    if (this.ready) this.load();
                },
                urlLock: false,
                /** The address that matches the panel: closed = the map, open = view, editing = edit-unit / edit-tenant. */
                urlFor() {
                    const base = new URL(U.base).pathname;
                    if (!this.sheet.open || !this.sel) return base;
                    if (this.sheet.editing) return base + '/edit-' + this.sheet.tab + '/' + this.sel.eid;
                    return base + '/view/' + this.sel.eid + (this.sheet.tab === 'tenant' ? '?tab=tenant' : '');
                },
                /** Opens the panel (and form) the address says; used for a link and for Back / Forward. */
                async applyUrl() {
                    const m = location.pathname.match(/\/mall-map\/(view|edit-tenant|edit-unit)\/([^/]+)/);
                    if (!m) { this.sheet.open = false; this.sheet.editing = false; return; }
                    const p = this.pins.find(x => x.eid === m[2]); if (!p) return;
                    const tab = m[1] === 'edit-tenant' ? 'tenant' : m[1] === 'edit-unit' ? 'unit' : (new URLSearchParams(location.search).get('tab') === 'tenant' ? 'tenant' : 'unit');
                    if (!this.sel || this.sel.eid !== p.eid) this.select(p, true);
                    if (!this.sheet.open) await this.openSheet(tab); else { this.sheet.tab = tab; this.sheet.editing = false; }
                    if (m[1] !== 'view' && this.canEditSheet && this.sheet.data) this.startEdit();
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
                /** Unit / tenant data of the selected pin: one request, shown in the right panel. */
                get sheetPart() { const d = this.sheet.data; return d ? d[this.sheet.tab] : null; },
                /** Rows of a section: the filled ones, or all of them on request. */
                rowsOf(g) { return this.sheet.showEmpty ? g.rows : g.rows.filter(r => r[1] !== '-'); },
                get emptyCount() { const part = this.sheet.data && this.sheet.data[this.sheet.tab]; return part ? part.groups.reduce((n, g) => n + g.rows.filter(r => r[1] === '-').length, 0) : 0; },
                get canEditSheet() { return this.sheet.tab === 'unit' ? {{ ($canUnit ?? false) ? 'true' : 'false' }} : {{ ($canTenant ?? false) ? 'true' : 'false' }}; },
                /** The detail of a pin is fetched once when the pin is selected (while the user reads the card); View Unit / View Tenant then open at once. */
                fetchDetail(p) {
                    const c = this.detailCache;
                    if (!c[p.eid]) c[p.eid] = json(U.base + '/pin/' + p.eid + '/detail').catch(e => { delete c[p.eid]; throw e; });
                    return c[p.eid];
                },
                async openSheet(tab) {
                    const p = this.sel; if (!p) return;
                    this.sheet = { open: true, tab, loading: true, err: '', data: null, editing: false, saving: false, form: null, errors: {}, opts: {}, fold: {}, showEmpty: false };
                    await this.loadSheet(p, tab);
                },
                async loadSheet(p, tab, fresh = false) {
                    try {
                        if (fresh) delete this.detailCache[p.eid];
                        const d = await this.fetchDetail(p);
                        if (!this.sheet.open) return;
                        this.sheet.data = d; this.sheet.tab = d[tab] ? tab : (tab === 'unit' ? 'tenant' : 'unit');
                    } catch (e) { this.sheet.err = e.message; } finally { this.sheet.loading = false; }
                },
                /** Leaving a form with unsaved changes (other tab, closing the panel) asks first. */
                async confirmDiscard(what) {
                    if (!this.sheet.editing) return true;
                    return this.ask({
                        title: 'Leave editing?',
                        msg: (this.sheetDirty ? 'You changed the ' + this.sheet.tab + ' data but did not save it. ' + what + ' will discard those changes.' : 'You are editing the ' + this.sheet.tab + ' data. ' + what + ' will close the edit form.'),
                        ok: this.sheetDirty ? 'Discard' : 'Leave', danger: this.sheetDirty,
                    });
                },
                async cancelEdit() { if (await this.confirmDiscard('Cancelling')) { this.sheet.editing = false; this.sheet.err = ''; } },
                async switchTab(t) {
                    if (this.sheet.saving || t === this.sheet.tab) return;
                    if (!(await this.confirmDiscard('Switching to the ' + t + ' tab'))) return;
                    this.sheet.tab = t; this.sheet.editing = false; this.sheet.err = '';
                },
                async requestClose() { if (this.sheet.saving) return; if (await this.confirmDiscard('Closing the panel')) this.closeSheet(); },
                /** The editable fields: unit = name, type, area and the technical facilities; tenant = name, PIC, lessee and company. */
                get editGroups() {
                    const n = (k, label, o = {}) => ({ k, label, ...o });
                    if (this.sheet.tab === 'unit') return [
                        { title: 'Unit', hint: 'Mall, floor code and unit code come from IFCA and cannot be changed.', fields: [
                            n('unitname', 'Unit name', { req: true }), n('floorname', 'Floor name', { req: true }), n('unittype', 'Unit type', { opts: 'types' }), n('unitsize', 'Area', { num: true, suf: 'm²' }),
                        ] },
                        { title: 'Electrical & air conditioning', fields: [
                            n('d.electric_watt', 'Electric', { num: true, suf: 'watt' }), n('d.ac_type', 'AC type', { opts: 'acTypes' }), n('d.ac_count', 'AC count', { ph: 'e.g. 2' }),
                            n('d.exhaust_cfm', 'Exhaust', { num: true, suf: 'CFM' }), n('d.fresh_air_cfm', 'Fresh air', { num: true, suf: 'CFM' }),
                        ] },
                        { title: 'Water & gas', fields: [
                            n('d.dirty_water_points', 'Dirty water points', { num: true, suf: 'pts' }), n('d.dirty_water_inch', 'Dirty water pipe', { suf: 'inch' }),
                            n('d.clean_water_inch', 'Clean water pipe', { suf: 'inch' }), n('d.gas_inch', 'Gas pipe', { suf: 'inch' }),
                        ] },
                        { title: 'Fire protection', fields: [
                            n('d.sprinkler_points', 'Sprinkler', { num: true, suf: 'pts' }), n('d.smoke_detector_points', 'Smoke detector', { num: true, suf: 'pts' }),
                            n('d.heat_detector_points', 'Heat detector', { num: true, suf: 'pts' }), n('d.hydrant_box_units', 'Hydrant box', { num: true, suf: 'units' }),
                        ] },
                        { title: 'Communication', fields: [n('d.phone_cable_lines', 'Phone cable', { num: true, suf: 'lines' }), n('d.cable_tufur', 'Cable')] },
                    ];
                    return [
                        { title: 'Tenant', fields: [
                            n('storename', 'Store name', { wide: true, req: true }), n('unittype', 'Type', { opts: 'ttypes' }), n('typestatus', 'Type status', { opts: 'tstatus' }),
                            n('perusahaan', 'Company', { wide: true }), n('perusahaan_alamat', 'Company address', { wide: true, area: true }),
                        ] },
                        { title: 'Person in charge (PIC)', fields: [n('picname', 'Name', { req: true }), n('picphone', 'WhatsApp', { req: true, ph: '08…' }), n('picemail', 'Email', { wide: true })] },
                        { title: 'Lessee (Penyewa)', fields: [n('lessee_name', 'Name'), n('lessee_phone', 'Phone'), n('lessee_email', 'Email'), n('lessee_contact', 'Contact person')] },
                    ];
                },
                /** Choices of a dropdown field; Type Status follows the chosen Type, and the saved value stays selectable even if it is no longer listed. */
                optsOf(f) {
                    const form = this.sheet.form || {};
                    let list = f.opts === 'tstatus' ? (U.typeStatuses[form.unittype] || []) : (this.sheet.opts[f.opts] || []);
                    const cur = this.getF(f);
                    return cur && !list.includes(cur) ? [cur, ...list] : list;
                },
                get sheetDirty() { return !!this.sheet.form && JSON.stringify(this.sheet.form) !== this.sheet.orig; },
                getF(f) { const v = f.k.startsWith('d.') ? this.sheet.form.detail[f.k.slice(2)] : this.sheet.form[f.k]; return v ?? ''; },
                setF(f, v) {
                    if (f.k.startsWith('d.')) this.sheet.form.detail[f.k.slice(2)] = v; else this.sheet.form[f.k] = v;
                    // a Type without Type Status choices, or a status of another Type, is cleared
                    if (f.k === 'unittype' && this.sheet.tab === 'tenant' && !(U.typeStatuses[v] || []).includes(this.sheet.form.typestatus)) this.sheet.form.typestatus = '';
                },
                /** Edit opens at once: the form values and dropdown lists came with the detail. */
                startEdit() {
                    const e = this.sheet.data && this.sheet.data.edit && this.sheet.data.edit[this.sheet.tab]; if (!e) return;
                    this.sheet.err = ''; this.sheet.errors = {};
                    this.sheet.opts = e.opts; this.sheet.form = JSON.parse(JSON.stringify(e.form));
                    this.sheet.orig = JSON.stringify(this.sheet.form); this.sheet.editing = true;
                },
                async saveSheet() {
                    const d = this.sheet.data, f = this.sheet.form; if (!d || !f) return;
                    this.sheet.saving = true; this.sheet.err = ''; this.sheet.errors = {};
                    try {
                        if (this.sheet.tab === 'unit') {
                            await json(U.unit + '/' + d.unit_eid, { method: 'PUT', json: { unitname: f.unitname, floorname: f.floorname, unittype: f.unittype, unitsize: f.unitsize, detail: f.detail } });
                        } else {
                            // the tenant form is a full save: the fields not shown here are sent back as they are
                            await json(U.tenantEdit + '/' + d.tenant_pk, { method: 'PUT', json: f });
                            if (this.sel) this.sel.tenant = f.storename;
                        }
                        this.sheet.editing = false;
                        await this.loadSheet(this.sel, this.sheet.tab, true);
                        // the pin colour follows the tenant Type
                        if (this.sel && this.sheet.data) this.sel.color = this.sheet.data.color;
                    } catch (e) { this.sheet.err = e.message; this.sheet.errors = e.errors || {}; } finally { this.sheet.saving = false; }
                },
                closeSheet() { this.sheet.open = false; },
                /** Rows of the Selected Pin card. */
                get selRows() {
                    const i = this.sel && this.sel.info; if (!i) return [];
                    const d = v => v ? v.split('-').reverse().join('/') : '';
                    const lease = i.lease_start || i.lease_end ? (d(i.lease_start) || '?') + ' – ' + (d(i.lease_end) || '?') : '';
                    return [
                        ['Area', i.area ? Number(i.area).toLocaleString('en-US') + ' m²' : ''],
                        ['Unit type', i.unit_type], ['Type status', i.typestatus], ['Company', i.company],
                        ['PIC', [i.picname, i.picphone].filter(Boolean).join(' · ')], ['Lease', lease],
                    ].filter(r => r[1]);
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
                vis(p) { return (!this.statusF || p.color === this.statusF) && (!this.lateOnly || !!(p.fo && p.fo.late)); },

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

                zoomBy(d) { this.zoom = Math.min(4, Math.max(0.1, Math.round((this.zoom + d) * 100) / 100)); },
                /** Mouse wheel zooms towards the pointer, so the spot under the cursor stays where it is. */
                wheelZoom(ev) {
                    const vp = this.$refs.viewport, st = this.$refs.stage;
                    // zoom by how far the wheel / fingers moved: a mouse notch (~100) is about 15%, a trackpad swipe sends many small steps; pinch (ctrlKey) is finer-grained
                    const dy = ev.deltaMode === 1 ? ev.deltaY * 33 : ev.deltaY;
                    const old = this.zoom, next = Math.min(4, Math.max(0.1, Math.round(old * Math.exp(-dy * (ev.ctrlKey ? 0.01 : 0.0015)) * 1000) / 1000));
                    if (!vp || !st || next === old) return;
                    const r = vp.getBoundingClientRect(), cx = ev.clientX - r.left, cy = ev.clientY - r.top;
                    const fx = (vp.scrollLeft + cx - st.offsetLeft) / st.offsetWidth, fy = (vp.scrollTop + cy) / st.offsetHeight;
                    this.zoom = next;
                    this.$nextTick(() => { vp.scrollLeft = fx * st.offsetWidth + st.offsetLeft - cx; vp.scrollTop = fy * st.offsetHeight - cy; });
                },
                /** Drag the empty plan to move around (not while adding a pin or editing one). */
                panStart(ev) {
                    if (ev.button !== 0 || this.addMode || this.editing || ev.target.closest('.mm-pin')) return;
                    const vp = this.$refs.viewport;
                    this.pan = { x: ev.clientX, y: ev.clientY, l: vp.scrollLeft, t: vp.scrollTop, moved: false, id: ev.pointerId };
                },
                panMove(ev) {
                    if (!this.pan) return;
                    const vp = this.$refs.viewport, dx = ev.clientX - this.pan.x, dy = ev.clientY - this.pan.y;
                    if (!this.pan.moved) {
                        if (Math.hypot(dx, dy) < 4) return;
                        this.pan.moved = true; vp.setPointerCapture(this.pan.id);
                    }
                    vp.scrollLeft = this.pan.l - dx; vp.scrollTop = this.pan.t - dy;
                },
                panEnd() {
                    if (this.pan && this.pan.moved) { this.panned = true; setTimeout(() => { this.panned = false; }, 0); }
                    this.pan = null;
                },

                // add
                // View Map: only the floor plan, without pins, legend, editing buttons and the pin list
                toggleView() {
                    this.viewOnly = !this.viewOnly;
                    if (this.viewOnly) { this.addMode = false; if (this.editing) this.revertEdit(); this.cancelPend(); }
                    this.sel = null;
                    this.$nextTick(() => this.fit());
                },
                toggleAdd() { this.addMode = !this.addMode; if (!this.addMode) this.cancelPend(); this.sel = null; },
                pct(ev) {
                    const r = this.$refs.stage.getBoundingClientRect();
                    return { x: clamp((ev.clientX - r.left) / r.width * 100), y: clamp((ev.clientY - r.top) / r.height * 100) };
                },
                stageClick(ev) {
                    if (this.panned || this.staged || this.editing) return;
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
                    if (@json(($canUnit ?? false) || ($canTenant ?? false))) this.fetchDetail(p).catch(() => {});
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
