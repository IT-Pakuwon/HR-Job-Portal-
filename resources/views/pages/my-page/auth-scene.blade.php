<!DOCTYPE html>
{{-- My APP sign-in / forgot / reset: the same "Living Skyline" shell as the website login (components/sky-auth).
     Lives under /my-page so the installed app keeps it inside its scope. --}}
@php($visitor = json_decode((string) request()->cookie('login_visitor'), true)['name'] ?? '')
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My APP')</title>
    <link rel="manifest" href="{{ route('my-page.manifest') }}">
    <meta name="theme-color" content="#0b1330">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="My APP">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa/myapp-180.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/pwa/myapp-192.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { margin: 0; background: #0b1330; font-family: Inter, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
        /* the few things the website login does not have: reset-password strength meter */
        .sl-meter { display: flex; gap: 6px; margin: 10px 2px 6px; }
        .sl-meter span { flex: 1; height: 4px; border-radius: 9px; background: rgba(255,255,255,.18); }
        .sl-meter[data-s="1"] span:nth-child(-n+1) { background: #ef4444; }
        .sl-meter[data-s="2"] span:nth-child(-n+2) { background: #f59e0b; }
        .sl-meter[data-s="3"] span:nth-child(-n+3) { background: #84cc16; }
        .sl-meter[data-s="4"] span { background: #22c55e; }
        .sl-hint { margin: 0 2px; min-height: 1em; font-size: 12px; color: rgba(255,255,255,.7); }
        .sl-hint.good { color: #86efac; } .sl-hint.bad { color: #fca5a5; }
        /* the PWA does not show the "APP System" logo header */
        .sl-card .sl-brand { display: none !important; }
        .sl-card .sl-title { margin-top: 0 !important; }
        /* small wordmark above the heading */
        .sl-card::before { content: "Pakuwon System"; display: flex; width: fit-content; align-items: center; margin: 0 auto 18px; padding: 5px 12px 5px 10px; border-radius: 99px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #fff; }
        .sl-card .sl-title { font-size: 30px; line-height: 1.12; }
        .sl-card .sl-lead { font-size: 14px; }
        .sl-card .sl-in, .sl-card .sl-submit { height: 54px; }
        .sl-card .sl-field > label { font-size: 12.5px; letter-spacing: .01em; color: rgba(255,255,255,.88); }
        .sl-card .sl-submit { box-shadow: 0 10px 24px -10px rgba(2,6,20,.6); font-weight: 700; }
        .sl-card .sl-help { margin-top: 18px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,.12); font-size: 12px; }
        @media (max-width: 980px) { .sl-card { padding: 26px 22px 24px; border-radius: 26px; } .sl-card .sl-title { font-size: 27px; } }
        .sl-card .sl-eye.on .off, .sl-card .sl-eye .off { display: none; } .sl-card .sl-eye.on .open { display: none; } .sl-card .sl-eye.on .off { display: block; }
    </style>
</head>

<body>
    <x-sky-auth :visitor="$visitor">
        <x-slot:greeting>@yield('greeting', 'Sign in to check your pending approvals.')</x-slot:greeting>
        @yield('card')
    </x-sky-auth>

    @livewireScriptConfig
    @stack('scripts')
</body>

</html>
