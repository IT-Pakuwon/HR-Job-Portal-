<x-app-layout>
    @include('pages.performance-management.partials.appraisal-styles')
    <div class="appraisal-workspace mx-auto w-full max-w-none p-4 sm:p-6" x-data="{ tab: @js((!empty($initialYearEndHash) || request('tab') === 'year-end') ? 'year-end' : ((request('tab') === 'monitoring' || !empty($initialMonitoringHash)) ? 'monitoring' : 'planning')), createOpen: false, detailOpen: false, detailLoading: false, detailError: '', planningDetail: null, editRows: [], editDevelopment: [], detailSaving: false, detailRequest: 0, rows: [{id: 1, weight: 0}, {id: 2, weight: 0}], development: [{id: 1}], nextId: 3, selectedEmployees: @js($employees->where('employee_id', auth()->user()->npk)->pluck('employee_id')->map(fn ($id) => (string) $id)->values()), employeeOptions: @js($employees->map(fn ($employee) => ['id' => (string) $employee->employee_id, 'name' => trim($employee->first_name.' '.$employee->last_name), 'level' => $employee->job_level])->values()), competencies: @js($competencies), approvalLines: @js($approvalLines), year: @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''), unavailableByYear: @js((object) $unavailableByYear), saving: false }" x-init="selectedEmployees = selectedEmployees.filter(id => !(unavailableByYear[year] || {})[id]); if (@js($initialPlanningHash ?? null)) openPlanningDetail($data, window.location.href, false); window.addEventListener('popstate', () => { if (window.location.pathname.includes('/showplanning/')) openPlanningDetail($data, window.location.href, false); else { detailRequest++; detailOpen = false; } })" @keydown.escape.window="createOpen = false; if (detailOpen) closePlanningDetail($data)">
        <div class="appraisal-shell overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="appraisal-hero">
                <div class="appraisal-hero-content">
                    <div class="appraisal-eyebrow"><span class="appraisal-eyebrow-dot"></span> PERFORMANCE MANAGEMENT</div>
                    <h1>Performance Appraisal</h1>
                    <p>Rencanakan target, pantau perkembangan, dan tinjau hasil kinerja dalam satu tempat.</p>
                    <div class="appraisal-hero-meta"><span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 3v7l4 2M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg> Siklus penilaian kinerja</span><span class="appraisal-meta-separator"></span><span>Planning <span aria-hidden="true">&rarr;</span> Monitoring <span aria-hidden="true">&rarr;</span> Year-End Review</span></div>
                </div>
                <div class="appraisal-hero-art" aria-hidden="true"><div class="appraisal-art-ring appraisal-art-ring-one"></div><div class="appraisal-art-ring appraisal-art-ring-two"></div><div class="appraisal-art-icon"><svg viewBox="0 0 48 48" fill="none"><path d="M12 34V24m12 10V14m12 20V20" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/><path d="M9 38h30" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></div></div>
            </div>
            <div class="appraisal-announcement" aria-label="Pengumuman Performance Management">
                <span class="appraisal-announcement-label">Informasi</span>
                <div class="appraisal-announcement-window">
                    <div class="appraisal-announcement-track">
                        @for ($copy = 0; $copy < 2; $copy++)
                            <span class="appraisal-announcement-message" @if ($copy) aria-hidden="true" @endif>
                                <svg class="appraisal-announcement-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10v4a2 2 0 0 0 2 2h3l2 4h3l-1.5-4L20 19V5L9 8H6a2 2 0 0 0-2 2Zm5-2v8m11-7a3 3 0 0 1 0 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Pengisian Performance Management ini khusus karyawan yang join sebelum tanggal <strong>1 Januari {{ now('Asia/Jakarta')->year }}</strong>.
                            </span>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="appraisal-content px-4 sm:px-8">
                <div class="appraisal-stage-heading"><div><span class="appraisal-overline">WORKSPACE</span><h2>Tahapan penilaian</h2></div><p>Pilih tahap untuk melihat dan mengelola dokumen.</p></div>
                <div class="appraisal-stages" role="tablist" aria-label="Tahapan penilaian kinerja">
                    @foreach ([['planning', '01', 'Planning', 'Tentukan target kinerja'], ['monitoring', '02', 'Monitoring', 'Pantau perkembangan'], ['year-end', '03', 'Year-End Review', 'Tinjau hasil akhir']] as [$key, $number, $label, $description])
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'" class="appraisal-stage" :class="{ 'is-active': tab === '{{ $key }}' }">
                            <span class="appraisal-stage-number">{{ $number }}</span><span class="appraisal-stage-copy"><strong>{{ $label }}</strong><small>{{ $description }}</small></span><svg class="appraisal-stage-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7.5 4.5 5.5 5.5-5.5 5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    @endforeach
                </div>

                <section x-show="tab === 'planning'" role="tabpanel" id="panel-planning" aria-labelledby="tab-planning" class="py-7">
                    <div class="appraisal-list-heading flex flex-wrap items-center justify-between gap-3">
                        <div><span class="appraisal-overline">01 / PLANNING</span><h2 class="text-lg font-semibold text-slate-900 dark:text-white">List Planning</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar template perencanaan kinerja.</p></div>
                        <button type="button" @click="rows = [{id: 1, weight: 0}, {id: 2, weight: 0}]; development = [{id: 1}]; nextId = 3; selectedEmployees = []; year = @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''); createOpen = true" class="appraisal-create inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"><span class="text-lg leading-none">+</span> Create</button>
                    </div>
                    @include('pages.performance-management.partials.period-filter', ['filterTab' => 'planning', 'filterYears' => $planningYears])
                    <div class="appraisal-list-meta"><span><span class="appraisal-list-indicator"></span> Dokumen yang dapat Anda akses</span><span class="appraisal-list-count">{{ $planningError ? '-' : $planning->total() }} dokumen</span></div>
                    <div class="appraisal-list mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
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
                                        <tr class="text-slate-700 dark:text-slate-200"><td data-label="No. Planning" class="whitespace-nowrap px-5 py-4 font-semibold"><button type="button" @click="openPlanningDetail($data, @js(route('performance-management.appraisals.planning.show', \Vinkla\Hashids\Facades\Hashids::encode($row->id))))" class="appraisal-doc-button inline-flex min-w-[120px] justify-center rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ $row->template_id }}</button></td><td data-label="Periode" class="px-5 py-4">{{ $row->periode }}</td><td data-label="Tanggal" class="whitespace-nowrap px-5 py-4">{{ $row->templatedate }}</td><td data-label="Karyawan" class="px-5 py-4">{{ $employeeNames }}</td><td data-label="Status" class="px-5 py-4"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" style="{{ $statusStyle }}">{{ $status }}</span></td><td data-label="Action" class="whitespace-nowrap px-5 py-4">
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
                    <div class="appraisal-list-heading flex flex-wrap items-center justify-between gap-3"><div><span class="appraisal-overline">02 / MONITORING</span><h2 class="text-lg font-semibold text-slate-900 dark:text-white">List Monitoring Performance</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Daftar monitoring kinerja yang dapat Anda akses.</p></div>
                    <button type="button" @click="$dispatch('open-monitoring-create')" class="appraisal-create inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"><span class="text-lg leading-none">+</span> Create</button></div>
                    @include('pages.performance-management.partials.period-filter', ['filterTab' => 'monitoring', 'filterYears' => $monitoringYears])
                    <div class="appraisal-list-meta"><span><span class="appraisal-list-indicator"></span> Dokumen yang dapat Anda akses</span><span class="appraisal-list-count">{{ $monitoringError ? '-' : $monitoring->total() }} dokumen</span></div>
                    <div class="appraisal-list mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10">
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
                                    <tr class="text-slate-700 dark:text-slate-200"><td data-label="Doc No" class="whitespace-nowrap px-5 py-4 font-semibold"><button type="button" @click="$dispatch('open-monitoring-detail', {url: @js(route('performance-management.appraisals.monitoring.show', \Vinkla\Hashids\Facades\Hashids::encode($item->id)))})" class="appraisal-doc-button inline-flex min-w-[120px] justify-center rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ \App\Services\PerformanceDocument::monitoring($item->docid) }}</button></td><td data-label="Karyawan" class="px-5 py-4">{{ trim($item->first_name.' '.$item->last_name) ?: $item->employee_id }}</td><td data-label="Periode" class="px-5 py-4">{{ $item->periode }}</td><td data-label="Branch" class="px-5 py-4">{{ $item->branch }}</td><td data-label="Department" class="px-5 py-4">{{ $item->organization_name }}</td><td data-label="Position" class="px-5 py-4">{{ $item->job_position }}</td><td data-label="Status" class="px-5 py-4"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" style="{{ $monitoringStyle }}">{{ $monitoringStatus }}</span></td></tr>
                                @endforeach
                            @endif
                        </tbody></table>
                    </div>
                    @if (!$monitoringError && $monitoring->hasPages())<div class="mt-4">{{ $monitoring->links() }}</div>@endif
                </section>

                <section x-show="tab === 'year-end'" x-cloak role="tabpanel" id="panel-year-end" aria-labelledby="tab-year-end" class="py-7">
                    <div class="appraisal-list-heading flex flex-wrap items-center justify-between gap-3"><div><span class="appraisal-overline">03 / YEAR-END REVIEW</span><h2 class="text-lg font-semibold">List Year-End Review</h2><p class="mt-1 text-sm text-slate-500">Daftar penilaian akhir tahun dari Monitoring yang sudah selesai.</p></div><button type="button" @click="$dispatch('open-year-end-create')" class="appraisal-create rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white">+ Create</button></div>
                    @include('pages.performance-management.partials.period-filter', ['filterTab' => 'year-end', 'filterYears' => $yearEndYears])
                    <div class="appraisal-list-meta"><span><span class="appraisal-list-indicator"></span> Dokumen yang dapat Anda akses</span><span class="appraisal-list-count">{{ $yearEndError ? '-' : $yearEnd->total() }} dokumen</span></div>
                    <div class="appraisal-list mt-5 overflow-x-auto rounded-xl border border-slate-200"><table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-4">Doc No</th><th class="px-5 py-4">Name</th><th class="px-5 py-4">Periode</th><th class="px-5 py-4">Branch</th><th class="px-5 py-4">Dept Name</th><th class="px-5 py-4">Position</th><th class="px-5 py-4">Status</th></tr></thead><tbody class="divide-y divide-slate-100">
                        @if ($yearEndError)<tr><td colspan="7" class="p-10 text-center text-red-600">Data Year-End belum dapat dimuat.</td></tr>
                        @elseif ($yearEnd->isEmpty())<tr><td colspan="7" class="p-10 text-center text-slate-500">Belum ada data Year-End Review.</td></tr>
                        @else @foreach ($yearEnd as $item)
                            @php $yearStatus = match ($item->status_yearendreview) { 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', default => 'Draft' }; $yearStyle = match ($yearStatus) { 'Completed' => 'background:#dcfce7;color:#15803d', 'On Progress' => 'background:#fef3c7;color:#a16207', 'Rejected' => 'background:#fee2e2;color:#b91c1c', default => 'background:#e0e7ff;color:#4338ca' }; @endphp
                            <tr><td data-label="Doc No" class="px-5 py-4"><button type="button" @click="$dispatch('open-year-end-detail', {url: @js(route('performance-management.appraisals.year-end.show', \Vinkla\Hashids\Facades\Hashids::encode($item->id)))})" class="appraisal-doc-button min-w-[120px] rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white">{{ \App\Services\PerformanceDocument::yearEnd($item->docid) }}</button></td><td data-label="Karyawan" class="px-5 py-4">{{ trim($item->first_name.' '.$item->last_name) ?: $item->employee_id }}</td><td data-label="Periode" class="px-5 py-4">{{ $item->periode }}</td><td data-label="Branch" class="px-5 py-4">{{ $item->branch }}</td><td data-label="Department" class="px-5 py-4">{{ $item->organization_name }}</td><td data-label="Position" class="px-5 py-4">{{ $item->job_position }}</td><td data-label="Status" class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold" style="{{ $yearStyle }}">{{ $yearStatus }}</span></td></tr>
                        @endforeach @endif
                    </tbody></table></div>
                    @if (!$yearEndError && $yearEnd->hasPages())<div class="mt-4">{{ $yearEnd->links() }}</div>@endif
                </section>
            </div>
        </div>
        @include('pages.performance-management.partials.create-planning')
        @include('pages.performance-management.partials.create-monitoring')
        @include('pages.performance-management.partials.show-monitoring')
        @include('pages.performance-management.partials.year-end')
        @include('pages.performance-management.partials.show-planning')
    </div>
</x-app-layout>
