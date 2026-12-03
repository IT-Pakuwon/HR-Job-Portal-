<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MENU_ID = 'PERFORMANCE_PLANNING';
    private const SCREEN_ID = 'PERFORMANCE_PLANNING';

    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            $menu = $db->table('sys_menu')->where('menu_id', self::MENU_ID)->first();
            if (! $menu) {
                return;
            }
            $appId = $menu->application_id ?: 'PERFORMANCE_MANAGEMENT';

            if (! $db->table('sys_screen')->where('screen_id', self::SCREEN_ID)->where('application_id', $appId)->exists()) {
                $db->table('sys_screen')->insert(['screen_id' => self::SCREEN_ID, 'screen_name' => 'Performance Appraisal', 'application_id' => $appId, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
            }

            $db->table('sys_menu')->where('menu_id', self::MENU_ID)->whereNull('screen_id')->update(['screen_id' => self::SCREEN_ID]);

            // Access rights for every role that already has the menu active.
            foreach ($db->table('sys_role_menu')->where('menu_id', self::MENU_ID)->where('status', 'A')->pluck('role_id') as $roleId) {
                foreach (['VIEW', 'CREATE', 'EDIT', 'DELETE'] as $access) {
                    if (! $db->table('sys_access_right')->where('role_id', $roleId)->where('screen_id', self::SCREEN_ID)->where('access_name', $access)->exists()) {
                        $db->table('sys_access_right')->insert(['role_id' => $roleId, 'screen_id' => self::SCREEN_ID, 'application_id' => $appId, 'access_name' => $access, 'access_right' => true, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
                    }
                }
            }
        });

        $roleIds = $db->table('sys_role_menu')->where('menu_id', self::MENU_ID)->pluck('role_id');
        foreach ($db->table('sys_user_role')->whereIn('role_id', $roleIds)->distinct()->pluck('username') as $username) {
            Cache::forget('sidebar-menu:'.$username);
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        $db->table('sys_menu')->where('menu_id', self::MENU_ID)->where('screen_id', self::SCREEN_ID)->update(['screen_id' => null]);
        $db->table('sys_access_right')->where('screen_id', self::SCREEN_ID)->delete();
        $db->table('sys_screen')->where('screen_id', self::SCREEN_ID)->delete();
    }
};
