@php $dashCd = 'DASHAPPROVAL'; @endphp
<div class="space-y-4" @unless ($embedded ?? false) x-data="{ panel: null }" @endunless>

    @unless ($embedded ?? false)
    @php
        $apprTitle = ($myPage ?? false) ? 'My Page' : 'Approval Dashboard';
        $apprSubtitle = ($myPage ?? false) ? 'Waiting Approval • Approval History • My Document • My Message • My Files' : 'Waiting Approval • Approval History';
    @endphp
    {{-- The title lives in the app header on large screens (see header_new: header-title); smaller screens keep it on the page. --}}
    @push('header-title')
        <div class="min-w-0 leading-tight">
            <h1 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $apprTitle }}</h1>
            <p class="truncate text-[0.6875rem] text-slate-500 dark:text-slate-400">{{ $apprSubtitle }}</p>
        </div>
    @endpush
    {{-- the wrapper stays even though it only holds the small-screen title: My Page's phone CSS hides this first child.
         The auto-refresh button sits in the approval panel's tab bar (panelPill), like on the other dashboards. --}}
    <div class="lg:hidden">
        <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ $apprTitle }}</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $apprSubtitle }}</p>
    </div>

    @endunless
    @if (!(($myPage ?? false) || ($embedded ?? false)))
    {{-- the approval panel (Waiting Approval / Approval History) is this dashboard's "tabs" block, see blocks/dashboard-approval/tabs;
         a component does not see the page's variables, so the ones the panel reads go along --}}
    <x-multidashboard.dashboard-top :dash-cd="$dashCd"
        :block-data="['doctypes' => $doctypes ?? collect(), 'akses_cc' => $akses_cc ?? false, 'isGA' => $isGA ?? false, 'myPage' => false, 'embedded' => false, 'panelPill' => true]" />
    @else
    {{-- My Page / embedded: no top area, the panel stands alone (embedded: the host page owns the refresh button) --}}
    @include('components.panel.approval', ['panelPill' => !($embedded ?? false)])
    @endif
</div>

