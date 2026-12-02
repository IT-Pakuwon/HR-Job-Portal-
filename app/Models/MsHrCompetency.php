<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrCompetency extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_competency';

    protected $fillable = [
        'competency_name',
        'group',
        'type',
        'legendid',
        'competency_id',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
