<!DOCTYPE html>
{{-- My APP sign-in, forgot and reset pages. Lives under /my-page so the installed app can show it without leaving its scope
     (the normal /login is outside it and would open in the phone's browser). --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'My APP')</title>
    <link rel="manifest" href="{{ route('my-page.manifest') }}">
    <meta name="theme-color" content="#0b1a6b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="My APP">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa/myapp-180.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/pwa/myapp-192.png') }}">

    <script>
        // Same theme rules as the rest of the app: follow the device when "Follow device setting" is on, else the saved choice.
        (function() {
            try {
                const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
                if (standalone && localStorage.getItem('dark-follow-system') === null) localStorage.setItem(
                    'dark-follow-system', 'true');
                const mq = window.matchMedia('(prefers-color-scheme: dark)');
                const follow = localStorage.getItem('dark-follow-system') === 'true';
                const dark = follow ? mq.matches : localStorage.getItem('dark-mode') === 'true';
                const apply = d => {
                    document.documentElement.classList.toggle('dark', d);
                    document.documentElement.style.colorScheme = d ? 'dark' : 'light';
                };
                apply(dark);
                mq.addEventListener('change', e => {
                    if (localStorage.getItem('dark-follow-system') === 'true') apply(e.matches);
                });
            } catch (e) {}
        })();
    </script>

    <style>
        :root {
            --bg: #eaf1fb;
            --card: #ffffffb8;
            --fg: #0f172a;
            --muted: #5b6b82;
            --line: #ffffffcc;
            --field: #ffffffd9;
            --fieldline: #cfdaea;
            --err: #dc2626;
            --a1: #06b6d4;
            --a2: #3b82f6;
            --a3: #8b5cf6;
            --blob: .55;
            --link: #2563eb;
        }

        .dark {
            --bg: #060b1a;
            --card: #0e1730b3;
            --fg: #f1f5f9;
            --muted: #93a4bf;
            --line: #ffffff1a;
            --field: #0a1226b3;
            --fieldline: #26334f;
            --err: #f87171;
            --a1: #0891b2;
            --a2: #2563eb;
            --a3: #7c3aed;
            --blob: .5;
            --link: #60a5fa;
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
        }

        body {
            font-family: Inter, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--fg);
            min-height: 100vh;
            min-height: 100dvh;
            overflow-x: hidden;
        }

        /* ---- animated aurora backdrop ---- */
        .sky {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .sky i {
            position: absolute;
            width: 46rem;
            height: 46rem;
            max-width: 130vw;
            max-height: 130vw;
            border-radius: 50%;
            filter: blur(70px);
            opacity: var(--blob);
            will-change: transform;
        }

        .sky i:nth-child(1) {
            background: var(--a1);
            left: -22%;
            top: -18%;
            animation: drift1 22s ease-in-out infinite alternate;
        }

        .sky i:nth-child(2) {
            background: var(--a2);
            right: -28%;
            top: 12%;
            animation: drift2 26s ease-in-out infinite alternate;
        }

        .sky i:nth-child(3) {
            background: var(--a3);
            left: 5%;
            bottom: -30%;
            animation: drift3 30s ease-in-out infinite alternate;
        }

        .sky::after {
            /* fine dot grid fading out toward the bottom */
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(currentColor 1px, transparent 1.2px);
            background-size: 26px 26px;
            color: color-mix(in srgb, var(--fg) 14%, transparent);
            -webkit-mask-image: linear-gradient(#000, transparent 75%);
            mask-image: linear-gradient(#000, transparent 75%);
        }

        @keyframes drift1 { to { transform: translate(18vw, 14vh) scale(1.15); } }
        @keyframes drift2 { to { transform: translate(-16vw, 18vh) scale(.9); } }
        @keyframes drift3 { to { transform: translate(14vw, -16vh) scale(1.2); } }

        .wrap {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        .hero {
            text-align: center;
            padding: calc(2.75rem + env(safe-area-inset-top)) 1.5rem 1.75rem;
        }

        .logo-wrap {
            position: relative;
            display: inline-block;
            animation: float 5s ease-in-out infinite;
        }

        .logo-wrap::before,
        .logo-wrap::after {
            /* soft pulsing halo behind the icon */
            content: "";
            position: absolute;
            inset: -.5rem;
            border-radius: 2rem;
            background: linear-gradient(135deg, var(--a1), var(--a2), var(--a3));
            filter: blur(18px);
            opacity: .55;
            z-index: 0;
            animation: halo 3.2s ease-in-out infinite;
        }

        .logo-wrap::after {
            inset: -1.25rem;
            opacity: .2;
            animation-delay: -1.6s;
        }

        .logo {
            position: relative;
            z-index: 1;
            display: block;
            width: 5.25rem;
            height: 5.25rem;
            border-radius: 1.5rem;
            box-shadow: 0 16px 32px -12px #0f172a99, 0 0 0 1px #ffffff40;
        }

        @keyframes float { 50% { transform: translateY(-6px); } }
        @keyframes halo { 50% { transform: scale(1.12); opacity: .75; } }

        .hero h1 {
            margin: 1.25rem 0 .375rem;
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -.02em;
            background: linear-gradient(100deg, var(--fg) 30%, var(--a2) 70%, var(--a3));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero p {
            margin: 0 auto;
            max-width: 22rem;
            font-size: .875rem;
            line-height: 1.45;
            color: var(--muted);
        }

        .card {
            position: relative;
            width: calc(100% - 2rem);
            max-width: 26rem;
            margin: 0 auto;
            padding: 1.5rem 1.25rem 1.25rem;
            background: var(--card);
            -webkit-backdrop-filter: blur(22px) saturate(1.5);
            backdrop-filter: blur(22px) saturate(1.5);
            border: 1px solid var(--line);
            border-radius: 1.75rem;
            box-shadow: 0 30px 60px -30px #0f172a73, inset 0 1px 0 #ffffff55;
        }

        /* entrance: hero, card and each field rise in one after another */
        .rise {
            animation: rise .6s cubic-bezier(.2, .8, .2, 1) backwards;
            animation-delay: var(--d, 0ms);
        }

        @keyframes rise { from { opacity: 0; transform: translateY(16px); } }

        label {
            display: block;
            margin: 0 0 .375rem;
            font-size: .75rem;
            font-weight: 600;
            color: var(--muted);
        }

        .field {
            margin-bottom: 1rem;
        }

        .ico {
            position: relative;
        }

        .ico > svg {
            position: absolute;
            left: .95rem;
            top: 50%;
            width: 1.1rem;
            height: 1.1rem;
            transform: translateY(-50%);
            color: var(--muted);
            pointer-events: none;
            transition: color .15s;
        }

        .ico:focus-within > svg {
            color: var(--a2);
        }

        .field input[type="text"],
        .field input[type="password"] {
            width: 100%;
            padding: .875rem 1rem .875rem 2.75rem;
            font-size: 1rem;
            color: var(--fg);
            background: var(--field);
            border: 1px solid var(--fieldline);
            border-radius: 1rem;
            outline: none;
            transition: border-color .15s, box-shadow .2s, background .2s;
        }

        .field input::placeholder {
            color: color-mix(in srgb, var(--muted) 70%, transparent);
        }

        .field input:focus {
            border-color: var(--a2);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--a2) 22%, transparent);
        }

        .pw {
            position: relative;
        }

        .pw button {
            position: absolute;
            right: .5rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: .5rem;
            font-size: .75rem;
            font-weight: 600;
            cursor: pointer;
        }

        .row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin: .25rem 0 1.25rem;
            font-size: .8125rem;
        }

        .row label {
            margin: 0;
            display: flex;
            align-items: center;
            gap: .5rem;
            font-weight: 500;
            color: var(--fg);
        }

        .row input[type="checkbox"] {
            accent-color: var(--a2);
            width: 1rem;
            height: 1rem;
        }

        .row a {
            color: var(--link);
            font-weight: 600;
            text-decoration: none;
        }

        .btn {
            position: relative;
            overflow: hidden;
            display: block;
            width: 100%;
            padding: .95rem 1rem;
            font-size: .9375rem;
            font-weight: 700;
            color: #fff;
            border: 0;
            border-radius: 1rem;
            cursor: pointer;
            background: linear-gradient(120deg, var(--a1), var(--a2) 55%, var(--a3));
            background-size: 160% 100%;
            box-shadow: 0 16px 28px -14px var(--a2);
            transition: transform .15s, background-position .5s, box-shadow .2s;
        }

        .btn::after {
            /* light sweep across the button */
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            left: -60%;
            width: 40%;
            background: linear-gradient(100deg, transparent, #ffffff55, transparent);
            transform: skewX(-20deg);
            animation: sweep 4.5s ease-in-out infinite;
        }

        @keyframes sweep { 0%, 55% { left: -60%; } 100% { left: 130%; } }

        .btn:hover {
            background-position: 100% 0;
        }

        .btn:active {
            transform: scale(.98);
        }

        .btn.loading {
            pointer-events: none;
            opacity: .85;
        }

        .btn.loading::before {
            content: "";
            display: inline-block;
            width: .9rem;
            height: .9rem;
            margin: -.15rem .5rem -.15rem 0;
            vertical-align: middle;
            border: 2px solid #ffffff66;
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .err {
            margin: 0 0 1rem;
            padding: .625rem .75rem;
            border-radius: .875rem;
            font-size: .8125rem;
            color: var(--err);
            background: color-mix(in srgb, var(--err) 12%, transparent);
            border: 1px solid color-mix(in srgb, var(--err) 35%, transparent);
            animation: shake .4s;
        }

        @keyframes shake {
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .foot {
            margin: auto 0 0;
            padding: 1.75rem 1rem calc(1.25rem + env(safe-area-inset-bottom));
            text-align: center;
            font-size: .6875rem;
            color: var(--muted);
        }

        .ok {
            margin: 0 0 1rem;
            padding: .625rem .75rem;
            border-radius: .875rem;
            font-size: .8125rem;
            color: #059669;
            background: #05966918;
            border: 1px solid #05966940;
        }

        .dark .ok {
            color: #34d399;
        }

        .lead {
            margin: 0 0 1.125rem;
            font-size: .8125rem;
            line-height: 1.5;
            color: var(--muted);
        }

        .back {
            display: block;
            margin-top: 1rem;
            text-align: center;
            font-size: .8125rem;
            font-weight: 600;
            color: var(--link);
            text-decoration: none;
        }

        .hint {
            margin: .375rem 0 0;
            font-size: .6875rem;
            color: var(--muted);
        }

        /* password strength meter (reset page) */
        .meter {
            display: flex;
            gap: .3rem;
            margin-top: .5rem;
        }

        .meter span {
            flex: 1;
            height: .25rem;
            border-radius: 9999px;
            background: var(--fieldline);
            transition: background .25s;
        }

        .meter[data-s="1"] span:nth-child(-n+1) { background: #ef4444; }
        .meter[data-s="2"] span:nth-child(-n+2) { background: #f59e0b; }
        .meter[data-s="3"] span:nth-child(-n+3) { background: #22c55e; }
        .meter[data-s="4"] span:nth-child(-n+4) { background: #06b6d4; }

        .hint.good { color: #059669; }
        .hint.bad { color: var(--err); }
        .dark .hint.good { color: #34d399; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                animation-delay: 0ms !important;
            }
        }
    </style>
</head>

<body>
    <div class="sky" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="wrap">
        <div class="hero">
            <div class="rise" style="--d:0ms">
                <span class="logo-wrap">
                    <img class="logo"
                        src="{{ asset('images/pwa/myapp-logo.png') }}?v={{ @filemtime(public_path('images/pwa/myapp-logo.png')) }}"
                        alt="My APP">
                </span>
            </div>
            <h1 class="rise" style="--d:90ms">@yield('heading')</h1>
            <p class="rise" style="--d:160ms">@yield('tagline')</p>
        </div>

        @yield('card')

        <div class="foot">&copy; {{ now()->year }} Pakuwon System</div>
    </div>

    <script>
        // Fields rise in one by one after the card, and the submit button shows a spinner so a slow network doesn't look frozen.
        document.querySelectorAll('.card .field, .card .row, .card .btn, .card .back, .card .lead').forEach(function (el, i) {
            el.classList.add('rise');
            el.style.setProperty('--d', (260 + i * 70) + 'ms');
        });
        document.querySelectorAll('form.card').forEach(function (f) {
            f.addEventListener('submit', function () {
                var b = f.querySelector('button[type="submit"]');
                if (b) setTimeout(function () { b.classList.add('loading'); }, 0);
            });
        });
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) document.querySelectorAll('.btn.loading').forEach(function (b) { b.classList.remove('loading'); });
        });
    </script>
    @stack('scripts')
</body>

</html>
