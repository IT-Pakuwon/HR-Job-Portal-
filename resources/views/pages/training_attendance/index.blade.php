<x-app-layout>
    <x-spp-list-styles />
    <div class="max-w-9xl mx-auto w-full p-2">
        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-list-page-header title="Training Attendance" subtitle="Check attendees in on the event day, then review who showed up." />
            <div class="flex flex-col gap-5 p-5">

            {{-- Tabs --}}
            <div class="flex w-full flex-wrap gap-1 rounded-xl bg-gray-100 p-1 dark:bg-gray-900/60">
                <button class="tabBtn active flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-semibold transition" data-tab="checkin">
                    <span>📋</span> Attendance List
                </button>
                <button class="tabBtn flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-semibold text-gray-500 transition hover:text-gray-800 dark:text-gray-400 dark:hover:text-white" data-tab="report">
                    <span>📊</span> Training Report
                </button>
                <button class="tabBtn flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-semibold text-gray-500 transition hover:text-gray-800 dark:text-gray-400 dark:hover:text-white" data-tab="feedback">
                    <span>💬</span> Feedback
                </button>
            </div>

            {{-- Shared event picker (not shown on the Training Report tab, which is cross-event) --}}
            <div id="eventPickerBlock">
                <div class="rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-gray-400">🗓️ Event</label>
                    <div class="sppb-f relative"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg></span><select id="eventSelect">
                        <option value="">Select an event…</option>
                    </select></div>
                    <div id="eventMeta" class="mt-3 hidden flex-col gap-3"></div>
                </div>

                <div id="noEventState" class="mt-5 flex flex-col items-center gap-2 rounded-2xl border border-dashed border-gray-300 p-10 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                    <span class="text-3xl">🔍</span>
                    Select an event above to get started.
                </div>
            </div>

            {{-- Attendance List --}}
            <div id="tab-checkin" class="tab-panel space-y-3">
                <div id="checkinArea" class="hidden space-y-3">
                    <div class="rounded-xl border-2 border-dashed border-blue-200 bg-blue-50/40 p-4 text-center dark:border-blue-500/30 dark:bg-blue-500/5">
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-gray-400">📷 Scan Barcode</label>
                        <div class="flex gap-2">
                            <textarea id="scanInput" rows="1" autocomplete="off"
                                placeholder="Click here, then scan — or type the code and click Check In"
                                class="min-h-10 w-full resize-none overflow-hidden rounded-lg border border-gray-300 bg-white px-3 py-2 text-center text-sm text-gray-800 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-600 dark:bg-gray-900 dark:text-white"></textarea>
                            <button type="button" id="scanSubmitBtn"
                                class="flex-none rounded-lg bg-blue-600 h-10 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500 hover:shadow active:scale-[0.98]">
                                Check In
                            </button>
                            <button type="button" id="openQrScannerBtn" title="Scan with camera"
                                class="flex-none rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 active:scale-[0.98] dark:border-gray-600 dark:bg-transparent dark:text-gray-200 dark:hover:bg-gray-700">
                                📷
                            </button>
                        </div>
                        <p class="mt-1 text-[0.6875rem] text-gray-400">Didn't pop up after scanning? Click Check In. No scanner? Click 📷 to use the camera — reads QR codes and barcodes.</p>
                    </div>

                    {{-- Camera QR/Barcode Scanner Modal --}}
                    <div id="qrScannerModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
                        <div class="relative flex w-full max-w-sm flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                            <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-3 dark:border-gray-700">
                                <h2 class="text-sm font-bold text-gray-900 dark:text-white">📷 Scan QR / Barcode</h2>
                                <button type="button" id="closeQrScannerBtn"
                                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                            <div class="p-4">
                                <div id="qrReader" class="overflow-hidden rounded-lg bg-black"></div>
                                <p class="mt-2 text-center text-[0.6875rem] text-gray-400">Point the camera at a QR code or barcode.</p>
                            </div>
                        </div>
                    </div>

                    <div class="relative w-full"><i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i><input type="text" id="searchName" placeholder="Search by name…" class="h-10 w-full rounded-full border border-gray-200 bg-white pl-10 pr-4 text-sm text-gray-700 shadow-sm placeholder:text-gray-400 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"></div>

                    <div class="overflow-hidden rounded-xl border border-gray-100 shadow-sm dark:border-white/[0.06]">
                        <div class="overflow-x-auto">
                            <table data-cards class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                                <thead class="bg-gray-50/70 dark:bg-white/[0.02]">
                                    <tr class="text-left text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-gray-500 dark:text-gray-400">
                                        <th class="px-4 py-3">Doc ID</th>
                                        <th class="px-4 py-3">Name</th>
                                        <th class="px-4 py-3">Company</th>
                                        <th class="px-4 py-3">Department</th>
                                        <th class="px-4 py-3">Time</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Late / Not Late</th>
                                    </tr>
                                </thead>
                                <tbody id="rosterBody" class="divide-y divide-gray-100 bg-white dark:divide-gray-700 dark:bg-gray-800"></tbody>
                            </table>
                        </div>
                        <div id="rosterEmpty" class="hidden flex flex-col items-center gap-1 p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                            <span class="text-2xl">🗂️</span>
                            No registrants match.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Training Report (cross-event, ignores the Event picker above) --}}
            <div id="tab-report" class="tab-panel hidden space-y-3">
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-gray-400">📅 From</label>
                            <input type="date" id="reportDateFrom" class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-700 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-gray-400">📅 To</label>
                            <input type="date" id="reportDateTo" class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-700 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                        </div>
                        <div class="sppb-f relative self-end"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg></span><select id="reportTrainingSelect" class="reportSelect2">
                                <option value="">All trainings</option>
                            </select>
                        </div>
                        <div class="sppb-f relative self-end"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg></span><select id="reportCompanySelect" class="reportSelect2">
                                <option value="">All companies</option>
                            </select>
                        </div>
                        <div class="sppb-f relative self-end"><span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex w-9 items-center justify-center text-gray-400"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span><select id="reportDepartmentSelect" class="reportSelect2">
                                <option value="">All departments</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="reportStats" class="grid grid-cols-1 gap-3 sm:grid-cols-2"></div>

                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
                        <button type="button" class="reportToggleBtn flex w-full items-center justify-between gap-2 px-5 py-4 text-left" data-target="reportCompanyBody">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-white">Attendance by Company</h3>
                            <svg class="reportToggleIcon h-4 w-4 flex-none text-slate-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="reportCompanyBody" class="hidden">
                            <div id="reportCompanyChart" class="px-2 pb-3 pt-1"></div>
                            <p id="reportCompanyEmpty" class="hidden px-5 pb-4 text-xs text-slate-400 dark:text-slate-500">No attendance in this range.</p>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
                        <button type="button" class="reportToggleBtn flex w-full items-center justify-between gap-2 px-5 py-4 text-left" data-target="reportDepartmentBody">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-white">Attendance by Department</h3>
                            <svg class="reportToggleIcon h-4 w-4 flex-none text-slate-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="reportDepartmentBody" class="hidden">
                            <div id="reportDepartmentChart" class="px-2 pb-3 pt-1"></div>
                            <p id="reportDepartmentEmpty" class="hidden px-5 pb-4 text-xs text-slate-400 dark:text-slate-500">No attendance in this range.</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="relative w-full flex-1 sm:w-auto"><i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i><input type="text" id="reportSearch" placeholder="Search employee by name…" class="h-10 w-full rounded-full border border-gray-200 bg-white pl-10 pr-4 text-sm text-gray-700 shadow-sm placeholder:text-gray-400 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"></div>
                    <div class="flex flex-none items-center gap-2">
                        <a id="reportExportBtn" href="#" class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50 active:scale-[0.98] dark:border-gray-600 dark:bg-transparent dark:text-emerald-400 dark:hover:bg-emerald-900/20">⬇ Export</a>
                        <label class="flex flex-none items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                            Show
                            <select id="reportPerPage" class="h-10 min-w-17 rounded-lg border border-gray-200 bg-white px-3 text-center text-sm font-semibold text-gray-700 shadow-sm focus:border-blue-500 focus:outline-none dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            entries
                        </label>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-100 shadow-sm dark:border-white/[0.06]">
                    <div class="overflow-x-auto">
                        <table data-cards class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="bg-gray-50/70 dark:bg-white/[0.02]">
                                <tr class="text-left text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3">NPK</th>
                                    <th class="px-4 py-3">Name</th>
                                    <th class="px-4 py-3">Company</th>
                                    <th class="px-4 py-3">Department</th>
                                    <th class="px-4 py-3">Trainings</th>
                                    <th class="px-4 py-3">Total Stars</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody id="reportEmployeeBody" class="divide-y divide-gray-100 bg-white dark:divide-gray-700 dark:bg-gray-800"></tbody>
                        </table>
                    </div>
                    <div id="reportEmployeeEmpty" class="hidden flex flex-col items-center gap-1 p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        <span class="text-2xl">🗂️</span>
                        No one matches these filters.
                    </div>
                    <div id="reportEmployeePagination" class="hidden flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 px-4 py-2.5 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <span id="reportEmployeePageInfo"></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="reportEmployeePrevBtn" class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">‹ Prev</button>
                            <button type="button" id="reportEmployeeNextBtn" class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Next ›</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Feedback --}}
            <div id="tab-feedback" class="tab-panel hidden space-y-3">
                <div id="feedbackArea" class="hidden space-y-3">
                    <div id="feedbackStatusBanner" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-4">
                        <div class="flex items-center gap-2.5">
                            <span id="feedbackStatusIcon" class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-sm"></span>
                            <div id="feedbackStatusText" class="text-xs font-medium text-gray-600 dark:text-gray-300"></div>
                        </div>
                        <div class="flex gap-2">
                            <a id="exportFeedbackBtn" href="#" class="flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50 active:scale-[0.98] dark:border-gray-600 dark:bg-transparent dark:text-emerald-400 dark:hover:bg-emerald-900/20">⬇ Excel</a>
                            <button id="openFeedbackBtn" class="hidden rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-[0.98]">Open Feedback</button>
                            <button id="closeFeedbackBtn" class="hidden rounded-lg border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition hover:bg-red-50 active:scale-[0.98] dark:border-red-800 dark:bg-transparent dark:text-red-400 dark:hover:bg-red-900/20">Close Feedback</button>
                        </div>
                    </div>

                    <div id="feedbackStats"></div>

                    <div id="feedbackChartQuestions" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
                    <div id="feedbackQuestions" class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-2"></div>
                    <div id="feedbackEmpty" class="hidden flex flex-col items-center gap-1 rounded-2xl border border-dashed border-gray-300 p-10 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                        <span class="text-2xl">💬</span>
                        No feedback submitted yet.
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="{{ asset('assets/js/card-chart/bar-chart.js') }}?v={{ filemtime(public_path('assets/js/card-chart/bar-chart.js')) }}"></script>
    <script src="{{ asset('assets/js/card-chart/donut-chart.js') }}?v={{ filemtime(public_path('assets/js/card-chart/donut-chart.js')) }}"></script>
    <style>
        .select2-container {
            width: 100% !important;
        }
        .attendedBadge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 9999px;
            background: #dcfce7;
            color: #15803d;
            padding: 3px 9px;
            font-size: 0.6875rem;
            font-weight: 600;
        }
        .dark .attendedBadge {
            background: rgba(21, 128, 61, 0.2);
            color: #4ade80;
        }
        .notAttendedText {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 9999px;
            background: #f3f4f6;
            color: #9ca3af;
            padding: 3px 9px;
            font-size: 0.6875rem;
            font-weight: 600;
        }
        .dark .notAttendedText {
            background: rgba(255, 255, 255, 0.06);
            color: #9ca3af;
        }
        .tabBtn.active {
            background: #ffffff;
            color: var(--color-sky-800, #1d4ed8);
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.10);
        }
        .dark .tabBtn.active {
            background: #374151;
            color: #ffffff;
        }
        .metaBadge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 9999px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #374151;
            padding: 3px 10px;
            font-size: 0.6875rem;
            font-weight: 600;
        }
        .statCard {
            border-radius: 1rem;
            border: 1px solid #e5e7eb;
            padding: 12px 16px;
            background: #ffffff;
        }
        .dark .statCard {
            border-color: #374151;
            background: rgba(17, 24, 39, 0.4);
        }
        .statCard .statValue {
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
        }
        .dark .statCard .statValue {
            color: #ffffff;
        }
        .statCard .statLabel {
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #6b7280;
        }
        .dark .metaBadge {
            border-color: #4b5563;
            background: rgba(17, 24, 39, 0.6);
            color: #d1d5db;
        }
        .eventInfoRow { display: flex; flex-wrap: wrap; gap: 8px; width: 100%; margin-bottom: 14px; }
        .eventStatGrid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; width: 100%; }
        @media (max-width: 640px) { .eventStatGrid { grid-template-columns: 1fr; } }
        .eventStat {
            position: relative; overflow: hidden;
            display: flex; align-items: center; gap: 14px;
            border-radius: 16px; border: 1px solid; padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .eventStat:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(0,0,0,.07); }
        .eventStat::after {
            content: ''; position: absolute; right: -28px; top: -28px; width: 96px; height: 96px;
            border-radius: 9999px; background: currentColor; opacity: .06;
        }
        .eventStatIcon {
            display: flex; align-items: center; justify-content: center;
            width: 46px; height: 46px; flex: none; border-radius: 14px; font-size: 1.3125rem;
            background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,.07);
        }
        .eventStatValue { font-size: 1.875rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; }
        .eventStatLabel { margin-top: 5px; font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; opacity: .75; }
        .eventStatPct {
            margin-left: auto; align-self: flex-start; padding: 2px 8px; border-radius: 9999px;
            font-size: 0.6875rem; font-weight: 700; background: rgba(255,255,255,.75); z-index: 1;
        }
        .eventStat--blue { background: linear-gradient(135deg, var(--color-sky-50, #eff6ff), var(--color-sky-100, #dbeafe)); border-color: var(--color-sky-200, #bfdbfe); color: var(--color-sky-800, #1d4ed8); }
        .eventStat--green { background: linear-gradient(135deg, #ecfdf5, #d1fae5); border-color: #a7f3d0; color: #047857; }
        .eventStat--amber { background: linear-gradient(135deg, #fffbeb, #fef3c7); border-color: #fde68a; color: #b45309; }
        .dark .eventStat--blue { background: color-mix(in srgb, var(--color-sky-600, #56b1f3) 14%, transparent); border-color: color-mix(in srgb, var(--color-sky-600, #56b1f3) 35%, transparent); color: var(--color-sky-300, #93c5fd); }
        .dark .eventStat--green { background: rgba(16,185,129,.14); border-color: rgba(16,185,129,.35); color: #6ee7b7; }
        .dark .eventStat--amber { background: rgba(245,158,11,.14); border-color: rgba(245,158,11,.35); color: #fcd34d; }
        .dark .eventStatIcon { background: rgba(17,24,39,.7); }
        .dark .eventStatPct { background: rgba(17,24,39,.55); }
        .eventProgressWrap { width: 100%; margin-top: 14px; }
        .eventProgressHead { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.6875rem; font-weight: 600; color: #6b7280; }
        .dark .eventProgressHead { color: #9ca3af; }
        .eventProgress { width: 100%; height: 8px; border-radius: 9999px; background: #e5e7eb; overflow: hidden; }
        .dark .eventProgress { background: #374151; }
        .eventProgressBar { height: 100%; border-radius: 9999px; background: linear-gradient(90deg, #34d399, #059669); transition: width .4s ease; }
    </style>

    <script>
        const csrfHeaders = { 'X-CSRF-TOKEN': '{{ csrf_token() }}' };

        const routeTemplates = {
            events: "{{ route('training-attendance.events') }}",
            roster: "{{ route('training-attendance.roster', ['scheduleId' => '__ID__']) }}",
            scan: "{{ route('training-attendance.scan') }}",
            attend: "{{ route('training-attendance.attend', ['registrationId' => '__ID__']) }}",
            unattend: "{{ route('training-attendance.unattend', ['registrationId' => '__ID__']) }}",
            reportFilters: "{{ route('training-attendance.report.filters') }}",
            reportSummary: "{{ route('training-attendance.report.summary') }}",
            reportEmployees: "{{ route('training-attendance.report.employees') }}",
            reportExport: "{{ route('training-attendance.report.export') }}",
            feedbackResults: "{{ route('training-attendance.feedback.results', ['scheduleId' => '__ID__']) }}",
            feedbackOpen: "{{ route('training-attendance.feedback.open', ['scheduleId' => '__ID__']) }}",
            feedbackClose: "{{ route('training-attendance.feedback.close', ['scheduleId' => '__ID__']) }}",
            feedbackExport: "{{ route('training-attendance.feedback.export', ['scheduleId' => '__ID__']) }}",
        };

        function routeUrl(key, id) {
            return routeTemplates[key].replace('__ID__', id);
        }

        function fmtDate(d) {
            if (!d) return '-';
            return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        // Local calendar date (not UTC) so this lines up with what the user
        // actually sees as "today", regardless of timezone offset.
        function todayDateStr() {
            const d = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        }

        function fmtDateTime(d) {
            if (!d) return '-';
            return new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }

        function toast(icon, title) {
            Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2500, timerProgressBar: true });
        }

        let events = [];
        let selectedEventId = null;
        let currentRoster = [];
        let activeTab = 'checkin';

        function eventLabel(e) {
            const time = `${e.start_time ?? ''}-${e.end_time ?? ''}`;
            const count = e.approved_count === 1 ? '1 registrant' : `${e.approved_count} registrants`;
            return `${e.training_name ?? '-'} · ${e.grade_name ?? ''} · ${fmtDate(e.schedule_date)} ${time} · ${count}`;
        }

        function loadEvents(preserveSelection) {
            $.get(routeTemplates.events, function (res) {
                events = res.data || [];
                const $select = $('#eventSelect');
                const prev = preserveSelection ? selectedEventId : null;

                $select.find('option:not(:first)').remove();
                events.forEach((e) => $select.append(new Option(eventLabel(e), e.id)));

                if ($select.data('select2')) {
                    $select.select2('destroy');
                }
                $select.select2({ width: '100%', minimumResultsForSearch: 0, dropdownCssClass: 'sppb-s2-dropdown' });

                if (prev && events.some((e) => String(e.id) === String(prev))) {
                    $select.val(prev).trigger('change.select2');
                    onEventChange(prev, true);
                }
            });
        }

        // Warns HR when the picked event doesn't look ready for check-in yet
        // — not a hard block, since they may still want to look at the
        // roster or test-scan ahead of time; just a heads-up.
        function checkEventReadiness(event) {
            if (!event) return;

            const eventDate = event.schedule_date.slice(0, 10);
            const today = todayDateStr();

            if (eventDate > today) {
                toast('warning', 'This event has not started yet — today is not the event date.');
            } else if (eventDate < today) {
                toast('warning', 'This event is already done — the event date has passed.');
            }

            if (event.status !== 'C') {
                toast('warning', 'Registration for this event has not been closed yet.');
            }
        }

        function renderEventMeta(event) {
            const $meta = $('#eventMeta');
            if (!event) {
                $meta.addClass('hidden').empty();
                return;
            }

            const time = `${event.start_time ?? ''}-${event.end_time ?? ''}`;
            const count = event.approved_count === 1 ? '1 registrant' : `${event.approved_count} registrants`;
            const regStatus = event.status === 'C'
                ? { icon: '🔒', text: 'Registration closed' }
                : { icon: '🟡', text: 'Registration still open' };

            const registered = event.approved_count || 0;
            const attended = Math.min(event.attended_count || 0, registered);
            const notYet = registered - attended;
            const pct = registered ? Math.round((attended / registered) * 100) : 0;

            $meta.removeClass('hidden').html(`
                <div class="eventInfoRow">
                    <span class="metaBadge">📅 ${fmtDate(event.schedule_date)}</span>
                    <span class="metaBadge">⏰ ${time}</span>
                    <span class="metaBadge">${regStatus.icon} ${regStatus.text}</span>
                </div>
                <div class="attendanceStats">
                <div class="eventStatGrid">
                    <div class="eventStat eventStat--blue">
                        <span class="eventStatIcon">👥</span>
                        <div><div class="eventStatValue">${registered}</div><div class="eventStatLabel">Total Registered</div></div>
                    </div>
                    <div class="eventStat eventStat--green">
                        <span class="eventStatIcon">✅</span>
                        <div><div class="eventStatValue">${attended}</div><div class="eventStatLabel">Total Attended</div></div>
                        <span class="eventStatPct">${pct}%</span>
                    </div>
                    <div class="eventStat eventStat--amber">
                        <span class="eventStatIcon">⏳</span>
                        <div><div class="eventStatValue">${notYet}</div><div class="eventStatLabel">Not Attend Yet</div></div>
                        <span class="eventStatPct">${registered ? 100 - pct : 0}%</span>
                    </div>
                </div>
                <div class="eventProgressWrap">
                    <div class="eventProgressHead"><span>Attendance progress</span><span>${attended} / ${registered}</span></div>
                    <div class="eventProgress"><div class="eventProgressBar" style="width:${pct}%"></div></div>
                </div>
                </div>
            `);
            toggleAttendanceStats();
        }

        // The attendance numbers are redundant on the Feedback tab, which has
        // its own response stats — keep only the date/time/status badges there.
        function toggleAttendanceStats() {
            $('#eventMeta .attendanceStats').toggleClass('hidden', activeTab === 'feedback');
        }

        // Keep the selected event's attended count in step with the roster
        // (check-ins / undo happen without re-fetching the events list).
        function syncAttendedFromRoster() {
            const event = events.find((e) => String(e.id) === String(selectedEventId));
            if (!event) return;
            event.attended_count = currentRoster.filter((r) => r.attended_at).length;
            event.approved_count = currentRoster.length;
            renderEventMeta(event);
        }

        function onEventChange(id, skipReload) {
            selectedEventId = id || null;
            const event = events.find((e) => String(e.id) === String(selectedEventId));
            checkEventReadiness(event);
            renderEventMeta(event);

            $('#noEventState').toggleClass('hidden', !!selectedEventId);
            $('#checkinArea').toggleClass('hidden', !selectedEventId);
            $('#feedbackArea').toggleClass('hidden', !selectedEventId);

            if (!selectedEventId) return;

            if (activeTab === 'checkin') focusScanInput();

            if (skipReload) return;

            if (activeTab === 'checkin') loadRoster();
            else if (activeTab === 'feedback') loadFeedback();
        }

        // select2 grabs focus back to its own control right after firing
        // 'change', so focusing #scanInput synchronously gets stolen —
        // deferring to the next tick lets that settle first.
        function focusScanInput() {
            setTimeout(() => $('#scanInput').trigger('focus'), 0);
        }

        $('#eventSelect').on('change', function () {
            onEventChange($(this).val());
        });

        $('.tabBtn').on('click', function () {
            const tab = $(this).data('tab');
            activeTab = tab;

            $('.tabBtn').removeClass('active').addClass('text-gray-500 dark:text-gray-400');
            $(this).addClass('active').removeClass('text-gray-500 dark:text-gray-400');
            $('.tab-panel').addClass('hidden');
            $('#tab-' + tab).removeClass('hidden');

            if (tab !== 'checkin' && typeof closeQrScanner === 'function') closeQrScanner();

            $('#eventPickerBlock').toggleClass('hidden', tab === 'report');
            toggleAttendanceStats();

            if (tab === 'report') {
                loadReportFilters();
                reloadReport();
                return;
            }

            if (!selectedEventId) return;
            if (tab === 'checkin') {
                loadRoster();
                focusScanInput();
            } else loadFeedback();
        });

        function renderRoster() {
            const term = $('#searchName').val().trim().toLowerCase();
            const filtered = term
                ? currentRoster.filter((r) => r.name.toLowerCase().includes(term) || r.docid.toLowerCase().includes(term))
                : currentRoster;

            const $body = $('#rosterBody').empty();
            $('#rosterEmpty').toggleClass('hidden', filtered.length > 0);

            filtered.forEach((r) => {
                const statusHtml = r.attended_at
                    ? `<span class="attendedBadge">✅ Attended</span>`
                    : `<span class="notAttendedText">⏳ Not yet</span>`;
                const timeHtml = r.attended_at ? fmtDateTime(r.attended_at) : '-';
                const lateHtml = !r.attended_at
                    ? '<span class="text-sm text-gray-400">-</span>'
                    : r.is_late_attendance
                        ? '<span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">⏰ Late</span>'
                        : '<span class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-400">✅ Not Late</span>';

                $body.append(`
                    <tr class="rosterRow cursor-pointer transition-colors hover:bg-gray-50/70 dark:hover:bg-white/[0.03]" data-id="${r.id}">
                        <td class="px-4 py-3"><span class="group/doc inline-flex min-w-[130px] items-center gap-2 rounded-md border border-blue-100 bg-blue-50 px-3 py-1 text-[0.8125rem] font-semibold leading-6 tracking-wide text-blue-700 tabular-nums dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300"><span class="text-xs opacity-80 transition-transform duration-300 group-hover/doc:scale-125 group-hover/doc:opacity-100 group-hover/doc:-rotate-6"><i class="fa-regular fa-file-lines"></i></span>${r.docid}</span></td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100">${r.name}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${r.cpny_name ?? '-'}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${r.department_name ?? '-'}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">${timeHtml}</td>
                        <td class="px-4 py-3">${statusHtml}</td>
                        <td class="px-4 py-3">${lateHtml}</td>
                    </tr>
                `);
            });
        }

        function loadRoster() {
            if (!selectedEventId) return;

            $.get(routeUrl('roster', selectedEventId), function (res) {
                currentRoster = res.data || [];
                renderRoster();
                syncAttendedFromRoster();
            });
        }

        $('#searchName').on('input', renderRoster);

        function patchRoster(updated) {
            const idx = currentRoster.findIndex((r) => String(r.id) === String(updated.id));
            if (idx !== -1) currentRoster[idx] = updated;
            renderRoster();
            syncAttendedFromRoster();
        }

        function initials(name) {
            return (name || '?')
                .trim()
                .split(/\s+/)
                .slice(0, 2)
                .map((w) => w[0]?.toUpperCase())
                .join('');
        }

        function infoRow(icon, label, value) {
            return `
                <div class="flex items-start gap-2.5 py-1.5">
                    <span class="mt-0.5 flex-none text-sm">${icon}</span>
                    <span class="flex-1 text-sm text-gray-700 dark:text-gray-300">
                        <span class="text-gray-400 dark:text-gray-500">${label}</span> ${value}
                    </span>
                </div>
            `;
        }

        function attendCardHtml(row, bannerHtml) {
            const event = events.find((e) => String(e.id) === String(selectedEventId));

            return `
                <div class="text-left">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-gray-100 text-base font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                            ${initials(row.name)}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-lg font-bold text-gray-900 dark:text-white">${row.name}</p>
                            <span class="inline-block rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[0.6875rem] text-gray-500 dark:bg-gray-700 dark:text-gray-400">${row.docid}</span>
                        </div>
                    </div>
                    <div class="mt-4 divide-y divide-gray-100 border-y border-gray-100 dark:divide-gray-700 dark:border-gray-700">
                        ${infoRow('🎓', 'Training', event?.training_name ?? '-')}
                        ${infoRow('📶', 'Level', event?.grade_name ?? '-')}
                        ${infoRow('🏢', 'Company', row.cpny_name ?? '-')}
                        ${infoRow('👥', 'Department', row.department_name ?? '-')}
                    </div>
                    ${bannerHtml || ''}
                </div>
            `;
        }

        function attendBannerHtml(text) {
            return `
                <div class="mt-3 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400">
                    <span>✅</span>
                    <span>${text}</span>
                </div>
            `;
        }

        function markAttend(row) {
            return $.ajax({
                url: routeUrl('attend', row.id),
                method: 'POST',
                headers: csrfHeaders,
            });
        }

        // Manual roster click — a deliberate click on a specific name still
        // asks for confirmation before marking attendance.
        function openAttendModal(row) {
            const already = !!row.attended_at;
            const canAttend = !already;
            const bannerHtml = already
                ? attendBannerHtml(`Attended ${fmtDateTime(row.attended_at)}${row.attended_by ? ' · by ' + row.attended_by : ''}`)
                : '';

            Swal.fire({
                title: false,
                html: attendCardHtml(row, bannerHtml),
                showCancelButton: canAttend,
                confirmButtonText: canAttend ? 'Attend' : 'Close',
                cancelButtonText: 'Cancel',
                buttonsStyling: false,
                customClass: {
                    popup: 'rounded-2xl dark:bg-gray-800',
                    confirmButton: 'rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 mx-1',
                    cancelButton: 'rounded-lg border border-gray-300 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 mx-1',
                },
            }).then((result) => {
                if (!canAttend || !result.isConfirmed) return;

                markAttend(row).done(function (res) {
                    toast(res.success ? 'success' : 'error', res.message || 'Attendance recorded');
                    if (res.success) patchRoster(res.data);
                }).fail(function (xhr) {
                    toast('error', xhr.responseJSON?.message || 'Gagal mencatat attendance');
                });
            });
        }

        // Scan flow — the scan itself is the confirmation, so a fresh match
        // is checked in immediately; this just flashes who got checked in
        // (auto-dismisses) instead of waiting on a click. A repeat scan of
        // someone already attended just shows their existing state.
        function autoAttendFromScan(row) {
            if (row.attended_at) {
                Swal.fire({
                    title: false,
                    html: attendCardHtml(row, attendBannerHtml(`Already attended ${fmtDateTime(row.attended_at)}${row.attended_by ? ' · by ' + row.attended_by : ''}`)),
                    showConfirmButton: false,
                    showCancelButton: false,
                    timer: 1800,
                    timerProgressBar: true,
                    customClass: { popup: 'rounded-2xl dark:bg-gray-800' },
                });
                return;
            }

            markAttend(row).done(function (res) {
                if (!res.success) {
                    toast('error', res.message || 'Gagal mencatat attendance');
                    return;
                }

                patchRoster(res.data);
                Swal.fire({
                    title: false,
                    html: attendCardHtml(res.data, attendBannerHtml('Checked in')),
                    showConfirmButton: false,
                    showCancelButton: false,
                    timer: 1800,
                    timerProgressBar: true,
                    customClass: { popup: 'rounded-2xl dark:bg-gray-800' },
                });
            }).fail(function (xhr) {
                toast('error', xhr.responseJSON?.message || 'Gagal mencatat attendance');
            });
        }

        $(document).on('click', '.rosterRow', function () {
            const id = $(this).data('id');
            const row = currentRoster.find((r) => String(r.id) === String(id));
            if (row) openAttendModal(row);
        });

        function handleScannedCode(code) {
            code = (code || '').trim();
            if (!code || !selectedEventId) return;

            console.log('[scan] raw code captured:', JSON.stringify(code));

            $.ajax({
                url: routeTemplates.scan,
                method: 'POST',
                headers: csrfHeaders,
                data: { schedule_id: selectedEventId, code },
                success: function (res) {
                    if (res.success) {
                        patchRoster(res.data);
                        autoAttendFromScan(res.data);
                    }
                },
                error: function (xhr) {
                    toast('error', xhr.responseJSON?.message || 'Barcode tidak dikenali');
                },
            });
        }

        function submitScanCode() {
            const code = $('#scanInput').val();
            $('#scanInput').val('');
            handleScannedCode(code);
        }

        // Camera-based QR/barcode scanning — same handleScannedCode() path as
        // a physical scanner or manual paste, just fed by a decoded video
        // frame instead of a keyboard event.
        let qrCamera = null;
        let qrCameraBusy = false;

        function openQrScanner() {
            if (typeof Html5Qrcode === 'undefined') {
                toast('error', 'Camera scanner gagal dimuat — cek koneksi internet');
                return;
            }

            $('#qrScannerModal').removeClass('hidden');
            qrCameraBusy = false;
            qrCamera = new Html5Qrcode('qrReader');

            const config = { fps: 10, qrbox: { width: 250, height: 250 } };
            const onDecoded = function (decodedText) {
                if (qrCameraBusy) return;
                qrCameraBusy = true;
                closeQrScanner();
                handleScannedCode(decodedText);
            };
            const onFrame = function () { /* per-frame miss, ignore */ };

            // Asking for facingMode:'environment' outright fails on most
            // laptop/desktop webcams (no rear camera exists to satisfy it),
            // which silently prevented the camera from ever opening there —
            // so enumerate real cameras and pick one instead of assuming.
            Html5Qrcode.getCameras().then(function (cameras) {
                if (!cameras || !cameras.length) {
                    toast('error', 'Tidak ada kamera yang terdeteksi di perangkat ini');
                    closeQrScanner();
                    return;
                }

                const backCamera = cameras.find((c) => /back|rear|environment/i.test(c.label));
                const cameraId = (backCamera || cameras[cameras.length - 1]).id;

                qrCamera.start(cameraId, config, onDecoded, onFrame).catch(function (err) {
                    toast('error', 'Tidak bisa mengakses kamera: ' + err);
                    closeQrScanner();
                });
            }).catch(function (err) {
                toast('error', 'Tidak bisa mengakses kamera (izin ditolak?): ' + err);
                closeQrScanner();
            });
        }

        function closeQrScanner() {
            $('#qrScannerModal').addClass('hidden');
            if (qrCamera) {
                const camera = qrCamera;
                qrCamera = null;
                camera.stop().then(function () { camera.clear(); }).catch(function () {});
            }
        }

        $('#openQrScannerBtn').on('click', openQrScanner);
        $('#closeQrScannerBtn').on('click', closeQrScanner);

        // Multi-line payloads (a vCard QR has \r\n between every field) make
        // a hardware scanner send Enter keystrokes *inside* the scan, not
        // just at the end — treating every Enter as "submit now" was
        // cutting scans off after the first line (e.g. just "BEGIN:VCARD").
        // Debouncing on quiet-time instead lets the whole burst land first;
        // #scanInput is a <textarea> so those in-between Enters just become
        // newlines in the value rather than triggering anything.
        let scanDebounceTimer = null;

        $('#scanInput').on('input', function () {
            clearTimeout(scanDebounceTimer);
            scanDebounceTimer = setTimeout(function () {
                if ($('#scanInput').val().trim()) submitScanCode();
            }, 150);
        });

        $('#scanSubmitBtn').on('click', function () {
            clearTimeout(scanDebounceTimer);
            submitScanCode();
        });

        function escAttr(s) {
            return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function feedbackChartCardHtml(q, chartType, config, gradient) {
            return `
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:shadow-lg dark:border-slate-700/60 dark:bg-slate-900">
                    <div class="absolute inset-x-0 top-0 h-0.75" style="background:linear-gradient(to right,${gradient[0]},${gradient[1]})"></div>
                    <div class="px-5 pt-5 pb-1">
                        <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Question ${q.question_order}</p>
                        <h3 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white">${escAttr(q.question_text)}</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">${q.question_type === 'Rating' ? `Average: <strong>${q.average ?? '-'}</strong> · ` : ''}${q.response_count} response${q.response_count === 1 ? '' : 's'}</p>
                    </div>
                    <div class="px-2 pb-3 pt-1">
                        <div data-chart-type="${chartType}" data-config="${escAttr(JSON.stringify(config))}"></div>
                    </div>
                </div>
            `;
        }

        function feedbackNoResponseCardHtml(q, gradient) {
            return `
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900">
                    <div class="absolute inset-x-0 top-0 h-0.75" style="background:linear-gradient(to right,${gradient[0]},${gradient[1]})"></div>
                    <div class="px-5 py-5">
                        <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Question ${q.question_order}</p>
                        <h3 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white">${escAttr(q.question_text)}</h3>
                        <p class="mt-3 text-xs text-slate-400 dark:text-slate-500">No responses yet.</p>
                    </div>
                </div>
            `;
        }

        function feedbackQuestionCardHtml(q) {
            if (q.question_type === 'Rating') {
                const dist = q.distribution || {};
                const keys = Object.keys(dist).sort((a, b) => Number(a) - Number(b));
                if (!keys.length) return feedbackNoResponseCardHtml(q, ['var(--color-sky-600, #56b1f3)', 'var(--color-sky-700, #3193da)']);

                return feedbackChartCardHtml(q, 'donut', {
                    series: keys.map((k) => dist[k]),
                    labels: keys,
                    height: 220,
                    color: 'violet',
                    legendPosition: 'bottom',
                }, ['var(--color-sky-600, #56b1f3)', 'var(--color-sky-700, #3193da)']);
            }

            if (q.question_type === 'Single Choice') {
                const dist = q.distribution || {};
                const keys = Object.keys(dist).sort();
                if (!keys.length) return feedbackNoResponseCardHtml(q, ['#10B981', '#0D9488']);

                return feedbackChartCardHtml(q, 'donut', {
                    series: keys.map((k) => dist[k]),
                    labels: keys,
                    height: 220,
                    color: 'green',
                    legendPosition: 'bottom',
                }, ['#10B981', '#0D9488']);
            }

            const answers = q.answers || [];
            const alpineData = `{
                answers: ${JSON.stringify(answers)},
                page: 1,
                perPage: 5,
                get totalPages() { return Math.max(1, Math.ceil(this.answers.length / this.perPage)); },
                get pageItems() { return this.answers.slice((this.page - 1) * this.perPage, this.page * this.perPage); },
            }`;

            return `
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700/60 dark:bg-slate-900" x-data="${escAttr(alpineData)}">
                    <div class="absolute inset-x-0 top-0 h-0.75" style="background:linear-gradient(to right,#F59E0B,#D97706)"></div>
                    <div class="px-5 pt-5 pb-1">
                        <p class="text-[0.625rem] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Question ${q.question_order}</p>
                        <h3 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white">${escAttr(q.question_text)}</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">${q.response_count} response${q.response_count === 1 ? '' : 's'}</p>
                    </div>
                    <div class="px-5 pb-2 pt-1">
                        <table class="w-full border-collapse">
                            <tbody>
                                <template x-for="a in pageItems" :key="a.name + a.text">
                                    <tr class="border-t border-slate-100 dark:border-slate-800">
                                        <td class="py-2 pr-3 align-top text-xs font-semibold text-slate-600 dark:text-slate-300" x-text="a.name"></td>
                                        <td class="py-2 text-xs text-slate-700 dark:text-slate-200" x-text="a.text"></td>
                                    </tr>
                                </template>
                                <tr x-show="!answers.length"><td class="py-2 text-xs text-slate-400 dark:text-slate-500" colspan="2">No responses yet.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-5 py-2.5 dark:border-slate-800" x-show="totalPages > 1">
                        <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800" @click="page = Math.max(1, page - 1)" :disabled="page === 1">‹ Prev</button>
                        <span class="text-xs text-slate-500 dark:text-slate-400" x-text="\`Page \${page} of \${totalPages}\`"></span>
                        <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800" @click="page = Math.min(totalPages, page + 1)" :disabled="page === totalPages">Next ›</button>
                    </div>
                </div>
            `;
        }

        let feedbackAttendees = [];

        // Clicking a stat card lists the people behind that number.
        const fbTone = {
            all: { text: 'text-sky-700 dark:text-sky-300', soft: 'bg-sky-50 dark:bg-sky-500/10', icon: '🎓' },
            filled: { text: 'text-emerald-700 dark:text-emerald-300', soft: 'bg-emerald-50 dark:bg-emerald-500/10', icon: '📝' },
            notfilled: { text: 'text-amber-700 dark:text-amber-300', soft: 'bg-amber-50 dark:bg-amber-500/10', icon: '⏳' },
        };

        function closeFeedbackListModal() { $('#feedbackListModal').remove(); $(document).off('keydown.fbList'); }

        $(document).on('click', '[data-fb-list]', function () {
            const kind = $(this).data('fb-list');
            const titles = { all: 'Total Attended', filled: 'Filled Feedback', notfilled: 'Not Filled Yet' };
            const rows = feedbackAttendees.filter((a) => kind === 'all' || (kind === 'filled' ? a.filled : !a.filled));
            const esc = (s) => $('<div>').text(s ?? '').html();
            const tone = fbTone[kind];
            const initials = (n) => (n || '?').trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
            const badge = (a) => kind !== 'all' ? '' : (a.filled
                ? '<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[0.6875rem] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">Filled</span>'
                : '<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[0.6875rem] font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">Not yet</span>');

            const list = rows.length
                ? rows.map((a) => `
                    <li class="flex items-center gap-4 px-6 py-3">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full text-sm font-bold ${tone.soft} ${tone.text}">${esc(initials(a.name))}</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[0.9375rem] font-semibold text-gray-900 dark:text-white">${esc(a.name)}</div>
                            <div class="truncate text-xs text-gray-400">${[a.name !== a.username ? esc(a.username) : '', esc(a.department || '')].filter(Boolean).join(' · ')}</div>
                        </div>
                        ${badge(a)}
                    </li>`).join('')
                : '<li class="px-5 py-10 text-center text-sm text-gray-400">No one in this list.</li>';

            closeFeedbackListModal();
            $('body').append(`
                <div id="feedbackListModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
                    <div class="relative flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                        <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-3 dark:border-gray-700">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg text-sm ${tone.soft}">${tone.icon}</span>
                                <h2 class="text-sm font-bold text-gray-900 dark:text-white">${titles[kind]}</h2>
                                <span class="rounded-full px-2 py-0.5 text-xs font-bold ${tone.soft} ${tone.text}">${rows.length}</span>
                            </div>
                            <button type="button" data-fb-close class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                        <ul class="divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700/60">${list}</ul>
                    </div>
                </div>`);
            $('#feedbackListModal').on('click', function (e) { if (e.target === this || $(e.target).closest('[data-fb-close]').length) closeFeedbackListModal(); });
            $(document).on('keydown.fbList', function (e) { if (e.key === 'Escape') closeFeedbackListModal(); });
        });

        function loadFeedback() {
            if (!selectedEventId) return;

            $.get(routeUrl('feedbackResults', selectedEventId), function (res) {
                const isOpen = !!res.is_open;
                const canManage = !!res.can_manage;

                $('#openFeedbackBtn').toggleClass('hidden', !canManage || isOpen);
                $('#closeFeedbackBtn').toggleClass('hidden', !canManage || !isOpen);

                let statusText = 'Feedback has never been opened for this event.';
                let icon = '⚪';
                let bannerClasses = 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/40';
                let iconClasses = 'bg-gray-200 dark:bg-gray-700';

                if (res.opened_at && isOpen) {
                    statusText = `Feedback is OPEN (opened ${fmtDateTime(res.opened_at)} by ${res.opened_by ?? '-'})`;
                    icon = '🟢';
                    bannerClasses = 'border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900/20';
                    iconClasses = 'bg-emerald-100 dark:bg-emerald-800/40';
                } else if (res.opened_at && !isOpen) {
                    statusText = `Feedback is CLOSED (closed ${fmtDateTime(res.closed_at)})`;
                    icon = '🔴';
                    bannerClasses = 'border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-900/20';
                    iconClasses = 'bg-red-100 dark:bg-red-800/40';
                }

                $('#feedbackStatusBanner').attr('class', `flex flex-wrap items-center justify-between gap-3 rounded-2xl border p-4 ${bannerClasses}`);
                $('#feedbackStatusIcon').attr('class', `flex h-8 w-8 flex-none items-center justify-center rounded-full text-sm ${iconClasses}`).text(icon);
                $('#feedbackStatusText').text(statusText);

                const attendedTotal = res.attended_count || 0;
                const filled = res.respondent_count || 0;
                const notFilled = Math.max(attendedTotal - filled, 0);
                const filledPct = attendedTotal ? Math.min(Math.round((filled / attendedTotal) * 100), 100) : 0;

                $('#feedbackStats').html(`
                    <div class="eventStatGrid">
                        <div class="eventStat eventStat--blue cursor-pointer" data-fb-list="all" title="Click to see the list">
                            <span class="eventStatIcon">🎓</span>
                            <div><div class="eventStatValue">${attendedTotal}</div><div class="eventStatLabel">Total Attended</div></div>
                        </div>
                        <div class="eventStat eventStat--green cursor-pointer" data-fb-list="filled" title="Click to see the list">
                            <span class="eventStatIcon">📝</span>
                            <div><div class="eventStatValue">${filled}</div><div class="eventStatLabel">Filled Feedback</div></div>
                            <span class="eventStatPct">${filledPct}%</span>
                        </div>
                        <div class="eventStat eventStat--amber cursor-pointer" data-fb-list="notfilled" title="Click to see the list">
                            <span class="eventStatIcon">⏳</span>
                            <div><div class="eventStatValue">${notFilled}</div><div class="eventStatLabel">Not Filled Yet</div></div>
                            <span class="eventStatPct">${attendedTotal ? 100 - filledPct : 0}%</span>
                        </div>
                    </div>
                    <div class="eventProgressWrap">
                        <div class="eventProgressHead"><span>Feedback response rate</span><span>${filled} / ${attendedTotal}</span></div>
                        <div class="eventProgress"><div class="eventProgressBar" style="width:${filledPct}%"></div></div>
                    </div>
                `);

                feedbackAttendees = res.attendees || [];
                $('#exportFeedbackBtn').attr('href', routeUrl('feedbackExport', selectedEventId));

                const questions = res.questions || [];
                $('#feedbackEmpty').toggleClass('hidden', questions.length > 0);

                // Rating/Single Choice render as compact donut cards and share
                // one row-friendly grid; Long Text answer lists need the wider
                // 2-col grid below to stay readable.
                const chartQuestions = questions.filter((q) => q.question_type === 'Rating' || q.question_type === 'Single Choice');
                const textQuestions = questions.filter((q) => q.question_type !== 'Rating' && q.question_type !== 'Single Choice');

                $('#feedbackChartQuestions').html(chartQuestions.map(feedbackQuestionCardHtml).join(''));
                $('#feedbackQuestions').html(textQuestions.map(feedbackQuestionCardHtml).join(''));

                document.querySelectorAll('#feedbackChartQuestions [data-chart-type="bar"], #feedbackQuestions [data-chart-type="bar"]').forEach(window.CardChart.initBar);
                document.querySelectorAll('#feedbackChartQuestions [data-chart-type="donut"], #feedbackQuestions [data-chart-type="donut"]').forEach(window.CardChart.initDonut);
            });
        }

        $('#openFeedbackBtn').on('click', function () {
            if (!selectedEventId) return;

            Swal.fire({
                title: 'Open feedback for this event?',
                text: 'Attendees will be able to submit their training feedback.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Open',
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: routeUrl('feedbackOpen', selectedEventId),
                    method: 'POST',
                    headers: csrfHeaders,
                    success: function (res) {
                        toast(res.success ? 'success' : 'error', res.message);
                        if (res.success) loadFeedback();
                    },
                    error: function (xhr) {
                        toast('error', xhr.responseJSON?.message || 'Gagal membuka feedback');
                    },
                });
            });
        });

        $('#closeFeedbackBtn').on('click', function () {
            if (!selectedEventId) return;

            Swal.fire({
                title: 'Close feedback for this event?',
                text: 'Attendees will no longer be able to submit or edit their feedback.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Close',
                confirmButtonColor: '#dc2626',
            }).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: routeUrl('feedbackClose', selectedEventId),
                    method: 'POST',
                    headers: csrfHeaders,
                    success: function (res) {
                        toast(res.success ? 'success' : 'error', res.message);
                        if (res.success) loadFeedback();
                    },
                    error: function (xhr) {
                        toast('error', xhr.responseJSON?.message || 'Gagal menutup feedback');
                    },
                });
            });
        });

        let reportFiltersLoaded = false;
        let reportEmployeeRows = [];

        function reportFilterParams() {
            return {
                date_from: $('#reportDateFrom').val(),
                date_to: $('#reportDateTo').val(),
                training_id: $('#reportTrainingSelect').val(),
                cpny_id: $('#reportCompanySelect').val(),
                department_id: $('#reportDepartmentSelect').val(),
            };
        }

        function loadReportFilters() {
            if (reportFiltersLoaded) return;
            reportFiltersLoaded = true;

            $.get(routeTemplates.reportFilters, function (res) {
                const $training = $('#reportTrainingSelect');
                (res.trainings || []).forEach((t) => $training.append(new Option(t.name, t.id)));

                const $cpny = $('#reportCompanySelect');
                (res.companies || []).forEach((c) => $cpny.append(new Option(c.name, c.id)));

                const $dept = $('#reportDepartmentSelect');
                (res.departments || []).forEach((d) => $dept.append(new Option(d.name, d.id)));

                $('.reportSelect2').select2({ width: '100%', minimumResultsForSearch: 0, dropdownCssClass: 'sppb-s2-dropdown' });
            });
        }

        function renderReportStats(stats) {
            $('#reportStats').html(`
                <div class="statCard">
                    <p class="statLabel">🗓️ Total Schedule</p>
                    <p class="statValue">${stats.total_schedule}</p>
                </div>
                <div class="statCard">
                    <p class="statLabel">✅ Total Attendance</p>
                    <p class="statValue text-emerald-600 dark:text-emerald-400">${stats.total_attendance}</p>
                </div>
            `);
        }

        function renderReportBreakdownChart(containerId, emptyId, rows) {
            const $container = $('#' + containerId).empty();
            $('#' + emptyId).toggleClass('hidden', rows.length > 0);
            if (!rows.length) return;

            const config = {
                series: [{ name: 'Attendance', data: rows.map((r) => r.count) }],
                categories: rows.map((r) => r.name),
                height: Math.max(160, rows.length * 34),
                color: 'blue',
                showLegend: false,
            };

            const $chart = $('<div>').attr('data-chart-type', 'bar').attr('data-config', JSON.stringify(config));
            $container.append($chart);
            window.CardChart.initBar($chart[0]);
        }

        let reportCompanyRows = [];
        let reportDepartmentRows = [];

        function loadReportSummary() {
            $.get(routeTemplates.reportSummary, reportFilterParams(), function (res) {
                renderReportStats(res);

                reportCompanyRows = res.by_company || [];
                reportDepartmentRows = res.by_department || [];

                // Charts only render into a visible container (ApexCharts sizes
                // itself off the container's width, which is 0 while hidden) —
                // panels start collapsed, so just cache the rows here and let
                // the toggle handler render whichever one gets opened.
                if (!$('#reportCompanyBody').hasClass('hidden')) {
                    renderReportBreakdownChart('reportCompanyChart', 'reportCompanyEmpty', reportCompanyRows);
                }
                if (!$('#reportDepartmentBody').hasClass('hidden')) {
                    renderReportBreakdownChart('reportDepartmentChart', 'reportDepartmentEmpty', reportDepartmentRows);
                }
            });
        }

        $(document).on('click', '.reportToggleBtn', function () {
            const targetId = $(this).data('target');
            const $body = $('#' + targetId);
            const expanding = $body.hasClass('hidden');

            $body.toggleClass('hidden', !expanding);
            $(this).find('.reportToggleIcon').toggleClass('rotate-180', expanding);

            if (!expanding) return;

            if (targetId === 'reportCompanyBody') {
                renderReportBreakdownChart('reportCompanyChart', 'reportCompanyEmpty', reportCompanyRows);
            } else if (targetId === 'reportDepartmentBody') {
                renderReportBreakdownChart('reportDepartmentChart', 'reportDepartmentEmpty', reportDepartmentRows);
            }
        });

        function reportTrainingRowHtml(t) {
            return `
                <div class="flex items-center justify-between gap-3 py-2.5 border-b border-gray-100 last:border-0 dark:border-gray-700">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-indigo-50 text-sm dark:bg-indigo-900/30">🎓</span>
                        <span class="truncate text-sm font-medium text-gray-700 dark:text-gray-200">${escAttr(t.training_name)}</span>
                    </div>
                    <div class="flex flex-none items-center gap-2">
                        <span class="metaBadge">📅 ${fmtDate(t.schedule_date)}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-500">⭐ ${t.stars}</span>
                    </div>
                </div>
            `;
        }

        function reportEmployeeModalHtml(row) {
            const trainings = row.trainings || [];
            const items = trainings.map(reportTrainingRowHtml).join('')
                || '<p class="py-6 text-center text-xs text-gray-400 dark:text-gray-500">No trainings recorded.</p>';

            return `
                <div class="text-left">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-indigo-100 text-base font-bold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                            ${initials(row.name)}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-lg font-bold text-gray-900 dark:text-white">${row.name}</p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span class="inline-block rounded bg-gray-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold text-gray-500 dark:bg-gray-700 dark:text-gray-400">${trainings.length} training${trainings.length === 1 ? '' : 's'} attended</span>
                                <span class="inline-flex items-center gap-1 rounded bg-amber-50 px-1.5 py-0.5 text-[0.6875rem] font-semibold text-amber-600 dark:bg-amber-900/30 dark:text-amber-400">⭐ ${row.total_stars} total</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 max-h-72 divide-y divide-gray-100 overflow-y-auto border-y border-gray-100 pr-1 dark:divide-gray-700 dark:border-gray-700">
                        ${items}
                    </div>
                </div>
            `;
        }

        let reportEmployeePage = 1;
        let reportEmployeePerPage = 10;

        function renderReportEmployees() {
            const total = reportEmployeeRows.length;
            const totalPages = Math.max(1, Math.ceil(total / reportEmployeePerPage));
            if (reportEmployeePage > totalPages) reportEmployeePage = totalPages;

            const start = (reportEmployeePage - 1) * reportEmployeePerPage;
            const pageRows = reportEmployeeRows.slice(start, start + reportEmployeePerPage);

            const $body = $('#reportEmployeeBody').empty();
            $('#reportEmployeeEmpty').toggleClass('hidden', total > 0);
            $('#reportEmployeePagination').toggleClass('hidden', total === 0);

            pageRows.forEach((r) => {
                $body.append(`
                    <tr class="reportEmployeeRow cursor-pointer transition-colors hover:bg-gray-50/70 dark:hover:bg-white/[0.03]" data-username="${r.username}">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${r.npk ?? '-'}</td>
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100">${r.name}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${r.cpny_name ?? '-'}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">${r.department_name ?? '-'}</td>
                        <td class="px-4 py-3"><span class="metaBadge">🎓 ${r.sessions_count}</span></td>
                        <td class="px-4 py-3"><span class="inline-flex items-center gap-1 text-sm font-semibold text-amber-500">⭐ ${r.total_stars}</span></td>
                        <td class="px-4 py-3 text-right text-xs font-semibold text-indigo-600 dark:text-indigo-400">View list →</td>
                    </tr>
                `);
            });

            if (!total) return;

            $('#reportEmployeePageInfo').text(`Showing ${start + 1} to ${Math.min(start + reportEmployeePerPage, total)} of ${total} entries`);
            $('#reportEmployeePrevBtn').prop('disabled', reportEmployeePage === 1);
            $('#reportEmployeeNextBtn').prop('disabled', reportEmployeePage === totalPages);
        }

        function loadReportEmployees() {
            const params = Object.assign({}, reportFilterParams(), { search: $('#reportSearch').val().trim() });

            $('#reportExportBtn').attr('href', routeTemplates.reportExport + '?' + $.param(params));

            $.get(routeTemplates.reportEmployees, params, function (res) {
                reportEmployeeRows = res.data || [];
                reportEmployeePage = 1;
                renderReportEmployees();
            });
        }

        $('#reportPerPage').on('change', function () {
            reportEmployeePerPage = parseInt($(this).val(), 10) || 10;
            reportEmployeePage = 1;
            renderReportEmployees();
        });

        $('#reportEmployeePrevBtn').on('click', function () {
            if (reportEmployeePage <= 1) return;
            reportEmployeePage--;
            renderReportEmployees();
        });

        $('#reportEmployeeNextBtn').on('click', function () {
            const totalPages = Math.max(1, Math.ceil(reportEmployeeRows.length / reportEmployeePerPage));
            if (reportEmployeePage >= totalPages) return;
            reportEmployeePage++;
            renderReportEmployees();
        });

        function reloadReport() {
            loadReportSummary();
            loadReportEmployees();
        }

        $(document).on('click', '.reportEmployeeRow', function () {
            const username = $(this).data('username');
            const row = reportEmployeeRows.find((r) => String(r.username) === String(username));
            if (!row) return;

            Swal.fire({
                title: false,
                html: reportEmployeeModalHtml(row),
                confirmButtonText: 'Close',
                showCancelButton: false,
                buttonsStyling: false,
                customClass: {
                    popup: 'rounded-2xl dark:bg-gray-800',
                    confirmButton: 'rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 mx-1',
                },
            });
        });

        let reportSearchDebounce = null;
        $('#reportSearch').on('input', function () {
            clearTimeout(reportSearchDebounce);
            reportSearchDebounce = setTimeout(loadReportEmployees, 300);
        });

        $('#reportDateFrom, #reportDateTo, #reportTrainingSelect, #reportCompanySelect, #reportDepartmentSelect').on('change', reloadReport);

        $('#reportDateFrom').val(`${new Date().getFullYear()}-01-01`);
        $('#reportDateTo').val(todayDateStr());

        loadEvents(false);
    </script>
    <style>
        /* ---- shared look: 40px blue Select2, flat event cards (no gradients) ---- */
        .statCard { border-radius: 0.75rem; border-color: #f1f5f9; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); }
        .eventStat { border-radius: 0.75rem; }
        .eventStat--blue { background: var(--color-sky-50, #eff6ff); border-color: var(--color-sky-200, #bfdbfe); }
        .eventStat--green { background: #f0fdf4; border-color: #bbf7d0; }
        .eventStat--amber { background: #fffbeb; border-color: #fde68a; }
        .eventProgressBar { background: #22c55e; }
    </style>
</x-app-layout>
