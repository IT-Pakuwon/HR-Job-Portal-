<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Career extends Model
{
    protected $connection = 'mysql3';
    protected $table = "hr_trx_job_apply";

    /** Values of is_reject_by (varchar(1)): who rejected the application. */
    public const REJECT_BY = [
        'I' => 'Internal',
        'E' => 'External (Candidate)',
    ];

    protected $fillable = [
        'docid',
        'cpnyid',
        'group_cpny_id',
        'jobid',
        'applicant_id',
        'apply_date',
        'apply_step',
        'prev_apply_step',
        'is_read',
        'status',
        'created_user',
        'updated_user',
        'completed_user'

    ];
}
