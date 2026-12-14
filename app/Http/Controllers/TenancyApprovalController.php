<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TenancyApprovalController extends Controller
{
    public function index()
    {
        abort_unless((bool) Auth::user()?->isPrimaryAdmin(), 403);

        // Categories an approval step can be limited to; mscategory.type is the doctype (e.g. SIMKB).
        $db = DB::connection('mysql5');
        $categories = $db->table('mscategory')
            ->whereIn('type', $db->table('msdoctype')->pluck('doctype'))
            ->where('status', 'A')->orderBy('id')
            ->get(['type', 'categoryid', 'name']);

        return view('pages.tenancy.approval', ['categories' => $categories]);
    }
}
