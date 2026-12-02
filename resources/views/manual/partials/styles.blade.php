<style>
    [x-cloak] { display: none !important; }

    /* =====================================================
       Tokens (accent follows the user's theme colour)
    ===================================================== */
    .mb {
        --mb-bg: #ffffff;
        --mb-soft: #f9fafb;
        --mb-line: #eceef2;
        --mb-line-2: #dfe3e9;
        --mb-ink: #111827;
        --mb-text: #4b5563;
        --mb-mute: #9ca3af;
        --mb-accent: var(--color-sky-600);
        --mb-accent-ink: var(--color-sky-700);
        --mb-tint: rgba(var(--accent-rgb), .09);
        --mb-tint-2: rgba(var(--accent-rgb), .18);

        position: relative;
        display: flex;
        height: calc(100dvh - 3.5rem - 1rem);
        overflow: hidden;
        background: var(--mb-bg);
        border-radius: 12px;
        color: var(--mb-text);
    }

    .dark .mb {
        --mb-bg: #030712;
        --mb-soft: #0b1120;
        --mb-line: #1a2231;
        --mb-line-2: #273244;
        --mb-ink: #f3f4f6;
        --mb-text: #a7b0bf;
        --mb-mute: #6b7280;
        --mb-accent: var(--color-sky-400);
        --mb-accent-ink: var(--color-sky-300);
        --mb-tint: rgba(var(--accent-rgb), .14);
        --mb-tint-2: rgba(var(--accent-rgb), .26);
    }

    .mb svg { width: 18px; height: 18px; flex: none; }

    /* =====================================================
       Sidebar
    ===================================================== */
    .mb-side {
        display: flex;
        flex-direction: column;
        width: 280px;
        flex: none;
        border-right: 1px solid var(--mb-line);
        background: var(--mb-bg);
    }

    .mb-brand { display: flex; align-items: center; gap: 12px; padding: 20px 20px 16px; }
    .mb-brand strong { display: block; color: var(--mb-ink); font-size: 0.9375rem; line-height: 1.2; }
    .mb-brand small { display: block; color: var(--mb-mute); font-size: 0.75rem; }

    .mb-brand-icon {
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--mb-tint);
        color: var(--mb-accent);
    }

    .mb-search {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 16px 12px;
        padding: 0 12px;
        height: 38px;
        border: 1px solid var(--mb-line-2);
        border-radius: 10px;
        color: var(--mb-mute);
        transition: border-color .15s, box-shadow .15s;
    }

    .mb-search:focus-within { border-color: var(--mb-accent); box-shadow: 0 0 0 3px var(--mb-tint); }

    .mb .mb-search input {
        flex: 1;
        min-width: 0;
        padding: 0;
        border: 0;
        outline: 0;
        background: transparent;
        box-shadow: none;
        font-size: 0.8125rem;
        color: var(--mb-ink);
    }

    .mb-search kbd {
        padding: 0 6px;
        border: 1px solid var(--mb-line-2);
        border-radius: 5px;
        font-size: 0.6875rem;
        font-family: inherit;
    }

    .mb-nav { flex: 1; overflow-y: auto; padding: 0 12px 24px; scrollbar-width: thin; }

    .mb-label {
        padding: 0 10px;
        margin: 18px 0 8px;
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: .09em;
        text-transform: uppercase;
        color: var(--mb-mute);
    }

    .mb-link, .mb-section-btn, .mb-group-btn, .mb-leaf {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 8px 10px;
        border-radius: 8px;
        text-align: left;
        font-size: 0.84375rem;
        color: var(--mb-text);
        transition: background .12s, color .12s;
    }

    .mb-link:hover, .mb-section-btn:hover, .mb-group-btn:hover, .mb-leaf:hover { background: var(--mb-soft); color: var(--mb-ink); }
    .mb-link i { width: 18px; text-align: center; color: var(--mb-mute); }
    .mb-link.is-active, .mb-leaf.is-active { background: var(--mb-tint); color: var(--mb-accent-ink); font-weight: 600; }
    .mb-link.is-active i { color: var(--mb-accent); }

    .mb-section-btn { font-weight: 500; color: var(--mb-ink); }
    .mb-section-btn svg { color: var(--mb-mute); }
    .mb-section-btn.is-active svg { color: var(--mb-accent); }

    .mb-section-btn span, .mb-group-btn span, .mb-leaf span { flex: 1; min-width: 0; }

    .mb-section-btn > i, .mb-group-btn > i { font-size: 0.5625rem; color: var(--mb-mute); transition: transform .18s; }
    .mb-section-btn > i.is-open, .mb-group-btn > i.is-open { transform: rotate(90deg); }

    .mb-section-btn.is-active { background: var(--mb-soft); }
    .mb-section-btn.is-empty { color: var(--mb-mute); font-weight: 400; }
    .mb-count { min-width: 20px; padding: 0 6px; border-radius: 99px; background: var(--mb-tint); font-size: 0.6875rem; font-weight: 600; line-height: 18px; text-align: center; color: var(--mb-accent-ink); }

    .mb-tree { margin: 2px 0 6px 19px; padding-left: 10px; border-left: 1px solid var(--mb-line); }
    .mb-leaf { position: relative; padding-top: 6px; padding-bottom: 6px; font-size: 0.8125rem; }
    .mb-leaf.is-soon { color: var(--mb-mute); }
    .mb-leaf.is-active::before { content: ''; position: absolute; left: -11px; top: 6px; bottom: 6px; width: 2px; border-radius: 2px; background: var(--mb-accent); }
    .mb-nav .mb-label { margin-top: 20px; }

    .mb-leaf em, .mb-card-body em {
        padding: 1px 7px;
        border: 1px solid var(--mb-line-2);
        border-radius: 99px;
        font-size: 0.625rem;
        font-style: normal;
        font-weight: 500;
        color: var(--mb-mute);
    }

    .mb-none { padding: 16px 10px; font-size: 0.8125rem; color: var(--mb-mute); }
    .mb-backdrop { display: none; }

    /* =====================================================
       Main area + top bar
    ===================================================== */
    .mb-main { flex: 1; min-width: 0; overflow-y: auto; }

    .mb-bar {
        position: sticky;
        top: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        gap: 12px;
        height: 52px;
        padding: 0 32px;
        border-bottom: 1px solid var(--mb-line);
        background: var(--mb-bg);
    }

    .mb-progress { position: absolute; left: 0; bottom: -1px; height: 2px; background: var(--mb-accent); transition: width .1s linear; }

    .mb-crumbs { display: flex; flex: 1; align-items: center; gap: 8px; min-width: 0; overflow: hidden; white-space: nowrap; font-size: 0.78125rem; color: var(--mb-mute); }
    .mb-crumbs a:hover { color: var(--mb-accent); }
    .mb-crumbs i { font-size: 0.5rem; }
    .mb-crumbs .is-last { overflow: hidden; text-overflow: ellipsis; color: var(--mb-ink); font-weight: 500; }

    .mb-lang { display: inline-flex; padding: 3px; border: 1px solid var(--mb-line-2); border-radius: 99px; }
    .mb-lang button { padding: 3px 14px; border-radius: 99px; font-size: 0.75rem; font-weight: 600; color: var(--mb-mute); }
    .mb-lang button.is-on { background: var(--color-sky-600); color: #fff; }

    .mb-icon-btn { width: 34px; height: 34px; border-radius: 8px; color: var(--mb-text); }
    .mb-icon-btn:hover { background: var(--mb-soft); }
    .mb-burger { display: none; }

    /* =====================================================
       Reading page
    ===================================================== */
    .mb-page { display: flex; justify-content: center; align-items: flex-start; gap: 56px; padding: 40px 32px 80px; }
    .mb-article { width: 100%; max-width: 880px; min-width: 0; }

    .mb-head { margin-bottom: 28px; padding-bottom: 22px; border-bottom: 1px solid var(--mb-line); }
    .mb-eyebrow { margin-bottom: 8px; font-size: 0.71875rem; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: var(--mb-accent); }
    .mb-head h1 { font-size: 2rem; line-height: 1.2; font-weight: 700; letter-spacing: -.025em; color: var(--mb-ink); }
    .mb-sub { margin-top: 8px; font-size: 0.9375rem; color: var(--mb-text); }
    .mb-meta { display: flex; gap: 20px; margin-top: 14px; font-size: 0.78125rem; color: var(--mb-mute); }
    .mb-meta i { margin-right: 4px; }

    .mb-toc {
        position: sticky;
        top: 92px;
        width: 232px;
        flex: none;
        max-height: calc(100dvh - 200px);
        overflow-y: auto;
        scrollbar-width: thin;
    }

    .mb-toc .mb-label { margin-top: 0; padding: 0; }
    .mb-toc ul { border-left: 1px solid var(--mb-line); }
    .mb-toc ul ul { border-left: 0; }
    .mb-toc li button { display: block; width: 100%; margin-left: -1px; padding: 5px 0 5px 14px; border-left: 2px solid transparent; text-align: left; font-size: 0.78125rem; line-height: 1.45; color: var(--mb-mute); }
    .mb-toc li button:hover { color: var(--mb-ink); }
    .mb-toc li button.is-on { border-left-color: var(--mb-accent); color: var(--mb-accent-ink); font-weight: 600; }
    .mb-toc ul ul button { padding-left: 28px; font-size: 0.75rem; }
    .mb-toc ul ul button.is-on { border-left-color: transparent; }
    /* Long headings, questions and contents entries wrap (the app keeps buttons on one line). */
    .mb-doc button, .mb-toc button { white-space: normal; }
    .mb-top { margin-top: 18px; font-size: 0.75rem; color: var(--mb-mute); }
    .mb-top:hover { color: var(--mb-accent); }

    .mb-pager { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 48px; padding-top: 24px; border-top: 1px solid var(--mb-line); }
    .mb-pager a { display: block; padding: 14px 18px; border: 1px solid var(--mb-line-2); border-radius: 12px; transition: border-color .15s; }
    .mb-pager a:hover { border-color: var(--mb-accent); }
    .mb-pager a.is-next { text-align: right; }
    .mb-pager small { display: block; font-size: 0.71875rem; color: var(--mb-mute); }
    .mb-pager strong { display: block; margin-top: 2px; font-size: 0.875rem; color: var(--mb-ink); }
    .mb-pager a:hover strong { color: var(--mb-accent-ink); }

    .mb-empty { padding: 72px 20px; text-align: center; }
    .mb-empty > i { font-size: 1.75rem; color: var(--mb-accent); }
    .mb-empty h2 { margin-top: 16px; font-size: 1.125rem; font-weight: 600; color: var(--mb-ink); }
    .mb-empty p { margin-top: 6px; font-size: 0.875rem; }
    .mb-btn { display: inline-block; margin-top: 20px; padding: 8px 18px; border-radius: 99px; background: var(--color-sky-600); font-size: 0.8125rem; font-weight: 600; color: #fff; }

    /* =====================================================
       Home
    ===================================================== */
    .mb-home { max-width: 1120px; margin: 0 auto; padding: 0 32px 80px; }
    .mb-hero { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px 32px; padding: 40px 0 20px; }
    .mb-hero h1 { font-size: 1.75rem; line-height: 1.2; font-weight: 700; letter-spacing: -.02em; color: var(--mb-ink); }
    .mb-hero h1 span { color: var(--mb-accent); }
    .mb-hero .mb-sub { margin-top: 4px; font-size: 0.875rem; }
    .mb-search-lg { width: 380px; max-width: 100%; height: 44px; margin: 0; padding: 0 16px; border-radius: 99px; gap: 10px; text-align: left; }
    .mb .mb-search-lg input { font-size: 0.875rem; }

    .mb-popular { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 20px; }
    .mb-popular small { margin-right: 4px; font-size: 0.6875rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--mb-mute); }
    .mb-chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 13px; border: 1px solid var(--mb-line-2); border-radius: 99px; font-size: 0.8125rem; color: var(--mb-text); transition: border-color .15s, background .15s, color .15s; }
    a.mb-chip:hover { border-color: var(--mb-tint-2); background: var(--mb-tint); color: var(--mb-accent-ink); }

    .mb-later { margin-top: 8px; padding-top: 20px; border-top: 1px solid var(--mb-line); }
    .mb-later h3 { margin-bottom: 10px; font-size: 0.6875rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--mb-mute); }
    .mb-later-row { display: flex; flex-wrap: wrap; gap: 8px; }
    .mb-chip.is-later { border-style: dashed; color: var(--mb-mute); cursor: default; }
    .mb-chip.is-later svg { width: 14px; height: 14px; }
    .mb-chip.is-later b { font-size: 0.75rem; font-weight: 500; opacity: .8; }

    .mb-faq-link { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; padding: 18px 22px; border-radius: 14px; background: var(--mb-tint); }
    .mb-faq-link > span:nth-child(2) { flex: 1; }
    .mb-faq-link strong { display: block; font-size: 0.9375rem; color: var(--mb-ink); }
    .mb-faq-link small { display: block; font-size: 0.8125rem; color: var(--mb-text); }
    .mb-faq-link > i { color: var(--mb-accent); transition: transform .15s; }
    .mb-faq-link:hover > i { transform: translateX(4px); }
    .mb-faq-link .mb-card-icon { background: var(--mb-bg); }

    .mb-grid { columns: 3 280px; column-gap: 16px; }
    .mb-card { break-inside: avoid; margin-bottom: 16px; padding: 20px; border: 1px solid var(--mb-line-2); border-radius: 14px; transition: border-color .15s; }
    .mb-card:hover { border-color: var(--mb-tint-2); }
    .mb-card-head { display: flex; align-items: center; gap: 12px; padding-bottom: 14px; margin-bottom: 8px; border-bottom: 1px solid var(--mb-line); }
    .mb-card-head h2 { font-size: 0.9375rem; font-weight: 600; color: var(--mb-ink); }
    .mb-card-head small { display: block; font-size: 0.75rem; color: var(--mb-mute); }
    .mb-card-icon { display: grid; place-items: center; width: 38px; height: 38px; flex: none; border-radius: 10px; background: var(--mb-tint); color: var(--mb-accent); }
    .mb-card-group { margin: 12px 0 2px; font-size: 0.6875rem; font-weight: 600; letter-spacing: .07em; text-transform: uppercase; color: var(--mb-mute); }
    .mb-card-body a { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 6px 0; font-size: 0.84375rem; color: var(--mb-text); }
    .mb-card-body a i { font-size: 0.6875rem; color: var(--mb-accent); opacity: 0; transform: translateX(-5px); transition: opacity .15s, transform .15s; }
    .mb-card-body a:hover { color: var(--mb-accent-ink); }
    .mb-card-body a:hover i { opacity: 1; transform: none; }
    .mb-card-body a.is-soon { color: var(--mb-mute); }

    /* long cards: groups fold into sections */
    .mb-card-head .mb-tool { margin-left: auto; padding: 4px 8px; border-radius: 8px; font-size: 0.75rem; font-weight: 600; color: var(--mb-accent-ink); transition: background .15s; }
    .mb-card-head .mb-tool:hover { background: var(--mb-tint); }
    .mb-acc + .mb-acc { border-top: 1px solid var(--mb-line); }
    .mb-acc-head { display: flex; align-items: center; gap: 10px; width: calc(100% + 16px); margin: 0 -8px; padding: 10px 8px; border-radius: 8px; text-align: left; font-size: 0.8125rem; font-weight: 600; color: var(--mb-ink); transition: background .15s; }
    .mb-acc-head > span { flex: 1; }
    .mb-card-body .mb-acc-head em { min-width: 22px; padding: 0 7px; border: 0; border-radius: 99px; background: var(--mb-tint); font-size: 0.6875rem; font-weight: 600; line-height: 18px; text-align: center; color: var(--mb-accent-ink); }
    .mb-acc-head svg { width: 14px; height: 14px; flex: none; color: var(--mb-mute); transition: transform .2s; }
    .mb-acc-head:hover { background: var(--mb-soft); }
    .mb-acc-head.is-open svg { transform: rotate(180deg); color: var(--mb-accent); }
    .mb-acc-head:focus-visible { outline: 2px solid var(--mb-accent); outline-offset: 1px; }
    .mb-acc-pages { margin-left: 12px; padding: 0 0 8px 10px; border-left: 2px solid var(--mb-tint-2); }
    .mb-card-body a { margin: 0 -8px; padding: 7px 8px; border-radius: 8px; }
    .mb-card-body a:hover { background: var(--mb-soft); }
    .mb-card-body { padding-top: 6px; }

    /* =====================================================
       Page content (restyles the shared markup of every guide)
    ===================================================== */
    .mb-doc { font-size: 0.90625rem; line-height: 1.75; }
    .mb-doc > div { max-width: none; margin: 0; padding: 0; }
    .mb-doc > div > * { margin-block: 0; }
    .mb-doc > div > * + * { margin-top: 14px; }
    .mb-doc > div.space-y-12 > section + section { margin-top: 40px; }

    /* language switch lives in the top bar */
    .mb-doc > div > div.flex.justify-end:first-child { display: none; }
    .mb-doc > div > div.flex.justify-end:first-child + * { margin-top: 0; }

    .mb-doc p, .mb-doc ul, .mb-doc ol { color: var(--mb-text); }
    .mb-doc strong { font-weight: 600; color: var(--mb-ink); }

    /* dummy-data notice: one quiet line */
    .mb-doc div.rounded-xl.border.border-gray-300 { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 10px; margin-bottom: 26px; padding: 0 0 0 14px; border: 0; border-left: 2px solid var(--mb-line-2); border-radius: 0; background: none; }
    .mb-doc div.rounded-xl.border.border-gray-300 h3 { margin: 0; padding: 0; font-size: 0.6875rem; letter-spacing: .08em; color: var(--mb-mute); }
    .mb-doc div.rounded-xl.border.border-gray-300 h3::before { content: none; }
    .mb-doc div.rounded-xl.border.border-gray-300 p { flex: 1 1 320px; margin: 0; font-size: 0.78125rem; line-height: 1.6; color: var(--mb-mute); }

    /* chapters */
    .mb-doc div.rounded-xl.border.border-gray-200 { border: 1px solid var(--mb-line-2); border-radius: 14px; transition: border-color .15s; }
    .mb-doc div.rounded-xl.border.border-gray-200:hover,
    .mb-doc div.rounded-xl.border.border-gray-200:has(> button + div:not([style*="display: none"])) { border-color: var(--mb-tint-2); }

    .mb-doc button.justify-between.px-6,
    .mb-doc div.px-6.py-4.font-semibold { gap: 16px; padding: 17px 22px; border-radius: 14px; font-size: 1rem; line-height: 1.4; color: var(--mb-ink); scroll-margin-top: 68px; }
    .mb-doc button.justify-between.px-6:hover { background: var(--mb-soft); }
    .mb-doc button.justify-between.px-6 > span:last-child { display: grid; place-items: center; width: 28px; height: 28px; flex: none; border-radius: 99px; background: var(--mb-tint); font-size: 1.0625rem; font-weight: 400; line-height: 1; color: var(--mb-accent); }
    .mb-doc button.justify-between.px-6:has(+ div:not([style*="display: none"])) { border-radius: 14px 14px 0 0; }
    .mb-doc button.justify-between.px-6:has(+ div:not([style*="display: none"])) > span:last-child { background: var(--color-sky-600); color: #fff; }
    .mb-doc button.justify-between.px-6 + div { padding: 22px 22px 26px; border-top: 1px solid var(--mb-line); }
    .mb-doc div.px-6.py-4.font-semibold + div { padding: 20px 22px 24px; border-top: 1px solid var(--mb-line); }

    /* headings */
    .mb-doc h2 { margin-bottom: 4px; padding-bottom: 10px; border-bottom: 1px solid var(--mb-line); font-size: 1.25rem; font-weight: 700; letter-spacing: -.01em; color: var(--mb-ink); scroll-margin-top: 68px; }
    .mb-doc h3 { position: relative; padding-left: 13px; font-size: 0.96875rem; font-weight: 600; line-height: 1.5; color: var(--mb-ink); scroll-margin-top: 68px; }
    .mb-doc h3::before { content: ""; position: absolute; top: .28em; left: 0; width: 3px; height: 1em; border-radius: 3px; background: var(--mb-accent); }
    .mb-doc h4 { font-weight: 600; color: var(--mb-ink); }

    /* lists */
    .mb-doc ul.list-disc { list-style: none; padding-left: 0; }
    .mb-doc ul.list-disc > li { position: relative; padding-left: 20px; }
    .mb-doc ul.list-disc > li::before { content: ""; position: absolute; top: .72em; left: 5px; width: 5px; height: 5px; border-radius: 99px; background: var(--mb-accent); }
    .mb-doc ul.list-disc ul.list-disc { margin-top: 4px; }
    .mb-doc ul.list-disc ul.list-disc > li::before { background: transparent; border: 1px solid var(--mb-accent); }

    .mb-doc ol.list-decimal { list-style: none; padding-left: 0; counter-reset: mb-step; }
    .mb-doc ol.list-decimal > li { position: relative; padding-left: 38px; counter-increment: mb-step; }
    .mb-doc ol.list-decimal > li::before { content: counter(mb-step); position: absolute; top: 0; left: 0; display: grid; place-items: center; width: 25px; height: 25px; border-radius: 99px; background: var(--mb-tint); font-size: 0.75rem; font-weight: 700; color: var(--mb-accent-ink); }

    /* hand-numbered steps become a timeline */
    .mb-doc ol > li.flex { position: relative; }
    .mb-doc ol > li.flex > span.rounded-full { background: var(--mb-tint); color: var(--mb-accent-ink); }
    .mb-doc ol > li.flex:not(:last-child)::after { content: ""; position: absolute; top: 28px; bottom: -8px; left: 11.5px; width: 1px; background: var(--mb-line-2); }

    /* callouts */
    .mb-doc .manual-note {
        --tone: var(--mb-accent);
        --tone-bg: var(--mb-tint);
        --icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M12 11v5M12 8h.01'/%3E%3C/svg%3E");
        position: relative;
        padding: 13px 18px 13px 48px;
        border-radius: 10px;
        background: var(--tone-bg);
        font-size: 0.84375rem;
        line-height: 1.65;
        color: var(--mb-ink);
    }

    .mb-doc .manual-note::before { content: ""; position: absolute; top: 15px; left: 17px; width: 18px; height: 18px; background: var(--tone); -webkit-mask: var(--icon) center / contain no-repeat; mask: var(--icon) center / contain no-repeat; }
    .mb-doc .manual-note p { margin-top: 4px; color: inherit; }
    .mb-doc .manual-note > strong { display: block; }

    .mb-doc .manual-warning,
    .mb-doc .manual-caution {
        --tone: #d97706;
        --tone-bg: rgba(245, 158, 11, .1);
        --icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3.5 2.5 20h19L12 3.5zM12 10v4M12 17h.01'/%3E%3C/svg%3E");
    }

    .mb-doc .manual-important {
        --tone: #dc2626;
        --tone-bg: rgba(239, 68, 68, .09);
        --icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M8.5 3h7L21 8.5v7L15.5 21h-7L3 15.5v-7L8.5 3zM12 8v5M12 16h.01'/%3E%3C/svg%3E");
    }

    .mb-doc .manual-success {
        --tone: #059669;
        --tone-bg: rgba(16, 185, 129, .1);
        --icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='m8 12.5 3 3 5-6'/%3E%3C/svg%3E");
    }

    /* screenshots */
    .mb-doc div.rounded-xl.bg-gray-50 { padding: 14px; border: 1px solid var(--mb-line); background: var(--mb-soft); }
    .mb-doc .manual-figure { display: flex; flex-direction: column; align-items: center; margin: 0; text-align: center; }
    .mb-doc img { display: block; max-width: 100%; height: auto; margin-inline: auto; border: 1px solid var(--mb-line-2); border-radius: 8px; box-shadow: none; cursor: zoom-in; transition: border-color .15s; }
    .mb-doc img:hover { border-color: var(--mb-accent); }
    .mb-doc figcaption, .mb-doc img + p, .mb-doc .mb-noimg + p { margin-top: 10px; text-align: center; font-size: 0.75rem; color: var(--mb-mute); }
    .mb-doc img.mb-missing { display: none; }
    .mb-noimg { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; width: 100%; min-height: 130px; border: 1px dashed var(--mb-line-2); border-radius: 8px; font-size: 0.78125rem; color: var(--mb-mute); }
    .mb-noimg i { font-size: 1.375rem; }

    /* tables */
    .mb-doc table { width: 100%; border: 1px solid var(--mb-line-2); border-radius: 10px; border-collapse: separate; border-spacing: 0; overflow: hidden; font-size: 0.8125rem; }
    .mb-doc thead, .mb-doc thead tr { background: var(--mb-soft); }
    .mb-doc th { padding: 10px 14px; border-bottom: 1px solid var(--mb-line-2); text-align: left; font-size: 0.6875rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--mb-mute); }
    .mb-doc td { padding: 10px 14px; border-top: 1px solid var(--mb-line); }
    .mb-doc tbody tr:first-child td { border-top: 0; }

    /* =====================================================
       FAQ
    ===================================================== */
    .mb-doc .faq-search { display: flex; margin: 0 0 8px; }
    .mb-doc .faq-card { border-bottom: 1px solid var(--mb-line); }
    .mb-doc .faq-card + .faq-card { margin-top: 0; }
    .mb-doc .faq-question { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: 100%; padding: 17px 4px; text-align: left; font-size: 0.9375rem; font-weight: 600; line-height: 1.5; color: var(--mb-ink); }
    .mb-doc .faq-question:hover { color: var(--mb-accent-ink); }
    .mb-doc .faq-question::after { content: "+"; display: grid; place-items: center; width: 28px; height: 28px; flex: none; border-radius: 99px; background: var(--mb-tint); font-size: 1.0625rem; font-weight: 400; line-height: 1; color: var(--mb-accent); }
    .mb-doc .faq-question:has(+ .faq-answer:not([style*="display: none"])) { color: var(--mb-accent-ink); }
    .mb-doc .faq-question:has(+ .faq-answer:not([style*="display: none"]))::after { content: "−"; background: var(--color-sky-600); color: #fff; }
    .mb-doc .faq-answer { padding: 0 48px 20px 4px; font-size: 0.875rem; }
    .mb-doc .faq-answer p > strong:first-child { display: inline-block; margin-right: 6px; padding: 0 7px; border-radius: 5px; background: var(--mb-tint); font-size: 0.65625rem; letter-spacing: .05em; color: var(--mb-accent-ink); }
    .mb-doc .faq-none { padding: 40px 0; text-align: center; color: var(--mb-mute); }

    /* =====================================================
       Screenshot viewer
    ===================================================== */
    .mb-zoom { position: fixed; inset: 0; z-index: 999; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; padding: 48px 24px; background: rgba(3, 7, 18, .9); cursor: zoom-out; }
    .mb-zoom img { max-width: 100%; max-height: calc(100% - 40px); border-radius: 8px; }
    .mb-zoom p { font-size: 0.8125rem; color: #d1d5db; }
    .mb-zoom button { position: absolute; top: 16px; right: 20px; width: 38px; height: 38px; border-radius: 99px; background: rgba(255, 255, 255, .12); color: #fff; }

    /* =====================================================
       Smaller screens
    ===================================================== */
    @media (max-width: 1279px) {
        .mb-toc { display: none !important; }
    }

    @media (max-width: 1023px) {
        .mb-burger { display: block; }
        .mb-side { position: fixed; top: 0; bottom: 0; left: 0; z-index: 70; max-width: 85vw; transform: translateX(-100%); visibility: hidden; transition: transform .22s ease, visibility .22s; }
        .mb-side.is-open { transform: none; visibility: visible; }
        .mb-backdrop { display: block; position: fixed; inset: 0; z-index: 65; background: rgba(3, 7, 18, .45); }
        .mb-bar { padding: 0 14px; }
        .mb-page { padding: 24px 16px 56px; }
        .mb-home { padding: 0 16px 56px; }
        .mb-hero { padding: 36px 0 28px; }
        .mb-hero h1 { font-size: 1.75rem; }
        .mb-head h1 { font-size: 1.5625rem; }
    }

    @media (max-width: 640px) {
        .mb-crumbs a, .mb-crumbs i, .mb-crumbs span:not(.is-last) { display: none; }
        .mb-pager { grid-template-columns: 1fr; }
        .mb-doc button.justify-between.px-6 { padding: 14px 16px; font-size: 0.90625rem; }
        .mb-doc button.justify-between.px-6 + div { padding: 18px 16px 20px; }
        .mb-doc .faq-answer { padding-right: 4px; }
    }
</style>
