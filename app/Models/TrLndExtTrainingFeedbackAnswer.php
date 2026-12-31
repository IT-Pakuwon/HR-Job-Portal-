<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrLndExtTrainingFeedbackAnswer extends Model
{
    protected $connection = 'pgsql5';
    protected $table = 'tr_lnd_ext_training_feedback_answer';
    protected $guarded = ['id'];
}
