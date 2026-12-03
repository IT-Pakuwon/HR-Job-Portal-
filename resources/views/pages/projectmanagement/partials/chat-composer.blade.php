{{-- Rich-text chat composer shared by the Message tab and the task/project popup chat.
     $id: id prefix — the editor is #{{ $id }}Input.
     Serialized to **bold**, *italic*, __underline__, ~~strike~~, ==highlight==,
     [c:red]colour[/c], [s:lg]size[/s], "- " / "1. " lists, [a:center] lines and
     [label](url) links on send (chatEditorGet in projects.blade.php). --}}
@once
    <style>
        .chat-rte[data-empty="true"]::before { content: attr(data-placeholder); color: #9ca3af; pointer-events: none; float: left; height: 0; white-space: nowrap; }
        .chat-rte { overflow-wrap: anywhere; word-break: break-word; line-height: 1.5; }
        .chat-rte ul { list-style: disc; padding-left: 1.4rem; margin: .15rem 0; }
        .chat-rte ol { list-style: decimal; padding-left: 1.4rem; margin: .15rem 0; }
        .chat-rte a { color: var(--color-sky-700, #4f46e5); text-decoration: underline; }
        .board-chat-fmt.is-on { background: var(--color-sky-50, #eef2ff); color: var(--color-sky-700, #4f46e5); }
        .dark .board-chat-fmt.is-on { background: color-mix(in srgb, var(--color-sky-600, #6366f1) 20%, transparent); color: var(--color-sky-300, #a5b4fc); }
    </style>
@endonce
@php
    $fmtBtn = 'board-chat-fmt flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white';
    $menuBtn = str_replace('w-7', 'w-9 gap-0.5', $fmtBtn) . ' chat-menu-btn';
@endphp
<div class="chat-composer flex min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white focus-within:border-indigo-300 dark:border-white/10 dark:bg-white/[0.04]">
    <div class="flex flex-wrap items-center gap-0.5 border-b border-gray-100 px-2 py-1 dark:border-white/[0.06]">
        <button type="button" data-menu="emoji" title="Emoji" class="{{ $menuBtn }}"><i class="far fa-smile"></i></button>
        <button type="button" title="Attach files (max 5MB each)" class="cc-attach {{ $fmtBtn }}"><i class="fas fa-folder"></i></button>
        <button type="button" title="Add an image or video" class="cc-image {{ $fmtBtn }}"><i class="far fa-image"></i></button>
        <button type="button" data-menu="more" title="More" class="{{ $menuBtn }}"><i class="fas fa-plus"></i><i class="fas fa-caret-down text-[0.5rem]"></i></button>
        <span class="mx-1.5 h-4 w-px bg-gray-200 dark:bg-white/10"></span>
        <button type="button" data-cmd="bold" title="Bold (Ctrl+B)" class="{{ $fmtBtn }}"><i class="fas fa-bold"></i></button>
        <button type="button" data-cmd="italic" title="Italic (Ctrl+I)" class="{{ $fmtBtn }}"><i class="fas fa-italic"></i></button>
        <button type="button" data-cmd="underline" title="Underline (Ctrl+U)" class="{{ $fmtBtn }}"><i class="fas fa-underline"></i></button>
        <button type="button" data-cmd="strikeThrough" title="Strikethrough" class="{{ $fmtBtn }}"><i class="fas fa-strikethrough"></i></button>
        <button type="button" title="Highlight" class="cc-hilite {{ $fmtBtn }}"><i class="fas fa-highlighter"></i></button>
        <button type="button" data-menu="size" title="Text size" class="{{ $menuBtn }}"><span class="text-[0.6875rem] font-semibold">Aa</span><i class="fas fa-caret-down text-[0.5rem]"></i></button>
        <button type="button" data-menu="color" title="Text colour" class="{{ $menuBtn }}"><span class="text-xs font-bold">A</span><i class="fas fa-caret-down text-[0.5rem]"></i></button>
        <span class="mx-1.5 h-4 w-px bg-gray-200 dark:bg-white/10"></span>
        <button type="button" data-cmd="insertOrderedList" title="Numbered list" class="{{ $fmtBtn }}"><i class="fas fa-list-ol"></i></button>
        <button type="button" data-cmd="insertUnorderedList" title="Bulleted list" class="{{ $fmtBtn }}"><i class="fas fa-list-ul"></i></button>
        <button type="button" data-menu="align" title="Alignment" class="{{ $menuBtn }}"><i class="fas fa-align-left"></i><i class="fas fa-caret-down text-[0.5rem]"></i></button>
        <input type="file" multiple class="cc-file hidden">
        <input type="file" multiple accept="image/*,video/*" class="cc-media hidden">
    </div>
    <div class="cc-link-bar hidden items-center gap-2 border-b border-gray-100 bg-gray-50 px-3 py-1.5 dark:border-white/[0.06] dark:bg-white/[0.03]">
        <i class="fas fa-link text-xs text-gray-400"></i>
        <input type="text" placeholder="Paste or type a link, then press Enter" autocomplete="off"
            class="cc-link-url min-w-0 flex-1 border-none bg-transparent py-1 text-sm text-gray-800 focus:outline-none focus:ring-0 dark:text-white">
        <button type="button" class="cc-link-apply rounded-md bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-indigo-500">Add</button>
        <button type="button" class="cc-link-cancel rounded-md px-1.5 py-1 text-xs text-gray-500 hover:bg-gray-200 dark:hover:bg-white/10"><i class="fas fa-times"></i></button>
    </div>
    <div id="{{ $id }}Input" contenteditable="true" role="textbox" aria-multiline="true" data-empty="true"
        data-send="{{ $send ?? 'board' }}"
        data-placeholder="{{ $placeholder ?? 'Message everyone… use @ to mention, paste a link or a file' }}"
        class="chat-rte custom-scrollbar max-h-56 min-h-[4.5rem] min-w-0 overflow-y-auto border-none bg-transparent px-4 py-3 text-sm text-gray-800 focus:outline-none focus:ring-0 dark:text-white"></div>
</div>
