<x-app-layout>
    <div class="max-w-9xl mx-auto w-full p-2">
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-list-page-header :title="$training->training_name" :subtitle="$training->training_id . ' · ' . $training->training_type . ($training->is_mandatory ? ' · Mandatory' : '')">
                <a href="{{ route('mastertraining') }}"
                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-600 shadow-sm transition hover:-translate-y-0.5 hover:bg-gray-50 hover:shadow-md active:translate-y-0 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                    <i class="fa-solid fa-arrow-left text-xs"></i>Back
                </a>
                <button id="addScheduleBtn" type="button"
                    class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                    <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Schedule
                </button>
            </x-list-page-header>
            <div class="flex flex-col gap-4 p-4">

            <div id="levelsWrapper" class="space-y-3">
                <div id="levelsEmpty" class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                    No levels/schedules yet. Click "+ Add Schedule" to create the first one.
                </div>
            </div>
        </div>
        </div>

        {{-- Add/Edit Schedule Modal --}}
        <div id="scheduleModal"
            class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
            <div class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">

                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-regular fa-calendar-days"></i></span>
                        <div>
                        <h2 id="scheduleModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Add Schedule</h2>
                        <p id="scheduleModalSubtitle" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">One or more levels, one or more dates, shared quota.</p>
                    </div>
                    </div>
                    <button type="button" id="closeScheduleModalX"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Step indicator --}}
                <div class="flex items-center justify-center gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <div class="step-item flex items-center gap-2" data-step="1">
                        <span class="step-circle flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition">1</span>
                        <span class="step-label text-xs font-semibold transition">Header</span>
                    </div>
                    <div class="h-px w-8 bg-gray-200 dark:bg-gray-700"></div>
                    <div class="step-item flex items-center gap-2" data-step="2">
                        <span class="step-circle flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition">2</span>
                        <span class="step-label text-xs font-semibold transition">Dates</span>
                    </div>
                    <div class="h-px w-8 bg-gray-200 dark:bg-gray-700"></div>
                    <div class="step-item flex items-center gap-2" data-step="3">
                        <span class="step-circle flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition">3</span>
                        <span class="step-label text-xs font-semibold transition">Quota</span>
                    </div>
                </div>

                <form id="scheduleForm" class="flex min-h-0 flex-1 flex-col" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" id="schedule_id" name="id">

                    <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">

                        {{-- ===== STEP 1: Header ===== --}}
                        <div class="step-panel space-y-5" data-step-panel="1">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Level</label>
                                <select id="job_level" name="job_level[]" class="w-full" multiple required></select>
                                <p id="jobLevelHint" class="mt-1 text-xs text-gray-500 dark:text-gray-400">You can select more than one level — they will share the same dates and quota.</p>
                            </div>

                            <div>
                                <label for="training_detail_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    Batch Name
                                </label>
                                <input type="text" id="training_detail_name" name="training_detail_name"
                                    placeholder="e.g. Batch 1 - Jakarta"
                                    class="w-full rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500/30 dark:border-gray-600 dark:bg-blue-600 dark:text-white dark:focus:border-white dark:focus:ring-white"
                                    required>
                            </div>

                            <div>
                                <label for="training_poster" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    Poster
                                </label>
                                <input type="file" id="training_poster" name="training_poster" accept="image/*"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 shadow-sm transition file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200 dark:border-gray-600 dark:bg-blue-600 dark:text-white dark:file:bg-gray-700 dark:file:text-gray-200">
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Optional. One image, max 5MB.</p>
                                <div id="posterPreviewWrapper" class="mt-2 hidden">
                                    <img id="posterPreview" src="" alt="Current poster" class="h-24 w-auto rounded-lg border border-gray-200 object-cover dark:border-gray-700">
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    Speaker Source
                                </label>
                                <div class="inline-flex w-full rounded-lg border border-gray-300 p-1 dark:border-gray-600"
                                    data-toggle-group="is_ext_speaker">
                                    <button type="button" data-value="0"
                                        class="toggle-pill flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition">
                                        Internal (pick a user)
                                    </button>
                                    <button type="button" data-value="1"
                                        class="toggle-pill flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition">
                                        External (free text)
                                    </button>
                                </div>
                                <input type="hidden" id="is_ext_speaker" name="is_ext_speaker" required>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Speaker itself is set per date in the next step.</p>
                            </div>
                        </div>

                        {{-- ===== STEP 2: Dates ===== --}}
                        <div class="step-panel hidden" data-step-panel="2">
                            <div class="mb-1.5 flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Dates</label>
                                <button type="button" id="addDateBtn"
                                    class="text-xs font-semibold text-gray-700 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                                    + Add Date
                                </button>
                            </div>
                            <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                                Add every date this level needs — the quota in the next step applies to each one independently.
                            </p>
                            <div id="datesContainer" class="space-y-3"></div>
                        </div>

                        {{-- ===== STEP 3: Quota ===== --}}
                        <div class="step-panel hidden" data-step-panel="3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <label id="quotaStepLabel" class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Quota per Company</label>
                                <button type="button" id="addQuotaRowBtn"
                                    class="text-xs font-semibold text-gray-700 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                                    + Add Company
                                </button>
                            </div>
                            <p id="quotaStepHint" class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                                Applied to every date entered in the previous step.
                            </p>
                            <div id="quotaRows" class="space-y-2"></div>
                            <div id="quotaTotalWrap" class="mt-3 flex items-center justify-end gap-2 border-t border-gray-100 pt-3 text-sm dark:border-gray-700">
                                <span class="font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total Quota</span>
                                <span id="quotaTotal" class="font-bold text-gray-900 dark:text-white">0</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-gray-100 px-6 py-4 dark:border-gray-700">
                        <button type="button" id="stepBackBtn" class="inline-flex items-center justify-center hidden rounded-lg border border-gray-300 h-10 px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            &larr; Back
                        </button>
                        <div class="ml-auto flex gap-2">
                            <button type="button" id="closeScheduleModal"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-300 h-10 px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                Cancel
                            </button>
                            <button type="button" id="stepNextBtn"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 h-10 px-5 text-sm font-semibold text-white transition hover:bg-blue-500 focus:outline-none active:scale-95">
                                Next &rarr;
                            </button>
                            <button type="submit" id="stepSaveBtn"
                                class="inline-flex items-center justify-center hidden items-center gap-1.5 rounded-lg bg-blue-600 h-10 px-5 text-sm font-semibold text-white transition hover:bg-blue-500 focus:outline-none active:scale-95">
                                Save
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Reschedule Modal --}}
    <div id="rescheduleModal"
        class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
        <div class="relative flex w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-regular fa-calendar-days"></i></span>
                        <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Reschedule</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Registered participants keep their seat / waitlist spot and are notified of the new date.
                    </p>
                </div>
                    </div>
                <button type="button" id="closeRescheduleModalX"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="rescheduleForm" class="flex flex-col gap-4 px-6 py-5">
                <input type="hidden" id="reschedule_id">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">New Date</label>
                    <input type="date" id="reschedule_date"
                        class="w-full rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white"
                        min="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Start</label>
                        <input type="time" id="reschedule_start_time"
                            class="w-full rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white"
                            required>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">End</label>
                        <input type="time" id="reschedule_end_time"
                            class="w-full rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white"
                            required>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Registration Deadline</label>
                    <input type="date" id="reschedule_deadline"
                        class="w-full rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white"
                        min="{{ now()->format('Y-m-d') }}">
                    <p class="mt-1 text-xs text-gray-400">Leave as-is to keep the current deadline.</p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Reason</label>
                    <textarea id="reschedule_reason" rows="2"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white"
                        placeholder="Why is this schedule moving?" required></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="closeRescheduleModal"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 h-10 px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit"
                        class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-amber-700 focus:outline-none active:scale-95">
                        Reschedule &amp; Notify
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Quota Modal (PUBLISHED/CLOSED schedules) --}}
    <div id="quotaModal"
        class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
        <div class="relative flex w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"><i class="fa-regular fa-calendar-days"></i></span>
                        <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Edit Quota</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        A quota can't be set lower than the seats it already holds (pending, approved or offered). Companies nobody has registered under can be removed.
                    </p>
                </div>
                    </div>
                <button type="button" id="closeQuotaModalX"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="quotaForm" class="flex flex-col gap-4 px-6 py-5">
                <input type="hidden" id="quota_schedule_id">
                <div id="quotaEditRows" class="flex max-h-[50vh] flex-col gap-3 overflow-y-auto"></div>
                <div>
                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Add company
                    </label>
                    <select id="quotaAddCompany" class="w-full"></select>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                    <button type="button" id="closeQuotaModal"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 h-10 px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none active:scale-95">
                        Save Quota
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="loadingOverlay" class="hidden fixed inset-0 z-[9999] flex items-center justify-center bg-black/40">
        <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-lg dark:bg-gray-800">
            <svg class="h-6 w-6 animate-spin text-gray-900 dark:text-white" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Processing...</span>
        </div>
    </div>

    {{-- Select2 and SweetAlert2 are already loaded globally by the app layout
         (resources/views/layouts/app.blade.php) — loading a second, different
         Select2 build here (4.1.0-rc.0 on top of the layout's 4.0.13) made
         $.fn.select2 get redefined mid-page, which is why dropdowns like
         Place would visually open (select2-container--open) but picking a
         different option silently failed to register. --}}

    <style>
        /* Edit Quota — "Add company" picker: dashed, card-like to match the rows above */
        #quotaModal .select2-container--default .select2-selection--single {
            height: 46px; display: flex; align-items: center; border: 1.5px dashed #cbd5e1;
            border-radius: 0.75rem; background: #f8fafc; transition: border-color .15s, background .15s;
        }
        #quotaModal .select2-container--default .select2-selection--single:hover { border-color: var(--color-sky-700, #2563eb); background: var(--color-sky-50, #eff6ff); }
        #quotaModal .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 46px; padding-left: 14px; color: #111827; font-size: 0.875rem;
        }
        #quotaModal .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #64748b; font-weight: 500; }
        #quotaModal .select2-container--default .select2-selection--single .select2-selection__arrow { height: 44px; right: 8px; }
        #quotaModal .select2-container--default.select2-container--focus .select2-selection--single,
        #quotaModal .select2-container--default.select2-container--open .select2-selection--single {
            border: 1.5px solid var(--color-sky-700, #2563eb); background: #fff; box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-700, #3193da) 15%, transparent);
        }
        #quotaModal .select2-dropdown { border: 1px solid #e2e8f0; border-radius: 0.75rem; box-shadow: 0 10px 25px rgba(0, 0, 0, .12); overflow: hidden; }
        #quotaModal .select2-search--dropdown { padding: 8px; }
        #quotaModal .select2-search--dropdown .select2-search__field { border-radius: 0.5rem; border: 1px solid #cbd5e1; padding: 6px 10px; }
        #quotaModal .select2-results__option { padding: 8px 14px; font-size: 0.875rem; }
        #quotaModal .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: var(--color-sky-700, #2563eb); color: #fff; }

        .dark #quotaModal .select2-container--default .select2-selection--single { background: #111827; border-color: #4b5563; }
        .dark #quotaModal .select2-container--default .select2-selection--single:hover { border-color: var(--color-sky-400, #60a5fa); background: #1e293b; }
        .dark #quotaModal .select2-container--default .select2-selection--single .select2-selection__rendered { color: #fff; }
        .dark #quotaModal .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8; }
        .dark #quotaModal .select2-container--default.select2-container--open .select2-selection--single { background: #111827; border-color: var(--color-sky-400, #60a5fa); }
        .dark #quotaModal .select2-dropdown { background: #1f2937; border-color: #374151; color: #fff; }
        .dark #quotaModal .select2-search--dropdown .select2-search__field { background: #111827; border-color: #4b5563; color: #fff; }
        .dark #quotaModal .select2-results__option { color: #fff; }

        #scheduleModal .select2-container--default .select2-selection--single {
            height: 42px; border-color: #d1d5db; border-radius: 0.5rem; display: flex; align-items: center;
        }
        #scheduleModal .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 42px; padding-left: 12px; color: #111827;
        }
        #scheduleModal .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
        #scheduleModal .select2-container--default.select2-container--focus .select2-selection--single,
        #scheduleModal .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #111827; box-shadow: 0 0 0 1px #111827;
        }
        #scheduleModal .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: #111827; }
        #scheduleModal .select2-dropdown { border-color: #111827; }

        .dark #scheduleModal .select2-container--default .select2-selection--single { background-color: #111827; border-color: #4b5563; }
        .dark #scheduleModal .select2-container--default .select2-selection--single .select2-selection__rendered { color: #ffffff; }
        .dark #scheduleModal .select2-container--default.select2-container--focus .select2-selection--single,
        .dark #scheduleModal .select2-container--default.select2-container--open .select2-selection--single { border-color: #ffffff; box-shadow: 0 0 0 1px #ffffff; }
        .dark #scheduleModal .select2-dropdown { background-color: #111827; border-color: #ffffff; color: #ffffff; }
        .dark #scheduleModal .select2-results__option { color: #ffffff; }

        #scheduleModal .step-circle { border-color: #d1d5db; color: #9ca3af; }
        #scheduleModal .step-label { color: #9ca3af; }
        #scheduleModal .step-circle.is-active, #scheduleModal .step-circle.is-done { background-color: #111827; border-color: #111827; color: #ffffff; }
        #scheduleModal .step-label.is-active { color: #111827; }
        .dark #scheduleModal .step-circle { border-color: #4b5563; color: #6b7280; }
        .dark #scheduleModal .step-circle.is-active, .dark #scheduleModal .step-circle.is-done { background-color: #ffffff; border-color: #ffffff; color: #111827; }
        .dark #scheduleModal .step-label.is-active { color: #ffffff; }

        #scheduleModal .toggle-pill { color: #4b5563; }
        #scheduleModal .toggle-pill:hover { background-color: #f3f4f6; }
        #scheduleModal .toggle-pill.is-active { background-color: #111827; color: #ffffff; }
        .dark #scheduleModal .toggle-pill { color: #d1d5db; }
        .dark #scheduleModal .toggle-pill:hover { background-color: #374151; }
        .dark #scheduleModal .toggle-pill.is-active { background-color: #ffffff; color: #111827; }

        #scheduleModal.view-mode .step-panel { pointer-events: none; opacity: .7; }
        #scheduleModal.view-mode #addDateBtn,
        #scheduleModal.view-mode #addQuotaRowBtn,
        #scheduleModal.view-mode .removeDateBlock,
        #scheduleModal.view-mode .removeQuotaRow { display: none !important; }

        .status-badge-DRAFT { background: rgba(156,163,175,.3); color: #4b5563; }
        .status-badge-PUBLISHED { background: rgba(34,197,94,.2); color: #16a34a; }
        .status-badge-CLOSED { background: rgba(86, 177, 243,.2); color: #2563eb; }
        .status-badge-CANCELLED { background: rgba(239,68,68,.2); color: #dc2626; }
    </style>

    <script>
        const trainingHash = "{{ $hash }}";
        const schedulesUrl = "{{ route('mastertraining.sessions.schedules', $hash) }}";
        const storeUrl = "{{ route('mastertraining.sessions.schedules.store', $hash) }}";

        function showLoading() { $('#loadingOverlay').removeClass('hidden'); }
        function hideLoading() { $('#loadingOverlay').addClass('hidden'); }

        function toggleModeFields($block) {
            let mode = $block.find('.date-mode').val();
            $block.find('.date-placesWrapper').toggle(mode === 'OFFLINE' || mode === 'HYBRID');
            $block.find('.date-platformWrapper').toggle(mode === 'ONLINE' || mode === 'HYBRID');
        }

        function setMode($block, value) {
            $block.find('.date-mode').val(value);
            toggleModeFields($block);
            applyQuotaMode();
        }

        function toggleSpeakerFields($block) {
            let isExt = $('#is_ext_speaker').val() === '1';
            $block.find('.date-speakerWrapper').toggle(!isExt);
            $block.find('.date-extSpeakerWrapper').toggle(isExt);
        }

        function setToggleGroup(group, value) {
            $(`[data-toggle-group="${group}"] .toggle-pill`).each(function() {
                $(this).toggleClass('is-active', $(this).data('value') == value);
            });
            $(`#${group}`).val(value);
        }

        $(document).on('click', '.toggle-pill', function() {
            let group = $(this).closest('[data-toggle-group]').data('toggle-group');
            let value = $(this).data('value');
            setToggleGroup(group, value);

            if (group === 'is_ext_speaker') {
                $('#datesContainer .date-block').each(function() {
                    toggleSpeakerFields($(this));
                });
            }
        });

        let dateIndex = 0;
        let isEditMode = false;
        let isViewMode = false;

        function dateBlockHtml(idx) {
            const inputClass = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:focus:border-white dark:focus:ring-white';
            const labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400';

            return `
                <div class="date-block rounded-lg border border-gray-200 p-3 dark:border-gray-700" data-date-idx="${idx}">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Date <span class="date-number">${idx + 1}</span></span>
                        <button type="button" class="removeDateBlock text-xs font-semibold text-red-600 hover:text-red-800 dark:text-red-400">Remove</button>
                    </div>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div>
                            <label class="${labelClass}">Date</label>
                            <input type="date" class="date-schedule_date ${inputClass}" min="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div>
                            <label class="${labelClass}">Start</label>
                            <input type="time" class="date-start_time ${inputClass}" required>
                        </div>
                        <div>
                            <label class="${labelClass}">End</label>
                            <input type="time" class="date-end_time ${inputClass}" required>
                        </div>
                        <div>
                            <label class="${labelClass}">Mode</label>
                            <select class="date-mode ${inputClass}">
                                <option value="OFFLINE">Offline</option>
                                <option value="ONLINE">Online</option>
                                <option value="HYBRID">Hybrid</option>
                            </select>
                        </div>
                    </div>
                    <div class="date-placesWrapper mt-3" style="display:none;">
                        <label class="${labelClass}">Place</label>
                        <select class="date-places w-full"></select>
                    </div>
                    <div class="date-platformWrapper mt-3 grid grid-cols-1 gap-3 md:grid-cols-3" style="display:none;">
                        <div>
                            <label class="${labelClass}">Platform</label>
                            <input type="text" class="date-platform ${inputClass}" placeholder="e.g. Zoom, Google Meet">
                        </div>
                        <div class="md:col-span-2">
                            <label class="${labelClass}">Meeting Link</label>
                            <input type="text" class="date-meeting_link ${inputClass}" placeholder="https://...">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="${labelClass}">Registration Deadline</label>
                        <input type="date" class="date-registration_deadline ${inputClass}" min="{{ now()->format('Y-m-d') }}">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Defaults to 3 days before this date &mdash; edit if needed.</p>
                    </div>
                    <div class="mt-3">
                        <label class="${labelClass}">Publish At</label>
                        <input type="datetime-local" class="date-published_datetime ${inputClass}">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Optional — schedule auto-publishes at this moment instead of staying DRAFT until manually published. Leave blank to publish manually.</p>
                    </div>
                    <div class="date-speakerWrapper mt-3" style="display:none;">
                        <label class="${labelClass}">Speaker</label>
                        <select class="date-speaker w-full" multiple></select>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pick up to 3 users, or type names that aren't in the list.</p>
                    </div>
                    <div class="date-extSpeakerWrapper mt-3" style="display:none;">
                        <label class="${labelClass}">Speaker Name (External)</label>
                        <select class="date-ext-speaker w-full" multiple></select>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Type up to 3 speaker names and press Enter after each.</p>
                    </div>
                </div>`;
        }

        /**
         * Select2's dropdown panel is appended to dropdownParent (#scheduleModal),
         * not inside the date block itself, so emptying #datesContainer leaves
         * orphaned select2 DOM behind unless each instance is destroyed first —
         * those leftovers were blocking clicks on the freshly rendered Place field.
         */
        function destroyDateSelect2s() {
            $('#datesContainer .date-places, #datesContainer .date-speaker').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
        }

        // Same leftover-dropdown risk applies to the quota company picker.
        function destroyQuotaSelect2s() {
            $('#quotaRows .quota-company').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
        }

        function renumberDateBlocks() {
            $('#datesContainer .date-block').each(function(i) {
                $(this).find('.date-number').text(i + 1);
            });
        }

        function updateRemoveDateVisibility() {
            let count = $('#datesContainer .date-block').length;
            $('.removeDateBlock').toggle(count > 1 && !isEditMode);
        }

        function initPlaceSelect2($el) {
            $el.select2({
                width: '100%',
                dropdownParent: $('#scheduleModal'),
                placeholder: 'Choose place',
                ajax: {
                    url: "{{ route('mastertraining.sessions.place-search') }}",
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ q: params.term }),
                    processResults: data => ({ results: data.results }),
                    cache: true
                }
            });
        }

        function initSpeakerSelect2($el) {
            $el.select2({
                width: '100%',
                dropdownParent: $('#scheduleModal'),
                placeholder: 'Pick up to 3 users or type names',
                tags: true,
                maximumSelectionLength: 3,
                ajax: {
                    url: "{{ route('mastertraining.sessions.speaker-search') }}",
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ q: params.term }),
                    processResults: data => ({ results: data.results }),
                    cache: true
                },
                createTag: function(params) {
                    let term = $.trim(params.term);
                    if (term === '') return null;
                    return { id: '__free__' + term, text: term, newTag: true };
                }
            });
        }

        function initExtSpeakerSelect2($el) {
            $el.select2({
                width: '100%',
                dropdownParent: $('#scheduleModal'),
                placeholder: 'Type up to 3 speaker names',
                tags: true,
                maximumSelectionLength: 3,
                minimumResultsForSearch: Infinity
            });
        }

        function addDateBlock() {
            $('#datesContainer').append(dateBlockHtml(dateIndex));
            let $block = $('#datesContainer .date-block').last();
            setMode($block, 'OFFLINE');
            initPlaceSelect2($block.find('.date-places'));
            initSpeakerSelect2($block.find('.date-speaker'));
            initExtSpeakerSelect2($block.find('.date-ext-speaker'));
            toggleSpeakerFields($block);
            dateIndex++;
            renumberDateBlocks();
            updateRemoveDateVisibility();
        }

        $(document).on('change', '.date-mode', function() {
            toggleModeFields($(this).closest('.date-block'));
        });

        $(document).on('click', '.removeDateBlock', function() {
            if ($('#datesContainer .date-block').length <= 1) return;
            $(this).closest('.date-block').remove();
            renumberDateBlocks();
            updateRemoveDateVisibility();
        });

        $(document).on('click', '#addDateBtn', function() {
            addDateBlock();
        });

        $(document).on('change', '.date-schedule_date', function() {
            let $deadline = $(this).closest('.date-block').find('.date-registration_deadline');
            if ($deadline.data('touched') || !this.value) return;
            let d = new Date(this.value);
            d.setDate(d.getDate() - 3);
            let computed = d.toISOString().slice(0, 10);
            let min = $deadline.attr('min');
            $deadline.val(min && computed < min ? min : computed);
        });

        $(document).on('input', '.date-registration_deadline', function() {
            $(this).data('touched', true);
        });

        function selectedQuotaCompanyIds($exclude) {
            return $('#quotaRows .quota-company').not($exclude).map(function() {
                return String($(this).val());
            }).get().filter(Boolean);
        }

        function initCompanySelect2($el) {
            $el.select2({
                width: '100%',
                dropdownParent: $('#scheduleModal'),
                placeholder: 'Choose company',
                ajax: {
                    url: "{{ route('mastertraining.sessions.company-search') }}",
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ q: params.term }),
                    processResults: data => {
                        let taken = selectedQuotaCompanyIds($el);
                        return { results: (data.results || []).filter(r => !taken.includes(String(r.id))) };
                    },
                    cache: true
                }
            });
        }

        $(document).on('select2:select', '.quota-company', function(e) {
            let $current = $(this);
            let selectedId = String(e.params.data.id);

            if (selectedQuotaCompanyIds($current).includes(selectedId)) {
                Swal.fire({ icon: 'warning', title: 'Company already added', text: 'This company already has a quota row. Edit its qty instead of adding it again.' });
                $current.val(null).trigger('change');
                $current.find(`option[value="${selectedId}"]`).remove();
            }
        });

        function addQuotaRow(cpnyId, cpnyName, qty) {
            let rowId = 'quota_' + Date.now() + Math.floor(Math.random() * 1000);

            let $row = $(`
                <div class="flex items-center gap-2" data-row-id="${rowId}">
                    <select class="quota-company w-full" name="quota_company"></select>
                    <input type="number" min="1" class="quota-qty w-28 rounded-lg border border-gray-300 h-10 px-3 text-sm text-gray-900 shadow-sm dark:border-gray-600 dark:bg-blue-600 dark:text-white" placeholder="Qty" value="${qty || ''}">
                    <button type="button" class="removeQuotaRow rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-red-600 dark:hover:bg-gray-700">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `);

            $('#quotaRows').append($row);
            applyQuotaMode();

            let $select = $row.find('.quota-company');
            initCompanySelect2($select);

            if (cpnyId) {
                let opt = new Option(cpnyName || cpnyId, cpnyId, true, true);
                $select.append(opt).trigger('change');
            }

            updateQuotaTotal();
        }

        // When every date is Online there are no seats to count: only the
        // companies matter (they decide who may register), so qty is hidden.
        function allDatesOnline() {
            let modes = $('#datesContainer .date-mode').map(function() { return $(this).val(); }).get();
            return modes.length > 0 && modes.every(m => m === 'ONLINE');
        }

        function applyQuotaMode() {
            let online = allDatesOnline();
            let hasHybrid = $('#datesContainer .date-mode').filter(function() { return $(this).val() === 'HYBRID'; }).length > 0;
            $('#quotaRows .quota-qty').toggleClass('hidden', online);
            $('#quotaTotalWrap').toggleClass('hidden', online);
            $('#quotaStepLabel').text(online ? 'Allowed Companies' : 'Quota per Company');
            $('#quotaStepHint').text(online
                ? 'All dates are Online, so there is no seat limit — just pick which companies may register.'
                : 'Applied to every date entered in the previous step.'
                    + (hasHybrid ? ' Note: for Hybrid dates this quota is only for Offline attendance — people who attend Online do not use it.' : ''));
            $('#quotaStepHint').toggleClass('font-semibold', hasHybrid && !online);
        }

        $(document).on('change', '.date-mode', applyQuotaMode);

        function updateQuotaTotal() {
            let total = 0;
            $('#quotaRows .quota-qty').each(function() {
                total += parseInt(this.value, 10) || 0;
            });
            $('#quotaTotal').text(total);
        }

        $(document).on('input', '.quota-qty', updateQuotaTotal);

        $(document).on('click', '.removeQuotaRow', function() {
            $(this).closest('[data-row-id]').remove();
            updateQuotaTotal();
        });

        $(document).on('click', '#addQuotaRowBtn', function() {
            addQuotaRow();
        });

        const MAX_POSTER_BYTES = 5 * 1024 * 1024;

        $(document).on('change', '#training_poster', function() {
            let file = this.files && this.files[0];
            if (!file) return;

            if (file.size > MAX_POSTER_BYTES) {
                Swal.fire({ icon: 'warning', title: 'File too large', text: 'Poster must be 5MB or smaller.' });
                $(this).val('');
                $('#posterPreviewWrapper').addClass('hidden');
                return;
            }

            let reader = new FileReader();
            reader.onload = e => {
                $('#posterPreview').attr('src', e.target.result);
                $('#posterPreviewWrapper').removeClass('hidden');
            };
            reader.readAsDataURL(file);
        });

        function resetScheduleForm() {
            $('#scheduleForm')[0].reset();
            $('#schedule_id').val('');
            $('#job_level').empty().val(null).trigger('change');
            $('#training_detail_name').val('');
            $('#posterPreviewWrapper').addClass('hidden');
            $('#posterPreview').attr('src', '');
            setToggleGroup('is_ext_speaker', '0');
            destroyQuotaSelect2s();
            $('#quotaRows').empty();
            addQuotaRow();

            destroyDateSelect2s();
            $('#datesContainer').empty();
            dateIndex = 0;
            isEditMode = false;
            isViewMode = false;
            $('#scheduleModal').removeClass('view-mode');
            addDateBlock();
            $('#addDateBtn').show();

            goToStep(1);
        }

        const totalSteps = 3;
        let currentStep = 1;

        function goToStep(step) {
            currentStep = step;

            $('.step-panel').addClass('hidden');
            $(`.step-panel[data-step-panel="${step}"]`).removeClass('hidden');

            $('.step-item').each(function() {
                let s = parseInt($(this).data('step'));
                $(this).find('.step-circle').toggleClass('is-active', s === step).toggleClass('is-done', s < step);
                $(this).find('.step-label').toggleClass('is-active', s === step);
            });

            // .toggle() sets display via inline style, which always wins over
            // the buttons' own permanent inline-flex class — toggleClass('hidden', ...)
            // only added 'hidden' alongside inline-flex without removing it, and
            // Tailwind's stylesheet order let inline-flex win, so Next never
            // actually disappeared on step 3.
            $('#stepBackBtn').toggle(step !== 1);
            $('#stepNextBtn').toggle(step !== totalSteps);
            $('#stepSaveBtn').toggle(step === totalSteps && !isViewMode);
        }

        function validateStep(step) {
            if (step === 1) {
                if (!($('#job_level').val() || []).length) {
                    Swal.fire({ icon: 'warning', title: 'Level required', text: 'Choose at least one level before continuing.' });
                    return false;
                }
                if (!$('#training_detail_name').val().trim()) {
                    Swal.fire({ icon: 'warning', title: 'Batch name required', text: 'Enter a batch name before continuing.' });
                    return false;
                }
            }

            if (step === 2) {
                let incomplete = false;
                let pastDate = false;
                let isExt = $('#is_ext_speaker').val() === '1';

                $('#datesContainer .date-block').each(function() {
                    let $b = $(this);
                    let $scheduleDate = $b.find('.date-schedule_date');
                    let $deadline = $b.find('.date-registration_deadline');

                    if (!$scheduleDate.val() || !$b.find('.date-start_time').val()
                        || !$b.find('.date-end_time').val() || !$b.find('.date-mode').val()) {
                        incomplete = true;
                    }

                    // novalidate is set on the form (native constraint validation can't
                    // focus fields on hidden steps), so the min-date checks the browser
                    // used to enforce have to be done here instead.
                    if ($scheduleDate.val() && $scheduleDate.val() < $scheduleDate.attr('min')) {
                        pastDate = true;
                    }
                    if ($deadline.val() && $deadline.val() < $deadline.attr('min')) {
                        pastDate = true;
                    }

                    let mode = $b.find('.date-mode').val();
                    if ((mode === 'OFFLINE' || mode === 'HYBRID') && !$b.find('.date-places').val()) {
                        incomplete = true;
                    }

                    if (isExt && !($b.find('.date-ext-speaker').val() || []).length) {
                        incomplete = true;
                    }

                    if (!isExt && !($b.find('.date-speaker').val() || []).length) {
                        incomplete = true;
                    }
                });

                if (incomplete) {
                    Swal.fire({ icon: 'warning', title: 'Incomplete dates', text: 'Fill in date, start/end time, mode, place and speaker for every date.' });
                    return false;
                }

                if (pastDate) {
                    Swal.fire({ icon: 'warning', title: 'Invalid date', text: 'Schedule date and registration deadline cannot be in the past.' });
                    return false;
                }
            }

            return true;
        }

        $(document).on('click', '#stepNextBtn', function() {
            if (!validateStep(currentStep)) return;
            goToStep(currentStep + 1);
        });

        $(document).on('click', '#stepBackBtn', function() {
            goToStep(currentStep - 1);
        });

        function renderLevels(schedules) {
            let $wrapper = $('#levelsWrapper');
            $wrapper.find('.level-block').remove();

            if (!schedules.length) {
                $('#levelsEmpty').show();
                return;
            }

            $('#levelsEmpty').hide();

            let groups = {};
            schedules.forEach(function(s) {
                if (!groups[s.job_level]) {
                    groups[s.job_level] = { grade_name: s.grade_name, rows: [] };
                }
                groups[s.job_level].rows.push(s);
            });

            Object.keys(groups).forEach(function(jobLevel) {
                let group = groups[jobLevel];

                let rowsHtml = group.rows.map(function(s) {
                    let locationText = (s.mode === 'ONLINE') ? (s.platform || '-') : (s.places_name || '-');
                    let speakerText = s.is_ext_speaker ? (s.training_ext_speaker_name || '-') : (s.training_speaker_name || '-');

                    let menuItems = '';
                    if (s.status === 'DRAFT') {
                        menuItems += actionItem('editScheduleBtn', s.id, null, iconEdit, 'Edit');
                        menuItems += actionItem('statusScheduleBtn', s.id, 'PUBLISHED', iconPublish, 'Publish', 'text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20');
                        menuItems += '<div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>';
                        menuItems += actionItem('statusScheduleBtn', s.id, 'CANCELLED', iconCancel, 'Cancel', 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20');
                    } else if (s.status === 'PUBLISHED') {
                        menuItems += actionItem('viewScheduleBtn', s.id, null, iconView, 'View');
                        menuItems += actionItem('quotaScheduleBtn', s.id, null, iconEdit, 'Edit Quota');
                        menuItems += actionItem('rescheduleScheduleBtn', s.id, null, iconReschedule, 'Reschedule', 'text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20');
                        menuItems += actionItem('statusScheduleBtn', s.id, 'CLOSED', iconClose, 'Close', 'text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20');
                        menuItems += '<div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>';
                        menuItems += actionItem('statusScheduleBtn', s.id, 'CANCELLED', iconCancel, 'Cancel', 'text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20');
                    } else if (s.status === 'CLOSED') {
                        menuItems += actionItem('viewScheduleBtn', s.id, null, iconView, 'View');
                        menuItems += actionItem('quotaScheduleBtn', s.id, null, iconEdit, 'Edit Quota');
                        menuItems += actionItem('rescheduleScheduleBtn', s.id, null, iconReschedule, 'Reschedule', 'text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20');
                        // Reopen only before the event starts (server enforces it too).
                        let startAt = new Date(`${s.schedule_date}T${(s.start_time || '00:00').slice(0, 8)}`);
                        if (new Date() < startAt) {
                            menuItems += actionItem('statusScheduleBtn', s.id, 'PUBLISHED', iconPublish, 'Reopen', 'text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20');
                        }
                    }

                    let actions = menuItems ? `
                        <div class="inline-block text-left" x-data="{ open: false, top: 0, left: 0 }" @click.outside="open = false">
                            <button type="button" @click="
                                    const r = \$el.getBoundingClientRect();
                                    top = r.bottom + window.scrollY + 4;
                                    left = r.right + window.scrollX - 160;
                                    open = !open;
                                "
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                            </button>
                            <template x-teleport="body">
                                <div x-show="open" x-transition style="display:none;" @click="open = false"
                                    :style="'position:absolute; top:' + top + 'px; left:' + left + 'px;'"
                                    class="z-50 w-40 origin-top-right overflow-hidden rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                                    ${menuItems}
                                </div>
                            </template>
                        </div>` : '<span class="text-xs text-gray-400">-</span>';

                    return `
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="px-3 py-2 text-sm font-mono text-xs">${s.schedule_id || '-'}</td>
                            <td class="px-3 py-2 text-sm">${s.grade_name || '-'}</td>
                            <td class="px-3 py-2 text-sm">${s.schedule_date}<br><span class="text-xs text-gray-500 dark:text-gray-400">${s.start_time} - ${s.end_time}</span></td>
                            <td class="px-3 py-2 text-sm">${s.mode}<br><span class="text-xs text-gray-500 dark:text-gray-400">${locationText}</span></td>
                            <td class="px-3 py-2 text-sm">${speakerText}</td>
                            <td class="px-3 py-2 text-sm">${s.quota_total}</td>
                            <td class="px-3 py-2 text-sm">${s.registration_deadline}</td>
                            <td class="px-3 py-2 text-sm"><span class="rounded px-2 py-1 text-xs font-semibold status-badge-${s.status}">${s.status}</span></td>
                            <td class="px-3 py-2 text-sm whitespace-nowrap">${actions}</td>
                        </tr>
                    `;
                }).join('');

                let $block = $(`
                    <div class="level-block rounded-lg border border-gray-200 dark:border-gray-700">
                        <button type="button" class="levelToggle flex w-full items-center justify-between px-4 py-3 text-left">
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">${group.grade_name}</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">${group.rows.length} schedule(s)</span>
                        </button>
                        <div class="level-body overflow-x-auto border-t border-gray-100 dark:border-gray-700">
                            <table data-cards class="w-full text-left">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                                    <tr>
                                        <th class="px-3 py-2">Schedule ID</th>
                                        <th class="px-3 py-2">Level</th>
                                        <th class="px-3 py-2">Date</th>
                                        <th class="px-3 py-2">Mode</th>
                                        <th class="px-3 py-2">Speaker</th>
                                        <th class="px-3 py-2">Quota</th>
                                        <th class="px-3 py-2">Deadline</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </div>
                    </div>
                `);

                $wrapper.append($block);
            });
        }

        const iconEdit = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828a4 4 0 01-1.414.94l-3 1 1-3a4 4 0 01.94-1.414L9 13z"/></svg>';
        const iconPublish = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5"/></svg>';
        const iconClose = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-12V7a4 4 0 10-8 0v4h8z"/></svg>';
        const iconCancel = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 9l6 6m0-6l-6 6M12 21a9 9 0 100-18 9 9 0 000 18z"/></svg>';
        const iconReschedule = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2zm4-6l2 2 4-4"/></svg>';
        const iconView = '<svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>';

        function actionItem(btnClass, id, status, icon, label, colorClasses) {
            let statusAttr = status ? ` data-status="${status}"` : '';
            let colors = colorClasses || 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700';
            return `<button type="button" class="${btnClass} flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition ${colors}" data-id="${id}"${statusAttr}>${icon}${label}</button>`;
        }

        function showToast(icon, title) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: title,
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
            });
        }

        let allSchedules = [];

        function loadSchedules() {
            $.get(schedulesUrl, function(res) {
                allSchedules = res.data || [];
                renderLevels(allSchedules);
            }).fail(function(xhr) {
                console.error(xhr.responseText);
                showToast('error', 'Gagal memuat daftar schedule');
            });
        }

        $(document).on('click', '.levelToggle', function() {
            $(this).next('.level-body').slideToggle(150);
        });

        $(document).ready(function() {
            loadSchedules();

            $('#job_level').select2({
                width: '100%',
                dropdownParent: $('#scheduleModal'),
                placeholder: 'Choose level(s)',
                ajax: {
                    url: "{{ route('mastertraining.sessions.level-search') }}",
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ q: params.term }),
                    processResults: data => ({ results: data.results }),
                    cache: true
                }
            });

            $('#addScheduleBtn').click(function() {
                $('#scheduleModalTitle').text('Add Schedule');
                $('#scheduleModalSubtitle').text('One or more levels, one or more dates, shared quota.');
                $('#jobLevelHint').text('You can select more than one level — they will share the same dates and quota.');
                resetScheduleForm();
                $('#scheduleModal').removeClass('hidden');
            });

            $('#closeScheduleModal, #closeScheduleModalX').click(function() {
                $('#scheduleModal').addClass('hidden');
            });

            function fillScheduleForm(s) {
                $('#schedule_id').val(s.id);

                // job_level can hold several pipe-joined levels (a batch shared
                // across them, see combineJobLevels() on the controller) — one
                // select2 option per level, all pre-selected. Emptied first:
                // #job_level persists across modal opens (it's outside the
                // dates/quota containers that get rebuilt from scratch), so
                // appending without clearing stacked duplicate chips on every
                // repeat Edit/View click in the same page session.
                $('#job_level').empty();
                (s.job_level || '').split('|').map(l => l.trim()).filter(l => l).forEach(function(level) {
                    $('#job_level').append(new Option(level, level, true, true));
                });
                $('#job_level').trigger('change');

                $('#training_detail_name').val(s.training_detail_name);
                if (s.training_poster_url) {
                    $('#posterPreview').attr('src', s.training_poster_url);
                    $('#posterPreviewWrapper').removeClass('hidden');
                } else {
                    $('#posterPreviewWrapper').addClass('hidden');
                }
                setToggleGroup('is_ext_speaker', s.is_ext_speaker ? '1' : '0');

                destroyDateSelect2s();
                $('#datesContainer').empty();
                dateIndex = 0;
                addDateBlock();
                $('#addDateBtn').hide();

                let $block = $('#datesContainer .date-block').first();
                $block.find('.date-schedule_date').val(s.schedule_date);
                $block.find('.date-start_time').val(s.start_time ? s.start_time.slice(0, 5) : '');
                $block.find('.date-end_time').val(s.end_time ? s.end_time.slice(0, 5) : '');
                setMode($block, s.mode);

                if (s.places_id) {
                    let placeOpt = new Option(s.places_name || s.places_id, s.places_id, true, true);
                    $block.find('.date-places').append(placeOpt).trigger('change');
                }

                $block.find('.date-platform').val(s.platform);
                $block.find('.date-meeting_link').val(s.meeting_link);
                $block.find('.date-registration_deadline').val(s.registration_deadline).data('touched', true);
                $block.find('.date-published_datetime').val(s.published_datetime || '');

                // Up to 3 speakers stored comma-joined (see combineSpeakers()/
                // combineExtSpeakers() on the controller) — one option per
                // entry, all pre-selected. Internal usernames/names stay
                // position-aligned, so a blank username slot means that
                // entry was typed free rather than picked from the list.
                if (s.is_ext_speaker) {
                    (s.training_ext_speaker_name || '').split(',').map(n => n.trim()).filter(n => n)
                        .forEach(name => $block.find('.date-ext-speaker').append(new Option(name, name, true, true)));
                    $block.find('.date-ext-speaker').trigger('change');
                } else {
                    let usernames = (s.training_speaker_username || '').split(',');
                    let names = (s.training_speaker_name || '').split(',');
                    let count = Math.max(usernames.length, names.length);

                    for (let i = 0; i < count; i++) {
                        let username = (usernames[i] || '').trim();
                        let name = (names[i] || '').trim();
                        if (!name) continue;

                        let id = username || ('__free__' + name);
                        $block.find('.date-speaker').append(new Option(name, id, true, true));
                    }
                    $block.find('.date-speaker').trigger('change');
                }

                destroyQuotaSelect2s();
                $('#quotaRows').empty();
                if (s.quota && s.quota.length) {
                    s.quota.forEach(q => addQuotaRow(q.cpny_id, q.cpny_name, q.quota_pax));
                } else {
                    addQuotaRow();
                }
            }

            /**
             * Re-fetched fresh from the DB rather than read from the
             * browser's cached `allSchedules` list, which can go stale
             * (e.g. another admin updated it since this page's last load).
             */
            $(document).on('click', '.editScheduleBtn', function() {
                let id = $(this).data('id');

                $.ajax({
                    url: `/mastertraining/sessions/schedules/${id}`,
                    cache: false, // avoid the browser replaying a stale GET response for this same URL
                }).done(function(res) {
                    let s = res.data;
                    if (!s) return;

                    $('#scheduleModalTitle').text('Edit Schedule');
                    $('#scheduleModalSubtitle').text('Editing one date. Level/batch name/speaker-source changes apply to every date in this batch.');
                    $('#jobLevelHint').text('You can select more than one level — they will share the same dates and quota.');
                    isEditMode = true;
                    isViewMode = false;
                    $('#scheduleModal').removeClass('view-mode');

                    fillScheduleForm(s);

                    goToStep(1);
                    $('#scheduleModal').removeClass('hidden');
                }).fail(function(xhr) {
                    console.error(xhr.responseText);
                    showToast('error', 'Gagal memuat data schedule');
                });
            });

            $(document).on('click', '.viewScheduleBtn', function() {
                let id = $(this).data('id');
                let s = allSchedules.find(row => row.id == id);
                if (!s) return;

                $('#scheduleModalTitle').text('View Schedule');
                $('#scheduleModalSubtitle').text(`Read-only — this schedule is already ${s.status}.`);
                isEditMode = true;
                isViewMode = true;
                $('#scheduleModal').addClass('view-mode');

                fillScheduleForm(s);

                goToStep(1);
                $('#scheduleModal').removeClass('hidden');
            });

            const statusConfirm = {
                PUBLISHED: { title: 'Open this schedule for registration?', text: 'Employees will be able to register again.', icon: 'question', confirmButtonText: 'Yes, open', confirmButtonColor: '#16a34a' },
                CLOSED: { title: 'Close registration?', text: 'Employees will no longer be able to register for this schedule.', icon: 'question', confirmButtonText: 'Close', confirmButtonColor: 'var(--color-sky-700, #2563eb)' },
                CANCELLED: { title: 'Cancel this schedule?', text: 'This cannot be undone.', icon: 'warning', confirmButtonText: 'Cancel Schedule', confirmButtonColor: '#dc2626' },
            };
            const statusToastLabel = { PUBLISHED: 'published', CLOSED: 'closed', CANCELLED: 'cancelled' };

            $(document).on('click', '.statusScheduleBtn', function() {
                let id = $(this).data('id');
                let status = $(this).data('status');
                let confirmOpts = statusConfirm[status] || { title: `Change status to ${status}?`, icon: 'question', confirmButtonText: 'Yes' };

                Swal.fire({
                    ...confirmOpts,
                    showCancelButton: true,
                    cancelButtonText: 'Back',
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `/mastertraining/sessions/schedules/${id}/status`,
                        type: 'PUT',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        data: { status: status },
                        success: function() {
                            loadSchedules();
                            showToast('success', `Schedule ${statusToastLabel[status] || 'updated'}`);
                        },
                        error: function(xhr) {
                            Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Gagal update status' });
                        }
                    });
                });
            });

            $(document).on('click', '.rescheduleScheduleBtn', function() {
                let id = $(this).data('id');
                let s = allSchedules.find(row => row.id == id);
                if (!s) return;

                $('#reschedule_id').val(s.id);
                $('#reschedule_date').val(s.schedule_date);
                $('#reschedule_start_time').val(s.start_time ? s.start_time.slice(0, 5) : '');
                $('#reschedule_end_time').val(s.end_time ? s.end_time.slice(0, 5) : '');
                $('#reschedule_deadline').val(s.registration_deadline || '');
                $('#reschedule_reason').val('');
                $('#rescheduleModal').removeClass('hidden');
            });

            function quotaEditRowHtml(q) {
                    let min = Math.max(1, q.used);
                    let name = $('<div>').text(q.cpny_name).html();
                    let btn = 'quota-step flex h-9 w-9 items-center justify-center text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 active:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white';
                    return `
                        <div class="quota-edit-row rounded-xl border border-gray-200 bg-gray-50/60 p-3 dark:border-gray-700 dark:bg-gray-900/40" data-cpny-id="${$('<div>').text(q.cpny_id).html()}" data-min="${min}">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-xs font-bold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                    ${(q.cpny_name || '?').replace(/^PT\.?\s*/i, '').trim().charAt(0).toUpperCase()}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-semibold text-gray-900 dark:text-white" title="${name}">${name}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                        <span class="rounded-full bg-white px-2 py-0.5 font-medium ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-600">${q.used} in use</span>
                                        <span>min ${min}</span>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center overflow-hidden rounded-lg border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
                                    <button type="button" tabindex="-1" data-step="-1" class="${btn}" aria-label="Decrease">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M5 12h14"/></svg>
                                    </button>
                                    <input type="number" inputmode="numeric" step="1" min="${min}" value="${q.quota_pax}" required
                                        class="quota-edit-qty h-9 w-12 border-0 border-x border-gray-200 bg-transparent p-0 text-center text-sm font-semibold text-gray-900 focus:ring-0 dark:border-gray-600 dark:text-white [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                    <button type="button" tabindex="-1" data-step="1" class="${btn}" aria-label="Increase">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                    </button>
                                </div>
                                <button type="button" class="quota-remove flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-gray-400 transition ${(q.applied || q.used) > 0 ? 'cursor-not-allowed opacity-40' : 'hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/20'}"
                                    ${(q.applied || q.used) > 0 ? 'disabled' : ''} title="${(q.applied || q.used) > 0 ? 'Already has registrations — can\'t be removed' : 'Remove company'}" aria-label="Remove company">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <p class="quota-edit-error mt-2 hidden text-right text-xs font-medium text-red-600">
                                Can't be lower than ${min} (seats already in use).
                            </p>
                        </div>`;
            }

            let quotaAddInit = false;

            $(document).on('click', '.quotaScheduleBtn', function() {
                let id = $(this).data('id');
                let s = allSchedules.find(row => row.id == id);
                if (!s) return;

                $('#quota_schedule_id').val(s.id);
                $('#quotaEditRows').html(s.quota.map(quotaEditRowHtml).join(''));

                if (!quotaAddInit) {
                    quotaAddInit = true;
                    $('#quotaAddCompany').select2({
                        width: '100%',
                        dropdownParent: $('#quotaModal'),
                        placeholder: 'Search and add a company…',
                        ajax: {
                            url: "{{ route('mastertraining.sessions.company-search') }}",
                            dataType: 'json',
                            delay: 250,
                            data: params => ({ q: params.term }),
                            processResults: data => {
                                let taken = $('#quotaEditRows [data-cpny-id]').map(function() {
                                    return String($(this).data('cpny-id'));
                                }).get();
                                return { results: (data.results || []).filter(r => !taken.includes(String(r.id))) };
                            }
                        }
                    }).on('select2:select', function(e) {
                        $('#quotaEditRows').append(quotaEditRowHtml({
                            cpny_id: e.params.data.id,
                            cpny_name: e.params.data.text,
                            quota_pax: 1,
                            used: 0
                        }));
                        $(this).val(null).trigger('change');
                        validateQuotaRows();
                    });
                }

                $('#quotaAddCompany').val(null).trigger('change');
                $('#quotaModal').removeClass('hidden');
                validateQuotaRows();
            });

            $(document).on('click', '.quota-remove', function() {
                $(this).closest('.quota-edit-row').remove();
                validateQuotaRows();
            });

            // Flags any row under its minimum (red border + message) and keeps
            // Save disabled until every row is valid. Returns overall validity.
            function validateQuotaRows() {
                // At least one company must remain.
                let allValid = $('#quotaEditRows .quota-edit-row').length > 0;

                $('#quotaEditRows .quota-edit-row').each(function() {
                    let $row = $(this);
                    let $input = $row.find('.quota-edit-qty');
                    let val = parseInt($input.val(), 10);
                    let invalid = isNaN(val) || val < parseInt($row.data('min'), 10);

                    $row.toggleClass('border-red-400 bg-red-50/60 dark:border-red-500 dark:bg-red-900/10', invalid)
                        .toggleClass('border-gray-200 bg-gray-50/60 dark:border-gray-700 dark:bg-gray-900/40', !invalid);
                    $row.find('.quota-edit-error').toggleClass('hidden', !invalid || isNaN(val));

                    if (invalid) allValid = false;
                });

                $('#quotaForm button[type="submit"]')
                    .prop('disabled', !allValid)
                    .toggleClass('cursor-not-allowed opacity-50', !allValid);

                return allValid;
            }

            $(document).on('input', '.quota-edit-qty', validateQuotaRows);

            $(document).on('click', '.quota-step', function() {
                let $input = $(this).closest('.quota-edit-row').find('.quota-edit-qty');
                let min = parseInt($(this).closest('.quota-edit-row').data('min'), 10);
                let val = parseInt($input.val(), 10);
                $input.val(Math.max(min, (isNaN(val) ? min : val) + parseInt($(this).data('step'), 10)));
                validateQuotaRows();
            });

            // Leaving the field snaps a too-low (or empty) value back to the minimum.
            $(document).on('blur', '.quota-edit-qty', function() {
                let min = parseInt($(this).closest('.quota-edit-row').data('min'), 10);
                let val = parseInt($(this).val(), 10);

                if (isNaN(val) || val < min) {
                    $(this).val(min);
                    validateQuotaRows();
                }
            });

            $('#closeQuotaModal, #closeQuotaModalX').click(function() {
                $('#quotaModal').addClass('hidden');
            });

            $('#quotaForm').submit(function(e) {
                e.preventDefault();

                if (!validateQuotaRows()) return;

                let id = $('#quota_schedule_id').val();
                let $submitBtn = $(this).find('button[type="submit"]');
                let quota = $('#quotaEditRows [data-cpny-id]').map(function() {
                    return { cpny_id: $(this).data('cpny-id'), quota_pax: $(this).find('.quota-edit-qty').val() };
                }).get();

                showLoading();
                $submitBtn.prop('disabled', true);

                $.ajax({
                    url: `/mastertraining/sessions/schedules/${id}/quota`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: { quota: quota },
                    success: function(res) {
                        hideLoading();
                        $('#quotaModal').addClass('hidden');
                        loadSchedules();
                        showToast('success', (res && res.message) || 'Quota updated');
                    },
                    error: function(xhr) {
                        hideLoading();
                        validateQuotaRows();

                        let msg = 'Gagal update quota';
                        if (xhr.status === 422 && xhr.responseJSON) {
                            msg = xhr.responseJSON.errors
                                ? Object.values(xhr.responseJSON.errors).map(a => a.join(', ')).join('\n')
                                : (xhr.responseJSON.message || msg);
                        }

                        Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    }
                });
            });

            $('#closeRescheduleModal, #closeRescheduleModalX').click(function() {
                $('#rescheduleModal').addClass('hidden');
            });

            $('#rescheduleForm').submit(function(e) {
                e.preventDefault();

                let id = $('#reschedule_id').val();
                let $submitBtn = $(this).find('button[type="submit"]');

                showLoading();
                $submitBtn.prop('disabled', true);

                $.ajax({
                    url: `/mastertraining/sessions/schedules/${id}/reschedule`,
                    type: 'PUT',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: {
                        schedule_date: $('#reschedule_date').val(),
                        start_time: $('#reschedule_start_time').val(),
                        end_time: $('#reschedule_end_time').val(),
                        registration_deadline: $('#reschedule_deadline').val(),
                        reason: $('#reschedule_reason').val(),
                    },
                    success: function(res) {
                        hideLoading();
                        $submitBtn.prop('disabled', false);
                        $('#rescheduleModal').addClass('hidden');
                        loadSchedules();
                        showToast('success', (res && res.message) || 'Schedule rescheduled');
                    },
                    error: function(xhr) {
                        hideLoading();
                        $submitBtn.prop('disabled', false);

                        let msg = 'Gagal reschedule';
                        if (xhr.status === 422 && xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                msg = Object.values(xhr.responseJSON.errors).map(a => a.join(', ')).join('\n');
                            } else if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                        }

                        Swal.fire({ icon: 'error', title: 'Error', text: msg });
                        console.error(xhr.responseText);
                    }
                });
            });

            $('#scheduleForm').submit(function(e) {
                e.preventDefault();

                let quota = [];
                let quotaIncomplete = false;
                let seenCpnyIds = new Set();
                let hasDuplicateCpny = false;
                let onlineOnly = allDatesOnline();
                $('#quotaRows [data-row-id]').each(function() {
                    let cpnyId = $(this).find('.quota-company').val();
                    let qty = onlineOnly ? '0' : $(this).find('.quota-qty').val();
                    if (cpnyId && (qty || onlineOnly)) {
                        if (seenCpnyIds.has(cpnyId)) {
                            hasDuplicateCpny = true;
                        }
                        seenCpnyIds.add(cpnyId);
                        quota.push({ cpny_id: cpnyId, quota_pax: qty });
                    } else if (cpnyId || (!onlineOnly && qty)) {
                        quotaIncomplete = true;
                    }
                });

                if (hasDuplicateCpny) {
                    Swal.fire({ icon: 'warning', title: 'Duplicate company', text: 'The same company appears in more than one quota row. Combine them into a single row before saving.' });
                    return;
                }

                if (quotaIncomplete || quota.length === 0) {
                    Swal.fire({ icon: 'warning', title: 'Incomplete quota', text: onlineOnly
                        ? 'Choose at least one company before saving.'
                        : 'Choose a company and enter a qty for every quota row before saving.' });
                    return;
                }

                // Up to 3 speakers per date — each selected id is either a
                // real username or a free-typed '__free__Name' tag, so the
                // two arrays returned here stay position-aligned (a free-typed
                // entry leaves its username slot blank) for the controller's
                // combineSpeakers() to store.
                function readSpeaker($block) {
                    let $sel = $block.find('.date-speaker');
                    let vals = $sel.val() || [];
                    let data = $sel.select2('data') || [];
                    let usernames = [];
                    let names = [];

                    vals.forEach(function(val) {
                        if (val.indexOf('__free__') === 0) {
                            usernames.push('');
                            names.push(val.slice('__free__'.length));
                        } else {
                            let match = data.find(d => d.id === val);
                            usernames.push(val);
                            names.push(match ? match.text : val);
                        }
                    });

                    return { usernames: usernames, names: names };
                }

                let dates = [];
                $('#datesContainer .date-block').each(function() {
                    let $block = $(this);
                    let speaker = readSpeaker($block);
                    dates.push({
                        schedule_date: $block.find('.date-schedule_date').val() || '',
                        start_time: $block.find('.date-start_time').val() || '',
                        end_time: $block.find('.date-end_time').val() || '',
                        mode: $block.find('.date-mode').val() || '',
                        places_id: $block.find('.date-places').val() || '',
                        platform: $block.find('.date-platform').val() || '',
                        meeting_link: $block.find('.date-meeting_link').val() || '',
                        registration_deadline: $block.find('.date-registration_deadline').val() || '',
                        published_datetime: $block.find('.date-published_datetime').val() || '',
                        speaker_usernames: speaker.usernames,
                        speaker_names: speaker.names,
                        ext_speaker_names: $block.find('.date-ext-speaker').val() || [],
                    });
                });

                let selectedLevels = $('#job_level').val() || [];

                let formData = new FormData();
                selectedLevels.forEach(level => formData.append('job_level[]', level));
                formData.append('training_detail_name', $('#training_detail_name').val() || '');
                formData.append('is_ext_speaker', $('#is_ext_speaker').val() || '0');
                formData.append('_token', '{{ csrf_token() }}');

                let posterFile = $('#training_poster')[0].files[0];
                if (posterFile) {
                    formData.append('training_poster', posterFile);
                }

                let id = $('#schedule_id').val();

                if (id) {
                    // Editing one date: flat fields (matches the controller's dateRules()).
                    let d = dates[0];
                    formData.append('schedule_date', d.schedule_date);
                    formData.append('start_time', d.start_time);
                    formData.append('end_time', d.end_time);
                    formData.append('mode', d.mode);
                    formData.append('places_id', d.places_id);
                    formData.append('platform', d.platform);
                    formData.append('meeting_link', d.meeting_link);
                    formData.append('registration_deadline', d.registration_deadline);
                    formData.append('published_datetime', d.published_datetime);
                    d.speaker_usernames.forEach(v => formData.append('speaker_username[]', v));
                    d.speaker_names.forEach(v => formData.append('speaker_name[]', v));
                    d.ext_speaker_names.forEach(v => formData.append('ext_speaker_name[]', v));
                } else {
                    // Adding a batch: one-or-more dates (matches the controller's batchRules()).
                    dates.forEach(function(d, i) {
                        formData.append(`dates[${i}][schedule_date]`, d.schedule_date);
                        formData.append(`dates[${i}][start_time]`, d.start_time);
                        formData.append(`dates[${i}][end_time]`, d.end_time);
                        formData.append(`dates[${i}][mode]`, d.mode);
                        formData.append(`dates[${i}][places_id]`, d.places_id);
                        formData.append(`dates[${i}][platform]`, d.platform);
                        formData.append(`dates[${i}][meeting_link]`, d.meeting_link);
                        formData.append(`dates[${i}][registration_deadline]`, d.registration_deadline);
                        formData.append(`dates[${i}][published_datetime]`, d.published_datetime);
                        d.speaker_usernames.forEach(v => formData.append(`dates[${i}][speaker_username][]`, v));
                        d.speaker_names.forEach(v => formData.append(`dates[${i}][speaker_name][]`, v));
                        d.ext_speaker_names.forEach(v => formData.append(`dates[${i}][ext_speaker_name][]`, v));
                    });
                }

                quota.forEach(function(row, i) {
                    formData.append(`quota[${i}][cpny_id]`, row.cpny_id);
                    formData.append(`quota[${i}][quota_pax]`, row.quota_pax);
                });

                let url = id ? `/mastertraining/sessions/schedules/${id}` : storeUrl;

                if (id) formData.append('_method', 'PUT');

                showLoading();
                $('#scheduleForm button[type="submit"]').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        hideLoading();
                        $('#scheduleForm button[type="submit"]').prop('disabled', false);
                        $('#scheduleModal').addClass('hidden');
                        loadSchedules();

                        showToast('success', (res && res.message) || 'Schedule saved');
                    },
                    error: function(xhr) {
                        hideLoading();
                        $('#scheduleForm button[type="submit"]').prop('disabled', false);

                        let msg = 'Gagal menyimpan schedule';
                        if (xhr.status === 422 && xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                msg = Object.values(xhr.responseJSON.errors).map(a => a.join(', ')).join('\n');
                            } else if (xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                        } else if (xhr.responseJSON && xhr.responseJSON.error) {
                            msg = (xhr.responseJSON.message || msg) + '\n' + xhr.responseJSON.error;
                        } else if (xhr.status === 419) {
                            msg = 'Sesi habis, silakan refresh halaman lalu coba lagi';
                        }

                        Swal.fire({ icon: 'error', title: 'Error', text: msg });
                        console.error(xhr.responseText);
                    }
                });
            });
        });
    </script>
    <style>
        /* ---- shared look: blue focus, 40px fields, blue active pills/steps (same as the SPP forms) ---- */
        #scheduleModal .select2-container--default .select2-selection--single,
        #quotaModal .select2-container--default .select2-selection--single { height: 40px; border-color: #e5e7eb; border-radius: 0.5rem; }
        #scheduleModal .select2-container--default .select2-selection--single .select2-selection__rendered,
        #quotaModal .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; color: #1f2937; }
        #scheduleModal .select2-container--default .select2-selection--single .select2-selection__arrow,
        #quotaModal .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
        #scheduleModal .select2-container--default.select2-container--focus .select2-selection--single,
        #quotaModal .select2-container--default.select2-container--focus .select2-selection--single,
        #scheduleModal .select2-container--default.select2-container--open .select2-selection--single,
        #quotaModal .select2-container--default.select2-container--open .select2-selection--single { border-color: var(--color-blue-500); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #3b82f6) 14%, transparent); }
        #scheduleModal .select2-container--default .select2-results__option--highlighted[aria-selected],
        #quotaModal .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: var(--color-blue-600); color: #fff; }
        #scheduleModal .select2-dropdown,
        #quotaModal .select2-dropdown { border-color: #e2e8f0; border-radius: 0.75rem; overflow: hidden; box-shadow: 0 10px 25px rgba(0, 0, 0, .12); }
        #scheduleModal .toggle-pill.is-active,
        #quotaModal .toggle-pill.is-active { background-color: var(--color-blue-600); color: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .12); }
        #scheduleModal .toggle-pill:hover,
        #quotaModal .toggle-pill:hover { background-color: #f1f5f9; }
        #scheduleModal .toggle-pill.is-active:hover,
        #quotaModal .toggle-pill.is-active:hover { background-color: var(--color-blue-600); }
        .dark #scheduleModal .toggle-pill.is-active,
        .dark #quotaModal .toggle-pill.is-active { background-color: var(--color-blue-600); color: #fff; }
        .dark #scheduleModal .select2-container--default.select2-container--focus .select2-selection--single,
        .dark #quotaModal .select2-container--default.select2-container--focus .select2-selection--single,
        .dark #scheduleModal .select2-container--default.select2-container--open .select2-selection--single,
        .dark #quotaModal .select2-container--default.select2-container--open .select2-selection--single { border-color: var(--color-sky-400, #60a5fa); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-400, #60a5fa) 20%, transparent); }
        .dark #scheduleModal .select2-dropdown,
        .dark #quotaModal .select2-dropdown { border-color: #374151; }
        #scheduleModal .step-circle.is-active, #scheduleModal .step-circle.is-done { background-color: var(--color-blue-600); border-color: var(--color-blue-600); color: #fff; }
        #scheduleModal .step-label.is-active { color: var(--color-blue-600); }
        .dark #scheduleModal .step-circle.is-active, .dark #scheduleModal .step-circle.is-done { background-color: var(--color-blue-600); border-color: var(--color-blue-600); color: #fff; }
        .dark #scheduleModal .step-label.is-active { color: var(--color-sky-300, #93c5fd); }
        .training-quill:focus-within { border-color: var(--color-blue-500) !important; box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600, #3b82f6) 14%, transparent); }
    </style>
</x-app-layout>
