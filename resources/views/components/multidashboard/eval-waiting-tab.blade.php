{{--
    "Waiting Evaluation Vendor" tab on every dashboard's tab bar (same DOM hook as My Activity, see my-activity.blade.php).
    Selecting it hides the tab card's body and shows the panel inside the card, like the other tabs; clicking any other tab undoes that.
    Only rendered for users who may open the Evaluasi Vendor screen. The panel is components/panel/eval-vendor-waiting.
--}}
<style>
    /* Sits inside the tab card like the other tabs: no own border, shadow or title row (the card's tab bar already has them). */
    #evalWaitRoot > [data-dp-root] { border: 0; box-shadow: none; border-radius: 0; background: transparent; }
    #evalWaitRoot > [data-dp-root] > div:first-child { display: none; }
</style>
{{-- The panel engine; the dashboard menu only loads it when the dashboard has a panel tile, and the file ignores a second load. --}}
<script src="{{ asset('assets/js/Dashboard-Panel/dash-panel.js') }}?v={{ file_exists(public_path('assets/js/Dashboard-Panel/dash-panel.js')) ? filemtime(public_path('assets/js/Dashboard-Panel/dash-panel.js')) : time() }}"></script>
<div id="evalWaitRoot" style="display:none">
    <x-panel.eval-vendor-waiting />
</div>

<script>
    (function () {
        const TAB_SEL = 'button[id^="tab-"], button[id^="wh-tab-"]';
        const root = document.getElementById('evalWaitRoot');
        const first = document.querySelector(TAB_SEL);
        if (!root || !first) { if (root) root.remove(); return; }

        const bar = first.parentElement;
        const card = bar.closest('[class*="rounded-"][class*="border"]');
        if (!card || card === document.body || !card.contains(bar)) { root.remove(); return; }
        let header = bar;
        while (header.parentElement && header.parentElement !== card) header = header.parentElement;
        if (header.parentElement !== card) { root.remove(); return; }

        card.appendChild(root);

        const mine = document.createElement('button');
        mine.type = 'button'; mine.id = 'eval-tab-waiting'; mine.className = 'dsh-tab';
        mine.textContent = 'Waiting Evaluation Vendor';
        // Before "My Activity" (which stays last) when that tab is already in the bar; otherwise at the end.
        const activityTab = bar.querySelector('#my-tab-activity');
        if (activityTab) bar.insertBefore(mine, activityTab); else bar.appendChild(mine);

        let hidden = [];
        const hideBody = () => {
            if (hidden.length) return;
            hidden = [...card.children].filter(el => el !== header && el !== root && el.id !== 'myActivityRoot' && el.style.display !== 'none');
            hidden.forEach(el => { el.dataset.evalPrev = el.style.display; el.style.display = 'none'; });
        };
        const showBody = () => {
            hidden.forEach(el => { el.style.display = el.dataset.evalPrev || ''; });
            hidden = [];
        };
        const close = () => { root.style.display = 'none'; mine.className = 'dsh-tab'; showBody(); };

        mine.addEventListener('click', () => {
            bar.querySelectorAll(TAB_SEL + ', #my-tab-activity').forEach(o => { o.className = 'dsh-tab'; });
            window.dispatchEvent(new CustomEvent('my-activity-open', { detail: '' }));
            hideBody();
            root.style.display = '';
            mine.className = 'dsh-tab dsh-tab-on';
        });

        // Any other tab (the dashboard's own or My Activity): undo ours first. Document capture runs before their handlers.
        document.addEventListener('click', e => {
            if (root.style.display === 'none') return;
            const t = e.target.closest(TAB_SEL + ', #my-tab-activity');
            if (t && t !== mine) close();
        }, true);
    })();
</script>
