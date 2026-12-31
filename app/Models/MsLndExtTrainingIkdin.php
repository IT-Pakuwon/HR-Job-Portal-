<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsLndExtTrainingIkdin extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'ms_lnd_ext_training_ikdin';
    protected $guarded = ['id'];
}
