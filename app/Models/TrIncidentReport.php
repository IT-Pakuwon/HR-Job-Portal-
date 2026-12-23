<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrIncidentReport extends Model
{
    use SoftDeletes;

    protected $connection = 'pgsql7';

    protected $table = 'tr_incident_report';

    protected $guarded = ['id'];

    protected $casts = [
        'incident_date' => 'date',
        'victim_human' => 'boolean',
        'victim_object' => 'boolean',
    ];

    public function activities()
    {
        return $this->hasMany(TrIncidentActivity::class, 'incident_id', 'incident_id')->orderBy('id');
    }
}
