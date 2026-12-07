// ============================================================
// ga-calendar.js — shared by Booking Car and Voucher Taxi
// Event cards, hover card and the clickable status chips.
// Styles live in the x-ga-styles Blade component.
// ============================================================

const GaCalendar = {

    // statuses: { P: 'Pending', ... } in the order the chips should show
    // getEvents: returns every loaded event, including the filtered-out ones
    create({ legendId, statuses, getEvents, hiddenByDefault = [] }) {
        // phones open on "in progress" (hiddenByDefault statuses are off until switched on in the Filter)
        const hidden = new Set(window.innerWidth < 768 ? hiddenByDefault : []);
        let calendar = null;
        let view = null;
        let tip = null;

        // textContent only: names, routes and purposes are user input
        const el = (tag, className, text) => {
            const node = document.createElement(tag);
            node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        };

        const pad = (n) => String(n).padStart(2, '0');
        const ymd = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        const time = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;

        const timeRange = (event) => {
            if (!event.extendedProps.hasTime || !event.start) return '';
            return event.end ? `${time(event.start)} – ${time(event.end)}` : time(event.start);
        };

        const hideTip = () => {
            tip?.remove();
            tip = null;
        };

        const showTip = (anchor, event) => {
            hideTip();

            const props = event.extendedProps;
            tip = el('div', `ga-cal-tip ga-ev--${props.status}`);

            const head = el('div', 'ga-cal-tip__head');
            head.append(
                el('strong', '', props.docid),
                el('span', 'ga-cal-tip__status', statuses[props.status] ?? props.status)
            );
            tip.append(head);

            [
                ['Requester', props.requesterName],
                ['Date', event.start?.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })],
                ['Time', timeRange(event)],
                ['Route', props.route],
                ['Purpose', props.purpose],
                ['Driver', props.driver],
                ['Vehicle', props.vehicle],
            ].forEach(([label, value]) => {
                if (!value) return;
                const row = el('div', 'ga-cal-tip__row');
                row.append(el('span', '', label), el('span', '', value));
                tip.append(row);
            });

            document.body.append(tip);

            const box = anchor.getBoundingClientRect();
            const left = Math.min(box.left, window.innerWidth - tip.offsetWidth - 8);
            let top = box.bottom + 8;
            if (top + tip.offsetHeight > window.innerHeight) top = box.top - tip.offsetHeight - 8;

            tip.style.left = `${Math.max(8, left)}px`;
            tip.style.top = `${Math.max(8, top)}px`;
        };

        window.addEventListener('scroll', hideTip, true);

        // Counts cover every day currently on screen
        const updateLegend = () => {
            const legend = document.getElementById(legendId);
            const badge = document.getElementById('calendarFilterBadge');
            if (badge) {
                badge.textContent = hidden.size;
                badge.classList.toggle('hidden', hidden.size === 0);
            }
            if (!legend || !view) return;

            // phone day list: count the whole Mon–Sun week shown in the strip, not just one day
            let rangeStart = view.activeStart;
            let rangeEnd = view.activeEnd;
            if (view.type === 'listDay') {
                rangeStart = new Date(view.currentStart.getFullYear(), view.currentStart.getMonth(), view.currentStart.getDate());
                rangeStart.setDate(rangeStart.getDate() - ((rangeStart.getDay() + 6) % 7));
                rangeEnd = new Date(rangeStart.getFullYear(), rangeStart.getMonth(), rangeStart.getDate() + 7);
            }
            const from = ymd(rangeStart);
            const to = ymd(rangeEnd);
            const counts = {};

            getEvents().forEach((event) => {
                const day = String(event.start).slice(0, 10);
                if (day < from || day >= to) return;
                const status = event.extendedProps.status;
                counts[status] = (counts[status] ?? 0) + 1;
            });

            legend.replaceChildren(...Object.entries(statuses).map(([status, label]) => {
                const off = hidden.has(status);
                const chip = el('button', `ga-cal-chip ga-ev--${status}${off ? ' is-off' : ''}`);
                chip.type = 'button';
                chip.title = off ? `Show ${label}` : `Hide ${label}`;
                chip.setAttribute('aria-pressed', String(!off));
                chip.append(el('span', '', label), el('b', '', counts[status] ?? 0));
                chip.addEventListener('click', () => {
                    off ? hidden.delete(status) : hidden.add(status);
                    updateLegend();
                    calendar?.refetchEvents();
                });
                return chip;
            }));
        };

        return {
            updateLegend,

            attach(instance) {
                calendar = instance;

                // phone Filter button: shows/hides the status chips as a dropdown
                const filterBtn = document.getElementById('calendarFilterBtn');
                const legendEl = document.getElementById(legendId);
                filterBtn?.addEventListener('click', () => legendEl?.classList.toggle('is-open'));

                // FullCalendar only re-measures on window resize, so also follow its own
                // width (list panel shown/hidden, sidebar collapsed)
                let width = instance.el.clientWidth;
                new ResizeObserver(() => {
                    if (instance.el.clientWidth === width) return;
                    width = instance.el.clientWidth;
                    requestAnimationFrame(() => instance.updateSize());
                }).observe(instance.el);
            },

            visible(events) {
                return events.filter((event) => !hidden.has(event.extendedProps.status));
            },

            options: {
                fixedWeekCount: false,
                dayMaxEvents:   2,
                eventDisplay:   'block',

                datesSet: (info) => {
                    hideTip();
                    view = info.view;
                    updateLegend();
                },

                eventClassNames: ({ event }) => ['ga-ev', `ga-ev--${event.extendedProps.status}`],

                eventContent: ({ event, view: current }) => {
                    const props = event.extendedProps;
                    const isMonth = current.type === 'dayGridMonth';
                    const body = el('div', 'ga-ev__body');
                    const head = el('div', 'ga-ev__head');

                    head.append(el('span', 'ga-ev__name', props.requesterName || props.docid));

                    const when = isMonth
                        ? (props.hasTime && event.start ? time(event.start) : '')
                        : timeRange(event);
                    if (when) head.append(el('span', 'ga-ev__time', when));

                    body.append(head, el('div', 'ga-ev__route', props.route || props.docid));

                    return { domNodes: [body] };
                },

                eventMouseEnter: ({ el: anchor, event }) => showTip(anchor, event),
                eventMouseLeave: hideTip,
                eventWillUnmount: hideTip,
            },

            hideTip,
        };
    },
};
