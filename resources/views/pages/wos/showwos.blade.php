<x-app-layout>
    <x-spp-form-styles />

    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Work Order', 'url' => route('wos')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions
                :status="$wo->status"
                :is-approver="$isApprover"
                :edit-url="url('/editwos/' . $hash)"
            />
        </x-breadcrumb>
        <div class="flex w-full flex-col gap-4 xl:flex-col">
             <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                {{-- Left card (WO Info) --}}
                <div class="flex flex-1 flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                    <header
                        class="sticky top-0 z-10 flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-white px-6 py-[8px] dark:border-gray-700 dark:bg-gray-700">
                        <h1 class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                            <span
                                class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">
                                ID
                            </span>
                            {{ $wo->woid }}
                        </h1>

                        @php
                            $statusText = match ($wo->status) {
                                'D' => 'Revise',
                                'P' => 'On Progress',
                                'C' => 'Completed',
                                'X' => 'Cancelled',
                                'R' => 'Rejected',
                                default => 'Unknown',
                            };

                            $statusClasses = match ($wo->status) {
                                'D' => 'bg-blue-100 text-blue-700 dark:bg-blue-800/30 dark:text-blue-300',
                                'P' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800/30 dark:text-yellow-300',
                                'C' => 'bg-green-100 text-green-700 dark:bg-green-800/30 dark:text-green-300',
                                'X', 'R' => 'bg-red-100 text-red-700 dark:bg-red-800/30 dark:text-red-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800/30 dark:text-gray-300',
                            };
                        @endphp

                        <div class="flex items-center gap-3">
                            <spanPI
                                class="{{ $statusClasses }} inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold transition-colors duration-200">
                                {{ $statusText }}
                            </spanPI>

                            {{-- Dropdown Print --}}
                            <div class="relative">
                                <button id="printMenuBtn"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-indigo-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Print PDF
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div id="printMenu"
                                    class="absolute right-0 z-20 mt-2 hidden w-48 overflow-hidden rounded-md border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-800">
                                    <a href="{{ route('wos.print', ['hash' => $hash]) }}?variant=default"
                                        target="_blank"
                                        class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700">
                                        Print WO
                                    </a>
                                    <a href="{{ route('wos.print', ['hash' => $hash]) }}?variant=tenant" target="_blank"
                                        class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700">
                                        Print WO Tenant
                                    </a>
                                </div>
                            </div>
                        </div>

                    </header>
                    <div class="flex flex-1 flex-col overflow-y-auto px-4 py-[8px]">
                        @php
                            $row = 'flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3';
                            $label = 'flex items-center gap-2 text-gray-500 sm:min-w-40';
                            $value = 'break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1';

                            $biayaFormatted = is_numeric($wo->biaya_wo ?? null)
                                ? 'Rp ' . number_format((float) $wo->biaya_wo, 2, ',', '.')
                                : '-';

                            $budgetText =
                                $wo->budget_use === 'Pemberi Kerja'
                                    ? 'Pemberi Kerja'
                                    : ($wo->budget_use === 'Penerima Kerja'
                                        ? 'Penerima Kerja'
                                        : '-');

                            $fields = [
                                ['icon' => 'building-office', 'label' => 'Company', 'value' => $wo->cpny_id],
                                ['icon' => 'squares-2x2', 'label' => 'Department', 'value' => $wo->department_id],
                                [
                                    'icon' => 'calendar',
                                    'label' => 'Date',
                                    'value' => date('j F Y', strtotime($wo->wodate)),
                                ],
                                [
                                    'icon' => 'user-circle',
                                    'label' => 'Created User',
                                    'value' => ucwords(strtolower(optional($wo->creator)->name)),
                                ],
                                ['icon' => 'document-text', 'label' => 'WO Type', 'value' => $wo->wotype],
                                ['icon' => 'question-mark-circle', 'label' => 'WO Request', 'value' => $wo->worequest],
                                [
                                    'icon' => 'wrench-screwdriver',
                                    'label' => 'Jenis Pekerjaan',
                                    'value' => optional($wo->worktype)->worktype_name ?? $wo->worktypeid,
                                ],
                                [
                                    'icon' => 'wrench',
                                    'label' => 'Sub Jenis Pekerjaan',
                                    'value' => optional($wo->subworktype)->subworktype_name ?? $wo->subworktypeid,
                                ],
                                ['icon' => 'user', 'label' => 'PIC Request', 'value' => $wo->picrequester],
                                ['icon' => 'banknotes', 'label' => 'Biaya WO', 'value' => $biayaFormatted],
                                [
                                    'icon' => 'map-pin',
                                    'label' => 'Location',
                                    'value' => optional($wo->location)->location_name ?? $wo->location_id,
                                ],
                                [
                                    'icon' => 'map',
                                    'label' => 'Sub Location',
                                    'value' => optional($wo->sublocation)->sub_location_name ?? $wo->sub_location_id,
                                ],
                                ['icon' => 'currency-dollar', 'label' => 'Budget', 'value' => $budgetText],
                            ];
                        @endphp

                        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">

                            {{-- ✅ NORMAL FIELD LOOP --}}
                            @foreach ($fields as $f)
                                <div class="{{ $row }}">
                                    <div class="{{ $label }}">
                                        <x-dynamic-component :component="'heroicon-o-' . $f['icon']" class="h-5 w-5 text-gray-400" />
                                        <span>{{ $f['label'] }}</span>
                                    </div>

                                    <span class="{{ $value }}">{{ $f['value'] }}</span>
                                </div>
                            @endforeach


                            {{-- ✅ RELATED DOCS (OUTSIDE LOOP) --}}
                            <div class="{{ $row }}">
                                <div class="{{ $label }}">
                                    <x-heroicon-o-document-duplicate class="h-5 w-5 text-gray-400" />
                                    <span>Related Docs</span>
                                </div>

                                <div class="{{ $value }} flex flex-wrap gap-2">

                                    @php
                                        $activeSpbs  = collect($wo->spbs  ?? [])->whereNotIn('status', ['X', 'R']);
                                        $activeSppbs = collect($wo->sppbs ?? [])->whereNotIn('status', ['X', 'R']);
                                        $activeSppjs = collect($wo->sppjs ?? [])->whereNotIn('status', ['X', 'R']);
                                        $activeSppts = collect($wo->sppts ?? [])->whereNotIn('status', ['X', 'R']);
                                        $totalDocs   = $activeSpbs->count() + $activeSppbs->count() + $activeSppjs->count() + $activeSppts->count();
                                    @endphp

                                    {{-- SPB --}}
                                    @foreach ($activeSpbs as $spb)
                                        @php $hash = \Hashids::encode($spb->id); @endphp
                                        <a href="{{ url('/showspbs/' . $hash) }}" target="_blank"
                                            class="badge-doc bg-blue-100 text-blue-700">
                                            SPB: {{ $spb->spbid }}
                                        </a>
                                    @endforeach

                                    {{-- SPPB --}}
                                    @foreach ($activeSppbs as $sppb)
                                        @php $hash = \Hashids::encode($sppb->id); @endphp
                                        <a href="{{ url('/showsppbs/' . $hash) }}" target="_blank"
                                            class="badge-doc bg-green-100 text-green-700">
                                            SPPB: {{ $sppb->sppbid }}
                                        </a>
                                    @endforeach

                                    {{-- SPPJ --}}
                                    @foreach ($activeSppjs as $sppj)
                                        @php $hash = \Hashids::encode($sppj->id); @endphp
                                        <a href="{{ url('/showsppjs/' . $hash) }}" target="_blank"
                                            class="badge-doc bg-purple-100 text-purple-700">
                                            SPPJ: {{ $sppj->sppjid }}
                                        </a>
                                    @endforeach

                                    {{-- SPPT --}}
                                    @foreach ($activeSppts as $sppt)
                                        @php $hash = \Hashids::encode($sppt->id); @endphp
                                        <a href="{{ url('/showsppts/' . $hash) }}" target="_blank"
                                            class="badge-doc bg-pink-100 text-pink-700">
                                            SPPT: {{ $sppt->spptid }}
                                        </a>
                                    @endforeach

                                    {{-- COMPLAINT (only for a WO transferred from a complaint) --}}
                                    @if (filled($wo->complaint_id))
                                        @php
                                            $totalDocs++;
                                            $cmpEid = \App\Http\Controllers\TenantSupportComplaintController::canSeeTenantWoJobs()
                                                ? \App\Http\Controllers\TenantSupportComplaintController::eidForNumber((string) $wo->complaint_id) : null;
                                        @endphp
                                        @if ($cmpEid)
                                            <a href="{{ url('/tenant-support/complaint/' . $cmpEid) }}" target="_blank" class="badge-doc bg-amber-100 text-amber-700">
                                                Complaint: {{ $wo->complaint_id }}
                                            </a>
                                        @else
                                            <span class="badge-doc bg-amber-100 text-amber-700">Complaint: {{ $wo->complaint_id }}</span>
                                        @endif
                                    @endif

                                    {{-- EMPTY --}}
                                    @if ($totalDocs === 0)
                                        <span>-</span>
                                    @endif

                                </div>
                            </div>

                        </div>

                        {{-- PURPOSE --}}
                        <div class="col-span-2 mt-2 flex flex-col gap-2 rounded-md bg-gray-50 p-3 text-base dark:bg-gray-700">
                            <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-clipboard-document-check class="h-5 w-5 text-gray-400" />
                                <span>Purpose</span>
                            </div>
                            <span class="whitespace-pre-line break-words font-medium text-gray-900 dark:text-gray-300">
                                {{ $wo->keperluan }}
                            </span>
                        </div>

                    </div>


                </div>

                {{-- Right card (Tabs) --}}
                <div x-data="{ activeTab: 'attachment', tabsOpen: true }" class="flex flex-col rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800" :class="tabsOpen ? 'flex-1' : 'flex-none'">
                    <div class="flex max-h-[100%] flex-1 flex-col overflow-y-auto">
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
                                    {{-- <tbody>
                                        @foreach ($approval as $ap)
                                            <tr
                                                class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                                                <td class="px-3 py-2">{{ $ap->aprvid }}</td>
                                                <td class="px-3 py-2">{{ $ap->name }}</td>
                                                <td class="px-3 py-2">
                                                    {{ \Carbon\Carbon::parse($ap->aprvdatebefore)->format('d M Y') }}
                                                </td>
                                                <td class="px-3 py-2">
                                                    @php
                                                        $statusText = '';
                                                        $statusClass = '';
                                                        switch ($ap->status) {
                                                            case 'P':
                                                                $statusText = 'Waiting Approval';
                                                                $statusClass = 'bg-yellow-500 text-white';
                                                                break;
                                                            case 'A':
                                                                $statusText = 'Approved';
                                                                $statusClass = 'bg-green-500 text-white';
                                                                break;
                                                            case 'R':
                                                                $statusText = 'Rejected';
                                                                $statusClass = 'bg-red-500 text-white';
                                                                break;
                                                            case 'D':
                                                                $statusText = 'Revise';
                                                                $statusClass = 'bg-blue-500 text-white';
                                                                break;
                                                            default:
                                                                $statusText = 'Unknown';
                                                                $statusClass = 'bg-gray-500 text-white';
                                                        }
                                                    @endphp
                                                    <span
                                                        class="{{ $statusClass }} inline-block rounded-full px-3 py-1  text-sm  font-semibold">
                                                        {{ $statusText }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody> --}}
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
                                    {{-- <tbody>
                                        @forelse ($attachments as $at)
                                            <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700">
                                                <td class="px-3 py-2">
                                                    @if ($at->url)
                                                        <a href="{{ $at->url }}" target="_blank"
                                                        class="flex items-center gap-2 font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                                            📎 {{ $at->display_name }}
                                                        </a>
                                                    @else
                                                        <span class="text-gray-700 dark:text-gray-300">📎 {{ $at->display_name }}</span>
                                                        <span class="ml-2  text-sm  text-red-500">(link unavailable)</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2">{{ $at->created_by }}</td>
                                                <td class="px-3 py-2">{{ \Carbon\Carbon::parse($at->created_at)->format('d M Y') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="p-4 text-center italic text-gray-500 dark:text-gray-400">
                                                    No attachments found.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody> --}}
                                    <tbody id="woAttachmentTbody"></tbody>
                                </table>
                                @if ($canUpload)
                                    <div class="mt-auto border-t border-gray-200 p-4 dark:border-gray-700">
                                        <form id="woAttachmentUploadForm" enctype="multipart/form-data">
                                            @csrf
                                            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                                                <div class="flex-1">
                                                    <label for="woAttachFiles"
                                                        class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                        Upload Attachments
                                                    </label>
                                                    <div class="flex items-center gap-3">
                                                        <input type="hidden" name="cpnyid"
                                                            value="{{ $wo->cpny_id }}">
                                                        <input type="hidden" name="departementid"
                                                            value="{{ $wo->department_id }}">
                                                        <input type="file" id="woAttachFiles" name="attachments[]"
                                                            multiple
                                                            class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-2 py-[7px] text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100" />
                                                        <button type="button" id="btnUploadSppbAttachment"
                                                            class="inline-flex h-[36px] items-center justify-center rounded-md bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                            Upload
                                                        </button>
                                                        <button type="button" id="btnResetSppbAttachment"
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
                                        class="custom-scrollbar flex-1 flex-col space-y-4 overflow-y-auto p-4 text-sm">
                                        <p class="py-4 text-center italic text-gray-500 dark:text-gray-400">Loading comments...</p>
                                    </div>
                                    <div
                                        class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                                        <input id="commentInput" x-model="newComment" type="text"
                                            placeholder="Write a comment..."
                                            class="flex-1 rounded-lg bg-gray-100 p-3 text-sm text-gray-800focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white dark:focus:ring-indigo-400">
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


            @if ($canProcess)
                <div id="jobProcessBox"
                    class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm transition-all duration-300 dark:border-gray-700 dark:bg-gray-800">

                    {{-- HEADER --}}
                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-gray-700">

                        {{-- LEFT SIDE --}}
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-bold text-gray-800 dark:text-white">Process Work Order</h2>

                                    <span id="jobStatusBadge"
                                        class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 transition-all duration-300 dark:bg-gray-700 dark:text-gray-300">
                                        Draft
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Update status, department and notes
                                    <span class="mx-1 text-gray-300">&bull;</span>
                                    PIC:
                                    <span id="picName" class="font-semibold text-blue-600 dark:text-blue-400">{{ $wo->pic_wo ?: '-' }}</span>
                                </p>
                            </div>
                        </div>

                        {{-- RIGHT SIDE BUTTON --}}
                        <button id="btnJobProcess" type="button"
                            class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:bg-blue-700"
                            data-mode="{{ $isPicWo ? 'save' : 'process' }}">

                            <span>
                                {{ $isPicWo ? 'Save' : 'Process' }}
                            </span>
                        </button>

                    </div>

                    {{-- FORM --}}
                    <div id="jobForm"
                        class="{{ $isPicWo ? '' : 'hidden' }} space-y-5 p-6 transition-all duration-300">

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        {{-- STATUS --}}
                        <div class="sf-field">
                            <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Status Pekerjaan
                            </label>

                            <select id="jobStatusSelect"
                                class="sf-select w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 h-10">

                                <option value="">Pilih Status</option>
                                <option value="P">🟡 On Progress</option>
                                <option value="X">🔴 Cancel Jobs</option>
                                <option value="C">🟢 Completed</option>

                            </select>
                        </div>

                        {{-- DEPARTMENT --}}
                        <div class="sf-field">
                            <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Department
                            </label>

                            <select name="pic_department" id="pic_department"
                                class="sf-select w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 h-10">

                                @foreach ($userdept as $p)
                                    <option value="{{ $p->department_id }}"
                                        {{ $p->department_id == $wo->pic_department ? 'selected' : '' }}>
                                        {{ $p->department_id }}
                                    </option>
                                @endforeach

                            </select>
                        </div>

                        </div>

                        {{-- CHECKBOX --}}
                        <div class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-3 dark:border-gray-700 dark:bg-white/[0.03]">

                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Please check if needed:
                            </p>

                            <label class="inline-flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm transition hover:border-blue-300 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 dark:border-gray-600 dark:bg-gray-700">
                                <input type="checkbox" id="flagSppbJkt"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-300 dark:border-gray-500">

                                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">
                                    SPB / SPPBJKT
                                </span>
                            </label>

                        </div>

                        {{-- COMMENT --}}
                        <div>
                            <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Comment
                            </label>

                            <textarea id="jobComment" rows="3"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 py-2.5"
                                placeholder="Tuliskan catatan untuk pekerjaan ini...">{{ $wo->pic_wo_comment }}</textarea>
                        </div>

                        {{-- ATTACHMENT (JOB PROCESS) --}}
                        <div id="jobAttachmentBox" class="space-y-2">

                            <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Attachment
                            </label>

                            <label for="jobAttachment" id="jobDropzone"
                                class="group flex cursor-pointer items-center gap-4 rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-4 py-4 transition hover:border-blue-400 hover:bg-blue-50/50 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:disabled]:hover:border-gray-300 has-[:disabled]:hover:bg-gray-50 dark:border-gray-600 dark:bg-white/[0.03]">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-600 group-hover:text-white dark:bg-blue-500/10 dark:text-blue-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-gray-700 dark:text-gray-200">Click to upload <span class="font-normal text-gray-500">or drag and drop</span></span>
                                    <span id="jobFileNames" class="block truncate text-xs text-gray-500 dark:text-gray-400">JPG, PNG or PDF &middot; you can choose several files</span>
                                </span>
                                <input type="file" id="jobAttachment" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf" class="sr-only" />
                            </label>

                            <p class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Required when status is <b>Completed</b>.</p>

                            <div id="jobAttachmentUploaded"
                                class="hidden rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-700">
                                ✔ Attachment uploaded
                            </div>

                        </div>

                    </div>

                </div>
            @else
                {{-- READ ONLY MODE --}}
                <div
                    class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></span>
                            <div>
                                <h2 class="text-sm font-bold text-gray-800 dark:text-white">WO Detail</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Job status and notes for this work order</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            PIC: {{ $wo->pic_wo ?: '-' }}
                        </span>
                    </div>

                    <div class="space-y-5 p-6">

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                            <div>
                                <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Status
                                </label>
                                <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2.5 text-[0.8125rem] font-medium text-gray-800 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-200">
                                    @switch($wo->status_pekerjaan)
                                        @case('P')
                                            🟡 On Progress
                                        @break

                                        @case('X')
                                            🔴 Cancel Jobs
                                        @break

                                        @case('C')
                                            🟢 Completed
                                        @break

                                        @default
                                            -
                                    @endswitch
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Department
                                </label>
                                <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2.5 text-[0.8125rem] font-medium text-gray-800 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-200">
                                    {{ $wo->pic_department ?? '-' }}
                                </div>
                            </div>

                            <div class="flex items-end">
                                <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2.5 text-[0.8125rem] font-medium text-gray-800 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-200">
                                    <input type="checkbox" disabled
                                        class="mr-2 h-4 w-4 rounded border-gray-300 text-blue-600 dark:border-gray-500"
                                        @checked(in_array(Str::upper((string) $wo->flag_sppbjkt), ['1', 'Y', 'TRUE'])) />
                                    SPB/SPPBJKT
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Comment
                            </label>
                            <div class="rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2.5 text-[0.8125rem] font-medium text-gray-800 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-200">
                                {{ $wo->pic_wo_comment ?: '-' }}
                            </div>
                        </div>

                    </div>
                </div>
            @endif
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
        <div class="w-full max-w-md rounded-lg bg-white p-4 text-sm dark:bg-gray-700">
            <h2 class="mb-4 text-sm font-semibold text-gray-800 dark:text-white">Reject</h2>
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
        <div class="w-full max-w-md rounded-lg bg-white p-4 text-sm dark:bg-gray-700">
            <h2 class="mb-4 text-sm font-semibold text-gray-800 dark:text-white">Revise Task</h2>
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
            const woid = "{{ $wo->woid }}";
            const doctype = "WO";
            let jobAttachmentUploaded = false;



            const isPicWo = {{ $isPicWo ? 'true' : 'false' }};
            const initialJobStatus = @json($wo->status_pekerjaan ?? '');

            const $spinner = $("#loadingSpinnerContainer");
            const $btn = $("#btnJobProcess");

            loadComments(woid, doctype);

            attachMentionAutocomplete({
                inputSelector: '#commentInput',
                fetchUrlFn: () => `/mentionable-users/${doctype}/${woid}`,
            });

            // $("#btnJobProcess").on("click", function(e) {

            //     e.preventDefault();

            //     const btn = $(this);
            //     const mode = btn.data("mode");

            //     // =========================
            //     // LOCKED
            //     // =========================
            //     if (mode === "locked") {
            //         toastr.info("WO already completed.");
            //         return;
            //     }

            //     // =========================
            //     // PROCESS MODE
            //     // =========================
            //     if (mode === "process") {

            //         $.ajax({
            //             url: "{{ route('wo.process', $wo->woid) }}",
            //             type: "POST",
            //             data: {
            //                 _token: "{{ csrf_token() }}"
            //             },

            //             success: function(res) {

            //                 if (!res.success) {
            //                     toastr.error(res.message);
            //                     return;
            //                 }

            //                 toastr.success("You are now the PIC for this WO.");

            //                 $("#picName").text(res.pic_wo);
            //                 $("#jobStatusBadge").text("On Progress");

            //                 $("#jobForm").removeClass("hidden");

            //                 // switch button to SAVE mode
            //                 btn.data("mode", "save");
            //                 btn.find("span").text("Save");

            //             },

            //             error: function(xhr) {

            //                 if (xhr.responseJSON?.message) {
            //                     toastr.error(xhr.responseJSON.message);
            //                 } else {
            //                     toastr.error("Failed to process WO.");
            //                 }

            //             }
            //         });

            //         return;
            //     }

            //     // =========================
            //     // SAVE MODE
            //     // =========================
            //     if (mode === "save") {

            //         let formData = new FormData();

            //         formData.append("_token", "{{ csrf_token() }}");
            //         formData.append("status_pekerjaan", $("#jobStatusSelect").val());
            //         formData.append("pic_department", $("#pic_department").val());
            //         formData.append("pic_wo_comment", $("#jobComment").val());

            //         if ($("#flagSppbJkt").is(":checked")) {
            //             formData.append("flag_sppbjkt", 1);
            //         }

            //         const file = $("#jobAttachment")[0].files[0];

            //         if (file) {
            //             formData.append("attachment", file);
            //         }

            //         // attachment required if completed
            //         if ($("#jobStatusSelect").val() === "C" && !file) {
            //             toastr.error("Attachment required when completing job.");
            //             return;
            //         }


            //         $.ajax({
            //             url: "{{ route('wo.jobstatus', $wo->woid) }}",
            //             type: "POST",
            //             data: formData,
            //             processData: false,
            //             contentType: false,

            //             success: function(res) {

            //                 if (!res.success) {
            //                     toastr.error(res.message);
            //                     return;
            //                 }

            //                 toastr.success("Job status updated.");

            //                 $("#jobStatusBadge").text(res.data.status_pekerjaan);

            //                 // if completed → lock
            //                 if (res.data.status_pekerjaan === "C") {

            //                     btn.data("mode", "locked");
            //                     btn.prop("disabled", true);
            //                     btn.find("span").text("Locked");

            //                     // 🔒 disable attachment input
            //                     $("#jobAttachment").prop("disabled", true);

            //                     toastr.success("WO is now locked.");

            //                 }

            //             },

            //             error: function(xhr) {

            //                 if (xhr.responseJSON?.message) {
            //                     toastr.error(xhr.responseJSON.message);
            //                 } else {
            //                     toastr.error("Failed to save job status.");
            //                 }

            //             }
            //         });

            //     }

            // });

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
                    url: `/comments/${doctype}/${woid}`,
                    type: 'POST',
                    data: {
                        comment: input,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === "success") {
                            loadComments(woid, doctype);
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

            $("#jobAttachment").on("change", function() {

                const mode = $("#btnJobProcess").attr("data-mode");

                if ($("#btnJobProcess").attr("data-mode") !== "save") {
                    toastr.warning("Cannot upload after job is saved.");
                    $(this).val("");
                    return;
                }
                const files = this.files;

                if (!files.length) return;

                const fd = new FormData();

                const maxSize = 5 * 1024 * 1024;
                const allowedTypes = ["image/jpeg", "image/png", "application/pdf"];

                for (let i = 0; i < files.length; i++) {

                    const file = files[i];

                    if (file.size > maxSize) {
                        toastr.error(file.name + " exceeds 5MB.");
                        continue;
                    }

                    if (!allowedTypes.includes(file.type)) {
                        toastr.error(file.name + " invalid format.");
                        continue;
                    }

                    fd.append("attachments[]", file);
                }

                fd.append("cpnyid", "{{ $wo->cpny_id }}");
                fd.append("departementid", "{{ $wo->department_id }}");
                fd.append("_token", "{{ csrf_token() }}");

                $.ajax({
                    url: "{{ route('attachments.upload', ['doctype' => 'WO', 'refnbr' => $wo->woid]) }}",
                    method: "POST",
                    data: fd,
                    processData: false,
                    contentType: false,

                    success: function(res) {

                        if (!res.success) {
                            toastr.error(res.message || "Upload failed.");
                            return;
                        }

                        jobAttachmentUploaded = true;

                        let html = "✔ Attachments uploaded";

                        if (res.attachments) {

                            html += "<div class='mt-2 space-y-1'>";
                            const locked = $("#btnJobProcess").attr("data-mode") !== "save";

                            res.attachments.forEach(file => {

                                html += `
        <div class="flex items-center justify-between px-3 py-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700">

            <div class="flex items-center gap-2 overflow-hidden">
                <span class="text-gray-400">📎</span>

                <a href="${file.url}" target="_blank"
                    class="text-sm text-gray-800 dark:text-gray-200 hover:underline truncate">
                    ${file.name}
                </a>
            </div>

            ${
                locked
                ? `<span class="text-xs text-gray-400">Locked</span>`
                : `<button
                                                                                                    class="deleteJobAttachment px-3 py-1 text-xs font-semibold text-white bg-red-500 rounded-md hover:bg-red-600 transition"
                                                                                                    data-id="${file.id}">
                                                                                                    Delete
                                                                                               </button>`
            }

        </div>
    `;
                            });
                            html += "</div>";
                        }

                        $("#jobAttachmentUploaded")
                            .removeClass("hidden")
                            .html(html);

                        toastr.success("Attachments uploaded successfully.");

                    },

                    error: function(xhr) {

                        console.error(xhr.responseText);
                        toastr.error("Upload failed.");

                    }

                });

            });

            $(document).on("click", ".deleteJobAttachment", function() {

                const id = $(this).data("id");

                if (!confirm("Delete this attachment?")) return;

                $.ajax({

                    url: "/attachments/" + id,
                    type: "DELETE",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },

                    success: function(res) {

                        if (!res.success) {
                            toastr.error(res.message || "Delete failed.");
                            return;
                        }

                        toastr.success("Attachment deleted.");

                        $(`[data-id='${id}']`).closest("div").remove();

                    },

                    error: function() {
                        toastr.error("Delete failed.");
                    }

                });

            });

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
            let woid = "{{ $wo->woid }}"; // Ambil Task ID dari modal
            approveWO(woid);
        });

        function approveWO(woid) {
            let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner

            // Tampilkan spinner di kanan bawah
            $spinner.fadeIn();

            $.ajax({
                url: `/wo/${woid}/approve`,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    woid: woid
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
                        toastr.success("WO approved successfully!");
                        // window.location.href = "/wos";
                        closeOrRedirect("/wos");
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(xhr) {
                    console.error(xhr.responseText);

                    if (xhr.status === 403) {
                        toastr.error("You are not authorized to approve this wo.");
                    } else {
                        toastr.error("Error: Unable to approve wo.");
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
                let woid = "{{ $wo->woid }}";
                checkApproval(woid, "reject");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Reject
            $(document).on("click", "#cancelRejectBtn", function() {
                $("#rejectTaskModal").addClass("hidden");
            });

            // Saat tombol "Reject" ditekan, proses perubahan status
            $(document).on("click", "#confirmRejectBtn", function() {
                let woid = "{{ $wo->woid }}"; // Ambil ID tugas dari modal detail
                let rejectReason = $("#rejectReason").val().trim();

                if (rejectReason === "") {
                    toastr.error("Please provide a reason for rejection.");
                    return;
                }

                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/wo/${woid}/reject`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: woid,
                        reason: rejectReason
                    },
                    success: function(response) {
                        if (response.success) {
                            // alert("Task has been rejected successfully.");

                            // Update status di modal wo
                            $("#xstatus").text("Rejected")
                                .removeClass()
                                .addClass(
                                    "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                                );
                            $spinner.fadeOut();

                            // window.location.href = "/wos";
                            closeOrRedirect("/wos");
                        } else {
                            alert("Failed to reject wo.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Rejected!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to reject wo status.");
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
                let woid = "{{ $wo->woid }}";
                checkApproval(woid, "revise");

            });

            // Saat tombol "Cancel" ditekan, tutup modal Revise
            $(document).on("click", "#cancelReviseBtn", function() {
                $("#reviseTaskModal").addClass("hidden");
            });

            // Saat tombol "Revise" ditekan, proses perubahan status
            $(document).on("click", "#confirmReviseBtn", function() {
                let woid = "{{ $wo->woid }}"; // Ambil ID tugas dari modal detail
                let reviseReason = $("#reviseReason").val().trim();

                if (reviseReason === "") {
                    toastr.error("Please provide a reason for revise.");
                    return;
                }
                let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                // Tampilkan spinner di kanan bawah
                $spinner.fadeIn();

                $.ajax({
                    url: `/wo/${woid}/revise`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        docid: woid,
                        reason: reviseReason
                    },
                    success: function(response) {
                        if (response.success) {
                            // alert("Task has been reviseed successfully.");

                            // Update status di modal wo
                            $("#xstatus").text("Revised")
                                .removeClass()
                                .addClass(
                                    "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none    -none font-semibold px-2 py-0.5 rounded"
                                );
                            $spinner.fadeOut();
                            // window.location.href = "/wos";
                            closeOrRedirect("/wos");
                        } else {
                            alert("Failed to revise wo.");
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        if (xhr.status === 403) {
                            alert("You Can't Revised!"); // Popup jika user tidak berhak
                        } else {
                            alert("Error: Unable to revise wo status.");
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
        function checkApproval(woid, action) {
            $.ajax({
                url: `/approval/${woid}/check/${action}?doctype=WO`,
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
                        toastr.error("You are not authorized to " + action + " this WO.");
                    }
                },
                error: function() {
                    toastr.error("Error checking approval status.");
                }
            });
        }
    </script>
    <script>
        (function() {
            const btn = document.getElementById('printMenuBtn');
            const menu = document.getElementById('printMenu');

            if (!btn || !menu) return;

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                menu.classList.toggle('hidden');
            });

            document.addEventListener('click', () => {
                if (!menu.classList.contains('hidden')) menu.classList.add('hidden');
            });
        })();
    </script>



    <script>
        $(function() {
            const listUrl = @json(route('attachments.list', ['doctype' => 'WO', 'refnbr' => $wo->woid]));
            const uploadUrl = @json(route('attachments.upload', ['doctype' => 'WO', 'refnbr' => $wo->woid]));

            function $tbody() {
                return $('#woAttachmentTbody');
            } // <tbody id="woAttachmentTbody">

            function renderSppbAttachmentRows(rows) {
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

            function refreshSppbAttachments() {
                $.get(listUrl)
                    .done(res => {
                        if (res.success) renderSppbAttachmentRows(res.attachments);
                        else toastr.error(res.message || 'Failed to load attachments.');
                    })
                    .fail(() => toastr.error('Failed to load attachments.'));
            }

            // optional: load saat tab dibuka / page load
            refreshSppbAttachments();

            $('#btnUploadSppbAttachment').on('click', function() {
                const $form = $('#woAttachmentUploadForm')[0];
                const files = $('#woAttachFiles')[0].files;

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
                        $('#woAttachFiles').val('');
                        // back-end sudah mengembalikan list terbaru
                        renderSppbAttachmentRows(res.attachments || []);
                    },
                    error: function(xhr) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        toastr.error(xhr.responseJSON?.message || 'Upload failed.');
                    }
                });
            });

            $('#btnResetSppbAttachment').on('click', function() {
                $('#woAttachFiles').val('');
            });
        });
    </script>


    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const woid = "{{ $wo->woid }}"; // contoh: PB2501010001
            const doctype = "WO";

            loadApproval(woid, doctype);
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

        function lockJobFormAfterSave() {
            $select.prop("disabled", true);
            $comment.prop("disabled", true);
            $flag.prop("disabled", true);
            $dept.prop("disabled", true);

            $btn.attr("data-mode", "edit")
                .removeClass("bg-indigo-600 hover:bg-indigo-700")
                .addClass("bg-yellow-500 hover:bg-yellow-600")
                .find("span").text("Edit");

            toastr.success("Saved. Click Edit to modify again.");
        }

        function unlockJobFormForEdit() {
            $select.prop("disabled", false);
            $comment.prop("disabled", false);
            $flag.prop("disabled", false);
            $dept.prop("disabled", false);

            $btn.attr("data-mode", "save")
                .removeClass("bg-yellow-500 hover:bg-yellow-600")
                .addClass("bg-indigo-600 hover:bg-indigo-700")
                .find("span").text("Save");
        }
    </script>

    <script>
        $(function() {

            const woid = "{{ $wo->woid }}";
            const csrf = "{{ csrf_token() }}";

            const isPicWo = {{ $isPicWo ? 'true' : 'false' }};
            const initialJobStatus = @json($wo->status_pekerjaan ?? '');

            const $spinner = $("#loadingSpinnerContainer");
            const $btn = $("#btnJobProcess");
            const $form = $("#jobForm");
            const $select = $("#jobStatusSelect");
            const $comment = $("#jobComment");
            const $flag = $("#flagSppbJkt");
            const $dept = $("#pic_department");
            const $badge = $("#jobStatusBadge");

            $select.add($dept).select2({ width: "100%", minimumResultsForSearch: Infinity, dropdownCssClass: "sf-s2-dropdown" });

            /* =====================================
               UI STATE CONTROLLER
            ===================================== */

            function setButtonMode(mode) {

                const baseClass =
                    "inline-flex h-10 items-center gap-2 rounded-lg px-5 text-sm font-semibold shadow-sm transition-all duration-200";

                $btn.removeClass().addClass(baseClass).prop("disabled", false);

                if (mode === "process") {
                    $btn.addClass("bg-blue-600 hover:bg-blue-700 text-white");
                    $btn.find("span").text("Process");

                    $badge.removeClass().addClass(
                        "inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600"
                    ).text("Draft");
                }

                if (mode === "save") {
                    $btn.addClass("bg-green-600 hover:bg-green-700 text-white");
                    $btn.find("span").text("Save");

                    $badge.removeClass().addClass(
                        "inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-600"
                    ).text("Editing");
                }

                if (mode === "edit") {
                    $btn.addClass("bg-yellow-500 hover:bg-yellow-600 text-white");
                    $btn.find("span").text("Edit");

                    $badge.removeClass().addClass(
                        "inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-600"
                    ).text("Saved");
                }

                if (mode === "locked") {

                    $btn.addClass("bg-gray-400 cursor-not-allowed text-white")
                        .prop("disabled", true);

                    $btn.find("span").text("Locked");

                    // Badge depends on status
                    if ($select.val() === "X" || initialJobStatus === "X") {
                        $badge.removeClass().addClass(
                            "inline-flex items-center rounded-full bg-red-600 px-3 py-1 text-xs font-semibold text-white"
                        ).text("Cancelled");
                    } else {
                        $badge.removeClass().addClass(
                            "inline-flex items-center rounded-full bg-green-600 px-3 py-1 text-xs font-semibold text-white"
                        ).text("Completed");
                    }
                }

                $btn.attr("data-mode", mode);
            }

            function lockForm() {
                $select.prop("disabled", true);
                $comment.prop("disabled", true);
                $flag.prop("disabled", true);
                $dept.prop("disabled", true);

                $("#jobAttachment").prop("disabled", true);
            }

            function unlockForm() {
                $select.prop("disabled", false);
                $comment.prop("disabled", false);
                $flag.prop("disabled", false);
                $dept.prop("disabled", false);

                $("#jobAttachment").prop("disabled", false);
            }

            /* =====================================
               INITIAL STATE
            ===================================== */

            if (initialJobStatus) {
                $select.val(initialJobStatus).trigger("change.select2");
            }
            if (initialJobStatus === 'C' || initialJobStatus === 'X') {
                lockForm();
                setButtonMode("locked");

                $("#jobAttachment").prop("disabled", true);

            } else if (isPicWo) {
                lockForm();
                setButtonMode("edit");

            } else {
                lockForm();
                setButtonMode("process");
            }

            /* =====================================
               BUTTON CLICK HANDLER
            ===================================== */

            $btn.off("click.jobprocess").on("click.jobprocess", function() {

                const mode = $btn.attr("data-mode");

                // ===== PROCESS =====
                if (mode === "process") {

                    Swal.fire({
                        title: "Process this Work Order?",
                        text: "You will be set as the PIC for this WO and become responsible for updating its progress.",
                        icon: "question",
                        showCancelButton: true,
                        confirmButtonText: "Yes, Process",
                        cancelButtonText: "Cancel",
                        confirmButtonColor: "var(--color-sky-700, #3193da)",
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        $spinner.fadeIn();

                        $.ajax({
                            url: "/wo/" + encodeURIComponent(woid) + "/process",
                            type: "POST",
                            data: {
                                _token: csrf
                            },

                            success: function(res) {
                                if (!res.success) {
                                    toastr.error(res.message);
                                    return;
                                }

                                toastr.success("You are now the PIC for this WO.");

                                $("#picName").text(res.pic_wo);

                                // THEN continue UI logic
                                $form.removeClass("hidden");
                                unlockForm();
                                setButtonMode("save");
                            },

                            error: function(xhr) {
                                toastr.error(xhr.responseJSON?.message || "Failed to process WO.");
                            },

                            complete: function() {
                                $spinner.fadeOut();
                            }
                        });
                    });

                    return;
                }

                // ===== EDIT =====
                if (mode === "edit") {
                    unlockForm();
                    setButtonMode("save");
                    return;
                }

                // ===== SAVE =====
                if (mode === "save") {

                    const jobStatus = ($select.val() || "").trim();
                    const comment = ($comment.val() || "").trim();
                    const flagVal = $flag.is(":checked") ? 1 : 0;
                    const departmentVal = ($dept.val() || "").trim();

                    if (!jobStatus) {
                        toastr.warning("Please select Status first.");
                        return;
                    }

                    const fileInput = $("#jobAttachment")[0];
                    const hasFileSelected = fileInput && fileInput.files.length > 0;

                    if (jobStatus === "C" && !jobAttachmentUploaded && !hasFileSelected) {
                        toastr.error("Attachment is required when status is Completed.");
                        return;
                    }


                    $spinner.fadeIn();

                    $.ajax({
                        url: "/wo/" + encodeURIComponent(woid) + "/job-status",
                        type: "POST",
                        data: {
                            _token: csrf,
                            status_pekerjaan: jobStatus,
                            pic_department: departmentVal,
                            pic_wo_comment: comment,
                            flag_sppbjkt: flagVal
                        },
                        success: function(res) {

                            if (!res || !res.success) {
                                toastr.error(res?.message || "Failed to save.");
                                return;
                            }

                            // LOCK if Completed or Cancelled
                            if (jobStatus === 'C' || jobStatus === 'X') {
                                lockForm();
                                setButtonMode("locked");


                                $("#jobAttachmentBox").hide(); // hide attachment section
                                toastr.success("WO is now locked.");

                                setTimeout(function() {
                                    location.reload();
                                }, 1000);

                                return;
                            }

                            // Normal Save
                            lockForm();
                            setButtonMode("edit");
                            toastr.success("Saved successfully.");

                            setTimeout(function() {
                                location.reload();
                            }, 1000);

                        },
                        error: function(xhr) {
                            toastr.error(xhr.responseJSON?.message || "Save failed.");
                        },
                        complete: function() {
                            $spinner.fadeOut();
                        }
                    });
                }

            });

        });
    </script>

    <script>
        function closeOrRedirect(fallbackUrl = '/wos') {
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
        // Attachment dropzone: show chosen file names and support drag & drop
        (function() {
            const input = document.getElementById("jobAttachment");
            const zone = document.getElementById("jobDropzone");
            const names = document.getElementById("jobFileNames");
            if (!input || !zone || !names) return;
            const hint = names.textContent;

            function refresh() {
                const files = Array.from(input.files || []);
                if (!files.length) {
                    names.textContent = hint;
                    names.classList.remove("text-blue-700", "font-semibold");
                    return;
                }
                names.textContent = files.length + " file" + (files.length > 1 ? "s" : "") + ": " + files.map(f => f.name).join(", ");
                names.classList.add("text-blue-700", "font-semibold");
            }

            input.addEventListener("change", refresh);
            ["dragenter", "dragover"].forEach(ev => zone.addEventListener(ev, function(e) {
                if (input.disabled) return;
                e.preventDefault();
                zone.classList.add("border-blue-500", "bg-blue-50");
            }));
            ["dragleave", "drop"].forEach(ev => zone.addEventListener(ev, function() {
                zone.classList.remove("border-blue-500", "bg-blue-50");
            }));
            zone.addEventListener("drop", function(e) {
                if (input.disabled) return;
                e.preventDefault();
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event("change", { bubbles: true }));
                }
            });
        })();
    </script>
</x-app-layout>
