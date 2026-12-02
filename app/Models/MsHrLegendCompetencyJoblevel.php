<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrLegendCompetencyJoblevel extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_legend_competency_joblevel';

    protected $fillable = [
        'group',
        'competency_id',
        'competency_name',
        'competency_descr',
        'competency_level',
        'competency_level_name',
        'competency_level_descr',
        'legend_description',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
