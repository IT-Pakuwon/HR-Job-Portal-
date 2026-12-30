    <style>
        /* number / text cells: flat grey field, white with a ring when focused */
        .dd-in { width: 4.75rem; height: 2.25rem; border-radius: .5rem; border: 1px solid #e5e7eb; background: #f9fafb; padding: 0 .5rem; text-align: center; font-size: .875rem; font-variant-numeric: tabular-nums; color: #111827; transition: border-color .15s, background-color .15s; -moz-appearance: textfield; }
        .dd-in::-webkit-outer-spin-button, .dd-in::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .dd-in::placeholder { color: #cbd5e1; }
        .dd-in:hover { border-color: #cbd5e1; }
        .dd-in:focus { background: #fff; }
        .dd-in.dd-wide { width: 100%; min-width: 0; padding: 0 .75rem; text-align: left; }
        /* multi-line text boxes (Reports A-D): normal padding, readable placeholder, grow downwards */
        textarea.dd-in.dd-area { height: auto; min-height: 3.25rem; padding: .5rem .75rem; font-size: .8125rem; line-height: 1.4; font-variant-numeric: normal; resize: vertical; text-align: left; }
        textarea.dd-in.dd-area::placeholder { color: #9ca3af; }
        .dd-in:disabled { background: transparent; border-color: transparent; color: #374151; }
        .dd-in:disabled::placeholder { color: transparent; }
        /* Man Power grid: fixed columns so every shift column has the same width and the headers sit on top of their inputs */
        .dd-grid { table-layout: fixed; width: 100%; }
        .dd-table.dd-grid th, .dd-table.dd-grid td { text-align: center; }
        .dd-table.dd-grid th:first-child, .dd-table.dd-grid td:first-child, .dd-table.dd-grid th.dd-l, .dd-table.dd-grid td.dd-l { text-align: left; }
        .dd-table.dd-grid td { padding: .3rem .5rem; }
        .dd-table.dd-grid th { padding: .6rem .5rem; vertical-align: top; }
        .dd-table.dd-grid th:first-child, .dd-table.dd-grid td:first-child { padding-left: 1.25rem; }
        /* formatted text of a report row */
        .dd-html p { margin: 0; min-height: 1em; }
        .dd-html ol, .dd-html ul { margin: 0; padding-left: 1.25rem; }
        .dd-html li { list-style: decimal; }
        .dd-html ul li, .dd-html li[data-list="bullet"] { list-style: disc; }
        .dd-html a { color: #2563eb; text-decoration: underline; }
        /* Reports A-D are text, not numbers: every column left aligned */
        .dd-table.dd-grid.dd-report th, .dd-table.dd-grid.dd-report td { text-align: left; }
        .dd-table.dd-grid tbody tr:hover td { background: rgba(249, 250, 251, .8); }
        .dark .dd-table.dd-grid tbody tr:hover td { background: rgba(255, 255, 255, .03); }
        .dd-total { display: inline-flex; min-width: 2.5rem; justify-content: center; border-radius: .5rem; padding: .25rem .625rem; font-weight: 700; font-variant-numeric: tabular-nums; background: rgba(37, 99, 235, .08); color: #1d4ed8; }
        .dd-diff { display: inline-flex; min-width: 2.5rem; justify-content: center; border-radius: .5rem; padding: .25rem .625rem; font-weight: 600; font-variant-numeric: tabular-nums; }
        .dd-diff-ok { background: #ecfdf5; color: #047857; }
        .dd-diff-short { background: #fef2f2; color: #b91c1c; }
        .dd-diff-over { background: #fffbeb; color: #b45309; }
        .dd-diff-na { color: #cbd5e1; font-weight: 500; }
        .dd-sub { display: block; margin-top: .125rem; font-size: .625rem; font-weight: 400; text-transform: none; letter-spacing: 0; color: #9ca3af; }
        .dd-in.dd-fld { width: 100%; text-align: right; padding-right: .75rem; }
        .dd-in.dd-bad { border-color: #f87171; background: #fef2f2; }
        .dark .dd-in.dd-bad { border-color: #ef4444; background: rgba(239, 68, 68, .12); }
        .dd-in.dd-lot { width: 8rem; height: 2.5rem; font-size: 1rem; font-weight: 600; }
        .dd-in.dd-money { padding-left: 2rem; }
        /* Approval / Attachment tabs of the view page: plain headings, whatever global table style is active */
        .dpkr-tabs thead, .dpkr-tabs thead tr, .dpkr-tabs th { background: transparent !important; box-shadow: none; }
        .dpkr-tabs th { font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; }
        .dark .dpkr-tabs th { color: #9ca3af; }
        .dd-table.dd-compact td { padding: .25rem 1rem; }
        /* the plain `.dd-table th` rule (left) is more specific than `.dd-num`, so the heading of a number column stayed left */
        .dd-table.dd-compact th.dd-num { text-align: right; }
        .dd-table.dd-compact th.dd-mid, .dd-table.dd-compact td.dd-mid { text-align: center; font-variant-numeric: tabular-nums; }
        .dd-table.dd-compact .dd-in { height: 2rem; }
        .dd-table.dd-compact tr.dd-head td { padding-top: .5rem; padding-bottom: .5rem; }
        .dd-table.dd-compact tfoot td { padding-top: .6rem; padding-bottom: .6rem; border-top: 1px solid #e5e7eb; border-bottom: 0; }
        .dd-total.dd-zero { background: transparent; color: #cbd5e1; font-weight: 500; }
        .dd-in:focus, .dd-field:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
        .dark .dd-in, .dark .dd-field { background: #111827; border-color: #374151; color: #f3f4f6; }
        .dd-field { border-radius: .5rem; border: 1px solid #d1d5db; background: #fff; padding: .5rem .75rem; font-size: .875rem; color: #1f2937; }
        .dd-table th { padding: .625rem 1rem; text-align: left; font-size: .6875rem; font-weight: 500; text-transform: uppercase; letter-spacing: .08em; color: #6b7280; background: rgba(249, 250, 251, .7); border-bottom: 1px solid #f3f4f6; white-space: nowrap; }
        .dd-table td { padding: .4rem 1rem; border-bottom: 1px solid #f3f4f6; font-size: .875rem; }
        .dark .dd-table th { background: rgba(255, 255, 255, .02); border-color: rgba(255, 255, 255, .06); color: #9ca3af; }
        .dark .dd-table td { border-color: rgba(255, 255, 255, .06); }
        .dd-table tr.dd-head td { background: rgba(249, 250, 251, .7); font-weight: 600; color: #374151; }
        .dark .dd-table tr.dd-head td { background: rgba(255, 255, 255, .03); color: #e5e7eb; }
        .dd-table tfoot td { font-weight: 600; background: rgba(249, 250, 251, .7); }
        .dark .dd-table tfoot td { background: rgba(255, 255, 255, .03); }
        .dd-num { text-align: right; font-variant-numeric: tabular-nums; }

        /* section header: a status mark on the left, a progress chip on the right */
        .dd-mark { display: inline-flex; height: 1.75rem; width: 1.75rem; flex: none; align-items: center; justify-content: center; border-radius: .5rem; font-size: .8125rem; font-weight: 700; }
        .dd-mark-ok { background: #ecfdf5; color: #047857; }
        .dd-mark-todo { background: #fffbeb; color: #b45309; }
        .dd-chip { display: inline-flex; align-items: center; height: 1.625rem; padding: 0 .625rem; border-radius: .5rem; font-size: .75rem; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .dd-chip-ok { background: #ecfdf5; color: #047857; }
        .dd-chip-todo { background: #f3f4f6; color: #6b7280; }
        .dark .dd-mark-ok, .dark .dd-chip-ok { background: rgba(16, 185, 129, .12); color: #6ee7b7; }
        .dark .dd-mark-todo { background: rgba(245, 158, 11, .12); color: #fcd34d; }
        .dark .dd-chip-todo { background: rgba(255, 255, 255, .08); color: #9ca3af; }

        /* phone: bigger tap targets, the sticky bar uses the full width */
        @media (max-width: 640px) {
            .dd-in { height: 2.75rem; font-size: 1rem; }
            .dd-table.dd-compact .dd-in { height: 2.75rem; }
            .dd-in.dd-lot { height: 3rem; }
            .dd-field { min-height: 2.75rem; font-size: 1rem; }
            .dd-chip { height: 1.5rem; font-size: .6875rem; }
        }
    </style>
<style>
    /* "Saved" popup of the daily reports: flat, small, doc number as a pill */
    .dd-swal.swal2-popup { width: 22rem; padding: 1.75rem 1.5rem 1.5rem; border-radius: 1rem; box-shadow: 0 20px 40px rgba(15, 23, 42, .18); }
    .dd-swal .swal2-html-container { margin: 0; padding: 0; }
    .dd-saved { display: flex; flex-direction: column; align-items: center; gap: .5rem; text-align: center; }
    .dd-saved-ic { display: flex; height: 3.25rem; width: 3.25rem; align-items: center; justify-content: center; border-radius: 9999px; font-size: 1.25rem; background: #ecfdf5; color: #059669; }
    .dd-saved-ic.warn { background: #fffbeb; color: #d97706; }
    .dd-saved-title { margin-top: .25rem; font-size: 1.125rem; font-weight: 700; color: #111827; }
    .dd-saved-doc { border-radius: .5rem; background: #f3f4f6; padding: .25rem .75rem; font-family: ui-monospace, monospace; font-size: .8125rem; font-weight: 600; letter-spacing: .03em; color: #374151; }
    .dd-saved-sub { font-size: .8125rem; color: #6b7280; }
    .dd-swal .swal2-timer-progress-bar { background: #10b981; height: 3px; }
    .dd-swal .swal2-confirm { border-radius: .5rem; background: #2563eb; box-shadow: none; }
</style>
<script>
    window.ddSaved = function (out, action) {
        if (!window.Swal) return;
        const skipped = out.skipped > 0;   // rows removed in Master Setup while the form was open: the user must see it, so no auto-close
        const esc = v => String(v).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        Swal.fire({
            customClass: { popup: 'dd-swal' }, showConfirmButton: skipped, buttonsStyling: false, timer: skipped ? undefined : 1400, timerProgressBar: !skipped,
            html: '<div class="dd-saved"><div class="dd-saved-ic' + (skipped ? ' warn' : '') + '"><i class="fa-solid ' + (skipped ? 'fa-triangle-exclamation' : 'fa-check') + '"></i></div>'
                + '<div class="dd-saved-title">' + (action === 'submit' ? 'Submitted for approval' : 'Saved as draft') + '</div>'
                + '<div class="dd-saved-doc">' + esc(out.doc_no) + '</div>'
                + '<div class="dd-saved-sub">' + (skipped ? esc(out.skipped) + ' row(s) were skipped because they were removed in Master Setup.' : (action === 'submit' ? 'Sent to the first approver.' : 'You can keep editing it.')) + '</div></div>',
        });
    };
</script>
