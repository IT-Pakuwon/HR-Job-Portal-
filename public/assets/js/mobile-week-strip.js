// ============================================================
// mobile-week-strip.js — shared phone/PWA calendar layout
// A Mon–Sun strip on top (today red, selected day highlighted, dot on days
// with items) and the selected day's items as cards below (FullCalendar
// listDay). Tapping the month title toggles a month grid.
//
// const strip = MobileWeekStrip.create({ el, getDays, fetchDays });
// new FullCalendar.Calendar(el, { ...(strip ? strip.options : desktopOptions), ... });
// strip?.attach(calendar);
//
// create() returns null on desktop (>= 768px) so callers keep their own options.
//   anchor:             optional element to insert the strip before (default el)
//   getDays():          Set/array of 'YYYY-MM-DD' that have items (all loaded events)
//   fetchDays(from,to): optional Promise of the same, for pages that load by range
// ============================================================

const MobileWeekStrip = {

    isMobile: () => window.innerWidth < 768,

    ymd(d) {
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    },

    injectStyle() {
        if (document.getElementById('mwsStyle')) return;
        const style = document.createElement('style');
        style.id = 'mwsStyle';
        style.textContent = `
            .mws{margin-bottom:12px;padding:10px 8px;border-radius:16px;background:#fff;box-shadow:0 1px 6px rgba(15,23,42,.08)}
            .mws__head{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
            .mws__head button{border:0;background:none;color:#6b7280;font-size:20px;width:36px;height:32px;border-radius:999px}
            .mws__head button:active{background:#f3f4f6}
            .mws .mws__title{font-size:.9375rem;font-weight:700;color:#111827;width:auto}
            .mws__row{display:grid;grid-template-columns:repeat(7,1fr);text-align:center}
            .mws-day{border:0;background:none;display:flex;flex-direction:column;align-items:center;gap:3px;padding:2px 0}
            .mws-day small{font-size:.6875rem;color:#6b7280}
            .mws-day b{width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:12px;font-size:1rem;font-weight:400;color:#1f2937}
            .mws-day.is-today b{color:#ef4444;font-weight:700}
            .mws-day.is-sel b{background:var(--color-sky-100,#e0f2fe);color:var(--color-sky-800,#075985);font-weight:700}
            .mws-day i{width:5px;height:5px;border-radius:50%;background:transparent}
            .mws-day.has i{background:var(--color-sky-600,#0284c7)}
            .mws__foot{display:flex;justify-content:space-between;align-items:center;margin-top:6px;padding:0 6px;font-size:.75rem;color:#6b7280}
            .mws__foot button{border:0;background:none;color:var(--color-sky-600,#0284c7);font-weight:700;font-size:.75rem}
            .dark .mws{background:#1e293b}.dark .mws-day b{color:#e5e7eb}.dark .mws .mws__title{color:#fff}
            .dark .mws-day.is-sel b{background:color-mix(in srgb,var(--color-sky-500,#0ea5e9) 30%,transparent);color:#fff}
            .dark .mws-day small,.dark .mws__foot,.dark .mws__head button{color:#94a3b8}
            .dark .mws__foot button{color:var(--color-sky-400,#38bdf8)}
            .dark .mws-day.has i{background:var(--color-sky-400,#38bdf8)}
            .dark .mws-day.is-today b{color:#f87171}
            .dark .mws__head button:active{background:rgba(255,255,255,.08)}
            .dark .fc .fc-list-empty{color:#64748b}
            /* day list as cards */
            .fc .fc-list{border:0;background:none}
            .fc .fc-list-table,.fc .fc-list-table tbody{display:block;width:100%;border:0}
            .fc .fc-list-table tr.fc-list-day{display:none}
            .fc .fc-list-table tr.fc-list-event{display:flex;align-items:center;gap:10px;width:100%;box-sizing:border-box;margin:0 0 8px;padding:12px 14px;border-radius:14px;background:#fff;box-shadow:0 1px 4px rgba(15,23,42,.07);border-left:4px solid var(--fc-event-border-color,var(--color-sky-600,#0284c7));cursor:pointer}
            .fc .fc-list-table tr.fc-list-event:active{transform:scale(.985)}
            .fc .fc-list-table tr.fc-list-event td{display:block;border:0;padding:0;background:none}
            .fc .fc-list-table .fc-list-event-graphic{display:none}
            .fc .fc-list-table .fc-list-event-time{flex:0 0 auto;min-width:84px;font-size:.75rem;font-weight:600;color:#6b7280;white-space:normal}
            .fc .fc-list-table .fc-list-event-title{flex:1 1 auto;min-width:0;font-size:.8125rem;font-weight:700;color:#111827;text-transform:uppercase;letter-spacing:.01em;overflow-wrap:anywhere}
            .fc .fc-list-table .fc-list-event-title a{color:inherit;text-decoration:none}
            .fc .fc-list-table tr.fc-list-event:hover td{background:none}
            .dark .fc .fc-list-table tr.fc-list-event{background:#1e293b;box-shadow:none}
            .dark .fc .fc-list-table .fc-list-event-time{color:#94a3b8}
            .dark .fc .fc-list-table .fc-list-event-title{color:#f1f5f9}`;
        document.head.append(style);
    },

    create({ el, anchor, getDays, fetchDays } = {}) {
        if (!el || !MobileWeekStrip.isMobile()) return null;
        MobileWeekStrip.injectStyle();

        const ymd = MobileWeekStrip.ymd;
        let calendar = null;
        let selected = new Date();
        let remoteDays = new Set();
        let fetchedFor = '';

        const strip = document.createElement('div');
        strip.className = 'mws';
        strip.innerHTML = `
            <div class="mws__head">
                <button type="button" data-mws="prev" aria-label="Previous week">‹</button>
                <button type="button" data-mws="month" class="mws__title"></button>
                <button type="button" data-mws="next" aria-label="Next week">›</button>
            </div>
            <div class="mws__row"></div>
            <div class="mws__foot"><span></span><button type="button" data-mws="today">Today</button></div>`;
        // Phones don't need the outer card around the calendar: drop the first bordered /
        // shadowed ancestor's chrome (and the padding of the wrappers inside it)
        for (let p = el.parentElement, i = 0; p && i < 5; p = p.parentElement, i++) {
            const cs = getComputedStyle(p);
            const carded = parseFloat(cs.borderTopWidth) > 0 || cs.boxShadow !== 'none';
            p.style.padding = '0';
            if (carded) {
                p.style.border = '0';
                p.style.boxShadow = 'none';
                p.style.background = 'transparent';
                p.style.borderRadius = '0';
                p.style.overflow = 'visible';
                break;
            }
        }

        const host = anchor || el; // anchor: element to insert the strip before (defaults to el)
        host.parentNode.insertBefore(strip, host);

        const weekStart = () => {
            const s = new Date(selected.getFullYear(), selected.getMonth(), selected.getDate());
            s.setDate(s.getDate() - ((s.getDay() + 6) % 7)); // Monday first
            return s;
        };

        const render = () => {
            const start = weekStart();
            const days = new Set([...(getDays ? getDays() : []), ...remoteDays]);
            const today = ymd(new Date());
            const sel = ymd(selected);
            const labels = ['M', 'Tu', 'W', 'Th', 'F', 'Sa', 'Su'];

            strip.querySelector('.mws__title').textContent =
                selected.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
            strip.querySelector('.mws__foot span').textContent =
                selected.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            strip.querySelector('.mws__row').innerHTML = labels.map((l, i) => {
                const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
                const k = ymd(d);
                const cls = ['mws-day', k === today ? 'is-today' : '', k === sel ? 'is-sel' : '', days.has(k) ? 'has' : '']
                    .filter(Boolean).join(' ');
                return `<button type="button" class="${cls}" data-date="${k}"><small>${l}</small><b>${d.getDate()}</b><i></i></button>`;
            }).join('');

            // range-loaded pages: fetch this week's days once per week for the dots
            if (fetchDays) {
                const from = ymd(start);
                if (from !== fetchedFor) {
                    fetchedFor = from;
                    const to = new Date(start.getFullYear(), start.getMonth(), start.getDate() + 7);
                    Promise.resolve(fetchDays(from, ymd(to)))
                        .then((set) => { remoteDays = new Set(set || []); render(); })
                        .catch(() => {});
                }
            }
        };

        strip.addEventListener('click', (e) => {
            if (!calendar) return;
            const day = e.target.closest('.mws-day');
            const act = e.target.closest('[data-mws]')?.dataset.mws;
            if (day) {
                selected = new Date(day.dataset.date + 'T00:00:00');
                calendar.changeView('listDay', selected);
            } else if (act === 'prev' || act === 'next') {
                selected = new Date(selected.getFullYear(), selected.getMonth(), selected.getDate() + (act === 'next' ? 7 : -7));
                calendar.gotoDate(selected);
            } else if (act === 'today') {
                selected = new Date();
                calendar.changeView('listDay', selected);
            } else if (act === 'month') {
                calendar.changeView(calendar.view.type === 'dayGridMonth' ? 'listDay' : 'dayGridMonth', selected);
            }
        });

        return {
            el: strip,
            options: {
                initialView:     'listDay',
                initialDate:     new Date(),
                headerToolbar:   false,
                noEventsContent: 'Nothing scheduled this day',
            },
            attach(instance) {
                calendar = instance;
                calendar.on('datesSet', (info) => {
                    if (info.view.type === 'listDay') selected = info.view.currentStart;
                    render();
                });
                render();
            },
            refresh: render,
        };
    },
};

// ============================================================
// MobileListSheet — on phones the "Listing" button opens the request list as a
// full-screen sheet (with a Close button) instead of toggling a panel far down
// the page. Desktop (>= 1024px) keeps the plain show/hide toggle.
// ============================================================
const MobileListSheet = {
    bind(btn, panel) {
        if (!btn || !panel) return;
        const mobile = () => window.innerWidth < 1024;
        const SHEET = ['fixed', 'inset-0', 'm-0', 'rounded-none', 'overflow-y-auto'];

        // while open, the panel moves to <body> so no transformed/overflow parent can clip it
        const holder = document.createComment('list-sheet');

        const close = () => {
            if (holder.parentNode) holder.replaceWith(panel);
            panel.classList.remove(...SHEET);
            panel.classList.add('overflow-hidden');
            panel.style.zIndex = '';
            panel.style.paddingBottom = '';
            panel.querySelector('[data-sheet-close]')?.remove();
            if (mobile()) panel.classList.add('hidden');
            document.body.style.overflow = '';
        };

        const open = () => {
            panel.before(holder);
            document.body.append(panel);
            panel.classList.remove('hidden', 'overflow-hidden');
            panel.classList.add(...SHEET);
            panel.style.zIndex = '2000';
            panel.style.background = panel.style.background || '';
            panel.style.paddingBottom = 'env(safe-area-inset-bottom, 0)';
            document.body.style.overflow = 'hidden';

            const bar = document.createElement('button');
            bar.type = 'button';
            bar.dataset.sheetClose = '1';
            bar.className = 'sticky top-0 z-10 flex w-full items-center gap-2 border-b border-gray-100 bg-white px-4 py-3 text-sm font-semibold text-gray-700 dark:border-white/10 dark:bg-[#0f172a] dark:text-gray-200';
            bar.innerHTML = '<span style="font-size:18px;line-height:1">‹</span> Back to calendar';
            bar.addEventListener('click', close);
            panel.prepend(bar);
        };

        if (mobile()) panel.classList.add('hidden'); // phones: closed until the button is tapped

        btn.addEventListener('click', () => {
            if (!mobile()) { panel.classList.toggle('hidden'); return; }
            panel.classList.contains('fixed') ? close() : open();
        });
    },
};
