<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A user's screen preferences (see database/sql/user_ui_pref.sql). No row = defaults.
class SysUserUiPref extends Model
{
    public const NOTIF_PANELS = ['default', 'right'];

    protected $connection = 'pgsql2';
    protected $table = 'sys_user_ui_pref';
    protected $primaryKey = 'username';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['username', 'notif_panel'];

    // Where the header bell's notification list opens for this user.
    public static function notifPanelFor(?string $username): string
    {
        try {
            $value = static::find(strtolower(trim((string) $username)))?->notif_panel;
        } catch (\Throwable $e) {
            $value = null; // table not created yet: the header is on every page, so just use the default
        }

        return in_array($value, self::NOTIF_PANELS, true) ? $value : 'default';
    }
}
