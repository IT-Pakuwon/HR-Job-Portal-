<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Agenda', 'url' => route('agendas')],
            ['label' => 'Show Details'],
        ]" />

        <div class="grid">
            <div class="mx-auto w-full px-2 py-1 sm:px-6 lg:px-2">
                <div class="gap-2">
                    <div
                        class="flex w-full flex-col gap-2 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-row">
                        <div
                            class="flex flex-col gap-4 rounded-xl bg-white duration-300 sm:w-1/2 md:w-full dark:bg-gray-800">
                            <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-gray-800">
                                <div class="flex flex-col rounded-xl bg-white shadow-sm dark:bg-gray-800">
                                    <header
                                        class="flex items-center justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:bg-gray-900">
                                        <div class="flex max-w-5xl justify-end gap-10">
                                            <h1 class="text-base font-semibold text-gray-700 dark:text-gray-100">🆔
                                                {{ $agenda->docid }}</h1>
                                            <span
                                                class="text-l @if ($agenda->status === 'D') bg-gray-300/30 text-gray-600
                                            @elseif($agenda->status === 'P') bg-blue-300/30 text-blue-600
                                            @elseif($agenda->status === 'C') bg-green-300/30 text-green-600
                                            @elseif(in_array($agenda->status, ['X', 'R'])) bg-red-300/30 text-red-600
                                            @else bg-gray-500/30 text-gray-700 @endif rounded-lg px-3 py-1 font-semibold">
                                                @php
                                                    $statusText = match ($agenda->status) {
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
                                </div>
                                <div class="p-4">
                                    <div>
                                        <!-- Job Details -->
                                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                            @php
                                                $jobDetails = [
                                                    [
                                                        'icon' => 'building-2',
                                                        'label' => 'Company',
                                                        'value' => $agenda->cpnyid,
                                                    ],
                                                    [
                                                        'icon' => 'building',
                                                        'label' => 'Department',
                                                        'value' => $agenda->departementid,
                                                    ],
                                                    [
                                                        'icon' => 'clipboard-list',
                                                        'label' => 'Summary',
                                                        'value' => $agenda->title,
                                                    ],
                                                    [
                                                        'icon' => 'user-check',
                                                        'label' => 'Description',
                                                        'value' => $agenda->description,
                                                    ],
                                                    [
                                                        'icon' => 'user-check',
                                                        'label' => 'Participant',
                                                        'value' => $agenda->participant,
                                                    ],
                                                    // ['icon' => 'user-check', 'label' => 'Status', 'value' => $agenda->status],
                                                ];
                                            @endphp

                                            @foreach ($jobDetails as $detail)
                                                <div
                                                    class="flex items-center gap-4 rounded-lg border border-gray-200 bg-gray-200/10 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                    <i
                                                        class="lucide lucide-{{ $detail['icon'] }} h-6 w-6 text-gray-600 dark:text-gray-300"></i>
                                                    <div class="min-w-0">
                                                        <span
                                                            class="whitespace-normal break-words text-sm text-gray-500 dark:text-gray-400">{{ $detail['label'] }}</span>
                                                        <p
                                                            class="whitespace-normal break-words text-sm font-medium text-gray-900 dark:text-gray-100">
                                                            {{ $detail['value'] }}</p>
                                                    </div>
                                                </div>
                                            @endforeach

                                            <!-- Combined Level & State Position -->
                                            <div
                                                class="grid grid-cols-2 gap-4 rounded-lg border border-gray-200 bg-gray-200/10 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                <div class="flex items-center gap-2">
                                                    <i
                                                        class="lucide lucide-bar-chart-2 h-6 w-6 text-gray-600 dark:text-gray-300"></i>
                                                    <div>
                                                        <span class="text-sm text-gray-500 dark:text-gray-400">Start
                                                            Date</span>
                                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                            {{ $agenda->startdate }}</p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <i
                                                        class="lucide lucide-map-pin h-6 w-6 text-gray-600 dark:text-gray-300"></i>
                                                    <div>
                                                        <span class="text-sm text-gray-500 dark:text-gray-400">End
                                                            Date</span>
                                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                            {{ $agenda->enddate }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            <div class="flex max-h-96 min-h-[12rem] flex-col rounded-xl dark:bg-gray-800">
                                <header
                                    class="flex flex-row justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:bg-gray-900">
                                    <h2 class="text-base font-semibold text-gray-600 dark:text-gray-100">📂
                                        Attachment</h2>
                                </header>
                                <div class="flex-grow overflow-y-auto rounded-b-2xl bg-white p-4 px-4 dark:bg-gray-800">
                                    <table class="mb-4 w-full text-sm">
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
                        </div>
                        <div
                            class="flex flex-col gap-4 rounded-xl bg-white duration-300 sm:w-1/2 md:w-full dark:bg-gray-800">
                            <div class="overflow-hidden rounded-xl shadow-sm dark:bg-gray-800">
                                <div
                                    class="col-span-full flex flex-col border-b sm:col-span-6 xl:col-span-12 dark:border-gray-200/10">
                                    <header
                                        class="flex flex-row justify-between rounded-t-2xl border-b border-gray-300/10 bg-white px-6 py-2 dark:border-gray-600 dark:bg-gray-900">
                                        <h2
                                            class="flex items-center gap-2 text-base font-semibold text-gray-700 dark:text-gray-100">
                                            💬 Comments
                                        </h2>
                                    </header>
                                    <div class="flex flex-col overflow-hidden bg-white transition-all duration-300 dark:bg-gray-800">
                                        <div id="commentList" class="h-auto space-y-3 p-4">
                                            <p class="animate-pulse italic text-gray-500 dark:text-gray-400">Loading comments...</p>
                                        </div>
                                        <div
                                            class="flex items-center gap-2 border-t border-gray-200 p-3 dark:border-gray-700">
                                            <input id="commentInput" type="text" placeholder="Write a comment..."
                                                class="flex-1 rounded-lg bg-gray-100 p-3 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-400 dark:bg-gray-800 dark:text-white">
                                            <button id="postCommentBtn"
                                                class="hover: rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold text-white shadow-md transition-all duration-200 hover:bg-indigo-600 active:scale-95">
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
            <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
            <script src="https://unpkg.com/lucide@latest"></script>
            <script>
                lucide.createIcons();
            </script>

            <script>
                $(document).ready(function() {
                    let docid = "{{ $agenda->docid }}"; // Ambil agenda ID dari PHP ke JavaScript
                    loadComments(docid);

                    // **Fungsi untuk Memuat Komentar**
                    function loadComments(docid) {
                        console.log("Loading comments for Doc ID:", docid);
                        let commentList = $('#commentList');
                        commentList.html('<p class="text-gray-500 italic dark:text-gray-400">Loading comments...</p>'); // Loader

                        $.ajax({
                            url: `/agenda/${docid}/comments`,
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
                            url: `/agenda/${docid}/comments`,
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



</x-app-layout>
