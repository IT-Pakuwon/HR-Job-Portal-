<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertRetentionApTracking extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_retention_ap_tracking';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'contract_no', 'creditor_acct', 'doc_no', 'doc_date',
        'pkw_original_retention_no', 'pkw_ap_transaction_category', 'pkw_expected_ap_trx_type',
        'pkw_ap_rowid', 'pkw_ap_batch_no', 'pkw_ap_doc_no', 'pkw_ap_doc_date', 'pkw_ap_due_date',
        'pkw_ap_reference_no', 'pkw_ap_trx_type', 'pkw_ap_trx_mode', 'pkw_ap_class_cd',
        'pkw_ap_descs', 'pkw_ap_currency_cd', 'pkw_ap_base_amt', 'pkw_ap_tax_amt', 'pkw_ap_doc_amt',
        'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_void_flag', 'pkw_ap_audit_user',
        'pkw_ap_audit_date', 'pkw_ap_mapping_count', 'pkw_ap_mapping_status',
        'pkw_ap_allocated_percent', 'pkw_ap_allocation_status',
    ];
}
