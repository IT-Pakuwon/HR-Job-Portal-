@php
    $favouriteCatalog = collect();
    $allowedIds = collect($allowedMenuIds ?? [])->all();

    foreach (($rootMenus ?? collect()) as $rootMenu) {
        foreach ($rootMenu->children as $lvl1) {
            $lvl2 = $lvl1->children->whereIn('menu_id', $allowedIds);

            if ($lvl2->isEmpty() && !empty($lvl1->menu_route) && $lvl1->screen_id) {
                $favouriteCatalog->push([
                    'screen_id'      => $lvl1->screen_id,
                    'application_id' => $lvl1->application_id,
                    'menu_name'      => $lvl1->menu_name,
                    'menu_icon'      => $lvl1->menu_icon,
                    'parent_name'    => $rootMenu->menu_name,
                ]);
            } elseif ($lvl2->isNotEmpty()) {
                foreach ($lvl2 as $leaf) {
                    if ($leaf->screen_id) {
                        $favouriteCatalog->push([
                            'screen_id'      => $leaf->screen_id,
                            'application_id' => $leaf->application_id,
                            'menu_name'      => $leaf->menu_name,
                            'menu_icon'      => $leaf->menu_icon,
                            'parent_name'    => $lvl1->menu_name,
                        ]);
                    }
                }
            }
        }
    }

    $favouriteCatalog = $favouriteCatalog->unique(fn ($e) => $e['screen_id'] . '|' . $e['application_id'])->values();
@endphp

<style>
    @keyframes favourite-wiggle-kf {
        0%, 100% { transform: rotate(-1deg); }
        50% { transform: rotate(1deg); }
    }
    .favourite-wiggle {
        animation: favourite-wiggle-kf 0.22s ease-in-out infinite;
    }
    .favourite-wiggle:nth-child(2n) {
        animation-delay: -0.08s;
    }
    .favourite-wiggle:nth-child(3n) {
        animation-delay: -0.15s;
    }
    .shortcut-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .shortcut-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .shortcut-scroll::-webkit-scrollbar-thumb {
        background-color: rgb(209 213 219);
        border-radius: 9999px;
    }
    .dark .shortcut-scroll::-webkit-scrollbar-thumb {
        background-color: rgb(75 85 99);
    }

    /* plain CSS on purpose (no build needed); colors come from the dashboard theme (_dsh-theme) */
    .fav { padding: 1rem; border: 1px solid var(--dsh-line); border-radius: 1rem; background: var(--dsh-card); }
    .fav-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
    .fav-title { display: flex; align-items: center; gap: .625rem; }
    .fav-star { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: .625rem; background: #fef3e2; color: #f59e0b; }
    .dark .fav-star { background: #3a2d12; color: #fbbf24; }
    .fav-count { min-width: 1.375rem; padding: .0625rem .4375rem; border-radius: 9999px; background: var(--dsh-soft); color: var(--dsh-muted); font-size: .6875rem; font-weight: 600; text-align: center; }
    .fav-edit { display: inline-flex; align-items: center; gap: .375rem; padding: .375rem .75rem; border: 1px solid var(--dsh-line); border-radius: 9999px; color: var(--dsh-muted); font-size: .75rem; font-weight: 600; transition: border-color .15s, color .15s; }
    .fav-edit:hover { border-color: var(--dsh-accent); color: var(--dsh-accent); }
    .fav-edit-on, .fav-edit-on:hover { border-color: var(--dsh-accent); background: var(--dsh-accent); color: #fff; }
    .dark .fav-edit-on, .dark .fav-edit-on:hover { color: #0f172a; }
    .fav-body { padding-top: .875rem; }
    .fav-hint { margin-bottom: .625rem; font-size: .75rem; color: var(--dsh-muted); }

    /* compact tiles: on hover a tile floods with its own colour, starting from the icon */
    .fav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(11.5rem, 1fr)); gap: .625rem; counter-reset: fav; }
    .fav-tile { --c: #64748b; position: relative; isolation: isolate; overflow: hidden; display: flex; align-items: center; gap: .625rem; min-width: 0; padding: .5rem .625rem; border: 1px solid var(--dsh-line); border-radius: .75rem; background: var(--dsh-card); text-align: left; transition: transform .25s, border-color .25s; }
    .fav-tile::before { content: ""; position: absolute; inset: 0; z-index: -1; background: var(--c); clip-path: circle(0 at 1.75rem 50%); transition: clip-path .45s cubic-bezier(.2, .7, .2, 1); }
    .fav-tile:is(:hover, :focus-visible, .fav-opening) { transform: translateY(-2px); border-color: var(--c); }
    .fav-tile:is(:hover, :focus-visible, .fav-opening)::before { clip-path: circle(150% at 1.75rem 50%); }
    .fav-icon { display: grid; flex: none; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: .625rem; background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c); transition: background-color .25s, color .25s; }
    .dark .fav-icon { background: color-mix(in srgb, var(--c) 24%, transparent); color: color-mix(in srgb, var(--c) 45%, #fff); }
    .fav-name, .fav-parent { display: block; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; transition: color .25s; }
    .fav-name { font-size: .8125rem; font-weight: 600; line-height: 1.3; color: var(--dsh-fg); }
    .fav-parent { font-size: .6875rem; line-height: 1.3; color: var(--dsh-muted); }
    .fav-tile:is(:hover, :focus-visible, .fav-opening) .fav-icon { background: rgb(255 255 255 / .2); color: #fff; }
    .fav-tile:is(:hover, :focus-visible, .fav-opening) :is(.fav-name, .fav-parent) { color: #fff; }

    /* number key of the first nine tiles, counted in screen order so it follows a drag; turns into an arrow on hover */
    .favourite-tile { counter-increment: fav; }
    .fav-key { display: grid; flex: none; place-items: center; width: 1.25rem; height: 1.25rem; border: 1px solid var(--dsh-line); border-radius: .375rem; font-family: inherit; font-size: .6875rem; font-weight: 600; color: var(--dsh-muted); transition: transform .25s, color .25s, border-color .25s; }
    .fav-key::before { content: counter(fav); }
    .favourite-tile:nth-of-type(n+10) .fav-key { visibility: hidden; }
    .favourite-tile:is(:hover, :focus-visible, .fav-opening) .fav-key { visibility: visible; transform: rotate(-45deg); border-color: transparent; color: #fff; }
    .favourite-tile:is(:hover, :focus-visible, .fav-opening) .fav-key::before { content: "\2192"; font-size: .875rem; }
    .fav-tip { margin-left: auto; font-size: .75rem; color: var(--dsh-muted); }

    /* customizing: no flood, and the remove button may stick out of the corner */
    .fav-tile.fav-editing { overflow: visible; cursor: grab; border-color: var(--dsh-line); transform: none; }
    .fav-tile.fav-editing:active { cursor: grabbing; }
    .fav-tile.fav-editing::before, .fav-editing .fav-key { display: none; }
    .fav-tile.fav-editing .fav-icon { background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c); }
    .fav-tile.fav-editing .fav-name { color: var(--dsh-fg); }
    .fav-tile.fav-editing .fav-parent { color: var(--dsh-muted); }
    .fav-remove { position: absolute; top: -.375rem; right: -.375rem; display: flex; align-items: center; justify-content: center; width: 1.25rem; height: 1.25rem; border: 2px solid var(--dsh-card); border-radius: 9999px; background: #64748b; color: #fff; }
    .fav-remove:hover { background: #dc2626; }
    .fav-add { border-style: dashed; }
    .fav-add .fav-name { color: var(--dsh-muted); }

    /* touch screens and phones have no number keys */
    @media (max-width: 48rem), (hover: none) { .fav-tip, .fav-key { display: none; } }

    .fav-empty { display: flex; flex-wrap: wrap; align-items: center; gap: .875rem; padding: 1rem; border: 1px dashed var(--dsh-line); border-radius: .875rem; }
    .fav-empty-icon { display: grid; flex: none; place-items: center; width: 2.75rem; height: 2.75rem; border-radius: .875rem; background: var(--dsh-accent-soft); color: var(--dsh-accent); }
    .fav-empty-text { flex: 1; min-width: 12rem; }
    .fav-empty-text b { display: block; font-size: .8125rem; font-weight: 600; color: var(--dsh-fg); }
    .fav-empty-text span { display: block; font-size: .75rem; color: var(--dsh-muted); }
    .fav-cta { padding: .5rem 1rem; border-radius: .625rem; background: var(--dsh-accent); color: #fff; font-size: .75rem; font-weight: 600; transition: filter .15s; }
    .fav-cta:hover { filter: brightness(.93); }
    .dark .fav-cta { color: #0f172a; }

    @media (prefers-reduced-motion: reduce) {
        .fav-tile, .fav-tile::before, .fav-key { transition: none; }
        .fav-tile:is(:hover, :focus-visible, .fav-opening) { transform: none; }
        .favourite-wiggle { animation: none; }
    }
</style>

<div class="fav col-span-full"
    x-data="favouriteMenus({{ $favouriteCatalog->toJson() }}, {{ ($collapseWhenEmpty ?? false) ? 'true' : 'false' }})" x-init="init()"
    @keydown.window="openByKey($event)">

    <div class="fav-head">
        <button type="button" @click="toggleExpanded()" class="fav-title" :aria-expanded="expanded">
            <span class="fav-star" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10 2.5l2.29 4.64 5.12.74-3.7 3.61.87 5.1L10 14.9l-4.58 2.4.87-5.1-3.7-3.61 5.12-.74L10 2.5z" />
                </svg>
            </span>
            <h2 class="text-sm font-bold text-gray-800 dark:text-gray-100">My Favourites</h2>
            <span class="fav-count" x-show="items.length" x-text="items.length" style="display: none;"></span>
            <svg class="h-3.5 w-3.5 text-gray-400 transition-transform" :class="expanded ? '' : '-rotate-90'"
                fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
        </button>

        <span class="fav-tip" x-show="expanded && items.length && !customizing" style="display: none;">Press a number to open</span>

        <button type="button" x-show="expanded && items.length" @click="customizing = !customizing"
            class="fav-edit" :class="{ 'fav-edit-on': customizing }" style="display: none;">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path x-show="!customizing" d="M4 7h9m4 0h3M4 17h3m4 0h9M15 5v4M9 15v4" />
                <path x-show="customizing" d="M5 12.5l4.5 4.5L19 7.5" />
            </svg>
            <span x-text="customizing ? 'Done' : 'Customize'"></span>
        </button>
    </div>

    <div x-show="expanded" x-collapse>
        <div class="fav-body">
            <p class="fav-hint" x-show="customizing" style="display: none;">Drag to reorder, or use × to remove a shortcut.</p>

            {{-- nothing pinned yet --}}
            <div class="fav-empty" x-show="loaded && !items.length" style="display: none;">
                <span class="fav-empty-icon" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.6" stroke-linejoin="round">
                        <path d="M12 3.5l2.6 5.3 5.9.9-4.25 4.15 1 5.85L12 16.9l-5.25 2.8 1-5.85L3.5 9.7l5.9-.9L12 3.5z" />
                    </svg>
                </span>
                <span class="fav-empty-text">
                    <b>Pin the pages you use most</b>
                    <span>They stay here for one-click access.</span>
                </span>
                <button type="button" @click="showAddModal = true; search = ''" class="fav-cta">+ Add shortcut</button>
            </div>

            <div class="fav-grid" x-show="items.length" style="display: none;">
                <div id="favouriteMenuList" class="contents">
                    <template x-for="item in items" :key="item.id">
                        <a :href="customizing ? '#' : item.url" @click="customizing && $event.preventDefault()"
                            :data-id="item.id" :class="{ 'favourite-wiggle fav-editing': customizing }"
                            :style="{ '--c': colorFor(item).c }" class="favourite-tile fav-tile">

                            <button type="button" x-show="customizing" @click.stop.prevent="removeItem(item)"
                                class="fav-remove" :aria-label="'Remove ' + item.menu_name" style="display: none;">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>

                            <span class="fav-icon">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="item.menu_icon"></path>
                                </svg>
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="fav-name" x-text="item.menu_name" :title="item.menu_name"></span>
                                <span class="fav-parent" x-text="item.parent_name"></span>
                            </span>

                            <kbd class="fav-key" aria-hidden="true"></kbd>
                        </a>
                    </template>
                </div>

                <button type="button" @click="showAddModal = true; search = ''" class="fav-tile fav-add">
                    <span class="fav-icon">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="fav-name">Add shortcut</span>
                        <span class="fav-parent">Pin a page</span>
                    </span>
                </button>
            </div>
        </div>
    </div>

    <template x-teleport="body">
        <div x-show="showAddModal" x-transition.opacity @keydown.escape.window="showAddModal = false"
            class="fixed inset-0 z-9999 flex items-center justify-center bg-black/40 p-4" style="display: none;">
            <div @click.outside="showAddModal = false"
                class="flex max-h-[80vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">

                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Add a shortcut</h3>
                    <button @click="showAddModal = false"
                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-3">
                    <input type="text" x-model="search" placeholder="Search menu..."
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-indigo-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                </div>

                <div class="shortcut-scroll flex-1 overflow-y-auto px-2 pb-3">
                    <template x-if="availableCatalog.length === 0">
                        <p class="px-3 py-6 text-center text-sm text-gray-400 dark:text-gray-500">
                            No more menus to pin — everything is already a favourite.
                        </p>
                    </template>

                    <template x-for="group in groupedCatalog" :key="group.name">
                        <div class="mb-2">
                            <p class="sticky top-0 z-10 -mx-2 bg-white/95 px-5 pb-1.5 pt-3 text-[0.6875rem] font-bold uppercase tracking-wider text-gray-400 backdrop-blur dark:bg-gray-800/95 dark:text-gray-500"
                                x-text="group.name"></p>

                            <template x-for="entry in group.items" :key="entry.screen_id + '|' + entry.application_id">
                                <button type="button" @click="addFromCatalog(entry)"
                                    class="group flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm transition-colors hover:bg-indigo-50 dark:hover:bg-gray-700/50">
                                    <span :class="colorFor(entry).bg" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition-transform group-hover:scale-105">
                                        <svg class="h-4 w-4" :class="colorFor(entry).text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" :d="entry.menu_icon"></path>
                                        </svg>
                                    </span>
                                    <span class="min-w-0 flex-1 truncate font-medium text-gray-700 dark:text-gray-200" x-text="entry.menu_name"></span>
                                    <svg class="h-4 w-4 shrink-0 text-gray-300 opacity-0 transition-opacity group-hover:opacity-100 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

<x-multidashboard.component.feedback-reminders />

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
function favouriteMenus(catalog, collapseWhenEmpty = false) {
    return {
        items: [],
        loaded: false, // the empty state waits for the first answer, so it does not flash
        catalog: catalog,
        sortable: null,
        customizing: false,
        showAddModal: false,
        search: '',
        expanded: true,
        autoExpand: false,

        palette: [
            // c = the tile's flood colour (dark enough for white text); bg / text are used by the "add" popup
            { c: '#2563eb', bg: 'bg-blue-500/10', text: 'text-blue-600 dark:text-blue-400' },
            { c: '#7c3aed', bg: 'bg-violet-500/10', text: 'text-violet-600 dark:text-violet-400' },
            { c: '#047857', bg: 'bg-emerald-500/10', text: 'text-emerald-600 dark:text-emerald-400' },
            { c: '#c2410c', bg: 'bg-orange-500/10', text: 'text-orange-600 dark:text-orange-400' },
            { c: '#e11d48', bg: 'bg-rose-500/10', text: 'text-rose-600 dark:text-rose-400' },
            { c: '#0e7490', bg: 'bg-cyan-500/10', text: 'text-cyan-600 dark:text-cyan-400' },
            { c: '#b45309', bg: 'bg-amber-500/10', text: 'text-amber-600 dark:text-amber-400' },
            { c: '#4f46e5', bg: 'bg-indigo-500/10', text: 'text-indigo-600 dark:text-indigo-400' },
        ],

        colorFor(entry) {
            const key = `${entry.screen_id}|${entry.application_id}`;
            let hash = 0;
            for (let i = 0; i < key.length; i++) hash = (hash * 31 + key.charCodeAt(i)) >>> 0;
            return this.palette[hash % this.palette.length];
        },

        get availableCatalog() {
            const favouritedKeys = new Set(this.items.map(i => `${i.screen_id}|${i.application_id}`));
            const term = this.search.trim().toLowerCase();

            return this.catalog.filter(entry => {
                if (favouritedKeys.has(`${entry.screen_id}|${entry.application_id}`)) return false;
                if (!term) return true;
                return entry.menu_name.toLowerCase().includes(term)
                    || (entry.parent_name || '').toLowerCase().includes(term);
            });
        },

        get groupedCatalog() {
            const groups = new Map();
            for (const entry of this.availableCatalog) {
                const name = entry.parent_name || 'Other';
                if (!groups.has(name)) groups.set(name, []);
                groups.get(name).push(entry);
            }
            return Array.from(groups, ([name, items]) => ({ name, items }));
        },

        // keys 1 to 9 open the shortcut in that position; not while typing, customizing or with a popup open
        openByKey(e) {
            if (!this.expanded || this.customizing || this.showAddModal || e.defaultPrevented || e.repeat || e.ctrlKey || e.metaKey || e.altKey) return;
            if (!/^[1-9]$/.test(e.key) || e.target.closest?.('input, textarea, select, [contenteditable], [role="dialog"], .select2-container')) return;

            const covered = [...document.querySelectorAll('.swal2-container, .fixed.inset-0')].some(el => {
                const style = getComputedStyle(el);
                return el.getClientRects().length && style.pointerEvents !== 'none' && style.visibility !== 'hidden';
            });
            const tile = this.$root.querySelectorAll('.favourite-tile')[Number(e.key) - 1]; // screen order
            if (covered || !tile || !tile.getClientRects().length) return;

            e.preventDefault();
            tile.classList.add('fav-opening');
            setTimeout(() => { tile.classList.remove('fav-opening'); tile.click(); }, 220);
        },

        init() {
            const saved = localStorage.getItem('favourites_expanded');
            this.expanded = saved !== '0';
            // collapseWhenEmpty: closed while there are no favourites; otherwise the saved choice (default open).
            this.autoExpand = collapseWhenEmpty;
            if (this.autoExpand) this.expanded = false;
            this.load();
            window.addEventListener('favourites-changed', () => this.load());
        },

        toggleExpanded() {
            this.expanded = !this.expanded;
            localStorage.setItem('favourites_expanded', this.expanded ? '1' : '0');
        },

        async load() {
            try {
                const res = await fetch('{{ route('menu-favourites.index') }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const { data = [] } = await res.json();
                this.items = data;
                this.loaded = true;
                if (this.autoExpand) { this.expanded = data.length > 0 ? localStorage.getItem('favourites_expanded') !== '0' : false; this.autoExpand = false; }
                this.$nextTick(() => this.initSortable());
            } catch (e) {
                console.error('favourite menus load failed', e);
            }
        },

        initSortable() {
            const el = document.getElementById('favouriteMenuList');
            if (!el || this.sortable) return;
            this.sortable = new Sortable(el, {
                animation: 150,
                onEnd: () => {
                    const ids = Array.from(el.querySelectorAll('[data-id]')).map(n => parseInt(n.dataset.id, 10));
                    this.reorder(ids);
                }
            });
        },

        async reorder(ids) {
            try {
                await fetch('{{ route('menu-favourites.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids })
                });
            } catch (e) {
                console.error('favourite reorder failed', e);
            }
        },

        async toggleFavourite(screenId, applicationId) {
            await fetch('{{ route('menu-favourites.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ screen_id: screenId, application_id: applicationId })
            });
        },

        async addFromCatalog(entry) {
            try {
                await this.toggleFavourite(entry.screen_id, entry.application_id);
                await this.load();
                window.dispatchEvent(new CustomEvent('favourites-changed'));
            } catch (e) {
                console.error('add shortcut failed', e);
            }
        },

        async removeItem(item) {
            try {
                await this.toggleFavourite(item.screen_id, item.application_id);
                this.items = this.items.filter(i => i.id !== item.id);
                if (!this.items.length) this.customizing = false;
                window.dispatchEvent(new CustomEvent('favourites-changed'));
            } catch (e) {
                console.error('remove favourite failed', e);
            }
        }
    };
}
</script>
