<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrPerformanceHist extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_performance_hist';

    protected $primaryKey = 'idhist';

    protected $fillable = [
        'docidhist',
        'revisi',
        'aspect_id',
        'job_descr',
        'indicator',
        'batas_waktu',
        'value_pct',
        'target',
        'uom_id',
        'monitoring_actual',
        'actual',
        'rating_value',
        'score',
        'value_score',
        'rating_value_desc',
        'polarisasi',
        'actual_superior',
        'rating_value_superior',
        'score_superior',
        'value_score_superior',
        'rating_value_superior_desc',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
