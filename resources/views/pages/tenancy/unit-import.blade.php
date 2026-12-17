{{-- Master Unit > Import from Excel: upload the sheet, match each row to an IFCA lot, then create the Master Units. --}}
<x-app-layout>
    <x-spp-list-styles />
    <x-it-modal-skin />
    @php
        $field = 'h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
        $btn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
        $primary = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-40';
        $mallOpts = collect($malls)->map(function ($m) { return ['v' => $m['id'], 'l' => $m['name']]; })->values();
    @endphp
    <div class="w-full max-w-none p-2" x-data="unitImport()" x-init="init()">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 p-4 dark:border-white/[0.06]">
                <div class="mr-auto">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Import Master Unit</h2>
                    <p class="text-xs text-gray-500">Upload the Excel, match each row to its IFCA lot, then create the units. An edited export updates existing units after you confirm.</p>
                </div>
                <a href="{{ route('tenantsupport.unitimport.template') }}" class="{{ $btn }}"><i class="fa-solid fa-download text-xs"></i>Download template</a>
                <a href="{{ route('tenantsupport.master') }}" class="{{ $btn }}"><i class="fa-solid fa-arrow-left text-xs"></i>Master Data</a>
            </div>

            <div class="flex flex-wrap items-end gap-3 border-b border-gray-100 p-4 dark:border-white/[0.06] [&>*]:min-w-0">
                <div class="text-xs font-semibold text-gray-600">Mall
                    <div class="mt-1 w-56"><x-ts-pick model="site" options="mallOpts" placeholder="'Select Mall'" change="msg = ''; resumed = false; load()" /></div>
                </div>
                <div x-show="!site || waiting() === 0" class="min-w-[18rem] flex-1 text-xs font-semibold text-gray-600">Excel file (.xlsx / .csv)
                    <div class="mt-1 flex h-10 w-full items-center gap-3 rounded-lg border border-dashed border-gray-300 bg-white px-3 dark:border-white/20 dark:bg-white/5">
                        <button type="button" @click="$refs.file.click()" class="inline-flex h-7 shrink-0 items-center gap-2 rounded-md bg-gray-100 px-3 text-xs font-semibold text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200"><i class="fa-regular fa-file-excel"></i>Choose file</button>
                        <span class="truncate text-sm font-normal text-gray-500" x-text="fileName || 'No file chosen. A new upload replaces the rows still waiting.'"></span>
                        <input type="file" x-ref="file" accept=".xlsx,.xls,.csv" class="hidden" @change="fileName = $event.target.files[0]?.name || ''">
                    </div>
                </div>
                <button type="button" x-show="!site || waiting() === 0" @click="upload()" :disabled="!site || busy" class="{{ $primary }}"><i class="fa-solid fa-upload text-xs"></i>Upload</button>
                            </div>

            <div x-show="site && open()" x-cloak class="flex flex-wrap items-center gap-2 border-b border-gray-100 p-4 dark:border-white/[0.06]">
                <template x-for="t in tabs" :key="t.k">
                    <button type="button" @click="tab = t.k" :class="tab === t.k ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">
                        <span x-text="t.l"></span> <span class="opacity-70" x-text="count(t.k)"></span>
                    </button>
                </template>
                <input type="search" x-model="q" placeholder="Search kode / toko / lot" class="{{ $field }} ml-2 h-10 w-56">
                <div class="ml-auto flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-2 text-xs text-gray-600"><span>Match score from</span>
                        <span class="block w-24"><x-ts-pick model="min" options="minOpts" placeholder="'Score'" /></span>
                    </div>
                    <button type="button" @click="accept()" :disabled="busy" class="{{ $btn }} h-10"><i class="fa-solid fa-wand-magic-sparkles text-xs"></i>Accept suggestions</button>
                    <button type="button" @click="create()" :disabled="busy || !ready()" class="{{ $primary }} h-10"><i class="fa-solid fa-check text-xs"></i>Create <span x-text="ready()"></span> units</button>
                    <button type="button" @click="clearAll()" :disabled="busy" class="{{ $btn }} h-9 text-red-600"><i class="fa-solid fa-trash text-xs"></i>Clear waiting</button>
                </div>
            </div>

            <div x-show="site && !open()" x-cloak class="flex flex-wrap items-center gap-3 border-b border-gray-100 bg-amber-50 px-4 py-4 text-sm text-amber-900 dark:border-white/[0.06]">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span class="mr-auto">An earlier import for this mall is not finished: <b x-text="waiting()"></b> rows are still waiting<span x-show="doneCount()"> (<span x-text="doneCount()"></span> already done)</span>.</span>
                <button type="button" @click="resumed = true" class="{{ $primary }}">Continue last import</button>
                <button type="button" @click="clearAll()" :disabled="busy" class="{{ $btn }} text-red-600"><i class="fa-solid fa-trash text-xs"></i>Discard</button>
            </div>

            <p x-show="msg" x-cloak x-text="msg" class="border-b border-gray-100 bg-blue-50 px-4 py-2 text-sm text-blue-800"></p>

            <div x-show="site && open()" x-cloak class="overflow-x-auto">
                <table class="w-full min-w-[1000px] border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:bg-white/[0.02]">
                            <th class="px-3 py-3 text-left font-medium">#</th>
                            <th class="px-3 py-3 text-left font-medium">Kode Unit</th>
                            <th class="px-3 py-3 text-left font-medium">Floor</th>
                            <th class="px-3 py-3 text-left font-medium">Type</th>
                            <th class="px-3 py-3 text-left font-medium">Area (Excel)</th>
                            <th class="px-3 py-3 text-left font-medium">Status</th>
                            <th class="px-3 py-3 text-left font-medium">Nama Toko</th>
                            <th class="px-3 py-3 text-left font-medium">IFCA lot</th>
                        </tr>
                    </thead>
                        <template x-for="r in shown()" :key="r.id">
                            <tbody>
                            <tr class="border-t border-gray-100 align-top dark:border-white/[0.06]">
                                <td class="whitespace-nowrap px-3 py-2 text-gray-400">
                                    <button type="button" @click="detailId = detailId === r.id ? null : r.id" title="Show all the data of this row" class="inline-flex h-7 items-center gap-1.5 rounded-md px-1.5 hover:bg-gray-100 dark:hover:bg-white/10"><i class="fa-solid text-[10px]" :class="detailId === r.id ? 'fa-chevron-down' : 'fa-chevron-right'"></i><span x-text="r.rownum"></span></button>
                                </td>
                                <td class="px-3 py-2 font-semibold text-gray-900 dark:text-white" x-text="r.kode"></td>
                                <td class="px-3 py-2" x-text="r.floor"></td>
                                <td class="px-3 py-2" x-text="r.type"></td>
                                <td class="px-3 py-2" x-text="r.area"></td>
                                <td class="px-3 py-2" x-text="r.status_text"></td>
                                <td class="px-3 py-2">
                                    <span x-text="r.store"></span>
                                    <span x-show="r.tenant.namaperusahaanpt" class="block text-xs text-gray-400" x-text="r.tenant.namaperusahaanpt"></span>
                                    <template x-for="(p, k) in r.problems" :key="k">
                                        <button type="button" @click="detailId = r.id" class="block text-left text-xs font-semibold text-red-600 hover:underline"><i class="fa-solid fa-triangle-exclamation mr-1"></i><span x-text="label(k) + ' ' + p"></span></button>
                                    </template>
                                </td>
                                <td class="min-w-[22rem] px-3 py-2">
                                    <template x-if="r.state === 'D'"><span class="text-xs font-semibold text-emerald-600"><i class="fa-solid fa-check"></i> Created · <span x-text="r.unitid"></span></span></template>
                                    <template x-if="r.state === 'S'"><span class="text-xs font-semibold text-amber-600">Skipped · <span x-text="r.note"></span></span></template>
                                    <template x-if="r.state === 'P'">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <div class="relative" x-data="{ open: false, term: '', st: '' }" @keydown.escape="open = false" @scroll.window="open = false" @click.outside="open = false">
                                                    <button type="button" :disabled="r.manual" @click="const b = $el.getBoundingClientRect(); const up = window.innerHeight - b.bottom < 340; st = 'left:' + b.left + 'px;width:' + Math.max(b.width, 360) + 'px;' + (up ? 'bottom:' + (window.innerHeight - b.top + 4) + 'px' : 'top:' + (b.bottom + 4) + 'px'); open = !open; term = ''; if (open) $nextTick(() => $refs.q.focus())"
                                                        class="{{ $field }} flex h-9 w-56 items-center justify-between gap-2 text-left disabled:bg-gray-50 disabled:text-gray-400">
                                                        <span class="truncate" :class="r.lot ? '' : 'text-gray-400'" x-text="r.lot || 'Pick IFCA lot'"></span>
                                                        <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
                                                    </button>
                                                    <div x-show="open" x-cloak :style="st" class="fixed z-[90] rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
                                                        <input type="text" x-ref="q" x-model="term" placeholder="Search lot / tenant / floor" autocomplete="off" class="mb-1.5 h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                                                        <div class="max-h-64 overflow-y-auto">
                                                            <button type="button" x-show="r.lot" @click="open = false; setLot(r, '')" class="flex w-full rounded-lg px-3 py-2 text-left text-sm text-gray-500 hover:bg-gray-50">Clear match</button>
                                                            <template x-for="l in (open ? pickList(r, term) : [])" :key="l.lot">
                                                                <button type="button" :disabled="l.used || (l.row && l.row !== r.id)" @click="open = false; setLot(r, l.lot)" class="block w-full rounded-lg px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-200">
                                                                    <span class="font-semibold" x-text="l.lot"></span>
                                                                    <span class="block text-xs text-gray-500" x-text="l.level + ' · ' + l.trade + ' · ' + l.area + ' m²' + (l.used ? ' · unit exists' : (l.row && l.row !== r.id ? ' · matched to another row' : ''))"></span>
                                                                </button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                                <label class="flex items-center gap-1 text-xs text-gray-600"><input type="checkbox" :checked="r.manual" @change="setManual(r, $event.target.checked)" class="rounded border-gray-300"> No IFCA lot</label>
                                                <button type="button" @click="removeRow(r)" :disabled="busy" title="Remove this row from the import (e.g. a duplicate)" class="ml-auto inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-600"><i class="fa-solid fa-trash text-xs"></i></button>
                                            </div>
                                            <p x-show="errs[r.id]" x-text="errs[r.id]" class="mt-1 text-xs font-semibold text-red-600"></p>
                                            <p x-show="r.lot" class="mt-1 text-xs text-emerald-700" x-text="lotLabel(r.lot) + ' (IFCA area)'"></p>
                                            <p x-show="r.lot && areaDiff(r)" class="text-xs text-amber-600">Area differs from Excel (<span x-text="r.area"></span> m²). Both are kept: Excel = unit area, IFCA = reference.</p>
                                            <div x-show="!r.lot && !r.manual" class="mt-1 flex flex-col gap-1">
                                                <template x-for="s in r.suggest" :key="s.lot">
                                                    <button type="button" @click="setLot(r, s.lot)" :disabled="!!taken(r, s.lot)" :class="taken(r, s.lot) ? 'cursor-not-allowed text-gray-400' : 'text-blue-700 hover:underline'" class="text-left text-xs">
                                                        <span class="font-semibold" x-text="s.score + '%'"></span> · <span x-text="s.level + ' · ' + s.trade + ' · ' + s.area + ' m²'"></span><span x-show="taken(r, s.lot)" x-text="' · already matched to row #' + (taken(r, s.lot) || {}).rownum"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                            <tr x-show="detailId === r.id">
                                <td colspan="8" class="border-b border-gray-100 bg-gray-50/70 px-4 py-3 dark:border-white/[0.06] dark:bg-white/[0.02]">
                                    <p class="mb-2 text-xs text-gray-500" x-text="r.state === 'P' ? 'All the data that will be saved. Correct a value here, or empty it to leave it blank.' : 'The data of this row.'"></p>
                                    <div class="grid grid-cols-2 gap-2 md:grid-cols-4 xl:grid-cols-6">
                                        <template x-for="f in (detailId === r.id ? fields : [])" :key="f.k">
                                            <label class="block text-xs font-semibold" :class="r.problems[f.k] ? 'text-red-600' : 'text-gray-600 dark:text-gray-300'">
                                                <span x-text="f.l"></span>
                                                <template x-if="f.options">
                                                    <select :disabled="r.state !== 'P' || busy" @change="setValue(r, f.k, $event.target.value)" class="{{ $field }} mt-1 block h-9 w-full font-normal">
                                                        <option value="" :selected="!r.typed[f.k]" x-text="f.k === 'status' ? '(blank = Vacant)' : '(blank)'"></option>
                                                        <template x-if="r.typed[f.k] && !match(f, r.typed[f.k])"><option :value="r.typed[f.k]" selected x-text="r.typed[f.k] + ' (not valid)'"></option></template>
                                                        <template x-for="o in f.options" :key="o"><option :value="o" :selected="match(f, r.typed[f.k]) === o" x-text="o"></option></template>
                                                    </select>
                                                </template>
                                                <template x-if="!f.options">
                                                    <input type="text" :disabled="r.state !== 'P' || busy" :value="r.typed[f.k] || ''" @change="setValue(r, f.k, $event.target.value)" class="{{ $field }} mt-1 block h-9 w-full font-normal">
                                                </template>
                                                <span x-show="r.problems[f.k]" class="mt-0.5 block font-normal" x-text="r.problems[f.k]"></span>
                                            </label>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                            </tbody>
                        </template>
                        <tbody>
                        <tr x-show="!rows.length && !loading"><td colspan="8" class="px-4 py-8 text-center text-gray-400">No rows yet. Upload the Excel file.</td></tr>
                        </tbody>
                </table>
            </div>
        </div>

        {{-- review of the changes on existing units; closes only with the buttons --}}
        <div x-show="review" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-3">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col rounded-xl bg-white shadow-xl dark:bg-[#0f172a]">
                <div class="flex items-center justify-between border-b border-gray-100 p-4 dark:border-white/10">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Review changes to existing units</h3>
                        <p class="text-xs text-gray-500">Only the ticked units are updated. <span x-show="review && review.new" x-text="review && (review.new + ' new rows are also in this file.')"></span></p>
                    </div>
                    <button type="button" @click="review = null" class="h-8 w-8 rounded-lg text-gray-400 hover:bg-gray-100"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-4 text-sm">
                    <label class="mb-2 flex items-center gap-2 text-xs font-semibold text-gray-600"><input type="checkbox" class="rounded border-gray-300" :checked="review && picked.length === review.units.length" @change="picked = $event.target.checked ? review.units.map(u => u.id) : []"> Select all</label>
                    <template x-for="u in (review ? review.units : [])" :key="u.id">
                        <div class="mb-2 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                            <label class="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><input type="checkbox" class="rounded border-gray-300" :value="u.id" x-model="picked"><span x-text="u.name"></span></label>
                            <table class="mt-2 w-full table-fixed text-xs">
                                <template x-for="c in u.changes" :key="c.label">
                                    <tr><td class="w-1/3 py-0.5 text-gray-500" x-text="c.label"></td><td class="w-1/3 break-words py-0.5 text-gray-400 line-through" x-text="c.old || '(blank)'"></td><td class="w-1/3 break-words py-0.5 font-semibold text-gray-900 dark:text-white" x-text="c.new"></td></tr>
                                </template>
                            </table>
                        </div>
                    </template>
                    <div x-show="review && review.warnings.length" class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                        <p class="font-semibold">Not applied:</p>
                        <template x-for="(w, i) in (review ? review.warnings : [])" :key="i"><p x-text="w"></p></template>
                    </div>
                </div>
                <div class="flex flex-wrap justify-end gap-2 border-t border-gray-100 p-4 dark:border-white/10">
                    <button type="button" @click="review = null" class="{{ $btn }}">Cancel</button>
                    <button type="button" x-show="review && review.new" @click="send([])" :disabled="busy" class="{{ $btn }}">Import new rows only</button>
                    <button type="button" @click="send(picked)" :disabled="busy || !picked.length" class="{{ $primary }}">Update <span x-text="picked.length"></span> units</button>
                </div>
            </div>
        </div>

        {{-- summary before the units are created --}}
        <div x-show="summary" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-3">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl dark:bg-[#0f172a]">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Create Master Units</h3>
                <dl class="mt-3 space-y-1.5 text-sm text-gray-700 dark:text-gray-200">
                    <template x-for="s in (summary || [])" :key="s.l">
                        <div class="flex justify-between gap-4"><dt x-text="s.l"></dt><dd class="font-semibold" x-text="s.n"></dd></div>
                    </template>
                </dl>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="summary = null" class="{{ $btn }}">Cancel</button>
                    <button type="button" @click="createNow()" :disabled="busy" class="{{ $primary }}">Create units</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function unitImport() {
            const csrf = '{{ csrf_token() }}';
            const base = @json(url('tenant-support/unit-import'));
            return {
                mallOpts: @json($mallOpts),
                minOpts: [90, 80, 70, 60, 50].map(n => ({ v: n, l: n + '%' })),
                fileName: '', site: '', rows: [], lots: [], tab: 'all', q: '', min: 80, busy: false, loading: false, msg: '',
                tabs: [{ k: 'all', l: 'All' }, { k: 'open', l: 'Unmatched' }, { k: 'matched', l: 'Matched' }, { k: 'manual', l: 'Manual' }, { k: 'problem', l: 'Has problems' }, { k: 'D', l: 'Created' }],
                fields: [], detailId: null, review: null, picked: [], file: null, summary: null,
                resumed: false,
                errs: {},
                init() {},
                taken(r, lot) { return this.rows.find(x => x.id !== r.id && x.state === 'P' && x.lot === lot) || null; },
                waiting() { return this.rows.filter(r => r.state === 'P').length; },
                doneCount() { return this.rows.length - this.waiting(); },
                open() { return this.resumed || this.waiting() === 0; },
                async call(url, opt = {}) {
                    const res = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(opt.json ? { 'Content-Type': 'application/json' } : {}) }, body: opt.json ? JSON.stringify(opt.json) : opt.body });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) { this.msg = j.message || (j.errors ? Object.values(j.errors).flat().join(' ') : 'Something went wrong.'); throw new Error(this.msg); }
                    return j;
                },
                async load() {
                    if (!this.site) { this.rows = []; return; }
                    this.loading = true;
                    try { const j = await this.call(base + '/rows?site_id=' + this.site); this.rows = j.rows; this.lots = j.lots; this.fields = j.fields; } finally { this.loading = false; }
                },
                async upload() {
                    const f = this.$refs.file.files[0];
                    if (!f) { this.msg = 'Choose the Excel file first.'; return; }
                    this.file = f;
                    await this.send(null);
                },
                // ids = null: first pass, the server saves nothing if existing units would change
                async send(ids) {
                    this.busy = true; this.msg = '';
                    try {
                        const fd = new FormData(); fd.append('site_id', this.site); fd.append('file', this.file);
                        if (ids !== null) fd.append('apply_ids', JSON.stringify(ids));
                        const j = await this.call(base + '/upload', { method: 'POST', body: fd });
                        if (j.confirm) { this.review = j; this.picked = j.units.map(u => u.id); return; }
                        this.review = null; this.resumed = true;
                        this.msg = j.count + ' new rows uploaded, ' + j.updated + ' existing units updated' + (j.other_mall ? ' (' + j.other_mall + ' rows of other malls ignored)' : '') + '.'
                            + (j.warnings.length ? ' Not applied: ' + j.warnings.join(' ') : '');
                        await this.load();
                    } catch (e) { this.review = null; } finally { this.busy = false; }
                },
                label(k) { return (this.fields.find(f => f.k === k) || {}).l || k; },
                match(f, v) {
                    const n = x => String(x || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
                    const alias = { occupied: 'operational', fitout: 'underfitout' };
                    if (f.k === 'status') return f.options.find(o => n(o) === (alias[n(v)] || n(v))) || null;
                    return f.options.find(o => o.toLowerCase() === String(v || '').toLowerCase()) || null;
                },
                async setValue(r, field, value) {
                    this.busy = true; this.msg = '';
                    try { await this.call(base + '/row/' + r.id + '/value', { method: 'PUT', json: { field, value } }); } catch (e) {} finally { await this.load(); this.busy = false; }
                },
                bad(r) { return Object.keys(r.problems || {}).length > 0; },
                pickList(r, term) {
                    const t = term.trim().toLowerCase(), lv = (r.floor || '').toUpperCase().replace(/^L(\d+)$/, (m, n) => n.padStart(2, '0'));
                    return this.lots.filter(l => !t || (l.lot + ' ' + l.trade + ' ' + l.level).toLowerCase().includes(t))
                        .sort((a, b) => (b.level === lv) - (a.level === lv)).slice(0, 60);
                },
                areaDiff(r) { const l = this.lots.find(x => x.lot === r.lot); return !!l && r.area != null && l.area != null && Math.abs(Number(r.area) - Number(l.area)) > 0.5; },
                lotLabel(code) { const l = this.lots.find(x => x.lot === code); return l ? l.level + ' · ' + l.trade + ' · ' + l.area + ' m²' : ''; },
                async setLot(r, v) {
                    v = (v || '').trim();
                    delete this.errs[r.id];
                    try { await this.call(base + '/row/' + r.id, { method: 'PUT', json: { lot: v } }); r.lot = v || null; r.manual = false; this.msg = ''; await this.load(); } catch (e) { this.errs[r.id] = this.msg; this.msg = ''; await this.load(); }
                },
                async setManual(r, on) {
                    try { await this.call(base + '/row/' + r.id, { method: 'PUT', json: { lot: '', manual: on } }); r.manual = on; r.lot = null; this.msg = ''; } catch (e) { await this.load(); }
                },
                async accept() {
                    this.busy = true;
                    try { const j = await this.call(base + '/accept', { method: 'POST', json: { site_id: this.site, min: this.min } }); this.msg = j.count + ' rows matched.'; await this.load(); } catch (e) {} finally { this.busy = false; }
                },
                create() {
                    const list = this.rows.filter(r => this.creatable(r));
                    this.summary = [
                        { l: 'Units to create', n: list.length },
                        { l: 'Area different from IFCA', n: list.filter(r => r.lot && this.areaDiff(r)).length },
                        { l: 'Without an IFCA lot', n: list.filter(r => r.manual).length },
                        { l: 'Blank status (saved as Vacant)', n: list.filter(r => !r.status_text).length },
                        { l: 'Held back because of problems', n: this.rows.filter(r => r.state === 'P' && (r.lot || r.manual) && this.bad(r)).length },
                    ];
                },
                async createNow() {
                    this.busy = true;
                    try { const j = await this.call(base + '/create', { method: 'POST', json: { site_id: this.site } }); this.msg = j.made + ' units created' + (j.skipped ? ', ' + j.skipped + ' skipped' : '') + (j.held ? ', ' + j.held + ' held back because of problems' : '') + '.'; await this.load(); } catch (e) {} finally { this.busy = false; this.summary = null; }
                },
                async removeRow(r) {
                    if (!confirm('Remove row ' + r.rownum + ' (' + (r.kode || r.store) + ') from this import? This does not touch any Master Unit.')) return;
                    this.busy = true;
                    try { await this.call(base + '/row/' + r.id, { method: 'DELETE' }); await this.load(); } catch (e) {} finally { this.busy = false; }
                },
                async clearAll() {
                    if (!confirm('Remove all rows that are still waiting?')) return;
                    this.busy = true;
                    try { await this.call(base + '/clear', { method: 'DELETE', json: { site_id: this.site } }); await this.load(); } catch (e) {} finally { this.busy = false; }
                },
                creatable(r) { return r.state === 'P' && (r.lot || r.manual) && !this.bad(r); },
                ready() { return this.rows.filter(r => this.creatable(r)).length; },
                count(k) { return this.rows.filter(r => this.inTab(r, k)).length; },
                inTab(r, k) {
                    if (k === 'all') return true;
                    if (k === 'open') return r.state === 'P' && !r.lot && !r.manual;
                    if (k === 'matched') return r.state === 'P' && !!r.lot;
                    if (k === 'manual') return r.state === 'P' && r.manual;
                    if (k === 'problem') return r.state === 'P' && this.bad(r);
                    return r.state === k;
                },
                shown() {
                    const q = this.q.trim().toLowerCase();
                    return this.rows.filter(r => this.inTab(r, this.tab) && (!q || [r.kode, r.store, r.lot, r.floor].join(' ').toLowerCase().includes(q)));
                },
            };
        }
    </script>
</x-app-layout>
