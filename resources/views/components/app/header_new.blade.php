<style>
    /* header icon buttons: a little life on hover (search, bell, mail, sign out) */
    body > header button > svg,
    body > header a > svg { transition: transform .3s cubic-bezier(.34, 1.56, .5, 1), color .15s ease; }

    body > header button:hover > svg,
    body > header a:hover > svg { transform: translateY(-2px) scale(1.12); }

    body > header button:active > svg,
    body > header a:active > svg { transform: scale(.9); }

    /* search: tilts like a magnifier being lifted */
    body > header button:hover > svg:has(path[d^="M21 21l-4.35"]) { transform: scale(1.15) rotate(-14deg); }

    /* bell: rings */
    body > header button:hover > svg:has(path[d^="M15 17h5"]) { transform: none; animation: hdrRing .8s ease-in-out; transform-origin: 50% 8%; }

    @keyframes hdrRing {
        0%, 100% { transform: rotate(0); }
        15% { transform: rotate(16deg); }
        30% { transform: rotate(-14deg); }
        45% { transform: rotate(10deg); }
        60% { transform: rotate(-8deg); }
        75% { transform: rotate(4deg); }
    }

    /* sign out: the arrow slides out of the door */
    body > header .hdr-out:hover > svg { transform: none; }
    body > header .hdr-out:hover > svg { animation: hdrOut .6s ease; }

    @keyframes hdrOut {
        0%   { transform: translateX(0); }
        40%  { transform: translateX(5px); }
        70%  { transform: translateX(-1px); }
        100% { transform: translateX(0); }
    }

    @media (prefers-reduced-motion: reduce) {
        body > header button > svg, body > header a > svg { transition: none; animation: none !important; }
        body > header button:hover > svg, body > header a:hover > svg { transform: none !important; }
    }
</style>

<header
    class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-gray-200 bg-gray-50 px-2 sm:gap-3 sm:px-4 dark:border-gray-700/60 dark:bg-gray-900">

    <!-- SIDEBAR BUTTON -->
    <button @click="menuButton()" data-rail-toggle
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-sky-50 hover:text-sky-600 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-sky-400">
        <span class="sr-only">Open menu</span>
        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <rect x="3" y="3" width="7.5" height="7.5" rx="1.5" />
            <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5" />
            <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5" />
            <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5" />
        </svg>
    </button>

    @php
        // A page can @push('header-title') to show its own title here (large screens).
        // Otherwise fall back to a breadcrumb built from the sidebar menu tree:
        // the deepest menu item whose route matches the current route (same test the
        // sidebar uses for its active state), plus its parent group(s).
        $headerTitle = trim($__env->yieldPushContent('header-title'));
        $crumbs = [];

        // Menu item -> trail, used both for route matching and for resolving a page's own trail.
        $menuTrails = [];
        // Each crumb is ['label' => ..., 'url' => ...|null]; url is null for pure groups.
        $menuCrumb = function ($m) {
            $url = null;
            if ($m->menu_route && Route::has($m->menu_route)) {
                try {
                    $url = route($m->menu_route);
                } catch (\Throwable $e) {
                    $url = null; // route needs parameters
                }
            }
            return ['label' => $m->menu_name, 'url' => $url];
        };
        $collect = function ($menus, array $trail) use (&$collect, &$menuTrails, $menuCrumb) {
            foreach ($menus as $m) {
                $path = array_merge($trail, [$menuCrumb($m)]);
                if ($m->menu_route && Route::has($m->menu_route)) {
                    $menuTrails[] = ['route' => $m->menu_route, 'trail' => $path];
                }
                if ($m->relationLoaded('children') && $m->children->isNotEmpty()) {
                    $collect($m->children, $path);
                }
            }
        };
        $collect($rootMenus ?? collect(), []);

        // A detail page that renders <x-breadcrumb> (e.g. Home > CALR Non Purchase > Show Details)
        // hands its trail over: find the menu item its list link points at, use that menu
        // trail (Purchasing > Non Purchase > CALR List), then append the page's remaining crumbs.
        $pageItems = app()->bound('page.breadcrumb') ? app('page.breadcrumb') : [];
        if ($headerTitle === '' && !empty($pageItems)) {
            $norm = fn ($u) => trim((string) parse_url((string) $u, PHP_URL_PATH), '/');
            $uriOf = fn ($name) => trim((string) optional(Route::getRoutes()->getByName($name))->uri(), '/');

            $matchAt = null;
            $matchTrail = [];
            foreach ($pageItems as $idx => $it) {
                if (empty($it['url'])) {
                    continue;
                }
                $p = $norm($it['url']);
                foreach ($menuTrails as $mt) {
                    if ($p !== '' && $uriOf($mt['route']) === $p) {
                        $matchAt = $idx;
                        $matchTrail = $mt['trail'];
                    }
                }
            }

            if ($matchAt !== null) {
                $crumbs = array_merge($matchTrail, array_map(fn ($i) => ['label' => $i['label'], 'url' => $i['url'] ?? null], array_slice($pageItems, $matchAt + 1)));
            } else {
                // No menu item behind this page: show the page's own trail minus "Home".
                $crumbs = array_values(array_filter(
                    array_map(fn ($i) => ['label' => $i['label'], 'url' => $i['url'] ?? null], $pageItems),
                    fn ($c) => strcasecmp($c['label'], 'Home') !== 0
                ));
            }
        } elseif ($headerTitle === '') {
            $bestScore = 0;
            $walk = function ($menus, array $trail) use (&$walk, &$crumbs, &$bestScore, $menuCrumb) {
                foreach ($menus as $m) {
                    $path = array_merge($trail, [$menuCrumb($m)]);
                    $r = $m->menu_route;

                    if ($r && Route::has($r) && Route::is([$r, $r . '.*'])) {
                        // exact route match beats a "route.*" prefix match; deeper beats shallower
                        $score = (Route::is($r) ? 100 : 50) + count($path);
                        if ($score > $bestScore) {
                            $bestScore = $score;
                            $crumbs = $path;
                        }
                    }

                    if ($m->relationLoaded('children') && $m->children->isNotEmpty()) {
                        $walk($m->children, $path);
                    }
                }
            };
            $walk($rootMenus ?? collect(), []);
        }

        // Settings menus are hardcoded in sidebar_menu.blade.php, not in the menu table, so the
        // walk above finds nothing for them. Keep this list in step with that sidebar block.
        if ($headerTitle === '' && empty($crumbs)) {
            $settingsPages = [
                '' => ['access_control_studio' => 'Access Control Studio'],
                'Organization Setup' => [
                    'users' => 'Users', 'users-sby' => 'Users', 'user-data-sync' => 'Update Data User', 'autonbrs' => 'Autonbrs',
                    'companies' => 'Companies', 'locations' => 'Locations', 'categories' => 'Categories', 'department' => 'Department',
                    'sys-calendar' => 'Calendar Exception',
                ],
                'Workflow' => [
                    'approvals' => 'Approvals', 'approvals-sby' => 'Approvals', 'manage-approvals' => 'Manage Approval',
                    'manage-approvals-sby' => 'Manage Approval', 'attachments-master' => 'Attachments Master', 'send-email' => 'Send Email',
                ],
                'HRGA Setup' => [
                    'grading' => 'Grading', 'kendaraan' => 'Kendaraan', 'group_acc_specific' => 'Group Access Specific',
                    'performance-management' => 'Performance Management', 'reschedule_email_queue' => 'Reschedule Email Queue',
                ],
                'Purchasing Setup' => [
                    'tops' => 'TOPS', 'tenants' => 'Tenants', 'vendors' => 'Vendors', 'groupbiayanonpurch' => 'Group Biaya Non Purch',
                ],
                'Tenancy Setup' => [
                    'tenancy.user.index' => 'User', 'tenancy.settings.index' => 'Settings', 'tenancy.approval.index' => 'Approval',
                    'tenancy.organization.index' => 'Master Data TR',
                ],
                'Integration Setup' => [
                    'integration.ifcaintegration' => 'IFCA Integration', 'integration.acumvms.index' => 'ACUM VMS Integration',
                ],
                'Project Setup' => [
                    'project-archive' => 'Project Archive', 'task-archive' => 'Task Archive', 'project-status.index' => 'Status Master',
                ],
                'Dashboard Setup' => [
                    'dashboard-setup' => 'Dashboard Layout', 'dashboard-menu' => 'Dashboard Menu', 'summary-setup' => 'Summary Setup',
                    'summary-setup.home' => 'Summary Setup',
                ],
                'VMS Setup' => [
                    'vms-setup.document' => 'Document', 'vms-setup.vendor-category' => 'Vendor Category',
                    'vms-setup.company-department' => 'Company & Department', 'vms-setup.bank' => 'Bank', 'vms-setup.users' => 'Users',
                ],
            ];
            $currentName = Route::currentRouteName();
            foreach ($settingsPages as $group => $pages) {
                if ($currentName && isset($pages[$currentName])) {
                    $crumbs = array_map(
                        fn ($label) => ['label' => $label, 'url' => null],
                        array_values(array_filter(['Settings', $group, $pages[$currentName]]))
                    );
                    break;
                }
            }
        }
    @endphp

    {{-- Page titles need a large screen; breadcrumbs start at sm (phones keep the one in <x-breadcrumb>). --}}
    <div class="hidden min-w-0 flex-1 items-center overflow-hidden pl-2 {{ $headerTitle !== '' ? 'lg:flex' : 'sm:flex' }}">
        @if ($headerTitle !== '')
            {!! $headerTitle !!}
        @elseif (!empty($crumbs))
            <nav class="min-w-0" aria-label="Breadcrumb">
                <ol class="flex min-w-0 flex-nowrap items-center gap-1.5 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                    @foreach ($crumbs as $i => $crumb)
                        {{-- below lg only the last two levels fit beside the header icons --}}
                        <li class="{{ $i < count($crumbs) - 2 ? 'hidden lg:flex' : 'flex' }} min-w-0 items-center gap-1.5">
                            @if ($i > 0)
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="{{ $i === count($crumbs) - 2 ? 'hidden lg:block' : '' }} h-3.5 w-3.5 shrink-0 text-gray-400 dark:text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            @endif
                            @if (!$loop->last && !empty($crumb['url']))
                                <a href="{{ $crumb['url'] }}" class="truncate font-medium hover:text-indigo-600 dark:hover:text-indigo-400">{{ $crumb['label'] }}</a>
                            @else
                                <span class="{{ $loop->last ? 'font-semibold text-gray-800 dark:text-gray-100' : 'font-medium' }} truncate">{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>

    <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-3">
        <!-- Global document search: a magnifier that expands in place (jump to a document by ID or name) -->
        <x-app.global-search />

        <!-- Document status notifications (revised / rejected) -->
        <x-app.document-notifications />

        {{-- Manual Book, dark mode and the full profile menu live in the sidebar; the top-right button signs out --}}
        @auth
            <hr class="h-6 w-px border-none bg-gray-200 dark:bg-gray-700/60" />

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Sign out" aria-label="Sign out"
                    class="hdr-out group flex h-11 w-11 items-center justify-center rounded-full text-sm font-medium text-gray-600 transition hover:bg-red-50 hover:text-red-600 dark:text-gray-300 dark:hover:bg-red-500/10 dark:hover:text-red-400">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                    </svg>
                </button>
            </form>
        @endauth
    </div>
</header>
