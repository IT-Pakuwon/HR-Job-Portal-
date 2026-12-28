<x-app-layout>
    @include('pages.opnonteknik.partials.daily-styles')

    <div class="max-w-9xl mx-auto w-full space-y-3 p-2" x-data="opntDailyView()" x-init="init()">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'url' => route('dashboard')],
            ['label' => 'Daily Parking', 'url' => route('opnonteknik.daily')],
            ['label' => 'Show Details'],
        ]">
            <x-approval-actions
                :status="$status"
                :is-approver="$canAct"
                :is-creator="$isCreator"
                :require-edit-access-on-revise="true"
                :edit-url="url('editdaily-parking/' . $eid)"
            />
        </x-breadcrumb>

        <p x-show="loading" class="p-6 text-center text-sm text-gray-400">Loading...</p>
        <p x-show="error" class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700" x-text="error"></p>

        <template x-if="d && !loading">
            <div class="space-y-3">
                <div class="flex flex-col gap-3">
                {{-- Column 1: document header + key figures. Column 2: Approval Details / Attachment / Message tabs --}}
                <div class="grid grid-cols-1 items-stretch gap-3 xl:grid-cols-2">
                <div class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    {{-- header: same layout as the SPPB detail (ID badge + number on the left, status + action on the right) --}}
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-gray-50 px-6 py-2 dark:border-gray-700 dark:bg-gray-700">
                        <h1 class="flex items-center gap-2 text-sm font-bold text-gray-800 dark:text-gray-100">
                            <span class="inline-flex items-center rounded-md bg-purple-100 px-2 py-1 text-sm font-semibold text-purple-700">ID</span>
                            <span class="font-mono" x-text="d.report.doc_no"></span>
                        </h1>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center rounded-full px-4 py-1 text-sm font-semibold" :class="statusClass(d.report.status)" x-text="d.report.status_name"></span>
                            <a :href="cfg.urlPdf + '/' + cfg.eid" target="_blank" class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-4 py-1 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Print PDF</a>
                        </div>
                    </header>

                    {{-- details: label (icon + name) and value on one row, two columns --}}
                    <div class="flex flex-1 flex-col px-4 py-2">
                        <div class="grid grid-cols-1 gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-regular fa-building w-5 text-center text-gray-400"></i><span>Company</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="companyName()"></span>
                            </div>
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-solid fa-sitemap w-5 text-center text-gray-400"></i><span>Department</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="cfg.departments[d.scope.department_id] || d.scope.department_id"></span>
                            </div>
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-regular fa-calendar w-5 text-center text-gray-400"></i><span>Date</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="dateLabel()"></span>
                            </div>
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-regular fa-sun w-5 text-center text-gray-400"></i><span>Day</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="d.day.type + (d.day.holiday ? ' · ' + d.day.holiday : '')"></span>
                            </div>
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-regular fa-user w-5 text-center text-gray-400"></i><span>Created By</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="d.report.created_by || '-'"></span>
                            </div>
                            <div class="flex flex-col gap-1 p-2 sm:flex-row sm:items-center sm:gap-3">
                                <div class="flex items-center gap-2 text-gray-500 sm:min-w-40"><i class="fa-regular fa-clock w-5 text-center text-gray-400"></i><span>Created At</span></div>
                                <span class="break-words font-medium text-gray-900 dark:text-gray-300 sm:flex-1" x-text="fmtDT(d.report.created_at) || '-'"></span>
                            </div>
                        </div>

                        {{-- key figures --}}
                        <div class="mt-auto grid grid-cols-2 border-t border-gray-100 pt-2 md:grid-cols-5 dark:border-white/[0.06]">
                            <template x-for="(k, i) in kpis()" :key="k.label">
                                <div class="px-2 py-2" :class="i ? 'md:border-l border-gray-100 dark:border-white/[0.06]' : ''">
                                    <div class="truncate text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400" x-text="k.label"></div>
                                    <div class="mt-0.5 truncate text-lg font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="k.value"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Column 2: Approval Details / Attachment / Message (same look as the SPPB detail tabs) --}}
                <div class="dpkr-tabs flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]" x-data="{ tabsOpen: true }">
                    <header class="flex items-center border-b border-gray-100 bg-gray-50/70 px-4 py-2 dark:border-white/[0.06] dark:bg-white/[0.03]">
                        <nav class="flex flex-grow">
                            <template x-for="t in [{ k: 'approval', label: 'Approval Details', n: 0 }, { k: 'files', label: 'Attachment', n: 0 }, { k: 'msg', label: 'Message', n: comments.length }, { k: 'notes', label: 'Notes', n: 0 }]" :key="t.k">
                                <button type="button" @click="tab = t.k; tabsOpen = true"
                                    :class="tab === t.k ? 'border-b-2 border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-b-2 border-transparent text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-gray-100'"
                                    class="flex-1 px-4 py-2 text-center text-sm font-medium transition-colors duration-200">
                                    <span x-text="t.label"></span>
                                    <span x-show="t.n > 0" class="ml-1 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[0.625rem] font-bold leading-none text-white dark:bg-indigo-500" x-text="t.n > 99 ? '99+' : t.n"></span>
                                </button>
                            </template>
                        </nav>
                        <button type="button" @click="tabsOpen = !tabsOpen" class="ml-3 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-400 text-[0.625rem] font-bold leading-none text-indigo-950 transition hover:brightness-110 dark:bg-indigo-500 dark:text-indigo-50"
                            x-text="tabsOpen ? '−' : '+'" :title="tabsOpen ? 'Minimize' : 'Restore'"></button>
                    </header>

                    <div class="flex min-h-0 flex-1 flex-col" x-show="tabsOpen">
                        {{-- Approval Details --}}
                        <div x-show="tab === 'approval'" class="flex min-h-0 flex-1 flex-col overflow-y-auto px-4">
                            <p x-show="actError" class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700" x-text="actError"></p>
                            <p x-show="d.report.note" class="mt-3 rounded-md bg-gray-50 px-3 py-2 text-sm text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                <b x-text="({ CANCEL: 'Cancelled', REJECT: 'Rejected', REVISE: 'Sent back for revision' })[d.report.note && d.report.note.type]"></b>
                                by <span x-text="d.report.note && d.report.note.by"></span>: <span x-text="d.report.note && d.report.note.text"></span>
                            </p>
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
                                    <template x-for="(a, i) in approval" :key="i">
                                        <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-white/[0.06] dark:hover:bg-white/[0.04]">
                                            <td class="px-3 py-2" x-text="Number(a.aprv_leveling)"></td>
                                            <td class="px-3 py-2" x-text="a.aprv_name"></td>
                                            <td class="whitespace-nowrap px-3 py-2" x-text="fmtDT(a.aprv_dateafter) || '-'"></td>
                                            <td class="px-3 py-2"><span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-sm font-semibold text-white" :class="stepPill(a)" x-text="stepPillLabel(a)"></span></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!approval.length"><td colspan="4" class="p-4 text-center italic text-gray-500 dark:text-gray-400">No approval yet. The approval line starts when the report is submitted.</td></tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- Attachment: only the creator uploads, 5 MB per file --}}
                        <div x-show="tab === 'files'" class="flex min-h-0 flex-1 flex-col overflow-y-auto px-4">
                            <p x-show="fileErr" class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700" x-text="fileErr"></p>
                            <table class="w-full text-sm">
                                <thead class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    <tr class="border-b border-gray-100 dark:border-white/[0.06]">
                                        <th class="p-3 text-left font-semibold">Filename</th>
                                        <th class="p-3 text-left font-semibold">Created By</th>
                                        <th class="p-3 text-left font-semibold">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="f in files" :key="f.id">
                                        <tr class="border-b border-gray-100 hover:bg-gray-50 dark:border-white/[0.06] dark:hover:bg-white/[0.04]">
                                            <td class="px-3 py-2"><a :href="f.url || '#'" target="_blank" rel="noopener" class="flex items-center gap-2 font-medium text-indigo-600 hover:underline dark:text-indigo-400">📎 <span x-text="f.name"></span></a></td>
                                            <td class="px-3 py-2" x-text="f.created_by || '-'"></td>
                                            <td class="whitespace-nowrap px-3 py-2" x-text="fmtDT(f.created_at)"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!files.length"><td colspan="3" class="p-4 text-center italic text-gray-500 dark:text-gray-400">No attachments found.</td></tr>
                                </tbody>
                            </table>
                            <div class="mt-auto border-t border-gray-200 py-4 dark:border-gray-700" x-show="canUpload()">
                                <label class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">Upload Attachments</label>
                                <div class="flex items-center gap-3">
                                    <input type="file" x-ref="fileInput" multiple class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-2 py-[7px] text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                                    <button type="button" @click="upload()" :disabled="uploading" class="inline-flex h-[36px] items-center justify-center rounded-md bg-indigo-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60" x-text="uploading ? 'Uploading...' : 'Upload'"></button>
                                    <button type="button" @click="$refs.fileInput.value = ''; fileErr = ''" class="inline-flex h-[36px] items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Reset</button>
                                </div>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Max. 5 MB for each file.</p>
                            </div>
                            <p class="mt-auto border-t border-gray-200 py-3 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400" x-show="!canUpload()">Only the creator of this report can upload attachments.</p>
                        </div>

                        {{-- Notes: written by the approvers of this report --}}
                        <div x-show="tab === 'notes'" class="flex min-h-0 flex-1 flex-col">
                            <p x-show="noteErr" class="mx-4 mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700" x-text="noteErr"></p>
                            <div class="max-h-72 flex-1 space-y-2 overflow-y-auto p-4">
                                <p x-show="!notes.length" class="py-4 text-center text-sm italic text-gray-500 dark:text-gray-400">No notes yet.</p>
                                <template x-for="m in notes" :key="m.id">
                                    <div class="rounded-lg bg-gray-100 p-3 dark:bg-gray-700">
                                        <p class="text-sm font-semibold">
                                            <span x-text="m.name || m.username"></span>
                                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400" x-text="'(' + fmtDT(m.message_date || m.created_at) + ')'"></span>
                                        </p>
                                        <div class="dpkr-rich break-words text-gray-800 dark:text-gray-200" x-html="rich(m.message)"></div>
                                    </div>
                                </template>
                            </div>
                            <div class="flex items-start gap-3 border-t border-gray-200 p-4 dark:border-gray-700" x-show="d.report.can_note">
                                <div class="min-w-0 flex-1 overflow-hidden rounded-lg border border-gray-300 bg-gray-100 dark:border-gray-600 dark:bg-gray-700">
                                    {{-- formatting toolbar: mousedown.prevent keeps the selection in the box --}}
                                    <div class="flex flex-wrap items-center gap-1 border-b border-gray-300 bg-white px-2 py-1 dark:border-gray-600 dark:bg-gray-800">
                                        <template x-for="b in [{ c: 'bold', i: 'fa-bold', t: 'Bold' }, { c: 'italic', i: 'fa-italic', t: 'Italic' }, { c: 'underline', i: 'fa-underline', t: 'Underline' }, { c: 'strikeThrough', i: 'fa-strikethrough', t: 'Strikethrough' }, { c: 'insertUnorderedList', i: 'fa-list-ul', t: 'Bullet list' }, { c: 'insertOrderedList', i: 'fa-list-ol', t: 'Numbered list' }, { c: 'removeFormat', i: 'fa-eraser', t: 'Clear formatting' }]" :key="b.c">
                                            <button type="button" @mousedown.prevent="fmt(b.c)" :title="b.t" class="flex h-7 w-7 items-center justify-center rounded text-xs text-gray-600 transition hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-600"><i class="fa-solid" :class="b.i"></i></button>
                                        </template>
                                    </div>
                                    <div x-ref="noteBox" contenteditable="true" data-ph="Write a note about this report..." @paste.prevent="document.execCommand('insertText', false, $event.clipboardData.getData('text/plain'))"
                                        class="dpkr-rich dpkr-ed max-h-40 min-h-[4.5rem] overflow-y-auto p-3 text-gray-800 focus:outline-none dark:text-white"></div>
                                </div>
                                <button type="button" @click="saveNote()" :disabled="savingNote" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:scale-95 disabled:opacity-60 dark:focus:ring-offset-gray-800">Save</button>
                            </div>
                            <p class="border-t border-gray-200 px-4 py-3 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400" x-show="!d.report.can_note">Only the approvers of this report can add notes.</p>
                        </div>

                        {{-- Message --}}
                        <div x-show="tab === 'msg'" class="flex min-h-0 flex-1 flex-col">
                            <p x-show="msgErr" class="mx-4 mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700" x-text="msgErr"></p>
                            <div class="max-h-72 flex-1 space-y-2 overflow-y-auto p-4">
                                <p x-show="!comments.length" class="py-4 text-center text-sm italic text-gray-500 dark:text-gray-400">No comments yet. Be the first to comment!</p>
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
                                <input type="text" id="dpkrMsgInput" x-ref="msgInput" autocomplete="off" maxlength="500" placeholder="Write a comment... type @ to mention" class="flex-1 rounded-lg bg-gray-100 p-3 text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white dark:focus:ring-indigo-400">
                                <button type="button" @click="post()" :disabled="posting" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:scale-95 disabled:opacity-60 dark:focus:ring-offset-gray-800">Post</button>
                            </div>
                        </div>
                    </div>
                </div>
                </div>

                {{-- Section tabs: one tile per section, full width; the open one gets the accent border --}}
                <nav class="grid grid-cols-2 gap-2 lg:grid-cols-4">
                    <template x-for="s in sections" :key="s.id">
                        <button type="button" @click="goTo(s.id)" class="flex min-w-0 items-center gap-3 rounded-xl border px-4 py-3 text-left shadow-sm transition-colors"
                            :class="active === s.id ? 'border-indigo-500 bg-indigo-50/60 dark:border-indigo-400 dark:bg-indigo-500/10' : 'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50 dark:border-white/[0.06] dark:bg-[#0f172a] dark:hover:bg-white/[0.04]'">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm transition-colors"
                                :class="active === s.id ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-300'"><i class="fa-solid" :class="s.icon"></i></span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold" :class="active === s.id ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-800 dark:text-gray-100'" x-text="s.label"></span>
                                <span class="block truncate text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="sectionMeta(s.id)"></span>
                            </span>
                        </button>
                    </template>
                </nav>
                <div class="flex min-w-0 flex-col gap-3">
                <section id="sec-manpower" x-show="active === 'sec-manpower'" class="scroll-mt-20 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex items-center gap-3 px-5 py-3 dark:border-white/[0.06]" :class="!shut.manpower && 'border-b border-gray-100'">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-users"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Man Power</h2>
                        <span class="dd-chip dd-chip-ok ml-auto" x-text="peopleSplit() + ' · Total ' + people()"></span>
                    </header>
                    <div x-show="!shut.manpower">
                    <template x-for="g in d.manpower" :key="g.emp_type">
                        <div class="border-b border-gray-100 last:border-b-0 dark:border-white/[0.06]">
                            <div class="flex flex-wrap items-center gap-3 px-5 pb-2 pt-4">
                                <span class="text-sm font-bold text-gray-900 dark:text-gray-100" x-text="g.emp_type"></span>
                                <span class="text-xs text-gray-400" x-text="g.positions.length + (g.positions.length === 1 ? ' position' : ' positions')"></span>
                            </div>
                            <p x-show="!g.positions.length || !g.shifts.length" class="px-5 pb-3 text-sm text-gray-400">Nothing set up.</p>
                            <div class="overflow-x-auto" x-show="g.positions.length && g.shifts.length">
                                <table class="dd-table dd-grid" :class="g.emp_type === 'Outsource' ? 'min-w-[52rem]' : 'min-w-[40rem]'">
                                    <thead>
                                        <tr>
                                            <th>Position</th>
                                            <template x-for="s in g.shifts" :key="s.id">
                                                <th>
                                                    <div x-text="s.name"></div>
                                                    <div x-show="s.time" class="mt-0.5 text-[0.625rem] font-normal normal-case tracking-normal text-gray-400" x-text="s.time"></div>
                                                </th>
                                            </template>
                                            <th>Actual</th>
                                            <template x-if="g.emp_type === 'Outsource'"><th>Contract</th></template>
                                            <template x-if="g.emp_type === 'Outsource'"><th>Diff</th></template>
                                            <th>Note</th>
                                        </tr>
                                    </thead>
                                    <template x-for="grp in groupsOf(g)" :key="grp.name">
                                    <tbody>
                                        <tr x-show="grp.name"><td class="bg-gray-50 text-xs font-bold uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400" :colspan="g.shifts.length + (g.emp_type === 'Outsource' ? 5 : 3)" x-text="grp.name"></td></tr>
                                        <template x-for="p in grp.positions" :key="p.id">
                                            <tr>
                                                <td class="font-medium text-gray-700 dark:text-gray-200" x-text="p.name"></td>
                                                <template x-for="s in g.shifts" :key="s.id"><td class="dd-num tabular-nums" x-text="show(p.values[s.id])"></td></template>
                                                <td class="dd-num"><span class="dd-total" :class="sumPos(p) ? '' : 'dd-zero'" x-text="sumPos(p)"></span></td>
                                                <template x-if="g.emp_type === 'Outsource'"><td class="dd-num tabular-nums" x-text="show(p.existing)"></td></template>
                                                <template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="diffClass(p)" x-text="diffText(p)"></span></td></template>
                                                <td class="text-gray-600 dark:text-gray-300" x-text="p.remark || '-'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </template>
                                    <tfoot>
                                        <tr>
                                            <td x-text="'Total ' + g.emp_type"></td>
                                            <template x-for="s in g.shifts" :key="s.id"><td class="dd-num" x-text="sumShift(g, s)"></td></template>
                                            <td class="dd-num"><span class="dd-total" x-text="sumGroup(g)"></span></td>
                                            <template x-if="g.emp_type === 'Outsource'"><td class="dd-num" x-text="groupHasExisting(g) ? sumExisting(g) : '-'"></td></template>
                                            <template x-if="g.emp_type === 'Outsource'"><td class="dd-num"><span class="dd-diff" :class="groupDiffClass(g)" x-text="groupDiffText(g)"></span></td></template>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </template>
                    </div>
                </section>

                {{-- Quantity and Income side by side, same height --}}
                <div id="sec-qtyinc" x-show="active === 'sec-qtyinc'" class="grid scroll-mt-20 grid-cols-1 items-stretch gap-3 xl:grid-cols-2">
                    <template x-for="blk in [{ key: 'qty', title: 'Quantity' }, { key: 'income', title: 'Income' }]" :key="blk.key">
                        <section class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                            <header class="flex items-center gap-3 px-5 py-3 dark:border-white/[0.06]" :class="!shut[blk.key] && 'border-b border-gray-100'">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid" :class="blk.key === 'income' ? 'fa-coins' : 'fa-car'"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="blk.title"></h2>
                                <span class="dd-chip dd-chip-ok ml-auto" x-text="fmt(grandSum(d[blk.key]), blk.key)"></span>
                            </header>
                            <p x-show="!shut[blk.key] && !d[blk.key].length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                            <div class="flex flex-1 flex-col gap-5 p-5" x-show="!shut[blk.key] && d[blk.key].length">
                                {{-- Quantity: vehicles that only have Casual + Pass: one tile each (name, total, then the Casual / Pass split) --}}
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" x-show="blk.key === 'qty' && gridGroups().length">
                                    <template x-for="grp in gridGroups()" :key="grp.id">
                                        <div class="min-w-0 rounded-lg border border-gray-100 px-3 py-2.5 dark:border-white/[0.06]">
                                            <div class="truncate text-xs text-gray-500 dark:text-gray-400" x-text="grp.name"></div>
                                            <div class="mt-0.5 text-xl font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="fmt(groupSum(grp), 'qty')"></div>
                                            <div class="mt-1 flex gap-3 text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                                <span>Casual <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="cell(grp, 'casual')"></b></span>
                                                <span>Pass <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="cell(grp, 'pass')"></b></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                {{-- every other group: its name + total, then its items as small tiles --}}
                                <template x-for="(grp, gi) in (blk.key === 'qty' ? otherGroups() : d[blk.key])" :key="grp.id">
                                    <div>
                                        <div class="mb-2 flex items-center gap-3 border-b border-gray-100 pb-2 dark:border-white/[0.06]">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="['bg-blue-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500'][gi % 4]"></span>
                                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="grp.name"></h3>
                                            <span class="ml-auto flex items-baseline gap-1.5">
                                                <span class="text-xs text-gray-400">Total</span>
                                                <span class="text-lg font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="fmt(groupSum(grp), blk.key)"></span>
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                            <template x-for="it in grp.items" :key="it.id">
                                                <div class="min-w-0 rounded-lg border border-gray-100 px-3 py-2 dark:border-white/[0.06]">
                                                    <div class="truncate text-xs text-gray-500 dark:text-gray-400"><span x-text="it.name"></span><span x-show="it.is_auto" class="ml-0.5 text-gray-400">*</span></div>
                                                    <div class="mt-0.5 truncate text-sm font-semibold tabular-nums text-gray-800 dark:text-gray-100" x-text="blank(it.value) ? '-' : fmt(num(it.value), blk.key)"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <div class="mt-auto flex items-center justify-between border-t border-gray-100 pt-3 text-sm dark:border-white/[0.06]">
                                    <span class="text-xs text-gray-400" x-show="hasAuto(blk.key)">* calculated automatically</span>
                                    <span class="ml-auto font-semibold text-gray-500 dark:text-gray-400">Total <span class="ml-1 font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="fmt(grandSum(d[blk.key]), blk.key)"></span></span>
                                </div>
                            </div>
                        </section>
                    </template>
                </div>

                {{-- Total Lot + Statistik Lama Parkir --}}
                <section x-show="active === 'sec-stat'" class="flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl border border-gray-200 bg-white px-5 py-3.5 shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-square-parking"></i></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Total Lot Parkir</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="d.day.type + ' lot'"></p>
                    </div>
                    <div class="ml-auto flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                        <template x-for="v in [['Car', d.report.lot_car], ['Motorcycle', d.report.lot_motorcycle], ['Box / Truck', d.report.lot_truck]]" :key="v[0]">
                            <span class="text-gray-500 dark:text-gray-400"><span x-text="v[0]"></span> <b class="ml-1 tabular-nums text-gray-900 dark:text-gray-100" x-text="show(v[1])"></b></span>
                        </template>
                        <span class="border-l border-gray-200 pl-6 font-semibold text-gray-500 dark:border-white/10 dark:text-gray-400">Total Lot <b class="ml-1 text-lg tabular-nums text-gray-900 dark:text-gray-100" x-text="show(lot())"></b></span>
                    </div>
                </section>
                <section id="sec-stat" x-show="active === 'sec-stat'" class="scroll-mt-20 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex flex-wrap items-center gap-3 px-5 py-3 dark:border-white/[0.06]" :class="!shut.stat && 'border-b border-gray-100'">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-clock"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Statistik Lama Parkir</h2>
                        <span class="ml-auto text-sm text-gray-500 dark:text-gray-400">Total Lot Parkir (<span x-text="d.day.type"></span>): <b class="tabular-nums text-gray-900 dark:text-gray-100" x-text="show(lot())"></b></span>
                    </header>
                    <p x-show="!shut.stat && !d.stat.columns.length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                    {{-- Casual and Pass side by side (no tabs), each a narrow table so the numbers stay close to the durations --}}
                    <div class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 xl:grid-cols-2" x-show="!shut.stat && d.stat.columns.length">
                        <template x-for="k in statKinds()" :key="k">
                            <div class="min-w-0 overflow-hidden rounded-lg border border-gray-100 dark:border-white/[0.06]">
                                <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="statKinds().indexOf(k) === 0 ? 'bg-blue-500' : 'bg-emerald-500'"></span>
                                    <span class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="k"></span>
                                    <span class="ml-auto flex items-baseline gap-1.5">
                                        <span class="text-xs text-gray-400">Total</span>
                                        <span class="text-xl font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="statTabTotal(k)"></span>
                                    </span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="dd-table dd-grid w-full min-w-[22rem]">
                                        <thead>
                                            <tr>
                                                <th>Duration</th>
                                                <template x-for="c in statCols(k)" :key="c.id"><th class="dd-num" x-text="c.vehicle"></th></template>
                                                <th class="dd-num">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="b in d.stat.buckets" :key="b.code">
                                                <tr>
                                                    <td class="whitespace-nowrap text-gray-700 dark:text-gray-200" x-text="b.label"></td>
                                                    <template x-for="c in statCols(k)" :key="c.id"><td class="dd-num tabular-nums" x-text="show(d.stat.values[b.code + '|' + c.id])"></td></template>
                                                    <td class="dd-num"><span class="dd-total" :class="statRow(b, k) ? '' : 'dd-zero'" x-text="statRow(b, k)"></span></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td>Total</td>
                                                <template x-for="c in statCols(k)" :key="c.id"><td class="dd-num" x-text="statCol(c)"></td></template>
                                                <td class="dd-num"><span class="dd-total" x-text="statAll(k)"></span></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- Parking Equipment --}}
                <section id="sec-equip" x-show="active === 'sec-equip'" class="scroll-mt-20 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
                    <header class="flex items-center gap-3 px-5 py-3 dark:border-white/[0.06]" :class="!shut.equip && 'border-b border-gray-100'">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-300"><i class="fa-solid fa-screwdriver-wrench"></i></span><h2 class="text-base font-bold text-gray-800 dark:text-gray-100">Parking Equipment</h2>
                    </header>
                    <p x-show="!shut.equip && !d.equipment.length" class="px-5 py-4 text-sm text-gray-400">Nothing set up.</p>
                    <div class="p-5" x-show="!shut.equip && d.equipment.length">
                        {{-- totals: how many items, how many work, how many are broken --}}
                        <div class="mb-4">
                            <div class="flex flex-wrap items-baseline gap-x-8 gap-y-2">
                                <div><span class="text-xs text-gray-400">Total</span> <span class="ml-1 text-xl font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="eqSum('baik') + eqSum('rusak')"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span><span class="text-xs text-gray-400">Baik</span><span class="text-lg font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="eqSum('baik')"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span><span class="text-xs text-gray-400">Rusak</span><span class="text-lg font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="eqSum('rusak')"></span></div>
                            </div>
                            <div class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div class="bg-emerald-500" :style="'width:' + (eqSum('baik') + eqSum('rusak') ? eqSum('baik') / (eqSum('baik') + eqSum('rusak')) * 100 : 0) + '%'"></div>
                                <div class="bg-red-500" :style="'width:' + (eqSum('baik') + eqSum('rusak') ? eqSum('rusak') / (eqSum('baik') + eqSum('rusak')) * 100 : 0) + '%'"></div>
                            </div>
                        </div>
                        {{-- one tile per item --}}
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            <template x-for="e in d.equipment" :key="e.id">
                                <div class="min-w-0 rounded-lg border border-gray-100 px-3 py-2.5 dark:border-white/[0.06]">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-gray-800 dark:text-gray-100" x-text="e.name"></span>
                                        <span class="shrink-0 text-base font-bold tabular-nums text-gray-900 dark:text-gray-100" x-text="num(e.baik) + num(e.rusak)"></span>
                                    </div>
                                    <div class="mt-1 flex gap-4 text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                        <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Baik <b class="font-semibold text-gray-700 dark:text-gray-200" x-text="show(e.baik)"></b></span>
                                        <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full" :class="num(e.rusak) ? 'bg-red-500' : 'bg-gray-300'"></span>Rusak <b class="font-semibold" :class="num(e.rusak) ? 'text-red-600' : 'text-gray-700 dark:text-gray-200'" x-text="show(e.rusak)"></b></span>
                                    </div>
                                    <p x-show="e.remark" class="mt-1.5 truncate text-xs italic text-gray-500 dark:text-gray-400" :title="e.remark" x-text="e.remark"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>
                </div>
                </div>
            </div>
        </template>
    </div>

    <style>
        .dpkr-rich { white-space: pre-line; }
        .dpkr-rich ul { list-style: disc; padding-left: 1.25rem; white-space: normal; }
        .dpkr-rich ol { list-style: decimal; padding-left: 1.25rem; white-space: normal; }
        .dpkr-ed:empty::before { content: attr(data-ph); color: #9ca3af; pointer-events: none; }
    </style>
    <script src="{{ asset('assets/js/shared/mention-autocomplete.js') }}"></script>
    <script>
        const opntDailyCfg = {
            reportId: @json($reportId),
            eid: @json($eid),
            companies: @json($companies),
            departments: @json($departments),
            initial: @json($initial),          // the report, sent with the page
            approval: @json($approvalRows),    // its approval line
            urlData: "{{ route('opnonteknik.daily.data') }}",
            urlPdf: "{{ url('operation-non-teknik/daily/pdf') }}",
            urlApproval: "{{ url('approval') }}",
            urlAction: "{{ url('operation-non-teknik/daily') }}",
            urlEdit: "{{ url('editdaily-parking') }}",
        };

        function opntDailyView() {
            const cfg = opntDailyCfg;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            const blank = v => v === '' || v === null || v === undefined || (typeof v === 'number' && isNaN(v));
            const num = v => blank(v) || isNaN(v) ? 0 : Number(v);
            return {
                cfg, d: null, loading: false, error: '', statTab: '', approval: [], busy: false, actError: '',
                tab: 'approval', files: [], fileErr: '', uploading: false, comments: [], notes: [], newNote: '', noteErr: '', savingNote: false, msgErr: '', newMsg: '', posting: false,
                shut: {},   // sections the user closed (all open by default)
                tog(k) { this.shut[k] = !this.shut[k]; },
                blank, num,
                async init() {
                    // Approve / Revise / Reject are the shared approval-actions buttons in the breadcrumb
                    [['approveBtn', 'approve'], ['reviseBtn', 'revise'], ['rejectBtn', 'reject']].forEach(([id, kind]) => {
                        document.getElementById(id)?.addEventListener('click', () => { if (!this.busy && this.d) this.act(kind); });
                    });
                    if (cfg.initial) {
                        // data came with the page: nothing to wait for
                        this.d = cfg.initial; this.approval = cfg.approval || [];
                        this.statTab = this.statKinds()[0] || '';
                        this.loadFiles(); this.loadComments();
                    } else await this.load();
                    // @mention picker (creator + approval line of this report); Enter sends unless the picker is open
                    if (window.attachMentionAutocomplete && window.jQuery) {
                        attachMentionAutocomplete({ inputSelector: '#dpkrMsgInput', fetchUrlFn: () => this.d ? '/mentionable-users/DPKR/' + encodeURIComponent(this.d.report.doc_no) : null });
                        jQuery(document).on('keydown', '#dpkrMsgInput', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); this.post(); } });
                    }
                },
                async load() {
                    this.loading = true;
                    const res = await fetch(cfg.urlData + '?' + new URLSearchParams({ report_id: cfg.reportId, view: 1 }), { headers });
                    this.loading = false;
                    if (!res.ok) { this.error = 'Could not load the report (' + res.status + ').'; return; }
                    this.d = await res.json();
                    this.approval = [];
                    if (!['H', 'D'].includes(this.d.report.status)) {
                        const a = await fetch(cfg.urlApproval + '/' + encodeURIComponent(this.d.report.doc_no) + '/DPKR', { headers });
                        if (a.ok) this.approval = this.lastRound(((await a.json()).data || []).filter(x => x.status !== 'X'));
                    }
                    this.statTab = this.statKinds()[0] || '';
                    this.loadFiles();
                    this.loadComments();
                },
                show(v) { return blank(v) ? '-' : v; },
                companyName() { const id = this.d.scope.cpny_id, c = cfg.companies.find(x => x.cpny_id === id); return c ? c.cpny_id + ' - ' + c.cpny_name : (this.d.company_name ? id + ' - ' + this.d.company_name : id); },
                dateLabel() { return new Date(this.d.scope.report_date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }); },
                statusClass(st) { return { D: 'bg-orange-100 text-orange-700', C:  'bg-green-100 text-green-700', P: 'bg-blue-100 text-blue-700', R: 'bg-red-100 text-red-700', X: 'bg-gray-200 text-gray-600' }[st] || 'bg-yellow-100 text-yellow-700'; },
                /* ---------- approval ---------- */
                /** After a Revise the report is submitted again: show only the latest round (a round starts when the level does not go up). */
                lastRound(rows) {
                    let start = 0;
                    rows.forEach((a, i) => { if (i > 0 && Number(a.aprv_leveling) <= Number(rows[i - 1].aprv_leveling)) start = i; });
                    return rows.slice(start);
                },
                stepTone(a) {
                    if (a.status === 'A') return 'border-emerald-200 bg-emerald-50 text-emerald-700';
                    if (a.status === 'R') return 'border-red-200 bg-red-50 text-red-700';
                    if (a.status === 'D') return 'border-amber-200 bg-amber-50 text-amber-800';
                    return a.aprv_datebefore ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-gray-200 bg-gray-50 text-gray-500';
                },
                stepText(a) {
                    const at = a.aprv_dateafter ? ' · ' + String(a.aprv_dateafter).substring(0, 16).replace('T', ' ') : '';
                    return ({ A: 'Approved', R: 'Rejected', D: 'Revise' })[a.status] ? ({ A: 'Approved', R: 'Rejected', D: 'Revise' })[a.status] + at : (a.aprv_datebefore ? 'Waiting' : 'Not yet');
                },
                /** 08 Dec 2026 09:51 (empty text when there is no date) */
                fmtDT(v) {
                    if (!v) return '';
                    const t = new Date(String(v).replace(' ', 'T'));
                    if (isNaN(t)) return String(v);
                    return t.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' + t.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
                },
                stepPill(a) { return { A: 'bg-green-500', R: 'bg-red-500', D: 'bg-blue-500' }[a.status] || (a.aprv_datebefore ? 'bg-yellow-500' : 'bg-gray-500'); },
                stepPillLabel(a) { return { A: 'Approved', R: 'Rejected', D: 'Revise' }[a.status] || (a.aprv_datebefore ? 'Waiting Approval' : 'Not yet'); },
                stepDot(a) { return { A: 'bg-emerald-500', R: 'bg-red-500', D: 'bg-amber-500' }[a.status] || (a.aprv_datebefore ? 'bg-blue-500' : 'bg-gray-300'); },
                stepColor(a) { return { A: 'text-emerald-700', R: 'text-red-700', D: 'text-amber-700' }[a.status] || (a.aprv_datebefore ? 'text-blue-700' : 'text-gray-400'); },
                stepLabel(a) { return ({ A: 'Approved', R: 'Rejected', D: 'Revise' })[a.status] || (a.aprv_datebefore ? 'Waiting' : 'Not yet'); },
                /* ---------- attachment + message (shared endpoints, doctype DPKR, refnbr = doc no) ---------- */
                docUrl(base) { return base + '/DPKR/' + encodeURIComponent(this.d.report.doc_no); },
                canUpload() { return !!this.d.report.is_creator; },   // only the creator uploads (the server checks it too)
                async loadFiles() {
                    const res = await fetch(this.docUrl('/attachments'), { headers });
                    if (res.ok) this.files = (await res.json()).attachments || [];
                    else this.fileErr = 'Could not load the attachments (' + res.status + ').';
                },
                async upload() {
                    const input = this.$refs.fileInput;
                    if (!input || !input.files.length) { this.fileErr = 'Choose a file first.'; return; }
                    const big = [...input.files].find(f => f.size > 5 * 1024 * 1024);
                    if (big) { this.fileErr = '"' + big.name + '" is bigger than 5 MB.'; return; }
                    this.fileErr = ''; this.uploading = true;
                    const fd = new FormData();
                    [...input.files].forEach(f => fd.append('attachments[]', f));
                    fd.append('cpny_id', this.d.scope.cpny_id);
                    fd.append('department_id', this.d.scope.department_id);
                    try {
                        const res = await fetch(this.docUrl('/attachments'), { method: 'POST', headers: { ...headers, 'X-CSRF-TOKEN': csrf }, body: fd });
                        const out = await res.json().catch(() => ({}));
                        if (!res.ok || out.success === false) this.fileErr = out.message || 'Upload failed (' + res.status + ').';
                        else { this.files = out.attachments || []; input.value = ''; }
                    } catch (e) { this.fileErr = 'Upload failed.'; }
                    this.uploading = false;
                },
                async loadComments() {
                    const res = await fetch(this.docUrl('/comments'), { headers });
                    if (res.ok) {
                        const all = (await res.json()).comments || [];
                        this.notes = all.filter(m => m.message_type === 'NOTE');       // Notes tab
                        this.comments = all.filter(m => m.message_type !== 'NOTE');    // Message tab
                    } else this.msgErr = 'Could not load the messages (' + res.status + ').';
                },
                fmt(cmd) { this.$refs.noteBox.focus(); document.execCommand(cmd, false, null); },
                /** Only simple formatting is shown (the server cleans it on save too); anything else is stripped. */
                rich(html) {
                    const ok = ['B', 'STRONG', 'I', 'EM', 'U', 'S', 'STRIKE', 'UL', 'OL', 'LI', 'BR', 'P', 'DIV'];
                    const doc = new DOMParser().parseFromString('<body>' + (html || '') + '</body>', 'text/html');
                    const walk = n => [...n.childNodes].forEach(c => {
                        if (c.nodeType === 1) { walk(c); if (ok.includes(c.tagName)) [...c.attributes].forEach(a => c.removeAttribute(a.name)); else c.replaceWith(...c.childNodes); }
                        else if (c.nodeType !== 3) c.remove();
                    });
                    walk(doc.body);
                    return doc.body.innerHTML;
                },
                async saveNote() {
                    const box = this.$refs.noteBox;
                    if (!box || !box.textContent.trim()) return;
                    const text = box.innerHTML;
                    this.noteErr = ''; this.savingNote = true;
                    try {
                        const res = await fetch(cfg.urlAction + '/' + this.d.report.id + '/note', { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ note: text }) });
                        const out = await res.json().catch(() => ({}));
                        if (!res.ok) this.noteErr = out.message || 'Could not save (' + res.status + ').';
                        else { box.innerHTML = ''; await this.loadComments(); }
                    } catch (e) { this.noteErr = 'Could not save.'; }
                    this.savingNote = false;
                },
                async post() {
                    const box = this.$refs.msgInput, text = (box ? box.value : '').trim();   // read from the box: the @mention picker fills it without an input event
                    if (!text) return;
                    this.msgErr = ''; this.posting = true;
                    try {
                        const res = await fetch(this.docUrl('/comments'), { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ comment: text }) });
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
                            const out = await Swal.fire({ icon: 'warning', title: (kind === 'reject' ? 'Reject ' : 'Revise ') + this.d.report.doc_no + '?', input: 'text', inputPlaceholder: 'Reason (required)',
                                inputValidator: v => (v && v.trim()) ? null : 'Please type the reason', showCancelButton: true, confirmButtonText: kind === 'reject' ? 'Reject' : 'Send back', confirmButtonColor: kind === 'reject' ? '#dc2626' : '#d97706' });
                            if (!out.isConfirmed) return;
                            reason = out.value;
                        } else { reason = prompt('Reason (required)') || ''; if (!reason.trim()) return; }
                    } else if (window.Swal) {
                        const out = await Swal.fire({ icon: 'question', title: 'Approve ' + this.d.report.doc_no + '?', showCancelButton: true, confirmButtonText: 'Approve', confirmButtonColor: '#059669' });
                        if (!out.isConfirmed) return;
                    } else if (!confirm('Approve ' + this.d.report.doc_no + '?')) return;
                    this.busy = true; this.actError = '';
                    const res = await fetch(cfg.urlAction + '/' + this.d.report.id + '/' + kind, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ reason }) });
                    this.busy = false;
                    if (!res.ok) { const j = await res.json().catch(() => ({})); this.actError = j.message || 'Could not ' + kind + ' (' + res.status + ').'; return; }
                    location.reload();   // the buttons in the breadcrumb are rendered by the server, so reload to refresh them
                },
                /** Quantity groups made only of Casual + Pass form the grid; the rest (Valet, Misc ...) stay as a list. */
                isGrid(grp) { return grp.items.length > 0 && grp.items.every(i => ['casual', 'pass'].includes(String(i.name).trim().toLowerCase())); },
                gridGroups() { return this.d.qty.filter(g => this.isGrid(g)); },
                otherGroups() { return this.d.qty.filter(g => !this.isGrid(g)); },
                cell(grp, name) { const it = grp.items.find(i => String(i.name).trim().toLowerCase() === name); return !it || blank(it.value) ? '-' : this.fmt(num(it.value), 'qty'); },
                hasAuto(key) { return this.d[key].some(g => g.items.some(i => i.is_auto)); },
                lot() { return this.d.day.type === 'Weekend' ? this.d.report.lot_weekend : this.d.report.lot_weekday; },
                sections: [
                    { id: 'sec-manpower', label: 'Man Power', icon: 'fa-users' }, { id: 'sec-qtyinc', label: 'Quantity & Income', icon: 'fa-car' },
                    { id: 'sec-stat', label: 'Statistik & Lot', icon: 'fa-clock' }, { id: 'sec-equip', label: 'Equipment', icon: 'fa-screwdriver-wrench' },
                ],
                /** the small line under each sidebar label */
                sectionMeta(id) {
                    const d = this.d;
                    if (id === 'sec-manpower') return this.peopleSplit();
                    if (id === 'sec-qtyinc') return Number(this.grandSum(d.qty)).toLocaleString('id-ID') + ' qty';
                    if (id === 'sec-stat') return 'Lot ' + this.show(this.lot());
                    const bad = this.eqSum('rusak');
                    return d.equipment.length + ' items' + (bad ? ' · ' + bad + ' rusak' : '');
                },
                active: 'sec-manpower',
                goTo(id) { this.active = id; },
                /** Highlight the section that is nearest to the top while scrolling. */
                spy() {
                    let cur = this.sections[0].id;
                    this.sections.forEach(s => { const el = document.getElementById(s.id); if (el && el.getBoundingClientRect().top <= 140) cur = s.id; });
                    this.active = cur;
                },
                kpis() {
                    const d = this.d;
                    return [
                        { label: 'People', value: this.people() },
                        { label: 'Quantity', value: Number(this.grandSum(d.qty)).toLocaleString('id-ID') },
                        { label: 'Income', value: this.fmt(this.grandSum(d.income), 'income') },
                        { label: 'Total lot', value: this.show(this.lot()) },
                        { label: 'Equipment rusak', value: d.equipment.reduce((a, e) => a + num(e.rusak), 0) },
                    ];
                },
                eqSum(k) { return this.d.equipment.reduce((a, e) => a + num(e[k]), 0); },
                /* ---------- man power ---------- */
                groupsOf(g) { const out = []; g.positions.forEach(p => { const n = p.group || ''; let x = out[out.length - 1]; if (!x || x.name !== n) { x = { name: n, positions: [] }; out.push(x); } x.positions.push(p); }); return out; },
                sumPos(p) { return Object.values(p.values || {}).reduce((a, v) => a + num(v), 0); },
                sumShift(g, s) { return g.positions.reduce((a, p) => a + num(p.values[s.id]), 0); },
                sumGroup(g) { return g.positions.reduce((a, p) => a + this.sumPos(p), 0); },
                people() { return this.d.manpower.reduce((a, g) => a + this.sumGroup(g), 0); },
                /** "Inhouse 40 · Outsource 50" */
                peopleSplit() { return this.d.manpower.map(g => g.emp_type + ' ' + this.sumGroup(g)).join(' · '); },
                hasExisting(p) { return !blank(p.existing); },
                signed(x) { return x > 0 ? '+' + x : String(x); },
                diffClass(p) { if (!this.hasExisting(p)) return 'dd-diff-na'; const x = this.sumPos(p) - Number(p.existing); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                diffText(p) { return this.hasExisting(p) ? this.signed(this.sumPos(p) - Number(p.existing)) : '-'; },
                groupHasExisting(g) { return g.positions.some(p => this.hasExisting(p)); },
                sumExisting(g) { return g.positions.reduce((a, p) => a + (this.hasExisting(p) ? Number(p.existing) : 0), 0); },
                groupDiffClass(g) { if (!this.groupHasExisting(g)) return 'dd-diff-na'; const x = this.sumGroup(g) - this.sumExisting(g); return x === 0 ? 'dd-diff-ok' : (x < 0 ? 'dd-diff-short' : 'dd-diff-over'); },
                groupDiffText(g) { return this.groupHasExisting(g) ? this.signed(this.sumGroup(g) - this.sumExisting(g)) : '-'; },
                /* ---------- quantity / income ---------- */
                groupSum(grp) { return grp.items.reduce((a, it) => a + num(it.value), 0); },
                grandSum(groups) { return groups.reduce((a, g) => a + this.groupSum(g), 0); },
                fmt(v, key) { return key === 'income' ? 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : String(v); },
                /* ---------- statistik ---------- */
                statKinds() { return [...new Set(this.d.stat.columns.map(c => c.kind))]; },
                statCols(k) { return this.d.stat.columns.filter(c => c.kind === k); },
                statTabTotal(k) { return this.d.stat.columns.filter(c => c.kind === k).reduce((a, c) => a + this.statCol(c), 0); },
                statRow(b, k) { return this.statCols(k).reduce((a, c) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statCol(c) { return this.d.stat.buckets.reduce((a, b) => a + num(this.d.stat.values[b.code + '|' + c.id]), 0); },
                statAll(k) { return this.d.stat.buckets.reduce((a, b) => a + this.statRow(b, k), 0); },
            };
        }
    </script>
</x-app-layout>
