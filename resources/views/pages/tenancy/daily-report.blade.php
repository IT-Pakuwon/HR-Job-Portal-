{{-- Tenancy Support > Daily Report PIC Fit Out. Desktop: unit list on the left, the report of the selected unit on the right. Phone: the list, and the report as a full-screen sheet with a bottom navigation. --}}
<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2 pb-24 lg:pb-2" x-data="dailyReport()" x-init="boot()">
        <div class="grid gap-3 lg:grid-cols-[23rem_minmax(0,1fr)] lg:items-start">

            {{-- left: every unit in Fit Out / Renovasi / Pull Out, filter per status --}}
            <div class="flex flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] lg:h-[calc(100vh-7.5rem)]">
                <div class="flex shrink-0 items-center gap-3 border-b border-gray-100 px-4 py-3.5 dark:border-white/[0.06]">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-solid fa-clipboard-check"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100">Daily Report PIC Fit Out</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Pilih unit untuk mengisi laporan</p>
                    </div>
                </div>

                <div class="shrink-0 space-y-3 border-b border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                    {{-- Unit Saya / Semua Unit / Arsip: underline tabs --}}
                    <div class="flex gap-5 border-b border-gray-100 dark:border-white/[0.06]">
                        <template x-for="t in [{ k: 'mine', l: 'Unit Saya', show: true }, { k: 'all', l: 'Semua Unit', show: isAdmin }, { k: 'archive', l: 'Arsip', show: true }]" :key="t.k">
                            <button type="button" x-show="t.show" @click="tab = t.k" :class="tab === t.k ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'" class="-mb-px border-b-2 pb-2 text-sm font-semibold transition" x-text="t.l"></button>
                        </template>
                    </div>

                    <div x-show="siteOpts.length > 1" x-cloak class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-building"></i></span>
                        <select x-model="flt.site" title="Site" class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-0 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                            <option value="">All Sites</option>
                            <template x-for="o in siteOpts" :key="o.id"><option :value="o.id" x-text="o.name"></option></template>
                        </select>
                    </div>

                    <div x-show="tenantOpts.length > 1" x-cloak class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-shop"></i></span>
                        <select x-model="flt.tenant" title="Tenant" class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-0 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                            <option value="">All Tenants</option>
                            <template x-for="t in tenantOpts" :key="t"><option :value="t" x-text="t"></option></template>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative min-w-0 flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-xs text-gray-400"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="search" x-model="flt.q" placeholder="Cari unit / tenant" class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-3 text-sm text-gray-800 placeholder:text-gray-400 focus:border-blue-500 focus:bg-white focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        </div>
                        <button type="button" x-show="tab === 'all'" x-cloak @click="exOpen = !exOpen" :class="exOpen ? 'border-blue-600 text-blue-600' : 'border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-300'" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border bg-white px-3 text-sm font-semibold transition hover:bg-gray-50 dark:bg-white/5" title="Weekly report"><i class="fa-solid fa-file-export"></i><span class="hidden sm:inline">Export</span></button>
                    </div>

                    {{-- Weekly Report (admin): one row, opens from the Export button --}}
                    <div x-show="tab === 'all' && exOpen" x-cloak class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                        <p class="mb-2 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Weekly Report</p>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="text-[0.6875rem] text-gray-500">Dari<input type="date" x-model="ex.from" class="mt-1 h-9 w-full rounded-lg border border-gray-200 bg-white px-2 text-sm text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100"></label>
                            <label class="text-[0.6875rem] text-gray-500">Sampai<input type="date" x-model="ex.to" class="mt-1 h-9 w-full rounded-lg border border-gray-200 bg-white px-2 text-sm text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100"></label>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <a :href="exportUrl('pdf')" class="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-200"><i class="fa-solid fa-file-pdf text-red-500"></i>PDF</a>
                            <a :href="exportUrl('xlsx')" class="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-white/5 dark:text-gray-200"><i class="fa-solid fa-file-excel text-green-600"></i>Excel</a>
                        </div>
                    </div>

                    {{-- status chips: one scrollable row --}}
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="c in chips" :key="c.k">
                            <button type="button" @click="flt.status = c.k"
                                :class="flt.status === c.k ? (c.k === 'LATE' ? 'bg-red-600 text-white' : 'bg-blue-600 text-white') : (c.k === 'LATE' ? 'bg-red-50 text-red-700 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-300' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-white/15')"
                                class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold transition">
                                <span x-text="c.l"></span><span class="opacity-70" x-text="counts[c.k]"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    <p x-show="loading" class="px-4 py-10 text-center text-sm text-gray-400">Loading...</p>
                    <p x-show="!loading && !list.length" x-cloak class="px-4 py-10 text-center text-sm text-gray-500" x-text="!shown.length ? (tab === 'mine' ? 'Belum ada unit yang Anda pegang sebagai PIC Fit Out.' : 'Tidak ada unit Under Fit Out, Renovasi atau Pull Out.') : 'Tidak ada unit yang cocok.'"></p>
                    <template x-for="u in paged" :key="u.eid">
                        <button type="button" @click="open(u)" :class="selEid === u.eid ? 'bg-blue-50/70 dark:bg-blue-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/[0.03]'" class="relative block w-full border-b border-gray-100 px-4 py-3.5 text-left transition dark:border-white/[0.06]">
                            <span x-show="selEid === u.eid" class="absolute inset-y-0 left-0 w-1 bg-blue-600"></span>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-gray-900 dark:text-white" x-text="u.tenant || u.unit"></p>
                                    <p class="mt-0.5 truncate text-xs text-gray-500" x-text="u.unit + ' · ' + (u.floor || '-') + ' · ' + u.mall"></p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1.5 text-[0.6875rem] font-semibold text-gray-600 dark:text-gray-300"><span class="h-2 w-2 rounded-full" :class="dot(u.status)"></span><span x-text="statusLabel(u.status)"></span></span>
                            </div>
                            <div class="mt-2.5 flex items-center gap-3">
                                <div class="h-1 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-blue-600" :style="`width:${u.last_progress || 0}%`"></div></div>
                                <span class="min-w-[2rem] text-right text-sm font-bold text-gray-800 dark:text-gray-100" x-text="u.last_progress === null ? '–' : u.last_progress + '%'"></span>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 text-[0.6875rem] text-gray-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <span x-show="u.no_report" class="inline-flex items-center gap-1 rounded-md bg-red-50 px-1.5 py-0.5 font-semibold text-red-700 dark:bg-red-500/10 dark:text-red-300"><i class="fa-solid fa-triangle-exclamation text-[0.625rem]"></i><span x-text="u.last_date ? 'Telat ' + u.days_since + ' hari' : 'Belum lapor'"></span></span>
                                    <span x-show="!u.no_report" x-text="u.last_date ? 'Laporan ' + u.last_date : 'Belum ada laporan'"></span>
                                </span>
                                <span class="inline-flex items-center gap-2">
                                    <span x-show="tab !== 'mine' && u.pic" class="inline-flex items-center gap-1"><i class="fa-regular fa-user text-[0.625rem]"></i><span x-text="u.pic"></span></span>
                                    <span x-show="u.days_left !== null && tab !== 'archive'" x-text="u.days_left >= 0 ? u.days_left + ' hari lagi' : Math.abs(u.days_left) + ' hari lewat'" :class="u.days_left < 0 ? 'font-semibold text-red-600' : ''"></span>
                                </span>
                            </div>
                        </button>
                    </template>
                </div>

                <div x-show="list.length > perPage" x-cloak class="flex shrink-0 items-center justify-between gap-2 border-t border-gray-100 px-4 py-2.5 text-xs text-gray-500 dark:border-white/[0.06]">
                    <span x-text="((page - 1) * perPage + 1) + '–' + Math.min(page * perPage, list.length) + ' dari ' + list.length"></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="page--" :disabled="page <= 1" class="flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:text-gray-300"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                        <span class="min-w-[3.5rem] text-center font-semibold text-gray-700 dark:text-gray-200" x-text="page + ' / ' + pages"></span>
                        <button type="button" @click="page++" :disabled="page >= pages" class="flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 transition hover:bg-gray-50 disabled:opacity-40 dark:border-white/10 dark:text-gray-300"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                    </div>
                </div>
            </div>

            {{-- right: the report of the selected unit (a full-screen sheet on a phone) --}}
        {{-- unit sheet --}}
        <div x-show="isLg || sheet.open" x-cloak class="flex flex-col bg-white dark:bg-[#0f172a] max-lg:fixed max-lg:inset-0 max-lg:z-[60] lg:h-[calc(100vh-7.5rem)] lg:rounded-xl lg:border lg:border-gray-200 lg:shadow-sm lg:dark:border-white/[0.06]" @keydown.escape.window="!isLg && sheet.open && close()">
            <div class="flex h-full min-h-0 w-full flex-col">

                {{-- header --}}
                <div class="flex shrink-0 items-start gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/[0.06] lg:px-6">
                    <button type="button" @click="close()" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 lg:hidden dark:hover:bg-white/10"><i class="fa-solid fa-arrow-left"></i></button>
                    <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 sm:flex dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-store"></i></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg! font-bold leading-tight text-gray-900 dark:text-white" x-text="d ? (d.tenant || '-') : 'Daily Report'"></h2>
                            <span x-show="d" class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-0.5 text-[0.6875rem] font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200"><span class="h-2 w-2 rounded-full" :class="d && dot(d.status)"></span><span x-text="d && statusLabel(d.status)"></span></span>
                        </div>
                        <p class="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400" x-text="d ? d.unit + ' · ' + d.mall + ' · ' + (d.floor || '-') + ' · ' + (d.type || 'Type Unit belum diisi') : ''"></p>
                    </div>
                    <div x-show="d && d.pic" class="hidden shrink-0 text-right sm:block"><p class="text-[0.625rem] font-semibold uppercase tracking-wider text-gray-400">PIC Fit Out</p><p class="text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="d && d.pic"></p></div>
                </div>

                <div class="flex min-h-0 flex-1 flex-col overflow-y-auto bg-slate-50 px-5 py-5 dark:bg-white/[0.02] lg:px-6 xl:overflow-hidden" x-ref="body">
                    <div x-show="!sheet.open" class="flex flex-1 flex-col items-center justify-center gap-5 py-10 text-center">
                        <span class="flex h-20 w-20 items-center justify-center rounded-2xl bg-blue-50 text-3xl text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-clipboard-list"></i></span>
                        <div class="max-w-sm">
                            <p class="text-base font-bold text-gray-900 dark:text-white">Pilih unit untuk mulai</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Klik tenant di daftar sebelah kiri untuk mengisi laporan hari ini, melihat progress, checklist dan riwayat laporan.</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-2 text-xs font-semibold">
                            <span class="rounded-full bg-white px-3 py-1.5 text-gray-700 shadow-sm ring-1 ring-gray-200 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10"><span x-text="counts.ALL"></span> unit Fit Out</span>
                            <span x-show="counts.LATE" class="rounded-full bg-red-50 px-3 py-1.5 text-red-700 ring-1 ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/30"><span x-text="counts.LATE"></span> belum lapor 2 hari</span>
                        </div>
                        <button type="button" x-show="counts.LATE" @click="openFirstLate()" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"><i class="fa-solid fa-triangle-exclamation text-xs"></i>Buka unit yang belum lapor</button>
                    </div>
                    <p x-show="sheet.loading" class="py-10 text-center text-sm text-gray-400">Loading...</p>

                    <template x-if="d && !sheet.loading">
                        <div class="flex flex-col gap-4 xl:min-h-0 xl:flex-1">

                            {{-- numbers --}}
                            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                                <div class="relative rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                    <span class="absolute right-3.5 top-3.5 flex h-9 w-9 items-center justify-center rounded-lg text-sm bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-chart-line"></i></span>
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Progress Terakhir</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white"><span x-text="d.reports[0] ? d.reports[0].progress : 0"></span><span class="text-base text-gray-400">%</span></p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-blue-600" :style="`width:${d.reports[0] ? d.reports[0].progress : 0}%`"></div></div>
                                </div>
                                <div class="relative rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                    <span class="absolute right-3.5 top-3.5 flex h-9 w-9 items-center justify-center rounded-lg text-sm bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300"><i class="fa-solid fa-hourglass-half"></i></span>
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Timeline Proyek</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white"><span x-text="d.timeline_pct ?? 0"></span><span class="text-base text-gray-400">%</span></p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-gray-400" :style="`width:${d.timeline_pct || 0}%`"></div></div>
                                </div>
                                <div class="relative rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                    <span class="absolute right-3.5 top-3.5 flex h-9 w-9 items-center justify-center rounded-lg text-sm bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"><i class="fa-solid fa-calendar-day"></i></span>
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Sisa Waktu</p>
                                    <p class="mt-1 text-2xl font-bold" :class="d.days_left !== null && d.days_left < 0 ? 'text-red-600' : 'text-gray-900 dark:text-white'" x-text="d.days_left === null ? '-' : Math.abs(d.days_left)"></p>
                                    <p class="mt-1 text-xs text-gray-500" x-text="d.days_left === null ? 'Tanggal proyek belum diisi' : (d.days_left >= 0 ? 'hari lagi · ' : 'hari lewat · ') + (d.end || '')"></p>
                                </div>
                                <div class="relative rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                    <span class="absolute right-3.5 top-3.5 flex h-9 w-9 items-center justify-center rounded-lg text-sm bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-300"><i class="fa-solid fa-file-circle-check"></i></span>
                                    <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Total Laporan</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white" x-text="d.reports.length"></p>
                                    <p class="mt-1 text-xs text-gray-500" x-text="d.reports[0] ? 'Terakhir ' + d.reports[0].date : 'Belum ada laporan'"></p>
                                </div>
                            </div>
                
                            {{-- archive notice, close-out, backup PIC --}}
                            <div x-show="d.archived" class="shrink-0 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-600 dark:border-white/[0.06] dark:bg-white/5 dark:text-gray-300"><i class="fa-solid fa-box-archive mr-2 text-gray-400"></i>Unit ini sudah keluar dari Fit Out (status <b x-text="d.status"></b>). Riwayat laporan tetap bisa dibaca.</div>
                            <div x-show="d.can_status && d.ready" class="flex shrink-0 flex-wrap items-center justify-between gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 dark:border-green-500/30 dark:bg-green-500/10">
                                <p class="text-sm font-semibold text-green-800 dark:text-green-200"><i class="fa-solid fa-circle-check mr-2"></i>Progress sudah 100%. Pindahkan unit dari Fit Out?</p>
                                <div class="flex items-center gap-2">
                                    <select x-model="stNew" class="h-9 rounded-lg border border-green-300 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5"><option value="">Pilih status baru</option><template x-for="(l, k) in d.status_targets" :key="k"><option :value="k" x-text="l"></option></template></select>
                                    <button type="button" @click="changeStatus()" :disabled="!stNew" class="h-9 rounded-lg bg-green-600 px-4 text-sm font-bold text-white disabled:opacity-40">Ubah Status</button>
                                </div>
                            </div>
                            <p x-show="d.can_status && !d.ready" class="shrink-0 text-xs text-gray-400"><i class="fa-solid fa-lock mr-1.5"></i>Status unit bisa diubah oleh PIC setelah progress terakhir 100%.</p>
                            <div x-show="d.can_backup" class="shrink-0 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm dark:border-white/[0.06] dark:bg-white/5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-gray-700 dark:text-gray-200"><i class="fa-solid fa-user-clock mr-2 text-gray-400"></i>PIC Pengganti</span>
                                    <template x-if="d.backup"><span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300" x-text="d.backup.username + ' · ' + d.backup.start_date + ' s/d ' + d.backup.end_date"></span></template>
                                    <button type="button" x-show="d.backup" @click="clearBackup()" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                    <span x-show="!d.backup" class="text-xs text-gray-400">Belum ada</span>
                                    <button type="button" @click="bk.open = !bk.open" class="ml-auto text-xs font-semibold text-blue-600 hover:underline" x-text="bk.open ? 'Tutup' : 'Atur'"></button>
                                </div>
                                <div x-show="bk.open" x-cloak class="mt-3 grid gap-2 sm:grid-cols-[1fr_auto_auto_auto]">
                                    <input type="text" x-model="bk.username" placeholder="Username pengganti" class="h-9 rounded-lg border border-gray-300 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                    <input type="date" x-model="bk.start_date" class="h-9 rounded-lg border border-gray-300 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                    <input type="date" x-model="bk.end_date" class="h-9 rounded-lg border border-gray-300 px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                    <button type="button" @click="saveBackup()" class="h-9 rounded-lg bg-blue-600 px-4 text-sm font-bold text-white">Simpan</button>
                                </div>
                            </div>
                            <p x-show="d.start" class="-mt-2 shrink-0 text-xs text-gray-400"><i class="fa-regular fa-calendar mr-1.5"></i><span x-text="d.start + '  →  ' + (d.end || '-') + (d.weeks ? '  ·  ' + d.weeks + ' minggu' : '')"></span></p>

                            <div class="grid gap-5 xl:min-h-0 xl:flex-1 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] xl:grid-rows-[minmax(0,1fr)]">

                                {{-- form --}}
                                <div class="xl:min-h-0 xl:overflow-y-auto xl:pr-1">
                                    <template x-if="d.can_write">
                                        <form id="drForm" @submit.prevent="requestSave()" class="space-y-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="f.rid ? 'Edit Laporan' : 'Laporan Baru'"></h3>
                                                <div class="flex items-center gap-1.5">
                                                    <button type="button" @click="setDate(0)" :class="f.date === today ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-300'" class="h-9 rounded-lg border px-3 text-xs font-semibold">Hari ini</button>
                                                    <button type="button" @click="setDate(-1)" :disabled="!!d.start && dayBefore(1) < d.start" :class="(d.start && dayBefore(1) < d.start ? 'opacity-40 ' : '') + (f.date === dayBefore(1) ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-300')" class="h-9 rounded-lg border px-3 text-xs font-semibold">Kemarin</button>
                                                    <input type="date" x-model="f.date" :min="d.start || null" :max="today" @change="pickDate()" class="h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                                                </div>
                                            </div>
                                            <p x-show="f.rid" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300"><i class="fa-solid fa-pen mr-1.5"></i>Tanggal ini sudah punya laporan. Menyimpan akan mengubahnya.</p>

                                            {{-- progress --}}
                                            <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-4 dark:border-blue-500/20 dark:bg-blue-500/5">
                                                <div class="flex items-end justify-between">
                                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">% Progress Keseluruhan</p>
                                                    <p class="text-4xl font-bold leading-none text-blue-600"><span x-text="f.progress"></span><span class="text-xl">%</span></p>
                                                </div>
                                                <input type="range" min="0" max="100" step="5" x-model.number="f.progress" class="mt-3 w-full accent-blue-600">
                                                <div class="mt-2 flex items-center justify-between gap-2">
                                                    <div class="flex gap-1.5"><template x-for="n in [0, 25, 50, 75, 100]" :key="n"><button type="button" @click="f.progress = n" :class="f.progress === n ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-500/10' : 'border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-300'" class="h-8 rounded-lg border px-3 text-xs font-semibold" x-text="n + '%'"></button></template></div>
                                                    <input type="number" min="0" max="100" x-model.number="f.progress" class="h-8 w-20 rounded-lg border border-gray-200 bg-white px-2 text-sm dark:border-white/10 dark:bg-white/5">
                                                </div>
                                            </div>

                                            {{-- general photos --}}
                                            <div>
                                                <p class="mb-2.5 flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-camera"></i></span>Foto Progress Umum <span class="text-red-500">*</span></p>
                                                @include('pages.tenancy.partials.daily-report-photos', ['kept' => 'keptGeneral()', 'fresh' => 'f.photos', 'key' => 'null'])
                                            </div>

                                            {{-- checklist --}}
                                            <template x-if="d.checklist.length">
                                                <div>
                                                    <div class="mb-2 flex items-center justify-between">
                                                        <p class="flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-list-check"></i></span>Checklist <span class="font-normal text-gray-400" x-text="d.type"></span></p>
                                                        <span class="text-xs font-semibold text-gray-500"><span class="text-green-600" x-text="doneCount()"></span> / <span x-text="d.checklist.length"></span> selesai</span>
                                                    </div>
                                                    <div class="mb-3 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"><div class="h-full rounded-full bg-green-600 transition-all" :style="`width:${doneCount() / d.checklist.length * 100}%`"></div></div>
                                                    <div class="space-y-2.5">
                                                        <template x-for="(c, i) in d.checklist" :key="c.id">
                                                            <div class="rounded-xl border border-l-4 p-3.5 transition" :class="f.items[c.id].status === 'D' ? 'border-green-200 border-l-green-500 bg-green-50/50 dark:border-green-500/30 dark:bg-green-500/5' : f.items[c.id].status === 'P' ? 'border-blue-200 border-l-blue-500 bg-blue-50/40 dark:border-blue-500/30 dark:bg-blue-500/5' : 'border-gray-200 border-l-gray-300 bg-gray-50/70 dark:border-white/10 dark:bg-white/[0.03]'">
                                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                                    <p class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white"><span class="flex h-6 w-6 items-center justify-center rounded-md bg-gray-100 text-[0.6875rem] font-bold text-gray-500 dark:bg-white/10" x-text="i + 1"></span><span x-text="c.name"></span></p>
                                                                    <div class="inline-flex gap-1">
                                                                        <template x-for="(label, code) in d.item_status" :key="code">
                                                                            <button type="button" @click="f.items[c.id].status = code"
                                                                                :class="f.items[c.id].status === code ? (code === 'D' ? 'border-green-600 bg-green-600 text-white' : code === 'P' ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-500 bg-gray-500 text-white') : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300'"
                                                                                class="h-9 rounded-lg border px-3 text-xs font-semibold transition" x-text="label"></button>
                                                                        </template>
                                                                    </div>
                                                                </div>
                                                                <p x-show="f.items[c.id].status === 'D' && !keptItem(c.id).length && !f.itemPhotos[c.id].length" class="mt-2 text-xs font-semibold text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Foto wajib untuk status Selesai</p>
                                                                <div class="mt-3 flex flex-wrap items-start gap-3">
                                                                    <div x-data="{ k: c.id }">@include('pages.tenancy.partials.daily-report-photos', ['kept' => 'keptItem(c.id)', 'fresh' => 'f.itemPhotos[c.id]', 'key' => 'c.id'])</div>
                                                                    <input type="text" maxlength="1000" x-model="f.items[c.id].notes" placeholder="Catatan (opsional)" class="h-10 min-w-[10rem] flex-1 rounded-lg border border-gray-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/5">
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="!d.checklist.length" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3.5 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/5 dark:text-amber-300">
                                                <i class="fa-solid fa-circle-info mt-0.5"></i>
                                                <p x-text="d.type_missing ? 'Type Unit unit ini belum diisi (Master Unit), jadi checklist belum tampil. Isi foto dan catatan saja.' : 'Type Unit ini tidak punya checklist. Isi foto dan catatan saja.'"></p>
                                            </div>

                                            <div>
                                                <label class="mb-2.5 flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-gray-100"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-regular fa-note-sticky"></i></span>Catatan Umum</label>
                                                <textarea rows="3" maxlength="2000" x-model="f.notes" placeholder="Kondisi unit, kendala, rencana besok..." class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm dark:border-white/10 dark:bg-white/5"></textarea>
                                            </div>
                                        </form>
                                    </template>
                                    <p x-show="!d.can_write" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-600 dark:border-white/[0.06] dark:bg-white/5 dark:text-gray-300"><i class="fa-solid fa-lock mr-2 text-gray-400"></i>Hanya PIC Fit Out unit ini<span x-text="d.pic ? ' (' + d.pic + ')' : ''"></span> yang bisa mengisi laporan. Anda hanya bisa melihat.</p>
                                </div>

                                {{-- history --}}
                                <div class="xl:max-h-full xl:self-start xl:overflow-y-auto rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/[0.06] dark:bg-white/5">
                                    <h3 class="mb-4 flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-600 dark:bg-white/10 dark:text-slate-300"><i class="fa-solid fa-clock-rotate-left"></i></span>Riwayat Laporan</h3>
                                    <p x-show="!d.reports.length" class="rounded-xl border border-dashed border-gray-200 px-3 py-10 text-center text-sm text-gray-400 dark:border-white/10">Belum ada laporan.</p>
                                    <div class="relative ml-2 space-y-4 border-l-2 border-gray-100 pl-5 dark:border-white/10">
                                        <template x-for="r in d.reports" :key="r.id">
                                            <div class="relative">
                                                <span class="absolute -left-[1.78rem] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-blue-600 ring-2 ring-blue-100 dark:border-[#0f172a] dark:ring-blue-500/20"></span>
                                                <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <div><p class="text-sm font-bold text-gray-900 dark:text-white"><span x-text="r.date"></span> <span x-show="r.revise_open" class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-[0.625rem] font-bold text-red-700">Perlu revisi</span> <i x-show="r.locked" class="fa-solid fa-lock ml-1 text-[0.625rem] text-gray-400" title="Terkunci"></i></p><p class="text-[0.6875rem] text-gray-500" x-text="'oleh ' + r.by"></p></div>
                                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-sm font-bold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300" x-text="r.progress + '%'"></span>
                                                    </div>
                                                    <p x-show="r.notes" class="mt-2 text-sm text-gray-700 dark:text-gray-200" x-text="r.notes"></p>
                                                    <div class="mt-2 flex flex-wrap gap-1.5"><template x-for="p in r.photos.filter(p => !p.item_id)" :key="p.id"><a :href="p.url" target="_blank"><img :src="p.url" loading="lazy" class="h-14 w-14 rounded-lg object-cover"></a></template></div>
                                                    <details x-show="r.items.length" class="mt-2 text-xs">
                                                        <summary class="flex cursor-pointer flex-wrap items-center gap-1.5 text-gray-600 dark:text-gray-300">
                                                            <span class="rounded-full bg-green-50 px-2 py-0.5 font-semibold text-green-700" x-text="summary(r).D + ' selesai'"></span>
                                                            <span class="rounded-full bg-blue-50 px-2 py-0.5 font-semibold text-blue-700" x-text="summary(r).P + ' on progress'"></span>
                                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 font-semibold text-gray-600" x-text="summary(r).N + ' belum'"></span>
                                                        </summary>
                                                        <ul class="mt-2 space-y-2"><template x-for="i in r.items" :key="i.item_id"><li><div class="flex items-center justify-between gap-2"><span class="text-gray-700 dark:text-gray-200" x-text="i.name"></span><span class="rounded-md px-2 py-0.5 font-semibold" :class="i.status === 'D' ? 'bg-green-50 text-green-700' : i.status === 'P' ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-600'" x-text="d.item_status[i.status]"></span></div><p x-show="i.notes" class="mt-0.5 text-gray-500" x-text="i.notes"></p><div class="mt-1 flex flex-wrap gap-1"><template x-for="p in r.photos.filter(p => p.item_id === i.item_id)" :key="p.id"><a :href="p.url" target="_blank"><img :src="p.url" loading="lazy" class="h-10 w-10 rounded-md object-cover"></a></template></div></li></template></ul>
                                                    </details>
                                                    
                                                    <div class="mt-2 space-y-1.5" x-show="r.comments.length"><template x-for="c in r.comments" :key="c.at + c.kind"><p class="rounded-lg px-2.5 py-1.5 text-xs" :class="c.kind === 'R' ? 'bg-red-50 text-red-800' : c.kind === 'S' ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800'"><b x-text="c.label"></b> <span x-text="c.by + ' · ' + c.at"></span><span x-show="c.body" x-text="' — ' + c.body"></span></p></template></div>
                                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold">
                                                        <button type="button" x-show="d.can_write && !r.locked" @click="edit(r)" class="text-blue-600 hover:underline"><i class="fa-solid fa-pen mr-1"></i>Edit</button>
                                                        <button type="button" x-show="d.can_write && !r.locked" @click="cancelReport(r)" class="text-red-600 hover:underline"><i class="fa-solid fa-ban mr-1"></i>Batalkan</button>
                                                        <a :href="pdfUrl(r)" class="text-gray-600 hover:underline dark:text-gray-300"><i class="fa-solid fa-file-pdf mr-1"></i>PDF</a>
                                                        <template x-if="d.can_comment"><span class="flex items-center gap-x-3"><button type="button" @click="comment(r, 'S')" class="text-green-700 hover:underline"><i class="fa-solid fa-eye mr-1"></i>Seen</button><button type="button" @click="comment(r, 'R')" class="text-red-700 hover:underline"><i class="fa-solid fa-rotate-left mr-1"></i>Revise</button><button type="button" @click="comment(r, 'N')" class="text-amber-700 hover:underline"><i class="fa-regular fa-comment mr-1"></i>Note</button></span></template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- save bar --}}
                <div x-show="d && d.can_write && !sheet.loading" x-cloak class="flex shrink-0 items-center justify-between gap-3 border-t border-gray-200 bg-white px-5 py-3 shadow-[0_-4px_12px_-8px_rgba(0,0,0,.15)] dark:border-white/[0.06] dark:bg-[#0f172a] lg:px-6">
                    <div class="min-w-0 text-sm">
                        <p x-show="errs.length" class="truncate font-semibold text-red-600" x-text="errs[0]"></p>
                        <p x-show="!errs.length && ok" class="font-semibold text-green-600"><i class="fa-solid fa-circle-check mr-1.5"></i><span x-text="ok"></span></p>
                        <p x-show="!errs.length && !ok" class="text-gray-400"><span class="text-red-500">*</span> Foto progress umum wajib</p>
                    </div>
                    <button type="submit" form="drForm" :disabled="saving" class="inline-flex h-11 shrink-0 items-center gap-2 rounded-lg bg-blue-600 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"><i class="fa-solid fa-floppy-disk"></i><span x-text="saving ? 'Menyimpan...' : (f && f.rid ? 'Update Laporan' : 'Simpan Laporan')"></span></button>
                </div>
            </div>
        </div>
        </div>

        {{-- confirm before saving --}}
        <div x-show="confirmOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="confirmOpen = false">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-[#0f172a]" @click.outside="confirmOpen = false">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-floppy-disk"></i></span>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="f && f.rid ? 'Update laporan ini?' : 'Simpan laporan ini?'"></h3>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Periksa ringkasan di bawah sebelum menyimpan.</p>
                    </div>
                </div>
                <dl class="mt-4 divide-y divide-gray-100 rounded-xl border border-gray-100 text-sm dark:divide-white/[0.06] dark:border-white/[0.06]" x-show="d && f">
                    <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-gray-500">Unit</dt><dd class="text-right font-semibold text-gray-900 dark:text-white" x-text="d ? (d.tenant || '-') + ' · ' + d.unit : ''"></dd></div>
                    <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-gray-500">Tanggal</dt><dd class="font-semibold text-gray-900 dark:text-white" x-text="f && f.date"></dd></div>
                    <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-gray-500">Progress</dt><dd class="font-semibold text-blue-600" x-text="f && f.progress + '%'"></dd></div>
                    <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-gray-500">Foto umum</dt><dd class="font-semibold text-gray-900 dark:text-white" x-text="f ? keptGeneral().length + f.photos.length : 0"></dd></div>
                    <div class="flex justify-between gap-3 px-4 py-2.5" x-show="d && d.checklist.length"><dt class="text-gray-500">Checklist selesai</dt><dd class="font-semibold text-gray-900 dark:text-white" x-text="d ? doneCount() + ' / ' + d.checklist.length : ''"></dd></div>
                </dl>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="confirmOpen = false" class="h-10 rounded-lg border border-gray-200 px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/10">Batal</button>
                    <button type="button" @click="confirmOpen = false; submit()" class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700"><i class="fa-solid fa-check text-xs"></i>Ya, Simpan</button>
                </div>
            </div>
        </div>

        {{-- bottom navigation (phone) --}}
        <nav class="fixed inset-x-0 bottom-0 z-50 flex border-t border-gray-200 bg-white lg:hidden dark:border-white/10 dark:bg-[#0f172a]">
            <button type="button" @click="tab = 'mine'" :class="tab === 'mine' ? 'text-blue-600' : 'text-gray-500'" class="flex h-16 flex-1 flex-col items-center justify-center gap-1 text-xs font-semibold"><i class="fa-solid fa-hard-hat text-lg"></i>Unit Saya</button>
            <button type="button" x-show="isAdmin" @click="tab = 'all'" :class="tab === 'all' ? 'text-blue-600' : 'text-gray-500'" class="flex h-16 flex-1 flex-col items-center justify-center gap-1 text-xs font-semibold"><i class="fa-solid fa-building text-lg"></i>Semua Unit</button>
            <button type="button" @click="boot()" class="flex h-16 flex-1 flex-col items-center justify-center gap-1 text-xs font-semibold text-gray-500"><i class="fa-solid fa-rotate text-lg"></i>Refresh</button>
        </nav>
    </div>

    <script>
        function dailyReport() {
            const csrf = () => document.querySelector('meta[name=csrf-token]')?.content || '';
            const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            return {
                isAdmin: @json($isAdmin), tab: 'mine', units: [], loading: false, today, flt: { status: 'ALL', q: '', site: '', tenant: '' }, page: 1, perPage: 10, isLg: window.matchMedia('(min-width:1024px)').matches,
                ex: { from: '', to: today },
                sheet: { open: false, loading: false }, d: null, f: null, saving: false, errs: [], ok: '',
                get shown() { return this.tab === 'archive' ? this.arch : this.units.filter(u => this.tab === 'all' || u.mine); },
                arch: [], exOpen: false, stNew: '', bk: { open: false, username: '', start_date: '', end_date: '' },
                selEid: null,
                openFirstLate() { const u = this.shown.find(x => x.no_report); if (u) this.open(u); },
                dayBefore(n) { return new Date(Date.now() - new Date().getTimezoneOffset() * 60000 - n * 86400000).toISOString().slice(0, 10); },
                setDate(off) { this.f.date = off === 0 ? this.today : this.dayBefore(-off); this.pickDate(); },
                doneCount() { return this.d ? this.d.checklist.filter(c => this.f.items[c.id] && this.f.items[c.id].status === 'D').length : 0; },
                summary(r) { const n = { D: 0, P: 0, N: 0 }; r.items.forEach(i => { n[i.status]++; }); return n; },
                chips: [{ k: 'ALL', l: 'Semua' }, { k: 'FITOUT', l: 'Fit Out' }, { k: 'RENOVASI', l: 'Renovasi' }, { k: 'PULLOUT', l: 'Pull Out' }, { k: 'LATE', l: 'Telat' }],
                get siteOpts() { const m = new Map(); this.shown.forEach(u => { if (u.siteid) m.set(u.siteid, u.mall || u.siteid); }); return [...m].map(([id, name]) => ({ id, name })).sort((a, b) => a.name.localeCompare(b.name)); },
                get tenantOpts() { return [...new Set(this.shown.filter(u => u.tenant && (!this.flt.site || u.siteid === this.flt.site)).map(u => u.tenant))].sort((a, b) => a.localeCompare(b)); },
                get counts() { const s = this.shown.filter(u => (!this.flt.site || u.siteid === this.flt.site) && (!this.flt.tenant || u.tenant === this.flt.tenant)), n = {}; this.chips.forEach(c => { n[c.k] = c.k === 'ALL' ? s.length : c.k === 'LATE' ? s.filter(u => u.no_report).length : s.filter(u => u.status === c.k).length; }); return n; },
                get list() {
                    const q = this.flt.q.trim().toLowerCase(), k = this.flt.status, st = this.flt.site;
                    return this.shown.filter(u => (!st || u.siteid === st) && (!this.flt.tenant || u.tenant === this.flt.tenant) && (k === 'ALL' || (k === 'LATE' ? u.no_report : u.status === k)) && (!q || [u.unit, u.tenant, u.mall, u.pic].some(v => (v || '').toLowerCase().includes(q))));
                },
                get pages() { return Math.max(1, Math.ceil(this.list.length / this.perPage)); },
                get paged() { const p = Math.min(this.page, this.pages); return this.list.slice((p - 1) * this.perPage, p * this.perPage); },
                init() {
                    ['flt.status', 'flt.q', 'flt.site', 'flt.tenant', 'tab'].forEach(k => this.$watch(k, () => { this.page = 1; }));
                    this.$watch('tab', t => { if (t === 'archive') this.loadArchive(); });
                    window.matchMedia('(min-width:1024px)').addEventListener('change', e => { this.isLg = e.matches; });
                    // refresh / close tab / back with unsaved input: the browser asks first
                    window.addEventListener('beforeunload', e => { if (this.dirty()) { e.preventDefault(); e.returnValue = ''; } }); },
                sig() {
                    const f = this.f; if (!f) return '';
                    const n = o => Object.fromEntries(Object.entries(o || {}).map(([k, v]) => [k, v.length]));
                    return JSON.stringify([f.progress, f.notes, f.items, f.photos.length, n(f.itemPhotos), f.remove]);
                },
                dirty() { return !!(this.d && this.f && this.snap !== undefined && this.sig() !== this.snap); },
                statusLabel(s) { return { FITOUT: 'Under Fit Out', RENOVASI: 'Renovasi', PULLOUT: 'Pull Out' }[s] || s; },
                dot(s) { return { FITOUT: 'bg-yellow-500', RENOVASI: 'bg-orange-500', PULLOUT: 'bg-pink-500' }[s] || 'bg-gray-400'; },
                avg() { const a = this.shown.filter(u => u.last_progress !== null); return a.length ? Math.round(a.reduce((s, u) => s + u.last_progress, 0) / a.length) : 0; },
                async boot() {
                    this.loading = true;
                    try {
                        const r = await fetch(@json(route('tenantsupport.dailyreport.units')), { headers: { Accept: 'application/json' } });
                        this.units = r.ok ? await r.json() : [];
                    } catch (e) { this.units = []; }
                    // an admin who is nobody's PIC starts on all units
                    if (this.isAdmin && !this.units.some(u => u.mine)) this.tab = 'all';
                    this.loading = false;
                },
                async loadArchive() {
                    try { const r = await fetch(@json(route('tenantsupport.dailyreport.units')) + '?archive=1', { headers: { Accept: 'application/json' } }); this.arch = r.ok ? await r.json() : []; } catch (e) { this.arch = []; }
                },
                base() { return @json(url('tenant-support/daily-report/unit')) + '/' + this.d.eid; },
                pdfUrl(r) { return this.base() + '/report/' + r.id + '/pdf'; },
                async act(url, body, method = 'POST') {
                    this.errs = []; this.ok = '';
                    try {
                        const r = await fetch(url, { method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: body ? JSON.stringify(body) : undefined });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) { this.errs = j.errors ? Object.values(j.errors).flat() : [j.message || 'Gagal.']; return null; }
                        return j;
                    } catch (e) { this.errs = ['Network error. Try again.']; return null; }
                },
                async reload() { const r = await fetch(this.base(), { headers: { Accept: 'application/json' } }); if (r.ok) { const f = this.f; this.d = await r.json(); this.blank(f ? f.date : this.today); } this.refresh(); },
                async cancelReport(r) {
                    const reason = window.prompt('Alasan membatalkan laporan ' + r.date + '?'); if (!reason || reason.trim().length < 3) return;
                    if (await this.act(this.base() + '/report/' + r.id + '/cancel', { reason })) { await this.reload(); this.ok = 'Laporan dibatalkan.'; }
                },
                async comment(r, kind) {
                    let body = ''; if (kind !== 'S') { body = window.prompt(kind === 'R' ? 'Apa yang harus direvisi?' : 'Catatan untuk PIC:'); if (!body || !body.trim()) return; }
                    if (await this.act(this.base() + '/report/' + r.id + '/comment', { kind, body })) { await this.reload(); this.ok = 'Tersimpan.'; }
                },
                async changeStatus() {
                    if (!this.stNew || !window.confirm('Ubah status unit ke ' + this.d.status_targets[this.stNew] + '? Unit akan keluar dari daftar Fit Out.')) return;
                    if (await this.act(this.base() + '/status', { status: this.stNew })) { this.stNew = ''; this.close(); this.refresh(); }
                },
                async saveBackup() {
                    if (await this.act(this.base() + '/backup', this.bk)) { this.bk.open = false; await this.reload(); this.ok = 'PIC pengganti disimpan.'; }
                },
                async clearBackup() { if (await this.act(this.base() + '/backup', null, 'DELETE')) await this.reload(); },
                async refresh() {
                    try { const r = await fetch(@json(route('tenantsupport.dailyreport.units')), { headers: { Accept: 'application/json' } }); if (r.ok) this.units = await r.json(); } catch (e) {}
                },
                exportUrl(fmt) { const p = new URLSearchParams({ format: fmt }); if (this.ex.from) p.set('from', this.ex.from); if (this.ex.to) p.set('to', this.ex.to); return @json(route('tenantsupport.dailyreport.export')) + '?' + p; },
                async open(u) {
                    this.selEid = u.eid; this.sheet = { open: true, loading: true }; this.d = null; this.errs = []; this.ok = '';
                    try {
                        const r = await fetch(@json(url('tenant-support/daily-report/unit')) + '/' + u.eid, { headers: { Accept: 'application/json' } });
                        if (!r.ok) throw new Error('Could not load this unit.');
                        this.d = await r.json();
                        this.blank(this.today);
                    } catch (e) { this.errs = [e.message]; this.sheet.open = false; }
                    this.sheet.loading = false;
                },
                close() { this.sheet.open = false; this.d = null; this.selEid = null; this.refresh(); },
                blank(date) {
                    const existing = this.d.reports.find(r => r.date === date);
                    if (existing) return this.edit(existing, false);
                    const items = {}, itemPhotos = {};
                    this.d.checklist.forEach(c => { items[c.id] = { status: 'N', notes: '' }; itemPhotos[c.id] = []; });
                    this.f = { rid: null, date, progress: this.d.reports[0] ? this.d.reports[0].progress : 0, notes: '', items, photos: [], itemPhotos, remove: [] };
                    this.snap = this.sig();
                },
                pickDate() {
                    this.ok = ''; this.errs = [];
                    if (this.d.start && this.f.date && this.f.date < this.d.start) { this.f.date = this.d.start; this.errs = ['Tanggal tidak boleh sebelum mulai fit out (' + this.d.start + ').']; }
                    if (this.f.date > this.today) this.f.date = this.today;
                    const errs = this.errs; this.blank(this.f.date); this.errs = errs;
                },
                edit(r, scroll = true) {
                    const items = {}, itemPhotos = {};
                    this.d.checklist.forEach(c => {
                        const x = r.items.find(i => i.item_id === c.id);
                        items[c.id] = { status: x ? x.status : 'N', notes: x ? (x.notes || '') : '' }; itemPhotos[c.id] = [];
                    });
                    this.f = { rid: r.id, date: r.date, progress: r.progress, notes: r.notes || '', items, photos: [], itemPhotos, remove: [], photosOf: r.photos };
                    this.snap = this.sig();
                    this.errs = []; this.ok = '';
                    if (scroll) this.$nextTick(() => this.$refs.body.scrollTo({ top: 0, behavior: 'smooth' }));
                },
                keptGeneral() { return (this.f.photosOf || []).filter(p => !p.item_id && !this.f.remove.includes(p.id)); },
                keptItem(id) { return (this.f.photosOf || []).filter(p => p.item_id === id && !this.f.remove.includes(p.id)); },
                /** Photos from the camera or the gallery (several at once). Each must be 5 MB or less: a bigger picture is scaled down in the browser first. */
                async addPhotos(list, ev) {
                    const MAX = 5 * 1024 * 1024, files = [...ev.target.files]; ev.target.value = '';
                    const shrink = async file => {
                        try {
                            const bmp = await createImageBitmap(file), r = Math.min(1, 2560 / Math.max(bmp.width, bmp.height));
                            const cv = document.createElement('canvas'); cv.width = Math.round(bmp.width * r); cv.height = Math.round(bmp.height * r);
                            cv.getContext('2d').drawImage(bmp, 0, 0, cv.width, cv.height);
                            for (const q of [0.85, 0.7, 0.55]) {
                                const blob = await new Promise(res => cv.toBlob(res, 'image/jpeg', q));
                                if (blob && blob.size <= MAX) return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
                            }
                        } catch (e) {}
                        return null;
                    };
                    this.errs = [];
                    for (const file of files) {
                        let f = file;
                        if (!/^image\//.test(f.type)) { this.errs = [file.name + ': hanya foto (jpg, png, webp).']; continue; }
                        if (f.size > MAX) f = await shrink(f);
                        if (!f || f.size > MAX) { this.errs = [file.name + ': ukuran lebih dari 5 MB dan tidak bisa dikecilkan.']; continue; }
                        list.push({ file: f, url: URL.createObjectURL(f) });
                    }
                },
                confirmOpen: false,
                /** Checks the form here first (so nobody confirms a save that must fail), then asks. */
                requestSave() {
                    this.errs = []; this.ok = '';
                    if (this.d.start && this.f.date < this.d.start) { this.errs = ['Tanggal tidak boleh sebelum mulai fit out (' + this.d.start + ').']; return; }
                    if (this.keptGeneral().length + this.f.photos.length < 1) { this.errs = ['Upload at least 1 general progress photo.']; return; }
                    const miss = this.d.checklist.find(c => this.f.items[c.id].status === 'D' && this.keptItem(c.id).length + this.f.itemPhotos[c.id].length < 1);
                    if (miss) { this.errs = [miss.name + ': foto wajib untuk status Selesai.']; return; }
                    this.confirmOpen = true;
                },
                async submit() {
                    this.errs = []; this.ok = ''; this.saving = true;
                    const fd = new FormData();
                    fd.append('report_date', this.f.date); fd.append('progress', this.f.progress); fd.append('notes', this.f.notes || '');
                    Object.entries(this.f.items).forEach(([id, v]) => { fd.append(`items[${id}][status]`, v.status); fd.append(`items[${id}][notes]`, v.notes || ''); });
                    this.f.photos.forEach(p => fd.append('photos[]', p.file));
                    Object.entries(this.f.itemPhotos).forEach(([id, list]) => list.forEach(p => fd.append(`item_photos[${id}][]`, p.file)));
                    this.f.remove.forEach(id => fd.append('remove_photos[]', id));
                    const base = @json(url('tenant-support/daily-report/unit')) + '/' + this.d.eid + '/report';
                    try {
                        const r = await fetch(this.f.rid ? base + '/' + this.f.rid : base, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok) { this.errs = j.errors ? Object.values(j.errors).flat() : [j.message || 'Could not save.']; this.saving = false; return; }
                        this.d.reports = j.reports; this.blank(this.f.date); this.ok = 'Report saved.'; this.refresh();
                        this.$nextTick(() => this.$refs.body.scrollTo({ top: 0, behavior: 'smooth' }));
                    } catch (e) { this.errs = ['Network error. Try again.']; }
                    this.saving = false;
                },
            };
        }
    </script>
</x-app-layout>
