<x-authentication-layout>

@php
    // First name of whoever last signed in on this browser, for the greeting
    $visitor     = json_decode((string) request()->cookie('login_visitor'), true);
    $visitorName = $visitor['name'] ?? '';
@endphp

<x-sky-auth :visitor="$visitorName">

    <x-slot:greeting>Let us help you back into your account.</x-slot:greeting>

    <h1 class="sl-title">Forgot password?</h1>
    <p class="sl-lead">Enter your email address and we'll send you a password reset link.</p>

    @if (session('status'))
        <div class="sl-status" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="sl-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" style="margin-top:24px">

        @csrf

        <div class="sl-field">
            <label for="email">Email address</label>
            <div class="sl-in">
                <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="M3.5 7l8.5 6 8.5-6"/>
                </svg>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    placeholder="john.doe@pakuwon.com"
                    required
                    autofocus>
            </div>
        </div>

        <button type="submit" class="sl-submit">
            Send reset link
            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M14 6l6 6-6 6"/>
            </svg>
        </button>

    </form>

    <a href="{{ route('login') }}" class="sl-back">&larr; Back to sign in</a>

    <p class="sl-help">For account activation or access requests, contact the IT Department.</p>

</x-sky-auth>

</x-authentication-layout>
