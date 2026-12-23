<?php

namespace App\Http\Controllers;

use App\Exports\ParkingDetailExport;
use App\Models\MsCategory;
use App\Models\MsCompany;
use App\Models\MsDepartment;
use App\Models\MsSite;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

/**
 * GA Support > Report Detail Parking.
 * One row per registered vehicle (tr_parking_registration_detail), limited to the user's companies.
 */
class ReportParkingController extends Controller
{
    private const STATUS = [
        'P' => 'On Progress',
        'C' => 'Completed',
        'R' => 'Rejected',
        'D' => 'Revise',
        'X' => 'Cancelled',
        'A' => 'Active',
    ];

    public function index()
    {
        $years = (clone $this->query(new Request()))
            ->reorder()
            ->select(DB::raw('DISTINCT EXTRACT(YEAR FROM pr.parking_regist_date)::int as y'))
            ->whereNotNull('pr.parking_regist_date')
            ->orderByDesc('y')
            ->pluck('y');

        return view('pages.report-parking.index', [
            'years' => $years,
            'statuses' => self::STATUS,
        ]);
    }

    public function json(Request $request)
    {
        $maps = $this->maps();

        return DataTables::of($this->query($request))
            ->editColumn('parking_regist_date', fn ($r) => $this->date($r->parking_regist_date))
            ->editColumn('startdate', fn ($r) => $this->date($r->startdate))
            ->editColumn('enddate', fn ($r) => $this->date($r->enddate))
            ->addColumn('worker_type_label', fn ($r) => $maps['workers'][$r->worker_type] ?? $r->worker_type ?? '-')
            ->addColumn('site', fn ($r) => $maps['sites'][$r->site_id] ?? ($r->site_id ?: '-'))
            ->addColumn('department',fn ($r) => $maps['departments'][$r->department_id] ?? '-')
            ->addColumn('parking_type_label', fn ($r) => $maps['types'][$r->parking_type] ?? $r->parking_type ?? '-')
            ->addColumn('status_label', fn ($r) => self::STATUS[$r->status] ?? $r->status ?? '-')
            ->orderColumn('parking_regist_date', 'pr.parking_regist_date $1')
            ->make(true);
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new ParkingDetailExport($this->rows($request)),
            'report-detail-parking.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        return Pdf::loadView('pages.report-parking.pdf', [
            'rows' => $this->rows($request),
            'from' => $request->date_from,
            'to' => $request->date_to,
            'year' => $request->year,
        ])->setPaper('a4', 'landscape')->download('report-detail-parking.pdf');
    }

    /** Rows as plain arrays, in the report's column order (used by Excel + PDF). */
    private function rows(Request $request)
    {
        $maps = $this->maps();

        return $this->query($request)
            ->orderBy('pr.parking_regist_date', 'desc')
            ->orderBy('pr.docid', 'desc')
            ->get()
            ->map(fn ($r) => [
                $r->docid,
                $this->date($r->parking_regist_date),
                $r->nama ?: '-',
                $maps['sites'][$r->site_id] ?? ($r->site_id ?: '-'),
                $maps['departments'][$r->department_id] ?? '-',
                $maps['workers'][$r->worker_type] ?? $r->worker_type ?? '-',
                $r->nopol ?: '-',
                $r->jenis_kendaraan ?: '-',
                $this->date($r->startdate),
                $this->date($r->enddate),
                $maps['types'][$r->parking_type] ?? $r->parking_type ?? '-',
                self::STATUS[$r->status] ?? $r->status ?? '-',
            ]);
    }

    private function query(Request $request)
    {
        // A row is visible when the registration's company, the vehicle's company,
        // or the company that owns the parking site (ms_site) is one of the user's.
        $companyIds = auth()->user()->scopedCompanyIds();
        $siteIds = MsSite::whereIn('cpny_id', $companyIds)->pluck('siteid')->all();
        $siteSql = "COALESCE(NULLIF(pd.site_id_parking, ''), pr.site_id_parking)";

        $q = DB::connection('pgsql5')
            ->table('tr_parking_registration_detail as pd')
            ->join('tr_parking_registration as pr', 'pr.docid', '=', 'pd.docid')
            ->where(function ($w) use ($companyIds, $siteIds, $siteSql) {
                $w->whereIn('pr.cpny_id', $companyIds)
                    ->orWhereIn('pd.cpny_id', $companyIds)
                    ->orWhereIn(DB::raw($siteSql), $siteIds);
            })
            ->select([
                'pr.docid', 'pr.parking_regist_date',
                'pd.nama', 'pd.worker_type', 'pd.cpny_id', 'pd.department_id', 'pd.nopol', 'pd.jenis_kendaraan',
                'pd.startdate', 'pd.enddate', 'pd.parking_type', 'pd.status',
                DB::raw("$siteSql as site_id"),
            ]);

        if ($request->year) {
            $q->whereRaw('EXTRACT(YEAR FROM pr.parking_regist_date) = ?', [(int) $request->year]);
        }
        if ($request->date_from) {
            $q->whereDate('pr.parking_regist_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $q->whereDate('pr.parking_regist_date', '<=', $request->date_to);
        }
        if ($request->status) {
            $q->where('pd.status', $request->status);
        }

        return $q;
    }

    private function maps(): array
    {
        return [
            'companies' => MsCompany::pluck('cpny_name', 'cpny_id'),
            'departments' => MsDepartment::pluck('department_name', 'department_id'),
            'sites' => MsSite::pluck('site_name', 'siteid'),
            'workers' => MsCategory::where('doctype', 'PKR')->where('type', 'WORKER')->pluck('category_name', 'categoryid'),
            'types' => MsCategory::where('doctype', 'PKR')->where('type', 'TYPE')->pluck('category_name', 'categoryid'),
        ];
    }

    private function date($v): string
    {
        return $v ? Carbon::parse($v)->format('d-M-Y') : '-';
    }
}
