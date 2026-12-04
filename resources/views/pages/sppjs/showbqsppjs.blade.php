<x-app-layout>
    <style>
        /* This container needs a defined height and overflow-y for the sticky position to work. */
        .table-container {
            height: 400px;
            /* You can adjust this height as needed */
            overflow-y: auto;
            -bottom-left-radius: 1rem;
            -bottom-right-radius: 1rem;
        }

        .sticky-header thead {
            position: sticky;
            top: 0;
            /* Optional: Ensure the header is above the body content when scrolling */
            z-index: 10;
        }
    </style>

    <div class="max-w-9xl mx-auto p-4 pb-10 md:p-6 md:pb-12">
        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'SPPJ', 'url' => route('sppjs')],
            ['label' => 'Show Details'],
        ]" />

        <div class="mb-4 flex items-center justify-end">

            <div class="flex gap-3">
                {{-- <button id="editBtn"
                    class="inline-flex items-center gap-1 rounded-md bg-gray-500 px-3 py-2  text-sm  font-medium text-gray-100 transition-colors hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:bg-gray-100 dark:bg-gray-700/30 dark:text-gray-300 dark:hover:bg-gray-600/50">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Edit
                </button> --}}
                @if (!empty($canEdit) && $canEdit)
                    <button id="editBtn"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Edit
                    </button>
                @endif

            </div>
        </div>
        <div class="flex w-full flex-col gap-4 overflow-hidden sm:col-span-1 lg:row-span-1 xl:row-span-1 xl:flex-col">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                {{-- Left Card --}}
                <div class="flex flex-col overflow-y-auto rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <header
                        class="sticky top-0 z-10 flex items-center justify-between rounded-t-2xl border-b border-gray-100 bg-white px-6 py-4 dark:border-gray-700 dark:bg-gray-800">
                        <h1 class="flex items-center gap-2 text-base font-bold text-gray-800 dark:text-gray-100">
                            <span
                                class="inline-flex items-center rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-100 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/30">
                                ID
                            </span>
                            {{ $bq->bqid }}
                        </h1>
                        {{-- <h1 class="flex items-center gap-2 text-base font-bold text-gray-800 dark:text-gray-100">
                            <span
                                class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1  text-sm  font-semibold text-purple-700">
                                ID
                            </span>
                            {{ $bq->sppjtid }}
                        </h1> --}}

                        <div class="flex items-center gap-3">

                            <a href="{{ url('/pdf_bq_pj') }}/{{ $hash }}" target="_blank">
                                <button
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                                    Print PDF
                                </button>
                            </a>
                        </div>
                    </header>

                    <div class="flex flex-1 flex-col overflow-y-auto px-6 py-4">
                        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">

                            {{-- Reusable Classes --}}
                            @php
                                $row = 'flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3';
                                $label = 'flex items-center gap-2 text-gray-500 sm:min-w-40';
                                $value = 'break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1';

                                $fields = [
                                    [
                                        'icon' => 'hashtag',
                                        'label' => 'ID SPPJ',
                                        'value' => $bq->sppjtid,
                                    ],
                                    [
                                        'icon' => 'building-office',
                                        'label' => 'Company',
                                        'value' => $bq->cpny_id,
                                    ],
                                    [
                                        'icon' => 'calendar',
                                        'label' => 'Date',
                                        'value' => \Carbon\Carbon::parse($bq->created_at)->format('j F Y'),
                                    ],
                                    [
                                        'icon' => 'user-circle',
                                        'label' => 'Created User',
                                        'value' => ucwords(strtolower(optional($bq->creator)->name)),
                                    ],
                                ];
                            @endphp


                            {{-- Render Fields --}}
                            @foreach ($fields as $f)
                                <div class="{{ $row }}">
                                    <div class="{{ $label }}">
                                        <x-dynamic-component :component="'heroicon-o-' . $f['icon']" class="h-5 w-5 text-gray-400" />
                                        <span>{{ $f['label'] }}</span>
                                    </div>

                                    <span class="{{ $value }}">
                                        {{ $f['value'] }}
                                    </span>
                                </div>
                            @endforeach

                        </div>
                    </div>

                </div>

                {{-- Right Card (Photo Before) --}}
                <div class="flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:w-1/2 md:w-full">
                    <header class="flex items-center gap-3 rounded-t-2xl border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9zM15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                        <div>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Photo Before</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Photos of the condition before the work</p>
                        </div>
                    </header>

                    {{-- Attachment (div grid) --}}
                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <div id="bqAttachmentGrid"
                            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                            {{-- akan dirender via JS --}}
                            <p class="col-span-full py-6 text-center italic text-gray-500 dark:text-gray-400">
                                Loading...
                            </p>
                        </div>
                    </div>

                    @if (!empty($canEdit) && $canEdit)
                        {{-- form upload ke service GCS --}}
                        <form id="bqAttachmentUploadForm" enctype="multipart/form-data"
                            class="sticky bottom-0 z-10 border-t border-gray-100 bg-gray-50/60 px-6 py-4 dark:border-gray-700 dark:bg-gray-800">
                            @csrf
                            <input type="hidden" name="cpnyid" value="{{ $bq->cpny_id }}">
                            <input type="hidden" name="departementid" value="{{ $bq->department_id }}">

                            <div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-4">
                                <div class="flex-1">
                                    <label for="bqAttachFiles"
                                        class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Upload Attachment
                                    </label>
                                    <div class="flex items-center gap-3">
                                        <input type="file" id="bqAttachFiles" name="attachments[]" multiple
                                            class="block h-10 w-full cursor-pointer rounded-lg border border-gray-300 bg-white text-sm text-gray-600 shadow-sm transition file:mr-3 file:h-full file:cursor-pointer file:border-0 file:bg-blue-50 file:px-4 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-gray-700 dark:file:text-gray-200" />
                                        <button type="button" id="btnUploadBqAttachment"
                                            class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                                            Upload
                                        </button>
                                        <button type="button" id="btnResetBqAttachment"
                                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                                            Reset
                                        </button>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Max 10 files, PDF / Image
                                        preferred.</p>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            <div class="flex max-h-[50rem] min-h-[12rem] w-full flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                {{-- Header --}}
                <header class="flex items-center justify-between rounded-t-2xl border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M10 3v18M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" /></svg></span>
                        <div>
                            <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">BQ Detail</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">The BQ lines of this document</p>
                        </div>
                    </div>
                </header>

                {{-- Scrollable Table --}}
                <div class="max-h-[calc(50rem-4rem)] overflow-x-auto overflow-y-auto px-6 pb-6 pt-4"> {{-- adjust height --}}
                    <table class="w-full border-separate border-spacing-0 text-sm text-gray-700 dark:text-gray-200">
                        <thead class="sticky top-0 z-10 bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left">Description</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-left">UoM</th>
                                <th class="px-4 py-3 text-right">Est Mat Price</th>
                                <th class="px-4 py-3 text-right">Total Est Mat</th>
                                <th class="px-4 py-3 text-right">Est Jasa Price</th>
                                <th class="px-4 py-3 text-right">Total Est Jasa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bqdetail as $item)
                                <tr class="border-t border-gray-100 transition-colors odd:bg-white even:bg-gray-50/50 hover:bg-blue-50/60 dark:border-gray-700 dark:odd:bg-gray-800 dark:even:bg-gray-800/60 dark:hover:bg-gray-700">
                                    <td class="px-4 py-2.5">{{ $item->bq_line_no }}</td>
                                    <td class="px-4 py-2.5">{{ $item->bq_descr }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ is_null($item->qty) ? '' : number_format((float) $item->qty, 2) }}
                                    </td>
                                    <td class="px-4 py-2.5">{{ $item->uom }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ is_null($item->est_material_price) ? '' : number_format((float) $item->est_material_price, 2) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ is_null($item->total_est_material_price) ? '' : number_format((float) $item->total_est_material_price, 2) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ is_null($item->est_jasa_price) ? '' : number_format((float) $item->est_jasa_price, 2) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">
                                        {{ is_null($item->total_est_jasa_price) ? '' : number_format((float) $item->total_est_jasa_price, 2) }}
                                    </td>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/dayjs.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dayjs/1.11.10/plugin/relativeTime.min.js"></script>
    <script>
        dayjs.extend(dayjs_plugin_relativeTime);

        const $spinner = $("#loadingSpinnerContainer");
        $spinner.fadeIn(); // tampilkan saat mulai proses
        // ...
        $spinner.fadeOut(); // sembunyikan saat selesai
    </script>
    <script>
        $(function() {
            $('#editBtn').on('click', function() {
                // optional: tampilkan overlay sebentar
                $('#loadingSpinnerContainer').fadeIn(120);
                window.location.href = "{{ route('bqsppj.edit', $bq->id) }}";
            });
        });
    </script>


    <script>
        $(function() {
            const listUrl = @json(route('attachments.list', ['doctype' => 'BQ', 'refnbr' => $bq->bqid]));
            const uploadUrl = @json(route('attachments.upload', ['doctype' => 'BQ', 'refnbr' => $bq->bqid]));
            const canEdit = @json((bool) (!empty($canEdit) && $canEdit));

            const $grid = $('#bqAttachmentGrid');

            function isImage(ext) {
                return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'avif'].includes((ext || '')
                    .toLowerCase());
            }

            function cardTpl(at) {
                const name = at.name || at.display_name || '(no name)';
                const by = at.created_user ?? at.created_by ?? '-';
                // format pendek biar muat: 08 Oct '24
                const dateStr = at.created_at ? dayjs(at.created_at).format("DD MMM 'YY") : '-';
                const ext = (at.extention || '').toLowerCase();
                const href = at.url || '#';
                const isImg = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'avif'].includes(ext);

                const thumb = isImg && at.url ?
                    `<img src="${href}" alt="${name}" class="h-full w-full object-cover transition group-hover:scale-105" loading="lazy" referrerpolicy="no-referrer">` :
                    `<div class="flex h-full w-full items-center justify-center bg-gray-100 dark:bg-gray-700">
                    <span class="text-lg">${ ext === 'pdf' ? '📕' : '📄' }</span>
                </div>`;

                const actions = `
                <div class="absolute right-1 top-1 flex gap-1 opacity-0 transition group-hover:opacity-100">
                ${at.url ? `<a href="${href}" target="_blank" class="rounded bg-white p-1  text-sm  shadow hover:bg-gray-100 dark:bg-gray-700" title="Open">🔍</a>` : ''}
                ${at.url ? `<a href="${href}" download class="rounded bg-white p-1  text-sm  shadow hover:bg-gray-100 dark:bg-gray-700" title="Download">⬇️</a>` : ''}
                ${canEdit && at.id ? `<button type="button" class="btn-del-attachment rounded bg-white p-1  text-sm  shadow hover:bg-gray-100 dark:bg-gray-700" data-id="${at.id}" title="Delete">🗑️</button>` : ''}
                </div>
            `;

                return `
                <div class="p-2 ">
                 <div class="group relative flex flex-col overflow-hidden rounded-md border border-gray-200 bg-white transition hover:border-gray-500 dark:border-gray-700 dark:bg-gray-800">
                <a ${at.url ? `href="${href}" target="_blank"` : ''} class="relative block aspect-square overflow-hidden">
                    ${thumb}
                    <div class="absolute inset-0 bg-black/0 transition group-hover:bg-black/20"></div>
                    ${actions}
                </a>
                <div class="px-2 py-2">
                    <div class="truncate  text-sm  font-medium text-gray-900 dark:text-gray-100" title="${name}">
                    ${name}${ext ? `<span class="text-gray-400">.${ext}</span>` : ''}
                    </div>
                    <div class="mt-0.5 space-y-0.5">
                    <div class="truncate text-[0.6875rem] text-gray-500 dark:text-gray-400" title="${by}">${by}</div>
                    <div class="text-[0.6875rem] text-gray-500 dark:text-gray-400 whitespace-nowrap">${dateStr}</div>
                    </div>
                </div>
                </div>
                </div>
            `;
            }


            function renderGrid(rows) {
                $grid.empty();
                if (!rows || !rows.length) {
                    $grid.append(`
                <p class="col-span-full py-6 text-center italic text-gray-500 dark:text-gray-400">
                No attachments found.
                </p>
            `);
                    return;
                }
                rows.forEach(at => $grid.append(cardTpl(at)));
            }

            function refresh() {
                $.get(listUrl)
                    .done(res => {
                        if (res.success) renderGrid(res.attachments);
                        else toastr.error(res.message || 'Failed to load attachments.');
                    })
                    .fail(() => toastr.error('Failed to load attachments.'));
            }

            // initial load
            refresh();

            // Upload
            $('#btnUploadBqAttachment').on('click', function() {
                if (!canEdit) return;
                const $form = $('#bqAttachmentUploadForm')[0];
                const files = $('#bqAttachFiles')[0]?.files;
                if (!files || !files.length) {
                    toastr.warning('Please choose at least one file.');
                    return;
                }

                const fd = new FormData($form);
                // (opsional) kalau tidak pakai hidden input:
                // fd.append('cpnyid',        @json($bq->cpny_id ?? ''));
                // fd.append('departementid', @json($bq->department_id ?? ''));

                if (typeof showOverlay === 'function') showOverlay('Uploading');
                $.ajax({
                    url: uploadUrl,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success(res) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        if (!res || !res.success) {
                            toastr.error(res?.message || 'Upload failed.');
                            return;
                        }
                        toastr.success('Upload success.');
                        $('#bqAttachFiles').val('');
                        renderGrid(res.attachments || []); // BE sudah kirim list terbaru
                    },
                    error(xhr) {
                        if (typeof hideOverlay === 'function') hideOverlay();
                        toastr.error(xhr.responseJSON?.message || 'Upload failed.');
                    }
                });
            });

            // Reset
            $('#btnResetBqAttachment').on('click', function() {
                $('#bqAttachFiles').val('');
            });

            // Delete
            $(document).on('click', '.btn-del-attachment', function() {
                if (!canEdit) return;
                const id = $(this).data('id');
                if (!id) return;
                if (!confirm('Hapus attachment ini?')) return;

                $.ajax({
                    url: @json(route('attachments.delete', ':id')).replace(':id', id),
                    method: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: @json(csrf_token())
                    },
                    success(res) {
                        if (!res || !res.success) {
                            toastr.error(res?.message || 'Delete failed.');
                            return;
                        }
                        toastr.success('Attachment deleted.');
                        refresh();
                    },
                    error(xhr) {
                        toastr.error(xhr.responseJSON?.message || 'Delete failed.');
                    }
                });
            });
        });
    </script>





</x-app-layout>
