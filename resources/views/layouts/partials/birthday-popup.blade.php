{{-- Birthday greeting: stays until "Thank you" is pressed, then gone on every device.
     ?birthday=preview always shows it and saves nothing; ?birthday=test behaves like a real birthday. --}}
@php($birthdayPreview = request('birthday') === 'preview')
@if ($birthdayPreview || ((request('birthday') === 'test' || \App\Services\Birthday::forUser(auth()->user()))
        && !\App\Services\Birthday::seen(auth()->user())))
    @php($birthdayCompany = \App\Models\MsCompany::where('cpny_id', auth()->user()->origin_cpny_id)->value('cpny_name'))
    <div id="birthdayPopup" role="dialog" aria-modal="true" aria-labelledby="birthdayTitle"
        class="fixed inset-0 z-70 hidden items-center justify-center bg-gray-900/60 p-4">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white text-center shadow-2xl dark:bg-gray-800">
            {{-- fixed Pakuwon red, not the user's theme color, so the card looks the same for everyone --}}
            <div class="h-1.5 bg-[#e41e26]"></div>
            <div class="px-8 pb-8 pt-7">
                <img class="mx-auto h-12 w-12 rounded-lg" src="{{ asset('images/Logo Pakuwon.png') }}" alt="Pakuwon">
                <p class="mt-3 text-[0.6875rem] font-semibold uppercase tracking-[0.2em] text-gray-500 dark:text-gray-400">
                    {{ $birthdayCompany ?: 'Pakuwon Group' }}</p>
                <img class="mx-auto mt-6 h-24 w-24 rounded-full object-cover ring-1 ring-gray-200 ring-offset-4 dark:ring-gray-700 dark:ring-offset-gray-800"
                    alt="" src="{{ auth()->user()->profile_photo_url ?? asset('images/avatar-default.png') }}">
                <h2 id="birthdayTitle" class="mt-5 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Happy Birthday</h2>
                <p class="mt-1 text-base font-semibold text-[#e41e26] dark:text-red-400">{{ auth()->user()->name }}</p>
                <span class="mx-auto mt-4 block h-px w-12 bg-gray-200 dark:bg-gray-700"></span>
                <p class="mt-4 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                    Wishing you all the best.<br>We hope you have a great day at work.</p>
                <p class="mt-5 text-xs text-gray-400">With warm wishes from all of us.</p>
                <button type="button" id="birthdayClose"
                    class="mt-6 rounded-full bg-[#e41e26] px-10 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c0171e]">
                    Thank you
                </button>
            </div>
        </div>
    </div>

    @include('layouts.partials.confetti')
    <script>
        (function () {
            const key = 'birthday-seen:{{ auth()->id() }}:{{ now('Asia/Jakarta')->toDateString() }}';
            const preview = @json($birthdayPreview);
            try {
                if (!preview && localStorage.getItem(key)) return;
            } catch (e) {}

            const popup = document.getElementById('birthdayPopup');
            const button = document.getElementById('birthdayClose');
            const close = () => {
                if (!popup.classList.contains('flex')) return;
                popup.classList.replace('flex', 'hidden');
                if (preview) return;
                try { localStorage.setItem(key, '1'); } catch (e) {}
                fetch('{{ route('profile.birthday.seen') }}', {
                    method: 'POST',
                    keepalive: true,
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
            };
            popup.classList.replace('hidden', 'flex');
            button.addEventListener('click', close);
            document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
            button.focus();
            birthdayConfetti({ colors: ['#d4a72c', '#f1d98a', '#e41e26'], count: 110, power: .85 });
        })();
    </script>
@endif
