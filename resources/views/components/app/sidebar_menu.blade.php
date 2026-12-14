            @php
                $rootMenus = app(\App\Services\SidebarMenuVisibility::class)->tree(collect($rootMenus ?? []), collect($allowedMenuIds ?? []));
                $trackingAccess = auth()->check() && \App\Models\SysAccessRight::whereIn('role_id', \App\Models\SysUserRole::where('username', auth()->user()->username)->where('status', 'A')->select('role_id'))->where('screen_id', 'PERFORMANCE_MASTER_DATA')->where('access_name', 'VIEW')->where('access_right', true)->where('status', 'A')->exists();
                $menuSearchIndex = collect();
                $allowedIdsForSearch = collect($allowedMenuIds ?? [])->all();

                foreach (($rootMenus ?? collect()) as $rootMenu) {
                    // Standalone root menu (no children) — rendered as its own link in the sidebar,
                    // so it needs to be searchable too instead of only ever appearing via its children.
                    if ($rootMenu->children->isEmpty() && !empty($rootMenu->menu_route)) {
                        $menuSearchIndex->push([
                            'menu_name'   => $rootMenu->menu_name,
                            'menu_icon'   => $rootMenu->menu_icon,
                            'parent_name' => $rootMenu->menu_name,
                            'url'         => $rootMenu->_sidebar_url,
                        ]);
                    }

                    foreach ($rootMenu->children as $lvl1) {
                        $lvl2 = $lvl1->children->whereIn('menu_id', $allowedIdsForSearch);

                        if ($lvl2->isEmpty() && !empty($lvl1->menu_route)) {
                            $menuSearchIndex->push([
                                'menu_name'   => $lvl1->menu_name,
                                'menu_icon'   => $lvl1->menu_icon,
                                'parent_name' => $rootMenu->menu_name,
                                'url'         => $lvl1->_sidebar_url,
                            ]);
                        } elseif ($lvl2->isNotEmpty()) {
                            foreach ($lvl2 as $leaf) {
                                if (!empty($leaf->menu_route)) {
                                    $menuSearchIndex->push([
                                        'menu_name'   => $leaf->menu_name,
                                        'menu_icon'   => $leaf->menu_icon,
                                        'parent_name' => $lvl1->menu_name,
                                        'url'         => $leaf->_sidebar_url,
                                    ]);
                                }
                            }
                        }
                    }
                }

                // ================= SETTINGS MENU (hardcoded, role-gated) =================
                // Mirrors the same role checks used to render the GLOBAL SETTINGS block below,
                // so search never surfaces a link the current user can't actually see/click.
                $settingsIcon = 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z';

                // the docked sidebar (sidebar_rail) lists the same settings links, so keep them apart from menu rows
                $railSettings = collect();

                $addSearchItem = function ($routeName, $label, $parent, $params = []) use ($menuSearchIndex, $settingsIcon, $railSettings) {
                    if (Route::has($routeName)) {
                        $railSettings->push(['label' => $label, 'group' => $parent, 'url' => route($routeName, $params)]);
                        $menuSearchIndex->push([
                            'menu_name'   => $label,
                            'menu_icon'   => $settingsIcon,
                            'parent_name' => $parent,
                            'url'         => route($routeName, $params),
                        ]);
                    }
                };

                if (auth()->check()) {
                    $userRolesForSearch = auth()->user()->roles();

                    if (in_array('admin', $userRolesForSearch)) {
                        $addSearchItem('access_control_studio', 'Access Control Studio', 'Global Settings');
                        $addSearchItem('dashboard-setup', 'Dashboard Layout', 'Dashboard Setup');
                        $addSearchItem('dashboard-menu', 'Dashboard Menu', 'Dashboard Setup');
                        $addSearchItem('summary-setup.home', 'Summary Setup', 'Dashboard Setup');

                        $addSearchItem('users', 'Users', 'Organization Setup');
                        $addSearchItem('user-data-sync', 'Update Data User', 'Organization Setup');
                        $addSearchItem('autonbrs', 'Autonbrs', 'Organization Setup');
                        $addSearchItem('companies', 'Companies', 'Organization Setup');
                        $addSearchItem('locations', 'Locations', 'Organization Setup');
                        $addSearchItem('categories', 'Categories', 'Organization Setup');
                        $addSearchItem('department', 'Department', 'Organization Setup');
                        $addSearchItem('sys-calendar', 'Calendar Exception', 'Organization Setup');

                        $addSearchItem('approvals', 'Approvals', 'Workflow');
                        $addSearchItem('manage-approvals', 'Manage Approval', 'Workflow');
                        $addSearchItem('attachments-master', 'Attachments Master', 'Workflow');
                        $addSearchItem('send-email', 'Send Email', 'Workflow');

                        $addSearchItem('grading', 'Grading', 'HRGA Setup');
                        $addSearchItem('kendaraan', 'Kendaraan', 'HRGA Setup');
                        $addSearchItem('group_acc_specific', 'Group Access Specific', 'HRGA Setup');
                        $addSearchItem('reschedule_email_queue', 'Reschedule Email Queue', 'HRGA Setup');

                        $addSearchItem('tops', 'TOPS', 'Purchasing Setup');
                        $addSearchItem('tenants', 'Tenants', 'Purchasing Setup');
                        $addSearchItem('vendors', 'Vendors', 'Purchasing Setup');
                        $addSearchItem('groupbiayanonpurch', 'Group Biaya Non Purch', 'Purchasing Setup');

                        $addSearchItem('integration.ifcaintegration', 'IFCA Integration', 'Integration Setup');
                        $addSearchItem('integration.acumvms.index', 'ACUM VMS Integration', 'Integration Setup');

                        $addSearchItem('project-archive', 'Project Archive', 'Project Setup');
                        $addSearchItem('task-archive', 'Task Archive', 'Project Setup');
                        $addSearchItem('project-status.index', 'Status Master', 'Project Setup');
                        $addSearchItem('evaluasivendor', 'Penilaian Vendor', 'Vendor');

                        $addSearchItem('dashboard-setup', 'Dashboard Setup', 'Dashboard Setup');
                        $addSearchItem('dashboard-menu', 'Dashboard Menu', 'Dashboard Setup');
                        $addSearchItem('summary-setup.home', 'Summary Setup', 'Dashboard Setup');

                        $addSearchItem('vms-setup.document', 'Document', 'VMS Setup');
                        $addSearchItem('vms-setup.vendor-category', 'Vendor Category', 'VMS Setup');
                        $addSearchItem('vms-setup.company-department', 'Company & Department', 'VMS Setup');
                        $addSearchItem('vms-setup.bank', 'Bank', 'VMS Setup');
                        $addSearchItem('vms-setup.users', 'Users', 'VMS Setup');

                        $addSearchItem('tenancy.user.index', 'User', 'Tenancy Setup');
                        $addSearchItem('tenancy.organization.index', 'Master Data TR', 'Tenancy Setup');
                        $addSearchItem('tenancy.settings.index', 'Settings', 'Tenancy Setup');
                        $addSearchItem('tenancy.approval.index', 'Approval', 'Tenancy Setup');
                    } elseif (\App\Models\SysUserRole::where('username', auth()->user()->username ?? '')
                            ->whereIn('role_id', ['COSTCTRLACCESS', 'APFINACCESS'])
                            ->where(function ($q) { $q->whereNull('status')->orWhere('status', 'A'); })
                            ->exists()) {
                        $addSearchItem('groupbiayanonpurch', 'Group Biaya Non Purch', 'Global Settings');
                    }

                    if (in_array('adminsby', $userRolesForSearch)) {
                        $addSearchItem('users-sby', 'Users', 'Setting');
                        $addSearchItem('approvals-sby', 'Approvals', 'Setting');
                    }
                }

                $menuSearchIndex = $menuSearchIndex->values();
            @endphp

{{-- same list the sidebar search uses; the header's global search (x-app.global-search) reads it to offer menu results --}}
<script>window.__menuSearchIndex = {!! $menuSearchIndex->toJson() !!};</script>

{{-- an anonymous component does not see the layout's variables, so read the preference here too (same rule as layouts/app) --}}
@php
    $isRail = auth()->check()
        && !(request()->boolean('embed') || request()->routeIs('my-page') || request()->header('Sec-Fetch-Dest') === 'iframe')
        && in_array(auth()->user()->pref('sidebar_style'), ['rail', 'fixed'], true);
    // 'fixed' = the same docked menu but always open: no icon rail, no collapse
    $isFixed = $isRail && auth()->user()->pref('sidebar_style') === 'fixed';
@endphp

{{-- Docked sidebar style: large screens get the rail; the slide-out menu below stays for phones/tablets --}}
@if ($isRail && !$isFixed)
    @include('components.app.sidebar_rail')
@endif

<!-- ================= OFF CANVAS SIDEBAR ================= -->
<div x-cloak>

    <!-- BACKDROP -->
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/40 {{ $isRail ? 'lg:hidden' : '' }}">
    </div>


    <!-- SIDEBAR -->
    <aside x-show="sidebarOpen" x-transition:enter="transform transition ease-out duration-300"
        x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition ease-in duration-200" x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full" @keydown.escape.window="sidebarOpen = false"
        class="sidebar-scroll sb-root fixed left-0 top-0 z-50 h-[100dvh] w-72 max-w-[85vw] overflow-y-auto shadow-xl {{ $isRail ? 'sb-rail' : '' }}">


        <!-- SIDEBAR HEADER -->
        <div class="sb-header sb-header--profile">
            @if (auth()->check())
                <div class="sb-brand mb-3 flex flex-row items-center justify-center gap-2 px-1">
                    <img src="{{ asset('images/Logo Pakuwon.png') }}" alt="Pakuwon Logo" class="sb-logo" />
                    <span class="sb-title">
                        {{ config('app.name', 'Pakuwon System') }}
                    </span>
                </div>
                <div class="sb-card sb-card--top">
                    <x-dropdown-profile variant="sidebar" />
                </div>
            @else
                <div class="flex flex-row items-center gap-3">
                    <img src="{{ asset('images/Logo Pakuwon.png') }}" alt="Pakuwon Logo" class="sb-logo" />

                    <span class="sb-title">
                        {{ config('app.name', 'Pakuwon System') }}
                    </span>
                </div>
            @endif
        </div>

        <!-- CONTENT -->
        <div class="space-y-2 p-4">

            <!-- ================= MENU SEARCH ================= -->
            <div class="relative" x-data="sidebarMenuSearch({{ $menuSearchIndex->toJson() }})">
                <div class="relative">
                    <svg class="sb-search-icon pointer-events-none absolute left-3.5 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-gray-400"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z" />
                    </svg>

                    <input type="text" x-ref="q" x-model="query" @input="open = query.length > 0"
                        @focus="open = query.length > 0" @keydown.escape="query = ''; open = false"
                        placeholder="Search menu..."
                        class="sb-search">

                    <button type="button" x-show="query.length > 0" @click="query = ''; open = false"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div x-show="open" @click.outside="open = false" x-transition
                    class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800">

                    <template x-if="results.length === 0">
                        <p class="px-3 py-4 text-center text-sm text-gray-400 dark:text-gray-500">No menu found.</p>
                    </template>

                    <template x-for="item in results" :key="item.url + item.menu_name">
                        <a :href="item.url" @click="open = false"
                            class="flex items-center gap-3 px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="item.menu_icon"></path>
                            </svg>
                            <span class="min-w-0 flex-1">
                                <span class="sb-hit block truncate text-gray-700 dark:text-gray-200" x-html="highlight(item.menu_name)"></span>
                                <span class="block truncate text-[0.6875rem] text-gray-400 dark:text-gray-500" x-text="item.parent_name"></span>
                            </span>
                        </a>
                    </template>
                </div>
            </div>

            <ul class="space-y-1">

                <!-- ================= FAVORITES ================= -->
                @if (Route::has('menu-favourites.index') && Route::has('menu-favourites.toggle'))
                <li class="mt-0" x-data="sidebarFavourites('{{ route('menu-favourites.index') }}', '{{ route('menu-favourites.toggle') }}')" x-init="init()" x-show="items.length > 0" x-cloak>

                    <button @click="open = !open"
                        class="sb-group sb-group--fav">
                        <div class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-amber-400" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10 2.5l2.29 4.64 5.12.74-3.7 3.61.87 5.1L10 14.9l-4.58 2.4.87-5.1-3.7-3.61 5.12-.74L10 2.5z" />
                            </svg>
                            <span class="whitespace-normal wrap-break-word leading-snug">Favorites</span>
                        </div>
                        <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <ul x-show="open" x-collapse class="mt-1 space-y-0.5">
                        <template x-for="item in items" :key="item.id">
                            <li class="flex items-center justify-between rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                                <a :href="item.url" class="flex min-h-9 min-w-0 flex-1 items-center gap-3 px-3 py-1.5 text-sm">
                                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="item.menu_icon" />
                                    </svg>
                                    <span class="truncate" x-text="item.menu_name"></span>
                                </a>

                                <button type="button" @click.prevent.stop="removeItem(item)"
                                    class="mr-2 flex h-11 w-11 shrink-0 items-center justify-center rounded p-1 text-amber-400 transition-colors hover:text-amber-500"
                                    title="Remove from favourites">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10 2.5l2.29 4.64 5.12.74-3.7 3.61.87 5.1L10 14.9l-4.58 2.4.87-5.1-3.7-3.61 5.12-.74L10 2.5z" />
                                    </svg>
                                </button>
                            </li>
                        </template>
                    </ul>
                </li>

                @endif

                <!-- ================= DYNAMIC MENU MODULES (order = menu_sort_order, from Sys Menu Tree) ================= -->
                @foreach ($rootMenus as $rootMenu)

                    @php
                        $allowedIds = isset($allowedMenuIds) ? $allowedMenuIds->toArray() : [];

                        $visibleMenus = $rootMenu->children->filter(function ($menu) use ($allowedIds) {

                            if ($menu->status !== 'A') {
                                return false;
                            }

                            $children = $menu->children->whereIn('menu_id', $allowedIds);

                            return $children->isNotEmpty()
                                || (
                                    in_array($menu->menu_id, $allowedIds)
                                    && !empty($menu->menu_route)
                                );
                        });
                    @endphp

                    @if ($visibleMenus->isNotEmpty())

                        <li class="mt-4" x-data="{ open: true }">

                            <button @click="open = !open"
                                class="sb-group">
                                <div class="flex items-center gap-2.5"><svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $rootMenu->menu_icon }}" /></svg><span class="whitespace-normal wrap-break-word leading-snug">{{ $rootMenu->menu_name }}</span></div>
                                <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-collapse class="mt-1 space-y-0.5">

                        @foreach ($visibleMenus as $menu)

                            @php
                                $children = $menu->children->whereIn('menu_id', $allowedIds);
                                $isDirectMenu = !empty($menu->menu_route);
                            @endphp

                            {{-- SINGLE MENU --}}
                            @if ($children->isEmpty() && $isDirectMenu)

                                <li
                                    class="sb-item {{ Route::is([$menu->menu_route, $menu->menu_route . '.*']) ? 'is-active' : '' }}">

                                    @php $routeOk = Route::has($menu->menu_route); @endphp
                                    <a href="{{ $routeOk ? route($menu->menu_route) : '#' }}"
                                        @unless ($routeOk) onclick="return false" aria-disabled="true" title="Route '{{ $menu->menu_route }}' is not defined" @endunless
                                        class="{{ $routeOk ? '' : 'cursor-not-allowed opacity-50' }} flex min-h-9 min-w-0 flex-1 items-center gap-3 px-3 py-1.5 text-sm">

                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="{{ $menu->menu_icon }}" />
                                        </svg>

                                        <span class="truncate">{{ $menu->menu_name }}</span>
                                    </a>

                                    <x-app.favourite-star :screen-id="$menu->screen_id" :application-id="$menu->application_id" :favourite-keys="$favouriteKeys ?? []" />

                                </li>

                                @if ($menu->menu_id === 'CAREXPENSE')
                                    <li class="sb-item {{ Route::is('delivery-messenger.*') ? 'is-active' : '' }}">
                                        <a href="{{ route('delivery-messenger.index') }}" class="flex min-h-9 min-w-0 flex-1 items-center gap-3 px-3 py-1.5 text-sm">
                                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 6h12v11H3zM15 10h3l3 3v4h-6zM7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" /></svg>
                                            <span class="truncate">Delivery Messanger</span>
                                        </a>
                                    </li>
                                @endif

                            {{-- MENU WITH SUB --}}
                            @elseif ($children->isNotEmpty())

                                @php
                                    $isActive = $children->contains(
                                        fn ($c) => $c->menu_route && Route::is([$c->menu_route, $c->menu_route . '.*'])
                                    ) || ($menu->menu_id === 'PERFORMANCE_MANAGEMENT' && Route::is(['performance-management.tracking.*', 'performance-management.appraisal-report.*']));
                                @endphp

                                <li x-data="{ open: {{ $isActive ? 'true' : 'false' }} }">

                                    <button @click="open = !open" :aria-expanded="open.toString()"
                                        class="sb-item sb-item--btn {{ $isActive ? 'is-active' : '' }}">

                                        <div class="flex items-center gap-3">

                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="1.5"
                                                    d="{{ $menu->menu_icon }}" />
                                            </svg>

                                            <span class="flex-1 whitespace-normal wrap-break-word text-left leading-snug">
                                                {{ $menu->menu_name }}
                                            </span>

                                        </div>

                                        <svg class="chevron h-4 w-4 transition-transform"
                                            :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">

                                            <path d="M6 9l6 6 6-6" />

                                        </svg>

                                    </button>

                                    <ul x-show="open" x-collapse class="sb-sublist">

                                        @foreach ($children as $child)

                                            @php $childActive = $child->menu_route && Route::is([$child->menu_route, $child->menu_route . '.*']); @endphp
                                            <li class="sb-subrow {{ $childActive ? 'is-active' : '' }}">

                                                @php $childOk = !$child->menu_route || Route::has($child->menu_route); @endphp
                                                <a href="{{ $child->menu_route && $childOk ? route($child->menu_route) : '#' }}"
                                                    @unless ($childOk) onclick="return false" aria-disabled="true" title="Route '{{ $child->menu_route }}' is not defined" @endunless
                                                    class="{{ $childOk ? '' : 'cursor-not-allowed opacity-50' }} sb-sub">

                                                    {{ $child->menu_name }}

                                                </a>

                                                <x-app.favourite-star :screen-id="$child->screen_id" :application-id="$child->application_id" :favourite-keys="$favouriteKeys ?? []" />

                                            </li>

                                        @endforeach
                                        @if ($menu->menu_id === 'PERFORMANCE_MANAGEMENT' && $trackingAccess)
                                            <li class="sb-subrow {{ Route::is('performance-management.tracking.*') ? 'is-active' : '' }}"><a href="{{ route('performance-management.tracking.index') }}" class="sb-sub">Tracking Appraisal</a></li>
                                            <li class="sb-subrow {{ Route::is('performance-management.appraisal-report.*') ? 'is-active' : '' }}"><a href="{{ route('performance-management.appraisal-report.index') }}" class="sb-sub">Report Appraisal</a></li>
                                        @endif
                                    </ul>

                                </li>

                            @endif

                        @endforeach

                            </ul>

                        </li>

                    {{-- ROOT MENU WITH NO CHILDREN: render as a single standalone link
                         instead of an empty collapsible group (which would otherwise render nothing). --}}
                    @elseif (!empty($rootMenu->menu_route))

                        <li class="sb-item {{ Route::is([$rootMenu->menu_route, $rootMenu->menu_route . '.*']) ? 'is-active' : '' }}">

                            @php $rootOk = Route::has($rootMenu->menu_route); @endphp
                            <a href="{{ $rootOk ? route($rootMenu->menu_route) : '#' }}"
                                @unless ($rootOk) onclick="return false" aria-disabled="true" title="Route '{{ $rootMenu->menu_route }}' is not defined" @endunless
                                class="{{ $rootOk ? '' : 'cursor-not-allowed opacity-50' }} flex min-h-9 min-w-0 flex-1 items-center gap-3 px-3 py-1.5 text-sm">

                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.5"
                                        d="{{ $rootMenu->menu_icon }}" />
                                </svg>

                                <span class="truncate">{{ $rootMenu->menu_name }}</span>
                            </a>

                            <x-app.favourite-star :screen-id="$rootMenu->screen_id" :application-id="$rootMenu->application_id" :favourite-keys="$favouriteKeys ?? []" />

                        </li>

                    @endif

                @endforeach


                <!-- ================= MODUL SETTING ================= -->
                @auth
                    @php
                        $userRoles = auth()->user()->roles();
                    @endphp
                    @if (in_array('admin', $userRoles))
                        @php
                            $settingsSegments = [
                                'access_control_studio',
                                'users',
                                'user-data-sync',
                                'roles',
                                'access_rights',
                                'role_menus',
                                'group-acc-specific',
                                'applications',
                                'screens',
                                'menus',
                                'companies',
                                'department',
                                'tenants',
                                'locations',
                                'categories',
                                'vendors',
                                'autonbrs',
                                'tops',
                                'sys-calendar',
                                'attachments-master',
                                'send-email',
                                'kendaraan',
                                'groupbiayanonpurch',
                                'approvals',
                                'manage-approvals',
                                'budgetmonitor',
                                'ifcaintegration',
                                'project-archive',
                                'evaluasivendor',
                                'showevaluasivendor',
                                'editevaluasivendor',
                                'task-archive',
                                'project-status',
                                'tenancy',
                            ];
                        @endphp

                        <li class="mt-4" x-data="{ open: true }">

                            <button @click="open = !open"
                                class="sb-group">
                                <div class="flex items-center gap-2.5"><svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.14.32.22.66.22 1H21a2 2 0 0 1 0 4h-.09c-.34 0-.68.08-1 .22z"/></svg><span class="whitespace-normal wrap-break-word leading-snug">GLOBAL SETTINGS</span></div>
                                <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-collapse class="mt-2 space-y-0.5 pl-2">

                                <!-- ================================================= -->
                                <!-- ACCESS CONTROL STUDIO (guided one-page console) -->
                                <!-- ================================================= -->
                                <li class="mb-2">
                                    <a href="{{ route('access_control_studio') }}"
                                        class="{{ Request::segment(1) === 'access_control_studio' ? 'bg-indigo-100/70 dark:bg-indigo-500/15' : 'bg-indigo-50/70 dark:bg-indigo-500/10' }} group flex items-center gap-3 rounded-2xl px-3.5 py-2.5 transition-colors duration-200 hover:bg-indigo-100/70 dark:hover:bg-indigo-500/15 border-indigo-700 dark:border-indigo-800 borderIn">
                                        <span class="flex min-w-0 flex-col leading-tight">
                                            <span class="truncate text-sm font-semibold text-indigo-700 dark:text-indigo-200">Access Control Studio</span>
                                        </span>
                                    </a>
                                </li>

                                <!-- ================================================= -->
                                <!-- APPLICATION -->
                                <!-- ================================================= -->
                                {{-- $app = ['applications','screens','menus'];
                                <li x-data="{ open: {{ in_array(Request::segment(1), $app) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span
                                            class="flex-1 whitespace-normal wrap-break-word text-left leading-snug">Application</span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('applications') }}"
                                                class="{{ Request::segment(1) === 'applications' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Applications</a>
                                        </li>
                                        <li><a href="{{ route('screens') }}"
                                                class="{{ Request::segment(1) === 'screens' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Screens</a>
                                        </li>
                                        <li><a href="{{ route('menus') }}"
                                                class="{{ Request::segment(1) === 'menus' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Menus</a>
                                        </li>
                                    </ul>
                                </li> --}}

                                <!-- ================================================= -->
                                <!-- ORGANIZATION SETUP (Organization + Master Data merged) -->
                                <!-- ================================================= -->
                                @php $orgSetup = ['users', 'user-data-sync', 'autonbrs', 'companies', 'locations', 'categories', 'department', 'sys-calendar']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $orgSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M3 21h18M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Organization Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('users') }}"
                                                class="{{ Request::segment(1) === 'users' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Users</a>
                                        </li>
                                        <li><a href="{{ route('user-data-sync') }}"
                                                class="{{ Request::segment(1) === 'user-data-sync' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Update
                                                Data User</a>
                                        </li>
                                        <li><a href="{{ route('autonbrs') }}"
                                                class="{{ Request::segment(1) === 'autonbrs' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Autonbrs</a>
                                        </li>
                                        <li><a href="{{ route('companies') }}"
                                                class="{{ Request::segment(1) === 'companies' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Companies</a>
                                        </li>
                                        <li><a href="{{ route('locations') }}"
                                                class="{{ Request::segment(1) === 'locations' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Locations</a>
                                        </li>
                                        <li><a href="{{ route('categories') }}"
                                                class="{{ Request::segment(1) === 'categories' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Categories</a>
                                        </li>
                                        <li><a href="{{ route('department') }}"
                                                class="{{ Request::segment(1) === 'department' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Department</a>
                                        </li>
                                        <li><a href="{{ route('sys-calendar') }}"
                                                class="{{ Request::segment(1) === 'sys-calendar' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Calendar
                                                Exception</a>
                                        </li>
                                        {{-- <li><a href="{{ route('inventories') }}"
                                                class="{{ Request::segment(1) === 'inventories' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Inventories</a>
                                        </li> --}}
                                    </ul>
                                </li>
                                <!-- ================================================= -->
                                <!-- WORKFLOW -->
                                <!-- ================================================= -->
                                @php $workflowSegments = ['approvals','manage-approvals','attachments-master','send-email']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $workflowSegments) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2" /><circle cx="6" cy="18" r="2" /><circle cx="18" cy="12" r="2" /><path d="M6 8v8M8 6h4l6 6M8 18h4l6-6" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Workflow</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('approvals') }}"
                                                class="{{ Request::segment(1) === 'approvals' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Approvals</a>
                                        </li>
                                        <li><a href="{{ route('manage-approvals') }}"
                                                class="{{ Request::segment(1) === 'manage-approvals' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Manage
                                                Approval</a>
                                        </li>
                                        <li><a href="{{ route('attachments-master') }}"
                                                class="{{ Request::segment(1) === 'attachments-master' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Attachments
                                                Master</a>
                                        </li>
                                        <li><a href="{{ route('send-email') }}"
                                                class="{{ Request::segment(1) === 'send-email' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Send Email</a>
                                        </li>
                                        {{-- <li>
                                            <a href="{{ route('user_sync.index') }}"
                                                class="{{ Request::segment(1) === 'user_sync' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                                User Sync
                                            </a>
                                        </li> --}}
                                        {{-- <li>
                                            <a href="{{ route('test-email.index') }}"
                                                class="{{ Request::segment(1) === 'test-email' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                                TESTING EMAIL
                                            </a>
                                        </li> --}}


                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- HRGA SETUP -->
                                <!-- ================================================= -->
                                @php $hrgaSetup = ['grading', 'kendaraan', 'group-acc-specific', 'performance-management', 'training-reschedule-emails']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $hrgaSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h16v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V8ZM9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">HRGA Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('grading') }}"
                                                class="{{ Request::segment(1) === 'grading' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Grading</a>
                                        </li>
                                        <li><a href="{{ route('kendaraan') }}"
                                                class="{{ Request::segment(1) === 'kendaraan' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Kendaraan</a>
                                        </li>
                                        <li><a href="{{ route('group_acc_specific') }}"
                                                class="{{ Request::segment(1) === 'group-acc-specific' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Group
                                                Access Specific</a>
                                        </li>
                                        <li><a href="{{ route('performance-management') }}"
                                                class="{{ Request::segment(1) === 'performance-management' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Performance
                                                Management</a>
                                        </li>
                                        <li><a href="{{ route('reschedule_email_queue') }}"
                                                class="{{ Request::segment(1) === 'training-reschedule-emails' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Reschedule
                                                Email Queue</a>
                                        </li>
                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- PURCHASING SETUP -->
                                <!-- ================================================= -->
                                @php $purchasingSetup = ['tops', 'tenants', 'vendors', 'groupbiayanonpurch']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $purchasingSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1 12a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 8ZM9 8V6a3 3 0 0 1 6 0v2" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Purchasing Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('tops') }}"
                                                class="{{ Request::segment(1) === 'tops' ? 'text-indigo-600' : '' }} sidebar-link text-sm">TOPS</a>
                                        </li>
                                        <li><a href="{{ route('tenants') }}"
                                                class="{{ Request::segment(1) === 'tenants' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Tenants</a>
                                        </li>
                                        <li><a href="{{ route('vendors') }}"
                                                class="{{ Request::segment(1) === 'vendors' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Vendors</a>
                                        </li>
                                        <li><a href="{{ route('groupbiayanonpurch') }}"
                                                class="{{ Request::segment(1) === 'groupbiayanonpurch' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Group
                                                Biaya Non Purch</a>
                                        </li>
                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- TENANCY SETUP -->
                                <!-- ================================================= -->
                                @php $tenancySetup = ['tenancy']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $tenancySetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 11h.01M15 11h.01" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Tenancy Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('tenancy.user.index') }}"
                                                class="{{ Request::segment(2) === 'user' ? 'text-indigo-600' : '' }} sidebar-link text-sm">User</a>
                                        </li>
                                        <li><a href="{{ route('tenancy.settings.index') }}"
                                                class="{{ Request::segment(2) === 'settings' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Settings</a>
                                        </li>
                                        <li><a href="{{ route('tenancy.approval.index') }}"
                                                class="{{ Request::segment(2) === 'approval' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Approval</a>
                                        </li>
                                        <li><a href="{{ route('tenancy.organization.index') }}"
                                                class="{{ Request::segment(2) === 'organization' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Master Data TR</a>
                                        </li>
                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- INTEGRATION SETUP -->
                                <!-- ================================================= -->
                                @php $integrationSetup = ['ifcaintegration', 'acumvms']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $integrationSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h13M14 4l3 3-3 3M20 17H7M10 14l-3 3 3 3" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Integration Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li>
                                            <a href="{{ route('integration.ifcaintegration') }}"
                                                class="{{ Request::segment(1) === 'ifcaintegration' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                                IFCA Integration
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route('integration.acumvms.index') }}"
                                                class="{{ Request::segment(1) === 'acumvms' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                                ACUM VMS Integration
                                            </a>
                                        </li>
                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- PROJECT SETUP -->
                                <!-- ================================================= -->
                                @php $projectSetup = ['project-archive', 'task-archive', 'project-status']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $projectSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Project Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('project-archive') }}"
                                                class="{{ Request::segment(1) === 'project-archive' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Project
                                                Archive</a>
                                        </li>
                                        <li><a href="{{ route('task-archive') }}"
                                                class="{{ Request::segment(1) === 'task-archive' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Task
                                                Archive</a>
                                        </li>
                                        <li><a href="{{ route('project-status.index') }}"
                                                class="{{ Request::segment(1) === 'project-status' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Status
                                                Master</a>
                                        </li>
                                    </ul>
                                </li>

                                <!-- ================================================= -->
                                <!-- DASHBOARD SETUP (admin only: this whole block is the admin branch) -->
                                <!-- ================================================= -->
                                @php $dashboardSetup = ['dashboard-setup', 'dashboard-menu', 'summary-setup']; @endphp
                                <li x-data="{ open: {{ in_array(Request::segment(1), $dashboardSetup) ? 'true' : 'false' }} }">

                                    <button @click="open = !open"
                                        class="flex w-full items-center justify-between min-h-9 rounded-lg px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 transition-colors duration-150 hover:bg-gray-50 hover:text-gray-600 dark:hover:bg-gray-700/40 dark:hover:text-gray-300">

                                        <span class="flex flex-1 items-center gap-2 text-left">
                                            <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                                            <span class="whitespace-normal wrap-break-word leading-snug">Dashboard Setup</span>
                                        </span>

                                        <svg class="chevron h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>

                                    <ul x-show="open" x-collapse class="space-y-0.5 pl-4">
                                        <li><a href="{{ route('dashboard-setup') }}"
                                                class="{{ Request::segment(1) === 'dashboard-setup' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Dashboard
                                                Layout</a>
                                        </li>
                                        <li><a href="{{ route('dashboard-menu') }}"
                                                class="{{ Request::segment(1) === 'dashboard-menu' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Dashboard
                                                Menu</a>
                                        </li>
                                        <li><a href="{{ route('summary-setup.home') }}"
                                                class="{{ Request::segment(1) === 'summary-setup' ? 'text-indigo-600' : '' }} sidebar-link text-sm">Summary
                                                Setup</a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                    @elseif(\App\Models\SysUserRole::where('username', auth()->user()->username ?? '')
                            ->whereIn('role_id', ['COSTCTRLACCESS', 'APFINACCESS'])
                            ->where(function ($q) { $q->whereNull('status')->orWhere('status', 'A'); })
                            ->exists())
                        {{-- Cost Control: only Group Biaya Non Purch under Settings --}}
                        <li class="mt-4"
                            x-data="{ open: {{ Request::segment(1) === 'groupbiayanonpurch' ? 'true' : 'false' }} }">

                            <button @click="open = !open"
                                class="sb-group">
                                <div class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.14.32.22.66.22 1H21a2 2 0 0 1 0 4h-.09c-.34 0-.68.08-1 .22z"/></svg>
                                    <span class="whitespace-normal wrap-break-word leading-snug">GLOBAL SETTINGS</span>
                                </div>
                                <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-collapse class="mt-1 space-y-0.5 pl-2">
                                <li>
                                    <a href="{{ route('groupbiayanonpurch') }}"
                                        class="{{ Request::segment(1) === 'groupbiayanonpurch' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                        Group Biaya Non Purch
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if (!in_array('admin', $userRoles) && auth()->user()->hasRole('PURCHACCESS'))
                        {{-- PURCHACCESS (non-admin): scoped access to Vendors under Setting --}}
                        <li class="mt-4"
                            x-data="{ open: {{ Request::segment(1) === 'vendors' ? 'true' : 'false' }} }">

                            <button @click="open = !open"
                                class="sb-group">
                                <div class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1 12a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 8ZM9 8V6a3 3 0 0 1 6 0v2" /></svg>
                                    <span class="whitespace-normal wrap-break-word leading-snug">SETTING</span>
                                </div>
                                <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-collapse class="mt-1 space-y-0.5 pl-2">
                                <li>
                                    <a href="{{ route('vendors') }}"
                                        class="{{ Request::segment(1) === 'vendors' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                        Vendors
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if (in_array('adminsby', $userRoles))
                        {{-- Admin Surabaya: only Users and Approvals under Setting --}}
                        <li class="mt-4"
                            x-data="{ open: {{ in_array(Request::segment(1), ['users-sby', 'approvals-sby']) ? 'true' : 'false' }} }">

                            <button @click="open = !open"
                                class="sb-group">
                                <div class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.14.32.22.66.22 1H21a2 2 0 0 1 0 4h-.09c-.34 0-.68.08-1 .22z"/></svg>
                                    <span class="whitespace-normal wrap-break-word leading-snug">SETTING</span>
                                </div>
                                <svg class="h-3 w-3 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-collapse class="mt-1 space-y-0.5 pl-2">
                                <li>
                                    <a href="{{ route('users-sby') }}"
                                        class="{{ Request::segment(1) === 'users-sby' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                        Users
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('approvals-sby') }}"
                                        class="{{ Request::segment(1) === 'approvals-sby' ? 'text-indigo-600' : '' }} sidebar-link text-sm">
                                        Approvals
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif
                @endauth

            </ul>
        </div>

        <!-- SIDEBAR FOOTER -->
        <div class="sb-footer">
            {{-- Manual Book (profile card now lives in the header) --}}
            <div class="sb-card sb-card--solo">
                <div class="sb-dock">
                    <a href="{{ route('manual') }}" class="sb-pill" title="Manual Book"
                        x-data="{ seen: localStorage.getItem('manualBookSeen') === 'true' }"
                        @click="seen = true; localStorage.setItem('manualBookSeen', 'true')">
                        <svg class="h-[17px] w-[17px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11" />
                        </svg>
                        <span class="sb-pill__txt">Manual Book</span>
                        <span x-show="!seen" class="sb-pill__new" aria-hidden="true"></span>
                        <svg class="sb-pill__go h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6" /></svg>
                    </a>

                    {{-- the light/dark button sits beside Manual Book (drives the hidden checkbox below) --}}
                        <label for="light-switch" class="sb-dock__theme" title="Switch light / dark" aria-label="Switch light / dark">
                            <svg class="sb-dock__moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" /></svg>
                            <svg class="sb-dock__sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
                        </label>

                    {{-- the real light/dark checkbox (hidden); the switch button is on the profile card --}}
                    <div class="hidden"><x-theme-toggle /></div>
                </div>
            </div>

            <p class="sb-footer__copy">&copy; 2026, Pakuwon Group.</p>
        </div>
    </aside>
</div>

<script>
// Gliding hover highlight: one pill that slides between rows instead of each row lighting up on its own.
(function () {
    const root = document.querySelector('.sb-root');
    if (!root || root.querySelector('.sb-hl')) return;

    const hl = document.createElement('i');
    hl.className = 'sb-hl';
    hl.setAttribute('aria-hidden', 'true');
    root.prepend(hl);
    root.classList.add('sb-glide');

    const hide = () => hl.classList.remove('is-on');

    root.addEventListener('mouseover', (e) => {
        const row = e.target.closest('.sb-item, .sb-subrow');
        if (!row || !root.contains(row) || row.classList.contains('is-active')) return hide();

        const a = row.getBoundingClientRect();
        const b = root.getBoundingClientRect();
        const wasOn = hl.classList.contains('is-on');

        if (!wasOn) hl.classList.add('sb-hl--snap');   // first hover: appear in place, don't fly in from the corner
        hl.style.width = a.width + 'px';
        hl.style.height = a.height + 'px';
        hl.style.transform = 'translate(' + (a.left - b.left) + 'px,' + (a.top - b.top + root.scrollTop) + 'px)';
        if (!wasOn) { void hl.offsetWidth; hl.classList.remove('sb-hl--snap'); }
        hl.classList.add('is-on');
    });

    root.addEventListener('mouseleave', hide);
    root.addEventListener('scroll', hide, { passive: true });
    root.addEventListener('click', (e) => { if (e.target.closest('button')) setTimeout(hide, 0); });
})();

document.addEventListener('click', function (e) {
    const btn = e.target.closest('.favourite-star');
    if (!btn) return;

    e.preventDefault();
    e.stopPropagation();

    const icon = btn.querySelector('.favourite-star-icon');

    fetch('{{ route('menu-favourites.toggle') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            screen_id: btn.dataset.screenId,
            application_id: btn.dataset.applicationId
        })
    })
        .then(res => res.json())
        .then(data => {
            const favourited = data.favourited;
            btn.dataset.favourited = favourited ? '1' : '0';
            btn.classList.toggle('text-amber-400', favourited);
            btn.classList.toggle('hover:text-amber-500', favourited);
            btn.classList.toggle('text-gray-300', !favourited);
            btn.classList.toggle('dark:text-gray-600', !favourited);
            btn.title = favourited ? 'Remove from favourites' : 'Add to favourites';
            icon.setAttribute('fill', favourited ? 'currentColor' : 'none');
            window.dispatchEvent(new CustomEvent('favourites-changed'));
        })
        .catch(err => console.error('favourite toggle failed', err));
});
</script>
