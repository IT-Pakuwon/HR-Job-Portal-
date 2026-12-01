<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <div
            class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            {{-- header + tombol add --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] md:flex-row md:items-center md:justify-between">
                <h2 class="text-base font-semibold tracking-tight text-gray-800 dark:text-gray-100">✅ Ms Approval
                    Group Biaya List</h2>
                <button id="addApprovalBtn"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    + Add Approval Group Biaya
                </button>
            </div>
            <div class="flex flex-wrap items-end gap-3 px-5 pt-4">
                <div class="min-w-[200px] flex-1">
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Filter Doc Type
                    </label>
                    <select id="filterDoctype"
                        class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                        <option value="">All Document Type</option>
                        @foreach ($doctypes as $dt)
                            <option value="{{ $dt->doctype }}">{{ $dt->doctype }} - {{ $dt->doctype_descr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[200px] flex-1">
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Filter Company
                    </label>
                    <select id="filterCompany"
                        class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                        <option value="">All Company</option>
                        @foreach ($companies as $c)
                            <option value="{{ $c->cpny_id }}">{{ $c->cpny_id }} - {{ $c->cpny_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[200px] flex-1">
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Filter Department
                    </label>
                    <select id="filterDept"
                        class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                        <option value="">All Department</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->department_id }}">{{ $d->department_id }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[200px] flex-1">
                    <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Filter Group Biaya
                    </label>
                    <select id="filterGroupBiaya"
                        class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                        <option value="">All Group Biaya</option>
                        @foreach ($groupbiaya as $g)
                            <option value="{{ $g->groupbiayadescr }}">
                                {{ $g->groupbiayadescr }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-6">
                    <button id="clearUserFilters" type="button"
                        class="rounded-lg border px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-500 dark:text-gray-200 dark:hover:bg-gray-600">
                        Clear Filter
                    </button>
                </div>
            </div>

            <div class="relative mt-4 overflow-hidden">
                <table id="approvalTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr
                            class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="w-10 px-4 py-3"></th>
                            <th class="col-actions w-24 px-2 py-3 text-left font-medium">Actions</th>
                            <th class="col-level w-16 px-2 py-3 text-left font-medium">Level</th>
                            <th class="col-doctype px-2 py-3 text-left font-medium">Doc Type</th>
                            <th class="px-2 py-3 text-left font-medium">Company</th>
                            <th class="px-2 py-3 text-left font-medium">Department</th>
                            <th class="px-2 py-3 text-left font-medium">Group Biaya</th>
                            <th class="col-name px-2 py-3 text-left font-medium">Name</th>
                            <th class="px-2 py-3 text-left font-medium">Type Condition</th>
                            <th class="col-status w-24 px-2 py-3 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- Modal --}}
        <div id="approvalModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
            <div class="relative w-full max-w-6xl rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="approvalModalTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">
                    Add Approval Group Biaya
                </h2>
                <form id="approvalForm">
                    @csrf
                    <input type="hidden" id="id" name="id">

                    {{-- Baris atas: Doctype, Company, Department, Group Biaya --}}
                    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-4">
                        {{-- DOCTYPE --}}
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Doctype</label>
                            <select id="aprv_doctype" name="aprv_doctype"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">choose </option>
                                @foreach ($doctypes as $dt)
                                    <option value="{{ $dt->doctype }}">{{ $dt->doctype }} - {{ $dt->doctype_descr }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- COMPANY --}}
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Company</label>
                            <select id="aprv_cpnyid_select" name="aprv_cpnyid"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">choose </option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c->cpny_id }}">
                                        {{ $c->cpny_id }} — {{ $c->cpny_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- DEPARTMENT --}}
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Department</label>
                            <select id="aprv_departementid" name="aprv_departementid"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">choose </option>
                            </select>
                        </div>
                        {{-- GROUP BIAYA --}}
                        <div>
                            <label class="mb-1 block text-gray-700 dark:text-white">Group Biaya</label>
                            <select id="aprv_groupbiaya" name="aprv_groupbiaya"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">choose </option>
                                @foreach ($groupbiaya as $g)
                                    <option value="{{ $g->groupbiaya_id }}">
                                        {{ $g->groupbiaya_id }} - {{ $g->groupbiayadescr }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Approval Lines --}}
                    <div class="rounded-lg border bg-gray-50 p-3 dark:border-gray-600 dark:bg-gray-800">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                Approval Lines
                            </span>
                            <button type="button" id="addLineBtn"
                                class="rounded bg-indigo-500 px-3 py-1 text-sm font-semibold text-white">
                                ADD
                            </button>
                        </div>

                        <div
                            class="mb-1 hidden grid-cols-4 gap-2 text-sm font-semibold text-gray-600 md:grid dark:text-gray-300">
                            <div>Level</div>
                            <div>Name</div>
                            <div>Type Condition</div>
                        </div>

                        <div id="linesContainer" class="space-y-2">
                            {{-- baris dynamic via JS --}}
                        </div>
                    </div>

                    {{-- template options username (hidden) --}}
                    <select id="usernameOptionsTemplate" class="hidden">
                        <option value="">choose </option>
                        @foreach ($users as $u)
                            <option value="{{ $u->username }}">{{ $u->name }}</option>
                        @endforeach
                    </select>

                    {{-- template options group biaya (hidden) --}}
                    <select id="groupBiayaOptionsTemplate" class="hidden">
                        <option value="">choose </option>
                        @foreach ($groupbiaya as $g)
                            <option value="{{ $g->groupbiaya_id }}">
                                {{ $g->groupbiaya_id }} - {{ $g->groupbiayadescr }}
                            </option>
                        @endforeach
                    </select>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeApprovalModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="saveOverlay" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/40">
        <div class="flex items-center gap-3 rounded-xl bg-white px-5 py-4 shadow-lg dark:bg-gray-800">
            <svg class="h-6 w-6 animate-spin text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">
                Saving approval...
            </div>
        </div>
    </div>

    {{-- Select2 CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const TYPECONDITION_OPTIONS = ['ADD', 'DEL'];
    </script>

    <script>
        $(document).ready(function() {

            // ===== DataTable =====
            let table = $('#approvalTable').DataTable({
                ajax: {
                    url: "{{ route('approvalsgroupbiaya.json') }}",
                    type: "GET",
                    cache: false,
                    data: function(d) {
                        d._t = new Date().getTime();
                    },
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
                columns: [
                    {
                        data: null,
                        defaultContent: ''
                    },
                    {
                        data: 'id',
                        className: 'text-center col-actions',
                        render: function(data, type, row) {
                            return `
                                <div class="flex justify-center space-x-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleStatus"
                                            data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button class="editApprovalBtn bg-blue-500 text-white px-2 py-1 rounded"
                                        data-id="${data}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'aprv_leveling',
                        className: 'text-center col-level'
                    },
                    {
                        data: 'aprv_doctype',
                        className: 'col-doctype'
                    },
                    {
                        data: 'aprv_cpnyid'
                    },
                    {
                        data: 'aprv_departementid'
                    },
                    {
                        data: 'groupbiayadescr',
                        defaultContent: '-',
                        render: function(data, type, row) {
                            return data || row.aprv_groupbiaya || '-';
                        }
                    },
                    {
                        data: 'aprv_name',
                        className: 'col-name'
                    },
                    {
                        data: 'aprv_typecondition',
                        defaultContent: '-'
                    },
                    {
                        data: 'status',
                        className: 'text-center col-status',
                        render: function(data) {
                            return data === 'A'
                                ? '<span class="bg-green-300/30 text-green-600 font-semibold px-4 py-1 rounded">Active</span>'
                                : '<span class="bg-red-300/30 text-red-600 font-semibold px-4 py-1 rounded">Inactive</span>';
                        }
                    }
                ]
            });

            // ===== INIT select2 (header + filter) =====
            // ==== Select2 untuk field di dalam modal ====
            $('#aprv_doctype, #aprv_departementid, #aprv_cpnyid_select, #aprv_groupbiaya').select2({
                width: '100%',
                dropdownParent: $('#approvalModal')
            });

            // ==== Select2 untuk FILTER di atas tabel (di luar modal) ====
            $('#filterDoctype, #filterCompany, #filterDept, #filterGroupBiaya').select2({
                width: '100%'
            });


            function applyColumnFilter(selectId, colIndex) {
                $(selectId).on('change', function() {
                    const val = $(this).val();
                    if (val) {
                        const regex = '^' + $.fn.dataTable.util.escapeRegex(val) + '$';
                        table.column(colIndex).search(regex, true, false).draw();
                    } else {
                        table.column(colIndex).search('', false, false).draw();
                    }
                });
            }

            // kolom: 2 = doctype, 3 = company, 4 = department
            applyColumnFilter('#filterDoctype', 3);
            applyColumnFilter('#filterCompany', 4);
            applyColumnFilter('#filterDept', 5);
            applyColumnFilter('#filterGroupBiaya', 6);

            $('#clearUserFilters').on('click', function() {
                $('#filterDoctype').val('').trigger('change');
                $('#filterCompany').val('').trigger('change');
                $('#filterDept').val('').trigger('change');
                $('#filterGroupBiaya').val('').trigger('change');

                table.search('').columns().search('').draw();
            });

            // ===== Helper baris approval line =====
            function buildOptions(arr, selected) {
                let html = `<option value=""></option>`;
                const list = arr.slice();

                // Preserve a stored value even if it's not one of the current options
                // (e.g. legacy data), instead of silently dropping it from the dropdown.
                if (selected && !list.some(v => String(v) === String(selected))) {
                    list.push(selected);
                }

                list.forEach(v => {
                    const sel = (selected && String(selected) === String(v)) ? 'selected' : '';
                    html += `<option value="${escapeHtml(v)}" ${sel}>${escapeHtml(v)}</option>`;
                });
                return html;
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function lineRowTemplate(idx, data) {
                const level = data?.aprv_leveling ?? '';
                const typeConditionVal = data?.aprv_typecondition ?? '';

                return `
                    <div class="grid grid-cols-1 items-start gap-2 md:grid-cols-3 line-row" data-row="${idx}">
                        <div>
                            <label class="md:hidden text-sm text-gray-500 dark:text-gray-300">Level</label>
                            <input type="text" name="aprv_leveling[]"
                                class="level-input w-full rounded-lg border px-2 py-1 text-sm dark:bg-gray-700"
                                value="${level}" placeholder="0.00" inputmode="decimal" autocomplete="off" required>
                        </div>

                        <div>
                            <label class="md:hidden text-sm text-gray-500 dark:text-gray-300">Name</label>
                            <select name="aprv_username[${idx}][]"
                                class="w-full rounded-lg border px-2 py-1 text-sm sel-username dark:bg-gray-700"
                                multiple required></select>
                        </div>

                        <div class="flex gap-2">
                            <div class="flex-1">
                                <label class="md:hidden text-sm text-gray-500 dark:text-gray-300">Type Condition</label>
                                <select name="aprv_typecondition[]"
                                    class="w-full rounded-lg border px-2 py-1 text-sm sel-typecondition dark:bg-gray-700"
                                    required>
                                    ${buildOptions(TYPECONDITION_OPTIONS, typeConditionVal)}
                                </select>
                            </div>

                            <button type="button"
                                class="removeLineBtn self-center rounded bg-red-500 px-2 py-1 text-sm font-semibold text-white">
                                ✕
                            </button>
                        </div>
                    </div>
                `;
            }


            let lineIdxCounter = 0;

            function addLineRow(data) {
                const idx = lineIdxCounter++;
                $('#linesContainer').append(lineRowTemplate(idx, data || {}));

                const $row = $('#linesContainer').find(`.line-row[data-row="${idx}"]`);

                const optionsHtml = $('#usernameOptionsTemplate').html();
                const $usernameSelect = $row.find('.sel-username');

                $usernameSelect.html(optionsHtml);

                $usernameSelect.select2({
                    width: '100%',
                    dropdownParent: $('#approvalModal')
                });

                if (data && data.aprv_username) {
                    let selected = data.aprv_username;
                    if (typeof selected === 'string') {
                        selected = selected.split(',').map(s => s.trim()).filter(Boolean);
                    }
                    $usernameSelect.val(selected).trigger('change');
                }

            }

            // ADD line
            $('#addLineBtn').on('click', function() {
                addLineRow();
            });

            // Hapus line (minimal 1)
            $(document).on('click', '.removeLineBtn', function() {
                const total = $('#linesContainer .line-row').length;
                if (total <= 1) return;
                $(this).closest('.line-row').remove();
            });

            function loadDepartmentsByDoctype(doctype, selectedValue = null) {
                const url = "{{ route('approvalsgroupbiaya.departments') }}" + "?doctype=" + encodeURIComponent(doctype || '');
                const $dep = $('#aprv_departementid');

                // Clear select2 selection
                $dep.empty().append('<option value="">Loading...</option>').val('').trigger('change');

                $.get(url, function(items) {
                    $dep.empty().append('<option value="">choose </option>');

                    items.forEach(function(it) {
                        const v = String(it.value ?? '').trim();
                        if (!v) return;
                        $dep.append(`<option value="${v}">${it.text}</option>`);
                    });

                    if (selectedValue) {
                        $dep.val(String(selectedValue)).trigger('change');
                    } else {
                        $dep.val('').trigger('change');
                    }
                });
            }


            // Reload department saat doctype berubah
            $('#aprv_doctype').on('change', function() {
                const dt = $(this).val() || '';
                // reset pilihan department dulu
                loadDepartmentsByDoctype(dt, null);
            });

            function loadFilterDepartmentsByDoctype(doctype) {
                const url = "{{ route('approvalsgroupbiaya.departments') }}" + "?doctype=" + encodeURIComponent(doctype || '');
                const $fDept = $('#filterDept');

                // simpan value yang sedang dipilih (kalau masih ada)
                const prev = $fDept.val();

                // reset + loading
                $fDept.empty().append('<option value="">Loading...</option>').val('').trigger('change');

                $.get(url, function(items) {
                    $fDept.empty().append('<option value="">All Department</option>');

                    items.forEach(function(it) {
                        const v = String(it.value ?? '').trim();
                        if (!v) return;
                        $fDept.append(`<option value="${v}">${it.text}</option>`);
                    });

                    // restore kalau masih valid
                    if (prev && $fDept.find(`option[value="${prev}"]`).length) {
                        $fDept.val(prev).trigger('change');
                    } else {
                        $fDept.val('').trigger('change');
                    }
                });
            }

            $('#filterDoctype').on('change', function() {
                const dt = $(this).val() || '';
                loadFilterDepartmentsByDoctype(dt);

                // optional: reset filter department di DataTable saat doctype berubah
                // biar nggak nyangkut ke department lama yang tidak ada di list baru
                $('#filterDept').val('').trigger('change');
            });

            // ADD Approval
            $('#addApprovalBtn').click(function() {
                $('#approvalModalTitle').text("Add Approval");
                $('#approvalForm')[0].reset();
                $('#id').val('');
                $('#addLineBtn').removeClass('hidden');
                $('#linesContainer').empty();

                $('#approvalForm button[type="submit"]')
                    .data('submitting', false)
                    .prop('disabled', false)
                    .text('Save');

                $('#closeApprovalModal').prop('disabled', false);

                $('#aprv_cpnyid_select').val('').trigger('change');
                $('#aprv_doctype').val('').trigger('change');
                $('#aprv_groupbiaya').val('').trigger('change');

                lineIdxCounter = 0;
                addLineRow();
                $('#approvalModal').removeClass('hidden');
            });


            // EDIT Approval
            $(document).on('click', '.editApprovalBtn', function() {
                let id = $(this).data('id');

                $('#approvalModalTitle').text("Loading...");
                $('#approvalForm')[0].reset();
                $('#id').val(id);
                $('#linesContainer').empty();
                $('#addLineBtn').addClass('hidden');

                $('#approvalForm button[type="submit"]')
                    .data('submitting', false)
                    .prop('disabled', false)
                    .text('Save');

                $('#closeApprovalModal').prop('disabled', false);

                lineIdxCounter = 0;

                $('#approvalModal').removeClass('hidden');

                $.get(`/approvals-groupbiaya/${id}/edit`, function(data) {
                    $('#approvalModalTitle').text("Edit Approval");

                    $('#aprv_doctype').val(data.aprv_doctype).trigger('change');
                    loadDepartmentsByDoctype(data.aprv_doctype, data.aprv_departementid);

                    $('#aprv_cpnyid_select').val(data.aprv_cpnyid).trigger('change');
                    $('#aprv_groupbiaya').val(data.aprv_groupbiaya).trigger('change');

                    addLineRow({
                        aprv_leveling: data.aprv_leveling,
                        aprv_username: data.aprv_username,
                        aprv_typecondition: data.aprv_typecondition,
                    });
                });
            });

            // Toggle status
            $(document).on('change', '.toggleStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/approvals-groupbiaya/${id}/toggle-status`,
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

            // Submit form
            $('#approvalForm').submit(function(e) {
                e.preventDefault();

                const $submitBtn = $('#approvalForm button[type="submit"]');
                const $closeBtn = $('#closeApprovalModal');
                const $overlay = $('#saveOverlay');

                if ($submitBtn.data('submitting') === true) {
                    return;
                }

                const dt = $('#aprv_doctype').val();
                const cp = $('#aprv_cpnyid_select').val();
                const dep = $('#aprv_departementid').val();
                const groupBiaya = $('#aprv_groupbiaya').val();

                if (!dt || !cp || !dep || !groupBiaya) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning',
                        text: 'Doctype, Company, Department, dan Group Biaya wajib diisi.'
                    });
                    return;
                }

                let errorMsg = null;

                $('.level-input').each(function() {
                    const v = $(this).val().trim();
                    if (!isValidDecimal2(v)) {
                        errorMsg = 'Level harus angka dengan maksimal 2 angka di belakang koma.';
                        $(this).focus();
                        return false;
                    }
                });

                if (errorMsg) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Input tidak valid',
                        text: errorMsg
                    });
                    return;
                }

                let id = $('#id').val();
                let url = id ? `/approvals-groupbiaya/${id}` : "{{ route('approvalsgroupbiaya.store') }}";
                let method = 'POST';
                let formEl = document.getElementById('approvalForm');
                let formData = new FormData(formEl);

                if (id) {
                    formData.append('_method', 'PUT');
                }

                // lock UI
                $submitBtn.data('submitting', true).prop('disabled', true).text('Saving...');
                $closeBtn.prop('disabled', true);
                $overlay.removeClass('hidden').addClass('flex');

                $.ajax({
                    url: url,
                    type: method,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (!res || res.success === false) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: res?.message || 'Gagal menyimpan data approval'
                            });
                            return;
                        }

                        $('#approvalModal').addClass('hidden');

                        // reset form biar value lama tidak nyangkut
                        $('#approvalForm')[0].reset();
                        $('#id').val('');
                        $('#linesContainer').empty();

                        $('#aprv_doctype').val('').trigger('change');
                        $('#aprv_cpnyid_select').val('').trigger('change');
                        $('#aprv_departementid').val('').trigger('change');
                        $('#aprv_groupbiaya').val('').trigger('change');

                        // force reload DataTable
                        table.ajax.reload(function() {
                            table.draw(false);
                        }, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: res.message || 'Approval berhasil disimpan.',
                            timer: 1800,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);

                        let msg = 'Gagal menyimpan data approval';
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            msg = Object.values(xhr.responseJSON.errors)
                                .map(function(arr) {
                                    return arr.join(', ');
                                })
                                .join('\n');
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: msg
                        });
                    },
                    complete: function() {
                        $submitBtn.data('submitting', false).prop('disabled', false).text('Save');
                        $closeBtn.prop('disabled', false);
                        $overlay.removeClass('flex').addClass('hidden');
                    }
                });
            });

            $('#closeApprovalModal').click(function() {
                $('#approvalModal').addClass('hidden');
            });
        });

        function isValidDecimal2(val) {
            if (val === '') return true;
            return /^\d+(\.\d{1,2})?$/.test(val);
        }



        $(document).on('input', '.level-input', function() {
            let v = $(this).val();
            v = v.replace(/[^0-9.]/g, '');
            let parts = v.split('.');
            if (parts.length > 2) {
                v = parts[0] + '.' + parts.slice(1).join('');
                parts = v.split('.');
            }
            if (parts.length === 2 && parts[1].length > 2) {
                v = parts[0] + '.' + parts[1].slice(0, 2);
            }
            $(this).val(v);
        });

    </script>



</x-app-layout>
