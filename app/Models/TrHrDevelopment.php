<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrDevelopment extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_development';

    protected $fillable = [
        'docid',
        'revisi',
        'developmentarea_descr',
        'developmentplan_descr',
        'hasildevelopment',
        'targetdate',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
        'revision_user',
        'revision_date',
    ];
}
