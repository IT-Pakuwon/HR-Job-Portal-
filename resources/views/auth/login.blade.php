<x-authentication-layout>

<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;500;700&display=swap" rel="stylesheet">

{{-- Living Skyline: styles are plain CSS (prefix sl-) so this page does not depend on a Tailwind rebuild --}}
<style>
    .sl-root { --sl-mute:rgba(255,255,255,.7); --sl-line:rgba(255,255,255,.16); --sl-input:rgba(255,255,255,.08); --sl-focus:#8fc2ff; --sl-ring:rgba(143,194,255,.2); --sl-link:#a9d0ff;
        position:fixed; inset:0; z-index:10; overflow-y:auto; overflow-x:hidden; background:#0b1330; color:#fff; }

    .sl-sky { position:fixed; inset:0; width:100%; height:100%; display:block; }
    .sl-ui { position:relative; min-height:100%; display:grid; grid-template-columns:1fr auto; gap:40px; padding:100px clamp(24px,4.5vw,72px) 36px; }

    /* Endless strip of modules */
    .sl-marquee { position:absolute; top:0; left:0; right:0; z-index:2; height:66px; display:flex; overflow:hidden; background:rgba(5,9,22,.28); border-bottom:1px solid rgba(255,255,255,.1);
        -webkit-mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent); mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent); }
    .sl-track { display:flex; width:max-content; animation:sl-slide 110s linear infinite; }
    .sl-marquee:hover .sl-track { animation-play-state:paused; }
    .sl-group { display:flex; flex:none; align-items:center; justify-content:space-around; gap:30px; min-width:100vw; padding-right:30px; }
    .sl-item { display:flex; align-items:center; gap:9px; font-size:13px; font-weight:500; white-space:nowrap; color:rgba(255,255,255,.82); transition:color .2s; }
    .sl-item:hover { color:#fff; }
    .sl-item::after { content:''; width:4px; height:4px; border-radius:99px; background:#6fb4ff; margin-left:21px; } /* dot between items */
    @keyframes sl-slide { to { transform:translateX(-50%); } }

    .sl-left { display:flex; flex-direction:column; justify-content:space-between; align-items:flex-start; gap:24px; min-width:0; }
    .sl-time { font-family:Sora,Inter,sans-serif; font-weight:300; font-size:clamp(64px,8vw,128px); letter-spacing:-.055em; line-height:1; margin-top:1vh;min-height:1em; text-shadow:0 4px 30px rgba(0,0,0,.2); font-variant-numeric:tabular-nums; }
    .sl-greet { font-family:Sora,Inter,sans-serif; font-size:clamp(22px,2.2vw,34px); font-weight:500; margin-top:10px; text-shadow:0 2px 20px rgba(0,0,0,.35); }
    /* Clock button on the left edge; opens the time slider */
    .sl-dock { position:fixed; left:0; bottom:32px; z-index:3; display:flex; align-items:center; gap:10px; }
    .sl-dock [x-cloak] { display:none !important; }
    .sl-clock { width:52px; height:52px; display:grid; place-items:center; border-radius:0 16px 16px 0; background:rgba(5,9,22,.65); color:#fff; backdrop-filter:blur(10px); transition:width .25s, background .2s, color .2s; }
    .sl-clock:hover { width:62px; }
    .sl-clock[aria-expanded="true"] { background:#fff; color:#0b1020; }
    .sl-scrub { display:flex; align-items:center; gap:14px; background:rgba(5,9,22,.65); border-radius:99px; padding:10px 10px 10px 20px; font-size:12px; font-weight:500; white-space:nowrap; backdrop-filter:blur(10px); }
    .sl-scrub input { width:190px; accent-color:#ffd08a; cursor:pointer; }
    .sl-scrub button { background:#fff; color:#0b1020; border-radius:99px; padding:6px 14px; font-weight:600; }

    .sl-right { display:flex; align-items:center; justify-content:center; }
    /* Frosted glass card: dark tint keeps the white text readable against a bright daytime sky */
    .sl-card { width:440px; max-width:100%; color:#fff; border-radius:30px; padding:42px 40px; background:rgba(12,18,42,.52); border:1px solid rgba(255,255,255,.16);
        -webkit-backdrop-filter:blur(26px) saturate(1.4); backdrop-filter:blur(26px) saturate(1.4); box-shadow:0 40px 80px -30px rgba(2,6,20,.55); animation:sl-rise .9s cubic-bezier(.2,.7,.2,1) backwards; }
    @keyframes sl-rise { from { opacity:0; transform:translateY(20px); } }

    .sl-brand { display:flex; align-items:center; gap:12px; font-weight:600; }
    .sl-brand img { height:42px; width:auto; }

    .sl-title { font-family:Sora,Inter,sans-serif; font-size:34px; font-weight:700; letter-spacing:-.03em; line-height:1.15; margin-top:30px; }
    .sl-lead { margin-top:8px; font-size:15px; color:var(--sl-mute); }
    .sl-status { margin-top:18px; border-radius:14px; border:1px solid rgba(74,222,128,.35); background:rgba(34,197,94,.16); color:#bbf7d0; padding:12px 16px; font-size:13px; }

    .sl-field + .sl-field { margin-top:14px; }
    .sl-field > label { display:block; font-size:13px; font-weight:600; margin-bottom:8px; }
    .sl-in { display:flex; align-items:center; height:56px; border-radius:14px; border:1px solid var(--sl-line); background:var(--sl-input); transition:border-color .2s, box-shadow .2s; }
    .sl-in:focus-within { border-color:var(--sl-focus); box-shadow:0 0 0 4px var(--sl-ring); }
    .sl-in > svg { flex:none; margin-left:18px; color:var(--sl-mute); }
    .sl-in input { flex:1; min-width:0; height:100%; padding:0 14px; border:0; background:transparent; color:#fff; font-size:15px; outline:0; }
    .sl-in input:focus { border:0; box-shadow:none; outline:0; }
    .sl-in input::placeholder { color:var(--sl-mute); }
    /* Browser autofill: delaying its background change keeps the field see-through */
    .sl-in input:-webkit-autofill { -webkit-text-fill-color:#fff; caret-color:#fff; transition:background-color 9999s ease-out; }
    .sl-eye { flex:none; width:52px; height:100%; display:grid; place-items:center; color:var(--sl-mute); }
    .sl-eye:hover { color:#fff; }

    .sl-row { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:18px; font-size:13.5px; }
    .sl-row label { display:flex; gap:9px; align-items:center; cursor:pointer; color:var(--sl-mute); }
    .sl-row input { width:16px; height:16px; border-radius:4px; background-color:rgba(255,255,255,.12); border-color:rgba(255,255,255,.4); color:#3b82f6; cursor:pointer; --tw-ring-offset-color:transparent; }
    .sl-row a { color:var(--sl-link); font-weight:600; white-space:nowrap; }
    .sl-row a:hover { text-decoration:underline; }

    .sl-submit { width:100%; height:56px; margin-top:22px; border-radius:14px; background:#fff; color:#0d1430; font-weight:600; font-size:15px; display:flex; align-items:center; justify-content:center; gap:10px; transition:transform .15s, filter .2s; }
    .sl-submit:hover { filter:brightness(.94); }
    .sl-submit:active { transform:scale(.98); }
    .sl-submit svg { transition:transform .2s; }
    .sl-submit:hover svg { transform:translateX(5px); }
    .sl-help { margin-top:22px; font-size:12.5px; line-height:1.6; color:var(--sl-mute); text-align:center; }

    /* Larger screens: scale the whole card up (needs the height too, so it never gets cut off) */
    @media (min-width:1440px) and (min-height:760px) { .sl-card { zoom:1.15; } }
    @media (min-width:1800px) and (min-height:900px) { .sl-card { zoom:1.3; } }
    @media (min-width:2400px) and (min-height:1200px) { .sl-card { zoom:1.5; } }

    /* Small screens: the card over the skyline */
    @media (max-width:980px) {
        /* minmax(0,1fr) and width:100% stop the card pushing past the right edge; equal top and bottom padding centres it */
        .sl-ui { grid-template-columns:minmax(0,1fr); padding:86px 16px; }
        .sl-left { display:none; }
        .sl-right { min-width:0; }
        .sl-card { width:100%; max-width:420px; padding:28px 24px; }
        .sl-dock { bottom:16px; }
        .sl-scrub input { width:120px; }
    }
    @media (prefers-reduced-motion:reduce) {
        .sl-card, .sl-track { animation:none; }
        .sl-submit svg { transition:none; }
    }
</style>

<div class="sl-root" id="slRoot">

    {{-- A city that follows the time of day --}}
    <canvas class="sl-sky" id="slSky" aria-hidden="true"></canvas>

    {{-- Endless strip of modules --}}
    @php
        // Module name => icon (static SVG shapes)
        $modules = [
            'Purchase Requisition' => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h3l2.4 12h11l2-8.5H6.4"/>',
            'Item Request'         => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3.3 8.2L12 13l8.7-4.8M12 13v8"/>',
            'Digital Approval'     => '<path d="M9 12.5l2.2 2.2L15.5 10"/><rect x="3.5" y="3.5" width="17" height="17" rx="4"/>',
            'IT Support'           => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8.5 20h7M12 16v4"/>',
            'GA Support'           => '<path d="M4 16v-4.5L6 6h12l2 5.5V16H4z"/><path d="M4 11.5h16M7 16v2.5M17 16v2.5"/>',
            'Recruitment'          => '<circle cx="9" cy="8" r="3.5"/><path d="M2.8 20c.6-3.6 3-5.4 6.2-5.4s5.6 1.8 6.2 5.4M16 4.8a3.5 3.5 0 010 6.4M18 14.9c2 .7 3 2.4 3.3 5.1"/>',
            'Operation'            => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7"/>',
            'Event & Voucher'      => '<path d="M3 7.5h18V11a2 2 0 000 4v1.5H3V15a2 2 0 000-4V7.5z"/><path d="M14.5 8v8" stroke-dasharray="2 2"/>',
            'Tenancy Support'      => '<path d="M4.5 12.5V20h15v-7.5M3 9.5L5 4h14l2 5.5a3 3 0 01-6 0 3 3 0 01-6 0 3 3 0 01-6 0zM10 20v-4.5h4V20"/>',
            'Legal Lease'          => '<path d="M12 4v16M7.5 20h9M5 7h14M5 7l-2.5 6a2.6 2.6 0 005 0L5 7zM19 7l-2.5 6a2.6 2.6 0 005 0L19 7z"/>',
            'Vendor Support'       => '<path d="M2.5 6h11v11.5h-2.7M5.2 17.5H2.5V6M13.5 10h4.5l3.5 3.8v3.7h-2.7M13.5 17.5h1.8"/><circle cx="8" cy="17.5" r="2"/><circle cx="17" cy="17.5" r="2"/>',
        ];
    @endphp

    <div class="sl-marquee">
        <div class="sl-track">
            {{-- Two identical groups make the loop seamless --}}
            @foreach ([false, true] as $isCopy)
                <div class="sl-group" @if ($isCopy) aria-hidden="true" @endif>
                    @foreach ([1, 2] as $repeat)
                        @foreach ($modules as $name => $icon)
                            <span class="sl-item">
                                <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                                {{ $name }}
                            </span>
                        @endforeach
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    {{-- Time of day: clock button on the left edge --}}
    <div
        class="sl-dock"
        x-data="{ open: false }"
        @click.outside="open = false"
        @keydown.escape.window="open = false">

        <button
            type="button"
            class="sl-clock"
            @click="open = !open"
            aria-expanded="false"
            x-bind:aria-expanded="open.toString()"
            aria-label="Adjust the time of day"
            title="Adjust the time of day">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3.5 2"/>
            </svg>
        </button>

        <div class="sl-scrub" x-show="open" x-cloak x-transition.origin.left>
            <label for="slHour">Time of day</label>
            <input type="range" id="slHour" min="0" max="23.75" step="0.25">
            <button type="button" id="slNow">Now</button>
        </div>
    </div>

    <div class="sl-ui">

        {{-- Clock and greeting --}}
        <div class="sl-left">
            <div>
                <div class="sl-time" id="slTime"></div>
                <h2 class="sl-greet"><span id="slGreet">Welcome</span>. The city is at work.</h2>
            </div>
        </div>

        {{-- Sign-in card --}}
        <div class="sl-right">
            <div class="sl-card">

                <div class="sl-brand">
                    <img src="{{ asset('images/Logo Pakuwon.png') }}" alt="Pakuwon Group">
                    APP System
                </div>

                <h1 class="sl-title">Welcome back</h1>
                <p class="sl-lead">Sign in with your company account.</p>

                @if(session('status'))
                    <div class="sl-status">{{ session('status') }}</div>
                @endif

                <form
                    method="POST"
                    action="{{ route('login') }}"
                    x-data="loginForm()"
                    @submit="onSubmit"
                    style="margin-top:24px">

                    @csrf

                    <div class="sl-field">
                        <label for="login_input">Email or username</label>
                        <div class="sl-in">
                            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5"/>
                                <path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6"/>
                            </svg>
                            <input
                                type="text"
                                name="login"
                                id="login_input"
                                x-model="loginVal"
                                value="{{ old('login') }}"
                                autocomplete="username"
                                placeholder="Enter your email or username"
                                required
                                autofocus>
                        </div>
                    </div>

                    <div class="sl-field" x-data="{ show: false }">
                        <label for="password_input">Password</label>
                        <div class="sl-in">
                            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="9" rx="2"/>
                                <path d="M8 11V8a4 4 0 018 0v3"/>
                            </svg>
                            <input
                                type="password"
                                x-bind:type="show ? 'text' : 'password'"
                                name="password"
                                id="password_input"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                required>

                            <button type="button" class="sl-eye" @click="show = !show" aria-label="Show or hide password">
                                <svg x-show="!show" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="show" x-cloak width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.1A9.8 9.8 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.1 4.1M6.4 6.4A17 17 0 002 12s3.5 7 10 7a9.8 9.8 0 004.9-1.3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="sl-row">
                        <label>
                            <input type="checkbox" name="remember" id="remember" x-model="remember">
                            Keep me signed in
                        </label>
                        <a href="{{ route('password.request') }}">Forgot password?</a>
                    </div>

                    <button type="submit" class="sl-submit">
                        Sign in
                        <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M14 6l6 6-6 6"/>
                        </svg>
                    </button>

                </form>

                <p class="sl-help">For account activation or access requests, contact the IT Department.</p>

            </div>
        </div>

    </div>

</div>


<script>
(function livingSkyline() {
    const root   = document.getElementById('slRoot');
    const canvas = document.getElementById('slSky');
    if (!root || !canvas) return;

    const ctx    = canvas.getContext('2d');
    const timeEl = document.getElementById('slTime');
    const greet  = document.getElementById('slGreet');
    const slider = document.getElementById('slHour');
    const still  = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // [hour, sky top, sky bottom, far buildings, middle, near, night amount]
    const KEYS = [
        [0,     '#040816', '#1a2a55', '#18264c', '#101b38', '#070d1f', 1],
        [5,     '#101a40', '#54447a', '#2c2e58', '#1b1e40', '#0c1027', .85],
        [6.5,   '#34497f', '#f6ac7c', '#7d6486', '#4e446a', '#242240', .35],
        [9,     '#2468b4', '#bfe3f7', '#7ba5c9', '#48749e', '#203f60', 0],
        [15,    '#2566ae', '#d3e8f4', '#84a8c6', '#4d7297', '#233e5c', 0],
        [17.75, '#2f3b78', '#f79a5e', '#87587a', '#533b63', '#261c38', .45],
        [19.5,  '#0c1338', '#58407a', '#272b5a', '#181c40', '#0a0e25', .9],
        [24,    '#040816', '#1a2a55', '#18264c', '#101b38', '#070d1f', 1],
    ];

    const mix = (a, b, t) => {
        const rgb = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
        const from = rgb(a), to = rgb(b);
        return 'rgb(' + from.map((v, i) => Math.round(v + (to[i] - v) * t)).join(',') + ')';
    };

    function palette(hour) {
        const i = KEYS.findIndex((k, n) => hour >= k[0] && hour <= KEYS[n + 1][0]);
        const a = KEYS[i], b = KEYS[i + 1], t = (hour - a[0]) / (b[0] - a[0]);
        return {
            top:    mix(a[1], b[1], t),
            bottom: mix(a[2], b[2], t),
            layers: [3, 4, 5].map(c => mix(a[c], b[c], t)),
            night:  a[6] + (b[6] - a[6]) * t,
        };
    }

    // Seeded random, so the city keeps the same shape on every visit and resize
    let seed = 7;
    const rand = () => (seed = (seed * 16807) % 2147483647) / 2147483647;

    let W = 0, H = 0, layers = [], stars = [];
    let manualHour = null, mouseX = .5, drift = .5, lastDraw = 0;

    // Bird flocks. start = first position (share of width), y = height (share), dir = 1 right, -1 left
    const flocks = [
        { count: 7, size: 10, speed: 42, start: .30, y: .30, dir: 1 },
        { count: 5, size: 6,  speed: 26, start: .62, y: .42, dir: 1 },
        { count: 3, size: 13, speed: 55, start: .80, y: .17, dir: -1 },
    ].map(f => ({ ...f, x: null, phases: Array.from({ length: f.count }, () => Math.random() * 6.28) }));

    function drawBirds(time, step, night) {
        // Full by day, fading out through dusk, gone at night
        const visible = Math.max(0, Math.min(1, (.75 - night) / .5));
        if (still || !visible) return;

        ctx.save();
        ctx.globalAlpha = visible * .75;
        ctx.strokeStyle = '#141a33';
        ctx.lineCap     = 'round';
        ctx.lineJoin    = 'round';

        flocks.forEach(f => {
            if (f.x === null) f.x = f.start * W;
            f.x += f.speed * f.dir * step;

            // Once the whole flock has left the screen, bring it back from the other side
            const trail = f.count * f.size * 2 + 60;
            if (f.dir > 0 && f.x > W + trail) { f.x = -60; f.y = .12 + Math.random() * .32; }
            if (f.dir < 0 && f.x < -trail)    { f.x = W + 60; f.y = .12 + Math.random() * .32; }

            for (let k = 0; k < f.count; k++) {
                // V formation: bird 0 leads, the others alternate on each side behind it
                const rank  = Math.ceil(k / 2);
                const side  = k % 2 ? 1 : -1;
                const phase = f.phases[k];
                const x     = f.x - f.dir * rank * f.size * 2.8 + Math.sin(time * .7 + phase) * 4;
                const y     = f.y * H + side * rank * f.size * 1.3 + Math.sin(time * 1.3 + phase) * 5;

                // Wing beat, softening now and then into a glide
                const beat = Math.sin(time * (9 - f.size * .3) + phase) * (.6 + .4 * Math.sin(time * .5 + phase));
                const lift = f.size * .75 * beat;

                ctx.lineWidth = Math.max(1.2, f.size * .2);
                ctx.beginPath();
                ctx.moveTo(x - f.size, y - lift);
                ctx.quadraticCurveTo(x - f.size * .45, y - lift * .5 - f.size * .35, x, y);
                ctx.quadraticCurveTo(x + f.size * .45, y - lift * .5 - f.size * .35, x + f.size, y - lift);
                ctx.stroke();
            }
        });

        ctx.restore();
    }

    const currentHour = () => {
        if (manualHour !== null) return manualHour;
        const now = new Date();
        return now.getHours() + now.getMinutes() / 60;
    };

    // Airplane. gap = longest extra distance flown off screen before coming back
    const plane = { x: null, y: .11, start: .46, dir: 1, speed: 75, margin: 320, gap: 900, minY: .06, rangeY: .16 };

    function fly(craft, step) {
        if (craft.x === null) craft.x = craft.start * W;
        craft.x += craft.speed * craft.dir * step;

        const gone = craft.dir > 0 ? craft.x > W + craft.margin : craft.x < -craft.margin;
        if (!gone) return;

        // Next flight: random direction and height, after a short wait off screen
        craft.dir = Math.random() > .5 ? 1 : -1;
        const away = craft.margin + Math.random() * craft.gap;
        craft.x = craft.dir > 0 ? -away : W + away;
        craft.y = craft.minY + Math.random() * craft.rangeY;
    }

    const shape = (color, points) => {
        ctx.fillStyle = color;
        ctx.beginPath();
        points.forEach(([px, py], i) => i ? ctx.lineTo(px, py) : ctx.moveTo(px, py));
        ctx.closePath();
        ctx.fill();
    };

    const lamp = (x, y, color, radius = 2.2) => {
        ctx.save();
        ctx.fillStyle = ctx.shadowColor = color;
        ctx.shadowBlur = 12;
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, 7);
        ctx.fill();
        ctx.restore();
    };

    function drawPlane(time, step, night) {
        if (still) return;
        fly(plane, step);

        const body = mix('#f4f6fb', '#46557f', night);
        const wing = mix('#cfd7e8', '#323f66', night);

        ctx.save();
        ctx.translate(plane.x, plane.y * H + Math.sin(time * .8) * 3);
        ctx.scale(plane.dir, 1); // drawn facing right, mirrored when flying left

        // Vapour trail, mostly seen in daylight
        const trail = ctx.createLinearGradient(-300, 0, -42, 0);
        trail.addColorStop(0, 'rgba(255,255,255,0)');
        trail.addColorStop(1, 'rgba(255,255,255,' + (.55 - .4 * night) + ')');
        ctx.fillStyle = trail;
        ctx.fillRect(-300, 0, 258, 2.5);

        shape(wing, [[2, -2], [-14, -17], [-8, -17], [14, -2]]);    // far wing
        shape(body, [[-30, -3], [-41, -20], [-33, -20], [-18, -4]]); // tail fin

        // Fuselage
        ctx.fillStyle = body;
        ctx.beginPath();
        ctx.moveTo(-40, -3);
        ctx.lineTo(24, -6);
        ctx.quadraticCurveTo(44, -4, 44, 0);
        ctx.quadraticCurveTo(42, 5, 24, 6);
        ctx.lineTo(-26, 5);
        ctx.closePath();
        ctx.fill();

        shape(wing, [[6, 2], [-18, 21], [-10, 21], [20, 2]]);       // near wing
        shape(wing, [[-31, 1], [-43, 9], [-37, 9], [-23, 1]]);      // tail plane

        // Cabin windows
        ctx.fillStyle = night > .4 ? '#ffd28c' : '#35507a';
        for (let wx = -20; wx <= 24; wx += 6) ctx.fillRect(wx, -2.5, 2.5, 2.5);

        // Navigation lights
        lamp(-14, 21, '#ff4b4b');
        if (time % 1.4 < .12) lamp(-38, -20, '#ffffff', 3);

        ctx.restore();
    }

    function build() {
        const ratio = window.devicePixelRatio || 1;
        W = canvas.clientWidth;
        H = canvas.clientHeight;
        if (!W || !H) return;

        canvas.width  = W * ratio;
        canvas.height = H * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        seed = 7;
        stars = Array.from({ length: 130 }, () => ({ x: rand() * W, y: rand() * H * .6, r: rand() * 1.2 + .3, p: rand() * 6 }));

        // [min height, extra height, min width, max width], far to near
        layers = [[.24, .50, 46, 80], [.16, .42, 60, 104], [.07, .24, 80, 150]].map(([lo, hi, min, max]) => {
            const list = [];
            for (let x = -50; x < W + 50;) {
                const w = min + rand() * (max - min);
                const h = H * (lo + rand() * (hi - lo));
                const windows = [];
                for (let wy = 14; wy < h - 12; wy += 15) {
                    for (let wx = 9; wx < w - 12; wx += 13) {
                        windows.push({ x: wx, y: wy, r: rand(), warm: rand() > .28 });
                    }
                }
                list.push({ x, w, h, windows, crown: rand() });
                x += w + rand() * 14 - 4;
            }
            return list;
        });
    }

    function draw(ms) {
        requestAnimationFrame(draw);

        const resized = canvas.clientWidth !== W || canvas.clientHeight !== H;
        // About 30 frames per second is enough here and easier on laptops
        if (!resized && ms - lastDraw < (still ? 500 : 32)) return;
        // Seconds since the last frame, capped so nothing jumps after switching tabs
        const step = Math.min((ms - lastDraw) / 1000, .1);
        lastDraw = ms;
        if (resized) build();
        if (!W || !H) return;

        const hour = currentHour();
        const c    = palette(hour);
        const time = still ? 0 : ms / 1000;
        drift += (mouseX - drift) * (still ? 0 : .08);

        const sky = ctx.createLinearGradient(0, 0, 0, H);
        sky.addColorStop(0, c.top);
        sky.addColorStop(.85, c.bottom);
        ctx.fillStyle = sky;
        ctx.fillRect(0, 0, W, H);

        // Stars
        ctx.fillStyle = '#fff';
        stars.forEach(s => {
            ctx.globalAlpha = c.night * (.45 + .45 * Math.sin(time * 1.3 + s.p));
            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, 7);
            ctx.fill();
        });
        ctx.globalAlpha = 1;

        // Sun by day, moon by night
        const day = hour >= 6 && hour < 18;
        const p   = day ? (hour - 6) / 12 : ((hour + 6) % 24) / 12;
        ctx.shadowBlur  = 60;
        ctx.shadowColor = day ? '#ffd9a0' : '#bcd0ff';
        ctx.fillStyle   = day ? '#ffe9c2' : '#eaf0ff';
        ctx.beginPath();
        ctx.arc(W * (.1 + .5 * p), H * (.62 - Math.sin(Math.PI * p) * .46), day ? 34 : 23, 0, 7);
        ctx.fill();
        ctx.shadowBlur = 0;

        // Plane and birds are drawn before the buildings, so they pass behind the taller towers
        drawPlane(time, step, c.night);
        drawBirds(time, step, c.night);

        // Buildings
        layers.forEach((list, l) => {
            const shift = (.5 - drift) * [10, 24, 44][l];
            list.forEach((b, n) => {
                const x = b.x + shift, y = H - b.h;

                ctx.fillStyle = c.layers[l];
                ctx.fillRect(x, y, b.w, b.h);
                if (b.crown > .7) ctx.fillRect(x + b.w * .22, y - 16, b.w * .56, 16);

                if (b.crown > .86) {
                    ctx.fillRect(x + b.w / 2 - 1, y - 52, 2, 38);
                    ctx.fillStyle = 'rgba(255,75,75,' + (.3 + .7 * Math.abs(Math.sin(time * 1.8 + n))) + ')';
                    ctx.beginPath();
                    ctx.arc(x + b.w / 2, y - 53, 2.5, 0, 7);
                    ctx.fill();
                }

                b.windows.forEach(w => {
                    const flicker = .5 + .5 * Math.sin(time * .12 + w.r * 400);
                    const lit = w.r < c.night * (.34 + .22 * flicker);
                    ctx.fillStyle   = lit ? (w.warm ? '#ffd28c' : '#9fd8ff') : 'rgba(255,255,255,.07)';
                    ctx.globalAlpha = lit ? [.45, .7, .95][l] : 1;
                    ctx.fillRect(x + w.x, y + w.y, 5, 7);
                    ctx.globalAlpha = 1;
                });
            });
        });
    }

    function updateClock() {
        const hour = currentHour();
        const h = Math.floor(hour);
        const m = Math.floor((hour - h) * 60 + .01);

        timeEl.textContent = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        greet.textContent  = h >= 5 && h < 12 ? 'Good morning'
                           : h >= 12 && h < 17 ? 'Good afternoon'
                           : h >= 17 && h < 21 ? 'Good evening'
                           : 'Good night';

        if (manualHour === null) slider.value = Math.floor(hour * 4) / 4;
    }

    slider.addEventListener('input', () => { manualHour = Number(slider.value); updateClock(); });
    document.getElementById('slNow').addEventListener('click', () => { manualHour = null; updateClock(); });
    root.addEventListener('mousemove', e => { mouseX = e.clientX / window.innerWidth; });

    updateClock();
    setInterval(updateClock, 1000);
    requestAnimationFrame(draw);
})();
</script>

<script>
function loginForm() {
    const SAVED_KEY = 'app_saved_login';
    const saved     = localStorage.getItem(SAVED_KEY) || '';

    return {
        loginVal: @js(old('login')) || saved,
        remember: !!saved,

        onSubmit() {
            if (this.remember && this.loginVal.trim()) {
                localStorage.setItem(SAVED_KEY, this.loginVal.trim());
            } else {
                localStorage.removeItem(SAVED_KEY);
            }
        },
    };
}
</script>

@if ($errors->any())
<script>
document.addEventListener('DOMContentLoaded', () => {

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'error',
        title: 'Unable to sign in',
        text: 'Invalid username or password.',
        timer: 5000,
        timerProgressBar: true,
        showConfirmButton: false,
        showCloseButton: true,
        background: document.documentElement.classList.contains('dark')
            ? '#111827'
            : '#ffffff',
        color: document.documentElement.classList.contains('dark')
            ? '#f8fafc'
            : '#111827'
    });

});
</script>
@endif

@if (session('error'))
<script>
document.addEventListener('DOMContentLoaded', () => {

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'warning',
        title: @json(session('error')),
        timer: 5000,
        timerProgressBar: true,
        showConfirmButton: false,
        showCloseButton: true,
        background: document.documentElement.classList.contains('dark')
            ? '#111827'
            : '#ffffff',
        color: document.documentElement.classList.contains('dark')
            ? '#f8fafc'
            : '#111827'
    });

});
</script>
@endif

</x-authentication-layout>
