<x-app-layout>
    <x-slot name="header">
        <h2 class="text-base font-semibold leading-tight text-gray-800 dark:text-gray-200">
            {{ __('Profile') }}
        </h2>
    </x-slot>

        <div class="mx-auto max-w-9xl space-y-6 p-4 sm:p-6 lg:p-8">

            <!-- Profile -->
            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div
                    class="flex flex-col gap-4 border-b border-blue-100 bg-blue-50 p-6 dark:border-blue-500/20 dark:bg-blue-500/10 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-4">
                        <div class="relative shrink-0">
                            <div class="bg-linear-to-br rounded-full from-blue-500 via-indigo-500 to-purple-500 p-0.75 shadow-sm">
                                <img id="profilePhotoPreview"
                                    class="h-16 w-16 rounded-full border-2 border-white object-cover dark:border-gray-800"
                                    src="{{ Auth::user()->profile_photo_url }}" alt="User avatar">
                            </div>
                            <button type="button" id="btnChangePhoto"
                                class="bg-linear-to-br absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white from-blue-600 to-indigo-600 text-white shadow transition hover:scale-110 dark:border-gray-800"
                                title="Change photo">
                                <i class="fa-solid fa-camera text-[10px]"></i>
                            </button>
                            <input type="file" id="profilePhotoInput" name="photo"
                                accept="image/png,image/jpeg,image/webp" class="hidden">
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                                    {{ Auth::user()->name }}</h3>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-semibold text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20">
                                    <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                    Employee</span>
                            </div>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                NPK {{ $talenta->npk ?? '-' }} &middot; {{ Auth::user()->email }}</p>
                            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                {{ $originCpnyName ?? '-' }} &middot; {{ $originDepartmentName ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Inside the My Page app (?embed=1) install/logout live in the app bar instead --}}
                    @if (!request()->boolean("embed") && auth()->user()->isPrimaryAdmin() && strtoupper(trim((string) auth()->user()->group_cpny_id)) === 'JKT')
                    <button type="button" id="btnAddHomeScreen"
                        class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-full bg-blue-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-blue-800 hover:shadow-md sm:self-center">
                        <i class="fa-solid fa-mobile-screen-button text-[11px]"></i>
                        Add to Home Screen
                    </button>
                    @endif
                </div>

                <div
                    class="grid grid-cols-1 divide-y divide-gray-100 dark:divide-gray-700 sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                <i class="fa-solid fa-key text-xs"></i>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-gray-800 dark:text-gray-100">Password</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Change your account password</p>
                            </div>
                        </div>
                        <button type="button" id="btnChangePassword"
                            class="bg-linear-to-r inline-flex items-center gap-2 rounded-full from-blue-600 to-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-blue-500/30 transition hover:-translate-y-0.5 hover:shadow-md hover:shadow-blue-500/40">
                            <i class="fa-solid fa-key text-[10px]"></i>
                            Change Password
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                                <i class="fa-solid fa-sliders text-xs"></i>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-gray-800 dark:text-gray-100">My Preferences</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ request()->boolean('embed') ? 'Appearance and theme color' : 'Appearance, theme color and notification panel' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" id="btnPreferences"
                            class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-blue-700 hover:shadow-md">
                            <i class="fa-solid fa-sliders text-[10px]"></i>
                            Set Preferences
                        </button>
                    </div>
                </div>
            </div>

            <!-- My Trainings & Stars -->
            <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <span
                            class="bg-linear-to-br flex h-8 w-8 items-center justify-center rounded-lg from-amber-500 to-orange-500 text-white shadow-sm shadow-amber-500/30">
                            <i class="fa-solid fa-star text-xs"></i>
                        </span>
                        <div>
                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">My Trainings & Stars</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Earned by attending trainings on time
                                and submitting feedback before it closes</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="myStarsTotalBadge"
                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-sm font-bold text-amber-600 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-400/20">
                            ⭐ -
                        </span>
                        <button type="button" id="btnShowMyStars"
                            class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">
                            <span
                                class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
                                <i class="fa-solid fa-list text-[9px]"></i>
                            </span>
                            View Trainings
                        </button>
                    </div>
                </div>
            </div>

            <!-- Company Access -->
            @php
                $tagPalette = [
                    'bg-blue-50 text-blue-700 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20',
                    'bg-purple-50 text-purple-700 ring-purple-600/15 dark:bg-purple-500/10 dark:text-purple-300 dark:ring-purple-400/20',
                    'bg-pink-50 text-pink-700 ring-pink-600/15 dark:bg-pink-500/10 dark:text-pink-300 dark:ring-pink-400/20',
                    'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
                    'bg-teal-50 text-teal-700 ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20',
                    'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
                    'bg-indigo-50 text-indigo-700 ring-indigo-600/15 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-400/20',
                    'bg-rose-50 text-rose-700 ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/20',
                ];
                $tagClass = fn (string $label) => $tagPalette[crc32(trim($label)) % count($tagPalette)];
            @endphp
            <div class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                    <span
                        class="bg-linear-to-br flex h-8 w-8 items-center justify-center rounded-lg from-blue-600 to-indigo-500 text-white shadow-sm shadow-blue-500/30">
                        <i class="fa-solid fa-building text-xs"></i>
                    </span>
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Company Access</h4>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-4 sm:items-center sm:gap-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Company</p>
                        <div class="flex flex-wrap gap-1.5 sm:col-span-3">
                            @foreach (explode(',', $talenta->cpny_id) as $c)
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset transition hover:scale-105 {{ $tagClass($c) }}">{{ trim($c) }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-4 sm:items-center sm:gap-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Department</p>
                        <p
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-800 dark:text-gray-100 sm:col-span-3">
                            <i class="fa-solid fa-sitemap text-[11px] text-indigo-500"></i>
                            {{ $talenta->department_id }}
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-4 sm:items-start sm:gap-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Business Unit</p>
                        <div class="flex flex-wrap gap-1.5 sm:col-span-3">
                            @foreach (explode(',', $talenta->business_unit_id) as $bu)
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset transition hover:scale-105 {{ $tagClass($bu) }}">{{ trim($bu) }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>

    <div id="changePasswordModal"
        class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                <div>
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100">Change Password</h2>
                    <p class="text-xs text-gray-400">Keep your account secure</p>
                </div>
                <button type="button" id="btnCloseModal"
                    class="flex h-8 w-8 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="changePasswordForm" class="px-6 py-5">
                @csrf
                <div class="mb-4">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Current
                        Password</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-lock pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="password" name="current_password"
                            class="w-full rounded-md border border-gray-300 py-2 pl-9 pr-9 text-sm transition focus:border-blue-500 focus:ring focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                            required>
                        <button type="button"
                            class="togglePassword absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">New
                        Password</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-lock pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="password" name="password"
                            class="w-full rounded-md border border-gray-300 py-2 pl-9 pr-9 text-sm transition focus:border-blue-500 focus:ring focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                            required>
                        <button type="button"
                            class="togglePassword absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-5">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Confirm
                        New Password</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-lock pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="password" name="password_confirmation"
                            class="w-full rounded-md border border-gray-300 py-2 pl-9 pr-9 text-sm transition focus:border-blue-500 focus:ring focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                            required>
                        <button type="button"
                            class="togglePassword absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-700">
                    <button type="button" id="btnCancel"
                        class="rounded-md bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Cancel</button>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                        <i class="fa-solid fa-check text-xs"></i>
                        Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- My Preferences popup (closes only with Cancel or X) -->
    @php
        // fixed colors for the little previews, so a "Light" preview stays light in dark mode: page, surface, line
        $miniColors = ['light' => ['#f3f4f6', '#ffffff', '#d1d5db'], 'dark' => ['#111827', '#1f2937', '#4b5563']];
        $prefCard = 'group flex flex-col gap-2 rounded-xl border border-gray-200 p-1.5 text-left transition hover:border-gray-300 aria-checked:border-blue-600 aria-checked:ring-1 aria-checked:ring-blue-600 dark:border-gray-700 dark:hover:border-gray-600 dark:aria-checked:border-blue-400 dark:aria-checked:ring-blue-400';
        $prefCardName = 'flex items-center justify-between gap-1 px-1 text-xs font-medium text-gray-600 group-aria-checked:font-semibold group-aria-checked:text-gray-900 dark:text-gray-300 dark:group-aria-checked:text-white';
        $prefTick = 'fa-solid fa-circle-check invisible text-sm text-blue-600 group-aria-checked:visible dark:text-blue-400';
    @endphp
    <div id="preferenceModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="preferenceTitle"
            class="flex max-h-full w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
            <div class="flex items-start justify-between gap-3 px-6 pb-1 pt-5">
                <div>
                    <h2 id="preferenceTitle" class="text-lg font-semibold text-gray-900 dark:text-white">My Preferences</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Changes preview here and apply after you save</p>
                </div>
                <button type="button" aria-label="Close"
                    class="btnClosePreference -mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-6 overflow-y-auto px-6 py-5">
                <section>
                    <h3 class="mb-2.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Appearance</h3>
                    <div id="themeChoice" role="radiogroup" aria-label="Appearance" class="grid grid-cols-3 gap-3">
                        @foreach (['light' => 'Light', 'dark' => 'Dark', 'system' => 'Device'] as $val => $label)
                            <button type="button" role="radio" data-theme="{{ $val }}" data-label="{{ $label }}"
                                class="{{ $prefCard }}">
                                <span class="flex h-16 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700"
                                    aria-hidden="true">
                                    {{-- "Device" shows half light, half dark --}}
                                    @foreach ($val === 'system' ? ['light', 'dark'] : [$val] as $tone)
                                        @php [$page, $surface, $line] = $miniColors[$tone]; @endphp
                                        <span class="flex flex-1 flex-col gap-1 p-1.5" style="background:{{ $page }}">
                                            <span class="h-1.5 shrink-0 rounded-full" style="background:{{ $surface }}"></span>
                                            <span class="flex flex-1 flex-col justify-center gap-1 rounded p-1.5"
                                                style="background:{{ $surface }}">
                                                <span class="h-1.5 w-1/2 rounded-full" style="background:var(--color-sky-600)"></span>
                                                <span class="h-1 w-full rounded-full" style="background:{{ $line }}"></span>
                                                <span class="h-1 w-3/4 rounded-full" style="background:{{ $line }}"></span>
                                            </span>
                                        </span>
                                    @endforeach
                                </span>
                                <span class="{{ $prefCardName }}">{{ $label }} <i class="{{ $prefTick }}"></i></span>
                            </button>
                        @endforeach
                    </div>
                </section>

                <section>
                    <h3 class="mb-2.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Theme color</h3>
                    <div id="themeColorChoice" role="radiogroup" aria-label="Theme color" class="grid grid-cols-6 gap-1">
                        @foreach (\App\Models\SysUserPref::THEME_COLORS as $val => [$label, $swatch])
                            <button type="button" role="radio" data-color="{{ $val }}" data-label="{{ $label }}"
                                aria-checked="{{ $themeColor === $val ? 'true' : 'false' }}" style="--swatch: {{ $swatch }}"
                                class="group flex flex-col items-center gap-2 py-1">
                                <span
                                    class="flex h-9 w-9 items-center justify-center rounded-full bg-(--swatch) text-white ring-offset-2 ring-offset-white transition group-hover:scale-110 group-aria-checked:ring-2 group-aria-checked:ring-(--swatch) dark:ring-offset-gray-800">
                                    <i class="fa-solid fa-check invisible text-xs group-aria-checked:visible"></i>
                                </span>
                                <span
                                    class="text-[11px] text-gray-500 group-aria-checked:font-semibold group-aria-checked:text-gray-900 dark:text-gray-400 dark:group-aria-checked:text-white">{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- The My Page app has its own notification screen, so this only applies to the web header bell --}}
                @if (!request()->boolean('embed'))
                    <section>
                        <h3 class="mb-2.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Notification panel</h3>
                        <div id="notifPanelChoice" role="radiogroup" aria-label="Notification panel" class="grid grid-cols-2 gap-3">
                            @foreach (['default' => 'Under the bell', 'right' => 'From the right'] as $val => $label)
                                <button type="button" role="radio" data-panel="{{ $val }}" data-label="{{ $label }}"
                                    class="{{ $prefCard }}">
                                    <span
                                        class="relative block h-16 overflow-hidden rounded-lg border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-900"
                                        aria-hidden="true">
                                        <span class="absolute inset-x-0 top-0 h-3.5 bg-gray-200 dark:bg-gray-700"></span>
                                        <span class="absolute right-3 top-1 h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                        <span
                                            class="{{ $val === 'right' ? 'inset-y-0 right-0 w-2/5' : 'right-2 top-4.5 h-8 w-2/5 rounded' }} absolute flex flex-col gap-1 border border-blue-400 bg-blue-100 p-1.5 dark:bg-blue-950">
                                            <span class="h-1 w-full rounded-full bg-blue-400"></span>
                                            <span class="h-1 w-2/3 rounded-full bg-blue-400"></span>
                                        </span>
                                    </span>
                                    <span class="{{ $prefCardName }}">{{ $label }} <i class="{{ $prefTick }}"></i></span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 dark:border-gray-700">
                <p id="preferenceNote" class="text-xs text-gray-400" aria-live="polite"></p>
                <div class="flex shrink-0 gap-2">
                    <button type="button"
                        class="btnClosePreference rounded-lg px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button>
                    <button type="button" id="btnSavePreference" disabled
                        class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:disabled:bg-gray-700 dark:disabled:text-gray-500">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- My Trainings & Stars modal -->
    <div id="myStarsModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-800">
            <div class="bg-linear-to-br relative overflow-hidden from-amber-500 via-orange-500 to-orange-600 px-6 py-6">
                <div class="pointer-events-none absolute -right-6 -top-6 text-8xl opacity-15">⭐</div>
                <button type="button" id="btnCloseMyStarsModal"
                    class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <h2 class="text-base font-semibold text-white">My Trainings & Stars</h2>
                <p class="mt-0.5 text-xs text-amber-100">Trainings you've attended</p>
                <div class="mt-4 flex items-end gap-2">
                    <span id="myStarsModalTotal" class="text-4xl font-extrabold leading-none text-white">0</span>
                    <span class="mb-0.5 flex items-center gap-1 text-sm font-semibold text-amber-100">
                        <i class="fa-solid fa-star"></i> total stars
                    </span>
                </div>
            </div>
            <div id="myStarsModalBody" class="max-h-96 space-y-2.5 overflow-y-auto p-5"></div>
            <div id="myStarsModalEmpty" class="hidden flex flex-col items-center gap-2 px-6 py-12 text-center">
                <span class="text-3xl opacity-40">🎓</span>
                <p class="text-sm text-gray-400">No trainings attended yet.</p>
            </div>
        </div>
    </div>

    <!-- Add to Home Screen modal -->
    <div id="homeScreenModal" class="fixed inset-0 z-50 flex hidden items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-3 bg-blue-700 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-white">Add My Page to Home Screen</h2>
                    <p class="mt-0.5 text-xs text-blue-100">Opens as its own app, with only your own work.</p>
                </div>
                <button type="button" id="btnCloseHomeScreen"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5 text-sm text-gray-700 dark:text-gray-200">
                <p class="text-xs text-gray-500 dark:text-gray-400">First open <strong>My Page</strong> on the phone or
                    tablet you want to install it on (log in if asked), then follow the steps for that device.</p>

                <div>
                    <h3 class="mb-1 font-semibold"><i class="fa-brands fa-android mr-1 text-emerald-600"></i> Android
                        (Chrome)</h3>
                    <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                        <li>Tap <strong>Add to Home Screen</strong> at the top of My Page, or the <strong>⋮</strong>
                            menu in Chrome.</li>
                        <li>Choose <strong>Install app</strong> / <strong>Add to Home screen</strong>.</li>
                        <li>Tap <strong>Install</strong>. The My Page icon appears on your home screen.</li>
                    </ol>
                </div>

                <div>
                    <h3 class="mb-1 font-semibold"><i class="fa-brands fa-apple mr-1"></i> iPhone / iPad (Safari)</h3>
                    <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                        <li>Open My Page in <strong>Safari</strong> (other iOS browsers may not offer this).</li>
                        <li>Tap the <strong>Share</strong> button (square with an arrow).</li>
                        <li>Scroll and tap <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li>
                    </ol>
                </div>

                <div>
                    <h3 class="mb-1 font-semibold"><i class="fa-solid fa-desktop mr-1 text-blue-600"></i> Laptop
                        (Chrome / Edge)</h3>
                    <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                        <li>Open My Page and click the <strong>install</strong> icon at the right of the address bar.
                        </li>
                    </ol>
                </div>

                <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                    Tapping a document, comment or file opens it in your device's browser. You need an internet
                    connection and must be logged in.</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3 dark:border-gray-700">
                <button type="button" id="btnCloseHomeScreen2"
                    class="rounded-md bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">Close</button>
                <a href="{{ route('my-page') }}"
                    class="inline-flex items-center gap-2 rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-800">
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i> Open My Page
                </a>
            </div>
        </div>
    </div>
    <script>
        (function() {
            const modal = document.getElementById('homeScreenModal');
            const toggle = open => modal.classList.toggle('hidden', !open);
            const addBtn = document.getElementById('btnAddHomeScreen');
            if (addBtn) addBtn.addEventListener('click', () => toggle(true));
            ['btnCloseHomeScreen', 'btnCloseHomeScreen2'].forEach(id =>
                document.getElementById(id).addEventListener('click', () => toggle(false)));
            modal.addEventListener('click', e => { if (e.target === modal) toggle(false); });
        })();
    </script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function resetPasswordVisibility() {
            $('#changePasswordForm input[type="text"]').attr('type', 'password');
            $('.togglePassword i').removeClass('fa-eye-slash').addClass('fa-eye');
        }

        function closeChangePasswordModal() {
            $('#changePasswordModal').addClass('hidden');
            $('#changePasswordForm')[0].reset();
            resetPasswordVisibility();
        }

        $('#btnChangePassword').click(function() {
            $('#changePasswordModal').removeClass('hidden');
        });

        $('#btnCancel, #btnCloseModal').click(function() {
            closeChangePasswordModal();
        });

        const myStarsUrl = "{{ route('training-list.my-stars') }}";

        function fmtTrainingDate(d) {
            if (!d) return '-';
            return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function myStarsRowHtml(t) {
            const lateBadge = t.is_late_attendance
                ? '<span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">⏰ Late</span>'
                : '<span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-400">✅ Not Late</span>';
            const feedbackBadge = t.feedback_stars > 0
                ? '<span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">📝 Feedback +1</span>'
                : '';

            return `
                <div class="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/60 p-3.5 transition hover:border-amber-200 hover:bg-amber-50/50 dark:border-gray-700 dark:bg-gray-700/30 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/5">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-indigo-50 text-base dark:bg-indigo-900/30">🎓</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">${t.training_name ?? '-'}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 text-xs text-gray-400"><i class="fa-regular fa-calendar"></i> ${fmtTrainingDate(t.schedule_date)}</span>
                            ${lateBadge}
                            ${feedbackBadge}
                        </div>
                    </div>
                    <span class="flex flex-none items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-sm font-extrabold text-amber-600 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-400/20">⭐ ${t.stars}</span>
                </div>
            `;
        }

        function loadMyStars() {
            $.get(myStarsUrl, function (res) {
                const rows = res.data || [];
                $('#myStarsTotalBadge').html('⭐ ' + res.total_stars);
                $('#myStarsModalTotal').text(res.total_stars);
                $('#myStarsModalBody').html(rows.map(myStarsRowHtml).join(''));
                $('#myStarsModalEmpty').toggleClass('hidden', rows.length > 0);
            });
        }

        $('#btnShowMyStars').on('click', function () {
            $('#myStarsModal').removeClass('hidden').addClass('flex');
            loadMyStars();
        });

        $('#btnCloseMyStarsModal').on('click', function () {
            $('#myStarsModal').addClass('hidden').removeClass('flex');
        });

        $('#myStarsModal').on('click', function (e) {
            if (e.target === this) $(this).addClass('hidden').removeClass('flex');
        });

        loadMyStars();

        $(document).on('click', '.togglePassword', function() {
            const input = $(this).siblings('input');
            const icon = $(this).find('i');
            const isPassword = input.attr('type') === 'password';
            input.attr('type', isPassword ? 'text' : 'password');
            icon.toggleClass('fa-eye', !isPassword).toggleClass('fa-eye-slash', isPassword);
        });

        $('#btnChangePhoto').on('click', function() {
            $('#profilePhotoInput').trigger('click');
        });

        $('#profilePhotoInput').on('change', function() {
            const file = this.files[0];
            if (!file) return;

            const previewUrl = URL.createObjectURL(file);
            $('#profilePhotoPreview').attr('src', previewUrl);

            const formData = new FormData();
            formData.append('photo', file);

            $.ajax({
                url: '{{ route('profile.photo.update') }}',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    toastr.success('Profile photo updated');
                    $('#profilePhotoPreview').attr('src', response.url);
                    $('#headerAvatarImg').attr('src', response.url);
                },
                error: function(xhr) {
                    const res = xhr.responseJSON;
                    toastr.error(res && res.message ? res.message : 'Failed to update profile photo');
                }
            });
        });

        // My Preferences popup: choices preview at once, are saved only after confirmation, and are undone on Cancel.
        (function () {
            const mq = window.matchMedia('(prefers-color-scheme: dark)');
            const root = document.documentElement;
            // When this page sits in an iframe (My APP), restyle the surrounding page too.
            const roots = [root];
            try {
                if (window.parent !== window) roots.push(window.parent.document.documentElement);
            } catch (e) { /* other origin */ }

            const controls = {
                mode: { title: 'Appearance', selector: '#themeChoice [data-theme]', attr: 'theme' },
                theme_color: { title: 'Theme color', selector: '#themeColorChoice [data-color]', attr: 'color' },
                notif_panel: { title: 'Notification panel', selector: '#notifPanelChoice [data-panel]', attr: 'panel' }
            };
            let notifPanel = '{{ $notifPanel }}';
            let saved = null;   // what is stored now
            let draft = null;   // what the popup shows

            const readSaved = () => ({
                mode: localStorage.getItem('dark-follow-system') === 'true'
                    ? 'system'
                    : (root.classList.contains('dark') ? 'dark' : 'light'),
                theme_color: root.getAttribute('data-accent'),
                notif_panel: notifPanel
            });
            const changedKeys = () => Object.keys(controls).filter(k => draft[k] !== saved[k]);
            const labelOf = (key, value) =>
                $(controls[key].selector).filter((i, b) => b.dataset[controls[key].attr] === value).data('label') || value;

            const preview = state => {
                const dark = state.mode === 'system' ? mq.matches : state.mode === 'dark';
                roots.forEach(r => {
                    r.classList.toggle('dark', dark);
                    r.style.colorScheme = dark ? 'dark' : 'light';
                    r.setAttribute('data-accent', state.theme_color);
                });
                document.querySelectorAll('.light-switch').forEach(el => el.checked = dark);
            };
            const render = () => {
                Object.keys(controls).forEach(key => {
                    document.querySelectorAll(controls[key].selector).forEach(b => {
                        b.setAttribute('aria-checked', b.dataset[controls[key].attr] === draft[key] ? 'true' : 'false');
                    });
                });
                const count = changedKeys().length;
                $('#btnSavePreference').prop('disabled', count === 0);
                $('#preferenceNote').text(count ? count + (count === 1 ? ' unsaved change' : ' unsaved changes') : 'No changes yet');
            };
            const toggle = open => $('#preferenceModal').toggleClass('hidden', !open).toggleClass('flex', open);

            $('#btnPreferences').on('click', function () {
                saved = readSaved();
                draft = Object.assign({}, saved);
                render();
                toggle(true);
            });

            $('.btnClosePreference').on('click', function () {
                preview(saved);
                toggle(false);
            });

            Object.keys(controls).forEach(key => {
                $(document).on('click', controls[key].selector, function () {
                    draft[key] = this.dataset[controls[key].attr];
                    preview(draft);
                    render();
                });
            });

            mq.addEventListener('change', () => {
                if (draft && draft.mode === 'system' && $('#preferenceModal').hasClass('flex')) preview(draft);
            });

            const save = changed => {
                const data = {};
                if (changed.includes('theme_color')) data.theme_color = draft.theme_color;
                if (changed.includes('notif_panel')) data.notif_panel = draft.notif_panel;
                // "Device" is remembered by this browser only; Light and Dark are also saved to the account
                if (changed.includes('mode') && draft.mode !== 'system') data.is_darkmode = draft.mode === 'dark' ? 1 : 0;

                $('#btnSavePreference').prop('disabled', true);

                $.ajax({
                    url: '{{ route('profile.preference.update') }}',
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: data,
                    success: function () {
                        if (changed.includes('mode')) {
                            localStorage.setItem('dark-follow-system', draft.mode === 'system' ? 'true' : 'false');
                            if (draft.mode !== 'system') localStorage.setItem('dark-mode', draft.mode === 'dark' ? 'true' : 'false');
                        }
                        notifPanel = draft.notif_panel;
                        saved = Object.assign({}, draft);
                        toggle(false);
                        toastr.success('Preferences saved');
                        // the header bell is rendered by the server, so reload to apply the new position
                        if (changed.includes('notif_panel')) setTimeout(() => window.location.reload(), 800);
                    },
                    error: function (xhr) {
                        render();
                        toastr.error(xhr.responseJSON?.message || 'Failed to save preferences');
                    }
                });
            };

            $('#btnSavePreference').on('click', function () {
                const changed = changedKeys();
                if (!changed.length) return;

                Swal.fire({
                    icon: 'question',
                    title: 'Save preferences?',
                    html: changed.map(k =>
                        `<div>${controls[k].title}: ${labelOf(k, saved[k])} &rarr; <b>${labelOf(k, draft[k])}</b></div>`).join(''),
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save',
                    cancelButtonText: 'Back',
                    confirmButtonColor: getComputedStyle(root).getPropertyValue('--color-sky-700').trim(),
                    reverseButtons: true
                }).then(result => {
                    if (result.isConfirmed) save(changed);
                });
            });
        })();

        $('#changePasswordForm').submit(function(e) {
            e.preventDefault();

            $.ajax({
                url: '{{ route('password.update.custom') }}',
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    // alert(response.message);
                    toastr.success(response.message);
                    closeChangePasswordModal();
                },
                error: function(xhr) {
                    const res = xhr.responseJSON || {};
                    let msg;
                    if (res.errors) {
                        msg = Object.values(res.errors).flat().join('<br>');
                    } else if (res.message) {
                        msg = res.message;
                    } else if (xhr.status === 419) {
                        msg = 'Your session has expired. Please refresh the page and try again.';
                    } else if (xhr.status === 0) {
                        msg = 'Cannot reach the server. Check your connection and try again.';
                    } else {
                        msg = 'Failed to update password (error ' + xhr.status + ').';
                    }
                    toastr.error(msg);
                }
            });
        });
    </script>
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

</x-app-layout>
