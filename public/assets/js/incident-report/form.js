// Incident Report Log - create / edit form (attachments included)
/* ---------- form ---------- */
const form = $q('#tirForm');
let picked = [];          // new files chosen in the form
let removedExisting = []; // not used for display, ids already deleted server-side

const syncVictims = () => {
    $q('#vc_human').classList.toggle('on', $q('#fm_vh').checked);
    $q('#vc_object').classList.toggle('on', $q('#fm_vo').checked);
};
$q('#fm_vh').addEventListener('change', syncVictims);
$q('#fm_vo').addEventListener('change', syncVictims);

const fmtSize = (b) => b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
const MAX = 5 * 1048576;

// Small tiles for the chosen files; one shared note covers the whole upload.
function tirTiles(files) {
    return files.map((f, i) => {
        const thumb = f.type.startsWith('image/') ? `<img src="${URL.createObjectURL(f)}" alt="">` : `<i class="fa-solid ${f.type.startsWith('video/') ? 'fa-film' : 'fa-file'}"></i>`;
        return `<div class="tir-pf" title="${esc(f.name)}"><span class="pic">${thumb}</span><span class="nm">${esc(f.name)}</span><span class="sz">${fmtSize(f.size)}</span><button type="button" data-rm="${i}" title="Remove"><i class="fa-solid fa-xmark"></i></button></div>`;
    }).join('');
}
function renderPicked() {
    $q('#fm_picked').innerHTML = tirTiles(picked);
    $q('#fm_att_note_wrap').classList.toggle('hidden', !picked.length);
}function addFiles(list) {
    [...list].forEach(f => {
        if (f.size > MAX) { Swal.fire({ icon: 'warning', title: 'File too large', text: `${f.name} is over 5 MB.` }); return; }
        if (!picked.some(p => p.name === f.name && p.size === f.size)) picked.push(f);
    });
    renderPicked();
}
$q('#fm_files').addEventListener('change', (e) => { addFiles(e.target.files); e.target.value = ''; });
$q('#fm_picked').addEventListener('click', (e) => {
    const b = e.target.closest('[data-rm]'); if (!b) return;
    picked.splice(+b.dataset.rm, 1); renderPicked();
});
const drop = $q('#fm_drop');
['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('drag'); }));
['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('drag'); }));
drop.addEventListener('drop', (e) => addFiles(e.dataTransfer.files));

// Existing attachments (edit): can be removed immediately.
function renderExisting(list) {
    const groups = {};
    (list || []).forEach(a => { (groups[a.batch_id] = groups[a.batch_id] || { note: a.note || '', files: [] }).files.push(a); });
    $q('#fm_existing').innerHTML = Object.entries(groups).map(([id, g]) => `
        <div class="tir-grp">
            <div class="tir-pf-row">${g.files.map(a => `<div class="tir-pf" data-att="${a.id}"><a class="pic" href="${esc(a.url)}" target="_blank" rel="noopener">${/^(jpg|jpeg|png|gif|webp)$/i.test(a.extention) ? `<img src="${esc(a.url)}" alt="">` : `<i class="fa-solid ${fileIcon(a.extention)}"></i>`}</a><span class="nm">${esc(a.display_name)}.${esc(a.extention)}</span><button type="button" data-del="${a.id}" title="Delete attachment"><i class="fa-solid fa-trash"></i></button></div>`).join('')}</div>
            <input type="text" class="tir-note-in" data-existing-note="${esc(id)}" maxlength="1000" placeholder="Note for these files" value="${esc(g.note)}">
        </div>`).join('');
}
$q('#fm_existing').addEventListener('click', async (e) => {
    const b = e.target.closest('[data-del]'); if (!b) return;
    const ok = await Swal.fire({ title: 'Delete this attachment?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete' });
    if (!ok.isConfirmed) return;
    const res = await fetch(`${R.removeAttachment}/${b.dataset.del}`, { method: 'PUT', headers: XHR });
    if (res.ok) { const grp = b.closest('.tir-grp'); b.closest('.tir-pf').remove(); if (grp && !grp.querySelector('.tir-pf')) grp.remove(); }
    else Swal.fire({ icon: 'error', title: 'Error', text: 'Could not delete the attachment.' });
});

async function openForm(report, attachments) {
    await loadOptions();
    form.reset();
    tirPick.reset();
    picked = []; renderPicked();
    $q('#tir_eid').value = report ? report.eid : '';
    $q('#tirFormTitle').textContent = report ? `Edit ${report.incident_id}` : 'Create Incident Report';
    $q('#fm_submit_label').textContent = report ? 'Save Changes' : 'Save';
    $q('#fm_note').textContent = report ? 'Editing is locked after the first action (progress, approval or cancel).' : '';
    renderExisting(report ? attachments : []);
    fillTypes(report ? report.department_opr_id : '');
    if (report) {
        Object.entries(report).forEach(([k, v]) => {
            const el = form.elements[k];
            if (!el || el.type === 'file' || el.type === 'checkbox') return;
            el.value = v ?? '';
        });
        $q('#fm_vh').checked = !!report.victim_human;
        $q('#fm_vo').checked = !!report.victim_object;
        tirPick.sync();
    } else {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        if (tirPick.date) tirPick.date.setDate(now, true); else form.elements.incident_date.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        if (tirPick.reportTime) tirPick.reportTime.setDate(now, true); else form.elements.report_time.value = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
        if (options.sites.length === 1) $q('#fm_site').value = options.sites[0].siteid;
    }
    fillCategories(report ? report.category_id : '');
    fillSubCategories(report ? report.sub_category_id || '' : '');
    tirRich.syncAll(form);
    tirPick.refreshSelects();
    syncVictims();
    openModal($q('#tirFormModal'));
    tirSetUrl(report ? `/createincidentreport/${report.eid}` : '/createincidentreport');
    $q('#tirForm .itm-body').scrollTop = 0;
    growAll();
}
['chronology', 'preliminary_analysis'].forEach(n => tirRich.attach(form.elements[n]));
$q('#btnCreate').addEventListener('click', () => openForm(null));

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const eid = $q('#tir_eid').value;
    if (tirRich.isEmpty(form.elements.chronology)) { tirRich.focus(form.elements.chronology); return Swal.fire({ icon: 'warning', title: 'Required', text: 'Kronologis Kejadian is required.' }); }
    const fd = new FormData(form);
    fd.set('victim_human', $q('#fm_vh').checked ? 1 : 0);
    fd.set('victim_object', $q('#fm_vo').checked ? 1 : 0);
    picked.forEach(f => fd.append('attachments[]', f));
    if (picked.length) fd.append('attachment_note', $q('#fm_att_note').value);
    document.querySelectorAll('#fm_existing [data-existing-note]').forEach(n => fd.append(`existing_notes[${n.dataset.existingNote}]`, n.value));
    const btn = $q('#fm_submit'); btn.disabled = true;
    Swal.fire({ title: 'Saving...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
    try {
        const res = await fetch(eid ? `${R.base}/update/${eid}` : R.store, { method: 'POST', headers: XHR, body: fd });
        const j = await res.json().catch(() => ({}));
        if (!res.ok || !j.success) {
            const first = j.errors ? Object.values(j.errors)[0][0] : null;
            throw new Error(first || j.message || 'Failed to save');
        }
        closeModal($q('#tirFormModal'));
        await Swal.fire(j.warning
            ? { icon: 'warning', title: 'Saved, but not all files', text: j.message }
            : { icon: 'success', title: 'Success', text: j.message, timer: 1800, showConfirmButton: false });
        reloadAll();
        if (eid) showDetail(eid);
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    } finally { btn.disabled = false; }
});


// Textareas grow with their content (instead of a fixed box plus a scrollbar).
function growTextarea(t) { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }
function growAll() { form.querySelectorAll('textarea.tir-grow').forEach(t => { if (t.offsetParent !== null) growTextarea(t); }); }
form.addEventListener('input', (e) => { if (e.target.matches('textarea.tir-grow')) growTextarea(e.target); });
$q('#fm_vh').addEventListener('change', () => setTimeout(growAll, 0));
$q('#fm_vo').addEventListener('change', () => setTimeout(growAll, 0));
