<x-app-layout>
    @php
        $cards = [
            ['upcoming', 'Upcoming Event', '📅', 'blue'],
            ['past', 'Past Event', '🕘', 'yellow'],
            ['all', 'All', '📦', 'all'],
        ];
    @endphp

    <x-spp-form-styles />
    <x-it-modal-skin />
    <style>
        #talModal { --itm-icon: "\f067"; }
        #talModal.tal-edit { --itm-icon: "\f304"; }
        #talModal.tal-view { --itm-icon: "\f06e"; }
        /* the date field is read only for typing, but it is a normal field to click */
        #talModal input.tal-date { padding-left: 2.5rem; padding-right: 4.75rem; background-color: #fff !important; color: #1f2937 !important; cursor: pointer; text-overflow: ellipsis; }
        .dark #talModal input.tal-date { background-color: #111827 !important; color: #f3f4f6 !important; }
        #talModal input.tal-money { padding-left: 2.75rem; font-size: 1rem; font-weight: 700; }
        #talModal input.tal-visitor { padding-left: 2.5rem; padding-right: 4rem; }
    </style>

    <div class="max-w-9xl mx-auto w-full p-2" x-data="tenantActivityLog()">
        <div class="mb-3 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($cards as [$key, $label, $icon, $tone])
                <x-status-card :key="$key" :label="$label" :icon="$icon" :tone="$tone" />
            @endforeach
        </div>

        <x-ts-list-assets />

        <div class="dt-pretty rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/[0.06] dark:bg-[#0f172a]">
            <x-ts-list-header title="Tenant Activity Log" hint="Catatan kegiatan tenant oleh Tenant Relation" icon="fa-clock-rotate-left">
                <x-ts-all-list />
                <x-ts-filter icon="fa-tags" class="w-56">
                    <select x-model="f.typeid" @change="reload()" class="ts-s2" title="Activity Type">
                        <option value="">All Activity Types</option>
                        @foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-building" class="w-52">
                    <select x-model="f.siteid" @change="reload()" class="ts-s2" title="Site">
                        <option value="">All Sites</option>
                        @foreach ($sites as $s)<option value="{{ $s->siteid }}">{{ $s->sitename }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <x-ts-filter icon="fa-layer-group" class="w-52">
                    <select x-model="f.floorid" @change="reload()" class="ts-s2" title="Floor">
                        <option value="">All Floors</option>
                        @foreach ($floors as $floor)<option value="{{ $floor->id }}">{{ $floor->floor }}</option>@endforeach
                    </select>
                </x-ts-filter>
                <button type="button" @click="openCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i class="fa-solid fa-plus"></i> Tambah Activity Log
                </button>
            </x-ts-list-header>

            <div class="relative overflow-x-auto" x-ignore>
                <table id="activityLogTable" class="ts-rows w-full min-w-full border-separate border-spacing-0 text-sm" style="width:100%">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[0.6875rem] uppercase tracking-[0.08em] text-gray-500 dark:border-white/[0.06] dark:bg-white/[0.02] dark:text-gray-400">
                            <th class="px-4 py-3 text-left font-medium">Doc ID</th>
                            <th class="px-4 py-3 text-left font-medium">Date</th>
                            <th class="px-4 py-3 text-left font-medium">Tenant Name</th>
                            <th class="px-4 py-3 text-left font-medium">Floor</th>
                            <th class="px-4 py-3 text-left font-medium">Activity Type</th>
                            <th class="px-4 py-3 text-left font-medium">Activity Description</th>
                            <th class="px-4 py-3 text-left font-medium">Pengunjung</th>
                            <th class="px-4 py-3 text-left font-medium">Chargeable</th>
                            <th class="px-4 py-3 text-center font-medium">Duration</th>
                            <th class="px-4 py-3 text-left font-medium">Created By</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        @php
            // tile look of the two choices: key => [icon, hint]
            $tiles = [
                'chargeable'  => ['C' => ['fa-money-bill-wave', 'Berbayar'], 'F' => ['fa-gift', 'Gratis']],
                'charge_type' => ['B' => ['fa-right-left', 'Tukar produk / jasa'], 'C' => ['fa-hand-holding-dollar', 'Kompensasi']],
            ];
            $card = 'itm-card border bg-white p-4 dark:bg-white/[0.02]';
            $badge = 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-300';
            $caption = 'text-[0.6875rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
            $tile = 'flex items-center gap-3 rounded-xl border p-3 text-left transition';
            $tileOn = 'border-blue-500 bg-blue-50 ring-2 ring-blue-100 dark:bg-blue-500/10 dark:ring-blue-500/20';
            $tileOff = 'border-gray-200 bg-white hover:border-blue-300 hover:bg-blue-50/40 dark:border-white/10 dark:bg-transparent dark:hover:bg-white/5';
        @endphp

        {{-- View / create / edit popup: closes only through its buttons --}}
        <div id="talModal" x-show="mode" x-cloak class="itm sf-field fixed inset-0 z-[60] flex items-center justify-center p-4"
            :class="mode === 'view' ? 'tal-view' : (form.eid ? 'tal-edit' : '')">
            <div class="itm-dialog flex max-h-[94vh] w-full flex-col overflow-hidden bg-white dark:bg-[#0f172a]"
                :class="mode === 'view' ? 'max-w-3xl' : 'max-w-5xl'">
                <div class="itm-head">
                    <div>
                        <h2 class="text-base!" x-text="mode === 'view' ? 'Detail Tenant Activity Log' : (form.eid ? 'Ubah Tenant Activity Log' : 'Tambah Tenant Activity Log')"></h2>
                        <p x-text="mode === 'view' ? 'Informasi kegiatan tenant' : (form.eid ? 'Perbarui data kegiatan tenant.' : 'Catat kegiatan tenant beserta jadwal dan biayanya.')"></p>
                    </div>
                    <button type="button" class="itm-close inline-flex items-center justify-center" @click="dismiss()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                {{-- View --}}
                <div x-show="mode === 'view'" class="itm-body min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                    {{-- who and what --}}
                    <div class="{{ $card }} flex items-center gap-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-600 text-lg font-bold text-white shadow-sm" x-text="initials(current.tenant_name)"></span>
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-lg font-bold leading-6 text-gray-900 dark:text-white" x-text="current.tenant_name || '-'"></p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="current.tenant_info"></p>
                            <p x-show="current.docnbr" class="mt-1 text-xs font-semibold text-blue-600 dark:text-blue-300" x-text="current.docnbr"></p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                    <i class="fa-solid fa-tag text-[0.625rem] text-gray-400"></i><span x-text="current.activity_type || '-'"></span>
                                </span>
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset" :class="period(current)[1]" x-text="period(current)[0]"></span>
                            </div>
                        </div>
                    </div>

                    {{-- when, where, how many --}}
                    <div class="grid gap-4 sm:grid-cols-4">
                        <div class="{{ $card }} min-w-0 sm:col-span-2">
                            <div class="flex items-center gap-3">
                                <span class="{{ $badge }}"><i class="fa-solid fa-calendar-days"></i></span>
                                <div class="min-w-0">
                                    <p class="{{ $caption }}">Tanggal</p>
                                    <p class="text-sm font-bold text-gray-800 dark:text-gray-100"
                                        x-text="current.date_mode === 'S' && current.dates.length > 1 ? dayCount(current) + ' tanggal tertentu' : when(current)"></p>
                                    <p class="text-xs text-gray-400" x-show="current.date_mode !== 'S' || current.dates.length < 2" x-text="dayCount(current) + ' hari'"></p>
                                </div>
                            </div>
                            <div x-show="current.date_mode === 'S' && current.dates.length > 1" class="mt-3 flex flex-wrap gap-1.5">
                                <template x-for="d in current.dates" :key="d">
                                    <span class="rounded-md bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300" x-text="pretty(d)"></span>
                                </template>
                            </div>
                        </div>
                        <div class="{{ $card }} flex min-w-0 items-center gap-3">
                            <span class="{{ $badge }}"><i class="fa-solid fa-layer-group"></i></span>
                            <div class="min-w-0">
                                <p class="{{ $caption }}">Floor</p>
                                <p class="break-words text-sm font-bold text-gray-800 dark:text-gray-100" x-text="current.floor || '-'"></p>
                            </div>
                        </div>
                        <div class="{{ $card }} flex min-w-0 items-center gap-3">
                            <span class="{{ $badge }}"><i class="fa-solid fa-users"></i></span>
                            <div class="min-w-0">
                                <p class="{{ $caption }}">Pengunjung</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100" x-text="current.visitor_count === null || current.visitor_count === '' ? '-' : thousands(current.visitor_count) + ' orang'"></p>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $card }}">
                        <p class="{{ $caption }} mb-2"><i class="fa-solid fa-align-left mr-1.5 text-blue-600 dark:text-blue-300"></i>Activity Description</p>
                        <p class="whitespace-pre-line break-words text-sm leading-6" :class="current.description ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400'"
                            x-text="current.description || 'Tidak ada deskripsi.'"></p>
                    </div>

                    <div class="{{ $card }}">
                        <div class="flex items-center justify-between gap-3">
                            <p class="{{ $caption }}"><i class="fa-solid fa-wallet mr-1.5 text-blue-600 dark:text-blue-300"></i>Chargeable</p>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                                :class="current.chargeable === 'C' ? 'bg-green-50 text-green-700 ring-green-200 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/30' : (current.chargeable === 'F' ? 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/30' : 'bg-gray-50 text-gray-500 ring-gray-200 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10')"
                                x-text="current.chargeable_label || 'Belum ditentukan'"></span>
                        </div>
                        <div x-show="current.chargeable === 'C'" class="mt-3 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-green-100 bg-green-50/60 px-4 py-3 dark:border-green-500/20 dark:bg-green-500/10">
                                <div>
                                    <p class="{{ $caption }}">Nominal</p>
                                    <p class="text-xl font-bold tabular-nums text-green-700 dark:text-green-300" x-text="'Rp ' + thousands(current.nominal)"></p>
                                </div>
                                <span class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm dark:bg-white/10 dark:text-gray-100" x-text="current.charge_type_label"></span>
                            </div>
                            <div>
                                <p class="{{ $caption }} mb-1">Remarks (produk / voucher)</p>
                                <p class="whitespace-pre-line break-words text-sm leading-6" :class="current.remarks ? 'text-gray-800 dark:text-gray-200' : 'text-gray-400'" x-text="current.remarks || '-'"></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-x-5 gap-y-1 px-1 text-xs text-gray-400">
                        <span><i class="fa-solid fa-user-pen mr-1.5"></i><span x-text="'Dibuat oleh ' + current.created_by + ', ' + current.created_at"></span></span>
                        <span x-show="current.updated_by"><i class="fa-solid fa-clock-rotate-left mr-1.5"></i><span x-text="'Diubah oleh ' + current.updated_by + ', ' + current.updated_at"></span></span>
                    </div>
                </div>

                {{-- Form --}}
                <form id="talForm" x-show="mode === 'form'" @submit.prevent="save()" class="itm-body min-h-0 flex-1 overflow-y-auto p-5">
                    <p x-show="err" x-ref="err" class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i><span x-text="err"></span>
                    </p>

                    <div class="grid items-start gap-4 lg:grid-cols-12">
                        <div class="min-w-0 space-y-4 lg:col-span-7">
                            {{-- who and what --}}
                            <div class="{{ $card }}">
                                <div class="mb-4 flex items-center gap-3">
                                    <span class="{{ $badge }}"><i class="fa-solid fa-store"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Informasi kegiatan</p>
                                        <p class="text-xs text-gray-400">Tenant, lantai dan jenis kegiatan</p>
                                    </div>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="min-w-0 sm:col-span-2">
                                        <label for="talTenant" class="mb-1.5 block">Tenant Name <span class="text-red-500">*</span></label>
                                        <select id="talTenant" x-ref="tenant" style="width: 100%"><option></option></select>
                                    </div>
                                    <div class="min-w-0">
                                        <label for="talFloor" class="mb-1.5 block">Floor</label>
                                        <select id="talFloor" x-ref="floor" style="width: 100%"></select>
                                    </div>
                                    <div class="min-w-0">
                                        <label for="talType" class="mb-1.5 block">Activity Type <span class="text-red-500">*</span></label>
                                        <select id="talType" x-ref="type" style="width: 100%"></select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="talDescription" class="mb-1.5 block">Activity Description</label>
                                        <textarea id="talDescription" x-model="form.description" rows="4" maxlength="5000" class="w-full px-3 py-2" placeholder="Ceritakan kegiatan yang dilakukan tenant..."></textarea>
                                        <p class="mt-1 text-right text-[0.6875rem] text-gray-400" x-text="(form.description || '').length + ' / 5000'"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- cost --}}
                            <div class="{{ $card }}">
                                <div class="mb-4 flex items-center gap-3">
                                    <span class="{{ $badge }}"><i class="fa-solid fa-wallet"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Chargeable</p>
                                        <p class="text-xs text-gray-400">Opsional, klik lagi untuk mengosongkan</p>
                                    </div>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    @foreach ($chargeable as $key => $label)
                                        <button type="button" @click="pick('chargeable', '{{ $key }}')" :aria-pressed="form.chargeable === '{{ $key }}'"
                                            class="{{ $tile }}" :class="form.chargeable === '{{ $key }}' ? '{{ $tileOn }}' : '{{ $tileOff }}'">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm transition"
                                                :class="form.chargeable === '{{ $key }}' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-300'"><i class="fa-solid {{ $tiles['chargeable'][$key][0] }}"></i></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $label }}</span>
                                                <span class="block text-[0.6875rem] text-gray-400">{{ $tiles['chargeable'][$key][1] }}</span>
                                            </span>
                                            <i class="fa-solid fa-circle-check text-blue-600 dark:text-blue-300" x-show="form.chargeable === '{{ $key }}'"></i>
                                        </button>
                                    @endforeach
                                </div>

                                {{-- only for a charged activity --}}
                                <div x-show="form.chargeable === 'C'" x-transition.opacity class="mt-4 space-y-4 border-t border-dashed border-gray-200 p-4 dark:border-white/10">
                                    <div>
                                        <span class="{{ $caption }} mb-1.5 block">Barter / Compensation <span class="text-red-500">*</span></span>
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            @foreach ($chargeTypes as $key => $label)
                                                <button type="button" @click="pick('charge_type', '{{ $key }}')" :aria-pressed="form.charge_type === '{{ $key }}'"
                                                    class="{{ $tile }}" :class="form.charge_type === '{{ $key }}' ? '{{ $tileOn }}' : '{{ $tileOff }}'">
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm transition"
                                                        :class="form.charge_type === '{{ $key }}' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-300'"><i class="fa-solid {{ $tiles['charge_type'][$key][0] }}"></i></span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $label }}</span>
                                                        <span class="block text-[0.6875rem] text-gray-400">{{ $tiles['charge_type'][$key][1] }}</span>
                                                    </span>
                                                    <i class="fa-solid fa-circle-check text-blue-600 dark:text-blue-300" x-show="form.charge_type === '{{ $key }}'"></i>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div>
                                        <label for="talNominal" class="mb-1.5 block">Nominal (Rp) <span class="text-red-500">*</span></label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-gray-400">Rp</span>
                                            <input id="talNominal" type="text" inputmode="numeric" maxlength="19" class="tal-money w-full tabular-nums" placeholder="0" :value="thousands(form.nominal)"
                                                @input="form.nominal = $event.target.value.replace(/\D/g, '').slice(0, 15); $event.target.value = thousands(form.nominal)">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="talRemarks" class="mb-1.5 block">Remarks (produk / voucher)</label>
                                        <textarea id="talRemarks" x-model="form.remarks" rows="3" maxlength="5000" class="w-full px-3 py-2" placeholder="Nama produk, jumlah voucher, dan catatan lain..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="min-w-0 space-y-4 lg:col-span-5">
                            {{-- when --}}
                            <div class="{{ $card }}">
                                <div class="mb-4 flex items-center gap-3">
                                    <span class="{{ $badge }}"><i class="fa-solid fa-calendar-days"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Jadwal</p>
                                        <p class="text-xs text-gray-400" x-text="form.date_mode === 'S' ? 'Pilih satu atau beberapa hari' : 'Pilih tanggal mulai dan selesai'"></p>
                                    </div>
                                </div>
                                <span class="{{ $caption }} mb-1.5 block">Tanggal <span class="text-red-500">*</span></span>
                                <div class="mb-2 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                                    <template x-for="m in [['R', 'Rentang tanggal'], ['S', 'Tanggal tertentu']]" :key="m[0]">
                                        <button type="button" @click="setDateMode(m[0])" x-text="m[1]" :aria-pressed="form.date_mode === m[0]"
                                            class="h-8 rounded-md text-xs font-semibold transition"
                                            :class="form.date_mode === m[0] ? 'bg-white text-blue-600 shadow-sm dark:bg-blue-600 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"></button>
                                    </template>
                                </div>
                                <div class="relative">
                                    <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                                    <input x-ref="date" type="text" readonly class="tal-date w-full" placeholder="Pilih tanggal" aria-label="Tanggal">
                                    <span x-show="dayCount(form)" x-text="dayCount(form) + ' hari'" class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 rounded-md bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-600 dark:bg-blue-500/10 dark:text-blue-300"></span>
                                </div>
                                <div x-show="form.date_mode === 'S' && form.dates.length" class="mt-3 flex max-h-28 flex-wrap gap-1.5 overflow-y-auto">
                                    <template x-for="d in form.dates" :key="d">
                                        <span class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 py-1 pl-2 pr-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                                            <span x-text="pretty(d)"></span>
                                            <button type="button" @click="removeDate(d)" :aria-label="'Hapus ' + pretty(d)" class="flex h-4 w-4 items-center justify-center rounded text-[0.625rem] transition hover:bg-blue-600 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            {{-- visitors --}}
                            <div class="{{ $card }}">
                                <div class="mb-4 flex items-center gap-3">
                                    <span class="{{ $badge }}"><i class="fa-solid fa-users"></i></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">Pengunjung</p>
                                        <p class="text-xs text-gray-400">Orang yang hadir di kegiatan</p>
                                    </div>
                                </div>
                                <label for="talVisitor" class="mb-1.5 block">Jumlah Pengunjung (orang)</label>
                                <div class="relative">
                                    <i class="fa-solid fa-user-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                                    <input id="talVisitor" type="text" inputmode="numeric" maxlength="8" class="tal-visitor w-full" placeholder="0" :value="form.visitor_count"
                                        @input="form.visitor_count = $event.target.value = $event.target.value.replace(/\D/g, '')">
                                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400">orang</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="itm-foot flex items-center justify-between gap-3 px-5 py-3.5">
                    <div class="min-w-0">
                        <button type="button" x-show="mode === 'view' && current.can_delete" @click="remove()" :disabled="busy"
                            class="inline-flex items-center gap-2 border border-red-200 bg-red-50 px-4 text-sm text-red-700 transition hover:bg-red-100 disabled:opacity-60 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                            <i class="fa-solid fa-trash"></i> Hapus
                        </button>
                        <p x-show="mode === 'view' && !current.can_edit" class="text-xs text-gray-400"><i class="fa-solid fa-lock mr-1.5"></i>Hanya pembuat yang dapat mengubah atau menghapus</p>
                        <p x-show="mode === 'view' && current.can_edit && !current.can_delete" class="text-xs text-gray-400"><i class="fa-solid fa-lock mr-1.5"></i>Tidak dapat dihapus setelah tanggal kegiatan terlewati</p>
                        <p x-show="mode === 'form'" class="text-xs text-gray-400"><span class="text-red-500">*</span> Wajib diisi</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="itm-btn" @click="cancel()" x-text="mode === 'view' ? 'Tutup' : 'Batal'"></button>
                        <button type="button" x-show="mode === 'view' && current.can_edit" class="itm-primary" @click="openEdit()"><i class="fa-solid fa-pen"></i> Ubah</button>
                        <button type="submit" form="talForm" x-show="mode === 'form'" class="itm-primary" :disabled="busy">
                            <i class="fa-solid" :class="busy ? 'fa-circle-notch fa-spin' : 'fa-check'"></i><span x-text="busy ? 'Menyimpan…' : (form.eid ? 'Simpan perubahan' : 'Simpan')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function tenantActivityLog() {
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cols = ['docnbr', 'date', 'tenant', 'floor', 'activity_type', '', 'visitor_count', 'chargeable', '', 'created_by'];
            const baseUrl = '{{ route('tenantsupport.activitylog') }}';
            const showUrl = '{{ url('showactivity') }}'; // the address of one entry: showUrl/eid
            const dataUrl = '{{ route('tenantsupport.activitylog.data') }}';
            const tenantUrl = '{{ route('tenantsupport.activitylog.tenants') }}';
            const csrf = '{{ csrf_token() }}';
            // date-only maths in UTC, so the local time zone never moves a day
            const utc = (day) => new Date(day + 'T00:00:00Z');
            const pretty = (day) => utc(day).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
            const localDay = () => new Date().toLocaleDateString('en-CA'); // Y-m-d in local time
            const thousands = (v) => v === '' || v === null || v === undefined ? '' : Number(v).toLocaleString('id-ID');
            const dayCount = (r) => {
                if (r.date_mode === 'S') return (r.dates || []).length;
                return r.start_date && r.end_date ? Math.round((utc(r.end_date) - utc(r.start_date)) / 86400000) + 1 : 0;
            };
            const runsToday = (r) => {
                const today = localDay();
                return r.date_mode === 'S' ? r.dates.includes(today) : r.start_date <= today && today <= r.end_date;
            };
            const blank = () => ({ eid: '', date_mode: 'R', start_date: '', end_date: '', dates: [], tenantid: null, floorid: '', activitytypeid: '',
                description: '', visitor_count: '', chargeable: '', charge_type: '', nominal: '', remarks: '' });
            // library objects stay outside the Alpine data: a reactive proxy breaks them
            let dt = null;
            let picker = null;

            // the Date cell: the period (or the next chosen day), with the number of days under it
            const dateCell = (r) => {
                let text = pretty(r.start_date);
                if (r.date_mode === 'S') {
                    const next = r.dates.find((d) => d >= localDay()) || r.dates[r.dates.length - 1];
                    if (next) text = pretty(next) + (r.dates.length > 1 ? ' +' + (r.dates.length - 1) : '');
                } else if (r.end_date !== r.start_date) {
                    text += ' - ' + pretty(r.end_date);
                }
                return esc(text);
            };

            // the Duration cell: number of days, plus a "Hari ini" pill while it is running
            const durationCell = (r) => {
                const today = runsToday(r) ? '<span class="rounded-full bg-green-100 px-2 py-0.5 text-[0.6875rem] font-semibold text-green-700 dark:bg-green-500/10 dark:text-green-300">Hari ini</span>' : '';
                return `<span class="flex items-center justify-center gap-2 whitespace-nowrap"><span>${dayCount(r)} hari</span>${today}</span>`;
            };

            return {
                types: @json($types),
                floors: @json($floors),
                f: { allsites: '', tenantid: '', status: 'upcoming', typeid: '', siteid: '', floorid: '' },
                counts: {}, mode: null, current: blank(), form: blank(), busy: false, err: '',
                thousands: thousands,
                dayCount: dayCount,
                pretty: pretty,

                init() {
                    const self = this;
                    dt = $('#activityLogTable').DataTable({
                        serverSide: true,
                        processing: true,
                        searchDelay: 400,
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
                        order: [], // the server default: nearest upcoming first
                        dom: '<"dt-toolbar"l f>rtip',
                        ajax(d, cb) {
                            const o = d.order[0];
                            const p = new URLSearchParams({
                                ...self.f,
                                search: d.search.value || '',
                                sort: o ? cols[o.column] : '',
                                dir: o ? o.dir : '',
                                page: d.length > 0 ? Math.floor(d.start / d.length) + 1 : 1,
                                per_page: d.length,
                            });
                            fetch(dataUrl + '?' + p, { headers: { Accept: 'application/json' } })
                                .then(r => r.ok ? r.json() : Promise.reject(r))
                                .then(j => {
                                    self.counts = j.counts;
                                    cb({ draw: d.draw, recordsTotal: j.total, recordsFiltered: j.total, data: j.data });
                                })
                                .catch(() => cb({ draw: d.draw, recordsTotal: 0, recordsFiltered: 0, data: [], error: 'Failed to load' }));
                        },
                        columns: [
                            { data: 'docnbr', render: (v, t, r) => `<a href="${showUrl}/${r.eid}" class="doc-link"><span class="${window.listCls.doc}">${window.listDocText(esc(v || '—'))}</span></a>` },
                            { data: null, render: (v, t, r) => dateCell(r) },
                            { data: 'tenant', render: v => esc(v || '—') },
                            { data: 'floor', render: v => esc(v || '—') },
                            { data: 'activity_type', render: v => esc(v || '—') },
                            { data: 'description', orderable: false, render: v => `<span class="block max-w-xs truncate" title="${esc(v)}">${esc(v || '—')}</span>` },
                            { data: 'visitor_count', render: v => v === null ? '—' : thousands(v) },
                            { data: 'chargeable', render: (v, t, r) => !v ? '—'
                                : window.listBadge(v === 'C' ? 'green' : 'sky', esc(r.chargeable_label), true)
                                    + (v === 'C' ? `<span class="mt-1 block whitespace-nowrap text-[0.6875rem] text-gray-400">${esc(r.charge_type_label)} · Rp ${thousands(r.nominal)}</span>` : '') },
                            { data: null, orderable: false, render: (v, t, r) => durationCell(r) },
                            { data: 'created_by', render: v => esc(v || '—') },
                        ],
                    });
                    $('#activityLogTable tbody').on('click', 'tr', function (e) {
                        const link = e.target.closest('a.doc-link');
                        if (link && (e.ctrlKey || e.metaKey || e.shiftKey || e.button)) return; // new tab / window: let the link work
                        if (link) e.preventDefault();
                        const r = dt.row(this).data();
                        if (r) self.openView(r);
                    });
                    this.$nextTick(() => this.initSelects());
                    // the address follows the popup: the entry's own link while it is open
                    this.$watch('mode', (m) => {
                        const eid = m === 'view' ? this.current.eid : (m === 'form' ? this.form.eid : '');
                        const url = eid ? showUrl + '/' + eid : baseUrl;
                        if (location.href.split(/[?#]/)[0] !== url) history.replaceState(null, '', url);
                    });
                    const opened = @json($openEntry ?? null);
                    if (opened) this.openView(opened);
                },
                reload(keepPage = false) { dt && dt.ajax.reload(null, !keepPage); },
                setStatus(s) { this.f.status = s; this.reload(); },

                async send(method, url, body) {
                    const res = await fetch(url, {
                        method: method,
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Permintaan gagal.');
                    return json;
                },

                // ---- view ----
                when(r) {
                    if (!r.start_date) return '';
                    if (r.date_mode === 'S') return r.dates.map(pretty).join(', ');
                    return r.start_date === r.end_date ? pretty(r.start_date) : pretty(r.start_date) + ' - ' + pretty(r.end_date);
                },
                // where the activity stands today: [label, pill classes]
                period(r) {
                    if (!r.start_date) return ['', ''];
                    if (runsToday(r)) return ['Hari ini', 'bg-green-50 text-green-700 ring-green-200 dark:bg-green-500/10 dark:text-green-300 dark:ring-green-500/30'];
                    return r.end_date < localDay()
                        ? ['Past Event', 'bg-yellow-50 text-yellow-700 ring-yellow-200 dark:bg-yellow-500/10 dark:text-yellow-300 dark:ring-yellow-500/30']
                        : ['Upcoming Event', 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/30'];
                },
                initials(name) {
                    return String(name || '').trim().split(/\s+/).slice(0, 2).map((w) => w.charAt(0)).join('').toUpperCase();
                },
                openView(row) {
                    this.current = JSON.parse(JSON.stringify(row));
                    this.err = '';
                    this.mode = 'view';
                },

                // ---- form ----
                initSelects() {
                    $(this.$refs.tenant).select2({
                        width: '100%',
                        placeholder: '— Pilih tenant · ketik untuk mencari —',
                        allowClear: true,
                        ajax: { url: tenantUrl, dataType: 'json', delay: 250, data: (p) => ({ q: p.term || '', page: p.page || 1 }) },
                        templateResult: (item) => item.meta
                            ? $('<div>').append($('<div class="truncate">').text(item.text), $('<div class="truncate text-xs opacity-60">').text(item.meta))
                            : item.text,
                        language: { searching: () => 'Mencari…', loadingMore: () => 'Memuat…', noResults: () => 'Tenant tidak ditemukan', errorLoading: () => 'Tenant gagal dimuat' },
                    })
                        .on('change', (e) => { this.form.tenantid = e.target.value || null; })
                        // picking a tenant fills its floor
                        .on('select2:select', (e) => { if (e.params.data.floorid) this.setFloor(e.params.data.floorid); });

                    const plain = { width: '100%', placeholder: '— Pilih —', allowClear: true };
                    $(this.$refs.floor).select2(plain)
                        .on('change', (e) => { this.form.floorid = e.target.value || ''; });
                    $(this.$refs.type).select2({ ...plain, allowClear: false })
                        .on('change', (e) => { this.form.activitytypeid = e.target.value || ''; });
                },
                // active rows, plus the retired one an older entry still has
                fill(ref, rows, label, id) {
                    const $select = $(this.$refs[ref]);
                    $select.empty().append(new Option('', ''));
                    rows.filter((r) => r.status === 'A' || String(r.id) === String(id))
                        .forEach((r) => $select.append(new Option(r[label], r.id, false, String(r.id) === String(id))));
                    $select.trigger('change');
                },
                setFloor(id) { this.fill('floor', this.floors, 'floor', id); },
                setTenant(id, text) {
                    const $select = $(this.$refs.tenant);
                    $select.empty().append(new Option('', ''));
                    if (id) $select.append(new Option(text || 'Tenant #' + id, id, true, true));
                    $select.trigger('change');
                },

                // date field: one range, or any number of single days
                buildPicker() {
                    if (picker) picker.destroy();
                    this.$refs.date.value = ''; // or the new picker would read the old text as dates
                    const specific = this.form.date_mode === 'S';
                    const day = (d) => picker.formatDate(d, 'Y-m-d');
                    picker = flatpickr(this.$refs.date, {
                        mode: specific ? 'multiple' : 'range',
                        dateFormat: 'd M Y',
                        conjunction: ', ',
                        locale: { rangeSeparator: ' - ' },
                        disableMobile: true,
                        onChange: (selected) => {
                            if (specific) {
                                this.form.dates = selected.map(day).sort();
                                return;
                            }
                            this.form.start_date = selected.length ? day(selected[0]) : '';
                            this.form.end_date = selected.length ? day(selected[selected.length - 1]) : '';
                        },
                        // one click and close means a one-day activity (flatpickr would clear it)
                        onClose: (selected, text, instance) => {
                            if (!specific && selected.length === 1) instance.setDate([selected[0], selected[0]], true);
                        },
                    });
                    const parse = (d) => picker.parseDate(d, 'Y-m-d');
                    const chosen = specific ? this.form.dates : [this.form.start_date, this.form.end_date].filter(Boolean);
                    if (!chosen.length) return;
                    picker.setDate(chosen.map(parse), false);
                    // a one-day range reads as that single date
                    if (!specific && this.form.start_date === this.form.end_date) this.$refs.date.value = picker.formatDate(parse(this.form.start_date), 'd M Y');
                },
                setDateMode(mode) {
                    if (this.form.date_mode === mode) return;
                    if (mode === 'S') {
                        // a one-day range carries over; a longer one is picked again
                        this.form.dates = this.form.start_date && this.form.start_date === this.form.end_date ? [this.form.start_date] : [];
                    } else {
                        this.form.start_date = this.form.dates[0] || '';
                        this.form.end_date = this.form.dates[this.form.dates.length - 1] || '';
                    }
                    this.form.date_mode = mode;
                    this.buildPicker();
                },

                // chargeable and charge type tiles; a second click empties the optional one
                pick(field, value) {
                    this.form[field] = field === 'chargeable' && this.form[field] === value ? '' : value;
                },
                removeDate(day) {
                    this.form.dates = this.form.dates.filter((d) => d !== day);
                    this.buildPicker();
                },
                openForm(form, tenantText) {
                    this.err = '';
                    this.form = form;
                    this.mode = 'form';
                    // the selects report back to the form while they are filled, so read the values first
                    const { tenantid, floorid, activitytypeid } = form;
                    this.$nextTick(() => {
                        this.setTenant(tenantid, tenantText);
                        this.setFloor(floorid);
                        this.fill('type', this.types, 'name', activitytypeid);
                        this.buildPicker();
                    });
                },
                openCreate() {
                    const today = localDay();
                    this.openForm({ ...blank(), start_date: today, end_date: today }, '');
                },
                openEdit() {
                    const form = Object.fromEntries(Object.keys(blank()).map((k) => [k, this.current[k] ?? '']));
                    form.tenantid = this.current.tenantid;
                    form.dates = [...this.current.dates];
                    this.openForm(form, this.current.tenant);
                },
                // Batal: leaving an edit goes back to the entry
                cancel() {
                    if (this.busy) return;
                    this.mode = this.mode === 'form' && this.form.eid ? 'view' : null;
                    if (picker) picker.close();
                },
                // X: always closes the popup
                dismiss() {
                    if (this.busy) return;
                    this.mode = null;
                    if (picker) picker.close();
                },
                fail(message) {
                    this.err = message;
                    this.$nextTick(() => this.$refs.err.scrollIntoView({ block: 'nearest' }));
                },
                async save() {
                    if (this.busy) return;
                    const { eid, ...data } = this.form;
                    if (!dayCount(data)) return this.fail('Pilih Tanggal.');
                    if (!data.tenantid) return this.fail('Pilih Tenant Name.');
                    if (!data.activitytypeid) return this.fail('Pilih Activity Type.');
                    if (data.chargeable === 'C' && !data.charge_type) return this.fail('Pilih Barter / Compensation.');
                    if (data.chargeable === 'C' && data.nominal === '') return this.fail('Isi Nominal.');
                    ['floorid', 'visitor_count', 'chargeable', 'charge_type', 'nominal'].forEach((k) => { if (data[k] === '') data[k] = null; });

                    this.busy = true;
                    this.err = '';
                    try {
                        const json = await this.send(eid ? 'PUT' : 'POST', eid ? baseUrl + '/' + eid : baseUrl, data);
                        toastr.success(json.message);
                        if (eid) {
                            this.openView(json.data);
                            this.reload(true);
                        } else {
                            this.mode = null;
                            // show the tab the new entry is in
                            const period = json.data.end_date < localDay() ? 'past' : 'upcoming';
                            if (this.f.status === 'all') this.reload();
                            else this.setStatus(period);
                        }
                    } catch (e) { this.fail(e.message); } finally { this.busy = false; }
                },
                async remove() {
                    const answer = await Swal.fire({
                        icon: 'warning',
                        title: 'Hapus activity log ini?',
                        text: [this.current.activity_type, this.current.tenant].filter(Boolean).join(' · '),
                        showCancelButton: true,
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc2626',
                    });
                    if (!answer.isConfirmed) return;

                    this.busy = true;
                    try {
                        const json = await this.send('DELETE', baseUrl + '/' + this.current.eid);
                        this.mode = null;
                        toastr.success(json.message);
                        this.reload(true);
                    } catch (e) {
                        toastr.error(e.message);
                    } finally {
                        this.busy = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>
