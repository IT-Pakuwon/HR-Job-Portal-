<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Canvass', 'url' => route('cslist')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions
                :status="$cs->status"
                :is-approver="$isApprover"
                :has-blocking-im="$hasBlockingIM"
                :im-blocking-id="$cs->imbudgetid ?? null"
                :im-blocking-status="$cs->status_imbudget ?? null"
                :edit-url="url('/editcs/' . $hash)"
            />
        </x-breadcrumb>
        <div class="flex w-full flex-col gap-4 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-col">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                {{-- Left card (CS Info) --}}
                <div class="flex h-[400px] flex-col overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">


                    <header
                        class="sticky top-0 z-10 flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-[8px] dark:border-gray-700 dark:bg-gray-700">
                        @php
                            $bqType = $cs->bqtype;

                            $bqClasses = match ($bqType) {
                                'Jasa' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-800/30 dark:text-indigo-300',
                                'Kontrak'
                                    => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-800/30 dark:text-emerald-300',
                                default => '',
                            };
                        @endphp

                        <h1 class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                            <span
                                class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">
                                ID
                            </span>
                            {{ $cs->csid }}
                            @if ($bqType)
                                <span
                                    class="{{ $bqClasses }} inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold">
                                    {{ $bqType }}
                                </span>
                            @endif
                        </h1>

                        @php
                            $statusText = match ($cs->status) {
                                'D' => 'Revise',
                                'H' => 'Hold',
                                'P' => 'On Progress',
                                'C' => 'Completed',
                                'X' => 'Cancelled',
                                'R' => 'Rejected',
                                default => 'Unknown',
                            };

                            $statusClasses = match ($cs->status) {
                                'H', 'D' => 'bg-blue-100 text-blue-700 dark:bg-blue-800/30 dark:text-blue-300',
                                'P' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800/30 dark:text-yellow-300',
                                'C' => 'bg-green-100 text-green-700 dark:bg-green-800/30 dark:text-green-300',
                                'X', 'R' => 'bg-red-100 text-red-700 dark:bg-red-800/30 dark:text-red-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800/30 dark:text-gray-300',
                            };
                        @endphp

                        <div class="flex items-center gap-3">
                            <span
                                class="{{ $statusClasses }} inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold">
                                {{ $statusText }}
                            </span>
                            {{-- Tombol Print PDF --}}
                            <a href="{{ url('/pdf_cs') }}/{{ $hash }}" target="_blank" rel="noopener">
                                <button title="Klik untuk membuka PDF"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-indigo-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Print PDF
                                </button>
                            </a>

                            {{-- Tombol Export Excel --}}
                            <a href="{{ route('cs.export', $hash) }}">
                                <button title="Klik untuk export ke Excel"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-green-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                                    Export Excel
                                </button>
                            </a>
                        </div>
                    </header>

                    <div class="flex flex-1 flex-col overflow-y-auto px-4 py-[8px]">
                        @php
                            // Build the SPPB/J/K/T link
                            $routeMap = [
                                'PB' => 'showsppbs',
                                'PJ' => 'showsppjs',
                                'PK' => 'showsppks',
                                'PT' => 'showsppts',
                            ];
                            $routeBase = $routeMap[$prefix] ?? null;
                            $docUrl = $routeBase ? url("/{$routeBase}/{$eid_sppbjkt}") : null;

                            $docBtn = $docUrl
                                ? '<a href="' .
                                    e($docUrl) .
                                    '" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">' .
                                    e($docid) .
                                    '</a>'
                                : e($docid);

                            // Reusable layout classes
                            $row = 'flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3';
                            $label = 'flex items-center gap-2 text-gray-500 sm:min-w-40';
                            $value = 'break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1';

                            // Fields
                            $fields = [
                                [
                                    'icon' => 'document-text',
                                    'label' => 'SPPB/J/K/T ID',
                                    'value' => $docBtn,
                                    'is_raw' => true, // to render {!! !!}
                                ],
                                [
                                    'icon' => 'calendar-days',
                                    'label' => 'CS Date',
                                    'value' => $cs->submitdate
                                        ? \Carbon\Carbon::parse($cs->submitdate)->format('d M Y')
                                        : '-',
                                ],
                                [
                                    'icon' => 'building-office',
                                    'label' => 'Company',
                                    'value' => $srcHeader->cpny_id,
                                ],
                                [
                                    'icon' => 'squares-2x2',
                                    'label' => 'Department',
                                    'value' => $srcHeader->department_id,
                                ],
                                [
                                    'icon' => 'user-circle',
                                    'label' => 'User',
                                    'value' => ucwords(strtolower(optional($srcHeader->creator)->name)),
                                ],
                                [
                                    'icon' => 'briefcase',
                                    'label' => 'Purchaser',
                                    'value' => ucwords(strtolower(optional($srcHeader->purchaser)->name)),
                                ],
                            ];

                            if (in_array(strtolower(trim((string) $cs->flag_imbudget)), ['1', 't', 'true'], true) && !empty($cs->imbudgetid)) {
                                $imbUrl = !empty($eid_imbudget) ? url("/showimbudgets/{$eid_imbudget}") : null;

                                $imbLink = $imbUrl
                                    ? '<a href="' .
                                        e($imbUrl) .
                                        '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">' .
                                        e($cs->imbudgetid) .
                                        '</a>'
                                    : e($cs->imbudgetid);

                                $fields[] = [
                                    'icon' => 'banknotes',
                                    'label' => 'IM Unbudget',
                                    'value' => $imbLink,
                                    'is_raw' => true,
                                ];
                            }

                            if (!empty($cs->prev_csid)) {
                                $prevUrl = !empty($eid_cs_prev) ? url("/showcs/{$eid_cs_prev}") : null;

                                $prevLink = $prevUrl
                                    ? '<a href="' .
                                        e($prevUrl) .
                                        '" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">' .
                                        e($cs->prev_csid) .
                                        '</a>'
                                    : e($cs->prev_csid);

                                $fields[] = [
                                    'icon' => 'arrow-uturn-left',
                                    'label' => 'Prev CS',
                                    'value' => $prevLink,
                                    'is_raw' => true,
                                ];
                            }

                            if (in_array($prefix, ['PJ', 'PT'], true) && !empty($cs->bqid)) {
                                // pakai bqid yang benar dari $cs
                                $bqUrl = route('bqcs.show', $eid_bq);

                                $bqLink =
                                    '<a href="' .
                                    e($bqUrl) .
                                    '"
                                                target="_blank"
                                                class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">' .
                                    e($cs->bqid) .
                                    '</a>';

                                $fields[] = [
                                    'icon' => 'hashtag',
                                    'label' => 'BQ ID',
                                    'value' => $bqLink,
                                    'is_raw' => true,
                                ];
                            }

                        @endphp

                        <div class="grid grid-cols-2 gap-x-8 gap-y-[2px] text-sm sm:grid-cols-2">
                            {{-- Top fields --}}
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

                            {{-- Purpose & Note CS --}}
                            <div class="col-span-2 mt-2 flex flex-col gap-3 sm:flex-row">
                                <div class="flex flex-1 items-start gap-3 rounded-md bg-gray-50 p-3 dark:bg-gray-700">
                                    <x-heroicon-o-clipboard-document-list class="h-5 w-5 text-gray-400" />
                                    <div>
                                        <p class="text-base text-gray-500 dark:text-gray-400">Purpose</p>
                                        <p
                                            class="whitespace-pre-line break-words text-base font-medium text-gray-900 dark:text-gray-100">
                                            {{ $srcHeader->keperluan }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-1 items-start gap-3 rounded-md bg-gray-50 p-3 dark:bg-gray-700">
                                    <x-heroicon-o-clipboard-document-check class="h-5 w-5 text-gray-400" />
                                    <div>
                                        <p class="text-base text-gray-500 dark:text-gray-400">Note CS</p>
                                        <p
                                            class="whitespace-pre-line break-words text-base font-medium text-gray-900 dark:text-gray-100">
                                            {{ $cs->csnote }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Right card (Tabs) --}}
                <div x-data="{ activeTab: 'attachment', tabsOpen: true }" class="flex flex-col overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800"
                    :class="tabsOpen ? 'h-[400px]' : 'h-auto self-start'">


                    <div class="flex max-h-[100%] flex-1 flex-col overflow-y-auto">
                        <header
                            class="sticky top-0 z-10 flex items-center rounded-t-xl border-b border-gray-200 bg-white px-6 py-1 dark:border-gray-700 dark:bg-gray-700">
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


                        {{-- Approval tab --}}
                        <div x-show="activeTab === 'approval'" class="flex-1 overflow-y-auto px-4"
                            :class="{ hidden: !tabsOpen }">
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
                        <div x-show="activeTab === 'attachment'" class="flex flex-col flex-1 overflow-y-auto px-4"
                            :class="{ hidden: !tabsOpen }">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="p-3 text-left font-semibold">Filename</th>
                                        <th class="p-3 text-left font-semibold">Type</th>
                                        <th class="p-3 text-left font-semibold">Created By</th>
                                        <th class="p-3 text-left font-semibold">Date</th>
                                    </tr>
                                </thead>
                                <tbody id="allAttachmentTbody"></tbody>
                            </table>
                            @if ($canUpload)
                                <div class="mt-auto border-t border-gray-200 p-4 dark:border-gray-700">
                                    <form id="csAttachmentUploadForm" enctype="multipart/form-data">
                                        @csrf
                                        <div class="flex flex-col gap-3 md:flex-row md:items-center">
                                            <div class="flex-1">
                                                <label for="csAttachFiles"
                                                    class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                    Upload Attachments (CS)
                                                </label>
                                                <div class="flex items-center gap-3">
                                                    <input type="hidden" name="cpnyid"
                                                        value="{{ $cs->cpny_id }}">
                                                    <input type="hidden" name="departementid"
                                                        value="{{ $cs->department_id }}">
                                                    <input type="file" id="csAttachFiles" name="attachments[]"
                                                        multiple
                                                        class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-2 py-[7px] text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100" />
                                                    <button type="button" id="btnUploadCSAttachment"
                                                        class="inline-flex h-[36px] items-center justify-center rounded-md bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                        Upload
                                                    </button>
                                                    <button type="button" id="btnResetCSAttachment"
                                                        class="inline-flex h-[36px] items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                                        Reset
                                                    </button>
                                                </div>
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PDF /
                                                    JPG is recommended.</p>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>

                        {{-- Comments tab --}}
                        <div x-show="activeTab === 'comments'" class="flex-1 overflow-y-auto px-4"
                            :class="{ hidden: !tabsOpen }">
                            <div x-data="{ comments: [], newComment: '', currentUser: 'User1' }" class="flex h-full flex-col">
                                <div id="commentList"
                                    class="custom-scrollbar flex-1 flex-col space-y-4 overflow-y-auto p-4">
                                    <p class="py-4 text-center text-sm italic text-gray-500 dark:text-gray-400">Loading comments...</p>
                                </div>
                                <div class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                                    <input id="commentInput" x-model="newComment" type="text"
                                        placeholder="Write a comment..."
                                        class="flex-1 rounded-lg bg-gray-100 px-3 py-[2px] text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white dark:focus:ring-indigo-400">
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

            <!-- CS Detail -->
            <div class="flex w-full flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                <header
                    class="flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                    <h2 class="text-sm font-bold text-gray-800 dark:text-gray-100">CS Detail</h2>
                    {{-- Button Edit COA --}}
                </header>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-max border-separate border-spacing-0 text-sm">
                        <!-- HEADER -->
                        <thead class="sticky top-0 z-20 bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="w-64 px-3 py-2 text-left">
                                    Inventory Descr / Note
                                </th>
                                <th class="w-20 px-3 py-2 text-center">
                                    Qty / UOM
                                </th>
                                <th class="w-32 px-3 py-2 text-left">
                                    Location
                                </th>
                                <th class="w-32 px-3 py-2 text-left">
                                    Budget Department
                                </th>
                                <th class="w-32 px-3 py-2 text-left">
                                    Last Price
                                </th>

                                @foreach ($vendors as $v)
                                    <th class="align-center px-3 py-2 text-left">
                                        <div class="flex items-start justify-between gap-1">
                                            <div class="space-y-0.5">
                                                <div class="text-sm font-semibold">
                                                    {{ $v['vendorname'] }}
                                                </div>

                                                @if (!empty($v['vendortop_name']))
                                                    <div class="text-sm text-gray-600 dark:text-gray-300">
                                                        Payment Term:
                                                        <span class="font-semibold">{{ $v['vendortop_name'] }}</span>
                                                    </div>
                                                @endif

                                                @if (!empty($v['vendornote']))
                                                    <div class="text-base text-gray-500 dark:text-gray-400">
                                                        Note:
                                                        <span class="italic">{{ $v['vendornote'] }}</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <!-- Tooltip -->
                                            <div class="group relative">
                                                <span
                                                    class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-full bg-gray-300 text-[0.625rem] font-bold">i</span>

                                                <div
                                                    class="absolute right-0 top-5 z-40 hidden w-56 rounded-md border bg-white p-3 text-sm shadow-lg group-hover:block dark:bg-gray-800">
                                                    <div><strong>Contact:</strong> {{ $v['vendorcp'] ?: '-' }}</div>
                                                    <div><strong>Phone:</strong> {{ $v['vendortelp'] ?: '-' }}</div>
                                                    <div><strong>Address:</strong> {{ $v['vendoralamat'] ?: '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <!-- SCROLL BODY WRAPPER -->
                        <tbody>
                            <tr>
                                {{-- 4 kolom fixed (Inventory, Qty, Location, Budget Department, COA) + vendor columns --}}
                                <td colspan="{{ 5 + count($vendors) }}" class="p-0">
                                    <!-- BODY SCROLL -->
                                    <div class="max-h-[200px] overflow-y-auto">
                                        <table class="w-full min-w-max border-separate border-spacing-0 text-sm">
                                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                                @foreach ($csdetail as $row)
                                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 [&>td]:border-b [&>td]:border-gray-200 dark:[&>td]:border-gray-600">
                                                        {{-- Inventory + Note (di bawahnya) --}}
                                                        <td class="w-64 px-3 py-2 align-top">
                                                            <div class="flex flex-col gap-1">

                                                                {{-- Description --}}
                                                                <span
                                                                    class="font-medium text-gray-800 dark:text-gray-100">
                                                                    {{ $row->inventory_descr ?? '-' }}
                                                                </span>

                                                                {{-- Sub Type + Category --}}
                                                                @if (!empty($row->inventory_sub_type) || !empty($row->inventory_category))
                                                                    <div class="mt-1 text-xs text-gray-400">
                                                                        {{ $row->inventory_sub_type ?? '-' }}
                                                                        @if (!empty($row->inventory_sub_type) && !empty($row->inventory_category))
                                                                            -
                                                                        @endif
                                                                        {{ $row->inventory_category ?? '-' }}
                                                                    </div>
                                                                @endif

                                                                {{-- Note --}}
                                                                @if (!empty($row->csnote_detail))
                                                                    <span
                                                                        class="text-base italic text-gray-500 dark:text-gray-400">
                                                                        Note: {{ $row->csnote_detail }}
                                                                    </span>
                                                                @endif

                                                            </div>
                                                        </td>

                                                        {{-- Qty + UOM di bawahnya --}}
                                                        <td class="w-20 px-3 py-2 text-center align-top">
                                                            <div class="flex flex-col items-center gap-1">
                                                                <input type="text" readonly
                                                                    class="w-16 rounded border bg-gray-50 text-center text-sm dark:bg-gray-700"
                                                                    value="{{ number_format($row->qty, 2, ',', '.') }}">
                                                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                                                    {{ $row->uom }}
                                                                </span>
                                                            </div>
                                                        </td>

                                                        {{-- Location: location_id - sub_location_id --}}
                                                        <td class="w-32 px-3 py-2 align-top">
                                                            @php
                                                                $loc = optional($row->location)->location_name ?? '';
                                                                $subl =
                                                                    optional($row->subLocation)->sub_location_name ??
                                                                    '';
                                                            @endphp
                                                            @if ($loc || $subl)
                                                                {{ $loc }}@if ($loc && $subl)
                                                                    -
                                                                @endif{{ $subl }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>

                                                        {{-- Budget Department --}}
                                                        {{-- <td class="w-32 px-3 py-2 align-top">
                                                            {{ $row->budget_department_fin_id ?? '-' }} -
                                                            {{ $row->budget_account_id ?? '-' }}
                                                            <br>
                                                            <strong>
                                                                Business Unit : {{ $row->budget_business_unit_id }}
                                                            </strong>
                                                        </td> --}}

                                                        <td class="w-32 px-3 py-2 align-top">

                                                            <div class="group relative inline-block cursor-help">

                                                                @php
                                                                    $budgetData = $row->budget_data;

                                                                    $budget = (float) ($budgetData->totalbudget ?? 0);
                                                                    $additional =
                                                                        (float) ($budgetData->totalbudget_add ?? 0);
                                                                    $reserved =
                                                                        (float) ($budgetData->total_reserve ?? 0);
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
                                                                    data-desc="{{ $row->budget_activity_descr }}"
                                                                    data-detail="{{ \App\Models\BudgetDetail::detailText($row) }}"
                                                                    data-account="{{ $row->budget_account_id }}"
                                                                    data-coa="{{ optional($row->budget_data)->account_descr }}"
                                                                    data-bu="{{ $row->budget_business_unit_id }}"
                                                                    data-perpost="{{ $row->budget_perpost }}">

                                                                    <div
                                                                        class="flex flex-wrap items-start gap-2 text-sm leading-tight">

                                                                        {{-- Department --}}
                                                                        @if (!empty($row->budget_department_fin_id))
                                                                            <span
                                                                                class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                                                                                {{ $row->budget_department_fin_id }}
                                                                            </span>
                                                                        @endif

                                                                        {{-- Business Unit --}}
                                                                        @if (!empty($row->budget_business_unit_id))
                                                                            <span
                                                                                class="rounded-md bg-purple-100 px-2 py-0.5 text-xs font-semibold text-purple-700">
                                                                                {{ $row->budget_business_unit_id }}
                                                                            </span>
                                                                        @endif

                                                                        {{-- Account --}}
                                                                        <span class="font-semibold text-gray-700 dark:text-gray-300">
                                                                            {{ $row->budget_account_id ?? '-' }}
                                                                        </span>

                                                                        <span class="text-gray-400">•</span>

                                                                        {{-- Activity --}}
                                                                        <span
                                                                            class="max-w-[200px] whitespace-normal break-words text-gray-500 dark:text-gray-400">
                                                                            {{ $row->budget_activity_descr ?? '-' }}
                                                                        </span>

                                                                    </div>
                                                                </div>

                                                                <div id="budgetTooltip"
                                                                    class="fixed z-[9999] hidden w-80 rounded-lg border border-gray-200 bg-white p-4 text-sm shadow-xl dark:bg-gray-800 dark:border-gray-700">

                                                                    <!-- HEADER -->
                                                                    <div class="mb-2 border-b pb-2">
                                                                        <div id="ttDesc"
                                                                            class="font-semibold text-gray-800 dark:text-gray-200"></div>
                                                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                                                            <span id="ttAccount"></span> •
                                                                            <span id="ttCoa"></span>
                                                                        </div>
                                                                        <div class="text-xs text-gray-400">
                                                                            BU: <span id="ttBU"></span>
                                                                        </div>
                                                                    </div>

                                                                    <!-- BODY -->
                                                                    <div class="space-y-1 text-sm">

                                                                        <div class="flex justify-between gap-3">
                                                                            <span class="shrink-0">Activity Detail</span>
                                                                            <span id="ttDetail" class="text-right"></span>
                                                                        </div>

                                                                        <div class="flex justify-between">
                                                                            <span>Budget Post</span>
                                                                            <span id="ttPerpost"></span>
                                                                        </div>

                                                                        <div class="flex justify-between">
                                                                            <span>Budget</span>
                                                                            <span id="ttBudget"></span>
                                                                        </div>

                                                                        <div class="flex justify-between">
                                                                            <span>Additional</span>
                                                                            <span id="ttAdditional"></span>
                                                                        </div>

                                                                        <div class="flex justify-between">
                                                                            <span>Reserved</span>
                                                                            <span id="ttReserved"></span>
                                                                        </div>

                                                                        <div class="flex justify-between">
                                                                            <span>Used</span>
                                                                            <span id="ttUsed"></span>
                                                                        </div>

                                                                        <div
                                                                            class="flex justify-between border-t pt-2 font-semibold">
                                                                            <span>Available</span>
                                                                            <span id="ttAvailable"></span>
                                                                        </div>

                                                                    </div>
                                                                </div>

                                                            </div>

                                                        </td>

                                                        <td class="w-32 px-3 py-2 align-top">
                                                            {{ number_format((float) ($row->inventory_last_price ?? 0), 2, ',', '.') }}
                                                            <button type="button"
                                                                class="btn-lastprice inline-flex h-7 w-7 items-center justify-center rounded border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                                                                title="View Last Price History"
                                                                data-inventoryid="{{ $row->inventoryid }}"
                                                                data-inventorydescr="{{ $row->inventory_descr ?? '' }}"
                                                                data-cpnyid="{{ $cs->cpny_id ?? $srcHeader->cpny_id ?? '' }}"
                                                                data-csdate="{{ optional($cs)->csdate ? \Carbon\Carbon::parse($cs->csdate)->format('Y-m-d') : '' }}">
                                                                🔍
                                                            </button>
                                                        </td>


                                                        {{-- Harga per vendor --}}
                                                        @foreach ($vendors as $v)
                                                            @php
                                                                $i = $v['i'];
                                                                $prc = (float) $row->{"vendorprice{$i}"};
                                                                $tot = (float) $row->{"vendortotalprice{$i}"};
                                                                $sel = (bool) $row->{"vendor{$i}selected"};
                                                            @endphp

                                                            <td class="w-48 px-3 py-2 align-top">
                                                                <div class="space-y-1">
                                                                    <input type="text" readonly
                                                                        class="w-full rounded border bg-gray-50 px-1 text-right text-sm dark:bg-gray-700"
                                                                        value="{{ number_format($prc, 2, ',', '.') }}">

                                                                    <div
                                                                        class="flex items-center justify-center gap-2">
                                                                        <input type="radio"
                                                                            class="h-3 w-3 text-indigo-600"
                                                                            {{ $sel ? 'checked' : '' }} disabled>
                                                                        <span class="text-sm font-semibold">
                                                                            Total :
                                                                            {{ number_format($tot, 2, ',', '.') }}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        </tbody>

                        <!-- FOOTER -->
                        <tfoot class="sticky bottom-0 z-20 bg-gray-50 dark:bg-gray-700/40">
                            <tr>
                                {{-- 4 kolom summary di kiri --}}
                                <td colspan="5" class="px-3 py-2 text-right font-semibold">
                                    Summary
                                </td>

                                {{-- Summary per vendor --}}
                                @foreach ($vendors as $v)
                                    <td class="w-48 space-y-1 px-3 py-2">
                                        <div class="flex justify-between">
                                            <span>Total:</span>
                                            <span>
                                                Rp {{ number_format($v['total'], 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="flex justify-between">
                                            <div class="flex w-full justify-between">
                                                <span>PPN:</span>
                                                <span>{{ $v['ppn'] }}%</span>
                                            </div>
                                        </div>

                                        <div class="flex justify-between">
                                            <span>Grand:</span>
                                            <span>
                                                Rp {{ number_format($v['grand'], 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="flex justify-between">
                                            <span>Selected:</span>
                                            <span>
                                                Rp {{ number_format($v['selected_grand'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Modal Last Price History --}}
            <div id="lastPriceModal" class="fixed inset-0 z-[4000] hidden">
                <div id="lastPriceModalOverlay" class="absolute inset-0 bg-black/50  "></div>

                <div
                    class="absolute left-1/2 top-1/2 w-[96vw] max-w-7xl -translate-x-1/2 -translate-y-1/2 rounded-xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b px-4 py-3 dark:border-gray-700">
                        <div class="flex flex-col">
                            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Last Price History</h3>
                            <h3 id="lpTitle" class="text-sm font-semibold text-gray-800 dark:text-gray-100"></h3>
                            {{-- <div id="lpTitle" class=" text-sm  text-gray-500 dark:text-gray-300"></div> --}}
                        </div>
                        <button id="lastPriceModalClose"
                            class="rounded px-2 py-1 text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">✖</button>
                    </div>

                    <div class="p-4">
                        <div id="lpLoading" class="mb-3 hidden text-sm text-gray-600 dark:text-gray-300">
                            Loading...
                        </div>

                        <div class="max-h-[60vh] overflow-auto rounded border border-gray-200 dark:border-gray-700">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold">PO Nbr</th>
                                        <th class="px-3 py-2 text-left font-semibold">PO Date</th>
                                        <th class="px-3 py-2 text-left font-semibold">Company</th>
                                        <th class="px-3 py-2 text-left font-semibold">CS ID</th>
                                        <th class="px-3 py-2 text-left font-semibold">Vendor</th>
                                        <th class="px-3 py-2 text-right font-semibold">Unit Cost</th>
                                        <th class="px-3 py-2 text-left font-semibold">Purchaser</th>
                                    </tr>
                                </thead>
                                <tbody id="lpBody"
                                    class="divide-y divide-gray-100 bg-white dark:divide-gray-700 dark:bg-gray-800">
                                    <!-- rows by JS -->
                                </tbody>
                            </table>
                        </div>

                        <div id="lpEmpty" class="mt-3 hidden text-sm text-gray-500 dark:text-gray-300">
                            No history found.
                        </div>
                    </div>
                </div>
            </div>


            {{-- Modal Edit COA --}}
            <div id="editCoaModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40">
                <div class="w-full max-w-6xl rounded-xl bg-white shadow-lg dark:bg-gray-800">
                    {{-- Header modal --}}
                    <div
                        class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                            Edit COA
                        </h3>
                        <button id="btnCloseEditCoa"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-700">
                            ✕
                        </button>
                    </div>

                    {{-- Body modal: table --}}
                    <div class="max-h-[60vh] overflow-y-auto px-4 py-3">
                        <table class="w-full min-w-max border-separate border-spacing-0 text-sm">
                            <thead
                                class="bg-gray-100 text-sm font-semibold uppercase tracking-wide text-gray-600 dark:bg-gray-700 dark:text-gray-200">
                                <tr>
                                    <th class="w-64 px-3 py-2 text-left">
                                        Inventory Descr / Note
                                    </th>
                                    <th class="w-24 px-3 py-2 text-center">
                                        Qty / UOM
                                    </th>
                                    <th class="w-32 px-3 py-2 text-left">
                                        Location
                                    </th>
                                    <th class="w-40 px-3 py-2 text-left">
                                        COA
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="editCoaTableBody">
                                @foreach ($csdetail as $row)
                                    <tr data-row-id="{{ $row->id }}" data-cpny="{{ $row->budget_cpny_id }}"
                                        data-dept="{{ $row->budget_department_fin_id }}"
                                        data-perpost="{{ $row->budget_perpost }}">

                                        <td>{{ $row->inventory_descr }}<br>
                                            <span class="text-base text-gray-500 dark:text-gray-400">{{ $row->csnote_detail }}</span>
                                        </td>

                                        <td class="text-center">
                                            {{ number_format($row->qty, 2, ',', '.') }} <br>
                                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ $row->uom }}</span>
                                        </td>

                                        <td>{{ $row->location_id }} - {{ $row->sub_location_id }}</td>

                                        <td>
                                            <select class="coa-select w-full" data-row-id="{{ $row->id }}">
                                                @if ($row->budget_account_id)
                                                    <option value="{{ $row->budget_account_id }}" selected>
                                                        {{ $row->budget_account_id }} -
                                                        {{ $row->budget_account_name }}
                                                    </option>
                                                @endif
                                            </select>
                                        </td>

                                    </tr>
                                @endforeach
                            </tbody>

                        </table>
                    </div>

                    {{-- Footer modal --}}
                    <div
                        class="flex items-center justify-end gap-2 border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                        <button id="btnCancelEditCoa"
                            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                            Cancel
                        </button>
                        <button id="btnSaveEditCoa"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            Save
                        </button>
                    </div>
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

            @if (!empty($showImBudgetCancelInfo))
                <div
                    class="mt-3 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-700 dark:bg-red-900/30 dark:text-red-300">
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5">⚠️</span>
                        <div>
                            <p class="font-semibold">Informasi IM Budget</p>
                            <p>Jika dokumen ini di-reject, IM Budget terkait akan di-cancel.</p>
                        </div>
                    </div>
                </div>
            @endif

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

            @if (!empty($showImBudgetCancelInfo))
                <div
                    class="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                    <div class="flex items-start gap-2">
                        <span class="mt-0.5">⚠️</span>
                        <div>
                            <p class="font-semibold">Informasi IM Budget</p>
                            <p>Jika dokumen ini di-revise, IM Budget terkait akan di-cancel.</p>
                        </div>
                    </div>
                </div>
            @endif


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

    @include('partials.private-note-widget', ['doctype' => 'CS', 'refnbr' => $cs->csid])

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
            const csid = "{{ $cs->csid }}";
            const doctype = "CS";

            loadComments(csid, doctype);

            attachMentionAutocomplete({
                inputSelector: '#commentInput',
                fetchUrlFn: () => `/mentionable-users/${doctype}/${csid}`,
            });

            function loadComments(refnbr, doctype) {
                let commentList = $('#commentList');
                commentList.html('<p class="text-gray-500 text-sm italic dark:text-gray-400">Loading comments...</p>');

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
                                <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-lg mb-2">
                                    <p class=" text-sm  font-semibold">
                                        ${comment.username}
                                        <span class="text-sm text-gray-500 dark:text-gray-400">(${timeAgo})</span>
                                    </p>
                                    <p class="text-gray-800 text-sm dark:text-gray-200">${highlightMentions(comment.message)}</p>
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
                    url: `/comments/${doctype}/${csid}`,
                    type: 'POST',
                    data: {
                        comment: input,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === "success") {
                            loadComments(csid, doctype);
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
            const csid = "{{ $cs->csid }}";
            approveCSWithIMCheck(csid);
        });

        function approveCSWithIMCheck(csid) {
            const $spinner = $("#loadingSpinnerContainer");
            $spinner.fadeIn();

            $.ajax({
                url: `/cs/${encodeURIComponent(csid)}/approve`,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    // CASE: perlu konfirmasi generate IM
                    if (res?.need_confirm_generate_im) {
                        $spinner.fadeOut();
                        Swal.fire({
                            title: 'Generate IMBudget?',
                            text: res.message || 'Generate IMBudget sekarang dan set status IM = HOLD.',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Yes, generate',
                            cancelButtonText: 'No'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // kirim ulang dengan konfirmasi
                                $spinner.fadeIn();
                                $.ajax({
                                    url: `/cs/${encodeURIComponent(csid)}/approve`,
                                    type: "POST",
                                    data: {
                                        _token: "{{ csrf_token() }}",
                                        confirm_generate_im: 1
                                    },
                                    success: function(res2) {
                                        $spinner.fadeOut();
                                        if (res2?.code === 'IM_CREATED_HOLD') {
                                            toastr.success(res2.message ||
                                                'IMBudget dibuat & di-HOLD.');
                                            // opsional: arahkan user ke dokumen IM
                                            if (res2.imbudget_show_url) {
                                                window.location.href = res2
                                                    .imbudget_show_url;
                                            }
                                        } else if (res2?.success) {
                                            toastr.success(res2.message || 'Success');
                                            // window.location.href = "/dashboard";
                                            closeOrRedirect("/dashboard");
                                        } else {
                                            toastr.error(res2?.message || 'Failed');
                                        }
                                    },
                                    error: function(xhr) {
                                        $spinner.fadeOut();
                                        toastr.error(xhr.responseJSON?.message ||
                                            'Gagal generate IMBudget.');
                                    }
                                });
                            }
                        });
                        return;
                    }

                    // CASE: IM masih on progress → blok approve
                    if (res?.code === 'IM_IN_PROGRESS') {
                        $spinner.fadeOut();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Tidak bisa approve',
                            text: 'Masih On Progress IM.'
                        });
                        return;
                    }

                    // CASE: approve CS normal selesai / next approver
                    $spinner.fadeOut();
                    if (res?.success) {
                        toastr.success(res.message || 'CS approved successfully!');
                        // window.location.href = "/dashboard";
                        closeOrRedirect("/dashboard");
                    } else {
                        toastr.error(res?.message || 'Approve failed.');
                    }
                },
                error: function(xhr) {
                    $spinner.fadeOut();
                    if (xhr.status === 403) {
                        toastr.error(xhr.responseJSON?.message || "You are not authorized to approve this CS.");
                    } else {
                        toastr.error(xhr.responseJSON?.message || "Error: Unable to approve CS.");
                    }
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
                let csid = "{{ $cs->csid }}";
                checkApproval(csid, "reject");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Reject
            $(document).on("click", "#cancelRejectBtn", function() {
                $("#rejectTaskModal").addClass("hidden");
            });

            // Saat tombol "Reject" ditekan, proses perubahan status
            $(document).on("click", "#confirmRejectBtn", function() {
                let csid = "{{ $cs->csid }}"; // Ambil ID tugas dari modal detail
                let rejectReason = $("#rejectReason").val().trim();

                if (rejectReason === "") {
                    toastr.error("Please provide a reason for rejection.");
                    return;
                }

                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/cs/${csid}/reject`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: csid,
                        reason: rejectReason
                    },
                    success: function(response) {
                        if (response.success) {
                            // alert("Task has been rejected successfully.");

                            // Update status di modal cs
                            $("#xstatus").text("Rejected")
                                .removeClass()
                                .addClass(
                                    "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                                );
                            $spinner.fadeOut();

                            // window.location.href = "/dashboard";
                            closeOrRedirect("/dashboard");
                        } else {
                            alert("Failed to reject cs.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Rejected!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to reject cs status.");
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
                let csid = "{{ $cs->csid }}";
                checkApproval(csid, "revise");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Revise
            $(document).on("click", "#cancelReviseBtn", function() {
                $("#reviseTaskModal").addClass("hidden");
            });

            // Saat tombol "Revise" ditekan, proses perubahan status
            $(document).on("click", "#confirmReviseBtn", function() {
                let csid = "{{ $cs->csid }}"; // Ambil ID tugas dari modal detail
                let reviseReason = $("#reviseReason").val().trim();

                if (reviseReason === "") {
                    toastr.error("Please provide a reason for revise.");
                    return;
                }
                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/cs/${csid}/revise`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: csid,
                        reason: reviseReason
                    },
                    success: function(response) {
                        if (response.success) {
                            // alert("Task has been reviseed successfully.");

                            // Update status di modal cs
                            $("#xstatus").text("Revised")
                                .removeClass()
                                .addClass(
                                    "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                                );
                            $spinner.fadeOut();
                            // window.location.href = "/dashboard";
                            closeOrRedirect("/dashboard");
                        } else {
                            alert("Failed to revise cs.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Revised!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to revise cs status.");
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
        function checkApproval(spptid, action) {
            $.ajax({
                url: `/approval/${spptid}/check/${action}?doctype=CS`,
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
                        toastr.error("You are not authorized to " + action + " this CS.");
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
            // API khusus CS
            const listUrl = @json(route('attachments.list', ['doctype' => 'CS', 'refnbr' => $cs->csid]));
            const uploadUrl = @json(route('attachments.upload', ['doctype' => 'CS', 'refnbr' => $cs->csid]));

            // Data awal dari server (punya signed URL juga) —> dipakai untuk render awal biar langsung tampil
            const prefix = @json($prefix); // 'PB' / 'PJ' / 'PK' / 'PT'
            const bjktStatic = (@json($attachmentBJKT ?? []))
                .map(a => ({
                    id: a.id ?? null,
                    name: a.display_name,
                    display_name: a.display_name,
                    created_by: a.created_by,
                    created_user: a.created_by,
                    created_at: a.created_at,
                    url: a.url,
                    type: prefix
                }));

            const csInitial = (@json($attachmentCS ?? []))
                .map(a => ({
                    id: a.id ?? null,
                    name: a.display_name,
                    display_name: a.display_name,
                    created_by: a.created_by,
                    created_user: a.created_by,
                    created_at: a.created_at,
                    url: a.url,
                    type: 'CS'
                }));

            function $tbody() {
                return $('#allAttachmentTbody');
            }

            function renderAllAttachments(csRows) {
                const $tb = $tbody().empty();
                // normalisasi csRows dari API
                const csNorm = (csRows || []).map(a => ({
                    id: a.id ?? null,
                    name: a.name || a.display_name || '(no name)',
                    display_name: a.display_name || a.name || '(no name)',
                    created_by: a.created_by || a.created_user || '-',
                    created_user: a.created_user || a.created_by || '-',
                    created_at: a.created_at || null,
                    url: a.url || null,
                    type: 'CS'
                }));

                const merged = [...bjktStatic, ...csNorm];

                if (!merged.length) {
                    $tb.append(`
                <tr>
                <td colspan="4" class="p-4 text-center italic text-gray-500 dark:text-gray-400">
                    No attachments found.
                </td>
                </tr>
            `);
                    return;
                }

                merged.forEach(at => {
                    const fileName = at.name || at.display_name || '(no name)';
                    const dateStr = at.created_at ? dayjs(at.created_at).format('DD MMM YYYY HH:mm:ss') :
                        '-';
                    const linkHtml = at.url ?
                        `<a href="${at.url}" target="_blank"
                    class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">📎 ${fileName}</a>` :
                        `<span class="font-medium text-gray-700 dark:text-gray-300">📎 ${fileName}</span>
                <span class="ml-2  text-sm  text-red-500">(link unavailable)</span>`;

                    $tb.append(`
                <tr class="border-b border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                <td class="px-3 py-2">${linkHtml}</td>
                <td class="px-3 py-2">${at.type || ''}</td>
                <td class="px-3 py-2">${at.created_by || at.created_user || '-'}</td>
                <td class="px-3 py-2">${dateStr}</td>
                </tr>
            `);
                });
            }

            // Render awal pakai data server (cepat tampil)
            renderAllAttachments(csInitial);

            // Jika perlu refresh CS dari API (mis. signed URL baru), panggil ini
            function refreshCSAttachments() {
                $.get(listUrl)
                    .done(res => {
                        if (res.success) renderAllAttachments(res.attachments || []);
                        else toastr.error(res.message || 'Failed to load attachments.');
                    })
                    .fail(() => toastr.error('Failed to load attachments.'));
            }

            // Upload khusus CS
            $('#btnUploadCSAttachment').on('click', function() {
                const $form = $('#csAttachmentUploadForm')[0];
                const files = $('#csAttachFiles')[0].files;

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
                        $('#csAttachFiles').val('');
                        // Back-end sudah mengembalikan list CS terbaru -> merge lagi dengan BJKT statis
                        renderAllAttachments(res.attachments || []);
                    },
                    error: function(xhr) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        toastr.error(xhr.responseJSON?.message || 'Upload failed.');
                    }
                });
            });

            $('#btnResetCSAttachment').on('click', function() {
                $('#csAttachFiles').val('');
            });
        });
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const csid = "{{ $cs->csid }}"; // contoh: PT2501010001
            const doctype = "CS";

            loadApproval(csid, doctype);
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
                                <td class="px-3 py-[2px]">${row.aprv_leveling}</td>
                                <td class="px-3 py-[2px]">${row.aprv_name}</td>
                                <td class="px-3 py-[2px]">
                                    ${row.aprv_dateafter ? dayjs(row.aprv_dateafter).format('DD MMM YYYY HH:mm:ss') : ''}
                                </td>
                                <td class="px-3 py-[2px]">${statusLabel}</td>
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    {{-- Select2 CSS & JS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        .select2-container--default .select2-selection--single {
            height: 32px;
            border-radius: 0.375rem;
            border: 1px solid #d1d5db;
            background-color: #ffffff;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px;
            padding-left: 0.5rem;
            font-size: 0.875rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px;
        }
    </style>

    <script>
        function formatNumID(n) {
            n = Number(n || 0);
            return n.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function openLastPriceModal() {
            $('#lastPriceModal').removeClass('hidden');
        }

        function closeLastPriceModal() {
            $('#lastPriceModal').addClass('hidden');
            $('#lpBody').empty();
            $('#lpEmpty').addClass('hidden');
            $('#lpLoading').addClass('hidden');
            $('#lpTitle').text('');
        }

        $('#lastPriceModalClose, #lastPriceModalOverlay').on('click', closeLastPriceModal);
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') closeLastPriceModal();
        });

        $(document).on('click', '.btn-lastprice', function() {
            const inventoryid = String($(this).data('inventoryid') || '');
            const inventorydescr = String($(this).data('inventorydescr') || '');
            const cpnyid = String($(this).data('cpnyid') || '');
            const csdate = String($(this).data('csdate') || '');

            if (!inventoryid) {
                toastr.error('Inventory ID kosong.');
                return;
            }

            $('#lpTitle').text(inventoryid + (inventorydescr ? (' — ' + inventorydescr) : ''));
            $('#lpBody').empty();
            $('#lpEmpty').addClass('hidden');
            $('#lpLoading').removeClass('hidden');

            openLastPriceModal();

            $.ajax({
                url: "{{ route('cs.lastprice.history') }}",
                method: "GET",
                data: {
                    inventoryid: inventoryid,
                    cpny_id: cpnyid,
                    csdate: csdate
                },
                success: function(res) {
                    $('#lpLoading').addClass('hidden');

                    const rows = (res && res.data) ? res.data : [];
                    if (!rows.length) {
                        $('#lpEmpty').removeClass('hidden');
                        return;
                    }

                    rows.forEach(r => {
                        const url = `/showpo/${r.eid}`;
                        const tr = `
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-3 py-2">
                                    ${r.eid
                                        ? `<a href="/showpo/${r.eid}"
                                            target="_blank"
                                            class="font-semibold text-indigo-600 hover:underline">
                                            ${r.ponbr ?? ''}
                                        </a>`
                                        : (r.ponbr ?? '')
                                    }
                                </td>
                                <td class="px-3 py-2">${r.podate ?? ''}</td>
                                <td class="px-3 py-2">${r.cpny_id ?? ''}</td>
                                <td class="px-3 py-2">${r.csid ?? ''}</td>
                                <td class="px-3 py-2">${r.vendorname ?? ''}</td>
                                <td class="px-3 py-2 text-right font-semibold">${formatNumID(r.unitcost)}</td>
                                <td class="px-3 py-2">${r.purchaser ?? ''}</td>
                            </tr>
                        `;
                        $('#lpBody').append(tr);
                    });
                },
                error: function(xhr) {
                    $('#lpLoading').addClass('hidden');
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON
                        .message : 'Gagal ambil history.';
                    toastr.error(msg);
                }
            });
        });
    </script>

    <script>
        function closeOrRedirect(fallbackUrl = '/dashboard') {
            // coba tutup tab (berhasil kalau tab dibuka via window.open/target=_blank)
            window.close();

            // fallback kalau browser blok close
            setTimeout(() => {
                // kalau masih belum tertutup, redirect saja
                window.location.href = fallbackUrl;
            }, 300);
        }
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const tooltip = document.getElementById("budgetTooltip");

            if (!tooltip) return;

            // FORMAT NUMBER (IDR style)
            function formatNumber(num) {
                return Number(num || 0).toLocaleString("id-ID");
            }

            // SHOW TOOLTIP
            function showTooltip(el, e) {

                const data = el.dataset;

                // Header
                document.getElementById("ttDesc").innerText = data.desc || "-";
                document.getElementById("ttAccount").innerText = data.account || "-";
                document.getElementById("ttCoa").innerText = data.coa || "-";
                document.getElementById("ttBU").innerText = data.bu || "-";
                document.getElementById("ttPerpost").innerText = data.perpost || "-";
                document.getElementById("ttDetail").innerText = data.detail || "-";

                // Numbers
                const budget = Number(data.budget || 0);
                const additional = Number(data.additional || 0);
                const reserved = Number(data.reserved || 0);
                const used = Number(data.used || 0);
                const available = Number(data.available || 0);

                document.getElementById("ttBudget").innerText = formatNumber(budget);
                document.getElementById("ttAdditional").innerText = formatNumber(additional);
                document.getElementById("ttReserved").innerText = formatNumber(reserved);
                document.getElementById("ttUsed").innerText = formatNumber(used);

                const availableEl = document.getElementById("ttAvailable");
                availableEl.innerText = formatNumber(available);

                // COLOR LOGIC
                availableEl.classList.remove("text-emerald-500", "text-red-500");

                if (available < 0) {
                    availableEl.classList.add("text-red-500");
                } else {
                    availableEl.classList.add("text-emerald-500");
                }

                tooltip.classList.remove("hidden");
                moveTooltip(e);
            }

            // MOVE TOOLTIP
            function moveTooltip(e) {

                const padding = 16;
                const tooltipWidth = tooltip.offsetWidth;
                const tooltipHeight = tooltip.offsetHeight;

                let left = e.pageX + 15;
                let top = e.pageY + 15;

                const viewportWidth = window.innerWidth;
                const viewportHeight = window.innerHeight;

                // Prevent overflow RIGHT
                if (left + tooltipWidth + padding > viewportWidth) {
                    left = e.pageX - tooltipWidth - 15;
                }

                // Prevent overflow BOTTOM
                if (top + tooltipHeight + padding > viewportHeight) {
                    top = e.pageY - tooltipHeight - 15;
                }

                tooltip.style.left = left + "px";
                tooltip.style.top = top + "px";
            }

            // HIDE TOOLTIP
            function hideTooltip() {
                tooltip.classList.add("hidden");
            }

            // EVENT DELEGATION (IMPORTANT for dynamic tables)
            document.addEventListener("mouseover", function(e) {
                const el = e.target.closest(".budget-trigger");
                if (!el) return;

                showTooltip(el, e);
            });

            document.addEventListener("mousemove", function(e) {
                const el = e.target.closest(".budget-trigger");
                if (!el) return;

                moveTooltip(e);
            });

            document.addEventListener("mouseout", function(e) {
                if (!e.target.closest(".budget-trigger")) return;

                hideTooltip();
            });

        });
    </script>





</x-app-layout>
