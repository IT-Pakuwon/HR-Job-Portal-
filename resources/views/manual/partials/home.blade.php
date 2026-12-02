{{-- Manual Book landing page (/manual). Uses $sections and $readyPages built in manual/layout. --}}
@php
    // Sections with at least one written guide get a card; the rest become "Coming soon" chips.
    $liveSections  = array_values(array_filter($sections, fn ($s) => $s['ready'] > 0));
    $laterSections = array_values(array_filter($sections, fn ($s) => $s['ready'] === 0));

    // Popular shortcuts: the first written guide with each of these names
    $popular = collect(['Ticket Support', 'Budget', 'Booking Car', 'Meeting Room', 'Item Request', 'Access Request'])
        ->map(fn ($name) => collect($readyPages)->firstWhere('name', $name))
        ->filter()
        ->values();

    $chev  = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8l4 4 4-4"/></svg>';
    $arrow = '<i class="fas fa-arrow-right"></i>';
@endphp

<div class="mb-home">

    <header class="mb-hero">
        <div>
            <h1>What do you need help with<span>?</span></h1>
            <p class="mb-sub">Step-by-step guides for every menu you have access to.</p>
        </div>

        <label class="mb-search mb-search-lg">
            <i class="fas fa-search"></i>
            <input type="text" x-model="mbQuery" placeholder="Search a menu, e.g. ticket, budget..." autocomplete="off">
            <kbd x-show="!mbQuery">/</kbd>
            <button type="button" x-show="mbQuery" x-cloak @click="mbQuery = ''" aria-label="Clear search">
                <i class="fas fa-times"></i>
            </button>
        </label>
    </header>

    @if ($popular->isNotEmpty())
        <div class="mb-popular" x-show="!mbQuery">
            <small>Popular</small>
            @foreach ($popular as $page)
                <a href="{{ $page['url'] }}" class="mb-chip">{{ $page['name'] }}</a>
            @endforeach
        </div>
    @endif

    <a href="{{ route('manual', ['faq']) }}" class="mb-faq-link" x-show="!mbQuery">
        <span class="mb-card-icon"><i class="far fa-question-circle"></i></span>
        <span>
            <strong>Frequently Asked Questions</strong>
            <small>Quick answers about accounts, approvals, budget, item codes and tickets.</small>
        </span>
        <i class="fas fa-arrow-right"></i>
    </a>

    <div class="mb-grid">
        @foreach ($liveSections as $section)
            @php
                // A long card folds its groups into sections; the first one starts open.
                $pageCount = array_sum(array_map(fn ($g) => count($g['pages']), $section['groups']));
                $foldKeys  = [];
                foreach ($section['groups'] as $gi => $g) {
                    if (!empty($g['name'])) {
                        $foldKeys[] = $gi;
                    }
                }
                $fold = $pageCount > 12 && count($foldKeys) > 1;
            @endphp

            <section class="mb-card" data-search="{{ $section['search'] }}" x-show="mbMatch($el.dataset.search)"
                @if ($fold) x-data="{ open: [{{ $foldKeys[0] }}], keys: [{{ implode(',', $foldKeys) }}] }" @endif>
                <div class="mb-card-head">
                    <span class="mb-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="{{ $section['icon'] ?: 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2V5zm0 12h15' }}" />
                        </svg>
                    </span>
                    <span>
                        <h2>{{ $section['name'] }}</h2>
                        <small>{{ $section['ready'] }} of {{ $section['total'] }} {{ $section['total'] > 1 ? 'guides' : 'guide' }}</small>
                    </span>
                    @if ($fold)
                        <button type="button" class="mb-tool" x-show="!mbQuery"
                            @click="open = open.length === keys.length ? [] : [...keys]"
                            x-text="open.length === keys.length ? 'Collapse all' : 'Expand all'"></button>
                    @endif
                </div>

                <div class="mb-card-body">
                    @foreach ($section['groups'] as $gi => $group)
                        @php
                            // Written guides first, "Soon" ones last
                            $pages = collect($group['pages'])->sortBy(fn ($p) => $p['ready'] ? 0 : 1)->values()->all();
                        @endphp

                        @if ($fold && $group['name'])
                            <div class="mb-acc" data-search="{{ $group['search'] }}" x-show="mbMatch($el.dataset.search)">
                                <button type="button" class="mb-acc-head"
                                    @click="open.includes({{ $gi }}) ? open = open.filter(k => k !== {{ $gi }}) : open.push({{ $gi }})"
                                    :aria-expanded="(mbQuery || open.includes({{ $gi }})) ? 'true' : 'false'"
                                    :class="{ 'is-open': mbQuery || open.includes({{ $gi }}) }">
                                    <span>{{ $group['name'] }}</span>
                                    <em>{{ count($pages) }}</em>
                                    {!! $chev !!}
                                </button>
                                <div x-show="mbQuery || open.includes({{ $gi }})" x-collapse>
                                    <div class="mb-acc-pages">
                                        @foreach ($pages as $page)
                                            <a href="{{ $page['url'] }}" @class(['is-soon' => !$page['ready']])
                                                data-search="{{ $page['search'] }}" x-show="mbMatch($el.dataset.search)">
                                                <span>{{ $page['name'] }}</span>
                                                @if ($page['ready']) {!! $arrow !!} @else <em>Soon</em> @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            @if ($group['name'])
                                <p class="mb-card-group" data-search="{{ $group['search'] }}" x-show="mbMatch($el.dataset.search)">
                                    {{ $group['name'] }}
                                </p>
                            @endif
                            @foreach ($pages as $page)
                                <a href="{{ $page['url'] }}" @class(['is-soon' => !$page['ready']])
                                    data-search="{{ $page['search'] }}" x-show="mbMatch($el.dataset.search)">
                                    <span>{{ $page['name'] }}</span>
                                    @if ($page['ready']) {!! $arrow !!} @else <em>Soon</em> @endif
                                </a>
                            @endforeach
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if ($laterSections)
        <div class="mb-later" x-show="!mbQuery">
            <h3>Coming soon</h3>
            <div class="mb-later-row">
                @foreach ($laterSections as $section)
                    <span class="mb-chip is-later">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                            <path d="{{ $section['icon'] ?: 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2V5zm0 12h15' }}" />
                        </svg>
                        {{ $section['name'] }} <b>{{ $section['total'] }}</b>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @php
        $allSearch = implode(' | ', array_column($liveSections, 'search'));
    @endphp
    <div class="mb-empty" data-search="{{ $allSearch }}" x-show="mbQuery && !mbMatch($el.dataset.search)" x-cloak>
        <i class="fas fa-search"></i>
        <h2>No guide found</h2>
        <p>Try another keyword, or check the FAQ.</p>
    </div>
</div>
