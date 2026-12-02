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
                    <span x-show="lang==='en'">A Team is a group of people from any company or department who work together on a shared task board. All Team lists the Teams you belong to; open one to see its board.</span>
                    <span x-show="lang==='id'">Team adalah kelompok orang dari company atau department mana pun yang bekerja bersama pada papan tugas bersama. All Team menampilkan Team yang Anda ikuti; buka salah satu untuk melihat papannya.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Creating a Team</strong> —
                        <span x-show="lang==='en'">Only <strong>PROADMINACCESS</strong> can create a Team.</span>
                        <span x-show="lang==='id'">Hanya <strong>PROADMINACCESS</strong> yang dapat membuat Team.</span>
                    </li>
                    <li>
                        <strong>Managing a Team</strong> —
                        <span x-show="lang==='en'">The Team Captain or PROADMINACCESS. The Captain is chosen with the crown icon; there is one Captain per Team.</span>
                        <span x-show="lang==='id'">Captain Team atau PROADMINACCESS. Captain dipilih dengan ikon mahkota; ada satu Captain per Team.</span>
                    </li>
                    <li>
                        <strong>Members</strong> —
                        <span x-show="lang==='en'">Search people by name; only users with <strong>PROJECTACCESS</strong> can be added.</span>
                        <span x-show="lang==='id'">Cari orang berdasarkan nama; hanya user dengan <strong>PROJECTACCESS</strong> yang dapat ditambahkan.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">Everyone except PROADMINACCESS only sees the Teams they belong to.</span>
                    <span x-show="lang==='id'">Semua user kecuali PROADMINACCESS hanya melihat Team yang mereka ikuti.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 2 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s2')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">2. Creating a Team</span>
                    <span x-show="lang==='id'">2. Membuat Team</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Click <strong>New Team</strong>.</span>
                        <span x-show="lang==='id'">Klik <strong>New Team</strong>.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Enter the <strong>Name</strong>, and optionally the <strong>Company</strong> and <strong>Dept</strong> and a description.</span>
                        <span x-show="lang==='id'">Isi <strong>Name</strong>, dan opsional <strong>Company</strong>, <strong>Dept</strong> serta deskripsi.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Search and add members (type at least 2 characters).</span>
                        <span x-show="lang==='id'">Cari dan tambahkan anggota (ketik minimal 2 karakter).</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Choose the Captain with the crown icon and save.</span>
                        <span x-show="lang==='id'">Pilih Captain dengan ikon mahkota lalu simpan.</span>
                    </li>
                </ol>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">A new Team starts with the board columns <strong>To Do, In Progress, Done</strong> and <strong>Closed</strong>. The Team can have its own columns in the board settings.</span>
                    <span x-show="lang==='id'">Team baru dimulai dengan kolom papan <strong>To Do, In Progress, Done</strong> dan <strong>Closed</strong>. Team dapat memiliki kolom sendiri di pengaturan papan.</span>
                </p>
            </div>
        </div>
    </section>

    <!-- ================= SECTION 3 ================= -->
    <section class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700">
            <button @click="toggle('s3')" class="flex w-full items-center justify-between px-6 py-4 text-left font-semibold">
                <span>
                    <span x-show="lang==='en'">3. Working on the Team Board</span>
                    <span x-show="lang==='id'">3. Bekerja di Papan Team</span>
                </span>
                <span x-text="openSection==='s3' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s3'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">The board has views for tasks (Kanban, Spreadsheet and Calendar) and a <strong>Message</strong> tab for the Team chat. The History button at the right of the header opens the activity history of the Team.</span>
                    <span x-show="lang==='id'">Papan memiliki tampilan tugas (Kanban, Spreadsheet dan Calendar) dan tab <strong>Message</strong> untuk chat Team. Tombol History di kanan header membuka riwayat aktivitas Team.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Task, Subtask, Checklist item</strong> —
                        <span x-show="lang==='en'">A task can have subtasks, and a subtask can have a checklist. A checklist item only has a name and a checkbox; the progress of the subtask follows the checked items.</span>
                        <span x-show="lang==='id'">Sebuah task dapat memiliki subtask, dan subtask dapat memiliki checklist. Item checklist hanya berisi nama dan kotak centang; progres subtask mengikuti item yang dicentang.</span>
                    </li>
                    <li>
                        <strong>PIC</strong> —
                        <span x-show="lang==='en'">Assign people to a task. A Team can also be a PIC on a project task.</span>
                        <span x-show="lang==='id'">Tetapkan orang pada task. Sebuah Team juga dapat menjadi PIC pada task project.</span>
                    </li>
                    <li>
                        <strong>Cover</strong> —
                        <span x-show="lang==='en'">Add a cover image to the header of a task.</span>
                        <span x-show="lang==='id'">Tambahkan gambar cover pada header task.</span>
                    </li>
                    <li>
                        <strong>Move</strong> —
                        <span x-show="lang==='en'">Move a task and its subtasks to another Team or Project board.</span>
                        <span x-show="lang==='id'">Pindahkan task beserta subtask-nya ke papan Team atau Project lain.</span>
                    </li>
                    <li>
                        <strong>Meeting Room / Zoom</strong> —
                        <span x-show="lang==='en'">Book a meeting from a subtask; the booking is logged in the task activity.</span>
                        <span x-show="lang==='id'">Pesan meeting dari subtask; pemesanan dicatat di aktivitas task.</span>
                    </li>
                </ul>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">The Message tab is a WhatsApp-style two-pane chat: the board thread first, then every task you can open. Use the bell menu to choose All, Mentions only or Mute per chat. Unread counts appear in the sidebar.</span>
                    <span x-show="lang==='id'">Tab Message adalah chat dua panel ala WhatsApp: thread papan lebih dulu, lalu setiap task yang dapat Anda buka. Gunakan menu lonceng untuk memilih All, Mentions only atau Mute per chat. Jumlah belum dibaca tampil di sidebar.</span>
                </div>
            </div>
        </div>
    </section>

</div>
