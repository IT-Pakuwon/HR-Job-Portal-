@extends('pages.my-page.auth-scene')

@section('title', 'My APP')

@section('card')
    @php($visitor = json_decode((string) request()->cookie('login_visitor'), true)['name'] ?? '')

    <h1 class="sl-title">Welcome back{{ $visitor ? ', ' . $visitor : '' }}</h1>
    <p class="sl-lead">Sign in with your company account.</p>

    @if ($errors->any())
        <div class="sl-error">{{ $errors->first() }}</div>
    @elseif (session('error'))
        <div class="sl-error">{{ session('error') }}</div>
    @elseif (session('status'))
        <div class="sl-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('my-page.login.submit') }}" style="margin-top:24px" x-data="{ busy: false }" @submit="busy = true">
        @csrf

        <div class="sl-field">
            <label for="login">Email or username</label>
            <div class="sl-in">
                <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6"/></svg>
                <input id="login" name="login" type="text" value="{{ old('login') }}" placeholder="Enter your email or username" autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus>
            </div>
        </div>

        <div class="sl-field" x-data="{ show: false }">
            <label for="password">Password</label>
            <div class="sl-in">
                <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                <input id="password" name="password" type="password" x-bind:type="show ? 'text' : 'password'" placeholder="Enter your password" autocomplete="current-password" required>
                <button type="button" class="sl-eye" @click="show = !show" aria-label="Show or hide password">
                    <svg x-show="!show" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.1A9.8 9.8 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.1 4.1M6.4 6.4A17 17 0 002 12s3.5 7 10 7a9.8 9.8 0 004.9-1.3"/></svg>
                </button>
            </div>
        </div>

        <div class="sl-row">
            <label><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
            <a href="{{ route('my-page.forgot') }}">Forgot password?</a>
        </div>

        <button type="submit" class="sl-submit" :style="busy ? 'opacity:.7;pointer-events:none' : ''">
            Sign in
            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M14 6l6 6-6 6"/></svg>
        </button>
    </form>

    <p class="sl-help">For account activation or access requests, contact the IT Department.</p>
@endsection
