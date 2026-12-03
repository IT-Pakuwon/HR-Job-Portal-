<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrDevelopmentHist extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_development_hist';

    protected $primaryKey = 'idhist';

    protected $fillable = [
        'docidhist',
        'revisi',
        'developmentarea_descr',
        'developmentplan_descr',
        'targetdate',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
