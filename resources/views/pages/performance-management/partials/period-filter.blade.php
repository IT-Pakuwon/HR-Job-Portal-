@php
    $filterName = match ($filterTab) { 'monitoring' => 'monitoring_period', 'year-end' => 'year_end_period', default => 'planning_period' };
@endphp
<form method="GET" action="{{ route('performance-management.appraisals.index') }}" class="appraisal-period-filter">
    <input type="hidden" name="tab" value="{{ $filterTab }}">
    @foreach (['planning_period', 'monitoring_period', 'year_end_period'] as $otherFilter)
        @if ($otherFilter !== $filterName && is_string(request()->query($otherFilter)))
            <input type="hidden" name="{{ $otherFilter }}" value="{{ request()->query($otherFilter) }}">
        @endif
    @endforeach
    <label for="{{ $filterName }}" class="sr-only">Periode</label>
    <span class="relative block"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span><select id="{{ $filterName }}" name="{{ $filterName }}" x-s2 @change="$el.form.submit()">
        <option value="">Semua periode</option>
        @foreach (collect($filterYears)->push((int) now('Asia/Jakarta')->year)->unique()->sortDesc() as $filterYear)
            <option value="{{ $filterYear }}" @selected((string) request()->query($filterName) === (string) $filterYear)>{{ $filterYear }}</option>
        @endforeach
    </select></span>
    <noscript><button type="submit">Terapkan</button></noscript>
</form>
