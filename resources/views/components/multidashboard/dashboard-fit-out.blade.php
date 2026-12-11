@php $dashCd = 'DASHFITOUT'; @endphp
@php $hdr = \App\Services\Dashboard\DashboardLayout::header($dashCd); @endphp
{{-- Fit Out Dashboard: the approval panel (Waiting Approval / Approval History) plus Reminder Report. Waiting Evaluation Vendor and
     My Activity are added to the tab bar by index.blade.php. KPI cards and tabs are blocks (blocks/dashboard-fit-out/) arranged in Dashboard Setup. --}}
<div class="space-y-4" x-data="{ panel: null }">

    @push('header-title')
        <div class="min-w-0 leading-tight">
            <h1 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $hdr['title'] }}</h1>
            <p class="truncate text-[0.6875rem] text-slate-500 dark:text-slate-400">{{ $hdr['subtitle'] }}</p>
        </div>
    @endpush
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between lg:hidden">
        <div class="lg:hidden">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ $hdr['title'] }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $hdr['subtitle'] }}</p>
        </div>
    </div>

    <x-multidashboard.dashboard-top :dash-cd="$dashCd"
        :block-data="['doctypes' => $doctypes ?? collect(), 'akses_cc' => $akses_cc ?? false, 'isGA' => $isGA ?? false, 'myPage' => false, 'embedded' => false, 'panelPill' => true]" />

</div>
