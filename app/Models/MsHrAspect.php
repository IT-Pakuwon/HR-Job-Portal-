<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrAspect extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_aspect';

    protected $fillable = [
        'aspect_id',
        'aspect_name',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
