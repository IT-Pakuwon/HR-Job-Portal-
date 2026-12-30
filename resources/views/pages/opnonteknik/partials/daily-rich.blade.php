{{-- Quill editor of the report rows (Daily forms). Usage: <div class="dd-rich" x-init="ddRich($el, r, 'placeholder', () => dirty = true)"><div x-ignore></div></div> --}}
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<style>
    .dd-rich { min-width: 16rem; text-align: left; }
    .dd-rich .ql-toolbar.ql-snow { border: 1px solid #e5e7eb; border-radius: .5rem .5rem 0 0; padding: .25rem .375rem; }
    .dd-rich .ql-container.ql-snow { border: 1px solid #e5e7eb; border-top: 0; border-radius: 0 0 .5rem .5rem; background: #f9fafb; font-family: inherit; font-size: .8125rem; }
    .dd-rich .ql-editor { min-height: 4.5rem; max-height: 16rem; overflow-y: auto; padding: .5rem .75rem; line-height: 1.45; }
    .dd-rich .ql-editor.ql-blank::before { color: #9ca3af; font-style: normal; left: .75rem; right: .75rem; }
    .dd-rich:focus-within .ql-container.ql-snow { background: #fff; border-color: #2563eb; }
    .dd-rich:focus-within .ql-toolbar.ql-snow { border-color: #2563eb; }
    .dark .dd-rich .ql-toolbar.ql-snow, .dark .dd-rich .ql-container.ql-snow { background: #111827; border-color: #374151; color: #f3f4f6; }
    .dark .dd-rich .ql-snow .ql-stroke { stroke: #94a3b8; }
    .dark .dd-rich .ql-snow .ql-fill { fill: #94a3b8; }
</style>
<script>
    /** Turns the empty box into an editor that keeps row.description in step (html, or '' when there is no text). */
    window.ddRich = function (el, row, placeholder, changed) {
        if (!window.Quill || el._q) return null;
        const q = new Quill(el.firstElementChild, {
            theme: 'snow', placeholder,
            formats: ['bold', 'italic', 'underline', 'list', 'link'],
            modules: { toolbar: [['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'clean']] },
        });
        if (row.description) q.setContents(q.clipboard.convert({ html: row.description }), 'silent');
        q.on('text-change', (delta, old, source) => {
            if (source !== 'user') return;
            row.description = q.getText().trim() ? q.root.innerHTML : '';
            changed();
        });
        el._q = q;

        return q;
    };
</script>
