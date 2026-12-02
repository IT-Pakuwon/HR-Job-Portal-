<?php

namespace App\Http\Controllers;

use App\Models\MsHrApproval;
use App\Models\MsHrTargetappraisalHdr;
use App\Models\ViewUsersTalenta;
use Illuminate\Support\Facades\Log;

class PerformanceAppraisalController extends Controller
{
    public function index()
    {
        $planning = null;
        $planningError = false;
        $names = collect();
        $npk = trim((string) auth()->user()->npk);

        try {
            $employeeIds = collect();
            if ($npk !== '') {
                $employeeIds = MsHrApproval::where(function ($query) use ($npk) {
                    $query->where('approval_line1', $npk)->orWhere('approval_line2', $npk)->orWhere('approval_line3', $npk);
                })->pluck('employee_id')->push($npk)->filter()->unique()->values();
            }

            $planning = MsHrTargetappraisalHdr::query()
                ->where(function ($query) use ($employeeIds) {
                    if ($employeeIds->isEmpty()) {
                        $query->whereRaw('1 = 0');
                    }
                    foreach ($employeeIds as $employeeId) {
                        $query->orWhereRaw("? = ANY(regexp_split_to_array(COALESCE(employee_id, ''), '\\s*,\\s*'))", [(string) $employeeId]);
                    }
                })->orderByDesc('id')->paginate(15)->withQueryString();

            $ids = $planning->getCollection()->flatMap(fn ($row) => array_map('trim', explode(',', (string) $row->employee_id)))
                ->filter()->unique()->values();
            if ($ids->isNotEmpty()) {
                $names = ViewUsersTalenta::whereIn('employee_id', $ids)->get(['employee_id', 'first_name', 'last_name'])
                    ->mapWithKeys(fn ($employee) => [$employee->employee_id => trim($employee->first_name.' '.$employee->last_name)]);
            }
        } catch (\Throwable $exception) {
            Log::warning('Unable to load performance planning list', ['exception' => $exception]);
            $planningError = true;
        }

        return view('pages.performance-management.appraisals', compact('planning', 'planningError', 'names'));
    }
}
