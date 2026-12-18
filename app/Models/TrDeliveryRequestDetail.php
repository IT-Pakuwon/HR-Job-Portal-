<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrDeliveryRequestDetail extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_delivery_request_detail';

    protected $fillable = [
        'deliveryreqid', 'cpny_id', 'department_id', 'user_peminta', 'deliveryreqno',
        'deliveryreq_refnbr', 'deliveryreq_penerima', 'deliveryreq_address', 'status',
        'schedule_date', 'status_pekerjaan', 'pic_delivery', 'pic_delivery_datetime', 'deliveryreq_descr',
        'deliveryreq_latitude', 'deliveryreq_longitude', 'created_by', 'updated_by',
        'deleted_by', 'deleted_at', 'completed_by', 'completed_at',
    ];

    protected $casts = [
        'deliveryreqno' => 'integer',
        'schedule_date' => 'date:Y-m-d',
        'pic_delivery_datetime' => 'datetime',
        'deliveryreq_latitude' => 'decimal:7',
        'deliveryreq_longitude' => 'decimal:7',
        'deleted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
