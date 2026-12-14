<style>
.appraisal-workspace{--app-ink:#172b43;--app-muted:#647b90;--app-line:#dfe9ef;--app-accent:#087e78;--app-accent-dark:#09665f;color:var(--app-ink)}
.appraisal-shell{border-color:#dce9ed;box-shadow:0 18px 50px -36px rgba(15,49,59,.42)}
.appraisal-hero{position:relative;overflow:hidden;display:flex;align-items:center;min-height:210px;padding:36px 38px;background:linear-gradient(112deg,#e5f7f3 0%,#f2faf8 58%,#e7f3fa 100%);border-bottom:1px solid #dbece9}
.appraisal-hero-content{position:relative;z-index:1;max-width:740px}
.appraisal-eyebrow,.appraisal-overline{font-size:11px;font-weight:800;letter-spacing:.13em;color:#087b74}
.appraisal-eyebrow{display:flex;align-items:center;gap:8px}
.appraisal-eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#12a391;box-shadow:0 0 0 4px rgba(18,163,145,.12)}
.appraisal-hero h1{margin:15px 0 0;color:#102c3d;font-size:clamp(27px,3vw,36px);line-height:1.16;letter-spacing:-.035em;font-weight:750}
.appraisal-hero p{margin-top:10px;max-width:590px;color:#536f7e;font-size:14px;line-height:1.7}
.appraisal-hero-meta{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:23px;color:#47736e;font-size:12px;font-weight:600}
.appraisal-hero-meta span{display:inline-flex;align-items:center;gap:6px}.appraisal-hero-meta svg{width:16px;height:16px}.appraisal-meta-separator{height:14px;width:1px;background:#b7d9d3}
.appraisal-hero-art{position:absolute;right:7%;top:50%;width:170px;height:170px;transform:translateY(-50%);display:grid;place-items:center;color:#087e78}
.appraisal-art-ring{position:absolute;border:1px solid rgba(13,139,128,.12);border-radius:50%}.appraisal-art-ring-one{inset:0}.appraisal-art-ring-two{inset:20px;background:rgba(255,255,255,.25)}
.appraisal-art-icon{position:relative;display:grid;place-items:center;width:74px;height:74px;border:1px solid rgba(13,139,128,.13);border-radius:23px;background:rgba(255,255,255,.8);box-shadow:0 14px 30px -16px rgba(9,102,95,.4)}.appraisal-art-icon svg{width:40px;height:40px}
.appraisal-content{padding-top:25px;padding-bottom:12px}.appraisal-stage-heading{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:14px}.appraisal-stage-heading h2{margin-top:4px;font-size:17px;font-weight:750;letter-spacing:-.015em}.appraisal-stage-heading p{font-size:12px;color:var(--app-muted)}
.appraisal-stages{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.appraisal-stage{display:flex;align-items:center;gap:13px;text-align:left;min-width:0;padding:15px;border:1px solid var(--app-line);border-radius:12px;background:#fff;color:#536b7c;transition:border-color .18s,background .18s,box-shadow .18s}.appraisal-stage:hover{border-color:#99cec5;background:#f9fdfc}.appraisal-stage:focus-visible,.appraisal-create:focus-visible,.appraisal-doc-button:focus-visible{outline:3px solid #7bd2c7;outline-offset:2px}.appraisal-stage.is-active{background:#edf9f6;border-color:#55b9ac;box-shadow:inset 0 0 0 1px rgba(21,147,132,.14)}
.appraisal-stage-number{display:grid;place-items:center;flex:none;width:36px;height:36px;border-radius:10px;background:#f1f5f8;color:#708395;font-size:11px;font-weight:800}.appraisal-stage.is-active .appraisal-stage-number{background:#0b8278;color:#fff}.appraisal-stage-copy{min-width:0;flex:1}.appraisal-stage-copy strong,.appraisal-stage-copy small{display:block}.appraisal-stage-copy strong{font-size:13px;color:#293e50}.appraisal-stage.is-active .appraisal-stage-copy strong{color:#086c64}.appraisal-stage-copy small{margin-top:3px;color:#7a8d9a;font-size:11px;line-height:1.35}.appraisal-stage-arrow{width:17px;height:17px;flex:none;color:#a5b6bf}.appraisal-stage.is-active .appraisal-stage-arrow{color:#0a8a7e}
.appraisal-list-heading{padding-top:7px}.appraisal-list-heading h2{margin-top:5px;font-size:19px;font-weight:750;letter-spacing:-.02em}.appraisal-list-heading p{color:#6c8292;font-size:13px}.appraisal-create{min-height:42px;padding:10px 17px;background:#0a8178!important;box-shadow:0 5px 12px -8px #087e78;transition:background .18s,transform .18s}.appraisal-create:hover{background:#096a63!important;transform:translateY(-1px)}
.appraisal-list-meta{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:23px;color:#718795;font-size:12px}.appraisal-list-indicator{display:inline-block;width:7px;height:7px;margin-right:4px;border-radius:50%;background:#35aa98}.appraisal-list-count{border-radius:6px;background:#f1f6f7;padding:4px 8px;color:#607985;font-size:11px;font-weight:700}.appraisal-list-meta + .appraisal-list{margin-top:10px}.appraisal-list{border-color:#dfe9ef;box-shadow:0 3px 10px -8px rgba(20,58,70,.25)}.appraisal-list table{min-width:760px}.appraisal-list thead{background:#f4f8fa;color:#617a8b}.appraisal-list th{font-size:10px;font-weight:800;letter-spacing:.075em;white-space:nowrap}.appraisal-list tbody tr{transition:background .15s}.appraisal-list tbody tr:hover{background:#f8fcfb}.appraisal-list td{font-size:13px}.appraisal-doc-button{border:1px solid #cde5e0!important;border-radius:8px!important;background:#eef9f6!important;color:#08766d!important;min-height:35px;transition:background .15s,border-color .15s}.appraisal-doc-button:hover{background:#d8f1eb!important;border-color:#a8d7ce!important}
.appraisal-modal{border:1px solid rgba(203,224,225,.9);box-shadow:0 28px 80px -28px rgba(8,38,46,.55)!important}.appraisal-modal > div:first-child{background:linear-gradient(100deg,#f2faf8,#fff);border-color:#e2eeeb}.appraisal-modal > div:first-child h2{letter-spacing:-.02em;color:#18384a}.appraisal-modal > div:first-child p{color:#0b8579}.appraisal-modal > div:last-child{background:#fbfdfd;border-color:#e5eeef}.appraisal-modal section h3{color:#203c4d;letter-spacing:-.01em}.appraisal-workspace [role="dialog"] table thead{background:#f4f8fa;color:#617a8b}.appraisal-workspace [role="dialog"] table th{font-size:10px;font-weight:800;letter-spacing:.045em}.appraisal-workspace [role="dialog"] table tbody tr{border-color:#eaf0f3}.appraisal-workspace [role="dialog"] table tbody tr:hover{background:#f9fcfb}.appraisal-workspace [role="dialog"] input:not([type="checkbox"]):not([type="file"]),.appraisal-workspace [role="dialog"] select,.appraisal-workspace [role="dialog"] textarea{border-color:#ccdce4;box-shadow:0 1px 2px rgba(28,59,72,.035)}.appraisal-workspace [role="dialog"] input:focus,.appraisal-workspace [role="dialog"] select:focus,.appraisal-workspace [role="dialog"] textarea:focus{border-color:#24a393;--tw-ring-color:rgba(36,163,147,.18)}
.dark .appraisal-workspace{--app-ink:#e2edf0;--app-muted:#9ab0bc;--app-line:#304a55}.dark .appraisal-shell{border-color:#28404a}.dark .appraisal-hero{background:linear-gradient(112deg,#123b3a,#172f40);border-color:#28474b}.dark .appraisal-hero h1{color:#edf9f6}.dark .appraisal-hero p,.dark .appraisal-hero-meta{color:#a7c9c3}.dark .appraisal-stage{background:#1b303b;color:#bfd1d5}.dark .appraisal-stage:hover,.dark .appraisal-stage.is-active{background:#193d3c;border-color:#318b80}.dark .appraisal-stage-copy strong{color:#d8ebe8}.dark .appraisal-stage-copy small{color:#9cb6b8}.dark .appraisal-stage-number{background:#304a55;color:#c1d4d8}.dark .appraisal-stage.is-active .appraisal-stage-number{background:#138d80;color:white}.dark .appraisal-list{border-color:#304a55}.dark .appraisal-modal{background:#111827;color:#e2e8f0}.dark .appraisal-modal > div:first-child{background:linear-gradient(100deg,#183b39,#192b37);border-color:#304a55}.dark .appraisal-modal > div:first-child h2,.dark .appraisal-modal section h3{color:#e1eeef}.dark .appraisal-modal > div:last-child{background:#192b37;border-color:#304a55}.dark .appraisal-list thead,.dark .appraisal-workspace [role="dialog"] table thead{background:#223b46;color:#b1c7cf}.dark .appraisal-list tbody tr:hover,.dark .appraisal-workspace [role="dialog"] table tbody tr:hover{background:rgba(72,139,129,.1)}.dark .appraisal-workspace [role="dialog"] table tbody tr{border-color:#304a55}.dark .appraisal-doc-button{background:#173c3b!important;color:#93e1d4!important;border-color:#2e615b!important}
@media(max-width:767px){.appraisal-hero{min-height:0;padding:28px 22px}.appraisal-hero-art{right:-68px;opacity:.35}.appraisal-hero-content{max-width:85%}.appraisal-hero-meta{gap:8px}.appraisal-stage-heading{align-items:start;flex-direction:column;gap:4px}.appraisal-stages{display:flex;overflow-x:auto;padding:2px 2px 8px;scroll-snap-type:x proximity}.appraisal-stage{min-width:215px;scroll-snap-align:start}.appraisal-list-heading{align-items:flex-start}.appraisal-create{margin-top:3px}}

/* Keep document tables responsive and make hover states clear. */
.appraisal-list table{width:100%;min-width:760px;table-layout:auto}
.appraisal-modal section table{width:100%;table-layout:auto}
@media (min-width: 768px){.appraisal-modal{max-width:96vw}}
@media (hover: hover){
  .appraisal-workspace button:where(:not(:disabled):not([data-info]):not(.appraisal-stage):not(.appraisal-doc-button):not(.appraisal-create)):hover{background-color:var(--color-sky-100);color:var(--color-sky-900)}
  .appraisal-workspace button.bg-blue-600:not(:disabled):hover{background-color:var(--color-sky-800);color:#fff}
  .appraisal-workspace button.bg-emerald-600:not(:disabled):hover{background-color:#047857;color:#fff}
  .appraisal-workspace button.bg-green-100:not(:disabled):hover{background-color:#bbf7d0;color:#166534}
  .appraisal-workspace button.bg-red-100:not(:disabled):hover{background-color:#fecaca;color:#991b1b}
  .appraisal-workspace button.bg-slate-500:not(:disabled):hover{background-color:#475569;color:#fff}
  .appraisal-workspace button.text-red-500:not(:disabled):hover,.appraisal-workspace button.text-red-600:not(:disabled):hover{background-color:#fee2e2;color:#b91c1c}
  .appraisal-workspace button[data-info]:hover{background-color:#a5d9f7;color:#075985}
  .appraisal-doc-button:hover{background:#0a8178!important;border-color:#0a8178!important;color:#fff!important}
  .dark .appraisal-doc-button:hover{background:#28a997!important;border-color:#28a997!important;color:#062d29!important}
}
/* Follow the user's accent preference throughout Performance Appraisal. */
.appraisal-workspace{--app-accent:var(--color-sky-700);--app-accent-dark:var(--color-sky-800)}
.appraisal-hero{background:linear-gradient(112deg,var(--color-sky-100),var(--color-sky-50) 58%,#f8fafc);border-color:var(--color-sky-100)}
.appraisal-eyebrow,.appraisal-overline,.appraisal-hero-art,.appraisal-modal > div:first-child p{color:var(--color-sky-800)}
.appraisal-eyebrow-dot,.appraisal-list-indicator{background:var(--color-sky-700)}
.appraisal-eyebrow-dot{box-shadow:0 0 0 4px rgba(var(--accent-rgb),.14)}
.appraisal-hero-meta{color:var(--color-sky-900)}
.appraisal-meta-separator{background:var(--color-sky-200)}
.appraisal-art-ring,.appraisal-art-icon{border-color:rgba(var(--accent-rgb),.2)}
.appraisal-art-icon{box-shadow:0 14px 30px -16px rgba(var(--accent-rgb),.4)}
.appraisal-stage:hover{border-color:var(--color-sky-300);background:var(--color-sky-50)}
.appraisal-stage:focus-visible,.appraisal-create:focus-visible,.appraisal-doc-button:focus-visible{outline-color:var(--color-sky-400)}
.appraisal-stage.is-active{background:var(--color-sky-50);border-color:var(--color-sky-400);box-shadow:inset 0 0 0 1px rgba(var(--accent-rgb),.14)}
.appraisal-stage.is-active .appraisal-stage-number,.appraisal-create{background:var(--color-sky-700)!important}
.appraisal-stage.is-active .appraisal-stage-copy strong,.appraisal-stage.is-active .appraisal-stage-arrow{color:var(--color-sky-800)}
.appraisal-create{box-shadow:0 5px 12px -8px var(--color-sky-800)}
.appraisal-create:hover{background:var(--color-sky-800)!important}
.appraisal-workspace .appraisal-modal .appraisal-print-pdf{background:var(--color-sky-700)!important;color:#fff!important;border:1px solid var(--color-sky-700)!important}
.appraisal-workspace .appraisal-modal .appraisal-print-pdf:hover{background:var(--color-sky-800)!important;border-color:var(--color-sky-800)!important;color:#fff!important}
.appraisal-workspace .appraisal-modal .appraisal-print-pdf:focus-visible{outline:2px solid var(--color-sky-400);outline-offset:2px}
.appraisal-doc-button{background:var(--color-sky-50)!important;border-color:var(--color-sky-200)!important;color:var(--color-sky-800)!important}
.appraisal-modal > div:first-child{background:linear-gradient(100deg,var(--color-sky-50),#fff);border-color:var(--color-sky-100)}
.appraisal-workspace [role="dialog"] input:focus,.appraisal-workspace [role="dialog"] select:focus,.appraisal-workspace [role="dialog"] textarea:focus{border-color:var(--color-sky-600);--tw-ring-color:rgba(var(--accent-rgb),.2)}
.appraisal-workspace button[data-info]{background-color:var(--color-sky-100);color:var(--color-sky-800)}
.dark .appraisal-hero{background:linear-gradient(112deg,color-mix(in srgb,var(--color-sky-900) 45%,#111827),#172f40);border-color:var(--color-sky-900)}
.dark .appraisal-eyebrow,.dark .appraisal-overline,.dark .appraisal-hero-art,.dark .appraisal-modal > div:first-child p{color:var(--color-sky-300)}
.dark .appraisal-hero-meta{color:var(--color-sky-200)}
.dark .appraisal-stage:hover,.dark .appraisal-stage.is-active{background:color-mix(in srgb,var(--color-sky-900) 40%,#1b303b);border-color:var(--color-sky-600)}
.dark .appraisal-stage.is-active .appraisal-stage-copy strong,.dark .appraisal-stage.is-active .appraisal-stage-arrow{color:var(--color-sky-200)}
.dark .appraisal-stage.is-active .appraisal-stage-number{background:var(--color-sky-700)!important}
.dark .appraisal-modal > div:first-child{background:linear-gradient(100deg,color-mix(in srgb,var(--color-sky-900) 40%,#111827),#192b37);border-color:#304a55}
.dark .appraisal-doc-button{background:color-mix(in srgb,var(--color-sky-900) 42%,#111827)!important;color:var(--color-sky-200)!important;border-color:var(--color-sky-800)!important}
.dark .appraisal-workspace button[data-info]{background:var(--color-sky-900);color:var(--color-sky-200)}
@media (hover:hover){
  .appraisal-workspace button[data-info]:hover{background-color:var(--color-sky-200);color:var(--color-sky-900)}
  .appraisal-workspace .appraisal-doc-button:hover{background:var(--color-sky-700)!important;border-color:var(--color-sky-700)!important;color:#fff!important}
  .dark .appraisal-workspace button[data-info]:hover{background-color:var(--color-sky-800);color:var(--color-sky-100)}
  .dark .appraisal-workspace .appraisal-doc-button:hover{background:var(--color-sky-700)!important;border-color:var(--color-sky-700)!important;color:#fff!important}
}
/* Announcement stays readable and follows the selected accent and motion preference. */
.appraisal-announcement{display:flex;align-items:center;gap:14px;min-width:0;padding:11px 38px;background:var(--color-sky-50);border-bottom:1px solid var(--color-sky-100);color:var(--color-sky-900)}
.appraisal-announcement-label{flex:none;border-radius:999px;padding:5px 10px;background:var(--color-sky-700);color:#fff;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
.appraisal-announcement-window{min-width:0;overflow:hidden;mask-image:linear-gradient(to right,transparent,#000 12px,#000 calc(100% - 12px),transparent)}
.appraisal-announcement-track{display:flex;width:max-content;animation:appraisal-announcement-scroll 30s linear infinite}
.appraisal-announcement:hover .appraisal-announcement-track{animation-play-state:paused}
.appraisal-announcement-message{display:inline-flex;align-items:center;gap:7px;padding-right:80px;white-space:nowrap;font-size:12px;line-height:1.5;font-weight:500}
.appraisal-announcement-message strong{font-weight:800}
.appraisal-announcement-icon{width:17px;height:17px;flex:none;color:var(--color-sky-700)}
@keyframes appraisal-announcement-scroll{to{transform:translateX(-50%)}}
.dark .appraisal-announcement{background:color-mix(in srgb,var(--color-sky-900) 35%,#111827);border-color:var(--color-sky-900);color:var(--color-sky-100)}
.dark .appraisal-announcement-icon{color:var(--color-sky-300)}
@media(max-width:767px){.appraisal-announcement{gap:10px;padding:10px 20px}.appraisal-announcement-message{font-size:12px}}
@media(prefers-reduced-motion:reduce){.appraisal-announcement-window{overflow:visible;mask-image:none}.appraisal-announcement-track{width:auto;animation:none}.appraisal-announcement-message{white-space:normal;padding-right:0}.appraisal-announcement-message[aria-hidden="true"]{display:none}}
.appraisal-period-filter{display:flex;align-items:center;gap:10px;margin-top:20px;color:var(--app-ink);font-size:13px;font-weight:600}
.appraisal-period-filter select{min-width:170px;border:1px solid var(--app-line);border-radius:8px;background-color:#fff;color:#263c4e;padding:8px 32px 8px 12px;font-size:13px}
.appraisal-period-filter select:focus{border-color:var(--color-sky-600);--tw-ring-color:rgba(var(--accent-rgb),.2)}
.dark .appraisal-period-filter select{background-color:#1b303b;color:#e2edf0}
@media(max-width:767px){.appraisal-period-filter select{flex:1;min-width:0}}
/* Year-end score summary */
.appraisal-score-summary{padding:20px;border:1px solid var(--color-sky-200);border-radius:14px;background:linear-gradient(120deg,var(--color-sky-50),#fff 75%)}
.appraisal-score-heading h3{margin:0;font-size:16px;font-weight:750;color:#18384a}
.appraisal-score-heading p{margin:4px 0 0;color:#647b90;font-size:12px}
.appraisal-score-grid{display:grid;grid-template-columns:1fr 1fr 1.2fr;gap:12px;margin-top:16px}
.appraisal-score-card{display:flex;flex-direction:column;gap:7px;min-width:0;padding:16px 18px;border:1px solid #dfe9ef;border-radius:10px;background:#fff}
.appraisal-score-label{color:#536b7c;font-size:12px;font-weight:700}
.appraisal-score-value{color:#18384a;font-size:28px;line-height:1.1;letter-spacing:-.03em}
.appraisal-score-caption{color:#708596;font-size:11px}
.appraisal-score-final{border-color:var(--color-sky-300);background:var(--color-sky-100)}
.appraisal-score-final .appraisal-score-label,.appraisal-score-final .appraisal-score-value{color:var(--color-sky-900)}
.appraisal-score-final .appraisal-score-value{font-size:34px}
.appraisal-score-result{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.appraisal-score-rating{border-radius:999px;background:var(--color-sky-700);padding:4px 9px;color:#fff;font-size:11px;font-weight:700}
.dark .appraisal-score-summary{border-color:var(--color-sky-900);background:#172c39}
.dark .appraisal-score-heading h3,.dark .appraisal-score-value{color:#e2edf0}
.dark .appraisal-score-heading p,.dark .appraisal-score-caption,.dark .appraisal-score-label{color:#b0c4cd}
.dark .appraisal-score-card{background:#1b303b;border-color:#304a55}
.dark .appraisal-score-final{background:color-mix(in srgb,var(--color-sky-900) 45%,#1b303b);border-color:var(--color-sky-700)}
.dark .appraisal-score-final .appraisal-score-label,.dark .appraisal-score-final .appraisal-score-value{color:var(--color-sky-100)}
@media(max-width:767px){.appraisal-score-summary{padding:16px}.appraisal-score-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.appraisal-score-card{padding:13px}.appraisal-score-value{font-size:24px}.appraisal-score-final{grid-column:1/-1}.appraisal-score-final .appraisal-score-value{font-size:30px}}
/* Smaller screens use labelled document cards while assessment tables stay scrollable. */
.appraisal-swipe-hint{display:none}
@media (max-width: 767px) {
  .appraisal-workspace{padding:10px}
  .appraisal-hero{padding:24px 20px}
  .appraisal-hero-content{max-width:100%}
  .appraisal-hero-art{display:none}
  .appraisal-hero h1{font-size:27px}
  .appraisal-hero-meta{margin-top:16px}
  .appraisal-content{padding-top:20px}
  .appraisal-stages{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;overflow:visible;padding:0}
  .appraisal-stage{min-width:0;min-height:78px;display:flex;flex-direction:column;justify-content:center;gap:6px;padding:9px 4px;text-align:center}
  .appraisal-stage-number{width:25px;height:25px;border-radius:8px;font-size:10px}
  .appraisal-stage-copy{flex:initial}.appraisal-stage-copy strong{font-size:11px;line-height:1.2}.appraisal-stage-copy small,.appraisal-stage-arrow{display:none}
  .appraisal-list-heading{gap:14px}.appraisal-list-heading > div{flex:1 1 100%}.appraisal-create{width:100%;justify-content:center;min-height:44px}
  .appraisal-list-meta{margin-top:18px}.appraisal-list{overflow:visible;border:0;box-shadow:none;background:transparent}.appraisal-list table,.appraisal-list tbody{display:block;min-width:0;width:100%}.appraisal-list thead{display:none}
  .appraisal-list tbody{border:0}.appraisal-list tbody tr{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:0 14px;margin:0 0 12px;padding:14px;border:1px solid var(--app-line);border-radius:12px;background:#fff;box-shadow:0 4px 14px -12px rgba(16,52,58,.35)}
  .appraisal-list tbody tr:hover{background:#fff}.appraisal-list tbody td[data-label]{display:block;min-width:0;padding:9px 0;white-space:normal;overflow-wrap:anywhere}.appraisal-list tbody td[data-label]::before{content:attr(data-label);display:block;margin-bottom:4px;color:#718795;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}.appraisal-list tbody td[data-label]:first-child{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:0;padding-bottom:13px;border-bottom:1px solid var(--app-line)}.appraisal-list tbody td[data-label]:first-child::before{margin:0}.appraisal-list tbody td[data-label="Karyawan"],.appraisal-list tbody td[data-label="Department"],.appraisal-list tbody td[data-label="Position"]{grid-column:1/-1}.appraisal-list tbody td[data-label="Action"]{display:flex;align-items:center;gap:6px}.appraisal-list tbody td[data-label="Action"]::before{margin:0 auto 0 0}.appraisal-list tbody td[colspan]{grid-column:1/-1;padding:24px 12px;text-align:center}.appraisal-doc-button{min-height:40px}
  .appraisal-modal-overlay{padding:0!important;align-items:stretch!important}.appraisal-modal{width:100%!important;height:100vh!important;height:100dvh!important;max-height:100vh!important;max-height:100dvh!important;border:0;border-radius:0!important}.appraisal-modal > div:first-child{flex:none;padding:14px 16px}.appraisal-modal > div:first-child h2{font-size:16px}.appraisal-modal > div:nth-child(2){min-height:0;flex:1 1 auto;padding:16px;overscroll-behavior:contain}.appraisal-modal-footer{flex:none;display:flex;flex-wrap:wrap;gap:8px;padding:12px 16px calc(12px + env(safe-area-inset-bottom))!important}.appraisal-modal-footer > button{flex:1 1 auto;min-height:44px;padding-left:10px;padding-right:10px}.appraisal-modal-footer > div{display:flex;flex:1 1 100%;gap:8px}.appraisal-modal-footer > div > button{flex:1;min-height:44px;padding-left:10px;padding-right:10px}
  .appraisal-modal section table{min-width:700px}.appraisal-modal section .overflow-x-auto{overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}.appraisal-swipe-hint{display:block;margin:0 0 8px;color:#708995;font-size:11px}.appraisal-modal input[type="date"]{min-width:0;width:100%}.appraisal-modal input:not([type="checkbox"]),.appraisal-modal select,.appraisal-modal textarea{font-size:16px!important}
  .dark .appraisal-list tbody tr,.dark .appraisal-list tbody tr:hover{background:#1b303b}.dark .appraisal-list-count{background:#304a55;color:#d0e2e5}
}
@media (max-width: 380px){.appraisal-list-heading h2{font-size:18px}.appraisal-stage-copy strong{font-size:10px}.appraisal-modal-footer > button{font-size:12px}}
/* standard list card */
.appraisal-workspace .appraisal-shell{border:0;box-shadow:none;background:transparent}
.appraisal-workspace .appraisal-list{border:0;box-shadow:none;border-radius:0}.appraisal-workspace .appraisal-list thead{background:transparent}.dark .appraisal-workspace .appraisal-list thead{background:rgba(255,255,255,.02)}.appraisal-workspace .appraisal-period-filter{margin-top:0}.appraisal-workspace .appraisal-period-filter select{height:40px;padding-top:0;padding-bottom:0}.appraisal-workspace .appraisal-create{min-height:40px;padding:0 20px;box-shadow:none}
/* standard select (same as .sf-select fields elsewhere) */
.appraisal-workspace [role="dialog"] select,.appraisal-workspace .appraisal-period-filter select{-webkit-appearance:none;appearance:none;height:2.5rem;padding:0 2.25rem 0 .75rem;border:1px solid #d1d5db;border-radius:.5rem;background-color:#fff;color:#1f2937;font-size:.875rem;box-shadow:0 1px 2px rgba(0,0,0,.05);cursor:pointer;transition:border-color .15s,box-shadow .15s;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%239ca3af'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .6rem center;background-size:1.1rem}
.appraisal-workspace [role="dialog"] select:focus,.appraisal-workspace .appraisal-period-filter select:focus{outline:0;border-color:var(--color-sky-600);box-shadow:0 0 0 3px color-mix(in srgb,var(--color-sky-600) 14%,transparent)}
.dark .appraisal-workspace [role="dialog"] select,.dark .appraisal-workspace .appraisal-period-filter select{border-color:#4b5563;background-color:#1f2937;color:#f3f4f6}
/* numbered form sections: separator line + header band so each section reads as its own block */
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary){margin-top:0}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary):not(:first-child){margin-top:2rem;padding-top:1.5rem;border-top:1px solid #d1d5db}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child{display:block;padding:.5rem .75rem;border-left:3px solid var(--color-sky-600);border-radius:.25rem;background:var(--color-sky-50);color:var(--color-sky-900);font-size:.9375rem}
.dark .appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary):not(:first-child){border-top-color:#4b5563}
.dark .appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child{background:color-mix(in srgb,var(--color-sky-900) 35%,#111827);color:var(--color-sky-100);border-left-color:var(--color-sky-500)}
/* compact form controls in the create / edit modals */
.appraisal-workspace [role="dialog"] select,.appraisal-workspace [role="dialog"] button[aria-labelledby$="-employee-label"]{height:2.25rem!important;min-height:2.25rem!important;padding-top:0!important;padding-bottom:0!important;font-size:.8125rem!important}
.appraisal-workspace [role="dialog"] select{padding-left:.625rem;padding-right:2rem}
.appraisal-workspace [role="dialog"] label.block,.appraisal-workspace [role="dialog"] [id$="-employee-label"]{font-size:.75rem!important;line-height:1rem!important}
.appraisal-workspace [role="dialog"] label.block > span.relative,.appraisal-workspace [role="dialog"] button[aria-labelledby$="-employee-label"]{margin-top:.25rem!important}
.appraisal-workspace [role="dialog"] .space-y-7>:not([hidden])~:not([hidden]){margin-top:1.25rem!important}
.appraisal-workspace [role="dialog"] .space-y-6>:not([hidden])~:not([hidden]){margin-top:1rem!important}
.appraisal-workspace [role="dialog"] .sm\:p-6{padding:1rem 1.25rem}
.appraisal-workspace .appraisal-content{padding-top:.5rem!important}
.appraisal-workspace .appraisal-period-filter select{min-width:9rem;width:9rem;font-size:.8125rem!important;font-weight:500;color:#374151}.dark .appraisal-workspace .appraisal-period-filter select{color:#e5e7eb}
.appraisal-workspace .appraisal-period-filter select{padding-left:2.25rem;border-color:#e5e7eb;border-radius:.5rem;min-width:10rem;width:10rem}.dark .appraisal-workspace .appraisal-period-filter select{border-color:#4b5563}
/* Select2 skin (x-s2) sizing inside this module */
.appraisal-workspace [role="dialog"] .sf-field .select2-container--default .select2-selection--single{height:2.25rem}
.appraisal-workspace [role="dialog"] .sf-field .select2-container--default .select2-selection--single .select2-selection__rendered{line-height:34px;font-size:.8125rem}
.appraisal-workspace [role="dialog"] .sf-field .select2-container--default .select2-selection--single .select2-selection__arrow{height:34px}
.appraisal-workspace .appraisal-period-filter .sf-field .select2-selection--single .select2-selection__rendered{padding-left:2.25rem;font-size:.8125rem;font-weight:500}
.appraisal-workspace .appraisal-period-filter .select2-container{min-width:10rem}
body > .select2-container{z-index:2000}.sf-field .select2-container{z-index:auto}
/* delete (trash) buttons: flat outlined square, fills red on hover */
.appraisal-workspace button[aria-label^="Hapus"]{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;padding:0;border:1px solid #fecaca;border-radius:.5rem;background:#fff;color:#dc2626;transition:background-color .15s,border-color .15s,color .15s}
.appraisal-workspace button[aria-label^="Hapus"] svg{width:1rem;height:1rem}
.appraisal-workspace button[aria-label^="Hapus"]:hover:not(:disabled){background:#dc2626;border-color:#dc2626;color:#fff}
.appraisal-workspace button[aria-label^="Hapus"]:focus-visible{outline:2px solid #fca5a5;outline-offset:2px}
.appraisal-workspace button[aria-label^="Hapus"]:disabled{border-color:#e5e7eb;color:#9ca3af;background:#f9fafb;opacity:1;cursor:not-allowed}
.dark .appraisal-workspace button[aria-label^="Hapus"]{background:transparent;border-color:rgba(248,113,113,.35);color:#f87171}
.dark .appraisal-workspace button[aria-label^="Hapus"]:hover:not(:disabled){background:#dc2626;border-color:#dc2626;color:#fff}
.dark .appraisal-workspace button[aria-label^="Hapus"]:disabled{background:transparent;border-color:rgba(255,255,255,.1);color:#6b7280}
.appraisal-workspace .appraisal-period-filter{isolation:isolate;position:relative;z-index:0}
/* section headings v2: plain title, hairline under it with a short accent segment */
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary):not(:first-child){margin-top:2.25rem;padding-top:0;border-top:0}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child{position:relative;display:block;margin-bottom:1rem;padding:0 0 .625rem;border:0;border-bottom:1px solid #e5e7eb;border-radius:0;background:transparent;color:#111827;font-size:1rem;font-weight:700;letter-spacing:-.01em}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child::after{content:"";position:absolute;left:0;bottom:-1px;width:3rem;height:2px;border-radius:2px;background:var(--color-sky-600)}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child + p{margin-top:-.5rem;margin-bottom:.75rem;font-size:.8125rem;color:#6b7280}
.dark .appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary):not(:first-child){border-top:0}
.dark .appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child{background:transparent;border-bottom-color:rgba(255,255,255,.1);color:#f3f4f6}
.dark .appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child::after{background:var(--color-sky-500)}
/* behaviour targets as a bullet list, one point per line */
.ap-points{margin:0;padding-left:1.1rem;list-style:disc}.ap-points li{padding:.125rem 0;line-height:1.45}.ap-points li::marker{color:var(--color-sky-600)}
/* tables fill the full width: the free space goes to the text column, not to Action */
.appraisal-modal section table{width:100%}
.appraisal-modal section table:has(.ap-points) :is(th,td):last-child{width:100%}
.appraisal-modal section table:has(button[aria-label^="Hapus"]) :is(th,td):last-child{width:1%;white-space:nowrap}
.appraisal-modal section table:has(button[aria-label^="Hapus"]) textarea{width:100%}
.appraisal-modal section table:has(.ap-points) :is(th,td):not(:last-child){width:1%;white-space:nowrap}
/* competency table: fixed proportional columns spread across the whole width */
.appraisal-modal section table:has(.ap-points){table-layout:fixed}
.appraisal-modal section table:has(.ap-points) :is(th,td){width:auto;white-space:normal}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(1){width:8%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(2){width:20%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(3){width:8%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(4){width:14%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(5){width:50%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(1){width:7%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(2){width:16%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(3){width:6%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(4){width:11%}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(5){width:auto}
.appraisal-modal section table:has(.ap-points) :is(th,td):nth-child(n+6){width:13%}
/* Year-End Review: readable status and competency columns. */
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child{padding:0;border:0;background:none;font-size:1rem;font-weight:700}
.appraisal-modal section:not([role="tabpanel"]):not(.appraisal-score-summary) > h3:first-child::after{content:none}
.year-end-status{display:inline-flex;margin-top:3px;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;line-height:1.4}
.year-end-status.is-draft{background:#e0e7ff;color:#3730a3}.year-end-status.is-progress{background:#fef3c7;color:#92400e}.year-end-status.is-completed{background:#dcfce7;color:#166534}.year-end-status.is-rejected{background:#fee2e2;color:#991b1b}.year-end-status.is-revise{background:#ffedd5;color:#9a3412}.year-end-status.is-cancelled{background:#e2e8f0;color:#334155}
.appraisal-modal section table.year-end-competency-table{min-width:1400px;table-layout:fixed}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td){white-space:normal;overflow-wrap:anywhere;vertical-align:top}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(1){width:6%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(2){width:11%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(3){width:5%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(4){width:9%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(5){width:33%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(6){width:8%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(7){width:11%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(8){width:6%}
.appraisal-modal section table.year-end-competency-table:has(.ap-points) :is(th,td):nth-child(9){width:11%}
.appraisal-modal section table.year-end-competency-table .ap-points{white-space:normal;overflow-wrap:anywhere}
.appraisal-modal section table.year-end-competency-table input{max-width:100%}
/* friendly notice dialog (SweetAlert) */
.swal2-popup.ap-swal{width:26rem;max-width:92vw;padding:1.75rem 1.5rem 1.25rem;border:1px solid #e5e7eb;border-radius:.875rem;box-shadow:0 20px 40px -20px rgba(15,23,42,.35)}
.ap-swal .ap-swal-icon{width:3.5rem;height:3.5rem;margin:.25rem auto .75rem;border-width:.2rem;font-size:.75em}
.ap-swal .ap-swal-icon.swal2-info{border-color:var(--color-sky-200);color:var(--color-sky-600)}
.ap-swal .ap-swal-title{padding:0;margin:0 0 .5rem;font-size:1.125rem;font-weight:700;color:#111827}
.ap-swal .ap-swal-text{margin:0;padding:0;font-size:.875rem;line-height:1.5;color:#6b7280}
.ap-swal .ap-swal-actions{margin-top:1.25rem}
.ap-swal .ap-swal-ok{min-width:6rem;height:2.5rem;padding:0 1.25rem;border:0;border-radius:.5rem;background:var(--color-sky-700);color:#fff;font-size:.875rem;font-weight:600;cursor:pointer;transition:background-color .15s}
.ap-swal .ap-swal-ok:hover{background:var(--color-sky-800)}
.ap-swal .ap-swal-ok:focus-visible{outline:2px solid var(--color-sky-400);outline-offset:2px}
.dark .swal2-popup.ap-swal{border-color:rgba(255,255,255,.1)}
.dark .ap-swal .ap-swal-title{color:#f3f4f6}.dark .ap-swal .ap-swal-text{color:#9ca3af}
/* document summary card (employee / period / status ...) */
.appraisal-modal div.grid.rounded-xl.bg-slate-50{padding:1.25rem 1.5rem;row-gap:1.25rem;column-gap:1.5rem;background:#fff;border-color:#e5e7eb;align-content:start}
.appraisal-modal div.grid.rounded-xl.bg-slate-50 > div{min-width:0}
.appraisal-modal div.grid.rounded-xl.bg-slate-50 > div > span:first-child{display:block;font-size:.6875rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#6b7280}
.appraisal-modal div.grid.rounded-xl.bg-slate-50 > div > p{margin-top:.25rem!important;font-size:.9375rem;font-weight:600;color:#111827;overflow-wrap:anywhere}
.appraisal-modal div.grid.rounded-xl.bg-slate-50 > div > p > span.rounded-full{padding:.125rem .625rem;font-size:.75rem}
.appraisal-modal .appraisal-document-info > div > :first-child:not(.year-end-status){font-size:.75rem!important;line-height:1rem!important;font-weight:500!important;letter-spacing:normal!important;text-transform:none!important;color:#64748b!important}
.appraisal-modal .appraisal-document-info > div > p:not(:first-child),.appraisal-modal .appraisal-document-info > div > strong{display:block;font-size:.8125rem!important;line-height:1.25rem!important;font-weight:600!important;overflow-wrap:anywhere}
.dark .appraisal-modal .appraisal-document-info > div > :first-child:not(.year-end-status){color:#94a3b8!important}
.dark .appraisal-modal div.grid.rounded-xl.bg-slate-50{background:transparent;border-color:rgba(255,255,255,.1)}
.dark .appraisal-modal div.grid.rounded-xl.bg-slate-50 > div > span:first-child{color:#9ca3af}
.dark .appraisal-modal div.grid.rounded-xl.bg-slate-50 > div > p{color:#f3f4f6}
/* tab panels: the tab already names the panel, so drop the repeated inner title */
.appraisal-modal section[role="tabpanel"] > h3:first-child{display:none}
/* summary + tabs become ONE card, both halves the same height, hairline between them */
.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50){align-items:stretch!important;gap:0!important;border:1px solid #e5e7eb;border-radius:.75rem;overflow:hidden;background:#fff}
.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div.grid.bg-slate-50{border:0;border-radius:0;align-content:space-evenly;padding:1.25rem 1.5rem}
.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child{display:flex;flex-direction:column;border-top:1px solid #e5e7eb;background:#f9fafb}
.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child > [role="tablist"]{padding:0 .5rem;background:#fff}
.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child > div:last-child{flex:1;margin-top:0;border:0;border-radius:0;background:#fff;border-top:1px solid #e5e7eb}
@media (min-width:1024px){.appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child{border-top:0;border-left:1px solid #e5e7eb}}
.dark .appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50){background:transparent;border-color:rgba(255,255,255,.1)}
.dark .appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child{background:transparent;border-color:rgba(255,255,255,.1)}
.dark .appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child > [role="tablist"],.dark .appraisal-modal div.grid[class~="lg:grid-cols-5"]:not(.bg-slate-50) > div:last-child > div:last-child{background:transparent;border-color:rgba(255,255,255,.1)}
.ap-swal .ap-swal-icon.swal2-warning{border-color:#fde68a;color:#d97706}
.ap-swal .ap-swal-actions-2{gap:.5rem}
.ap-swal .ap-swal-cancel{min-width:6rem;height:2.5rem;padding:0 1.25rem;border:1px solid #d1d5db;border-radius:.5rem;background:#fff;color:#374151;font-size:.875rem;font-weight:600;cursor:pointer;transition:background-color .15s}
.ap-swal .ap-swal-cancel:hover{background:#f3f4f6}
.dark .ap-swal .ap-swal-cancel{background:transparent;border-color:rgba(255,255,255,.2);color:#e5e7eb}
</style>
