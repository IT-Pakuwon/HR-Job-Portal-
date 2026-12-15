{{-- Create / Edit / Detail popups of the meeting calendar. Sits on top of x-it-modal-skin (.itm). --}}
<style>
    .itm.mtf .itm-dialog { border-radius: 1.25rem; overflow: hidden; }
    .mtf-scroll { overflow-y: auto; }
    .itm.mtf .itm-head { position: sticky; top: 0; z-index: 5; }
    .itm.mtf .itm-head::before { border-radius: .875rem; }
    .itm.mtf .mtf-foot { position: sticky; bottom: 0; z-index: 5; display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .875rem 1.5rem; }

    /* form: one icon per group, fields beside it */
    .mtf-body { display: flex; flex-direction: column; gap: 1.5rem; padding: 1.25rem 1.5rem 1.5rem; }
    .mtf-row { display: grid; grid-template-columns: 2.25rem minmax(0, 1fr); gap: .875rem; }
    .mtf-fields { display: flex; flex-direction: column; gap: .875rem; min-width: 0; }
    .mtf-ico { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: .75rem; background: color-mix(in srgb, var(--color-sky-600) 10%, #fff); color: var(--color-sky-600); font-size: .875rem; }
    .mtf-row > .mtf-ico { margin-top: 1.375rem; }
    .mtf-cols { display: grid; grid-template-columns: minmax(0, 1fr); gap: .875rem; }
    @media (min-width: 640px) { .mtf-cols { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mtf label { display: block; margin-bottom: .3rem; }
    .itm.mtf textarea#descr { min-height: 5.5rem; }

    /* date fields are picker buttons, not locked fields */
    .itm.mtf input#start_datetime, .itm.mtf input#end_datetime { cursor: pointer; background-color: #fff !important; color: #1f2937 !important; font-weight: 600; font-variant-numeric: tabular-nums; }
    .mtf-when { display: inline-flex; align-self: flex-start; margin-top: -.25rem; padding: .2rem .75rem; border-radius: 999px; background: #f3f4f6; font-size: .6875rem; font-weight: 600; color: #6b7280; }
    .mtf-when:empty { display: none; }

    /* external participant switch */
    .mtf label.mtf-switch { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin: 0; padding: .75rem 1rem; border: 1px solid #eef0f3; border-radius: .875rem; cursor: pointer; }
    .mtf-switch b { display: block; font-size: .8125rem; color: #1f2937; }
    .mtf-switch small { display: block; font-size: .6875rem; color: #9ca3af; }
    .mtf input#is_external_participant { -webkit-appearance: none; appearance: none; position: relative; flex-shrink: 0; width: 2.5rem; height: 1.375rem; border: 0; border-radius: 999px; background: #d1d5db none; cursor: pointer; transition: background-color .15s; }
    .mtf input#is_external_participant:focus { outline: none; box-shadow: none; }
    .mtf input#is_external_participant:focus-visible { outline: 2px solid var(--color-sky-600); outline-offset: 2px; }
    .mtf input#is_external_participant::after { content: ''; position: absolute; top: 3px; left: 3px; width: 1rem; height: 1rem; border-radius: 999px; background: #fff; transition: transform .15s; }
    .mtf input#is_external_participant:checked { background-color: var(--color-sky-600); }
    .mtf input#is_external_participant:checked::after { transform: translateX(1.125rem); }
    .mtf-add { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .875rem; border: 1px dashed var(--color-sky-400); border-radius: 999px; font-size: .75rem; font-weight: 700; color: var(--color-sky-700); }
    .mtf-add:hover { background: var(--color-sky-50); }

    /* detail: one card headed by the room colour */
    .mtd-hero { flex-shrink: 0; padding: 1rem 1.5rem 1.25rem; background: color-mix(in srgb, var(--mc, var(--color-sky-600)) 11%, #fff); border-top: 5px solid var(--mc, var(--color-sky-600)); }
    .mtd-top { display: flex; align-items: center; gap: .4rem; margin-bottom: .875rem; }
    .mtd-chip { padding: .15rem .65rem; border-radius: 999px; background: #fff; font-size: .625rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
    .mtd-chip:empty { display: none; }
    .mtd-chip.ok { color: #059669; }
    .mtd-chip.bad { color: #dc2626; }
    .mtd-close { margin-left: auto; width: 2rem; height: 2rem; border-radius: 999px; background: #fff; color: #64748b; }
    .mtd-close:hover { color: #111827; }
    .mtd-hero h3 { font-size: 1.25rem; line-height: 1.35; font-weight: 800; letter-spacing: -.02em; color: #111827; overflow-wrap: anywhere; }
    .mtd-time { margin-top: .5rem; font-size: 2rem; line-height: 1.15; font-weight: 800; letter-spacing: -.035em; color: color-mix(in srgb, var(--mc, var(--color-sky-600)) 65%, #0f172a); font-variant-numeric: tabular-nums; }
    .mtd-date { font-size: .75rem; font-weight: 600; color: #6b7280; }

    .mtd-body { flex: 1; min-height: 0; display: flex; flex-direction: column; gap: 1.25rem; padding: 1.25rem 1.5rem; }
    .mtd-body small { display: block; font-size: .625rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9ca3af; }

    .mtd-join { flex-shrink: 0; display: flex; flex-direction: column; gap: .75rem; padding: .875rem 1rem; border: 1px solid #dbeafe; border-radius: 1rem; background: #f5f9ff; }
    .mtd-join.hidden { display: none; }
    .mtd-join-head { display: flex; align-items: center; gap: .75rem; }
    .mtd-join-ico { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: .75rem; background: #2563eb; color: #fff; font-size: .875rem; }
    .mtd-join-title { flex: 1; min-width: 0; font-size: .875rem; font-weight: 700; color: #1f2937; }
    .mtd-join.zoom { border-color: #e0e7ff; }
    .mtd-codes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; padding-top: .75rem; border-top: 1px dashed #cbd5e1; }
    .mtd-codes.hidden { display: none; }
    .mtd-codes p { font-family: ui-monospace, monospace; font-size: .9375rem; font-weight: 700; color: #111827; user-select: all; }
    .mtd-join-actions { display: flex; flex-wrap: wrap; gap: .5rem; }

    .mtd-rows { display: flex; flex-wrap: wrap; gap: 1rem 2rem; }
    .mtd-row { display: flex; align-items: center; gap: .75rem; min-width: 12rem; flex: 1; }
    .mtd-row.hidden { display: none; }
    .mtd-row > i { width: 1.125rem; text-align: center; color: var(--mc, var(--color-sky-600)); }
    .mtd-value { font-size: .875rem; font-weight: 600; color: #1f2937; overflow-wrap: anywhere; }

    .mtd-section { padding-top: 1rem; border-top: 1px solid #f1f5f9; }
    .mtd-section-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
    .mtd-people:empty::after { content: 'No one invited by email'; font-size: .75rem; color: #9ca3af; }
    #view_descr { white-space: pre-line; overflow-wrap: anywhere; font-size: .8125rem; line-height: 1.65; color: #374151; }

    .mtd-foot { flex-shrink: 0; display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .875rem 1.5rem; border-top: 1px solid #f1f5f9; }
    .mtd-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 2.25rem; padding: 0 1rem; border: 1px solid #e5e7eb; border-radius: 999px; background: #fff; font-size: .8125rem; font-weight: 700; color: #374151; transition: background-color .15s, border-color .15s, color .15s; }
    .mtd-btn:hover { border-color: #cbd5e1; background: #f9fafb; }
    .mtd-btn.solid { border-color: var(--color-sky-600); background: var(--color-sky-600); color: #fff; }
    .mtd-btn.solid:hover { border-color: var(--color-sky-700); background: var(--color-sky-700); }
    .mtd-btn.danger { border-color: transparent; background: transparent; color: #dc2626; }
    .mtd-btn.danger:hover { background: #fef2f2; }
    .mtd-btn.hidden { display: none; }

    /* participants */
    .mtf-person { display: flex; align-items: center; gap: .75rem; padding: .4rem 0; }
    .mtf-person-av { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 999px; background: color-mix(in srgb, var(--color-sky-600) 12%, #fff); color: var(--color-sky-700); font-size: .75rem; font-weight: 800; }
    .mtf-person-text { flex: 1; min-width: 0; }
    .mtf-person-text b, .mtf-person-text span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mtf-person-text b { font-size: .8125rem; color: #1f2937; }
    .mtf-person-text span { font-size: .6875rem; color: #6b7280; }
    .mtf-tag { flex-shrink: 0; padding: .1rem .5rem; border-radius: 999px; background: #eef2f6; font-size: .625rem; font-weight: 700; color: #64748b; }
    .mtf-tag.ext { background: #fff7ed; color: #c2410c; }

    .dark .mtf-ico, .dark .mtf-person-av { background: color-mix(in srgb, var(--color-sky-600) 22%, transparent); color: var(--color-sky-200); }
    .dark .mtf label.mtf-switch { border-color: rgba(255, 255, 255, .1); }
    .dark .mtf-switch b, .dark .mtf-person-text b, .dark .mtd-hero h3, .dark .mtd-value, .dark .mtd-join-title, .dark .mtd-codes p { color: #f3f4f6; }
    .dark .mtd-hero { background: color-mix(in srgb, var(--mc, var(--color-sky-600)) 22%, #111827); }
    .dark .mtd-time { color: #fff; }
    .dark .mtd-chip, .dark .mtd-close { background: rgba(0, 0, 0, .3); color: #e5e7eb; }
    .dark .mtd-join { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .1); }
    .dark .mtd-section, .dark .mtd-foot, .dark .mtd-codes { border-color: rgba(255, 255, 255, .08); }
    .dark #view_descr { color: #d1d5db; }
    .dark .mtd-btn { background: #1f2937; border-color: #4b5563; color: #e5e7eb; }
    .dark .mtd-btn.solid { background: var(--color-sky-600); border-color: var(--color-sky-600); color: #fff; }
    .dark .mtd-btn.danger { background: transparent; border-color: transparent; color: #f87171; }
    .dark .mtf-when, .dark .mtf-tag { background: rgba(255, 255, 255, .05); }
    .dark .itm.mtf input#start_datetime, .dark .itm.mtf input#end_datetime { background-color: #111827 !important; color: #f3f4f6 !important; }
    /* external guests: one card each, three fields sharing one frame */
    .mtf-guests { display: flex; flex-direction: column; gap: .5rem; counter-reset: guest; }
    .mtf-guests:empty { display: none; }
    .mtf-guest { display: flex; align-items: center; gap: .625rem; counter-increment: guest; }
    .mtf-guest-no { flex-shrink: 0; display: flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 999px; background: color-mix(in srgb, var(--color-sky-600) 12%, #fff); color: var(--color-sky-700); font-size: .6875rem; font-weight: 800; }
    .mtf-guest-no::before { content: counter(guest); }
    .mtf-guest-fields { flex: 1; min-width: 0; display: grid; grid-template-columns: minmax(0, 1fr); overflow: hidden; border: 1px solid #e5e7eb; border-radius: .875rem; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .mtf-guest-fields:focus-within { border-color: var(--color-sky-600); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-sky-600) 14%, transparent); }
    .itm.mtf .mtf-guest-fields input { width: 100%; min-width: 0; height: 2.5rem; padding: 0 .75rem; border: 0 !important; border-radius: 0; background: transparent; box-shadow: none !important; font-size: .8125rem; }
    .itm.mtf .mtf-guest-fields input + input { border-top: 1px solid #f1f5f9 !important; }
    .itm.mtf .mtf-guest-fields input:focus { background: color-mix(in srgb, var(--color-sky-600) 4%, #fff); }
    @media (min-width: 640px) {
        .mtf-guest-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr) minmax(0, 1fr); }
        .itm.mtf .mtf-guest-fields input + input { border-top: 0 !important; border-left: 1px solid #f1f5f9 !important; }
    }
    .mtf-guest-remove { flex-shrink: 0; width: 2rem; height: 2rem; border-radius: 999px; color: #9ca3af; transition: background-color .15s, color .15s; }
    .mtf-guest-remove:hover { background: #fef2f2; color: #ef4444; }
    .dark .mtf-guest-fields { background: #111827; border-color: #4b5563; }
    .dark .itm.mtf .mtf-guest-fields input + input { border-color: rgba(255, 255, 255, .08) !important; }

    /* Teams / Zoom page: link block and the inline edit forms */
    #link_status_badge span { border-radius: 999px; font-weight: 800; }
    .mtd-stack { display: flex; flex-direction: column; gap: .75rem; }
    .mtd-pre { max-height: 14rem; overflow: auto; white-space: pre-wrap; padding: .75rem; border: 1px solid #e5e7eb; border-radius: .75rem; background: #fff; font-size: .75rem; }
    #view_teams .mtd-note, #view_teams > .text-sm { font-size: .8125rem; color: #9ca3af; }
    .mtd-action { flex-shrink: 0; }
    .mtd-action:empty { display: none; }
    .mtd-form { display: flex; flex-direction: column; gap: .875rem; padding: 1rem; border: 1px solid #eef0f3; border-radius: 1rem; }
    .mtd-form-actions { display: flex; justify-content: flex-end; gap: .5rem; }
    #view_desc { overflow-wrap: anywhere; font-size: .8125rem; line-height: 1.65; color: #374151; }
    .dark .mtd-form { border-color: rgba(255, 255, 255, .08); }
    .dark .mtd-pre { background: #111827; border-color: #4b5563; }
    .dark #view_desc { color: #d1d5db; }
</style>
