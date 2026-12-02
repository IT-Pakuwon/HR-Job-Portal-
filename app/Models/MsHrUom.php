<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrUom extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_uom';

    public $timestamps = false;

    protected $fillable = [
        'uom_id',
        'uom_name',
        'uom_desc',
        'status',
    ];
}
