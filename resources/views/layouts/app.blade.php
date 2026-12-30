@php($isEmbed = request()->boolean('embed') || request()->routeIs('my-page') || request()->header('Sec-Fetch-Dest') === 'iframe')
{{-- 'rail' = docked sidebar (user pref sidebar_style); never inside embeds or for guests --}}
@php($sidebarStyle = (!$isEmbed && auth()->check()) ? auth()->user()->pref('sidebar_style') : 'default')
<!DOCTYPE html>
{{-- data-accent = the user's theme color (resources/css/additional-styles/accent-themes.css),
     data-font = the user's text size (resources/css/additional-styles/text-size.css) --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ auth()->user()?->pref('theme_color') ?? 'sky' }}"
    data-font="{{ auth()->user()?->pref('font_size') ?? 'default' }}" data-sidebar="{{ $sidebarStyle }}">

<head>
    <meta charset="utf-8">
    {{-- My APP draws under the phone's status bar and home indicator (it pads itself with the safe-area insets) --}}
    <meta name="viewport" content="width=device-width, initial-scale=1{{ request()->routeIs('my-page') ? ', viewport-fit=cover' : '' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Pakuwon System') }}</title>

    <!-- ================= GLOBAL CSS / JS ================= -->
    @include('layouts.datatable')
    @include('layouts.status')
    @include('layouts.calendar')
    @include('layouts.sidebar')
    {{-- profile card + footer styles for the menu, plus the docked-sidebar styles (data-sidebar="rail"; markup in components/app/sidebar_rail) --}}
    @include('layouts.partials.sidebar-rail-css')
    @include('layouts.calendar')


    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/Logo Pakuwon.png') }}">

    <!-- ================= FONTS ================= -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <!-- ================= CORE JS ================= -->
    <!-- jQuery (ONLY ONCE, MUST BE FIRST) -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    {{-- phones: stacked status cards collapse behind one Filter button --}}
    <script defer src="{{ asset('assets/js/status-filter-toggle.js') }}?v={{ filemtime(public_path('assets/js/status-filter-toggle.js')) }}"></script>
    @include('layouts.partials.double-submit-guard')

    <!-- ================= DATATABLES ================= -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>

    <!-- DataTables Extensions -->
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.3.0/css/fixedColumns.dataTables.min.css">

    <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/fixedcolumns/4.3.0/js/dataTables.fixedColumns.min.js"></script>
    <script>
        // every list: 10 per page, with an "All" choice (a page's own lengthMenu still wins)
        $.extend(true, $.fn.dataTable.defaults, { pageLength: 10, lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']] });
    </script>
    <script>
        // Phone view: every list row becomes a card (label : value pairs). This only tags the cells;
        // the card layout itself is CSS under "DATATABLE CARDS" in layouts/datatable.blade.php (<= 640px).
        // DataTables are tagged on every draw. A plain / Alpine table opts in with the attribute data-cards
        // (re-tagged whenever its rows change). Opt out of either with class "no-cards".
        (function ($) {
            var LIMIT = 5; // fields shown before "View more"
            var NUM = /^(no\.?|#)$/i;
            var NAME = /^(action|actions|aksi|option|options|opsi|manage|tools?|operation|process|detail|details|view|edit|delete|menu)$/i;
            function isMsgRow(tds) { return tds.length === 1 && (tds.hasClass('dataTables_empty') || +tds.attr('colspan') > 1); }

            function tagTable(table, heads, rows) {
                try {
                    if (table.hasClass('no-cards')) return;
                    var ok = heads.length > 1;
                    rows.each(function () {
                        var tds = $(this).children('td');
                        if (isMsgRow(tds)) return;
                        if (tds.length !== heads.length) { ok = false; return false; }
                    });
                    if (!ok) { table.removeClass('dt-cards'); return; }
                    // Action columns: by header name, or a column whose cells hold only buttons / links / icons
                    // and no text of their own (header blank or very short). Checkbox columns are not actions.
                    var chk = [];
                    var isAction = heads.map(function (h, i) {
                        var withBtn = 0, textual = 0;
                        rows.each(function () {
                            var tds = $(this).children('td');
                            if (isMsgRow(tds)) return;
                            var td = tds.eq(i);
                            if (!td.length) return;
                            // a lone checkbox = row select; a checkbox next to buttons / links (e.g. an on/off toggle in the Actions cell) is an action cell
                            if (td.find('input[type=checkbox]').length && !td.find('button, a, .btn').length) { textual += 1000; chk[i] = true; return; }
                            if (td.find('button, a, .btn').length) {
                                var c = td.clone(); c.find('button, a, .btn, i, svg, span.sr-only, input, label').remove();
                                if ($.trim(c.text()) === '') withBtn++; else textual++;
                            } else if ($.trim(td.text()) !== '') textual++;
                        });
                        if (textual >= 1000) return false;
                        if (NAME.test(h)) return true;
                        return h.length <= 2 && withBtn > 0 && textual === 0;
                    });
                    var titleIdx = -1;
                    heads.forEach(function (h, i) {
                        if (titleIdx < 0 && !isAction[i] && h !== '' && !NUM.test(h)) titleIdx = i;
                    });
                    rows.each(function () {
                        var tds = $(this).children('td');
                        if (isMsgRow(tds)) return;
                        var shown = 0;
                        tds.each(function (i) {
                            var td = $(this).removeClass('dt-c dt-title dt-actions dt-extra dt-skip dt-check');
                            td.addClass('dt-c').attr('data-label', heads[i] || '');
                            if (chk[i]) { td.addClass('dt-check'); return; }
                            if (isAction[i]) { td.addClass('dt-actions'); return; }
                            if (i === titleIdx) { td.addClass('dt-title'); return; }
                            if (heads[i] === '' || NUM.test(heads[i])) { td.addClass('dt-skip'); return; }
                            shown++;
                            if (shown > LIMIT) td.addClass('dt-extra');
                        });
                        $(this).toggleClass('dt-collapsible', shown > LIMIT);
                    });
                    table.addClass('dt-cards');
                } catch (e) { if (window.console) console.warn('card view skipped:', e); /* leave the normal table in place */ }
            }
            function clean(t) { return $(t).text().replace(/\s+/g, ' ').trim(); }

            // DataTables
            function tagDT(settings) {
                var api = new $.fn.dataTable.Api(settings);
                tagTable($(api.table().node()), api.columns(':visible').header().toArray().map(clean), $(api.table().body()).children('tr'));
            }
            $(document).on('draw.dt', function (e, settings) { tagDT(settings); });
            $(function () { $.fn.dataTable.tables().forEach(function (t) { tagDT($(t).DataTable().settings()[0]); }); });

            // plain / Alpine tables: <table data-cards>
            function tagPlain(t) {
                t = $(t);
                var ths = t.find('> thead > tr').last().children('th, td').toArray();
                tagTable(t, ths.map(clean), t.children('tbody').children('tr'));
            }
            var queued = false;
            function tagAllPlain() {
                queued = false;
                document.querySelectorAll('table[data-cards], table.dataTable').forEach(tagPlain);
            }
            function queue() { if (!queued) { queued = true; requestAnimationFrame(tagAllPlain); } }
            $(function () {
                tagAllPlain();
                new MutationObserver(function (ms) {
                    for (var i = 0; i < ms.length; i++) {
                        var t = ms[i].target;
                        if (t.closest && t.closest('table[data-cards], table.dataTable')) { queue(); return; }
                        for (var j = 0; j < ms[i].addedNodes.length; j++) {
                            var n = ms[i].addedNodes[j];
                            if (n.nodeType === 1 && ((n.matches && n.matches('table[data-cards], table.dataTable')) || (n.querySelector && n.querySelector('table[data-cards], table.dataTable')))) { queue(); return; }
                        }
                    }
                }).observe(document.body, { childList: true, subtree: true });
            });

            // tap anywhere on the card (or its "View more / View less" line) to expand / collapse it;
            // links, buttons, inputs and the action row keep their own behaviour
            $(document).on('click', 'table.dt-cards tr.dt-collapsible', function (e) {
                if ($(e.target).closest('a, button, input, select, textarea, label, td.dt-actions, td.dt-check').length) return;
                if (window.getSelection && String(window.getSelection())) return; // user is selecting text
                $(this).toggleClass('dt-open');
            });
        })(jQuery);
    </script>

    <!-- Export dependencies -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

    <!-- ================= UI PLUGINS ================= -->
    <!-- Select2 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.full.min.js"></script>
    <script>
        // A <label> around (or pointing at) a Select2 dropdown would also open the browser's own list for the
        // hidden <select>, on top of Select2. Cancel that label action; Select2 itself opens on mousedown.
        document.addEventListener('click', function(e) {
            const label = e.target.closest && e.target.closest('label');
            if (label && label.control && label.control.classList.contains('select2-hidden-accessible')) {
                e.preventDefault();
            }
        }, true);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>

    <!-- Frappe Gantt (JS bundled via npm/app.js as window.FrappeGantt; only the
         CSS is loaded here — the package's exports map doesn't expose a CSS
         subpath for Vite to bundle) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/frappe-gantt@1.2.2/dist/frappe-gantt.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.0/dist/apexcharts.min.js"></script>

    <!-- Toastr -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

    <!--Calendar -->

    <!-- Livewire's bundled auto-start (livewire.esm.js) only skips itself when
         window.livewireScriptConfig is already defined at import time. The real
         @livewireScriptConfig directive sits near the end of <body>, so on a slow
         or truncated render it can lose that race — causing Livewire.start() (and
         therefore Alpine.start()) to fire twice, which crashes with "Cannot redefine
         property: $persist" and breaks every x-data scope on the page. Pre-seeding
         a placeholder here closes that race regardless of how the rest of the page renders. -->
    <script>window.livewireScriptConfig = window.livewireScriptConfig || {};</script>

    <!-- ================= VITE ================= -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Livewire -->
    @livewireStyles

    @stack('head')

    {{-- The top bar must show on every page (some pages lost it): nothing a page ships may hide, collapse or move it. --}}
    <style>
        body > header {
            display: flex !important;
            visibility: visible !important;
            opacity: 1 !important;
            transform: none !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 30;
            height: 3.5rem !important;
            min-height: 3.5rem !important;
            overflow: visible !important;
        }
    </style>

    {{-- only for documents shown inside My APP's review sheet; never on the My APP screens themselves --}}
    @if ($isEmbed && !request()->routeIs('my-page'))
        @include('layouts.partials.embed-mobile')
    @endif

    <!-- ================= THEME COLOR ================= -->
    <script>
        // For scripts that can't use CSS variables (charts): themeColor(600, '#56b1f3') = that shade as hex.
        window.themeColor = (shade, fallback) =>
            getComputedStyle(document.documentElement).getPropertyValue('--color-sky-' + shade).trim() || fallback;
    </script>

    @if ($sidebarStyle === 'rail')
        <script>
            // docked sidebar: open or collapsed to icons (set before first paint so the page does not jump)
            try { document.documentElement.dataset.rail = localStorage.getItem('rail-collapsed') === '1' ? 'collapsed' : 'open'; }
            catch (e) { document.documentElement.dataset.rail = 'open'; }
        </script>
    @endif

    <!-- ================= DARK MODE INIT ================= -->
    <script>
        // localStorage is the per-browser session override (set by the header toggle).
        // When it's empty (first visit, or cache/localStorage was cleared), fall back to
        // the account default saved in ms_user.is_darkmode via Settings/Account.
        // 'dark-follow-system' = "match this phone/tablet's light/dark setting" (per device, set from Profile);
        // while it is on it wins over the manual choice and updates live when the device switches.
        const storedDarkMode = localStorage.getItem('dark-mode');
        const followSystem = localStorage.getItem('dark-follow-system') === 'true';
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
        const isDark = followSystem
            ? systemDark.matches
            : (storedDarkMode !== null
                ? storedDarkMode === 'true'
                : @json((bool) (auth()->check() && auth()->user()->is_darkmode)));

        if (storedDarkMode === null && !followSystem) {
            localStorage.setItem('dark-mode', isDark ? 'true' : 'false');
        }

        systemDark.addEventListener('change', e => {
            if (localStorage.getItem('dark-follow-system') !== 'true') return;
            document.documentElement.classList.toggle('dark', e.matches);
            document.documentElement.style.colorScheme = e.matches ? 'dark' : 'light';
        });

        if (isDark) {
            document.documentElement.classList.add('dark');
            document.documentElement.style.colorScheme = 'dark';
        } else {
            document.documentElement.style.colorScheme = 'light';
        }
    </script>
</head>

<body class="font-inter bg-gray-50 text-gray-600 antialiased dark:bg-gray-900 dark:text-gray-400"
    x-data="{
        sidebarOpen: false,
        manualOpen: false,
        activeModule: null,
        activeMenu: null,
        railCollapsed: document.documentElement.dataset.rail === 'collapsed',
        toggleRail() {
            this.railCollapsed = !this.railCollapsed;
            document.documentElement.dataset.rail = this.railCollapsed ? 'collapsed' : 'open';
            try { localStorage.setItem('rail-collapsed', this.railCollapsed ? '1' : '0'); } catch (e) {}
        },
        // header menu button: the docked sidebar on a large screen collapses/expands; otherwise open the slide-out menu
        menuButton() {
            if (document.documentElement.dataset.sidebar === 'rail' && window.matchMedia('(min-width: 1024px)').matches) {
                this.toggleRail();
            } else {
                this.sidebarOpen = true;
            }
        },
        // docked sidebar: a click anywhere outside it folds it down to the icon rail
        railOutside(e) {
            if (this.railCollapsed || document.documentElement.dataset.sidebar !== 'rail') return;
            if (!window.matchMedia('(min-width: 1024px)').matches) return;
            const t = e.target;
            if (!t || !t.isConnected) return;   // the clicked element was removed by the click itself
            if (t.closest('.sb-rail, .sbr, [data-rail-toggle], .swal2-container, .select2-container, .flatpickr-calendar, .toast, #toast-container')) return;
            this.toggleRail();
        }
    }" @click="railOutside($event)">


    {{-- ?embed=1 renders the page bare (no header/sidebar/impersonate bar) so
         it can sit inside another page's <iframe> — e.g. the Project/Team
         subtask "Meeting Room" / "Zoom" booking modal, which embeds
         /meeting and /meetingteams to reuse their create-booking modal. --}}
    {{-- $isEmbed is set at the top of this file (also true for any page loaded inside an iframe) --}}

    @if(!$isEmbed && session('impersonate_original_username'))
        <div class="sticky top-0 z-60 flex flex-wrap items-center justify-center gap-3 bg-black px-4 py-2 text-center text-sm font-semibold text-white">
            <span>🔑 You are logged in as <strong>{{ auth()->user()->name ?? auth()->user()->username }}</strong>.</span>
            <form action="{{ route('users.stop-impersonate') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="rounded bg-white/20 px-3 py-1 transition hover:bg-white/30">
                    Return to my account
                </button>
            </form>
        </div>
    @endif

    @unless($isEmbed)
    <!-- HEADER -->
    <x-app.header_new />

    <!-- ================= OFF-CANVAS SIDEBAR ================= -->
    {{-- Backdrop, aside shell, Esc-to-close, and the sidebar content itself all live
         together in sidebar_menu.blade.php — do not re-wrap it here, it was previously
         nested inside a duplicate backdrop/aside pair which rendered the drawer twice. --}}
    <x-app.sidebar_menu />
    @endunless


    <!-- ================= MAIN CONTENT ================= -->
    <main class="{{ $isEmbed ? 'h-screen' : 'min-h-[calc(100dvh-3.5rem)]' }} overflow-y-auto p-2">
        {{ $slot }}
    </main>

    <!-- ================= LIVEWIRE ================= -->
    @livewireScriptConfig

    <!-- ================= DARK MODE TOGGLE ================= -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.getElementById('light-switch');
            if (!toggle) return;

            toggle.checked = document.documentElement.classList.contains('dark');

            toggle.addEventListener('change', () => {
                localStorage.setItem('dark-follow-system', 'false'); // a manual choice replaces "follow device"
                if (toggle.checked) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.colorScheme = 'dark';
                    localStorage.setItem('dark-mode', 'true');
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.colorScheme = 'light';
                    localStorage.setItem('dark-mode', 'false');
                }
            });
        });
        document.addEventListener('keydown', function(e) {

            if (e.key !== 'Enter') return;

            const target = e.target;
            const form = target.closest('form');
            if (!form) return; // not inside form

            const tag = target.tagName;
            const type = (target.type || '').toLowerCase();

            // ✅ Allow Enter inside textarea (new line)
            if (tag === 'TEXTAREA') return;

            // ✅ Allow Enter for buttons
            if (tag === 'BUTTON') return;

            // ✅ Allow Enter for file input
            if (type === 'file') return;

            e.preventDefault();

            const inputs = Array.from(
                form.querySelectorAll('input, select, textarea')
            ).filter(el =>
                !el.disabled &&
                el.type !== 'hidden' &&
                el.offsetParent !== null // visible only
            );

            const index = inputs.indexOf(target);

            if (index > -1 && index + 1 < inputs.length) {
                inputs[index + 1].focus();
            }
        });
    </script>

    @stack('scripts')

    @include('layouts.partials.mobile-tables')
    @include('layouts.partials.pdf-viewer-links')

    @unless ($isEmbed)
        @include('layouts.partials.myapp-qr-modal')
    @endunless

    {{-- only on the landing pages after login, not on profile or other pages --}}
    @if (auth()->check() && request()->routeIs('dashboard', 'my-page') && !session('impersonate_original_username')
            && !request()->boolean('embed') && request()->header('Sec-Fetch-Dest') !== 'iframe')
        @include('layouts.partials.birthday-popup')
    @endif

    {{-- Global session-expired handler: redirect to login on 401/419 (CSRF) for any jQuery or fetch call --}}
    <script>
        (function () {
            var loginUrl = '{{ route('login') }}';
            var redirecting = false;
            function toLogin() {
                if (redirecting) return;
                redirecting = true;
                window.location.href = loginUrl;
            }

            $(document).ajaxError(function (event, xhr) {
                if (xhr.status === 401 || xhr.status === 419) toLogin();
            });

            var nativeFetch = window.fetch;
            if (nativeFetch) {
                window.fetch = function () {
                    return nativeFetch.apply(this, arguments).then(function (res) {
                        if (res.status === 401 || res.status === 419) toLogin();
                        return res;
                    });
                };
            }
        })();
    </script>

    @include('partials.approval-dialog')
</body>

</html>
