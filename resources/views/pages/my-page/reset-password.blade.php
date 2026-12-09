@extends('pages.my-page.auth-scene')

@section('title', 'Reset password · My APP')

@section('card')
    @if (!$valid)
        <h1 class="sl-title">Link expired</h1>
        <div class="sl-error">This reset link has already been used or has expired.</div>
        <a class="sl-back" href="{{ route('my-page.forgot') }}">Request a new link</a>
    @else
        <h1 class="sl-title">Choose a new password</h1>
        <p class="sl-lead">Resetting the password for <strong>{{ $u }}</strong>.</p>

        @if ($errors->any())
            <div class="sl-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('my-page.reset.submit') }}" style="margin-top:24px">
            @csrf
            <input type="hidden" name="u" value="{{ $u }}">
            <input type="hidden" name="s" value="{{ $s }}">

            <div class="sl-field">
                <label for="password">New password</label>
                <div class="sl-in">
                    <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                    <input id="password" name="password" type="password" placeholder="Enter a new password" autocomplete="new-password" required autofocus>
                    <button type="button" class="sl-eye pw-toggle" aria-label="Show password">
                        <svg class="open" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="off" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.1A9.8 9.8 0 0112 5c6.5 0 10 7 10 7a17 17 0 01-3.1 4.1M6.4 6.4A17 17 0 002 12s3.5 7 10 7a9.8 9.8 0 004.9-1.3"/></svg>
                    </button>
                </div>
            </div>
            <div class="sl-meter" id="meter" data-s="0"><span></span><span></span><span></span><span></span></div>
            <p class="sl-hint" id="pwHint">At least 8 characters.</p>

            <div class="sl-field" style="margin-top:14px">
                <label for="password_confirmation">Confirm new password</label>
                <div class="sl-in">
                    <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repeat the new password" autocomplete="new-password" required>
                </div>
            </div>
            <p class="sl-hint" id="matchHint" style="margin-top:8px"></p>

            <button type="submit" class="sl-submit">
                Update password
                <svg width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M14 6l6 6-6 6"/></svg>
            </button>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.pw-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.closest('.sl-in').querySelector('input'), show = input.type === 'password';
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
                hint.className = 'sl-hint' + (s >= 3 ? ' good' : '');
                if (!cf.value) { mh.textContent = ''; mh.className = 'sl-hint'; return; }
                var ok = cf.value === pw.value;
                mh.textContent = ok ? 'Passwords match' : "Passwords don't match yet";
                mh.className = 'sl-hint ' + (ok ? 'good' : 'bad');
            };
            pw.addEventListener('input', check);
            cf.addEventListener('input', check);
        }
    </script>
@endpush
