<div x-show="detailOpen" x-cloak class="appraisal-modal-overlay fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="show-planning-title">
    <div class="absolute inset-0 bg-slate-950/60"></div>
    <div class="appraisal-modal relative flex max-h-[94vh] w-full max-w-[1500px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-blue-600">Performance Appraisal</p><h2 id="show-planning-title" class="mt-1 text-lg font-bold"><span x-text="planningDetail?.can_edit ? 'Edit Draft Planning' : 'Detail Planning'"></span> <span x-text="planningDetail?.planning?.template_id || ''"></span></h2></div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="button" x-show="planningDetail" @click="printAppraisalPdf('planning', location.href)" class="appraisal-print-pdf rounded-lg px-4 py-2 text-sm font-semibold"><i class="fa-solid fa-file-pdf mr-1" aria-hidden="true"></i> Print PDF</button><template x-if="planningDetail?.can_approve"><div class="flex flex-wrap gap-2">
                    <button type="button" @click="actPlanning($data, 'approve')" class="rounded-lg bg-green-100 px-4 py-2 text-sm font-semibold text-green-700 hover:bg-green-200">👍 Approve</button>
                    <button type="button" @click="actPlanning($data, 'revise')" class="rounded-lg bg-slate-500 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-600">↻ Revise</button>
                    <button type="button" @click="actPlanning($data, 'reject')" class="rounded-lg bg-red-100 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-200">👎 Reject</button>
                </div></template>
                <button type="button" @click="apConfirmClose(() => closePlanningDetail($data), planningDetail?.can_edit)" aria-label="Tutup" class="rounded-lg px-3 py-2 text-2xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
        </div>
        <div class="space-y-6 overflow-y-auto p-5 sm:p-6">
            <p x-show="detailLoading" class="py-8 text-center text-sm text-slate-500">Memuat detail planning...</p>
            <p x-show="detailError" x-text="detailError" role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700"></p>
            <template x-if="planningDetail && !detailLoading">
                <div class="space-y-6">
                    <div class="grid items-start gap-4 lg:grid-cols-5">
                    <div class="appraisal-document-info grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm sm:grid-cols-2 xl:grid-cols-4 lg:col-span-3">
                        <div><span class="text-slate-500">Employee</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.employees || '—'"></p></div>
                        <div><span class="text-slate-500">Periode</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.period || '—'"></p></div>
                        <div><span class="text-slate-500">Tanggal</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.date || '—'"></p></div>
                        <div><span class="text-slate-500">Status</span><p class="mt-1"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" :style="planningStatusColor(planningDetail.planning.status)" x-text="planningDetail.planning.status"></span></p></div>
                        <div><span class="text-slate-500">Branch</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.branch || '—'"></p></div>
                        <div><span class="text-slate-500">Organization</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.organization || '—'"></p></div>
                        <div><span class="text-slate-500">Job Position</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.position || '—'"></p></div>
                        <div><span class="text-slate-500">Job Level</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.level || '—'"></p></div>
                    </div>
                    @include('pages.performance-management.partials.planning-tabs')
                    </div>
                    <template x-if="planningDetail.can_edit"><div class="space-y-6">
                        <section><h3 class="mb-3 font-bold">I. Performance Target</h3><p class="appraisal-swipe-hint" aria-hidden="true">Geser tabel ke samping untuk melihat semua kolom &rarr;</p><div class="overflow-x-auto rounded-xl border border-slate-200" tabindex="0" role="region" aria-label="Tabel KPI"><table class="w-full min-w-[1050px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Aspek <x-planning-info text="Perspektif KPI." /></th><th class="p-3">Deskripsi KPI <x-planning-info text="Tujuan atau sasaran kinerja." /></th><th class="p-3">Indikator <x-planning-info text="Tolak ukur untuk menilai pencapaian." /></th><th class="p-3">Target / UOM <x-planning-info text="Hasil yang diharapkan dan satuannya." /></th><th class="p-3">Bobot (%) <x-planning-info text="Persentase bobot KPI; total harus 100%." /></th><th class="p-3">Action</th></tr></thead><tbody><template x-for="(row, index) in editRows" :key="index"><tr class="border-t"><td class="p-3"><select x-s2 x-model="row.aspect" class="w-full min-w-60 rounded-lg border-slate-300 text-sm"><option value="">Pilih Aspek</option>@foreach ($aspects as $aspect)<option value="{{ $aspect->aspect_id }}">{{ $aspect->aspect_name }}</option>@endforeach</select></td><td class="p-3"><textarea x-model="row.description" rows="2" class="w-full min-w-80 rounded-lg border-slate-300 text-sm"></textarea></td><td class="p-3"><textarea x-model="row.indicator" rows="2" class="w-full min-w-80 rounded-lg border-slate-300 text-sm"></textarea></td><td class="p-3"><div class="flex gap-2"><input type="number" min="0" step="0.01" x-model="row.target" class="w-24 rounded-lg border-slate-300 text-sm"><select x-s2 x-model="row.uom" class="w-28 rounded-lg border-slate-300 text-sm"><option value="">UOM</option>@foreach ($uoms as $uom)<option value="{{ $uom->uom_id }}">{{ $uom->uom_name }}</option>@endforeach</select></div></td><td class="p-3"><input type="number" min="0" max="100" step="0.01" x-model.number="row.weight" class="w-24 rounded-lg border-slate-300 text-sm"></td><td class="p-3"><button type="button" @click="editRows.splice(index,1)" :disabled="editRows.length === 1" class="text-red-600 disabled:opacity-40" aria-label="Hapus baris KPI">&#128465;</button></td></tr></template></tbody><tfoot><tr class="border-t font-semibold"><td colspan="4" class="p-3 text-right">Total bobot</td><td class="p-3" x-text="editRows.reduce((sum,row) => sum + (Number(row.weight) || 0),0).toFixed(2) + '%'"></td><td></td></tr></tfoot></table></div><button type="button" @click="editRows.push({id:null,aspect:'',description:'',indicator:'',target:'',uom:'',weight:0})" class="mt-3 w-full rounded-lg border border-dashed border-blue-300 px-4 py-2 text-sm text-blue-600">+ Add New Row</button></section>
                        <section><h3 class="mb-3 font-bold">II. Individual Development Plan (IDP)</h3><div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Area Pengembangan</th><th class="p-3">Rencana Pengembangan</th><th class="p-3">Hasil yang Diharapkan</th><th class="p-3">Action</th></tr></thead><tbody><template x-for="(row,index) in editDevelopment" :key="index"><tr class="border-t"><td class="p-3"><textarea x-model="row.area" rows="2" class="w-full rounded-lg border-slate-300 text-sm"></textarea></td><td class="p-3"><textarea x-model="row.plan" rows="2" class="w-full rounded-lg border-slate-300 text-sm"></textarea></td><td class="p-3"><textarea x-model="row.result" rows="2" class="w-full rounded-lg border-slate-300 text-sm"></textarea></td><td class="p-3"><button type="button" @click="editDevelopment.splice(index,1)" class="text-red-600" aria-label="Hapus baris IDP">&#128465;</button></td></tr></template></tbody></table></div><button type="button" @click="editDevelopment.push({id:null,area:'',plan:'',result:''})" class="mt-3 w-full rounded-lg border border-dashed border-blue-300 px-4 py-2 text-sm text-blue-600">+ Add New Row</button></section>
                    </div></template>
                    <section x-show="!planningDetail.can_edit"><h3 class="mb-3 font-bold">I. Key Performance Indicator (KPI)</h3><p class="appraisal-swipe-hint" aria-hidden="true">Geser tabel ke samping untuk melihat semua kolom &rarr;</p><div tabindex="0" role="region" aria-label="Tabel penilaian, geser untuk melihat kolom lainnya" class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[900px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">No <x-planning-info text="Nomor urut indikator." /></th><th class="p-3">Aspek <x-planning-info text="Financial / Customer / Learning & Growth / Internal Business Process." /></th><th class="p-3">Deskripsi <x-planning-info text="Tujuan/sasaran kinerja yang perlu dicapai." /></th><th class="p-3">Indikator <x-planning-info text="Tolak ukur untuk menilai pencapaian." /></th><th class="p-3">Target <x-planning-info text="Hasil yang diharapkan (contoh: Rp, %)." /></th><th class="p-3">UOM <x-planning-info text="Satuan pengukuran target." /></th><th class="p-3">Bobot % <x-planning-info text="Persentase bobot KPI." /></th><th class="p-3">Polarisasi <x-planning-info text="Arah penilaian pencapaian, misalnya semakin tinggi semakin baik." /></th></tr></thead><tbody><template x-for="(item, index) in planningDetail.details" :key="index"><tr class="border-t border-slate-100"><td class="p-3" x-text="item.no"></td><td class="p-3" x-text="item.aspect"></td><td class="whitespace-pre-line p-3" x-text="item.description"></td><td class="whitespace-pre-line p-3" x-text="item.indicator"></td><td class="p-3" x-text="item.target"></td><td class="p-3" x-text="item.uom"></td><td class="p-3" x-text="item.weight"></td><td class="p-3" x-text="item.polarity"></td></tr></template><tr x-show="!planningDetail.details.length"><td colspan="8" class="p-4 text-slate-500">Belum ada detail KPI.</td></tr></tbody></table></div></section>
                    <section x-show="!planningDetail.can_edit"><h3 class="mb-3 font-bold">II. Individual Development Plan (IDP)</h3><p class="appraisal-swipe-hint" aria-hidden="true">Geser tabel ke samping untuk melihat semua kolom &rarr;</p><div tabindex="0" role="region" aria-label="Tabel penilaian, geser untuk melihat kolom lainnya" class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Area Pengembangan <x-planning-info text="Kompetensi atau keterampilan yang perlu ditingkatkan." /></th><th class="p-3">Rencana Pengembangan <x-planning-info text="Aktivitas pengembangan seperti pelatihan, mentoring, on-the-job training dan timeline pelaksanaannya." /></th><th class="p-3">Hasil yang Diharapkan <x-planning-info text="Target peningkatan atau hasil konkret setelah pengembangan." /></th></tr></thead><tbody><template x-for="(item, index) in planningDetail.development" :key="index"><tr class="border-t border-slate-100"><td class="whitespace-pre-line p-3" x-text="item.area"></td><td class="whitespace-pre-line p-3" x-text="item.plan"></td><td class="whitespace-pre-line p-3" x-text="item.result"></td></tr></template><tr x-show="!planningDetail.development.length"><td colspan="3" class="p-4 text-slate-500">Belum ada rencana pengembangan.</td></tr></tbody></table></div></section>

                </div>
            </template>
        </div>
        <div class="appraisal-modal-footer flex flex-wrap justify-end gap-2 border-t border-slate-200 px-6 py-4">
            <button type="button" @click="apConfirmClose(() => closePlanningDetail($data), planningDetail?.can_edit)" class="mr-auto rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 dark:border-gray-600 dark:text-slate-200">Cancel</button><template x-if="planningDetail?.can_edit"><div class="flex flex-wrap gap-2"><button type="button" :disabled="detailSaving" @click="savePlanningEdit($data, false)" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Save as Draft</button><button type="button" :disabled="detailSaving" @click="savePlanningEdit($data, true)" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Submit Approval</button></div></template>
        </div>
    </div>
</div>
<script>
    function printAppraisalPdf(stage, source) {
        const original = new URL(source, location.origin);
        const hash = original.pathname.split('/').filter(Boolean).pop();
        const target = new URL(@js(route('performance-management.appraisals.pdf', ['stage' => 'STAGE', 'hash' => 'HASH'])).replace('STAGE', encodeURIComponent(stage)).replace('HASH', encodeURIComponent(hash)), location.origin);
        if (original.searchParams.get('tracking') === '1') target.searchParams.set('tracking', '1');
        window.open(target.href, '_blank', 'noopener');
    }

    function planningStatusColor(status) {
        const colors = {
            'Completed': 'background:#dcfce7;color:#166534', 'Approved': 'background:#dcfce7;color:#166534', 'A': 'background:#dcfce7;color:#166534',
            'On Progress': 'background:#fef3c7;color:#92400e', 'Waiting Approval': 'background:#fef3c7;color:#92400e', 'P': 'background:#fef3c7;color:#92400e',
            'Rejected': 'background:#fee2e2;color:#991b1b', 'R': 'background:#fee2e2;color:#991b1b',
            'Revise': 'background:#ffedd5;color:#9a3412', 'D': 'background:#ffedd5;color:#9a3412',
            'Cancel': 'background:#e2e8f0;color:#334155', 'Cancelled': 'background:#e2e8f0;color:#334155', 'X': 'background:#e2e8f0;color:#334155'
        };
        return colors[status] || 'background:#e0e7ff;color:#3730a3';
    }
    async function actPlanning(state, action) {
        if (state.detailLoading) return;
        const confirmation = await Swal.fire({ title: action.charAt(0).toUpperCase() + action.slice(1) + ' Planning?', input: action === 'approve' ? undefined : 'textarea', inputLabel: action === 'approve' ? undefined : 'Alasan', inputValidator: action === 'approve' ? undefined : value => !value || value.trim().length < 3 ? 'Masukkan alasan minimal 3 karakter.' : undefined, showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal' });
        if (!confirmation.isConfirmed) return;
        state.detailLoading = true;
        try {
            const response = await fetch(window.location.pathname + '/approval/' + action, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: JSON.stringify(action === 'approve' ? {} : { note: confirmation.value }) });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Tindakan approval gagal.');
            await Swal.fire({ icon: 'success', title: 'Berhasil', text: result.message });
            window.location.reload();
        } catch (error) { await Swal.fire({ icon: 'error', title: 'Gagal', text: error.message }); }
        finally { state.detailLoading = false; }
    }
    async function openPlanningDetail(state, url, updateUrl = true) {
        const request = ++state.detailRequest;
        state.detailOpen = true; state.detailLoading = true; state.detailError = ''; state.planningDetail = null;
        if (updateUrl) history.pushState({planningDetail: true}, '', url);
        try {
            const response = await fetch(url, {headers: {'Accept': 'application/json'}});
            if (!response.ok) throw new Error(response.status === 403 || response.status === 404 ? 'Planning tidak ditemukan atau Anda tidak memiliki akses.' : 'Detail planning belum dapat dimuat.');
            const result = await response.json();
            if (request === state.detailRequest) { state.planningDetail = result; state.editRows = result.details.map(row => ({id:row.id, aspect:row.aspect_id, description:row.description, indicator:row.indicator, target:row.target, uom:row.uom_id, weight:row.weight})); state.editDevelopment = result.development.map(row => ({id:row.id, area:row.area, plan:row.plan, result:row.result})); if (!state.editRows.length) state.editRows = [{id:null,aspect:'',description:'',indicator:'',target:'',uom:'',weight:0}]; }
        } catch (error) { if (request === state.detailRequest) state.detailError = error.message; }
        finally { if (request === state.detailRequest) state.detailLoading = false; }
    }
    async function savePlanningEdit(state, submit) {
        if (state.detailSaving || !state.planningDetail?.can_edit) return;
        if (submit) {
            const ids = state.planningDetail.planning.employee_ids || [];
            const lines = ids.flatMap(id => (state.approvalLines[id] || []).map((person, index) => `${index + 1}. ${person.name} (${person.id})`));
            const confirm = await Swal.fire({icon:'info', title:'Jalur Approval', text:lines.length ? lines.join(' > ') : 'Jalur approval belum tersedia.', showCancelButton:true, confirmButtonText:'Submit Approval', cancelButtonText:'Batal'});
            if (!confirm.isConfirmed) return;
        }
        state.detailSaving = true;
        try {
            const response = await fetch(window.location.pathname + '/draft', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())}, body:JSON.stringify({rows:state.editRows, development:state.editDevelopment, submit_approval:submit})});
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : (result.message || 'Planning tidak dapat disimpan.'));
            await Swal.fire({icon:result.email_warning ? 'warning' : 'success', title:'Berhasil', text:result.message + (result.email_warning ? ' Email belum berhasil dikirim.' : '')});
            window.location.reload();
        } catch (error) { await Swal.fire({icon:'error',title:'Tidak dapat menyimpan',text:error.message}); }
        finally { state.detailSaving = false; }
    }
    function closePlanningDetail(state) {
        const fromTracking = state.planningDetail?.tracking_readonly || new URLSearchParams(location.search).get('tracking') === '1';
        state.detailRequest++; state.detailOpen = false; state.detailLoading = false; state.planningDetail = null;
        if (fromTracking) { location.assign(@js(route('performance-management.tracking.index')) + '?restore=1'); return; }
        history.replaceState(null, '', @js(route('performance-management.appraisals.index')));
    }
</script>

@include('pages.performance-management.partials.planning-tabs-script')
