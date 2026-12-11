{{-- One list of tenant logins. $tab = alpine tab key, $sfx = id suffix ('' or 'Fo'), $title / $hint / $icon / $addLabel. --}}
<div class="dt-pretty" x-show="activeTab === '{{ $tab }}'" x-cloak>
    <x-ts-list-header :title="$title" :hint="$hint" :icon="$icon">
        @if ($isAdminUser)
        <x-ts-filter icon="fa-building" class="w-52">
            <select id="filterUserTenant{{ $sfx }}Site" class="js-site-filter ts-s2" title="Filter by site">
                <option value="">All Sites</option>
            </select>
        </x-ts-filter>
        @endif
        <x-ts-filter icon="fa-circle-check" class="w-40">
            <select id="filterUserTenant{{ $sfx }}Status" class="ts-s2" title="Filter by status">
                <option value="">All Status</option>
                <option value="A">Active</option>
                <option value="X">Inactive</option>
            </select>
        </x-ts-filter>
        <button id="addUserTenant{{ $sfx }}Btn" type="button"
            class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
            <i class="fa-solid fa-plus mr-2 text-xs"></i>{{ $addLabel }}
        </button>
    </x-ts-list-header>
    <div class="relative overflow-x-auto">
        <table id="userTenants{{ $sfx }}Table" class="w-full min-w-full border-separate border-spacing-0 text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                    <th class="w-20 px-4 py-3 text-center font-medium">Active</th>
                    <th class="px-4 py-3 text-left font-medium">Tenant</th>
                    <th class="px-4 py-3 text-left font-medium">Name</th>
                    <th class="px-4 py-3 text-left font-medium">Username</th>
                    <th class="px-4 py-3 text-left font-medium">Email</th>
                    <th class="px-4 py-3 text-left font-medium">Phone</th>
                    <th class="w-28 px-4 py-3 text-left font-medium">Status</th>
                    <th class="w-40 px-4 py-3 text-right font-medium">Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
