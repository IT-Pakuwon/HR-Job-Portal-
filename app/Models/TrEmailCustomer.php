<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrEmailCustomer extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'tr_email_customer';
    protected $primaryKey = 'id';

    protected $fillable = [
        'emailto',
        'emailcc',
        'subject',
        'descr',
        'attachment',
        'status_email',
        'emailfrom',
        'created_user',
        'updated_user',
        'status',
    ];
}
