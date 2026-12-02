<x-app-layout>
    <div class="max-w-9xl mx-auto space-y-5 p-2" x-data="kpiPurchaser()" x-init="initCols(); load()">

        {{-- HEADER + FILTERS --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">KPI Purchaser</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    First CS submit only (CS revise excluded) · time = CS assign date to submit date
                </p>
            </div>

            <div class="flex flex-col items-stretch gap-2 sm:flex-row sm:flex-wrap sm:items-center">

                {{-- Filter bar (same style as the dashboard filter) --}}
                <div class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm sm:flex-row dark:border-slate-700/60 dark:bg-slate-900">
                    <div class="flex items-center divide-x divide-slate-200 dark:divide-slate-700/60">

                        {{-- Doc type --}}
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" style="white-space:nowrap"
                                class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50">
                                <svg class="h-3.5 w-3.5 shrink-0 text-pink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span x-text="f.doc_type || 'All Doc Types'"></span>
                                <svg class="h-3 w-3 shrink-0 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="open" x-cloak @click.outside="open = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                class="absolute left-0 top-full z-50 mt-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700/60 dark:bg-slate-900 w-44">
                                <template x-for="o in ['', 'SPPB', 'SPPK', 'SPPJ', 'SPPT']" :key="o">
                                    <button type="button" @click="f.doc_type = o; open = false; load()"
                                        :class="f.doc_type === o ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50'"
                                        class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold transition">
                                        <span x-text="o || 'All Doc Types'"></span>
                                        <template x-if="f.doc_type === o"><span><svg class="h-3.5 w-3.5 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span></template>
                                    </button>
                                </template>
                            </div>
                        </div>
                        {{-- Purchaser --}}
                        <div class="relative" x-data="{ open: false, q: '' }">
                            <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.q && $refs.q.focus())" style="white-space:nowrap"
                                class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50">
                                <svg class="h-3.5 w-3.5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                <span class="max-w-40 truncate" x-text="f.purchaser ? (purchasers[f.purchaser] || f.purchaser) : 'All Purchasers'"></span>
                                <svg class="h-3 w-3 shrink-0 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="open" x-cloak @click.outside="open = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                class="absolute left-0 top-full z-50 mt-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700/60 dark:bg-slate-900 w-72 max-w-[calc(100vw-1rem)]">
                                <div class="relative px-0.5 pb-1.5 pt-0.5">
                                    <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-[60%] text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input x-ref="q" type="text" x-model="q" placeholder="Search purchaser…"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-3 text-xs font-semibold text-slate-700 outline-none focus:border-sky-400 focus:ring-1 focus:ring-sky-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div class="max-h-64 space-y-0.5 overflow-y-auto">
                                    <button type="button" @click="f.purchaser = ''; open = false; q = ''; load()"
                                        :class="!f.purchaser ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50'"
                                        class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold transition">
                                        <span>All Purchasers</span>
                                        <template x-if="!f.purchaser"><span><svg class="h-3.5 w-3.5 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span></template>
                                    </button>
                                    <template x-for="[id, name] in Object.entries(purchasers).filter(([i, n]) => n.toLowerCase().includes(q.toLowerCase()))" :key="id">
                                        <button type="button" @click="f.purchaser = id; open = false; q = ''; load()"
                                            :class="f.purchaser === id ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50'"
                                            class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold transition">
                                            <span class="truncate" x-text="name"></span>
                                            <template x-if="f.purchaser === id"><span><svg class="h-3.5 w-3.5 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span></template>
                                        </button>
                                    </template>
                                    <p x-show="!Object.values(purchasers).some(n => n.toLowerCase().includes(q.toLowerCase()))"
                                        class="px-2.5 py-3 text-center text-xs text-slate-400">No match</p>
                                </div>
                            </div>
                        </div>
                        {{-- Date range --}}
                        <div class="relative">
                            <button type="button" @click="dateOpen = !dateOpen" style="white-space:nowrap"
                                class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50">
                                <svg class="h-3.5 w-3.5 shrink-0 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span x-text="rangeLabel()"></span>
                                <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="dateOpen" x-cloak @click.outside="dateOpen = false"
                                class="absolute right-0 top-full z-50 mt-1.5 w-72 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl dark:border-slate-700/60 dark:bg-slate-900">
                                <p class="mb-2.5 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Quick Select</p>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <template x-for="r in ranges" :key="r.key">
                                        <button type="button" @click="setRange(r.key)" x-text="r.label"
                                            :class="range === r.key
                                                ? 'border-sky-500 bg-sky-50 text-sky-700 dark:border-sky-500 dark:bg-sky-900/40 dark:text-sky-300'
                                                : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-sky-400 hover:bg-sky-50 hover:text-sky-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                                            class="rounded-xl border px-3 py-2 text-left text-xs font-semibold transition"></button>
                                    </template>
                                </div>
                                <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-700/60">
                                    <p class="mb-2 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Custom Range</p>
                                    <div class="flex flex-col gap-2">
                                        <div>
                                            <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400">From</p>
                                            <input type="date" x-model="f.date_from"
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-sky-400 focus:ring-1 focus:ring-sky-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 [color-scheme:light] dark:[color-scheme:dark]">
                                        </div>
                                        <div>
                                            <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400">To</p>
                                            <input type="date" x-model="f.date_to"
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-sky-400 focus:ring-1 focus:ring-sky-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 [color-scheme:light] dark:[color-scheme:dark]">
                                        </div>
                                    </div>
                                    <button type="button" @click="applyCustom()"
                                        class="mt-2 w-full rounded-xl bg-sky-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-sky-700">
                                        Apply
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Refresh --}}
                        <button type="button" @click="load()"
                            class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800/50">
                            <svg class="h-3.5 w-3.5" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182" />
                            </svg>
                            Refresh
                        </button>
                    </div>
                </div>

                {{-- Export (CSV, built from what is on screen) --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open"
                        class="flex w-full items-center justify-center gap-1.5 rounded-2xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 sm:w-auto dark:border-slate-700/60 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/50">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Export
                        <svg class="h-3 w-3 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false"
                        class="absolute right-0 top-full z-50 mt-1.5 min-w-40 rounded-xl border border-slate-200/80 bg-white py-1 shadow-lg dark:border-slate-700/60 dark:bg-slate-800">
                        <button type="button" @click="exportCsv('summary'); open = false"
                            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-sky-700 dark:text-slate-300 dark:hover:bg-sky-500/10">
                            Summary (CSV)
                        </button>
                        <button type="button" @click="exportCsv('detail'); open = false"
                            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-slate-700 hover:bg-sky-50 hover:text-sky-700 dark:text-slate-300 dark:hover:bg-sky-500/10">
                            Detail (CSV)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI TILES --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
            <template x-for="t in tiles" :key="t.label">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
                    <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500" x-text="t.label"></p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" :class="t.class" x-text="t.value"></p>
                    <p class="mt-0.5 text-xs text-slate-400" x-text="t.sub"></p>
                </div>
            </template>
        </div>

        {{-- SUMMARY PER PURCHASER --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
            <div class="flex items-center justify-between px-5 pb-3 pt-5">
                <div>
                    <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Summary</p>
                    <h2 class="mt-0.5 text-sm font-bold text-slate-800 dark:text-white">Per Purchaser</h2>
                </div>
                <span x-show="loading" class="text-xs text-slate-400">Loading…</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="border-y border-slate-100 dark:border-slate-700/60">
                        <tr>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-left text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">#</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-left text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Purchaser</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">SPPBJKT</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">CS</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Ontime</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Late</th>
                            <th class="w-56 whitespace-nowrap bg-slate-50 px-4 py-2.5 text-left text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Ontime rate</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Point (days)</th>
                            <th class="whitespace-nowrap bg-slate-50 px-4 py-2.5 text-right text-[0.6875rem] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/50 dark:text-slate-500">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <template x-for="(s, i) in summary" :key="s.purchaser">
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                <td class="px-4 py-2.5 text-slate-400" x-text="i + 1"></td>
                                <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-100" x-text="s.purchaser"></td>
                                <td class="px-4 py-2.5 text-right tabular-nums" x-text="s.sppbjkt"></td>
                                <td class="px-4 py-2.5 text-right tabular-nums" x-text="s.cs"></td>
                                <td class="px-4 py-2.5 text-right tabular-nums" x-text="s.ontime"></td>
                                <td class="px-4 py-2.5 text-right tabular-nums" x-text="s.late"></td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-red-100 dark:bg-red-500/20">
                                            <div class="h-full rounded-full bg-emerald-500" :style="'width:' + rate(s.ontime, s.cs) + '%'"></div>
                                        </div>
                                        <span class="w-10 text-right text-xs tabular-nums text-slate-600 dark:text-slate-300" x-text="rate(s.ontime, s.cs) + '%'"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-right font-medium tabular-nums"
                                    :class="s.point < 0 ? 'text-red-600' : 'text-emerald-600'" x-text="signed(s.point)"></td>
                                <td class="px-4 py-2.5 text-right tabular-nums" x-text="rp(s.amount)"></td>
                            </tr>
                        </template>
                        <tr x-show="!summary.length && !loading">
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-400">
                                No submitted CS in this period. Try a wider date range.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot x-show="summary.length" class="border-t border-slate-200 text-xs font-bold dark:border-slate-700/60">
                        <tr>
                            <td class="px-4 py-2.5" colspan="2">Total</td>
                            <td class="px-4 py-2.5 text-right tabular-nums" x-text="sum('sppbjkt')"></td>
                            <td class="px-4 py-2.5 text-right tabular-nums" x-text="sum('cs')"></td>
                            <td class="px-4 py-2.5 text-right tabular-nums" x-text="sum('ontime')"></td>
                            <td class="px-4 py-2.5 text-right tabular-nums" x-text="sum('late')"></td>
                            <td class="px-4 py-2.5 text-xs text-slate-500" x-text="rate(sum('ontime'), sum('cs')) + '% ontime'"></td>
                            <td class="px-4 py-2.5 text-right tabular-nums" :class="sum('point') < 0 ? 'text-red-600' : 'text-emerald-600'" x-text="signed(sum('point'))"></td>
                            <td class="px-4 py-2.5 text-right tabular-nums" x-text="rp(sum('amount'))"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- DETAIL --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-3 pt-5">
                <div>
                    <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Breakdown</p>
                    <h2 class="mt-0.5 text-sm font-bold text-slate-800 dark:text-white">
                        CS Detail <span class="font-normal text-slate-400" x-text="'(' + detail.length + ')'"></span>
                    </h2>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- Columns chooser --}}
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                            class="flex h-7.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15M4.5 9h15M4.5 15h15M6 19.5h12A1.5 1.5 0 0019.5 18V6A1.5 1.5 0 0018 4.5H6A1.5 1.5 0 004.5 6v12A1.5 1.5 0 006 19.5z" />
                            </svg>
                            Columns
                            <span class="text-slate-400" x-text="visibleCols.length + '/' + columns.length"></span>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false"
                            class="absolute right-0 top-full z-50 mt-1.5 w-60 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl dark:border-slate-700/60 dark:bg-slate-900">
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400">Show columns</p>
                                <div class="flex gap-2 text-[0.6875rem] font-semibold">
                                    <button type="button" class="text-sky-600 hover:underline" @click="setAllCols(true)">All</button>
                                    <button type="button" class="text-slate-500 hover:underline" @click="resetCols()">Default</button>
                                </div>
                            </div>
                            <div class="max-h-72 space-y-0.5 overflow-y-auto">
                                <template x-for="c in columns" :key="c.key">
                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50">
                                        <input type="checkbox" :checked="cols.includes(c.key)" @change="toggleCol(c.key)"
                                            class="h-3.5 w-3.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                        <span x-text="c.label"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Rows per page --}}
                    <div class="relative" x-data="{ open: false, opts: [['10', '10 / page'], ['25', '25 / page'], ['50', '50 / page'], ['all', 'View all']] }">
                        <button type="button" @click="open = !open"
                            class="flex h-7.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-text="opts.find(o => o[0] === perPage)[1]"></span>
                            <svg class="h-3 w-3 shrink-0 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                            class="absolute right-0 top-full z-50 mt-1.5 w-36 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700/60 dark:bg-slate-900">
                            <template x-for="o in opts" :key="o[0]">
                                <button type="button" @click="perPage = o[0]; page = 1; open = false"
                                    :class="perPage === o[0] ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50'"
                                    class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold transition">
                                    <span x-text="o[1]"></span>
                                    <template x-if="perPage === o[0]"><span><svg class="h-3.5 w-3.5 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span></template>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <p class="px-5 pb-3 text-[0.6875rem] text-slate-400">
                Benchmark: SPPB 4 · SPPK 2 · SPPJ/SPPT 10 (≤ Rp 150 million / vendor) or 20 (&gt; Rp 150 million) days · Amount = selected vendor, DPP only
            </p>

            <div class="overflow-auto" :class="perPage === 'all' ? 'max-h-[36rem]' : ''">
                <table class="min-w-full text-xs">
                    <thead class="sticky top-0 z-10">
                        <tr class="border-y border-slate-100 dark:border-slate-700/60">
                            <template x-for="c in visibleCols" :key="c.key">
                                <th @click="sortBy(c.key)"
                                    :class="(c.right ? 'text-right ' : 'text-left ') + (sortKey === c.key ? 'text-sky-600 dark:text-sky-400' : 'text-slate-400 hover:text-slate-600 dark:text-slate-500')"
                                    class="cursor-pointer select-none whitespace-nowrap bg-slate-50 px-4 py-2.5 text-[0.6875rem] font-bold uppercase tracking-wider transition-colors dark:bg-slate-800/50">
                                    <span x-text="c.label"></span>
                                    <span class="ml-0.5" :class="sortKey === c.key ? '' : 'opacity-30'"
                                        x-text="sortKey === c.key ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <template x-for="d in pagedDetail" :key="d.csid">
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                                <template x-for="c in visibleCols" :key="c.key">
                                    <td class="whitespace-nowrap px-4 py-2" :class="(c.right ? 'text-right tabular-nums ' : '') + cellClass(d, c)">
                                        <template x-if="c.key === 'doc_type'">
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-700 dark:text-slate-300" x-text="d.doc_type"></span>
                                        </template>
                                        <template x-if="c.key === 'status'">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                                :class="d.ontime ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400'"
                                                x-text="d.ontime ? 'On time' : 'Late'"></span>
                                        </template>
                                        <template x-if="c.key === 'csid' || c.key === 'sppbjktid'">
                                            <span>
                                                <template x-if="linkFor(d, c)">
                                                    <a :href="linkFor(d, c)" target="_blank" rel="noopener" :title="'Open ' + d[c.key]"
                                                        :class="c.key === 'csid' ? 'font-semibold text-sky-700 hover:text-sky-500 dark:text-sky-400 dark:hover:text-sky-300' : 'text-slate-600 hover:text-sky-600 dark:text-slate-300 dark:hover:text-sky-400'"
                                                        class="group relative inline-flex items-center gap-1 transition-all duration-200 hover:-translate-y-px after:absolute after:-bottom-0.5 after:left-0 after:h-px after:w-0 after:bg-current after:transition-all after:duration-300 hover:after:w-full">
                                                        <span x-text="d[c.key]"></span>
                                                        <svg class="h-3 w-3 -translate-x-1 opacity-0 transition-all duration-200 group-hover:translate-x-0 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M10 6H7a2 2 0 00-2 2v9a2 2 0 002 2h9a2 2 0 002-2v-3" />
                                                        </svg>
                                                    </a>
                                                </template>
                                                <template x-if="!linkFor(d, c)"><span x-text="d[c.key]"></span></template>
                                            </span>
                                        </template>
                                        <template x-if="!['doc_type', 'status', 'csid', 'sppbjktid'].includes(c.key)">
                                            <span x-text="cellText(d, c)"></span>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                        <tr x-show="!detail.length && !loading">
                            <td :colspan="visibleCols.length || 1" class="px-4 py-10 text-center text-xs text-slate-400">No data</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div x-show="detail.length" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 dark:border-slate-700/60">
                <span class="text-xs text-slate-500 dark:text-slate-400" x-text="pageInfo()"></span>
                <div x-show="perPage !== 'all' && totalPages > 1" class="flex items-center gap-1">
                    <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page === 1"
                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">‹</button>
                    <template x-for="n in pageNumbers" :key="n">
                        <button type="button" @click="page = n" x-text="n"
                            :class="page === n ? 'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'"
                            class="flex h-7 min-w-7 items-center justify-center rounded-lg border px-2 text-xs font-semibold transition"></button>
                    </template>
                    <button type="button" @click="page = Math.min(totalPages, page + 1)" :disabled="page === totalPages"
                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">›</button>
                </div>
            </div>
        </section>
    </div>

    <script>
        function kpiPurchaser() {
            const iso = d => {
                const p = n => String(n).padStart(2, '0');
                return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
            };
            const now = new Date();
            return {
                ranges: [
                    { key: 'month', label: 'This Month' },
                    { key: 'last', label: 'Last Month' },
                    { key: 'quarter', label: 'Last 3 Months' },
                    { key: 'year', label: 'This Year' },
                    { key: 'lastyear', label: 'Last Year' },
                ],
                range: 'month',
                dateOpen: false,
                f: { date_from: iso(new Date(now.getFullYear(), now.getMonth(), 1)), date_to: iso(now), doc_type: '', purchaser: '' },
                summary: [], detail: [], purchasers: {}, loading: false,

                setRange(k) {
                    const y = now.getFullYear(), m = now.getMonth();
                    const map = {
                        month: [new Date(y, m, 1), now],
                        last: [new Date(y, m - 1, 1), new Date(y, m, 0)],
                        quarter: [new Date(y, m - 2, 1), now],
                        year: [new Date(y, 0, 1), now],
                        lastyear: [new Date(y - 1, 0, 1), new Date(y - 1, 11, 31)],
                    };
                    this.range = k;
                    this.f.date_from = iso(map[k][0]);
                    this.f.date_to = iso(map[k][1]);
                    this.dateOpen = false;
                    this.load();
                },
                applyCustom() {
                    if (!this.f.date_from && !this.f.date_to) return;
                    if (this.f.date_from && this.f.date_to && this.f.date_from > this.f.date_to) {
                        [this.f.date_from, this.f.date_to] = [this.f.date_to, this.f.date_from];
                    }
                    this.range = '';
                    this.dateOpen = false;
                    this.load();
                },
                rangeLabel() {
                    const names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                    const short = s => { if (!s) return '…'; const p = s.split('-'); return +p[2] + ' ' + names[+p[1] - 1] + ' ' + p[0]; };
                    const r = this.ranges.find(x => x.key === this.range);
                    if (r) {
                        const y = this.f.date_from.slice(0, 4), mo = names[+this.f.date_from.slice(5, 7) - 1];
                        const ctx = ['year', 'lastyear'].includes(r.key) ? y : (r.key === 'quarter' ? '' : mo + ' ' + y);
                        return r.label + (ctx ? ' · ' + ctx : '');
                    }
                    return short(this.f.date_from) + ' – ' + short(this.f.date_to);
                },
                exportCsv(kind) {
                    const q = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                    const rows = kind === 'summary'
                        ? [['Purchaser', 'SPPBJKT', 'CS', 'Ontime', 'Ontime %', 'Late', 'Late %', 'Point (days)', 'Amount (Rp)']]
                            .concat(this.summary.map(s => [s.purchaser, s.sppbjkt, s.cs, s.ontime, this.rate(s.ontime, s.cs) + '%', s.late, this.rate(s.late, s.cs) + '%', s.point, s.amount]))
                        : [this.visibleCols.map(c => c.money ? c.label + ' (Rp)' : c.label)]
                            .concat(this.sortedDetail.map(d => this.visibleCols.map(c => c.key === 'status' ? (d.ontime ? 'On time' : 'Late') : (d[c.key] ?? ''))));
                    const blob = new Blob(['﻿' + rows.map(r => r.map(q).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'kpi-purchaser-' + kind + '-' + this.f.date_from + '_' + this.f.date_to + '.csv';
                    a.click();
                    URL.revokeObjectURL(a.href);
                },
                // ── Detail table: columns, sort, paging ────────────────────────────
                columns: [
                    { key: 'purchaser', label: 'Purchaser', def: true },
                    { key: 'csid', label: 'CS', def: true, link: true },
                    { key: 'sppbjktid', label: 'SPPBJKT', def: true, muted: true },
                    { key: 'doc_type', label: 'Type', def: true },
                    { key: 'company', label: 'Company', def: false },
                    { key: 'department', label: 'Department', def: false },
                    { key: 'requester', label: 'Requester', def: false },
                    { key: 'cs_date', label: 'CS Date', def: false, sort: 'cs_date_ts', muted: true },
                    { key: 'assign', label: 'Assign', def: true, sort: 'assign_ts', muted: true },
                    { key: 'submit', label: 'Submit', def: true, sort: 'submit_ts', muted: true },
                    { key: 'days', label: 'Duration', def: true, right: true, num: true, suffix: ' days' },
                    { key: 'benchmark', label: 'Benchmark', def: true, right: true, num: true, suffix: ' days', muted: true },
                    { key: 'point', label: 'Point', def: true, right: true, num: true, signed: true },
                    { key: 'status', label: 'Status', def: true, sort: 'ontime' },
                    { key: 'cs_status', label: 'CS Status', def: false },
                    { key: 'vendor', label: 'Selected Vendor', def: false },
                    { key: 'keperluan', label: 'Purpose', def: false },
                    { key: 'amount', label: 'Amount', def: true, right: true, num: true, money: true },
                    { key: 'tax', label: 'Tax', def: false, right: true, num: true, money: true },
                    { key: 'grand_total', label: 'Total incl. Tax', def: false, right: true, num: true, money: true },
                ],
                cols: [],
                sortKey: 'submit', sortDir: 'desc',
                page: 1, perPage: '10',

                initCols() {
                    let saved = null;
                    try { saved = JSON.parse(localStorage.getItem('rdp_cols') || 'null'); } catch (e) {}
                    const valid = this.columns.map(c => c.key);
                    this.cols = Array.isArray(saved) && saved.length ? saved.filter(k => valid.includes(k)) : this.defaultCols();
                    if (!this.cols.length) this.cols = this.defaultCols();
                },
                defaultCols() { return this.columns.filter(c => c.def).map(c => c.key); },
                saveCols() { try { localStorage.setItem('rdp_cols', JSON.stringify(this.cols)); } catch (e) {} },
                toggleCol(k) {
                    if (this.cols.includes(k)) {
                        if (this.cols.length === 1) return;
                        this.cols = this.cols.filter(x => x !== k);
                    } else {
                        this.cols = this.columns.map(c => c.key).filter(x => this.cols.includes(x) || x === k);
                    }
                    this.saveCols();
                },
                setAllCols(on) { this.cols = on ? this.columns.map(c => c.key) : this.defaultCols(); this.saveCols(); },
                resetCols() { this.cols = this.defaultCols(); this.saveCols(); },
                get visibleCols() { return this.columns.filter(c => this.cols.includes(c.key)); },

                sortBy(k) {
                    if (this.sortKey === k) this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    else { this.sortKey = k; this.sortDir = 'asc'; }
                    this.page = 1;
                },
                get sortedDetail() {
                    const col = this.columns.find(c => c.key === this.sortKey);
                    if (!col) return this.detail;
                    const k = col.sort || col.key, dir = this.sortDir === 'asc' ? 1 : -1;
                    return [...this.detail].sort((a, b) => {
                        let x = a[k], y = b[k];
                        if (typeof x === 'boolean') { x = x ? 1 : 0; y = y ? 1 : 0; }
                        if (col.num || typeof x === 'number') return (Number(x) - Number(y)) * dir;
                        return String(x ?? '').localeCompare(String(y ?? ''), undefined, { numeric: true, sensitivity: 'base' }) * dir;
                    });
                },
                get totalPages() { return this.perPage === 'all' ? 1 : Math.max(1, Math.ceil(this.detail.length / Number(this.perPage))); },
                get pagedDetail() {
                    if (this.perPage === 'all') return this.sortedDetail;
                    const n = Number(this.perPage), start = (Math.min(this.page, this.totalPages) - 1) * n;
                    return this.sortedDetail.slice(start, start + n);
                },
                get pageNumbers() {
                    const t = this.totalPages, c = this.page, out = [];
                    for (let i = Math.max(1, c - 2); i <= Math.min(t, c + 2); i++) out.push(i);
                    return out;
                },
                pageInfo() {
                    const t = this.detail.length;
                    if (!t) return '';
                    if (this.perPage === 'all') return 'Showing all ' + t;
                    const n = Number(this.perPage), s = (this.page - 1) * n + 1;
                    return 'Showing ' + s + '–' + Math.min(t, s + n - 1) + ' of ' + t;
                },
                linkFor(d, c) {
                    if (c.key === 'csid') return d.cs_hash ? '/showcs/' + d.cs_hash : null;
                    const paths = { SPPB: 'showsppbs', SPPJ: 'showsppjs', SPPK: 'showsppks', SPPT: 'showsppts' };
                    return d.doc_hash && paths[d.doc_type] ? '/' + paths[d.doc_type] + '/' + d.doc_hash : null;
                },
                cellText(d, c) {
                    const v = d[c.key];
                    if (c.signed) return this.signed(v);
                    if (c.money) return this.rp(v);
                    return (v ?? '') + (c.suffix && v !== null && v !== undefined ? c.suffix : '');
                },
                cellClass(d, c) {
                    if (c.signed) return (d.point < 0 ? 'text-red-600' : 'text-emerald-600') + ' font-medium';
                    if (c.link) return 'font-medium text-sky-700 dark:text-sky-400';
                    if (c.muted) return 'text-slate-500';
                    return '';
                },
                async load() {
                    this.loading = true;
                    try {
                        const res = await fetch("{{ route('reportdetailpurchase.json') }}?" + new URLSearchParams(this.f), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        this.summary = data.summary;
                        this.detail = data.detail;
                        this.page = 1;
                        if (!this.f.purchaser) this.purchasers = data.purchasers;
                    } finally { this.loading = false; }
                },
                get tiles() {
                    const cs = this.sum('cs'), pt = this.sum('point');
                    return [
                        { label: 'Purchasers', value: this.summary.length, sub: 'active in period', class: '' },
                        { label: 'CS submitted', value: cs, sub: this.sum('sppbjkt') + ' SPPBJKT', class: '' },
                        { label: 'Ontime', value: this.rate(this.sum('ontime'), cs) + '%', sub: this.sum('ontime') + ' of ' + cs + ' CS', class: 'text-emerald-600' },
                        { label: 'Total point', value: this.signed(pt), sub: 'days vs benchmark', class: pt < 0 ? 'text-red-600' : 'text-emerald-600' },
                        { label: 'Amount', value: this.short(this.sum('amount')), sub: 'selected vendor, DPP', class: '' },
                    ];
                },
                sum(k) { return this.summary.reduce((a, s) => a + Number(s[k]), 0); },
                rate(n, t) { return t ? Math.round(n / t * 100) : 0; },
                signed(n) { return (n > 0 ? '+' : '') + n; },
                rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); },
                short(n) {
                    n = Number(n);
                    if (n >= 1e9) return 'Rp ' + parseFloat((n / 1e9).toFixed(2)).toLocaleString('id-ID') + ' bn';
                    if (n >= 1e6) return 'Rp ' + parseFloat((n / 1e6).toFixed(1)).toLocaleString('id-ID') + ' mn';
                    return 'Rp ' + n.toLocaleString('id-ID');
                },
            };
        }
    </script>
</x-app-layout>
