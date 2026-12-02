{{-- Collapsed: just a magnifier next to the notification bell. Click it (or press Ctrl K) and it expands into the search box; Esc / clicking elsewhere folds it back. --}}
<div x-data="globalSearch()" x-init="init()" @keydown.window="onGlobalKeydown($event)" @click.outside="close()" class="relative flex items-center">

    <button type="button" x-show="!expanded" @click="expand()" title="Search documents (Ctrl K)" aria-label="Search documents" :aria-expanded="expanded.toString()"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    </button>

    {{-- Search Input --}}
    <div x-show="expanded" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        class="relative w-[min(20rem,calc(100vw-9rem))] origin-right sm:w-80" style="display: none;">
        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>

        <input
            x-ref="input"
            x-model="q"
            @input="onInput()"
            @focus="open = true"
            @keydown.escape="close()"
            @keydown.enter="goToFirst()"
            type="text"
            placeholder="Search menu, document ID or purpose..."
            class="min-h-11 w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pl-9 pr-8 text-sm text-gray-800 placeholder-gray-400 transition-colors focus:border-indigo-300 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:pr-16 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:bg-gray-900 dark:focus:ring-indigo-900/40" />

        <button x-show="q.length > 0" @click="clear()" type="button"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-0.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <kbd x-show="q.length === 0" class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-gray-200 bg-white px-1.5 py-0.5 text-[0.625rem] font-medium text-gray-400 sm:inline-block dark:border-gray-600 dark:bg-gray-800 dark:text-gray-500">Ctrl K</kbd>
    </div>

    {{-- Results Panel --}}
    <div x-show="expanded && open" x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute right-0 top-full z-50 mt-2 w-[26rem] max-w-[calc(100vw-1rem)] origin-top-right overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800"
        style="display: none;">

        <ul class="max-h-105 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/50">

            <template x-if="q.trim().length > 0 && q.trim().length < 2">
                <li class="px-4 py-6 text-center text-xs text-gray-400 dark:text-gray-500">Keep typing…</li>
            </template>

            <template x-if="loading">
                <li class="px-4 py-6 text-center text-xs text-gray-400 dark:text-gray-500">Searching…</li>
            </template>

            <template x-if="menuResults.length > 0">
                <li class="bg-gray-50 px-4 py-1.5 text-[0.625rem] font-bold uppercase tracking-wide text-gray-400 dark:bg-gray-900/40 dark:text-gray-500">Menu</li>
            </template>

            <template x-for="m in menuResults" :key="'m' + m.url + m.menu_name">
                <li>
                    <a :href="m.url" @click="close()"
                        class="group flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="m.menu_icon || 'M4 6h16M4 12h16M4 18h16'"></path>
                        </svg>
                        <span class="min-w-0 flex-1">
                            <span x-text="m.menu_name" class="block truncate text-sm font-medium text-gray-800 dark:text-gray-100"></span>
                            <span x-text="m.parent_name" class="block truncate text-[0.6875rem] text-gray-400 dark:text-gray-500"></span>
                        </span>
                    </a>
                </li>
            </template>

            <template x-if="results.length > 0 && menuResults.length > 0">
                <li class="bg-gray-50 px-4 py-1.5 text-[0.625rem] font-bold uppercase tracking-wide text-gray-400 dark:bg-gray-900/40 dark:text-gray-500">Documents</li>
            </template>

            <template x-if="!loading && q.trim().length >= 2 && results.length === 0 && menuResults.length === 0">
                <li class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <svg class="h-10 w-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No matches</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">Try a different menu name, document ID or keyword.</p>
                </li>
            </template>

            <template x-if="!loading && q.trim().length === 0">
                <li class="px-4 py-6 text-center text-xs text-gray-400 dark:text-gray-500">Type a menu name, document ID or purpose to jump straight to it.</li>
            </template>

            <template x-for="item in results" :key="item.href">
                <li>
                    <a :href="item.href" @click="close()"
                        class="group flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors">
                        <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900/30">
                            <svg class="h-4 w-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span x-text="item.docid" class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100"></span>
                                <span x-text="item.label" class="shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-[0.625rem] font-bold uppercase tracking-wide text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400"></span>
                            </div>
                            <p x-show="item.infohd" x-text="item.infohd" class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400"></p>
                            <div class="mt-1 flex items-center gap-1.5 text-[0.6875rem] text-gray-400 dark:text-gray-500">
                                <span x-text="item.cpnyid"></span>
                                <template x-if="item.department"><span><span class="mx-1">·</span><span x-text="item.department"></span></span></template>
                            </div>
                        </div>
                        <svg class="mt-1 h-4 w-4 shrink-0 text-gray-300 group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </li>
            </template>
        </ul>
    </div>
</div>

<script>
function globalSearch() {
    return {
        open: false,
        expanded: false,
        q: '',
        results: [],
        menuResults: [],
        loading: false,
        _debounce: null,

        init() {},

        expand() {
            this.expanded = true;
            this.open = true;
            this.$nextTick(() => this.$refs.input.focus());
        },

        // fold back to the magnifier (the typed text is kept for next time)
        close() {
            this.open = false;
            this.expanded = false;
        },

        clear() {
            this.q = '';
            this.results = [];
            this.menuResults = [];
            this.$refs.input.focus();
        },

        onGlobalKeydown(e) {
            const isMod = e.ctrlKey || e.metaKey;
            if (isMod && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                this.expand();
            }
        },

        onInput() {
            clearTimeout(this._debounce);
            const term = this.q.trim();
            this.menuResults = this.searchMenus(term);
            if (term.length < 2) {
                this.results = [];
                this.loading = false;
                return;
            }
            this.loading = true;
            this._debounce = setTimeout(() => this.fetchResults(term), 250);
        },

        async fetchResults(term) {
            try {
                const res = await fetch('/global-search?q=' + encodeURIComponent(term), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) { this.results = []; return; }
                const { data = [] } = await res.json();
                if (this.q.trim() === term) this.results = data;
            } catch (e) {
                console.error('global-search failed', e);
                this.results = [];
            } finally {
                this.loading = false;
            }
        },

        // menus the user can open (index is published by the sidebar); every typed word must appear in the name or its group
        searchMenus(term) {
            if (term.length < 2) return [];
            const words = term.toLowerCase().split(/\s+/).filter(Boolean);
            const seen = new Set();
            return (window.__menuSearchIndex || []).filter(m => {
                const key = m.url + '|' + m.menu_name;
                if (seen.has(key)) return false;
                seen.add(key);
                const hay = ((m.menu_name || '') + ' ' + (m.parent_name || '')).toLowerCase();
                return words.every(w => hay.includes(w));
            }).slice(0, 8);
        },

        goToFirst() {
            if (this.menuResults.length > 0) window.location.href = this.menuResults[0].url;
            else if (this.results.length > 0) window.location.href = this.results[0].href;
        },
    };
}
</script>
