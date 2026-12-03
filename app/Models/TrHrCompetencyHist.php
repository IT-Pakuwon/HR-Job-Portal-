<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrCompetencyHist extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_competency_hist';

    protected $primaryKey = 'idhist';

    protected $fillable = [
        'docidhist',
        'revisi',
        'competency_id',
        'competency_descr',
        'value_pct',
        'pencapaian_value',
        'pencapaian_actual_value',
        'rating_value',
        'value_score',
        'rating_value_desc',
        'rating_value_superior',
        'rating_value_superior_desc',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
