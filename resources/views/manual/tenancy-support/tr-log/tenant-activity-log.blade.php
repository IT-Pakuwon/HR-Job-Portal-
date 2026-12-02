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
                    <span x-show="lang==='en'">Tenant Activity Log records activities a tenant carries out in the mall, such as promotions or events, together with any charge or compensation that applies.</span>
                    <span x-show="lang==='id'">Tenant Activity Log mencatat kegiatan yang dilakukan tenant di mal, seperti promosi atau acara, beserta biaya atau kompensasi yang berlaku.</span>
                </p>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Access is strictly for users with the <strong>ACCESSTR</strong> role; an administrator without it gets "403". You see your own entries and those of tenants on your sites. Only the creator can edit or delete an entry.</span>
                    <span x-show="lang==='id'">Akses khusus untuk user dengan role <strong>ACCESSTR</strong>; administrator tanpa role ini mendapat "403". Anda melihat entri sendiri dan entri tenant di site Anda. Hanya pembuat yang dapat mengubah atau menghapus entri.</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The list has three tabs: <strong>Upcoming Event</strong> (end date today or later, the default), <strong>Past Event</strong> and <strong>All</strong>.</span>
                    <span x-show="lang==='id'">Daftar memiliki tiga tab: <strong>Upcoming Event</strong> (tanggal selesai hari ini atau setelahnya, default), <strong>Past Event</strong> dan <strong>All</strong>.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Creating an Entry</span>
                    <span x-show="lang==='id'">2. Membuat Entri</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Click the add button.</span>
                        <span x-show="lang==='id'">Klik tombol tambah.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Choose the tenant, the activity type and the date(s).</span>
                        <span x-show="lang==='id'">Pilih tenant, jenis aktivitas dan tanggal.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Choose the <strong>Charge</strong>: <strong>Barter</strong> or <strong>Compensation</strong>. The <strong>Nominal</strong> is then required.</span>
                        <span x-show="lang==='id'">Pilih <strong>Charge</strong>: <strong>Barter</strong> atau <strong>Compensation</strong>. <strong>Nominal</strong> kemudian wajib diisi.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Add <strong>Remarks</strong> and save.</span>
                        <span x-show="lang==='id'">Tambahkan <strong>Remarks</strong> lalu simpan.</span>
                    </li>
                </ol>
            </div>
        </div>
    </section>

</div>
