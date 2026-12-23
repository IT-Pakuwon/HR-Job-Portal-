{{-- Master Unit tab (ACCESSFITOUTADMIN). Self-contained: panel + modals + Alpine component. The unit is picked per mall; the floor follows it. --}}
@php
    $uField = 'h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-50 disabled:text-gray-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
    $uLabel = 'mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300';
    $uCap = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
    $uBtn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
@endphp

<div x-data="masterUnit()" x-init="boot()" x-show="activeTab === 'unit'" x-cloak class="dt-pretty">
    <x-ts-list-header title="Master Unit" hint="Units of the Fit Out malls" icon="fa-door-open">
        <x-ts-filter icon="fa-building" class="w-52">
            <x-ts-pick model="f.site" options="mallOpts()" placeholder="'All Malls'" :clear="true" change="f.floor = ''; load()" :padded="true" />
        </x-ts-filter>
        <x-ts-filter icon="fa-layer-group" class="w-40">
            <x-ts-pick model="f.floor" options="strOpts(opts.floors[f.site])" placeholder="'All Floors'" :clear="true" change="load()" disabled="!f.site" :padded="true" />
        </x-ts-filter>
        <x-ts-filter icon="fa-circle-check" class="w-48">
            <x-ts-pick model="f.status" options="statusOpts()" placeholder="'All Status Unit'" :clear="true" change="load()" :padded="true" />
        </x-ts-filter>
        <x-ts-filter icon="fa-toggle-on" class="w-40">
            <x-ts-pick model="f.active" options="activeOpts()" placeholder="'Status'" change="load()" :padded="true" />
        </x-ts-filter>
        @if (auth()->user()?->hasRole('ACCESSFITOUTADMIN') || auth()->user()?->isPrimaryAdmin())
        <button type="button" @click="downloadTemplate()" class="{{ $uBtn }}"><i class="fa-solid fa-file-excel text-xs"></i>Template</button>
        <a href="{{ route('tenantsupport.unitimport') }}" class="{{ $uBtn }}"><i class="fa-solid fa-file-import text-xs"></i>Import</a>
        @endif
        <button type="button" @click="openAdd()" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
            <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Unit
        </button>
    </x-ts-list-header>

    <div class="relative overflow-x-auto" x-ignore>
        <table id="unitTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                    <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                    <th class="px-4 py-3 text-left font-medium">Mall</th>
                    <th class="px-4 py-3 text-left font-medium">Unit</th>
                    <th class="px-4 py-3 text-left font-medium">Floor</th>
                    <th class="px-4 py-3 text-left font-medium">Type</th>
                    <th class="px-4 py-3 text-left font-medium">Area (m&sup2;)</th>
                    <th class="px-4 py-3 text-left font-medium">Tenant</th>
                    <th class="px-4 py-3 text-left font-medium">Status Unit</th>
                    <th class="px-4 py-3 text-left font-medium">Status</th>
                    <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    {{-- confirmation popup: red for delete / remove, themed for save --}}
    <div x-show="dlg" x-cloak x-transition.opacity @keydown.escape.window="dlg && answer(false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px]">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl ring-1 ring-black/5 dark:bg-[#0f172a]" @click.outside="dlg && answer(false)">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full text-lg" :class="dlg && dlg.tone === 'danger' ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'"><i class="fa-solid" :class="dlg && dlg.icon"></i></span>
            <p class="mt-4 text-base font-bold text-gray-900 dark:text-white" x-text="dlg && dlg.title"></p>
            <p class="mt-1.5 break-words text-sm leading-relaxed text-gray-500 dark:text-gray-300" x-text="dlg && dlg.msg"></p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button" @click="answer(false)" class="{{ $uBtn }}">Cancel</button>
                <button type="button" @click="answer(true)" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold text-white transition" :class="dlg && dlg.tone === 'danger' ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700'"><i class="fa-solid text-xs" :class="dlg && dlg.icon"></i><span x-text="dlg && dlg.ok"></span></button>
            </div>
        </div>
    </div>
    {{-- add / edit / view: the dialog is as tall as its content, up to the screen; only its body scrolls --}}
    <div x-show="m.open" x-cloak style="--itm-icon: '\f52b'" class="itm sf-field fixed inset-0 z-[60] flex items-center justify-center p-4" @keydown.escape.window="m.open && closeModal()">
        <div class="itm-dialog flex max-h-[calc(100vh-2rem)] w-full max-w-4xl flex-col overflow-hidden bg-white dark:bg-[#0f172a]">
            <div class="itm-head shrink-0">
                <div>
                    <h3 x-text="m.mode === 'add' ? 'Add Unit' : (m.mode === 'edit' ? 'Edit Unit' : 'Unit Detail')"></h3>
                    <p x-text="m.mode === 'add' ? 'Pick the mall and the unit, then fill in our own data.' : ((f2.unitname || f2.unitcode) + ' · ' + m.mall)"></p>
                </div>
                <button type="button" @click="closeModal()" class="itm-close inline-flex items-center justify-center" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>

            {{-- one tab per section --}}
            <div class="flex shrink-0 gap-1 overflow-x-auto overflow-y-hidden border-b border-gray-100 bg-white px-5 dark:border-white/[0.06] dark:bg-[#0f172a]">
                <template x-for="(t, i) in tabs" :key="t.k">
                    <button type="button" @click="go(i)" :class="m.tab === i ? 'border-blue-600 text-blue-700 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'"
                        class="-mb-px inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition">
                        <span class="flex h-5 w-5 items-center justify-center rounded-md text-[0.6875rem] font-bold" :class="m.tab === i ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'" x-text="i + 1"></span>
                        <span x-text="t.l"></span>
                    </button>
                </template>
            </div>

            <div x-show="m.err" x-cloak class="shrink-0 px-5 pt-3">
                <p class="flex items-start gap-2 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm text-red-700"><i class="fa-solid fa-circle-exclamation mt-0.5 text-xs"></i><span x-text="m.err"></span></p>
            </div>

            <div x-ref="mbody" class="itm-body flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto overscroll-contain p-5">

                {{-- 1. Mall, unit, floor (the unit is picked from IFCA; the floor follows the unit) --}}
                <section x-show="m.tab === 0" class="itm-card flex min-h-0 flex-1 flex-col border bg-white p-5 dark:bg-white/[0.02]">
                    <div class="flex min-h-0 flex-1 flex-col gap-4">
                        <div>
                            <label class="{{ $uLabel }}">Mall <span class="text-red-500">*</span></label>
                            <div x-show="m.mode === 'add'"><x-ts-pick model="f2.ms_site_id" options="mallOpts()" placeholder="'Select Mall'" change="pickMall()" /></div>
                            <input x-show="m.mode !== 'add'" type="text" :value="m.mall" disabled class="{{ $uField }}">
                        </div>

                        <div :class="m.mode === 'add' && (!(f2.unitcode || m.manual) || m.lotOpen) ? 'flex min-h-0 flex-1 flex-col' : ''">
                            <label class="{{ $uLabel }}">Unit <span class="text-red-500">*</span></label>
                            <template x-if="m.mode === 'add'">
                                <div class="flex min-h-0 flex-1 flex-col">
                                    <div x-show="(f2.unitcode || m.manual) && !m.lotOpen" x-cloak class="flex h-10 items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50/60 px-3 text-sm dark:border-blue-500/30 dark:bg-blue-500/10">
                                        <span class="min-w-0 truncate"><i class="fa-solid fa-circle-check mr-2 text-blue-600"></i><span x-show="m.manual" class="font-semibold text-gray-900 dark:text-white">Not in IFCA <span class="font-normal text-gray-500">· fill the unit in step 2</span></span><span x-show="!m.manual" class="font-semibold text-gray-900 dark:text-white" x-text="f2.unitcode"></span> <span class="text-gray-500" x-show="m.ifca && (m.ifca.trade_name || m.ifca.company)" x-text="m.ifca ? '· ' + [m.ifca.trade_name, m.ifca.company].filter(Boolean).join(' · ') : ''"></span></span>
                                        <button type="button" @click="m.lotOpen = true" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">Change</button>
                                    </div>
                                    <div x-show="!(f2.unitcode || m.manual) || m.lotOpen" class="flex min-h-0 flex-1 flex-col">
                                    <input type="search" x-model="m.lotQ" @input.debounce.300ms="loadLots()" :disabled="!f2.ms_site_id" placeholder="Search unit…" class="{{ $uField }}">
                                    <div x-show="f2.ms_site_id" class="mt-2 h-[min(22rem,40vh)] divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 dark:divide-white/[0.06] dark:border-white/10">
                                        <template x-for="l in m.lots" :key="l.level + '/' + l.lot">
                                            <button type="button" :disabled="l.used" @click="pickLot(l)"
                                                :class="f2.unitcode === l.lot ? 'bg-blue-50 dark:bg-blue-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                                class="flex w-full items-start justify-between gap-3 px-3 py-2 text-left text-sm disabled:cursor-not-allowed disabled:opacity-50">
                                                <span class="min-w-0">
                                                    <span class="block font-semibold text-gray-900 dark:text-white" x-text="l.lot"></span>
                                                    <span class="block truncate text-xs text-gray-500" x-text="[l.trade_name, l.company].filter(Boolean).join(' · ') || 'No tenant in IFCA'"></span>
                                                </span>
                                                <span class="shrink-0 text-xs text-gray-500" x-text="l.used ? 'Already created' : 'Floor ' + l.level"></span>
                                            </button>
                                        </template>
                                        <p x-show="!m.lots.length" class="px-3 py-4 text-center text-xs text-gray-500" x-text="m.lotsLoading ? 'Loading…' : 'No unit found.'"></p>
                                    </div>
                                    <p x-show="f2.ms_site_id" class="mt-2 text-xs text-gray-500">Unit not in IFCA? <button type="button" @click="pickManual()" class="font-semibold text-blue-600 hover:underline">Continue without IFCA</button> and fill in the unit yourself from step 2.</p>
                                    </div>
                                </div>
                            </template>
                            <input x-show="m.mode !== 'add'" type="text" :value="f2.unitcode" disabled class="{{ $uField }}">
                        </div>

                        <div>
                            <label class="{{ $uLabel }}">Floor <span class="font-normal text-gray-400" x-show="m.mode === 'add'">(follows the unit)</span></label>
                            <input type="text" :value="f2.floorcode" disabled :placeholder="m.manual ? 'Not in IFCA: made from the floor name' : 'Select a unit first'" class="{{ $uField }}">
                        </div>

                        {{-- a unit made without IFCA: link it to an IFCA lot now or later --}}
                        <div x-show="m.mode === 'edit' && m.manualUnit" x-cloak class="shrink-0 rounded-lg border border-amber-200 bg-amber-50/60 p-3 dark:border-amber-500/30 dark:bg-amber-500/10">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm text-gray-700 dark:text-gray-200"><span class="font-semibold">Not linked to IFCA.</span> <span class="text-gray-500" x-show="m.store">Store in your list: <span class="font-medium" x-text="m.store"></span>.</span> Pick the IFCA lot of this unit; your own data stays.</p>
                                <button type="button" @click="openMatch()" x-show="!m.match.open" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">Match to IFCA</button>
                            </div>
                            <div x-show="m.match.open" x-cloak class="mt-3">
                                <input type="search" x-model="m.match.q" @input.debounce.300ms="loadMatch()" placeholder="Search lot or store…" class="{{ $uField }}">
                                <div class="mt-2 h-[min(16rem,32vh)] divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 bg-white dark:divide-white/[0.06] dark:border-white/10 dark:bg-transparent">
                                    <template x-for="l in m.match.list" :key="l.lot">
                                        <button type="button" :disabled="m.match.busy" @click="doMatch(l)" class="flex w-full items-start justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gray-50 disabled:opacity-50 dark:hover:bg-white/5">
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-gray-900 dark:text-white" x-text="l.lot"></span>
                                                <span class="block truncate text-xs text-gray-500" x-text="[l.trade_name, l.company].filter(Boolean).join(' · ') || 'No tenant in IFCA'"></span>
                                            </span>
                                            <span class="shrink-0 text-right text-xs text-gray-500"><span class="block" x-text="'Floor ' + l.level + ' · ' + (l.area ?? '-') + ' m²'"></span><span class="block font-semibold" :class="l.score >= 60 ? 'text-green-600' : 'text-gray-500'" x-text="l.score + '% fit'"></span></span>
                                        </button>
                                    </template>
                                    <p x-show="!m.match.list.length" class="px-3 py-4 text-center text-xs text-gray-500" x-text="m.match.loading ? 'Loading…' : 'No free IFCA lot found.'"></p>
                                </div>
                            </div>
                        </div>
                        {{-- the IFCA tenant of the unit: saved with the unit, cannot be changed --}}
                        <div class="grid shrink-0 gap-4 md:grid-cols-2">
                            <div>
                                <label class="{{ $uLabel }}">Tenant name <span class="font-normal text-gray-400">(IFCA)</span></label>
                                <input type="text" :value="m.ifca ? (m.ifca.trade_name || '-') : ''" disabled placeholder="Select a unit first" class="{{ $uField }}">
                            </div>
                            <div>
                                <label class="{{ $uLabel }}">Tenant company <span class="font-normal text-gray-400">(IFCA)</span></label>
                                <input type="text" :value="m.ifca ? (m.ifca.company || '-') : ''" disabled placeholder="Select a unit first" class="{{ $uField }}">
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Data unit (our own data) --}}
                <section x-show="m.tab === 1" x-cloak class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="{{ $uLabel }}">Mall <span class="font-normal text-gray-400">(from step 1, cannot be changed)</span></label>
                            <input type="text" :value="m.mode === 'add' ? mallName() : m.mall" disabled placeholder="Select a mall first" class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Floor name <span class="text-red-500">*</span></label>
                            <input type="text" maxlength="100" x-model="f2.floorname" :disabled="m.mode === 'view'" placeholder="Our own floor name" class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Unit name <span class="text-red-500">*</span></label>
                            <input type="text" maxlength="150" x-model="f2.unitname" :disabled="m.mode === 'view'" placeholder="Our own unit name" class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Unit type</label>
                            <x-ts-pick model="f2.unittype" options="strOpts(typeChoices())" placeholder="'Select Type Unit'" :clear="true" disabled="m.mode === 'view'" />
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Area (m²)</label>
                            <input type="number" step="0.01" min="0" x-model="f2.unitsize" :disabled="m.mode === 'view'" class="{{ $uField }}">
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Status Unit <span class="font-normal text-gray-400">(automatic from the tenant)</span></label>
                            <div class="flex h-10 items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                <span class="h-2 w-2 rounded-full" :style="'background:' + dot(m.unitstatus)"></span>
                                <span class="font-semibold" x-text="(opts.statuses[m.unitstatus] || 'Vacant')"></span>
                                <span class="text-xs text-gray-500" x-text="m.tenant ? '· ' + m.tenant : '· no tenant linked'"></span>
                            </div>
                        </div>
                        <div>
                            <label class="{{ $uLabel }}">Status</label>
                            <div class="flex h-10 items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                <span class="h-2 w-2 rounded-full" :class="m.active === 'X' ? 'bg-gray-400' : 'bg-green-500'"></span>
                                <span class="font-semibold" x-text="m.active === 'X' ? 'Inactive' : 'Active'"></span>
                                <span class="text-xs text-gray-500" x-show="m.active === 'X'">· deleted, view only</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4 md:col-span-2">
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

                {{-- 3. technical facilities --}}
                <section x-show="m.tab === 2" x-cloak class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="d in detailFields" :key="d.k">
                            <div>
                                <label class="{{ $uLabel }}" x-text="d.l"></label>
                                <div x-show="d.k === 'ac_type'"><x-ts-pick model="f2.detail.ac_type" options="strOpts(acChoices())" placeholder="'Select AC'" :clear="true" disabled="m.mode === 'view'" /></div>
                                <template x-if="d.k !== 'ac_type'">
                                    <input :type="d.t" :step="d.t === 'number' ? 'any' : null" min="0" x-model="f2.detail[d.k]" :placeholder="d.p" :disabled="m.mode === 'view'" class="{{ $uField }}">
                                </template>
                            </div>
                        </template>
                    </div>
                    <h4 class="mb-3 mt-6 border-t border-dashed border-gray-200 pt-5 text-xs font-bold uppercase tracking-wide text-gray-600 dark:border-white/10">Civil facilities inside the unit (Fasilitas Civil di dalam unit)</h4>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="d in civilFields" :key="d.k">
                            <div>
                                <label class="{{ $uLabel }}" x-text="d.l"></label>
                                <x-ts-pick model="f2.detail[d.k]" options="strOpts(civilChoices(d.k))" placeholder="'Select'" :clear="true" disabled="m.mode === 'view'" />
                            </div>
                        </template>
                    </div>
                </section>

                {{-- 4. documents --}}
                <section x-show="m.tab === 3" x-cloak class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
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
                {{-- 5. history --}}
                <section x-show="m.tab === 4" x-cloak class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
                    <p x-show="!m.eid" class="rounded-lg border border-dashed border-gray-200 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10">Save the unit first. Every change after that is listed here.</p>
                    <div x-show="m.eid" class="space-y-3">
                        <template x-for="x in m.hist" :key="x.id">
                            <div class="rounded-xl border border-gray-100 p-3 dark:border-white/[0.06]">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[0.6875rem] font-bold uppercase tracking-wide text-gray-700 dark:bg-white/10 dark:text-gray-200" x-text="actionLabel(x.action)"></span>
                                    <span class="text-xs text-gray-500" x-text="x.user + ' · ' + x.at"></span>
                                </div>
                                <ul class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-300" x-show="x.changes">
                                    <template x-for="(v, k) in (x.changes || {})" :key="k">
                                        <li><span class="font-semibold" x-text="fieldLabel(k)"></span>: <span class="text-gray-400 line-through" x-text="v[0] ?? '(empty)'"></span> → <span x-text="v[1] ?? '(empty)'"></span></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <p x-show="!m.hist.length" class="rounded-lg border border-dashed border-gray-200 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10" x-text="m.histLoading ? 'Loading…' : 'No history yet.'"></p>
                    </div>
                </section>
                <section x-show="m.tab === 5" x-cloak class="itm-card border bg-white p-5 dark:bg-white/[0.02]">
                    <p x-show="!m.eid" class="rounded-lg border border-dashed border-gray-200 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10">Save the unit first.</p>
                    <p x-show="m.eid && (m.repLoading || m.repErr)" class="rounded-lg border border-dashed border-gray-200 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10" x-text="m.repLoading ? 'Loading…' : m.repErr"></p>
                    <div x-show="m.rep" class="space-y-3">
                        <template x-if="m.rep">
                            <div class="space-y-3">
                                <div class="rounded-xl border border-gray-100 p-3 text-sm dark:border-white/[0.06]">
                                    <div class="flex flex-wrap justify-between gap-2 text-xs text-gray-500"><span x-text="(m.rep.start || '-') + ' → ' + (m.rep.end || '-') + (m.rep.weeks ? ' (' + m.rep.weeks + ' weeks)' : '') + ' · PIC FO ' + (m.rep.pic || '-')"></span><span x-text="m.rep.days_left === null ? '' : (m.rep.days_left >= 0 ? m.rep.days_left + ' days left' : Math.abs(m.rep.days_left) + ' days over')"></span></div>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-blue-600" :style="'width:' + (m.rep.reports[0] ? m.rep.reports[0].progress : 0) + '%'"></div></div>
                                    <p class="mt-1 text-xs text-gray-500">Last progress <span class="font-semibold" x-text="(m.rep.reports[0] ? m.rep.reports[0].progress : 0) + '%'"></span> · Timeline <span x-text="(m.rep.timeline_pct ?? 0) + '%'"></span></p>
                                </div>
                                <p x-show="!m.rep.reports.length" class="rounded-lg border border-dashed border-gray-200 px-3 py-6 text-center text-xs text-gray-500 dark:border-white/10">No Daily Report yet.</p>
                                <template x-for="r in m.rep.reports" :key="r.id">
                                    <div class="rounded-xl border border-gray-100 p-3 dark:border-white/[0.06]">
                                        <div class="flex items-center justify-between"><span class="text-sm font-bold" x-text="r.date"></span><span class="text-sm font-bold text-blue-600" x-text="r.progress + '%'"></span></div>
                                        <p class="text-[0.6875rem] text-gray-500" x-text="'by ' + r.by"></p>
                                        <p x-show="r.notes" class="mt-1 text-sm" x-text="r.notes"></p>
                                        <div class="mt-2 flex flex-wrap gap-1.5"><template x-for="p in r.photos" :key="p.id"><a :href="p.url" target="_blank"><img :src="p.url" loading="lazy" class="h-14 w-14 rounded-lg object-cover"></a></template></div>
                                        <ul class="mt-2 space-y-1 text-xs"><template x-for="i in r.items" :key="i.item_id"><li class="flex items-center justify-between gap-2"><span x-text="i.name"></span><span class="rounded-md px-2 py-0.5 font-semibold" :class="i.status === 'D' ? 'bg-green-50 text-green-700' : i.status === 'P' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-600'" x-text="m.rep.item_status[i.status]"></span></li></template></ul>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            <div class="itm-foot flex shrink-0 items-center justify-between gap-2 px-6 py-4">
                <p x-show="m.ok" x-cloak x-transition.opacity class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700"><i class="fa-solid fa-circle-check"></i><span x-text="m.ok"></span></p>
                <p class="hidden text-xs text-gray-400 sm:block" x-show="m.mode !== 'view' && !m.ok"><span class="text-red-500">*</span> Required</p>
                <div class="ml-auto flex flex-wrap justify-end gap-2">
                    <button type="button" @click="closeModal()" class="itm-btn inline-flex items-center justify-center px-4" x-text="m.mode === 'view' ? 'Close' : 'Cancel'"></button>
                    <button type="button" x-show="m.tab > 0" @click="go(m.tab - 1)" class="itm-btn inline-flex items-center justify-center gap-2 px-4"><i class="fa-solid fa-arrow-left text-xs"></i> Back</button>
                    <button type="button" x-show="m.tab < tabs.length - 1" @click="go(m.tab + 1)" class="itm-btn inline-flex items-center justify-center gap-2 px-4">Next <i class="fa-solid fa-arrow-right text-xs"></i></button>
                    <button type="button" x-show="m.mode !== 'view' && m.tab < 4" @click="save()" :disabled="m.saving" class="itm-primary inline-flex items-center justify-center gap-2 px-5">
                        <i class="fa-solid fa-floppy-disk"></i> <span x-text="m.saving ? 'Saving…' : 'Save'"></span>
                    </button>
                </div>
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
        const STATUS_LABEL = { VACANT: 'Vacant', FITOUT: 'Under Fit Out', OPERATIONAL: 'Operational', PULLOUT: 'Pull Out', RENOVASI: 'Renovasi', FUTURE: 'Future Tenant' };
        const DOT = { VACANT: '#64748b', FITOUT: '#eab308', OPERATIONAL: '#16a34a', PULLOUT: '#ec4899', RENOVASI: '#f97316', FUTURE: '#3b82f6' };
        const emptyDetail = () => ({ electric_watt: '', cable_tufur: '', dirty_water_points: '', dirty_water_inch: '', clean_water_inch: '', gas_inch: '', exhaust_cfm: '', fresh_air_cfm: '', sprinkler_points: '', smoke_detector_points: '', heat_detector_points: '', hydrant_box_units: '', phone_cable_lines: '', ac_type: '', ac_count: '', civil_floor: '', civil_column: '', civil_wall: '', civil_ceiling: '', civil_facade: '', civil_door: '' });
        const emptyForm = () => ({ ms_site_id: '', floorcode: '', floorname: '', unitcode: '', unitname: '', unittype: '', unitsize: '', pos_x: '', pos_y: '', detail: emptyDetail() });

        return {
            opts: { malls: [], floors: {}, types: [], acTypes: [], civil: {}, statuses: {} },
            dt: null, loaded: false,
            f: { site: '', floor: '', status: '', active: 'A', q: '' },
            f2: emptyForm(),
            m: { open: false, mode: 'add', tab: 0, ok: '', autoFloor: '', autoUnit: '', eid: null, err: '', saving: false, mall: '', lots: [], lotQ: '', lotOpen: true, manual: false, lotsLoading: false, ifca: null, unitstatus: 'VACANT', tenant: null, files: [], staged: [], hist: [], histLoading: false, rep: null, repLoading: false, repErr: '', manualUnit: false, store: '', match: { open: false, q: '', list: [], loading: false, busy: false } },
            dlg: null,
            tabs: [{ k: 'ifca', l: 'Mall & Unit' }, { k: 'unit', l: 'Data Unit' }, { k: 'tech', l: 'Technical Facilities' }, { k: 'docs', l: 'Documents & Images' }, { k: 'history', l: 'History' }, { k: 'report', l: 'Daily Report' }],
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
            civilFields: [{ k: 'civil_floor', l: 'Lantai' }, { k: 'civil_column', l: 'Kolom' }, { k: 'civil_wall', l: 'Dinding' }, { k: 'civil_ceiling', l: 'Ceiling' }, { k: 'civil_facade', l: 'Fasad' }, { k: 'civil_door', l: 'Pintu' }],
            civilChoices(k) { const t = (this.opts.civil || {})[k] || [], c = this.f2.detail[k]; return c && !t.includes(c) ? [...t, c] : t; },
            acChoices() { const t = this.opts.acTypes || [], c = this.f2.detail.ac_type; return c && !t.includes(c) ? [...t, c] : t; },
            mallName() { const x = (this.opts.malls || []).find(m => String(m.id) === String(this.f2.ms_site_id)); return x ? x.name : ''; },
            mallOpts() { return (this.opts.malls || []).map(m => ({ v: m.id, l: m.name })); },
            strOpts(a) { return (a || []).map(x => ({ v: x, l: x })); },
            activeOpts() { return [{ v: 'A', l: 'Active' }, { v: 'X', l: 'Inactive' }, { v: 'all', l: 'All' }]; },
            statusOpts() { return Object.entries(this.opts.statuses || {}).map(([v, l]) => ({ v, l })); },
            dot(s) { return DOT[s] || '#64748b'; },
            size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
            err(e) { alert(e.message || e); },
            ask(o) { return new Promise(res => { this.dlg = { tone: 'danger', icon: 'fa-trash', ok: 'Delete', ...o, resolve: res }; }); },
            answer(v) { const d = this.dlg; this.dlg = null; if (d) d.resolve(v); },

            boot() {
                // the list starts at once; the dropdown data (/options) loads beside it instead of before it
                const start = () => {
                    if (this.loaded) return; this.loaded = true;
                    this.initTable();
                    json(BASE + '/options').then(o => { this.opts = o; if (o.malls.length === 1) this.f.site = o.malls[0].id; }).catch(e => this.err(e));
                };
                if (this.activeTab === 'unit') start();
                this.$watch('activeTab', v => { if (v === 'unit') start(); });
                this.$watch('m.open', v => {
                    document.body.classList.toggle('overflow-hidden', v); // only the dialog scrolls, not the page behind it
                    // inside the Mall Map side panel: closing the unit dialog closes the panel
                    if (!v && window.parent !== window && /[?&]view_unit=/.test(location.search)) window.parent.postMessage({ mallMapClose: true }, location.origin);
                });
                // a link from the Mall Map: ?view_unit=<eid> opens that unit
                const vu = new URLSearchParams(location.search).get('view_unit');
                if (vu && this.activeTab === 'unit') this.openView(vu);
            },

            // the listed units (same filters and search) as the import template
            downloadTemplate() {
                const q = new URLSearchParams({ site_id: this.f.site, floor: this.f.floor, unitstatus: this.f.status, active: this.f.active, q: this.dt ? this.dt.search() : '' });
                window.location = @json(route('tenantsupport.unitimport.export')) + '?' + q.toString();
            },
            load() { if (this.dt) this.dt.ajax.reload(null, true); },
            reloadKeep() { if (this.dt) this.dt.ajax.reload(null, false); },

            initTable() {
                const self = this, esc = (v) => $('<div>').text(v ?? '').html();
                const btn = 'flex h-8 w-8 items-center justify-center rounded-lg transition ';
                this.dt = $('#unitTable').DataTable({
                    serverSide: true, processing: true, searchDelay: 400, pageLength: 10, ordering: false,
                    lengthMenu: [10, 25, 50, 100],
                    dom: '<"dt-toolbar"l f>rtip',
                    language: { emptyTable: 'No units yet. Click “Add Unit” to create one.' },
                    ajax(d, cb) {
                        const q = new URLSearchParams({ page: Math.floor(d.start / d.length) + 1, per_page: d.length, site_id: self.f.site, floor: self.f.floor, unitstatus: self.f.status, active: self.f.active, q: d.search.value || '' });
                        json(BASE + '/list?' + q.toString())
                            .then(j => cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data }))
                            .catch(e => { cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [] }); self.err(e); });
                    },
                    columns: [
                        { data: 'active', orderable: false, searchable: false, className: 'text-center', render: (v, t, r) => t === 'display' ? `<label class="switch"><input type="checkbox" class="unit-active-toggle" data-eid="${esc(r.eid)}" ${v === 'X' ? '' : 'checked'}><span class="slider round"></span></label>` : v },
                        { data: 'mall', render: esc },
                        { data: 'unitcode', render: (v, t, r) => `<p class="font-semibold text-gray-900 dark:text-white">${esc(r.unitname || r.unitcode)}</p>` },
                        { data: 'floor', render: (v, t, r) => esc(r.floorname || r.floor) },
                        { data: 'unittype', render: v => esc(v || '-') },
                        { data: 'unitsize', render: v => v ? Number(v) : '-' },
                        { data: 'tenant', render: v => esc(v || '-') },
                        { data: 'unitstatus', render: v => { const c = self.dot(v); return `<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background:${c}1f;color:${c}"><span class="h-1.5 w-1.5 rounded-full" style="background:${c}"></span>${esc((self.opts.statuses || {})[v] || STATUS_LABEL[v] || v)}</span>`; } },
                        { data: 'active', render: v => v === 'X'
                            ? '<span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-500"><span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>Inactive</span>'
                            : '<span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700"><span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>Active</span>' },
                        // an inactive unit can only be viewed
                        { data: null, className: 'text-right', render: (v, t, r) => window.tsRowMenu([{ attrs: 'data-act="view"', icon: 'fa-eye', label: 'View' }].concat(r.active === 'X' ? [] : [{ attrs: 'data-act="edit"', icon: 'fa-pen-to-square', label: 'Edit' }])) }
                    ],
                });
                $('#unitTable tbody').on('change', '.unit-active-toggle', async function () {
                    const box = this, on = box.checked;
                    try { await json(BASE + '/' + box.dataset.eid + '/active', { method: 'PUT', json: { status: on ? 'A' : 'X' } }); self.reloadKeep(); }
                    catch (e) { box.checked = !on; self.err(e); }
                });
                $('#unitTable tbody').on('click', 'button[data-act]', function () {
                    const r = self.dt.row($(this).closest('tr')).data(), a = this.dataset.act;
                    if (!r) return;
                    if (a === 'view') self.openView(r.eid); else if (a === 'edit') self.openEdit(r.eid);
                });
            },

            // ---- modal
            fill(d) {
                this.f2 = { ms_site_id: d.ms_site_id, floorcode: d.floorcode, floorname: d.floorname || '', unitcode: d.unitcode, unitname: d.unitname || '', unittype: d.unittype || '', unitsize: d.unitsize ?? '', pos_x: d.pos_x ?? '', pos_y: d.pos_y ?? '', detail: { ...emptyDetail(), ...Object.fromEntries(Object.entries(d.detail).map(([k, v]) => [k, v ?? ''])) } };
                this.m = { ...this.m, open: true, tab: 0, ok: '', hist: [], eid: d.eid, err: '', saving: false, mall: d.mall, ifca: d.ifca ? { ...d.ifca } : null, unitstatus: d.unitstatus, active: d.active, tenant: d.tenant, files: d.files, staged: [], lots: [], lotQ: '', manualUnit: !!d.manual, store: d.store_name || '', match: { open: false, q: '', list: [], loading: false, busy: false } };
            },
            async openMatch() { this.m.match.open = true; await this.loadMatch(); },
            async loadMatch() {
                this.m.match.loading = true;
                try { this.m.match.list = await json(BASE + '/' + this.m.eid + '/match?' + new URLSearchParams({ q: this.m.match.q || '' }).toString()); }
                catch (e) { this.m.err = e.message; } finally { this.m.match.loading = false; }
            },
            async doMatch(l) {
                if (!confirm('Link this unit to IFCA lot ' + l.lot + (l.trade_name ? ' (' + l.trade_name + ')' : '') + '? The unit key changes to the lot.')) return;
                this.m.match.busy = true; this.m.err = '';
                try { const d = await json(BASE + '/' + this.m.eid + '/match', { method: 'PUT', json: { lot: l.lot } }); this.fill(d); this.m.mode = 'edit'; this.m.ok = 'Linked to IFCA lot ' + l.lot + '.'; }
                catch (e) { this.m.err = e.message; } finally { this.m.match.busy = false; }
            },
            openAdd() {
                this.f2 = emptyForm();
                if (this.opts.malls.length === 1) this.f2.ms_site_id = this.opts.malls[0].id; // only one mall: preselected
                this.m = { ...this.m, open: true, mode: 'add', tab: 0, ok: '', hist: [], autoFloor: '', autoUnit: '', eid: null, err: '', saving: false, mall: '', lots: [], lotQ: '', lotOpen: true, manual: false, ifca: null, unitstatus: 'VACANT', active: 'A', tenant: null, files: [], staged: [] };
            },
            async openEdit(eid) { try { const d = await json(BASE + '/' + eid); this.m.mode = 'edit'; this.fill(d); } catch (e) { this.err(e); } },
            async openView(eid) { try { const d = await json(BASE + '/' + eid); this.m.mode = 'view'; this.fill(d); } catch (e) { this.err(e); } },
            closeModal() { this.m.open = false; this.reloadKeep(); },

            pickMall() { this.m.manual = false; this.f2.floorcode = ''; this.f2.floorname = ''; this.f2.unitcode = ''; this.f2.unitname = ''; this.m.autoFloor = ''; this.m.autoUnit = ''; this.m.lots = []; this.m.ifca = null; this.m.lotQ = ''; this.m.lotOpen = true; this.loadLots(); },
            async loadLots() {
                this.m.lots = [];
                if (!this.f2.ms_site_id) return;
                this.m.lotsLoading = true;
                try { this.m.lots = await json(BASE + '/ifca-units?' + new URLSearchParams({ site_id: this.f2.ms_site_id, q: this.m.lotQ || '' }).toString()); }
                catch (e) { this.m.err = e.message; } finally { this.m.lotsLoading = false; }
            },
            pickManual() {
                this.f2.floorcode = ''; this.f2.unitcode = ''; this.m.ifca = null; this.m.autoFloor = ''; this.m.autoUnit = '';
                this.m.manual = true; this.m.lotOpen = false;
            },
            pickLot(l) {
                this.m.manual = false;
                if (!this.f2.unitname || this.f2.unitname === this.m.autoUnit) this.f2.unitname = l.lot;
                this.m.autoUnit = l.lot;
                if (!this.f2.floorname || this.f2.floorname === this.m.autoFloor) this.f2.floorname = l.level; // our floor name follows the floor until the user types their own
                this.m.autoFloor = l.level; this.f2.floorcode = l.level;
                this.f2.unitcode = l.lot; this.m.ifca = l.info; this.m.lotOpen = false;
                if (l.area && !this.f2.unitsize) this.f2.unitsize = l.area;
            },
            actionLabel(a) { return { CREATE: 'Created', UPDATE: 'Updated', DETAIL: 'Facilities updated', FILE_ADD: 'File added', FILE_DEL: 'File removed', DEACTIVATE: 'Deactivated', ACTIVATE: 'Activated', TENANT_LINK: 'Tenant linked', TENANT_UNLINK: 'Tenant removed', STATUS: 'Status Unit changed' }[a] || a; },
            fieldLabel(k) {
                const own = { floorname: 'Floor name', unitname: 'Unit name', unittype: 'Unit type', unitsize: 'Area (m²)', unitstatus: 'Status Unit', tenantid: 'Tenant', tenant: 'Tenant', file: 'File', floorcode: 'Floor', unitcode: 'Unit', pos_x: 'Position X', pos_y: 'Position Y' };
                return own[k] || (this.detailFields.find(d => d.k === k) || {}).l || k;
            },
            async loadReport() {
                this.m.repLoading = true; this.m.repErr = ''; this.m.rep = null;
                try {
                    const r = await fetch(@json(url('tenant-support/daily-report/unit')) + '/' + this.m.eid, { headers: { Accept: 'application/json' } });
                    if (r.status === 404) this.m.repErr = 'No Daily Report for this unit: it is not Under Fit Out / Renovasi / Pull Out, or you are not its PIC Fit Out.';
                    else if (!r.ok) this.m.repErr = 'You have no access to the Daily Report.';
                    else this.m.rep = await r.json();
                } catch (e) { this.m.repErr = 'Could not load the Daily Report.'; } finally { this.m.repLoading = false; }
            },
            async loadHistory() {
                this.m.histLoading = true;
                try { this.m.hist = await json(BASE + '/' + this.m.eid + '/history'); } catch (e) { this.m.err = e.message; } finally { this.m.histLoading = false; }
            },

            go(i) {
                if (this.m.mode === 'add' && i > 0 && !(this.f2.unitcode || this.m.manual)) { this.m.err = 'Select the mall and the unit first.'; this.m.tab = 0; return; }
                this.m.err = ''; this.m.ok = ''; this.m.tab = i;
                if (i === 4 && this.m.eid) this.loadHistory();
                if (i === 5 && this.m.eid) this.loadReport();
                this.$nextTick(() => { if (this.$refs.mbody) this.$refs.mbody.scrollTop = 0; });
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
                if (!(await this.ask({ title: 'Remove file?', msg: x.name + ' will be removed from this unit. This is recorded in the history.', ok: 'Remove' }))) return;
                try { this.m.files = await json(BASE + '/' + this.m.eid + '/file/' + x.eid, { method: 'DELETE' }); } catch (e) { this.err(e); }
            },

            body() {
                const o = { floorname: this.f2.floorname, unitname: this.f2.unitname, unittype: this.f2.unittype, unitsize: this.f2.unitsize, detail: this.f2.detail }; // the position is set from Mall Map
                if (this.m.mode === 'add') Object.assign(o, { ms_site_id: this.f2.ms_site_id, floorcode: this.f2.floorcode, unitcode: this.f2.unitcode, manual: this.m.manual });
                return o;
            },
            /** Saves everything on the form, so any tab can save its own changes. The first save creates the unit; the dialog stays open as an edit. */
            async save() {
                this.m.err = ''; this.m.ok = '';
                if (this.m.mode === 'add' && !(this.f2.ms_site_id && (this.m.manual || (this.f2.floorcode && this.f2.unitcode)))) { this.m.err = 'Select the mall and the unit.'; this.m.tab = 0; return; }
                if (!String(this.f2.floorname || '').trim() || !String(this.f2.unitname || '').trim()) { this.m.err = 'Floor name and Unit name are required.'; this.m.tab = 1; return; }
                const adding = this.m.mode === 'add';
                const sure = await this.ask(adding
                    ? { title: 'Create this unit?', msg: (this.f2.unitname || this.f2.unitcode) + ' will be created. The mall, unit and floor cannot be changed afterwards.', tone: 'primary', icon: 'fa-floppy-disk', ok: 'Create' }
                    : { title: 'Save changes?', msg: 'The changes to ' + (this.f2.unitname || this.f2.unitcode) + ' will be saved and added to its history.', tone: 'primary', icon: 'fa-floppy-disk', ok: 'Save' });
                if (!sure) return;
                this.m.saving = true;
                try {
                    let d;
                    if (this.m.mode === 'add') {
                        d = await json(BASE, { method: 'POST', json: this.body() });
                        if (this.m.staged.length) {
                            const fd = new FormData(); this.m.staged.forEach(x => fd.append('files[]', x));
                            try { await json(BASE + '/' + d.eid + '/files', { method: 'POST', body: fd }); }
                            catch (e) { alert('The unit was saved, but the files were not: ' + e.message); }
                            d = await json(BASE + '/' + d.eid);
                        }
                        this.m.mode = 'edit';
                    } else {
                        d = await json(BASE + '/' + this.m.eid, { method: 'PUT', json: this.body() });
                    }
                    const tab = this.m.tab; this.fill(d); this.m.tab = tab; this.m.ok = 'Saved'; clearTimeout(this._okT); this._okT = setTimeout(() => { this.m.ok = ''; }, 3500);
                    this.reloadKeep();
                } catch (e) { this.m.err = e.message; } finally { this.m.saving = false; }
            },

        };
    }
</script>
