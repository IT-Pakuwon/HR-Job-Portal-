@props([
    'title'          => 'Donut Chart',
    'subtitle'       => '',
    'chartId'        => 'donut-' . uniqid(),
    'height'         => 320,
    'color'          => 'violet',
    'series'         => [],
    'labels'         => [],
    'legendPosition' => 'bottom', {{-- bottom | top | left | right --}}
])

@php
    $hex = ['violet'=>['#8B5CF6','#7C3AED'],'blue'=>['#3B82F6','#06B6D4'],'green'=>['#10B981','#0D9488'],'orange'=>['#F59E0B','#D97706'],'red'=>['#EF4444','#F43F5E'],'pink'=>['#EC4899','#C026D3'],'cyan'=>['#06B6D4','#3B82F6']];
    $c = $hex[$color] ?? $hex['violet'];
    $config = ['series' => is_string($series) ? json_decode($series,true) : $series, 'labels' => is_string($labels) ? json_decode($labels,true) : $labels, 'height' => (int)$height, 'color' => $color, 'legendPosition' => $legendPosition];
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:shadow-lg dark:border-slate-700/60 dark:bg-slate-900']) }}>
    <div class="absolute inset-x-0 top-0 h-0.75" style="background:linear-gradient(to right,{{ $c[0] }},{{ $c[1] }})"></div>

    <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1 px-5 pt-5 pb-1">
        <div>
            @if($subtitle)<p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ $subtitle }}</p>@endif
            <h3 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white">{{ $title }}</h3>
        </div>
        @isset($headerEnd)
            <div class="flex shrink-0 items-center">{{ $headerEnd }}</div>
        @endisset
    </div>

    <div class="px-2 pb-3 pt-1">
        <div id="{{ $chartId }}" data-chart-type="donut" data-config="{{ json_encode($config) }}"></div>
    </div>
</div>

@if($legendPosition === 'right')
    <style>
        #{{ $chartId }} .apx-legend-position-right {
            top: 50% !important;
            transform: translateY(-50%);
        }
    </style>
@endif

@once
    @push('scripts')
        <script src="{{ asset('assets/js/card-chart/donut-chart.js') }}?v={{ filemtime(public_path('assets/js/card-chart/donut-chart.js')) }}"></script>
    @endpush
@endonce
