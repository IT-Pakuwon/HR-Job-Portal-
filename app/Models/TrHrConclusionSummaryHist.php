<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrConclusionSummaryHist extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_conclusion_summary_hist';

    protected $fillable = [
        'docidhist',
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
