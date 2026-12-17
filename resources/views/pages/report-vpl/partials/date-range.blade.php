{{-- From/To date filter (shown with the month name, sent as dd-mm-yyyy), defaulting to the current month. $asOf = a single "As Of Date" (stock balance). --}}
@php $asOf = $asOf ?? false; @endphp
@unless($asOf)
<div class="space-y-1">
    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">
        <i class="fa-solid fa-calendar-days mr-1 text-gray-400"></i> From Date
    </label>
    <input type="text" id="{{ $prefix }}_from" class="form-input w-full" autocomplete="off"
        value="{{ now()->startOfMonth()->format('d-m-Y') }}">
</div>
@endunless
<div class="space-y-1">
    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">
        <i class="fa-solid fa-calendar-check mr-1 text-gray-400"></i> {{ $asOf ? 'As Of Date' : 'To Date' }}
    </label>
    <input type="text" id="{{ $prefix }}_to" class="form-input w-full" autocomplete="off"
        value="{{ now()->endOfMonth()->format('d-m-Y') }}">
</div>

<script>
    (function () {
        const from = document.getElementById('{{ $prefix }}_from');
        const to = document.getElementById('{{ $prefix }}_to');
        const toPicker = flatpickr(to, { dateFormat: 'd-m-Y', altInput: true, altFormat: 'd F Y' });

        if (!from) return;

        flatpickr(from, {
            dateFormat: 'd-m-Y',
            altInput: true,
            altFormat: 'd F Y',
            // Picking a From later than To moves To to the end of that month.
            onChange: function ([date]) {
                if (date && toPicker.selectedDates[0] < date) {
                    toPicker.setDate(new Date(date.getFullYear(), date.getMonth() + 1, 0));
                }
            },
        });
    })();
</script>
