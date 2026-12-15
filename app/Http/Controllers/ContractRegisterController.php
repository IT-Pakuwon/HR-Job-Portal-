<?php

namespace App\Http\Controllers;

use App\Models\ViewPkwAppContractList;
use Illuminate\Http\Request;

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
            'auth_vo', 'pkw_revised_contract_amt', 'percen_progress', 'pkw_contract_status_name',
            'activity_no', 'activity_cd', 'description', 'percent_complete', 'cost_cd',
            'cost_code_name', 'base_budget', 'commited_amt', 'ret_cd', 'ret_limit',
            'max_ret_percent', 'retention_period', 'ret_releasedate', 'retention_release_date1',
        ]);

        abort_if($rows->isEmpty(), 404);

        return response()->json(['contract' => $rows->first(), 'costs' => $rows->unique(fn ($row) => json_encode([
            $row->activity_no, $row->activity_cd, $row->cost_cd, $row->base_budget, $row->commited_amt,
        ]))->values()]);
    }
}
