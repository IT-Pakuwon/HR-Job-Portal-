<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrRating extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_hr_rating';

    public $timestamps = false;

    protected $fillable = [
        'score',
        'rating',
        'description',
    ];
}
