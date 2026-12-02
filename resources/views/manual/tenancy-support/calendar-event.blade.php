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
                    <span x-show="lang==='en'">Calendar Event records tenant-related activities such as inspections, meetings and tenant events, and shows them on a calendar. Upcoming and ongoing events also appear as reminders in the notification bell. It is separate from the mall Event Calendar.</span>
                    <span x-show="lang==='id'">Calendar Event mencatat kegiatan terkait tenant seperti inspeksi, rapat dan acara tenant, lalu menampilkannya di kalender. Kegiatan yang akan datang dan sedang berjalan juga muncul sebagai pengingat di lonceng notifikasi. Menu ini terpisah dari Event Calendar mall.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: users with the <strong>ACCESSTR</strong> role. Events without a tenant are visible to every ACCESSTR user; events for a tenant are visible to users of that tenant's site.</span>
                    <span x-show="lang==='id'">Akses: user dengan role <strong>ACCESSTR</strong>. Kegiatan tanpa tenant terlihat oleh semua user ACCESSTR; kegiatan untuk tenant terlihat oleh user di site tenant tersebut.</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Switch the display with the view buttons:</span>
                    <span x-show="lang==='id'">Ganti tampilan dengan tombol view:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Weekly / Monthly / Yearly</strong> —
                        <span x-show="lang==='en'">Calendar views with color markers.</span>
                        <span x-show="lang==='id'">Tampilan kalender dengan penanda warna.</span>
                    </li>
                    <li>
                        <strong>List</strong> —
                        <span x-show="lang==='en'">All events in a table.</span>
                        <span x-show="lang==='id'">Semua kegiatan dalam tabel.</span>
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
                    <span x-show="lang==='en'">2. Creating an Event</span>
                    <span x-show="lang==='id'">2. Membuat Kegiatan</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Click the add button (or click a date on the calendar).</span>
                        <span x-show="lang==='id'">Klik tombol tambah (atau klik tanggal di kalender).</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Fill in <strong>Judul Kegiatan</strong> (title) and choose the <strong>Jenis Kegiatan</strong> (event type).</span>
                        <span x-show="lang==='id'">Isi <strong>Judul Kegiatan</strong> dan pilih <strong>Jenis Kegiatan</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Pick <strong>Tanggal Kegiatan</strong>: a date range or specific dates.</span>
                        <span x-show="lang==='id'">Pilih <strong>Tanggal Kegiatan</strong>: rentang tanggal atau tanggal tertentu.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Fill in <strong>Lokasi</strong> (area / meeting point) and a marker color.</span>
                        <span x-show="lang==='id'">Isi <strong>Lokasi</strong> (area / titik kumpul) dan warna penanda.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Optional: choose a <strong>Tenant Name</strong> (search by name, unit, company or site), or <strong>Semua tenant</strong> for all tenants of your sites.</span>
                        <span x-show="lang==='id'">Opsional: pilih <strong>Tenant Name</strong> (cari berdasarkan nama, unit, perusahaan atau site), atau <strong>Semua tenant</strong> untuk seluruh tenant di site Anda.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Add a <strong>Deskripsi</strong> with details or inspection notes, then save.</span>
                        <span x-show="lang==='id'">Tambahkan <strong>Deskripsi</strong> berisi detail atau catatan inspeksi, lalu simpan.</span>
                    </li>
                </ol>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Only the person who created an event can edit or delete it. Everyone else can only view it. The tenant list only contains tenants of your own companies.</span>
                    <span x-show="lang==='id'">Hanya pembuat kegiatan yang dapat mengubah atau menghapusnya. Pengguna lain hanya dapat melihat. Daftar tenant hanya berisi tenant dari company Anda sendiri.</span>
                </div>
            </div>
        </div>
    </section>

</div>
