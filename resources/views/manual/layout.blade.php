<x-app-layout>

    @php
        $allowed = collect($allowedMenuIds ?? [])->all();
        $slugOf = fn ($menu) => \Illuminate\Support\Str::slug($menu->menu_slug ?? $menu->menu_name);

        $rootSlug = request()->segment(2);
        $parentSlug = request()->segment(3);
        $childSlug = request()->segment(4);

        // ---- Which manual file to show ("layout" and "partials" are the shell, never a page) ----
        $viewName = null;
        if ($rootSlug && !in_array($rootSlug, ['layout', 'partials'], true)) {
            if (!$parentSlug) {
                $candidates = ["manual.$rootSlug"];
            } else {
                $candidates = array_filter([
                    $childSlug ? "manual.$rootSlug.$parentSlug.$childSlug" : null,
                    "manual.$rootSlug.$parentSlug",
                ]);
            }
            foreach ($candidates as $candidate) {
                if (view()->exists($candidate)) {
                    $viewName = $candidate;
                    break;
                }
            }
        }

        // ---- Menu tree (same visibility rules as the main sidebar) + flat page list for prev / next ----
        $sections = [];
        $flatPages = [];
        $current = null;

        foreach ($rootMenus ?? [] as $rootMenu) {
            $rSlug = $slugOf($rootMenu);
            $groups = [];

            foreach ($rootMenu->children as $parentMenu) {
                $pSlug = $slugOf($parentMenu);
                $children = $parentMenu->children->whereIn('menu_id', $allowed);
                $pages = [];

                if ($children->isEmpty()) {
                    if (!in_array($parentMenu->menu_id, $allowed) || empty($parentMenu->menu_route)) {
                        continue;
                    }
                    $pages[] = [
                        'name' => $parentMenu->menu_name,
                        'group' => null,
                        'url' => route('manual', [$rSlug, $pSlug]),
                        'active' => $rootSlug === $rSlug && $parentSlug === $pSlug,
                        'ready' => view()->exists("manual.$rSlug.$pSlug"),
                    ];
                    $groupName = null;
                } else {
                    foreach ($children as $childMenu) {
                        $cSlug = $slugOf($childMenu);
                        $pages[] = [
                            'name' => $childMenu->menu_name,
                            'group' => $parentMenu->menu_name,
                            'url' => route('manual', [$rSlug, $pSlug, $cSlug]),
                            'active' => $rootSlug === $rSlug && $parentSlug === $pSlug && $childSlug === $cSlug,
                            'ready' => view()->exists("manual.$rSlug.$pSlug.$cSlug"),
                        ];
                    }
                    $groupName = $parentMenu->menu_name;
                }

                foreach ($pages as $i => $page) {
                    $pages[$i]['section'] = $rootMenu->menu_name;
                    $pages[$i]['search'] = mb_strtolower($rootMenu->menu_name . ' ' . $page['group'] . ' ' . $page['name']);
                    if ($page['active']) {
                        $current = $pages[$i];
                    }
                    $flatPages[] = $pages[$i];
                }

                $groups[] = [
                    'name' => $groupName,
                    'pages' => $pages,
                    'search' => implode(' | ', array_column($pages, 'search')),
                    'active' => in_array(true, array_column($pages, 'active'), true),
                ];
            }

            if (!$groups) {
                continue;
            }

            $sectionPages = array_merge(...array_column($groups, 'pages'));

            $sections[] = [
                'name' => $rootMenu->menu_name,
                'icon' => $rootMenu->menu_icon,
                'groups' => $groups,
                'search' => implode(' | ', array_column($sectionPages, 'search')),
                'active' => $rootSlug === $rSlug,
                'total' => count($sectionPages),
                'ready' => count(array_filter($sectionPages, fn ($p) => $p['ready'])),
            ];
        }

        // ---- Title, breadcrumb and neighbours of the open page ----
        $isFaq = $rootSlug === 'faq';
        $lastSlug = $childSlug ?: ($parentSlug ?: $rootSlug);

        if ($isFaq) {
            $pageTitle = 'Frequently Asked Questions';
            $crumbs = ['FAQ'];
        } else {
            $pageTitle = $current['name'] ?? \Illuminate\Support\Str::headline((string) $lastSlug);
            $crumbs = $current
                ? array_values(array_filter([$current['section'], $current['group'], $current['name']]))
                : array_map(fn ($s) => \Illuminate\Support\Str::headline($s), array_values(array_filter([$rootSlug, $parentSlug, $childSlug])));
        }

        $readyPages = array_values(array_filter($flatPages, fn ($p) => $p['ready']));
        $position = $current ? array_search($current['url'], array_column($readyPages, 'url'), true) : false;
        $prevPage = $position !== false ? ($readyPages[$position - 1] ?? null) : null;
        $nextPage = $position !== false ? ($readyPages[$position + 1] ?? null) : null;
    @endphp

    @include('manual.partials.styles')
    @include('manual.partials.script')

    <div class="mb" x-data="manualBook()" @keydown.window="mbKey($event)">

        @include('manual.partials.sidebar')

        <div class="mb-backdrop" x-show="mbDrawer" x-cloak @click="mbDrawer = false"></div>

        <div class="mb-main" x-ref="scroll" @scroll.passive="mbScroll()">

            {{-- ===== Top bar ===== --}}
            <div class="mb-bar">
                <button type="button" class="mb-icon-btn mb-burger" @click="mbDrawer = true" aria-label="Open menu">
                    <i class="fas fa-bars"></i>
                </button>

                <nav class="mb-crumbs">
                    <a href="{{ route('manual') }}">Manual Book</a>
                    @if ($rootSlug)
                        @foreach ($crumbs as $crumb)
                            <i class="fas fa-chevron-right"></i>
                            <span @class(['is-last' => $loop->last])>{{ $crumb }}</span>
                        @endforeach
                    @endif
                </nav>

                <div class="mb-lang" x-show="mbHasLang" x-cloak>
                    <button type="button" :class="{ 'is-on': mbLang === 'id' }" @click="mbSetLang('id')">ID</button>
                    <button type="button" :class="{ 'is-on': mbLang === 'en' }" @click="mbSetLang('en')">EN</button>
                </div>

                <span class="mb-progress" :style="'width:' + mbProgress + '%'"></span>
            </div>

            @if (!$rootSlug)

                @include('manual.partials.home')

            @else

                <div class="mb-page">
                    <article class="mb-article">

                        <header class="mb-head">
                            <p class="mb-eyebrow">
                                {{ $isFaq ? 'Help center' : implode(' / ', array_slice($crumbs, 0, -1)) }}
                            </p>
                            <h1>{{ $pageTitle }}</h1>
                            @if ($isFaq)
                                <p class="mb-sub">Common questions regarding the system.</p>
                            @elseif ($viewName)
                                <p class="mb-meta" x-show="mbMinutes" x-cloak>
                                    <span x-show="mbToc.length">
                                        <i class="far fa-list-alt"></i>
                                        <span x-text="mbToc.length + (mbToc.length > 1 ? ' chapters' : ' chapter')"></span>
                                    </span>
                                    <span>
                                        <i class="far fa-clock"></i>
                                        <span x-text="mbMinutes + ' min read'"></span>
                                    </span>
                                </p>
                            @endif
                        </header>

                        @if ($viewName)
                            <div class="mb-doc" x-ref="doc" @click="mbDocClick($event)">
                                @include($viewName)
                            </div>
                        @else
                            <div class="mb-empty">
                                <i class="fas fa-pen-nib"></i>
                                <h2>This page is being written</h2>
                                <p>The guide for this menu is not available yet. Please check back later.</p>
                                <a href="{{ route('manual') }}" class="mb-btn">Back to Manual Book</a>
                            </div>
                        @endif

                        @if ($prevPage || $nextPage)
                            <nav class="mb-pager">
                                @if ($prevPage)
                                    <a href="{{ $prevPage['url'] }}">
                                        <small><i class="fas fa-arrow-left"></i> Previous</small>
                                        <strong>{{ $prevPage['name'] }}</strong>
                                    </a>
                                @else
                                    <span></span>
                                @endif
                                @if ($nextPage)
                                    <a href="{{ $nextPage['url'] }}" class="is-next">
                                        <small>Next <i class="fas fa-arrow-right"></i></small>
                                        <strong>{{ $nextPage['name'] }}</strong>
                                    </a>
                                @endif
                            </nav>
                        @endif
                    </article>

                    {{-- ===== On this page ===== --}}
                    <aside class="mb-toc" x-show="mbToc.length" x-cloak>
                        <p class="mb-label">On this page</p>
                        <ul>
                            <template x-for="item in mbToc" :key="item.id">
                                <li>
                                    <button type="button" @click="mbGo(item.id)" x-text="item.title"
                                        :class="{ 'is-on': mbActiveChapter === item.id }"></button>
                                    <ul x-show="item.subs.length && mbActiveChapter === item.id">
                                        <template x-for="sub in item.subs" :key="sub.id">
                                            <li>
                                                <button type="button" @click="mbGo(sub.id)" x-text="sub.title"
                                                    :class="{ 'is-on': mbActive === sub.id }"></button>
                                            </li>
                                        </template>
                                    </ul>
                                </li>
                            </template>
                        </ul>
                        <button type="button" class="mb-top" @click="mbToTop()">
                            <i class="fas fa-arrow-up"></i> Back to top
                        </button>
                    </aside>
                </div>

            @endif
        </div>

        {{-- ===== Screenshot viewer ===== --}}
        <div class="mb-zoom" x-show="mbZoom" x-cloak x-transition.opacity @click="mbZoom = null">
            <button type="button" aria-label="Close"><i class="fas fa-times"></i></button>
            <img :src="mbZoom?.src" alt="">
            <p x-show="mbZoom?.caption" x-text="mbZoom?.caption"></p>
        </div>
    </div>

</x-app-layout>
