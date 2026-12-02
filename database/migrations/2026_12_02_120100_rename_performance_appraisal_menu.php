<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::connection('pgsql2')->table('sys_menu')->where('menu_id', 'PERFORMANCE_PLANNING')
            ->where('menu_route', 'performance-management.planning')
            ->update(['menu_name' => 'Performance Appraisal', 'menu_route' => 'performance-management.appraisals.index']);
    }

    public function down(): void
    {
        DB::connection('pgsql2')->table('sys_menu')->where('menu_id', 'PERFORMANCE_PLANNING')
            ->where('menu_route', 'performance-management.appraisals.index')
            ->update(['menu_name' => 'Planning', 'menu_route' => 'performance-management.planning']);
    }
};
