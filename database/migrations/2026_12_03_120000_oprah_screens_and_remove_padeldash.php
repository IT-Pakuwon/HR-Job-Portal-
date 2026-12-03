<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MENUS = ['DAC' => 'Daily Activity', 'DDP' => 'Daily Department', 'ACP' => 'Action Plan'];

    public function up(): void
    {
        $db = DB::connection('pgsql2');
        $db->transaction(function () use ($db) {
            foreach (self::MENUS as $menuId => $name) {
                $menu = $db->table('sys_menu')->where('menu_id', $menuId)->first();
                if (! $menu) {
                    continue;
                }
                $appId = $menu->application_id ?: 'OPRAH';
                if (! $db->table('sys_screen')->where('screen_id', $menuId)->where('application_id', $appId)->exists()) {
                    $db->table('sys_screen')->insert(['screen_id' => $menuId, 'screen_name' => $name, 'application_id' => $appId, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
                }
                $db->table('sys_menu')->where('menu_id', $menuId)->whereNull('screen_id')->update(['screen_id' => $menuId]);

                foreach ($db->table('sys_role_menu')->where('menu_id', $menuId)->where('status', 'A')->pluck('role_id') as $roleId) {
                    foreach (['VIEW', 'CREATE', 'EDIT', 'DELETE'] as $access) {
                        if (! $db->table('sys_access_right')->where('role_id', $roleId)->where('screen_id', $menuId)->where('access_name', $access)->exists()) {
                            $db->table('sys_access_right')->insert(['role_id' => $roleId, 'screen_id' => $menuId, 'application_id' => $appId, 'access_name' => $access, 'access_right' => true, 'status' => 'A', 'created_by' => 'system', 'created_at' => now()]);
                        }
                    }
                }
            }

            // Padel Dashboard is no longer used (no children, inactive for every role).
            $db->table('sys_role_menu')->where('menu_id', 'PADELDASH')->delete();
            $db->table('sys_menu')->where('menu_id', 'PADELDASH')->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('sys_menu as c')->whereColumn('c.parent_menu_id', 'sys_menu.menu_id');
            })->delete();
        });

        foreach ($db->table('sys_user_role')->distinct()->pluck('username') as $username) {
            Cache::forget('sidebar-menu:'.$username);
        }
    }

    public function down(): void
    {
        $db = DB::connection('pgsql2');
        foreach (array_keys(self::MENUS) as $menuId) {
            $db->table('sys_menu')->where('menu_id', $menuId)->where('screen_id', $menuId)->update(['screen_id' => null]);
            $db->table('sys_access_right')->where('screen_id', $menuId)->delete();
            $db->table('sys_screen')->where('screen_id', $menuId)->delete();
        }
        // PADELDASH is not restored.
    }
};
