<x-app-layout>
    <x-ga-styles />
    <div x-data="deliveryMessenger()" x-init="init()" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-sky-600 text-white"><i class="fa-solid fa-truck" aria-hidden="true"></i></span><div><h1 class="text-base font-bold text-gray-800 dark:text-gray-100">Delivery Messanger</h1><p class="text-xs text-gray-500 dark:text-gray-400">Jadwal dan rincian permintaan pengiriman</p></div></div>
        </div>
        <div class="fc-skin fc-modern rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <p x-show="error" x-text="error" role="alert" class="mb-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>
            <div x-ref="calendar"></div>
        </div>
        <div x-show="open" x-cloak @keydown.escape.window="open = false" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-3" role="dialog" aria-modal="true" aria-labelledby="delivery-title">
            <div @click.outside="open = false" class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl bg-white shadow-xl dark:bg-gray-900">
                <div class="flex items-center justify-between border-b p-5 dark:border-white/10"><div><h2 id="delivery-title" class="font-bold">Detail Pengiriman</h2><p class="text-sm text-slate-500" x-text="data?.header?.deliveryreqid || ''"></p></div><button type="button" @click="open = false" aria-label="Tutup" class="px-2 text-2xl">&times;</button></div>
                <div class="space-y-5 overflow-y-auto p-5"><p x-show="loading">Memuat data...</p><p x-show="detailError" x-text="detailError" role="alert" class="text-sm text-red-600"></p><template x-if="data"><div class="space-y-5">
                    <div class="grid gap-4 rounded-lg bg-slate-50 p-4 text-sm dark:bg-white/5 sm:grid-cols-2 lg:grid-cols-3"><template x-for="field in [['Tanggal', data.header.deliveryreqdate?.slice(0,10)], ['Kategori', data.category], ['Peminta', data.header.user_peminta], ['Company', data.header.cpny_id], ['Department', data.header.department_id], ['Status', data.header.status], ['Status Pekerjaan', data.header.status_pekerjaan], ['Keterangan', data.header.deliveryreq_descr]]"><div><span class="text-slate-500" x-text="field[0]"></span><p class="mt-1 font-semibold" x-text="field[1] || '-'"></p></div></template></div>
                    <div><h3 class="mb-3 font-bold">Detail Pengiriman</h3><div class="overflow-x-auto rounded-lg border dark:border-white/10"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 dark:bg-white/5"><tr><th class="p-3">No</th><th class="p-3">Referensi</th><th class="p-3">Penerima</th><th class="p-3">Alamat</th><th class="p-3">Keterangan</th><th class="p-3">PIC</th><th class="p-3">Status</th></tr></thead><tbody><template x-for="(row, index) in data.details" :key="index"><tr class="border-t dark:border-white/10"><td class="p-3" x-text="row.deliveryreqno ?? index + 1"></td><td class="p-3" x-text="row.deliveryreq_refnbr || '-'"></td><td class="p-3" x-text="row.deliveryreq_penerima || '-'"></td><td class="p-3" x-text="row.deliveryreq_address || '-'"></td><td class="p-3" x-text="row.deliveryreq_descr || '-'"></td><td class="p-3" x-text="row.pic_delivery || '-'"></td><td class="p-3" x-text="row.status_pekerjaan || row.status || '-'"></td></tr></template><tr x-show="!data.details.length"><td colspan="7" class="p-5 text-center text-slate-500">Belum ada detail pengiriman.</td></tr></tbody></table></div></div>
                </div></template></div><div class="border-t p-4 text-right dark:border-white/10"><button type="button" @click="open = false" class="rounded-lg border px-4 py-2 text-sm">Tutup</button></div>
            </div>
        </div>
    </div>
    <script>
    function deliveryMessenger() { return {
        open:false, loading:false, data:null, error:'', detailError:'', requestId:0,
        init() {
            if (!window.FullCalendar) { this.error = 'Kalender tidak dapat dimuat. Silakan muat ulang halaman.'; return; }
            const calendar = new FullCalendar.Calendar(this.$refs.calendar, {
                initialView:'dayGridMonth', height:'auto', headerToolbar:{left:'prev,next today',center:'title',right:'dayGridMonth,timeGridWeek,timeGridDay'},
                events:(info, success, failure) => { const params = new URLSearchParams({start:info.startStr,end:info.endStr}); fetch(@js(route('delivery-messenger.events'))+'?'+params,{headers:{Accept:'application/json'}}).then(r => {if(!r.ok)throw new Error();return r.json()}).then(rows => {this.error='';success(rows)}).catch(e => {this.error='Jadwal pengiriman tidak dapat dimuat. Silakan coba kembali.';failure(e)}); },
                eventClick:info => this.show(info.event.id),
            }); calendar.render();
        },
        async show(id) { const request = ++this.requestId; this.open=true; this.loading=true; this.data=null; this.detailError=''; try { const response=await fetch(@js(url('/delivery-messenger'))+'/'+encodeURIComponent(id),{headers:{Accept:'application/json'}}); if(!response.ok)throw new Error('Detail pengiriman tidak dapat dimuat.'); const data=await response.json(); if(request===this.requestId)this.data=data; } catch(e) {if(request===this.requestId)this.detailError=e.message;} finally {if(request===this.requestId)this.loading=false;} }
    }; }
    </script>
</x-app-layout>
