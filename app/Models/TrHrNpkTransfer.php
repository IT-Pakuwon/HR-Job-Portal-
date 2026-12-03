<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrHrNpkTransfer extends Model
{
    protected $connection = 'pgsql5';

    protected $table = 'tr_hr_npk_transfer';

    public $timestamps = false;

    protected $guarded = [];
}
