// Incident Report Log - list, filters, status cards
/* ---------- list ---------- */
const table = $('#tirTable').DataTable({
    processing: true, serverSide: true, autoWidth: false, pageLength: 10,
    dom: '<"dt-toolbar"lf>rtip', order: [[0, 'desc']],
    ajax: {
        url: R.json,
        data: d => {
            d.status_pekerjaan = statusFilter;
            d.department_opr_id = $('#f_dept').val();
            d.date_from = $('#f_from').val();
            d.date_to = $('#f_to').val();
        },
    },
    columns: [
        { data: 'incident_id', className: 'px-4 py-3 whitespace-nowrap align-middle', render: (v, t, r) => `<a href="#" class="tir-open ${listCls.doc}" data-eid="${esc(r.eid)}" title="Open">${listDocText(esc(v), false)}</a>` },
        { data: 'incident_date', searchable: false, className: 'px-4 py-3 whitespace-nowrap align-middle', render: (v, t, r) => esc(r.incident_date_fmt) },
        { data: 'type_name', orderable: false, searchable: false, className: 'px-4 py-3 align-middle', render: esc },
        { data: 'category_name', orderable: false, searchable: false, className: 'px-4 py-3 align-middle', render: (v, t, r) => esc(v) + (r.sub_category_name ? `<div class="text-xs text-slate-500">${esc(r.sub_category_name)}</div>` : '') },
        { data: 'incident_place', className: 'px-4 py-3 align-middle', render: esc },
        { data: 'victim', orderable: false, searchable: false, className: 'px-4 py-3 align-middle', render: esc },
        { data: 'site_name', name: 'site_id', className: 'px-4 py-3 align-middle', orderable: false, render: esc },
        { data: 'created_by', className: 'px-4 py-3 align-middle', render: esc },
        { data: 'status_pekerjaan', className: 'px-4 py-3 align-middle', render: (v) => badge(v) },
        { data: 'actions', orderable: false, searchable: false, className: 'px-4 py-3 text-center whitespace-nowrap align-middle', render: (v, t, r) => tirActionMenu(r) },
    ],
});

async function refreshCounts() {
    const c = await (await fetch(R.counts, { headers: XHR })).json();
    document.querySelectorAll('[data-count]').forEach(el => { el.textContent = c[el.dataset.count] ?? 0; });
}
const reloadAll = () => { table.ajax.reload(null, false); refreshCounts(); };

document.addEventListener('click', (e) => {
    const card = e.target.closest('.tir-status-filter');
    if (card) {
        statusFilter = card.dataset.status || '';
        document.querySelectorAll('.tir-status-filter').forEach(c => c.classList.remove('is-active', 'ring-2'));
        card.classList.add('is-active', 'ring-2');
        table.ajax.reload();
        return;
    }
    const open = e.target.closest('.tir-open');
    if (open) { e.preventDefault(); showDetail(open.dataset.eid); }
});
$('#f_apply').on('click', () => table.ajax.reload());
$('#f_reset').on('click', () => {
    if (tirPick.from) tirPick.from.clear(); else $('#f_from').val('');
    if (tirPick.to) tirPick.to.clear(); else $('#f_to').val('');
    table.search('');
    $('#f_dept').val('').trigger('change.select2');
    table.ajax.reload();
});


/* ---------- row action menu (same dots + dropdown as the ticket list) ---------- */
function tirActionMenu(row) {
    const a = row.actions || {};
    const items = [
        ['view', 'View Detail', 'ti ti-eye', true, ''],
        ['edit', 'Edit Report', 'ti ti-edit', a.can_edit, ''],
        ['progress', 'Update Progress', 'ti ti-refresh', a.can_progress, ''],
        ['approve', 'Approve', 'ti ti-circle-check', a.can_approve, 'text-emerald-600'],
        ['reject', 'Reject', 'ti ti-circle-x', a.can_approve, 'text-red-600'],
        ['cancel', 'Cancel Report', 'ti ti-ban', a.can_cancel, 'text-red-600'],
    ].filter(i => i[3]);
    const btns = items.map(([act, label, icon, , cls]) => `<button type="button" data-act="${act}" data-eid="${esc(row.eid)}" class="tir-row-act flex w-full items-center gap-3 px-3 py-1.5 text-left text-sm transition hover:bg-slate-100 dark:hover:bg-white/[0.06] ${cls || 'text-slate-700 dark:text-slate-200'}"><i class="${icon} text-base"></i><span>${label}</span></button>`).join('');
    return `<div class="relative inline-block text-left"><button type="button" class="tir-menu-btn ${listCls.view}"><i class="ti ti-dots text-[1.125rem]"></i></button><div class="tir-menu fixed z-[99999] hidden min-w-[200px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-white/[0.08] dark:bg-[#0f172a]">${btns}</div></div>`;
}

$(document).on('click', '.tir-menu-btn', function (e) {
    e.stopPropagation();
    const $menu = $(this).siblings('.tir-menu');
    const wasHidden = $menu.hasClass('hidden');
    $('.tir-menu').addClass('hidden');
    if (wasHidden) {
        const rect = this.getBoundingClientRect();
        $menu.css({ top: rect.bottom + 8 + 'px', left: Math.max(0, rect.right - 200) + 'px' }).removeClass('hidden');
    }
});
$(document).on('click', () => $('.tir-menu').addClass('hidden'));

$(document).on('click', '.tir-row-act', async function () {
    const { act, eid } = this.dataset;
    $('.tir-menu').addClass('hidden');
    if (!await showDetail(eid)) return;
    if (act === 'edit') { closeModal($q('#tirDetailModal')); openForm(current.report, current.attachments); }
    else if (act !== 'view') openAction(act);
});
