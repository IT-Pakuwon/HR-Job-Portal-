@extends('pages.my-page.auth-layout')

@section('title', 'Reset password · My APP')
@section('heading', 'Choose a new password')
@section('tagline', 'Make it a good one.')

@section('card')
    @if (!$valid)
        <div class="card">
            <div class="err">This reset link has already been used or has expired.</div>
            <a class="btn" style="display:block;text-align:center;text-decoration:none;" href="{{ route('my-page.forgot') }}">Request a new link</a>
        </div>
    @else
        <form class="card" method="POST" action="{{ route('my-page.reset.submit') }}">
            @csrf
            <input type="hidden" name="u" value="{{ $u }}">
            <input type="hidden" name="s" value="{{ $s }}">

            @if ($errors->any())
                <div class="err">{{ $errors->first() }}</div>
            @endif

            <p class="lead">Resetting the password for <strong>{{ $u }}</strong>.</p>

            <div class="field">
                <label for="password">New password</label>
                <div class="pw ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><input id="password" name="password" type="password" autocomplete="new-password" required autofocus style="padding-right: 4.5rem;"><button type="button" class="pw-toggle" aria-label="Show password">Show</button></div>
                <div class="meter" id="meter" data-s="0"><span></span><span></span><span></span><span></span></div>
                <p class="hint" id="pwHint">At least 8 characters.</p>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <div class="pw ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required style="padding-right: 4.5rem;"><button type="button" class="pw-toggle" aria-label="Show password">Show</button></div>
            </div>

            <p class="hint" id="matchHint" style="margin:-.25rem 0 1rem;min-height:1em"></p>

            <button type="submit" class="btn">Update password</button>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.pw-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentElement.querySelector('input'), show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? 'Hide' : 'Show';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });

        var pw = document.getElementById('password'), cf = document.getElementById('password_confirmation');
        var meter = document.getElementById('meter'), hint = document.getElementById('pwHint'), mh = document.getElementById('matchHint');
        var labels = ['At least 8 characters.', 'Weak', 'Fair', 'Good', 'Strong'];
        function score(v) {
            if (!v) return 0;
            var s = 0;
            if (v.length >= 8) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) s++;
            return Math.max(1, s);
        }
        function check() {
            var s = score(pw.value);
            meter.dataset.s = s;
            hint.textContent = labels[s];
            hint.className = 'hint' + (s >= 3 ? ' good' : '');
            if (!cf.value) { mh.textContent = ''; mh.className = 'hint'; return; }
            var ok = cf.value === pw.value;
            mh.textContent = ok ? 'Passwords match' : "Passwords don't match yet";
            mh.className = 'hint ' + (ok ? 'good' : 'bad');
        }
        pw.addEventListener('input', check);
        cf.addEventListener('input', check);
    </script>
@endpush
