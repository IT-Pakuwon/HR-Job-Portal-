// Incident Report Log - detail view and actions (update progress, approve, reject, cancel)
/* ---------- detail ---------- */
let current = null;
const fileIcon = (ext) => /^(jpg|jpeg|png|gif|webp|heic)$/i.test(ext) ? 'fa-image' : /^(mp4|mov|avi|mkv|webm|3gp)$/i.test(ext) ? 'fa-film' : 'fa-file';

async function showDetail(eid) {
    const res = await fetch(`${R.base}/detail/${eid}`, { headers: XHR });
    const j = await res.json().catch(() => ({}));
    if (!res.ok || !j.success) { Swal.fire({ icon: 'error', title: 'Error', text: j.message || 'Cannot open this report' }); return false; }
    current = j.data;
    const r = current.report;
    const dd = (label, val) => `<div class="tir-f"><div class="tir-f-l">${label}</div><div class="tir-f-v">${esc(val || '-')}</div></div>`;
    const ddr = (label, val) => `<div class="tir-f"><div class="tir-f-l">${label}</div><div class="tir-f-r">${val ? tirRichView(val) : '-'}</div></div>`;
    // A collapsible block with an icon header; optional parts are left out while empty.
    const urb = (icon, label, val, tone, always) => (!val && !always) ? '' : `<details class="tir-ur ${tone}" open><summary><span class="ico"><i class="fa-solid ${icon}"></i></span><span class="lb">${label}</span><i class="fa-solid fa-chevron-down chev"></i></summary><div class="bd">${val ? tirRichView(val) : '<span class="tir-none">Not filled in</span>'}</div></details>`;
    const card = (title, inner) => `<section class="tir-sec"><h4>${title}</h4>${inner}</section>`;
    const victims = [r.victim_human ? 'Manusia: ' + (r.victim_human_descr || '-') : null, r.victim_object ? 'Benda: ' + (r.victim_object_descr || '-') : null].filter(Boolean).join('\n');

    $q('#dt_title').innerHTML = `${esc(r.incident_id)} &nbsp;${badge(r.status_pekerjaan)}`;
    $q('#dt_sub').textContent = [r.type_name, r.category_name, r.sub_category_name, r.incident_place].filter(Boolean).join(' · ') + (r.status === 'P' && !current.actions.can_edit ? ' — editing is locked once an action has been taken.' : '');
    $q('#dt_left').innerHTML =
        card('Incident Information', `<div class="tir-g3">
            ${dd('Incident Date', r.incident_date)}${dd('Report Time', r.report_time)}${dd('Incident Time', r.incident_time)}
            ${dd('Site', r.site_name || '-')}${dd('Company', r.cpny_name || r.cpny_id)}${dd('Type Incident', r.type_name)}${dd('Jenis Kejadian', r.category_name)}${dd('Sub Category', r.sub_category_name)}
            ${dd('Place', r.incident_place)}${dd('Created By', r.created_by)}${r.report_no ? dd('Berita Acara No', r.report_no) : ''}</div>`) +
        card('Pihak Terkait', `<div class="tir-g3">${dd('Pelaku yang Dicurigai', r.suspect)}${dd('Korban', victims)}${dd('Saksi', r.witness)}</div>`) +
        card('Uraian Kejadian', `<div class="tir-urs">${urb('fa-clock-rotate-left', 'Kronologis Kejadian', r.chronology, 'blue', true)}${urb('fa-search', 'Analisa Sementara', r.preliminary_analysis, 'violet', true)}${urb('fa-shield-alt', 'Rekomendasi dari sisi keamanan', r.disposition, 'amber', true)}${urb('fa-tasks', 'Langkah-langkah Penyelesaian', r.action_taken, 'green')}${urb('fa-forward', 'Tindakan Lanjutan Pasca Kejadian', r.follow_up_action, 'sky')}${r.cancel_reason ? urb('fa-ban', 'Cancel Reason', r.cancel_reason, 'red') : ''}</div>`);
    tirTab = 'tracking';
    renderRight();

    const act = current.actions;
    const items = [
        ['act_pdf', 'Download PDF', 'ti ti-file-type-pdf', act.can_pdf, 'text-red-600'],
        ['act_edit', 'Edit Report', 'ti ti-edit', act.can_edit, ''],
        ['act_do_submit', 'Submit Report', 'ti ti-send', act.can_submit, 'text-emerald-600'],
        ['act_progress', 'Update Progress', 'ti ti-refresh', act.can_progress, ''],
        ['act_cancel', 'Cancel Report', 'ti ti-ban', act.can_cancel, 'text-red-600'],
    ].filter(i => i[3]);
    $q('#dt_actions').classList.toggle('hidden', !items.length);
    $q('#tirActMenu').classList.add('hidden');
    $q('#tirActMenu').innerHTML = '<div class="p-2">' + items.map(([id, label, icon, , cls]) => `<button type="button" id="${id}" class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-sm transition hover:bg-slate-100 dark:hover:bg-white/[0.06] ${cls || 'text-slate-700 dark:text-slate-200'}"><i class="${icon} text-base"></i><span>${label}</span></button>`).join('') + '</div>';

    $q('#act_pdf')?.addEventListener('click', () => window.open(`${R.base}/pdf/${r.eid}`, '_blank'));
    $q('#act_edit')?.addEventListener('click', () => { closeModal($q('#tirDetailModal')); openForm(r, current.attachments); });
    $q('#act_do_submit')?.addEventListener('click', () => openAction('submit'));
    $q('#act_progress')?.addEventListener('click', () => openAction('progress'));
    $q('#act_cancel')?.addEventListener('click', () => openAction('cancel'));
    openModal($q('#tirDetailModal'));
    tirSetUrl(`/showcreateincidentreport/${r.eid}`);
    return true;
}

async function post(action, body) {
    const res = await fetch(`${R.base}/${action}/${current.report.eid}`, { method: 'POST', headers: XHR, body });
    const j = await res.json().catch(() => ({}));
    if (!res.ok || !j.success) {
        const first = j.errors ? Object.values(j.errors)[0][0] : null;
        throw new Error(first || j.message || 'Action failed');
    }
    return j;
}
async function finish(run) {
    try {
        Swal.fire({ title: 'Please wait...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
        const j = await run();
        await Swal.fire({ icon: 'success', title: 'Success', text: j.message, timer: 1600, showConfirmButton: false });
        reloadAll(); showDetail(current.report.eid);
    } catch (err) { Swal.fire({ icon: 'error', title: 'Error', text: err.message }); }
}

$q('#tirActBtn').addEventListener('click', (e) => { e.stopPropagation(); $q('#tirActMenu').classList.toggle('hidden'); });
document.addEventListener('click', () => $q('#tirActMenu').classList.add('hidden'));

// ---- right column: Tracking / Attachments / Approval tabs (same pattern as the ticket detail) ----
let tirTab = 'tracking';

const TIR_ICON = {
    created:  ['fa-plus', 'blue'],
    submitted:['fa-paper-plane', 'amber'],
    attach:   ['fa-paperclip', 'slate'],
    revision: ['fa-rotate-left', 'amber'],
    edited:   ['fa-pen', 'slate'],
    progress: ['fa-bars-progress', 'sky'],
    approved: ['fa-check', 'green'],
    rejected: ['fa-xmark', 'red'],
    cancelled:['fa-ban', 'gray'],
    extended: ['fa-user-plus', 'blue'],
};
function tirActKind(summary) {
    const s = String(summary || '').toLowerCase();
    if (s.includes('line extended')) return 'extended';
    if (s.includes('creat')) return 'created';
    if (s.includes('submit')) return 'submitted';
    if (s.includes('attachment')) return 'attach';
    if (s.includes('revision')) return 'revision';
    if (s.includes('edit')) return 'edited';
    if (s.includes('progress')) return 'progress';
    if (s.includes('approv')) return 'approved';
    if (s.includes('reject')) return 'rejected';
    if (s.includes('cancel')) return 'cancelled';
    return 'edited';
}
// One short plain-text line only - no long descriptions in the timeline.
function tirSnippet(v, max = 110) {
    const t = String(v || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/gi, ' ').replace(/\s+/g, ' ').trim();
    return t.length > max ? t.slice(0, max - 1) + '…' : t;
}
const tirNode = (color, icon, inner, last, cardCls = '') => `<div class="tir-tl ${last ? 'last' : ''}"><span class="tir-tl-dot ${color}"><i class="fa-solid ${icon}"></i></span><div class="tir-tl-card ${cardCls}">${inner}</div></div>`;
const tirEmpty = (text) => `<div class="tir-empty">${text}</div>`;

function renderTracking() {
    const rows = [...current.activities].reverse();   // newest first
    if (!rows.length) return tirEmpty('No tracking history');
    return `<h3 class="tir-panel-title">Tracking Timeline</h3><div class="tir-tl-wrap">` + rows.map((a, i) => {
        const kind = tirActKind(a.summary);
        const [icon, color] = TIR_ICON[kind];
        // only progress / reject / cancel notes get a one-line snippet
        const note = ['progress', 'rejected', 'cancelled', 'revision'].includes(kind) ? tirSnippet(a.descr) : '';
        return tirNode(color, icon,
            `<div class="tir-tl-top"><b>${esc(a.summary)}</b></div>
             <div class="tir-tl-meta"><span>${esc(a.created_by)}</span><span class="sep">•</span><span>${esc(a.at)}</span></div>
             ${note ? `<div class="tir-tl-note">${esc(note)}</div>` : ''}`, i === rows.length - 1);
    }).join('') + `</div>`;
}

function renderAttachmentsPanel() {
    const head = `<div class="tir-panel-head"><h3 class="tir-panel-title">Attachments</h3>${current.actions.can_attach ? `<button type="button" class="tir-add-att" data-add-att><i class="fa-solid fa-plus"></i> Add Attachment</button>` : ''}</div>`;
    if (!current.attachments.length) return head + tirEmpty('No attachment available');
    const isImg = (e) => /^(jpg|jpeg|png|gif|webp)$/i.test(e);
    const groups = [];
    current.attachments.forEach(a => {
        let g = groups.find(x => x.id === a.batch_id);
        if (!g) groups.push(g = { id: a.batch_id, note: a.note, by: a.created_by, at: a.created_at, files: [] });
        g.files.push(a);
    });
    return head + groups.map(g => {
        const imgs = g.files.filter(a => isImg(a.extention)), others = g.files.filter(a => !isImg(a.extention));
        return `<div class="tir-ag">
            ${imgs.length ? `<div class="tir-ag-imgs n${Math.min(imgs.length, 3)}">${imgs.map(a => `<a href="${esc(a.url)}" target="_blank" rel="noopener"><img src="${esc(a.url)}" alt="" loading="lazy"></a>`).join('')}</div>` : ''}
            ${others.map(a => `<a class="tir-ag-file" href="${esc(a.url)}" target="_blank" rel="noopener"><i class="fa-solid ${fileIcon(a.extention)}"></i><span>${esc(a.display_name)}.${esc(a.extention)}</span></a>`).join('')}
            <div class="tir-ag-cap">${g.note ? esc(g.note) : '<em>No note</em>'}</div>
            <div class="tir-ag-by">${esc(g.by)} • ${esc(tirFmt(g.at))}</div>
        </div>`;
    }).join('');
}
function renderApprovalPanel() {
    const rows = current.approval;
    if (!rows.length) return `<h3 class="tir-panel-title">Approval</h3>` + tirEmpty('No approval line for this report');
    const map = {
        A: ['fa-check', 'green', 'Approved', 'ok'],
        R: ['fa-xmark', 'red', 'Rejected', 'bad'],
        D: ['fa-rotate-left', 'amber', 'Revised', 'wait'],
        P: ['fa-clock', 'amber', 'Pending', 'wait'],
    };
    // the active approver's own level card carries Approve / Revise / Reject (can_approve is only true for them)
    const act = current.actions;
    const activeIdx = act.can_approve ? rows.findIndex(x => x.status === 'P') : -1;
    return `<h3 class="tir-panel-title">Approval</h3><div class="tir-tl-wrap">` + rows.map((a, i) => {
        const [icon, color, label, cls] = map[a.status] || map.P;
        const turn = i === activeIdx;
        const btns = turn ? `<div class="tir-apr-btns">
            <button type="button" class="tir-apr-btn ok" data-apr="approve"><i class="fa-solid fa-check"></i> Approve</button>
            ${act.can_revise ? `<button type="button" class="tir-apr-btn warn" data-apr="revise"><i class="fa-solid fa-rotate-left"></i> Revise</button>` : ''}
            <button type="button" class="tir-apr-btn bad" data-apr="reject"><i class="fa-solid fa-xmark"></i> Reject</button></div>
            ${act.can_extend ? `<div class="tir-apr-foot"><span>Need someone else to review first?</span><button type="button" class="tir-apr-add" data-apr-add><i class="fa-solid fa-user-plus"></i> Add approver</button></div>` : ''}` : '';
        return tirNode(color, icon,
            `<div class="tir-tl-top"><b>Level ${tirLvl(a.aprv_leveling)} — ${esc(a.aprv_name || 'Unassigned')}</b><span class="tir-pill ${turn ? 'turn' : cls}">${turn ? 'Your turn' : label}</span></div>
             <div class="tir-tl-meta">${a.aprv_dateafter ? 'Acted on ' + esc(tirFmt(a.aprv_dateafter)) : a.aprv_datebefore ? 'Waiting since ' + esc(tirFmt(a.aprv_datebefore)) : 'Not yet active'}</div>${btns}`, i === rows.length - 1, turn ? 'is-turn' : (a.status === 'P' && !a.aprv_datebefore ? 'is-later' : ''));
    }).join('') + `</div>`;
}

function renderRight() {
    document.querySelectorAll('#dt_tabs .tir-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === tirTab));
    const att = current.attachments.length;
    const badge = $q('#dt_tab_att'); if (badge) badge.textContent = att;
    $q('#dt_right').innerHTML = tirTab === 'attachments' ? renderAttachmentsPanel() : tirTab === 'approval' ? renderApprovalPanel() : renderTracking();
}
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-add-att]')) return openAction('attach');
    const ab = e.target.closest('[data-apr]'); if (ab) return openAction(ab.dataset.apr);
    if (e.target.closest('[data-apr-add]')) return tirAddApprover();
    const t = e.target.closest('#dt_tabs .tir-tab'); if (!t) return;
    tirTab = t.dataset.tab; renderRight();
});

function tirFmt(v) {
    if (!v) return '';
    const d = new Date(String(v).replace(' ', 'T'));
    if (isNaN(d)) return String(v);
    return d.toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false }).replace(',', '');
}

// Active approver extends the line: the new user becomes N.1, N.2 ... right after the current level.
let aprPicked = null, aprUsers = [];
const aprModal = () => $q('#tirApproverModal');
function renderAprList() {
    const q = ($q('#apr_search').value || '').toLowerCase().trim();
    const rows = aprUsers.filter(u => !q || (u.name + ' ' + u.username).toLowerCase().includes(q));
    $q('#apr_list').innerHTML = rows.length ? rows.map(u => {
        const ini = String(u.name || u.username).split(/\s+/).map(w => w[0]).join('').slice(0, 2).toUpperCase();
        return `<button type="button" class="tir-apr-user ${aprPicked === u.username ? 'on' : ''}" data-u="${esc(u.username)}"><span class="av">${esc(ini)}</span><span class="nm"><b>${esc(u.name)}</b><small>${esc(u.username)}</small></span><i class="fa-solid fa-circle-check"></i></button>`;
    }).join('') : '<div class="tir-apr-none">No matching user</div>';
    $q('#apr_confirm').disabled = !aprPicked;
}
async function tirAddApprover() {
    try {
        const res = await fetch(`${R.base}/approver-options/${current.report.eid}`, { headers: XHR });
        const j = await res.json();
        if (!res.ok || !j.success) throw new Error(j.message || 'Cannot load users');
        if (!j.data.length) return Swal.fire({ icon: 'info', title: 'No one to add', text: 'There is no other user with OPRNONTEKACCESS left to add.' });
        if (j.preview?.full) return Swal.fire({ icon: 'info', title: 'Limit reached', text: 'This level already has the maximum of 9 added approvers.' });
        aprUsers = j.data; aprPicked = null; $q('#apr_search').value = '';
        const p = j.preview;
        $q('#apr_flow').innerHTML = p ? `
            <div class="st"><span>Reviews after</span><b>${esc(p.after)}</b></div>
            <i class="fa-solid fa-chevron-right"></i>
            <div class="st new"><span>New level</span><b>${esc(p.level)}</b></div>
            <i class="fa-solid fa-chevron-right"></i>
            <div class="st"><span>Then</span><b>${esc(p.before)}</b></div>` : '';
        renderAprList();
        openModal(aprModal());
    } catch (err) { Swal.fire({ icon: 'error', title: 'Error', text: err.message }); }
}
$q('#apr_search').addEventListener('input', renderAprList);
$q('#apr_list').addEventListener('click', (e) => { const b = e.target.closest('[data-u]'); if (!b) return; aprPicked = b.dataset.u; renderAprList(); });
aprModal().querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => closeModal(aprModal())));
$q('#apr_confirm').addEventListener('click', async () => {
    if (!aprPicked) return;
    const fd = new FormData(); fd.append('username', aprPicked);
    closeModal(aprModal());
    await finish(() => post('add-approver', fd));
});

// 1.00 -> 1, 1.10 -> 1.1
function tirLvl(v) { const n = Number(v); return isNaN(n) ? esc(v) : String(parseFloat(n.toFixed(2))); }
