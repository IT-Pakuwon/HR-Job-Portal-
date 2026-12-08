<x-app-layout>

    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'IM Budget', 'url' => route('imbudgets')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions
                :status="$imbudget->status"
                :is-approver="$isApprover"
                :edit-url="url('/editimbudgets/' . $hash)"
            />
        </x-breadcrumb>
        <div class="flex w-full flex-col gap-4 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-col">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                {{-- Left card (IMBudget Info) --}}
                <div class="flex h-[400px] flex-col overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                    <header
                        class="sticky top-0 z-10 flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-[8px] dark:border-gray-700 dark:bg-gray-700">


                        @php
                            $imDoctype = strtoupper(trim((string) ($imbudget->doctype ?? '')));

                            $doctypeLabel = match ($imDoctype) {
                                'CS'  => 'CS',
                                'RFP' => 'RFP Non Purchase',
                                'RP'  => 'RFP',
                                'CA'  => 'CALR Non Purchase',
                                default => null,
                            };

                            $doctypeClasses = match ($imDoctype) {
                                'CS'  => 'bg-blue-100 text-blue-700 dark:bg-blue-800/30 dark:text-blue-300',
                                'RFP' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-800/30 dark:text-emerald-300',
                                'RP'  => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-800/30 dark:text-indigo-300',
                                'CA'  => 'bg-orange-100 text-orange-700 dark:bg-orange-800/30 dark:text-orange-300',
                                default => '',
                            };
                        @endphp

                        <h1 class="flex flex-wrap items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                            <span
                                class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">
                                ID
                            </span>

                            {{ $imbudget->imbudgetid }}

                            @if (!empty($doctypeLabel))
                                <span
                                    class="{{ $doctypeClasses }} inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold">
                                    {{ $doctypeLabel }}
                                </span>
                            @endif

                            @if (!empty($budgetType))
                                <span
                                    class="{{ $budgetClasses }} inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold">
                                    {{ $budgetType }}
                                </span>
                            @endif
                        </h1>

                        @php
                            $statusText = match ($imbudget->status) {
                                'D' => 'Revise',
                                'P' => 'On Progress',
                                'C' => 'Completed',
                                'X' => 'Cancelled',
                                'R' => 'Rejected',
                                'H' => 'Hold',
                                default => 'Unknown',
                            };

                            $statusClasses = match ($imbudget->status) {
                                'D' => 'bg-blue-100 text-blue-700 dark:bg-blue-800/30 dark:text-blue-300',
                                'P' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800/30 dark:text-yellow-300',
                                'C' => 'bg-green-100 text-green-700 dark:bg-green-800/30 dark:text-green-300',
                                'X', 'R' => 'bg-red-100 text-red-700 dark:bg-red-800/30 dark:text-red-300',
                                'H' => 'bg-gray-100 text-gray-700 dark:bg-gray-800/30 dark:text-gray-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800/30 dark:text-gray-300',
                            };
                        @endphp

                        <div class="flex items-center gap-3">
                            <span
                                class="{{ $statusClasses }} inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold transition-colors duration-200">
                                {{ $statusText }}
                            </span>

                            <a href="{{ url('/pdf_imbudgets') }}/{{ $hash }}" target="_blank">
                                <button
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-indigo-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Print PDF
                                </button>
                            </a>
                        </div>
                    </header>
                    <div class="flex flex-1 flex-col overflow-y-auto px-4 py-[8px]">
                        @php
                            $row = 'flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3';
                            $label = 'flex items-center gap-2 text-gray-500 sm:min-w-40';
                            $value = 'break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1';

                            $imDoctype = strtoupper(trim((string) ($imbudget->doctype ?? '')));

                            $fields = [
                                ['icon' => 'building-office', 'label' => 'Company', 'value' => $imbudget->cpny_id],
                                ['icon' => 'squares-2x2', 'label' => 'Department', 'value' => $imbudget->department_id],
                                [
                                    'icon' => 'calendar',
                                    'label' => 'Date',
                                    'value' => !empty($imbudget->imbudgetdate)
                                        ? \Carbon\Carbon::parse($imbudget->imbudgetdate)->format('j F Y')
                                        : null,
                                ],
                                [
                                    'icon' => 'user',
                                    'label' => 'User Peminta',
                                    'value' => optional($imbudget->userpeminta)->name
                                        ? ucwords(strtolower(optional($imbudget->userpeminta)->name))
                                        : $imbudget->user_peminta,
                                ],
                            ];

                            /*
                            |--------------------------------------------------------------------------
                            | Source Document berdasarkan doctype
                            |--------------------------------------------------------------------------
                            | Jika value null/kosong, tidak ditampilkan.
                            */

                            // SPB
                            if (trim((string) ($imbudget->spbid ?? '')) !== '') {
                                $spbUrl = !empty($eid_spb) ? url('/showspbs/' . $eid_spb) : null;
                                $spbLink = $spbUrl
                                    ? '<a href="' . e($spbUrl) . '" target="_blank" rel="noopener noreferrer"'
                                        . ' class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->spbid) . '</a>'
                                    : e($imbudget->spbid);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'SPB ID',
                                    'value' => $spbLink,
                                    'is_raw' => true,
                                ];
                            }

                            // CS
                            if ($imDoctype === 'CS' && !empty($imbudget->csid)) {
                                $csUrl = !empty($eid_cs) ? url("/showcs/{$eid_cs}") : null;

                                $csLink = $csUrl
                                    ? '<a href="' . e($csUrl) . '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->csid) .
                                    '</a>'
                                    : e($imbudget->csid);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'CS',
                                    'value' => $csLink,
                                    'is_raw' => true,
                                ];
                            }

                            // SPPB / SPPJ / SPPK / SPPT khusus CS
                            if ($imDoctype === 'CS' && !empty($imbudget->sppbjktid)) {
                                $routeMap = [
                                    'PB' => 'showsppbs',
                                    'PJ' => 'showsppjs',
                                    'PK' => 'showsppks',
                                    'PT' => 'showsppts',
                                ];

                                $routeBase = $routeMap[$prefix ?? ''] ?? null;
                                $docUrl = !empty($routeBase) && !empty($eid_sppbjkt)
                                    ? url("/{$routeBase}/{$eid_sppbjkt}")
                                    : null;

                                $docBtn = $docUrl
                                    ? '<a href="' . e($docUrl) . '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->sppbjktid) .
                                    '</a>'
                                    : e($imbudget->sppbjktid);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'SPPBJKT ID',
                                    'value' => $docBtn,
                                    'is_raw' => true,
                                ];
                            }

                            // RFP Non Purchase
                            if ($imDoctype === 'RFP' || $imDoctype === 'RCA' || !empty($imbudget->rfpnonpurchaseid)) {
                                $rfpNpUrl = !empty($eid_rfpnonpurchase ?? null)
                                    ? url('/showrfpnonpurch/' . $eid_rfpnonpurchase)
                                    : null;

                                $rfpNpLink = $rfpNpUrl
                                    ? '<a href="' . e($rfpNpUrl) . '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->rfpnonpurchaseid) .
                                    '</a>'
                                    : e($imbudget->rfpnonpurchaseid);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'Ref Nbr Non Purchase',
                                    'value' => $rfpNpLink,
                                    'is_raw' => true,
                                ];
                            }

                            // RFP / RP
                            if ($imDoctype === 'RP' && !empty($imbudget->rfp_id)) {
                                $rfpUrl = !empty($eid_rfp ?? null)
                                    ? url('/showrfp/' . $eid_rfp)
                                    : null;

                                $rfpLink = $rfpUrl
                                    ? '<a href="' . e($rfpUrl) . '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->rfp_id) .
                                    '</a>'
                                    : e($imbudget->rfp_id);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'RFP ID',
                                    'value' => $rfpLink,
                                    'is_raw' => true,
                                ];
                            }

                            // CALR Non Purchase
                            if ($imDoctype === 'CA' && !empty($imbudget->calrnonpurchaseid)) {
                                $calrUrl = !empty($eid_calrnonpurchase ?? null)
                                    ? url('/showcalrnonpurch/' . $eid_calrnonpurchase)
                                    : null;

                                $calrLink = $calrUrl
                                    ? '<a href="' . e($calrUrl) . '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">'
                                        . e($imbudget->calrnonpurchaseid) .
                                    '</a>'
                                    : e($imbudget->calrnonpurchaseid);

                                $fields[] = [
                                    'icon' => 'document-text',
                                    'label' => 'CALR Non Purchase ID',
                                    'value' => $calrLink,
                                    'is_raw' => true,
                                ];
                            }

                            // Hapus field yang value-nya null/kosong
                            $fields = collect($fields)
                                ->filter(function ($f) {
                                    return isset($f['value']) && trim(strip_tags((string) $f['value'])) !== '';
                                })
                                ->values();
                        @endphp

                        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
                            @foreach ($fields as $f)
                                <div class="{{ $row }}">
                                    <div class="{{ $label }}">
                                        <x-dynamic-component :component="'heroicon-o-' . $f['icon']" class="h-5 w-5 text-gray-400" />
                                        <span>{{ $f['label'] }}</span>
                                    </div>

                                    @if (!empty($f['is_raw']))
                                        <span class="{{ $value }}">{!! $f['value'] !!}</span>
                                    @else
                                        <span class="{{ $value }}">{{ $f['value'] }}</span>
                                    @endif
                                </div>
                            @endforeach

                            {{-- Purpose full width --}}
                            @if (!empty($imbudget->keperluan))
                                <div class="col-span-2">
                                    <div class="flex items-start gap-2 rounded-md bg-gray-50 p-3 dark:bg-gray-700">
                                        <x-heroicon-o-clipboard-document-check class="mt-0.5 h-5 w-5 text-gray-400" />
                                        <div class="text-base flex flex-col">
                                            <span class="text-gray-500 dark:text-gray-400">Purpose</span>
                                            <span class="break-words font-medium text-gray-900 dark:text-gray-300">
                                                {{ $imbudget->keperluan }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (!empty($imbudget->imbudgetnote))
                                <div class="col-span-2">
                                    <div class="flex items-start gap-2 rounded-md bg-gray-50 p-3 dark:bg-gray-700">
                                        <x-heroicon-o-clipboard-document-check class="mt-0.5 h-5 w-5 text-gray-400" />
                                        <div class="text-base flex flex-col">
                                            <span class="text-gray-500 dark:text-gray-400">Reason for unbudgeted/over budget</span>
                                            <span class="break-words font-medium text-gray-900 dark:text-gray-300">
                                                {{ $imbudget->imbudgetnote }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>



                </div>

                {{-- Right card (Tabs) --}}
                <div x-data="{ activeTab: 'attachment', tabsOpen: true }" class="flex flex-col overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800"
                    :class="tabsOpen ? 'h-[400px]' : 'h-auto self-start'">
                    <div class="flex max-h-[100%] flex-1 flex-col">
                        <header
                            class="sticky top-0 z-10 flex items-center rounded-t-xl border-b border-gray-200 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                            <nav class="flex flex-grow">
                                <button @click="activeTab = 'attachment'"
                                    :class="activeTab === 'attachment'
                                        ?
                                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                    class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                    Attachment
                                </button>
                                <button @click="activeTab = 'approval'"
                                    :class="activeTab === 'approval'
                                        ?
                                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                    class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                    Approval Details
                                </button>
                                <button @click="activeTab = 'comments'"
                                    :class="activeTab === 'comments'
                                        ?
                                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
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

                        {{-- Tabs Content --}}
                        <div class="flex flex-1 flex-col" :class="{ hidden: !tabsOpen }">
                            {{-- Approval tab --}}
                            <div x-show="activeTab === 'approval'" class="flex-1 overflow-y-auto px-4">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-100 dark:bg-gray-700">
                                        <tr
                                            class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300">
                                            <th class="p-3 text-left font-semibold">Level</th>
                                            <th class="p-3 text-left font-semibold">Name</th>
                                            <th class="p-3 text-left font-semibold">Date</th>
                                            <th class="p-3 text-left font-semibold">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="approval-table-body">
                                    </tbody>
                                </table>
                            </div>
                            {{-- Attachment tab --}}
                            <div x-show="activeTab === 'attachment'" class="flex flex-col flex-1 overflow-y-auto px-4">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                        <tr class="border-b border-gray-200 dark:border-gray-700">
                                            <th class="p-3 text-left font-semibold">Filename</th>
                                            <th class="p-3 text-left font-semibold">Created By</th>
                                            <th class="p-3 text-left font-semibold">Date</th>
                                        </tr>
                                    </thead>

                                    <tbody id="imbudgetAttachmentTbody"></tbody>

                                </table>
                                {{-- Upload attachment (multi) --}}
                                @if ($canUpload)
                                    <div class="mt-auto border-t border-gray-200 p-4 dark:border-gray-700">
                                        <form id="imbudgetAttachmentUploadForm" enctype="multipart/form-data">
                                            @csrf
                                            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                                                <div class="flex-1">
                                                    <label for="imbudgetAttachFiles"
                                                        class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                        Upload Attachments
                                                    </label>
                                                    <div class="flex items-center gap-3">
                                                        <input type="hidden" name="cpnyid"
                                                            value="{{ $imbudget->cpny_id }}">
                                                        <input type="hidden" name="departementid"
                                                            value="{{ $imbudget->department_id }}">
                                                        <input type="file" id="imbudgetAttachFiles"
                                                            name="attachments[]" multiple
                                                            class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-2 py-[7px] text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100" />
                                                        <button type="button" id="btnUploadIMBudgetAttachment"
                                                            class="inline-flex h-[36px] items-center justify-center rounded-md bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                            Upload
                                                        </button>
                                                        <button type="button" id="btnResetIMBudgetAttachment"
                                                            class="inline-flex h-[36px] items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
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

                            {{-- Comments tab --}}
                            <div x-show="activeTab === 'comments'" class="flex-1 overflow-y-auto px-4">
                                <div x-data="{ comments: [], newComment: '', currentUser: 'User1' }" class="flex h-full flex-col">
                                    <div id="commentList"
                                        class="custom-scrollbar flex-1 flex-col space-y-4 overflow-y-auto p-4">
                                        <p class="py-4 text-center italic text-gray-500 dark:text-gray-400">Loading comments...</p>
                                    </div>
                                    <div
                                        class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                                        <input id="commentInput" x-model="newComment" type="text"
                                            placeholder="Write a comment..."
                                            class="flex-1 rounded-lg bg-gray-100 p-3 text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white dark:focus:ring-indigo-400">
                                        <button id="postCommentBtn" type="button"
                                            class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:scale-95 dark:focus:ring-offset-gray-800">
                                            Post 🚀
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            {{-- IMBudget Detail table --}}
            <div class="flex w-full flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                <header
                    class="flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                    <h2 class="text-sm font-bold text-gray-800 dark:text-gray-100">IMBudget Detail</h2>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-gray-700 dark:text-gray-200">
                        <thead class="sticky top-0 z-20 bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="w-20 border p-3 text-left">COA</th>
                                <th class="w-24 border p-3 text-left">Activity</th>
                                <th class="w-[16%] border p-3 text-left">Activity Descr</th>
                                <th class="w-24 border p-3 text-left">Amount Expense</th>
                                <th class="w-24 border p-3 text-left">Budget Remain</th>
                                <th class="w-24 border p-3 text-left">Budget Needed</th>
                                <th class="w-24 border p-3 text-left">Budget Requested</th>
                                <th class="w-[14%] border p-3 text-left">Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($imbudgetdetail as $item)
                                <tr
                                    class="border-t border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
                                    <td class="px-4 py-2">{{ $item->budget_account_id }}</td>
                                    <td class="px-4 py-2">{{ $item->budget_activity_id }}</td>
                                    <td class="px-4 py-2">{{ $item->budget_activity_descr }}</td>
                                    <td class="px-4 py-2 text-left">{{ number_format((float) $item->amount_expense, 2) }}</td>
                                    <td class="px-4 py-2 text-left">{{ number_format((float) $item->budget_remain, 2) }}</td>
                                    <td class="px-4 py-2 text-left">{{ number_format((float) $item->budget_needed, 2) }}</td>
                                    <td class="px-4 py-2 text-left">{{ number_format((float) $item->budget_requested, 2) }}</td>
                                    <td class="text-base px-4 py-2">{{ $item->note }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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
                <button id="confirmReviseBtn"
                    class="inline-flex items-center gap-1 rounded-md bg-gray-500 px-3 py-2 text-sm font-medium text-gray-100 transition-colors hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:bg-gray-700/30 dark:text-gray-300 dark:hover:bg-gray-600/50">
                    Revise
                </button>

            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/dayjs.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/plugin/relativeTime.min.js"></script>
    <script>
        dayjs.extend(dayjs_plugin_relativeTime);

        const $spinner = $("#loadingSpinnerContainer");
        $spinner.fadeIn(); // tampilkan saat mulai proses
        // ...
        $spinner.fadeOut(); // sembunyikan saat selesai
    </script>

    <script src="{{ asset('assets/js/shared/mention-autocomplete.js') }}"></script>
    <script>
        $(document).ready(function() {
            const imbudgetid = "{{ $imbudget->imbudgetid }}";
            const doctype = "IM";

            loadComments(imbudgetid, doctype);

            attachMentionAutocomplete({
                inputSelector: '#commentInput',
                fetchUrlFn: () => `/mentionable-users/${doctype}/${imbudgetid}`,
            });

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
                            commentList.append(
                                '<p class="text-gray-500 text-sm italic dark:text-gray-400">No comments yet. Be the first to comment!</p>'
                            );
                            return;
                        }

                        response.comments.forEach(comment => {
                            // fallback jika data lama masih punya created_at
                            const timeStr = comment.message_date ?? comment.created_at;
                            const timeAgo = timeStr ? dayjs(timeStr).fromNow() : '';

                            commentList.append(`
                                <div class="px-3 py-2 bg-gray-100 dark:bg-gray-800 rounded-lg mb-2">
                                    <p class=" text-sm  font-semibold">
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
                    alert("Please enter a comment.");
                    return;
                }

                $('#postCommentBtn').prop('disabled', true).text('Posting... 🚀');

                $.ajax({
                    url: `/comments/${doctype}/${imbudgetid}`,
                    type: 'POST',
                    data: {
                        comment: input,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === "success") {
                            loadComments(imbudgetid, doctype);
                            $('#commentInput').val('');
                        }
                    },
                    error: function(xhr) {
                        console.error("Error adding comment:", xhr);
                        alert("Error: " + (xhr.responseJSON ? xhr.responseJSON.message :
                            "Unknown Error"));
                    },
                    complete: function() {
                        $('#postCommentBtn').prop('disabled', false).text('Post 🚀');
                    }
                });
            }

            $(document).on('click', '#postCommentBtn', function(e) {
                e.preventDefault();
                addComment();
            });

            $('#commentInput').keypress(function(event) {
                if (event.which === 13 && !event.shiftKey) {
                    event.preventDefault();
                    addComment();
                }
            });


        });
    </script>


    <script>
        $(document).on("click", "#approveBtn", function() {
            let imbudgetid = "{{ $imbudget->imbudgetid }}"; // Ambil Task ID dari modal
            approveIMBudget(imbudgetid);
        });

        function approveIMBudget(imbudgetid) {
            let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner

            // Tampilkan spinner di kanan bawah
            $spinner.fadeIn();

            $.ajax({
                url: `/imbudget/${imbudgetid}/approve`,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    imbudgetid: imbudgetid
                },
                success: function(response) {
                    if (response.success) {
                        // Update status di UI
                        $("#xstatus").text("Approved")
                            .removeClass()
                            .addClass(
                                "w-full max-w-32 bg-green-300/30 dark:bg-green-300 text-green-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                            );

                        // Tampilkan alert sukses
                        toastr.success("IMBudget approved successfully!");
                        // window.location.href = "/imbudgets";
                        closeOrRedirect("/imbudgets");
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseText);

                    if (xhr.status === 403) {
                        toastr.error("You are not authorized to approve this imbudget.");
                    } else {
                        toastr.error("Error: Unable to approve imbudget.");
                    }
                },
                complete: function() {
                    // Sembunyikan spinner setelah request selesai
                    $spinner.fadeOut();
                }
            });
        }
    </script>


    <script>
        $(document).ready(function() {
            // Saat tombol "Reject" ditekan, tampilkan modal Reject di depan
            $(document).on("click", "#rejectBtn", function() {
                $("#rejectReason").val(""); // Reset alasan reject
                // $("#rejectTaskModal").removeClass("hidden").css("z-index", "60");
                let imbudgetid = "{{ $imbudget->imbudgetid }}";
                checkApproval(imbudgetid, "reject");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Reject
            $(document).on("click", "#cancelRejectBtn", function() {
                $("#rejectTaskModal").addClass("hidden");
            });

            // Saat tombol "Reject" ditekan, proses perubahan status
            $(document).on("click", "#confirmRejectBtn", function() {
                let imbudgetid = "{{ $imbudget->imbudgetid }}"; // Ambil ID tugas dari modal detail
                let rejectReason = $("#rejectReason").val().trim();

                if (rejectReason === "") {
                    toastr.error("Please provide a reason for rejection.");
                    return;
                }

                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/imbudget/${imbudgetid}/reject`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: imbudgetid,
                        reason: rejectReason
                    },
                    success: function(response) {
                        if (response.success) {
                            // alert("Task has been rejected successfully.");

                            // Update status di modal imbudget
                            $("#xstatus").text("Rejected")
                                .removeClass()
                                .addClass(
                                    "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                                );
                            $spinner.fadeOut();
                            toastr.success("IMBudget Rejected successfully!");
                            // window.location.href = "/imbudgets";
                            closeOrRedirect("/imbudgets");
                        } else {
                            alert("Failed to reject imbudget.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Rejected!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to reject imbudget status.");
                        }
                    },
                });
            });
        });
    </script>
    <script>
        $(document).ready(function() {
            // Saat tombol "Revise" ditekan, tampilkan modal Revise di depan
            $(document).on("click", "#reviseBtn", function() {
                $("#reviseReason").val(""); // Reset alasan revise
                // $("#reviseTaskModal").removeClass("hidden").css("z-index", "60");
                let imbudgetid = "{{ $imbudget->imbudgetid }}";
                checkApproval(imbudgetid, "revise");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Revise
            $(document).on("click", "#cancelReviseBtn", function() {
                $("#reviseTaskModal").addClass("hidden");
            });

            // Saat tombol "Revise" ditekan, proses perubahan status
            $(document).on("click", "#confirmReviseBtn", function() {
                let imbudgetid = "{{ $imbudget->imbudgetid }}"; // Ambil ID tugas dari modal detail
                let reviseReason = $("#reviseReason").val().trim();

                if (reviseReason === "") {
                    toastr.error("Please provide a reason for revise.");
                    return;
                }
                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/imbudget/${imbudgetid}/revise`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: imbudgetid,
                        reason: reviseReason
                    },
                    success: function(response) {
                        if (response.success || response.ok) {
                            $("#xstatus").text("Revised")
                                .removeClass()
                                .addClass("w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none font-semibold px-2 py-0.5 rounded");

                            $spinner.fadeOut();
                            toastr.success("IMBudget Revised successfully!");
                            closeOrRedirect("/imbudgets");
                        } else {
                            alert(response.message || "Failed to revise imbudget.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Revised!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to revise imbudget status.");
                        }
                    },
                });
            });
        });
    </script>

    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        function checkApproval(imbudgetid, action) {
            $.ajax({
                url: `/approval/${imbudgetid}/check/${action}?doctype=IM`,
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
                        toastr.error("You are not authorized to " + action + " this IMBudget.");
                    }
                },
                error: function() {
                    toastr.error("Error checking approval status.");
                }
            });
        }
    </script>

    <script>
        $(function() {
            const listUrl = @json(route('attachments.list', ['doctype' => 'IM', 'refnbr' => $imbudget->imbudgetid]));
            const uploadUrl = @json(route('attachments.upload', ['doctype' => 'IM', 'refnbr' => $imbudget->imbudgetid]));

            function $tbody() {
                return $('#imbudgetAttachmentTbody');
            } // <tbody id="imbudgetAttachmentTbody">

            function renderIMBudgetAttachmentRows(rows) {
                const $tb = $tbody().empty();

                if (!rows || !rows.length) {
                    $tb.append(`
                <tr>
                <td colspan="3" class="p-4 text-center italic text-gray-500 dark:text-gray-400">
                    No attachments found.
                </td>
                </tr>
            `);
                    return;
                }

                rows.forEach(at => {
                    const fileName = at.name || at.display_name || '(no name)';
                    const createdBy = at.created_user ?? at.created_by ?? '-';
                    const dateStr = at.created_at ? dayjs(at.created_at).format('DD MMM YYYY HH:mm:ss') :
                        '-';
                    const linkHtml = at.url ?
                        `<a href="${at.url}" target="_blank"
                    class="flex items-center gap-2 font-medium text-indigo-600 hover:underline dark:text-indigo-400">📎 ${fileName}</a>` :
                        `<span class="text-gray-700 dark:text-gray-300">📎 ${fileName}</span>
                <span class="ml-2  text-sm  text-red-500">(link unavailable)</span>`;

                    $tb.append(`
                <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                <td class="px-3 py-2">${linkHtml}</td>
                <td class="px-3 py-2">${createdBy}</td>
                <td class="px-3 py-2">${dateStr}</td>
                </tr>
            `);
                });
            }

            function refreshIMBudgetAttachments() {
                $.get(listUrl)
                    .done(res => {
                        if (res.success) renderIMBudgetAttachmentRows(res.attachments);
                        else toastr.error(res.message || 'Failed to load attachments.');
                    })
                    .fail(() => toastr.error('Failed to load attachments.'));
            }

            // optional: load saat tab dibuka / page load
            refreshIMBudgetAttachments();

            $('#btnUploadIMBudgetAttachment').on('click', function() {
                const $form = $('#imbudgetAttachmentUploadForm')[0];
                const files = $('#imbudgetAttachFiles')[0].files;

                if (!files || !files.length) {
                    toastr.warning('Please choose at least one file.');
                    return;
                }

                const fd = new FormData($form);
                if (typeof showOverlay === 'function') showOverlay('Uploading');

                $.ajax({
                    url: uploadUrl,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        if (!res || !res.success) {
                            toastr.error(res?.message || 'Upload failed.');
                            return;
                        }
                        toastr.success('Upload success.');
                        $('#imbudgetAttachFiles').val('');
                        // back-end sudah mengembalikan list terbaru
                        renderIMBudgetAttachmentRows(res.attachments || []);
                    },
                    error: function(xhr) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        toastr.error(xhr.responseJSON?.message || 'Upload failed.');
                    }
                });
            });

            $('#btnResetIMBudgetAttachment').on('click', function() {
                $('#imbudgetAttachFiles').val('');
            });
        });
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const imbudgetid = "{{ $imbudget->imbudgetid }}"; // contoh: IM2501010001
            const doctype = "IM";

            loadApproval(imbudgetid, doctype);
        });

        function loadApproval(refnbr, doctype) {
            fetch(`/approval/${refnbr}/${doctype}`)
                .then(response => response.json())
                .then(res => {
                    const tbody = document.querySelector("#approval-table-body");
                    tbody.innerHTML = ""; // reset

                    res.data.forEach(row => {
                        const statusLabel = getStatusLabel(row.status);

                        tbody.innerHTML += `
                            <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                                <td class="px-3 py-2">${row.aprv_leveling}</td>
                                <td class="px-3 py-2">${row.aprv_name}</td>
                                <td class="px-3 py-2">
                                    ${row.aprv_dateafter ? dayjs(row.aprv_dateafter).format('DD MMM YYYY HH:mm:ss') : ''}
                                </td>
                                <td class="px-3 py-2">${statusLabel}</td>
                            </tr>
                        `;
                    });
                })
                .catch(err => console.error("Approval fetch failed →", err));
        }

        function formatDate(dateString) {
            if (!dateString) return "-";
            const d = new Date(dateString);
            const options = {
                year: "numeric",
                month: "short",
                day: "numeric"
            };
            return d.toLocaleDateString("en-US", options);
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

            return `<span class="${statusClass} inline-block rounded-full px-3 py-1  text-sm  font-semibold">${statusText}</span>`;
        }
    </script>

    <script>
        function closeOrRedirect(fallbackUrl = '/imbudgets') {
            // coba tutup tab (berhasil kalau tab dibuka via window.open/target=_blank)
            window.close();

            // fallback kalau browser blok close
            setTimeout(() => {
                // kalau masih belum tertutup, redirect saja
                window.location.href = fallbackUrl;
            }, 300);
        }
    </script>






</x-app-layout>
