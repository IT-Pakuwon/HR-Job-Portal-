<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertApproval extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_approval';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'contract_no', 'doc_no', 'doc_date', 'creditor_acct',
        'approved_status', 'pkw_approval_level', 'pkw_approver_id', 'pkw_approver_name',
        'pkw_approval_status', 'pkw_his_cancel', 'pkw_claim_submit_date', 'pkw_claim_audit_date',
        'pkw_claim_posted_date', 'pkw_approval_record_type', 'pkw_approval_type',
        'pkw_approval_date',
    ];
}
