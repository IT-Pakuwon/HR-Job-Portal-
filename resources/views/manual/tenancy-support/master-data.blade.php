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
                    <span x-show="lang==='en'">Master Data holds the reference data used by every Tenancy Support screen: locations, floors, tenants and tenant login accounts. Tenant Relation also uses it to warn a tenant and to send email blasts.</span>
                    <span x-show="lang==='id'">Master Data berisi data referensi yang dipakai semua layar Tenancy Support: lokasi, lantai, tenant dan akun login tenant. Tenant Relation juga menggunakannya untuk memberi peringatan kepada tenant dan mengirim email blast.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The page has five tabs:</span>
                    <span x-show="lang==='id'">Halaman ini memiliki lima tab:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Location</strong> —
                        <span x-show="lang==='en'">Sub locations of each site.</span>
                        <span x-show="lang==='id'">Sub lokasi di setiap site.</span>
                    </li>
                    <li>
                        <strong>Floor</strong> —
                        <span x-show="lang==='en'">Floors of each site.</span>
                        <span x-show="lang==='id'">Lantai di setiap site.</span>
                    </li>
                    <li>
                        <strong>Tenant</strong> —
                        <span x-show="lang==='en'">The tenant list: company, unit, type, contract and contact data.</span>
                        <span x-show="lang==='id'">Daftar tenant: perusahaan, unit, tipe, kontrak dan data kontak.</span>
                    </li>
                    <li>
                        <strong>User Tenant</strong> —
                        <span x-show="lang==='en'">Login accounts that tenants use in the tenant permit app.</span>
                        <span x-show="lang==='id'">Akun login yang dipakai tenant di aplikasi permit tenant.</span>
                    </li>
                    <li>
                        <strong>Warning</strong> —
                        <span x-show="lang==='en'">Warn a tenant and choose which permits it may still create.</span>
                        <span x-show="lang==='id'">Memberi peringatan kepada tenant dan memilih izin apa yang masih boleh dibuat.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Access: <strong>ACCESSTR</strong> sees all tabs, <strong>ACCESSFINTS</strong> only sees the Warning tab. Everything is limited to the sites of your companies.</span>
                    <span x-show="lang==='id'">Akses: <strong>ACCESSTR</strong> melihat semua tab, <strong>ACCESSFINTS</strong> hanya melihat tab Warning. Semua data dibatasi pada site company Anda.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Tenant Tab</span>
                    <span x-show="lang==='id'">2. Tab Tenant</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Adding and editing a tenant</span>
                    <span x-show="lang==='id'">Menambah dan mengubah tenant</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Use the add button to create a tenant, or the edit icon on a row. Besides name, site, floor and unit, the form holds the extra tenant data:</span>
                    <span x-show="lang==='id'">Gunakan tombol tambah untuk membuat tenant, atau ikon edit pada baris. Selain nama, site, lantai dan unit, form memuat data tenant tambahan:</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Type</strong> —
                        <span x-show="lang==='en'">Taken from the Tenant Type list (for example Fit Out, Occupied). Choosing <strong>Vacant</strong> sets the tenant status to Vacant; choosing another type makes it Active again.</span>
                        <span x-show="lang==='id'">Diambil dari daftar Tenant Type (misalnya Fit Out, Occupied). Memilih <strong>Vacant</strong> mengubah status tenant menjadi Vacant; memilih tipe lain mengaktifkannya kembali.</span>
                    </li>
                    <li>
                        <strong>Periode</strong> —
                        <span x-show="lang==='en'">The period, picked with the month picker.</span>
                        <span x-show="lang==='id'">Periode, dipilih dengan month picker.</span>
                    </li>
                    <li>
                        <strong>Unit size, Brand origin, Brand type, Contract status, Type status</strong> —
                        <span x-show="lang==='en'">Descriptive data about the unit and brand.</span>
                        <span x-show="lang==='id'">Data deskriptif tentang unit dan brand.</span>
                    </li>
                    <li>
                        <strong>Category</strong> —
                        <span x-show="lang==='en'">You can select more than one category.</span>
                        <span x-show="lang==='id'">Anda dapat memilih lebih dari satu kategori.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Every change to a tenant is saved as a history snapshot, so you can see what the tenant looked like before. Only ACCESSTR or an administrator can set a tenant to Vacant.</span>
                    <span x-show="lang==='id'">Setiap perubahan tenant disimpan sebagai snapshot riwayat, sehingga data sebelumnya tetap dapat dilihat. Hanya ACCESSTR atau administrator yang dapat mengubah tenant menjadi Vacant.</span>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Correspondents</span>
                    <span x-show="lang==='id'">Correspondents</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The Correspondents button in the Actions column opens the extra contacts of a tenant. Add a contact with a <strong>Type</strong> (Manager / Operational, Marketing, Others) and an <strong>Email</strong>, both required; Name and Phone are optional. Remove a contact when it is no longer valid.</span>
                    <span x-show="lang==='id'">Tombol Correspondents di kolom Actions membuka kontak tambahan tenant. Tambahkan kontak dengan <strong>Type</strong> (Manager / Operational, Marketing, Others) dan <strong>Email</strong>, keduanya wajib; Name dan Phone opsional. Hapus kontak jika sudah tidak berlaku.</span>
                </p>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Email Blast</span>
                    <span x-show="lang==='id'">Email Blast</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Email Blast sends one message to the correspondents of all tenants or of the tenants you pick, optionally limited to some correspondent types. In the full-screen window fill in the From name and address, the To and CC lists, the subject and the message.</span>
                    <span x-show="lang==='id'">Email Blast mengirim satu pesan ke correspondent semua tenant atau tenant yang Anda pilih, dan dapat dibatasi pada tipe correspondent tertentu. Di jendela layar penuh isi nama dan alamat pengirim, daftar To dan CC, subjek dan pesan.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>To</strong> —
                        <span x-show="lang==='en'">Each address receives its own email. You can remove addresses or type extra ones.</span>
                        <span x-show="lang==='id'">Setiap alamat menerima emailnya sendiri. Anda dapat menghapus alamat atau mengetik alamat tambahan.</span>
                    </li>
                    <li>
                        <strong>CC</strong> —
                        <span x-show="lang==='en'">Receives one separate copy; tenants do not see the CC list.</span>
                        <span x-show="lang==='id'">Menerima satu salinan terpisah; tenant tidak melihat daftar CC.</span>
                    </li>
                </ul>
                <div class="manual-note manual-warning">
                    <span x-show="lang==='en'">Only active tenants receive the blast and the sender domain is limited to the company domain. Sending goes out in small batches; keep the page open until it finishes, you can pause and resume.</span>
                    <span x-show="lang==='id'">Hanya tenant aktif yang menerima blast dan domain pengirim dibatasi pada domain perusahaan. Pengiriman dilakukan dalam batch kecil; biarkan halaman terbuka sampai selesai, Anda dapat menjeda dan melanjutkan.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. User Tenant Tab</span>
                    <span x-show="lang==='id'">3. Tab User Tenant</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">A User Tenant is the login a tenant uses in the tenant permit app. Click <strong>Add User Tenant</strong>, pick the tenant (the site follows the tenant), then fill in name, company name, contact email and phone, and the login <strong>username</strong> and <strong>password</strong> (minimum 8 characters). The account type is always TENANT.</span>
                    <span x-show="lang==='id'">User Tenant adalah akun yang dipakai tenant untuk login di aplikasi permit tenant. Klik <strong>Add User Tenant</strong>, pilih tenant (site mengikuti tenant), lalu isi nama, nama perusahaan, email dan telepon kontak, serta <strong>username</strong> dan <strong>password</strong> (minimal 8 karakter). Tipe akun selalu TENANT.</span>
                </p>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Filter the list by site and status (Active / Inactive). Use the view and edit icons on each row. The window closes only with Cancel or the X button, so unsaved input is not lost by an accidental click.</span>
                    <span x-show="lang==='id'">Filter daftar berdasarkan site dan status (Active / Inactive). Gunakan ikon view dan edit di setiap baris. Jendela hanya tertutup dengan Cancel atau tombol X, sehingga input yang belum disimpan tidak hilang karena klik tidak sengaja.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 4 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s4')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">4. Warning Tab</span>
                    <span x-show="lang==='id'">4. Tab Warning</span>
                </span>
                <span x-text="openSection==='s4' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s4'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Use Warning when a tenant violates a rule. A warned tenant can still finish documents that are already in revision, but cannot create new ones except the types you leave allowed.</span>
                    <span x-show="lang==='id'">Gunakan Warning saat tenant melanggar aturan. Tenant yang diberi peringatan masih dapat menyelesaikan dokumen yang sedang direvisi, tetapi tidak dapat membuat dokumen baru kecuali jenis yang tetap Anda izinkan.</span>
                </p>
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Open the Warning tab and find the tenant. Admins can filter by Site and Floor.</span>
                        <span x-show="lang==='id'">Buka tab Warning dan cari tenant. Admin dapat memfilter berdasarkan Site dan Floor.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Switch the warning on and write the <strong>reason</strong>; it is required.</span>
                        <span x-show="lang==='id'">Aktifkan warning dan tulis <strong>alasan</strong>; wajib diisi.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Tick the documents the tenant may still create: SIK, SIKMB (Masuk, Keluar, or Masuk &amp; Keluar) and SIA.</span>
                        <span x-show="lang==='id'">Centang dokumen yang masih boleh dibuat tenant: SIK, SIKMB (Masuk, Keluar, atau Masuk &amp; Keluar) dan SIA.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Save. The change is recorded in the warning history.</span>
                        <span x-show="lang==='id'">Simpan. Perubahan tercatat di riwayat warning.</span>
                    </li>
                </ol>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Anyone with Warning access can set or clear a warning. The allowed documents are chosen by who handles them: ACCESSFINTS for SIK / SIA / SIMKB, ACCESSFITOUTADMIN and ACCESSFITOUT for SIK FO / SIMB FO / SIKB FO. ACCESSTR and administrators can choose SIK / SIA / SIMKB only.</span>
                    <span x-show="lang==='id'">Siapa pun yang punya akses Warning dapat memberi atau mencabut warning. Dokumen yang diizinkan dipilih sesuai yang ditangani: ACCESSFINTS untuk SIK / SIA / SIMKB, ACCESSFITOUTADMIN dan ACCESSFITOUT untuk SIK FO / SIMB FO / SIKB FO. ACCESSTR dan administrator hanya dapat memilih SIK / SIA / SIMKB.</span>
                </div>
            </div>
        </div>
    </section>

</div>
