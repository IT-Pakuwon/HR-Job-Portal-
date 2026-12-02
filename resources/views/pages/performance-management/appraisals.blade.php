<x-app-layout>
    <div class="mx-auto w-full max-w-7xl p-4 sm:p-6" x-data="{ tab: 'planning' }">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-slate-100 bg-gradient-to-r from-blue-50 via-white to-indigo-50 px-6 py-7 dark:border-white/10 dark:from-blue-950/40 dark:via-gray-900 dark:to-indigo-950/30 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">Performance Management</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Performance Appraisal</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">Kelola siklus penilaian kinerja dari perencanaan hingga evaluasi akhir tahun.</p>
            </div>

            <div class="px-4 sm:px-8">
                <div class="flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-white/10" role="tablist" aria-label="Tahapan penilaian kinerja">
                    @foreach ([['planning', '01', 'Planning'], ['monitoring', '02', 'Monitoring'], ['year-end', '03', 'Year-End Review']] as [$key, $number, $label])
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'"
                            class="flex shrink-0 items-center gap-2 border-b-2 px-3 py-4 text-sm font-semibold transition sm:px-5"
                            :class="tab === '{{ $key }}' ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'">
                            <span class="text-xs opacity-60">{{ $number }}</span>{{ $label }}
                        </button>
                    @endforeach
                </div>

                @foreach ([
                    ['planning', 'Planning', 'Mulai dengan menyusun target dan rencana kinerja untuk periode penilaian.'],
                    ['monitoring', 'Monitoring', 'Pantau perkembangan dan tindak lanjut target selama periode penilaian.'],
                    ['year-end', 'Year-End Review', 'Tinjau pencapaian dan hasil penilaian pada akhir periode.'],
                ] as [$key, $title, $description])
                    <section x-show="tab === '{{ $key }}'" x-cloak role="tabpanel" id="panel-{{ $key }}" aria-labelledby="tab-{{ $key }}" class="py-7 sm:py-9">
                        <div class="flex items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v13a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
                            </span>
                            <div><h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $title }}</h2><p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $description }}</p></div>
                        </div>
                        <div class="mt-6 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center dark:border-white/10 dark:bg-white/[0.02]">
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $title }}</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Fitur dan data untuk tahap ini belum tersedia.</p>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
