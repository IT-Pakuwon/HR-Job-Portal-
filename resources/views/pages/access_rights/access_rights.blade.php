<x-app-layout>
    @php
        $currentPage = Route::currentRouteName() == 'access_rights' ? 'Access Rights' : '';
    @endphp

    <div class="max-w-9xl mx-auto w-full p-2">
        <div>
            {{-- Tab nav --}}
            <div class="flex gap-1 border-b border-gray-200 dark:border-gray-700">
                <button type="button" id="tabBtnList"
                    class="access-right-tab-btn rounded-t-lg border border-b-0 border-gray-200 bg-white px-5 py-2.5 text-sm font-semibold text-indigo-600 dark:border-gray-700 dark:bg-gray-800 dark:text-indigo-400">
                    📋 Access Rights List
                </button>
                <button type="button" id="tabBtnAssign"
                    class="access-right-tab-btn rounded-t-lg border border-b-0 border-gray-200 bg-gray-50 px-5 py-2.5 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:text-gray-200">
                    🔑 Manage by Role
                </button>
            </div>

            {{-- Tab: Access Rights List --}}
            <div id="tabPanelList"
                class="rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06]">
                    <h2 class="text-base font-semibold tracking-tight text-gray-800 dark:text-gray-100">📋 Access
                        Rights List</h2>
                    <button id="addAccessRightBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Access Right
                    </button>
                </div>

                <div class="flex flex-wrap items-end gap-3 px-5 pt-4">
                    <div class="min-w-[200px] flex-1">
                        <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                            Filter Role
                        </label>
                        <select id="filterRole"
                            class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                            <option value="">All Role</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->role_id }}">{{ $r->role_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-[200px] flex-1">
                        <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                            Filter Screen
                        </label>
                        <select id="filterScreen"
                            class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                            <option value="">All Screen</option>
                            @foreach ($screens as $s)
                                <option value="{{ $s->menu_id }}">{{ $s->menu_name }}</option>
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
                    <table id="accessRightsTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-10 px-4 py-3"></th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Role</th>
                                <th class="px-4 py-3 text-left font-medium">Screen ID</th>
                                <th class="px-4 py-3 text-left font-medium">App ID</th>
                                <th class="px-4 py-3 text-left font-medium">Access Name</th>
                                <th class="px-4 py-3 text-left font-medium">Allowed?</th>
                                <th class="px-4 py-3 text-left font-medium">Type</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- Tab: Manage by Role (matrix view) --}}
            <div id="tabPanelAssign"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h1 class="mb-3 text-base font-bold text-gray-800 dark:text-white">🔑 Manage by Role</h1>

                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[240px] flex-1">
                        <select id="matrixRole"
                            class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                            <option value="">-- Select a Role to manage its access rights --</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->role_id }}">{{ $r->role_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="matrixActions" class="hidden flex flex-wrap items-center gap-2">
                        <input id="matrixSearch" type="text" placeholder="Search screen..."
                            class="rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-700 dark:border-gray-700">
                        <button type="button" id="matrixSave"
                            class="rounded-lg bg-indigo-600 px-4 py-1 text-sm font-semibold text-white hover:bg-indigo-700">
                            Save Changes
                        </button>
                    </div>
                </div>

                <div id="matrixEmpty" class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    Pick a role above to see and edit all of its screen access rights in one place.
                    Screens without an Application ID assigned aren't shown here &mdash; manage those via
                    <span class="font-semibold">+ Add Access Right</span> in the list tab.
                </div>

                <div id="matrixTableWrap" class="mt-3 hidden overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b text-gray-600 dark:text-gray-300">
                                <th class="px-2 py-2">Screen</th>
                                @foreach ($accessNames as $an)
                                    <th class="px-2 py-2 text-center">{{ $an }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody id="matrixTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Modal --}}
        <div id="accessRightModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50">
            {{-- 🔥 Modal dilebarkan: max-w-2xl --}}
            <div class="relative w-full max-w-2xl rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="accessRightModalTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">
                    Add Access Right
                </h2>
                <form id="accessRightForm">
                    @csrf
                    <input type="hidden" id="id" name="id">

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="mb-3">
                            <label class="block text-gray-700 dark:text-white">Role</label>
                            <select id="role_id" name="role_id"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">-- Select Role --</option>
                                @foreach ($roles as $r)
                                    <option value="{{ $r->role_id }}">{{ $r->role_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="block text-gray-700 dark:text-white">Screen</label>
                            <select id="screen_id" name="screen_id"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">-- Select Screen --</option>
                                @foreach ($screens as $s)
                                    <option value="{{ $s->menu_id }}">{{ $s->menu_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="block text-gray-700 dark:text-white">Application ID</label>
                            <select id="application_id" name="application_id"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                                <option value="">-- Application --</option>
                                @foreach ($applications as $app)
                                    <option value="{{ $app->application_id }}">
                                        {{ $app->application_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="block text-gray-700 dark:text-white">Access Type (optional)</label>
                            <input type="text" id="access_type" name="access_type" value="NORMAL"
                                class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700"
                                placeholder="e.g. NORMAL, SPECIAL">
                        </div>

                        {{-- Checkbox VIEW / CREATE / EDIT / DELETE --}}
                        <div class="mb-3 md:col-span-2">
                            <label class="block text-gray-700 dark:text-white">Access Rights</label>
                            <div class="mt-1 flex justify-between gap-4">
                                <label class="inline-flex items-center space-x-1">
                                    <input type="checkbox" name="access_names[]" value="VIEW" id="chk_view"
                                        class="h-4 w-4">
                                    <span>VIEW</span>
                                </label>
                                <label class="inline-flex items-center space-x-1">
                                    <input type="checkbox" name="access_names[]" value="CREATE" id="chk_create"
                                        class="h-4 w-4">
                                    <span>CREATE</span>
                                </label>
                                <label class="inline-flex items-center space-x-1">
                                    <input type="checkbox" name="access_names[]" value="EDIT" id="chk_edit"
                                        class="h-4 w-4">
                                    <span>EDIT</span>
                                </label>
                                <label class="inline-flex items-center space-x-1">
                                    <input type="checkbox" name="access_names[]" value="DELETE" id="chk_delete"
                                        class="h-4 w-4">
                                    <span>DELETE</span>
                                </label>
                            </div>
                        </div>

                        {{-- 🔥 Other Access Names: input + tombol ADD + checkbox dinamis --}}
                        <div class="mb-3 md:col-span-2">
                            <label class="block text-gray-700 dark:text-white">
                                Other Access Names
                            </label>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <input type="text" id="new_access_name"
                                    class="flex-1 rounded-lg border px-3 py-2 dark:bg-gray-700"
                                    placeholder="Contoh: APPROVE, REJECT">
                                <button type="button" id="btnAddAccessName"
                                    class="rounded-lg bg-emerald-500 px-4 py-2 text-white">
                                    ADD
                                </button>
                            </div>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Ketik satu nama lalu klik ADD. Untuk beberapa nama, klik ADD berkali-kali.
                            </p>
                            <div id="customAccessContainer" class="mt-2 flex flex-wrap gap-3">
                                {{-- checkbox akses custom akan muncul di sini --}}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeAccessRightModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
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
            // ===== Tabs =====
            function activateTab(tab) {
                const isList = tab === 'list';
                $('#tabPanelList').toggleClass('hidden', !isList);
                $('#tabPanelAssign').toggleClass('hidden', isList);

                $('#tabBtnList')
                    .toggleClass('bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400', isList)
                    .toggleClass('bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400', !isList);
                $('#tabBtnAssign')
                    .toggleClass('bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400', !isList)
                    .toggleClass('bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400', isList);

                if (isList) {
                    table.columns.adjust().draw(false);
                }
            }

            $('#tabBtnList').on('click', function() {
                activateTab('list');
            });
            $('#tabBtnAssign').on('click', function() {
                activateTab('assign');
            });

            let table = $('#accessRightsTable').DataTable({
                ajax: {
                    url: "{{ route('access_rights.json') }}",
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
                        title: 'Access Rights',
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
                        title: 'Access Rights',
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
                                            <button class="editAccessRightBtn bg-blue-500 text-white px-2 py-1 rounded"
                                                data-id="${data}">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    `;
                        }
                    },
                    {
                        data: 'role_id'
                    },
                    {
                        data: 'screen_id'
                    },
                    {
                        data: 'application_id'
                    },
                    {
                        data: 'access_name'
                    },
                    {
                        data: 'access_right',
                        render: function(data) {
                            return data ?
                                '<span class="text-green-600 font-semibold">YES</span>' :
                                '<span class="text-red-600 font-semibold">NO</span>';
                        }
                    },
                    {
                        data: 'access_type'
                    },
                    {
                        data: 'status',
                        className: 'text-center',
                        render: function(data) {
                            return data === 'A' ?
                                '<span class="bg-green-300/30 text-green-600 font-semibold px-4 py-1 rounded">Active</span>' :
                                '<span class="bg-red-300/30 text-red-600 font-semibold px-4 py-1 rounded">Inactive</span>';
                        }
                    }
                ]
            });

            // ===== Filter ROLE =====
            $('#filterRole').on('change', function() {
                const val = $(this).val();

                table
                    .column(2) // role_id
                    .search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false)
                    .draw();
            });

            // ===== Filter SCREEN ID =====
            $('#filterScreen').on('change', function() {
                const val = $(this).val();

                table
                    .column(3) // screen_id
                    .search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false)
                    .draw();
            });

            // ===== Clear Filter =====
            $('#clearUserFilters').on('click', function() {
                $('#filterRole').val('');
                $('#filterScreen').val('');

                table.column(2).search('');
                table.column(3).search('');
                table.draw();
            });

            // ===== Manage by Role: matrix =====
            const accessColumns = @json($accessNames);
            const matrixScreens = @json($matrixScreens);

            function renderAccessMatrix(rights) {
                const rows = matrixScreens.map(s => {
                    const key = s.menu_id + '|' + s.application_id;
                    const checkedNames = new Set(rights[key] || []);

                    const cells = accessColumns.map(name => `
                        <td class="px-2 py-1 text-center">
                            <input type="checkbox" class="matrixAccessChk h-4 w-4"
                                   data-screen="${s.menu_id}" data-app="${s.application_id}"
                                   data-name="${name}" ${checkedNames.has(name) ? 'checked' : ''}>
                        </td>
                    `).join('');

                    return `
                        <tr class="matrix-row border-b dark:border-gray-600"
                            data-search="${(s.menu_name + ' ' + s.menu_id).toLowerCase()}">
                            <td class="whitespace-nowrap px-2 py-1">
                                ${s.menu_name} <span class="text-gray-400">(${s.menu_id})</span>
                            </td>
                            ${cells}
                        </tr>
                    `;
                }).join('');

                $('#matrixTableBody').html(rows);
                $('#matrixTableWrap').removeClass('hidden');
                $('#matrixEmpty').addClass('hidden');
                $('#matrixActions').removeClass('hidden');
            }

            $('#matrixRole').on('change', function() {
                const roleId = $(this).val();

                if (!roleId) {
                    $('#matrixTableWrap').addClass('hidden');
                    $('#matrixTableBody').empty();
                    $('#matrixActions').addClass('hidden');
                    $('#matrixEmpty').removeClass('hidden');
                    return;
                }

                showLoading();
                $.get(`/access-rights/by-role/${roleId}`, function(data) {
                    hideLoading();
                    renderAccessMatrix(data.rights || {});
                }).fail(function() {
                    hideLoading();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load access rights for this role'
                    });
                });
            });

            $('#matrixSearch').on('input', function() {
                const q = $(this).val().toLowerCase();
                $('.matrix-row').each(function() {
                    $(this).toggle($(this).data('search').includes(q));
                });
            });

            $('#matrixSave').on('click', function() {
                const roleId = $('#matrixRole').val();
                if (!roleId) return;

                const byScreen = {};
                $('.matrixAccessChk:checked').each(function() {
                    const $chk = $(this);
                    const key = $chk.data('screen') + '|' + $chk.data('app');
                    if (!byScreen[key]) {
                        byScreen[key] = {
                            screen_id: String($chk.data('screen')),
                            application_id: String($chk.data('app')),
                            access_names: []
                        };
                    }
                    byScreen[key].access_names.push(String($chk.data('name')));
                });

                showLoading();
                $.ajax({
                    url: "{{ route('access_rights.save_by_role') }}",
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        role_id: roleId,
                        rights: Object.values(byScreen)
                    },
                    success: function() {
                        hideLoading();
                        table.ajax.reload();
                        Swal.fire({
                            icon: 'success',
                            title: 'Saved',
                            text: 'Access rights updated for this role',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to save access rights'
                        });
                        console.error(xhr.responseText);
                    }
                });
            });

            function resetAccessModal() {
                $('#accessRightForm')[0].reset();
                $('#id').val('');
                $('#chk_view').prop('checked', false);
                $('#chk_create').prop('checked', false);
                $('#chk_edit').prop('checked', false);
                $('#chk_delete').prop('checked', false);
                $('#new_access_name').val('');
                $('#customAccessContainer').empty();
            }

            // helper: tambah checkbox custom secara dinamis
            function addCustomCheckbox(label, checked = true) {
                if (!label) return;
                let val = label.toString().trim();
                if (!val) return;
                let up = val.toUpperCase();

                // kalau sudah ada, tinggal ceklis
                let existing = $('#customAccessContainer input[type="checkbox"][value="' + up + '"]');
                if (existing.length > 0) {
                    existing.prop('checked', true);
                    return;
                }

                let html = `
                            <label class="inline-flex items-center space-x-1">
                                <input type="checkbox" name="access_names[]" value="${up}"
                                       class="h-4 w-4 custom-access">
                                <span>${up}</span>
                            </label>
                        `;
                $('#customAccessContainer').append(html);

                if (checked) {
                    $('#customAccessContainer input[type="checkbox"][value="' + up + '"]').prop('checked', true);
                }
            }

            // klik tombol ADD untuk Other Access Names
            $('#btnAddAccessName').on('click', function() {
                let val = $('#new_access_name').val();
                addCustomCheckbox(val, true);
                $('#new_access_name').val('');
                $('#new_access_name').focus();
            });

            // Enter di input Other Access Names juga jadi ADD
            $('#new_access_name').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    $('#btnAddAccessName').click();
                }
            });

            // Add
            $('#addAccessRightBtn').click(function() {
                $('#accessRightModalTitle').text("Add Access Right");
                resetAccessModal();
                $('#accessRightModal').removeClass('hidden');
            });

            // Edit
            $(document).on('click', '.editAccessRightBtn', function() {
                let id = $(this).data('id');

                $('#accessRightModalTitle').text("Loading...");
                resetAccessModal();
                $('#accessRightModal').removeClass('hidden');
                showLoading();

                $.get(`/access-rights/${id}/edit`, function(data) {
                    $('#accessRightModalTitle').text("Edit Access Right");
                    $('#id').val(data.id);
                    $('#role_id').val(data.role_id);
                    $('#screen_id').val(data.screen_id);
                    $('#application_id').val(data.application_id);
                    $('#access_type').val(data.access_type);

                    let names = data.access_names || [];
                    names.forEach(function(n) {
                        let up = (n || '').toUpperCase();
                        if (up === 'VIEW') {
                            $('#chk_view').prop('checked', true);
                        } else if (up === 'CREATE') {
                            $('#chk_create').prop('checked', true);
                        } else if (up === 'EDIT') {
                            $('#chk_edit').prop('checked', true);
                        } else if (up === 'DELETE') {
                            $('#chk_delete').prop('checked', true);
                        } else if (up) {
                            addCustomCheckbox(up, true);
                        }
                    });

                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#accessRightModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to load access right data'
                    });

                    console.error(xhr.responseText);
                });
            });

            // Toggle status
            $(document).on('change', '.toggleStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/access-rights/${id}/toggle-status`,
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

            // Submit (create/update)
            $('#accessRightForm').submit(function(e) {
                e.preventDefault();

                let id = $('#id').val();
                let url = id ? `/access-rights/${id}` : "{{ route('access_rights.store') }}";
                let method = 'POST';
                let formData = new FormData(document.getElementById('accessRightForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();
                $('#accessRightForm button[type="submit"]').prop('disabled', true);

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
                        $('#accessRightForm button[type="submit"]').prop('disabled', false);

                        $('#accessRightModal').addClass('hidden');
                        table.ajax.reload();

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Access right saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#accessRightForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menyimpan access right'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });
            $('#closeAccessRightModal').click(function() {
                resetAccessModal();
                $('#accessRightModal').addClass('hidden');
            });
        });
    </script>
</x-app-layout>
