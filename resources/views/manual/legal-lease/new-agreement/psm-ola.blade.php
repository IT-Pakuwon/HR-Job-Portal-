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
                    <span x-show="lang==='en'">New Agreement &gt; PSM / OLA is where Legal prepares and tracks a PSM / OLA from the moment the request arrives until the signed document is completed. Each agreement moves through a process sheet that records every step and its dates.</span>
                    <span x-show="lang==='id'">New Agreement &gt; PSM / OLA adalah tempat Legal menyiapkan dan memantau PSM / OLA sejak permintaan masuk sampai dokumen yang ditandatangani selesai. Setiap agreement melewati lembar proses yang mencatat setiap langkah beserta tanggalnya.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: users with the <strong>LEGALAGREEMENT</strong> or <strong>LEGALACCESS</strong> (PIC Legal) role. The creator and the PIC Legal can both edit and process an agreement; every change is emailed to them.</span>
                    <span x-show="lang==='id'">Akses: user dengan role <strong>LEGALAGREEMENT</strong> atau <strong>LEGALACCESS</strong> (PIC Legal). Pembuat dan PIC Legal sama-sama dapat mengubah dan memproses agreement; setiap perubahan dikirim lewat email kepada mereka.</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The tabs at the top group the agreements by stage. The number on each card is the count of agreements in it.</span>
                    <span x-show="lang==='id'">Tab di bagian atas mengelompokkan agreement berdasarkan tahap. Angka pada setiap kartu adalah jumlah agreement di dalamnya.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Jobs</strong> —
                        <span x-show="lang==='en'">Contracts from IFCA that do not have an agreement yet. Start here for a new agreement.</span>
                        <span x-show="lang==='id'">Kontrak dari IFCA yang belum memiliki agreement. Mulai dari sini untuk agreement baru.</span>
                    </li>
                    <li>
                        <strong>Uncompleted</strong> —
                        <span x-show="lang==='en'">Drafts you saved before finishing the form.</span>
                        <span x-show="lang==='id'">Draft yang Anda simpan sebelum form selesai diisi.</span>
                    </li>
                    <li>
                        <strong>Process</strong> —
                        <span x-show="lang==='en'">Agreements that are being worked on.</span>
                        <span x-show="lang==='id'">Agreement yang sedang dikerjakan.</span>
                    </li>
                    <li>
                        <strong>Routing</strong> —
                        <span x-show="lang==='en'">Agreements that are in the routing stage (internal approval and signing).</span>
                        <span x-show="lang==='id'">Agreement yang berada di tahap routing (persetujuan internal dan penandatanganan).</span>
                    </li>
                    <li>
                        <strong>Completed</strong> —
                        <span x-show="lang==='en'">Finished agreements.</span>
                        <span x-show="lang==='id'">Agreement yang sudah selesai.</span>
                    </li>
                    <li>
                        <strong>Follow Up</strong> —
                        <span x-show="lang==='en'">Agreements that moved on to Agreement FU.</span>
                        <span x-show="lang==='id'">Agreement yang sudah berpindah ke Agreement FU.</span>
                    </li>
                    <li>
                        <strong>Cancelled</strong> —
                        <span x-show="lang==='en'">Agreements that were cancelled.</span>
                        <span x-show="lang==='id'">Agreement yang dibatalkan.</span>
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
                    <span x-show="lang==='en'">2. Creating a PSM / OLA</span>
                    <span x-show="lang==='id'">2. Membuat PSM / OLA</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">In the <strong>Jobs</strong> tab, click the <strong>+</strong> button on the contract.</span>
                        <span x-show="lang==='id'">Di tab <strong>Jobs</strong>, klik tombol <strong>+</strong> pada kontrak.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'"><strong>Step 1, tenant information.</strong> The company is fixed. Business ID, Tenant No, Unit and Property come from the job and are locked. Fill in the tenant contacts; you can add more than one, the first is the primary contact.</span>
                        <span x-show="lang==='id'"><strong>Langkah 1, informasi tenant.</strong> Company sudah tetap. Business ID, Tenant No, Unit dan Property berasal dari job dan terkunci. Isi kontak tenant; Anda dapat menambahkan lebih dari satu, yang pertama adalah kontak utama.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'"><strong>Step 2, document checklist.</strong> Tick which required documents the tenant has handed in. Documents marked as required must be complete before the agreement can move on; "lain-lain" (others) is optional.</span>
                        <span x-show="lang==='id'"><strong>Langkah 2, checklist dokumen.</strong> Centang dokumen wajib yang sudah diserahkan tenant. Dokumen wajib harus lengkap sebelum agreement dapat dilanjutkan; "lain-lain" bersifat opsional.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'"><strong>Step: PSM / OLA &amp; PIC.</strong> Fill in the agreement number and date, and choose the <strong>PIC Legal</strong> and <strong>PIC Leasing</strong>.</span>
                        <span x-show="lang==='id'"><strong>Langkah: PSM / OLA &amp; PIC.</strong> Isi nomor dan tanggal agreement, lalu pilih <strong>PIC Legal</strong> dan <strong>PIC Leasing</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'"><strong>Review.</strong> Check everything, then save. <strong>Save as Uncompleted</strong> keeps a draft; processing it creates the agreement and it appears in the Process tab.</span>
                        <span x-show="lang==='id'"><strong>Review.</strong> Periksa semuanya, lalu simpan. <strong>Save as Uncompleted</strong> menyimpan draft; memprosesnya membuat agreement dan muncul di tab Process.</span>
                    </li>
                </ol>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">A job that already has a PSM / OLA moves out of the pending list. Cancelling the agreement puts the job back; reopening it takes the job again.</span>
                    <span x-show="lang==='id'">Job yang sudah memiliki PSM / OLA keluar dari daftar pending. Membatalkan agreement mengembalikan job; membuka kembali mengambil job lagi.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Process Sheet</span>
                    <span x-show="lang==='id'">3. Lembar Proses</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click an agreement to open it. The detail page has these parts:</span>
                    <span x-show="lang==='id'">Klik agreement untuk membukanya. Halaman detail memiliki bagian berikut:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Process Tracking</strong> —
                        <span x-show="lang==='en'">A table of steps with <strong>Start</strong>, <strong>End</strong> and <strong>Notes</strong>. Use the pencil to update a step, set the End date to mark it done, and use <strong>+</strong> to add a step from the list.</span>
                        <span x-show="lang==='id'">Tabel langkah dengan <strong>Start</strong>, <strong>End</strong> dan <strong>Notes</strong>. Gunakan ikon pensil untuk memperbarui langkah, isi tanggal End untuk menandainya selesai, dan gunakan <strong>+</strong> untuk menambah langkah dari daftar.</span>
                    </li>
                    <li>
                        <strong>Routing</strong> —
                        <span x-show="lang==='en'">A second table for the routing steps, with the same columns.</span>
                        <span x-show="lang==='id'">Tabel kedua untuk langkah routing, dengan kolom yang sama.</span>
                    </li>
                    <li>
                        <strong>Document Completeness</strong> —
                        <span x-show="lang==='en'">The checklist of required documents.</span>
                        <span x-show="lang==='id'">Checklist dokumen wajib.</span>
                    </li>
                    <li>
                        <strong>Related Document</strong> —
                        <span x-show="lang==='en'">The Addendums and Others made from this PSM / OLA.</span>
                        <span x-show="lang==='id'">Addendum dan Others yang dibuat dari PSM / OLA ini.</span>
                    </li>
                    <li>
                        <strong>Attachments</strong> —
                        <span x-show="lang==='en'">Upload the working files and the signed document.</span>
                        <span x-show="lang==='id'">Unggah file kerja dan dokumen yang ditandatangani.</span>
                    </li>
                    <li>
                        <strong>Activity log</strong> —
                        <span x-show="lang==='en'">Every action with the user and time.</span>
                        <span x-show="lang==='id'">Setiap aksi beserta user dan waktunya.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Each step is a single row that is updated in place, so the Activity log always reflects the current sheet.</span>
                    <span x-show="lang==='id'">Setiap langkah adalah satu baris yang diperbarui langsung, sehingga Activity log selalu mengikuti lembar saat ini.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 4 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s4')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">4. Completing, Cancelling and Exporting</span>
                    <span x-show="lang==='id'">4. Menyelesaikan, Membatalkan dan Export</span>
                </span>
                <span x-text="openSection==='s4' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s4'" x-transition class="space-y-6 px-6 pb-6">
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Complete</strong> —
                        <span x-show="lang==='en'">When every step is done, complete the PSM / OLA. It moves to the <strong>Completed</strong> tab.</span>
                        <span x-show="lang==='id'">Jika semua langkah selesai, selesaikan PSM / OLA. Agreement pindah ke tab <strong>Completed</strong>.</span>
                    </li>
                    <li>
                        <strong>Cancel</strong> —
                        <span x-show="lang==='en'">Cancel an agreement that will not continue. It moves to the <strong>Cancelled</strong> tab and can be reopened.</span>
                        <span x-show="lang==='id'">Batalkan agreement yang tidak dilanjutkan. Agreement pindah ke tab <strong>Cancelled</strong> dan dapat dibuka kembali.</span>
                    </li>
                    <li>
                        <strong>Export</strong> —
                        <span x-show="lang==='en'">Each list has an Excel export of the tab you are viewing.</span>
                        <span x-show="lang==='id'">Setiap daftar memiliki export Excel untuk tab yang sedang dilihat.</span>
                    </li>
                </ul>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Business ID, Tenant No, Unit and Property cannot be changed after the agreement is created, even by editing. If they are wrong, cancel it and start again from the job.</span>
                    <span x-show="lang==='id'">Business ID, Tenant No, Unit dan Property tidak dapat diubah setelah agreement dibuat, termasuk lewat edit. Jika salah, batalkan dan mulai lagi dari job.</span>
                </div>
            </div>
        </div>
    </section>

</div>
