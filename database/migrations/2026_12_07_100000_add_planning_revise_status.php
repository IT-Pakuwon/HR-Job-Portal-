<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::connection('pgsql5')->statement("ALTER TYPE public.hr_ms_targetappraisal_hdr_status_enum ADD VALUE IF NOT EXISTS 'D'");
    }

    public function down(): void
    {
        // PostgreSQL enum values cannot be removed without rebuilding the type.
    }
};
