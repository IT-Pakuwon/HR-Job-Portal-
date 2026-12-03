<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const ID = 'DASHBOARDMULTI';

    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            $menu = $db->table('sys_menu')->where('menu_id', self::ID)->first();
            if (! $menu) {
                return;
            }
            $appId = $menu->application_id ?: 'DASHBOARD';
            // Not in MultiDashboardController::DASHBOARD_COMPONENTS, so it never shows in the homepage-dashboard pickers.
            if (! $db->table('sys_screen')->where('screen_id', self::ID)->where('application_id', $appId)->exists()) {
                $db->table('sys_screen')->insert(['screen_id' => self::ID, 'screen_name' => 'Overview', 'application_id' => $appId, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
            }
            $db->table('sys_menu')->where('menu_id', self::ID)->whereNull('screen_id')->update(['screen_id' => self::ID]);

            foreach ($db->table('sys_role_menu')->where('menu_id', self::ID)->where('status', 'A')->pluck('role_id') as $roleId) {
                foreach (['VIEW', 'CREATE', 'EDIT', 'DELETE'] as $access) {
                    if (! $db->table('sys_access_right')->where('role_id', $roleId)->where('screen_id', self::ID)->where('access_name', $access)->exists()) {
                        $db->table('sys_access_right')->insert(['role_id' => $roleId, 'screen_id' => self::ID, 'application_id' => $appId, 'access_name' => $access, 'access_right' => true, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
                    }
                }
            }
        });

        foreach ($db->table('sys_user_role')->distinct()->pluck('username') as $username) {
            Cache::forget('sidebar-menu:'.$username);
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        $db->table('sys_menu')->where('menu_id', self::ID)->where('screen_id', self::ID)->update(['screen_id' => null]);
        $db->table('sys_access_right')->where('screen_id', self::ID)->delete();
        $db->table('sys_screen')->where('screen_id', self::ID)->delete();
    }
};
