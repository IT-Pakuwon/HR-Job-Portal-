<x-app-layout>
    <style>
        .external-filters { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-bottom: 16px; }
        .external-filter { display: flex; align-items: center; gap: 10px; min-height: 60px; min-width: 0; padding: 9px 14px; border: 1px solid #dce4e8; border-radius: 8px; background: #fff; color: #334155; font-size: 13px; font-weight: 600; transition: border-color .15s, background-color .15s; }
        .external-filter:hover { border-color: #77c9bd; background: #f4fbfa; }
        .external-filter[aria-current="page"] { border-color: #0f9386; background: #e9f8f5; color: #086b62; }
        .external-filter:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
        .external-filter-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 38px; width: 38px; height: 38px; border-radius: 8px; background: #e5f5f2; color: #087f73; }
        .external-filter[aria-current="page"] .external-filter-icon { background: #0d897d; color: #fff; }
        .dark .external-filter { border-color: #475569; background: #1f2937; color: #e5e7eb; }
        .dark .external-filter[aria-current="page"] { border-color: #2dd4bf; background: #164e49; color: #fff; }
        .dark .external-filter-icon { background: #374151; color: #5eead4; }
        .external-modal { position: fixed; inset: 0; margin: auto; width: min(960px, calc(100% - 24px)); max-height: calc(100% - 24px); padding: 0; border: 0; border-radius: 8px; color: #1f2937; }
        .external-modal::backdrop { background: rgba(15, 23, 42, .58); }
        .external-modal-header, .external-modal-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; background: #fff; }
        .external-modal-header { border-bottom: 1px solid #e5e7eb; }
        .external-modal-footer { justify-content: flex-end; border-top: 1px solid #e5e7eb; }
        .external-modal-body { display: grid; gap: 16px; padding: 20px; background: #f8fafc; }
        .external-form-section { border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; }
        .external-form-title { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; font-weight: 700; }
        .external-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; padding: 16px; }
        .external-form-grid label, .external-participant label { display: grid; gap: 5px; min-width: 0; color: #475569; font-size: 12px; font-weight: 600; }
        .external-select-field { position: relative; display: grid; gap: 5px; min-width: 0; }
        .external-form-grid input, .external-form-grid select, .external-form-grid textarea, .external-participant input:not([type="checkbox"]), .external-participant select { width: 100%; min-width: 0; border: 1px solid #cbd5e1; border-radius: 5px; padding: 8px 10px; background: #fff; color: #1f2937; font-size: 14px; }
        .external-form-wide { grid-column: 1 / -1; }
        .external-participant { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1.5fr) minmax(0, 1fr) 82px auto; gap: 10px; align-items: end; padding: 12px 16px; border-bottom: 1px solid #e5e7eb; }
        .external-ikdin-field { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; color: #475569; font-size: 12px; font-weight: 600; }
        .external-ikdin-field input { width: 18px; height: 18px; margin: 9px 0; accent-color: #0d897d; }
        .external-user-status { min-height: 1em; color: #b91c1c; font-size: 11px; font-weight: 400; }
        .external-select-field > .select2-container { min-width: 0; max-width: 100%; }
        .external-modal .select2-container .select2-selection--single { height: 39px; border: 1px solid #cbd5e1; border-radius: 5px; }
        .external-modal .select2-container--default .select2-selection--single .select2-selection__rendered { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; line-height: 37px; color: #1f2937; }
        .external-modal .select2-container--default .select2-selection--single .select2-selection__arrow { height: 37px; }
        .external-button { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 36px; padding: 7px 12px; border: 1px solid #cbd5e1; border-radius: 5px; background: #fff; color: #334155; font-size: 13px; font-weight: 600; }
        .external-button-primary { border-color: #0d897d; background: #0d897d; color: #fff; }
        @media (max-width: 700px) { .external-participant { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 500px) { .external-form-grid { grid-template-columns: 1fr; } .external-form-wide { grid-column: auto; } }
        @media (max-width: 500px) { .external-filters { grid-template-columns: 1fr; } }
    </style>
    <div class="mx-auto w-full max-w-9xl p-2">
        <nav class="external-filters" aria-label="Filter Training External">
            @foreach (['training' => ['Training List', 'fa-list'], 'ikdin' => ['Ikatan Dinas', 'fa-file-contract'], 'feedback' => ['Feedback', 'fa-comment-dots']] as $key => [$label, $icon])
                <a href="{{ route('training-external.index', ['view' => $key]) }}" @if ($view === $key) aria-current="page" @endif
                    class="external-filter">
                    <span class="external-filter-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                <h1 class="text-lg font-semibold text-gray-900 dark:text-white">{{ ['training' => 'Training List', 'ikdin' => 'Ikatan Dinas', 'feedback' => 'Feedback'][$view] }}</h1>
                <div class="flex flex-wrap items-center gap-2">
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="view" value="{{ $view }}">
                    <label for="training-search" class="sr-only">Cari training</label>
                    <input id="training-search" name="search" value="{{ $search }}" placeholder="Cari..." class="w-60 max-w-full rounded-md border-gray-300 text-sm dark:bg-gray-700">
                    <button type="submit" title="Cari" aria-label="Cari" class="rounded-md border border-gray-300 px-3 py-2 text-gray-700 dark:text-gray-200"><i class="fas fa-search" aria-hidden="true"></i></button>
                </form>
                @if ($view === 'training')
                    <button type="button" id="externalRegistrationOpen" class="external-button external-button-primary"><i class="fas fa-plus" aria-hidden="true"></i> Registration</button>
                @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-700 dark:text-gray-200">
                    @if ($view === 'training')
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300"><tr>
                        <th class="px-5 py-3">Training ID</th><th class="px-5 py-3">Topik</th><th class="px-5 py-3">Company</th><th class="px-5 py-3">Pemohon</th><th class="px-5 py-3">Vendor</th><th class="px-5 py-3">Mulai</th><th class="px-5 py-3">Status</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($trainings as $training)
                            <tr>
                                <td class="px-5 py-3"><a class="font-semibold text-teal-700 hover:underline dark:text-teal-300" href="{{ route('training-external.show', $training->id) }}">{{ $training->training_ext_id }}</a></td>
                                <td class="px-5 py-3">{{ $training->training_ext_topic ?: '-' }}</td><td class="px-5 py-3">{{ $training->cpny_id ?: '-' }}</td><td class="px-5 py-3">{{ $training->user_peminta ?: '-' }}</td><td class="px-5 py-3">{{ $training->training_ext_vendorname ?: '-' }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ $training->training_ext_start ? \Carbon\Carbon::parse($training->training_ext_start)->format('d M Y') : '-' }}</td><td class="px-5 py-3">{{ $training->status ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Tidak ada data training external.</td></tr>
                        @endforelse
                    </tbody>
                    @elseif ($view === 'ikdin')
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300"><tr>
                        <th class="px-5 py-3">Ikatan Dinas ID</th><th class="px-5 py-3">Training ID</th><th class="px-5 py-3">Company</th><th class="px-5 py-3">Peserta</th><th class="px-5 py-3">Mulai</th><th class="px-5 py-3">Selesai</th><th class="px-5 py-3">Status</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($trainings as $item)
                            <tr><td class="px-5 py-3">{{ $item->ikdin_id ?: '-' }}</td><td class="px-5 py-3">{{ $item->training_ext_id ?: '-' }}</td><td class="px-5 py-3">{{ $item->cpny_id ?: '-' }}</td><td class="px-5 py-3">{{ $item->user_training_ext ?: '-' }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $item->ikdin_start_date ? \Carbon\Carbon::parse($item->ikdin_start_date)->format('d M Y') : '-' }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $item->ikdin_end_date ? \Carbon\Carbon::parse($item->ikdin_end_date)->format('d M Y') : '-' }}</td><td class="px-5 py-3">{{ $item->status ?: '-' }}</td></tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Tidak ada data ikatan dinas.</td></tr>
                        @endforelse
                    </tbody>
                    @else
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-300"><tr>
                        <th class="px-5 py-3">Training ID</th><th class="px-5 py-3">Company</th><th class="px-5 py-3">Peserta</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Pertanyaan</th><th class="px-5 py-3">Jawaban</th><th class="px-5 py-3">Status</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($trainings as $item)
                            <tr><td class="px-5 py-3">{{ $item->training_ext_id ?: '-' }}</td><td class="px-5 py-3">{{ $item->cpny_id ?: '-' }}</td><td class="px-5 py-3">{{ $item->user_training_ext ?: '-' }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $item->training_ext_fill_date ? \Carbon\Carbon::parse($item->training_ext_fill_date)->format('d M Y') : '-' }}</td><td class="px-5 py-3">{{ $item->question_text ?: '-' }}</td><td class="px-5 py-3">{{ $item->answer_text ?: ($item->answer_number ?? '-') }}</td><td class="px-5 py-3">{{ $item->status ?: '-' }}</td></tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">Tidak ada data feedback.</td></tr>
                        @endforelse
                    </tbody>
                    @endif
                </table>
            </div>
            <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-700">{{ $trainings->links() }}</div>
        </div>
        @if ($view === 'training')
        <dialog id="externalRegistrationDialog" class="external-modal" aria-labelledby="externalRegistrationTitle">
            <div class="external-modal-header">
                <div class="flex items-center gap-3"><span class="external-filter-icon" style="background:#0d897d;color:#fff;"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span><h2 id="externalRegistrationTitle" class="text-base font-semibold">Registration Training External</h2></div>
                <button type="button" id="externalRegistrationClose" class="external-button" title="Tutup" aria-label="Tutup"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form id="externalRegistrationForm" onsubmit="return false;">
                <input type="hidden" name="draft_id" value="">
                <div class="external-modal-body">
                    <section class="external-form-section"><h3 class="external-form-title">Informasi Pemohon</h3><div class="external-form-grid">
                        <label>Company<input name="cpny_id" value="{{ auth()->user()->origin_cpny_id ?? '' }}"></label>
                        <label>Department<input name="department_id" value="{{ auth()->user()->origin_department_id ?? '' }}"></label>
                        <label>Tanggal Permintaan<input type="date" name="training_ext_request_date" value="{{ now()->toDateString() }}"></label>
                        <label>Status Budget<select name="training_ext_budget"><option value="">Pilih status budget</option><option value="Budgeted">Budgeted</option><option value="Unbudgeted">Unbudgeted</option></select></label>
                    </div></section>
                    <section class="external-form-section"><h3 class="external-form-title">Informasi Training</h3><div class="external-form-grid">
                        <label class="external-form-wide">Topik Training<input name="training_ext_topic" placeholder="Topik training"></label>
                        <label>Vendor<input name="training_ext_vendorname" list="externalVendorOptions" autocomplete="off" placeholder="Ketik nama vendor"><datalist id="externalVendorOptions">@foreach ($vendors as $vendor)<option value="{{ $vendor->vendor_name }}">{{ $vendor->vendor_id }}</option>@endforeach</datalist></label>
                        <label>Speaker / Trainer<input name="training_ext_speaker" placeholder="Nama speaker"></label>
                        <label>Mulai<input type="datetime-local" name="training_ext_start"></label>
                        <label>Selesai<input type="datetime-local" name="training_ext_end"></label>
                        <label class="external-form-wide">Lokasi<input name="training_ext_place" placeholder="Lokasi training"></label>
                        <label>Tujuan<textarea name="training_ext_purpose" rows="3"></textarea></label>
                        <label>Deskripsi<textarea name="training_ext_descr" rows="3"></textarea></label>
                    </div></section>
                    <section class="external-form-section"><div class="external-form-title"><h3>Peserta Training <span id="externalParticipantCount" class="font-normal text-gray-500"></span></h3><button type="button" id="externalParticipantAdd" class="external-button"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Peserta</button></div>
                        <div id="externalParticipantList"></div>
                        <div class="flex flex-wrap items-center justify-between gap-3 p-4"><span class="text-sm font-semibold">Total biaya: <span id="externalTotalCost">Rp 0</span></span></div>
                    </section>
                </div>
                <div class="external-modal-footer"><button type="button" id="externalRegistrationCancel" class="external-button">Tutup</button><button type="button" id="externalSaveDraft" class="external-button"><i class="fas fa-save" aria-hidden="true"></i> Save Draft</button><button type="button" id="externalSubmitApproval" class="external-button external-button-primary"><i class="fas fa-paper-plane" aria-hidden="true"></i> Submit Approval</button></div>
            </form>
        </dialog>
        <template id="externalParticipantTemplate"><div class="external-participant">
            <div class="external-select-field"><label>Username Peserta</label><select name="user_training_ext[]" class="external-user"><option value=""></option></select></div>
            <div class="external-select-field"><label>Department</label><select name="participant_department[]" class="external-department"><option value="">Pilih department</option>@foreach ($departments as $department)<option value="{{ $department->department_id }}">{{ $department->department_name }}</option>@endforeach</select></div>
            <label>Biaya<input type="text" inputmode="numeric" name="cost_training_ext[]" class="external-cost" value="0" autocomplete="off"></label>
            <label class="external-ikdin-field">Ikatan Dinas<input type="checkbox" class="external-ikdin" disabled aria-label="Ikatan dinas otomatis"></label>
            <button type="button" class="external-button external-participant-remove" title="Hapus peserta" aria-label="Hapus peserta"><i class="fas fa-trash" aria-hidden="true"></i></button>
        </div></template>
        <script>
            (function () {
                const dialog = document.getElementById('externalRegistrationDialog');
                const form = document.getElementById('externalRegistrationForm');
                const list = document.getElementById('externalParticipantList');
                const template = document.getElementById('externalParticipantTemplate');
                const ikdinRules = @json($ikdinRules);
                const usersUrl = @json(route('training-external.users'));
                const storeUrl = @json(route('training-external.store'));
                const indexUrl = @json(route('training-external.index'));
                const draft = @json($draft);
                let saving = false;
                let participantSequence = 0;
                function updateTotal() {
                    let total = 0;
                    list.querySelectorAll('.external-participant').forEach(row => {
                        const cost = Number(row.querySelector('.external-cost').value.replace(/\D/g, '')) || 0;
                        total += cost;
                        const rule = ikdinRules.find(item => cost >= Number(item.ikdin_cost_start) && (item.ikdin_cost_end === null || cost <= Number(item.ikdin_cost_end)));
                        row.querySelector('.external-ikdin').checked = Boolean(rule);
                    });
                    document.getElementById('externalTotalCost').textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 }).format(total);
                    document.getElementById('externalParticipantCount').textContent = '(' + list.children.length + ')';
                }
                function addParticipant(participant = null) {
                    const fragment = template.content.cloneNode(true);
                    const row = fragment.querySelector('.external-participant');
                    list.appendChild(fragment);
                    const participantId = ++participantSequence;
                    row.querySelectorAll('.external-select-field').forEach((field, index) => {
                        const select = field.querySelector('select');
                        select.id = 'external-participant-' + participantId + '-' + index;
                        field.querySelector('label').htmlFor = select.id;
                    });
                    $(row.querySelector('.external-user')).select2({
                        width: '100%', dropdownParent: $(row.querySelector('.external-user')).parent(), placeholder: 'Cari username atau nama', allowClear: true,
                        minimumInputLength: 2,
                        ajax: { url: usersUrl, dataType: 'json', delay: 250,
                            data: params => ({ q: params.term || '' }),
                            processResults: result => ({ results: (result.data || []).map(user => ({ id: user.username, text: user.name ? user.name + ' (' + user.username + ')' : user.username, department: user.origin_department_id })) }) }
                    }).on('select2:select', function (event) {
                        $(row.querySelector('.external-department')).val(event.params.data.department || '').trigger('change');
                    }).on('select2:clear', function () { $(row.querySelector('.external-department')).val('').trigger('change'); });
                    $(row.querySelector('.external-department')).select2({ width: '100%', dropdownParent: $(row.querySelector('.external-department')).parent(), placeholder: 'Pilih department' });
                    if (participant) {
                        const user = row.querySelector('.external-user');
                        user.add(new Option(participant.user_training_ext, participant.user_training_ext, true, true));
                        $(user).trigger('change');
                        $(row.querySelector('.external-department')).val(participant.department_id).trigger('change');
                        row.querySelector('.external-cost').value = new Intl.NumberFormat('id-ID').format(Number(participant.cost_training_ext) || 0);
                    }
                    updateTotal();
                }
                function openRegistration(existing = null) {
                    form.reset(); list.replaceChildren();
                    if (existing) {
                        form.elements.draft_id.value = existing.id;
                        ['cpny_id', 'department_id', 'training_ext_budget', 'training_ext_topic', 'training_ext_vendorname', 'training_ext_speaker', 'training_ext_place', 'training_ext_purpose', 'training_ext_descr'].forEach(name => { form.elements[name].value = existing[name] || ''; });
                        form.elements.training_ext_request_date.value = String(existing.training_ext_request_date || '').slice(0, 10);
                        ['training_ext_start', 'training_ext_end'].forEach(name => { form.elements[name].value = String(existing[name] || '').replace(' ', 'T').slice(0, 16); });
                        (existing.participants || []).forEach(addParticipant);
                    }
                    if (!list.children.length) addParticipant();
                    dialog.showModal();
                }
                document.getElementById('externalRegistrationOpen').addEventListener('click', () => openRegistration());
                if (draft) openRegistration(draft);
                document.getElementById('externalRegistrationClose').addEventListener('click', () => dialog.close());
                document.getElementById('externalRegistrationCancel').addEventListener('click', () => dialog.close());
                document.getElementById('externalParticipantAdd').addEventListener('click', addParticipant);
                async function saveRegistration(action) {
                    if (saving) return;
                    const fields = new FormData(form);
                    const payload = Object.fromEntries(fields.entries());
                    if (!payload.draft_id) delete payload.draft_id;
                    payload.action = action;
                    payload.participants = Array.from(list.querySelectorAll('.external-participant')).map(row => ({
                        username: row.querySelector('.external-user').value,
                        department_id: row.querySelector('.external-department').value,
                        cost: Number(row.querySelector('.external-cost').value.replace(/\D/g, '')) || 0
                    }));
                    if (!payload.participants.length || payload.participants.some(item => !item.username || !item.department_id)) {
                        await Swal.fire({ target: dialog, icon: 'warning', text: 'Pilih username dan department untuk setiap peserta.' });
                        return;
                    }
                    if (action === 'submit') {
                        const confirmation = await Swal.fire({ target: dialog, icon: 'question', title: 'Submit approval?', text: 'Pengajuan akan dikirim ke approver.', showCancelButton: true, confirmButtonText: 'Ya, submit', cancelButtonText: 'Batal' });
                        if (!confirmation.isConfirmed) return;
                    }
                    saving = true;
                    document.getElementById('externalSaveDraft').disabled = true;
                    document.getElementById('externalSubmitApproval').disabled = true;
                    try {
                        const response = await fetch(storeUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(payload) });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || 'Registrasi gagal disimpan.');
                        await Swal.fire({ target: dialog, icon: 'success', title: result.training_ext_id, text: result.message });
                        dialog.close();
                        window.location.href = indexUrl;
                    } catch (error) {
                        await Swal.fire({ target: dialog, icon: 'error', title: 'Registrasi gagal', text: error.message });
                    } finally {
                        saving = false;
                        document.getElementById('externalSaveDraft').disabled = false;
                        document.getElementById('externalSubmitApproval').disabled = false;
                    }
                }
                document.getElementById('externalSaveDraft').addEventListener('click', () => saveRegistration('draft'));
                document.getElementById('externalSubmitApproval').addEventListener('click', () => saveRegistration('submit'));
                list.addEventListener('input', function (event) {
                    const input = event.target;
                    if (input.classList.contains('external-cost')) {
                        const digits = input.value.replace(/\D/g, '');
                        input.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
                        updateTotal();
                    }
                });
                list.addEventListener('click', function (event) { const button = event.target.closest('.external-participant-remove'); if (button) { button.closest('.external-participant').remove(); updateTotal(); } });
            })();
        </script>
        @endif
    </div>
</x-app-layout>
