<div x-show="createOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="create-planning-title">
    <div class="absolute inset-0 bg-slate-950/60" @click="createOpen = false"></div>
    <div class="relative flex max-h-[94vh] w-full max-w-[1600px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Performance Appraisal</p><h2 id="create-planning-title" class="mt-1 text-xl font-bold text-slate-900 dark:text-white">Planning / Target Pakuwon Group</h2></div>
            <button type="button" @click="createOpen = false" aria-label="Tutup" class="rounded-lg px-3 py-2 text-2xl text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10">&times;</button>
        </div>
        <div class="space-y-7 overflow-y-auto p-5 sm:p-6">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <div x-data="{ open: false, search: '', toggle(id) { this.selectedEmployees = this.selectedEmployees.includes(id) ? this.selectedEmployees.filter(value => value !== id) : [...this.selectedEmployees, id] } }" @click.outside="open = false" class="relative order-last">
                    <span id="planning-employee-label" class="text-sm font-semibold text-slate-700 dark:text-slate-200">Employee Name</span>
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.employeeSearch.focus())" :aria-expanded="open" aria-labelledby="planning-employee-label" class="mt-2 flex min-h-11 w-full items-center justify-between gap-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-sm shadow-sm hover:border-blue-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-600 dark:bg-gray-800">
                        <span class="flex flex-wrap gap-1.5"><template x-for="item in employeeOptions.filter(item => selectedEmployees.includes(item.id))" :key="item.id"><span class="rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 dark:bg-blue-500/20 dark:text-blue-300" x-text="item.name"></span></template><span x-show="!selectedEmployees.length" class="text-slate-400">Pilih karyawan</span></span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 011.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                    </button>
                    <div x-show="open" x-cloak class="absolute z-20 mt-1 w-full rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-gray-600 dark:bg-gray-800">
                        <input x-ref="employeeSearch" x-model="search" type="search" placeholder="Cari nama atau NPK..." aria-label="Cari karyawan" class="w-full rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-900">
                        <div class="mt-1 max-h-48 overflow-y-auto"><template x-for="item in employeeOptions.filter(item => year && !(unavailableByYear[year] || {})[item.id] && (item.name + ' ' + item.id).toLowerCase().includes(search.toLowerCase()))" :key="item.id"><label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-blue-50 dark:text-slate-200 dark:hover:bg-white/5"><input type="checkbox" :checked="selectedEmployees.includes(item.id)" @change="toggle(item.id)" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"><span><span class="block font-medium" x-text="item.name"></span><span class="block text-xs text-slate-400" x-text="item.id"></span></span></label></template><p x-show="!employeeOptions.filter(item => year && !(unavailableByYear[year] || {})[item.id] && (item.name + ' ' + item.id).toLowerCase().includes(search.toLowerCase())).length" class="px-3 py-4 text-center text-sm text-slate-400">Tidak ada karyawan yang tersedia untuk tahun ini.</p></div>
                    </div>
                    <span class="mt-1 block text-xs text-slate-500">Pilih satu atau beberapa karyawan.</span>
                </div>
                <label class="order-first block text-sm font-semibold text-slate-700 dark:text-slate-200">Year<span class="relative mt-2 block"><select x-model="year" @change="selectedEmployees = selectedEmployees.filter(id => !(unavailableByYear[year] || {})[id])" class="block h-11 w-full appearance-none rounded-lg border border-slate-300 bg-white px-3 pr-10 text-sm font-normal text-slate-700 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-600 dark:bg-gray-800 dark:text-slate-200"><option value="">Pilih periode</option>@foreach ($periods as $period)<option value="{{ $period->periode }}">{{ $period->periode }}</option>@endforeach</select><svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 011.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg></span></label>
            </div>
            <section><h3 class="mb-3 text-base font-bold text-slate-900 dark:text-white">I. Performance Target</h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10"><table class="w-full min-w-[1050px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/5"><tr><th class="p-3">Aspek <x-planning-info text="Financial, Customer, Learning & Growth, atau Internal Business Process." /></th><th class="p-3">Deskripsi KPI <x-planning-info text="Tujuan atau sasaran kinerja yang perlu dicapai." /></th><th class="p-3">Indikator Keberhasilan (Formula) <x-planning-info text="Tolak ukur untuk menilai pencapaian." /></th><th class="p-3">Target / UOM <x-planning-info text="Hasil yang diharapkan dan satuannya, misalnya rupiah atau persen." /></th><th class="p-3">Bobot (%) <x-planning-info text="Persentase bobot KPI." /></th><th class="p-3">Action <x-planning-info text="Hapus baris yang tidak diperlukan." /></th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    <template x-for="(row, index) in rows" :key="row.id"><tr><td class="p-3 align-top"><div x-data="{ label: '' }"><select x-model="row.aspect" @change="label = $event.target.selectedIndex ? $event.target.selectedOptions[0].text : ''" class="w-full min-w-60 rounded-lg border-slate-300 text-sm dark:bg-gray-800"><option value="">Pilih Aspek</option>@foreach ($aspects as $aspect)<option value="{{ $aspect->aspect_id }}">{{ $aspect->aspect_name }}</option>@endforeach</select><p x-show="label" x-text="label" class="mt-1 max-w-60 whitespace-normal break-words text-xs leading-5 text-slate-500 dark:text-slate-400"></p></div></td><td class="p-3"><textarea rows="2" class="w-full min-w-80 rounded-lg border-slate-300 text-sm dark:bg-gray-800" x-model="row.description" placeholder="Sasaran kinerja & tanggung jawab"></textarea></td><td class="p-3"><textarea rows="2" class="w-full min-w-80 rounded-lg border-slate-300 text-sm dark:bg-gray-800" x-model="row.indicator" placeholder="Indikator pengukuran"></textarea></td><td class="p-3"><div class="flex gap-2"><input type="number" min="0" step="0.01" x-model="row.target" class="w-24 rounded-lg border-slate-300 text-sm dark:bg-gray-800" placeholder="0"><select x-model="row.uom" class="w-28 rounded-lg border-slate-300 text-sm dark:bg-gray-800"><option value="">UOM</option>@foreach ($uoms as $uom)<option value="{{ $uom->uom_id }}">{{ $uom->uom_name }}</option>@endforeach</select></div></td><td class="p-3"><input type="number" min="0" max="100" step="0.01" x-model.number="row.weight" class="w-24 rounded-lg border-slate-300 text-sm dark:bg-gray-800"></td><td class="p-3"><button type="button" @click="rows.splice(index, 1)" :disabled="rows.length === 1" aria-label="Hapus baris KPI" title="Hapus baris" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700 disabled:cursor-not-allowed disabled:opacity-40 dark:hover:bg-red-500/10"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg></button></td></tr></template>
                </tbody><tfoot><tr class="border-t border-slate-200 font-semibold dark:border-white/10"><td colspan="4" class="p-3 text-right">Total bobot</td><td class="p-3" x-text="rows.reduce((sum, row) => sum + (Number(row.weight) || 0), 0).toFixed(2) + '%'"></td><td></td></tr></tfoot></table></div>
                <button type="button" @click="rows.push({id: nextId++, weight: 0})" class="mt-3 w-full rounded-lg border border-dashed border-blue-300 px-4 py-2.5 text-sm font-semibold text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10">+ Add New Row</button>
            </section>
            <section><h3 class="text-base font-bold text-slate-900 dark:text-white">II. Kompetensi</h3><p class="mt-1 text-sm text-slate-500">Kompetensi ditampilkan sesuai job level masing-masing karyawan.</p>
                <p x-show="!selectedEmployees.length" class="mt-3 rounded-xl border border-slate-200 p-5 text-sm text-slate-500 dark:border-white/10">Pilih karyawan untuk melihat kompetensi.</p>
                <template x-for="level in [...new Set(employeeOptions.filter(item => selectedEmployees.includes(item.id)).map(item => item.level || ''))]" :key="level">
                    <div class="mt-4 rounded-xl border border-slate-200 dark:border-white/10"><div class="border-b border-slate-100 px-4 py-3 dark:border-white/10"><div class="font-semibold text-slate-800 dark:text-white" x-text="level || 'Job level belum tersedia'"></div><div class="mt-1 text-sm text-slate-500" x-text="employeeOptions.filter(item => selectedEmployees.includes(item.id) && (item.level || '') === level).map(item => item.name).join(', ')"></div></div>
                        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/5"><tr><th class="p-3">Jenis <x-planning-info text="Jenis kompetensi: inti atau kepemimpinan." /></th><th class="p-3">Nama Kompetensi <x-planning-info text="Kompetensi inti atau kepemimpinan yang berlaku sesuai job level." /></th><th class="p-3">Level <x-planning-info text="Tingkat kemahiran sesuai job level karyawan, berdasarkan kamus kompetensi." /></th><th class="p-3">Keterangan Level <x-planning-info text="Keterangan tingkat kemahiran, seperti Novice, Advance, Learner, Competent, Proficient, atau Expert." /></th><th class="p-3">Target Perilaku <x-planning-info text="Perilaku yang ditargetkan sesuai level kemahiran dalam kamus kompetensi." /></th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-white/10"><template x-for="(item, index) in competencies.filter(row => row.job_level === level)" :key="item.group + '-' + item.competency_id + '-' + index"><tr class="text-slate-700 dark:text-slate-200"><td class="p-3" x-text="item.type == 6 ? 'Kepemimpinan' : 'Inti'"></td><td class="p-3 font-medium" x-text="item.competency_name"></td><td class="p-3" x-text="item.competency_id === 'INY' ? 'N/A' : item.competency_level"></td><td class="p-3" x-text="item.competency_id === 'INY' ? 'N/A' : item.competency_level_name"></td><td class="p-3 whitespace-pre-line" x-text="item.legend_description"></td></tr></template><tr x-show="!competencies.some(row => row.job_level === level)"><td colspan="5" class="p-4 text-slate-500">Belum ada pemetaan kompetensi untuk job level ini.</td></tr></tbody></table></div>
                    </div>
                </template>
            </section>
            <section><h3 class="mb-3 text-base font-bold text-slate-900 dark:text-white">III. Individual Development Plan (IDP)</h3><div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/10"><table class="w-full min-w-[800px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/5"><tr><th class="p-3">Area Pengembangan <x-planning-info text="Kompetensi atau keterampilan yang perlu ditingkatkan." /></th><th class="p-3">Rencana Pengembangan <x-planning-info text="Aktivitas pengembangan seperti pelatihan, mentoring, atau on-the-job training beserta timeline." /></th><th class="p-3">Hasil yang Diharapkan <x-planning-info text="Target peningkatan atau hasil konkret setelah pengembangan." /></th><th class="p-3">Action <x-planning-info text="Hapus baris yang tidak diperlukan." /></th></tr></thead><tbody><template x-for="(item, index) in development" :key="item.id"><tr><td class="p-3"><textarea rows="2" class="w-full rounded-lg border-slate-300 text-sm dark:bg-gray-800" x-model="item.area" placeholder="Kompetensi atau keterampilan"></textarea></td><td class="p-3"><textarea rows="2" class="w-full rounded-lg border-slate-300 text-sm dark:bg-gray-800" x-model="item.plan" placeholder="Aktivitas dan timeline"></textarea></td><td class="p-3"><textarea rows="2" class="w-full rounded-lg border-slate-300 text-sm dark:bg-gray-800" x-model="item.result" placeholder="Target hasil pengembangan"></textarea></td><td class="p-3"><button type="button" @click="development.splice(index, 1)" aria-label="Hapus baris pengembangan" title="Hapus baris" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-500/10"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/></svg></button></td></tr></template></tbody></table></div><button type="button" @click="development.push({id: nextId++})" class="mt-3 w-full rounded-lg border border-dashed border-blue-300 px-4 py-2.5 text-sm font-semibold text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10">+ Add New Row</button></section>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 px-6 py-4 dark:border-white/10"><button type="button" @click="createOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 dark:border-gray-600 dark:text-slate-200">Tutup</button><button type="button" :disabled="saving" @click="savePlanningDraft($data)" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">Save as Draft</button><button type="button" @click="previewPlanningApproval($data)" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Submit Approval</button></div>
    </div>
</div>
<script>
    async function copyPlanningTemplate(state, url) {
        try {
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Template tidak dapat disalin.');
            state.year = result.year;
            state.selectedEmployees = result.employees;
            state.rows = result.rows.length ? result.rows : [{id: 1, weight: 0}];
            state.development = result.development;
            state.nextId = Math.max(0, ...state.rows.map(row => row.id), ...state.development.map(row => row.id)) + 1;
            state.createOpen = true;
        } catch (error) { await Swal.fire({icon: 'error', title: 'Tidak dapat menyalin', text: error.message}); }
    }
    async function deletePlanningTemplate(url, number) {
        const confirm = await Swal.fire({icon: 'warning', title: 'Hapus planning?', text: `Planning ${number} akan dihapus.`, showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626'});
        if (!confirm.isConfirmed) return;
        try {
            const response = await fetch(url, {method: 'DELETE', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token())}});
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Planning tidak dapat dihapus.');
            await Swal.fire({icon: 'success', title: 'Berhasil', text: result.message});
            window.location.reload();
        } catch (error) { await Swal.fire({icon: 'error', title: 'Tidak dapat menghapus', text: error.message}); }
    }
    async function savePlanningDraft(state, submitApproval = false) {
        if (state.saving) return;
        state.saving = true;
        try {
            const response = await fetch(@js(route('performance-management.appraisals.planning.draft')), {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                body: JSON.stringify({ employees: state.selectedEmployees, year: state.year, rows: state.rows, development: state.development, submit_approval: submitApproval })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat().join('\n') : (result.message || 'Gagal menyimpan planning.'));
            await Swal.fire({ icon: result.email_warning ? 'warning' : 'success', title: 'Berhasil', text: result.message + (result.email_warning ? ' Email belum berhasil dikirim atau alamat email approver belum tersedia.' : '') });
            window.location.reload();
        } catch (error) {
            await Swal.fire({ icon: 'error', title: 'Tidak dapat menyimpan', text: error.message });
        } finally { state.saving = false; }
    }
    async function previewPlanningApproval(state) {
        if (!state.selectedEmployees.length) return Swal.fire({ icon: 'warning', title: 'Pilih karyawan terlebih dahulu' });
        const container = document.createElement('div');
        container.style.textAlign = 'left';
        state.employeeOptions.filter(employee => state.selectedEmployees.includes(employee.id)).forEach(employee => {
            const heading = document.createElement('strong');
            heading.textContent = employee.name;
            const line = document.createElement('p');
            const approvers = state.approvalLines[employee.id] || [];
            line.textContent = approvers.length ? approvers.map((person, index) => `${index + 1}. ${person.name} (${person.id})`).join(' → ') : 'Jalur approval belum tersedia.';
            container.append(heading, line);
        });
        const result = await Swal.fire({ title: 'Jalur Approval', html: container, icon: 'info', showCancelButton: true, confirmButtonText: 'Submit Approval', cancelButtonText: 'Batal' });
        if (result.isConfirmed) await savePlanningDraft(state, true);
    }
</script>
