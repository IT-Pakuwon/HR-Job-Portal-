/* =========================================================
 * TENANT WARNING (Tenant Relation / Finance)
 * ========================================================= */
const esc = s => $('<div>').text(s ?? '').html();
const docsText = r => {
    let simkb = [r.allow_simkb_in == 1 && 'Masuk', r.allow_simkb_out == 1 && 'Keluar', r.allow_simkb_inout == 1 && 'Masuk & Keluar'].filter(Boolean);
    let fo = [r.allow_sikfo == 1 && 'SIK', r.allow_simbfo == 1 && 'Masuk', r.allow_sikbfo == 1 && 'Keluar'].filter(Boolean);
    return `SIK: ${r.allow_sik == 1 ? '✓' : '✗'} &nbsp;·&nbsp; SIA: ${r.allow_sia == 1 ? '✓' : '✗'} &nbsp;·&nbsp; SIMKB: ${simkb.length ? esc(simkb.join(', ')) : '✗'} &nbsp;·&nbsp; Fit Out: ${fo.length ? esc(fo.join(', ')) : '✗'}`;
};

let warningTable = $('#tenantWarningsTable').DataTable({
    ajax: "{{ route('tenancy.master.tenant-warnings.json') }}",
    processing: true,
    serverSide: false,
    pageLength: 10,
    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
    order: [],
    dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
    columns: [
    { data: 'id', orderable: false, searchable: false,
          render: id => `<div class="flex justify-start"><button type="button" class="manageWarningBtn ${window.listCls.action.amber}" data-id="${id}" title="Warning & documents"><i class="fas fa-exclamation-triangle text-[0.625rem]"></i> Manage</button></div>` },
    { data: 'floor', defaultContent: '-' },
        { data: 'tenant_company.tenantcompanyname', defaultContent: '-' },
        { data: 'storename' },
        { data: 'unit', render: d => d || '-' },
        { data: 'is_warned', render: d => d == 1
            ? window.listBadge('red', 'Warned')
            : '<span class="text-gray-400">-</span>' },
        { data: 'warning_reason', render: (d, t, r) => r.is_warned == 1 && d
            ? `<span class="block max-w-[18rem] truncate text-left" title="${esc(d)}">${esc(d)}</span>`
            : '<span class="block text-left text-gray-400">-</span>' },
        { data: 'allow_sik', render: (d, t, r) => docsText(r) }
]
});
window.tsTables.warning = warningTable;

$.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
    if (settings.nTable.id !== 'tenantWarningsTable') return true;
    let row = warningTable.row(dataIndex).data() || {};
    let f = $('#filterWarnState').val(), site = $('#filterWarnSite').val(), floor = $('#filterWarnFloor').val();
    if (f !== '' && String(row.is_warned) !== f) return false;
    if (site && row.siteid !== site) return false;
    if (floor && row.floor !== floor) return false;
    return true;
});
$('#filterWarnState, #filterWarnSite, #filterWarnFloor').on('change', function() { warningTable.draw(); });

// Floor filter lists the floors found in the loaded rows (admin only; the select doesn't exist otherwise)
warningTable.on('xhr.dt', function(e, settings, json) {
    let $f = $('#filterWarnFloor');
    if (!$f.length) return;
    let cur = $f.val();
    let floors = [...new Set(((json && json.data) || []).map(r => r.floor).filter(Boolean))]
        .sort((a, b) => String(a).localeCompare(String(b), undefined, {numeric: true}));
    $f.html('<option value="">All Floors</option>' + floors.map(x => `<option value="${esc(x)}">${esc(x)}</option>`).join('')).val(floors.includes(cur) ? cur : '');
});

function renderWarning(d) {
    $('#warn_tenant_id').val(d.id);
    $('#warnTitle').text(d.storename || 'Tenant');
    $('#warnSub').text([d.company, d.place].filter(Boolean).join(' · ') || 'Warning & allowed documents');
    $('#warnActive').toggleClass('hidden', !d.is_warned);
    $('#warnNone').toggleClass('hidden', !!d.is_warned);
    $('#warnActiveReason').text(d.warning_reason || '');
    $('#warnReason, #warnClearReason').val('');
    $('#doc_sik').prop('checked', d.allow_sik == 1);
    $('#doc_sia').prop('checked', d.allow_sia == 1);
    $('#doc_simkb_in').prop('checked', d.allow_simkb_in == 1);
    $('#doc_simkb_out').prop('checked', d.allow_simkb_out == 1);
    $('#doc_simkb_inout').prop('checked', d.allow_simkb_inout == 1);
    $('#doc_sikfo').prop('checked', d.allow_sikfo == 1);
    $('#doc_simbfo').prop('checked', d.allow_simbfo == 1);
    $('#doc_sikbfo').prop('checked', d.allow_sikbfo == 1);
    $('#warningModal .doc-check[data-group=tr]').prop('disabled', !d.can_docs_tr);
    $('#warningModal .doc-check[data-group=fo]').prop('disabled', !d.can_docs_fo);
    $('#docSaveBtn').toggle(!!d.can_documents);
    $('#docReadOnly').toggleClass('hidden', !!d.can_documents);
    countDocs();
    // timeline: every warning set, every warning cleared and every change of the allowed documents, newest first
    const ev = [];
    const span = (from, to) => {
        let m = Math.max(0, Math.round((new Date(String(to).replace(' ', 'T')) - new Date(String(from).replace(' ', 'T'))) / 60000));
        if (isNaN(m)) return '';
        let dd = Math.floor(m / 1440), hh = Math.floor((m % 1440) / 60), mm = m % 60;
        return dd ? `${dd}d ${hh}h` : hh ? `${hh}h ${mm}m` : `${mm}m`;
    };
    (d.history || []).forEach(h => {
        ev.push({at: h.issued_datetime, tone: 'red', icon: 'fa-exclamation', title: 'Warning set', user: h.issued_user, text: h.reason});
        if (h.status === 'C') ev.push({at: h.cleared_datetime, tone: 'green', icon: 'fa-check', title: 'Warning cleared', user: h.cleared_user, text: h.clear_reason,
            chip: 'Warned for ' + span(h.issued_datetime, h.cleared_datetime)});
    });
    (d.doc_log || []).forEach(l => ev.push({at: l.created_datetime, tone: 'blue', icon: 'fa-file-alt',
        title: l.source === 'CLEAR' ? 'Documents re-allowed' : 'Allowed documents changed', user: l.created_user,
        chips: String(l.summary).split('; ')}));
    ev.sort((x, y) => String(y.at).localeCompare(String(x.at)));
    const tones = {
        red:   ['bg-red-100 text-red-600 dark:bg-red-500/20', 'text-red-600', 'bg-red-50 text-red-700'],
        green: ['bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20', 'text-emerald-600', 'bg-emerald-50 text-emerald-700'],
        blue:  ['bg-blue-100 text-blue-600 dark:bg-blue-500/20', 'text-blue-600', 'bg-blue-50 text-blue-700'],
    };
    const chip = (t, c) => `<span class="inline-block rounded-md px-2 py-0.5 text-[0.6875rem] font-medium ${c} dark:bg-white/[0.06] dark:text-gray-300">${esc(t)}</span>`;
    $('#warnHistory').html(ev.map(e => `
        <div class="relative flex gap-3 pb-5 last:pb-0 before:absolute before:bottom-0 before:left-[0.6875rem] before:top-7 before:w-px before:bg-gray-200 last:before:hidden dark:before:bg-white/10">
            <span class="relative flex h-[1.375rem] w-[1.375rem] shrink-0 items-center justify-center rounded-full text-[0.5625rem] ${tones[e.tone][0]}"><i class="fas ${e.icon}"></i></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                    <span class="text-xs font-bold uppercase tracking-wider ${tones[e.tone][1]}">${esc(e.title)}</span>
                    <span class="text-[0.6875rem] text-gray-400">${esc(e.at)}</span>
                </div>
                <p class="text-[0.6875rem] text-gray-400"><i class="far fa-user mr-1"></i>${esc(e.user)}</p>
                ${e.text ? `<p class="mt-1.5 whitespace-pre-line break-words rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/[0.04] dark:text-gray-300">${esc(e.text)}</p>` : ''}
                ${e.chip || e.chips ? `<div class="mt-1.5 flex flex-wrap gap-1.5">${(e.chips || [e.chip]).map(c => chip(c, tones[e.tone][2])).join('')}</div>` : ''}
            </div>
        </div>`).join('') || '<div class="flex flex-col items-center gap-2 py-3 text-gray-400"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-white/[0.06]"><i class="fas fa-history"></i></span><p class="text-xs">No history yet.</p></div>');
}

// "3 of 5 allowed" badge on the checklist
function countDocs() {
    $('#docCount').text(`${$('#warningModal .doc-check:checked').length} of ${$('#warningModal .doc-check').length} allowed`);
}
$(document).on('change', '#warningModal .doc-check', countDocs);

function loadWarning(id, open) {
    showLoading();
    $.get(`/tenancy/master/tenant-warnings/${id}`, function(d) {
        hideLoading();
        renderWarning(d);
        if (open) tsOpenModal('warningModal');
    }).fail(function() { hideLoading(); toastError('Gagal mengambil data tenant'); });
}

$(document).on('click', '.manageWarningBtn', function() { loadWarning($(this).data('id'), true); });

function warningPost(url, type, data, okMsg) {
    showLoading();
    $.ajax({
        url: url, type: type, data: data,
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        success: function() {
            hideLoading();
            toastSuccess(okMsg);
            warningTable.ajax.reload(null, false);
            loadWarning($('#warn_tenant_id').val(), false);
        },
        error: function(xhr) {
            hideLoading();
            let errs = xhr.responseJSON?.errors;
            toastError((errs && Object.values(errs)[0][0]) || xhr.responseJSON?.message || 'Gagal menyimpan');
        }
    });
}

$('#warnSetBtn').on('click', function() {
    let reason = $('#warnReason').val().trim();
    if (!reason) { toastError('Reason is required'); return; }
    warningPost(`/tenancy/master/tenant-warnings/${$('#warn_tenant_id').val()}/warn`, 'POST', { reason }, 'Warning set');
});
$('#warnClearBtn').on('click', function() {
    let clear_reason = $('#warnClearReason').val().trim();
    if (!clear_reason) { toastError('Reason to clear is required'); return; }
    warningPost(`/tenancy/master/tenant-warnings/${$('#warn_tenant_id').val()}/clear`, 'POST', { clear_reason }, 'Warning cleared');
});
$('#docSaveBtn').on('click', function() {
    let v = id => $(id).is(':checked') ? 1 : 0;
    warningPost(`/tenancy/master/tenant-warnings/${$('#warn_tenant_id').val()}/documents`, 'PUT',
        Object.fromEntries($('#warningModal .doc-check:not(:disabled)').toArray().map(el => ['allow_' + el.id.slice(4), v('#' + el.id)])),
        'Allowed documents saved');
});
