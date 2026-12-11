<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public $withinTransaction = false;

    public function up(): void
    {
        DB::connection('pgsql5')->statement("ALTER TYPE hr_ms_targetappraisal_hdr_status_enum ADD VALUE IF NOT EXISTS 'X'");
        DB::connection('pgsql5')->statement("ALTER TYPE hr_trx_appraisal_status_enum ADD VALUE IF NOT EXISTS 'X'");
    }

    public function down(): void
    {
        // PostgreSQL enum values cannot be removed safely while records may use them.
    }
};
