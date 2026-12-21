{{--
    My Message / My Document / My Files.
    Injected as three extra tabs into each dashboard's tab bar (see the script at the bottom);
    on a dashboard without a tab bar the panels simply stay visible under the dashboard.
    Table, filter bar and pager mirror the dashboards' "Waiting Approval" tab.
    $asPanel = true (components/panel/my-activity) renders it in place as a Panel-area panel instead.
--}}
@php
    $combined = $combined ?? false;
    $selectCls = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white';
    $thCls = 'px-3 py-2 font-semibold';
    $tdCls = 'ma-chip whitespace-nowrap px-3 py-2 align-middle text-slate-600 dark:text-slate-300';
    $pillCls = $combined ? 'dsh-id' : 'inline-flex items-center rounded-md bg-gray-700 px-2 py-1 text-[0.6875rem] font-bold text-white transition-colors hover:bg-gray-800 dark:bg-blue-700 dark:hover:bg-blue-600';
    $rowCls = 'border-b border-slate-100 last:border-0 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/30';
    $theadCls = 'border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:text-slate-400';
    $pagerBtn = 'rounded border border-slate-300 px-3 py-1.5 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600';
@endphp

<style>
    /* Plain CSS on purpose: no Vite build needed for these classes. Dark mode follows the app's .dark class. */
    #myActivityRoot { --ma-g1: var(--color-sky-800, #0e7490); --ma-g2: var(--color-sky-700, #3193da); --ma-line: #e2e8f0; --ma-soft: #f1f5f9; --ma-muted: #64748b; --ma-card: #fff; --ma-fg: #0f172a; }
    .dark #myActivityRoot { --ma-g1: var(--color-sky-500, #22d3ee); --ma-g2: var(--color-sky-400, #7bc8ff); --ma-line: #334155; --ma-soft: #273449; --ma-muted: #94a3b8; --ma-card: #1e293b; --ma-fg: #f1f5f9; }

    .ma-seg { display: flex; gap: .25rem; margin: 1rem 1rem 0; padding: .25rem; border-radius: .875rem; background: var(--ma-soft); }
    .ma-seg button { flex: 1 1 0; padding: .5rem .75rem; border-radius: .625rem; font-size: .75rem; font-weight: 600; color: var(--ma-muted); transition: background .15s, color .15s; touch-action: manipulation; }
    .ma-dfield { display: flex; flex-direction: column; gap: .25rem; }
    .ma-dfield > span { font-size: .6875rem; font-weight: 600; color: var(--ma-muted); }
    /* Desktop filter bar: one line of equal-height soft fields, "From" / "To" sit inside their field (phones keep the stacked look) */
    @media (min-width: 1024px) and (pointer: fine) {
        #myActivityRoot .ma-mfilters .ma-dfield { flex-direction: row; align-items: center; gap: .5rem; height: 2.25rem; padding: 0 .75rem;
            border: 1px solid transparent; border-radius: .625rem; background: var(--dsh-soft, var(--ma-soft)); }
        #myActivityRoot .ma-mfilters .ma-dfield:focus-within { border-color: var(--dsh-accent, var(--ma-g2)); }
        #myActivityRoot .ma-mfilters .ma-dfield > span { flex: none; font-weight: 500; }
        #myActivityRoot .ma-mfilters .ma-dfield input[type="date"] { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0; background: transparent; box-shadow: none; outline: none; }
        #myActivityRoot .border-b.p-4 :is(input[type="text"], select) { height: 2.25rem; }
    }
    #myActivityRoot select.ma-show { width: 5rem; }
    .ma-seg button.on { background: var(--ma-card); color: var(--ma-fg); box-shadow: 0 1px 3px #0f172a22; }
    @media (max-width: 768px), (display-mode: standalone) { .ma-seg { margin: .25rem 0 .5rem; } }
    .ma-by { display: block; margin-bottom: .125rem; font-size: .6875rem; color: var(--ma-g2); }
    .ma-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; padding: 1rem 1.25rem .25rem; }
    @media (max-width: 640px) { .ma-tiles { grid-template-columns: 1fr; } }
    .ma-tile { display: flex; align-items: center; gap: .875rem; text-align: left; cursor: pointer; padding: .875rem 1rem; border-radius: .875rem;
        border: 1.5px solid var(--ma-line); background: var(--ma-card); color: var(--ma-fg); transition: transform .15s, box-shadow .15s; }
    .ma-tile:hover { transform: translateY(-1px); box-shadow: 0 8px 20px -10px #0f172a40; }
    .ma-tile[aria-selected="true"] { border-color: transparent;
        background: linear-gradient(var(--ma-card), var(--ma-card)) padding-box, linear-gradient(120deg, var(--ma-g1), var(--ma-g2)) border-box; }
    .ma-ic { width: 2.375rem; height: 2.375rem; flex: none; border-radius: .6875rem; display: grid; place-items: center; background: var(--ma-soft); color: var(--ma-muted); }
    .ma-ic svg { width: 1.1875rem; height: 1.1875rem; }
    .ma-tile[aria-selected="true"] .ma-ic { color: #fff; background: linear-gradient(135deg, var(--ma-g1), var(--ma-g2)); }
    #myActivityDock .ma-tiles { gap: .5rem; padding: .875rem 1.25rem .25rem; }
    #myActivityDock .ma-tile { gap: .5rem; padding: .625rem .75rem; }
    #myActivityDock .ma-tile .ma-ic { width: 1.875rem; height: 1.875rem; }
    #myActivityDock .ma-l { font-size: .6875rem; line-height: 1.25; }
    #myActivityRoot[data-combined="1"] .ma-xcol { display: none; }
    .ma-n { display: block; font-size: 1.375rem; font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; }
    .ma-l { display: block; margin-top: .25rem; font-size: .75rem; color: var(--ma-muted); }

    /* Select2 filter dropdowns (My Document / My Files): look like the other inputs, open as a rounded card under the field */
    .ma-s2 { position: relative; }
    #myActivityRoot .ma-s2 .select2-container { width: 100% !important; }
    #myActivityRoot .ma-s2 .select2-selection--single { height: 34px; display: flex; align-items: center; border-radius: .5rem; border: 1px solid #cbd5e1;
        background: #fff; padding: 0 2rem 0 .75rem; font-size: .75rem; transition: border-color .15s, box-shadow .15s; }
    #myActivityRoot .ma-s2 .select2-selection--single:hover { border-color: #94a3b8; }
    #myActivityRoot .ma-s2 .select2-container--open .select2-selection--single { border-color: var(--color-sky-600, #56b1f3); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #56b1f3) 14.9%, transparent); }
    #myActivityRoot .ma-s2 .select2-selection__rendered { padding: 0 !important; line-height: 32px !important; color: #334155 !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #myActivityRoot .ma-s2 .select2-selection__arrow { height: 32px !important; right: 8px !important; }
    #myActivityRoot .ma-s2 .select2-selection__arrow b { border-color: #94a3b8 transparent transparent transparent !important; }
    #myActivityRoot .ma-s2 .select2-dropdown { z-index: 60; margin-top: 4px; border-radius: .75rem; border: 1px solid #c7d2e1; overflow: hidden;
        box-shadow: 0 12px 24px -8px #0f172a33; }
    #myActivityRoot .ma-s2 .select2-results__options { max-height: 15rem; }
    #myActivityRoot .ma-s2 .select2-results__option { font-size: .8125rem; padding: .5rem .75rem; }
    #myActivityRoot .ma-s2 .select2-results__option--highlighted[aria-selected] { background: var(--color-sky-50, #e3f3ff); color: var(--color-sky-800, #1c71ae); }
    #myActivityRoot .ma-s2 .select2-results__option[aria-selected="true"] { background: var(--color-sky-100, #d1ecff); color: var(--color-sky-800, #1c71ae); font-weight: 600; }
    #myActivityRoot .ma-s2 .select2-search__field { border-radius: .375rem; border: 1px solid #cbd5e1; padding: .375rem .5rem; font-size: .75rem; outline: none; }
    .dark #myActivityRoot .ma-s2 .select2-selection--single { background: #334155; border-color: #475569; }
    .dark #myActivityRoot .ma-s2 .select2-selection__rendered { color: #e2e8f0 !important; }
    .dark #myActivityRoot .ma-s2 .select2-dropdown { background: #1e293b; border-color: #475569; }
    .dark #myActivityRoot .ma-s2 .select2-results__option { color: #e2e8f0; }
    .dark #myActivityRoot .ma-s2 .select2-results__option--highlighted[aria-selected] { background: var(--color-sky-800, #1c71ae); color: #fff; }
    .dark #myActivityRoot .ma-s2 .select2-results__option[aria-selected="true"] { background: var(--color-sky-900, #124d79); color: #fff; }
    .dark #myActivityRoot .ma-s2 .select2-search__field { background: #334155; border-color: #475569; color: #e2e8f0; }

    .ma-sep { flex: none; width: 1px; align-self: stretch; margin: .25rem .375rem; background: var(--ma-line); }
    .ma-mine { display: inline-flex; align-items: center; gap: .4rem; border-style: dashed; }
    .ma-mine.ma-grad { border-style: solid; border-color: transparent; color: #fff; background: linear-gradient(120deg, var(--ma-g1), var(--ma-g2)); }

    .ma-fcell { display: flex; align-items: center; gap: .75rem; min-width: 14rem; }
    .ma-fsize { display: block; margin-top: .125rem; font-size: .6875rem; color: var(--ma-muted); }
    .ma-ftile { width: 2.125rem; height: 2.125rem; flex: none; border-radius: .5625rem; display: grid; place-items: center; font-size: .5625rem; font-weight: 800; letter-spacing: .04em; }
    .ma-ft-pdf { color: #dc2626; background: #dc262622; } .ma-ft-img { color: #2563eb; background: #2563eb22; }
    .ma-ft-xls { color: #16a34a; background: #16a34a22; } .ma-ft-doc { color: #0369a1; background: #0369a122; } .ma-ft-oth { color: #3193da; background: #3193da22; }
    .dark .ma-ft-pdf { color: #f87171; } .dark .ma-ft-img { color: #60a5fa; } .dark .ma-ft-xls { color: #4ade80; } .dark .ma-ft-doc { color: #38bdf8; } .dark .ma-ft-oth { color: #a0d7ff; }
    .ma-track { display: inline-flex; align-items: center; gap: .3rem; padding: .25rem .6rem; border-radius: 999px; font-size: .6875rem; font-weight: 700; line-height: 1;
        color: var(--color-sky-700, #3193da); background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 12%, transparent);
        border: 1px solid color-mix(in srgb, var(--color-sky-600, #56b1f3) 35%, transparent); transition: background .15s, color .15s, border-color .15s; }
    .ma-track svg { width: .8125rem; height: .8125rem; }
    .ma-track:hover { color: #fff; background: var(--color-sky-700, #3193da); border-color: var(--color-sky-700, #3193da); }
    .dark .ma-track { color: var(--color-sky-400, #7bc8ff); }
    .dark .ma-track:hover { color: #0f172a; background: var(--color-sky-400, #7bc8ff); border-color: var(--color-sky-400, #7bc8ff); }
    /* Track popup (teleported to body, so these are global classes, not scoped to #myActivityRoot) */
    .ma-trk-back { position: fixed; inset: 0; z-index: 90; display: grid; place-items: center; padding: 1rem; background: rgba(15, 23, 42, .5); backdrop-filter: blur(3px); }
    .ma-trk-card { width: min(34rem, 100%); max-height: min(85vh, 40rem); display: flex; flex-direction: column; overflow: hidden; border-radius: 1.25rem;
        background: #fff; color: #0f172a; box-shadow: 0 24px 60px -12px rgba(15, 23, 42, .45); }
    .dark .ma-trk-card { background: #1e293b; color: #f1f5f9; }
    .ma-trk-in { transition: transform .18s ease-out, opacity .18s ease-out; }
    .ma-trk-in-from { opacity: 0; transform: translateY(10px) scale(.97); }
    .ma-trk-in-to { opacity: 1; transform: none; }
    .ma-trk-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.25rem 1rem; }
    .ma-trk-eyebrow { font-size: .625rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--color-sky-700, #3193da); }
    .dark .ma-trk-eyebrow { color: var(--color-sky-400, #7bc8ff); }
    .ma-trk-id { margin-top: .125rem; font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; }
    .ma-trk-desc { margin-top: .125rem; font-size: .75rem; color: #64748b; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .ma-trk-x { flex: none; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: 999px; color: #64748b; background: #f1f5f9; transition: background .15s, color .15s; }
    .ma-trk-x svg { width: 1rem; height: 1rem; }
    .ma-trk-x:hover { background: #e2e8f0; color: #0f172a; }
    .dark .ma-trk-x { background: #334155; color: #cbd5e1; } .dark .ma-trk-x:hover { background: #475569; color: #fff; }
    .ma-trk-sum { display: flex; align-items: center; gap: .75rem; padding: 0 1.25rem 1rem; font-size: .6875rem; font-weight: 600; color: #64748b; white-space: nowrap; }
    .ma-trk-head { background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 7%, transparent); }
    .ma-trk-segs { flex: 1; display: flex; gap: .25rem; }
    .ma-trk-segs i { flex: 1; height: .375rem; border-radius: 999px; background: #e2e8f0; }
    .dark .ma-trk-segs i { background: #334155; }
    .ma-trk-segs i[data-s="done"] { background: #22c55e; } .ma-trk-segs i[data-s="rej"] { background: #ef4444; }
    .ma-trk-segs i[data-s="rev"] { background: #f59e0b; } .ma-trk-segs i[data-s="now"] { background: var(--color-sky-600, #56b1f3); animation: ma-trk-blink 1.6s ease-in-out infinite; }
    @keyframes ma-trk-blink { 50% { opacity: .45; } }
    .ma-trk-sum { padding-top: 1rem; background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 7%, transparent); }
    .ma-trk-wait { display: flex; align-items: center; gap: .625rem; margin: 0 1.25rem 1rem; padding: .625rem .875rem; border-radius: .75rem; font-size: .75rem; color: var(--color-sky-800, #1c71ae);
        background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 14%, transparent); }
    .dark .ma-trk-wait { color: var(--color-sky-300, #a0d7ff); }
    .ma-trk-ping { flex: none; width: .5rem; height: .5rem; border-radius: 999px; background: var(--color-sky-600, #56b1f3); animation: ma-trk-pulse 1.8s ease-in-out infinite; box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #56b1f3) 25%, transparent); }
    .ma-trk-step { animation: ma-trk-rise .35s ease-out both; }
    @keyframes ma-trk-rise { from { opacity: 0; transform: translateY(8px); } }
    .ma-trk-av { position: relative; flex: none; width: 2.5rem; height: 2.5rem; border-radius: 999px; display: grid; place-items: center; font-size: .75rem; font-weight: 800; letter-spacing: .02em;
        color: #64748b; background: #f1f5f9; z-index: 1; }
    .dark .ma-trk-av { color: #cbd5e1; background: #334155; }
    .ma-trk-badge { position: absolute; right: -.125rem; bottom: -.125rem; width: 1.0625rem; height: 1.0625rem; border-radius: 999px; display: grid; place-items: center; color: #fff; background: #cbd5e1; border: 2px solid #fff; }
    .dark .ma-trk-badge { border-color: #1e293b; }
    .ma-trk-badge svg { width: .5625rem; height: .5625rem; }
    .ma-trk-step[data-s="done"] .ma-trk-av { color: #15803d; background: #dcfce7; } .ma-trk-step[data-s="done"] .ma-trk-badge { background: #22c55e; }
    .ma-trk-step[data-s="rej"] .ma-trk-av { color: #b91c1c; background: #fee2e2; } .ma-trk-step[data-s="rej"] .ma-trk-badge { background: #ef4444; }
    .ma-trk-step[data-s="rev"] .ma-trk-av { color: #b45309; background: #fef3c7; } .ma-trk-step[data-s="rev"] .ma-trk-badge { background: #f59e0b; }
    .ma-trk-step[data-s="now"] .ma-trk-av { color: #fff; background: var(--color-sky-600, #56b1f3); box-shadow: 0 0 0 4px color-mix(in srgb, var(--color-sky-600, #56b1f3) 22%, transparent); }
    .ma-trk-step[data-s="now"] .ma-trk-badge { background: var(--color-sky-800, #1c71ae); }
    .ma-trk-step[data-s="wait"] .ma-trk-badge { display: none; }
    .ma-trk-step:not(:last-child)::before { left: 1.1875rem !important; top: 3rem !important; bottom: -.375rem !important; }
    .ma-trk-step { padding: .75rem 0 !important; }
    .ma-trk-flow { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e2e8f0; }
    .dark .ma-trk-flow { border-color: #334155; }
    .ma-trk-flow-title { margin-bottom: .5rem; font-size: .625rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--color-sky-700, #3193da); }
    .dark .ma-trk-flow-title { color: var(--color-sky-400, #7bc8ff); }
    .ma-trk-grp { padding: .5rem 0; }
    .ma-trk-grp-h { display: flex; align-items: center; gap: .5rem; font-size: .75rem; font-weight: 700; }
    .ma-trk-grp-h em { font-style: normal; padding: 0 .4rem; border-radius: 999px; font-size: .625rem; color: #64748b; background: #f1f5f9; }
    .dark .ma-trk-grp-h em { background: #334155; color: #cbd5e1; }
    .ma-trk-none { margin-top: .25rem; font-size: .6875rem; color: #94a3b8; }
    .ma-trk-doc { display: flex; align-items: center; gap: .75rem; margin-top: .375rem; padding: .5rem .75rem; border-radius: .625rem; font-size: .75rem; background: #f8fafc; }
    .dark .ma-trk-doc { background: #273449; }
    .ma-trk-doc b { font-weight: 700; } .ma-trk-doc span { flex: 1; color: #94a3b8; }
    .ma-trk-doc .ma-trk-tag { font-style: normal; }
    .ma-trk-doc .ma-trk-ok { color: #15803d; background: #dcfce7; }
    .ma-trk-stages { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; margin-bottom: .875rem; }
    .ma-trk-stage { display: flex; flex-direction: column; align-items: center; gap: .375rem; padding: .625rem .25rem; border-radius: .875rem; border: 1.5px solid transparent;
        background: #f1f5f9; color: #64748b; transition: background .15s, border-color .15s, color .15s; }
    .dark .ma-trk-stage { background: #273449; color: #94a3b8; }
    .ma-trk-stage:hover { border-color: #cbd5e1; }
    .ma-trk-stage-n { width: 1.75rem; height: 1.75rem; display: grid; place-items: center; border-radius: 999px; font-size: .8125rem; font-weight: 800; color: #fff; background: #cbd5e1; }
    .ma-trk-stage-l { font-size: .6875rem; font-weight: 700; text-align: center; line-height: 1.15; }
    .ma-trk-stage[data-s="done"] .ma-trk-stage-n { background: #22c55e; }
    .ma-trk-stage[data-s="now"] .ma-trk-stage-n { background: var(--color-sky-600, #56b1f3); }
    .ma-trk-stage[aria-selected="true"] { border-color: var(--color-sky-600, #56b1f3); background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 10%, transparent); color: var(--color-sky-800, #1c71ae); }
    .dark .ma-trk-stage[aria-selected="true"] { color: var(--color-sky-300, #a0d7ff); }
    .ma-trk-picks { display: flex; flex-direction: column; gap: .375rem; margin-bottom: .875rem; }
    .ma-trk-pick { display: flex; align-items: center; gap: .75rem; padding: .5rem .75rem; border-radius: .625rem; border: 1.5px solid transparent; font-size: .75rem; text-align: left; background: #f8fafc; }
    .dark .ma-trk-pick { background: #273449; }
    .ma-trk-pick b { font-weight: 700; } .ma-trk-pick span { flex: 1; color: #94a3b8; }
    .ma-trk-pick i { font-style: normal; }
    .ma-trk-pick .ma-trk-ok { color: #15803d; background: #dcfce7; }
    .ma-trk-pick:hover { border-color: #cbd5e1; }
    .ma-trk-pick[aria-selected="true"] { border-color: var(--color-sky-600, #56b1f3); background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 10%, transparent); }
    .ma-trk-bar { flex: 1; height: .375rem; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
    .dark .ma-trk-bar { background: #334155; }
    .ma-trk-bar i { display: block; height: 100%; border-radius: 999px; background: #22c55e; transition: width .4s ease; }
    .ma-trk-body { overflow: auto; padding: 1rem 1.25rem 1.25rem; border-top: 1px solid #e2e8f0; }
    .dark .ma-trk-body { border-color: #334155; }
    .ma-trk-msg { padding: 2rem 0; text-align: center; font-size: .875rem; color: #94a3b8; }
    .ma-trk-list { list-style: none; margin: 0; padding: 0; }
    .ma-trk-step { position: relative; display: flex; align-items: center; gap: .875rem; padding: .625rem 0; }
    .ma-trk-step:not(:last-child)::before { content: ''; position: absolute; left: .8125rem; top: 2.125rem; bottom: -.5rem; width: 2px; background: #e2e8f0; }
    .dark .ma-trk-step:not(:last-child)::before { background: #334155; }
    .ma-trk-step[data-s="done"]:not(:last-child)::before { background: #86efac; }
    .ma-trk-dot { flex: none; width: 1.625rem; height: 1.625rem; border-radius: 999px; display: grid; place-items: center; color: #fff; background: #cbd5e1; z-index: 1; }
    .ma-trk-dot svg { width: .8125rem; height: .8125rem; }
    .ma-trk-step[data-s="done"] .ma-trk-dot { background: #22c55e; }
    .ma-trk-step[data-s="rej"] .ma-trk-dot { background: #ef4444; }
    .ma-trk-step[data-s="rev"] .ma-trk-dot { background: #f59e0b; }
    .ma-trk-step[data-s="now"] .ma-trk-dot { background: var(--color-sky-600, #56b1f3); box-shadow: 0 0 0 5px color-mix(in srgb, var(--color-sky-600, #56b1f3) 22%, transparent); animation: ma-trk-pulse 1.8s ease-in-out infinite; }
    @keyframes ma-trk-pulse { 50% { box-shadow: 0 0 0 8px transparent; } }
    .ma-trk-main { flex: 1; min-width: 0; }
    .ma-trk-name { font-size: .8125rem; font-weight: 700; overflow-wrap: anywhere; }
    .ma-trk-step[data-s="wait"] .ma-trk-name { color: #64748b; font-weight: 600; }
    .ma-trk-meta { margin-top: .125rem; display: flex; flex-wrap: wrap; gap: 0 .35rem; font-size: .6875rem; color: #94a3b8; }
    .ma-trk-tag { flex: none; padding: .2rem .55rem; border-radius: 999px; font-size: .625rem; font-weight: 700; color: #475569; background: #f1f5f9; }
    .dark .ma-trk-tag { background: #334155; color: #cbd5e1; }
    .ma-trk-step[data-s="done"] .ma-trk-tag { color: #15803d; background: #dcfce7; }
    .ma-trk-step[data-s="rej"] .ma-trk-tag { color: #b91c1c; background: #fee2e2; }
    .ma-trk-step[data-s="rev"] .ma-trk-tag { color: #b45309; background: #fef3c7; }
    .ma-trk-step[data-s="now"] .ma-trk-tag { color: var(--color-sky-800, #1c71ae); background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 18%, transparent); }
    .dark .ma-trk-step[data-s="now"] .ma-trk-tag { color: var(--color-sky-300, #a0d7ff); }
    @media (prefers-reduced-motion: reduce) { .ma-trk-step[data-s="now"] .ma-trk-dot { animation: none; } }
    .ma-dead { display: inline-block; padding: .25rem .625rem; border-radius: .5rem; font-size: .75rem; font-weight: 600; line-height: 1.25rem; color: var(--ma-muted); background: var(--ma-soft); cursor: not-allowed; }
    #myActivityRoot .ma-dead, #myActivityRoot a.dsh-id-btn { line-height: 1.25rem; }
</style>

<div id="myActivityRoot" :class="embedded ? '' : 'mt-4'"
    data-combined="{{ $combined ? '1' : '0' }}"
    @if ($asPanel ?? false) data-panel="1" data-docked="1" data-embedded="1" @endif
    x-data="myActivity({ documentsUrl: '{{ route('my-activity.documents') }}', messagesUrl: '{{ route('my-activity.messages') }}', filesUrl: '{{ route('my-activity.files') }}', combined: {{ $combined ? 'true' : 'false' }} })"
    x-init="init()"
    x-show="mode !== ''"
    @my-activity-open.window="open($event.detail)">

    @if ($combined)
        {{-- Count tiles replace the three separate tabs --}}
        <div class="ma-tiles" role="tablist" aria-label="My Activity" x-show="mode !== ''">
            <template x-for="t in tiles" :key="t.mode">
                <button type="button" role="tab" class="ma-tile" :aria-selected="mode === t.mode" @click="open(t.mode)">
                    <span class="ma-ic" x-html="t.icon"></span>
                    <span class="min-w-0">
                        <span class="ma-n" x-text="count(t.mode)"></span>
                        <span class="ma-l" x-text="t.label"></span>
                    </span>
                </button>
            </template>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3" :class="mode === 'both' ? 'xl:grid-cols-2' : ''">

        {{-- My Document --}}
        <div x-show="mode === 'doc' || mode === 'both'"
            :class="embedded ? '' : 'rounded-lg border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800'">

            <div class="border-b border-slate-200 p-4 dark:border-slate-700">
                <div class="grid gap-3 lg:grid-cols-12">
                    <div class="grid grid-cols-2 gap-3 lg:col-span-4">
                        <div class="ma-s2 min-w-0">
                            <select x-model="docType" x-init="$nextTick(() => s2($el, 'docType', 'docTypes', () => loadDocs(1), 8))" class="{{ $selectCls }}">
                                <option value="">All Doctype</option>
                                <template x-for="t in docTypes" :key="t"><option :value="t" x-text="t"></option></template>
                            </select>
                        </div>
                        <div class="ma-s2 min-w-0">
                            <select x-model="docStatus" x-init="$nextTick(() => s2($el, 'docStatus', 'docStatuses', () => loadDocs(1), -1))" class="{{ $selectCls }}">
                                <option value="">All Status</option>
                                <template x-for="st in docStatuses" :key="st.code + st.label"><option :value="st.code" x-text="st.label"></option></template>
                            </select>
                        </div>
                    </div>
                    <div class="lg:col-span-4">
                        <input type="text" x-model="docQ" @input.debounce.400ms="loadDocs(1)" placeholder="Search..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    </div>
                    <div class="lg:col-span-4">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <span class="hidden shrink-0 sm:inline">Show</span>
                            <select x-model.number="perPage" @change="loadDocs(1); loadMsgs(1); loadFiles(1)" class="ma-show {{ $selectCls }}">
                                <option value="10">10</option><option value="25">25</option>
                                <option value="50">50</option><option value="100">100</option>
                            </select>
                            <span class="hidden shrink-0 sm:inline">Entries</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <div class="overflow-x-auto" x-show="docs.length">
                    @if ($combined)
                    <table class="w-full text-left text-sm dt-cards">
                        <thead class="{{ $theadCls }}">
                            <tr>
                                <th class="{{ $thCls }}">Doc ID</th>
                                <th class="{{ $thCls }}">Type</th>
                                <th class="{{ $thCls }}">Description</th>
                                <th class="{{ $thCls }}">Company</th>
                                <th class="{{ $thCls }}">Dept</th>
                                <th class="{{ $thCls }}">Date</th>
                                <th class="{{ $thCls }}">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="d in docs" :key="d.docid">
                                {{-- no .ma-r on purpose: the dashboard skin turns .ma-r rows into a card list --}}
                                <tr class="{{ $rowCls }} dt-collapsible" :data-s="d.code">
                                    <td data-label="" class="dt-c dt-title whitespace-nowrap px-3 py-2.5 align-middle">
                                        <a :href="d.href" target="_blank" rel="noopener noreferrer" class="dsh-id dsh-id-btn" x-text="d.docid"></a>
                                        <button type="button" @click="openTrack(d)" class="ma-track ml-2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M6 8.5v3a3 3 0 0 0 3 3h6a3 3 0 0 1 3 3"/></svg>Track</button>
                                    </td>
                                    <td data-label="Type" class="dt-c {{ $tdCls }}" x-text="d.type"></td>
                                    <td data-label="Description" class="dt-c px-3 py-2.5 align-middle text-slate-700 dark:text-slate-200" style="min-width:16rem;max-width:36rem" x-text="d.info || '-'"></td>
                                    <td data-label="Company" class="dt-c dt-extra {{ $tdCls }}" x-text="d.company || '-'"></td>
                                    <td data-label="Dept" class="dt-c dt-extra {{ $tdCls }}" x-text="d.dept || '-'"></td>
                                    <td data-label="Date" class="dt-c {{ $tdCls }}" x-text="fmt(d.date)"></td>
                                    <td data-label="Status" class="dt-c whitespace-nowrap px-3 py-2.5 align-middle">
                                        <span class="dsh-st" :class="statusClass(d.code)" x-text="d.status"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    @else
                    <table class="w-full text-left text-sm">
                        <thead class="{{ $theadCls }}">
                            <tr>
                                <th class="{{ $thCls }}">Doc ID</th>
                                <th class="{{ $thCls }} ma-xcol">Type</th>
                                <th class="{{ $thCls }}">Company</th>
                                <th class="{{ $thCls }}">Dept</th>
                                <th class="{{ $thCls }}">Date</th>
                                <th class="{{ $thCls }}">Desc</th>
                                <th class="{{ $thCls }}">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="d in docs" :key="d.docid">
                                <tr class="{{ $rowCls }} ma-r ma-r-doc" :data-s="d.code">
                                    <td class="whitespace-nowrap px-3 py-2 align-middle">
                                        <a :href="d.href" target="_blank" rel="noopener noreferrer" class="{{ $pillCls }}" x-text="d.docid"></a>
                                        {{-- documents still in approval: where is it now --}}
                                        <button type="button" x-show="d.code === 'P'" @click="openTrack(d)" class="ma-track ml-2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M6 8.5v3a3 3 0 0 0 3 3h6a3 3 0 0 1 3 3"/></svg>Track</button>
                                    </td>
                                    <td class="{{ $tdCls }}" x-text="d.type"></td>
                                    <td class="{{ $tdCls }}" x-text="d.company || '-'"></td>
                                    <td class="{{ $tdCls }}" x-text="d.dept || '-'"></td>
                                    <td class="{{ $tdCls }}" x-text="fmt(d.date)"></td>
                                    <td class="px-3 py-2 align-middle text-slate-600 dark:text-slate-300" x-text="d.info || '-'"></td>
                                    <td class="whitespace-nowrap px-3 py-2 align-middle">
                                        <span class="rounded-full px-2 py-0.5 text-[0.625rem] font-semibold" :class="statusClass(d.code)" x-text="d.status"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    @endif
                </div>
                <div x-show="docsLoading" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">Loading…</div>
                <div x-show="!docsLoading && !docs.length" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">No data available</div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                <span x-text="'Showing ' + docPg.from + ' to ' + docPg.to + ' of ' + docPg.total + ' entries'"></span>
                <div class="flex gap-2">
                    <button type="button" @click="loadDocs(docPg.page - 1)" :disabled="docPg.page <= 1" class="{{ $pagerBtn }}">Previous</button>
                    <button type="button" @click="loadDocs(docPg.page + 1)" :disabled="docPg.page >= docPg.last_page" class="{{ $pagerBtn }}">Next</button>
                </div>
            </div>
        </div>

        {{-- Track: approval detail of one document (teleported to <body> so it centres on the screen, not inside a transformed ancestor) --}}
        <template x-teleport="body">
            <div class="ma-trk-back" x-show="track.open" x-cloak x-transition.opacity.duration.150ms
                @click.self="track.open = false" @keydown.escape.window="track.open = false">
                <div class="ma-trk-card" x-show="track.open" x-transition:enter="ma-trk-in" x-transition:enter-start="ma-trk-in-from" x-transition:enter-end="ma-trk-in-to">
                    <div class="ma-trk-head">
                        <div class="min-w-0">
                            <div class="ma-trk-eyebrow">Approval Tracking</div>
                            <div class="ma-trk-id" x-text="track.doc && track.doc.docid"></div>
                            <div class="ma-trk-desc" x-text="track.doc && (track.doc.info || track.doc.type)"></div>
                        </div>
                        <button type="button" class="ma-trk-x" @click="track.open = false" aria-label="Close">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="ma-trk-sum" x-show="!track.loading && !track.error && track.rows.length">
                        <div class="ma-trk-segs"><template x-for="(a, i) in track.rows" :key="i"><i :data-s="stepState(a)"></i></template></div>
                        <span x-text="trackDone() + ' of ' + track.rows.length + ' approved'"></span>
                    </div>

                    <div class="ma-trk-wait" x-show="!track.loading && !track.error && trackNow()" x-cloak>
                        <span class="ma-trk-ping"></span>
                        <span>Waiting on <b x-text="trackNow() && trackNow().aprv_name"></b><template x-if="trackNowDays() !== null"><span x-text="' · ' + (trackNowDays() === 0 ? 'since today' : trackNowDays() + (trackNowDays() === 1 ? ' day' : ' days'))"></span></template></span>
                    </div>

                    <div class="ma-trk-body">
                        {{-- SPPB / SPPJ / SPPK / SPPT: steps after the request; click one to see its documents and approval line --}}
                        <div class="ma-trk-stages" x-show="track.flow" x-cloak>
                            <template x-for="g in trackStages()" :key="g.key">
                                <button type="button" class="ma-trk-stage" :data-s="stageState(g)" :aria-selected="track.stage === g.key" @click="selectStage(g.key)">
                                    <span class="ma-trk-stage-n" x-text="g.items.length"></span>
                                    <span class="ma-trk-stage-l" x-text="g.label"></span>
                                </button>
                            </template>
                        </div>

                        <div class="ma-trk-picks" x-show="track.stage !== 'req' && stageItems().length" x-cloak>
                            <template x-for="x in stageItems()" :key="x.doc">
                                <button type="button" class="ma-trk-pick" :aria-selected="track.sel === x.doc" @click="pickDoc(x)">
                                    <b x-text="x.doc"></b>
                                    <span x-text="fmt(x.date)"></span>
                                    <i class="ma-trk-tag" :class="x.is_approved ? 'ma-trk-ok' : ''" x-text="flowLabel(x)"></i>
                                </button>
                            </template>
                        </div>
                        <div x-show="track.stage !== 'req' && !stageItems().length" class="ma-trk-msg" x-cloak>Not created yet</div>
                        <div x-show="track.stage !== 'req' && stageItems().length > 1 && !track.sel" class="ma-trk-msg" x-cloak>Pick a document above to see its approval line.</div>

                        <div x-show="track.loading" class="ma-trk-msg">Loading…</div>
                        <div x-show="!track.loading && track.error" class="ma-trk-msg" style="color:#dc2626">Could not load approval detail.</div>
                        <div x-show="!track.loading && !track.error && !track.rows.length && (track.stage === 'req' || track.sel)" class="ma-trk-msg"
                            x-text="'No approval line for this document' + (selDoc() ? ' · ' + flowLabel(selDoc()) : '')"></div>

                        <ol class="ma-trk-list" x-show="!track.loading && track.rows.length">
                            <template x-for="(a, i) in track.rows" :key="i">
                                <li class="ma-trk-step" :data-s="stepState(a)" :style="'animation-delay:' + (i * 70) + 'ms'">
                                    <span class="ma-trk-av">
                                        <span x-text="initials(a.aprv_name)"></span>
                                        <em class="ma-trk-badge">
                                            <svg x-show="stepState(a) === 'done'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                            <svg x-show="stepState(a) === 'rej'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round"><path d="M7 7l10 10M17 7L7 17"/></svg>
                                            <svg x-show="stepState(a) === 'now'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M12 6v6l4 2"/></svg>
                                            <svg x-show="stepState(a) === 'rev'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M12 7v6M12 17h.01"/></svg>
                                        </em>
                                    </span>
                                    <div class="ma-trk-main">
                                        <div class="ma-trk-name" x-text="a.aprv_name"></div>
                                        <div class="ma-trk-meta">
                                            <span x-text="'Level ' + Number(a.aprv_leveling)"></span>
                                            <template x-if="a.aprv_datebefore"><span x-text="'· Received ' + fmt(a.aprv_datebefore)"></span></template>
                                            <template x-if="a.aprv_dateafter"><span x-text="'· Actioned ' + fmt(a.aprv_dateafter)"></span></template>
                                        </div>
                                    </div>
                                    <span class="ma-trk-tag" x-text="stepLabel(a)"></span>
                                </li>
                            </template>
                        </ol>
                    </div>
                </div>
            </div>
        </template>

        {{-- My Message --}}
        <div x-show="mode === 'msg' || mode === 'both'"
            :class="embedded ? '' : 'rounded-lg border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800'">

            {{-- Only comments others wrote on my documents (My Comments tab removed) --}}
            <div x-show="msgScope === 'others' && msgPg.total > 0" x-cloak
                class="mx-4 mt-4 flex items-center gap-3 rounded-2xl bg-sky-50 py-1.5 pl-3 pr-1.5 text-xs dark:bg-sky-500/10">
                <span class="flex h-2 w-2 shrink-0">
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-sky-600"></span>
                </span>
                <span class="min-w-0 flex-1 truncate text-slate-600 dark:text-slate-300" title="Opening a comment removes it from this list.">
                    <b class="font-bold text-slate-900 dark:text-white" x-text="msgPg.total"></b> unread <span x-text="msgPg.total === 1 ? 'comment' : 'comments'"></span>
                </span>
                <button type="button" @click="markMsgsRead([], true)"
                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-white px-3 py-1.5 font-semibold text-sky-700 shadow-sm transition hover:bg-sky-100 active:scale-95 dark:bg-white/10 dark:text-sky-300 dark:shadow-none dark:hover:bg-white/15">
                    <i class="fa-solid fa-check-double text-[.6875rem]"></i> Mark all read
                </button>
            </div>

            <div class="border-b border-slate-200 p-4 dark:border-slate-700">
                <div class="grid gap-3 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <input type="text" x-model="msgQ" @input.debounce.400ms="loadMsgs(1)" placeholder="Search..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    </div>
                    {{-- Filters: doctype + comment date range (From / To). Kept in one block so the phone turns it into the filter button. --}}
                    <div class="lg:col-span-6">
                        <div class="ma-mfilters grid grid-cols-2 gap-2 lg:grid-cols-3">
                            <div class="col-span-2 min-w-0 lg:col-span-1">
                                <select x-model="msgType" @change="loadMsgs(1)" class="{{ $selectCls }}">
                                    <option value="">All Doctype</option>
                                    <template x-for="t in msgTypes" :key="t"><option :value="t" x-text="t"></option></template>
                                </select>
                            </div>
                            <label class="ma-dfield min-w-0">
                                <span>From</span>
                                <input type="date" x-model="msgFrom" :max="msgTo || null" @change="loadMsgs(1)"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            </label>
                            <label class="ma-dfield min-w-0">
                                <span>To</span>
                                <input type="date" x-model="msgTo" :min="msgFrom || null" @change="loadMsgs(1)"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                            </label>
                        </div>
                    </div>
                    <div class="lg:col-span-2">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <span class="hidden shrink-0 sm:inline">Show</span>
                            <select x-model.number="perPage" @change="loadDocs(1); loadMsgs(1); loadFiles(1)" class="ma-show {{ $selectCls }}">
                                <option value="10">10</option><option value="25">25</option>
                                <option value="50">50</option><option value="100">100</option>
                            </select>
                            <span class="hidden shrink-0 sm:inline">Entries</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <div class="overflow-x-auto" x-show="msgs.length">
                    <table class="w-full text-left text-sm {{ $combined ? 'dt-cards' : 'no-cards' }}">
                        <thead class="{{ $theadCls }}">
                            <tr>
                                <th class="{{ $thCls }}">Doc ID</th>
                                <th class="{{ $thCls }}">Type</th>
                                <th class="{{ $thCls }}">Company</th>
                                <th class="{{ $thCls }}">Dept</th>
                                <th class="{{ $thCls }}">Date</th>
                                <th class="{{ $thCls }}">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="m in msgs" :key="m.id">
                                {{-- no .ma-r on purpose: the dashboard skin turns .ma-r rows into a card list --}}
                                <tr class="{{ $rowCls }} {{ $combined ? 'dt-collapsible' : 'ma-r ma-r-msg' }}">
                                    <td data-label="" class="dt-c dt-title whitespace-nowrap px-3 py-2 align-middle">
                                        <a x-show="m.href" :href="m.href" @click="openMsg(m)" target="_blank" rel="noopener noreferrer" class="{{ $combined ? 'dsh-id dsh-id-btn' : $pillCls }}" x-text="m.docid"></a>
                                        <span x-show="!m.href" class="{{ $combined ? 'ma-dead' : 'inline-flex items-center rounded-md bg-gray-700 px-2 py-1 text-[0.6875rem] font-bold text-white dark:bg-blue-700' }}" x-text="m.docid"></span>
                                    </td>
                                    <td data-label="Type" class="dt-c {{ $tdCls }}" x-text="m.type"></td>
                                    <td data-label="Company" class="dt-c dt-extra {{ $tdCls }}" x-text="m.company || '-'"></td>
                                    <td data-label="Dept" class="dt-c dt-extra {{ $tdCls }}" x-text="m.dept || '-'"></td>
                                    <td data-label="Date" class="dt-c {{ $tdCls }}" x-text="fmt(m.date)"></td>
                                    <td data-label="Message" class="dt-c px-3 py-2 align-middle text-slate-600 dark:text-slate-300" @click="openMsg(m)">
                                        <b x-show="msgScope === 'others' && m.by" class="ma-by" x-text="m.by"></b>
                                        <span x-show="m.private" class="mr-1 rounded-full bg-amber-100 px-2 py-0.5 text-[0.625rem] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Private</span>
                                        <span class="whitespace-pre-line break-words" x-text="m.text"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div x-show="msgsLoading" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">Loading…</div>
                <div x-show="!msgsLoading && !msgs.length" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">No data available</div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                <span x-text="'Showing ' + msgPg.from + ' to ' + msgPg.to + ' of ' + msgPg.total + ' entries'"></span>
                <div class="flex gap-2">
                    <button type="button" @click="loadMsgs(msgPg.page - 1)" :disabled="msgPg.page <= 1" class="{{ $pagerBtn }}">Previous</button>
                    <button type="button" @click="loadMsgs(msgPg.page + 1)" :disabled="msgPg.page >= msgPg.last_page" class="{{ $pagerBtn }}">Next</button>
                </div>
            </div>
        </div>

        {{-- My Files --}}
        <div x-show="mode === 'file' || mode === 'both'"
            :class="embedded ? '' : 'rounded-lg border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800'">

            <div class="border-b border-slate-200 p-4 dark:border-slate-700">
                <div class="grid gap-3 lg:grid-cols-12">
                    <div class="ma-s2 min-w-0 lg:col-span-4">
                        <select x-model="fileExt" x-init="$nextTick(() => s2($el, 'fileExt', 'fileExts', () => loadFiles(1), -1))" class="{{ $selectCls }}">
                            <option value="">All File Types</option>
                            <template x-for="e in fileExts" :key="e"><option :value="e" x-text="e.toUpperCase()"></option></template>
                        </select>
                    </div>
                    <div class="lg:col-span-4">
                        <input type="text" x-model="fileQ" @input.debounce.400ms="loadFiles(1)" placeholder="Search..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                    </div>
                    <div class="lg:col-span-4">
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <span class="hidden shrink-0 sm:inline">Show</span>
                            <select x-model.number="perPage" @change="loadDocs(1); loadMsgs(1); loadFiles(1)" class="ma-show {{ $selectCls }}">
                                <option value="10">10</option><option value="25">25</option>
                                <option value="50">50</option><option value="100">100</option>
                            </select>
                            <span class="hidden shrink-0 sm:inline">Entries</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <div class="overflow-x-auto" x-show="files.length">
                    <table class="w-full text-left text-sm {{ $combined ? 'dt-cards' : 'no-cards' }}">
                        <thead class="{{ $theadCls }}">
                            <tr>
                                <th class="{{ $thCls }}">File</th>
                                <th class="{{ $thCls }}">Doc ID</th>
                                <th class="{{ $thCls }}">Type</th>
                                <th class="{{ $thCls }}">Company</th>
                                <th class="{{ $thCls }}">Dept</th>
                                <th class="{{ $thCls }}">Uploaded</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="f in files" :key="f.id">
                                {{-- no .ma-r on purpose: the dashboard skin turns .ma-r rows into a card list --}}
                                <tr class="{{ $rowCls }} {{ $combined ? 'dt-collapsible' : 'ma-r ma-r-file' }}">
                                    <td data-label="" class="dt-c dt-title px-3 py-2 align-middle">
                                        <div class="ma-fcell">
                                            <span class="ma-ftile" :class="'ma-ft-' + fileKind(f.ext)" x-text="(f.ext || 'file').toUpperCase().slice(0, 4)"></span>
                                            <span class="min-w-0">
                                                <a :href="f.file" target="_blank" rel="noopener noreferrer"
                                                    class="break-all font-medium text-blue-600 hover:underline dark:text-cyan-400" x-text="f.name"></a>
                                                <small class="ma-fsize" x-text="size(f.size)"></small>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Doc ID" class="dt-c whitespace-nowrap px-3 py-2 align-middle">
                                        <a x-show="f.href" :href="f.href" target="_blank" rel="noopener noreferrer" class="{{ $combined ? 'dsh-id dsh-id-btn' : $pillCls }}" x-text="f.docid"></a>
                                        <span x-show="!f.href" class="ma-dead" title="Document not found" x-text="f.docid || '-'"></span>
                                    </td>
                                    <td data-label="Type" class="dt-c {{ $tdCls }}" x-text="f.type || '-'"></td>
                                    <td data-label="Company" class="dt-c dt-extra {{ $tdCls }}" x-text="f.company || '-'"></td>
                                    <td data-label="Dept" class="dt-c dt-extra {{ $tdCls }}" x-text="f.dept || '-'"></td>
                                    <td data-label="Uploaded" class="dt-c {{ $tdCls }}" x-text="fmt(f.date)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div x-show="filesLoading" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">Loading…</div>
                <div x-show="!filesLoading && !files.length" class="py-10 text-center text-sm text-slate-400 dark:text-slate-500">No data available</div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                <span x-text="'Showing ' + filePg.from + ' to ' + filePg.to + ' of ' + filePg.total + ' entries'"></span>
                <div class="flex gap-2">
                    <button type="button" @click="loadFiles(filePg.page - 1)" :disabled="filePg.page <= 1" class="{{ $pagerBtn }}">Previous</button>
                    <button type="button" @click="loadFiles(filePg.page + 1)" :disabled="filePg.page >= filePg.last_page" class="{{ $pagerBtn }}">Next</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/multidashboard/my-activity.js') }}?v={{ filemtime(public_path('assets/js/multidashboard/my-activity.js')) }}"></script>
<script>
    // Adds "My Message" / "My Document" to the dashboard's own tab bar. Each dashboard has its
    // own tab JS, so rather than touch all of them we hook the DOM they share: a row of
    // button#tab-* (#wh-tab-* on Warehouse) inside a card whose other children are the filters,
    // list and pagination. Selecting one of ours hides those and shows the panel in their place;
    // clicking any original tab undoes that and lets the dashboard's own handler run as before.
    (function () {
        const ACTIVE = 'rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-200 bg-black text-white shadow-sm dark:bg-zinc-700';
        const IDLE = 'rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-all duration-200 hover:bg-slate-50 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700';
        const TAB_SEL = 'button[id^="tab-"], button[id^="wh-tab-"]';

        function setup() {
            const root = document.getElementById('myActivityRoot');
            if (!root) return;
            // the standalone panel (components/panel/my-activity) sits where it is: no dock, no tab
            if (root.dataset.panel === '1') return;
            const dock = document.getElementById('myActivityDock');
            if (root.dataset.combined === '1' && dock) { root.dataset.embedded = '1'; root.dataset.docked = '1'; dock.appendChild(root); return; }
            const first = document.querySelector(TAB_SEL);
            if (!first) return;

            // The card is the tabs' bordered, rounded box; the header is its child that holds the tab bar. Tab bars are wrapped
            // a different number of levels deep from one dashboard to the next (some have an extra flex wrapper around the
            // tabs), so walk up from the bar to the card instead of assuming bar > header > card.
            const bar = first.parentElement;
            const card = bar.closest('[class*="rounded-"][class*="border"]');
            if (!card || card === document.body || !card.contains(bar)) return;
            let header = bar;
            while (header.parentElement && header.parentElement !== card) header = header.parentElement;
            if (header.parentElement !== card) return;

            const combined = root.dataset.combined === '1';
            const defs = combined
                ? [{ id: 'my-tab-activity', mode: 'activity', label: MA_ICONS.user + '<span>My Activity</span>' }]
                : [
                    { id: 'my-tab-document', mode: 'doc', label: '📄 My Document' },
                    { id: 'my-tab-message', mode: 'msg', label: '💬 My Message' },
                    { id: 'my-tab-files', mode: 'file', label: '📎 My Files' },
                ];
            const mine = defs.map(t => {
                const b = document.createElement('button');
                b.type = 'button'; b.id = t.id; b.innerHTML = t.label; b.className = combined ? 'dsh-tab' : IDLE;
                b.dataset.mode = t.mode;
                bar.appendChild(b);
                return b;
            });
            const styleOf = (o, on) => { o.className = combined ? (on ? 'dsh-tab dsh-tab-on' : 'dsh-tab') : (on ? ACTIVE : IDLE); };

            root.dataset.embedded = '1';
            card.appendChild(root);

            let hidden = [];
            const hideBody = () => {
                if (hidden.length) return;
                hidden = [...card.children].filter(el => el !== header && el !== root );
                hidden.forEach(el => { el.dataset.prevDisplay = el.style.display; el.style.display = 'none'; });
            };
            const showBody = () => {
                hidden.forEach(el => { el.style.display = el.dataset.prevDisplay || ''; });
                hidden = [];
            };
            const emit = mode => window.dispatchEvent(new CustomEvent('my-activity-open', { detail: mode }));

            mine.forEach(b => b.addEventListener('click', () => {
                // deactivate the dashboard's own tabs; ours take the active style
                bar.querySelectorAll(TAB_SEL).forEach(o => { o.className = combined ? 'dsh-tab' : IDLE; });
                mine.forEach(o => styleOf(o, o === b));
                hideBody();
                emit(b.dataset.mode);
            }));

            // Default tab: Waiting Approval when the user has something waiting, otherwise My Activity.
            // The dashboards open on their first tab (Waiting Approval); only flip to My Activity when nothing is waiting,
            // and never if the user already picked a tab themselves while the count was loading.
            if (combined && /waiting approval/i.test(first.textContent || '')) {
                let touched = false;
                bar.addEventListener('click', () => { touched = true; }, true);
                fetch(@json(route('my-activity.waiting-count')), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(r => r.ok ? r.json() : null)
                    .then(r => { if (r && r.count === 0 && !touched) mine[0].click(); })
                    .catch(() => {});
            }

            // Delegated + capture so it runs before the dashboard's own click handler,
            // which then re-styles its tabs and reloads its data as usual.
            bar.addEventListener('click', e => {
                const t = e.target.closest(TAB_SEL);
                if (!t || mine.includes(t)) return;
                mine.forEach(o => styleOf(o, false));
                showBody();
                emit('');
            }, true);
        }

        // Both the dashboard's tab bar and #myActivityRoot are above this script, so run now —
        // that is always before Alpine initialises myActivity() and reads data-embedded.
        setup();
    })();
</script>
