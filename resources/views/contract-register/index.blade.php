<x-app-layout>
    <div class="cr-page">
        <header class="cr-header">
            <div><h1>Contract Register</h1><p>Project Contractor Management System</p></div>
            <button type="button" id="cr-copy">Copy Data</button>
        </header>
        <div class="cr-stats" id="cr-stats"></div>
        <section class="cr-filters">
            <div class="cr-section-title"><h2>Filter Contract</h2><button type="button" id="cr-reset">Reset Filter</button></div>
            <div class="cr-filter-grid">
                <label>Company<select id="cr-company"><option value="">All Companies</option></select></label>
                <label>Contract Status<select id="cr-status"><option value="">All</option></select></label>
                <label>Progress Status<select id="cr-progress"><option value="">All</option></select></label>
            </div>
            <input id="cr-search" type="search" placeholder="Search contract no, contractor, project, description..." aria-label="Search contracts">
        </section>
        <section>
            <div class="cr-section-title"><h2 id="cr-count">Contract List</h2><div><button type="button" id="cr-table-mode" aria-pressed="true">Table</button> <button type="button" id="cr-card-mode" aria-pressed="false">Card</button></div></div>
            <p id="cr-notice" class="cr-notice" hidden></p>
            <div id="cr-list"></div>
        </section>
    </div>
    <style>
        .cr-page{max-width:1500px;margin:24px auto;padding:24px;background:#18181b;color:#f4f4f5;border:1px solid #3f3f46;border-radius:14px;font:14px Inter,sans-serif}.cr-page *{box-sizing:border-box}.cr-header,.cr-section-title{display:flex;justify-content:space-between;align-items:center;gap:12px}.cr-header{border-bottom:1px solid #3f3f46;padding-bottom:20px}.cr-page h1{font-size:20px;font-weight:700;margin:0}.cr-page h2{font-size:15px;font-weight:700;margin:0}.cr-page p{margin:5px 0;color:#a1a1aa}.cr-page button{border:1px solid #52525b;border-radius:20px;padding:6px 12px;background:transparent;color:#fafafa;cursor:pointer}.cr-page button[aria-pressed=true]{background:#3f3f46}.cr-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:20px 0}.cr-stat{border:1px solid #3f3f46;border-radius:10px;padding:14px;min-height:100px}.cr-stat span,.cr-stat small{display:block;color:#a1a1aa}.cr-stat strong{display:block;font-size:20px;margin:12px 0}.cr-filters{border-top:1px solid #3f3f46;border-bottom:1px solid #3f3f46;padding:20px 0;margin-bottom:20px}.cr-filter-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:16px 0 10px}.cr-page label{display:block;color:#d4d4d8;font-size:12px}.cr-page select,.cr-page input{display:block;width:100%;border:1px solid #52525b;border-radius:20px;background:#18181b;color:#fafafa;padding:9px 12px;margin-top:5px}.cr-page table{width:100%;border-collapse:collapse;margin-top:16px}.cr-page th,.cr-page td{text-align:left;padding:10px 8px;border-bottom:1px solid #3f3f46;vertical-align:top}.cr-page th{font-size:11px;color:#a1a1aa}.cr-page td small{display:block;color:#a1a1aa;margin-top:4px}.cr-badge{color:#34d399}.cr-bar{height:5px;background:#3f3f46;border-radius:5px;margin-top:6px;min-width:65px}.cr-bar i{display:block;height:100%;background:#34d399;border-radius:5px}.cr-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px;margin-top:16px}.cr-card{border:1px solid #3f3f46;border-radius:10px;padding:15px}.cr-card p{margin:8px 0}.cr-notice{padding:10px;background:#422006;border-radius:8px;color:#fcd34d!important}.cr-empty{padding:24px;text-align:center;color:#a1a1aa}@media(max-width:700px){.cr-page{margin:12px;padding:16px}.cr-stats{grid-template-columns:repeat(2,1fr)}.cr-filter-grid{grid-template-columns:1fr 1fr}.cr-filter-grid label:last-child{grid-column:1/-1}.cr-table-wrap{overflow-x:auto}.cr-page table{min-width:800px}}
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
        let mode = 'table', filtered = [];
        function options(element, field) { [...new Set(rows.map(r => value(r, field)).filter(v => v !== null && v !== ''))].sort().forEach(v => element.add(new Option(v, v))); }
        options(company, 'company'); options(status, 'status'); options(progress, 'progressStatus');
        const missing = Object.keys(fields).filter(k => !fields[k]);
        if (rows.length && missing.length) { $('cr-notice').hidden = false; $('cr-notice').textContent = 'Some fields could not be matched to the source view: ' + missing.join(', ') + '.'; }
        function render() {
            const term = search.value.toLowerCase();
            filtered = rows.filter(r => (!company.value || String(value(r,'company')) === company.value) && (!status.value || String(value(r,'status')) === status.value) && (!progress.value || String(value(r,'progressStatus')) === progress.value) && (!term || Object.values(r).some(v => String(v ?? '').toLowerCase().includes(term))));
            const sum = field => fields[field] ? filtered.reduce((n,r) => n + (num(value(r,field)) ?? 0),0) : null;
            const active = fields.status ? filtered.filter(r => /^(active|aktif)$/i.test(String(value(r,'status') ?? ''))).length : '—';
            const completed = fields.progress ? filtered.filter(r => num(value(r,'progress')) !== null && num(value(r,'progress')) >= 100).length : '—';
            const stats = [['Total Contracts',filtered.length,'Filtered contracts'],['Active Contracts',active,'Contract status'],['Original Contract Value',money(sum('original')),'Before Variation Order'],['Revised Contract Value',money(sum('revised')),'Including Authorized VO'],['Net Authorized VO',money(sum('vo')),'Additional & Omission'],['Completed Progress',completed,'Progress reached 100%']];
            $('cr-stats').innerHTML = stats.map(s => `<div class="cr-stat"><span>${s[0]}</span><strong>${s[1]}</strong><small>${s[2]}</small></div>`).join('');
            $('cr-count').textContent = `Contract List (${filtered.length})`;
            const pct = r => { const n = num(value(r,'progress')); return n === null ? '—' : `${esc(n)}%<div class="cr-bar"><i style="width:${Math.max(0,Math.min(100,n))}%"></i></div>`; };
            if (!filtered.length) { $('cr-list').innerHTML = '<div class="cr-empty">No contracts found.</div>'; return; }
            if (mode === 'card') { $('cr-list').innerHTML = '<div class="cr-cards">' + filtered.map(r => `<article class="cr-card"><strong>${esc(value(r,'number'))}</strong><p>${esc(value(r,'project'))} · ${esc(value(r,'company'))}</p><p>${esc(value(r,'contractor'))}<br>${esc(value(r,'work'))}</p><p>Original: ${money(value(r,'original'))}</p><p>VO: ${money(value(r,'vo'))}</p><p>Revised: ${money(value(r,'revised'))}</p><p>Progress: ${pct(r)}</p><span class="cr-badge">${esc(value(r,'status'))}</span></article>`).join('') + '</div>'; return; }
            $('cr-list').innerHTML = '<div class="cr-table-wrap"><table><thead><tr><th>Contract / Project</th><th>Contractor &amp; Work</th><th>Original Value</th><th>VO</th><th>Revised Value</th><th>Progress</th><th>Status</th></tr></thead><tbody>' + filtered.map(r => `<tr><td><strong>${esc(value(r,'number'))}</strong><small>${esc(value(r,'project'))} · ${esc(value(r,'company'))}</small></td><td>${esc(value(r,'contractor'))}<small>${esc(value(r,'work'))}</small></td><td>${money(value(r,'original'))}</td><td>${money(value(r,'vo'))}</td><td>${money(value(r,'revised'))}</td><td>${pct(r)}</td><td class="cr-badge">${esc(value(r,'status'))}</td></tr>`).join('') + '</tbody></table></div>';
        }
        [company,status,progress,search].forEach(el => el.addEventListener('input',render));
        $('cr-reset').addEventListener('click',() => { company.value = status.value = progress.value = search.value = ''; render(); });
        ['table','card'].forEach(m => $('cr-'+m+'-mode').addEventListener('click',() => { mode=m; $('cr-table-mode').setAttribute('aria-pressed',m==='table'); $('cr-card-mode').setAttribute('aria-pressed',m==='card'); render(); }));
        $('cr-copy').addEventListener('click', async () => { const columns = Object.keys(fields).filter(k => fields[k]); const tsv = [columns.join('\t'), ...filtered.map(r => columns.map(k => String(value(r,k) ?? '').replace(/[\t\r\n]+/g,' ')).join('\t'))].join('\n'); try { await navigator.clipboard.writeText(tsv); $('cr-copy').textContent='Copied'; setTimeout(() => $('cr-copy').textContent='Copy Data',2000); } catch (_) { $('cr-copy').textContent='Copy failed'; } });
        render();
    })();
    </script>
</x-app-layout>
