{{--
    Row action menu: a "Actions" button at the end of a table row that opens a small list.
    window.tsRowMenu(items, lead) returns the cell html; items: [{ cls, attrs, icon, label, tone: 'danger', badge }],
    lead = html shown before the button (e.g. the status switch). The item keeps its own class / data-* so the page's
    existing click handlers (delegated on the class, reading data-id or the closest row) work unchanged.
    Include once per page.
--}}
<style>
    /* Action column: a small button that opens the row's actions */
    .ts-rowmenu-btn { display: inline-flex; height: 2rem; align-items: center; gap: .375rem; border: 1px solid #e5e7eb; border-radius: .5rem; background: #fff; padding: 0 .625rem; font-size: .75rem; font-weight: 600; color: #4b5563; transition: background .15s, border-color .15s; }
    .ts-rowmenu-btn:hover, .ts-rowmenu-btn[aria-expanded="true"] { background: #f9fafb; border-color: #d1d5db; color: #111827; }
    .ts-rowmenu-pop { position: fixed; z-index: 70; min-width: 11.5rem; padding: .25rem; background: #fff; border: 1px solid #e5e7eb; border-radius: .75rem; box-shadow: 0 12px 32px -8px rgb(15 23 42 / .18); }
    .ts-rowmenu-pop.hidden { display: none; }
    .ts-rowmenu-item { display: flex; width: 100%; align-items: center; gap: .625rem; border-radius: .5rem; padding: .5rem .75rem; font-size: .8125rem; font-weight: 500; color: #374151; text-align: left; white-space: nowrap; }
    .ts-rowmenu-item:hover { background: #f3f4f6; }
    .ts-rowmenu-item i { width: 1rem; text-align: center; color: #9ca3af; }
    .ts-rowmenu-item.is-danger { color: #dc2626; }
    .ts-rowmenu-item.is-danger i { color: #ef4444; }
    .ts-rowmenu-item.is-danger:hover { background: #fef2f2; }
    .ts-rowmenu-count { margin-left: auto; border-radius: 9999px; background: #059669; padding: 0 .4rem; font-size: .6875rem; font-weight: 700; line-height: 1.1rem; color: #fff; }
    .dark .ts-rowmenu-btn, .dark .ts-rowmenu-pop { background: #1f2937; border-color: rgb(255 255 255 / .1); color: #e5e7eb; }
    .dark .ts-rowmenu-item { color: #e5e7eb; }
    .dark .ts-rowmenu-item:hover { background: rgb(255 255 255 / .06); }
</style>

<script>
    window.tsRowMenu = function(items, lead) {
        const esc = t => String(t == null ? '' : t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const rows = items.filter(Boolean).map(i => `<button type="button" role="menuitem" class="ts-rowmenu-item ${i.tone === 'danger' ? 'is-danger' : ''} ${i.cls || ''}" ${i.attrs || ''}><i class="fas ${i.icon}"></i><span>${esc(i.label)}</span>${i.badge ? `<span class="ts-rowmenu-count">${esc(i.badge)}</span>` : ''}</button>`).join('');
        return `<div class="flex items-center justify-end gap-3">${lead || ''}<div class="ts-rowmenu"><button type="button" class="ts-rowmenu-btn" aria-haspopup="menu" aria-expanded="false">Actions <i class="fas fa-chevron-down text-[0.625rem]"></i></button><div class="ts-rowmenu-pop hidden" role="menu">${rows}</div></div></div>`;
    };
    (function() {
        if (window.tsRowMenuReady) return;
        window.tsRowMenuReady = true;
        const closeAll = () => document.querySelectorAll('.ts-rowmenu-pop:not(.hidden)').forEach(p => {
            p.classList.add('hidden');
            const b = p.parentNode.querySelector('.ts-rowmenu-btn');
            if (b) b.setAttribute('aria-expanded', 'false');
        });
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.ts-rowmenu-btn');
            if (btn) {
                e.stopPropagation();
                const pop = btn.parentNode.querySelector('.ts-rowmenu-pop'), wasOpen = !pop.classList.contains('hidden');
                closeAll();
                if (wasOpen) return;
                pop.classList.remove('hidden');
                const r = btn.getBoundingClientRect(), w = pop.offsetWidth, h = pop.offsetHeight;
                const top = r.bottom + 6 + h > window.innerHeight ? Math.max(8, r.top - h - 6) : r.bottom + 6;
                pop.style.top = top + 'px';
                pop.style.left = Math.max(8, Math.min(r.right - w, window.innerWidth - w - 8)) + 'px';
                btn.setAttribute('aria-expanded', 'true');
                return;
            }
            if (e.target.closest('.ts-rowmenu-item') || !e.target.closest('.ts-rowmenu')) closeAll();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });
        window.addEventListener('scroll', closeAll, true);
        window.addEventListener('resize', closeAll);
    })();
</script>
