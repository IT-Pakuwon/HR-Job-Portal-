<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsDeliveryCategory extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'ms_delivery_category';

    protected $fillable = [
        'deliveryreq_categoryid', 'deliveryreq_category_name', 'status',
        'created_by', 'updated_by', 'deleted_by', 'deleted_at',
    ];

    protected $casts = ['deleted_at' => 'datetime'];
}
