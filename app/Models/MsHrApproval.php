<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MsHrApproval extends Model
{
    protected $connection = 'pgsql2';

    protected $table = 'ms_hr_approval';

    protected $fillable = [
        'employee_id',
        'approval_line1',
        'approval_line2',
        'approval_line3',
        'approval_line4',
        'status',
        'created_user',
        'created_at',
        'updated_user',
        'updated_at',
    ];
}
