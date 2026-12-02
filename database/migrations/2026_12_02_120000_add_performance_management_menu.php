<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            $menus = [
                ['menu_id' => 'PERFORMANCE_MANAGEMENT', 'parent_menu_id' => null, 'menu_name' => 'Performance Management', 'menu_route' => null, 'menu_icon' => 'M3 3v18h18M7 14l4-4 4 3 5-7', 'menu_sort_order' => 999],
                ['menu_id' => 'PERFORMANCE_PLANNING', 'parent_menu_id' => 'PERFORMANCE_MANAGEMENT', 'menu_name' => 'Performance Appraisal', 'menu_route' => 'performance-management.appraisals.index', 'menu_icon' => 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v13a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z', 'menu_sort_order' => 1],
            ];
            foreach ($menus as $menu) {
                if ($db->table('sys_menu')->where('menu_id', $menu['menu_id'])->exists()) {
                    continue;
                }
                $db->table('sys_menu')->insert($menu + ['status' => 'A', 'created_by' => 'system']);
                foreach ($db->table('sys_role')->where('status', 'A')->pluck('role_id') as $roleId) {
                    $db->table('sys_role_menu')->insert(['role_id' => $roleId, 'menu_id' => $menu['menu_id'], 'parent_menu_id' => $menu['parent_menu_id'], 'status' => 'X', 'created_by' => 'system']);
                }
            }
        });
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        $ids = ['PERFORMANCE_PLANNING', 'PERFORMANCE_MANAGEMENT'];
        $db->table('sys_role_menu')->whereIn('menu_id', $ids)->delete();
        $db->table('sys_menu')->whereIn('menu_id', $ids)->delete();
    }
};
