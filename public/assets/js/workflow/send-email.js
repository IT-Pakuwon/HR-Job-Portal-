(function () {
    'use strict';
    $(function () {
        const root = document.getElementById('sendApprovalEmail');
        if (!root) return;
        const user = $('#approvalEmailUser');
        const send = $('#approvalEmailSend');
        const notice = $('#approvalEmailNotice');
        let sequence = 0;
        let loadedUser = null;
        let sending = false;
        const text = $.fn.dataTable.render.text();
        const table = $('#approvalEmailTable').DataTable({
            data: [], pageLength: 10, order: [], responsive: true,
            columns: [
                { data: 'docname', render: text }, { data: 'docid', render: text },
                { data: 'cpnyid', render: text }, { data: 'deptname', render: text },
                { data: 'date', render: text }, { data: 'createdby', render: text },
                { data: 'info', render: text }
            ]
        });
        const tabs = $('#approvalEmailTab, #customerEmailTab');
        function selectEmailTab(tab) {
            tabs.each(function () {
                const selected = this === tab;
                $(this).attr({ 'aria-selected': String(selected), tabindex: selected ? '0' : '-1' })
                    .toggleClass('border-indigo-600 text-indigo-600', selected)
                    .toggleClass('border-transparent text-gray-500', !selected);
                $('#' + $(this).attr('aria-controls')).toggleClass('hidden', !selected);
            });
            if (tab.id === 'approvalEmailTab') table.columns.adjust();
        }
        tabs.on('click', function () { selectEmailTab(this); });
        tabs.on('keydown', function (event) {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            event.preventDefault();
            const next = this.id === 'approvalEmailTab' ? tabs[1] : tabs[0];
            $(next).trigger('click');
            next.focus();
        });
        let customerTable = null;
        let customerView = 'active';
        let archiveCutoff = null;
        let historyBusy = false;
        $('#customerEmailTab').on('click', function () {
            if (customerTable) { customerTable.columns.adjust(); return; }
            customerTable = $('#customerEmailTable').DataTable({
                processing: true, serverSide: true, ordering: false, pageLength: 10,
                dom: '<"dt-toolbar"lBf>rtip',
                buttons: [{ extend: 'excelHtml5', text: 'Excel', exportOptions: { columns: [0, 1, 2, 3, 4, 5], modifier: { page: 'current' } } },
                    { extend: 'csvHtml5', text: 'CSV', exportOptions: { columns: [0, 1, 2, 3, 4, 5], modifier: { page: 'current' } } }],
                ajax: { url: root.dataset.customerList, data: function (data) { data.view = customerView; },
                    dataSrc: function (result) { archiveCutoff = result.archive_cutoff; return result.data; } },
                columns: [
                    { data: null, render: function (_, type, row, meta) { return meta.settings._iDisplayStart + meta.row + 1; } },
                    { data: 'emailto', render: text }, { data: 'emailcc', defaultContent: '', render: text },
                    { data: 'subject', render: text }, { data: 'status_email', render: text },
                    { data: 'created_at', defaultContent: '', render: text },
                    { data: null, orderable: false, searchable: false, render: function (_, type, row) {
                        if (type !== 'display') return '';
                        if (customerView === 'active' && String(row.status_email || '').trim().toLowerCase() === 'pending') return '';
                        const label = customerView === 'history' ? 'Kembalikan ke aktif' : 'Move to history';
                        const icon = customerView === 'history' ? 'fa-undo' : 'fa-archive';
                        return '<button type="button" class="customer-history-action rounded border border-gray-300 px-3 py-2 text-teal-700" title="' + label + '" aria-label="' + label + '"><i class="fas ' + icon + '" aria-hidden="true"></i></button>';
                    } }
                ]
            });
        });
        $('#customerActiveView, #customerHistoryView').on('click', function () {
            customerView = this.id === 'customerHistoryView' ? 'history' : 'active';
            $('#customerActiveView, #customerHistoryView').each(function () {
                const selected = (this.id === 'customerHistoryView') === (customerView === 'history');
                $(this).attr('aria-pressed', String(selected));
            });
            $('#customerArchiveAll').toggleClass('hidden', customerView === 'history');
            archiveCutoff = null;
            if (customerTable) customerTable.ajax.reload();
        });
        async function moveCustomerHistory(action, values) {
            if (historyBusy) return;
            historyBusy = true;
            try {
                const confirmation = await Swal.fire({ icon: 'question', title: action === 'restore' ? 'Kembalikan email?' : 'Pindahkan ke history?',
                    text: values.cutoff ? 'Semua email aktif yang sudah selesai akan dipindahkan. Email pending tetap di daftar aktif.' : 'Data email tidak akan dihapus.',
                    showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal' });
                if (!confirmation.isConfirmed) return;
                const response = await fetch(root.dataset.customerHistory, { method: 'POST', headers: {
                    Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }, body: JSON.stringify(Object.assign({ action: action }, values)) });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Gagal memperbarui history.');
                customerTable.ajax.reload(null, false);
                await Swal.fire({ icon: 'success', text: result.message });
            } catch (error) {
                await Swal.fire({ icon: 'error', text: error.message });
            } finally { historyBusy = false; }
        }
        $('#customerArchiveAll').on('click', function () {
            if (!archiveCutoff) { Swal.fire({ icon: 'info', text: 'Tidak ada email aktif untuk dipindahkan.' }); return; }
            moveCustomerHistory('archive', { cutoff: archiveCutoff });
        });
        $('#customerEmailTable').on('click', '.customer-history-action', function () {
            const row = customerTable.row($(this).closest('tr')).data();
            if (row) moveCustomerHistory(customerView === 'history' ? 'restore' : 'archive', { id: row.id });
        });
        const customerDialog = document.getElementById('customerEmailDialog');
        const customerForm = document.getElementById('customerEmailForm');
        const customerMessage = document.getElementById('customerMessageFallback');
        let customerEditor = null;
        let customerBusy = false;
        $('#customerCompose').on('click', function () {
            customerForm.reset();
            $('#customerImportStatus').text('');
            customerDialog.showModal();
            if (!customerEditor && typeof Quill !== 'undefined') {
                customerEditor = new Quill('#customerMessageEditor', {
                    theme: 'snow',
                    placeholder: 'Tulis pesan...',
                    modules: { toolbar: [['bold', 'italic', 'underline', 'strike'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'blockquote'], ['clean']] }
                });
            }
            if (customerEditor) customerEditor.setText('');
            else {
                $('#customerMessageEditor').addClass('hidden');
                $(customerMessage).removeClass('hidden');
            }
        });
        $('#customerEmailClose, #customerEmailCancel').on('click', function () { if (!customerBusy) customerDialog.close(); });
        customerDialog.addEventListener('cancel', function (event) { if (customerBusy) event.preventDefault(); });
        $('#customerEmailImport').on('change', async function () {
            if (!this.files.length || customerBusy) return;
            const input = this;
            const data = new FormData();
            data.append('file', input.files[0]);
            customerBusy = true;
            $('#customerImportStatus').text('Memuat Excel...');
            try {
                const response = await fetch(root.dataset.customerImport, { method: 'POST', headers: {
                    Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }, body: data });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Gagal membaca Excel.');
                const previous = $('#customerEmailTo').val().split(/[,;\n]+/).map(s => s.trim()).filter(Boolean);
                const unique = new Map(previous.concat(result.emails).map(email => [email.toLowerCase(), email]));
                $('#customerEmailTo').val(Array.from(unique.values()).join('\n'));
                $('#customerImportStatus').text(result.emails.length + ' email diimpor' + (result.invalid_rows.length ? '; baris tidak valid: ' + result.invalid_rows.join(', ') : ''));
            } catch (error) { $('#customerImportStatus').text(error.message); }
            finally { input.value = ''; customerBusy = false; }
        });
        $(customerForm).on('submit', async function (event) {
            event.preventDefault();
            if (customerBusy || !customerForm.reportValidity()) return;
            if (customerEditor) {
                if (!customerEditor.getText().trim()) {
                    await Swal.fire({ target: customerDialog, icon: 'warning', text: 'Message wajib diisi.' });
                    customerEditor.focus();
                    return;
                }
                customerMessage.value = customerEditor.root.innerHTML;
            } else if (!customerMessage.value.trim()) {
                await Swal.fire({ target: customerDialog, icon: 'warning', text: 'Message wajib diisi.' });
                customerMessage.focus();
                return;
            }
            const recipients = $('#customerEmailTo').val().split(/[,;\n]+/).map(s => s.trim()).filter(Boolean);
            if (!recipients.length || recipients.length > 100) {
                await Swal.fire({ target: customerDialog, icon: 'warning', text: 'Masukkan 1 sampai 100 penerima per pengiriman.' }); return;
            }
            const confirm = await Swal.fire({ target: customerDialog, icon: 'warning', title: 'Kirim email?', text: 'Email akan dikirim ke ' + recipients.length + ' penerima.', showCancelButton: true, confirmButtonText: 'Ya, kirim', cancelButtonText: 'Batal' });
            if (!confirm.isConfirmed) return;
            customerBusy = true;
            $('#customerEmailSubmit, #customerEmailImport').prop('disabled', true);
            try {
                const response = await fetch(root.dataset.customerSend, { method: 'POST', headers: {
                    Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }, body: new FormData(customerForm) });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Gagal mengirim email.');
                customerDialog.close();
                if (customerTable) customerTable.ajax.reload(null, false);
                await Swal.fire({ icon: result.failed ? 'warning' : 'success', title: 'Pengiriman selesai', text: result.message });
            } catch (error) { await Swal.fire({ target: customerDialog, icon: 'error', title: 'Pengiriman gagal', text: error.message }); if (customerTable) customerTable.ajax.reload(null, false); }
            finally { customerBusy = false; $('#customerEmailSubmit, #customerEmailImport').prop('disabled', false); }
        });
        user.select2({
            width: '100%', placeholder: 'Cari nama...', allowClear: true, minimumInputLength: 2,
            ajax: { url: root.dataset.users, dataType: 'json', delay: 300, data: params => ({ q: params.term }) }
        });

        async function loadPending() {
            const username = user.val();
            const current = ++sequence;
            loadedUser = null;
            send.prop('disabled', true);
            table.clear().draw();
            $('#approvalEmailRecipient').text('-');
            $('#approvalEmailTotal').text('0');
            if (!username) { notice.addClass('hidden'); return; }
            notice.text('Memuat pending approval...').removeClass('hidden');
            try {
                const response = await fetch(root.dataset.pending + '?' + new URLSearchParams({ username }), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json().catch(() => ({}));
                if (current !== sequence) return;
                if (!response.ok) throw new Error(result.message || 'Gagal memuat pending approval.');
                table.rows.add(result.documents || []).draw();
                $('#approvalEmailRecipient').text(result.email || '-');
                $('#approvalEmailTotal').text(result.total || 0);
                loadedUser = username;
                send.prop('disabled', sending || !result.total || !result.email);
                if (result.skipped_count) {
                    notice.text(result.skipped_count + ' approval tidak memiliki detail dokumen yang cocok dan tidak disertakan dalam email.').removeClass('hidden');
                } else if (!result.email) {
                    notice.text('Notification email pengguna belum diisi.').removeClass('hidden');
                } else if (!result.total) {
                    notice.text('Tidak ada pending approval.').removeClass('hidden');
                } else {
                    notice.addClass('hidden');
                }
            } catch (error) {
                if (current === sequence) notice.text(error.message).removeClass('hidden');
            }
        }
        user.on('change', loadPending);
        $('#approvalEmailSearch').on('submit', function (event) { event.preventDefault(); if (!sending) loadPending(); });
        send.on('click', async function () {
            if (sending || !loadedUser || loadedUser !== user.val()) return;
            sending = true;
            send.prop('disabled', true).find('span').text('Sending...');
            user.prop('disabled', true);
            $('#approvalEmailFind').prop('disabled', true);
            try {
                const response = await fetch(root.dataset.send, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json', 'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ username: loadedUser })
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.message || 'Gagal mengirim email.');
                notice.text(result.message).removeClass('hidden');
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'success',
                        title: 'Email berhasil dikirim',
                        text: result.message,
                        confirmButtonText: 'OK'
                    });
                }
            } catch (error) {
                notice.text(error.message).removeClass('hidden');
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'error',
                        title: 'Email gagal dikirim',
                        text: error.message,
                        confirmButtonText: 'OK'
                    });
                }
            } finally {
                sending = false;
                send.prop('disabled', false).find('span').text('Send Email');
                user.prop('disabled', false);
                $('#approvalEmailFind').prop('disabled', false);
            }
        });
    });
})();
