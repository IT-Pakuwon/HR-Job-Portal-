<x-app-layout>
    @php
        $cards = [
            ['O', 'Open', '🆕', 'red'],
            ['P', 'In Progress', '🛠️', 'yellow'],
            ['D', 'Done', '✅', 'green'],
            ['X', 'Cancelled', '❌', 'all'],
            ['ALL', 'All', '📦', 'blue'],
        ];
    @endphp

    <x-spp-form-styles />
    <x-it-modal-skin />
    <style>
        #dclForm { --itm-icon: "\f0ae"; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="dailyChecklist()">
        <div class="mb-3 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
            @foreach ($cards as [$key, $label, $icon, $tone])
                <x-status-card :key="$key" :label="$label" :icon="$icon" :tone="$tone" />
            @endforeach
        </div>

        <x-ts-list-assets />

        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Daily Checklist" hint="Checklist harian Tenant Relation: buat, update status, ubah atau batalkan" icon="fa-list-check">
                <x-ts-filter icon="fa-calendar" class="w-40">
                    <select x-model="f.year" @change="reload()" class="ts-s2" title="Year">
                        <option value="">All Years</option>
                        @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-layer-group" class="w-52">
                    <select x-model="f.floorid" @change="reload()" class="ts-s2" title="Floor">
                        <option value="">All Floors</option>
                        @foreach ($floors as $floor)<option value="{{ $floor->id }}">{{ $floor->floor }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <button type="button" @click="openCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i class="fa-solid fa-plus"></i> Tambah Checklist
                </button>
            </x-ts-list-header>

            <div class="relative overflow-x-auto" x-ignore>
                <table id="checklistTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="px-4 py-3 text-center font-medium" style="text-align:center">Action</th>
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Subject</th>
                            <th class="px-4 py-3 text-left font-medium">Tenant Name</th>
                            <th class="px-4 py-3 text-left font-medium">Floor</th>
                            <th class="px-4 py-3 text-left font-medium">PIC Checklist</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-left font-medium">Created By</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- Detail (same look as the Complaint Jobs detail); closes only through X --}}
        <div x-show="detail" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4"
            x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm dark:bg-black/70"></div>
            <div class="relative z-10 flex max-h-[92vh] min-h-[560px] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5 dark:bg-[#0f172a] dark:ring-white/10">
                <template x-if="detail">
                    <div class="flex min-h-0 flex-1 flex-col">
                        {{-- Status / cancel prompt, note optional --}}
                        <div x-show="ask" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            class="absolute inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                            <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#111827]">
                                <div class="flex items-start justify-between gap-3 border-b px-6 py-5" :class="askUi().soft">
                                    <div class="flex min-w-0 items-center gap-4">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg text-white shadow-md ring-4" :class="askUi().tile"><i class="fa-solid" :class="askUi().icon"></i></span>
                                        <div class="min-w-0">
                                            <h3 class="text-lg font-semibold tracking-tight text-gray-900 dark:text-white" x-text="askUi().title"></h3>
                                            <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400" x-text="detail.subject"></p>
                                        </div>
                                    </div>
                                    <button type="button" @click="closeAsk()" aria-label="Close" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition hover:bg-black/5 hover:text-gray-600 dark:hover:bg-white/10"><i class="fa-solid fa-xmark"></i></button>
                                </div>

                                <div class="space-y-5 px-6 py-5">
                                    <div x-show="ask === 'status'">
                                        <span class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Status baru</span>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="s in ['O', 'P', 'D'].filter((s) => s !== detail.status)" :key="s">
                                                <button type="button" @click="askTo = s" :aria-pressed="askTo === s" class="rounded-full px-4 py-2 text-xs font-semibold transition"
                                                    :class="askTo === s ? badge(s) + ' ring-2!' : 'text-gray-500 ring-1 ring-inset ring-gray-200 hover:bg-gray-50 dark:ring-white/10 dark:hover:bg-white/5'" x-text="statuses[s]"></button>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 rounded-xl bg-gray-50 px-4 py-3 text-xs dark:bg-white/[0.04]">
                                        <span class="font-semibold uppercase tracking-wide text-gray-400">Status</span>
                                        <span class="rounded-full px-2.5 py-1 font-semibold" :class="badge(detail.status)" x-text="detail.status_label"></span>
                                        <i class="fa-solid fa-arrow-right text-gray-300"></i>
                                        <span class="rounded-full px-2.5 py-1 font-semibold" :class="badge(target())" x-text="statuses[target()]"></span>
                                    </div>

                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between">
                                            <label class="text-xs font-semibold text-gray-600 dark:text-gray-300"><i class="fa-regular fa-comment-dots mr-1.5 text-gray-400"></i>Note <span class="font-normal text-gray-400">(optional)</span></label>
                                            <span class="text-[11px] text-gray-400" x-text="note.length + ' / 1000'"></span>
                                        </div>
                                        <textarea x-model="note" x-ref="askNote" rows="4" maxlength="1000" :placeholder="ask === 'cancel' ? 'Kenapa dibatalkan?' : 'Catatan untuk update ini…'"
                                            class="w-full resize-none rounded-xl border border-gray-200 bg-white p-3.5 text-sm leading-relaxed text-gray-800 placeholder:text-gray-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:ring-blue-500/10"></textarea>
                                    </div>

                                    <p x-show="err" x-text="err" class="rounded-xl bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-600 dark:bg-red-500/10 dark:text-red-400"></p>
                                </div>

                                <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                    <button type="button" @click="closeAsk()" class="h-10 rounded-lg border border-gray-300 bg-white px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-transparent dark:text-gray-300">Batal</button>
                                    <button type="button" :disabled="busy" @click="confirmAsk()" class="inline-flex h-10 items-center gap-2 rounded-lg px-6 text-sm font-semibold text-white shadow-sm transition disabled:opacity-60" :class="askUi().btn">
                                        <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : askUi().icon"></i><span x-text="busy ? 'Menyimpan…' : askUi().cta"></span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Header --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-3.5 dark:border-white/[0.06]">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-solid fa-list-check"></i></span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <h2 class="text-base! break-words font-bold tracking-tight text-gray-800 dark:text-white" x-text="detail.subject"></h2>
                                        <span class="rounded-full px-3 py-0.5 text-xs font-semibold" :class="badge(detail.status)" x-text="detail.status_label"></span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="[pretty(detail.date), detail.tenant].filter(Boolean).join(' · ')"></p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2" x-data="{ menu: false }" @click.outside="menu = false">
                                <div class="relative" x-show="detail.can_status || detail.can_edit || detail.can_cancel">
                                    <button type="button" :disabled="busy" @click="menu = !menu"
                                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50">
                                        <i class="fa-solid fa-bolt text-[14px]"></i><span>Actions</span><i class="fa-solid fa-chevron-down text-[11px] transition" :class="menu && 'rotate-180'"></i>
                                    </button>
                                    <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 top-[calc(100%+8px)] z-50 w-60 overflow-hidden rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-white/[0.06] dark:bg-[#111827]">
                                        <button type="button" x-show="detail.can_status && detail.status !== 'P'" @click="menu = false; openAsk('status', 'P')" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-yellow-50 dark:hover:bg-white/5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-yellow-100 text-xs text-yellow-600 dark:bg-yellow-500/20"><i class="fa-solid fa-play"></i></span>In Progress</button>
                                        <button type="button" x-show="detail.can_status && detail.status !== 'D'" @click="menu = false; openAsk('status', 'D')" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-green-50 dark:hover:bg-white/5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-green-100 text-xs text-green-600 dark:bg-green-500/20"><i class="fa-solid fa-check"></i></span>Done</button>
                                        <button type="button" x-show="detail.can_status && detail.status !== 'O'" @click="menu = false; openAsk('status', 'O')" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-red-50 dark:hover:bg-white/5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-xs text-red-500 dark:bg-red-500/10"><i class="fa-solid fa-rotate-left"></i></span>Open</button>
                                        <div x-show="detail.can_edit || detail.can_cancel" class="my-1 border-t border-gray-100 dark:border-white/10"></div>
                                        <button type="button" x-show="detail.can_edit" @click="menu = false; openEdit()" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-blue-50 dark:hover:bg-white/5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-xs text-blue-600 dark:bg-blue-500/20"><i class="fa-solid fa-pen"></i></span>Ubah</button>
                                        <button type="button" x-show="detail.can_cancel" @click="menu = false; openAsk('cancel')" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-red-50 dark:hover:bg-white/5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-xs text-red-600 dark:bg-red-500/20"><i class="fa-solid fa-ban"></i></span>Batalkan</button>
                                    </div>
                                </div>
                                <button type="button" @click="detail = null; ask = null" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200" aria-label="Close"><i class="fa-solid fa-xmark text-[16px]"></i></button>
                            </div>
                        </div>

                        {{-- Body --}}
                        <div class="grid min-h-0 flex-1 grid-cols-1 overflow-y-auto xl:grid-cols-12 xl:overflow-hidden">
                            <div class="min-h-0 space-y-4 border-b border-gray-100 bg-slate-50 p-4 xl:col-span-7 xl:overflow-y-auto xl:border-b-0 xl:border-r dark:border-white/[0.06] dark:bg-[#0b1220]">
                                <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                                    <div class="flex items-center gap-2.5 border-b border-gray-100 px-5 py-3 dark:border-white/10">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-circle-info"></i></span>
                                        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Checklist Information</h3>
                                    </div>
                                    <div class="grid grid-cols-1 gap-x-6 gap-y-4 p-5 sm:grid-cols-2">
                                        <template x-for="f in [
                                            ['Date', pretty(detail.date)],
                                            ['PIC Checklist', detail.pic],
                                            ['Tenant Name', detail.tenant || '-'],
                                            ['Floor', detail.floor || '-'],
                                            ['Created By', detail.created_by + (detail.created_at ? ' · ' + detail.created_at : '')],
                                            ['Last Update', detail.updated_by ? detail.updated_by + ' · ' + detail.updated_at : '-'],
                                        ]" :key="f[0]">
                                            <div class="min-w-0"><label class="text-[11px] font-semibold uppercase tracking-wider text-gray-400" x-text="f[0]"></label><p class="mt-1 break-words text-sm font-semibold text-gray-800 dark:text-white" x-text="f[1]"></p></div>
                                        </template>
                                    </div>
                                </section>

                                <template x-for="box in [['Deskripsi', 'fa-align-left', detail.description], ['Remarks', 'fa-note-sticky', detail.remarks]]" :key="box[0]">
                                    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                                        <div class="flex items-center gap-2.5 border-b border-gray-100 px-5 py-3 dark:border-white/10">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid" :class="box[1]"></i></span>
                                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="box[0]"></h3>
                                        </div>
                                        <div class="whitespace-pre-line break-words px-5 py-4 text-sm leading-7 text-gray-800 dark:text-gray-200" x-text="box[2] || '-'"></div>
                                    </section>
                                </template>
                            </div>

                            {{-- Tracking timeline --}}
                            <div class="min-h-[320px] min-w-0 overflow-y-auto p-6 xl:col-span-5 xl:min-h-0">
                                <h3 class="mb-4 text-sm font-bold text-gray-800 dark:text-gray-100">Tracking Timeline</h3>
                                <p x-show="!detail.activities" class="text-sm text-gray-400"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i>Memuat…</p>
                                <div class="space-y-3">
                                    <template x-for="(a, i) in (detail.activities || [])" :key="i">
                                        <div class="relative flex gap-3">
                                            <div class="flex flex-col items-center">
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm text-white" :class="tl(a).circle"><i class="fa-solid" :class="tl(a).icon"></i></span>
                                                <span x-show="i < (detail.activities || []).length - 1" class="mt-1 w-px flex-1 bg-gray-200 dark:bg-white/10"></span>
                                            </div>
                                            <div class="min-w-0 flex-1 rounded-xl border border-gray-100 bg-white p-3 shadow-sm dark:border-white/[0.06] dark:bg-[#111827]">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="min-w-0">
                                                        <div class="text-sm font-semibold text-gray-900 dark:text-white" x-text="tl(a).title"></div>
                                                        <div class="mt-0.5 text-[11px] text-gray-400"><span x-text="a.user"></span> <span class="mx-1">•</span> <span x-text="a.time"></span></div>
                                                    </div>
                                                    <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold uppercase" :class="badge(a.status)" x-text="a.to"></span>
                                                </div>
                                                <div x-show="a.note" class="mt-3 whitespace-pre-line break-words rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200" x-text="a.note"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Create / edit; closes only through Batal or X --}}
        <div id="dclForm" x-show="formOpen" x-cloak class="itm sf-field fixed inset-0 z-[65] flex items-center justify-center p-4">
            <div class="itm-dialog flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden bg-white dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="form.eid ? 'Ubah Daily Checklist' : 'Tambah Daily Checklist'"></h2>
                        <p>Field bertanda * wajib diisi.</p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="closeForm()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <form id="dclFormFields" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="formErr" x-ref="formErr" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="formErr"></span>
                    </p>

                    <div class="itm-card grid gap-4 border bg-white p-5 sm:grid-cols-2 dark:bg-white/[0.02]">
                        <div class="min-w-0">
                            <label for="dclDate" class="mb-1.5 block">Date <span class="text-red-500">*</span></label>
                            <input id="dclDate" x-ref="date" type="date" x-model="form.date" required class="w-full">
                        </div>
                        <div class="min-w-0">
                            <label for="dclPic" class="mb-1.5 block">PIC Checklist <span class="text-red-500">*</span></label>
                            <input id="dclPic" type="text" x-model="form.pic" maxlength="100" required class="w-full">
                        </div>
                        <div class="min-w-0">
                            <label for="dclTenant" class="mb-1.5 block">Tenant Name</label>
                            <select id="dclTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                        </div>
                        <div class="min-w-0">
                            <label for="dclFloor" class="mb-1.5 block">Floor</label>
                            <select id="dclFloor" x-ref="floor" style="width: 100%"></select>
                        </div>
                        <div class="min-w-0">
                            <label for="dclSubject" class="mb-1.5 block">Subject <span class="text-red-500">*</span></label>
                            <input id="dclSubject" type="text" x-model="form.subject" maxlength="200" required class="w-full">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="dclDescription" class="mb-1.5 block">Deskripsi</label>
                            <textarea id="dclDescription" x-model="form.description" rows="4" maxlength="5000" class="w-full px-3 py-2"></textarea>
                        </div>
                        <div class="min-w-0" x-show="!form.eid">
                            <label for="dclStatus" class="mb-1.5 block">Status <span class="text-red-500">*</span></label>
                            <select id="dclStatus" x-ref="status" style="width: 100%">
                                <option></option>
                                <option value="D">Done</option>
                                <option value="P">In Progress</option>
                                <option value="O">Open</option>
                            </select>
                        </div>
                        <p x-show="form.eid" class="text-xs text-gray-400 sm:col-span-2"><i class="fa-solid fa-circle-info mr-1.5"></i>Status diubah lewat menu Actions di detail, dengan catatan.</p>
                        <div class="sm:col-span-2">
                            <label for="dclRemarks" class="mb-1.5 block">Remarks</label>
                            <textarea id="dclRemarks" x-model="form.remarks" rows="4" maxlength="5000" class="w-full px-3 py-2"></textarea>
                        </div>
                    </div>
                </form>

                <div class="itm-foot flex items-center justify-end gap-2 px-5 py-3.5">
                    <button type="button" class="itm-btn" @click="closeForm()">Batal</button>
                    <button type="submit" form="dclFormFields" class="itm-primary" :disabled="busy">
                        <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : 'Simpan'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dailyChecklist() {
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cols = ['', 'date', 'subject', 'tenant', 'floor', 'pic', 'status', 'created_by'];
            const tones = { O: 'red', P: 'yellow', D: 'green', X: 'slate' };
            const dots = { O: '#dc2626', P: '#ca8a04', D: '#16a34a' };
            const pills = {
                O: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/30',
                P: 'bg-yellow-50 text-yellow-700 ring-yellow-200 dark:bg-yellow-500/10 dark:text-yellow-300 dark:ring-yellow-500/30',
                D: 'bg-green-50 text-green-700 ring-green-200 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/30',
                X: 'bg-slate-100 text-slate-600 ring-slate-300 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10',
            };
            const baseUrl = '{{ route('tenantsupport.dailychecklist') }}';
            const dataUrl = '{{ route('tenantsupport.dailychecklist.data') }}';
            const tenantUrl = '{{ route('tenantsupport.dailychecklist.tenants') }}';
            const csrf = '{{ csrf_token() }}';
            const pretty = (day) => day ? new Date(day + 'T00:00:00Z').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' }) : '-';
            const blank = () => ({ eid: '', date: '', pic: '', tenantid: null, floorid: '', subject: '', description: '', status: '', remarks: '' });
            let dt = null;

            return {
                statuses: @json($statuses),
                floors: @json($floors),
                f: { status: 'P', year: '', floorid: '' },
                counts: {}, detail: null, ask: null, askTo: '', note: '', err: '', busy: false,
                formOpen: false, form: blank(), formErr: '',
                pretty: pretty,

                init() {
                    const self = this;
                    dt = $('#checklistTable').DataTable({
                        serverSide: true,
                        processing: true,
                        searchDelay: 400,
                        pageLength: 15,
                        lengthMenu: [[15, 25, 50, 100], [15, 25, 50, 100]],
                        order: [],
                        dom: '<"dt-toolbar"l f>rtip',
                        ajax(d, cb) {
                            const o = d.order[0];
                            const p = new URLSearchParams({
                                ...self.f,
                                search: d.search.value || '',
                                sort: o ? cols[o.column] : '',
                                dir: o ? o.dir : 'desc',
                                page: Math.floor(d.start / d.length) + 1,
                                per_page: d.length,
                            });
                            fetch(dataUrl + '?' + p, { headers: { Accept: 'application/json' } })
                                .then(r => r.ok ? r.json() : Promise.reject(r))
                                .then(j => {
                                    self.counts = j.counts;
                                    cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data });
                                })
                                .catch(() => cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [], error: 'Failed to load' }));
                        },
                        columns: [
                            { data: null, orderable: false, className: 'text-center dt-body-center', render: (v, t, r) => r.can_status
                                ? `<button type="button" class="js-update ${window.listCls.action.blue}"><i class="fa-solid fa-arrows-rotate text-[10px]"></i>Update</button>` : '' },
                            { data: 'date', render: v => `<span class="${window.listCls.doc}">${window.listDocText(esc(pretty(v)))}</span>` },
                            { data: 'subject', render: v => `<span class="block max-w-xs truncate" title="${esc(v)}">${esc(v)}</span>` },
                            { data: 'tenant', render: v => esc(v || '—') },
                            { data: 'floor', render: v => esc(v || '—') },
                            { data: 'pic', render: v => esc(v) },
                            { data: 'status', render: (v, t, r) => window.listBadge(tones[v] || 'slate', esc(r.status_label), true) },
                            { data: 'created_by', render: v => esc(v || '—') },
                        ],
                    });
                    $('#checklistTable tbody').on('click', 'tr', function (e) {
                        const r = dt.row(this).data();
                        if (r) self.open(r, !!e.target.closest('.js-update'));
                    });
                    this.$nextTick(() => this.initSelects());
                },
                reload(keepPage = false) { dt && dt.ajax.reload(null, !keepPage); },
                setStatus(s) { this.f.status = s; this.reload(); },
                badge(s) { return 'ring-1 ring-inset ' + (pills[s] || pills.X); },

                async send(method, url, body) {
                    const res = await fetch(url, {
                        method: method,
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Permintaan gagal.');
                    return json;
                },

                // ---- detail ----
                async open(row, askStatus = false) {
                    this.detail = { ...row };
                    this.ask = null;
                    this.err = '';
                    if (askStatus && row.can_status) this.openAsk('status');
                    try {
                        const json = await this.send('GET', baseUrl + '/' + row.eid);
                        if (this.detail && this.detail.eid === row.eid) this.detail = json.data;
                    } catch (e) { toastr.error(e.message); }
                },
                openAsk(kind, to = '') {
                    // without a chosen target, suggest the next step: Open -> In Progress -> Done
                    this.askTo = to || { O: 'P', P: 'D', D: 'P' }[this.detail.status];
                    this.note = '';
                    this.err = '';
                    this.ask = kind;
                    this.$nextTick(() => this.$refs.askNote && this.$refs.askNote.focus());
                },
                closeAsk() { if (!this.busy) { this.ask = null; this.err = ''; } },
                target() { return this.ask === 'cancel' ? 'X' : this.askTo; },
                askUi() {
                    if (this.ask === 'cancel') {
                        return { title: 'Batalkan Checklist', cta: 'Batalkan Checklist', icon: 'fa-ban', soft: 'border-rose-100 bg-rose-50/60 dark:border-white/10 dark:bg-rose-500/10',
                            tile: 'bg-rose-500 ring-rose-100 dark:ring-rose-500/20', btn: 'bg-rose-600 hover:bg-rose-700' };
                    }
                    return { title: 'Update Status', cta: 'Simpan Status', icon: 'fa-arrows-rotate', soft: 'border-blue-100 bg-blue-50/60 dark:border-white/10 dark:bg-blue-500/10',
                        tile: 'bg-blue-600 ring-blue-100 dark:ring-blue-500/20', btn: 'bg-blue-600 hover:bg-blue-700' };
                },
                async confirmAsk() {
                    if (this.busy) return;
                    this.busy = true;
                    this.err = '';
                    try {
                        const cancel = this.ask === 'cancel';
                        const json = await this.send('POST', baseUrl + '/' + this.detail.eid + (cancel ? '/cancel' : '/status'),
                            cancel ? { note: this.note } : { status: this.askTo, note: this.note });
                        this.detail = json.data;
                        this.ask = null;
                        toastr.success(json.message);
                        this.reload(true);
                    } catch (e) { this.err = e.message; } finally { this.busy = false; }
                },
                tl(a) {
                    const byStatus = { O: ['bg-red-500', 'fa-rotate-left'], P: ['bg-yellow-500', 'fa-play'], D: ['bg-emerald-500', 'fa-check'] };
                    if (a.type === 'Created') return { circle: 'bg-blue-500', icon: 'fa-plus', title: 'Checklist dibuat' };
                    if (a.type === 'Edited') return { circle: 'bg-slate-500', icon: 'fa-pen', title: 'Data diubah' };
                    if (a.type === 'Cancel') return { circle: 'bg-rose-500', icon: 'fa-ban', title: 'Checklist dibatalkan' };
                    const [circle, icon] = byStatus[a.status] || ['bg-slate-400', 'fa-circle-info'];
                    return { circle: circle, icon: icon, title: 'Status: ' + a.from + ' → ' + a.to };
                },

                // ---- form ----
                initSelects() {
                    $(this.$refs.tenant).select2({
                        width: '100%',
                        placeholder: '— Pilih tenant · ketik untuk mencari —',
                        allowClear: true,
                        ajax: { url: tenantUrl, dataType: 'json', delay: 250, data: (p) => ({ q: p.term || '', page: p.page || 1 }) },
                        templateResult: (item) => item.meta
                            ? $('<div>').append($('<div class="truncate">').text(item.text), $('<div class="truncate text-xs opacity-60">').text(item.meta))
                            : item.text,
                        language: { searching: () => 'Mencari…', loadingMore: () => 'Memuat…', noResults: () => 'Tenant tidak ditemukan', errorLoading: () => 'Tenant gagal dimuat' },
                    })
                        .on('change', (e) => { this.form.tenantid = e.target.value ? Number(e.target.value) : null; })
                        // picking a tenant fills its floor
                        .on('select2:select', (e) => { if (e.params.data.floorid) this.setFloor(e.params.data.floorid); });

                    $(this.$refs.floor).select2({ width: '100%', placeholder: '— Pilih —', allowClear: true })
                        .on('change', (e) => { this.form.floorid = e.target.value || ''; });

                    // status options carry their colour
                    const status = (item) => dots[item.id]
                        ? $('<span class="font-semibold">').css('color', dots[item.id]).text(item.text)
                        : item.text;
                    $(this.$refs.status).select2({ width: '100%', placeholder: '— Pilih —', minimumResultsForSearch: Infinity, templateResult: status, templateSelection: status })
                        .on('change', (e) => { this.form.status = e.target.value || ''; });
                },
                setFloor(id) {
                    const $select = $(this.$refs.floor);
                    $select.empty().append(new Option('', ''));
                    this.floors
                        .filter((f) => f.status === 'A' || String(f.id) === String(id))
                        .forEach((f) => $select.append(new Option(f.floor, f.id, false, String(f.id) === String(id))));
                    $select.trigger('change');
                },
                setTenant(id, text) {
                    const $select = $(this.$refs.tenant);
                    $select.empty().append(new Option('', ''));
                    if (id) $select.append(new Option(text || 'Tenant #' + id, id, true, true));
                    $select.trigger('change');
                },
                openForm(form, tenantText) {
                    this.formErr = '';
                    this.form = form;
                    this.formOpen = true;
                    this.$nextTick(() => {
                        const floorid = form.floorid;
                        this.setTenant(form.tenantid, tenantText);
                        this.setFloor(floorid);
                        $(this.$refs.status).val(form.status).trigger('change');
                        this.$refs.date.focus();
                    });
                },
                openCreate() {
                    const today = new Date().toLocaleDateString('en-CA');
                    this.openForm({ ...blank(), date: today }, '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.detail[k] ?? '']));
                    form.tenantid = this.detail.tenantid;
                    this.openForm(form, this.detail.tenant);
                },
                closeForm() { if (!this.busy) this.formOpen = false; },
                fail(message) {
                    this.formErr = message;
                    this.$nextTick(() => this.$refs.formErr.scrollIntoView({ block: 'nearest' }));
                },
                async save() {
                    if (this.busy) return;
                    const { eid, ...data } = this.form;
                    if (!eid && !data.status) return this.fail('Pilih Status.');
                    data.floorid = data.floorid || null;

                    this.busy = true;
                    this.formErr = '';
                    try {
                        const json = await this.send(eid ? 'PUT' : 'POST', eid ? baseUrl + '/' + eid : baseUrl, data);
                        this.formOpen = false;
                        toastr.success(json.message);
                        if (eid) {
                            this.detail = json.data;
                            this.reload(true);
                        } else {
                            // show the list the new entry is in
                            this.setStatus(json.data.status);
                        }
                    } catch (e) { this.fail(e.message); } finally { this.busy = false; }
                },
            };
        }
    </script>
</x-app-layout>
