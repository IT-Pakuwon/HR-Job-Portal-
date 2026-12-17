<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $connection = 'pgsql8';

    protected $table = 'tr_activity_log';

    protected $fillable = [
        'id',
        'username',
        'activity_type',
        'activity_status',
        'failure_reason',
        'ip_address',
        'country_code',
        'country',
        'region',
        'city',
        'latitude',
        'longitude',
        'accuracy_radius_km',
        'timezone',
        'asn',
        'network_organization',
        'device_type',
        'device_brand',
        'device_model',
        'operating_system',
        'os_version',
        'browser',
        'browser_version',
        'browser_language',
        'user_agent',
        'request_method',
        'request_path',
        'response_code',
        'status',
        'created_by',
        'created_at',
        'updated_by',
        'updated_at',
        'deleted_by',
        'deleted_at',
        'completed_by',
        'completed_at',
    ];
}
