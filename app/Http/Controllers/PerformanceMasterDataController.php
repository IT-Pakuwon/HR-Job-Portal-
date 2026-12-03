<?php

namespace App\Http\Controllers;

use App\Models\MsHrApproval;
use App\Models\ViewUsersTalenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PerformanceMasterDataController extends Controller
{
    public function index(Request $request)
    {
        $approvals = null;
        $names = collect();
        $departments = collect();
        $companies = collect();
        $error = false;
        $filters = [
            'npk' => trim((string) $request->query('npk', '')),
            'name' => trim((string) $request->query('name', '')),
            'department' => trim((string) $request->query('department', '')),
            'company' => trim((string) $request->query('company', '')),
        ];

        try {
            $active = ViewUsersTalenta::where('status_talenta', 'Active');
            $departments = (clone $active)->whereNotNull('organization_name')->distinct()->orderBy('organization_name')->pluck('organization_name');
            $companies = (clone $active)->whereNotNull('branch')->distinct()->orderBy('branch')->pluck('branch');

            $query = MsHrApproval::query()->orderBy('employee_id');
            if ($filters['npk'] !== '') {
                $query->whereRaw('employee_id::text ILIKE ?', ['%'.$filters['npk'].'%']);
            }
            if ($filters['name'] !== '' || $filters['department'] !== '' || $filters['company'] !== '') {
                $emp = ViewUsersTalenta::query();
                if ($filters['name'] !== '') {
                    $emp->whereRaw("(COALESCE(first_name,'') || ' ' || COALESCE(last_name,'')) ILIKE ?", ['%'.$filters['name'].'%']);
                }
                if ($filters['department'] !== '') {
                    $emp->where('organization_name', $filters['department']);
                }
                if ($filters['company'] !== '') {
                    $emp->where('branch', $filters['company']);
                }
                $query->whereIn('employee_id', $emp->pluck('employee_id'));
            }
            $approvals = $query->paginate(20)->withQueryString();

            $ids = $approvals->getCollection()->flatMap(fn ($r) => [$r->employee_id, $r->approval_line1, $r->approval_line2, $r->approval_line3, $r->approval_line4])
                ->filter()->unique()->values();
            $names = ViewUsersTalenta::whereIn('employee_id', $ids)->get(['employee_id', 'first_name', 'last_name'])
                ->mapWithKeys(fn ($e) => [(string) $e->employee_id => trim($e->first_name.' '.$e->last_name)]);
        } catch (\Throwable $e) {
            Log::warning('Unable to load KPI approval master data', ['exception' => $e]);
            $error = true;
        }

        return view('pages.performance-management.master-data', compact('approvals', 'names', 'error', 'filters', 'departments', 'companies'));
    }
}
