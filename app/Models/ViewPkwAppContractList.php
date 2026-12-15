<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppContractList extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_contract_list';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;
}
