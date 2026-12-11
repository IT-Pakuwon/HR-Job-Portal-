<?php

namespace App\Http\Controllers;

use App\Models\Autonbr;
use App\Models\DataFeed;
use App\Models\SysMenu;
use App\Models\SysUserRole;
use Illuminate\Support\Facades\Auth;

class MultiDashboardController extends Controller
{
    public function index(?string $screen = null)
    {
        $user = Auth::user();

        $homepage = strtoupper($screen ?? $user->homepage ?? 'DASHAPPROVAL');

        $akses_cc = $user
            ? SysUserRole::where('username', $user->username)
                ->where('role_id', 'COSTCTRLACCESS')
                ->exists()
            : false;

        $isGA = $user ? $user->hasRole('GAACCESS') : false;

        $isItStaff = $user && $user->isAdmin();

        $hasVpCollectionAccess = $user
            ? SysUserRole::where('username', $user->username)
                ->where('role_id', 'VPCOLLACCESS')
                ->exists()
            : false;

        $dataFeed = new DataFeed();

        $doctypes = Autonbr::query()
            ->select('doctype', 'doctype_descr')
            ->where('status', 'A')
            ->groupBy('doctype', 'doctype_descr')
            ->orderBy('doctype')
            ->get();

        $menu = SysMenu::where('screen_id', $homepage)
            ->where('status', 'A')
            ->first();

        return view('components.multidashboard.index', [
            'dashboardComponent' => $this->resolveComponent($homepage),
            'menu' => $menu,
            'dataFeed' => $dataFeed,
            'tr_approval' => collect(),
            'doctypes' => $doctypes,
            'akses_cc' => $akses_cc,
            'isGA' => $isGA,
            'isItStaff' => $isItStaff,
            'hasVpCollectionAccess' => $hasVpCollectionAccess,
        ]);
    }

    /** The approval dashboard regardless of the user's chosen homepage (OM dashboard menu link). */
    public function approval()
    {
        return $this->index('DASHAPPROVAL');
    }

    /** Homepage screen_id => dashboard component. Also the list offered in the user's "Homepage Dashboard" dropdown. */
    public const DASHBOARD_COMPONENTS = [
        'DASHAPPROVAL' => 'dashboard-approval',
        'DASHLEGALLEASE' => 'dashboard-legal-leasing',
        'DASHIT' => 'dashboard-it',
        'DASHOM' => 'dashboard-om',
        'DASHGM' => 'dashboard-gm',
        'DASHWH' => 'dashboard-warehouse',
        'DASHOPR' => 'dashboard-operational',
        'DASHCC' => 'dashboard-costcontrol',
        'DASHPURCH' => 'purchasing-dashboard',
        'DASHHR' => 'dashboard-hr',
        'DASHGA' => 'dashboard-ga',
        'DASHVPCOLL' => 'dashboard-vpcollection',
        'DASHVPPRMTN' => 'dashboard-vppromotion',
        'DASHVPLOYALTY' => 'dashboard-vployalty',
        'DASHFIN' => 'dashboard-finance',
        'DASHTREAS' => 'dashboard-treasury',
        'DASHCORPTEK' => 'dashboard-corporate-teknik',
        'RECRUITDASH' => 'dashboard-recruitment',
        'DASHTR' => 'dashboard-tenant-relation',
        'DASHFITOUT' => 'dashboard-fit-out',
    ];

    protected function resolveComponent(string $screenId): string
    {
        return self::DASHBOARD_COMPONENTS[strtoupper($screenId)] ?? 'dashboard-approval';
    }
}
