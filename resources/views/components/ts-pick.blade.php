{{-- Styled dropdown for Alpine screens (same look as the Mall Map floor picker); the browser's own <select> list is not used.
     All props except `padded` are Alpine expressions evaluated in the parent scope:
       model       the value to read/write, e.g. f.site
       options     array of { v, l }, e.g. mallOpts()
       placeholder string expression, e.g. 'Select Mall'
       clear       true: the placeholder is also an option that clears the value (filters)
       change      run after a pick, e.g. load(1)
       disabled    boolean expression
       padded      room for a leading icon (inside x-ts-filter) --}}
@props(['model', 'options', 'placeholder' => "'Select'", 'clear' => false, 'change' => null, 'disabled' => 'false', 'padded' => false])

<div class="relative w-full" x-data="{ open: false, term: '', up: false,
        // open upward when the list would not fit between the button and the bottom of its scroll area / window
        place() {
            const n = (({!! $options !!}) || []).length + ({{ $clear ? 'true' : 'false' }} ? 1 : 0);
            const need = Math.min(n * 36 + (n > 8 ? 48 : 0) + 16, 308);
            const r = this.$el.getBoundingClientRect();
            let bottom = window.innerHeight, top = 0, p = this.$el.parentElement;
            while (p) { const o = getComputedStyle(p).overflowY; if (o === 'auto' || o === 'scroll') { const pr = p.getBoundingClientRect(); bottom = Math.min(bottom, pr.bottom); top = Math.max(top, pr.top); break; } p = p.parentElement; }
            this.up = (bottom - r.bottom) < need && (r.top - top) > (bottom - r.bottom);
        } }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" :disabled="{!! $disabled !!}"
        @click="open = !open; term = ''; if (open) { place(); $nextTick(() => $refs.q && $refs.q.focus()) }"
        class="relative flex h-10 w-full items-center rounded-lg border border-gray-200 bg-white text-left text-sm text-gray-800 shadow-sm transition hover:border-gray-300 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-white/10 dark:bg-white/5 dark:text-gray-100 {{ $padded ? 'pl-9' : 'pl-3' }} pr-9">
        <span class="block truncate" :class="String({!! $model !!} ?? '') === '' ? 'text-gray-400' : ''"
            x-text="((({!! $options !!}) || []).find(o => String(o.v) === String({!! $model !!} ?? '')) || {}).l || ({!! $placeholder !!})"></span>
        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400"></i>
    </button>
    <div x-show="open" x-cloak x-transition.opacity :class="up ? 'bottom-full mb-1' : 'mt-1'" class="absolute left-0 right-0 z-[80] rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg dark:border-white/10 dark:bg-[#0f172a]">
        <input type="text" x-ref="q" x-model="term" x-show="(({!! $options !!}) || []).length > 8" placeholder="Search…" autocomplete="off"
            class="mb-1.5 h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
        <div class="max-h-60 overflow-y-auto">
            @if ($clear)
                <button type="button" @click="{!! $model !!} = ''; open = false; {!! $change !!}" x-show="!term"
                    :class="String({!! $model !!} ?? '') === '' ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/10' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5'"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm"><span x-text="{!! $placeholder !!}"></span></button>
            @endif
            <template x-for="o in (({!! $options !!}) || []).filter(o => String(o.l).toLowerCase().includes(term.trim().toLowerCase()))" :key="o.v">
                <button type="button" @click="{!! $model !!} = o.v; open = false; {!! $change !!}"
                    :class="String(o.v) === String({!! $model !!} ?? '') ? 'bg-blue-50 font-semibold text-blue-700 dark:bg-blue-500/10' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5'"
                    class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm">
                    <span class="truncate" x-text="o.l"></span>
                    <i class="fa-solid fa-check text-xs" x-show="String(o.v) === String({!! $model !!} ?? '')"></i>
                </button>
            </template>
            <p x-show="!(({!! $options !!}) || []).length" class="px-3 py-2 text-sm text-gray-400">No options</p>
        </div>
    </div>
</div>
