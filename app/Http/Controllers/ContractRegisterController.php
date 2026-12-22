<?php

namespace App\Http\Controllers;

use App\Models\ViewPkwAppContractList;
use App\Models\ViewPkwAppPaymentCert;
use App\Models\ViewPkwAppPaymentCertAdvance;
use App\Models\ViewPkwAppPaymentCertApproval;
use App\Models\ViewPkwAppPaymentCertNet;
use App\Models\ViewPkwAppPaymentCertApTracking;
use App\Models\ViewPkwAppPaymentCertApSummary;
use App\Models\ViewPkwAppPaymentCertRetention;
use App\Models\ViewPkwAppPaymentCertRetentionApTracking;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ContractRegisterController extends Controller
{
    public function index()
    {
        // The view also contains activity and budget rows. Select only contract-level
        // fields so repeated detail rows do not inflate the register's totals.
        $contracts = ViewPkwAppContractList::query()->select([
            'entity_cd', 'project_no', 'project_name', 'contract_no', 'contractor_id',
            'name', 'contract_descs', 'remarks', 'contract_amt', 'auth_vo',
            'pkw_revised_contract_amt', 'percen_progress', 'pkw_contract_status_name',
            'pkw_progress_status_name', 'pkw_approval_status_name', 'currency_cd',
            'start_dt', 'end_dt', 'award_dt', 'signing_date', 'complete_dt',
        ])->distinct()->get();

        return view('pages.contract-register.index', compact('contracts'));
    }

    public function detail(Request $request)
    {
        $key = $request->validate([
            'entity_cd' => ['required', 'string', 'max:100'],
            'project_no' => ['required', 'string', 'max:100'],
            'contract_no' => ['required', 'string', 'max:100'],
        ]);

        $rows = ViewPkwAppContractList::query()->where($key)->get([
            'entity_cd', 'project_no', 'project_name', 'contract_no', 'name', 'remarks',
            'contract_descs', 'pkw_creditor_acct', 'start_dt', 'end_dt', 'contract_amt',
            'auth_vo', 'pkw_revised_contract_amt', 'percen_progress', 'progress_amt',
            'pkw_remaining_progress_amt', 'currency_cd', 'pkw_contract_status_name',
            'contractor_type_descs', 'nominate', 'pkw_approval_status_name', 'award_dt',
            'pkw_contract_duration_days', 'closing_date',
            'activity_no', 'activity_cd', 'description', 'percent_complete', 'cost_cd',
            'cost_code_name', 'base_budget', 'commited_amt', 'ret_cd', 'ret_limit',
            'max_ret_percent', 'retention_period', 'ret_releasedate', 'retention_release_date1',
        ]);

        abort_if($rows->isEmpty(), 404);

        return response()->json(['contract' => $rows->first(), 'costs' => $rows->unique(fn ($row) => json_encode([
            $row->activity_no, $row->activity_cd, $row->cost_cd, $row->base_budget, $row->commited_amt,
        ]))->values()]);
    }

    public function tabData(Request $request, string $tab)
    {
        $key = $request->validate([
            'entity_cd' => ['required', 'string', 'max:100'],
            'project_no' => ['required', 'string', 'max:100'],
            'contract_no' => ['required', 'string', 'max:100'],
        ]);

        $sources = [
            'advance' => [[ViewPkwAppPaymentCertAdvance::class, ['doc_no', 'doc_date', 'due_date', 'currency_cd', 'pkw_advance_type_name', 'pkw_advance_percent', 'pkw_advance_gross_amt', 'pkw_advance_net_amt', 'pkw_advance_req_status']]],
            'claims' => [
                [ViewPkwAppPaymentCert::class, ['doc_no', 'doc_date', 'claim_seq', 'approved_status', 'currency_cd', 'claim_percen_progress', 'pkw_current_claim_amt', 'pkw_posted_date']],
                [ViewPkwAppPaymentCertNet::class, ['doc_no', 'currency_cd', 'pkw_current_claim_amt', 'pkw_vat_amt', 'pkw_withholding_amt', 'pkw_calculated_gross_amt', 'pkw_calculated_net_amt', 'pkw_net_reconciliation_status']],
                [ViewPkwAppPaymentCertApproval::class, ['doc_no', 'pkw_approval_level', 'pkw_approver_id', 'pkw_approver_name', 'pkw_approval_status', 'pkw_approval_date', 'pkw_approval_record_type', 'pkw_his_cancel']],
                [ViewPkwAppPaymentCertApTracking::class, ['doc_no', 'pkw_ap_rowid', 'pkw_ap_doc_no', 'pkw_ap_doc_date', 'pkw_ap_due_date', 'pkw_ap_trx_type', 'pkw_ap_currency_cd', 'pkw_ap_doc_amt', 'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_allocation_status', 'pkw_ap_transaction_category', 'pkw_ap_is_active', 'pkw_ap_void_flag']],
            ],
            'retention' => [[ViewPkwAppPaymentCertRetention::class, ['doc_no', 'doc_date', 'claim_doc_no', 'currency_cd', 'pkw_retention_status_name', 'pkw_retention_deducted_amt', 'pkw_previous_retention_release_amt', 'pkw_current_retention_release_amt', 'pkw_retention_balance_amt']]],
            'payments' => [
                [ViewPkwAppPaymentCertApSummary::class, ['doc_no', 'pkw_ap_doc_no', 'pkw_ap_doc_date', 'pkw_ap_due_date', 'pkw_ap_trx_type', 'currency_cd', 'pkw_ap_doc_amt', 'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_allocation_status']],
                [ViewPkwAppPaymentCertRetentionApTracking::class, ['doc_no', 'pkw_ap_doc_no', 'pkw_ap_doc_date', 'pkw_ap_due_date', 'pkw_ap_trx_type', 'pkw_ap_currency_cd', 'pkw_ap_doc_amt', 'pkw_ap_allocated_amt', 'pkw_ap_balance_amt', 'pkw_ap_allocation_status']],
            ],
        ];

        abort_unless(isset($sources[$tab]), 404);

        if ($tab === 'claims') {
            $labels = ['claims', 'net', 'approval', 'ap_tracking'];
            $data = [];
            $errors = [];
            $pdo = DB::connection('sqlsrv6')->getPdo();
            $timeoutAttribute = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT')
                ? constant('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') : null;
            $connectionOptions = config('database.connections.sqlsrv6.options', []);
            $previousTimeout = $timeoutAttribute !== null ? ($connectionOptions[$timeoutAttribute] ?? 5) : null;

            try {
                if ($timeoutAttribute !== null) {
                    $pdo->setAttribute($timeoutAttribute, 30);
                }

                foreach ($sources[$tab] as $index => [$model, $columns]) {
                    try {
                        $data[] = $model::query()->where($key)->select($columns)->distinct()->get();
                    } catch (QueryException $exception) {
                        Log::error('Contract register claim source failed', [
                            'source' => $labels[$index],
                            'model' => $model,
                            'sql_state' => $exception->errorInfo[0] ?? $exception->getCode(),
                            'database_error' => $exception->errorInfo[2] ?? $exception->getMessage(),
                        ]);
                        $data[] = [];
                        $errors[] = $labels[$index];
                    }
                }
            } finally {
                if ($timeoutAttribute !== null) {
                    $pdo->setAttribute($timeoutAttribute, $previousTimeout);
                }
            }

            return response()->json(['data' => $data, 'errors' => $errors]);
        }

        return response()->json(collect($sources[$tab])->map(function ($source) use ($key) {
            [$model, $columns] = $source;
            return $model::query()->where($key)->select($columns)->distinct()->get();
        })->all());
    }
}
