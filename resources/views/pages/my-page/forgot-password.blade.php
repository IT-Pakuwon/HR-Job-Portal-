@extends('pages.my-page.auth-scene')

@section('title', 'Forgot password · My APP')

@section('card')
    <h1 class="sl-title">Forgot your password?</h1>
    <p class="sl-lead">Enter your email or username and we'll email you a link to choose a new password.</p>

    @if ($errors->any())
        <div class="sl-error">{{ $errors->first() }}</div>
    @elseif (session('status'))
        <div class="sl-status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('my-page.forgot.submit') }}" style="margin-top:24px">
        @csrf

        <div class="sl-field">
            <label for="login">Email or username</label>
            <div class="sl-in">
                <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6"/></svg>
                <input id="login" name="login" type="text" value="{{ old('login') }}" placeholder="Enter your email or username" autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus>
            </div>
        </div>

        <button type="submit" class="sl-submit">
            Send reset link
            <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M14 6l6 6-6 6"/></svg>
        </button>
    </form>

    <a class="sl-back" href="{{ route('my-page.login') }}">&larr; Back to sign in</a>
@endsection
