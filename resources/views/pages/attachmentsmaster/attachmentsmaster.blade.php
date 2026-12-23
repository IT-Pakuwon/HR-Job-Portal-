<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    @php
        $currentPage = Route::currentRouteName() == 'attachments-master' ? 'Attachments Master' : '';
    @endphp

    <div class="max-w-9xl mx-auto w-full p-2">
        <div
            class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
            <div
                class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-paperclip"></i></span><span>Attachment List<span class="set-hint">Find uploaded attachments</span></span></h2>
            </div>

            <div class="flex gap-5 border-b border-gray-200 px-5 pt-3 dark:border-gray-700" role="tablist" aria-label="Attachment type">
                <button type="button" id="attachmentListTab" role="tab" aria-selected="true" aria-controls="attachmentListPanel" class="border-b-2 border-indigo-600 px-1 py-2 text-sm font-semibold text-indigo-600">Attachment List</button>
                <button type="button" id="parkingAttachmentTab" role="tab" aria-selected="false" aria-controls="parkingAttachmentPanel" class="border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-gray-500">Attachment Parking</button>
            </div>

            <div id="attachmentListPanel" role="tabpanel" aria-labelledby="attachmentListTab">
            <div class="grid grid-cols-1 gap-3 px-5 pt-4 md:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-white">Company</label>
                    <select id="filterCompany" class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" style="width:100%">
                        <option value="">All Company</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->cpny_id }}">
                                {{ $company->cpny_id }} - {{ $company->cpny_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-white">Doc Type</label>
                    <select id="filterDoctype" class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700"
                        style="width:100%">
                        <option value="">All Doc Type</option>
                        @foreach ($doctypes as $doctype)
                            <option value="{{ $doctype }}">{{ $doctype }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-white">Search</label>
                    <input type="text" id="filterSearch"
                        class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700"
                        placeholder="Refnbr / name / filename / folder">
                </div>

                <div class="flex items-end gap-2 md:col-span-2">
                    <button type="button" id="btnFilter"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Filter
                    </button>

                    <button type="button" id="btnResetFilter"
                        class="rounded-lg bg-gray-500 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-600">
                        Reset
                    </button>
                </div>
            </div>

            <div class="relative mt-4 overflow-hidden">
                <table id="attachmentTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr
                            class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="w-10 px-4 py-3"></th>
                            <th class="w-24 px-4 py-3 text-left font-medium">Actions</th>
                            <th class="px-4 py-3 text-left font-medium">Ref Nbr</th>
                            <th class="px-4 py-3 text-left font-medium">Doc Type</th>
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Company</th>
                            <th class="px-4 py-3 text-left font-medium">Department</th>
                            <th class="px-4 py-3 text-left font-medium">Attachment Name</th>
                            <th class="px-4 py-3 text-left font-medium">Folder</th>
                            <th class="px-4 py-3 text-left font-medium">Filename</th>
                            <th class="px-4 py-3 text-left font-medium">Filesize</th>
                            <th class="px-4 py-3 text-left font-medium">Extension</th>
                            <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            </div>

            <div id="parkingAttachmentPanel" role="tabpanel" aria-labelledby="parkingAttachmentTab" class="hidden px-5 py-4">
                <div class="overflow-x-auto">
                    <table id="parkingAttachmentTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-left text-xs uppercase text-gray-500 dark:bg-white/[0.02]">
                                <th class="px-4 py-3">Action</th>
                                <th class="px-4 py-3">Doc ID</th>
                                <th class="px-4 py-3">No Polisi</th>
                                <th class="px-4 py-3">Username</th>
                                <th class="px-4 py-3">STNK</th>
                                <th class="px-4 py-3">ID Card</th>
                                <th class="px-4 py-3">Bukti Bayar</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div id="parkingAttachmentModal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="parkingAttachmentModalTitle">
        <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 id="parkingAttachmentModalTitle" class="text-lg font-semibold text-gray-900 dark:text-white">Edit Attachment Parking</h3>
                <button type="button" class="closeParkingAttachmentModal text-gray-500 hover:text-gray-800" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <p id="parkingAttachmentInfo" class="mb-4 text-sm text-gray-600 dark:text-gray-300"></p>
            <form id="parkingAttachmentForm" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4">
                    <div><label for="parkingAttachStnk" class="mb-1 block text-sm font-medium">STNK</label><input id="parkingAttachStnk" name="attach_stnk" type="file" class="block w-full text-sm"></div>
                    <div><label for="parkingAttachIdcard" class="mb-1 block text-sm font-medium">ID Card</label><input id="parkingAttachIdcard" name="attach_idcard" type="file" class="block w-full text-sm"></div>
                    <div><label for="parkingAttachBukti" class="mb-1 block text-sm font-medium">Bukti Bayar</label><input id="parkingAttachBukti" name="attach_bukti_bayar" type="file" class="block w-full text-sm"></div>
                </div>
                <p class="mt-3 text-xs text-gray-500">Pilih attachment yang ingin diganti. Maksimal 10 MB per file.</p>
                <p id="parkingAttachmentError" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="closeParkingAttachmentModal rounded bg-gray-200 px-4 py-2 text-sm text-gray-700">Cancel</button>
                    <button type="submit" id="saveParkingAttachment" class="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            let parkingTable = null;
            let selectedParkingId = null;
            const parkingListUrl = @json(route('attachments-master.parking.json'));
            const parkingViewUrl = @json(route('attachments-master.parking.view', ['id' => '__ID__', 'type' => '__TYPE__']));
            const parkingUpdateUrl = @json(route('attachments-master.parking.update', ['id' => '__ID__']));

            function setAttachmentTab(showParking) {
                $('#attachmentListPanel').toggleClass('hidden', showParking);
                $('#parkingAttachmentPanel').toggleClass('hidden', !showParking);
                $('#attachmentListTab, #parkingAttachmentTab').each(function () {
                    const active = (this.id === 'parkingAttachmentTab') === showParking;
                    $(this).attr('aria-selected', active ? 'true' : 'false')
                        .toggleClass('border-indigo-600 text-indigo-600', active)
                        .toggleClass('border-transparent text-gray-500', !active);
                });

                if (showParking && !parkingTable) {
                    const textRenderer = $.fn.dataTable.render.text();
                    const viewLink = function (type) {
                        return function (available, displayType, row) {
                            if (displayType !== 'display') return available ? 'Yes' : '-';
                            if (!available) return '<span class="text-gray-400">-</span>';
                            const url = parkingViewUrl.replace('__ID__', encodeURIComponent(row.id)).replace('__TYPE__', type);
                            return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 hover:underline">View</a>`;
                        };
                    };

                    parkingTable = $('#parkingAttachmentTable').DataTable({
                        ajax: {url: parkingListUrl, type: 'GET', dataSrc: 'data'},
                        processing: true,
                        serverSide: true,
                        searchDelay: 500,
                        order: [],
                        autoWidth: false,
                        columns: [
                            {data: 'id', orderable: false, searchable: false, render: function () {
                                return '<button type="button" class="editParkingAttachment rounded bg-indigo-600 px-3 py-2 text-white" title="Edit attachment" aria-label="Edit attachment"><i class="fa-solid fa-pen-to-square"></i></button>';
                            }},
                            {data: 'docid', defaultContent: '-', render: textRenderer},
                            {data: 'nopol', defaultContent: '-', render: textRenderer},
                            {data: 'username', defaultContent: '-', render: textRenderer},
                            {data: 'attach_stnk', orderable: false, searchable: false, render: viewLink('stnk')},
                            {data: 'attach_idcard', orderable: false, searchable: false, render: viewLink('idcard')},
                            {data: 'attach_bukti_bayar', orderable: false, searchable: false, render: viewLink('bukti_bayar')}
                        ]
                    });
                } else if (showParking) {
                    parkingTable.columns.adjust();
                }
            }

            $('#attachmentListTab').on('click', function () { setAttachmentTab(false); });
            $('#parkingAttachmentTab').on('click', function () { setAttachmentTab(true); });

            $('#parkingAttachmentTable').on('click', '.editParkingAttachment', function () {
                const row = parkingTable.row($(this).closest('tr')).data();
                if (!row) return;
                selectedParkingId = row.id;
                $('#parkingAttachmentForm')[0].reset();
                $('#parkingAttachmentError').addClass('hidden').text('');
                $('#parkingAttachmentInfo').text([row.docid, row.nopol, row.username || row.nama].filter(Boolean).join(' | '));
                $('#parkingAttachmentModal').removeClass('hidden').addClass('flex');
            });

            $('.closeParkingAttachmentModal').on('click', function () {
                $('#parkingAttachmentModal').addClass('hidden').removeClass('flex');
                selectedParkingId = null;
            });

            $('#parkingAttachmentForm').on('submit', function (event) {
                event.preventDefault();
                const form = this;
                if (!selectedParkingId) return;
                if (!Array.from(form.querySelectorAll('input[type="file"]')).some(input => input.files.length)) {
                    $('#parkingAttachmentError').text('Pilih minimal satu attachment.').removeClass('hidden');
                    return;
                }
                $('#saveParkingAttachment').prop('disabled', true);
                $('#parkingAttachmentError').addClass('hidden').text('');
                $.ajax({
                    url: parkingUpdateUrl.replace('__ID__', encodeURIComponent(selectedParkingId)),
                    type: 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false
                }).done(function () {
                    $('#parkingAttachmentModal').addClass('hidden').removeClass('flex');
                    selectedParkingId = null;
                    parkingTable.ajax.reload(null, false);
                }).fail(function (xhr) {
                    const response = xhr.responseJSON || {};
                    const errors = response.errors ? Object.values(response.errors).flat().join(' ') : '';
                    $('#parkingAttachmentError').text(errors || response.message || 'Gagal memperbarui attachment.').removeClass('hidden');
                }).always(function () {
                    $('#saveParkingAttachment').prop('disabled', false);
                });
            });

            $('#filterDoctype').select2({
                width: '100%',
                placeholder: 'All Doc Type',
                allowClear: true
            });

            $('#filterCompany').select2({
                width: '100%',
                placeholder: 'All Company',
                allowClear: true
            });

            if ($.fn.DataTable.isDataTable('#attachmentTable')) {
                $('#attachmentTable').DataTable().clear().destroy();
            }


            // With serverSide, export buttons would only export the current page: fetch everything first.
            function exportAll(type) {
                return function(e, dt, button, config) {
                    const self = this;
                    const oldStart = dt.settings()[0]._iDisplayStart;
                    dt.one('preXhr', function(e, s, data) {
                        data.start = 0;
                        data.length = -1;
                        dt.one('preDraw', function(e, settings) {
                            $.fn.dataTable.ext.buttons[type].action.call(self, e, dt, button, config);
                            dt.one('preXhr', function(e, s, data) {
                                settings._iDisplayStart = oldStart;
                                data.start = oldStart;
                            });
                            setTimeout(dt.ajax.reload, 0);
                            return false;
                        });
                    });
                    dt.ajax.reload();
                };
            }
            let table = $('#attachmentTable').DataTable({
                ajax: {
                    url: "{{ route('attachments-master.json') }}",
                    type: "GET",
                    data: function(d) {
                        d.cpny_id = $('#filterCompany').val();
                        d.doctype = $('#filterDoctype').val();
                        d.q = $('#filterSearch').val();
                    },
                    dataSrc: "data",
                    error: function(xhr) {
                        console.error('AJAX Error:', xhr.responseText);
                    }
                },
                processing: true,
                serverSide: true,
                searchDelay: 500,
                order: [],
                autoWidth: false,
                responsive: {
                    details: {
                        type: 'column',
                        target: 0
                    }
                },
                columnDefs: [{
                        targets: 0,
                        width: '28px',
                        className: 'dtr-control',
                        orderable: false,
                        searchable: false
                    },
                    {
                        targets: 1,
                        orderable: false,
                        searchable: false
                    }
                ],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                buttons: [{
                        extend: 'excelHtml5',
                        action: exportAll('excelHtml5'),
                        text: '↓ Excel',
                        title: 'Attachment List',
                        className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                        exportOptions: {
                            columns: [2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                        }
                    },
                    {
                        extend: 'csvHtml5',
                        action: exportAll('csvHtml5'),
                        text: '↓ CSV',
                        title: 'Attachment List',
                        className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                        exportOptions: {
                            columns: [2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]
                        }
                    }
                ],
                columns: [{
                        data: null,
                        defaultContent: ''
                    },
                    {
                        data: 'id',
                        render: function(data, type, row) {
                            const open = row.can_open ?
                                `<a href="/attachments-master/legacy/${row.id}/view" target="_blank" rel="noopener" title="Open file" class="ml-2 text-indigo-600 hover:text-indigo-800">&#128065;</a>` :
                                '';
                            return `
                                <div class="flex items-center justify-center">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleStatus"
                                            data-id="${row.id}" data-source="${row.source}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    ${open}
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'refnbr',
                        defaultContent: '-'
                    },
                    {
                        data: 'doctype',
                        defaultContent: '-',
                        render: function(data, type, row) {
                            if (type !== 'display') return data;
                            return row.source === 'legacy' ?
                                `${data} <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[0.625rem] font-semibold text-amber-700">Legacy</span>` :
                                data;
                        }
                    },
                    {
                        data: 'attachment_date',
                        defaultContent: '-'
                    },
                    {
                        data: 'cpny_id',
                        defaultContent: '-'
                    },
                    {
                        data: 'department_id',
                        defaultContent: '-'
                    },
                    {
                        data: 'attachment_name',
                        defaultContent: '-'
                    },
                    {
                        data: 'folder',
                        defaultContent: '-'
                    },
                    {
                        data: 'filename',
                        defaultContent: '-'
                    },
                    {
                        data: 'filesize',
                        defaultContent: '-'
                    },
                    {
                        data: 'extention',
                        defaultContent: '-'
                    },
                    {
                        data: 'status',
                        className: 'text-center',
                        render: function(data) {
                            return data === 'A' ?
                                '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>' :
                                '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                        }
                    }
                ]
            });

            $('#btnFilter').click(function() {
                table.ajax.reload(null, true);
            });

            $('#btnResetFilter').click(function() {
                $('#filterCompany').val(null).trigger('change');
                $('#filterDoctype').val(null).trigger('change');
                $('#filterSearch').val('');
                table.ajax.reload(null, true);
            });

            $('#filterSearch').on('keypress', function(e) {
                if (e.which === 13) {
                    table.ajax.reload(null, true);
                }
            });

            $(document).on('change', '.toggleStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/attachments-master/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus,
                        source: $(this).data('source')
                    },
                    success: function() {
                        table.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        table.ajax.reload(null, false);
                    }
                });
            });
        });
    </script>
</x-app-layout>
