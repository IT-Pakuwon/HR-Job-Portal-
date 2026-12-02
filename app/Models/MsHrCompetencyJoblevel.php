<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrCompetencyJoblevel extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_competency_joblevel';

    protected $fillable = [
        'job_level',
        'group',
        'competency_id',
        'competency_level',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
