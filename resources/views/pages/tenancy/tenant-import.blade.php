{{-- Master Tenant > Import from Excel: upload, match each tenant to a Master Unit, then apply. Nothing is saved before Apply. --}}
<x-app-layout>
    <x-spp-list-styles />
    <x-it-modal-skin />
    @php
        $field = 'h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100';
        $btn = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
        $primary = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-40';
    @endphp
    <div class="w-full max-w-none p-2" x-data="tenantImport()">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 p-4 dark:border-white/[0.06]">
                <div class="mr-auto">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Import Master Tenant</h2>
                    <p class="text-xs text-gray-500">Pick the mall, upload the Excel, match each tenant to its unit, then apply. New tenants are created, existing ones updated. Nothing is saved before Apply.</p>
                </div>
                <a href="{{ route('tenancy.master.tenants.import.template') }}" class="{{ $btn }}"><i class="fa-solid fa-download text-xs"></i>Download template</a>
                <a href="{{ route('tenantsupport.master') }}" class="{{ $btn }}"><i class="fa-solid fa-arrow-left text-xs"></i>Master Data</a>
            </div>

            <div class="flex flex-wrap items-end gap-3 border-b border-gray-100 p-4 dark:border-white/[0.06]">
                <div class="text-xs font-semibold text-gray-600">Mall
                    <div class="mt-1 w-56"><x-ts-pick model="site" options="mallOpts" placeholder="'Select Mall'" change="rows = []; msg = ''" /></div>
                </div>
                <div class="min-w-[18rem] flex-1 text-xs font-semibold text-gray-600">Excel file (.xlsx / .csv)
                    <div class="mt-1 flex h-10 w-full items-center gap-3 rounded-lg border border-dashed border-gray-300 bg-white px-3 dark:border-white/20 dark:bg-white/5">
                        <button type="button" @click="$refs.file.click()" class="inline-flex h-7 shrink-0 items-center gap-2 rounded-md bg-gray-100 px-3 text-xs font-semibold text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200"><i class="fa-regular fa-file-excel"></i>Choose file</button>
                        <span class="truncate text-sm font-normal text-gray-500" x-text="fileName || 'No file chosen'"></span>
                        <input type="file" x-ref="file" accept=".xlsx,.xls,.csv" class="hidden" @change="fileName = $event.target.files[0]?.name || ''">
                    </div>
                </div>
                <button type="button" @click="upload()" :disabled="!site || !fileName || busy" class="{{ $primary }}"><i class="fa-solid fa-upload text-xs"></i>Upload</button>
            </div>

            <div x-show="rows.length" x-cloak class="flex flex-wrap items-center gap-2 border-b border-gray-100 p-4 dark:border-white/[0.06]">
                <template x-for="t in tabs" :key="t.k">
                    <button type="button" @click="tab = t.k" :class="tab === t.k ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200'" class="rounded-lg px-3 py-1.5 text-xs font-semibold">
                        <span x-text="t.l"></span> <span class="opacity-70" x-text="rows.filter(r => inTab(r, t.k)).length"></span>
                    </button>
                </template>
                <input type="search" x-model="q" placeholder="Search tenant / unit" class="{{ $field }} ml-2 w-56">
                <button type="button" @click="apply()" :disabled="busy || !ready().length" class="{{ $primary }} ml-auto"><i class="fa-solid fa-check text-xs"></i>Apply <span x-text="ready().length"></span> rows</button>
            </div>

            <p x-show="msg" x-cloak x-text="msg" class="border-b border-gray-100 bg-blue-50 px-4 py-2 text-sm text-blue-800"></p>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:bg-white/[0.02]">
                            <th class="px-3 py-3 text-left font-medium">#</th>
                            <th class="px-3 py-3 text-left font-medium">Tenant</th>
                            <th class="px-3 py-3 text-left font-medium">Unit (file)</th>
                            <th class="px-3 py-3 text-left font-medium">Floor</th>
                            <th class="px-3 py-3 text-left font-medium">Unit</th>
                            <th class="px-3 py-3 text-left font-medium">What will be written</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="r in shown()" :key="r.row">
                            <tr class="align-top">
                                <td class="px-3 py-2 text-gray-400" x-text="r.row"></td>
                                <td class="px-3 py-2">
                                    <span class="font-semibold text-gray-900 dark:text-white" x-text="r.tenant"></span>
                                    <span x-show="!r.skip" class="mt-0.5 inline-block rounded-md px-1.5 text-[0.6875rem] font-semibold" :class="r.id ? 'bg-gray-100 text-gray-600' : 'bg-emerald-50 text-emerald-700'" x-text="r.id ? 'Update' : 'New'"></span>
                                    <span x-show="r.done" class="block text-xs font-semibold text-emerald-600"><i class="fa-solid fa-check"></i> Saved</span>
                                    <template x-for="p in r.problems" :key="p"><span class="block text-xs text-amber-600" x-text="p"></span></template>
                                </td>
                                <td class="px-3 py-2" x-text="r.kode"></td>
                                <td class="px-3 py-2" x-text="r.floor"></td>
                                <td class="min-w-[22rem] px-3 py-2">
                                    <p x-show="r.current" class="text-xs text-gray-500">On unit <span class="font-semibold" x-text="r.current"></span></p>
                                    <template x-if="r.can_link && !r.done">
                                        <div>
                                            <div class="relative" x-data="{ open: false, term: '', st: '' }" @keydown.escape="open = false" @scroll.window="open = false" @click.outside="open = false">
                                                <button type="button" @click="const b = $el.getBoundingClientRect(); const up = window.innerHeight - b.bottom < 340; st = 'left:' + b.left + 'px;width:' + Math.max(b.width, 360) + 'px;' + (up ? 'bottom:' + (window.innerHeight - b.top + 4) + 'px' : 'top:' + (b.bottom + 4) + 'px'); open = !open; term = ''; if (open) $nextTick(() => $refs.q.focus())"
                                                    class="{{ $field }} flex w-64 items-center justify-between gap-2 text-left">
                                                    <span class="truncate" :class="r.unit_id ? '' : 'text-gray-400'" x-text="r.unit_id ? label(r, r.unit_id) : 'Pick unit'"></span>
                                                    <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
                                                </button>
                                                <div x-show="open" x-cloak :style="st" class="fixed z-[90] rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
                                                    <input type="text" x-ref="q" x-model="term" placeholder="Search unit / floor / store" autocomplete="off" class="mb-1.5 h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                                                    <div class="max-h-64 overflow-y-auto">
                                                        <button type="button" x-show="r.unit_id" @click="r.unit_id = null; open = false" class="flex w-full rounded-lg px-3 py-2 text-left text-sm text-gray-500 hover:bg-gray-50">Clear</button>
                                                        <template x-for="u in (open ? pickList(r, term) : [])" :key="u.id">
                                                            <button type="button" :disabled="u.used || takenBy(r, u.id)" @click="r.unit_id = u.id; open = false" class="block w-full rounded-lg px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-200">
                                                                <span class="font-semibold" x-text="u.code"></span>
                                                                <span class="block text-xs text-gray-500" x-text="[u.floor, u.trade].filter(Boolean).join(' · ') + (u.used ? ' · has a tenant' : (takenBy(r, u.id) ? ' · picked on another row' : ''))"></span>
                                                            </button>
                                                        </template>
                                                        <p x-show="!(units[r.site] || []).length" class="px-3 py-2 text-xs text-gray-500">This mall has no Master Unit yet.</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div x-show="!r.unit_id" class="mt-1 flex flex-col gap-1">
                                                <template x-for="s in r.suggest" :key="s.id">
                                                    <button type="button" x-show="!takenBy(r, s.id)" @click="r.unit_id = s.id" class="text-left text-xs text-blue-700 hover:underline">
                                                        <span class="font-semibold" x-text="s.score + '%'"></span> · <span x-text="label(r, s.id)"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </td>
                                <td class="px-3 py-2 text-xs">
                                    <template x-for="c in r.changes" :key="c"><span class="block" x-text="c"></span></template>
                                    <template x-if="r.origin_issue && !r.skip && !r.done">
                                        <div class="relative mb-1 mt-1" x-data="{ open: false, term: '', st: '' }" @keydown.escape="open = false" @scroll.window="open = false" @click.outside="open = false">
                                            <button type="button" @click="const b = $el.getBoundingClientRect(); const up = window.innerHeight - b.bottom < 340; st = 'left:' + b.left + 'px;width:' + Math.max(b.width, 260) + 'px;' + (up ? 'bottom:' + (window.innerHeight - b.top + 4) + 'px' : 'top:' + (b.bottom + 4) + 'px'); open = !open; term = ''; if (open) $nextTick(() => $refs.c.focus())"
                                                class="{{ $field }} flex w-56 items-center justify-between gap-2 text-left">
                                                <span class="truncate" :class="r.data.brandorigin ? '' : 'text-gray-400'" x-text="r.data.brandorigin || 'Pick Brand Origin'"></span>
                                                <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
                                            </button>
                                            <div x-show="open" x-cloak :style="st" class="fixed z-[90] rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
                                                <input type="text" x-ref="c" x-model="term" placeholder="Search country" autocomplete="off" class="mb-1.5 h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                                                <div class="max-h-60 overflow-y-auto">
                                                    <template x-for="c in (open ? countries.filter(c => c.toLowerCase().includes(term.trim().toLowerCase())) : [])" :key="c">
                                                        <button type="button" @click="setOrigin(r, c); open = false" class="block w-full rounded-lg px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200" x-text="c"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-for="c in r.contacts" :key="c.type + c.email"><span class="block" x-text="c.type + ': ' + (c.name ? c.name + ' · ' : '') + c.email"></span></template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!rows.length"><td colspan="6" class="px-4 py-8 text-center text-gray-400">No rows yet. Upload the Excel file.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function tenantImport() {
            const csrf = '{{ csrf_token() }}';
            const base = @json(url('tenancy/master/tenants/import'));
            const malls = @json($mallOpts);
            const countryList = @json($countries);
            return {
                mallOpts: malls, countries: countryList, site: '', fileName: '', rows: [], units: {}, tab: 'all', q: '', busy: false, msg: '',
                tabs: [{ k: 'all', l: 'All' }, { k: 'open', l: 'Needs unit' }, { k: 'ready', l: 'Ready' }, { k: 'problem', l: 'Problems' }, { k: 'done', l: 'Saved' }],
                async call(url, opt) {
                    const res = await fetch(url, { ...opt, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(opt.json ? { 'Content-Type': 'application/json' } : {}) }, body: opt.json ? JSON.stringify(opt.json) : opt.body });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) { this.msg = j.message || 'Something went wrong.'; throw new Error(this.msg); }
                    return j;
                },
                async upload() {
                    const f = this.$refs.file.files[0];
                    if (!f) return;
                    this.busy = true; this.msg = '';
                    try {
                        const fd = new FormData(); fd.append('site', this.site); fd.append('file', f);
                        const j = await this.call(base + '/preview', { method: 'POST', body: fd });
                        this.units = j.units; this.rows = j.rows; this.tab = 'all';
                        this.msg = j.rows.length + ' rows read. ' + this.ready().length + ' ready to apply.';
                    } catch (e) {} finally { this.busy = false; }
                },
                async apply() {
                    const list = this.ready();
                    if (!confirm('Save ' + list.length + ' rows (' + list.filter(r => !r.id).length + ' new tenants)?')) return;
                    this.busy = true;
                    try {
                        const j = await this.call(base + '/apply', { method: 'POST', json: { site: this.site, rows: list.map(r => ({ row: r.row, id: r.id, unit_id: r.can_link ? r.unit_id : null, data: r.data, contacts: r.contacts })) } });
                        let ok = 0, bad = 0;
                        j.results.forEach(x => {
                            const r = list.find(row => row.row === x.row);
                            if (!r) return;
                            if (x.ok) { r.done = true; ok++; } else { r.problems.push(x.message); bad++; }
                        });
                        this.msg = ok + ' rows saved' + (bad ? ', ' + bad + ' failed' : '') + '.';
                    } catch (e) {} finally { this.busy = false; }
                },
                ready() {
                    // a new tenant needs a unit; an existing one needs something to write
                    return this.rows.filter(r => !r.skip && !r.done && (r.id ? ((r.can_link && r.unit_id) || r.contacts.length || Object.keys(r.data || {}).length) : r.unit_id));
                },
                // picking Indonesia makes it a Local brand, any other country an International one
                setOrigin(r, country) {
                    r.data.brandorigin = country;
                    r.data.brandtype = country === countryList[0] ? 'Local' : 'International';
                    r.changes = r.changes.filter(c => !c.startsWith('Brand Type:')).concat('Brand Type: ' + r.data.brandtype);
                    r.problems = r.problems.filter(p => !p.startsWith('Brand Origin '));
                },
                takenBy(r, unitId) { return this.rows.some(o => o !== r && o.can_link && o.unit_id === unitId); },
                unit(r, id) { return (this.units[r.site] || []).find(u => u.id === id); },
                label(r, id) { const u = this.unit(r, id); return u ? [u.code, u.floor, u.trade].filter(Boolean).join(' · ') : id; },
                pickList(r, term) {
                    const t = term.trim().toLowerCase();
                    return (this.units[r.site] || []).filter(u => !t || [u.code, u.ifca, u.floor, u.trade].join(' ').toLowerCase().includes(t)).slice(0, 60);
                },
                inTab(r, k) {
                    if (k === 'all') return true;
                    if (k === 'open') return r.can_link && !r.unit_id && !r.done;
                    if (k === 'ready') return this.ready().includes(r);
                    if (k === 'problem') return r.problems.length > 0;
                    return !!r.done;
                },
                shown() {
                    const q = this.q.trim().toLowerCase();
                    return this.rows.filter(r => this.inTab(r, this.tab) && (!q || [r.tenant, r.kode, r.current].join(' ').toLowerCase().includes(q)));
                },
            };
        }
    </script>
</x-app-layout>
