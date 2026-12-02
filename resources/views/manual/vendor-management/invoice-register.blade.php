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
                    <span x-show="lang==='en'">Invoice Register is where vendor invoices submitted against a PO, SPK or Kontrak are checked by the Tax and Finance departments, approved, and finally received as a physical document. Labels are in Indonesian.</span>
                    <span x-show="lang==='id'">Invoice Register adalah tempat invoice vendor atas PO, SPK atau Kontrak diperiksa departemen Tax dan Finance, disetujui, dan akhirnya diterima sebagai dokumen fisik. Label berbahasa Indonesia.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Invoice Register Review</strong> —
                        <span x-show="lang==='en'">Tax and Finance check the documents, then Finance gives the final approval.</span>
                        <span x-show="lang==='id'">Tax dan Finance memeriksa dokumen, lalu Finance memberikan persetujuan akhir.</span>
                    </li>
                    <li>
                        <strong>Invoice Register Completed</strong> —
                        <span x-show="lang==='en'">Invoices whose review is finished, with the physical document status.</span>
                        <span x-show="lang==='id'">Invoice yang review-nya selesai, beserta status dokumen fisik.</span>
                    </li>
                    <li>
                        <strong>Scan Invoice Register</strong> —
                        <span x-show="lang==='en'">Scan the barcode or type the IR number to open the invoice quickly.</span>
                        <span x-show="lang==='id'">Pindai barcode atau ketik nomor IR untuk membuka invoice dengan cepat.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Filter by company, vendor, status and business unit, or search by IR number, order number or vendor. The Tax and Finance columns show W (Waiting), R (Revised) and A (Approved) counts.</span>
                    <span x-show="lang==='id'">Filter berdasarkan company, vendor, status dan business unit, atau cari berdasarkan nomor IR, nomor pesanan atau vendor. Kolom Tax dan Finance menampilkan jumlah W (Waiting), R (Revised) dan A (Approved).</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Review statuses:</span>
                    <span x-show="lang==='id'">Status review:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>In Progress / Hold / Revised / Rejected / Cancel</strong> —
                        <span x-show="lang==='en'">Under review, paused, returned to the vendor, declined or cancelled.</span>
                        <span x-show="lang==='id'">Sedang direview, dijeda, dikembalikan ke vendor, ditolak atau dibatalkan.</span>
                    </li>
                    <li>
                        <strong>Approved (Final Review Finance)</strong> —
                        <span x-show="lang==='en'">Tax and Finance documents are approved; waiting for Finance final approval.</span>
                        <span x-show="lang==='id'">Dokumen Tax dan Finance sudah disetujui; menunggu persetujuan akhir Finance.</span>
                    </li>
                    <li>
                        <strong>Completed</strong> —
                        <span x-show="lang==='en'">Final approval is done.</span>
                        <span x-show="lang==='id'">Persetujuan akhir selesai.</span>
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
                    <span x-show="lang==='en'">2. Reviewing an Invoice</span>
                    <span x-show="lang==='id'">2. Mereview Invoice</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click the Register No to open the invoice. Its tabs are <strong>Ringkasan</strong> (summary), <strong>Dokumen</strong>, <strong>Faktur pajak</strong>, <strong>Alur approval</strong> and <strong>Activity</strong>.</span>
                    <span x-show="lang==='id'">Klik Register No untuk membuka invoice. Tab-nya: <strong>Ringkasan</strong>, <strong>Dokumen</strong>, <strong>Faktur pajak</strong>, <strong>Alur approval</strong> dan <strong>Activity</strong>.</span>
                </p>
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Your department (Tax or Finance) opens <strong>Dokumen</strong> and reviews each supporting document: <strong>Approve</strong>, <strong>Revise</strong> or <strong>Reject</strong>, with a note.</span>
                        <span x-show="lang==='id'">Departemen Anda (Tax atau Finance) membuka <strong>Dokumen</strong> dan mereview setiap dokumen pendukung: <strong>Approve</strong>, <strong>Revise</strong> atau <strong>Reject</strong>, dengan catatan.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Tax also reviews the tax invoices (<strong>Faktur pajak</strong>).</span>
                        <span x-show="lang==='id'">Tax juga mereview faktur pajak (<strong>Faktur pajak</strong>).</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">When every document and tax invoice is approved, Finance presses <strong>Approve Final Finance</strong>.</span>
                        <span x-show="lang==='id'">Jika semua dokumen dan faktur pajak sudah disetujui, Finance menekan <strong>Approve Final Finance</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">After completion, Finance records the physical document: <strong>Receive Invoice</strong> or <strong>Return Invoice</strong>.</span>
                        <span x-show="lang==='id'">Setelah selesai, Finance mencatat dokumen fisik: <strong>Receive Invoice</strong> atau <strong>Return Invoice</strong>.</span>
                    </li>
                </ol>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Review actions need a VMS account for your department. Without one you can read the invoice but not decide. Decisions cannot be undone.</span>
                    <span x-show="lang==='id'">Aksi review membutuhkan akun VMS untuk departemen Anda. Tanpa akun tersebut Anda hanya dapat membaca invoice, bukan memutuskan. Keputusan tidak dapat dibatalkan.</span>
                </div>
            </div>
        </div>
    </section>

</div>
