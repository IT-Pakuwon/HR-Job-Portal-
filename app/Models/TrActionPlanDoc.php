<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Action Plan completion document (doctype ACT, one per "Done"; Operation Non Teknik). Used by the doctype registry of the notifications; the screens query the table directly. */
class TrActionPlanDoc extends Model
{
    protected $connection = 'pgsql7';

    protected $table = 'tr_action_plan_doc';

    public $timestamps = false;
}
