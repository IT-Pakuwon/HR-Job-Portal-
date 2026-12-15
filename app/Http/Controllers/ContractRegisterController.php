<?php

namespace App\Http\Controllers;

use App\Models\ViewPkwAppContractList;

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

        return view('contract-register.index', compact('contracts'));
    }
}
