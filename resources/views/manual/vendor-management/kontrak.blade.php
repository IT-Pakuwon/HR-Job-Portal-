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
                    <span x-show="lang==='en'">Kontrak covers vendor contracts. Contract data is shown in two places of Vendor Management:</span>
                    <span x-show="lang==='id'">Kontrak mencakup kontrak vendor. Data kontrak ditampilkan di dua tempat dalam Vendor Management:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Purchase Order &gt; Kontrak</strong> —
                        <span x-show="lang==='en'">The contract list with SK number, legal PK number, sub department, period and E-Kontrak status. See the Purchase Order guide.</span>
                        <span x-show="lang==='id'">Daftar kontrak dengan nomor SK, nomor PK Legal, sub department, periode dan status E-Kontrak. Lihat panduan Purchase Order.</span>
                    </li>
                    <li>
                        <strong>Invoice Register</strong> —
                        <span x-show="lang==='en'">Invoices against a contract are reviewed like invoices against a PO. See the Invoice Register guide.</span>
                        <span x-show="lang==='id'">Invoice atas kontrak direview seperti invoice atas PO. Lihat panduan Invoice Register.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: role <strong>VMSACCESS</strong>. The Kontrak menu currently opens the vendor list screen; use the two places above to work with contracts.</span>
                    <span x-show="lang==='id'">Akses: role <strong>VMSACCESS</strong>. Menu Kontrak saat ini membuka layar daftar vendor; gunakan dua tempat di atas untuk bekerja dengan kontrak.</span>
                </div>
            </div>
        </div>
    </section>

</div>
