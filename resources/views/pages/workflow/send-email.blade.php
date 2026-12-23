<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    <div id="sendApprovalEmail" class="max-w-9xl mx-auto w-full p-2"
        data-users="{{ route('send-email.users') }}" data-pending="{{ route('send-email.pending') }}" data-send="{{ route('send-email.send') }}">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
            <header class="set-head flex items-center border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                <h1 class="set-title"><span class="set-ico"><i class="fa-solid fa-envelope"></i></span><span>Send Email<span class="set-hint">Pending approval</span></span></h1>
            </header>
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
        </div>
    </div>
    <script src="{{ asset('assets/js/workflow/send-email.js') }}?v={{ filemtime(public_path('assets/js/workflow/send-email.js')) }}"></script>
</x-app-layout>
