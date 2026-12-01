<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    /** Largest single file the VPL pages accept. */
    public const VPL_MAX_BYTES = 5 * 1024 * 1024;

    protected $connection = 'mysql2';
    protected $table = "attachment";

    protected $fillable = ['docid', 'attachname', 'created_user', 'status'];
}
