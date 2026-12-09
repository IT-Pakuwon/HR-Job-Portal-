@php
    $filterName = match ($filterTab) { 'monitoring' => 'monitoring_period', 'year-end' => 'year_end_period', default => 'planning_period' };
@endphp
<form method="GET" action="{{ route('performance-management.appraisals.index') }}" class="appraisal-period-filter">
    <input type="hidden" name="tab" value="{{ $filterTab }}">
    @foreach (['planning_period', 'monitoring_period', 'year_end_period'] as $otherFilter)
        @if ($otherFilter !== $filterName && is_string(request()->query($otherFilter)) && preg_match('/^\d{4}$/', request()->query($otherFilter)))
            <input type="hidden" name="{{ $otherFilter }}" value="{{ request()->query($otherFilter) }}">
        @endif
    @endforeach
    <label for="{{ $filterName }}">Periode</label>
    <select id="{{ $filterName }}" name="{{ $filterName }}" onchange="this.form.submit()">
        <option value="">Semua periode</option>
        @foreach ($filterYears as $filterYear)
            <option value="{{ $filterYear }}" @selected((string) request()->query($filterName) === (string) $filterYear)>{{ $filterYear }}</option>
        @endforeach
    </select>
    <noscript><button type="submit">Terapkan</button></noscript>
</form>
