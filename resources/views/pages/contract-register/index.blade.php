<x-app-layout>
    @include('pages.performance-management.partials.appraisal-styles')
    <div class="appraisal-workspace w-full max-w-none p-1 cr-page">
        <div class="cr-stats" id="cr-stats"></div>
        <div class="cr-list-card mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
        <header class="cr-header">
            <div class="cr-title"><span class="cr-title-icon" aria-hidden="true"><i class="fa-regular fa-folder-open"></i></span><div><h1>Contract Register</h1><p>Project Contractor Management System</p></div></div>
        </header>
        <section class="cr-filters">
            <div class="cr-section-title"><h2>Filter Contract</h2><button type="button" id="cr-reset">Reset Filter</button></div>
            <div class="cr-filter-grid">
                <label>Company<select id="cr-company"><option value="">All Companies</option></select></label>
                <label>Contract Status<select id="cr-status"><option value="">All</option></select></label>
                <label>Progress Status<select id="cr-progress"><option value="">All</option></select></label>
                <label>Search<input id="cr-search" type="search" placeholder="Contract, contractor, project..." aria-label="Search contracts"></label>
            </div>
        </section>
        <section class="cr-results">
            <div class="cr-section-title"><h2 id="cr-count">Contract List</h2></div>
            <p id="cr-notice" class="cr-notice" hidden></p>
            <div id="cr-list"></div>
        </section>
        </div>
    </div>
    <dialog id="cr-dialog" class="cr-dialog" aria-labelledby="cr-detail-title">
        <div class="cr-dialog-header"><div class="cr-dialog-heading"><h2 id="cr-detail-title">Contract Detail</h2><p id="cr-detail-subtitle"></p><div class="cr-detail-title-row"><span id="cr-detail-contract" class="cr-detail-contract"></span><span id="cr-detail-status"></span></div></div><button type="button" id="cr-close" aria-label="Close">&times;</button></div>
        <div class="cr-dialog-body"><p id="cr-detail-message" role="status"></p><div id="cr-detail-content" hidden><div id="cr-detail-summary" class="cr-detail-summary"></div><div class="cr-tabs" role="tablist" aria-label="Contract details"></div><div id="cr-tab-content" role="tabpanel"></div></div></div>
    </dialog>
    <style>
        .cr-page{--cr-bg:#fff;--cr-panel:#f8fafc;--cr-text:#1e293b;--cr-muted:#64748b;--cr-border:#e2e8f0;--cr-hover:#f1f5f9}
        .dark .cr-page{--cr-bg:#0f172a;--cr-panel:#17243a;--cr-text:#e2e8f0;--cr-muted:#94a3b8;--cr-border:#334155;--cr-hover:#1e293b}
        .cr-page *{box-sizing:border-box}.cr-header,.cr-section-title{display:flex;justify-content:space-between;align-items:center;gap:12px}.cr-header{border-bottom:1px solid var(--cr-border);padding:12px 20px}.cr-title{display:flex;align-items:center;gap:12px}.cr-title-icon{display:grid;place-items:center;width:40px;height:40px;flex:none;border-radius:10px;background:var(--color-sky-700);color:#fff}.cr-page h1{font-size:14px;font-weight:700;margin:0}.cr-page h2{font-size:14px;font-weight:700;margin:0}.cr-page p{margin:4px 0 0;color:var(--cr-muted);font-size:12px}
        .cr-page button{border:1px solid var(--cr-border);border-radius:8px;padding:7px 12px;background:var(--cr-bg);color:var(--cr-text);font-size:12px;font-weight:600;cursor:pointer}.cr-page button:hover,.cr-page button[aria-pressed=true]{background:var(--cr-hover)}
        .cr-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.cr-stat{min-width:0;padding:15px;border:1px solid var(--app-line);border-radius:9px;background:var(--cr-bg)}.cr-stat span{display:block;font-size:12px;color:var(--cr-muted)}.cr-stat strong{display:block;font-size:20px;font-weight:700;margin-top:6px;color:var(--cr-text)}.dark .cr-stat{background:#1f2937}
        .cr-filters{border-bottom:1px solid var(--cr-border);padding:16px 20px;background:var(--cr-panel)}.cr-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:12px 0 0}.cr-page label{display:block;color:var(--cr-muted);font-size:12px;font-weight:600}.cr-page select,.cr-page input{display:block;width:100%;height:40px;border:1px solid var(--cr-border);border-radius:8px;background-color:var(--cr-bg);color:var(--cr-text);padding:8px 12px;margin-top:5px;font-size:13px}.cr-page select{padding-right:36px}.cr-page input::placeholder{color:var(--cr-muted)}.cr-results>.cr-section-title,.cr-results>.cr-notice{margin:16px 20px 0}
        .cr-table-wrap{margin-top:12px;overflow-x:auto}.cr-page table{width:100%;border-collapse:collapse}.cr-page th,.cr-page td{text-align:left;padding:12px;border-bottom:1px solid var(--cr-border);vertical-align:top}.cr-page th{background:var(--cr-panel);font-size:12px;font-weight:600;text-transform:uppercase;color:var(--cr-muted);white-space:nowrap}.cr-page td{font-size:13px;color:var(--cr-text)}.cr-page tbody tr:hover{background:var(--cr-hover)}.cr-page td small{display:block;color:var(--cr-muted);margin-top:4px}.cr-page td strong{color:var(--cr-text)}.cr-badge{color:#059669!important}.cr-bar{height:5px;background:var(--cr-border);border-radius:5px;margin-top:6px;min-width:65px}.cr-bar i{display:block;height:100%;background:#10b981;border-radius:5px}
        .cr-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:12px;padding:16px 20px}.cr-card{background:var(--cr-bg);border:1px solid var(--app-line);border-radius:12px;padding:15px}.cr-card p{margin:8px 0}.cr-notice{padding:10px;background:#fef3c7;border-radius:8px;color:#92400e!important}.dark .cr-notice{background:#422006;color:#fcd34d!important}.cr-empty{padding:24px;text-align:center;color:var(--cr-muted)}
        .cr-page .dataTables_wrapper .dataTables_length,.cr-page .dataTables_wrapper .dataTables_info,.cr-page .dataTables_wrapper .dataTables_paginate{color:var(--cr-muted)}.cr-page .dataTables_wrapper .dataTables_length{padding:5px 20px}.cr-page .dataTables_wrapper .dataTables_length label{display:flex;align-items:center;gap:5px}.cr-page .dataTables_wrapper .dataTables_length select{display:inline-block;width:70px!important;height:32px!important;min-height:32px;margin:0;padding:3px 26px 3px 8px;color:var(--cr-text);background-color:var(--cr-bg)}.cr-page .dataTables_wrapper .dataTables_paginate .paginate_button{color:var(--cr-text)!important}
        .cr-page select:not([multiple]){-webkit-appearance:none;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2364748b' stroke-width='1.8'%3E%3Cpath d='m5 7.5 5 5 5-5'/%3E%3C/svg%3E")!important;background-repeat:no-repeat!important;background-position:right 10px center!important;background-size:16px!important}.cr-page select::picker-icon{display:none}
        .cr-detail-title-row{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
        .cr-overview{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.cr-overview-card{min-width:0;border:1px solid #dbe4ee;border-radius:9px;overflow:hidden;background:#fff}.dark .cr-overview-card{border-color:#374151;background:#1f2937}.cr-overview-card h3{margin:0;padding:13px 14px;border-bottom:1px solid #dbe4ee;font-size:14px;font-weight:700}.dark .cr-overview-card h3{border-color:#374151}.cr-overview-card .cr-detail-rows{width:calc(100% - 28px);margin:0 14px 10px}.cr-overview-card .cr-detail-rows th,.cr-overview-card .cr-detail-rows td{padding:9px 0;line-height:1.4}.cr-overview-card .cr-detail-rows th{width:43%;padding-right:10px}.cr-overview-card .cr-detail-rows td{font-weight:600;overflow-wrap:anywhere}.cr-overview-card .cr-detail-rows tr:last-child th,.cr-overview-card .cr-detail-rows tr:last-child td{border-bottom:0}.cr-overview-financial{grid-column:1/-1}@media(max-width:650px){.cr-overview{grid-template-columns:1fr}.cr-overview-financial{grid-column:auto}}
        .cr-data-card{margin-top:14px;border:1px solid #dbe4ee;border-radius:9px;overflow:hidden}.dark .cr-data-card{border-color:#374151}.cr-data-card h3{padding:13px 14px;font-size:14px;font-weight:700;border-bottom:1px solid #dbe4ee}.dark .cr-data-card h3{border-color:#374151}.cr-data-card .cr-detail-rows{min-width:600px;border-collapse:collapse}.cr-data-card .cr-detail-rows th{width:auto;background:#f8fafc;font-size:11px;font-weight:600;white-space:nowrap}.dark .cr-data-card .cr-detail-rows th{background:#1f2937}.cr-data-card .cr-detail-rows td,.cr-data-card .cr-detail-rows th{padding:10px 12px}.cr-data-card .cr-detail-rows .cr-number{text-align:right;white-space:nowrap}.cr-data-card tfoot td{font-weight:700}.cr-data-card .cr-detail-empty{padding:14px}
        .cr-payment-group{border-bottom:1px solid #e2e8f0}.cr-payment-group:last-child{border-bottom:0}.dark .cr-payment-group{border-color:#374151}.cr-payment-group summary{display:flex;align-items:center;gap:12px;padding:14px;list-style:none;cursor:pointer}.cr-payment-group summary::-webkit-details-marker{display:none}.cr-payment-group summary:hover{background:#f8fafc}.dark .cr-payment-group summary:hover,.dark .cr-payment-group[open] summary{background:#273449}.cr-payment-arrow{display:grid;place-items:center;width:28px;height:28px;flex:none;border:1px solid #dbe4ee;border-radius:7px;color:var(--color-sky-700);transition:transform .15s}.cr-payment-group[open] .cr-payment-arrow{transform:rotate(90deg)}.dark .cr-payment-arrow{border-color:#475569;color:var(--color-sky-200)}.cr-payment-title{flex:1;min-width:0}.cr-payment-title strong,.cr-payment-title small{display:block}.cr-payment-title strong{font-size:13px;overflow-wrap:anywhere}.cr-payment-title small{margin-top:3px;color:#64748b;font-size:11px}.dark .cr-payment-title small{color:#94a3b8}.cr-payment-count{flex:none;padding:4px 9px;border-radius:999px;background:#e2e8f0;color:#475569;font-size:11px;font-weight:600}.dark .cr-payment-count{background:#334155;color:#cbd5e1}.cr-payment-child{padding:0 14px 14px 54px}.cr-payment-child .cr-data-card{margin-top:0}.cr-payment-child .cr-data-card h3{display:none}@media(max-width:600px){.cr-payment-child{padding:0 8px 10px}}
        .cr-payment-static-header{display:flex;align-items:center;gap:12px;padding:14px}.cr-payment-static .cr-payment-child{padding-left:14px}
        .cr-claim-toggle{border:1px solid #cbd5e1;border-radius:7px;padding:6px 10px;background:transparent;color:var(--color-sky-700);font-size:12px;font-weight:600;cursor:pointer}.dark .cr-claim-toggle{border-color:#475569;color:var(--color-sky-200)}.cr-claim-detail>td{padding:14px!important;background:#f8fafc}.dark .cr-claim-detail>td{background:#172033}.cr-claim-detail[hidden]{display:none}.cr-claim-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.cr-claim-sections .cr-data-card{margin:0;background:#fff}.dark .cr-claim-sections .cr-data-card{background:#1f2937}.cr-claim-sections .cr-data-card .cr-detail-rows{min-width:0}.cr-claim-sections .cr-claim-ap{grid-column:1/-1}.cr-claim-sections .cr-claim-ap .cr-detail-rows{min-width:850px}.cr-claim-note{padding:10px 12px;font-size:12px;color:#64748b}@media(max-width:700px){.cr-claim-sections{grid-template-columns:1fr}.cr-claim-sections .cr-claim-ap{grid-column:auto}}
        .cr-approval{display:inline-block;padding:3px 8px;border-radius:6px;background:#dcfce7;color:#15803d}.dark .cr-approval{background:#064e3b;color:#6ee7b7}
        .cr-cost-table{min-width:720px;table-layout:auto;border-collapse:collapse}.cr-cost-table th,.cr-cost-table td{width:auto;vertical-align:top;padding:10px 12px}.cr-cost-table th{background:#f8fafc;font-size:11px;font-weight:600;white-space:nowrap}.dark .cr-cost-table th{background:#1f2937;color:#94a3b8}.cr-cost-table th:nth-child(1),.cr-cost-table td:nth-child(1),.cr-cost-table th:nth-child(2),.cr-cost-table td:nth-child(2){min-width:150px}.cr-cost-table th:nth-child(n+3),.cr-cost-table td:nth-child(n+3){text-align:right;white-space:nowrap}.cr-cost-table td{overflow-wrap:normal;word-break:normal}.cr-cost-table tbody tr:hover{background:#f8fafc}.dark .cr-cost-table tbody tr:hover{background:#1f2937}
        .cr-page #cr-table td{vertical-align:middle}.cr-page #cr-table td small{text-align:left!important;line-height:1.4;margin-top:5px}.cr-page #cr-table tbody tr:nth-child(even){background:color-mix(in srgb,var(--cr-panel) 55%,var(--cr-bg))}.cr-page #cr-table tbody tr:hover{background:var(--cr-hover)}.cr-page #cr-table .cr-bar{max-width:110px;margin:6px 0 0}.cr-status{display:inline-flex;align-items:center;gap:5px;border-radius:999px;padding:4px 10px;font-size:11px;font-weight:700;white-space:nowrap;background:#e2e8f0;color:#475569}.cr-status::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}.cr-status--active{background:#dcfce7;color:#15803d}.cr-status--closed{background:#e2e8f0;color:#475569}.cr-status--terminated{background:#fee2e2;color:#b91c1c}.cr-status--pending{background:#fef3c7;color:#a16207}.dark .cr-status{background:#334155;color:#cbd5e1}.dark .cr-status--active{background:#064e3b;color:#6ee7b7}.dark .cr-status--terminated{background:#7f1d1d;color:#fecaca}.dark .cr-status--pending{background:#713f12;color:#fde68a}
        .cr-page #cr-table tbody td:nth-child(-n+2),.cr-page #cr-table tbody td:nth-child(-n+2) *{text-align:left!important}.cr-page #cr-table .cr-cell-content{display:flex;flex-direction:column;align-items:flex-start!important;justify-content:flex-start!important;width:100%;margin:0!important;text-align:left!important;gap:4px}.cr-page #cr-table .cr-cell-content small{display:block;width:auto;margin:0!important;padding:0!important;text-align:left!important}.cr-page #cr-table .cr-cell-content button,.cr-page #cr-table .cr-cell-content span{margin-left:0!important;margin-right:0!important}.cr-page #cr-table .cr-progress{display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;gap:5px;white-space:nowrap}.cr-page #cr-table .cr-progress .cr-bar{flex:none;width:80px;min-width:0;margin:0}
        .cr-page .cr-contract-button{color:var(--color-sky-800);background:var(--color-sky-50);border-color:var(--color-sky-200);white-space:nowrap}.dark .cr-page .cr-contract-button{background:var(--color-sky-950);color:var(--color-sky-200);border-color:var(--color-sky-800)}
        .cr-dialog{position:fixed;inset:0;margin:auto;width:min(850px,calc(100% - 32px));max-height:90vh;padding:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;color:#1e293b;box-shadow:0 25px 70px #0005}.cr-dialog::backdrop{background:#02061799}.dark .cr-dialog{background:#111827;color:#e2e8f0;border-color:#334155}.cr-dialog-header{display:flex;justify-content:space-between;align-items:start;padding:20px;border-bottom:1px solid #e2e8f0}.dark .cr-dialog-header{border-color:#334155}.cr-dialog-header h2{font-size:18px;font-weight:700}.cr-dialog-header p{margin-top:4px;color:#64748b;font-size:12px}.cr-dialog-header button{border:0;background:transparent;color:inherit;font-size:26px;line-height:1}.cr-dialog-body{padding:20px;overflow:auto}.cr-detail-summary{display:grid;grid-template-columns:1fr 1fr;gap:14px;padding:16px;border-radius:10px;background:#f1f5f9}.dark .cr-detail-summary{background:#1f2937}.cr-detail-summary small,.cr-detail-summary strong{display:block}.cr-detail-summary small{color:#64748b;font-size:11px}.dark .cr-detail-summary small{color:#94a3b8}.cr-detail-summary strong{margin-top:3px;font-size:13px}.cr-tabs{display:flex;gap:4px;overflow-x:auto;padding:16px 0;border-bottom:1px solid #e2e8f0}.dark .cr-tabs{border-color:#334155}.cr-tabs button{flex:none;border:0;border-radius:8px;padding:8px 10px;background:transparent;color:inherit;font-size:12px}.cr-tabs button[aria-selected=true]{background:var(--color-sky-700);color:#fff}.cr-detail-heading{font-size:14px;font-weight:700;margin:18px 0 10px}.cr-detail-rows{width:100%;font-size:13px}.cr-detail-rows th,.cr-detail-rows td{text-align:left;padding:9px;border-bottom:1px solid #e2e8f0;vertical-align:top}.dark .cr-detail-rows th,.dark .cr-detail-rows td{border-color:#334155}.cr-detail-rows th{width:42%;color:#64748b;font-weight:500}.cr-detail-scroll{overflow-x:auto}.cr-detail-empty{padding:20px 0;color:#64748b;font-size:13px}
        .cr-dialog-heading{min-width:0}.cr-dialog-header .cr-dialog-heading h2{font-size:19px;line-height:1.35;font-weight:700;overflow-wrap:anywhere}.cr-dialog-header .cr-dialog-heading p{margin:5px 0 8px;color:#475569;font-size:14px;line-height:1.45}.dark .cr-dialog-header .cr-dialog-heading p{color:#cbd5e1}.cr-detail-contract{font-size:12px;font-weight:600;color:#64748b}.dark .cr-detail-contract{color:#94a3b8}
        .cr-dialog{width:min(1400px,calc(100% - 32px))}.cr-detail-summary,.dark .cr-detail-summary{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;padding:0;background:transparent}.cr-summary-card{min-width:0;padding:14px;border:1px solid #dbe4ee;border-radius:9px;background:#f8fafc}.dark .cr-summary-card{background:#1f2937;border-color:#374151}.cr-summary-card strong{font-size:15px;overflow-wrap:anywhere}.cr-summary-card .cr-summary-note{display:block;margin-top:7px;color:#64748b;font-size:11px}.dark .cr-summary-card .cr-summary-note{color:#94a3b8}.cr-tabs{margin-top:14px;padding:0 10px;border:0;border-radius:9px 9px 0 0;background:#f1f5f9}.dark .cr-tabs{background:#1f2937}.cr-tabs button{flex:none;border-radius:0;padding:12px 10px;border-bottom:2px solid transparent}.cr-tabs button[aria-selected=true]{background:transparent;color:var(--color-sky-700);border-bottom-color:var(--color-sky-600);font-weight:700}.dark .cr-tabs button[aria-selected=true]{color:var(--color-sky-200);border-bottom-color:var(--color-sky-400)}@media(max-width:700px){.cr-detail-summary,.dark .cr-detail-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:767px){.cr-stats{gap:7px}.cr-stat{padding:10px}.cr-stat strong{font-size:16px}.cr-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cr-filter-grid label:last-child{grid-column:1/-1}.cr-page table{min-width:800px}}
    </style>
    <script>
    (() => {
        const rows = @json($contracts);
        const aliases = {number:['contract_no'], project:['project_name'], company:['entity_cd'], contractor:['name'], work:['remarks','contract_descs'], original:['contract_amt'], vo:['auth_vo'], revised:['pkw_revised_contract_amt'], progress:['percen_progress'], status:['pkw_contract_status_name'], progressStatus:['pkw_progress_status_name']};
        const keys = rows.length ? Object.keys(rows[0]) : [];
        const fields = Object.fromEntries(Object.entries(aliases).map(([name, names]) => [name, names.map(alias => keys.find(k => k.toLowerCase() === alias)).find(Boolean)]));
        const value = (row, field) => fields[field] ? row[fields[field]] : null;
        const esc = v => String(v ?? '—').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const num = v => v === null || v === '' || !Number.isFinite(Number(v)) ? null : Number(v);
        const money = v => num(v) === null ? '—' : 'Rp' + new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(num(v));
        const $ = id => document.getElementById(id);
        const company = $('cr-company'), status = $('cr-status'), progress = $('cr-progress'), search = $('cr-search');
        let filtered = [], detail = null;
        function options(element, field) { [...new Set(rows.map(r => value(r, field)).filter(v => v !== null && v !== ''))].sort().forEach(v => element.add(new Option(v, v))); }
        options(company, 'company'); options(status, 'status'); options(progress, 'progressStatus');
        const missing = Object.keys(fields).filter(k => !fields[k]);
        if (rows.length && missing.length) { $('cr-notice').hidden = false; $('cr-notice').textContent = 'Some fields could not be matched to the source view: ' + missing.join(', ') + '.'; }
        function render() {
            if (window.jQuery && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('#cr-table')) {
                jQuery('#cr-table').DataTable().destroy();
            }
            const term = search.value.toLowerCase();
            filtered = rows.filter(r => (!company.value || String(value(r,'company')) === company.value) && (!status.value || String(value(r,'status')) === status.value) && (!progress.value || String(value(r,'progressStatus')) === progress.value) && (!term || Object.values(r).some(v => String(v ?? '').toLowerCase().includes(term))));
            const active = fields.status ? filtered.filter(r => /^(active|aktif)$/i.test(String(value(r,'status') ?? ''))).length : '—';
            const closed = fields.status ? filtered.filter(r => /^closed$/i.test(String(value(r,'status') ?? '').trim())).length : '—';
            const stats = [['Total Contract',filtered.length],['Active',active],['Closed',closed]];
            $('cr-stats').innerHTML = stats.map(s => `<div class="cr-stat"><span>${s[0]}</span><strong>${s[1]}</strong></div>`).join('');
            $('cr-count').textContent = `Contract List (${filtered.length})`;
            const pct = r => { const n = num(value(r,'progress')); return n === null ? '—' : `<div class="cr-progress"><span>${esc(n)}%</span><div class="cr-bar"><i style="width:${Math.max(0,Math.min(100,n))}%"></i></div></div>`; };
            if (!filtered.length) { $('cr-list').innerHTML = '<div class="cr-empty">No contracts found.</div>'; return; }
            $('cr-list').innerHTML = '<div class="cr-table-wrap dt-pretty"><table id="cr-table" class="w-full min-w-full text-sm"><thead><tr><th>Contract / Project</th><th>Contractor &amp; Work</th><th>Original Value</th><th>Revised Value</th><th>Progress</th><th>Status</th></tr></thead><tbody>' + filtered.map(r => `<tr><td><div class="cr-cell-content"><button type="button" class="cr-contract-button" data-contract-index="${rows.indexOf(r)}">${esc(value(r,'number'))}</button><small>${esc(value(r,'project'))} · ${esc(value(r,'company'))}</small></div></td><td><div class="cr-cell-content"><span>${esc(value(r,'contractor'))}</span><small>${esc(value(r,'work'))}</small></div></td><td>${money(value(r,'original'))}</td><td>${money(value(r,'revised'))}</td><td>${pct(r)}</td><td>${statusBadge(value(r,'status'))}</td></tr>`).join('') + '</tbody></table></div>';
            if (window.jQuery && jQuery.fn.DataTable) { jQuery('#cr-table').DataTable({ searching: false, pageLength: 10, order: [], autoWidth: false }); }
        }
        [company,status,progress,search].forEach(el => el.addEventListener('input',render));
        $('cr-reset').addEventListener('click',() => { company.value = status.value = progress.value = search.value = ''; render(); });
        const dialog = $('cr-dialog');
        const statusBadge = v => { const name = String(v ?? '').trim().toLowerCase(); const type = /^(active|aktif)$/.test(name) ? 'active' : /closed|complete|selesai/.test(name) ? 'closed' : /terminat|cancel|batal/.test(name) ? 'terminated' : /pending|draft|progress/.test(name) ? 'pending' : ''; return `<span class="cr-status${type ? ' cr-status--' + type : ''}">${esc(v)}</span>`; };
        const tabs = ['Overview', 'Cost & Budget', 'Advance Payment', 'Progress Claim', 'Variation Order', 'Retention', 'AP & Payment'];
        const date = v => v ? String(v).slice(0, 10) : null;
        const pairs = list => '<table class="cr-detail-rows"><tbody>' + list.map(([label, v]) => `<tr><th>${esc(label)}</th><td>${label === 'Approval' && /^approved$/i.test(String(v ?? '').trim()) ? `<span class="cr-approval">${esc(v)}</span>` : esc(v)}</td></tr>`).join('') + '</tbody></table>';
        const tabKeys = {'Advance Payment':'advance','Progress Claim':'claims','Retention':'retention','AP & Payment':'payments'};
        let tabCache = {}, activeTab = 'Overview', detailVersion = 0;
        const amount = (v, currency) => num(v) === null ? '—' : (currency && currency !== 'IDR' ? esc(currency) + ' ' : 'Rp ') + new Intl.NumberFormat('id-ID', {maximumFractionDigits:2}).format(num(v));
        const dataCard = (title, rows, columns, footer = '') => `<section class="cr-data-card"><h3>${esc(title)}</h3>${rows.length ? '<div class="cr-detail-scroll"><table class="cr-detail-rows"><thead><tr>' + columns.map(col => `<th class="${col.numeric ? 'cr-number' : ''}">${esc(col.label)}</th>`).join('') + '</tr></thead><tbody>' + rows.map(row => '<tr>' + columns.map(col => `<td class="${col.numeric ? 'cr-number' : ''}">${col.render ? col.render(row) : esc(row[col.key])}</td>`).join('') + '</tr>').join('') + '</tbody>' + footer + '</table></div>' : '<p class="cr-detail-empty">No data available.</p>'}</section>`;
        const dateCol = (label, key) => ({label, render: r => esc(date(r[key]))});
        const moneyCol = (label, key, currency = 'currency_cd') => ({label, numeric:true, render:r => amount(r[key], r[currency])});
        const percentCol = (label, key) => ({label, numeric:true, render:r => num(r[key]) === null ? '—' : esc(r[key]) + '%'});
        const claimTable = result => {
            const [claims, nets, approvals, transactions] = result.data;
            const failed = result.errors || [];
            const errorNames = {claims:'Progress Claim', net:'Claim Net', approval:'Approval', ap_tracking:'AP Tracking'};
            const warning = failed.length ? `<p class="cr-notice" role="alert">Data berikut gagal dimuat: ${failed.map(name => esc(errorNames[name] || name)).join(', ')}. Periksa log server untuk penyebabnya.</p>` : '';
            const sameDoc = (r, doc) => doc != null && String(doc).trim() !== '' && String(r.doc_no ?? '').trim() === String(doc).trim();
            const datetime = v => v ? String(v).replace('T',' ').slice(0,19) : null;
            const netColumns = [{label:'Claim',render:r => amount(r.pkw_current_claim_amt,r.currency_cd)},{label:'PPN',render:r => amount(r.pkw_vat_amt,r.currency_cd)},{label:'Withholding',render:r => amount(r.pkw_withholding_amt,r.currency_cd)},{label:'Gross',render:r => amount(r.pkw_calculated_gross_amt,r.currency_cd)},{label:'Net',render:r => amount(r.pkw_calculated_net_amt,r.currency_cd)},{label:'Reconciliation',key:'pkw_net_reconciliation_status'}];
            const approvalColumns = [{label:'Level',key:'pkw_approval_level'},{label:'Approver',render:r => esc(r.pkw_approver_name || r.pkw_approver_id)},{label:'Status (code)',key:'pkw_approval_status'},{label:'Date',render:r => esc(datetime(r.pkw_approval_date))},{label:'Record type',key:'pkw_approval_record_type'},{label:'Cancel (code)',key:'pkw_his_cancel'}];
            const apColumns = [{label:'Category',key:'pkw_ap_transaction_category'},{label:'AP document',key:'pkw_ap_doc_no'},dateCol('AP date','pkw_ap_doc_date'),{label:'Type',key:'pkw_ap_trx_type'},moneyCol('AP amount','pkw_ap_doc_amt','pkw_ap_currency_cd'),moneyCol('Allocated','pkw_ap_allocated_amt','pkw_ap_currency_cd'),moneyCol('Balance','pkw_ap_balance_amt','pkw_ap_currency_cd'),{label:'Allocation',key:'pkw_ap_allocation_status'},{label:'Active',key:'pkw_ap_is_active'},{label:'Void flag',key:'pkw_ap_void_flag'}];
            if (!claims.length) return warning + (failed.includes('claims') ? '' : '<section class="cr-data-card"><h3>Progress Claim · 0 records</h3><p class="cr-detail-empty">No data available.</p></section>');
            const head = '<section class="cr-data-card"><h3>Progress Claim · ' + claims.length + ' records</h3><div class="cr-detail-scroll"><table class="cr-detail-rows"><thead><tr><th>Claim</th><th>Date</th><th>Progress</th><th class="cr-number">Claim amount</th><th class="cr-number">Calculated net</th><th>Reconciliation</th><th>Details</th></tr></thead><tbody>';
            const body = claims.map((claim, i) => {
                const matches = nets.filter(r => sameDoc(r,claim.doc_no));
                const net = matches.length === 1 ? matches[0] : null;
                const history = approvals.filter(r => sameDoc(r,claim.doc_no)).sort((a,b) => (num(a.pkw_approval_level) ?? 0) - (num(b.pkw_approval_level) ?? 0));
                const ap = transactions.filter(r => sameDoc(r,claim.doc_no));
                const progress = num(claim.claim_percen_progress) === null ? '—' : esc(claim.claim_percen_progress) + '%';
                const calculated = net ? amount(net.pkw_calculated_net_amt,net.currency_cd) : '—';
                const reconciliation = net ? esc(net.pkw_net_reconciliation_status) : matches.length > 1 ? 'Multiple records' : '—';
                const unavailable = title => `<section class="cr-data-card"><h3>${esc(title)}</h3><p class="cr-detail-empty">Data gagal dimuat.</p></section>`;
                const detailRows = (failed.includes('net') ? unavailable('Claim calculation') : dataCard('Claim calculation', matches, netColumns)) + (failed.includes('approval') ? unavailable('Approval') : dataCard(`Approval · ${history.length} records`, history, approvalColumns)) + '<div class="cr-claim-ap">' + (failed.includes('ap_tracking') ? unavailable('AP transactions') : dataCard(`AP transactions · ${ap.length} records`, ap, apColumns)) + '<p class="cr-claim-note">AP categories are shown separately; withholding is a deduction, not an additional payment.</p></div>';
                return `<tr><td><strong>${esc(claim.doc_no)}</strong><small>Claim ${esc(claim.claim_seq)}</small></td><td>${esc(date(claim.doc_date))}</td><td>${progress}</td><td class="cr-number">${amount(claim.pkw_current_claim_amt,claim.currency_cd)}</td><td class="cr-number">${calculated}</td><td>${reconciliation}</td><td><button type="button" class="cr-claim-toggle" data-claim-toggle="${i}" aria-expanded="false" aria-controls="cr-claim-detail-${i}">Lihat</button></td></tr><tr id="cr-claim-detail-${i}" class="cr-claim-detail" hidden><td colspan="7"><div class="cr-claim-sections">${detailRows}</div></td></tr>`;
            }).join('');
            return warning + head + body + '</tbody></table></div></section>';
        };
        const paymentGroups = (title, rows, currency) => {
            const grouped = new Map();
            rows.forEach(row => { const key = String(row.doc_no ?? '').trim(); if (!grouped.has(key)) grouped.set(key, []); grouped.get(key).push(row); });
            const columns = [{label:'AP document',key:'pkw_ap_doc_no'},dateCol('AP date','pkw_ap_doc_date'),dateCol('Due date','pkw_ap_due_date'),{label:'Type',key:'pkw_ap_trx_type'},moneyCol('AP amount','pkw_ap_doc_amt',currency),moneyCol('Allocated','pkw_ap_allocated_amt',currency),moneyCol('Balance','pkw_ap_balance_amt',currency),{label:'Allocation status',key:'pkw_ap_allocation_status'}];
            return `<section class="cr-data-card"><h3>${esc(title)} · ${grouped.size} documents</h3>` + (rows.length ? [...grouped].map(([doc, items]) => {
                const entries = items.filter(r => ['pkw_ap_doc_no','pkw_ap_doc_date','pkw_ap_trx_type','pkw_ap_doc_amt'].some(k => r[k] !== null && r[k] !== undefined && r[k] !== ''));
                const count = entries.length;
                const heading = `<span class="cr-payment-title"><strong>${esc(doc || 'Source document unavailable')}</strong><small>Source document</small></span><span class="cr-payment-count">${count} AP ${count === 1 ? 'record' : 'records'}</span>`;
                const child = `<div class="cr-payment-child">${dataCard('AP details', entries, columns)}</div>`;
                return count > 1 ? `<details class="cr-payment-group"><summary><span class="cr-payment-arrow" aria-hidden="true">›</span>${heading}</summary>${child}</details>` : `<div class="cr-payment-group cr-payment-static"><div class="cr-payment-static-header">${heading}</div>${child}</div>`;
            }).join('') : '<p class="cr-detail-empty">No data available.</p>') + '</section>';
        };
        function showTab(tab) {
            activeTab = tab;
            const c = detail.contract;
            dialog.querySelector('.cr-tabs').innerHTML = tabs.map(t => `<button type="button" role="tab" aria-selected="${t === tab}" data-tab="${esc(t)}">${esc(t)}</button>`).join('');
            const tabKey = tabKeys[tab];
            if (tabKey && !Object.prototype.hasOwnProperty.call(tabCache, tabKey)) {
                $('cr-tab-content').innerHTML = '<p class="cr-detail-empty">Loading data...</p>';
                const version = detailVersion;
                const params = new URLSearchParams({entity_cd:c.entity_cd, project_no:c.project_no, contract_no:c.contract_no});
                const url = @json(route('contract-register.tab-data', ['tab' => '__tab__'])).replace('__tab__', tabKey);
                fetch(url + '?' + params, {headers:{Accept:'application/json'}}).then(response => { if (!response.ok) throw new Error('Data gagal dimuat (HTTP ' + response.status + '). Periksa log server.'); return response.json(); }).then(data => { if (version !== detailVersion) return; tabCache[tabKey] = data; if (activeTab === tab) showTab(tab); }).catch(error => { if (version === detailVersion && activeTab === tab) $('cr-tab-content').innerHTML = `<p class="cr-detail-empty" role="alert">${esc(error.message)}</p>`; });
                return;
            }
            let content = '';
            if (tab === 'Overview') {
                const nominate = c.nominate == null || String(c.nominate).trim() === '' ? null : ({Y:'Yes', N:'No'}[String(c.nominate).trim().toUpperCase()] ?? c.nominate);
                const duration = num(c.pkw_contract_duration_days);
                const retentionRate = num(c.max_ret_percent);
                const period = num(c.retention_period);
                const card = (title, rows, extra = '') => `<section class="cr-overview-card ${extra}"><h3>${esc(title)}</h3>${pairs(rows)}</section>`;
                content = '<div class="cr-overview">' +
                    card('Contract information', [['Entity',c.entity_cd],['Project', [c.project_no,c.project_name].filter(Boolean).join(' — ')],['Contract reference',c.contract_descs],['Contract type',c.contractor_type_descs],['Contractor',c.name],['Creditor account',c.pkw_creditor_acct],['Nominate',nominate],['Approval',c.pkw_approval_status_name],['Currency',c.currency_cd]]) +
                    card('Schedule & retention', [['Award date',date(c.award_dt)],['Start date',date(c.start_dt)],['End date',date(c.end_dt)],['Contract duration',duration === null ? null : duration + ' days'],['Closing date',date(c.closing_date)],['Retention rate',retentionRate === null ? null : retentionRate + '%'],['Retention limit',money(c.ret_limit)],['Retention period',period === null ? null : period + ' days'],['Release date (master)',date(c.ret_releasedate)]]) +
                    card('Contract financial summary', [['Original contract',money(c.contract_amt)],['Authorized VO',money(c.auth_vo)],['Revised contract',money(c.pkw_revised_contract_amt)],['Progress amount',money(c.progress_amt)],['Remaining progress',money(c.pkw_remaining_progress_amt)]], 'cr-overview-financial') + '</div>';
            }
            else if (tab === 'Cost & Budget') {
                const costs = [...new Map(detail.costs.filter(r => r.cost_cd).map(r => [JSON.stringify([r.cost_cd,r.cost_code_name,r.base_budget]),r])).values()];
                const codes = new Set(costs.map(r => String(r.cost_cd)));
                const total = costs.length && codes.size === costs.length && costs.every(r => num(r.base_budget) !== null) ? costs.reduce((sum,r) => sum + num(r.base_budget),0) : null;
                content = dataCard(`Cost & Budget · ${codes.size} cost codes`, costs, [{label:'Cost code',key:'cost_cd'},{label:'Work description',key:'cost_code_name'},{label:'Base budget',numeric:true,render:r => amount(r.base_budget,c.currency_cd)}], `<tfoot><tr><td colspan="2">Total base budget</td><td class="cr-number">${amount(total,c.currency_cd)}</td></tr></tfoot>`);
            } else if (tab === 'Advance Payment') content = dataCard(`Advance Payment · ${tabCache.advance[0].length} records`, tabCache.advance[0], [{label:'Document',key:'doc_no'},dateCol('Date','doc_date'),{label:'Type',key:'pkw_advance_type_name'},percentCol('Advance','pkw_advance_percent'),moneyCol('Gross amount','pkw_advance_gross_amt'),moneyCol('Net amount','pkw_advance_net_amt'),{label:'Status',key:'pkw_advance_req_status'}]);
            else if (tab === 'Progress Claim') content = claimTable(tabCache.claims);
            else if (tab === 'Retention') content = dataCard(`Retention · ${tabCache.retention[0].length} records`, tabCache.retention[0], [{label:'Document',key:'doc_no'},dateCol('Date','doc_date'),{label:'Claim',key:'claim_doc_no'},moneyCol('Deducted','pkw_retention_deducted_amt'),moneyCol('Previous release','pkw_previous_retention_release_amt'),moneyCol('Current release','pkw_current_retention_release_amt'),moneyCol('Balance','pkw_retention_balance_amt'),{label:'Status',key:'pkw_retention_status_name'}]);
            else if (tab === 'AP & Payment') content = paymentGroups('Claim AP & Payment', tabCache.payments[0], 'currency_cd') + paymentGroups('Retention AP & Payment', tabCache.payments[1], 'pkw_ap_currency_cd');
            else if (tab === 'Variation Order') content = pairs([['Authorized VO', money(c.auth_vo)], ['Original Contract', money(c.contract_amt)], ['Revised Contract', money(c.pkw_revised_contract_amt)]]);
            else content = '<p class="cr-detail-empty">Data for this tab is not available in the contract view.</p>';
            $('cr-tab-content').innerHTML = (tab === 'Variation Order' ? `<h3 class="cr-detail-heading">${esc(tab)}</h3>` : '') + content;
        }
        $('cr-list').addEventListener('click', async event => {
            const button = event.target.closest('[data-contract-index]');
            if (!button) return;
            const row = rows[Number(button.dataset.contractIndex)];
            if (!row) return;
            detailVersion++; tabCache = {}; detail = null; activeTab = 'Overview';
            $('cr-detail-title').textContent = row.name || 'Contract Detail';
            $('cr-detail-subtitle').textContent = row.remarks || row.contract_descs || '';
            $('cr-detail-contract').textContent = row.contract_no ? 'Contract No. ' + row.contract_no : '';
            $('cr-detail-status').innerHTML = statusBadge(value(row, 'status'));
            $('cr-detail-message').textContent = 'Loading contract details...';
            $('cr-detail-content').hidden = true;
            dialog.showModal();
            try {
                const params = new URLSearchParams({entity_cd: row.entity_cd, project_no: row.project_no, contract_no: row.contract_no});
                const response = await fetch(@json(route('contract-register.detail')) + '?' + params, {headers:{Accept:'application/json'}});
                if (!response.ok) throw new Error('Contract details could not be loaded.');
                detail = await response.json();
                const c = detail.contract;
                $('cr-detail-title').textContent = c.name || 'Contract Detail';
                $('cr-detail-subtitle').textContent = c.remarks || c.contract_descs || '';
                $('cr-detail-contract').textContent = c.contract_no ? 'Contract No. ' + c.contract_no : '';
                $('cr-detail-status').innerHTML = statusBadge(c.pkw_contract_status_name);
                const compactMoney = v => { const n = num(v); if (n === null) return '—'; const unit = Math.abs(n) >= 1e12 ? [1e12, 'Triliun'] : Math.abs(n) >= 1e9 ? [1e9, 'Miliar'] : Math.abs(n) >= 1e6 ? [1e6, 'Juta'] : [1, '']; const prefix = c.currency_cd && c.currency_cd !== 'IDR' ? c.currency_cd + ' ' : 'Rp '; return prefix + new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(n / unit[0]) + (unit[1] ? ' ' + unit[1] : ''); };
                const summary = [['Original contract',compactMoney(c.contract_amt),c.currency_cd || '—'],['Revised contract',compactMoney(c.pkw_revised_contract_amt),'VO: ' + compactMoney(c.auth_vo)],['Contract progress',num(c.percen_progress) === null ? '—' : new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(num(c.percen_progress)) + '%',compactMoney(c.progress_amt)],['Remaining progress',compactMoney(c.pkw_remaining_progress_amt),'Remaining contract value']];
                $('cr-detail-summary').innerHTML = summary.map(([label,v,note]) => `<div class="cr-summary-card"><small>${esc(label)}</small><strong>${esc(v)}</strong><span class="cr-summary-note">${esc(note)}</span></div>`).join('');
                $('cr-detail-message').textContent = '';
                $('cr-detail-content').hidden = false;
                showTab('Overview');
            } catch (error) { $('cr-detail-message').textContent = error.message; }
        });
        dialog.querySelector('.cr-tabs').addEventListener('click', event => { const button = event.target.closest('[data-tab]'); if (button && detail) showTab(button.dataset.tab); });
        $('cr-tab-content').addEventListener('click', event => { const button = event.target.closest('[data-claim-toggle]'); if (!button) return; const row = document.getElementById(button.getAttribute('aria-controls')); if (!row) return; row.hidden = !row.hidden; button.setAttribute('aria-expanded', String(!row.hidden)); button.textContent = row.hidden ? 'Lihat' : 'Tutup'; });
        $('cr-close').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
        render();
    })();
    </script>
</x-app-layout>
