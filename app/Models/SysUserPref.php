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
        'theme_color' => ['sky', 'teal', 'indigo', 'purple', 'rose', 'slate', 'baby-blue', 'baby-pink', 'baby-mint', 'baby-lilac', 'baby-peach'],
        // each size also needs its root font size in resources/css/additional-styles/text-size.css
        'font_size' => ['default', 'large', 'xlarge'],
        // header bell list: 'default' = under the bell, 'right' = drawer from the right
        'notif_panel' => ['default', 'right'],
        // desktop menu: 'default' = slide-out drawer, 'rail' = docked panel that collapses to an icon rail
        'sidebar_style' => ['default', 'rail', 'fixed'],
    ];

    // Label and preview letter size (a text class) for the Profile page.
    public const FONT_SIZES = [
        'default' => ['Default', 'text-base'],
        'large'   => ['Large', 'text-xl'],
        'xlarge'  => ['Extra large', 'text-2xl'],
    ];

    // Label and swatch (the color's primary button shade) for the Profile page.
    public const THEME_COLORS = [
        'sky'    => ['Sky', '#3193da'],
        'teal'   => ['Teal', '#0f857b'],
        'indigo' => ['Indigo', '#5451d6'],
        'purple' => ['Purple', '#7c3fce'],
        'rose'   => ['Rose', '#c92a54'],
        'slate'  => ['Slate', '#475569'],
        'baby-blue'  => ['Baby Blue', '#6bb0e2'],
        'baby-pink'  => ['Baby Pink', '#f5a3bb'],
        'baby-mint'  => ['Baby Mint', '#5fc194'],
        'baby-lilac' => ['Baby Lilac', '#a784e3'],
        'baby-peach' => ['Baby Peach', '#e89560'],
    ];
}
