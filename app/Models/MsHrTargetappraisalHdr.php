<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrTargetappraisalHdr extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_targetappraisal_hdr';

    protected $fillable = [
        'template_id',
        'templatedate',
        'template_name',
        'revisi',
        'revisidate',
        'group',
        'periode',
        'branch',
        'organization_name',
        'job_position',
        'job_level',
        'employee_id',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
