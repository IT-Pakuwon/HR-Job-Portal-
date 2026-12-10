{{-- Tenancy Support > Master Data for users who only have ACCESSFITOUTADMIN: just the Master Unit tab. --}}
<x-app-layout>
    <x-spp-list-styles />

    <div class="max-w-9xl mx-auto w-full p-2" x-data="{ activeTab: 'unit' }">
        <nav class="mb-3 flex w-full gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <button type="button" class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm">
                <i class="fas fa-door-open text-xs"></i> Master Unit
            </button>
        </nav>
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            @include('pages.tenancy.partials.master-unit')
        </div>
    </div>
</x-app-layout>
