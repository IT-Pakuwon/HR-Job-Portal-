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
                    <span x-show="lang==='en'">Daily Checklist is the daily log of tenant-area checks: what was found, on which floor, for which tenant, and how far the follow-up has progressed. Each entry has a status and a trail of updates.</span>
                    <span x-show="lang==='id'">Daily Checklist adalah catatan harian pengecekan area tenant: apa yang ditemukan, di lantai mana, untuk tenant mana, dan sejauh apa tindak lanjutnya. Setiap entri memiliki status dan riwayat pembaruan.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: users with the <strong>ACCESSTR</strong> role. You see your own entries and the entries of tenants on your sites. The list opens on <strong>In Progress</strong>.</span>
                    <span x-show="lang==='id'">Akses: user dengan role <strong>ACCESSTR</strong>. Anda melihat entri sendiri dan entri tenant di site Anda. Daftar terbuka pada status <strong>In Progress</strong>.</span>
                </div>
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
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click the add button and fill in the form:</span>
                    <span x-show="lang==='id'">Klik tombol tambah dan isi form:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Date</strong> —
                        <span x-show="lang==='en'">The date of the check.</span>
                        <span x-show="lang==='id'">Tanggal pengecekan.</span>
                    </li>
                    <li>
                        <strong>PIC Checklist</strong> —
                        <span x-show="lang==='en'">Filled in automatically with your name and cannot be changed.</span>
                        <span x-show="lang==='id'">Terisi otomatis dengan nama Anda dan tidak dapat diubah.</span>
                    </li>
                    <li>
                        <strong>Tenant Name</strong> —
                        <span x-show="lang==='en'">Search the tenant. Only tenants of your companies are listed.</span>
                        <span x-show="lang==='id'">Cari tenant. Hanya tenant dari company Anda yang ditampilkan.</span>
                    </li>
                    <li>
                        <strong>Floor, Subject, Deskripsi</strong> —
                        <span x-show="lang==='en'">Where it happened and what was found.</span>
                        <span x-show="lang==='id'">Lokasi kejadian dan temuan.</span>
                    </li>
                    <li>
                        <strong>Remarks</strong> —
                        <span x-show="lang==='en'">Extra notes.</span>
                        <span x-show="lang==='id'">Catatan tambahan.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">You can attach photos (JPG / JPEG / PNG) or videos, up to 5 MB each. Anyone who can see the entry can upload; only the uploader can remove a file, and nothing can be added once the entry is cancelled.</span>
                    <span x-show="lang==='id'">Anda dapat melampirkan foto (JPG / JPEG / PNG) atau video, maksimal 5 MB per file. Siapa pun yang dapat melihat entri dapat mengunggah; hanya pengunggah yang dapat menghapus file, dan tidak ada yang bisa ditambahkan setelah entri dibatalkan.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Updating the Status</span>
                    <span x-show="lang==='id'">3. Memperbarui Status</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Open an entry and use the status buttons. The stepper shows the progress:</span>
                    <span x-show="lang==='id'">Buka entri dan gunakan tombol status. Stepper menunjukkan progres:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Open</strong> —
                        <span x-show="lang==='en'">Reported, no action yet.</span>
                        <span x-show="lang==='id'">Dilaporkan, belum ada tindakan.</span>
                    </li>
                    <li>
                        <strong>In Progress</strong> —
                        <span x-show="lang==='en'">Being followed up.</span>
                        <span x-show="lang==='id'">Sedang ditindaklanjuti.</span>
                    </li>
                    <li>
                        <strong>Done</strong> —
                        <span x-show="lang==='en'">Finished. It can be reopened if needed.</span>
                        <span x-show="lang==='id'">Selesai. Dapat dibuka kembali bila perlu.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Every status change accepts an optional note, which is kept in the entry's history.</span>
                    <span x-show="lang==='id'">Setiap perubahan status dapat disertai catatan opsional, yang tersimpan di riwayat entri.</span>
                </p>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Only the creator can edit or cancel an entry, and cancelling is only possible while it is Open or In Progress. Any ACCESSTR user who can see the entry may update its status.</span>
                    <span x-show="lang==='id'">Hanya pembuat yang dapat mengubah atau membatalkan entri, dan pembatalan hanya mungkin saat status Open atau In Progress. Semua user ACCESSTR yang dapat melihat entri boleh memperbarui statusnya.</span>
                </div>
            </div>
        </div>
    </section>

</div>
