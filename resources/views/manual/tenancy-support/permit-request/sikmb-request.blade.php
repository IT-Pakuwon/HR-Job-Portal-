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
                    <span x-show="lang==='en'">SIKMB (goods in / out permit) is a permit that a tenant submits from the tenant permit app. In this menu the Tenant Relation team reviews each request, approves, revises or rejects it, and issues the permit PDF. It covers goods that are brought into or taken out of the building.</span>
                    <span x-show="lang==='id'">SIKMB (izin barang masuk / keluar) adalah izin yang diajukan tenant melalui aplikasi permit tenant. Di menu ini tim Tenant Relation memeriksa setiap permintaan, lalu menyetujui, merevisi atau menolaknya, dan menerbitkan PDF izin. Izin ini mencakup barang yang dibawa masuk atau dikeluarkan dari gedung.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">You need the <strong>ACCESSTS</strong> role to open this menu. Requests are created by the tenant, not in this screen. Approvers must also hold ACCESSTS, otherwise they cannot open the request.</span>
                    <span x-show="lang==='id'">Anda membutuhkan role <strong>ACCESSTS</strong> untuk membuka menu ini. Permintaan dibuat oleh tenant, bukan di layar ini. Approver juga harus memiliki ACCESSTS, jika tidak mereka tidak dapat membuka permintaan.</span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Request list</span>
                    <span x-show="lang==='id'">Daftar permintaan</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The list shows every request for the sites you can access. Use the status cards, the search box and the filters to narrow it down, then click a row to open the request. <strong>Export</strong> downloads the current list to Excel.</span>
                    <span x-show="lang==='id'">Daftar menampilkan semua permintaan untuk site yang dapat Anda akses. Gunakan kartu status, kotak pencarian dan filter untuk mempersempit data, lalu klik baris untuk membuka permintaan. <strong>Export</strong> mengunduh daftar saat ini ke Excel.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">SIKMB has a <strong>Type</strong> (Masuk, Keluar, or Masuk &amp; Keluar), a <strong>Gate</strong> and an <strong>Event</strong> field in addition to the SIK data.</span>
                    <span x-show="lang==='id'">SIKMB memiliki field <strong>Type</strong> (Masuk, Keluar, atau Masuk &amp; Keluar), <strong>Gate</strong> dan <strong>Event</strong> selain data SIK.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Reviewing a Request</span>
                    <span x-show="lang==='id'">2. Memeriksa Permintaan</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Click a row to open the request in a popup. It shows the tenant, the PIC, the permit details, attachments, the approval route and the chat. Each request also has its own link: use <strong>Copy link</strong> to share it, and the email notifications open the same link.</span>
                    <span x-show="lang==='id'">Klik baris untuk membuka permintaan dalam popup. Popup menampilkan tenant, PIC, detail izin, lampiran, jalur approval dan chat. Setiap permintaan juga memiliki link sendiri: gunakan <strong>Copy link</strong> untuk membagikannya, dan email notifikasi membuka link yang sama.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Approve</strong> —
                        <span x-show="lang==='en'">Send the request to the next approver, or complete it if you are the last one. The permit is issued once it is completed.</span>
                        <span x-show="lang==='id'">Meneruskan permintaan ke approver berikutnya, atau menyelesaikannya jika Anda approver terakhir. Izin terbit setelah permintaan selesai.</span>
                    </li>
                    <li>
                        <strong>Revise</strong> —
                        <span x-show="lang==='en'">Return the request to the tenant with a note so it can be corrected and sent again.</span>
                        <span x-show="lang==='id'">Mengembalikan permintaan ke tenant beserta catatan agar diperbaiki dan dikirim ulang.</span>
                    </li>
                    <li>
                        <strong>Reject</strong> —
                        <span x-show="lang==='en'">Decline the request. Always write the reason; the tenant sees it.</span>
                        <span x-show="lang==='id'">Menolak permintaan. Selalu tulis alasannya; tenant dapat melihatnya.</span>
                    </li>
                </ul>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Only the approver whose turn it is can approve, revise or reject. A decision cannot be undone, so check the details and attachments first.</span>
                    <span x-show="lang==='id'">Hanya approver yang sedang mendapat giliran yang dapat approve, revise atau reject. Keputusan tidak dapat dibatalkan, jadi periksa detail dan lampiran terlebih dahulu.</span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Extend approval</span>
                    <span x-show="lang==='id'">Extend approval</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">While a request is <strong>On Progress</strong> and it is your turn, <strong>Extend approval</strong> lets you add another internal user as a sub-level approver. If you hold level 1 and add two people, they become 1.1 and 1.2 and must approve before level 2 starts. Only users who are not yet on the request can be added, and the added person is emailed when their turn comes.</span>
                    <span x-show="lang==='id'">Saat permintaan berstatus <strong>On Progress</strong> dan giliran Anda, <strong>Extend approval</strong> memungkinkan Anda menambahkan user internal lain sebagai approver sub-level. Jika Anda di level 1 dan menambahkan dua orang, mereka menjadi 1.1 dan 1.2 dan harus approve sebelum level 2 dimulai. Hanya user yang belum ada di permintaan yang bisa ditambahkan, dan orang yang ditambahkan menerima email saat gilirannya tiba.</span>
                </p>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Chat and attachments</span>
                    <span x-show="lang==='id'">Chat dan lampiran</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Use the chat in the popup to ask the tenant questions or leave an internal note, and upload extra files when needed. Messages and uploads are kept on the request.</span>
                    <span x-show="lang==='id'">Gunakan chat di popup untuk bertanya kepada tenant atau meninggalkan catatan internal, dan unggah file tambahan bila perlu. Pesan dan unggahan tersimpan pada permintaan.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Permit PDF & Verification</span>
                    <span x-show="lang==='id'">3. PDF Izin & Verifikasi</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The print menu in the popup has two outputs:</span>
                    <span x-show="lang==='id'">Menu print di popup memiliki dua output:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>SIKMB Permit</strong> —
                        <span x-show="lang==='en'">The official permit with a QR code, laid out like the paper form. Give this to the tenant.</span>
                        <span x-show="lang==='id'">Izin resmi dengan kode QR, dengan tata letak seperti formulir kertas. Berikan ini kepada tenant.</span>
                    </li>
                    <li>
                        <strong>Document Detail</strong> —
                        <span x-show="lang==='en'">An internal print of the full request and its approval history.</span>
                        <span x-show="lang==='id'">Cetak internal dari seluruh permintaan dan riwayat approval-nya.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The QR code opens a public verification page that shows whether the permit is genuine. Security scans the same QR in <strong>Checker TS</strong> to check people in and out.</span>
                    <span x-show="lang==='id'">Kode QR membuka halaman verifikasi publik yang menunjukkan apakah izin tersebut asli. Security memindai QR yang sama di <strong>Checker TS</strong> untuk mencatat check in dan check out.</span>
                </p>
                <div class="manual-note manual-important">
                    <span x-show="lang==='en'">A tenant that has been warned in Master Data > Warning can only create the permit types that Tenant Relation allowed. This is enforced in the tenant app.</span>
                    <span x-show="lang==='id'">Tenant yang diberi peringatan di Master Data > Warning hanya dapat membuat jenis izin yang diizinkan Tenant Relation. Hal ini diberlakukan di aplikasi tenant.</span>
                </div>
            </div>
        </div>
    </section>

</div>
