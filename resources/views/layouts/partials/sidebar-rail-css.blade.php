<style>
    /* =====================================================================
       Docked sidebar — only loaded when the user's sidebar_style pref is rail (large screens, lg = 1024px).
       Expanded: the normal menu (aside.sb-root.sb-rail) pinned to the left, same look as the slide-out menu.
       Collapsed (html[data-rail="collapsed"]): that menu hides and this icon rail (.sbr) shows instead.
       Markup for the rail: components/app/sidebar_rail.blade.php.
       ===================================================================== */
    .sbr {
        --r-bg: #ffffff;
        --r-bd: rgb(226 232 240);
        --r-tx: rgb(51 65 85);
        --r-mu: rgb(100 116 139);
        --r-strong: #0f172a;
        --r-hv: rgb(241 245 249);
        --r-act-bg: var(--color-sky-50);
        --r-act-tx: var(--color-sky-700);
        --r-act-ic: var(--color-sky-600);

        position: fixed;
        left: 0;
        top: 0;
        bottom: 0;
        z-index: 35;
        display: none;
        flex-direction: column;
        width: 4.5rem;
        background: var(--r-bg);
        border-right: 1px solid var(--r-bd);
        color: var(--r-tx);
    }

    .dark .sbr {
        --r-bg: #0d1829;
        --r-bd: rgba(255, 255, 255, .07);
        --r-tx: rgb(203 213 225);
        --r-mu: rgb(125 138 160);
        --r-strong: #ffffff;
        --r-hv: rgba(255, 255, 255, .05);
        --r-act-bg: color-mix(in srgb, var(--color-sky-600) 18%, transparent);
        --r-act-tx: #ffffff;
        --r-act-ic: var(--color-sky-400, #38bdf8);
    }

    @media (min-width: 1024px) {
        /* expanded: the normal menu, docked and always visible (overrides the slide-out's x-show / transforms) */
        .sb-root.sb-rail {
            display: flex !important;
            translate: none !important;
            transform: none !important;
            opacity: 1 !important;
            z-index: 35;
            width: 18rem;
            max-width: none;
            box-shadow: none;
        }

        /* collapsed: icon rail instead */
        html[data-rail="collapsed"] .sb-root.sb-rail { display: none !important; }
        html[data-rail="collapsed"] .sbr { display: flex; }

        /* the header and the page start to the right of the panel */
        html[data-sidebar="rail"] body > main,
        html[data-sidebar="rail"] body > header,
        html[data-sidebar="fixed"] body > main,
        html[data-sidebar="fixed"] body > header {
            margin-left: 18rem;
            transition: margin-left .2s ease;
        }

        /* fixed: never closes, so the header's menu button has nothing to do on large screens */
        html[data-sidebar="fixed"] [data-rail-toggle] { display: none; }

        html[data-sidebar="rail"][data-rail="collapsed"] body > main,
        html[data-sidebar="rail"][data-rail="collapsed"] body > header { margin-left: 4.5rem; }
    }

    /* ---- rows ---- */
    .sbr-row {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 2.75rem;
        border-radius: .75rem;
        color: var(--r-tx);
        transition: background-color .15s ease, color .15s ease;
    }

    .sbr-row:hover { background: var(--r-hv); color: var(--r-strong); }
    .sbr-ic { width: 1.375rem; height: 1.375rem; flex: none; color: var(--r-mu); }
    .sbr-row:hover .sbr-ic { color: var(--r-act-ic); }
    .sbr-row.is-active { background: var(--r-act-bg); }
    .sbr-row.is-active .sbr-ic { color: var(--r-act-ic); }

    .sbr button:focus-visible,
    .sbr a:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #38bdf8) 35%, transparent);
    }

    /* the top block (collapsed rail): same height as the expanded profile block */
    .sbr-me {
        display: flex;
        align-items: center;
        flex: none;
        height: 3.75rem;
        padding: 0 .625rem;
        border-bottom: 0;
    }

    /* ---- profile card (both menu styles): a bordered card — square avatar, name, e-mail, chevron on the right ---- */
    .sb-root .sb-header--profile {
        display: block;
        flex: none; /* sb-root is a flex column: never let the header shrink under the search box */
        min-height: 4.75rem;
        padding: .75rem;
        border-bottom: 0;
    }

    .sb-root .sb-card--top .sb-profile,
    .dark .sb-root .sb-card--top .sb-profile {
        min-height: 3.25rem;
        gap: .75rem;
        padding: .625rem .75rem .625rem .625rem;
        border: 1px solid color-mix(in srgb, var(--sb-text) 14%, transparent);
        border-radius: .875rem;
        background: color-mix(in srgb, var(--sb-text) 3%, transparent);
        box-shadow: none;
        transition: background-color .2s ease, border-color .2s ease;
    }

    .sb-root .sb-card--top .sb-profile:hover,
    .sb-root .sb-card--top .sb-profile[aria-expanded="true"],
    .dark .sb-root .sb-card--top .sb-profile:hover,
    .dark .sb-root .sb-card--top .sb-profile[aria-expanded="true"] {
        background: color-mix(in srgb, var(--sb-text) 6%, transparent);
        border-color: color-mix(in srgb, var(--sb-text) 24%, transparent);
    }

    .sb-root .sb-card--top .sb-profile__av img,
    .dark .sb-root .sb-card--top .sb-profile__av img {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: .5rem;
        box-shadow: none;
    }

    .sb-root .sb-card--top .sb-profile__dot { display: none; }

    .sb-root .sb-card--top .sb-profile__name {
        -webkit-line-clamp: 2;
        font-size: .8125rem;
        font-weight: 600;
        letter-spacing: -.01em;
        line-height: 1.25;
    }

    /* e-mail replaces the department line */
    .sb-root .sb-card--top .sb-profile__sub { display: none; }

    .sb-root .sb-card--top .sb-profile__mail {
        display: block;
        margin-top: .125rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: .6875rem;
        line-height: 1.2;
        color: var(--sb-muted);
    }

    /* thin chevron on the far right */
    .sb-root .sb-card--top .sb-profile::after {
        content: '';
        flex: none;
        width: 1rem;
        height: 1rem;
        background: var(--sb-muted);
        opacity: .8;
        -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M9 6l6 6-6 6'/%3E%3C/svg%3E") center / contain no-repeat;
        mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M9 6l6 6-6 6'/%3E%3C/svg%3E") center / contain no-repeat;
        transition: transform .2s ease, opacity .2s ease;
    }

    .sb-root .sb-card--top .sb-profile:hover::after { opacity: 1; transform: translateX(2px); }

    /* ---- header polish: compact brand row + flat profile card ---- */
    .sb-root .sb-header--profile { padding: 1rem .75rem 0; margin-bottom: -.5rem; }

    .sb-root .sb-header--profile .sb-logo { width: 1.5rem; height: 1.5rem; object-fit: contain; }

    /* centered brand row, hairline divider before the profile card */
    .sb-root .sb-header--profile .sb-brand {
        justify-content: center;
        margin-bottom: .75rem;
        padding-bottom: .75rem;
        border-bottom: 1px solid color-mix(in srgb, var(--sb-text) 14%, transparent);
    }

    .sb-root .sb-header--profile .sb-title {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: .875rem;
        font-weight: 600;
        letter-spacing: -.01em;
    }

    .sb-root .sb-card--top .sb-profile,
    .dark .sb-root .sb-card--top .sb-profile {
        border-color: transparent;
        border-radius: .75rem;
        background: color-mix(in srgb, var(--sb-text) 5%, transparent);
    }

    .sb-root .sb-card--top .sb-profile:hover,
    .sb-root .sb-card--top .sb-profile[aria-expanded="true"],
    .dark .sb-root .sb-card--top .sb-profile:hover,
    .dark .sb-root .sb-card--top .sb-profile[aria-expanded="true"] {
        background: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 10%, transparent);
        border-color: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 30%, transparent);
    }

    /* round avatar + small "online" dot */
    .sb-root .sb-card--top .sb-profile__av img,
    .dark .sb-root .sb-card--top .sb-profile__av img { border-radius: 9999px; }

    .sb-root .sb-card--top .sb-profile__dot {
        display: block;
        position: absolute;
        right: -1px;
        bottom: -1px;
        width: .625rem;
        height: .625rem;
        border-radius: 9999px;
        background: #22c55e;
        border: 2px solid var(--sb-bg, #fff);
    }

    .sb-root .sb-card--top .sb-profile__name { font-size: .875rem; font-weight: 600; -webkit-line-clamp: 1; }

    /* "EP - IT" line: small, muted, uppercase */
    .sb-root .sb-card--top .sb-profile__mail {
        margin-top: .1875rem;
        font-size: .71875rem;
        font-weight: 500;
        letter-spacing: .02em;
        text-transform: uppercase;
    }

    /* the moon button lives next to Manual Book in the footer now */

    /* footer: Manual Book + a square light/dark button */
    .sb-root .sb-dock { grid-template-columns: minmax(0, 1fr) auto; align-items: center; }

    .sb-dock__theme {
        display: grid;
        place-items: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: .625rem;
        background: color-mix(in srgb, var(--color-sky-200, #bae6fd) 40%, #fff);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .7), 0 1px 2px rgba(2, 132, 199, .18);
        color: var(--color-sky-900, #0c4a6e);
        cursor: pointer;
        transition: background-color .2s ease, transform .3s cubic-bezier(.34, 1.56, .5, 1);
    }

    .sb-dock__theme:hover { background: var(--color-sky-200, #bae6fd); transform: rotate(-12deg) scale(1.06); }
    .sb-dock__theme:active { transform: scale(.92); }
    .sb-dock__theme svg { grid-area: 1 / 1; width: 1.125rem; height: 1.125rem; }
    .sb-dock__sun { display: none; }
    .dark .sb-dock__sun { display: block; }
    .dark .sb-dock__moon { display: none; }

    .dark .sb-dock__theme {
        background: rgba(14, 165, 233, .1);
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .25);
        color: var(--color-sky-300, #7dd3fc);
    }

    .dark .sb-dock__theme:hover { background: rgba(14, 165, 233, .19); color: #fff; }
    .sb-root .sb-card--top .sb-theme { display: none; }
    .sbr-profile__img { width: 2.5rem; height: 2.5rem; border-radius: .625rem; object-fit: cover; }
    .sbr-top { padding: 0 .625rem 0; }

    .sbr-nav { flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 0 .625rem .5rem; }

    /* clean look: sidebars (drawer + docked rail + flyout) still scroll, but no scrollbar is drawn */
    .sidebar-scroll, .sb-root, .sbr-nav, .sbr-fly {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .sidebar-scroll::-webkit-scrollbar, .sb-root::-webkit-scrollbar,
    .sbr-nav::-webkit-scrollbar, .sbr-fly::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
    .sbr-list { display: flex; flex-direction: column; gap: 2px; }

    /* section titles shrink to a hairline divider */
    .sbr-section { height: 1px; margin: .625rem .75rem; background: var(--r-bd); }

    .sbr-bottom {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: .5rem .625rem;
        border-top: 1px solid var(--r-bd);
    }

    .sbr-dm-sun { display: none; }
    .dark .sbr-dm-sun { display: block; }
    .dark .sbr-dm-moon { display: none; }

    /* ---- flyout ---- */
    .sbr-fly {
        position: fixed;
        left: 4rem;
        z-index: 60;
        width: auto;
        max-width: calc(100vw - 4rem);
        padding-left: .75rem;   /* invisible bridge so the pointer can cross from the icon to the card */
        overflow-y: auto;
    }

    .sbr-fly__card {
        padding: .5rem;
        background: var(--r-bg);
        border: 1px solid var(--r-bd);
        border-radius: 1rem;
        box-shadow: 0 10px 30px -12px rgb(15 23 42 / .25);
    }

    /* long modules flow into columns (set per module via --cols); each group stays whole */
    .sbr-fly__card { width: calc(var(--cols, 1) * 15rem + 1rem); max-width: 100%; }
    .sbr-fly__cols { column-count: var(--cols, 1); column-gap: 1.25rem; column-rule: 1px solid var(--r-bd); }
    .sbr-fly__sec { break-inside: avoid; padding-bottom: .125rem; }
    .sbr-fly__sec:first-child .sbr-fly__group { padding-top: .25rem; }

    .sbr-fly__title {
        display: flex;
        align-items: center;
        gap: .5rem;
        margin: 0 0 .25rem;
        padding: .5rem .625rem .625rem;
        border-bottom: 1px solid var(--r-bd);
        font-size: .8125rem;
        font-weight: 600;
        color: var(--r-strong);
    }

    .sbr-fly__title svg { width: 1.125rem; height: 1.125rem; flex: none; color: var(--r-act-ic); }

    .sbr-fly__group {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .75rem .625rem .25rem;
        font-size: .6875rem;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--r-mu);
    }

    .sbr-fly__group svg { width: 1rem; height: 1rem; flex: none; color: var(--r-act-ic); }
    /* children of a group sit indented under its heading, so parent and child read differently */
    .sbr-fly__group ~ .sbr-fly__link { margin-left: 1.5rem; }

    .sbr-fly__link {
        display: flex;
        align-items: center;
        gap: .625rem;
        min-height: 2.25rem;
        padding: 0 .625rem;
        border-radius: .625rem;
        font-size: .8125rem;
        line-height: 1.1rem;
        color: var(--r-tx);
        transition: background-color .15s ease, color .15s ease;
    }

    .sbr-fly__link svg { width: 1.125rem; height: 1.125rem; flex: none; color: var(--r-mu); transition: color .15s ease; }
    .sbr-fly__link:hover { background: var(--r-hv); color: var(--r-strong); }
    .sbr-fly__link:hover svg { color: var(--r-act-ic); }
    .sbr-fly__link.is-active { background: var(--r-act-bg); color: var(--r-act-tx); font-weight: 600; }
    .sbr-fly__link.is-active svg { color: var(--r-act-ic); }

    /* ---- hover / entrance animation ---- */
    .sbr-row .sbr-ic { transition: transform .3s cubic-bezier(.34, 1.56, .5, 1), color .15s ease; }
    .sbr-row:hover .sbr-ic { transform: scale(1.15) rotate(-6deg); }
    .sbr-row:active .sbr-ic { transform: scale(.92); }

    @keyframes sbrFlyIn {
        from { opacity: 0; transform: translateX(-10px); }
        to   { opacity: 1; transform: none; }
    }

    /* rows cascade in each time a flyout opens */
    .sbr-fly__title,
    .sbr-fly__sec,
    .sbr-fly__title { animation: sbrFlyIn .32s cubic-bezier(.2, .8, .2, 1) both; }

    .sbr-fly__cols > :nth-child(1) { animation-delay: .00s; }
    .sbr-fly__cols > :nth-child(2) { animation-delay: .04s; }
    .sbr-fly__cols > :nth-child(3) { animation-delay: .08s; }
    .sbr-fly__cols > :nth-child(4) { animation-delay: .12s; }
    .sbr-fly__cols > :nth-child(5) { animation-delay: .16s; }
    .sbr-fly__cols > :nth-child(6) { animation-delay: .20s; }
    .sbr-fly__cols > :nth-child(7) { animation-delay: .24s; }
    .sbr-fly__cols > :nth-child(n+8) { animation-delay: .28s; }

    /* accent bar grows from the middle of the hovered row */
    .sbr-fly__link { position: relative; }

    .sbr-fly__link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 22%;
        bottom: 22%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: var(--r-act-ic);
        transform: scaleY(0);
        transition: transform .25s cubic-bezier(.34, 1.56, .5, 1);
    }

    .sbr-fly__link:hover::before,
    .sbr-fly__link.is-active::before { transform: scaleY(1); }

    /* label slides forward, icon pops */
    .sbr-fly__link > span { transition: transform .22s cubic-bezier(.2, .8, .2, 1); }
    .sbr-fly__link:hover > span { transform: translateX(4px); }
    .sbr-fly__link svg { transition: transform .3s cubic-bezier(.34, 1.56, .5, 1), color .15s ease; }
    .sbr-fly__link:hover svg { transform: scale(1.18) rotate(-8deg); color: var(--r-act-ic); }
    .sbr-fly__link:active { transform: scale(.98); }

    /* ---- header (docked mode): same colour as the page, so only the sidebar stands out ---- */
    html[data-sidebar="rail"] body > header,
    html[data-sidebar="fixed"] body > header { background: var(--color-gray-100, #f3f4f6) !important; }
    html[data-sidebar="rail"].dark body > header,
    html[data-sidebar="fixed"].dark body > header { background: var(--color-gray-900, #111827) !important; }

    /* ---- footer (both menu styles): quiet bordered buttons that match the profile card ---- */
    .sb-root .sb-footer { padding: .75rem .75rem .5rem; }
    .sb-root .sb-dock { gap: .5rem; }
    /* the wrapper behind the buttons got the dark card tint, which showed as a lighter band in the gap */
    .sb-root .sb-footer .sb-card--solo,
    .dark .sb-root .sb-footer .sb-card--solo { background: transparent; border-color: transparent; box-shadow: none; }

    .sb-root .sb-footer .sb-card--solo a.sb-pill,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill,
    .sb-root .sb-dock__theme,
    .dark .sb-root .sb-dock__theme {
        height: 2.75rem;
        border: 1px solid color-mix(in srgb, var(--sb-text) 14%, transparent);
        border-radius: .875rem;
        background: transparent;
        box-shadow: none;
        color: var(--sb-strong);
        transition: background-color .2s ease, border-color .2s ease, color .2s ease, transform .3s cubic-bezier(.34, 1.56, .5, 1);
    }

    .sb-root .sb-footer .sb-card--solo a.sb-pill,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill {
        justify-content: flex-start;
        gap: .75rem;
        padding: 0 .75rem 0 .5rem;
        font-size: .8125rem;
        font-weight: 500;
        letter-spacing: 0;
    }

    .sb-root .sb-dock__theme,
    .dark .sb-root .sb-dock__theme { width: 2.75rem; color: var(--color-sky-600, #0284c7); }
    .dark .sb-root .sb-dock__theme { color: var(--color-sky-300, #7dd3fc); }

    /* icon sits in a small tinted tile */
    .sb-root .sb-footer .sb-card--solo a.sb-pill > svg:first-child,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill > svg:first-child {
        box-sizing: content-box;
        width: 1rem;
        height: 1rem;
        padding: .4375rem;
        border-radius: .5rem;
        background: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 14%, transparent);
        color: var(--color-sky-600, #0284c7);
        transition: background-color .2s ease, color .2s ease, transform .3s cubic-bezier(.34, 1.56, .5, 1);
    }

    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill > svg:first-child { color: var(--color-sky-300, #7dd3fc); }

    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__txt { flex: 1; text-align: left; color: inherit; }

    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__new,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__new {
        position: static;
        flex: none;
        width: .4375rem;
        height: .4375rem;
        margin: 0;
        background: var(--color-sky-500, #0ea5e9);
    }

    /* hover: border + tint in the theme color, icon tile fills in and tilts */
    .sb-root .sb-footer .sb-card--solo a.sb-pill:hover,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill:hover,
    .sb-root .sb-dock__theme:hover,
    .dark .sb-root .sb-dock__theme:hover {
        border-color: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 50%, transparent);
        background: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 7%, transparent);
        box-shadow: none;
        color: var(--sb-strong);
        transform: none;
    }

    .sb-root .sb-dock__theme:hover,
    .dark .sb-root .sb-dock__theme:hover { color: var(--color-sky-600, #0284c7); }
    .dark .sb-root .sb-dock__theme:hover { color: var(--color-sky-200, #bae6fd); }

    .sb-root .sb-footer .sb-card--solo a.sb-pill:hover > svg:first-child,
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill:hover > svg:first-child {
        background: var(--color-sky-600, #0284c7);
        color: #fff;
        transform: rotate(-8deg) scale(1.06);
    }

    .sb-root .sb-dock__theme:hover svg { transform: rotate(-14deg) scale(1.1); }
    .sb-root .sb-dock__theme svg { transition: transform .3s cubic-bezier(.34, 1.56, .5, 1); }
    .sb-root .sb-footer__copy { margin-top: .625rem; }

    @media (prefers-reduced-motion: reduce) {
        .sbr-fly__title, .sbr-fly__group, .sbr-fly__link, .sbr-fly__link::before,
        .sbr-fly__link > span, .sbr-fly__link svg, .sbr-row .sbr-ic { animation: none !important; transition: none !important; }
        .sbr-fly__link:hover > span, .sbr-fly__link:hover svg, .sbr-row:hover .sbr-ic { transform: none; }
    }


    @media (prefers-reduced-motion: reduce) {
        html[data-sidebar="rail"] body > main,
        html[data-sidebar="rail"] body > header,
        html[data-sidebar="fixed"] body > main,
        html[data-sidebar="fixed"] body > header { transition: none !important; }
    }
</style>
