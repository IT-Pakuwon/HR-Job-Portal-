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
                    <span x-show="lang==='en'">List Vendor manages vendors from registration to the approved vendor master. The screen follows the vendor through four tabs, left to right. Labels in this screen are in Indonesian.</span>
                    <span x-show="lang==='id'">List Vendor mengelola vendor dari pendaftaran sampai master vendor yang disetujui. Layar mengikuti vendor melalui empat tab, dari kiri ke kanan. Label di layar ini berbahasa Indonesia.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>New Registration</strong> —
                        <span x-show="lang==='en'">Vendor accounts waiting for approval.</span>
                        <span x-show="lang==='id'">Akun vendor yang menunggu persetujuan.</span>
                    </li>
                    <li>
                        <strong>Incomplete Registration Vendor</strong> —
                        <span x-show="lang==='en'">Approved accounts whose profile and documents are not complete yet. The Step column shows where the vendor stopped.</span>
                        <span x-show="lang==='id'">Akun yang sudah disetujui tetapi profil dan dokumennya belum lengkap. Kolom Step menunjukkan di mana vendor berhenti.</span>
                    </li>
                    <li>
                        <strong>Vendor Review</strong> —
                        <span x-show="lang==='en'">Vendors that completed their profile and are checked by the departments.</span>
                        <span x-show="lang==='id'">Vendor yang sudah melengkapi profil dan sedang diperiksa departemen.</span>
                    </li>
                    <li>
                        <strong>Master Vendor</strong> —
                        <span x-show="lang==='en'">Approved vendors with their Vendor ID.</span>
                        <span x-show="lang==='id'">Vendor yang disetujui beserta Vendor ID.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Each tab shows the number of vendors in it. In the last three tabs filter by <strong>Kategori vendor</strong> and <strong>Bidang Usaha</strong>; Master Vendor also has <strong>Jenis Vendor</strong>. Use <strong>Reset filter</strong> to clear them.</span>
                    <span x-show="lang==='id'">Setiap tab menampilkan jumlah vendor di dalamnya. Di tiga tab terakhir filter berdasarkan <strong>Kategori vendor</strong> dan <strong>Bidang Usaha</strong>; Master Vendor juga memiliki <strong>Jenis Vendor</strong>. Gunakan <strong>Reset filter</strong> untuk menghapus filter.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. New Registration</span>
                    <span x-show="lang==='id'">2. Registrasi Baru</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Open a row to <strong>Review New Registration</strong>. Check the company name, username, email and NPWP, and open the <strong>Company Profile</strong> PDF the vendor uploaded.</span>
                    <span x-show="lang==='id'">Buka baris untuk <strong>Review New Registration</strong>. Periksa nama perusahaan, username, email dan NPWP, dan buka PDF <strong>Company Profile</strong> yang diunggah vendor.</span>
                </p>
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Choose the <strong>Vendor Category</strong> and the <strong>Bidang Usaha</strong>; both are required.</span>
                        <span x-show="lang==='id'">Pilih <strong>Vendor Category</strong> dan <strong>Bidang Usaha</strong>; keduanya wajib.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Optionally add <strong>Tag</strong> (comma separated) and a <strong>Catatan</strong>.</span>
                        <span x-show="lang==='id'">Opsional tambahkan <strong>Tag</strong> (dipisah koma) dan <strong>Catatan</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Approve to activate the account, or <strong>Reject</strong>.</span>
                        <span x-show="lang==='id'">Setujui untuk mengaktifkan akun, atau <strong>Reject</strong>.</span>
                    </li>
                </ol>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Only Procurement or an administrator can decide a registration. Other users can open it in read-only mode.</span>
                    <span x-show="lang==='id'">Hanya Procurement atau administrator yang dapat memutuskan registrasi. User lain dapat membukanya dalam mode hanya-baca.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Review and Master Vendor</span>
                    <span x-show="lang==='id'">3. Review dan Master Vendor</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">In <strong>Vendor Review</strong> the table shows the confirmation of each department: <strong>Procurement, Legal, Tax and Treasury / Finance</strong>. The legend is W = Waiting Review, X = Rejected, R = Request. Click the vendor to open the profile review, where the departments check the company information, NPWP, bank accounts and uploaded documents, and chat with the vendor.</span>
                    <span x-show="lang==='id'">Di <strong>Vendor Review</strong> tabel menampilkan konfirmasi setiap departemen: <strong>Procurement, Legal, Tax dan Treasury / Finance</strong>. Legenda: W = Waiting Review, X = Rejected, R = Request. Klik vendor untuk membuka review profil, tempat departemen memeriksa informasi perusahaan, NPWP, rekening bank dan dokumen yang diunggah, serta chat dengan vendor.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The vendor detail page shows the account, <strong>Company Information</strong>, <strong>NPWP &amp; Bank</strong>, <strong>Dokumen Vendor</strong> (with expiry dates), <strong>Status Review Department</strong> and the internal <strong>Riwayat Aktivitas</strong>.</span>
                    <span x-show="lang==='id'">Halaman detail vendor menampilkan akun, <strong>Company Information</strong>, <strong>NPWP &amp; Bank</strong>, <strong>Dokumen Vendor</strong> (dengan tanggal kedaluwarsa), <strong>Status Review Department</strong> dan <strong>Riwayat Aktivitas</strong> internal.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Once every department has approved, the vendor appears in <strong>Master Vendor</strong> with a Vendor ID. From there the profile can be opened in master mode, for example to reset the vendor password.</span>
                    <span x-show="lang==='id'">Setelah semua departemen menyetujui, vendor muncul di <strong>Master Vendor</strong> dengan Vendor ID. Dari sana profil dapat dibuka dalam mode master, misalnya untuk mereset password vendor.</span>
                </p>
            </div>
        </div>
    </section>

</div>
