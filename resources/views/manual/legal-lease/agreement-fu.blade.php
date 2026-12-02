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
                    <span x-show="lang==='en'">Agreement FU (Follow Up) tracks agreements after the document has been delivered to the tenant, until the tenant returns the signed copy. The system sends reminder letters on a schedule and escalates when the tenant does not respond.</span>
                    <span x-show="lang==='id'">Agreement FU (Follow Up) memantau agreement setelah dokumen diserahkan kepada tenant, sampai tenant mengembalikan salinan yang sudah ditandatangani. Sistem mengirim surat pengingat sesuai jadwal dan melakukan eskalasi jika tenant tidak merespons.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: roles <strong>LEGALAGREEMENT</strong> and <strong>LEGALACCESS</strong>. Managers see every agreement; other users see the ones they created or are PIC of.</span>
                    <span x-show="lang==='id'">Akses: role <strong>LEGALAGREEMENT</strong> dan <strong>LEGALACCESS</strong>. Manager melihat semua agreement; user lain melihat yang mereka buat atau yang mereka jadi PIC-nya.</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The cards at the top filter the list:</span>
                    <span x-show="lang==='id'">Kartu di bagian atas memfilter daftar:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Job</strong> —
                        <span x-show="lang==='en'">PSM / OLA agreements that can be started for follow-up (the landing view).</span>
                        <span x-show="lang==='id'">Agreement PSM / OLA yang dapat dimulai follow-up (tampilan awal).</span>
                    </li>
                    <li>
                        <strong>All / My Agreement</strong> —
                        <span x-show="lang==='en'">Everything you can see, or only yours.</span>
                        <span x-show="lang==='id'">Semua yang dapat Anda lihat, atau hanya milik Anda.</span>
                    </li>
                    <li>
                        <strong>Follow Up Process</strong> —
                        <span x-show="lang==='en'">Agreements being followed up.</span>
                        <span x-show="lang==='id'">Agreement yang sedang di-follow up.</span>
                    </li>
                    <li>
                        <strong>Hold</strong> —
                        <span x-show="lang==='en'">Paused agreements.</span>
                        <span x-show="lang==='id'">Agreement yang dijeda.</span>
                    </li>
                    <li>
                        <strong>Escalated</strong> —
                        <span x-show="lang==='en'">Agreements whose reminders were not answered.</span>
                        <span x-show="lang==='id'">Agreement yang pengingatnya tidak ditanggapi.</span>
                    </li>
                    <li>
                        <strong>Completed / Cancelled</strong> —
                        <span x-show="lang==='en'">Finished or stopped agreements.</span>
                        <span x-show="lang==='id'">Agreement yang selesai atau dihentikan.</span>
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
                    <span x-show="lang==='en'">2. Starting a Follow Up</span>
                    <span x-show="lang==='id'">2. Memulai Follow Up</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">In the <strong>Job</strong> view, find the PSM / OLA and click <strong>+</strong>.</span>
                        <span x-show="lang==='id'">Di tampilan <strong>Job</strong>, cari PSM / OLA dan klik <strong>+</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Fill in the <strong>PSM / Addendum date</strong>, the <strong>Delivery date</strong> of the document to the tenant, and upload the delivery proof.</span>
                        <span x-show="lang==='id'">Isi <strong>tanggal PSM / Addendum</strong>, <strong>tanggal pengiriman</strong> dokumen ke tenant, dan unggah bukti pengiriman.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Check the tenant contacts. The primary contact needs a name, phone and email; extra contacts need at least a name.</span>
                        <span x-show="lang==='id'">Periksa kontak tenant. Kontak utama membutuhkan nama, telepon dan email; kontak tambahan minimal membutuhkan nama.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Choose the <strong>PIC Legal</strong> and <strong>PIC Leasing</strong>, then save.</span>
                        <span x-show="lang==='id'">Pilih <strong>PIC Legal</strong> dan <strong>PIC Leasing</strong>, lalu simpan.</span>
                    </li>
                </ol>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">The same record continues here: it leaves the PSM / OLA list and turns into a follow-up (FU PSM or FU OLA) with its original number.</span>
                    <span x-show="lang==='id'">Record yang sama dilanjutkan di sini: ia keluar dari daftar PSM / OLA dan berubah menjadi follow-up (FU PSM atau FU OLA) dengan nomor aslinya.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Working an Agreement</span>
                    <span x-show="lang==='id'">3. Mengelola Agreement</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click a row to open its detail: agreement data, tenant contacts, the tracking timeline and comments. The table shows Agreement No, Date, Company, Business / Tenant, PIC Legal, PIC Leasing, PSM Delivery Date, Step, Days and Cycle.</span>
                    <span x-show="lang==='id'">Klik baris untuk membuka detailnya: data agreement, kontak tenant, timeline pelacakan dan komentar. Tabel menampilkan Agreement No, Date, Company, Business / Tenant, PIC Legal, PIC Leasing, PSM Delivery Date, Step, Days dan Cycle.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Hold / Activate</strong> —
                        <span x-show="lang==='en'">Pause the reminders while waiting for something, then activate again.</span>
                        <span x-show="lang==='id'">Jeda pengingat sambil menunggu sesuatu, lalu aktifkan kembali.</span>
                    </li>
                    <li>
                        <strong>Complete</strong> —
                        <span x-show="lang==='en'">The signed document came back. The follow-up ends.</span>
                        <span x-show="lang==='id'">Dokumen bertanda tangan sudah kembali. Follow-up berakhir.</span>
                    </li>
                    <li>
                        <strong>Cancel</strong> —
                        <span x-show="lang==='en'">Stop the follow-up.</span>
                        <span x-show="lang==='id'">Hentikan follow-up.</span>
                    </li>
                    <li>
                        <strong>Revert</strong> —
                        <span x-show="lang==='en'">Send the agreement back to New Agreement for correction.</span>
                        <span x-show="lang==='id'">Kembalikan agreement ke New Agreement untuk dikoreksi.</span>
                    </li>
                    <li>
                        <strong>Print</strong> —
                        <span x-show="lang==='en'">Prints the letters (Surat 1, Surat 2, Eskalasi) from the detail.</span>
                        <span x-show="lang==='id'">Mencetak surat (Surat 1, Surat 2, Eskalasi) dari detail.</span>
                    </li>
                    <li>
                        <strong>Comments</strong> —
                        <span x-show="lang==='en'">Discuss in the detail and &#64;mention a colleague to notify them.</span>
                        <span x-show="lang==='id'">Berdiskusi di detail dan &#64;mention rekan untuk memberi notifikasi.</span>
                    </li>
                </ul>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">A follow-up can only be edited by its creator. To change the tenant contacts later, revert it and edit the New Agreement.</span>
                    <span x-show="lang==='id'">Follow-up hanya dapat diubah oleh pembuatnya. Untuk mengubah kontak tenant kemudian, revert lalu ubah New Agreement.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 4 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s4')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">4. Reminder Letters</span>
                    <span x-show="lang==='id'">4. Surat Pengingat</span>
                </span>
                <span x-text="openSection==='s4' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s4'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The system prepares the letters in Legal's format and sends them by email and as a PDF to <strong>all</strong> tenant contacts:</span>
                    <span x-show="lang==='id'">Sistem menyiapkan surat dengan format Legal dan mengirimnya lewat email serta PDF ke <strong>semua</strong> kontak tenant:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Surat 1</strong> —
                        <span x-show="lang==='en'">The first reminder.</span>
                        <span x-show="lang==='id'">Pengingat pertama.</span>
                    </li>
                    <li>
                        <strong>Surat 2</strong> —
                        <span x-show="lang==='en'">The second reminder if there is no response.</span>
                        <span x-show="lang==='id'">Pengingat kedua jika tidak ada tanggapan.</span>
                    </li>
                    <li>
                        <strong>Eskalasi</strong> —
                        <span x-show="lang==='en'">The escalation letter after Surat 2 goes unanswered. The agreement then shows as Escalated.</span>
                        <span x-show="lang==='id'">Surat eskalasi setelah Surat 2 tidak ditanggapi. Agreement kemudian tampil sebagai Escalated.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The letters leave out the number line and use Jakarta as the city. The tenant address comes from the floor and unit of the agreement.</span>
                    <span x-show="lang==='id'">Surat tidak mencantumkan baris nomor dan memakai kota Jakarta. Alamat tenant diambil dari lantai dan unit agreement.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Managers see an <strong>Export to Excel</strong> button above the list.</span>
                    <span x-show="lang==='id'">Manager melihat tombol <strong>Export to Excel</strong> di atas daftar.</span>
                </div>
            </div>
        </div>
    </section>

</div>
