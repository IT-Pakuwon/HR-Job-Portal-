<x-app-layout>
    <div class="mx-auto w-full max-w-9xl p-4 sm:p-6">
        @if (session('success'))<div role="status" class="mb-4 rounded-md border border-green-300 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>@endif
        @if (session('error') || $errors->any())<div role="alert" class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-800">{{ session('error') ?: $errors->first() }}</div>@endif
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-white">Training External: {{ $training->training_ext_id }}</h1>
            <div class="flex flex-wrap gap-2">
                @if ($training->status === 'D' && $training->created_by === auth()->user()->username)
                    <a href="{{ route('training-external.index', ['edit' => $training->id]) }}" class="rounded-md border border-teal-600 px-4 py-2 text-sm font-semibold text-teal-700 dark:text-teal-300">Edit Draft</a>
                    <form method="POST" action="{{ route('training-external.submit', $training->id) }}" onsubmit="return confirm('Kirim draft untuk approval?')">@csrf<button type="submit" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Submit Approval</button></form>
                @endif
                <a href="{{ route('training-external.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 dark:text-gray-200"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kembali</a>
            </div>
        </div>
        <section class="border-y border-gray-200 bg-white px-5 py-5 dark:border-gray-700 dark:bg-gray-800">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['Topik' => $training->training_ext_topic, 'Company' => $training->cpny_id, 'Department' => $training->department_id, 'Pemohon' => $training->user_peminta, 'Vendor' => $training->training_ext_vendorname, 'Speaker' => $training->training_ext_speaker, 'Tempat' => $training->training_ext_place, 'Status' => $training->status, 'Mulai' => $training->training_ext_start, 'Selesai' => $training->training_ext_end, 'Total Cost' => is_numeric($training->training_ext_total_cost) ? number_format((float) $training->training_ext_total_cost, 2, ',', '.') : null] as $label => $value)
                    <div class="min-w-0"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-medium text-gray-900 dark:text-gray-100">{{ $value ?: '-' }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-700"><h2 class="text-sm font-semibold dark:text-white">Purpose</h2><p class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ $training->training_ext_purpose ?: '-' }}</p></div>
        </section>
        <section class="mt-5 border-y border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <h2 class="border-b border-gray-200 px-5 py-4 text-sm font-semibold text-gray-900 dark:border-gray-700 dark:text-white">Approval</h2>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm text-gray-700 dark:text-gray-200">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900"><tr><th class="px-5 py-3">Level</th><th class="px-5 py-3">Approver</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Tanggal</th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">@forelse ($approvals as $approval)<tr><td class="px-5 py-3">{{ $approval->aprv_leveling }}</td><td class="px-5 py-3">{{ $approval->aprv_name ?: $approval->aprv_username }}</td><td class="px-5 py-3">{{ $approval->status }}</td><td class="px-5 py-3">{{ $approval->aprv_dateafter ?: '-' }}</td></tr>@empty<tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">Belum ada approval.</td></tr>@endforelse</tbody>
            </table></div>
            @if ($canApprove && $training->status === 'P')
                <div class="flex flex-wrap items-end gap-3 border-t border-gray-200 p-4 dark:border-gray-700">
                    <form method="POST" action="{{ route('training-external.approval', $training->id) }}" onsubmit="return confirm('Approve training ini?')">@csrf<input type="hidden" name="action" value="approve"><button type="submit" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white">Approve</button></form>
                    <form method="POST" action="{{ route('training-external.approval', $training->id) }}" class="flex flex-wrap items-end gap-2" onsubmit="return confirm('Reject training ini?')">@csrf<input type="hidden" name="action" value="reject"><label class="text-sm text-gray-700 dark:text-gray-200">Alasan reject<input name="reason" required maxlength="2000" class="ml-2 rounded-md border-gray-300 text-sm dark:bg-gray-700"></label><button type="submit" class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Reject</button></form>
                </div>
            @endif
        </section>
        <section class="mt-5 border-y border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <h2 class="border-b border-gray-200 px-5 py-4 text-sm font-semibold text-gray-900 dark:border-gray-700 dark:text-white">Peserta</h2>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm text-gray-700 dark:text-gray-200">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900"><tr><th class="px-5 py-3">User</th><th class="px-5 py-3">Company</th><th class="px-5 py-3">Department</th><th class="px-5 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">@forelse ($participants as $participant)<tr><td class="px-5 py-3">{{ $participant->user_training_ext }}</td><td class="px-5 py-3">{{ $participant->cpny_id }}</td><td class="px-5 py-3">{{ $participant->department_id }}</td><td class="px-5 py-3">{{ $participant->status ?: '-' }}</td></tr>@empty<tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">Tidak ada peserta.</td></tr>@endforelse</tbody>
            </table></div>
        </section>
    </div>
</x-app-layout>
