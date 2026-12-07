{{-- Shared look for the GA Support pages: server-rendered table buttons/badges (.ga-table) and calendars (.fc-skin). --}}
<style>
    /* ---- row buttons and status badges the controllers render ---- */
    .ga-table table.dataTable tbody td { border-bottom: 1px solid #f1f5f9; background: transparent !important; }
    .ga-table table.dataTable tbody tr:hover td { background: #f8fafc !important; }
    .ga-table table.dataTable thead th { border-bottom: 1px solid #f1f5f9; }
    .ga-table table.dataTable tbody td button:is(.bg-blue-100, .bg-violet-100, .bg-indigo-100) {
        display: inline-flex; align-items: center; justify-content: center; height: 2rem; padding: 0 .75rem; border-radius: .375rem;
        background: var(--color-sky-50); border: 1px solid var(--color-sky-100); color: var(--color-sky-800); font-weight: 600; transition: all .2s ease;
    }
    .ga-table table.dataTable tbody td button:is(.bg-blue-100, .bg-violet-100, .bg-indigo-100):hover {
        background: var(--color-blue-600); border-color: var(--color-blue-600); color: #fff; transform: translateY(-1px); box-shadow: 0 4px 10px -3px color-mix(in srgb, var(--color-sky-700) 45%, transparent);
    }
    .ga-table table.dataTable tbody td span.rounded-full:is(.bg-emerald-100, .bg-green-100, .bg-red-100) {
        display: inline-flex; align-items: center; gap: .5rem; padding: .25rem .75rem; font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .ga-table table.dataTable tbody td span.rounded-full:is(.bg-emerald-100, .bg-green-100, .bg-red-100)::before { content: ""; width: .375rem; height: .375rem; border-radius: 9999px; background: currentColor; }
    .ga-table table.dataTable tbody td span.rounded-full:is(.bg-emerald-100, .bg-green-100) { background: #f0fdf4; color: #15803d; box-shadow: inset 0 0 0 1px #bbf7d0; }
    .ga-table table.dataTable tbody td span.rounded-full.bg-red-100 { background: #fef2f2; color: #b91c1c; box-shadow: inset 0 0 0 1px #fecaca; }
    .dark .ga-table table.dataTable tbody td { border-color: rgba(255, 255, 255, .06); color: #e5e7eb; }
    .dark .ga-table table.dataTable tbody tr:hover td { background: rgba(255, 255, 255, .03) !important; }
    .dark .ga-table table.dataTable thead th { border-color: rgba(255, 255, 255, .06); }

    /* ---- popup header icons (include after x-it-modal-skin) ---- */
    #schedule-show { --itm-icon: "\f271"; }
    #event-show { --itm-icon: "\f133"; }
    #viewMeetingModal { --itm-icon: "\f03d"; }
    #createRoomModal, #editRoomModal { --itm-icon: "\f52b"; }
    #createAccessoriesModal, #editAccessoriesModal { --itm-icon: "\f1e6"; }
    #roomAccessModal { --itm-icon: "\f023"; }
    #createDateBlockModal, #editDateBlockModal { --itm-icon: "\f017"; }
    #createBookingModal, #editBookingModal, #createVehicleModal, #editVehicleModal { --itm-icon: "\f1b9"; }
    #createDriverModal, #editDriverModal, #noKartuModal { --itm-icon: "\f2c2"; }
    #createCategoryModal, #editCategoryModal { --itm-icon: "\f02b"; }
    #createVoucherModal, #editVoucherTaxiModal { --itm-icon: "\f1ba"; }
    #viewBookingModal, #viewVoucherModal, #showModal { --itm-icon: "\f15c"; }
    #gaProcessModal { --itm-icon: "\f1b9"; }
    #processVoucherModal { --itm-icon: "\f53a"; }
    #companyDepartmentModal { --itm-icon: "\f1ad"; }
    #createModal { --itm-icon: "\f1b9"; }
    #editModal { --itm-icon: "\f304"; }
    #importModal { --itm-icon: "\f093"; }

    /* ---- request queue filter chips (Booking Car / Voucher Taxi) ---- */
    /* !important because layouts/status paints .active-filter with !important */
    #bookingListPanel .booking-filter.active-filter, #voucherListPanel .voucher-filter.active-filter { background: var(--color-blue-600) !important; border-color: var(--color-blue-600); color: #fff !important; }

    /* The calendar sets the row height; the request list stretches to it and scrolls inside.
       Without this, a long list stretches the calendar card and leaves blank space under the grid. */
    @media (min-width: 1024px) {
        #bookingListPanel, #voucherListPanel { contain: size; min-height: 40rem; }
    }

    /* "Listing" button hid the request list: the calendar takes the full row */
    #mainGrid:has(> :is(#bookingListPanel, #voucherListPanel).hidden) > #calendarWrapper { grid-column: 1 / -1; }

    /* ---- calendars ---- */
    .fc-skin .fc .fc-toolbar-title { font-size: 1.125rem; font-weight: 700; color: #1f2937; }
    .fc-skin .fc .fc-button-primary {
        background: #fff; border: 1px solid #d1d5db; color: #374151; font-size: .8125rem; font-weight: 600;
        text-transform: capitalize; box-shadow: 0 1px 2px rgba(0, 0, 0, .05);
    }
    .fc-skin .fc .fc-button-primary:not(:disabled):hover { background: #f3f4f6; border-color: #d1d5db; color: #111827; }
    .fc-skin .fc .fc-button-primary:not(:disabled).fc-button-active,
    .fc-skin .fc .fc-button-primary:not(:disabled).fc-button-active:hover { background: var(--color-blue-600); border-color: var(--color-blue-600); color: #fff; }
    .fc-skin .fc .fc-button-primary:focus, .fc-skin .fc .fc-button-primary:not(:disabled):active:focus { box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600) 20%, transparent); }
    .fc-skin .fc .fc-button-primary:disabled { background: #f9fafb; border-color: #e5e7eb; color: #9ca3af; }
    .fc-skin .fc .fc-col-header-cell { background: #f9fafb; }
    .fc-skin .fc .fc-col-header-cell-cushion { padding: .5rem; font-size: 0.6875rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #6b7280; }
    .fc-skin .fc .fc-datagrid-cell-cushion { font-size: .8125rem; color: #374151; }
    .fc-skin .fc .fc-day-today:not(.fc-col-header-cell) { background: color-mix(in srgb, var(--color-sky-600) 7%, transparent) !important; }
    .fc-skin .fc .fc-event { border-radius: .375rem; cursor: pointer; }
    @media (max-width: 640px) { .fc-skin .fc .fc-col-header-cell-cushion { padding: .25rem 0; font-size: 0.625rem; letter-spacing: 0; text-transform: none; } }
    .dark .fc-skin .fc .fc-toolbar-title { color: #f3f4f6; }
    .dark .fc-skin .fc .fc-button-primary { background: #1f2937; border-color: #4b5563; color: #e5e7eb; }
    .dark .fc-skin .fc .fc-button-primary:not(:disabled):hover { background: #374151; color: #fff; }
    .dark .fc-skin .fc .fc-button-primary:not(:disabled).fc-button-active { background: var(--color-blue-600); border-color: var(--color-blue-600); color: #fff; }
    .dark .fc-skin .fc .fc-col-header-cell { background: rgba(255, 255, 255, .04); }
    .dark .fc-skin .fc .fc-datagrid-cell-cushion { color: #e5e7eb; }

    /* ---- modern month view: Booking Car / Voucher Taxi (assets/js/ga-calendar.js) ---- */
    .ga-ev--P { --ga-bar: #2563eb; --ga-bg: #eff6ff; --ga-fg: #1e3a8a; }
    .ga-ev--C { --ga-bar: #059669; --ga-bg: #ecfdf5; --ga-fg: #065f46; }
    .ga-ev--F { --ga-bar: #7c3aed; --ga-bg: #f5f3ff; --ga-fg: #4c1d95; }
    .ga-ev--D { --ga-bar: #d97706; --ga-bg: #fffbeb; --ga-fg: #78350f; }
    .dark .ga-ev--P { --ga-bg: rgba(37, 99, 235, .24); --ga-fg: #bfdbfe; }
    .dark .ga-ev--C { --ga-bg: rgba(5, 150, 105, .24); --ga-fg: #a7f3d0; }
    .dark .ga-ev--F { --ga-bg: rgba(124, 58, 237, .26); --ga-fg: #ddd6fe; }
    .dark .ga-ev--D { --ga-bg: rgba(217, 119, 6, .24); --ga-fg: #fde68a; }

    /* status chips */
    .ga-cal-legend { display: flex; flex-wrap: wrap; gap: .5rem; min-height: 2rem; }
    .ga-cal-chip { display: inline-flex; align-items: center; gap: .5rem; height: 2rem; padding: 0 .5rem 0 .75rem; border: 1px solid #e5e7eb; border-radius: 9999px; background: #fff; font-size: .75rem; font-weight: 600; color: #374151; cursor: pointer; transition: all .15s ease; }
    .ga-cal-chip:hover { border-color: var(--ga-bar); }
    .ga-cal-chip::before { content: ""; width: .5rem; height: .5rem; border-radius: 9999px; background: var(--ga-bar); }
    .ga-cal-chip b { min-width: 1.375rem; padding: 0 .375rem; border-radius: 9999px; background: var(--ga-bg); color: var(--ga-fg); font-size: 0.6875rem; line-height: 1.375rem; text-align: center; }
    .ga-cal-chip.is-off { opacity: .5; text-decoration: line-through; }
    .ga-cal-chip.is-off::before { background: #9ca3af; }
    /* phones: chips live in a dropdown opened by the header Filter button */
    @media (max-width: 767px) {
        .ga-cal-legend { display: none; }
        .ga-cal-legend.is-open { display: flex; flex-wrap: wrap; gap: .5rem; padding: .75rem; margin-bottom: .75rem; border-radius: 1rem; background: #fff; box-shadow: 0 1px 6px rgba(15, 23, 42, .1); }
        .dark .ga-cal-legend.is-open { background: #1e293b; }
    }
    .dark .ga-cal-chip { background: #1f2937; border-color: #374151; color: #e5e7eb; }

    /* day cells */
    .fc-modern .fc .fc-daygrid-body tr { height: auto; }
    .fc-modern .fc .fc-daygrid-day { border-radius: 0; }
    .fc-modern .fc .fc-daygrid-day-frame { min-height: 104px; padding: 4px; }
    /* desktop month view: weeks share the screen height (about 360px is taken by the headers above the grid) */
    @media (min-width: 1024px) {
        .fc-modern .fc .fc-dayGridMonth-view .fc-daygrid-day-frame { min-height: max(104px, calc((100vh - 360px) / 5)); }
        .fc-modern .fc .fc-dayGridMonth-view tbody:has(> tr:nth-child(6)) .fc-daygrid-day-frame { min-height: max(104px, calc((100vh - 360px) / 6)); }
    }
    .fc-modern .fc .fc-daygrid-day-number { display: inline-flex; align-items: center; justify-content: center; min-width: 1.5rem; height: 1.5rem; margin: 0; padding: 0 .25rem; border-radius: 9999px; }
    .fc-modern .fc .fc-day-today .fc-daygrid-day-number { background: var(--color-blue-600); color: #fff; font-weight: 700; }
    .fc-modern .fc .fc-daygrid-more-link { margin-top: 2px; padding: 1px 6px; font-size: 0.6875rem; font-weight: 600; color: var(--color-blue-600); }
    .dark .fc-modern .fc .fc-daygrid-day:hover { background: rgba(255, 255, 255, .03); }

    /* "+N more" popover */
    .fc-modern .fc .fc-popover { z-index: 30; min-width: 230px; overflow: hidden; border-radius: .625rem; box-shadow: 0 12px 30px -8px rgba(15, 23, 42, .3); }
    .fc-modern .fc .fc-popover-header { padding: .5rem .75rem; font-weight: 700; }
    .dark .fc-modern .fc .fc-popover { background: #1f2937; border-color: #374151; }
    .dark .fc-modern .fc .fc-popover-header { background: #111827; }

    /* event cards (!important beats the global rules in layouts/calendar) */
    .fc-modern .fc .fc-event.ga-ev { background: var(--ga-bg) !important; border: 0 !important; border-left: 3px solid var(--ga-bar) !important; border-radius: .375rem !important; padding: 3px 6px !important; filter: none; transition: box-shadow .15s ease; }
    .fc-modern .fc .fc-event.ga-ev:hover { box-shadow: 0 4px 12px -4px rgba(15, 23, 42, .35) !important; }
    .fc-modern .fc .fc-event.ga-ev .fc-event-main { overflow: hidden; color: var(--ga-fg); }
    .fc-modern .fc .fc-daygrid-event { margin-top: 4px !important; }
    .ga-ev__body { min-width: 0; line-height: 1.35; }
    .ga-ev__head { display: flex; align-items: baseline; justify-content: space-between; gap: .375rem; }
    .ga-ev__name, .ga-ev__route { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ga-ev__name { font-size: 0.6875rem; font-weight: 700; }
    .ga-ev__time { flex: none; font-size: 0.625rem; font-weight: 600; opacity: .75; }
    .ga-ev__route { font-size: 0.625rem; font-weight: 500; opacity: .8; }
    .fc-modern .fc .fc-timegrid-event .ga-ev__head { flex-direction: column; align-items: flex-start; gap: 0; }
    .fc-modern .fc .fc-timegrid-event .ga-ev__name { max-width: 100%; }
    @media (max-width: 640px) {
        .ga-ev__time, .ga-ev__route { display: none; }
        .fc-modern .fc .fc-daygrid-day-frame { min-height: 72px; padding: 2px; }
        .fc-modern .fc .fc-event.ga-ev { padding: 2px 3px !important; }
    }

    /* hover card (appended to <body>) */
    .ga-cal-tip { position: fixed; z-index: 9999; width: 17rem; padding: .75rem .875rem; border: 1px solid #e5e7eb; border-top: 3px solid var(--ga-bar); border-radius: .625rem; background: #fff; box-shadow: 0 16px 36px -10px rgba(15, 23, 42, .35); font-size: .75rem; color: #1f2937; pointer-events: none; }
    .ga-cal-tip__head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .5rem; }
    .ga-cal-tip__status { padding: .125rem .5rem; border-radius: 9999px; background: var(--ga-bg); color: var(--ga-fg); font-size: 0.6875rem; font-weight: 600; white-space: nowrap; }
    .ga-cal-tip__row { display: grid; grid-template-columns: 4.5rem 1fr; gap: .5rem; padding: .125rem 0; }
    .ga-cal-tip__row span:first-child { color: #6b7280; }
    .ga-cal-tip__row span:last-child { overflow-wrap: anywhere; }
    .dark .ga-cal-tip { background: #1f2937; border-color: #374151; border-top-color: var(--ga-bar); color: #e5e7eb; }
    .dark .ga-cal-tip__row span:first-child { color: #9ca3af; }
</style>
