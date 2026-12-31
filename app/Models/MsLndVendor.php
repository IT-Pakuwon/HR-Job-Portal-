<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsLndVendor extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'ms_lnd_vendor';
    protected $guarded = ['id'];
}
