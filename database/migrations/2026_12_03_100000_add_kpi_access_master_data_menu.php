<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MENU_ID = 'PERFORMANCE_MASTER_DATA';
    private const SCREEN_ID = 'PERFORMANCE_MASTER_DATA';
    private const ROLE_ID = 'KPIACCESS';
    private const ALLOWED_ROLES = ['KPIACCESS', 'HCBPACCESS'];

    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            if (! $db->table('sys_role')->where('role_id', self::ROLE_ID)->exists()) {
                $db->table('sys_role')->insert(['role_id' => self::ROLE_ID, 'role_name' => 'KPI Access', 'status' => 'A', 'created_by' => 'system']);
            }

            // Screen id for the menu: inherit the application of the parent menu.
            $parentApp = $db->table('sys_menu')->where('menu_id', 'PERFORMANCE_MANAGEMENT')->value('application_id');
            $appId = $parentApp ?: 'PERFORMANCE_MANAGEMENT';
            if (! $db->table('sys_screen')->where('screen_id', self::SCREEN_ID)->where('application_id', $appId)->exists()) {
                $db->table('sys_screen')->insert(['screen_id' => self::SCREEN_ID, 'screen_name' => 'Performance Master Data', 'application_id' => $appId, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
            }
            foreach (self::ALLOWED_ROLES as $roleId) {
                foreach (['VIEW', 'CREATE', 'EDIT', 'DELETE'] as $access) {
                    $exists = $db->table('sys_access_right')->where('role_id', $roleId)->where('screen_id', self::SCREEN_ID)->where('access_name', $access)->exists();
                    if (! $exists) {
                        $db->table('sys_access_right')->insert(['role_id' => $roleId, 'screen_id' => self::SCREEN_ID, 'application_id' => $appId, 'access_name' => $access, 'access_right' => true, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
                    }
                }
            }

            if (! $db->table('sys_menu')->where('menu_id', self::MENU_ID)->exists()) {
                $db->table('sys_menu')->insert([
                    'screen_id' => self::SCREEN_ID,
                    'application_id' => $parentApp,
                    'menu_id' => self::MENU_ID,
                    'parent_menu_id' => 'PERFORMANCE_MANAGEMENT',
                    'menu_name' => 'Master Data',
                    'menu_route' => 'performance-management.master-data.index',
                    'menu_icon' => 'M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zm0 5c0 1.7 3.6 3 8 3s8-1.3 8-3M4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7',
                    'menu_sort_order' => 2,
                    'status' => 'A',
                    'created_by' => 'system',
                ]);
            }

            foreach ($db->table('sys_role')->where('status', 'A')->pluck('role_id') as $roleId) {
                if ($db->table('sys_role_menu')->where('role_id', $roleId)->where('menu_id', self::MENU_ID)->exists()) {
                    continue;
                }
                $db->table('sys_role_menu')->insert([
                    'role_id' => $roleId,
                    'menu_id' => self::MENU_ID,
                    'parent_menu_id' => 'PERFORMANCE_MANAGEMENT',
                    'status' => in_array($roleId, self::ALLOWED_ROLES, true) ? 'A' : 'X',
                    'created_by' => 'system',
                ]);
            }

            if (! $db->table('sys_user_role')->where('username', 'bedriamaail')->where('role_id', self::ROLE_ID)->exists()) {
                $db->table('sys_user_role')->insert(['username' => 'bedriamaail', 'role_id' => self::ROLE_ID, 'status' => 'A', 'created_by' => 'system']);
            }

            // The parent menu must be visible to the allowed roles too.
            $db->table('sys_role_menu')->whereIn('role_id', self::ALLOWED_ROLES)
                ->where('menu_id', 'PERFORMANCE_MANAGEMENT')->update(['status' => 'A']);
        });

        foreach (DB::connection('pgsql2')->table('sys_user_role')->whereIn('role_id', self::ALLOWED_ROLES)->distinct()->pluck('username') as $username) {
            Cache::forget('sidebar-menu:'.$username);
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        $db->table('sys_user_role')->where('role_id', self::ROLE_ID)->delete();
        $db->table('sys_access_right')->where('screen_id', self::SCREEN_ID)->delete();
        $db->table('sys_screen')->where('screen_id', self::SCREEN_ID)->delete();
        $db->table('sys_role_menu')->where('menu_id', self::MENU_ID)->delete();
        $db->table('sys_menu')->where('menu_id', self::MENU_ID)->delete();
        $db->table('sys_role_menu')->where('role_id', self::ROLE_ID)->delete();
        $db->table('sys_role')->where('role_id', self::ROLE_ID)->delete();
    }
};
