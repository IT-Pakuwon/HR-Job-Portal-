{{-- Right-drawer content of the header bell. Included by components/app/document-notifications, so it
     shares that component's Alpine scope (open, otherItems, markRead, timeAgo). Solid colours only. --}}
<div x-data="notifDrawer()" class="flex min-h-0 flex-1 flex-col">

    <div class="shrink-0 border-b border-gray-100 px-5 pb-4 pt-5 dark:border-white/[0.06]">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">Notifications</p>
                <p x-text="otherItems.length ? `${otherItems.length} waiting for you` : 'Nothing new'"
                    class="mt-0.5 text-xs text-gray-400 dark:text-gray-500"></p>
            </div>
            <button @click="open = false" title="Close (Esc)"
                class="-mr-1 flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-900 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mt-4 flex gap-1 rounded-xl bg-gray-100 p-1 dark:bg-white/5" role="tablist">
            <template x-for="option in tabs" :key="option.key">
                <button type="button" role="tab" @click="tab = option.key" :aria-selected="tab === option.key"
                    :class="tab === option.key
                        ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white'
                        : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="flex h-8 flex-1 items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition">
                    <span x-text="option.label"></span>
                    <span x-show="inTab(otherItems, option.key).length" x-text="inTab(otherItems, option.key).length"
                        :class="tab === option.key ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-500 dark:bg-white/10 dark:text-gray-300'"
                        class="flex h-4.5 min-w-4.5 items-center justify-center rounded-full px-1 text-[0.625rem] font-bold tabular-nums"></span>
                </button>
            </template>
        </div>
    </div>

    <ul class="no-scrollbar min-h-0 flex-1 overflow-y-auto bg-gray-50 px-3 pb-4 dark:bg-black/20">

        <template x-if="inTab(otherItems, tab).length === 0">
            <li class="flex flex-col items-center px-6 py-24 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm ring-1 ring-gray-900/5 dark:bg-white/5 dark:text-blue-400 dark:ring-white/10">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <p class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">You are all caught up</p>
                <p class="mt-1 text-xs text-gray-400">New notifications will appear here.</p>
            </li>
        </template>

        <template x-for="(item, index) in inTab(otherItems, tab)" :key="item.key">
            <li class="pt-2">
                {{-- Section label where the day group changes (the list is newest first) --}}
                <p x-show="index === 0 || dayGroup(item) !== dayGroup(inTab(otherItems, tab)[index - 1])"
                    x-text="dayGroup(item)" class="px-2 pb-2 pt-2 text-xs font-semibold text-gray-400 dark:text-gray-500"></p>

                <a :href="item.href || `${item.url}/${item.hid}`"
                    @click="markRead(item); open = false"
                    class="group flex gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-900/5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:ring-blue-500/30 dark:bg-white/[0.04] dark:ring-white/10 dark:hover:bg-white/[0.07]">

                    {{-- A comment shows who wrote it, with the status as a badge; anything else its status icon --}}
                    <div class="relative h-10 w-10 shrink-0">
                        <span x-show="item.comment" x-text="initials(item.by)"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white"></span>
                        <span x-show="item.comment" :class="docNotifStatusCfg(item.status).bar"
                            class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full text-white ring-2 ring-white dark:ring-gray-900">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" :d="iconPath(item)"/>
                            </svg>
                        </span>
                        <span x-show="!item.comment" :class="docNotifStatusCfg(item.status).iconBg"
                            class="flex h-10 w-10 items-center justify-center rounded-full">
                            <svg :class="docNotifStatusCfg(item.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" :d="iconPath(item)"/>
                            </svg>
                        </span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span x-text="item.label" :class="docNotifStatusCfg(item.status).badge"
                                class="min-w-0 truncate rounded-full px-2 py-0.5 text-[0.6875rem] font-semibold"></span>
                            <span x-text="timeAgo(item.updated_at)" class="ml-auto shrink-0 text-[0.6875rem] text-gray-400 dark:text-gray-500"></span>
                        </div>

                        {{-- Subject (the document number when there is none) --}}
                        <p x-text="item.subject || item.docid" class="mt-2 wrap-break-word text-sm font-semibold leading-snug text-gray-900 dark:text-white"></p>
                        <p x-show="item.subject || item.type" class="mt-0.5 wrap-break-word text-xs text-gray-400 dark:text-gray-500">
                            <span x-show="item.subject" x-text="item.docid" class="font-medium text-blue-600 dark:text-blue-400"></span>
                            <span x-show="item.subject && item.type" class="px-1">&middot;</span>
                            <span x-text="item.type || ''"></span>
                        </p>

                        <p x-show="!item.comment" x-text="item.message" class="mt-2 line-clamp-3 wrap-break-word text-[0.8125rem] leading-relaxed text-gray-600 dark:text-gray-300"></p>
                        <template x-if="item.comment">
                            <p x-text="item.comment" class="mt-2 line-clamp-4 whitespace-pre-wrap wrap-break-word rounded-2xl rounded-tl-md bg-gray-100 px-3 py-2 text-[0.8125rem] leading-relaxed text-gray-700 dark:bg-white/[0.06] dark:text-gray-200"></p>
                        </template>

                        {{-- Details as icon + value; the label shows on hover. Without details: company and sender --}}
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <template x-for="row in metaRows(item)" :key="row.label">
                                <span :title="row.label" class="inline-flex min-w-0 max-w-full items-center gap-1.5 rounded-full bg-gray-50 px-2.5 py-1 text-[0.6875rem] font-medium text-gray-500 ring-1 ring-inset ring-gray-200/70 dark:bg-white/[0.04] dark:text-gray-400 dark:ring-white/10">
                                    <svg class="h-3 w-3 shrink-0 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="metaIcon(row.label)"/>
                                    </svg>
                                    <span x-text="row.value" class="truncate"></span>
                                </span>
                            </template>
                        </div>
                    </div>
                </a>
            </li>
        </template>
    </ul>
</div>

<script>
function notifDrawer() {
    // One outline icon per status category of docNotifStatusCfg()
    const icons = {
        edit:         'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        reject:       'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        cancel:       'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        hold:         'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        info:         'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        comment:      'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        process:      'M13 10V3L4 14h7v7l9-11h-7z',
        success:      'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        warn:         'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        bast_approve: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        mention:      'M16 12a4 4 0 11-8 0 4 4 0 018 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-4.5 7.79',
        training:     'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12.083 12.083 0 0121 12.5c0 2.485-4.03 4.5-9 4.5s-9-2.015-9-4.5c0-.83.264-1.607.836-2.42L12 14z',
        default:      'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    };

    // One per detail row of App\Services\NotificationDetails (plus the sender fallback)
    const metaIcons = {
        'Company':    'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'Department': 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'Unit':       'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
        'Requester':  'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'By':         'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'Doc date':   'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    };

    return {
        tab: 'all',
        tabs: [
            { key: 'all', label: 'All' },
            { key: 'comments', label: 'Comments' },
            { key: 'updates', label: 'Updates' },
        ],
        // Comments and mentions are the items carrying a message someone wrote
        inTab(items, tab) {
            if (tab === 'all') return items;
            return items.filter(item => !!item.comment === (tab === 'comments'));
        },
        initials(name) {
            return String(name || '?').trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase();
        },
        iconPath(item) {
            return icons[docNotifStatusCfg(item.status).cat] || icons.default;
        },
        metaIcon(label) {
            return metaIcons[label] || icons.default;
        },
        metaRows(item) {
            const rows = item.details?.length ? [...item.details] : (item.cpnyid ? [{ label: 'Company', value: item.cpnyid }] : []);
            // "By" is whoever acted (approver, commenter); skip it when it only repeats the requester
            if (item.by && !rows.some(row => row.value === item.by)) rows.push({ label: 'By', value: item.by });
            return rows;
        },
        dayGroup(item) {
            const date = new Date(item.updated_at);
            if (date.toDateString() === new Date().toDateString()) return 'Today';
            return date > new Date() ? 'Upcoming' : 'Earlier';
        },
    };
}
</script>
