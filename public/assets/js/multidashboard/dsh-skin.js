// Dashboard skin (styles: components/multidashboard/_dsh-skin.blade.php). Adds on top of what the dashboards' own scripts draw:
// KPI tile icons / click-to-open-tab / count-up, a sliding tab marker, and for the approval lists a document-type badge,
// waiting-age labels and age groups. It only decorates the page, and every step is safe to run again.
(function () {
    const LISTS = '#dashboardCardList, #whCardList, #approvalCardList';
    const TABS = 'button[id^="tab-"], button[id^="wh-tab-"], button[id^="my-tab-"]';

    // KPI number id => the tab it counts (cards that already open a tab carry data-open-tab / data-open-approval-tab)
    const KPI_TAB = {
        waitingApprovalCount: 'tab-approval', approvalCount: 'tab-approval', approvalHistoryCount: 'tab-approval-history',
        approvedTodayCount: 'tab-approval-history', openTicketCount: 'tab-ticket', openBeritaAcaraCount: 'tab-berita-acara',
        poCount: 'tab-po', issueCount: 'tab-issue', imBudgetCount: 'tab-imbudget', expiredCount: 'tab-expired',
        waitingSettlementCount: 'tab-waiting-settlement', rfcaPurchaseFrCount: 'tab-rfca-purchase-fr',
        calrPurchaseFrCount: 'tab-calr-purchase-fr', rfpNonPurchWaitingCount: 'tab-rfp-nonpurch-waiting',
        calrNonPurchWaitingCount: 'tab-calr-nonpurch-waiting', rfcaPurchaseTpCount: 'tab-rfca-purchase-tp',
        calrPurchaseTpCount: 'tab-calr-purchase-tp', rfpNonPurchFrDoneCount: 'tab-rfp-nonpurch-fr-done',
        calrNonPurchFrDoneCount: 'tab-calr-nonpurch-fr-done', voucherTaxiCount: 'tab-voucher-taxi', bookingCarCount: 'tab-booking-car',
        freeParkingCount: 'tab-parking', prfCount: 'tab-prf', applicantCount: 'tab-applicant', selfRegisterCount: 'tab-self-register',
        csDraftCount: 'tab-cs', csOnProgressCount: 'tab-cs', poUnsendCount: 'tab-po-unsend', budgetCount: 'tab-budget',
        workOrderCount: 'tab-workorder',
        whWaitingApprovalCount: 'wh-tab-approval', whSppbOnProgressCount: 'wh-tab-sppb', whPoSolomonCount: 'wh-tab-po-solomon',
        whGrnSolomonCount: 'wh-tab-grn-solomon', whIssueSolomonCount: 'wh-tab-issue-solomon',
    };

    const svg = d => `<svg viewBox="0 0 24 24">${d}</svg>`;
    // first match on the card's label wins
    const ICONS = [
        [/more than|expired/i, '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.01"/>'],
        [/approved|history/i, '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        [/waiting (approval|for your approval)/i, '<circle cx="12" cy="12" r="9"/><path d="M9 12l2 2 4-4"/>'],
        [/taxi|voucher/i, '<path d="M4 8a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 000 4v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2a2 2 0 000-4z"/>'],
        [/car\b/i, '<path d="M5 16v-5l2-5h10l2 5v5M3 16h18M7 19v-3M17 19v-3M5 11h14"/>'],
        [/parking/i, '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M10 16V8h3a2.5 2.5 0 010 5h-3"/>'],
        [/applicant|prf/i, '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-5 8-5s6.500 1 8 5"/>'],
        [/settlement|budget|rfca|calr|rfp/i, '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>'],
        [/ticket|complaint/i, '<path d="M4 5h16v11H9l-5 4z"/>'],
        [/access/i, '<circle cx="8" cy="14" r="4"/><path d="M11 11l8-8M16 6l3 3"/>'],
        [/recommend/i, '<path d="M9 18h6M10 21h4M12 3a6 6 0 00-4 10c1 1 1 2 1 2h6s0-1 1-2a6 6 0 00-4-10z"/>'],
        [/event/i, '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>'],
        [/\bpo\b|\bcs\b|issue|grn|sppb|mapping/i, '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>'],
        [/work order|request|progress/i, '<path d="M9 4h6v3H9zM7 5H5v15h14V5h-2M9 12h6M9 16h4"/>'],
        [/./, '<path d="M7 3h7l4 4v14H7zM14 3v4h4M10 13h5M10 17h5"/>'],
    ];

    const tabTarget = card => {
        if (card.dataset.openApprovalTab) return 'tab-' + card.dataset.openApprovalTab;
        if (card.dataset.openTab) return 'tab-' + card.dataset.openTab;
        if (card.dataset.openTrTab) return 'tab-' + card.dataset.openTrTab;
        const n = card.querySelector('.dsh-kpi-n[id]');
        return n ? KPI_TAB[n.id] : null;
    };

    function countUp(el) {
        if (!el || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const watch = new MutationObserver(() => {
            const text = el.textContent.trim();
            if (!/^\d+$/.test(text) || text === '0') return;
            watch.disconnect(); // only the first time the number arrives
            const target = Number(text), start = performance.now();
            let mine = el.textContent = '0';
            requestAnimationFrame(function step(now) {
                if (el.textContent !== mine) return; // the dashboard wrote a newer number
                const p = Math.min(1, Math.max(0, (now - start) / 600));
                el.textContent = mine = String(Math.round(target * (1 - Math.pow(1 - p, 3))));
                if (p < 1) requestAnimationFrame(step);
            });
        });
        watch.observe(el, { childList: true, characterData: true, subtree: true });
    }

    function tiles() {
        const taken = new Set();
        document.querySelectorAll('.dsh-kpis .dsh-kpi').forEach(card => {
            const target = tabTarget(card);
            if (!card.dataset.dshTile) {
                card.dataset.dshTile = '1';
                const label = card.querySelector('.dsh-kpi-l')?.textContent.trim() || '';
                card.insertAdjacentHTML('afterbegin', `<span class="dsh-ico" aria-hidden="true">${svg(ICONS.find(i => i[0].test(label))[1])}</span>`);
                countUp(card.querySelector('.dsh-kpi-n'));

                // plain cards become buttons for their tab
                if (card.classList.contains('dsh-kpi-static') && target && document.getElementById(target)) {
                    card.classList.remove('dsh-kpi-static');
                    card.setAttribute('role', 'button');
                    card.tabIndex = 0;
                    const open = () => document.getElementById(target)?.click();
                    card.addEventListener('click', open);
                    card.addEventListener('keydown', e => {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); }
                    });
                }
            }
            // highlight the first card of the tab that is showing
            const on = !!target && !taken.has(target) && !!document.getElementById(target)?.classList.contains('dsh-tab-on');
            if (on) taken.add(target);
            card.classList.toggle('dsh-kpi-on', on);
        });
    }

    function stripEmoji(el) {
        const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        for (let node = walk.nextNode(); node; node = walk.nextNode()) {
            const clean = node.nodeValue.replace(/[\p{Extended_Pictographic}️]\s*/gu, '');
            if (clean !== node.nodeValue) node.nodeValue = clean;
        }
    }

    function moveMark(bar) {
        const mark = bar.querySelector(':scope > .dsh-mark');
        if (!mark) return;
        const on = bar.querySelector(':scope > .dsh-tab-on');
        const width = on ? on.offsetWidth + 'px' : '0px';
        const height = on ? on.offsetHeight + 1 + 'px' : '0px'; // +1 covers the bar's baseline under the active tab
        const move = on ? `translate(${on.offsetLeft}px, ${on.offsetTop}px)` : mark.style.transform;
        if (mark.style.height !== height) mark.style.height = height;
        // switching tabs: the tab first stretches across both labels, then snaps onto the new one (liquid slide),
        // and the panel content slides in from the side the new tab is on
        const prev = bar._dshPrev;
        if (on && prev && prev.el !== on && prev.el.isConnected && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const from = Math.min(prev.left, on.offsetLeft);
            const to = Math.max(prev.left + prev.width, on.offsetLeft + on.offsetWidth);
            mark.style.transform = `translate(${from}px, ${on.offsetTop}px)`;
            mark.style.width = to - from + 'px';
            document.documentElement.style.setProperty('--dsh-dir', on.offsetLeft > prev.left ? 1 : -1);
            clearTimeout(bar._dshT);
            bar._dshT = setTimeout(() => moveMark(bar), 150);
        } else {
            if (mark.style.width !== width) mark.style.width = width;
            if (mark.style.transform !== move) mark.style.transform = move;
        }
        if (on && !(prev && prev.el === on)) bar._dshPrev = { el: on, left: on.offsetLeft, width: on.offsetWidth };
    }

    const resized = new ResizeObserver(list => list.forEach(e => moveMark(e.target.closest('.dsh-tabbar'))));

    function tabs() {
        document.querySelectorAll(TABS).forEach(stripEmoji);
        document.querySelectorAll('button[id*="penAll"]').forEach(stripEmoji);
        document.querySelectorAll('.dsh-tabbar').forEach(bar => {
            if (!bar.querySelector(':scope > .dsh-mark')) {
                bar.insertAdjacentHTML('beforeend', '<i class="dsh-mark" aria-hidden="true"></i>');
                resized.observe(bar); // also fires when a hidden panel is opened
            }
            // the card behind the tabs goes transparent so only the tab itself is coloured; its body keeps the white card look
            const head = bar.closest('[class*="border-b"]');
            if (head && head.parentElement && !head.classList.contains('dsh-fold-head')) {
                head.classList.add('dsh-fold-head');
                head.parentElement.classList.add('dsh-fold');
            }
            bar.querySelectorAll(':scope > button').forEach(b => {
                if (!b.dataset.dshSized) { b.dataset.dshSized = '1'; resized.observe(b); }
            });
            moveMark(bar);
        });
    }

    function parseDate(text) {
        const dmy = text.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/);
        if (dmy) return new Date(+dmy[3], dmy[2] - 1, +dmy[1]);
        if (!/\d{4}/.test(text)) return null;
        const d = new Date(/^\d{4}-\d{2}-\d{2}$/.test(text) ? text + 'T00:00:00' : text.replace(/^(\d{4}-\d{2}-\d{2}) /, '$1T'));
        return isNaN(d) ? null : d;
    }

    const midnight = d => new Date(d.getFullYear(), d.getMonth(), d.getDate());
    const docType = text => (text.trim().match(/^[A-Za-z]{1,4}/) || ['DOC'])[0].toUpperCase();
    const GROUPS = [['Over 7 days', d => d > 7], ['3 to 7 days', d => d >= 3 && d <= 7], ['0 to 2 days', d => d !== null && d <= 2], ['No date', d => d === null]];

    function rows(list) {
        list.querySelectorAll('table:not([data-dsh])').forEach(table => {
            table.dataset.dsh = '1';
            const body = table.tBodies[0];
            if (!body) return;
            // "Document" column (type name, e.g. CS = Budget) right after Doc ID
            const idHead = table.querySelector('th[data-sort="docid"]');
            if (idHead && idHead.cellIndex === 0) {
                const th = document.createElement('th');
                th.className = idHead.className;
                th.textContent = 'Document';
                idHead.after(th);
                const names = window.DOCTYPE_NAMES || {};
                [...body.rows].forEach(tr => {
                    const code = (tr.cells[0]?.textContent.trim().match(/^[A-Za-z]+/) || [''])[0].toUpperCase();
                    const td = document.createElement('td');
                    td.className = 'whitespace-nowrap px-3 py-2 align-top text-slate-600 dark:text-slate-300';
                    td.textContent = names[code] || '-';
                    tr.cells[0].after(td);
                });
            }
            const heads = [...table.querySelectorAll('th')];
            const dateHead = heads.find(th => th.dataset.sort === 'date');
            const waiting = !!dateHead && dateHead.textContent.includes('Since');
            const sorted = heads.some(th => /[▲▼]/.test(th.textContent));

            const aged = [...body.rows].map(tr => {
                const cell = dateHead && tr.cells[dateHead.cellIndex];
                const raw = cell ? cell.textContent.trim() : '';
                const date = parseDate(raw);
                if (!date) return { tr, days: null };
                const days = Math.max(0, Math.round((midnight(new Date()) - midnight(date)) / 86400000));
                cell.title = raw;
                if (waiting) {
                    const chip = document.createElement('span');
                    chip.className = days > 7 ? 'dsh-chip dsh-old' : 'dsh-chip';
                    chip.textContent = days === 0 ? 'Today' : days + (days === 1 ? ' day ago' : ' days ago');
                    cell.replaceChildren(chip);
                } else {
                    cell.textContent = date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                }
                return { tr, days };
            });

            // age groups, oldest first, within the page shown; a column the user sorted by stays in that order
            if (!waiting || sorted) return;
            GROUPS.forEach(([name, test]) => {
                const mine = aged.filter(r => test(r.days));
                if (!mine.length) return;
                const head = document.createElement('tr');
                head.className = 'dsh-group';
                head.innerHTML = `<td colspan="${heads.length}">${name}</td>`;
                body.append(head, ...mine.map(r => r.tr));
            });
        });

        // cards of the other tabs: the emoji box shows the document type when the title is a document number
        list.querySelectorAll(':scope > a, :scope > div:not(.overflow-x-auto)').forEach(card => {
            if (card.dataset.dsh) return;
            card.dataset.dsh = '1';
            const box = card.firstElementChild;
            const type = card.querySelector('span.font-semibold')?.textContent.trim().match(/^[A-Z]{2,4}(?=[-/.\d])/);
            if (box && type) { box.textContent = type[0]; box.classList.add('dsh-mono'); }
        });
    }

    function decorate() {
        document.querySelectorAll(LISTS).forEach(list => {
            const panel = list.parentElement?.parentElement;
            if (panel) panel.classList.toggle('dsh-panel', true);
            rows(list);
        });
        document.querySelectorAll('#myActivityRoot tr:is(.ma-r-doc, .ma-r-msg)').forEach(tr => {
            const id = tr.querySelector('.dsh-id, td:first-child a, td:first-child span')?.textContent || '';
            const mono = docType(id);
            if (id && tr.dataset.mono !== mono) tr.dataset.mono = mono;
        });
        plainSelects();
        tabs();
        tiles();
    }

    // the Doctype / Status filters are plain selects, like Show / Entries beside them (Select2's list used to linger behind the table)
    function plainSelects() {
        if (!window.jQuery || !jQuery.fn.select2) return;
        ['approvalDoctype', 'dashboardFilter', 'statusFilter', 'whDoctypeFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el && el.classList.contains('select2-hidden-accessible')) jQuery(el).select2('destroy');
        });
    }

    // a click anywhere on an approval row opens its document, like clicking the number
    document.addEventListener('click', e => {
        const tr = e.target.closest(':is(#dashboardCardList, #whCardList, #approvalCardList) tbody tr:not(.dsh-group)');
        if (!tr || e.target.closest('a, button, input, select, label') || String(window.getSelection())) return;
        tr.cells[0]?.querySelector('a')?.click();
    });

    let queued = false;
    const schedule = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; decorate(); });
    };

    function start() {
        decorate();
        new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
