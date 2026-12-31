<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrLndExtTrainingDetailRegistration extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'tr_lnd_ext_training_detail_registration';
    protected $guarded = ['id'];
}
