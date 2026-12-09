@extends('pages.my-page.auth-scene')

@section('title', 'Reset password · My APP')

@section('card')
    @if (!$valid)
        <div class="card">
            <div class="head"><h2 class="brand">My <b>APP</b></h2></div>
            <div class="err">This reset link has already been used or has expired.</div>
            <a class="back" style="margin-top:8px" href="{{ route('my-page.forgot') }}">Request a new link</a>
        </div>
    @else
        <form class="card" method="POST" action="{{ route('my-page.reset.submit') }}">
            @csrf
            <input type="hidden" name="u" value="{{ $u }}">
            <input type="hidden" name="s" value="{{ $s }}">

            <div class="head"><h2 class="brand">My <b>APP</b></h2></div>
            <h3 class="title">Choose a new password</h3>
            <p class="lead">Resetting the password for <strong>{{ $u }}</strong>.</p>

            @if ($errors->any())
                <div class="err">{{ $errors->first() }}</div>
            @endif

            <div class="fl">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" placeholder=" " autocomplete="new-password" required autofocus>
                <label for="password">New password</label>
                <button type="button" class="eye pw-toggle" aria-label="Show password">
                    <svg class="open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M10.6 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.6 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            <div class="meter" id="meter" data-s="0"><span></span><span></span><span></span><span></span></div>
            <p class="hint" id="pwHint">At least 8 characters.</p>

            <div class="fl">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder=" " autocomplete="new-password" required>
                <label for="password_confirmation">Confirm new password</label>
            </div>
            <p class="hint" id="matchHint"></p>

            <button type="submit" class="go"><span>Update password</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i></button>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.pw-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentElement.querySelector('input'), show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.classList.toggle('on', show);
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });

        var pw = document.getElementById('password'), cf = document.getElementById('password_confirmation');
        if (pw && cf) {
            var meter = document.getElementById('meter'), hint = document.getElementById('pwHint'), mh = document.getElementById('matchHint');
            var labels = ['At least 8 characters.', 'Weak', 'Fair', 'Good', 'Strong'];
            var score = function (v) {
                if (!v) return 0;
                var s = 0;
                if (v.length >= 8) s++;
                if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
                if (/\d/.test(v)) s++;
                if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) s++;
                return Math.max(1, s);
            };
            var check = function () {
                var s = score(pw.value);
                meter.dataset.s = s;
                hint.textContent = labels[s];
                hint.className = 'hint' + (s >= 3 ? ' good' : '');
                if (!cf.value) { mh.textContent = ''; mh.className = 'hint'; return; }
                var ok = cf.value === pw.value;
                mh.textContent = ok ? 'Passwords match' : "Passwords don't match yet";
                mh.className = 'hint ' + (ok ? 'good' : 'bad');
            };
            pw.addEventListener('input', check);
            cf.addEventListener('input', check);
        }
    </script>
@endpush
