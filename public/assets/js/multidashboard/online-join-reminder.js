(function () {
    'use strict';

    // Popup "Your online training starts soon" — only in the 30 minutes before
    // an approved ONLINE registration starts. Shown once per training per
    // browser session (either button counts as seen); the link also stays in
    // the registration's detail popup.
    if (window.__onlineJoinReminderLoaded) return;
    window.__onlineJoinReminderLoaded = true;

    var POLL_MS = 60 * 1000;

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function seenKey(row) {
        return 'onlineJoinSeen:' + row.eid;
    }

    function wasSeen(row) {
        try { return sessionStorage.getItem(seenKey(row)) === '1'; } catch (e) { return false; }
    }

    function markSeen(row) {
        try { sessionStorage.setItem(seenKey(row), '1'); } catch (e) {}
    }

    function safeUrl(u) {
        return /^https?:\/\//i.test(u) ? u : '';
    }

    var stylesInjected = false;
    function injectStyles() {
        if (stylesInjected || document.getElementById('onlineJoinStyles')) return;
        stylesInjected = true;

        var style = document.createElement('style');
        style.id = 'onlineJoinStyles';
        style.textContent = [
            '.onlineJoin-popup{width:420px!important;max-width:calc(100vw - 32px)!important;padding:0!important;border-radius:16px!important;}',
            '.onlineJoin-popup .swal2-html-container{margin:0!important;padding:28px 28px 18px!important;text-align:center;}',
            '.onlineJoin-popup .swal2-actions{flex-direction:column;width:100%;gap:8px;margin:0!important;padding:16px 24px 20px!important;border-top:1px solid #f0f1f3;background:#fafafa;border-radius:0 0 16px 16px;}',
            '.onlineJoin-icon{width:64px;height:64px;margin:0 auto 14px;border-radius:18px;background:linear-gradient(135deg,#38bdf8,#0284c7);display:flex;align-items:center;justify-content:center;font-size:1.875rem;box-shadow:0 8px 20px rgba(2,132,199,.35);}',
            '.onlineJoin-title{font-size:1.125rem;font-weight:700;color:#111827;margin:0 0 6px;}',
            '.onlineJoin-text{font-size:0.8125rem;color:#6b7280;margin:0 0 18px;line-height:1.5;}',
            '.onlineJoin-card{padding:12px 14px;border-radius:12px;background:#f0f9ff;border:1px solid #bae6fd;}',
            '.onlineJoin-name{font-size:0.84375rem;font-weight:600;color:#075985;line-height:1.4;}',
            '.onlineJoin-meta{font-size:0.71875rem;color:#0369a1;margin-top:2px;}',
            '.onlineJoin-badge{display:inline-block;margin-top:8px;padding:2px 10px;border-radius:999px;background:#111827;color:#fff;font-size:0.6875rem;font-weight:600;}',
            '.onlineJoin-confirm{background:#111827!important;color:#fff!important;border:none!important;padding:11px 0!important;width:100%;font-size:0.8125rem!important;font-weight:600!important;border-radius:8px!important;box-shadow:none!important;}',
            '.onlineJoin-confirm:hover{background:#374151!important;}',
            '.onlineJoin-cancel{width:100%;padding:11px 0!important;font-size:0.8125rem!important;font-weight:600!important;border:1px solid #d1d5db!important;border-radius:8px!important;background:#fff!important;color:#374151!important;box-shadow:none!important;}',
            '.onlineJoin-cancel:hover{background:#f3f4f6!important;}',
            '.dark .onlineJoin-popup{background:#1e293b!important;color:#e2e8f0!important;}',
            '.dark .onlineJoin-popup .swal2-actions{border-top-color:#334155;background:#0f172a;}',
            '.dark .onlineJoin-title{color:#f1f5f9;}',
            '.dark .onlineJoin-text{color:#94a3b8;}',
            '.dark .onlineJoin-card{background:#0f172a;border-color:#334155;}',
            '.dark .onlineJoin-name{color:#e0f2fe;}',
            '.dark .onlineJoin-meta{color:#7dd3fc;}',
            '.dark .onlineJoin-confirm{background:#0e7490!important;}',
            '.dark .onlineJoin-confirm:hover{background:#0891b2!important;}',
            '.dark .onlineJoin-cancel{background:#334155!important;color:#e2e8f0!important;border-color:#475569!important;}',
        ].join('\n');
        document.head.appendChild(style);
    }

    function show(rows) {
        if (!window.Swal || window.Swal.isVisible()) return;

        var row = rows.filter(function (r) { return !wasSeen(r); })[0];
        if (!row) return;

        var link = safeUrl(row.meeting_link);
        if (!link) return;

        injectStyles();
        markSeen(row);

        var when = row.minutes_left <= 0 ? 'starting now'
            : 'starts in ' + row.minutes_left + ' minute' + (row.minutes_left > 1 ? 's' : '');
        var more = rows.length > 1 ? '<span class="onlineJoin-badge">+' + (rows.length - 1) + ' more</span>' : '';

        window.Swal.fire({
            html: '<div class="onlineJoin-icon">💻</div>'
                + '<h3 class="onlineJoin-title">Your online training ' + esc(when) + '</h3>'
                + '<p class="onlineJoin-text">Join using the link below when you are ready.</p>'
                + '<div class="onlineJoin-card">'
                + '<div class="onlineJoin-name">' + esc(row.training_name || '-') + '</div>'
                + '<div class="onlineJoin-meta">' + esc(row.start_time) + (row.platform ? ' · ' + esc(row.platform) : '') + '</div>'
                + more
                + '</div>',
            showCancelButton: true,
            buttonsStyling: false,
            confirmButtonText: 'Join now',
            cancelButtonText: 'Later',
            customClass: {
                popup: 'onlineJoin-popup',
                confirmButton: 'onlineJoin-confirm',
                cancelButton: 'onlineJoin-cancel',
            },
        }).then(function (result) {
            if (result.isConfirmed) {
                window.open(link, '_blank', 'noopener');
            } else if (result.dismiss === window.Swal.DismissReason.cancel) {
                // "Later": keep the link in the notification bell.
                var meta = document.querySelector('meta[name="csrf-token"]');
                fetch('/training-list/online-join-reminders/' + encodeURIComponent(row.eid) + '/later', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': meta ? meta.getAttribute('content') : '' },
                }).catch(function () {});
            }
        });
    }

    function check() {
        fetch('/training-list/online-join-reminders', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : { data: [] }; })
            .then(function (res) { show(res.data || []); })
            .catch(function () {});
    }

    function start() {
        check();
        setInterval(check, POLL_MS);
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
