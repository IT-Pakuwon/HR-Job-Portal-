<x-app-layout>
    <div class="max-w-9xl mx-auto space-y-4 p-2">

        {{-- FILTER PANEL --}}
        <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800/40">
            <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-2 lg:grid-cols-5">

                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Period Year</label>
                    <select id="pk_year" class="form-input w-full">
                        <option value="">All Years</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Date From</label>
                    <input type="date" id="pk_from" class="form-input w-full">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Date To</label>
                    <input type="date" id="pk_to" class="form-input w-full">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Status</label>
                    <select id="pk_status" class="form-input w-full">
                        <option value="">All Status</option>
                        @foreach ($statuses as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end justify-end gap-2">
                    <button id="pkApply" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-800">Apply</button>
                    <button id="pkReset" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700">Reset</button>
                    <button id="pkExcel" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20">Excel</button>
                    <button id="pkPdf" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400">PDF</button>
                </div>

            </div>
        </div>

        {{-- TABLE --}}
        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="border-b px-6 py-4">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Report Detail Parking</h2>
            </div>
            <div class="overflow-x-auto p-5">
                <table id="parkingTable" class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                        <tr>
                            <th>Doc ID</th>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Site</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Nopol</th>
                            <th>Jenis Kendaraan</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Parking Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <script>
        $(function() {
            const params = () => ({
                year: $('#pk_year').val(),
                date_from: $('#pk_from').val(),
                date_to: $('#pk_to').val(),
                status: $('#pk_status').val(),
            });

            const table = $('#parkingTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                searching: false,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                dom: "<'flex items-center justify-between mb-3'<'text-sm'l>>" +
                    "rt" +
                    "<'flex items-center justify-between mt-3'<'text-sm'i><'text-sm'p>>",
                ajax: { url: '{{ route('report.parking.json') }}', data: d => Object.assign(d, params()) },
                columns: [
                    { data: 'docid' },
                    { data: 'parking_regist_date' },
                    { data: 'nama', defaultContent: '-' },
                    { data: 'site', orderable: false },
                    { data: 'department', orderable: false },
                    { data: 'worker_type_label', orderable: false },
                    { data: 'nopol', defaultContent: '-' },
                    { data: 'jenis_kendaraan', defaultContent: '-' },
                    { data: 'startdate' },
                    { data: 'enddate' },
                    { data: 'parking_type_label', orderable: false },
                    { data: 'status_label', orderable: false },
                ],
                order: [[1, 'desc']],
            });

            const go = base => window.location.href = base + '?' + new URLSearchParams(params()).toString();

            $('#pkApply').on('click', () => table.ajax.reload());
            $('#pkReset').on('click', () => {
                $('#pk_year, #pk_from, #pk_to, #pk_status').val('');
                table.ajax.reload();
            });
            $('#pkExcel').on('click', () => go('{{ route('report.parking.excel') }}'));
            $('#pkPdf').on('click', () => go('{{ route('report.parking.pdf') }}'));
        });
    </script>
</x-app-layout>
