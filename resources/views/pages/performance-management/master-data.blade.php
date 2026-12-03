<x-app-layout>
    <div class="mx-auto w-full max-w-none p-4 sm:p-6"
         x-data="{ tab: (location.hash || '#approval').replace('#', '') }"
         x-init="$watch('tab', v => history.replaceState(null, '', '#' + v))">
        <div class="mb-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">Performance Management</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Master Data</h1>
        </div>

        <div class="flex flex-col gap-4 md:flex-row">
            {{-- Sidebar --}}
            <nav class="w-full shrink-0 md:w-60" aria-label="Master Data menu">
                <ul class="flex gap-1 rounded-xl border border-slate-200 bg-white p-2 dark:border-white/10 dark:bg-gray-900 md:flex-col">
                    @foreach ([
                        ['approval', 'Approval', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                        ['update-user', 'Update User', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                    ] as [$key, $label, $icon])
                        <li class="flex-1 md:flex-none">
                            <button type="button" @click="tab = '{{ $key }}'"
                                    :class="tab === '{{ $key }}'
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white'"
                                    class="group relative flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium transition-all duration-200 ease-out hover:translate-x-1">
                                <span class="absolute inset-y-2 left-0 w-1 origin-center rounded-full bg-blue-600 transition-transform duration-200 dark:bg-blue-400"
                                      :class="tab === '{{ $key }}' ? 'scale-y-100' : 'scale-y-0 group-hover:scale-y-50'"></span>
                                <svg class="h-5 w-5 shrink-0 transition-transform duration-200 group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                                <span>{{ $label }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Content --}}
            <div class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-gray-900 sm:p-6">
                <section x-show="tab === 'approval'">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Approval</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Approval line per karyawan (ms_hr_approval).</p>

                    @php($inp = 'h-10 w-full rounded-[.625rem] border border-slate-200 bg-slate-50 pl-9 pr-3 text-[.8125rem] font-medium text-slate-700 placeholder:font-normal placeholder:text-slate-400 transition hover:border-sky-300 hover:bg-white focus:border-sky-600 focus:bg-white focus:outline-none focus:ring-[3px] focus:ring-sky-600/15 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 dark:focus:bg-white/10')
                    <x-ts-list-assets />
                    <form method="GET" class="mt-4 flex flex-wrap items-center gap-3" @submit="location.hash = 'approval'">
                        <x-ts-filter icon="fa-id-badge" class="w-full sm:w-44">
                            <input type="text" name="npk" value="{{ $filters['npk'] }}" placeholder="NPK" class="{{ $inp }}">
                        </x-ts-filter>
                        <x-ts-filter icon="fa-user" class="w-full sm:w-60">
                            <input type="text" name="name" value="{{ $filters['name'] }}" placeholder="Name" class="{{ $inp }}">
                        </x-ts-filter>
                        <x-ts-filter icon="fa-sitemap" class="w-full sm:w-64">
                            <select name="department" class="ts-s2">
                                <option value="">All Department</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d }}" @selected($filters['department'] === $d)>{{ $d }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <x-ts-filter icon="fa-building" class="w-full sm:w-64">
                            <select name="company" class="ts-s2">
                                <option value="">All Company</option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c }}" @selected($filters['company'] === $c)>{{ $c }}</option>
                                @endforeach
                            </select>
                        </x-ts-filter>
                        <button class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 active:scale-95"><i class="fa-solid fa-magnifying-glass text-xs"></i>Filter</button>
                        @if (array_filter($filters))
                            <a href="{{ route('performance-management.master-data.index') }}#approval" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"><i class="fa-solid fa-rotate-left text-xs"></i>Reset</a>
                        @endif
                    </form>

                    @if ($error)
                        <p class="mt-4 text-sm text-red-600">Data approval tidak dapat dimuat.</p>
                    @else
                        @php($person = fn ($id) => $id ? ($names[(string) $id] ?? '') : '')
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500 dark:border-white/10 dark:text-slate-400">
                                        <th class="px-3 py-2">Employee</th>
                                        <th class="px-3 py-2">Line 1</th>
                                        <th class="px-3 py-2">Line 2</th>
                                        <th class="px-3 py-2">Line 3</th>
                                        <th class="px-3 py-2">Line 4</th>
                                        <th class="px-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-200">
                                    @forelse ($approvals as $row)
                                        <tr>
                                            <td class="px-3 py-2"><div class="font-medium">{{ $person($row->employee_id) ?: '-' }}</div><div class="text-xs text-slate-400">{{ $row->employee_id }}</div></td>
                                            @foreach ([$row->approval_line1, $row->approval_line2, $row->approval_line3, $row->approval_line4] as $line)
                                                <td class="px-3 py-2">
                                                    @if ($line)
                                                        <div>{{ $person($line) ?: '-' }}</div><div class="text-xs text-slate-400">{{ $line }}</div>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-2">{{ $row->status === 'A' ? 'Active' : 'Inactive' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $approvals->fragment('approval')->links() }}</div>
                    @endif
                </section>

                <section x-show="tab === 'update-user'" x-cloak>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Update User</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pembaruan data user KPI.</p>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
