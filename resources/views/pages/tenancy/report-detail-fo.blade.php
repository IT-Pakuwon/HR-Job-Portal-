{{-- Fit Out Log > Report Detail FO: weekly report (Saturday to Friday) as General / Tenant / PIC FO. Preview = draft, "Simpan" stores the next version. --}}
<x-app-layout>
    <div class="max-w-9xl mx-auto w-full space-y-4 p-2" x-data="fitoutReport()" x-init="boot()">

        {{-- Report selector: same cards as Report Detail GA --}}
        <div class="grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="t in [
                { k: 'G', l: 'Weekly General', d: 'Semua tenant Fit Out dalam 1 minggu', i: '📋', c: 'bg-blue-100 dark:bg-blue-500/15' },
                { k: 'T', l: 'Weekly Tenant', d: 'Progress harian satu tenant', i: '🏬', c: 'bg-indigo-100 dark:bg-indigo-500/15' },
                { k: 'P', l: 'Weekly PIC FO', d: 'Tenant di bawah satu PIC Fit Out', i: '👷', c: 'bg-yellow-100 dark:bg-yellow-500/15' }]" :key="t.k">
                <a href="#" @click.prevent="setTab(t.k)"
                    :class="tab === t.k ? 'border-gray-900 ring-1 ring-gray-900 dark:border-gray-300 dark:ring-gray-300' : 'border-gray-200 dark:border-gray-700'"
                    class="group block rounded-xl border bg-white/70 p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-md dark:bg-gray-800/40 dark:hover:bg-gray-800/70">
                    <div class="flex items-center gap-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg text-lg" :class="t.c" x-text="t.i"></div>
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-gray-200" x-text="t.l"></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="t.d"></p>
                        </div>
                    </div>
                </a>
            </template>
        </div>

        {{-- FILTER PANEL --}}
        <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800/40">
            <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-2" :class="tab === 'G' ? 'lg:grid-cols-3' : 'lg:grid-cols-4'">
                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Mall <span class="text-red-500">*</span></label>
                    <select x-model="site" @change="reset()" class="form-input w-full">
                        <template x-for="m in malls" :key="m.id"><option :value="m.id" x-text="m.name"></option></template>
                    </select>
                </div>
                <div x-show="tab === 'T'" x-cloak class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Pilih Tenant (Renovation / Fit Out / Pull Out) <span class="text-red-500">*</span></label>
                    <select x-model="tenant" @change="reset()" class="form-input w-full">
                        <option value="">Pilih tenant</option>
                        <template x-for="t in mall().tenants" :key="t.eid"><option :value="t.eid" x-text="t.label"></option></template>
                    </select>
                </div>
                <div x-show="tab === 'P'" x-cloak class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Pilih PIC Fit Out <span class="text-red-500">*</span></label>
                    <select x-model="pic" @change="reset()" class="form-input w-full">
                        <option value="">Pilih PIC</option>
                        <template x-for="p in mall().pics" :key="p.username"><option :value="p.username" x-text="p.label"></option></template>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Periode <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-2">
                        <input type="date" x-model="date" @change="fromChanged()" class="form-input w-full" title="Dari">
                        <span class="text-gray-400">–</span>
                        <input type="date" x-model="dateTo" :min="date" @change="reset()" class="form-input w-full" title="Sampai">
                    </div>
                </div>
                <div class="flex flex-wrap items-end justify-end gap-2">
                    <a x-show="pv" x-cloak :href="exportUrl('xlsx')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400">Excel</a>
                    <a x-show="pv" x-cloak :href="exportUrl('pdf')" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">PDF</a>
                    <button type="button" @click="generate()" :disabled="loading || !canGenerate()" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800 disabled:opacity-40"><span x-text="loading ? 'Memuat...' : 'Generate Preview'"></span></button>
                </div>
            </div>
            <p x-show="err" x-cloak class="mt-4 text-sm font-semibold text-red-600" x-text="err"></p>
        </div>

        <p x-show="!pv && !loading && !err" class="rounded-xl border border-dashed border-gray-200 px-4 py-12 text-center text-sm text-gray-400 dark:border-white/10">Pilih mall dan minggu, lalu klik Generate Preview.</p>

        <template x-if="pv">
            <div class="space-y-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="pv.data.title"></h3>
                    </div>

                    {{-- header cards --}}
                    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Periode Minggu</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.label"></p></div>
                        <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500" x-text="pv.data.type === 'T' ? 'Mall & Lantai' : 'Mall'"></p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.type === 'T' ? pv.data.mall + ' · ' + (pv.data.head.floor || '-') : pv.data.mall"></p></div>
                        <div x-show="pv.data.type !== 'T'" class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Cakupan PIC FO</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.scope_name"></p></div>
                        <template x-if="pv.data.type === 'T'">
                            <div class="contents">
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Tipe Tenant</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="(pv.data.head.type || '-') + ' (' + pv.data.head.items + ' item)'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">PIC FO</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.head.pic || '-- Belum Ditugaskan --'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Durasi Fit Out</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.head.week_no ? 'Minggu ke-' + pv.data.head.week_no : '-'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Target Selesai</p><p class="mt-0.5 text-sm font-bold text-gray-900 dark:text-white" x-text="pv.data.head.target || '-'"></p></div>
                            </div>
                        </template>
                    </div>
                    <p x-show="pv.data.type !== 'T'" class="mt-3 text-xs text-gray-500">Aturan data: % Akhir Minggu, Foto, Catatan, PIC dan Tanggal diambil dari <b>1 Daily Report paling terakhir</b> di minggu tersebut (bukan rata-rata / akumulasi).</p>
                </div>

                {{-- General + PIC FO --}}
                <template x-if="pv.data.type !== 'T'">
                    <div class="space-y-4">
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <template x-for="k in kpis()" :key="k.l">
                                <div class="rounded-xl border p-4" :class="k.cls"><p class="text-[0.6875rem] font-semibold uppercase tracking-wider opacity-80" x-text="k.l"></p><p class="mt-1 text-2xl font-bold" x-text="k.v"></p><p x-show="k.s" class="mt-0.5 text-xs opacity-70" x-text="k.s"></p></div>
                            </template>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-white/5"><tr>
                                    <th class="px-3 py-2.5">#</th><th class="px-3 py-2.5">Unit &amp; Tenant</th><th class="px-3 py-2.5">PIC FO (Terakhir)</th><th class="px-3 py-2.5">% Awal</th><th class="px-3 py-2.5">% Akhir</th><th class="px-3 py-2.5">Selisih %</th><th class="px-3 py-2.5">Tanggal Laporan Terakhir</th><th class="px-3 py-2.5">Foto Terakhir</th><th class="px-3 py-2.5">Catatan Terakhir</th>
                                </tr></thead>
                                <tbody>
                                    <template x-for="(r, i) in pv.data.rows" :key="r.unit_eid">
                                        <tr class="border-t border-gray-100 align-top dark:border-white/[0.06]" :class="r.no_report ? 'bg-red-50/70 dark:bg-red-500/10' : ''">
                                            <td class="px-3 py-2.5 text-gray-500" x-text="i + 1"></td>
                                            <td class="px-3 py-2.5"><p class="font-bold text-gray-900 dark:text-white" x-text="r.unit + ' — ' + r.tenant"></p><p class="text-xs text-gray-500" x-text="[r.floor, r.type, r.status].filter(Boolean).join(' · ')"></p></td>
                                            <td class="px-3 py-2.5 text-gray-700 dark:text-gray-200" x-text="r.pic || '-- Belum Ditugaskan --'"></td>
                                            <td class="px-3 py-2.5 font-semibold" x-text="r.awal + '%'"></td>
                                            <td class="px-3 py-2.5 font-semibold" x-text="r.akhir + '%'"></td>
                                            <td class="px-3 py-2.5 font-semibold" :class="r.selisih > 0 ? 'text-green-700' : r.stuck ? 'text-amber-700' : 'text-gray-700'" x-text="(r.selisih >= 0 ? '+' : '') + r.selisih + '%' + (r.stuck ? ' (Stuck)' : '')"></td>
                                            <td class="px-3 py-2.5 text-gray-700 dark:text-gray-200" x-text="r.last_date || '-'"></td>
                                            <td class="px-3 py-2.5"><a x-show="r.photo_url" :href="r.photo_url" target="_blank" class="inline-flex items-center gap-2"><img :src="r.photo_url" loading="lazy" class="h-10 w-10 rounded-md object-cover"><span class="text-xs text-gray-500" x-text="r.photos + ' foto'"></span></a><span x-show="!r.photo_url" class="text-gray-400">-</span></td>
                                            <td class="max-w-xs px-3 py-2.5" :class="r.no_report ? 'font-semibold text-red-700' : 'text-gray-700 dark:text-gray-200'" x-text="r.no_report ? 'Tidak Ada Laporan Minggu Ini' : (r.notes || '-')"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!pv.data.rows.length"><td colspan="9" class="px-3 py-10 text-center text-gray-500">Tidak ada tenant berstatus Renovation / Under Fit Out / Pull Out untuk filter ini.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                {{-- Tenant --}}
                <template x-if="pv.data.type === 'T'">
                    <div class="space-y-4">
                        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-white/5"><tr>
                                    <th class="px-3 py-2.5">Tanggal</th><th class="px-3 py-2.5">% Progress Keseluruhan</th><th class="px-3 py-2.5" x-text="'Progress Per Item (' + (pv.data.head.type || '-') + ' · ' + pv.data.head.items + ' item)'"></th><th class="px-3 py-2.5">Foto</th><th class="px-3 py-2.5">Catatan</th><th class="px-3 py-2.5">PIC FO</th>
                                </tr></thead>
                                <tbody>
                                    <template x-for="d in pv.data.days" :key="d.date">
                                        <tr class="border-t border-gray-100 align-top dark:border-white/[0.06]" :class="d.has ? '' : 'bg-red-50/70 dark:bg-red-500/10'">
                                            <td class="whitespace-nowrap px-3 py-2.5"><p class="font-semibold text-gray-900 dark:text-white" x-text="d.label"></p><span class="mt-1 inline-block rounded-md px-1.5 py-0.5 text-[0.6875rem] font-semibold" :class="d.weekend ? 'bg-gray-100 text-gray-600' : 'bg-blue-50 text-blue-700'" x-text="d.kind"></span></td>
                                            <td class="px-3 py-2.5"><p class="font-bold" x-text="d.progress + '%'"></p><p x-show="d.carried" class="text-[0.6875rem] text-gray-500">(% terakhir sebelumnya)</p></td>
                                            <td class="px-3 py-2.5 text-xs">
                                                <p x-show="!d.items.length" class="text-gray-400">-</p>
                                                <p x-show="d.items.length" class="mb-1 font-semibold text-gray-700 dark:text-gray-200" x-text="d.done + ' selesai · ' + d.on + ' on progress · ' + (d.total - d.done - d.on) + ' belum'"></p>
                                                <ul class="space-y-0.5"><template x-for="i in d.items" :key="i.name"><li class="flex gap-2"><span class="w-24 shrink-0 font-semibold" :class="i.status === 'D' ? 'text-green-700' : i.status === 'P' ? 'text-blue-700' : 'text-gray-500'" x-text="i.label"></span><span class="text-gray-700 dark:text-gray-200" x-text="i.name"></span></li></template></ul>
                                            </td>
                                            <td class="px-3 py-2.5"><div class="flex gap-1"><template x-for="u in d.photo_urls" :key="u"><a :href="u" target="_blank"><img :src="u" loading="lazy" class="h-10 w-10 rounded-md object-cover"></a></template></div><span x-show="!d.photos" class="text-gray-400">-</span><span x-show="d.photos > 3" class="text-[0.6875rem] text-gray-500" x-text="'+' + (d.photos - 3)"></span></td>
                                            <td class="max-w-xs px-3 py-2.5" :class="d.has ? 'text-gray-700 dark:text-gray-200' : 'font-semibold text-red-700'" x-text="d.has ? (d.notes || '-') : 'Tidak Ada Laporan'"></td>
                                            <td class="px-3 py-2.5 text-gray-700 dark:text-gray-200" x-text="d.by || pv.data.head.pic || '-- Belum Ditugaskan --'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        {{-- chart --}}
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">Grafik % Progress</h4>
                                <div class="flex items-center gap-4 text-xs text-gray-500">
                                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full border-2 border-blue-600 bg-white"></span>Ada laporan</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full border-2 border-rose-600 bg-white"></span>Tidak ada laporan</span>
                                </div>
                            </div>
                            <div x-init="watchChart($el)" x-html="chartSvg()" class="w-full"></div>
                        </div>

                        {{-- summary --}}
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <h4 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">Ringkasan Mingguan Tenant</h4>
                            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase text-gray-500">% Awal Minggu</p><p class="mt-0.5 text-lg font-bold" x-text="pv.data.sum.awal + '%'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase text-gray-500">% Akhir Minggu (data terakhir)</p><p class="mt-0.5 text-lg font-bold" x-text="pv.data.sum.akhir + '%'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase text-gray-500">Total Kenaikan</p><p class="mt-0.5 text-lg font-bold" :class="pv.data.sum.rise > 0 ? 'text-green-700' : 'text-amber-700'" x-text="(pv.data.sum.rise >= 0 ? '+' : '') + pv.data.sum.rise + '%'"></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase text-gray-500">Laporan Masuk</p><p class="mt-0.5 text-lg font-bold"><span x-text="pv.data.sum.reports"></span> laporan <span class="text-xs font-normal text-gray-500" x-text="'(Hari kerja efektif: ' + pv.data.sum.effective + ')'"></span></p></div>
                                <div class="rounded-lg border border-gray-200 px-4 py-3 dark:border-white/10"><p class="text-[0.6875rem] font-semibold uppercase text-gray-500">Kepatuhan PIC (Hari Kerja)</p><p class="mt-0.5 text-lg font-bold" :class="pv.data.sum.missed ? 'text-red-600' : 'text-green-700'"><span x-text="pv.data.sum.effective ? Math.round(pv.data.sum.reported_work / pv.data.sum.effective * 100) + '%' : '-'"></span> <span class="text-xs font-normal text-gray-500" x-text="'(' + pv.data.sum.reported_work + '/' + pv.data.sum.effective + ' · Bolos: ' + pv.data.sum.missed + ')'"></span></p></div>
                            </div>
                            <p class="mt-3 text-[0.6875rem] font-semibold uppercase text-gray-500">Item checklist baru selesai minggu ini</p>
                            <p class="mt-0.5 text-sm text-gray-700 dark:text-gray-200" x-text="pv.data.sum.finished.length ? pv.data.sum.finished.join(', ') : 'Belum ada item baru yang selesai di minggu ini.'"></p>
                        </div>
                    </div>
                </template>

            </div>
        </template>
    </div>

    <script>
        function fitoutReport() {
            const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
            const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const fmt = d => DAYS[d.getDay()] + ', ' + d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear();
            return {
                tab: 'G', malls: [], site: '', date: '', dateTo: '', tenant: '', pic: '', pv: null, loading: false, err: '',
                async boot() {
                    try {
                        const r = await fetch(@json(route('tenantsupport.fitoutreport.options')), { headers: { Accept: 'application/json' } });
                        const j = await r.json(); this.malls = j.malls; this.date = this.weekStart(j.today); this.dateTo = this.addDays(this.date, 6); this.site = this.malls[0] ? this.malls[0].id : '';
                    } catch (e) { this.err = 'Could not load the malls.'; }
                },
                mall() { return this.malls.find(m => m.id === this.site) || { tenants: [], pics: [] }; },
                setTab(t) { this.tab = t; this.reset(); },
                reset() { this.pv = null; this.err = ''; },
                weekStart(d) { const x = new Date(d + 'T00:00:00'); while (x.getDay() !== 6) x.setDate(x.getDate() - 1); return this.iso(x); },
                iso(x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); },
                addDays(d, n) { const x = new Date(d + 'T00:00:00'); x.setDate(x.getDate() + n); return this.iso(x); },
                // picking a new start date moves the end date 6 days on (one week); the end date can then be changed freely
                fromChanged() { if (this.date) this.dateTo = this.addDays(this.date, 6); this.reset(); },
                canGenerate() { return this.site && this.date && this.dateTo && this.dateTo >= this.date && (this.tab === 'G' || (this.tab === 'T' && this.tenant) || (this.tab === 'P' && this.pic)); },
                weekLabel() {
                    if (!this.date || !this.dateTo) return '';
                    const d = new Date(this.date + 'T00:00:00'), e = new Date(this.dateTo + 'T00:00:00');
                    const week = d.getDay() === 6 && Math.round((e - d) / 86400000) === 6;
                    return (week ? 'Weekly Report: ' : 'Report Periode: ') + fmt(d) + ' – ' + fmt(e);
                },
                query(extra = {}) {
                    const p = new URLSearchParams({ type: this.tab, site: this.site, date: this.date, date_to: this.dateTo, scope: this.tab === 'T' ? this.tenant : (this.tab === 'P' ? this.pic : ''), ...extra });
                    return p.toString();
                },
                async generate() {
                    this.err = ''; this.loading = true;
                    try {
                        const r = await fetch(@json(route('tenantsupport.fitoutreport.preview')) + '?' + this.query(), { headers: { Accept: 'application/json' } });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) { this.err = j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Could not build the report.'); this.pv = null; }
                        else this.pv = j;
                    } catch (e) { this.err = 'Network error. Try again.'; }
                    this.loading = false;
                },
                exportUrl(fmt) { return @json(route('tenantsupport.fitoutreport.export')) + '?' + this.query({ format: fmt }); },
                kpis() {
                    const k = this.pv.data.kpi, red = 'border-red-200 bg-red-50 text-red-700', amber = 'border-amber-200 bg-amber-50 text-amber-700', plain = 'border-gray-200 bg-white text-gray-900 dark:border-white/[0.06] dark:bg-white/5 dark:text-white';
                    return this.pv.data.type === 'P' ? [
                        { l: 'Total tenant yang dipegang', v: k.total + ' tenant', cls: plain },
                        { l: 'Total laporan periode ini', v: k.reports + ' laporan', cls: plain },
                        { l: 'Tenant yang bolong laporan', v: k.no_report + ' tenant', cls: k.no_report ? red : plain },
                        { l: 'Rata-rata kenaikan progress', v: (k.avg_rise >= 0 ? '+' : '') + k.avg_rise + '%', cls: plain },
                    ] : [
                        { l: 'Total tenant aktif', v: k.total + ' tenant', cls: plain },
                        { l: 'Rata-rata progress akhir', v: k.avg + '%', s: 'Dari data daily terakhir', cls: plain },
                        { l: 'Tenant tanpa laporan periode ini', v: k.no_report + ' tenant', cls: k.no_report ? red : plain },
                        { l: 'Tenant progress stuck (selisih 0%)', v: k.stuck + ' tenant', cls: k.stuck ? amber : plain },
                    ];
                },
                // The progress chart is drawn as one SVG string at the width of its box (fixed 280px height), redrawn when the box is resized.
                chartW: 900,
                watchChart(el) {
                    const set = () => { const w = Math.round(el.clientWidth); if (w > 240 && w !== this.chartW) this.chartW = w; };
                    set();
                    if (window.ResizeObserver) new ResizeObserver(set).observe(el);
                },
                chartSvg() {
                    if (!this.pv || !this.pv.data.days) return '';
                    const days = this.pv.data.days, n = days.length, W = this.chartW, H = 280, L = 48, R = 24, T = 30, B = 44;
                    const iw = W - L - R, ih = H - T - B;
                    const Y = v => T + ih - (Math.max(0, Math.min(100, v)) / 100) * ih;
                    const X = i => n > 1 ? L + i * iw / (n - 1) : L + iw / 2;
                    const every = Math.ceil(n / Math.max(2, Math.floor(iw / 64)));
                    const showAt = i => n <= 10 || i % every === 0 || i === n - 1;
                    let s = '';
                    [0, 25, 50, 75, 100].forEach(g => {
                        s += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(g) + '" y2="' + Y(g) + '" stroke="rgba(148,163,184,.35)" stroke-width="1"' + (g ? ' stroke-dasharray="3 5"' : '') + '/>'
                           + '<text x="' + (L - 10) + '" y="' + (Y(g) + 4) + '" text-anchor="end" font-size="11" fill="#94a3b8">' + g + '%</text>';
                    });
                    const pts = days.map((d, i) => [X(i), Y(d.progress)]);
                    const line = pts.map(p => p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ');
                    s += '<polygon points="' + pts[0][0].toFixed(1) + ',' + Y(0) + ' ' + line + ' ' + pts[n - 1][0].toFixed(1) + ',' + Y(0) + '" fill="#2563eb" fill-opacity="0.07"/>';
                    s += '<polyline points="' + line + '" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
                    days.forEach((d, i) => {
                        const x = pts[i][0], y = pts[i][1], c = d.has ? '#2563eb' : '#e11d48', dm = d.date.slice(8, 10) + '/' + d.date.slice(5, 7);
                        s += '<circle cx="' + x.toFixed(1) + '" cy="' + y.toFixed(1) + '" r="4.5" fill="#fff" stroke="' + c + '" stroke-width="2.5"/>';
                        if (showAt(i)) {
                            s += '<text x="' + x.toFixed(1) + '" y="' + (y - 11).toFixed(1) + '" text-anchor="middle" font-size="11" font-weight="600" fill="#475569">' + d.progress + '%</text>';
                            s += '<text x="' + x.toFixed(1) + '" y="' + (H - 22) + '" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b">' + (n <= 10 ? d.short : dm) + '</text>';
                            if (n <= 10) s += '<text x="' + x.toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="10" fill="#94a3b8">' + dm + '</text>';
                        }
                    });

                    return '<svg width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '" style="display:block;max-width:100%">' + s + '</svg>';
                },
            };
        }
    </script>
</x-app-layout>
