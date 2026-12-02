<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrTargetappraisalDet extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_targetappraisal_det';

    protected $fillable = [
        'template_id',
        'no',
        'aspect_id',
        'job_descr',
        'indicator',
        'value_pct',
        'target',
        'uom_id',
        'polarisasi',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
