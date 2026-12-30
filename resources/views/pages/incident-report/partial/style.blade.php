    <style>
        .tir-hint { margin-left:.25rem; font-size:.6875rem; font-weight:500; letter-spacing:0; text-transform:none; color:#94a3b8; }
        .tir-drop-fill { flex:1 1 auto; justify-content:center; min-height:11rem; }
        .tir-drop { display:flex; flex-direction:column; align-items:center; gap:.25rem; padding:1.25rem; border:2px dashed #cbd5e1; border-radius:.5rem; text-align:center; cursor:pointer; font-size:.875rem; color:#475569; transition:border-color .15s, background .15s; }
        .tir-drop:hover, .tir-drop.drag { border-color:var(--color-sky-600,#2563eb); background:color-mix(in srgb, var(--color-sky-600,#2563eb) 6%, transparent); }
        .tir-drop > i { font-size:1.5rem; color:#94a3b8; }
        .tir-drop small { color:#94a3b8; }
        .dark .tir-drop { border-color:rgba(255,255,255,.2); color:#cbd5e1; }
        .tir-file { display:flex; align-items:center; gap:.625rem; padding:.375rem .625rem; border:1px solid #e2e8f0; border-radius:.5rem; background:#fff; font-size:.8125rem; }
        .dark .tir-file { background:#0b1220; border-color:rgba(255,255,255,.1); color:#e2e8f0; }
        .tir-file .thumb { display:flex; width:2.25rem; height:2.25rem; flex-shrink:0; align-items:center; justify-content:center; overflow:hidden; border-radius:.375rem; background:#f1f5f9; color:#94a3b8; }
        .tir-file .thumb img { width:100%; height:100%; object-fit:cover; }
        .tir-file .name { min-width:0; flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .tir-file .meta { font-size:.6875rem; color:#94a3b8; }
        .tir-file button { flex-shrink:0; width:1.75rem; height:1.75rem; border-radius:.375rem; color:#94a3b8; }
        .tir-file button:hover { background:#fee2e2; color:#dc2626; }
    </style>

    <style>
        #tirFormModal.open, #tirDetailModal.open { display: flex; }
        .tir-badge { display:inline-block; padding:2px 10px; border-radius:9999px; font-size:.6875rem; font-weight:700; text-transform:uppercase; }
        .tir-dl dt { font-size:.6875rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; }
        .tir-dl dd { margin:0 0 .75rem; font-size:.875rem; white-space:pre-wrap; color:#1f2937; }
        .dark .tir-dl dd { color:#e5e7eb; }
    </style>
    <style>
        /* ---- action modal ---- */
        #tirActionModal.open, #tirApproverModal.open { display: flex; }
        .tir-act-icon { display:inline-flex; width:2.5rem; height:2.5rem; flex-shrink:0; align-items:center; justify-content:center; border-radius:.75rem; color:#fff; font-size:1rem; background:#0284c7; }
        #tirActionModal[data-color="green"] .tir-act-icon, #tirActionModal[data-color="green"] #act_submit { background:#16a34a; }
        #tirActionModal[data-color="red"] .tir-act-icon, #tirActionModal[data-color="red"] #act_submit { background:#dc2626; }
        #tirActionModal[data-color="sky"] .tir-act-icon, #tirActionModal[data-color="sky"] #act_submit { background:#0284c7; }
        #tirActionModal #act_submit:hover { filter:brightness(.92); }
        #tirActionModal #act_submit:disabled { opacity:.6; }
        .tir-tile { border:1px solid #e2e8f0; border-radius:.75rem; background:#f8fafc; padding:.625rem 1rem; min-width:0; }
        .dark .tir-tile { border-color:rgba(255,255,255,.06); background:rgba(255,255,255,.03); }
        .tir-tile .k { font-size:.625rem; font-weight:500; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; }
        .tir-tile .v { margin-top:.25rem; font-size:.875rem; font-weight:600; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .dark .tir-tile .v { color:#fff; }
        .tir-warn { display:flex; align-items:flex-start; gap:.625rem; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; border-radius:.75rem; padding:.75rem 1rem; font-size:.8125rem; }
        .tir-warn i { margin-top:.125rem; }
        #tirActionModal .hidden, .tir-warn.hidden { display:none !important; }
        .tir-step { display:flex; align-items:center; gap:.625rem; border:1px solid #e2e8f0; border-radius:.625rem; background:#fff; padding:.5rem .75rem; font-size:.8125rem; }
        .dark .tir-step { background:#0b1220; border-color:rgba(255,255,255,.08); color:#e2e8f0; }
        .tir-step .dot { display:inline-flex; width:1.5rem; height:1.5rem; flex-shrink:0; align-items:center; justify-content:center; border-radius:9999px; background:#e2e8f0; color:#64748b; font-size:.625rem; }
        .tir-step .who { flex:1; min-width:0; font-weight:500; }
        .tir-step .st { font-size:.6875rem; font-weight:600; color:#94a3b8; }
        .tir-step.done .dot { background:#16a34a; color:#fff; } .tir-step.done .st { color:#16a34a; }
        .tir-step.rej .dot { background:#dc2626; color:#fff; } .tir-step.rej .st { color:#dc2626; }
        .tir-step.now { border-color:#f59e0b; background:#fffbeb; } .dark .tir-step.now { background:rgba(245,158,11,.08); }
        .tir-step.now .dot { background:#f59e0b; color:#fff; } .tir-step.now .st { color:#d97706; }
    </style>
    <style>
        /* ---- create / edit form (flat) ---- */
        .tir-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; overflow:hidden; }
        .dark .tir-card { background:#0f172a; border-color:rgba(255,255,255,.1); }
        .tir-card-hd { display:flex; align-items:center; gap:.625rem; padding:.75rem 1.25rem; border-bottom:1px solid #eef2f7; }
        .dark .tir-card-hd { border-color:rgba(255,255,255,.08); }
        .tir-card-hd h3 { margin:0; font-size:.8125rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#334155; }
        .dark .tir-card-hd h3 { color:#e2e8f0; }
        .tir-card-hd .ico { display:inline-flex; width:1.875rem; height:1.875rem; align-items:center; justify-content:center; border-radius:.5rem; font-size:.8125rem;
            color:var(--color-sky-700,#1d4ed8); background:color-mix(in srgb, var(--color-sky-600,#2563eb) 10%, transparent); }
        .tir-sub { margin-left:.25rem; font-size:.6875rem; font-weight:400; color:#94a3b8; }
        .tir-lbl-row { display:flex !important; align-items:center; justify-content:space-between; }
        .tir-now { font-size:.6875rem; font-weight:600; color:var(--color-sky-600,#2563eb); }
        .tir-now:hover { text-decoration:underline; }
        .tir-pl { padding-left:2.5rem !important; }
        #tirForm input:focus, #tirForm textarea:focus { outline:none; border-color:var(--color-sky-600,#2563eb); box-shadow:0 0 0 3px color-mix(in srgb, var(--color-sky-600,#2563eb) 14%, transparent); }
        .tir-grow { resize:none; overflow:hidden; min-height:3rem; }
        /* rich text (Quill) */
        .tir-rich .ql-toolbar.ql-snow { border-color:#e2e8f0; border-radius:.5rem .5rem 0 0; }
        .tir-rich .ql-container.ql-snow { border-color:#e2e8f0; border-radius:0 0 .5rem .5rem; font-size:.875rem; font-family:inherit; }
        .tir-rich .ql-editor { min-height:7rem; max-height:18rem; overflow-y:auto; }
        .dark .tir-rich .ql-toolbar.ql-snow, .dark .tir-rich .ql-container.ql-snow { background:#0b1220; border-color:rgba(255,255,255,.1); color:#f8fafc; }
        .dark .tir-rich .ql-snow .ql-stroke { stroke:#94a3b8; }
        .dark .tir-rich .ql-snow .ql-fill { fill:#94a3b8; }
        .dark .tir-rich .ql-snow .ql-picker { color:#94a3b8; }
        .dark .tir-rich .ql-editor.ql-blank::before { color:#64748b; }
        .tir-rv-dd { white-space:normal !important; }
        .tir-rv p { margin:0; } .tir-rv p, .tir-rv li { white-space:pre-wrap; }
        .tir-rv h2 { font-size:1.125rem; font-weight:600; } .tir-rv h3 { font-size:1rem; font-weight:600; }
        .tir-rv ol, .tir-rv ul { margin:0 0 .25rem; padding-left:1.5rem; list-style:decimal; }
        .tir-rv ul { list-style:disc; }
        .tir-rv li[data-list="bullet"] { list-style-type:disc; }
        .tir-rv li[data-list="ordered"] { list-style-type:decimal; }
        .tir-rv a { color:#2563eb; text-decoration:underline; }
        .tir-rv blockquote { border-left:3px solid #cbd5e1; padding-left:.75rem; color:#64748b; }
        .tir-time, .tir-date { padding-right:2.5rem !important; background-repeat:no-repeat; background-position:right .875rem center; background-size:1rem; }
        .tir-time { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M12 7v5l3 2'/%3E%3C/svg%3E"); }
        .tir-date { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M16 3v4M8 3v4M3 10h18'/%3E%3C/svg%3E"); }

        /* Korban chips */
        .tir-victim-head { display:block; cursor:pointer; }
        .tir-victim .chip { display:flex; align-items:center; gap:.5rem; height:2.75rem; padding:0 .875rem; border:1px solid #e2e8f0; border-radius:.5rem; background:#fff; font-size:.875rem; color:#475569; transition:border-color .15s, background .15s, color .15s; }
        .dark .tir-victim .chip { background:#0b1220; border-color:rgba(255,255,255,.1); color:#cbd5e1; }
        .tir-victim .chip > i:first-child { color:#94a3b8; }
        .tir-victim .chip b { flex:1; font-weight:600; }
        .tir-victim .chip .tick { color:#cbd5e1; font-size:1rem; }
        .tir-victim-head:hover .chip { border-color:#cbd5e1; }
        .tir-victim.on .chip { border-color:var(--color-sky-600,#2563eb); background:color-mix(in srgb, var(--color-sky-600,#2563eb) 8%, #fff); color:var(--color-sky-700,#1d4ed8); }
        .dark .tir-victim.on .chip { background:color-mix(in srgb, var(--color-sky-600,#2563eb) 16%, #0b1220); color:#e2e8f0; }
        .tir-victim.on .chip > i:first-child, .tir-victim.on .chip .tick { color:var(--color-sky-600,#2563eb); }
        .tir-victim #fm_vh:focus-visible + .chip, .tir-victim #fm_vo:focus-visible + .chip { box-shadow:0 0 0 3px color-mix(in srgb, var(--color-sky-600,#2563eb) 25%, transparent); }
        .tir-victim-body { display:none; margin-top:.5rem; }
        .tir-victim.on .tir-victim-body { display:block; }
    </style>
    <style>
        /* ---- detail: right column (tabs + timeline), same pattern as the ticket detail ---- */
        .tir-tabbar { padding:.75rem 1.5rem; border-bottom:1px solid #e2e8f0; background:rgba(248,250,252,.7); }
        .dark .tir-tabbar { border-color:rgba(255,255,255,.08); background:rgba(15,23,42,.6); }
        .tir-tabs { display:inline-flex; align-items:center; gap:.25rem; padding:.375rem; border:1px solid #e2e8f0; border-radius:.75rem; background:#fff; box-shadow:0 1px 2px rgba(15,23,42,.05); }
        .dark .tir-tabs { background:#1f2937; border-color:#374151; }
        .tir-tab { display:inline-flex; align-items:center; gap:.375rem; padding:.5rem .875rem; border-radius:.625rem; font-size:.875rem; font-weight:600; color:#64748b; transition:all .2s; }
        .tir-tab:hover { background:#f8fafc; color:#0f172a; }
        .dark .tir-tab { color:#94a3b8; } .dark .tir-tab:hover { background:rgba(255,255,255,.05); color:#fff; }
        .tir-tab.active { background:var(--color-sky-600,#2563eb); color:#fff; box-shadow:0 8px 24px color-mix(in srgb, var(--color-sky-600,#2563eb) 28%, transparent); }
        .tir-tab i { font-size:.75rem; }
        .tir-count { min-width:1.125rem; padding:0 .3rem; border-radius:9999px; background:rgba(100,116,139,.15); font-size:.625rem; text-align:center; line-height:1.125rem; }
        .tir-tab.active .tir-count { background:rgba(255,255,255,.25); }
        .tir-panel-title { margin:0 0 1rem; font-size:.875rem; font-weight:600; color:#1f2937; }
        .dark .tir-panel-title { color:#f3f4f6; }
        .tir-empty { border:2px dashed #d1d5db; border-radius:.75rem; padding:1.75rem 1.25rem; text-align:center; font-size:.875rem; color:#9ca3af; }
        .dark .tir-empty { border-color:#374151; }

        .tir-tl-wrap { display:block; }
        .tir-tl { position:relative; padding:0 0 .75rem 2.5rem; }
        .tir-tl:not(.last)::before { content:""; position:absolute; left:15px; top:2.25rem; bottom:0; width:1px; background:#e5e7eb; }
        .dark .tir-tl:not(.last)::before { background:rgba(255,255,255,.08); }
        .tir-tl-dot { position:absolute; left:0; top:.25rem; display:flex; width:2rem; height:2rem; align-items:center; justify-content:center; border-radius:1rem; color:#fff; font-size:.6875rem; box-shadow:0 0 0 3px var(--ring, #dbeafe); }
        .tir-tl-dot.blue { background:#3b82f6; --ring:#dbeafe; } .tir-tl-dot.sky { background:#0ea5e9; --ring:#e0f2fe; }
        .tir-tl-dot.green { background:#10b981; --ring:#d1fae5; } .tir-tl-dot.red { background:#ef4444; --ring:#fee2e2; }
        .tir-tl-dot.amber { background:#f59e0b; --ring:#fef3c7; } .tir-tl-dot.slate { background:#64748b; --ring:#e2e8f0; }
        .tir-tl-dot.gray { background:#6b7280; --ring:#e5e7eb; }
        .tir-tl-card { border:1px solid #e5e7ebcc; border-radius:.625rem; background:#fff; padding:.625rem 1rem; }
        .dark .tir-tl-card { background:#111827; border-color:rgba(255,255,255,.06); }
        .tir-tl-top { display:flex; align-items:center; justify-content:space-between; gap:.5rem; font-size:.8125rem; color:#1f2937; }
        .dark .tir-tl-top { color:#fff; }
        .tir-tl-meta { display:flex; flex-wrap:wrap; align-items:center; gap:.375rem; margin-top:.125rem; font-size:.6875rem; color:#9ca3af; }
        .tir-tl-meta .sep { opacity:.5; }
        .tir-tl-note { margin-top:.5rem; border-radius:.5rem; background:#f9fafb; padding:.375rem .625rem; font-size:.75rem; line-height:1.4; color:#4b5563; }
        .dark .tir-tl-note { background:rgba(255,255,255,.04); color:#d1d5db; }
        .tir-pill { flex-shrink:0; padding:.125rem .625rem; border-radius:.5rem; font-size:.6875rem; font-weight:600; }
        .tir-pill.ok { background:#d1fae5; color:#047857; } .tir-pill.bad { background:#fee2e2; color:#b91c1c; } .tir-pill.wait { background:#fef3c7; color:#b45309; }

        .tir-att { display:flex; align-items:center; gap:.75rem; padding:.625rem .875rem; border:1px solid #e5e7eb; border-radius:.625rem; background:#fff; transition:border-color .15s; }
        .tir-att:hover { border-color:var(--color-sky-600,#2563eb); }
        .dark .tir-att { background:#111827; border-color:rgba(255,255,255,.08); color:#e5e7eb; }
        .tir-att .thumb { display:flex; width:2.25rem; height:2.25rem; flex-shrink:0; align-items:center; justify-content:center; border-radius:.5rem; background:#f1f5f9; color:#94a3b8; }
        .tir-att .name { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.8125rem; font-weight:600; color:#1f2937; }
        .dark .tir-att .name { color:#f3f4f6; }
        .tir-att .name small { display:block; font-size:.6875rem; font-weight:400; color:#9ca3af; }
        .tir-att .go { color:#9ca3af; font-size:.75rem; }
    </style>

    <style>
        .tir-file-note { align-items:flex-start; }
        .tir-note-in { display:block; width:100%; margin-top:.375rem; height:2.25rem; padding:0 .625rem; border:1px solid #e2e8f0; border-radius:.5rem; background:#fff; font-size:.8125rem; color:#0f172a; }
        .tir-note-in:focus { outline:none; border-color:var(--color-sky-600,#2563eb); }
        .dark .tir-note-in { background:#0b1220; border-color:#374151; color:#e5e7eb; }
        .tir-gal { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
        .tir-gi { display:flex; flex-direction:column; border:1px solid #e5e7eb; border-radius:.75rem; background:#fff; overflow:hidden; transition:border-color .15s; }
        .tir-gi:hover { border-color:var(--color-sky-600,#2563eb); }
        .dark .tir-gi { background:#111827; border-color:rgba(255,255,255,.08); }
        .tir-gi .pic { display:flex; height:8rem; align-items:center; justify-content:center; background:#f1f5f9; color:#94a3b8; font-size:1.75rem; }
        .dark .tir-gi .pic { background:#0b1220; }
        .tir-gi .pic img { width:100%; height:100%; object-fit:cover; }
        .tir-gi .cap { padding:.5rem .75rem 0; font-size:.8125rem; font-weight:600; color:#1f2937; line-height:1.35; }
        .dark .tir-gi .cap { color:#f3f4f6; } .tir-gi .cap em { font-weight:400; color:#9ca3af; }
        .tir-gi .by { padding:.125rem .75rem .625rem; font-size:.6875rem; color:#9ca3af; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    </style>

    <style>
        /* detail left column: plain label / value pairs, like the ticket detail */
        .tir-sec { padding:0 0 1.25rem; margin-bottom:1.25rem; border-bottom:1px solid #e5e7eb; }
        .tir-sec:last-child { border-bottom:0; margin-bottom:0; }
        .dark .tir-sec { border-color:rgba(255,255,255,.08); }
        .tir-sec h4 { margin:0 0 .875rem; font-size:.9375rem; font-weight:600; color:#1f2937; }
        .dark .tir-sec h4 { color:#f3f4f6; }
        .tir-g3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1.125rem 1.5rem; }
        @media (max-width:767px) { .tir-g3 { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        .tir-stack { display:flex; flex-direction:column; gap:1.125rem; }
        .tir-f-l { font-size:.75rem; color:#9ca3af; }
        .tir-f-v { margin-top:.125rem; font-size:.875rem; font-weight:600; color:#1f2937; white-space:pre-wrap; overflow-wrap:anywhere; }
        .tir-f-r { margin-top:.25rem; font-size:.875rem; line-height:1.55; color:#374151; }
        .dark .tir-f-v { color:#fff; } .dark .tir-f-r { color:#e5e7eb; }
    </style>

    <style>
        .tir-panel-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; margin-bottom:1rem; }
        .tir-panel-head .tir-panel-title { margin:0; }
        .tir-add-att { display:inline-flex; align-items:center; gap:.375rem; height:2.25rem; padding:0 .875rem; border-radius:.625rem; background:var(--color-sky-600,#2563eb); color:#fff; font-size:.8125rem; font-weight:600; transition:filter .15s; }
        .tir-add-att:hover { filter:brightness(1.08); }
        .tir-add-att i { font-size:.6875rem; }
    </style>

    <style>
        /* chosen-file tiles + shared note (form and action modal) */
        .tir-pf-row { display:grid; grid-template-columns:repeat(auto-fill,minmax(5.5rem,1fr)); gap:.625rem; }
        .tir-pf-row:empty { display:none; }
        .tir-pf { position:relative; display:flex; flex-direction:column; gap:.125rem; min-width:0; }
        .tir-pf .pic { display:flex; width:100%; aspect-ratio:1; align-items:center; justify-content:center; overflow:hidden; border:1px solid #e2e8f0; border-radius:.625rem; background:#f1f5f9; color:#94a3b8; font-size:1.375rem; }
        .dark .tir-pf .pic { background:#0b1220; border-color:#374151; }
        .tir-pf .pic img { width:100%; height:100%; object-fit:cover; }
        .tir-pf .nm { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.6875rem; font-weight:600; color:#334155; }
        .dark .tir-pf .nm { color:#e5e7eb; }
        .tir-pf .sz { font-size:.625rem; color:#94a3b8; }
        .tir-pf button { position:absolute; top:.25rem; right:.25rem; display:flex; width:1.375rem; height:1.375rem; align-items:center; justify-content:center; border-radius:9999px; background:rgba(15,23,42,.72); color:#fff; font-size:.625rem; }
        .tir-pf button:hover { background:#ef4444; }
        .tir-grp { padding:.75rem; border:1px solid #e5e7eb; border-radius:.75rem; background:#f8fafc; }
        .dark .tir-grp { background:rgba(255,255,255,.03); border-color:rgba(255,255,255,.08); }
        .tir-grp .tir-note-in { margin-top:.625rem; }
        /* detail: one card per upload - photos, then the shared note */
        .tir-ag { margin-bottom:.875rem; padding:.625rem; border:1px solid #e5e7eb; border-radius:.75rem; background:#fff; }
        .dark .tir-ag { background:#111827; border-color:rgba(255,255,255,.08); }
        .tir-ag-imgs { display:grid; gap:.5rem; }
        .tir-ag-imgs.n1 { grid-template-columns:1fr; } .tir-ag-imgs.n2 { grid-template-columns:repeat(2,1fr); } .tir-ag-imgs.n3 { grid-template-columns:repeat(3,1fr); }
        .tir-ag-imgs a { display:block; overflow:hidden; border-radius:.5rem; background:#f1f5f9; }
        .tir-ag-imgs img { width:100%; height:9rem; object-fit:cover; transition:transform .2s; }
        .tir-ag-imgs.n1 img { height:14rem; }
        .tir-ag-imgs a:hover img { transform:scale(1.03); }
        .tir-ag-file { display:flex; align-items:center; gap:.625rem; margin-top:.5rem; padding:.5rem .75rem; border-radius:.5rem; background:#f1f5f9; font-size:.8125rem; font-weight:600; color:#334155; }
        .dark .tir-ag-file { background:rgba(255,255,255,.05); color:#e5e7eb; }
        .tir-ag-file i { color:#94a3b8; }
        .tir-ag-cap { margin-top:.625rem; text-align:center; font-size:.8125rem; font-weight:600; line-height:1.4; color:#1f2937; }
        .dark .tir-ag-cap { color:#f3f4f6; } .tir-ag-cap em { font-weight:400; color:#9ca3af; }
        .tir-ag-by { margin-top:.125rem; text-align:center; font-size:.6875rem; color:#9ca3af; }
    </style>

    <style>
        .tir-pick { display:inline-flex; align-items:center; gap:.5rem; height:2.5rem; padding:0 .875rem; border:1px solid #e2e8f0; border-radius:.625rem; background:#fff; font-size:.8125rem; font-weight:600; color:#64748b; transition:all .15s; }
        .tir-pick i { color:#cbd5e1; }
        .tir-pick:hover { border-color:#94a3b8; }
        .tir-pick.on { border-color:var(--color-sky-600,#2563eb); background:color-mix(in srgb, var(--color-sky-600,#2563eb) 8%, #fff); color:var(--color-sky-600,#2563eb); }
        .tir-pick.on i { color:var(--color-sky-600,#2563eb); }
        .dark .tir-pick { background:#111827; border-color:#374151; color:#94a3b8; }
    </style>

    <style>
        /* Uraian Kejadian: collapsible blocks with an icon header, readable rich text */
        .tir-urs { display:flex; flex-direction:column; gap:.75rem; }
        .tir-ur { --c:#3b82f6; --bg:#eff6ff; border:1px solid #e5e7eb; border-left:3px solid var(--c); border-radius:.75rem; background:#fff; overflow:hidden; }
        .dark .tir-ur { background:#111827; border-color:rgba(255,255,255,.08); border-left-color:var(--c); }
        .tir-ur.violet { --c:#8b5cf6; --bg:#f5f3ff; } .tir-ur.amber { --c:#f59e0b; --bg:#fffbeb; } .tir-ur.green { --c:#10b981; --bg:#ecfdf5; }
        .tir-ur.sky { --c:#0ea5e9; --bg:#f0f9ff; } .tir-ur.red { --c:#ef4444; --bg:#fef2f2; }
        .tir-ur > summary { display:flex; align-items:center; gap:.625rem; padding:.625rem .875rem; cursor:pointer; list-style:none; user-select:none; }
        .tir-ur > summary::-webkit-details-marker { display:none; }
        .tir-ur .ico { display:flex; width:1.75rem; height:1.75rem; align-items:center; justify-content:center; border-radius:.5rem; background:var(--bg); color:var(--c); font-size:.75rem; }
        .tir-ur .lb { flex:1; font-size:.875rem; font-weight:600; color:#1f2937; }
        .dark .tir-ur .lb { color:#f3f4f6; }
        .tir-ur .chev { font-size:.625rem; color:#9ca3af; transition:transform .2s; }
        .tir-ur:not([open]) .chev { transform:rotate(-90deg); }
        .tir-ur .bd { padding:0 1rem 1rem 3.0625rem; font-size:.875rem; line-height:1.65; color:#374151; overflow-wrap:anywhere; }
        .dark .tir-ur .bd { color:#e5e7eb; }
        .tir-ur .bd p { margin:0; } .tir-ur .bd p, .tir-ur .bd li { white-space:pre-wrap; }
        .tir-ur .bd ul, .tir-ur .bd ol { margin:.25rem 0 .5rem; padding-left:1.25rem; }
        .tir-ur .bd ul { list-style:disc; } .tir-ur .bd ol { list-style:decimal; }
        .tir-ur .bd li { margin:.25rem 0; padding-left:.25rem; }
        .tir-ur .bd li::marker { color:var(--c); font-weight:600; }
        .tir-ur .bd strong { color:#111827; } .dark .tir-ur .bd strong { color:#fff; }
        .tir-ur .bd h2, .tir-ur .bd h3 { margin:.75rem 0 .25rem; font-size:.9375rem; font-weight:700; color:#111827; }
        .dark .tir-ur .bd h2, .dark .tir-ur .bd h3 { color:#fff; }
        .tir-ur .bd a { color:var(--color-sky-600,#2563eb); text-decoration:underline; }
        .tir-ur .bd blockquote { margin:.5rem 0; padding:.25rem .75rem; border-left:3px solid #e5e7eb; color:#6b7280; }
        .tir-none { color:#9ca3af; font-style:italic; }
    
    /* Approval cards: the active approver's card is highlighted and carries the actions */
    .tir-tl-card.is-turn{border-color:#7dd3fc;background:#f8fcff;box-shadow:0 0 0 3px rgba(125,211,252,.18)}
    .tir-tl-card.is-later{background:#fcfcfd}
    .tir-tl-card.is-later .tir-tl-top b{color:#64748b}
    .tir-pill.turn{background:#e0f2fe;color:#0369a1}
    .tir-apr-btns{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:.5rem;margin-top:.875rem}
    .tir-apr-btn{display:inline-flex;align-items:center;justify-content:center;gap:.375rem;border:1px solid transparent;border-radius:.5rem;padding:.45rem .5rem;font-size:.75rem;font-weight:600;cursor:pointer;transition:background .15s,transform .1s}
    .tir-apr-btn:active{transform:scale(.97)}
    .tir-apr-btn.ok{background:#16a34a;color:#fff}.tir-apr-btn.ok:hover{background:#15803d}
    .tir-apr-btn.warn{background:#fff;border-color:#fcd34d;color:#b45309}.tir-apr-btn.warn:hover{background:#fffbeb}
    .tir-apr-btn.bad{background:#fff;border-color:#fca5a5;color:#b91c1c}.tir-apr-btn.bad:hover{background:#fef2f2}
    .tir-apr-foot{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-top:.75rem;padding-top:.625rem;border-top:1px solid #e2e8f0;font-size:.6875rem;color:#94a3b8}
    .tir-apr-add{display:inline-flex;align-items:center;gap:.375rem;border:0;background:transparent;padding:.125rem 0;font-size:.75rem;font-weight:600;color:#0284c7;cursor:pointer}
    .tir-apr-add:hover{color:#0369a1;text-decoration:underline}
    /* Add approver modal */
    .tir-apr-flow{display:flex;align-items:stretch;gap:.5rem;font-size:.625rem}
    .tir-apr-flow>i{align-self:center;color:#cbd5e1;font-size:.7rem}
    .tir-apr-flow .st{flex:1;min-width:0;border:1px solid #e2e8f0;border-radius:.625rem;background:#f8fafc;padding:.5rem .75rem}
    .tir-apr-flow .st span{display:block;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;font-weight:500}
    .tir-apr-flow .st b{display:block;margin-top:.125rem;font-size:.75rem;font-weight:600;color:#334155;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .tir-apr-flow .st.new{flex:0 0 auto;border-color:#7dd3fc;background:#f0f9ff}
    .tir-apr-flow .st.new b{font-size:1rem;color:#0369a1;text-align:center}
    .tir-apr-search{position:relative}
    .tir-apr-search i{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);font-size:.75rem;color:#94a3b8}
    #tirApproverModal .tir-apr-search input{width:100%;height:2.5rem;padding:0 .75rem 0 2.25rem !important;border:1px solid #e2e8f0;border-radius:.625rem;background:#fff;font-size:.8125rem;color:#0f172a}
    .tir-apr-search input:focus{outline:none;border-color:#0284c7}
    .tir-apr-list{margin-top:.625rem;max-height:16rem;overflow-y:auto;display:flex;flex-direction:column;gap:.375rem}
    .tir-apr-user{display:flex;align-items:center;gap:.75rem;width:100%;text-align:left;padding:.5rem .75rem;border:1px solid #e2e8f0;border-radius:.625rem;background:#fff;cursor:pointer;transition:border-color .15s,background .15s}
    .tir-apr-user:hover{border-color:#94a3b8}
    .tir-apr-user .av{display:inline-flex;width:2.25rem;height:2.25rem;flex-shrink:0;align-items:center;justify-content:center;border-radius:9999px;background:#e0f2fe;color:#0369a1;font-size:.75rem;font-weight:700}
    .tir-apr-user .nm{flex:1;min-width:0}
    .tir-apr-user .nm b{display:block;font-size:.8125rem;font-weight:600;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .tir-apr-user .nm small{display:block;font-size:.6875rem;color:#94a3b8}
    .tir-apr-user>i{color:#e2e8f0;font-size:1.1rem}
    .tir-apr-user.on{border-color:#0284c7;background:#f0f9ff}
    .tir-apr-user.on>i{color:#0284c7}
    .tir-apr-none{padding:1.25rem;text-align:center;font-size:.8125rem;color:#94a3b8}
    .tir-apr-go{display:inline-flex;height:2.75rem;align-items:center;justify-content:center;gap:.5rem;border:0;border-radius:.5rem;padding:0 1.25rem;background:#0284c7;font-size:.875rem;font-weight:600;color:#fff;cursor:pointer}
    .tir-apr-go:hover:not(:disabled){background:#0369a1}
    .tir-apr-go:disabled{background:#cbd5e1;cursor:not-allowed}
</style>
