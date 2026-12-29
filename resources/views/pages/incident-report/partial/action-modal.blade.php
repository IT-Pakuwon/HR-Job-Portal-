    {{-- ============ ACTION MODAL (Update Progress / Approve / Reject / Cancel) ============ --}}
    <div id="tirActionModal" data-form-modal="true" class="itm sf-field ticket-modal fixed inset-0 z-[60] hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 dark:bg-black/70"></div>

        <form id="tirActionForm" class="relative z-10 flex max-h-[95vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-white/[0.06] dark:bg-[#0f172a]">

            {{-- Header --}}
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-white/[0.06]">
                <div class="flex items-center gap-3">
                    <span id="act_icon" class="tir-act-icon"><i class="fa-solid fa-bars-progress"></i></span>
                    <div>
                        <h2 id="act_title" class="text-lg font-semibold tracking-tight text-slate-800 dark:text-white">Action</h2>
                        <p id="act_sub" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"></p>
                    </div>
                </div>
                <button type="button" data-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/[0.06] dark:hover:text-white">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            {{-- Body --}}
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5">

                {{-- Summary tiles --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="tir-tile"><div class="k">TIR Number</div><div class="v" id="act_s_no">-</div></div>
                    <div class="tir-tile"><div class="k">Status</div><div class="v" id="act_s_status">-</div></div>
                    <div class="tir-tile"><div class="k">Type Incident</div><div class="v" id="act_s_type">-</div></div>
                    <div class="tir-tile"><div class="k">Place</div><div class="v" id="act_s_place">-</div></div>
                </div>

                {{-- Warning banner (reject / cancel) --}}
                <div id="act_warn" class="tir-warn hidden"><i class="fa-solid fa-triangle-exclamation"></i><span id="act_warn_text"></span></div>

                {{-- Approval chain (approve / reject) --}}
                <div id="act_chain_wrap" class="hidden rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Approval Flow</h3>
                    <ol id="act_chain" class="mt-3 space-y-2"></ol>
                </div>

                {{-- Progress only: choose which part(s) to update --}}
                <div id="act_pick_row" class="hidden rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-white">What do you want to update?</h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All are optional. Pick any, or just attach files below.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="act_pick_rec" class="tir-pick"><i class="fa-solid fa-circle-check"></i> Rekomendasi dari sisi keamanan</button>
                        <button type="button" id="act_pick_steps" class="tir-pick"><i class="fa-solid fa-circle-check"></i> Langkah-langkah Penyelesaian</button>
                        <button type="button" id="act_pick_fu" class="tir-pick"><i class="fa-solid fa-circle-check"></i> Tindakan Lanjutan Pasca Kejadian</button>
                    </div>
                </div>

                {{-- Security recommendation (progress only) --}}
                <div id="act_rec_wrap" class="hidden rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <h3 class="mb-2 text-sm font-semibold text-slate-800 dark:text-white">Rekomendasi dari sisi keamanan</h3>
                    <textarea id="act_rec" rows="3" maxlength="2000" class="{{ $area }}" placeholder="Rekomendasi dari sisi keamanan..."></textarea>
                </div>

                {{-- Note / reason --}}
                <div id="act_note_wrap" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <div class="mb-3">
                        <h3 id="act_note_title" class="text-sm font-semibold text-slate-800 dark:text-white">Note</h3>
                        <p id="act_note_hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400"></p>
                    </div>
                    <textarea id="act_note" name="note" rows="4" maxlength="2000" class="{{ $area }}"></textarea>
                    <div class="mt-1 text-right text-[0.6875rem] text-slate-400"><span id="act_count">0</span> / 2000</div>
                </div>

                {{-- Follow-up after the incident (progress only, optional: revealed with Add) --}}
                <div id="act_fu_wrap" class="hidden rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <div id="act_fu_add_row" class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Tindakan Lanjutan Pasca Kejadian</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Optional. Click Add only if there is a follow-up action.</p>
                        </div>
                        <button type="button" id="act_fu_add" class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-gray-800 dark:text-slate-200"><i class="fa-solid fa-plus text-xs"></i> Add</button>
                    </div>
                    <div id="act_fu_box" class="hidden">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Tindakan Lanjutan Pasca Kejadian</h3>
                            <button type="button" id="act_fu_remove" class="text-xs font-medium text-red-600 hover:underline">Remove</button>
                        </div>
                        <textarea id="act_fu" rows="3" maxlength="2000" class="{{ $area }}" placeholder="Tindakan lanjutan setelah kejadian..."></textarea>
                    </div>
                </div>

                {{-- Attachment (progress only) --}}
                <div id="act_files_wrap" class="hidden rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-white/[0.06] dark:bg-white/[0.03]">
                    <div class="mb-3">
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Attachment</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Optional photo, video or document for this update.</p>
                    </div>
                    <label id="act_drop" class="tir-drop">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <b>Click to choose files</b> <span>or drag them here</span>
                        <small>Photo, video, PDF, Word, Excel - max 5 MB each</small>
                        <input type="file" id="act_files" multiple accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx" class="hidden">
                    </label>
                    <div id="act_picked" class="tir-pf-row mt-3"></div>
                    <div id="act_att_note_wrap" class="mt-3 hidden">
                        <label class="mb-1 block text-xs font-medium text-slate-500 dark:text-slate-400">Note for these files</label>
                        <input type="text" id="act_att_note" maxlength="1000" placeholder="Add a note for these files (optional)" class="tir-note-in">
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-200 bg-white px-5 py-3 dark:border-white/[0.06] dark:bg-[#0f172a]">
                <button type="button" data-close class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-gray-800 dark:text-slate-200">Back</button>
                <button type="submit" id="act_submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg px-5 text-sm font-semibold text-white transition-all duration-200 hover:scale-[1.01]">
                    <i id="act_submit_icon" class="fa-solid fa-check text-xs"></i>
                    <span id="act_submit_label">Confirm</span>
                </button>
            </div>
        </form>
    </div>

{{-- ============ ADD APPROVER MODAL (active approver extends the approval line) ============ --}}
<div id="tirApproverModal" data-form-modal="true" class="itm sf-field ticket-modal fixed inset-0 z-[60] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/60 dark:bg-black/70"></div>
    <div class="relative z-10 flex max-h-[95vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-white/[0.06] dark:bg-[#0f172a]">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-white/[0.06]">
            <div class="flex items-center gap-3">
                <span class="tir-act-icon"><i class="fa-solid fa-user-plus"></i></span>
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-800 dark:text-white">Add approver</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pick someone to review this report after your level.</p>
                </div>
            </div>
            <button type="button" data-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/[0.06] dark:hover:text-white"><i class="fa-solid fa-xmark text-base"></i></button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5">
            <div id="apr_flow" class="tir-apr-flow"></div>
            <div>
                <div class="tir-apr-search"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="apr_search" placeholder="Search name or username" autocomplete="off"></div>
                <div id="apr_list" class="tir-apr-list"></div>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-200 bg-white px-5 py-3 dark:border-white/[0.06] dark:bg-[#0f172a]">
            <button type="button" data-close class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-gray-800 dark:text-slate-200">Back</button>
            <button type="button" id="apr_confirm" disabled class="tir-apr-go"><i class="fa-solid fa-user-plus text-xs"></i> <span>Add approver</span></button>
        </div>
    </div>
</div>
