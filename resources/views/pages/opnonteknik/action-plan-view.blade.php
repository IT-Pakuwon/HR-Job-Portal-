<x-app-layout>
    <div class="max-w-9xl mx-auto w-full space-y-3 p-2" x-data="opntApView()" x-init="init()">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Action Plan', 'url' => route('opnonteknik.ap')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions :status="$doc->status" :is-approver="$canAct" :is-creator="false" />
        </x-breadcrumb>

        <p x-show="actError" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700" x-text="actError"></p>

        <div class="grid grid-cols-1 items-stretch gap-3 xl:grid-cols-2">
            {{-- document header + what was done --}}
            <div class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-gray-50 px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                    <h1 class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                        <span class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">ID</span>
                        <span class="font-mono">{{ $doc->doc_no }}</span>
                    </h1>
                    @php
                        $tone = ['C' => 'bg-green-100 text-green-700', 'P' => 'bg-blue-100 text-blue-700', 'R' => 'bg-red-100 text-red-700', 'D' => 'bg-orange-100 text-orange-700', 'X' => 'bg-gray-200 text-gray-600'][$doc->status] ?? 'bg-yellow-100 text-yellow-700';
                    @endphp
                    <span class="inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold {{ $tone }}">{{ $statusName }}</span>
                </header>

                <div class="px-4 py-2">
                    <div class="grid grid-cols-1 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach ([
                            ['fa-regular fa-building', 'Company', $company],
                            ['fa-solid fa-sitemap', 'Department', $department],
                            ['fa-regular fa-calendar', 'Plan Year', $doc->plan_year],
                            ['fa-regular fa-user', 'PIC', $pic ?: '-'],
                            ['fa-regular fa-calendar-check', 'Planned Date', $doc->plan_date ? \Carbon\Carbon::parse($doc->plan_date)->format('d M Y') : '-'],
                            ['fa-solid fa-check', 'Done On', $doc->done_date ? \Carbon\Carbon::parse($doc->done_date)->format('d M Y') : '-'],
                            ['fa-regular fa-user', 'Created By', $doc->created_by ?: '-'],
                            ['fa-regular fa-clock', 'Created At', $doc->created_at ? \Carbon\Carbon::parse($doc->created_at)->format('d M Y H:i') : '-'],
                        ] as [$icon, $label, $value])
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-36"><i class="{{ $icon }} w-5 text-center text-gray-400"></i><span>{{ $label }}</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1">{{ $value }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-gray-100 px-6 py-3 dark:border-white/[0.06]">
                    @if ($path)
                        <p class="text-xs text-gray-500">{{ $path }}</p>
                    @endif
                    <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ $item->name }}</h2>
                </div>

                <div class="border-t border-gray-100 px-6 py-3 dark:border-white/[0.06]">
                    <div class="mb-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">What was done</div>
                    <div class="ap-rich break-words text-sm text-gray-800 dark:text-gray-200">{!! $doc->remark !!}</div>
                </div>

            </div>

            {{-- Approval Details / Message --}}
            <div class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                <header class="flex items-center border-b border-gray-100 bg-gray-50/70 px-4 py-2 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <nav class="flex flex-grow">
                        <template x-for="t in [{ k: 'approval', label: 'Approval Details', n: 0 }, { k: 'msg', label: 'Message', n: comments.length }]" :key="t.k">
                            <button type="button" @click="tab = t.k"
                                :class="tab === t.k ? 'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                <span x-text="t.label"></span>
                                <span x-show="t.n > 0" class="ml-1 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[0.625rem] font-bold leading-none text-white" x-text="t.n > 99 ? '99+' : t.n"></span>
                            </button>
                        </template>
                    </nav>
                </header>

                <div x-show="tab === 'approval'" class="flex min-h-0 flex-1 flex-col overflow-y-auto px-4">
                    @if ($note)
                        <p class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-sm text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <b>{{ ['CANCEL' => 'Cancelled', 'REJECT' => 'Rejected', 'REVISE' => 'Sent back for revision'][$note['type']] ?? $note['type'] }}</b>
                            by {{ $note['by'] }}: {{ $note['text'] }}
                        </p>
                    @endif
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 text-xs uppercase tracking-wide text-gray-500 dark:border-white/[0.06] dark:text-gray-400">
                                <th class="w-16 p-3 text-left font-semibold">Level</th>
                                <th class="p-3 text-left font-semibold">Name</th>
                                <th class="p-3 text-left font-semibold">Date</th>
                                <th class="p-3 text-left font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($approval as $a)
                                @php
                                    $pill = ['A' => 'bg-green-500', 'R' => 'bg-red-500', 'D' => 'bg-blue-500'][$a['status']] ?? ($a['aprv_datebefore'] ? 'bg-yellow-500' : 'bg-gray-500');
                                    $label = ['A' => 'Approved', 'R' => 'Rejected', 'D' => 'Revise'][$a['status']] ?? ($a['aprv_datebefore'] ? 'Waiting Approval' : 'Not yet');
                                @endphp
                                <tr class="border-b border-gray-100 dark:border-white/[0.06]">
                                    <td class="px-3 py-2">{{ (int) $a['aprv_leveling'] }}</td>
                                    <td class="px-3 py-2">{{ $a['aprv_name'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-2">{{ $a['aprv_dateafter'] ? \Carbon\Carbon::parse($a['aprv_dateafter'])->format('d M Y H:i') : '-' }}</td>
                                    <td class="px-3 py-2"><span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold text-white {{ $pill }}">{{ $label }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-4 text-center italic text-gray-500 dark:text-gray-400">No approval line.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div x-show="tab === 'msg'" x-cloak class="flex min-h-0 flex-1 flex-col">
                    <p x-show="msgErr" class="mx-4 mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700" x-text="msgErr"></p>
                    <div class="max-h-72 flex-1 space-y-2 overflow-y-auto p-4">
                        <p x-show="!comments.length" class="py-4 text-center text-sm italic text-gray-500 dark:text-gray-400">No comments yet.</p>
                        <template x-for="m in comments" :key="m.id">
                            <div class="rounded-lg bg-gray-100 p-3 dark:bg-gray-700">
                                <p class="text-sm font-semibold">
                                    <span x-text="m.name || m.username"></span>
                                    <span x-show="['CANCEL', 'REJECT', 'REVISE'].includes(m.message_type)" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[0.625rem] font-bold uppercase text-amber-800" x-text="m.message_type"></span>
                                    <span class="text-sm font-normal text-gray-500 dark:text-gray-400" x-text="'(' + fmtDT(m.message_date || m.created_at) + ')'"></span>
                                </p>
                                <p class="whitespace-pre-line break-words text-gray-800 dark:text-gray-200" x-html="highlightMentions(m.message)"></p>
                            </div>
                        </template>
                    </div>
                    <div class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                        <input type="text" id="apMsgInput" x-ref="msgInput" autocomplete="off" maxlength="500" placeholder="Write a comment... type @ to mention" class="flex-1 rounded-lg bg-gray-100 p-3 text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                        <button type="button" @click="post()" :disabled="posting" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60">Post</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Evidence: its own card, full width --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-paperclip"></i></span>
                <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Evidence</h2>
                <span class="ml-auto rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ count($files) }}</span>
            </header>
            <div class="p-5">
                    
                    @php $images = collect($files)->where('image', true); @endphp
                    @if ($images->isNotEmpty())
                        <div class="mb-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
                            @foreach ($images as $f)
                                <a href="{{ $f['url'] }}" target="_blank" rel="noopener" title="{{ $f['name'] }}" class="group block overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5">
                                    <img src="{{ $f['url'] }}" alt="{{ $f['name'] }}" loading="lazy" class="h-40 w-full object-cover transition group-hover:opacity-90">
                                    <span class="block truncate px-2 py-1 text-xs text-gray-600 dark:text-gray-300">{{ $f['name'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @forelse (collect($files)->where('image', false) as $f)
                        <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="mb-1 flex items-center gap-2 text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                            <i class="fa-regular fa-file-lines"></i><span class="break-all">{{ $f['name'] }}</span>
                            @if ($f['size'])<span class="text-xs font-normal text-gray-400">{{ number_format($f['size'] / 1024, 0) }} KB</span>@endif
                        </a>
                    @empty
                        @if ($images->isEmpty())<p class="text-sm text-gray-400">No files.</p>@endif
                    @endforelse
            </div>
        </section>
    </div>

    <style>
        .ap-rich ul { list-style: disc; padding-left: 1.25rem; }
        .ap-rich ol { list-style: decimal; padding-left: 1.25rem; }
        .ap-rich p { margin-bottom: .25rem; }
    </style>
    <script src="{{ asset('assets/js/shared/mention-autocomplete.js') }}"></script>
    <script>
        function opntApView() {
            const docNo = @json($doc->doc_no), docId = @json($doc->id);
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            const base = "{{ url('operation-non-teknik/action-plan/doc') }}";
            return {
                tab: 'approval', busy: false, actError: '', comments: [], msgErr: '', posting: false,
                async init() {
                    // Approve / Revise / Reject are the shared approval-actions buttons in the breadcrumb
                    [['approveBtn', 'approve'], ['reviseBtn', 'revise'], ['rejectBtn', 'reject']].forEach(([id, kind]) => {
                        document.getElementById(id)?.addEventListener('click', () => { if (!this.busy) this.act(kind); });
                    });
                    this.loadComments();
                    if (window.attachMentionAutocomplete && window.jQuery) {
                        attachMentionAutocomplete({ inputSelector: '#apMsgInput', fetchUrlFn: () => '/mentionable-users/ACT/' + encodeURIComponent(docNo) });
                        jQuery(document).on('keydown', '#apMsgInput', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); this.post(); } });
                    }
                },
                fmtDT(v) {
                    if (!v) return '';
                    const t = new Date(String(v).replace(' ', 'T'));
                    if (isNaN(t)) return String(v);
                    return t.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' + t.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
                },
                async loadComments() {
                    const res = await fetch('/comments/ACT/' + encodeURIComponent(docNo), { headers });
                    if (res.ok) this.comments = ((await res.json()).comments || []).filter(m => m.message_type !== 'NOTE');
                    else this.msgErr = 'Could not load the messages (' + res.status + ').';
                },
                async post() {
                    const box = this.$refs.msgInput, text = (box ? box.value : '').trim();
                    if (!text) return;
                    this.msgErr = ''; this.posting = true;
                    try {
                        const res = await fetch('/comments/ACT/' + encodeURIComponent(docNo), { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ comment: text }) });
                        const out = await res.json().catch(() => ({}));
                        if (!res.ok) this.msgErr = out.message || 'Could not send (' + res.status + ').';
                        else { if (box) box.value = ''; await this.loadComments(); }
                    } catch (e) { this.msgErr = 'Could not send.'; }
                    this.posting = false;
                },
                /** Approve / Revise / Reject; the last two ask for a reason. */
                async act(kind) {
                    let reason = '';
                    if (kind !== 'approve') {
                        if (window.Swal) {
                            const out = await Swal.fire({ icon: 'warning', title: (kind === 'reject' ? 'Reject ' : 'Revise ') + docNo + '?', input: 'text', inputPlaceholder: 'Reason (required)',
                                inputValidator: v => (v && v.trim()) ? null : 'Please type the reason', showCancelButton: true, confirmButtonText: kind === 'reject' ? 'Reject' : 'Send back', confirmButtonColor: kind === 'reject' ? '#dc2626' : '#d97706' });
                            if (!out.isConfirmed) return;
                            reason = out.value;
                        } else { reason = prompt('Reason (required)') || ''; if (!reason.trim()) return; }
                    } else if (window.Swal) {
                        const out = await Swal.fire({ icon: 'question', title: 'Approve ' + docNo + '?', showCancelButton: true, confirmButtonText: 'Approve', confirmButtonColor: '#059669' });
                        if (!out.isConfirmed) return;
                    } else if (!confirm('Approve ' + docNo + '?')) return;
                    this.busy = true; this.actError = '';
                    const res = await fetch(base + '/' + docId + '/' + kind, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ reason }) });
                    this.busy = false;
                    if (!res.ok) { const j = await res.json().catch(() => ({})); this.actError = j.message || 'Could not ' + kind + ' (' + res.status + ').'; return; }
                    location.reload();
                },
            };
        }
    </script>
</x-app-layout>
