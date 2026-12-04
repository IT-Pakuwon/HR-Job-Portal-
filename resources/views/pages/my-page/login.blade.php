@extends('pages.my-page.auth-layout')

@section('title', 'My APP')
@section('heading', 'My APP')
@section('tagline', 'Your approvals, documents & messages — right in your pocket.')

@section('card')
    <form class="card" method="POST" action="{{ route('my-page.login.submit') }}">
        @csrf

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @elseif (session('error'))
            <div class="err">{{ session('error') }}</div>
        @elseif (session('status'))
            <div class="ok">{{ session('status') }}</div>
        @endif

        <div class="field">
            <label for="login">Email or username</label>
            <div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg><input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autocapitalize="none" autocorrect="off" placeholder="you@company.com" required autofocus></div>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <div class="pw ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required style="padding-right: 4.5rem;">
                <button type="button" id="togglePw" aria-label="Show password">Show</button>
            </div>
        </div>

        <div class="row">
            <label><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
            <a href="{{ route('my-page.forgot') }}">Forgot password?</a>
        </div>

        <button type="submit" class="btn">Let's go</button>
    </form>
@endsection

@push('scripts')
    <script>
        document.getElementById('togglePw').addEventListener('click', function () {
            const i = document.getElementById('password');
            const show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            this.textContent = show ? 'Hide' : 'Show';
        });
    </script>
@endpush
