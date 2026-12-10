{{-- Master Unit tab (ACCESSFITOUTADMIN). Self-contained: panel + modals + Alpine component. Floor and unit are picked from IFCA. --}}
@php
    $uField = 'h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-50 disabled:text-gray-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
    $uLabel = 'mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300';
    $uCap = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
    $uBtn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
@endphp

<div x-data="masterUnit()" x-init="boot()" x-show="activeTab === 'unit'" x-cloak class="dt-pretty">
    <x-ts-list-header title="Master Unit" hint="Units of the Fit Out malls, created from the IFCA floor and unit" icon="fa-door-open">
        <x-ts-filter icon="fa-building" class="w-52">
            <select x-model="f.site" @change="f.floor = ''; load(1)" class="{{ $uField }} pl-9 pr-10" title="Filter by mall">
                <option value="">All Malls</option>
                <template x-for="m in opts.malls" :key="m.id"><option :value="m.id" x-text="m.name"></option></template>
            </select>
        </x-ts-filter>
        <x-ts-filter icon="fa-layer-group" class="w-40">
            <select x-model="f.floor" @change="load(1)" :disabled="!f.site" class="{{ $uField }} pl-9 pr-10" title="Filter by floor">
                <option value="">All Floors</option>
                <template x-for="l in (opts.floors[f.site] || [])" :key="l"><option :value="l" x-text="l"></option></template>
            </select>
        </x-ts-filter>
        <x-ts-filter icon="fa-circle-check" class="w-44">
            <select x-model="f.status" @change="load(1)" class="{{ $uField }} pl-9 pr-10" title="Filter by status">
                <option value="">All Status</option>
                <template x-for="(label, key) in opts.statuses" :key="key"><option :value="key" x-text="label"></option></template>
            </select>
        </x-ts-filter>
        <button type="button" @click="openAdd()" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
            <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Unit
        </button>
    </x-ts-list-header>

    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
        <div class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50/70 px-3 text-sm text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
            Show
            <select x-model.number="per" @change="load(1)" class="border-0 bg-transparent py-0 pl-1 pr-6 text-sm font-semibold text-blue-600 focus:ring-0">
                <option>10</option><option>25</option><option>50</option><option>100</option>
            </select>
            entries
        </div>
        <div class="relative w-full sm:w-72">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="search" x-model="f.q" @input.debounce.350ms="load(1)" placeholder="Search unit / tenant…" class="h-10 w-full rounded-full border border-gray-200 bg-gray-50/70 pl-10 pr-4 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
        </div>
    </div>

    <div class="relative overflow-x-auto">
        <table class="w-full min-w-full whitespace-nowrap border-separate border-spacing-0 text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                    <th class="w-36 px-4 py-3 text-left font-medium">Actions</th>
                    <th class="px-4 py-3 text-left font-medium">Unit</th>
                    <th class="px-4 py-3 text-left font-medium">Mall</th>
                    <th class="px-4 py-3 text-left font-medium">Floor</th>
                    <th class="px-4 py-3 text-left font-medium">Type</th>
                    <th class="px-4 py-3 text-left font-medium">Area (m&sup2;)</th>
                    <th class="px-4 py-3 text-left font-medium">Tenant</th>
                    <th class="w-40 px-4 py-3 text-left font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="r in rows" :key="r.eid">
                    <tr class="transition hover:bg-gray-50/70 dark:hover:bg-white/[0.03]">
                        <td class="border-b border-gray-50 px-4 py-3 dark:border-white/[0.04]">
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="openView(r.eid)" title="View" class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-100 dark:bg-blue-500/10"><i class="fa-solid fa-eye text-xs"></i></button>
                                <button type="button" @click="openEdit(r.eid)" title="Edit" class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition hover:bg-amber-100 dark:bg-amber-500/10"><i class="fa-solid fa-pen-to-square text-xs"></i></button>
                                <button type="button" @click="openHistory(r)" title="History" class="flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-300"><i class="fa-solid fa-clock-rotate-left text-xs"></i></button>
                                <button type="button" @click="remove(r)" title="Delete" class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 transition hover:bg-red-100 dark:bg-red-500/10"><i class="fa-solid fa-trash text-xs"></i></button>
                            </div>
                        </td>
                        <td class="border-b border-gray-50 px-4 py-3 font-semibold text-gray-900 dark:border-white/[0.04] dark:text-white" x-text="r.unitcode"></td>
                        <td class="border-b border-gray-50 px-4 py-3 text-gray-700 dark:border-white/[0.04] dark:text-gray-200" x-text="r.mall"></td>
                        <td class="border-b border-gray-50 px-4 py-3 text-gray-700 dark:border-white/[0.04] dark:text-gray-200" x-text="r.floor"></td>
                        <td class="border-b border-gray-50 px-4 py-3 text-gray-700 dark:border-white/[0.04] dark:text-gray-200" x-text="r.unittype || '-'"></td>
                        <td class="border-b border-gray-50 px-4 py-3 text-gray-700 dark:border-white/[0.04] dark:text-gray-200" x-text="r.unitsize ? Number(r.unitsize) : '-'"></td>
                        <td class="border-b border-gray-50 px-4 py-3 text-gray-700 dark:border-white/[0.04] dark:text-gray-200" x-text="r.tenant || '-'"></td>
                        <td class="border-b border-gray-50 px-4 py-3 dark:border-white/[0.04]">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" :style="'background:' + dot(r.unitstatus) + '1f;color:' + dot(r.unitstatus)">
                                <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + dot(r.unitstatus)"></span><span x-text="opts.statuses[r.unitstatus] || r.unitstatus"></span>
                            </span>
                        </td>
                    </tr>
                </template>
                <tr x-show="!rows.length"><td colspan="8" class="px-4 py-12 text-center text-sm text-gray-500" x-text="loading ? 'Loading…' : 'No units yet. Click “Add Unit” and pick a floor and unit from IFCA.'"></td></tr>
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3 text-sm text-gray-600 dark:border-white/[0.06] dark:text-gray-300" x-show="total > 0">
        <span x-text="'Showing ' + ((page - 1) * per + 1) + ' to ' + Math.min(page * per, total) + ' of ' + total + ' entries'"></span>
        <div class="flex items-center gap-1.5">
            <button type="button" class="{{ $uBtn }} h-9 px-3" :disabled="page <= 1" @click="load(page - 1)">Previous</button>
            <template x-for="n in pageList()" :key="n">
                <button type="button" @click="n !== '…' && load(n)" :disabled="n === '…'"
                    :class="n === page ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                    class="h-9 min-w-9 rounded-lg border px-2.5 text-sm font-medium dark:border-white/10 dark:bg-white/5 dark:text-gray-200" x-text="n"></button>
            </template>
            <button type="button" class="{{ $uBtn }} h-9 px-3" :disabled="page >= last" @click="load(page + 1)">Next</button>
        </div>
    </div>
    {{-- confirmation popup --}}
    <div x-show="dlg" x-cloak @keydown.escape.window="dlg && answer(false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl dark:bg-[#0f172a]" @click.outside="dlg && answer(false)">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600"><i class="fa-solid fa-trash"></i></span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="dlg && dlg.title"></p>
                    <p class="mt-1 break-words text-sm text-gray-500 dark:text-gray-300" x-text="dlg && dlg.msg"></p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="answer(false)" class="{{ $uBtn }} h-9">Cancel</button>
                <button type="button" @click="answer(true)" class="inline-flex h-9 items-center rounded-lg bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700">Delete</button>
            </div>
        </div>
    </div>

    {{-- add / edit / view --}}
    <div x-show="m.open" x-cloak class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4" @keydown.escape.window="m.open && closeModal()">
        <div class="my-6 w-full max-w-4xl rounded-2xl bg-white shadow-2xl dark:bg-[#0f172a]">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="m.mode === 'add' ? 'Add Unit' : (m.mode === 'edit' ? 'Edit Unit' : 'Unit Detail')"></h3>
                    <p class="text-xs text-gray-500" x-text="m.mode === 'add' ? 'Pick the floor and unit from IFCA. The header is filled from IFCA.' : (f2.unitcode + ' · ' + m.mall)"></p>
                </div>
                <button type="button" @click="closeModal()" class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <div class="space-y-6 px-6 py-5">
                <p x-show="m.err" x-text="m.err" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"></p>

                {{-- A. Data unit --}}
                <section>
                    <p class="{{ $uCap }} mb-3">A · Data Unit</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="{{ $uLabel }}">Mall <span class="text-red-500">*</span></label>
                            <template x-if="m.mode === 'add'">
                                <select x-model="f2.ms_site_id" @change="pickMall()" class="{{ $uField }}">
                                    <option value="">Select Mall</option>
                                    <template x-for="x in opts.malls" :key="x.id"><option :value="x.id" x-text="x.name"></option></template>
                                </select>
                            </template>
                            <input x-show="m.mode !== 'add'" type="text" :value="m.mall" disabled class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Floor (IFCA) <span class="text-red-500">*</span></label>
                            <template x-if="m.mode === 'add'">
                                <select x-model="f2.floorcode" @change="pickFloor()" :disabled="!f2.ms_site_id" class="{{ $uField }}">
                                    <option value="" x-text="f2.ms_site_id && !(opts.floors[f2.ms_site_id] || []).length ? 'No IFCA data for this mall' : 'Select Floor'"></option>
                                    <template x-for="l in (opts.floors[f2.ms_site_id] || [])" :key="l"><option :value="l" x-text="l"></option></template>
                                </select>
                            </template>
                            <input x-show="m.mode !== 'add'" type="text" :value="f2.floorcode" disabled class="{{ $uField }}">
                        </div>

                        <div class="md:col-span-2">
                            <label class="{{ $uLabel }}">Unit (IFCA) <span class="text-red-500">*</span></label>
                            <template x-if="m.mode === 'add'">
                                <div>
                                    {{-- chosen unit --}}
                                    <div x-show="f2.unitcode && !m.lotOpen" x-cloak class="flex h-10 items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50/60 px-3 text-sm dark:border-blue-500/30 dark:bg-blue-500/10">
                                        <span class="min-w-0 truncate"><i class="fa-solid fa-circle-check mr-2 text-blue-600"></i><span class="font-semibold text-gray-900 dark:text-white" x-text="f2.unitcode"></span> <span class="text-gray-500" x-text="m.ifca && m.ifca.trade_name ? '· ' + m.ifca.trade_name : ''"></span></span>
                                        <button type="button" @click="m.lotOpen = true" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">Change</button>
                                    </div>
                                    <div x-show="!f2.unitcode || m.lotOpen">
                                    <input type="search" x-model="m.lotQ" @input.debounce.300ms="loadLots()" :disabled="!f2.floorcode" placeholder="Search unit or tenant…" class="{{ $uField }}">
                                    <div x-show="f2.floorcode" class="mt-2 max-h-56 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 dark:divide-white/[0.06] dark:border-white/10">
                                        <template x-for="l in m.lots" :key="l.lot">
                                            <button type="button" :disabled="l.used" @click="pickLot(l)"
                                                :class="f2.unitcode === l.lot ? 'bg-blue-50 dark:bg-blue-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                                class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm disabled:cursor-not-allowed disabled:opacity-50">
                                                <span class="min-w-0"><span class="font-semibold text-gray-900 dark:text-white" x-text="l.lot"></span> <span class="text-gray-500" x-text="l.trade_name ? '· ' + l.trade_name : ''"></span></span>
                                                <span class="shrink-0 text-xs text-gray-500" x-text="l.used ? 'Already created' : (l.area ? l.area + ' m²' : '')"></span>
                                            </button>
                                        </template>
                                        <p x-show="!m.lots.length" class="px-3 py-4 text-center text-xs text-gray-500" x-text="m.lotsLoading ? 'Loading…' : 'No unit found.'"></p>
                                    </div>
                                    </div>
                                </div>
                            </template>
                            <input x-show="m.mode !== 'add'" type="text" :value="f2.unitcode" disabled class="{{ $uField }}">
                        </div>

                        {{-- header from IFCA --}}
                        <div class="md:col-span-2" x-show="m.ifca" x-cloak>
                            <div class="grid gap-x-6 gap-y-2 rounded-xl border border-dashed border-gray-200 bg-gray-50/60 p-4 text-sm sm:grid-cols-2 lg:grid-cols-3 dark:border-white/10 dark:bg-white/[0.03]">
                                <p class="{{ $uCap }} sm:col-span-2 lg:col-span-3">From IFCA</p>
                                <template x-for="r in ifcaRows()" :key="r[0]">
                                    <div><p class="text-xs text-gray-500" x-text="r[0]"></p><p class="font-medium text-gray-900 dark:text-white" x-text="r[1] || '-'"></p></div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="{{ $uLabel }}">Unit type</label>
                            <select x-model="f2.unittype" :disabled="m.mode === 'view'" class="{{ $uField }}">
                                <option value="">Select Type Unit</option>
                                <template x-for="t in typeChoices()" :key="t"><option :value="t" x-text="t"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Area (m²)</label>
                            <input type="number" step="0.01" min="0" x-model="f2.unitsize" :disabled="m.mode === 'view'" class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Unit status <span class="font-normal text-gray-400">(automatic from the tenant)</span></label>
                            <div class="flex h-10 items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                <span class="h-2 w-2 rounded-full" :style="'background:' + dot(m.unitstatus)"></span>
                                <span class="font-semibold" x-text="(opts.statuses[m.unitstatus] || 'Vacant')"></span>
                                <span class="text-xs text-gray-500" x-text="m.tenant ? '· ' + m.tenant : '· no tenant linked'"></span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="{{ $uLabel }}">Position X (%)</label>
                                <input type="text" :value="f2.pos_x" disabled placeholder="Set from Mall Map" class="{{ $uField }}">
                            </div>
                            <div>
                                <label class="{{ $uLabel }}">Position Y (%)</label>
                                <input type="text" :value="f2.pos_y" disabled placeholder="Set from Mall Map" class="{{ $uField }}">
                            </div>
                        </div>
                    </div>
                </section>

                {{-- B. technical facilities --}}
                <section>
                    <p class="{{ $uCap }} mb-3">B · Technical Facilities Inside the Unit</p>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="d in detailFields" :key="d.k">
                            <div>
                                <label class="{{ $uLabel }}" x-text="d.l"></label>
                                <template x-if="d.k === 'ac_type'">
                                    <select x-model="f2.detail.ac_type" :disabled="m.mode === 'view'" class="{{ $uField }}">
                                        <option value="">Select AC</option>
                                        <template x-for="t in acChoices()" :key="t"><option :value="t" x-text="t"></option></template>
                                    </select>
                                </template>
                                <template x-if="d.k !== 'ac_type'">
                                    <input :type="d.t" :step="d.t === 'number' ? 'any' : null" min="0" x-model="f2.detail[d.k]" :placeholder="d.p" :disabled="m.mode === 'view'" class="{{ $uField }}">
                                </template>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- C. documents --}}
                <section>
                    <p class="{{ $uCap }} mb-3">C · Documents &amp; Images</p>
                    <div class="flex flex-wrap items-center gap-3" x-show="m.mode !== 'view'">
                        <input type="file" x-ref="files" multiple accept=".jpeg,.jpg,.png,.pdf,.dwg" class="hidden" @change="addFiles($event)">
                        <button type="button" @click="$refs.files.click()" :disabled="m.saving" class="{{ $uBtn }}"><i class="fa-solid fa-upload"></i> Upload Document / Image</button>
                        <span class="text-xs text-gray-500">Formats: .jpeg, .png, .pdf, .dwg (max. 50 MB per file)<span x-show="m.mode === 'add'"> · uploaded when you save the unit</span></span>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <template x-for="x in m.files" :key="x.eid">
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-white/10">
                                <a :href="x.url" target="_blank" class="flex min-w-0 items-center gap-2 text-gray-800 hover:underline dark:text-gray-100"><i class="fa-regular fa-file"></i><span class="truncate" x-text="x.name"></span><span class="shrink-0 text-xs text-gray-400" x-text="size(x.size)"></span></a>
                                <button type="button" x-show="m.mode === 'edit'" @click="removeFile(x)" class="shrink-0 text-red-600 hover:text-red-700" title="Remove"><i class="fa-solid fa-trash text-xs"></i></button>
                            </div>
                        </template>
                        <template x-for="(x, i) in m.staged" :key="i">
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-dashed border-amber-300 bg-amber-50/50 px-3 py-2 text-sm">
                                <span class="flex min-w-0 items-center gap-2"><i class="fa-regular fa-file"></i><span class="truncate" x-text="x.name"></span><span class="shrink-0 text-xs text-gray-400" x-text="size(x.size)"></span></span>
                                <button type="button" @click="m.staged.splice(i, 1)" class="shrink-0 text-red-600" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </template>
                        <p x-show="!m.files.length && !m.staged.length" class="rounded-lg border border-dashed border-gray-200 px-3 py-4 text-center text-xs text-gray-500 dark:border-white/10">No document or image attached yet.</p>
                    </div>
                </section>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                <button type="button" @click="closeModal()" class="{{ $uBtn }}" x-text="m.mode === 'view' ? 'Close' : 'Cancel'"></button>
                <button type="button" x-show="m.mode !== 'view'" @click="save()" :disabled="m.saving" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">
                    <i class="fa-solid fa-floppy-disk"></i> <span x-text="m.saving ? 'Saving…' : 'Save'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- history --}}
    <div x-show="h.open" x-cloak class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4" @keydown.escape.window="h.open = false">
        <div class="my-6 w-full max-w-2xl rounded-2xl bg-white shadow-2xl dark:bg-[#0f172a]">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                <div><h3 class="text-base font-bold text-gray-900 dark:text-white">Unit History</h3><p class="text-xs text-gray-500" x-text="h.title"></p></div>
                <button type="button" @click="h.open = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="max-h-[70vh] space-y-3 overflow-y-auto px-6 py-5">
                <template x-for="x in h.rows" :key="x.id">
                    <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded bg-gray-100 px-2 py-0.5 text-[0.6875rem] font-bold uppercase tracking-wide text-gray-700 dark:bg-white/10 dark:text-gray-200" x-text="x.action.replace('_', ' ')"></span>
                            <span class="text-xs text-gray-500" x-text="x.user + ' · ' + x.at"></span>
                        </div>
                        <ul class="mt-2 space-y-0.5 text-xs text-gray-600 dark:text-gray-300" x-show="x.changes">
                            <template x-for="(v, k) in (x.changes || {})" :key="k">
                                <li><span class="font-semibold" x-text="k"></span>: <span class="text-gray-400 line-through" x-text="v[0] ?? '(empty)'"></span> → <span x-text="v[1] ?? '(empty)'"></span></li>
                            </template>
                        </ul>
                    </div>
                </template>
                <p x-show="!h.rows.length" class="py-6 text-center text-sm text-gray-500" x-text="h.loading ? 'Loading…' : 'No history yet.'"></p>
            </div>
        </div>
    </div>
</div>

<script>
    function masterUnit() {
        const csrf = '{{ csrf_token() }}';
        const BASE = @json(url('/tenant-support/unit'));
        const json = async (url, opt = {}) => {
            const res = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(opt.json ? { 'Content-Type': 'application/json' } : {}) }, body: opt.json ? JSON.stringify(opt.json) : opt.body });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Something went wrong (' + res.status + ').');
            return data;
        };
        const DOT = { VACANT: '#64748b', FITOUT: '#eab308', OPERATIONAL: '#16a34a', PULLOUT: '#ec4899', RENOVASI: '#f97316' };
        const emptyDetail = () => ({ electric_watt: '', cable_tufur: '', dirty_water_points: '', dirty_water_inch: '', clean_water_inch: '', gas_inch: '', exhaust_cfm: '', fresh_air_cfm: '', sprinkler_points: '', smoke_detector_points: '', heat_detector_points: '', hydrant_box_units: '', phone_cable_lines: '', ac_type: '', ac_count: '' });
        const emptyForm = () => ({ ms_site_id: '', floorcode: '', unitcode: '', unittype: '', unitsize: '', pos_x: '', pos_y: '', detail: emptyDetail() });

        return {
            opts: { malls: [], floors: {}, types: [], acTypes: [], statuses: {} },
            rows: [], total: 0, page: 1, last: 1, per: 10, loading: false, loaded: false,
            f: { site: '', floor: '', status: '', q: '' },
            f2: emptyForm(),
            m: { open: false, mode: 'add', eid: null, err: '', saving: false, mall: '', lots: [], lotQ: '', lotOpen: true, lotsLoading: false, ifca: null, unitstatus: 'VACANT', tenant: null, files: [], staged: [] },
            h: { open: false, title: '', rows: [], loading: false },
            dlg: null,
            detailFields: [
                { k: 'electric_watt', l: 'Electricity (Watt)', t: 'number', p: 'e.g. 16500' },
                { k: 'cable_tufur', l: 'Tufur cable (size)', t: 'text', p: 'e.g. 4 x 16 mm²' },
                { k: 'dirty_water_points', l: 'Dirty water (points)', t: 'number', p: 'e.g. 2' },
                { k: 'dirty_water_inch', l: 'Dirty water (inch)', t: 'text', p: 'e.g. 4 or 2 & 4' },
                { k: 'clean_water_inch', l: 'Clean water (inch)', t: 'text', p: 'e.g. 3/4 or 1' },
                { k: 'gas_inch', l: 'Gas (inch)', t: 'text', p: 'e.g. 3/4 or -' },
                { k: 'exhaust_cfm', l: 'Exhaust (CFM)', t: 'number', p: 'e.g. 2400' },
                { k: 'fresh_air_cfm', l: 'Fresh air (CFM)', t: 'number', p: 'e.g. 1800' },
                { k: 'sprinkler_points', l: 'Sprinkler (points)', t: 'number', p: 'e.g. 12' },
                { k: 'smoke_detector_points', l: 'Smoke detector (points)', t: 'number', p: 'e.g. 4' },
                { k: 'heat_detector_points', l: 'Heat detector (points)', t: 'number', p: 'e.g. 2' },
                { k: 'hydrant_box_units', l: 'Hydrant box (units)', t: 'number', p: 'e.g. 1' },
                { k: 'phone_cable_lines', l: 'Phone cable (lines)', t: 'number', p: 'e.g. 2' },
                { k: 'ac_type', l: 'AC', t: 'text', p: '' },
                { k: 'ac_count', l: 'AC count (unit/VD)', t: 'text', p: 'e.g. 2' },
            ],

            /** The options, plus the unit's current type when it is no longer in the list. */
            typeChoices() { const t = this.opts.types || []; return this.f2.unittype && !t.includes(this.f2.unittype) ? [...t, this.f2.unittype] : t; },
            acChoices() { const t = this.opts.acTypes || [], c = this.f2.detail.ac_type; return c && !t.includes(c) ? [...t, c] : t; },
            dot(s) { return DOT[s] || '#64748b'; },
            size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
            err(e) { alert(e.message || e); },
            ask(o) { return new Promise(res => { this.dlg = { ...o, resolve: res }; }); },
            answer(v) { const d = this.dlg; this.dlg = null; if (d) d.resolve(v); },

            boot() {
                const start = async () => { if (this.loaded) return; this.loaded = true; try { this.opts = await json(BASE + '/options'); } catch (e) { this.err(e); } if (this.opts.malls.length === 1) this.f.site = this.opts.malls[0].id; this.load(1); };
                if (this.activeTab === 'unit') start();
                this.$watch('activeTab', v => { if (v === 'unit') start(); });
            },

            async load(p) {
                this.loading = true;
                try {
                    const q = new URLSearchParams({ page: p || 1, per_page: this.per, site_id: this.f.site, floor: this.f.floor, unitstatus: this.f.status, q: this.f.q });
                    const d = await json(BASE + '/list?' + q.toString());
                    this.rows = d.data; this.total = d.total; this.page = d.page; this.last = d.last;
                } catch (e) { this.err(e); } finally { this.loading = false; }
            },

            pageList() {
                const n = this.last, c = this.page, out = [];
                for (let i = 1; i <= n; i++) { if (i === 1 || i === n || Math.abs(i - c) <= 1 || (c <= 3 && i <= 4)) out.push(i); else if (out[out.length - 1] !== '…') out.push('…'); }
                return out;
            },

            // ---- modal
            fill(d) {
                this.f2 = { ms_site_id: d.ms_site_id, floorcode: d.floorcode, unitcode: d.unitcode, unittype: d.unittype || '', unitsize: d.unitsize ?? '', pos_x: d.pos_x ?? '', pos_y: d.pos_y ?? '', detail: { ...emptyDetail(), ...Object.fromEntries(Object.entries(d.detail).map(([k, v]) => [k, v ?? ''])) } };
                this.m = { ...this.m, open: true, eid: d.eid, err: '', saving: false, mall: d.mall, ifca: d.ifca ? { ...d.ifca } : null, unitstatus: d.unitstatus, tenant: d.tenant, files: d.files, staged: [], lots: [], lotQ: '' };
            },
            openAdd() {
                this.f2 = emptyForm();
                if (this.opts.malls.length === 1) this.f2.ms_site_id = this.opts.malls[0].id; // only one mall: preselected
                this.m = { ...this.m, open: true, mode: 'add', eid: null, err: '', saving: false, mall: '', lots: [], lotQ: '', lotOpen: true, ifca: null, unitstatus: 'VACANT', tenant: null, files: [], staged: [] };
            },
            async openEdit(eid) { try { const d = await json(BASE + '/' + eid); this.m.mode = 'edit'; this.fill(d); } catch (e) { this.err(e); } },
            async openView(eid) { try { const d = await json(BASE + '/' + eid); this.m.mode = 'view'; this.fill(d); } catch (e) { this.err(e); } },
            closeModal() { this.m.open = false; this.load(this.page); },

            pickMall() { this.f2.floorcode = ''; this.f2.unitcode = ''; this.m.lots = []; this.m.ifca = null; },
            pickFloor() { this.f2.unitcode = ''; this.m.ifca = null; this.m.lotQ = ''; this.m.lotOpen = true; this.loadLots(); },
            async loadLots() {
                this.m.lots = [];
                if (!this.f2.ms_site_id || !this.f2.floorcode) return;
                this.m.lotsLoading = true;
                try { this.m.lots = await json(BASE + '/ifca-units?' + new URLSearchParams({ site_id: this.f2.ms_site_id, level: this.f2.floorcode, q: this.m.lotQ || '' }).toString()); }
                catch (e) { this.m.err = e.message; } finally { this.m.lotsLoading = false; }
            },
            pickLot(l) {
                this.f2.unitcode = l.lot; this.m.ifca = l.info; this.m.lotOpen = false;
                if (l.area && !this.f2.unitsize) this.f2.unitsize = l.area;
            },
            ifcaRows() {
                const i = this.m.ifca || {};
                return [['Property', i.property], ['Area', i.area ? i.area + ' ' + (i.area_uom || 'M2') : ''], ['Latest tenant', i.trade_name], ['Tenant no.', i.tenant_no], ['Contract no.', i.contract_no], ['Contract start', i.commence_date], ['Contract end', i.terminate_date], ['Contract status', i.status_kontrak]];
            },

            addFiles(ev) {
                const list = [...ev.target.files]; ev.target.value = '';
                if (this.m.mode === 'add') { this.m.staged.push(...list); return; }
                this.uploadFiles(list);
            },
            async uploadFiles(list) {
                if (!list.length) return;
                const fd = new FormData(); list.forEach(x => fd.append('files[]', x));
                this.m.saving = true;
                try { this.m.files = await json(BASE + '/' + this.m.eid + '/files', { method: 'POST', body: fd }); }
                catch (e) { this.err(e); } finally { this.m.saving = false; }
            },
            async removeFile(x) {
                if (!(await this.ask({ title: 'Remove file?', msg: x.name + ' will be removed from this unit.' }))) return;
                try { this.m.files = await json(BASE + '/' + this.m.eid + '/file/' + x.eid, { method: 'DELETE' }); } catch (e) { this.err(e); }
            },

            body() {
                const o = { unittype: this.f2.unittype, unitsize: this.f2.unitsize, detail: this.f2.detail }; // the position is set from Mall Map
                if (this.m.mode === 'add') Object.assign(o, { ms_site_id: this.f2.ms_site_id, floorcode: this.f2.floorcode, unitcode: this.f2.unitcode });
                return o;
            },
            async save() {
                this.m.err = '';
                if (this.m.mode === 'add' && !(this.f2.ms_site_id && this.f2.floorcode && this.f2.unitcode)) { this.m.err = 'Select the mall, the floor and the unit from IFCA.'; return; }
                this.m.saving = true;
                try {
                    if (this.m.mode === 'add') {
                        const d = await json(BASE, { method: 'POST', json: this.body() });
                        if (this.m.staged.length) {
                            const fd = new FormData(); this.m.staged.forEach(x => fd.append('files[]', x));
                            try { await json(BASE + '/' + d.eid + '/files', { method: 'POST', body: fd }); }
                            catch (e) { alert('The unit was saved, but the files were not: ' + e.message); }
                        }
                    } else {
                        await json(BASE + '/' + this.m.eid, { method: 'PUT', json: this.body() });
                    }
                    this.m.open = false; this.load(this.page);
                } catch (e) { this.m.err = e.message; } finally { this.m.saving = false; }
            },

            async remove(r) {
                if (!(await this.ask({ title: 'Delete unit?', msg: r.unitcode + ' (' + r.mall + ') will be deactivated. Its history is kept.' }))) return;
                try { await json(BASE + '/' + r.eid, { method: 'DELETE' }); this.load(this.page); } catch (e) { this.err(e); }
            },

            async openHistory(r) {
                this.h = { open: true, title: r.unitcode + ' · ' + r.mall, rows: [], loading: true };
                try { this.h.rows = await json(BASE + '/' + r.eid + '/history'); } catch (e) { this.err(e); } finally { this.h.loading = false; }
            },
        };
    }
</script>
