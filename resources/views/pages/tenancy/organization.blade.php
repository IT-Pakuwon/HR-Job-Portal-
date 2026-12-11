<x-app-layout>
    <x-spp-list-styles />
    <x-ts-row-menu />
    <x-setting-skin />
    <style>
        #siteModal { --itm-icon: "\f64f"; }
        #categoryModal { --itm-icon: "\f02c"; }
        #departmentModal { --itm-icon: "\f0e8"; }
        #tenantCompanyModal { --itm-icon: "\f1ad"; }
        #companyModal { --itm-icon: "\f1ad"; }
    </style>
    @php $isAdminUser = (bool) auth()->user()?->isPrimaryAdmin(); @endphp

    <div class="max-w-9xl mx-auto w-full p-2" x-data="{ activeTab: 'site' }">
        <nav class="mb-3 flex w-full gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-gray-100/80 p-1 dark:border-white/[0.06] dark:bg-white/[0.04]">
                <button type="button" @click="activeTab = 'category'; $nextTick(() => tsAdjustTable('category'))"
                    :class="activeTab === 'category' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-tags text-xs"></i> Category
                </button>
                <button type="button" @click="activeTab = 'company'; $nextTick(() => tsAdjustTable('company'))"
                    :class="activeTab === 'company' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-building text-xs"></i> Company
                </button>
                <button type="button" @click="activeTab = 'site'; $nextTick(() => tsAdjustTable('site'))"
                    :class="activeTab === 'site' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-city text-xs"></i> Site
                </button>
                <button type="button" @click="activeTab = 'department'; $nextTick(() => tsAdjustTable('department'))"
                    :class="activeTab === 'department' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-sitemap text-xs"></i> Department
                </button>
                <button type="button" @click="activeTab = 'location'; $nextTick(() => tsAdjustTable('location'))"
                    :class="activeTab === 'location' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-map-marker-alt text-xs"></i> Location
                </button>
                <button type="button" @click="activeTab = 'floor'; $nextTick(() => tsAdjustTable('floor'))"
                    :class="activeTab === 'floor' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-layer-group text-xs"></i> Floor
                </button>
                <button type="button" @click="activeTab = 'tenantcompany'; $nextTick(() => tsAdjustTable('tenantcompany'))"
                    :class="activeTab === 'tenantcompany' ?
                        'bg-indigo-600 text-white shadow-sm' :
                        'text-gray-600 hover:bg-white hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white'"
                    class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-medium transition-all duration-200">
                    <i class="fas fa-id-badge text-xs"></i> Tenant Company
                </button>
        </nav>

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">

            <!-- SITE PANEL -->
            <div x-show="activeTab === 'site'" x-cloak>
                <div class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-location-dot"></i></span><span>Site List<span class="set-hint">Manage sites</span></span></h2>
                    <button id="addSiteBtn"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Site
                    </button>
                </div>
                <div class="relative overflow-hidden p-2">
                    <table id="sitesTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="px-4 py-3 text-left font-medium">Site ID</th>
                                <th class="px-4 py-3 text-left font-medium">Site Name</th>
                                <th class="px-4 py-3 text-left font-medium">Company ID</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                                <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- CATEGORY PANEL -->
            <div x-show="activeTab === 'category'" x-cloak>
                <div class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-tag"></i></span><span>Category List<span class="set-hint">Manage categories</span></span></h2>
                    <button id="addCategoryBtn"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Category
                    </button>
                </div>
                <div class="relative overflow-hidden p-2">
                    <table id="categoriesTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="px-4 py-3 text-left font-medium">Category ID</th>
                                <th class="px-4 py-3 text-left font-medium">Category Name</th>
                                <th class="px-4 py-3 text-left font-medium">Type</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                                <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- DEPARTMENT PANEL -->
            <div x-show="activeTab === 'department'" x-cloak>
                <div class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-folder-open"></i></span><span>Department List<span class="set-hint">Manage departments</span></span></h2>
                    <button id="addDepartmentBtn"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Department
                    </button>
                </div>
                <div class="relative overflow-hidden p-2">
                    <table id="departmentsTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="px-4 py-3 text-left font-medium">Doctype</th>
                                <th class="px-4 py-3 text-left font-medium">Site</th>
                                <th class="px-4 py-3 text-left font-medium">Department</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                                <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            @include('pages.tenancy.partials.master-panels')

            <!-- COMPANY PANEL -->
            <div x-show="activeTab === 'company'" x-cloak>
                <div class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-building"></i></span><span>Company List<span class="set-hint">Manage companies (company ID and name)</span></span></h2>
                    <button id="addCompanyBtn"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Company
                    </button>
                </div>
                <div class="relative overflow-hidden p-2">
                    <table id="companiesTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="w-32 px-4 py-3 text-left font-medium">Company ID</th>
                                <th class="px-4 py-3 text-left font-medium">Company Name</th>
                                <th class="w-40 px-4 py-3 text-left font-medium">City</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                                <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <!-- TENANT COMPANY PANEL -->
            <div x-show="activeTab === 'tenantcompany'" x-cloak>
                <div class="flex flex-row items-start justify-between gap-4 border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] sm:flex-row sm:items-center set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-tags"></i></span><span>Tenant Company List<span class="set-hint">Manage tenant companies</span></span></h2>
                    <button id="addTenantCompanyBtn"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Tenant Company
                    </button>
                </div>
                <div class="relative overflow-hidden p-2">
                    <table id="tenantCompaniesTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="px-4 py-3 text-left font-medium">Tenant Company</th>
                                <th class="px-4 py-3 text-left font-medium">Legal Entity</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                                <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SITE MODAL -->
        <div id="siteModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-2xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="siteModalTitle">Add Site</h2>
                        <p>Site profile &amp; company assignment</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="siteModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="siteForm" class="flex flex-1 flex-col overflow-hidden">
                    <input type="hidden" id="site_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Site Info</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block">Site ID <span class="text-red-500">*</span></label>
                                <input type="text" id="site_siteid" name="siteid" maxlength="5" class="w-full" required>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Site Name <span class="text-red-500">*</span></label>
                                <input type="text" id="site_sitename" name="sitename" class="w-full" required>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Site Type</label>
                                <input type="text" id="site_sitetype" name="sitetype" class="w-full">
                            </div>
                            <div>
                                <label class="mb-1.5 block">Company Site <span class="text-red-500">*</span></label>
                                <select id="site_ms_site_id" name="ms_site_id" class="ts-select2 w-full" required><option value="">-- Select Company --</option></select>
                            </div>
                            </div>
                        </div>
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Contact</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block">Site Company Name</label>
                                <input type="text" id="site_sitecompanyname" name="sitecompanyname" class="w-full">
                            </div>
                            <div>
                                <label class="mb-1.5 block">Phone</label>
                                <input type="text" id="site_sitephone" name="sitephone" class="w-full">
                            </div>
                            <div>
                                <label class="mb-1.5 block">Fax</label>
                                <input type="text" id="site_sitefax" name="sitefax" class="w-full">
                            </div>
                            <div class="md:col-span-3">
                                <label class="mb-1.5 block">Address</label>
                                <textarea id="site_siteaddress" name="siteaddress" rows="2" class="w-full"></textarea>
                            </div>
                            </div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="siteModal">Cancel</button>
                            <button type="submit" id="siteSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- CATEGORY MODAL -->
        <div id="categoryModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="categoryModalTitle">Add Category</h2>
                        <p>Category master</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="categoryModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="categoryForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off">
                    <input type="hidden" id="cat_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02] grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-1.5 block">Category ID <span class="text-red-500">*</span></label>
                                <input type="text" id="cat_categoryid" name="categoryid" maxlength="50" pattern="[a-z0-9_-]+" placeholder="e.g. design_approved" class="w-full font-mono" required>
                                <p class="mt-1 text-xs text-gray-400">Lower-case letters, numbers, _ or -. Unique within the Type. Suggested from the name.</p>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Category Name <span class="text-red-500">*</span></label>
                                <input type="text" id="cat_name" name="name" maxlength="100" class="w-full" required>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Type</label>
                                <input type="text" id="cat_type" name="type" maxlength="50" list="categoryTypeList" placeholder="e.g. Complaint" class="w-full"><datalist id="categoryTypeList"></datalist>
                            </div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="categoryModal">Cancel</button>
                            <button type="submit" id="categorySaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- DEPARTMENT MODAL -->
        <div id="departmentModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-2xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="departmentModalTitle">Add Department</h2>
                        <p>Department under a site &amp; doctype</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="departmentModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="departmentForm" class="flex flex-1 flex-col overflow-hidden">
                    <input type="hidden" id="dep_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Assignment</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block">Doctype <span class="text-red-500">*</span></label>
                                <select id="dep_doctype" name="doctype" class="ts-select2 w-full" required><option value="">-- Select Doctype --</option></select>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Site <span class="text-red-500">*</span></label>
                                <select id="dep_siteid" name="siteid" class="ts-select2 w-full" required><option value="">-- Select Site --</option></select>
                            </div>
                            </div>
                        </div>
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                            <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Department Info</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block">Department ID <span class="text-red-500">*</span></label>
                                <select id="dep_departmentid" name="departmentid" class="ts-select2 w-full" required><option value="">-- Select Department ID --</option></select>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Department Name</label>
                                <select id="dep_departmentname" name="departmentname" class="ts-select2 w-full"><option value="">-- Select Department Name --</option></select>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Template</label>
                                <input type="text" id="dep_template" name="template" class="w-full">
                            </div>
                            <div>
                                <label class="mb-1.5 block">URL Access</label>
                                <input type="text" id="dep_urlaccess" name="urlaccess" class="w-full">
                            </div>
                            </div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="departmentModal">Cancel</button>
                            <button type="submit" id="departmentSaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        @include('pages.tenancy.partials.master-modals')

        <!-- TENANT COMPANY MODAL (Add / View / Edit) -->
        <div id="tenantCompanyModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="tenantCompanyModalTitle">Add Tenant Company</h2>
                        <p>The company that owns one or more stores</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="tenantCompanyModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="tenantCompanyForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off">
                    <input type="hidden" id="tc_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02] grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-1.5 block">Legal Entity</label>
                                <input type="text" id="tc_badanusaha" name="badanusaha" list="tc_badanusaha_list" placeholder="e.g. PT, CV, UD" class="w-full"><datalist id="tc_badanusaha_list"><option value="PT"><option value="CV"><option value="UD"><option value="PD"><option value="Firma"></datalist>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Tenant Company Name <span class="text-red-500">*</span></label>
                                <input type="text" id="tc_name" name="tenantcompanyname" placeholder="Company name" class="w-full" required>
                            </div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="tenantCompanyModal">Cancel</button>
                            <button type="submit" id="tenantCompanySaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- COMPANY MODAL (Add / View / Edit) -->
        <div id="companyModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel itm-dialog relative flex max-h-[90vh] w-full max-w-xl scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 id="companyModalTitle">Add Company</h2>
                        <p>Company ID is the company code, the same as in IAM</p>
                    </div>
                    <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="companyModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="companyForm" class="flex flex-1 flex-col overflow-hidden" autocomplete="off">
                    <input type="hidden" id="co_id" name="id">
                    <div class="itm-body flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="itm-card border bg-white p-4 dark:bg-white/[0.02] grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-1.5 block">Company ID <span class="text-red-500">*</span></label>
                                <input type="text" id="co_companyid" name="companyid" maxlength="20" placeholder="e.g. EP, AW, PSA, GPS" class="w-full uppercase" required>
                            </div>
                            <div>
                                <label class="mb-1.5 block">Company Name <span class="text-red-500">*</span></label>
                                <input type="text" id="co_name" name="companyname" placeholder="Company name" class="w-full" required>
                            </div>
                            <div>
                                <label class="mb-1.5 block">City</label>
                                <input type="text" id="co_city" name="companycity" maxlength="50" placeholder="e.g. JAKARTA" class="w-full">
                            </div>
                        </div>
                    </div>
                    <div class="itm-foot flex items-center justify-between gap-2 px-6 py-3.5">
                        <p class="hidden text-xs text-gray-400 sm:block"><span class="text-red-500">*</span> Required</p>
                        <div class="ml-auto flex gap-2">
                            <button type="button" class="tsModalClose itm-btn" data-modal="companyModal">Cancel</button>
                            <button type="submit" id="companySaveBtn" class="itm-primary"><i class="fas fa-save"></i> Save</button>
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

    <style>
        .ts-select2-container.select2-container--default .select2-selection--single {
            height: 42px !important;
            display: flex;
            align-items: center;
            border-radius: 0.5rem !important;
            border: 1px solid rgb(209 213 219) !important;
            padding: 0 !important;
            background-color: #fff !important;
        }
        .ts-select2-container.select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px !important;
            padding-left: 0.75rem !important;
            color: rgb(17 24 39);
        }
        .ts-select2-container.select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
            right: 6px !important;
        }
        .ts-select2-container.select2-container--default.select2-container--focus .select2-selection--single,
        .ts-select2-container.select2-container--default.select2-container--open .select2-selection--single {
            border-color: var(--color-sky-600, #56b1f3) !important;
            box-shadow: 0 0 0 2px color-mix(in srgb, var(--color-sky-600, #56b1f3) 30%, transparent);
        }
        .ts-select2-container.select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: rgb(156 163 175);
        }
        html.dark .ts-select2-container.select2-container--default .select2-selection--single {
            background-color: rgba(255, 255, 255, 0.05) !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark .ts-select2-container.select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #fff !important;
        }
        html.dark .ts-select2-dropdown.select2-dropdown {
            background-color: #0f172a !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark .ts-select2-dropdown .select2-search--dropdown .select2-search__field {
            background-color: #0b1220 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: #e5e7eb !important;
        }
        html.dark .ts-select2-dropdown .select2-results__option {
            color: #e5e7eb !important;
        }
        html.dark .ts-select2-dropdown .select2-results__option--highlighted[aria-selected] {
            background-color: var(--color-sky-700, #3193da) !important;
            color: #fff !important;
        }
        .ts-select2-container.select2-container--disabled .select2-selection--single {
            background-color: rgb(243 244 246) !important;
            cursor: not-allowed;
        }
        html.dark .ts-select2-container.select2-container--disabled .select2-selection--single {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }
    </style>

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
            return data === 'A' ?
                '<span class="bg-green-300/30 text-green-600 font-semibold px-3 py-1 rounded">Active</span>' :
                '<span class="bg-red-300/30 text-red-600 font-semibold px-3 py-1 rounded">Inactive</span>';
        }

        window.tsTables = {};

        function tsAdjustTable(name) {
            if (window.tsTables[name]) {
                window.tsTables[name].columns.adjust().draw(false);
            }
        }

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
        }

        $(document).ready(function() {

            $(document).on('click', '.tsModalClose', function() {
                tsCloseModal($(this).data('modal'));
            });

            /* The Site form's company comes from the Purchasing site master (ms_site, which also carries the company). */
            function loadPurchasingSites($select, selectedId) {
                return $.get("{{ route('tenancy.organization.sites.purchasing-sites') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(c) {
                        $select.append($('<option>').val(c.id).attr('data-name', c.site_name).text(c.site_name + ' (' + c.cpny_id + ' / ' + c.siteid + ')'));
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(c => c.id));
                    $select.trigger('change');
                });
            }


            /* =========================================================
             * CATEGORY
             * ========================================================= */
            let categoryTable = $('#categoriesTable').DataTable({
                ajax: "{{ route('tenancy.organization.categories.json') }}",
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleCategoryStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'categoryid', render: d => d ? `<span class="font-mono text-xs text-gray-600">${$('<div>').text(d).html()}</span>` : '<span class="text-xs text-amber-600">missing</span>' },
                    { data: 'name' },
                    { data: 'type', render: d => d ?? '-' },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewCategoryBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editCategoryBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            window.tsTables.category = categoryTable;

            function loadCategoryTypes() {
                $.get("{{ route('tenancy.organization.categories.types') }}", function(res) {
                    let $list = $('#categoryTypeList').empty();
                    (res.data || []).forEach(function(t) {
                        $list.append($('<option>').val(t));
                    });
                });
            }

            // Category ID is suggested from the name until the user edits it by hand
            let catIdTouched = false;
            const catSlug = s => s.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 50);
            $('#cat_categoryid').on('input', function() { catIdTouched = true; });
            $('#cat_name').on('input', function() { if (!catIdTouched) $('#cat_categoryid').val(catSlug($(this).val())); });

            function openCategoryModal(mode, data) {
                let readOnly = mode === 'view';
                $('#categoryForm')[0].reset();
                $('#cat_id').val('');
                catIdTouched = mode !== 'add';
                $('#categoryModalTitle').text(mode === 'add' ? 'Add Category' : (mode === 'view' ? 'View Category' : 'Edit Category'));
                $('#categoryForm input').prop('disabled', readOnly);
                $('#categorySaveBtn').toggle(!readOnly);

                if (data) {
                    $('#cat_id').val(data.id);
                    $('#cat_name').val(data.name);
                    $('#cat_categoryid').val(data.categoryid || '');
                    $('#cat_type').val(data.type);
                }

                loadCategoryTypes();
                tsOpenModal('categoryModal');
            }

            $('#addCategoryBtn').click(function() {
                openCategoryModal('add', null);
            });

            $(document).on('click', '.viewCategoryBtn, .editCategoryBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewCategoryBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/organization/categories/${id}/edit`, function(d) {
                    hideLoading();
                    openCategoryModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data category');
                    console.error(xhr.responseText);
                });
            });

            $('#categoryForm').submit(function(e) {
                e.preventDefault();
                let id = $('#cat_id').val();
                let url = id ? `/tenancy/organization/categories/${id}` : "{{ route('tenancy.organization.categories.store') }}";
                let formData = new FormData(document.getElementById('categoryForm'));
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
                        tsCloseModal('categoryModal');
                        categoryTable.ajax.reload(null, false);
                        toastSuccess('Category saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan category');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleCategoryStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/organization/categories/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { categoryTable.ajax.reload(null, false); }
                });
            });

            /* =========================================================
             * SITE
             * ========================================================= */
            let siteTable = $('#sitesTable').DataTable({
                ajax: "{{ route('tenancy.organization.sites.json') }}",
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleSiteStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'siteid' },
                    { data: 'sitename' },
                    // the company code of the app (EP, AW, PSA, GPS), as in the Purchasing site master
                    { data: 'cpny_id', defaultContent: '-' },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewSiteBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editSiteBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            window.tsTables.site = siteTable;

            $('#site_ms_site_id').select2({
                width: '100%',
                dropdownParent: $('#siteModal'),
                placeholder: '-- Select Company --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            function openSiteModal(mode, data) {
                let readOnly = mode === 'view';
                $('#siteForm')[0].reset();
                $('#site_id').val('');
                $('#siteModalTitle').text(mode === 'add' ? 'Add Site' : (mode === 'view' ? 'View Site' : 'Edit Site'));
                $('#siteForm input, #siteForm select, #siteForm textarea').prop('disabled', readOnly);
                $('#site_siteid').prop('disabled', readOnly || mode === 'edit');
                $('#site_ms_site_id').prop('disabled', readOnly).trigger('change');
                $('#siteSaveBtn').toggle(!readOnly);

                loadPurchasingSites($('#site_ms_site_id'), data ? data.ms_site_id : null);

                if (data) {
                    $('#site_id').val(data.id);
                    $('#site_siteid').val(data.siteid);
                    $('#site_sitename').val(data.sitename);
                    $('#site_sitetype').val(data.sitetype);
                    $('#site_sitecompanyname').val(data.sitecompanyname);
                    $('#site_sitephone').val(data.sitephone);
                    $('#site_sitefax').val(data.sitefax);
                    $('#site_siteaddress').val(data.siteaddress);
                }

                tsOpenModal('siteModal');
            }

            $('#addSiteBtn').click(function() {
                openSiteModal('add', null);
            });

            $(document).on('click', '.viewSiteBtn, .editSiteBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewSiteBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/organization/sites/${id}/edit`, function(d) {
                    hideLoading();
                    openSiteModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data site');
                    console.error(xhr.responseText);
                });
            });

            $('#siteForm').submit(function(e) {
                e.preventDefault();
                let id = $('#site_id').val();
                let url = id ? `/tenancy/organization/sites/${id}` : "{{ route('tenancy.organization.sites.store') }}";
                let formData = new FormData(document.getElementById('siteForm'));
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
                        tsCloseModal('siteModal');
                        siteTable.ajax.reload(null, false);
                        toastSuccess('Site saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan site');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleSiteStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/organization/sites/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { siteTable.ajax.reload(null, false); }
                });
            });

            /* =========================================================
             * DEPARTMENT
             * ========================================================= */
            let departmentTable = $('#departmentsTable').DataTable({
                ajax: "{{ route('tenancy.organization.departments.json') }}",
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleDepartmentStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'doctype' },
                    { data: 'site.sitename', render: (d, type, row) => d ? `${d} (${row.siteid})` : row.siteid },
                    { data: 'departmentname', render: (d, type, row) => d || row.departmentid },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewDepartmentBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editDepartmentBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            window.tsTables.department = departmentTable;

            $('#dep_doctype').select2({
                width: '100%',
                dropdownParent: $('#departmentModal'),
                placeholder: '-- Select Doctype --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            $('#dep_siteid').select2({
                width: '100%',
                dropdownParent: $('#departmentModal'),
                placeholder: '-- Select Site --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            $('#dep_departmentid').select2({
                width: '100%',
                dropdownParent: $('#departmentModal'),
                placeholder: '-- Select Department ID --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            $('#dep_departmentname').select2({
                width: '100%',
                dropdownParent: $('#departmentModal'),
                placeholder: '-- Select Department Name --',
                allowClear: true,
                containerCssClass: 'ts-select2-container',
                dropdownCssClass: 'ts-select2-dropdown',
            });

            // departmentid/departmentname always come in matching pairs (no historical row
            // has ever diverged from its pair), so picking either one drives the other via
            // this catalog lookup instead of the user typing a name that's really a fixed code.
            let departmentCatalog = [];
            let syncingDepartmentPair = false;

            function loadDepartmentCatalog() {
                return $.get("{{ route('tenancy.organization.departments.catalog') }}", function(res) {
                    departmentCatalog = res.data || [];
                    let $idSelect = $('#dep_departmentid');
                    let $nameSelect = $('#dep_departmentname');
                    $idSelect.find('option:not(:first)').remove();
                    $nameSelect.find('option:not(:first)').remove();
                    departmentCatalog.forEach(function(d) {
                        $idSelect.append(`<option value="${d.departmentid}">${d.departmentid}</option>`);
                        $nameSelect.append(`<option value="${d.departmentname}">${d.departmentname}</option>`);
                    });
                });
            }

            $('#dep_departmentid').on('change', function() {
                if (syncingDepartmentPair) return;
                let match = departmentCatalog.find(d => d.departmentid === $(this).val());
                syncingDepartmentPair = true;
                $('#dep_departmentname').val(match ? match.departmentname : null).trigger('change');
                syncingDepartmentPair = false;
            });

            $('#dep_departmentname').on('change', function() {
                if (syncingDepartmentPair) return;
                let match = departmentCatalog.find(d => d.departmentname === $(this).val());
                syncingDepartmentPair = true;
                $('#dep_departmentid').val(match ? match.departmentid : null).trigger('change');
                syncingDepartmentPair = false;
            });

            function loadDoctypeOptions($select, selectedValue) {
                return $.get("{{ route('tenancy.organization.departments.doctypes') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(dt) {
                        $select.append(`<option value="${dt.doctype}">${dt.doctype} - ${dt.documentname}</option>`);
                    });
                    tsAutoSelect($select, selectedValue, (res.data || []).map(dt => dt.doctype));
                    $select.trigger('change');
                });
            }

            function loadSiteOptions($select, selectedId) {
                return $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                    $select.find('option:not(:first)').remove();
                    (res.data || []).forEach(function(site) {
                        $select.append(`<option value="${site.siteid}">${site.sitename} (${site.siteid})</option>`);
                    });
                    tsAutoSelect($select, selectedId, (res.data || []).map(s => s.siteid));
                    $select.trigger('change');
                });
            }

            function openDepartmentModal(mode, data) {
                let readOnly = mode === 'view';
                $('#departmentForm')[0].reset();
                $('#dep_id').val('');
                $('#departmentModalTitle').text(mode === 'add' ? 'Add Department' : (mode === 'view' ? 'View Department' : 'Edit Department'));
                $('#departmentForm input, #departmentForm select').prop('disabled', readOnly);
                $('#dep_doctype, #dep_siteid, #dep_departmentid, #dep_departmentname').prop('disabled', readOnly).trigger('change');
                $('#departmentSaveBtn').toggle(!readOnly);

                loadDoctypeOptions($('#dep_doctype'), data ? data.doctype : null);
                loadSiteOptions($('#dep_siteid'), data ? data.siteid : null);

                $.when(loadDepartmentCatalog()).done(function() {
                    $('#dep_departmentid').val(data ? data.departmentid : '').trigger('change');
                });

                if (data) {
                    $('#dep_id').val(data.id);
                    $('#dep_template').val(data.template);
                    $('#dep_urlaccess').val(data.urlaccess);
                }

                tsOpenModal('departmentModal');
            }

            $('#addDepartmentBtn').click(function() {
                openDepartmentModal('add', null);
            });

            $(document).on('click', '.viewDepartmentBtn, .editDepartmentBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewDepartmentBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/organization/departments/${id}/edit`, function(d) {
                    hideLoading();
                    openDepartmentModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data department');
                    console.error(xhr.responseText);
                });
            });

            $('#departmentForm').submit(function(e) {
                e.preventDefault();
                let id = $('#dep_id').val();
                let url = id ? `/tenancy/organization/departments/${id}` : "{{ route('tenancy.organization.departments.store') }}";
                let formData = new FormData(document.getElementById('departmentForm'));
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
                        tsCloseModal('departmentModal');
                        departmentTable.ajax.reload(null, false);
                        toastSuccess('Department saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan department');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleDepartmentStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/organization/departments/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { departmentTable.ajax.reload(null, false); }
                });
            });

            @include('pages.tenancy.partials.master-js')

            /* =========================================================
             * TENANT COMPANY
             * ========================================================= */
            let tenantCompanyTable = $('#tenantCompaniesTable').DataTable({
                ajax: "{{ route('tenancy.organization.tenant-companies.json') }}",
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleTenantCompanyStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'tenantcompanyname' },
                    { data: 'badanusaha', render: d => d || '-' },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewTenantCompanyBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editTenantCompanyBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            window.tsTables.tenantcompany = tenantCompanyTable;

            function openTenantCompanyModal(mode, data) {
                let readOnly = mode === 'view';
                $('#tenantCompanyForm')[0].reset();
                $('#tc_id').val('');
                $('#tenantCompanyModalTitle').text(mode === 'add' ? 'Add Tenant Company' : (mode === 'view' ? 'View Tenant Company' : 'Edit Tenant Company'));
                $('#tenantCompanyForm input').prop('disabled', readOnly);
                $('#tenantCompanySaveBtn').toggle(!readOnly);

                if (data) {
                    $('#tc_id').val(data.id);
                    $('#tc_name').val(data.tenantcompanyname);
                    $('#tc_badanusaha').val(data.badanusaha);
                }

                tsOpenModal('tenantCompanyModal');
            }

            $('#addTenantCompanyBtn').click(function() {
                openTenantCompanyModal('add', null);
            });

            $(document).on('click', '.viewTenantCompanyBtn, .editTenantCompanyBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewTenantCompanyBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/organization/tenant-companies/${id}/edit`, function(d) {
                    hideLoading();
                    openTenantCompanyModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data tenant company');
                    console.error(xhr.responseText);
                });
            });

            $('#tenantCompanyForm').submit(function(e) {
                e.preventDefault();
                let id = $('#tc_id').val();
                let url = id ? `/tenancy/organization/tenant-companies/${id}` : "{{ route('tenancy.organization.tenant-companies.store') }}";
                let formData = new FormData(document.getElementById('tenantCompanyForm'));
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
                        tsCloseModal('tenantCompanyModal');
                        tenantCompanyTable.ajax.reload(null, false);
                        toastSuccess('Tenant company saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan tenant company');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleTenantCompanyStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/organization/tenant-companies/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { tenantCompanyTable.ajax.reload(null, false); }
                });
            });

            /* =========================================================
             * COMPANY (mscompany: company ID + name)
             * ========================================================= */
            let companyTable = $('#companiesTable').DataTable({
                ajax: "{{ route('tenancy.organization.companies.json') }}",
                processing: true,
                serverSide: false,
                order: [[1, 'asc']],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleCompanyStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'companyid', render: d => d || '-' },
                    { data: 'companyname' },
                    { data: 'companycity', render: d => d || '-' },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewCompanyBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editCompanyBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }]) }
                ]
            });
            window.tsTables.company = companyTable;

            function openCompanyModal(mode, data) {
                let readOnly = mode === 'view';
                $('#companyForm')[0].reset();
                $('#co_id').val('');
                $('#companyModalTitle').text(mode === 'add' ? 'Add Company' : (mode === 'view' ? 'View Company' : 'Edit Company'));
                $('#companyForm input').prop('disabled', readOnly);
                $('#co_companyid').prop('disabled', readOnly || mode === 'edit'); // the code is the key: set once
                $('#companySaveBtn').toggle(!readOnly);

                if (data) {
                    $('#co_id').val(data.id);
                    $('#co_companyid').val(data.companyid);
                    $('#co_name').val(data.companyname);
                    $('#co_city').val(data.companycity);
                }

                tsOpenModal('companyModal');
            }

            $('#addCompanyBtn').click(function() { openCompanyModal('add', null); });

            $(document).on('click', '.viewCompanyBtn, .editCompanyBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewCompanyBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/organization/companies/${id}/edit`, function(d) {
                    hideLoading();
                    openCompanyModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data company');
                    console.error(xhr.responseText);
                });
            });

            $('#companyForm').submit(function(e) {
                e.preventDefault();
                let id = $('#co_id').val();
                let url = id ? `/tenancy/organization/companies/${id}` : "{{ route('tenancy.organization.companies.store') }}";
                let formData = new FormData(document.getElementById('companyForm'));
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
                        tsCloseModal('companyModal');
                        companyTable.ajax.reload(null, false);
                        toastSuccess('Company saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        let errs = xhr.responseJSON?.errors;
                        toastError(errs ? Object.values(errs)[0][0] : (xhr.responseJSON?.message || 'Gagal menyimpan company'));
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleCompanyStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/organization/companies/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { companyTable.ajax.reload(null, false); }
                });
            });
            // Site filter on the Tenant tab (admin only)
            if ($('#filterTenantSite').length) {
                $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                    $('#filterTenantSite').append((res.data || []).map(s => `<option value="${$('<div>').text(s.siteid).html()}">${$('<div>').text(s.sitename).html()}</option>`).join(''));
                });
                $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                    if (settings.nTable.id !== 'tenantsTable') return true;
                    let site = $('#filterTenantSite').val();
                    if (!site) return true;
                    return (tenantTable.row(dataIndex).data() || {}).siteid === site;
                });
                $('#filterTenantSite').on('change', function() { tenantTable.draw(); });
            }


            /* =========================================================
             * FILTERS: Status on every tab; Company / Site where the data has them
             * ========================================================= */
            (function() {
                const selCls = 'h-10 rounded-lg border border-gray-200 bg-white px-3 pr-8 text-sm text-gray-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/10 dark:bg-white/5 dark:text-gray-200';
                const escH = v => $('<div>').text(v == null ? '' : v).html();

                let sites = [], companies = [], siteCompany = {};

                // companyOf(siteid) -> company id, siteOf(row) -> site id
                function build() {
                    const specs = [
                        { tab: 'site',          table: siteTable,          tableId: 'sitesTable',           status: true, company: r => r.companyid },
                        { tab: 'department',    table: departmentTable,    tableId: 'departmentsTable',     status: true, site: r => r.siteid },
                        { tab: 'location',      table: locationTable,      tableId: 'locationsTable',       status: true, site: r => r.siteid },
                        { tab: 'floor',         table: floorTable,         tableId: 'floorsTable',          status: true },
                        { tab: 'tenantcompany', table: tenantCompanyTable, tableId: 'tenantCompaniesTable', status: true },
                        { tab: 'tenant',        table: tenantTable,        tableId: 'tenantsTable',         status: false, site: r => r.siteid },
                    ];

                    specs.forEach(function(sp) {
                        let $panel = $(`[x-show="activeTab === '${sp.tab}'"]`).first();
                        let $header = $panel.children().first();
                        let $box = $header.find('.ml-auto').first();
                        if (!$box.length) {
                            $box = $('<div class="ml-auto flex flex-wrap items-center gap-2"></div>');
                            $header.find('button').first().before($box);
                        }

                        // a table with a site also filters by that site's company
                        let companyOf = sp.company || (sp.site ? (r => siteCompany[sp.site(r)]) : null);
                        let hasSite = !!sp.site;
                        let ids = {
                            company: 'fCompany_' + sp.tab, site: 'fSite_' + sp.tab, status: 'fStatus_' + sp.tab,
                        };

                        let html = '';
                        if (companyOf) {
                            html += `<select id="${ids.company}" class="${selCls}" title="Filter by company"><option value="">All Companies</option>` +
                                companies.map(c => `<option value="${escH(c.id)}">${escH(c.companyname)}</option>`).join('') + '</select>';
                        }
                        // tenant already ships its own admin Site filter (#filterTenantSite)
                        if (hasSite && sp.tab !== 'tenant') {
                            html += `<select id="${ids.site}" class="${selCls}" title="Filter by site"><option value="">All Sites</option></select>`;
                        }
                        if (sp.status) {
                            html += `<select id="${ids.status}" class="${selCls}" title="Filter by status"><option value="">All Status</option><option value="A">Active</option><option value="X">Inactive</option></select>`;
                        }
                        $box.prepend(html);

                        const siteSelId = sp.tab === 'tenant' ? '#filterTenantSite' : '#' + ids.site;

                        function fillSites() {
                            if (!hasSite) return;
                            let comp = $('#' + ids.company).val(), cur = $(siteSelId).val();
                            let list = sites.filter(s => !comp || String(s.companyid) === String(comp));
                            $(siteSelId).html('<option value="">All Sites</option>' + list.map(s => `<option value="${escH(s.siteid)}">${escH(s.sitename)}</option>`).join(''))
                                .val(list.some(s => s.siteid === cur) ? cur : '');
                        }
                        fillSites();

                        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                            if (settings.nTable.id !== sp.tableId) return true;
                            let row = sp.table.row(dataIndex).data() || {};
                            let comp = $('#' + ids.company).val();
                            if (comp && String(companyOf(row)) !== String(comp)) return false;
                            if (hasSite) {
                                let site = $(siteSelId).val();
                                if (site && sp.site(row) !== site) return false;
                            }
                            let st = $('#' + ids.status).val();
                            if (st && row.status !== st) return false;
                            return true;
                        });

                        $box.on('change', 'select', function() {
                            if (this.id === ids.company) fillSites();
                            sp.table.draw();
                        });
                    });
                }

                $.when(
                    $.get("{{ route('tenancy.organization.sites.json') }}"),
                    $.get("{{ route('tenancy.organization.companies.json') }}")
                ).done(function(s, c) {
                    sites = (s[0].data || []).map(x => ({ siteid: x.siteid, sitename: x.sitename, companyid: x.companyid }));
                    companies = (c[0].data || []).map(x => ({ id: x.id, companyname: x.companyname }));
                    sites.forEach(x => siteCompany[x.siteid] = x.companyid);
                    build();
                });
            })();

        });
    </script>
</x-app-layout>
