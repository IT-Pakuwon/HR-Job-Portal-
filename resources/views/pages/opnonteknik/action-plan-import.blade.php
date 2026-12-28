<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2" x-data="apImport({{ Illuminate\Support\Js::from([
        'companies' => $companies, 'departments' => $departments, 'year' => $year, 'today' => $today, 'maxDepth' => $maxDepth,
        'urlBack' => route('opnonteknik.ap'), 'urlTemplate' => route('opnonteknik.ap.template'), 'urlExport' => route('opnonteknik.ap.export'),
        'urlPreview' => route('opnonteknik.ap.import.preview'), 'urlCommit' => route('opnonteknik.ap.import.commit'),
    ]) }})" @beforeunload.window="if (file && !finished) { $event.preventDefault(); $event.returnValue = ''; }">

        {{-- Header --}}
        <div class="mb-3 rounded-xl border border-gray-200 bg-white px-5 py-3.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-solid fa-file-import"></i></span>
                    <div>
                        <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100">Import Action Plan</h2>
                        <a :href="urlBack" class="text-xs text-blue-600 hover:underline"><i class="fa-solid fa-arrow-left mr-1 text-[0.625rem]"></i>Back to Action Plan</a>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 max-sm:flex-col max-sm:items-stretch">
                    <select x-model="cpny" @change="reset()" x-show="companies.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200">
                        <template x-for="c in companies" :key="c.cpny_id"><option :value="c.cpny_id" :selected="c.cpny_id === cpny" x-text="c.cpny_id + ' - ' + c.cpny_name"></option></template>
                    </select>
                    <select x-model="dept" @change="reset()" x-show="departments.length > 1" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200">
                        <template x-for="d in departments" :key="d.id"><option :value="d.id" :selected="d.id === dept" x-text="d.name"></option></template>
                    </select>
                    <select x-model.number="year" @change="reset()" class="h-10 rounded-lg border border-gray-200 bg-slate-50 px-3 text-[0.8125rem] font-medium text-slate-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" title="Plan year">
                        <template x-for="y in years" :key="y"><option :value="y" :selected="y === year" x-text="y"></option></template>
                    </select>
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">Importing into <b class="text-gray-700 dark:text-gray-200" x-text="deptName + ' · ' + year"></b>. It adds to the plan; nothing is saved until you have reviewed the file and pressed Import.</p>
        </div>

        {{-- Done --}}
        <div x-show="finished" x-cloak class="rounded-xl border border-green-200 bg-green-50 p-8 text-center dark:border-green-500/30 dark:bg-green-500/10">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-500 text-white"><i class="fa-solid fa-check"></i></span>
            <p class="mt-3 text-base font-semibold text-green-800 dark:text-green-300">Imported</p>
            <p class="mt-1 text-sm text-green-700 dark:text-green-400" x-text="finished"></p>
            <div class="mt-4 flex justify-center gap-2">
                <a :href="urlBack" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white hover:bg-blue-500">Open the plan</a>
                <button type="button" @click="reset()" class="inline-flex h-10 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Import another file</button>
            </div>
        </div>

        <div x-show="!finished" class="space-y-3">
            {{-- Step 1 + 2 --}}
            <div class="grid gap-3 lg:grid-cols-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="mr-2 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[0.6875rem] text-white">1</span>Get the Excel file</p>
                    <p class="mt-1 text-xs text-gray-500">The template has the columns <b>No · Target / Activity · PIC · Planned dates</b>, the PIC list of this department and a short guide. Or export the current plan, change it and import it back. The yearly planner sheet (Goals · KPI · Activity with weekly columns Januari–Desember) can be uploaded as it is.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a :href="templateUrl" class="inline-flex h-9 items-center rounded-lg bg-blue-600 px-4 text-[0.8125rem] font-medium text-white hover:bg-blue-500"><i class="fa-solid fa-download mr-2 text-xs"></i>Download template</a>
                        <a :href="exportUrl" class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-slate-50 px-4 text-[0.8125rem] font-medium text-slate-700 hover:border-blue-300"><i class="fa-solid fa-file-export mr-2 text-xs"></i>Export current plan</a>
                    </div>
                    {{-- what the sheet looks like --}}
                    <div class="mt-4 overflow-hidden rounded-lg border border-gray-200 text-xs dark:border-white/10">
                        <table class="w-full">
                            <thead class="bg-slate-700 text-white"><tr><th class="px-2 py-1 text-left font-medium">No</th><th class="px-2 py-1 text-left font-medium">Target / Activity</th><th class="px-2 py-1 text-left font-medium">PIC</th><th class="px-2 py-1 text-left font-medium">Planned dates</th></tr></thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700 dark:divide-white/5 dark:text-gray-300">
                                <tr class="bg-slate-50 font-semibold dark:bg-white/[0.04]"><td class="px-2 py-1">1</td><td class="px-2 py-1">Improve cleanliness of toilets</td><td class="px-2 py-1"></td><td class="px-2 py-1"></td></tr>
                                <tr><td class="px-2 py-1">1.1</td><td class="px-2 py-1 pl-5">Deep cleaning of all toilets</td><td class="px-2 py-1">username.one</td><td class="px-2 py-1">05/01/2026; 05/04/2026</td></tr>
                                <tr><td class="px-2 py-1">1.2</td><td class="px-2 py-1 pl-5">Replace worn-out supplies</td><td class="px-2 py-1">username.two</td><td class="px-2 py-1">20/02/2026</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="mr-2 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[0.6875rem] text-white">2</span>Upload it and review</p>
                    <label class="mt-3 flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-8 text-center transition"
                        :class="drag ? 'border-blue-500 bg-blue-50' : 'border-gray-300 hover:border-blue-400'"
                        @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="drag = false; pick($event.dataTransfer.files[0])">
                        <i class="fa-regular fa-file-excel text-2xl text-green-600"></i>
                        <span class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-200" x-text="file ? file.name : 'Drop the Excel file here or click to choose'"></span>
                        <span class="mt-0.5 text-xs text-gray-400">.xlsx, up to 5 MB</span>
                        <input type="file" accept=".xlsx,.xls" class="hidden" @change="pick($event.target.files[0]); $event.target.value = ''">
                    </label>
                    <p x-show="busy === 'preview'" class="mt-3 text-sm text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-1"></i>Reading the file...</p>
                    <p x-show="error" x-text="error" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></p>
                </div>
            </div>

            {{-- Step 3: review. Plan on the left, schedule on the right --}}
            <div x-show="rows.length" x-cloak class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-3.5 dark:border-white/[0.06] lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="mr-2 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[0.6875rem] text-white">3</span>Review before importing</p>
                        <div class="mt-2 flex flex-wrap gap-2 text-[0.8125rem]">
                            <span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700" x-text="summary.rows + ' rows'"></span>
                            <span class="rounded-full bg-cyan-100 px-3 py-1 font-medium text-cyan-800" x-text="summary.new + ' new'"></span>
                            <span x-show="summary.update" class="rounded-full bg-amber-100 px-3 py-1 font-medium text-amber-800" x-text="summary.update + ' updated'"></span>
                            <span x-show="summary.exists" class="rounded-full bg-gray-100 px-3 py-1 font-medium text-gray-600" x-text="summary.exists + ' already in the plan'"></span>
                            <span class="rounded-full bg-green-100 px-3 py-1 font-medium text-green-800" x-text="summary.dates + ' dates to add'"></span>
                            <span x-show="summary.errors" class="rounded-full bg-red-100 px-3 py-1 font-semibold text-red-700" x-text="summary.errors + ' with errors'"></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-gray-200 px-3 text-[0.8125rem] font-medium text-gray-700 hover:bg-gray-50">Choose another file
                            <input type="file" accept=".xlsx,.xls" class="hidden" @change="pick($event.target.files[0]); $event.target.value = ''"></label>
                        <button type="button" @click="commit()" :disabled="summary.errors > 0 || busy || !(summary.new || summary.update)"
                            class="inline-flex h-9 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:cursor-not-allowed disabled:opacity-50">
                            <i class="fa-solid fa-circle-check mr-2 text-xs"></i><span x-text="busy === 'commit' ? 'Importing...' : 'Import'"></span>
                        </button>
                    </div>
                </div>
                <p x-show="summary.errors" class="border-b border-red-100 bg-red-50 px-5 py-2 text-xs text-red-700">Fix the rows marked in red: correct a date with "Edit dates", or change the Excel file and upload it again. Nothing can be imported while there are errors.</p>
                <p x-show="!summary.errors && !(summary.new || summary.update)" class="border-b border-gray-100 bg-gray-50 px-5 py-2 text-xs text-gray-600">Everything in this file is already in the plan, so there is nothing to import.</p>

                <div class="grid items-start gap-4 p-4 lg:grid-cols-[minmax(360px,480px)_minmax(0,1fr)]">
                    {{-- Plan --}}
                    <aside class="rounded-lg border border-gray-200 dark:border-white/10">
                        <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-600 dark:border-white/10 dark:bg-white/[0.04]">
                            <span>Action plan in the file</span>
                            <button type="button" x-show="focus" @click="focus = null" class="font-medium text-blue-600 hover:underline">Show all</button>
                        </div>
                        <ul class="max-h-[78vh] divide-y divide-gray-100 overflow-y-auto dark:divide-white/5">
                            <template x-for="r in rows" :key="r.line + '|' + r.no">
                                <li class="py-3 pr-3 text-[0.9375rem] leading-snug" :class="[focus === r.no ? 'bg-blue-50 dark:bg-blue-500/10' : '', r.status === 'error' ? 'bg-red-50/60' : '']" :style="'padding-left:' + (12 + (r.depth - 1) * 18) + 'px'">
                                    <button type="button" @click="setFocus(r)" class="block w-full whitespace-normal text-left">
                                        <span class="flex items-start gap-2">
                                            <span class="min-w-0 grow break-words">
                                                <span :class="r.leaf ? 'text-gray-700 dark:text-gray-300' : 'font-semibold text-gray-800 dark:text-gray-100'"><span class="mr-1 text-gray-400" x-text="r.no"></span><span x-text="r.name || '(no name)'"></span></span>
                                                <span class="mt-1 flex flex-wrap items-center gap-x-2.5 text-[0.8125rem] text-gray-500">
                                                    <span x-show="r.pic_name" x-text="r.pic_name"></span>
                                                    <span x-show="r.leaf" x-text="r.dates.length ? r.dates.length + (r.dates.length > 1 ? ' dates' : ' date') : 'no date'"></span>
                                                    <span x-show="r.leaf && r.dates.some(d => d.date)" class="font-medium text-gray-700 dark:text-gray-300" x-text="r.dates.filter(d => d.date).slice(0, 3).map(d => new Date(d.date + 'T00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })).join(' · ') + (r.dates.length > 3 ? ' · +' + (r.dates.length - 3) + ' more' : '')"></span>
                                                    <span x-show="edits[r.no]" class="font-medium text-amber-600">edited</span>
                                                </span>
                                            </span>
                                            <span class="shrink-0 rounded-md px-2 py-0.5 text-xs font-medium" :class="statusCls(r.status)" x-text="statusText(r.status)"></span>
                                        </span>
                                    </button>
                                    <template x-if="r.leaf && r.no">
                                        <div>
                                            <button type="button" @click="openDates = openDates === r.no ? null : r.no" class="mt-2 inline-flex h-9 items-center gap-2 rounded-lg border px-3.5 text-sm font-semibold transition" :class="openDates === r.no ? 'border-transparent bg-blue-600 text-white hover:bg-blue-500' : 'border-gray-200 bg-white text-gray-700 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200'"><i class="fa-solid text-xs" :class="openDates === r.no ? 'fa-check' : 'fa-calendar-plus'"></i><span x-text="openDates === r.no ? 'Done' : (r.dates.length ? 'Edit dates' : 'Add dates')"></span></button>
                                            <div x-show="openDates === r.no" class="mt-2 flex flex-wrap gap-2">
                                                <template x-for="(d, di) in r.dates" :key="di">
                                                    <span class="inline-flex items-center gap-1">
                                                        <input type="date" :value="d.date" :disabled="!d.new" :min="year + '-01-01'" :max="year + '-12-31'" @change="setDate(r, di, $event.target.value)"
                                                            class="h-10 rounded-lg border border-gray-200 bg-white px-2.5 text-sm text-gray-700 disabled:bg-gray-100 disabled:text-gray-400 dark:border-white/10 dark:bg-white/[0.04] dark:text-gray-200" :title="d.new ? '' : 'Already in the plan'">
                                                        <button type="button" x-show="d.new" @click="removeDate(r, di)" class="text-gray-400 hover:text-red-600" title="Remove this date"><i class="fa-solid fa-xmark text-sm"></i></button>
                                                    </span>
                                                </template>
                                                <button type="button" @click="r.dates.push({ date: '', new: true })" class="inline-flex h-10 items-center rounded-lg border border-dashed border-gray-300 px-3 text-sm font-medium text-gray-600 transition hover:border-blue-400 hover:text-blue-600"><i class="fa-solid fa-plus mr-1 text-[0.625rem]"></i>Add date</button>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-for="e in r.errors" :key="e"><p class="mt-1 text-xs font-medium text-red-600"><i class="fa-solid fa-circle-exclamation mr-1"></i><span x-text="e"></span></p></template>
                                    <template x-for="w in r.warnings" :key="w"><p class="mt-1 text-xs text-amber-600"><i class="fa-solid fa-triangle-exclamation mr-1"></i><span x-text="w"></span></p></template>
                                </li>
                            </template>
                        </ul>
                    </aside>

                    {{-- Schedule --}}
                    <div class="min-w-0">
                        <div class="mb-3 flex flex-wrap items-center gap-1.5">
                            <template x-for="m in 12" :key="m">
                                <button type="button" @click="month = m - 1" class="h-9 rounded-lg border px-3 text-sm font-medium transition" :class="month === m - 1 ? 'border-transparent bg-blue-600 text-white' : 'border-gray-200 text-gray-600 hover:border-blue-300'">
                                    <span x-text="monthNames[m - 1].slice(0, 3)"></span><span x-show="monthCount(m - 1)" class="ml-1 opacity-70" x-text="monthCount(m - 1)"></span>
                                </button>
                            </template>
                            <span class="ml-auto flex items-center gap-3 text-xs text-gray-500">
                                <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-sm bg-cyan-600"></i>To add</span>
                                <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-sm bg-slate-300"></i>Already planned</span>
                            </span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-white/10">
                            <div class="flex items-center justify-between border-b border-gray-100 bg-slate-50 px-4 py-3 dark:border-white/10 dark:bg-white/[0.04]">
                                <span class="text-lg font-semibold text-gray-800 dark:text-gray-100" x-text="monthNames[month] + ' ' + year"></span>
                                <span class="text-xs text-gray-500" x-show="focus" x-text="'Only ' + focus"></span>
                            </div>
                            <div class="grid grid-cols-7 border-b border-gray-100 text-center text-xs font-medium text-gray-500 dark:border-white/10">
                                <template x-for="w in weekdays" :key="w"><div class="py-2.5 text-sm" x-text="w"></div></template>
                            </div>
                            <div class="grid grid-cols-7">
                                <template x-for="(c, idx) in monthCells(month)" :key="idx">
                                    <div class="min-h-[124px] border-b border-r border-gray-100 p-1.5 dark:border-white/5" :class="c.date ? (holidays[c.date] ? 'bg-red-50/60' : (c.weekend ? 'bg-slate-50/70' : '')) : 'bg-gray-50/40'">
                                        <template x-if="c.date">
                                            <div>
                                                <div class="flex items-center justify-between px-0.5">
                                                    <span class="text-sm" :class="holidays[c.date] ? 'font-semibold text-red-600' : 'text-gray-500'" x-text="c.day" :title="holidays[c.date] || ''"></span>
                                                </div>
                                                <template x-for="e in (events[c.date] || []).slice(0, 3)" :key="e.no">
                                                    <div class="mt-1 truncate rounded-md px-1.5 py-1 text-xs font-medium" :class="e.new ? 'bg-cyan-600 text-white' : 'bg-slate-200 text-slate-600'" :title="e.no + ' ' + e.name"><span x-text="e.name"></span></div>
                                                </template>
                                                <p x-show="(events[c.date] || []).length > 3" class="mt-1 px-1 text-xs text-gray-500" x-text="'+' + ((events[c.date] || []).length - 3) + ' more'"></p>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <p x-show="!monthCount(month)" class="mt-2 text-center text-xs text-gray-400">Nothing planned in <span x-text="monthNames[month]"></span>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function apImport(cfg) {
            const token = document.querySelector('meta[name=csrf-token]')?.content || '';
            return {
                ...cfg, cpny: (cfg.companies[0] || {}).cpny_id || '', dept: (cfg.departments[0] || {}).id || '',
                file: null, rows: [], summary: {}, holidays: {}, events: {}, focus: null, month: 0, edits: {}, openDates: null, seq: 0, busy: '', error: '', drag: false, finished: '',
                monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                weekdays: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
                get years() { const c = new Date().getFullYear(); return [...new Set([c - 1, c, c + 1, c + 2, this.year])].sort(); },
                get deptName() { return (this.departments.find(d => d.id === this.dept) || {}).name || ''; },
                get q() { return new URLSearchParams({ cpny_id: this.cpny, department_id: this.dept, year: this.year }).toString(); },
                get templateUrl() { return this.urlTemplate + '?' + this.q; },
                get exportUrl() { return this.urlExport + '?' + this.q; },
                /** Same selection as the Action Plan screen, kept in this tab instead of in the URL. */
                init() {
                    let p = {};
                    try { p = JSON.parse(sessionStorage.getItem('actionPlanPick')) || {}; } catch (e) {}
                    if (this.companies.some(c => c.cpny_id === p.cpny)) this.cpny = p.cpny;
                    if (this.departments.some(d => d.id === p.dept)) this.dept = p.dept;
                    if (p.year) this.year = +p.year;
                    ['cpny', 'dept', 'year'].forEach(k => this.$watch(k, () => sessionStorage.setItem('actionPlanPick', JSON.stringify({ cpny: this.cpny, dept: this.dept, year: this.year }))));
                    if (location.search) history.replaceState(null, '', location.pathname); // old links with ?cpny_id=...
                },
                reset() { this.edits = {}; this.openDates = null; this.seq++; this.file = null; this.rows = []; this.summary = {}; this.events = {}; this.focus = null; this.error = ''; this.finished = ''; },
                statusText(s) { return { new: 'New', update: 'Updated', exists: 'In plan', error: 'Error' }[s]; },
                statusCls(s) { return { new: 'bg-cyan-100 text-cyan-800', update: 'bg-amber-100 text-amber-800', exists: 'bg-gray-100 text-gray-600', error: 'bg-red-100 text-red-700' }[s]; },
                form() { const f = new FormData(); f.append('file', this.file); f.append('cpny_id', this.cpny); f.append('department_id', this.dept); f.append('year', this.year); f.append('dates', JSON.stringify(this.edits)); return f; },
                async send(url) {
                    const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: this.form() });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Something went wrong (' + res.status + ').'));
                    return j;
                },
                async pick(f) {
                    if (!f) return;
                    this.reset(); this.file = f; this.busy = 'preview';
                    try {
                        const j = await this.send(this.urlPreview);
                        this.rows = j.rows; this.summary = j.summary; this.holidays = j.holidays || {};
                        this.buildEvents();
                        const first = Object.keys(this.events).sort()[0];
                        this.month = first ? +first.slice(5, 7) - 1 : 0;
                    } catch (e) { this.error = e.message; } finally { this.busy = ''; }
                },
                /** Keep the row's dates as corrected here and check the file again (nothing is saved yet). */
                setDate(r, i, value) {
                    if (value && +value.slice(0, 4) < 2000) return; // year still being typed
                    r.dates[i].date = value;
                    this.saveDates(r);
                },
                removeDate(r, i) { r.dates.splice(i, 1); this.saveDates(r); },
                saveDates(r) {
                    this.edits = { ...this.edits, [r.no]: r.dates.filter(d => d.new && d.date).map(d => d.date) };
                    this.recheck();
                },
                async recheck() {
                    const seq = ++this.seq;
                    this.busy = 'preview'; this.error = '';
                    try {
                        const j = await this.send(this.urlPreview);
                        if (seq !== this.seq) return;
                        this.rows = j.rows; this.summary = j.summary; this.buildEvents();
                    } catch (e) { if (seq === this.seq) this.error = e.message; } finally { if (seq === this.seq) this.busy = ''; }
                },
                async commit() {
                    if (this.busy || !this.file) return;
                    this.busy = 'commit'; this.error = '';
                    try {
                        const j = await this.send(this.urlCommit);
                        const s = j.summary;
                        this.finished = s.new + ' new item(s), ' + s.update + ' updated, ' + s.dates + ' date(s) added.';
                    } catch (e) { this.error = e.message; } finally { this.busy = ''; }
                },
                /** Dates of the file by day. A focused row shows its own dates and those of everything below it. */
                buildEvents() {
                    const ev = {};
                    this.rows.filter(r => r.leaf && (!this.focus || r.no === this.focus || r.no.startsWith(this.focus + '.')))
                        .forEach(r => r.dates.forEach(d => { (ev[d.date] = ev[d.date] || []).push({ no: r.no, name: r.name, new: d.new }); }));
                    this.events = ev;
                },
                setFocus(r) {
                    this.focus = this.focus === r.no ? null : r.no;
                    this.buildEvents();
                    const first = Object.keys(this.events).sort()[0];
                    if (first) this.month = +first.slice(5, 7) - 1;
                },
                monthCount(m) { const p = this.year + '-' + String(m + 1).padStart(2, '0'); return Object.entries(this.events).reduce((n, [d, l]) => n + (d.startsWith(p) ? l.length : 0), 0); },
                monthCells(m) {
                    const first = (new Date(this.year, m, 1).getDay() + 6) % 7, days = new Date(this.year, m + 1, 0).getDate(), cells = [];
                    const pad = n => String(n).padStart(2, '0');
                    for (let i = 0; i < first; i++) cells.push({});
                    for (let d = 1; d <= days; d++) cells.push({ day: d, date: this.year + '-' + pad(m + 1) + '-' + pad(d), weekend: (first + d - 1) % 7 >= 5 });
                    while (cells.length % 7) cells.push({});
                    return cells;
                },
            };
        }
    </script>
</x-app-layout>
