<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrAppraisalHist extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_appraisal_hist';

    protected $primaryKey = 'idhist';

    protected $fillable = [
        'docidhist',
        'revisi',
        'docdate',
        'revisidate',
        'group',
        'periode',
        'start_periode',
        'end_periode',
        'employee_id',
        'user_id',
        'first_name',
        'last_name',
        'branch',
        'organization_name',
        'job_position',
        'job_level',
        'performance_score',
        'performance_score_superior',
        'competency_score',
        'competency_score_superior',
        'total_score',
        'total_score_superior',
        'total_score_description',
        'total_score_superior_description',
        'employee_comment',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
