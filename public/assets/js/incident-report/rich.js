// Incident Report Log - rich text (Quill) for the narrative textareas.
// The textarea stays the source of truth: the editor writes its HTML into it, so FormData / post() keep working.
const TIR_TAGS = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'OL', 'UL', 'LI', 'A', 'H2', 'H3', 'BLOCKQUOTE']);
const TIR_HTML = /<\/?[a-z][\s\S]*?>/i;

// Allow-list sanitiser: unknown tags are unwrapped, attributes are dropped except safe href / list type.
function tirSafeHtml(html) {
    const doc = new DOMParser().parseFromString(`<div>${html}</div>`, 'text/html');
    const clean = (node) => {
        [...node.childNodes].forEach(ch => {
            if (ch.nodeType === 3) return;
            if (ch.nodeType !== 1) { ch.remove(); return; }
            clean(ch);
            if (!TIR_TAGS.has(ch.tagName)) {
                if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED'].includes(ch.tagName)) { ch.remove(); return; }
                ch.replaceWith(...ch.childNodes);
                return;
            }
            [...ch.attributes].forEach(a => {
                const keep = (ch.tagName === 'A' && a.name === 'href' && /^(https?:|mailto:)/i.test(a.value.trim()))
                    || (ch.tagName === 'LI' && a.name === 'data-list' && /^(bullet|ordered)$/.test(a.value));
                if (!keep) ch.removeAttribute(a.name);
            });
            if (ch.tagName === 'A') { ch.setAttribute('target', '_blank'); ch.setAttribute('rel', 'noopener noreferrer'); }
        });
    };
    clean(doc.body.firstChild);
    return doc.body.firstChild.innerHTML;
}

const tirPlainToHtml = (v) => '<p>' + esc(v).replace(/\n/g, '</p><p>') + '</p>';

// For display: legacy plain text is escaped, HTML goes through the sanitiser.
function tirRichView(v) {
    return TIR_HTML.test(v) ? `<div class="tir-rv">${tirSafeHtml(v)}</div>` : `<div style="white-space:pre-wrap">${esc(v)}</div>`;
}

const tirRich = (() => {
    const toolbar = [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'clean']];
    const map = new Map();

    function mode(ta, on) {
        const o = map.get(ta); if (!o) return;
        o.wrap.classList.toggle('hidden', !on);
        ta.classList.toggle('hidden', on);
    }

    function attach(ta) {
        const wrap = document.createElement('div');
        wrap.className = 'tir-rich';
        const box = document.createElement('div');
        wrap.appendChild(box);
        ta.insertAdjacentElement('afterend', wrap);
        ta.required = false;
        const q = new Quill(box, { theme: 'snow', placeholder: ta.placeholder || '', modules: { toolbar } });
        q.on('text-change', () => { ta.value = q.getText().trim() ? q.root.innerHTML : ''; });
        map.set(ta, { q, wrap });
        mode(ta, true);
        return q;
    }

    function set(ta, v) {
        const o = map.get(ta); if (!o) return;
        v = String(v ?? '');
        if (!v.trim()) { o.q.setText(''); ta.value = ''; return; }
        const html = TIR_HTML.test(v) ? tirSafeHtml(v) : tirPlainToHtml(v);
        o.q.setContents(o.q.clipboard.convert({ html }));
        ta.value = o.q.getText().trim() ? o.q.root.innerHTML : '';
    }

    return {
        attach, set, mode,
        isEmpty: (ta) => { const o = map.get(ta); return o ? !o.q.getText().trim() : !ta.value.trim(); },
        focus: (ta) => { const o = map.get(ta); if (o) o.q.focus(); },
        syncAll: (root) => map.forEach((o, ta) => { if (root.contains(ta)) set(ta, ta.value); }),
    };
})();
