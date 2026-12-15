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
        #dclForm.is-edit { --itm-icon: "\f304"; }
        /* icon inside the field */
        #dclForm .dcl-icon > i { position: absolute; left: .875rem; top: 50%; z-index: 5; transform: translateY(-50%); font-size: .8125rem; color: #9ca3af; pointer-events: none; transition: color .15s; }
        #dclForm .dcl-icon:focus-within > i { color: var(--color-blue-600); }
        #dclForm .dcl-icon input { padding-left: 2.5rem; }
        #dclForm .dcl-icon .select2-container .select2-selection--single .select2-selection__rendered { padding-left: 2.5rem; }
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
                <x-ts-all-list />
                <x-ts-filter icon="fa-calendar" class="w-40">
                    <select x-model="f.year" @change="reload()" class="ts-s2" title="Year">
                        <option value="">All Years</option>
                        @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-building" class="w-52">
                    <select x-model="f.siteid" @change="reload()" class="ts-s2" title="Site">
                        <option value="">All Sites</option>
                        @foreach ($sites as $s)<option value="{{ $s->siteid }}">{{ $s->sitename }}</option>@endforeach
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
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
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
                                            <span class="text-[0.6875rem] text-gray-400" x-text="note.length + ' / 1000'"></span>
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
                        <div class="flex flex-nowrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3.5 sm:flex-wrap sm:px-6 dark:border-white/[0.06]">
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
                            <div class="flex shrink-0 items-center justify-end gap-1 sm:gap-2" x-data="{ menu: false }" @click.outside="menu = false">
                                <div class="relative" x-show="detail.can_status || detail.can_edit || detail.can_cancel">
                                    <button type="button" :disabled="busy" @click="menu = !menu"
                                        aria-label="Actions" class="inline-flex h-10 w-10 items-center justify-center gap-2 rounded-lg text-gray-500 transition hover:bg-gray-100 disabled:opacity-50 sm:w-auto sm:bg-blue-600 sm:px-4 sm:text-sm sm:font-semibold sm:text-white sm:shadow-sm sm:hover:bg-blue-700 dark:text-gray-300 dark:hover:bg-white/10 sm:dark:text-white">
                                        <span class="sm:hidden"><i class="fa-solid fa-ellipsis-vertical text-base"></i></span><span class="hidden items-center gap-2 sm:inline-flex"><i class="fa-solid fa-bolt text-[0.875rem]"></i><span>Actions</span><i class="fa-solid fa-chevron-down text-[0.6875rem] transition" :class="menu && 'rotate-180'"></i></span>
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
                                <button type="button" @click="detail = null; ask = null" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10 dark:hover:text-gray-200" aria-label="Close"><i class="fa-solid fa-xmark text-[1rem]"></i></button>
                            </div>
                        </div>

                        {{-- Body --}}
                        <div class="grid min-h-0 flex-1 grid-cols-1 auto-rows-max overflow-y-auto bg-slate-50 xl:auto-rows-auto xl:grid-cols-12 xl:overflow-hidden dark:bg-[#0b1220]">
                            <div class="space-y-4 p-5 xl:min-h-0 xl:col-span-7 xl:overflow-y-auto">
                                {{-- where the checklist stands; clicking another step updates the status --}}
                                <section x-show="detail.status !== 'X'" class="rounded-2xl border border-gray-100 bg-white px-5 pb-4 pt-5 shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                                    <div class="flex items-start">
                                        <template x-for="(s, i) in statusChoices" :key="s.key">
                                            <div class="relative flex flex-1 flex-col items-center">
                                                <span x-show="i > 0" class="absolute right-1/2 top-5 h-0.5 w-full" :class="step(detail.status) >= i ? 'bg-blue-500' : 'bg-gray-200 dark:bg-white/10'"></span>
                                                <button type="button" @click="openAsk('status', s.key)" :disabled="!detail.can_status || detail.status === s.key"
                                                    :title="detail.status === s.key ? 'Status saat ini' : 'Ubah ke ' + statuses[s.key]"
                                                    class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full text-sm ring-4 transition enabled:hover:scale-110 enabled:hover:shadow-md disabled:cursor-default"
                                                    :class="detail.status === s.key ? s.dot + ' ring-blue-100 shadow-md dark:ring-blue-500/20' : 'bg-gray-100 text-gray-400 ring-white dark:bg-gray-800 dark:ring-[#0f172a]'">
                                                    <i class="fa-solid" :class="s.icon"></i>
                                                </button>
                                                <span class="mt-2 text-xs font-semibold" :class="detail.status === s.key ? 'text-gray-900 dark:text-white' : 'text-gray-400'" x-text="statuses[s.key]"></span>
                                            </div>
                                        </template>
                                    </div>
                                    <p x-show="detail.can_status" class="mt-3 text-center text-[0.6875rem] text-gray-400">Klik status lain untuk memperbarui</p>
                                </section>
                                <section x-show="detail.status === 'X'" class="flex items-start gap-3 rounded-2xl border border-rose-100 bg-rose-50 px-5 py-4 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white"><i class="fa-solid fa-ban"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold">Checklist dibatalkan</p>
                                        <p class="whitespace-pre-line break-words text-xs opacity-80" x-text="cancelInfo()"></p>
                                    </div>
                                </section>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <template x-for="f in [
                                        ['Date', 'fa-calendar', pretty(detail.date)],
                                        ['PIC Checklist', 'fa-user', detail.pic],
                                        ['Tenant Name', 'fa-store', detail.tenant || '-'],
                                        ['Floor', 'fa-layer-group', detail.floor || '-'],
                                    ]" :key="f[0]">
                                        <div class="flex min-w-0 items-center gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid" :class="f[1]"></i></span>
                                            <div class="min-w-0">
                                                <p class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400" x-text="f[0]"></p>
                                                <p class="mt-0.5 break-words text-sm font-semibold text-gray-800 dark:text-white" x-text="f[2]"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <template x-for="box in [['Deskripsi', 'fa-align-left', detail.description], ['Remarks', 'fa-note-sticky', detail.remarks]]" :key="box[0]">
                                    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-white/10 dark:bg-[#0f172a]">
                                        <div class="flex items-center gap-2.5 border-b border-gray-100 px-5 py-3 dark:border-white/10">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid" :class="box[1]"></i></span>
                                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="box[0]"></h3>
                                        </div>
                                        <div class="min-h-[3.5rem] whitespace-pre-line break-words px-5 py-4 text-sm leading-7"
                                            :class="box[2] ? 'text-gray-800 dark:text-gray-200' : 'italic text-gray-400'" x-text="box[2] || 'Belum diisi'"></div>
                                    </section>
                                </template>

                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 px-1 text-xs text-gray-400">
                                    <span><i class="fa-solid fa-circle-plus mr-1.5"></i><span x-text="'Dibuat oleh ' + detail.created_by + (detail.created_at ? ' · ' + detail.created_at : '')"></span></span>
                                    <span x-show="detail.updated_by"><i class="fa-solid fa-pen mr-1.5"></i><span x-text="'Diubah oleh ' + detail.updated_by + ' · ' + detail.updated_at"></span></span>
                                    <span x-show="detail.status !== 'X' && !detail.can_edit"><i class="fa-solid fa-lock mr-1.5"></i>Hanya pembuat yang dapat mengubah atau membatalkan</span>
                                </div>
                            </div>

                            {{-- Tracking timeline --}}
                            <div class="flex min-h-[320px] min-w-0 flex-col border-t border-gray-100 bg-white xl:col-span-5 xl:min-h-0 xl:border-l xl:border-t-0 dark:border-white/[0.06] dark:bg-[#0f172a]">
                                <div class="flex items-center gap-1 border-b border-gray-100 px-5 py-2.5 dark:border-white/10">
                                    <template x-for="t in [['activity', 'Tracking', 'fa-clock-rotate-left'], ['files', 'Attachments', 'fa-paperclip']]" :key="t[0]">
                                        <button type="button" @click="tab = t[0]"
                                            class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-4 py-2 text-[0.8125rem] font-semibold transition-all duration-200"
                                            :class="tab === t[0] ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white'">
                                            <i class="fa-solid text-[0.75rem]" :class="t[2]"></i><span x-text="t[1]"></span>
                                            <span class="rounded-full px-1.5 text-[0.625rem]" :class="tab === t[0] ? 'bg-white/20' : 'bg-slate-100 dark:bg-white/10'"
                                                x-text="(t[0] === 'activity' ? (detail.activities || []) : (detail.attachments || [])).length"></span>
                                        </button>
                                    </template>
                                </div>

                                {{-- Attachments --}}
                                <div x-show="tab === 'files'" x-cloak class="flex min-h-0 flex-1 flex-col">
                                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                                        <p x-show="!detail.attachments" class="text-sm text-gray-400"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i>Memuat…</p>
                                        <div x-show="detail.attachments && !detail.attachments.length" class="rounded-xl border border-dashed border-gray-300 py-10 text-center text-sm text-gray-400 dark:border-white/15">
                                            <i class="fa-regular fa-images mb-2 block text-2xl"></i>Belum ada lampiran
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <template x-for="a in (detail.attachments || [])" :key="a.eid">
                                                <div class="group relative min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:border-blue-300 dark:border-white/[0.06] dark:bg-[#111827]">
                                                    <a :href="a.url" target="_blank" class="block">
                                                        <div class="flex h-28 items-center justify-center overflow-hidden bg-slate-100 text-2xl text-slate-400 dark:bg-white/5">
                                                            <template x-if="a.is_image"><img :src="a.url" :alt="a.name" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105"></template>
                                                            <template x-if="!a.is_image"><i class="fa-solid fa-circle-play"></i></template>
                                                        </div>
                                                        <div class="px-3 py-2">
                                                            <p class="truncate text-xs font-semibold text-gray-800 dark:text-white" :title="a.name" x-text="a.name"></p>
                                                            <p class="truncate text-[0.6875rem] text-gray-400" x-text="a.user + ' · ' + a.time"></p>
                                                        </div>
                                                    </a>
                                                    <button type="button" x-show="a.can_delete" @click="removeFile(a)" :disabled="busy" title="Hapus file" aria-label="Hapus file"
                                                        class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-lg bg-white/90 text-xs text-red-600 shadow transition hover:bg-red-600 hover:text-white dark:bg-gray-900/90">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div x-show="detail.status !== 'X'" class="border-t border-gray-100 p-4 dark:border-white/10">
                                        <p x-show="fileErr && !formOpen" x-text="fileErr" class="mb-2 whitespace-pre-line rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600 dark:bg-red-500/10"></p>
                                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-blue-300 py-2.5 text-sm font-semibold text-blue-600 transition hover:bg-blue-50 dark:border-blue-500/40 dark:text-blue-300 dark:hover:bg-blue-500/10" :class="uploading && 'pointer-events-none opacity-50'">
                                            <i class="fa-solid text-xs" :class="uploading ? 'fa-circle-notch fa-spin' : 'fa-plus'"></i><span x-text="uploading ? 'Mengunggah…' : 'Upload attachment'"></span>
                                            <input type="file" class="hidden" multiple accept=".jpg,.jpeg,.png,video/*" @change="addToDetail($event)">
                                        </label>
                                        <p class="mt-2 text-center text-[0.6875rem] text-gray-400">JPG, JPEG, PNG atau video · maks. 5 MB per file</p>
                                    </div>
                                </div>

                                <div x-show="tab === 'activity'" class="min-h-0 flex-1 overflow-y-auto p-5">
                                    <p x-show="!detail.activities" class="text-sm text-gray-400"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i>Memuat…</p>
                                    <div class="space-y-3">
                                        <template x-for="(a, i) in (detail.activities || [])" :key="i">
                                            <div class="relative flex gap-3">
                                                <div class="flex flex-col items-center">
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs text-white" :class="tl(a).circle"><i class="fa-solid" :class="tl(a).icon"></i></span>
                                                    <span x-show="i < (detail.activities || []).length - 1" class="mt-1 w-px flex-1 bg-gray-200 dark:bg-white/10"></span>
                                                </div>
                                                <div class="min-w-0 flex-1 rounded-xl border border-gray-100 bg-white p-3 shadow-sm dark:border-white/[0.06] dark:bg-[#111827]">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <div class="text-sm font-semibold text-gray-900 dark:text-white" x-text="tl(a).title"></div>
                                                            <div class="mt-0.5 text-[0.6875rem] text-gray-400"><span x-text="a.user"></span> <span class="mx-1">•</span> <span x-text="a.time"></span></div>
                                                        </div>
                                                        <span class="shrink-0 rounded-full px-3 py-1 text-[0.6875rem] font-bold uppercase" :class="badge(a.status)" x-text="a.to"></span>
                                                    </div>
                                                    <div x-show="a.note" class="mt-3 whitespace-pre-line break-words rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200" x-text="a.note"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Create / edit; closes only through Batal or X --}}
        <div id="dclForm" x-show="formOpen" x-cloak :class="form.eid && 'is-edit'" class="itm sf-field fixed inset-0 z-[65] flex items-center justify-center p-4">
            <div class="itm-dialog flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden bg-white dark:bg-[#0f172a]">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="form.eid ? 'Ubah Daily Checklist' : 'Tambah Daily Checklist'"></h2>
                        <p x-text="form.eid ? 'Perbarui data checklist' : 'Catat hasil pengecekan harian'"></p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="closeForm()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <form id="dclFormFields" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="formErr" x-ref="formErr" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="formErr"></span>
                    </p>

                    <div class="grid items-stretch gap-4 lg:grid-cols-12">
                        {{-- what was checked --}}
                        <div class="itm-card flex min-w-0 flex-col gap-4 border bg-white p-5 lg:col-span-7 dark:bg-white/[0.02]">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-clipboard-list"></i></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Informasi checklist</p>
                                    <p class="text-xs text-gray-400">Kapan, siapa dan apa yang dicek</p>
                                </div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="min-w-0">
                                    <label for="dclDate" class="mb-1.5 block">Date <span class="text-red-500">*</span></label>
                                    <div class="dcl-icon relative">
                                        <i class="fa-regular fa-calendar"></i>
                                        <input id="dclDate" x-ref="date" type="date" x-model="form.date" required class="w-full">
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <label for="dclPic" class="mb-1.5 block">PIC Checklist</label>
                                    <div class="dcl-icon relative">
                                        <i class="fa-regular fa-user"></i>
                                        <input id="dclPic" type="text" :value="form.pic" readonly tabindex="-1" class="w-full" title="Diisi otomatis dari user yang login">
                                    </div>
                                </div>
                                <div class="min-w-0 sm:col-span-2">
                                    <label for="dclSubject" class="mb-1.5 block">Subject <span class="text-red-500">*</span></label>
                                    <div class="dcl-icon relative">
                                        <i class="fa-solid fa-heading"></i>
                                        <input id="dclSubject" type="text" x-model="form.subject" maxlength="200" required class="w-full" placeholder="mis. Cek kebersihan area tenant">
                                    </div>
                                </div>
                            </div>
                            <div class="flex min-h-[12rem] flex-1 flex-col">
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="dclDescription">Deskripsi</label>
                                    <span class="text-[0.6875rem] text-gray-400" x-text="(form.description || '').length + ' / 5000'"></span>
                                </div>
                                <textarea id="dclDescription" x-model="form.description" maxlength="5000" class="w-full flex-1 resize-none px-3.5 py-2.5 leading-relaxed" placeholder="Detail hasil pengecekan…"></textarea>
                            </div>
                        </div>

                        <div class="min-w-0 space-y-4 lg:col-span-5">
                            {{-- where --}}
                            <div class="itm-card space-y-4 border bg-white p-5 dark:bg-white/[0.02]">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-location-dot"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Lokasi</p>
                                        <p class="text-xs text-gray-400">Memilih tenant mengisi lantainya</p>
                                    </div>
                                </div>
                                <div>
                                    <label for="dclTenant" class="mb-1.5 block">Tenant Name</label>
                                    <div class="dcl-icon relative">
                                        <i class="fa-solid fa-store"></i>
                                        <select id="dclTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                                    </div>
                                </div>
                                <div>
                                    <label for="dclFloor" class="mb-1.5 block">Floor</label>
                                    <div class="dcl-icon relative">
                                        <i class="fa-solid fa-layer-group"></i>
                                        <select id="dclFloor" x-ref="floor" style="width: 100%"></select>
                                    </div>
                                </div>
                            </div>

                            {{-- result --}}
                            <div class="itm-card space-y-4 border bg-white p-5 dark:bg-white/[0.02]">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-flag"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Status & catatan</p>
                                        <p class="text-xs text-gray-400" x-text="form.eid ? 'Status diubah lewat menu Actions di detail' : 'Pilih kondisi saat ini'"></p>
                                    </div>
                                </div>

                                <div>
                                    <span class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Status <span x-show="!form.eid" class="text-red-500">*</span></span>
                                    <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Status">
                                        <template x-for="s in statusChoices" :key="s.key">
                                            <button type="button" role="radio" :aria-checked="form.status === s.key" @click="form.status = s.key; formErr = ''" :disabled="!!form.eid"
                                                class="flex flex-col items-center gap-2 rounded-xl border px-2 py-3 text-xs font-semibold transition enabled:hover:-translate-y-0.5 enabled:hover:shadow-sm disabled:cursor-default"
                                                :class="form.status === s.key ? s.on : 'border-gray-200 text-gray-500 dark:border-white/10 dark:text-gray-400 ' + (form.eid ? 'opacity-45' : 'hover:bg-gray-50 dark:hover:bg-white/5')">
                                                <span class="flex h-9 w-9 items-center justify-center rounded-full text-sm transition" :class="form.status === s.key ? s.dot : s.idle"><i class="fa-solid" :class="s.icon"></i></span>
                                                <span x-text="statuses[s.key]"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <label for="dclRemarks">Remarks</label>
                                        <span class="text-[0.6875rem] text-gray-400" x-text="(form.remarks || '').length + ' / 5000'"></span>
                                    </div>
                                    <textarea id="dclRemarks" x-model="form.remarks" rows="3" maxlength="5000" class="w-full resize-none px-3.5 py-2.5 leading-relaxed" placeholder="Catatan tambahan…"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- files picked here are uploaded right after Simpan --}}
                    <div class="itm-card mt-4 border bg-white p-5 dark:bg-white/[0.02]">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fa-solid fa-paperclip"></i></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Lampiran</p>
                                <p class="text-xs text-gray-400" x-text="form.eid ? 'File baru ditambahkan; yang sudah tersimpan ada di tab Attachments' : 'Foto atau video pendukung (opsional)'"></p>
                            </div>
                        </div>
                        <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false; pickFiles($event.dataTransfer.files)">
                            <div class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed px-4 py-5 text-center transition"
                                :class="dragging ? 'border-blue-500 bg-blue-50 dark:bg-blue-500/10' : 'border-gray-200 hover:border-blue-400 hover:bg-blue-50/50 dark:border-white/15 dark:hover:bg-blue-500/5'"
                                role="button" tabindex="0" @click="$refs.picker.click()" @keydown.enter.prevent="$refs.picker.click()">
                                <i class="fa-solid fa-cloud-arrow-up text-xl text-blue-500"></i>
                                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Klik atau tarik file ke sini</p>
                                <p class="text-[0.6875rem] text-gray-400">JPG, JPEG, PNG atau video · maks. 5 MB per file</p>
                            </div>
                            <input x-ref="picker" type="file" class="hidden" multiple accept=".jpg,.jpeg,.png,video/*" @change="pickFiles($event.target.files); $event.target.value = ''">
                        </div>
                        <p x-show="fileErr && formOpen" x-text="fileErr" class="mt-3 whitespace-pre-line rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600 dark:bg-red-500/10"></p>
                        <div x-show="files.length" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            <template x-for="(f, i) in files" :key="f.id">
                                <div class="flex min-w-0 items-center gap-3 rounded-xl border border-gray-200 bg-white p-2 dark:border-white/10 dark:bg-white/[0.03]">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10">
                                        <template x-if="f.preview"><img :src="f.preview" alt="" class="h-full w-full object-cover"></template>
                                        <template x-if="!f.preview"><i class="fa-solid fa-film"></i></template>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100" :title="f.file.name" x-text="f.file.name"></p>
                                        <p class="text-[0.6875rem] text-gray-400" x-text="fileSize(f.file.size)"></p>
                                    </div>
                                    <button type="button" @click="dropFile(i)" :disabled="busy" aria-label="Buang file" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-gray-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </form>

                <div class="itm-foot flex items-center justify-between gap-3 px-5 py-3.5">
                    <p class="text-xs text-gray-400"><span class="text-red-500">*</span> Wajib diisi</p>
                    <div class="flex items-center gap-2">
                        <button type="button" class="itm-btn" @click="closeForm()">Batal</button>
                        <button type="submit" form="dclFormFields" class="itm-primary" :disabled="busy">
                            <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : 'Simpan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dailyChecklist() {
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cols = ['', 'date', 'subject', 'tenant', 'floor', 'pic', 'status', 'created_by'];
            const tones = { O: 'red', P: 'yellow', D: 'green', X: 'slate' };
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
            let fileId = 0;
            const extensions = ['jpg', 'jpeg', 'png', 'mp4', 'mov', 'avi', 'mkv', 'webm', 'wmv', 'm4v', '3gp'];
            // same rule as the server: image or video, 5 MB each
            const fileProblem = (file) => {
                if (!extensions.includes(file.name.split('.').pop().toLowerCase())) return file.name + ': hanya gambar (JPG, JPEG, PNG) atau video.';
                return file.size > 5 * 1024 * 1024 ? file.name + ': ukuran melebihi 5 MB.' : '';
            };

            return {
                statuses: @json($statuses),
                floors: @json($floors),
                me: @json(auth()->user()->name ?: auth()->user()->username),
                // the status buttons of the create form
                statusChoices: [
                    { key: 'O', icon: 'fa-folder-open', on: 'border-red-400 bg-red-50 text-red-700 ring-4 ring-red-100 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/10', dot: 'bg-red-500 text-white', idle: 'bg-red-50 text-red-500 dark:bg-red-500/10' },
                    { key: 'P', icon: 'fa-hourglass-half', on: 'border-yellow-400 bg-yellow-50 text-yellow-700 ring-4 ring-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-300 dark:ring-yellow-500/10', dot: 'bg-yellow-500 text-white', idle: 'bg-yellow-50 text-yellow-600 dark:bg-yellow-500/10' },
                    { key: 'D', icon: 'fa-check', on: 'border-green-500 bg-green-50 text-green-700 ring-4 ring-green-100 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/10', dot: 'bg-green-600 text-white', idle: 'bg-green-50 text-green-600 dark:bg-green-500/10' },
                ],
                f: { allsites: '', tenantid: '', status: 'P', year: '', siteid: '', floorid: '' },
                counts: {}, detail: null, ask: null, askTo: '', note: '', err: '', busy: false,
                formOpen: false, form: blank(), formErr: '',
                tab: 'activity', files: [], fileErr: '', dragging: false, uploading: false,
                pretty: pretty,

                // ---- attachments ----
                async uploadFile(eid, file) {
                    const body = new FormData();
                    body.append('file', file);
                    // no double-submit guard: picking the same file twice must still finish
                    const res = await fetch(baseUrl + '/' + eid + '/upload', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-No-Guard': '1' }, body: body });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(json.message || file.name + ': gagal diunggah.');
                    return json.attachments;
                },
                /** Uploads one by one; returns the saved list and the messages of the files that failed. */
                async uploadAll(eid, files) {
                    let attachments = null;
                    const errors = [];
                    for (const file of files) {
                        try { attachments = await this.uploadFile(eid, file); } catch (e) { errors.push(e.message); }
                    }
                    return { attachments, errors };
                },
                pickFiles(list) {
                    const errors = [];
                    Array.from(list).forEach((file) => {
                        const problem = fileProblem(file);
                        if (problem) return errors.push(problem);
                        this.files.push({ id: ++fileId, file: file, preview: file.type.startsWith('image/') ? URL.createObjectURL(file) : '' });
                    });
                    this.fileErr = errors.join('\n');
                },
                dropFile(index) {
                    const [removed] = this.files.splice(index, 1);
                    if (removed && removed.preview) URL.revokeObjectURL(removed.preview);
                },
                clearFiles() {
                    this.files.forEach((f) => f.preview && URL.revokeObjectURL(f.preview));
                    this.files = [];
                    this.fileErr = '';
                },
                fileSize(bytes) {
                    return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
                },
                async addToDetail(event) {
                    const picked = Array.from(event.target.files);
                    event.target.value = '';
                    if (!picked.length || this.uploading) return;
                    const eid = this.detail.eid;
                    const problems = picked.map(fileProblem).filter(Boolean);
                    this.uploading = true;
                    this.fileErr = '';
                    const result = await this.uploadAll(eid, picked.filter((file) => !fileProblem(file)));
                    this.uploading = false;
                    if (this.detail && this.detail.eid === eid) {
                        if (result.attachments) this.detail.attachments = result.attachments;
                        this.fileErr = problems.concat(result.errors).join('\n');
                    }
                    if (result.attachments) toastr.success('Lampiran diunggah');
                },
                async removeFile(file) {
                    const answer = await Swal.fire({ icon: 'warning', title: 'Hapus file ini?', text: file.name, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
                    if (!answer.isConfirmed) return;
                    this.busy = true;
                    try {
                        const json = await this.send('DELETE', '{{ url('/tenant-support/daily-checklist/attachment') }}/' + file.eid);
                        this.detail.attachments = json.attachments;
                    } catch (e) { toastr.error(e.message); } finally { this.busy = false; }
                },

                init() {
                    const self = this;
                    dt = $('#checklistTable').DataTable({
                        serverSide: true,
                        processing: true,
                        searchDelay: 400,
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                        order: [],
                        dom: '<"dt-toolbar"l f>rtip',
                        ajax(d, cb) {
                            const o = d.order[0];
                            const p = new URLSearchParams({
                                ...self.f,
                                search: d.search.value || '',
                                sort: o ? cols[o.column] : '',
                                dir: o ? o.dir : 'desc',
                                page: d.length > 0 ? Math.floor(d.start / d.length) + 1 : 1,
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
                                ? `<button type="button" class="js-update ${window.listCls.action.blue}"><i class="fa-solid fa-arrows-rotate text-[0.625rem]"></i>Update</button>` : '' },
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
                    this.tab = 'activity';
                    this.fileErr = '';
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
                step(status) { return ['O', 'P', 'D'].indexOf(status); },
                cancelInfo() {
                    const a = (this.detail?.activities || []).find((x) => x.type === 'Cancel');
                    return a ? [a.user + ' · ' + a.time, a.note].filter(Boolean).join('\n') : '';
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
                        .on('change', (e) => { this.form.tenantid = e.target.value || null; })
                        // picking a tenant fills its floor
                        .on('select2:select', (e) => { if (e.params.data.floorid) this.setFloor(e.params.data.floorid); });

                    $(this.$refs.floor).select2({ width: '100%', placeholder: '— Pilih —', allowClear: true })
                        .on('change', (e) => { this.form.floorid = e.target.value || ''; });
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
                    this.clearFiles();
                    this.form = form;
                    this.formOpen = true;
                    this.$nextTick(() => {
                        const floorid = form.floorid;
                        this.setTenant(form.tenantid, tenantText);
                        this.setFloor(floorid);
                        this.$refs.date.focus();
                    });
                },
                openCreate() {
                    const today = new Date().toLocaleDateString('en-CA');
                    this.openForm({ ...blank(), date: today, pic: this.me }, '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.detail[k] ?? '']));
                    form.tenantid = this.detail.tenantid;
                    this.openForm(form, this.detail.tenant);
                },
                closeForm() {
                    if (this.busy) return;
                    this.formOpen = false;
                    this.clearFiles();
                },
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
                        // the entry is saved from here on: a failed file is reported, never a reason to save twice
                        const result = await this.uploadAll(json.data.eid, this.files.map((f) => f.file));
                        if (result.attachments) json.data.attachments = result.attachments;
                        this.formOpen = false;
                        this.clearFiles();
                        toastr.success(json.message);
                        if (result.errors.length) {
                            Swal.fire({ icon: 'warning', title: 'Ada lampiran yang gagal diunggah', text: result.errors.join(' '), footer: 'Data sudah tersimpan. Unggah lagi lewat tab Attachments.' });
                        }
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
