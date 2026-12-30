{{-- File picker of the Action Plan update / done forms. Uses pickFiles(), f.files, size() and removeFile() of opntAp(). --}}
<div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Attachments (required, max 5 MB per file)</label>
    <label class="flex cursor-pointer items-center justify-center rounded-lg border border-dashed border-gray-300 px-3 py-3 text-sm text-gray-500 hover:border-blue-400 hover:text-blue-600">
        <i class="fa-solid fa-paperclip mr-2 text-xs"></i>Choose files
        <input type="file" multiple class="hidden" @change="pickFiles($event)">
    </label>
    {{-- files sent with the returned submission (Revise / Reject): kept unless removed --}}
    <ul class="mt-2 space-y-1" x-show="modal.mode === 'done' && (f.kept || []).length">
        <template x-for="(fl, idx) in (f.kept || [])" :key="fl.i">
            <li class="flex items-center justify-between gap-2 rounded bg-blue-50 px-2 py-1 text-xs text-gray-700">
                <span class="truncate" x-text="fl.name + ' (' + size(fl.size) + ') · sent before'"></span>
                <button type="button" @click="f.kept.splice(idx, 1)" class="shrink-0 text-gray-400 hover:text-red-600"><i class="fa-solid fa-xmark"></i></button>
            </li>
        </template>
    </ul>
    <ul class="mt-2 space-y-1" x-show="f.files.length">
        <template x-for="(fl, idx) in f.files" :key="idx">
            <li class="flex items-center justify-between gap-2 rounded bg-slate-50 px-2 py-1 text-xs text-gray-700">
                <span class="truncate" x-text="fl.name + ' (' + size(fl.size) + ')'"></span>
                <button type="button" @click="removeFile(idx)" class="shrink-0 text-gray-400 hover:text-red-600"><i class="fa-solid fa-xmark"></i></button>
            </li>
        </template>
    </ul>
</div>
