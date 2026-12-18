<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCert extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'entity_name', 'project_no', 'project_name', 'contract_no', 'claim_seq',
        'doc_no', 'doc_date', 'approved_status', 'creditor_acct', 'name', 'contract_descs',
        'subcon_status', 'remarks', 'start_dt', 'end_dt', 'dur_month', 'dur_days', 'currency_cd',
        'contract_amt', 'Vat_p', 'VO_plus', 'VO_min', 'Adv_base', 'Adv_VAT',
        'claim_percen_progress', 'progress_amt', 'Prev_Adv_Base', 'Prev_Adv_VAT',
        'Prev_DN_Base_Alloc', 'Prev_DN_Nett_Alloc', 'Prev_Claim_Base', 'Prev_Claim_Tax',
        'todate_Adv_Base', 'todate_Adv_VAT', 'POB_DN_Alloc', 'submission_amt', 'prev_sub_amt',
        'submission_trx_amt', 'ret_amt', 'todate_retention', 'todate_retention_prev', 'tax_cd',
        'tax_amt', 'whold_amt', 'audit_submit_date', 'reimburs_acct_cd', 'reimburs_div_cd',
        'reimburs_dept_cd', 'reimburs_descs', 'reimburs_total_amt', 'reimburs_wh_amt',
        'L1_USER_ID', 'U1_Name', 'L1_STATUS', 'L1_APPR_DATE', 'L2_USER_ID', 'U2_Name',
        'L2_STATUS', 'L2_APPR_DATE', 'L3_USER_ID', 'U3_Name', 'L3_STATUS', 'L3_APPR_DATE',
        'L4_USER_ID', 'U4_Name', 'L4_STATUS', 'L4_APPR_DATE', 'user_name',
        'b01_roc_no', 'b01_cost_cd', 'b01_cost_nm', 'b02_roc_no', 'b02_cost_cd', 'b02_cost_nm',
        'b03_roc_no', 'b03_cost_cd', 'b03_cost_nm', 'b04_roc_no', 'b04_cost_cd', 'b04_cost_nm',
        'b05_roc_no', 'b05_cost_cd', 'b05_cost_nm', 'bank_acct_no', 'email_addr', 'bank_name',
        'bank_acct_name', 'descs', 'guarantee_no', 'guarante_exp', 'siujk_exp',
        'extended_completion_dt', 'siujk_no', 'jmlhr', 'jmlhrsdprog', 'ref_no', 'due_date',
        'ret_percen', 'pc_adv_doc_no', 'pob_amt', 'tot_reimb', 'nominate', 'up_curprogress',
        'Adj_Contract_Amt', 'claim_pph_rate', 'progress_no', 'prog_contract_amt', 'prog_vo_amt',
        'prev_prog_contract_amt', 'prev_prog_vo_amt', 'max_ret_percent', 'sign_nm_1', 'sign_nm_2',
        'sign_jb_1', 'sign_jb_2', 'cm_claim_remarks', 'guarante_exp_adv', 'guarante_exp_perf',
        'cm_contractor_type_descs', 'prog_vo_add', 'prog_vo_omi', 'signtempl', 'award_dt',
        'approver', 'cost_cd_contract', 'pkw_posted_date', 'pkw_total_vo_amt',
        'pkw_revised_contract_amt', 'pkw_remaining_progress_amt', 'pkw_remaining_progress_percent',
        'pkw_current_claim_amt', 'pkw_current_adv_deduct_amt', 'pkw_current_adv_deduct_vat',
        'pkw_advance_balance_base_amt', 'pkw_advance_balance_vat_amt', 'pkw_current_spk_progress_amt',
        'pkw_current_vo_progress_amt', 'pkw_contract_duration_days', 'pkw_contract_adjustment_amt',
        'pkw_contract_adjustment_status',
    ];
}
