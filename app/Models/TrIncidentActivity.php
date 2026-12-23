<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrIncidentActivity extends Model
{
    protected $connection = 'pgsql7';

    protected $table = 'tr_incident_activity';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['activity_date' => 'datetime'];
}
