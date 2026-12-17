<x-app-layout>
    @php
        $isAdminUser = (bool) auth()->user()?->isPrimaryAdmin();
        // which tabs the user's roles open (screen ids, see TenantSupportController::MASTER_TABS); the admin page (/tenancy/master) passes none = all
        $showTab = fn (string $tab) => ! isset($tabs) || in_array($tab, $tabs, true);
    @endphp

    @php $embedView = request()->boolean('embed') && (request('view_unit') || request('view_tenant')); @endphp
    @if ($embedView)
    {{-- opened from the Mall Map side panel: only the Unit / Tenant view dialog is shown, closing it closes the panel --}}
    <style>
        .ts-embed-view > nav { display: none !important; }
        .ts-embed-view > div.rounded-xl { visibility: hidden; height: 0; overflow: hidden; border: 0; }
        .ts-embed-view .fixed { visibility: visible; }
        .ts-embed-view .tsModalBackdrop { padding: 0.5rem; }
    </style>
    @endif
    <div class="max-w-9xl mx-auto w-full p-2 {{ $embedView ? 'ts-embed-view' : '' }}" x-data="{ activeTab: '{{ (request('view_unit') && ($unitAccess ?? false)) ? 'unit' : (request('view_tenant') && ($tenantRelation ?? false) && $showTab('tenant') ? 'tenant' : (isset($firstTab) ? $firstTab : (($warningOnly ?? false) ? 'warning' : (($tenantRelation ?? false) ? (($unitAccess ?? false) ? 'unit' : 'tenant') : 'location'))) ) }}' }">
        {{-- the tab strip scrolls on phones: keep the open tab in view --}}
        <nav x-effect="activeTab; $nextTick(() => { const b = $el.querySelector('.bg-blue-600'); if (b) $el.scrollLeft = b.offsetLeft - ($el.clientWidth - b.offsetWidth) / 2; })" class="relative mb-3 flex w-full gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                @unless ($tenantRelation ?? false)
                <button type="button" @click="activeTab = 'location'; $nextTick(() => tsAdjustTable('location'))"
                    :class="activeTab === 'location' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-map-marker-alt text-xs"></i> Location
                </button>
                <button type="button" @click="activeTab = 'floor'; $nextTick(() => tsAdjustTable('floor'))"
                    :class="activeTab === 'floor' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-layer-group text-xs"></i> Floor
                </button>
                @endunless
                @if ($unitAccess ?? false)
                <button type="button" @click="activeTab = 'unit'"
                    :class="activeTab === 'unit' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-door-open text-xs"></i> Master Unit
                </button>
                @endif
                @if ($checklistAccess ?? false)
                <button type="button" @click="activeTab = 'unit_checklist'"
                    :class="activeTab === 'unit_checklist' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-clipboard-check text-xs"></i> Unit Checklist
                </button>
                @endif
                @unless ($warningOnly ?? false)
                @if ($showTab('tenant'))
                <button type="button" @click="activeTab = 'tenant'; $nextTick(() => tsAdjustTable('tenant'))"
                    :class="activeTab === 'tenant' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-store text-xs"></i> Master Tenant
                </button>
                @endif
                @if ($showTab('user_tenant'))
                <button type="button" @click="activeTab = 'user_tenant'; $nextTick(() => tsAdjustTable('user_tenant'))"
                    :class="activeTab === 'user_tenant' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-user-tag text-xs"></i> User Tenant
                </button>
                @endif
                @if ($showTab('user_tenant_fo'))
                <button type="button" @click="activeTab = 'user_tenant_fo'; $nextTick(() => tsAdjustTable('user_tenant_fo'))"
                    :class="activeTab === 'user_tenant_fo' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-hard-hat text-xs"></i> User Tenant Fit Out
                </button>
                @endif
                @endunless
                @if ($tenantRelation ?? false)
                @if ($showTab('warning'))
                <button type="button" @click="activeTab = 'warning'; $nextTick(() => tsAdjustTable('warning'))"
                    :class="activeTab === 'warning' ?
                        'bg-blue-600 text-white shadow-sm' :
                        'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                    <i class="fas fa-exclamation-triangle text-xs"></i> Warning
                </button>
                @endif
                @endif
        </nav>

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">

            @if ($unitAccess ?? false)
                @include('pages.tenancy.partials.master-unit')
            @endif

            @if ($checklistAccess ?? false)
                @include('pages.tenancy.partials.master-unit-checklist')
            @endif

            @include('pages.tenancy.partials.master-panels')

            @if ($tenantRelation ?? false)
                @include('pages.tenancy.partials.master-warning')
            @endif

            @include('pages.tenancy.partials.master-user-panel', ['tab' => 'user_tenant', 'sfx' => '', 'title' => 'User Tenants', 'hint' => 'Logins that tenants use to create their requests', 'icon' => 'fa-user-tag', 'addLabel' => 'Add User Tenant'])
            @include('pages.tenancy.partials.master-user-panel', ['tab' => 'user_tenant_fo', 'sfx' => 'Fo', 'title' => 'User Tenant Fit Out', 'hint' => 'Logins of the tenant fit-out side (contractor / project manager)', 'icon' => 'fa-helmet-safety', 'addLabel' => 'Add User Fit Out'])
        </div>

        @include('pages.tenancy.partials.master-modals')
        @if ($tenantRelation ?? false)
            @include('pages.tenancy.partials.master-warning-modal')
        @endif

        <!-- USER TENANT MODAL (Add / View / Edit) -->
        <div id="userTenantModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[92vh] w-full max-w-3xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="userTenantModalTitle">Add User Tenant</h2>
                        <p id="userTenantModalSub"></p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="userTenantModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="userTenantForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off">
                    <input type="hidden" id="ut_id" name="id">
                    <input type="hidden" id="ut_usertype" name="usertype" value="TENANT">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto overflow-x-hidden p-5">

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Tenant Assignment</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">Tenant <span class="text-red-500">*</span></label>
                                    <select id="ut_tenantid" name="tenantid" class="ts-select2 w-full" required>
                                        <option value="">-- Select Tenant --</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-400">The user's site follows the selected tenant.</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Name <span class="text-red-500">*</span></label>
                                    <input type="text" id="ut_name" name="name" placeholder="Full name" class="w-full" required>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Company Name</label>
                                    <input type="text" id="ut_companyname" name="companyname" placeholder="e.g. PT Example Indonesia" class="w-full">
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Contact</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Email <span class="text-red-500">*</span></label>
                                    <input type="email" id="ut_email" name="email" placeholder="name@company.com" class="w-full" required>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Phone</label>
                                    <input type="text" id="ut_phone" name="phone" placeholder="e.g. 08123456789" class="w-full">
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Login</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Username <span class="text-red-500">*</span></label>
                                    <input type="text" id="ut_username" name="username" autocomplete="off" placeholder="Login username" class="w-full" required>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">
                                        Password <span id="ut_password_hint" class="text-xs font-normal text-gray-400"></span>
                                    </label>
                                    <div class="relative">
                                        <input type="password" id="ut_password" name="password" autocomplete="new-password" placeholder="Minimum 8 characters" class="w-full !pr-10">
                                        <button type="button" id="ut_password_toggle" tabindex="-1" class="absolute right-2 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-md text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10" title="Show / hide password"><i class="fas fa-eye text-sm"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="userTenantModal">Cancel</button>
                            <button type="submit" id="userTenantSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div id="loadingOverlay" class="hidden fixed inset-0 z-[9999] flex items-center justify-center bg-black/40">
            <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-lg dark:bg-gray-800">
                <svg class="h-6 w-6 animate-spin text-indigo-600" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Processing...</span>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showLoading() { $('#loadingOverlay').removeClass('hidden'); }
        function hideLoading() { $('#loadingOverlay').addClass('hidden'); }

        function toastError(text) {
            Swal.fire({ icon: 'error', title: 'Error', text: text || 'Something went wrong' });
        }

        function toastSuccess(text) {
            Swal.fire({ icon: 'success', title: 'Success', text: text, timer: 1500, showConfirmButton: false });
        }

        function statusBadge(data) {
            return window.listBadge(data === 'A' ? 'green' : 'red', data === 'A' ? 'Active' : 'Inactive');
        }

        window.tsTables = {};

        function tsAdjustTable(name) {
            if (window.tsTables[name]) {
                window.tsTables[name].columns.adjust().draw(false);
            }
        }

        // Auto-select the option when there's exactly one to choose from.
        function tsAutoSelect($select, selectedValue, values) {
            if (selectedValue) {
                $select.val(selectedValue);
            } else if (values.length === 1) {
                $select.val(values[0]).trigger('change');
            }
        }

        function tsOpenModal(id) {
            let $modal = $('#' + id);
            $modal.removeClass('hidden').addClass('flex');
            requestAnimationFrame(function() {
                requestAnimationFrame(function() {
                    $modal.removeClass('opacity-0').addClass('opacity-100');
                    $modal.find('.ts-modal-panel').removeClass('scale-95 opacity-0').addClass('scale-100 opacity-100');
                });
            });
        }

        function tsCloseModal(id) {
            let $modal = $('#' + id);
            $modal.removeClass('opacity-100').addClass('opacity-0');
            $modal.find('.ts-modal-panel').removeClass('scale-100 opacity-100').addClass('scale-95 opacity-0');
            setTimeout(function() {
                $modal.addClass('hidden').removeClass('flex');
            }, 200);
            // inside the Mall Map side panel: closing the tenant dialog closes the panel
            if (id === 'tenantViewModal' && window.parent !== window && /[?&]view_tenant=/.test(location.search)) window.parent.postMessage({ mallMapClose: true }, location.origin);
        }

        $(document).ready(function() {

            $(document).on('click', '.tsModalClose', function() {
                tsCloseModal($(this).data('modal'));
            });

            @include('pages.tenancy.partials.master-js')

            @if ($tenantRelation ?? false)
                @include('pages.tenancy.partials.master-warning-js')
            @endif

            /* =========================================================
             * USER TENANT
             * ========================================================= */
            function makeUserTenantTable(sel, type) {
            return $(sel).DataTable({
                ajax: "{{ route('tenancy.master.user-tenants.json') }}?usertype=" + type,
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleUserTenantStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'tenant.storename', defaultContent: '-' },
                    { data: 'name' },
                    { data: 'username' },
                    { data: 'email', render: d => d ?? '-' },
                    { data: 'phone', render: d => d ?? '-' },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewUserTenantBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editUserTenantBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            }
            let userTenantTable = makeUserTenantTable('#userTenantsTable', 'TENANT');
            let userTenantFoTable = makeUserTenantTable('#userTenantsFoTable', 'TENANTFO');
            window.tsTables.user_tenant = userTenantTable;
            window.tsTables.user_tenant_fo = userTenantFoTable;

            // Status filter for User Tenant
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                let pair = { userTenantsTable: ['#filterUserTenantStatus', userTenantTable], userTenantsFoTable: ['#filterUserTenantFoStatus', userTenantFoTable] }[settings.nTable.id];
                if (!pair) return true;
                let status = $(pair[0]).val();
                if (!status) return true;
                return (pair[1].row(dataIndex).data() || {}).status === status;
            });
            $('#filterUserTenantStatus').on('change', function() { userTenantTable.draw(); });
            $('#filterUserTenantFoStatus').on('change', function() { userTenantFoTable.draw(); });

            // Site filter (admins only): applies to both the Tenant and User Tenant tables
            if ($('.js-site-filter').length) {
                $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                    let opts = (res.data || []).map(s => `<option value="${$('<div>').text(s.siteid).html()}">${$('<div>').text(s.sitename).html()}</option>`).join('');
                    $('.js-site-filter').append(opts);
                });
                $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                    let map = { tenantsTable: ['#filterTenantSite', tenantTable], userTenantsTable: ['#filterUserTenantSite', userTenantTable], userTenantsFoTable: ['#filterUserTenantFoSite', userTenantFoTable] };
                    let m = map[settings.nTable.id];
                    if (!m) return true;
                    let site = $(m[0]).val();
                    if (!site) return true;
                    let row = m[1].row(dataIndex).data() || {};
                    return row.siteid === site;
                });
                $('.js-site-filter').on('change', function() { tenantTable.draw(); userTenantTable.draw(); userTenantFoTable.draw(); });
            }

            $('#ut_tenantid').select2({
                width: '100%',
                dropdownParent: $('#userTenantModal'),
                placeholder: '-- Select Tenant --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            function loadTenantOptions($select, selectedId) {
                return $.ajax({ url: "{{ route('tenancy.master.tenants.options') }}", cache: false, dataType: 'json' }).fail(function(xhr) {
                    $select.find('option:not(:first)').remove();
                    $select.append('<option disabled>Could not load tenants (' + xhr.status + ')</option>').trigger('change');
                }).done(function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(t) {
                        $select.append(`<option value="${t.tenantid}" data-site="${t.siteid || ''}">${t.storename}</option>`);
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(t => t.tenantid));
                    $select.trigger('change');
                });
            }

            $('#ut_password_toggle').on('click', function() {
                let $i = $('#ut_password'), show = $i.attr('type') === 'password';
                $i.attr('type', show ? 'text' : 'password');
                $(this).find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
            });

            // a new login starts with the mall prefix (e.g. gc-), the rest is typed
            $('#ut_tenantid').on('change', function() {
                let $u = $('#ut_username');
                if ($('#ut_id').val() || $u.prop('disabled')) return;
                let site = String($(this).find('option:selected').data('site') || '').trim().toLowerCase();
                let old = $u.data('prefix') || '', cur = $u.val();
                if (cur !== '' && cur !== old) return; // the user already typed their own
                let prefix = site ? site + '-' : '';
                $u.val(prefix).data('prefix', prefix);
            });

            function openUserTenantModal(mode, data, type) {
                let fo = (data ? data.usertype : type) === 'TENANTFO', noun = fo ? 'User Tenant Fit Out' : 'User Tenant';
                $('#ut_password').attr('type', 'password'); $('#ut_password_toggle i').removeClass('fa-eye-slash').addClass('fa-eye');
                let readOnly = mode === 'view';
                $('#userTenantForm')[0].reset();
                $('#ut_username').data('prefix', '');
                $('#ut_id').val('');
                $('#userTenantModalTitle').text((mode === 'add' ? 'Add ' : (mode === 'view' ? 'View ' : 'Edit ')) + noun);
                $('#ut_usertype').val(fo ? 'TENANTFO' : 'TENANT');
                $('#userTenantModalSub').html(fo ? 'Tenant fit-out login (contractor / project manager) &mdash; account type is always <span class="font-semibold">TENANTFO</span>' : 'Tenant login &mdash; account type is always <span class="font-semibold">TENANT</span>');
                $('#userTenantForm input, #userTenantForm select').prop('disabled', readOnly);
                $('#ut_tenantid').prop('disabled', readOnly).trigger('change');
                $('#userTenantSaveBtn').toggle(!readOnly);
                $('#ut_password').prop('required', mode === 'add');
                $('#ut_password_hint').text(mode === 'add' ? '' : '(leave blank to keep current password)');

                loadTenantOptions($('#ut_tenantid'), data ? data.tenantid : null);

                if (data) {
                    $('#ut_id').val(data.id);
                                    $('#ut_name').val(data.name);
                    $('#ut_companyname').val(data.companyname);
                    $('#ut_email').val(data.email);
                    $('#ut_phone').val(data.phone);
                    $('#ut_username').val(data.username);
                }

                tsOpenModal('userTenantModal');
            }

            $('#addUserTenantBtn').click(function() { openUserTenantModal('add', null, 'TENANT'); });
            $('#addUserTenantFoBtn').click(function() { openUserTenantModal('add', null, 'TENANTFO'); });

            $(document).on('click', '.viewUserTenantBtn, .editUserTenantBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewUserTenantBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/master/user-tenants/${id}/edit`, function(d) {
                    hideLoading();
                    openUserTenantModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data user tenant');
                    console.error(xhr.responseText);
                });
            });

            $('#userTenantForm').submit(function(e) {
                e.preventDefault();
                let id = $('#ut_id').val();
                let url = id ? `/tenancy/master/user-tenants/${id}` : "{{ route('tenancy.master.user-tenants.store') }}";
                let formData = new FormData(document.getElementById('userTenantForm'));
                if (id) formData.append('_method', 'PUT');

                showLoading();
                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        tsCloseModal('userTenantModal');
                        userTenantTable.ajax.reload(null, false); userTenantFoTable.ajax.reload(null, false);
                        toastSuccess('User Tenant saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan user tenant');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleUserTenantStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/master/user-tenants/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { userTenantTable.ajax.reload(null, false); userTenantFoTable.ajax.reload(null, false); }
                });
            });

        });
    </script>
</x-app-layout>
