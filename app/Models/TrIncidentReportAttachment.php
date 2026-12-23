<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrIncidentReportAttachment extends Model
{
    protected $connection = 'pgsql7';

    protected $table = 'tr_incident_report_attachment';

    protected $guarded = ['id'];
}
