@extends('pages.my-page.auth-scene')

@section('title', 'Forgot password · My APP')

@section('card')
    <form class="card" method="POST" action="{{ route('my-page.forgot.submit') }}">
        @csrf

        <div class="head"><h2 class="brand">My <b>APP</b></h2></div>
        <h3 class="title">Forgot your password?</h3>
        <p class="lead">Enter your email or username and we'll email you a link to choose a new password.</p>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @elseif (session('status'))
            <div class="ok">{{ session('status') }}</div>
        @endif

        <div class="fl">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <input id="login" name="login" type="text" value="{{ old('login') }}" placeholder=" " autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus>
            <label for="login">Email or username</label>
        </div>

        <button type="submit" class="go" style="margin-top:22px"><span>Send reset link</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i></button>
        <a class="back" href="{{ route('my-page.login') }}">&larr; Back to sign in</a>
    </form>
@endsection
