<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrPeriode extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_periode';

    protected $fillable = [
        'periode',
        'start',
        'end',
        'duedate',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'plan_start',
        'plan_end',
        'monitoring_start',
        'monitoring_end',
        'year_end_start',
        'year_end_end',
    ];
}
