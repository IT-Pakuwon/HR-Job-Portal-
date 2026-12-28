<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    <div id="sendApprovalEmail" class="max-w-9xl mx-auto w-full p-2"
        data-users="{{ route('send-email.users') }}" data-pending="{{ route('send-email.pending') }}" data-send="{{ route('send-email.send') }}"
        data-customer-list="{{ route('send-email.customer.index') }}" data-customer-import="{{ route('send-email.customer.import') }}" data-customer-send="{{ route('send-email.customer.send') }}">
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
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">Email List</h2>
                    <button id="customerCompose" type="button" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white"><i class="fas fa-pen mr-1" aria-hidden="true"></i> Compose</button>
                </div>
                <div class="overflow-x-auto px-5 pb-5">
                    <table id="customerEmailTable" class="w-full text-sm text-gray-700 dark:text-gray-200">
                        <thead><tr><th>No</th><th>Email To</th><th>Email CC</th><th>Subject</th><th>Status Email</th><th>Created At</th></tr></thead>
                    </table>
                </div>
            </section>
        </div>
        <dialog id="customerEmailDialog" aria-labelledby="customerEmailTitle" class="w-full rounded-lg bg-white p-0 text-gray-800 backdrop:bg-black/50 dark:bg-gray-800 dark:text-gray-100" style="position:fixed;inset:0;margin:auto;max-width:min(48rem,calc(100vw - 2rem));max-height:90vh;overflow-y:auto;">
            <form id="customerEmailForm" class="space-y-4 p-5">
                <header class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                    <h2 id="customerEmailTitle" class="text-base font-semibold">Compose Email Customer</h2>
                    <button type="button" id="customerEmailClose" title="Close" aria-label="Close" class="h-8 w-8 rounded hover:bg-gray-100 dark:hover:bg-gray-700"><i class="fas fa-times"></i></button>
                </header>
                <label class="block text-sm">From<input type="text" value="{{ config('mail.from.address') }}" readonly class="mt-1 w-full rounded-md border-gray-300 bg-gray-100 dark:bg-gray-700"></label>
                <div><label for="customerEmailTo" class="block text-sm">To</label><textarea id="customerEmailTo" name="to" required rows="3" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></textarea>
                    <label class="mt-2 inline-flex cursor-pointer items-center rounded-md border border-gray-300 px-3 py-2 text-sm"><i class="fas fa-file-excel mr-2"></i> Import Email<input type="file" id="customerEmailImport" accept=".xlsx,.xls" class="hidden"></label>
                    <span id="customerImportStatus" role="status" class="ml-2 text-sm text-gray-500"></span>
                </div>
                <label class="block text-sm">Cc<input type="text" name="cc" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></label>
                <label class="block text-sm">Subject<input type="text" name="subject" maxlength="255" required class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></label>
                <label class="block text-sm">Message<textarea name="body" rows="8" required class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-700"></textarea></label>
                <label class="block text-sm">Attachment<input type="file" name="attachment" class="mt-1 block w-full text-sm"></label>
                <footer class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <button type="button" id="customerEmailCancel" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancel</button>
                    <button type="submit" id="customerEmailSubmit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Send Email</button>
                </footer>
            </form>
        </dialog>
    </div>
    <script src="{{ asset('assets/js/workflow/send-email.js') }}?v={{ filemtime(public_path('assets/js/workflow/send-email.js')) }}"></script>
</x-app-layout>
