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
                    <span x-show="lang==='en'">All Project lists the projects you can access and gives each one a task board with tasks, subtasks and a project chat. Use it for work that has a defined goal and dates.</span>
                    <span x-show="lang==='id'">All Project menampilkan project yang dapat Anda akses dan memberi setiap project papan tugas dengan task, subtask dan chat project. Gunakan untuk pekerjaan yang memiliki tujuan dan tanggal yang jelas.</span>
                </p>
                <ul class="list-disc space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <strong>Create a project</strong> —
                        <span x-show="lang==='en'">Users with <strong>PROJECTACCESS</strong> (or an administrator) click <strong>New Project</strong> and press <strong>Create Project</strong>.</span>
                        <span x-show="lang==='id'">User dengan <strong>PROJECTACCESS</strong> (atau administrator) mengklik <strong>New Project</strong> lalu menekan <strong>Create Project</strong>.</span>
                    </li>
                    <li>
                        <strong>Edit, archive, link</strong> —
                        <span x-show="lang==='en'">Editing, archiving and linking projects needs <strong>PROADMINACCESS</strong>.</span>
                        <span x-show="lang==='id'">Mengubah, mengarsipkan dan menautkan project membutuhkan <strong>PROADMINACCESS</strong>.</span>
                    </li>
                    <li>
                        <strong>Who sees what</strong> —
                        <span x-show="lang==='en'">PROJECTACCESS users only see projects they are assigned to.</span>
                        <span x-show="lang==='id'">User PROJECTACCESS hanya melihat project yang ditugaskan kepada mereka.</span>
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
                    <span x-show="lang==='en'">2. The Project Board</span>
                    <span x-show="lang==='id'">2. Papan Project</span>
                </span>
                <span x-text="openSection==='s2' ? '−' : '+'"></span>
            </button>
            <div x-show="openSection==='s2'" x-transition class="space-y-6 px-6 pb-6">
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">Open a project to see its board. The views are Kanban, Spreadsheet and Calendar, plus the <strong>Message</strong> tab and the History button. The project detail also has Overview, Chat, Files and Activity.</span>
                    <span x-show="lang==='id'">Buka project untuk melihat papannya. Tampilannya Kanban, Spreadsheet dan Calendar, ditambah tab <strong>Message</strong> dan tombol History. Detail project juga memiliki Overview, Chat, Files dan Activity.</span>
                </p>
                <ol class="list-decimal space-y-2 pl-6 text-gray-600 dark:text-gray-400">
                    <li>
                        <span x-show="lang==='en'">Add a task in a column, give it a name, dates, PIC and tags.</span>
                        <span x-show="lang==='id'">Tambahkan task di sebuah kolom, beri nama, tanggal, PIC dan tag.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Break it down with subtasks and checklist items.</span>
                        <span x-show="lang==='id'">Pecah menjadi subtask dan item checklist.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Drag the card between columns as work progresses, or change the status in the task.</span>
                        <span x-show="lang==='id'">Seret kartu antar kolom seiring pekerjaan, atau ubah status di task.</span>
                    </li>
                    <li>
                        <span x-show="lang==='en'">Use the Message tab or the task chat to discuss, mention people and attach files.</span>
                        <span x-show="lang==='id'">Gunakan tab Message atau chat task untuk berdiskusi, mention orang dan melampirkan file.</span>
                    </li>
                </ol>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    <span x-show="lang==='en'">Locking a task</span>
                    <span x-show="lang==='id'">Mengunci task</span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">
                    <span x-show="lang==='en'">A project task can be locked from its header. A lock covers the task and everything below it. People assigned to the task, or to something below it, can still open and update it; everyone else only sees a masked card. Only PROADMINACCESS bypasses a lock.</span>
                    <span x-show="lang==='id'">Task project dapat dikunci dari headernya. Kunci berlaku untuk task dan semua yang ada di bawahnya. Orang yang ditugaskan pada task, atau pada sesuatu di bawahnya, tetap dapat membukanya dan memperbaruinya; yang lain hanya melihat kartu yang disamarkan. Hanya PROADMINACCESS yang melewati kunci.</span>
                </p>
                <div class="manual-note manual-info">
                    <span x-show="lang==='en'">A private task chat is visible to its assignees. Everything you change on a project is written to its activity history.</span>
                    <span x-show="lang==='id'">Chat task privat terlihat oleh orang yang ditugaskan. Semua perubahan pada project dicatat di riwayat aktivitasnya.</span>
                </div>
            </div>
        </div>
    </section>

</div>
