    {{-- ============ CREATE / EDIT MODAL ============ --}}
    @php
        $secHd = 'tir-card-hd';
    @endphp
    <div id="tirFormModal" data-form-modal="true" class="itm sf-field ticket-modal fixed inset-0 z-[50] hidden items-center justify-center p-4">

        <div class="absolute inset-0 bg-slate-900/60 dark:bg-black/70"></div>

        <div class="itm-dialog modal-scroll relative z-10 flex max-h-[95vh] w-full max-w-6xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-white/10 dark:bg-[#0f172a]">

            {{-- Header --}}
            <div class="itm-head flex shrink-0 items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
                <div>
                    <h2 id="tirFormTitle" class="modal-title text-xl font-bold text-slate-900 dark:text-white">Create Incident Report</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Fill in what you know. You can still edit the report until the first action is taken.</p>
                </div>
                <button type="button" data-close class="itm-close inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white dark:bg-gray-800 dark:border-slate-700">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="tirForm" class="flex min-h-0 flex-1 flex-col" enctype="multipart/form-data">
                <input type="hidden" id="tir_eid">

                {{-- Content --}}
                <div class="itm-body min-h-0 flex-1 space-y-4 overflow-y-auto bg-slate-50 p-4 dark:bg-[#0b1220]">

                    {{-- Incident Information --}}
                    <div class="tir-card">
                        <div class="{{ $secHd }}"><span class="ico"><i class="fa-solid fa-triangle-exclamation"></i></span><h3>Incident Information</h3></div>
                        <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
                            <div>
                                <label class="{{ $fl }}">Incident Date</label>
                                <input type="date" name="incident_date" class="{{ $inp }}" required>
                            </div>
                            <div>
                                <label class="{{ $fl }} tir-lbl-row">Incident Time <button type="button" data-now="incident_time" class="tir-now">Now</button></label>
                                <input type="time" name="incident_time" class="{{ $inp }}">
                            </div>
                            <div>
                                <label class="{{ $fl }} tir-lbl-row">Report Time <button type="button" data-now="report_time" class="tir-now">Now</button></label>
                                <input type="time" name="report_time" class="{{ $inp }}">
                            </div>
                            <div>
                                <label class="{{ $fl }}">Site</label>
                                <select name="site_id" id="fm_site" class="{{ $inp }}" required></select>
                            </div>
                            <div>
                                <label class="{{ $fl }}">Type Incident</label>
                                <select name="department_opr_id" id="fm_type" class="{{ $inp }}" required></select>
                            </div>
                            <div>
                                <label class="{{ $fl }}">Jenis Kejadian</label>
                                <select name="category_id" id="fm_cat" class="{{ $inp }}" required></select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="{{ $fl }}">Incident Place</label>
                                <div class="relative">
                                    <i class="fa-solid fa-location-dot pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input type="text" name="incident_place" maxlength="255" placeholder="e.g. Lobby Lt. 1, Parkir basement B2" class="{{ $inp }} tir-pl" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">

                        {{-- Left: narrative --}}
                        <div class="tir-card lg:col-span-3">
                            <div class="{{ $secHd }}"><span class="ico"><i class="fa-solid fa-align-left"></i></span><h3>Uraian Kejadian</h3></div>
                            <div class="space-y-4 p-5">
                                <div>
                                    <label class="{{ $fl }}">Kronologis Kejadian</label>
                                    <textarea name="chronology" rows="6" placeholder="Urutan kejadian dari awal sampai akhir" class="{{ $area }} tir-grow" required></textarea>
                                </div>
                                <div>
                                    <label class="{{ $fl }}">Analisa Sementara</label>
                                    <textarea name="preliminary_analysis" rows="3" class="{{ $area }} tir-grow"></textarea>
                                </div>
                                <div>
                                    <label class="{{ $fl }}">Rekomendasi dari sisi keamanan</label>
                                    <textarea name="disposition" rows="3" class="{{ $area }} tir-grow"></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Right: parties + attachment --}}
                        <div class="flex flex-col gap-4 lg:col-span-2">

                            <div class="tir-card">
                                <div class="{{ $secHd }}"><span class="ico"><i class="fa-solid fa-user-group"></i></span><h3>Pihak Terkait</h3></div>
                                <div class="space-y-4 p-5">
                                    <div>
                                        <label class="{{ $fl }}">Pelaku yang Dicurigai</label>
                                        <textarea name="suspect" rows="2" placeholder="Nama / ciri-ciri / jumlah orang" class="{{ $area }} tir-grow"></textarea>
                                    </div>
                                    <div>
                                        <label class="{{ $fl }}">Saksi</label>
                                        <textarea name="witness" rows="2" placeholder="Nama saksi dan kontak" class="{{ $area }} tir-grow"></textarea>
                                    </div>
                                    <div>
                                        <label class="{{ $fl }}">Korban <span class="tir-sub">pilih salah satu atau keduanya</span></label>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div class="tir-victim" id="vc_human">
                                                <label class="tir-victim-head">
                                                    <input type="checkbox" id="fm_vh" class="sr-only">
                                                    <span class="chip"><i class="fa-solid fa-user"></i><b>Manusia</b><i class="fa-solid fa-circle-check tick"></i></span>
                                                </label>
                                                <textarea name="victim_human_descr" id="fm_vh_d" rows="2" placeholder="Nama, kondisi" class="{{ $area }} tir-victim-body tir-grow"></textarea>
                                            </div>
                                            <div class="tir-victim" id="vc_object">
                                                <label class="tir-victim-head">
                                                    <input type="checkbox" id="fm_vo" class="sr-only">
                                                    <span class="chip"><i class="fa-solid fa-box"></i><b>Benda</b><i class="fa-solid fa-circle-check tick"></i></span>
                                                </label>
                                                <textarea name="victim_object_descr" id="fm_vo_d" rows="2" placeholder="Jenis barang, kerugian" class="{{ $area }} tir-victim-body tir-grow"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tir-card flex flex-1 flex-col">
                                <div class="{{ $secHd }}"><span class="ico"><i class="fa-solid fa-paperclip"></i></span><h3>Attachment</h3></div>
                                <div class="flex flex-1 flex-col p-5">
                                    <label id="fm_drop" class="tir-drop tir-drop-fill">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                        <b>Click to choose files</b> <span>or drag them here</span>
                                        <small>Photo, video, PDF, Word, Excel - max 50 MB each</small>
                                        <input type="file" id="fm_files" multiple accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx" class="hidden">
                                    </label>
                                    <div id="fm_existing" class="mt-3 space-y-3"></div>
                                    <div id="fm_picked" class="tir-pf-row mt-3"></div>
                                    <div id="fm_att_note_wrap" class="mt-3 hidden">
                                        <label class="{{ $fl }}">Note for these files</label>
                                        <input type="text" id="fm_att_note" maxlength="1000" placeholder="Add a note for these files (optional)" class="tir-note-in">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="itm-foot flex shrink-0 items-center justify-between gap-3 border-t border-slate-200 bg-white px-6 py-3 dark:border-white/10 dark:bg-[#0f172a]">
                    <span id="fm_note" class="text-xs text-slate-400"></span>
                    <div class="flex items-center gap-3">
                        <button type="button" data-close class="itm-btn inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-medium dark:bg-gray-800 dark:border-slate-700">
                            Cancel
                        </button>
                        <button type="submit" id="fm_submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-slate-900 px-6 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60 dark:bg-blue-600 dark:hover:bg-blue-500">
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                            <span id="fm_submit_label">Save</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
