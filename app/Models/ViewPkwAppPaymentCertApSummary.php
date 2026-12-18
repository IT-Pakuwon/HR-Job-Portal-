<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertApSummary extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_ap_summary';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'project_name', 'contract_no', 'doc_no', 'doc_date',
        'creditor_acct', 'name', 'currency_cd', 'approved_status', 'claim_seq',
        'claim_percen_progress', 'pkw_current_claim_amt', 'pkw_retention_amt', 'pkw_claim_tax_amt',
        'pkw_claim_wh_amt', 'pkw_ap_rowid', 'pkw_ap_batch_no', 'pkw_ap_doc_no', 'pkw_ap_doc_date',
        'pkw_ap_due_date', 'pkw_ap_trx_type', 'pkw_ap_base_amt', 'pkw_ap_tax_amt', 'pkw_ap_doc_amt',
        'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_allocated_percent',
        'pkw_ap_mapping_status', 'pkw_ap_allocation_status', 'pkw_ap_total_record',
        'pkw_ap_audit_user', 'pkw_ap_audit_date', 'pkw_posted_date', 'pkw_ap_posting_check',
    ];
}
