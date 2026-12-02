{{-- Work tabs of Dashboard Tenant Relation: the approval panel (Waiting Approval / Approval History) plus Complaint Log,
     Upcoming Event and Request On Progress, added to the same tab bar by dashtenantrelation.js; the My Activity tab is added by
     index.blade.php. Placed by Dashboard Setup (block "tabs"); dashboard-top includes it with the variables the panel reads. --}}
@php
    // the Tenant Support approvals (SIK / SIMKB / SIA) are not in the portal's numbering table, so add them to the doctype filter
    $doctypes = collect($doctypes ?? [])->concat(collect([
        'SIK' => 'Surat Ijin Kerja', 'SIMKB' => 'Surat Ijin Masuk Keluar Barang', 'SIA' => 'Surat Izin Acara',
    ])->map(fn ($descr, $type) => (object) ['doctype' => $type, 'doctype_descr' => $descr])->values())->unique('doctype')->values();
@endphp
@include('components.panel.approval')

@php
    $trTabs = [
        'complaint' => [
            'label'  => '🛠️ Complaint Log',
            'url'    => route('tr-dashboard.complaint-json', [], false),
            'types'  => ['' => 'All Open', 'C' => 'Submitted', 'P' => 'On Progress'],
            'search' => 'Search complaint, tenant, unit, category...',
            'empty'  => 'No complaint is open',
            'heads'  => ['Complaint', 'Date', 'Tenant', 'Category', 'Description', 'Status', 'Last Activity'],
        ],
        'event' => [
            'label'  => '📅 Upcoming Event',
            'url'    => route('tr-dashboard.event-json', [], false),
            'types'  => ['' => 'All Upcoming', '7' => 'Next 7 Days', '30' => 'Next 30 Days'],
            'search' => 'Search event, location, tenant...',
            'empty'  => 'No upcoming event',
            'heads'  => ['Date', 'Event', 'Type', 'Location', 'Tenant', 'Created By'],
        ],
        'request' => [
            'label'  => '📝 Request On Progress',
            'url'    => route('tr-dashboard.request-json', [], false),
            'types'  => ['' => 'All Request', 'SIK' => 'SIK', 'SIMKB' => 'SIMKB', 'SIA' => 'SIA'],
            'search' => 'Search request no, tenant, requester...',
            'empty'  => 'No request is on progress',
            'heads'  => ['Request', 'Date', 'Tenant', 'Requester', 'Description', 'Period', 'Waiting On'],
        ],
    ];
    $trInput = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white';
@endphp

<style>
    /* plain CSS on purpose: these must win over the display the other tabs' scripts put on the card's children */
    [data-tr-hide], .tr-sec[hidden] { display: none !important; }
    /* used by dashtenantrelation.js: it lives in /public, so Tailwind never scans it */
    .tr-clamp { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; min-width: 14rem; max-width: 28rem; }
    .tr-dot { display: inline-block; width: .625rem; height: .625rem; margin-right: .375rem; border-radius: 9999px; }
    .tr-pill { display: inline-flex; align-items: center; border-radius: 9999px; padding: .125rem .625rem; font-size: 0.6875rem; font-weight: 600; white-space: nowrap; }
    .tr-late { color: #b45309; background: rgba(245, 158, 11, .12); }
    .tr-ok { color: #475569; background: rgba(100, 116, 139, .12); }
    .tr-blue { color: var(--color-sky-800, #1d4ed8); background: color-mix(in srgb, var(--color-sky-600, #3b82f6) 12%, transparent); }
    .tr-green { color: #15803d; background: rgba(34, 197, 94, .12); }
    .dark .tr-late { color: #fbbf24; background: rgba(245, 158, 11, .15); }
    .dark .tr-ok { color: #cbd5e1; background: rgba(148, 163, 184, .15); }
    .dark .tr-blue { color: var(--color-sky-300, #93c5fd); background: color-mix(in srgb, var(--color-sky-600, #3b82f6) 18%, transparent); }
    .dark .tr-green { color: #86efac; background: rgba(34, 197, 94, .15); }
</style>

@foreach ($trTabs as $key => $tab)
    <div id="tr-{{ $key }}" class="tr-sec" data-tr-key="{{ $key }}" data-url="{{ $tab['url'] }}" data-label="{{ $tab['label'] }}" hidden>

        <div class="border-b border-slate-200 p-4 dark:border-slate-700">
            <div class="grid gap-3 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <select data-tr="type" class="{{ $trInput }}">
                        @foreach ($tab['types'] as $val => $name)
                            <option value="{{ $val }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-5">
                    <input data-tr="search" type="text" placeholder="{{ $tab['search'] }}" class="{{ $trInput }}">
                </div>
                <div class="lg:col-span-4">
                    <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <span class="hidden shrink-0 sm:inline">Show</span>
                        <select data-tr="size" class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="hidden shrink-0 sm:inline">Entries</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto p-4">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:text-slate-400">
                    <tr>
                        @foreach ($tab['heads'] as $head)
                            <th class="px-3 py-2 font-semibold">{{ $head }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody data-tr="rows"></tbody>
            </table>
            <div data-tr="empty" class="hidden py-10 text-center text-sm text-slate-400 dark:text-slate-500">{{ $tab['empty'] }}</div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
            <span data-tr="info">Showing 0 to 0 of 0 entries</span>
            <div class="flex gap-2">
                <button type="button" data-tr="prev" class="rounded border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600">Previous</button>
                <button type="button" data-tr="next" class="rounded border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600">Next</button>
            </div>
        </div>
    </div>
@endforeach

<script>window.trSummaryUrl = '{{ route('tr-dashboard.summary-json', [], false) }}';</script>
<script src="{{ asset('assets/js/multidashboard/dashtenantrelation.js') }}?v={{ file_exists(public_path('assets/js/multidashboard/dashtenantrelation.js')) ? filemtime(public_path('assets/js/multidashboard/dashtenantrelation.js')) : time() }}"></script>
