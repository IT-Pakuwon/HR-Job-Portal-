<?php

namespace App\Models\Tenancy;

use Illuminate\Database\Eloquent\Model;

class TsTenantCorrespondent extends Model
{
    protected $connection = 'mysql5';
    protected $table = 'mstenantcorrespondent';
    public $timestamps = false;

    /** mscategory.type that lists the correspondent types. */
    public const TYPE_CATEGORY = 'TYPE CORRESPONDENT';

    protected $fillable = [
        'tenantid', 'categoryid', 'name', 'phone', 'email', 'status',
        'created_user', 'created_datetime', 'lastupdate_user', 'lastupdate_datetime',
    ];

    public function type()
    {
        return $this->belongsTo(TsCategory::class, 'categoryid');
    }
}
