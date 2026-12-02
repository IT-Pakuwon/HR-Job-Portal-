<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrConclusionSummary extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_conclusion_summary';

    protected $fillable = [
        'docid',
        'revisi',
        'approval_summary',
        'employee_comment',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
