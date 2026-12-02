<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrLegendCompetency extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_legend_competency';

    protected $fillable = [
        'group',
        'kompetensi',
        'definisi',
        'kategori_penilaian',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
