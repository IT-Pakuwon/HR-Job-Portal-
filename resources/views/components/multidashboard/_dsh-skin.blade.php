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
    .dsh-kpi > .dsh-kpi-l { grid-column: 2; grid-row: 2; line-height: 1.3; }
    .dsh-kpis .dsh-kpi.dsh-kpi-on { background: var(--dsh-accent-soft); box-shadow: none; }
    .dsh-kpi.dsh-kpi-on > .dsh-ico { background: var(--dsh-accent); color: #fff; }
    .dark .dsh-kpi.dsh-kpi-on > .dsh-ico { color: #0f172a; }

    /* ── tab panel ── */
    .dsh-panel { border-radius: 1rem !important; box-shadow: none !important; }

    .dsh-tabbar { position: relative; }
    .dsh-tab { padding: .8125rem .625rem .6875rem; }
    .dsh-tab-on, .dsh-tab-on:hover { color: var(--dsh-fg); border-bottom-color: transparent; }
    .dsh-mark {
        position: absolute; top: 0; left: 0; width: 0; height: 2px; border-radius: 2px;
        background: var(--dsh-accent); pointer-events: none;
        transition: transform .25s, width .25s;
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
    .dsh-panel input[type="text"]:focus,
    .dsh-panel select:focus,
    #myActivityRoot input[type="text"]:focus { border-color: var(--dsh-accent) !important; outline: none; }
    .dsh-panel button.border, #myActivityRoot button.rounded.border { border-radius: .625rem; border-color: var(--dsh-line); font-weight: 600; }
    .dsh-panel button[id*="penAll"] { background: var(--dsh-accent) !important; color: #fff !important; border-radius: .625rem; }
    .dark .dsh-panel button[id*="penAll"] { color: #0f172a !important; }
    .dsh-panel button[id*="penAll"]:hover { filter: brightness(.93); }

    /* ── approval / history rows (one grid per table row) ── */
    :is(#dashboardCardList, #whCardList, #approvalCardList) { border: 0; }
    /* rows run edge to edge: the scroll box takes the padding back (a margin on the rows themselves would be clipped) */
    :is(#dashboardCardList, #whCardList, #approvalCardList) > .overflow-x-auto,
    #myActivityRoot .overflow-x-auto:has(tr.ma-r) { margin: 0 -1rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) :is(table, thead, tbody) { display: block; width: 100%; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody > tr + tr { border-top: 1px solid var(--dsh-line); }

    /* the column headers become a "sort by" line */
    :is(#dashboardCardList, #whCardList, #approvalCardList) thead { border: 0; text-transform: none; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) thead tr { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem; padding: 0 1.25rem .5rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) thead tr::before { content: "Sort by"; margin-right: .25rem; font-size: .6875rem; color: var(--dsh-muted); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) th { padding: .1875rem .5rem; border-radius: 9999px; font-size: .6875rem; letter-spacing: 0; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) th:hover { background: var(--dsh-soft); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) th:empty { display: none; }

    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) {
        display: grid;
        grid-template-columns: 2.5rem max-content max-content max-content minmax(0, 1fr) auto minmax(5rem, auto) auto;
        grid-template-areas:
            "mono title title title title status date note"
            "mono id    co    dept  by    status date note";
        align-items: center;
        column-gap: .875rem;
        padding: .75rem 1.25rem;
        cursor: pointer;
        transition: background-color .15s;
    }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group):hover { background: var(--dsh-soft); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group)::before {
        content: attr(data-mono);
        grid-area: mono;
        width: 2.5rem; height: 2.5rem; border-radius: .75rem;
        display: grid; place-items: center;
        background: var(--dsh-accent-soft); color: var(--dsh-accent);
        font-size: .6875rem; font-weight: 700;
    }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) > td { display: block; min-width: 0; padding: 0; white-space: nowrap; font-size: .75rem; color: var(--dsh-muted); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(1) { grid-area: id; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(2) { grid-area: co; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(3) { grid-area: dept; overflow: hidden; text-overflow: ellipsis; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(2)::before,
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(3)::before { content: "·"; margin-right: .875rem; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(5) { grid-area: title; white-space: normal; overflow-wrap: anywhere; font-size: .875rem; font-weight: 600; color: var(--dsh-fg); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(6) { grid-area: status; justify-self: end; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(4) { grid-area: date; justify-self: end; padding: .1875rem .625rem; border-radius: 9999px; background: var(--dsh-soft); font-weight: 600; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(4).dsh-old { background: var(--dsh-warn-soft); color: var(--dsh-warn); }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) > td:nth-child(7) { grid-area: by; overflow: hidden; text-overflow: ellipsis; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(7):not(:empty)::before { content: "· Created by"; margin-right: .25rem; white-space: pre; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(8) { grid-area: note; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) .dsh-wait { align-items: flex-end; }

    /* the document number is a plain link, not a dark pill */
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > :is(a, span) {
        display: inline; padding: 0; background: none !important;
        color: var(--dsh-accent) !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .75rem; font-weight: 600;
    }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tbody td:nth-child(1) > a:hover { text-decoration: underline; }

    :is(#dashboardCardList, #whCardList, #approvalCardList) tr.dsh-group { display: block; }
    :is(#dashboardCardList, #whCardList, #approvalCardList) tr.dsh-group td { display: block; padding: .875rem 1.25rem .375rem; font-size: .75rem; font-weight: 600; color: var(--dsh-muted); }

    @media (max-width: 48rem) {
        :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group) {
            grid-template-columns: 2.5rem max-content max-content minmax(0, 1fr) auto;
            grid-template-areas:
                "mono title  title  title  note"
                "mono id     co     dept   dept"
                "mono by     by     by     by"
                "mono status status status date";
            row-gap: .25rem;
        }
        :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(6) { justify-self: start; }
        :is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr > td:nth-child(7):not(:empty)::before { content: "Created by"; }
        :is(#dashboardCardList, #whCardList, #approvalCardList) .dsh-wait { align-items: flex-start; }
    }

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
    #myActivityRoot a.dsh-id, #myActivityRoot span.dsh-id { background: none; }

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

    @media (prefers-reduced-motion: reduce) {
        .dsh-kpi, .dsh-mark, #myActivityRoot .ma-tile { transition: none !important; }
        .dsh-kpi:hover, #myActivityRoot .ma-tile:hover { transform: none !important; }
    }
</style>
<script defer src="{{ asset('assets/js/multidashboard/dsh-skin.js') }}?v={{ file_exists(public_path('assets/js/multidashboard/dsh-skin.js')) ? filemtime(public_path('assets/js/multidashboard/dsh-skin.js')) : time() }}"></script>
