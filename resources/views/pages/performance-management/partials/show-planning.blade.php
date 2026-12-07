<div x-show="detailOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="show-planning-title">
    <div class="absolute inset-0 bg-slate-950/60" @click="closePlanningDetail($data)"></div>
    <div class="relative flex max-h-[94vh] w-full max-w-[1500px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-blue-600">Performance Appraisal</p><h2 id="show-planning-title" class="mt-1 text-xl font-bold">Detail Planning <span x-text="planningDetail?.planning?.template_id || ''"></span></h2></div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <template x-if="planningDetail?.can_approve"><div class="flex flex-wrap gap-2">
                    <button type="button" @click="actPlanning($data, 'approve')" class="rounded-lg bg-green-100 px-4 py-2 text-sm font-semibold text-green-700 hover:bg-green-200">👍 Approve</button>
                    <button type="button" @click="actPlanning($data, 'revise')" class="rounded-lg bg-slate-500 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-600">↻ Revise</button>
                    <button type="button" @click="actPlanning($data, 'reject')" class="rounded-lg bg-red-100 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-200">👎 Reject</button>
                </div></template>
                <button type="button" @click="closePlanningDetail($data)" aria-label="Tutup" class="rounded-lg px-3 py-2 text-2xl text-slate-500 hover:bg-slate-100">&times;</button>
            </div>
        </div>
        <div class="space-y-6 overflow-y-auto p-5 sm:p-6">
            <p x-show="detailLoading" class="py-8 text-center text-sm text-slate-500">Memuat detail planning...</p>
            <p x-show="detailError" x-text="detailError" role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700"></p>
            <template x-if="planningDetail && !detailLoading">
                <div class="space-y-6">
                    <div class="grid items-start gap-4 lg:grid-cols-5">
                    <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm sm:grid-cols-2 xl:grid-cols-4 lg:col-span-3">
                        <div><span class="text-slate-500">Employee</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.employees || '—'"></p></div>
                        <div><span class="text-slate-500">Periode</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.period || '—'"></p></div>
                        <div><span class="text-slate-500">Tanggal</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.date || '—'"></p></div>
                        <div><span class="text-slate-500">Status</span><p class="mt-1"><span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" :style="planningStatusColor(planningDetail.planning.status)" x-text="planningDetail.planning.status"></span></p></div>
                        <div><span class="text-slate-500">Branch</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.branch || '—'"></p></div>
                        <div><span class="text-slate-500">Organization</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.organization || '—'"></p></div>
                        <div><span class="text-slate-500">Job Position</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.position || '—'"></p></div>
                        <div><span class="text-slate-500">Job Level</span><p class="mt-1 font-semibold" x-text="planningDetail.planning.level || '—'"></p></div>
                    </div>
                    <div class="min-w-0 lg:col-span-2"><section><h3 class="mb-3 font-bold">Approval Timeline</h3><div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[600px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Level</th><th class="p-3">Approver</th><th class="p-3">Status</th><th class="p-3">Tanggal</th></tr></thead><tbody><template x-for="(approval, index) in planningDetail.approvals" :key="index"><tr class="border-t border-slate-100"><td class="p-3" x-text="approval.aprv_leveling"></td><td class="p-3" x-text="approval.aprv_name || approval.aprv_username"></td><td class="p-3"><span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold" :style="planningStatusColor(approval.status)" x-text="({P:'Waiting Approval', A:'Approved', R:'Rejected', D:'Revise', X:'Cancelled'})[approval.status] || approval.status"></span></td><td class="p-3" x-text="approval.aprv_dateafter || approval.aprv_datebefore || '—'"></td></tr></template><tr x-show="!planningDetail.approvals.length"><td colspan="4" class="p-4 text-slate-500">Belum ada transaksi approval.</td></tr></tbody></table></div></section></div>
                    </div>
                    <section><h3 class="mb-3 font-bold">I. Key Performance Indicator (KPI)</h3><div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[900px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">No <x-planning-info text="Nomor urut indikator." /></th><th class="p-3">Aspek <x-planning-info text="Financial / Customer / Learning & Growth / Internal Business Process." /></th><th class="p-3">Deskripsi <x-planning-info text="Tujuan/sasaran kinerja yang perlu dicapai." /></th><th class="p-3">Indikator <x-planning-info text="Tolak ukur untuk menilai pencapaian." /></th><th class="p-3">Target <x-planning-info text="Hasil yang diharapkan (contoh: Rp, %)." /></th><th class="p-3">UOM <x-planning-info text="Satuan pengukuran target." /></th><th class="p-3">Bobot % <x-planning-info text="Persentase bobot KPI." /></th><th class="p-3">Polarisasi <x-planning-info text="Arah penilaian pencapaian, misalnya semakin tinggi semakin baik." /></th></tr></thead><tbody><template x-for="(item, index) in planningDetail.details" :key="index"><tr class="border-t border-slate-100"><td class="p-3" x-text="item.no"></td><td class="p-3" x-text="item.aspect"></td><td class="whitespace-pre-line p-3" x-text="item.description"></td><td class="whitespace-pre-line p-3" x-text="item.indicator"></td><td class="p-3" x-text="item.target"></td><td class="p-3" x-text="item.uom"></td><td class="p-3" x-text="item.weight"></td><td class="p-3" x-text="item.polarity"></td></tr></template><tr x-show="!planningDetail.details.length"><td colspan="8" class="p-4 text-slate-500">Belum ada detail KPI.</td></tr></tbody></table></div></section>
                    <section><h3 class="mb-3 font-bold">II. Individual Development Plan (IDP)</h3><div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Area Pengembangan <x-planning-info text="Kompetensi atau keterampilan yang perlu ditingkatkan." /></th><th class="p-3">Rencana Pengembangan <x-planning-info text="Aktivitas pengembangan seperti pelatihan, mentoring, on-the-job training dan timeline pelaksanaannya." /></th><th class="p-3">Hasil yang Diharapkan <x-planning-info text="Target peningkatan atau hasil konkret setelah pengembangan." /></th></tr></thead><tbody><template x-for="(item, index) in planningDetail.development" :key="index"><tr class="border-t border-slate-100"><td class="whitespace-pre-line p-3" x-text="item.area"></td><td class="whitespace-pre-line p-3" x-text="item.plan"></td><td class="whitespace-pre-line p-3" x-text="item.result"></td></tr></template><tr x-show="!planningDetail.development.length"><td colspan="3" class="p-4 text-slate-500">Belum ada rencana pengembangan.</td></tr></tbody></table></div></section>

                </div>
            </template>
        </div>
        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-6 py-4">
            <button type="button" @click="closePlanningDetail($data)" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Tutup</button>
        </div>
    </div>
</div>
<script>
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
            if (request === state.detailRequest) state.planningDetail = result;
        } catch (error) { if (request === state.detailRequest) state.detailError = error.message; }
        finally { if (request === state.detailRequest) state.detailLoading = false; }
    }
    function closePlanningDetail(state) {
        state.detailRequest++; state.detailOpen = false; state.detailLoading = false; state.planningDetail = null;
        history.replaceState(null, '', @js(route('performance-management.appraisals.index')));
    }
</script>
