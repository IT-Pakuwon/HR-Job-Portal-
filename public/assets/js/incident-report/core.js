// Incident Report Log - shared helpers and state. Loaded first; later scripts use these globals.
const R = window.tirConfig.routes;
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || window.tirConfig.csrf;
const OPEN_EID = window.tirConfig.openEid;
const OPEN_MODE = window.tirConfig.openMode || 'list';

// The address bar follows the open modal: /createincidentreport, /createincidentreport/{eid}, /showcreateincidentreport/{eid}.
const tirSetUrl = (path) => { if (location.pathname !== path) history.replaceState(null, '', path); };
const XHR = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
const $q = (s, r = document) => r.querySelector(s);
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const STATUS = {
    CREATED: ['Created', 'bg-blue-100 text-blue-700'],
    PROGRESS: ['On Progress', 'bg-sky-100 text-sky-700'],
    IN_APPROVAL: ['In Approval', 'bg-purple-100 text-purple-700'],
    REVISION: ['Need Revision', 'bg-amber-100 text-amber-700'],
    APPROVED: ['Approved', 'bg-green-100 text-green-700'],
    REJECTED: ['Rejected', 'bg-red-100 text-red-700'],
    CANCEL: ['Cancelled', 'bg-gray-200 text-gray-700'],
};
const badge = (s) => { const x = STATUS[s] || [s, 'bg-gray-100 text-gray-700']; return `<span class="tir-badge ${x[1]}">${esc(x[0])}</span>`; };

const openModal = (el) => { el.classList.remove('hidden'); el.classList.add('open'); };
const closeModal = (el) => {
    el.classList.add('hidden'); el.classList.remove('open');
    if (el.id === 'tirFormModal' || el.id === 'tirDetailModal') tirSetUrl('/incident-report');
};
document.querySelectorAll('#tirFormModal [data-close], #tirDetailModal [data-close]').forEach(b =>
    b.addEventListener('click', () => closeModal(b.closest('.itm'))));

let statusFilter = '';
let options = null;

// Jenis Kejadian follows the chosen Type Incident: categories tied to that department,
// plus the ones with no department (shown for every type).
function fillCategories(keep) {
    const sel = $q('#fm_cat'); if (!sel || !options) return;
    const dept = $q('#fm_type').value;
    const rows = options.categories.filter(c => !c.groups || !dept || c.groups === dept || c.categoryid === keep);
    const cur = keep ?? sel.value;
    sel.innerHTML = '<option value="">Select Jenis Kejadian</option>' + rows.map(c => `<option value="${esc(c.categoryid)}">${esc(c.category_name)}</option>`).join('');
    sel.value = rows.some(c => c.categoryid === cur) ? cur : '';
    $(sel).trigger('change.select2');
}
// Select2 fires jQuery events, so listen with jQuery.
$(document).on('change', '#fm_type', () => fillCategories());

async function loadOptions() {
    if (options) return options;
    options = await (await fetch(R.options, { headers: XHR })).json();
    const fill = (sel, rows, v, t, ph) => {
        sel.innerHTML = `<option value="">${ph}</option>` + rows.map(r => `<option value="${esc(r[v])}">${esc(r[t])}</option>`).join('');
        $(sel).trigger('change.select2');
    };
    fill($q('#fm_site'), options.sites, 'siteid', 'site_name', 'Select Site');
    fill($q('#fm_type'), options.types, 'department_opr_id', 'department_name', 'Select Type');
    fillCategories();
    fill($q('#f_dept'), options.types, 'department_opr_id', 'department_name', 'All Department');
    return options;
}

