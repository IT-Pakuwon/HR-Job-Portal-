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

    protected $fillable = [
        'entity_cd', 'project_no', 'project_name', 'contract_no', 'contractor_type',
        'wrkplan_no', 'subcon_status', 'contract_descs', 'contractor_id', 'name',
        'nominate', 'start_dt', 'end_dt', 'award_dt', 'signing_date', 'contract_approval_date',
        'complete_dt', 'currency_cd', 'contract_amt', 'min_claim', 'contract_vo', 'ret_cd',
        'ret_limit', 'max_ret_percent', 'retention_period', 'ret_releasedate', 'percen_progress',
        'progress_amt', 'trx_type', 'jlno', 'audit_user', 'audit_date', 'activity_no',
        'activity_cd', 'start_date', 'end_date', 'description', 'percent_complete',
        'workplan_audit_user', 'workplan_audit_date', 'budget_activity_cd', 'workplan_description',
        'cost_cd', 'cost_code_name', 'base_budget', 'status', 'budget_audit_user',
        'budget_audit_date', 'roc_no', 'cluster_cd', 'cluster_name', 'lot_no', 'property_cd',
        'property_name', 'expression', 'commited_amt', 'unit_percen_progress', 'unit_progress_amt',
        'unit_audit_user', 'unit_audit_date', 'auth_vo', 'contractor_type_descs', 'address1',
        'address2', 'address3', 'post_cd', 'telephone_no', 'fax_no', 'siujk_no', 'siujk_exp',
        'remarks', 'retention_release_date1', 'closing_date', 'terminate_date', 'status_approval',
        'close_approval', 'terminate_approval', 'pkw_creditor_acct', 'pkw_revised_contract_amt',
        'pkw_remaining_progress_amt', 'pkw_remaining_progress_percent', 'pkw_contract_duration_days',
        'pkw_contract_status_name', 'pkw_approval_status_name', 'pkw_progress_status_name',
    ];
}
