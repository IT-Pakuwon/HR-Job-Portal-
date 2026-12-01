            /* =========================================================
             * LOCATION
             * ========================================================= */
            let locationTable = $('#locationsTable').DataTable({
                ajax: "{{ route('tenancy.master.locations.json') }}",
                processing: true,
                serverSide: false,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            return `
                                <div class="flex justify-center items-center space-x-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleLocationStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button type="button" class="viewLocationBtn ${window.listCls.view}" title="View" data-id="${data}"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="editLocationBtn ${window.tsEditCls}" title="Edit" data-id="${data}"><i class="fas fa-edit"></i></button>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'site.sitename',
                        render: (d, type, row) => d ? `${d} (${row.siteid})` : row.siteid
                    },
                    { data: 'locationname' },
                    { data: 'status', render: statusBadge },
                ]
            });
            window.tsTables.location = locationTable;

            $('#loc_siteid').select2({
                width: '100%',
                dropdownParent: $('#locationModal'),
                placeholder: '-- Select Site --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            function loadSiteOptions($select, selectedId) {
                return $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    res.data.forEach(function(site) {
                        $select.append(`<option value="${site.siteid}">${site.sitename} (${site.siteid})</option>`);
                    });
                    tsAutoSelect($select, selectedId, res.data.map(s => s.siteid));
                    $select.trigger('change');
                });
            }

            function openLocationModal(mode, data) {
                let readOnly = mode === 'view';
                $('#locationForm')[0].reset();
                $('#loc_id').val('');
                $('#locationModalTitle').text(mode === 'add' ? 'Add Location' : (mode === 'view' ? 'View Location' : 'Edit Location'));
                $('#locationForm input, #locationForm select').prop('disabled', readOnly);
                $('#loc_siteid').prop('disabled', readOnly).trigger('change');
                $('#locationSaveBtn').toggle(!readOnly);

                loadSiteOptions($('#loc_siteid'), data ? data.siteid : null);

                if (data) {
                    $('#loc_id').val(data.id);
                    $('#loc_locationname').val(data.locationname);
                }

                tsOpenModal('locationModal');
            }

            $('#addLocationBtn').click(function() {
                openLocationModal('add', null);
            });

            $(document).on('click', '.viewLocationBtn, .editLocationBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewLocationBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/master/locations/${id}/edit`, function(d) {
                    hideLoading();
                    openLocationModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data location');
                    console.error(xhr.responseText);
                });
            });

            $('#locationForm').submit(function(e) {
                e.preventDefault();
                let id = $('#loc_id').val();
                let url = id ? `/tenancy/master/locations/${id}` : "{{ route('tenancy.master.locations.store') }}";
                let formData = new FormData(document.getElementById('locationForm'));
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
                        tsCloseModal('locationModal');
                        locationTable.ajax.reload(null, false);
                        toastSuccess('Location saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan location');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleLocationStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/master/locations/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { locationTable.ajax.reload(null, false); }
                });
            });

            /* =========================================================
             * FLOOR
             * ========================================================= */
            let floorTable = $('#floorsTable').DataTable({
                ajax: "{{ route('tenancy.master.floors.json') }}",
                processing: true,
                serverSide: false,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            return `
                                <div class="flex justify-center items-center space-x-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleFloorStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button type="button" class="viewFloorBtn ${window.listCls.view}" title="View" data-id="${data}"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="editFloorBtn ${window.tsEditCls}" title="Edit" data-id="${data}"><i class="fas fa-edit"></i></button>
                                </div>
                            `;
                        }
                    },
                    { data: 'sitetype' },
                    { data: 'floor' },
                    { data: 'order', render: d => d ?? '-' },
                    { data: 'status', render: statusBadge },
                ]
            });
            window.tsTables.floor = floorTable;

            $('#flr_sitetype').select2({
                width: '100%',
                dropdownParent: $('#floorModal'),
                placeholder: '-- Select Site Type --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            function loadSiteTypeOptions($select, selectedValue) {
                return $.get("{{ route('tenancy.master.sites.site-types') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(type) {
                        $select.append(`<option value="${type}">${type}</option>`);
                    });
                    tsAutoSelect($select, selectedValue, res.data || []);
                    $select.trigger('change');
                });
            }

            function loadLocationOptions($select, selectedId) {
                return $.get("{{ route('tenancy.master.locations.options') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(loc) {
                        $select.append(`<option value="${loc.id}">${loc.locationname} (${loc.siteid})</option>`);
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(loc => loc.id));
                    $select.trigger('change');
                });
            }

            function openFloorModal(mode, data) {
                let readOnly = mode === 'view';
                $('#floorForm')[0].reset();
                $('#flr_id').val('');
                $('#floorModalTitle').text(mode === 'add' ? 'Add Floor' : (mode === 'view' ? 'View Floor' : 'Edit Floor'));
                $('#floorForm input, #floorForm select').prop('disabled', readOnly);
                $('#flr_sitetype').prop('disabled', readOnly).trigger('change');
                $('#floorSaveBtn').toggle(!readOnly);

                loadSiteTypeOptions($('#flr_sitetype'), data ? data.sitetype : null);

                if (data) {
                    $('#flr_id').val(data.id);
                    $('#flr_floor').val(data.floor);
                    $('#flr_order').val(data.order);
                }

                tsOpenModal('floorModal');
            }

            $('#addFloorBtn').click(function() {
                openFloorModal('add', null);
            });

            $(document).on('click', '.viewFloorBtn, .editFloorBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewFloorBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/master/floors/${id}/edit`, function(d) {
                    hideLoading();
                    openFloorModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data floor');
                    console.error(xhr.responseText);
                });
            });

            $('#floorForm').submit(function(e) {
                e.preventDefault();
                let id = $('#flr_id').val();
                let url = id ? `/tenancy/master/floors/${id}` : "{{ route('tenancy.master.floors.store') }}";
                let formData = new FormData(document.getElementById('floorForm'));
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
                        tsCloseModal('floorModal');
                        floorTable.ajax.reload(null, false);
                        toastSuccess('Floor saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan floor');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleFloorStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/master/floors/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { floorTable.ajax.reload(null, false); }
                });
            });

            /* =========================================================
             * TENANT
             * ========================================================= */
            // PIC phone as a "start WhatsApp chat" link. wa.me needs digits with
            // country code; local numbers (08.. / 8..) are treated as Indonesian.
            function waPhoneLink(phone) {
                if (!phone) return '-';
                let text = $('<div>').text(phone).html();
                let raw = String(phone).trim();
                // plain local numbers are grouped for reading: 0877-7833-9562
                let label = /^0\d+$/.test(raw) ? raw.match(/\d{1,4}/g).join('-') : text;
                let number = raw.replace(/\D/g, '');
                if (!raw.startsWith('+')) {
                    if (number.startsWith('00')) number = number.slice(2);
                    else if (number.startsWith('0')) number = '62' + number.slice(1);
                    else if (number.startsWith('8')) number = '62' + number;
                }
                // Not a usable single number: show it as plain text
                if (number.length < 9 || number.length > 15) return text;

                return `<a href="https://wa.me/${number}" target="_blank" rel="noopener noreferrer" title="Chat on WhatsApp"
                           class="group/wa inline-flex items-center gap-2 whitespace-nowrap rounded-full border border-emerald-200 bg-emerald-50 py-0.5 pl-0.5 pr-3 text-[0.8125rem] font-semibold tabular-nums text-emerald-800 transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-600 hover:bg-emerald-600 hover:text-white hover:shadow-md active:translate-y-0 active:scale-95 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-600 dark:hover:text-white">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-sm text-white transition-colors duration-200 group-hover/wa:bg-white group-hover/wa:text-emerald-600"><i class="fab fa-whatsapp"></i></span>
                            <span>${label}</span>
                        </a>`;
            }

            const tntInitials = name => String(name || '').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0)).join('').toUpperCase();
            const tntNoValue = '<span class="text-gray-300 dark:text-gray-600">&mdash;</span>';

            // PIC cell: initials badge and name, or a dashed placeholder when there is none
            function tntPicName(name) {
                if (!name) {
                    return `<span class="inline-flex items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-dashed border-gray-300 text-xs text-gray-300 dark:border-white/20 dark:text-gray-600"><i class="fas fa-user"></i></span>
                                <span class="text-xs text-gray-400">Not set</span>
                            </span>`;
                }
                return `<span class="inline-flex items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white shadow-sm">${tntText(tntInitials(name))}</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-100">${tntText(name)}</span>
                        </span>`;
            }

            // "Add Correspondent" row button, with how many the tenant already has
            const corBtnCls = 'relative inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border text-xs transition-all duration-200 hover:-translate-y-0.5 hover:text-white hover:shadow-md active:translate-y-0 active:scale-90 border-emerald-200 bg-emerald-50 text-emerald-700 hover:border-emerald-600 hover:bg-emerald-600 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-600 dark:hover:text-white';
            const corCountCls = 'absolute -right-1.5 -top-1.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-emerald-600 px-1 text-[0.625rem] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-900';

            const histBtnCls = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border text-xs transition-all duration-200 hover:-translate-y-0.5 hover:text-white hover:shadow-md active:translate-y-0 active:scale-90 border-slate-200 bg-slate-50 text-slate-600 hover:border-slate-600 hover:bg-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-slate-600 dark:hover:text-white';

            // Free-text values go into the cell as HTML, so escape them
            const tntText = d => d ? $('<div>').text(d).html() : '-';
            const tntBadge = colors => d => d ? window.listBadge(colors[d] || 'gray', tntText(d)) : '-';
            // "YYYY-MM-DD": shown as 30 Nov 2026, sorted and searched on what suits each
            const tntDate = (d, type) => {
                if (!d) return type === 'sort' || type === 'type' ? '' : '-';
                if (type === 'sort' || type === 'type') return d;
                return new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            };

            // The table is grouped by Type: these first, other types next, tenants without a type last
            const tntTypeOrder = ['Fit Out', 'Vacant', 'Occupied'];
            const tntTypeBadge = tntBadge({ 'Occupied': 'green', 'Fit Out': 'yellow', 'Vacant': 'orange' });
            const tntContractBadge = tntBadge({ 'Active': 'green', 'Expired': 'orange', 'Pending': 'red', 'Terminated': 'slate' });
            const tntStatusBadge = d => d === 'V' ? window.listBadge('orange', 'Vacant') : statusBadge(d);
            const tntTypeSortKey = type => {
                if (!type) return '2';
                let i = tntTypeOrder.indexOf(type);
                return i >= 0 ? `0${i}` : `1${type}`;
            };

            function tntGroupRows() {
                let api = this.api();
                let counts = {};
                api.rows({ search: 'applied' }).data().each(r => counts[r.unittype || ''] = (counts[r.unittype || ''] || 0) + 1);

                let previous = null;
                api.rows({ page: 'current' }).every(function() {
                    let type = this.data().unittype || '';
                    if (type === previous) return;
                    previous = type;
                    $(this.node()).before(`<tr class="tnt-group"><td colspan="${api.columns(':visible').count()}">
                            <div>${tntTypeBadge(type) === '-' ? window.listBadge('slate', 'No Type') : tntTypeBadge(type)}
                            <span>${counts[type].toLocaleString('en-US')} tenant${counts[type] > 1 ? 's' : ''}</span></div>
                        </td></tr>`);
                });
            }

            let tenantTable = $('#tenantsTable').DataTable({
                ajax: "{{ route('tenancy.master.tenants.json') }}",
                processing: true,
                serverSide: false,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                // only the table scrolls sideways; search and paging stay in place
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>r<"overflow-x-auto"t>ip',
                // always sorted by Type first, so each group stays together whatever column is sorted
                orderFixed: { pre: [[1, 'asc']] },
                drawCallback: tntGroupRows,
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            return `
                                <div class="flex justify-center items-center space-x-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleTenantStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button type="button" class="viewTenantBtn ${window.listCls.view}" title="View" data-id="${data}"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="editTenantBtn ${window.tsEditCls}" title="Edit" data-id="${data}"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="tenantCorrBtn ${corBtnCls}" title="Add Correspondent" data-id="${data}"><i class="fas fa-user-plus"></i>${row.correspondents_count ? `<span class="${corCountCls}">${row.correspondents_count}</span>` : ''}</button>
                                    <button type="button" class="tenantHistoryBtn ${histBtnCls}" title="History" data-id="${data}"><i class="fas fa-clock-rotate-left"></i></button>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'unittype',
                        orderable: false,
                        render: (d, type) => type === 'display' ? tntTypeBadge(d) : (type === 'filter' ? (d || '') : tntTypeSortKey(d))
                    },
                    // same order as the headers; "visible: false" ones are switched on in the Columns menu
                    { data: 'storename' },
                    { data: 'location.locationname', defaultContent: '-' },
                    { data: 'floor.floor', defaultContent: '-' },
                    { data: 'unit', render: d => d ?? '-' },
                    // some category names contain commas, so they are separated by "|"
                    { data: 'categories', render: d => tntText((d || []).map(c => c.name).join(' | ')) },
                    { data: 'typestatus', render: tntText },
                    { data: 'contractstatus', render: tntContractBadge },
                    { data: 'fitoutdate', render: tntDate, visible: false },
                    { data: 'targetopeningdate', render: tntDate, visible: false },
                    { data: 'openingdate', render: tntDate, visible: false },
                    { data: 'pulloutdate', render: tntDate, visible: false },
                    { data: 'closedate', render: tntDate, visible: false },
                    { data: 'periode', render: tntText, visible: false },
                    { data: 'unitsize', visible: false, render: (d, type) => d === null ? (type === 'sort' ? -1 : '-') : (type === 'display' ? Number(d).toLocaleString('en-US') : Number(d)) },
                    { data: 'brandtype', render: tntText, visible: false },
                    { data: 'brandorigin', render: tntText, visible: false },
                    { data: 'tenant_company.tenantcompanyname', defaultContent: '-', visible: false },
                    { data: 'perusahaan', render: tntText, visible: false },
                    { data: 'picname', render: (d, type) => type === 'display' ? tntPicName(d) : (d || '') },
                    { data: 'picphone', render: (d, type) => type === 'display' ? (d ? waPhoneLink(d) : tntNoValue) : (d || '') },
                    { data: 'status', render: tntStatusBadge },
                ]
            });
            window.tsTables.tenant = tenantTable;

            /* ---------- Columns menu: which columns this browser shows ---------- */
            const tntColumnStore = 'tenantTableColumns';
            // these are always shown
            const tntLockedColumns = ['id', 'storename', 'picname', 'picphone'];
            const tntChoices = tenantTable.columns().indexes().toArray()
                .map(index => ({ index, key: tenantTable.column(index).dataSrc(), standard: tenantTable.column(index).visible() }))
                .filter(c => !tntLockedColumns.includes(c.key));
            // Type is already named on each group row
            tntChoices.find(c => c.key === 'unittype').standard = false;

            // saved = {column: true|false}; a column not in it follows the standard
            function tntShowColumns(saved) {
                tntChoices.forEach(c => tenantTable.column(c.index).visible(saved[c.key] ?? c.standard, false));
                tenantTable.columns.adjust();
                // redraw only once the rows are there: drawing earlier replaces "Loading..." with "No data"
                if (tenantTable.ajax.json()) tenantTable.draw(false);
                $('#tntColumnList').html(tntChoices.map(c => `
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5">
                        <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600" value="${c.key}" ${tenantTable.column(c.index).visible() ? 'checked' : ''}>
                        <span>${$(tenantTable.column(c.index).header()).text().trim()}</span>
                    </label>`).join(''));
            }

            function tntSavedColumns() {
                try { return JSON.parse(localStorage.getItem(tntColumnStore)) || {}; } catch (e) { return {}; }
            }
            tntShowColumns(tntSavedColumns());

            $('#tntColumnList').on('change', 'input', function() {
                let saved = {};
                $('#tntColumnList input').each(function() { saved[this.value] = this.checked; });
                try { localStorage.setItem(tntColumnStore, JSON.stringify(saved)); } catch (e) {}
                tntShowColumns(saved);
            });
            $('#tntColumnReset').click(function() {
                try { localStorage.removeItem(tntColumnStore); } catch (e) {}
                tntShowColumns({});
            });

            function tntColumnMenu(open) {
                $('#tntColumnMenu').toggleClass('hidden', !open);
                $('#tntColumnBtn').attr('aria-expanded', open);
            }
            $('#tntColumnBtn').click(() => tntColumnMenu($('#tntColumnMenu').hasClass('hidden')));
            $(document).on('mousedown', e => { if (!$(e.target).closest('#tntColumnPicker').length) tntColumnMenu(false); });
            $('#tntColumnPicker').on('keydown', e => { if (e.key === 'Escape') tntColumnMenu(false); });

            // Floor + Status filters (client-side; floors are listed from the loaded rows)
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'tenantsTable') return true;
                let row = tenantTable.row(dataIndex).data() || {};
                let floor = $('#filterTenantFloor').val(), status = $('#filterTenantStatus').val();
                if (floor && (row.floor && row.floor.floor) !== floor) return false;
                if (status && row.status !== status) return false;
                return true;
            });
            tenantTable.on('xhr.dt', function(e, settings, json) {
                let cur = $('#filterTenantFloor').val();
                let floors = [...new Set(((json && json.data) || []).map(r => r.floor && r.floor.floor).filter(Boolean))]
                    .sort((a, b) => String(a).localeCompare(String(b), undefined, {numeric: true}));
                $('#filterTenantFloor').html('<option value="">All Floors</option>' + floors.map(f => `<option value="${$('<div>').text(f).html()}">${$('<div>').text(f).html()}</option>`).join('')).val(floors.includes(cur) ? cur : '');
            });
            $('#filterTenantFloor, #filterTenantStatus').on('change', function() { tenantTable.draw(); });

            const tenantSelects = '#tnt_location_id, #tnt_floor_id, #tnt_tenantcompanyid, #tnt_categoryids, #tnt_unittype, #tnt_typestatus, #tnt_brandtype, #tnt_brandorigin, #tnt_contractstatus';

            $(tenantSelects).each(function() {
                $(this).select2({
                    width: '100%',
                    dropdownParent: $('#tenantModal'),
                    placeholder: $(this).data('placeholder') || $(this).find('option:first').text(),
                    allowClear: true,
                    // a multi-select list stays open so several can be picked in a row
                    closeOnSelect: !this.multiple,
                    containerCssClass: 'ts-select2-container',
                    dropdownCssClass: 'ts-select2-dropdown',
                });
            });

            function loadFloorOptions($select, selectedId) {
                return $.get("{{ route('tenancy.master.floors.options') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(flr) {
                        $select.append(`<option value="${flr.id}">${flr.floor} (${flr.sitetype})</option>`);
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(flr => flr.id));
                    $select.trigger('change');
                });
            }

            function loadTenantCompanyOptions($select, selectedId) {
                return $.get("{{ route('tenancy.master.tenant-companies.options') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(c) {
                        $select.append(`<option value="${c.id}">${c.tenantcompanyname}</option>`);
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(c => c.id));
                    $select.trigger('change');
                });
            }

            // Brand Origin follows Brand Type: Local is fixed to Indonesia, International picks a country
            const tntCountries = @json(\App\Support\Countries::FOREIGN);

            function tntSyncBrandOrigin() {
                let type = $('#tnt_brandtype').val();
                let $origin = $('#tnt_brandorigin');
                let current = $origin.val();
                let choices = type === 'Local' ? ['Indonesia'] : (type === 'International' ? tntCountries : []);

                $origin.find('option:not(:first)').remove();
                $origin.append(choices.map(c => new Option(c, c)));
                $origin.val(type === 'Local' ? 'Indonesia' : (choices.includes(current) ? current : ''));
                $origin.prop('disabled', type !== 'International').trigger('change');
            }
            $('#tnt_brandtype').on('change', tntSyncBrandOrigin);

            // The Type Status choices and the date fields follow Type. A hidden date is disabled,
            // so it is not sent and the saved date stays as it is.
            const tntTypeStatuses = @json(\App\Models\Tenancy\TsTenant::TYPE_STATUSES);
            let tntSaved = { type: '', status: '' }; // of the tenant in the popup

            function tntSyncType() {
                let type = $('#tnt_unittype').val() || '';

                $('.tnt-typedate').each(function() {
                    let show = $(this).data('type') === type;
                    $(this).toggleClass('hidden', !show).find('input').prop('required', show).prop('disabled', !show);
                });

                let $status = $('#tnt_typestatus');
                let current = $status.val();
                let saved = tntSaved.type === type ? tntSaved.status : '';
                let choices = tntTypeStatuses[type] || [];
                // keep a saved status that is no longer listed
                if (saved && !choices.includes(saved)) choices = choices.concat(saved);
                $status.find('option:not(:first)').remove();
                $status.append(choices.map(c => new Option(c, c)));
                $status.val(choices.includes(current) ? current : saved);
                $status.prop('disabled', !choices.length).trigger('change');
            }
            $('#tnt_unittype').on('change', tntSyncType);

            // Close Date is asked for only when "Close ?" is ticked
            function tntSyncClose() {
                let closed = $('#tnt_isclosed').is(':checked');
                $('#tntCloseDate').toggleClass('hidden', !closed)
                    .find('input').prop('required', closed).prop('disabled', !closed);
            }
            $('#tnt_isclosed').on('change', tntSyncClose);

            // Type, Type Status and Category choices
            function loadTenantFormOptions(data) {
                let $category = $('#tnt_categoryids').empty().trigger('change');
                let $type = $('#tnt_unittype');
                $type.find('option:not(:first)').remove();
                tntSaved = { type: (data && data.unittype) || '', status: (data && data.typestatus) || '' };
                $('#tnt_typestatus').val('');
                $type.val('').trigger('change');
                // saving before the choices arrive would clear the tenant's Type, Type Status and categories
                $('#tenantSaveBtn').prop('disabled', true);
                return $.get("{{ route('tenancy.master.tenants.form-options') }}", function(res) {
                    // keep categories the tenant already has, even if they were deactivated since
                    let current = (data && data.categories) || [];
                    let all = res.categories.concat(current.filter(c => !res.categories.some(r => r.id === c.id)));
                    all.forEach(c => $category.append(new Option(c.name, c.id)));
                    $category.val(current.map(c => String(c.id))).trigger('change');

                    let type = (data && data.unittype) || '';
                    let types = res.unittypes.concat(type && !res.unittypes.includes(type) ? [type] : []);
                    types.forEach(t => $type.append(new Option(t, t)));
                    $type.val(type).trigger('change');

                    $('#tenantSaveBtn').prop('disabled', false);
                }).fail(function() {
                    toastError('Failed to load tenant types and categories');
                });
            }

            // Periode month picker: keeps "YYYY-MM" in the hidden input
            const $mp = $('#tntPeriodePicker');
            const mpMonths = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            const mpKey = (year, month) => `${year}-${String(month + 1).padStart(2, '0')}`;
            const mpNow = () => { let d = new Date(); return mpKey(d.getFullYear(), d.getMonth()); };
            let mpYear = new Date().getFullYear();

            function mpRender() {
                let selected = $('#tnt_periode').val(), now = mpNow();
                $mp.find('.mp-year strong').text(mpYear);
                $mp.find('.mp-grid').html(mpMonths.map((name, i) => {
                    let key = mpKey(mpYear, i);
                    return `<button type="button" data-value="${key}" class="${key === selected ? 'is-selected' : (key === now ? 'is-now' : '')}">${name.slice(0, 3)}</button>`;
                }).join(''));
            }

            function mpToggle(open) {
                $mp.toggleClass('is-open', open).find('.mp-pop').prop('hidden', !open);
                $mp.find('.mp-field').attr('aria-expanded', open);
            }

            function mpSet(value) {
                value = value || '';
                $('#tnt_periode').val(value);
                let [year, month] = value.split('-');
                $mp.find('.mp-text').text(value ? `${mpMonths[month - 1]} ${year}` : '-- Select Periode --').toggleClass('is-empty', !value);
                mpToggle(false);
            }

            $mp.on('click', '.mp-field', function() {
                let open = !$mp.hasClass('is-open');
                if (open) {
                    mpYear = Number(($('#tnt_periode').val() || mpNow()).slice(0, 4));
                    mpRender();
                }
                mpToggle(open);
                if (open) $mp.find('.mp-pop')[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
            $mp.on('click', '.mp-year button', function() { mpYear += Number($(this).data('step')); mpRender(); });
            $mp.on('click', '.mp-grid button', function() { mpSet($(this).data('value')); });
            $mp.on('click', '.mp-clear', () => mpSet(''));
            $mp.on('click', '.mp-now', () => mpSet(mpNow()));
            $mp.on('keydown', function(e) { if (e.key === 'Escape') { mpToggle(false); $mp.find('.mp-field').trigger('focus'); } });
            // close when pressing anywhere outside the picker
            $(document).on('mousedown', function(e) { if (!$(e.target).closest($mp).length) mpToggle(false); });

            // data = null: add a tenant, otherwise edit it (viewing has its own popup)
            function openTenantModal(data) {
                $('#tenantForm')[0].reset();
                $('#tnt_id').val('');
                $('#tenantModalTitle').text(data ? 'Edit Tenant' : 'Add Tenant');
                // unlock what the previous tenant left locked; the change events lock it again as needed
                $('#tenantForm input, #tenantForm select').prop('disabled', false);
                $(tenantSelects).trigger('change');

                loadLocationOptions($('#tnt_location_id'), data ? data.locationid : null);
                loadFloorOptions($('#tnt_floor_id'), data ? data.floorid : null);
                loadTenantCompanyOptions($('#tnt_tenantcompanyid'), data ? data.tenantcompanyid : null);
                loadTenantFormOptions(data);
                // a form reset leaves hidden inputs as they are, so always set it
                mpSet(data && data.periode);

                if (data) {
                    ['brandtype', 'contractstatus'].forEach(f => $('#tnt_' + f).val(data[f] || '').trigger('change'));
                    // after brandtype, which fills the origin choices
                    $('#tnt_brandorigin').val(data.brandorigin || '').trigger('change');
                    ['unitsize', 'perusahaan', 'fitoutdate', 'targetopeningdate', 'openingdate', 'pulloutdate', 'closedate'].forEach(f => $('#tnt_' + f).val(data[f]));
                    $('#tnt_id').val(data.id);
                    $('#tnt_storename').val(data.storename);
                    $('#tnt_unit').val(data.unit);
                    $('#tnt_picname').val(data.picname);
                    $('#tnt_picphone').val(data.picphone);
                }
                $('#tnt_isclosed').prop('checked', !!(data && data.closedate));
                tntSyncClose();

                tsOpenModal('tenantModal');
            }

            $('#addTenantBtn').click(function() {
                openTenantModal(null);
            });

            function editTenant(id) {
                showLoading();
                $.get(`/tenancy/master/tenants/${id}/edit`, function(d) {
                    hideLoading();
                    openTenantModal(d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data tenant');
                    console.error(xhr.responseText);
                });
            }

            $(document).on('click', '.editTenantBtn', function() {
                editTenant($(this).data('id'));
            });

            /* ---------- View one tenant: details, correspondents and history ---------- */
            let viewTenantId = null;

            // an empty value ("-") is shown as a faint dash
            const tvValue = html => html === '-' ? '<span class="font-normal text-gray-300 dark:text-gray-600">&mdash;</span>' : html;
            const tvCard = (title, icon, tone, body) => `
                <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                    <p class="mb-3 flex items-center gap-2.5 text-sm font-bold text-gray-800 dark:text-gray-100"><span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs ${tone}"><i class="fas ${icon}"></i></span>${title}</p>
                    ${body}
                </div>`;
            // field = [label, html, class]; the html is already escaped
            const tvField = box => ([label, value, extra = '']) => `
                <div class="min-w-0 ${box} ${extra}">
                    <dt class="text-xs text-gray-400">${label}</dt>
                    <dd class="mt-1 break-words text-sm font-semibold text-gray-800 dark:text-gray-100">${tvValue(value)}</dd>
                </div>`;
            const tvPlain = tvField('');
            const tvTile = tvField('rounded-xl border border-gray-100 bg-gray-50/70 px-3 py-2.5 dark:border-white/10 dark:bg-white/5');

            // the person in charge: initials, name and a WhatsApp link
            function tvContact(row) {
                let initials = tntInitials(row.picname);
                return `
                    <div class="itm-card flex flex-wrap items-center gap-3.5 border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-base font-bold text-white shadow-sm">${initials ? tntText(initials) : '<i class="fas fa-user"></i>'}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Person in Charge (PIC)</p>
                            <p class="mt-0.5 break-words text-base font-bold text-gray-800 dark:text-gray-100">${tvValue(tntText(row.picname))}</p>
                        </div>
                        ${row.picphone ? waPhoneLink(row.picphone) : '<span class="text-sm text-gray-400">No phone number</span>'}
                    </div>`;
            }

            function tvRender(row) {
                let location = row.location && row.location.locationname, floor = row.floor && row.floor.floor;
                $('#tvTitle').text(row.storename || '-');
                $('#tvSubtitle').text([location, floor, row.unit].filter(Boolean).join(' · '));
                $('#tvBadges').html(tntStatusBadge(row.status)
                    + (row.unittype ? tntTypeBadge(row.unittype) : '')
                    + (row.closedate ? window.listBadge('red', 'Closed') : ''));

                // a date is listed when it is filled in, or the current Type asks for it
                let dates = [
                    ['Fit Out Date', 'fitoutdate', 'Fit Out'],
                    ['Target Opening Date', 'targetopeningdate', 'Fit Out'],
                    ['Opening Date', 'openingdate', 'Occupied'],
                    ['Pullout Date', 'pulloutdate', 'Vacant'],
                    ['Close Date', 'closedate', null],
                ].filter(([, field, type]) => row[field] || (type && type === row.unittype))
                    .map(([label, field]) => [label, tntDate(row[field], 'display')]);

                let periode = row.periode ? `${mpMonths[row.periode.slice(5) - 1]} ${row.periode.slice(0, 4)}` : '';
                let categories = (row.categories || []).map(c => window.listBadge('blue', tntText(c.name))).join('');
                let size = row.unitsize === null ? '-' : `${Number(row.unitsize).toLocaleString('en-US')} m&sup2;`;

                let status = [
                    ['Type', tntTypeBadge(row.unittype)],
                    ['Type Status', tntText(row.typestatus)],
                    ['Contract', tntContractBadge(row.contractstatus)],
                    ['Periode', tntText(periode)],
                    ...dates,
                ];
                let place = [
                    ['Location', location ? tntText(`${location} (${row.siteid})`) : tntText(row.siteid), 'col-span-2 sm:col-span-1'],
                    ['Floor', tntText(floor)],
                    ['Unit', tntText(row.unit)],
                    ['Size', size],
                ];
                let store = [
                    ['Tenant Company', tntText(row.tenant_company && row.tenant_company.tenantcompanyname)],
                    ['Perusahaan', tntText(row.perusahaan)],
                    ['Brand Type', tntText(row.brandtype)],
                    ['Brand Origin', tntText(row.brandorigin)],
                    ['Category', categories ? `<span class="flex flex-wrap gap-1.5">${categories}</span>` : '-', 'col-span-full'],
                ];
                const grid = (fields, render, gap) => `<dl class="grid grid-cols-2 sm:grid-cols-4 ${gap}">${fields.map(render).join('')}</dl>`;

                $('#tvDetails').html(
                    tvCard('Status &amp; Contract', 'fa-file-signature', 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300', grid(status, tvTile, 'gap-2.5'))
                    + tvCard('Placement', 'fa-location-dot', 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300', grid(place, tvPlain, 'gap-x-4 gap-y-4'))
                    + tvCard('Store', 'fa-store', 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300', grid(store, tvPlain, 'gap-x-4 gap-y-4'))
                    + tvContact(row)
                ).scrollTop(0);
            }

            // fills one side list, unless another tenant was opened in the meantime
            function tvLoad(tenantId, path, $list, render, emptyText) {
                $list.html(historyMessage('Loading...', 'text-gray-400'));
                $.get(`/tenancy/master/tenants/${tenantId}/${path}`, function(res) {
                    if (tenantId !== viewTenantId) return;
                    let rows = res.data || [];
                    $list.html(rows.length ? rows.map(render).join('') : historyMessage(emptyText, 'text-gray-400')).scrollTop(0);
                }).fail(function(xhr) {
                    if (tenantId !== viewTenantId) return;
                    $list.html(historyMessage('Failed to load.', 'text-red-500'));
                    console.error(xhr.responseText);
                });
            }

            $(document).on('click', '.viewTenantBtn', function() {
                let row = tenantTable.row($(this).closest('tr')).data();
                viewTenantId = row.id;
                tvRender(row);
                tvLoad(row.id, 'correspondents', $('#tvCorrespondents'), r => corCard(r), 'No correspondents yet.');
                tvLoad(row.id, 'history', $('#tvHistory'), historyEntry, 'No history yet.');
                tsOpenModal('tenantViewModal');
            });

            $('#tvEditBtn').click(function() {
                tsCloseModal('tenantViewModal');
                editTenant(viewTenantId);
            });

            /* ---------- History of one tenant ---------- */
            let historyTenantId = null;
            // action = [label, icon, colors of the round marker]
            const historyActions = {
                CREATE: ['Tenant created', 'fa-plus', 'bg-green-50 text-green-600 ring-green-200 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/30'],
                UPDATE: ['Updated', 'fa-pen', 'bg-blue-50 text-blue-600 ring-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/30'],
                STATUS: ['Status changed', 'fa-power-off', 'bg-yellow-50 text-yellow-600 ring-yellow-200 dark:bg-yellow-500/10 dark:text-yellow-300 dark:ring-yellow-500/30'],
                BASELINE: ['Starting record', 'fa-flag', 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10'],
                EXTERNAL: ['Changed elsewhere', 'fa-right-left', 'bg-orange-50 text-orange-600 ring-orange-200 dark:bg-orange-500/10 dark:text-orange-300 dark:ring-orange-500/30'],
            };
            const historyValue = v => /^\d{4}-\d{2}-\d{2}$/.test(v || '') ? tntDate(v, 'display') : tntText(v);
            const historyMessage = (text, color) => `<p class="py-6 text-center text-sm ${color}">${text}</p>`;

            // changed fields: name, then old value -> new value
            const historyChanges = changes => `
                <ul class="mt-2.5 divide-y divide-gray-100 rounded-xl border border-gray-100 bg-white dark:divide-white/10 dark:border-white/10 dark:bg-white/5">${changes.map(c => `
                    <li class="px-3 py-2.5">
                        <p class="text-xs text-gray-400">${tntText(c.field)}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[0.8125rem]">
                            ${c.from ? `<span class="min-w-0 break-words rounded-md bg-gray-100 px-2 py-0.5 text-gray-500 line-through dark:bg-white/5 dark:text-gray-400">${historyValue(c.from)}</span>
                                        <i class="fas fa-arrow-right text-[0.625rem] text-gray-300 dark:text-gray-600"></i>` : ''}
                            ${c.to ? `<span class="min-w-0 break-words rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">${historyValue(c.to)}</span>`
                                   : '<span class="italic text-gray-400">Removed</span>'}
                        </div>
                    </li>`).join('')}
                </ul>`;

            // a first record: the essentials up front, every field on request
            function historySnapshot(fields) {
                let value = name => (fields.find(f => f.field === name) || {}).to;
                let status = value('Status'), type = value('Type');
                let badges = (status ? window.listBadge({ Active: 'green', Inactive: 'red', Vacant: 'orange' }[status] || 'slate', tntText(status)) : '')
                    + (type ? tntTypeBadge(type) : '');
                let place = [value('Location'), value('Floor'), value('Unit')].filter(Boolean).join(' · ');

                return `
                    ${badges ? `<div class="mt-2.5 flex flex-wrap items-center gap-2">${badges}</div>` : ''}
                    ${place ? `<p class="mt-2 flex items-start gap-1.5 text-[0.8125rem] text-gray-600 dark:text-gray-300"><i class="fas fa-location-dot mt-1 text-xs text-gray-300 dark:text-gray-600"></i><span class="min-w-0 break-words">${tntText(place)}</span></p>` : ''}
                    <details class="group mt-2.5">
                        <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400 [&::-webkit-details-marker]:hidden">
                            <i class="fas fa-chevron-right text-[0.625rem] transition-transform group-open:rotate-90"></i>All details (${fields.length})
                        </summary>
                        <dl class="mt-2 divide-y divide-gray-100 rounded-xl border border-gray-100 bg-white text-[0.8125rem] dark:divide-white/10 dark:border-white/10 dark:bg-white/5">${fields.map(f => `
                            <div class="flex items-start justify-between gap-3 px-3 py-2">
                                <dt class="shrink-0 text-gray-400">${tntText(f.field)}</dt>
                                <dd class="min-w-0 break-words text-right font-medium text-gray-800 dark:text-gray-100">${historyValue(f.to)}</dd>
                            </div>`).join('')}
                        </dl>
                    </details>`;
            }

            function historyEntry(entry) {
                let [label, icon, tone] = historyActions[entry.action] || [tntText(entry.action), 'fa-circle', historyActions.BASELINE[2]];
                let when = entry.at ? new Date(entry.at.replace(' ', 'T')) : null;
                let at = when ? `${when.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}, ${when.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })}` : '-';
                // a starting record carries the tenant's last save, not who started the history
                let by = entry.action === 'BASELINE' ? 'Last saved by' : 'By';
                let count = entry.first ? '' : `<span class="rounded-full bg-gray-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-gray-500 dark:bg-white/10 dark:text-gray-300">${entry.changes.length} change${entry.changes.length > 1 ? 's' : ''}</span>`;

                // a timeline: the line runs down through the entries, the last one ends it
                return `
                    <div class="relative flex gap-3 pb-5 last:pb-0 before:absolute before:bottom-0 before:left-4 before:top-8 before:w-px before:bg-gray-200 last:before:hidden dark:before:bg-white/10">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs ring-1 ring-inset ${tone}"><i class="fas ${icon}"></i></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">${label}</p>
                                ${count}
                            </div>
                            <p class="mt-0.5 text-xs text-gray-400">${by} <span class="font-medium text-gray-600 dark:text-gray-300">${tntText(entry.user)}</span> · ${at}</p>
                            ${entry.first ? historySnapshot(entry.changes) : historyChanges(entry.changes)}
                        </div>
                    </div>`;
            }

            $(document).on('click', '.tenantHistoryBtn', function() {
                let tenant = tenantTable.row($(this).closest('tr')).data();
                let tenantId = historyTenantId = $(this).data('id');
                $('#historyTenantName').text(tenant ? tenant.storename : '');
                $('#historyList').html(historyMessage('Loading...', 'text-gray-400'));
                tsOpenModal('historyModal');

                $.get(`/tenancy/master/tenants/${tenantId}/history`, function(res) {
                    if (tenantId !== historyTenantId) return;
                    let entries = res.data || [];
                    $('#historyList').html(entries.length ? entries.map(historyEntry).join('') : historyMessage('No history yet.', 'text-gray-400')).scrollTop(0);
                }).fail(function(xhr) {
                    if (tenantId !== historyTenantId) return;
                    $('#historyList').html(historyMessage('Failed to load history.', 'text-red-500'));
                    console.error(xhr.responseText);
                });
            });

            /* ---------- Correspondents of one tenant ---------- */
            let corTenantId = null, corRows = [];
            const corUrl = (id = '') => `/tenancy/master/tenants/${corTenantId}/correspondents${id ? '/' + id : ''}`;

            $('#cor_categoryid').select2({
                width: '100%',
                dropdownParent: $('#correspondentModal'),
                placeholder: '-- Select Type --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            // row = null: empty "Add" form, otherwise edit that correspondent
            function corFillForm(row) {
                $('#correspondentForm')[0].reset();
                $('#cor_id').val(row ? row.id : '');
                $('#correspondentFormTitle').text(row ? 'Edit Correspondent' : 'Add Correspondent');
                $('#correspondentNewBtn').toggleClass('hidden', !row);
                // a type that was deactivated since is still offered for the row that uses it
                $('#cor_categoryid option[data-extra]').remove();
                if (row && row.type && !$(`#cor_categoryid option[value="${row.categoryid}"]`).length) {
                    $('#cor_categoryid').append($(new Option(row.type.name, row.categoryid)).attr('data-extra', 1));
                }
                $('#cor_categoryid').val(row ? String(row.categoryid) : '').trigger('change');
                if (row) ['name', 'phone', 'email'].forEach(f => $('#cor_' + f).val(row[f] || ''));
            }

            function corRenderList() {
                if (!corRows.length) {
                    $('#correspondentList').html('<p class="py-2 text-center text-sm text-gray-400">No correspondents yet.</p>');
                    return;
                }
                $('#correspondentList').html(corRows.map(r => corCard(r, `
                    <button type="button" class="editCorrespondentBtn ${window.tsEditCls}" title="Edit" data-id="${r.id}"><i class="fas fa-edit"></i></button>
                    <button type="button" class="removeCorrespondentBtn ${window.listCls.cancel}" title="Remove" data-id="${r.id}"><i class="fas fa-trash"></i></button>`)).join(''));
            }

            // one correspondent; "buttons" is left out where the list is read only
            function corCard(r, buttons = '') {
                return `
                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="break-all text-sm font-semibold text-gray-800 dark:text-gray-100">${tntText(r.name || r.email)}</span>
                                ${window.listBadge('blue', tntText(r.type && r.type.name))}
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm text-gray-500 dark:text-gray-400">
                                ${r.phone ? waPhoneLink(r.phone) : ''}
                                ${r.name ? `<span class="inline-flex min-w-0 items-center gap-1.5 break-all"><i class="far fa-envelope"></i>${tntText(r.email)}</span>` : ''}
                            </div>
                        </div>
                        ${buttons}
                    </div>`;
            }

            // also (re)loads the type choices; the form stays locked until they arrive
            function corLoad() {
                let tenantId = corTenantId;
                $('#correspondentSaveBtn').prop('disabled', true);
                return $.get(corUrl(), function(res) {
                    if (tenantId !== corTenantId) return;
                    corRows = res.data || [];
                    $('#cor_categoryid').find('option:not(:first)').remove();
                    (res.types || []).forEach(t => $('#cor_categoryid').append(new Option(t.name, t.id)));
                    corRenderList();
                    corFillForm(null);
                    $('#correspondentSaveBtn').prop('disabled', false);
                }).fail(function(xhr) {
                    $('#correspondentList').html('<p class="py-2 text-center text-sm text-red-500">Failed to load correspondents.</p>');
                    toastError(xhr.responseJSON?.message || 'Failed to load correspondents');
                });
            }

            $(document).on('click', '.tenantCorrBtn', function() {
                let tenant = tenantTable.row($(this).closest('tr')).data();
                corTenantId = $(this).data('id');
                corRows = [];
                $('#correspondentTenantName').text(tenant ? tenant.storename : '');
                $('#correspondentList').html('<p class="py-2 text-center text-sm text-gray-400">Loading...</p>');
                $('#cor_categoryid').find('option:not(:first)').remove();
                corFillForm(null);
                tsOpenModal('correspondentModal');
                corLoad();
            });

            $('#correspondentNewBtn').click(() => corFillForm(null));

            $(document).on('click', '.editCorrespondentBtn', function() {
                let id = $(this).data('id');
                corFillForm(corRows.find(r => r.id === id));
                $('#correspondentFields')[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });

            $(document).on('click', '.removeCorrespondentBtn', function() {
                let id = $(this).data('id');
                let row = corRows.find(r => r.id === id);
                Swal.fire({
                    icon: 'warning',
                    title: 'Remove correspondent?',
                    text: row ? (row.name || row.email) : '',
                    showCancelButton: true,
                    confirmButtonText: 'Remove',
                    confirmButtonColor: '#dc2626',
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    showLoading();
                    $.ajax({
                        url: corUrl(id),
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function() {
                            hideLoading();
                            corLoad();
                            tenantTable.ajax.reload(null, false);
                            toastSuccess('Correspondent removed');
                        },
                        error: function(xhr) {
                            hideLoading();
                            toastError(xhr.responseJSON?.message || 'Failed to remove correspondent');
                        }
                    });
                });
            });

            $('#correspondentForm').submit(function(e) {
                e.preventDefault();
                let id = $('#cor_id').val();
                let formData = new FormData(this);
                if (id) formData.append('_method', 'PUT');

                showLoading();
                $.ajax({
                    url: corUrl(id),
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        corLoad();
                        tenantTable.ajax.reload(null, false);
                        toastSuccess('Correspondent saved');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Failed to save correspondent');
                    }
                });
            });

            $('#tenantForm').submit(function(e) {
                e.preventDefault();
                let id = $('#tnt_id').val();
                let url = id ? `/tenancy/master/tenants/${id}` : "{{ route('tenancy.master.tenants.store') }}";
                let formData = new FormData(document.getElementById('tenantForm'));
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
                        tsCloseModal('tenantModal');
                        tenantTable.ajax.reload(null, false);
                        toastSuccess('Tenant saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan tenant');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleTenantStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/master/tenants/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { tenantTable.ajax.reload(null, false); }
                });
            });

            @if (\App\Http\Controllers\Tenancy\TsTenantBlastController::canBlast())
                @include('pages.tenancy.partials.master-blast-js')
            @endif

