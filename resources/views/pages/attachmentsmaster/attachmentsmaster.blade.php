<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    @php
        $currentPage = Route::currentRouteName() == 'attachments-master' ? 'Attachments Master' : '';
    @endphp

    <style>
        .parking-view-link { display: inline-flex; align-items: center; gap: .45rem; min-height: 2rem; padding: .35rem .75rem; border: 1px solid #b8eae3; border-radius: .375rem; background: #edfaf7; color: #087c72; font-size: .75rem; font-weight: 600; transition: background-color .15s, border-color .15s, color .15s; }
        .parking-view-link:hover { background: #d7f5ef; border-color: #80d5c8; color: #075f58; }
        .parking-view-link:focus-visible, .parking-modal-close:focus-visible, .parking-upload-input:focus-visible { outline: 3px solid #80d5c8; outline-offset: 2px; }
        .parking-modal-overlay { background: rgba(15, 23, 42, .52); }
        .parking-modal-dialog { width: 100%; max-width: 37rem; max-height: calc(100vh - 2rem); overflow-y: auto; border-radius: .5rem; background: #fff; box-shadow: 0 24px 55px rgba(15, 23, 42, .24); }
        .parking-modal-header { display: flex; align-items: flex-start; gap: .875rem; padding: 1.35rem 1.5rem; border-bottom: 1px solid #edf0f2; }
        .parking-modal-icon { display: inline-flex; flex: 0 0 2.75rem; width: 2.75rem; height: 2.75rem; align-items: center; justify-content: center; border-radius: .5rem; background: #e2f7f2; color: #0d857a; }
        .parking-modal-heading { flex: 1; min-width: 0; }
        .parking-modal-heading h3 { margin: 0; color: #172334; font-size: 1rem; font-weight: 700; line-height: 1.4; }
        .parking-modal-heading p { margin: .2rem 0 0; color: #6b7788; font-size: .8rem; line-height: 1.4; }
        .parking-modal-close { display: inline-flex; width: 2rem; height: 2rem; flex: 0 0 2rem; align-items: center; justify-content: center; border: 0; border-radius: .375rem; background: transparent; color: #718096; }
        .parking-modal-close:hover { background: #f1f5f4; color: #253647; }
        .parking-modal-body { padding: 1.25rem 1.5rem; }
        .parking-modal-meta { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; padding: .875rem 1rem; border: 1px solid #e4eeec; border-radius: .5rem; background: #f6faf9; }
        .parking-modal-meta-label { display: block; margin-bottom: .25rem; color: #72818f; font-size: .6875rem; font-weight: 600; text-transform: uppercase; }
        .parking-modal-meta-value { display: block; overflow-wrap: anywhere; color: #253647; font-size: .8125rem; font-weight: 600; }
        .parking-upload-list { display: grid; gap: .8rem; margin-top: 1.15rem; }
        .parking-upload-label { display: flex; align-items: center; gap: .5rem; margin-bottom: .4rem; color: #344456; font-size: .8125rem; font-weight: 600; }
        .parking-upload-label i { width: 1rem; color: #0d857a; text-align: center; }
        .parking-upload-input { display: block; width: 100%; min-width: 0; padding: .375rem; border: 1px solid #dce5e4; border-radius: .375rem; background: #fff; color: #677586; font-size: .8125rem; }
        .parking-upload-input::file-selector-button { margin-right: .75rem; padding: .45rem .75rem; border: 0; border-radius: .25rem; background: #e8f7f4; color: #087c72; font-size: .75rem; font-weight: 600; cursor: pointer; }
        .parking-upload-input::file-selector-button:hover { background: #d4f1eb; }
        .parking-modal-note { margin-top: 1rem; color: #72818f; font-size: .75rem; line-height: 1.5; }
        .parking-modal-footer { display: flex; justify-content: flex-end; gap: .625rem; padding: 1rem 1.5rem; border-top: 1px solid #edf0f2; background: #fafcfb; }
        .parking-modal-button { display: inline-flex; min-height: 2.5rem; align-items: center; justify-content: center; gap: .5rem; padding: .55rem 1rem; border: 1px solid #dce5e4; border-radius: .375rem; background: #fff; color: #435365; font-size: .8125rem; font-weight: 600; }
        .parking-modal-button:hover { background: #f3f7f6; }
        .parking-modal-button-primary { border-color: #0d857a; background: #0d857a; color: #fff; }
        .parking-modal-button-primary:hover:not(:disabled) { background: #096f66; }
        .parking-modal-button:disabled { opacity: .6; cursor: wait; }
        .dark .parking-modal-dialog, .dark .parking-upload-input { background: #1f2937; color: #e5e7eb; }
        .dark .parking-modal-header, .dark .parking-modal-footer { border-color: #374151; }
        .dark .parking-modal-heading h3, .dark .parking-modal-meta-value, .dark .parking-upload-label { color: #f3f4f6; }
        .dark .parking-modal-meta, .dark .parking-modal-footer { background: #17212e; border-color: #374151; }
        .dark .parking-upload-input, .dark .parking-modal-button:not(.parking-modal-button-primary) { border-color: #4b5563; background: #273444; color: #e5e7eb; }
        @media (max-width: 480px) { .parking-modal-header, .parking-modal-body { padding: 1rem; } .parking-modal-footer { padding: .875rem 1rem; } .parking-modal-meta { grid-template-columns: 1fr; gap: .65rem; } }
    </style>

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

    <div id="masterAttachmentModal" class="parking-modal-overlay fixed inset-0 z-[9999] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="masterAttachmentModalTitle">
        <div class="parking-modal-dialog">
            <div class="parking-modal-header">
                <span class="parking-modal-icon" aria-hidden="true"><i class="fa-solid fa-file-arrow-up"></i></span>
                <div class="parking-modal-heading">
                    <h3 id="masterAttachmentModalTitle">Edit Attachment</h3>
                    <p>Perbarui file untuk dokumen yang dipilih.</p>
                </div>
                <button type="button" class="parking-modal-close closeMasterAttachmentModal" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="masterAttachmentForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="source" id="masterAttachmentSource">
                <div class="parking-modal-body">
                    <div class="parking-modal-meta">
                        <div><span class="parking-modal-meta-label">Ref Nbr</span><span id="masterAttachmentRef" class="parking-modal-meta-value"></span></div>
                        <div><span class="parking-modal-meta-label">Doc Type</span><span id="masterAttachmentType" class="parking-modal-meta-value"></span></div>
                        <div><span class="parking-modal-meta-label">Attachment Name</span><span id="masterAttachmentName" class="parking-modal-meta-value"></span></div>
                    </div>
                    <div class="parking-upload-list">
                        <div><label for="masterAttachmentFile" class="parking-upload-label"><i class="fa-solid fa-paperclip" aria-hidden="true"></i> File baru</label><input id="masterAttachmentFile" name="attachment" type="file" class="parking-upload-input" required></div>
                    </div>
                    <p class="parking-modal-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Maksimal 10 MB per file.</p>
                    <p id="masterAttachmentError" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
                </div>
                <div class="parking-modal-footer">
                    <button type="button" class="parking-modal-button closeMasterAttachmentModal">Cancel</button>
                    <button type="submit" id="saveMasterAttachment" class="parking-modal-button parking-modal-button-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Update</button>
                </div>
            </form>
        </div>
    </div>

    <div id="parkingAttachmentModal" class="parking-modal-overlay fixed inset-0 z-[9999] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="parkingAttachmentModalTitle">
        <div class="parking-modal-dialog">
            <div class="parking-modal-header">
                <span class="parking-modal-icon" aria-hidden="true"><i class="fa-solid fa-file-arrow-up"></i></span>
                <div class="parking-modal-heading">
                    <h3 id="parkingAttachmentModalTitle">Edit Attachment Parking</h3>
                    <p>Perbarui dokumen kendaraan yang dipilih.</p>
                </div>
                <button type="button" class="parking-modal-close closeParkingAttachmentModal" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="parkingAttachmentForm" enctype="multipart/form-data">
                @csrf
                <div class="parking-modal-body">
                    <div class="parking-modal-meta">
                        <div><span class="parking-modal-meta-label">Doc ID</span><span id="parkingAttachmentDocid" class="parking-modal-meta-value"></span></div>
                        <div><span class="parking-modal-meta-label">No Polisi</span><span id="parkingAttachmentNopol" class="parking-modal-meta-value"></span></div>
                        <div><span class="parking-modal-meta-label">Username / Name</span><span id="parkingAttachmentUser" class="parking-modal-meta-value"></span></div>
                    </div>
                    <div class="parking-upload-list">
                        <div><label for="parkingAttachStnk" class="parking-upload-label"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> STNK</label><input id="parkingAttachStnk" name="attach_stnk" type="file" class="parking-upload-input"></div>
                        <div><label for="parkingAttachIdcard" class="parking-upload-label"><i class="fa-solid fa-id-card" aria-hidden="true"></i> ID Card</label><input id="parkingAttachIdcard" name="attach_idcard" type="file" class="parking-upload-input"></div>
                        <div><label for="parkingAttachBukti" class="parking-upload-label"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Bukti Bayar</label><input id="parkingAttachBukti" name="attach_bukti_bayar" type="file" class="parking-upload-input"></div>
                    </div>
                    <p class="parking-modal-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Pilih attachment yang ingin diganti. Maksimal 10 MB per file.</p>
                    <p id="parkingAttachmentError" class="mt-3 hidden text-sm text-red-600" role="alert"></p>
                </div>
                <div class="parking-modal-footer">
                    <button type="button" class="parking-modal-button closeParkingAttachmentModal">Cancel</button>
                    <button type="submit" id="saveParkingAttachment" class="parking-modal-button parking-modal-button-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            let parkingTable = null;
            let selectedParkingId = null;
            let selectedMasterAttachmentId = null;
            const masterAttachmentReplaceUrl = @json(route('attachments-master.replace', ['id' => '__ID__']));
            const masterAttachmentViewUrl = @json(route('attachments-master.view', ['id' => '__ID__']));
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
                            return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="parking-view-link" aria-label="View ${type.replace('_', ' ')}"><i class="fa-regular fa-eye" aria-hidden="true"></i><span>View</span></a>`;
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
                $('#parkingAttachmentDocid').text(row.docid || '-');
                $('#parkingAttachmentNopol').text(row.nopol || '-');
                $('#parkingAttachmentUser').text(row.username || row.nama || '-');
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
                            const viewUrl = row.source === 'legacy'
                                ? `/attachments-master/legacy/${encodeURIComponent(row.id)}/view`
                                : masterAttachmentViewUrl.replace('__ID__', encodeURIComponent(row.id));
                            const open = row.can_open ?
                                `<a href="${viewUrl}" target="_blank" rel="noopener noreferrer" title="View attachment" aria-label="View attachment" class="parking-view-link"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>` : '';
                            return `
                                <div class="flex items-center justify-center gap-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleStatus"
                                            data-id="${row.id}" data-source="${row.source}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button type="button" class="editMasterAttachment parking-view-link" title="Edit attachment" aria-label="Edit attachment"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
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

            $('#attachmentTable').on('click', '.editMasterAttachment', function() {
                const $tr = $(this).closest('tr');
                const row = table.row($tr.hasClass('child') ? $tr.prev() : $tr).data();
                if (!row) return;
                selectedMasterAttachmentId = row.id;
                $('#masterAttachmentForm')[0].reset();
                $('#masterAttachmentSource').val(row.source);
                $('#masterAttachmentRef').text(row.refnbr || '-');
                $('#masterAttachmentType').text(row.doctype || '-');
                $('#masterAttachmentName').text(row.attachment_name || '-');
                $('#masterAttachmentError').addClass('hidden').text('');
                $('#masterAttachmentModal').removeClass('hidden').addClass('flex');
            });

            $('.closeMasterAttachmentModal').on('click', function() {
                $('#masterAttachmentModal').addClass('hidden').removeClass('flex');
                selectedMasterAttachmentId = null;
            });

            $('#masterAttachmentForm').on('submit', function(event) {
                event.preventDefault();
                if (!selectedMasterAttachmentId) return;
                $('#saveMasterAttachment').prop('disabled', true);
                $('#masterAttachmentError').addClass('hidden').text('');
                $.ajax({
                    url: masterAttachmentReplaceUrl.replace('__ID__', encodeURIComponent(selectedMasterAttachmentId)),
                    type: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false
                }).done(function() {
                    $('#masterAttachmentModal').addClass('hidden').removeClass('flex');
                    selectedMasterAttachmentId = null;
                    table.ajax.reload(null, false);
                }).fail(function(xhr) {
                    const response = xhr.responseJSON || {};
                    const errors = response.errors ? Object.values(response.errors).flat().join(' ') : '';
                    $('#masterAttachmentError').text(errors || response.message || 'Gagal memperbarui attachment.').removeClass('hidden');
                }).always(function() {
                    $('#saveMasterAttachment').prop('disabled', false);
                });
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
