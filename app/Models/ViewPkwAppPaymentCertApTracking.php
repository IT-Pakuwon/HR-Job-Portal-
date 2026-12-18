<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertApTracking extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_ap_tracking';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'contract_no', 'doc_no', 'doc_date', 'creditor_acct', 'name',
        'approved_status', 'currency_cd', 'pkw_progress_percent', 'pkw_current_claim_amt',
        'pkw_retention_amt', 'pkw_claim_vat_amt', 'pkw_claim_wh_amt', 'pkw_ap_rowid',
        'pkw_ap_batch_no', 'pkw_ap_doc_no', 'pkw_ap_doc_date', 'pkw_ap_due_date',
        'pkw_ap_reference_no', 'pkw_ap_trx_type', 'pkw_ap_trx_mode', 'pkw_ap_class_cd',
        'pkw_ap_descs', 'pkw_ap_currency_cd', 'pkw_ap_base_amt', 'pkw_ap_tax_amt',
        'pkw_ap_doc_amt', 'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_void_flag',
        'pkw_ap_allocated_percent', 'pkw_ap_allocation_status', 'pkw_mapping_source',
        'pkw_ap_candidate_count', 'pkw_mapping_status', 'pkw_ap_audit_user', 'pkw_ap_audit_date',
        'pkw_ap_transaction_category', 'pkw_ap_is_active', 'pkw_ap_currency_match',
    ];
}
