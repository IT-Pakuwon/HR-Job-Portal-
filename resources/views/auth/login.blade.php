<x-authentication-layout>

@php
    // Who last signed in on this browser: name, username and time. Empty for a first visit.
    $visitor     = json_decode((string) request()->cookie('login_visitor'), true);
    $visitorName = $visitor['name'] ?? '';
    $hasApproval = !empty($visitor['user']);
    // Last sign-in time comes from the database (any device); the cookie time is only a fallback.
    $lastAt = (int) ($visitor['at'] ?? 0);
    if ($hasApproval) {
        $dbLast = \App\Models\User::where('username', $visitor['user'])->value('last_login_at');
        if ($dbLast) {
            $lastAt = \Illuminate\Support\Carbon::parse($dbLast)->timestamp;
        }
    }
    $apprText    = $hasApproval ? 'Checking your pending approvals…' : 'Sign in to check your pending approvals.';
@endphp

<x-sky-auth :visitor="$visitorName">

    <x-slot:greeting><span class="sl-approval">{{ $apprText }}</span></x-slot:greeting>

    <h1 class="sl-title">Welcome back{{ $visitorName ? ', ' . $visitorName : '' }}</h1>
    @if ($visitorName)
        {{-- The script swaps this text for the last sign-in time --}}
        <p class="sl-lead" id="slLast" data-at="{{ $lastAt ?: '' }}">Sign in with your company account.</p>
        <p class="sl-notyou">
            <a href="{{ route('login', ['forget' => 1]) }}" onclick="localStorage.removeItem('app_saved_login')">Not {{ $visitorName }}?</a>
        </p>
    @else
        <p class="sl-lead">Sign in with your company account.</p>
    @endif

    {{-- Small screens hide the greeting, so the approval line is repeated here --}}
    @if ($hasApproval)
        <div class="sl-appr sl-approval">{{ $apprText }}</div>
    @endif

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

</x-sky-auth>

<script>
(function visitorDetails() {
    // "You last signed in yesterday at 17:02."
    const last = document.getElementById('slLast');
    if (last && Number(last.dataset.at)) {
        const at   = new Date(Number(last.dataset.at) * 1000);
        const days = Math.round((new Date().setHours(0, 0, 0, 0) - new Date(at).setHours(0, 0, 0, 0)) / 864e5);
        const day  = days === 0 ? 'today'
                   : days === 1 ? 'yesterday'
                   : days < 7 ? 'on ' + at.toLocaleDateString('en-GB', { weekday: 'long' })
                   : 'on ' + at.toLocaleDateString('en-GB', { day: 'numeric', month: 'long' });

        last.textContent = 'You last signed in ' + day + ' at '
            + at.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) + '.';
    }

    // Waiting approvals, loaded after the page so sign-in is never held up
    if (@js($hasApproval)) {
        const show = text => document.querySelectorAll('.sl-approval').forEach(el => el.textContent = text);

        fetch(@js(route('login.approvals')), { headers: { Accept: 'application/json' } })
            .then(r => r.ok ? r.json() : Promise.reject())
            .then(({ waiting }) => {
                if (typeof waiting !== 'number') return Promise.reject();

                show(waiting === 0 ? 'All your approvals are done.'
                   : waiting === 1 ? '1 document is waiting for your approval.'
                   : waiting + ' documents are waiting for your approval.');
            })
            .catch(() => show('Sign in to check your pending approvals.'));
    }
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
