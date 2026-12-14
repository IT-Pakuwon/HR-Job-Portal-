<x-app-layout>
    @php
        $tabsOut = [];
        foreach ($tabs as $key => $t) {
            foreach (['fields', 'columns'] as $listKey) {
                $list = [];
                foreach ($t[$listKey] as $f) {
                    if (isset($f['options'])) {
                        $opts = [];
                        foreach ($f['options'] as $k => $v) {
                            $opts[] = ['value' => is_int($k) ? $v : $k, 'label' => $v];
                        }
                        $f['options'] = $opts;
                    }
                    $list[] = $f;
                }
                $t[$listKey] = $list;
            }
            $tabsOut[$key] = $t;
        }
        $baseUrl = url('operation-non-teknik/master');
    @endphp

    <x-ts-list-assets />

    <style>
        .opnt-field { width: 100%; border-radius: .5rem; border: 1px solid #d1d5db; background: #fff; padding: .5rem .75rem; font-size: .875rem; color: #1f2937; }
        .opnt-field:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
        .dark .opnt-field { background: #111827; border-color: #374151; color: #f3f4f6; }
        #opntTable tbody tr.opnt-off td { opacity: .5; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="opntMaster({{ Illuminate\Support\Js::from($tabsOut) }}, '{{ $baseUrl }}', {{ Illuminate\Support\Js::from($companies) }}, {{ Illuminate\Support\Js::from($departments) }})" x-init="init()">

        {{-- Company filter + tabs --}}
        <div class="mb-3 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3 dark:border-white/[0.06]">
                <label class="flex items-center gap-2 text-sm font-semibold text-gray-600 dark:text-gray-300">
                    <i class="fa-solid fa-building text-xs text-gray-400"></i> Company
                </label>
                <select x-model="cpny" @change="load()" class="opnt-field !w-auto min-w-[20rem]">
                    <option value="">All companies</option>
                    <template x-for="c in companies" :key="c.cpny_id">
                        <option :value="c.cpny_id" x-text="c.cpny_id + ' - ' + c.cpny_name"></option>
                    </template>
                </select>
                <label class="ml-2 flex items-center gap-2 text-sm font-semibold text-gray-600 dark:text-gray-300">
                    <i class="fa-solid fa-sitemap text-xs text-gray-400"></i> Department
                </label>
                <select x-model="dept" @change="render()" :disabled="!hasDept()" class="opnt-field !w-auto min-w-[14rem] disabled:opacity-50" :title="hasDept() ? '' : 'This master is not per department'">
                    <option value="">All departments</option>
                    <template x-for="o in departments" :key="o.value">
                        <option :value="o.value" x-text="o.label"></option>
                    </template>
                </select>
                <span class="text-xs text-gray-500 dark:text-gray-400">Filters the table below. Pick a company (and department) to add data for it.</span>
            </div>
            <nav class="flex w-full gap-1 overflow-x-auto p-1.5">
                <template x-for="(t, key) in tabs" :key="key">
                    <button type="button" @click="open(key)"
                        :class="active === key ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white'"
                        class="inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors">
                        <i class="fas text-xs" :class="t.icon"></i> <span x-text="t.label"></span>
                    </button>
                </template>
            </nav>
        </div>

        {{-- List --}}
        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <div class="flex flex-col gap-3 rounded-t-xl border-b border-gray-100 px-5 py-3.5 dark:border-white/[0.06] lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                        <i class="fas" :class="tabs[active].icon"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base! font-bold tracking-tight text-gray-800 dark:text-gray-100" x-text="tabs[active].label"></h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="tabs[active].hint"></p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 max-sm:flex-col max-sm:items-stretch">
                    <button type="button" @click="exportCsv()"
                        class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-white/10">
                        <i class="fa-solid fa-file-export mr-2 text-xs"></i>Export
                    </button>
                    <button type="button" @click="add()"
                        class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500">
                        <i class="fa-solid fa-plus mr-2 text-xs"></i>Add
                    </button>
                </div>
            </div>

            <div class="relative overflow-x-auto" x-ignore>
                <table id="opntTable" class="w-full min-w-full border-separate border-spacing-0 text-sm"></table>
            </div>
        </div>

        {{-- Add / Edit --}}
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="modal = false">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white shadow-xl dark:bg-gray-800" @click.stop>
                <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/[0.06]">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-white">
                        <i class="fas" :class="form.id ? 'fa-pen' : 'fa-plus'"></i>
                    </span>
                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-100" x-text="(form.id ? 'Edit ' : 'Add ') + tabs[active].label"></h3>
                </div>

                <div class="space-y-4 px-5 py-4">
                    <template x-for="f in tabs[active].fields" :key="f.name">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">
                                <span x-text="f.label"></span><span x-show="f.required" class="text-red-500"> *</span>
                            </label>
                            <template x-if="f.type === 'text'">
                                <input type="text" x-model="form[f.name]" :maxlength="f.max || 255" class="opnt-field">
                            </template>
                            <template x-if="f.type === 'number' || f.type === 'int'">
                                <input type="number" :step="f.type === 'int' ? 1 : 0.01" min="0" x-model="form[f.name]" class="opnt-field">
                            </template>
                            <template x-if="f.type === 'time'">
                                <input type="time" x-model="form[f.name]" class="opnt-field">
                            </template>
                            <template x-if="f.type === 'select'">
                                <select x-model="form[f.name]" class="opnt-field">
                                    <option value="" x-text="f.name === 'parent_id' ? '-- None (new Type) --' : '-- Select --'"></option>
                                    <template x-for="o in optionsFor(f)" :key="o.value">
                                        <option :value="o.value" x-text="o.label"></option>
                                    </template>
                                </select>
                            </template>
                            <template x-if="f.type === 'bool'">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                                    <input type="checkbox" x-model="form[f.name]" class="rounded border-gray-300"> Yes
                                </label>
                            </template>
                            <p class="mt-1 text-xs text-red-500" x-text="errors[f.name]"></p>
                        </div>
                    </template>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-600 dark:text-gray-300">Sort</label>
                        <input type="number" min="0" x-model="form.sort_no" placeholder="Auto" class="opnt-field">
                    </div>
                    <p class="text-xs text-red-500" x-text="errors._"></p>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3 dark:border-white/[0.06]">
                    <button type="button" @click="modal = false" class="inline-flex h-10 items-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 dark:border-gray-600 dark:text-gray-200">Cancel</button>
                    <button type="button" @click="save()" :disabled="saving" class="inline-flex h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-medium text-white transition hover:bg-blue-500 disabled:opacity-60">Save</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function opntMaster(tabs, baseUrl, companies, departments) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            // kept outside the Alpine state: a reactive proxy around a DataTable breaks it
            let dt = null;
            let rowsData = [];
            const esc = v => $('<div>').text(v === null || v === undefined ? '' : v).html();

            return {
                tabs, companies, departments, cpny: '', dept: '', active: Object.keys(tabs)[0], lookups: {},
                modal: false, saving: false, form: {}, errors: {},

                init() {
                    window.opnt = this;
                    const $tbl = $('#opntTable');
                    $tbl.on('click', '.opnt-edit', function () { window.opnt.edit(dt.row($(this).closest('tr')).data()); });
                    $tbl.on('change', '.opnt-toggle', function () { window.opnt.toggle(dt.row($(this).closest('tr')).data()); });
                    this.load();
                },

                open(key) { this.active = key; this.load(); },

                /** The Type master has no department; every other master does. */
                hasDept() { return this.tabs[this.active].fields.some(f => f.name === 'department_id'); },
                /** Rows of the active tab after the department filter. */
                rows() { return (this.dept && this.hasDept()) ? rowsData.filter(r => r.department_id === this.dept) : rowsData; },

                async load() {
                    const res = await fetch(baseUrl + '/' + this.active + '?cpny_id=' + encodeURIComponent(this.cpny), { headers });
                    const j = await res.json();
                    rowsData = j.rows;
                    this.lookups = j.lookups || {};
                    this.render();
                },

                optionsFor(f) { return (f.lookup || f.source) ? (this.lookups[f.name] || []) : (f.options || []); },

                show(f, r) {
                    const v = r[f.name];
                    if (f.type === 'bool') return v ? 'Yes' : '-';
                    if (v === null || v === undefined || v === '') return '-';
                    if (f.type === 'time') return String(v).substring(0, 5);
                    if (f.type === 'select') {
                        const o = this.optionsFor(f).find(x => String(x.value) === String(v));
                        return o ? o.label : v;
                    }
                    return v;
                },

                /** Rebuild the DataTable for the active tab (the columns differ per master). */
                render() {
                    const self = this;
                    const t = this.tabs[this.active];
                    if (dt) { dt.destroy(); dt = null; }
                    const $t = $('#opntTable').empty();

                    const columns = [
                        { title: 'Actions', data: null, orderable: false, searchable: false, className: 'whitespace-nowrap',
                          render: (d, type, row) => '<div class="flex items-center gap-2">'
                              + '<label class="switch"><input type="checkbox" class="opnt-toggle" ' + (row.status === 'A' ? 'checked' : '') + '><span class="slider round"></span></label>'
                              + '<button type="button" class="opnt-edit ' + window.tsEditCls + '" title="Edit"><i class="fas fa-edit"></i></button></div>' },
                        { title: 'Sort', data: 'sort_no', className: 'text-gray-500' },
                    ].concat(t.columns.map(f => ({
                        title: f.label, data: null, defaultContent: '-',
                        render: (d, type, row) => { const v = self.show(f, row); return type === 'display' ? esc(v) : v; },
                    }))).concat([
                        { title: 'Status', data: 'status',
                          render: (d, type) => type === 'display' ? window.listBadge(d === 'A' ? 'green' : 'red', d === 'A' ? 'Active' : 'Inactive') : (d === 'A' ? 'Active' : 'Inactive') },
                    ]);

                    // same head styling as the other app lists
                    const th = 'px-4 py-3 text-left font-medium';
                    $t.append('<thead><tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">'
                        + columns.map(c => '<th class="' + th + '">' + esc(c.title) + '</th>').join('') + '</tr></thead><tbody></tbody>');

                    dt = $t.DataTable({
                        data: this.rows(),
                        columns,
                        order: [],                       // keep the server order (a Type is followed by its Sub Types)
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                        dom: '<"dt-toolbar flex items-center justify-start gap-4"lf>rtip',
                        language: { emptyTable: 'No data' },
                        createdRow: (tr, row) => { if (row.status !== 'A') $(tr).addClass('opnt-off'); },
                    });
                },

                /** Export every row that matches the current search (not just this page) to a CSV that opens in Excel. */
                exportCsv() {
                    if (!dt) return;
                    const t = this.tabs[this.active];
                    const q = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                    const lines = [['Sort', ...t.columns.map(f => f.label), 'Status'].map(q).join(',')];
                    dt.rows({ search: 'applied', order: 'current' }).data().toArray().forEach(r => {
                        lines.push([r.sort_no, ...t.columns.map(f => { const v = this.show(f, r); return v === '-' ? '' : v; }), r.status === 'A' ? 'Active' : 'Inactive'].map(q).join(','));
                    });
                    const blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'parking-' + this.active + '-' + (this.cpny || 'ALL') + (this.dept ? '-' + this.dept : '') + '.csv';
                    document.body.appendChild(a); a.click(); a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
                },

                blank() {
                    const o = { id: null, sort_no: '' };
                    this.tabs[this.active].fields.forEach(f => o[f.name] = f.type === 'bool' ? false : (f.name === 'cpny_id' ? this.cpny : (f.name === 'department_id' ? this.dept : '')));
                    return o;
                },
                add() { this.errors = {}; this.form = this.blank(); this.modal = true; },
                edit(r) {
                    this.errors = {}; const o = this.blank();
                    Object.keys(o).forEach(k => {
                        let v = r[k];
                        if (v === null || v === undefined) v = o[k];
                        const f = this.tabs[this.active].fields.find(x => x.name === k);
                        if (f && f.type === 'time' && v) v = String(v).substring(0, 5);
                        if (f && f.type === 'select' && v !== '') v = String(v);
                        o[k] = v;
                    });
                    this.form = o; this.modal = true;
                },
                async save() {
                    this.saving = true; this.errors = {};
                    const url = baseUrl + '/' + this.active + (this.form.id ? '/' + this.form.id : '');
                    const res = await fetch(url, { method: this.form.id ? 'PUT' : 'POST', headers, body: JSON.stringify({ cpny_id: this.cpny, ...this.form }) });
                    this.saving = false;
                    if (res.status === 422) {
                        const j = await res.json();
                        Object.keys(j.errors || {}).forEach(k => this.errors[k] = j.errors[k][0]);
                        if (!Object.keys(this.errors).length && j.message) this.errors._ = j.message;
                        return;
                    }
                    if (!res.ok) { this.errors._ = 'Could not save (' + res.status + ').'; return; }
                    this.modal = false; this.load();
                },
                async toggle(r) {
                    await fetch(baseUrl + '/' + this.active + '/' + r.id + '/toggle?cpny_id=' + encodeURIComponent(this.cpny), { method: 'POST', headers });
                    this.load();
                },
            };
        }
    </script>
</x-app-layout>
