            <x-ts-list-assets />

            <!-- LOCATION PANEL -->
            <div class="dt-pretty" x-show="activeTab === 'location'" x-cloak>
            <x-ts-list-header title="Locations" hint="Physical locations within each site" icon="fa-location-dot">
                <button id="addLocationBtn" type="button"
                    class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Location
                </button>
            </x-ts-list-header>
                <div class="relative overflow-x-auto">
                    <table id="locationsTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Site</th>
                                <th class="px-4 py-3 text-left font-medium">Location Name</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- FLOOR PANEL -->
            <div class="dt-pretty" x-show="activeTab === 'floor'" x-cloak>
            <x-ts-list-header title="Floors" hint="Floor levels for each site type" icon="fa-layer-group">
                <button id="addFloorBtn" type="button"
                    class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Floor
                </button>
            </x-ts-list-header>
                <div class="relative overflow-x-auto">
                    <table id="floorsTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Site Type</th>
                                <th class="px-4 py-3 text-left font-medium">Floor</th>
                                <th class="w-20 px-4 py-3 text-left font-medium">Order</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- TENANT PANEL -->
            <div class="dt-pretty" x-show="activeTab === 'tenant'" x-cloak>
            <x-ts-list-header title="Tenants" hint="Stores, where they are located and their contact person" icon="fa-store">
                @if ($isAdminUser)
                <x-ts-filter icon="fa-building" class="w-52">
                    <select id="filterTenantSite" class="js-site-filter ts-s2" title="Filter by site">
                        <option value="">All Sites</option>
                    </select>
                </x-ts-filter>
                @endif
                <x-ts-filter icon="fa-layer-group" class="w-40">
                    <select id="filterTenantFloor" class="ts-s2" title="Filter by floor">
                        <option value="">All Floors</option>
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-circle-check" class="w-40">
                    <select id="filterTenantStatus" class="ts-s2" title="Filter by status">
                        <option value="">All Status</option>
                        <option value="A">Active</option>
                        <option value="X">Inactive</option>
                        <option value="V">Vacant</option>
                    </select>
                </x-ts-filter>
                <div id="tntColumnPicker" class="relative">
                    <button id="tntColumnBtn" type="button" aria-expanded="false"
                        class="inline-flex h-10 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10">
                        <i class="fa-solid fa-table-columns mr-2 text-xs"></i>Columns
                    </button>
                    <div id="tntColumnMenu" class="absolute right-0 z-30 mt-1 hidden w-60 rounded-xl border border-gray-200 bg-white p-2 shadow-lg dark:border-white/10 dark:bg-gray-800">
                        <div id="tntColumnList" class="max-h-72 overflow-y-auto"></div>
                        <button id="tntColumnReset" type="button" class="mt-1 w-full border-t border-gray-100 px-2.5 pt-2 pb-1 text-left text-xs font-semibold text-blue-600 hover:underline dark:border-white/10 dark:text-blue-400">Reset to default</button>
                    </div>
                </div>
                @if (\App\Http\Controllers\Tenancy\TsTenantBlastController::canBlast())
                <button id="blastBtn" type="button"
                    class="inline-flex h-10 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-4 text-sm font-medium text-emerald-700 transition hover:border-emerald-600 hover:bg-emerald-600 hover:text-white dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-600 dark:hover:text-white">
                    <i class="fa-solid fa-paper-plane mr-2 text-xs"></i>Email Blast
                </button>
                @endif
                <button id="addTenantBtn" type="button"
                    class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Tenant
                </button>
            </x-ts-list-header>
                <div class="relative overflow-x-auto">
                    <table id="tenantsTable" class="w-full min-w-full whitespace-nowrap border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Type</th>
                                <th class="px-4 py-3 text-left font-medium">Store Name</th>
                                <th class="px-4 py-3 text-left font-medium">Location</th>
                                <th class="px-4 py-3 text-left font-medium">Floor</th>
                                <th class="px-4 py-3 text-left font-medium">Unit</th>
                                <th class="px-4 py-3 text-left font-medium">Category</th>
                                <th class="px-4 py-3 text-left font-medium">Type Status</th>
                                <th class="px-4 py-3 text-left font-medium">Contract Status</th>
                                <th class="px-4 py-3 text-left font-medium">Fit Out Date</th>
                                <th class="px-4 py-3 text-left font-medium">Target Opening Date</th>
                                <th class="px-4 py-3 text-left font-medium">Opening Date</th>
                                <th class="px-4 py-3 text-left font-medium">Pullout Date</th>
                                <th class="px-4 py-3 text-left font-medium">Close Date</th>
                                <th class="px-4 py-3 text-left font-medium">Periode</th>
                                <th class="px-4 py-3 text-left font-medium">Size (m&sup2;)</th>
                                <th class="px-4 py-3 text-left font-medium">Brand Type</th>
                                <th class="px-4 py-3 text-left font-medium">Brand Origin</th>
                                <th class="px-4 py-3 text-left font-medium">Tenant Company</th>
                                <th class="px-4 py-3 text-left font-medium">Perusahaan</th>
                                <th class="px-4 py-3 text-left font-medium">PIC Name</th>
                                <th class="px-4 py-3 text-left font-medium">PIC WhatsApp</th>
                                <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

