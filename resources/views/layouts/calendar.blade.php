<style>
    /* ======================================================
   GLOBAL CALENDAR — NOTION STYLE (CLEAN / AIRY)
   ====================================================== */
:root {
    --row-height: 56px;
}

.fc {
    font-family: ui-sans-serif, system-ui, -apple-system;
    font-size: 0.8125rem;
    color: #374151;
}

/* ================= HEADER ================= */

.fc-header-toolbar {
    margin-bottom: 14px;
    padding: 0 4px;
}

.fc-toolbar-title {
    color: #111827; /* light mode */
    font-size: 1rem;
    font-weight: 600;
}

/* buttons */
.fc-button-group {
    background: #f3f4f6;
    padding: 3px;
    border-radius: 10px;
}

/* default button */
.fc-button {
    background: transparent !important;
    border: none !important;
    color: #6b7280 !important;
    box-shadow: none !important;
}

/* hover */
.fc-button:hover {
    background: rgba(0,0,0,0.05) !important;
}
/* ================= GRID ================= */

.fc-scrollgrid {
    border: none !important;
}

.fc-theme-standard td,
.fc-theme-standard th {
    border-color: #f1f5f9 !important;
}

/* vertical lines softer */
.fc-timegrid-col,
.fc-resource-timeline-divider {
    border-color: #f8fafc !important;
}

/* ================= TIME HEADER ================= */

.fc-timeline-slot-cushion {
    font-size: 0.6875rem;
    color: #9ca3af;
    font-weight: 500;
}

/* ================= RESOURCE COLUMN (ROOMS) ================= */

.fc-datagrid-cell {
    height: var(--row-height) !important;
    padding: 0 12px !important;
}

/* RIGHT (TIMELINE ROW) */
.fc-timeline-lane {
    height: var(--row-height) !important;
}
.fc-datagrid-cell-cushion {
    font-size: 0.75rem;
    color: #374151;
}

/* room column background */

/* ================= ROW SPACING (IMPORTANT) ================= */

/* tambah tinggi row biar lega */

/* bikin "gap illusion" antar row */
/* .fc-timeline-lane-frame {
    padding: 6px 0;
} */

/* garis jadi lebih soft */
.fc-timeline-lane {
    border-bottom: 2px solid #f3f4f6 !important;
}

/* ================= EVENTS ================= */

.fc-event {
    border-radius: 8px !important;
    border: none !important;
    padding: 2px 8px;
    font-size: 0.6875rem;
    font-weight: 500;

    /* kasih napas dikit */
    margin-top: 4px;
}

/* hover subtle */
.fc-event:hover {
    filter: brightness(0.96);
}

/* ================= CUSTOM EVENT UI ================= */

.fc-custom-event {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.fc-event-title {
    font-size: 0.6875rem;
    font-weight: 600;
    line-height: 1.2;
    color: inherit;
}

.fc-event-meta {
    font-size: 0.625rem;
    opacity: 0.75;
    font-weight: 500;
}

/* optional: spacing */
.fc-event {
    padding: 6px 8px !important;
}

/* ================= NOW LINE ================= */

.fc-timeline-now-indicator-line {
    border-color: #ef4444 !important;
    opacity: 0.6;
}

.fc-timeline-now-indicator-arrow {
    border-top-color: #ef4444 !important;
}

/* ================= SCROLL BEHAVIOR ================= */

/* biar halaman yang scroll, bukan grid */
.fc-scroller {
    overflow: visible !important;
}

#calendar {
    -webkit-overflow-scrolling: touch;
}

/* ================= RESPONSIVE ================= */

@media (max-width: 768px) {

    .fc-timeline-lane {
        height: 48px !important;
    }

    .fc-toolbar-title {
        font-size: 0.875rem;
    }

    .fc-button {
        padding: 3px 8px;
    }
}
@media (max-width: 768px) {

    .fc-header-toolbar {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }

    .fc-toolbar-title {
        font-size: 0.875rem;
    }

    .fc-button {
        font-size: 0.6875rem;
        padding: 3px 6px;
    }

    /* biar scroll horizontal kalau perlu */
    #calendar {
        overflow-x: auto;
    }

}
/* ================= CENTER EVENT VERTICALLY ================= */

/* bikin lane jadi flex */
/* pastikan event nggak full height */
.fc-event {
    margin-top: 0 !important;
}

/* spacing antar tombol kanan */
.fc-toolbar-chunk:last-child .fc-button-group {
    display: flex;
    gap: 6px; /* ubah jadi 8px kalau mau lebih lega */
}

/* hilangkan border merge default */
.dark .fc-button-group {
    background: rgba(255,255,255,0.08);
}

.dark .fc-button {
    color: #94a3b8 !important;
}

.dark .fc-button:hover {
    background: rgba(255,255,255,0.08) !important;
}


/* ======================================================
   DARK MODE — FIXED (WORKING VERSION)
   ====================================================== */

/* base */
.dark .fc {
    color: #e5e7eb;
}

/* background */
.dark .fc-theme-standard {
    background: transparent;
}

/* grid */
.dark .fc-scrollgrid,
.dark .fc-theme-standard td,
.dark .fc-theme-standard th {
    background: transparent !important;
    border-color: rgba(255,255,255,0.06) !important; /* jangan full transparent */
}

/* vertical line */
.dark .fc-timegrid-col,
.dark .fc-resource-timeline-divider {
    border-color: rgba(255,255,255,0.06) !important;
}

/* header */
.dark .fc-toolbar-title {
    color: #f1f5f9;
}

/* ================= BUTTON ================= */

.dark .fc-button {
    background: transparent !important;
    border: 1px solid rgba(255,255,255,0.12) !important;
    color: var(--color-sky-200, #cbd5f5) !important; /* FIX: tadi kamu pakai opacity hex invalid */
}

.dark .fc-button:hover {
    background: rgba(255,255,255,0.08) !important;
}

.dark .fc-button-active {
    background: var(--color-sky-600) !important;
    border-color: var(--color-sky-600) !important;
    color: #fff !important;
}

/* ================= TIME ================= */

.dark .fc-timeline-slot-cushion {
    color: #64748b;
}

/* ================= ROOM ================= */

.dark .fc-datagrid {
    background: transparent;
}

.dark .fc-datagrid-cell-frame {
    background: rgba(255,255,255,0.02);
    border-right: 1px solid rgba(255,255,255,0.05);
}

.dark .fc-datagrid-cell-cushion {
    color: var(--color-sky-200, #cbd5f5);
}

/* ================= ROW ================= */

.dark .fc-timeline-lane {
    background: transparent;
    border-bottom: 1px solid rgba(255,255,255,0.05) !important;
}

.dark .fc-timeline-lane:hover {
    background: rgba(255,255,255,0.03);
}

/* ================= EVENT ================= */

.dark .fc-event {
    box-shadow: none !important;
}

/* ================= NOW LINE ================= */

.dark .fc-timeline-now-indicator-line {
    border-color: #f43f5e !important;
}

.dark .fc-timeline-now-indicator-arrow {
    border-top-color: #f43f5e !important;
}
.dark .fc-event {
    filter: brightness(1.1) saturate(0.9);
}

.fc .fc-button.fc-button-active {
    background: #ffffff !important;
    color: #111827 !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
}

/* dark mode */
.dark .fc .fc-button.fc-button-active {
    background: var(--color-sky-600) !important;
    color: #ffffff !important;
}

/* WEEK VIEW CLEAN */
.fc-timeGridWeek-view .fc-event {
    border-radius: 8px !important;
    padding: 2px 4px !important;
    font-size: 0.6875rem !important;
    box-shadow: none !important;
}

/* REMOVE INNER PADDING */
.fc-timeGridWeek-view .fc-event-main {
    padding: 0 !important;
}

/* LESS HEIGHT */
.fc-timeGridWeek-view .fc-timegrid-event {
    min-height: 18px !important;
}
.fc-event {
    opacity: 1 !important;
}

/* ================= MONTH VIEW SPACING FIX ================= */

/* make each day taller */
.fc-daygrid-day-frame {
    min-height: 120px; /* 🔥 main control (try 130–150 if you want more) */
    padding: 10px 10px 8px;
}

/* spacing between rows */
.fc-daygrid-body tr {
    height: 120px;
}

/* date number spacing */
.fc-daygrid-day-number {
    font-size: 0.75rem;
    color: #6b7280;
    margin-bottom: 6px;
}

/* event spacing */
.fc-daygrid-event {
    margin-top: 6px !important;
}

/* make cells feel like cards */
.fc-daygrid-day {
    border-radius: 12px;
    transition: all 0.15s ease;
}

/* subtle hover (Notion feel) */
.fc-daygrid-day:hover {
    background: #fafafa;
}

/* ======================================================
   MOBILE / PWA SKIN (all FullCalendar screens)
   Flat + minimalist: big tap targets, title on top, segmented
   view switch, circular day numbers, card-like list rows.
   Uses !important only where page-level #calendar rules
   (event_calendar, meeting, bookingcar...) would win.
   ====================================================== */
@media (max-width: 768px) {

    /* ---------- toolbar: title row, then nav + view switch ---------- */
    .fc .fc-header-toolbar {
        display: flex !important;
        flex-flow: row wrap !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px 8px !important;
        margin-bottom: 12px !important;
        padding: 0 !important;
    }

    .fc .fc-header-toolbar .fc-toolbar-chunk { display: flex; align-items: center; }

    /* the title chunk is the middle one: put it first, full width, centered */
    .fc .fc-header-toolbar .fc-toolbar-chunk:nth-child(2) {
        order: -1;
        flex: 0 0 100%;
        justify-content: center;
    }

    .fc .fc-toolbar-title {
        font-size: 1.0625rem !important;
        font-weight: 700 !important;
        letter-spacing: -0.01em;
        text-align: center;
    }

    /* every toolbar button: finger-sized, flat, rounded */
    .fc .fc-header-toolbar .fc-button {
        min-height: 38px;
        min-width: 38px;
        padding: 0 12px !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        border-radius: 999px !important;
        text-transform: none;
        box-shadow: none !important;
        -webkit-tap-highlight-color: transparent;
        transition: background-color .15s, color .15s, transform .1s;
    }
    .fc .fc-header-toolbar .fc-button:active { transform: scale(.95); }

    /* nav group (prev/next) + today: separate round buttons */
    .fc .fc-toolbar-chunk:first-child { gap: 6px; }
    .fc .fc-toolbar-chunk:first-child .fc-button-group {
        display: flex !important;
        gap: 6px;
        padding: 0 !important;
        background: transparent !important;
    }
    .fc .fc-toolbar-chunk:first-child .fc-button {
        border: 1px solid #e5e7eb !important;
        background: #fff !important;
        color: #374151 !important;
    }
    .fc .fc-toolbar-chunk:first-child .fc-button:disabled { opacity: .4; }

    /* view switch (right chunk) = segmented control */
    .fc .fc-toolbar-chunk:last-child { flex: 1 1 auto; justify-content: flex-end; }
    .fc .fc-toolbar-chunk:last-child .fc-button-group {
        display: inline-flex !important;
        gap: 2px !important;
        padding: 3px !important;
        border-radius: 999px !important;
        background: #f3f4f6 !important;
        max-width: 100%;
    }
    .fc .fc-toolbar-chunk:last-child .fc-button {
        min-height: 32px;
        padding: 0 11px !important;
        border: 0 !important;
        background: transparent !important;
        color: #6b7280 !important;
    }
    .fc .fc-toolbar-chunk:last-child .fc-button.fc-button-active {
        background: var(--color-sky-600, #0284c7) !important;
        color: #fff !important;
        box-shadow: none !important;
    }
    /* a lone button chunk (e.g. only "Today" on the right) keeps the pill look */
    .fc .fc-toolbar-chunk:last-child > .fc-button:only-child {
        border: 1px solid #e5e7eb !important;
        background: #fff !important;
        color: #374151 !important;
    }

    /* ---------- grid: airy, no heavy borders ---------- */
    .fc .fc-scrollgrid { border: 0 !important; }
    .fc .fc-col-header-cell {
        border: 0 !important;
        padding: 6px 0 !important;
    }
    .fc .fc-col-header-cell-cushion {
        font-size: 0.6875rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #9ca3af;
        padding: 4px 2px !important;
    }

    /* month: round day numbers, today = filled accent circle */
    .fc .fc-daygrid-day-frame { min-height: 64px !important; padding: 2px !important; }
    .fc .fc-daygrid-body tr { height: auto !important; }
    .fc .fc-daygrid-day { border-radius: 0 !important; }
    .fc .fc-daygrid-day-top { justify-content: center; flex-direction: row; }
    .fc .fc-daygrid-day-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        margin: 2px 0 !important;
        padding: 0 !important;
        border-radius: 999px;
        font-size: 0.75rem !important;
        font-weight: 600;
        color: #374151 !important;
    }
    .fc .fc-day-today { background: transparent !important; }
    .fc .fc-day-today .fc-daygrid-day-number {
        background: var(--color-sky-600, #0284c7);
        color: #fff !important;
    }
    .fc .fc-day-other .fc-daygrid-day-number { color: #cbd5e1 !important; }
    .fc .fc-daygrid-event { margin: 1px 2px 0 !important; padding: 0 4px !important; border-radius: 6px !important; font-size: 0.5625rem !important; }
    .fc .fc-daygrid-more-link { font-size: 0.625rem; font-weight: 700; color: var(--color-sky-600, #0284c7); }

    /* ---------- iOS-style month grid ----------
       weekday letters, horizontal week lines only, number at top,
       pastel pills with dark text, centered "+N", today = red circle */
    .fc .fc-dayGridMonth-view .fc-col-header-cell-cushion {
        display: inline-block; width: 1ch; overflow: hidden; white-space: nowrap;
        text-transform: none; font-size: 0.6875rem; font-weight: 500; color: #8e8e93;
    }
    .fc .fc-dayGridMonth-view .fc-scrollgrid td,
    .fc .fc-dayGridMonth-view .fc-scrollgrid th { border-left: 0 !important; border-right: 0 !important; }
    .fc .fc-dayGridMonth-view .fc-daygrid-day { border-top: 1px solid #e5e5ea !important; border-bottom: 0 !important; }
    .fc .fc-dayGridMonth-view .fc-daygrid-day-frame { min-height: 84px !important; padding: 2px 1px !important; }
    .fc .fc-dayGridMonth-view .fc-daygrid-day-number {
        width: 28px; height: 28px; font-size: 0.9375rem !important; font-weight: 600; color: #000 !important;
    }
    .fc .fc-dayGridMonth-view .fc-day-sat .fc-daygrid-day-number,
    .fc .fc-dayGridMonth-view .fc-day-sun .fc-daygrid-day-number { color: #8e8e93 !important; font-weight: 500; }
    .fc .fc-dayGridMonth-view .fc-day-today .fc-daygrid-day-number { background: #ff3b30; color: #fff !important; }
    .fc .fc-dayGridMonth-view .fc-day-other { visibility: visible; }
    .fc .fc-dayGridMonth-view .fc-day-other .fc-daygrid-day-number { color: #c7c7cc !important; }

    /* pastel pill: tint the event's own colour with a translucent white veil */
    .fc .fc-dayGridMonth-view .fc-daygrid-event {
        position: relative; margin: 2px 1px 0 !important; padding: 1px 3px !important;
        border: 0 !important; border-radius: 4px !important;
        font-size: 0.625rem !important; font-weight: 500; line-height: 1.25;
        color: #1c1c1e !important; overflow: hidden;
    }
    .fc .fc-dayGridMonth-view .fc-daygrid-event::before {
        content: ''; position: absolute; inset: 0; background: rgba(255,255,255,.72); pointer-events: none;
    }
    .fc .fc-dayGridMonth-view .fc-daygrid-event * { position: relative; color: inherit !important; }
    .fc .fc-dayGridMonth-view .fc-daygrid-event .fc-event-time { display: none; }
    .fc .fc-dayGridMonth-view .fc-daygrid-event .fc-event-title { font-weight: 500; }
    .fc .fc-dayGridMonth-view .fc-daygrid-event-dot { display: none; }
    .fc .fc-dayGridMonth-view .fc-daygrid-more-link {
        display: block; text-align: center; margin-top: 1px; font-size: 0.625rem; font-weight: 500; color: #8e8e93;
    }
    .dark .fc .fc-dayGridMonth-view .fc-daygrid-day { border-top-color: rgba(255,255,255,.12) !important; }
    .dark .fc .fc-dayGridMonth-view .fc-daygrid-day-number { color: #fff !important; }
    .dark .fc .fc-dayGridMonth-view .fc-daygrid-event { color: #f2f2f7 !important; }
    .dark .fc .fc-dayGridMonth-view .fc-daygrid-event::before { background: rgba(0,0,0,.6); }

    /* time grid scrolls inside its own box on phones (the global overflow:visible
       can leave the Day grid collapsed to a thin line in an iframe/PWA) */
    .fc .fc-timegrid .fc-scroller { overflow-y: auto !important; overflow-x: hidden !important; }
    .fc .fc-timegrid-body, .fc .fc-timegrid-slots table { min-width: 100% !important; }

    /* time grid: roomy slots, small left axis, soft lines */
    .fc .fc-timegrid-slot { height: 3rem !important; }
    .fc .fc-timegrid-slot-label-cushion { font-size: 0.625rem; color: #9ca3af; }
    .fc .fc-timegrid-axis { width: 44px !important; }
    .fc .fc-timegrid-slot-minor { border-top-style: dashed !important; }
    .fc .fc-timegrid-now-indicator-line { border-color: #ef4444 !important; border-width: 1.5px 0 0 !important; }
    .fc .fc-timegrid-now-indicator-arrow { border-color: #ef4444 !important; border-top-color: transparent !important; border-bottom-color: transparent !important; }
    .fc .fc-timegrid-event, .fc .fc-event { border-radius: 10px !important; }
    .fc .fc-timegrid-event { box-shadow: none !important; }
    .fc .fc-timegrid-event .fc-event-main { padding: 4px 6px !important; }

    /* list view: each row reads like a flat card */
    .fc .fc-list { border: 0 !important; }
    .fc .fc-list-table { border-collapse: separate; border-spacing: 0 6px; }
    .fc .fc-list-day th { border: 0 !important; padding: 0 !important; background: transparent !important; }
    .fc .fc-list-day-cushion {
        display: flex !important;
        justify-content: space-between;
        padding: 10px 4px 2px !important;
        background: transparent !important;
        font-size: 0.6875rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #6b7280;
    }
    .fc .fc-list-day-text, .fc .fc-list-day-side-text { color: inherit; text-decoration: none; }
    .fc .fc-list-event { cursor: pointer; }
    .fc .fc-list-event td {
        border: 0 !important;
        padding: 12px 10px !important;
        background: #f9fafb;
        font-size: 0.8125rem;
    }
    .fc .fc-list-event td:first-child { border-radius: 12px 0 0 12px; }
    .fc .fc-list-event td:last-child { border-radius: 0 12px 12px 0; }
    .fc .fc-list-event:hover td, .fc .fc-list-event:active td { background: #f1f5f9; }
    .fc .fc-list-event-time { font-size: 0.6875rem; font-weight: 600; color: #6b7280; white-space: nowrap; }
    .fc .fc-list-event-title { font-weight: 600; color: #111827; }
    .fc .fc-list-empty { background: transparent; color: #9ca3af; padding: 40px 0; }

    /* the surrounding card hugs the screen edge-to-edge with little padding */
    .fc-skin, .fc-modern { border-radius: 14px; }

    /* PWA: keep the last row clear of the home indicator */
    #calendar { padding-bottom: env(safe-area-inset-bottom, 0); }

    /* ---------- dark ---------- */
    .dark .fc .fc-toolbar-chunk:first-child .fc-button {
        background: transparent !important;
        border-color: rgba(255,255,255,.14) !important;
        color: #e5e7eb !important;
    }
    .dark .fc .fc-toolbar-chunk:last-child .fc-button-group { background: rgba(255,255,255,.08) !important; }
    .dark .fc .fc-toolbar-chunk:last-child .fc-button { color: #94a3b8 !important; border: 0 !important; }
    .dark .fc .fc-toolbar-chunk:last-child .fc-button.fc-button-active { background: var(--color-sky-600, #0284c7) !important; color: #fff !important; }
    .dark .fc .fc-toolbar-chunk:last-child > .fc-button:only-child { background: transparent !important; border: 1px solid rgba(255,255,255,.14) !important; color: #e5e7eb !important; }
    .dark .fc .fc-col-header-cell-cushion, .dark .fc .fc-timegrid-slot-label-cushion { color: #64748b; }
    .dark .fc .fc-daygrid-day-number { color: #e5e7eb !important; }
    .dark .fc .fc-day-other .fc-daygrid-day-number { color: #475569 !important; }
    .dark .fc .fc-day-today .fc-daygrid-day-number { color: #fff !important; }
    .dark .fc .fc-list-day-cushion { color: #94a3b8; }
    .dark .fc .fc-list-event td { background: rgba(255,255,255,.05); }
    .dark .fc .fc-list-event:hover td, .dark .fc .fc-list-event:active td { background: rgba(255,255,255,.09); }
    .dark .fc .fc-list-event-title { color: #f1f5f9; }
    .dark .fc .fc-list-event-time { color: #94a3b8; }
}

#approvalFlow > div {
    animation: fadeSlide 0.3s ease;
}

@keyframes fadeSlide {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}


</style>


