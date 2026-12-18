<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewPkwAppPaymentCertRetentionDetail extends Model
{
    protected $connection = 'sqlsrv6';

    protected $table = 'view_pkw_app_payment_cert_retention_detail';

    public $incrementing = false;

    protected $primaryKey = null;

    public $timestamps = false;

    protected $fillable = [
        'entity_cd', 'project_no', 'contract_no', 'creditor_acct', 'doc_no', 'doc_date',
        'pkw_last_claim_no', 'pkw_release_trx_type', 'pkw_original_retention_no',
        'pkw_original_retention_date', 'pkw_original_retention_trx_type',
        'pkw_original_retention_seq_no', 'pkw_original_trx_date', 'pkw_original_doc_ref',
        'pkw_original_currency_cd', 'pkw_original_currency_rate', 'pkw_release_base_amt',
        'pkw_release_doc_amt', 'pkw_bast_bf_close_rate', 'pkw_retention_audit_date',
        'pkw_release_vat_amt',
    ];
}
