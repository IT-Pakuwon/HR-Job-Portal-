<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            if ($db->table('sys_menu')->where('menu_id', 'TRAININGEXTERNAL')->exists()) return;
            $training = $db->table('sys_menu')->where('menu_id', 'TRAININGLIST')->first();
            if (!$training || !$training->parent_menu_id) {
                throw new RuntimeException('Menu TRAININGLIST atau parent-nya tidak ditemukan.');
            }
            $order = (int) $training->menu_sort_order + 1;
            $db->table('sys_menu')->where('parent_menu_id', $training->parent_menu_id)
                ->where('menu_sort_order', '>=', $order)->increment('menu_sort_order');
            $db->table('sys_menu')->insert([
                'menu_id' => 'TRAININGEXTERNAL', 'parent_menu_id' => $training->parent_menu_id,
                'application_id' => $training->application_id, 'menu_name' => 'Training External',
                'menu_route' => 'training-external.index', 'menu_sort_order' => $order,
                'status' => 'A', 'created_by' => 'system',
            ]);
            foreach ($db->table('sys_role_menu')->where('menu_id', 'TRAININGLIST')->get() as $role) {
                $db->table('sys_role_menu')->insert([
                    'role_id' => $role->role_id, 'menu_id' => 'TRAININGEXTERNAL',
                    'parent_menu_id' => $training->parent_menu_id, 'status' => $role->status, 'created_by' => 'system',
                ]);
            }
        });
        $roles = $db->table('sys_role_menu')->where('menu_id', 'TRAININGEXTERNAL')->pluck('role_id');
        foreach ($db->table('sys_user_role')->whereIn('role_id', $roles)->distinct()->pluck('username') as $username) {
            Cache::forget('sidebar-menu:'.$username);
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        $db->table('sys_role_menu')->where('menu_id', 'TRAININGEXTERNAL')->delete();
        $db->table('sys_menu')->where('menu_id', 'TRAININGEXTERNAL')->delete();
    }
};
