<x-app-layout>
    @include('pages.ticket.partial.style')
    <x-spp-list-styles />
    <x-spp-list-scripts />
    <x-it-modal-skin />
    <x-spp-form-styles />

    @php
        $cards = [
            ['', 'All', '🗂️', 'all', 'all'],
            ['CREATED', 'Created', '🆕', 'blue', 'created'],
            ['PROGRESS', 'On Progress', '⚙️', 'sky', 'progress'],
            ['IN_APPROVAL', 'In Approval', '👍', 'purple', 'in_approval'],
            ['REVISION', 'Need Revision', '✏️', 'orange', 'revision'],
            ['APPROVED', 'Approved', '✅', 'green', 'approved'],
            ['REJECTED', 'Rejected', '⛔', 'red', 'rejected'],
            ['CANCEL', 'Cancelled', '❌', 'all', 'cancel'],
        ];
        $statusCards = array_map(fn ($c) => [
            ['data-status' => $c[0]], $c[1], $c[2], $c[3],
            new \Illuminate\Support\HtmlString('<span data-count="' . e($c[4]) . '">0</span>'),
            false, null, 'tir-status-filter',
        ], $cards);
        $lbl = 'mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
        $finp = 'h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100';
        $inp = 'h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-800 dark:border-white/10 dark:bg-[#0b1220] dark:text-gray-100';
        $area = 'w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 dark:border-white/10 dark:bg-[#0b1220] dark:text-gray-100';
        $fl = 'mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200';
        $cardCls = 'itm-card overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]';
        $cardHd = 'border-b border-slate-200 px-5 py-2 dark:border-white/10';
        $cardTt = 'text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200';
    @endphp

    <div class="max-w-9xl mx-auto w-full p-2">

        <x-status-filter-cards id="tirStatusFilterRow" :custom="$statusCards" />

        {{-- Filter --}}
        <div class="sf-field mt-4 rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                <div><label class="{{ $lbl }}">Department</label>
                    <select id="f_dept" class="{{ $finp }}"><option value="">All Department</option></select></div>
                <div><label class="{{ $lbl }}">Date From</label>
                    <input type="date" id="f_from" class="{{ $finp }}"></div>
                <div><label class="{{ $lbl }}">Date To</label>
                    <input type="date" id="f_to" class="{{ $finp }}"></div>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-3 dark:border-white/[0.06]">
                <button type="button" id="f_reset" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">Reset</button>
                <button type="button" id="f_apply" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-500">Apply Filter</button>
            </div>
        </div>

        {{-- Table --}}
        <div class="dt-pretty mt-4 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-list-page-header title="Incident Report Log" subtitle="Report incidents and follow their progress">
                @if (!empty($canSetup))
                    <a href="{{ route('incident-report.setup') }}" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-indigo-300 bg-indigo-50 px-4 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200">
                        <i class="fa-solid fa-gear text-xs"></i> Setup
                    </a>
                @endif
                <button type="button" id="btnCreate" class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    <span class="mr-2 text-base">+</span> Create Incident Report
                </button>
            </x-list-page-header>

            <div class="relative overflow-x-auto">
                <table id="tirTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="px-4 py-3 text-left font-medium">TIR No</th>
                            <th class="px-4 py-3 text-left font-medium">Incident Date</th>
                            <th class="px-4 py-3 text-left font-medium">Type</th>
                            <th class="px-4 py-3 text-left font-medium">Jenis Kejadian</th>
                            <th class="px-4 py-3 text-left font-medium">Place</th>
                            <th class="px-4 py-3 text-left font-medium">Korban</th>
                            <th class="px-4 py-3 text-left font-medium">Site</th>
                            <th class="px-4 py-3 text-left font-medium">Created By</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-center font-medium">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('pages.incident-report.partial.form-modal')
    @include('pages.incident-report.partial.detail-modal')
    @include('pages.incident-report.partial.action-modal')
    @include('pages.incident-report.partial.style')

    <script>
        window.tirConfig = {
            csrf: @json(csrf_token()),
            openEid: @json($openEid ?? null),
            openMode: @json($openMode ?? 'list'),
            routes: {
                json: "{{ route('incident-report.json') }}",
                counts: "{{ route('incident-report.counts') }}",
                options: "{{ route('incident-report.form-options') }}",
                store: "{{ route('incident-report.store') }}",
                base: "{{ url('/incident-report') }}",
                removeAttachment: "{{ url('/remove-attachment') }}",
            },
        };
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    @php($tirVer = fn (string $rel) => file_exists(public_path($rel)) ? filemtime(public_path($rel)) : time())
    @foreach (['core', 'rich', 'pickers', 'datatable', 'form', 'detail', 'action', 'init'] as $tirJs)
        <script src="{{ asset('assets/js/incident-report/'.$tirJs.'.js') }}?v={{ $tirVer('assets/js/incident-report/'.$tirJs.'.js') }}"></script>
    @endforeach
</x-app-layout>
