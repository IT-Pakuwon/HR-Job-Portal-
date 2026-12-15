{{-- Shared look and behaviour of the meeting calendars (#calendar + <x-meeting-bar />). --}}
<style>
        /* ---------- custom toolbar (desktop) ---------- */
        .mt-bar { flex-shrink: 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; padding-bottom: 14px; }
        .mt-date { display: flex; align-items: center; gap: 14px; }
        .mt-date-num { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 58px; height: 58px; border-radius: 16px; background: var(--color-sky-600); color: #fff; line-height: 1; }
        .mt-date-num b { font-size: 1.5rem; font-weight: 800; }
        .mt-date-num span { margin-top: 3px; font-size: 0.625rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .mt-date-title { font-size: 1.25rem; font-weight: 800; letter-spacing: -.02em; color: #111827; }
        .mt-date-sub { font-size: 0.75rem; color: #6b7280; }

        .mt-nav, .mt-seg { display: inline-flex; align-items: center; gap: 2px; padding: 3px; border-radius: 999px; background: #f3f4f6; }
        .mt-nav button, .mt-seg button { height: 30px; min-width: 30px; padding: 0 14px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; color: #6b7280; transition: background-color .15s, color .15s; }
        .mt-nav button { padding: 0 10px; }
        .mt-nav button:hover, .mt-seg button:hover { color: #111827; }
        .mt-seg button.is-on { background: #111827; color: #fff; }

        .mt-week { display: flex; gap: 6px; }
        .mt-day { display: flex; flex-direction: column; align-items: center; width: 52px; padding: 6px 0 5px; border: 1px solid #eef0f3; border-radius: 14px; transition: border-color .15s, transform .15s; }
        .mt-day:hover { border-color: var(--color-sky-400); transform: translateY(-2px); }
        .mt-day small { font-size: 0.625rem; font-weight: 600; text-transform: uppercase; color: #9ca3af; }
        .mt-day b { font-size: 0.9375rem; font-weight: 700; color: #1f2937; }
        .mt-day i { height: 5px; margin-top: 3px; display: flex; gap: 3px; }
        .mt-day i u { width: 5px; height: 5px; border-radius: 999px; background: var(--color-sky-500); }
        .mt-day.is-today b { color: var(--color-sky-600); }
        .mt-day.is-on { background: var(--color-sky-600); border-color: var(--color-sky-600); }
        .mt-day.is-on small, .mt-day.is-on b { color: #fff; }
        .mt-day.is-on i u { background: #fff; }

        .mt-filters { flex-basis: 100%; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
        .mt-locs { display: flex; flex-wrap: wrap; gap: 6px; }
        .mt-loc { padding: 5px 14px; border: 1px solid #e5e7eb; border-radius: 999px; font-size: 0.75rem; font-weight: 600; color: #4b5563; transition: all .15s; }
        .mt-loc:hover { border-color: var(--color-sky-400); color: var(--color-sky-700); }
        .mt-loc.is-on { background: color-mix(in srgb, var(--color-sky-600) 10%, #fff); border-color: var(--color-sky-600); color: var(--color-sky-700); }
        .mt-stats { display: flex; gap: 14px; font-size: 0.75rem; color: #6b7280; }
        .mt-stats b { color: #111827; font-weight: 700; }
        .mt-stats .ok b { color: #059669; }

        @media (max-width: 767px) { .mt-bar { display: none; } }

        /* ---------- event cards: tinted, with a room-colour edge ---------- */
        #calendar .fc-event.mt-ev {
            overflow: hidden;
            background: color-mix(in srgb, var(--mc) 11%, #fff) !important;
            border: 0 !important;
            border-left: 4px solid var(--mc) !important;
            border-radius: 10px !important;
            box-shadow: none !important;
            padding: 6px 8px !important;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        #calendar .fc-event.mt-ev:hover { transform: translateY(-2px); box-shadow: 0 10px 20px -10px color-mix(in srgb, var(--mc) 80%, transparent) !important; filter: none; }
        #calendar .fc-event.mt-ev .fc-event-main { overflow: hidden; padding: 0 !important; color: color-mix(in srgb, var(--mc) 40%, #0f172a) !important; }
        #calendar .fc-event.mt-ev.mt-past { opacity: .45 !important; }
        #calendar .fc-event.mt-ev.mt-past:hover { opacity: 1 !important; }
        /* happening now: filled with the room colour, progress bar along the bottom */
        #calendar .fc-event.mt-ev.mt-live { background: var(--mc) !important; }
        #calendar .fc-event.mt-ev.mt-live .fc-event-main { color: #fff !important; }
        #calendar .fc-event.mt-ev.mt-live::after { content: ''; position: absolute; left: 0; bottom: 0; height: 3px; width: var(--p, 0%); background: rgba(255, 255, 255, .85); }
        #calendar .fc-event.mt-ev.fc-event-mirror { border: 1px dashed var(--mc) !important; }
        /* system blocks (renovation etc.) stay quiet: hatched, not filled */
        #calendar .fc-event.mt-ev.mt-block {
            background: repeating-linear-gradient(-45deg, color-mix(in srgb, var(--mc) 9%, #fff) 0 8px, #fff 8px 16px) !important;
            opacity: 1 !important;
        }
        #calendar .fc-event.mt-ev.mt-block .fc-event-main { color: color-mix(in srgb, var(--mc) 45%, #334155) !important; }
        #calendar .fc-event.mt-ev.mt-block::after, .mt-block .mt-av, .mt-block .mt-now { display: none !important; }

        .mt-card { display: flex; flex: 1; width: 100%; align-items: center; gap: 8px; min-width: 0; line-height: 1.35; container-type: inline-size; }
        .mt-av { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 999px; background: var(--mc); color: #fff; font-size: 0.625rem; font-weight: 700; }
        .mt-live .mt-av { background: rgba(255, 255, 255, .25); }
        .mt-body { flex: 1; min-width: 0; }
        .mt-head { display: flex; align-items: center; gap: 6px; }
        .mt-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.75rem; font-weight: 700; }
        .mt-sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.6875rem; font-weight: 500; opacity: .75; }
        .mt-chip { flex-shrink: 0; padding: 0 7px; border-radius: 999px; background: #fff; color: #334155; font-size: 0.625rem; font-weight: 700; }
        .mt-now { display: none; flex-shrink: 0; width: 7px; height: 7px; border-radius: 999px; background: #fff; animation: mtPulse 1.6s infinite; }
        .mt-live .mt-now { display: block; }
        @keyframes mtPulse { 0% { box-shadow: 0 0 0 0 rgba(255, 255, 255, .7); } 100% { box-shadow: 0 0 0 7px rgba(255, 255, 255, 0); } }
        @container (max-width: 110px) { .mt-av, .mt-chip { display: none; } }

        /* ---------- room column: name + live status ---------- */
        #calendar { --row-height: 52px; }
        #calendar .fc-datagrid-body .fc-datagrid-cell-frame { display: flex; align-items: center; }
        #calendar .fc-datagrid-body .fc-datagrid-cell-cushion { flex: 1; min-width: 0; display: flex; align-items: center; padding: 0 !important; }
        #calendar .fc-datagrid-body .fc-datagrid-cell-main { flex: 1; min-width: 0; }
        #calendar .fc-datagrid-body td.fc-resource .fc-datagrid-expander { display: none; }
        .mt-room { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 0 8px; }
        .mt-dot { flex-shrink: 0; width: 4px; height: 30px; border-radius: 999px; }
        .mt-room-text { flex: 1; min-width: 0; line-height: 1.3; }
        .mt-room-name { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.8125rem; font-weight: 600; color: #1f2937; }
        .mt-state { display: flex; align-items: center; gap: 5px; font-size: 0.6875rem; font-weight: 500; color: #9ca3af; }
        .mt-state:empty { display: none; }
        .mt-state.busy, .mt-state.free { font-weight: 600; }
        .mt-state.busy::before, .mt-state.free::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
        .mt-state.busy { color: #e11d48; }
        .mt-state.free { color: #059669; }
        .dark .mt-state.busy { color: #fda4af; }
        .dark .mt-state.free { color: #6ee7b7; }

        /* clickable summary on the filter row */
        .mt-stats { align-items: center; }
        .mt-toggle { padding: 4px 12px; border: 1px solid #e5e7eb; border-radius: 999px; font-weight: 600; transition: all .15s; }
        .mt-toggle:hover { border-color: var(--color-sky-400); }
        .mt-toggle.is-on { background: #111827; border-color: #111827; color: #fff; }
        .mt-toggle.is-on b, .mt-stats .ok.is-on b { color: #fff; }
        .dark .mt-toggle { border-color: rgba(255, 255, 255, .1); }
        .dark .mt-toggle.is-on { background: var(--color-sky-600); border-color: var(--color-sky-600); }

        /* location headings */
        .mt-group { display: inline-flex; align-items: center; gap: 8px; }
        .mt-group em { font-style: normal; font-size: 0.625rem; font-weight: 700; letter-spacing: 0; padding: 0 7px; border-radius: 999px; background: #fff; color: var(--color-sky-700); }
        #calendar .fc-datagrid-expander { cursor: pointer; }
        #calendar .fc-resource-group .fc-icon { width: 1em; font-family: inherit !important; font-size: 0.75rem; }
        #calendar .fc-resource-group .fc-icon-minus-square::before { content: '\25BE'; }
        #calendar .fc-resource-group .fc-icon-plus-square::before { content: '\25B8'; }

        /* ---------- grid ---------- */
        #calendar .fc-timeline-lane { border-bottom-width: 1px !important; }
        #calendar .fc-timeline-slot.fc-timeline-slot-minor { border-color: transparent !important; }
        /* solid band, lifted above the hour gridlines and past-time shading */
        #calendar .fc-resource-group.fc-resource-group { position: relative; z-index: 3; height: 30px !important; border-left-width: 0; border-right-width: 0; background: color-mix(in srgb, var(--color-sky-600) 8%, #fff); }
        #calendar .fc-datagrid-cell.fc-resource-group .fc-datagrid-cell-cushion { padding: 0 8px !important; font-size: 0.6875rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--color-sky-700); }
        /* centre room names and location labels in their rows */
        #calendar .fc-datagrid-body td.fc-resource, #calendar .fc-datagrid-cell.fc-resource-group { vertical-align: middle !important; }
        #calendar .fc-datagrid-body td.fc-resource .fc-datagrid-cell-frame, #calendar .fc-datagrid-cell.fc-resource-group .fc-datagrid-cell-frame { display: flex; align-items: center; height: auto !important; }
        #calendar .fc-datagrid-header .fc-datagrid-cell-cushion { padding: 0 12px !important; font-size: 0.6875rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9ca3af; }
        #calendar .fc-timeline-slot-cushion { padding-top: 4px; padding-bottom: 24px; font-size: 0.6875rem; font-weight: 600; color: #9ca3af; }
        #calendar .fc-timeline-slot-lane.fc-slot-today.fc-slot-past { background: rgba(100, 116, 139, .05); }
        #calendar .fc-timeline-now-indicator-line { border-width: 0 0 0 2px; border-color: #e11d48; opacity: 1; }
        /* current time pill in the hour header */
        #calendar .fc-timeline-now-indicator-arrow { top: auto; bottom: 3px; margin: 0; width: max-content; white-space: nowrap; padding: 1px 7px; border: 0; border-radius: 999px; background: #e11d48; color: #fff; font-size: 0.625rem; font-weight: 700; line-height: 1.5; opacity: 1; transform: translateX(-50%); }
        #calendar .fc-highlight { background: color-mix(in srgb, var(--color-sky-500) 14%, transparent); }

        .dark .mt-date-title, .dark .mt-stats b, .dark .mt-day b, .dark .mt-room-name { color: #f3f4f6; }
        .dark .mt-nav, .dark .mt-seg { background: rgba(255, 255, 255, .08); }
        .dark .mt-nav button:hover, .dark .mt-seg button:hover { color: #fff; }
        .dark .mt-seg button.is-on { background: var(--color-sky-600); color: #fff; }
        .dark .mt-day, .dark .mt-loc { border-color: rgba(255, 255, 255, .1); }
        .dark .mt-loc { color: #cbd5e1; }
        .dark .mt-loc.is-on { background: color-mix(in srgb, var(--color-sky-600) 25%, #111827); color: #fff; }
        .dark .mt-day.is-on { border-color: var(--color-sky-600); }
        .dark #calendar .fc-event.mt-ev { background: color-mix(in srgb, var(--mc) 28%, #111827) !important; border-color: color-mix(in srgb, var(--mc) 45%, #111827) !important; }
        .dark #calendar .fc-event.mt-ev .fc-event-main { color: color-mix(in srgb, var(--mc) 25%, #fff) !important; }
        .dark #calendar .fc-event.mt-ev.mt-live { background: var(--mc) !important; }
        .dark .mt-chip { background: rgba(0, 0, 0, .3); color: #fff; }
        .dark #calendar .fc-resource-group.fc-resource-group { background: color-mix(in srgb, var(--color-sky-600) 18%, #111827); }
        .dark #calendar .fc-datagrid-cell.fc-resource-group .fc-datagrid-cell-cushion { color: #e5e7eb; }
        .dark .mt-group em { background: rgba(0, 0, 0, .3); color: #fff; }

        /* ---------- hover card (tippy, appended to <body>) ---------- */
        .tippy-box[data-theme~='mt'] { background: #fff; color: #111827; border: 1px solid #eef0f3; border-radius: 16px; box-shadow: 0 18px 40px -16px rgba(15, 23, 42, .28); text-align: left; }
        .tippy-box[data-theme~='mt'] > .tippy-content { padding: 0; }
        .tippy-box[data-theme~='mt'] > .tippy-arrow { color: #fff; }
        .mt-tip { width: 264px; padding: 14px 16px 12px; font-size: 0.75rem; line-height: 1.4; }
        .mt-tip-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
        .mt-tip-pill { display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 999px; background: #f3f4f6; color: #6b7280; font-size: 0.625rem; font-weight: 700; }
        .mt-tip-pill.live { background: #ecfdf5; color: #059669; }
        .mt-tip-pill.live::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
        .mt-tip-pill.soon { background: color-mix(in srgb, var(--color-sky-600) 10%, #fff); color: var(--color-sky-700); }
        .mt-tip-link { font-size: 0.625rem; font-weight: 700; color: #9ca3af; }
        .mt-tip-title { font-size: 0.875rem; font-weight: 700; letter-spacing: -.01em; overflow-wrap: anywhere; }
        .mt-tip-time { display: flex; align-items: baseline; gap: 8px; margin-top: 10px; font-size: 1.25rem; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
        .mt-tip-time small { font-size: 0.6875rem; font-weight: 600; letter-spacing: 0; color: #9ca3af; }
        .mt-tip-date { color: #6b7280; font-size: 0.6875rem; }
        .mt-tip-bar { height: 4px; margin-top: 8px; border-radius: 999px; background: #f3f4f6; overflow: hidden; }
        .mt-tip-bar i { display: block; height: 100%; background: var(--mc); }
        .mt-tip-meta { display: flex; flex-direction: column; gap: 8px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #f3f4f6; }
        .mt-tip-row { display: flex; align-items: center; gap: 10px; min-width: 0; font-weight: 600; color: #374151; }
        .mt-tip-row > span:first-child { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 8px; background: color-mix(in srgb, var(--mc) 14%, #fff); color: var(--mc); font-size: 0.625rem; font-weight: 800; }
        .dark .tippy-box[data-theme~='mt'] { background: #1f2937; color: #f9fafb; border-color: rgba(255, 255, 255, .08); }
        .dark .tippy-box[data-theme~='mt'] > .tippy-arrow { color: #1f2937; }
        .dark .mt-tip-meta { border-color: rgba(255, 255, 255, .08); }
        .dark .mt-tip-row { color: #e5e7eb; }
        .dark .mt-tip-pill, .dark .mt-tip-bar { background: rgba(255, 255, 255, .1); color: #cbd5e1; }

        /* the search box inside a dropdown isn't a form field of its own */
        .itm .itm-dialog .ts-control > input { height: auto !important; border: 0 !important; border-radius: 0 !important; padding: 0 !important; background: transparent !important; box-shadow: none !important; }

        /* ---------- date & time picker (doubled class beats the CDN and app styles) ---------- */
        .flatpickr-calendar.flatpickr-calendar { box-sizing: border-box; width: 332px; padding: 12px; border: 1px solid #eef0f3; border-radius: 18px; background: #fff; box-shadow: 0 24px 48px -20px rgba(15, 23, 42, .35); font-family: inherit; }
        .flatpickr-calendar.flatpickr-calendar::before, .flatpickr-calendar.flatpickr-calendar::after { display: none; }
        .flatpickr-calendar .flatpickr-months { align-items: center; margin-bottom: 8px; }
        .flatpickr-calendar .flatpickr-months .flatpickr-month { height: 36px; }
        .flatpickr-calendar .flatpickr-current-month { display: flex; align-items: center; justify-content: center; gap: 2px; height: 36px; padding: 0; font-size: 0.9375rem; }
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months, .flatpickr-calendar .flatpickr-current-month input.cur-year { height: 30px; margin: 0; padding: 0 6px; border: 0; border-radius: 8px; background: transparent none; box-shadow: none; font-size: 0.9375rem; font-weight: 800; color: #111827; }
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months { -webkit-appearance: none; appearance: none; text-align: center; cursor: pointer; }
        .flatpickr-calendar .flatpickr-current-month .numInputWrapper { width: 6.5ch; }
        .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months:hover, .flatpickr-calendar .flatpickr-current-month input.cur-year:hover { background-color: #f3f4f6; }
        .flatpickr-calendar .flatpickr-months .flatpickr-prev-month, .flatpickr-calendar .flatpickr-months .flatpickr-next-month { top: 2px; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; border-radius: 10px; background: #f3f4f6; color: #374151; fill: #374151; }
        .flatpickr-calendar .flatpickr-months .flatpickr-prev-month.flatpickr-disabled, .flatpickr-calendar .flatpickr-months .flatpickr-next-month.flatpickr-disabled { display: none; }
        .flatpickr-calendar .flatpickr-months .flatpickr-prev-month { left: 0; }
        .flatpickr-calendar .flatpickr-months .flatpickr-next-month { right: 0; }
        .flatpickr-calendar .flatpickr-months .flatpickr-prev-month:hover, .flatpickr-calendar .flatpickr-months .flatpickr-next-month:hover { background: var(--color-sky-600); color: #fff; fill: #fff; }
        .flatpickr-calendar .flatpickr-months svg { width: 12px; height: 12px; fill: inherit; }
        .flatpickr-calendar span.flatpickr-weekday { font-size: 0.625rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9ca3af; }
        .flatpickr-calendar .flatpickr-day { height: 38px; line-height: 38px; margin-top: 2px; border: 1px solid transparent; border-radius: 12px; font-size: 0.8125rem; font-weight: 600; color: #374151; }
        .flatpickr-calendar .flatpickr-day:hover { background: color-mix(in srgb, var(--color-sky-600) 10%, #fff); border-color: transparent; }
        .flatpickr-calendar .flatpickr-day.today { border-color: var(--color-sky-600); color: var(--color-sky-700); }
        .flatpickr-calendar .flatpickr-day.selected, .flatpickr-calendar .flatpickr-day.selected:hover { background: var(--color-sky-600); border-color: var(--color-sky-600); color: #fff; box-shadow: 0 8px 16px -8px var(--color-sky-600); }
        .flatpickr-calendar .flatpickr-day.prevMonthDay, .flatpickr-calendar .flatpickr-day.nextMonthDay { color: #cbd5e1; }
        .flatpickr-calendar .flatpickr-day.flatpickr-disabled, .flatpickr-calendar .flatpickr-day.flatpickr-disabled:hover { background: transparent; color: #e2e8f0; cursor: not-allowed; }
        .flatpickr-calendar .flatpickr-time { display: flex; align-items: center; justify-content: center; gap: 6px; height: auto; max-height: none; margin-top: 10px; padding-top: 12px; border-top: 1px solid #f1f5f9; line-height: 40px; }
        .flatpickr-calendar.hasTime.noCalendar .flatpickr-time { margin-top: 0; padding-top: 0; border-top: 0; }
        .flatpickr-calendar .flatpickr-time .numInputWrapper { flex: 0 0 76px; height: 40px; border-radius: 12px; background: #f3f4f6; overflow: hidden; }
        .flatpickr-calendar .flatpickr-time input { height: 40px; font-size: 1.125rem; font-weight: 800; color: #111827; font-variant-numeric: tabular-nums; }
        .flatpickr-calendar .flatpickr-time input:hover, .flatpickr-calendar .flatpickr-time input:focus { background: color-mix(in srgb, var(--color-sky-600) 10%, #fff); }
        .flatpickr-calendar .flatpickr-time .flatpickr-time-separator { flex: 0 0 auto; width: auto; height: 40px; line-height: 38px; color: #9ca3af; }
        /* override the base styles: arrows stay inside the card, time row is not fixed at 40px */
        .flatpickr-calendar.flatpickr-calendar .flatpickr-months { margin: 0 0 8px; }
        .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-prev-month, .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-next-month { position: static; flex-shrink: 0; height: 32px; margin: 0; }
        /* keep the space when an arrow is unavailable so the month stays centred */
        .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-prev-month.flatpickr-disabled, .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-next-month.flatpickr-disabled { display: flex; visibility: hidden; }
        .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-prev-month:hover svg, .flatpickr-calendar.flatpickr-calendar .flatpickr-months .flatpickr-next-month:hover svg { fill: #fff; }
        .flatpickr-calendar.flatpickr-calendar.hasTime .flatpickr-time { height: auto; max-height: none; overflow: visible; border-top: 1px solid #f1f5f9; }
        .flatpickr-calendar.flatpickr-calendar.noCalendar.hasTime .flatpickr-time { border-top: 0; }
        .dark .flatpickr-calendar.flatpickr-calendar.hasTime .flatpickr-time { border-top-color: rgba(255, 255, 255, .08); }
        .dark .flatpickr-calendar.flatpickr-calendar { background: #1f2937; border-color: rgba(255, 255, 255, .08); }
        .dark .flatpickr-calendar .flatpickr-current-month .flatpickr-monthDropdown-months, .dark .flatpickr-calendar .flatpickr-current-month input.cur-year, .dark .flatpickr-calendar .flatpickr-day, .dark .flatpickr-calendar .flatpickr-time input { color: #f3f4f6; }
        .dark .flatpickr-calendar .flatpickr-day.flatpickr-disabled, .dark .flatpickr-calendar .flatpickr-day.prevMonthDay, .dark .flatpickr-calendar .flatpickr-day.nextMonthDay { color: #4b5563; }
        .dark .flatpickr-calendar .flatpickr-months .flatpickr-prev-month, .dark .flatpickr-calendar .flatpickr-months .flatpickr-next-month, .dark .flatpickr-calendar .flatpickr-time .numInputWrapper { background: rgba(255, 255, 255, .08); color: #f3f4f6; fill: #f3f4f6; }
        .dark .flatpickr-calendar .flatpickr-time { border-color: rgba(255, 255, 255, .08); }
</style>
<script>
// Shared by the Meeting Calendar and Teams / Zoom pages.
//   rooms:  [{ id, title, color, shared }]  shared = overlapping bookings allowed
//   noun:   what "N ... free now" counts
// Spread `options` into the FullCalendar config, call bind() before render(),
// and call mount(info) from eventDidMount.
window.MeetingSkin = {
    create({ rooms, isMobile, noun = 'rooms' }) {
        const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[c]);
        const el = id => document.getElementById(id);

        // Rooms are grouped by the "- Location" suffix of their name; none = head office.
        const allRooms = rooms.map(r => ({
            ...r,
            id: String(r.id),
            location: String(r.title).split(' - ').slice(1).join(' ').replace(/[-\s]+/g, ' ').trim() || 'Head Office',
        }));
        const roomById = Object.fromEntries(allRooms.map(r => [r.id, r]));
        const locations = [...new Set(allRooms.map(r => r.location))];
        const grouped = locations.length > 1;

        let calendar = null;
        let locFilter = '';
        let weekKey = null;
        let weekEvents = [];
        let viewEvents = [];   // what the calendar last loaded, including rooms hidden by "free now"
        let freeOnly = false;
        let fullDay = localStorage.getItem('meeting.fullDay') === '1';

        const inLocation = e => !locFilter || roomById[String(e.resourceId)]?.location === locFilter;
        const ownRoom = e => !!roomById[String(e.resourceId)] && inLocation(e);
        const shownRooms = () => allRooms.filter(r => !locFilter || r.location === locFilter);

        const busyNow = () => {
            const now = moment();
            return new Set(viewEvents
                .filter(e => !roomById[String(e.resourceId)]?.shared && moment(e.start) <= now && moment(e.end) > now)
                .map(e => String(e.resourceId)));
        };

        const fetchRange = (from, to) => fetch('/calendar-json?start=' + from + '&end=' + to, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(res => res.json()).then(list => Array.isArray(list) ? list : []);

        // Trim the empty night hours: 07-21, stretched to fit bookings outside it.
        // Whole-day blocks don't stretch it, otherwise one renovation forces 24h.
        function fitHours() {
            if (isMobile || !calendar) return;

            const view = calendar.view;
            const from = moment(view.activeStart).startOf('day');
            const to = moment(view.activeEnd).subtract(1, 'ms').endOf('day');
            let min = 7;
            let max = 21;

            if (fullDay) {
                min = 0;
                max = 24;
            } else {
                viewEvents.filter(ownRoom).forEach(e => {
                    const start = moment(e.start);
                    const end = moment(e.end || e.start);
                    if (start < from || start > to || end.diff(start, 'hours', true) >= 20) return;

                    min = Math.min(min, start.hour());
                    max = Math.max(max, end.isSame(start, 'day') ? Math.ceil(end.hour() + end.minute() / 60) : 24);
                });
            }

            const hhmm = h => String(h).padStart(2, '0') + ':00:00';
            if (calendar.getOption('slotMinTime') !== hhmm(min)) calendar.setOption('slotMinTime', hhmm(min));
            if (calendar.getOption('slotMaxTime') !== hhmm(max)) calendar.setOption('slotMaxTime', hhmm(max));
        }

        function renderToolbar() {
            const date = moment(calendar.getDate());
            const view = calendar.view;
            const isDay = view.type === 'resourceTimelineDay';

            el('mtDayNum').textContent = date.format('D');
            el('mtDayMonth').textContent = date.format('MMM');
            el('mtTitle').textContent = isDay ? date.format('dddd') : view.title;
            el('mtSubtitle').textContent = isDay ? date.format('D MMMM YYYY') : '';

            document.querySelectorAll('#mtViews button').forEach(b => b.classList.toggle('is-on', b.dataset.view === view.type));
            renderWeek();
        }

        function renderWeek() {
            const date = moment(calendar.getDate());
            const monday = date.clone().startOf('isoWeek');

            el('mtWeek').innerHTML = Array.from({ length: 7 }, (_, i) => {
                const day = monday.clone().add(i, 'day');
                const key = day.format('YYYY-MM-DD');
                const count = weekEvents.filter(e => String(e.start).slice(0, 10) === key && ownRoom(e)).length;
                const cls = [day.isSame(date, 'day') ? 'is-on' : '', day.isSame(moment(), 'day') ? 'is-today' : ''].join(' ');
                const dots = '<u></u>'.repeat(count ? Math.min(3, Math.ceil(count / 5)) : 0);

                return `<button type="button" class="mt-day ${cls}" data-day="${key}" title="${count} booking(s)">
                    <small>${day.format('ddd')}</small><b>${day.format('D')}</b><i>${dots}</i></button>`;
            }).join('');
        }

        function loadWeek() {
            if (!calendar) return;

            const monday = moment(calendar.getDate()).startOf('isoWeek');
            const key = monday.format('YYYY-MM-DD');
            if (key === weekKey) return;
            weekKey = key;

            fetchRange(key, monday.clone().add(7, 'day').format('YYYY-MM-DD'))
                .then(list => {
                    if (weekKey !== key) return;
                    weekEvents = list;
                    renderWeek();
                })
                .catch(() => { weekKey = null; });
        }

        // room status lines + the summary on the right of the filter row
        function paintState() {
            if (isMobile || !calendar) return;

            const view = calendar.view;
            const isDay = view.type === 'resourceTimelineDay';
            const now = new Date();
            const isToday = isDay && moment(calendar.getDate()).isSame(now, 'day');
            const dayStart = moment(view.activeStart).startOf('day');
            const dayEnd = moment(view.activeEnd).subtract(1, 'ms').endOf('day');
            // week / month / list also show bookings of rooms that aren't rows here
            const events = viewEvents
                .filter(isDay ? ownRoom : inLocation)
                .map(e => ({ room: String(e.resourceId), start: moment(e.start).toDate(), end: moment(e.end || e.start).toDate() }))
                .filter(e => e.start >= dayStart && e.start <= dayEnd)
                .sort((a, b) => a.start - b.start);
            const count = (n, word) => n + ' ' + word + (n === 1 ? '' : 's');
            let free = 0;

            shownRooms().forEach(room => {
                const mine = events.filter(e => e.room === room.id);
                const running = mine.filter(e => e.start <= now && e.end > now);
                const busy = room.shared ? null : running[0];
                const next = mine.find(e => e.start > now);
                if (!busy) free++;

                const node = document.querySelector(`.mt-state[data-room="${room.id}"]`);
                if (!node) return;

                if (!isToday) {
                    node.className = 'mt-state';
                    node.textContent = mine.length ? count(mine.length, 'booking') : 'No bookings';
                } else if (room.shared) {
                    node.className = 'mt-state free';
                    node.textContent = running.length ? running.length + ' running now' : 'Available';
                } else {
                    node.className = 'mt-state ' + (busy ? 'busy' : 'free');
                    node.textContent = busy ? 'Busy till ' + moment(busy.end).format('HH:mm')
                        : next ? 'Free till ' + moment(next.start).format('HH:mm') : 'Free';
                }
            });

            el('mtStats').innerHTML = `<span><b>${events.length}</b> ${events.length === 1 ? 'booking' : 'bookings'}</span>`
                + (isToday ? `<button type="button" class="mt-toggle ok ${freeOnly ? 'is-on' : ''}" data-free title="Show only the ${esc(noun)} that are free now"><b>${free}</b> ${esc(free === 1 ? noun.replace(/s$/, '') : noun)} free now</button>` : '')
                + (view.type.includes('Day') || view.type.startsWith('timeGrid')
                    ? `<button type="button" class="mt-toggle ${fullDay ? 'is-on' : ''}" data-full title="Show all 24 hours">24h</button>` : '');
        }

        function markTime(node) {
            const now = Date.now();
            node.classList.toggle('mt-past', +node.dataset.end <= now);
            node.classList.toggle('mt-live', +node.dataset.start <= now && +node.dataset.end > now);
            const length = +node.dataset.end - +node.dataset.start;
            node.style.setProperty('--p', length > 0 ? Math.min(100, Math.max(0, (now - +node.dataset.start) / length * 100)) + '%' : '0%');
        }

        function bindToolbar() {
            if (grouped) {
                el('mtLocs').innerHTML = ['', ...locations]
                    .map(l => `<button type="button" class="mt-loc ${l ? '' : 'is-on'}" data-loc="${esc(l)}">${esc(l || 'All rooms')}</button>`)
                    .join('');
            }

            document.querySelector('.mt-bar').addEventListener('click', e => {
                const loc = e.target.closest('[data-loc]');
                const nav = e.target.closest('[data-nav]');
                const view = e.target.closest('[data-view]');
                const day = e.target.closest('[data-day]');

                if (loc) {
                    locFilter = loc.dataset.loc;
                    document.querySelectorAll('.mt-loc').forEach(b => b.classList.toggle('is-on', b === loc));
                    calendar.refetchResources();
                    calendar.refetchEvents();
                }
                if (e.target.closest('[data-free]')) {
                    freeOnly = !freeOnly;
                    calendar.refetchResources();
                    setTimeout(paintState);
                }
                if (e.target.closest('[data-full]')) {
                    fullDay = !fullDay;
                    localStorage.setItem('meeting.fullDay', fullDay ? '1' : '0');
                    fitHours();
                    paintState();
                }
                if (nav) calendar[nav.dataset.nav]();
                if (view) calendar.changeView(view.dataset.view);
                if (day) calendar.changeView('resourceTimelineDay', day.dataset.day);
            });

            setInterval(() => {
                document.querySelectorAll('.mt-ev[data-end]').forEach(markTime);
                paintState();
            }, 60000);
        }

        // hover card; built when shown so "starts in" stays current
        function tipHtml(event) {
            const p = event.extendedProps;
            const start = moment(event.start);
            const end = moment(event.end || event.start);
            const now = moment();
            const span = minutes => [Math.floor(minutes / 60) + 'h', (minutes % 60) + 'm']
                .filter(part => parseInt(part) > 0).join(' ') || '0m';

            let pill = ['', 'Upcoming'];
            if (end <= now) pill = ['', 'Ended'];
            else if (start <= now) pill = ['live', 'Now \u00b7 ' + span(end.diff(now, 'minutes')) + ' left'];
            else if (start.isSame(now, 'day')) pill = ['soon', 'Starts in ' + span(start.diff(now, 'minutes'))];

            const zoom = !p.accTeamsEnabled && p.accZoomEnabled;
            const link = p.teams_url ? (zoom ? 'Zoom ready' : 'Teams ready')
                : (p.accTeamsEnabled || p.accZoomEnabled) ? 'Generating link\u2026' : '';
            const initials = String(p.user || '?').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0)).join('').toUpperCase();
            const people = Number(p.participant_count) || 0;
            const progress = pill[0] === 'live'
                ? `<div class="mt-tip-bar"><i style="width:${Math.round(now.diff(start) / end.diff(start) * 100)}%"></i></div>` : '';

            return `
                <div class="mt-tip" style="--mc:${esc(event.backgroundColor || '#0284c7')}">
                    <div class="mt-tip-top">
                        <span class="mt-tip-pill ${pill[0]}">${pill[1]}</span>
                        <span class="mt-tip-link">${link}</span>
                    </div>
                    <div class="mt-tip-title">${esc(event.title)}</div>
                    <div class="mt-tip-time">${start.format('HH:mm')} \u2013 ${end.format('HH:mm')}<small>${span(end.diff(start, 'minutes'))}</small></div>
                    <div class="mt-tip-date">${start.format('dddd, D MMMM YYYY')}</div>
                    ${progress}
                    <div class="mt-tip-meta">
                        <div class="mt-tip-row"><span>\u25a0</span>${esc(p.room || '-')}</div>
                        <div class="mt-tip-row"><span>${esc(initials)}</span>${esc(p.user || '-')}</div>
                        ${people ? `<div class="mt-tip-row"><span>${people}</span>${people === 1 ? 'Participant' : 'Participants'}</div>` : ''}
                    </div>
                </div>`;
        }

        function attachTip(info) {
            if (!window.tippy) return;

            tippy(info.el, {
                theme: 'mt',
                allowHTML: true,
                placement: 'top',
                maxWidth: 300,
                delay: [120, 0],
                touch: false,
                onShow: tip => tip.setContent(tipHtml(info.event)),
            });
        }

        const options = {
            resourceOrder: (a, b) => parseInt(a.id) - parseInt(b.id),
            slotMinWidth: 30,
            nowIndicator: true,
            nowIndicatorContent: arg => arg.isAxis && arg.view.type.startsWith('resourceTimeline')
                ? moment(arg.date).format('HH:mm') : null,
            slotMinTime: isMobile || fullDay ? '00:00:00' : '07:00:00',
            slotMaxTime: isMobile || fullDay ? '24:00:00' : '21:00:00',
            slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            resourceAreaWidth: 230,
            resourceAreaHeaderContent: 'Room',
            ...(grouped ? { resourceGroupField: 'location' } : {}),

            resources: function(info, success) {
                const busy = freeOnly ? busyNow() : new Set();
                success(shownRooms().filter(r => !busy.has(r.id)));
            },

            resourceLabelContent: function(arg) {
                const name = String(arg.resource.title || '').split(' - ')[0];

                return {
                    html: `
                    <div class="mt-room" title="${esc(arg.resource.title)}">
                        <span class="mt-dot" style="background:${esc(arg.resource.extendedProps.color)}"></span>
                        <div class="mt-room-text">
                            <span class="mt-room-name">${esc(name)}</span>
                            <span class="mt-state" data-room="${esc(arg.resource.id)}"></span>
                        </div>
                    </div>`
                };
            },

            resourceGroupLabelContent: function(arg) {
                const total = allRooms.filter(r => r.location === arg.groupValue).length;

                return { html: `<span class="mt-group">${esc(arg.groupValue)}<em>${total}</em></span>` };
            },

            datesSet: function() {
                if (isMobile) return;
                renderToolbar();
                loadWeek();
                paintState();
                setTimeout(() => {
                    const onToday = calendar.view.type === 'resourceTimelineDay'
                        && moment(calendar.getDate()).isSame(moment(), 'day');
                    if (freeOnly && !onToday) {
                        freeOnly = false;
                        calendar.refetchResources();
                    }
                    fitHours();
                    paintState();
                });
            },
            eventsSet: () => setTimeout(() => {
                fitHours();
                if (freeOnly) calendar.refetchResources();
                paintState();
            }),
            resourcesSet: () => setTimeout(paintState),

            events: function(info, success, failure) {
                // whole days: the visible hours are narrower than the day
                const from = moment(info.start).format('YYYY-MM-DD');
                const to = moment(info.end).subtract(1, 'ms').add(1, 'day').format('YYYY-MM-DD');

                fetchRange(from, to)
                    .then(list => {
                        viewEvents = list.filter(inLocation);
                        success(viewEvents);
                    })
                    .catch(failure);

                if (!isMobile) {
                    weekKey = null; // bookings may have changed
                    setTimeout(loadWeek);
                }
            },

            eventContent: function(arg) {
                const p = arg.event.extendedProps;
                const viewType = arg.view.type;
                const time = moment(arg.event.start).format('HH:mm') +
                    (arg.event.end ? '\u2013' + moment(arg.event.end).format('HH:mm') : '');

                // the dashed preview while dragging over free time
                if (arg.isMirror) {
                    return { html: `<div class="mt-card"><div class="mt-body"><div class="mt-title">+ New booking</div><div class="mt-sub">${time}</div></div></div>` };
                }

                const isZoomMeeting = !p.accTeamsEnabled && p.accZoomEnabled;
                const wantsOnline = !!(p.accTeamsEnabled || p.accZoomEnabled);
                // isTeams = has ANY online link (Teams and Zoom share the flag)
                const provider = p.isTeams
                    ? (isZoomMeeting ? 'Zoom' : 'Teams')
                    : (wantsOnline ? 'Pending' : '');

                // The timeline already names the room in its left column.
                const sub = [
                    viewType.startsWith('list') ? null : time,
                    p.user,
                    viewType === 'resourceTimelineDay' ? null : p.room,
                ].filter(Boolean).join(' \u00b7 ');

                const chips = [p.type === 'external' ? 'External' : '', provider]
                    .filter(Boolean)
                    .map(c => `<span class="mt-chip">${c}</span>`)
                    .join('');

                const initials = String(p.user || '?').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0)).join('').toUpperCase();
                const avatar = viewType === 'resourceTimelineDay' ? `<span class="mt-av">${esc(initials)}</span>` : '';

                return {
                    html: `
                    <div class="mt-card">
                        ${avatar}
                        <div class="mt-body">
                            <div class="mt-head">
                                <span class="mt-now"></span>
                                <span class="mt-title">${esc(arg.event.title)}</span>
                                ${chips}
                            </div>
                            <div class="mt-sub">${esc(sub)}</div>
                        </div>
                    </div>`
                };
            },
        };

        return {
            options,
            bind(instance) {
                calendar = instance;
                if (!isMobile) bindToolbar();
            },
            mount(info) {
                const isList = info.view.type.startsWith('list');

                if (!isList) {
                    const p = info.event.extendedProps;
                    info.el.classList.add('mt-ev');
                    info.el.style.setProperty('--mc', info.event.backgroundColor || 'var(--color-sky-600)');

                    if (info.isMirror) return;

                    info.el.classList.toggle('mt-block', p.username === 'SYSTEM' || p.user === 'SYSTEM');
                    info.el.dataset.start = +info.event.start;
                    info.el.dataset.end = +(info.event.end || info.event.start);
                    markTime(info.el);
                }

                attachTip(info);
            },
        };
    },
};
</script>
