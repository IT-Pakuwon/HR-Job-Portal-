<style>
    /* ================= SIDEBAR LINKS ================= */
    .sidebar-link {
        position: relative;
        display: flex;
        align-items: center;
        min-height: 32px;
        padding: 4px 12px 4px 16px;
        border-radius: 0.5rem;
        color: rgb(75 85 99);
        /* gray-600 */
        transition: background-color .15s ease, color .15s ease;
    }

    /* Left accent bar — replaces the old dot bullet */
    .sidebar-link::before {
        content: '';
        position: absolute;
        left: 3px;
        top: 6px;
        bottom: 6px;
        width: 3px;
        border-radius: 9999px;
        background-color: transparent;
        transition: background-color .15s ease;
    }

    .sidebar-link:hover {
        color: rgb(17 24 39);
        /* gray-900 */
        background-color: rgb(243 244 246);
        /* gray-100 */
    }

    .sidebar-link:hover::before {
        background-color: rgb(209 213 219);
        /* gray-300 */
    }

    /* Active state — Blade already adds text-indigo-600 when the route matches */
    .sidebar-link.text-indigo-600 {
        background-color: var(--color-sky-50);
        /* indigo-50 */
        font-weight: 600;
    }

    .sidebar-link.text-indigo-600::before {
        background-color: var(--color-sky-600);
        /* indigo-500 */
    }

    /* Dark mode */
    .dark .sidebar-link {
        color: rgb(156 163 175);
        /* gray-400 */
    }

    .dark .sidebar-link:hover {
        color: rgb(243 244 246);
        /* gray-100 */
        background-color: rgba(255, 255, 255, .05);
    }

    .dark .sidebar-link:hover::before {
        background-color: rgb(107 114 128);
        /* gray-500 */
    }

    .dark .sidebar-link.text-indigo-600 {
        background-color: color-mix(in srgb, var(--color-sky-600) 15%, transparent);
    }

    .dark .sidebar-link.text-indigo-600::before {
        background-color: var(--color-sky-300);
        /* indigo-300 */
    }

    /* ================= SECTION HEADER ICONS ================= */
    .section-icon {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        color: rgb(156 163 175);
        /* gray-400 */
    }

    .dark .section-icon {
        color: rgb(107 114 128);
        /* gray-500 */
    }

    /* ================= SETTINGS SUBHEADERS ================= */
    .settings-subheader {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        text-align: left;
        color: rgb(107 114 128);
        /* gray-500 */
    }

    .settings-subheader:hover {
        color: rgb(55 65 81);
        /* gray-700 */
    }

    /* Dark mode */
    .dark .settings-subheader {
        color: rgb(156 163 175);
        /* gray-400 */
    }

    .dark .settings-subheader:hover {
        color: rgb(243 244 246);
        /* gray-100 */
    }

    /* ================= SUBMENU ================= */
    .submenu {
        padding-left: 1rem;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    /* ================= CHEVRON (VISIBLE FIX) ================= */
    .chevron {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
        color: rgb(107 114 128);
        /* gray-500 */
    }

    /* Dark mode chevron */
    .dark .chevron {
        color: rgb(209 213 219);
        /* gray-300 */
    }

    /* Hover feedback */
    .settings-subheader:hover .chevron {
        color: rgb(55 65 81);
        /* gray-700 */
    }

    .dark .settings-subheader:hover .chevron {
        color: rgb(243 244 246);
        /* gray-100 */
    }

    .chevron {
        color: rgb(107 114 128);
        /* gray-500 */
    }

    .dark .chevron {
        color: rgb(243 244 246);
        /* gray-100 (white-ish) */
    }

    /* =====================================================================
       REDESIGN — off-canvas sidebar (aside.sb-root)
       Tokens first, light = default, dark under .dark
       ===================================================================== */
    .sb-root {
        --sb-bg: #ffffff;
        --sb-border: rgb(226 232 240);
        --sb-text: rgb(51 65 85);
        --sb-muted: rgb(100 116 139);
        --sb-hover: color-mix(in srgb, var(--color-sky-700) 7%, transparent);
        --sb-active-bg: color-mix(in srgb, var(--color-sky-700) 14%, transparent);
        --sb-active-text: var(--color-sky-800);
        --sb-group-bg: color-mix(in srgb, var(--color-sky-700) 6%, transparent);
        --sb-group-text: var(--color-sky-900);
        --sb-chip: var(--color-sky-700);
        --sb-field: rgb(241 245 249);
        --sb-accent: var(--color-sky-500);
        background: var(--sb-bg);
        border-right: 1px solid var(--sb-border);
        color: var(--sb-text);
    }

    .dark .sb-root {
        --sb-bg: #0d1829;
        --sb-border: rgba(255, 255, 255, .07);
        --sb-text: rgb(203 213 225);
        --sb-muted: rgb(125 138 160);
        --sb-hover: rgba(255, 255, 255, .06);
        --sb-active-bg: color-mix(in srgb, var(--color-sky-700) 14%, transparent);
        --sb-active-text: #ffffff;
        --sb-group-bg: rgba(255, 255, 255, .045);
        --sb-group-text: rgb(226 232 240);
        --sb-field: rgba(255, 255, 255, .06);
    }

    /* Header */
    .sb-root .sb-header {
        padding: 18px 20px 16px;
        border-bottom: 1px solid var(--sb-border);
        background: transparent;
    }

    .sb-root .sb-logo {
        height: 34px;
        width: auto;
        padding: 4px 6px;
        border-radius: 10px;
        background: rgba(255, 255, 255, .92);
        box-shadow: 0 2px 10px color-mix(in srgb, var(--color-sky-700) 25%, transparent);
    }

    .sb-root .sb-title {
        font-size: .85rem;
        font-weight: 500;
        letter-spacing: .01em;
        background: none;
        

        color: var(--sb-strong, #0f172a);
    }

    .dark .sb-root .sb-title {
        color: #ffffff;
    }

    /* Search */
    .sb-root .sb-search {
        width: 100%;
        min-height: 44px;
        padding: 8px 32px 8px 38px;
        font-size: .875rem;
        color: var(--sb-text);
        background: var(--sb-field);
        border: 1px solid transparent;
        border-radius: 9999px;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
    }

    .sb-root .sb-search::placeholder {
        color: var(--sb-muted);
    }

    .sb-root .sb-search:focus {
        border-color: color-mix(in srgb, var(--color-sky-500, #38bdf8) 75%, transparent);
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--color-sky-700) 15%, transparent);
    }

    /* Group headers */
    .sb-root .sb-group {
        display: flex;
        width: 100%;
        min-height: 44px;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px 8px 10px;
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .14em;
        color: var(--sb-group-text);
        background: var(--sb-group-bg);
        border: 1px solid var(--sb-border);
        border-radius: 14px;
        transition: background-color .2s ease, transform .2s ease;
    }

    .sb-root .sb-group:hover {
        background: var(--sb-hover);
    }

    .sb-root .sb-group:active {
        transform: scale(.985);
    }

    /* Icon chip: the first svg in the header becomes a gradient tile */
    .sb-root .sb-group > div > svg:first-child {
        box-sizing: content-box;
        width: 16px;
        height: 16px;
        padding: 6px;
        border-radius: 10px;
        color: #fff;
        background: var(--sb-chip);
        box-shadow: 0 4px 10px -2px color-mix(in srgb, var(--color-sky-700) 50%, transparent);
    }

    .sb-root .sb-group--fav > div > svg:first-child {
        background: #f59e0b;
        box-shadow: 0 4px 10px -2px rgba(245, 158, 11, .5);
    }

    .sb-root .sb-group > svg:last-child {
        color: var(--sb-muted);
    }

    /* Menu items */
    .sb-root .sb-item {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        border-radius: 12px;
        color: var(--sb-text);
        transition: background-color .15s ease, color .15s ease;
    }

    .sb-root .sb-item--btn {
        min-height: 40px;
        padding: 6px 12px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1rem;
        text-align: left;
    }

    .sb-root .sb-item > a > svg:first-child,
    .sb-root .sb-item--btn svg:first-child {
        color: var(--sb-muted);
        transition: color .15s ease, transform .2s ease;
    }

    .sb-root .sb-item:hover {
        background: var(--sb-hover);
    }

    .sb-root .sb-item:hover > a > svg:first-child,
    .sb-root .sb-item--btn:hover svg:first-child {
        color: var(--color-sky-500);
        transform: scale(1.1);
    }

    .sb-root .sb-item.is-active {
        background: var(--sb-active-bg);
        color: var(--sb-active-text);
        font-weight: 600;
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--color-sky-500, #38bdf8) 25%, transparent);
    }

    .sb-root .sb-item.is-active > a > svg:first-child,
    .sb-root .sb-item--btn.is-active svg:first-child {
        color: var(--color-sky-500);
    }

    /* glowing accent bar on the active row */
    .sb-root .sb-item.is-active::before {
        content: '';
        position: absolute;
        left: -8px;
        top: 20%;
        bottom: 20%;
        width: 4px;
        border-radius: 0 4px 4px 0;
        background: var(--sb-accent);
        box-shadow: 0 0 12px color-mix(in srgb, var(--color-sky-500, #38bdf8) 80%, transparent);
    }

    .sb-root .sb-item:not(.is-active) > a {
        font-weight: 500;
    }

    /* One type scale for every row label (button text does not inherit reliably) */
    .sb-root .sb-item--btn,
    .sb-root .sb-item--btn span,
    .sb-root .sb-item > a,
    .sb-root .sb-item > a span,
    .sb-root .sidebar-link {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    /* Nested links reuse the pill look */
    .sb-root .sidebar-link {
        border-radius: 10px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1rem;
        color: var(--sb-muted);
    }

    .sb-root .sidebar-link:hover {
        color: var(--sb-text);
        background: var(--sb-hover);
    }

    .sb-root .sidebar-link.text-indigo-600 {
        color: var(--sb-active-text);
        background: var(--sb-active-bg);
    }

    .sb-root .chevron {
        color: var(--sb-muted);
    }

    /* Favourite star: quiet until row hover (always visible when starred / on touch) */
    @media (hover: hover) {
        .sb-root .sb-item .favourite-star[data-favourited="0"] {
            opacity: 0;
            transition: opacity .15s ease, color .15s ease;
        }

        .sb-root .sb-item:hover .favourite-star[data-favourited="0"],
        .sb-root .sb-item .favourite-star[data-favourited="0"]:focus-visible {
            opacity: 1;
        }
    }

    .sb-root .favourite-star[data-favourited="1"] svg {
        filter: drop-shadow(0 0 4px rgba(251, 191, 36, .55));
    }

    /* Footer */
    .sb-root .sb-footer {
        padding: 14px 16px;
        text-align: center;
        border-top: 1px solid var(--sb-border);
    }

    .sb-root .sb-footer span {
        font-size: .7rem;
        letter-spacing: .04em;
        color: var(--sb-muted);
    }

    /* Slimmer scrollbar thumb that fits the new look */
    .sb-root.sidebar-scroll::-webkit-scrollbar {
        width: 5px;
    }

    /* ---------- Hierarchy polish ---------- */
    /* kill the heavy browser focus outline, keep a soft keyboard ring */
    .sb-root button:focus,
    .sb-root a:focus {
        outline: none;
    }

    .sb-root button:focus-visible,
    .sb-root a:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #38bdf8) 35%, transparent);
    }

    /* breathing room between a section card and its rows */
    .sb-root .sb-group + ul {
        margin-top: 10px;
    }

    /* parent rows: lighter, calmer; open state tinted */
    .sb-root .sb-item--btn {
        font-weight: 500;
        min-height: 42px;
    }

    .sb-root .sb-item--btn[aria-expanded="true"] {
        color: var(--sb-active-text);
        background: var(--sb-hover);
    }

    .sb-root .sb-item--btn[aria-expanded="true"] svg:first-child {
        color: var(--color-sky-500);
    }

    .sb-root .sb-item--btn .chevron {
        transition: transform .25s ease;
    }

    /* a parent that merely contains the active page: no pill, no bar */
    .sb-root .sb-item--btn.is-active {
        background: transparent;
        box-shadow: none;
        font-weight: 600;
    }

    .sb-root .sb-item--btn.is-active[aria-expanded="true"] {
        background: var(--sb-hover);
    }

    .sb-root .sb-item--btn.is-active::before {
        display: none;
    }

    /* sub-menu: tree guide line + compact rows */
    .sb-root .sb-sublist {
        margin: 4px 0 6px 21px;
        padding: 0 0 0 10px;
        border-left: 1px solid var(--sb-border);
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .sb-root .sb-subrow {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-radius: 10px;
        transition: background-color .15s ease;
    }

    .sb-root .sb-subrow:hover {
        background: var(--sb-hover);
    }

    .sb-root .sb-sub {
        display: block;
        flex: 1;
        min-width: 0;
        padding: 8px 10px;
        font-size: 0.75rem;
        line-height: 1rem;
        font-weight: 400;
        color: var(--sb-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: color .15s ease;
    }

    .sb-root .sb-subrow:hover .sb-sub {
        color: var(--sb-text);
    }

    .sb-root .sb-subrow.is-active {
        background: var(--sb-active-bg);
    }

    .sb-root .sb-subrow.is-active .sb-sub {
        color: var(--sb-active-text);
        font-weight: 600;
    }

    /* active segment lights up on the guide line */
    .sb-root .sb-subrow.is-active::before {
        content: '';
        position: absolute;
        left: -11px;
        top: 18%;
        bottom: 18%;
        width: 3px;
        border-radius: 4px;
        background: var(--sb-accent);
        box-shadow: 0 0 10px color-mix(in srgb, var(--color-sky-500, #38bdf8) 70%, transparent);
    }

    .sb-root .sb-subrow .favourite-star {
        margin-right: 4px;
        height: 36px;
        width: 36px;
    }

    @media (hover: hover) {
        .sb-root .sb-subrow .favourite-star[data-favourited="0"] {
            opacity: 0;
            transition: opacity .15s ease, color .15s ease;
        }

        .sb-root .sb-subrow:hover .favourite-star[data-favourited="0"] {
            opacity: 1;
        }
    }

    /* =====================================================================
       V3 — clean flat list (settings-menu style). Overrides earlier blocks.
       ===================================================================== */
    .sb-root {
        --sb-fs: 0.75rem;            /* one size for every row label */
        --sb-strong: #0f172a;
        --sb-tint: color-mix(in srgb, var(--color-sky-700) 11%, transparent);
        --sb-tint-text: var(--color-sky-800);
    }

    .dark .sb-root {
        --sb-strong: #ffffff;
        --sb-tint: color-mix(in srgb, var(--color-sky-500, #38bdf8) 15%, transparent);
        --sb-tint-text: var(--color-sky-300);
    }

    .sb-root .sb-logo { box-shadow: none; }

    .sb-root .sb-search {
        min-height: 40px;
        border-radius: 12px;
    }

    /* section labels: plain, quiet */
    .sb-root .sb-group {
        min-height: 32px;
        padding: 6px 12px;
        font-size: 0.6875rem;
        letter-spacing: .12em;
        color: var(--sb-muted);
        background: transparent;
        border: 0;
        border-radius: 10px;
    }

    .sb-root .sb-group:hover { background: var(--sb-hover); }

    .sb-root .sb-group > div > svg:first-child,
    .sb-root .sb-group--fav > div > svg:first-child {
        width: 16px;
        height: 16px;
        padding: 0;
        color: var(--sb-muted);
        background: none;
        box-shadow: none;
        border-radius: 0;
    }

    .sb-root .sb-group--fav > div > svg:first-child { color: #f59e0b; }

    .sb-root .sb-group + ul { margin-top: 4px; }

    /* rows */
    .sb-root .sb-item,
    .sb-root .sb-item--btn {
        border-radius: 10px;
        box-shadow: none;
    }

    .sb-root .sb-item--btn {
        min-height: 40px;
        font-weight: 500;
        color: var(--sb-strong);
    }

    .sb-root .sb-item > a { color: var(--sb-strong); }

    .sb-root .sb-item > a > svg:first-child,
    .sb-root .sb-item--btn svg:first-child {
        color: var(--sb-strong);
        opacity: .75;
        transform: none !important;
    }

    .sb-root .sb-item:hover { background: var(--sb-hover); }

    /* active single row + open parent share the same tinted pill */
    .sb-root .sb-item.is-active,
    .sb-root .sb-item--btn[aria-expanded="true"],
    .sb-root .sb-item--btn.is-active[aria-expanded="true"] {
        background: var(--sb-tint);
        color: var(--sb-tint-text);
        box-shadow: none;
        font-weight: 500;
    }

    .sb-root .sb-item.is-active > a,
    .sb-root .sb-item--btn[aria-expanded="true"] { color: var(--sb-tint-text); }

    .sb-root .sb-item.is-active > a > svg:first-child,
    .sb-root .sb-item--btn[aria-expanded="true"] svg:first-child {
        color: var(--sb-tint-text);
        opacity: 1;
    }

    .sb-root .sb-item.is-active::before,
    .sb-root .sb-subrow.is-active::before { display: none; }

    /* closed parent that contains the current page: just a bolder label */
    .sb-root .sb-item--btn.is-active:not([aria-expanded="true"]) {
        background: transparent;
        font-weight: 600;
    }

    /* children: plain indented text, no guide line */
    .sb-root .sb-sublist {
        margin: 2px 0 6px 0;
        padding: 0;
        border-left: 0;
        gap: 0;
    }

    .sb-root .sb-subrow { border-radius: 10px; }

    .sb-root .sb-sub {
        padding: 9px 10px 9px 44px;
        font-weight: 400;
        color: var(--sb-muted);
    }

    .sb-root .sb-subrow:hover { background: transparent; }
    .sb-root .sb-subrow:hover .sb-sub { color: var(--sb-strong); }

    .sb-root .sb-subrow.is-active { background: transparent; }

    .sb-root .sb-subrow.is-active .sb-sub {
        color: var(--sb-strong);
        font-weight: 700;
    }

    /* single type scale */
    .sb-root .sb-item--btn,
    .sb-root .sb-item--btn span,
    .sb-root .sb-item > a,
    .sb-root .sb-item > a span,
    .sb-root .sb-sub {
        font-size: var(--sb-fs);
        line-height: 1rem;
    }

    .sb-root .chevron,
    .sb-root .sb-group > svg:last-child { color: var(--sb-muted); }

    /* ---------- Section headers (flat, no gradient) ---------- */
    .sb-root {
        --sb-hdr-text: #334155;
        --sb-hdr-tile: color-mix(in srgb, var(--color-sky-700) 13%, transparent);
        --sb-hdr-icon: var(--color-sky-700);
    }

    .dark .sb-root {
        --sb-hdr-text: #e2e8f0;
        --sb-hdr-tile: color-mix(in srgb, var(--color-sky-500, #38bdf8) 16%, transparent);
        --sb-hdr-icon: var(--color-sky-300);
    }

    .sb-root .sb-group {
        min-height: 44px;
        padding: 6px 8px 6px 6px;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: .14em;
        color: var(--sb-hdr-text);
        border-radius: 12px;
    }

    .sb-root .sb-group > div {
        gap: 12px;
    }

    .sb-root .sb-group > div > svg:first-child {
        box-sizing: content-box;
        width: 16px;
        height: 16px;
        padding: 6px;
        color: var(--sb-hdr-icon);
        background: var(--sb-hdr-tile);
        border-radius: 9px;
        transition: background-color .2s ease, color .2s ease;
    }

    .sb-root .sb-group:hover > div > svg:first-child {
        background: var(--sb-hdr-icon);
        color: #fff;
    }

    .sb-root .sb-group--fav > div > svg:first-child {
        color: #d97706;
        background: rgba(245, 158, 11, .15);
    }

    .sb-root .sb-group--fav:hover > div > svg:first-child {
        background: #f59e0b;
        color: #fff;
    }

    .sb-root .sb-group--fav { color: #b45309; }
    .dark .sb-root .sb-group--fav { color: #fcd34d; }

    /* chevron in a small round button */
    .sb-root .sb-group > svg:last-child {
        box-sizing: content-box;
        width: 12px;
        height: 12px;
        padding: 5px;
        border-radius: 6px;
        color: var(--sb-hdr-icon);
        transition: background-color .2s ease, transform .25s ease;
    }

    .sb-root .sb-group:hover > svg:last-child {
        background: var(--sb-hdr-tile);
    }

    /* hairline between a section and the next */
    .sb-root li.mt-4 { margin-top: 18px; }

    /* ---------- Section headers: solid light bar in the theme color ---------- */
    .sb-root .sb-group {
        background: var(--color-sky-50);
        border: 0;
        border-radius: 12px;
        padding: 6px 10px 6px 6px;
        color: var(--color-sky-800);
    }

    .sb-root .sb-group:hover { background: var(--color-sky-100); }

    .sb-root .sb-group > div > svg:first-child,
    .sb-root .sb-group:hover > div > svg:first-child {
        width: 20px;
        height: 20px;
        padding: 0;
        margin-left: 6px;
        background: none;
        border-radius: 0;
        color: var(--color-sky-600);
    }

    .sb-root .sb-group > svg:last-child,
    .sb-root .sb-group:hover > svg:last-child {
        background: none;
        color: inherit;
    }

    .dark .sb-root .sb-group {
        background: color-mix(in srgb, var(--color-sky-900) 20%, transparent);
        border: 0;
        color: var(--color-sky-300);
    }

    .dark .sb-root .sb-group:hover {
        background: color-mix(in srgb, var(--color-sky-900) 30%, transparent);
    }

    .dark .sb-root .sb-group > div > svg:first-child,
    .dark .sb-root .sb-group:hover > div > svg:first-child {
        color: var(--color-sky-300);
    }

    /* Favourites stays amber */
    .sb-root .sb-group--fav { background: #fffbeb; color: #b45309; }
    .sb-root .sb-group--fav:hover { background: #fef3c7; }

    .dark .sb-root .sb-group--fav { background: rgba(120, 53, 15, .2); color: #fcd34d; }
    .dark .sb-root .sb-group--fav:hover { background: rgba(120, 53, 15, .3); }

    .sb-root .sb-group--fav > div > svg:first-child,
    .sb-root .sb-group--fav:hover > div > svg:first-child {
        width: 20px;
        height: 20px;
        padding: 0;
        margin-left: 6px;
        background: none;
        border-radius: 0;
        color: #f59e0b;
    }

    @media (prefers-reduced-motion: reduce) {
        .sb-root *, .sb-root *::before {
            transition: none !important;
            animation: none !important;
        }
    }

    /* =====================================================================
       V4 — Light: "Soft Flat"  /  Dark: "Midnight"  (final overrides)
       ===================================================================== */
    /* ---- shared structure ---- */
    .sb-root .sb-group,
    .sb-root .sb-group:hover {
        min-height: 34px;
        padding: 8px 10px 6px;
        background: transparent;
        border: 0;
        border-radius: 10px;
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: .09em;
        color: var(--sb-muted);
    }

    .sb-root .sb-group:hover { color: var(--sb-strong); }

    .sb-root .sb-group > div { gap: 8px; }

    .sb-root .sb-group > div > svg:first-child,
    .sb-root .sb-group:hover > div > svg:first-child,
    .sb-root .sb-group--fav > div > svg:first-child,
    .sb-root .sb-group--fav:hover > div > svg:first-child {
        width: 15px;
        height: 15px;
        margin-left: 0;
        padding: 0;
        background: none;
        border-radius: 0;
        box-shadow: none;
        color: currentColor;
    }

    .sb-root .sb-group > svg:last-child,
    .sb-root .sb-group:hover > svg:last-child {
        width: 12px;
        height: 12px;
        padding: 0;
        background: none;
        color: var(--sb-muted);
    }

    .sb-root .sb-group--fav,
    .sb-root .sb-group--fav:hover { background: transparent; color: #d97706; }
    .dark .sb-root .sb-group--fav,
    .dark .sb-root .sb-group--fav:hover { background: transparent; color: #fbbf24; }
    .sb-root .sb-group--fav > div > svg:first-child { color: #f59e0b; }

    .sb-root li.mt-4 { margin-top: 8px; }
    .sb-root .sb-group + ul { margin-top: 2px; }

    /* rows */
    .sb-root .sb-item,
    .sb-root .sb-item--btn { border-radius: 10px; }

    .sb-root .sb-item > a,
    .sb-root .sb-item--btn { color: var(--sb-text); }

    .sb-root .sb-item > a > svg:first-child,
    .sb-root .sb-item--btn svg:first-child {
        color: var(--sb-muted);
        opacity: 1;
    }

    .sb-root .sb-item:hover > a > svg:first-child,
    .sb-root .sb-item--btn:hover svg:first-child { color: var(--sb-strong); }

    /* open parent: calm, just bolder */
    .sb-root .sb-item--btn[aria-expanded="true"],
    .sb-root .sb-item--btn.is-active[aria-expanded="true"] {
        background: transparent;
        color: var(--sb-strong);
        font-weight: 600;
    }

    .sb-root .sb-item--btn[aria-expanded="true"] svg:first-child { color: var(--color-sky-600); }
    .sb-root .sb-item--btn[aria-expanded="true"]:hover { background: var(--sb-hover); }

    /* active leaf row */
    .sb-root .sb-item.is-active {
        background: var(--color-sky-50);
        color: var(--color-sky-700);
        font-weight: 600;
        box-shadow: none;
    }

    .sb-root .sb-item.is-active > a { color: var(--color-sky-700); font-weight: 600; }
    .sb-root .sb-item.is-active > a > svg:first-child { color: var(--color-sky-600); }

    .sb-root .sb-item.is-active::before {
        display: block;
        content: '';
        position: absolute;
        left: -12px;
        top: 10px;
        bottom: 10px;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: var(--color-sky-500);
        box-shadow: none;
    }

    /* sub-menu: tree line + compact rows */
    .sb-root .sb-sublist {
        margin: 2px 0 6px 20px;
        padding: 0 0 0 10px;
        border-left: 1px solid var(--sb-border);
        gap: 2px;
    }

    .sb-root .sb-subrow { border-radius: 9px; }

    .sb-root .sb-sub {
        padding: 8px 8px 8px 12px;
        font-weight: 400;
        color: var(--sb-muted);
    }

    .sb-root .sb-subrow:hover { background: var(--sb-hover); }
    .sb-root .sb-subrow:hover .sb-sub { color: var(--sb-strong); }

    .sb-root .sb-subrow.is-active { background: var(--color-sky-50); }

    .sb-root .sb-subrow.is-active .sb-sub {
        color: var(--color-sky-700);
        font-weight: 600;
    }

    .sb-root .sb-subrow.is-active::before {
        display: block;
        content: '';
        position: absolute;
        left: -11px;
        top: 8px;
        bottom: 8px;
        width: 3px;
        border-radius: 3px;
        background: var(--color-sky-500);
        box-shadow: none;
    }

    /* ---- Group titles: uppercase, no icon, greyed "disabled" look (light + dark) ---- */
    .sb-root .sb-group,
    .sb-root .sb-group:hover,
    .sb-root .sb-group--fav,
    .sb-root .sb-group--fav:hover {
        text-transform: uppercase;
        font-weight: 500;
        color: #a3acba;
    }

    .sb-root .sb-group > div > svg:first-child,
    .sb-root .sb-group:hover > div > svg:first-child,
    .sb-root .sb-group--fav > div > svg:first-child,
    .sb-root .sb-group--fav:hover > div > svg:first-child { display: none; }

    .sb-root .sb-group > svg:last-child,
    .sb-root .sb-group:hover > svg:last-child { color: #b9c0cc; }

    .dark .sb-root .sb-group,
    .dark .sb-root .sb-group:hover,
    .dark .sb-root .sb-group--fav,
    .dark .sb-root .sb-group--fav:hover { color: #566379; font-weight: 500; }

    .dark .sb-root .sb-group > svg:last-child,
    .dark .sb-root .sb-group:hover > svg:last-child { color: #566379; }

    /* ---- DARK: Midnight ---- */
    .dark .sb-root .sb-group,
    .dark .sb-root .sb-group:hover {
        background: transparent;
        font-weight: 700;
        font-size: 0.65625rem;
        letter-spacing: .16em;
        color: #5d6b84;
    }

    .dark .sb-root .sb-group:hover { color: #5d6b84; }

    .dark .sb-root .sb-group--fav,
    .dark .sb-root .sb-group--fav:hover { color: #5d6b84; }

    .dark .sb-root .sb-item > a,
    .dark .sb-root .sb-item--btn { color: var(--sb-text); }

    .dark .sb-root .sb-item:hover { background: rgba(255, 255, 255, .05); }
    .dark .sb-root .sb-item:hover > a,
    .dark .sb-root .sb-item--btn:hover { color: #fff; }

    .dark .sb-root .sb-item:hover > a > svg:first-child,
    .dark .sb-root .sb-item--btn:hover svg:first-child { color: var(--color-sky-400, #38bdf8); }

    .dark .sb-root .sb-item--btn[aria-expanded="true"],
    .dark .sb-root .sb-item--btn.is-active[aria-expanded="true"] { color: #fff; }

    .dark .sb-root .sb-item--btn[aria-expanded="true"] svg:first-child { color: var(--color-sky-400, #38bdf8); }
    .dark .sb-root .sb-item--btn[aria-expanded="true"]:hover { background: rgba(255, 255, 255, .05); }

    .dark .sb-root .sb-item.is-active {
        background: linear-gradient(90deg, rgba(14, 165, 233, .16), rgba(14, 165, 233, .04));
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .18);
        color: #fff;
    }

    .dark .sb-root .sb-item.is-active > a { color: #fff; }
    .dark .sb-root .sb-item.is-active > a > svg:first-child { color: var(--color-sky-400, #38bdf8); }

    .dark .sb-root .sb-item.is-active::before {
        background: var(--color-sky-400, #38bdf8);
        box-shadow: 0 0 12px var(--color-sky-400, #38bdf8);
    }

    .dark .sb-root .sb-sublist { border-left-color: rgba(255, 255, 255, .09); }

    .dark .sb-root .sb-subrow:hover { background: rgba(255, 255, 255, .05); }
    .dark .sb-root .sb-subrow:hover .sb-sub { color: #fff; }

    .dark .sb-root .sb-subrow.is-active { background: rgba(14, 165, 233, .13); }
    .dark .sb-root .sb-subrow.is-active .sb-sub { color: #fff; }

    .dark .sb-root .sb-subrow.is-active::before {
        background: var(--color-sky-400, #38bdf8);
        box-shadow: 0 0 10px var(--color-sky-400, #38bdf8);
    }

    /* =====================================================================
       V5 — motion + polish
       ===================================================================== */
    /* sections cascade in each time the drawer opens */
    @keyframes sbIn {
        from { opacity: 0; transform: translateX(-10px); }
        to   { opacity: 1; transform: none; }
    }

    .sb-root ul.space-y-1 > li {
        animation: sbIn .38s cubic-bezier(.2, .8, .2, 1) both;
    }

    .sb-root ul.space-y-1 > li:nth-child(1) { animation-delay: .04s; }
    .sb-root ul.space-y-1 > li:nth-child(2) { animation-delay: .09s; }
    .sb-root ul.space-y-1 > li:nth-child(3) { animation-delay: .14s; }
    .sb-root ul.space-y-1 > li:nth-child(4) { animation-delay: .19s; }
    .sb-root ul.space-y-1 > li:nth-child(5) { animation-delay: .24s; }
    .sb-root ul.space-y-1 > li:nth-child(6) { animation-delay: .29s; }
    .sb-root ul.space-y-1 > li:nth-child(n+7) { animation-delay: .34s; }

    /* active marker grows in instead of popping */
    @keyframes sbMark {
        from { transform: scaleY(0); opacity: 0; }
        to   { transform: scaleY(1); opacity: 1; }
    }

    .sb-root .sb-item.is-active::before,
    .sb-root .sb-subrow.is-active::before {
        transform-origin: center;
        animation: sbMark .35s .25s cubic-bezier(.2, .8, .2, 1) both;
    }

    /* labels nudge forward on hover, icons stay put */
    .sb-root .sb-item > a > span,
    .sb-root .sb-item--btn span,
    .sb-root .sb-sub {
        transition: transform .18s ease, color .15s ease;
    }

    .sb-root .sb-item:not(.is-active):hover > a > span,
    .sb-root .sb-item--btn:hover span,
    .sb-root .sb-subrow:not(.is-active):hover .sb-sub { transform: translateX(3px); }

    /* search: Ctrl K hint + highlighted match */
    .sb-hit mark {
        background: color-mix(in srgb, var(--color-sky-500, #38bdf8) 22%, transparent);
        color: inherit;
        font-weight: 600;
        border-radius: 3px;
        padding: 0 1px;
    }

    /* ---- layout: content grows, footer pinned to the bottom ---- */
    .sb-root { display: flex; flex-direction: column; }
    .sb-root > .space-y-2 { flex: 1 0 auto; }

    /* ---- profile + dock (flat, quiet) ---- */
    .sb-root .sb-footer {
        position: sticky;
        bottom: 0;
        z-index: 2;
        margin-top: auto;
        padding: 10px 12px 8px;
        text-align: left;
        background: var(--sb-bg);
        border-top: 1px solid var(--sb-border);
    }

    .sb-root .sb-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 8px;
        border-radius: 12px;
        background: transparent;
        transition: background-color .15s ease;
    }

    .sb-root .sb-profile:hover { background: var(--sb-hover); }

    .sb-root .sb-profile__av { position: relative; flex: none; }

    .sb-root .sb-profile__av img { width: 40px; height: 40px; }

    .sb-root .sb-profile__dot {
        position: absolute;
        right: -1px;
        bottom: -1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #22c55e;
        border: 2px solid var(--sb-bg);
    }

    .sb-root .sb-profile__name {
        display: block;
        font-size: .8125rem;
        font-weight: 600;
        line-height: 1.2;
        color: var(--sb-strong, #0f172a);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sb-root .sb-profile__sub {
        display: block;
        margin-top: 2px;
        font-size: .6875rem;
        line-height: 1rem;
        color: var(--sb-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sb-root .sb-profile__chev { color: var(--sb-muted); }

    /* dark mode: the card becomes a dark panel with a hairline border (like the Midnight mockup) */
    .dark .sb-root .sb-profile {
        padding-top: 10px;
        padding-bottom: 10px;
        padding-left: 10px;
        border-radius: 16px;
        background: rgba(255, 255, 255, .04);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .09);
    }

    .dark .sb-root .sb-profile:hover {
        background: rgba(255, 255, 255, .07);
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .35);
    }

    .dark .sb-root .sb-profile__name { color: #fff; font-weight: 700; }
    .dark .sb-root .sb-profile__dot { border-color: #0d1829; }

    .dark .sb-root .sb-pill { background: rgba(255, 255, 255, .05); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .07); }
    .dark .sb-root .sb-pill:hover { background: rgba(56, 189, 248, .12); box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .3); color: #fff; }

    /* dark-mode button on the right of the profile card */
    .sb-root .sb-profile { padding-right: 52px; }

    .sb-root .sb-theme {
        position: absolute;
        right: 10px;
        top: 50%;
        z-index: 1;
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        margin-top: -17px;
        border-radius: 10px;
        color: var(--sb-muted);
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, transform .2s ease;
    }

    .sb-root .sb-theme:hover { background: var(--sb-tint); color: var(--sb-tint-text); }
    .sb-root .sb-theme:active { transform: scale(.92); }
    .sb-root .sb-theme svg { grid-area: 1 / 1; width: 18px; height: 18px; transition: transform .4s cubic-bezier(.34, 1.4, .5, 1), opacity .2s ease; }
    .sb-root .sb-theme__sun { opacity: 0; transform: rotate(-90deg) scale(.5); }
    .dark .sb-root .sb-theme__moon { opacity: 0; transform: rotate(90deg) scale(.5); }
    .dark .sb-root .sb-theme__sun { opacity: 1; transform: none; }
    .dark .sb-root .sb-theme:hover { background: rgba(56, 189, 248, .14); color: #fff; }

    /* single full-width Manual Book button */
    .sb-root .sb-dock {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 6px;
        margin-top: 6px;
    }

    .sb-root .sb-pill {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-width: 0;
        height: 38px;
        padding: 0 8px;
        border-radius: 10px;
        background: var(--sb-field);
        font-size: .75rem;
        font-weight: 500;
        color: var(--sb-text);
        white-space: nowrap;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }

    .sb-root .sb-pill:hover { background: var(--sb-tint); color: var(--sb-tint-text); }
    .sb-root .sb-pill > svg { color: var(--sb-muted); }
    .sb-root .sb-pill:hover > svg { color: inherit; }

    .sb-root .sb-pill__new {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--color-sky-500, #0ea5e9);
    }

    /* small light/dark switch */
    .sb-root .sb-pill__label::after { content: 'Dark mode'; }
    .dark .sb-root .sb-pill__label::after { content: 'Light mode'; }

    .sb-root .sb-switch {
        position: relative;
        flex: none;
        width: 28px;
        height: 16px;
        border-radius: 9999px;
        background: #cbd5e1;
        transition: background-color .2s ease;
    }

    .dark .sb-root .sb-switch { background: var(--color-sky-600, #0284c7); }

    .sb-root .sb-switch i {
        position: absolute;
        left: 2px;
        top: 2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #fff;
        transition: transform .2s ease;
    }

    .dark .sb-root .sb-switch i { transform: translateX(12px); }
    .sb-root .sb-switch svg { display: none; }

    .sb-root .sb-footer__copy {
        margin-top: 8px;
        text-align: center;
        font-size: .65625rem;
        color: var(--sb-muted);
        opacity: .7;
    }

    /* ---- profile + Manual Book as ONE card ---- */
    /* light: bright white card, soft border + gentle lift (no grey fill) */
    .sb-root .sb-card {
        border-radius: 16px;
        background: #fff;
        border: 1px solid #e6ebf2;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 10px 22px -14px rgba(15, 23, 42, .22);
    }

    .sb-root .sb-card .sb-profile:hover,
    .sb-root .sb-card .sb-pill:hover { background: var(--color-sky-50, #f0f9ff); }

    .sb-root .sb-card .sb-profile__name { color: #0f172a; font-weight: 700; }
    .sb-root .sb-card .sb-profile__sub { color: #64748b; }
    .sb-root .sb-card .sb-pill { color: #334155; }
    .sb-root .sb-card .sb-pill:hover { color: var(--color-sky-700, #0369a1); }
    .sb-root .sb-card .sb-pill > svg:first-child { color: var(--color-sky-600, #0284c7); }
    .sb-root .sb-card .sb-dock { border-top-color: #eef1f6; }

    /* profile header: plain row on the drawer, hairline below (no band, no card) */
    .sb-root .sb-header--profile {
        padding: 10px 12px;
        background: transparent;
        border-bottom: 1px solid var(--sb-border);
    }

    .sb-root .sb-card--top,
    .dark .sb-root .sb-card--top {
        border: 0;
        background: transparent;
        box-shadow: none;
        transform: none;
    }

    .sb-root .sb-card--top .sb-profile,
    .dark .sb-root .sb-card--top .sb-profile {
        border-radius: 10px;
        padding: 8px 48px 8px 8px;
        background: transparent;
    }

    .sb-root .sb-card--top .sb-profile:hover { background: var(--sb-hover); }
    .dark .sb-root .sb-card--top .sb-profile:hover { background: rgba(255, 255, 255, .05); }

    .sb-root .sb-card--top .sb-profile__av img,
    .dark .sb-root .sb-card--top .sb-profile__av img { width: 38px; height: 38px; box-shadow: none; }

    .sb-root .sb-card--top .sb-profile__name { font-weight: 600; letter-spacing: -.005em; }

    .sb-root .sb-card--top .sb-profile__sub,
    .dark .sb-root .sb-card--top .sb-profile__sub {
        margin-top: 1px;
        font-size: .6875rem;
        font-weight: 400;
        letter-spacing: 0;
        text-transform: none;
        color: var(--sb-muted);
    }

    /* theme button: plain square icon, no tint */
    .sb-root .sb-card--top .sb-theme,
    .dark .sb-root .sb-card--top .sb-theme {
        right: 6px;
        width: 32px;
        height: 32px;
        margin-top: -16px;
        border-radius: 8px;
        background: transparent;
        color: var(--sb-muted);
    }

    .sb-root .sb-card--top .sb-theme:hover { background: var(--sb-hover); color: var(--sb-strong); }
    .dark .sb-root .sb-card--top .sb-theme:hover { background: rgba(255, 255, 255, .08); color: #fff; }
    .sb-root .sb-card--top .sb-theme:hover svg { transform: none; }

    /* Manual Book in the footer: a flat menu-style row (same look as the menu items) */
    .sb-root .sb-footer { border-top: 1px solid var(--sb-border); padding: 8px 12px 6px; }

    .sb-root .sb-card--solo,
    .dark .sb-root .sb-card--solo {
        background: transparent;
        border: 0;
        box-shadow: none;
    }

    .sb-root .sb-card--solo .sb-dock { border-top: 0; }

    .sb-root .sb-card--solo .sb-pill,
    .dark .sb-root .sb-card--solo .sb-pill {
        height: 40px;
        padding: 0 10px;
        gap: 12px;
        border-radius: 10px;
        background: transparent;
        box-shadow: none;
        font-size: .75rem;
        font-weight: 500;
        color: var(--sb-text);
    }

    .sb-root .sb-card--solo .sb-pill > svg:first-child,
    .dark .sb-root .sb-card--solo .sb-pill > svg:first-child { color: var(--sb-muted); width: 20px; height: 20px; }

    .sb-root .sb-card--solo .sb-pill:hover { background: var(--sb-hover); color: var(--sb-strong); }
    .dark .sb-root .sb-card--solo .sb-pill:hover { background: rgba(255, 255, 255, .05); color: #fff; }

    .sb-root .sb-card--solo .sb-pill:hover > svg:first-child { color: var(--color-sky-600, #0284c7); }
    .dark .sb-root .sb-card--solo .sb-pill:hover > svg:first-child { color: var(--color-sky-400, #38bdf8); }

    /* exactly like a menu item: same colours, icon weight and text */
    .sb-root .sb-card--solo .sb-pill,
    .dark .sb-root .sb-card--solo .sb-pill { padding: 0 12px; color: var(--sb-strong); }
    .dark .sb-root .sb-card--solo .sb-pill { color: var(--sb-text); }
    .sb-root .sb-card--solo .sb-pill > svg:first-child { color: var(--sb-strong); opacity: .75; }
    .dark .sb-root .sb-card--solo .sb-pill > svg:first-child { color: var(--sb-text); opacity: .75; }
    .sb-root .sb-card--solo .sb-pill__go { display: none; }
    .sb-root .sb-footer { border-top: 0; padding: 4px 12px 6px; }
    .sb-root .sb-footer__copy { margin-top: 2px; }

    /* keep dark mode as it was */
    .dark .sb-root .sb-card { box-shadow: none; }
    .dark .sb-root .sb-card .sb-profile:hover,
    .dark .sb-root .sb-card .sb-pill:hover { background: rgba(255, 255, 255, .05); }
    .dark .sb-root .sb-card .sb-profile__name { color: #fff; }
    .dark .sb-root .sb-card .sb-profile__sub { color: var(--sb-muted); }
    .dark .sb-root .sb-card .sb-pill { color: var(--sb-text); }
    .dark .sb-root .sb-card .sb-pill:hover { color: #fff; }
    .dark .sb-root .sb-card .sb-pill > svg:first-child { color: var(--sb-muted); }
    .dark .sb-root .sb-card .sb-theme { color: var(--sb-muted); }
    .dark .sb-root .sb-card .sb-theme:hover { background: rgba(56, 189, 248, .14); color: #fff; }

    /* moon button: sky icon, tinted on hover */
    .sb-root .sb-card .sb-theme { color: var(--color-sky-600, #0284c7); }
    .sb-root .sb-card .sb-theme:hover { background: var(--color-sky-100, #e0f2fe); color: var(--color-sky-700, #0369a1); }

    .dark .sb-root .sb-card {
        background: rgba(255, 255, 255, .04);
        border-color: rgba(255, 255, 255, .08);
    }

    .sb-root .sb-card .sb-profile,
    .dark .sb-root .sb-card .sb-profile {
        padding: 10px 50px 10px 10px;
        border-radius: 15px 15px 0 0;
        background: transparent;
        box-shadow: none;
    }

    .sb-root .sb-card .sb-profile:hover { background: var(--sb-hover); box-shadow: none; }
    .dark .sb-root .sb-card .sb-profile:hover { background: rgba(255, 255, 255, .05); box-shadow: none; }

    .sb-root .sb-card .sb-theme { right: 8px; }

    /* name: smaller, wraps instead of cutting off */
    .sb-root .sb-profile__name {
        font-size: .8125rem;
        white-space: normal;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .sb-root .sb-card .sb-dock {
        margin: 0;
        border-top: 1px solid var(--sb-border);
    }

    .dark .sb-root .sb-card .sb-dock { border-top-color: rgba(255, 255, 255, .07); }

    .sb-root .sb-card .sb-pill,
    .dark .sb-root .sb-card .sb-pill {
        height: 40px;
        padding: 0 14px;
        justify-content: flex-start;
        gap: 10px;
        border-radius: 0 0 15px 15px;
        background: transparent;
        box-shadow: none;
    }

    .sb-root .sb-card .sb-pill:hover { background: var(--sb-hover); color: var(--sb-strong); }
    .dark .sb-root .sb-card .sb-pill:hover { background: rgba(255, 255, 255, .05); box-shadow: none; color: #fff; }

    .sb-root .sb-pill__txt { flex: 1; text-align: left; }
    .sb-root .sb-pill__go { color: var(--sb-muted); opacity: .6; transition: transform .2s ease, opacity .2s ease; }
    .sb-root .sb-pill:hover .sb-pill__go { transform: translateX(3px); opacity: 1; }

    .sb-root .sb-footer__copy { margin-top: 10px; opacity: .6; }

    /* Manual Book: light = white button, sky outline, soft lift (style A); dark = glowing cyan (style B) */
    .sb-root .sb-footer { padding: 10px 12px 6px; border-top: 0; }

    /* one divider line above the footer, nothing else */
    .sb-root .sb-footer { border-top: 1px solid var(--sb-border) !important; }
    .sb-root .sb-footer .sb-card--solo,
    .sb-root .sb-footer .sb-card--solo .sb-dock,
    .dark .sb-root .sb-footer .sb-card--solo .sb-dock { border-top: 0 !important; }

    .sb-root .sb-footer .sb-card--solo a.sb-pill {
        height: 40px;
        gap: 9px;
        padding: 0 16px;
        border-radius: 10px;
        justify-content: center;
        background: color-mix(in srgb, var(--color-sky-200, #bae6fd) 40%, #fff);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .7), 0 1px 2px rgba(2, 132, 199, .18);
        color: var(--color-sky-900, #0c4a6e);
        font-size: .8125rem;
        font-weight: 600;
        letter-spacing: .01em;
    }

    .sb-root .sb-footer .sb-card--solo a.sb-pill > svg:first-child { color: var(--color-sky-800, #075985); opacity: 1; width: 17px; height: 17px; }
    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__txt { color: inherit; }

    /* label stays centred next to the icon; the "new" dot floats on the right */
    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__txt { flex: 0 1 auto; text-align: center; }
    .sb-root .sb-footer .sb-card--solo a.sb-pill { position: relative; }
    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__new { position: absolute; right: 14px; top: 50%; margin-top: -3.5px; }

    .sb-root .sb-footer .sb-card--solo a.sb-pill:hover {
        background: var(--color-sky-200, #bae6fd);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .7), 0 4px 10px -4px rgba(2, 132, 199, .4);
        color: var(--color-sky-950, #082f49);
        transform: none;
    }

    .sb-root .sb-footer .sb-card--solo a.sb-pill:hover > svg:first-child { color: var(--color-sky-900, #0c4a6e); }
    .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__new { background: var(--color-sky-600, #0284c7); width: 7px; height: 7px; }

    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill {
        background: rgba(14, 165, 233, .1);
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .25);
        color: var(--color-sky-300, #7dd3fc);
    }

    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill > svg:first-child { color: var(--color-sky-300, #7dd3fc); }

    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill:hover {
        background: rgba(14, 165, 233, .19);
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, .55), 0 0 18px rgba(14, 165, 233, .25);
        color: #fff;
    }

    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill:hover > svg:first-child { color: #fff; }
    .dark .sb-root .sb-footer .sb-card--solo a.sb-pill .sb-pill__new { background: var(--color-sky-400, #38bdf8); }

    /* search: clean outlined field, same radius as the menu rows */
    .sb-root .sb-search {
        min-height: 40px;
        padding: 6px 34px 6px 38px;
        border-radius: 10px;
        font-size: .8125rem;
        background: #fff;
        border: 1px solid #dde3ec;
        box-shadow: none;
    }

    .sb-root .sb-search::placeholder { color: #94a3b8; }
    .sb-root .sb-search:hover { border-color: #c5cedb; }

    .sb-root .sb-search:focus {
        background: #fff;
        border-color: var(--color-sky-500, #0ea5e9);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-500, #0ea5e9) 18%, transparent);
    }

    .sb-root .sb-search-icon { left: 12px; }

    .dark .sb-root .sb-search {
        background: rgba(255, 255, 255, .04);
        border-color: rgba(255, 255, 255, .1);
    }

    .dark .sb-root .sb-search::placeholder { color: #64748b; }
    .dark .sb-root .sb-search:hover { border-color: rgba(255, 255, 255, .2); }

    .dark .sb-root .sb-search:focus {
        background: rgba(255, 255, 255, .06);
        border-color: var(--color-sky-400, #38bdf8);
        box-shadow: 0 0 0 3px rgba(56, 189, 248, .18);
    }

    /* logo: no white tile behind it */
    .sb-root .sb-logo {
        padding: 0;
        background: none;
        border-radius: 0;
        box-shadow: none;
    }

    /* ---- search box: crisp field, lifts and glows in the theme colour on focus ---- */
    .sb-root .sb-search {
        min-height: 40px;
        padding: 6px 34px 6px 38px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #dde3ec;
        box-shadow: none;
        transition: background-color .2s ease, border-color .2s ease, box-shadow .25s ease;
    }

    .sb-root .sb-search:hover { border-color: color-mix(in srgb, var(--color-sky-500, #38bdf8) 35%, var(--sb-border)); }

    .sb-root .sb-search:focus {
        background: #fff;
        border-color: var(--color-sky-400, #38bdf8);
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--color-sky-500, #38bdf8) 16%, transparent),
                    0 6px 16px -8px color-mix(in srgb, var(--color-sky-600, #0284c7) 45%, transparent);
    }

    .sb-root .sb-search-icon { transition: color .2s ease, scale .2s ease; }

    .sb-root div:focus-within > .sb-search-icon {
        color: var(--color-sky-500, #0ea5e9);
        scale: 1.1;
    }

    .dark .sb-root .sb-search {
        background: rgba(255, 255, 255, .05);
        border-color: rgba(255, 255, 255, .08);
        box-shadow: none;
    }

    .dark .sb-root .sb-search:focus {
        background: rgba(255, 255, 255, .08);
        border-color: var(--color-sky-400, #38bdf8);
        box-shadow: 0 0 0 4px rgba(56, 189, 248, .14), 0 0 22px rgba(56, 189, 248, .18);
    }

    /* results list matches the field */
    .sb-root .sb-search ~ div.absolute { border-radius: 14px; }

    /* ---- gliding hover pill (element injected by sidebar_menu script) ---- */
    .sb-root .sb-hl {
        position: absolute;
        left: 0;
        top: 0;
        width: 0;
        height: 0;
        border-radius: 10px;
        pointer-events: none;
        opacity: 0;
        z-index: 0;
        background: color-mix(in srgb, var(--color-sky-700) 8%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--color-sky-700) 8%, transparent);
        transition: transform .24s cubic-bezier(.3, .9, .3, 1), width .24s cubic-bezier(.3, .9, .3, 1),
                    height .24s cubic-bezier(.3, .9, .3, 1), opacity .18s ease;
    }

    /* light: soft sky gradient pill with a small accent tab that travels with it, springy glide */
    .sb-root .sb-hl {
        border-radius: 12px;
        background: color-mix(in srgb, var(--color-sky-500, #0ea5e9) 9%, transparent);
        box-shadow: none;
        transition: transform .32s cubic-bezier(.34, 1.35, .5, 1), width .32s cubic-bezier(.34, 1.35, .5, 1),
                    height .32s cubic-bezier(.34, 1.35, .5, 1), opacity .2s ease;
    }

    .sb-root .sb-hl::before {
        content: '';
        position: absolute;
        left: 0;
        top: 28%;
        bottom: 28%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: var(--color-sky-500, #0ea5e9);
    }

    /* the row under the pill reacts too */
    .sb-root.sb-glide .sb-item:not(.is-active):hover > a > svg:first-child,
    .sb-root.sb-glide .sb-item--btn:not(.is-active):hover svg:first-child { color: var(--color-sky-600, #0284c7); }

    .sb-root.sb-glide .sb-item:not(.is-active):hover > a > span,
    .sb-root.sb-glide .sb-item--btn:not(.is-active):hover span { color: var(--color-sky-800, #075985); }

    .dark .sb-root.sb-glide .sb-item:not(.is-active):hover > a > svg:first-child,
    .dark .sb-root.sb-glide .sb-item--btn:not(.is-active):hover svg:first-child { color: var(--color-sky-400, #38bdf8); }

    .dark .sb-root.sb-glide .sb-item:not(.is-active):hover > a > span,
    .dark .sb-root.sb-glide .sb-item--btn:not(.is-active):hover span { color: #fff; }

    .dark .sb-root .sb-hl::before { background: var(--color-sky-400, #38bdf8); box-shadow: 0 0 10px var(--color-sky-400, #38bdf8); }

    .dark .sb-root .sb-hl {
        background: rgba(255, 255, 255, .06);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .07);
    }

    .sb-root .sb-hl.is-on { opacity: 1; }
    .sb-root .sb-hl.sb-hl--snap { transition: opacity .18s ease; }

    /* rows sit above the pill and stop painting their own hover background */
    .sb-root.sb-glide .sb-item,
    .sb-root.sb-glide .sb-subrow { position: relative; z-index: 1; }

    .sb-root.sb-glide .sb-item:not(.is-active):hover,
    .sb-root.sb-glide .sb-item--btn:not(.is-active):hover,
    .sb-root.sb-glide .sb-item--btn[aria-expanded="true"]:hover,
    .sb-root.sb-glide .sb-subrow:not(.is-active):hover { background: transparent !important; }

    /* ================= SIDEBAR SCROLLBAR ================= */
    .sidebar-scroll {
        scrollbar-width: thin;
        scrollbar-color: rgb(209 213 219) transparent;
        /* gray-300 thumb */
    }

    .sidebar-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb {
        background-color: rgb(209 213 219);
        /* gray-300 */
        border-radius: 9999px;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb:hover {
        background-color: rgb(156 163 175);
        /* gray-400 */
    }

    .dark .sidebar-scroll {
        scrollbar-color: rgb(75 85 99) transparent;
        /* gray-600 thumb */
    }

    .dark .sidebar-scroll::-webkit-scrollbar-thumb {
        background-color: rgb(75 85 99);
        /* gray-600 */
    }

    .dark .sidebar-scroll::-webkit-scrollbar-thumb:hover {
        background-color: rgb(107 114 128);
        /* gray-500 */
    }
</style>
