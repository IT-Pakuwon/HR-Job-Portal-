<?php

namespace App\Http\Controllers;

use App\Exports\ReportCsDetailExport;
use App\Models\MsDepartment;
use App\Models\MsSPPBJKTCounting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;   // ← ADD THIS
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class ReportCanvassSheetController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $departments = MsDepartment::pluck('department_name', 'department_id');
        $companies = \App\Models\MsCompany::whereIn('cpny_id', $user->scopedCompanyIds())
            ->orderBy('cpny_name')
            ->pluck('cpny_name', 'cpny_id');

        return view('pages.report-cs.index', compact('departments', 'companies') + [
            'user' => $user,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Base Query
    |--------------------------------------------------------------------------
    */

    private function csDetailQuery()
    {
        return DB::connection('pgsql')
            ->table('tr_cs_detail as d')

            ->join('tr_cs as h', 'h.csid', '=', 'd.csid')

            ->leftJoin('tr_po as po', function ($join) {
                $join->on('po.ponbr', '=', 'd.ponbr')
                    ->on('po.cpny_id', '=', 'h.cpny_id')
                    ->on('po.csid', '=', 'h.csid');
            })

            ->leftJoin('tr_sppb as b', 'b.sppbid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppj as j', 'j.sppjid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppk as k', 'k.sppkid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppt as t', 't.spptid', '=', 'h.sppbjktid')

            ->leftJoin(DB::raw("
                (
                    select pt.cpny_id, pt.ponbr, pt.csid, pt.sppbjktid,
                           string_agg(DISTINCT pt.bastid, ', ') as bastid,
                           jsonb_agg(DISTINCT jsonb_build_object('id', bh.id, 'number', pt.bastid, 'status', bh.status))
                               FILTER (WHERE pt.bastid IS NOT NULL AND pt.bastid <> '') as documents
                    from tr_po_term pt
                    left join tr_bast bh on bh.bastid = pt.bastid
                        and bh.cpny_id = pt.cpny_id and bh.ponbr = pt.ponbr
                    where pt.progress_pct = 100
                      and pt.terms_type not in ('Retensi', 'DP')
                    group by pt.cpny_id, pt.ponbr, pt.csid, pt.sppbjktid
                ) as bast
            "), function ($j) {
                $j->on('bast.cpny_id', '=', 'h.cpny_id')
                    ->on('bast.csid', '=', 'h.csid')
                    ->on('bast.sppbjktid', '=', 'h.sppbjktid')
                    ->on('bast.ponbr', '=', 'd.ponbr');
            })

            ->select([
                DB::raw('h.id as cs_pk'),
                'h.csid',
                'h.csdate',
                'h.sppbjktid',
                DB::raw('bast.bastid as bast_number'),
                DB::raw('bast.documents as bast_documents'),
                DB::raw('po.id as po_pk'),

                DB::raw("
                    CASE
                        WHEN h.sppbjktid ILIKE 'PB%' THEN 'SPPB'
                        WHEN h.sppbjktid ILIKE 'PJ%' THEN 'SPPJ'
                        WHEN h.sppbjktid ILIKE 'PK%' THEN 'SPPK'
                        WHEN h.sppbjktid ILIKE 'PT%' THEN 'SPPT'
                        ELSE NULL
                    END as doc_type
                "),

                DB::raw('COALESCE(b.id, j.id, k.id, t.id) as doc_id'),

                'h.keperluan',
                'h.department_id',
                'h.created_by',
                'h.cpny_id',
                'h.user_peminta',
                'h.created_by as cs_created_by',
                'h.status',

                'h.budget_perpost',
                'd.budget_business_unit_id',

                'd.ponbr',

                'd.inventoryid',
                'd.inventory_descr',
                'd.qty',
                'd.uom',
                'd.budget_department_fin_id',
                'd.budget_account_id',
                'd.budget_activity_descr',

                'd.vendorprice1',
                'd.vendorprice2',
                'd.vendorprice3',
                'd.vendorprice4',
                'd.vendorprice5',
                'd.vendorprice6',

                'd.vendortotalprice1',
                'd.vendortotalprice2',
                'd.vendortotalprice3',
                'd.vendortotalprice4',
                'd.vendortotalprice5',
                'd.vendortotalprice6',

                'd.vendor1selected',
                'd.vendor2selected',
                'd.vendor3selected',
                'd.vendor4selected',
                'd.vendor5selected',
                'd.vendor6selected',

                'h.vendorname1',
                'h.vendorname2',
                'h.vendorname3',
                'h.vendorname4',
                'h.vendorname5',
                'h.vendorname6',

                // header totals, used to get the real tax rate of the selected vendor
                'h.totalselectedvendor1', 'h.totalselectedvendor2', 'h.totalselectedvendor3',
                'h.totalselectedvendor4', 'h.totalselectedvendor5', 'h.totalselectedvendor6',
                'h.taxselectedvendor1', 'h.taxselectedvendor2', 'h.taxselectedvendor3',
                'h.taxselectedvendor4', 'h.taxselectedvendor5', 'h.taxselectedvendor6',
            ])

            ->where(function ($q) {
                $q->where('vendor1selected', true)
                    ->orWhere('vendor2selected', true)
                    ->orWhere('vendor3selected', true)
                    ->orWhere('vendor4selected', true)
                    ->orWhere('vendor5selected', true)
                    ->orWhere('vendor6selected', true);
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Apply Filters
    |--------------------------------------------------------------------------
    */

    private function applyFilters($query, Request $request)
    {
        $user = auth()->user();
        $cpnyIds = $user->scopedCompanyIds();

        $query->whereIn('h.cpny_id', $cpnyIds);

        if ($request->date_from) {
            $query->whereDate('h.csdate', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('h.csdate', '<=', $request->date_to);
        }

        if ($request->csid) {
            $query->where('h.csid', 'ilike', "%{$request->csid}%");
        }

        if ($request->ponbr) {
            $query->where('po.ponbr', 'ilike', "%{$request->ponbr}%");
        }

        if ($request->sppbjktid) {
            $query->where('h.sppbjktid', 'ilike', "%{$request->sppbjktid}%");
        }

        if ($request->inventoryid) {
            $query->where('d.inventoryid', 'ilike', "%{$request->inventoryid}%");
        }

        if ($request->status) {
            $query->where('h.status', $request->status);
        }

        if ($request->department) {
            $query->where('h.department_id', $request->department);
        }

        if ($request->company) {
            $query->where('h.cpny_id', $request->company);
        }

        if (filled($request->q)) {
            $this->applySearch($query, $request->q, [
                'h.csid', 'h.sppbjktid', 'd.ponbr', 'bast.bastid', 'h.keperluan',
                'd.inventoryid', 'd.inventory_descr', 'd.uom',
                'd.budget_department_fin_id', 'd.budget_account_id', 'd.budget_activity_descr',
                'h.vendorname1', 'h.vendorname2', 'h.vendorname3',
                'h.vendorname4', 'h.vendorname5', 'h.vendorname6',
            ], [
                'h.csdate' => 'DD-Mon-YYYY',
                'd.qty' => null,
            ], 'h.department_id', ['h.user_peminta', 'h.created_by'], 'h.status');
        }

        return $query;
    }

    /**
     * Search across every visible column of a report row.
     * Names (department, user) and status labels are resolved to ids/codes first,
     * because the tables only store ids.
     */
    private function applySearch($query, string $text, array $textCols, array $castCols, string $deptCol, array $userCols, string $statusCol): void
    {
        $text = trim($text);
        $term = '%' . $text . '%';

        $deptIds = MsDepartment::where('department_name', 'ilike', $term)->pluck('department_id')->all();
        $usernames = User::where('name', 'ilike', $term)->pluck('username')->all();
        $statusCodes = collect(['D', 'A', 'S', 'X', 'P', 'C', 'R'])
            ->filter(fn ($c) => stripos($this->csStatusLabel($c), $text) !== false)
            ->values()->all();

        $query->where(function ($q) use ($term, $textCols, $castCols, $deptCol, $userCols, $statusCol, $deptIds, $usernames, $statusCodes) {
            foreach ($textCols as $col) {
                $q->orWhere($col, 'ilike', $term);
            }
            foreach ($castCols as $col => $format) {
                $expr = $format ? "to_char($col, '$format')" : "$col::text";
                $q->orWhereRaw("$expr ilike ?", [$term]);
            }
            foreach ($userCols as $col) {
                $q->orWhere($col, 'ilike', $term);
                if ($usernames) {
                    $q->orWhereIn($col, $usernames);
                }
            }
            if ($deptIds) {
                $q->orWhereIn($deptCol, $deptIds);
            }
            if ($statusCodes) {
                $q->orWhereIn($statusCol, $statusCodes);
            }
        });
    }

    private function applyUserScope($query)
    {
        $user = auth()->user();

        $isCostCtrl = $user->hasRole('COSTCTRLACCESS');
        $isPurch = $user->hasRole('PURCHACCESS');
        $isApFinance = $user->hasRole('APFINACCESS'); // all departments, own companies only

        $isGlobalAccess = $isCostCtrl || $isPurch || $isApFinance || $user->hasFullDataScope();

        /*
        |------------------------------------------------
        | Company scope (skipped for full-scope roles like DIRECTORACCESS)
        |------------------------------------------------
        */

        if (!$user->hasFullDataScope()) {
            $companyIds = \App\Models\Usercpny::where('username', $user->username)
                ->pluck('cpny_id');

            $query->whereIn('h.cpny_id', $companyIds);
        }

        /*
        |------------------------------------------------
        | Department scope
        |------------------------------------------------
        */

        if (!$isGlobalAccess) {
            $deptIds = \App\Models\Userdept::where('username', $user->username)
                ->pluck('department_id');

            $query->where(function ($q) use ($deptIds, $user) {
                $q->whereIn('h.department_id', $deptIds)
                  ->orWhere('h.created_by', $user->username)
                  ->orWhere('h.user_peminta', $user->username);
            });
        }

        return $query;
    }

    /*
    |--------------------------------------------------------------------------
    | Datatable JSON
    |--------------------------------------------------------------------------
    */

    public function json(Request $request)
    {
        $query = $this->applyFilters(
            $this->csDetailQuery(),
            $request
        );

        $query = $this->applyUserScope($query);

        $users = User::pluck('name', 'username');
        $departments = MsDepartment::pluck('department_name', 'department_id');

        return DataTables::of($query)

            ->editColumn('csdate', fn ($row) => $row->csdate
                    ? Carbon::parse($row->csdate)->format('d-M-Y')
                    : ''
            )

            ->editColumn('qty', fn ($row) => number_format($row->qty ?? 0, 2)
            )

            ->addColumn('unit_price', function ($row) {
                if ($row->vendor1selected) {
                    return $row->vendorprice1;
                }
                if ($row->vendor2selected) {
                    return $row->vendorprice2;
                }
                if ($row->vendor3selected) {
                    return $row->vendorprice3;
                }
                if ($row->vendor4selected) {
                    return $row->vendorprice4;
                }
                if ($row->vendor5selected) {
                    return $row->vendorprice5;
                }
                if ($row->vendor6selected) {
                    return $row->vendorprice6;
                }

                return 0;
            })

            ->addColumn('status_label', function ($row) {
                return $this->csStatusLabel($row->status);
            })

            ->addColumn('request_user', function ($row) use ($users) {
                return $users[$row->user_peminta] ?? $row->user_peminta;
            })

            ->addColumn('purchase_user', function ($row) use ($users) {
                return $users[$row->cs_created_by] ?? $row->cs_created_by;
            })

            ->addColumn('total_price', function ($row) {
                if ($row->vendor1selected) {
                    return $row->vendortotalprice1;
                }
                if ($row->vendor2selected) {
                    return $row->vendortotalprice2;
                }
                if ($row->vendor3selected) {
                    return $row->vendortotalprice3;
                }
                if ($row->vendor4selected) {
                    return $row->vendortotalprice4;
                }
                if ($row->vendor5selected) {
                    return $row->vendortotalprice5;
                }
                if ($row->vendor6selected) {
                    return $row->vendortotalprice6;
                }

                return 0;
            })

            ->addColumn('budget_department_name', function ($row) {
                return $row->budget_department_fin_id ?? '';
            })

            ->addColumn('vendor_name', function ($row) {
                if ($row->vendor1selected) {
                    return $row->vendorname1;
                }
                if ($row->vendor2selected) {
                    return $row->vendorname2;
                }
                if ($row->vendor3selected) {
                    return $row->vendorname3;
                }
                if ($row->vendor4selected) {
                    return $row->vendorname4;
                }
                if ($row->vendor5selected) {
                    return $row->vendorname5;
                }
                if ($row->vendor6selected) {
                    return $row->vendorname6;
                }

                return '';
            })

            ->addColumn('creator', fn ($row) => $users[$row->created_by] ?? $row->created_by
            )

            ->addColumn('department_name', fn ($row) => $departments[$row->department_id] ?? ''
            )

            ->addColumn('cs_hash', fn ($row) => \Hashids::encode($row->cs_pk)
            )

            ->addColumn('po_hash', fn ($row) => $row->po_pk ? \Hashids::encode($row->po_pk) : null)
            ->addColumn('bast_links', function ($row) {
                return collect(json_decode($row->bast_documents ?? '[]', true) ?: [])
                    ->map(fn ($document) => [
                        'number' => $document['number'],
                        'hash' => $document['id'] ? \Hashids::encode($document['id']) : null,
                        'status_label' => $this->bastStatusLabel($document['status'] ?? null),
                    ])->values()->all();
            })

            ->addColumn('doc_hash', fn ($row) => $row->doc_id ? \Hashids::encode($row->doc_id) : null
            )

            ->make(true);
    }

    public function trackingJson(Request $request)
    {
        $query = DB::connection('pgsql')
            ->table('tr_cs as h')

            // ✅ JOIN ALL DOCUMENT TABLES
            ->leftJoin('tr_sppb as b', 'b.sppbid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppj as j', 'j.sppjid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppk as k', 'k.sppkid', '=', 'h.sppbjktid')
            ->leftJoin('tr_sppt as t', 't.spptid', '=', 'h.sppbjktid')

            ->select([
                'h.csid',
                DB::raw('h.id as cs_pk'),

                'h.sppbjktid',

                DB::raw("
                    CASE
                        WHEN h.sppbjktid ILIKE 'PB%' THEN 'SPPB'
                        WHEN h.sppbjktid ILIKE 'PJ%' THEN 'SPPJ'
                        WHEN h.sppbjktid ILIKE 'PK%' THEN 'SPPK'
                        WHEN h.sppbjktid ILIKE 'PT%' THEN 'SPPT'
                        ELSE NULL
                    END as doc_type
                "),

                DB::raw('h.sppbjktid as doc_eid'),

                // ✅ REAL DOCUMENT ID (IMPORTANT)
                DB::raw('
                    COALESCE(b.id, j.id, k.id, t.id) as doc_id
                '),

                'h.csdate',
                'h.cpny_id',
                'h.department_id',
                'h.created_by',
                'h.user_peminta',
                'h.csnote',
                'h.assigndate',
                'h.submitdate',
                'h.status',

                // DB::raw("
                //     CONCAT(
                //         DATE_PART('day', NOW() - h.assigndate),
                //         ' / ',
                //         DATE_PART('day', COALESCE(h.submitdate, NOW()) - h.assigndate)
                //     ) as days
                // ")
            ]);

        // $baseQuery = DB::connection('pgsql')
        // ->table('tr_cs as h')

        // ->leftJoin('tr_sppb as b', 'b.sppbid', '=', 'h.sppbjktid')
        // ->leftJoin('tr_sppj as j', 'j.sppjid', '=', 'h.sppbjktid')
        // ->leftJoin('tr_sppk as k', 'k.sppkid', '=', 'h.sppbjktid')
        // ->leftJoin('tr_sppt as t', 't.spptid', '=', 'h.sppbjktid');

        /*
        |------------------------------------------
        | FILTER
        |------------------------------------------
        */

        if ($request->date_from) {
            $query->whereDate('h.csdate', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('h.csdate', '<=', $request->date_to);
        }

        if ($request->csid) {
            $query->where('h.csid', 'ilike', "%{$request->csid}%");
        }

        if ($request->sppbjkt) {
            $query->where('h.sppbjktid', 'ilike', "%{$request->sppbjkt}%");
        }

        // if ($request->status) {
        //     $query->where('h.status', $request->status);
        // }

        if ($request->department) {
            $query->where('h.department_id', $request->department);
        }

        if ($request->requester) {
            $query->where('h.user_peminta', 'ilike', "%{$request->requester}%");
        }

        if ($request->company) {
            $query->where('h.cpny_id', $request->company);
        }

        if (filled($request->q)) {
            $this->applySearch($query, $request->q, [
                'h.csid', 'h.sppbjktid', 'h.cpny_id', 'h.csnote',
            ], [
                'h.csdate' => 'YYYY-MM-DD',
                'h.assigndate' => 'DD Mon YYYY',
                'h.submitdate' => 'DD Mon YYYY',
            ], 'h.department_id', ['h.created_by'], 'h.status');
        }

        if ($request->doc_type) {
            $query->whereRaw("
                CASE
                    WHEN h.sppbjktid ILIKE 'PB%' THEN 'SPPB'
                    WHEN h.sppbjktid ILIKE 'PJ%' THEN 'SPPJ'
                    WHEN h.sppbjktid ILIKE 'PK%' THEN 'SPPK'
                    WHEN h.sppbjktid ILIKE 'PT%' THEN 'SPPT'
                END = ?
            ", [$request->doc_type]);
        }

        // if ($request->overdue !== null && $request->overdue !== '') {
        //     if ($request->overdue == 1) {
        //         $query->whereRaw("DATE_PART('day', COALESCE(h.submitdate, NOW()) - h.csdate) > 7");
        //     } else {
        //         $query->whereRaw("DATE_PART('day', COALESCE(h.submitdate, NOW()) - h.csdate) <= 7");
        //     }
        // }
        // ✅ USER SCOPE (KEEP YOUR EXISTING)
        $query = $this->applyUserScope($query);

        $users = User::pluck('name', 'username');
        $departments = MsDepartment::pluck('department_name', 'department_id');

        $summary = [
            'total' => (clone $query)->count(),
            'process' => (clone $query)->where('h.status', 'P')->count(),
            'completed' => (clone $query)->where('h.status', 'C')->count(),
            'rejected' => (clone $query)->where('h.status', 'R')->count(),
            'revised' => (clone $query)->where('h.status', 'D')->count(),
        ];

        $status = $request->status;

        if (!empty($status)) {
            $query->where('h.status', $status);
        }

        // return DataTables::of($query)
        $rows = $query->get();

        $countingMap = MsSPPBJKTCounting::pluck('doctype_counting', 'doctype')->toArray();

        $countBusinessDays = function ($assignDate, $submitDate) {
            if (!$assignDate || !$submitDate) {
                return 0;
            }

            $start = Carbon::parse($assignDate)->addDay();
            $end = Carbon::parse($submitDate);

            if ($end->lt($start)) {
                return 0;
            }

            $days = 0;

            foreach (CarbonPeriod::create($start, $end) as $d) {
                if ($d->isSaturday() || $d->isSunday()) {
                    continue;
                }
                ++$days;
            }

            return $days;
        };

        $rows->transform(function ($r) use ($countBusinessDays, $countingMap) {
            $assign = $r->assigndate;
            $submit = $r->submitdate ?? now();

            $days = $countBusinessDays($assign, $submit);

            $doctype = strtoupper(substr($r->sppbjktid, 0, 2));
            $limit = $countingMap[$doctype] ?? 0;

            $r->days = $days.' / '.$limit;
            $r->is_overdue = $limit > 0 && $days > $limit;

            return $r;
        });

        return DataTables::of($rows)

        ->editColumn('csdate', fn ($row) => $row->csdate ? Carbon::parse($row->csdate)->format('d-M-Y') : ''
        )

        ->editColumn('assigndate', fn ($row) => $row->assigndate ? Carbon::parse($row->assigndate)->format('d-M-Y') : ''
        )

        ->editColumn('submitdate', fn ($row) => $row->submitdate ? Carbon::parse($row->submitdate)->format('d-M-Y') : ''
        )

        ->addColumn('created_by_name', fn ($row) => $users[$row->created_by] ?? $row->created_by
        )

        ->addColumn('department_name', fn ($row) => $departments[$row->department_id] ?? ''
        )

        ->addColumn('cs_hash', fn ($row) => \Hashids::encode($row->cs_pk)
        )

        ->addColumn('doc_hash', fn ($row) => $row->doc_id ? \Hashids::encode($row->doc_id) : null
        )

        ->addColumn('status_label', function ($row) {
            return match ($row->status) {
                'D' => 'Revised',
                'A' => 'Assigned',
                'S' => 'Submitted',
                'X' => 'Cancelled',
                'P' => 'On Process',
                'C' => 'Completed',
                'R' => 'Rejected',
                default => $row->status ?? '-',
            };
        })

        ->addColumn('status_class', function ($row) {
            return match ($row->status) {
                'D' => 'bg-gray-100 text-gray-700',
                'A' => 'bg-blue-100 text-blue-700',
                'S' => 'bg-indigo-100 text-indigo-700',
                'P' => 'bg-yellow-100 text-yellow-700',
                'C' => 'bg-green-100 text-green-700',
                'R' => 'bg-red-100 text-red-700',
                default => 'bg-gray-100 text-gray-600',
            };
        })

        // ✅ FIXED
        ->addColumn('is_overdue', fn ($row) => $row->is_overdue)
        ->with('summary', $summary)
        ->make(true);
    }

    public function tracking($hash)
    {
        $id = \Hashids::decode($hash)[0] ?? null;
        abort_if(!$id, 404);

        $cs = \App\Models\TrCS::findOrFail($id);

        $getName = function (?string $username) {
            if (!$username) {
                return null;
            }
            $u = User::where('username', $username)->first();

            return $u->name ?? $username;
        };

        $steps = [];

        /*
        |------------------------------------------
        | 1. CREATED
        |------------------------------------------
        */
        $steps[] = [
            'key' => 'created',
            'title' => 'CS Created',
            'status' => 'C',
            'status_label' => 'Created',
            'by' => $getName($cs->created_by),
            'at' => optional($cs->created_at)->format('Y-m-d H:i'),
        ];

        /*
        |------------------------------------------
        | 2. ASSIGNED
        |------------------------------------------
        */
        if ($cs->assigndate) {
            $steps[] = [
                'key' => 'assigned',
                'title' => 'Assigned',
                'status' => 'A',
                'status_label' => 'Assigned',
                'by' => $getName($cs->created_by),
                'at' => Carbon::parse($cs->assigndate)->format('Y-m-d H:i'),
            ];
        }

        /*
        |------------------------------------------
        | 3. SUBMITTED
        |------------------------------------------
        */
        if ($cs->submitdate) {
            $steps[] = [
                'key' => 'submitted',
                'title' => 'Submitted',
                'status' => 'S',
                'status_label' => 'Submitted',
                'by' => $getName($cs->created_by),
                'at' => Carbon::parse($cs->submitdate)->format('Y-m-d H:i'),
            ];
        }

        /*
        |------------------------------------------
        | 4. APPROVAL (FROM SPPBJKT)
        |------------------------------------------
        */
        if ($cs->sppbjktid) {
            // $approvals = \App\Models\TrApproval::where('refnbr', $cs->sppbjktid)
            //     ->where('status', '<>', 'X')
            //     ->orderByRaw('CAST(aprv_leveling AS numeric) ASC')
            //     ->orderBy('created_at')
            //     ->get();

            $approvals = \App\Models\TrApproval::where('refnbr', $cs->csid)
            ->where('status', '<>', 'X')
            ->orderByRaw('CAST(aprv_leveling AS numeric) ASC')
            ->orderBy('created_at')
            ->get();

            foreach ($approvals as $a) {
                // 🔥 IMPORTANT: DO NOT CHANGE STATUS (as you requested)
                $steps[] = [
                    'key' => 'approval_'.$a->id,
                    'title' => 'Approval Lv '.$a->aprv_leveling,
                    'status' => $a->status, // 🔥 ORIGINAL
                    'status_label' => match ($a->status) {
                        'A' => 'Approved',
                        'P' => 'Waiting Approval',
                        'R' => 'Rejected',
                        'D' => 'Revised',
                        default => $a->status,
                    },
                    'by' => $getName($a->aprv_username),
                    'at' => $a->aprv_dateafter
                        ? Carbon::parse($a->aprv_dateafter)->format('Y-m-d H:i')
                        : null,
                ];

                // stop if rejected
                if ($a->status === 'R') {
                    break;
                }
            }
        }

        /*
        |------------------------------------------
        | 5. COMPLETED
        |------------------------------------------
        */
        if ($cs->status === 'C') {
            $steps[] = [
                'key' => 'completed',
                'title' => 'Completed',
                'status' => 'C',
                'status_label' => 'Completed',
                'by' => $getName($cs->completed_by),
                'at' => optional($cs->completed_at)->format('Y-m-d H:i'),
            ];
        }

        return response()->json([
            'doc' => $cs->csid,
            'steps' => $steps,
        ]);
    }
    // public function export(Request $request)
    // {
    //     $rows = $this->applyFilters(
    //         $this->csDetailQuery(),
    //         $request
    //     )->get();

    //     $users = User::pluck('name', 'username');
    //     $departments = MsDepartment::pluck('department_name', 'department_id');

    //     $rows = $rows->map(function ($row) use ($users, $departments) {
    //         // determine selected vendor
    //         $unit_price = 0;
    //         $total_price = 0;
    //         $vendor_name = '';

    //         if ($row->vendor1selected) {
    //             $unit_price = $row->vendorprice1;
    //             $total_price = $row->vendortotalprice1;
    //             $vendor_name = $row->vendorname1;
    //         } elseif ($row->vendor2selected) {
    //             $unit_price = $row->vendorprice2;
    //             $total_price = $row->vendortotalprice2;
    //             $vendor_name = $row->vendorname2;
    //         } elseif ($row->vendor3selected) {
    //             $unit_price = $row->vendorprice3;
    //             $total_price = $row->vendortotalprice3;
    //             $vendor_name = $row->vendorname3;
    //         } elseif ($row->vendor4selected) {
    //             $unit_price = $row->vendorprice4;
    //             $total_price = $row->vendortotalprice4;
    //             $vendor_name = $row->vendorname4;
    //         } elseif ($row->vendor5selected) {
    //             $unit_price = $row->vendorprice5;
    //             $total_price = $row->vendortotalprice5;
    //             $vendor_name = $row->vendorname5;
    //         } elseif ($row->vendor6selected) {
    //             $unit_price = $row->vendorprice6;
    //             $total_price = $row->vendortotalprice6;
    //             $vendor_name = $row->vendorname6;
    //         }

    //         return [
    //             'Date' => $row->csdate
    //                     ? Carbon::parse($row->csdate)->format('Y-m-d')
    //                     : '',

    //             'CS No' => $row->csid,

    //             'SPPB/J/K/T' => $row->sppbjktid,

    //             'PO / SPK' => $row->ponbr ?? '',

    //             'Department' => $departments[$row->department_id] ?? '',

    //             'Requester' => $users[$row->user_peminta] ?? $row->user_peminta,

    //             'Purchasing' => $users[$row->cs_created_by] ?? $row->cs_created_by,

    //             'Purpose' => $row->keperluan,

    //             'Budget Department' => $row->budget_department_fin_id,

    //             'Vendor' => $vendor_name,

    //             'Unit Price' => number_format($unit_price, 2, '.', ''),

    //             'Total Price' => number_format($total_price, 2, '.', ''),
    //         ];
    //     });

    //     return Excel::download(
    //         new \App\Exports\ArrayExport($rows),
    //         'report_canvass_sheet.xlsx'
    //     );
    // }

    public function export(Request $request)
    {
        $report = $request->report ?? 'detail';

        if ($report === 'detail') {
            return $this->exportDetail($request);
        }

        // // future reports
        // if ($report === 'summary') {
        //     return $this->exportSummary($request);
        // }

        // if ($report === 'vendor') {
        //     return $this->exportVendor($request);
        // }
    }

    // private function exportDetail(Request $request)
    // {
    //     $query = $this->applyFilters(
    //         $this->csDetailQuery(),
    //         $request
    //     );

    //     $query = $this->applyUserScope($query);

    //     $rows = $query->get();

    //     $users = User::pluck('name', 'username');
    //     $departments = MsDepartment::pluck('department_name', 'department_id');

    //     $rows = $rows->map(function ($row) use ($users, $departments) {
    //         $unit_price = 0;
    //         $total_price = 0;
    //         $vendor_name = '';

    //         if ($row->vendor1selected) {
    //             $unit_price = $row->vendorprice1;
    //             $total_price = $row->vendortotalprice1;
    //             $vendor_name = $row->vendorname1;
    //         } elseif ($row->vendor2selected) {
    //             $unit_price = $row->vendorprice2;
    //             $total_price = $row->vendortotalprice2;
    //             $vendor_name = $row->vendorname2;
    //         } elseif ($row->vendor3selected) {
    //             $unit_price = $row->vendorprice3;
    //             $total_price = $row->vendortotalprice3;
    //             $vendor_name = $row->vendorname3;
    //         } elseif ($row->vendor4selected) {
    //             $unit_price = $row->vendorprice4;
    //             $total_price = $row->vendortotalprice4;
    //             $vendor_name = $row->vendorname4;
    //         } elseif ($row->vendor5selected) {
    //             $unit_price = $row->vendorprice5;
    //             $total_price = $row->vendortotalprice5;
    //             $vendor_name = $row->vendorname5;
    //         } elseif ($row->vendor6selected) {
    //             $unit_price = $row->vendorprice6;
    //             $total_price = $row->vendortotalprice6;
    //             $vendor_name = $row->vendorname6;
    //         }

    //         // return [
    //         //     'Date' => $row->csdate
    //         //             ? Carbon::parse($row->csdate)->format('Y-m-d')
    //         //             : '',

    //         //     'CS No' => $row->csid,

    //         //     'SPPB/J/K/T' => $row->sppbjktid,

    //         //     'PO / SPK' => $row->ponbr ?? '',

    //         //     'Department' => $departments[$row->department_id] ?? '',

    //         //     'Requester' => $users[$row->user_peminta] ?? $row->user_peminta,

    //         //     'Purchasing' => $users[$row->cs_created_by] ?? $row->cs_created_by,

    //         //     'Purpose' => $row->keperluan,

    //         //     'Inventory ID' => $row->inventoryid ?? '',

    //         //     'Inventory Description' => $row->inventory_descr ?? '',

    //         //     'Qty' => number_format($row->qty ?? 0, 2, '.', ''),

    //         //     'UOM' => $row->uom ?? '',

    //         //     'Budget Department' => $row->budget_department_fin_id ?? '',

    //         //     'Vendor' => $vendor_name,

    //         //     'Unit Price' => number_format($unit_price, 2, '.', ''),

    //         //     'Total Price' => number_format($total_price, 2, '.', ''),
    //         // ];

    //         return [
    //             'Date' => $row->csdate
    //                     ? Carbon::parse($row->csdate)->format('Y-m-d')
    //                     : '',

    //             'CS No' => $row->csid,

    //             'SPPB/J/K/T' => $row->sppbjktid,

    //             'PO / SPK' => $row->ponbr ?? '',

    //             'Department' => $departments[$row->department_id] ?? '',

    //             'Requester' => $users[$row->user_peminta] ?? $row->user_peminta,

    //             'Purchasing' => $users[$row->cs_created_by] ?? $row->cs_created_by,

    //             'Purpose' => $row->keperluan,

    //             'Inventory ID' => $row->inventoryid ?? '',

    //             'Inventory Description' => $row->inventory_descr ?? '',

    //             'Qty' => number_format($row->qty ?? 0, 2, '.', ''),

    //             'UOM' => $row->uom ?? '',

    //             'Budget Department' => $departments[$row->budget_department_fin_id] ?? '',

    //             'Account ID' => $row->budget_account_id ?? '',   // NEW COLUMN

    //             'Vendor' => $vendor_name,

    //             'Unit Price' => number_format($unit_price, 2, '.', ''),

    //             'Total Price' => number_format($total_price, 2, '.', ''),
    //         ];
    //     });

    //     return Excel::download(
    //         new \App\Exports\ArrayExport($rows),
    //         'report_canvass_sheet_detail.xlsx'
    //     );
    // }

    private function bastStatusLabel(?string $status): string
    {
        return match ($status) {
            'D' => 'Revise',
            'P' => 'On Progress',
            'A' => 'Approved',
            'R' => 'Rejected',
            'C' => 'Completed',
            'X' => 'Canceled',
            default => 'Unknown',
        };
    }

    private function csStatusLabel(?string $status): string
    {
        return match ($status) {
            'D' => 'Revised',
            'A' => 'Assigned',
            'S' => 'Submitted',
            'X' => 'Cancelled',
            'P' => 'On Process',
            'C' => 'Completed',
            'R' => 'Rejected',
            default => $status ?? '-',
        };
    }

    private function exportDetail(Request $request)
    {
        $query = $this->applyFilters(
            $this->csDetailQuery(),
            $request
        );

        $query = $this->applyUserScope($query);

        $query->orderByDesc('h.csdate')->orderByDesc('h.csid')->orderBy('d.id');

        $users = User::pluck('name', 'username');
        $departments = MsDepartment::pluck('department_name', 'department_id');

        $mapRow = function ($row) use ($users, $departments) {
            $vendor = '';
            $unitPrice = 0;
            $dpp = 0;
            $sel = 0;
            for ($i = 1; $i <= 6; ++$i) {
                if ($row->{"vendor{$i}selected"}) {
                    $sel = $i;
                    $vendor = $row->{"vendorname{$i}"};
                    $unitPrice = $row->{"vendorprice{$i}"};
                    $dpp = (float) ($row->{"vendortotalprice{$i}"} ?? 0);
                    break;
                }
            }

            // Real tax of the selected vendor: its tax / its total on the CS, applied to this line.
            // (Was a fixed 11%, which is wrong for CS with another tax code.)
            $tax = 0.0;
            if ($sel) {
                $vendorTotal = (float) ($row->{"totalselectedvendor{$sel}"} ?? 0);
                $vendorTax = (float) ($row->{"taxselectedvendor{$sel}"} ?? 0);
                $tax = $vendorTotal > 0 ? $dpp * ($vendorTax / $vendorTotal) : 0.0;
            }
            $total = $dpp + $tax;

            return [
                'CS_ID' => $row->csid,
                'Date' => $row->csdate
                    ? Carbon::parse($row->csdate)->format('Y-m-d')
                    : '',
                'Cpny' => $row->cpny_id,
                'PO' => $row->ponbr ?? '',
                'SPPBJKT' => $row->sppbjktid,
                'BAST No' => collect(json_decode($row->bast_documents ?? '[]', true) ?: [])
                    ->map(fn ($document) => $document['number'].' - '.$this->bastStatusLabel($document['status'] ?? null))
                    ->implode(', ') ?: ($row->bast_number ?? ''),
                'Purchasing' => $users[$row->cs_created_by] ?? $row->cs_created_by,
                'Department' => $departments[$row->department_id] ?? '',
                'Requester' => $users[$row->user_peminta] ?? $row->user_peminta,
                'Purpose' => $row->keperluan,
                'InventoryID' => $row->inventoryid,
                'Description' => $row->inventory_descr,
                'Qty' => (float) ($row->qty ?? 0),
                'UOM' => $row->uom,
                'Vendor' => $vendor,
                'Unit Price' => (float) ($unitPrice ?? 0),
                'DPP' => (float) ($dpp ?? 0),
                'Tax' => (float) ($tax ?? 0),
                'Grand Total' => (float) ($total ?? 0),
                'Budget Year' => $row->budget_perpost ?? '',
                'Budget Business Unit' => $row->budget_business_unit_id ?? '',
                'Budget Department' => $row->budget_department_fin_id ?? '',
                'COA' => $row->budget_account_id ?? '',
                'Activity Description' => $row->budget_activity_descr ?? '',
                'Status' => $this->csStatusLabel($row->status),
            ];
        };

        $files = new Filesystem();
        $exportDirectory = storage_path('app/temp/report-cs');
        $tempPath = null;
        $previousTimeLimit = (int) ini_get('max_execution_time');

        try {
            $files->ensureDirectoryExists($exportDirectory);
            $tempPath = tempnam($exportDirectory, 'cs_');
            if ($tempPath === false) {
                throw new \RuntimeException('Tidak dapat membuat file sementara export Report CS.');
            }
            if (function_exists('set_time_limit') && $previousTimeLimit > 0) {
                @set_time_limit(max(300, $previousTimeLimit));
            }

            (new ReportCsDetailExport($query, $mapRow))->writeTo($tempPath);

            return response()->download($tempPath, 'report_canvass_sheet_detail.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if ($tempPath && is_file($tempPath)) {
                $files->delete($tempPath);
            }
            Log::error('Report CS Excel export failed', [
                'exception' => $exception,
                'filters' => $request->only(['date_from', 'date_to', 'csid', 'ponbr', 'sppbjktid', 'inventoryid', 'status', 'department', 'company', 'q']),
            ]);

            throw $exception;
        } finally {
            if (function_exists('set_time_limit') && $previousTimeLimit > 0) {
                @set_time_limit($previousTimeLimit);
            }
        }
    }
}
