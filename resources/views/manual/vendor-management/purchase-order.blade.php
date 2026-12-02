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
                    <span x-show="lang==='en'">Purchase Order shows the orders placed with vendors, together with the receipt and payment status and the status of the company documents. It is a read-only view for monitoring; orders themselves are created in the purchasing system. Labels are in Indonesian.</span>
                    <span x-show="lang==='id'">Purchase Order menampilkan pesanan ke vendor beserta status penerimaan, pembayaran dan status dokumen perusahaan. Layar ini hanya untuk memantau; pesanan dibuat di sistem purchasing. Label berbahasa Indonesia.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The three cards at the top choose the type, each with its count:</span>
                    <span x-show="lang==='id'">Tiga kartu di atas memilih jenisnya, masing-masing dengan jumlahnya:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Purchase Order (PO)</strong> —
                        <span x-show="lang==='en'">Orders for material.</span>
                        <span x-show="lang==='id'">Pesanan material.</span>
                    </li>
                    <li>
                        <strong>Surat Perintah Kerja (SPK)</strong> —
                        <span x-show="lang==='en'">Orders for services.</span>
                        <span x-show="lang==='id'">Pesanan jasa.</span>
                    </li>
                    <li>
                        <strong>Kontrak</strong> —
                        <span x-show="lang==='en'">Contracts, with SK number, period and E-Kontrak.</span>
                        <span x-show="lang==='id'">Kontrak, dengan nomor SK, periode dan E-Kontrak.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">You only see the companies assigned to your account. The list remembers the last type you opened.</span>
                    <span x-show="lang==='id'">Anda hanya melihat company yang ditetapkan pada akun Anda. Daftar mengingat jenis terakhir yang Anda buka.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Finding and Reading Orders</span>
                    <span x-show="lang==='id'">2. Mencari dan Membaca Pesanan</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Perusahaan, Vendor</strong> —
                        <span x-show="lang==='en'">Filter by company and vendor.</span>
                        <span x-show="lang==='id'">Filter berdasarkan company dan vendor.</span>
                    </li>
                    <li>
                        <strong>Cari pesanan</strong> —
                        <span x-show="lang==='en'">Search by order number or vendor name.</span>
                        <span x-show="lang==='id'">Cari berdasarkan nomor pesanan atau nama vendor.</span>
                    </li>
                    <li>
                        <strong>Tampilkan</strong> —
                        <span x-show="lang==='en'">Rows per page: 10, 25, 50 or 100.</span>
                        <span x-show="lang==='id'">Baris per halaman: 10, 25, 50 atau 100.</span>
                    </li>
                    <li>
                        <strong>Reset filter / Refresh</strong> —
                        <span x-show="lang==='en'">Clear the filters or reload the list.</span>
                        <span x-show="lang==='id'">Hapus filter atau muat ulang daftar.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click an order number to open its detail: vendor, purchaser, date, status, the value summary (subtotal, tax, total) and the item lines (inventory ID, description, quantity, unit, cost). For a Kontrak the detail shows the SK number, legal PK number, sub department, period and notes.</span>
                    <span x-show="lang==='id'">Klik nomor pesanan untuk membuka detailnya: vendor, purchaser, tanggal, status, ringkasan nilai (subtotal, pajak, total) dan baris barang (inventory ID, deskripsi, qty, satuan, harga). Untuk Kontrak, detail menampilkan nomor SK, nomor PK Legal, sub department, periode dan catatan.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The <strong>Status Receipt</strong> compares ordered and received quantity, and the document badge shows whether the E-document is approved, revised or waiting.</span>
                    <span x-show="lang==='id'"><strong>Status Receipt</strong> membandingkan qty pesanan dan qty yang diterima, dan badge dokumen menunjukkan apakah E-dokumen sudah disetujui, direvisi atau menunggu.</span>
                </p>
            </div>
        </div>
    </section>

</div>
