{{-- Right-drawer content of the header email icon. Included by components/app/document-notifications, so it
     shares that component's Alpine scope (mailOpen, mailItems, mailboxConnected, markRead, timeAgo). Solid colours only. --}}
<div class="flex min-h-0 flex-1 flex-col">

    <div class="shrink-0 border-b border-gray-100 px-5 pb-4 pt-5 dark:border-white/[0.06]">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">Emails</p>
                <p x-text="!mailboxConnected ? 'Not connected' : (mailItems.length ? `${mailItems.length} unread` : 'Nothing new')"
                    class="mt-0.5 text-xs text-gray-400 dark:text-gray-500"></p>
            </div>
            <button @click="mailOpen = false" title="Close (Esc)"
                class="-mr-1 flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-900 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <ul class="no-scrollbar min-h-0 flex-1 overflow-y-auto bg-gray-50 px-3 pb-4 dark:bg-black/20">

        <template x-if="!mailboxConnected">
            <li class="flex flex-col items-center px-6 py-24 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm ring-1 ring-gray-900/5 dark:bg-white/5 dark:text-blue-400 dark:ring-white/10">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
                <p class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">Connect your Email</p>
                <p class="mt-1 text-xs text-gray-400">Link your inbox to read and send mail here.</p>
                <a href="{{ route('mailbox.settings') }}" @click="mailOpen = false"
                    class="mt-4 inline-flex h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white transition hover:bg-blue-500">
                    Connect now
                </a>
            </li>
        </template>

        <template x-if="mailboxConnected && mailItems.length === 0">
            <li class="flex flex-col items-center px-6 py-24 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm ring-1 ring-gray-900/5 dark:bg-white/5 dark:text-blue-400 dark:ring-white/10">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <p class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">Inbox zero</p>
                <p class="mt-1 text-xs text-gray-400">No unread emails.</p>
            </li>
        </template>

        <template x-for="item in mailItems" :key="item.key">
            <li class="pt-2">
                <a :href="item.href || `${item.url}/${item.hid}`"
                    @click="markRead(item); mailOpen = false"
                    class="group flex gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-900/5 transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:ring-blue-500/30 dark:bg-white/[0.04] dark:ring-white/10 dark:hover:bg-white/[0.07]">

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30">
                        <svg class="h-5 w-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span x-text="item.label"
                                class="min-w-0 truncate rounded-full bg-blue-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"></span>
                            <span x-text="timeAgo(item.updated_at)" class="ml-auto shrink-0 text-[0.6875rem] text-gray-400 dark:text-gray-500"></span>
                        </div>
                        <p x-text="item.docid" class="mt-2 wrap-break-word text-sm font-semibold leading-snug text-gray-900 dark:text-white"></p>
                        <p x-text="item.message" class="mt-1 line-clamp-3 wrap-break-word text-[0.8125rem] leading-relaxed text-gray-600 dark:text-gray-300"></p>
                        <p x-show="item.by" class="mt-2 text-[0.6875rem] text-gray-400 dark:text-gray-500">
                            by <span x-text="item.by" class="font-medium text-gray-500 dark:text-gray-400"></span>
                        </p>
                    </div>
                </a>
            </li>
        </template>
    </ul>
</div>
