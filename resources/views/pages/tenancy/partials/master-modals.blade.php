{{-- popup look: also loaded by the Organization page, which includes this partial --}}
<x-spp-form-styles />
<x-it-modal-skin />

<style>
        #locationModal { --itm-icon: "\f3c5"; }
        #floorModal { --itm-icon: "\f5fd"; }
        #tenantModal { --itm-icon: "\f54e"; }
        #userTenantModal { --itm-icon: "\f507"; }
        #warningModal { --itm-icon: "\f071"; }
        #warningModal .itm-head::before { background: #f59e0b; }
        #correspondentModal { --itm-icon: "\f2bb"; }
        #historyModal { --itm-icon: "\f1da"; }
        #tenantViewModal { --itm-icon: "\f54e"; }
        /* a locked dropdown has nothing to clear */
        #tenantModal .select2-container--disabled .select2-selection__clear { display: none; }
        /* the open dropdown list is added straight into the popup; it must not stretch to the popup's width */
        .itm.sf-field > .select2-container--open { width: auto !important; }
        /* Category is multi-select: tick the chosen ones in the list */
        #select2-tnt_categoryids-results .select2-results__option[aria-selected=true]::after { content: "\f00c"; float: right; margin-left: .75rem; font-family: "Font Awesome 6 Free"; font-weight: 900; font-size: .75rem; }

        /* Tenant table: one line per row (it scrolls sideways) and a header row for each Type */
        #tenantsTable th, #tenantsTable td { white-space: nowrap !important; }
        #tenantsTable tbody tr.tnt-group td { padding: .5rem 1rem !important; background: #f8fafc !important; border-top: 1px solid #eef2f6; border-bottom: 1px solid #eef2f6; }
        /* the group name stays in view while the table is scrolled sideways */
        #tenantsTable tr.tnt-group div { position: sticky; left: 1rem; display: inline-flex; align-items: center; gap: .625rem; }
        #tenantsTable tr.tnt-group div > span:last-child { font-size: .75rem; color: #6b7280; }
        .dark #tenantsTable tbody tr.tnt-group td { background: #111c31 !important; border-color: rgba(255,255,255,.06); }

        /* phone (card view): the Type row is a plain heading between the cards, not a card of its own */
        @media (max-width: 640px) {
            #tenantsTable > tbody > tr.tnt-group { display: block; margin: 4px 0 8px; padding: 0; background: transparent !important; border: 0 !important; box-shadow: none; }
            #tenantsTable > tbody > tr.tnt-group > td { display: block; padding: 0 4px !important; background: transparent !important; border: 0 !important; }
            #tenantsTable tr.tnt-group div { position: static; }
        }

        #tnt_lease_months[readonly] { background: #f3f4f6; color: #6b7280; cursor: default; }
        /* date picker popup: above the modal, softer than the default */
        .flatpickr-calendar { z-index: 10050; border: 1px solid #e5e7eb; border-radius: 0.75rem; box-shadow: 0 12px 32px -8px rgb(15 23 42 / 0.18); padding: 0.25rem; font-family: inherit; }
        .flatpickr-calendar:before, .flatpickr-calendar:after { display: none; }
        .flatpickr-months .flatpickr-month { height: 2.5rem; }
        .flatpickr-current-month { font-size: 0.9375rem; font-weight: 600; padding-top: 0.5rem; }
        .flatpickr-current-month .cur-month, .flatpickr-current-month input.cur-year { font-weight: 600; }
        .flatpickr-weekday { font-size: 0.6875rem; font-weight: 600; color: #9ca3af; text-transform: uppercase; }
        .flatpickr-day { border-radius: 0.5rem; max-width: 2.25rem; height: 2.25rem; line-height: 2.25rem; border-color: transparent; }
        .flatpickr-day:hover { background: #f3f4f6; border-color: transparent; }
        .flatpickr-day.today { border-color: var(--color-blue-600, #2563eb); }
        .flatpickr-day.selected, .flatpickr-day.selected:hover { background: var(--color-blue-600, #2563eb); border-color: var(--color-blue-600, #2563eb); color: #fff; }
        /* Periode: month picker (same field and dropdown look as the selects) */
        .mp { position: relative; }
        .mp-field { display: flex; width: 100%; height: 2.5rem; align-items: center; gap: .625rem; padding: 0 .75rem; border: 1px solid #d1d5db; border-radius: .5rem; background: #fff; font-size: .875rem; color: #1f2937; text-align: left; box-shadow: 0 1px 2px rgba(0,0,0,.05); transition: border-color .15s, box-shadow .15s; }
        .mp-field > i { color: #9ca3af; }
        .mp-field:hover:not(:disabled) { border-color: var(--color-sky-300, #93c5fd); }
        .mp-field:focus-visible, .mp.is-open .mp-field { outline: none; border-color: var(--color-sky-600, #3b82f6); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #3b82f6) 14%, transparent); }
        .mp-field:disabled { background: #f3f4f6; color: #9ca3af; cursor: not-allowed; }
        .mp-text { flex: 1; }
        .mp-text.is-empty { color: #9ca3af; }
        .mp-chev { font-size: .7rem; transition: transform .2s ease; }
        .mp.is-open .mp-chev { transform: rotate(180deg); }
        .mp-pop { position: absolute; z-index: 20; left: 0; top: calc(100% + 4px); width: 100%; max-width: 19rem; padding: .75rem; border: 1px solid #e5e7eb; border-radius: .75rem; background: #fff; box-shadow: 0 10px 25px rgba(0,0,0,.12); }
        .mp-year { display: flex; align-items: center; justify-content: space-between; margin-bottom: .5rem; font-size: .875rem; color: #1f2937; }
        .mp-year button { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: .5rem; color: #6b7280; font-size: .75rem; }
        .mp-year button:hover { background: #f3f4f6; color: #111827; }
        .mp-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .375rem; }
        .mp-grid button { height: 2.25rem; border-radius: .5rem; font-size: .8125rem; color: #374151; transition: background-color .15s, color .15s; }
        .mp-grid button:hover { background: var(--color-sky-50, #eff6ff); color: var(--color-sky-800, #1d4ed8); }
        .mp-grid button.is-now { box-shadow: inset 0 0 0 1px var(--color-sky-300, #93c5fd); color: var(--color-sky-800, #1d4ed8); font-weight: 600; }
        .mp-grid button.is-selected { background: var(--color-blue-600); color: #fff; font-weight: 600; }
        .mp-foot { display: flex; justify-content: space-between; margin-top: .625rem; padding-top: .5rem; border-top: 1px solid #f1f5f9; }
        .mp-foot button { padding: .25rem .5rem; border-radius: .375rem; font-size: .75rem; font-weight: 600; color: #6b7280; }
        .mp-foot button:hover { background: #f3f4f6; color: #111827; }
        .mp-foot .mp-now { color: var(--color-blue-600); }
        .dark .mp-field, .dark .mp-pop { background: #1f2937; border-color: #4b5563; color: #f3f4f6; }
        .dark .mp-field:disabled { background: rgba(255,255,255,.04); }
        .dark .mp-year { color: #f3f4f6; }
        .dark .mp-grid button:not(.is-selected) { color: #d1d5db; }
        .dark .mp-year button:hover, .dark .mp-grid button:not(.is-selected):hover, .dark .mp-foot button:hover { background: rgba(255,255,255,.08); color: #fff; }
        .dark .mp-foot { border-color: #374151; }

        /* .ut-input: used by the Organization page's Tenant Company popup */
        .ut-input { width:100%; border-radius:0.75rem; border:1px solid rgb(229 231 235); background:rgb(249 250 251 / .6); padding:0.65rem 0.875rem 0.65rem 2.5rem; font-size:0.875rem; color:rgb(17 24 39); box-shadow:0 1px 2px rgb(0 0 0 / .04); transition:all .15s; }
        .ut-input::placeholder { color:rgb(156 163 175); }
        .ut-input:hover { border-color:var(--color-sky-300, #a5b4fc); background:#fff; }
        .ut-input:focus { outline:none; border-color:var(--color-sky-600, #56b1f3); background:#fff; box-shadow:0 0 0 4px color-mix(in srgb, var(--color-sky-600, #56b1f3) 15%, transparent); }
        .ut-input:disabled { background:rgb(243 244 246); color:rgb(107 114 128); cursor:not-allowed; }
        .dark .ut-input { background:rgb(255 255 255 / .05); border-color:rgb(255 255 255 / .1); color:#fff; }
        .dark .ut-input:focus { background:rgb(255 255 255 / .08); }
</style>

        <!-- LOCATION MODAL (Add / View / Edit) -->
        <div id="locationModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="locationModalTitle">Add Location</h2>
                        <p>Physical location within a site</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="locationModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="locationForm" class="flex flex-1 flex-col overflow-hidden">
                    <input type="hidden" id="loc_id" name="id">
                    <div class="itm-body flex-1 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02] grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block">Site <span class="text-red-500">*</span></label>
                            <select id="loc_siteid" name="siteid" class="ts-select2 w-full" required>
                                <option value="">-- Select Site --</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block">Location Name <span class="text-red-500">*</span></label>
                            <input type="text" id="loc_locationname" name="locationname"
                                class="w-full" required>
                        </div>
                    </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <span></span>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="locationModal">Cancel</button>
                            <button type="submit" id="locationSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- FLOOR MODAL (Add / View / Edit) -->
        <div id="floorModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="floorModalTitle">Add Floor</h2>
                        <p>Floor level within a site</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="floorModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="floorForm" class="flex flex-1 flex-col overflow-hidden">
                    <input type="hidden" id="flr_id" name="id">
                    <div class="itm-body flex-1 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02] grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block">Site Type <span class="text-red-500">*</span></label>
                            <select id="flr_sitetype" name="sitetype" class="ts-select2 w-full" required>
                                <option value="">-- Select Site Type --</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block">Order</label>
                            <input type="number" id="flr_order" name="order"
                                class="w-full">
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1.5 block">Floor <span class="text-red-500">*</span></label>
                            <input type="text" id="flr_floor" name="floor"
                                class="w-full" required>
                        </div>
                    </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <span></span>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="floorModal">Cancel</button>
                            <button type="submit" id="floorSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- TENANT CORRESPONDENT MODAL (list + Add / Edit) -->
        <div id="correspondentModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[92vh] w-full max-w-2xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2>Correspondents</h2>
                        <p id="correspondentTenantName"></p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="correspondentModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="correspondentForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off">
                    <input type="hidden" id="cor_id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto overflow-x-hidden p-5">

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>List</p>
                            <div id="correspondentList" class="space-y-2"></div>
                        </div>

                        <div id="correspondentFields" class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span><span id="correspondentFormTitle">Add Correspondent</span></p>
                                <button type="button" id="correspondentNewBtn" class="hidden text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400">Add new instead</button>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Type <span class="text-red-500">*</span></label>
                                    <select id="cor_categoryid" name="categoryid" class="ts-select2 w-full" required>
                                        <option value="">-- Select Type --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Name</label>
                                    <input type="text" id="cor_name" name="name" maxlength="100" placeholder="e.g. Budi Santoso" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Phone Number</label>
                                    <input type="tel" id="cor_phone" name="phone" maxlength="30" placeholder="e.g. 0812 3456 7890" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Email <span class="text-red-500">*</span></label>
                                    <input type="email" id="cor_email" name="email" maxlength="150" required placeholder="e.g. budi@example.com" class="w-full">
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="correspondentModal">Cancel</button>
                            <button type="submit" id="correspondentSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if (\App\Http\Controllers\Tenancy\TsTenantBlastController::canBlast())
            @include('pages.tenancy.partials.master-blast-modal')
        @endif

        <!-- TENANT HISTORY MODAL (read only) -->
        <div id="historyModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[92vh] w-full max-w-2xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2>History</h2>
                        <p id="historyTenantName"></p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="historyModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <div id="historyList" class="itm-body flex-1 overflow-y-auto overflow-x-hidden p-5"></div>
                <div class="itm-foot flex items-center justify-end gap-2 px-6 py-3.5">
                    <button type="button" class="tsModalClose itm-btn" data-modal="historyModal">Close</button>
                </div>
            </div>
        </div>

        <!-- TENANT VIEW MODAL (read only): details on the left; correspondents and history on the right -->
        <div id="tenantViewModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[92vh] w-full max-w-6xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="tvTitle"></h2>
                        <p id="tvSubtitle"></p>
                    </div>
                    <div id="tvBadges" class="flex flex-wrap items-center gap-2"></div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="tenantViewModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                {{-- narrow screens: one column that scrolls; wide: each side scrolls on its own --}}
                <div class="itm-body grid min-h-0 flex-1 content-start gap-4 overflow-y-auto p-5 lg:grid-cols-5 lg:grid-rows-1 lg:overflow-hidden">
                    <div id="tvDetails" class="min-w-0 space-y-4 lg:col-span-3 lg:min-h-0 lg:overflow-y-auto"></div>
                    {{-- taken out of the flow on wide screens, so the popup is only as tall as the details --}}
                    <div class="min-w-0 lg:relative lg:col-span-2">
                        <div class="flex flex-col gap-4 lg:absolute lg:inset-0 lg:overflow-y-auto">
                            <div id="tvLease" class="shrink-0"></div>
                            <div class="itm-card flex shrink-0 flex-col border bg-white p-4 dark:bg-white/[0.02]">
                                <p class="mb-3 flex items-center gap-2.5 text-sm font-bold text-gray-800 dark:text-gray-100"><span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-xs text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fas fa-address-card"></i></span>Correspondents</p>
                                <div id="tvCorrespondents" class="space-y-2 lg:max-h-64 lg:overflow-y-auto"></div>
                            </div>
                            <div class="itm-card flex shrink-0 flex-col border bg-white p-4 dark:bg-white/[0.02]">
                                <p class="mb-3 flex items-center gap-2.5 text-sm font-bold text-gray-800 dark:text-gray-100"><span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-500 dark:bg-white/10 dark:text-slate-300"><i class="fas fa-clock-rotate-left"></i></span>History</p>
                                <div id="tvHistory" class="lg:max-h-96 lg:overflow-y-auto"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="itm-foot flex items-center justify-end gap-2 px-6 py-3.5">
                    <button type="button" class="tsModalClose itm-btn" data-modal="tenantViewModal">Close</button>
                    <button type="button" id="tvEditBtn" class="itm-primary"><i class="fas fa-edit"></i> Edit</button>
                </div>
            </div>
        </div>

        <!-- TENANT MODAL (Add / Edit) -->
        <div id="tenantModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[92vh] w-full max-w-3xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="tenantModalTitle">Add Tenant</h2>
                        <p>Pick the unit first, then fill in the store details</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="tenantModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <div id="tntTabs" class="flex shrink-0 gap-1 overflow-x-auto overflow-y-hidden border-b border-gray-100 bg-white px-5 dark:border-white/[0.06] dark:bg-[#0f172a]">
                    @foreach (['Unit', 'Store', 'Status & Lease', 'PIC & Lessee', 'Documents'] as $i => $label)
                        <button type="button" data-tnt-tab="{{ $i }}" class="tnt-tab -mb-px inline-flex shrink-0 items-center gap-2 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-gray-500 transition hover:text-gray-800 dark:hover:text-gray-200">
                            <span class="tnt-tabno flex h-5 w-5 items-center justify-center rounded-md bg-gray-100 text-[0.6875rem] font-bold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $i + 1 }}</span>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
                <form id="tenantForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off" novalidate>
                    <input type="hidden" id="tnt_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto overflow-x-hidden p-5">

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="0">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Unit <span class="font-normal normal-case tracking-normal text-gray-400">· step 1: pick a Master Unit that has no tenant yet</span></p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">Unit <span class="text-red-500">*</span></label>
                                    <select id="tnt_unitid" name="unitid" class="ts-select2 w-full" required data-placeholder="-- Select Unit --">
                                        <option value="">-- Select Unit --</option>
                                    </select>
                                    <p id="tntUnitNote" class="mt-1.5 hidden text-xs text-gray-400"></p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Mall</label>
                                    <input type="text" id="tnt_u_mall" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Floor</label>
                                    <input type="text" id="tnt_u_floor" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Tenant Name <span class="font-normal normal-case text-gray-400">(IFCA)</span></label>
                                    <input type="text" id="tnt_u_trade" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Tenant Company <span class="font-normal normal-case text-gray-400">(IFCA)</span></label>
                                    <input type="text" id="tnt_u_company" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Unit Type</label>
                                    <input type="text" id="tnt_u_type" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Size (m&sup2;)</label>
                                    <input type="text" id="tnt_u_size" disabled placeholder="From the unit" class="tnt-ro w-full">
                                </div>
                            </div>
                        </div>
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="1">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Store</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Tenant Company <span class="text-red-500">*</span></label>
                                    <select id="tnt_tenantcompanyid" name="tenantcompanyid" class="ts-select2 w-full" required>
                                        <option value="">-- Select Tenant Company --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Store Name <span class="text-red-500">*</span></label>
                                    <input type="text" id="tnt_storename" name="storename" placeholder="e.g. Doughzen" class="w-full" required>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">Perusahaan</label>
                                    <input type="text" id="tnt_perusahaan" name="perusahaan" maxlength="255" placeholder="e.g. PT Example Indonesia" class="w-full">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">Company Address</label>
                                    <textarea id="tnt_perusahaan_alamat" name="perusahaan_alamat" rows="2" maxlength="1000" placeholder="Company address" class="w-full"></textarea>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Category <span class="font-normal normal-case tracking-normal text-gray-400">(can choose more than one)</span></label>
                                    <select id="tnt_categoryids" name="categoryids[]" class="ts-select2 w-full" multiple data-placeholder="-- Select one or more categories --"></select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Brand Type</label>
                                    <select id="tnt_brandtype" name="brandtype" class="ts-select2 w-full">
                                        <option value="">-- Select Brand Type --</option>
                                        @foreach (\App\Models\Tenancy\TsTenant::BRAND_TYPES as $option)
                                            <option value="{{ $option }}">{{ $option }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Brand Origin</label>
                                    {{-- choices follow Brand Type (filled by the page script) --}}
                                    <select id="tnt_brandorigin" name="brandorigin" class="ts-select2 w-full" data-placeholder="-- Select Country --">
                                        <option value="">-- Select Country --</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-400">Local is always Indonesia. Choose the country for International.</p>
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="2">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Status</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Type</label>
                                    <select id="tnt_unittype" name="unittype" class="ts-select2 w-full">
                                        <option value="">-- Select Type --</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-400">Vacant and Pull Out stop the tenant from creating new requests. Future is the next tenant of a unit that already has a tenant; it does not take the unit yet.</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Type Status</label>
                                    <select id="tnt_typestatus" name="typestatus" class="ts-select2 w-full">
                                        <option value="">-- Select Type Status --</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="2">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Data Sewa</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div><label class="mb-1.5 block">Lease Start</label><input type="date" id="tnt_lease_start" name="lease_start" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                                <div><label class="mb-1.5 block">Lease End</label><input type="date" id="tnt_lease_end" name="lease_end" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                                <div><label class="mb-1.5 block">Lease Period (Months)</label><input type="number" id="tnt_lease_months" name="lease_months" readonly tabindex="-1" placeholder="Auto from start to end" class="w-full"></div>
                            </div>
                            <div class="mt-4"><label class="mb-1.5 block">Negotiation Note</label><input type="text" id="tnt_negotiation_note" name="negotiation_note" maxlength="500" placeholder="e.g. LOI process / rent negotiation" class="w-full"></div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="2">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Data Memo Leasing</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div><label class="mb-1.5 block">Memo No.</label><input type="text" id="tnt_memo_no" name="memo_no" maxlength="60" placeholder="e.g. 012/ML-KOKAS/XII/2026" class="w-full"></div>
                                <div><label class="mb-1.5 block">Memo Date</label><input type="date" id="tnt_memo_date" name="memo_date" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                                <div><label class="mb-1.5 block">Handover Date</label><input type="date" id="tnt_handover_date" name="handover_date" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="2">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Jadwal Proyek Fit Out / Renovasi</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div><label class="mb-1.5 block">Target Start</label><input type="date" id="tnt_project_start" name="project_start" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                                <div>
                                    <label class="mb-1.5 block">Project Duration (Weeks)</label>
                                    <select id="tnt_project_weeks" name="project_weeks" class="ts-select2 w-full">
                                        <option value="">-- Select duration --</option>
                                        @foreach (\App\Http\Controllers\Tenancy\TsTenantLeaseController::durations() as $w)<option value="{{ $w }}">{{ $w }} weeks</option>@endforeach
                                    </select>
                                </div>
                                <div><label class="mb-1.5 block">Target End</label><input type="date" id="tnt_project_end" name="project_end" placeholder="dd/mm/yyyy" class="tnt-date w-full"></div>
                                <div class="md:col-span-3">
                                    <label class="mb-1.5 block">PIC FO (Fit Out staff in charge)</label>
                                    <select id="tnt_pic_fo" name="pic_fo" class="ts-select2 w-full"><option value="">-- Not assigned --</option></select>
                                    <p class="mt-1 text-xs text-gray-400">Users of type FITOUT (Master User) in the same mall.</p>
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="3">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>PIC Tenant Fit Out</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">PIC Name</label>
                                    <input type="text" id="tnt_picname" name="picname" maxlength="100" placeholder="e.g. Budi Santoso" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">PIC WhatsApp</label>
                                    <input type="tel" id="tnt_picphone" name="picphone" maxlength="30" placeholder="e.g. 0812 3456 7890" class="w-full">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">PIC Email</label>
                                    <input type="email" id="tnt_picemail" name="picemail" maxlength="150" placeholder="e.g. budi@store.com" autocomplete="off" class="w-full">
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="3">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>PIC Tenant TR</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">PIC Name</label>
                                    <input type="text" id="tnt_trpicname" name="trpicname" maxlength="100" placeholder="e.g. Budi Santoso" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">PIC WhatsApp</label>
                                    <input type="tel" id="tnt_trpicphone" name="trpicphone" maxlength="30" placeholder="e.g. 0812 3456 7890" class="w-full">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block">PIC Email</label>
                                    <input type="email" id="tnt_trpicemail" name="trpicemail" maxlength="150" placeholder="e.g. budi@store.com" autocomplete="off" class="w-full">
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="3">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Lessee (Penyewa) <span class="font-normal normal-case tracking-normal text-gray-400">not the same as the PICs</span></p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block">Lessee Name</label>
                                    <input type="text" id="tnt_lessee_name" name="lessee_name" maxlength="100" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Lessee Phone</label>
                                    <input type="tel" id="tnt_lessee_phone" name="lessee_phone" maxlength="30" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Lessee Email</label>
                                    <input type="email" id="tnt_lessee_email" name="lessee_email" maxlength="150" autocomplete="off" class="w-full">
                                </div>
                                <div>
                                    <label class="mb-1.5 block">Lessee Contact Person</label>
                                    <input type="text" id="tnt_lessee_contact" name="lessee_contact" maxlength="100" class="w-full">
                                </div>
                            </div>
                        </div>

                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]" data-pane="4">
                            <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400"><span class="h-4 w-1 rounded-full bg-blue-500"></span>Documents</p>
                            <p id="tntLeaseNote" class="mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">Save the tenant first (the Fit Out documents can be uploaded after that).</p>
                            <p class="mb-2 text-xs text-gray-400">.jpg / .jpeg / .png and .pdf, max 5 MB per file.</p>
                            <div id="tntDocs" class="space-y-2"></div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p id="tntSaved" class="hidden items-center gap-2 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700"><i class="fas fa-circle-check"></i><span>Saved</span></p>
                        <p id="tntRequired" class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex flex-wrap justify-end gap-2">
                            <button type="button" id="tntCancel" class="tsModalClose itm-btn" data-modal="tenantModal">Cancel</button>
                            <button type="button" id="tntBack" class="itm-btn inline-flex items-center justify-center gap-2 px-4"><i class="fas fa-arrow-left text-xs"></i> Back</button>
                            <button type="button" id="tntNext" class="itm-btn inline-flex items-center justify-center gap-2 px-4">Next <i class="fas fa-arrow-right text-xs"></i></button>
                            <button type="submit" id="tenantSaveBtn" class="itm-primary inline-flex items-center justify-center gap-2 px-5"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

