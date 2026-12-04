<style>
    /* Match Select2 with the other filter inputs */
    .select2-container .select2-selection--single {
        height: 38px !important;
        border-radius: 0.5rem !important;
        border: 1px solid #e5e7eb !important;
        padding: 4px 8px !important;
        display: flex;
        align-items: center;
    }

    .select2-selection__rendered {
        line-height: normal !important;
        font-size: 0.875rem;
        color: #374151;
    }

    .select2-selection__arrow {
        height: 100% !important;
    }
</style>
<div class="space-y-4">

    <!-- FILTER PANEL -->
    <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800/60">

        <div class="grid grid-cols-1 gap-4 md:grid-cols-10">

            <!-- Date From -->
            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Date From
                </label>
                <input type="date" id="date_from"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <!-- Date To -->
            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Date To
                </label>
                <input type="date" id="date_to"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <!-- CS Number -->
            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    CS Number
                </label>
                <input type="text" id="csid" placeholder="CS-xxxx"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <!-- PO / SPK -->
            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    PO / SPK
                </label>
                <input type="text" id="ponbr" placeholder="PO-xxxx"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    SPPBJKT No
                </label>
                <input type="text" id="sppbjktid" placeholder="PB-xxxx"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Inventory ID
                </label>
                <input type="text" id="inventoryid" placeholder="Item code"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
            </div>

            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Company
                </label>
                <select id="cs_company"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
                    <option value=""></option>
                    @foreach ($companies as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Department
                </label>
                <select id="cs_department"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">
                    <option value=""></option>
                    @foreach ($departments as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">
                    Status
                </label>

                <select id="status"
                    class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">

                    <option value="">All Status</option>
                    <option value="P">On Process</option>
                    <option value="C">Completed</option>
                    <option value="R">Rejected</option>
                    <option value="D">Revised</option>
                    <option value="X">Cancelled</option>

                </select>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="flex items-end gap-2 md:col-span-2">

                <button id="filterBtn" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white">
                    Apply
                </button>

                <button id="resetBtn"
                    class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                    Reset
                </button>

                <button id="exportBtn"
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20">
                    Export
                </button>

            </div>

        </div>

    </div>


    <!-- REPORT TABLE -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:bg-gray-800 dark:border-gray-700">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4 dark:border-gray-700">

            <div>
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                    Canvass Sheet Detail
                </h2>

                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Selected vendor items that generate PO / SPK
                </p>
            </div>

            <input type="search" id="cs_search" placeholder="Search CS, PO, item, purpose..."
                class="w-64 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:bg-gray-800 dark:border-gray-700">

        </div>

        <div class="overflow-x-auto p-5">

            <table id="reportTable" class="min-w-full text-sm text-gray-700 dark:text-gray-300">

                <thead class="bg-gray-50 text-[0.6875rem] uppercase tracking-wider text-gray-500 dark:bg-gray-900 dark:text-gray-400">

                    {{-- <tr>
                        <th></th>
                        <th class="px-3 py-3 text-left">Date</th>
                        <th class="px-3 py-3 text-left">CS No</th>
                        <th class="px-3 py-3 text-left">SPPB/J/K/T</th>
                        <th class="px-3 py-3 text-left">PO / SPK</th>
                        <th class="px-3 py-3 text-left">Department</th>
                        <th class="px-3 py-3 text-left">Requester</th>
                        <th class="px-3 py-3 text-left">Purchaser</th>
                        <th class="px-3 py-3 text-left">Purpose</th>
                        <th class="px-3 py-3 text-left">Item Description</th>
                        <th class="px-3 py-3 text-right">Qty</th>
                        <th class="px-3 py-3 text-left">UOM</th>
                        <th class="px-3 py-3 text-left">Budget Department</th>
                        <th class="px-3 py-3 text-right">Unit Price</th>
                        <th class="px-3 py-3 text-right">Total Price</th>
                        <th class="px-3 py-3 text-left">Vendor</th>

                    </tr> --}}

                    <tr>
                        <th></th>
                        <th class="px-3 py-3 text-left">Date</th>
                        <th class="px-3 py-3 text-left">CS No</th>
                        <th class="px-3 py-3 text-left">SPPB/J/K/T</th>
                        <th class="px-3 py-3 text-left">PO / SPK</th>
                        <th class="px-3 py-3 text-left">BAST No</th>
                        <th class="px-3 py-3 text-left">Department</th>
                        <th class="px-3 py-3 text-left">Requester</th>
                        <th class="px-3 py-3 text-left">Purchaser</th>
                        <th class="px-3 py-3 text-left">Purpose</th>

                        <th class="px-3 py-3 text-left">Inventory ID</th>
                        <th class="px-3 py-3 text-left">Item Description</th>
                        <th class="px-3 py-3 text-right">Qty</th>
                        <th class="px-3 py-3 text-left">UOM</th>

                        <th class="px-3 py-3 text-left">Budget Department</th>
                        <th class="px-3 py-3 text-left">Vendor</th>
                        <th class="px-3 py-3 text-right">Unit Price</th>
                        <th class="px-3 py-3 text-right">Total Price</th>
                        <th class="px-3 py-3 text-right">Status</th>
                    </tr>

                </thead>

            </table>

        </div>

    </div>

</div>


<script>
    $(function() {

        $('#cs_company').select2({
            width: '100%',
            placeholder: 'All Companies',
            allowClear: true
        });

        $('#cs_department').select2({
            width: '100%',
            placeholder: 'All Departments',
            allowClear: true
        });

        var table = $('#reportTable').DataTable({

            processing: true,
            serverSide: true,
            responsive: true,
            searching: false,

            dom: "<'flex items-center justify-between mb-3'<'text-sm'l>>" +
                "rt" +
                "<'flex items-center justify-between mt-3'<'text-sm'i><'text-sm'p>>",

            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "All"]
            ],

            pageLength: 10,

            ajax: {
                url: "{{ route('report.cs.json') }}",
                data: function(d) {

                    d.date_from = $('#date_from').val();
                    d.date_to = $('#date_to').val();
                    d.csid = $('#csid').val();
                    d.ponbr = $('#ponbr').val();
                    d.status = $('#status').val();

                    d.sppbjktid = $('#sppbjktid').val();
                    d.inventoryid = $('#inventoryid').val();
                    d.department = $('#cs_department').val();
                    d.company = $('#cs_company').val();
                    d.q = $('#cs_search').val();

                }
            },

            columns: [

                {
                    data: null,
                    className: 'dtr-control',
                    orderable: false,
                    searchable: false,
                    defaultContent: '',
                    render: function() { return ''; }
                },

                {
                    data: 'csdate',
                    render: function(data) {

                        if (!data) return '';

                        const date = new Date(data);

                        return date.toLocaleDateString('en-GB', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        if (!row.csid) return '';
                        if (!row.cs_hash) return row.csid;
                        return `<a href="/showcs/${row.cs_hash}" target="_blank" class="text-indigo-600 hover:underline dark:text-indigo-400">${row.csid}</a>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        if (!row.sppbjktid) return '';
                        if (!row.doc_hash || !row.doc_type) return row.sppbjktid;

                        const routes = {
                            SPPB: 'showsppbs',
                            SPPJ: 'showsppjs',
                            SPPK: 'showsppks',
                            SPPT: 'showsppts'
                        };

                        const path = routes[row.doc_type];
                        if (!path) return row.sppbjktid;

                        return `<a href="/${path}/${row.doc_hash}" target="_blank" class="text-indigo-600 hover:underline dark:text-indigo-400">${row.sppbjktid}</a>`;
                    }
                },
                {
                    data: 'ponbr',
                    render: function(data, type, row) {
                        if (type !== 'display') return data || '';
                        const label = $('<span>').text(data || '').html();
                        if (!data || !row.po_hash) return label;
                        return `<a href="/showpo/${encodeURIComponent(row.po_hash)}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline dark:text-indigo-400">${label}</a>`;
                    }
                },
                {
                    data: 'bast_number',
                    defaultContent: '-',
                    render: function(data, type, row) {
                        if (!Array.isArray(row.bast_links) || !row.bast_links.length) {
                            return type === 'display' ? $('<span>').text(data || '-').html() : data || '';
                        }
                        if (type !== 'display') {
                            return row.bast_links.map(document =>
                                `${document.number || ''} - ${document.status_label || 'Unknown'}`
                            ).join(', ');
                        }
                        return row.bast_links.map(function(document) {
                            const label = $('<span>').text(document.number || '').html();
                            const status = $('<span>').text(document.status_label || 'Unknown').html();
                            if (!document.hash) return `${label} - ${status}`;
                            return `<a href="/showbast/${encodeURIComponent(document.hash)}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline dark:text-indigo-400">${label}</a> - ${status}`;
                        }).join(', ');
                    }
                },

                {
                    data: 'department_name'
                },
                {
                    data: 'request_user'
                }, // requester
                {
                    data: 'purchase_user'
                },
                {
                    data: 'keperluan', className: 'text-base'
                },
                {
                    data: 'inventoryid'
                },
                {
                    data: 'inventory_descr'
                },
                {
                    data: 'qty',
                    className: 'text-right',
                    render: function(data) {
                        if (!data) return '0';
                        return parseFloat(data).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                },
                {
                    data: 'uom',
                    defaultContent: '-',
                    className: 'text-left'
                },
                // {
                //     data: 'qty',
                //     className: 'text-right'
                // },
                // {
                //     data: 'uom'
                // },

                {
                    data: null,
                    render: function(data, type, row) {

                        let dept = row.budget_department_name ?? '';
                        let coa = row.budget_account_id ?? '';

                        if (!dept && !coa) return '';

                        return dept + (coa ? ' - ' + coa : '');
                    }
                },
                // {
                //     data: 'unit_price',
                //     className: 'text-right'
                // },
                // {
                //     data: 'total_price',
                //     className: 'text-right'
                // },
                {
                    data: 'vendor_name'
                },
                {
                    data: 'unit_price',
                    className: 'text-left',
                    render: function(data) {
                        if (!data) return '-';
                        return parseFloat(data).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                },
                {
                    data: 'total_price',
                    className: 'text-left font-semibold',
                    render: function(data) {
                        if (!data) return '-';
                        return parseFloat(data).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                },
                {
                    data: 'status_label',
                    className: 'text-left',
                    render: function(data, type, row) {

                        let cls = 'bg-gray-100 text-gray-700';

                        switch (row.status) {
                            case 'P':
                                cls = 'bg-yellow-100 text-yellow-700';
                                break;

                            case 'C':
                                cls = 'bg-green-100 text-green-700';
                                break;

                            case 'R':
                                cls = 'bg-red-100 text-red-700';
                                break;

                            case 'D':
                                cls = 'bg-gray-200 text-gray-700';
                                break;

                            case 'S':
                                cls = 'bg-indigo-100 text-indigo-700';
                                break;

                            case 'A':
                                cls = 'bg-blue-100 text-blue-700';
                                break;

                            case 'X':
                                cls = 'bg-red-100 text-red-800';
                                break;
                        }

                        return `
            <span class="inline-flex rounded-full px-2.5 py-1 text-[0.6875rem] font-medium ${cls}">
                ${data ?? '-'}
            </span>
        `;
                    }
                }


            ],
            order: [
                [1, 'desc']
            ]

        });

        $('#filterBtn').click(function() {
            table.ajax.reload();
        });

        let searchTimer;
        $('#cs_search').on('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => table.ajax.reload(), 400);
        });

        $('#resetBtn').click(function() {

            $('#cs_search').val('');

            $('#date_from').val('');
            $('#date_to').val('');
            $('#csid').val('');
            $('#ponbr').val('');
            $('#sppbjktid').val('');
            $('#inventoryid').val('');
            $('#status').val('');
            $('#cs_department').val('').trigger('change');
            $('#cs_company').val('').trigger('change');


            table.ajax.reload();

        });
        $('#exportBtn').click(function() {
            const params = new URLSearchParams({ report: 'detail' });
            const filters = table.ajax.params() || {};
            ['date_from', 'date_to', 'csid', 'ponbr', 'sppbjktid', 'inventoryid', 'status', 'department', 'company', 'q']
                .forEach(key => params.set(key, filters[key] ?? ''));

            window.location.href = "{{ route('report.cs.export') }}?" + params.toString();

        });

    });
</script>
