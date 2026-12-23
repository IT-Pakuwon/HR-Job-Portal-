    {{-- ============ DETAIL MODAL (same layout as the ticket detail: header + Actions menu, info left, approval/activity right) ============ --}}
    <div id="tirDetailModal" data-form-modal="true" class="itm sf-field fixed inset-0 z-[50] hidden items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 dark:bg-black/70"></div>
        <div class="itm-dialog relative z-10 flex max-h-[95vh] w-full max-w-[95vw] flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl xl:max-w-7xl dark:border-white/10 dark:bg-[#0f172a]">
            {{-- Header --}}
            <div class="itm-head sticky top-0 z-20 flex flex-col gap-4 border-b border-slate-200 bg-white px-6 py-4 xl:flex-row xl:items-start xl:justify-between dark:border-white/10 dark:bg-[#0f172a]">
                <div class="min-w-0">
                    <h2 id="dt_title" class="text-xl font-bold text-slate-900 dark:text-white">Incident Report</h2>
                    <p id="dt_sub" class="mt-2 text-sm text-slate-500 dark:text-slate-400"></p>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <div id="dt_actions" class="relative hidden">
                        <button type="button" id="tirActBtn" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200">
                            <i class="ti ti-bolt text-[1.0625rem]"></i><span>Actions</span><i class="ti ti-chevron-down text-[0.9375rem]"></i>
                        </button>
                        <div id="tirActMenu" class="absolute right-0 top-[calc(100%+10px)] z-50 hidden w-[240px] overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xl dark:border-white/10 dark:bg-[#0f172a]"></div>
                    </div>
                    <button type="button" data-close class="itm-close inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-gray-500 shadow-sm dark:border-slate-700 dark:bg-gray-800"><i class="ti ti-x text-[1.125rem]"></i></button>
                </div>
            </div>
            {{-- Body --}}
            <div class="grid min-h-0 flex-1 grid-cols-1 overflow-hidden xl:grid-cols-12">
                <div id="dt_left" class="min-h-0 overflow-y-auto border-b border-slate-200 bg-white p-6 xl:col-span-7 xl:border-b-0 xl:border-r dark:border-white/10 dark:bg-[#0f172a]"></div>
                <div class="flex min-h-0 flex-col bg-slate-50 xl:col-span-5 dark:bg-[#0b1220]">
                    <div class="tir-tabbar">
                        <div id="dt_tabs" class="tir-tabs">
                            <button type="button" class="tir-tab active" data-tab="tracking"><i class="fa-solid fa-clock-rotate-left"></i> Tracking</button>
                            <button type="button" class="tir-tab" data-tab="attachments"><i class="fa-solid fa-paperclip"></i> Attachments <span id="dt_tab_att" class="tir-count">0</span></button>
                            <button type="button" class="tir-tab" data-tab="approval"><i class="fa-solid fa-stamp"></i> Approval</button>
                        </div>
                    </div>
                    <div id="dt_right" class="min-h-0 flex-1 overflow-y-auto p-6"></div>
                </div>
            </div>
        </div>
    </div>
