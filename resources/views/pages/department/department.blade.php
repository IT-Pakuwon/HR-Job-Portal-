<x-app-layout>
    <x-spp-list-styles />
    <x-setting-skin />
    @php
        $currentPage = Route::currentRouteName() == 'department' ? 'Departments' : '';
    @endphp

    <div class="max-w-9xl mx-auto w-full p-2">

        {{-- ── TABS ────────────────────────────────────────────────────────────── --}}
        <div>
            <div class="flex gap-1 border-b border-gray-200 dark:border-gray-700 mb-0 set-tabs">
                <button type="button" id="tab-master"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400"
                    onclick="switchDeptTab('master')">
                    Master Department
                </button>
                <button type="button" id="tab-finmaster"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                    onclick="switchDeptTab('finmaster')">
                    Maintain Department Fin
                </button>
                <button type="button" id="tab-fin"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                    onclick="switchDeptTab('fin')">
                    Assign Department Fin to Department
                </button>
                <button type="button" id="tab-opr"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                    onclick="switchDeptTab('opr')">
                    Maintain Department Operation
                </button>
                <button type="button" id="tab-hr"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                    onclick="switchDeptTab('hr')">
                    Department & Division HR
                </button>
                <button type="button" id="tab-division"
                    class="deptTabBtn px-5 py-2.5 text-sm font-semibold rounded-t-lg border border-b-0 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200"
                    onclick="switchDeptTab('division')">
                    Maintain Division
                </button>
            </div>

            {{-- ── TAB 1: Master Department ───────────────────────────────────── --}}
            <div id="panel-master"
                class="rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-building"></i></span><span>Master Department<span class="set-hint">Manage departments</span></span></h2>
                    <button id="addDepartmentBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Department
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="departmentTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Department ID</th>
                                <th class="px-4 py-3 text-left font-medium">Department Name</th>
                                <th class="px-4 py-3 text-left font-medium">Department Finance</th>
                                <th class="px-4 py-3 text-left font-medium">Department Operation</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- ── TAB: Maintain Department Fin ───────────────────────────────── --}}
            <div id="panel-finmaster"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-building-columns"></i></span><span>Maintain Department Fin<span class="set-hint">Finance departments</span></span></h2>
                    <button id="addFinMasterBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Department Fin
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="finMasterTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Department Fin ID</th>
                                <th class="px-4 py-3 text-left font-medium">Department Name</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- ── TAB 2: Assign Department Fin to Department ─────────────────── --}}
            <div id="panel-fin"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-link"></i></span><span>Assign Department Fin to Department<span class="set-hint">Link departments to finance departments</span></span></h2>
                    <button id="addDepartmentFinBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Assign Department Fin
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="departmentFinTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Department Fin ID</th>
                                <th class="px-4 py-3 text-left font-medium">Department</th>
                                <th class="px-4 py-3 text-left font-medium">Company ID</th>
                                <th class="px-4 py-3 text-left font-medium">IFCA Dept Code</th>
                                <th class="px-4 py-3 text-left font-medium">Solomon Subaccount Dept</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- ── TAB: Maintain Department Operation ─────────────────────────── --}}
            <div id="panel-opr"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-helmet-safety"></i></span><span>Maintain Department Operation<span class="set-hint">Operation departments</span></span></h2>
                    <button id="addOprBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Department Operation
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="oprTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Department Operation ID</th>
                                <th class="px-4 py-3 text-left font-medium">Department Name</th>
                                <th class="px-4 py-3 text-left font-medium">Incident Report</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- ── TAB 3: Department & Division HR ────────────────────────────── --}}
            <div id="panel-hr"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-users"></i></span><span>Department & Division HR<span class="set-hint">HR departments and their divisions</span></span></h2>
                    <button id="addDepartmentHrBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Department HR
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="departmentHrTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Department ID</th>
                                <th class="px-4 py-3 text-left font-medium">Department Name</th>
                                <th class="px-4 py-3 text-left font-medium">Division</th>
                                <th class="px-4 py-3 text-left font-medium">Company Group</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            {{-- ── TAB 4: Maintain Division ───────────────────────────────────── --}}
            <div id="panel-division"
                class="hidden rounded-b-xl rounded-tr-xl border border-t-0 border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a] set-card dt-pretty">
                <div
                    class="flex items-center justify-between border-b border-gray-100 px-5 py-2 dark:border-white/[0.06] set-head">
                    <h2 class="set-title"><span class="set-ico"><i class="fa-solid fa-folder-tree"></i></span><span>Maintain Division<span class="set-hint">Manage divisions</span></span></h2>
                    <button id="addDivisionBtn"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-500">
                        + Add Division
                    </button>
                </div>

                <div class="relative overflow-hidden">
                    <table id="divisionTable" class="w-full min-w-full border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                                <th class="w-8 px-2 py-3 text-center"></th> {{-- responsive control --}}
                                <th class="w-32 px-4 py-3 text-left font-medium">Actions</th>
                                <th class="px-4 py-3 text-left font-medium">Division ID</th>
                                <th class="px-4 py-3 text-left font-medium">Division Name</th>
                                <th class="px-4 py-3 text-left font-medium">Company Group</th>
                                <th class="w-32 px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal: Master Department -->
        <div id="departmentModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Add Department</h2>
                <form id="departmentForm">
                    @csrf
                    <input type="hidden" id="id" name="id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department ID</label>
                        <input type="text" id="department_id" name="department_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Name</label>
                        <input type="text" id="department_name" name="department_name"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Finance ID</label>
                        <input type="text" id="department_fin_id" name="department_fin_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Operation</label>
                        <select id="department_opr_id" name="department_opr_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                            <option value="">-- None --</option>
                            @foreach ($departmentOprs as $opr)
                                <option value="{{ $opr->department_opr_id }}">{{ $opr->department_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Assign Department Fin to Department -->
        <div id="departmentFinModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalFinTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Assign Department Fin to Department</h2>
                <form id="departmentFinForm">
                    @csrf
                    <input type="hidden" id="fin_id" name="id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Fin</label>
                        <select id="department_fin_id_field" name="department_fin_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                            <option value="">-- Select Department Fin --</option>
                            @foreach ($departmentFins as $departmentFin)
                                <option value="{{ $departmentFin->department_fin_id }}" data-name="{{ $departmentFin->department_name }}">
                                    {{ $departmentFin->department_fin_id }} - {{ $departmentFin->department_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department</label>
                        <select id="fin_assign_department_id" name="assign_department_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                            <option value="">-- Select Department --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->department_id }} - {{ $dept->department_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Company ID</label>
                        <input type="text" id="fin_cpny_id" name="cpny_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">IFCA Dept Code</label>
                        <input type="text" id="fin_ifca_dept_cd" name="ifca_dept_cd"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Solomon Subaccount Dept</label>
                        <input type="text" id="fin_solomon_subaccount_dept" name="solomon_subaccount_dept"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeFinModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Maintain Department Fin -->
        <div id="finMasterModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalFinMasterTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Add Department Fin</h2>
                <form id="finMasterForm">
                    @csrf
                    <input type="hidden" id="finmaster_id" name="id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Fin ID</label>
                        <input type="text" id="finmaster_department_fin_id" name="department_fin_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Name</label>
                        <input type="text" id="finmaster_department_name" name="department_name"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeFinMasterModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Maintain Department Operation -->
        <div id="oprModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalOprTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Add Department Operation</h2>
                <form id="oprForm">
                    @csrf
                    <input type="hidden" id="opr_row_id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Operation ID</label>
                        <input type="text" id="opr_id_field" name="department_opr_id" maxlength="20"
                            class="w-full rounded-lg border px-3 py-2 uppercase read-only:opacity-60 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Name</label>
                        <input type="text" id="opr_name_field" name="department_name" maxlength="255"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <label class="mb-3 flex items-center gap-2 text-gray-700 dark:text-white">
                        <input type="checkbox" id="opr_incident_field" name="incident_report" value="1" class="rounded">
                        Uses Incident Report
                    </label>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeOprModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Department & Division HR -->
        <div id="departmentHrModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalHrTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Add Department HR</h2>
                <form id="departmentHrForm">
                    @csrf
                    <input type="hidden" id="hr_id" name="id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department ID</label>
                        <input type="text" id="hr_department_id" name="department_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Department Name</label>
                        <input type="text" id="hr_department_name" name="department_name"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Company Group</label>
                        <select id="hr_group_cpny_id" name="group_cpny_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                            <option value="">-- Select Company Group --</option>
                            <option value="JKT">JKT</option>
                            <option value="SBY">SBY</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Division</label>
                        <select id="hr_division_id" name="division_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required disabled>
                            <option value="">-- Select Company Group first --</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->division_id }}" data-group="{{ $division->group_cpny_id }}">{{ $division->division_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeHrModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Maintain Division -->
        <div id="divisionModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 set-pop">
            <div class="relative w-full max-w-md rounded-lg bg-white p-4 dark:bg-gray-700">
                <h2 id="modalDivisionTitle" class="mb-4 text-base font-bold text-gray-800 dark:text-white">Add Division</h2>
                <form id="divisionForm">
                    @csrf
                    <input type="hidden" id="division_id_hidden" name="id">

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Division ID</label>
                        <input type="text" id="division_id_field" name="division_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Division Name</label>
                        <input type="text" id="division_name_field" name="division_name"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700" required>
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 dark:text-white">Company Group</label>
                        <select id="division_group_cpny_id" name="group_cpny_id"
                            class="w-full rounded-lg border px-3 py-2 dark:bg-gray-700">
                            <option value="">-- Select Company Group --</option>
                            <option value="JKT">JKT</option>
                            <option value="SBY">SBY</option>
                        </select>
                    </div>

                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" id="closeDivisionModal"
                            class="rounded-lg bg-red-500 px-4 py-2 text-white">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-500 px-4 py-2 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="loadingOverlay"
        class="hidden fixed inset-0 z-[9999] flex items-center justify-center bg-black/40">
        <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-lg dark:bg-gray-800">
            <svg class="h-6 w-6 animate-spin text-indigo-600" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10"
                    stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Processing...</span>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        function showLoading() {
            $('#loadingOverlay').removeClass('hidden');
        }

        function hideLoading() {
            $('#loadingOverlay').addClass('hidden');
        }

        const initedTabs = { master: false, finmaster: false, fin: false, opr: false, hr: false, division: false };
        const deptActiveClasses = 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400';
        const deptInactiveClasses = 'bg-gray-50 dark:bg-gray-900 text-gray-500 dark:text-gray-400';

        function switchDeptTab(tab) {
            const panels = { master: '#panel-master', finmaster: '#panel-finmaster', fin: '#panel-fin', opr: '#panel-opr', hr: '#panel-hr', division: '#panel-division' };
            const btns   = { master: '#tab-master',   finmaster: '#tab-finmaster',   fin: '#tab-fin',   opr: '#tab-opr',   hr: '#tab-hr',   division: '#tab-division'   };

            Object.keys(panels).forEach(function(key) {
                const isActive = key === tab;
                $(panels[key]).toggleClass('hidden', !isActive);
                $(btns[key])
                    .toggleClass(deptActiveClasses, isActive)
                    .toggleClass(deptInactiveClasses, !isActive);
            });

            if (!initedTabs[tab]) {
                initedTabs[tab] = true;
                if (tab === 'master') initMasterTable();
                if (tab === 'finmaster') initFinMasterTable();
                if (tab === 'fin') initFinTable();
                if (tab === 'opr') initOprTable();
                if (tab === 'hr') initHrTable();
                if (tab === 'division') initDivisionTable();
            } else if (tab === 'master' && window.masterTable) {
                window.masterTable.columns.adjust().responsive.recalc();
            } else if (tab === 'finmaster' && window.finMasterTable) {
                window.finMasterTable.columns.adjust().responsive.recalc();
            } else if (tab === 'fin' && window.finTable) {
                window.finTable.columns.adjust().responsive.recalc();
            } else if (tab === 'opr' && window.oprTable) {
                window.oprTable.columns.adjust().responsive.recalc();
            } else if (tab === 'hr' && window.hrTable) {
                window.hrTable.columns.adjust().responsive.recalc();
            } else if (tab === 'division' && window.divisionTable) {
                window.divisionTable.columns.adjust().responsive.recalc();
            }
        }

        $(document).ready(function() {

            // =========================================================
            // Master Department
            // =========================================================
            window.initMasterTable = function() {
                window.masterTable = $('#departmentTable').DataTable({
                    ajax: {
                        url: "{{ route('department.json') }}",
                        type: "GET",
                        dataSrc: 'data',
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.responseText);
                        }
                    },
                    processing: true,
                    serverSide: false,
                    autoWidth: false,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],
                    responsive: {
                        details: {
                            type: 'column',
                            target: 0
                        }
                    },
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'dtr-control',
                            orderable: false,
                            searchable: false,
                            width: '28px',
                            defaultContent: ''
                        },
                        {
                            targets: 1,
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            targets: 6,
                            className: 'text-center'
                        }
                    ],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'Department',
                            className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6]
                            }
                        },
                        {
                            extend: 'csvHtml5',
                            text: '↓ CSV',
                            title: 'Department',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6]
                            }
                        }
                    ],
                    columns: [
                        {
                            data: null,
                            defaultContent: ''
                        },
                        {
                            data: 'id',
                            render: function(data, type, row) {
                                return `
                                    <div class="flex justify-center space-x-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleStatus"
                                                data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                            <span class="slider round"></span>
                                        </label>
                                        <button class="editDepartmentBtn bg-blue-500 text-white px-2 py-1 rounded"
                                            data-id="${data}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'department_id',
                            className: 'no-pointer'
                        },
                        {
                            data: 'department_name',
                            className: 'no-pointer'
                        },
                        {
                            data: 'department_fin_id',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'department_opr_id',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'status',
                            className: 'no-pointer',
                            render: function(data) {
                                return data === 'A'
                                    ? '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>'
                                    : '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ]
                });
            }

            $('#addDepartmentBtn').click(function() {
                $('#modalTitle').text("Add Department");
                $('#departmentForm')[0].reset();
                $('#id').val('');
                $('#departmentModal').removeClass('hidden');
            });

            $(document).on('click', '.editDepartmentBtn', function() {
                let id = $(this).data('id');

                $('#modalTitle').text("Loading...");
                $('#departmentModal').removeClass('hidden');
                showLoading();

                $.get(`/department/${id}/edit`, function(c) {
                    $('#modalTitle').text("Edit Department");
                    $('#id').val(c.id);
                    $('#department_id').val(c.department_id);
                    $('#department_name').val(c.department_name);
                    $('#department_fin_id').val(c.department_fin_id);
                    $('#department_opr_id').val(c.department_opr_id || '');
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#departmentModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data department'
                    });

                    console.error(xhr.responseText);
                });
            });

            $(document).on('change', '.toggleStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/department/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        window.masterTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        window.masterTable.ajax.reload(null, false);
                    }
                });
            });

            $('#departmentForm').submit(function(e) {
                e.preventDefault();

                if ($('#departmentForm button[type="submit"]').prop('disabled')) {
                    return;
                }
                $('#departmentForm button[type="submit"]').prop('disabled', true);

                let id = $('#id').val();
                let url = id ? `/department/${id}` : "{{ route('department.store') }}";
                let formData = new FormData(document.getElementById('departmentForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#departmentForm button[type="submit"]').prop('disabled', false);

                        $('#departmentModal').addClass('hidden');
                        $('#departmentForm')[0].reset();
                        $('#id').val('');
                        window.masterTable.ajax.reload(null, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Department saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#departmentForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menyimpan data department'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeModal').click(function() {
                $('#departmentForm')[0].reset();
                $('#id').val('');
                $('#departmentModal').addClass('hidden');
            });

            // =========================================================
            // Department Fin
            // =========================================================
            window.initFinTable = function() {
                window.finTable = $('#departmentFinTable').DataTable({
                    ajax: {
                        url: "{{ route('department.fin.json') }}",
                        type: "GET",
                        dataSrc: 'data',
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.responseText);
                        }
                    },
                    processing: true,
                    serverSide: false,
                    autoWidth: false,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],
                    responsive: {
                        details: {
                            type: 'column',
                            target: 0
                        }
                    },
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'dtr-control',
                            orderable: false,
                            searchable: false,
                            width: '28px',
                            defaultContent: ''
                        },
                        {
                            targets: 1,
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            targets: 7,
                            className: 'text-center'
                        }
                    ],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'Department Fin',
                            className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6, 7]
                            }
                        },
                        {
                            extend: 'csvHtml5',
                            text: '↓ CSV',
                            title: 'Department Fin',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6, 7]
                            }
                        }
                    ],
                    columns: [
                        {
                            data: null,
                            defaultContent: ''
                        },
                        {
                            data: 'id',
                            render: function(data, type, row) {
                                return `
                                    <div class="flex justify-center space-x-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleFinStatus"
                                                data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                            <span class="slider round"></span>
                                        </label>
                                        <button class="editDepartmentFinBtn bg-blue-500 text-white px-2 py-1 rounded"
                                            data-id="${data}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'department_fin_id',
                            className: 'no-pointer'
                        },
                        {
                            data: 'assigned_department_name',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'cpny_id',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'ifca_dept_cd',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'solomon_subaccount_dept',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'status',
                            className: 'no-pointer',
                            render: function(data) {
                                return data === 'A'
                                    ? '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>'
                                    : '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ]
                });
            }

            $('#department_fin_id_field').select2({
                dropdownParent: $('#departmentFinModal'),
                placeholder: '-- Select Department Fin --',
                width: '100%'
            });

            $('#fin_assign_department_id').select2({
                dropdownParent: $('#departmentFinModal'),
                placeholder: '-- Select Department --',
                width: '100%'
            });

            $('#addDepartmentFinBtn').click(function() {
                $('#modalFinTitle').text("Assign Department Fin to Department");
                $('#departmentFinForm')[0].reset();
                $('#fin_id').val('');
                $('#department_fin_id_field').val('').trigger('change');
                $('#fin_assign_department_id').val('').trigger('change');
                $('#departmentFinModal').removeClass('hidden');
            });

            $(document).on('click', '.editDepartmentFinBtn', function() {
                let id = $(this).data('id');

                $('#modalFinTitle').text("Loading...");
                $('#departmentFinModal').removeClass('hidden');
                showLoading();

                $.get(`/department/fin/${id}/edit`, function(c) {
                    $('#modalFinTitle').text("Assign Department Fin to Department");
                    $('#fin_id').val(c.id);
                    $('#department_fin_id_field').val(c.department_fin_id).trigger('change');
                    $('#fin_assign_department_id').val(c.assign_department_id).trigger('change');
                    $('#fin_cpny_id').val(c.cpny_id);
                    $('#fin_ifca_dept_cd').val(c.ifca_dept_cd);
                    $('#fin_solomon_subaccount_dept').val(c.solomon_subaccount_dept);
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#departmentFinModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data department finance'
                    });

                    console.error(xhr.responseText);
                });
            });

            $(document).on('change', '.toggleFinStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/department/fin/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        window.finTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        window.finTable.ajax.reload(null, false);
                    }
                });
            });

            $('#departmentFinForm').submit(function(e) {
                e.preventDefault();

                if ($('#departmentFinForm button[type="submit"]').prop('disabled')) {
                    return;
                }
                $('#departmentFinForm button[type="submit"]').prop('disabled', true);

                let id = $('#fin_id').val();
                let url = id ? `/department/fin/${id}` : "{{ route('department.fin.store') }}";
                let formData = new FormData(document.getElementById('departmentFinForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#departmentFinForm button[type="submit"]').prop('disabled', false);

                        $('#departmentFinModal').addClass('hidden');
                        $('#departmentFinForm')[0].reset();
                        $('#fin_id').val('');
                        window.finTable.ajax.reload(null, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Department finance saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#departmentFinForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menyimpan data department finance'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeFinModal').click(function() {
                $('#departmentFinForm')[0].reset();
                $('#fin_id').val('');
                $('#department_fin_id_field').val('').trigger('change');
                $('#fin_assign_department_id').val('').trigger('change');
                $('#departmentFinModal').addClass('hidden');
            });

            // =========================================================
            // Maintain Department Fin
            // =========================================================
            window.initFinMasterTable = function() {
                window.finMasterTable = $('#finMasterTable').DataTable({
                    ajax: {
                        url: "{{ route('department.finmaster.json') }}",
                        type: "GET",
                        dataSrc: 'data',
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.responseText);
                        }
                    },
                    processing: true,
                    serverSide: false,
                    autoWidth: false,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],
                    responsive: {
                        details: {
                            type: 'column',
                            target: 0
                        }
                    },
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'dtr-control',
                            orderable: false,
                            searchable: false,
                            width: '28px',
                            defaultContent: ''
                        },
                        {
                            targets: 1,
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            targets: 4,
                            className: 'text-center'
                        }
                    ],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'Department Fin',
                            className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                            exportOptions: {
                                columns: [2, 3, 4]
                            }
                        },
                        {
                            extend: 'csvHtml5',
                            text: '↓ CSV',
                            title: 'Department Fin',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: [2, 3, 4]
                            }
                        }
                    ],
                    columns: [
                        {
                            data: null,
                            defaultContent: ''
                        },
                        {
                            data: 'id',
                            render: function(data, type, row) {
                                return `
                                    <div class="flex justify-center space-x-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleFinMasterStatus"
                                                data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                            <span class="slider round"></span>
                                        </label>
                                        <button class="editFinMasterBtn bg-blue-500 text-white px-2 py-1 rounded"
                                            data-id="${data}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'department_fin_id',
                            className: 'no-pointer'
                        },
                        {
                            data: 'department_name',
                            className: 'no-pointer'
                        },
                        {
                            data: 'status',
                            className: 'no-pointer',
                            render: function(data) {
                                return data === 'A'
                                    ? '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>'
                                    : '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ]
                });
            }

            $('#addFinMasterBtn').click(function() {
                $('#modalFinMasterTitle').text("Add Department Fin");
                $('#finMasterForm')[0].reset();
                $('#finmaster_id').val('');
                $('#finMasterModal').removeClass('hidden');
            });

            $(document).on('click', '.editFinMasterBtn', function() {
                let id = $(this).data('id');

                $('#modalFinMasterTitle').text("Loading...");
                $('#finMasterModal').removeClass('hidden');
                showLoading();

                $.get(`/department/finmaster/${id}/edit`, function(c) {
                    $('#modalFinMasterTitle').text("Edit Department Fin");
                    $('#finmaster_id').val(c.id);
                    $('#finmaster_department_fin_id').val(c.department_fin_id);
                    $('#finmaster_department_name').val(c.department_name);
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#finMasterModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data department finance'
                    });

                    console.error(xhr.responseText);
                });
            });

            $(document).on('change', '.toggleFinMasterStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/department/finmaster/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        window.finMasterTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        window.finMasterTable.ajax.reload(null, false);
                    }
                });
            });

            $('#finMasterForm').submit(function(e) {
                e.preventDefault();

                if ($('#finMasterForm button[type="submit"]').prop('disabled')) {
                    return;
                }
                $('#finMasterForm button[type="submit"]').prop('disabled', true);

                let id = $('#finmaster_id').val();
                let url = id ? `/department/finmaster/${id}` : "{{ route('department.finmaster.store') }}";
                let formData = new FormData(document.getElementById('finMasterForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#finMasterForm button[type="submit"]').prop('disabled', false);

                        $('#finMasterModal').addClass('hidden');
                        $('#finMasterForm')[0].reset();
                        $('#finmaster_id').val('');
                        window.finMasterTable.ajax.reload(null, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Department finance saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#finMasterForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON && xhr.responseJSON.message
                                ? xhr.responseJSON.message
                                : 'Gagal menyimpan data department finance'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeFinMasterModal').click(function() {
                $('#finMasterForm')[0].reset();
                $('#finmaster_id').val('');
                $('#finMasterModal').addClass('hidden');
            });

            // =========================================================
            // Maintain Department Operation
            // =========================================================
            const oprBadge = (on, yes, no) => on
                ? `<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">${yes}</span>`
                : `<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">${no}</span>`;
            const oprText = $.fn.dataTable.render.text();

            window.initOprTable = function() {
                window.oprTable = $('#oprTable').DataTable({
                    ajax: { url: "{{ route('department.opr.json') }}", dataSrc: 'data' },
                    autoWidth: false,
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                    responsive: { details: { type: 'column', target: 0 } },
                    columnDefs: [
                        { targets: 0, className: 'dtr-control', orderable: false, searchable: false, width: '28px', defaultContent: '' },
                        { targets: 1, orderable: false, searchable: false, className: 'text-center' },
                        { targets: [4, 5], className: 'text-center' }
                    ],
                    order: [[3, 'asc']],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        { extend: 'excelHtml5', text: '↓ Excel', title: 'Department Operation', className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700', exportOptions: { columns: [2, 3, 4, 5] } },
                        { extend: 'csvHtml5', text: '↓ CSV', title: 'Department Operation', className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700', exportOptions: { columns: [2, 3, 4, 5] } }
                    ],
                    columns: [
                        { data: null, defaultContent: '' },
                        {
                            data: 'id',
                            render: (data, type, row) => `
                                <div class="flex justify-center space-x-2">
                                    <label class="switch">
                                        <input type="checkbox" class="toggleOprStatus" data-id="${data}" ${row.status === 'A' ? 'checked' : ''}>
                                        <span class="slider round"></span>
                                    </label>
                                    <button class="editOprBtn bg-blue-500 text-white px-2 py-1 rounded" data-id="${data}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>`
                        },
                        { data: 'department_opr_id', render: oprText },
                        { data: 'department_name', render: oprText },
                        { data: 'incident_report', render: v => oprBadge(v, 'Yes', 'No') },
                        { data: 'status', render: v => oprBadge(v === 'A', 'Active', 'Inactive') }
                    ]
                });
            };

            const oprError = xhr => Swal.fire({ icon: 'error', title: 'Error', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan department operation' });

            function openOprModal(row) {
                $('#oprForm')[0].reset();
                $('#modalOprTitle').text(row ? 'Edit Department Operation' : 'Add Department Operation');
                $('#opr_row_id').val(row ? row.id : '');
                $('#opr_id_field').val(row ? row.department_opr_id : '').prop('readonly', !!row);
                $('#opr_name_field').val(row ? row.department_name : '');
                $('#opr_incident_field').prop('checked', !!(row && row.incident_report));
                $('#oprModal').removeClass('hidden');
            }

            $('#addOprBtn').click(() => openOprModal(null));
            $('#closeOprModal').click(() => $('#oprModal').addClass('hidden'));

            $(document).on('click', '.editOprBtn', function() {
                showLoading();
                $.get(`/department/opr/${$(this).data('id')}/edit`, openOprModal).fail(oprError).always(hideLoading);
            });

            $(document).on('change', '.toggleOprStatus', function() {
                $.ajax({
                    url: `/department/opr/${$(this).data('id')}/toggle-status`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { status: $(this).is(':checked') ? 'A' : 'X' }
                }).fail(oprError).always(() => window.oprTable.ajax.reload(null, false));
            });

            $('#oprForm').submit(function(e) {
                e.preventDefault();

                const $btn = $(this).find('button[type="submit"]');
                if ($btn.prop('disabled')) return;
                $btn.prop('disabled', true);
                showLoading();

                const id = $('#opr_row_id').val();

                $.ajax({
                    url: id ? `/department/opr/${id}` : "{{ route('department.opr.store') }}",
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: $(this).serialize() + (id ? '&_method=PUT' : '')
                }).done(function() {
                    $('#oprModal').addClass('hidden');
                    window.oprTable.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Success', text: 'Department operation saved successfully', timer: 1500, showConfirmButton: false });
                }).fail(oprError).always(function() {
                    hideLoading();
                    $btn.prop('disabled', false);
                });
            });

            // =========================================================
            // Department & Division HR
            // =========================================================
            window.initHrTable = function() {
                window.hrTable = $('#departmentHrTable').DataTable({
                    ajax: {
                        url: "{{ route('department.hr.json') }}",
                        type: "GET",
                        dataSrc: 'data',
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.responseText);
                        }
                    },
                    processing: true,
                    serverSide: false,
                    autoWidth: false,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],
                    responsive: {
                        details: {
                            type: 'column',
                            target: 0
                        }
                    },
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'dtr-control',
                            orderable: false,
                            searchable: false,
                            width: '28px',
                            defaultContent: ''
                        },
                        {
                            targets: 1,
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            targets: 6,
                            className: 'text-center'
                        }
                    ],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'Department HR',
                            className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6]
                            }
                        },
                        {
                            extend: 'csvHtml5',
                            text: '↓ CSV',
                            title: 'Department HR',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5, 6]
                            }
                        }
                    ],
                    columns: [
                        {
                            data: null,
                            defaultContent: ''
                        },
                        {
                            data: 'id',
                            render: function(data, type, row) {
                                return `
                                    <div class="flex justify-center space-x-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleHrStatus"
                                                data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                            <span class="slider round"></span>
                                        </label>
                                        <button class="editDepartmentHrBtn bg-blue-500 text-white px-2 py-1 rounded"
                                            data-id="${data}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'department_id',
                            className: 'no-pointer'
                        },
                        {
                            data: 'department_name',
                            className: 'no-pointer'
                        },
                        {
                            data: 'division_name',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'group_cpny_id',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'status',
                            className: 'no-pointer',
                            render: function(data) {
                                return data === 'A'
                                    ? '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>'
                                    : '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ]
                });
            }

            $('#hr_division_id').select2({
                dropdownParent: $('#departmentHrModal'),
                placeholder: '-- Select Company Group first --',
                width: '100%'
            });

            $('#hr_group_cpny_id').select2({
                dropdownParent: $('#departmentHrModal'),
                placeholder: '-- Select Company Group --',
                width: '100%'
            });

            // Filter #hr_division_id options by the selected Company Group
            const hrDivisionOptions = $('#hr_division_id option').clone();

            function filterHrDivisionByGroup(groupId, keepValue) {
                const $select = $('#hr_division_id');
                const selected = keepValue !== undefined ? keepValue : $select.val();

                if (!groupId) {
                    $select.empty().append(
                        '<option value="">-- Select Company Group first --</option>'
                    ).prop('disabled', true).trigger('change');
                    return;
                }

                $select.empty().append(
                    hrDivisionOptions.filter(function() {
                        return $(this).val() === '' || $(this).data('group') === groupId;
                    }).clone()
                );
                $select.find('option[value=""]').text('-- Select Division --');

                $select.prop('disabled', false).val(selected).trigger('change');
            }

            $(document).on('change', '#hr_group_cpny_id', function() {
                filterHrDivisionByGroup($(this).val());
            });

            $('#addDepartmentHrBtn').click(function() {
                $('#modalHrTitle').text("Add Department HR");
                $('#departmentHrForm')[0].reset();
                $('#hr_id').val('');
                $('#hr_group_cpny_id').val('').trigger('change');
                filterHrDivisionByGroup('');
                $('#departmentHrModal').removeClass('hidden');
            });

            $(document).on('click', '.editDepartmentHrBtn', function() {
                let id = $(this).data('id');

                $('#modalHrTitle').text("Loading...");
                $('#departmentHrModal').removeClass('hidden');
                showLoading();

                $.get(`/department/hr/${id}/edit`, function(c) {
                    $('#modalHrTitle').text("Edit Department HR");
                    $('#hr_id').val(c.id);
                    $('#hr_department_id').val(c.department_id);
                    $('#hr_department_name').val(c.department_name);
                    $('#hr_group_cpny_id').val(c.group_cpny_id).trigger('change');
                    filterHrDivisionByGroup(c.group_cpny_id, c.division_id);
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#departmentHrModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data department HR'
                    });

                    console.error(xhr.responseText);
                });
            });

            $(document).on('change', '.toggleHrStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/department/hr/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        window.hrTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        window.hrTable.ajax.reload(null, false);
                    }
                });
            });

            $('#departmentHrForm').submit(function(e) {
                e.preventDefault();

                if ($('#departmentHrForm button[type="submit"]').prop('disabled')) {
                    return;
                }
                $('#departmentHrForm button[type="submit"]').prop('disabled', true);

                let id = $('#hr_id').val();
                let url = id ? `/department/hr/${id}` : "{{ route('department.hr.store') }}";
                let formData = new FormData(document.getElementById('departmentHrForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#departmentHrForm button[type="submit"]').prop('disabled', false);

                        $('#departmentHrModal').addClass('hidden');
                        $('#departmentHrForm')[0].reset();
                        $('#hr_id').val('');
                        window.hrTable.ajax.reload(null, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Department HR saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#departmentHrForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menyimpan data department HR'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeHrModal').click(function() {
                $('#departmentHrForm')[0].reset();
                $('#hr_id').val('');
                $('#hr_group_cpny_id').val('').trigger('change');
                filterHrDivisionByGroup('');
                $('#departmentHrModal').addClass('hidden');
            });

            // =========================================================
            // Maintain Division
            // =========================================================
            window.initDivisionTable = function() {
                window.divisionTable = $('#divisionTable').DataTable({
                    ajax: {
                        url: "{{ route('department.division.json') }}",
                        type: "GET",
                        dataSrc: 'data',
                        error: function(xhr) {
                            console.error('AJAX Error:', xhr.responseText);
                        }
                    },
                    processing: true,
                    serverSide: false,
                    autoWidth: false,
                    lengthMenu: [
                        [10, 25, 50, 100, 250, -1],
                        [10, 25, 50, 100, 250, 'All']
                    ],
                    responsive: {
                        details: {
                            type: 'column',
                            target: 0
                        }
                    },
                    columnDefs: [
                        {
                            targets: 0,
                            className: 'dtr-control',
                            orderable: false,
                            searchable: false,
                            width: '28px',
                            defaultContent: ''
                        },
                        {
                            targets: 1,
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            targets: 5,
                            className: 'text-center'
                        }
                    ],
                    dom: '<"dt-toolbar flex items-center justify-start gap-4"lBf>rtip',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '↓ Excel',
                            title: 'Division',
                            className: 'bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5]
                            }
                        },
                        {
                            extend: 'csvHtml5',
                            text: '↓ CSV',
                            title: 'Division',
                            className: 'bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700',
                            exportOptions: {
                                columns: [2, 3, 4, 5]
                            }
                        }
                    ],
                    columns: [
                        {
                            data: null,
                            defaultContent: ''
                        },
                        {
                            data: 'id',
                            render: function(data, type, row) {
                                return `
                                    <div class="flex justify-center space-x-2">
                                        <label class="switch">
                                            <input type="checkbox" class="toggleDivisionStatus"
                                                data-id="${row.id}" ${row.status === 'A' ? 'checked' : ''}>
                                            <span class="slider round"></span>
                                        </label>
                                        <button class="editDivisionBtn bg-blue-500 text-white px-2 py-1 rounded"
                                            data-id="${data}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        },
                        {
                            data: 'division_id',
                            className: 'no-pointer'
                        },
                        {
                            data: 'division_name',
                            className: 'no-pointer'
                        },
                        {
                            data: 'group_cpny_id',
                            className: 'no-pointer',
                            defaultContent: '-'
                        },
                        {
                            data: 'status',
                            className: 'no-pointer',
                            render: function(data) {
                                return data === 'A'
                                    ? '<span class="inline-block rounded bg-green-300/30 px-4 py-2 font-semibold text-green-600">Active</span>'
                                    : '<span class="inline-block rounded bg-red-300/30 px-4 py-2 font-semibold text-red-600">Inactive</span>';
                            }
                        }
                    ]
                });
            }

            $('#division_group_cpny_id').select2({
                dropdownParent: $('#divisionModal'),
                placeholder: '-- Select Company Group --',
                width: '100%'
            });

            $('#addDivisionBtn').click(function() {
                $('#modalDivisionTitle').text("Add Division");
                $('#divisionForm')[0].reset();
                $('#division_id_hidden').val('');
                $('#division_group_cpny_id').val('').trigger('change');
                $('#divisionModal').removeClass('hidden');
            });

            $(document).on('click', '.editDivisionBtn', function() {
                let id = $(this).data('id');

                $('#modalDivisionTitle').text("Loading...");
                $('#divisionModal').removeClass('hidden');
                showLoading();

                $.get(`/department/division/${id}/edit`, function(c) {
                    $('#modalDivisionTitle').text("Edit Division");
                    $('#division_id_hidden').val(c.id);
                    $('#division_id_field').val(c.division_id);
                    $('#division_name_field').val(c.division_name);
                    $('#division_group_cpny_id').val(c.group_cpny_id).trigger('change');
                    hideLoading();
                }).fail(function(xhr) {
                    hideLoading();
                    $('#divisionModal').addClass('hidden');

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil data division'
                    });

                    console.error(xhr.responseText);
                });
            });

            $(document).on('change', '.toggleDivisionStatus', function() {
                let id = $(this).data('id');
                let newStatus = $(this).is(':checked') ? 'A' : 'X';

                $.ajax({
                    url: `/department/division/${id}/toggle-status`,
                    type: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        window.divisionTable.ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        alert('Gagal update status');
                        window.divisionTable.ajax.reload(null, false);
                    }
                });
            });

            $('#divisionForm').submit(function(e) {
                e.preventDefault();

                if ($('#divisionForm button[type="submit"]').prop('disabled')) {
                    return;
                }
                $('#divisionForm button[type="submit"]').prop('disabled', true);

                let id = $('#division_id_hidden').val();
                let url = id ? `/department/division/${id}` : "{{ route('department.division.store') }}";
                let formData = new FormData(document.getElementById('divisionForm'));

                if (id) {
                    formData.append('_method', 'PUT');
                }

                showLoading();

                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function() {
                        hideLoading();
                        $('#divisionForm button[type="submit"]').prop('disabled', false);

                        $('#divisionModal').addClass('hidden');
                        $('#divisionForm')[0].reset();
                        $('#division_id_hidden').val('');
                        window.divisionTable.ajax.reload(null, false);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Division saved successfully',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#divisionForm button[type="submit"]').prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menyimpan data division'
                        });

                        console.error(xhr.responseText);
                    }
                });
            });

            $('#closeDivisionModal').click(function() {
                $('#divisionForm')[0].reset();
                $('#division_id_hidden').val('');
                $('#division_group_cpny_id').val('').trigger('change');
                $('#divisionModal').addClass('hidden');
            });

            // Initialize the first (visible) tab
            initedTabs.master = true;
            initMasterTable();
        });
    </script>
</x-app-layout>
