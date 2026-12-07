<x-app-layout>
    <div class="mx-auto w-full max-w-none p-4 sm:p-6" x-data="{ tab: @js((request('tab') === 'monitoring' || !empty($initialMonitoringHash)) ? 'monitoring' : 'planning'), createOpen: false, detailOpen: false, detailLoading: false, detailError: '', planningDetail: null, detailRequest: 0, rows: [{id: 1, weight: 0}, {id: 2, weight: 0}], development: [{id: 1}], nextId: 3, selectedEmployees: @js($employees->where('employee_id', auth()->user()->npk)->pluck('employee_id')->map(fn ($id) => (string) $id)->values()), employeeOptions: @js($employees->map(fn ($employee) => ['id' => (string) $employee->employee_id, 'name' => trim($employee->first_name.' '.$employee->last_name), 'level' => $employee->job_level])->values()), competencies: @js($competencies), approvalLines: @js($approvalLines), year: @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''), unavailableByYear: @js((object) $unavailableByYear), saving: false }" x-init="selectedEmployees = selectedEmployees.filter(id => !(unavailableByYear[year] || {})[id]); if (@js($initialPlanningHash ?? null)) openPlanningDetail($data, window.location.href, false); window.addEventListener('popstate', () => { if (window.location.pathname.includes('/showplanning/')) openPlanningDetail($data, window.location.href, false); else { detailRequest++; detailOpen = false; } })" @keydown.escape.window="createOpen = false; if (detailOpen) closePlanningDetail($data)">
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

                <section x-show="tab === 'planning'" role="tabpanel" id="panel-planning" aria-labelledby="tab-planning" class="py-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div><h2 class="text-lg font-semibold text-slate-900 dark:text-white">List Planning</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar template perencanaan kinerja.</p></div>
                        <button type="button" @click="rows = [{id: 1, weight: 0}, {id: 2, weight: 0}]; development = [{id: 1}]; nextId = 3; selectedEmployees = []; year = @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''); createOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"><span class="text-lg leading-none">+</span> Create</button>
                    </div>
                    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-white/5 dark:text-slate-400"><tr>
                                <th class="px-5 py-4">No. Planning</th><th class="px-5 py-4">Periode (Year)</th><th class="px-5 py-4">Template Date</th><th class="px-5 py-4">Employee</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Action</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @if ($planningError)
                                    <tr><td colspan="6" class="px-5 py-10 text-center text-red-600 dark:text-red-400">Data planning belum dapat dimuat. Silakan coba kembali.</td></tr>
                                @elseif ($planning->isEmpty())
                                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data planning yang dapat ditampilkan.</td></tr>
                                @else
                                    @foreach ($planning as $row)
                                        @php
                                            $status = match ($row->status) { 'P' => (int) $row->periode < 2026 ? 'Completed' : 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'X' => 'Cancel', 'D' => 'Revise', default => 'Draft' };
                                            $statusStyle = match ($status) { 'Completed' => 'background:#dcfce7;color:#15803d', 'On Progress' => 'background:#fef3c7;color:#a16207', 'Rejected' => 'background:#fee2e2;color:#b91c1c', 'Revise' => 'background:#ffedd5;color:#c2410c', 'Cancel' => 'background:#e2e8f0;color:#475569', default => 'background:#e0e7ff;color:#4338ca' };
                                            $employeeNames = collect(explode(',', (string) $row->employee_id))->map(fn ($id) => trim($id))->filter()->map(fn ($id) => $names->get($id) ?: $id)->join(', ');
                                        @endphp
                                        <tr class="text-slate-700 dark:text-slate-200"><td class="whitespace-nowrap px-5 py-4 font-semibold"><button type="button" @click="openPlanningDetail($data, @js(route('performance-management.appraisals.planning.show', \Vinkla\Hashids\Facades\Hashids::encode($row->id))))" class="inline-flex min-w-[120px] justify-center rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ $row->template_id }}</button></td><td class="px-5 py-4">{{ $row->periode }}</td><td class="whitespace-nowrap px-5 py-4">{{ $row->templatedate }}</td><td class="px-5 py-4">{{ $employeeNames }}</td><td class="px-5 py-4"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" style="{{ $statusStyle }}">{{ $status }}</span></td><td class="whitespace-nowrap px-5 py-4">
                                            @if ($row->can_copy)<button type="button" title="Copy template" aria-label="Copy template {{ $row->template_id }}" @click="copyPlanningTemplate($data, @js(route('performance-management.appraisals.planning.copy', \Vinkla\Hashids\Facades\Hashids::encode($row->id))))" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h2"/></svg></button>@endif
                                            @if ($row->can_delete)<button type="button" title="Hapus planning" aria-label="Hapus planning {{ $row->template_id }}" @click="deletePlanningTemplate(@js(route('performance-management.appraisals.planning.delete', \Vinkla\Hashids\Facades\Hashids::encode($row->id))), @js($row->template_id))" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-600 hover:bg-red-50"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg></button>@endif
                                        </td></tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if (!$planningError && $planning->hasPages())<div class="mt-4">{{ $planning->links() }}</div>@endif
                </section>

                <section x-show="tab === 'monitoring'" x-cloak role="tabpanel" id="panel-monitoring" aria-labelledby="tab-monitoring" class="py-7">
                    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg font-semibold text-slate-900 dark:text-white">List Monitoring Performance</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar monitoring kinerja yang dapat Anda akses.</p></div>
                    <button type="button" @click="$dispatch('open-monitoring-create')" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"><span class="text-lg leading-none">+</span> Create</button></div>
                    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
                        <table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-white/5"><tr>
                            <th class="px-5 py-4">Doc No</th><th class="px-5 py-4">Name</th><th class="px-5 py-4">Periode</th><th class="px-5 py-4">Branch</th><th class="px-5 py-4">Dept Name</th><th class="px-5 py-4">Position</th><th class="px-5 py-4">Status</th>
                        </tr></thead><tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @if ($monitoringError)
                                <tr><td colspan="7" class="px-5 py-10 text-center text-red-600">Data monitoring belum dapat dimuat. Silakan coba kembali.</td></tr>
                            @elseif ($monitoring->isEmpty())
                                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data monitoring.</td></tr>
                            @else
                                @foreach ($monitoring as $item)
                                    @php
                                        $monitoringStatus = match ($item->status_monitoring) { 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', 'X' => 'Cancel', 'D' => 'Revise', default => 'Draft' };
                                        $monitoringStyle = match ($monitoringStatus) { 'Completed' => 'background:#dcfce7;color:#15803d', 'On Progress' => 'background:#fef3c7;color:#a16207', 'Rejected' => 'background:#fee2e2;color:#b91c1c', 'Revise' => 'background:#ffedd5;color:#c2410c', 'Cancel' => 'background:#e2e8f0;color:#475569', default => 'background:#e0e7ff;color:#4338ca' };
                                    @endphp
                                    <tr class="text-slate-700 dark:text-slate-200"><td class="whitespace-nowrap px-5 py-4 font-semibold"><button type="button" @click="$dispatch('open-monitoring-detail', {url: @js(route('performance-management.appraisals.monitoring.show', \Vinkla\Hashids\Facades\Hashids::encode($item->id)))})" class="inline-flex min-w-[120px] justify-center rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ \App\Services\PerformanceDocument::monitoring($item->docid) }}</button></td><td class="px-5 py-4">{{ trim($item->first_name.' '.$item->last_name) ?: $item->employee_id }}</td><td class="px-5 py-4">{{ $item->periode }}</td><td class="px-5 py-4">{{ $item->branch }}</td><td class="px-5 py-4">{{ $item->organization_name }}</td><td class="px-5 py-4">{{ $item->job_position }}</td><td class="px-5 py-4"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" style="{{ $monitoringStyle }}">{{ $monitoringStatus }}</span></td></tr>
                                @endforeach
                            @endif
                        </tbody></table>
                    </div>
                    @if (!$monitoringError && $monitoring->hasPages())<div class="mt-4">{{ $monitoring->links() }}</div>@endif
                </section>

                @foreach ([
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
        @include('pages.performance-management.partials.create-planning')
        @include('pages.performance-management.partials.create-monitoring')
        @include('pages.performance-management.partials.show-monitoring')
        @include('pages.performance-management.partials.show-planning')
    </div>
</x-app-layout>
