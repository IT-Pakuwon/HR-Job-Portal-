<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrForm extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_form';

    protected $fillable = [
        'group',
        'form_id',
        'form_name',
        'value_pct',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
