{{-- Closing a view / create / edit modal asks for confirmation first: only X, Close and Esc can close it (never a click outside). --}}
<script>
    window.apConfirmClose = async function (close, dirty = true) {
        // read-only views have nothing to lose: close straight away
        if (!dirty) { close(); return; }
        if (window.__apConfirming) return;
        window.__apConfirming = true;
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Close this form?',
            text: 'Any data you have entered will be lost.',
            showCancelButton: true,
            confirmButtonText: 'Yes, close',
            cancelButtonText: 'Keep editing',
            reverseButtons: true,
            buttonsStyling: false,
            customClass: { popup: 'ap-swal', icon: 'ap-swal-icon', title: 'ap-swal-title', htmlContainer: 'ap-swal-text', actions: 'ap-swal-actions ap-swal-actions-2', confirmButton: 'ap-swal-ok', cancelButton: 'ap-swal-cancel' },
        });
        window.__apConfirming = false;
        if (result.isConfirmed) close();
    };

    window.apNotice = function (title, text) {
        return Swal.fire({
            icon: 'info', title, text, confirmButtonText: 'Got it', buttonsStyling: false,
            customClass: { popup: 'ap-swal', icon: 'ap-swal-icon', title: 'ap-swal-title', htmlContainer: 'ap-swal-text', actions: 'ap-swal-actions', confirmButton: 'ap-swal-ok' },
        });
    };
</script>
