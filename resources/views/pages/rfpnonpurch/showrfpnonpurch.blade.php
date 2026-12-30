<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'RFP Non Purchase', 'url' => route('rfpnonpurch')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions
                :status="$rfpnonpurch->status"
                :is-approver="$isApprover"
                :has-blocking-im="$hasBlockingIM"
                :im-blocking-id="$rfpnonpurch->imbudgetid ?? null"
                :im-blocking-status="$rfpnonpurch->status_imbudget ?? null"
                :edit-url="url('/editrfpnonpurch/' . $hash)"
            />
        </x-breadcrumb>

         <div class="flex w-full flex-col gap-4 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-col">
             <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">

                {{-- LEFT CARD --}}
                <div class="flex flex-1 flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800 xl:col-span-3">
                    <header class="sticky top-0 z-10 flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                        <h1 class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                            <span class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">
                                ID
                            </span>
                            {{ $rfpnonpurch->rfpnonpurchaseid }}
                        </h1>

                        @php
                            $statusText = match ($rfpnonpurch->status) {
                                'D' => 'Revise / Draft',
                                'P' => 'On Progress',
                                'C' => 'Completed',
                                'X' => 'Cancelled',
                                'R' => 'Rejected',
                                default => 'Unknown',
                            };

                            $statusClasses = match ($rfpnonpurch->status) {
                                'D' => 'bg-blue-100 text-blue-700 dark:bg-blue-800/30 dark:text-blue-300',
                                'P' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800/30 dark:text-yellow-300',
                                'C' => 'bg-green-100 text-green-700 dark:bg-green-800/30 dark:text-green-300',
                                'X', 'R' => 'bg-red-100 text-red-700 dark:bg-red-800/30 dark:text-red-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800/30 dark:text-gray-300',
                            };
                        @endphp

                        <div class="flex items-center gap-3">

                            <span id="xstatus"
                                class="{{ $statusClasses }} inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold">
                                {{ $statusText }}
                            </span>

                            <a href="{{ url('/pdf_rfpnonpurch') }}/{{ $hash }}" target="_blank">
                                    <button
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-indigo-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Print PDF
                                </button>
                            </a>

                        </div>
                    </header>

                    <div class="flex flex-1 flex-col overflow-y-auto px-4 py-2">
                        @php
                            $row = 'flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3';
                            $label = 'flex items-center gap-2 text-gray-500 sm:min-w-40';
                            $value = 'break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1';

                            $isRCA = strtoupper($rfpnonpurch->rfpnonpurchase_type ?? '') === 'RCA';

                            $amountRequest = is_numeric($rfpnonpurch->amountrequestpayment ?? null)
                                ? 'Rp ' . number_format((float) $rfpnonpurch->amountrequestpayment, 2, ',', '.')
                                : '-';

                            $amountPayment = is_numeric($rfpnonpurch->amountpayment ?? null)
                                ? 'Rp ' . number_format((float) $rfpnonpurch->amountpayment, 2, ',', '.')
                                : '-';

                            $amountPenyelesaian = is_numeric($rfpnonpurch->amountpenyelesaian ?? null)
                                ? 'Rp ' . number_format((float) $rfpnonpurch->amountpenyelesaian, 2, ',', '.')
                                : '-';

                            $imbudgetLink = '-';

                            if (!empty($rfpnonpurch->imbudgetid)) {
                                if (!empty($imbudgetUrl)) {
                                    $imbudgetLink =
                                        '<a href="' . e($imbudgetUrl) . '" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                            . e($rfpnonpurch->imbudgetid) .
                                        '</a>';
                                } else {
                                    $imbudgetLink = e($rfpnonpurch->imbudgetid);
                                }
                            }

                            $fields = [
                                ['label' => 'Company', 'value' => $rfpnonpurch->cpny_id ?: '-'],
                                ['label' => 'Department', 'value' => $rfpnonpurch->department_id ?: '-'],
                                ['label' => 'Document Date', 'value' => $rfpnonpurch->rfpnonpurchasedate ? \Carbon\Carbon::parse($rfpnonpurch->rfpnonpurchasedate)->format('d M Y') : '-'],
                                ['label' => 'Tanggal Diperlukan', 'value' => $rfpnonpurch->datediperlukan ? \Carbon\Carbon::parse($rfpnonpurch->datediperlukan)->format('d M Y') : '-'],
                                ['label' => 'Created User', 'value' => optional($rfpnonpurch->creator)->name ?: $rfpnonpurch->created_by ?: '-'],
                                ['label' => 'Request By', 'value' => $rfpnonpurch->user_peminta ?: '-'],
                                ['label' => 'Type Payment', 'value' => $rfpnonpurch->rfpnonpurchase_type ?: '-'],
                                ['label' => 'Business Unit', 'value' => $rfpnonpurch->business_unit_name ?: ($rfpnonpurch->business_unit_id ?: '-')],
                                ['label' => 'Group Biaya', 'value' => $rfpnonpurch->groupbiaya_descr ?: '-'],
                                ['label' => 'Please Pay To', 'value' => $rfpnonpurch->pleasepayto ?: '-'],
                                ['label' => 'Amount Request Payment', 'value' => $amountRequest],
                            ];

                            if (!empty($rfpnonpurch->imbudgetid)) {
                                $fields[] = [
                                    'label' => 'IM Budget ID',
                                    'value' => $imbudgetLink,
                                    'is_raw' => true,
                                ];
                            }

                            if ($isRCA) {
                                $fields[] = [
                                    'label' => 'Tanggal Realisasi',
                                    'value' => $rfpnonpurch->datepenyelesaian
                                        ? \Carbon\Carbon::parse($rfpnonpurch->datepenyelesaian)->format('d M Y')
                                        : '-',
                                ];

                                $fields[] = [
                                    'label' => 'Amount Penyelesaian',
                                    'value' => $amountPenyelesaian,
                                ];
                            }

                            if (!empty($rfpnonpurch->paymenttype)) {
                                $fields[] = ['label' => 'Payment Type', 'value' => $rfpnonpurch->paymenttype];
                            }

                            // if (!empty($rfpnonpurch->amountpayment)) {
                            //     $fields[] = ['label' => 'Amount Payment', 'value' => $amountPayment];
                            // }
                        @endphp

                        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
                            @foreach ($fields as $f)
                                <div class="{{ $row }}">
                                    <div class="{{ $label }}">
                                        <span>{{ $f['label'] }}</span>
                                    </div>
                                    <span class="{{ $value }}">{!! $f['value'] !!}</span>
                                </div>
                            @endforeach
                        </div>

                        @if (!$isRCA)
                            <div class="col-span-2 mt-2 flex flex-col gap-2 rounded-md bg-gray-50 p-3 dark:bg-gray-700">
                                <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400">
                                    <span class="text-base font-medium">Keperluan</span>
                                </div>
                                <span class="whitespace-pre-line break-words text-base font-medium text-gray-900 dark:text-gray-300">
                                    {{ $rfpnonpurch->keperluan ?: '-' }}
                                </span>
                            </div>
                        @endif

                        @if ($deposit)
                            <div class="col-span-2 mt-4 rounded-md bg-blue-50 p-3 dark:bg-gray-700">
                                <div class="mb-3">
                                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">
                                        Deposit Information
                                    </h3>
                                </div>

                                @php
                                    $depositFields = [
                                        ['label' => 'Customer Name', 'value' => $deposit->customername ?: '-'],
                                        ['label' => 'Store Name', 'value' => $deposit->storename ?: '-'],
                                        ['label' => 'Unit ID', 'value' => $deposit->unitid ?: '-'],
                                        ['label' => 'Transfer To', 'value' => $deposit->transferto ?: '-'],
                                        ['label' => 'Bank Name', 'value' => $deposit->bankname ?: '-'],
                                        ['label' => 'Bank Account', 'value' => $deposit->bankacct ?: '-'],
                                    ];
                                @endphp

                                <div class="grid grid-cols-1 gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                                    @foreach ($depositFields as $f)
                                        <div class="{{ $row }}">
                                            <div class="{{ $label }}">
                                                <span>{{ $f['label'] }}</span>
                                            </div>

                                            <span class="{{ $value }}">
                                                {{ $f['value'] }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @php
                            $hasBudgetDetail = $details->contains(function ($d) {
                                return trim((string) ($d->budget_department_fin_id ?? '')) !== ''
                                    || trim((string) ($d->budget_account_id ?? '')) !== ''
                                    || trim((string) ($d->budget_activity_id ?? '')) !== ''
                                    || trim((string) ($d->budget_activity_descr ?? '')) !== '';
                            });
                        @endphp

                        @if (in_array(strtoupper((string) $rfpnonpurch->rfpnonpurchase_type), ['RFP', 'RCA']))
                            <div class="col-span-2 mt-4 rounded-md bg-gray-50 p-3 dark:bg-gray-700">

                                @if (!$isRCA)
                                    <div class="mb-3 flex items-center justify-between">
                                        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">
                                            Detail RFP Non Purchase
                                        </h3>
                                    </div>
                                @endif

                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-160 table-fixed text-sm">
                                        <colgroup>
                                            @if (!$isRCA)
                                                <col class="w-[50px]">
                                            @endif

                                            <col class="{{ $hasBudgetDetail ? ($isRCA ? 'w-[28%]' : 'w-[30%]') : 'w-auto' }}">
                                            @if ($hasBudgetDetail)
                                                <col class="w-70">
                                            @endif
                                            <col class="w-35">
                                            <col class="w-32">
                                            <col class="w-35">
                                        </colgroup>

                                        <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                            <tr>
                                                @if (!$isRCA)
                                                    <th class="p-2 text-center">No</th>
                                                @endif

                                                <th class="p-2 text-left">
                                                    {{ $isRCA ? 'Keperluan' : 'Description' }}
                                                </th>

                                                @if ($hasBudgetDetail)
                                                    <th class="p-2 text-left">Budget</th>
                                                @endif
                                                <th class="p-2 text-right">Amount DPP</th>
                                                <th class="p-2 text-left">Tax</th>
                                                <th class="p-2 text-right">Amount Request</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y dark:divide-gray-600">
                                            @forelse ($details as $i => $d)
                                                <tr>
                                                    @if (!$isRCA)
                                                        <td class="p-2 text-center">{{ $i + 1 }}</td>
                                                    @endif

                                                    <td class="p-2 text-base">
                                                        {{ $isRCA ? ($rfpnonpurch->keperluan ?: '-') : ($d->keperluan_detail ?: '-') }}
                                                    </td>

                                                    @if ($hasBudgetDetail)
                                                    <td class="p-2">
                                                        <div class="group relative inline-block cursor-help">
                                                            @php
                                                                $budgetData = $d->budget_data ?? null;

                                                                $budget = (float) ($budgetData->totalbudget ?? 0);
                                                                $additional = (float) ($budgetData->totalbudget_add ?? 0);
                                                                $reserved = (float) ($budgetData->total_reserve ?? 0);
                                                                $used = (float) ($budgetData->total_used ?? 0);

                                                                $totalBudget = $budget + $additional;
                                                                $available = $totalBudget - $reserved - $used;
                                                            @endphp

                                                            <div class="budget-trigger"
                                                                data-budget="{{ $budget }}"
                                                                data-additional="{{ $additional }}"
                                                                data-reserved="{{ $reserved }}"
                                                                data-used="{{ $used }}"
                                                                data-available="{{ $available }}"
                                                                data-desc="{{ $d->budget_activity_descr ?: $d->budget_activity_id ?: '-' }}"
                                                                data-detail="{{ \App\Models\BudgetDetail::detailText($d) }}"
                                                                data-account="{{ $d->budget_account_id ?: '-' }}"
                                                                data-coa="{{ optional($budgetData)->account_descr ?: '-' }}"
                                                                data-bu="{{ $d->budget_business_unit_id ?: '-' }}"
                                                                data-perpost="{{ $d->budget_perpost }}">

                                                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                                                    @if (!empty($d->budget_department_fin_id))
                                                                        <span
                                                                            class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-800/30 dark:text-indigo-300">
                                                                            {{ $d->budget_department_fin_id }}
                                                                        </span>
                                                                    @endif

                                                                    @if (!empty($d->budget_business_unit_id))
                                                                        <span
                                                                            class="rounded-md bg-purple-100 px-2 py-0.5 text-xs font-semibold text-purple-700 dark:bg-purple-800/30 dark:text-purple-300">
                                                                            {{ $d->budget_business_unit_id }}
                                                                        </span>
                                                                    @endif

                                                                    <span class="font-semibold text-gray-700 dark:text-gray-200">
                                                                        {{ $d->budget_account_id ?: '-' }}
                                                                    </span>

                                                                    <span class="text-gray-400 dark:text-gray-500">•</span>

                                                                    <span class="max-w-[240px] truncate text-gray-500 dark:text-gray-400">
                                                                        {{ $d->budget_activity_descr ?: $d->budget_activity_id ?: '-' }}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    @endif

                                                    <td class="p-2 text-right">
                                                        Rp {{ number_format((float) ($d->amount_request_dpp ?? 0), 2, ',', '.') }}
                                                    </td>

                                                    <td class="p-2">
                                                        @php
                                                            $taxCode = trim((string) ($d->taxcodeid ?? ''));
                                                            $taxDescr = $taxCode !== ''
                                                                ? ($taxDescriptions[$taxCode] ?? $taxCode)
                                                                : '-';
                                                        @endphp

                                                        <span class="font-semibold text-gray-700 dark:text-gray-200">
                                                            {{ $taxDescr }}
                                                        </span>
                                                    </td>

                                                    <td class="p-2 text-right">
                                                        Rp {{ number_format((float) ($d->amount_request ?? 0), 2, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="{{ ($isRCA ? 4 : 5) + ($hasBudgetDetail ? 1 : 0) }}" class="p-3 text-center italic text-gray-500 dark:text-gray-400">
                                                        No detail found.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>

                                    @if ($hasBudgetDetail)
                                    <div id="budgetTooltip"
                                        class="fixed z-[9999] hidden w-72 rounded-xl border border-gray-200 bg-white p-4 text-sm shadow-lg dark:border-gray-700 dark:bg-gray-900">

                                        <div class="space-y-1">
                                            <div id="ttDesc" class="font-semibold text-gray-900 dark:text-white"></div>

                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                <span id="ttAccount"></span>
                                                <span class="mx-1 text-gray-300">|</span>
                                                <span id="ttCoa"></span>
                                                <span class="mx-1 text-gray-300">|</span>
                                                <span id="ttBU"></span>
                                            </div>
                                        </div>

                                        <div class="my-3 border-t border-gray-200 dark:border-gray-700"></div>

                                        <div class="space-y-1.5">
                                            <div class="flex justify-between text-gray-600 dark:text-gray-400 gap-3">
                                                <span class="shrink-0">Activity Detail</span>
                                                <span id="ttDetail" class="text-right"></span>
                                            </div>

                                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                                <span>Budget Post</span>
                                                <span id="ttPerpost"></span>
                                            </div>

                                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                                <span>Budget</span>
                                                <span id="ttBudget"></span>
                                            </div>

                                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                                <span>Additional</span>
                                                <span id="ttAdditional"></span>
                                            </div>

                                            <div class="flex justify-between">
                                                <span class="text-gray-500 dark:text-gray-400">Reserved</span>
                                                <span id="ttReserved" class="text-red-500"></span>
                                            </div>

                                            <div class="flex justify-between">
                                                <span class="text-gray-500 dark:text-gray-400">Used</span>
                                                <span id="ttUsed" class="text-red-500"></span>
                                            </div>

                                            <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>

                                            <div class="flex justify-between font-semibold">
                                                <span class="text-gray-700 dark:text-gray-300">Available</span>
                                                <span id="ttAvailable"></span>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                    </div>
                </div>

                {{-- RIGHT CARD --}}
                <div class="flex flex-1 flex-col gap-6 xl:col-span-2">
                    <div x-data="{ activeTab: 'attachment', tabsOpen: true }" class="flex flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800" :class="tabsOpen ? 'flex-1' : 'flex-none'">
                        <div class="flex max-h-[100%] flex-1 flex-col overflow-y-auto">
                            <header class="sticky top-0 z-10 flex items-center rounded-t-xl border-b border-gray-200 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                                <nav class="flex flex-grow">
                                    <button @click="activeTab = 'attachment'"
                                        :class="activeTab === 'attachment'
                                            ? 'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400'
                                            : 'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                        class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                        Attachment
                                    </button>
                                    <button @click="activeTab = 'approval'"
                                        :class="activeTab === 'approval'
                                            ? 'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400'
                                            : 'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                        class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                        Approval Details
                                    </button>
                                    <button @click="activeTab = 'comments'"
                                        :class="activeTab === 'comments'
                                            ? 'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400'
                                            : 'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                        class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                        Comments
                                        <span id="commentCountBadge"
                                            class="ml-1 hidden rounded-full bg-indigo-600 px-1.5 py-0.5 text-[0.625rem] font-bold leading-none text-white dark:bg-indigo-500">0</span>
                                    </button>
                                </nav>
                                <button type="button" @click="tabsOpen = !tabsOpen"
                                    class="ml-3 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-gradient-to-b from-indigo-300 via-indigo-400 to-indigo-500 text-[0.625rem] font-bold leading-none text-indigo-950 shadow-[0_1px_2px_rgba(0,0,0,0.25),inset_0_1px_0_rgba(255,255,255,0.6),inset_0_-1px_1px_rgba(0,0,0,0.15)] transition hover:brightness-110 dark:from-indigo-400 dark:via-indigo-500 dark:to-indigo-600 dark:text-indigo-50 dark:shadow-[0_1px_2px_rgba(0,0,0,0.4),inset_0_1px_0_rgba(255,255,255,0.4),inset_0_-1px_1px_rgba(0,0,0,0.25)]"
                                    x-text="tabsOpen ? '−' : '+'" :title="tabsOpen ? 'Minimize' : 'Restore'">
                                </button>
                            </header>

                            <div class="flex flex-1 flex-col" :class="{ hidden: !tabsOpen }">
                                <div x-show="activeTab === 'approval'" class="flex-1 overflow-y-auto px-4">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-100 dark:bg-gray-700">
                                            <tr class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300">
                                                <th class="p-3 text-left font-semibold">Level</th>
                                                <th class="p-3 text-left font-semibold">Name</th>
                                                <th class="p-3 text-left font-semibold">Date</th>
                                                <th class="p-3 text-left font-semibold">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="approval-table-body"></tbody>
                                    </table>
                                </div>

                                <div x-show="activeTab === 'attachment'" class="flex flex-col flex-1 overflow-y-auto px-4">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                                <th class="p-3 text-left font-semibold">Filename</th>
                                                <th class="p-3 text-left font-semibold">Created By</th>
                                                <th class="p-3 text-left font-semibold">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody id="rfpAttachmentTbody"></tbody>
                                    </table>

                                    @if ($canUpload)
                                        <div class="mt-auto border-t border-gray-200 p-4 dark:border-gray-700">
                                            <form id="rfpAttachmentUploadForm" enctype="multipart/form-data">
                                                @csrf
                                                <div class="flex flex-col gap-3 md:flex-row md:items-center">
                                                    <div class="flex-1">
                                                        <label for="rfpAttachFiles"
                                                            class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                            Upload Attachments
                                                        </label>
                                                        <div class="flex items-center gap-3">
                                                            <input type="hidden" name="cpnyid" value="{{ $rfpnonpurch->cpny_id }}">
                                                            <input type="hidden" name="departementid" value="{{ $rfpnonpurch->department_id }}">
                                                            <input type="file" id="rfpAttachFiles" name="attachments[]" multiple
                                                                class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-2 py-[7px] text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100" />
                                                            <button type="button" id="btnUploadRfpAttachment"
                                                                class="inline-flex h-[36px] items-center justify-center rounded-md bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                                                                Upload
                                                            </button>
                                                            <button type="button" id="btnResetRfpAttachment"
                                                                class="inline-flex h-[36px] items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                                                Reset
                                                            </button>
                                                        </div>
                                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                                            Max 10 files, PDF / Image preferred.
                                                        </p>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>

                                <div x-show="activeTab === 'comments'" class="flex-1 overflow-y-auto px-4">
                                    <div class="flex h-full flex-col">
                                        <div id="commentList" class="custom-scrollbar flex-1 flex-col space-y-4 overflow-y-auto p-4">
                                            <p class="py-4 text-center italic text-gray-500 dark:text-gray-400">Loading comments...</p>
                                        </div>
                                        <div class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                                            <input id="commentInput" type="text"
                                                placeholder="Write a comment..."
                                                class="flex-1 rounded-lg bg-gray-100 p-3 text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                                            <button id="postCommentBtn" type="button"
                                                class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-700">
                                                Post 🚀
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                        <header class="flex items-center justify-between border-b px-6 py-2 rounded-xl  bg-white dark:bg-gray-700">
                            <div class="flex items-center gap-3">
                                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                    Progress Steps
                                </h2>

                                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-sm font-semibold text-indigo-700">
                                    Type: {{ $rfpnonpurch->rfpnonpurchase_type }} Non Purchase
                                </span>
                            </div>

                            @if ($rfpnonpurch->status !== 'R' && ($hasApFinAccess || $hasApTreAccess))
                                @php
                                    $isFinanceCancelled = in_array($rfpnonpurch->statusreceive, ['X', 'R'], true);
                                    $isReceiveCompleted = $rfpnonpurch->statusreceive === 'C'
                                        || (!empty($rfpnonpurch->userreceive) && !empty($rfpnonpurch->receivedate));
                                    $isPaymentCompleted = $rfpnonpurch->statuspayment === 'C'
                                        || (!empty($rfpnonpurch->userpayment) && !empty($rfpnonpurch->paymentdate));

                                    if ($isPaymentCompleted) {
                                        $finFlowStatus = 'Treasury Received';
                                    } elseif ($isReceiveCompleted) {
                                        $finFlowStatus = 'Finance Received';
                                    } else {
                                        $finFlowStatus = 'Waiting User';
                                    }
                                @endphp

                                <div class="relative">
                                    <button type="button" id="btnProgressAction"
                                        class="inline-flex items-center gap-1.5 rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                        Action <span>▾</span>
                                    </button>

                                    <div id="progressActionDropdown"
                                        class="absolute right-0 top-full z-50 mt-1 hidden w-52 overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">

                                        @if (!$isFinanceCancelled && $hasApTreAccess && $isReceiveCompleted)
                                            @php
                                                $treAction = $isPaymentCompleted ? 'rollback' : 'update';
                                                $treText   = $isPaymentCompleted ? 'Rollback Treasury' : 'Update Treasury';
                                            @endphp
                                            <button type="button"
                                                class="progress-action-item block w-full px-4 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700"
                                                data-mode="treasury"
                                                data-action="{{ $treAction }}"
                                                data-user="{{ $rfpnonpurch->userpayment ?? '' }}"
                                                data-date="{{ $rfpnonpurch->paymentdate ?? '' }}"
                                                data-button-text="{{ $treText }}">
                                                {{ $treText }}
                                            </button>
                                        @elseif (!$isFinanceCancelled && $hasApFinAccess && in_array($finFlowStatus, ['Waiting User', 'Finance Received']))
                                            @php
                                                $finAction = $isReceiveCompleted ? 'rollback' : 'update';
                                                $finText   = $isReceiveCompleted ? 'Rollback Received' : 'Update Received';
                                            @endphp
                                            <button type="button"
                                                class="progress-action-item block w-full px-4 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700"
                                                data-mode="received"
                                                data-action="{{ $finAction }}"
                                                data-user="{{ $rfpnonpurch->userreceive ?? '' }}"
                                                data-date="{{ $rfpnonpurch->receivedate ?? '' }}"
                                                data-button-text="{{ $finText }}">
                                                {{ $finText }}
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="progress-action-item block w-full px-4 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700"
                                            data-mode="revise" data-action="update"
                                            data-user="" data-date=""
                                            data-button-text="Submit Revise">
                                            Revise
                                        </button>

                                        <button type="button"
                                            class="progress-action-item block w-full px-4 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700"
                                            data-mode="reminder" data-action="update"
                                            data-user="" data-date=""
                                            data-button-text="Send Reminder">
                                            Reminder
                                        </button>
                                        @if (!$isFinanceCancelled && $rfpnonpurch->status === 'C')
                                            <button type="button"
                                                class="progress-action-item block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700"
                                                data-mode="cancel" data-action="cancel" data-button-text="Cancel Finance">
                                                Cancel
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </header>

                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    <tr>
                                        <th class="p-2 text-left">Order</th>
                                        <th class="p-2 text-left">Description</th>
                                        <th class="p-2 text-left">User</th>
                                        <th class="p-2 text-left">Date</th>
                                        <th class="p-2 text-left">Status</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y dark:divide-gray-700">
                                    @forelse ($rfpnonpurchSteps as $step)
                                        @php
                                            $cls = match ($step['status']) {
                                                'Done' => 'bg-green-100 text-green-700',
                                                'Pending' => 'bg-yellow-100 text-yellow-700',
                                                'Rejected' => 'bg-red-100 text-red-700',
                                                'Cancelled' => 'bg-red-100 text-red-700',
                                                'Revise' => 'bg-blue-100 text-blue-700',
                                                default => 'bg-gray-100 text-gray-700'
                                            };
                                        @endphp

                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="p-2">{{ $step['order'] }}</td>
                                            <td class="p-2">{{ $step['description'] }}</td>
                                            <td class="p-2">{{ $step['user'] }}</td>

                                            <td class="p-2">
                                                {{ $step['date']
                                                    ? \Carbon\Carbon::parse($step['date'])->format('d M Y H:i')
                                                    : '-' }}
                                            </td>

                                            <td class="p-2">
                                                <span class="{{ $cls }} px-2 py-1 rounded-full text-xs font-semibold">
                                                    {{ $step['status'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-gray-500 italic p-3 dark:text-gray-400">
                                                No progress yet
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Finance Action Modal (Progress Steps) --}}
        <div id="rfpProgressActionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 dark:bg-gray-800">
                <h2 id="progressActionTitle" class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">Action</h2>

                <div class="space-y-3 text-sm">
                    <div><strong>RFP ID:</strong> {{ $rfpnonpurch->rfpnonpurchaseid }}</div>
                    <div class="text-base"><strong>Keperluan:</strong> {{ $rfpnonpurch->keperluan ?: '-' }}</div>
                    <div><strong>Amount:</strong> Rp {{ number_format((float) $rfpnonpurch->amountrequestpayment, 2, ',', '.') }}</div>
                    <div><strong id="progressModalUserLabel">User:</strong> <span id="progressModalUserValue">-</span></div>
                    <div><strong id="progressModalDateLabel">Date:</strong> <span id="progressModalDateValue">-</span></div>

                    <div id="progressModalMessageWrapper" class="hidden">
                        <label id="progressModalMessageLabel" class="mb-1 block font-semibold text-gray-700 dark:text-gray-200">
                            Message
                        </label>
                        <textarea id="progressModalMessage" rows="4"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Input message..."></textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" id="closeProgressActionModal"
                        class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="button" id="submitProgressActionBtn"
                        class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                        Update
                    </button>
                </div>
            </div>
        </div>

        <div id="loadingSpinnerContainer" role="status" aria-live="polite" aria-label="Loading">
            <div class="loading-card">
                <div class="loading-spinner"></div>
                <div class="loading-text">
                    Processing<span class="loading-ellipsis"><span>.</span><span>.</span><span>.</span></span>
                </div>
            </div>
        </div>

        <div id="rejectTaskModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
            <div class="w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">Reject</h2>
                <textarea id="rejectReason" class="mt-2 w-full rounded-lg p-3 focus:outline-none dark:bg-gray-800 dark:text-white"
                    placeholder="Enter rejection reason..."></textarea>

                <div class="mt-4 flex justify-between">
                    <button id="cancelRejectBtn" class="rounded-lg bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                        Cancel
                    </button>
                    <button id="confirmRejectBtn" class="rounded-lg bg-red-500 px-4 py-2 text-white hover:bg-red-600">
                        Reject
                    </button>
                </div>
            </div>
        </div>

        <div id="reviseTaskModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
            <div class="w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">Revise Task</h2>
                <textarea id="reviseReason" class="mt-2 w-full rounded-lg p-3 focus:outline-none dark:bg-gray-800 dark:text-white"
                    placeholder="Enter revise reason..."></textarea>

                <div class="mt-4 flex justify-between">
                    <button id="cancelReviseBtn" class="rounded-lg bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                        Cancel
                    </button>
                    <button id="confirmReviseBtn" class="rounded-lg bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">
                        Revise
                    </button>
                </div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/dayjs.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/plugin/relativeTime.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/shared/mention-autocomplete.js') }}"></script>

    <script>
        dayjs.extend(dayjs_plugin_relativeTime);

        const rfpid = @json($rfpnonpurch->rfpnonpurchaseid);
        const doctype = @json($rfpnonpurch->rfpnonpurchase_type);
        const csrf = @json(csrf_token());

        function closeOrRedirect(fallbackUrl = '/rfp') {
            window.close();
            setTimeout(() => {
                window.location.href = fallbackUrl;
            }, 300);
        }

        function getStatusLabel(status) {
            let statusText = "";
            let statusClass = "";

            switch (status) {
                case "P":
                    statusText = "Waiting Approval";
                    statusClass = "bg-yellow-500 text-white";
                    break;
                case "A":
                    statusText = "Approved";
                    statusClass = "bg-green-500 text-white";
                    break;
                case "R":
                    statusText = "Rejected";
                    statusClass = "bg-red-500 text-white";
                    break;
                case "D":
                    statusText = "Revise";
                    statusClass = "bg-blue-500 text-white";
                    break;
                default:
                    statusText = "Unknown";
                    statusClass = "bg-gray-500 text-white";
            }

            return `<span class="${statusClass} inline-block rounded-full px-3 py-1 text-sm font-semibold">${statusText}</span>`;
        }

        function loadApproval(refnbr, doctype) {
            fetch(`/approval/${refnbr}/${doctype}`)
                .then(response => response.json())
                .then(res => {
                    const tbody = document.querySelector("#approval-table-body");
                    tbody.innerHTML = "";

                    (res.data || []).forEach(row => {
                        const statusLabel = getStatusLabel(row.status);

                        tbody.innerHTML += `
                            <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                                <td class="px-3 py-2">${row.aprv_leveling ?? '-'}</td>
                                <td class="px-3 py-2">${row.aprv_name ?? '-'}</td>
                                <td class="px-3 py-2">
                                    ${row.aprv_dateafter ? dayjs(row.aprv_dateafter).format('DD MMM YYYY HH:mm:ss') : '-'}
                                </td>
                                <td class="px-3 py-2">${statusLabel}</td>
                            </tr>
                        `;
                    });
                })
                .catch(err => console.error("Approval fetch failed →", err));
        }

        function loadComments(refnbr, doctype) {
            let commentList = $('#commentList');
            commentList.html('<p class="text-gray-500 italic dark:text-gray-400">Loading comments...</p>');

            $.ajax({
                url: `/comments/${doctype}/${refnbr}`,
                type: 'GET',
                success: function(response) {
                    commentList.empty();

                    const total = (response.comments || []).length;
                    const badge = $('#commentCountBadge');
                    if (total > 0) {
                        badge.text(total > 99 ? '99+' : total).removeClass('hidden');
                    } else {
                        badge.addClass('hidden');
                    }

                    if (!response.comments || response.comments.length === 0) {
                        commentList.append('<p class="text-gray-500 text-sm italic dark:text-gray-400">No comments yet. Be the first to comment!</p>');
                        return;
                    }

                    response.comments.forEach(comment => {
                        const timeStr = comment.message_date ?? comment.created_at;
                        const timeAgo = timeStr ? dayjs(timeStr).fromNow() : '';

                        commentList.append(`
                            <div class="px-3 py-2 bg-gray-100 dark:bg-gray-800 rounded-lg mb-2">
                                <p class="text-sm font-semibold">
                                    ${comment.username}
                                    <span class="text-sm text-gray-500 dark:text-gray-400">(${timeAgo})</span>
                                </p>
                                <p class="text-gray-800 dark:text-gray-200">${highlightMentions(comment.message)}</p>
                            </div>
                        `);
                    });
                },
                error: function(xhr) {
                    console.error("Error fetching comments:", xhr.responseText);
                    commentList.html('<p class="text-red-500 italic">Failed to load comments.</p>');
                }
            });
        }

        function addComment() {
            let input = $('#commentInput').val().trim();
            if (input === "") {
                toastr.warning("Please enter a comment.");
                return;
            }

            $('#postCommentBtn').prop('disabled', true).text('Posting... 🚀');

            $.ajax({
                url: `/comments/${doctype}/${rfpid}`,
                type: 'POST',
                data: {
                    comment: input,
                    _token: csrf
                },
                success: function(response) {
                    if (response.status === "success") {
                        loadComments(rfpid, doctype);
                        $('#commentInput').val('');
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON ? xhr.responseJSON.message : "Unknown Error");
                },
                complete: function() {
                    $('#postCommentBtn').prop('disabled', false).text('Post 🚀');
                }
            });
        }

        function checkApproval(refnbr, action) {
            $.ajax({
                url: `/approval/${refnbr}/check/${action}?doctype=${doctype}`,
                type: "GET",
                success: function(response) {
                    if (response.canPerformAction) {
                        if (action === "reject") {
                            $("#rejectReason").val("");
                            $("#rejectTaskModal").removeClass("hidden").css("z-index", "60");
                        } else if (action === "revise") {
                            $("#reviseReason").val("");
                            $("#reviseTaskModal").removeClass("hidden").css("z-index", "60");
                        }
                    } else {
                        toastr.error("You are not authorized to " + action + " this document.");
                    }
                },
                error: function() {
                    toastr.error("Error checking approval status.");
                }
            });
        }

        $(document).ready(function() {
            loadApproval(rfpid, doctype);
            loadComments(rfpid, doctype);

            attachMentionAutocomplete({
                inputSelector: '#commentInput',
                fetchUrlFn: () => `/mentionable-users/${doctype}/${rfpid}`,
            });

            $('#postCommentBtn').on('click', function(e) {
                e.preventDefault();
                addComment();
            });

            $('#commentInput').keypress(function(event) {
                if (event.which === 13 && !event.shiftKey) {
                    event.preventDefault();
                    addComment();
                }
            });


            $(document).on("click", "#approveBtn", function() {
                approveRfpNonPurchWithIMCheck(rfpid);
            });

            function approveRfpNonPurchWithIMCheck(rfpid, confirmGenerateIM = false) {
                const $spinner = $("#loadingSpinnerContainer");

                $("#approveBtn")
                    .prop("disabled", true)
                    .addClass("pointer-events-none opacity-60");

                $spinner.fadeIn();

                $.ajax({
                    url: `/rfpnonpurch/${encodeURIComponent(rfpid)}/approve`,
                    type: "POST",
                    data: {
                        _token: csrf,
                        rfpid: rfpid,
                        confirm_generate_im: confirmGenerateIM ? 1 : 0
                    },
                    success: function(response) {
                        /*
                        |--------------------------------------------------------------------------
                        | CASE: perlu konfirmasi generate IM Budget
                        |--------------------------------------------------------------------------
                        */
                        if (response?.need_confirm_generate_im) {
                            $spinner.fadeOut();

                            $("#approveBtn")
                                .prop("disabled", false)
                                .removeClass("pointer-events-none opacity-60");

                            Swal.fire({
                                title: 'Generate IM Budget?',
                                text: response.message || 'Dokumen ini membutuhkan IM Budget. Generate sekarang?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, generate',
                                cancelButtonText: 'No'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    approveRfpNonPurchWithIMCheck(rfpid, true);
                                }
                            });

                            return;
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | CASE: IM masih on progress
                        |--------------------------------------------------------------------------
                        */
                        if (response?.code === 'IM_IN_PROGRESS') {
                            $spinner.fadeOut();

                            $("#approveBtn")
                                .prop("disabled", false)
                                .removeClass("pointer-events-none opacity-60");

                            Swal.fire({
                                icon: 'warning',
                                title: 'Tidak bisa approve',
                                text: response.message || 'Masih On Progress IM Budget.'
                            });

                            return;
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | CASE: IM berhasil dibuat, approval ditahan
                        |--------------------------------------------------------------------------
                        */
                        if (response?.code === 'IM_CREATED_HOLD') {
                            $spinner.fadeOut();

                            toastr.success(response.message || 'IM Budget berhasil dibuat.');

                            if (response.imbudget_show_url) {
                                window.location.href = response.imbudget_show_url;
                            } else {
                                closeOrRedirect("/rfpnonpurch");
                            }

                            return;
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | CASE: approve normal
                        |--------------------------------------------------------------------------
                        */
                        $spinner.fadeOut();

                        if (response?.success) {
                            toastr.success(response.message || "RFP approved successfully!");
                            closeOrRedirect("/rfpnonpurch");
                        } else {
                            $("#approveBtn")
                                .prop("disabled", false)
                                .removeClass("pointer-events-none opacity-60");

                            toastr.error(response?.message || "Failed to approve RFP.");
                        }
                    },
                    error: function(xhr) {
                        $spinner.fadeOut();

                        $("#approveBtn")
                            .prop("disabled", false)
                            .removeClass("pointer-events-none opacity-60");

                        toastr.error(xhr.responseJSON?.message || "Unable to approve RFP.");
                    }
                });
            }

            $(document).on("click", "#rejectBtn", function() {
                checkApproval(rfpid, "reject");
            });

            $(document).on("click", "#cancelRejectBtn", function() {
                $("#rejectTaskModal").addClass("hidden");
            });

            $(document).on("click", "#confirmRejectBtn", function() {
                let rejectReason = $("#rejectReason").val().trim();

                if (rejectReason === "") {
                    toastr.error("Please provide a reason for rejection.");
                    return;
                }

                $.ajax({
                    url: `/rfpnonpurch/${rfpid}/reject`,
                    type: "POST",
                    data: {
                        _token: csrf,
                        docid: rfpid,
                        reason: rejectReason
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success("RFP rejected successfully.");
                            closeOrRedirect("/rfpnonpurch");
                        } else {
                            toastr.error(response.message || "Failed to reject RFP.");
                        }
                    },
                    error: function(xhr) {
                        toastr.error(xhr.responseJSON?.message || "Unable to reject RFP.");
                    }
                });
            });

            $(document).on("click", "#reviseBtn", function() {
                checkApproval(rfpid, "revise");
            });

            $(document).on("click", "#cancelReviseBtn", function() {
                $("#reviseTaskModal").addClass("hidden");
            });

            $(document).on("click", "#confirmReviseBtn", function() {
                let reviseReason = $("#reviseReason").val().trim();

                if (reviseReason === "") {
                    toastr.error("Please provide a reason for revise.");
                    return;
                }

                $.ajax({
                    url: `/rfpnonpurch/${rfpid}/revise`,
                    type: "POST",
                    data: {
                        _token: csrf,
                        docid: rfpid,
                        reason: reviseReason
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success("RFP revised successfully.");
                            closeOrRedirect("/rfpnonpurch");
                        } else {
                            toastr.error(response.message || "Failed to revise RFP.");
                        }
                    },
                    error: function(xhr) {
                        toastr.error(xhr.responseJSON?.message || "Unable to revise RFP.");
                    }
                });
            });
        });
    </script>

    <script>
        $(function() {
            const listUrl = @json(route('attachments.list', [
                'doctype' => $rfpnonpurch->rfpnonpurchase_type,
                'refnbr' => $rfpnonpurch->rfpnonpurchaseid
            ]));

            const uploadUrl = @json(route('attachments.upload', [
                'doctype' => $rfpnonpurch->rfpnonpurchase_type,
                'refnbr' => $rfpnonpurch->rfpnonpurchaseid
            ]));
            const stagingAttachments = @json($stagingAttachments ?? []);

            function $tbody() {
                return $('#rfpAttachmentTbody');
            }


            function renderAttachmentRows(rows) {
                const $tb = $tbody().empty();

                // 🔥 gabungkan staging + existing
                const allRows = [
                    ...(stagingAttachments || []),
                    ...(rows || [])
                ];

                if (!allRows.length) {
                    $tb.append(`
                        <tr>
                            <td colspan="3" class="p-4 text-center italic text-gray-500 dark:text-gray-400">
                                No attachments found.
                            </td>
                        </tr>
                    `);
                    return;
                }

                allRows.forEach(at => {
                    const fileName = at.name || at.display_name || '(no name)';
                    const createdBy = at.created_user ?? at.created_by ?? '-';
                    const dateStr = at.created_at
                        ? dayjs(at.created_at).format('DD MMM YYYY HH:mm:ss')
                        : '-';

                    // 🔥 beda tampilan staging vs normal
                    const badge = at.is_staging
                        ? ``
                        : '';

                    const linkHtml = at.url
                        ? `<a href="${at.url}" target="_blank"
                            class="flex items-center gap-2 font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                            📎 ${fileName} ${badge}
                        </a>`
                        : `<span class="text-gray-700 dark:text-gray-300">
                            📎 ${fileName} ${badge}
                        </span>
                        <span class="ml-2 text-sm text-red-500">(link unavailable)</span>`;

                    $tb.append(`
                        <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                            <td class="px-3 py-2">${linkHtml}</td>
                            <td class="px-3 py-2">${createdBy}</td>
                            <td class="px-3 py-2">${dateStr}</td>
                        </tr>
                    `);
                });
            }

            function refreshAttachments() {
                $.ajax({
                    url: listUrl,
                    method: 'GET',
                    data: {
                        _t: new Date().getTime()
                    },
                    cache: false,
                    success: function(res) {
                        if (res.success) {
                            renderAttachmentRows(res.attachments || []);
                        } else {
                            toastr.error(res.message || 'Failed to load attachments.');
                        }
                    },
                    error: function() {
                        toastr.error('Failed to load attachments.');
                    }
                });
            }


            refreshAttachments();

            $('#btnUploadRfpAttachment').on('click', function() {
                const $form = $('#rfpAttachmentUploadForm')[0];
                const files = $('#rfpAttachFiles')[0].files;
                const $btn = $('#btnUploadRfpAttachment');

                if (!files || !files.length) {
                    toastr.warning('Please choose at least one file.');
                    return;
                }

                const fd = new FormData($form);

                $btn.prop('disabled', true).text('Uploading...');

                if (typeof showOverlay === 'function') {
                    showOverlay('Uploading');
                }

                $.ajax({
                    url: uploadUrl,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    cache: false,
                    success: function(res) {
                        if (!res || !res.success) {
                            toastr.error(res?.message || 'Upload failed.');
                            return;
                        }

                        toastr.success('Upload success.');
                        $('#rfpAttachFiles').val('');

                        // Ambil ulang attachment terbaru supaya langsung muncul tanpa refresh page
                        refreshAttachments();
                    },
                    error: function(xhr) {
                        toastr.error(
                            xhr.responseJSON?.error ||
                            xhr.responseJSON?.message ||
                            'Upload failed.'
                        );
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('Upload');

                        if (typeof hideOverlay === 'function') {
                            hideOverlay();
                        }
                    }
                });
            });

            $('#btnResetRfpAttachment').on('click', function() {
                $('#rfpAttachFiles').val('');
            });
        });
    </script>
    <script>
        function formatBudgetNumber(value) {
            value = Number(value || 0);

            return value.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        $(document).on('mouseenter', '.budget-trigger', function(e) {
            const $el = $(this);
            const $tooltip = $('#budgetTooltip');

            $('#ttDesc').text($el.data('desc') || '-');
            $('#ttAccount').text($el.data('account') || '-');
            $('#ttCoa').text($el.data('coa') || '-');
            $('#ttBU').text($el.data('bu') || '-');
            $('#ttPerpost').text($el.data('perpost') || '-');
            $('#ttDetail').text($el.data('detail') || '-');

            $('#ttBudget').text(formatBudgetNumber($el.data('budget')));
            $('#ttAdditional').text(formatBudgetNumber($el.data('additional')));
            $('#ttReserved').text(formatBudgetNumber($el.data('reserved')));
            $('#ttUsed').text(formatBudgetNumber($el.data('used')));

            const available = Number($el.data('available') || 0);
            $('#ttAvailable')
                .text(formatBudgetNumber(available))
                .removeClass('text-red-600 text-emerald-600')
                .addClass(available < 0 ? 'text-red-600' : 'text-emerald-600');

            $tooltip.removeClass('hidden');
        });

        $(document).on('mousemove', '.budget-trigger', function(e) {
            const $tooltip = $('#budgetTooltip');

            let left = e.clientX + 16;
            let top = e.clientY + 16;

            const tooltipWidth = $tooltip.outerWidth() || 288;
            const tooltipHeight = $tooltip.outerHeight() || 220;

            if (left + tooltipWidth > window.innerWidth) {
                left = e.clientX - tooltipWidth - 16;
            }

            if (top + tooltipHeight > window.innerHeight) {
                top = e.clientY - tooltipHeight - 16;
            }

            $tooltip.css({
                left: left + 'px',
                top: top + 'px'
            });
        });

        $(document).on('mouseleave', '.budget-trigger', function() {
            $('#budgetTooltip').addClass('hidden');
        });
    </script>
    <script>
        (function () {
            const hash      = @json($hash);
            const csrfToken = @json(csrf_token());

            function formatNow() {
                const now   = new Date();
                const day   = String(now.getDate()).padStart(2, '0');
                const month = now.toLocaleString('en-US', { month: 'short' });
                const year  = now.getFullYear();
                const time  = now.toTimeString().slice(0, 8);
                return `${day} ${month} ${year} ${time}`;
            }

            let progActionMode = null;
            let progActionType = null;

            // Toggle dropdown
            $('#btnProgressAction').on('click', function (e) {
                e.stopPropagation();
                $('#progressActionDropdown').toggleClass('hidden');
            });

            $(document).on('click', function (e) {
                if (!$(e.target).closest('#btnProgressAction, #progressActionDropdown').length) {
                    $('#progressActionDropdown').addClass('hidden');
                }
            });

            // Open modal on item click
            $(document).on('click', '.progress-action-item', function () {
                $('#progressActionDropdown').addClass('hidden');

                progActionMode = $(this).data('mode');
                progActionType = $(this).data('action');
                const user       = $(this).data('user') || '';
                const date       = $(this).data('date') || '';
                const buttonText = $(this).data('button-text') || 'Update';

                $('#progressModalMessageWrapper').addClass('hidden');
                $('#progressModalMessage').val('');
                $('#progressModalMessage').prop('required', false);
                $('#progressModalMessageLabel').text('Message');

                if (progActionMode === 'received') {
                    $('#progressActionTitle').text(progActionType === 'rollback' ? 'Rollback Received Finance' : 'Received Finance');
                    $('#progressModalUserLabel').text('User Receive:');
                    $('#progressModalDateLabel').text('Date Receive:');
                    $('#progressModalUserValue').text(user || '-');
                    $('#progressModalDateValue').text(date || '-');
                } else if (progActionMode === 'treasury') {
                    $('#progressActionTitle').text(progActionType === 'rollback' ? 'Rollback Treasury' : 'Received Treasury');
                    $('#progressModalUserLabel').text('User Payment:');
                    $('#progressModalDateLabel').text('Date Payment:');
                    $('#progressModalUserValue').text(user || '-');
                    $('#progressModalDateValue').text(date || '-');
                } else if (progActionMode === 'revise') {
                    $('#progressActionTitle').text('Revise RFP');
                    $('#progressModalUserLabel').text('Action:');
                    $('#progressModalDateLabel').text('Date:');
                    $('#progressModalUserValue').text('Revise');
                    $('#progressModalDateValue').text(formatNow());
                    $('#progressModalMessageWrapper').removeClass('hidden');
                    $('#progressModalMessage').attr('placeholder', 'Input revise reason/message...');
                } else if (progActionMode === 'cancel') {
                    $('#progressActionTitle').text('Cancel Finance Status');
                    $('#progressModalUserLabel').text('Action:');
                    $('#progressModalDateLabel').text('Date:');
                    $('#progressModalUserValue').text('Cancel');
                    $('#progressModalDateValue').text(formatNow());
                    $('#progressModalMessageWrapper').removeClass('hidden');
                    $('#progressModalMessageLabel').text('Reason (wajib diisi)');
                    $('#progressModalMessage').prop('required', true).attr('placeholder', 'Input cancel reason...');
                } else if (progActionMode === 'reminder') {
                    $('#progressActionTitle').text('Send Reminder');
                    $('#progressModalUserLabel').text('Action:');
                    $('#progressModalDateLabel').text('Date:');
                    $('#progressModalUserValue').text('Reminder');
                    $('#progressModalDateValue').text(formatNow());
                    $('#progressModalMessageWrapper').removeClass('hidden');
                    $('#progressModalMessage').attr('placeholder', 'Input reminder message...');
                }

                $('#submitProgressActionBtn')
                    .text(buttonText)
                    .removeClass('bg-indigo-600 hover:bg-indigo-700 bg-red-600 hover:bg-red-700 bg-yellow-600 hover:bg-yellow-700')
                    .addClass(
                        (progActionType === 'rollback' || progActionMode === 'cancel') ? 'bg-red-600 hover:bg-red-700' :
                        progActionMode  === 'revise'   ? 'bg-yellow-600 hover:bg-yellow-700' :
                                                         'bg-indigo-600 hover:bg-indigo-700'
                    );

                $('#rfpProgressActionModal').removeClass('hidden').addClass('flex');
            });

            $('#closeProgressActionModal').on('click', function () {
                $('#rfpProgressActionModal').addClass('hidden').removeClass('flex');
            });

            $('#submitProgressActionBtn').on('click', function () {
                if (!progActionMode) return;

                let message = '';
                if (['revise', 'reminder', 'cancel'].includes(progActionMode)) {
                    message = ($('#progressModalMessage').val() || '').trim();
                    if (!message) {
                        toastr.error('Message wajib diisi.');
                        $('#progressModalMessage').focus();
                        return;
                    }
                }

                const urlMap = {
                    received : `/rfpnonpurch/${hash}/received`,
                    treasury : `/rfpnonpurch/${hash}/treasury`,
                    revise   : `/rfpnonpurch/${hash}/finance-revise`,
                    reminder : `/rfpnonpurch/${hash}/reminder`,
                    cancel   : `/rfpnonpurch/${hash}/finance-cancel`,
                };
                const url = urlMap[progActionMode];
                if (!url) return;

                $('#submitProgressActionBtn').prop('disabled', true).text('Processing...');

                $.ajax({
                    url,
                    type: 'POST',
                    data: {
                        _token      : csrfToken,
                        action_type : progActionType,
                        message, comment: message, reason: message,
                    },
                    success: function (res) {
                        if (res.success) {
                            toastr.success(res.message || 'Action processed successfully.');
                            $('#rfpProgressActionModal').addClass('hidden').removeClass('flex');
                            setTimeout(() => location.reload(), 800);
                        } else {
                            toastr.error(res.message || 'Action failed.');
                        }
                    },
                    error: function (xhr) {
                        toastr.error(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Action failed.');
                    },
                    complete: function () {
                        $('#submitProgressActionBtn').prop('disabled', false);
                    },
                });
            });
        })();
    </script>
</x-app-layout>
