<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.snow.min.css">
    <style>
        #customerEmailDialog .ql-toolbar.ql-snow { border-color: #d1d5db; border-radius: 6px 6px 0 0; background: #f8fafc; }
        #customerEmailDialog .ql-container.ql-snow { border-color: #d1d5db; border-radius: 0 0 6px 6px; font-size: 14px; height: 180px; }
        #customerEmailDialog .ql-editor { height: 100%; overflow-y: auto; overflow-wrap: anywhere; }
        .customer-compose-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 1rem; align-items: start; }
        .customer-compose-column { display: flex; flex-direction: column; gap: .75rem; min-width: 0; }
        .customer-email-views { display: inline-flex; gap: 4px; padding: 4px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f1f5f9; }
        .customer-email-views button { display: inline-flex; align-items: center; gap: 8px; min-height: 36px; padding: 0 14px; border: 0; border-radius: 5px; background: transparent; color: #475569; font-size: 13px; font-weight: 600; white-space: nowrap; }
        .customer-email-views button[aria-pressed="true"] { background: #0f766e !important; color: #fff !important; box-shadow: 0 1px 3px rgba(0, 0, 0, .18); }
        .customer-email-views button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
        .dark .customer-email-views { background: #1f2937; border-color: #4b5563; }
        .dark .customer-email-views button { color: #e5e7eb; }
        @media (max-width: 767px) { .customer-compose-grid { grid-template-columns: minmax(0, 1fr); } }
        .dark #customerEmailDialog .ql-toolbar.ql-snow { background: #e5e7eb; }
        .dark #customerEmailDialog .ql-editor { background: #374151; color: #f3f4f6; }
        #customerAttachmentInput::file-selector-button { margin-right: .75rem; border: 1px solid #99d9cd; border-radius: 5px; background: #e6f7f3; color: #087b70; padding: .55rem .85rem; font-weight: 600; cursor: pointer; }
        #customerAttachmentInput { width: 100%; color: #4b5563; font-size: .875rem; }
        .dark #customerAttachmentInput { color: #e5e7eb; }
    </style>
    <div id="sendApprovalEmail" class="max-w-9xl mx-auto w-full p-2"
        data-users="{{ route('send-email.users') }}" data-pending="{{ route('send-email.pending') }}" data-send="{{ route('send-email.send') }}"
        data-customer-list="{{ route('send-email.customer.index') }}" data-customer-import="{{ route('send-email.customer.import') }}" data-customer-send="{{ route('send-email.customer.send') }}" data-customer-history="{{ route('send-email.customer.history') }}">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
            <header class="set-head flex items-center border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                <h1 class="set-title"><span class="set-ico"><i class="fa-solid fa-envelope"></i></span><span>Send Email</span></h1>
            </header>
            <div class="flex flex-wrap gap-5 border-b border-gray-200 px-5 pt-3 dark:border-gray-700" role="tablist" aria-label="Send Email">
                <button type="button" id="approvalEmailTab" role="tab" aria-selected="true" aria-controls="approvalEmailPanel" class="border-b-2 border-indigo-600 px-1 py-2 text-sm font-semibold text-indigo-600">Send Email Approval</button>
                <button type="button" id="customerEmailTab" role="tab" aria-selected="false" aria-controls="customerEmailPanel" tabindex="-1" class="border-b-2 border-transparent px-1 py-2 text-sm font-semibold text-gray-500">Send Email Customer</button>
            </div>
            <section id="approvalEmailPanel" role="tabpanel" aria-labelledby="approvalEmailTab">
            <form id="approvalEmailSearch" class="flex flex-wrap items-end gap-3 px-5 pt-4 pb-4">
                <div class="min-w-0 flex-1" style="min-width:min(100%,20rem);max-width:44rem;">
                    <label for="approvalEmailUser" class="mb-1 block text-sm font-medium text-gray-700 dark:text-white">Nama</label>
                    <select id="approvalEmailUser" class="w-full"><option value=""></option></select>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button id="approvalEmailFind" type="submit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"><i class="fas fa-search mr-1" aria-hidden="true"></i>Cari</button>
                    <button id="approvalEmailSend" type="button" disabled class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i><span>Send Email</span></button>
                </div>
            </form>
            <div id="approvalEmailNotice" role="status" class="mx-5 mb-4 hidden border-l-4 border-indigo-400 bg-gray-50 px-4 py-3 text-sm text-gray-700 dark:bg-gray-800 dark:text-gray-200"></div>
            <div class="flex flex-wrap gap-x-8 gap-y-2 border-y border-gray-100 bg-gray-50/70 px-5 py-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300">
                <span>Notification Email: <strong id="approvalEmailRecipient" class="break-all text-gray-800 dark:text-gray-100">-</strong></span>
                <span>Pending Approval: <strong id="approvalEmailTotal" class="text-gray-800 dark:text-gray-100">0</strong></span>
            </div>
            <div class="overflow-x-auto px-4 py-4 sm:px-5">
                <table id="approvalEmailTable" class="w-full text-sm text-gray-700 dark:text-gray-200">
                    <thead><tr>
                        @foreach (['Document', 'Document ID', 'Company', 'Department', 'Previous Approval Date', 'Created By', 'Description'] as $heading)
                            <th class="px-3 py-3 text-left">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                </table>
            </div>
            </section>
            <section id="customerEmailPanel" role="tabpanel" aria-labelledby="customerEmailTab" class="hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">Email List</h2>
                        <div class="customer-email-views" role="group" aria-label="Tampilan daftar email">
                            <button type="button" id="customerActiveView" aria-pressed="true"><i class="fas fa-inbox" aria-hidden="true"></i> Email Aktif</button>
                            <button type="button" id="customerHistoryView" aria-pressed="false"><i class="fas fa-archive" aria-hidden="true"></i> History</button>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button id="customerArchiveAll" type="button" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold dark:border-gray-600"><i class="fas fa-archive mr-1" aria-hidden="true"></i> Move All to History</button>
                        <button id="customerCompose" type="button" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-pen mr-1" aria-hidden="true"></i> Compose</button>
                    </div>
                </div>
                <div class="overflow-x-auto px-5 pb-5">
                    <table id="customerEmailTable" class="w-full text-sm text-gray-700 dark:text-gray-200">
                        <thead><tr><th>No</th><th>Email To</th><th>Email CC</th><th>Subject</th><th>Status Email</th><th>Created At</th><th>Action</th></tr></thead>
                    </table>
                </div>
            </section>
        </div>
        <dialog id="customerEmailDialog" aria-labelledby="customerEmailTitle" class="w-full rounded-lg bg-white p-0 text-gray-800 backdrop:bg-black/50 dark:bg-gray-800 dark:text-gray-100" style="position:fixed;inset:0;margin:auto;max-width:min(64rem,calc(100vw - 2rem));max-height:calc(100vh - 2rem);overflow-y:auto;">
            <form id="customerEmailForm" class="p-5">
                <header class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                    <h2 id="customerEmailTitle" class="text-base font-semibold">Compose Email Customer</h2>
                    <button type="button" id="customerEmailClose" title="Close" aria-label="Close" class="h-8 w-8 rounded hover:bg-gray-100 dark:hover:bg-gray-700"><i class="fas fa-times"></i></button>
                </header>
                <div class="customer-compose-grid mt-4">
                    <div class="customer-compose-column">
                        <label class="block text-sm">From<input type="email" name="from" value="{{ config('mail.blast_from.address') }}" maxlength="255" required class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></label>
                        <div><label for="customerEmailTo" class="block text-sm">To</label><textarea id="customerEmailTo" name="to" required rows="2" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></textarea>
                            <label class="mt-2 inline-flex cursor-pointer items-center rounded-md border border-gray-300 px-3 py-2 text-sm"><i class="fas fa-file-excel mr-2"></i> Import Email<input type="file" id="customerEmailImport" accept=".xlsx,.xls" class="hidden"></label>
                            <a href="{{ route('send-email.customer.template') }}" class="mt-2 inline-flex items-center rounded-md border border-gray-300 px-3 py-2 text-sm text-teal-700 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-gray-700"><i class="fas fa-download mr-2"></i> Download Template</a>
                            <span id="customerImportStatus" role="status" class="ml-2 text-sm text-gray-500"></span>
                        </div>
                        <label class="block text-sm">Cc<input type="text" name="cc" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></label>
                        <label class="block text-sm">Subject<input type="text" name="subject" maxlength="255" required class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></label>
                    </div>
                    <div class="customer-compose-column">
                        <div>
                            <label for="customerMessageEditor" class="mb-1 block text-sm font-medium">Message</label>
                            <div id="customerMessageEditor" aria-label="Message"></div>
                            <textarea id="customerMessageFallback" name="body" rows="8" class="mt-1 hidden w-full rounded-md border-gray-300 dark:bg-gray-700"></textarea>
                        </div>
                        <div>
                            <label for="customerAttachmentInput" class="mb-2 block text-sm font-medium">Attachment</label>
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-600 dark:bg-gray-700">
                                <input type="file" id="customerAttachmentInput" name="attachment">
                            </div>
                        </div>
                    </div>
                </div>
                <footer class="mt-4 flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <button type="button" id="customerEmailCancel" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancel</button>
                    <button type="submit" id="customerEmailSubmit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Send Email</button>
                </footer>
            </form>
        </dialog>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.min.js"></script>
    <script src="{{ asset('assets/js/workflow/send-email.js') }}?v={{ filemtime(public_path('assets/js/workflow/send-email.js')) }}"></script>
</x-app-layout>
