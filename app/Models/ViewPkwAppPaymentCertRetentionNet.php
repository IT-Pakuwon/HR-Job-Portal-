<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertRetentionNet extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_retention_net';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'pkw_project_name', 'contract_no', 'creditor_acct', 'name',
        'doc_no', 'doc_date', 'currency_cd', 'pkw_last_claim_no', 'pkw_last_claim_date',
        'pkw_retention_deducted_amt', 'pkw_previous_retention_release_amt',
        'pkw_current_retention_release_amt', 'pkw_total_retention_release_amt',
        'pkw_retention_balance_amt', 'pkw_retention_status_name', 'pkw_ap_trx_record_count',
        'pkw_ap_doc_date', 'pkw_ap_trx_type', 'pkw_ap_trx_mode', 'pkw_ap_sequence_no',
        'pkw_ap_sequence_count', 'pkw_ap_tax_cd', 'pkw_ap_tax_rate', 'pkw_ap_base_amt',
        'pkw_ap_tax_amt', 'pkw_ap_gross_amt', 'pkw_ap_withholding_amt', 'pkw_final_net_amt',
        'pkw_retention_detail_count', 'pkw_detail_base_amt', 'pkw_detail_vat_amt',
        'pkw_detail_gross_amt', 'pkw_wh_record_count', 'pkw_wh_doc_no', 'pkw_wh_ledger_amt',
        'pkw_release_base_difference_amt', 'pkw_detail_base_difference_amt',
        'pkw_gross_difference_amt', 'pkw_ap_calculation_difference_amt', 'pkw_wh_difference_amt',
        'pkw_ap_mapping_status', 'pkw_wh_mapping_status', 'pkw_reconciliation_status',
        'pkw_ap_audit_user', 'pkw_ap_audit_date', 'pkw_ap_incomplete_count',
        'pkw_detail_incomplete_count', 'pkw_wh_incomplete_count',
    ];
}
