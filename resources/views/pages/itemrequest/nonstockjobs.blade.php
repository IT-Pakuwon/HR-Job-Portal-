<x-app-layout>
    <x-popup-styles />
    <x-spp-form-styles />
    <x-spp-list-styles />
    <x-spp-list-scripts />
    @php
        $currentPage = Route::currentRouteName() == 'nonstockjobs' ? 'Nonstock Jobs' : '';
    @endphp


    <div class="max-w-9xl mx-auto w-full p-2">

        {{-- STATUS CARDS --}}
        @php
            $statusCards = [
                [['data-filter' => 'all'], 'All', '📦', 'all', number_format($nonstockJobs + $nonstockDone), false],
                [['data-filter' => 'jobs'], 'Nonstock Jobs', '🧾', 'blue', number_format($nonstockJobs), true],
                [['data-filter' => 'done'], 'Nonstock Done', '✅', 'green', number_format($nonstockDone), false],
                [['data-filter' => 'inv'], 'Inventory Nonstock', '📦', 'sky', number_format($inventoryNonstock), false],
            ];
        @endphp
        <x-status-filter-cards :custom="$statusCards" />

        {{-- TABLES --}}
        <div class="dt-pretty mt-2 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">

            {{-- JOBS WRAP --}}
            <div id="jobsWrap">
                <x-list-page-header title="Nonstock Jobs" title-id="jobsTitle" subtitle="Assign inventory IDs to item requests" />

                <div class="relative overflow-hidden">
                    <table id="nonstockJobsTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-10 px-4 py-3"></th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    IRID</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Date</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Company</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Department</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Description</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Inventory ID</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Created By</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Job Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Table rows will be populated here by JavaScript/DataTables --}}
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- INVENTORY WRAP --}}
            <div id="invWrap" class="hidden">
                <x-list-page-header title="Inventory List" subtitle="Nonstock inventory master">
                    <button id="addInventoryBtn" type="button"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Inventory
                    </button>
                </x-list-page-header>

                <div class="relative overflow-hidden">
                    <table id="inventoryTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-10 px-4 py-3"></th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Actions</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Inventory ID</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Inventory Description</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Sub Type</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Class</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Sub Class</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Stock Unit</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">
                                    Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Table rows will be populated here by JavaScript/DataTables --}}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- INVENTORY CRUD MODAL --}}
        <div id="inventoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
            <div class="relative max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
                <div class="-mx-6 -mt-6 mb-5 flex items-center gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg></span>
                    <div>
                        <h2 id="inventoryModalTitle" class="text-base font-bold text-gray-800 dark:text-white">Add Inventory</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Fill in the item classification, description and units.</p>
                    </div>
                </div>

                <form id="inventoryForm">
                    @csrf
                    <input type="hidden" id="inv_id" name="id">

                    <div class="sf-field grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">

                        {{-- 1) inventoryid readonly + abu --}}
                        <div id="inventoryIdWrapper" class="md:col-span-2">
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Inventory ID</label>
                            <input type="text" id="inventoryid" name="inventoryid"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 cursor-not-allowed !bg-gray-100 dark:!bg-gray-700"
                                readonly>
                        </div>


                        {{-- 2) item_type (select) --}}
                        <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item Type</label>
                            <select id="item_type" name="item_type_id"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required>
                                <option value="">Select Item Type </option>
                            </select>
                            <input type="hidden" id="item_type_hidden" name="item_type_id">
                        </div>

                        {{-- 3) item_sub_type (select) --}}
                        <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item Sub Type</label>
                            <select id="item_sub_type" name="item_sub_type_id"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required disabled>
                                <option value="">Select Sub Type </option>
                            </select>
                            <input type="hidden" id="item_sub_type_hidden" name="item_sub_type_id">
                        </div>

                        {{-- 4) item_class (select) --}}
                        <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item Class</label>
                            <select id="item_class" name="item_class_id"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required disabled>
                                <option value="">Select Class </option>
                            </select>
                            <input type="hidden" id="item_class_hidden" name="item_class_id">
                        </div>

                        {{-- 5) item_sub_class (select) --}}
                        <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item Sub Class</label>
                            <select id="item_sub_class" name="item_sub_class_id"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required disabled>
                                <option value="">Select Sub Class </option>
                            </select>
                            <input type="hidden" id="item_sub_class_hidden" name="item_sub_class_id">
                        </div>

                        {{-- Description (tetap ada, taruh full row biar enak) --}}
                        <div class="md:col-span-2">
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Description</label>
                            <input type="text" id="inventory_descr" name="inventory_descr"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" required>
                        </div>

                        {{-- 6) item_category (input) --}}
                        <div class="md:col-span-2">
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Item Category</label>
                            <select id="item_category" name="item_category"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" required>
                                <option value="">Select Option</option>
                                <option value="Communication">Communication</option>
                                <option value="Electrical">Electrical</option>
                                <option value="Furniture">Furniture</option>
                                <option value="Jasa">Jasa</option>
                                <option value="Komputer">Komputer</option>
                                <option value="Kontrak">Kontrak</option>
                                <option value="Non Stock">Non Stock</option>
                                <option value="Off Equipment">Off Equipment</option>
                                <option value="Vehicle">Vehicle</option>
                            </select>
                        </div>

                        {{-- 7) stock_unit --}}
                        {{-- <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Stock Unit</label>
                            <select id="stock_unit" name="stock_unit"
                                    class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required>
                                <option value="">Select </option>
                                @foreach ($baseuom as $r)
                                    <option value="{{ $r->uom_description }}">{{ $r->uom_description }}</option>
                                @endforeach
                            </select>

                        </div> --}}

                        {{-- 8) purchase_unit --}}
                        {{-- <div>
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Purchase Unit</label>
                            <select id="purchase_unit" name="purchase_unit"
                                    class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required>
                                <option value="">Select </option>
                                @foreach ($baseuom as $r)
                                    <option value="{{ $r->uom_description }}">{{ $r->uom_description }}</option>
                                @endforeach
                            </select>

                        </div> --}}
                        <div id="stockUnitWrap">
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Stock Unit</label>
                            <select id="stock_unit" name="stock_unit"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required>
                                <option value="">Select </option>
                                @foreach ($baseuom as $r)
                                    <option value="{{ $r->uom_description }}">{{ $r->uom_description }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" id="stock_unit_hidden" name="stock_unit_hidden">
                        </div>

                        <div id="purchaseUnitWrap">
                            <label class="block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Purchase Unit</label>
                            <select id="purchase_unit" name="purchase_unit"
                                class="select2 sf-select h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 disabled:cursor-not-allowed disabled:bg-gray-100" required>
                                <option value="">Select </option>
                                @foreach ($baseuom as $r)
                                    <option value="{{ $r->uom_description }}">{{ $r->uom_description }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" id="purchase_unit_hidden" name="purchase_unit_hidden">
                        </div>

                    </div>

                    <div class="-mx-6 -mb-6 mt-6 flex justify-end gap-3 border-t border-gray-100 bg-gray-50/60 px-6 py-4 dark:border-gray-700 dark:bg-white/[0.02]">
                        <button type="button" id="closeInventoryModal"
                            class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">Cancel</button>
                        {{-- <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button> --}}
                        <button type="submit" id="btnInvSave"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                            <svg id="btnInvSaveSpin" class="hidden h-4 w-4 animate-spin"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                </path>
                            </svg>
                            <span id="btnInvSaveText">Save</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>

        {{-- PICK INVENTORY MODAL (kaca pembesar) --}}
        <div id="pickInventoryModal" class="app-popup fixed inset-0 z-50 hidden items-center justify-center">
            <div class="app-dialog app-dialog-padded relative w-full max-w-4xl rounded-xl bg-white p-4 shadow-lg dark:bg-gray-800">
                <div class="app-head flex flex-row items-start justify-between gap-4 sm:flex-row sm:items-center">
                    <h2 class="text-base font-bold text-gray-800 dark:text-white">
                        Pilih Inventory (MsInventory)
                    </h2>
                    <button aria-label="Close" type="button" id="closePickInventoryModal"
                        class="app-close"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>

                <div class="app-body mb-3 text-sm text-gray-500 dark:text-gray-300">
                    IRID: <span id="pick_irid" class="font-semibold text-gray-700 dark:text-white">-</span>
                </div>

                <div class="app-body overflow-x-hidden">
                    <table id="pickInventoryTable" class="text-body w-full text-left text-sm rtl:text-right">
                        <thead
                            class="text-body border-default-medium bg-neutral-secondary-soft rounded-base border-default border-b text-sm">
                            <tr>
                                <th
                                    class="w-52 px-6 py-3 text-left text-sm font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                    Inventory ID</th>
                                <th
                                    class="px-6 py-3 text-left text-sm font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                    Inventory Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Table rows will be populated here by JavaScript/DataTables --}}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <script>
            window.setAddMode = function() {
                $('#inventoryIdWrapper').addClass('hidden');
                $('#inventoryid').val('');
            };

            window.setEditMode = function() {
                $('#inventoryIdWrapper').removeClass('hidden');
            };

            window.setEditMode = function(isEdit) {

                const map = [
                    // id select, realName request, wrapper selector (optional)
                    ['item_type', 'item_type_id', null],
                    ['item_sub_type', 'item_sub_type_id', null],
                    ['item_class', 'item_class_id', null],
                    ['item_sub_class', 'item_sub_class_id', null],

                    // ✅ tambah unit (realName = name yang backend expect)
                    ['stock_unit', 'stock_unit', '#stockUnitWrap'],
                    ['purchase_unit', 'purchase_unit', '#purchaseUnitWrap'],
                ];

                map.forEach(([id, realName, wrapSel]) => {
                    const $sel = $('#' + id);
                    const $hid = $('#' + id + '_hidden');

                    // wrapper: kalau ada, pakai itu. kalau tidak, fallback closest div
                    const $wrap = wrapSel ? $(wrapSel) : $sel.closest('div');

                    if (isEdit) {
                        // 1) simpan value ke hidden
                        $hid.val($sel.val() || '');

                        // 2) hidden input ambil name asli (biar ikut submit)
                        $hid.attr('name', realName);

                        // 3) select dilepas name + dimatikan required (biar tidak divalidasi)
                        $sel.removeAttr('name');
                        $sel.prop('required', false);

                        // 4) hide
                        $wrap.addClass('hidden');

                    } else {
                        // ADD mode: select aktif kembali
                        $sel.attr('name', realName);
                        $sel.prop('required', true);

                        // show
                        $wrap.removeClass('hidden');

                        // hidden input jangan ikut submit
                        $hid.attr('name', realName + '_hidden');
                        $hid.val('');
                    }
                });

                // ✅ rules edit: hanya inventory_descr boleh diedit
                $('#inventoryid').prop('readonly', true); // tetap readonly
                $('#inventory_descr').prop('readonly', false); // boleh edit
                $('#item_category').prop('disabled', false);
            };

            // ===== GLOBAL HELPERS =====
            window.resetSelect = function($el, placeholder) {
                $el.prop('disabled', true)
                    .empty()
                    .append(new Option(placeholder, '', true, true))
                    .trigger('change');
            };

            window.ddUrl = {
                itemTypes: "{{ route('nonstockjobs.nonstock-types') }}",
                subTypes: "{{ route('nonstockjobs.nonstock-sub-types') }}",
                classes: "{{ route('nonstockjobs.nonstock-classes') }}",
                subClasses: "{{ route('nonstockjobs.nonstock-sub-classes') }}"
            };

            // ===== PROMISE LOADERS =====
            window.loadItemTypesPromise = function() {
                console.log('[DDL] GET itemTypes', window.ddUrl.itemTypes);
                return $.get(window.ddUrl.itemTypes).then(function(res) {
                    const $type = $('#item_type');

                    $type.prop('disabled', false)
                        .empty()
                        .append(new Option('-- Select Item Type --', '', true, true));

                    (res.data || []).forEach(x => $type.append(new Option(x.text, x.id)));

                    // initSelect2InModalSafe(); // ✅ refresh select2 kalau belum
                    $type.trigger('change'); // ✅ cukup change

                    console.log('[DDL] itemTypes loaded count=', (res.data || []).length);
                    return res;
                });
            };

            window.loadSubTypesPromise = function(itemTypeId) {
                return $.get(window.ddUrl.subTypes, {
                    item_type_id: itemTypeId
                }).then(function(res) {
                    const $sub = $('#item_sub_type');
                    $sub.prop('disabled', false)
                        .empty()
                        .append(new Option('-- Select Sub Type --', '', true, true));

                    (res.data || []).forEach(x => $sub.append(new Option(x.text, x.id)));
                    $sub.trigger('change.select2');
                    return res;
                });
            };

            window.loadClassesPromise = function(subTypeId) {
                return $.get(window.ddUrl.classes, {
                    item_sub_type_id: subTypeId
                }).then(function(res) {
                    const $cls = $('#item_class');
                    $cls.prop('disabled', false)
                        .empty()
                        .append(new Option('-- Select Class --', '', true, true));

                    (res.data || []).forEach(x => $cls.append(new Option(x.text, x.id)));
                    $cls.trigger('change.select2');
                    return res;
                });
            };

            window.loadSubClassesPromise = function(classId) {
                return $.get(window.ddUrl.subClasses, {
                    item_class_id: classId
                }).then(function(res) {
                    const $subcls = $('#item_sub_class');
                    $subcls.prop('disabled', false)
                        .empty()
                        .append(new Option('-- Select Sub Class --', '', true, true));

                    (res.data || []).forEach(x => $subcls.append(new Option(x.text, x.id)));
                    $subcls.trigger('change.select2');
                    return res;
                });
            };

            // helper resolved promise
            window.resolvedPromise = function() {
                return $.Deferred().resolve().promise();
            };
        </script>

        <script>
            // === GLOBAL supaya bisa dipakai di handler manapun ===
            let jobsTable = null;
            let invTable = null;
            let pickInvTable = null;

            $(document).ready(function() {
                // ===== STATE =====
                let jobsFilter = 'jobs';

                const $jobsWrap = $('#jobsWrap');
                const $invWrap = $('#invWrap');
                const $jobsTitle = $('#jobsTitle');

                function setActive(el) {
                    document.querySelectorAll('.status-filter').forEach(b => b.classList.remove('active'));
                    el.classList.add('active');
                }

                // =========================
                // JOBS TABLE
                // =========================
                jobsTable = $('#nonstockJobsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    pageLength: 10,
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

                    dom: '<"dt-toolbar"l B f>rtip',
                    buttons: [{
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'List_NonStock',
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
                            title: 'List_NonStock',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: ':visible',
                                modifier: {
                                    page: 'current'
                                }
                            }
                        }
                    ],
                    // 🔥 END ADD
                    ajax: {
                        url: "{{ route('nonstockjobs.json') }}",
                        type: "GET",
                        data: function(d) {
                            d.source = 'jobs';
                            d.filter = jobsFilter || 'all';
                        }
                    },
                    order: [
                        [1, 'desc']
                    ],
                    columns: [{
                            data: null,
                            defaultContent: ''
                        }, {
                            data: 'irid',
                            render: function(data, type, row) {
                                return sppDocCell(row, data || '-', 'itemreq', null, true);
                            }
                        },
                        {
                            data: 'irdate'
                        },
                        {
                            data: 'cpny_id',
                            className: 'text-center'
                        },
                        {
                            data: 'department_id',
                            className: 'text-center whitespace-normal break-words'
                        },
                        {
                            data: 'inventory_descr_req',
                            defaultContent: '-'
                        },

                        // Inventory ID + Kaca pembesar / Rollback
                        {
                            data: 'inventoryid',
                            className: 'text-left',
                            orderable: false,
                            render: function(data, type, row) {
                                // kalau kosong -> tampilkan tombol pick
                                if (!data) {
                                    return `
                                        <div class="flex items-center gap-2">
                                            <span class="text-gray-400"></span>
                                            <button type="button"
                                                class="btnPickInventory inline-flex items-center justify-center rounded bg-indigo-600 px-2.5 py-1.5  text-sm  font-semibold text-white hover:bg-indigo-700"
                                                data-id="${row.id ?? ''}"
                                                data-trid="${row.trid ?? ''}"
                                                data-irid="${row.irid ?? ''}">
                                                🔍
                                            </button>
                                        </div>
                                    `;
                                }

                                // kalau ada -> tampilkan rollback
                                return `
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold">${data}</span>
                                        <button type="button"
                                            class="btnRollback inline-flex items-center justify-center rounded-full p-2 text-orange-600 hover:bg-orange-50 hover:text-orange-700"
                                            data-eid="${row.eid}"
                                            title="Rollback (hapus Inventory ID)">
                                            <span class="text-sm">↩️</span>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'created_by',
                            defaultContent: '-'
                        },
                        {
                            data: 'is_done',
                            orderable: false,
                            searchable: false,
                            className: 'text-center',
                            render: function(v) {
                                return v ?
                                    `<span class="inline-block w-28 rounded bg-green-300/30 px-3 py-1.5 text-sm font-semibold text-green-600">DONE</span>` :
                                    `<span class="inline-block w-28 rounded bg-blue-300/30 px-3 py-1.5 text-sm font-semibold text-blue-600">JOB</span>`;
                            }
                        },


                    ],
                });

                // =========================
                // INVENTORY TABLE (CRUD list)
                // =========================
                invTable = $('#inventoryTable').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    pageLength: 10,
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


                    dom: '<"dt-toolbar"l B f>rtip',
                    buttons: [{
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'List_Inventory',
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
                            title: 'List_Inventory',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: ':visible',
                                modifier: {
                                    page: 'current'
                                }
                            }
                        }
                    ],
                    // 🔥 END ADD
                    ajax: {
                        url: "{{ route('nonstockjobs.json') }}",
                        type: "GET",
                        data: function(d) {
                            d.source = 'inventory';
                        }
                    },
                    order: [
                        [1, 'asc']
                    ],
                    columns: [{
                            data: null,
                            defaultContent: ''
                        }, {
                            data: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'text-center',
                            render: function(data, type, row) {
                                const checked = (String(row.status || '').toUpperCase() === 'A') ?
                                    'checked' : '';
                                return `
                                    <div class="flex items-center justify-center gap-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleInvStatus" data-id="${row.id}" ${checked}>
                                            <span class="slider"></span>
                                        </label>
                                        <button type="button" class="editInventoryBtn rounded bg-blue-600 px-2 py-1 text-white hover:bg-blue-700" data-id="${row.id}">
                                            ✏️
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'inventoryid'
                        },
                        {
                            data: 'inventory_descr',
                            defaultContent: '-'
                        },
                        {
                            data: 'item_sub_type',
                            defaultContent: '-'
                        },
                        {
                            data: 'item_class',
                            defaultContent: '-'
                        },
                        {
                            data: 'item_sub_class',
                            defaultContent: '-'
                        },
                        {
                            data: 'stock_unit',
                            defaultContent: '-'
                        },
                        {
                            data: 'status',
                            className: 'text-center',
                            render: function(s) {
                                s = String(s || '').toUpperCase();
                                return s === 'A' ?
                                    '<span class="inline-block w-24 rounded bg-green-300/30 px-3 py-1.5 text-sm font-semibold text-green-600">Active</span>' :
                                    '<span class="inline-block w-24 rounded bg-red-300/30 px-3 py-1.5 text-sm font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ],
                });

                // =========================
                // PICK INVENTORY TABLE (modal kaca pembesar)
                // =========================
                pickInvTable = $('#pickInventoryTable').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    pageLength: 10,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],



                    dom: '<"dt-toolbar"l B f>rtip',
                    buttons: [{
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'NonStock_Inventory',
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
                            title: 'NonStockInventory',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: ':visible',
                                modifier: {
                                    page: 'current'
                                }
                            }
                        }
                    ],
                    // 🔥 END ADD
                    ajax: {
                        url: "{{ route('nonstockjobs.inventory-pick.json') }}",
                        type: "GET",
                    },
                    order: [
                        [0, 'asc']
                    ],
                    columns: [{
                            data: 'inventoryid'
                        },
                        {
                            data: 'inventory_descr',
                            defaultContent: '-'
                        },
                    ],
                });

                // default show jobs
                $invWrap.addClass('hidden');
                $jobsWrap.removeClass('hidden');

                // =========================
                // CARD CLICK
                // =========================
                $('.status-filter').on('click', function(e) {
                    e.preventDefault();

                    const f = $(this).data('filter') || 'all';
                    setActive(this);

                    if (f === 'inv') {
                        $jobsWrap.addClass('hidden');
                        $invWrap.removeClass('hidden');

                        invTable.search('').order([
                            [1, 'asc']
                        ]).page(0).draw(false);
                        invTable.ajax.reload(null, true);
                        return;
                    }

                    $invWrap.addClass('hidden');
                    $jobsWrap.removeClass('hidden');

                    jobsFilter = f;

                    const titleMap = {
                        all: 'Nonstock Jobs (All)',
                        jobs: 'Nonstock Jobs',
                        done: 'Nonstock Done'
                    };
                    $jobsTitle.text(titleMap[jobsFilter] ?? 'Nonstock Jobs');

                    jobsTable.search('').order([
                        [1, 'desc']
                    ]).page(0).draw(false);
                    jobsTable.ajax.reload(null, true);
                });

                // =========================
                // CRUD MODAL helpers
                // =========================

                window.openInvModal = function() {
                    $('#inventoryModal').removeClass('hidden').addClass('flex');
                };

                window.closeInvModal = function() {
                    $('#inventoryModal').addClass('hidden').removeClass('flex');
                };


                $('#addInventoryBtn').on('click', function() {
                    $('#inventoryModalTitle').text('Add Inventory');
                    $('#inventoryForm')[0].reset();
                    $('#inv_id').val('');

                    window.setAddMode(); // ✅ HIDE Inventory ID
                    window.openInvModal();

                    // window.loadItemTypesPromise().then(function(res){
                    //     const gi = (res.data || []).find(x => String(x.text).toUpperCase() === 'GI');
                    //     if (gi) $('#item_type').val(gi.id).trigger('change');
                    // });
                    window.loadItemTypesPromise().then(function(res) {
                        const ns = (res.data || []).find(
                            x => String(x.id).toUpperCase() === 'NS' ||
                            String(x.text).toUpperCase() === 'NS'
                        );

                        if (ns) {
                            $('#item_type').val(ns.id).trigger('change');
                        }
                    });

                });



                $('#closeInventoryModal').on('click', function() {
                    closeInvModal();
                });

                // Edit
                $(document).on('click', '.editInventoryBtn', function() {
                    const id = $(this).data('id');

                    $.get(`/invnonstock/${id}/edit`, function(i) {
                        $('#inventoryModalTitle').text('Edit Inventory');
                        $('#inventoryForm')[0].reset();

                        // mode edit: lock semua kecuali descr
                        window.setEditMode(true);

                        // isi field biasa
                        $('#inv_id').val(i.id);
                        $('#inventoryid').val(i.inventoryid);

                        // ✅ hanya ini yang editable
                        $('#inventory_descr').val(i.inventory_descr);
                        $('#item_category').val(i.item_category || '').trigger('change');

                        // tampilkan value dropdown sebagai “display only”
                        // karena disabled, kita harus pastikan option ada
                        function setSelectDisplay($el, valueTextOrId) {
                            if (!valueTextOrId) {
                                $el.empty().append(new Option('-', '', true, true));
                                return;
                            }
                            // buat option dummy supaya tampil
                            $el.empty().append(new Option(valueTextOrId, valueTextOrId, true, true));
                        }

                        setSelectDisplay($('#item_type'), i.item_type ?? '-');
                        setSelectDisplay($('#item_sub_type'), i.item_sub_type ?? '-');
                        setSelectDisplay($('#item_class'), i.item_class ?? '-');
                        setSelectDisplay($('#item_sub_class'), i.item_sub_class ?? '-');

                        // unit tampil
                        setSelectDisplay($('#stock_unit'), i.stock_unit ?? '-');
                        setSelectDisplay($('#purchase_unit'), i.purchase_unit ?? '-');


                        window.openInvModal();

                    }).fail(function(xhr) {
                        console.error(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Gagal load data inventory'
                        });
                    });
                });


                // Toggle status
                $(document).on('change', '.toggleInvStatus', function() {
                    const id = $(this).data('id');
                    const newStatus = $(this).is(':checked') ? 'A' : 'X';

                    $.ajax({
                        url: `/invnonstock/${id}/toggle-status`,
                        type: 'PUT',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        data: {
                            status: newStatus
                        },
                        success: function() {
                            invTable.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: 'Update Status Sukses',
                                timer: 1400,
                                showConfirmButton: false
                            });
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            alert('Gagal update status inventory');
                            invTable.ajax.reload(null, false);
                        }
                    });
                });

                function setInvSaving(isSaving) {
                    const $btn = $('#btnInvSave');
                    const $spin = $('#btnInvSaveSpin');
                    const $txt = $('#btnInvSaveText');

                    // disable button + form inputs
                    $btn.prop('disabled', isSaving);
                    $('#inventoryForm :input').prop('disabled', isSaving);

                    // tapi tombol cancel tetap boleh
                    $('#closeInventoryModal').prop('disabled', false);

                    // spinner + text
                    if (isSaving) {
                        $spin.removeClass('hidden');
                        $txt.text('Saving...');
                    } else {
                        $spin.addClass('hidden');
                        $txt.text('Save');
                        $('#inventoryForm :input').prop('disabled', false);
                    }
                }

                // Submit create/update
                let isInvSubmitting = false;

                $('#inventoryForm').on('submit', function(e) {
                    e.preventDefault();
                    if (isInvSubmitting) return; // ✅ anti double submit
                    isInvSubmitting = true;

                    const id = $('#inv_id').val();
                    const url = id ? `/invnonstock/${id}` : "{{ route('invnonstock.store') }}";

                    const formData = new FormData(document.getElementById('inventoryForm'));
                    if (id) formData.append('_method', 'PUT');

                    setInvSaving(true);

                    $.ajax({
                        url: url,
                        type: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(res) {
                            closeInvModal();
                            if (invTable) invTable.ajax.reload(null, false);

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: id ? 'Inventory berhasil diupdate.' :
                                    'Inventory berhasil dibuat.',
                                timer: 1400,
                                showConfirmButton: false
                            });
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);

                            // ambil pesan validasi kalau ada
                            let msg = 'Gagal menyimpan data inventory.';
                            if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: msg
                            });
                        },
                        complete: function() {
                            setInvSaving(false);
                            isInvSubmitting = false;
                        }
                    });
                });
                // $('#inventoryForm').on('submit', function(e) {
                //     e.preventDefault();

                //     const id = $('#inv_id').val();
                //     const url = id ? `/invnonstock/${id}` : "{{ route('invnonstock.store') }}";

                //     const formData = new FormData(document.getElementById('inventoryForm'));
                //     if (id) formData.append('_method', 'PUT');

                //     $.ajax({
                //         url: url,
                //         type: 'POST',
                //         headers: {
                //             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                //         },
                //         data: formData,
                //         processData: false,
                //         contentType: false,
                //         success: function() {
                //             closeInvModal();
                //             invTable.ajax.reload(null, false);

                //             Swal.fire({
                //                 icon: 'success',
                //                 title: 'Berhasil',
                //                 text: 'Data inventory berhasil disimpan',
                //                 timer: 1400,
                //                 showConfirmButton: false
                //             });
                //         },
                //         error: function(xhr) {
                //             console.error(xhr.responseText);
                //             Swal.fire({
                //                 icon: 'error',
                //                 title: 'Gagal',
                //                 text: 'Gagal menyimpan data inventory'
                //             });
                //         }

                //     });
                // });

                // =========================
                // PICK INVENTORY MODAL
                // =========================
                let pickedId = null; // prefer id
                let pickedTrid = null; // fallback if needed
                let pickedIrid = null;

                function openPickInvModal() {
                    $('#pickInventoryModal').removeClass('hidden').addClass('flex');
                    pickInvTable.ajax.reload(null, true);
                }

                function closePickInvModal() {
                    $('#pickInventoryModal').addClass('hidden').removeClass('flex');
                    pickedId = null;
                    pickedTrid = null;
                    pickedIrid = null;
                    $('#pick_irid').text('-');
                }

                $('#closePickInventoryModal').on('click', function() {
                    closePickInvModal();
                });

                // Click kaca pembesar
                $(document).on('click', '.btnPickInventory', function() {
                    pickedId = $(this).data('id') || null;
                    pickedTrid = $(this).data('trid') || null;
                    pickedIrid = $(this).data('irid') || null;

                    $('#pick_irid').text(pickedIrid || '-');
                    openPickInvModal();
                });

                // Klik row inventory untuk pilih
                $('#pickInventoryTable tbody').on('click', 'tr', function() {
                    const row = pickInvTable.row(this).data();
                    if (!row || !row.inventoryid) return;

                    // prefer id
                    if (!pickedId && !pickedTrid) {
                        alert('ID/TRID kosong, tidak bisa update.');
                        return;
                    }

                    $.ajax({
                        url: "{{ route('nonstockjobs.set-inventory') }}",
                        type: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        data: {
                            id: pickedId,
                            trid: pickedTrid,
                            inventoryid: row.inventoryid
                        },
                        success: function() {
                            closePickInvModal();
                            if (jobsTable) jobsTable.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Nonstock Jobs Sukses',
                                timer: 1200,
                                showConfirmButton: false
                            });
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            alert('Gagal update inventory ke item request');
                        }
                    });
                });


                $(document).on('click', '.btnRollback', function() {
                    const eid = $(this).data('eid');
                    if (!eid) return;

                    Swal.fire({
                        title: 'Rollback?',
                        text: 'Inventory ID akan dikosongkan dan item balik ke Nonstock Jobs.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, rollback',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        $.ajax({
                            url: `/nonstockjobs/${eid}/rollback`,
                            type: 'PUT',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            success: function() {
                                if (jobsTable) jobsTable.ajax.reload(null, false);

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Rollback sukses',
                                    timer: 1200,
                                    showConfirmButton: false
                                });
                            },
                            error: function(xhr) {
                                console.error(xhr.responseText);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: 'Gagal rollback inventory id'
                                });
                            }
                        });
                    });
                });


            });
        </script>

        <script>
            $(document).ready(function() {

                console.log('[INV] script loaded');

                function resetSelect($el, placeholder) {
                    console.log('[INV] resetSelect', $el.attr('id'));
                    $el.prop('disabled', true)
                        .empty()
                        .append(new Option(placeholder, '', true, true))
                        .trigger('change');
                }

                // ====== LOAD: Item Type ======
                function loadItemTypes(defaultValue = null, defaultText = null) {
                    const url = "{{ route('nonstockjobs.nonstock-types') }}";
                    console.log('[INV] loadItemTypes() -> GET', url, {
                        defaultValue,
                        defaultText
                    });

                    $('#item_type').prop('disabled', false);

                    $.ajax({
                        url: url,
                        method: 'GET',
                        dataType: 'json',
                        success: function(res) {
                            console.log('[INV] item-types success:', res);

                            const $type = $('#item_type');
                            $type.empty().append(new Option('-- Select Item Type --', '', true, true));

                            (res.data || []).forEach(x => $type.append(new Option(x.text, x.id)));

                            // ✅ set default setelah option tersedia
                            if (defaultValue) {
                                $type.val(defaultValue).trigger('change');
                                console.log('[INV] set item_type default by VALUE =>', defaultValue);
                                return;
                            }

                            if (defaultText) {
                                // cari option yang text-nya = defaultText (mis: "GI")
                                const match = (res.data || []).find(x => String(x.text).toUpperCase() ===
                                    String(defaultText).toUpperCase());
                                if (match) {
                                    $type.val(match.id).trigger('change');
                                    console.log('[INV] set item_type default by TEXT =>', defaultText,
                                        'id=', match.id);
                                } else {
                                    console.warn('[INV] defaultText not found:', defaultText);
                                    $type.trigger('change');
                                }
                                return;
                            }

                            // kalau tidak set default apapun
                            $type.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('[INV] item-types ERROR', xhr.status, xhr.responseText);
                        }
                    });
                }


                // ====== ONCHANGE Item Type -> load Sub Type ======
                $('#item_type').on('change', function() {
                    const typeId = $(this).val();
                    console.log('[INV] item_type change =>', typeId);

                    resetSelect($('#item_sub_type'), '-- Select Sub Type --');
                    resetSelect($('#item_class'), '-- Select Class --');
                    resetSelect($('#item_sub_class'), '-- Select Sub Class --');

                    if (!typeId) return;

                    const url = "{{ route('nonstockjobs.nonstock-sub-types') }}";
                    console.log('[INV] load sub-types -> GET', url, 'params=', {
                        item_type_id: typeId
                    });

                    $.ajax({
                        url: url,
                        method: 'GET',
                        data: {
                            item_type_id: typeId
                        },
                        dataType: 'json',
                        success: function(res) {
                            console.log('[INV] sub-types success:', res);
                            const $sub = $('#item_sub_type');
                            $sub.prop('disabled', false)
                                .empty()
                                .append(new Option('-- Select Sub Type --', '', true, true));

                            (res?.data || []).forEach(x => $sub.append(new Option(x.text, x.id)));
                            $sub.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('[INV] sub-types ERROR', xhr.status, xhr.responseText);
                        }
                    });
                });

                // ====== ONCHANGE Sub Type -> load Class ======
                $('#item_sub_type').on('change', function() {
                    const subTypeId = $(this).val();
                    console.log('[INV] item_sub_type change =>', subTypeId);

                    resetSelect($('#item_class'), '-- Select Class --');
                    resetSelect($('#item_sub_class'), '-- Select Sub Class --');

                    if (!subTypeId) return;

                    const url = "{{ route('nonstockjobs.nonstock-classes') }}";
                    console.log('[INV] load classes -> GET', url, 'params=', {
                        item_sub_type_id: subTypeId
                    });

                    $.ajax({
                        url: url,
                        method: 'GET',
                        data: {
                            item_sub_type_id: subTypeId
                        },
                        dataType: 'json',
                        success: function(res) {
                            console.log('[INV] classes success:', res);
                            const $cls = $('#item_class');
                            $cls.prop('disabled', false)
                                .empty()
                                .append(new Option('-- Select Class --', '', true, true));

                            (res?.data || []).forEach(x => $cls.append(new Option(x.text, x.id)));
                            $cls.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('[INV] classes ERROR', xhr.status, xhr.responseText);
                        }
                    });
                });

                // ====== ONCHANGE Class -> load Sub Class ======
                $('#item_class').on('change', function() {
                    const classId = $(this).val();
                    console.log('[INV] item_class change =>', classId);

                    resetSelect($('#item_sub_class'), '-- Select Sub Class --');

                    if (!classId) return;

                    const url = "{{ route('nonstockjobs.nonstock-sub-classes') }}";
                    console.log('[INV] load sub-classes -> GET', url, 'params=', {
                        item_class_id: classId
                    });

                    $.ajax({
                        url: url,
                        method: 'GET',
                        data: {
                            item_class_id: classId
                        },
                        dataType: 'json',
                        success: function(res) {
                            console.log('[INV] sub-classes success:', res);
                            const $subcls = $('#item_sub_class');
                            $subcls.prop('disabled', false)
                                .empty()
                                .append(new Option('-- Select Sub Class --', '', true, true));

                            (res?.data || []).forEach(x => $subcls.append(new Option(x.text, x
                                .id)));
                            $subcls.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('[INV] sub-classes ERROR', xhr.status, xhr.responseText);
                        }
                    });
                });

                // =========================
                // PASTIKAN loadItemTypes() DIPANGGIL SAAT MODAL DIBUKA
                // =========================

                // ADD button (punyamu sekarang belum manggil loadItemTypes)
                $('#addInventoryBtn').on('click', function() {
                    $('#inventoryModalTitle').text('Add Inventory');
                    $('#inventoryForm')[0].reset();
                    $('#inv_id').val('');

                    window.setEditMode(false);
                    openInvModal();

                    // window.loadItemTypesPromise().then(function(res){
                    //     const gi = (res.data || []).find(x => String(x.text).toUpperCase() === 'GI');
                    //     if (gi) $('#item_type').val(gi.id).trigger('change');
                    // });
                    window.loadItemTypesPromise().then(function(res) {
                        const ns = (res.data || []).find(
                            x => String(x.id).toUpperCase() === 'NS' ||
                            String(x.text).toUpperCase() === 'NS'
                        );

                        if (ns) {
                            $('#item_type').val(ns.id).trigger('change');
                        }
                    });

                });


                // EDIT: setelah data loaded, sebelum open modal / setelah open modal juga boleh
                $(document).on('click', '.editInventoryBtn', function() {
                    console.log('[INV] editInventoryBtn click -> will load item types too');
                    // ensureSelect2();
                    loadItemTypes();
                });

                // OPTIONAL: kalau kamu buka modal dengan class toggle manual, log juga
                function logModalState() {
                    console.log('[INV] inventoryModal hidden?', $('#inventoryModal').hasClass('hidden'));
                }
                $('#addInventoryBtn, .editInventoryBtn').on('click', logModalState);

                function resetSelect($el, placeholder) {
                    $el.prop('disabled', true)
                        .empty()
                        .append(new Option(placeholder, '', true, true))
                        .trigger('change');
                }

                function loadItemTypesPromise() {
                    return $.get("{{ route('nonstockjobs.nonstock-types') }}").then(res => {
                        const $type = $('#item_type');
                        $type.prop('disabled', false)
                            .empty()
                            .append(new Option('-- Select Item Type --', '', true, true));
                        (res.data || []).forEach(x => $type.append(new Option(x.text, x.id)));
                        $type.trigger('change.select2'); // refresh select2 view
                        return res;
                    });
                }

                function loadSubTypesPromise(itemTypeId) {
                    return $.get("{{ route('nonstockjobs.nonstock-sub-types') }}", {
                        item_type_id: itemTypeId
                    }).then(res => {
                        const $sub = $('#item_sub_type');
                        $sub.prop('disabled', false)
                            .empty()
                            .append(new Option('-- Select Sub Type --', '', true, true));
                        (res.data || []).forEach(x => $sub.append(new Option(x.text, x.id)));
                        $sub.trigger('change.select2');
                        return res;
                    });
                }

                function loadClassesPromise(subTypeId) {
                    return $.get("{{ route('nonstockjobs.nonstock-classes') }}", {
                        item_sub_type_id: subTypeId
                    }).then(res => {
                        const $cls = $('#item_class');
                        $cls.prop('disabled', false)
                            .empty()
                            .append(new Option('-- Select Class --', '', true, true));
                        (res.data || []).forEach(x => $cls.append(new Option(x.text, x.id)));
                        $cls.trigger('change.select2');
                        return res;
                    });
                }

                function loadSubClassesPromise(classId) {
                    return $.get("{{ route('nonstockjobs.nonstock-sub-classes') }}", {
                        item_class_id: classId
                    }).then(res => {
                        const $subcls = $('#item_sub_class');
                        $subcls.prop('disabled', false)
                            .empty()
                            .append(new Option('-- Select Sub Class --', '', true, true));
                        (res.data || []).forEach(x => $subcls.append(new Option(x.text, x.id)));
                        $subcls.trigger('change.select2');
                        return res;
                    });
                }

                // function setEditMode(isEdit) {
                //     // inventoryid sudah readonly dari awal
                //     // dropdown dibuat tidak bisa diubah saat edit
                //     $('#item_type').prop('disabled', isEdit);
                //     $('#item_sub_type').prop('disabled', isEdit);
                //     $('#item_class').prop('disabled', isEdit);
                //     $('#item_sub_class').prop('disabled', isEdit);

                //     // unit juga tidak bisa diubah saat edit
                //     $('#stock_unit').prop('disabled', isEdit);
                //     $('#purchase_unit').prop('disabled', isEdit);

                //     // yang boleh diubah hanya inventory_descr
                //     $('#inventory_descr').prop('readonly', !isEdit ? false : false); // tetap bisa edit
                //     // optional: kalau mau item_category juga tidak dipakai, skip
                // }


            });
        </script>

        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    </div>
</x-app-layout>
