{{-- Email blast to tenant correspondents (full screen); script in master-blast-js --}}
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<style>
    #blastModal { --itm-icon: "\f0e0"; }
    #blastModal .itm-dialog { border-radius: 0; }

    /* the message box takes the height that is left */
    #blastModal .blast-message { display: flex; flex: 1 0 auto; flex-direction: column; min-height: 20rem; }
    #blastModal #blastEditor { flex: 1 1 0; height: auto; min-height: 0; font-size: .875rem; }
    #blastModal #blastEditor .ql-editor { height: 100%; overflow-y: auto; }

    /* To / CC: address chips and the entry share one field */
    #blastModal .blast-box { display: flex; flex-wrap: wrap; align-items: center; gap: .375rem; max-height: 8.5rem; overflow-y: auto; padding: .375rem .5rem; border: 1px solid #d1d5db; border-radius: .5rem; background: #fff; cursor: text; }
    #blastModal .blast-box:focus-within { border-color: var(--color-sky-600, #3b82f6); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #3b82f6) 14%, transparent); }
    #blastModal .blast-box .blast-entry { flex: 1 1 14rem; min-width: 0; height: 1.75rem; padding: 0 .25rem; border: 0; background: transparent; box-shadow: none; font-size: .875rem; }
    .dark #blastModal .blast-box { background: #111827; border-color: #4b5563; }
    .dark #blastModal .blast-box .blast-entry { background: transparent; color: #f3f4f6; }
</style>

<div id="blastModal" class="tsModalBackdrop itm sf-field fixed inset-0 z-50 hidden items-stretch justify-center opacity-0 transition-opacity duration-200">
    <div class="ts-modal-panel itm-dialog relative flex h-full w-full scale-95 flex-col overflow-hidden bg-white opacity-0 transition-all duration-200 dark:bg-[#0f172a]">
        <div class="itm-head">
            <div>
                <h2>Email Blast</h2>
                <p>Send one email to tenant correspondents</p>
            </div>
            <div class="flex gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                <button type="button" class="blastTab rounded-md px-3 text-xs font-semibold" data-view="compose">Compose</button>
                <button type="button" class="blastTab rounded-md px-3 text-xs font-semibold" data-view="sent">Sent</button>
            </div>
            <button type="button" class="tsModalClose itm-close inline-flex items-center justify-center" data-modal="blastModal" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>

        <div class="itm-body min-h-0 flex-1 overflow-y-auto overflow-x-hidden p-5">
            {{-- compose --}}
            <div class="blastView grid content-start gap-4 lg:h-full lg:grid-cols-12 lg:grid-rows-1" data-view="compose">
                <div class="min-w-0 lg:col-span-8 lg:min-h-0">
                    <div class="itm-card flex flex-col gap-4 border bg-white p-4 dark:bg-white/[0.02] lg:h-full lg:overflow-y-auto">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block">From name <span class="text-red-500">*</span></label>
                                <input type="text" id="blastFromName" maxlength="100" placeholder="e.g. Tenant Relation Gandaria City" class="w-full">
                            </div>
                            <div>
                                <label class="mb-1.5 block">From email <span class="text-red-500">*</span></label>
                                <input type="email" id="blastFromEmail" maxlength="150" placeholder="e.g. tenant.relation@pakuwon.com" class="w-full">
                            </div>
                            <p id="blastReply" class="-mt-2 text-xs text-gray-400 md:col-span-2"></p>
                        </div>
                        <div>
                            <div class="mb-1.5 flex items-end justify-between gap-2">
                                <span class="text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">To <span class="text-red-500">*</span></span>
                                <button type="button" id="blastReset" class="hidden text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400">Reset to the selection</button>
                            </div>
                            <div class="blast-box" data-field="to">
                                <span class="blastChips contents"></span>
                                <input type="text" class="blast-entry" placeholder="Add an email address and press Enter" aria-label="Add a To address">
                            </div>
                            <div id="blastSummary" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"></div>
                        </div>
                        <div>
                            <span class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">CC</span>
                            <div class="blast-box" data-field="cc">
                                <span class="blastChips contents"></span>
                                <input type="text" class="blast-entry" placeholder="Add an email address and press Enter" aria-label="Add a CC address">
                            </div>
                            <p class="mt-1.5 text-xs text-gray-400">Each To address receives its own email. CC addresses receive one copy of the blast, and tenants do not see them.</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block">Subject <span class="text-red-500">*</span></label>
                            <input type="text" id="blastSubject" maxlength="200" placeholder="e.g. Mall operating hours during the holiday" class="w-full">
                        </div>
                        <div class="blast-message">
                            <span class="mb-1.5 block text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500">Message <span class="text-red-500">*</span></span>
                            <div id="blastEditor"></div>
                        </div>
                    </div>
                </div>

                {{-- who fills the To field --}}
                <div class="min-w-0 space-y-4 lg:col-span-4 lg:min-h-0 lg:overflow-y-auto">
                    <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                        <div class="mb-3 flex items-center gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fas fa-address-card"></i></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Correspondent type</p>
                                <p class="text-xs text-gray-400">Which contacts at each tenant get the email</p>
                            </div>
                        </div>
                        <div id="blastTypes" class="grid gap-2"></div>
                    </div>

                    <div class="itm-card border bg-white p-4 dark:bg-white/[0.02]">
                        <div class="mb-3 flex items-center gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"><i class="fas fa-store"></i></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Tenants</p>
                                <p class="text-xs text-gray-400">Which stores receive it</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ([
                                ['all', 'fa-globe', 'All tenants', 'blastAllHint', ''],
                                ['selected', 'fa-list-check', 'Pick tenants', 'blastPickHint', 'Choose from a list'],
                            ] as [$value, $icon, $title, $hintId, $hint])
                                <label class="group relative flex cursor-pointer flex-col gap-2.5 rounded-xl border border-gray-200 bg-white p-3 transition hover:border-blue-300 hover:shadow-sm has-checked:border-blue-500 has-checked:bg-blue-50 dark:border-white/10 dark:bg-transparent dark:hover:border-blue-500/50 dark:has-checked:border-blue-500/60 dark:has-checked:bg-blue-500/10">
                                    <input type="radio" name="blastScope" value="{{ $value }}" class="sr-only" @checked($value === 'all')>
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-sm text-gray-400 transition group-has-checked:bg-blue-600 group-has-checked:text-white dark:bg-white/5 dark:group-has-checked:bg-blue-600"><i class="fas {{ $icon }}"></i></span>
                                        <span class="h-5 w-5 shrink-0 rounded-full border-2 border-gray-300 bg-white transition-all group-has-checked:border-[6px] group-has-checked:border-blue-600 group-has-focus-visible:ring-2 group-has-focus-visible:ring-blue-300 dark:border-white/20 dark:group-has-checked:border-blue-600"></span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $title }}</span>
                                        <span id="{{ $hintId }}" class="block text-xs text-gray-400">{{ $hint }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div id="blastPicker" class="mt-3 hidden">
                            <div class="relative">
                                <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                                <input type="search" id="blastSearch" placeholder="Search store, location or unit" class="w-full pl-9!">
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                                <span id="blastPicked" class="rounded-full bg-blue-50 px-2.5 py-1 font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300"></span>
                                <span class="flex gap-3">
                                    <button type="button" id="blastPickShown" class="font-semibold text-blue-600 hover:underline dark:text-blue-400">Select all shown</button>
                                    <button type="button" id="blastPickNone" class="font-semibold text-gray-500 hover:underline">Clear</button>
                                </span>
                            </div>
                            <div id="blastTenants" class="mt-2 max-h-[45vh] divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- sending --}}
            <div class="blastView hidden" data-view="progress">
                <div class="itm-card mx-auto max-w-xl border bg-white p-6 text-center dark:bg-white/[0.02]">
                    <p id="blastState" class="text-base font-bold text-gray-800 dark:text-gray-100"></p>
                    <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                        <div id="blastBar" class="h-full rounded-full bg-blue-600 transition-all duration-300" style="width: 0%"></div>
                    </div>
                    <p id="blastCounts" class="mt-3 text-sm text-gray-500 dark:text-gray-400"></p>
                    <ul id="blastErrors" class="mt-3 max-h-40 space-y-1 overflow-y-auto text-left text-xs text-red-500"></ul>
                    <button type="button" id="blastContinue" class="itm-primary mt-4 hidden"></button>
                </div>
            </div>

            {{-- earlier blasts --}}
            <div id="blastSent" class="blastView mx-auto hidden max-w-5xl space-y-3" data-view="sent"></div>
        </div>

        <div class="itm-foot flex flex-wrap items-center justify-between gap-2 px-6 py-3.5">
            <div class="ml-auto flex gap-2">
                <button type="button" class="tsModalClose itm-btn" data-modal="blastModal">Cancel</button>
                <button type="button" id="blastTestBtn" class="itm-btn blastComposeOnly"><i class="fas fa-flask mr-2 text-xs"></i>Send test to me</button>
                <button type="button" id="blastSendBtn" class="itm-primary blastComposeOnly"><i class="fas fa-paper-plane"></i> Send</button>
            </div>
        </div>
    </div>
</div>
