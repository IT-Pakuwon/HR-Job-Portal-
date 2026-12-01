<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Per-user display preferences, one row per setting (see database/sql/sys_user_pref.sql). No row = default.
// Read and write through User::pref() / User::savePref(); the table has a composite key, so don't use save().
class SysUserPref extends Model
{
    protected $connection = 'pgsql2';
    protected $table = 'sys_user_pref';
    protected $primaryKey = null;
    public $incrementing = false;

    protected $fillable = ['username', 'pref_key', 'pref_value'];

    // Allowed values per setting; the first one is the default.
    public const OPTIONS = [
        // each color also needs its scale in resources/css/additional-styles/accent-themes.css
        'theme_color' => ['sky', 'teal', 'indigo', 'purple', 'rose', 'slate'],
        // header bell list: 'default' = under the bell, 'right' = drawer from the right
        'notif_panel' => ['default', 'right'],
    ];

    // Label and swatch (the color's primary button shade) for the Profile page.
    public const THEME_COLORS = [
        'sky'    => ['Sky', '#3193da'],
        'teal'   => ['Teal', '#0f857b'],
        'indigo' => ['Indigo', '#5451d6'],
        'purple' => ['Purple', '#7c3fce'],
        'rose'   => ['Rose', '#c92a54'],
        'slate'  => ['Slate', '#475569'],
    ];
}
