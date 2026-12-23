// Incident Report Log - start
loadOptions(); refreshCounts();

// Opened from a create / edit / show address: open the matching modal.
(async () => {
    if (OPEN_MODE === 'create') return openForm(null);
    if (!OPEN_EID) return;
    if (OPEN_MODE !== 'edit') return showDetail(OPEN_EID);
    const res = await fetch(`${R.base}/detail/${OPEN_EID}`, { headers: XHR });
    const j = await res.json().catch(() => ({}));
    if (!res.ok || !j.success) return Swal.fire({ icon: 'error', title: 'Error', text: j.message || 'Cannot open this report' });
    if (j.data.actions.can_edit) openForm(j.data.report, j.data.attachments);
    else { await Swal.fire({ icon: 'info', title: 'Cannot edit', text: 'This report can no longer be edited.' }); showDetail(OPEN_EID); }
})();
