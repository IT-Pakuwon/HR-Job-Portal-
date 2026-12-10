<x-app-layout>
    @include('pages.performance-management.partials.appraisal-styles')
    <x-spp-form-styles />
    @include('pages.performance-management.partials.select2-directive')
    @include('pages.performance-management.partials.modal-guard')
    <div class="appraisal-workspace -m-2 w-[calc(100%+1rem)] max-w-none p-0" x-data="{ tab: @js((!empty($initialYearEndHash) || request('tab') === 'year-end') ? 'year-end' : ((request('tab') === 'monitoring' || !empty($initialMonitoringHash)) ? 'monitoring' : 'planning')), createOpen: false, detailOpen: false, detailLoading: false, detailError: '', planningDetail: null, editRows: [], editDevelopment: [], detailSaving: false, detailRequest: 0, rows: [{id: 1, weight: 0}, {id: 2, weight: 0}], development: [{id: 1}], nextId: 3, selectedEmployees: @js($employees->where('employee_id', auth()->user()->npk)->pluck('employee_id')->map(fn ($id) => (string) $id)->values()), employeeOptions: @js($employees->map(fn ($employee) => ['id' => (string) $employee->employee_id, 'name' => trim($employee->first_name.' '.$employee->last_name), 'level' => $employee->job_level])->values()), competencies: @js($competencies), approvalLines: @js($approvalLines), year: @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''), unavailableByYear: @js((object) $unavailableByYear), saving: false }" x-init="const autoPickEmployee = () => { if (!createOpen || !year) return; const free = employeeOptions.filter(item => !(unavailableByYear[year] || {})[item.id]); if (free.length === 1) selectedEmployees = [free[0].id]; }; $watch('createOpen', autoPickEmployee); $watch('year', autoPickEmployee); selectedEmployees = selectedEmployees.filter(id => !(unavailableByYear[year] || {})[id]); if (@js($initialPlanningHash ?? null)) openPlanningDetail($data, window.location.href, false); window.addEventListener('popstate', () => { if (window.location.pathname.includes('/showplanning/')) openPlanningDetail($data, window.location.href, false); else { detailRequest++; detailOpen = false; } })" @keydown.escape.window="if (createOpen) apConfirmClose(() => createOpen = false); else if (detailOpen) apConfirmClose(() => closePlanningDetail($data), planningDetail?.can_edit)">
        <div class="appraisal-shell">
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
            <div class="appraisal-content px-4 pb-4">
                <div class="appraisal-stages" role="tablist" aria-label="Tahapan penilaian kinerja">
                    @foreach ([['planning', '01', 'Planning', 'Tentukan target kinerja'], ['monitoring', '02', 'Monitoring', 'Pantau perkembangan'], ['year-end', '03', 'Year-End Review', 'Tinjau hasil akhir']] as [$key, $number, $label, $description])
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'" class="appraisal-stage" :class="{ 'is-active': tab === '{{ $key }}' }">
                            <span class="appraisal-stage-number">{{ $number }}</span><span class="appraisal-stage-copy"><strong>{{ $label }}</strong><small>{{ $description }}</small></span><svg class="appraisal-stage-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7.5 4.5 5.5 5.5-5.5 5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    @endforeach
                </div>

                <section x-show="tab === 'planning'" role="tabpanel" id="panel-planning" aria-labelledby="tab-planning" class="pt-2">
<div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
<x-list-page-header title="List Planning" :subtitle="'Daftar template perencanaan kinerja · '.($planningError ? '-' : $planning->total()).' dokumen'">
@include('pages.performance-management.partials.period-filter', ['filterTab' => 'planning', 'filterYears' => $planningYears])
<button type="button" @click="rows = [{id: 1, weight: 0}, {id: 2, weight: 0}]; development = [{id: 1}]; nextId = 3; selectedEmployees = []; year = @js($periods->contains(fn ($p) => (string) $p->periode === (string) now('Asia/Jakarta')->year) ? (string) now('Asia/Jakarta')->year : ''); if (!employeeOptions.some(e => @js($periods->pluck('periode')->map(fn ($p) => (string) $p)->values()).some(y => !(unavailableByYear[y] || {})[e.id]))) { apNotice('Cannot create Planning', 'Every employee you can create a Planning for already has one in the open periods.'); } else { createOpen = true }" class="appraisal-create inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500"><i class="fa-solid fa-plus text-xs"></i>Create</button>
</x-list-page-header>
<div class="appraisal-list overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400"><tr>
                                <th class="px-4 py-3 font-medium">No. Planning</th><th class="px-4 py-3 font-medium">Periode (Year)</th><th class="px-4 py-3 font-medium">Template Date</th><th class="px-4 py-3 font-medium">Employee</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Action</th>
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
</div>
                    @if (!$planningError && $planning->hasPages())<div class="mt-4">{{ $planning->links() }}</div>@endif
                </section>

                <section x-show="tab === 'monitoring'" x-cloak role="tabpanel" id="panel-monitoring" aria-labelledby="tab-monitoring" class="pt-2">
<div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
<x-list-page-header title="List Monitoring Performance" :subtitle="'Daftar monitoring kinerja yang dapat Anda akses · '.($monitoringError ? '-' : $monitoring->total()).' dokumen'">
@include('pages.performance-management.partials.period-filter', ['filterTab' => 'monitoring', 'filterYears' => $monitoringYears])
<button type="button" @click="$dispatch('open-monitoring-create')" class="appraisal-create inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500"><i class="fa-solid fa-plus text-xs"></i>Create</button>
</x-list-page-header>
<div class="appraisal-list overflow-x-auto">
                        <table class="min-w-full text-left text-sm"><thead class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400"><tr>
                            <th class="px-4 py-3 font-medium">Doc No</th><th class="px-4 py-3 font-medium">Name</th><th class="px-4 py-3 font-medium">Periode</th><th class="px-4 py-3 font-medium">Branch</th><th class="px-4 py-3 font-medium">Dept Name</th><th class="px-4 py-3 font-medium">Position</th><th class="px-4 py-3 font-medium">Status</th>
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
</div>
                    @if (!$monitoringError && $monitoring->hasPages())<div class="mt-4">{{ $monitoring->links() }}</div>@endif
                </section>

                <section x-show="tab === 'year-end'" x-cloak role="tabpanel" id="panel-year-end" aria-labelledby="tab-year-end" class="pt-2">
<div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
<x-list-page-header title="List Year-End Review" :subtitle="'Daftar penilaian akhir tahun dari Monitoring yang sudah selesai · '.($yearEndError ? '-' : $yearEnd->total()).' dokumen'">
@include('pages.performance-management.partials.period-filter', ['filterTab' => 'year-end', 'filterYears' => $yearEndYears])
<button type="button" @click="$dispatch('open-year-end-create')" class="appraisal-create inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500"><i class="fa-solid fa-plus text-xs"></i>Create</button>
</x-list-page-header>
<div class="appraisal-list overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400"><tr><th class="px-4 py-3 font-medium">Doc No</th><th class="px-4 py-3 font-medium">Name</th><th class="px-4 py-3 font-medium">Periode</th><th class="px-4 py-3 font-medium">Branch</th><th class="px-4 py-3 font-medium">Dept Name</th><th class="px-4 py-3 font-medium">Position</th><th class="px-4 py-3 font-medium">Status</th></tr></thead><tbody class="divide-y divide-slate-100">
                        @if ($yearEndError)<tr><td colspan="7" class="p-10 text-center text-red-600">Data Year-End belum dapat dimuat.</td></tr>
                        @elseif ($yearEnd->isEmpty())<tr><td colspan="7" class="p-10 text-center text-slate-500">Belum ada data Year-End Review.</td></tr>
                        @else @foreach ($yearEnd as $item)
                            @php $yearStatus = match ($item->status_yearendreview) { 'P' => 'On Progress', 'C' => 'Completed', 'R' => 'Rejected', default => 'Draft' }; $yearStyle = match ($yearStatus) { 'Completed' => 'background:#dcfce7;color:#15803d', 'On Progress' => 'background:#fef3c7;color:#a16207', 'Rejected' => 'background:#fee2e2;color:#b91c1c', default => 'background:#e0e7ff;color:#4338ca' }; @endphp
                            <tr><td data-label="Doc No" class="px-5 py-4"><button type="button" @click="$dispatch('open-year-end-detail', {url: @js(route('performance-management.appraisals.year-end.show', \Vinkla\Hashids\Facades\Hashids::encode($item->id)))})" class="appraisal-doc-button min-w-[120px] rounded-md bg-slate-600 px-3 py-2 text-xs font-semibold text-white">{{ \App\Services\PerformanceDocument::yearEnd($item->docid) }}</button></td><td data-label="Karyawan" class="px-5 py-4">{{ trim($item->first_name.' '.$item->last_name) ?: $item->employee_id }}</td><td data-label="Periode" class="px-5 py-4">{{ $item->periode }}</td><td data-label="Branch" class="px-5 py-4">{{ $item->branch }}</td><td data-label="Department" class="px-5 py-4">{{ $item->organization_name }}</td><td data-label="Position" class="px-5 py-4">{{ $item->job_position }}</td><td data-label="Status" class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold" style="{{ $yearStyle }}">{{ $yearStatus }}</span></td></tr>
                        @endforeach @endif
                    </tbody></table></div>
</div>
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
