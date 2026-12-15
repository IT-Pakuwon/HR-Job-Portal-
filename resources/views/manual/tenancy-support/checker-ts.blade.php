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
                    <span x-show="lang==='en'">Checker TS is used at the gate and at the Posko FCC to check visitors and goods in and out. The checker scans the QR code printed on an approved SIK, SIKMB, SIA or Fit Out (SIKFO, SIMBFO, SIKBFO) permit, and the system records who entered or left and when.</span>
                    <span x-show="lang==='id'">Checker TS digunakan di gerbang dan Posko FCC untuk mencatat orang dan barang yang masuk dan keluar. Petugas memindai kode QR pada izin SIK, SIKMB, SIA atau Fit Out (SIKFO, SIMBFO, SIKBFO) yang sudah disetujui, dan sistem mencatat siapa yang masuk atau keluar serta waktunya.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: roles <strong>ACCESSCHECKERTS</strong> and <strong>ACCESSCHECKERSEC</strong> (Security).</span>
                    <span x-show="lang==='id'">Akses: role <strong>ACCESSCHECKERTS</strong> dan <strong>ACCESSCHECKERSEC</strong> (Security).</span>
                </div>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">A scan belongs to a <strong>post</strong>: <strong>Posko FCC</strong> or <strong>Security</strong>. Each post keeps its own In and Out, so a visitor checked in by Security is not automatically checked in at Posko.</span>
                    <span x-show="lang==='id'">Setiap pemindaian dikaitkan dengan satu <strong>post</strong>: <strong>Posko FCC</strong> atau <strong>Security</strong>. Setiap post memiliki In dan Out sendiri, sehingga pengunjung yang di-check in oleh Security tidak otomatis check in di Posko.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Checking In and Out</span>
                    <span x-show="lang==='id'">2. Check In dan Check Out</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Choose your post and scan the QR on the permit. You can also pick the permit from the list of completed permits without scanning.</span>
                        <span x-show="lang==='id'">Pilih post Anda dan pindai QR pada izin. Anda juga dapat memilih izin dari daftar izin yang sudah selesai tanpa memindai.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Check the result card: tenant, company / store, requester, period, status and a <strong>Valid today</strong> or warning label.</span>
                        <span x-show="lang==='id'">Periksa kartu hasil: tenant, perusahaan / toko, pemohon, periode, status dan label <strong>Valid today</strong> atau peringatan.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Press <strong>Check In</strong> when the person arrives, and <strong>Check Out</strong> when they leave.</span>
                        <span x-show="lang==='id'">Tekan <strong>Check In</strong> saat orang tiba, dan <strong>Check Out</strong> saat pergi.</span>
                    </li>
                </ol>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Check In is blocked when today is outside the permit period, and a tenant under warning is flagged. A QR that is not a permit, or has been tampered with, is rejected.</span>
                    <span x-show="lang==='id'">Check In diblokir jika hari ini di luar periode izin, dan tenant yang sedang diberi peringatan ditandai. QR yang bukan izin, atau telah dimanipulasi, ditolak.</span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Security Check In</span>
                    <span x-show="lang==='id'">Check In Security</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">At the Security post, Check In opens a form that must be completed:</span>
                    <span x-show="lang==='id'">Di post Security, Check In membuka form yang wajib dilengkapi:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>PIC Name</strong> —
                        <span x-show="lang==='en'">The person actually on site.</span>
                        <span x-show="lang==='id'">Orang yang benar-benar berada di lokasi.</span>
                    </li>
                    <li>
                        <strong>PIC Company</strong> —
                        <span x-show="lang==='en'">The company of that person.</span>
                        <span x-show="lang==='id'">Perusahaan orang tersebut.</span>
                    </li>
                    <li>
                        <strong>Photos / videos</strong> —
                        <span x-show="lang==='en'">Between 1 and 10 files as evidence.</span>
                        <span x-show="lang==='id'">Antara 1 sampai 10 file sebagai bukti.</span>
                    </li>
                </ul>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Posko FCC Check In and all Check Outs do not use this form.</span>
                    <span x-show="lang==='id'">Check In Posko FCC dan semua Check Out tidak memakai form ini.</span>
                </p>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Check log</span>
                    <span x-show="lang==='id'">Check log</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The check log lists every scan with its post, so you can see who scanned where. Filter by year and by permit type (all types, SIK, SIMKB, SIA, SIKFO, SIMBFO or SIKBFO). Status labels show whether a permit is Inside, has No check-out, or is Not checked in.</span>
                    <span x-show="lang==='id'">Check log menampilkan setiap pemindaian beserta post-nya, sehingga terlihat siapa memindai di mana. Filter berdasarkan tahun dan jenis izin (semua jenis, SIK, SIMKB, SIA, SIKFO, SIMBFO atau SIKBFO). Label status menunjukkan apakah izin sedang Inside, belum check-out, atau belum check in.</span>
                </p>
            </div>
        </div>
    </section>

</div>
