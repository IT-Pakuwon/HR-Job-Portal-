<?php

namespace App\Http\Controllers;

use App\Models\MsHrPeriode;
use App\Models\ViewUsersTalenta;
use App\Services\AppraisalTrackingData;
use Illuminate\Http\Request;

class ReportAppraisalController extends Controller
{
    public function index()
    {
        $periods = MsHrPeriode::orderByDesc('periode')->pluck('periode')->push((int) now('Asia/Jakarta')->year)->filter()->unique()->sortDesc()->values();
        $employmentStatuses = ViewUsersTalenta::whereNotNull('employment_status')->where('employment_status', '<>', '')->distinct()->orderBy('employment_status')->pluck('employment_status');
        $branches = ViewUsersTalenta::whereNotNull('branch')->where('branch', '<>', '')->distinct()->pluck('branch')
            ->merge(\App\Models\TrHrAppraisal::whereNotNull('branch')->where('branch', '<>', '')->distinct()->pluck('branch'))->unique()->sort()->values();
        $reportMode = true;
        return view('pages.performance-management.tracking', compact('periods', 'employmentStatuses', 'branches', 'reportMode'));
    }

    public function data(Request $request, AppraisalTrackingData $data)
    {
        return $data->data($request);
    }

    public function export(Request $request, AppraisalTrackingData $data)
    {
        $rows = collect();
        $page = 1;
        do {
            $result = $data->data($request, 500, $page)->getData(true);
            foreach ($result['data'] as $row) {
                if ($request->input('stage') === 'performance') {
                    $rows->push([$rows->count() + 1, $row['npk'] ?? '', $row['name'] ?? '', $row['period'] ?? '', $row['branch'] ?? '', $row['department'] ?? '', $row['employment_status'] ?? '', $row['performance_score'] ?? '', $row['competency_score'] ?? '', $row['total_score'] ?? '']);
                    continue;
                }
                $rows->push([
                    $row['docid'] ?? '', $row['name'] ?? '', $row['period'] ?? '',
                    $row['branch'] ?? '', $row['department'] ?? '', $row['employment_status'] ?? '',
                    $row['join_date'] ?? '', $row['approval'] ?? '', $row['status'] ?? '',
                ]);
            }
            $page++;
        } while ($page <= $result['last_page']);

        $stage = $request->input('stage');
        if ($request->input('format') === 'pdf') {
            $headings = (new \App\Exports\AppraisalReportExport(collect(), $stage === 'performance'))->headings();
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pages.performance-management.appraisal-report-pdf', [
                'headings' => $headings, 'rows' => $rows, 'stage' => $stage,
                'period' => $request->input('period'), 'branch' => $request->input('branch'),
                'employmentStatus' => $request->input('employment_status'), 'search' => $request->input('search'),
            ])->setPaper('a4', 'landscape')->download('report_appraisal_'.$stage.'_'.now('Asia/Jakarta')->format('Ymd_His').'.pdf');
        }
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AppraisalReportExport($rows, $stage === 'performance'),
            'report_appraisal_'.$stage.'_'.now('Asia/Jakarta')->format('Ymd_His').'.xlsx'
        );
    }

}
