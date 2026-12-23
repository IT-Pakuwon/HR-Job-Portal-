<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daily Security report header (Operation Non Teknik). Used by the doctype registry of the notifications; the screens query the table directly. */
class TrScDaily extends Model
{
    protected $connection = 'pgsql7';

    protected $table = 'tr_sc_daily';

    public $timestamps = false;
}
