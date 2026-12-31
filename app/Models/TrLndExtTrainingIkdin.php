<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrLndExtTrainingIkdin extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'tr_lnd_ext_training_ikdin';
    protected $guarded = ['id'];
}
