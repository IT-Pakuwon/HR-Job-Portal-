<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    <div class="max-w-9xl mx-auto w-full p-2">
        <div
            class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
            <div
                class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-hashtag"></i></span><span>Autonumber Setup<span class="set-hint">Running numbers for each document type</span></span></h2>
                <button id="addAutonbrBtn"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    + Add Autonbr
                </button>
            </div>

            <div class="relative overflow-hidden">
                <table id="autonbrTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr
                            class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="w-10 px-4 py-3"></th>
                            <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                            <th class="px-4 py-3 text-left font-medium">Doctype</th>
                            <th class="px-4 py-3 text-left font-medium">Description</th>
                            <th class="w-24 px-4 py-3 text-left font-medium">Year</th>
                            <th class="w-24 px-4 py-3 text-left font-medium">Month</th>
                            <th class="w-32 px-4 py-3 text-left font-medium">Number</th>
                            <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- Modal --}}
        <div id="autonbrModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-xl rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="autonbrModalTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">
                    Add Autonbr
                </h2>

                <form id="autonbrForm">
                    @csrf
                    <input type="hidden" id="id" name="id">

                    {{-- Doctype + Year --}}
                    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Doctype</label>
                            <input type="text" id="doctype" name="doctype"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700"
                                placeholder="mis: SPPB, CS, PO" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Year</label>
                            <input type="number" id="year" name="year"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" min="2000"
                                max="2100" required>
                        </div>
                    </div>

                    {{-- Month + Number --}}
                    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Month</label>
                            <select id="month" name="month"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">Select</option>
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}">{{ sprintf('%02d', $m) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Number</label>
                            <input type="number" id="number" name="number" value="0"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" min="0" required>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeAutonbrModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="loadingOverlay"
        class="hidden fixed inset-0 z-[9999] flex items-center justify-center bg-black/40">
        <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-lg dark:bg-gray-800">
            <svg class="h-6 w-6 animate-spin text-indigo-600" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10"
                    stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Processing...</span>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showLoading() {
            $('#loadingOverlay').removeClass('hidden');
        }

        function hideLoading() {
            $('#loadingOverlay').addClass('hidden');
        }
        $(document).ready(function() {

            // ===== DataTable =====
            let table = $('#autonbrTable').DataTable({
                ajax: {
                    url: "{{ route('autonbrs.json') }}",
                    type: "GET",
                    dataSrc: 'data'
                },
                processing: true,
                serverSide: false,
                lengthMenu: [
                    [10, 25, 50, 100, 250, -1],
                    [10, 25, 50, 100, 250, 'All']
                ],
                responsive: {
                    details: {
                        type: 'column',
                        target: 0 // 👈 this is REQUIRED
                    }
                },

                columnDefs: [{
                    targets: 0,
                    width: '28px',
                    className: 'dtr-control',
                    orderable: false
                }],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                buttons: [{
                        extend: 'excelHtml5',
                        text: '↓ Excel',
                        title: 'User',
                        className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                        exportOptions: {
                            columns: ':visible',
                            modifier: {
                                page: 'current'
                            }
                        }
                    },
                    {
                        extend: 'csvHtml5',
                        text: '↓ CSV',
                        title: 'User',
                        className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                        exportOptions: {
                            columns: ':visible',
                            modifier: {
                                page: 'current'
                            }
                        }
                    }
                ],
                columns: [{
                        data: null,
                        defaultContent: ''
                    }, {
                        data: 'id',
                        render: function(data, type, row) {
                            return `
                                        <div class="flex justify-center space-x-2">
                                            <label class="switch">
                                                <input type="checkbox" class="toggleStatus"
                                                    data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                                <span class="slider round"></span>
                                            </label>
                                            <button class="editAutonbrBtn bg-blue-500 text-white px-2 py-1 rounded"
                                                data-id="${data}">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    `;
                        }
                    },
                    {
                        data: 'doctype'
                    },
                    {
                        data: 'doctype_descr',
                        defaultContent: '',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'year',
                        className: 'text-right'
                    },
                    {
                        data: 'month',
                        className: 'text-right',
                        render: function(data) {
                            if (!data) return '';
                            let m = parseInt(data, 10);
                            if (isNaN(m)) return data;
                            return m.toString().padStart(2, '0');
                        }
                    },
                    {
                        data: 'number',
                        className: 'text-right',
                        render: function(data) {
                            return data ? parseInt(data, 10).toLocaleString('id-ID') : '0';
                        }
                    },
                    {
                        data: 'status',
                        className: 'text-center',
                        render: function(data) {
                            return data === 'A' ?
                                '<span class="bg-green-300/30 text-green-600 font-semibold px-3 py-1 rounded">Active</span>' :
                                '<span class="bg-red-300/30 text-red-600 font-semibold px-3 py-1 rounded">Inactive</span>';
                        }
                    }
                ]
            });

            // ===== Add =====
            $('#addAutonbrBtn').click(function() {
                $('#autonbrModalTitle').text("Add Autonbr");
                $('#autonbrForm')[0].reset();
                $('#id').val('');
                $('#autonbrModal').removeClass('hidden');
            });

            // ===== Edit =====
            $(document).on('click', '.editAutonbrBtn', function() {
                let id = $(this).data('id');

                $('#autonbrModalTitle').text("Loading...");
                $('#autonbrForm')[0].reset();
                $('#id').val(id);
                $('#autonbrModal').removeClass('hidden');
                showLoading();

                $.get(`/autonbrs/${id}/edit`, function(data) {
                    $('#autonbrModalTitle').text("Edit Autonbr");
                    $('#doctype').val(data.doctype);
                    $('#year').val(data.year);
                    // $('#month').val(data.month);
                    let month = parseInt(data.month, 10); // convert "01" -> 1
                    $('#month').val(month);
                    $('#number').val(data.number);
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#autonbrModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data autonbr'
                    });

                    console.error(xhr.responseText);
                });
            });

            // ===== Toggle Status =====
            $(document).on('change', '.toggleStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/autonbrs/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        table.ajax.reload(null, false);
                    }
                });
            });

            // ===== Submit (create / update) =====
            $('#autonbrForm').submit(function(e) {
                e.preventDefault();

                let id = $('#id').val();
                let url = id ? `/autonbrs/${id}` : "{{ route('autonbrs.store') }}";
                let method = 'POST';
                let formEl = document.getElementById('autonbrForm');
                let formData = new FormData(formEl);

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();
                $('#autonbrForm button[type="submit"]').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: method,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#autonbrForm button[type="submit"]').prop('disabled', false);

                        $('#autonbrModal').addClass('hidden');
                        $('#autonbrForm')[0].reset();
                        $('#id').val('');
                        table.ajax.reload();

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Autonbr saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#autonbrForm button[type="submit"]').prop('disabled', false);

                        let msg = 'Gagal menyimpan autonbr';

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            msg = Object.values(xhr.responseJSON.errors)
                                .map(arr => arr.join(', '))
                                .join('\n');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeAutonbrModal').click(function() {
                $('#autonbrForm')[0].reset();
                $('#id').val('');
                $('#autonbrModal').addClass('hidden');
            });
        });
    </script>
</x-app-layout>
