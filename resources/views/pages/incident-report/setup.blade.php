<x-app-layout>

    @php
        $in = 'w-full rounded-xl border border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:border-white/10 dark:bg-white/5 dark:text-white';
        $lb = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';
    @endphp

    <div class="max-w-9xl mx-auto w-full p-2">

        {{-- HEADER TAB --}}
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-2xl border border-gray-200 bg-white p-2 shadow-sm dark:border-white/10 dark:bg-white/5">

            <button id="tabCategory" type="button"
                class="tab-button active-tab inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 transition">
                <span class="text-base">📂</span>
                <span>Category</span>
            </button>

            <a href="{{ route('incident-report') }}"
                class="ml-auto inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
                <i class="fa-solid fa-arrow-left text-xs"></i> Back to Incident Report Log
            </a>
        </div>

        {{-- CATEGORY PANEL --}}
        <div id="categoryPanel">

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/5">

                <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 dark:border-white/10 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Incident Category</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage Jenis Kejadian master data. Reports store the Category ID.</p>
                    </div>

                    <button type="button" onclick="toggleModal('#createCategoryModal', true)"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                        <span>＋</span>
                        <span>Add Category</span>
                    </button>
                </div>

                <div class="overflow-x-auto p-5">
                    <table id="tableCategory" class="display w-full border-collapse text-sm">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Type Incident</th>
                                <th>Category ID</th>
                                <th>Category Name</th>
                                <th>Sub Category</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        {{-- CREATE --}}
        <div id="createCategoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-white/10">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Add Incident Category</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Create incident category master data.</p>
                    </div>
                    <button type="button" onclick="toggleModal('#createCategoryModal', false)"
                        class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10">✕</button>
                </div>

                <form id="createCategoryForm">
                    @csrf
                    <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
                        <div>
                            <label class="{{ $lb }}">Type Incident</label>
                            <select name="department_opr_id" class="{{ $in }}">
                                <option value="">Select Type Incident</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d->department_opr_id }}">{{ $d->department_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lb }}">Category ID</label>
                            <input type="text" name="categoryid" maxlength="30" class="{{ $in }} uppercase">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Category Name</label>
                            <input type="text" name="category_name" maxlength="100" class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Status</label>
                            <select name="status" class="{{ $in }}">
                                <option value="A">Active</option>
                                <option value="I">Inactive</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="{{ $lb }}">Sub Category <span class="font-normal text-gray-400">(one per line)</span></label>
                            <textarea name="sub_categories" rows="6" class="{{ $in }}"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-6 py-4 dark:border-white/10">
                        <button type="button" onclick="toggleModal('#createCategoryModal', false)"
                            class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">Save Category</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- EDIT --}}
        <div id="editCategoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-white/10">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Incident Category</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Update incident category master data.</p>
                    </div>
                    <button type="button" onclick="toggleModal('#editCategoryModal', false)"
                        class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10">✕</button>
                </div>

                <form id="editCategoryForm">
                    @csrf
                    <input type="hidden" id="edit_categoryid_old">
                    <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
                        <div>
                            <label class="{{ $lb }}">Type Incident</label>
                            <select name="department_opr_id" id="edit_department" class="{{ $in }}">
                                <option value="">Select Type Incident</option>
                                @foreach ($departments as $d)
                                    <option value="{{ $d->department_opr_id }}">{{ $d->department_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lb }}">Category ID</label>
                            <input type="text" id="edit_categoryid" readonly class="{{ $in }} bg-gray-100 uppercase dark:bg-white/10">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Category Name</label>
                            <input type="text" name="category_name" id="edit_category_name" maxlength="100" class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Status</label>
                            <select name="status" id="edit_status" class="{{ $in }}">
                                <option value="A">Active</option>
                                <option value="I">Inactive</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="{{ $lb }}">Sub Category <span class="font-normal text-gray-400">(one per line)</span></label>
                            <textarea name="sub_categories" id="edit_sub_categories" rows="6" class="{{ $in }}"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-6 py-4 dark:border-white/10">
                        <button type="button" onclick="toggleModal('#editCategoryModal', false)"
                            class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-green-700">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        window.tirSetup = {
            json: "{{ route('incident-report.category-json') }}",
            store: "{{ route('incident-report.category-store') }}",
            update: "{{ url('/incident-report/setup/category-update') }}",
            destroy: "{{ url('/incident-report/setup/category-destroy') }}",
            csrf: @json(csrf_token()),
        };
    </script>
    @php($tirSetupVer = file_exists(public_path('assets/js/incident-report/setup.js')) ? filemtime(public_path('assets/js/incident-report/setup.js')) : time())
    <script src="{{ asset('assets/js/incident-report/setup.js') }}?v={{ $tirSetupVer }}"></script>
</x-app-layout>
