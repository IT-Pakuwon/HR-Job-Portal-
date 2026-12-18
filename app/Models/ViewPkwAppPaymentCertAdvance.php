<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertAdvance extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_advance';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'entity_name', 'company_name', 'project_no', 'project_name', 'contract_no',
        'Contract_RID', 'creditor_acct', 'creditor_name', 'Creditor_BankName_01',
        'Creditor_BankAcct_01', 'Creditor_BankAcctName_01', 'Creditor_BankName_02',
        'Creditor_BankAcct_02', 'Creditor_BankAcctName_02', 'email_addr', 'contractor_type',
        'contract_type_descs', 'charge2unit', 'contract_archive_no', 'remarks',
        'contract_approval_date', 'status_approval', 'subcon_status', 'start_dt', 'end_dt',
        'extended_completion_dt', 'terminate_date', 'terminate_approval', 'closing_date',
        'close_approval', 'ContractDurationYears', 'ContractDurationMonths', 'ContractDurationDays',
        'Contract_Currency', 'contract_amt', 'ValidStatus',
        'CT_ROC_01', 'CT_CostCd_01', 'CT_CostNm_01', 'CT_ROC_02', 'CT_CostCd_02', 'CT_CostNm_02',
        'CT_ROC_03', 'CT_CostCd_03', 'CT_CostNm_03', 'CT_ROC_04', 'CT_CostCd_04', 'CT_CostNm_04',
        'CT_ROC_05', 'CT_CostCd_05', 'CT_CostNm_05', 'CT_ROC_06', 'CT_CostCd_06', 'CT_CostNm_06',
        'CT_ROC_07', 'CT_CostCd_07', 'CT_CostNm_07', 'CT_ROC_08', 'CT_CostCd_08', 'CT_CostNm_08',
        'CT_ROC_09', 'CT_CostCd_09', 'CT_CostNm_09', 'CT_ROC_010', 'CT_CostCd_010', 'CT_CostNm_010',
        'Adv_seq', 'doc_no', 'doc_date', 'due_date', 'flag', 'audit_date', 'currency_cd',
        'PrevAccumAdv_MbaseAmt', 'PrevAccumAdv_MtaxAmt', 'mbase_amt', 'tax_cd', 'tax_rate',
        'mtax_amt', 'deduct_rate', 'mdeduct_amt', 'PreparedbyID', 'PreparedbyName', 'auth_voPlus',
        'auth_voMinus', 'adj_ctr', 'Prg_CurrProgress_Percent', 'Prg_CurrProgress_Amt',
        'Last_Claim_Date', 'Last_Claim_No', 'submission_amt', 'Prev_Submission_Amt',
        'Net_Submission_Amt', 'Claim_progress_amt', 'Claim_progress_Percent', 'TD_Ret_Amt',
        'TD_PoBAllocOnClaim_MbaseAmt', 'TD_PoBAllocOnClaim_MTaxAmt', 'TD_PoBAllocOnClaim_MDeductAmt',
        'TD_AdvAllocOnClaim_MbaseAmt', 'TD_AdvAllocOnClaim_MTaxAmt', 'TD_AdvAllocOnClaim_MDeductAmt',
        'TD_Claim_Base_Amt', 'TD_Claim_Tax_Amt', 'TD_Claim_Deduct_Amt',
        'Auth01_UserID', 'Auth01_UserName', 'Auth01_ApprStatus', 'Auth01_ApprDate',
        'Auth02_UserID', 'Auth02_UserName', 'Auth02_ApprStatus', 'Auth02_ApprDate',
        'Auth03_UserID', 'Auth03_UserName', 'Auth03_ApprStatus', 'Auth03_ApprDate',
        'Auth04_UserID', 'Auth04_UserName', 'Auth04_ApprStatus', 'Auth04_ApprDate',
        'Auth05_UserID', 'Auth05_UserName', 'Auth05_ApprStatus', 'Auth05_ApprDate',
        'Auth06_UserID', 'Auth06_UserName', 'Auth06_ApprStatus', 'Auth06_ApprDate',
        'Auth07_UserID', 'Auth07_UserName', 'Auth07_ApprStatus', 'Auth07_ApprDate',
        'StringAdvPrevDt', 'sign_nm_1', 'sign_nm_2', 'sign_nm_3', 'sign_nm_4', 'sign_nm_5',
        'sign_nm_6', 'sign_jb_1', 'sign_jb_2', 'sign_jb_3', 'sign_jb_4', 'sign_jb_5', 'sign_jb_6',
        'guarante_exp_adv', 'guarante_exp_perf', 'signtempl', 'approver', 'award_dt',
        'pkw_advance_type_name', 'pkw_advance_gross_amt', 'pkw_advance_net_amt',
        'pkw_advance_percent', 'pkw_advance_req_no', 'pkw_advance_req_status', 'pkw_ap_rowid',
        'pkw_ap_advance_no', 'pkw_ap_advance_date', 'pkw_ap_batch_no', 'pkw_ap_trx_type',
        'pkw_ap_ref_no', 'pkw_ap_base_amt', 'pkw_ap_tax_amt', 'pkw_ap_doc_amt',
        'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_deduct_amt', 'pkw_ap_void_flag',
        'pkw_ap_match_count', 'pkw_req_match_count', 'pkw_mapping_source', 'pkw_mapping_status',
        'pkw_ap_allocation_percent', 'pkw_ap_allocation_status', 'pkw_ap_summary_rank',
        'pkw_ap_min_project', 'pkw_ap_max_project', 'pkw_ap_summary_include',
    ];
}
