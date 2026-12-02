@props([
    'title'      => 'Bubble Chart',
    'subtitle'   => '',
    'chartId'    => 'bubble-' . uniqid(),
    'height'     => 300,
    'color'      => 'blue',
    'series'     => [],
    'xLabel'     => 'Price (M)',
    'yLabel'     => 'Yield (%)',
])

@php
    $hex = ['violet'=>['#8B5CF6','#7C3AED'],'blue'=>['#3B82F6','#06B6D4'],'green'=>['#10B981','#0D9488'],'orange'=>['#F59E0B','#D97706'],'red'=>['#EF4444','#F43F5E'],'pink'=>['#EC4899','#C026D3'],'cyan'=>['#06B6D4','#3B82F6']];
    $c = $hex[$color] ?? $hex['blue'];
    $config = ['series' => is_string($series) ? json_decode($series,true) : $series, 'height' => (int)$height, 'color' => $color, 'xLabel' => $xLabel, 'yLabel' => $yLabel];
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:shadow-lg dark:border-slate-700/60 dark:bg-slate-900']) }}>
    <div class="absolute inset-x-0 top-0 h-0.75" style="background:linear-gradient(to right,{{ $c[0] }},{{ $c[1] }})"></div>

    <div class="flex items-start justify-between px-5 pt-5 pb-1">
        <div>
            @if($subtitle)<p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ $subtitle }}</p>@endif
            <h3 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white">{{ $title }}</h3>
        </div>
    </div>

    <div class="px-2 pb-3 pt-1">
        <div id="{{ $chartId }}" data-chart-type="bubble" data-config="{{ json_encode($config) }}"></div>
    </div>
</div>

@once
    @push('scripts')
        <script src="{{ asset('assets/js/card-chart/bubble-chart.js') }}"></script>
    @endpush
@endonce
