{{--
    One flat look for the Approve / Revise / Reject popups. Loaded once by layouts/app.
    1. The #rejectTaskModal / #reviseTaskModal popups of the document pages are restyled here; their ids and scripts stay as they are.
    2. window.approvalDialog(kind, docNo) is the same look for the pages that ask with SweetAlert.
--}}
<style>
    :is(#rejectTaskModal, #reviseTaskModal) { background-color: rgba(15, 23, 42, .45) !important; padding: 1rem; }
    :is(#rejectTaskModal, #reviseTaskModal) > div { max-width: 26rem !important; padding: 1.5rem !important; border-radius: 1rem !important; box-shadow: 0 20px 25px -5px rgba(15, 23, 42, .15), 0 8px 10px -6px rgba(15, 23, 42, .1); }
    /* round icon, title and one line of explanation */
    :is(#rejectTaskModal, #reviseTaskModal) > div::before { display: flex; align-items: center; justify-content: center; width: 3rem; height: 3rem; margin: 0 auto; border-radius: 999px; font-family: "Font Awesome 6 Free"; font-weight: 900; font-size: 1.125rem; }
    #rejectTaskModal > div::before { content: "\f00d"; background: #fef2f2; color: #dc2626; }
    #reviseTaskModal > div::before { content: "\f2ea"; background: #fffbeb; color: #d97706; }
    :is(#rejectTaskModal, #reviseTaskModal) h2 { margin: 1rem 0 0 !important; text-align: center; font-size: 0 !important; }
    :is(#rejectTaskModal, #reviseTaskModal) h2::before { display: block; font-size: 1.125rem; font-weight: 600; line-height: 1.4; color: #111827; }
    :is(#rejectTaskModal, #reviseTaskModal) h2::after { display: block; margin-top: .375rem; font-size: .875rem; font-weight: 400; line-height: 1.4; color: #6b7280; }
    #rejectTaskModal h2::before { content: "Reject"; }
    #rejectTaskModal h2::after { content: "Write the reason for rejecting."; }
    #reviseTaskModal h2::before { content: "Send back for revision"; }
    #reviseTaskModal h2::after { content: "Write what needs to be fixed."; }
    .dark :is(#rejectTaskModal, #reviseTaskModal) h2::before { color: #f3f4f6; }

    :is(#rejectReason, #reviseReason) { display: block; width: 100%; margin-top: 1.25rem !important; min-height: 5.5rem; padding: .625rem .875rem !important; border: 1px solid #e5e7eb !important; border-radius: .75rem !important; background: #f8fafc; font-size: .875rem; resize: none; box-shadow: none !important; }
    :is(#rejectReason, #reviseReason):focus { border-color: #3b82f6 !important; background: #fff; }
    .dark :is(#rejectReason, #reviseReason) { border-color: rgba(255, 255, 255, .1) !important; background: rgba(255, 255, 255, .05); }

    /* two equal buttons: Cancel outlined, the action solid */
    :is(#rejectTaskModal, #reviseTaskModal) > div > div:last-child { display: flex !important; gap: .5rem; margin-top: 1.25rem !important; }
    :is(#cancelRejectBtn, #cancelReviseBtn, #confirmRejectBtn, #confirmReviseBtn) { flex: 1 1 0; display: inline-flex; align-items: center; justify-content: center; height: 2.5rem; padding: 0 1rem !important; border-radius: .5rem !important; font-size: .875rem; font-weight: 500; }
    :is(#cancelRejectBtn, #cancelReviseBtn) { border: 1px solid #e5e7eb !important; background: transparent !important; color: #4b5563 !important; }
    :is(#cancelRejectBtn, #cancelReviseBtn):hover { background: #f9fafb !important; }
    .dark :is(#cancelRejectBtn, #cancelReviseBtn) { border-color: rgba(255, 255, 255, .1) !important; color: #d1d5db !important; }
    .dark :is(#cancelRejectBtn, #cancelReviseBtn):hover { background: rgba(255, 255, 255, .05) !important; }
    #confirmRejectBtn { background: #dc2626 !important; color: #fff !important; }
    #confirmRejectBtn:hover { background: #ef4444 !important; }
    #confirmReviseBtn { background: #d97706 !important; color: #fff !important; }
    #confirmReviseBtn:hover { background: #f59e0b !important; }
</style>
<script>
    /* kind: approve | revise | reject. Resolves like Swal.fire(); for revise / reject, value is the reason. */
    window.approvalDialog = function (kind, docNo) {
        const [title, text, button, icon, tint, solid] = {
            approve: ['Approve document', 'This approves your step.', 'Approve', 'fa-check', 'bg-emerald-50! text-emerald-600!', 'bg-emerald-600 hover:bg-emerald-500 focus-visible:ring-emerald-500'],
            revise: ['Send back for revision', 'Write what needs to be fixed.', 'Send back', 'fa-rotate-left', 'bg-amber-50! text-amber-600!', 'bg-amber-600 hover:bg-amber-500 focus-visible:ring-amber-500'],
            reject: ['Reject document', 'Write the reason for rejecting.', 'Reject', 'fa-xmark', 'bg-red-50! text-red-600!', 'bg-red-600 hover:bg-red-500 focus-visible:ring-red-500'],
        }[kind];
        const btn = 'h-10 flex-1 rounded-lg text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 ';
        const reason = kind === 'approve' ? {} : {
            input: 'textarea', inputLabel: 'Reason', inputPlaceholder: 'Write the reason', inputAttributes: { maxlength: 500, rows: 3, autocomplete: 'off' },
            inputValidator: v => (v && v.trim()) ? null : 'Please write the reason.',
        };

        return Swal.fire({
            ...reason, title, text: docNo ? docNo + ' · ' + text : text, width: '26rem', showCancelButton: true, confirmButtonText: button, cancelButtonText: 'Cancel', reverseButtons: true, buttonsStyling: false,
            iconHtml: '<i class="fa-solid ' + icon + '"></i>',
            customClass: {
                popup: 'rounded-2xl! p-6! shadow-xl! dark:bg-slate-900!',
                icon: 'm-0! mx-auto! flex! h-12! w-12! items-center! justify-center! rounded-full! border-0! text-lg! ' + tint,
                title: 'p-0! pt-4! text-lg! font-semibold! leading-snug! text-gray-900! dark:text-gray-100!',
                htmlContainer: 'm-0! mt-1.5! p-0! text-sm! text-gray-500!',
                inputLabel: 'm-0! mt-5! mb-1.5! justify-start! text-xs! font-semibold! text-gray-600! dark:text-gray-300!',
                input: 'm-0! w-full! resize-none! rounded-xl! border! border-gray-200! bg-slate-50! px-3.5! py-2.5! text-sm! text-gray-900! shadow-none! focus:border-blue-500! focus:bg-white! dark:border-white/10! dark:bg-white/5! dark:text-gray-100!',
                validationMessage: 'm-0! mt-2! rounded-lg! bg-red-50! py-2! text-xs! text-red-700!',
                actions: 'mt-5! flex w-full! flex-nowrap! gap-2',
                cancelButton: btn + 'border border-gray-200 text-gray-600 hover:bg-gray-50 focus-visible:ring-gray-300 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5',
                confirmButton: btn + 'text-white ' + solid,
            },
        });
    };
</script>
