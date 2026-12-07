// ============================================================
// calendar.js — Booking Car
// Calendar view: display bookings, handle drag selection & clicks
// ============================================================

const BookingCarCalendar = {

    // --------------------------------------------------------
    // STATE
    // --------------------------------------------------------
    state: {
        calendar:        null,
        events:          [],
        isLoading:       false,
        selectedDate:    null,
        initialLoaded:   false,
    },

    ui: null, // shared cards, hover card and status chips (ga-calendar.js)

    // --------------------------------------------------------
    // INIT — initialize FullCalendar
    // --------------------------------------------------------
    init() {
        BookingCarCalendar.initCalendar();
        BookingCarCalendar.loadEvents();
    },

    // --------------------------------------------------------
    // INITIALIZE CALENDAR WITH DRAG SELECTION
    // --------------------------------------------------------
    initCalendar() {
        const calendarEl = document.getElementById('calendar');
        if (!calendarEl) return;

        BookingCarCalendar.ui = GaCalendar.create({
            legendId:  'calendarLegend',
            hiddenByDefault: ['F'], // phones open on in-progress; Processed is one tap away in Filter
            statuses:  { P: 'Pending', C: 'Approved', F: 'Processed', D: 'Revise' },
            getEvents: () => BookingCarCalendar.state.events,
        });

        const strip = MobileWeekStrip.create({
            el:      calendarEl,
            getDays: () => BookingCarCalendar.ui.visible(BookingCarCalendar.state.events).map((e) => String(e.start).slice(0, 10)),
        });
        BookingCarCalendar.state.strip = strip;

        BookingCarCalendar.state.calendar = new FullCalendar.Calendar(calendarEl, {
            ...BookingCarCalendar.ui.options,
            initialView:        'dayGridMonth',
            headerToolbar:      {
                left:   'prev,next today',
                center: 'title',
                right:  'dayGridMonth,timeGridWeek,timeGridDay',
            },
            ...(strip ? strip.options : {}),
            height:             'auto',
            contentHeight:      'auto',
            editable:           false,
            selectable:         true,
            slotLabelInterval:  '01:00',
            slotLabelFormat:    {
                meridiem: 'short',
                hour:     'numeric',
            },
            dateClick: (info) => {
                BookingCarCalendar.handleDateClick(info.dateStr);
            },
            eventClick: (info) => {
                BookingCarCalendar.ui.hideTip();
                BookingCarCalendar.handleEventClick(info.event);
            },
            select: (info) => {
                BookingCarCalendar.handleSelectTime(info);
            },
            events: (info, successCallback, failureCallback) => {
                BookingCarCalendar.loadEventsCallback(
                    info.startStr,
                    info.endStr,
                    successCallback,
                    failureCallback
                );
            },
        });

        BookingCarCalendar.ui.attach(BookingCarCalendar.state.calendar);
        strip?.attach(BookingCarCalendar.state.calendar);
        BookingCarCalendar.state.calendar.render();
    },

    // --------------------------------------------------------
    // LOAD EVENTS FROM API
    // --------------------------------------------------------
    async loadEvents() {
        BookingCarCalendar.state.isLoading = true;

        try {
            const response = await BookingCar.request(BookingCar.routes.calendarJson);
            // console.log('[Calendar] calendarJson response:', response);

            const items = Array.isArray(response.data) ? response.data : [];
            // console.log('[Calendar] events count:', items.length);

            BookingCarCalendar.state.events = BookingCarCalendar.convertToEvents(items);
            BookingCarCalendar.state.calendar.refetchEvents();
            BookingCarCalendar.ui.updateLegend();
            BookingCarCalendar.state.strip?.refresh();

            // On first load, navigate to the most recent event's date
            if (!BookingCarCalendar.state.strip && !BookingCarCalendar.state.initialLoaded && items.length > 0) {
                BookingCarCalendar.state.initialLoaded = true;
                const firstDate = items[0]?.booking_date;
                if (firstDate) BookingCarCalendar.state.calendar.gotoDate(firstDate);
            }

        } catch (err) {
            console.error('[Calendar] loadEvents error:', err);
        } finally {
            BookingCarCalendar.state.isLoading = false;
        }
    },

    // --------------------------------------------------------
    // LOAD EVENTS CALLBACK (for calendar data source)
    // --------------------------------------------------------
    loadEventsCallback(start, end, successCallback, failureCallback) {
        try {
            successCallback(BookingCarCalendar.ui.visible(BookingCarCalendar.state.events));
        } catch (err) {
            console.error('Load events callback error:', err);
            failureCallback(err);
        }
    },

    // --------------------------------------------------------
    // CONVERT BOOKINGS TO CALENDAR EVENTS
    // --------------------------------------------------------
    convertToEvents(bookings) {
        if (!Array.isArray(bookings)) return [];

        return bookings.map((booking) => {
            const startDateTime = booking.start_time || `${booking.booking_date}T00:00:00`;
            const endDateTime = booking.end_time || `${booking.booking_date}T23:59:59`;

            return {
                id:              booking.eid,
                title:           `${booking.docid} - ${booking.user_peminta || 'Unknown'}`,
                start:           startDateTime,
                end:             endDateTime,
                allDay:          false,
                extendedProps:   {
                    docid:       booking.docid,
                    eid:         booking.eid,
                    status:      booking.status,
                    requester:   booking.user_peminta,
                    requesterName: booking.requester_name,
                    hasTime:     Boolean(booking.start_time),
                    date:        booking.booking_date,
                    route:       booking.route_summary,
                    purpose:     booking.purpose_descr,
                    driver:      booking.driver,
                    vehicle:     booking.no_polisi,
                },
            };
        });
    },

    // --------------------------------------------------------
    // HANDLE DATE CLICK (month view)
    // --------------------------------------------------------
    handleDateClick(dateStr) {
        const date = new Date(dateStr);

        if (isNaN(date.getTime())) {
            console.error('Invalid date:', dateStr);
            return;
        }

        BookingCarModal.openCreate();

        setTimeout(() => {
            BookingCarForm.onOpen({
                booking_date: dateStr,
            });
        }, 300);
    },

    // --------------------------------------------------------
    // HANDLE EVENT CLICK (open detail modal)
    // --------------------------------------------------------
    handleEventClick(event) {
        const eid = event.extendedProps.eid;
        if (!eid) {
            console.error('Event EID not found');
            return;
        }

        BookingCarDatalist.openBookingDetail(eid);
    },

    // --------------------------------------------------------
    // HANDLE SELECT TIME (drag selection on time grid)
    // --------------------------------------------------------
    handleSelectTime(selectInfo) {
        const startDate = selectInfo.start;
        const endDate = selectInfo.end;

        // Format date (YYYY-MM-DD)
        const year = startDate.getFullYear();
        const month = String(startDate.getMonth() + 1).padStart(2, '0');
        const day = String(startDate.getDate()).padStart(2, '0');
        const bookingDate = `${year}-${month}-${day}`;

        // Format start time (HH:MM)
        const startHour = String(startDate.getHours()).padStart(2, '0');
        const startMin = String(startDate.getMinutes()).padStart(2, '0');
        const startTime = `${startHour}:${startMin}`;

        // Format end time (HH:MM)
        const endHour = String(endDate.getHours()).padStart(2, '0');
        const endMin = String(endDate.getMinutes()).padStart(2, '0');
        const endTime = `${endHour}:${endMin}`;

        console.log('[BookingCarCalendar] Time selected:', {
            bookingDate,
            startTime,
            endTime,
        });

        // Open create modal
        BookingCarModal.openCreate();

        // Pre-fill date and time (a month-view selection has no time)
        setTimeout(() => {
            BookingCarForm.onOpen({
                booking_date: bookingDate,
                ...(selectInfo.allDay ? {} : { start_time: startTime, end_time: endTime }),
            });
        }, 300);

        // Unselect
        BookingCarCalendar.state.calendar.unselect();
    },

    // --------------------------------------------------------
    // REFRESH CALENDAR
    // --------------------------------------------------------
    refresh() {
        if (!BookingCarCalendar.state.calendar) return;
        BookingCarCalendar.loadEvents();
    },

    // --------------------------------------------------------
    // REFETCH EVENTS
    // --------------------------------------------------------
    refetchEvents() {
        if (!BookingCarCalendar.state.calendar) return;
        BookingCarCalendar.state.calendar.refetchEvents();
    },

    // --------------------------------------------------------
    // NAVIGATE TO DATE
    // --------------------------------------------------------
    goToDate(dateStr) {
        if (!BookingCarCalendar.state.calendar) return;

        const date = new Date(dateStr);
        BookingCarCalendar.state.calendar.gotoDate(date);
    },

    // --------------------------------------------------------
    // CHANGE VIEW
    // --------------------------------------------------------
    changeView(viewName) {
        if (!BookingCarCalendar.state.calendar) return;
        BookingCarCalendar.state.calendar.changeView(viewName);
    },

    // --------------------------------------------------------
    // GET CURRENT VIEW
    // --------------------------------------------------------
    getCurrentView() {
        if (!BookingCarCalendar.state.calendar) return null;
        return BookingCarCalendar.state.calendar.view.type;
    },

    // --------------------------------------------------------
    // GET EVENTS FOR DATE
    // --------------------------------------------------------
    getEventsForDate(dateStr) {
        const date = new Date(dateStr);
        return BookingCarCalendar.state.events.filter((event) => {
            const eventDate = new Date(event.start);
            return eventDate.toDateString() === date.toDateString();
        });
    },

    // --------------------------------------------------------
    // GET EVENTS BY STATUS
    // --------------------------------------------------------
    getEventsByStatus(status) {
        return BookingCarCalendar.state.events.filter(
            (event) => event.extendedProps.status === status
        );
    },

    // --------------------------------------------------------
    // GET EVENT COUNT BY STATUS
    // --------------------------------------------------------
    getEventCountByStatus(status) {
        return BookingCarCalendar.getEventsByStatus(status).length;
    },

    // --------------------------------------------------------
    // GET STATS
    // --------------------------------------------------------
    getStats() {
        return {
            total:     BookingCarCalendar.state.events.length,
            pending:   BookingCarCalendar.getEventCountByStatus('P'),
            approved:  BookingCarCalendar.getEventCountByStatus('C'),
            processed: BookingCarCalendar.getEventCountByStatus('F'),
            revise:    BookingCarCalendar.getEventCountByStatus('D'),
            rejected:  BookingCarCalendar.getEventCountByStatus('R'),
            cancelled: BookingCarCalendar.getEventCountByStatus('X'),
        };
    },

    // --------------------------------------------------------
    // EXPORT TO CSV
    // --------------------------------------------------------
    exportToCSV() {
        const events = BookingCarCalendar.state.events;
        const headers = ['ID', 'Title', 'Start', 'End', 'Status'];
        const rows = events.map((event) => [
            event.id,
            event.title,
            event.start,
            event.end,
            event.extendedProps.status,
        ]);

        const csv = [headers, ...rows].map((row) => row.join(',')).join('\n');

        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = `bookings-${new Date().toISOString().split('T')[0]}.csv`;
        link.click();
    },

    // --------------------------------------------------------
    // DESTROY CALENDAR
    // --------------------------------------------------------
    destroy() {
        if (BookingCarCalendar.state.calendar) {
            BookingCarCalendar.state.calendar.destroy();
            BookingCarCalendar.state.calendar = null;
        }
    },

    // --------------------------------------------------------
    // HIGHLIGHT DATE
    // --------------------------------------------------------
    highlightDate(dateStr) {
        if (!BookingCarCalendar.state.calendar) return;

        const dateEl = BookingCarCalendar.state.calendar.getDateDom(new Date(dateStr));
        if (dateEl) {
            dateEl.classList.add('highlighted-date');
        }
    },

    // --------------------------------------------------------
    // CLEAR HIGHLIGHTS
    // --------------------------------------------------------
    clearHighlights() {
        const highlighted = document.querySelectorAll('.highlighted-date');
        highlighted.forEach((el) => el.classList.remove('highlighted-date'));
    },
};
