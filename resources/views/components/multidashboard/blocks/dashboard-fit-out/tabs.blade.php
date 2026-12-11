{{-- Work tabs of the Fit Out Dashboard: the approval panel (Waiting Approval / Approval History) plus Reminder Report, added to the
     same tab bar by dashfitout.js; Waiting Evaluation Vendor and My Activity are added by index.blade.php. --}}
@include('components.panel.approval')

@php
    $foInput = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white';
    $foHeads = ['Unit', 'Tenant', 'PIC Fit Out', 'Status', 'Last Report', 'Progress', 'Project End'];
@endphp

<style>
    [data-fo-hide], .fo-sec[hidden] { display: none !important; }
    .fo-pill { display: inline-flex; align-items: center; border-radius: 9999px; padding: .125rem .625rem; font-size: 0.6875rem; font-weight: 600; white-space: nowrap; }
    .fo-late { color: #b45309; background: rgba(245, 158, 11, .12); }
    .fo-bad { color: #b91c1c; background: rgba(239, 68, 68, .12); }
    .fo-ok { color: #475569; background: rgba(100, 116, 139, .12); }
    .dark .fo-late { color: #fbbf24; background: rgba(245, 158, 11, .15); }
    .dark .fo-bad { color: #fca5a5; background: rgba(239, 68, 68, .15); }
    .dark .fo-ok { color: #cbd5e1; background: rgba(148, 163, 184, .15); }
</style>

<div id="fo-reminder" class="fo-sec" data-fo-key="reminder" data-url="{{ route('fitout-dashboard.reminder-json', [], false) }}" data-label="⏰ Reminder Report" hidden>
    <div class="border-b border-slate-200 p-4 dark:border-slate-700">
        <div class="grid gap-3 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <select data-fo="type" class="{{ $foInput }}">
                    <option value="">No report for 2+ days</option>
                    <option value="5">No report for 5+ days</option>
                    <option value="NEVER">Never reported</option>
                    <option value="ALL">All units in Fit Out</option>
                </select>
            </div>
            <div class="lg:col-span-5">
                <input data-fo="search" type="text" placeholder="Search unit, tenant, PIC, mall..." class="{{ $foInput }}">
            </div>
            <div class="lg:col-span-4">
                <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <span class="hidden shrink-0 sm:inline">Show</span>
                    <select data-fo="size" class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                        <option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                    </select>
                    <span class="hidden shrink-0 sm:inline">Entries</span>
                </div>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto p-4">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:text-slate-400">
                <tr>@foreach ($foHeads as $head)<th class="px-3 py-2 font-semibold">{{ $head }}</th>@endforeach</tr>
            </thead>
            <tbody data-fo="rows"></tbody>
        </table>
        <div data-fo="empty" class="hidden py-10 text-center text-sm text-slate-400 dark:text-slate-500">No unit is waiting for a Daily Report</div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
        <span data-fo="info">Showing 0 to 0 of 0 entries</span>
        <div class="flex gap-2">
            <button type="button" data-fo="prev" class="rounded border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600">Previous</button>
            <button type="button" data-fo="next" class="rounded border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600">Next</button>
        </div>
    </div>
</div>

<script>window.foSummaryUrl = '{{ route('fitout-dashboard.summary-json', [], false) }}';</script>
<script src="{{ asset('assets/js/multidashboard/dashfitout.js') }}?v={{ file_exists(public_path('assets/js/multidashboard/dashfitout.js')) ? filemtime(public_path('assets/js/multidashboard/dashfitout.js')) : time() }}"></script>
