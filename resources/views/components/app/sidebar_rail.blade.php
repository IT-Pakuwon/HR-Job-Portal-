{{-- Collapsed state of the docked sidebar (user preference sidebar_style = rail): icons only, a flyout on hover.
     The expanded state is the normal menu (aside.sb-root.sb-rail in sidebar_menu.blade.php) docked to the left on lg+.
     Which one shows is decided by CSS from html[data-rail] (layouts/partials/sidebar-rail-css).
     Included by sidebar_menu.blade.php, which prepares $rootMenus, $railSettings and $favouriteKeys. --}}
@php
    $railAllowed = isset($allowedMenuIds) ? $allowedMenuIds->toArray() : [];
    $railRouteOn = fn ($route) => $route && Route::has($route) && Route::is([$route, $route . '.*']);
    $railRouteUrl = fn ($route) => ($route && Route::has($route)) ? route($route) : '#';
    $railUrlOn = function ($url) {
        $path = trim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        $now = request()->path();

        return $path !== '' && ($now === $path || str_starts_with($now, $path . '/'));
    };

    // Same visibility rules as the menu: root -> menu -> sub menu, only what the user may open.
    $railRoots = [];
    foreach ($rootMenus as $root) {
        $visible = $root->children->filter(function ($menu) use ($railAllowed) {
            if ($menu->status !== 'A') {
                return false;
            }

            return $menu->children->whereIn('menu_id', $railAllowed)->isNotEmpty()
                || (in_array($menu->menu_id, $railAllowed) && !empty($menu->menu_route));
        });

        if ($visible->isNotEmpty()) {
            $nodes = [];
            foreach ($visible as $menu) {
                $kids = $menu->children->whereIn('menu_id', $railAllowed);

                if ($kids->isEmpty()) {
                    $nodes[] = ['label' => $menu->menu_name, 'icon' => $menu->menu_icon, 'url' => $railRouteUrl($menu->menu_route), 'active' => $railRouteOn($menu->menu_route), 'children' => []];
                } else {
                    $children = [];
                    foreach ($kids as $kid) {
                        $children[] = ['label' => $kid->menu_name, 'url' => $railRouteUrl($kid->menu_route), 'active' => $railRouteOn($kid->menu_route), 'children' => []];
                    }
                    $nodes[] = ['label' => $menu->menu_name, 'icon' => $menu->menu_icon, 'url' => null, 'active' => collect($children)->contains('active', true), 'children' => $children];
                }
            }

            $railRoots[] = [
                'name' => $root->menu_name,
                'icon' => $root->menu_icon,
                'url' => null,
                'active' => collect($nodes)->contains(fn ($n) => $n['active']),
                'nodes' => $nodes,
            ];
        } elseif (!empty($root->menu_route)) {
            // a root with no sub menus is a plain link
            $railRoots[] = [
                'name' => $root->menu_name,
                'icon' => $root->menu_icon,
                'url' => $railRouteUrl($root->menu_route),
                'active' => $railRouteOn($root->menu_route),
                'nodes' => [],
            ];
        }
    }

    // Settings (admin and a few role-limited links) come from the hardcoded list collected in sidebar_menu.
    $railUserRoles = auth()->user()->roles();
    $railSettingsItems = $railSettings->unique('url')->reject(fn ($i) => $i['group'] === 'Vendor')->values();
    if (!in_array('admin', $railUserRoles) && auth()->user()->hasRole('PURCHACCESS') && Route::has('vendors')) {
        $railSettingsItems->push(['label' => 'Vendors', 'group' => 'Setting', 'url' => route('vendors')]);
    }

    $railSettingsNodes = [];
    foreach ($railSettingsItems->groupBy('group') as $group => $list) {
        $links = $list->map(fn ($i) => ['label' => $i['label'], 'url' => $i['url'], 'active' => $railUrlOn($i['url']), 'children' => []])->values()->all();

        if (in_array($group, ['Global Settings', 'Setting'])) {
            array_push($railSettingsNodes, ...$links);   // these have no group title of their own
        } else {
            $railSettingsNodes[] = ['label' => $group, 'url' => null, 'active' => collect($links)->contains('active', true), 'children' => $links];
        }
    }

    $railGearIcon = 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.14.32.22.66.22 1H21a2 2 0 0 1 0 4h-.09c-.34 0-.68.08-1 .22z';

    $railSections = [['Menu', $railRoots]];
    if (!empty($railSettingsNodes)) {
        $railSections[] = ['Setup', [[
            'name' => 'Settings',
            'icon' => $railGearIcon,
            'url' => null,
            'active' => collect($railSettingsNodes)->contains(fn ($n) => $n['active']),
            'nodes' => $railSettingsNodes,
        ]]];
    }
@endphp

<aside class="sbr" aria-label="Main menu (collapsed)">

    {{-- profile: just the avatar here; the full card and its menu are in the expanded sidebar --}}
    <div class="sbr-me">
        <a href="{{ route('profile.showx') }}" class="sbr-row" title="{{ auth()->user()->name }}">
            <img class="js-user-avatar sbr-profile__img" src="{{ auth()->user()->profile_photo_url ?? asset('images/avatar-default.png') }}"
                alt="" width="32" height="32">
        </a>
    </div>

    <div class="sbr-top">
        <button type="button" class="sbr-row" title="Search menu"
            @click="toggleRail(); $nextTick(() => document.querySelector('.sb-rail .sb-search')?.focus())">
            <svg class="sbr-ic" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z" />
            </svg>
        </button>
    </div>

    <nav class="sbr-nav sidebar-scroll">
        @foreach ($railSections as [$sectionTitle, $sectionRoots])
            <p class="sbr-section" aria-hidden="true"></p>

            <ul class="sbr-list">
                @foreach ($sectionRoots as $r)
                    <li class="sbr-root"
                        x-data="{ fly: false, fs: '',
                            place(el) {
                                const b = el.getBoundingClientRect();
                                this.fs = b.top > window.innerHeight / 2
                                    ? 'bottom:' + Math.max(8, window.innerHeight - b.bottom) + 'px;max-height:' + Math.max(160, b.bottom - 16) + 'px'
                                    : 'top:' + b.top + 'px;max-height:' + Math.max(160, window.innerHeight - b.top - 8) + 'px';
                            } }"
                        @mouseenter="place($el); fly = true"
                        @mouseleave="fly = false">

                        @if (empty($r['nodes']))
                            <a href="{{ $r['url'] }}" title="{{ $r['name'] }}" class="sbr-row {{ $r['active'] ? 'is-active' : '' }}">
                                <svg class="sbr-ic" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $r['icon'] }}" /></svg>
                            </a>
                        @else
                            <button type="button" class="sbr-row {{ $r['active'] ? 'is-active' : '' }}" aria-label="{{ $r['name'] }}"
                                :aria-expanded="fly.toString()" @click="place($el); fly = true">
                                <svg class="sbr-ic" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $r['icon'] }}" /></svg>
                            </button>

                            <div class="sbr-fly" x-show="fly" x-cloak :style="fs" @keydown.escape.window="fly = false"
                                x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-x-1"
                                x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                                @php
                                    // long modules (e.g. Purchasing) flow into up to 3 columns; a group is never split across columns
                                    $flyRows = collect($r['nodes'])->sum(fn ($n) => empty($n['children']) ? 1 : count($n['children']) + 1);
                                    $flyCols = max(1, min(3, (int) ceil($flyRows / 12)));
                                @endphp
                                <div class="sbr-fly__card" style="--cols: {{ $flyCols }}">
                                    <p class="sbr-fly__title">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $r['icon'] }}" /></svg>
                                        {{ $r['name'] }}
                                    </p>
                                    <div class="sbr-fly__cols">
                                        @foreach ($r['nodes'] as $n)
                                            <div class="sbr-fly__sec">
                                                @if (empty($n['children']))
                                                    <a href="{{ $n['url'] }}" class="sbr-fly__link {{ $n['active'] ? 'is-active' : '' }}">
                                                        @if (!empty($n['icon']))
                                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $n['icon'] }}" /></svg>
                                                        @endif
                                                        <span>{{ $n['label'] }}</span>
                                                    </a>
                                                @else
                                                    <p class="sbr-fly__group">
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ !empty($n['icon']) ? $n['icon'] : 'M3 7.5A1.5 1.5 0 0 1 4.5 6h4.38a1.5 1.5 0 0 1 1.06.44l1.12 1.12a1.5 1.5 0 0 0 1.06.44H19.5A1.5 1.5 0 0 1 21 9.5v8a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5z' }}" /></svg>
                                                        <span>{{ $n['label'] }}</span>
                                                    </p>
                                                    @foreach ($n['children'] as $c)
                                                        <a href="{{ $c['url'] }}" class="sbr-fly__link {{ $c['active'] ? 'is-active' : '' }}"><span>{{ $c['label'] }}</span></a>
                                                    @endforeach
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>

    <div class="sbr-bottom">
        <a href="{{ route('manual') }}" class="sbr-row" title="Manual Book">
            <svg class="sbr-ic" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11" />
            </svg>
        </a>

        {{-- drives the real light/dark checkbox (#light-switch) that sits in the expanded sidebar --}}
        <label for="light-switch" class="sbr-row cursor-pointer" title="Switch light / dark">
            <svg class="sbr-ic sbr-dm-moon" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" /></svg>
            <svg class="sbr-ic sbr-dm-sun" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
        </label>
    </div>
</aside>

<script>
    // Docked sidebar: give the header the exact colour of the page right below it.
    // The page may paint its own background (not just the body), so read it instead of guessing a palette colour.
    (function () {
        const header = document.querySelector('body > header');
        if (!header) return;

        function paint() {
            const r = header.getBoundingClientRect();
            // Skip overlays (fixed/absolute-positioned backdrops, modals, loaders) and any translucent colour:
            // copying a "black at 40%" backdrop made the header look permanently dimmed.
            const stack = document.elementsFromPoint(r.left + 3, Math.min(window.innerHeight - 1, r.bottom + 3));
            const main = document.querySelector('body > main');
            for (const start of stack) {
                if (main && !main.contains(start) && start !== document.body) continue;
                let el = start, overlay = false;
                for (let n = el; n && n !== document.documentElement; n = n.parentElement) {
                    if (getComputedStyle(n).position === 'fixed') { overlay = true; break; }
                }
                if (overlay) continue;
                while (el && el !== document.documentElement) {
                    const c = getComputedStyle(el).backgroundColor;
                    const m = c && c.match(/^rgba?\(([^)]+)\)$/);
                    if (m) {
                        const p = m[1].split(/[,/\s]+/).filter(Boolean);
                        const alpha = p.length > 3 ? parseFloat(p[3]) : 1;
                        if (alpha >= 1) {
                            header.style.setProperty('background-color', c, 'important');
                            return;
                        }
                    }
                    el = el.parentElement;
                }
            }
            header.style.removeProperty('background-color');   // nothing painted: the stylesheet fallback applies
        }

        const run = () => requestAnimationFrame(paint);
        document.addEventListener('DOMContentLoaded', run);
        window.addEventListener('load', run);
        new MutationObserver(run).observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-rail'] });
        setTimeout(run, 400);
    })();
</script>
