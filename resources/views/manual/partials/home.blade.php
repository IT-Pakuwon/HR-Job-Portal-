{{-- Manual Book landing page (/manual). Uses $sections built in manual/layout. --}}
<div class="mb-home">

    <header class="mb-hero">
        <p class="mb-eyebrow">User support guide</p>
        <h1>What do you need help with<span>?</span></h1>
        <p class="mb-sub">Step-by-step guides for every menu you have access to.</p>

        <label class="mb-search mb-search-lg">
            <i class="fas fa-search"></i>
            <input type="text" x-model="mbQuery" placeholder="Search a menu, e.g. ticket, budget, booking..." autocomplete="off">
            <button type="button" x-show="mbQuery" x-cloak @click="mbQuery = ''" aria-label="Clear search">
                <i class="fas fa-times"></i>
            </button>
        </label>
    </header>

    <a href="{{ route('manual', ['faq']) }}" class="mb-faq-link" x-show="!mbQuery">
        <span class="mb-card-icon"><i class="far fa-question-circle"></i></span>
        <span>
            <strong>Frequently Asked Questions</strong>
            <small>Quick answers about accounts, approvals, budget, item codes and tickets.</small>
        </span>
        <i class="fas fa-arrow-right"></i>
    </a>

    <div class="mb-grid">
        @foreach ($sections as $section)
            <section class="mb-card" data-search="{{ $section['search'] }}" x-show="mbMatch($el.dataset.search)">
                <div class="mb-card-head">
                    <span class="mb-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="{{ $section['icon'] ?: 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2V5zm0 12h15' }}" />
                        </svg>
                    </span>
                    <span>
                        <h2>{{ $section['name'] }}</h2>
                        <small>{{ $section['ready'] }} of {{ $section['total'] }} {{ $section['total'] > 1 ? 'guides' : 'guide' }} available</small>
                    </span>
                </div>

                <div class="mb-card-body">
                    @foreach ($section['groups'] as $group)
                        @if ($group['name'])
                            <p class="mb-card-group" data-search="{{ $group['search'] }}" x-show="mbMatch($el.dataset.search)">
                                {{ $group['name'] }}
                            </p>
                        @endif
                        @foreach ($group['pages'] as $page)
                            <a href="{{ $page['url'] }}" @class(['is-soon' => !$page['ready']])
                                data-search="{{ $page['search'] }}" x-show="mbMatch($el.dataset.search)">
                                <span>{{ $page['name'] }}</span>
                                @if ($page['ready'])
                                    <i class="fas fa-arrow-right"></i>
                                @else
                                    <em>Soon</em>
                                @endif
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @php
        $allSearch = implode(' | ', array_column($sections, 'search'));
    @endphp
    <div class="mb-empty" data-search="{{ $allSearch }}" x-show="mbQuery && !mbMatch($el.dataset.search)" x-cloak>
        <i class="fas fa-search"></i>
        <h2>No guide found</h2>
        <p>Try another keyword, or check the FAQ.</p>
    </div>
</div>
