<x-app-layout>
    <x-slot name="header">
        <h2 class="text-base font-semibold leading-tight text-gray-800 dark:text-gray-200">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    @php
        $splitList = fn ($value) => collect(explode(',', (string) $value))->map(fn ($v) => trim($v))->filter()->values();
        $departments = $splitList($talenta->department_id);
        $homeCpny = trim((string) $talenta->origin_cpny_id);
        $selectedCpny = $companyAccess->firstWhere('id', $homeCpny)['id'] ?? ($companyAccess->first()['id'] ?? null);
        $firstName = \Illuminate\Support\Str::title(strtok(trim((string) Auth::user()->name), ' ') ?: '');

        // Phone for the ID card: Talenta record (by NPK), falling back to the user's own number.
        $cardPhone = null;
        if (!empty($talenta->npk)) {
            try {
                $cardTalenta = \App\Models\Users_talenta::where('employee_id', $talenta->npk)->first();
                $cardPhone = $cardTalenta?->mobile_phone ?: $cardTalenta?->phone;
            } catch (\Throwable $e) {
            }
        }
        $cardPhone = $cardPhone ?: ($talenta->phonenumber ?? null);

        // Age for the ID card, from the birth date in view_users_talenta (by NPK).
        $cardAge = null;
        // Birthday celebration; ?birthday=preview shows it on any day.
        $isBirthday = request('birthday') === 'preview';
        if (!empty($talenta->npk)) {
            try {
                $birthDate = \App\Models\ViewUsersTalenta::where('employee_id', $talenta->npk)->value('birth_date');
                if ($birthDate) {
                    $born = \Carbon\Carbon::parse($birthDate);
                    $cardAge = $born->age;
                    $isBirthday = $isBirthday || \App\Services\Birthday::isToday($born);
                }
            } catch (\Throwable $e) {
            }
        }

        $stats = [
            'Companies' => $companyAccess->where('granted', true)->count(),
            'Business units' => $splitList($talenta->business_unit_id)->count(),
        ];
        $panel = 'rounded-3xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800';
        $tile = 'pf-tile group flex flex-col items-start gap-4 rounded-3xl border border-gray-200 bg-white p-5 text-left dark:border-gray-700 dark:bg-gray-800';
        $tileIcon = 'flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 transition-colors duration-300 group-hover:bg-white/20 group-hover:text-white group-focus-visible:bg-white/20 group-focus-visible:text-white dark:bg-blue-500/10 dark:text-blue-300';
        $tileTitle = 'flex items-center gap-2 text-sm font-semibold text-gray-800 transition-colors duration-300 group-hover:text-white group-focus-visible:text-white dark:text-gray-100';
        $tileText = 'mt-0.5 block text-xs text-gray-500 transition-colors duration-300 group-hover:text-white/80 group-focus-visible:text-white/80 dark:text-gray-400';
        $tileArrow = 'fa-solid fa-arrow-right text-[0.6875rem] opacity-0 transition duration-300 group-hover:translate-x-1 group-hover:opacity-100 group-focus-visible:opacity-100';
    @endphp

    <style>
        /* Hanging ID card */
        .pf-hang { margin-top: -1rem; transform-origin: top center; animation: pf-swing 2.6s cubic-bezier(.3, .7, .4, 1) backwards; }
        @media (min-width: 640px) { .pf-hang { margin-top: -1.5rem; } }
        @media (min-width: 1024px) { .pf-hang { margin-top: -2rem; } }
        @keyframes pf-swing {
            0% { transform: translateY(-5rem) rotate(9deg); opacity: 0; }
            22% { transform: translateY(0) rotate(-6deg); opacity: 1; }
            42% { transform: rotate(3.5deg); }
            62% { transform: rotate(-1.8deg); }
            80% { transform: rotate(.7deg); }
            100% { transform: rotate(0); }
        }
        .pf-strap { position: relative; height: 5.5rem; }
        .pf-strap::before, .pf-strap::after {
            content: ''; position: absolute; bottom: 0; left: calc(50% - .5rem); width: 1rem; height: 6.5rem;
            background: var(--color-sky-800); transform-origin: bottom center; transform: rotate(-17deg);
        }
        .pf-strap::after { background: var(--color-sky-700); transform: rotate(17deg); }
        .pf-clip { position: relative; z-index: 2; margin: -.35rem auto -.6rem; width: 2.75rem; height: 1.6rem; border-radius: .5rem; background: #9ca3af; }
        .pf-clip::after { content: ''; position: absolute; left: .6rem; right: .6rem; bottom: .3rem; height: .3rem; border-radius: 9px; background: #e5e7eb; }

        .pf-stage { perspective: 1100px; }
        .pf-tilt { transform-style: preserve-3d; transform: rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg)); transition: transform .25s ease-out; }
        .pf-flip { display: grid; transform-style: preserve-3d; transition: transform .8s cubic-bezier(.3, 1.25, .5, 1); }
        .pf-stage.is-flipped .pf-flip { transform: rotateY(180deg); }
        .pf-face { grid-area: 1 / 1; position: relative; overflow: hidden; backface-visibility: hidden; -webkit-backface-visibility: hidden; }
        .pf-face.is-front { transform: rotateY(0deg); }
        .pf-face.is-back { transform: rotateY(180deg); }
        /* light that follows the pointer */
        .pf-face::after {
            content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .3s;
            background: radial-gradient(14rem circle at var(--gx, 50%) var(--gy, 50%), rgba(255, 255, 255, .28), transparent 70%);
        }
        .pf-stage:hover .pf-face::after { opacity: 1; }

        .pf-corner { position: absolute; width: 1.5rem; height: 1.5rem; border: 3px solid var(--color-sky-600); animation: pf-breathe 1.8s ease-in-out infinite; }
        @keyframes pf-breathe { 50% { transform: scale(1.18); opacity: .55; } }

        /* Greeting banner: dots light up around the pointer */
        .pf-hero { background: var(--color-sky-700); }
        .pf-dots { position: absolute; inset: 0; pointer-events: none; background-image: radial-gradient(#fff 1.2px, transparent 1.8px); background-size: 20px 20px; }
        .pf-dots.is-faint { opacity: .13; }
        .pf-dots.is-lit {
            opacity: 0; transition: opacity .3s;
            -webkit-mask-image: radial-gradient(11rem circle at var(--mx, 85%) var(--my, 20%), #000, transparent);
            mask-image: radial-gradient(11rem circle at var(--mx, 85%) var(--my, 20%), #000, transparent);
        }

        .pf-hero:hover .pf-dots.is-lit { opacity: .85; }

        .pf-rise { animation: pf-rise .7s cubic-bezier(.2, .8, .2, 1) var(--d, 0s) backwards; }
        @keyframes pf-rise { from { opacity: 0; transform: translateY(1.25rem); } }

        .pf-tile { position: relative; overflow: hidden; isolation: isolate; transition: transform .3s, border-color .3s; }
        .pf-tile::before { content: ''; position: absolute; inset: 0; z-index: -1; background: var(--color-sky-700); transform: translateY(101%); transition: transform .35s cubic-bezier(.2, .8, .2, 1); }
        .pf-tile:hover, .pf-tile:focus-visible { transform: translateY(-4px); border-color: var(--color-sky-700); }
        .pf-tile:hover::before, .pf-tile:focus-visible::before { transform: translateY(0); }

        .pf-cpny { transition: transform .2s, background-color .2s, border-color .2s, box-shadow .2s; }
        .pf-cpny:hover { transform: translateY(-2px); border-color: var(--color-sky-600); }
        .pf-cpny[aria-pressed="true"] { background: rgba(var(--accent-rgb, 49, 147, 218), .08); border-color: var(--color-sky-600); box-shadow: inset 0 0 0 1px var(--color-sky-600); }
        .pf-code { transition: background-color .2s, color .2s; }
        .pf-cpny[aria-pressed="true"] .pf-code { background: var(--color-sky-700); color: #fff; }
        .pf-unit { animation: pf-slide .4s cubic-bezier(.2, .8, .2, 1) backwards; }
        @keyframes pf-slide { from { opacity: 0; transform: translateX(1rem); } }

        .pf-zoom { animation: pf-zoom .25s cubic-bezier(.2, .8, .2, 1); }
        @keyframes pf-zoom { from { opacity: 0; transform: scale(.85); } }

        /* Desktop: the page fills the whole screen; Company Access takes the leftover height */
        @media (min-width: 1024px) {
            .pf-page { display: flex; flex-direction: column; min-height: calc(100dvh - 3.5rem - 1rem); }
            .pf-layout { flex: 1; grid-template-columns: clamp(20rem, 20vw, 24rem) minmax(0, 1fr); }
            .pf-main { display: flex; flex-direction: column; align-self: stretch; }
            .pf-access { display: flex; flex: 1 0 auto; flex-direction: column; }
            .pf-access-body { flex: 1; min-height: 22rem; grid-template-columns: minmax(0, 1fr) minmax(19rem, 24%); }
            .pf-cpnys { grid-auto-rows: minmax(8.5rem, 12rem); }
            /* the unit list scrolls inside the panel instead of making the page taller */
            .pf-detail { position: relative; }
            .pf-detail > [data-cpny-detail] { position: absolute; inset: 1.5rem; display: flex; flex-direction: column; }
            .pf-detail > [data-cpny-detail][hidden] { display: none; }
            .pf-units { flex: 0 1 auto; min-height: 0; } /* only as tall as its rows, scrolls when they don't fit */
        }

        /* Birthday: confetti over the page, balloons rising in the banner, a party hat on the photo */
        .pf-confetti { position: fixed; inset: 0; width: 100%; height: 100%; z-index: 60; pointer-events: none; }
        .pf-balloon { position: absolute; bottom: -5rem; left: var(--x); width: 2.25rem; height: 2.75rem; border-radius: 50%; background: var(--c); opacity: .9; pointer-events: none; animation: pf-float var(--t) linear var(--d) infinite backwards; }
        .pf-balloon::after { content: ''; position: absolute; top: 100%; left: 50%; width: 1px; height: 2.25rem; background: rgba(255, 255, 255, .6); }
        @keyframes pf-float { 50% { margin-left: 1.25rem; } to { transform: translateY(-30rem); } }
        .pf-hat { position: absolute; top: -2.1rem; left: -.7rem; z-index: 1; width: 2.6rem; pointer-events: none; filter: drop-shadow(0 3px 4px rgba(0, 0, 0, .22)); transform: rotate(-28deg); transform-origin: 50% 90%; animation: pf-wobble 2.4s ease-in-out infinite; }
        @keyframes pf-wobble { 50% { transform: rotate(-21deg); } }
        .pf-spark { position: absolute; z-index: 1; width: var(--s); height: var(--s); background: var(--c, #fde68a); pointer-events: none; clip-path: polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%); animation: pf-twinkle 1.8s ease-in-out var(--d) infinite backwards; }
        @keyframes pf-twinkle { 0%, 100% { transform: scale(.3) rotate(0deg); opacity: .2; } 50% { transform: scale(1) rotate(45deg); opacity: 1; } }
        .pf-party { box-shadow: 0 0 0 4px #fff, 0 0 0 7px #fbbf24; }
        .dark .pf-party { box-shadow: 0 0 0 4px #1f2937, 0 0 0 7px #fbbf24; }

        @media (prefers-reduced-motion: reduce) {
            .pf-balloon, .pf-confetti { display: none; }
            .pf-hat, .pf-spark { animation: none; }
            .pf-hang, .pf-rise, .pf-unit, .pf-corner, .pf-zoom { animation: none; }
            .pf-tilt, .pf-flip, .pf-tile, .pf-tile::before, .pf-cpny, .pf-code { transition: none; }
        }
    </style>

    <div class="pf-page w-full p-4 sm:p-6 lg:p-8">
        <div class="pf-layout grid grid-cols-1 items-start gap-8 lg:grid-cols-[20rem_minmax(0,1fr)]">

            <!-- ID card -->
            <aside class="mx-auto w-full max-w-xs">
                <div class="pf-hang">
                    <div class="pf-strap" aria-hidden="true"></div>
                    <div class="pf-clip" aria-hidden="true"></div>

                    <div id="pfStage" class="pf-stage">
                        <div class="pf-tilt">
                            <div class="pf-flip">

                                <!-- Front -->
                                <div id="pfFront" class="pf-face is-front flex flex-col rounded-3xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                                    <div class="relative {{ $isBirthday ? 'h-36' : 'h-32' }} bg-blue-600 px-5 pt-3 text-center">
                                        <span class="mx-auto block h-2 w-14 rounded-full bg-gray-100 dark:bg-gray-900"></span>
                                        <p class="mt-3 text-[0.6875rem] font-semibold uppercase tracking-[0.18em] text-white/90">
                                            {{ $originCpnyName ?? 'Employee' }}</p>
                                    </div>

                                    <div class="flex flex-1 flex-col items-center px-6 pb-5 text-center">
                                        <div class="relative -mt-14 h-28 w-28">
                                            @if ($isBirthday)
                                                <svg class="pf-hat" viewBox="0 0 48 56" aria-hidden="true">
                                                    <defs>
                                                        <clipPath id="pfCone"><path d="M24 9 42 49Q24 56 6 49Z" /></clipPath>
                                                        <linearGradient id="pfShade" x1="0" x2="1">
                                                            <stop offset=".45" stop-color="#000" stop-opacity="0" />
                                                            <stop offset="1" stop-color="#000" stop-opacity=".18" />
                                                        </linearGradient>
                                                    </defs>
                                                    <g clip-path="url(#pfCone)">
                                                        <rect width="48" height="56" fill="#fff" />
                                                        <path d="M0 27 48 11v9L0 36zM0 46l48-16v9L0 55z" fill="var(--color-sky-600)" />
                                                        <g fill="#fbbf24"><circle cx="22" cy="20" r="2" /><circle cx="17" cy="39" r="2.2" /><circle cx="31" cy="33" r="2.2" /><circle cx="29" cy="48" r="2" /></g>
                                                        <rect width="48" height="56" fill="url(#pfShade)" />
                                                    </g>
                                                    <path d="M7 49q17 7 34 0" fill="none" stroke="#fbbf24" stroke-width="5" stroke-linecap="round" />
                                                    <g fill="#fbbf24"><circle cx="24" cy="8" r="5.5" /><circle cx="19" cy="9.5" r="3" /><circle cx="29" cy="9.5" r="3" /><circle cx="21.5" cy="3.8" r="3" /><circle cx="26.5" cy="3.8" r="3" /></g>
                                                    <circle cx="22" cy="6" r="2" fill="#fef3c7" />
                                                </svg>
                                                <span class="pf-spark" aria-hidden="true" style="--s: 1rem; --d: 0s; top: -.25rem; right: -1.4rem"></span>
                                                <span class="pf-spark" aria-hidden="true" style="--s: .7rem; --d: .6s; top: 2.5rem; left: -1.5rem; --c: var(--color-sky-600)"></span>
                                                <span class="pf-spark" aria-hidden="true" style="--s: .6rem; --d: 1.1s; top: 3.75rem; right: -1.6rem; --c: #fbbf24"></span>
                                            @endif
                                            <img id="profilePhotoPreview"
                                                class="h-28 w-28 rounded-3xl bg-white object-cover ring-4 ring-white dark:bg-gray-800 dark:ring-gray-800 {{ $isBirthday ? 'pf-party' : '' }}"
                                                src="{{ Auth::user()->profile_photo_url }}" alt="User avatar">
                                            <button type="button" id="btnChangePhoto"
                                                class="absolute -bottom-2 -right-2 flex h-9 w-9 items-center justify-center rounded-full bg-blue-700 text-white ring-4 ring-white transition hover:scale-110 hover:rotate-12 dark:ring-gray-800"
                                                title="Change photo" aria-label="Change photo">
                                                <i class="fa-solid fa-camera text-xs"></i>
                                            </button>
                                            <input type="file" id="profilePhotoInput" name="photo"
                                                accept="image/png,image/jpeg,image/webp" class="hidden">
                                        </div>

                                        <div id="photoCropModal" class="fixed inset-0 z-[10000] hidden items-center justify-center bg-black/60 p-4">
                                            <div class="w-full max-w-sm rounded-2xl bg-white p-5 dark:bg-gray-800">
                                                <h4 class="mb-3 text-base font-bold text-gray-900 dark:text-white">Crop photo</h4>
                                                <div class="flex justify-center">
                                                    <canvas id="photoCropCanvas" width="280" height="280"
                                                        class="touch-none cursor-move rounded-2xl bg-gray-100 dark:bg-gray-900"></canvas>
                                                </div>
                                                <input type="range" id="photoCropZoom" min="1" max="4" step="0.01" value="1" class="mt-4 w-full" aria-label="Zoom">
                                                <p class="mt-1 text-center text-xs text-gray-500 dark:text-gray-400">Drag to move, slider to zoom</p>
                                                <div class="mt-4 flex justify-end gap-2">
                                                    <button type="button" id="photoCropCancel" class="rounded-lg px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button>
                                                    <button type="button" id="photoCropSave" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Save photo</button>
                                                </div>
                                            </div>
                                        </div>

                                        <h3 class="mt-5 text-lg font-bold leading-snug tracking-tight text-gray-900 dark:text-white">
                                            {{ Auth::user()->name }}</h3>
                                        <div class="mt-2 flex flex-wrap items-center justify-center gap-1.5 text-xs font-semibold">
                                            <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                                                {{ $originDepartmentName ?? '-' }}</span>
                                            @if ($cardAge)
                                                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                    {{ $cardAge }} years old</span>
                                            @endif
                                        </div>

                                        <dl class="mt-4 w-full divide-y divide-gray-100 border-y border-gray-100 text-left text-xs text-gray-700 dark:divide-gray-700 dark:border-gray-700 dark:text-gray-200">
                                            <div class="flex items-center gap-3 py-2.5">
                                                <dt class="w-4 shrink-0 text-center text-blue-600 dark:text-blue-300">
                                                    <i class="fa-solid fa-envelope" aria-hidden="true"></i><span class="sr-only">Email</span></dt>
                                                <dd class="wrap-anywhere min-w-0">{{ Auth::user()->email }}</dd>
                                            </div>
                                            @if ($cardPhone)
                                                <div class="flex items-center gap-3 py-2.5">
                                                    <dt class="w-4 shrink-0 text-center text-blue-600 dark:text-blue-300">
                                                        <i class="fa-solid fa-phone" aria-hidden="true"></i><span class="sr-only">Phone</span></dt>
                                                    <dd class="min-w-0 tabular-nums">{{ $cardPhone }}</dd>
                                                </div>
                                            @endif
                                        </dl>

                                        <div class="mt-4 w-full">
                                            <button type="button" id="btnZoomBarcode" aria-haspopup="dialog"
                                                title="Click to enlarge" aria-label="Enlarge check-in barcode"
                                                class="group block w-full cursor-zoom-in">
                                                <span class="relative block rounded-xl bg-[#fff] px-3 py-2 ring-1 ring-transparent transition group-hover:ring-blue-600 group-focus-visible:ring-blue-600">
                                                    <img src="{{ route('profile.barcode.image') }}" alt="Check-in barcode"
                                                        class="mx-auto h-11 w-full object-contain">
                                                    <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100"
                                                        aria-hidden="true">
                                                        <i class="fa-solid fa-magnifying-glass-plus text-[0.625rem]"></i>
                                                    </span>
                                                </span>
                                                <span class="mt-1.5 block font-mono text-sm font-semibold tracking-[0.3em] text-gray-700 dark:text-gray-200">
                                                    {{ $talenta->npk ?? '-' }}</span>
                                            </button>
                                        </div>

                                        <button type="button"
                                            class="pfFlipButton mt-4 inline-flex items-center gap-2 rounded-full bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-blue-600 hover:text-white dark:bg-gray-700 dark:text-gray-200">
                                            <i class="fa-solid fa-qrcode"></i> Flip for QR
                                        </button>
                                    </div>
                                </div>

                                <!-- Back -->
                                <div id="pfBack" inert class="pf-face is-back flex flex-col items-center justify-center gap-5 rounded-3xl border border-gray-200 bg-white p-6 text-center dark:border-gray-700 dark:bg-gray-800">
                                    <div class="flex rounded-full bg-gray-100 p-1 dark:bg-gray-900">
                                        @foreach (['checkin' => 'Check-in', 'contact' => 'Name card'] as $key => $label)
                                            <button type="button" data-qr="{{ $key }}"
                                                aria-pressed="{{ $key === 'checkin' ? 'true' : 'false' }}"
                                                class="rounded-full px-4 py-1.5 text-xs font-semibold text-gray-500 transition aria-pressed:bg-blue-600 aria-pressed:text-white dark:text-gray-400 dark:aria-pressed:text-white">{{ $label }}</button>
                                        @endforeach
                                    </div>

                                    <div class="relative p-3">
                                        <span class="pf-corner left-0 top-0 rounded-tl-xl border-b-0! border-r-0!"></span>
                                        <span class="pf-corner right-0 top-0 rounded-tr-xl border-b-0! border-l-0!"></span>
                                        <span class="pf-corner bottom-0 left-0 rounded-bl-xl border-r-0! border-t-0!"></span>
                                        <span class="pf-corner bottom-0 right-0 rounded-br-xl border-l-0! border-t-0!"></span>
                                        <img id="pfQr" alt="QR code" class="h-52 w-52 rounded-lg bg-white"
                                            data-checkin="{{ route('profile.qr.checkin.image') }}"
                                            data-contact="{{ route('profile.qr.image') }}">
                                    </div>

                                    <p id="pfQrNote" class="text-xs text-gray-500 dark:text-gray-400"
                                        data-checkin="Show this at training check-in"
                                        data-contact="Scan to save my contact">Show this at training check-in</p>

                                    <button type="button"
                                        class="pfFlipButton inline-flex items-center gap-2 rounded-full bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-blue-600 hover:text-white dark:bg-gray-700 dark:text-gray-200">
                                        <i class="fa-solid fa-rotate-left"></i> Back to card
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                {{-- Inside the My Page app (?embed=1) install/logout live in the app bar instead --}}
                @if (!request()->boolean("embed") && auth()->user()->isPrimaryAdmin() && strtoupper(trim((string) auth()->user()->group_cpny_id)) === 'JKT')
                    <button type="button" id="btnAddHomeScreen"
                        class="pf-rise mt-4 inline-flex w-full items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white px-4 py-3 text-xs font-semibold text-gray-700 transition-colors hover:border-blue-600 hover:text-blue-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:text-blue-300"
                        style="--d: .5s">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        Add to Home Screen
                    </button>
                @endif
            </aside>

            <div class="pf-main min-w-0 space-y-5">

                <!-- Greeting + stats -->
                <section id="pfHero" @if ($isBirthday) data-birthday @endif
                    class="pf-hero pf-rise relative overflow-hidden rounded-3xl text-white">
                    <div class="pf-dots is-faint"></div>
                    <div class="pf-dots is-lit"></div>
                    @if ($isBirthday)
                        @foreach ([['58%', '#fbbf24', '9s', '0s'], ['68%', '#fff', '11s', '2s'], ['77%', '#7dd3fc', '8s', '4s'], ['86%', '#86efac', '10s', '1s'], ['93%', '#fde68a', '12s', '3s']] as [$x, $c, $t, $d])
                            <span class="pf-balloon" aria-hidden="true" style="--x: {{ $x }}; --c: {{ $c }}; --t: {{ $t }}; --d: {{ $d }}"></span>
                        @endforeach
                    @endif

                    <div class="relative px-6 pb-8 pt-7 sm:px-8">
                        <p id="pfToday" class="min-h-4 text-xs font-medium uppercase tracking-[0.2em] text-white/70"></p>
                        <h1 class="mt-2 text-3xl font-bold leading-tight tracking-tight sm:text-5xl">
                            <span id="pfGreeting" class="font-light">Welcome back</span><span class="font-light">,</span>
                            <br>{{ $firstName }}
                        </h1>
                        @if ($isBirthday)
                            <p class="mt-2 text-sm text-white/90">Wishing you a wonderful day and a great year ahead.</p>
                            <button type="button" id="btnCelebrate"
                                class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/30">
                                <i class="fa-solid fa-cake-candles" aria-hidden="true"></i> Celebrate again
                            </button>
                        @endif
                    </div>

                    <div class="relative grid grid-cols-3 divide-x divide-white/20 border-t border-white/20">
                        <button type="button" id="btnShowMyStars"
                            class="group px-4 py-5 text-left transition-colors hover:bg-white/10 focus-visible:bg-white/10 sm:px-8">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-star text-xl text-amber-300 transition-transform duration-500 group-hover:rotate-[216deg] group-hover:scale-125"></i>
                                <span id="myStarsTotalBadge" class="text-3xl font-bold tabular-nums tracking-tight sm:text-4xl">-</span>
                            </span>
                            <span class="mt-1 flex items-center gap-1.5 text-xs text-white/80">
                                Training stars
                                <i class="fa-solid fa-arrow-right text-[0.625rem] transition-transform group-hover:translate-x-1"></i>
                            </span>
                        </button>
                        @foreach ($stats as $label => $count)
                            <div class="px-4 py-5 sm:px-8">
                                <p class="text-3xl font-bold tabular-nums tracking-tight sm:text-4xl" data-count="{{ $count }}">{{ $count }}</p>
                                <p class="mt-1 text-xs text-white/80">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- Actions -->
                <div class="pf-rise grid grid-cols-1 gap-4 sm:grid-cols-3" style="--d: .12s">
                    <button type="button" id="btnShowQr" class="{{ $tile }}">
                        <span class="{{ $tileIcon }}"><i class="fa-solid fa-qrcode"></i></span>
                        <span>
                            <span class="{{ $tileTitle }}">My QR Code <i class="{{ $tileArrow }}"></i></span>
                            <span class="{{ $tileText }}">Check-in and name card</span>
                        </span>
                    </button>
                    <button type="button" id="btnChangePassword" class="{{ $tile }}">
                        <span class="{{ $tileIcon }}"><i class="fa-solid fa-key"></i></span>
                        <span>
                            <span class="{{ $tileTitle }}">Password <i class="{{ $tileArrow }}"></i></span>
                            <span class="{{ $tileText }}">Change your account password</span>
                        </span>
                    </button>
                    <button type="button" id="btnPreferences" class="{{ $tile }}">
                        <span class="{{ $tileIcon }}"><i class="fa-solid fa-sliders"></i></span>
                        <span>
                            <span class="{{ $tileTitle }}">My Preferences <i class="{{ $tileArrow }}"></i></span>
                            <span class="{{ $tileText }}">
                                {{ request()->boolean('embed') ? 'Appearance, color and text size' : 'Color, text size and notifications' }}
                            </span>
                        </span>
                    </button>
                </div>

                <!-- Company Access -->
                <section class="{{ $panel }} pf-access pf-rise overflow-hidden" style="--d: .24s">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-700">
                        <div>
                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Company Access</h4>
                            <p class="text-xs text-gray-400">Pick a company to see your business units</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="mr-1 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Department</span>
                            @forelse ($departments as $department)
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">{{ $department }}</span>
                            @empty
                                <span class="text-sm text-gray-400">-</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="pf-access-body grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_19rem]">
                        <div class="pf-cpnys grid grid-cols-[repeat(auto-fill,minmax(min(100%,10.5rem),1fr))] content-start gap-3 p-6">
                            {{-- home company first, then the ones with the most business units --}}
                            @foreach ($companyAccess->sortByDesc(fn ($c) => $c['id'] === $homeCpny ? PHP_INT_MAX : count($c['units'])) as $company)
                                @php $unitCount = count($company['units']); @endphp
                                <button type="button" data-cpny="{{ $company['id'] }}"
                                    aria-pressed="{{ $company['id'] === $selectedCpny ? 'true' : 'false' }}"
                                    title="{{ $company['name'] }}"
                                    class="pf-cpny {{ $company['granted'] ? '' : 'border-dashed' }} flex min-w-0 flex-col items-start justify-between gap-4 rounded-2xl border border-gray-200 p-4 text-left dark:border-gray-700">
                                    <span class="flex w-full items-start justify-between gap-2">
                                        <span class="pf-code flex h-11 min-w-11 items-center justify-center rounded-xl px-2 text-sm font-bold {{ $unitCount ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300' }}">{{ $company['id'] }}</span>
                                        @if ($company['id'] === $homeCpny)
                                            <i class="fa-solid fa-house text-xs text-blue-600 dark:text-blue-300" title="Your home company"></i>
                                        @endif
                                    </span>
                                    <span class="block w-full min-w-0">
                                        <span class="wrap-anywhere line-clamp-2 text-xs font-semibold leading-snug text-gray-800 dark:text-gray-100">{{ $company['name'] ?? $company['id'] }}</span>
                                        <span class="mt-1 block text-[0.6875rem] text-gray-400">
                                            {{ $unitCount ? $unitCount . ' business ' . \Illuminate\Support\Str::plural('unit', $unitCount) : 'No business unit' }}
                                        </span>
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <div class="pf-detail border-t border-gray-100 p-5 dark:border-gray-700 sm:p-6 md:border-l md:border-t-0" aria-live="polite">
                            @forelse ($companyAccess as $company)
                                <div data-cpny-detail="{{ $company['id'] }}" @if ($company['id'] !== $selectedCpny) hidden @endif>
                                    <div class="pf-unit flex items-center gap-3.5">
                                        <span class="flex h-14 min-w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-600 px-2.5 text-lg font-bold tracking-tight text-white">{{ $company['id'] }}</span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold leading-snug text-gray-900 dark:text-white">{{ $company['name'] ?? '-' }}</p>
                                            @if ($company['id'] === $homeCpny)
                                                <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[0.6875rem] font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                                                    <i class="fa-solid fa-house text-[0.5625rem]"></i> Home company
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="pf-unit mt-6 flex items-center justify-between border-b border-gray-100 pb-2 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400 dark:border-gray-700">
                                        <span>Business units</span>
                                        <span class="tabular-nums">{{ count($company['units']) }}</span>
                                    </div>

                                    @if (count($company['units']))
                                        <ul class="pf-units divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700">
                                            @foreach ($company['units'] as $unit)
                                                <li class="pf-unit py-3"
                                                    style="animation-delay: {{ min($loop->index, 8) * 50 + 80 }}ms">
                                                    <span class="wrap-anywhere block text-xs font-semibold leading-snug text-gray-800 dark:text-gray-100">{{ $unit['name'] ?: $unit['id'] }}</span>
                                                    @if ($unit['name'])
                                                        <span class="wrap-anywhere mt-1 block font-mono text-[0.6875rem] text-gray-400">{{ $unit['id'] }}</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="pf-unit mt-3 rounded-2xl border border-dashed border-gray-200 px-4 py-6 text-center text-xs text-gray-400 dark:border-gray-700">
                                            No business unit under this company</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-gray-400">No company access yet</p>
                            @endforelse
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </div>

    <script>
        (function () {
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const stage = document.getElementById('pfStage');
            const front = document.getElementById('pfFront');
            const back = document.getElementById('pfBack');
            const qr = document.getElementById('pfQr');
            const qrNote = document.getElementById('pfQrNote');

            // numbers count up from zero (also used for the stars total once it has loaded)
            window.pfCountUp = function (el, to) {
                const target = Number(to);
                if (still || !Number.isFinite(target) || target <= 0) {
                    el.textContent = to;
                    return;
                }
                const start = performance.now();
                const step = now => {
                    const t = Math.min((now - start) / 1100, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - t, 3)));
                    if (t < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            };
            document.querySelectorAll('[data-count]').forEach(el => window.pfCountUp(el, el.dataset.count));

            const now = new Date();
            document.getElementById('pfGreeting').textContent =
                document.getElementById('pfHero').hasAttribute('data-birthday') ? 'Happy birthday' :
                now.getHours() < 12 ? 'Good morning' : (now.getHours() < 18 ? 'Good afternoon' : 'Good evening');
            document.getElementById('pfToday').textContent =
                now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

            // card flip; the QR image is only requested when it is first needed
            const showQr = key => {
                qr.src = qr.dataset[key];
                qrNote.textContent = qrNote.dataset[key];
                document.querySelectorAll('[data-qr]').forEach(b => b.setAttribute('aria-pressed', b.dataset.qr === key));
            };
            const flip = flipped => {
                if (flipped && !qr.getAttribute('src')) showQr('checkin');
                stage.classList.toggle('is-flipped', flipped);
                front.inert = flipped;
                back.inert = !flipped;
            };
            document.querySelectorAll('.pfFlipButton').forEach(b =>
                b.addEventListener('click', () => flip(!stage.classList.contains('is-flipped'))));
            document.querySelectorAll('[data-qr]').forEach(b => b.addEventListener('click', () => showQr(b.dataset.qr)));
            document.getElementById('btnShowQr').addEventListener('click', () => {
                flip(true);
                stage.scrollIntoView({ behavior: still ? 'auto' : 'smooth', block: 'nearest' });
            });

            // pointer position as 0..1 inside an element
            const point = (e, el) => {
                const r = el.getBoundingClientRect();
                return [(e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height];
            };
            if (!still) {
                stage.addEventListener('pointermove', e => {
                    if (e.pointerType !== 'mouse') return;
                    const [x, y] = point(e, stage);
                    stage.style.setProperty('--rx', ((0.5 - y) * 9) + 'deg');
                    stage.style.setProperty('--ry', ((x - 0.5) * 14) + 'deg');
                    stage.style.setProperty('--gx', ((stage.classList.contains('is-flipped') ? 1 - x : x) * 100) + '%');
                    stage.style.setProperty('--gy', (y * 100) + '%');
                });
                stage.addEventListener('pointerleave', () => {
                    stage.style.removeProperty('--rx');
                    stage.style.removeProperty('--ry');
                });
            }
            const hero = document.getElementById('pfHero');
            hero.addEventListener('pointermove', e => {
                const [x, y] = point(e, hero);
                hero.style.setProperty('--mx', (x * 100) + '%');
                hero.style.setProperty('--my', (y * 100) + '%');
            });

            // company explorer
            document.querySelectorAll('[data-cpny]').forEach(button => {
                button.addEventListener('click', () => {
                    document.querySelectorAll('[data-cpny]').forEach(b => b.setAttribute('aria-pressed', b === button));
                    document.querySelectorAll('[data-cpny-detail]').forEach(d => d.hidden = d.dataset.cpnyDetail !== button.dataset.cpny);
                });
            });
        })();
    </script>

    @if ($isBirthday)
        @include('layouts.partials.confetti')
        <script>
            birthdayConfetti();
            document.getElementById('btnCelebrate').addEventListener('click', birthdayConfetti);
        </script>
    @endif

    <!-- Enlarged barcode popup (closes with X or Esc). Always white, so scanners can read it in dark mode too. -->
    <div id="barcodeModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/70 p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="barcodeTitle"
            class="pf-zoom flex max-h-full w-full max-w-2xl flex-col overflow-y-auto rounded-2xl bg-[#fff] shadow-2xl">
            <div class="flex items-start justify-between gap-3 px-6 pt-5">
                <div class="min-w-0">
                    {{-- not an h2, and not bg-white above: the layout's dark mode rules would recolor both --}}
                    <p id="barcodeTitle" class="text-lg font-semibold text-gray-900">Check-in Barcode</p>
                    <p class="wrap-anywhere text-xs text-gray-500">{{ Auth::user()->name }}</p>
                </div>
                <button type="button" id="btnCloseBarcode" aria-label="Close"
                    class="-mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="px-6 pb-6 pt-5 text-center sm:px-10">
                <img src="{{ route('profile.barcode.image') }}" alt="Check-in barcode"
                    class="h-40 w-full [image-rendering:pixelated] sm:h-56">
                <p class="mt-4 font-mono text-2xl font-semibold tracking-[0.3em] text-gray-800 sm:text-3xl">
                    {{ $talenta->npk ?? '-' }}</p>
                <p class="mt-2 text-xs text-gray-500">Point the scanner at the barcode</p>
            </div>
        </div>
    </div>
    <script>
        (function () {
            const modal = document.getElementById('barcodeModal');
            const opener = document.getElementById('btnZoomBarcode');
            const closer = document.getElementById('btnCloseBarcode');
            const toggle = open => {
                modal.classList.toggle('hidden', !open);
                modal.classList.toggle('flex', open);
                (open ? closer : opener).focus();
            };
            opener.addEventListener('click', () => toggle(true));
            closer.addEventListener('click', () => toggle(false));
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && modal.classList.contains('flex')) toggle(false);
            });
        })();
    </script>

    <!-- Change Password popup (closes only with Cancel or X) -->
    <div id="changePasswordModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="changePasswordTitle"
            class="flex max-h-full w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
            <div class="flex items-start justify-between gap-3 px-6 pb-1 pt-5">
                <div class="min-w-0">
                    <h2 id="changePasswordTitle" class="text-lg font-semibold text-gray-900 dark:text-white">Change Password</h2>
                    <p class="wrap-anywhere text-xs text-gray-500 dark:text-gray-400">For account {{ Auth::user()->username }}</p>
                </div>
                <button type="button" aria-label="Close"
                    class="btnClosePassword -mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="changePasswordForm" class="flex min-h-0 flex-col" novalidate>
                @csrf
                {{-- lets the browser's password manager fill and update the right account --}}
                <input type="text" name="username" value="{{ Auth::user()->username }}" autocomplete="username" class="hidden" readonly>

                <div class="space-y-4 overflow-y-auto px-6 py-5">
                    @foreach ([
                        'current_password' => ['Current password', 'current-password', 'The password you use to sign in now'],
                        'password' => ['New password', 'new-password', null],
                        'password_confirmation' => ['Confirm new password', 'new-password', null],
                    ] as $name => [$label, $autocomplete, $hint])
                        <div>
                            <label for="pw_{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
                            <div class="relative">
                                <input type="password" id="pw_{{ $name }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required
                                    class="pw-input w-full rounded-lg border border-gray-300 py-2.5 pl-3 pr-10 text-sm transition focus:border-blue-500 focus:ring focus:ring-blue-200 aria-invalid:border-red-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:aria-invalid:border-red-400">
                                <button type="button" aria-label="Show password"
                                    class="togglePassword absolute right-1 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                            </div>
                            <p data-error="{{ $name }}" class="mt-1 hidden text-xs text-red-600 dark:text-red-400" role="alert"></p>
                            @if ($hint)
                                <p data-hint="{{ $name }}" class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
                            @endif
                        </div>
                    @endforeach

                    <ul class="space-y-1.5 rounded-xl bg-gray-50 px-4 py-3 dark:bg-gray-900/40" aria-live="polite">
                        @foreach (['length' => 'At least 8 characters', 'different' => 'Different from your current password', 'match' => 'Both new passwords match'] as $rule => $text)
                            <li data-rule="{{ $rule }}" data-met="false"
                                class="group flex items-center gap-2 text-xs text-gray-500 data-[met=true]:text-green-700 dark:text-gray-400 dark:data-[met=true]:text-green-400">
                                <span class="w-3.5 text-center" aria-hidden="true">
                                    <span class="group-data-[met=true]:hidden"><i class="fa-regular fa-circle"></i></span>
                                    <span class="hidden group-data-[met=true]:inline"><i class="fa-solid fa-circle-check"></i></span>
                                </span>
                                {{ $text }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-100 px-6 py-4 dark:border-gray-700">
                    <button type="button"
                        class="btnClosePassword rounded-lg px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button>
                    <button type="submit" id="btnSavePassword" disabled
                        class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:disabled:bg-gray-700 dark:disabled:text-gray-500">Update password</button>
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
                    <h3 class="mb-2.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Appearance</h3>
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
                    <h3 class="mb-2.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Theme color</h3>
                    <div id="themeColorChoice" role="radiogroup" aria-label="Theme color"
                        class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                        @foreach (['Classic' => false, 'Baby' => true] as $groupLabel => $isBaby)
                            <div class="px-2 pb-2 pt-2.5">
                                <p class="mb-1 px-1.5 text-[0.6875rem] font-medium text-gray-400">{{ $groupLabel }}</p>
                                <div class="grid grid-cols-6 gap-1">
                                    @foreach (\App\Models\SysUserPref::THEME_COLORS as $val => [$label, $swatch])
                                        @continue(str_starts_with($val, 'baby-') !== $isBaby)
                                        <button type="button" role="radio" data-color="{{ $val }}" data-label="{{ $label }}" aria-label="{{ $label }}"
                                            aria-checked="{{ $themeColor === $val ? 'true' : 'false' }}" style="--swatch: {{ $swatch }}"
                                            class="group flex min-w-0 flex-col items-center gap-2 rounded-lg py-2 transition hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-(--swatch) text-white ring-(--swatch) ring-offset-2 ring-offset-white transition group-hover:scale-110 group-aria-checked:ring-2 dark:inset-ring dark:inset-ring-white/20 dark:ring-[color-mix(in_srgb,var(--swatch)_65%,white)] dark:ring-offset-gray-800">
                                                <i class="fa-solid fa-check invisible text-xs group-aria-checked:visible"></i>
                                            </span>
                                            {{-- the "Baby" heading already says it, so the name under the dot is just the color --}}
                                            <span class="max-w-full truncate text-[0.6875rem] text-gray-500 group-aria-checked:font-semibold group-aria-checked:text-gray-900 dark:text-gray-400 dark:group-aria-checked:text-white">{{ str_replace('Baby ', '', $label) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section>
                    <h3 class="mb-2.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Text size</h3>
                    <div id="fontSizeChoice" role="radiogroup" aria-label="Text size" class="grid grid-cols-3 gap-3">
                        @foreach (\App\Models\SysUserPref::FONT_SIZES as $val => [$label, $sample])
                            <button type="button" role="radio" data-size="{{ $val }}" data-label="{{ $label }}"
                                aria-checked="{{ $fontSize === $val ? 'true' : 'false' }}" class="{{ $prefCard }}">
                                <span
                                    class="{{ $sample }} flex h-12 items-center justify-center rounded-lg bg-gray-100 font-semibold text-gray-700 dark:bg-gray-900 dark:text-gray-200"
                                    aria-hidden="true">Aa</span>
                                <span class="{{ $prefCardName }}">{{ $label }} <i class="{{ $prefTick }}"></i></span>
                            </button>
                        @endforeach
                    </div>
                </section>

                {{-- The My Page app has its own menu and notification screens, so these only apply to the web layout --}}
                @if (!request()->boolean('embed'))
                    <section>
                        <h3 class="mb-2.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Sidebar style</h3>
                        <div id="sidebarStyleChoice" role="radiogroup" aria-label="Sidebar style" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach (['default' => 'Slide-out menu', 'rail' => 'Docked sidebar', 'fixed' => 'Fixed sidebar'] as $val => $label)
                                <button type="button" role="radio" data-sidebar="{{ $val }}" data-label="{{ $label }}"
                                    class="{{ $prefCard }}">
                                    <span
                                        class="relative block h-16 overflow-hidden rounded-lg border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-900"
                                        aria-hidden="true">
                                        <span class="absolute inset-x-0 top-0 h-3.5 bg-gray-200 dark:bg-gray-700"></span>
                                        @if ($val !== 'default')
                                            <span class="absolute bottom-1 left-1 top-4.5 flex w-1/4 flex-col gap-1 rounded bg-white p-1 dark:bg-gray-700">
                                                <span class="h-1.5 w-full rounded-full bg-sky-200"></span>
                                                <span class="h-1 w-full rounded-full bg-gray-300 dark:bg-gray-500"></span>
                                                <span class="h-1 w-3/4 rounded-full bg-gray-300 dark:bg-gray-500"></span>
                                            </span>
                                            <span class="absolute bottom-1 left-[32%] right-1 top-4.5 rounded bg-gray-200 dark:bg-gray-800"></span>
                                        @else
                                            <span class="absolute inset-y-0 left-0 w-2/5 border-r border-gray-300 bg-white p-1.5 dark:border-gray-600 dark:bg-gray-700">
                                                <span class="mt-4 flex flex-col gap-1">
                                                    <span class="h-1.5 w-full rounded-full bg-sky-200"></span>
                                                    <span class="h-1 w-full rounded-full bg-gray-300 dark:bg-gray-500"></span>
                                                    <span class="h-1 w-3/4 rounded-full bg-gray-300 dark:bg-gray-500"></span>
                                                </span>
                                            </span>
                                        @endif
                                    </span>
                                    <span class="{{ $prefCardName }}">{{ $label }} <i class="{{ $prefTick }}"></i></span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-400">Docked sidebar stays beside the page on large screens and can shrink to icons. Fixed sidebar looks the same but is always open, with no hide or collapse button. Phones and tablets keep the slide-out menu.</p>
                    </section>

                    <section>
                        <h3 class="mb-2.5 text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-400">Notification panel</h3>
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
        // Change Password popup
        const passwordForm = $('#changePasswordForm');
        const passwordField = name => $('#pw_' + name);
        let passwordSaving = false;

        function setPasswordError(name, message) {
            passwordField(name).attr('aria-invalid', message ? 'true' : null);
            passwordForm.find(`[data-error="${name}"]`).text(message || '').toggleClass('hidden', !message);
            passwordForm.find(`[data-hint="${name}"]`).toggleClass('hidden', !!message);
        }

        // ticks the checklist and enables the button only when the server rules would pass
        function checkPasswordForm() {
            const current = passwordField('current_password').val();
            const next = passwordField('password').val();
            const rules = {
                length: next.length >= 8,
                different: next !== '' && current !== '' && next !== current,
                match: next !== '' && next === passwordField('password_confirmation').val()
            };
            Object.keys(rules).forEach(k => passwordForm.find(`[data-rule="${k}"]`).attr('data-met', rules[k]));
            $('#btnSavePassword').prop('disabled', passwordSaving || current === '' || !Object.values(rules).every(Boolean));
        }

        function resetPasswordForm() {
            passwordForm[0].reset();
            passwordForm.find('.pw-input').attr('type', 'password').each((i, input) => setPasswordError(input.name, ''));
            passwordForm.find('.togglePassword').attr('aria-label', 'Show password')
                .find('i').removeClass('fa-eye-slash').addClass('fa-eye');
            checkPasswordForm();
        }

        function toggleChangePasswordModal(open) {
            resetPasswordForm();
            $('#changePasswordModal').toggleClass('hidden', !open).toggleClass('flex', open);
            if (open) passwordField('current_password').trigger('focus');
        }

        $('#btnChangePassword').on('click', () => toggleChangePasswordModal(true));
        $('.btnClosePassword').on('click', () => toggleChangePasswordModal(false));

        passwordForm.on('input', '.pw-input', function() {
            setPasswordError(this.name, '');
            checkPasswordForm();
        });

        const myStarsUrl = "{{ route('training-list.my-stars') }}";

        function fmtTrainingDate(d) {
            if (!d) return '-';
            return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function myStarsRowHtml(t) {
            const lateBadge = t.is_late_attendance
                ? '<span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">⏰ Late</span>'
                : '<span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-400">✅ Not Late</span>';
            const feedbackBadge = t.feedback_stars > 0
                ? '<span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">📝 Feedback +1</span>'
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
                window.pfCountUp(document.getElementById('myStarsTotalBadge'), res.total_stars);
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
            $(this).attr('aria-label', isPassword ? 'Hide password' : 'Show password');
            icon.toggleClass('fa-eye', !isPassword).toggleClass('fa-eye-slash', isPassword);
        });

        $('#btnChangePhoto').on('click', function() {
            $('#profilePhotoInput').trigger('click');
        });

        $('#profilePhotoInput').on('change', function() {
            const file = this.files[0];
            this.value = '';
            if (!file) return;
            openPhotoCropper(file);
        });

        // Crop dialog: square crop (drag + zoom), then the result is resized/compressed before upload.
        const cropEl = {
            modal: document.getElementById('photoCropModal'),
            canvas: document.getElementById('photoCropCanvas'),
            zoom: document.getElementById('photoCropZoom'),
        };
        const crop = { img: null, scale: 1, base: 1, x: 0, y: 0 };

        function cropClamp() {
            const size = cropEl.canvas.width;
            const w = crop.img.width * crop.scale, h = crop.img.height * crop.scale;
            crop.x = Math.min(0, Math.max(size - w, crop.x));
            crop.y = Math.min(0, Math.max(size - h, crop.y));
        }

        function cropDraw() {
            const ctx = cropEl.canvas.getContext('2d');
            const size = cropEl.canvas.width;
            ctx.clearRect(0, 0, size, size);
            ctx.drawImage(crop.img, crop.x, crop.y, crop.img.width * crop.scale, crop.img.height * crop.scale);
        }

        function openPhotoCropper(file) {
            const img = new Image();
            img.onload = function() {
                const size = cropEl.canvas.width;
                crop.img = img;
                crop.base = Math.max(size / img.width, size / img.height);
                crop.scale = crop.base;
                crop.x = (size - img.width * crop.scale) / 2;
                crop.y = (size - img.height * crop.scale) / 2;
                cropEl.zoom.value = 1;
                cropEl.modal.classList.remove('hidden');
                cropEl.modal.classList.add('flex');
                cropDraw();
            };
            img.onerror = function() { toastr.error('Could not read this image'); };
            img.src = URL.createObjectURL(file);
        }

        function closePhotoCropper() {
            cropEl.modal.classList.add('hidden');
            cropEl.modal.classList.remove('flex');
        }

        $('#photoCropZoom').on('input', function() {
            const size = cropEl.canvas.width;
            const cx = (size / 2 - crop.x) / crop.scale, cy = (size / 2 - crop.y) / crop.scale;
            crop.scale = crop.base * parseFloat(this.value);
            crop.x = size / 2 - cx * crop.scale;
            crop.y = size / 2 - cy * crop.scale;
            cropClamp();
            cropDraw();
        });

        (function() {
            let drag = null;
            cropEl.canvas.addEventListener('pointerdown', function(e) {
                drag = { px: e.clientX, py: e.clientY, x: crop.x, y: crop.y };
                this.setPointerCapture(e.pointerId);
            });
            cropEl.canvas.addEventListener('pointermove', function(e) {
                if (!drag) return;
                crop.x = drag.x + e.clientX - drag.px;
                crop.y = drag.y + e.clientY - drag.py;
                cropClamp();
                cropDraw();
            });
            const end = function() { drag = null; };
            cropEl.canvas.addEventListener('pointerup', end);
            cropEl.canvas.addEventListener('pointercancel', end);
        })();

        $('#photoCropCancel').on('click', closePhotoCropper);

        $('#photoCropSave').on('click', function() {
            const view = cropEl.canvas.width;
            // source rectangle (in original image pixels) that is visible in the crop box
            const sx = -crop.x / crop.scale, sy = -crop.y / crop.scale, sw = view / crop.scale;
            const out = Math.min(800, Math.round(sw));
            const c = document.createElement('canvas');
            c.width = c.height = out;
            c.getContext('2d').drawImage(crop.img, sx, sy, sw, sw, 0, 0, out, out);

            // compress: lower the JPEG quality until the file is comfortably under the 2 MB server limit
            const limit = 1.5 * 1024 * 1024;
            const attempt = function(q) {
                c.toBlob(function(blob) {
                    if (blob && blob.size > limit && q > 0.4) return attempt(q - 0.1);
                    closePhotoCropper();
                    uploadPhoto(blob);
                }, 'image/jpeg', q);
            };
            attempt(0.9);
        });

        function uploadPhoto(blob) {
            $('#profilePhotoPreview').attr('src', URL.createObjectURL(blob));

            const formData = new FormData();
            formData.append('photo', blob, 'profile.jpg');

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
                    $('#headerAvatarImg, .js-user-avatar').attr('src', response.url);
                },
                error: function(xhr) {
                    const res = xhr.responseJSON;
                    toastr.error(res && res.message ? res.message : 'Failed to update profile photo');
                }
            });
        }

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
                font_size: { title: 'Text size', selector: '#fontSizeChoice [data-size]', attr: 'size' },
                notif_panel: { title: 'Notification panel', selector: '#notifPanelChoice [data-panel]', attr: 'panel' },
                sidebar_style: { title: 'Sidebar style', selector: '#sidebarStyleChoice [data-sidebar]', attr: 'sidebar' }
            };
            let notifPanel = '{{ $notifPanel }}';
            let sidebarStyle = '{{ $sidebarStyle }}';
            let saved = null;   // what is stored now
            let draft = null;   // what the popup shows

            const readSaved = () => ({
                mode: localStorage.getItem('dark-follow-system') === 'true'
                    ? 'system'
                    : (root.classList.contains('dark') ? 'dark' : 'light'),
                theme_color: root.getAttribute('data-accent'),
                font_size: root.getAttribute('data-font'),
                notif_panel: notifPanel,
                sidebar_style: sidebarStyle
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
                    r.setAttribute('data-font', state.font_size);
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
                if (changed.includes('font_size')) data.font_size = draft.font_size;
                if (changed.includes('notif_panel')) data.notif_panel = draft.notif_panel;
                if (changed.includes('sidebar_style')) data.sidebar_style = draft.sidebar_style;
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
                        sidebarStyle = draft.sidebar_style;
                        saved = Object.assign({}, draft);
                        toggle(false);
                        toastr.success('Preferences saved');
                        // the header bell and the sidebar are rendered by the server, so reload to apply them
                        if (changed.includes('notif_panel') || changed.includes('sidebar_style')) setTimeout(() => window.location.reload(), 800);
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

        passwordForm.on('submit', function(e) {
            e.preventDefault();
            if ($('#btnSavePassword').prop('disabled')) return;

            passwordSaving = true;
            $('#btnSavePassword').prop('disabled', true).text('Updating...');

            $.ajax({
                url: '{{ route('password.update.custom') }}',
                type: 'POST',
                data: passwordForm.serialize(),
                success: function(response) {
                    toastr.success(response.message);
                    toggleChangePasswordModal(false);
                },
                error: function(xhr) {
                    const res = xhr.responseJSON || {};
                    // field problems are shown under the field itself
                    if (res.errors) {
                        Object.entries(res.errors).forEach(([name, messages]) => setPasswordError(name, [].concat(messages)[0]));
                    } else if (xhr.status === 422 && res.message) {
                        setPasswordError('current_password', res.message);
                        passwordField('current_password').trigger('focus').trigger('select');
                    } else if (xhr.status === 419) {
                        toastr.error('Your session has expired. Please refresh the page and try again.');
                    } else if (xhr.status === 0) {
                        toastr.error('Cannot reach the server. Check your connection and try again.');
                    } else {
                        toastr.error(res.message || 'Failed to update password (error ' + xhr.status + ').');
                    }
                },
                complete: function() {
                    passwordSaving = false;
                    $('#btnSavePassword').text('Update password');
                    checkPasswordForm();
                }
            });
        });
    </script>
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

</x-app-layout>
