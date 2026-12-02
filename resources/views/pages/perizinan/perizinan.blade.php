<x-app-layout>
    @include('pages.perizinan.partial.style')

    <div class="max-w-9xl mx-auto w-full p-2">
        <div class="grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-8">
            @php
                $attachmentListUrlTemplate = route('attachments.list', [
                    'doctype' => 'MIK',
                    'refnbr' => '__REFNBR__',
                ]);
                $activityAttachmentListUrlTemplate = route('attachments.list', [
                    'doctype' => '__DOCTYPE__',
                    'refnbr' => '__REFNBR__',
                ]);
                $cards = [
                    ['all', 'All Permits', $allPerizinan, 'border-slate-600 bg-slate-100 text-slate-700'],
                    ['active', 'Active', $activePerizinan, 'border-blue-600 bg-blue-50 text-blue-700'],
                    ['expiring', 'Expiring ≤ 30 Days', $expiringPerizinan, 'border-amber-600 bg-amber-50 text-amber-700'],
                    ['expiry_30_60', '30 - 60 Days', $expiry30To60, 'border-cyan-600 bg-cyan-50 text-cyan-700'],
                    ['expiry_60_90', '60 - 90 Days', $expiry60To90, 'border-violet-600 bg-violet-50 text-violet-700'],
                    ['expiry_90_plus', '≥ 90 Days', $expiry90Plus, 'border-fuchsia-600 bg-fuchsia-50 text-fuchsia-700'],
                    ['expired', 'Expired', $expiredPerizinan, 'border-red-600 bg-red-50 text-red-700'],
                    ['completed', 'Completed', $completedPerizinan, 'border-emerald-600 bg-emerald-50 text-emerald-700'],
                ];
            @endphp

            @foreach ($cards as [$filter, $label, $count, $color])
                <a href="#" class="status-filter block h-full" data-filter="{{ $filter }}">
                    <div class="status-card flex h-full items-center justify-between gap-3 rounded-lg border p-3 transition hover:-translate-y-1 hover:shadow-md {{ $color }}">
                        <p class="text-sm font-semibold">{{ $label }}</p>
                        <p class="text-lg font-bold">{{ number_format($count) }}</p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-4 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06] xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 id="tableTitle" class="text-base font-extrabold text-gray-700 dark:text-white">All Permits</h1>
                    <span class="hidden h-6 w-px bg-gray-200 dark:bg-white/10 sm:block"></span>
                    <div class="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-50 p-1 dark:bg-white/[0.03]">
                        <div class="relative">
                            <select id="filterExpiryYear"
                                class="h-9 cursor-pointer appearance-none rounded-md border border-transparent bg-white px-3 pr-8 text-sm text-slate-600 shadow-sm transition hover:border-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:bg-[#0b1220] dark:text-slate-200 dark:hover:border-white/10 dark:focus:border-blue-500 dark:focus:ring-blue-500/20">
                                <option value="">All Expiry Years</option>
                                @foreach ($expiryPeriods->pluck('year')->unique()->values() as $year)
                                    <option value="{{ $year }}">{{ $year }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[0.5625rem] text-slate-400"></i>
                        </div>
                        <div class="relative">
                            <select id="filterExpiryMonth"
                                class="h-9 cursor-pointer appearance-none rounded-md border border-transparent bg-white px-3 pr-8 text-sm text-slate-600 shadow-sm transition hover:border-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:bg-[#0b1220] dark:text-slate-200 dark:hover:border-white/10 dark:focus:border-blue-500 dark:focus:ring-blue-500/20">
                                <option value="">All Expiry Months</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[0.5625rem] text-slate-400"></i>
                        </div>
                        <div class="relative">
                            <select id="filterCategory"
                                class="h-9 cursor-pointer appearance-none rounded-md border border-transparent bg-white px-3 pr-8 text-sm text-slate-600 shadow-sm transition hover:border-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:bg-[#0b1220] dark:text-slate-200 dark:hover:border-white/10 dark:focus:border-blue-500 dark:focus:ring-blue-500/20">
                                <option value="">All Categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->perizinan_category }}">{{ $category->perizinancategory_descr ?: $category->perizinan_category }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[0.5625rem] text-slate-400"></i>
                        </div>
                        <div class="relative">
                            <select id="filterSite"
                                class="h-9 cursor-pointer appearance-none rounded-md border border-transparent bg-white px-3 pr-8 text-sm text-slate-600 shadow-sm transition hover:border-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:bg-[#0b1220] dark:text-slate-200 dark:hover:border-white/10 dark:focus:border-blue-500 dark:focus:ring-blue-500/20">
                                <option value="">All Sites</option>
                                @foreach ($sites as $site)
                                    <option value="{{ $site->siteid }}">{{ $site->cpny_id }} - {{ $site->site_name }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[0.5625rem] text-slate-400"></i>
                        </div>
                        <button type="button" id="btnResetFilters"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md px-3 text-sm font-semibold text-slate-500 transition hover:bg-white hover:text-slate-700 hover:shadow-sm dark:text-slate-400 dark:hover:bg-white/[0.06] dark:hover:text-slate-200">
                            <i class="fa-solid fa-rotate-left text-[0.6875rem]"></i> Reset
                        </button>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-start xl:self-auto">
                    @if ($hasGaAccess)
                        <button type="button" id="btnGenerateBA"
                            class="hidden inline-flex h-10 items-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:scale-[1.01] hover:bg-emerald-700">
                            <i class="fa-solid fa-file-word text-xs"></i> Generate Berita Acara
                            <span id="baSelectedCount" class="hidden rounded-full bg-white/20 px-2 py-0.5 text-xs font-bold">0</span>
                        </button>
                    @endif
                    @if ($hasGaAccess)
                        <button type="button" id="btnCreatePerizinan"
                            class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:scale-[1.01] hover:bg-indigo-700">
                            <i class="fa-solid fa-plus text-xs"></i> Create
                        </button>
                    @endif
                </div>
            </div>

            <div class="relative overflow-hidden">
                <table id="perizinanTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="dtr-control w-10 px-4 py-3"></th>
                            <th class="px-4 py-3 text-left font-medium">Action</th>
                            <th class="px-4 py-3 text-left font-medium">Permit ID</th>
                            <th class="px-4 py-3 text-left font-medium">Site</th>
                            <th class="px-4 py-3 text-left font-medium">Category</th>
                            <th class="px-4 py-3 text-left font-medium">Title</th>
                            <th class="px-4 py-3 text-left font-medium">Description</th>
                            <th class="px-4 py-3 text-left font-medium">Start</th>
                            <th class="px-4 py-3 text-left font-medium">End</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Information</th>
                            <th class="ba-select-col px-4 py-3 text-center font-medium">
                                <label class="inline-flex flex-col items-center gap-1 cursor-pointer" title="Select all on this page">
                                    <input type="checkbox" id="baSelectAllCheckbox" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>All</span>
                                </label>
                            </th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="perizinanModal" class="perizinan-modal fixed inset-0 z-50 hidden items-center justify-center p-4">

        <div class="modal-backdrop absolute inset-0 bg-slate-900/60 opacity-0 transition-opacity duration-200 dark:bg-black/70"></div>

        <div class="modal-panel modal-scroll relative z-10 flex max-h-[95vh] w-full max-w-6xl translate-y-4 scale-[0.98] flex-col overflow-y-auto rounded-lg border border-slate-200 bg-white opacity-0 shadow-2xl transition-all duration-200 dark:border-white/10 dark:bg-[#0f172a]">

            <div class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white/90 px-7 py-4 dark:border-white/10 dark:bg-[#0f172a]/90">
                <h2 id="modalTitle" class="text-xl font-bold text-slate-900 dark:text-white">Create Permit</h2>
                <button type="button"
                    class="btnCloseModal inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-300 dark:hover:bg-white/[0.08] dark:hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="space-y-4 bg-slate-50 p-4 dark:bg-[#0b1220]">
                <form id="perizinanForm" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" id="editPerizinanId">
                    <input type="hidden" id="reminder_days_before_end" name="reminder_days_before_end" value="90">

                    {{-- Request Information --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="border-b border-slate-200 px-5 py-2 dark:border-white/10">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">Request Information</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Company <span class="text-red-500">*</span></label>
                                <select id="cpnyid" name="cpnyid" data-placeholder="Select Company"
                                    class="perizinan-select2 h-11 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" required>
                                    <option value=""></option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company }}">{{ $company }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Site <span class="text-red-500">*</span></label>
                                <select id="site_id" name="site_id" data-placeholder="Select Company first"
                                    class="perizinan-select2 h-11 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" required disabled>
                                    <option value="">Select Company first</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Department <span class="text-red-500">*</span></label>
                                <select id="departementid" name="departementid" data-placeholder="Select Company first"
                                    class="perizinan-select2 h-11 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" required disabled>
                                    <option value="">Select Company first</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Permit Category <span class="text-red-500">*</span></label>
                                <select id="perizinan_category" name="perizinan_category" data-placeholder="Select Category"
                                    class="perizinan-select2 h-11 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" required>
                                    <option value=""></option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->perizinan_category }}">
                                            {{ $category->perizinancategory_descr ?: $category->perizinan_category }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2 xl:col-span-4">
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Permit Title <span class="text-red-500">*</span></label>
                                <input type="text" id="perizinan_title" name="perizinan_title" maxlength="255" required
                                    placeholder="Enter permit title"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-blue-500">
                            </div>
                            <div class="md:col-span-2 xl:col-span-4">
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Description</label>
                                <textarea id="perizinan_descr" name="perizinan_descr" rows="3" placeholder="Optional description"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-blue-500"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Approval --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="border-b border-slate-200 px-5 py-2 dark:border-white/10">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">Approval</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">User Approval <span class="text-red-500">*</span></label>
                                <select id="user_dept_approval" name="user_dept_approval[]"
                                    class="user-select2 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" multiple required>
                                    @foreach ($approvers as $approver)
                                        <option value="{{ $approver->username }}">{{ $approver->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">User Peminta Dept <span class="text-red-500">*</span></label>
                                <select id="user_dept_peminta" name="user_dept_peminta[]"
                                    class="user-select2 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]" multiple required>
                                    @foreach ($approvers as $approver)
                                        <option value="{{ $approver->username }}">{{ $approver->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Permit Period --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="border-b border-slate-200 px-5 py-2 dark:border-white/10">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">Permit Period</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Start Date <span class="text-red-500">*</span></label>
                                <input type="date" id="startdate" name="startdate" required
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <div class="mb-2 flex items-center justify-between gap-3">
                                    <label for="enddate" class="block text-sm font-medium text-slate-700 dark:text-slate-200">End Date</label>
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                        <input type="hidden" name="expired_date" value="0">
                                        <input type="checkbox" id="expired_date" name="expired_date" value="1"
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-white/20" checked>
                                        <span>Has expiration</span>
                                    </label>
                                </div>
                                <input type="date" id="enddate" name="enddate" required
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                                <p id="noExpiryHint" class="mt-1 hidden text-xs text-slate-500 dark:text-slate-400">This permit has no expiration date.</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Issue Date</label>
                                <input type="date" id="issue_date" name="issue_date"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Application Handling Method</label>
                                <select id="application_handling_method" name="application_handling_method" data-placeholder="Select Handling Method"
                                    class="perizinan-select2 h-11 w-full rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0b1220]">
                                    <option value=""></option>
                                    <option value="INTERNAL">Internal</option>
                                    <option value="EXTERNAL">External</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Additional Information --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="border-b border-slate-200 px-5 py-2 dark:border-white/10">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">Additional Information</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Issuing Authority</label>
                                <input type="text" id="issuing_authority" name="issuing_authority" maxlength="255"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Submission Channel</label>
                                <input type="text" id="submission_channel" name="submission_channel" maxlength="255"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Legal Contract Number</label>
                                <input type="text" id="no_kontrak_legal" name="no_kontrak_legal" maxlength="255"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">SPPBJKT ID</label>
                                <input type="text" id="sppbjktid" name="sppbjktid" maxlength="255"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">CS ID</label>
                                <input type="text" id="csid" name="csid" maxlength="255"
                                    class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500">
                            </div>
                        </div>
                    </div>

                    {{-- Permit Details --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-2 dark:border-white/10">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-200">Permit Details</h3>
                            <button type="button" id="btnAddRow"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                <i class="fa-solid fa-plus text-[0.625rem]"></i> Add Row
                            </button>
                        </div>
                        <div class="p-5">
                            <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-white/10">
                                <table class="w-full text-sm">
                                    <thead class="bg-slate-50 dark:bg-white/[0.03]">
                                        <tr>
                                            <th class="w-10 px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">No.</th>
                                            <th class="px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Permit Item</th>
                                            <th class="w-28 px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Qty</th>
                                            <th class="w-14 px-3 py-2.5"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="detailRows" class="divide-y divide-slate-100 dark:divide-white/5"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Attachment --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                        <div class="border-b border-slate-200 bg-slate-50/80 px-5 py-2 dark:border-white/10 dark:bg-white/[0.03]">
                            <h3 class="text-sm font-bold uppercase tracking-[0.16em] text-slate-700 dark:text-slate-200">Attachment</h3>
                        </div>
                        <div class="space-y-4 p-5">
                            <div id="editAttachmentSection" class="hidden">
                                <div class="mb-2 flex items-center justify-between">
                                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Existing Attachments</label>
                                    <span id="editAttachmentCount" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">0</span>
                                </div>
                                <div id="editAttachmentList" class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10"></div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Upload Attachment</label>
                                <input type="file" id="attachments" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                                    class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 text-sm text-slate-500 transition hover:border-slate-400 hover:bg-slate-100 file:mr-4 file:h-full file:cursor-pointer file:rounded-l-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400 dark:hover:border-blue-500/30 dark:hover:bg-blue-500/[0.05] dark:file:bg-indigo-500/10 dark:file:text-indigo-300">
                                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Maximum 5 MB per file. You can select multiple files. New files will be appended in edit mode.</p>
                            </div>
                        </div>
                    </div>

                    <div id="formErrors" class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300"></div>
                </form>
            </div>

            <div class="sticky bottom-0 z-20 border-t border-slate-200 bg-white/95 px-5 py-4 dark:border-white/10 dark:bg-[#0f172a]/95">
                <div class="flex items-center justify-end gap-3">
                    <button type="button"
                        class="btnCloseModal inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200 dark:hover:bg-white/[0.08]">
                        Cancel
                    </button>
                    <button type="submit" form="perizinanForm" id="btnSave"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white transition-all duration-200 hover:scale-[1.01] hover:bg-indigo-700">
                        <span id="saveSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span id="saveText">Submit</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <div id="permitDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="flex max-h-[94vh] w-full max-w-7xl flex-col overflow-hidden rounded-xl bg-white shadow-xl dark:bg-gray-800">
            <div class="flex items-center justify-between border-b px-6 py-4 dark:border-gray-700">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 id="detailPermitId" class="text-xl font-extrabold text-gray-900 dark:text-white">-</h2>
                        <span id="detailStatus" class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-700 dark:bg-gray-900 dark:text-gray-300">-</span>
                    </div>
                    <p id="detailTitle" class="mt-1 text-sm text-gray-500 dark:text-gray-400">-</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnDetailAction" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">⚡ Action</button>
                    <button type="button" class="btnCloseDetail rounded-lg border px-4 py-2 text-sm font-semibold">Close</button>
                </div>
            </div>

            <div class="grid min-h-0 flex-1 grid-cols-1 overflow-y-auto lg:grid-cols-2 lg:overflow-hidden">
                <div class="overflow-y-auto border-r p-6 dark:border-gray-700">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div><p class="text-xs text-gray-400">Permit Date</p><p id="detailDate" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Category</p><p id="detailCategory" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Company</p><p id="detailCompany" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Site</p><p id="detailSite" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Department</p><p id="detailDepartment" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Requester</p><p id="detailRequester" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Start Date</p><p id="detailStartDate" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">End Date</p><p id="detailEndDate" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Issue Date</p><p id="detailIssueDate" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Handling Method</p><p id="detailHandlingMethod" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Issuing Authority</p><p id="detailIssuingAuthority" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Submission Channel</p><p id="detailSubmissionChannel" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Legal Contract Number</p><p id="detailLegalContract" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">SPPBJKT ID</p><p id="detailSppbjktId" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">CS ID</p><p id="detailCsId" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">Prev Nbr</p><p id="detailPrevPermitId" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">User Approval</p><p id="detailApprovers" class="mt-1 text-sm font-medium">-</p></div>
                        <div><p class="text-xs text-gray-400">User Peminta Dept</p><p id="detailDeptRequesters" class="mt-1 text-sm font-medium">-</p></div>
                        <div class="sm:col-span-2"><p class="text-xs text-gray-400">Description</p><div id="detailDescription" class="mt-2 rounded-lg bg-gray-50 p-4 text-sm whitespace-pre-wrap dark:bg-gray-700">-</div></div>
                    </div>

                    <div class="mb-2 mt-6 flex items-center gap-2">
                        <h3 class="font-bold">Attachments</h3>
                        <span id="detailAttachmentCount" class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-bold text-indigo-700">0</span>
                    </div>
                    <div class="overflow-hidden rounded-lg border dark:border-gray-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-3 py-2 text-left">Filename</th>
                                    <th class="px-3 py-2 text-left">Created By</th>
                                    <th class="px-3 py-2 text-left">Date</th>
                                    <th class="px-3 py-2 text-right">Size</th>
                                </tr>
                            </thead>
                            <tbody id="detailAttachments"></tbody>
                        </table>
                    </div>
                </div>

                <div class="flex min-h-0 flex-col">
                    <div class="flex gap-2 border-b px-6 pt-4 dark:border-gray-700">
                        <button type="button" data-detail-tab="items" class="detail-tab-btn rounded-t-lg border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-gray-500 hover:text-indigo-600">
                            Permit Items <span id="detailItemTotal" class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">0</span>
                        </button>
                        <button type="button" data-detail-tab="tracking" class="detail-tab-btn rounded-t-lg border-b-2 border-indigo-600 px-4 py-3 text-sm font-semibold text-indigo-600">
                            Tracking Timeline
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto p-6">
                        <div id="detailTabItems" class="detail-tab-panel hidden">
                            @if ($hasUserPermitAccess)
                                <div id="showItemsEditToolbar" class="mb-3 flex items-center justify-between gap-3">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">You can update the permit items below.</p>
                                    <div class="flex gap-2">
                                        <button type="button" id="btnAddShowItem" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">+ Add Row</button>
                                        <button type="button" id="btnSaveShowItems" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                            <span id="showItemsSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                                            <span>Save Items</span>
                                        </button>
                                    </div>
                                </div>
                            @endif
                            <div class="overflow-hidden rounded-lg border dark:border-gray-700">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th class="px-3 py-3 text-left">Permit Item</th>
                                            <th class="w-32 px-3 py-3 text-right">Quantity</th>
                                            @if ($hasUserPermitAccess)<th id="showItemsActionHeader" class="w-16 px-3 py-3"></th>@endif
                                        </tr>
                                    </thead>
                                    <tbody id="detailItems"></tbody>
                                </table>
                            </div>
                        </div>
                        <div id="detailTabTracking" class="detail-tab-panel">
                            <div id="activityTimeline" class="space-y-4"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="activityModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl dark:bg-gray-800">
            <div class="flex items-center justify-between border-b px-5 py-4 dark:border-gray-700">
                <h2 class="text-lg font-bold">Permit Action</h2>
                <button type="button" class="btnCloseActivity text-2xl text-gray-500 dark:text-gray-400">&times;</button>
            </div>
            <form id="activityForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="activityPermitId">
                <div class="space-y-4 p-5">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Response <span class="text-red-500">*</span></label>
                        <textarea id="response_descr" name="response_descr" rows="4" class="w-full rounded-lg border px-3 py-2" required></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Work Status <span class="text-red-500">*</span></label>
                        <select id="status_pekerjaan" name="status_pekerjaan" class="w-full rounded-lg border px-3 py-2" required>
                            <option value="">Select Status</option>
                            <option value="WAITING">Waiting</option>
                            <option value="PROCESS">Process</option>
                            <option value="REJECTED">Rejected</option>
                            <option value="CANCELLED">Cancelled</option>
                            <option value="DONE">Done</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Attachments</label>
                        <input type="file" id="activityAttachments" name="attachments[]" multiple
                            class="w-full rounded-lg border px-3 py-2"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maximum 5 MB per file. You can select multiple files.</p>
                    </div>
                    <div id="activityErrors" class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700"></div>
                </div>
                <div class="flex justify-end gap-3 border-t px-5 py-4 dark:border-gray-700">
                    <button type="button" class="btnCloseActivity rounded-lg border px-4 py-2 text-sm font-semibold">Cancel</button>
                    <button type="submit" id="btnSaveActivity" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        <span id="activitySpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        <span>Save Action</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($hasGaAccess)
        <div id="baModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4">
            <div class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl dark:bg-gray-800">
                <div class="flex items-center justify-between border-b px-5 py-4 dark:border-gray-700">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Generate Berita Acara Serah Terima Dokumen Perijinan</h2>
                        <p id="baCompanyLabel" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">-</p>
                    </div>
                    <button type="button" class="btnCloseBa text-2xl text-gray-500 dark:text-gray-400">&times;</button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-5 space-y-4">
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label class="block text-sm font-semibold text-gray-700 dark:text-slate-200">Selected Permits</label>
                            <span id="baListCount" class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">0</span>
                        </div>
                        <div id="baPermitList" class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10"></div>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-slate-200">Dokumen-dokumen Asli Perijinan</label>
                        <div class="flex flex-wrap items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2.5 dark:border-white/10 dark:bg-[#0b1220]">
                            <span class="text-sm text-slate-600 dark:text-slate-300">Dokumen-dokumen asli perijinan '</span>
                            <input type="text" id="baDokumenLainnya" placeholder="Please Fill" maxlength="255"
                                class="min-w-[180px] flex-1 rounded-md border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0f172a] dark:text-slate-100 dark:placeholder:text-slate-500">
                            <span class="text-sm text-slate-600 dark:text-slate-300">' Lainnya</span>
                        </div>
                    </div>
                    <div id="baErrors" class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300"></div>
                </div>
                <div class="flex justify-end gap-3 border-t px-5 py-4 dark:border-gray-700">
                    <button type="button" class="btnCloseBa rounded-lg border px-4 py-2 text-sm font-semibold">Cancel</button>
                    <button type="button" id="btnDownloadBa" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <span id="baSpinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                        <i class="fa-solid fa-file-word text-xs"></i>
                        <span id="baDownloadText">Download Word Document</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function () {
            let activeFilter = 'all';
            const expiryPeriods = @json($expiryPeriods);
            const hasGaAccess = @json($hasGaAccess);
            const hasUserPermitAccess = @json($hasUserPermitAccess);
            const generateBaUrl = @json($hasGaAccess ? route('perizinan.generate-berita-acara') : null);
            const selectedPermits = new Map();
            const titles = {
                all: 'All Permits',
                active: 'Active Permits',
                expiring: 'Permits Expiring ≤ 30 Days',
                expired: 'Expired Permits',
                completed: 'Completed Permits',
                expiry_30_60: 'Permits Expiring in 30 - 60 Days',
                expiry_60_90: 'Permits Expiring in 60 - 90 Days',
                expiry_90_plus: 'Permits Expiring in ≥ 90 Days'
            };

            const escapeHtml = (value) => $('<div>').text(value ?? '').html();
            const formatDate = (value) => {
                if (!value) return '-';
                const date = new Date(`${value}T00:00:00`);
                return Number.isNaN(date.getTime()) ? escapeHtml(value) : date.toLocaleDateString('en-GB');
            };
            const formatMonthYear = (value) => {
                if (!value) return '-';
                const date = new Date(`${String(value).substring(0, 10)}T00:00:00`);
                return Number.isNaN(date.getTime())
                    ? escapeHtml(value)
                    : date.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
            };
            const formatLongDateId = (value) => {
                if (!value) return '-';
                const date = new Date(`${String(value).substring(0, 10)}T00:00:00`);
                return Number.isNaN(date.getTime())
                    ? escapeHtml(value)
                    : date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'long',
                        year: 'numeric'
                    });
            };
            const permitStatusConfig = (value) => {
                const status = (value || '-').toString().toUpperCase();
                const statuses = {
                    P: { label: 'On Progress', color: 'bg-blue-100 text-blue-700' },
                    C: { label: 'Completed', color: 'bg-emerald-100 text-emerald-700' },
                    R: { label: 'Rejected', color: 'bg-red-100 text-red-700' },
                    X: { label: 'Cancelled', color: 'bg-red-100 text-red-700' }
                };
                return statuses[status] || { label: status, color: 'bg-gray-100 text-gray-700' };
            };
            const statusBadge = (value) => {
                const config = permitStatusConfig(value);
                return `<span class="rounded-full px-2 py-1 text-xs font-semibold ${config.color}">${escapeHtml(config.label)}</span>`;
            };

            const table = $('#perizinanTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                pageLength: 10,
                columnDefs: [
                    { targets: 1, visible: hasGaAccess },
                    { targets: -1, visible: false }
                ],
                ajax: {
                    url: @json(route('perizinan.json')),
                    data: function (data) {
                        data.filter = activeFilter;
                        data.expiry_year = $('#filterExpiryYear').val();
                        data.expiry_month = $('#filterExpiryMonth').val();
                        data.category = $('#filterCategory').val();
                        data.site_id = $('#filterSite').val();
                    }
                },
                order: [[8, 'asc']],
                columns: [
                    { data: null, defaultContent: '', orderable: false, searchable: false, className: 'dtr-control' },
                    {
                        data: 'perizinan_id', orderable: false, searchable: false,
                        render: (value, _type, row) => {
                            if (!hasGaAccess) return '';

                            const status = String(row.status || '').toUpperCase();
                            const isOnProgress = status === 'P';
                            const canRenew = ['C', 'R', 'X'].includes(status) && !row.has_blocking_renewal;
                            const editButton = !isOnProgress ? '' : `
                            <button type="button" class="btnEdit inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500 text-white hover:bg-amber-600" data-id="${escapeHtml(value)}" title="Edit permit" aria-label="Edit permit">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/></svg>
                            </button>`;
                            const activityButton = !isOnProgress ? '' : `
                            <button type="button" class="btnActivity inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white hover:bg-indigo-700" data-id="${escapeHtml(value)}" title="Permit action" aria-label="Permit action">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2 3 14h9l-1 8 10-12h-9z"/></svg>
                            </button>`;
                            const renewButton = !canRenew ? '' : `
                            <button type="button" class="btnRenew inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white hover:bg-emerald-700" data-id="${escapeHtml(value)}" title="Renew permit" aria-label="Renew permit">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 11a8.1 8.1 0 00-15.5-2M4 4v5h5"/><path d="M4 13a8.1 8.1 0 0015.5 2M20 20v-5h-5"/></svg>
                            </button>`;
                            return `<div class="flex items-center gap-1">
                            ${editButton}
                            ${activityButton}
                            ${renewButton}
                        </div>`;
                        }
                    },
                    {
                        data: 'perizinan_id',
                        render: (value, _type, row) => `<button type="button" class="btnShowPermit inline-flex items-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 font-bold text-indigo-700 transition hover:bg-indigo-100" data-id="${escapeHtml(value)}" data-hash="${escapeHtml(row.detail_hash || '')}">${escapeHtml(value || '-')}</button>`
                    },
                    {
                        data: null,
                        render: (_value, _type, row) => {
                            const company = row.cpny_id || '-';
                            return row.site_name ? `${escapeHtml(company)}-${escapeHtml(row.site_name)}` : escapeHtml(company);
                        }
                    },
                    { data: 'category_name', defaultContent: '-' },
                    { data: 'perizinan_title', defaultContent: '-' },
                    { data: 'perizinan_descr', defaultContent: '-' },
                    { data: 'startdate', render: formatMonthYear },
                    { data: 'enddate', render: formatMonthYear },
                    { data: 'status', render: statusBadge },
                    { data: 'information', defaultContent: '-', orderable: false },
                    {
                        data: null, orderable: false, searchable: false, className: 'ba-select-col text-center',
                        render: (_value, _type, row) => {
                            if (!hasGaAccess || String(row.status || '').toUpperCase() !== 'C') return '';
                            const checked = selectedPermits.has(String(row.id)) ? 'checked' : '';
                            return `<input type="checkbox" class="baSelectCheckbox h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                data-id="${row.id}" data-perizinan-id="${escapeHtml(row.perizinan_id || '')}"
                                data-cpny="${escapeHtml(row.cpny_id || '')}" data-title="${escapeHtml(row.perizinan_title || '')}" ${checked}>`;
                        }
                    }
                ]
            });

            table.on('draw', function () {
                syncSelectAllCheckbox();
            });

            $('.status-filter').on('click', function (event) {
                event.preventDefault();
                activeFilter = $(this).data('filter');
                $('#tableTitle').text(titles[activeFilter] || titles.all);
                $('.status-card').removeClass('ring-2 ring-indigo-500');
                $(this).find('.status-card').addClass('ring-2 ring-indigo-500');
                const showBaTools = hasGaAccess && activeFilter === 'completed';
                table.columns('.ba-select-col').visible(showBaTools);
                $('#btnGenerateBA').toggleClass('hidden', !showBaTools);
                if (!showBaTools) {
                    selectedPermits.clear();
                    updateBaButtonState();
                    $('#baSelectAllCheckbox').prop('checked', false).prop('indeterminate', false);
                }
                table.ajax.reload();
            });

            $('.status-filter[data-filter="all"] .status-card').addClass('ring-2 ring-indigo-500');

            function updateExpiryMonths() {
                const selectedYear = $('#filterExpiryYear').val();
                const currentMonth = $('#filterExpiryMonth').val();
                const months = [...new Set(expiryPeriods
                    .filter(period => !selectedYear || String(period.year) === String(selectedYear))
                    .map(period => Number(period.month)))]
                    .filter(month => month >= 1 && month <= 12)
                    .sort((a, b) => a - b);
                const $month = $('#filterExpiryMonth').html('<option value="">All Expiry Months</option>');

                months.forEach(month => {
                    const monthName = new Intl.DateTimeFormat('en', { month: 'long' }).format(new Date(2000, month - 1, 1));
                    $month.append(new Option(monthName, month));
                });

                $month.val(months.includes(Number(currentMonth)) ? currentMonth : '');
            }

            updateExpiryMonths();
            $('#filterExpiryYear').on('change', function () {
                updateExpiryMonths();
                table.ajax.reload();
            });
            $('#filterExpiryMonth, #filterCategory, #filterSite').on('change', function () {
                table.ajax.reload();
            });
            $('#btnResetFilters').on('click', function () {
                $('#filterExpiryYear, #filterCategory, #filterSite').val('');
                updateExpiryMonths();
                $('#filterExpiryMonth').val('');
                table.ajax.reload();
            });

            function updateBaButtonState() {
                const count = selectedPermits.size;
                $('#baSelectedCount').text(count).toggleClass('hidden', count === 0);
            }

            function syncSelectAllCheckbox() {
                const $checkboxes = $('#perizinanTable tbody .baSelectCheckbox');
                const total = $checkboxes.length;
                const checkedCount = $checkboxes.filter(':checked').length;
                const $selectAll = $('#baSelectAllCheckbox');
                $selectAll.prop('checked', total > 0 && checkedCount === total);
                $selectAll.prop('indeterminate', checkedCount > 0 && checkedCount < total);
            }

            $('#perizinanTable tbody').on('change', '.baSelectCheckbox', function () {
                const $checkbox = $(this);
                const id = String($checkbox.data('id'));
                const cpny = String($checkbox.data('cpny') || '');

                if (this.checked) {
                    const existing = selectedPermits.values().next().value;
                    if (existing && existing.cpny_id !== cpny) {
                        this.checked = false;
                        Swal.fire('Different Company', `You can only select permits from the same company (${existing.cpny_id}) in one Berita Acara.`, 'warning');
                        return;
                    }
                    selectedPermits.set(id, {
                        id,
                        perizinan_id: String($checkbox.data('perizinan-id') || ''),
                        cpny_id: cpny,
                        title: String($checkbox.data('title') || '')
                    });
                } else {
                    selectedPermits.delete(id);
                }
                updateBaButtonState();
                syncSelectAllCheckbox();
            });

            $('#perizinanTable thead').on('change', '#baSelectAllCheckbox', function () {
                const $checkboxes = $('#perizinanTable tbody .baSelectCheckbox');

                if (!this.checked) {
                    $checkboxes.each(function () {
                        selectedPermits.delete(String($(this).data('id')));
                    });
                    $checkboxes.prop('checked', false);
                    updateBaButtonState();
                    return;
                }

                let targetCompany = selectedPermits.values().next().value?.cpny_id || null;
                let skipped = 0;

                $checkboxes.each(function () {
                    const $cb = $(this);
                    const id = String($cb.data('id'));
                    const cpny = String($cb.data('cpny') || '');
                    if (!targetCompany) targetCompany = cpny;

                    if (cpny !== targetCompany) {
                        $cb.prop('checked', false);
                        skipped++;
                        return;
                    }

                    $cb.prop('checked', true);
                    selectedPermits.set(id, {
                        id,
                        perizinan_id: String($cb.data('perizinan-id') || ''),
                        cpny_id: cpny,
                        title: String($cb.data('title') || '')
                    });
                });

                updateBaButtonState();
                syncSelectAllCheckbox();

                if (skipped > 0) {
                    Swal.fire('Some Permits Skipped', `${skipped} permit(s) from a different company were not selected. Only permits from ${targetCompany} were included.`, 'info');
                }
            });

            const $baModal = $('#baModal');

            function renderBaList() {
                const rows = Array.from(selectedPermits.values());
                $('#baListCount').text(rows.length);
                $('#baCompanyLabel').text(rows.length ? `Company: ${rows[0].cpny_id}` : '-');
                $('#baPermitList').html(rows.length ? rows.map(row => `
                    <div class="flex items-center justify-between gap-3 border-b px-4 py-2.5 text-sm last:border-b-0 dark:border-white/10" data-id="${escapeHtml(row.id)}">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(row.perizinan_id)}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">${escapeHtml(row.title || '-')}</p>
                        </div>
                        <button type="button" class="btnRemoveBaItem shrink-0 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400" data-id="${escapeHtml(row.id)}">Remove</button>
                    </div>`).join('') : '<div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">No permits selected.</div>');
            }

            $('#btnGenerateBA').on('click', function () {
                if (!selectedPermits.size) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Select Permits First',
                        text: 'Check the completed permits you want to include using the Select column, then click Generate Berita Acara again.'
                    });
                    return;
                }
                renderBaList();
                $('#baDokumenLainnya').val('');
                $('#baErrors').addClass('hidden').empty();
                $baModal.removeClass('hidden').addClass('flex');
            });

            $('#baPermitList').on('click', '.btnRemoveBaItem', function () {
                const id = String($(this).data('id'));
                selectedPermits.delete(id);
                updateBaButtonState();
                renderBaList();
                table.rows().invalidate('data').draw(false);
                if (!selectedPermits.size) closeBaModal();
            });

            function closeBaModal() {
                if ($('#btnDownloadBa').prop('disabled')) return;
                $baModal.addClass('hidden').removeClass('flex');
            }

            $('.btnCloseBa').on('click', closeBaModal);

            function setBaDownloading(saving) {
                $('#btnDownloadBa').prop('disabled', saving);
                $('#baSpinner').toggleClass('hidden', !saving);
                $('#baDownloadText').text(saving ? 'Generating...' : 'Download Word Document');
            }

            $('#btnDownloadBa').on('click', async function () {
                if (!selectedPermits.size || !generateBaUrl) return;
                setBaDownloading(true);
                $('#baErrors').addClass('hidden').empty();

                const formData = new FormData();
                Array.from(selectedPermits.keys()).forEach(id => formData.append('perizinan_ids[]', id));
                formData.append('dokumen_lainnya', $('#baDokumenLainnya').val() || '');

                try {
                    const response = await fetch(generateBaUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: formData
                    });

                    if (!response.ok) {
                        const errorBody = await response.json().catch(() => ({}));
                        const message = errorBody.message
                            || Object.values(errorBody.errors || {}).flat().join(' ')
                            || 'Failed to generate the Berita Acara document.';
                        throw new Error(message);
                    }

                    const blob = await response.blob();
                    const disposition = response.headers.get('Content-Disposition') || '';
                    const match = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
                    const fileName = match ? decodeURIComponent(match[1]) : 'Berita Acara Serah Terima Dokumen Perijinan.docx';

                    const blobUrl = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = blobUrl;
                    link.download = fileName;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    window.URL.revokeObjectURL(blobUrl);

                    closeBaModal();
                } catch (error) {
                    $('#baErrors').removeClass('hidden').text(error.message || 'Failed to generate the Berita Acara document.');
                } finally {
                    setBaDownloading(false);
                }
            });

            const $modal = $('#perizinanModal');
            const $detailModal = $('#permitDetailModal');
            const $activityModal = $('#activityModal');
            const baseUrl = @json(url('/perizinan'));
            const showPermitBaseUrl = @json(url('/showperizinan'));
            const departmentUrl = @json(route('perizinan.departments'));
            const siteUrl = @json(route('perizinan.sites'));
            const removeAttachmentBaseUrl = @json(url('/remove-attachment'));
            const csrfToken = @json(csrf_token());
            const attachmentListUrlTemplate = @json($attachmentListUrlTemplate);
            const activityAttachmentListUrlTemplate = @json($activityAttachmentListUrlTemplate);
            const initialPermitId = @json($openPermitId ?? null);

            $('#user_dept_approval, #user_dept_peminta').each(function () {
                $(this).select2({
                    placeholder: $(this).is('#user_dept_approval') ? 'Search user approval...' : 'Search user peminta dept...',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $modal
                });
            });

            $('.perizinan-select2').each(function () {
                $(this).select2({
                    placeholder: $(this).data('placeholder') || 'Select an option',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $modal
                });
            });

            const formatDateTime = (value) => {
                if (!value) return '-';
                const date = new Date(value);
                return Number.isNaN(date.getTime()) ? escapeHtml(value) : date.toLocaleString('en-GB');
            };

            function statusClass(status) {
                return ({
                    SUBMITTED: 'bg-violet-100 text-violet-700',
                    PROCESS: 'bg-blue-100 text-blue-700',
                    WAITING: 'bg-amber-100 text-amber-700',
                    REJECTED: 'bg-red-100 text-red-700',
                    CANCELLED: 'bg-gray-200 text-gray-700',
                    DONE: 'bg-emerald-100 text-emerald-700'
                })[(status || '').toUpperCase()] || 'bg-gray-100 text-gray-700';
            }

            function openActivityModal(permitId) {
                $('#activityForm')[0].reset();
                $('#activityPermitId').val(permitId);
                $('#activityErrors').addClass('hidden').empty();
                $activityModal.removeClass('hidden').addClass('flex');
            }

            function formatFileSize(bytes) {
                const size = Number(bytes || 0);
                if (!size) return '-';
                if (size < 1024) return `${size} B`;
                if (size < 1048576) return `${(size / 1024).toFixed(1)} KB`;
                return `${(size / 1048576).toFixed(1)} MB`;
            }

            function loadPermitAttachments(permitId) {
                const $tbody = $('#detailAttachments');
                $('#detailAttachmentCount').text('0');
                $tbody.html('<tr><td colspan="4" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">Loading attachments...</td></tr>');

                const listUrl = attachmentListUrlTemplate.replace('__REFNBR__', encodeURIComponent(permitId));
                $.get(listUrl)
                    .done(function (response) {
                        const rows = response.success ? (response.attachments || []) : [];
                        $('#detailAttachmentCount').text(rows.length);
                        if (!rows.length) {
                            $tbody.html('<tr><td colspan="4" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">No attachments found.</td></tr>');
                            return;
                        }

                        $tbody.html(rows.map(attachment => {
                            const baseName = attachment.name || attachment.display_name || attachment.filename || 'Attachment';
                            const extension = attachment.extention ? `.${attachment.extention}` : '';
                            const fileName = baseName.toLowerCase().endsWith(extension.toLowerCase()) ? baseName : `${baseName}${extension}`;
                            const fileLink = attachment.url
                                ? `<a href="${escapeHtml(attachment.url)}" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 hover:underline">📎 ${escapeHtml(fileName)}</a>`
                                : `<span>📎 ${escapeHtml(fileName)} <span class="text-xs text-red-500">(link unavailable)</span></span>`;
                            return `<tr class="border-t dark:border-gray-700">
                                <td class="px-3 py-2">${fileLink}</td>
                                <td class="px-3 py-2">${escapeHtml(attachment.created_user || attachment.created_by || '-')}</td>
                                <td class="px-3 py-2">${formatDateTime(attachment.created_at)}</td>
                                <td class="px-3 py-2 text-right">${formatFileSize(attachment.size)}</td>
                            </tr>`;
                        }).join(''));
                    })
                    .fail(function () {
                        $tbody.html('<tr><td colspan="4" class="px-3 py-6 text-center text-red-500">Failed to load attachments.</td></tr>');
                    });
            }

            function loadActivityAttachments(activity) {
                const $container = $(`#activityAttachments-${activity.id}`);
                if (!$container.length || !activity.attachment_refnbr || !activity.attachment_doctype) return;

                const listUrl = activityAttachmentListUrlTemplate
                    .replace('__DOCTYPE__', encodeURIComponent(activity.attachment_doctype))
                    .replace('__REFNBR__', encodeURIComponent(activity.attachment_refnbr));

                $.get(listUrl)
                    .done(function (response) {
                        const attachments = response.success ? (response.attachments || []) : [];
                        if (!attachments.length) {
                            $container.addClass('hidden').empty();
                            return;
                        }

                        $container.removeClass('hidden').html(`
                            <p class="mb-2 text-xs font-semibold text-gray-500 dark:text-gray-400">Attachments (${attachments.length})</p>
                            <div class="flex flex-wrap gap-2">
                                ${attachments.map(attachment => {
                                    const fileName = attachment.name || attachment.display_name || attachment.attachment_name || attachment.filename || 'Attachment';
                                    return attachment.url
                                        ? `<a href="${escapeHtml(attachment.url)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-950/40">&#128206; ${escapeHtml(fileName)}</a>`
                                        : `<span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2.5 py-1.5 text-xs dark:bg-gray-700">&#128206; ${escapeHtml(fileName)}</span>`;
                                }).join('')}
                            </div>`);
                    })
                    .fail(() => $container.addClass('hidden').empty());
            }

            function renderEditAttachments(rows) {
                const $list = $('#editAttachmentList');
                $('#editAttachmentCount').text(rows.length);

                if (!rows.length) {
                    $list.html('<div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">No existing attachments.</div>');
                    return;
                }

                $list.html(rows.map(attachment => {
                    const baseName = attachment.name || attachment.display_name || attachment.filename || 'Attachment';
                    const extension = attachment.extention ? `.${attachment.extention}` : '';
                    const fileName = baseName.toLowerCase().endsWith(extension.toLowerCase()) ? baseName : `${baseName}${extension}`;
                    const nameHtml = attachment.url
                        ? `<a href="${escapeHtml(attachment.url)}" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 hover:underline">📎 ${escapeHtml(fileName)}</a>`
                        : `<span>📎 ${escapeHtml(fileName)}</span>`;

                    return `<div class="attachment-row flex items-center justify-between gap-3 border-b px-4 py-3 last:border-b-0 dark:border-gray-700" data-id="${escapeHtml(attachment.id)}">
                        <div class="min-w-0">
                            <div class="truncate">${nameHtml}</div>
                            <p class="mt-1 text-xs text-gray-400">${escapeHtml(attachment.created_user || attachment.created_by || '-')} · ${formatDateTime(attachment.created_at)} · ${formatFileSize(attachment.size)}</p>
                        </div>
                        <button type="button" class="removeAttachment2 inline-flex shrink-0 items-center gap-1 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-100" title="Remove attachment">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                            </svg>
                        </button>
                    </div>`;
                }).join(''));
            }

            function loadEditAttachments(permitId) {
                $('#editAttachmentSection').removeClass('hidden');
                $('#editAttachmentCount').text('0');
                $('#editAttachmentList').html('<div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">Loading attachments...</div>');
                const listUrl = attachmentListUrlTemplate.replace('__REFNBR__', encodeURIComponent(permitId));

                $.get(listUrl)
                    .done(response => renderEditAttachments(response.success ? (response.attachments || []) : []))
                    .fail(() => $('#editAttachmentList').html('<div class="p-4 text-center text-sm text-red-500">Failed to load attachments.</div>'));
            }

            function closeActivityModal() {
                if ($('#btnSaveActivity').prop('disabled')) return;
                $activityModal.addClass('hidden').removeClass('flex');
            }

            function activateDetailTab(tab) {
                $('.detail-tab-panel').addClass('hidden');
                $(`#detailTab${tab === 'items' ? 'Items' : 'Tracking'}`).removeClass('hidden');
                $('.detail-tab-btn')
                    .removeClass('border-indigo-600 text-indigo-600')
                    .addClass('border-transparent text-gray-500');
                $(`.detail-tab-btn[data-detail-tab="${tab}"]`)
                    .removeClass('border-transparent text-gray-500')
                    .addClass('border-indigo-600 text-indigo-600');
            }

            function showDetailItemRow(item = {}) {
                return `<tr class="show-detail-row border-t dark:border-gray-700">
                    <td class="p-2">
                        <textarea rows="2" class="show-item-name w-full rounded-lg border px-3 py-2" maxlength="5000" required>${escapeHtml(item.item_perizinan || '')}</textarea>
                    </td>
                    <td class="p-2">
                        <input type="number" class="show-item-qty w-full rounded-lg border px-3 py-2 text-right" value="${escapeHtml(item.qty_perizinan || 1)}" min="0.01" step="0.01" required>
                    </td>
                    <td class="p-2 text-center">
                        <button type="button" class="btnRemoveShowItem inline-flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-red-600 transition hover:bg-red-100 dark:bg-red-950/40 dark:text-red-400" title="Remove permit item" aria-label="Remove permit item">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>
                            </svg>
                        </button>
                    </td>
                </tr>`;
            }

            async function showPermit(permitId) {
                const response = await $.get(`${baseUrl}/${encodeURIComponent(permitId)}`);
                const permit = response.data;
                $('#detailPermitId').text(permit.perizinan_id || '-');
                $('#detailTitle').text(permit.perizinan_title || '-');
                const permitStatus = permitStatusConfig(permit.status);
                $('#detailStatus')
                    .attr('class', `rounded-full px-3 py-1 text-xs font-bold ${permitStatus.color}`)
                    .text(permitStatus.label);
                $('#detailDate').text(formatDate(permit.perizinan_date));
                $('#detailCategory').text(permit.category?.perizinancategory_descr || permit.perizinan_category || '-');
                $('#detailCompany').text(permit.cpny_id || '-');
                $('#detailSite').text(permit.site?.site_name || permit.site_id || '-');
                $('#detailDepartment').text(permit.department?.department_name || permit.department_fin_id || '-');
                $('#detailRequester').text(permit.user_peminta || '-');
                $('#detailStartDate').text(formatLongDateId(permit.startdate));
                $('#detailEndDate').text(permit.expired_date ? formatLongDateId(permit.enddate) : 'No expiration date');
                $('#detailIssueDate').text(formatLongDateId(permit.issue_date));
                $('#detailHandlingMethod').text(permit.application_handling_method
                    ? permit.application_handling_method.charAt(0).toUpperCase() + permit.application_handling_method.slice(1).toLowerCase()
                    : '-');
                $('#detailIssuingAuthority').text(permit.issuing_authority || '-');
                $('#detailSubmissionChannel').text(permit.submission_channel || '-');
                $('#detailLegalContract').text(permit.no_kontrak_legal || '-');
                if (permit.sppbjktid && permit.sppbjkt_url) {
                    $('#detailSppbjktId').html(`
                        <a href="${escapeHtml(permit.sppbjkt_url)}" target="_blank" rel="noopener noreferrer"
                            class="font-semibold text-indigo-600 hover:text-indigo-800 hover:underline dark:text-indigo-400">
                            ${escapeHtml(permit.sppbjktid)}
                            <span aria-hidden="true">&#8599;</span>
                        </a>`);
                } else {
                    $('#detailSppbjktId').text(permit.sppbjktid || '-');
                }
                if (permit.csid && permit.cs_url) {
                    $('#detailCsId').html(`
                        <a href="${escapeHtml(permit.cs_url)}" target="_blank" rel="noopener noreferrer"
                            class="font-semibold text-indigo-600 hover:text-indigo-800 hover:underline dark:text-indigo-400">
                            ${escapeHtml(permit.csid)}
                            <span aria-hidden="true">&#8599;</span>
                        </a>`);
                } else {
                    $('#detailCsId').text(permit.csid || '-');
                }
                if (permit.prev_perizinan_id && permit.prev_perizinan_url) {
                    $('#detailPrevPermitId').html(`
                        <a href="${escapeHtml(permit.prev_perizinan_url)}" target="_blank" rel="noopener noreferrer"
                            class="font-semibold text-indigo-600 hover:text-indigo-800 hover:underline dark:text-indigo-400">
                            ${escapeHtml(permit.prev_perizinan_id)}
                            <span aria-hidden="true">&#8599;</span>
                        </a>`);
                } else {
                    $('#detailPrevPermitId').text(permit.prev_perizinan_id || '-');
                }
                $('#detailApprovers').text((permit.user_dept_approval || '').split(',').filter(Boolean).join(', ') || '-');
                $('#detailDeptRequesters').text((permit.user_dept_peminta || '').split(',').filter(Boolean).join(', ') || '-');
                $('#detailDescription').text(permit.perizinan_descr || '-');
                $('#btnDetailAction')
                    .data('id', permit.perizinan_id)
                    .toggleClass('hidden', !hasGaAccess || String(permit.status || '').toUpperCase() !== 'P');
                $('#btnSaveShowItems').data('id', permit.perizinan_id);
                loadPermitAttachments(permit.perizinan_id);

                const items = permit.details || [];
                const canEditPermitItems = hasUserPermitAccess && String(permit.status || '').toUpperCase() !== 'C';
                $('#showItemsEditToolbar, #showItemsActionHeader').toggleClass('hidden', !canEditPermitItems);
                const totalItemQty = items.reduce((total, item) => total + Number(item.qty_perizinan || 0), 0);
                $('#detailItemTotal').text(new Intl.NumberFormat('en-US', {
                    maximumFractionDigits: 2
                }).format(totalItemQty));
                if (canEditPermitItems) {
                    $('#detailItems').html((items.length ? items : [{}]).map(showDetailItemRow).join(''));
                } else {
                    $('#detailItems').html(items.length ? items.map(item => `
                        <tr class="border-t dark:border-gray-700">
                            <td class="px-3 py-2 whitespace-pre-wrap break-words">${escapeHtml(item.item_perizinan || '-')}</td>
                            <td class="px-3 py-2 text-right">${escapeHtml(item.qty_perizinan ?? '-')}</td>
                        </tr>`).join('') : '<tr><td colspan="2" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">No permit items.</td></tr>');
                }

                const activities = permit.activities || [];
                $('#activityTimeline').html(activities.length ? activities.map(activity => {
                    const status = (activity.status_pekerjaan || '-').toUpperCase();
                    return `<div class="relative border-l-2 border-gray-200 pb-2 pl-6 dark:border-gray-600">
                        <span class="absolute -left-2.5 top-0 h-5 w-5 rounded-full bg-indigo-500 ring-4 ring-white dark:ring-gray-800"></span>
                        <div class="rounded-lg border p-4 dark:border-gray-700">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-semibold">${escapeHtml(activity.response_descr || '-')}</p>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold ${statusClass(status)}">${escapeHtml(status)}</span>
                            </div>
                            <p class="mt-2 text-xs text-gray-400">${escapeHtml(activity.pic_perizinan || '-')} · ${formatDateTime(activity.response_date)}</p>
                            <div id="activityAttachments-${escapeHtml(activity.id)}" class="mt-3 hidden border-t pt-3 dark:border-gray-700"></div>
                        </div>
                    </div>`;
                }).join('') : '<div class="rounded-lg border border-dashed p-8 text-center text-sm text-gray-500 dark:text-gray-400">No tracking activity yet.</div>');

                activities.forEach(loadActivityAttachments);
                activateDetailTab('tracking');

                $detailModal.removeClass('hidden').addClass('flex');
                $('body').addClass('overflow-hidden');
            }

            function addDetailRow(detail = {}) {
                $('#detailRows').append(`
                    <tr class="detail-row transition hover:bg-slate-50/60 dark:hover:bg-white/[0.02]">
                        <td class="detail-row-no px-3 py-2 text-sm font-medium text-slate-400 dark:text-slate-500"></td>
                        <td class="p-2">
                            <textarea name="item_perizinan[]" rows="2" placeholder="e.g. Business Operation License"
                                class="min-h-11 w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500"
                                maxlength="5000" required>${escapeHtml(detail.item_perizinan || '')}</textarea>
                        </td>
                        <td class="p-2">
                            <input type="number" name="qty_perizinan[]" value="${escapeHtml(detail.qty_perizinan || 1)}"
                                class="h-11 w-full rounded-lg border border-slate-200 bg-white px-4 text-center text-sm text-slate-700 transition focus:border-slate-400 focus:ring-0 dark:border-white/10 dark:bg-[#0b1220] dark:text-slate-100 dark:focus:border-blue-500"
                                min="0.01" step="0.01" required>
                        </td>
                        <td class="p-2 text-center">
                            <button type="button" class="btnRemoveRow inline-flex h-11 w-11 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600 dark:text-slate-500 dark:hover:bg-red-500/10 dark:hover:text-red-400" title="Remove permit item" aria-label="Remove permit item">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/>
                                    <path d="M8 6V4h8v2"/>
                                    <path d="M19 6l-1 14H6L5 6"/>
                                    <path d="M10 11v5M14 11v5"/>
                                </svg>
                            </button>
                        </td>
                    </tr>`);
                renumberDetailRows();
            }

            function renumberDetailRows() {
                $('.detail-row .detail-row-no').each(function (i) {
                    $(this).text(i + 1);
                });
            }

            function setSaving(saving) {
                $('#btnSave').prop('disabled', saving).toggleClass('opacity-60', saving);
                $('#saveSpinner').toggleClass('hidden', !saving);
                $('#saveText').text(saving ? 'Submitting...' : 'Submit');
            }

            function syncExpiryField() {
                const hasExpiry = $('#expired_date').is(':checked');
                $('#enddate').prop('disabled', !hasExpiry).prop('required', hasExpiry);
                $('#noExpiryHint').toggleClass('hidden', hasExpiry);
                if (!hasExpiry) $('#enddate').val('');
            }

            let perizinanModalAnimating = false;

            function openModal() {
                if ($modal.hasClass('flex') || perizinanModalAnimating) return;
                perizinanModalAnimating = true;
                $modal.removeClass('hidden').addClass('flex');
                $('body').addClass('overflow-hidden');
                requestAnimationFrame(() => {
                    $modal.find('.modal-panel')
                        .removeClass('opacity-0 translate-y-4 scale-[0.98]')
                        .addClass('opacity-100 translate-y-0 scale-100');
                    $modal.find('.modal-backdrop')
                        .removeClass('opacity-0')
                        .addClass('opacity-100');
                    setTimeout(() => { perizinanModalAnimating = false; }, 220);
                });
            }

            function closeModal() {
                if ($('#btnSave').prop('disabled') || perizinanModalAnimating) return;
                perizinanModalAnimating = true;
                $modal.find('.modal-backdrop')
                    .removeClass('opacity-100')
                    .addClass('opacity-0');
                $modal.find('.modal-panel')
                    .removeClass('opacity-100 translate-y-0 scale-100')
                    .addClass('opacity-0 translate-y-4 scale-[0.98]');
                setTimeout(() => {
                    $modal.addClass('hidden').removeClass('flex');
                    $('body').removeClass('overflow-hidden');
                    perizinanModalAnimating = false;
                }, 200);
            }

            async function loadDepartments(companyId, selected = '') {
                const $department = $('#departementid');
                $department.prop('disabled', true).html('<option value="">Loading...</option>').trigger('change.select2');
                if (!companyId) {
                    $department.html('<option value="">Select Company first</option>').trigger('change.select2');
                    return;
                }
                const rows = await $.get(departmentUrl, { cpny_id: companyId });
                $department.html('<option value="">Select Department</option>');
                rows.forEach(row => $department.append(new Option(row.department_name, row.department_fin_id)));
                $department.prop('disabled', false).val(selected).trigger('change.select2');
            }

            async function loadSites(companyId, selected = '') {
                const $site = $('#site_id');
                $site.prop('disabled', true).html('<option value="">Loading...</option>').trigger('change.select2');
                if (!companyId) {
                    $site.html('<option value="">Select Company first</option>').trigger('change.select2');
                    return;
                }
                const rows = await $.get(siteUrl, { cpny_id: companyId });
                $site.html('<option value="">Select Site</option>');
                rows.forEach(row => $site.append(new Option(row.site_name, row.siteid)));
                $site.prop('disabled', false).val(selected).trigger('change.select2');
            }

            function resetForm() {
                $('#perizinanForm')[0].reset();
                $('#user_dept_approval, #user_dept_peminta').val(null).trigger('change');
                $('#cpnyid, #perizinan_category, #application_handling_method').val('').trigger('change.select2');
                $('#expired_date').prop('checked', true);
                $('#reminder_days_before_end').val('90');
                syncExpiryField();
                $('#editPerizinanId').val('');
                $('#modalTitle').text('Create Permit');
                $('#editAttachmentSection').addClass('hidden');
                $('#editAttachmentList').empty();
                $('#editAttachmentCount').text('0');
                $('#site_id').prop('disabled', true).html('<option value="">Select Company first</option>').trigger('change.select2');
                $('#departementid').prop('disabled', true).html('<option value="">Select Company first</option>').trigger('change.select2');
                $('#detailRows').empty();
                $('#formErrors').addClass('hidden').empty();
                addDetailRow();
            }

            $('#btnCreatePerizinan').on('click', function () {
                resetForm();
                openModal();
            });
            $('.btnCloseModal').on('click', closeModal);
            $('#cpnyid').on('change', function () {
                loadSites(this.value);
                loadDepartments(this.value);
            });
            $('#expired_date').on('change', syncExpiryField);
            $('#btnAddRow').on('click', () => addDetailRow());
            $(document).on('click', '.btnRemoveRow', function () {
                if ($('.detail-row').length === 1) {
                    $(this).closest('tr').find('input').val('');
                    return;
                }
                $(this).closest('tr').remove();
                renumberDetailRows();
            });

            $('#btnAddShowItem').on('click', function () {
                $('#detailItems').append(showDetailItemRow());
            });
            $(document).on('click', '.btnRemoveShowItem', function () {
                if ($('.show-detail-row').length === 1) {
                    Swal.fire('Required', 'At least one permit item is required.', 'warning');
                    return;
                }
                $(this).closest('.show-detail-row').remove();
            });
            $('#btnSaveShowItems').on('click', async function () {
                const permitId = $(this).data('id');
                const items = $('.show-item-name').map((_, input) => $(input).val().trim()).get();
                const quantities = $('.show-item-qty').map((_, input) => $(input).val()).get();

                if (!permitId || !items.length || items.some(item => !item) || quantities.some(qty => !qty || Number(qty) <= 0)) {
                    Swal.fire('Validation', 'Complete every permit item and enter a quantity greater than zero.', 'warning');
                    return;
                }

                const confirmation = await Swal.fire({
                    icon: 'question',
                    title: 'Save permit items?',
                    text: 'The current permit item list will be updated.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save',
                    cancelButtonText: 'Cancel'
                });
                if (!confirmation.isConfirmed) return;

                const $button = $(this);
                $button.prop('disabled', true).addClass('opacity-60');
                $('#showItemsSpinner').removeClass('hidden');

                try {
                    const response = await $.ajax({
                        url: `${baseUrl}/${encodeURIComponent(permitId)}/details`,
                        method: 'PUT',
                        data: {
                            _token: csrfToken,
                            item_perizinan: items,
                            qty_perizinan: quantities
                        }
                    });
                    await showPermit(permitId);
                    activateDetailTab('items');
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 1300, showConfirmButton: false });
                } catch (error) {
                    const errors = error.responseJSON?.errors;
                    const message = errors ? Object.values(errors).flat()[0] : (error.responseJSON?.message || 'Failed to update permit items.');
                    Swal.fire('Error', message, 'error');
                } finally {
                    $button.prop('disabled', false).removeClass('opacity-60');
                    $('#showItemsSpinner').addClass('hidden');
                }
            });

            $(document).on('click', '.removeAttachment2', async function () {
                const $btn = $(this);
                const $row = $btn.closest('.attachment-row');
                const attachmentId = $row.data('id');

                if (!attachmentId) {
                    Swal.fire('Error', 'Attachment ID was not found.', 'error');
                    return;
                }

                const confirmation = await Swal.fire({
                    icon: 'warning',
                    title: 'Remove attachment?',
                    text: 'This attachment will be removed from the permit.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove it',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#dc2626',
                    reverseButtons: true
                });

                if (!confirmation.isConfirmed) return;

                const originalHtml = $btn.html();
                $btn.prop('disabled', true).html(`
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                    </svg>
                    Removing...
                `);

                $.ajax({
                    url: `${removeAttachmentBaseUrl}/${attachmentId}`,
                    type: 'POST',
                    data: {
                        _method: 'PUT',
                        _token: csrfToken
                    }
                }).done(function (response) {
                    if (response && response.success) {
                        $row.slideUp(180, function () {
                            $(this).remove();
                            const remaining = $('#editAttachmentList .attachment-row').length;
                            $('#editAttachmentCount').text(remaining);
                            if (!remaining) {
                                $('#editAttachmentList').html('<div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">No existing attachments.</div>');
                            }
                        });
                        Swal.fire({
                            icon: 'success',
                            title: 'Removed',
                            text: 'Attachment removed successfully.',
                            timer: 1200,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Error', response?.message || 'Failed to remove attachment.', 'error');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                }).fail(function (xhr) {
                    Swal.fire(
                        'Error',
                        xhr.responseJSON?.message || xhr.responseJSON?.error || 'Unable to remove attachment.',
                        'error'
                    );
                    console.error(xhr.responseText);
                    $btn.prop('disabled', false).html(originalHtml);
                });
            });

            $(document).on('click', '.btnShowPermit', async function () {
                try {
                    const hash = $(this).data('hash');
                    await showPermit($(this).data('id'));
                    if (hash) {
                        window.history.replaceState({}, '', `${showPermitBaseUrl}/${encodeURIComponent(hash)}`);
                    }
                } catch (error) {
                    Swal.fire('Error', error.responseJSON?.message || 'Failed to load permit details.', 'error');
                }
            });

            $(document).on('click', '.btnActivity', function () {
                openActivityModal($(this).data('id'));
            });
            $('#btnDetailAction').on('click', function () {
                openActivityModal($(this).data('id'));
            });
            $('.btnCloseDetail').on('click', function () {
                $detailModal.addClass('hidden').removeClass('flex');
                $('body').removeClass('overflow-hidden');
                window.history.replaceState({}, '', baseUrl);
            });
            $('.btnCloseActivity').on('click', closeActivityModal);
            $(document).on('click', '.detail-tab-btn', function () {
                activateDetailTab($(this).data('detail-tab'));
            });

            $('#activityForm').on('submit', function (event) {
                event.preventDefault();
                const permitId = $('#activityPermitId').val();
                const formData = new FormData(this);
                const $button = $('#btnSaveActivity');
                $button.prop('disabled', true).addClass('opacity-60');
                $('#activitySpinner').removeClass('hidden');
                $('#activityErrors').addClass('hidden').empty();

                $.ajax({
                    url: `${baseUrl}/${encodeURIComponent(permitId)}/activities`,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: async function (response) {
                        $activityModal.addClass('hidden').removeClass('flex');
                        table.ajax.reload(null, false);
                        await showPermit(permitId);
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 1300, showConfirmButton: false });
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        const messages = errors ? Object.values(errors).flat() : [xhr.responseJSON?.message || 'Failed to save activity.'];
                        $('#activityErrors').removeClass('hidden').html(messages.map(message => `<div>• ${escapeHtml(message)}</div>`).join(''));
                        Swal.fire('Error', messages[0], 'error');
                    },
                    complete: function () {
                        $button.prop('disabled', false).removeClass('opacity-60');
                        $('#activitySpinner').addClass('hidden');
                    }
                });
            });

            async function openEditPermit(id) {
                resetForm();
                setSaving(true);
                try {
                    const response = await $.get(`${baseUrl}/${encodeURIComponent(id)}/edit`);
                    const data = response.data;
                    $('#editPerizinanId').val(data.perizinan_id);
                    $('#modalTitle').text(`Edit Permit - ${data.perizinan_id}`);
                    loadEditAttachments(data.perizinan_id);
                    $('#cpnyid').val(data.cpny_id).trigger('change.select2');
                    await Promise.all([
                        loadSites(data.cpny_id, data.site_id),
                        loadDepartments(data.cpny_id, data.department_fin_id)
                    ]);
                    $('#perizinan_category').val(data.perizinan_category).trigger('change.select2');
                    $('#perizinan_title').val(data.perizinan_title);
                    $('#perizinan_descr').val(data.perizinan_descr);
                    $('#startdate').val((data.startdate || '').substring(0, 10));
                    $('#expired_date').prop('checked', Boolean(data.expired_date));
                    syncExpiryField();
                    $('#enddate').val((data.enddate || '').substring(0, 10));
                    $('#reminder_days_before_end').val(String(data.reminder_days_before_end || 90));
                    $('#application_handling_method').val(data.application_handling_method || '').trigger('change.select2');
                    $('#issuing_authority').val(data.issuing_authority || '');
                    $('#submission_channel').val(data.submission_channel || '');
                    $('#no_kontrak_legal').val(data.no_kontrak_legal || '');
                    $('#issue_date').val((data.issue_date || '').substring(0, 10));
                    $('#user_dept_approval').val((data.user_dept_approval || '').split(',').filter(Boolean)).trigger('change');
                    $('#user_dept_peminta').val((data.user_dept_peminta || '').split(',').filter(Boolean)).trigger('change');
                    $('#sppbjktid').val(data.sppbjktid || '');
                    $('#csid').val(data.csid || '');
                    $('#detailRows').empty();
                    (response.details.length ? response.details : [{}]).forEach(addDetailRow);
                    openModal();
                } catch (error) {
                    Swal.fire('Error', error.responseJSON?.message || 'Failed to load permit data.', 'error');
                } finally {
                    setSaving(false);
                }
            }

            $(document).on('click', '.btnEdit', function () {
                openEditPermit($(this).data('id'));
            });

            $(document).on('click', '.btnRenew', async function () {
                const $button = $(this);
                const permitId = $button.data('id');
                const confirmation = await Swal.fire({
                    icon: 'question',
                    title: 'Renew this permit?',
                    html: `A new Permit ID will be created from <b>${escapeHtml(permitId)}</b>.<br>Start Date and End Date must be completed in the edit form.`,
                    showCancelButton: true,
                    confirmButtonText: 'Yes, create renewal',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#059669',
                    reverseButtons: true
                });

                if (!confirmation.isConfirmed) return;

                $button.prop('disabled', true).addClass('opacity-60');
                Swal.fire({
                    title: 'Creating renewal...',
                    text: 'Please wait.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const response = await $.ajax({
                        url: `${baseUrl}/${encodeURIComponent(permitId)}/renew`,
                        method: 'POST',
                        data: { _token: csrfToken }
                    });

                    table.ajax.reload(null, false);
                    await Swal.fire({
                        icon: 'success',
                        title: 'Renewal Created',
                        html: `New Permit ID: <b>${escapeHtml(response.perizinan_id)}</b>`,
                        confirmButtonText: 'Continue to Edit'
                    });
                    await openEditPermit(response.perizinan_id);
                } catch (error) {
                    Swal.fire('Error', error.responseJSON?.error || error.responseJSON?.message || 'Failed to create permit renewal.', 'error');
                } finally {
                    $button.prop('disabled', false).removeClass('opacity-60');
                }
            });

            $('#perizinanForm').on('submit', function (event) {
                event.preventDefault();
                const id = $('#editPerizinanId').val();
                const formData = new FormData(this);
                if (id) formData.append('_method', 'PUT');
                setSaving(true);
                $('#formErrors').addClass('hidden').empty();

                $.ajax({
                    url: id ? `${baseUrl}/${encodeURIComponent(id)}` : baseUrl,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 1400, showConfirmButton: false })
                            .then(() => window.location.href = response.redirect || baseUrl);
                    },
                    error: function (xhr) {
                        setSaving(false);
                        const errors = xhr.responseJSON?.errors;
                        const messages = errors ? Object.values(errors).flat() : [xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to save data.'];
                        $('#formErrors').removeClass('hidden').html(messages.map(message => `<div>• ${escapeHtml(message)}</div>`).join(''));
                        Swal.fire('Error', messages[0], 'error');
                    }
                });
            });

            if (initialPermitId) {
                showPermit(initialPermitId).catch(function (error) {
                    Swal.fire('Error', error.responseJSON?.message || 'Failed to open permit details.', 'error');
                });
            }
        });
    </script>
</x-app-layout>
