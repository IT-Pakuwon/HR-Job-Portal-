// ============================================================
// status-filter-toggle.js — phones: the stacked status cards (All / Draft / On Progress ...)
// collapse behind one "Filter" button that shows the active status + its count.
// Works on top of the existing cards, so every page's own click handler, counts
// and active state keep working. Desktop (>= 768px) is untouched.
//
// Groups: <x-status-filter-cards> (grid has [data-status-group]) and <x-status-card>
// (buttons have [data-sc]; their parent is the group).
// ============================================================
(function () {
    const BP = 768;
    const mobile = () => window.innerWidth < BP;

    const style = document.createElement('style');
    style.textContent = `
        .sfg-bar{display:none}
        @media (max-width:767px){
            .sfg-bar{display:flex;align-items:center;gap:.5rem;width:100%;height:2.5rem;padding:0 .75rem;border:1px solid #e5e7eb;border-radius:.75rem;background:#fff;color:#374151;font-size:.8125rem;font-weight:600;text-align:left}
            .sfg-bar .sfg-label{flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .sfg-bar .sfg-count{padding:0 .5rem;border-radius:9999px;background:var(--color-sky-100,#e0f2fe);color:var(--color-sky-800,#075985);font-size:.75rem;line-height:1.25rem}
            .sfg-bar .sfg-caret{transition:transform .15s}
            .sfg-bar[aria-expanded="true"] .sfg-caret{transform:rotate(180deg)}
            .sfg-closed{display:none!important}
            .sfg-open{margin-top:.5rem}
            .dark .sfg-bar{background:#1e293b;border-color:#334155;color:#e5e7eb}
            .dark .sfg-bar .sfg-count{background:color-mix(in srgb,var(--color-sky-500,#0ea5e9) 30%,transparent);color:#fff}
        }`;
    document.head.append(style);

    const labelOf = (card) => {
        const ps = card.querySelectorAll('p');
        return { label: ps[0]?.textContent.trim() || '', count: ps[ps.length - 1]?.textContent.trim() || '' };
    };

    // the card element currently selected in the group
    const activeCard = (group) => {
        const a = group.querySelector('.status-filter.active');
        if (a) return a;
        // Alpine <x-status-card>: selected one carries the `border-2!` class on its inner box
        const b = [...group.querySelectorAll('[data-sc]')].find((el) => el.firstElementChild?.classList.contains('border-2!'));
        return b || group.firstElementChild;
    };

    function setup(group) {
        if (group.dataset.sfgDone) return;
        group.dataset.sfgDone = '1';

        const bar = document.createElement('button');
        bar.type = 'button';
        bar.className = 'sfg-bar';
        bar.setAttribute('aria-expanded', 'false');
        bar.innerHTML = '<i class="fa-solid fa-filter" style="font-size:.75rem"></i>' +
            '<span class="sfg-label"></span><span class="sfg-count"></span>' +
            '<i class="fa-solid fa-chevron-down sfg-caret" style="font-size:.625rem"></i>';
        group.parentNode.insertBefore(bar, group);

        const refresh = () => {
            const card = activeCard(group);
            if (!card) return;
            const { label, count } = labelOf(card);
            bar.querySelector('.sfg-label').textContent = 'Filter: ' + label;
            bar.querySelector('.sfg-count').textContent = count;
        };

        const apply = (open) => {
            bar.setAttribute('aria-expanded', String(open));
            group.classList.toggle('sfg-closed', !open);
            group.classList.toggle('sfg-open', open);
        };

        apply(false);
        refresh();

        bar.addEventListener('click', () => apply(bar.getAttribute('aria-expanded') !== 'true'));

        // choosing a status closes the list; the page's own handler has already run (or runs next)
        group.addEventListener('click', (e) => {
            if (!mobile() || !e.target.closest('a, button')) return;
            setTimeout(() => { refresh(); apply(false); }, 60);
        });

        // keep label + count in sync when the page updates counts or the active card
        new MutationObserver(refresh).observe(group, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['class'] });

        // rotating / resizing to desktop: show everything again
        window.addEventListener('resize', () => { if (!mobile()) { group.classList.remove('sfg-closed', 'sfg-open'); } else if (bar.getAttribute('aria-expanded') !== 'true') { group.classList.add('sfg-closed'); } });
    }

    function scan() {
        if (!mobile()) return;
        document.querySelectorAll('[data-status-group]').forEach(setup);
        const seen = new Set();
        document.querySelectorAll('[data-sc]').forEach((b) => {
            const g = b.parentElement;
            if (g && !seen.has(g)) { seen.add(g); g.dataset.statusGroup = ''; setup(g); }
        });
    }

    // Alpine renders after DOMContentLoaded, so scan again shortly after
    document.addEventListener('DOMContentLoaded', () => { scan(); setTimeout(scan, 400); });
    window.addEventListener('load', scan);
})();
