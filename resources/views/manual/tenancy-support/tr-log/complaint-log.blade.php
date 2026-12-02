<div x-data="{
    lang: localStorage.getItem('manual_lang') || 'id',
    openSection: 's1',

    setLang(v) {
        this.lang = v;
        localStorage.setItem('manual_lang', v);
    },

    toggle(section) {
        this.openSection = this.openSection === section ? null : section;
    }
}" class="max-w-9xl mx-auto space-y-6 p-6">

    <!-- ================= LANGUAGE TOGGLE ================= -->
    <div class="flex justify-end">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 dark:border-gray-700 dark:bg-gray-800">
            <button @click="setLang('id')"
                :class="lang === 'id' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-md px-4 py-1.5 text-sm font-medium transition">
                ID
            </button>
            <button @click="setLang('en')"
                :class="lang === 'en' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-md px-4 py-1.5 text-sm font-medium transition">
                EN
            </button>
        </div>
    </div>

    <!-- ================= DATA DISCLAIMER ================= -->
    <div class="rounded-xl border border-gray-300 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/40">
        <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">
            <span x-show="lang === 'en'">Information</span>
            <span x-show="lang === 'id'">Informasi</span>
        </h3>
        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
            <span x-show="lang === 'en'">
                All data shown in this manual (numbers, names, and documents) are dummy data used for illustration purposes only.
            </span>
            <span x-show="lang === 'id'">
                Seluruh data yang ditampilkan dalam manual ini (angka, nama, dan dokumen) merupakan data dummy yang digunakan hanya sebagai contoh.
            </span>
        </p>
    </div>
    <!-- ================= SECTION 1 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s1')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">1. Overview</span>
                    <span x-show="lang==='id'">1. Gambaran Umum</span>
                </span>
                <span x-text="openSection==='s1' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s1'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Complaint Log lists the complaints that tenants submit in the tenant app. Tenant Relation follows each complaint until it is completed, and can transfer it to a Work Order when a repair is needed.</span>
                    <span x-show="lang==='id'">Complaint Log menampilkan keluhan yang dikirim tenant melalui aplikasi tenant. Tenant Relation memantau setiap keluhan sampai selesai, dan dapat mentransfernya ke Work Order bila diperlukan perbaikan.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: <strong>ACCESSTR</strong> or an administrator. Complaints are limited to your sites.</span>
                    <span x-show="lang==='id'">Akses: <strong>ACCESSTR</strong> atau administrator. Keluhan dibatasi pada site Anda.</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">A complaint moves through these statuses:</span>
                    <span x-show="lang==='id'">Sebuah keluhan melewati status berikut:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Created</strong> —
                        <span x-show="lang==='en'">Submitted by the tenant.</span>
                        <span x-show="lang==='id'">Dikirim oleh tenant.</span>
                    </li>
                    <li>
                        <strong>Process</strong> —
                        <span x-show="lang==='en'">Tenant Relation is handling it.</span>
                        <span x-show="lang==='id'">Sedang ditangani Tenant Relation.</span>
                    </li>
                    <li>
                        <strong>Transfer to WO</strong> —
                        <span x-show="lang==='en'">A Work Order was created from the complaint.</span>
                        <span x-show="lang==='id'">Work Order dibuat dari keluhan.</span>
                    </li>
                    <li>
                        <strong>Done</strong> —
                        <span x-show="lang==='en'">Completed.</span>
                        <span x-show="lang==='id'">Selesai.</span>
                    </li>
                    <li>
                        <strong>Cancelled</strong> —
                        <span x-show="lang==='en'">Closed without completion.</span>
                        <span x-show="lang==='id'">Ditutup tanpa diselesaikan.</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Handling a Complaint</span>
                    <span x-show="lang==='id'">2. Menangani Keluhan</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click a complaint to open its detail. The timeline shows each step, the messages and the attachments. Use the action buttons:</span>
                    <span x-show="lang==='id'">Klik keluhan untuk membuka detailnya. Timeline menampilkan setiap langkah, pesan dan lampiran. Gunakan tombol aksi:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Process</strong> —
                        <span x-show="lang==='en'">Available while the complaint is Created. You may set the activity date.</span>
                        <span x-show="lang==='id'">Tersedia saat keluhan berstatus Created. Anda dapat mengatur tanggal aktivitas.</span>
                    </li>
                    <li>
                        <strong>Complete</strong> —
                        <span x-show="lang==='en'">Available while Process. A note is required.</span>
                        <span x-show="lang==='id'">Tersedia saat Process. Catatan wajib diisi.</span>
                    </li>
                    <li>
                        <strong>Cancel</strong> —
                        <span x-show="lang==='en'">Available while Created or Process. A note is required.</span>
                        <span x-show="lang==='id'">Tersedia saat Created atau Process. Catatan wajib diisi.</span>
                    </li>
                    <li>
                        <strong>Transfer to WO</strong> —
                        <span x-show="lang==='en'">Creates a Work Order and links it to the complaint.</span>
                        <span x-show="lang==='id'">Membuat Work Order dan menghubungkannya dengan keluhan.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Use <strong>message</strong> to chat with the tenant and <strong>upload</strong> to add files. The tenant sees the timeline in their app.</span>
                    <span x-show="lang==='id'">Gunakan <strong>message</strong> untuk chat dengan tenant dan <strong>upload</strong> untuk menambah file. Tenant melihat timeline di aplikasinya.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">After a transfer, the Work Order's progress (Approved, On Progress, Completed, Cancelled) is written to the complaint timeline automatically, so you can monitor the repair from here. The Tenant WO Jobs tab shows the linked Work Orders.</span>
                    <span x-show="lang==='id'">Setelah transfer, progres Work Order (Approved, On Progress, Completed, Cancelled) otomatis ditulis ke timeline keluhan, sehingga Anda dapat memantau perbaikan dari sini. Tab Tenant WO Jobs menampilkan Work Order yang terhubung.</span>
                </div>
            </div>
        </div>
    </section>

</div>
