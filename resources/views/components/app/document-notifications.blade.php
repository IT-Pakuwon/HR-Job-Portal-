@php
    $mailboxConnected = auth()->check()
        ? \App\Models\MailboxAccount::where('username', auth()->user()->username)->where('status', true)->exists()
        : false;
    // Site-wide kill switch: an admin can deactivate the MAILBOX sys_menu row
    // (independent of any one user's MAILACCESS grant) to pull the feature
    // entirely — the header icon should disappear right along with the
    // sidebar link, not just stop linking anywhere useful.
    // Mailbox is only offered to the JKT group company.
    $mailboxMenuActive = auth()->check()
        && strtoupper(trim((string) auth()->user()->group_cpny_id)) === 'JKT'
        && \App\Models\SysMenu::where('menu_id', 'MAILBOX')->where('status', 'A')->exists();
    // Profile setting: the bell list drops down under the bell, or slides in as a drawer from the right.
    $notifFromRight = auth()->user()?->notifPanel() === 'right';
@endphp
<div x-data="docNotifications({{ \Illuminate\Support\Js::from($mailboxConnected) }})" x-init="init()" class="flex items-center gap-1 sm:gap-3">

  <div class="relative">

    {{-- Bell Button --}}
    <button
        @click.prevent="open = !open; if (open) load()"
        class="relative flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors"
        :class="{ 'bg-gray-100 dark:bg-gray-700': open }"
        title="Document Notifications">

        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        {{-- Badge --}}
        <span x-show="otherItems.length > 0" x-text="otherItems.length > 9 ? '9+' : otherItems.length"
            class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-sky-500 px-1 text-[0.625rem] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-800">
        </span>
    </button>

    @if ($notifFromRight)
        {{-- Backdrop (clicking it counts as "outside" the drawer, which closes it) --}}
        <div x-show="open" x-transition.opacity class="fixed inset-0 z-[60] bg-gray-900/30 backdrop-blur-[2px]" style="display: none;"></div>
    @else
        {{-- Mobile only: dim backdrop behind the centered panel --}}
        <div x-show="open" x-transition.opacity class="fixed inset-0 z-[60] bg-gray-900/30 sm:hidden" style="display: none;"></div>
    @endif

    {{-- Dropdown, or right drawer --}}
    <div x-show="open" @click.outside="open = false" @keydown.escape.window="open = false"
        @if ($notifFromRight)
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-[110%]"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-[110%]"
            class="fixed right-0 top-0 z-[70] flex h-[100dvh] w-[28rem] max-w-full flex-col overflow-hidden bg-white shadow-2xl dark:bg-gray-900 sm:right-3 sm:top-3 sm:h-[calc(100dvh-1.5rem)] sm:rounded-3xl sm:ring-1 sm:ring-gray-900/10 sm:dark:ring-white/10"
        @else
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
            class="fixed inset-0 z-[70] flex h-[100dvh] w-full origin-center flex-col overflow-hidden rounded-none border-0 border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800 sm:absolute sm:inset-auto sm:right-0 sm:z-50 sm:mt-2 sm:block sm:rounded-2xl sm:border sm:h-auto sm:w-96 sm:max-w-[calc(100vw-1rem)] sm:origin-top-right"
        @endif
        style="display: none;">

        {{-- Header --}}
        @if ($notifFromRight)
            @include('components.app.partials.notification-drawer')
        @else
            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-700">
                <div class="flex items-center gap-2">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 dark:bg-violet-900/30">
                        <svg class="h-4 w-4 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Notifications</span>
                    <span x-show="otherItems.length > 0" x-text="otherItems.length"
                        class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-600 dark:bg-red-900/30 dark:text-red-400">
                    </span>
                </div>
                <button @click="open = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200 transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

        {{-- List --}}
        <ul class="min-h-0 flex-1 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/50 sm:max-h-[420px] sm:flex-none">

            <template x-if="otherItems.length === 0">
                <li class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <svg class="h-10 w-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">All clear!</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">No alerts right now.</p>
                </li>
            </template>

            <template x-for="item in otherItems" :key="item.key">
                <li>
                    <a :href="item.href || `${item.url}/${item.hid}`"
                        @click="markRead(item); open = false"
                        class="group flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors">

                        {{-- Status Icon --}}
                        <div class="mt-0.5 shrink-0">
                            <div :class="[docNotifStatusCfg(item.status).iconBg, 'flex h-8 w-8 items-center justify-center rounded-full']">
                                {{-- Revised (D / ITR_D) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'edit'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </template>
                                {{-- Rejected (R) --}}
                                <template x-if="item.status === 'R'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </template>
                                {{-- H: On Hold / TKT_PENDING --}}
                                <template x-if="item.status === 'H' || docNotifStatusCfg(item.status).cat === 'hold'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </template>
                                {{-- Ticket RESPONSE / ITR In Progress: chat icon (blue) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'info'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                </template>
                                {{-- Ticket PROCESS: cog icon (indigo) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'process'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </template>
                                {{-- Completed / Finished: check-circle (green) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'success'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </template>
                                {{-- REOPEN / ITR Waiting Approval / ACR Processing: refresh (amber) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'warn'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                </template>
                                {{-- CANCEL: X circle (red) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'cancel'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </template>
                                {{-- BAST Approval Level 1: clipboard-check (teal) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'bast_approve'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                    </svg>
                                </template>
                                {{-- Comment mention: at-sign (violet) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'mention'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 11-8 0 4 4 0 018 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-4.5 7.79"/>
                                    </svg>
                                </template>
                                {{-- New comment: chat bubble (sky) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'comment'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                </template>
                                {{-- New email: envelope (blue) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'mail'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </template>
                                {{-- New training published: graduation cap (emerald) --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'training'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12.083 12.083 0 0121 12.5c0 2.485-4.03 4.5-9 4.5s-9-2.015-9-4.5c0-.83.264-1.607.836-2.42L12 14z"/>
                                    </svg>
                                </template>
                                {{-- Any status without its own icon: document icon, so no row is left blank --}}
                                <template x-if="docNotifStatusCfg(item.status).cat === 'default'">
                                    <svg :class="docNotifStatusCfg(item.status).iconText" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </template>
                            </div>
                        </div>

                        {{-- Content --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span x-text="item.docid" class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100"></span>
                                <span x-text="item.label"
                                    :class="docNotifStatusCfg(item.status).badge"
                                    class="shrink-0 rounded-full px-2 py-0.5 text-[0.625rem] font-bold uppercase tracking-wide">
                                </span>
                            </div>
                            <template x-if="!item.comment">
                                <p x-text="item.message" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed"></p>
                            </template>
                            <template x-if="item.comment">
                                <p x-text="'“' + item.comment + '”'" class="mt-1 whitespace-pre-wrap wrap-break-word rounded-md bg-gray-50 px-2 py-1 text-[0.6875rem] italic text-gray-500 dark:bg-gray-700/40 dark:text-gray-400"></p>
                            </template>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[0.6875rem] text-gray-400 dark:text-gray-500">
                                <template x-if="item.cpnyid">
                                    <span x-text="item.cpnyid"
                                        class="inline-flex items-center rounded bg-gray-100 px-1.5 py-0.5 font-semibold tracking-wide text-gray-500 dark:bg-gray-700/60 dark:text-gray-400">
                                    </span>
                                </template>
                                <template x-if="item.by">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span x-show="item.cpnyid" class="text-gray-300 dark:text-gray-600">·</span>
                                        <span>by <span x-text="item.by" class="font-medium text-gray-500 dark:text-gray-400"></span></span>
                                    </span>
                                </template>
                                <template x-if="item.updated_at">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span x-show="item.cpnyid || item.by" class="text-gray-300 dark:text-gray-600">·</span>
                                        <span x-text="timeAgo(item.updated_at)"></span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        {{-- Arrow --}}
                        <svg class="mt-1 h-4 w-4 shrink-0 text-gray-300 group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </li>
            </template>
        </ul>

        {{-- Footer --}}
        <div x-show="otherItems.length > 0" class="border-t border-gray-100 bg-gray-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800/50">
            <p class="text-center text-xs text-gray-400 dark:text-gray-500">
                Refreshes automatically every 30 seconds
            </p>
        </div>
        @endif

    </div>

  </div>

  @if($mailboxMenuActive)
  <div class="relative">

    {{-- Email Button --}}
    <button
        @click.prevent="mailOpen = !mailOpen; if (mailOpen) load()"
        class="relative flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors"
        :class="{ 'bg-gray-100 dark:bg-gray-700': mailOpen }"
        :title="mailboxConnected ? 'Email Notifications' : 'Connect your Email'">

        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
        </svg>

        {{-- Badge --}}
        <span x-show="mailItems.length > 0" x-text="mailItems.length > 9 ? '9+' : mailItems.length"
            class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-sky-500 px-1 text-[0.625rem] font-bold leading-none text-white ring-2 ring-white dark:ring-gray-800">
        </span>
    </button>

    @if ($notifFromRight)
        {{-- Backdrop (clicking it counts as "outside" the drawer, which closes it) --}}
        <div x-show="mailOpen" x-transition.opacity class="fixed inset-0 z-[60] bg-gray-900/30 backdrop-blur-[2px]" style="display: none;"></div>
    @endif

    {{-- Email Dropdown, or right drawer (same Profile setting as the bell) --}}
    <div x-show="mailOpen" @click.outside="mailOpen = false" @keydown.escape.window="mailOpen = false"
        @if ($notifFromRight)
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-[110%]"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-[110%]"
            class="fixed right-0 top-0 z-[70] flex h-[100dvh] w-[28rem] max-w-full flex-col overflow-hidden bg-white shadow-2xl dark:bg-gray-900 sm:right-3 sm:top-3 sm:h-[calc(100dvh-1.5rem)] sm:rounded-3xl sm:ring-1 sm:ring-gray-900/10 sm:dark:ring-white/10"
        @else
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
            class="absolute right-0 z-50 mt-2 w-96 max-w-[calc(100vw-1rem)] origin-top-right overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800"
        @endif
        style="display: none;">

        @if ($notifFromRight)
            @include('components.app.partials.mail-drawer')
        @else
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-700">
            <div class="flex items-center gap-2">
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 dark:bg-blue-900/30">
                    <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">Emails</span>
                <span x-show="mailItems.length > 0" x-text="mailItems.length"
                    class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                </span>
            </div>
            <button @click="mailOpen = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200 transition-colors">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- List --}}
        <ul class="max-h-[420px] overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/50">

            <template x-if="!mailboxConnected">
                <li class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <svg class="h-10 w-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Connect your Email</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">Link your inbox to read and send mail here.</p>
                    <a href="{{ route('mailbox.settings') }}" @click="mailOpen = false"
                        class="mt-2 inline-flex h-8 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white transition hover:bg-blue-500">
                        Connect now
                    </a>
                </li>
            </template>

            <template x-if="mailboxConnected && mailItems.length === 0">
                <li class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <svg class="h-10 w-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Inbox zero!</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">No unread emails.</p>
                </li>
            </template>

            <template x-for="item in mailItems" :key="item.key">
                <li>
                    <a :href="item.href || `${item.url}/${item.hid}`"
                        @click="markRead(item); mailOpen = false"
                        class="group flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors">

                        {{-- Email icon --}}
                        <div class="mt-0.5 shrink-0">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30">
                                <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Content --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span x-text="item.docid" class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100"></span>
                                <span x-text="item.label"
                                    class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-[0.625rem] font-bold uppercase tracking-wide text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                </span>
                            </div>
                            <p x-text="item.message" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed"></p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[0.6875rem] text-gray-400 dark:text-gray-500">
                                <template x-if="item.by">
                                    <span>by <span x-text="item.by" class="font-medium text-gray-500 dark:text-gray-400"></span></span>
                                </template>
                                <template x-if="item.updated_at">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span x-show="item.by" class="text-gray-300 dark:text-gray-600">·</span>
                                        <span x-text="timeAgo(item.updated_at)"></span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        {{-- Arrow --}}
                        <svg class="mt-1 h-4 w-4 shrink-0 text-gray-300 group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </li>
            </template>
        </ul>

        {{-- Footer --}}
        <div x-show="mailItems.length > 0" class="border-t border-gray-100 bg-gray-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800/50">
            <p class="text-center text-xs text-gray-400 dark:text-gray-500">
                Refreshes automatically every 30 seconds
            </p>
        </div>
        @endif

  </div>
  @endif

  </div>

    {{-- Toast Popup --}}
    <template x-teleport="body">
        <div x-show="$store.docNotifToast.show" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 scale-95"
            class="fixed top-16 right-4 z-9999 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800"
            style="display: none;">

            {{-- Colored top bar --}}
            <div :class="docNotifStatusCfg($store.docNotifToast.item?.status).bar" class="h-1 w-full"></div>

            <div class="flex items-start gap-3 p-4">
                <div :class="[docNotifStatusCfg($store.docNotifToast.item?.status).iconBg, 'flex h-9 w-9 shrink-0 items-center justify-center rounded-full']">
                    <template x-if="$store.docNotifToast.item?.status === 'D'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </template>
                    <template x-if="$store.docNotifToast.item?.status === 'R'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <template x-if="$store.docNotifToast.item?.status === 'H' || docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'hold'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'info'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </template>
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'process'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </template>
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'success'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'warn'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </template>
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'cancel'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    {{-- BAST Approval Level 1: clipboard-check (teal) --}}
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'bast_approve'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </template>
                    {{-- Comment mention: at-sign (violet) --}}
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'mention'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 11-8 0 4 4 0 018 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-4.5 7.79"/>
                        </svg>
                    </template>
                    {{-- New comment: chat bubble (sky) --}}
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'comment'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </template>
                    {{-- New email: envelope (blue) --}}
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'mail'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </template>
                    {{-- New training published: graduation cap (emerald) --}}
                    <template x-if="docNotifStatusCfg($store.docNotifToast.item?.status).cat === 'training'">
                        <svg :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12.083 12.083 0 0121 12.5c0 2.485-4.03 4.5-9 4.5s-9-2.015-9-4.5c0-.83.264-1.607.836-2.42L12 14z"/>
                        </svg>
                    </template>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between">
                        <span :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText"
                            class="text-xs font-bold uppercase tracking-widest"
                            x-text="($store.docNotifToast.item?.label ?? '') + ' — Notification'"></span>
                        <button @click="$store.docNotifToast.show = false" class="ml-2 shrink-0 rounded p-0.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <p x-text="$store.docNotifToast.item?.docid" class="mt-0.5 text-sm font-semibold text-gray-800 dark:text-gray-100"></p>
                    <template x-if="!$store.docNotifToast.item?.comment">
                        <p x-text="$store.docNotifToast.item?.message" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed"></p>
                    </template>
                    <template x-if="$store.docNotifToast.item?.comment">
                        <p x-text="'“' + $store.docNotifToast.item.comment + '”'" class="mt-1 line-clamp-2 rounded-md bg-gray-50 px-2 py-1 text-[0.6875rem] italic text-gray-500 dark:bg-gray-700/40 dark:text-gray-400"></p>
                    </template>
                    <a :href="$store.docNotifToast.item ? ($store.docNotifToast.item.href || `${$store.docNotifToast.item.url}/${$store.docNotifToast.item.hid}`) : '#'"
                        @click="markRead($store.docNotifToast.item); $store.docNotifToast.show = false"
                        :class="docNotifStatusCfg($store.docNotifToast.item?.status).iconText"
                        class="mt-2 inline-flex items-center gap-1 text-xs font-semibold hover:underline">
                        View document
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </template>

</div>

<script>
// Registered as an Alpine store (not a docNotifications() method) purely so the
// teleported toast popup (<template x-teleport="body"> below) can reach it. Alpine
// resolves plain identifiers in x-teleport'd markup through the *original* template
// element's ancestor scope, and something about this page's bootstrap order was
// intermittently leaving that ancestor scope unresolved — "toast/statusCfg is not
// defined" — even though the same component's non-teleported bindings worked fine.
// $store is a magic property Alpine exposes on every node regardless of DOM
// position, so routing the toast's state (and this pure lookup function) through it
// sidesteps the whole ancestor-scope question instead of chasing the bootstrap race.
document.addEventListener('alpine:init', () => {
    Alpine.store('docNotifToast', { show: false, item: null });
});

// Returns styling config for each status type. Pure function (no `this`), so it's a
// plain global rather than a docNotifications() method — see the store comment above.
// All class strings are full literals so Tailwind v4 includes them.
function docNotifStatusCfg(status) {
    const map = {
        // Document statuses (existing)
        'D': { iconBg: 'bg-amber-100 dark:bg-amber-900/30',   iconText: 'text-amber-600 dark:text-amber-400',   badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',   bar: 'bg-amber-500',  cat: 'edit'    },
        'R': { iconBg: 'bg-red-100 dark:bg-red-900/30',       iconText: 'text-red-600 dark:text-red-400',       badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',           bar: 'bg-red-500',    cat: 'reject'  },
        'H': { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400', bar: 'bg-orange-500', cat: 'hold'    },
        // Ticket statuses
        'TKT_CREATED':    { iconBg: 'bg-violet-100 dark:bg-violet-900/30', iconText: 'text-violet-600 dark:text-violet-400', badge: 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400', bar: 'bg-violet-500', cat: 'info' },
        'TKT_TRANSFER':   { iconBg: 'bg-amber-100 dark:bg-amber-900/30',   iconText: 'text-amber-600 dark:text-amber-400',   badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',     bar: 'bg-amber-500',   cat: 'warn'    },
        'TKT_RESPONSE':   { iconBg: 'bg-blue-100 dark:bg-blue-900/30',     iconText: 'text-blue-600 dark:text-blue-400',     badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',         bar: 'bg-blue-500',    cat: 'info'    },
        'TKT_PROCESS':    { iconBg: 'bg-indigo-100 dark:bg-indigo-900/30', iconText: 'text-indigo-600 dark:text-indigo-400', badge: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400',  bar: 'bg-indigo-500',  cat: 'process' },
        'TKT_PENDING':    { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',  bar: 'bg-orange-500',  cat: 'hold'    },
        'TKT_ENVISION':   { iconBg: 'bg-indigo-100 dark:bg-indigo-900/30', iconText: 'text-indigo-600 dark:text-indigo-400', badge: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400',  bar: 'bg-indigo-500',  cat: 'process' },
        'TKT_ENV_SOLVED': { iconBg: 'bg-teal-100 dark:bg-teal-900/30',     iconText: 'text-teal-600 dark:text-teal-400',     badge: 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400',         bar: 'bg-teal-500',    cat: 'success' },
        'TKT_COMPLETED':  { iconBg: 'bg-green-100 dark:bg-green-900/30',   iconText: 'text-green-600 dark:text-green-400',   badge: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',     bar: 'bg-green-500',   cat: 'success' },
        'TKT_REOPEN':     { iconBg: 'bg-amber-100 dark:bg-amber-900/30',   iconText: 'text-amber-600 dark:text-amber-400',   badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',     bar: 'bg-amber-500',   cat: 'warn'    },
        'TKT_CANCEL':     { iconBg: 'bg-red-100 dark:bg-red-900/30',       iconText: 'text-red-600 dark:text-red-400',       badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',             bar: 'bg-red-500',     cat: 'cancel'  },
        // ITR statuses
        'ITR_I':     { iconBg: 'bg-blue-100 dark:bg-blue-900/30',   iconText: 'text-blue-600 dark:text-blue-400',   badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',     bar: 'bg-blue-500',   cat: 'info'    },
        'ITR_P':     { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500',  cat: 'warn'    },
        'ITR_D':     { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500',  cat: 'edit'    },
        'ITR_C':     { iconBg: 'bg-green-100 dark:bg-green-900/30', iconText: 'text-green-600 dark:text-green-400', badge: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400', bar: 'bg-green-500',  cat: 'success' },
        'ITR_R':     { iconBg: 'bg-red-100 dark:bg-red-900/30',     iconText: 'text-red-600 dark:text-red-400',     badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',         bar: 'bg-red-500',    cat: 'cancel'  },
        'ITR_PIC_W': { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500',  cat: 'warn'    },
        'ITR_PIC_I': { iconBg: 'bg-red-100 dark:bg-red-900/30',     iconText: 'text-red-600 dark:text-red-400',     badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',         bar: 'bg-red-500',    cat: 'cancel'  },
        // Access Request statuses
        'ACC_R': { iconBg: 'bg-red-100 dark:bg-red-900/30',        iconText: 'text-red-600 dark:text-red-400',        badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',               bar: 'bg-red-500',     cat: 'cancel'  },
        'ACC_P': { iconBg: 'bg-amber-100 dark:bg-amber-900/30',    iconText: 'text-amber-600 dark:text-amber-400',    badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',       bar: 'bg-amber-500',   cat: 'warn'    },
        'ACC_C': { iconBg: 'bg-green-100 dark:bg-green-900/30',    iconText: 'text-green-600 dark:text-green-400',    badge: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',       bar: 'bg-green-500',   cat: 'success' },
        'ACC_F': { iconBg: 'bg-emerald-100 dark:bg-emerald-900/30', iconText: 'text-emerald-600 dark:text-emerald-400', badge: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400', bar: 'bg-emerald-500', cat: 'success' },
        // BAST statuses
        'BAST_JOB':   { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400', bar: 'bg-orange-500', cat: 'hold'    },
        'BAST_APRV1': { iconBg: 'bg-teal-100 dark:bg-teal-900/30',    iconText: 'text-teal-600 dark:text-teal-400',    badge: 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400',         bar: 'bg-teal-500',   cat: 'bast_approve' },
        // Comment mentions
        'MENTION':    { iconBg: 'bg-violet-100 dark:bg-violet-900/30', iconText: 'text-violet-600 dark:text-violet-400', badge: 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400', bar: 'bg-violet-500', cat: 'mention' },
        'COMMENT':    { iconBg: 'bg-sky-100 dark:bg-sky-900/30',       iconText: 'text-sky-600 dark:text-sky-400',       badge: 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400',             bar: 'bg-sky-500',    cat: 'comment' },
        'COMMENT_REVISED':  { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500', cat: 'edit' },
        'COMMENT_REJECTED': { iconBg: 'bg-red-100 dark:bg-red-900/30',     iconText: 'text-red-600 dark:text-red-400',     badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',         bar: 'bg-red-500',   cat: 'cancel' },
        // New unread inbox email
        'MAIL':       { iconBg: 'bg-blue-100 dark:bg-blue-900/30',     iconText: 'text-blue-600 dark:text-blue-400',     badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',         bar: 'bg-blue-500',   cat: 'mail' },
        // VPL stock expiry reminders (Voucher/Product batches nearing expired_date)
        'VPL_EXPIRING': { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500', cat: 'warn' },
        // Tenancy Support calendar: ongoing / upcoming event
        'TS_EVENT': { iconBg: 'bg-blue-100 dark:bg-blue-900/30', iconText: 'text-blue-600 dark:text-blue-400', badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', bar: 'bg-blue-500', cat: 'hold' },
        // Fit Out Log: a unit has had no Daily Report for 2 days or more
        'FO_REPORT': { iconBg: 'bg-amber-100 dark:bg-amber-900/30', iconText: 'text-amber-600 dark:text-amber-400', badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', bar: 'bg-amber-500', cat: 'warn' },
        // Operation Non Teknik Action Plan: planned date due soon / overdue
        'AP_DUE': { iconBg: 'bg-blue-100 dark:bg-blue-900/30', iconText: 'text-blue-600 dark:text-blue-400', badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', bar: 'bg-blue-500', cat: 'hold' },
        // Daily Parking / Housekeeping / Security: rejected report to create again (Job List)
        'DAILY_JOB': { iconBg: 'bg-red-100 dark:bg-red-900/30', iconText: 'text-red-600 dark:text-red-400', badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', bar: 'bg-red-500', cat: 'warn' },
        'AP_OVERDUE': { iconBg: 'bg-red-100 dark:bg-red-900/30', iconText: 'text-red-600 dark:text-red-400', badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', bar: 'bg-red-500', cat: 'warn' },
        // Newly published training schedule open for registration
        'TRN_PUBLISHED': { iconBg: 'bg-emerald-100 dark:bg-emerald-900/30', iconText: 'text-emerald-600 dark:text-emerald-400', badge: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400', bar: 'bg-emerald-500', cat: 'training' },
        // Training registration lifecycle notices (system-generated, TRN doctype)
        'TRN_PENDING_APPROVAL': { iconBg: 'bg-amber-100 dark:bg-amber-900/30',   iconText: 'text-amber-600 dark:text-amber-400',   badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',   bar: 'bg-amber-500',   cat: 'training' },
        'TRN_APPROVED':         { iconBg: 'bg-green-100 dark:bg-green-900/30',   iconText: 'text-green-600 dark:text-green-400',   badge: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',   bar: 'bg-green-500',   cat: 'training' },
        'TRN_REJECTED':         { iconBg: 'bg-red-100 dark:bg-red-900/30',       iconText: 'text-red-600 dark:text-red-400',       badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',           bar: 'bg-red-500',     cat: 'training' },
        'TRN_OFFER':            { iconBg: 'bg-violet-100 dark:bg-violet-900/30', iconText: 'text-violet-600 dark:text-violet-400', badge: 'bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-400', bar: 'bg-violet-500', cat: 'training' },
        'TRN_OFFER_RESPONSE':   { iconBg: 'bg-blue-100 dark:bg-blue-900/30',     iconText: 'text-blue-600 dark:text-blue-400',     badge: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',       bar: 'bg-blue-500',    cat: 'training' },
        'TRN_MANUAL_ACCEPT':    { iconBg: 'bg-green-100 dark:bg-green-900/30',   iconText: 'text-green-600 dark:text-green-400',   badge: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',   bar: 'bg-green-500',   cat: 'training' },
        'TRN_RESCHEDULE':       { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400', bar: 'bg-orange-500', cat: 'training' },
        'TRN_CERT_READY':       { iconBg: 'bg-teal-100 dark:bg-teal-900/30',     iconText: 'text-teal-600 dark:text-teal-400',     badge: 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400',       bar: 'bg-teal-500',    cat: 'training' },
        // Project module: task end date is 7 / 3 days away
        'TASK_DUE7':     { iconBg: 'bg-amber-100 dark:bg-amber-900/30',  iconText: 'text-amber-600 dark:text-amber-400',  badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',  bar: 'bg-amber-500',  cat: 'warn' },
        'TASK_DUE3':     { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400', bar: 'bg-orange-500', cat: 'warn' },
        // Legal Agreement: Surat 1 / Surat 2 / auto-escalation already sent
        'AGR_SURAT1':    { iconBg: 'bg-amber-100 dark:bg-amber-900/30',  iconText: 'text-amber-600 dark:text-amber-400',  badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',  bar: 'bg-amber-500',  cat: 'warn' },
        'AGR_SURAT2':    { iconBg: 'bg-orange-100 dark:bg-orange-900/30', iconText: 'text-orange-600 dark:text-orange-400', badge: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400', bar: 'bg-orange-500', cat: 'warn' },
        'AGR_DOCS':      { iconBg: 'bg-amber-100 dark:bg-amber-900/30',  iconText: 'text-amber-600 dark:text-amber-400',  badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',  bar: 'bg-amber-500',  cat: 'warn' },
        'EVAL_WAITING':  { iconBg: 'bg-amber-100 dark:bg-amber-900/30',  iconText: 'text-amber-600 dark:text-amber-400',  badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',  bar: 'bg-amber-500',  cat: 'warn' },
        'AGR_ESCALATED': { iconBg: 'bg-red-100 dark:bg-red-900/30',      iconText: 'text-red-600 dark:text-red-400',      badge: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',          bar: 'bg-red-500',    cat: 'cancel' },
        // RCA Non Purchase: Tanggal Realisasi passed, CALR still to be created
        'RCA_CALR_DUE':  { iconBg: 'bg-amber-100 dark:bg-amber-900/30',  iconText: 'text-amber-600 dark:text-amber-400',  badge: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',  bar: 'bg-amber-500',  cat: 'warn' },
    };
    return map[status] || { iconBg: 'bg-gray-100 dark:bg-gray-700', iconText: 'text-gray-500 dark:text-gray-400', badge: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400', bar: 'bg-gray-500', cat: 'default' };
}

function docNotifications(mailboxConnected = false) {
    return {
        open: false,
        mailOpen: false,
        mailboxConnected,
        items: [],
        count: 0,
        _seenKey:      'doc_notif_seen_v1',
        _firstSeenKey: 'doc_notif_first_v1',
        _pendingKey:   'doc_notif_pending_dismiss_v1',

        // Emails are grouped into their own section (see template) instead of being
        // interleaved with document/ticket alerts, so they stay easy to scan at a glance.
        get mailItems() {
            return this.items.filter(i => i.status === 'MAIL');
        },
        get otherItems() {
            return this.items.filter(i => i.status !== 'MAIL');
        },

        // Relative "when created" label (e.g. "5m ago", "3h ago", "2d ago").
        timeAgo(dateStr) {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            if (isNaN(date.getTime())) return '';
            const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
            if (diffSec < 60) return 'just now';
            const diffMin = Math.floor(diffSec / 60);
            if (diffMin < 60) return `${diffMin}m ago`;
            const diffHour = Math.floor(diffMin / 60);
            if (diffHour < 24) return `${diffHour}h ago`;
            const diffDay = Math.floor(diffHour / 24);
            if (diffDay < 7) return `${diffDay}d ago`;
            return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
        },

        init() {
            @if ($notifFromRight)
            // The sticky header is its own z-30 layer; lift it while the drawer is open so nothing on the page covers it.
            const liftHeader = () => {
                const header = this.$root.closest('header');
                if (header) header.style.zIndex = (this.open || this.mailOpen) ? '60' : '';
            };
            this.$watch('open', liftHeader);
            this.$watch('mailOpen', liftHeader);
            @endif
            this.load();
            this._timer = setInterval(() => {
                if (document.visibilityState !== 'hidden') this.load();
            }, 30000);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') this.load();
            });
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
        },

        // ── Seen tracking (expires after 7 days → triggers re-alert) ──
        _getSeen() {
            try { return JSON.parse(localStorage.getItem(this._seenKey) || '{}'); } catch { return {}; }
        },

        _pruneSeen() {
            const seen = this._getSeen();
            const cutoff = Date.now() - 7 * 86400 * 1000;
            let changed = false;
            Object.keys(seen).forEach(k => { if (seen[k] < cutoff) { delete seen[k]; changed = true; } });
            if (changed) localStorage.setItem(this._seenKey, JSON.stringify(seen));
        },

        _markSeen(key) {
            const seen = this._getSeen();
            seen[key] = Date.now();
            localStorage.setItem(this._seenKey, JSON.stringify(seen));
        },

        // ── First-seen tracking (never auto-expires; cleaned up when item leaves the list) ──
        _getFirstSeen() {
            try { return JSON.parse(localStorage.getItem(this._firstSeenKey) || '{}'); } catch { return {}; }
        },

        _markFirstSeen(key) {
            const fs = this._getFirstSeen();
            if (!fs[key]) {                          // only record the very first time
                fs[key] = Date.now();
                localStorage.setItem(this._firstSeenKey, JSON.stringify(fs));
            }
        },

        // Returns true when a key was first seen >= `days` days ago → re-alert fires.
        _isReAlert(key, days = 7) {
            const fs = this._getFirstSeen();
            return !!fs[key] && (Date.now() - fs[key]) >= days * 86400 * 1000;
        },

        // Remove first-seen entries whose items are no longer returned by the server
        // (status changed → old key gone → clean up so next status starts fresh).
        _cleanFirstSeen(activeKeys) {
            const fs = this._getFirstSeen();
            let changed = false;
            Object.keys(fs).forEach(k => { if (!activeKeys.includes(k)) { delete fs[k]; changed = true; } });
            if (changed) localStorage.setItem(this._firstSeenKey, JSON.stringify(fs));
        },

        // ── Audio ping ──
        _ping() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const play = (freq, startAt, duration, vol = 0.25) => {
                    const osc = ctx.createOscillator(), gain = ctx.createGain();
                    osc.connect(gain); gain.connect(ctx.destination);
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, ctx.currentTime + startAt);
                    gain.gain.setValueAtTime(vol, ctx.currentTime + startAt);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + startAt + duration);
                    osc.start(ctx.currentTime + startAt);
                    osc.stop(ctx.currentTime + startAt + duration);
                };
                play(880, 0, 0.18);
                play(1320, 0.12, 0.22);
            } catch (e) { /* AudioContext not supported */ }
        },

        // ── Pending dismiss queue (survives a lost sendBeacon/keepalive call) ──
        // The click handler removes an item from view instantly for a snappy UI, but the
        // actual mark-read POST is fire-and-forget (sendBeacon has no success callback, and
        // a stale CSRF/session token on a long-open tab makes it fail silently). Without this
        // queue a lost request means the "dismissed" comment just comes back on the next poll.
        _getPending() {
            try { return JSON.parse(localStorage.getItem(this._pendingKey) || '[]'); } catch { return []; }
        },

        _addPending(keys) {
            const pending = new Set(this._getPending());
            keys.forEach(k => pending.add(k));
            localStorage.setItem(this._pendingKey, JSON.stringify([...pending]));
        },

        _clearPending(keys) {
            const remove = new Set(keys);
            const remaining = this._getPending().filter(k => !remove.has(k));
            localStorage.setItem(this._pendingKey, JSON.stringify(remaining));
        },

        // Retries any dismiss that never made it to the server, using a real awaited fetch
        // (not sendBeacon) so we get a definitive success/failure instead of firing blind.
        async _flushPending() {
            const pending = this._getPending();
            if (pending.length === 0) return;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch('/document-notifications/mark-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ keys: pending }),
                });
                if (res.ok) this._clearPending(pending);
            } catch (e) { /* still pending, retried on next poll */ }
        },

        async load() {
            await this._flushPending();
            try {
                const res = await fetch('/my-document-notifications', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const { data = [] } = await res.json();

                // Prune seen entries older than 7 days on every poll.
                // When a seen entry expires the item becomes "fresh" again → re-alert fires.
                this._pruneSeen();

                const seen  = this._getSeen();
                const fresh = data.filter(item => !seen[item.key]);

                if (fresh.length > 0) {
                    const first = fresh[0];

                    // Check re-alert BEFORE marking seen (first-seen is already set for old keys).
                    // TKT_CREATED uses the ticket's own SLA days as the threshold; everything else uses 7 days.
                    const reAlertDays = first.status === 'TKT_CREATED' && first.sla_days ? first.sla_days : 7;
                    const isReAlert   = this._isReAlert(first.key, reAlertDays);
                    // Statuses where the recipient must act → "Please proceed your document."
                    // Everything else (creator waiting on others) → "Please wait..."
                    const _proceedStatuses = new Set(['D', 'H', 'ITR_D', 'ITR_PIC_W', 'ITR_PIC_I', 'ACC_C', 'TKT_CREATED', 'CAREER_APPROVAL']);
                    const reAlertMsg = first.status === 'TKT_CREATED' && first.sla_days
                        ? `This ticket has exceeded its ${first.sla_days}-day SLA. Please review and respond immediately.`
                        : first.status === 'MENTION'
                            ? 'You are mentioned in this document, please check.'
                            : first.status === 'COMMENT'
                                ? 'There is a new comment in this document, please check.'
                                : (first.status === 'COMMENT_REVISED' || first.status === 'COMMENT_REJECTED')
                                    ? first.message
                                : first.status === 'MAIL'
                                    ? 'You still have an unread email waiting in your inbox.'
                                    : _proceedStatuses.has(first.status)
                                ? 'Please proceed your document.'
                                : 'Please wait, your document is still in process.';
                    const toastMsg   = isReAlert ? reAlertMsg : first.message;

                    // Mark all fresh items as seen and record first-seen timestamp.
                    fresh.forEach(item => {
                        this._markSeen(item.key);
                        this._markFirstSeen(item.key); // no-op if already recorded
                    });

                    this.$store.docNotifToast.item = { ...first, message: toastMsg };
                    this.$store.docNotifToast.show = true;
                    setTimeout(() => { this.$store.docNotifToast.show = false; }, 6000);

                    this._ping();

                    if ('Notification' in window && Notification.permission === 'granted') {
                        const n = new Notification(`${first.label} — ${first.docid}`, {
                            body: toastMsg,
                            icon: '/favicon.ico',
                            tag: first.key,
                        });
                        n.onclick = () => { this.markRead(first); window.focus(); window.location.href = first.href || `${first.url}/${first.hid}`; };
                    }
                }

                // Remove first-seen data for items no longer in the server response
                // so the next status the item transitions to gets a fresh first-seen.
                this._cleanFirstSeen(data.map(d => d.key));

                this.items = data;
                this.count = data.length;
                localStorage.setItem('doc_notif_count', data.length);
            } catch (e) {
                console.error('doc-notifications load failed', e);
            }
        },

        // Fire the mark-read request in a way that survives the page navigating away
        // right after this fires (clicking a notification both marks it read AND
        // follows its href in the same click). Plain fetch(..., {keepalive:true}) is
        // not reliably delivered once the browser starts unloading the page — that's
        // exactly what sendBeacon exists for. _token rides in the JSON body since
        // sendBeacon can't set custom headers, but Laravel's CSRF check reads
        // input('_token') before falling back to the X-CSRF-TOKEN header.
        _sendMarkRead(keys) {
            if (!keys || keys.length === 0) return;

            // Recorded first so a lost beacon/keepalive call still gets retried by
            // _flushPending() on the next poll instead of silently reappearing.
            this._addPending(keys);

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const payload = JSON.stringify({ keys, _token: csrf });

            if (navigator.sendBeacon) {
                const blob = new Blob([payload], { type: 'application/json' });
                if (navigator.sendBeacon('/document-notifications/mark-read', blob)) return;
            }

            try {
                fetch('/document-notifications/mark-read', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: payload,
                });
            } catch (e) { /* best effort */ }
        },

        // Comment/mention/system-lifecycle notifications (anything keyed 'CMT_...', backed by
        // the server-side doc_notif_read_ cache) disappear for good once opened — tell the
        // server so it's excluded on the next poll, instead of relying on client-side seen state.
        markRead(item) {
            if (!item || !item.key || !item.key.startsWith('CMT_')) return;

            this.items = this.items.filter(i => i.key !== item.key);
            this.count = this.items.length;
            this._sendMarkRead([item.key]);
        },
    };
}
</script>
