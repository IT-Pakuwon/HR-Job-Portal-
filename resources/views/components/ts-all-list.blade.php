{{--
    "My List | All List" switch (admin only) and the Tenant filter of a Tenancy Support list, for the header slot.
    model = the Alpine object holding allsites / tenantid, change = what reloads the list, site = the chosen site.
    part = 'all' (both), 'switch' (only My List | All List) or 'tenant' (only the Tenant filter), for pages that put the switch elsewhere.
--}}
@props(['model' => 'f', 'change' => 'reload()', 'site' => null, 'part' => 'all'])

@if ($part !== 'tenant' && auth()->user()?->isPrimaryAdmin())
    <div class="inline-flex h-10 shrink-0 items-center gap-1 rounded-lg border border-gray-200 bg-gray-50 p-1 dark:border-white/10 dark:bg-white/5">
        @foreach (['' => 'My List', '1' => 'All List'] as $value => $label)
            <button type="button"
                @click="{{ $model }}.allsites = '{{ $value }}'; {{ $model }}.tenantid = ''; $dispatch('ts-tenant-reset'); {{ $change }}"
                :class="{{ $model }}.allsites === '{{ $value }}' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-white/10'"
                class="h-full flex-1 whitespace-nowrap rounded-md px-3 text-[0.8125rem] font-semibold transition">{{ $label }}</button>
        @endforeach
    </div>
@endif

@if ($part !== 'switch')
<x-ts-filter icon="fa-shop" class="w-64">
    <select title="Tenant" x-init="window.tsTenantFilter($el)" :data-allsites="{{ $model }}.allsites" :data-siteid="{{ $site ?? $model . '.siteid' }}"
        @change="{{ $model }}.tenantid = $el.value; {{ $change }}" @ts-tenant-reset.window="$($el).val(null).trigger('change.select2')">
        <option value=""></option>
    </select>
</x-ts-filter>
@endif

@once
    <script>
        // searched on the server: the options follow the My List / All List switch and the Site filter
        window.tsTenantFilter = function (el) {
            $(function () {
                setTimeout(function () {
                    $(el).select2({
                        width: '100%',
                        placeholder: 'All Tenants',
                        allowClear: true,
                        dropdownCssClass: 'sppb-s2-dropdown',
                        ajax: {
                            url: '{{ route('tenantsupport.list-tenants', [], false) }}',
                            dataType: 'json',
                            delay: 300,
                            data: p => ({ q: p.term || '', page: p.page || 1, allsites: el.dataset.allsites || '', siteid: el.dataset.siteid || '' }),
                        },
                        templateResult: t => t.meta
                            ? $('<div>').append($('<div>').text(t.text), $('<div class="text-xs opacity-60">').text(t.meta))
                            : t.text,
                    // Alpine only hears native events, Select2 only fires jQuery ones
                    }).on('select2:select select2:clear', () => setTimeout(() => el.dispatchEvent(new Event('change')), 0));
                }, 0);
            });
        };
    </script>
@endonce
