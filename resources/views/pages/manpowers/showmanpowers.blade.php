<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Manpower', 'url' => route('manpowers')],
            ['label' => 'Show Details'],
        ]" />

        <div class="grid">
            <div class="max-w-9xl mx-auto w-full px-2 py-1 sm:px-6 lg:px-2">
                <div class="gap-1">
                    <div
                        class="flex w-full flex-col gap-2 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-row">
                        <div
                            class="flex flex-col gap-4 rounded-xl bg-white duration-300 sm:w-1/2 md:w-full dark:bg-gray-800">
                            <div class="flex flex-col rounded-xl bg-white shadow-sm dark:bg-gray-800">
                                <header
                                    class="flex items-center justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:bg-gray-900">
                                    <div class="flex w-full justify-between gap-2">
                                        <h1 class="text-base font-semibold text-gray-700 dark:text-gray-100">🆔
                                            {{ $manpower->docid }}</h1>
                                        <span
                                            class="text-l @if ($manpower->status === 'D') bg-gray-300/30 text-gray-600
                                            @elseif($manpower->status === 'P') bg-blue-300/30 text-blue-600
                                            @elseif($manpower->status === 'C') bg-green-300/30 text-green-600
                                            @elseif(in_array($manpower->status, ['X', 'R'])) bg-red-300/30 text-red-600
                                            @else bg-gray-500/30 text-gray-700 @endif rounded-lg px-3 py-1 font-semibold">
                                            @php
                                                $statusText = match ($manpower->status) {
                                                    'D' => 'Revise',
                                                    'P' => 'On Progress',
                                                    'C' => 'Completed',
                                                    'X' => 'Cancel',
                                                    'R' => 'Rejected',
                                                    default => 'Unknown',
                                                };
                                            @endphp
                                            {{ $statusText }}
                                        </span>
                                    </div>
                                </header>
                                <div class="p-4">
                                    <div>
                                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                            @php
                                                $jobDetails = [
                                                    [
                                                        'icon' => 'building-2',
                                                        'label' => 'Company',
                                                        'value' => $manpower->cpnyid,
                                                    ],
                                                    [
                                                        'icon' => 'building',
                                                        'label' => 'Department',
                                                        'value' => $manpower->departementid,
                                                    ],
                                                    [
                                                        'icon' => 'briefcase',
                                                        'label' => 'Job Title',
                                                        'value' => $manpower->periodyear,
                                                    ],
                                                ];
                                            @endphp

                                            @foreach ($jobDetails as $detail)
                                                <div
                                                    class="flex items-center gap-4 rounded-lg border border-gray-200 bg-gray-200/10 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                    <i
                                                        class="lucide lucide-{{ $detail['icon'] }} h-6 w-6 text-gray-600 dark:text-gray-300"></i>
                                                    <div>
                                                        <span
                                                            class="text-sm text-gray-500 dark:text-gray-400">{{ $detail['label'] }}</span>
                                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                            {{ $detail['value'] }}</p>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <!-- Job Numbers -->
                                        <div
                                            class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                                            <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                                                Employee</h3>
                                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                                @php
                                                    $jobNumbers = [
                                                        ['label' => 'Required', 'value' => $manpower->required],
                                                        ['label' => 'Actual', 'value' => $manpower->actual],
                                                        ['label' => 'Total', 'value' => $manpower->total_actual],
                                                    ];
                                                @endphp

                                                @foreach ($jobNumbers as $job)
                                                    <div
                                                        class="flex flex-col items-center rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-700">
                                                        <span
                                                            class="text-sm text-gray-500 dark:text-gray-400">{{ $job['label'] }}</span>
                                                        <span
                                                            class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $job['value'] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>

                                    </div>

                                </div>
                            </div>
                            <div class="flex w-full flex-col">
                                <div x-data="{ isOpen: true }" class="pb-4">
                                    <div class="overflow-hidden rounded-xl bg-white shadow-sm dark:bg-gray-800">
                                        <header
                                            class="flex items-center justify-between border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                                            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-100">📝
                                                Details
                                            </h2>
                                            <button @click="isOpen = !isOpen"
                                                class="text-grey-500 dark:text-grey-200 flex items-center focus:outline-none">
                                                <span x-text="isOpen ? 'Close' : 'See Details'"></span>
                                            </button>
                                        </header>
                                        <div class="p-4">
                                            <div x-show="isOpen" x-transition.opacity>
                                                <table
                                                    class="w-full border border-gray-300 text-left text-sm text-gray-700 dark:border-gray-600 dark:text-gray-300">
                                                    <thead
                                                        class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                                        <tr>
                                                            <th class="border px-4 py-2">#</th>
                                                            <th class="border px-4 py-2">Expected Date</th>
                                                            <th class="border px-4 py-2">Job Title</th>
                                                            <th class="border px-4 py-2">Job Level</th>
                                                            <th class="border px-4 py-2">Qty</th>
                                                            <th class="border px-4 py-2">Reason</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($manpowerdetail as $i => $p)
                                                            <tr class="border-t dark:border-gray-600">
                                                                <td class="border px-4 py-2 text-center">
                                                                    {{ $i + 1 }}</td>
                                                                <td class="border px-4 py-2">
                                                                    {{ $p->expected_employment_date }}</td>
                                                                <td class="border px-4 py-2">{{ $p->job_title }}</td>
                                                                <td class="border px-4 py-2">{{ $p->job_level }}</td>
                                                                <td class="border px-4 py-2 text-center">
                                                                    {{ $p->qty }}</td>
                                                                <td class="border px-4 py-2">{{ $p->reason_vacancy }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="flex flex-col gap-4 rounded-xl bg-white duration-300 sm:w-1/2 md:w-full dark:bg-gray-800">
                            <div class="flex max-h-96 min-h-[12rem] flex-col rounded-xl dark:bg-gray-800">
                                <header
                                    class="flex items-center justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:text-gray-100 dark:bg-gray-900">
                                    <h2 class="text-base font-semibold">🚀 Approval</h2>
                                    <div class="flex gap-2">
                                        <div
                                            class="flex items-center gap-1 rounded-md bg-green-500/15 px-2 py-2 text-sm font-medium text-green-700 transition hover:bg-green-600 hover:text-white">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
                                            </svg>
                                            <button id="approveBtn" class="focus:outline-none">Approve</button>
                                        </div>
                                        <div
                                            class="flex items-center gap-1 rounded-md bg-gray-500/15 px-2 text-sm font-medium text-gray-700 transition hover:bg-gray-600 hover:text-white dark:bg-gray-100/10 dark:text-white dark:hover:bg-gray-900">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor" class="size-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                            </svg>
                                            <button id="reviseBtn" class="focus:outline-none">Revise</button>
                                        </div>
                                        <div
                                            class="flex items-center gap-1 rounded-md bg-red-500/15 px-2 text-sm font-medium text-red-700 transition hover:bg-red-600 hover:text-white">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor"class="w-4 h-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 4.247 5.886 4 6.504 4h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384m-10.253 1.5H9.7m8.075-9.75c.01.05.027.1.05.148.593 1.2.925 2.55.925 3.977 0 1.487-.36 2.89-.999 4.125m.023-8.25c-.076-.365.183-.75.575-.75h.908c.889 0 1.713.518 1.972 1.368.339 1.11.521 2.287.521 3.507 0 1.553-.295 3.036-.831 4.398-.306.774-1.086 1.227-1.918 1.227h-1.053c-.472 0-.745-.556-.5-.96a8.95 8.95 0 0 0 .303-.54" />
                                            </svg>
                                            <button id="rejectBtn" class="focus:outline-none">Reject</button>
                                        </div>
                                    </div>
                                </header>
                                <div class="flex-grow overflow-y-auto rounded-b-2xl bg-white p-4 px-4 dark:bg-gray-800">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-100 dark:bg-gray-700">
                                            <tr class="text-gray-700 dark:text-gray-300">
                                                <th class="p-3 text-left">Level</th>
                                                <th class="p-3 text-left">Name</th>
                                                <th class="p-3 text-left">Date</th>
                                                <th class="p-3 text-left">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($approval as $ap)
                                                <tr class="hover:bg-gray-100 dark:hover:bg-gray-800">
                                                    <td class="p-3 text-left">{{ $ap->aprvid }}</td>
                                                    <td class="p-3 text-left">{{ $ap->name }}</td>
                                                    <td class="p-3 text-left">{{ $ap->aprvdatebefore }}</td>
                                                    <td class="p-3 text-left">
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
                                                            class="{{ $statusClass }} rounded-md px-3 py-1">{{ $statusText }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="flex max-h-96 min-h-[12rem] flex-col rounded-xl dark:bg-gray-800">
                                <header
                                    class="flex items-center justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:text-gray-100 dark:bg-gray-900">
                                    <h2 class="text-base font-semibold">📂 Attachment</h2>
                                </header>
                                <div class="flex-grow overflow-y-auto rounded-b-2xl bg-white p-4 px-4 dark:bg-gray-800">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                            <tr>
                                                <th class="p-3 text-left">Filename</th>
                                                <th class="p-3 text-left">Created By</th>
                                                <th class="p-3 text-left">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($attachment as $at)
                                                @php
                                                    $year = $at->created_at->year;
                                                    $fileUrl = url('/attachments/' . $year . '/' . $at->attachfile);
                                                @endphp
                                                <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700">
                                                    <td class="px-3 py-2">
                                                        <a href="{{ $fileUrl }}" target="_blank"
                                                            class="flex items-center gap-2 text-gray-600 hover:underline dark:text-gray-300">📎
                                                            {{ $at->name }}</a>
                                                    </td>
                                                    <td class="px-3 py-2">{{ $at->created_user }}</td>
                                                    <td class="px-3 py-2">
                                                        {{ \Carbon\Carbon::parse($at->created_at)->format('d M Y') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>


                            <div class="overflow-hidden rounded-xl shadow-sm dark:bg-gray-800">
                                <div
                                    class="col-span-full flex flex-col border-b sm:col-span-6 xl:col-span-12 dark:border-gray-200/10">
                                    <div x-data="{ isOpen: true, comments: [], newComment: '', currentUser: 'User1' }" class="flex w-full flex-col justify-center">
                                        <header
                                            class="flex flex-row justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:bg-gray-900">
                                            <h2
                                                class="flex items-center gap-2 text-base font-semibold text-gray-700 dark:text-gray-100">
                                                💬 Comments
                                            </h2>
                                        </header>
                                        <div
                                            class="flex flex-col overflow-hidden bg-white transition-all duration-300 dark:bg-gray-800">
                                            <div id="commentList"
                                                class="flex max-h-60 flex-col space-y-3 overflow-y-auto p-4">
                                                <!-- added fixed max-height and scroll -->
                                                <template x-for="(comment, index) in comments" :key="index">
                                                    <div :class="comment.user === currentUser ? 'self-end bg-indigo-500 text-white' :
                                                        'self-start bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200'"
                                                        class="max-w-xs rounded-lg p-3">
                                                        <p class="text-sm"><strong x-text="comment.user"></strong>:
                                                            <span x-text="comment.text"></span>
                                                        </p>
                                                    </div>
                                                </template>
                                                <p x-show="comments.length === 0"
                                                    class="animate-pulse italic text-gray-500 dark:text-gray-400">No comments yet...</p>
                                            </div>
                                            <div
                                                class="flex items-center gap-2 border-t border-gray-200 p-3 dark:border-gray-700">
                                                <input id="commentInput" x-model="newComment" type="text"
                                                    placeholder="Write a comment..."
                                                    class="flex-1 rounded-lg bg-gray-100 p-3 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-400 dark:bg-gray-800 dark:text-white">
                                                <button id="postCommentBtn"
                                                    @click="if(newComment.trim()) { comments.push({ text: newComment, user: currentUser }); newComment = ''; }"
                                                    class="hover: rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-600 active:scale-95">
                                                    Post 🚀
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            <div id="loadingSpinnerContainer" class="flex h-16 items-center justify-center">
                <svg class="h-10 w-10 animate-spin text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                        stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </div>

            <div id="rejectTaskModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
                <div class="w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                    <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">Reject Manpower</h2>
                    <textarea id="rejectReason"
                        class="mt-2 w-full rounded-lg border p-3 focus:outline-none dark:bg-gray-800 dark:text-white"
                        placeholder="Enter rejection reason..."></textarea>

                    <div class="mt-4 flex justify-between">
                        <button id="cancelRejectBtn"
                            class="rounded-lg bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                            Cancel
                        </button>
                        <button id="confirmRejectBtn"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white hover:bg-red-600">
                            Reject
                        </button>
                    </div>
                </div>
            </div>
            <div id="reviseTaskModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
                <div class="w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                    <h2 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">Revise Manpower</h2>
                    <textarea id="reviseReason"
                        class="mt-2 w-full rounded-lg border p-3 focus:outline-none dark:bg-gray-800 dark:text-white"
                        placeholder="Enter revise reason..."></textarea>

                    <div class="mt-4 flex justify-between">
                        <button id="cancelReviseBtn"
                            class="rounded-lg bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                            Cancel
                        </button>
                        <button id="confirmReviseBtn"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white hover:bg-red-600">
                            Revise
                        </button>
                    </div>
                </div>
            </div>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
            <script src="https://unpkg.com/lucide@latest"></script>
            <script>
                lucide.createIcons();
            </script>

            <script>
                $(document).ready(function() {
                    let docid = "{{ $manpower->docid }}"; // Ambil task ID dari PHP ke JavaScript
                    loadComments(docid);

                    // **Fungsi untuk Memuat Komentar**
                    function loadComments(docid) {
                        console.log("Loading comments for Doc ID:", docid);
                        let commentList = $('#commentList');
                        commentList.html('<p class="text-gray-500 italic dark:text-gray-400">Loading comments...</p>'); // Loader

                        $.ajax({
                            url: `/manpower/${docid}/comments`,
                            type: 'GET',
                            success: function(response) {
                                console.log("Comments Loaded:", response);
                                commentList.empty();

                                if (response.comments.length === 0) {
                                    commentList.append(
                                        '<p class="text-gray-500 text-sm italic dark:text-gray-400">No comments yet. Be the first to comment!</p>'
                                    );
                                } else {
                                    response.comments.forEach(comment => {
                                        let timeAgo = moment(comment.created_at)
                                            .fromNow(); // Format waktu seperti "4 days ago"

                                        commentList.append(`
                                    <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-lg mb-2 border border-gray-300 dark:border-gray-700">
                                        <p class=" text-sm  font-semibold">${comment.username}
                                            <span class="text-sm text-gray-500 dark:text-gray-400">(${timeAgo})</span>
                                        </p>
                                        <p class="text-gray-800 dark:text-gray-200">${comment.message}</p>
                                    </div>
                                `);
                                    });
                                }
                            },
                            error: function(xhr) {
                                console.error("Error fetching comments:", xhr.responseText);
                                commentList.html('<p class="text-red-500 italic">Failed to load comments.</p>');
                            }
                        });
                    }

                    // **Fungsi untuk Menambahkan Komentar**
                    function addComment() {
                        let input = $('#commentInput').val().trim();

                        if (input === "") {
                            alert("Please enter a comment.");
                            return;
                        }

                        $('#postCommentBtn').prop('disabled', true).text('Posting...'); // Disable button saat proses

                        $.ajax({
                            url: `/manpower/${docid}/comments`,
                            type: 'POST',
                            data: {
                                docid: docid,
                                comment: input,
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                console.log('Comment added successfully:', response);

                                if (response.status === "success") {
                                    loadComments(docid); // **Reload komentar setelah menambahkan**
                                    $('#commentInput').val(''); // Kosongkan input setelah sukses
                                }
                            },
                            error: function(xhr) {
                                console.error("Error adding comment:", xhr);
                                alert("Error: " + (xhr.responseJSON ? xhr.responseJSON.message :
                                    "Unknown Error"));
                            },
                            complete: function() {
                                $('#postCommentBtn').prop('disabled', false).text(
                                    'Post'); // Aktifkan kembali tombol
                            }
                        });
                    }

                    // **Event Listener untuk Tombol "Post"**
                    $('#postCommentBtn').click(function() {
                        addComment();
                    });

                    // **Event Listener untuk Enter (Tanpa Shift) di Input**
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
                    let docid = "{{ $manpower->docid }}"; // Ambil Task ID dari modal
                    approveManpower(docid);
                });

                function approveManpower(docid) {
                    let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner

                    // Tampilkan spinner di kanan bawah
                    $spinner.fadeIn();

                    $.ajax({
                        url: `/manpower/${docid}/approve`,
                        type: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            docid: docid
                        },
                        success: function(response) {
                            if (response.success) {
                                // Update status di UI
                                $("#xstatus").text("Approved")
                                    .removeClass()
                                    .addClass(
                                        "w-full max-w-32 bg-green-300/30 dark:bg-green-300 text-green-600 flex justify-items-center focus:outline-none pointer-events-none border-none font-semibold px-2 py-0.5 rounded"
                                    );

                                // Tampilkan alert sukses
                                toastr.success("Manpower approved successfully!");
                                window.location.href = "/manpowers";
                            } else {
                                toastr.error(response.message);
                            }
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);

                            if (xhr.status === 403) {
                                toastr.error("You are not authorized to approve this manpower.");
                            } else {
                                toastr.error("Error: Unable to approve manpower.");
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
                        let docid = "{{ $manpower->docid }}";
                        checkApproval(docid, "reject");

                    });

                    // Saat tombol "Cancel" ditekan, tutup modal Reject
                    $(document).on("click", "#cancelRejectBtn", function() {
                        $("#rejectTaskModal").addClass("hidden");
                    });

                    // Saat tombol "Reject" ditekan, proses perubahan status
                    $(document).on("click", "#confirmRejectBtn", function() {
                        let docid = "{{ $manpower->docid }}"; // Ambil ID tugas dari modal detail
                        let rejectReason = $("#rejectReason").val().trim();

                        if (rejectReason === "") {
                            toastr.error("Please provide a reason for rejection.");
                            return;
                        }

                        let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                        // Tampilkan spinner di kanan bawah
                        $spinner.fadeIn();

                        $.ajax({
                            url: `/manpower/${docid}/reject`,
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                docid: docid,
                                reason: rejectReason
                            },
                            success: function(response) {
                                if (response.success) {
                                    // alert("Task has been rejected successfully.");

                                    // Update status di modal manpower
                                    $("#xstatus").text("Rejected")
                                        .removeClass()
                                        .addClass(
                                            "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none border-none font-semibold px-2 py-0.5 rounded"
                                        );
                                    $spinner.fadeOut();

                                    window.location.href = "/manpowers";
                                } else {
                                    alert("Failed to reject manpower.");
                                }
                            },
                            error: function(xhr) {
                                console.error(xhr.responseText);

                                if (xhr.status === 403) {
                                    alert("You Can't Rejected!"); // Popup jika user tidak berhak
                                } else {
                                    alert("Error: Unable to reject manpower status.");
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
                        let docid = "{{ $manpower->docid }}";
                        checkApproval(docid, "revise");

                    });

                    // Saat tombol "Cancel" ditekan, tutup modal Revise
                    $(document).on("click", "#cancelReviseBtn", function() {
                        $("#reviseTaskModal").addClass("hidden");
                    });

                    // Saat tombol "Revise" ditekan, proses perubahan status
                    $(document).on("click", "#confirmReviseBtn", function() {
                        let docid = "{{ $manpower->docid }}"; // Ambil ID tugas dari modal detail
                        let reviseReason = $("#reviseReason").val().trim();

                        if (reviseReason === "") {
                            toastr.error("Please provide a reason for revise.");
                            return;
                        }
                        let $spinner = $("#loadingSpinnerContainer"); // Ambil elemen spinner
                        // Tampilkan spinner di kanan bawah
                        $spinner.fadeIn();

                        $.ajax({
                            url: `/manpower/${docid}/revise`,
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                docid: docid,
                                reason: reviseReason
                            },
                            success: function(response) {
                                if (response.success) {
                                    // alert("Task has been reviseed successfully.");

                                    // Update status di modal manpower
                                    $("#xstatus").text("Revised")
                                        .removeClass()
                                        .addClass(
                                            "w-full max-w-32 bg-red-300/30 dark:bg-red-300 text-red-600 flex justify-items-center focus:outline-none pointer-events-none border-none font-semibold px-2 py-0.5 rounded"
                                        );
                                    $spinner.fadeOut();
                                    window.location.href = "/manpowers";
                                } else {
                                    alert("Failed to revise manpower.");
                                }
                            },
                            error: function(xhr) {
                                console.error(xhr.responseText);

                                if (xhr.status === 403) {
                                    alert("You Can't Revised!"); // Popup jika user tidak berhak
                                } else {
                                    alert("Error: Unable to revise manpower status.");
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
                function checkApproval(docid, action) {
                    console.log(docid, '-', action);
                    $.ajax({
                        url: `/manpower/${docid}/check-approval/${action}`,
                        type: "GET",
                        success: function(response) {
                            if (response.canPerformAction) {
                                // Jika user bisa melakukan aksi, tampilkan modal atau langsung proses approval
                                if (action === "reject") {
                                    $("#rejectReason").val(""); // Reset alasan reject
                                    $("#rejectTaskModal").removeClass("hidden").css("z-index", "60");
                                } else if (action === "revise") {
                                    $("#reviseReason").val(""); // Reset alasan revise
                                    $("#reviseTaskModal").removeClass("hidden").css("z-index", "60");
                                    // } else if (action === "approve") {
                                    //     approveManpower(docid); // Jika approve, langsung jalankan proses approval
                                }
                            } else {
                                // Jika user tidak boleh melakukan aksi, tampilkan popup toastr
                                toastr.error("You are not authorized to " + action + " this manpower.");
                            }
                        },
                        error: function() {
                            toastr.error("Error checking approval status.");
                        }
                    });
                }
            </script>
            <style>
                /* Styling untuk loading spinner di kanan bawah */
                #loadingSpinnerContainer {
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    background: rgba(0, 0, 0, 0.7);
                    padding: 10px;
                    border-radius: 50%;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    width: 50px;
                    height: 50px;
                    z-index: 1000;
                    display: none;
                    /* Tersembunyi saat tidak digunakan */
                }

                #loadingSpinnerContainer svg {
                    width: 30px;
                    height: 30px;
                    color: white;
                }
            </style>



</x-app-layout>
