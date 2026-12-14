<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrDeliveryRequest extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_delivery_request';

    protected $fillable = [
        'deliveryreqid', 'deliveryreqdate', 'cpny_id', 'department_id', 'user_peminta',
        'deliveryreq_categoryid', 'deliveryreq_descr', 'status', 'status_pekerjaan',
        'created_by', 'updated_by', 'deleted_by', 'deleted_at', 'completed_by', 'completed_at',
    ];

    protected $casts = [
        'deliveryreqdate' => 'date',
        'deleted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
