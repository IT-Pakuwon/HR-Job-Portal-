{{-- Dashboard skin on top of _dsh-theme: icon tiles for the KPI cards, and the tab panel as a grouped list.
     Included by multidashboard/index only (My Page keeps its own look). The list tables are built by the dashboards' own scripts,
     so they are restyled here by container id; dsh-skin.js adds what CSS cannot (icons, age labels and groups, sliding tab marker). --}}
<style>
    :root {
        --dsh-warn: #b45309;
        --dsh-warn-soft: #fef3e2;
    }

    .dark {
        --dsh-warn: #fbbf24;
        --dsh-warn-soft: #3a2d12;
    }

    /* ── white glass: a soft accent-tinted backdrop, and the cards become frosted panes over it ── */
    :root { --dsh-glass: rgba(255, 255, 255, .58); --dsh-glass-edge: rgba(255, 255, 255, .7); --dsh-glass-blur: blur(14px) saturate(1.5); }
    .dark { --dsh-glass: rgba(30, 41, 59, .55); --dsh-glass-edge: rgba(148, 163, 184, .18); }
    .dsh-glass-root { position: relative; isolation: isolate; min-height: calc(100vh - 4rem); }
    .dsh-glass-root :is(.rounded-xl, .rounded-2xl, .rounded-lg).bg-white:not(select, input),
    .dsh-glass-root .dsh-kpi {
        background-color: var(--dsh-glass) !important;
        border-color: var(--dsh-glass-edge) !important;
        -webkit-backdrop-filter: var(--dsh-glass-blur); backdrop-filter: var(--dsh-glass-blur);
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px -12px rgba(15, 23, 42, .12);
    }
    .dsh-glass-root .dsh-kpis .dsh-kpi { border: 1px solid var(--dsh-line) !important; }
    .dsh-glass-root .dsh-kpis .dsh-kpi.dsh-kpi-on { background-color: color-mix(in srgb, var(--dsh-accent) 14%, var(--dsh-glass)) !important; border-color: color-mix(in srgb, var(--dsh-accent) 70%, var(--dsh-card)) !important; }

    /* ── KPI tiles: icon | number over label ── */
    .dsh-kpis { grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); }

    .dsh-kpi {
        display: grid;
        grid-template-columns: 2.5rem minmax(0, 1fr);
        grid-template-rows: auto auto;
        align-content: center;
        align-items: center;
        column-gap: .875rem;
        row-gap: .125rem;
        padding: 1rem;
        border-radius: 1rem;
        transition: transform .15s, border-color .15s, background-color .15s;
    }

    .dsh-kpi:not(.dsh-kpi-static):hover { transform: translateY(-2px); }
    .dsh-kpi > .dsh-ico {
        grid-column: 1; grid-row: 1 / 3;
        width: 2.5rem; height: 2.5rem; border-radius: .75rem;
        display: grid; place-items: center;
        background: var(--dsh-soft); color: var(--dsh-muted);
        transition: background-color .15s, color .15s;
    }
    .dsh-ico svg { width: 1.125rem; height: 1.125rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .dsh-kpi > .dsh-kpi-n { grid-column: 2; grid-row: 1; font-size: 1.5rem; min-width: 0; overflow-wrap: anywhere; } /* long money values wrap */
    .dsh-kpi > .dsh-kpi-l { grid-column: 2; grid-row: 2; line-height: 1.3; min-width: 0; white-space: normal; overflow-wrap: anywhere; } /* long labels wrap inside the card */
    .dsh-kpi { min-width: 0; overflow: hidden; }
    .dsh-kpis .dsh-kpi.dsh-kpi-on { background: var(--dsh-accent-soft); box-shadow: none; }
    .dsh-kpi.dsh-kpi-on > .dsh-ico { background: var(--dsh-accent); color: #fff; }
    .dark .dsh-kpi.dsh-kpi-on > .dsh-ico { color: #0f172a; }

    /* ── tab panel ── */
    .dsh-panel { border-radius: 1rem !important; box-shadow: none !important; }

    /* folder-style tabs: .dsh-mark is the raised tab that slides under the active label (sized by dsh-skin.js) */
    .dsh-tabbar { position: relative; padding: .5rem .5rem 0; gap: .125rem; border-bottom: 1px solid var(--dsh-line); --dsh-tabfill: color-mix(in srgb, var(--dsh-accent) 7%, transparent); --dsh-tabedge: color-mix(in srgb, var(--dsh-accent) 35%, var(--dsh-card)); }
    .dsh-tab { position: relative; z-index: 1; padding: .6875rem .875rem .625rem; border-bottom: 0; transition: color .2s, transform .2s; }
    .dsh-tab:not(.dsh-tab-on):hover { transform: translateY(-1px); }
    .dsh-tab { font-weight: 500 !important; }
    .dsh-tab-on, .dsh-tab-on:hover { color: var(--dsh-accent); border-bottom-color: transparent; font-weight: 600 !important; }
    .dsh-mark {
        position: absolute; top: 0; left: 0; width: 0; height: 0;
        background: var(--dsh-tabfill); pointer-events: none; z-index: 0;
        border: 1px solid var(--dsh-tabedge); border-radius: .75rem .75rem 0 0;
        transition: transform .42s cubic-bezier(.22, 1.25, .36, 1), width .42s cubic-bezier(.22, 1.25, .36, 1), height .3s;
    }
    /* no white card behind the tab row: the page shows through, the body below stays a white card */
    .dsh-fold { position: relative; overflow: clip; border-radius: 1rem; background: transparent !important; border: 0 !important; box-shadow: none !important; }
    .dsh-fold::after { content: ""; position: absolute; inset: 0; z-index: 5; pointer-events: none; border: 1px solid var(--dsh-line); border-radius: 1rem; }
    /* frosted-glass tab row */
    .dsh-fold > .dsh-fold-head {
        background: var(--dsh-glass);
        -webkit-backdrop-filter: var(--dsh-glass-blur); backdrop-filter: var(--dsh-glass-blur);
        border: 0; border-bottom: 1px solid var(--dsh-line);
    }
    .dark .dsh-fold > .dsh-fold-head { background: rgba(30, 41, 59, .55); }
    .dsh-fold > :not(.dsh-fold-head) { background: var(--dsh-glass); -webkit-backdrop-filter: var(--dsh-glass-blur); backdrop-filter: var(--dsh-glass-blur); }
    /* the panel content eases in when a tab opens */
    @keyframes dsh-pane-in { from { opacity: 0; transform: translateX(calc(var(--dsh-dir, 0) * 18px)) translateY(6px); } to { opacity: 1; transform: none; } }
    @keyframes dsh-ico-pop { 0% { transform: scale(.6) rotate(-12deg); } 60% { transform: scale(1.2) rotate(4deg); } 100% { transform: none; } }
    .dsh-tab-on svg, .dsh-tab-on i { animation: dsh-ico-pop .45s cubic-bezier(.34, 1.56, .64, 1); }
    :is(#dashboardCardList, #whCardList, #approvalCardList, #myActivityRoot) { animation: dsh-pane-in .4s cubic-bezier(.22, 1, .36, 1); }
    @media (prefers-reduced-motion: reduce) {
        .dsh-mark, .dsh-tab { transition: none; }
        :is(#dashboardCardList, #whCardList, #approvalCardList, #myActivityRoot) { animation: none; }
    }

    /* filters */
    .dsh-panel input[type="text"],
    .dsh-panel select,
    .dsh-panel .select2-container .select2-selection--single,
    #myActivityRoot input[type="text"],
    #myActivityRoot select {
        background-color: var(--dsh-soft) !important;
        border-color: transparent !important;
        border-radius: .625rem !important;
    }
    /* selects get the same soft grey as the Search box: this out-ranks the white select classes and the glass skin */
    :is(.dsh-glass-root, body) :is(.dsh-panel, #myActivityRoot) select {
        background-color: var(--dsh-soft) !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important; backdrop-filter: none !important;
        border: 1px solid transparent !important;
    }
    /* Doctype / Status filters are plain selects like Show / Entries (dsh-skin.js turns Select2 off for them) */
    :is(#approvalDoctypeWrap, #dashboardFilterWrap, #statusFilterWrap, #whDoctypeFilterInnerWrap) select { display: block; width: 100%; }
    /* the opened list takes the skin too (Chrome/Edge 135+; older browsers keep the native list, dark-aware via color-scheme) */
    .dsh-panel select, #myActivityRoot select { color-scheme: light; }
    .dark .dsh-panel select, .dark #myActivityRoot select { color-scheme: dark; }
    @supports (appearance: base-select) {
        .dsh-panel select, #myActivityRoot select, .dsh-panel select::picker(select), #myActivityRoot select::picker(select) { appearance: base-select; }
        /* base-select is a flex row (label + arrow); the filter rule above forced display:block, which dropped the arrow onto its own line */
        :is(#approvalDoctypeWrap, #dashboardFilterWrap, #statusFilterWrap, #whDoctypeFilterInnerWrap) select { display: flex; align-items: center; justify-content: space-between; }
        .dsh-panel select::picker(select), #myActivityRoot select::picker(select) {
            margin-top: .25rem; padding: .25rem; max-height: 18rem;
            background: var(--dsh-card, #fff); color: var(--dsh-fg, #0f172a);
            border: 1px solid var(--dsh-line, #e2e8f0); border-radius: .625rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .18);
        }
        .dark .dsh-panel select::picker(select), .dark #myActivityRoot select::picker(select) { background: #1e293b; box-shadow: 0 8px 24px rgba(0, 0, 0, .45); }
        .dsh-panel select option, #myActivityRoot select option { padding: .45rem .625rem; border-radius: .5rem; font-size: .75rem; background: transparent; color: inherit; }
        .dsh-panel select option:hover, .dsh-panel select option:focus,
        #myActivityRoot select option:hover, #myActivityRoot select option:focus { background: var(--dsh-accent-soft, #e0f2fe); }
        .dsh-panel select option:checked, #myActivityRoot select option:checked { background: var(--dsh-accent-soft, #e0f2fe); color: var(--dsh-accent, #0284c7); font-weight: 600; }
        .dsh-panel select option::checkmark, #myActivityRoot select option::checkmark { display: none; }
    }
    .dsh-panel input[type="text"]:focus,
    .dsh-panel select:focus,
    #myActivityRoot input[type="text"]:focus { border-color: var(--dsh-accent) !important; outline: none; }
    .dsh-panel button.border, #myActivityRoot button.rounded.border { border-radius: .625rem; border-color: var(--dsh-line); font-weight: 600; }
    .dsh-panel button[id*="penAll"] { background: var(--dsh-accent) !important; color: #fff !important; border-radius: .625rem; }
    .dark .dsh-panel button[id*="penAll"] { color: #0f172a !important; }
    .dsh-panel button[id*="penAll"]:hover { filter: brightness(.93); }

    /* ── approval / history table ── */
    :is(#dashboardCardList, #whCardList, #approvalCardList) { border: 0; }
    /* the table runs edge to edge: the scroll box takes the padding back (and scrolls sideways on narrow screens) */
    :is(#dashboardCardList, #whCardList, #approvalCardList) > .overflow-x-auto,
    #myActivityRoot .overflow-x-auto:has(tr.ma-r) { margin: 0 -1rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) table { width: 100%; border-collapse: collapse; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) thead { border-bottom: 1px solid var(--dsh-line); text-transform: none; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) th { padding: .5rem .75rem; text-align: left; white-space: nowrap; font-size: .75rem; font-weight: 600; letter-spacing: 0; color: var(--dsh-muted); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) th:hover { color: var(--dsh-fg); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) :is(th, td):first-child { padding-left: 1.25rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) :is(th, td):last-child { padding-right: 1.25rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody > tr + tr { border-top: 1px solid var(--dsh-line); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) { cursor: pointer; transition: background-color .15s; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group):hover { background: var(--dsh-soft); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td { padding: .625rem .75rem; vertical-align: middle; white-space: nowrap; font-size: .8125rem; color: var(--dsh-muted); }
    /* columns: 1 doc id, 2 created at, 3 company, 4 dept, 5 purpose, 6 created by, 7 date, 8 status, 9 private note */
    /* dept and creator get the width of their longest value on one line; purpose has a fixed share and wraps, so the spare width spreads over the others */
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:is(:nth-child(5), :nth-child(7)) { white-space: nowrap; word-break: normal; overflow-wrap: normal; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) > td:nth-child(6) { width: 26%; min-width: 14rem; white-space: normal; overflow-wrap: anywhere; font-weight: 500; color: var(--dsh-fg); }

    /* the document number is a button in the theme color (!important: the scripts put dark pill classes on it) */
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > :is(a, span) {
        display: inline-block; padding: .3125rem .75rem; border-radius: .5rem;
        background: var(--dsh-accent) !important; color: #fff !important;
        font-size: .75rem; font-weight: 700; font-variant-numeric: tabular-nums;
        transition: transform .2s cubic-bezier(.34, 1.56, .64, 1), box-shadow .2s, filter .2s;
    }
    .dark :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > :is(a, span) { color: #0f172a !important; }
    /* hover: the button springs up with a soft shadow in its own color, and presses back down on click */
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > a:is(:hover, :focus-visible) {
        transform: translateY(-2px) scale(1.05);
        box-shadow: 0 6px 14px -4px color-mix(in srgb, var(--dsh-accent) 60%, transparent);
        filter: brightness(.95);
    }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > a:active { transform: translateY(0) scale(.97); box-shadow: none; }

    /* waiting time */
    :is(#dashboardCardList, #whCardList, #approvalCardList) .dsh-chip { display: inline-block; padding: .1875rem .625rem; border-radius: 9999px; background: var(--dsh-soft); font-size: .75rem; font-weight: 600; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) .dsh-chip.dsh-old { background: var(--dsh-warn-soft); color: var(--dsh-warn); }

    /* age group headings */
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr.dsh-group > td { padding-top: .875rem; padding-bottom: .375rem; font-size: .75rem; font-weight: 600; }

    /* ── the other tabs' cards (taxi, booking car, PO, tickets ...) ── */
    :is(#dashboardCardList, #whCardList) > :is(a, div:not(.overflow-x-auto)) { margin: 0 -1rem; padding: .875rem 1.25rem; align-items: center; }
    :is(#dashboardCardList, #whCardList) > a:hover { background: var(--dsh-soft); }
    :is(#dashboardCardList, #whCardList) > :is(a, div) > div:first-child.dsh-mono {
        width: 2.5rem; height: 2.5rem; margin: 0; border-radius: .75rem;
        background: var(--dsh-accent-soft); color: var(--dsh-accent);
        font-size: .6875rem; font-weight: 700;
    }

    /* extra document lists of Legal Leasing and Tenant Relation keep their columns, in the quieter style */
    .dsh-panel .tr-sec thead, .dsh-panel .tr-sec thead th { text-transform: none; letter-spacing: 0; }
    .dsh-panel .tr-sec tbody tr:hover { background: var(--dsh-soft); }

    /* ── My Activity ── */
    #myActivityRoot .ma-tile { border-width: 1px; border-radius: 1rem; }
    #myActivityRoot .ma-tile[aria-selected="false"] { background: transparent !important; } /* same pane colour as the table */
    #myActivityRoot .ma-tile:hover { transform: translateY(-2px); box-shadow: none; border-color: var(--dsh-accent); }
    #myActivityRoot .ma-tile[aria-selected="true"] { border-color: var(--dsh-accent); background: var(--dsh-accent-soft); }
    #myActivityRoot .ma-ic { border-radius: .75rem; }
    #myActivityRoot .ma-tile[aria-selected="true"] .ma-ic { background: var(--dsh-accent); }
    .dark #myActivityRoot .ma-tile[aria-selected="true"] .ma-ic { color: #0f172a; }

    #myActivityRoot table:has(tr.ma-r), #myActivityRoot table:has(tr.ma-r) tbody { display: block; width: 100%; }
    #myActivityRoot table:has(tr.ma-r) thead { display: none; }
    #myActivityRoot tbody > tr.ma-r + tr.ma-r { border-top: 1px solid var(--dsh-line); }
    #myActivityRoot tr.ma-r { display: grid; align-items: center; column-gap: .875rem; row-gap: .125rem; padding: .75rem 1.25rem; }
    #myActivityRoot tr.ma-r:hover { background: var(--dsh-soft); }
    #myActivityRoot tr.ma-r > td { display: block; min-width: 0; padding: 0; font-size: .75rem; color: var(--dsh-muted); }
    #myActivityRoot tr.ma-r > td.ma-xcol { display: none; }
    #myActivityRoot :is(tr.ma-r-doc, tr.ma-r-msg)::before {
        content: attr(data-mono);
        grid-area: mono;
        width: 2.5rem; height: 2.5rem; border-radius: .75rem;
        display: grid; place-items: center;
        background: var(--dsh-accent-soft); color: var(--dsh-accent);
        font-size: .6875rem; font-weight: 700;
    }
    #myActivityRoot a.dsh-id:not(.dsh-id-btn), #myActivityRoot span.dsh-id { background: none; }

    /* documents (combined view: title cell, company, dept, date, status) */
    #myActivityRoot[data-combined="1"] tr.ma-r-doc { grid-template-columns: 2.5rem minmax(0, 1fr) auto auto auto minmax(6rem, auto); grid-template-areas: "mono main co dept date status"; }
    #myActivityRoot[data-combined="1"] tr.ma-r-doc > td:nth-child(1) { grid-area: main; font-size: .875rem; }
    #myActivityRoot[data-combined="1"] tr.ma-r-doc > td:nth-child(2) { grid-area: co; }
    #myActivityRoot[data-combined="1"] tr.ma-r-doc > td:nth-child(3) { grid-area: dept; }
    #myActivityRoot[data-combined="1"] tr.ma-r-doc > td:nth-child(4) { grid-area: date; }
    #myActivityRoot[data-combined="1"] tr.ma-r-doc > td:nth-child(5) { grid-area: status; justify-self: end; }

    /* messages: the text is the title */
    #myActivityRoot tr.ma-r-msg { grid-template-columns: 2.5rem max-content max-content minmax(0, 1fr) auto; grid-template-areas: "mono text text text date" "mono id co dept date"; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(1) { grid-area: id; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(1) .ma-fsize { display: none; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(3) { grid-area: co; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(4) { grid-area: dept; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(5) { grid-area: date; }
    #myActivityRoot tr.ma-r-msg > td:nth-child(6) { grid-area: text; font-size: .875rem; color: var(--dsh-fg); }

    /* files */
    #myActivityRoot tr.ma-r-file { grid-template-columns: minmax(0, 1fr) auto auto auto auto; grid-template-areas: "file id co dept date"; }
    #myActivityRoot tr.ma-r-file > td:nth-child(1) { grid-area: file; }
    #myActivityRoot tr.ma-r-file > td:nth-child(2) { grid-area: id; }
    #myActivityRoot tr.ma-r-file > td:nth-child(4) { grid-area: co; }
    #myActivityRoot tr.ma-r-file > td:nth-child(5) { grid-area: dept; }
    #myActivityRoot tr.ma-r-file > td:nth-child(6) { grid-area: date; }

    @media (max-width: 48rem) {
        #myActivityRoot[data-combined="1"] tr.ma-r-doc { grid-template-columns: 2.5rem max-content max-content minmax(0, 1fr) auto; grid-template-areas: "mono main main main main" "mono co dept date status"; }
        #myActivityRoot tr.ma-r-msg { grid-template-columns: 2.5rem max-content max-content minmax(0, 1fr); grid-template-areas: "mono text text text" "mono id co dept" "mono date date date"; }
        #myActivityRoot tr.ma-r-file { grid-template-columns: max-content max-content minmax(0, 1fr); grid-template-areas: "file file file" "id co dept" "date date date"; }
    }

    /* ── long text stays inside its container ── */
    .dsh-tab { white-space: nowrap; }
    .dsh-tabbar { overflow-x: auto; scrollbar-width: none; }
    .dsh-tabbar::-webkit-scrollbar { display: none; }
    #myActivityRoot .ma-tile { min-width: 0; overflow: hidden; }
    #myActivityRoot .ma-tile :is(span, div, p) { min-width: 0; overflow-wrap: anywhere; }
    #myActivityRoot tr.ma-r > td { overflow-wrap: anywhere; }
    #myActivityRoot tr.ma-r > td:not(:nth-child(1)) { text-overflow: ellipsis; }
    :is(#dashboardCardList, #whCardList) > :is(a, div) > div:not(:first-child) { min-width: 0; overflow-wrap: anywhere; }
    .dsh-panel .tr-sec td { overflow-wrap: anywhere; }

    @media (prefers-reduced-motion: reduce) {
        .dsh-kpi, .dsh-mark, #myActivityRoot .ma-tile { transition: none !important; }
        .dsh-kpi:hover, #myActivityRoot .ma-tile:hover { transform: none !important; }
        :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > a { transition: none !important; transform: none !important; }
    }
</style>
<script>
    window.DOCTYPE_NAMES = @json(collect($doctypes ?? [])->pluck('doctype_descr', 'doctype')->all());
</script>
<script defer src="{{ asset('assets/js/multidashboard/dsh-skin.js') }}?v={{ file_exists(public_path('assets/js/multidashboard/dsh-skin.js')) ? filemtime(public_path('assets/js/multidashboard/dsh-skin.js')) : time() }}"></script>
