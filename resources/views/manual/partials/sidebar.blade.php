{{-- Manual Book navigation. Uses $sections built in manual/layout. --}}
<aside class="mb-side" :class="{ 'is-open': mbDrawer }">

    <a href="{{ route('manual') }}" class="mb-brand">
        <span class="mb-brand-icon"><i class="fas fa-book-open"></i></span>
        <span>
            <strong>Manual Book</strong>
            <small>User support guide</small>
        </span>
    </a>

    <label class="mb-search">
        <i class="fas fa-search"></i>
        <input type="text" x-model="mbQuery" x-ref="sideSearch" placeholder="Search menu..." autocomplete="off">
        <kbd x-show="!mbQuery">/</kbd>
        <button type="button" x-show="mbQuery" x-cloak @click="mbQuery = ''" aria-label="Clear search">
            <i class="fas fa-times"></i>
        </button>
    </label>

    <nav class="mb-nav">
        <a href="{{ route('manual') }}" @class(['mb-link', 'is-active' => !request()->segment(2)]) x-show="!mbQuery">
            <i class="fas fa-home"></i> Home
        </a>
        <a href="{{ route('manual', ['faq']) }}" @class(['mb-link', 'is-active' => request()->segment(2) === 'faq'])
            x-show="mbMatch('faq frequently asked questions')">
            <i class="far fa-question-circle"></i> FAQ
        </a>

        <p class="mb-label" x-show="!mbQuery">Guides</p>

        @php
            // Menus with written guides first; menus with none yet sit below, dimmed
            $sideLive  = array_values(array_filter($sections, fn ($s) => $s['ready'] > 0));
            $sideLater = array_values(array_filter($sections, fn ($s) => $s['ready'] === 0));
        @endphp

        @foreach (array_merge($sideLive, $sideLater) as $section)
            @if ($sideLater && $loop->index === count($sideLive))
                <p class="mb-label" x-show="!mbQuery">Coming soon</p>
            @endif

            <div class="mb-section" x-data="{ open: {{ $section['active'] ? 'true' : 'false' }} }"
                data-search="{{ $section['search'] }}" x-show="mbMatch($el.dataset.search)">

                <button type="button" @class(['mb-section-btn', 'is-active' => $section['active'], 'is-empty' => $section['ready'] === 0]) @click="open = !open">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="{{ $section['icon'] ?: 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2V5zm0 12h15' }}" />
                    </svg>
                    <span>{{ $section['name'] }}</span>
                    @if ($section['ready'] > 0)
                        <b class="mb-count">{{ $section['ready'] }}</b>
                    @endif
                    <i class="fas fa-chevron-right" :class="{ 'is-open': open || mbQuery }"></i>
                </button>

                <div class="mb-tree" x-show="open || mbQuery" x-cloak>
                    @foreach ($section['groups'] as $group)
                        @if ($group['name'])
                            <div x-data="{ sub: {{ $group['active'] ? 'true' : 'false' }} }"
                                data-search="{{ $group['search'] }}" x-show="mbMatch($el.dataset.search)">
                                <button type="button" class="mb-group-btn" @click="sub = !sub">
                                    <span>{{ $group['name'] }}</span>
                                    <i class="fas fa-chevron-right" :class="{ 'is-open': sub || mbQuery }"></i>
                                </button>
                                <div class="mb-tree" x-show="sub || mbQuery" x-cloak>
                                    @foreach ($group['pages'] as $page)
                                        <a href="{{ $page['url'] }}" @class(['mb-leaf', 'is-active' => $page['active'], 'is-soon' => !$page['ready']])
                                            data-search="{{ $page['search'] }}" x-show="mbMatch($el.dataset.search)">
                                            <span>{{ $page['name'] }}</span>
                                            @unless ($page['ready'])
                                                <em>Soon</em>
                                            @endunless
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @foreach ($group['pages'] as $page)
                                <a href="{{ $page['url'] }}" @class(['mb-leaf', 'is-active' => $page['active'], 'is-soon' => !$page['ready']])
                                    data-search="{{ $page['search'] }}" x-show="mbMatch($el.dataset.search)">
                                    <span>{{ $page['name'] }}</span>
                                    @unless ($page['ready'])
                                        <em>Soon</em>
                                    @endunless
                                </a>
                            @endforeach
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach

        @php
            $allSearch = 'faq frequently asked questions | ' . implode(' | ', array_column($sections, 'search'));
        @endphp
        <p class="mb-none" data-search="{{ $allSearch }}" x-show="!mbMatch($el.dataset.search)" x-cloak>
            No menu matches your search.
        </p>
    </nav>
</aside>
