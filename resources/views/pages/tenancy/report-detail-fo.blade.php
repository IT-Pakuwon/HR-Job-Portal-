{{-- Fit Out Log > Report Detail FO: weekly report (Saturday to Friday) as General / Tenant / PIC FO. Preview = draft, "Simpan" stores the next version. --}}
<x-app-layout>
    <div class="max-w-9xl mx-auto w-full space-y-4 p-2" x-data="fitoutReport()" x-init="boot()">

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/[0.06]">
                <div>
                    <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100">Report Detail FO</h2>
                    <p class="text-xs text-gray-500">Periode 7 hari: Sabtu s/d Jumat · dari Daily Report PIC Fit Out</p>
                </div>
                <div class="flex gap-5">
                    <template x-for="t in [{ k: 'G', l: 'Weekly General' }, { k: 'T', l: 'Weekly Tenant' }, { k: 'P', l: 'Weekly PIC FO' }]" :key="t.k">
                        <button type="button" @click="setTab(t.k)" :class="tab === t.k ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'" class="-mb-px border-b-2 py-1 text-sm font-semibold transition" x-text="t.l"></button>
                    </template>
                </div>
            </div>

            {{-- form --}}
            <div class="grid gap-3 px-5 py-4 md:grid-cols-2" :class="tab === 'G' ? 'xl:grid-cols-[1fr_1fr_auto]' : 'xl:grid-cols-[1fr_1.4fr_1fr_auto]'">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Mall <span class="text-red-500">*</span>
                    <select x-model="site" @change="reset()" class="mt-1 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <template x-for="m in malls" :key="m.id"><option :value="m.id" x-text="m.name"></option></template>
                    </select>
                </label>
                <label x-show="tab === 'T'" x-cloak class="text-xs font-semibold text-gray-600 dark:text-gray-300">Pilih Tenant (Renovation / Fit Out / Pull Out) <span class="text-red-500">*</span>
                    <select x-model="tenant" @change="reset()" class="mt-1 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <option value="">Pilih tenant</option>
                        <template x-for="t in mall().tenants" :key="t.eid"><option :value="t.eid" x-text="t.label"></option></template>
                    </select>
                </label>
                <label x-show="tab === 'P'" x-cloak class="text-xs font-semibold text-gray-600 dark:text-gray-300">Pilih PIC Fit Out <span class="text-red-500">*</span>
                    <select x-model="pic" @change="reset()" class="mt-1 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        <option value="">Pilih PIC</option>
                        <template x-for="p in mall().pics" :key="p.username"><option :value="p.username" x-text="p.label"></option></template>
                    </select>
                </label>
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Periode Minggu (Sabtu – Jumat) <span class="text-red-500">*</span>
                    <input type="date" x-model="date" @change="reset()" class="mt-1 h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm font-normal text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                </label>
                <div class="flex items-end"><button type="button" @click="generate()" :disabled="loading || !canGenerate()" class="h-10 w-full rounded-lg bg-blue-600 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-40"><span x-text="loading ? 'Memuat...' : 'Generate Preview'"></span></button></div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-dashed border-gray-200 px-5 py-3 dark:border-white/10">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="weekLabel()"></p>
                <p x-show="err" class="text-sm font-semibold text-red-600" x-text="err"></p>
            </div>
        </div>

        <p x-show="!pv && !loading && !err" class="rounded-xl border border-dashed border-gray-200 px-4 py-12 text-center text-sm text-gray-400 dark:border-white/10">Pilih mall dan minggu, lalu klik Generate Preview.</p>

        <template x-if="pv">
            <div class="space-y-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="pv.data.title"></h3>
                        <div class="flex items-center gap-2">
                            <select x-show="pv.versions.length" x-model="ver" @change="generate()" class="h-8 rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-white/10 dark:bg-white/5">
                                <option value="">Draft terbaru</option>
                                <template x-for="v in pv.versions" :key="v.v"><option :value="v.v" x-text="'v' + v.v + ' · ' + v.at + ' · ' + v.by"></option></template>
                            </select>
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="pv.saved_version ? 'bg-green-50 text-green-700' : 'bg-blue-50 text-blue-700'" x-text="pv.saved_version ? 'Tersimpan v' + pv.saved_version : 'Draft Preview (akan disimpan sebagai v' + pv.next_version + ')'"></span>
                        </div>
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
                            <h4 class="mb-2 text-sm font-bold text-gray-900 dark:text-white">Grafik % Progress (Sabtu → Jumat)</h4>
                            <svg viewBox="0 0 720 230" class="w-full">
                                <template x-for="g in [0, 25, 50, 75, 100]" :key="g"><g><line x1="50" x2="700" :y1="190 - g * 1.6" :y2="190 - g * 1.6" stroke="currentColor" class="text-gray-200 dark:text-white/10" stroke-width="1"/><text x="42" :y="194 - g * 1.6" text-anchor="end" class="fill-gray-400" font-size="12" x-text="g + '%'"></text></g></template>
                                <polyline :points="chart().map(p => p.x + ',' + p.y).join(' ')" fill="none" stroke="#2563eb" stroke-width="3"/>
                                <template x-for="p in chart()" :key="p.l"><g><circle :cx="p.x" :cy="p.y" r="5" :fill="p.has ? '#2563eb' : '#e11d48'"/><text :x="p.x" :y="p.y - 12" text-anchor="middle" font-size="12" font-weight="700" class="fill-gray-700" x-text="p.v + '%'"></text><text :x="p.x" y="218" text-anchor="middle" font-size="13" class="fill-gray-500" x-text="p.l"></text></g></template>
                            </svg>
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

                {{-- actions --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white px-5 py-3 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <div class="flex gap-2">
                        <a :href="exportUrl('xlsx')" class="inline-flex h-9 items-center gap-2 rounded-lg border border-gray-200 px-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200"><i class="fa-solid fa-file-excel text-green-600"></i><span x-text="'Export Weekly ' + pv.data.type_label + ' – Excel'"></span></a>
                        <a :href="exportUrl('pdf')" class="inline-flex h-9 items-center gap-2 rounded-lg border border-gray-200 px-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200"><i class="fa-solid fa-file-pdf text-red-500"></i><span x-text="'Export Weekly ' + pv.data.type_label + ' – PDF'"></span></a>
                    </div>
                    <div class="flex items-center gap-3">
                        <p x-show="msg" class="text-sm font-semibold text-green-600" x-text="msg"></p>
                        <button type="button" x-show="!pv.saved_version" @click="save()" :disabled="saving" class="h-9 rounded-lg bg-blue-600 px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-700 disabled:opacity-50" x-text="saving ? 'Menyimpan...' : 'Simpan Weekly Report (v' + pv.next_version + ')'"></button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function fitoutReport() {
            const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
            const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const fmt = d => DAYS[d.getDay()] + ', ' + d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear();
            return {
                tab: 'G', malls: [], site: '', date: '', tenant: '', pic: '', pv: null, ver: '', loading: false, saving: false, err: '', msg: '',
                async boot() {
                    try {
                        const r = await fetch(@json(route('tenantsupport.fitoutreport.options')), { headers: { Accept: 'application/json' } });
                        const j = await r.json(); this.malls = j.malls; this.date = j.today; this.site = this.malls[0] ? this.malls[0].id : '';
                    } catch (e) { this.err = 'Could not load the malls.'; }
                },
                mall() { return this.malls.find(m => m.id === this.site) || { tenants: [], pics: [] }; },
                setTab(t) { this.tab = t; this.reset(); },
                reset() { this.pv = null; this.ver = ''; this.err = ''; this.msg = ''; },
                canGenerate() { return this.site && this.date && (this.tab === 'G' || (this.tab === 'T' && this.tenant) || (this.tab === 'P' && this.pic)); },
                weekLabel() {
                    if (!this.date) return '';
                    const d = new Date(this.date + 'T00:00:00'); while (d.getDay() !== 6) d.setDate(d.getDate() - 1);
                    const e = new Date(d); e.setDate(e.getDate() + 6);
                    return 'Weekly Report: ' + fmt(d) + ' – ' + fmt(e);
                },
                query(extra = {}) {
                    const p = new URLSearchParams({ type: this.tab, site: this.site, date: this.date, scope: this.tab === 'T' ? this.tenant : (this.tab === 'P' ? this.pic : ''), ...extra });
                    if (this.ver) p.set('v', this.ver);
                    return p.toString();
                },
                async generate() {
                    this.err = ''; this.msg = ''; this.loading = true;
                    try {
                        const r = await fetch(@json(route('tenantsupport.fitoutreport.preview')) + '?' + this.query(), { headers: { Accept: 'application/json' } });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) { this.err = j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Could not build the report.'); this.pv = null; }
                        else this.pv = j;
                    } catch (e) { this.err = 'Network error. Try again.'; }
                    this.loading = false;
                },
                async save() {
                    this.saving = true; this.msg = ''; this.err = '';
                    try {
                        const r = await fetch(@json(route('tenantsupport.fitoutreport.save')), { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ type: this.tab, site: this.site, date: this.date, scope: this.tab === 'T' ? this.tenant : (this.tab === 'P' ? this.pic : '') }) });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) { this.err = j.message || 'Could not save.'; }
                        else { this.ver = ''; await this.generate(); this.msg = 'Tersimpan sebagai v' + j.version; }
                    } catch (e) { this.err = 'Network error. Try again.'; }
                    this.saving = false;
                },
                exportUrl(fmt) { return @json(route('tenantsupport.fitoutreport.export')) + '?' + this.query({ format: fmt }); },
                kpis() {
                    const k = this.pv.data.kpi, red = 'border-red-200 bg-red-50 text-red-700', amber = 'border-amber-200 bg-amber-50 text-amber-700', plain = 'border-gray-200 bg-white text-gray-900 dark:border-white/[0.06] dark:bg-white/5 dark:text-white';
                    return this.pv.data.type === 'P' ? [
                        { l: 'Total tenant yang dipegang', v: k.total + ' tenant', cls: plain },
                        { l: 'Total laporan seminggu ini', v: k.reports + ' laporan', cls: plain },
                        { l: 'Tenant yang bolong laporan', v: k.no_report + ' tenant', cls: k.no_report ? red : plain },
                        { l: 'Rata-rata kenaikan progress', v: (k.avg_rise >= 0 ? '+' : '') + k.avg_rise + '%', cls: plain },
                    ] : [
                        { l: 'Total tenant aktif', v: k.total + ' tenant', cls: plain },
                        { l: 'Rata-rata progress akhir', v: k.avg + '%', s: 'Dari data daily terakhir', cls: plain },
                        { l: 'Tenant tanpa laporan minggu ini', v: k.no_report + ' tenant', cls: k.no_report ? red : plain },
                        { l: 'Tenant progress stuck (selisih 0%)', v: k.stuck + ' tenant', cls: k.stuck ? amber : plain },
                    ];
                },
                chart() { return this.pv.data.days.map((d, i) => ({ x: 70 + i * 105, y: 190 - d.progress * 1.6, v: d.progress, l: d.short, has: d.has })); },
            };
        }
    </script>
</x-app-layout>
