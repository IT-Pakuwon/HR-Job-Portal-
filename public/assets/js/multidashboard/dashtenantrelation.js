/* Dashboard Tenant Relation: the "Complaint Log", "Upcoming Event" and "Request On Progress" tabs and their KPI counts.
   The three lists are rendered (hidden) by blocks/dashboard-tenant-relation/tabs.blade.php; this script adds a tab for each to
   the approval panel's tab bar and moves the lists into the same card. Selecting one of ours hides the approval panel's own body
   (filters, list, pager) and shows the list; clicking Waiting Approval / Approval History undoes that and the approval panel's
   own script carries on as before. Same approach as dashlegalleasing.js. */
(function () {
    const TAB_SEL = 'button[id^="tab-"]';
    const refreshMs = () => (window.dashRefreshSeconds || 20) * 1000;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const TD = 'px-3 py-2 align-top text-slate-600 dark:text-slate-300';
    const td = (html, wrap) => '<td class="' + (wrap ? '' : 'whitespace-nowrap ') + TD + '">' + html + '</td>';
    const sub = (v) => (v ? '<div class="text-[0.6875rem] text-slate-400">' + esc(v) + '</div>' : '');
    const pill = (text, tone) => '<span class="tr-pill tr-' + tone + '">' + esc(text) + '</span>';
    const link = (url, text) => '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-md bg-gray-700 px-2 py-1 text-[0.6875rem] font-bold text-white transition-colors hover:bg-gray-800 dark:bg-blue-700 dark:hover:bg-blue-600">' + esc(text) + '</a>';
    const clamp = (v) => '<div class="tr-clamp" title="' + esc(v) + '">' + esc(v || '-') + '</div>';
    // a date with how long it has been waiting; amber after the given number of days
    const age = (date, days, lateAfter) => esc(date || '-')
        + (days == null ? '' : '<div class="mt-1">' + pill(days === 0 ? 'today' : days + ' day' + (days > 1 ? 's' : ''), days > lateAfter ? 'late' : 'ok') + '</div>');

    const ROWS = {
        complaint: (r) => td(link(r.url, r.number) + sub(r.site))
            + td(age(r.date, r.days, 3))
            + td(esc(r.tenant || '-') + sub(r.unit), true)
            + td(esc(r.category || '-'))
            + td(clamp(r.description), true)
            + td(pill(r.status, r.status_id === 'P' ? 'blue' : 'late'))
            + td(r.last
                ? '<div class="font-semibold">' + esc(r.last.label) + '</div>' + (r.last.note ? clamp(r.last.note) : '') + sub(r.last.user + ' · ' + r.last.at)
                : '-', true),

        event: (r) => td(esc(r.from)
                + (!r.specific && r.end !== r.start ? sub(r.start + ' to ' + r.end) : '')
                + '<div class="mt-1">' + (r.ongoing ? pill('Ongoing', 'green') : pill(r.in_days === 1 ? 'tomorrow' : 'in ' + r.in_days + ' days', r.in_days <= 7 ? 'late' : 'ok')) + '</div>')
            + td('<span class="tr-dot" style="background:' + esc(r.color) + '"></span>' + link(r.url, r.title), true)
            + td(esc(r.category || '-'))
            + td(esc(r.location || '-'), true)
            + td(esc(r.tenant || '-'), true)
            + td(esc(r.created_by || '-')),

        request: (r) => td(link(r.url, r.number) + sub(r.type + (r.site ? ' · ' + r.site : '')))
            + td(age(r.date, r.days, 3))
            + td(esc(r.tenant || '-') + sub(r.unit), true)
            + td(esc(r.requester || '-'), true)
            + td(clamp(r.description), true)
            + td(esc(r.start || '-') + (r.end && r.end !== r.start ? sub('to ' + r.end) : ''))
            + td(esc(r.waiting || '-'), true),
    };

    function loadSummary() {
        if (!window.trSummaryUrl) return;
        fetch(window.trSummaryUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
            .then((res) => {
                Object.entries(res.data || {}).forEach(([key, n]) => {
                    document.querySelectorAll('[data-tr-count="' + key + '"]').forEach((e) => {
                        e.textContent = n == null ? '-' : n;
                        e.classList.toggle('dsh-has', n > 0);
                    });
                });
            })
            .catch(() => {});
    }

    function setup() {
        const first = document.getElementById('tab-waiting');
        const sections = [...document.querySelectorAll('.tr-sec')];
        if (!first || !sections.length) return;

        const bar = first.parentElement;
        const header = bar.parentElement;
        const card = header && header.parentElement;
        if (!card || card === document.body) return;

        const mine = [];
        const state = {};

        sections.forEach((sec) => {
            const key = sec.dataset.trKey;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.id = 'tab-' + key;
            btn.className = 'dsh-tab';
            btn.textContent = sec.dataset.label;
            bar.appendChild(btn);
            card.appendChild(sec);
            mine.push({ key, btn, sec });
            state[key] = { page: 1, timer: null, req: 0 };
        });

        const el = (sec, name) => sec.querySelector('[data-tr="' + name + '"]');
        const bodyParts = () => [...card.children].filter((c) => c !== header && !c.classList.contains('tr-sec') && c.id !== 'myActivityRoot');

        function load(key) {
            const { sec } = mine.find((x) => x.key === key);
            const st = state[key];
            const params = new URLSearchParams({
                page: st.page,
                per_page: el(sec, 'size').value,
                search: el(sec, 'search').value.trim(),
                type: el(sec, 'type').value,
            });
            const myReq = ++st.req;

            return fetch(sec.dataset.url + '?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                credentials: 'same-origin',
            })
                .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
                .then((res) => {
                    if (myReq !== st.req) return; // a newer request is already on its way
                    // the list got shorter than the page being shown
                    if (st.page > res.last_page) { st.page = res.last_page; load(key); return; }
                    const rows = res.data || [];
                    el(sec, 'rows').innerHTML = rows.map((r) => '<tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/30">' + ROWS[key](r) + '</tr>').join('');
                    el(sec, 'empty').classList.toggle('hidden', rows.length > 0);
                    el(sec, 'info').textContent = 'Showing ' + res.from + ' to ' + res.to + ' of ' + res.total + ' entries';
                    el(sec, 'prev').disabled = res.page <= 1;
                    el(sec, 'next').disabled = res.page >= res.last_page;
                })
                .catch((status) => {
                    if (myReq !== st.req) return;
                    el(sec, 'info').textContent = status === 403 ? 'You do not have access to this list' : 'Could not load the list';
                });
        }

        function open(key) {
            const st = state[key];
            bar.querySelectorAll(TAB_SEL).forEach((b) => { b.className = 'dsh-tab'; });
            mine.forEach((x) => {
                if (x.key === key) x.btn.className = 'dsh-tab dsh-tab-on';
                x.sec.hidden = x.key !== key;
                clearInterval(state[x.key].timer);
            });
            bodyParts().forEach((c) => c.setAttribute('data-tr-hide', ''));
            load(key);
            // keep the open list fresh; not while the mouse is on a row, so a click never lands on a redrawn list
            const body = el(mine.find((x) => x.key === key).sec, 'rows');
            st.timer = setInterval(() => { if (!document.hidden && !body.matches(':hover')) load(key); }, refreshMs());
        }

        function close() {
            mine.forEach((x) => { x.sec.hidden = true; x.btn.className = 'dsh-tab'; clearInterval(state[x.key].timer); });
            card.querySelectorAll('[data-tr-hide]').forEach((c) => c.removeAttribute('data-tr-hide'));
        }

        mine.forEach((x) => {
            x.btn.addEventListener('click', () => open(x.key));

            let t = null;
            const reset = () => { state[x.key].page = 1; load(x.key); };
            el(x.sec, 'search').addEventListener('input', () => { clearTimeout(t); t = setTimeout(reset, 300); });
            el(x.sec, 'type').addEventListener('change', reset);
            el(x.sec, 'size').addEventListener('change', reset);
            el(x.sec, 'prev').addEventListener('click', () => { if (state[x.key].page > 1) { state[x.key].page--; load(x.key); } });
            el(x.sec, 'next').addEventListener('click', () => { state[x.key].page++; load(x.key); });
        });

        // back on this tab: reload the open list (its search, filter and page are kept)
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) return;
            const shown = mine.find((x) => !x.sec.hidden);
            if (shown) load(shown.key);
        });

        // Delegated + capture, so it runs before the approval panel's own click handler (which then reloads its list as usual).
        bar.addEventListener('click', (e) => {
            // my-tab-*: the My Activity tab added by my-activity.blade.php
            const t = e.target.closest(TAB_SEL + ', button[id^="my-tab-"]');
            if (!t || mine.some((x) => x.btn === t)) return;
            close();
        }, true);

        document.addEventListener('click', (e) => {
            // KPI card -> the tab it counts
            const kpi = e.target.closest('[data-open-tr-tab]');
            if (kpi) { document.getElementById('tab-' + kpi.dataset.openTrTab)?.click(); return; }
            // the refresh button on the approval panel refreshes the counts and the open list too
            if (!e.target.closest('#refreshApproval')) return;
            loadSummary();
            const shown = mine.find((x) => !x.sec.hidden);
            if (shown) load(shown.key);
        });
    }

    // Run right now, not on DOMContentLoaded: the approval panel and the lists are already above this script, and the My Activity
    // tab (added by a later script) must come after ours in the tab bar.
    setup();
    loadSummary();
    setInterval(() => { if (!document.hidden) loadSummary(); }, refreshMs());
    document.addEventListener('visibilitychange', () => { if (!document.hidden) loadSummary(); });
})();
