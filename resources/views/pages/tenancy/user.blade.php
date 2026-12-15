<x-app-layout>
    <x-spp-list-styles />
    <x-ts-row-menu />
    <x-setting-skin />

    <div class="max-w-9xl mx-auto w-full p-2" x-data="{ activeType: 'SUPERADMIN' }">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">

            <div class="flex flex-row items-start justify-between gap-4 rounded-t-xl border-b border-gray-100 bg-gray-50/60 px-5 py-4 dark:border-white/[0.06] dark:bg-white/[0.02] sm:flex-row sm:items-center set-head">
                <div class="flex items-center gap-3">
                    
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-users"></i></span><span>User List<span class="set-hint">Tenant portal user accounts</span></span></h2>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-10 items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-4 text-sm font-medium text-indigo-700 dark:border-indigo-400/20 dark:bg-indigo-500/10 dark:text-indigo-300">
                        <i class="fas fa-users text-xs"></i>
                        Total Users <span id="totalUsers" class="font-semibold">-</span>
                    </span>
                    <div id="siteFilterWrap" class="relative w-56">
                        <i class="fas fa-map-marker-alt pointer-events-none absolute left-3.5 top-1/2 z-10 -translate-y-1/2 text-xs text-indigo-400"></i>
                        <select id="filterSiteId" class="w-full">
                            <option value="ALL">All Sites</option>
                        </select>
                    </div>
                    <button id="syncMsUserBtn" type="button" title="Find tenancy users whose name matches an ms_user and sync their username"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-indigo-200 bg-white px-5 text-sm font-medium text-indigo-700 transition hover:bg-indigo-50">
                        <i class="fas fa-sync text-xs"></i>
                        Sync
                    </button>
                    <button id="copyMsUserBtn" type="button"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 text-sm font-medium text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 hover:shadow-md hover:shadow-indigo-600/30 active:bg-indigo-700">
                        <i class="fas fa-copy text-xs"></i>
                        Copy from ms_user
                    </button>
                </div>
            </div>

            <nav class="flex flex-wrap border-b border-gray-100 dark:border-white/[0.06]">
                <button type="button" @click="activeType = 'SUPERADMIN'; setUserTypeFilter('SUPERADMIN')"
                    :class="activeType === 'SUPERADMIN' ?
                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                    class="flex-1 min-w-25 px-4 py-3 text-center text-sm font-medium transition-colors duration-200">
                    Superadmin <span id="countSUPERADMIN" class="ml-1 text-xs text-gray-400"></span>
                </button>
                <button type="button" @click="activeType = 'TENANTRELATION'; setUserTypeFilter('TENANTRELATION')"
                    :class="activeType === 'TENANTRELATION' ?
                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                    class="flex-1 min-w-25 px-4 py-3 text-center text-sm font-medium transition-colors duration-200">
                    Tenant Relation <span id="countTENANTRELATION" class="ml-1 text-xs text-gray-400"></span>
                </button>
                <button type="button" @click="activeType = 'USER'; setUserTypeFilter('USER')"
                    :class="activeType === 'USER' ?
                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                    class="flex-1 min-w-25 px-4 py-3 text-center text-sm font-medium transition-colors duration-200">
                    User <span id="countUSER" class="ml-1 text-xs text-gray-400"></span>
                </button>
                <button type="button" @click="activeType = 'FITOUT'; setUserTypeFilter('FITOUT')"
                    :class="activeType === 'FITOUT' ?
                        'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' :
                        'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                    class="flex-1 min-w-25 px-4 py-3 text-center text-sm font-medium transition-colors duration-200">
                    Fit Out <span id="countFITOUT" class="ml-1 text-xs text-gray-400"></span>
                </button>
            </nav>

            <div class="relative overflow-hidden p-2">
                <table id="usersTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                            <th class="px-4 py-3 text-left font-medium">Name</th>
                            <th class="px-4 py-3 text-left font-medium">Username</th>
                            <th class="px-4 py-3 text-left font-medium">Email</th>
                            <th class="px-4 py-3 text-left font-medium">User Type</th>
                            <th class="px-4 py-3 text-left font-medium">Site</th>
                            <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                            <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- COPY FROM MS_USER MODAL -->
        <div id="copyMsUserModal" class="tsModalBackdrop fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 opacity-0 backdrop-blur-sm transition-opacity duration-200">
            <div class="ts-modal-panel relative flex max-h-[90vh] w-full max-w-2xl scale-95 flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white opacity-0 shadow-2xl transition-all duration-200 dark:border-white/10 dark:bg-[#0f172a]">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 bg-gradient-to-r from-indigo-50/80 to-white px-6 py-4 dark:border-white/[0.06] dark:from-indigo-500/10 dark:to-transparent set-head">
                    <div class="flex items-start gap-3">
                        
                        <div>
                            <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-sliders"></i></span><span>Copy from ms_user<span class="set-hint"><span id="copyMsUserHint">Superadmin / Admin: people with the <b>ACCESSTS</b> role who aren't in tenancy yet.</span></span></span></h2>
                        </div>
                    </div>
                    <button type="button" class="tsModalClose flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/5 dark:hover:text-gray-200" data-modal="copyMsUserModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>

                <div class="space-y-3 border-b border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                    <div>
                        <p class="mb-1.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Create as <span class="text-red-500">*</span></p>
                        <input type="hidden" id="copyMsUserType" value="">
                        <div class="grid grid-cols-4 gap-2">
                            <button type="button" data-type="USER" class="copyTypeBtn rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-indigo-300 hover:bg-indigo-50/60 dark:border-white/10 dark:text-gray-300 dark:hover:bg-indigo-500/10">User</button>
                            <button type="button" data-type="SUPERADMIN" class="copyTypeBtn rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-indigo-300 hover:bg-indigo-50/60 dark:border-white/10 dark:text-gray-300 dark:hover:bg-indigo-500/10">Superadmin</button>
                            <button type="button" data-type="TENANTRELATION" class="copyTypeBtn rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-indigo-300 hover:bg-indigo-50/60 dark:border-white/10 dark:text-gray-300 dark:hover:bg-indigo-500/10">Tenant Relation</button>
                            <button type="button" data-type="FITOUT" class="copyTypeBtn rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-indigo-300 hover:bg-indigo-50/60 dark:border-white/10 dark:text-gray-300 dark:hover:bg-indigo-500/10">Fit Out</button>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="relative flex-1">
                            <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                            <input id="copyMsUserSearch" type="text" placeholder="Search name, username or email"
                                class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-3 text-sm text-gray-700 placeholder-gray-400 transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/15 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
                        </div>
                        <label class="flex shrink-0 cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                            <input id="copyMsUserAll" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"> Select all
                        </label>
                    </div>
                </div>

                <p class="border-b border-gray-100 bg-amber-50/60 px-6 py-2 text-[0.6875rem] leading-relaxed text-amber-800 dark:border-white/[0.06] dark:bg-amber-500/10 dark:text-amber-300">
                    <b>Auto-filled:</b> Site &amp; Company from origin company (AW&rarr;GC, EP&rarr;KK, GPS&rarr;PMB, PSA&rarr;PBM). Superadmin gets all sites. <b>Department</b>: Tenant Relation and Fit Out get their own; other types come from ms_user, else fill it in the User List (marked &ldquo;Fill department&rdquo;).
                </p>
                <div id="copyMsUserList" class="flex-1 space-y-1.5 overflow-y-auto bg-gray-50/50 px-4 py-3 text-sm dark:bg-transparent"></div>
                <div id="copyMsUserPager" class="hidden items-center justify-between gap-3 border-t border-gray-100 px-6 py-2.5 dark:border-white/[0.06]"></div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                    <span id="copyMsUserCount" class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-white/5 dark:text-gray-300">0 selected</span>
                    <div class="flex gap-2">
                        <button type="button" class="tsModalClose rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5" data-modal="copyMsUserModal">Cancel</button>
                        <button type="button" id="copyMsUserSubmit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 disabled:opacity-60"><i class="fas fa-copy text-xs"></i> Copy selected</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- USER MODAL -->
        <div id="userModal" class="tsModalBackdrop fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4 opacity-0 transition-opacity duration-200">
            <div class="ts-modal-panel relative flex max-h-[90vh] w-full max-w-2xl scale-95 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white opacity-0 shadow-xl transition-all duration-200 dark:border-white/10 dark:bg-[#0f172a]">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-white/[0.06]">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300"><i class="fas fa-user text-sm"></i></span>
                        <div>
                            <h2 id="userModalTitle" class="text-base font-semibold leading-tight text-gray-800 dark:text-gray-100">Add User</h2>
                            <p class="text-xs text-gray-400 dark:text-gray-500">System user account &amp; access</p>
                        </div>
                    </div>
                    <button type="button" class="tsModalClose flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/5 dark:hover:text-gray-200"
                        data-modal="userModal" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <form id="userForm" class="flex flex-1 flex-col overflow-hidden">
                    <input type="hidden" id="usr_id" name="id">
                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">

                        <section>
                            <p class="ts-sec">Profile</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="ts-label">Name <span class="text-red-500">*</span></label>
                                    <div class="ts-wrap"><i class="fas fa-user"></i><input type="text" id="usr_name" name="name" placeholder="e.g. John Doe" class="ts-field" required></div>
                                </div>
                                <div>
                                    <label class="ts-label">Company Name</label>
                                    <div class="ts-wrap"><i class="fas fa-building"></i><input type="text" id="usr_companyname" name="companyname" placeholder="e.g. PT Maju Jaya" class="ts-field"></div>
                                </div>
                            </div>
                        </section>

                        <section class="border-t border-gray-100 pt-5 dark:border-white/[0.06]">
                            <p class="ts-sec">Contact &amp; Login</p>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="ts-label">Email <span class="text-red-500">*</span></label>
                                    <div class="ts-wrap"><i class="fas fa-envelope"></i><input type="email" id="usr_email" name="email" placeholder="name@company.com" class="ts-field" required></div>
                                </div>
                                <div>
                                    <label class="ts-label">Phone</label>
                                    <div class="ts-wrap"><i class="fas fa-phone"></i><input type="text" id="usr_phone" name="phone" placeholder="e.g. 0812 3456 7890" class="ts-field"></div>
                                </div>
                                <div>
                                    <label class="ts-label">Username <span class="text-red-500">*</span></label>
                                    <div class="ts-wrap"><i class="fas fa-at"></i><input type="text" id="usr_username" name="username" autocomplete="off" placeholder="Login username" class="ts-field" required></div>
                                </div>
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between">
                                        <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Password <span id="usr_password_hint" class="text-xs font-normal text-gray-400"></span></label>
                                        <button type="button" id="usr_reset_password_btn" class="hidden text-xs font-medium text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300"><i class="fas fa-key"></i> Reset Password</button>
                                    </div>
                                    <div class="ts-wrap"><i class="fas fa-lock"></i><input type="password" id="usr_password" name="password" autocomplete="new-password" placeholder="Default password will be applied" class="ts-field"></div>
                                </div>
                            </div>
                            <p id="usr_password_note" class="mt-3 flex items-start gap-2 text-xs text-gray-500 dark:text-gray-400"><i class="fas fa-info-circle mt-0.5 text-gray-400"></i><span>New users are created with the default password and can change it after first login.</span></p>
                        </section>

                        <section class="border-t border-gray-100 pt-5 dark:border-white/[0.06]">
                            <p class="ts-sec">Access</p>
                            <div id="usr_access_grid" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="ts-label">User Type <span class="text-red-500">*</span></label>
                                    <select id="usr_usertype" name="usertype" class="w-full" required>
                                        <option value="">Select user type</option>
                                        <option value="SUPERADMIN">SUPERADMIN</option>
                                        <option value="TENANTRELATION">TENANT RELATION</option>
                                        <option value="USER">USER</option>
                                        <option value="FITOUT">FITOUT</option>
                                        <option value="TENANT">TENANT</option>
                                    </select>
                                    <label id="usr_admin_wrap" class="mt-2 hidden items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                        <input type="checkbox" id="usr_admin_flag" name="admin_flag" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>Is Admin <span class="text-xs text-gray-400">(sees every document of the site)</span></span>
                                    </label>
                                </div>
                                <div id="usr_departmentid_wrap">
                                    <label class="ts-label">Department</label>
                                    <select id="usr_departmentid" name="departmentid" class="w-full">
                                        <option value="">Select department</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="ts-label">Site</label>
                                    <div id="usr_site_single_wrap">
                                        <select id="usr_siteid" name="siteid" class="w-full">
                                            <option value="">Select site</option>
                                        </select>
                                    </div>
                                    <div id="usr_site_multi_wrap" class="hidden">
                                        <select id="usr_siteids" name="siteids[]" multiple class="w-full"></select>
                                        <p class="mt-1.5 text-xs text-gray-400">Superadmin can access multiple sites. The first one is the default.</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-100 px-6 py-3.5 dark:border-white/[0.06]">
                        <button type="button" class="tsModalClose rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5" data-modal="userModal">Cancel</button>
                        <button type="submit" id="userSaveBtn" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40"><i class="fas fa-save text-xs"></i> Save</button>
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
        /* Site filter in the header: same height / radius as the buttons next to it */
        #siteFilterWrap .select2-container { width: 100% !important; }
        #siteFilterWrap .select2-container--default .select2-selection--single { height: 40px; display: flex; align-items: center; border: 1px solid rgb(229 231 235); border-radius: .5rem; background: #fff; box-shadow: none; transition: border-color .15s, box-shadow .15s; }
        #siteFilterWrap .select2-container--default .select2-selection--single:hover { border-color: rgb(209 213 219); }
        #siteFilterWrap .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 2.25rem; padding-right: 2rem; font-size: .875rem; font-weight: 500; color: rgb(55 65 81); }
        #siteFilterWrap .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; right: .5rem; }
        #siteFilterWrap .select2-container--default.select2-container--focus .select2-selection--single,
        #siteFilterWrap .select2-container--default.select2-container--open .select2-selection--single { border-color: var(--color-sky-500, #6366f1); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #6366f1) 15%, transparent); }
        #siteFilterWrap .select2-dropdown { border: 1px solid rgb(229 231 235); border-radius: .5rem; box-shadow: 0 8px 20px -6px rgba(15, 23, 42, .15); overflow: hidden; margin-top: 4px; min-width: 14rem; }
        #siteFilterWrap .select2-container--default .select2-results__option { padding: .5rem .75rem; font-size: .875rem; }
        #siteFilterWrap .select2-container--default .select2-results__option--highlighted[aria-selected],
        #siteFilterWrap .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: color-mix(in srgb, var(--color-sky-500, #6366f1) 10%, white); color: var(--color-sky-800, #3730a3); }
        #siteFilterWrap .select2-container--default .select2-results__option[aria-selected="true"] { background: color-mix(in srgb, var(--color-sky-500, #6366f1) 10%, white); font-weight: 600; }
        html.dark #siteFilterWrap .select2-container--default .select2-selection--single { background: rgba(255, 255, 255, .05); border-color: rgba(255, 255, 255, .1); }
        html.dark #siteFilterWrap .select2-container--default .select2-selection--single .select2-selection__rendered { color: rgb(226 232 240); }
        html.dark #siteFilterWrap .select2-dropdown { background: #0f172a; border-color: rgba(255, 255, 255, .1); }
        html.dark #siteFilterWrap .select2-container--default .select2-results__option { color: #e5e7eb; }
        html.dark #siteFilterWrap .select2-container--default .select2-results__option--highlighted[aria-selected],
        html.dark #siteFilterWrap .select2-container--default .select2-results__option[aria-selected="true"] { background: var(--color-sky-700, #4338ca); color: #fff; }

        /* User modal: flat fields, one height (40px) and radius for inputs and select2 alike */
        #userModal .ts-sec { margin-bottom: .75rem; font-size: .6875rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: rgb(107 114 128); }
        #userModal .ts-label { display: block; margin-bottom: .375rem; font-size: .8125rem; font-weight: 500; color: rgb(55 65 81); }
        #userModal .ts-wrap { position: relative; }
        #userModal .ts-wrap > i { position: absolute; left: .875rem; top: 50%; transform: translateY(-50%); font-size: .8125rem; color: rgb(156 163 175); pointer-events: none; }
        #userModal .ts-field { width: 100%; height: 40px; padding: 0 .75rem 0 2.5rem; border: 1px solid rgb(229 231 235); border-radius: .5rem; background: #fff; font-size: .875rem; color: rgb(17 24 39); transition: border-color .15s, box-shadow .15s; }
        #userModal .ts-field::placeholder { color: rgb(156 163 175); }
        #userModal .ts-field:hover { border-color: rgb(209 213 219); }
        #userModal .ts-field:focus { outline: none; border-color: var(--color-sky-500, #6366f1); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #6366f1) 15%, transparent); }
        #userModal .ts-field:disabled, #userModal .ts-field:read-only { background: rgb(243 244 246); color: rgb(107 114 128); cursor: not-allowed; }

        #userModal .select2-container { width: 100% !important; }
        #userModal .select2-container--default .select2-selection--single,
        #userModal .select2-container--default .select2-selection--multiple { border: 1px solid rgb(229 231 235); border-radius: .5rem; background: #fff; box-shadow: none; transition: border-color .15s, box-shadow .15s; }
        #userModal .select2-container--default .select2-selection--single { height: 40px; display: flex; align-items: center; }
        #userModal .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: .75rem; padding-right: 2rem; color: rgb(17 24 39); font-size: .875rem; }
        #userModal .select2-container--default .select2-selection--single .select2-selection__placeholder { color: rgb(156 163 175); }
        #userModal .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; right: .5rem; }
        #userModal .select2-container--default .select2-selection--single .select2-selection__clear { margin-right: .25rem; color: rgb(156 163 175); }
        #userModal .select2-container--default .select2-selection--multiple { min-height: 40px; padding: 3px 6px; }
        #userModal .select2-container--default .select2-selection--multiple .select2-selection__rendered { display: flex; flex-wrap: wrap; gap: 4px; padding: 0; }
        #userModal .select2-container--default .select2-selection--multiple .select2-selection__choice { display: inline-flex; flex-direction: row-reverse; align-items: center; gap: 4px; margin: 0; padding: 2px 8px; border: 1px solid color-mix(in srgb, var(--color-sky-500, #6366f1) 25%, white); border-radius: 9999px; background: color-mix(in srgb, var(--color-sky-500, #6366f1) 8%, white); color: var(--color-sky-800, #3730a3); font-size: .75rem; line-height: 1.25rem; }
        #userModal .select2-container--default .select2-selection--multiple .select2-selection__choice__remove { position: static; border: 0; padding: 0; margin: 0; background: none; color: var(--color-sky-500, #6366f1); font-weight: 600; }
        #userModal .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field { margin: 0; height: 28px; font-size: .875rem; }
        #userModal .select2-container--default.select2-container--focus .select2-selection--single,
        #userModal .select2-container--default.select2-container--open .select2-selection--single,
        #userModal .select2-container--default.select2-container--focus .select2-selection--multiple,
        #userModal .select2-container--default.select2-container--open .select2-selection--multiple { border-color: var(--color-sky-500, #6366f1); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #6366f1) 15%, transparent); }
        #userModal .select2-container--default.select2-container--disabled .select2-selection--single { background: rgb(243 244 246); cursor: not-allowed; }
        #userModal .select2-dropdown { border: 1px solid rgb(229 231 235); border-radius: .5rem; box-shadow: 0 8px 20px -6px rgba(15, 23, 42, .15); overflow: hidden; }
        #userModal .select2-container--default .select2-results__option { padding: .5rem .75rem; font-size: .875rem; }
        #userModal .select2-container--default .select2-results__option--highlighted[aria-selected],
        #userModal .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: color-mix(in srgb, var(--color-sky-500, #6366f1) 10%, white); color: var(--color-sky-800, #3730a3); }
        #userModal .select2-container--default .select2-results__option[aria-selected="true"],
        #userModal .select2-container--default .select2-results__option--selected { background: color-mix(in srgb, var(--color-sky-500, #6366f1) 10%, white); font-weight: 600; }

        html.dark #userModal .ts-sec { color: rgb(156 163 175); }
        html.dark #userModal .ts-label { color: rgb(229 231 235); }
        html.dark #userModal .ts-field,
        html.dark #userModal .select2-container--default .select2-selection--single,
        html.dark #userModal .select2-container--default .select2-selection--multiple { background: rgba(255, 255, 255, .05); border-color: rgba(255, 255, 255, .1); color: #fff; }
        html.dark #userModal .select2-container--default .select2-selection--single .select2-selection__rendered { color: rgb(226 232 240); }
        html.dark #userModal .select2-dropdown { background: #0f172a; border-color: rgba(255, 255, 255, .1); }
        html.dark #userModal .select2-container--default .select2-results__option { color: #e5e7eb; }
        html.dark #userModal .select2-container--default .select2-results__option--highlighted[aria-selected],
        html.dark #userModal .select2-container--default .select2-results__option[aria-selected="true"] { background: var(--color-sky-700, #4338ca); color: #fff; }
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

        // Declared at top level (not inside $(document).ready) because Alpine's @click
        // expressions only resolve against the global scope — a function scoped inside the
        // ready callback is invisible to Alpine and the click silently no-ops.
        let userTable;
        let activeUserTypeFilter = 'SUPERADMIN';
        let activeSiteFilter = 'ALL';

        function setUserTypeFilter(type) {
            activeUserTypeFilter = type;
            if (userTable) userTable.draw();
        }

        function rowHasSite(row, siteid) {
            return row.siteid === siteid || (Array.isArray(row.sites) && row.sites.includes(siteid));
        }

        function updateTotalUsers() {
            let rows = (userTable && userTable.ajax.json() || {}).data || [];
            let total = rows.filter(function(row) {
                return row.usertype !== 'TENANT' && (activeSiteFilter === 'ALL' || rowHasSite(row, activeSiteFilter));
            }).length;
            $('#totalUsers').text(total.toLocaleString());
        }

        function setSiteFilter(siteid) {
            activeSiteFilter = siteid;
            if (userTable) { userTable.draw(); updateTotalUsers(); }
        }

        $(document).ready(function() {

            // ---- Copy from ms_user ----
            let msUserTimer = null;
            function escHtml(s) { return $('<div>').text(s ?? '').html(); }
            const MS_PER_PAGE = 10;
            let msRows = [];          // filtered result from the server
            let msPage = 1;
            const msSel = new Set();  // selected usernames, kept across pages and searches
            function updateCopyCount() {
                const n = msSel.size;
                $('#copyMsUserCount').text(n + ' selected')
                    .toggleClass('bg-indigo-50 text-indigo-700', n > 0)
                    .toggleClass('bg-gray-100 text-gray-600', n === 0);
                const selectable = msRows.filter(r => !r.problem);
                $('#copyMsUserAll').prop('checked', selectable.length > 0 && selectable.every(r => msSel.has(r.username)));
            }
            function setCopyType(type) {
                $('#copyMsUserType').val(type);
                $('.copyTypeBtn').each(function() {
                    const on = $(this).data('type') === type;
                    $(this).toggleClass('border-indigo-500 bg-indigo-50 text-indigo-700 ring-2 ring-indigo-500/20', on)
                           .toggleClass('border-gray-200 text-gray-600', !on);
                });
            }
            function initials(name) {
                const p = String(name || '?').trim().split(/\s+/);
                return ((p[0] || '')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
            }
            function renderMsPage() {
                const totalPages = Math.max(1, Math.ceil(msRows.length / MS_PER_PAGE));
                msPage = Math.min(Math.max(1, msPage), totalPages);

                if (!msRows.length) {
                    $('#copyMsUserList').html('<div class="py-12 text-center text-gray-400"><i class="fas fa-check-circle mb-2 text-2xl text-emerald-400"></i><p>Nobody left to copy.</p></div>');
                    $('#copyMsUserPager').addClass('hidden').removeClass('flex');
                    updateCopyCount();
                    return;
                }

                const start = (msPage - 1) * MS_PER_PAGE;
                $('#copyMsUserList').html(msRows.slice(start, start + MS_PER_PAGE).map(r => `
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 transition hover:border-indigo-300 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50/70 dark:border-white/10 dark:bg-white/[0.03] dark:has-[:checked]:bg-indigo-500/10 ${r.problem ? 'cursor-not-allowed opacity-50' : ''}">
                        <input type="checkbox" class="msUserChk h-4 w-4 shrink-0 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" value="${escHtml(r.username)}" ${r.problem ? 'disabled' : ''} ${msSel.has(r.username) ? 'checked' : ''}>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">${escHtml(initials(r.name))}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-gray-800 dark:text-gray-100">${escHtml(r.name)}</span>
                            <span class="block truncate text-xs text-gray-500 dark:text-gray-400">${escHtml(r.username)} &middot; ${escHtml(r.email)}</span>
                        </span>
                        ${r.problem ? `<span class="shrink-0 rounded-full bg-red-50 px-2 py-0.5 text-[0.6875rem] font-medium text-red-600 dark:bg-red-500/10 dark:text-red-400">${escHtml(r.problem)}</span>` : ''}
                    </label>`).join(''));
                $('#copyMsUserList').scrollTop(0);

                // pager: first, last, and a window around the current page
                const pages = [];
                for (let p = 1; p <= totalPages; p++) {
                    if (p === 1 || p === totalPages || Math.abs(p - msPage) <= 1) pages.push(p);
                    else if (pages[pages.length - 1] !== '...') pages.push('...');
                }
                const btn = 'msPageBtn min-w-8 rounded-lg border px-2.5 py-1 text-xs font-medium transition';
                const idle = 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5';
                const on = 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300';
                $('#copyMsUserPager').removeClass('hidden').addClass('flex').html(`
                    <span class="text-xs text-gray-500 dark:text-gray-400">${start + 1}&ndash;${Math.min(start + MS_PER_PAGE, msRows.length)} of ${msRows.length}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" class="${btn} ${idle} disabled:opacity-40" data-page="${msPage - 1}" ${msPage === 1 ? 'disabled' : ''}><i class="fas fa-chevron-left text-[0.625rem]"></i></button>
                        ${pages.map(p => p === '...'
                            ? '<span class="px-1 text-xs text-gray-400">&hellip;</span>'
                            : `<button type="button" class="${btn} ${p === msPage ? on : idle}" data-page="${p}">${p}</button>`).join('')}
                        <button type="button" class="${btn} ${idle} disabled:opacity-40" data-page="${msPage + 1}" ${msPage === totalPages ? 'disabled' : ''}><i class="fas fa-chevron-right text-[0.625rem]"></i></button>
                    </div>`);
                updateCopyCount();
            }
            function loadMsUsers() {
                const q = $('#copyMsUserSearch').val();
                const type = $('#copyMsUserType').val();
                $('#copyMsUserList').html('<p class="py-10 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</p>');
                $('#copyMsUserPager').addClass('hidden').removeClass('flex');
                $('#copyMsUserHint').html({
                    USER: 'User: <b>any active ms_user</b> who isn\'t in tenancy yet.',
                    TENANTRELATION: 'Tenant Relation: active ms_user in a <b>Tenant Relation department</b> who isn\'t in tenancy yet.',
                    FITOUT: 'Fit Out: active ms_user in a <b>Fit Out department</b> who isn\'t in tenancy yet.'
                }[type] || 'Superadmin: people with the <b>ACCESSTS</b> role who aren\'t in tenancy yet.');
                $.get("{{ route('tenancy.user.ms-users') }}", { q: q, usertype: type }, function(res) {
                    msRows = res.data || [];
                    msPage = 1;
                    renderMsPage();
                }).fail(function() { toastError('Gagal mengambil data ms_user'); });
            }
            $(document).on('click', '.msPageBtn', function() {
                if ($(this).prop('disabled')) return;
                msPage = parseInt($(this).data('page'), 10);
                renderMsPage();
            });
            $(document).on('click', '.copyTypeBtn', function() {
                const was = $('#copyMsUserType').val();
                setCopyType($(this).data('type'));
                if (was !== $(this).data('type')) { msSel.clear(); loadMsUsers(); } // every type has its own list
            });

            $('#copyMsUserBtn').on('click', function() {
                $('#copyMsUserSearch').val('');
                msSel.clear();
                setCopyType('');
                tsOpenModal('copyMsUserModal');
                loadMsUsers();
            });
            $('#copyMsUserSearch').on('input', function() {
                clearTimeout(msUserTimer);
                msUserTimer = setTimeout(loadMsUsers, 300);
            });
            // "Select all" covers every selectable person in the current result, across all pages.
            $('#copyMsUserAll').on('change', function() {
                const on = this.checked;
                msRows.filter(r => !r.problem).forEach(r => on ? msSel.add(r.username) : msSel.delete(r.username));
                renderMsPage();
            });
            $(document).on('change', '.msUserChk', function() {
                this.checked ? msSel.add(this.value) : msSel.delete(this.value);
                updateCopyCount();
            });

            $('#copyMsUserSubmit').on('click', function() {
                const usernames = Array.from(msSel);
                if (!usernames.length) return toastError('Select at least one user');
                const usertype = $('#copyMsUserType').val();
                if (!usertype) return toastError('Select a User Type (Superadmin or Admin)');
                const $btn = $(this).prop('disabled', true);
                $.ajax({
                    url: "{{ route('tenancy.user.copy-from-ms-user') }}",
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { usernames: usernames, usertype: usertype },
                    success: function(res) {
                        tsCloseModal('copyMsUserModal');
                        userTable.ajax.reload();
                        const skipped = res.skipped || [];
                        Swal.fire({
                            icon: skipped.length ? 'warning' : 'success',
                            title: `${res.created.length} copied` + (skipped.length ? `, ${skipped.length} skipped` : ''),
                            width: 600,
                            html: (skipped.length ? '<p class="mb-2 text-left"><b>Skipped</b></p><div class="text-left text-sm">' + skipped.map(s => `${escHtml(s.username)}: ${escHtml(s.reason)}`).join('<br>') + '</div><br>' : '')
                                + ((res.needs || []).length
                                    ? '<p class="mb-2 text-left"><b>Still to fill in (User List)</b></p><div class="text-left text-sm" style="max-height:220px;overflow:auto">'
                                        + res.needs.map(n => `${escHtml(n.username)}: <b>${escHtml(n.todo.join(', '))}</b>` + (n.todo.length > 1 ? ` <span style="color:#9ca3af">(origin company ${escHtml(n.origin || 'empty')} has no site mapping)</span>` : '')).join('<br>')
                                        + '</div>'
                                    : ''),
                        });
                    },
                    error: function(xhr) { toastError(xhr.responseJSON?.message || 'Gagal copy user'); },
                    complete: function() { $btn.prop('disabled', false); },
                });
            });

            $(document).on('click', '.tsModalClose', function() {
                tsCloseModal($(this).data('modal'));
            });

            // Reads the row's raw JSON (usertype/siteid) rather than rendered column text/index,
            // so it can't be thrown off by column order or the Actions column's HTML render.
            $.fn.dataTable.ext.search.push(function(settings, searchData, dataIndex) {
                if (settings.nTable.id !== 'usersTable') return true;

                let row = userTable.row(dataIndex).data();
                if (!row) return true;

                if (activeUserTypeFilter !== 'ALL' && row.usertype !== activeUserTypeFilter) return false;
                if (activeSiteFilter !== 'ALL' && !rowHasSite(row, activeSiteFilter)) return false;
                return true;
            });

            function updateUserTypeCounts(rows) {
                let counts = { SUPERADMIN: 0, TENANTRELATION: 0, USER: 0, FITOUT: 0, TENANT: 0 };
                rows.forEach(function(row) {
                    if (Object.prototype.hasOwnProperty.call(counts, row.usertype)) counts[row.usertype]++;
                });
                Object.keys(counts).forEach(function(type) {
                    $('#count' + type).text(counts[type] ? `(${counts[type]})` : '');
                });
            }


            userTable = $('#usersTable').DataTable({
                ajax: "{{ route('tenancy.user.json') }}",
                processing: true,
                serverSide: false,
                order: [],
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                columns: [
                    { data: 'id', orderable: false, searchable: false, className: 'text-center',
                      render: (data, type, row) => type === 'display' ? `<label class="switch"><input type="checkbox" class="toggleUserStatus" data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}><span class="slider round"></span></label>` : row.status },
                    { data: 'name', render: function(d, t, row) {
                        if (t !== 'display' || row.departmentid) return d;
                        return `${escHtml(d)} <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[0.6875rem] font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-400" title="Department is empty - edit this user and fill it in"><i class="fas fa-exclamation-circle text-[0.625rem]"></i>Fill department</span>`;
                    } },
                    { data: 'username' },
                    { data: 'email' },
                    { data: 'usertype', render: d => d ?? '-' },
                    { data: 'siteid', render: (d, t, row) => (row.sites && row.sites.length > 1) ? row.sites.join(', ') : (d ?? '-') },
                    { data: 'status', render: statusBadge },
                    { data: 'id', orderable: false, searchable: false, className: 'text-right',
                      render: (data, type, row) => window.tsRowMenu([{ cls: 'viewUserBtn', icon: 'fa-eye', label: 'View', attrs: `data-id="${data}"` }, { cls: 'editUserBtn', icon: 'fa-edit', label: 'Edit', attrs: `data-id="${data}"` }, { cls: 'resetPasswordBtn', icon: 'fa-key', label: 'Reset Password', attrs: `data-id="${data}"` }, { cls: 'deleteUserBtn', icon: 'fa-trash', label: 'Delete', attrs: `data-id="${data}" data-username="${escHtml(row.username)}"`, tone: 'danger' }]) }
                ]
            });

            userTable.on('xhr', function() {
                updateTotalUsers();
                updateUserTypeCounts(userTable.ajax.json().data || []);
            });

            $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                let $filter = $('#filterSiteId');
                (res.data || []).forEach(function(site) {
                    $filter.append(`<option value="${site.siteid}">${site.sitename} (${site.siteid})</option>`);
                });
                $filter.select2({ width: '100%', dropdownParent: $('#siteFilterWrap'), minimumResultsForSearch: Infinity });
            });

            $('#filterSiteId').on('change', function() {
                setSiteFilter($(this).val());
            });

            $('#usr_usertype').select2({
                width: '100%',
                dropdownParent: $('#userModal'),
                placeholder: 'Select user type',
                allowClear: true,
            });

            $('#usr_siteid').select2({
                width: '100%',
                dropdownParent: $('#userModal'),
                placeholder: 'Select site',
                allowClear: true,
            });

            $('#usr_siteids').select2({
                width: '100%',
                dropdownParent: $('#userModal'),
                placeholder: 'Select sites',
                closeOnSelect: false,
            });

            $('#usr_departmentid').select2({
                width: '100%',
                dropdownParent: $('#userModal'),
                placeholder: 'Select department',
                allowClear: true,
            });

            function toggleTenantOnlyFields() {
                let isTenant = $('#usr_usertype').val() === 'TENANT';
                $('#usr_departmentid_wrap').toggleClass('hidden', isTenant);
                let hasAdmin = ['TENANTRELATION', 'FITOUT'].includes($('#usr_usertype').val());
                $('#usr_admin_wrap').toggleClass('hidden', !hasAdmin).toggleClass('flex', hasAdmin);
                lockDepartment();
            }

            // Tenant Relation / Fit Out always belong to their own department (the server forces it too)
            function lockDepartment() {
                const fixed = @json(\App\Models\Tenancy\TsUser::TYPE_DEPARTMENTS)[$('#usr_usertype').val()];
                const $dept = $('#usr_departmentid');
                if (fixed) {
                    if (!$dept.find(`option[value="${fixed}"]`).length) $dept.append(new Option(fixed, fixed));
                    $dept.val(fixed);
                }
                $dept.prop('disabled', !!fixed || !!$('#userForm').data('ro')).trigger('change');
            }

            function toggleSiteMode() {
                let multi = $('#usr_usertype').val() === 'SUPERADMIN';
                let readOnly = !!$('#userForm').data('ro');
                $('#usr_site_single_wrap').toggleClass('hidden', multi);
                $('#usr_site_multi_wrap').toggleClass('hidden', !multi);
                $('#usr_siteid').prop('disabled', multi || readOnly);
                $('#usr_siteids').prop('disabled', !multi || readOnly);
            }

            $('#usr_usertype').on('change', function() { toggleTenantOnlyFields(); toggleSiteMode(); });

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

            function loadSiteMultiOptions(selectedIds) {
                return $.get("{{ route('tenancy.master.sites.options') }}", function(res) {
                    let $m = $('#usr_siteids').empty();
                    (res.data || []).forEach(function(site) {
                        $m.append(`<option value="${site.siteid}">${site.sitename} (${site.siteid})</option>`);
                    });
                    $m.val(selectedIds || []).trigger('change');
                });
            }

            function loadDepartmentOptions($select, selectedId, siteid) {
                return $.get("{{ route('tenancy.organization.departments.options') }}", { siteid: siteid || '' }, function(res) {
                    $select.find('option:not(:first)').remove();
                    const seen = new Set(), depts = (res.data || []).filter(d => !seen.has(d.departmentid) && seen.add(d.departmentid)); // one row per doctype in msdepartment
                    depts.forEach(function(dept) {
                        $select.append(`<option value="${dept.departmentid}">${dept.departmentname} (${dept.departmentid})</option>`);
                    });
                    tsAutoSelect($select, selectedId, depts.map(d => d.departmentid));
                    $select.trigger('change');
                    if ($select.is('#usr_departmentid')) lockDepartment();
                });
            }

            // Only reacts to genuine user picks/clears (select2:select / select2:clear), never to the
            // programmatic .trigger('change') calls used elsewhere to refresh select2's disabled state
            // or to auto-select a single option — otherwise this would wipe out the department that
            // openUserModal() just pre-selected for an existing user.
            $('#usr_siteid').on('select2:select select2:clear', function() {
                loadDepartmentOptions($('#usr_departmentid'), null, $(this).val());
            });

            // Department follows the primary (first) site.
            $('#usr_siteids').on('select2:select select2:unselect', function() {
                loadDepartmentOptions($('#usr_departmentid'), null, ($(this).val() || [])[0]);
            });

            function openUserModal(mode, data) {
                let readOnly = mode === 'view';
                $('#userForm').data('ro', readOnly);
                $('#userForm')[0].reset();
                $('#usr_id').val('');
                $('#userModalTitle').text(mode === 'add' ? 'Add User' : (mode === 'view' ? 'View User' : 'Edit User'));
                $('#userForm input, #userForm select').prop('disabled', readOnly);
                $('#usr_usertype, #usr_siteid, #usr_siteids, #usr_departmentid').prop('disabled', readOnly).trigger('change');
                $('#userSaveBtn').toggle(!readOnly);
                $('#usr_password').prop('required', false).prop('readonly', mode === 'add').attr('placeholder', mode === 'add' ? 'Default password will be applied' : 'Leave blank to keep current password');
                $('#usr_password_note').toggleClass('hidden', mode !== 'add');
                $('#usr_password_hint').text('');
                $('#usr_reset_password_btn').toggleClass('hidden', mode !== 'edit').data('id', data ? data.id : null);

                $('#usr_departmentid').find('option:not(:first)').remove().end().val('').trigger('change');

                let isSuper = !!data && data.usertype === 'SUPERADMIN';
                let multiIds = isSuper ? ((data.siteids && data.siteids.length) ? data.siteids : (data.siteid ? [data.siteid] : [])) : [];
                $.when(loadSiteOptions($('#usr_siteid'), data ? data.siteid : null), loadSiteMultiOptions(multiIds)).done(function() {
                    loadDepartmentOptions($('#usr_departmentid'), data ? data.departmentid : null, isSuper ? multiIds[0] : $('#usr_siteid').val());
                    toggleSiteMode();
                });

                if (data) {
                    $('#usr_id').val(data.id);
                    $('#usr_name').val(data.name);
                    $('#usr_companyname').val(data.companyname);
                    $('#usr_email').val(data.email);
                    $('#usr_phone').val(data.phone);
                    $('#usr_username').val(data.username);
                    $('#usr_usertype').val(data.usertype).trigger('change');
                    $('#usr_admin_flag').prop('checked', Number(data.is_admin) === 2);
                }

                toggleSiteMode();
                tsOpenModal('userModal');
            }

            $('#addUserBtn').click(function() {
                openUserModal('add', null);
            });

            $(document).on('click', '.viewUserBtn, .editUserBtn', function() {
                let id = $(this).data('id');
                let mode = $(this).hasClass('viewUserBtn') ? 'view' : 'edit';

                showLoading();
                $.get(`/tenancy/user/${id}/edit`, function(d) {
                    hideLoading();
                    openUserModal(mode, d);
                }).fail(function(xhr) {
                    hideLoading();
                    toastError('Gagal mengambil data user');
                    console.error(xhr.responseText);
                });
            });

            $('#userForm').submit(function(e) {
                e.preventDefault();
                let id = $('#usr_id').val();
                let url = id ? `/tenancy/user/${id}` : "{{ route('tenancy.user.store') }}";
                let formData = new FormData(document.getElementById('userForm'));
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
                        tsCloseModal('userModal');
                        userTable.ajax.reload(null, false);
                        toastSuccess('User saved successfully');
                    },
                    error: function(xhr) {
                        hideLoading();
                        toastError(xhr.responseJSON?.message || 'Gagal menyimpan user');
                        console.error(xhr.responseText);
                    }
                });
            });

            $(document).on('change', '.toggleUserStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';
                $.ajax({
                    url: `/tenancy/user/${id}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: newStatus },
                    success: function() { userTable.ajax.reload(null, false); }
                });
            });

            function resetUserPassword(id) {
                if (!id) return;

                Swal.fire({
                    icon: 'warning',
                    title: 'Reset Password?',
                    text: 'Password will be reset to the default password.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, reset it',
                    confirmButtonColor: 'var(--color-sky-700, #3193da)',
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    showLoading();
                    $.ajax({
                        url: `/tenancy/user/${id}/reset-password`,
                        type: 'PUT',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function() {
                            hideLoading();
                            toastSuccess('Password has been reset successfully');
                        },
                        error: function(xhr) {
                            hideLoading();
                            toastError(xhr.responseJSON?.message || 'Gagal mereset password');
                            console.error(xhr.responseText);
                        }
                    });
                });
            }

            $('#usr_reset_password_btn').on('click', function() {
                resetUserPassword($(this).data('id'));
            });

            $(document).on('click', '.resetPasswordBtn', function() {
                resetUserPassword($(this).data('id'));
            });

            $(document).on('click', '.deleteUserBtn', function() {
                const id = $(this).data('id'), username = $(this).data('username');
                Swal.fire({
                    icon: 'warning',
                    title: 'Delete permanently?',
                    html: `<b>${escHtml(username)}</b> will be removed from tenancy and cannot be restored. The ms_user account is not affected.`,
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    confirmButtonColor: '#dc2626',
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: `/tenancy/user/${id}`,
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function() { userTable.ajax.reload(null, false); toastSuccess('User deleted'); },
                        error: function(xhr) { toastError(xhr.responseJSON?.message || 'Gagal menghapus user'); }
                    });
                });
            });

            $('#syncMsUserBtn').on('click', function() {
                const $btn = $(this).prop('disabled', true);
                $.getJSON("{{ route('tenancy.user.sync-preview') }}").done(function(res) {
                    const rows = res.data || [];
                    const cands = res.candidates || [];
                    const info = res.info || {};
                    const byId = {};
                    rows.forEach(r => byId[r.id] = r);
                    const valid = new Set(cands.map(c => c.username.toLowerCase()));
                    const okName = (r, v) => { v = (v || '').trim().toLowerCase(); return !!v && (valid.has(v) || (r.matched && v === r.old.toLowerCase())); };
                    const proposed = (r, uname) => {
                        const i = info[(uname || '').trim().toLowerCase()];
                        return i ? (r.usertype === 'SUPERADMIN' ? i.a : [i.p]) : null;
                    };
                    const siteHtml = (r, uname) => {
                        const p = proposed(r, uname);
                        if (!p) return '<span class="text-xs text-gray-300">no company site</span>';
                        const cur = r.cur || [];
                        if (cur.join() === p.join()) return `<span class="inline-flex items-center gap-1 text-xs text-gray-400"><i class="fas fa-check text-[0.625rem] text-emerald-500"></i>${escHtml(p.join(', '))}</span>`;
                        return `<span class="inline-flex flex-wrap items-center gap-1 text-xs"><span class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-500">${escHtml(cur.join(', ') || 'none')}</span><i class="fas fa-arrow-right text-[0.5625rem] text-gray-300"></i><span class="rounded bg-emerald-50 px-1.5 py-0.5 font-medium text-emerald-700">${escHtml(p.join(', '))}</span></span>`;
                    };
                    const siteChanged = (r, uname) => { const p = proposed(r, uname); return !!p && (r.cur || []).join() !== p.join(); };
                    const initial = r => (r.name || '?').trim().charAt(0).toUpperCase();
                    const rowHtml = r => {
                        const start = r.new || '';
                        const on = !!start && (!r.matched || siteChanged(r, start) || !!r.dept || !!r.name_new);
                        return `<div class="syncRow flex items-center gap-3 border-b border-gray-100 px-3 py-3" data-id="${r.id}" data-q="${escHtml((r.name + ' ' + r.old + ' ' + (r.new || '')).toLowerCase())}">
                            <input type="checkbox" class="syncPick h-4 w-4 shrink-0 rounded border-gray-300" ${on ? 'checked' : ''}>
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-500">${escHtml(initial(r))}</span>
                            <div class="min-w-0 flex-1 text-left">
                                <div class="truncate text-sm font-medium text-gray-800">${escHtml(r.name)} <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[0.625rem] font-medium uppercase tracking-wide text-gray-500">${escHtml(r.usertype)}</span></div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500"><span>${escHtml(r.old)}</span>${r.matched ? '' : `<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[0.6875rem] font-medium text-amber-700">${escHtml(r.problem || 'not in ms_user')}</span>`}</div>
                            </div>
                            <div class="w-40 shrink-0 space-y-1 text-left"><div class="syncSite">${siteHtml(r, start)}</div>${r.dept ? `<div class="text-xs text-gray-500">Dept <span class="rounded bg-emerald-50 px-1.5 py-0.5 font-medium text-emerald-700">${escHtml(r.dept)}</span></div>` : ''}${r.name_new ? `<div class="text-xs text-gray-500" title="Name from ms_user">Name <span class="rounded bg-emerald-50 px-1.5 py-0.5 font-medium text-emerald-700">${escHtml(r.name_new)}</span></div>` : ''}</div>
                            <div class="relative w-56 shrink-0"><i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-300"></i>
                                <input type="text" class="syncNew h-9 w-full rounded-lg border border-gray-200 bg-white pl-8 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15" placeholder="Search name, username, email" value="${escHtml(start)}" autocomplete="off"></div>
                        </div>`;
                    };
                    const chip = (n, t, cls) => `<span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium ${cls}"><b>${n}</b> ${t}</span>`;
                    const needName = rows.filter(r => !r.matched).length;
                    Swal.fire({
                        title: 'Sync with ms_user',
                        width: 920,
                        showCancelButton: true,
                        confirmButtonText: 'Apply selected',
                        confirmButtonColor: 'var(--color-sky-700, #4f46e5)',
                        html: `<div class="mb-3 flex flex-wrap items-center gap-2 text-left">
                                ${chip(needName, 'need a username', 'bg-amber-50 text-amber-700')}
                                ${chip(rows.length - needName, 'site / department / name to update', 'bg-sky-50 text-sky-700')}
                                ${chip(res.already_ok, 'up to date', 'bg-gray-100 text-gray-500')}
                            </div>`
                            + (rows.length ? `<div class="mb-2 flex items-center gap-3">
                                    <label class="flex items-center gap-2 text-sm text-gray-500"><input type="checkbox" id="syncAll" class="h-4 w-4 rounded border-gray-300"> Select all</label>
                                    <div class="relative ml-auto w-64"><i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-300"></i>
                                        <input type="text" id="syncFilter" class="h-9 w-full rounded-lg border border-gray-200 pl-8 pr-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15" placeholder="Filter this list"></div>
                                </div>
                                <div id="syncList" class="overflow-y-auto rounded-lg border border-gray-200" style="max-height:380px">${rows.map(rowHtml).join('')}</div>`
                                : '<p class="py-8 text-sm text-gray-400">Everything is up to date.</p>')
                            + `<div class="mt-3 space-y-2 text-left text-sm text-gray-600">
                                <label class="flex items-start gap-2"><input type="checkbox" id="syncName" class="mt-0.5 h-4 w-4 rounded border-gray-300" checked><span>Update name from ms_user <span class="block text-xs text-gray-400">Replaces the tenancy name with the ms_user name, so the spelling and letter case match.</span></span></label>
                                <label class="flex items-start gap-2"><input type="checkbox" id="syncSite" class="mt-0.5 h-4 w-4 rounded border-gray-300" checked><span>Update site from the user's company <span class="block text-xs text-gray-400">Companies come from ms_user, sites from Master Site. Superadmin gets every site of their companies; other types get one site.</span></span></label>
                                <label class="flex items-start gap-2"><input type="checkbox" id="syncPwd" class="mt-0.5 h-4 w-4 rounded border-gray-300"><span>Also copy the ms_user password <span class="block text-xs text-amber-600">Only for rows whose username changes. Stores the ms_user password hash in the tenancy database.</span></span></label>
                            </div>`,
                        willClose: () => { $('#syncDrop').remove(); },
                        didOpen: () => {
                            const $drop = $('<div id="syncDrop" class="max-h-72 overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-lg" style="position:fixed;z-index:2147483647;display:none;width:320px"></div>').appendTo('body');
                            let $cur = null, shown = [], hi = 0;
                            const paint = () => {
                                $drop.html(shown.length ? shown.map((c, i) => `<div class="syncOpt cursor-pointer rounded-md px-3 py-2 ${i === hi ? 'bg-indigo-50' : ''}" data-i="${i}">
                                        <div class="truncate text-sm font-medium text-gray-800">${escHtml(c.name || c.username)}</div>
                                        <div class="truncate text-xs text-gray-500">${escHtml(c.username)}${c.email ? ' &middot; ' + escHtml(c.email) : ''}</div></div>`).join('')
                                    : '<div class="px-3 py-3 text-sm text-gray-400">No ms_user found</div>');
                                const el = $drop.find('.syncOpt').get(hi); if (el) el.scrollIntoView({ block: 'nearest' });
                            };
                            const place = () => {
                                const r = $cur[0].getBoundingClientRect(), h = Math.min(288, $drop.outerHeight() || 288);
                                const below = window.innerHeight - r.bottom > h + 12;
                                $drop.css({ left: Math.max(8, r.right - 320), top: below ? r.bottom + 4 : Math.max(8, r.top - h - 4) });
                            };
                            const open = () => {
                                const q = $cur.val().trim().toLowerCase();
                                shown = cands.filter(c => !q || c.username.toLowerCase().includes(q) || (c.name || '').toLowerCase().includes(q) || (c.email || '').toLowerCase().includes(q)).slice(0, 50);
                                hi = 0; $drop.show(); paint(); place();
                            };
                            const refresh = $row => {
                                const r = byId[$row.data('id')], v = $row.find('.syncNew').val();
                                const ok = okName(r, v);
                                $row.find('.syncNew').toggleClass('border-red-300', v.trim() !== '' && !ok);
                                $row.find('.syncSite').html(ok ? siteHtml(r, v) : '');
                                $row.find('.syncPick').prop('checked', ok && (!r.matched || v.trim().toLowerCase() !== r.old.toLowerCase() || siteChanged(r, v) || !!r.dept || (!!r.name_new && $('#syncName').is(':checked'))));
                            };
                            const pick = i => { if (!shown[i]) return; $cur.val(shown[i].username); refresh($cur.closest('.syncRow')); $drop.hide(); };
                            $('#syncList').on('focusin', '.syncNew', function() { $cur = $(this); open(); })
                                .on('input', '.syncNew', function() { $cur = $(this); open(); refresh($(this).closest('.syncRow')); })
                                .on('keydown', '.syncNew', function(e) {
                                    if (!$drop.is(':visible')) { if (e.key === 'ArrowDown') { $cur = $(this); open(); } return; }
                                    if (e.key === 'ArrowDown') { hi = Math.min(shown.length - 1, hi + 1); paint(); e.preventDefault(); }
                                    else if (e.key === 'ArrowUp') { hi = Math.max(0, hi - 1); paint(); e.preventDefault(); }
                                    else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); pick(hi); }
                                    else if (e.key === 'Escape' || e.key === 'Tab') { $drop.hide(); }
                                })
                                .on('focusout', '.syncNew', () => setTimeout(() => { if (!$drop.is(':hover')) $drop.hide(); }, 120))
                                .on('scroll', () => $drop.hide());
                            $('#syncList').on('scroll', () => $drop.hide());
                            $drop.on('mousedown', e => e.preventDefault())
                                .on('click', '.syncOpt', function() { pick(+$(this).data('i')); })
                                .on('mousemove', '.syncOpt', function() { const i = +$(this).data('i'); if (i !== hi) { hi = i; $drop.find('.syncOpt').removeClass('bg-indigo-50').eq(i).addClass('bg-indigo-50'); } });
                            $('#syncFilter').on('input', function() {
                                const q = $(this).val().trim().toLowerCase();
                                $('.syncRow').each(function() { $(this).toggleClass('hidden', q !== '' && !String($(this).data('q')).includes(q)); });
                            });
                            $('#syncName').on('change', function() {
                                const on = this.checked;
                                $('.syncRow').each(function() {
                                    const r = byId[$(this).data('id')];
                                    if (r.matched && r.name_new && !r.dept && !siteChanged(r, r.new)) $(this).find('.syncPick').prop('checked', on);
                                });
                            });
                            $('#syncAll').on('change', function() {
                                const on = this.checked;
                                $('.syncRow:not(.hidden)').each(function() {
                                    const r = byId[$(this).data('id')];
                                    $(this).find('.syncPick').prop('checked', on && okName(r, $(this).find('.syncNew').val()));
                                });
                            });
                        },
                        preConfirm: () => {
                            const items = [], bad = [];
                            $('.syncRow').each(function() {
                                if (!$(this).find('.syncPick').is(':checked')) return;
                                const r = byId[$(this).data('id')], u = $(this).find('.syncNew').val().trim();
                                if (!okName(r, u)) { bad.push(u || '(empty)'); return; }
                                items.push({ id: r.id, username: u });
                            });
                            if (bad.length) { Swal.showValidationMessage('Not an available ms_user: ' + bad.join(', ')); return false; }
                            if (!items.length) { Swal.showValidationMessage('Tick at least one user'); return false; }
                            const dup = items.map(i => i.username.toLowerCase()).filter((u, i, a) => a.indexOf(u) !== i);
                            if (dup.length) { Swal.showValidationMessage('Same ms_user picked twice: ' + dup[0]); return false; }
                            return { items, site: $('#syncSite').is(':checked') ? 1 : 0, name: $('#syncName').is(':checked') ? 1 : 0, password: $('#syncPwd').is(':checked') ? 1 : 0 };
                        },
                    }).then(function(r) {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: "{{ route('tenancy.user.sync-apply') }}", method: 'POST',
                            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, data: r.value,
                            success: function(out) {
                                userTable.ajax.reload(null, false);
                                const sk = out.skipped || [];
                                Swal.fire({
                                    icon: sk.length ? 'warning' : 'success',
                                    title: `${out.updated.length} user(s) synced`,
                                    html: sk.length ? '<div class="text-left text-sm">' + sk.map(escHtml).join('<br>') + '</div>' : '',
                                });
                            },
                            error: function(xhr) { toastError(xhr.responseJSON?.message || 'Gagal sync user'); },
                        });
                    });
                }).fail(function() { toastError('Gagal membaca ms_user'); })
                  .always(function() { $btn.prop('disabled', false); });
            });

        });
    </script>
</x-app-layout>
