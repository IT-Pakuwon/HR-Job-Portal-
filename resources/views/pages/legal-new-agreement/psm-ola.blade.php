<x-app-layout>
    <x-spp-list-styles />
    @include('pages.legal-agreement.partial.style')

    <div class="max-w-9xl mx-auto w-full overflow-x-hidden p-2">

        {{-- Tabs — same card style as Agreement FU. Job is the landing tab; the
             agreement-status tabs get added here as New Agreement is built out. --}}
        <div class="grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 {{ $kind['follow_up_types'] ? 'xl:grid-cols-7' : 'xl:grid-cols-6' }}">

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="jobs">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-purple-700 bg-purple-200/20 p-3 text-purple-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-purple-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            🗂️
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Jobs</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="jobs_pending">
                            {{ $counts['jobs_pending'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="draft">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-pink-700 bg-pink-200/20 p-3 text-pink-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-pink-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            📝
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Uncompleted</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="draft">
                            {{ $counts['draft'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="active">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-yellow-700 bg-yellow-200/20 p-3 text-yellow-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-yellow-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            ✅
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Process</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="active">
                            {{ $counts['active'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="routing">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-cyan-700 bg-cyan-200/20 p-3 text-cyan-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-cyan-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            🔀
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Routing</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="routing">
                            {{ $counts['routing'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="completed">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-green-700 bg-green-200/20 p-3 text-green-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-green-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            🏁
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Completed</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="completed">
                            {{ $counts['completed'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>

            {{-- Follow Up: PSM / OLAs and Addendums that moved on to Agreement FU (not Others). --}}
            @if ($kind['follow_up_types'])
            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="followup">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-indigo-700 bg-indigo-200/20 p-3 text-indigo-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-indigo-200/30 hover:shadow-lg">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            🔁
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Follow Up</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="follow_up">
                            {{ $counts['follow_up'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>
            @endif

            <button type="button" class="w-full text-left">
                <a href="#" class="new-agr-tab group block h-full" data-tab="cancelled">
                    <div class="agreement-status-card flex h-full items-center gap-3 rounded-lg border border-red-700 bg-red-200/20 p-3 text-red-600 transition-all duration-300 ease-in-out hover:-translate-y-1 hover:bg-red-100 hover:shadow-md active:scale-95">
                        <div class="flex h-6 w-6 shrink-0 items-center justify-center text-sm">
                            🚫
                        </div>
                        <div class="flex min-w-0 flex-grow flex-col leading-tight">
                            <p class="whitespace-normal break-words text-sm font-medium">Cancelled</p>
                        </div>
                        <p class="shrink-0 text-base font-bold" data-count="cancelled">
                            {{ $counts['cancelled'] ?? 0 }}
                        </p>
                    </div>
                </a>
            </button>
        </div>

        {{-- Jobs tab: IFCA contracts with no Contract No yet. Addendum can also start from a PSM / OLA. --}}
        <div data-tab-panel="jobs">
            @if ($kind['from_psm'])
                <div class="mt-4 flex w-full gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                    <button type="button" class="adn-source-tab inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all duration-200" data-source="ifca">
                        <i class="fa-solid fa-database text-[0.75rem]"></i> IFCA Jobs
                        <span class="rounded-full bg-slate-500/20 px-2 py-0.5 text-[0.6875rem]" data-count="ifca_jobs">{{ $counts['ifca_jobs'] ?? 0 }}</span>
                    </button>
                    <button type="button" class="adn-source-tab inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all duration-200" data-source="psmola">
                        <i class="fa-solid fa-file-signature text-[0.75rem]"></i> From PSM / OLA
                        <span class="rounded-full bg-slate-500/20 px-2 py-0.5 text-[0.6875rem]" data-count="psm_ola">{{ $counts['psm_ola'] ?? 0 }}</span>
                    </button>
                </div>

                <div data-source-panel="ifca">
                    @include('pages.legal-agreement.partial.section-jobs')
                </div>

                <div data-source-panel="psmola" class="hidden">
                    <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                        <x-list-page-header title="From PSM / OLA" subtitle="Start from an existing PSM / OLA" />
                        <div class="overflow-x-auto">
                        <table id="psmOlaSourceTable" class="w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left" style="width:60px;">Action</th>
                                    <th class="px-4 py-3 text-left">Agreement No</th>
                                    <th class="px-4 py-3 text-left">Date</th>
                                    <th class="px-4 py-3 text-left">Company</th>
                                    <th class="px-4 py-3 text-left">Tenant Company Name</th>
                                    <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                                    <th class="px-4 py-3 text-left">Tenant Name</th>
                                    <th class="px-4 py-3 text-left">Created By</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    </div>
                </div>
            @else
                @include('pages.legal-agreement.partial.section-jobs')
            @endif
        </div>

        {{-- Draft tab: saved from Review with "Save as Draft". Edit, then Process to make it Active. --}}
        <div data-tab-panel="draft" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'draft', 'title' => 'Uncompleted ' . $kind['label'], 'subtitle' => 'Saved, not processed yet. Edit, then Process', 'noExport' => true])
                <div class="overflow-x-auto">
                <table id="draftTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>

        {{-- Active tab: saved PSM/OLA Pembuatan agreements at step ACTIVE --}}
        <div data-tab-panel="active" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'active', 'title' => 'Process ' . $kind['label'], 'subtitle' => 'Agreements in progress'])
                <div class="overflow-x-auto">
                <table id="activeTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>

        {{-- Routing tab: agreements in Process whose routing has started, with where it is now. --}}
        <div data-tab-panel="routing" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'routing', 'title' => 'Routing ' . $kind['label'], 'subtitle' => 'Agreements being routed'])
                <div class="overflow-x-auto">
                <table id="routingTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Routing In</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>

        {{-- Completed tab: PSM/OLA Pembuatan agreements completed by their creator (read-only) --}}
        <div data-tab-panel="completed" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'completed', 'title' => 'Completed ' . $kind['label'], 'subtitle' => 'Agreements completed by their creator'])
                <div class="overflow-x-auto">
                <table id="completedTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>

        {{-- Follow Up tab: PSM / OLAs and Addendums that moved on to Agreement FU. Read-only here; each opens its Agreement FU page. --}}
        @if ($kind['follow_up_types'])
        <div data-tab-panel="followup" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'followup', 'title' => 'Follow Up', 'subtitle' => 'Agreements that moved on to Agreement FU', 'noExport' => true])
                <div class="overflow-x-auto">
                <table id="followupTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>
        @endif

        {{-- Cancelled tab: cancelled agreements. Read-only; Reopen is in the agreement's Actions. --}}
        <div data-tab-panel="cancelled" class="mt-4 hidden">
            <div class="dt-pretty mt-4 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm dark:border-white/[0.06] dark:bg-white/[0.02]">
                @include('pages.legal-new-agreement.partial.list-filters', ['prefix' => 'cancelled', 'title' => 'Cancelled ' . $kind['label'], 'subtitle' => 'Cancelled agreements'])
                <div class="overflow-x-auto">
                <table id="cancelledTable" class="w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Agreement No</th>
                            <th class="px-4 py-3 text-left">{{ $kind['no_label'] }}</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Company</th>
                            <th class="px-4 py-3 text-left">Tenant Company Name</th>
                            <th class="px-4 py-3 text-left">Floor - Unit LOI</th>
                            <th class="px-4 py-3 text-left">Tenant Name</th>
                            <th class="px-4 py-3 text-left">Created By</th>
                            <th class="px-4 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>
        </div>
    </div>

    {{-- Scroll smoothness for the create modal: the shared .agr-modal blur re-renders the whole page behind it on every
         scroll frame, and the open state's translate/scale keeps the panel on a blurry composited layer. Drop both. --}}
    <style>
        #newAgrModal.agr-modal { backdrop-filter: none; }
        #newAgrModal .modal-panel.opacity-100 { transform: none !important; }
        #newAgrModal .modal-panel { box-shadow: 0 10px 30px rgba(15, 23, 42, .25); }
        /* Layout: header and button row are fixed; ONLY .step-body scrolls (so the scrollbar sits beside the body, not the whole modal).
           panel > #newAgrScroll > #newAgrModalBody > .step-head + form > visible step panel > .step-body + .step-foot */
        #newAgrScroll, #newAgrModalBody, #newAgrModal .step-form, #newAgrModal [data-step-panel]:not(.hidden) { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; }
        #newAgrModal .step-head { flex: none; padding: 1.5rem 1.5rem 0; }
        #newAgrModal .step-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 1rem 1.5rem; }
        #newAgrModal .step-foot { flex: none; margin: 0; padding: 1rem 1.5rem 1.5rem; }
        /* Review step: collapsible sections */
        #newAgrReview details.rv-sec > summary { list-style: none; }
        #newAgrReview details.rv-sec > summary::-webkit-details-marker { display: none; }
        #newAgrReview details.rv-sec[open] > summary .rv-chev { transform: rotate(180deg); }
    </style>

    {{-- Create modal (body is loaded per job over ajax) --}}
    <div id="newAgrModal" class="agr-modal fixed inset-0 z-[9999] hidden items-center justify-center p-4">
        <div class="modal-backdrop absolute inset-0 bg-slate-900/50 opacity-0 transition-opacity duration-200"></div>

        {{-- The panel only clips and animates; the inner #newAgrScroll is the one scroll container (no transform, no
             transition on it), so wheel / scrollbar scrolling stays smooth and never fights the open animation. --}}
        <div class="modal-panel relative w-full max-w-3xl rounded-2xl bg-white opacity-0 translate-y-4 scale-[0.98] shadow-2xl transition duration-200 dark:bg-slate-900"
            style="display:flex;flex-direction:column;max-height:100%;overflow:hidden;">
            <div id="newAgrScroll" style="overflow:hidden;">
                <div id="newAgrModalBody"></div>
            </div>
        </div>
    </div>

    {{-- View modal (read-only detail with right-hand tabs; body loaded per agreement) --}}
    <div id="viewAgrModal" class="agr-modal fixed inset-0 z-[9998] hidden items-center justify-center p-4">
        <div class="modal-backdrop absolute inset-0 bg-slate-900/60 opacity-0 transition-opacity duration-200 dark:bg-black/70"></div>

        <div class="modal-panel relative flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white opacity-0 translate-y-4 scale-[0.98] shadow-2xl transition-all duration-200 dark:bg-slate-900">
            <div id="viewAgrModalBody" class="flex min-h-0 flex-1 flex-col"></div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="{{ asset('assets/js/legal-agreement/contacts.js') }}?v={{ filemtime(public_path('assets/js/legal-agreement/contacts.js')) }}"></script>

        <script>
            // The "+" button on each job. Its click flow is New Agreement's own
            // (not Agreement FU's create modal), so it gets a separate class.
            window.jobsActionClass = 'btn-new-agr-from-job';

            /* ------------------------------------------------------------------
             | Create modal. Each job has its own URL (/create-agreement/{eid});
             | the modal body is an HTML fragment fetched for that job.
             * ---------------------------------------------------------------- */
            // Relative paths (route(..., false)) so pushState/ajax stay same-origin even if APP_URL differs from the host being browsed.
            const IS_ADDENDUM = @json($kind['from_psm']); // Addendum / Others: second Jobs source (a PSM / OLA)
            const KIND_KEY = @json($kind['key']);
            const HAS_DOCS = @json($kind['checklist']);
            const KIND_LABEL = @json($kind['label']);
            const NO_LABEL = @json($kind['no_label']);
            const DATE_LABEL = @json($kind['date_label']);
            const LIST_URL = "{{ route($kind['page'], [], false) }}";
            const CREATE_URL = "{{ route($kind['r']['create_link'], ['eid' => '__EID__'], false) }}".replace('__EID__', '');
            // An addendum started from a PSM / OLA carries ?src=psm in its URL too.
            const urlSrc = () => new URLSearchParams(location.search).get('src');
            const FRAGMENT_URL = "{{ route($kind['r']['create'], ['eid' => '__EID__'], false) }}".replace('__EID__', '');

            // Re-parent to <body> so `fixed inset-0` always means the browser window, whatever transformed /
            // scrolling wrapper the layout puts around the page (otherwise the panel can overflow the screen).
            const $newAgrModal = $('#newAgrModal').appendTo('body');
            const $newAgrBody = $('#newAgrModalBody');

            function showNewAgrModal() {
                $newAgrModal.removeClass('hidden').addClass('flex');
                $('body').addClass('overflow-hidden');

                requestAnimationFrame(() => {
                    $newAgrModal.find('.modal-panel').removeClass('opacity-0 translate-y-4 scale-[0.98]').addClass('opacity-100 translate-y-0 scale-100');
                    $newAgrModal.find('.modal-backdrop').removeClass('opacity-0').addClass('opacity-100');
                });
            }

            function hideNewAgrModal() {
                $newAgrModal.find('.modal-backdrop').removeClass('opacity-100').addClass('opacity-0');
                $newAgrModal.find('.modal-panel').removeClass('opacity-100 translate-y-0 scale-100').addClass('opacity-0 translate-y-4 scale-[0.98]');

                setTimeout(() => {
                    $newAgrModal.removeClass('flex').addClass('hidden');
                    $('body').removeClass('overflow-hidden');
                    $newAgrBody.empty();
                }, 200);
            }

            const VIEW_URL = "{{ route($kind['r']['view'], ['eid' => '__EID__'], false) }}".replace('__EID__', '');
            const EDIT_URL = "{{ route($kind['r']['edit'], ['eid' => '__EID__'], false) }}".replace('__EID__', '');
            // Deep link for the view modal: /legal-new-agreement/{eid}
            const SHOW_URL = "{{ route($kind['r']['show'], ['eid' => '__EID__'], false) }}".replace('__EID__', '');

            // Fetches a modal body. onLoad runs once the HTML is in; a failure
            // closes the modal and says why.
            function loadModalBody(url, onLoad, notFoundText) {
                $newAgrBody.html('<div class="py-16 text-center text-sm text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading...</div>');
                showNewAgrModal();

                $.ajax({ url, headers: { 'Accept': 'text/html' } })
                    .done((html) => { $newAgrBody.html(html); if (onLoad) onLoad(); })
                    .fail((xhr) => {
                        closeNewAgrModal();

                        Swal.fire({
                            icon: 'error', title: 'Error',
                            text: xhr.status === 404 ? notFoundText
                                : (xhr.status === 403 ? 'You do not have access to do this.' : 'Failed to load the form.'),
                        });
                    });
            }

            // The create/edit form always opens on step 1 with its fields locked.
            function initStepForm() { AgrContacts.init($newAgrBody.find('[data-agr-contacts]')); setStep1Editing(false); initPicSelects(); initAgreementDate(); goToStep(1); }

            // The hidden Y-m-d input is what posts; the visible box shows dd-mm-yyyy.
            function initAgreementDate() {
                const el = $newAgrBody.find('#psm_or_addendum_date')[0];

                if (el && window.flatpickr) {
                    flatpickr(el, { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y', allowInput: true, altInputClass: 'agr-input agr-date' });
                }
            }

            // pushUrl=false when the URL is already right (deep link / back button).
            // src='psm': an addendum started from a PSM / OLA instead of an IFCA job.
            function openNewAgrModal(eid, pushUrl = true, src = null) {
                if (pushUrl) history.pushState({ eid }, '', CREATE_URL + eid + (src ? '?src=' + src : ''));

                loadModalBody(FRAGMENT_URL + eid + (src ? '?src=' + src : ''), initStepForm, 'This job is no longer pending or does not exist.');
            }

            /* View modal: its own shell (wider, two-panel). */
            const $viewAgrModal = $('#viewAgrModal');
            const $viewAgrBody = $('#viewAgrModalBody');

            function showViewAgrModal() {
                $viewAgrModal.removeClass('hidden').addClass('flex');
                $('body').addClass('overflow-hidden');

                requestAnimationFrame(() => {
                    $viewAgrModal.find('.modal-panel').removeClass('opacity-0 translate-y-4 scale-[0.98]').addClass('opacity-100 translate-y-0 scale-100');
                    $viewAgrModal.find('.modal-backdrop').removeClass('opacity-0').addClass('opacity-100');
                });
            }

            // keepScroll: the edit modal is about to take over, so don't release body scroll.
            function hideViewAgrModal(keepScroll = false) {
                $viewAgrModal.find('.modal-backdrop').removeClass('opacity-100').addClass('opacity-0');
                $viewAgrModal.find('.modal-panel').removeClass('opacity-100 translate-y-0 scale-100').addClass('opacity-0 translate-y-4 scale-[0.98]');

                setTimeout(() => {
                    $viewAgrModal.removeClass('flex').addClass('hidden');
                    if (!keepScroll) $('body').removeClass('overflow-hidden');
                    $viewAgrBody.empty();
                    viewIsFull = false;
                    applyViewFullscreen();
                }, 200);
            }

            function closeViewAgrModal(skipUrl = false) {
                hideViewAgrModal();

                if (!skipUrl && location.pathname !== LIST_URL) {
                    history.pushState({}, '', LIST_URL);
                }
            }

            function openViewModal(eid, pushUrl = true, tab = null) {
                if (pushUrl) history.pushState({ view: eid }, '', SHOW_URL + eid);

                $viewAgrBody.html('<div class="py-24 text-center text-sm text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading...</div>');
                showViewAgrModal();
                applyViewFullscreen();

                $.ajax({ url: VIEW_URL + eid, headers: { 'Accept': 'text/html' } })
                    .done((html) => {
                        $viewAgrBody.html(html);
                        // Routing dates: type/pick as DD-MM-YYYY, still submit YYYY-MM-DD.
                        $viewAgrBody.find('#viewAgrProcessForm input[type="date"]').each(function () {
                            this.type = 'text';
                            flatpickr(this, { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd-m-Y', allowInput: true });
                        });
                        applyViewFullscreen(); if (tab) showViewTab(tab);
                    })
                    .fail((xhr) => {
                        closeViewAgrModal();

                        Swal.fire({
                            icon: 'error', title: 'Error',
                            text: xhr.status === 404 ? 'Agreement not found.' : (xhr.status === 403 ? 'You do not have access to do this.' : 'Failed to load the agreement.'),
                        });
                    });
            }

            // Full screen is in place (no new page): the expand button makes the modal
            // fill the window, the minimize button puts it back. The state survives the
            // body reloads that follow a save, and resets when the modal closes.
            let viewIsFull = false;

            function applyViewFullscreen() {
                $viewAgrModal.toggleClass('p-4', !viewIsFull).toggleClass('p-0', viewIsFull);
                $viewAgrModal.find('.modal-panel')
                    .toggleClass('max-h-[92vh] max-w-6xl rounded-2xl', !viewIsFull)
                    .toggleClass('h-screen max-h-none max-w-none rounded-none', viewIsFull);

                // The two header buttons swap (hidden alone loses to inline-flex).
                $viewAgrBody.find('.btn-view-fullscreen').toggleClass('hidden', viewIsFull).toggleClass('inline-flex', !viewIsFull);
                $viewAgrBody.find('.btn-view-minimize').toggleClass('hidden', !viewIsFull).toggleClass('inline-flex', viewIsFull);
            }

            $(document).on('click', '.btn-view-fullscreen', function () { viewIsFull = true; applyViewFullscreen(); });

            $(document).on('click', '.btn-toggle-info-panel', function () {
                const collapsed = $viewAgrBody.find('.agr-view-body').toggleClass('info-collapsed').hasClass('info-collapsed');
                const label = collapsed ? 'Show information panel' : 'Hide information panel';

                $(this).attr({ title: label, 'aria-label': label })
                    .toggleClass('bg-blue-50 text-blue-600', collapsed);
            });
            $(document).on('click', '.btn-view-minimize', function () { viewIsFull = false; applyViewFullscreen(); });

            function showViewTab(tab) {
                $viewAgrBody.find('.view-agr-tab').removeClass('active').filter(`[data-tab="${tab}"]`).addClass('active');
                $viewAgrBody.find('[data-view-panel]').addClass('hidden').filter(`[data-view-panel="${tab}"]`).removeClass('hidden');
            }

            $(document).on('click', '.view-agr-tab', function () { showViewTab($(this).data('tab')); });

            $(document).on('click', '#viewAgrActionBtn', function (e) {
                e.stopPropagation();
                $('#viewAgrActionDropdown').toggleClass('hidden');
            });

            $(document).on('click', function () { $('#viewAgrActionDropdown').addClass('hidden'); });

            $(document).on('click', '.btn-close-view-agr', () => closeViewAgrModal());

            /* Timeline tab process sheet (creator only): each row has its own Update,
               which unlocks just that row; Save posts only that row. */
            function setProcRowEditing($tr, editing) {
                // `hidden` alone loses to inline-flex/flex, so swap them together.
                const swap = ($el, show, display = 'inline-flex') => $el.toggleClass('hidden', !show).toggleClass(display, show);

                $tr.find('.proc-static').toggleClass('hidden', editing);
                $tr.find('.proc-edit').each(function () {
                    swap($(this), editing, $(this).is('label') ? 'inline-flex' : 'block');
                });
                swap($tr.find('.btn-proc-edit'), !editing);
                swap($tr.find('.proc-row-actions'), editing);

                // Soft highlight so it's clear which row is being edited.
                $tr.toggleClass('bg-blue-50/60 dark:bg-blue-500/5', editing);

                // One row at a time: lock every other row's Update button while this one is open.
                $('#viewAgrProcessForm .btn-proc-edit').not($tr.find('.btn-proc-edit'))
                    .prop('disabled', editing)
                    .toggleClass('opacity-40 cursor-not-allowed pointer-events-none', editing)
                    .attr('title', editing ? 'Save or cancel the row being edited first' : 'Update');
            }

            $(document).on('click', '.btn-proc-edit', function () {
                if ($('#viewAgrProcessForm [data-proc-row].bg-blue-50\\/60').length) return;
                setProcRowEditing($(this).closest('[data-proc-row]'), true);
            });

            // Cancel = confirm, then reload so the row goes back to what's saved.
            $(document).on('click', '.btn-proc-cancel', function () {
                Swal.fire({
                    icon: 'question', title: 'Discard changes?', text: 'Your edits on this row will be lost.',
                    showCancelButton: true, confirmButtonText: 'Yes, discard', cancelButtonText: 'Keep editing',
                    confirmButtonColor: '#64748b', reverseButtons: true,
                }).then((r) => {
                    if (r.isConfirmed) openViewModal($viewAgrBody.find('.btn-edit-agr').first().data('eid'), false, 'timeline');
                });
            });

            // Enter in a field must not submit the whole form: saving is per row.
            $(document).on('submit', '#viewAgrProcessForm', (e) => e.preventDefault());

            // Posts process[...] data (a saved row, a new "Add Process" row, or a removal), then reloads the view.
            function postProcess(data) {
                const eid = $viewAgrBody.find('.btn-edit-agr').first().data('eid');

                Swal.fire({
                    title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                    url: $('#viewAgrProcessForm').data('url'),
                    method: 'POST',
                    data: data,
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                }).done(function (res) {
                    Object.keys(res.counts || {}).forEach((key) => {
                        $(`[data-count="${key}"]`).text(res.counts[key]);
                    });

                    if (activeTable) activeTable.ajax.reload(null, false);
                    if (routingTable) routingTable.ajax.reload(null, false);

                    Swal.close();
                    openViewModal(eid, false, 'timeline');
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1800 });
                }).fail(function (xhr) {
                    const errors = xhr.responseJSON?.errors || {};
                    const first = Object.values(errors)[0];

                    Swal.fire({
                        icon: 'error', title: 'Error',
                        text: (Array.isArray(first) ? first[0] : null) || xhr.responseJSON?.message || 'Something went wrong',
                    });
                });
            }

            $(document).on('click', '.btn-proc-save', function () {
                const $tr = $(this).closest('[data-proc-row]');

                Swal.fire({
                    icon: 'question', title: 'Save changes?', text: 'This row will be updated.',
                    showCancelButton: true, confirmButtonText: 'Yes, save', cancelButtonText: 'Back',
                    confirmButtonColor: '#16a34a', reverseButtons: true,
                }).then((r) => { if (r.isConfirmed) postProcess($tr.find('input').serialize()); });
            });

            // Add Process: the picked process becomes its own row (same endpoint, a process with no row yet).
            $(document).on('click', '.btn-proc-add', function () {
                const $row = $(this).closest('[data-add-row]');
                const id = $row.find('.add-proc-id').val();

                if (!id) { Swal.fire({ icon: 'warning', title: 'Pick a process first' }); return; }
                if (!$row.find('.add-proc-start').val()) { Swal.fire({ icon: 'warning', title: 'Pick a Start date' }); return; }

                postProcess({
                    [`process[${id}][add]`]: 1,
                    [`process[${id}][date_start]`]: $row.find('.add-proc-start').val(),
                    [`process[${id}][date_end]`]: $row.find('.add-proc-end').val(),
                    [`process[${id}][note]`]: $row.find('.add-proc-note').val(),
                });
            });

            $(document).on('click', '.btn-proc-remove', function () {
                const id = $(this).data('process-id');

                Swal.fire({
                    icon: 'warning', title: 'Remove this process?', text: 'It will be taken off the process list.',
                    showCancelButton: true, confirmButtonText: 'Yes, remove', cancelButtonText: 'Back',
                    confirmButtonColor: '#dc2626', reverseButtons: true,
                }).then((r) => { if (r.isConfirmed) postProcess({ [`process[${id}][remove]`]: 1 }); });
            });

            /* Documents tab (creator only): Update unlocks the rows, Save writes them. */
            function setDocsEditing(editing) {
                const $panel = $viewAgrBody.find('[data-view-panel="completeness"]');

                $panel.find('.doc-static').toggleClass('hidden', editing);
                $panel.find('.doc-edit').toggleClass('hidden', !editing).toggleClass('flex', editing && $panel.find('.doc-edit').is('span'));
                // The button carries inline-flex, which beats `hidden` in the stylesheet, so swap both.
                $('#btnViewDocsUpdate').toggleClass('hidden', editing).toggleClass('inline-flex', !editing);
                $('#btnViewDocsCancel, #btnViewDocsSave').toggleClass('hidden', !editing).toggleClass('inline-flex', editing);
            }

            $(document).on('click', '#btnViewDocsUpdate', () => setDocsEditing(true));

            // Update mode: add free-text documents for this agreement only (posted as new_documents[...]).
            let viewNewDocSeq = 0;

            $(document).on('click', '#btnViewAddDoc', function () {
                const k = `n${Date.now()}${viewNewDocSeq++}`;
                const $row = $(`
                    <div class="view-new-doc flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50/40 px-4 py-3 dark:border-blue-900/50 dark:bg-blue-900/10">
                        <span class="mt-2 flex h-5 w-5 shrink-0 items-center justify-center">
                            <input type="hidden" name="new_documents[${k}][received]" value="0">
                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300" name="new_documents[${k}][received]" value="1">
                        </span>
                        <div class="min-w-0 flex-1 space-y-2">
                            <input type="text" maxlength="255" placeholder="Document name" name="new_documents[${k}][name]" class="new-doc-name agr-input" style="height:36px;">
                            <input type="text" maxlength="2000" placeholder="Notes" name="new_documents[${k}][note]" class="agr-input" style="height:36px;">
                        </div>
                        <button type="button" class="btn-remove-view-doc mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate-400 hover:bg-red-50 hover:text-red-500" title="Remove"><i class="fa-solid fa-trash-can"></i></button>
                    </div>`).appendTo('#viewNewDocs');

                $row.find('.new-doc-name').trigger('focus');
            });

            $(document).on('click', '.btn-remove-view-doc', function () { $(this).closest('.view-new-doc').remove(); });
            $(document).on('input', '.new-doc-name', function () { $(this).removeClass('agr-input-error'); });

            // Cancel = reload so the ticks go back to what's saved.
            $(document).on('click', '#btnViewDocsCancel', function () {
                Swal.fire({
                    icon: 'question', title: 'Discard changes?', text: 'Your document ticks will go back to what was saved.',
                    showCancelButton: true, confirmButtonText: 'Yes, discard', cancelButtonText: 'Keep editing',
                    confirmButtonColor: '#64748b', reverseButtons: true,
                }).then((r) => {
                    if (!r.isConfirmed) return;
                    openViewModal($viewAgrBody.find('.btn-edit-agr').first().data('eid'), false, 'completeness');
                    Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'Changes discarded', showConfirmButton: false, timer: 1500 });
                });
            });

            $(document).on('submit', '#viewAgrDocsForm', function (e) {
                e.preventDefault();

                const $form = $(this);
                const eid = $viewAgrBody.find('.btn-edit-agr').first().data('eid');

                // Every added document needs a name.
                let namesOk = true;

                $form.find('.new-doc-name').each(function () {
                    const empty = !String(this.value || '').trim();

                    $(this).toggleClass('agr-input-error', empty);

                    if (empty) namesOk = false;
                });

                if (!namesOk) {
                    Swal.fire({ icon: 'error', title: 'Document name required', text: 'Give every added document a name, or remove the row.' });
                    return;
                }

                Swal.fire({
                    icon: 'question', title: 'Save changes?', text: 'Document completeness will be updated.',
                    showCancelButton: true, confirmButtonText: 'Yes, save', cancelButtonText: 'Back',
                    confirmButtonColor: '#16a34a', reverseButtons: true,
                }).then((r) => {
                    if (!r.isConfirmed) return;

                    Swal.fire({
                        title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                        didOpen: () => Swal.showLoading(),
                    });

                    $.ajax({
                        url: $form.data('url'),
                        method: 'POST',
                        data: $form.serialize(),
                        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                    }).done(function (res) {
                        Swal.close();
                        // Reload so counts, progress bar and timeline reflect the save.
                        openViewModal(eid, false, 'completeness');
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1800 });
                    }).fail(function (xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong' });
                    });
                });
            });

            $(document).on('submit', '#viewAgrUploadForm', function (e) {
                e.preventDefault();

                const $form = $(this);
                const eid = $viewAgrBody.find('.btn-edit-agr').first().data('eid');

                if (!$form.find('input[type="file"]')[0].files.length) {
                    Swal.fire({ icon: 'info', title: 'No file', text: 'Choose at least one file to upload.' });
                    return;
                }

                Swal.fire({
                    title: 'Uploading...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                    url: $form.data('url'),
                    method: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                }).done(function (res) {
                    Swal.close();
                    // Reload the body so the list and timeline pick up the upload.
                    openViewModal(eid, false, 'attachments');
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1800 });
                }).fail(function (xhr) {
                    const errors = xhr.responseJSON?.errors || {};
                    const first = Object.values(errors)[0];

                    Swal.fire({
                        icon: 'error', title: 'Error',
                        text: (Array.isArray(first) ? first[0] : null) || xhr.responseJSON?.message || 'Upload failed',
                    });
                });
            });

            // Cancel / Reopen / delete attachment: POST, then refresh badges, lists and the open modal.
            function postAgreementAction(url, data, onDone) {
                Swal.fire({
                    title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                    url,
                    method: 'POST',
                    data,
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                }).done(function (res) {
                    Object.keys(res.counts || {}).forEach((key) => {
                        $(`[data-count="${key}"]`).text(res.counts[key]);
                    });

                    if (window.jobsTable) window.jobsTable.ajax.reload(null, false);
                    if (typeof activeTable !== 'undefined' && activeTable) activeTable.ajax.reload(null, false);
                    if (typeof routingTable !== 'undefined' && routingTable) routingTable.ajax.reload(null, false);
                    if (typeof draftTable !== 'undefined' && draftTable) draftTable.ajax.reload(null, false);
                    if (typeof completedTable !== 'undefined' && completedTable) completedTable.ajax.reload(null, false);
                    if (typeof cancelledTable !== 'undefined' && cancelledTable) cancelledTable.ajax.reload(null, false);

                    Swal.close();
                    onDone(res);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1800 });
                }).fail(function (xhr) {
                    const errors = xhr.responseJSON?.errors || {};
                    const first = Object.values(errors)[0];

                    Swal.fire({
                        icon: 'error', title: 'Error',
                        text: (Array.isArray(first) ? first[0] : null) || xhr.responseJSON?.message || 'Something went wrong',
                    });
                });
            }

            $(document).on('click', '.btn-cancel-agr', function () {
                const url = $(this).data('url');

                Swal.fire({
                    icon: 'warning',
                    title: 'Cancel this agreement?',
                    text: 'It leaves every list. Please give a reason.',
                    input: 'textarea',
                    inputPlaceholder: 'Reason',
                    inputAttributes: { maxlength: 500 },
                    showCancelButton: true,
                    confirmButtonText: 'Cancel agreement',
                    cancelButtonText: 'Keep it',
                    confirmButtonColor: '#e11d48',
                    reverseButtons: true,
                    inputValidator: (v) => (String(v || '').trim() ? null : 'A reason is required'),
                }).then((r) => {
                    if (r.isConfirmed) postAgreementAction(url, { reason: r.value }, () => closeViewAgrModal());
                });
            });

            // Revoke: back to Uncompleted with a required note; the process sheet and routing start over.
            $(document).on('click', '.btn-revoke-agr', function () {
                const url = $(this).data('url');
                const eid = $viewAgrBody.find('.btn-view-fullscreen').first().data('eid');

                Swal.fire({
                    icon: 'warning',
                    title: 'Revoke this agreement?',
                    text: 'It goes back to Uncompleted. Process and routing steps are cleared, leaving only Pengumpulan Dokumen.',
                    input: 'textarea',
                    inputPlaceholder: 'Note',
                    inputAttributes: { maxlength: 500 },
                    showCancelButton: true,
                    confirmButtonText: 'Revoke',
                    cancelButtonText: 'Back',
                    confirmButtonColor: '#d97706',
                    reverseButtons: true,
                    inputValidator: (v) => (String(v || '').trim() ? null : 'A note is required'),
                }).then((r) => {
                    if (r.isConfirmed) postAgreementAction(url, { reason: r.value }, () => openViewModal(eid, false, 'timeline'));
                });
            });

            $(document).on('click', '.btn-reopen-agr', function () {
                const url = $(this).data('url');
                const eid = $viewAgrBody.find('.btn-view-fullscreen').first().data('eid');

                Swal.fire({
                    icon: 'question', title: 'Reopen this agreement?', text: 'It goes back to the Process list, or Routing if it was routed.',
                    showCancelButton: true, confirmButtonText: 'Reopen', cancelButtonText: 'Back', reverseButtons: true,
                }).then((r) => {
                    if (r.isConfirmed) postAgreementAction(url, {}, () => openViewModal(eid, false));
                });
            });

            $(document).on('click', '.btn-del-attachment', function () {
                const $btn = $(this);
                const eid = $viewAgrBody.find('.btn-edit-agr').first().data('eid');

                Swal.fire({
                    icon: 'warning', title: 'Delete attachment?', text: $btn.data('name'),
                    showCancelButton: true, confirmButtonText: 'Delete', cancelButtonText: 'Keep', confirmButtonColor: '#e11d48', reverseButtons: true,
                }).then((r) => {
                    if (r.isConfirmed) postAgreementAction($btn.data('url'), { attachment_id: $btn.data('id') }, () => openViewModal(eid, false, 'attachments'));
                });
            });

            // Draft -> Active. Asks first; the draft then moves from the Draft tab to the Active tab.
            $(document).on('click', '.btn-process-draft', function () {
                const url = $(this).data('url');

                Swal.fire({
                    icon: 'question',
                    title: 'Process this agreement?',
                    text: 'It will be set to Process and the creator and PIC Legal will be notified.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Process',
                    confirmButtonColor: '#16a34a',
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                        didOpen: () => Swal.showLoading(),
                    });

                    $.ajax({
                        url,
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                    }).done(function (res) {
                        closeViewAgrModal();

                        Object.keys(res.counts || {}).forEach((key) => {
                            $(`[data-count="${key}"]`).text(res.counts[key]);
                        });

                        if (draftTable) draftTable.ajax.reload(null, false);
                        if (activeTable) activeTable.ajax.reload(null, false);

                        Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1800, showConfirmButton: false });
                    }).fail(function (xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong' });
                    });
                });
            });

            // Creator-only: complete the agreement (status C). Asks first, and
            // says so if required documents are still missing.
            $(document).on('click', '.btn-complete-agr', function () {
                const url = $(this).data('url');
                const missing = Number($(this).data('missing')) || 0;

                Swal.fire({
                    icon: 'question',
                    title: 'Complete this agreement?',
                    text: missing
                        ? `${missing} required document(s) are still not received. It will be marked completed.`
                        : 'It will be marked completed.',
                    showCancelButton: true,
                    confirmButtonText: 'Complete',
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                        didOpen: () => Swal.showLoading(),
                    });

                    $.ajax({
                        url,
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                    }).done(function (res) {
                        closeViewAgrModal();

                        Object.keys(res.counts || {}).forEach((key) => {
                            $(`[data-count="${key}"]`).text(res.counts[key]);
                        });

                        if (activeTable) activeTable.ajax.reload(null, false);
                        if (routingTable) routingTable.ajax.reload(null, false);
                        if (completedTable) completedTable.ajax.reload(null, false);

                        Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1800, showConfirmButton: false });
                    }).fail(function (xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Something went wrong' });
                    });
                });
            });

                        // Edit is the create modal reused, prefilled from the saved agreement.
            // Opened from the view modal's Actions menu or the table's Edit button.
            function openEditModal(eid) {
                if ($viewAgrModal.hasClass('flex')) hideViewAgrModal(true);

                loadModalBody(EDIT_URL + eid, initStepForm, 'Agreement not found.');
            }

            // Closing returns the URL to the list; skipUrl is for popstate.
            function closeNewAgrModal(skipUrl = false) {
                hideNewAgrModal();

                if (!skipUrl && location.pathname !== LIST_URL) {
                    history.pushState({}, '', LIST_URL);
                }
            }

            $(document).on('click', '.btn-new-agr-from-job', function () {
                openNewAgrModal($(this).data('eid'), true, $(this).data('src') || null);
            });

            $(document).on('click', '.btn-view-agr', function (e) {
                e.preventDefault();
                openViewModal($(this).data('eid'));
            });

            $(document).on('click', '.btn-edit-agr', function () {
                openEditModal($(this).data('eid'));
            });

            $(document).on('click', '.btn-close-new-agr', () => closeNewAgrModal());

            // Deliberately no backdrop-click / Esc close: the modal only closes
            // from its X or Close button so a half-filled form isn't lost.

            window.addEventListener('popstate', function () {
                const m = location.pathname.match(/\/create-agreement\/([^/]+)$/);
                const v = IS_ADDENDUM
                    ? location.pathname.match(new RegExp('/legal-new-agreement/' + KIND_KEY + '/([A-Za-z0-9]+)$'))
                    : location.pathname.match(/\/legal-new-agreement\/([A-Za-z0-9]+)$/);

                if (m) {
                    openNewAgrModal(m[1], false, urlSrc());
                } else if (v && (IS_ADDENDUM || !['psm-ola', 'addendum', 'others'].includes(v[1]))) {
                    openViewModal(v[1], false);
                } else {
                    if ($newAgrModal.hasClass('flex')) hideNewAgrModal();
                    if ($viewAgrModal.hasClass('flex')) hideViewAgrModal();
                }
            });

            /* Step 3: PIC pickers. Options come from the PIC search (users holding the
               select's role; leasing is also scoped to the agreement's company). */
            function initPicSelects() {
                $newAgrBody.find('.agr-pic-select').each(function () {
                    const $el = $(this);

                    $el.select2({
                        width: '100%',
                        placeholder: $el.data('placeholder') || 'Select user(s)...',
                        ajax: {
                            url: $el.data('url'),
                            dataType: 'json',
                            delay: 250,
                            data: (params) => ({
                                search: params.term || '',
                                role_id: $el.data('role'),
                                cpny_id: $el.data('cpny') || undefined,
                            }),
                            processResults: (res) => ({ results: res.results || [] }),
                        },
                    });
                });
            }

            function validateStep3() {
                let ok = true;

                const mark = ($field, empty) => {
                    // select2 draws its own box, so the error class goes on that.
                    ($field.is('select') ? $field.next('.select2-container').find('.select2-selection') : $field)
                        .toggleClass('agr-input-error', empty);

                    if (empty) ok = false;
                };

                mark($newAgrBody.find('#no_psm_or_addendum'), !String($newAgrBody.find('#no_psm_or_addendum').val() || '').trim());
                // flatpickr's altInput is the visible box that follows the real (hidden) input.
                mark($newAgrBody.find('#psm_or_addendum_date').next('input'), !String($newAgrBody.find('#psm_or_addendum_date').val() || '').trim());
                mark($newAgrBody.find('#pic_legal'), !($newAgrBody.find('#pic_legal').val() || []).length);
                mark($newAgrBody.find('#pic_leasing'), !($newAgrBody.find('#pic_leasing').val() || []).length);

                if (!ok) {
                    Swal.fire({ icon: 'error', title: 'Error', text: `${NO_LABEL}, ${DATE_LABEL}, PIC Legal and PIC Leasing are required.` });
                }

                return ok;
            }

                        /* Steps + save (delegated: the form is loaded after page load) */
            function goToStep(step) {
                $newAgrBody.find('[data-step-panel]').addClass('hidden');
                $newAgrBody.find(`[data-step-panel="${step}"]`).removeClass('hidden');

                $newAgrBody.find('.step-pill').each(function () {
                    const active = Number($(this).data('step')) <= step;

                    $(this).find('.step-num')
                        .toggleClass('bg-blue-600 text-white', active)
                        .toggleClass('bg-slate-200 text-slate-600', !active);
                });

                $newAgrBody.find('.step-body').scrollTop(0);
            }

            function validateStep1() {
                let ok = true;

                ['#business_id', '#business_name'].forEach((sel) => {
                    const $el = $newAgrBody.find(sel);
                    const empty = !String($el.val() || '').trim();

                    $el.toggleClass('agr-input-error', empty);

                    if (empty) ok = false;
                });

                const contactError = AgrContacts.validate($newAgrBody.find('[data-agr-contacts]'));

                if (!ok) {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Tenant Company Name is required.' });
                } else if (contactError) {
                    Swal.fire({ icon: 'error', title: 'Tenant contacts', text: contactError });
                }

                return ok && !contactError;
            }

            // Read-only summary of the form for the Review step. Values are read
            // from the live form (so edits made on steps 1-2 are what's shown) and
            // HTML-escaped via text().
            function buildReview() {
                const $f = $('#psmOlaForm');
                const esc = (s) => $('<div>').text(s ?? '').html();
                const val = (name) => String($f.find(`[name="${name}"]`).val() ?? '').trim();
                const dash = (s) => esc(s) || '<span class="text-slate-400">-</span>';

                const company = $f.find('[data-fixed]').val();
                const tenantName = val('trade_name');
                const propText = $f.find('[name="property_cd"] option:selected').text().replace(/^-$/, '');
                const floorUnit = [val('floor_id'), val('unit_id')].filter(Boolean).join(' - ');
                const agrNo = val('no_psm_or_addendum');
                const agrDate = $f.find('#psm_or_addendum_date').next('input').val() || val('psm_or_addendum_date');
                const picText = (sel) => $f.find(`${sel} option:selected`).map(function () { return this.text; }).get().join('\n');

                // One label / value cell. Empty values read as a muted dash.
                const row = (label, value, wide = false) => `
                    <div class="min-w-0 ${wide ? 'sm:col-span-2' : ''}">
                        <dt class="text-[0.6875rem] font-medium uppercase tracking-wide text-slate-400">${esc(label)}</dt>
                        <dd class="mt-0.5 whitespace-pre-line break-words text-sm font-medium text-slate-800 dark:text-slate-100">${dash(value)}</dd>
                    </div>`;

                // A collapsible card (native <details>, open by default) with a per-card "Edit" link back to its step.
                const card = (icon, title, step, body, badge = '') => `
                    <details class="rv-sec rounded-xl border border-slate-200 bg-white dark:border-white/[0.06] dark:bg-white/[0.02]" open>
                        <summary class="flex cursor-pointer select-none items-center gap-3 px-4 py-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400"><i class="fa-solid ${icon} text-sm"></i></span>
                            <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">${title}</span>
                            ${badge}
                            <span class="ml-auto flex items-center gap-4">
                                <button type="button" class="rv-goto text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400" data-step="${step}"><i class="fa-regular fa-pen-to-square"></i> Edit</button>
                                <i class="fa-solid fa-chevron-down rv-chev text-[0.6875rem] text-slate-400 transition-transform duration-200"></i>
                            </span>
                        </summary>
                        <div class="border-t border-slate-100 px-4 py-4 dark:border-white/[0.06]">${body}</div>
                    </details>`;

                const pill = (text, cls) => `<span class="inline-flex items-center rounded-full px-2.5 py-1 text-[0.6875rem] font-semibold ${cls}">${esc(text)}</span>`;

                const hero = `
                    <div class="flex flex-wrap items-center gap-4 rounded-xl bg-slate-50 p-4 dark:bg-white/[0.03]">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-lg text-white"><i class="fa-regular fa-building"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-bold text-slate-800 dark:text-white">${esc(tenantName || val('business_name')) || '-'}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">${esc([company, floorUnit].filter(Boolean).join(' · '))}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            ${propText ? pill(propText, 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300') : ''}
                            ${agrNo ? pill(agrNo, 'bg-slate-200 text-slate-700 dark:bg-white/10 dark:text-slate-200') : ''}
                        </div>
                    </div>`;

                const tenantBody = `<dl class="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                    ${row('Company', company)}
                    ${row('Tenant Name', tenantName)}
                    ${row('Tenant Company Name', val('business_name'))}
                    ${row('Property Type', propText)}
                    ${row('Floor - Unit', floorUnit)}
                    ${row('Floor LOI / Unit LOI', [val('floor_loi'), val('unit_loi')].filter(Boolean).join(' / '))}
                    ${row('Address', val('business_address'), true)}
                </dl>`;

                const contactBody = AgrContacts.reviewHtml(AgrContacts.read($f.find('[data-agr-contacts]')));

                const agreementBody = `<dl class="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                    ${$f.find('#psm_ola_no').length ? row('No. PSM / OLA', $f.find('#psm_ola_no').val()) : ''}
                    ${row(NO_LABEL, agrNo)}
                    ${row(DATE_LABEL, agrDate)}
                    ${row('PIC Legal', picText('#pic_legal'))}
                    ${row('PIC Leasing', picText('#pic_leasing'))}
                </dl>`;

                let receivedCount = 0;
                const docItems = $f.find('[data-step-panel="2"] tbody tr').map(function () {
                    const $tr = $(this);
                    const received = $tr.find('input[type="checkbox"]').is(':checked');
                    const note = String($tr.find('.doc-note').val() ?? '').trim();
                    const $name = $tr.find('.custom-doc-name');
                    const docName = $name.length ? String($name.val() ?? '').trim() : $tr.find('td').eq(1).text().trim();

                    if (received) receivedCount++;

                    return `
                        <li class="flex items-start gap-3 py-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[0.625rem] ${received ? 'bg-green-500 text-white' : 'bg-slate-200 text-slate-400 dark:bg-white/10'}"><i class="fa-solid ${received ? 'fa-check' : 'fa-minus'}"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-800 dark:text-slate-100">${esc(docName)}</p>
                                ${note ? `<p class="mt-0.5 whitespace-pre-line break-words text-xs text-slate-500 dark:text-slate-400">${esc(note)}</p>` : ''}
                            </div>
                            <span class="shrink-0 text-[0.6875rem] font-semibold ${received ? 'text-green-600' : 'text-slate-400'}">${received ? 'Received' : 'Not received'}</span>
                        </li>`;
                }).get();

                const docsBadge = pill(`${receivedCount} of ${docItems.length} received`, receivedCount === docItems.length && docItems.length
                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300'
                    : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300');

                $('#newAgrReview').html(
                    hero
                    + card('fa-building', 'Tenant Information', 1, tenantBody)
                    + card('fa-users', 'Tenant Contacts', 1, contactBody)
                    + card('fa-file-signature', `${esc(KIND_LABEL)} &amp; PIC`, 3, agreementBody)
                    + (!HAS_DOCS ? '' : card('fa-list-check', 'Documents', 2,
                        `<ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">${docItems.join('')}</ul>`, docsBadge))
                );
            }

            // "Edit" on a Review card jumps back to that step (it must not also toggle the card).
            $(document).on('click', '.rv-goto', function (e) {
                e.preventDefault();
                e.stopPropagation();
                goToStep(Number($(this).data('step')));
            });

            /* Step 1 edit mode. Fields are locked until Edit; Save keeps the new
               values in the form (they're written to the agreement on the final
               Save at Review — not to the IFCA staging row, which the nightly
               sync would overwrite). */
            let newAgrSnapshot = null;
            let newAgrContactsSnapshot = null;

            function step1Fields() {
                return $newAgrBody.find('[data-step-panel="1"]').find('input, select, textarea').not('[data-fixed], [data-always-locked], [data-agr-contacts] input');
            }

            function setStep1Editing(editing) {
                step1Fields().each(function () {
                    const $el = $(this);

                    if ($el.is('select')) {
                        // disabled would drop the value from the POST, so lock by CSS instead
                        $el.toggleClass('agr-locked', !editing)
                            .css('pointer-events', editing ? '' : 'none')
                            .attr('tabindex', editing ? null : -1);
                    } else {
                        $el.prop('readonly', !editing).toggleClass('agr-locked', !editing);
                    }
                });

                AgrContacts.setLocked($newAgrBody.find('[data-agr-contacts]'), !editing);

                $('#btnNewAgrEdit').toggleClass('hidden', editing).toggleClass('inline-flex', !editing);
                $('#btnNewAgrEditCancel, #btnNewAgrEditSave').toggleClass('hidden', !editing).toggleClass('inline-flex', editing);
                $('#newAgrEditHint').text(editing ? 'Editing — click Save to keep your changes.' : 'Click Edit to change the tenant details.');
                $newAgrBody.data('editing', editing);
            }

            $(document).on('click', '#btnNewAgrEdit', function () {
                newAgrSnapshot = {};
                step1Fields().each(function () { newAgrSnapshot[this.name] = $(this).val(); });
                newAgrContactsSnapshot = AgrContacts.read($newAgrBody.find('[data-agr-contacts]'));

                setStep1Editing(true);
                step1Fields().filter(':visible').first().trigger('focus');
            });

            $(document).on('click', '#btnNewAgrEditCancel', function () {
                step1Fields().each(function () {
                    if (newAgrSnapshot && this.name in newAgrSnapshot) $(this).val(newAgrSnapshot[this.name]);
                }).removeClass('agr-input-error');

                if (newAgrContactsSnapshot) AgrContacts.fill($newAgrBody.find('[data-agr-contacts]'), newAgrContactsSnapshot);

                setStep1Editing(false);
            });

            $(document).on('click', '#btnNewAgrEditSave', function () {
                if (!validateStep1()) return;

                setStep1Editing(false);

                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Changes saved', showConfirmButton: false, timer: 1500 });
            });

            $(document).on('click', '#btnNewAgrNext', function () {
                if ($newAgrBody.data('editing')) {
                    Swal.fire({ icon: 'info', title: 'Unsaved changes', text: 'Click Save to keep your changes, or Cancel to discard them, before continuing.' });
                    return;
                }

                if (validateStep1()) goToStep(HAS_DOCS ? 2 : 3);
            });

            // Extra checklist rows (this agreement only): free-text name, never written to the master.
            let customDocSeq = 0;

            $(document).on('click', '#btnAddCustomDoc', function () {
                const html = $('#customDocTemplate').html().replaceAll('__KEY__', `n${Date.now()}${customDocSeq++}`);
                const $row = $(html).appendTo('#docChecklistBody');

                $row.find('.custom-doc-name').trigger('focus');
            });

            $(document).on('click', '.btn-remove-custom-doc', function () {
                $(this).closest('tr').remove();
            });

            $(document).on('input', '.custom-doc-name', function () {
                $(this).removeClass('agr-input-error');
            });

            function validateCustomDocs() {
                let ok = true;

                $('#docChecklistBody .custom-doc-name').each(function () {
                    const empty = !String(this.value || '').trim();

                    $(this).toggleClass('agr-input-error', empty);

                    if (empty) ok = false;
                });

                if (!ok) {
                    Swal.fire({ icon: 'error', title: 'Document name required', text: 'Give every added document a name, or remove the row.' });
                }

                return ok;
            }

            $(document).on('click', '#btnNewAgrNext2', () => { if (validateCustomDocs()) goToStep(3); });

            $(document).on('click', '#btnNewAgrNext3', function () {
                if (!validateStep3()) return;

                buildReview();
                goToStep(4);
            });

            $(document).on('click', '#btnNewAgrBack', () => goToStep(1));
            $(document).on('click', '#btnNewAgrBack3', () => goToStep(HAS_DOCS ? 2 : 1));
            $(document).on('click', '#btnNewAgrBack2', () => goToStep(3));

            // Review step on a new agreement (or an edited Draft): Save as Draft -> status Draft, Process -> status Active.
            // Both ask first; a plain Save (editing an Active agreement) submits straight away.
            $(document).on('click', '.btn-submit-draft, .btn-submit-process', function () {
                const draft = $(this).hasClass('btn-submit-draft');

                Swal.fire({
                    icon: 'question',
                    title: draft ? 'Save as Uncompleted?' : 'Process this agreement?',
                    text: draft
                        ? 'It will be saved with status Uncompleted. Nobody is notified until you Process it, and you can keep editing it from the Uncompleted tab.'
                        : 'It will be saved with status Process and the creator and PIC Legal will be notified.',
                    showCancelButton: true,
                    confirmButtonText: draft ? 'Yes, save as Uncompleted' : 'Yes, Process',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: draft ? '#d97706' : '#16a34a',
                }).then((r) => {
                    if (!r.isConfirmed) return;

                    $('#agrAction').val(draft ? 'draft' : 'process');
                    $('#psmOlaForm').trigger('submit');
                });
            });

            $(document).on('submit', '#psmOlaForm', function (e) {
                e.preventDefault();

                if (!validateStep1()) {
                    goToStep(1);
                    return;
                }

                if (!validateStep3()) {
                    goToStep(3);
                    return;
                }

                Swal.fire({
                    title: 'Saving...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                    url: $(this).data('store-url'),
                    method: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                }).done(function (res) {
                    closeNewAgrModal();

                    Object.keys(res.counts || {}).forEach((key) => {
                        $(`[data-count="${key}"]`).text(res.counts[key]);
                    });

                    if (window.jobsTable) window.jobsTable.ajax.reload(null, false);
                    if (typeof activeTable !== 'undefined' && activeTable) activeTable.ajax.reload(null, false);
                    if (typeof routingTable !== 'undefined' && routingTable) routingTable.ajax.reload(null, false);
                    if (typeof draftTable !== 'undefined' && draftTable) draftTable.ajax.reload(null, false);

                    Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1800, showConfirmButton: false });
                }).fail(function (xhr) {
                    const errors = xhr.responseJSON?.errors || {};
                    const first = Object.values(errors)[0];

                    Swal.fire({
                        icon: 'error', title: 'Error',
                        text: (Array.isArray(first) ? first[0] : null) || xhr.responseJSON?.message || 'Something went wrong',
                    });
                });
            });

            @if ($openEid)
                // Deep link: /create-agreement/{eid}
                window.addEventListener('DOMContentLoaded', () => openNewAgrModal(@json($openEid), false, urlSrc()));
            @endif

            @if ($openViewEid)
                // Deep link: /legal-new-agreement/{eid} — the agreement's tab (Active or Completed) with the view modal open.
                window.addEventListener('DOMContentLoaded', () => {
                    $('.new-agr-tab[data-tab="' + @json($openViewTab) + '"]').trigger('click');
                    openViewModal(@json($openViewEid), false);
                });
            @endif

            window.Agreement = window.Agreement || {};
            window.Agreement.routes = {
                jobsJson: "{{ route($kind['r']['jobs_json'], [], false) }}",
                jobsExport: "{{ route($kind['r']['jobs_export'], [], false) }}",
            };

            // Selected-card highlight, same look as the Tenant Support status cards (darker fill + border + shadow).
            const CARD_ACTIVE = {
                jobs: 'border-2! p-[11px]! font-bold! bg-purple-100! border-purple-700! text-purple-700! shadow-[0_4px_14px_-4px_rgba(49,147,218,.55)]! -translate-y-px dark:bg-purple-500/20! dark:border-purple-400! dark:text-purple-200!',
                draft: 'border-2! p-[11px]! font-bold! bg-pink-100! border-pink-700! text-pink-700! shadow-[0_4px_14px_-4px_rgba(219,39,119,.55)]! -translate-y-px dark:bg-pink-500/20! dark:border-pink-400! dark:text-pink-200!',
                active: 'border-2! p-[11px]! font-bold! bg-green-100! border-green-700! text-green-700! shadow-[0_4px_14px_-4px_rgba(22,163,74,.55)]! -translate-y-px dark:bg-green-500/20! dark:border-green-400! dark:text-green-200!',
                routing: 'border-2! p-[11px]! font-bold! bg-cyan-100! border-cyan-700! text-cyan-700! shadow-[0_4px_14px_-4px_rgba(8,145,178,.55)]! -translate-y-px dark:bg-cyan-500/20! dark:border-cyan-400! dark:text-cyan-200!',
                completed: 'border-2! p-[11px]! font-bold! bg-blue-100! border-blue-700! text-blue-700! shadow-[0_4px_14px_-4px_rgba(49,147,218,.55)]! -translate-y-px dark:bg-blue-500/20! dark:border-blue-400! dark:text-blue-200!',
                followup: 'border-2! p-[11px]! font-bold! bg-indigo-100! border-indigo-700! text-indigo-700! shadow-[0_4px_14px_-4px_rgba(49,147,218,.55)]! -translate-y-px dark:bg-indigo-500/20! dark:border-indigo-400! dark:text-indigo-200!',
                cancelled: 'border-2! p-[11px]! font-bold! bg-red-100! border-red-700! text-red-700! shadow-[0_4px_14px_-4px_rgba(220,38,38,.55)]! -translate-y-px dark:bg-red-500/20! dark:border-red-400! dark:text-red-200!',
            };

            function markActiveCard(tab) {
                $('.new-agr-tab').each(function () {
                    const t = $(this).data('tab');
                    $(this).find('.agreement-status-card').removeClass(CARD_ACTIVE[t]).toggleClass(CARD_ACTIVE[t], t === tab);
                });
            }

            markActiveCard('jobs');

            $(document).on('click', '.new-agr-tab', function (e) {
                e.preventDefault();

                const tab = $(this).data('tab');

                markActiveCard(tab);

                $('[data-tab-panel]').addClass('hidden');
                $(`[data-tab-panel="${tab}"]`).removeClass('hidden');

                if (tab === 'jobs' && window.jobsTable) {
                    window.jobsTable.columns.adjust();
                }

                if (tab === 'jobs' && IS_ADDENDUM) {
                    showAdnSource(currentAdnSource);
                }

                if (tab === 'draft') {
                    initDraftTable();
                }

                if (tab === 'active') {
                    initActiveTable();
                }

                if (tab === 'routing') {
                    initRoutingTable();
                }

                if (tab === 'completed') {
                    initCompletedTable();
                }

                if (tab === 'cancelled') {
                    initCancelledTable();
                }

                if (tab === 'followup') {
                    initFollowUpTable();
                }
            });

            /* Addendum Jobs: two sources, IFCA staging jobs or an existing PSM / OLA. */
            const ADN_ACTIVE = 'bg-blue-600 text-white shadow-sm';
            const ADN_IDLE = 'text-slate-500 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-white/[0.06]';
            let currentAdnSource = 'ifca';
            let psmOlaSourceTable = null;

            function showAdnSource(source) {
                currentAdnSource = source;

                $('.adn-source-tab').each(function () {
                    const on = $(this).data('source') === source;
                    $(this).toggleClass(ADN_ACTIVE, on).toggleClass(ADN_IDLE, !on);
                });

                $('[data-source-panel]').addClass('hidden');
                $(`[data-source-panel="${source}"]`).removeClass('hidden');

                if (source === 'ifca' && window.jobsTable) {
                    window.jobsTable.columns.adjust();
                }

                if (source === 'psmola') {
                    initPsmOlaSourceTable();
                }
            }

            function initPsmOlaSourceTable() {
                if (psmOlaSourceTable) {
                    psmOlaSourceTable.ajax.reload(null, false);
                    psmOlaSourceTable.columns.adjust();
                    return;
                }

                const esc = (s) => $('<div>').text(s ?? '').html();
                // A PSM / OLA that moved on to a follow-up reads "Follow Up · <its step>".
                const badge = (step, type, row) => {
                    const fu = String((row || {}).agreement_type || '').startsWith('FU_');
                    const word = step.charAt(0) + step.slice(1).toLowerCase();

                    if (fu) {
                        return `<span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">Follow Up · ${esc(word)}</span>`;
                    }

                    return step === 'COMPLETED'
                        ? '<span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">Completed</span>'
                        : '<span class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300">Process</span>';
                };

                psmOlaSourceTable = $('#psmOlaSourceTable').DataTable({
                    processing: true,
                    serverSide: true,
                    dom: '<"dt-toolbar"lf>rt<"flex flex-wrap items-center justify-between gap-3 px-4 py-3"ip>',
                    ajax: { url: "{{ $kind['r']['source_json'] ? route($kind['r']['source_json'], [], false) : '' }}" },
                    order: [],
                    columns: [
                        {
                            data: 'eid',
                            orderable: false,
                            searchable: false,
                            render: (d) => `<button type="button" class="btn-new-agr-from-job inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-white hover:bg-blue-700" data-eid="${esc(d)}" data-src="psm" title="Create Addendum"><i class="fa-solid fa-plus text-xs"></i></button>`,
                        },
                        { data: 'agreement_id', render: (d) => `<span class="font-semibold">${esc(d)}</span>` },
                        { data: 'agreement_date', render: (d) => d ? String(d).substring(0, 10) : '-' },
                        { data: 'cpny_name', render: (d) => esc(d) || '-' },
                        { data: 'business_name', render: (d) => esc(d) || '-' },
                        { data: 'floor_loi', render: (d, type, row) => esc([row.floor_loi, row.unit_loi].filter(Boolean).join(' - ')) || '-' },
                        { data: 'trade_name', render: (d) => esc(d) || '-' },
                        { data: 'created_user', render: (d) => esc(d) || '-' },
                        { data: 'agreement_step_id', render: (d, type, row) => badge(d, type, row) },
                    ],
                });
            }

            $(document).on('click', '.adn-source-tab', function () {
                showAdnSource($(this).data('source'));
            });

            // Active / Completed tables are built on first open, then just reloaded.
            let activeTable = null;
            let routingTable = null;
            let completedTable = null;
            let cancelledTable = null;
            let draftTable = null;
            let followupTable = null;
            const listTable = (tab) => ({ active: activeTable, routing: routingTable, completed: completedTable, cancelled: cancelledTable, draft: draftTable, followup: followupTable })[tab];

            // statusHtml is a string, or a function of (step, row). extraColumns sit just before Status.
            function buildAgreementTable(selector, url, statusHtml, withAction, extraColumns = []) {
                const esc = (s) => $('<div>').text(s ?? '').html();

                const columns = [
                    {
                        data: 'agreement_id',
                        render: (d, type, row) => `<button type="button" class="btn-view-agr inline-flex w-[150px] items-center justify-center rounded-lg bg-slate-800 px-3 py-1.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white" data-eid="${esc(row.eid)}">${esc(d)}</button>`,
                    },
                    { data: 'no_psm_or_addendum', render: (d) => esc(d) || '-' },
                    { data: 'agreement_date', render: (d) => d ? String(d).substring(0, 10) : '-' },
                    { data: 'cpny_name', render: (d) => esc(d) || '-' },
                    { data: 'business_name', render: (d) => esc(d) || '-' },
                    { data: 'floor_loi', render: (d, type, row) => esc([row.floor_loi, row.unit_loi].filter(Boolean).join(' - ')) || '-' },
                    { data: 'trade_name', render: (d) => esc(d) || '-' },
                    { data: 'created_user', render: (d) => esc(d) || '-' },
                    ...extraColumns,
                    { data: 'agreement_step_id', render: (d, type, row) => typeof statusHtml === 'function' ? statusHtml(d, row) : statusHtml },
                ];

                if (withAction) {
                    columns.push({
                        data: 'eid',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (d, type, row) => !row.can_edit ? '' : `<button type="button" class="btn-edit-agr inline-flex h-8 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-800/60 dark:bg-blue-900/20 dark:text-blue-300" data-eid="${esc(d)}"><i class="fa-solid fa-pen-to-square"></i> Edit</button>`,
                    });
                }

                return $(selector).DataTable({
                    processing: true,
                    serverSide: true,
                    dom: '<"dt-toolbar"lf>rt<"flex flex-wrap items-center justify-between gap-3 px-4 py-3"ip>',
                    ajax: {
                        url,
                        data: (d) => {
                            $(`[data-list-filter="${selector.replace('#', '').replace('Table', '')}"]`).each(function () {
                                d[$(this).data('key')] = $(this).val();
                            });
                        },
                    },
                    order: [],
                    columns,
                });
            }

            // Export follows the filters and the table's search box as they are right now.
            $(document).on('click', '[data-list-export]', function () {
                const tab = $(this).data('list-export');
                const table = listTable(tab);
                const params = new URLSearchParams();

                $(`[data-list-filter="${tab}"]`).each(function () {
                    if ($(this).val()) params.set($(this).data('key'), $(this).val());
                });

                const search = table ? table.search() : '';
                if (search) params.set('search', search);

                const base = {
                    active: "{{ route($kind['r']['active_export'], [], false) }}",
                    routing: "{{ route($kind['r']['routing_export'], [], false) }}",
                    completed: "{{ route($kind['r']['completed_export'], [], false) }}",
                    cancelled: "{{ route($kind['r']['cancelled_export'], [], false) }}",
                }[tab];

                window.location.href = base + (params.toString() ? '?' + params : '');
            });

            $(document).on('change', '[data-list-filter]', function () {
                const table = listTable($(this).data('list-filter'));

                if (table) table.ajax.reload();
            });

            // Process / Routing also list follow-ups reverted from Agreement FU (step HOLD).
            const revertedOr = (badge) => (step) => step === 'HOLD'
                ? '<span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Reverted · FU Hold</span>'
                : badge;

            function initActiveTable() {
                if (activeTable) {
                    activeTable.ajax.reload();
                    activeTable.columns.adjust();
                    return;
                }

                activeTable = buildAgreementTable(
                    '#activeTable',
                    "{{ route($kind['r']['active_json'], [], false) }}",
                    revertedOr('<span class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300">Process</span>'),
                    true
                );
            }

            function initRoutingTable() {
                if (routingTable) {
                    routingTable.ajax.reload();
                    routingTable.columns.adjust();
                    return;
                }

                const esc = (s) => $('<div>').text(s ?? '').html();

                routingTable = buildAgreementTable(
                    '#routingTable',
                    "{{ route($kind['r']['routing_json'], [], false) }}",
                    revertedOr('<span class="inline-flex items-center rounded-full bg-cyan-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-cyan-700 dark:bg-cyan-900/30 dark:text-cyan-300">Routing</span>'),
                    true,
                    [{
                        data: 'routing_in',
                        orderable: false,
                        searchable: false,
                        render: (d) => !d ? '-' : (d.done
                            ? `<span class="inline-flex items-center gap-1.5 text-green-700 dark:text-green-300"><i class="fa-solid fa-circle-check"></i> ${esc(d.name)}</span>`
                            : `<span class="font-semibold">${esc(d.name)}</span>`),
                    }]
                );
            }

            function initDraftTable() {
                if (draftTable) {
                    draftTable.ajax.reload();
                    draftTable.columns.adjust();
                    return;
                }

                draftTable = buildAgreementTable(
                    '#draftTable',
                    "{{ route($kind['r']['draft_json'], [], false) }}",
                    '<span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Uncompleted</span>',
                    true
                );
            }

            function initCompletedTable() {
                if (completedTable) {
                    completedTable.ajax.reload();
                    completedTable.columns.adjust();
                    return;
                }

                completedTable = buildAgreementTable(
                    '#completedTable',
                    "{{ route($kind['r']['completed_json'], [], false) }}",
                    '<span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">Completed</span>',
                    false
                );
            }

            // Follow Up: opens the same read-only view modal; its "Open Follow Up" button goes to the Agreement FU page.
            function initFollowUpTable() {
                if (followupTable) {
                    followupTable.ajax.reload();
                    followupTable.columns.adjust();
                    return;
                }

                const stepWord = (s) => { s = String(s || ''); return s.charAt(0) + s.slice(1).toLowerCase(); };

                followupTable = buildAgreementTable(
                    '#followupTable',
                    "{{ ($kind['r']['follow_up_json'] ?? null) ? route($kind['r']['follow_up_json'], [], false) : '' }}",
                    (d) => `<span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">Follow Up · ${$('<div>').text(stepWord(d)).html()}</span>`,
                    false
                );
            }

            function initCancelledTable() {
                if (cancelledTable) {
                    cancelledTable.ajax.reload();
                    cancelledTable.columns.adjust();
                    return;
                }

                cancelledTable = buildAgreementTable(
                    '#cancelledTable',
                    "{{ route($kind['r']['cancelled_json'], [], false) }}",
                    '<span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-1 text-[0.6875rem] font-semibold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">Cancelled</span>',
                    false
                );
            }

            $(function () {
                $('[data-list-filter]').select2({ width: '100%', minimumResultsForSearch: 8, dropdownCssClass: 'sppb-s2-dropdown' });
                if (IS_ADDENDUM) showAdnSource(currentAdnSource);
            });
        </script>

        <script src="{{ asset('assets/js/legal-agreement/jobs.js') }}?v={{ filemtime(public_path('assets/js/legal-agreement/jobs.js')) }}"></script>
    @endpush
</x-app-layout>
