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
                    <span x-show="lang==='en'">Violation Log records rule violations by tenants, the action taken and photo evidence.</span>
                    <span x-show="lang==='id'">Violation Log mencatat pelanggaran aturan oleh tenant, tindakan yang diambil dan bukti foto.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: <strong>ACCESSTR</strong> or an administrator. You see your own entries and those of tenants on your sites. Only the creator can edit or delete an entry. The Tenant Name list only contains tenants of your own companies.</span>
                    <span x-show="lang==='id'">Akses: <strong>ACCESSTR</strong> atau administrator. Anda melihat entri sendiri dan entri tenant di site Anda. Hanya pembuat yang dapat mengubah atau menghapus entri. Daftar Tenant Name hanya berisi tenant dari company Anda sendiri.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Recording a Violation</span>
                    <span x-show="lang==='id'">2. Mencatat Pelanggaran</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Date</strong> —
                        <span x-show="lang==='en'">When the violation happened.</span>
                        <span x-show="lang==='id'">Kapan pelanggaran terjadi.</span>
                    </li>
                    <li>
                        <strong>Tenant Name, Floor</strong> —
                        <span x-show="lang==='en'">Who and where.</span>
                        <span x-show="lang==='id'">Siapa dan di mana.</span>
                    </li>
                    <li>
                        <strong>Violation Category</strong> —
                        <span x-show="lang==='en'">Chosen from the violation categories list.</span>
                        <span x-show="lang==='id'">Dipilih dari daftar kategori pelanggaran.</span>
                    </li>
                    <li>
                        <strong>Take Action</strong> —
                        <span x-show="lang==='en'"><strong>Charge</strong> or <strong>Warning</strong>.</span>
                        <span x-show="lang==='id'"><strong>Charge</strong> atau <strong>Warning</strong>.</span>
                    </li>
                    <li>
                        <strong>Remarks</strong> —
                        <span x-show="lang==='en'">Details.</span>
                        <span x-show="lang==='id'">Rincian.</span>
                    </li>
                    <li>
                        <strong>Photos</strong> —
                        <span x-show="lang==='en'">Optional, up to 10 JPG / PNG files. They are shrunk in the browser before upload.</span>
                        <span x-show="lang==='id'">Opsional, maksimal 10 file JPG / PNG. Foto diperkecil di browser sebelum diunggah.</span>
                    </li>
                </ul>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Take Action is only a record. It does not by itself warn the tenant; to block a tenant from creating permits, use Master Data > Warning.</span>
                    <span x-show="lang==='id'">Take Action hanya berupa catatan. Ini tidak otomatis memberi peringatan kepada tenant; untuk memblokir tenant membuat izin, gunakan Master Data > Warning.</span>
                </div>
            </div>
        </div>
    </section>

</div>
