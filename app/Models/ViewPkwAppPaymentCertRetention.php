<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertRetention extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_retention';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'entity_name', 'project_no', 'descs', 'contract_no', 'claim_seq',
        'claim_doc_no', 'claim_doc_date', 'approved_status', 'creditor_acct', 'name',
        'contract_descs', 'subcon_status', 'remarks', 'start_dt', 'end_dt', 'tax_rate',
        'dur_month', 'dur_days', 'currency_cd', 'contract_amt', 'Vat_p', 'VO_plus', 'VO_min',
        'Adv_base', 'Adv_VAT', 'claim_percen_progress', 'progress_amt', 'Prev_Adv_Base',
        'Prev_Adv_VAT', 'Prev_DN_Nett_Alloc', 'Prev_Claim_Base', 'todate_Adv_Base', 'POB_DN_Alloc',
        'submission_amt', 'prev_sub_amt', 'submission_trx_amt', 'claim_ret_amt_current',
        'todate_retention', 'tax_amt', 'whold_amt', 'auth_vo', 'ret_limit', 'ret_todate',
        'max_ret_percent', 'doc_no', 'doc_date', 'release_base', 'wh_rate', 'prev_ret',
        'audit_submit_date', 'L1_USER_ID', 'U1_Name', 'L1_APPR_DATE', 'L2_USER_ID', 'U2_Name',
        'L2_APPR_DATE', 'L3_USER_ID', 'U3_Name', 'L3_APPR_DATE', 'L4_USER_ID', 'U4_Name',
        'L4_APPR_DATE', 'L5_USER_ID', 'U5_Name', 'L5_APPR_DATE', 'user_name', 'tax_cd',
        'bank_acct_no', 'email_addr', 'bank_name', 'bank_acct_name', 'claim_ret_amt',
        'guarantee_descs', 'guarantee_no', 'guarante_exp', 'bank2_acct_no', 'bank2_name',
        'bank2_acct_name', 'siujk_exp', 'costcd_01', 'costcd_02', 'costdescs_01', 'costdescs_02',
        'roc_01', 'roc_02', 'adj_contract_amt', 'siujk_no', 'ret_amt', 'org_doc_no', 'sign_nm_1',
        'sign_nm_2', 'sign_nm_3', 'sign_nm_4', 'sign_nm_5', 'sign_nm_6', 'sign_jb_1', 'sign_jb_2',
        'sign_jb_3', 'sign_jb_4', 'sign_jb_5', 'sign_jb_6', 'guarante_exp_adv', 'guarante_exp_perf',
        'bast_bf_close_rate', 'pkw_project_name', 'pkw_last_claim_no', 'pkw_last_claim_date',
        'pkw_retention_cert_no', 'pkw_retention_cert_date', 'pkw_retention_original_doc_no',
        'pkw_total_vo_amt', 'pkw_revised_contract_amt', 'pkw_remaining_progress_amt',
        'pkw_remaining_progress_percent', 'pkw_contract_duration_days', 'pkw_contract_status_name',
        'pkw_retention_limit_amt', 'pkw_retention_percent', 'pkw_retention_deducted_amt',
        'pkw_previous_retention_release_amt', 'pkw_current_retention_release_amt',
        'pkw_total_retention_release_amt', 'pkw_calculated_retention_balance_amt',
        'pkw_retention_balance_amt', 'pkw_retention_released_percent', 'pkw_retention_status_name',
        'pkw_retention_balance_difference_amt', 'pkw_pc_mapping_count',
        'pkw_legacy_retention_difference_amt', 'pkw_legacy_previous_retention_release_amt',
        'pkw_release_first_audit_date', 'pkw_retention_period_status_name',
    ];
}
