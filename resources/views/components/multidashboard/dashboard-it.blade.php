@php $dashCd = 'DASHIT'; @endphp
@php $hdr = \App\Services\Dashboard\DashboardLayout::header($dashCd); @endphp
<div class="space-y-4" x-data="{ panel: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between lg:hidden">

        {{-- The title lives in the app header on large screens (see header_new: header-title); smaller screens keep it on the page. --}}
        @push('header-title')
            <div class="min-w-0 leading-tight">
                <h1 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $hdr['title'] }}</h1>
                <p class="truncate text-[0.6875rem] text-slate-500 dark:text-slate-400">{{ $hdr['subtitle'] }}</p>
            </div>
        @endpush
        <div class="lg:hidden">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ $hdr['title'] }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $hdr['subtitle'] }}</p>
        </div>


    </div>

    <x-multidashboard.dashboard-top :dash-cd="$dashCd" />

</div>

<style>
    #dashboardFilterWrap .select2-selection--single,
    #statusFilterWrap .select2-selection--single {
        height: 34px;
        display: flex;
        align-items: center;
        border-radius: 0.5rem;
        border: 1px solid #cbd5e1;
        background-color: #fff;
        padding: 0 2rem 0 0.75rem;
        font-size: 0.75rem;
        transition: border-color .15s, box-shadow .15s;
    }
    #dashboardFilterWrap .select2-selection--single:hover,
    #statusFilterWrap .select2-selection--single:hover {
        border-color: #94a3b8;
    }
    #dashboardFilterWrap .select2-container--open .select2-selection--single,
    #statusFilterWrap .select2-container--open .select2-selection--single {
        border-color: var(--color-sky-600, #56b1f3);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #56b1f3) 15%, transparent);
    }
    #dashboardFilterWrap .select2-selection__rendered,
    #statusFilterWrap .select2-selection__rendered {
        padding: 0;
        line-height: 32px;
        color: #334155;
    }
    #dashboardFilterWrap .select2-selection__arrow,
    #statusFilterWrap .select2-selection__arrow {
        height: 32px;
        right: 8px;
    }
    #dashboardFilterWrap .select2-selection__arrow b,
    #statusFilterWrap .select2-selection__arrow b {
        border-color: #94a3b8 transparent transparent transparent;
    }

    #dashboardFilterWrap .select2-dropdown,
    #statusFilterWrap .select2-dropdown {
        border-radius: 0.5rem;
        border-color: #c7d2e1;
        overflow: hidden;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
    }
    #dashboardFilterWrap .select2-search__field,
    #statusFilterWrap .select2-search__field {
        border-radius: 0.375rem;
        border: 1px solid #cbd5e1;
        padding: 0.375rem 0.5rem;
        font-size: 0.75rem;
        outline: none;
    }
    #dashboardFilterWrap .select2-search__field:focus,
    #statusFilterWrap .select2-search__field:focus {
        border-color: var(--color-sky-600, #56b1f3);
    }
    #dashboardFilterWrap .select2-results__option,
    #statusFilterWrap .select2-results__option {
        font-size: 0.75rem;
        padding: 0.5rem 0.75rem;
    }
    #dashboardFilterWrap .select2-results__option--highlighted[aria-selected],
    #statusFilterWrap .select2-results__option--highlighted[aria-selected] {
        background-color: var(--color-sky-50, #e3f3ff);
        color: var(--color-sky-800, #1c71ae);
    }
    #dashboardFilterWrap .select2-results__option[aria-selected="true"],
    #statusFilterWrap .select2-results__option[aria-selected="true"] {
        background-color: var(--color-sky-100, #d1ecff);
        color: var(--color-sky-800, #1c71ae);
        font-weight: 600;
    }

    .dark #dashboardFilterWrap .select2-selection--single,
    .dark #statusFilterWrap .select2-selection--single {
        background-color: #334155;
        border-color: #475569;
        color: #e2e8f0;
    }
    .dark #dashboardFilterWrap .select2-selection__rendered,
    .dark #statusFilterWrap .select2-selection__rendered {
        color: #e2e8f0;
    }
    .dark #dashboardFilterWrap .select2-selection__arrow b,
    .dark #statusFilterWrap .select2-selection__arrow b {
        border-color: #94a3b8 transparent transparent transparent;
    }
    .dark #dashboardFilterWrap .select2-dropdown,
    .dark #statusFilterWrap .select2-dropdown {
        background-color: #1e293b;
        border-color: #475569;
    }
    .dark #dashboardFilterWrap .select2-search__field,
    .dark #statusFilterWrap .select2-search__field {
        background-color: #334155;
        border-color: #475569;
        color: #e2e8f0;
    }
    .dark #dashboardFilterWrap .select2-results__option,
    .dark #statusFilterWrap .select2-results__option {
        color: #e2e8f0;
    }
    .dark #dashboardFilterWrap .select2-results__option--highlighted[aria-selected],
    .dark #statusFilterWrap .select2-results__option--highlighted[aria-selected] {
        background-color: var(--color-sky-800, #1c71ae);
        color: #fff;
    }
    .dark #dashboardFilterWrap .select2-results__option[aria-selected="true"],
    .dark #statusFilterWrap .select2-results__option[aria-selected="true"] {
        background-color: var(--color-sky-900, #124d79);
        color: #fff;
    }
</style>

<script>
    // KPI cards jump to their tab; a non-zero count on an action card gets the accent colour.
    document.querySelectorAll('.dsh-kpi').forEach(function (card) {
        card.addEventListener('click', function () {
            var tab = document.getElementById('tab-' + card.dataset.openTab);
            if (tab) tab.click();
        });
        var n = card.querySelector('.dsh-kpi-n');
        if (n) new MutationObserver(function () {
            n.classList.toggle('dsh-has', (parseInt(n.textContent, 10) || 0) > 0);
        }).observe(n, { childList: true, characterData: true, subtree: true });
    });

    // Ring the KPI card whose tab is showing (dashit.js marks the active tab with .dsh-tab-on).
    (function () {
        var cards = document.querySelectorAll('.dsh-kpi[data-open-tab]');
        function sync() {
            cards.forEach(function (c) {
                var tab = document.getElementById('tab-' + c.dataset.openTab);
                c.classList.toggle('dsh-kpi-on', !!tab && tab.classList.contains('dsh-tab-on'));
            });
        }
        var mo = new MutationObserver(sync);
        document.querySelectorAll('.dsh-tabbar button[id^="tab-"]').forEach(function (b) {
            mo.observe(b, { attributes: true, attributeFilter: ['class'] });
        });
        sync();
    })();
</script>

<script src="{{ asset('assets/js/multidashboard/dashit.js') }}?v={{ file_exists(public_path('assets/js/multidashboard/dashit.js')) ? filemtime(public_path('assets/js/multidashboard/dashit.js')) : time() }}"></script>
