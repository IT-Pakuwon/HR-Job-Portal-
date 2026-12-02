@props([
    'subtitle'      => 'Breakdown',
    'chartId'       => 'breakdown-' . uniqid(),
    'height'        => 220,
    'color'         => 'green',

    {{-- Series values & labels --}}
    'series'        => [],
    'labels'        => [],

    {{-- Optional per-segment colors (hex array) --}}
    'colors'        => [],

    {{-- Center label & value --}}
    'totalLabel'    => 'Total',
    'totalValue'    => '0',
    'totalValueId'  => '',
])

@php
    $hex = [
        'violet' => ['#8B5CF6', '#7C3AED'],
        'blue'   => ['#3B82F6', '#06B6D4'],
        'green'  => ['#10B981', '#0D9488'],
        'orange' => ['#F59E0B', '#D97706'],
        'red'    => ['#EF4444', '#F43F5E'],
        'pink'   => ['#EC4899', '#C026D3'],
        'cyan'   => ['#06B6D4', '#3B82F6'],
    ];
    $c = $hex[$color] ?? $hex['green'];

    $seriesArr  = is_string($series) ? json_decode($series, true)  : $series;
    $labelsArr  = is_string($labels) ? json_decode($labels, true)  : $labels;
    $colorsArr  = is_string($colors) ? json_decode($colors, true)  : $colors;

    $titleStr = implode(' · ', $labelsArr ?: ['Used', 'Reserved', 'Remaining']);

    $config = [
        'series'       => $seriesArr,
        'labels'       => $labelsArr,
        'colors'       => $colorsArr,
        'height'       => (int)$height,
        'totalLabel'   => $totalLabel,
        'totalValue'   => $totalValue,
        'totalValueId' => $totalValueId,
    ];
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:shadow-lg dark:border-slate-700/60 dark:bg-slate-900']) }}>

    {{-- Gradient accent bar --}}
    <div class="absolute inset-x-0 top-0 h-0.75"
         style="background: linear-gradient(to right, {{ $c[0] }}, {{ $c[1] }})"></div>

    {{-- Header --}}
    <div class="px-5 pt-5 pb-0">
        <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
            {{ $subtitle }}
        </p>
        <h3 class="mt-0.5 text-sm font-bold text-slate-800 dark:text-white">{{ $titleStr }}</h3>
    </div>

    {{-- Chart --}}
    <div class="px-2 pb-3 pt-0">
        <div id="{{ $chartId }}"
             data-chart-type="breakdown-donut"
             data-config="{{ json_encode($config) }}"
             @if($totalValueId) data-total-value-id="{{ $totalValueId }}" @endif>
        </div>
    </div>

</div>

@once
    @push('scripts')
        <script src="{{ asset('assets/js/card-chart/breakdown-donut-card.js') }}"></script>
    @endpush
@endonce
