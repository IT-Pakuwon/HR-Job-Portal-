@foreach ([['aspect', 'Aspect', 'fa-chart-pie'], ['uom', 'UOM', 'fa-ruler']] as [$referenceType, $referenceLabel, $referenceIcon])
<section x-show="tab === '{{ $referenceType }}'" x-cloak>
    <div x-ignore>
        <x-ts-list-header :title="$referenceLabel" :hint="$referenceType === 'aspect' ? 'Master aspek penilaian kinerja' : 'Master satuan pengukuran'" :icon="$referenceIcon" />
        <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-5 py-3 dark:border-white/10">
            <p class="text-sm text-slate-500">Kelola {{ $referenceLabel }} untuk Performance Appraisal.</p>
            @if ($canEdit)<button type="button" id="{{ $referenceType }}Add" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-500"><i class="fa-solid fa-plus text-xs"></i>Add {{ $referenceLabel }}</button>@endif
        </div>
        <div class="overflow-x-auto"><table class="w-full min-w-[500px] text-left text-sm">
            <thead><tr class="bg-gray-50/70 text-xs uppercase tracking-wide text-gray-500 dark:bg-white/5"><th class="px-4 py-3">Code</th><th class="px-4 py-3">Name</th>@if ($referenceType === 'uom')<th class="px-4 py-3">Description</th>@endif<th class="px-4 py-3">Status</th>@if ($canEdit)<th class="px-4 py-3">Action</th>@endif</tr></thead>
            <tbody id="{{ $referenceType }}Body"><tr><td colspan="5" class="px-4 py-6 text-slate-400">Loading...</td></tr></tbody>
        </table></div>
        @if ($canEdit)
        <div id="{{ $referenceType }}Modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $referenceType }}Title">
            <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-white/10"><h3 id="{{ $referenceType }}Title" class="text-base font-bold text-slate-900 dark:text-white">{{ $referenceLabel }}</h3><button type="button" data-ref-close aria-label="Close" class="h-8 w-8 rounded-lg text-slate-400 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button></div>
                <form id="{{ $referenceType }}Form" class="grid gap-4 px-6 py-5">
                    <input type="hidden" name="id">
                    <label class="block text-xs font-semibold uppercase text-slate-500">Code<input type="text" name="code" required maxlength="{{ $referenceType === 'aspect' ? 25 : 10 }}" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm normal-case text-slate-700 read-only:bg-slate-100 dark:border-white/10 dark:bg-gray-800 dark:text-white"></label>
                    <label class="block text-xs font-semibold uppercase text-slate-500">Name<input type="text" name="name" required maxlength="{{ $referenceType === 'aspect' ? 255 : 20 }}" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm normal-case text-slate-700 dark:border-white/10 dark:bg-gray-800 dark:text-white"></label>
                    @if ($referenceType === 'uom')<label class="block text-xs font-semibold uppercase text-slate-500">Description<input type="text" name="description" maxlength="50" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm normal-case text-slate-700 dark:border-white/10 dark:bg-gray-800 dark:text-white"></label>@endif
                    <label class="block text-xs font-semibold uppercase text-slate-500">Status<select name="status" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm normal-case text-slate-700 dark:border-white/10 dark:bg-gray-800 dark:text-white"><option value="A">Active</option><option value="X">Inactive</option></select></label>
                    <p data-ref-error role="alert" class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"></p>
                </form>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4 dark:border-white/10"><button type="button" data-ref-close class="rounded-lg border px-4 py-2 text-sm">Cancel</button><button type="submit" form="{{ $referenceType }}Form" data-ref-save class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white disabled:opacity-60">Save</button></div>
            </div>
        </div>
        @endif
        <script>
        (() => {
            const type = @json($referenceType), label = @json($referenceLabel), canEdit = @json((bool) $canEdit);
            const dataUrl = @json(route('performance-management.master-data.reference-data', $referenceType));
            const saveUrl = @json(route('performance-management.master-data.reference-save', $referenceType));
            const body = document.getElementById(type + 'Body'), modal = document.getElementById(type + 'Modal');
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            let rows = [];
            async function load() {
                try {
                    const response = await fetch(dataUrl, {headers:{Accept:'application/json'}});
                    if (!response.ok) throw new Error('Data tidak dapat dimuat.');
                    rows = (await response.json()).data;
                    body.innerHTML = rows.length ? rows.map((row, i) => `<tr class="border-b border-gray-100 dark:border-white/10"><td class="px-4 py-3 font-semibold">${esc(row.code)}</td><td class="px-4 py-3">${esc(row.name)}</td>${type === 'uom' ? `<td class="px-4 py-3">${esc(row.description || '-')}</td>` : ''}<td class="px-4 py-3">${row.status === 'A' ? 'Active' : 'Inactive'}</td>${canEdit ? `<td class="px-4 py-3"><button type="button" data-ref-edit="${i}" class="${window.tsEditCls || ''}" aria-label="Edit ${esc(label)}" title="Edit ${esc(label)}"><i class="fa-solid fa-pen"></i></button></td>` : ''}</tr>`).join('') : '<tr><td colspan="5" class="px-4 py-6 text-slate-400">Belum ada data.</td></tr>';
                } catch (error) { body.innerHTML = `<tr><td colspan="5" class="px-4 py-6 text-red-600">${esc(error.message)}</td></tr>`; }
            }
            if (canEdit) {
                const form = document.getElementById(type + 'Form'), err = modal.querySelector('[data-ref-error]'), save = modal.querySelector('[data-ref-save]');
                const show = on => { modal.classList.toggle('hidden', !on); modal.classList.toggle('flex', on); };
                function edit(row) { form.reset(); err.classList.add('hidden'); Object.keys(row).forEach(key => { if (form.elements[key]) form.elements[key].value = row[key] ?? ''; }); form.elements.code.readOnly = !!row.id; document.getElementById(type + 'Title').textContent = (row.id ? 'Edit ' : 'Add ') + label; show(true); }
                document.getElementById(type + 'Add').addEventListener('click', () => edit({status:'A'}));
                body.addEventListener('click', event => { const button = event.target.closest('[data-ref-edit]'); if (button) edit(rows[Number(button.dataset.refEdit)]); });
                modal.querySelectorAll('[data-ref-close]').forEach(button => button.addEventListener('click', () => show(false)));
                modal.addEventListener('click', event => { if (event.target === modal) show(false); });
                document.addEventListener('keydown', event => { if (event.key === 'Escape') show(false); });
                form.addEventListener('submit', async event => { event.preventDefault(); if (!form.reportValidity()) return; save.disabled = true; err.classList.add('hidden'); try { const response = await fetch(saveUrl, {method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || ''},body:JSON.stringify(Object.fromEntries(new FormData(form)))}); const result = await response.json().catch(() => ({})); if (!response.ok) throw new Error(Object.values(result.errors || {})[0]?.[0] || result.message || 'Gagal menyimpan.'); show(false); await load(); } catch (error) { err.textContent = error.message; err.classList.remove('hidden'); } finally { save.disabled = false; } });
            }
            load();
        })();
        </script>
    </div>
</section>
@endforeach
