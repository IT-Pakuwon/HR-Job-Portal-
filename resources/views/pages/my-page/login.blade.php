@extends('pages.my-page.auth-scene')

@section('title', 'My APP')

@section('card')
    <form class="card" method="POST" action="{{ route('my-page.login.submit') }}">
        @csrf

        <div class="head"><h2 class="brand">My <b>APP</b></h2></div>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @elseif (session('error'))
            <div class="err">{{ session('error') }}</div>
        @elseif (session('status'))
            <div class="ok">{{ session('status') }}</div>
        @endif

        <div class="fl">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <input id="login" name="login" type="text" value="{{ old('login') }}" placeholder=" " autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus>
            <label for="login">Email or username</label>
        </div>

        <div class="fl">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <input id="password" name="password" type="password" placeholder=" " autocomplete="current-password" required>
            <label for="password">Password</label>
            <button type="button" class="eye" id="togglePw" aria-label="Show password">
                <svg class="open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.6 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
        </div>

        <div class="row">
            <label class="keep"><input class="sw" type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
            <a href="{{ route('my-page.forgot') }}">Forgot password?</a>
        </div>

        <button type="submit" class="go"><span>Let's go</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i></button>
    </form>
@endsection
