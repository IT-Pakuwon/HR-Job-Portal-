<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertNet extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_net';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'contract_no', 'doc_no', 'doc_date', 'creditor_acct',
        'approved_status', 'currency_cd', 'pkw_progress_percent', 'pkw_progress_amt',
        'pkw_total_submission_amt', 'pkw_previous_submission_amt', 'pkw_current_claim_amt',
        'pkw_retention_percent', 'pkw_retention_amt', 'pkw_base_amt', 'pkw_tax_cd',
        'pkw_vat_amt', 'pkw_withholding_amt', 'pkw_reimbursement_amt', 'pkw_reimbursement_wh_amt',
        'pkw_pob_amt', 'pkw_calculated_gross_amt', 'pkw_calculated_net_amt', 'pkw_audit_user',
        'pkw_audit_date', 'pkw_submit_date', 'pkw_posted_date', 'pkw_ap_record_count',
        'pkw_ap_main_count', 'pkw_ap_review_count', 'pkw_ap_main_doc_amt',
        'pkw_ap_advance_deduct_amt', 'pkw_ap_withholding_amt', 'pkw_ap_credit_note_amt',
        'pkw_ap_candidate_net_amt', 'pkw_net_difference_amt', 'pkw_net_reconciliation_status',
    ];
}
