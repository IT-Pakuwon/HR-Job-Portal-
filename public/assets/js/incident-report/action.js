// Incident Report Log - action modal: Update Progress, Approve, Reject, Cancel.
// One themed modal; each action sets its own colour, icon, fields and button.
const TIR_ACTIONS = {
    attach: {
        endpoint: 'attach', field: 'note', required: false, noNote: true, filesRequired: true,
        title: 'Add Attachment', sub: 'Upload photos, videos or documents. One note describes the whole upload.',
        icon: 'fa-paperclip', color: 'sky',
        noteTitle: 'Note', noteHint: '', placeholder: '',
        files: true, chain: false, warn: null,
        button: 'Upload', buttonIcon: 'fa-cloud-arrow-up',
    },
    submit: {
        endpoint: 'submit', field: 'note', required: false,
        title: 'Submit Report', sub: 'Send this report for approval. The approval line is created now and the first approver is notified.',
        icon: 'fa-paper-plane', color: 'green',
        noteTitle: 'Note', noteHint: 'Optional comment, saved in the activity log.', placeholder: 'Add a note (optional)...',
        files: false, chain: false, warn: 'Once submitted the report can no longer be edited.',
        button: 'Submit Report', buttonIcon: 'fa-paper-plane',
    },
    progress: {
        endpoint: 'progress', field: 'action_taken', required: true, followUp: true,
        title: 'Update Progress', sub: 'Fill in the recommendation, resolution steps or follow-up. The report can no longer be edited once an action is taken.',
        icon: 'fa-bars-progress', color: 'sky',
        noteTitle: 'Langkah-langkah Penyelesaian', noteHint: 'Langkah apa saja yang sudah dan sedang dilakukan untuk menyelesaikan kejadian ini?', placeholder: 'Tuliskan langkah-langkah penyelesaian...',
        files: true, chain: false, warn: null,
        button: 'Save Progress', buttonIcon: 'fa-floppy-disk',
    },
    approve: {
        endpoint: 'approve', field: 'note', required: false, noNote: true,
        title: 'Approve Report', sub: 'Approve this incident report at your approval level.',
        icon: 'fa-circle-check', color: 'green',
        noteTitle: 'Approval Note', noteHint: 'Optional comment, saved in the activity log.', placeholder: 'Add a note (optional)...',
        files: false, chain: true, warn: null,
        button: 'Approve', buttonIcon: 'fa-check',
    },
    revise: {
        endpoint: 'revise', field: 'reason', required: true,
        title: 'Request Revision', sub: 'Send this report back to its creator to be corrected and submitted again.',
        icon: 'fa-rotate-left', color: 'sky',
        noteTitle: 'What needs to be revised?', noteHint: 'Required. The creator will see this.', placeholder: 'Explain what must be corrected...',
        files: false, chain: true, warn: 'The current approval line is closed. The creator edits the report and submits it again for a new approval.',
        button: 'Send Back', buttonIcon: 'fa-rotate-left',
    },
    reject: {
        endpoint: 'reject', field: 'reason', required: true,
        title: 'Reject & Cancel Report', sub: 'Rejecting cancels this report.',
        icon: 'fa-circle-xmark', color: 'red',
        noteTitle: 'Reason for Rejection', noteHint: 'Required. The creator will see this reason.', placeholder: 'Explain why this report is rejected...',
        files: false, chain: true, warn: 'The report will be cancelled and cannot be edited or approved again.',
        button: 'Reject Report', buttonIcon: 'fa-ban',
    },
    cancel: {
        endpoint: 'cancel', field: 'reason', required: true,
        title: 'Cancel Report', sub: 'Cancel this incident report.',
        icon: 'fa-trash-can', color: 'red',
        noteTitle: 'Reason for Cancellation', noteHint: 'Required.', placeholder: 'Explain why this report is cancelled...',
        files: false, chain: false, warn: 'Cancelling closes the report and its pending approvals. This cannot be undone.',
        button: 'Cancel Report', buttonIcon: 'fa-trash-can',
    },
};

let actType = null;
let actFiles = [];

const actModal = () => $q('#tirActionModal');

function renderActFiles() {
    $q('#act_picked').innerHTML = tirTiles(actFiles);
    $q('#act_att_note_wrap').classList.toggle('hidden', !actFiles.length);
    if (!actFiles.length) $q('#act_att_note').value = '';
}
function addActFiles(list) {
    [...list].forEach(f => {
        if (f.size > MAX) { Swal.fire({ icon: 'warning', title: 'File too large', text: `${f.name} is over 5 MB.` }); return; }
        if (!actFiles.some(p => p.name === f.name && p.size === f.size)) actFiles.push(f);
    });
    renderActFiles();
}

function openAction(type) {
    const cfg = TIR_ACTIONS[type];
    if (!cfg || !current) return;
    actType = type; actFiles = []; renderActFiles();
    const r = current.report;

    const modal = actModal();
    modal.dataset.color = cfg.color;
    $q('#act_icon').innerHTML = `<i class="fa-solid ${cfg.icon}"></i>`;
    $q('#act_title').textContent = cfg.title;
    $q('#act_sub').textContent = cfg.sub;

    $q('#act_s_no').textContent = r.incident_id;
    $q('#act_s_status').innerHTML = badge(r.status_pekerjaan);
    $q('#act_s_type').textContent = r.type_name || '-';
    $q('#act_s_place').textContent = r.incident_place || '-';

    const warn = $q('#act_warn');
    warn.classList.toggle('hidden', !cfg.warn);
    $q('#act_warn_text').textContent = cfg.warn || '';

    // approval flow: levels, who already decided, whose turn it is
    const chainWrap = $q('#act_chain_wrap');
    chainWrap.classList.toggle('hidden', !cfg.chain || !current.approval.length);
    if (cfg.chain) {
        let activeMarked = false;
        $q('#act_chain').innerHTML = current.approval.map(a => {
            const done = a.status === 'A', rej = a.status === 'R', pending = a.status === 'P';
            const now = pending && !activeMarked; if (now) activeMarked = true;
            const state = done ? 'done' : rej ? 'rej' : now ? 'now' : 'wait';
            const label = done ? 'Approved' : rej ? 'Rejected' : now ? 'Waiting for decision' : 'Queued';
            const ic = done ? 'fa-check' : rej ? 'fa-xmark' : now ? 'fa-hourglass-half' : 'fa-circle';
            return `<li class="tir-step ${state}"><span class="dot"><i class="fa-solid ${ic}"></i></span><span class="who">Level ${esc(a.aprv_leveling)} - ${esc(a.aprv_name)}</span><span class="st">${label}</span></li>`;
        }).join('');
    }

    $q('#act_note_title').innerHTML = esc(cfg.noteTitle) + (cfg.followUp || cfg.noNote ? '' : (cfg.required ? ' <span class="text-red-600">*</span>' : ' <span class="text-xs font-normal text-slate-400">(optional)</span>'));
    $q('#act_note_hint').textContent = cfg.noteHint;
    const note = $q('#act_note');
    note.value = ''; note.placeholder = cfg.placeholder; note.required = cfg.required && !cfg.followUp;
    tirRich.mode(note, !!cfg.followUp); tirRich.set(note, '');
    $q('#act_count').parentElement.classList.toggle('hidden', !!cfg.followUp);
    $q('#act_count').textContent = '0';

    $q('#act_note_wrap').classList.toggle('hidden', !!cfg.noNote);
    $q('#act_files_wrap').classList.toggle('hidden', !cfg.files);
    $q('#act_pick_row').classList.toggle('hidden', !cfg.followUp);
    $q('#act_fu_add_row').classList.add('hidden');
    $q('#act_fu_remove').classList.add('hidden');
    $q('#act_fu_box').classList.remove('hidden');
    if (cfg.followUp) setParts(false, false, false);
    else { $q('#act_fu_wrap').classList.add('hidden'); $q('#act_rec_wrap').classList.add('hidden'); }

    $q('#act_submit_label').textContent = cfg.button;
    $q('#act_submit_icon').className = `fa-solid ${cfg.buttonIcon} text-xs`;

    openModal(modal);
    setTimeout(() => cfg.followUp || cfg.noNote ? null : note.focus(), 50);
}

// Update Progress: choose which part(s) to update; none is mandatory.
let partRec = false, partSteps = false, partFu = false;
function setParts(rec, steps, fu) {
    partRec = rec; partSteps = steps; partFu = fu;
    $q('#act_pick_rec').classList.toggle('on', rec);
    $q('#act_rec_wrap').classList.toggle('hidden', !rec);
    if (!rec) tirRich.set($q('#act_rec'), '');
    $q('#act_pick_steps').classList.toggle('on', steps);
    $q('#act_pick_fu').classList.toggle('on', fu);
    $q('#act_note_wrap').classList.toggle('hidden', !steps);
    $q('#act_fu_wrap').classList.toggle('hidden', !fu);
    if (!steps) tirRich.set($q('#act_note'), '');
    if (!fu) tirRich.set($q('#act_fu'), '');
}
function closeAction() { closeModal(actModal()); }

document.querySelectorAll('#tirActionModal [data-close]').forEach(b => b.addEventListener('click', closeAction));
$q('#act_note').addEventListener('input', (e) => { $q('#act_count').textContent = e.target.value.length; });
$q('#act_files').addEventListener('change', (e) => { addActFiles(e.target.files); e.target.value = ''; });
$q('#act_picked').addEventListener('click', (e) => {
    const b = e.target.closest('[data-rm]'); if (!b) return;
    actFiles.splice(+b.dataset.rm, 1); renderActFiles();
});
const actDrop = $q('#act_drop');
['dragenter', 'dragover'].forEach(ev => actDrop.addEventListener(ev, (e) => { e.preventDefault(); actDrop.classList.add('drag'); }));
['dragleave', 'drop'].forEach(ev => actDrop.addEventListener(ev, (e) => { e.preventDefault(); actDrop.classList.remove('drag'); }));
actDrop.addEventListener('drop', (e) => addActFiles(e.dataTransfer.files));

$q('#tirActionForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const cfg = TIR_ACTIONS[actType]; if (!cfg) return;
    const text = $q('#act_note').value.trim();
    if (cfg.followUp) {
        const fuText = $q('#act_fu').value.trim();
        const recText = $q('#act_rec').value.trim();
        if (!partRec && !partSteps && !partFu && !actFiles.length) return Swal.fire({ icon: 'warning', title: 'Nothing to update', text: 'Pick a part to update or attach a file.' });
        if (partRec && !recText) { tirRich.focus($q('#act_rec')); return Swal.fire({ icon: 'warning', title: 'Required', text: 'Rekomendasi dari sisi keamanan is empty.' }); }
        if (partSteps && !text) { tirRich.focus($q('#act_note')); return Swal.fire({ icon: 'warning', title: 'Required', text: 'Langkah-langkah Penyelesaian is empty.' }); }
        if (partFu && !fuText) { tirRich.focus($q('#act_fu')); return Swal.fire({ icon: 'warning', title: 'Required', text: 'Tindakan Lanjutan Pasca Kejadian is empty.' }); }
    } else if (cfg.required && !cfg.noNote && !text) { $q('#act_note').focus(); return Swal.fire({ icon: 'warning', title: 'Required', text: `${cfg.noteTitle} is required.` }); }

    const fd = new FormData();
    if (!cfg.followUp || partSteps) fd.set(cfg.field, text);
    if (cfg.followUp && partRec) fd.set('disposition', $q('#act_rec').value.trim());
    if (cfg.followUp && partFu) fd.set('follow_up_action', $q('#act_fu').value.trim());
    if (cfg.filesRequired && !actFiles.length) return Swal.fire({ icon: 'warning', title: 'Required', text: 'Choose at least one file.' });
    actFiles.forEach(f => fd.append('attachments[]', f));
    if (actFiles.length) fd.append('attachment_note', $q('#act_att_note').value);

    const btn = $q('#act_submit'); btn.disabled = true;
    try {
        Swal.fire({ title: 'Please wait...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
        const j = await post(cfg.endpoint, fd);
        closeAction();
        await Swal.fire(j.warning
            ? { icon: 'warning', title: 'Saved, but not all files', text: j.message }
            : { icon: 'success', title: 'Success', text: j.message, timer: 1600, showConfirmButton: false });
        reloadAll(); showDetail(current.report.eid);
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    } finally { btn.disabled = false; }
});

tirRich.attach($q('#act_note'));
tirRich.attach($q('#act_fu'));
tirRich.attach($q('#act_rec'));
$q('#act_pick_rec').addEventListener('click', () => { setParts(!partRec, partSteps, partFu); if (partRec) tirRich.focus($q('#act_rec')); });
$q('#act_pick_steps').addEventListener('click', () => { setParts(partRec, !partSteps, partFu); if (partSteps) tirRich.focus($q('#act_note')); });
$q('#act_pick_fu').addEventListener('click', () => { setParts(partRec, partSteps, !partFu); if (partFu) tirRich.focus($q('#act_fu')); });
