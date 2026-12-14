<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daily Housekeeping report header (Operation Non Teknik). Used by the doctype registry of the notifications; the screens query the table directly. */
class TrHkDaily extends Model
{
    protected $connection = 'pgsql7';

    protected $table = 'tr_hk_daily';

    public $timestamps = false;
}
