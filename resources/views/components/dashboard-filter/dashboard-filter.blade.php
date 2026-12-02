@props([
    'companyGroups' => [],
    'areas' => [],
    'isGroupLocked' => false,
    'userGroupCpny' => null,
    'currentFilters' => [],
    'departments' => [],
    'divisions' => [],
    'companies' => [],
    'locations' => [],
    'ticketTypes' => [],
    'showDepartment' => true,
    'collapsible' => false,
])

@php
    $isRecruitment = filled($companyGroups);
@endphp

@if($isRecruitment)
    {{-- ========================================================================
         RECRUITMENT DASHBOARD FILTER — compact pill-style bar matching the
         Reports/GM dashboard aesthetic: button dropdowns + a date-range
         popover with quick presets, sized to content instead of stretching
         full-width. Submits the existing GET form (no AJAX plumbing needed).
        ======================================================================== --}}
    @php
        $hasActiveFilters = filled($currentFilters['from'] ?? null)
            || filled($currentFilters['to'] ?? null)
            || filled($currentFilters['department'] ?? null)
            || filled($currentFilters['division'] ?? null)
            || filled($currentFilters['company'] ?? null)
            || filled($currentFilters['group_cpny'] ?? null);
    @endphp
    <div id="recruitmentFilterWrap" class="flex w-full sm:w-auto">
    <div class="flex flex-1 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm sm:flex-none sm:flex-row dark:border-slate-700/60 dark:bg-slate-900">
    <form id="recruitmentFilterForm" method="GET" action="{{ route('recruitment.dashboard') }}" class="flex flex-1 flex-col sm:flex-row">

        {{-- Group 1: Group / Company / Division --}}
        <div class="flex items-center divide-x divide-slate-200 border-b border-slate-200 sm:border-b-0 dark:divide-slate-700/60 dark:border-slate-700/60">

            {{-- Company Group --}}
            @if(count($companyGroups) > 0)
            <div class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50 {{ $isGroupLocked ? 'opacity-60' : '' }}">
                <svg class="h-3.5 w-3.5 shrink-0 text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <select id="filterGroupCpny" name="group_cpny" onchange="this.form.submit()"
                    class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200"
                    {{ $isGroupLocked ? 'disabled' : '' }}>
                    <option value="">All Groups</option>
                    @foreach($companyGroups as $g)
                        <option value="{{ $g }}" @selected(($currentFilters['group_cpny'] ?? '') === $g)>{{ $g }}</option>
                    @endforeach
                </select>
                @if($isGroupLocked)
                    <input type="hidden" name="group_cpny" value="{{ $userGroupCpny }}" />
                @endif
                <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            @endif

            {{-- Company --}}
            <div class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                <svg class="h-3.5 w-3.5 shrink-0 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/>
                </svg>
                <select id="filterCompany" name="company" onchange="this.form.submit()"
                    class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200">
                    <option value="">All Companies</option>
                    @foreach($companies as $cpny)
                        <option value="{{ $cpny->cpnyid }}" @selected(($currentFilters['company'] ?? '') === $cpny->cpnyid)>
                            {{ $cpny->cpnyname }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>

            {{-- Division --}}
            <div class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                <svg class="h-3.5 w-3.5 shrink-0 text-pink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/>
                </svg>
                <select id="filterDivision" data-fancy-select name="division" onchange="this.form.submit()"
                    class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200">
                    <option value="">All Divisions</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->division_id }}" @selected(($currentFilters['division'] ?? '') === $div->division_id)>
                            {{ $div->division_name }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>

        </div>

        {{-- Group 2: Department / Date range / Reset+Refresh --}}
        <div class="flex items-center divide-x divide-slate-200 sm:border-l sm:border-slate-200 dark:divide-slate-700/60 dark:sm:border-slate-700/60">

            {{-- Department --}}
            <div class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                <svg class="h-3.5 w-3.5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <select id="filterDepartment" name="department" onchange="this.form.submit()"
                    class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200">
                    <option value="">All Depts</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->department_id }}" @selected(($currentFilters['department'] ?? '') === $dept->department_id)>
                            {{ $dept->department_name }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>

            {{-- Date range — button + popover with quick presets, like the GM filter --}}
            <div class="relative"
                x-data="{
                    open: false,
                    from: '{{ $currentFilters['from'] ?? '' }}',
                    to: '{{ $currentFilters['to'] ?? '' }}',
                    preset: '{{ ($currentFilters['from'] ?? '') || ($currentFilters['to'] ?? '') ? 'custom' : '' }}',
                    fmtShort(iso) {
                        if (!iso) return '';
                        const p = iso.split('-'), months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                        return parseInt(p[2], 10) + ' ' + months[parseInt(p[1], 10) - 1] + ' ' + p[0];
                    },
                    label() {
                        if (!this.from && !this.to) return 'All Time';
                        if (this.preset && this.preset !== 'custom') {
                            return this.preset.replace('-', ' ').replace(/\b\w/g, c => c.toUpperCase());
                        }
                        if (this.from === this.to) return this.fmtShort(this.from);
                        return (this.from ? this.fmtShort(this.from) : '…') + ' – ' + (this.to ? this.fmtShort(this.to) : '…');
                    },
                    fmtDate(d) {
                        return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
                    },
                    applyPreset(p) {
                        const now = new Date(), y = now.getFullYear(), m = now.getMonth(), dom = now.getDate();
                        switch (p) {
                            case 'today':
                                this.from = this.to = this.fmtDate(now); break;
                            case 'this-week': {
                                const dow = (now.getDay() + 6) % 7;
                                const monday = new Date(now); monday.setDate(dom - dow);
                                const sunday = new Date(monday); sunday.setDate(monday.getDate() + 6);
                                this.from = this.fmtDate(monday); this.to = this.fmtDate(sunday); break;
                            }
                            case 'this-month':
                                this.from = this.fmtDate(new Date(y, m, 1)); this.to = this.fmtDate(new Date(y, m + 1, 0)); break;
                            case 'last-month': {
                                const lm = m === 0 ? 11 : m - 1, ly = m === 0 ? y - 1 : y;
                                this.from = this.fmtDate(new Date(ly, lm, 1)); this.to = this.fmtDate(new Date(ly, lm + 1, 0)); break;
                            }
                            case 'this-year':
                                this.from = y + '-01-01'; this.to = y + '-12-31'; break;
                            case 'last-year':
                                this.from = (y - 1) + '-01-01'; this.to = (y - 1) + '-12-31'; break;
                        }
                        this.preset = p;
                        this.open = false;
                        $nextTick(() => $el.closest('form').submit());
                    },
                    clearRange() {
                        this.from = this.to = this.preset = '';
                        this.open = false;
                        $nextTick(() => $el.closest('form').submit());
                    },
                    applyCustom() {
                        if (!this.from && !this.to) return;
                        if (this.from && this.to && this.from > this.to) { const t = this.from; this.from = this.to; this.to = t; }
                        this.preset = 'custom';
                        this.open = false;
                        $nextTick(() => $el.closest('form').submit());
                    },
                }">
                <button type="button" @click="open = !open"
                    class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50"
                    style="white-space:nowrap">
                    <svg class="h-3.5 w-3.5 shrink-0 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span x-text="label()"></span>
                    <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="open" x-cloak @click.outside="open = false"
                    class="absolute right-0 top-full z-50 mt-1.5 w-72 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl dark:border-slate-700/60 dark:bg-slate-900">
                    <p class="mb-2.5 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Quick Select</p>
                    <div class="grid grid-cols-2 gap-1.5">
                        <template x-for="opt in [
                            ['today', 'Today'], ['this-week', 'This Week'], ['this-month', 'This Month'],
                            ['last-month', 'Last Month'], ['this-year', 'This Year'], ['last-year', 'Last Year'],
                        ]" :key="opt[0]">
                            <button type="button" @click="applyPreset(opt[0])" x-text="opt[1]"
                                :class="preset === opt[0]
                                    ? 'border-violet-500 bg-violet-50 text-violet-700 dark:border-violet-500 dark:bg-violet-900/40 dark:text-violet-300'
                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                                class="rounded-xl border px-3 py-2 text-left text-xs font-semibold transition"></button>
                        </template>
                    </div>
                    <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-700/60">
                        <p class="mb-2 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Custom Range</p>
                        <div class="flex flex-col gap-2">
                            <div>
                                <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">From</p>
                                <input type="date" x-model="from"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-violet-400 focus:ring-1 focus:ring-violet-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 [color-scheme:light] dark:[color-scheme:dark]">
                            </div>
                            <div>
                                <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">To</p>
                                <input type="date" x-model="to"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-violet-400 focus:ring-1 focus:ring-violet-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 [color-scheme:light] dark:[color-scheme:dark]">
                            </div>
                        </div>
                        <div class="mt-2 flex gap-2">
                            <button type="button" @click="clearRange()"
                                class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                Clear
                            </button>
                            <button type="button" @click="applyCustom()"
                                class="flex-1 rounded-xl bg-violet-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-violet-700">
                                Apply
                            </button>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="from" :value="from">
                <input type="hidden" name="to" :value="to">
            </div>

            {{-- Reset (only when filters are active) --}}
            @if($hasActiveFilters)
                <a href="{{ route('recruitment.dashboard') }}"
                    class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-500 transition hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182"/>
                    </svg>
                    Reset
                </a>
            @endif

            {{-- Refresh --}}
            <button type="submit"
                class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800/50">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Refresh
            </button>

        </div>

    </form>
    </div>
    </div>

    <style>
        #recruitmentFilterWrap .select2-container { width: 100% !important; }
        #recruitmentFilterWrap .select2-selection--single {
            height: 32px; display: flex; align-items: center;
            border: none !important; background: transparent !important;
            padding: 0 1.25rem 0 0; font-size: 0.75rem;
        }
        #recruitmentFilterWrap .select2-container--open .select2-selection--single {
            box-shadow: none;
        }
        #recruitmentFilterWrap .select2-selection__rendered {
            padding: 0; line-height: 30px; color: #334155; font-weight: 600;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        #recruitmentFilterWrap .select2-selection__arrow { height: 30px; right: 0; }
        #recruitmentFilterWrap .select2-selection__arrow b {
            border-color: #94a3b8 transparent transparent transparent;
        }
        #recruitmentFilterWrap .select2-selection--single .select2-selection__clear {
            position: absolute !important; right: 18px !important;
            top: 50% !important; transform: translateY(-50%) !important;
            margin: 0 !important; font-size: 0.9375rem !important;
            font-weight: 400 !important; color: #94a3b8 !important;
            z-index: 1; display: none;
        }
        #recruitmentFilterWrap .select2-selection--single .select2-selection__clear:hover {
            color: #ef4444 !important;
        }
        #recruitmentFilterWrap .select2-dropdown {
            border-radius: 0.75rem; border: 1px solid #e2e8f0;
            overflow: hidden; margin-top: 4px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -4px rgba(0,0,0,0.05);
        }
        #recruitmentFilterWrap .select2-search__field {
            border-radius: 0.5rem; border: 1px solid #e2e8f0;
            padding: 0.375rem 0.5rem; font-size: 0.75rem; outline: none;
        }
        #recruitmentFilterWrap .select2-search__field:focus {
            border-color: var(--color-sky-600, #56b1f3); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #56b1f3) 12%, transparent);
        }
        #recruitmentFilterWrap .select2-results__option {
            font-size: 0.75rem; padding: 0.5rem 0.75rem;
            transition: background .1s;
        }
        #recruitmentFilterWrap .select2-results__option--highlighted[aria-selected] {
            background-color: var(--color-sky-50, #e3f3ff); color: var(--color-sky-700, #3193da);
        }
        #recruitmentFilterWrap .select2-results__option[aria-selected="true"] {
            background-color: var(--color-sky-100, #d1ecff); color: var(--color-sky-800, #1c71ae); font-weight: 600;
        }

        .dark #recruitmentFilterWrap .select2-selection__rendered { color: #e2e8f0; }
        .dark #recruitmentFilterWrap .select2-selection__arrow b {
            border-color: #64748b transparent transparent transparent;
        }
        .dark #recruitmentFilterWrap .select2-dropdown {
            background-color: #1e293b; border-color: #475569;
        }
        .dark #recruitmentFilterWrap .select2-search__field {
            background-color: #334155; border-color: #475569; color: #e2e8f0;
        }
        .dark #recruitmentFilterWrap .select2-results__option { color: #e2e8f0; }
        .dark #recruitmentFilterWrap .select2-results__option--highlighted[aria-selected] {
            background-color: var(--color-sky-900, #124d79); color: #fff;
        }
        .dark #recruitmentFilterWrap .select2-results__option[aria-selected="true"] {
            background-color: var(--color-sky-900, #124d79); color: #fff;
        }
        .dark #recruitmentFilterWrap .select2-search__field:focus {
            border-color: var(--color-sky-600, #56b1f3);
        }
    </style>
@else
    {{-- ========================================================================
         GM REPORT FILTER MODE (original)
         Usage: <x-dashboard-filter />
        ======================================================================== --}}

    {{-- ── Global styles for GM filter UI — emitted only once per page ─────── --}}
    @once
    <style>
        @keyframes gm-pulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: .4; }
        }
        .gmPreset.is-active {
            border-color:     var(--color-sky-600, #56b1f3) !important;
            background-color: var(--color-sky-100, #d1ecff) !important;
            color:            var(--color-sky-700, #3193da) !important;
        }
        .gm-dept-item {
            display:     flex;
            align-items: center;
            gap:         8px;
            padding:     6px 8px;
            border-radius: 10px;
            cursor:      pointer;
            transition:  background 0.12s;
        }
        .gm-dept-item:hover { background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 8%, transparent); }
        .gm-dept-item input[type="checkbox"] {
            width: 14px; height: 14px;
            accent-color: var(--color-sky-600, #56b1f3);
            cursor: pointer; flex-shrink: 0;
        }
        .gm-dept-item .dn {
            flex: 1; font-size: 0.6875rem; font-weight: 600;
            color: #374151; line-height: 1.3;
        }
        .gm-dept-item .di { font-size: 0.625rem; font-family: monospace; color: #94A3B8; }
        .gm-dept-scroll::-webkit-scrollbar { width: 4px; }
        .gm-dept-scroll::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 4px; }
        .gm-page-btn {
            display: flex; align-items: center; justify-content: center;
            height: 28px; min-width: 28px; padding: 0 6px;
            border-radius: 8px; border: 1px solid #E2E8F0;
            font-size: 0.6875rem; font-weight: 600; color: #64748B;
            background: white; cursor: pointer; transition: all 0.12s;
        }
        .gm-page-btn:hover  { background: #F8FAFC; }
        .gm-page-btn.active { background: var(--color-sky-600, #56b1f3); color: white; border-color: var(--color-sky-600, #56b1f3); }
    </style>
    @endonce

    <div class="flex flex-1 flex-wrap items-center gap-2">
        <div class="flex flex-1 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm sm:flex-none sm:flex-row dark:border-slate-700/60 dark:bg-slate-900">

            {{-- Group 1: Company + Date --}}
            <div class="flex items-center divide-x divide-slate-200 border-b border-slate-200 sm:border-b-0 dark:divide-slate-700/60 dark:border-slate-700/60">

                <div id="gmCompanyLocked"
                    class="hidden items-center gap-1.5 px-3 py-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span id="gmCompanyLockedText" class="uppercase tracking-wider"></span>
                </div>

                <div id="gmCompanyDropdown"
                    class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                    <svg class="h-3.5 w-3.5 shrink-0 text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <select id="gmCompanyFilter" data-fancy-select
                        class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200">
                        <option value="">All Companies</option>
                    </select>
                    <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                @if(count($ticketTypes))
                <div class="flex cursor-pointer items-center gap-1.5 px-3 py-2 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                    <svg class="h-3.5 w-3.5 shrink-0 text-pink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <select id="gmTicketTypeFilter" data-fancy-select
                        class="max-w-44 cursor-pointer appearance-none truncate border-0 bg-transparent py-0 pl-0 pr-1 text-xs font-semibold text-slate-700 outline-none focus:ring-0 dark:text-slate-200">
                        @foreach($ticketTypes as $tt)
                            @if(isset($tt['group']))
                                @if($loop->first || ($ticketTypes[$loop->index - 1]['group'] ?? null) !== $tt['group'])
                                    @if(!$loop->first) </optgroup> @endif
                                    <optgroup label="{{ $tt['group'] }}">
                                @endif
                                <option value="{{ $tt['value'] }}">{{ $tt['label'] }}</option>
                                @if($loop->last) </optgroup> @endif
                            @else
                                <option value="{{ $tt['value'] }}">{{ $tt['label'] }}</option>
                            @endif
                        @endforeach
                    </select>
                    <svg class="pointer-events-none h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
                @endif

                <div class="relative">
                    <button id="gmDateBtn" type="button"
                        class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50"
                        style="white-space:nowrap">
                        <svg class="h-3.5 w-3.5 shrink-0 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span id="gmDateLabel">This Year</span>
                        <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="gmDatePanel"
                        class="absolute left-0 top-full z-50 mt-1.5 hidden w-72 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:right-0 sm:left-auto dark:border-slate-700/60 dark:bg-slate-900">
                        <p class="mb-2.5 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Quick Select</p>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" data-preset="today" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Today</button>
                            <button type="button" data-preset="this-week" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">This Week</button>
                            <button type="button" data-preset="this-month" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">This Month</button>
                            <button type="button" data-preset="last-month" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Last Month</button>
                            <button type="button" data-preset="this-year" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">This Year</button>
                            <button type="button" data-preset="last-year" class="gmPreset rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:border-violet-400 hover:bg-violet-50 hover:text-violet-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Last Year</button>
                        </div>
                        <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-700/60">
                            <p class="mb-2 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Custom Range</p>
                            <div class="flex flex-col gap-2">
                                <div>
                                    <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">From</p>
                                    <input type="date" id="gmDateFrom"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-violet-400 focus:ring-1 focus:ring-violet-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div>
                                    <p class="mb-1 text-[0.625rem] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">To</p>
                                    <input type="date" id="gmDateTo"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-violet-400 focus:ring-1 focus:ring-violet-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <button id="gmClearCustom" type="button"
                                    class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                    Clear
                                </button>
                                <button id="gmApplyCustom" type="button"
                                    class="flex-1 rounded-xl bg-violet-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-violet-700">
                                    Apply
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Group 2: Department + Refresh --}}
            <div class="flex items-center divide-x divide-slate-200 sm:border-l sm:border-slate-200 dark:divide-slate-700/60 dark:sm:border-slate-700/60">

                @if($showDepartment)
                <div class="relative">
                    <button id="gmDeptBtn" type="button"
                        class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50"
                        style="white-space:nowrap">
                        <svg class="h-3.5 w-3.5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span id="gmDeptLabel">All Departments</span>
                        <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="gmDeptPanel"
                        class="absolute left-0 top-full z-50 mt-1.5 hidden w-80 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:right-0 sm:left-auto dark:border-slate-700/60 dark:bg-slate-900">
                        <div class="relative mb-2">
                            <svg class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input id="gmDeptSearch" type="text" placeholder="Search departments…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-8 pr-3 text-xs outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder-slate-500">
                        </div>
                        <div class="mb-2 flex gap-1.5">
                            <button id="gmDeptSelectAll" type="button"
                                class="flex-1 rounded-lg bg-slate-100 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                Select All
                            </button>
                            <button id="gmDeptClear" type="button"
                                class="flex-1 rounded-lg bg-slate-100 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                Clear
                            </button>
                        </div>
                        <div id="gmDeptList"
                            class="gm-dept-scroll max-h-52 overflow-y-auto rounded-xl border border-slate-100 bg-slate-50 p-1.5 dark:border-slate-700/60 dark:bg-slate-800/50">
                            <p class="py-4 text-center text-xs text-slate-400">Loading…</p>
                        </div>
                        <button id="gmDeptApply" type="button"
                            class="mt-3 w-full rounded-xl bg-violet-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-violet-700">
                            Apply Filter
                        </button>
                    </div>
                </div>
                @endif

                <button id="gmRefreshBtn" type="button"
                    class="flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800/50">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Refresh
                </button>

            </div>

        </div>
    </div>
@endif

{{-- Styled dropdown for the filter selects (data-fancy-select). The native <select> stays as the
     hidden source of truth, so scripts that read .value / listen for "change" keep working. --}}
@once
<script>
(function () {
    var CHEV = '<svg class="h-3 w-3 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
    var CHECK = '<svg class="h-3.5 w-3.5 shrink-0 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>';
    var OPT = 'flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold transition ';
    var OPT_ON = 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300';
    var OPT_OFF = 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800/50';
    var open = null;

    function closeOpen() {
        if (open) { open.classList.add('hidden'); open = null; }
    }

    function enhance(sel) {
        if (sel.dataset.fancyReady) return;
        sel.dataset.fancyReady = '1';

        var seg = sel.parentElement;
        seg.classList.add('relative');
        sel.style.display = 'none';

        // the template's own chevron (the svg after the select) becomes part of the segment
        var btn = document.createElement('span');
        btn.className = 'max-w-44 truncate text-xs font-semibold text-slate-700 dark:text-slate-200';
        btn.style.whiteSpace = 'nowrap';
        sel.parentNode.insertBefore(btn, sel);

        var panel = document.createElement('div');
        panel.className = 'hidden absolute left-0 top-full z-50 mt-1.5 w-64 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-700/60 dark:bg-slate-900';
        panel.addEventListener('click', function (e) { e.stopPropagation(); });
        seg.appendChild(panel);

        var search = null;
        var list = document.createElement('div');
        list.className = 'max-h-64 space-y-0.5 overflow-y-auto';

        function label() {
            var o = sel.options[sel.selectedIndex];
            btn.textContent = o ? o.text : '';
        }

        function item(o) {
            var b = document.createElement('button');
            b.type = 'button';
            b.dataset.text = o.text.toLowerCase();
            var on = o.value === sel.value;
            b.className = OPT + (on ? OPT_ON : OPT_OFF);
            var t = document.createElement('span');
            t.className = 'truncate';
            t.textContent = o.text;
            b.appendChild(t);
            if (on) { var c = document.createElement('span'); c.innerHTML = CHECK; b.appendChild(c); }
            b.addEventListener('click', function () {
                closeOpen();
                if (sel.value !== o.value) {
                    sel.value = o.value;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                }
                label();
                build();
            });
            return b;
        }

        function build() {
            list.innerHTML = '';
            Array.prototype.forEach.call(sel.children, function (node) {
                if (node.tagName === 'OPTGROUP') {
                    var h = document.createElement('p');
                    h.className = 'px-2.5 pb-1 pt-2 text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500';
                    h.textContent = node.label;
                    h.dataset.group = '1';
                    list.appendChild(h);
                    Array.prototype.forEach.call(node.children, function (o) { list.appendChild(item(o)); });
                } else if (node.tagName === 'OPTION') {
                    list.appendChild(item(node));
                }
            });
            if (search) search.parentNode.style.display = sel.options.length > 8 ? '' : 'none';
        }

        // search box for long lists (e.g. companies)
        var sw = document.createElement('div');
        sw.className = 'pb-1.5';
        search = document.createElement('input');
        search.type = 'text';
        search.placeholder = 'Search…';
        search.className = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none focus:border-sky-400 focus:ring-1 focus:ring-sky-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        search.addEventListener('input', function () {
            var q = search.value.toLowerCase();
            Array.prototype.forEach.call(list.children, function (el) {
                if (el.dataset.group) { el.style.display = q ? 'none' : ''; return; }
                el.style.display = !q || el.dataset.text.indexOf(q) !== -1 ? '' : 'none';
            });
        });
        sw.appendChild(search);
        panel.appendChild(sw);
        panel.appendChild(list);

        seg.addEventListener('click', function () {
            var wasOpen = !panel.classList.contains('hidden');
            closeOpen();
            if (!wasOpen) {
                panel.classList.remove('hidden');
                open = panel;
                search.value = '';
                search.dispatchEvent(new Event('input'));
                if (sw.style.display !== 'none') search.focus();
            }
        });

        // company options are filled in later by the dashboard script
        new MutationObserver(function () { label(); build(); }).observe(sel, { childList: true, subtree: true });
        sel.addEventListener('change', function () { label(); build(); });

        label();
        build();
    }

    function init() { document.querySelectorAll('select[data-fancy-select]').forEach(enhance); }

    document.addEventListener('click', function (e) {
        if (open && !open.parentElement.contains(e.target)) closeOpen();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeOpen(); });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
@endonce
