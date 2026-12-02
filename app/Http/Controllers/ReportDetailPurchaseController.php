<?php

namespace App\Http\Controllers;

use App\Models\MsDepartment;
use App\Models\User;
use App\Models\Usercpny;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Report Detail Purchase = "KPI Purchaser".
 *
 * Per purchaser (CS created_by): SPPBJKT handled, CS made, on-time vs late,
 * point (days) and amount of the selected vendor (DPP only).
 *
 * Time = CS assign date up to the FIRST CS submit (revisions are excluded),
 * counted as calendar days with the assign day included (1 Dec -> 5 Dec = 5 days).
 * Benchmark: SPPB 4, SPPK 2, SPPJ/SPPT 10 (<= 150jt per vendor) or 20 (> 150jt per vendor).
 * Point = benchmark - days (negative = late).
 */
class ReportDetailPurchaseController extends Controller
{
    private const VENDOR_LIMIT = 150000000;

    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        return view('pages.report-detail-purchase.index');
    }

    public function json(Request $request)
    {
        $user = Auth::user();

        $query = DB::connection('pgsql')
            ->table('tr_cs as h')
            ->leftJoin('tr_sppb as b', 'b.sppbid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppj as j', 'j.sppjid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppk as k', 'k.sppkid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppt as t', 't.spptid', '=', 'h.sppbjktid')
            ->whereNotNull('h.assigndate')
            ->whereNotNull('h.submitdate')
            ->whereNull('h.deleted_at')
            ->where(function ($q) {
                // first CS only, CS revisions are outside the KPI
                $q->whereNull('h.rev_csid')->orWhere('h.rev_csid', 0);
            })
            ->whereNotIn('h.status', ['X'])
            ->select([
                DB::raw('h.id as cs_pk'),
                DB::raw('COALESCE(b.id, j.id, k.id, t.id) as doc_id'),
                'h.csid', 'h.csdate', 'h.sppbjktid', 'h.cpny_id', 'h.department_id', 'h.user_peminta', 'h.keperluan',
                'h.status', 'h.created_by', 'h.assigndate', 'h.submitdate',
                'h.vendorname1', 'h.vendorname2', 'h.vendorname3', 'h.vendorname4', 'h.vendorname5', 'h.vendorname6',
                'h.taxselectedvendor1', 'h.taxselectedvendor2', 'h.taxselectedvendor3',
                'h.taxselectedvendor4', 'h.taxselectedvendor5', 'h.taxselectedvendor6',
                'h.grandtotalselectedvendor1', 'h.grandtotalselectedvendor2', 'h.grandtotalselectedvendor3',
                'h.grandtotalselectedvendor4', 'h.grandtotalselectedvendor5', 'h.grandtotalselectedvendor6',
                'h.totalselectedvendor1', 'h.totalselectedvendor2', 'h.totalselectedvendor3',
                'h.totalselectedvendor4', 'h.totalselectedvendor5', 'h.totalselectedvendor6',
            ])
            ->orderBy('h.submitdate');

        $from = $request->date_from ?: Carbon::now()->startOfMonth()->toDateString();
        $to = $request->date_to ?: Carbon::now()->toDateString();
        $query->whereDate('h.submitdate', '>=', $from)->whereDate('h.submitdate', '<=', $to);

        if ($request->purchaser) {
            $query->where('h.created_by', $request->purchaser);
        }
        if ($request->doc_type) {
            $query->where('h.sppbjktid', 'ilike', $this->prefix($request->doc_type).'%');
        }

        if (!$user->hasFullDataScope()) {
            $query->whereIn('h.cpny_id', Usercpny::where('username', $user->username)->pluck('cpny_id'));
        }

        $rows = $query->get();
        $names = User::pluck('name', 'username');
        $departments = MsDepartment::pluck('department_name', 'department_id');
        $statusLabels = ['D' => 'Revised', 'A' => 'Assigned', 'S' => 'Submitted', 'X' => 'Cancelled', 'P' => 'On Process', 'C' => 'Completed', 'R' => 'Rejected', 'H' => 'Hold'];

        $detail = [];
        $summary = [];

        foreach ($rows as $r) {
            $prefix = strtoupper(substr($r->sppbjktid, 0, 2));
            $type = ['PB' => 'SPPB', 'PK' => 'SPPK', 'PJ' => 'SPPJ', 'PT' => 'SPPT'][$prefix] ?? null;
            if (!$type) {
                continue;
            }

            $vendorTotals = [];
            for ($i = 1; $i <= 6; ++$i) {
                $vendorTotals[] = (float) ($r->{'totalselectedvendor'.$i} ?? 0);
            }
            $amount = array_sum($vendorTotals);
            $tax = 0.0;
            $grand = 0.0;
            $vendors = [];
            for ($i = 1; $i <= 6; ++$i) {
                $tax += (float) ($r->{'taxselectedvendor'.$i} ?? 0);
                $grand += (float) ($r->{'grandtotalselectedvendor'.$i} ?? 0);
                if ($vendorTotals[$i - 1] > 0 && $r->{'vendorname'.$i}) {
                    $vendors[] = $r->{'vendorname'.$i};
                }
            }
            $benchmark = match ($type) {
                'SPPB' => 4,
                'SPPK' => 2,
                default => max($vendorTotals) > self::VENDOR_LIMIT ? 20 : 10,
            };

            $days = Carbon::parse($r->assigndate)->startOfDay()
                ->diffInDays(Carbon::parse($r->submitdate)->startOfDay()) + 1;
            $point = $benchmark - $days;
            $ontime = $days <= $benchmark;

            $detail[] = [
                'purchaser' => $names[$r->created_by] ?? $r->created_by,
                'csid' => $r->csid,
                'cs_hash' => \Hashids::encode($r->cs_pk),
                'doc_hash' => $r->doc_id ? \Hashids::encode($r->doc_id) : null,
                'sppbjktid' => $r->sppbjktid,
                'doc_type' => $type,
                'assign' => Carbon::parse($r->assigndate)->format('d-M-Y'),
                'submit' => Carbon::parse($r->submitdate)->format('d-M-Y'),
                'days' => $days,
                'benchmark' => $benchmark,
                'point' => $point,
                'ontime' => $ontime,
                'amount' => $amount,
                'tax' => $tax,
                'grand_total' => $grand,
                'company' => $r->cpny_id,
                'department' => $departments[$r->department_id] ?? $r->department_id,
                'requester' => $names[$r->user_peminta] ?? $r->user_peminta,
                'cs_date' => $r->csdate ? Carbon::parse($r->csdate)->format('d-M-Y') : '',
                'cs_status' => $statusLabels[$r->status] ?? ($r->status ?? '-'),
                'vendor' => implode(', ', $vendors),
                'keperluan' => $r->keperluan,
                // raw values so the browser can sort dates properly
                'assign_ts' => Carbon::parse($r->assigndate)->toDateString(),
                'submit_ts' => Carbon::parse($r->submitdate)->toDateString(),
                'cs_date_ts' => $r->csdate ? Carbon::parse($r->csdate)->toDateString() : '',
            ];

            $key = $r->created_by;
            $summary[$key] ??= [
                'purchaser' => $names[$key] ?? $key, 'sppbjkt' => [], 'cs' => 0,
                'ontime' => 0, 'late' => 0, 'point' => 0, 'amount' => 0.0,
            ];
            $summary[$key]['sppbjkt'][$r->sppbjktid] = true;
            ++$summary[$key]['cs'];
            $ontime ? ++$summary[$key]['ontime'] : ++$summary[$key]['late'];
            $summary[$key]['point'] += $point;
            $summary[$key]['amount'] += $amount;
        }

        $summary = collect($summary)->map(function ($s) {
            $s['sppbjkt'] = count($s['sppbjkt']);

            return $s;
        })->sortBy('purchaser')->values();

        return response()->json([
            'summary' => $summary,
            'detail' => $detail,
            'purchasers' => collect($rows)->pluck('created_by')->unique()
                ->mapWithKeys(fn ($u) => [$u => $names[$u] ?? $u]),
        ]);
    }

    private function prefix(string $type): string
    {
        return ['SPPB' => 'PB', 'SPPK' => 'PK', 'SPPJ' => 'PJ', 'SPPT' => 'PT'][$type] ?? '';
    }
}
