{{-- Unit Checklist tab: matrix of checklist items (rows) x Type Unit (columns). Saved as a whole with Save. --}}
<div x-data="unitChecklist()" x-init="load()" x-show="activeTab === 'unit_checklist'" x-cloak>
    <x-ts-list-header title="Unit Checklist" hint="Checklist items that apply to each Type Unit" icon="fa-clipboard-check">
        <button type="button" @click="addItem()" class="inline-flex h-10 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200">
            <i class="fa-solid fa-plus mr-2 text-xs"></i>Add Item
        </button>
        <button type="button" @click="save()" :disabled="saving || !dirty" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-40">
            <i class="fa-solid fa-floppy-disk mr-2 text-xs"></i><span x-text="saving ? 'Saving...' : 'Save'"></span>
        </button>
    </x-ts-list-header>

    <p x-show="error" x-cloak class="mx-4 mb-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300" x-text="error"></p>
    <p x-show="message" x-cloak class="mx-4 mb-2 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-300" x-text="message"></p>

    <div class="overflow-x-auto">
        <table class="w-full min-w-full border-separate border-spacing-0 text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                    <th class="w-12 px-4 py-3 text-center font-medium">No</th>
                    <th class="px-4 py-3 text-left font-medium">Item Checklist</th>
                    <template x-for="t in types" :key="t.id">
                        <th class="px-3 py-3 text-center font-medium" x-text="t.name"></th>
                    </template>
                    <th class="w-24 px-3 py-3 text-center font-medium"></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(it, i) in items" :key="it.key">
                    <tr class="border-b border-gray-100 dark:border-white/[0.06]">
                        <td class="px-4 py-2 text-center text-gray-500" x-text="i + 1"></td>
                        <td class="px-4 py-2">
                            <input type="text" maxlength="100" x-model="it.name" @input="dirty = true" placeholder="Item name"
                                class="h-9 w-full min-w-[12rem] rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-blue-500 focus:ring-blue-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                        </td>
                        <template x-for="t in types" :key="t.id">
                            <td class="px-3 py-2 text-center">
                                <input type="checkbox" :checked="it.types.includes(t.id)" @change="toggle(it, t.id)" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </td>
                        </template>
                        <td class="px-3 py-2 text-center">
                            <button type="button" @click="move(i, -1)" :disabled="i === 0" class="px-1.5 text-gray-400 hover:text-gray-700 disabled:opacity-30" title="Move up"><i class="fa-solid fa-arrow-up text-xs"></i></button>
                            <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" class="px-1.5 text-gray-400 hover:text-gray-700 disabled:opacity-30" title="Move down"><i class="fa-solid fa-arrow-down text-xs"></i></button>
                            <button type="button" @click="remove(i)" class="px-1.5 text-gray-400 hover:text-red-600" title="Remove"><i class="fa-solid fa-trash text-xs"></i></button>
                        </td>
                    </tr>
                </template>
                <tr x-show="!loading && items.length === 0"><td :colspan="types.length + 3" class="px-4 py-8 text-center text-gray-400">No checklist items yet.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">A ticked box means the item applies to that Type Unit. A Type Unit with no ticks has no checklist.</p>
</div>

<script>
    function unitChecklist() {
        return {
            types: [], items: [], loading: false, saving: false, dirty: false, error: '', message: '', seq: 0,
            apply(d) {
                this.types = d.types;
                this.items = d.items.map(i => ({ key: 'k' + (++this.seq), id: i.id, name: i.name, types: i.types }));
                this.dirty = false;
            },
            async load() {
                this.loading = true; this.error = '';
                try {
                    const r = await fetch(@json(route('tenantsupport.unitchecklist.data')), { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error('Could not load the checklist.');
                    this.apply(await r.json());
                } catch (e) { this.error = e.message; }
                this.loading = false;
            },
            toggle(it, t) {
                it.types = it.types.includes(t) ? it.types.filter(x => x !== t) : [...it.types, t];
                this.dirty = true;
            },
            addItem() { this.items.push({ key: 'k' + (++this.seq), id: null, name: '', types: [] }); this.dirty = true; },
            remove(i) { this.items.splice(i, 1); this.dirty = true; },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; this.items.splice(j, 0, this.items.splice(i, 1)[0]); this.dirty = true; },
            async save() {
                this.error = ''; this.message = '';
                if (this.items.some(i => !i.name.trim())) { this.error = 'Every item needs a name.'; return; }
                this.saving = true;
                try {
                    const r = await fetch(@json(route('tenantsupport.unitchecklist.save')), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                        body: JSON.stringify({ items: this.items.map(i => ({ id: i.id, name: i.name.trim(), types: i.types })) }),
                    });
                    const d = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(d.message || 'Could not save.');
                    this.apply(d); this.message = 'Saved.';
                } catch (e) { this.error = e.message; }
                this.saving = false;
            },
        };
    }
</script>
