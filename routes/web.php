<?php

use App\Http\Controllers\AccessControlStudioController;
use App\Http\Controllers\AccessRequestController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ApprovalDashboardController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssetManagementController;
use App\Http\Controllers\AssetsLocationController;
use App\Http\Controllers\AssignListController;
use App\Http\Controllers\AttachmentMasterController;
use App\Http\Controllers\AutonbrController;
use App\Http\Controllers\BastController;
use App\Http\Controllers\BastListController;
use App\Http\Controllers\EvaluasiVendorController;
use App\Http\Controllers\BigQueryController;
use App\Http\Controllers\BookingCarController;
use App\Http\Controllers\BookingCarSetupController;
use App\Http\Controllers\BQCSController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BudgetMonitorController;
use App\Http\Controllers\BusinessUnitController;
use App\Http\Controllers\CalrController;
use App\Http\Controllers\CalrListController;
use App\Http\Controllers\CalrNonPurchController;
use App\Http\Controllers\CanvassController;
use App\Http\Controllers\CanvassxController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\CarExpenseController;
use App\Http\Controllers\ChangeStoController;
use App\Http\Controllers\CompanyAddressController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CorporateTeknikDashboardController;
use App\Http\Controllers\CorporateTeknikReportController;
use App\Http\Controllers\CostControlDashboardController;
use App\Http\Controllers\CsJobController;
use App\Http\Controllers\CsListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataFeedController;
use App\Http\Controllers\DepartmentsController;
use App\Http\Controllers\DocumentNotificationController;
use App\Http\Controllers\EngTicketController;
use App\Http\Controllers\EventCalendarController;
use App\Http\Controllers\EventLocationSetupController;
use App\Http\Controllers\FinanceDashboardController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\GADashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\GmReportController;
use App\Http\Controllers\GoogleCalendarApiController;
use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\GroupAccspecificController;
use App\Http\Controllers\HrCompanyBudgetController;
use App\Http\Controllers\HrDashboardController;
use App\Http\Controllers\IMBudgetController;
use App\Http\Controllers\IMBudgetNonPurchController;
use App\Http\Controllers\Integration\AcumVmsStagingController;
use App\Http\Controllers\Integration\IFCAAPIBASTController;
use App\Http\Controllers\Integration\IFCAAPIGRNController;
use App\Http\Controllers\Integration\IFCAAPIGRNReturnController;
use App\Http\Controllers\Integration\IFCAAPIIssueController;
use App\Http\Controllers\Integration\IFCAAPIIssueReturnController;
use App\Http\Controllers\Integration\IFCAAPINonStockController;
use App\Http\Controllers\Integration\IFCAAPIPOController;
use App\Http\Controllers\Integration\IFCAAPIStockController;
use App\Http\Controllers\Integration\IFCAAPISupplierController;
use App\Http\Controllers\Integration\IFCAIntegrationController;
use App\Http\Controllers\Integration\SLAPIGRNController;
use App\Http\Controllers\Integration\SLAPIIssueController;
use App\Http\Controllers\Integration\SLAPIPOController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryUserController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\IssueListController;
use App\Http\Controllers\ItDashboardController;
use App\Http\Controllers\ItemRequestController;
use App\Http\Controllers\ItRecommendationController;
use App\Http\Controllers\ItSupportReportController;
use App\Http\Controllers\JobapplicantController;
use App\Http\Controllers\JobpostingController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\KontrakController;
use App\Http\Controllers\LastOrderController;
use App\Http\Controllers\LegalAgreementController;
use App\Http\Controllers\LegalLeaseReportController;
use App\Http\Controllers\LegalNewAgreementController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LuckydrawSetupController;
use App\Http\Controllers\MailboxController;
use App\Http\Controllers\DashboardMenuController;
use App\Http\Controllers\ManageApprovalController;
use App\Http\Controllers\ManpowerController;
use App\Http\Controllers\MappingIssueERPController;
use App\Http\Controllers\MappingPoERPController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\MasterKontrakBqController;
use App\Http\Controllers\MasterTrainingController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MeetingRoomSetupController;
use App\Http\Controllers\MsApprovalController;
use App\Http\Controllers\MsApprovalGroupBiayaController;
use App\Http\Controllers\MsCategoryController;
use App\Http\Controllers\MsEntityController;
use App\Http\Controllers\MsGroupbiayaNonPurchController;
use App\Http\Controllers\MsSiteController;
use App\Http\Controllers\MultiDashboardController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NonstockJobsController;
use App\Http\Controllers\OperationalDashboardController;
use App\Http\Controllers\OrgChartController;
use App\Http\Controllers\ParkingRegistrationController;
use App\Http\Controllers\PdfViewerController;
use App\Http\Controllers\PerformanceAppraisalController;
use App\Http\Controllers\PerformanceManagementController;
use App\Http\Controllers\PerformanceMasterDataController;
use App\Http\Controllers\PerizinanController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\PgTrekDashboardController;
use App\Http\Controllers\PmGroupController;
use App\Http\Controllers\PmProjectController;
use App\Http\Controllers\PmTaskController;
use App\Http\Controllers\PmTaskMoveController;
use App\Http\Controllers\PoController;
use App\Http\Controllers\PoListController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectArchiveController;
use App\Http\Controllers\ProjectStatusMasterController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\PurchasingDashboardController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceiptListController;
use App\Http\Controllers\RecruitmentDashboardController;
use App\Http\Controllers\ReportBastController;
use App\Http\Controllers\ReportDetailPurchaseController;
use App\Http\Controllers\ReportParkingController;
use App\Http\Controllers\ReportKontrakController;
use App\Http\Controllers\ReportCanvassSheetController;
use App\Http\Controllers\ReportFixedAssetController;
use App\Http\Controllers\ReportGeneralGAController;
use App\Http\Controllers\ReportOperationalController;
use App\Http\Controllers\ReportPurchasingController;
use App\Http\Controllers\ReportWarehouseController;
use App\Http\Controllers\RescheduleEmailQueueController;
use App\Http\Controllers\RfcaListController;
use App\Http\Controllers\RfpController;
use App\Http\Controllers\RfpNonPurchController;
use App\Http\Controllers\SelfRegisterApplicantController;
use App\Http\Controllers\SendApprovalEmailController;
use App\Http\Controllers\SendCommentController;
use App\Http\Controllers\SpbController;
use App\Http\Controllers\SpbJobsController;
use App\Http\Controllers\SpinwheelController;
use App\Http\Controllers\SppbController;
use App\Http\Controllers\SppjController;
use App\Http\Controllers\SppkController;
use App\Http\Controllers\SpptController;
use App\Http\Controllers\StockJobsController;
use App\Http\Controllers\StrukturOrgController;
use App\Http\Controllers\SysAccessRightController;
use App\Http\Controllers\SysApplicationController;
use App\Http\Controllers\SysCalendarController;
// INTEGRATION
use App\Http\Controllers\SysMenuController;
use App\Http\Controllers\SysMenuFavouriteController;
use App\Http\Controllers\TenantSubLocationController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\SysRoleController;
use App\Http\Controllers\SysRoleMenuController;
use App\Http\Controllers\SysScreenController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamTaskController;
use App\Http\Controllers\Tenancy\TsApprovalController;
use App\Http\Controllers\Tenancy\TsCategoryController;
use App\Http\Controllers\Tenancy\TsCompanyController;
use App\Http\Controllers\Tenancy\TsDepartmentController;
use App\Http\Controllers\Tenancy\TsFloorController;
use App\Http\Controllers\Tenancy\TsLocationController;
use App\Http\Controllers\Tenancy\TsSettingController;
use App\Http\Controllers\Tenancy\TsSiteController;
use App\Http\Controllers\Tenancy\TsTenantCompanyController;
use App\Http\Controllers\Tenancy\TsTenantController;
use App\Http\Controllers\Tenancy\TsUserController;
use App\Http\Controllers\Tenancy\TsUserTenantController;
use App\Http\Controllers\TenancyApprovalController;
use App\Http\Controllers\TenancyMasterController;
use App\Http\Controllers\TenancyOrganizationController;
use App\Http\Controllers\TenancyUserController;
use App\Http\Controllers\TenantSupportController;
use App\Http\Controllers\TenantSupportSiaController;
use App\Http\Controllers\TenantSupportSimkbController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TestEmailController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketSetupController;
use App\Http\Controllers\TopController;
use App\Http\Controllers\TrainingAttendanceController;
use App\Http\Controllers\TrainingFeedbackController;
use App\Http\Controllers\TrainingRegistrationController;
use App\Http\Controllers\TrainingReportController;
use App\Http\Controllers\TrainingSessionController;
use App\Http\Controllers\TrainingSetupController;
use App\Http\Controllers\TrAttachmentController;
use App\Http\Controllers\TreasuryDashboardController;
use App\Http\Controllers\UpdateNotificationController;
use App\Http\Controllers\UserDataSyncController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\UsersEngController;
use App\Http\Controllers\UserSyncController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\Vms;
use App\Http\Controllers\VoucherTaxiController;
use App\Http\Controllers\VoucherTaxiSetupController;
use App\Http\Controllers\VpCollectionDashboardController;
use App\Http\Controllers\VplMsProductController;
use App\Http\Controllers\VpLoyaltyDashboardController;
use App\Http\Controllers\VplReceiveController;
use App\Http\Controllers\VplReportController;
use App\Http\Controllers\VplSettlementController;
use App\Http\Controllers\VplTransferController;
use App\Http\Controllers\VplUsageController;
use App\Http\Controllers\VplWarehouseSetupController;
use App\Http\Controllers\VpPromotionDashboardController;
use App\Http\Controllers\WarehouseDashboardController;
use App\Http\Controllers\WeeklyMeetingController;
use App\Http\Controllers\WoController;
use App\Http\Controllers\WorkInstructionController;
use App\Http\Controllers\WorksCategoryController;
use App\Models\SysMenu;
use App\Models\SysRoleMenu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::get('/avatar/{filename}', function ($filename) {
    return response($filename, 200, [
        'Access-Control-Allow-Origin' => '*',
        'X-Debug-Header' => 'ROUTE AVATAR TES',
    ]);
});

Route::redirect('/', 'login');

// "My Page" installable app (Add to Home Screen). Manifest + service worker must be
// reachable without a session; the page itself requires login.
Route::get('/my-page.webmanifest', [App\Http\Controllers\MyPageController::class, 'manifest'])->name('my-page.manifest');
Route::get('/my-page-sw.js', [App\Http\Controllers\MyPageController::class, 'serviceWorker'])->name('my-page.sw');
Route::get('/my-page', [App\Http\Controllers\MyPageController::class, 'index'])->name('my-page');Route::get('/my-page/login', [App\Http\Controllers\MyPageController::class, 'loginForm'])->name('my-page.login');
Route::post('/my-page/login', [App\Http\Controllers\MyPageController::class, 'login'])->middleware('throttle:10,1')->name('my-page.login.submit');
Route::get('/my-page/forgot-password', [App\Http\Controllers\MyPageController::class, 'forgotForm'])->name('my-page.forgot');
Route::post('/my-page/forgot-password', [App\Http\Controllers\MyPageController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('my-page.forgot.submit');
// Public (signed) page behind the QR code printed on a SIK permit; no login so the security gate can scan it.
Route::get('/verify/tenant-sik/{eid}', [App\Http\Controllers\TenantSupportController::class, 'sikVerify'])->middleware('signed')->name('tenantsupport.sik.verify');
Route::get('/verify/tenant-simkb/{eid}', [App\Http\Controllers\TenantSupportSimkbController::class, 'simkbVerify'])->middleware('signed')->name('tenantsupport.simkb.verify');
Route::get('/verify/tenant-sia/{eid}', [App\Http\Controllers\TenantSupportSiaController::class, 'siaVerify'])->middleware('signed')->name('tenantsupport.sia.verify');
Route::get('/verify/tenant-sikfo/{eid}', [\App\Http\Controllers\TenantSupportSikfoController::class, 'sikfoVerify'])->middleware('signed')->name('tenantsupport.sikfo.verify');
Route::get('/verify/tenant-simkbfo/{eid}', [\App\Http\Controllers\TenantSupportSimkbfoController::class, 'simkbfoVerify'])->middleware('signed')->name('tenantsupport.simkbfo.verify');
// Printed before SIMBFO / SIKBFO were merged: the signed link still opens the document
Route::get('/verify/tenant-simbfo/{eid}', [\App\Http\Controllers\TenantSupportSimkbfoController::class, 'simkbfoLegacyVerify'])->defaults('legacy', 'trsimbfo')->middleware('signed')->name('tenantsupport.simbfo.verify');
Route::get('/verify/tenant-sikbfo/{eid}', [\App\Http\Controllers\TenantSupportSimkbfoController::class, 'simkbfoLegacyVerify'])->defaults('legacy', 'trsikbfo')->middleware('signed')->name('tenantsupport.sikbfo.verify');
Route::get('/my-page/reset-password', [App\Http\Controllers\MyPageController::class, 'resetForm'])->middleware('signed')->name('my-page.reset');
Route::post('/my-page/reset-password', [App\Http\Controllers\MyPageController::class, 'resetPassword'])->middleware('throttle:10,1')->name('my-page.reset.submit');
Route::post('/my-page/logout', [App\Http\Controllers\MyPageController::class, 'logout'])->name('my-page.logout');

Route::get('/login', function () {
    // "Not you?" on the login page: forget the name kept in this browser
    if (request()->boolean('forget')) {
        return redirect()->route('login')->withoutCookie('login_visitor');
    }

    return view('auth.login');
})->name('login');

// Waiting-approval count for the person this browser remembers; same number as the Approval dashboard.
// No session needed: the name comes only from the encrypted cookie set at sign-in, and only a count goes out.
Route::get('/login/approvals', function () {
    $visitor = json_decode((string) request()->cookie('login_visitor'), true);
    $user    = empty($visitor['user']) ? null : User::where('status', 'A')->where('username', $visitor['user'])->first();

    return response()->json([
        'waiting' => $user
            ? app(App\Http\Controllers\ApprovalDashboardController::class)->waitingForUser($user)->count()
            : null,
    ]);
})->middleware('throttle:30,1')->name('login.approvals');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'login' => ['required'],
        'password' => ['required'],
    ]);

    // Cari user berdasarkan email, username, atau NIP
    $user = User::where('status', 'A')
        ->where(function ($query) use ($credentials) {
            $query->where('email', $credentials['login'])
                ->orWhere('username', $credentials['login'])
                ->orWhere('npk', $credentials['login']);
        })
        ->first();

    if (!$user || !Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
        throw ValidationException::withMessages(['login' => ['These credentials do not match our records.']]);
    }

    Auth::login($user, $request->boolean('remember'));

    // Lets the login page greet this person by name next time (kept for a year, encrypted).
    // The name is the first word that is not just an initial such as "M."
    $words = preg_split('/\s+/', trim((string) $user->name));
    $first = collect($words)->first(fn ($w) => strlen($w) > 2 && !str_ends_with($w, '.')) ?? $words[0];

    Illuminate\Support\Facades\Cookie::queue('login_visitor', json_encode([
        'name' => Illuminate\Support\Str::title($first),
        'user' => $user->username,
        'at'   => time(),
    ]), 60 * 24 * 365);

    return redirect()->intended('/dashboard');
})->middleware('throttle:5,3')->name('login.submit'); // ✅ FIXED (was duplicate)

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->name('logout');

Route::get('/modules', function () {
    return view('layouts.module');
})->name('modules');

// Route::middleware(['auth:sanctum', 'verified'])->group(function () {
Route::middleware(['auth'])->group(function () {
    Route::get('/contract-register', [\App\Http\Controllers\ContractRegisterController::class, 'index'])
        ->middleware('access:CONTRACTREGISTER,VIEW')->name('contract-register.index');
    Route::get('/contract-register/detail', [\App\Http\Controllers\ContractRegisterController::class, 'detail'])
        ->middleware('access:CONTRACTREGISTER,VIEW')->name('contract-register.detail');
    Route::get('/contract-register/detail/{tab}', [\App\Http\Controllers\ContractRegisterController::class, 'tabData'])
        ->middleware('access:CONTRACTREGISTER,VIEW')->name('contract-register.tab-data');
    Route::get('/performance-management/appraisals', function () {
        $roles = \App\Models\SysUserRole::where('username', auth()->user()->username)
            ->where('status', 'A')->pluck('role_id');
        $allowed = \App\Models\SysRoleMenu::whereIn('role_id', $roles)
            ->where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists();
        abort_unless($allowed && \App\Models\SysMenu::where('menu_id', 'PERFORMANCE_PLANNING')->where('status', 'A')->exists(), 403);

        return app(PerformanceAppraisalController::class)->index();
    })->name('performance-management.appraisals.index');
    Route::get('/performance-management/appraisal-report', [\App\Http\Controllers\ReportAppraisalController::class, 'index'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.appraisal-report.index');
    Route::get('/performance-management/appraisal-report/data', [\App\Http\Controllers\ReportAppraisalController::class, 'data'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.appraisal-report.data');
    Route::get('/performance-management/appraisal-report/export', [\App\Http\Controllers\ReportAppraisalController::class, 'export'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.appraisal-report.export');
    Route::get('/performance-management/tracking', [\App\Http\Controllers\TrackingAppraisalController::class, 'index'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.tracking.index');
    Route::get('/performance-management/tracking/data', [\App\Http\Controllers\TrackingAppraisalController::class, 'data'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.tracking.data');
    Route::post('/performance-management/tracking/reopen', [\App\Http\Controllers\TrackingAppraisalController::class, 'reopen'])->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')->name('performance-management.tracking.reopen');
    Route::get('/performance-management/tracking/{stage}/{hash}', [\App\Http\Controllers\TrackingAppraisalController::class, 'detail'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.tracking.detail');
    Route::get('/performance-management/master-data', [PerformanceMasterDataController::class, 'index'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.index');
    Route::get('/performance-management/master-data/approval-data', [PerformanceMasterDataController::class, 'approvalData'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.approval-data');
    Route::get('/performance-management/master-data/approval-export/{type}', [PerformanceMasterDataController::class, 'approvalExport'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.approval-export');
    Route::get('/performance-management/master-data/approval-talenta', [PerformanceMasterDataController::class, 'approvalTalenta'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.approval-talenta');
    Route::get('/performance-management/master-data/approval-users', [PerformanceMasterDataController::class, 'approvalUsers'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.approval-users');
    Route::get('/performance-management/master-data/update-user-data', [PerformanceMasterDataController::class, 'updateUserData'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.update-user-data');
    Route::get('/performance-management/master-data/update-user-history', [PerformanceMasterDataController::class, 'updateUserHistory'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.update-user-history');
    Route::get('/performance-management/master-data/update-user-transfer-preview', [PerformanceMasterDataController::class, 'updateUserTransferPreview'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.update-user-transfer-preview');
    Route::post('/performance-management/master-data/update-user-deactivate', [PerformanceMasterDataController::class, 'updateUserDeactivate'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')
        ->name('performance-management.master-data.update-user-deactivate');
    Route::post('/performance-management/master-data/update-user-transfer', [PerformanceMasterDataController::class, 'updateUserTransfer'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')
        ->name('performance-management.master-data.update-user-transfer');
    Route::get('/performance-management/master-data/period-data', [PerformanceMasterDataController::class, 'periodData'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.period-data');
    Route::post('/performance-management/master-data/period-save', [PerformanceMasterDataController::class, 'periodSave'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')
        ->name('performance-management.master-data.period-save');
    Route::get('/performance-management/master-data/competency-data', [PerformanceMasterDataController::class, 'competencyData'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')->name('performance-management.master-data.competency-data');
    Route::post('/performance-management/master-data/competency/{kind}', [PerformanceMasterDataController::class, 'competencySave'])
        ->whereIn('kind', ['competency', 'level', 'legend'])->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')->name('performance-management.master-data.competency-save');
    Route::get('/performance-management/master-data/reference/{type}', [PerformanceMasterDataController::class, 'referenceData'])
        ->whereIn('type', ['aspect', 'uom'])->middleware('access:PERFORMANCE_MASTER_DATA,VIEW')
        ->name('performance-management.master-data.reference-data');
    Route::post('/performance-management/master-data/reference/{type}', [PerformanceMasterDataController::class, 'referenceSave'])
        ->whereIn('type', ['aspect', 'uom'])->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')
        ->name('performance-management.master-data.reference-save');
    Route::post('/performance-management/master-data/approval-update',[PerformanceMasterDataController::class, 'approvalUpdate'])
        ->middleware('access:PERFORMANCE_MASTER_DATA,EDIT')
        ->name('performance-management.master-data.approval-update');
    Route::post('/performance-management/appraisals/planning/draft', [PerformanceAppraisalController::class, 'storeDraft'])
        ->name('performance-management.appraisals.planning.draft');
    Route::get('/performance-management/appraisals/monitoring/create', [\App\Http\Controllers\MonitoringCreateController::class, 'options'])->name('performance-management.appraisals.monitoring.options');
    Route::get('/performance-management/appraisals/monitoring/employee', [\App\Http\Controllers\MonitoringCreateController::class, 'employee'])->name('performance-management.appraisals.monitoring.employee');
    Route::post('/performance-management/appraisals/monitoring', [\App\Http\Controllers\MonitoringCreateController::class, 'store'])->name('performance-management.appraisals.monitoring.store');
    Route::get('/showyearend/{hash}', [\App\Http\Controllers\YearEndReviewController::class, 'show'])->name('performance-management.appraisals.year-end.show');
    Route::get('/performance-management/appraisal-pdf/{stage}/{hash}', [\App\Http\Controllers\AppraisalPdfController::class, 'show'])->whereIn('stage', ['planning', 'monitoring', 'year-end'])->name('performance-management.appraisals.pdf');
    Route::post('/showyearend/{hash}/approval/{action}', [\App\Http\Controllers\YearEndReviewController::class, 'action'])->whereIn('action', ['approve', 'revise', 'reject'])->name('performance-management.appraisals.year-end.approval');
    Route::get('/showyearend/{hash}/attachment/{attachment}', [\App\Http\Controllers\YearEndReviewController::class, 'attachment'])->whereNumber('attachment')->name('performance-management.appraisals.year-end.attachment');
    Route::post('/showyearend/{hash}/attachments', [\App\Http\Controllers\YearEndReviewController::class, 'uploadAttachments'])->name('performance-management.appraisals.year-end.attachments.upload');
    Route::post('/showyearend/{hash}/comments', [\App\Http\Controllers\YearEndReviewController::class, 'addComment'])->name('performance-management.appraisals.year-end.comments.store');
    Route::post('/showyearend/{hash}/preview', [\App\Http\Controllers\YearEndReviewController::class, 'preview'])->name('performance-management.appraisals.year-end.preview');
    Route::post('/showyearend/{hash}/draft', [\App\Http\Controllers\YearEndReviewController::class, 'save'])->name('performance-management.appraisals.year-end.save');
    Route::get('/showmonitoring/{hash}', [\App\Http\Controllers\MonitoringDetailController::class, 'show'])->name('performance-management.appraisals.monitoring.show');
    Route::get('/showmonitoring/{hash}/attachment/{attachment}', [\App\Http\Controllers\MonitoringDetailController::class, 'attachment'])->whereNumber('attachment')->name('performance-management.appraisals.monitoring.attachment');
    Route::post('/showmonitoring/{hash}/attachments', [\App\Http\Controllers\MonitoringDetailController::class, 'uploadAttachments'])->name('performance-management.appraisals.monitoring.attachments.upload');
    Route::post('/showmonitoring/{hash}/comments', [\App\Http\Controllers\MonitoringDetailController::class, 'addComment'])->name('performance-management.appraisals.monitoring.comments.store');
    Route::post('/showmonitoring/{hash}/draft', [\App\Http\Controllers\MonitoringDetailController::class, 'saveDraft'])->name('performance-management.appraisals.monitoring.update');
    Route::post('/showmonitoring/{hash}/approval/{action}', [\App\Http\Controllers\MonitoringDetailController::class, 'action'])->whereIn('action', ['approve', 'revise', 'reject'])->name('performance-management.appraisals.monitoring.approval');
    Route::get('/performance-management/appraisals/planning/{hash}/copy', [PerformanceAppraisalController::class, 'copyPlanning'])
        ->name('performance-management.appraisals.planning.copy');
    Route::delete('/performance-management/appraisals/planning/{hash}', [PerformanceAppraisalController::class, 'deletePlanning'])
        ->name('performance-management.appraisals.planning.delete');
    Route::post('/showplanning/{hash}/draft', [PerformanceAppraisalController::class, 'updatePlanningDraft'])->name('performance-management.appraisals.planning.update');
    Route::get('/showplanning/{hash}', [\App\Http\Controllers\PerformanceAppraisalController::class, 'showPlanning'])
        ->name('performance-management.appraisals.planning.show');
    Route::get('/showplanning/{hash}/attachment/{attachment}', [PerformanceAppraisalController::class, 'planningAttachment'])->whereNumber('attachment')->name('performance-management.appraisals.planning.attachment');
    Route::post('/showplanning/{hash}/attachments', [PerformanceAppraisalController::class, 'uploadPlanningAttachments'])->name('performance-management.appraisals.planning.attachments.upload');
    Route::post('/showplanning/{hash}/comments', [PerformanceAppraisalController::class, 'addPlanningComment'])->name('performance-management.appraisals.planning.comments.store');
    Route::post('/showplanning/{hash}/approval/{action}', [\App\Http\Controllers\PerformanceAppraisalController::class, 'actOnPlanning'])
        ->whereIn('action', ['approve', 'revise', 'reject'])->name('performance-management.appraisals.planning.approval');
    Route::prefix('push')->controller(App\Http\Controllers\PushSubscriptionController::class)->name('push.')->group(function () {
        Route::get('/key', 'key')->name('key');
        Route::get('/diagnose', 'diagnose')->name('diagnose');
        Route::get('/status', 'status')->name('status');
        Route::post('/subscribe', 'subscribe')->name('subscribe');
        Route::post('/unsubscribe', 'unsubscribe')->name('unsubscribe');
        Route::post('/test', 'test')->name('test');
        Route::get('/health', 'health')->name('health');
        Route::get('/prefs', 'prefs')->name('prefs');
        Route::post('/prefs', 'savePrefs')->name('prefs.save');
    });

    // Dashboard Approval JSON endpoints

    Route::get('/news', [NewsController::class, 'index'])->name('news');
    Route::get('/news/json', [NewsController::class, 'json'])->name('news.json');
    Route::get('/createnews', [NewsController::class, 'createNews']);
    Route::post('/news', [NewsController::class, 'storeNews'])->name('news.store');
    Route::get('/shownews/{id}', [NewsController::class, 'showNews']);
    Route::get('/news/{id}/comments', [NewsController::class, 'fetchComments']);
    Route::post('/news/{id}/comments', [NewsController::class, 'storeComment']);
    Route::post('/news/{id}/approve', [NewsController::class, 'approveNews']);
    Route::post('/news/{id}/reject', [NewsController::class, 'rejectNews']);
    Route::post('/news/{id}/revise', [NewsController::class, 'reviseNews']);
    Route::get('/editnews/{id}', [NewsController::class, 'editNews']);
    Route::put('/news/{id}', [NewsController::class, 'updateNews'])->name('news.update');
    Route::put('/news/remove-attachment/{id}', [NewsController::class, 'removeAttachment']);
    Route::get('/news/{id}/check-approval/{action}', [NewsController::class, 'checkApproval']);

    Route::middleware('access:PRF,VIEW')->group(function () {
        Route::get('/personnels', [PersonnelController::class, 'index'])->name('personnels');
        Route::get('/personnels/json', [PersonnelController::class, 'json'])->name('personnels.json');
        Route::get('/showpersonnels/{hash}', [PersonnelController::class, 'showPersonnel']);
        Route::get('/pdf_prf/{hash}', [PersonnelController::class, 'printPdfPersonnel'])->name('personnel.print.pdf');
        Route::get('/personnel/{id}/comments', [PersonnelController::class, 'fetchComments']);
        Route::get('/personnel/{id}/check-approval/{action}', [PersonnelController::class, 'checkApproval']);
        Route::get('/api/sites/{cpnyid}', [PersonnelController::class, 'getSitesByCompany']);
        Route::get('/api/job-parent-info/{parentId}/{departementId}/{deptId}', [PersonnelController::class, 'getParentJobInfo']);
        Route::get('/api/vacant-employees/{deptId}', [PersonnelController::class, 'getVacantByTopParent']);
        Route::get('/api/replacement-employees/{deptname}', [PersonnelController::class, 'getReplacementByTopParent']);
        Route::get('/api/job-parent-info-edit/{parentId}/{departementId}/{deptId}', [PersonnelController::class, 'getJobParentInfoEdit']);
        Route::get('/attachments/view/{id}', [PersonnelController::class, 'viewAttachment'])->name('attachments.view');
        Route::get('/hr/departments', [PersonnelController::class, 'byDivision'])->name('hr.departments');
    });

    Route::middleware('access:PRF,CREATE')->group(function () {
        Route::get('/createpersonnels', [PersonnelController::class, 'createPersonnel']);
        Route::post('/personnels', [PersonnelController::class, 'storePersonnel'])->name('personnels.store');
        Route::get('/createpersonnelsx', [PersonnelController::class, 'createPersonnelx']);
        Route::post('/personnels/{hash}/copy', [PersonnelController::class, 'copyPersonnel'])->name('personnels.copy');
    });

    Route::middleware('access:PRF,EDIT')->group(function () {
        Route::post('/personnel/{id}/comments', [PersonnelController::class, 'storeComment']);
        Route::post('/personnel/{id}/approve', [PersonnelController::class, 'approvePersonnel']);
        Route::post('/personnel/{id}/reject', [PersonnelController::class, 'rejectPersonnel']);
        Route::post('/personnel/{id}/revise', [PersonnelController::class, 'revisePersonnel']);
        Route::get('/editpersonnels/{hash}', [PersonnelController::class, 'editPersonnel']);
        Route::put('/personnels/{id}', [PersonnelController::class, 'updatePersonnel'])->name('personnels.update');
        Route::put('/personnels/{hash}/cancel', [PersonnelController::class, 'cancelPersonnel'])->name('personnels.cancel');
        Route::put('/personnels/remove-attachment/{id}', [PersonnelController::class, 'removeAttachment']);
    });

    Route::middleware('access:PRF,DELETE')->group(function () {
        Route::post('/jobposting/toggle-status', [PersonnelController::class, 'toggleJobPostingStatus']);
    });

    // TODO(retire): LEGACY "Task" approval document — NOT the Team/Project task
    // boards (those are /projects/{id}/tasks and /all-team/{id}/tasks).
    // Checked 2026-11-17 on the dev DB: task_trx_task (legacy MySQL) holds 6
    // rows, last one created 2025-03-16; no sys_menu entry points here;
    // pgsql2.tr_task (Google Calendar tasks, TaskController) holds 0 rows.
    // Production NOT yet checked. If production agrees, retire in one change:
    //   1. remove these routes (and the duplicate "Tasks" block near the end
    //      of this file that registers POST /tasks, PUT /tasks/{id}, move, destroy),
    //   2. delete ProjectTaskController + resources/views/pages/tasks*,
    //   3. remove the links that still point here: partials/calendar-widget
    //      (fetch '/tasks'), pages/agendas/editagendas (route 'tasks.update',
    //      '/tasks'), and the '/showtasks' entries in GlobalSearchController
    //      and MyActivityController.
    // Caveat until then: POST /tasks and PUT /tasks/{id} are registered twice;
    // the later registration (TaskController) wins, so storeTask/updateTask
    // below are shadowed.
    Route::get('/tasks', [ProjectTaskController::class, 'index'])->name('tasks');
    Route::get('/tasks/json', [ProjectTaskController::class, 'json'])->name('tasks.json');
    Route::get('/createtasks', [ProjectTaskController::class, 'createTask']);
    Route::post('/tasks', [ProjectTaskController::class, 'storeTask'])->name('tasks.store');
    Route::get('/showtasks/{id}', [ProjectTaskController::class, 'showTask']);
    Route::get('/task/{id}/comments', [ProjectTaskController::class, 'fetchComments']);
    Route::post('/task/{id}/comments', [ProjectTaskController::class, 'storeComment']);
    Route::post('/task/{id}/approve', [ProjectTaskController::class, 'approveTask']);
    Route::post('/task/{id}/reject', [ProjectTaskController::class, 'rejectTask']);
    Route::post('/task/{id}/revise', [ProjectTaskController::class, 'reviseTask']);
    Route::get('/edittasks/{id}', [ProjectTaskController::class, 'editTask']);
    Route::put('/tasks/{id}', [ProjectTaskController::class, 'updateTask'])->name('tasks.update');
    Route::put('/tasks/remove-attachment/{id}', [ProjectTaskController::class, 'removeAttachment']);
    Route::get('/task/{id}/check-approval/{action}', [ProjectTaskController::class, 'checkApproval']);

    Route::get('/assignwo', [WorkInstructionController::class, 'assignWo'])->name('assignwo');
    Route::get('/workinstruction', [WorkInstructionController::class, 'workInstruction'])->name('workinstruction');
    Route::post('/wi/store', [WorkInstructionController::class, 'storeWi'])->name('wi.store');
    Route::get('/wi/complaints', [WorkInstructionController::class, 'getComplaintTypes'])->name('wi.complaints');
    Route::get('/wi/wotype', [WorkInstructionController::class, 'getWoTypes'])->name('wi.wotype');
    Route::get('/wi/subworktype', [WorkInstructionController::class, 'getSubWorkTypes'])->name('wi.subworktype');
    Route::get('/wi/locations', [WorkInstructionController::class, 'getLocations'])->name('wi.locations');
    Route::get('/wi/sublocations', [WorkInstructionController::class, 'getSubLocations'])->name('wi.sublocations');
    Route::get('/wi/workers', [WorkInstructionController::class, 'getWorkers'])->name('wi.workers');

    Route::get('/manpowers', [ManpowerController::class, 'index'])->name('manpowers');
    Route::get('/manpowers/json', [ManpowerController::class, 'json'])->name('manpowers.json');
    Route::get('/createmanpowers', [ManpowerController::class, 'createManpower']);
    Route::post('/manpowers', [ManpowerController::class, 'storeManpower'])->name('manpowers.store');
    Route::get('/showmanpowers/{id}', [ManpowerController::class, 'showManpower']);
    Route::get('/manpower/{id}/comments', [ManpowerController::class, 'fetchComments']);
    Route::post('/manpower/{id}/comments', [ManpowerController::class, 'storeComment']);
    Route::post('/manpower/{id}/approve', [ManpowerController::class, 'approveManpower']);
    Route::post('/manpower/{id}/reject', [ManpowerController::class, 'rejectManpower']);
    Route::post('/manpower/{id}/revise', [ManpowerController::class, 'reviseManpower']);
    Route::get('/editmanpowers/{id}', [ManpowerController::class, 'editManpower']);
    Route::put('/manpowers/{id}', [ManpowerController::class, 'updateManpower'])->name('manpowers.update');
    Route::put('/manpowers/remove-attachment/{id}', [ManpowerController::class, 'removeAttachment']);
    Route::get('/manpower/{id}/check-approval/{action}', [ManpowerController::class, 'checkApproval']);

    Route::prefix('mastertraining')->group(function () {
        Route::middleware('access:MASTERTRAINING,VIEW')->group(function () {
            Route::get('/', [MasterTrainingController::class, 'index'])->name('mastertraining');
            Route::get('/json', [MasterTrainingController::class, 'json'])->name('mastertraining.json');
            Route::get('/category-search', [MasterTrainingController::class, 'categorySearch'])->name('mastertraining.category-search');

            Route::middleware('access:MASTERTRAINING,VIEW')->group(function () {
                Route::get('/setup', [TrainingSetupController::class, 'index'])->name('mastertraining.setup');
                Route::get('/setup/places', [TrainingSetupController::class, 'getPlaces'])->name('mastertraining.setup.places');
                Route::get('/setup/places/{id}', [TrainingSetupController::class, 'findPlace'])->name('mastertraining.setup.places.find');
                Route::get('/setup/categories', [TrainingSetupController::class, 'getCategories'])->name('mastertraining.setup.categories');
                Route::get('/setup/categories/{id}', [TrainingSetupController::class, 'findCategory'])->name('mastertraining.setup.categories.find');
            });

            Route::middleware('access:MASTERTRAINING,CREATE')->group(function () {
                Route::post('/setup/places', [TrainingSetupController::class, 'storePlace'])->name('mastertraining.setup.places.store');
                Route::post('/setup/categories', [TrainingSetupController::class, 'storeCategory'])->name('mastertraining.setup.categories.store');
            });

            Route::middleware('access:MASTERTRAINING,EDIT')->group(function () {
                Route::put('/setup/places/{id}', [TrainingSetupController::class, 'updatePlace'])->name('mastertraining.setup.places.update');
                Route::put('/setup/categories/{id}', [TrainingSetupController::class, 'updateCategory'])->name('mastertraining.setup.categories.update');
            });

            Route::middleware('access:MASTERTRAINING,DELETE')->group(function () {
                Route::delete('/setup/places/{id}', [TrainingSetupController::class, 'deletePlace'])->name('mastertraining.setup.places.delete');
                Route::delete('/setup/categories/{id}', [TrainingSetupController::class, 'deleteCategory'])->name('mastertraining.setup.categories.delete');
            });

            Route::get('/{hash}', [MasterTrainingController::class, 'index'])->name('mastertraining.view')->where('hash', '[A-Za-z0-9]+');
        });

        Route::middleware('access:MASTERTRAINING,CREATE')->group(function () {
            Route::post('/', [MasterTrainingController::class, 'store'])->name('mastertraining.store');
        });

        Route::middleware('access:MASTERTRAINING,EDIT')->group(function () {
            Route::get('/{id}/edit', [MasterTrainingController::class, 'edit'])->name('mastertraining.edit');
            Route::put('/{id}', [MasterTrainingController::class, 'update'])->name('mastertraining.update');
        });

        Route::middleware('access:MASTERTRAINING,DELETE')->group(function () {
            Route::put('/{id}/toggle-status', [MasterTrainingController::class, 'toggleStatus'])->name('mastertraining.toggle-status');
        });

        Route::middleware('access:MASTERTRAINING,VIEW')->group(function () {
            Route::get('/{hash}/show', [TrainingSessionController::class, 'show'])->name('mastertraining.show');
            Route::get('/{hash}/sessions', [TrainingSessionController::class, 'manage'])->name('mastertraining.sessions');
            Route::get('/{hash}/sessions/schedules', [TrainingSessionController::class, 'schedules'])->name('mastertraining.sessions.schedules');
            Route::get('/sessions/schedules/{id}', [TrainingSessionController::class, 'editSchedule'])->name('mastertraining.sessions.schedules.edit');
            Route::get('/sessions/level-search', [TrainingSessionController::class, 'levelSearch'])->name('mastertraining.sessions.level-search');
            Route::get('/sessions/speaker-search', [TrainingSessionController::class, 'speakerSearch'])->name('mastertraining.sessions.speaker-search');
            Route::get('/sessions/company-search', [TrainingSessionController::class, 'companySearch'])->name('mastertraining.sessions.company-search');
            Route::get('/sessions/place-search', [TrainingSessionController::class, 'placeSearch'])->name('mastertraining.sessions.place-search');
        });

        Route::middleware('access:MASTERTRAINING,CREATE')->group(function () {
            Route::post('/{hash}/sessions/schedules', [TrainingSessionController::class, 'storeSchedule'])->name('mastertraining.sessions.schedules.store');
        });

        Route::middleware('access:MASTERTRAINING,EDIT')->group(function () {
            Route::put('/sessions/schedules/{id}', [TrainingSessionController::class, 'updateSchedule'])->name('mastertraining.sessions.schedules.update');
            Route::put('/sessions/schedules/{id}/status', [TrainingSessionController::class, 'scheduleStatus'])->name('mastertraining.sessions.schedules.status');
            Route::put('/sessions/schedules/{id}/reschedule', [TrainingSessionController::class, 'reschedule'])->name('mastertraining.sessions.schedules.reschedule');
            Route::put('/sessions/schedules/{id}/quota', [TrainingSessionController::class, 'updateQuota'])->name('mastertraining.sessions.schedules.quota');
        });
    });

    Route::prefix('training-list')->group(function () {
        Route::middleware('access:TRAININGLIST,VIEW')->group(function () {
            Route::get('/', [TrainingRegistrationController::class, 'index'])->name('training-list');
            Route::get('/my/{eid}', [TrainingRegistrationController::class, 'showMy'])->name('training-list.my.show')->where('eid', '[A-Za-z0-9]+');
            Route::get('/allregs/{eid}', [TrainingRegistrationController::class, 'showAllRegs'])->name('training-list.allregs.show')->where('eid', '[A-Za-z0-9]+');
            Route::get('/json', [TrainingRegistrationController::class, 'json'])->name('training-list.json');
            Route::get('/my', [TrainingRegistrationController::class, 'myRegistrations'])->name('training-list.my');
            Route::get('/colleagues', [TrainingRegistrationController::class, 'colleagues'])->name('training-list.colleagues');
            Route::get('/my/{id}/barcode-status', [TrainingRegistrationController::class, 'barcodeStatus'])->name('training-list.barcode.status')->where('id', '[0-9]+');
            Route::get('/my/{id}/barcode-image', [TrainingRegistrationController::class, 'barcodeImage'])->name('training-list.barcode.image')->where('id', '[0-9]+');
            Route::get('/pending-approvals', [TrainingRegistrationController::class, 'pendingApprovals'])->name('training-list.pending-approvals');
            Route::get('/all-registrations', [TrainingRegistrationController::class, 'allRegistrations'])->name('training-list.all-registrations');
            Route::get('/all-registrations/export', [TrainingRegistrationController::class, 'exportAllRegistrations'])->name('training-list.all-registrations.export');
            Route::get('/registration-summary', [TrainingRegistrationController::class, 'registrationSummary'])->name('training-list.registration-summary');
            Route::get('/my/{id}/feedback', [TrainingFeedbackController::class, 'show'])->name('training-list.feedback.show')->where('id', '[0-9]+');
            Route::get('/my/{id}/certificate', [TrainingRegistrationController::class, 'myCertificate'])->name('training-list.certificate')->where('id', '[0-9]+');
            Route::get('/feedback/{eid}', [TrainingRegistrationController::class, 'showFeedback'])->name('training-list.feedback.open')->where('eid', '[A-Za-z0-9]+');
            Route::get('/{eid}', [TrainingRegistrationController::class, 'show'])->name('training-list.show')->where('eid', '[A-Za-z0-9]+');
        });

        Route::middleware('access:TRAININGLIST,CREATE')->group(function () {
            Route::post('/{scheduleId}/register', [TrainingRegistrationController::class, 'register'])->name('training-list.register')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::post('/{scheduleId}/cancel', [TrainingRegistrationController::class, 'cancel'])->name('training-list.cancel')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::post('/{id}/offer/accept', [TrainingRegistrationController::class, 'acceptOffer'])->name('training-list.offer.accept')->where('id', '[0-9]+');
            Route::post('/{id}/offer/decline', [TrainingRegistrationController::class, 'declineOffer'])->name('training-list.offer.decline')->where('id', '[0-9]+');
            Route::post('/{id}/manual-accept', [TrainingRegistrationController::class, 'manualAccept'])->name('training-list.manual-accept')->where('id', '[0-9]+');
            Route::post('/{id}/manual-offer', [TrainingRegistrationController::class, 'offerManually'])->name('training-list.manual-offer')->where('id', '[0-9]+');
            Route::post('/my/{id}/feedback', [TrainingFeedbackController::class, 'submit'])->name('training-list.feedback.submit')->where('id', '[0-9]+');
        });

        // Approve/reject are gated by the approval-line check inside ApprovalController
        // itself (assertUserCanAct), same convention as ManpowerController/AgendaController etc.
        Route::post('/{id}/approve', [TrainingRegistrationController::class, 'approve'])->name('training-list.approve');
        Route::post('/{id}/reject', [TrainingRegistrationController::class, 'reject'])->name('training-list.reject');

        // Not gated by TRAININGLIST,VIEW — powers the "please fill feedback"
        // reminder on every department dashboard, scoped to the caller's own
        // registrations regardless of whether they hold that module permission.
        Route::get('/pending-feedback', [TrainingRegistrationController::class, 'pendingFeedback'])->name('training-list.pending-feedback');

        // Same idea: "join your online training" popup, 30 min before start,
        // scoped to the caller's own approved Online registrations.
        Route::get('/online-join-reminders', [TrainingRegistrationController::class, 'onlineJoinReminders'])->name('training-list.online-join-reminders');
        Route::post('/online-join-reminders/{eid}/later', [TrainingRegistrationController::class, 'onlineJoinLater'])->name('training-list.online-join-later');

        // Not gated by TRAININGLIST,VIEW — powers the "My Trainings & Stars"
        // panel on the profile page, scoped to the caller's own registrations.
        Route::get('/my-stars', [TrainingRegistrationController::class, 'myTrainingStars'])->name('training-list.my-stars');
    });

    Route::middleware('access:TRAININGLIST,VIEW')->prefix('training-external')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExternalTrainingController::class, 'index'])->name('training-external.index');
        Route::get('/users', [\App\Http\Controllers\ExternalTrainingController::class, 'users'])->name('training-external.users');
    });
    Route::get('/training-external/approval/{hash}', [\App\Http\Controllers\ExternalTrainingController::class, 'approvalLink'])->where('hash', '[A-Za-z0-9]+')->name('training-external.approval-link');
    Route::get('/training-external/{id}', [\App\Http\Controllers\ExternalTrainingController::class, 'show'])->whereNumber('id')->name('training-external.show');
    Route::post('/training-external/{id}/approval', [\App\Http\Controllers\ExternalTrainingController::class, 'approval'])->whereNumber('id')->name('training-external.approval');
    Route::post('/training-external', [\App\Http\Controllers\ExternalTrainingController::class, 'store'])
        ->middleware('access:TRAININGLIST,CREATE')->name('training-external.store');
    Route::post('/training-external/{id}/submit', [\App\Http\Controllers\ExternalTrainingController::class, 'submitDraft'])
        ->whereNumber('id')->middleware('access:TRAININGLIST,CREATE')->name('training-external.submit');

    Route::prefix('training-attendance')->group(function () {
        Route::middleware('access:TRAININGATTENDANCE,VIEW')->group(function () {
            Route::get('/', [TrainingAttendanceController::class, 'index'])->name('training-attendance');
            Route::get('/events', [TrainingAttendanceController::class, 'events'])->name('training-attendance.events');
            Route::get('/report/filters', [TrainingAttendanceController::class, 'reportFilters'])->name('training-attendance.report.filters');
            Route::get('/report/summary', [TrainingAttendanceController::class, 'reportSummary'])->name('training-attendance.report.summary');
            Route::get('/report/employees', [TrainingAttendanceController::class, 'reportEmployees'])->name('training-attendance.report.employees');
            Route::get('/report/export', [TrainingAttendanceController::class, 'reportExport'])->name('training-attendance.report.export');
            Route::get('/{scheduleId}/roster', [TrainingAttendanceController::class, 'roster'])->name('training-attendance.roster')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/after-event', [TrainingAttendanceController::class, 'afterEvent'])->name('training-attendance.after-event')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/export/excel', [TrainingAttendanceController::class, 'exportExcel'])->name('training-attendance.export.excel')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/export/csv', [TrainingAttendanceController::class, 'exportCsv'])->name('training-attendance.export.csv')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/export/pdf', [TrainingAttendanceController::class, 'exportPdf'])->name('training-attendance.export.pdf')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/feedback/results', [TrainingAttendanceController::class, 'feedbackResults'])->name('training-attendance.feedback.results')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::get('/{scheduleId}/feedback/export', [TrainingAttendanceController::class, 'exportFeedback'])->name('training-attendance.feedback.export')->where('scheduleId', '[A-Za-z0-9_-]+');
        });

        Route::middleware('access:TRAININGATTENDANCE,CREATE')->group(function () {
            Route::post('/scan', [TrainingAttendanceController::class, 'scan'])->name('training-attendance.scan');
            Route::post('/{registrationId}/attend', [TrainingAttendanceController::class, 'markAttend'])->name('training-attendance.attend');
            Route::post('/{registrationId}/unattend', [TrainingAttendanceController::class, 'unmarkAttend'])->name('training-attendance.unattend');
            Route::post('/{scheduleId}/feedback/open', [TrainingAttendanceController::class, 'openFeedback'])->name('training-attendance.feedback.open')->where('scheduleId', '[A-Za-z0-9_-]+');
            Route::post('/{scheduleId}/feedback/close', [TrainingAttendanceController::class, 'closeFeedback'])->name('training-attendance.feedback.close')->where('scheduleId', '[A-Za-z0-9_-]+');
        });
    });

    Route::get('/agendas', [AgendaController::class, 'index'])->name('agendas');
    Route::get('/agendas/json', [AgendaController::class, 'json'])->name('agendas.json');
    Route::get('/createagendas', [AgendaController::class, 'createAgenda']);
    Route::post('/agendas', [AgendaController::class, 'storeAgenda'])->name('agendas.store');
    Route::get('/showagendas/{id}', [AgendaController::class, 'showAgenda']);
    Route::get('/agenda/{id}/comments', [AgendaController::class, 'fetchComments']);
    Route::post('/agenda/{id}/comments', [AgendaController::class, 'storeComment']);
    Route::get('/editagendas/{id}', [AgendaController::class, 'editAgenda']);
    Route::put('/agendas/{id}', [AgendaController::class, 'updateAgenda'])->name('agendas.update');
    Route::put('/agendas/remove-attachment/{id}', [AgendaController::class, 'removeAttachment']);
    Route::post('/agendas/cancel', [AgendaController::class, 'cancelAgenda'])->name('agendas.cancel');
    Route::post('/agendas/checkRoomAvailability', [AgendaController::class, 'checkRoomAvailability'])->name('agendas.checkRoomAvailability');
    Route::get('/company-address/{site}', [AgendaController::class, 'getBySite']);

    Route::get('/send_email_all', [AgendaController::class, 'send_email_all'])->name('send_email_all');

    Route::get('/careers', [CareerController::class, 'index'])->name('careers');
    Route::get('/careers/json', [CareerController::class, 'json'])->name('careers.json');
    Route::get('/createcareers', [CareerController::class, 'createCareer']);
    Route::post('/careers', [CareerController::class, 'storeCareer'])->name('careers.store');
    Route::get('/showcareers/{hash}', [CareerController::class, 'showCareer'])->name('showcareers.show');
    Route::get('/careers/download/{hash}/{type}', [CareerController::class, 'downloadDocument'])->name('careers.download');
    Route::get('/career/{id}/comments', [CareerController::class, 'fetchComments']);
    Route::post('/career/{id}/comments', [CareerController::class, 'storeComment']);
    Route::post('/career/{id}/approve', [CareerController::class, 'approveCareer']);
    Route::post('/career/{id}/reject', [CareerController::class, 'rejectCareer']);
    Route::post('/career/{id}/rollback', [CareerController::class, 'rollbackCareer']);
    Route::get('/editcareers/{hash}', [CareerController::class, 'editCareer']);
    Route::put('/careers/{id}', [CareerController::class, 'updateCareer'])->name('careers.update');
    Route::put('/careers/remove-attachment/{id}', [CareerController::class, 'removeAttachment']);
    Route::get('/career/{id}/check-approval/{action}', [CareerController::class, 'checkApproval']);
    Route::post('/checklist/upload', [CareerController::class, 'uploadDocument'])->name('checklist.upload');
    Route::post('/assessment/update', [CareerController::class, 'updateAssessment'])->name('assessment.update');
    Route::post('/assessmentuser/update', [CareerController::class, 'updateAssessmentuser'])->name('assessmentuser.update');
    Route::post('/assessmentresult/update', [CareerController::class, 'updateAssessmentResult'])->name('assessmentresult.update');
    Route::get('/career/{hash}/interview-assessment/{type}/pdf', [CareerController::class, 'pdfInterviewAssessment'])
        ->whereIn('type', ['hc', 'user'])->name('career.interview-assessment.pdf');
    Route::get('/career/{docid}/check-reject-permission', [CareerController::class, 'checkRejectPermission']);
    Route::get('/career/{docid}/check-rollback-permission', [CareerController::class, 'checkRollbackPermission']);
    // Route::get('/payroll-confirmation', [CareerController::class, 'index'])->name('payroll.index');
    Route::post('/payroll-confirmation/generate', [CareerController::class, 'generatePayroll'])->name('payroll.generate');
    Route::post('/offering-letter/generate', [CareerController::class, 'generateOffering'])->name('offering.generate');
    Route::post('/payroll-confirmation/pdf', [CareerController::class, 'pdfPayrollconfirmation'])->name('payrollconfirmation.pdf');
    Route::post('/offering-letter/pdf', [CareerController::class, 'pdfOfferingletter'])->name('offeringletter.pdf');
    Route::post('/pakta-integritas/pdf', [CareerController::class, 'pdfPaktaintegritas'])->name('paktaintegritas.pdf');
    Route::post('/pernyataan-electonik/pdf', [CareerController::class, 'pdfPernyataanelectonik'])->name('pernyataanelectonik.pdf');
    Route::get('/careers/stats', [CareerController::class, 'stats'])->name('careers.stats');
    Route::post('/payrollconfirm/store', [CareerController::class, 'storePayroll'])->name('payrollconfirm.store');
    Route::post('/payrollconfirm/update', [CareerController::class, 'updatePayroll'])->name('payrollconfirm.update');
    Route::get('/payrollconfirm/{id}', [CareerController::class, 'editPayroll'])->name('payrollconfirm.edit');
    Route::get('/onboarding/{docid_onboarding}', [CareerController::class, 'getChecklist'])->name('onboarding.checklist');
    Route::post('/onboarding/update', [CareerController::class, 'updateChecklist'])->name('onboarding.checklist.update');
    Route::post('/applicant-profile/pdf', [CareerController::class, 'pdfApplicantprofile'])->name('applicantprofile.pdf');

    Route::post('/signconfirm/store', [CareerController::class, 'storeSign'])->name('signconfirm.store');
    Route::post('/signconfirm/update', [CareerController::class, 'updateSign'])->name('signconfirm.update');
    Route::get('/signconfirm/{id}', [CareerController::class, 'editSign'])->name('signconfirm.edit');
    Route::delete('/signconfirm/{id}', [CareerController::class, 'destroySign'])->name('signconfirm.destroy');

    Route::post('/onboarding/schedule/update', [CareerController::class, 'updateSchedule'])->name('onboarding.schedule.update');

    Route::post('/payrollconfirm/reveal', [CareerController::class, 'revealSalary'])->name('payrollconfirm.reveal');
    Route::get('/payrollconfirm/{id}', [CareerController::class, 'getPayroll'])->name('payrollconfirm.get');
    Route::get('/checklist/{id}/view', [CareerController::class, 'viewDocument'])->name('checklist.view');
    Route::get('/checklist/prf-attachment/{id}/view', [CareerController::class, 'viewPrfAttachment'])->name('checklist.prf-attachment.view');
    Route::get('/checklist/prf-pdf/{docid}', [CareerController::class, 'printPrfPdf'])->name('checklist.prf-pdf');

    Route::get('/jobpostings', [JobpostingController::class, 'index'])->name('jobpostings');
    Route::get('/jobpostings/json', [JobpostingController::class, 'json'])->name('jobpostings.json');
    Route::get('/showjobpostings/{id}', [JobpostingController::class, 'showJobposting']);
    Route::get('/jobposting/list', [JobpostingController::class, 'list'])->name('jobposting.list');
    // Route::post('/applicant/mapping', [ApplicantController::class, 'storeMapping'])->name('applicant.mapping.store');
    Route::middleware('access:SELFREGISTER,VIEW')->group(function () {
        Route::get('/applicant/departments', [SelfRegisterApplicantController::class, 'getDepartments'])
            ->name('applicant.departments');
        Route::get('/selfregister', [SelfRegisterApplicantController::class, 'index'])->name('selfregister');
        Route::get('/selfregister/json', [SelfRegisterApplicantController::class, 'json'])->name('selfregister.json');
        Route::get('/showselfregister/{hash}', [SelfRegisterApplicantController::class, 'showSelfRegister']);
        Route::get('/selfregister/download/{hash}/{type}', [SelfRegisterApplicantController::class, 'downloadDocument'])->name('selfregister.download');
    });

    Route::middleware('access:SELFREGISTER,CREATE')->group(function () {
        Route::post('/applicant/mapping', [SelfRegisterApplicantController::class, 'storeMapping'])
            ->name('applicant.mapping.store');
    });

    Route::middleware('access:SELFREGISTER,EDIT')->group(function () {
        Route::post('/applicant/tag', [SelfRegisterApplicantController::class, 'storeTag'])
            ->name('applicant.tag.store');
        Route::post('/applicant/reject', [SelfRegisterApplicantController::class, 'storeReject'])
            ->name('applicant.reject.store');
    });

    Route::middleware('access:SELFREGISTER,DELETE')->group(function () {
        Route::post('/applicant/mapping/rollback', [SelfRegisterApplicantController::class, 'rollbackMapping'])
            ->name('applicant.mapping.rollback');
    });

    Route::middleware('access:APPPORTAL,VIEW')->group(function () {
        Route::get('/jobapplicant', [JobapplicantController::class, 'index'])->name('jobapplicant');
        Route::get('/jobapplicant/json', [JobapplicantController::class, 'json'])->name('jobapplicant.json');
        Route::get('/jobapplicant/blank-form', [JobapplicantController::class, 'blankFormPdf'])->name('jobapplicant.blankform');
        Route::get('/jobapplicant/duplicates/json', [JobapplicantController::class, 'duplicatesJson'])->name('jobapplicant.duplicates.json');
        Route::get('/jobapplicant/row-duplicates', [JobapplicantController::class, 'rowDuplicates'])->name('jobapplicant.rowduplicates');
        Route::get('/jobapplicant/applicants/{jobId}', [JobapplicantController::class, 'JobApplicants'])->name('jobapplicant.applicants');
        // Route::get('/jobapplicant/counts', [JobapplicantController::class, 'getCounts'])->name('jobapplicant.counts');
        Route::get('/job-filters/tl', [JobapplicantController::class, 'jobTitleLevels'])->name('jobfilters.tl');
    });

    Route::middleware('access:APPPORTAL,EDIT')->group(function () {
        Route::get('/jobapplicant/remap-history', [JobapplicantController::class, 'remapHistory'])->name('jobapplicant.remaphistory');
        Route::post('/jobapplicant/remap',[JobapplicantController::class, 'storeRemap'])->name('jobapplicant.remap');
    });

    Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants');
    Route::get('/applicants/json', [ApplicantController::class, 'json'])->name('applicants.json');
    Route::get('/showapplicants/{id}', [ApplicantController::class, 'showApplicant']);

    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments');
    Route::get('/assessments/json', [AssessmentController::class, 'json'])->name('assessments.json'); // Untuk Fetch API
    Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/assessments/{id}/edit', [AssessmentController::class, 'edit'])->name('assessments.edit');
    Route::put('/assessments/{post}', [AssessmentController::class, 'update'])->name('assessments.update');
    Route::put('/assessments/{id}/toggle-status', [AssessmentController::class, 'toggleStatus']);

    // Route::get('/orgchart', [OrgChartController::class, 'getData'])->name('orgchart.data');
    // Route::get('/orgchart', [OrgChartController::class, 'index'])->name('orgchart.index');
    // Route::get('/orgchart/json', [OrgChartController::class, 'json'])->name('orgchart.json');
    // Route::post('/orgchart/store', [OrgChartController::class, 'store'])->name('orgchart.store');
    // Route::get('/orgchart/employee/by-dept/{dept_id}', [OrgChartController::class, 'getEmployeesByDept']);
    // Route::post('/sto/storehd', [OrgChartController::class, 'storeDraft'])->name('sto.storehd');

    Route::get('/stos', [StrukturOrgController::class, 'index'])->name('stos');
    Route::get('/stos/json', [StrukturOrgController::class, 'json'])->name('stos.json');
    Route::get('/createstos', [StrukturOrgController::class, 'createSto']);
    Route::post('/stos', [StrukturOrgController::class, 'storeSto'])->name('stos.store');
    Route::get('/showstos/{hash}', [StrukturOrgController::class, 'showSto']);
    Route::get('/sto/{id}/comments', [StrukturOrgController::class, 'fetchComments']);
    Route::post('/sto/{id}/comments', [StrukturOrgController::class, 'storeComment']);
    Route::post('/sto/{id}/approve', [StrukturOrgController::class, 'approveSto']);
    Route::post('/sto/{id}/reject', [StrukturOrgController::class, 'rejectSto']);
    Route::post('/sto/{id}/revise', [StrukturOrgController::class, 'reviseSto']);
    Route::get('/editstos/{hash}', [StrukturOrgController::class, 'editSto']);
    Route::put('/stos/{id}', [StrukturOrgController::class, 'updateSto'])->name('stos.update');
    Route::put('/stos/remove-attachment/{id}', [StrukturOrgController::class, 'removeAttachment']);
    Route::get('/sto/{id}/check-approval/{action}', [StrukturOrgController::class, 'checkApproval']);
    Route::get('/orgchart/json', [StrukturOrgController::class, 'jsonOrg'])->name('orgchart.json');
    Route::post('/orgchart/store', [StrukturOrgController::class, 'storeOrg'])->name('orgchart.store');
    Route::get('/orgchart/employee/by-dept/{dept_id}', [StrukturOrgController::class, 'getEmployeesByDept']);
    Route::post('/orgchart/employee/update/{id}', [StrukturOrgController::class, 'updateEmployee']);
    Route::delete('/orgchart/employee/delete/{id}', [StrukturOrgController::class, 'deleteEmployee']);
    Route::post('/orgchart/employee/change-dept', [StrukturOrgController::class, 'changeEmployeeDepartment'])->name('orgchart.change-dept');
    Route::get('/stoall', [StrukturOrgController::class, 'stoall'])->name('stoall');
    Route::get('/orgchartall/json', [StrukturOrgController::class, 'jsonOrgall'])->name('orgchartall.json');
    Route::get('/orgchart/by-dept/{deptname}', [StrukturOrgController::class, 'jsonOrgByDept'])->name('orgchart.by-dept');
    Route::get('/orgchart/show/{sto}', [StrukturOrgController::class, 'jsonOrgShow'])->name('orgchartShow.json');
    Route::get('/orgchart/job-profile/{id}', [StrukturOrgController::class, 'getJobProfile']);
    Route::delete('/orgchart/job-profile/{id}', [StrukturOrgController::class, 'deleteJobProfile']);
    Route::post('/orgchart/change-parent', [StrukturOrgController::class, 'changeParent'])->name('orgchart.change-parent');
    Route::get('/departement/detail/{id}', [StrukturOrgController::class, 'getDepartmentDetail']);
    Route::get('/orgchart/fullscreen/{sto}', [StrukturOrgController::class, 'fullscreen'])->name('orgchart.fullscreen');

    Route::get('/changestos', [ChangeStoController::class, 'index'])->name('changestos');
    Route::get('/changestos/json', [ChangeStoController::class, 'json'])->name('changestos.json');
    Route::get('/createchangestos', [ChangeStoController::class, 'createChangesto']);
    Route::post('/changestos', [ChangeStoController::class, 'storeChangesto'])->name('changestos.store');
    Route::get('/showchangestos/{hash}', [ChangeStoController::class, 'showChangesto']);
    Route::get('/changesto/{id}/comments', [ChangeStoController::class, 'fetchComments']);
    Route::post('/changesto/{id}/comments', [ChangeStoController::class, 'storeComment']);
    Route::post('/changesto/{id}/approve', [ChangeStoController::class, 'approveChangesto']);
    Route::post('/changesto/{id}/reject', [ChangeStoController::class, 'rejectChangesto']);
    Route::post('/changesto/{id}/revise', [ChangeStoController::class, 'reviseChangesto']);
    Route::get('/editchangestos/{hash}', [ChangeStoController::class, 'editChangesto']);
    Route::put('/changestos/{id}', [ChangeStoController::class, 'updateChangesto'])->name('changestos.update');
    Route::put('/changestos/remove-attachment/{id}', [ChangeStoController::class, 'removeAttachment']);
    Route::get('/changesto/{id}/check-approval/{action}', [ChangeStoController::class, 'checkApproval']);

    // Route::get('/changestos', [ChangeStoController::class, 'index'])->name('changestos');
    // Route::get('/changestos/json', [ChangeStoController::class, 'json'])->name('changestos.json');
    // Route::get('/createchangestos', [ChangeStoController::class, 'createChangesto']);
    // Route::post('/changestos', [ChangeStoController::class, 'storeChangesto'])->name('changestos.store');
    // Route::get('/showchangestos/{id}', [ChangeStoController::class, 'showChangesto']);
    // Route::get('/changesto/{id}/comments', [ChangeStoController::class, 'fetchComments']);
    // Route::post('/changesto/{id}/comments', [ChangeStoController::class, 'storeComment']);
    // Route::post('/changesto/{id}/approve', [ChangeStoController::class, 'approveChangesto']);
    // Route::post('/changesto/{id}/reject', [ChangeStoController::class, 'rejectChangesto']);
    // Route::post('/changesto/{id}/revise', [ChangeStoController::class, 'reviseChangesto']);
    // Route::get('/editchangestos/{id}', [ChangeStoController::class, 'editChangesto']);
    // Route::put('/changestos/{id}', [ChangeStoController::class, 'updateChangesto'])->name('changestos.update');
    // Route::put('/changestos/remove-attachment/{id}', [ChangeStoController::class, 'removeAttachment']);
    // Route::get('/changesto/{id}/check-approval/{action}', [ChangeStoController::class, 'checkApproval']);

    // Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets');
    // Route::get('/budgets/json', [BudgetController::class, 'json'])->name('budgets.json');
    // Route::get('/createbudgets', [BudgetController::class, 'createBudget'])->name('budget.create');
    // Route::post('/budgets', [BudgetController::class, 'storeBudget'])->name('budgets.store');
    // Route::get('/showbudgets/{hash}', [BudgetController::class, 'showBudget']);
    // Route::post('/budget/{id}/approve', [BudgetController::class, 'approveBudget']);
    // Route::post('/budget/{id}/reject', [BudgetController::class, 'rejectBudget']);
    // Route::post('/budget/{id}/revise', [BudgetController::class, 'reviseBudget']);
    // Route::get('/editbudgets/{hash}', [BudgetController::class, 'editBudget'])->name('budget.edit');
    // Route::put('/budgets/{id}', [BudgetController::class, 'updateBudget'])->name('budgets.update');
    // Route::put('/budgets/remove-attachment/{id}', [BudgetController::class, 'removeAttachment']);
    // Route::get('/budget/{id}/check-approval/{action}', [BudgetController::class, 'checkApproval']);
    // Route::get('/get-business-units/{cpny_id}', [BudgetController::class, 'getBusinessUnits']);
    // Route::get('/pdf_budgets/{hash}', [BudgetController::class, 'printBudget']);
    // Route::post('/budgets/import', [BudgetController::class, 'import'])->name('budgets.import');
    // Route::post('/budgets/{budget}/import', [BudgetController::class, 'import'])->name('budgets.import.edit');

    Route::middleware('access:BUDGET,VIEW')->group(function () {
        Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets');
        Route::get('/budgets/json', [BudgetController::class, 'json'])->name('budgets.json');
        Route::get('/showbudgets/{hash}', [BudgetController::class, 'showBudget']);
        Route::get('/pdf_budgets/{hash}', [BudgetController::class, 'printBudget']);
        Route::get('/get-business-units/{cpny_id}', [BudgetController::class, 'getBusinessUnits']);
    });

    Route::middleware('access:BUDGETMONITOR,VIEW')->group(function () {
        Route::get('/budgetmonitor', [BudgetMonitorController::class, 'index'])->name('budgetmonitor');
        Route::get('/budgetmonitor/options/companies', [BudgetMonitorController::class, 'companies'])->name('budgetmonitor.options.companies');
        Route::get('/budgetmonitor/options/business-units', [BudgetMonitorController::class, 'businessUnits'])->name('budgetmonitor.options.businessUnits');
        Route::get('/budgetmonitor/options/departments', [BudgetMonitorController::class, 'departments'])->name('budgetmonitor.options.departments');
        Route::get('/budgetmonitor/master.json', [BudgetMonitorController::class, 'masterJson'])->name('budgetmonitor.master.json');
        Route::get('/budgetmonitor/trx.json', [BudgetMonitorController::class, 'trxJson'])->name('budgetmonitor.trx.json');
        Route::get('/budgetmonitor/document/{refnbr}', [BudgetMonitorController::class, 'openDocument'])->name('budgetmonitor.document');
    });

    Route::middleware('access:BUDGET,CREATE')->group(function () {
        Route::get('/createbudgets', [BudgetController::class, 'createBudget'])->name('budget.create');
        Route::post('/budgets', [BudgetController::class, 'storeBudget'])->name('budgets.store');
        Route::post('/budgets/import', [BudgetController::class, 'import'])->name('budgets.import');
    });

    Route::middleware('access:BUDGET,EDIT')->group(function () {
        Route::get('/editbudgets/{hash}', [BudgetController::class, 'editBudget'])->name('budget.edit');
        Route::put('/budgets/{id}', [BudgetController::class, 'updateBudget'])->name('budgets.update');
        Route::put('/budgets/remove-attachment/{id}', [BudgetController::class, 'removeAttachment']);
        Route::post('/budget/{id}/approve', [BudgetController::class, 'approveBudget']);
        Route::post('/budget/{id}/reject', [BudgetController::class, 'rejectBudget']);
        Route::post('/budget/{id}/revise', [BudgetController::class, 'reviseBudget']);
        Route::post('/budgets/{budget}/import', [BudgetController::class, 'import'])->name('budgets.import.edit');
    });

    Route::middleware('access:POMAP,VIEW')->group(function () {
        Route::get('/mapping-po-erp', [MappingPoERPController::class, 'index'])->name('mapping_po_erp.index');
        Route::get('/mapping-po-erp/json', [MappingPoERPController::class, 'json'])->name('mapping_po_erp.json');
        Route::get('/mapping-po-erp/integration-types', [MappingPoERPController::class, 'integrationTypes'])->name('mapping_po_erp.integration-types');
        Route::get('/mapping-po-erp/{id}', [MappingPoERPController::class, 'showMapping'])->name('mapping_po_erp.show');
    });

    Route::middleware('access:POMAP,EDIT')->group(function () {
        Route::put('/mapping-po-erp/{id}', [MappingPoERPController::class, 'updateMapping'])->name('mapping_po_erp.update');
    });

    Route::middleware('access:ISSUEMAP,VIEW')->group(function () {
        Route::get('/mapping-issue-erp', [MappingIssueERPController::class, 'index'])->name('mapping_issue_erp.index');
        Route::get('/mapping-issue-erp/json', [MappingIssueERPController::class, 'json'])->name('mapping_issue_erp.json');
        Route::get('/mapping-issue-erp/integration-types', [MappingIssueERPController::class, 'integrationTypes'])->name('mapping_issue_erp.integration-types');
        Route::get('/mapping-issue-erp/{id}', [MappingIssueERPController::class, 'showMapping'])->whereNumber('id')->name('mapping_issue_erp.show');
    });

    Route::middleware('access:ISSUEMAP,EDIT')->group(function () {
        Route::put('/mapping-issue-erp/{id}', [MappingIssueERPController::class, 'updateMapping'])->whereNumber('id')->name('mapping_issue_erp.update');
    });

    // 👀 VIEW SPPB
    Route::middleware('access:SPPB,VIEW')->group(function () {
        Route::get('/sppbs', [SppbController::class, 'index'])->name('sppbs');
        Route::get('/sppbs/json', [SppbController::class, 'json'])->name('sppbs.json');

        Route::get('/showsppbs/{hash}', [SppbController::class, 'showSppb']);
        // Route::get('/sppbs/{id}/tracking', [SppbController::class, 'tracking'])->name('sppbs.tracking');
        Route::get('/sppbs/{id}/tracking-detail', [SppbController::class, 'trackingDetail']);
        Route::get('/sppbs/{id}/tracking-detail/item', [SppbController::class, 'trackingDetailItem']);

        Route::get('/pdf_sppbs/{hash}', [SppbController::class, 'printSppb']);
        Route::get('/sppb/export/{id}', [SppbController::class, 'exportDetail'])
            ->name('sppb.export');
    });

    // ✍️ CREATE SPPB
    Route::middleware('access:SPPB,CREATE')->group(function () {
        Route::get('/createsppbs', [SppbController::class, 'createSppb']);
        Route::post('/sppbs', [SppbController::class, 'storeSppb'])->name('sppbs.store');
    });

    // ✏️ EDIT / APPROVAL SPPB
    Route::middleware('access:SPPB,EDIT')->group(function () {
        Route::get('/editsppbs/{hash}', [SppbController::class, 'editSppb']);
        Route::put('/sppbs/{id}', [SppbController::class, 'updateSppb'])->name('sppbs.update');
        Route::put('/sppbs/remove-attachment/{id}', [SppbController::class, 'removeAttachment']);

        Route::post('/sppb/{id}/approve', [SppbController::class, 'approveSppb']);
        Route::post('/sppb/{id}/reject', [SppbController::class, 'rejectSppb']);
        Route::post('/sppb/{id}/revise', [SppbController::class, 'reviseSppb']);
        Route::put('/sppbs/{hash}/cancel', [SppbController::class, 'cancelSppb'])->name('sppbs.cancel');
    });

    Route::middleware('access:SPPJ,VIEW')->group(function () {
        Route::get('/sppjs', [SppjController::class, 'index'])->name('sppjs');
        Route::get('/sppjs/json', [SppjController::class, 'json'])->name('sppjs.json');
        Route::get('/showsppjs/{hash}', [SppjController::class, 'showSppj']);
        // Route::get('/sppjs/{id}/tracking', [SppjController::class, 'tracking'])->name('sppjs.tracking');
        Route::get('/sppjs/{hash}/tracking-detail', [SppjController::class, 'trackingDetail']);
        Route::get('/sppjs/{hash}/tracking-detail/item', [SppjController::class, 'trackingDetailItem']);
        Route::get('/pdf_sppjs/{hash}', [SppjController::class, 'printSppj']);
        // BQ (Bill of Quantity) VIEW
        Route::get('/showbqsppjs/{hash}', [SppjController::class, 'showBQ']);
        Route::get('/pdf_bq_pj/{hash}', [SppjController::class, 'printBQ']);

        Route::get('/createbqkontrak/{sppjId}/categories', [SppjController::class, 'categoriesBqKontrak'])->name('bqkontrak.categories');
        Route::get('/showbqkontrak/{hash}', [SppjController::class, 'showBqKontrak'])->name('bqkontrak.show');
        Route::get('/sppj/export/{id}', [SppjController::class, 'exportDetail'])
            ->name('sppj.export');
    });

    Route::middleware('access:SPPJ,CREATE')->group(function () {
        Route::get('/createsppjs', [SppjController::class, 'createSppj']);
        Route::post('/sppjs', [SppjController::class, 'storeSppj'])->name('sppjs.store');
        // BQ CREATE
        Route::get('/createbqsppj/{id}', [SppjController::class, 'createBQ'])->name('bqsppj.create');
        Route::post('/bqsppj', [SppjController::class, 'storeBQ'])->name('bqsppj.store');
        Route::post('/bqsppj/import', [SppjController::class, 'importCreate'])->name('bqsppj.import');

        Route::get('/createbqkontrak/{sppjId}', [SppjController::class, 'createBqKontrak'])->name('bqkontrak.create');
        Route::post('/createbqkontrak/{sppjId}/pick-category', [SppjController::class, 'pickCategoryBqKontrak'])->name('bqkontrak.pickCategory');
        Route::post('/createbqkontrak/{sppjId}/save', [SppjController::class, 'saveBqKontrak'])->name('bqkontrak.save');
    });

    Route::middleware('access:SPPJ,EDIT')->group(function () {
        Route::get('/editsppjs/{hash}', [SppjController::class, 'editSppj']);
        Route::put('/sppjs/{id}', [SppjController::class, 'updateSppj'])->name('sppjs.update');
        Route::put('/sppjs/remove-attachment/{id}', [SppjController::class, 'removeAttachment']);
        Route::post('/sppjs/{hash}/attachments/{attachmentId}/replace', [SppjController::class, 'replaceMandatoryAttachment'])->name('sppjs.attachments.replace');
        // approval actions
        Route::post('/sppj/{id}/approve', [SppjController::class, 'approveSppj']);
        Route::post('/sppj/{id}/reject', [SppjController::class, 'rejectSppj']);
        Route::post('/sppj/{id}/revise', [SppjController::class, 'reviseSppj']);
        // BQ (Bill of Quantity) EDIT
        Route::get('/editbqsppjs/{id}', [SppjController::class, 'editBQ'])->name('bqsppj.edit');
        Route::put('/bqsppj/{id}', [SppjController::class, 'updateBQ'])->name('bqsppj.update');
        Route::put('/bqs/remove-attachment/{id}', [SppjController::class, 'removeAttachment']);
        // BQ import (action edit)
        Route::post('/bqsppj/{bq}/import', [SppjController::class, 'importEdit'])->name('bqsppj.import.edit');
        Route::put('/sppjs/{hash}/cancel', [SppjController::class, 'cancelSppj'])->name('sppjs.cancel');

        Route::get('/editbqkontrak/{eid}', [SppjController::class, 'editBqKontrak'])->name('bqkontrak.edit');
        Route::put('/bqkontrak/{eid}', [SppjController::class, 'updateBqKontrak'])->name('bqkontrak.update');

        Route::get('/bqkontrak/{eid}/categories', [SppjController::class, 'listKontrakCategories'])->name('bqkontrak.list_categories');
        Route::post('/bqkontrak/{eid}/pick-category', [SppjController::class, 'pickKontrakCategory'])->name('bqkontrak.pick_category');
    });

    Route::middleware('access:SPPK,VIEW')->group(function () {
        Route::get('/sppks', [SppkController::class, 'index'])->name('sppks');
        Route::get('/sppks/json', [SppkController::class, 'json'])->name('sppks.json');
        Route::get('/showsppks/{hash}', [SppkController::class, 'showSppk']);
        // Route::get('/sppks/{id}/tracking', [SppkController::class, 'tracking'])->name('sppks.tracking');
        Route::get('/sppks/{hash}/tracking-detail', [SppkController::class, 'trackingDetail'])->name('sppks.trackingDetail');
        Route::get('/sppks/{hash}/tracking-detail/item', [SppkController::class, 'trackingDetailItem'])->name('sppks.trackingDetailItem');
        Route::get('/pdf_sppks/{hash}', [SppkController::class, 'printSppk']);
        Route::get('/sppk/export/{id}', [SppkController::class, 'exportDetail'])
            ->name('sppk.export');
    });

    Route::middleware('access:SPPK,CREATE')->group(function () {
        Route::get('/createsppks', [SppkController::class, 'createSppk']);
        Route::post('/sppks', [SppkController::class, 'storeSppk'])->name('sppks.store');
    });

    Route::middleware('access:SPPK,EDIT')->group(function () {
        Route::get('/editsppks/{hash}', [SppkController::class, 'editSppk']);
        Route::put('/sppks/{id}', [SppkController::class, 'updateSppk'])->name('sppks.update');
        Route::put('/sppks/remove-attachment/{id}', [SppkController::class, 'removeAttachment']);
        Route::post('/sppk/{id}/approve', [SppkController::class, 'approveSppk']);
        Route::post('/sppk/{id}/reject', [SppkController::class, 'rejectSppk']);
        Route::post('/sppk/{id}/revise', [SppkController::class, 'reviseSppk']);
        Route::put('/sppks/{hash}/cancel', [SppkController::class, 'cancelSppk'])->name('sppks.cancel');
    });

    Route::middleware('access:SPPT,VIEW')->group(function () {
        Route::get('/sppts', [SpptController::class, 'index'])->name('sppts');
        Route::get('/sppts/json', [SpptController::class, 'json'])->name('sppts.json');
        Route::get('/showsppts/{hash}', [SpptController::class, 'showSppt']);
        // Route::get('/sppts/{id}/tracking', [SpptController::class, 'tracking'])->name('sppts.tracking');
        Route::get('/sppts/{hash}/tracking-detail', [SpptController::class, 'trackingDetail'])->name('sppts.trackingDetail');
        Route::get('/sppts/{hash}/tracking-detail/item', [SpptController::class, 'trackingDetailItem'])->name('sppts.trackingDetailItem');
        Route::get('/pdf_sppts/{hash}', [SpptController::class, 'printSppt']);
        // BQ VIEW
        Route::get('/showbqsppts/{hash}', [SpptController::class, 'showBQ']);
        Route::get('/pdf_bq_pt/{hash}', [SpptController::class, 'printBQ']);
        Route::get('/sppt/export/{id}', [SpptController::class, 'exportDetail'])
            ->name('sppt.export');
    });

    Route::middleware('access:SPPT,CREATE')->group(function () {
        Route::get('/createsppts', [SpptController::class, 'createSppt']);
        Route::post('/sppts', [SpptController::class, 'storeSppt'])->name('sppts.store');
        // BQ CREATE
        Route::get('/createbqsppt/{id}', [SpptController::class, 'createBQ'])->name('bqsppt.create');
        Route::post('/bqsppt', [SpptController::class, 'storeBQ'])->name('bqsppt.store');
        Route::post('/bqsppt/import', [SpptController::class, 'importCreate'])->name('bqsppt.import');
    });

    Route::middleware('access:SPPT,EDIT')->group(function () {
        Route::get('/editsppts/{hash}', [SpptController::class, 'editSppt']);
        Route::put('/sppts/{id}', [SpptController::class, 'updateSppt'])->name('sppts.update');
        Route::put('/sppts/remove-attachment/{id}', [SpptController::class, 'removeAttachment']);
        // Approvals
        Route::post('/sppt/{id}/approve', [SpptController::class, 'approveSppt']);
        Route::post('/sppt/{id}/reject', [SpptController::class, 'rejectSppt']);
        Route::post('/sppt/{id}/revise', [SpptController::class, 'reviseSppt']);
        // BQ EDIT
        Route::get('/editbqsppts/{id}', [SpptController::class, 'editBQ'])->name('bqsppt.edit');
        Route::put('/bqsppt/{id}', [SpptController::class, 'updateBQ'])->name('bqsppt.update');
        Route::put('/bqs/remove-attachment/{id}', [SpptController::class, 'removeAttachment']);
        // BQ Import (edit)
        Route::post('/bqsppt/{bq}/import', [SpptController::class, 'importEdit'])->name('bqsppt.import.edit');
        Route::put('/sppts/{hash}/cancel', [SpptController::class, 'cancelSppt'])->name('sppts.cancel');
    });

    Route::middleware('access:ASSIGN,VIEW')->group(function () {
        Route::get('/assignlist', [AssignListController::class, 'AssignList'])->name('assignlist');
        Route::get('/assignlist/json', [AssignListController::class, 'AssignListJson'])->name('assignlist.json');
        Route::get('/assignlist/users', [AssignListController::class, 'AssignListUsers'])->name('assignlist.users');

        Route::get('/canvass/transferjobs/json', [AssignListController::class, 'TransferJobsJson'])->name('transferjobs.json');
    });

    Route::middleware('access:ASSIGN,EDIT')->group(function () {
        Route::post('/assignlist/assign', [AssignListController::class, 'AssignPurchasing'])->name('assignlist.assign');
        Route::post('/canvass/transferjobs/update', [AssignListController::class, 'TransferJobsUpdate'])->name('transferjobs.update');
    });

    Route::middleware('access:CSJOBS,VIEW')->group(function () {
        Route::get('/csjobs', [CsJobController::class, 'CsJobs'])->name('csjobs');
        Route::get('/csjobs/mine/json', [CsJobController::class, 'CsJobsMineJson'])->name('csjobs.mine.json');
        Route::get('/csjobs/all/json', [CsJobController::class, 'CsJobsAllJson'])->name('csjobs.all.json');
        Route::get('/csjobs/revision/json', [CsJobController::class, 'CsJobsRevisionJson'])->name('csjobs.revision.json');
        Route::get('/csjobs/sppbjkt-progress/json', [CsJobController::class, 'SppbjktOnProgressJson'])->name('csjobs.sppbjkt.progress.json');
        Route::get('/csjobs/completed/json', [CsJobController::class, 'CsJobsCompletedJson'])->name('csjobs.completed.json');
        Route::get('/csjobs/counts', [CsJobController::class, 'CsJobsCounts'])->name('csjobs.counts');
        Route::get('/csjobs/entry.json', [CsJobController::class, 'CsJobsEntryJson'])->name('csjobs.entry.json');
        Route::get('/csjobs/dataset-counts', [CsJobController::class, 'CsJobsDatasetCounts'])->name('csjobs.dataset.counts');
    });

    Route::middleware('access:CSJOBS,EDIT')->group(function () {
        Route::put('/csjobs/remove-attachment/{id}', [CsJobController::class, 'removeAttachment']);
        Route::post('/csjobs/complete/{doc}/{eid}', [CsJobController::class, 'CompleteRemainingOpen'])
            ->name('csjobs.complete');
        // CREATE CS (CANVASS SHEET)
        Route::get('/createcs/{doc}/{hash}', [CanvassController::class, 'createCS'])
            ->where([
                'doc' => 'SPPB|SPPJ|SPPK|SPPT|PO',
                'hash' => '[A-Za-z0-9]+',
            ])
            ->name('canvass.createcs');

        Route::get('/createcsrev/{doc}/{hash}', [CanvassController::class, 'createCSReuse'])
            ->where([
                'doc' => 'PO',
                'hash' => '[A-Za-z0-9]+',
            ])
            ->name('canvass.createcsreuse');

        // SAVE / STORE CANVASS SHEET
        Route::post('/csstore', [CanvassController::class, 'storeCS'])->name('cs.store');
        Route::post('/cssave', [CanvassController::class, 'saveCS'])->name('cs.save');
        Route::get('/editcs/{eid}', [CanvassController::class, 'editCS'])->name('csjobs.edit');
        Route::put('/csjobs/{csid}', [CanvassController::class, 'updateCS'])->name('csjobs.update');

        Route::get('/bqcs/create-from-cs/{hash}', [BQCSController::class, 'createFromCS'])->name('bqcs.createFromCS');
        Route::post('/bqcs', [BQCSController::class, 'storeBQCS'])->name('bqcs.store');
        Route::get('/bqcs/edit/{hash}', [BQCSController::class, 'editBQCS'])->name('bqcs.edit');
        Route::put('bqcs/update/{hash}', [BQCSController::class, 'updateBQCS'])->name('bqcs.update');
        Route::get('/bqcs/{hash}/download-template', [BQCSController::class, 'downloadBqCsTemplate'])->name('bqcs.downloadTemplate');
        Route::post('/bqcs/{hash}/import-template', [BQCSController::class, 'importBqCsTemplate'])->name('bqcs.importTemplate');
        Route::get('/bqcs/{hash}/download-edit-template', [BQCSController::class, 'downloadBqCsEditTemplate'])->name('bqcs.downloadEditTemplate');
        Route::post('/bqcs/{hash}/import-edit-template', [BQCSController::class, 'importBqCsEditTemplate'])->name('bqcs.importEditTemplate');

        Route::post('/cs/check-qty', [CsJobController::class, 'checkQtyBeforeSubmit'])->name('cs.check-qty');
        Route::put('/csjobs/{csid}/cancel', [CsJobController::class, 'cancelCS'])->name('csjobs.cancel');
        Route::post('/csjobs/revise', [CsJobController::class, 'reviseSPPBJKT'])->name('csjobs.revise');
    });

    Route::middleware('access:CSLIST,VIEW')->group(function () {
        Route::get('/cslist', [CsListController::class, 'index'])->name('cslist');
        Route::get('/cslist/json', [CsListController::class, 'json'])->name('cslist.json');
        Route::get('/pdf_cs/{hash}', [CanvassController::class, 'printCS']);
        Route::get('/export_cs/{hash}', [CanvassController::class, 'exportDetail'])->name('cs.export');
        Route::get('/showcs/{hash}', [CanvassController::class, 'showCS']);
        Route::get('/showbqcs/{hash}', [BQCSController::class, 'showBQCS'])->name('bqcs.show');
        Route::get('/cs/lastprice/history', [CanvassController::class, 'getLastPriceHistory'])->name('cs.lastprice.history');
        Route::get('/cs/lastprice/history.entry', [CanvassController::class, 'getLastPriceHistoryEntry'])->name('cs.lastprice.history.entry');
        // Route::get('/pdf_bqcs/{hash}', [BQCSController::class, 'printBQCS']);
        Route::get('/pdf_bqcs/{hash}/{idx}', [BQCSController::class, 'printBQCSVend'])->whereNumber('idx')->name('bqcs.print.vendor');
    });

    Route::middleware('access:CSLIST,EDIT')->group(function () {
        Route::post('/cs/{id}/approve', [CanvassController::class, 'approveCS']);
        Route::post('/cs/{id}/reject', [CanvassController::class, 'rejectCS']);
        Route::post('/cs/{id}/revise', [CanvassController::class, 'reviseCS']);
    });

    Route::middleware('access:LASTORDER,VIEW')->group(function () {
        Route::get('/purchasing/last-order', [LastOrderController::class, 'index'])->name('lastorder');
        Route::get('/purchasing/last-order/inventory/json', [LastOrderController::class, 'inventoryJson'])->name('lastorder.inventory.json');
        Route::get('/purchasing/last-order/bq/json', [LastOrderController::class, 'bqJson'])->name('lastorder.bq.json');
    });

    Route::middleware('access:POLIST,VIEW')->group(function () {
        // PO LIST
        Route::get('/polist', [PoListController::class, 'index'])->name('polist');
        Route::get('/polist/json', [PoListController::class, 'json'])->name('polist.json');
        // VIEW PO
        Route::get('/showpo/{hash}', [PoController::class, 'showPo']);
        Route::get('/pdf_po/{hash}', [PoController::class, 'printPO']);
        Route::get('/pdf_spk_bq/{hash}', [PoController::class, 'printSpkBq']);

        // VIEW EMAIL PREVIEW
        Route::get('/po/{hash}/view-email', [PoController::class, 'viewEmailPO'])->name('po.viewemail');
    });

    Route::middleware('access:POLIST,EDIT')->group(function () {
        // ACTIONS
        Route::post('/po/{poid}/submit', [PoController::class, 'submitPO'])->name('po.submit');
        Route::post('/po/{poid}/cancel-reuse', [PoController::class, 'ReusePO'])->name('po.cancel_reuse');
        Route::post('/po/{poid}/cancel', [PoController::class, 'cancelPO'])->name('po.cancel');
        // SEND EMAIL
        Route::post('/po/{ponbr}/email/send', [PoController::class, 'sendNowPO'])->name('po.email.send');
        Route::post('/po/{ponbr}/complete-partial', [PoController::class, 'completePartial'])->name('po.complete-partial');
    });

    Route::middleware('access:RECEIPTLIST,VIEW')->group(function () {
        // List & JSON
        Route::get('/receiptlist', [ReceiptListController::class, 'index'])->name('receiptlist');
        Route::get('/receiptlist/json', [ReceiptListController::class, 'json'])->name('receiptlist.json');
        // Detail & Print
        Route::get('/showreceipt/{hash}', [ReceiptController::class, 'showReceipt']);
        Route::get('/receipts/print/{hash}', [ReceiptController::class, 'printReceipt'])->name('receipts.print');
        Route::get('/receipt/export/{id}', [ReceiptController::class, 'export'])
            ->name('receipt.export');
        // Lookup sites / warehouse
    });

    Route::middleware('access:RECEIPTLIST,CREATE')->group(function () {
        // Create Receipt
        Route::get('/receipt/create', [ReceiptController::class, 'createReceipt'])->name('receipt.create');
        Route::post('/receipts', [ReceiptController::class, 'storeReceipt'])->name('receipt.store');
        // Create Return
        Route::get('/receipt-return/create', [ReceiptController::class, 'createReturn'])->name('receipt.return.create');
        Route::post('/receipt-return', [ReceiptController::class, 'storeReturn'])->name('receipt.return.store');
    });

    Route::middleware('access:RECEIPTLIST,EDIT')->group(function () {
        // Edit Receipt
        Route::get('/editreceipts/{hash}', [ReceiptController::class, 'editReceipt'])->name('receipt.edit');
        Route::put('/editreceipts/{hash}', [ReceiptController::class, 'updateReceipt'])->name('receipt.update');
        // Approval actions
        Route::post('/receipt/{id}/approve', [ReceiptController::class, 'approveReceipt']);
        Route::post('/receipt/{id}/reject', [ReceiptController::class, 'rejectReceipt']);
        Route::post('/receipt/{id}/revise', [ReceiptController::class, 'reviseReceipt']);

        Route::get('/receipt/{receiptnbr}/validate-approve', [ReceiptController::class, 'validateApprove'])->name('receipt.validate-approve');
    });

    Route::middleware('access:WOLIST,VIEW')->group(function () {
        // WO List
        Route::get('/wos', [WoController::class, 'index'])->name('wos');
        Route::get('/wos/json', [WoController::class, 'json'])->name('wos.json');
        Route::get('/wos/tenant-jobs', [App\Http\Controllers\TenantSupportComplaintController::class, 'transferredJson'])->name('wos.tenantjobs');
        // View WO Detail
        Route::get('/showwos/{hash}', [WoController::class, 'showWo']);
        Route::get('/wos/{id}/tracking', [WoController::class, 'tracking'])->name('wos.tracking');
        Route::get('/pdf_wos/{hash}', [WoController::class, 'printWo'])->name('wos.print');
    });

    Route::middleware('access:WOLIST,CREATE')->group(function () {
        // Create WO
        Route::get('/createwos', [WoController::class, 'createWo']);
        Route::post('/wos', [WoController::class, 'storeWo'])->name('wos.store');
    });

    Route::middleware('access:WOLIST,EDIT')->group(function () {
        // Edit WO
        Route::get('/editwos/{hash}', [WoController::class, 'editWo']);
        Route::put('/wos/{id}', [WoController::class, 'updateWo'])->name('wos.update');
        // Approval Actions
        Route::post('/wo/{id}/approve', [WoController::class, 'approveWo']);
        Route::post('/wo/{id}/reject', [WoController::class, 'rejectWo']);
        Route::post('/wo/{id}/revise', [WoController::class, 'reviseWo']);
        // WO Job Actions (affects process)
        Route::post('/wo/{woid}/process', [WoController::class, 'processWo'])->name('wo.process');
    });

    Route::middleware('access:WOJOBS,VIEW')->group(function () {
        // Job Monitoring (READ ONLY)
        Route::get('/wojobs', [WoController::class, 'woJobs'])->name('wojobs');
        Route::get('/wos/jsonJobs', [WoController::class, 'jsonJobs'])->name('wos.jsonJobs');
        Route::get('/wo-business-units', [WoController::class, 'businessUnits']);
    });

    Route::middleware('access:WOJOBS,EDIT')->group(function () {
        Route::post('/wo/{woid}/job-status', [WoController::class, 'updateJobStatus'])->name('wo.jobstatus');
    });

    Route::middleware('access:SPBLIST,VIEW')->group(function () {
        Route::get('/spbs', [SpbController::class, 'index'])->name('spbs');
        Route::get('/spbs/json', [SpbController::class, 'json'])->name('spbs.json');
        Route::get('/spbs/track-json', [SpbController::class, 'trackJson'])->name('spbs.trackJson');
        Route::get('/showspbs/{hash}', [SpbController::class, 'showSpb']);
        Route::get('/spbs/{id}/tracking', [SpbController::class, 'tracking'])->name('spbs.tracking');
        Route::get('/pdf_spbs/{hash}', [SpbController::class, 'printSpb']);
        Route::get('/spb/export/{id}', [SpbController::class, 'exportDetail'])
            ->name('spb.export');
    });

    Route::middleware('access:SPBLIST,CREATE')->group(function () {
        Route::get('/createspbs', [SpbController::class, 'createSpb']);
        Route::post('/spbs', [SpbController::class, 'storeSpb'])->name('spbs.store');
    });

    Route::middleware('access:SPBLIST,EDIT')->group(function () {
        Route::get('/editspbs/{hash}', [SpbController::class, 'editSpb']);
        Route::put('/spbs/{id}', [SpbController::class, 'updateSpb'])->name('spbs.update');
        Route::post('/spb/{id}/approve', [SpbController::class, 'approveSpb']);
        Route::post('/spb/{id}/reject', [SpbController::class, 'rejectSpb']);
        Route::post('/spb/{id}/revise', [SpbController::class, 'reviseSpb']);
        Route::put('/spbs/{hash}/cancel', [SpbController::class, 'cancelSpb'])->name('spbs.cancel');
    });

    Route::middleware('access:SPBJOBS,VIEW')->group(function () {
        Route::get('/spbjobs', [SpbJobsController::class, 'index'])->name('spbjobs');
        Route::get('/spbjobs/json', [SpbJobsController::class, 'json'])->name('spbjobs.json');
    });

    Route::middleware('access:SPBJOBS,CREATE')->group(function () {
        // Create Issue
        Route::get('/issue/create', [SpbJobsController::class, 'createIssue'])->name('issue.create');
        // Create SPPB from SPB Job
        Route::post('/issue/{spbid}/complete-remaining', [SpbJobsController::class, 'completeRemainingQty'])->name('issue.complete-remaining');
        Route::get('/sppb/create', [SpbJobsController::class, 'createSPPB'])->name('sppb.create');
        Route::post('/sppb', [SpbJobsController::class, 'storeSPPB'])->name('sppb.store');
    });

    Route::middleware('access:ISSUELIST,VIEW')->group(function () {
        // List
        Route::get('/issuelist', [IssueListController::class, 'index'])->name('issuelist');
        Route::get('/issuelist/json', [IssueListController::class, 'json'])->name('issuelist.json');
        // Detail
        Route::get('/showissue/{hash}', [IssueController::class, 'showIssue']);
        // Printing
        Route::get('/issue/print/{hash}', [IssueController::class, 'printIssue'])->name('issues.print');
        Route::get('/pdf_issues/{hash}', [IssueController::class, 'printIssue']);
    });

    Route::middleware('access:ISSUELIST,CREATE')->group(function () {
        // Create Issue
        Route::post('/issues', [IssueController::class, 'storeIssue'])->name('issue.store');
        // Create Issue Return
        Route::get('/issue-return/create', [IssueController::class, 'createReturn'])->name('issue.return.create');
        Route::post('/issue-return', [IssueController::class, 'storeReturn'])->name('issue.return.store');
    });

    Route::middleware('access:ISSUELIST,EDIT')->group(function () {
        // Edit Issue
        Route::get('/editissues/{hash}', [IssueController::class, 'editIssue'])->name('issue.edit');
        Route::put('/issues/{hash}', [IssueController::class, 'updateIssue'])->name('issue.update');
        // Approval Actions
        Route::post('/issue/{id}/approve', [IssueController::class, 'approveIssue']);
        Route::post('/issue/{id}/reject', [IssueController::class, 'rejectIssue']);
        Route::post('/issue/{id}/revise', [IssueController::class, 'reviseIssue']);
    });

    Route::middleware('access:IMBUDGET,VIEW')->group(function () {
        Route::get('/imbudgets', [IMBudgetController::class, 'index'])->name('imbudgets');
        Route::get('/imbudgets/json', [IMBudgetController::class, 'json'])->name('imbudgets.json');
        Route::get('/showimbudgets/{hash}', [IMBudgetController::class, 'showIMBudget']);
        // Comments (view only)
        Route::get('/imbudget/{id}/comments', [IMBudgetController::class, 'fetchComments']);
        Route::get('/imbudgets/{id}/tracking', [IMBudgetController::class, 'tracking'])->name('imbudgets.tracking');
        Route::get('/pdf_imbudgets/{hash}', [IMBudgetController::class, 'printIMBudget']);
        Route::get('/editimbudgets/{hash}', [IMBudgetController::class, 'editIMBudget']);
    });

    Route::middleware('access:IMBUDGET,CREATE')->group(function () {
        Route::get('/createimbudgets', [IMBudgetController::class, 'createIMBudget']);
        Route::post('/imbudgets', [IMBudgetController::class, 'storeIMBudget'])->name('imbudgets.store');
    });

    Route::middleware('access:IMBUDGET,EDIT')->group(function () {
        Route::put('/imbudgets/{id}', [IMBudgetController::class, 'updateIMBudget'])->name('imbudgets.update');

        // Comments (create)
        Route::post('/imbudget/{id}/comments', [IMBudgetController::class, 'storeComment']);

        // Approval actions
        Route::post('/imbudget/{id}/approve', [IMBudgetController::class, 'approveIMBudget']);
        Route::post('/imbudget/{id}/reject', [IMBudgetController::class, 'rejectIMBudget']);
        Route::post('/imbudget/{id}/revise', [IMBudgetController::class, 'reviseIMBudget']);
        Route::put('/imbudgets/{hash}/cancel', [IMBudgetController::class, 'cancelIMBudget'])->name('imbudgets.cancel');
    });

    Route::middleware('access:BASTLIST,VIEW')->group(function () {
        Route::get('/bastlist', [BastListController::class, 'index'])->name('bastlist');
        Route::get('/bastlist/json', [BastListController::class, 'json'])->name('bastlist.json');
        Route::get('/showbast/{hash}', [BastController::class, 'showBast']);
        // PDF
        Route::get('/pdf_bast/{hash}', [BastController::class, 'printBast'])->name('basts.print');
        Route::get('/pdf_bast_vendor/{hash}', [BastController::class, 'printBastVendor'])->name('basts.printvendor');
        // Ratings
        Route::get('/bast/{bastid}/ratings', [BastController::class, 'getBastRatings'])->name('bast.ratings');
    });

    Route::middleware('access:BASTLIST,CREATE')->group(function () {
        Route::get('/bast/create', [BastController::class, 'createBast'])->name('bast.create');
        Route::post('/bast', [BastController::class, 'storeBast'])->name('bast.store');
    });

    Route::middleware('access:BASTLIST,EDIT')->group(function () {
        Route::get('/editbasts/{hash}', [BastController::class, 'editBast'])->name('bast.edit');
        Route::put('/editbasts/{hash}', [BastController::class, 'updateBast'])->name('bast.update');

        // Approval Actions
        Route::post('/bast/{id}/approve', [BastController::class, 'approveBast']);
        Route::post('/bast/{id}/reject', [BastController::class, 'rejectBast']);
        Route::post('/bast/{id}/revise', [BastController::class, 'reviseBast']);
        Route::post('/bast/{hash}/cancel', [BastController::class, 'cancelBast'])->name('bast.cancel');
    });

    Route::middleware('access:RFCALIST,VIEW')->group(function () {
        Route::get('/rfcalist', [RfcaListController::class, 'index'])->name('rfcalist');
        Route::get('/rfcalist/json', [RfcaListController::class, 'json'])->name('rfcalist.json');
        // Detail
        Route::get('/showrfca/{hash}', [RfcaListController::class, 'showRfca']);
        // PDF
        Route::get('/pdf_rfca/{hash}', [RfcaListController::class, 'printRfca'])->name('rfca.print');
        Route::get('/po/matching-rfca/list', [RfcaListController::class, 'getMatchingRfcaList'])->name('po.matching-rfca.list');
        Route::post('/rfca/{hash}/matching-rfca/select', [RfcaListController::class, 'selectMatchingRfca'])->name('rfca.matching-rfca.select');
    });

    Route::middleware('access:RFCALIST,EDIT')->group(function () {
        Route::post('/rfca/{hash}/submit-type', [RfcaListController::class, 'submitType'])->name('rfca.submitType');
        Route::post('/rfca/{hash}/approve-step', [RfcaListController::class, 'approveStep'])->name('rfca.approveStep');
    });

    Route::middleware('access:CALRLIST,VIEW')->group(function () {
        Route::get('/calrlist', [CalrListController::class, 'index'])->name('calrlist');
        Route::get('/calrlist/json', [CalrListController::class, 'json'])->name('calrlist.json');
        Route::get('/showcalr/{hash}', [CalrController::class, 'showCalr']);
        Route::post('/showcalr/{hash}/attachments', [CalrController::class, 'uploadCalrAttachments'])
            ->name('calr.attachments.upload');
        // PDF (internal & vendor)
        Route::get('/pdf_calr/{hash}', [CalrController::class, 'printCalr'])->name('calrs.print');
        Route::get('/pdf_calr_vendor/{hash}', [CalrController::class, 'printCalrVendor'])->name('calrs.printvendor');
    });
    Route::middleware('access:CALRLIST,CREATE')->group(function () {
        Route::get('/calr/create', [CalrController::class, 'createCalr'])->name('calr.create');
        Route::post('/calr', [CalrController::class, 'storeCalr'])->name('calr.store');
    });

    Route::middleware('access:CALRLIST,EDIT')->group(function () {
        Route::get('/editcalrs/{hash}', [CalrController::class, 'editCalr'])->name('calr.edit');
        Route::put('/editcalrs/{hash}', [CalrController::class, 'updateCalr'])->name('calr.update');
        Route::post('/calr/{id}/approve', [CalrController::class, 'approveCalr']);
        Route::post('/calr/{id}/reject', [CalrController::class, 'rejectCalr']);
        Route::post('/calr/{id}/revise', [CalrController::class, 'reviseCalr']);
        Route::post('/calr/{hash}/cancel', [CalrController::class, 'cancelCalr'])->name('calr.cancel');
    });

    // 👀 VIEW ITEMREQ
    Route::middleware('access:ITEMREQ,VIEW')->group(function () {
        Route::get('/itemreq', [ItemRequestController::class, 'index'])->name('itemreq');
        Route::get('/itemreq/json', [ItemRequestController::class, 'json'])->name('itemreq.json');

        Route::get('/showitemreq/{hash}', [ItemRequestController::class, 'showItemReq']);
        Route::get('/itemreq/{id}/tracking', [ItemRequestController::class, 'tracking'])->name('itemreq.tracking');
        Route::get('/pdf_itemreq/{hash}', [ItemRequestController::class, 'printItemReq']);
    });

    // ✍️ CREATE ITEMREQ
    Route::middleware('access:ITEMREQ,CREATE')->group(function () {
        Route::get('/createitemreq', [ItemRequestController::class, 'createItemReq']);
        Route::post('/itemreq', [ItemRequestController::class, 'storeItemReq'])->name('itemreq.store');
    });

    // ✏️ EDIT / APPROVAL ITEMREQ
    Route::middleware('access:ITEMREQ,EDIT')->group(function () {
        Route::get('/edititemreq/{hash}', [ItemRequestController::class, 'editItemReq']);
        Route::put('/itemreq/{id}', [ItemRequestController::class, 'updateItemReq'])->name('itemreq.update');
        Route::put('/itemreq/remove-attachment/{id}', [ItemRequestController::class, 'removeAttachment']);

        Route::post('/itemreq/{id}/approve', [ItemRequestController::class, 'approveItemReq']);
        Route::post('/itemreq/{id}/reject', [ItemRequestController::class, 'rejectItemReq']);
        Route::post('/itemreq/{id}/revise', [ItemRequestController::class, 'reviseItemReq']);
    });

    Route::middleware('access:STOCKJOBS,VIEW')->group(function () {
        Route::get('/stockjobs', [StockJobsController::class, 'index'])->name('stockjobs');
        Route::get('/stockjobs/json', [StockJobsController::class, 'json'])->name('stockjobs.json');
        Route::get('/stockjobs/inventory-pick/json', [StockJobsController::class, 'inventoryPickJson'])->name('stockjobs.inventory-pick.json');
        Route::get('/stock-types', [StockJobsController::class, 'StockTypes'])->name('stockjobs.stock-types');
        Route::get('/stock-sub-types', [StockJobsController::class, 'StockSubTypes'])->name('stockjobs.stock-sub-types');
        Route::get('/stock-classes', [StockJobsController::class, 'StockClasses'])->name('stockjobs.stock-classes');
        Route::get('/stock-sub-classes', [StockJobsController::class, 'StockSubClasses'])->name('stockjobs.stock-sub-classes');
    });

    Route::middleware('access:PERIZINAN,VIEW')->group(function () {
        Route::get('/perizinan', [PerizinanController::class, 'index'])->name('perizinan');
        Route::get('/showperizinan/{hash}', [PerizinanController::class, 'showPage'])->name('perizinan.show-page');
        Route::get('/perizinan/json', [PerizinanController::class, 'json'])->name('perizinan.json');
        Route::get('/perizinan/departments', [PerizinanController::class, 'departments'])->name('perizinan.departments');
        Route::get('/perizinan/sites', [PerizinanController::class, 'sites'])->name('perizinan.sites');
        Route::post('/perizinan/generate-berita-acara', [PerizinanController::class, 'generateBeritaAcara'])->name('perizinan.generate-berita-acara');
        Route::put('/perizinan/{perizinanId}/details', [PerizinanController::class, 'updateDetails'])->name('perizinan.details.update');
        Route::get('/perizinan/{perizinanId}', [PerizinanController::class, 'show'])->name('perizinan.show');
    });

    Route::middleware('access:PERIZINAN,CREATE')->group(function () {
        Route::post('/perizinan/{perizinanId}/activities', [PerizinanController::class, 'storeActivity'])->name('perizinan.activities.store');
        Route::post('/perizinan/{perizinanId}/renew', [PerizinanController::class, 'renew'])->name('perizinan.renew');
        Route::post('/perizinan', [PerizinanController::class, 'savePerizinan'])->name('perizinan.store');
    });

    Route::middleware('access:PERIZINAN,EDIT')->group(function () {
        Route::get('/perizinan/{perizinanId}/edit', [PerizinanController::class, 'edit'])->name('perizinan.edit');
        Route::put('/perizinan/{perizinanId}', [PerizinanController::class, 'savePerizinan'])->name('perizinan.update');
    });

    Route::middleware('access:FINDING,VIEW')->group(function () {
        Route::get('/finding', [FindingController::class, 'index'])->name('finding');
        Route::get('/finding/json', [FindingController::class, 'json'])->name('finding.json');
        Route::get('/finding/{findingId}', [FindingController::class, 'show'])->name('finding.show');
        Route::post('/finding/{findingId}/comments', [FindingController::class, 'storeComment'])->name('finding.comments.store');
    });

    Route::middleware('access:WEEKLYMEETING,CREATE')->group(function () {
        Route::get('/weekly-meeting/create', [WeeklyMeetingController::class, 'createWeeklyMeeting'])->name('weekly-meeting.create');
        Route::post('/weekly-meeting', [WeeklyMeetingController::class, 'storeWeeklyMeeting'])->name('weekly-meeting.store');
        Route::put('/weekly-meeting/{weeklyMeetingId}', [WeeklyMeetingController::class, 'updateWeeklyMeeting'])->name('weekly-meeting.update');
        Route::post('/weekly-meeting/{weeklyMeetingId}/mom', [WeeklyMeetingController::class, 'storeMom'])->name('weekly-meeting.mom.store');
    });

    Route::middleware('access:WEEKLYMEETING,VIEW')->group(function () {
        Route::get('/weekly-meeting', [WeeklyMeetingController::class, 'index'])->name('weekly-meeting');
        Route::get('/weekly-meeting/json', [WeeklyMeetingController::class, 'json'])->name('weekly-meeting.json');
        Route::get('/weekly-meeting/{weeklyMeetingId}/findings', [WeeklyMeetingController::class, 'findings'])->name('weekly-meeting.findings');
        Route::get('/weekly-meeting/{weeklyMeetingId}/mom', [WeeklyMeetingController::class, 'mom'])->name('weekly-meeting.mom');
        Route::post('/weekly-meeting/{weeklyMeetingId}/approve', [WeeklyMeetingController::class, 'approveWeeklyMeeting'])->name('weekly-meeting.approve');
        Route::get('/weekly-meeting/{weeklyMeetingId}', [WeeklyMeetingController::class, 'show'])->name('weekly-meeting.show');
    });

    Route::middleware('access:STOCKJOBS,EDIT')->group(function () {
        Route::post('/invstock', [StockJobsController::class, 'store'])->name('invstock.store');
        Route::get('/invstock/{id}/edit', [StockJobsController::class, 'edit'])->name('invstock.edit');
        Route::put('/invstock/{id}', [StockJobsController::class, 'update'])->name('invstock.update');
        Route::put('/invstock/{id}/toggle-status', [StockJobsController::class, 'toggleStatus'])->name('invstock.toggle-status');
        Route::post('/stockjobs/set-inventory', [StockJobsController::class, 'setInventoryToItemRequest'])->name('stockjobs.set-inventory');
        Route::put('/stockjobs/{eid}/rollback', [StockJobsController::class, 'rollbackInventory'])->name('stockjobs.rollback');
    });

    Route::middleware('access:NONSTOCKJOBS,VIEW')->group(function () {
        Route::get('/nonstockjobs', [NonstockJobsController::class, 'index'])->name('nonstockjobs');
        Route::get('/nonstockjobs/json', [NonstockJobsController::class, 'json'])->name('nonstockjobs.json');
        Route::get('/nonstockjobs/inventory-pick/json', [NonstockJobsController::class, 'inventoryPickJson'])->name('nonstockjobs.inventory-pick.json');
        Route::get('/nonstock-types', [NonstockJobsController::class, 'NonstockTypes'])->name('nonstockjobs.nonstock-types');
        Route::get('/nonstock-sub-types', [NonstockJobsController::class, 'NonstockSubTypes'])->name('nonstockjobs.nonstock-sub-types');
        Route::get('/nonstock-classes', [NonstockJobsController::class, 'NonstockClasses'])->name('nonstockjobs.nonstock-classes');
        Route::get('/nonstock-sub-classes', [NonstockJobsController::class, 'NonstockSubClasses'])->name('nonstockjobs.nonstock-sub-classes');
    });

    Route::middleware('access:NONSTOCKJOBS,EDIT')->group(function () {
        Route::post('/invnonstock', [NonstockJobsController::class, 'store'])->name('invnonstock.store');
        Route::get('/invnonstock/{id}/edit', [NonstockJobsController::class, 'edit'])->name('invnonstock.edit');
        Route::put('/invnonstock/{id}', [NonstockJobsController::class, 'update'])->name('invnonstock.update');
        Route::put('/invnonstock/{id}/toggle-status', [NonstockJobsController::class, 'toggleStatus'])->name('invnonstock.toggle-status');
        Route::post('/nonstockjobs/set-inventory', [NonstockJobsController::class, 'setInventoryToItemRequest'])->name('nonstockjobs.set-inventory');
        Route::put('/nonstockjobs/{eid}/rollback', [NonstockJobsController::class, 'rollbackInventory'])->name('nonstockjobs.rollback');
    });

    Route::middleware('access:KONTRAK,VIEW')->group(function () {
        Route::get('/kontrak', [KontrakController::class, 'index'])->name('kontrak');
        Route::get('/kontrak/json', [KontrakController::class, 'json'])->name('kontrak.json');
        Route::get('/kontrak/master-bq', [MasterKontrakBqController::class, 'index'])->name('kontrak.master-bq');
        Route::get('/kontrak/master-bq/json', [MasterKontrakBqController::class, 'json'])->name('kontrak.master-bq.json');
        Route::get('/kontrak/master-bq/categories', [MasterKontrakBqController::class, 'categoriesJson'])->name('kontrak.master-bq.categories');
        Route::post('/kontrak/master-bq/categories', [MasterKontrakBqController::class, 'storeCategory'])->name('kontrak.master-bq.categories.store');
        Route::put('/kontrak/master-bq/categories/{id}', [MasterKontrakBqController::class, 'updateCategory'])->whereNumber('id')->name('kontrak.master-bq.categories.update');
        Route::post('/kontrak/master-bq', [MasterKontrakBqController::class, 'store'])->name('kontrak.master-bq.store');
        Route::put('/kontrak/master-bq/{id}', [MasterKontrakBqController::class, 'update'])->whereNumber('id')->name('kontrak.master-bq.update');
        Route::get('/showkontrak/{hash}', [KontrakController::class, 'showKontrak'])->name('kontrak.show');
        Route::get('/showkontrak/{hash}/budget-options', [KontrakController::class, 'kontrakBudgetOptions'])->name('kontrak.budget.options');
        Route::post('/showkontrak/{hash}/budget', [KontrakController::class, 'storeKontrakBudget'])->name('kontrak.budget.store');
        Route::delete('/showkontrak/{hash}/budget/{budgetId}', [KontrakController::class, 'deleteKontrakBudget'])->name('kontrak.budget.delete');
    });

    Route::middleware('access:KONTRAK,CREATE')->group(function () {
        Route::get('/createkontrak/{hash}', [KontrakController::class, 'createKontrak'])->name('kontrak.create');
        Route::post('/kontrak/{kontrakid}/submit', [KontrakController::class, 'submitKontrak'])->name('kontrak.submit');
    });

    Route::middleware('access:KONTRAK,EDIT')->group(function () {
        Route::get('/kontrak/edit/{eid}', [KontrakController::class, 'editKontrak'])->name('kontrak.edit');
        Route::post('/kontrak/{eid}/reuse', [KontrakController::class, 'reuse'])->name('kontrak.reuse');
        Route::post('/kontrak/{eid}/terminate', [KontrakController::class, 'terminate'])->name('kontrak.terminate');
    });

    Route::get('/kendaraan/all', [MasterController::class, 'listKendaraan'])->name('kendaraan.all');
    Route::get('/lookup/tenants', [MasterController::class, 'tenants'])->name('tenants.search');
    Route::get('/lookup/users', [MasterController::class, 'users'])->name('users.search');
    Route::get('/api/tenants/show', [MasterController::class, 'showTenant'])->name('tenants.show');
    Route::middleware('access:VENDOR,VIEW')->group(function () {
        Route::get('/vendorscs', [MasterController::class, 'vendors']);
    });
    Route::get('/taxes', [MasterController::class, 'taxes'])->name('taxes.index');
    Route::get('/sites', [MasterController::class, 'sitesWarehouse'])->name('sites.index');
    Route::get('/inventory/list', [MasterController::class, 'InventoryList'])->name('inventory.list');
    Route::get('/inventory/listjoin', [MasterController::class, 'InventoryListJoin'])->name('inventory.listjoin');
    Route::get('/request-types/by-doctype', [MasterController::class, 'RequestType'])->name('requesttypes.byDoctype');
    Route::get('/locations/by-company', [MasterController::class, 'Location'])->name('locations.byCompany');
    Route::get('/sublocations/by-location', [MasterController::class, 'SubLocation'])->name('sublocations.byLocation');
    Route::get('/departments/{cpny_id}', [MasterController::class, 'DepartmentFin'])->name('finance.departments.byCompany');

    Route::get('/coa/by-dept', [MasterController::class, 'CoaBudget'])->name('coa.byDept');
    Route::get('/coa/nonpurch/by-dept', [MasterController::class, 'CoaBudgetNonPurch'])->name('coa.nonpurch.byDept');
    Route::get('/coa/by-wo', [MasterController::class, 'CoaBudgetWo'])->name('coa.byWo');
    Route::get('/coa/by-wo-spb', [MasterController::class, 'CoaBudgetWoSPB'])->name('coa.byWoSPB');
    Route::get('/editcoa/by-dept', [MasterController::class, 'editCoaBudget'])->name('editcoa.byDept');
    Route::get('/uom/by-inventory', [MasterController::class, 'UomInventory'])->name('uom.byInventory');
    Route::get('/wos/ajax/categories/{categoryid}', [MasterController::class, 'getCategories']);
    Route::get('/wos/ajax/worktypes', [MasterController::class, 'getWorktypes']);
    Route::get('/wos/ajax/subworktypes/{worktypeid}', [MasterController::class, 'getSubWorktypes']);
    Route::get('/wos/ajax/locations/{cpny_id}', [MasterController::class, 'getLocations']);
    Route::get('/wos/ajax/sublocations/{cpny_id}/{location_id}', [MasterController::class, 'getSubLocations']);
    Route::get('/wos/ajax/wos', [MasterController::class, 'getWoComplated'])->name('wos.ajax.index');
    Route::get('/inventory/by-worktype', [MasterController::class, 'InventoryByWorktype'])->name('inventory.byWorktype');
    Route::get('/wos/ajax/completed-wo', [MasterController::class, 'completedWoSppb'])->name('wos.ajax.completed-wo');
    Route::post('/coa', [MasterController::class, 'updateCoa'])->name('coa.update');
    Route::get('/itrecommend/ajax/completed', [MasterController::class, 'ajaxCompletedItr'])->name('itrecommend.ajax.completed');

    Route::get('/users/businessunits/by-cpny', [MasterController::class, 'businessUnitsByCpny'])->name('businessunits.byCpny');
    Route::get('/coa/by-deptwo', [MasterController::class, 'CoaBudgetbyDept'])->name('coa.byDeptWo');

    Route::post('/attachments/{doctype}/{refnbr}', [TrAttachmentController::class, 'uploadAttachments'])->name('attachments.upload');
    // Must stay above attachments.list — otherwise /attachments/{id}/stream
    // matches it as {doctype}/{refnbr} = {id}/"stream".
    Route::get('/attachments/{id}/stream', [TrAttachmentController::class, 'streamAttachment'])->whereNumber('id')->name('attachments.stream');
    // In-app PDF viewer for stored PDFs (see layouts/partials/pdf-viewer-links).
    Route::get('/pdf-viewer', [PdfViewerController::class, 'show'])->name('pdfviewer.show');
    Route::get('/pdf-viewer/file', [PdfViewerController::class, 'file'])->name('pdfviewer.file');
    // Must stay above attachments.list for the same reason as attachments.stream.
    Route::get('/attachments/{doctype}/{refnbr}/download-all', [TrAttachmentController::class, 'downloadAllAttachments'])->name('attachments.downloadAll');
    Route::get('/attachments/{doctype}/{refnbr}', [TrAttachmentController::class, 'listAttachments'])->name('attachments.list');
    Route::delete('/attachments/{id}', [TrAttachmentController::class, 'deleteAttachment'])->name('attachments.delete');
    Route::put('/attachments/{id}/rename', [TrAttachmentController::class, 'renameAttachment'])->name('attachments.rename');
    // DELETE /attachments/{id} above is shadowed by the Global Settings
    // attachments-master route (hard delete) — this is the soft-delete path.
    Route::delete('/attachments/{id}/soft', [TrAttachmentController::class, 'deleteAttachment'])->name('attachments.soft-delete');
    Route::put('/remove-attachment/{id}', [TrAttachmentController::class, 'removeAttachment']);
    Route::get('/comments/{doctype}/{id}', [SendCommentController::class, 'fetchComments']);
    Route::post('/comments/{doctype}/{id}', [SendCommentController::class, 'storeComment']);
    // Edit / unsend your own Project-chat message within 5 minutes of sending.
    Route::put('/comments/{doctype}/{id}/{messageId}', [SendCommentController::class, 'updateComment'])->whereNumber('messageId');
    Route::delete('/comments/{doctype}/{id}/{messageId}', [SendCommentController::class, 'destroyComment'])->whereNumber('messageId');
    Route::get('/mentionable-users/{doctype}/{id}', [SendCommentController::class, 'mentionableUsers']);
    Route::get('/private-notes/{doctype}/{id}', [SendCommentController::class, 'fetchPrivateNotes']);
    Route::post('/private-notes/{doctype}/{id}', [SendCommentController::class, 'storePrivateNote']);
    Route::get('/private-notes-counts/{doctype}', [SendCommentController::class, 'countPrivateNotes']);
    Route::get('/approval/{refnbr}/{doctype}', [ApprovalController::class, 'getApprovalByDocument'])->name('approval.get');
    Route::get('/approval/{refnbr}/check/{action}', [ApprovalController::class, 'checkApproval'])->name('approval.check');

    Route::get('/eng/users', [UsersEngController::class, 'index'])->name('userseng');
    Route::get('/eng/users/json', [UsersEngController::class, 'json'])->name('userseng.json');
    Route::post('/eng/users', [UsersEngController::class, 'store'])->name('userseng.store');
    Route::get('/eng/users/{id}/edit', [UsersEngController::class, 'edit'])->name('userseng.edit');
    Route::put('/eng/users/{post}', [UsersEngController::class, 'update'])->name('userseng.update');
    Route::put('/eng/users/{id}/toggle-status', [UsersEngController::class, 'toggleStatus']);

    Route::get('/eng/assetslocation', [AssetsLocationController::class, 'index'])->name('assetslocation');
    Route::get('/eng/assetslocation/json', [AssetsLocationController::class, 'json'])->name('assetslocation.json');
    Route::post('/eng/assetslocation', [AssetsLocationController::class, 'store'])->name('assetslocation.store');
    Route::get('/eng/assetslocation/{id}/edit', [AssetsLocationController::class, 'edit'])->name('assetslocation.edit');
    Route::put('/eng/assetslocation/{post}', [AssetsLocationController::class, 'update'])->name('assetslocation.update');
    Route::put('/eng/assetslocation/{id}/toggle-status', [AssetsLocationController::class, 'toggleStatus']);

    Route::get('/eng/workscategory', [WorksCategoryController::class, 'index'])->name('workscategory');
    Route::get('/eng/workscategory/tree-json', [WorksCategoryController::class, 'treeJson'])->name('workscategory.tree-json');
    Route::post('/eng/workscategory/store', [WorksCategoryController::class, 'store']);
    Route::post('/eng/workscategory/update', [WorksCategoryController::class, 'update'])->name('workscategory.update');
    Route::post('/eng/workscategory/delete/{id}', [WorksCategoryController::class, 'delete']);

    Route::middleware('access:RFPLIST,VIEW')->group(function () {
        Route::get('/rfp', [RfpController::class, 'index'])->name('rfp');
        Route::get('/rfp/json', [RfpController::class, 'json'])->name('rfp.json');
        Route::get('/showrfp/{hash}', [RfpController::class, 'showRfp']);
        Route::get('/rfp/{hash}/kontrak-budget-options', [RfpController::class, 'kontrakBudgetOptions'])->name('rfp.kontrak-budget.options');
        Route::get('/rfp/{id}/tracking', [RfpController::class, 'tracking'])->name('rfp.tracking');
        // Route::get('/pdf_rfp/{hash}', [RfpController::class, 'printRfp'])->name('rfp.print');
        Route::get('/pdf_rfp/{hash}', [RfpController::class, 'printPdfRfp'])->name('rfp.print.pdf');
    });

    Route::middleware('access:RFPLIST,CREATE')->group(function () {
        Route::get('/createrfpkontrakbudget/{hash}', [RfpController::class, 'createRfpKontrakBudget'])->name('rfp.kontrak-budget.create');
        Route::post('/createrfpkontrakbudget/{hash}/submit', [RfpController::class, 'submitRfpKontrakBudget'])->name('rfp.kontrak-budget.submit');
    });

    Route::middleware('access:RFPLIST,EDIT')->group(function () {
        Route::get('/editrfpkontrakbudget/{hash}', [RfpController::class, 'editRfpKontrakBudget'])->name('rfp.kontrak-budget.edit');
        Route::post('/editrfpkontrakbudget/{hash}/update', [RfpController::class, 'updateRfpKontrakBudget'])->name('rfp.kontrak-budget.update');
        Route::post('/rfp/{hash}/received', [RfpController::class, 'updateReceived'])->name('rfp.received');
        Route::post('/rfp/{hash}/treasury', [RfpController::class, 'updateTreasury'])->name('rfp.treasury');
        Route::post('/rfp/{id}/approve', [RfpController::class, 'approveRfp']);
        Route::post('/rfp/{id}/reject', [RfpController::class, 'rejectRfp']);
        Route::post('/rfp/{id}/revise', [RfpController::class, 'reviseRfp']);
        Route::post('/rfp/{hash}/reminder', [RfpController::class, 'reminderRfp'])->name('rfp.reminder');
        Route::post('/rfp/{hash}/finance-revise', [RfpController::class, 'financeReviseRfp'])->name('rfp.finance-revise');
    });

    Route::middleware('access:RFPLIST,DELETE')->group(function () {
        Route::post('/rfp/{hash}/cancel-kontrak-budget', [RfpController::class, 'cancelRfpKontrakBudget'])->name('rfp.kontrak-budget.cancel');
    });

    Route::middleware('access:CALRNONPURCH,VIEW')->group(function () {
        Route::get('/calrnonpurch', [CalrNonPurchController::class, 'index'])->name('calrnonpurch');
        Route::get('/calrnonpurch/json', [CalrNonPurchController::class, 'json'])->name('calrnonpurch.json');
        Route::get('/showcalrnonpurch/{hash}', [CalrNonPurchController::class, 'showCalrNonPurch']);
        // Route::get('/pdf_calrnonpurch/{hash}', [CalrNonPurchController::class, 'printCalrNonPurch'])->name('calrnonpurch.print');
        // Route::get('/pdf_calrnonpurch_vendor/{hash}', [CalrNonPurchController::class, 'printCalrVendor'])->name('calrnonpurch.printvendor');
        Route::get('/printcalrnonpurch/{hash}', [CalrNonPurchController::class, 'printPdfCalrNonPurch'])->name('calrnonpurch.print');
    });

    Route::middleware('access:CALRNONPURCH,CREATE')->group(function () {
        Route::get('/calrnonpurch/create', [CalrNonPurchController::class, 'createCalrNonPurch'])->name('calrnonpurch.create');
        Route::post('/calrnonpurch', [CalrNonPurchController::class, 'storeCalrNonPurch'])->name('calrnonpurch.store');
    });

    Route::middleware('access:CALRNONPURCH,EDIT')->group(function () {
        Route::get('/editcalrnonpurch/{hash}', [CalrNonPurchController::class, 'editCalrNonPurch'])->name('calrnonpurch.edit');
        Route::put('/editcalrnonpurch/{hash}', [CalrNonPurchController::class, 'updateCalrNonPurch'])->name('calrnonpurch.update');
        Route::post('/calrnonpurch/{hash}/cancel', [CalrNonPurchController::class, 'cancelCalrNonPurch'])->name('calrnonpurch.cancel');
        Route::post('/calrnonpurch/{id}/approve', [CalrNonPurchController::class, 'approveCalrNonPurch']);
        Route::post('/calrnonpurch/{id}/reject', [CalrNonPurchController::class, 'rejectCalrNonPurch']);
        Route::post('/calrnonpurch/{id}/revise', [CalrNonPurchController::class, 'reviseCalrNonPurch']);
        Route::post('/calrnonpurch/{hash}/received', [CalrNonPurchController::class, 'receivedCalrNonPurch'])->name('calrnonpurch.received');
        Route::post('/calrnonpurch/{hash}/treasury', [CalrNonPurchController::class, 'treasuryCalrNonPurch'])->name('calrnonpurch.treasury');
        Route::post('/calrnonpurch/{hash}/reminder', [CalrNonPurchController::class, 'reminderCalrNonPurch'])->name('calrnonpurch.reminder');
        Route::post('/calrnonpurch/{hash}/finance-revise', [CalrNonPurchController::class, 'financeReviseCalrNonPurch'])->name('calrnonpurch.finance-revise');
    });

    Route::middleware('access:FREEPARKING,VIEW')->group(function () {
        Route::get('/parkingregistration', [ParkingRegistrationController::class, 'index'])->name('parkingregistration');
        Route::get('/parkingregistration/json', [ParkingRegistrationController::class, 'json'])->name('parkingregistration.json');
        Route::get('/showparkingregistration/{hash}', [ParkingRegistrationController::class, 'showParkingRegistration']);
        Route::get('/parkingregistration/{id}/tracking', [ParkingRegistrationController::class, 'tracking'])->name('parkingregistration.tracking');
        Route::get('/pdf_parkingregistration/{hash}', [ParkingRegistrationController::class, 'printParkingRegistration']);
        Route::get('/parkingregistration/employees', [ParkingRegistrationController::class, 'employeesByFilter'])->name('parkingregistration.employees');
    });

    Route::middleware('access:FREEPARKING,CREATE')->group(function () {
        Route::get('/createparkingregistration', [ParkingRegistrationController::class, 'createParkingRegistration']);
        Route::post('/parkingregistration', [ParkingRegistrationController::class, 'storeParkingRegistration'])->name('parkingregistration.store');
    });

    Route::middleware('access:FREEPARKING,EDIT')->group(function () {
        Route::get('/editparkingregistration/{hash}', [ParkingRegistrationController::class, 'editParkingRegistration']);
        Route::put('/parkingregistration/{id}', [ParkingRegistrationController::class, 'updateParkingRegistration'])->name('parkingregistration.update');
        Route::put('/parkingregistration/remove-attachment/{id}', [ParkingRegistrationController::class, 'removeAttachment']);
        Route::post('/parkingregistration/{id}/approve', [ParkingRegistrationController::class, 'approveParkingRegistration']);
        Route::post('/parkingregistration/{id}/reject', [ParkingRegistrationController::class, 'rejectParkingRegistration']);
        Route::post('/parkingregistration/{id}/revise', [ParkingRegistrationController::class, 'reviseParkingRegistration']);
        Route::put('/parking-kendaraan/{id}/no-kartu', [ParkingRegistrationController::class, 'updateNoKartuParkingKendaraan'])->name('parkingkendaraan.updateNoKartu');
    });

    Route::middleware('access:FREEPARKING,DELETE')->group(function () {
        Route::put('/parkingregistration/{docid}/cancel', [ParkingRegistrationController::class, 'cancelParkingRegistration'])->name('parkingregistration.cancel');
        Route::put('/parking-kendaraan/{id}/toggle-status', [ParkingRegistrationController::class, 'toggleStatusParkingKendaraan'])->name('parkingkendaraan.toggleStatus');
    });

    Route::get('/meeting-tv/{id}', [MeetingController::class, 'showRoomTv'])->name('meeting.tv')->withoutMiddleware(['auth']);
    Route::get('/meeting-tv-potrait/{id}', [MeetingController::class, 'showRoomTvAll'])->name('meeting.tv.potrait')->withoutMiddleware(['auth']);

    Route::middleware(['auth'])->group(function () {
        Route::controller(VoucherTaxiController::class)->group(function () {
            Route::middleware('access:VOUCHERTAXI,VIEW')->group(function () {
                Route::get('/vouchertaxi', 'index')->name('vouchertaxi');
                Route::get('/showvouchertaxi/{eid}', 'index')->name('vouchertaxi.show');
            });

            Route::prefix('vouchertaxi')->name('vouchertaxi.')->group(function () {
                Route::middleware('access:VOUCHERTAXI,VIEW')->group(function () {
                    Route::middleware('ajax')->group(function () {
                        Route::get('/json', 'json')->name('json');
                        Route::get('/calendar-json', 'calendarJson')->name('calendar-json');
                        Route::get('/detail/{eid}', 'detail')->name('detail');
                        Route::get('/tracking/{eid}', 'tracking')->name('tracking');
                        Route::get('/find/{eid}', 'findByHash')->name('find');
                    });

                    Route::get('/purpose-search', 'purposeSearch')->name('purpose-search');
                    Route::get('/employee-by-department', 'employeeByDepartment')->name('employee-by-department');
                    Route::get('/print/{hash}', 'printVoucherTaxi')->name('print');
                });

                Route::middleware('access:VOUCHERTAXI,CREATE')->group(function () {
                    Route::post('/store', 'storeVoucher')->name('store');
                });

                Route::middleware('access:VOUCHERTAXI,EDIT')->group(function () {
                    Route::put('/update/{docid}', 'updateVoucherTaxi')->name('update');
                    Route::post('/approve/{docid}', 'approveVoucherTaxi')->name('approve');
                    Route::post('/reject/{docid}', 'rejectVoucherTaxi')->name('reject');
                    Route::post('/revise/{docid}', 'reviseVoucherTaxi')->name('revise');
                    Route::post('/process/{docid}', 'updateGaAdvice')->name('process');
                });

                Route::middleware('access:VOUCHERTAXI,DELETE')->group(function () {
                    Route::post('/cancel/{docid}', 'cancel')->name('cancel');
                });
            });
        });

        Route::controller(VoucherTaxiSetupController::class)
            ->prefix('vouchertaxi/setup')
            ->name('vouchertaxi.setup.')
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::middleware('ajax')->group(function () {
                    Route::get('/category/json', 'jsonCategory')->name('category.json');
                    Route::get('/category/find/{id}', 'findCategory')->name('category.find');
                });

                Route::post('/category/store', 'storeCategory')->name('category.store');
                Route::post('/category/update/{id}', 'updateCategory')->name('category.update');
                Route::post('/category/status/{id}', 'updateCategoryStatus')->name('category.status');
            });

        Route::controller(TeamController::class)->prefix('all-team')->name('all-team.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/json', 'json')->name('json');
            Route::get('/search-users', 'searchUsers')->name('search-users');
            Route::post('/', 'store')->name('store');
            Route::get('/{teamId}/edit', 'edit')->name('edit');
            Route::get('/{teamId}/detail', 'detail')->name('detail');
            Route::put('/{teamId}', 'update')->name('update');
            Route::delete('/{teamId}', 'destroy')->name('destroy');
            Route::get('/{eid}', 'show')->name('show');
        });

        Route::get('/tenant-support/master', [TenantSupportController::class, 'master'])->name('tenantsupport.master');
        // Daily Department (Car Park): the list is the menu page, Add and Edit have their own addresses
        Route::get('/daily-parking', [App\Http\Controllers\OpNonTeknikDailyController::class, 'index'])->name('opnonteknik.daily');
        Route::get('/createdaily-parking', [App\Http\Controllers\OpNonTeknikDailyController::class, 'create'])->name('opnonteknik.daily.create');
        Route::get('/editdaily-parking/{eid}', [App\Http\Controllers\OpNonTeknikDailyController::class, 'edit'])->name('opnonteknik.daily.edit');
        Route::get('/viewdaily-parking/{eid}', [App\Http\Controllers\OpNonTeknikDailyController::class, 'show'])->name('opnonteknik.daily.view');
        Route::controller(App\Http\Controllers\OpNonTeknikDailyController::class)->prefix('operation-non-teknik/daily')->group(function () {
            Route::get('/check', 'check')->name('opnonteknik.daily.check');
            Route::get('/jobs', 'jobs')->name('opnonteknik.daily.jobs');
            Route::get('/data', 'data')->name('opnonteknik.daily.data');
            Route::get('/list', 'list')->name('opnonteknik.daily.list');
            Route::get('/pdf/{eid}', 'pdf')->name('opnonteknik.daily.pdf');
            Route::post('/save', 'save')->name('opnonteknik.daily.save');
            Route::post('/{id}/cancel', 'cancel')->whereNumber('id')->name('opnonteknik.daily.cancel');
            // approver actions (the controller checks that it is the user's turn)
            Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('opnonteknik.daily.approve');
            Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('opnonteknik.daily.reject');
            Route::post('/{id}/revise', 'revise')->whereNumber('id')->name('opnonteknik.daily.revise');
            Route::post('/{id}/note', 'addNote')->whereNumber('id')->name('opnonteknik.daily.note');
        });
        // Action Plan: tree of targets/activities, leaf = scheduled date (reschedule, outstanding, upcoming)
        Route::get('/action-plan', [App\Http\Controllers\OpNonTeknikActionPlanController::class, 'index'])->name('opnonteknik.ap');
        // the approval document of a Done (doctype AP): opened from Waiting Approval
        Route::get('/viewaction-plan/{eid}', [App\Http\Controllers\OpNonTeknikActionPlanController::class, 'showDoc'])->name('opnonteknik.ap.doc');
        Route::controller(App\Http\Controllers\OpNonTeknikActionPlanController::class)->prefix('operation-non-teknik/action-plan')->group(function () {
            Route::get('/data', 'data')->name('opnonteknik.ap.data');
            Route::get('/pdf', 'pdf')->name('opnonteknik.ap.pdf');
            Route::get('/pics', 'pics')->name('opnonteknik.ap.pics');
            Route::get('/import', 'importPage')->name('opnonteknik.ap.import');
            Route::get('/import/template', 'importTemplate')->name('opnonteknik.ap.template');
            Route::get('/export', 'export')->name('opnonteknik.ap.export');
            Route::post('/import/preview', 'importPreview')->name('opnonteknik.ap.import.preview');
            Route::post('/import/commit', 'importCommit')->name('opnonteknik.ap.import.commit');
            Route::post('/item', 'store')->name('opnonteknik.ap.store');
            Route::put('/item/{id}', 'update')->whereNumber('id')->name('opnonteknik.ap.update');
            Route::post('/item/{id}/date', 'addDate')->whereNumber('id')->name('opnonteknik.ap.date.add');
            Route::post('/date/{did}/reschedule', 'reschedule')->whereNumber('did')->name('opnonteknik.ap.reschedule');
            Route::post('/date/{did}/done', 'done')->whereNumber('did')->name('opnonteknik.ap.done');
            Route::post('/date/{did}/reopen', 'reopen')->whereNumber('did')->name('opnonteknik.ap.reopen');
            Route::post('/date/{did}/remove', 'removeDate')->whereNumber('did')->name('opnonteknik.ap.date.remove');
            Route::post('/date/{did}/progress', 'update_progress')->whereNumber('did')->name('opnonteknik.ap.progress');
            Route::get('/item/{id}/file/{log}/{n}', 'file')->whereNumber(['id', 'log', 'n'])->name('opnonteknik.ap.file');
            Route::post('/item/{id}/cancel', 'cancel')->whereNumber('id')->name('opnonteknik.ap.cancel');
            Route::post('/item/{id}/reorder', 'reorder')->whereNumber('id')->name('opnonteknik.ap.reorder');
            Route::post('/item/{id}/move', 'move')->whereNumber('id')->name('opnonteknik.ap.move');
            Route::get('/item/{id}/history', 'history')->whereNumber('id')->name('opnonteknik.ap.history');
            Route::get('/doc/{id}/file/{n}', 'docFile')->whereNumber(['id', 'n'])->name('opnonteknik.ap.doc.file');
            Route::post('/doc/{id}/approve', 'approveDoc')->whereNumber('id')->name('opnonteknik.ap.doc.approve');
            Route::post('/doc/{id}/reject', 'rejectDoc')->whereNumber('id')->name('opnonteknik.ap.doc.reject');
            Route::post('/doc/{id}/revise', 'reviseDoc')->whereNumber('id')->name('opnonteknik.ap.doc.revise');
        });
        // Daily Housekeeping (doctype DHK): same flow as Daily Parking
        Route::get('/daily-housekeeping', [App\Http\Controllers\OpNonTeknikHousekeepingController::class, 'index'])->name('opnonteknik.hk');
        Route::get('/createdaily-housekeeping', [App\Http\Controllers\OpNonTeknikHousekeepingController::class, 'create'])->name('opnonteknik.hk.create');
        Route::get('/editdaily-housekeeping/{eid}', [App\Http\Controllers\OpNonTeknikHousekeepingController::class, 'edit'])->name('opnonteknik.hk.edit');
        Route::get('/viewdaily-housekeeping/{eid}', [App\Http\Controllers\OpNonTeknikHousekeepingController::class, 'show'])->name('opnonteknik.hk.view');
        Route::controller(App\Http\Controllers\OpNonTeknikHousekeepingController::class)->prefix('operation-non-teknik/housekeeping')->group(function () {
            Route::get('/check', 'check')->name('opnonteknik.hk.check');
            Route::get('/jobs', 'jobs')->name('opnonteknik.hk.jobs');
            Route::get('/data', 'data')->name('opnonteknik.hk.data');
            Route::get('/list', 'list')->name('opnonteknik.hk.list');
            Route::get('/pdf/{eid}', 'pdf')->name('opnonteknik.hk.pdf');
            Route::post('/save', 'save')->name('opnonteknik.hk.save');
            Route::post('/photo', 'photo')->name('opnonteknik.hk.photo');
            Route::post('/{id}/cancel', 'cancel')->whereNumber('id')->name('opnonteknik.hk.cancel');
            Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('opnonteknik.hk.approve');
            Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('opnonteknik.hk.reject');
            Route::post('/{id}/revise', 'revise')->whereNumber('id')->name('opnonteknik.hk.revise');
            Route::post('/{id}/note', 'addNote')->whereNumber('id')->name('opnonteknik.hk.note');
        });
        // Daily Security (doctype DSC): same flow as Daily Housekeeping
        Route::get('/daily-security', [App\Http\Controllers\OpNonTeknikSecurityController::class, 'index'])->name('opnonteknik.sc');
        Route::get('/createdaily-security', [App\Http\Controllers\OpNonTeknikSecurityController::class, 'create'])->name('opnonteknik.sc.create');
        Route::get('/editdaily-security/{eid}', [App\Http\Controllers\OpNonTeknikSecurityController::class, 'edit'])->name('opnonteknik.sc.edit');
        Route::get('/viewdaily-security/{eid}', [App\Http\Controllers\OpNonTeknikSecurityController::class, 'show'])->name('opnonteknik.sc.view');
        Route::controller(App\Http\Controllers\OpNonTeknikSecurityController::class)->prefix('operation-non-teknik/security')->group(function () {
            Route::get('/check', 'check')->name('opnonteknik.sc.check');
            Route::get('/jobs', 'jobs')->name('opnonteknik.sc.jobs');
            Route::get('/data', 'data')->name('opnonteknik.sc.data');
            Route::get('/list', 'list')->name('opnonteknik.sc.list');
            Route::get('/pdf/{eid}', 'pdf')->name('opnonteknik.sc.pdf');
            Route::post('/save', 'save')->name('opnonteknik.sc.save');
            Route::post('/photo', 'photo')->name('opnonteknik.sc.photo');
            Route::post('/{id}/cancel', 'cancel')->whereNumber('id')->name('opnonteknik.sc.cancel');
            Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('opnonteknik.sc.approve');
            Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('opnonteknik.sc.reject');
            Route::post('/{id}/revise', 'revise')->whereNumber('id')->name('opnonteknik.sc.revise');
            Route::post('/{id}/note', 'addNote')->whereNumber('id')->name('opnonteknik.sc.note');
        });
        Route::controller(App\Http\Controllers\OpNonTeknikController::class)->prefix('operation-non-teknik/master')->group(function () {
            Route::get('/', 'master')->name('opnonteknik.master');
            Route::get('/{key}', 'masterList')->name('opnonteknik.master.list');
            Route::post('/{key}', 'masterStore')->name('opnonteknik.master.store');
            Route::put('/{key}/{id}', 'masterUpdate')->name('opnonteknik.master.update');
            Route::post('/{key}/{id}/toggle', 'masterToggle')->name('opnonteknik.master.toggle');
        });
        Route::controller(App\Http\Controllers\Tenancy\TsDailyChecklistController::class)->prefix('tenant-support/daily-checklist')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.dailychecklist');
            Route::get('/data', 'data')->name('tenantsupport.dailychecklist.data');
            Route::get('/tenants', 'tenantSearch')->name('tenantsupport.dailychecklist.tenants');
            Route::get('/attachment/{aeid}', 'attachment')->name('tenantsupport.dailychecklist.attachment');
            Route::delete('/attachment/{aeid}', 'removeAttachment')->name('tenantsupport.dailychecklist.attachment.remove');
            Route::post('/{eid}/upload', 'upload')->name('tenantsupport.dailychecklist.upload');
            Route::post('/', 'store')->name('tenantsupport.dailychecklist.store');
            Route::get('/{eid}', 'show')->name('tenantsupport.dailychecklist.show');
            Route::put('/{eid}', 'update')->name('tenantsupport.dailychecklist.update');
            Route::post('/{eid}/status', 'updateStatus')->name('tenantsupport.dailychecklist.status');
            Route::post('/{eid}/cancel', 'cancel')->name('tenantsupport.dailychecklist.cancel');
        });
        Route::controller(App\Http\Controllers\Tenancy\TsTenantActivityController::class)->prefix('tenant-support/activity-log')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.activitylog');
            Route::get('/data', 'data')->name('tenantsupport.activitylog.data');
            Route::get('/tenants', 'tenantSearch')->name('tenantsupport.activitylog.tenants');
            Route::post('/', 'store')->name('tenantsupport.activitylog.store');
            Route::put('/{eid}', 'update')->name('tenantsupport.activitylog.update');
            Route::delete('/{eid}', 'destroy')->name('tenantsupport.activitylog.destroy');
        });
        Route::get('showactivity/{eid}', [App\Http\Controllers\Tenancy\TsTenantActivityController::class, 'show'])->name('tenantsupport.activitylog.show');
        Route::controller(App\Http\Controllers\Tenancy\TsViolationLogController::class)->prefix('tenant-support/violation-log')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.violationlog');
            Route::get('/data', 'data')->name('tenantsupport.violationlog.data');
            Route::get('/tenants', 'tenantSearch')->name('tenantsupport.violationlog.tenants');
            Route::get('/photo/{aeid}', 'photo')->name('tenantsupport.violationlog.photo');
            Route::post('/', 'store')->name('tenantsupport.violationlog.store');
            Route::put('/{eid}', 'update')->name('tenantsupport.violationlog.update');
            Route::delete('/{eid}', 'destroy')->name('tenantsupport.violationlog.destroy');
        });
        Route::get('showviolation/{eid}', [App\Http\Controllers\Tenancy\TsViolationLogController::class, 'show'])->name('tenantsupport.violationlog.show');
        // Master Unit > Import from Excel + match with IFCA
        Route::controller(App\Http\Controllers\Tenancy\TsUnitImportController::class)->prefix('tenant-support/unit-import')->group(function () {
            Route::get('/', 'page')->name('tenantsupport.unitimport');
            Route::get('/template', 'template')->name('tenantsupport.unitimport.template');
            Route::get('/export', 'export')->name('tenantsupport.unitimport.export');
            Route::get('/rows', 'rows')->name('tenantsupport.unitimport.rows');
            Route::post('/upload', 'uploadSheet')->name('tenantsupport.unitimport.upload');
            Route::put('/row/{id}', 'matchRow')->whereNumber('id')->name('tenantsupport.unitimport.match');
            Route::put('/row/{id}/value', 'setValue')->whereNumber('id')->name('tenantsupport.unitimport.value');
            Route::delete('/row/{id}', 'deleteRow')->whereNumber('id')->name('tenantsupport.unitimport.row.delete');
            Route::post('/accept', 'accept')->name('tenantsupport.unitimport.accept');
            Route::post('/create', 'createUnits')->name('tenantsupport.unitimport.create');
            Route::delete('/clear', 'clear')->name('tenantsupport.unitimport.clear');
        });
        // Master Unit (tab of Tenancy Support > Master Data), ACCESSFITOUTADMIN
        Route::controller(App\Http\Controllers\Tenancy\TsUnitController::class)->prefix('tenant-support/unit')->group(function () {
            Route::get('/options', 'options')->name('tenantsupport.unit.options');
            Route::get('/list', 'index')->name('tenantsupport.unit.list');
            Route::get('/ifca-units', 'ifcaUnits')->name('tenantsupport.unit.ifca');
            Route::post('/', 'store')->name('tenantsupport.unit.store');
            Route::get('/{eid}', 'show')->name('tenantsupport.unit.show');
            Route::put('/{eid}', 'update')->name('tenantsupport.unit.update');
            Route::get('/{eid}/match', 'matchList')->name('tenantsupport.unit.match');
            Route::put('/{eid}/match', 'matchSave')->name('tenantsupport.unit.match.save');
            Route::delete('/{eid}', 'destroy')->name('tenantsupport.unit.destroy');
            Route::put('/{eid}/active', 'setActive')->name('tenantsupport.unit.active');
            Route::get('/{eid}/history', 'historyList')->name('tenantsupport.unit.history');
            Route::post('/{eid}/files', 'upload')->name('tenantsupport.unit.upload');
            Route::get('/{eid}/file/{fid}', 'file')->name('tenantsupport.unit.file');
            Route::delete('/{eid}/file/{fid}', 'destroyFile')->name('tenantsupport.unit.file.destroy');
        });

        // Daily Report PIC Fit Out: the PIC writes it per unit per day; admins see every unit and export the weekly report
        Route::controller(App\Http\Controllers\Tenancy\TsDailyReportController::class)->prefix('tenant-support/daily-report')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.dailyreport');
            Route::get('/units', 'units')->name('tenantsupport.dailyreport.units');
            Route::get('/export', 'export')->name('tenantsupport.dailyreport.export');
            Route::get('/photo/{pid}', 'photo')->name('tenantsupport.dailyreport.photo');
            Route::get('/unit/{eid}', 'show')->name('tenantsupport.dailyreport.show');
            Route::post('/unit/{eid}/report', 'store')->name('tenantsupport.dailyreport.store');
            Route::post('/unit/{eid}/report/{rid}', 'update')->name('tenantsupport.dailyreport.update');
            Route::post('/unit/{eid}/report/{rid}/cancel', 'cancel')->name('tenantsupport.dailyreport.cancel');
            Route::post('/unit/{eid}/report/{rid}/comment', 'comment')->name('tenantsupport.dailyreport.comment');
            Route::get('/unit/{eid}/report/{rid}/pdf', 'reportPdf')->name('tenantsupport.dailyreport.pdf');
            Route::post('/unit/{eid}/status', 'changeStatus')->name('tenantsupport.dailyreport.status');
            Route::post('/unit/{eid}/backup', 'backup')->name('tenantsupport.dailyreport.backup');
            Route::delete('/unit/{eid}/backup', 'clearBackup')->name('tenantsupport.dailyreport.backup.clear');
        });

        // Unit Checklist (tab of Tenancy Support > Master Data): checklist items per Type Unit, screen TSUNITCHECKLIST
        Route::controller(App\Http\Controllers\Tenancy\TsUnitChecklistController::class)->prefix('tenant-support/unit-checklist')->group(function () {
            Route::get('/data', 'data')->name('tenantsupport.unitchecklist.data');
            Route::put('/', 'save')->name('tenantsupport.unitchecklist.save');
        });

        Route::controller(App\Http\Controllers\Tenancy\TsFitOutWeeklyController::class)->prefix('tenant-support/fitout-report')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.fitoutreport');
            Route::get('/options', 'options')->name('tenantsupport.fitoutreport.options');
            Route::get('/preview', 'preview')->name('tenantsupport.fitoutreport.preview');
            Route::get('/export', 'export')->name('tenantsupport.fitoutreport.export');
        });

        Route::controller(App\Http\Controllers\Tenancy\TsMallMapController::class)->prefix('tenant-support/mall-map')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.mallmap');
            Route::get('/map', 'map')->name('tenantsupport.mallmap.map');
            Route::get('/image/{eid}', 'image')->name('tenantsupport.mallmap.image');
            Route::get('/tenants', 'tenantSearch')->name('tenantsupport.mallmap.tenants');
            Route::post('/upload', 'upload')->name('tenantsupport.mallmap.upload');
            Route::delete('/map/{eid}', 'destroyMap')->name('tenantsupport.mallmap.destroy');
            Route::post('/pin', 'storePin')->name('tenantsupport.mallmap.pin.store');
            Route::put('/pin/{eid}', 'updatePin')->name('tenantsupport.mallmap.pin.update');
            Route::delete('/pin/{eid}', 'destroyPin')->name('tenantsupport.mallmap.pin.destroy');
            Route::get('/pin/{eid}/detail', 'detail')->name('tenantsupport.mallmap.pin.detail');
            // shareable links of the Unit / Tenant panel of a pin (eid = the pin's hashid)
            Route::get('/view/{eid}', 'deepLink')->defaults('mode', 'view')->name('tenantsupport.mallmap.view');
            Route::get('/edit-tenant/{eid}', 'deepLink')->defaults('mode', 'edit-tenant')->name('tenantsupport.mallmap.edittenant');
            Route::get('/edit-unit/{eid}', 'deepLink')->defaults('mode', 'edit-unit')->name('tenantsupport.mallmap.editunit');
        });
        Route::controller(App\Http\Controllers\Tenancy\TsTenantEventController::class)->prefix('tenant-support/calendar')->group(function () {
            Route::get('/', 'index')->name('tenantsupport.calendar');
            Route::get('/data', 'data')->name('tenantsupport.calendar.data');
            Route::get('/tenants', 'tenantSearch')->name('tenantsupport.calendar.tenants');
            Route::post('/', 'store')->name('tenantsupport.calendar.store');
            Route::put('/{eid}', 'update')->name('tenantsupport.calendar.update');
            Route::delete('/{eid}', 'destroy')->name('tenantsupport.calendar.destroy');
        });
        Route::get('/tenant-support/list-tenants', [App\Http\Controllers\Tenancy\TsListFilterController::class, 'tenantOptions'])->name('tenantsupport.list-tenants');
        Route::get('/tenant-support/checker', [App\Http\Controllers\TenantSupportCheckerController::class, 'index'])->name('tenantsupport.checker');
        Route::get('/tenant-support/checker/list', [App\Http\Controllers\TenantSupportCheckerController::class, 'listing'])->name('tenantsupport.checker.list');
        Route::post('/tenant-support/checker/lookup', [App\Http\Controllers\TenantSupportCheckerController::class, 'lookup'])->name('tenantsupport.checker.lookup');
        Route::post('/tenant-support/checker/record', [App\Http\Controllers\TenantSupportCheckerController::class, 'record'])->name('tenantsupport.checker.record');
        Route::post('/tenant-support/checker/media', [App\Http\Controllers\TenantSupportCheckerController::class, 'uploadMedia'])->name('tenantsupport.checker.media.upload');
        Route::get('/tenant-support/checker/media/{aeid}', [App\Http\Controllers\TenantSupportCheckerController::class, 'mediaFile'])->name('tenantsupport.checker.media');
        Route::delete('/tenant-support/checker/media/{aeid}', [App\Http\Controllers\TenantSupportCheckerController::class, 'deleteMedia'])->name('tenantsupport.checker.media.delete');
        Route::get('/tenant-support/complaint', [App\Http\Controllers\TenantSupportComplaintController::class, 'index'])->name('tenantsupport.complaint');
        Route::get('/tenant-support/complaint/data', [App\Http\Controllers\TenantSupportComplaintController::class, 'data'])->name('tenantsupport.complaint.data');
        Route::post('/tenant-support/complaint/{eid}/action', [App\Http\Controllers\TenantSupportComplaintController::class, 'act'])->name('tenantsupport.complaint.action');
        Route::get('/tenant-support/complaint/attachment/{aeid}', [App\Http\Controllers\TenantSupportComplaintController::class, 'attachment'])->name('tenantsupport.complaint.attachment');
        Route::post('/tenant-support/complaint/{eid}/update', [App\Http\Controllers\TenantSupportComplaintController::class, 'updateData'])->name('tenantsupport.complaint.update');
        Route::post('/tenant-support/complaint/{eid}/message', [App\Http\Controllers\TenantSupportComplaintController::class, 'message'])->name('tenantsupport.complaint.message');
        Route::post('/tenant-support/complaint/{eid}/upload', [App\Http\Controllers\TenantSupportComplaintController::class, 'upload'])->name('tenantsupport.complaint.upload');
        Route::get('/tenant-support/complaint/{eid}', [App\Http\Controllers\TenantSupportComplaintController::class, 'show'])->name('tenantsupport.complaint.show');
        Route::get('/tenant-support/sik', [TenantSupportController::class, 'sik'])->name('tenantsupport.sik');
        Route::get('/tenant-support/sik/data', [TenantSupportController::class, 'sikJson'])->name('tenantsupport.sik.data');
        Route::get('/tenant-support/sik/export', [TenantSupportController::class, 'sikExport'])->name('tenantsupport.sik.export');
        Route::get('/tenant-support/sik/attachment/{aeid}', [TenantSupportController::class, 'sikAttachment'])->name('tenantsupport.sik.attachment');
        Route::get('/tenant-support/sik/{eid}/permit', [TenantSupportController::class, 'sikPermit'])->name('tenantsupport.sik.permit');
        Route::get('/tenant-support/sik/{eid}/print',[TenantSupportController::class, 'sikPrint'])->name('tenantsupport.sik.print');
        Route::post('/tenant-support/sik/{eid}/action', [TenantSupportController::class, 'sikAction'])->name('tenantsupport.sik.action');
        Route::get('/tenant-support/sik/{eid}/approver-options', [TenantSupportController::class, 'sikApproverOptions'])->name('tenantsupport.sik.approver-options');
        Route::post('/tenant-support/sik/{eid}/approver', [TenantSupportController::class, 'sikAddApprover'])->name('tenantsupport.sik.approver');
        Route::post('/tenant-support/sik/{eid}/message', [TenantSupportController::class, 'sikMessage'])->name('tenantsupport.sik.message');
        Route::post('/tenant-support/sik/{eid}/upload', [TenantSupportController::class, 'sikUpload'])->name('tenantsupport.sik.upload');
        Route::get('/tenant-support/sik/{eid}', [TenantSupportController::class, 'sikPage'])->name('tenantsupport.sik.show');
        Route::get('/tenant-support/simkb', [TenantSupportSimkbController::class, 'simkb'])->name('tenantsupport.sikmb');
        Route::get('/tenant-support/simkb/data', [TenantSupportSimkbController::class, 'simkbJson'])->name('tenantsupport.simkb.data');
        Route::get('/tenant-support/simkb/export', [TenantSupportSimkbController::class, 'simkbExport'])->name('tenantsupport.simkb.export');
        Route::get('/tenant-support/simkb/attachment/{aeid}', [TenantSupportSimkbController::class, 'simkbAttachment'])->name('tenantsupport.simkb.attachment');
        Route::get('/tenant-support/simkb/{eid}/permit', [TenantSupportSimkbController::class, 'simkbPermit'])->name('tenantsupport.simkb.permit');
        Route::get('/tenant-support/simkb/{eid}/print',[TenantSupportSimkbController::class, 'simkbPrint'])->name('tenantsupport.simkb.print');
        Route::post('/tenant-support/simkb/{eid}/action', [TenantSupportSimkbController::class, 'simkbAction'])->name('tenantsupport.simkb.action');
        Route::get('/tenant-support/simkb/{eid}/approver-options', [TenantSupportSimkbController::class, 'simkbApproverOptions'])->name('tenantsupport.simkb.approver-options');
        Route::post('/tenant-support/simkb/{eid}/approver', [TenantSupportSimkbController::class, 'simkbAddApprover'])->name('tenantsupport.simkb.approver');
        Route::post('/tenant-support/simkb/{eid}/message', [TenantSupportSimkbController::class, 'simkbMessage'])->name('tenantsupport.simkb.message');
        Route::post('/tenant-support/simkb/{eid}/upload', [TenantSupportSimkbController::class, 'simkbUpload'])->name('tenantsupport.simkb.upload');
        Route::get('/tenant-support/simkb/{eid}', [TenantSupportSimkbController::class, 'simkbPage'])->name('tenantsupport.simkb.show');
        Route::get('/tenant-support/sia', [TenantSupportSiaController::class, 'sia'])->name('tenantsupport.sia');
        Route::get('/tenant-support/sia/data', [TenantSupportSiaController::class, 'siaJson'])->name('tenantsupport.sia.data');
        Route::get('/tenant-support/sia/export', [TenantSupportSiaController::class, 'siaExport'])->name('tenantsupport.sia.export');
        Route::get('/tenant-support/sia/attachment/{aeid}', [TenantSupportSiaController::class, 'siaAttachment'])->name('tenantsupport.sia.attachment');
        Route::get('/tenant-support/sia/{eid}/permit', [TenantSupportSiaController::class, 'siaPermit'])->name('tenantsupport.sia.permit');
        Route::get('/tenant-support/sia/{eid}/print', [TenantSupportSiaController::class, 'siaPrint'])->name('tenantsupport.sia.print');
        Route::post('/tenant-support/sia/{eid}/action', [TenantSupportSiaController::class, 'siaAction'])->name('tenantsupport.sia.action');
        Route::get('/tenant-support/sia/{eid}/approver-options', [TenantSupportSiaController::class, 'siaApproverOptions'])->name('tenantsupport.sia.approver-options');
        Route::post('/tenant-support/sia/{eid}/approver', [TenantSupportSiaController::class, 'siaAddApprover'])->name('tenantsupport.sia.approver');
        Route::post('/tenant-support/sia/{eid}/message', [TenantSupportSiaController::class, 'siaMessage'])->name('tenantsupport.sia.message');
        Route::post('/tenant-support/sia/{eid}/upload', [TenantSupportSiaController::class, 'siaUpload'])->name('tenantsupport.sia.upload');
        Route::get('/tenant-support/sia/{eid}', [TenantSupportSiaController::class, 'siaPage'])->name('tenantsupport.sia.show');

        // Fit Out permits (WPS tables trsikfo / trsimkbfo): same screens as SIK / SIMKB, own data.
        foreach ([
            'sikfo'  => \App\Http\Controllers\TenantSupportSikfoController::class,
            'simkbfo' => \App\Http\Controllers\TenantSupportSimkbfoController::class,
        ] as $fo => $foController) {
            Route::get("/tenant-support/$fo", [$foController, $fo])->name("tenantsupport.$fo");
            Route::get("/tenant-support/$fo/data", [$foController, $fo . 'Json'])->name("tenantsupport.$fo.data");
            Route::get("/tenant-support/$fo/export", [$foController, $fo . 'Export'])->name("tenantsupport.$fo.export");
            Route::get("/tenant-support/$fo/attachment/{aeid}", [$foController, $fo . 'Attachment'])->name("tenantsupport.$fo.attachment");
            Route::get("/tenant-support/$fo/{eid}/permit", [$foController, $fo . 'Permit'])->name("tenantsupport.$fo.permit");
            Route::get("/tenant-support/$fo/{eid}/print", [$foController, $fo . 'Print'])->name("tenantsupport.$fo.print");
            Route::post("/tenant-support/$fo/{eid}/action", [$foController, $fo . 'Action'])->name("tenantsupport.$fo.action");
            Route::get("/tenant-support/$fo/{eid}/approver-options", [$foController, $fo . 'ApproverOptions'])->name("tenantsupport.$fo.approver-options");
            Route::post("/tenant-support/$fo/{eid}/approver", [$foController, $fo . 'AddApprover'])->name("tenantsupport.$fo.approver");
            Route::post("/tenant-support/$fo/{eid}/message", [$foController, $fo . 'Message'])->name("tenantsupport.$fo.message");
            Route::post("/tenant-support/$fo/{eid}/upload", [$foController, $fo . 'Upload'])->name("tenantsupport.$fo.upload");
            Route::get("/tenant-support/$fo/{eid}", [$foController, $fo . 'Page'])->name("tenantsupport.$fo.show");
        }

        Route::controller(TenancyMasterController::class)->prefix('tenancy')->name('tenancy.')->group(function () {
            Route::get('/master', 'index')->name('master');
        });

        Route::prefix('tenancy/master')->name('tenancy.master.')->group(function () {
            // Same rights as the Master Data tabs: reading needs any tab, writing needs that tab (see TenancyMasterAccess)
            $msTab = App\Http\Middleware\TenancyMasterAccess::class;
            Route::controller(TsSiteController::class)->prefix('sites')->name('sites.')->group(function () {
                Route::get('/options', 'options')->name('options');
                Route::get('/site-types', 'siteTypes')->name('site-types');
            });

            Route::middleware("$msTab:tab")->controller(TsLocationController::class)->prefix('locations')->name('locations.')->group(function () use ($msTab) {
                Route::get('/json', 'json')->name('json');
                Route::get('/options', 'options')->name('options');
                Route::post('/', 'store')->name('store')->middleware($msTab);
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update')->middleware($msTab);
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware($msTab);
            });

            Route::middleware("$msTab:tab")->controller(TsFloorController::class)->prefix('floors')->name('floors.')->group(function () use ($msTab) {
                Route::get('/json', 'json')->name('json');
                Route::get('/options', 'options')->name('options');
                Route::post('/', 'store')->name('store')->middleware($msTab);
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update')->middleware($msTab);
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware($msTab);
            });

            Route::middleware("$msTab:tab")->controller(TsTenantCompanyController::class)->prefix('tenant-companies')->name('tenant-companies.')->group(function () use ($msTab) {
                Route::get('/options', 'options')->name('options');
            });

            Route::middleware("$msTab:tab")->controller(TsTenantController::class)->prefix('tenants')->name('tenants.')->group(function () use ($msTab) {
                Route::get('/json', 'json')->name('json');
                Route::post('/export', 'export')->name('export');
                Route::get('/import', 'importPage')->name('import')->middleware("$msTab:TSMASTERTENANT");
                Route::get('/import/template', 'importTemplate')->name('import.template')->middleware("$msTab:TSMASTERTENANT");
                Route::post('/import/preview', 'importPreview')->name('import.preview')->middleware("$msTab:TSMASTERTENANT");
                Route::post('/import/apply', 'importApply')->name('import.apply')->middleware("$msTab:TSMASTERTENANT");
                Route::get('/options', 'options')->name('options');
                Route::get('/form-options', 'formOptions')->name('form-options');
                Route::get('/units', 'unitChoices')->name('units');
                Route::post('/', 'store')->name('store')->middleware("$msTab:TSMASTERTENANT");
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::get('/{id}/history', 'history')->name('history');
                Route::put('/{id}', 'update')->name('update')->middleware("$msTab:TSMASTERTENANT");
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware("$msTab:TSMASTERTENANT");
            });

            Route::middleware("$msTab:tab")->controller(App\Http\Controllers\Tenancy\TsTenantLeaseController::class)->prefix('tenants/{id}')->name('tenants.')->group(function () use ($msTab) {
                Route::get('/lease', 'show')->name('lease');
                Route::post('/documents', 'upload')->name('documents.upload')->middleware("$msTab:TSMASTERTENANT");
                Route::get('/documents/{eid}', 'file')->name('documents.file');
                Route::delete('/documents/{eid}', 'destroyDoc')->name('documents.destroy')->middleware("$msTab:TSMASTERTENANT");
            });

            Route::middleware("$msTab:tab")->controller(App\Http\Controllers\Tenancy\TsTenantCorrespondentController::class)->prefix('tenants/{id}/correspondents')->name('tenants.correspondents.')->group(function () use ($msTab) {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store')->middleware("$msTab:TSMASTERTENANT");
                Route::put('/{correspondentId}', 'update')->name('update')->middleware("$msTab:TSMASTERTENANT");
                Route::delete('/{correspondentId}', 'destroy')->name('destroy')->middleware("$msTab:TSMASTERTENANT");
            });

            Route::middleware("$msTab:tab")->controller(App\Http\Controllers\Tenancy\TsTenantBlastController::class)->prefix('email-blasts')->name('email-blasts.')->group(function () use ($msTab) {
                Route::get('/', 'index')->name('index');
                Route::get('/recipients', 'recipients')->name('recipients');
                Route::post('/', 'store')->name('store');
                Route::post('/test', 'test')->middleware('throttle:10,1')->name('test');
                Route::post('/{id}/send', 'send')->whereNumber('id')->name('send');
                Route::post('/{id}/retry', 'retry')->whereNumber('id')->name('retry');
            });

            Route::middleware("$msTab:tab")->controller(App\Http\Controllers\Tenancy\TsTenantWarningController::class)->prefix('tenant-warnings')->name('tenant-warnings.')->group(function () use ($msTab) {
                Route::get('/json', 'json')->name('json');
                Route::get('/{id}', 'show')->name('show');
                Route::post('/{id}/warn', 'warn')->name('warn');
                Route::post('/{id}/clear', 'clear')->name('clear');
                Route::put('/{id}/documents', 'documents')->name('documents');
            });

            Route::middleware("$msTab:tab")->controller(TsUserTenantController::class)->prefix('user-tenants')->name('user-tenants.')->group(function () use ($msTab) {
                Route::get('/json', 'json')->name('json');
                Route::post('/', 'store')->name('store')->middleware("$msTab:TSUSERTENANT,TSUSERTENANTFO");
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update')->middleware("$msTab:TSUSERTENANT,TSUSERTENANTFO");
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status')->middleware("$msTab:TSUSERTENANT,TSUSERTENANTFO");
            });
        });

        Route::controller(TenancyUserController::class)->middleware('admin')->prefix('tenancy/user')->name('tenancy.user.')->group(function () {
            Route::get('/', 'index')->name('index');
        });

        Route::controller(TsUserController::class)->middleware('admin')->prefix('tenancy/user')->name('tenancy.user.')->group(function () {
            Route::get('/json', 'json')->name('json');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            Route::put('/{id}/reset-password', 'resetPassword')->name('reset-password');
            Route::get('/ms-users', 'msUsers')->name('ms-users');
            Route::post('/copy-from-ms-user', 'copyFromMsUser')->name('copy-from-ms-user');
            Route::get('/sync-preview', 'syncPreview')->name('sync-preview');
            Route::post('/sync-apply', 'syncApply')->name('sync-apply');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });

        Route::controller(TenancyOrganizationController::class)->middleware('admin')->prefix('tenancy/organization')->name('tenancy.organization.')->group(function () {
            Route::get('/', 'index')->name('index');
        });

        Route::prefix('tenancy/organization')->middleware('admin')->name('tenancy.organization.')->group(function () {
            Route::controller(TsSiteController::class)->prefix('sites')->name('sites.')->group(function () {
                Route::get('/json', 'json')->name('json');
                Route::get('/purchasing-sites', 'purchasingSites')->name('purchasing-sites');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            });

            Route::controller(TsCategoryController::class)->prefix('categories')->name('categories.')->group(function () {
                Route::get('/json', 'json')->name('json');
                Route::get('/options', 'options')->name('options');
                Route::get('/types', 'types')->name('types');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            });

            Route::controller(TsCompanyController::class)->prefix('companies')->name('companies.')->group(function () {
                Route::get('/json', 'json')->name('json');
                Route::get('/options', 'options')->name('options');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            });

            Route::controller(TsTenantCompanyController::class)->prefix('tenant-companies')->name('tenant-companies.')->group(function () {
                Route::get('/json', 'json')->name('json');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            });

            Route::controller(TsDepartmentController::class)->prefix('departments')->name('departments.')->group(function () {
                Route::get('/json', 'json')->name('json');
                Route::get('/options', 'options')->name('options');
                Route::get('/doctypes', 'doctypes')->name('doctypes');
                Route::get('/catalog', 'catalog')->name('catalog');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
            });
        });

        Route::controller(TsSettingController::class)->middleware('admin')->prefix('tenancy/settings')->name('tenancy.settings.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/lookups', 'lookups')->name('lookups');
            Route::get('/{key}/json', 'json')->name('json');
            Route::post('/{key}', 'store')->name('store');
            Route::get('/{key}/{id}/edit', 'edit')->name('edit');
            Route::put('/{key}/{id}', 'update')->name('update');
            Route::put('/{key}/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
        });

        Route::controller(TenancyApprovalController::class)->middleware('admin')->prefix('tenancy/approval')->name('tenancy.approval.')->group(function () {
            Route::get('/', 'index')->name('index');
        });

        Route::controller(TsApprovalController::class)->middleware('admin')->prefix('tenancy/approval')->name('tenancy.approval.')->group(function () {
            Route::get('/json', 'json')->name('json');
            Route::get('/doctypes', 'doctypes')->name('doctypes');
            Route::get('/approvers', 'approvers')->name('approvers');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::put('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
        });

        // A Team's own recursive Task tree — independent of Project.
        Route::controller(TeamTaskController::class)->prefix('all-team/{teamId}/tasks')->name('all-team.tasks.')->group(function () {
            Route::get('/board-data', 'boardData')->name('board-data');
            Route::get('/history', 'history')->name('history');
            Route::get('/chat-threads', 'chatThreads')->name('chat-threads');
            Route::get('/tags', 'tags')->name('tags');
            Route::post('/', 'store')->name('store');
            Route::put('/{taskId}', 'update')->name('update');
            Route::get('/{taskId}/activity', 'activity')->name('activity');
            Route::post('/{taskId}/status', 'updateStatus')->name('status');
            Route::post('/{taskId}/parent', 'reparent')->name('parent');
            Route::post('/{taskId}/lock', 'toggleLock')->name('lock');
            Route::post('/{taskId}/cancel', 'cancel')->name('cancel');
            Route::post('/{taskId}/assignees', 'addAssignees')->name('assignees.add');
            Route::post('/{taskId}/cover', 'uploadCover')->name('cover.store');
            Route::delete('/{taskId}/cover', 'destroyCover')->name('cover.destroy');
            Route::delete('/{taskId}', 'destroy')->name('destroy');
            Route::post('/statuses/reorder', 'reorderStatuses')->name('statuses.reorder');
            Route::post('/statuses', 'storeStatus')->name('statuses.store');
            Route::put('/statuses/{statusId}', 'updateStatusColumn')->name('statuses.update');
            Route::delete('/statuses/{statusId}', 'destroyStatusColumn')->name('statuses.destroy');
            Route::get('/{taskId}/mentionable-users', 'mentionableUsers')->name('mentionable-users');
            // Team-wide Message tab (no task).
            Route::get('/mentionable-users', 'mentionableUsers')->name('board-mentionable-users');
        });

        // Deep links into a Team / Project board's Message tab (bell notifications).
        Route::get('/team-chat/{eid}', [TeamTaskController::class, 'chat'])->name('team-chat.show');
        Route::get('/project-chat/{eid}', [PmProjectController::class, 'chat'])->name('project-chat.show');

        // Deep link into a single Task/Subtask's detail modal — /task/{eid},
        // same convention as /projects/{eid} (see TeamTaskController::show()).
        Route::get('/task/{eid}', [TeamTaskController::class, 'show'])->name('task.show');
        // Same idea for a Project's own Task (used by bell notifications).
        Route::get('/project-task/{eid}', [PmTaskController::class, 'show'])->name('project-task.show');

        Route::controller(PmGroupController::class)->prefix('project-groups')->name('project-groups.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/json', 'json')->name('json');
            Route::post('/', 'store')->name('store');
            Route::get('/{groupId}/edit', 'edit')->name('edit');
            Route::put('/{groupId}', 'update')->name('update');
            Route::post('/{groupId}/status', 'toggleStatus')->name('status');
            Route::post('/preview-eligible-users', 'previewEligibleUsers')->name('preview-eligible-users');
        });

        Route::controller(PmProjectController::class)->prefix('projects')->name('projects.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/kanban', 'kanban')->name('kanban');
            Route::get('/gantt', 'gantt')->name('gantt');
            Route::get('/board-data', 'boardData')->name('board-data');
            Route::get('/tags', 'tags')->name('tags');
            Route::get('/pic-users', 'picUsers')->name('pic-users');
            Route::post('/favorites/toggle', 'toggleFavorite')->name('favorites.toggle');
            // Unread chat badges (Task Management sidebar / Message tab).
            Route::get('/chat-unread', 'chatUnread')->name('chat-unread');
            Route::post('/chat-read', 'chatRead')->name('chat-read');
            Route::post('/chat-notify', 'chatNotify')->name('chat-notify');
            Route::post('/', 'store')->name('store');
            Route::post('/statuses', 'storeStatus')->name('statuses.store');
            Route::get('/{projectId}/detail', 'detail')->name('detail');
            Route::get('/{projectId}/history', 'history')->name('history');
            Route::put('/{projectId}', 'update')->name('update');
            Route::post('/{projectId}/status', 'updateStatus')->name('status');
            Route::delete('/{projectId}', 'destroy')->name('destroy');
            Route::post('/{projectId}/link', 'link')->name('link');
            Route::delete('/{projectId}/link/{linkedProjectId}', 'unlink')->name('unlink');
            Route::get('/{projectId}/mentionable-users', 'mentionableUsers')->name('mentionable-users');
            Route::get('/{eid}', 'show')->name('show');
        });

        // Move a Task (and its subtree) to another Team/Project board.
        Route::get('/pm-task-move/targets', [PmTaskMoveController::class, 'targets'])->name('pm-task-move.targets');
        Route::post('/pm-task-move', [PmTaskMoveController::class, 'move'])->name('pm-task-move');

        Route::controller(PmTaskController::class)->prefix('projects/{projectId}/tasks')->name('projects.tasks.')->group(function () {
            Route::get('/board-data', 'boardData')->name('board-data');
            Route::get('/chat-threads', 'chatThreads')->name('chat-threads');
            Route::get('/tags', 'tags')->name('tags');
            Route::post('/', 'store')->name('store');
            Route::put('/{taskId}', 'update')->name('update');
            Route::post('/{taskId}/status', 'updateStatus')->name('status');
            Route::post('/{taskId}/parent', 'reparent')->name('parent');
            Route::post('/{taskId}/lock', 'toggleLock')->name('lock');
            Route::post('/{taskId}/assignees', 'addAssignees')->name('assignees.add');
            Route::post('/{taskId}/cover', 'uploadCover')->name('cover.store');
            Route::delete('/{taskId}/cover', 'destroyCover')->name('cover.destroy');
            Route::get('/{taskId}/activity', 'activity')->name('activity');
            Route::delete('/{taskId}', 'destroy')->name('destroy');
            Route::post('/statuses/reorder', 'reorderStatuses')->name('statuses.reorder');
            Route::post('/statuses', 'storeStatus')->name('statuses.store');
            Route::put('/statuses/{statusId}', 'updateStatusColumn')->name('statuses.update');
            Route::delete('/statuses/{statusId}', 'destroyStatusColumn')->name('statuses.destroy');
            Route::get('/{taskId}/mentionable-users', 'mentionableUsers')->name('mentionable-users');
        });

        Route::controller(BookingCarController::class)->group(function () {
            Route::middleware('access:BOOKINGCAR,VIEW')->group(function () {
                Route::get('/bookingcar', 'index')->name('bookingcar');
                Route::get('/showbookingcar/{eid}', 'index')->name('bookingcar.show');
            });

            Route::prefix('bookingcar')->name('bookingcar.')->group(function () {
                Route::middleware('access:BOOKINGCAR,VIEW')->group(function () {
                    Route::middleware('ajax')->group(function () {
                        Route::get('/json', 'json')->name('json');
                        Route::get('/calendar-json', 'calendarJson')->name('calendar-json');
                        Route::get('/detail/{eid}', 'detail')->name('detail');
                        Route::get('/tracking/{eid}', 'tracking')->name('tracking');
                        Route::get('/find/{eid}', 'findByHash')->name('find');
                    });

                    Route::get('/print/{hash}', 'printBookingCar')->name('print');
                });

                Route::middleware('access:BOOKINGCAR,CREATE')->group(function () {
                    Route::post('/store', 'storeBookingCar')->name('store');
                });

                Route::middleware('access:BOOKINGCAR,EDIT')->group(function () {
                    Route::put('/update/{docid}', 'updateBookingCar')->name('update');
                    Route::post('/approve/{docid}', 'approveBookingCar')->name('approve');
                    Route::post('/reject/{docid}', 'rejectBookingCar')->name('reject');
                    Route::post('/revise/{docid}', 'reviseBookingCar')->name('revise');
                    Route::post('/process/{docid}', 'updateGaAdvice')->name('process');
                    Route::post('/change-expense/{eid}', 'changeCompanyExpense')->name('change-expense');
                });

                Route::middleware('access:BOOKINGCAR,DELETE')->group(function () {
                    Route::post('/cancel/{docid}', 'cancel')->name('cancel');
                });
            });
        });

        Route::controller(EventCalendarController::class)->group(function () {
            Route::middleware('access:EVENTCAL,VIEW')->group(function () {
                Route::get('/event-calendar', 'index')->name('event-calendar');
            });

            Route::prefix('event-calendar')->name('event-calendar.')->group(function () {
                Route::middleware('access:EVENTCAL,VIEW')->group(function () {
                    Route::middleware('ajax')->group(function () {
                        Route::get('/json', 'json')->name('json');
                        Route::get('/holidays', 'holidays')->name('holidays');
                    });
                });

                Route::middleware('access:EVENTCAL,CREATE')->group(function () {
                    Route::post('/store', 'store')->name('store');
                });

                Route::middleware('access:EVENTCAL,EDIT')->group(function () {
                    Route::put('/update/{id}', 'update')->name('update');
                    Route::post('/status/{id}', 'updateStatus')->name('status');
                });

                Route::middleware('access:EVENTCAL,DELETE')->group(function () {
                    Route::delete('/destroy/{id}', 'destroy')->name('destroy');
                });
            });
        });

        Route::controller(EventLocationSetupController::class)->prefix('event-calendar/setup')->name('event-calendar.setup.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/json', 'json')->name('json');
            Route::post('/store', 'store')->name('store');
            Route::put('/update/{id}', 'update')->name('update');
            Route::delete('/destroy/{id}', 'destroy')->name('destroy');
        });

        Route::controller(BookingCarSetupController::class)
            ->prefix('bookingcar/setup')
            ->name('bookingcar.setup.')
            ->group(function () {
                Route::middleware('access:BOOKINGCAR,VIEW')->group(function () {
                    Route::get('/', 'index')->name('index');

                    Route::middleware('ajax')->group(function () {
                        Route::get('/driver/json', 'jsonDriver')->name('driver.json');
                        Route::get('/driver/find/{id}', 'findDriver')->name('driver.find');

                        Route::get('/vehicle/json', 'jsonVehicle')->name('vehicle.json');
                        Route::get('/vehicle/find/{id}', 'findVehicle')->name('vehicle.find');

                        Route::get('/category/json', 'jsonCategory')->name('category.json');
                        Route::get('/category/find/{id}', 'findCategory')->name('category.find');
                    });
                });

                Route::middleware('access:BOOKINGCAR,CREATE')->group(function () {
                    Route::post('/driver/store', 'storeDriver')->name('driver.store');
                    Route::post('/vehicle/store', 'storeVehicle')->name('vehicle.store');
                    Route::post('/category/store', 'storeCategory')->name('category.store');
                });

                Route::middleware('access:BOOKINGCAR,EDIT')->group(function () {
                    Route::post('/driver/update/{id}', 'updateDriver')->name('driver.update');
                    Route::post('/vehicle/update/{id}', 'updateVehicle')->name('vehicle.update');
                    Route::post('/category/update/{id}', 'updateCategory')->name('category.update');
                });

                Route::middleware('access:BOOKINGCAR,DELETE')->group(function () {
                    Route::post('/driver/status/{id}', 'updateDriverStatus')->name('driver.status');
                    Route::post('/vehicle/status/{id}', 'updateVehicleStatus')->name('vehicle.status');
                    Route::post('/category/status/{id}', 'updateCategoryStatus')->name('category.status');
                });
            });

        Route::middleware('access:DELIVERYMSGR,VIEW')->prefix('delivery-messenger')->name('delivery-messenger.')->controller(\App\Http\Controllers\DeliveryMessengerController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/events', 'events')->name('events');
            Route::get('/list', 'listing')->name('list');
            Route::get('/jobs', 'deliveryJobs')->name('jobs');
            Route::post('/jobs/{id}/complete', 'completeDelivery')->whereNumber('id')->name('jobs.complete');
            Route::get('/assign/list', 'assignList')->name('assign.list');
            Route::get('/assign/users', 'assignUsers')->name('assign.users');
            Route::post('/assign', 'assignMessenger')->name('assign.store');
            Route::get('/import-template', 'importTemplate')->name('import.template');
            Route::get('/setup', 'setup')->name('setup');
            Route::get('/show/{hash}', 'showPage')->name('show-page');
            Route::get('/{hash}', 'show')->name('show');
        });
        Route::middleware('access:DELIVERYMSGR,CREATE')->prefix('delivery-messenger')->name('delivery-messenger.')->controller(\App\Http\Controllers\DeliveryMessengerController::class)->group(function () {
            Route::post('/', 'store')->name('store');
            Route::post('/import', 'import')->name('import');
            Route::post('/import/confirm', 'confirmImport')->name('import.confirm');
            Route::post('/{hash}/submit-approval', 'submitApproval')->name('submit-approval');
            Route::post('/{hash}/cancel', 'cancel')->name('cancel');
            Route::post('/setup', 'storeCategory')->name('category.store');
        });
        Route::post('/delivery-messenger/{hash}/approval/{action}', [\App\Http\Controllers\DeliveryMessengerController::class, 'approvalAction'])->whereIn('action', ['approve', 'revise', 'reject'])->middleware('access:DELIVERYMSGR,VIEW')->name('delivery-messenger.approval');
        Route::put('/delivery-messenger/setup/{id}', [\App\Http\Controllers\DeliveryMessengerController::class, 'updateCategory'])->whereNumber('id')->middleware('access:DELIVERYMSGR,EDIT')->name('delivery-messenger.category.update');
        Route::patch('/delivery-messenger/setup/{id}/status', [\App\Http\Controllers\DeliveryMessengerController::class, 'updateCategoryStatus'])->whereNumber('id')->middleware('access:DELIVERYMSGR,EDIT')->name('delivery-messenger.category.status');

        Route::controller(CarExpenseController::class)
            ->prefix('carexpense')
            ->name('carexpense.')
            ->group(function () {
                Route::middleware('access:CAREXPENSE,VIEW')->group(function () {
                    Route::get('/', 'index')->name('index');

                    Route::middleware('ajax')->group(function () {
                        Route::get('/json', 'json')->name('json');
                        Route::get('/show/{eid}', 'show')->name('show');
                        Route::get('/attachments/{eid}', 'getAttachments')->name('attachments');
                    });
                });

                Route::middleware('access:CAREXPENSE,CREATE')->group(function () {
                    Route::post('/store', 'store')->name('store');
                });

                Route::middleware('access:CAREXPENSE,EDIT')->group(function () {
                    Route::put('/update/{eid}', 'update')->name('update');
                });

                Route::middleware('access:CAREXPENSE,DELETE')->group(function () {
                    Route::delete('/delete/{eid}', 'destroy')->name('delete');
                });

                Route::get('/download-template', 'downloadTemplate')->name('download-template');
                Route::post('/import/preview', 'importPreview')->name('import.preview');
                Route::post('/import', 'import')->name('import');

                Route::post('/upload-attachment/{eid}', 'uploadAttachment')->name('upload-attachment');
                Route::delete('/delete-attachment/{id}', 'destroyAttachment')->name('delete-attachment');
            });

        Route::prefix('ticket')->controller(TicketController::class)->group(function () {
            Route::middleware('access:TICKET,VIEW')->group(function () {
                Route::get('/', 'index')->name('ticket');
                Route::get('/export', 'export')->name('ticket.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('ticket.json');
                    Route::get('/detail/{hash}', 'detail')->name('ticket.detail');
                    Route::get('/tracking/{hash}', 'tracking')->name('ticket.tracking');
                    Route::get('/comments/{hash}', 'comments')->name('ticket.comments');
                    Route::get('/mentionable-users/{hash}', 'mentionableUsers')->name('ticket.mentionable-users');
                    Route::get('/category-search', 'categorySearch')->name('ticket.categorySearch');
                    Route::get('/subcategory-search', 'subcategorySearch')->name('ticket.subcategorySearch');
                    Route::get('/priority-search', 'prioritySearch')->name('ticket.prioritySearch');
                    Route::get('/location-search', 'locationSearch')->name('ticket.locationSearch');
                    Route::get('/sub-location-search', 'subLocationSearch')->name('ticket.subLocationSearch');
                    Route::get('/pic-search', 'picSearch')->name('ticket.picSearch');
                    Route::get('/counts', 'counts')->name('ticket.counts');
                    Route::get('/companies-search', 'companiesSearch')->name('ticket.companiesSearch');
                    Route::get('/create-dropdown', 'createDropdown')->name('ticket.create-dropdown');
                    Route::get('/service-orders/json', 'serviceOrderJson')->name('ticket.serviceOrders.json');
                });

                Route::get('/print/{hash}', 'printTicket')->name('ticket.print');
            });

            Route::middleware('access:TICKET,CREATE')->group(function () {
                Route::post('/store', 'store')->name('ticket.store');
            });

            Route::middleware('access:TICKET,EDIT')->group(function () {
                Route::post('/update/{hash}', 'update')->name('ticket.update');
                Route::post('/cancel/{hash}', 'cancel')->name('ticket.cancel');
                Route::post('/response/{hash}', 'responseTicket')->name('ticket.response');
                Route::post('/process/{hash}', 'processTicket')->name('ticket.process');
                Route::post('/pending/{hash}', 'pendingTicket')->name('ticket.pending');
                Route::post('/envision/{hash}', 'envisionTicket')->name('ticket.envision');
                Route::post('/transfer/{hash}', 'transferTicket')->name('ticket.transfer');
                Route::post('/complete/{hash}', 'completeTicket')->name('ticket.complete');
                Route::post('/reopen/{hash}', 'reopenTicket')->name('ticket.reopen');
                Route::post('/comment/{hash}', 'comment')->name('ticket.comment');

                Route::middleware('ajax')->group(function () {
                    Route::post('/service-orders/{id}/non-aktif', 'serviceOrderNonAktif')->name('ticket.serviceOrders.nonAktif');
                });
            });
        });

        Route::controller(TicketController::class)->group(function () {
            Route::middleware('access:TICKET,VIEW')->group(function () {
                Route::get('/showticket/{eid}', 'index');
            });

            Route::middleware('access:TICKET,EDIT')->group(function () {
                Route::get('/editticket/{eid}', 'index');
                Route::get('/responseticket/{eid}', 'index');
                Route::get('/processticket/{eid}', 'index');
                Route::get('/pendingticket/{eid}', 'index');
                Route::get('/envisionticket/{eid}', 'index');
                Route::get('/transferticket/{eid}', 'index');
                Route::get('/completeticket/{eid}', 'index');
                Route::get('/reopenticket/{eid}', 'index');
            });
        });

        Route::prefix('incident-report')->controller(\App\Http\Controllers\IncidentReportController::class)->group(function () {
            Route::middleware('tir.access:OPNTINCIDENT,VIEW')->group(function () {
                Route::get('/', 'index')->name('incident-report');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('incident-report.json');
                    Route::get('/counts', 'counts')->name('incident-report.counts');
                    Route::get('/form-options', 'formOptions')->name('incident-report.form-options');
                    Route::get('/detail/{hash}', 'detail')->name('incident-report.detail');
                });
                Route::get('/pdf/{hash}', 'pdf')->name('incident-report.pdf');
            });

            Route::middleware('access:OPNTINCIDENT,CREATE')->group(function () {
                Route::post('/store', 'store')->name('incident-report.store');
            });

            // Setup page (Jenis Kejadian categories); the controller also checks the SETUP access right.
            Route::middleware('access:OPNTINCIDENT,VIEW')->group(function () {
                Route::get('/setup', 'setup')->name('incident-report.setup');
                Route::get('/setup/category-json', 'categoryJson')->name('incident-report.category-json');
                Route::post('/setup/category-store', 'categoryStore')->name('incident-report.category-store');
                Route::post('/setup/category-update/{categoryid}', 'categoryUpdate')->name('incident-report.category-update');
                Route::delete('/setup/category-destroy/{categoryid}', 'categoryDestroy')->name('incident-report.category-destroy');
            });

            Route::middleware('access:OPNTINCIDENT,EDIT')->group(function () {
                Route::post('/update/{hash}', 'update')->name('incident-report.update');
                Route::post('/submit/{hash}', 'submit')->name('incident-report.submit');
                Route::post('/progress/{hash}', 'progress')->name('incident-report.progress');
                Route::post('/attach/{hash}', 'attach')->name('incident-report.attach');
                Route::post('/cancel/{hash}', 'cancel')->name('incident-report.cancel');
            });

            // Approver decisions: the approval engine checks that the user is the active approver.
            Route::middleware('tir.access:OPNTINCIDENT,EDIT')->group(function () {
                Route::post('/approve/{hash}', 'approve')->name('incident-report.approve');
                Route::post('/revise/{hash}', 'revise')->name('incident-report.revise');
                Route::post('/reject/{hash}', 'reject')->name('incident-report.reject');
                Route::get('/approver-options/{hash}', 'approverOptions')->name('incident-report.approver-options');
                Route::post('/add-approver/{hash}', 'addApprover')->name('incident-report.add-approver');
            });
        });

        // Deep links: the list page with the create / edit / show modal opened.
        Route::get('/createincidentreport', [\App\Http\Controllers\IncidentReportController::class, 'index'])
            ->defaults('mode', 'create')->middleware('access:OPNTINCIDENT,CREATE');
        Route::get('/createincidentreport/{eid}', [\App\Http\Controllers\IncidentReportController::class, 'index'])
            ->defaults('mode', 'edit')->middleware('access:OPNTINCIDENT,EDIT');
        Route::get('/showcreateincidentreport/{eid}', [\App\Http\Controllers\IncidentReportController::class, 'index'])
            ->defaults('mode', 'show')->middleware('tir.access:OPNTINCIDENT,VIEW');
        // older links already sent by email / notification
        Route::get('/showincidentreport/{eid}', [\App\Http\Controllers\IncidentReportController::class, 'index'])
            ->defaults('mode', 'show')->middleware('tir.access:OPNTINCIDENT,VIEW');

        Route::prefix('oprteknik-ticket')->controller(EngTicketController::class)->group(function () {
            Route::middleware('access:OPRTIKET,VIEW')->group(function () {
                Route::get('/', 'index')->name('oprteknik-ticket');
                Route::get('/export', 'export')->name('oprteknik-ticket.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('oprteknik-ticket.json');
                    Route::get('/calendar-json', 'calendarJson')->name('oprteknik-ticket.calendar-json');
                    Route::get('/pending-approval-json', 'pendingApprovalJson')->name('oprteknik-ticket.pending-approval-json');
                    Route::get('/detail/{hash}', 'detail')->name('oprteknik-ticket.detail');
                    Route::get('/tracking/{hash}', 'tracking')->name('oprteknik-ticket.tracking');
                    Route::get('/comments/{hash}', 'comments')->name('oprteknik-ticket.comments');
                    Route::get('/mentionable-users/{hash}', 'mentionableUsers')->name('oprteknik-ticket.mentionable-users');
                    Route::get('/category-search', 'categorySearch')->name('oprteknik-ticket.categorySearch');
                    Route::get('/subcategory-search', 'subcategorySearch')->name('oprteknik-ticket.subcategorySearch');
                    Route::get('/issue-summary-search', 'issueSummarySearch')->name('oprteknik-ticket.issueSummarySearch');
                    Route::get('/priority-search', 'prioritySearch')->name('oprteknik-ticket.prioritySearch');
                    Route::get('/location-search', 'locationSearch')->name('oprteknik-ticket.locationSearch');
                    Route::get('/sub-location-search', 'subLocationSearch')->name('oprteknik-ticket.subLocationSearch');
                    Route::get('/pic-search', 'picSearch')->name('oprteknik-ticket.picSearch');
                    Route::get('/counts', 'counts')->name('oprteknik-ticket.counts');
                    Route::get('/companies-search', 'companiesSearch')->name('oprteknik-ticket.companiesSearch');
                    Route::get('/create-dropdown', 'createDropdown')->name('oprteknik-ticket.create-dropdown');
                });

                Route::get('/print/{hash}', 'printTicket')->name('oprteknik-ticket.print');
            });

            Route::middleware('access:OPRTIKET,CREATE')->group(function () {
                Route::post('/store', 'store')->name('oprteknik-ticket.store');
            });

            Route::middleware('access:OPRTIKET,EDIT')->group(function () {
                Route::post('/update/{hash}', 'update')->name('oprteknik-ticket.update');
                Route::post('/cancel/{hash}', 'cancel')->name('oprteknik-ticket.cancel');
                Route::post('/response/{hash}', 'responseTicket')->name('oprteknik-ticket.response');
                Route::post('/approve/{hash}', 'approveTicket')->name('oprteknik-ticket.approve');
                Route::post('/reject/{hash}', 'rejectTicket')->name('oprteknik-ticket.reject');
                Route::post('/revise/{hash}', 'reviseTicket')->name('oprteknik-ticket.revise');
                Route::post('/process/{hash}', 'processTicket')->name('oprteknik-ticket.process');
                Route::post('/pending/{hash}', 'pendingTicket')->name('oprteknik-ticket.pending');
                Route::post('/transfer/{hash}', 'transferTicket')->name('oprteknik-ticket.transfer');
                Route::post('/complete/{hash}', 'completeTicket')->name('oprteknik-ticket.complete');
                Route::post('/reopen/{hash}', 'reopenTicket')->name('oprteknik-ticket.reopen');
                Route::post('/comment/{hash}', 'comment')->name('oprteknik-ticket.comment');
            });
        });

        Route::controller(EngTicketController::class)->group(function () {
            Route::middleware('access:OPRTIKET,VIEW')->group(function () {
                Route::get('/showoprtekticket/{eid}', 'index');
            });

            Route::middleware('access:OPRTIKET,EDIT')->group(function () {
                Route::get('/editoprtekticket/{eid}', 'index');
                Route::get('/responseoprtekticket/{eid}', 'index');
                Route::get('/approveoprtekticket/{eid}', 'index');
                Route::get('/processoprtekticket/{eid}', 'index');
                Route::get('/pendingoprtekticket/{eid}', 'index');
                Route::get('/transferoprtekticket/{eid}', 'index');
                Route::get('/completeoprtekticket/{eid}', 'index');
                Route::get('/reopenoprtekticket/{eid}', 'index');
            });
        });

        Route::prefix('ticket-setup')->controller(TicketSetupController::class)->group(function () {
            Route::get('/', 'index')->name('ticketsetup');

            Route::middleware('ajax')->group(function () {
                Route::get('/type-json', 'typeJson')->name('ticketsetup.typeJson');
                Route::get('/category-json', 'categoryJson')->name('ticketsetup.categoryJson');
                Route::get('/subcategory-json', 'subcategoryJson')->name('ticketsetup.subcategoryJson');
                Route::get('/priority-json', 'priorityJson')->name('ticketsetup.priorityJson');
                Route::get('/dept-json', 'deptJson')->name('ticketsetup.deptJson');

                Route::get('/wa-setting-json', 'waSettingJson')->name('ticketsetup.waSettingJson');

                Route::get('/category-by-type/{ticket_type}', 'categoryByType')->name('ticketsetup.categoryByType');
                Route::get('/subcategory-by-category/{ticket_categoryid}', 'subcategoryByCategory')->name('ticketsetup.subcategoryByCategory');
                Route::get('/priority-by-category/{ticket_categoryid}', 'priorityByCategory')->name('ticketsetup.priorityByCategory');
            });

            Route::post('/store-type', 'storeType')->name('ticketsetup.storeType');
            Route::put('/update-type/{ticket_type}', 'updateType')->name('ticketsetup.updateType');
            Route::delete('/destroy-type/{ticket_type}', 'destroyType')->name('ticketsetup.destroyType');

            Route::post('/store-category', 'storeCategory')->name('ticketsetup.storeCategory');
            Route::put('/update-category/{ticket_categoryid}', 'updateCategory')->name('ticketsetup.updateCategory');
            Route::delete('/destroy-category/{ticket_categoryid}', 'destroyCategory')->name('ticketsetup.destroyCategory');

            Route::post('/store-subcategory', 'storeSubcategory')->name('ticketsetup.storeSubcategory');
            Route::put('/update-subcategory/{ticket_subcategoryid}', 'updateSubcategory')->name('ticketsetup.updateSubcategory');
            Route::delete('/destroy-subcategory/{ticket_subcategoryid}', 'destroySubcategory')->name('ticketsetup.destroySubcategory');

            Route::post('/store-priority', 'storePriority')->name('ticketsetup.storePriority');
            Route::put('/update-priority/{id}', 'updatePriority')->name('ticketsetup.updatePriority');
            Route::delete('/destroy-priority/{id}', 'destroyPriority')->name('ticketsetup.destroyPriority');

            Route::post('/store-dept', 'storeDept')->name('ticketsetup.storeDept');
            Route::put('/update-dept/{id}', 'updateDept')->name('ticketsetup.updateDept');
            Route::delete('/destroy-dept/{id}', 'destroyDept')->name('ticketsetup.destroyDept');

            Route::post('/store-wa-setting', 'storeWaSetting')->name('ticketsetup.storeWaSetting');
            Route::put('/update-wa-setting/{id}', 'updateWaSetting')->name('ticketsetup.updateWaSetting');
            Route::delete('/destroy-wa-setting/{id}', 'destroyWaSetting')->name('ticketsetup.destroyWaSetting');
        });

        Route::prefix('legal-agreement')->controller(LegalAgreementController::class)->group(function () {
            Route::middleware('access:LEGALAGREEMENT,VIEW')->group(function () {
                Route::get('/', 'index')->name('legal-agreement');
                Route::get('/export', 'export')->name('legal-agreement.export');
                Route::get('/jobs/export', 'jobsExport')->name('legal-agreement.jobs.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('legal-agreement.json');
                    Route::get('/jobs/json', 'jobsJson')->name('legal-agreement.jobs.json');
                    Route::get('/detail/{hash}', 'detail')->name('legal-agreement.detail');
                    Route::get('/tracking/{hash}', 'tracking')->name('legal-agreement.tracking');
                    Route::get('/comments/{hash}', 'comments')->name('legal-agreement.comments');
                    Route::get('/mentionable-users/{hash}', 'mentionableUsers')->name('legal-agreement.mentionable-users');
                    Route::get('/pic-search', 'picSearch')->name('legal-agreement.picSearch');
                    Route::get('/counts', 'counts')->name('legal-agreement.counts');
                    Route::get('/companies-search', 'companiesSearch')->name('legal-agreement.companiesSearch');
                    Route::get('/create-dropdown', 'createDropdown')->name('legal-agreement.create-dropdown');
                });

                Route::get('/print/{hash}', 'printAgreement')->name('legal-agreement.print');
            });

            Route::middleware('access:LEGALAGREEMENT,CREATE')->group(function () {
                Route::post('/store', 'store')->name('legal-agreement.store');
            });

            Route::middleware('access:LEGALAGREEMENT,EDIT')->group(function () {
                Route::post('/update/{hash}', 'update')->name('legal-agreement.update');
                Route::post('/hold/{hash}', 'holdAgreement')->name('legal-agreement.hold');
                Route::post('/activate/{hash}', 'activateAgreement')->name('legal-agreement.activate');
                Route::post('/complete/{hash}', 'completeAgreement')->name('legal-agreement.complete');
                Route::post('/jobs/complete/{hash}', 'completeOthersJob')->name('legal-agreement.jobs.complete');
                Route::post('/jobs/cancel/{hash}', 'cancelJob')->name('legal-agreement.jobs.cancel');
                Route::post('/revert/{hash}', 'revertAgreement')->name('legal-agreement.revert');
                Route::post('/cancel/{hash}', 'cancelAgreement')->name('legal-agreement.cancel');
                Route::post('/comment/{hash}', 'comment')->name('legal-agreement.comment');
            });
        });

        Route::controller(LegalAgreementController::class)->group(function () {
            Route::middleware('access:LEGALAGREEMENT,VIEW')->group(function () {
                Route::get('/show-legal-agreement/{eid}', 'index');
            });

            Route::middleware('access:LEGALAGREEMENT,EDIT')->group(function () {
                Route::get('/edit-legal-agreement/{eid}', 'index');
                Route::get('/hold-legal-agreement/{eid}', 'index');
                Route::get('/activate-legal-agreement/{eid}', 'index');
                Route::get('/complete-legal-agreement/{eid}', 'index');
            });
        });

        Route::prefix('legal-new-agreement')->controller(LegalNewAgreementController::class)->group(function () {
            Route::middleware('access:PSMOLA,VIEW')->group(function () {
                Route::get('/psm-ola', 'psmOla')->name('legal-new-agreement.psm-ola');
                Route::get('/psm-ola/jobs/export', 'jobsExport')->name('legal-new-agreement.jobs.export');
                Route::get('/psm-ola/active/export', 'activeExport')->name('legal-new-agreement.active.export');
                Route::get('/psm-ola/routing/export', 'routingExport')->name('legal-new-agreement.routing.export');
                Route::get('/psm-ola/completed/export', 'completedExport')->name('legal-new-agreement.completed.export');
                Route::get('/psm-ola/cancelled/export', 'cancelledExport')->name('legal-new-agreement.cancelled.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/psm-ola/jobs/json', 'jobsJson')->name('legal-new-agreement.jobs.json');
                    Route::get('/psm-ola/active/json', 'activeJson')->name('legal-new-agreement.active.json');
                    Route::get('/psm-ola/routing/json', 'routingJson')->name('legal-new-agreement.routing.json');
                    Route::get('/psm-ola/completed/json', 'completedJson')->name('legal-new-agreement.completed.json');
                    Route::get('/psm-ola/cancelled/json', 'cancelledJson')->name('legal-new-agreement.cancelled.json');
                    Route::get('/psm-ola/draft/json', 'draftJson')->name('legal-new-agreement.draft.json');
                    Route::get('/psm-ola/follow-up/json', 'followUpJson')->name('legal-new-agreement.follow-up.json');
                    Route::get('/psm-ola/view/{eid}', 'viewPsmOla')->name('legal-new-agreement.psm-ola.view');
                    Route::get('/psm-ola/pic-search', 'picSearch')->name('legal-new-agreement.psm-ola.pic-search');
                });
            });

            Route::middleware('access:PSMOLA,EDIT')->group(function () {
                Route::get('/psm-ola/edit/{eid}', 'editPsmOla')->middleware('ajax')->name('legal-new-agreement.psm-ola.edit');
                Route::post('/psm-ola/update/{eid}', 'updatePsmOla')->name('legal-new-agreement.psm-ola.update');
                Route::post('/psm-ola/attachment/{eid}', 'uploadPsmOlaAttachment')->name('legal-new-agreement.psm-ola.attachment');
            });

            Route::middleware('access:PSMOLA,CREATE')->group(function () {
                // Modal body (HTML fragment) — ajax only.
                Route::get('/psm-ola/create/{eid}', 'createPsmOla')->middleware('ajax')->name('legal-new-agreement.psm-ola.create');
                Route::post('/psm-ola/store/{eid}', 'storePsmOla')->name('legal-new-agreement.psm-ola.store');
            });

            // Addendum: same screens as PSM / OLA (the controller picks the type from the URL).
            Route::middleware('access:ADDENDUM,VIEW')->group(function () {
                Route::get('/addendum', 'addendum')->name('legal-new-agreement.addendum');
                Route::get('/addendum/jobs/export', 'jobsExport')->name('legal-new-agreement.addendum.jobs.export');
                Route::get('/addendum/active/export', 'activeExport')->name('legal-new-agreement.addendum.active.export');
                Route::get('/addendum/routing/export', 'routingExport')->name('legal-new-agreement.addendum.routing.export');
                Route::get('/addendum/completed/export', 'completedExport')->name('legal-new-agreement.addendum.completed.export');
                Route::get('/addendum/cancelled/export', 'cancelledExport')->name('legal-new-agreement.addendum.cancelled.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/addendum/jobs/json', 'jobsJson')->name('legal-new-agreement.addendum.jobs.json');
                    Route::get('/addendum/psm-ola/json', 'addendumPsmOlaJson')->name('legal-new-agreement.addendum.psm-ola.json');
                    Route::get('/addendum/active/json', 'activeJson')->name('legal-new-agreement.addendum.active.json');
                    Route::get('/addendum/routing/json', 'routingJson')->name('legal-new-agreement.addendum.routing.json');
                    Route::get('/addendum/completed/json', 'completedJson')->name('legal-new-agreement.addendum.completed.json');
                    Route::get('/addendum/cancelled/json', 'cancelledJson')->name('legal-new-agreement.addendum.cancelled.json');
                    Route::get('/addendum/draft/json', 'draftJson')->name('legal-new-agreement.addendum.draft.json');
                    Route::get('/addendum/follow-up/json', 'followUpJson')->name('legal-new-agreement.addendum.follow-up.json');
                    Route::get('/addendum/view/{eid}', 'viewPsmOla')->name('legal-new-agreement.addendum.view');
                    Route::get('/addendum/pic-search', 'picSearch')->name('legal-new-agreement.addendum.pic-search');
                });
            });

            Route::middleware('access:ADDENDUM,EDIT')->group(function () {
                Route::get('/addendum/edit/{eid}', 'editPsmOla')->middleware('ajax')->name('legal-new-agreement.addendum.edit');
                Route::post('/addendum/update/{eid}', 'updatePsmOla')->name('legal-new-agreement.addendum.update');
                Route::post('/addendum/attachment/{eid}', 'uploadPsmOlaAttachment')->name('legal-new-agreement.addendum.attachment');
            });

            Route::middleware('access:ADDENDUM,CREATE')->group(function () {
                Route::get('/addendum/create/{eid}', 'createPsmOla')->middleware('ajax')->name('legal-new-agreement.addendum.create');
                // Deep link to the create modal (?src=psm when started from a PSM / OLA): the Addendum page with it opened.
                Route::get('/addendum/create-agreement/{eid}', 'addendumCreateLink')->name('legal-new-agreement.addendum.create-agreement');
                Route::post('/addendum/store/{eid}', 'storePsmOla')->name('legal-new-agreement.addendum.store');
            });

            // Creator / PIC Legal only (checked in the controller), so VIEW is enough here.
            Route::post('/addendum/documents/{eid}', 'updatePsmOlaDocuments')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.documents');
            Route::post('/addendum/process/{eid}', 'updatePsmOlaProcess')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.process');
            Route::post('/addendum/activate/{eid}', 'activatePsmOla')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.activate');
            Route::post('/addendum/complete/{eid}', 'completePsmOla')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.complete');
            Route::post('/addendum/cancel/{eid}', 'cancelPsmOla')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.cancel');
            Route::post('/addendum/reopen/{eid}', 'reopenPsmOla')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.reopen');
            Route::post('/addendum/revoke/{eid}', 'revokePsmOla')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.revoke');
            Route::post('/addendum/attachment/{eid}/delete', 'deletePsmOlaAttachment')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.attachment.delete');
            Route::get('/addendum/{eid}', 'psmOlaView')
                ->where('eid', '[A-Za-z0-9]+')
                ->middleware('access:ADDENDUM,VIEW')
                ->name('legal-new-agreement.addendum.show');

            // Others: same screens as Addendum (the controller picks the type from the URL), without Routing.
            Route::middleware('access:OTHERS,VIEW')->group(function () {
                Route::get('/others', 'others')->name('legal-new-agreement.others');
                Route::get('/others/jobs/export', 'jobsExport')->name('legal-new-agreement.others.jobs.export');
                Route::get('/others/active/export', 'activeExport')->name('legal-new-agreement.others.active.export');
                Route::get('/others/routing/export', 'routingExport')->name('legal-new-agreement.others.routing.export');
                Route::get('/others/completed/export', 'completedExport')->name('legal-new-agreement.others.completed.export');
                Route::get('/others/cancelled/export', 'cancelledExport')->name('legal-new-agreement.others.cancelled.export');

                Route::middleware('ajax')->group(function () {
                    Route::get('/others/jobs/json', 'jobsJson')->name('legal-new-agreement.others.jobs.json');
                    Route::get('/others/psm-ola/json', 'addendumPsmOlaJson')->name('legal-new-agreement.others.psm-ola.json');
                    Route::get('/others/active/json', 'activeJson')->name('legal-new-agreement.others.active.json');
                    Route::get('/others/routing/json', 'routingJson')->name('legal-new-agreement.others.routing.json');
                    Route::get('/others/completed/json', 'completedJson')->name('legal-new-agreement.others.completed.json');
                    Route::get('/others/cancelled/json', 'cancelledJson')->name('legal-new-agreement.others.cancelled.json');
                    Route::get('/others/draft/json', 'draftJson')->name('legal-new-agreement.others.draft.json');
                    Route::get('/others/view/{eid}', 'viewPsmOla')->name('legal-new-agreement.others.view');
                    Route::get('/others/pic-search', 'picSearch')->name('legal-new-agreement.others.pic-search');
                });
            });

            Route::middleware('access:OTHERS,EDIT')->group(function () {
                Route::get('/others/edit/{eid}', 'editPsmOla')->middleware('ajax')->name('legal-new-agreement.others.edit');
                Route::post('/others/update/{eid}', 'updatePsmOla')->name('legal-new-agreement.others.update');
                Route::post('/others/attachment/{eid}', 'uploadPsmOlaAttachment')->name('legal-new-agreement.others.attachment');
            });

            Route::middleware('access:OTHERS,CREATE')->group(function () {
                Route::get('/others/create/{eid}', 'createPsmOla')->middleware('ajax')->name('legal-new-agreement.others.create');
                // Deep link to the create modal (?src=psm when started from a PSM / OLA): the Others page with it opened.
                Route::get('/others/create-agreement/{eid}', 'addendumCreateLink')->name('legal-new-agreement.others.create-agreement');
                Route::post('/others/store/{eid}', 'storePsmOla')->name('legal-new-agreement.others.store');
            });

            // Creator / PIC Legal only (checked in the controller), so VIEW is enough here.
            Route::post('/others/documents/{eid}', 'updatePsmOlaDocuments')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.documents');
            Route::post('/others/process/{eid}', 'updatePsmOlaProcess')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.process');
            Route::post('/others/activate/{eid}', 'activatePsmOla')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.activate');
            Route::post('/others/complete/{eid}', 'completePsmOla')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.complete');
            Route::post('/others/cancel/{eid}', 'cancelPsmOla')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.cancel');
            Route::post('/others/reopen/{eid}', 'reopenPsmOla')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.reopen');
            Route::post('/others/revoke/{eid}', 'revokePsmOla')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.revoke');
            Route::post('/others/attachment/{eid}/delete', 'deletePsmOlaAttachment')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.attachment.delete');
            Route::get('/others/{eid}', 'psmOlaView')
                ->where('eid', '[A-Za-z0-9]+')
                ->middleware('access:OTHERS,VIEW')
                ->name('legal-new-agreement.others.show');

            // Creator-only (checked in the controller), so VIEW is enough here.
            Route::post('/psm-ola/documents/{eid}', 'updatePsmOlaDocuments')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.documents');
            Route::post('/psm-ola/activate/{eid}', 'activatePsmOla')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.activate');
            Route::post('/psm-ola/complete/{eid}', 'completePsmOla')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.complete');
            Route::post('/psm-ola/cancel/{eid}', 'cancelPsmOla')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.cancel');
            Route::post('/psm-ola/reopen/{eid}', 'reopenPsmOla')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.reopen');
            Route::post('/psm-ola/revoke/{eid}', 'revokePsmOla')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.revoke');
            Route::post('/psm-ola/attachment/{eid}/delete', 'deletePsmOlaAttachment')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.attachment.delete');
            Route::post('/psm-ola/process/{eid}', 'updatePsmOlaProcess')
                ->middleware('access:PSMOLA,VIEW')
                ->name('legal-new-agreement.psm-ola.process');

            // Deep link to the view modal: same PSM/OLA page, modal opened for
            // {eid}. Last so the fixed paths above (psm-ola, addendum, others) win.
            Route::middleware('access:PSMOLA,VIEW')->group(function () {
                Route::get('/{eid}', 'psmOlaView')->where('eid', '[A-Za-z0-9]+')->name('legal-new-agreement.psm-ola.show');
            });
        });

        // Deep link to the create modal: same PSM/OLA page, modal opened for {eid}.
        Route::middleware('access:PSMOLA,CREATE')->group(function () {
            Route::get('/create-agreement/{eid}', [LegalNewAgreementController::class, 'psmOla'])->name('create-agreement');
        });

        Route::prefix('luckydraw-setup')->controller(LuckydrawSetupController::class)->group(function () {
            Route::middleware('access:EVENTSETUP,VIEW')->group(function () {
                Route::get('/', 'index')->name('luckydrawsetup');

                Route::middleware('ajax')->group(function () {
                    Route::get('/event-json', 'eventJson')->name('luckydrawsetup.eventJson');
                    Route::get('/prize-json', 'prizeJson')->name('luckydrawsetup.prizeJson');
                });
            });

            Route::middleware('access:EVENTSETUP,CREATE')->group(function () {
                Route::post('/store-event', 'storeEvent')->name('luckydrawsetup.storeEvent');
                Route::post('/store-prize', 'storePrize')->name('luckydrawsetup.storePrize');
            });

            Route::middleware('access:EVENTSETUP,EDIT')->group(function () {
                Route::put('/update-event/{event_id}', 'updateEvent')->name('luckydrawsetup.updateEvent');
                Route::put('/update-prize/{prize_id}', 'updatePrize')->name('luckydrawsetup.updatePrize');
            });

            Route::middleware('access:EVENTSETUP,DELETE')->group(function () {
                Route::delete('/destroy-event/{event_id}', 'destroyEvent')->name('luckydrawsetup.destroyEvent');
                Route::delete('/destroy-prize/{prize_id}', 'destroyPrize')->name('luckydrawsetup.destroyPrize');
            });
        });

        Route::prefix('spinwheel')->controller(SpinwheelController::class)->group(function () {
            Route::middleware('access:SPINWHEELS,VIEW')->group(function () {
                Route::get('/', 'index')->name('spinwheel');
                Route::get('/live', 'liveDisplay')->name('spinwheel.live');
                Route::get('/download-template', 'downloadTemplate')->name('spinwheel.downloadTemplate');

                Route::middleware('ajax')->group(function () {
                    Route::get('/prizes/{event_id}', 'prizesByEvent')->name('spinwheel.prizesByEvent');
                    Route::get('/summary/{event_id}', 'summary')->name('spinwheel.summary');
                    Route::get('/winner-json', 'winnerJson')->name('spinwheel.winnerJson');
                    Route::get('/current-draw/{event_id}', 'currentDraw')->name('spinwheel.currentDraw');
                    Route::get('/active-event', 'activeEventStatus')->name('spinwheel.activeEventStatus');
                });

                Route::post('/pick-candidates', 'pickCandidates')->name('spinwheel.pickCandidates');
            });

            Route::middleware('access:SPINWHEELS,CREATE')->group(function () {
                Route::post('/import-preview', 'importPreview')->name('spinwheel.importPreview');
                Route::post('/import', 'import')->name('spinwheel.import');
                Route::post('/confirm-winner', 'confirmWinner')->name('spinwheel.confirmWinner');
                Route::post('/reject-candidate', 'rejectCandidate')->name('spinwheel.rejectCandidate');
                Route::post('/save-settings', 'saveSettings')->name('spinwheel.saveSettings');
                Route::post('/go-live', 'goLive')->name('spinwheel.goLive');
                Route::post('/end-live', 'endLive')->name('spinwheel.endLive');
            });
        });

        Route::prefix('access-request')->controller(AccessRequestController::class)->group(function () {
            Route::middleware('access:ACCESSREQUEST,VIEW')->group(function () {
                Route::get('/', 'index')->name('accessrequest');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('access-request.json');
                    Route::get('/detail/{hash}', 'detail')->name('access-request.detail');
                    Route::get('/tracking/{hash}', 'tracking')->name('access-request.tracking');
                    Route::get('/comments/{hash}', 'comments')->name('access-request.comments');
                    Route::get('/mentionable-users/{hash}', 'mentionableUsers')->name('access-request.mentionable-users');
                    Route::get('/category-search', 'categorySearch')->name('access-request.category-search');
                });

                Route::get('/print/{hash}', 'print')->name('access-request.print');
            });

            Route::middleware('access:ACCESSREQUEST,CREATE')->group(function () {
                Route::post('/store', 'store')->name('access-request.store');
            });

            Route::middleware('access:ACCESSREQUEST,EDIT')->group(function () {
                Route::post('/update/{hash}', 'update')->name('access-request.update');
                Route::post('/cancel/{hash}', 'cancel')->name('access-request.cancel');

                Route::post('/upload-attachment', 'uploadAttachment')->name('access-request.upload-attachment');

                Route::post('/approve/{docid}', 'approve')->name('access-request.approve');
                Route::post('/reject/{docid}', 'reject')->name('access-request.reject');
                Route::post('/revise/{docid}', 'revise')->name('access-request.revise');

                Route::post('/process-hardware/{hash}', 'processHardware')->name('access-request.process-hardware');
                Route::post('/process-software/{hash}', 'processSoftware')->name('access-request.process-software');

                Route::post('/comment/{hash}', 'comment')->name('access-request.comment');
            });
        });

        Route::controller(AccessRequestController::class)->group(function () {
            Route::middleware('access:ACCESSREQUEST,VIEW')->group(function () {
                Route::get('/showaccessrequest/{eid}', 'index');
            });

            Route::middleware('access:ACCESSREQUEST,EDIT')->group(function () {
                Route::get('/editaccessrequest/{eid}', 'index');
                Route::get('/processhardwareaccess/{eid}', 'index');
                Route::get('/processsoftwareaccess/{eid}', 'index');
            });
        });

        Route::controller(MeetingController::class)->group(function () {
            Route::middleware('access:MEETING,VIEW')->group(function () {
                Route::get('/meeting', 'index')->name('meeting');
                Route::get('/inforoom_{id}', 'getRoom');
                Route::get('/meetinglist/json', 'json')->name('meetinglist.json');
                Route::get('/calendar-json', 'calendarJson')->name('meeting.calendarJson');
                Route::get('/meeting-participants', 'participants')->name('meeting.participants');
                Route::get('/get-accessories/{id}', 'getAccessories');
                Route::get('/meetingteams', 'MeetingTeams')->name('meetingteams');
                Route::get('/teamslist/json', 'jsonTeams')->name('teamslist.json');
            });

            Route::middleware('access:MEETING,CREATE')->group(function () {
                Route::post('/savemeeting', 'storeMeeting')->name('meeting.store');
                Route::post('/saveteams', 'storeTeams')->name('teams.store');
            });

            Route::middleware('access:MEETING,EDIT')->group(function () {
                Route::put('/updatemeeting/{id}', 'updateMeeting')->name('updatemeeting');
                Route::put('/updateteams/{id}', 'updateTeams');
                Route::post('/update-zoom/{id}', 'updateZoomLink');
            });

            Route::middleware('access:MEETING,DELETE')->group(function () {
                Route::post('/cancel-meeting/{id}', 'cancelMeeting');
            });
        });

        Route::controller(MeetingRoomSetupController::class)->prefix('meetingroom/setup')->name('meetingroom.setup.')->group(function () {
            Route::get('/', 'index')->name('index');

            Route::get('/room/json', 'jsonRoom')->name('room.json');
            Route::get('/room/find/{id}', 'findRoom')->name('room.find');

            Route::post('/room/store', 'storeRoom')->name('room.store');
            Route::post('/room/update/{id}', 'updateRoom')->name('room.update');
            Route::post('/room/status/{id}', 'updateRoomStatus')->name('room.status');

            Route::get('/room/access/{roomId}', 'getRoomAccess')->name('room.access.get');
            Route::post('/room/access/{roomId}', 'saveRoomAccess')->name('room.access.save');

            Route::get('/accessories/json', 'jsonAccessories')->name('accessories.json');
            Route::get('/accessories/find/{id}', 'findAccessories')->name('accessories.find');

            Route::post('/accessories/store', 'storeAccessories')->name('accessories.store');
            Route::post('/accessories/update/{id}', 'updateAccessories')->name('accessories.update');
            Route::post('/accessories/status/{id}', 'updateAccessoriesStatus')->name('accessories.status');
            Route::post('/accessories/provider-status/{id}', 'updateAccessoriesProviderStatus')->name('accessories.provider-status');

            Route::get('/dateblock/json', 'jsonDateBlock')->name('dateblock.json');
            Route::get('/dateblock/find/{id}', 'findDateBlock')->name('dateblock.find');

            Route::post('/dateblock/store', 'storeDateBlock')->name('dateblock.store');
            Route::post('/dateblock/update/{id}', 'updateDateBlock')->name('dateblock.update');
            Route::post('/dateblock/status/{id}', 'updateDateBlockStatus')->name('dateblock.status');
        });

        Route::prefix('it-recommendation')->controller(ItRecommendationController::class)->group(function () {
            Route::middleware('access:ITRECOMMENDATION,VIEW')->group(function () {
                Route::get('/', 'index')->name('it-recommendation');

                Route::middleware('ajax')->group(function () {
                    Route::get('/json', 'json')->name('it-recommendation.json');
                    Route::get('/detail/{hash}', 'detail')->name('it-recommendation.detail');
                    Route::get('/tracking/{hash}', 'tracking')->name('it-recommendation.tracking');
                    Route::get('/comments/{docid}', 'comments')->name('it-recommendation.comments');
                    Route::get('/mentionable-users/{hash}', 'mentionableUsers')->name('it-recommendation.mentionable-users');
                    Route::get('/inventory-search', 'inventorySearch')->name('it-recommendation.inventory-search');
                    Route::get('/ticket-search', 'ticketSearch')->name('it-recommendation.ticket-search');
                });

                Route::get('/print/{hash}', 'print')->name('it-recommendation.print');
            });

            Route::middleware('access:ITRECOMMENDATION,CREATE')->group(function () {
                Route::post('/store', 'store')->name('it-recommendation.store');
            });

            Route::middleware('access:ITRECOMMENDATION,EDIT')->group(function () {
                Route::put('/update/{hash}', 'update')->name('it-recommendation.update');
                Route::post('/cancel/{hash}', 'cancel')->name('it-recommendation.cancel');
                Route::post('/process/{hash}', 'process')->name('it-recommendation.process');
                Route::post('/upload-attachment/{hash}', 'uploadAttachment')
                    ->name('it-recommendation.upload-attachment');

                Route::post('/it-revise/{hash}', 'itRevise')->name('it-recommendation.it-revise');
                Route::post('/it-reject/{hash}', 'itReject')->name('it-recommendation.it-reject');
                Route::post('/approve/{docid}', 'approve')->name('it-recommendation.approve');
                Route::post('/reject/{docid}', 'reject')->name('it-recommendation.reject');
                Route::post('/revise/{docid}', 'revise')->name('it-recommendation.revise');
                Route::post('/comment/{hash}', 'comment')->name('it-recommendation.comment');
            });

            Route::middleware('access:ITRECOMMENDATION,DELETE')->group(function () {
                Route::delete('/delete-attachment/{attachment}', 'deleteAttachment')
                    ->name('it-recommendation.delete-attachment');
            });
        });

        Route::controller(ItRecommendationController::class)->group(function () {
            Route::middleware('access:ITRECOMMENDATION,VIEW')->group(function () {
                Route::get('/showitrecommendation/{eid}', 'index');
            });

            Route::middleware('access:ITRECOMMENDATION,EDIT')->group(function () {
                Route::get('/edititrecommendation/{eid}', 'index');
                Route::get('/processitrecommendation/{eid}', 'index');
                Route::get('/edit-processitrecommendation/{eid}', 'index');
            });

            Route::middleware('access:ITRECOMMENDATION,CREATE')->group(function () {
                Route::get('/createitrecommendation', 'index');
            });
        });

        Route::prefix('gm-report')
            ->controller(GmReportController::class)
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->middleware('access:REPORTGM,VIEW')->name('reportgm');

                // API endpoints
                Route::get('/api/companies', 'companies')->name('gm.companies');
                Route::get('/api/budget-summary', 'budgetSummary')->name('gm.budget-summary');
                Route::get('/api/budget-by-company', 'budgetByCompany')->name('gm.budget-by-company');
                Route::get('/api/budget-by-department', 'budgetByDepartment')->name('gm.budget-by-department');
                Route::get('/api/budget-by-activity', 'budgetByActivity')->name('gm.budget-by-activity');
                Route::get('/api/budget-years', 'budgetYears')->name('gm.budget-years');
                Route::get('/api/departments', 'departments')->name('gm.departments');
                Route::get('/api/budget-by-month', 'budgetByMonth')->name('gm.budget-by-month');
                Route::get('/api/section-last-updated', 'sectionLastUpdated')->name('gm.section-last-updated');

                // Isort API endpoints
                Route::get('/api/isort-summary', 'isortSummary')->name('gm.isort-summary');
                Route::get('/api/isort-kaizen-by-type', 'isortKaizenByType')->name('gm.isort-kaizen-by-type');
                Route::get('/api/isort-incidents', 'isortIncidentsByName')->name('gm.isort-incidents');
                Route::get('/api/isort-dept-summary', 'isortDeptSummary')->name('gm.isort-dept-summary');
                Route::get('/api/isort-available-depts', 'isortAvailableDepts')->name('gm.isort-available-depts');
                Route::get('/api/isort-monthly-trend', 'isortMonthlyTrend')->name('gm.isort-monthly-trend');
                Route::get('/api/isort-top-areas', 'isortTopAreas')->name('gm.isort-top-areas');
                Route::get('/api/isort-detail', 'isortDetail')->name('gm.isort-detail');

                // Parking API endpoints
                Route::get('/api/parking-sites', 'parkingSites')->name('gm.parking-sites');

                // PG Card API endpoints
                Route::get('/api/pgcard-top-customers', 'pgcardTopCustomers')->name('gm.pgcard-top-customers');
                Route::get('/api/pgcard-top-tenants', 'pgcardTopTenants')->name('gm.pgcard-top-tenants');
                Route::get('/api/pgcard-kpi-summary', 'pgcardKpiSummary')->name('gm.pgcard-kpi-summary');
                Route::get('/api/pgcard-monthly-trend', 'pgcardMonthlyTrend')->name('gm.pgcard-monthly-trend');
                Route::get('/api/pgcard-coupon-styw', 'pgcardCouponStyw')->name('gm.pgcard-coupon-styw');
                Route::get('/api/pgcard-coupon-styw-compare', 'pgcardCouponStywCompare')->name('gm.pgcard-coupon-styw-compare');
                Route::get('/api/pgcard-campaign-samples', 'pgcardCampaignSamples')->name('gm.pgcard-campaign-samples');

                // Parking - Valet API endpoints
                Route::get('/api/valet-kpi-summary', 'valetKpiSummary')->name('gm.valet-kpi-summary');
                Route::get('/api/valet-voucher-redemption', 'valetVoucherRedemption')->name('gm.valet-voucher-redemption');
                Route::get('/api/valet-peak-hours', 'valetPeakHours')->name('gm.valet-peak-hours');

                // Event API endpoints
                Route::get('/api/event-summary', 'eventSummary')->name('gm.event-summary');
                Route::get('/api/event-by-type', 'eventByType')->name('gm.event-by-type');
                Route::get('/api/event-status-strip', 'eventStatusStrip')->name('gm.event-status-strip');
                Route::get('/api/event-status-by-company', 'eventStatusByCompany')->name('gm.event-status-by-company');

                // Voucher & Product (VPL) API endpoints
                Route::get('/api/vpl-company-overview', 'vplCompanyOverview')->name('gm.vpl-company-overview');
                Route::get('/api/vpl-voucher-list', 'vplVoucherList')->name('gm.vpl-voucher-list');
                Route::get('/api/vpl-top-out', 'vplTopOut')->name('gm.vpl-top-out');
                Route::get('/api/vpl-by-category', 'vplByCategory')->name('gm.vpl-by-category');
                Route::get('/api/vpl-usage-by-reason', 'vplUsageByReason')->name('gm.vpl-usage-by-reason');

                // Valet Parking API endpoints
                Route::get('/api/valet-income-trend', 'valetIncomeTrend')->name('gm.valet-income-trend');
                Route::get('/api/valet-peak-hour', 'valetPeakHour')->name('gm.valet-peak-hour');
                Route::get('/api/valet-repetitive-nopol', 'valetRepetitiveNopol')->name('gm.valet-repetitive-nopol');
                Route::get('/api/valet-top-transactions', 'valetTopTransactions')->name('gm.valet-top-transactions');

                // Export endpoints
                Route::get('/export/pdf', 'exportPdf')->name('gm.export.pdf');
                Route::get('/export/csv', 'exportCsv')->name('gm.export.csv');
                Route::get('/export/xlsx', 'exportXlsx')->name('gm.export.xlsx');
            });

        Route::prefix('pgtrek')
            ->controller(PgTrekDashboardController::class)
            ->middleware('access:PGTREK,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('pgtrek.dashboard');
                Route::get('/api/beacon-performance', 'beaconPerformanceJson')->name('pgtrek.beacon-performance');
                Route::get('/api/report-summary', 'reportSummaryJson')->name('pgtrek.report-summary');
                Route::get('/export/pdf', 'exportPdf')->name('pgtrek.export.pdf');
            });

        Route::prefix('recruitment-report')
            ->controller(RecruitmentDashboardController::class)
            ->middleware('access:RECRUITDASH,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('recruitment.dashboard');
                Route::get('/dashboard/export', 'exportBreakdown')->name('recruitment.dashboard.export');
            });

        Route::prefix('card-chart')
            ->middleware('access:CARDCHAT,VIEW')
            ->group(function () {
                Route::get('/catalog', fn () => view('pages.card-chart.index'))->name('card-chart.catalog');
                Route::get('/drag-dashboard', fn () => view('pages.card-chart.drag-dashboard'))->name('card-chart.drag-dashboard');

                Route::controller(BigQueryController::class)->group(function () {
                    Route::get('/api/bigquery-test', 'test')->name('card-chart.bigquery-test');
                    Route::get('/api/bigquery-tables', 'tables')->name('card-chart.bigquery-tables');
                    Route::get('/api/bigquery-schema', 'schema')->name('card-chart.bigquery-schema');
                });
            });

        Route::get('/settings/account', [ProfileController::class, 'show'])->name('profile.showx');
        // Every authenticated user (not just admins) sets their own theme default / photo,
        // so these stay outside the 'admin' middleware group below.
        Route::post('/settings/darkmode', [UsersController::class, 'updateDarkmode'])->name('darkmode.update.custom');
        Route::post('/settings/profile-photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::post('/settings/preference', [ProfileController::class, 'updatePreference'])->name('profile.preference.update');
        Route::post('/settings/birthday-seen', [ProfileController::class, 'birthdaySeen'])->name('profile.birthday.seen');
        Route::get('/settings/account/barcode-image', [ProfileController::class, 'barcodeImage'])->name('profile.barcode.image');
        Route::get('/settings/account/qr-image', [ProfileController::class, 'qrImage'])->name('profile.qr.image');
        Route::get('/settings/account/qr-checkin-image', [ProfileController::class, 'qrCheckinImage'])->name('profile.qr.checkin.image');

        Route::prefix('approval-dashboard')->controller(ApprovalDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson');
            Route::get('/waiting-json', 'waitingJson');
            Route::get('/approve-json', 'approveJson');
        });

        Route::get('/my-document-notifications', [DocumentNotificationController::class, 'index'])->name('my.document.notifications');
        Route::post('/document-notifications/mark-read', [DocumentNotificationController::class, 'markRead'])->name('document.notifications.mark-read');

        Route::prefix('mailbox')->controller(MailboxController::class)->name('mailbox.')->middleware(['access:MAILBOX,VIEW', 'jkt.only'])->group(function () {
            Route::get('/panel', 'panel')->name('panel');
            Route::get('/unread-count', 'unreadCount')->name('unread-count');
            Route::post('/sync', 'sync')->name('sync')->middleware('access:MAILBOX,EDIT');
            Route::post('/load-more', 'loadMore')->name('load-more');
            Route::post('/send', 'send')->name('send')->middleware('access:MAILBOX,CREATE');
            Route::post('/save-draft', 'saveDraft')->name('save-draft')->middleware('access:MAILBOX,CREATE');
            Route::get('/account-settings', 'accountSettings')->name('account-settings');
            Route::post('/account-settings', 'saveAccountSettings')->name('account-settings.save')->middleware('access:MAILBOX,EDIT');
            Route::post('/account-settings/disconnect', 'disconnectAccount')->name('account-settings.disconnect')->middleware('access:MAILBOX,EDIT');
            // Landing spot for the header "Connect your Email" prompt — same page as
            // index() but auto-opens the settings modal. Must stay above the {folder?}
            // catch-all below or "settings" would be swallowed as a folder name.
            Route::get('/settings', 'settings')->name('settings');
            Route::get('/{email}/content', 'content')->whereNumber('email')->name('content');
            Route::get('/{email}/attachments', 'attachments')->whereNumber('email')->name('attachments');
            Route::get('/{email}/attachments/{index}', 'downloadAttachment')->whereNumber('email')->whereNumber('index')->name('attachments.download');
            Route::post('/{email}/archive', 'archive')->whereNumber('email')->name('archive')->middleware('access:MAILBOX,EDIT');
            Route::delete('/{email}', 'destroy')->whereNumber('email')->name('destroy')->middleware('access:MAILBOX,DELETE');
            Route::post('/folders', 'createFolder')->name('folders.create')->middleware('access:MAILBOX,CREATE');
            Route::delete('/folders/{folder}', 'deleteFolder')->where('folder', '.*')->name('folders.delete')->middleware('access:MAILBOX,DELETE');
            // Folder as a path segment for a clean, bookmarkable URL
            // (/mailbox/Drafts) instead of a query string (/mailbox?folder=Drafts).
            // Must stay last: it's a catch-all and would otherwise swallow the
            // literal routes above. Optional + `.*` so both the bare "/mailbox"
            // (default INBOX) and nested subfolder paths ("INBOX/APP System") match.
            Route::get('/{folder?}', 'index')->where('folder', '.*')->name('index');
        });

        Route::get('/data-hub', [App\Http\Controllers\OmDashboardController::class, 'menu'])
            ->name('datahub.index')
            ->middleware('access:DATAHUB,VIEW');

        Route::prefix('data-hub/om')
            ->middleware('access:DATAHUB,VIEW')
            ->controller(App\Http\Controllers\OmDashboardController::class)
            ->name('datahub.om.')
            ->group(function () {
                Route::get('/{mall}', 'detail')->name('detail');
                Route::get('/{mall}/overview-traffic', 'overviewTraffic')->name('overview-traffic');
                Route::get('/{mall}/overview-chart', 'overviewChart')->name('overview-chart');
                Route::get('/{mall}/overview-issue', 'overviewIssue')->name('overview-issue');
                Route::get('/{mall}/overview-detail', 'overviewDetail')->name('overview-detail');
                Route::get('/{mall}/overview-budget', 'overviewBudget')->name('overview-budget');
                Route::get('/{mall}/overview-work-detail', 'overviewWorkDetail')->name('overview-work-detail');
                Route::get('/{mall}/department-all', 'departmentAll')->name('department-all');
                Route::get('/{mall}/department-main', 'departmentMain')->name('department-main');
                Route::get('/{mall}/department-equipment', 'departmentEquipment')->name('department-equipment');
                Route::get('/{mall}/department-inventory', 'departmentInventory')->name('department-inventory');
                Route::get('/{mall}/kaizen-main', 'kaizenMain')->name('kaizen-main');
            });

        // Data Hub (rebuild) — runs beside the legacy /data-hub routes above until cut over.
        Route::prefix('datahub-dashboard')->name('datahub-dashboard.')->group(function () {
            Route::controller(App\Http\Controllers\DataHub\DataHubController::class)
                ->middleware('access:DATAHUB,VIEW')
                ->group(function () {
                    Route::get('/', 'menu')->name('index');
                    Route::get('/category/{category}', 'category')->name('category');
                });
        });

        // OM Dashboard — one URL for everyone; the mall comes from the user's company scope
        // (?mall= only when an all-company user switches). See App\Services\DataHub\Om\OmMalls.
        Route::prefix('om-dashboard')
            ->name('datahub-dashboard.om.')
            ->middleware('access:OMDASHBOARD,VIEW')
            ->controller(App\Http\Controllers\DataHub\OmDashboardController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/state', 'updateState')->name('state');
                Route::get('/overview-traffic', 'overviewTraffic')->name('overview-traffic');
                Route::get('/overview-chart', 'overviewChart')->name('overview-chart');
                Route::get('/overview-issue', 'overviewIssue')->name('overview-issue');
                Route::get('/overview-detail', 'overviewDetail')->name('overview-detail');
                Route::get('/overview-budget', 'overviewBudget')->name('overview-budget');
                Route::get('/overview-work-detail', 'overviewWorkDetail')->name('overview-work-detail');
                Route::get('/department-all', 'departmentAll')->name('department-all');
                Route::get('/department-main', 'departmentMain')->name('department-main');
                Route::get('/department-equipment', 'departmentEquipment')->name('department-equipment');
                Route::get('/department-inventory', 'departmentInventory')->name('department-inventory');
                Route::get('/kaizen-main', 'kaizenMain')->name('kaizen-main');
            });

        Route::get('/global-search', [GlobalSearchController::class, 'search'])->name('global-search');

        Route::prefix('my-activity')->controller(App\Http\Controllers\MyActivityController::class)->name('my-activity.')->group(function () {
            Route::get('/documents', 'documents')->name('documents');
            Route::get('/messages', 'messages')->name('messages');
            Route::post('/messages/read', 'markMessagesRead')->name('messages.read');
            Route::get('/files', 'files')->name('files');
            Route::get('/waiting-count', 'waitingCount')->name('waiting-count');
            Route::get('/track', 'track')->name('track');
        });

        Route::prefix('todo')->controller(TodoController::class)->name('todo.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/zoom-json', 'zoomJson')->name('zoom-json');
            Route::get('/meetings/{docid}/recording', 'recording')->name('recording');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });

        // Plaud panel: recordings/summaries of the Plaud accounts mapped to the user's companies on a dashboard (see PlaudScope)
        Route::prefix('plaud')->controller(App\Http\Controllers\PlaudController::class)->name('plaud.')->group(function () {
            Route::get('/panel-json', 'panelJson')->name('panel-json');
            Route::get('/summary/{id}', 'summary')->whereNumber('id')->name('summary');
        });

        Route::prefix('menu-favourites')->controller(SysMenuFavouriteController::class)->name('menu-favourites.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/toggle', 'toggle')->name('toggle');
            Route::post('/reorder', 'reorder')->name('reorder');
        });

        Route::get('/dashboard', [MultiDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/approval', [MultiDashboardController::class, 'approval'])->name('dashboard.approval');
        Route::post('/dashboard-menu/pin', [DashboardMenuController::class, 'pin'])->name('dashboard-menu.pin');
        Route::get('/dashboard-menu/badges', [DashboardMenuController::class, 'badges'])->name('dashboard-menu.badges');
        Route::get('/summary-panel/{panel}', [App\Http\Controllers\SummaryPanelController::class, 'data'])->name('summary-panel.data');

        Route::prefix('update-notification')->controller(UpdateNotificationController::class)->name('update-notification.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/json', 'json')->name('json');
            Route::post('/', 'store')->name('store');
        });

        Route::prefix('it-dashboard')->controller(ItDashboardController::class)->name('it-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/ticket-json', 'ticketJson')->name('ticket-json');
            Route::get('/access-request-json', 'accessRequestJson')->name('access-request-json');
            Route::get('/recommendation-json', 'recommendationJson')->name('recommendation-json');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history-json');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('approval-doctypes-json');
        });

        // Dashboard Legal Leasing: Incomplete Document / Follow Up Document lists
        Route::prefix('legal-leasing-dashboard')->controller(App\Http\Controllers\LegalLeasingDashboardController::class)->name('legal-leasing.')->group(function () {
            Route::get('/incomplete-json', 'incompleteJson')->name('incomplete-json');
            Route::get('/follow-up-json', 'followUpJson')->name('follow-up-json');
        });

        // Dashboard Tenant Relation: Complaint Log / Upcoming Event / Request On Progress lists + KPI counts
        Route::prefix('tr-dashboard')->controller(App\Http\Controllers\TenantRelationDashboardController::class)->name('tr-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/complaint-json', 'complaintJson')->name('complaint-json');
            Route::get('/event-json', 'eventJson')->name('event-json');
            Route::get('/request-json', 'requestJson')->name('request-json');
        });

        // Fit Out Dashboard: Reminder Report list + KPI counts
        Route::prefix('fitout-dashboard')->controller(App\Http\Controllers\FitOutDashboardController::class)->name('fitout-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/reminder-json', 'reminderJson')->name('reminder-json');
        });

        Route::prefix('cost-control-dashboard')->controller(CostControlDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('costdashboard.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('costdashboard.waiting');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('costdashboard.history');
            Route::get('/pending-po-json', 'pendingPoJson')->name('costdashboard.po');
            Route::get('/pending-issue-json', 'pendingIssueJson')->name('costdashboard.issue');
            Route::get('/budget-json', 'budgetJson')->name('costdashboard.budget');
            Route::get('/im-budget-json', 'imBudgetJson')->name('costdashboard.imbudget');
            Route::get('/expired-json', 'expiredJson')->name('costdashboard.expired');
            Route::get('/waiting-settlement-json', 'waitingSettlementJson')->name('costdashboard.waiting-settlement');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('costdashboard.approval-doctypes');
        });

        Route::prefix('operational-dashboard')->controller(OperationalDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('operational.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('operational.waiting');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('operational.history');
            Route::get('/work-order-json', 'workOrderJson')->name('operational.work-order');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('operational.doctypes');
        });

        Route::prefix('corporate-teknik-dashboard')->controller(CorporateTeknikDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('corptek-dashboard.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('corptek-dashboard.waiting');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('corptek-dashboard.history');
            Route::get('/ticket-json', 'ticketJson')->name('corptek-dashboard.ticket');
            Route::get('/berita-acara-json', 'beritaAcaraJson')->name('corptek-dashboard.berita-acara');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('corptek-dashboard.approval-doctypes');
        });

        Route::prefix('corporate-teknik-report')
            ->controller(CorporateTeknikReportController::class)
            ->middleware('access:REPORTCORPTEK,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('corptek-report.dashboard');

                Route::get('/api/companies', 'companies')->name('corptek-report.companies');
                Route::get('/api/summary', 'summaryJson')->name('corptek-report.summary');
                Route::get('/api/category-by-unit', 'categoryByUnitJson')->name('corptek-report.category-by-unit');
                Route::get('/api/status-by-category', 'statusByCategoryJson')->name('corptek-report.status-by-category');
                Route::get('/api/top-equipment', 'topEquipmentJson')->name('corptek-report.top-equipment');
                Route::get('/api/table', 'tableJson')->name('corptek-report.table');

                Route::get('/export/pdf', 'exportPdf')->name('corptek-report.export.pdf');
                Route::get('/export/xlsx', 'exportXlsx')->name('corptek-report.export.xlsx');
            });

        Route::prefix('it-support-report')
            ->controller(ItSupportReportController::class)
            ->middleware('access:REPORTITSUPPORT,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('it-support-report.dashboard');

                Route::get('/api/companies', 'companies')->name('it-support-report.companies');
                Route::get('/api/summary', 'summaryJson')->name('it-support-report.summary');
                Route::get('/api/category-by-unit', 'categoryByUnitJson')->name('it-support-report.category-by-unit');
                Route::get('/api/status-by-category', 'statusByCategoryJson')->name('it-support-report.status-by-category');
                Route::get('/api/top-breakdown', 'topBreakdownJson')->name('it-support-report.top-breakdown');
                Route::get('/api/table', 'tableJson')->name('it-support-report.table');

                Route::get('/export/pdf', 'exportPdf')->name('it-support-report.export.pdf');
                Route::get('/export/xlsx', 'exportXlsx')->name('it-support-report.export.xlsx');
            });

        Route::prefix('training-report')
            ->controller(TrainingReportController::class)
            ->middleware('access:REPORTTRAINING,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('training-report.dashboard');

                Route::get('/api/companies', 'companies')->name('training-report.companies');
                Route::get('/api/filters', 'filters')->name('training-report.filters');
                Route::get('/api/summary', 'summaryJson')->name('training-report.summary');
                Route::get('/api/quota-funnel', 'quotaFunnelJson')->name('training-report.quota-funnel');
                Route::get('/api/by-department', 'byDepartmentJson')->name('training-report.by-department');
                Route::get('/api/by-level', 'byLevelJson')->name('training-report.by-level');
                Route::get('/api/top-trainings', 'topTrainingsJson')->name('training-report.top-trainings');
                Route::get('/api/trend', 'trendJson')->name('training-report.trend');
                Route::get('/api/table', 'tableJson')->name('training-report.table');

                Route::get('/export/pdf', 'exportPdf')->name('training-report.export.pdf');
                Route::get('/export/xlsx', 'exportXlsx')->name('training-report.export.xlsx');
            });

        Route::prefix('legal-lease-report')
            ->controller(LegalLeaseReportController::class)
            ->middleware('access:REPORTLEGALLEASE,VIEW')
            ->group(function () {
                Route::get('/dashboard', 'dashboard')->name('legal-lease-report.dashboard');

                Route::get('/api/companies', 'companies')->name('legal-lease-report.companies');
                Route::get('/api/summary', 'summaryJson')->name('legal-lease-report.summary');
                Route::get('/api/category-by-unit', 'categoryByUnitJson')->name('legal-lease-report.category-by-unit');
                Route::get('/api/memo-loi', 'memoLoiJson')->name('legal-lease-report.memo-loi');
                Route::get('/api/sent-letters', 'sentLettersJson')->name('legal-lease-report.sent-letters');
                Route::get('/api/delay', 'delayJson')->name('legal-lease-report.delay');
                Route::get('/api/pic-workload', 'picWorkloadJson')->name('legal-lease-report.pic-workload');
                Route::get('/api/table', 'tableJson')->name('legal-lease-report.table');

                Route::get('/export/pdf', 'exportPdf')->name('legal-lease-report.export.pdf');
                Route::get('/export/xlsx', 'exportXlsx')->name('legal-lease-report.export.xlsx');
            });

        Route::prefix('ga-dashboard')->controller(GADashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('ga.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('ga.approval');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('ga.approval-history');
            Route::get('/voucher-taxi-json', 'voucherTaxiJson')->name('ga.voucher-taxi');
            Route::get('/booking-car-json', 'bookingCarJson')->name('ga.booking-car');
            Route::get('/parking-json', 'parkingJson')->name('ga.parking');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('ga.approval-doctypes');
        });

        Route::prefix('vpcollection-dashboard')->controller(VpCollectionDashboardController::class)->name('vpcoll-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history-json');
            Route::get('/expired-json', 'expiredJson')->name('expired-json');
            Route::get('/waiting-settlement-json', 'waitingSettlementJson')->name('waiting-settlement-json');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('approval-doctypes-json');
        });

        Route::prefix('vppromotion-dashboard')->controller(VpPromotionDashboardController::class)->name('vpprmtn-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history-json');
            Route::get('/expired-json', 'expiredJson')->name('expired-json');
            Route::get('/waiting-settlement-json', 'waitingSettlementJson')->name('waiting-settlement-json');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('approval-doctypes-json');
        });

        Route::prefix('vployalty-dashboard')->controller(VpLoyaltyDashboardController::class)->name('vployalty-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history-json');
            Route::get('/expired-json', 'expiredJson')->name('expired-json');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('approval-doctypes-json');
        });

        Route::prefix('finance-dashboard')->controller(FinanceDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('finance.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('finance.approval');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('finance.approval-history');
            Route::get('/rfca-purchase-fr-json', 'rfcaPurchaseFrJson')->name('finance.rfca-purchase-fr');
            Route::get('/calr-purchase-fr-json', 'calrPurchaseFrJson')->name('finance.calr-purchase-fr');
            Route::get('/rfp-nonpurch-waiting-json', 'rfpNonPurchWaitingJson')->name('finance.rfp-nonpurch-waiting');
            Route::get('/calr-nonpurch-waiting-json', 'calrNonPurchWaitingJson')->name('finance.calr-nonpurch-waiting');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('finance.approval-doctypes');
        });

        Route::prefix('treasury-dashboard')->controller(TreasuryDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('treasury.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('treasury.approval');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('treasury.approval-history');
            Route::get('/rfca-purchase-tp-json', 'rfcaPurchaseTpJson')->name('treasury.rfca-purchase-tp');
            Route::get('/calr-purchase-tp-json', 'calrPurchaseTpJson')->name('treasury.calr-purchase-tp');
            Route::get('/rfp-nonpurch-fr-done-json', 'rfpNonPurchFrDoneJson')->name('treasury.rfp-nonpurch-fr-done');
            Route::get('/calr-nonpurch-fr-done-json', 'calrNonPurchFrDoneJson')->name('treasury.calr-nonpurch-fr-done');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('treasury.approval-doctypes');
        });

        Route::prefix('warehouse-dashboard')->controller(WarehouseDashboardController::class)->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('warehouse.summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('warehouse.approval');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('warehouse.approval-history');
            Route::get('/sppb-on-progress-json', 'sppbOnProgressJson')->name('warehouse.sppb-on-progress');
            Route::get('/po-solomon-json', 'poSolomonJson')->name('warehouse.po-solomon');
            Route::get('/grn-solomon-json', 'grnSolomonJson')->name('warehouse.grn-solomon');
            Route::get('/issue-solomon-json', 'issueSolomonJson')->name('warehouse.issue-solomon');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('warehouse.approval-doctypes');
        });

        Route::prefix('hr-dashboard')->controller(HrDashboardController::class)->name('hr-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history-json');
            Route::get('/prf-json', 'prfJson')->name('prf-json');
            Route::get('/applicant-json', 'applicantJson')->name('applicant-json');
            Route::get('/self-register-json', 'selfRegisterJson')->name('self-register-json');
            Route::get('/approval-doctypes-json', 'approvalDocTypes')->name('approval-doctypes-json');
        });

        Route::prefix('recruitment-dashboard')->controller(RecruitmentDashboardController::class)->name('recruitment-dashboard.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary-json');
            Route::get('/waiting-approval-json', 'widgetWaitingApprovalJson')->name('waiting-approval-json');
            Route::get('/approval-history-json', 'widgetApprovalHistoryJson')->name('approval-history-json');
            Route::get('/applicant-json', 'widgetApplicantJson')->name('applicant-json');
            Route::get('/self-register-json', 'widgetSelfRegisterJson')->name('self-register-json');
            Route::get('/approval-doctypes-json', 'widgetApprovalDocTypes')->name('approval-doctypes-json');
        });

        Route::prefix('purchasing-dashboard')->controller(PurchasingDashboardController::class)->name('purchasing.')->group(function () {
            Route::get('/summary-json', 'summaryJson')->name('summary');
            Route::get('/waiting-approval-json', 'waitingApprovalJson')->name('approval');
            Route::get('/approval-history-json', 'approvalHistoryJson')->name('approval-history');
            Route::get('/cs-json', 'csJson')->name('cs');
            Route::get('/po-unsend-json', 'poUnsendJson')->name('po-unsend');
            Route::get('/approval-doctypes', 'approvalDocTypes')->name('approval-doctypes');
        });
    });

    Route::get('/imbudgetnonpurch', [IMBudgetNonPurchController::class, 'index'])->name('imbudgetnonpurch');
    Route::get('/imbudgetnonpurch/json', [IMBudgetNonPurchController::class, 'json'])->name('imbudgetnonpurch.json');
    Route::get('/showimbudgetnonpurch/{hash}', [IMBudgetNonPurchController::class, 'showIMBudgetNonPurch']);
    Route::get('/imbudgetnonpurch/{id}/tracking-detail', [IMBudgetNonPurchController::class, 'trackingDetail']);
    Route::get('/imbudgetnonpurch/{id}/tracking-detail/item', [IMBudgetNonPurchController::class, 'trackingDetailItem']);
    Route::get('/pdf_imbudgetnonpurch/{hash}', [IMBudgetNonPurchController::class, 'printIMBudgetNonPurch']);
    Route::get('/imbudgetnonpurch/export/{id}', [IMBudgetNonPurchController::class, 'exportDetail'])->name('imbudgetnonpurch.export');

    Route::get('/createimbudgetnonpurch', [IMBudgetNonPurchController::class, 'createIMBudgetNonPurch']);
    Route::post('/imbudgetnonpurch', [IMBudgetNonPurchController::class, 'storeIMBudgetNonPurch'])->name('imbudgetnonpurch.store');
    Route::get('/editimbudgetnonpurch/{hash}', [IMBudgetNonPurchController::class, 'editIMBudgetNonPurch']);
    Route::put('/imbudgetnonpurch/{id}', [IMBudgetNonPurchController::class, 'updateIMBudgetNonPurch'])->name('imbudgetnonpurch.update');
    Route::put('/imbudgetnonpurch/remove-attachment/{id}', [IMBudgetNonPurchController::class, 'removeAttachment']);
    Route::post('/imbudgetnonpurch/{id}/approve', [IMBudgetNonPurchController::class, 'approveIMBudgetNonPurch']);
    Route::post('/imbudgetnonpurch/{id}/reject', [IMBudgetNonPurchController::class, 'rejectIMBudgetNonPurch']);
    Route::post('/imbudgetnonpurch/{id}/revise', [IMBudgetNonPurchController::class, 'reviseIMBudgetNonPurch']);
    Route::put('/imbudgetnonpurch/{hash}/cancel', [IMBudgetNonPurchController::class, 'cancelIMBudgetNonPurch'])->name('imbudgetnonpurch.cancel');

    Route::middleware('access:RFPNONPURCH,VIEW')->group(function () {
        Route::get('/rfpnonpurch', [RfpNonPurchController::class, 'index'])->name('rfpnonpurch');
        Route::get('/rfpnonpurch/json', [RfpNonPurchController::class, 'json'])->name('rfpnonpurch.json');
        Route::get('/showrfpnonpurch/{hash}', [RfpNonPurchController::class, 'showRfpNonPurch']);
        Route::get('/rfpnonpurch/{id}/tracking', [RfpNonPurchController::class, 'tracking'])->name('rfpnonpurch.tracking');
        // Route::get('/pdf_rfpnonpurch/{hash}', [RfpNonPurchController::class, 'printRfp'])->name('rfpnonpurch.print');
        Route::get('/pdf_rfpnonpurch/{hash}', [RfpNonPurchController::class, 'printPdfRfpNonPurch'])->name('rfpnonpurch.print.pdf');
        Route::get('/rfpnonpurch/groupbiaya-options', [RfpNonPurchController::class, 'groupBiayaOptions'])->name('rfpnonpurch.groupbiaya-options');
    });

    Route::middleware('access:RFPNONPURCH,CREATE')->group(function () {
        Route::get('/createrfpnonpurch', [RfpNonPurchController::class, 'createRfpNonPurch']);
        Route::post('/rfpnonpurch', [RfpNonPurchController::class, 'storeRfpNonPurch'])->name('rfpnonpurch.store');
    });

    Route::middleware('access:RFPNONPURCH,EDIT')->group(function () {
        Route::get('/editrfpnonpurch/{hash}', [RfpNonPurchController::class, 'editRfpNonPurch']);
        Route::put('/updaterfpnonpurch/{hash}', [RfpNonPurchController::class, 'updateRfpNonPurch'])->name('rfpnonpurch.update');
        Route::post('/rfpnonpurch/{id}/approve', [RfpNonPurchController::class, 'approveRfpNonPurch']);
        Route::post('/rfpnonpurch/{id}/reject', [RfpNonPurchController::class, 'rejectRfpNonPurch']);
        Route::post('/rfpnonpurch/{id}/revise', [RfpNonPurchController::class, 'reviseRfpNonPurch']);
        Route::post('/rfpnonpurch/{hash}/received', [RfpNonPurchController::class, 'updateReceived'])->name('rfpnonpurch.received');
        Route::post('/rfpnonpurch/{hash}/treasury', [RfpNonPurchController::class, 'updateTreasury'])->name('rfpnonpurch.treasury');
        Route::post('/rfpnonpurch/{hash}/finance-cancel', [RfpNonPurchController::class, 'cancelFinanceRfpNonPurch'])->name('rfpnonpurch.finance-cancel');
        Route::post('/rfpnonpurch/{hash}/reminder', [RfpNonPurchController::class, 'reminderRfpNonPurch'])->name('rfpnonpurch.reminder');
        Route::post('/rfpnonpurch/{hash}/finance-revise', [RfpNonPurchController::class, 'financeReviseRfpNonPurch'])->name('rfpnonpurch.finance-revise');
    });

    Route::middleware('access:RFPNONPURCH,DELETE')->group(function () {
        Route::put('/rfpnonpurch/{hash}/cancel', [RfpNonPurchController::class, 'cancelRfpNonPurch'])->name('rfpnonpurch.cancel');
    });

    // Route::get('/canvasssheet', [BudgetController::class, 'CanvassSheet'])->name('canvasssheet');
    // Route::get ('/canvass/create', [CanvassxController::class, 'createCS'])->name('canvass.create');
    // Route::get('/vendors', [VendorController::class, 'index']);

    // Route for the getting the data feed
    // Route::get('/json-data-feed', [DataFeedController::class, 'getDataFeed'])->name('json_data_feed');

    // Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Route::get('/waitingapproval', [DashboardController::class, 'waitingApproval'])->name('waitingapproval');
    // Route::get('/waitingapproval/json', [DashboardController::class, 'Waitingjson'])->name('waitingapproval.json');
    // Route::get('/dashapproval/json', [DashboardController::class, 'Approvejson'])->name('dashapproval.json');
    // Route::get('/mastercard', [DashboardController::class, 'analytics'])->name('mastercard');

    // Route::get('/test', [DashboardController::class, 'test'])->name('test');

    // Must live outside the 'admin' middleware group: once impersonating, the
    // current user is the target (often non-admin), so this route needs to stay reachable.
    Route::post('/users/stop-impersonate', [UsersController::class, 'stopImpersonate'])->name('users.stop-impersonate');

    // Self-service: any authenticated user may change their own password (not admin-only).
    Route::post('/settings/password', [UsersController::class, 'updatePassword'])->name('password.update.custom');

    Route::get('/showevaluasivendor/{hash}', [EvaluasiVendorController::class, 'showEvaluasi'])->name('showevaluasivendor')->middleware('access:EVALVENDOR,VIEW');
    Route::get('/editevaluasivendor/{hash}', [EvaluasiVendorController::class, 'editHashEvaluasi'])->name('editevaluasivendor')->middleware('access:EVALVENDOR,EDIT');
    Route::get('/pdf_evaluasivendor/{hash}', [EvaluasiVendorController::class, 'printEvaluasi'])->name('evaluasivendor.print')->middleware('access:EVALVENDOR,VIEW');
    Route::prefix('evaluasivendor')->name('evaluasivendor')->group(function () {
        Route::get('/', [EvaluasiVendorController::class, 'indexEvaluasi'])->middleware('access:EVALVENDOR,VIEW');
        Route::get('/json', [EvaluasiVendorController::class, 'jsonEvaluasi'])->name('.json')->middleware('access:EVALVENDOR,VIEW');
        Route::get('/waiting-json', [EvaluasiVendorController::class, 'waitingJsonEvaluasi'])->name('.waiting')->middleware('access:EVALVENDOR,VIEW');
        Route::get('/ratings', [EvaluasiVendorController::class, 'ratingsEvaluasi'])->name('.ratings')->middleware('access:EVALVENDOR,VIEW');
        Route::get('/create', [EvaluasiVendorController::class, 'createEvaluasi'])->name('.create')->middleware('access:EVALVENDOR,CREATE');
        Route::get('/templates/{template}', [EvaluasiVendorController::class, 'templateEvaluasi'])->name('.template')->middleware('access:EVALVENDOR,VIEW');
        Route::get('/{hash}/attachment/{attachment}', [EvaluasiVendorController::class, 'attachmentEvaluasi'])->whereNumber('attachment')->name('.attachment')->middleware('access:EVALVENDOR,VIEW');
        Route::post('/', [EvaluasiVendorController::class, 'storeEvaluasi'])->name('.store')->middleware('access:EVALVENDOR,CREATE');
        Route::get('/{id}/edit', [EvaluasiVendorController::class, 'editEvaluasi'])->whereNumber('id')->name('.edit')->middleware('access:EVALVENDOR,EDIT');
        Route::get('/{id}', [EvaluasiVendorController::class, 'legacyShowEvaluasi'])->whereNumber('id')->name('.show')->middleware('access:EVALVENDOR,VIEW');
        Route::post('/{hash}/approval/{action}', [EvaluasiVendorController::class, 'approvalEvaluasi'])->whereIn('action', ['approve', 'revise', 'reject'])->name('.approval')->middleware('access:EVALVENDOR,EDIT');
        Route::get('/{hash}/comments', [EvaluasiVendorController::class, 'commentsEvaluasi'])->name('.comments')->middleware('access:EVALVENDOR,VIEW');
        Route::post('/{hash}/comments', [EvaluasiVendorController::class, 'storeCommentEvaluasi'])->name('.comments.store')->middleware('access:EVALVENDOR,VIEW');
        Route::put('/{id}', [EvaluasiVendorController::class, 'updateEvaluasi'])->whereNumber('id')->name('.update')->middleware('access:EVALVENDOR,EDIT');
        Route::post('/{id}/status', [EvaluasiVendorController::class, 'statusEvaluasi'])->whereNumber('id')->name('.status')->middleware('access:EVALVENDOR,EDIT');
    });

    Route::middleware('admin')->group(function () {
        // Route::get('/test-email', [TestEmailController::class, 'index'])->name('test-email.index');
        // Route::post('/test-email/send', [TestEmailController::class, 'send'])->name('test-email.send');

        // Route::get('/settings/account', function () {
        //     return view('profile/show');
        // })->name('account');
        // Route::get('/settings/account', [DashboardController::class, 'showProfile'])->name('profile.showx');

        Route::get('/settings/notifications', function () {
            return view('pages/settings/notifications');
        })->name('notifications');

        Route::get('/users', [UsersController::class, 'index'])->name('users');
        Route::get('/users/json', [UsersController::class, 'json'])->name('users.json');

        // Update Data User: align ms_user NPK/Name/origin company+dept with Talenta
        Route::get('/user-data-sync', [UserDataSyncController::class, 'index'])->name('user-data-sync');
        Route::get('/user-data-sync/talenta', [UserDataSyncController::class, 'talentaJson'])->name('user-data-sync.talenta');
        Route::get('/user-data-sync/options', [UserDataSyncController::class, 'options'])->name('user-data-sync.options');
        Route::get('/user-data-sync/overview', [UserDataSyncController::class, 'overview'])->name('user-data-sync.overview');
        Route::post('/user-data-sync/sync-bulk', [UserDataSyncController::class, 'syncBulk'])->name('user-data-sync.sync-bulk');
        Route::post('/user-data-sync/deactivate-resigned', [UserDataSyncController::class, 'deactivateResigned'])->name('user-data-sync.deactivate-resigned');
        Route::post('/user-data-sync/resolve-rehire', [UserDataSyncController::class, 'resolveRehire'])->name('user-data-sync.resolve-rehire');
        Route::post('/user-data-sync/{id}/deactivate', [UserDataSyncController::class, 'deactivate'])->name('user-data-sync.deactivate');
        Route::put('/user-data-sync/{id}', [UserDataSyncController::class, 'update'])->name('user-data-sync.update');

        Route::get('/users/duplicates/json', [UsersController::class, 'duplicatesJson'])->name('users.duplicates.json');
        Route::get('/users/setup/json', [UsersController::class, 'setupJson'])->name('users.setup.json');
        Route::post('/users/setup/sync-origin', [UsersController::class, 'setupSyncOrigin'])->name('users.setup.sync-origin');
        Route::get('/users/inactive/json', [UsersController::class, 'inactiveJson'])->name('users.inactive.json');
        Route::post('/users', [UsersController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UsersController::class, 'edit'])->name('users.edit');
        Route::put('/users/{post}', [UsersController::class, 'update'])->name('users.update');
        Route::put('/users/{id}/toggle-status', [UsersController::class, 'toggleStatus']);
        Route::post('/users/bulk-deactivate', [UsersController::class, 'bulkDeactivate'])->name('users.bulk-deactivate');
        Route::post('/users/{id}/reset-password', [UsersController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{id}/impersonate', [UsersController::class, 'impersonate'])->name('users.impersonate');
        Route::delete('/users/{id}', [UsersController::class, 'destroy'])->name('users.destroy');

        // === APPLICATION MASTER ===
        Route::get('/applications', [SysApplicationController::class, 'index'])->name('applications');
        Route::get('/applications/json', [SysApplicationController::class, 'json'])->name('applications.json');
        Route::post('/applications', [SysApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{id}/edit', [SysApplicationController::class, 'edit'])->name('applications.edit');
        Route::put('/applications/{id}', [SysApplicationController::class, 'update'])->name('applications.update');
        Route::put('/applications/{id}/toggle-status', [SysApplicationController::class, 'toggleStatus'])->name('applications.toggle-status');

        // === SCREEN MASTER ===
        Route::get('/screens', [SysScreenController::class, 'index'])->name('screens');
        Route::get('/screens/json', [SysScreenController::class, 'json'])->name('screens.json');
        Route::post('/screens', [SysScreenController::class, 'store'])->name('screens.store');
        Route::get('/screens/{id}/edit', [SysScreenController::class, 'edit'])->name('screens.edit');
        Route::put('/screens/{id}', [SysScreenController::class, 'update'])->name('screens.update');
        Route::put('/screens/{id}/toggle-status', [SysScreenController::class, 'toggleStatus'])->name('screens.toggle-status');

        Route::get('/menus', [SysMenuController::class, 'index'])->name('menus');
        Route::get('/menus/json', [SysMenuController::class, 'json'])->name('menus.json');
        Route::post('/menus', [SysMenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}/edit', [SysMenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{id}', [SysMenuController::class, 'update'])->name('menus.update');
        Route::put('/menus/{id}/toggle-status', [SysMenuController::class, 'toggleStatus'])->name('menus.toggle-status');

        Route::get('/roles', [SysRoleController::class, 'index'])->name('roles');
        Route::get('/roles/json', [SysRoleController::class, 'json'])->name('roles.json');
        Route::post('/roles', [SysRoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{id}/edit', [SysRoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{id}', [SysRoleController::class, 'update'])->name('roles.update');
        Route::put('/roles/{id}/toggle-status', [SysRoleController::class, 'toggleStatus'])->name('roles.toggle-status');

        // ================== SYS ROLE MENU ==================
        Route::get('/role-menus', [SysRoleMenuController::class, 'index'])->name('role_menus');
        Route::get('/role-menus/json', [SysRoleMenuController::class, 'json'])->name('role_menus.json');
        Route::post('/role-menus', [SysRoleMenuController::class, 'store'])->name('role_menus.store');
        Route::get('/role-menus/by-role/{role_id}', [SysRoleMenuController::class, 'byRole'])->name('role_menus.by_role');
        Route::post('/role-menus/save-by-role', [SysRoleMenuController::class, 'saveByRole'])->name('role_menus.save_by_role');
        Route::get('/role-menus/{id}/edit', [SysRoleMenuController::class, 'edit'])->name('role_menus.edit');
        Route::put('/role-menus/{id}', [SysRoleMenuController::class, 'update'])->name('role_menus.update');
        Route::put('/role-menus/{id}/toggle-status', [SysRoleMenuController::class, 'toggleStatus'])->name('role_menus.toggle-status');

        // ================== SYS ACCESS RIGHT ==================
        Route::get('/access-rights', [SysAccessRightController::class, 'index'])->name('access_rights');
        Route::get('/access-rights/json', [SysAccessRightController::class, 'json'])->name('access_rights.json');
        Route::post('/access-rights', [SysAccessRightController::class, 'store'])->name('access_rights.store');
        Route::get('/access-rights/by-role/{role_id}', [SysAccessRightController::class, 'byRole'])->name('access_rights.by_role');
        Route::post('/access-rights/save-by-role', [SysAccessRightController::class, 'saveByRole'])->name('access_rights.save_by_role');
        Route::get('/access-rights/{id}/edit', [SysAccessRightController::class, 'edit'])->name('access_rights.edit');
        Route::put('/access-rights/{id}', [SysAccessRightController::class, 'update'])->name('access_rights.update');
        Route::put('/access-rights/{id}/toggle-status', [SysAccessRightController::class, 'toggleStatus'])->name('access_rights.toggle-status');

        // ================== ACCESS CONTROL STUDIO (guided one-page console) ==================
        Route::get('/access-control-studio', [AccessControlStudioController::class, 'index'])->name('access_control_studio');
        Route::get('/access-control-studio/coverage', [AccessControlStudioController::class, 'coverage'])->name('access_control_studio.coverage');
        Route::get('/access-control-studio/role/{roleId}/overview', [AccessControlStudioController::class, 'roleOverview'])->name('access_control_studio.role_overview');
        Route::get('/access-control-studio/menu/{menuId}/roles', [AccessControlStudioController::class, 'menuRoles'])->name('access_control_studio.menu_roles');
        Route::get('/access-control-studio/impact/{type}/{id}', [AccessControlStudioController::class, 'impact'])->whereIn('type', ['role', 'menu'])->name('access_control_studio.impact');
        Route::post('/access-control-studio/role/clone', [AccessControlStudioController::class, 'cloneRole'])->name('access_control_studio.clone_role');
        Route::get('/access-control-studio/audit', [AccessControlStudioController::class, 'audit'])->name('access_control_studio.audit');

        Route::get('/approvals', [MsApprovalController::class, 'index'])->name('approvals');
        Route::get('/approvals/json', [MsApprovalController::class, 'json'])->name('approvals.json');
        Route::post('/approvals', [MsApprovalController::class, 'store'])->name('approvals.store');
        Route::get('/approvals/{id}/edit', [MsApprovalController::class, 'edit']);
        Route::put('/approvals/{id}', [MsApprovalController::class, 'update']);
        Route::put('/approvals/{id}/toggle-status', [MsApprovalController::class, 'toggleStatus']);
        Route::get('/approvals/departments', [MsApprovalController::class, 'departmentHR'])->name('approvals.departments');
        Route::get('/approvals/conditions', [MsApprovalController::class, 'conditions'])->name('approvals.conditions');
        Route::get('/approvals/group', [MsApprovalController::class, 'groupLines'])->name('approvals.group');
        Route::get('/approvals/departments-by-source', [MsApprovalController::class, 'departmentsBySource'])->name('approvals.departments_by_source');
        Route::get('/approvals/sby-companies/json', [MsApprovalController::class, 'sbyJson'])->name('approvals.sby-companies.json');

        Route::get('/approvals-groupbiaya', [MsApprovalGroupBiayaController::class, 'index'])->name('approvalsgroupbiaya');
        Route::get('/approvals-groupbiaya/json', [MsApprovalGroupBiayaController::class, 'json'])->name('approvalsgroupbiaya.json');
        Route::post('/approvals-groupbiaya', [MsApprovalGroupBiayaController::class, 'store'])->name('approvalsgroupbiaya.store');
        Route::get('/approvals-groupbiaya/{id}/edit', [MsApprovalGroupBiayaController::class, 'edit'])->name('approvalsgroupbiaya.edit');
        Route::put('/approvals-groupbiaya/{id}', [MsApprovalGroupBiayaController::class, 'update'])->name('approvalsgroupbiaya.update');
        Route::put('/approvals-groupbiaya/{id}/toggle-status', [MsApprovalGroupBiayaController::class, 'toggleStatus'])->name('approvalsgroupbiaya.toggle');
        Route::get('/approvals-groupbiaya/departments/list', [MsApprovalGroupBiayaController::class, 'departments'])->name('approvalsgroupbiaya.departments');

        // VMS Setup: existing mysql7 master data, protected by auth + admin.
        Route::get('/vms-setup/document', [Vms\DocumentController::class, 'index'])->name('vms-setup.document');
        Route::get('/vms-setup/document/{kind}/json', [Vms\DocumentController::class, 'json'])->whereIn('kind', ['vendor', 'invoice'])->name('vms-setup.document.json');
        Route::post('/vms-setup/document/{kind}', [Vms\DocumentController::class, 'store'])->whereIn('kind', ['vendor', 'invoice'])->name('vms-setup.document.store');
        Route::get('/vms-setup/document/{kind}/{id}/edit', [Vms\DocumentController::class, 'edit'])->whereIn('kind', ['vendor', 'invoice'])->whereNumber('id')->name('vms-setup.document.edit');
        Route::put('/vms-setup/document/{kind}/{id}', [Vms\DocumentController::class, 'update'])->whereIn('kind', ['vendor', 'invoice'])->whereNumber('id')->name('vms-setup.document.update');
        Route::put('/vms-setup/document/{kind}/{id}/toggle', [Vms\DocumentController::class, 'toggle'])->whereIn('kind', ['vendor', 'invoice'])->whereNumber('id')->name('vms-setup.document.toggle');
        Route::get('/vms-setup/vendor-category/{parent}/businesses', [Vms\VendorCategoryController::class, 'businesses'])->whereNumber('parent')->name('vms-setup.vendor-category.businesses');
        Route::get('/vms-setup/vendor-category/{parent}/businesses/{business}/documents', [Vms\SetupDocumentController::class, 'index'])->whereNumber(['parent', 'business'])->name('vms-setup.vendor-category.documents.index');
        Route::get('/vms-setup/vendor-category/{parent}/businesses/{business}/documents/json', [Vms\SetupDocumentController::class, 'json'])->whereNumber(['parent', 'business'])->name('vms-setup.vendor-category.documents.json');
        Route::post('/vms-setup/vendor-category/{parent}/businesses/{business}/documents', [Vms\SetupDocumentController::class, 'store'])->whereNumber(['parent', 'business'])->name('vms-setup.vendor-category.documents.store');
        Route::put('/vms-setup/vendor-category/{parent}/businesses/{business}/documents/{id}', [Vms\SetupDocumentController::class, 'update'])->whereNumber(['parent', 'business', 'id'])->name('vms-setup.vendor-category.documents.update');
        Route::get('/vms-setup/vendor-category', [Vms\VendorCategoryController::class, 'index'])->name('vms-setup.vendor-category');
        Route::get('/vms-setup/vendor-category/{kind}/json', [Vms\VendorCategoryController::class, 'json'])->whereIn('kind', ['category', 'business'])->name('vms-setup.vendor-category.json');
        Route::post('/vms-setup/vendor-category/{kind}', [Vms\VendorCategoryController::class, 'store'])->whereIn('kind', ['category', 'business'])->name('vms-setup.vendor-category.store');
        Route::get('/vms-setup/vendor-category/{kind}/{id}/edit', [Vms\VendorCategoryController::class, 'edit'])->whereIn('kind', ['category', 'business'])->whereNumber('id')->name('vms-setup.vendor-category.edit');
        Route::put('/vms-setup/vendor-category/{kind}/{id}', [Vms\VendorCategoryController::class, 'update'])->whereIn('kind', ['category', 'business'])->whereNumber('id')->name('vms-setup.vendor-category.update');
        Route::put('/vms-setup/vendor-category/{kind}/{id}/toggle', [Vms\VendorCategoryController::class, 'toggle'])->whereIn('kind', ['category', 'business'])->whereNumber('id')->name('vms-setup.vendor-category.toggle');
        Route::get('/vms-setup/company-department/{kind}/json', [Vms\CompanyDepartmentController::class, 'json'])->whereIn('kind', ['company', 'department'])->name('vms-setup.company-department.json');
        Route::post('/vms-setup/company-department/{kind}', [Vms\CompanyDepartmentController::class, 'store'])->whereIn('kind', ['company', 'department'])->name('vms-setup.company-department.store');
        Route::get('/vms-setup/company-department/{kind}/{id}/edit', [Vms\CompanyDepartmentController::class, 'edit'])->whereIn('kind', ['company', 'department'])->name('vms-setup.company-department.edit');
        Route::put('/vms-setup/company-department/{kind}/{id}', [Vms\CompanyDepartmentController::class, 'update'])->whereIn('kind', ['company', 'department'])->name('vms-setup.company-department.update');
        Route::get('/vms-setup/company-department', [Vms\CompanyDepartmentController::class, 'index'])->name('vms-setup.company-department');
        Route::get('/vms-setup/bank/json', [Vms\BankController::class, 'json'])->name('vms-setup.bank.json');
        Route::post('/vms-setup/bank', [Vms\BankController::class, 'store'])->name('vms-setup.bank.store');
        Route::get('/vms-setup/bank/{id}/edit', [Vms\BankController::class, 'edit'])->name('vms-setup.bank.edit');
        Route::put('/vms-setup/bank/{id}', [Vms\BankController::class, 'update'])->name('vms-setup.bank.update');
        Route::get('/vms-setup/bank', [Vms\BankController::class, 'index'])->name('vms-setup.bank');
        Route::get('/vms-setup/users/json', [Vms\UserController::class, 'json'])->name('vms-setup.users.json');
        Route::post('/vms-setup/users', [Vms\UserController::class, 'store'])->name('vms-setup.users.store');
        Route::get('/vms-setup/users/{id}/edit', [Vms\UserController::class, 'edit'])->whereNumber('id')->name('vms-setup.users.edit');
        Route::put('/vms-setup/users/{id}', [Vms\UserController::class, 'update'])->whereNumber('id')->name('vms-setup.users.update');
        Route::put('/vms-setup/users/{id}/toggle', [Vms\UserController::class, 'toggle'])->whereNumber('id')->name('vms-setup.users.toggle');
        Route::get('/vms-setup/users', [Vms\UserController::class, 'index'])->name('vms-setup.users');

        // Dashboard Setup: arrange the blocks of each dashboard (table ms_dashboard_layout on pgsql2)
        Route::get('/dashboard-setup', [App\Http\Controllers\DashboardLayoutController::class, 'index'])->name('dashboard-setup');
        Route::put('/dashboard-setup/{dash}', [App\Http\Controllers\DashboardLayoutController::class, 'save'])->name('dashboard-setup.save');
        Route::delete('/dashboard-setup/{dash}', [App\Http\Controllers\DashboardLayoutController::class, 'reset'])->name('dashboard-setup.reset');
        Route::get('/dashboard-menu', [DashboardMenuController::class, 'index'])->name('dashboard-menu');
        Route::post('/dashboard-menu/tile', [DashboardMenuController::class, 'saveTile'])->name('dashboard-menu.tile');
        Route::put('/dashboard-menu/map/{dash}', [DashboardMenuController::class, 'saveMap'])->name('dashboard-menu.map');
        Route::patch('/dashboard-menu/map/{dash}/row', [DashboardMenuController::class, 'saveRow'])->name('dashboard-menu.map.row');
        Route::get('/dashboard-menu/plaud/{dash}', [App\Http\Controllers\PlaudController::class, 'adminShow'])->name('dashboard-menu.plaud');
        Route::put('/dashboard-menu/plaud/{dash}', [App\Http\Controllers\PlaudController::class, 'adminSave'])->name('dashboard-menu.plaud.save');

        // Dashboard Setup > Summary Setup (OM | GM switcher; layout of the Summary panels; table on pgsql2)
        Route::prefix('summary-setup')->controller(App\Http\Controllers\SummarySetupController::class)->group(function () {
            Route::get('/', fn () => redirect()->route('summary-setup', 'om'))->name('summary-setup.home');
            Route::get('/{p}', 'index')->whereIn('p', ['om', 'gm'])->name('summary-setup');
            Route::put('/{p}', 'save')->whereIn('p', ['om', 'gm'])->name('summary-setup.save');
            Route::delete('/{p}', 'reset')->whereIn('p', ['om', 'gm'])->name('summary-setup.reset');
        });

        Route::get('/manage-approvals', [ManageApprovalController::class, 'index'])->name('manage-approvals');
        Route::get('/manage-approvals/json', [ManageApprovalController::class, 'search'])->name('manage-approvals.json');
        Route::post('/manage-approvals/{id}/set-status', [ManageApprovalController::class, 'setStatus'])->name('manage-approvals.set-status');
        Route::put('/manage-approvals/{id}/update-line', [ManageApprovalController::class, 'updateLine'])->name('manage-approvals.update-line');
        Route::post('/manage-approvals/transfer/preview', [ManageApprovalController::class, 'transferPreview'])->name('manage-approvals.transfer.preview');
        Route::post('/manage-approvals/transfer/confirm', [ManageApprovalController::class, 'transferConfirm'])->name('manage-approvals.transfer.confirm');

        Route::get('/companies', [CompanyController::class, 'index'])->name('companies');
        Route::get('/companies/json', [CompanyController::class, 'json'])->name('companies.json');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::get('/companies/{id}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('/companies/{id}', [CompanyController::class, 'update'])->name('companies.update');
        Route::put('/companies/{id}/toggle-status', [CompanyController::class, 'toggleStatus'])->name('companies.toggle-status');

        Route::get('/companies/sites/json', [MsSiteController::class, 'json'])->name('companies.sites.json');
        Route::post('/companies/sites', [MsSiteController::class, 'store'])->name('companies.sites.store');
        Route::get('/companies/sites/{id}/edit', [MsSiteController::class, 'edit'])->name('companies.sites.edit');
        Route::put('/companies/sites/{id}', [MsSiteController::class, 'update'])->name('companies.sites.update');
        Route::put('/companies/sites/{id}/toggle-status', [MsSiteController::class, 'toggleStatus'])->name('companies.sites.toggle-status');

        Route::get('/companies/placement-locations/json', [CompanyAddressController::class, 'json'])->name('companies.placement-locations.json');
        Route::post('/companies/placement-locations', [CompanyAddressController::class, 'store'])->name('companies.placement-locations.store');
        Route::get('/companies/placement-locations/{id}/edit', [CompanyAddressController::class, 'edit'])->name('companies.placement-locations.edit');
        Route::put('/companies/placement-locations/{id}', [CompanyAddressController::class, 'update'])->name('companies.placement-locations.update');
        Route::put('/companies/placement-locations/{id}/toggle-status', [CompanyAddressController::class, 'toggleStatus'])->name('companies.placement-locations.toggle-status');

        Route::get('/department', [DepartmentsController::class, 'index'])->name('department');
        Route::get('/department/json', [DepartmentsController::class, 'json'])->name('department.json');
        Route::post('/department', [DepartmentsController::class, 'store'])->name('department.store');
        Route::get('/department/{id}/edit', [DepartmentsController::class, 'edit'])->name('department.edit');
        Route::put('/department/{id}', [DepartmentsController::class, 'update'])->name('department.update');
        Route::put('/department/{id}/toggle-status', [DepartmentsController::class, 'toggleStatus'])->name('department.toggle-status');

        Route::get('/department/fin/json', [DepartmentsController::class, 'jsonFin'])->name('department.fin.json');
        Route::post('/department/fin', [DepartmentsController::class, 'storeFin'])->name('department.fin.store');
        Route::get('/department/fin/{id}/edit', [DepartmentsController::class, 'editFin'])->name('department.fin.edit');
        Route::put('/department/fin/{id}', [DepartmentsController::class, 'updateFin'])->name('department.fin.update');
        Route::put('/department/fin/{id}/toggle-status', [DepartmentsController::class, 'toggleStatusFin'])->name('department.fin.toggle-status');

        Route::get('/department/finmaster/json', [DepartmentsController::class, 'jsonFinMaster'])->name('department.finmaster.json');
        Route::post('/department/finmaster', [DepartmentsController::class, 'storeFinMaster'])->name('department.finmaster.store');
        Route::get('/department/finmaster/{id}/edit', [DepartmentsController::class, 'editFinMaster'])->name('department.finmaster.edit');
        Route::put('/department/finmaster/{id}', [DepartmentsController::class, 'updateFinMaster'])->name('department.finmaster.update');
        Route::put('/department/finmaster/{id}/toggle-status', [DepartmentsController::class, 'toggleStatusFinMaster'])->name('department.finmaster.toggle-status');

        Route::get('/department/opr/json', [DepartmentsController::class, 'jsonOpr'])->name('department.opr.json');
        Route::post('/department/opr', [DepartmentsController::class, 'storeOpr'])->name('department.opr.store');
        Route::get('/department/opr/{id}/edit', [DepartmentsController::class, 'editOpr'])->name('department.opr.edit');
        Route::put('/department/opr/{id}', [DepartmentsController::class, 'updateOpr'])->name('department.opr.update');
        Route::put('/department/opr/{id}/toggle-status', [DepartmentsController::class, 'toggleStatusOpr'])->name('department.opr.toggle-status');

        Route::get('/department/hr/json', [DepartmentsController::class, 'jsonHr'])->name('department.hr.json');
        Route::post('/department/hr', [DepartmentsController::class, 'storeHr'])->name('department.hr.store');
        Route::get('/department/hr/{id}/edit', [DepartmentsController::class, 'editHr'])->name('department.hr.edit');
        Route::put('/department/hr/{id}', [DepartmentsController::class, 'updateHr'])->name('department.hr.update');
        Route::put('/department/hr/{id}/toggle-status', [DepartmentsController::class, 'toggleStatusHr'])->name('department.hr.toggle-status');

        Route::get('/department/division/json', [DepartmentsController::class, 'jsonDivision'])->name('department.division.json');
        Route::post('/department/division', [DepartmentsController::class, 'storeDivision'])->name('department.division.store');
        Route::get('/department/division/{id}/edit', [DepartmentsController::class, 'editDivision'])->name('department.division.edit');
        Route::put('/department/division/{id}', [DepartmentsController::class, 'updateDivision'])->name('department.division.update');
        Route::put('/department/division/{id}/toggle-status', [DepartmentsController::class, 'toggleStatusDivision'])->name('department.division.toggle-status');

        Route::get('/grading', [GradingController::class, 'index'])->name('grading');
        Route::get('/grading/json', [GradingController::class, 'json'])->name('grading.json');
        Route::post('/grading', [GradingController::class, 'store'])->name('grading.store');
        Route::get('/grading/{id}/edit', [GradingController::class, 'edit'])->name('grading.edit');
        Route::put('/grading/{id}', [GradingController::class, 'update'])->name('grading.update');
        Route::put('/grading/{id}/toggle-status', [GradingController::class, 'toggleStatus'])->name('grading.toggle-status');

        Route::get('/grading/subgrading/json', [GradingController::class, 'jsonSub'])->name('grading.subgrading.json');
        Route::post('/grading/subgrading', [GradingController::class, 'storeSub'])->name('grading.subgrading.store');
        Route::get('/grading/subgrading/{id}/edit', [GradingController::class, 'editSub'])->name('grading.subgrading.edit');
        Route::put('/grading/subgrading/{id}', [GradingController::class, 'updateSub'])->name('grading.subgrading.update');
        Route::put('/grading/subgrading/{id}/toggle-status', [GradingController::class, 'toggleStatusSub'])->name('grading.subgrading.toggle-status');

        Route::get('/categories', [MsCategoryController::class, 'index'])->name('categories');
        Route::get('/categories/json', [MsCategoryController::class, 'json'])->name('categories.json');
        Route::post('/categories', [MsCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [MsCategoryController::class, 'edit']);
        Route::put('/categories/{id}', [MsCategoryController::class, 'update']);
        Route::put('/categories/{id}/toggle-status', [MsCategoryController::class, 'toggleStatus']);

        Route::get('/training-reschedule-emails', [RescheduleEmailQueueController::class, 'index'])->name('reschedule_email_queue');
        Route::post('/training-reschedule-emails/{id}/resend', [RescheduleEmailQueueController::class, 'resend'])->name('reschedule_email_queue.resend');

        Route::get('/group-acc-specific', [GroupAccspecificController::class, 'index'])->name('group_acc_specific');
        Route::get('/group-acc-specific/json', [GroupAccspecificController::class, 'json'])->name('group_acc_specific.json');
        Route::post('/group-acc-specific', [GroupAccspecificController::class, 'store'])->name('group_acc_specific.store');
        Route::get('/group-acc-specific/{id}/edit', [GroupAccspecificController::class, 'edit'])->name('group_acc_specific.edit');
        Route::put('/group-acc-specific/{id}', [GroupAccspecificController::class, 'update'])->name('group_acc_specific.update');
        Route::put('/group-acc-specific/{id}/toggle-status', [GroupAccspecificController::class, 'toggleStatus'])->name('group_acc_specific.toggle-status');

        Route::get('/autonbrs', [AutonbrController::class, 'index'])->name('autonbrs');
        Route::get('/autonbrs/json', [AutonbrController::class, 'json'])->name('autonbrs.json');
        Route::post('/autonbrs', [AutonbrController::class, 'store'])->name('autonbrs.store');
        Route::get('/autonbrs/{id}/edit', [AutonbrController::class, 'edit']);
        Route::put('/autonbrs/{id}', [AutonbrController::class, 'update']);
        Route::put('/autonbrs/{id}/toggle-status', [AutonbrController::class, 'toggleStatus']);

        // Route::get('/inventories', [InventoryController::class, 'index'])->name('inventories');
        // Route::get('/inventories/json', [InventoryController::class, 'json'])->name('inventories.json');
        // Route::post('/inventories', [InventoryController::class, 'store'])->name('inventories.store');
        // Route::get('/inventories/{id}/edit', [InventoryController::class, 'edit'])->name('inventories.edit');
        // Route::put('/inventories/{id}', [InventoryController::class, 'update'])->name('inventories.update');
        // Route::put('/inventories/{id}/toggle-status', [InventoryController::class, 'toggleStatus'])->name('inventories.toggle-status');

        Route::get('/locations', [LocationController::class, 'index'])->name('locations');

        Route::get('/locations/json', [LocationController::class, 'locationJson'])->name('locations.json');
        Route::post('/locations', [LocationController::class, 'storeLocation'])->name('locations.store');
        Route::get('/locations/{id}/edit', [LocationController::class, 'editLocation'])->name('locations.edit');
        Route::put('/locations/{id}', [LocationController::class, 'updateLocation'])->name('locations.update');
        Route::put('/locations/{id}/toggle-status', [LocationController::class, 'toggleLocationStatus'])->name('locations.toggle-status');

        // Sub Locations that exist in the tenancy tenant master but not yet here
        Route::get('/sub-locations/from-tenant', [TenantSubLocationController::class, 'index'])->name('sub_locations.from_tenant');
        Route::get('/sub-locations/from-tenant/json', [TenantSubLocationController::class, 'json'])->name('sub_locations.from_tenant.json');
        Route::post('/sub-locations/from-tenant', [TenantSubLocationController::class, 'store'])->name('sub_locations.from_tenant.store');
        Route::post('/sub-locations/from-tenant/link', [TenantSubLocationController::class, 'link'])->name('sub_locations.from_tenant.link');
        Route::delete('/sub-locations/from-tenant/link', [TenantSubLocationController::class, 'unlink'])->name('sub_locations.from_tenant.unlink');

        Route::get('/sub-locations/json', [LocationController::class, 'subLocationJson'])->name('sub_locations.json');
        Route::post('/sub-locations', [LocationController::class, 'storeSubLocation'])->name('sub_locations.store');
        Route::get('/sub-locations/{id}/edit', [LocationController::class, 'editSubLocation'])->name('sub_locations.edit');
        Route::put('/sub-locations/{id}', [LocationController::class, 'updateSubLocation'])->name('sub_locations.update');
        Route::put('/sub-locations/{id}/toggle-status', [LocationController::class, 'toggleSubLocationStatus'])->name('sub_locations.toggle-status');

        Route::get('/tops', [TopController::class, 'index'])->name('tops');
        Route::get('/tops/json', [TopController::class, 'topJson'])->name('tops.json');
        Route::post('/tops', [TopController::class, 'storeTop'])->name('tops.store');
        Route::get('/tops/{id}/edit', [TopController::class, 'editTop'])->name('tops.edit');
        Route::put('/tops/{id}', [TopController::class, 'updateTop'])->name('tops.update');
        Route::put('/tops/{id}/toggle-status', [TopController::class, 'toggleTopStatus'])->name('tops.toggle-status');

        Route::get('/top-details/json', [TopController::class, 'topDetailJson'])->name('top_details.json');
        Route::post('/top-details', [TopController::class, 'storeTopDetail'])->name('top_details.store');
        Route::get('/top-details/{id}/edit', [TopController::class, 'editTopDetail'])->name('top_details.edit');
        Route::put('/top-details/{id}', [TopController::class, 'updateTopDetail'])->name('top_details.update');
        Route::put('/top-details/{id}/toggle-status', [TopController::class, 'toggleTopDetailStatus'])->name('top_details.toggle-status');

        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants');
        Route::get('/tenants/json', [TenantController::class, 'json'])->name('tenants.json');
        Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::get('/tenants/{id}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
        Route::put('/tenants/{id}', [TenantController::class, 'update'])->name('tenants.update');
        Route::put('/tenants/{id}/toggle-status', [TenantController::class, 'toggleStatus'])->name('tenants.toggle-status');

        Route::get('/sys-calendar', [SysCalendarController::class, 'index'])->name('sys-calendar');
        Route::get('/sys-calendar/json', [SysCalendarController::class, 'json'])->name('sys-calendar.json');
        Route::post('/sys-calendar', [SysCalendarController::class, 'store'])->name('sys-calendar.store');
        Route::get('/sys-calendar/{id}/edit', [SysCalendarController::class, 'edit'])->name('sys-calendar.edit');
        Route::post('/sys-calendar/{id}', [SysCalendarController::class, 'update'])->name('sys-calendar.update');
        Route::put('/sys-calendar/{id}/toggle-status', [SysCalendarController::class, 'toggleStatus'])->name('sys-calendar.toggle-status');

        Route::get('/business-units/json', [BusinessUnitController::class, 'json'])->name('business-units.json');
        Route::post('/business-units', [BusinessUnitController::class, 'store'])->name('business-units.store');
        Route::get('/business-units/{id}/edit', [BusinessUnitController::class, 'edit'])->name('business-units.edit');
        Route::put('/business-units/{id}', [BusinessUnitController::class, 'update'])->name('business-units.update');
        Route::put('/business-units/{id}/toggle-status', [BusinessUnitController::class, 'toggleStatus'])->name('business-units.toggle-status');

        Route::get('/company-budgets/json', [HrCompanyBudgetController::class, 'json'])->name('company-budgets.json');
        Route::post('/company-budgets', [HrCompanyBudgetController::class, 'store'])->name('company-budgets.store');
        Route::get('/company-budgets/{id}/edit', [HrCompanyBudgetController::class, 'edit'])->name('company-budgets.edit');
        Route::put('/company-budgets/{id}', [HrCompanyBudgetController::class, 'update'])->name('company-budgets.update');
        Route::put('/company-budgets/{id}/toggle-status', [HrCompanyBudgetController::class, 'toggleStatus'])->name('company-budgets.toggle-status');
        Route::delete('/company-budgets/{id}', [HrCompanyBudgetController::class, 'destroy'])->name('company-budgets.destroy');

        Route::get('/budget-entities/json', [MsEntityController::class, 'json'])->name('budget-entities.json');
        Route::post('/budget-entities', [MsEntityController::class, 'store'])->name('budget-entities.store');
        Route::get('/budget-entities/{id}/edit', [MsEntityController::class, 'edit'])->name('budget-entities.edit');
        Route::put('/budget-entities/{id}', [MsEntityController::class, 'update'])->name('budget-entities.update');
        Route::put('/budget-entities/{id}/toggle-status', [MsEntityController::class, 'toggleStatus'])->name('budget-entities.toggle-status');
        Route::delete('/budget-entities/{id}', [MsEntityController::class, 'destroy'])->name('budget-entities.destroy');

        Route::get('/attachments-master', [AttachmentMasterController::class, 'index'])->name('attachments-master');
        Route::get('/send-email', [SendApprovalEmailController::class, 'index'])->name('send-email');
        Route::get('/send-email/users', [SendApprovalEmailController::class, 'users'])->name('send-email.users');
        Route::get('/send-email/pending', [SendApprovalEmailController::class, 'pending'])->name('send-email.pending');
        Route::post('/send-email', [SendApprovalEmailController::class, 'send'])->middleware('throttle:6,1')->name('send-email.send');
        Route::get('/send-email/customer', [\App\Http\Controllers\CustomerEmailController::class, 'index'])->name('send-email.customer.index');
        Route::get('/send-email/customer/template', [\App\Http\Controllers\CustomerEmailController::class, 'template'])->name('send-email.customer.template');
        Route::post('/send-email/customer/history', [\App\Http\Controllers\CustomerEmailController::class, 'moveHistory'])->name('send-email.customer.history');
        Route::post('/send-email/customer/import', [\App\Http\Controllers\CustomerEmailController::class, 'import'])->name('send-email.customer.import');
        Route::post('/send-email/customer', [\App\Http\Controllers\CustomerEmailController::class, 'send'])->middleware('throttle:6,1')->name('send-email.customer.send');
        Route::get('/attachments-master/json', [AttachmentMasterController::class, 'json'])->name('attachments-master.json');
        Route::get('/attachments-master/{id}/view', [AttachmentMasterController::class, 'viewMasterAttachment'])->where('id', '[0-9]+')->name('attachments-master.view');
        Route::post('/attachments-master/{id}/replace', [AttachmentMasterController::class, 'replaceMasterAttachment'])->where('id', '[0-9]+')->name('attachments-master.replace');
        Route::get('/attachments-master/parking/json', [AttachmentMasterController::class, 'parkingJson'])->name('attachments-master.parking.json');
        Route::get('/attachments-master/parking/{id}/{type}/view', [AttachmentMasterController::class, 'viewParkingAttachment'])->where('id', '[0-9]+')->name('attachments-master.parking.view');
        Route::post('/attachments-master/parking/{id}', [AttachmentMasterController::class, 'updateParkingAttachments'])->where('id', '[0-9]+')->name('attachments-master.parking.update');
        Route::put('/attachments-master/{id}/toggle-status', [AttachmentMasterController::class, 'toggleStatus'])->name('attachments-master.toggle-status');
        Route::get('/attachments-master/legacy/{id}/view', [AttachmentMasterController::class, 'viewLegacy'])->where('id', '[0-9]+')->name('attachments-master.legacy.view');
        Route::delete('/attachments/{id}', [AttachmentMasterController::class, 'delete'])
            ->name('attachments.delete');

        // Global Settings > Project Setup — restore archived Projects/Tasks.
        Route::controller(ProjectArchiveController::class)->group(function () {
            Route::get('/project-archive', 'projects')->name('project-archive');
            Route::get('/project-archive/json', 'projectsJson')->name('project-archive.json');
            Route::put('/project-archive/{projectId}/restore', 'restoreProject')->name('project-archive.restore');

            Route::get('/task-archive', 'tasks')->name('task-archive');
            Route::get('/task-archive/json', 'tasksJson')->name('task-archive.json');
            Route::put('/task-archive/{source}/{taskId}/restore', 'restoreTask')->name('task-archive.restore');
        });

        // Global Settings > Project Setup — Status Master (view/add/edit/delete
        // the status masters behind the Team / Project / Task boards).
        Route::controller(ProjectStatusMasterController::class)->prefix('project-status')->name('project-status.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/project-statuses', 'projectStatuses')->name('project.list');
            Route::post('/project-statuses', 'storeProjectStatus')->name('project.store');
            Route::put('/project-statuses/{statusId}', 'updateProjectStatus')->name('project.update');
            Route::post('/project-statuses/{statusId}/toggle', 'toggleProjectStatus')->name('project.toggle');

            Route::get('/teams', 'teams')->name('teams');
            Route::get('/teams/{teamId}/statuses', 'teamStatuses')->name('team.statuses');
            Route::put('/teams/{teamId}/statuses', 'syncTeamStatuses')->name('team.sync');

            Route::get('/projects', 'projectsList')->name('projects');
            Route::get('/task/{kind}/{ownerId}', 'taskStatuses')->name('task.list');
            Route::post('/task/{kind}/{ownerId}', 'storeTaskStatus')->name('task.store');
            Route::put('/task/{kind}/{ownerId}/{statusId}', 'updateTaskStatus')->name('task.update');
            Route::post('/task/{kind}/{ownerId}/{statusId}/toggle', 'toggleTaskStatus')->name('task.toggle');
        });
    }); // end admin middleware

    // ── Vendors: accessible to admin and PURCHACCESS (authorization enforced in VendorController) ──
    Route::get('/vms/invoice-register', [Vms\InvoiceRegisterController::class, 'index'])->name('vms.invoice-register.index');
    Route::get('/vms/invoice-register/{kind}/{id}', [Vms\InvoiceRegisterController::class, 'show'])->whereIn('kind', ['po', 'kontrak'])->whereNumber('id')->name('vms.invoice-register.show');
    Route::post('/vms/invoice-register/{kind}/{id}/decision', [Vms\InvoiceRegisterController::class, 'decide'])->whereIn('kind', ['po', 'kontrak'])->whereNumber('id')->name('vms.invoice-register.decide');
    Route::get('/vms/purchase-orders', [Vms\PurchaseOrderController::class, 'index'])->name('vms.purchase-orders.index');
    Route::get('/vms/purchase-orders/{type}/{id}', [Vms\PurchaseOrderController::class, 'show'])->whereIn('type', ['po', 'spk', 'kontrak'])->whereNumber('id')->name('vms.purchase-orders.show');
    Route::get('/vms/vendors', [Vms\VendorController::class, 'index'])->name('vms.vendors.index');
    Route::get('/vms/vendors/tab/{tab}/json', [Vms\VendorController::class, 'json'])->name('vms.vendors.json');
    Route::get('/vms/vendors/{id}/company-profile', [Vms\VendorController::class, 'companyProfile'])->whereNumber('id')->name('vms.vendors.company-profile');
    Route::get('/vms/vendors/{id}/registration', [Vms\VendorController::class, 'registration'])->whereNumber('id')->name('vms.vendors.registration');
    Route::post('/vms/vendors/{id}/registration', [Vms\VendorController::class, 'decideRegistration'])->whereNumber('id')->name('vms.vendors.registration.decide');
    Route::get('/vms/vendors/{id}/incomplete', [Vms\VendorController::class, 'incomplete'])->whereNumber('id')->name('vms.vendors.incomplete');
    Route::get('/vms/vendors/{id}/profile/{mode}', [Vms\VendorController::class, 'profile'])->whereNumber('id')->whereIn('mode', ['review', 'master'])->name('vms.vendors.profile');
    Route::post('/vms/vendors/{id}/profile/review', [Vms\VendorController::class, 'profileDecision'])->whereNumber('id')->name('vms.vendors.profile.decide');
    Route::post('/vms/vendors/{id}/profile/{mode}/chat', [Vms\VendorController::class, 'profileChat'])->whereNumber('id')->whereIn('mode', ['review', 'master'])->name('vms.vendors.profile.chat');
    Route::put('/vms/vendors/{id}/profile/{mode}/password', [Vms\VendorController::class, 'profilePassword'])->whereNumber('id')->whereIn('mode', ['review', 'master'])->name('vms.vendors.profile.password');
    Route::get('/vms/vendors/{id}', [Vms\VendorController::class, 'show'])->whereNumber('id')->name('vms.vendors.show');

    Route::get('/vendors', [VendorController::class, 'index'])->name('vendors');
    Route::get('/vendors/json', [VendorController::class, 'json'])->name('vendors.json');
    Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
    Route::get('/vendors/{id}/edit', [VendorController::class, 'edit'])->name('vendors.edit');
    Route::put('/vendors/{id}', [VendorController::class, 'update'])->name('vendors.update');
    Route::put('/vendors/{id}/toggle-status', [VendorController::class, 'toggleStatus'])->name('vendors.toggle-status');
    Route::post('/vendors/sync', [VendorController::class, 'syncVendor'])->name('vendors.sync');

    // ── Admin Surabaya (adminsby): scoped duplicate of Users / Manage Approval ──
    Route::middleware('adminsby')->group(function () {
        Route::get('/users-sby', [UsersController::class, 'index'])->name('users-sby');
        Route::get('/users-sby/json', [UsersController::class, 'json'])->name('users-sby.json');
        Route::get('/users-sby/duplicates/json', [UsersController::class, 'duplicatesJson'])->name('users-sby.duplicates.json');
        Route::get('/users-sby/inactive/json', [UsersController::class, 'inactiveJson'])->name('users-sby.inactive.json');
        Route::post('/users-sby', [UsersController::class, 'store'])->name('users-sby.store');
        Route::get('/users-sby/{id}/edit', [UsersController::class, 'edit'])->name('users-sby.edit');
        Route::put('/users-sby/{post}', [UsersController::class, 'update'])->name('users-sby.update');
        Route::put('/users-sby/{id}/toggle-status', [UsersController::class, 'toggleStatus'])->name('users-sby.toggle-status');
        Route::post('/users-sby/bulk-deactivate', [UsersController::class, 'bulkDeactivate'])->name('users-sby.bulk-deactivate');
        Route::post('/users-sby/{id}/impersonate', [UsersController::class, 'impersonate'])->name('users-sby.impersonate');

        Route::get('/manage-approvals-sby', [ManageApprovalController::class, 'index'])->name('manage-approvals-sby');
        Route::get('/manage-approvals-sby/json', [ManageApprovalController::class, 'search'])->name('manage-approvals-sby.json');
        Route::post('/manage-approvals-sby/{id}/set-status', [ManageApprovalController::class, 'setStatus'])->name('manage-approvals-sby.set-status');
        Route::put('/manage-approvals-sby/{id}/update-line', [ManageApprovalController::class, 'updateLine'])->name('manage-approvals-sby.update-line');
        Route::post('/manage-approvals-sby/transfer/preview', [ManageApprovalController::class, 'transferPreview'])->name('manage-approvals-sby.transfer.preview');
        Route::post('/manage-approvals-sby/transfer/confirm', [ManageApprovalController::class, 'transferConfirm'])->name('manage-approvals-sby.transfer.confirm');

        Route::get('/approvals-sby', [MsApprovalController::class, 'index'])->name('approvals-sby');
        Route::get('/approvals-sby/json', [MsApprovalController::class, 'json'])->name('approvals-sby.json');
        Route::post('/approvals-sby', [MsApprovalController::class, 'store'])->name('approvals-sby.store');
        Route::get('/approvals-sby/{id}/edit', [MsApprovalController::class, 'edit'])->name('approvals-sby.edit');
        Route::put('/approvals-sby/{id}', [MsApprovalController::class, 'update'])->name('approvals-sby.update');
        Route::put('/approvals-sby/{id}/toggle-status', [MsApprovalController::class, 'toggleStatus'])->name('approvals-sby.toggle-status');
        Route::get('/approvals-sby/departments', [MsApprovalController::class, 'departmentHR'])->name('approvals-sby.departments');
        Route::get('/approvals-sby/conditions', [MsApprovalController::class, 'conditions'])->name('approvals-sby.conditions');
        Route::get('/approvals-sby/group', [MsApprovalController::class, 'groupLines'])->name('approvals-sby.group');
        Route::get('/approvals-sby/departments-by-source', [MsApprovalController::class, 'departmentsBySource'])->name('approvals-sby.departments_by_source');

        Route::get('/approvals-groupbiaya-sby', [MsApprovalGroupBiayaController::class, 'index'])->name('approvalsgroupbiaya-sby');
        Route::get('/approvals-groupbiaya-sby/json', [MsApprovalGroupBiayaController::class, 'json'])->name('approvalsgroupbiaya-sby.json');
        Route::post('/approvals-groupbiaya-sby', [MsApprovalGroupBiayaController::class, 'store'])->name('approvalsgroupbiaya-sby.store');
        Route::get('/approvals-groupbiaya-sby/{id}/edit', [MsApprovalGroupBiayaController::class, 'edit'])->name('approvalsgroupbiaya-sby.edit');
        Route::put('/approvals-groupbiaya-sby/{id}', [MsApprovalGroupBiayaController::class, 'update'])->name('approvalsgroupbiaya-sby.update');
        Route::put('/approvals-groupbiaya-sby/{id}/toggle-status', [MsApprovalGroupBiayaController::class, 'toggleStatus'])->name('approvalsgroupbiaya-sby.toggle');
        Route::get('/approvals-groupbiaya-sby/departments/list', [MsApprovalGroupBiayaController::class, 'departments'])->name('approvalsgroupbiaya-sby.departments');
    });

    // ── Group Biaya Non Purch (admin + cost control) ──────────────────────────
    Route::get('/groupbiaya-nonpurch', [MsGroupbiayaNonPurchController::class, 'index'])->name('groupbiayanonpurch');
    Route::get('/groupbiaya-nonpurch/json', [MsGroupbiayaNonPurchController::class, 'json'])->name('groupbiayanonpurch.json');
    Route::post('/groupbiaya-nonpurch/store', [MsGroupbiayaNonPurchController::class, 'store'])->name('groupbiayanonpurch.store');
    Route::get('/groupbiaya-nonpurch/{id}/edit', [MsGroupbiayaNonPurchController::class, 'edit'])->name('groupbiayanonpurch.edit');
    Route::put('/groupbiaya-nonpurch/{id}', [MsGroupbiayaNonPurchController::class, 'update'])->name('groupbiayanonpurch.update');
    Route::put('/groupbiaya-nonpurch/{id}/toggle-status', [MsGroupbiayaNonPurchController::class, 'toggleStatus'])->name('groupbiayanonpurch.toggle-status');
    Route::get('/groupbiaya-nonpurch/companies', [MsGroupbiayaNonPurchController::class, 'companies'])->name('groupbiayanonpurch.companies');
    Route::get('/groupbiaya-nonpurch/departments', [MsGroupbiayaNonPurchController::class, 'departments'])->name('groupbiayanonpurch.departments');
    Route::get('/groupbiaya-nonpurch/budget/{id}/edit', [MsGroupbiayaNonPurchController::class, 'budgetEdit'])->name('groupbiayanonpurch.budget.edit');
    Route::post('/groupbiaya-nonpurch/budget', [MsGroupbiayaNonPurchController::class, 'budgetStore'])->name('groupbiayanonpurch.budget.store');
    Route::post('/groupbiaya-nonpurch/budget/batch', [MsGroupbiayaNonPurchController::class, 'budgetBatchStore'])->name('groupbiayanonpurch.budget.batch');
    Route::put('/groupbiaya-nonpurch/budget/{id}', [MsGroupbiayaNonPurchController::class, 'budgetUpdate'])->name('groupbiayanonpurch.budget.update');
    Route::put('/groupbiaya-nonpurch/budget/{id}/toggle-status', [MsGroupbiayaNonPurchController::class, 'budgetToggleStatus'])->name('groupbiayanonpurch.budget.toggle-status');
    Route::get('/groupbiaya-nonpurch/{groupbiayaId}/budget', [MsGroupbiayaNonPurchController::class, 'budgetJson'])->name('groupbiayanonpurch.budget.json');

    // Cost Controller Access (Tab 2)
    Route::get('/groupbiaya-nonpurch/cc/companies', [MsGroupbiayaNonPurchController::class, 'ccCompaniesJson'])->name('groupbiayanonpurch.cc.companies');
    Route::get('/groupbiaya-nonpurch/cc/departments-fin', [MsGroupbiayaNonPurchController::class, 'ccDepartmentFinJson'])->name('groupbiayanonpurch.cc.departments-fin');
    Route::get('/groupbiaya-nonpurch/cc/all-groupbiaya', [MsGroupbiayaNonPurchController::class, 'ccAllGroupbiayaJson'])->name('groupbiayanonpurch.cc.all-groupbiaya');
    Route::get('/groupbiaya-nonpurch/cc/business-units', [MsGroupbiayaNonPurchController::class, 'ccBusinessUnitsJson'])->name('groupbiayanonpurch.cc.business-units');
    Route::get('/groupbiaya-nonpurch/cc/budget-coa', [MsGroupbiayaNonPurchController::class, 'ccBudgetCoaJson'])->name('groupbiayanonpurch.cc.budget-coa');
    Route::get('/groupbiaya-nonpurch/cc/{deptFinId}/groupbiaya', [MsGroupbiayaNonPurchController::class, 'ccGroupbiayaJson'])->name('groupbiayanonpurch.cc.groupbiaya');
    Route::get('/groupbiaya-nonpurch/cc/{deptFinId}/{groupbiayaId}/coa', [MsGroupbiayaNonPurchController::class, 'ccCoaJson'])->name('groupbiayanonpurch.cc.coa');
    Route::post('/groupbiaya-nonpurch/cc/assign-groupbiaya', [MsGroupbiayaNonPurchController::class, 'ccAssignGroupbiaya'])->name('groupbiayanonpurch.cc.assign-groupbiaya');
    Route::post('/groupbiaya-nonpurch/cc/assign-coa', [MsGroupbiayaNonPurchController::class, 'ccAssignCoa'])->name('groupbiayanonpurch.cc.assign-coa');
    Route::post('/groupbiaya-nonpurch/cc/unassign-groupbiaya', [MsGroupbiayaNonPurchController::class, 'ccUnassignGroupbiaya'])->name('groupbiayanonpurch.cc.unassign-groupbiaya');
    Route::post('/groupbiaya-nonpurch/cc/unassign-coa', [MsGroupbiayaNonPurchController::class, 'ccUnassignCoa'])->name('groupbiayanonpurch.cc.unassign-coa');

    Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan');
    Route::get('/kendaraan/json', [KendaraanController::class, 'json'])->name('kendaraan.json');
    Route::post('/kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
    Route::get('/kendaraan/{id}/edit', [KendaraanController::class, 'edit'])->name('kendaraan.edit');
    Route::put('/kendaraan/{id}', [KendaraanController::class, 'update'])->name('kendaraan.update');
    Route::put('/kendaraan/{id}/toggle-status', [KendaraanController::class, 'toggleStatus'])->name('kendaraan.toggle-status');

    Route::get('/performance-management', [PerformanceManagementController::class, 'index'])->name('performance-management');
    Route::get('/performance-management/compare/live/json', [PerformanceManagementController::class, 'compareLiveJson'])->name('performance-management.compare.live.json');
    Route::get('/performance-management/compare/local/json', [PerformanceManagementController::class, 'compareLocalJson'])->name('performance-management.compare.local.json');
    Route::post('/performance-management/compare/sync', [PerformanceManagementController::class, 'syncOne'])->name('performance-management.compare.sync');
    Route::post('/performance-management/compare/sync-all', [PerformanceManagementController::class, 'syncAll'])->name('performance-management.compare.sync-all');
    Route::post('/performance-management/compare/deactivate', [PerformanceManagementController::class, 'deactivateLocal'])->name('performance-management.compare.deactivate');
    Route::get('/performance-management/users/json', [PerformanceManagementController::class, 'userCandidatesJson'])->name('performance-management.users.json');
    Route::post('/performance-management/users', [PerformanceManagementController::class, 'storeUser'])->name('performance-management.users.store');
    Route::get('/performance-management/users/resigned/json', [PerformanceManagementController::class, 'resignedUsersJson'])->name('performance-management.users.resigned.json');
    Route::post('/performance-management/users/deactivate', [PerformanceManagementController::class, 'deactivateUser'])->name('performance-management.users.deactivate');
    Route::get('/performance-management/users/missing-link/json', [PerformanceManagementController::class, 'missingLinkUsersJson'])->name('performance-management.users.missing-link.json');
    Route::post('/performance-management/users/link', [PerformanceManagementController::class, 'linkUserTalenta'])->name('performance-management.users.link');
    Route::post('/performance-management/users/deactivate-unlinked', [PerformanceManagementController::class, 'deactivateUnlinkedUser'])->name('performance-management.users.deactivate-unlinked');
    Route::get('/performance-management/duplicates/local/json', [PerformanceManagementController::class, 'duplicatesLocalJson'])->name('performance-management.duplicates.local.json');
    Route::get('/performance-management/duplicates/live/json', [PerformanceManagementController::class, 'duplicatesLiveJson'])->name('performance-management.duplicates.live.json');
    Route::post('/performance-management/duplicates/migrate', [PerformanceManagementController::class, 'migrateDuplicate'])->name('performance-management.duplicates.migrate');

    Route::middleware('access:INVENTORIESUSER,VIEW')->group(function () {
        Route::get('/inventories-user', [InventoryUserController::class, 'index'])->name('inventories-user');
        Route::get('/inventories-user/json', [InventoryUserController::class, 'json'])->name('inventories-user.json');
    });

    Route::middleware(['auth'])->group(function () {
        // halaman setting + tombol run
        Route::get('/integration/acumvms-staging', [AcumVmsStagingController::class, 'index'])
            ->name('integration.acumvms.index');
        // simpan window last_update / next_update
        Route::post('/integration/acumvms-staging/save', [AcumVmsStagingController::class, 'saveWindow'])
            ->name('integration.acumvms.save');
        // run manual (bisa submit normal / ajax)
        Route::post('/integration/acumvms-staging/run', [AcumVmsStagingController::class, 'runNow'])
            ->name('integration.acumvms.run');
        // status lock (polling)
        Route::get('/integration/acumvms-staging/status', [AcumVmsStagingController::class, 'status'])
            ->name('integration.acumvms.status');
        Route::post('/integration/acumvms-staging/vms-rfp/run', [AcumVmsStagingController::class, 'runVmsRfpNow'])
            ->name('integration.acumvms.vms-rfp.run');
        Route::get('/integration/acumvms-staging/vms-rfp/status', [AcumVmsStagingController::class, 'vmsRfpStatus'])
            ->name('integration.acumvms.vms-rfp.status');
    });

    Route::middleware('admin')->group(function () {
        // // Route::get('/user-sync', [UserSyncController::class, 'index'])->name('user_sync.index');
        // Route::post('/user-sync/run', [UserSyncController::class, 'run'])->name('user_sync.run');
    });

    // User must be logged in to START OAuth
    Route::get('/google/calendar/connect', [GoogleCalendarController::class, 'redirect'])
        ->middleware('auth');

    // CALLBACK MUST BE PUBLIC (Google redirect)
    Route::get('/google/calendar/callback', [GoogleCalendarController::class, 'callback']);

    /*
|--------------------------------------------------------------------------
| AJAX (Session-based, CSRF-protected)
|--------------------------------------------------------------------------
*/
    Route::middleware('auth')->group(function () {
        // 🔹 Google calendar (read / write)
        Route::get('/google/calendar/status', [GoogleCalendarApiController::class, 'status']);
        Route::get('/google/calendar/events', [GoogleCalendarApiController::class, 'events']);
        Route::post('/google/calendar/event', [GoogleCalendarApiController::class, 'createEvent']);
        Route::post('/google/calendar/disconnect', [GoogleCalendarController::class, 'disconnect']);

        // 🔹 Project Management → my Google Calendar (By Calendar tab)
        Route::get('/pm/google-sync', [App\Http\Controllers\PmGoogleSyncController::class, 'show']);
        Route::post('/pm/google-sync', [App\Http\Controllers\PmGoogleSyncController::class, 'save']);
        Route::post('/pm/google-sync/run', [App\Http\Controllers\PmGoogleSyncController::class, 'run']);

        // 🔹 Tasks
        // TODO(retire): Google Calendar personal tasks (pgsql2.tr_task, 0 rows on
        // dev as of 2026-11-17). Overrides POST /tasks and PUT /tasks/{id} from
        // the legacy block near the top of this file — see the note there.
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::put('/tasks/{id}', [TaskController::class, 'update']);
        Route::post('/tasks/{id}/move', [TaskController::class, 'move']);
        Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);
    });

    Route::get('/manual/{root?}/{parent?}/{child?}', function ($root = null, $parent = null, $child = null) {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ Get Allowed Menu IDs Based On User Role
        |--------------------------------------------------------------------------
        */

        $allowedIds = SysRoleMenu::where('role_id', $user->user_role)
            ->where('status', 'A')
            ->pluck('menu_id')
            ->toArray();

        if (empty($allowedIds)) {
            return view('manual.layout', [
                'rootMenus' => collect(),
                'root' => $root,
                'parent' => $parent,
                'child' => $child,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ Add Parent Chain (Ensure Root & Parent Visible)
        |--------------------------------------------------------------------------
        */

        $allMenus = SysMenu::where('status', 'A')
            ->get()
            ->keyBy('menu_id');

        foreach ($allowedIds as $id) {
            $menu = $allMenus->get($id);

            while ($menu && $menu->parent_menu_id) {
                if (!in_array($menu->parent_menu_id, $allowedIds)) {
                    $allowedIds[] = $menu->parent_menu_id;
                }

                $menu = $allMenus->get($menu->parent_menu_id);
            }
        }

        $allowedIds = array_unique($allowedIds);

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ Build Sidebar Tree Based On Allowed IDs
        |--------------------------------------------------------------------------
        */

        $rootMenus = SysMenu::whereNull('parent_menu_id')
            ->whereIn('menu_id', $allowedIds)
            ->where('status', 'A')
            ->with(['children' => function ($q) use ($allowedIds) {
                $q->whereIn('menu_id', $allowedIds)
                    ->where('status', 'A')
                    ->with(['children' => function ($qq) use ($allowedIds) {
                        $qq->whereIn('menu_id', $allowedIds)
                            ->where('status', 'A');
                    }]);
            }])
            ->orderBy('menu_sort_order')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ Secure Direct URL Access (Root / Parent / Child)
        |--------------------------------------------------------------------------
        */

        $currentMenu = null;
        $targetSlug = $child ?? $parent ?? $root;

        if ($targetSlug) {
            $currentMenu = $allMenus->first(
                fn ($menu) => Illuminate\Support\Str::slug($menu->menu_slug ?? $menu->menu_name) === $targetSlug
            );
        }

        if ($currentMenu && !in_array($currentMenu->menu_id, $allowedIds)) {
            abort(403, 'Unauthorized manual access.');
        }

        /*
        |--------------------------------------------------------------------------
        | 5️⃣ Return View
        |--------------------------------------------------------------------------
        */

        return view('manual.layout', compact('rootMenus', 'root', 'parent', 'child'));
    })->middleware('auth')->name('manual');

    Route::prefix('report-warehouse')->middleware('access:REPORTWH,VIEW')->group(function () {
        Route::get('/', [ReportWarehouseController::class, 'index'])
            ->name('reportwh');

        Route::get('/json', [ReportWarehouseController::class, 'json'])
            ->name('report.warehouse.json');

        Route::get('/export', [ReportWarehouseController::class, 'export'])
            ->name('report.warehouse.export');

        Route::get('/inventory/search', [ReportWarehouseController::class, 'searchInventory'])
            ->name('inventory.search');

        Route::get('/view/{type}', function ($type) {
            if ($type == 'spb') {
                return view('pages.report-warehouse.spb-detail');
            }

            if ($type == 'issue') {
                return view('pages.report-warehouse.issue-detail');
            }

            if ($type == 'receipt') {
                return view('pages.report-warehouse.receipt-detail');
            }
        });
    });

    Route::prefix('report-purchasing')->middleware('access:REPORTREQUEST,VIEW')->group(function () {
        Route::get('/', [ReportPurchasingController::class, 'index'])
            ->name('reportpurchasing');

        Route::get('/json', [ReportPurchasingController::class, 'json'])
            ->name('report.purchasing.json');

        Route::get('/export', [ReportPurchasingController::class, 'export'])
            ->name('report.purchasing.export');
    });

    Route::prefix('report-detail-purchase')->middleware('access:REPORTPURCHASE,VIEW')->group(function () {
        Route::get('/', [ReportDetailPurchaseController::class, 'index'])
            ->name('reportdetailpurchase');

        Route::get('/json', [ReportDetailPurchaseController::class, 'json'])
            ->name('reportdetailpurchase.json');
    });

    Route::prefix('report-cs')->middleware('access:REPORTCS,VIEW')->group(function () {
        Route::get('/', [ReportCanvassSheetController::class, 'index'])
            ->name('reportcs');

        Route::get('/json', [ReportCanvassSheetController::class, 'json'])
            ->name('report.cs.json');

        Route::get('/tracking/json', [ReportCanvassSheetController::class, 'trackingJson'])
            ->name('report.cs.tracking.json');

        Route::get('/export', [ReportCanvassSheetController::class, 'export'])
            ->name('report.cs.export');

        Route::get('/view/detail', function () {
            return view('pages.report-cs.canvas-detail');
        });

        Route::get('/view/tracking', function () {
            return view('pages.report-cs.canvas-tracking');
        });

        Route::get('/cs/{hash}/tracking', [ReportCanvassSheetController::class, 'tracking']);
    });

    Route::prefix('report-operational')->middleware('access:REPORTWO,VIEW')->group(function () {
        Route::get('/', [ReportOperationalController::class, 'index'])
            ->name('reportoperational');

        Route::get('/json', [ReportOperationalController::class, 'json'])
            ->name('report.operational.json');

        Route::get('/export', [ReportOperationalController::class, 'export'])
            ->name('report.operational.export');

        Route::get('/view/operational', function () {
            return view('pages.report-operational.wo-detail');
        });
    });

    Route::prefix('report-kontrak')->middleware('access:REPORTKONTRAK,VIEW')->group(function () {
        Route::get('/', [ReportKontrakController::class, 'index'])->name('reportkontrak');
        Route::get('/json', [ReportKontrakController::class, 'json'])->name('report.kontrak.json');
        Route::get('/vendors', [ReportKontrakController::class, 'vendors'])->name('report.kontrak.vendors');
        Route::get('/export', [ReportKontrakController::class, 'export'])->name('report.kontrak.export');
    });

    Route::prefix('report-bast')->middleware('access:REPORTBAST,VIEW')->group(function () {
        Route::get('/', [ReportBastController::class, 'index'])
            ->name('reportbast');

        Route::get('/json', [ReportBastController::class, 'json'])
            ->name('report.bast.json');

        Route::get('/export', [ReportBastController::class, 'export'])
            ->name('report.bast.export');

        Route::get('/view/detail', function () {
            return view('pages.report-bast.bast-detail');
        });
    });

    Route::prefix('asset-management')->group(function () {
        Route::get('/', [AssetManagementController::class, 'index'])->name('asset-management');
        Route::get('/json', [AssetManagementController::class, 'json'])->name('asset-management.json');
        Route::post('/store', [AssetManagementController::class, 'store'])->name('asset-management.store');
        Route::get('/show/{id}', [AssetManagementController::class, 'show'])->name('asset-management.show');
        Route::put('/update/{id}', [AssetManagementController::class, 'update'])->name('asset-management.update');
        Route::get('/companies', [AssetManagementController::class, 'companies'])->name('asset-management.companies');
        Route::get('/departments', [AssetManagementController::class, 'departments'])->name('asset-management.departments');
        Route::get('/users', [AssetManagementController::class, 'users'])->name('asset-management.users');
        Route::get('/inventories', [AssetManagementController::class, 'inventories'])->name('asset-management.inventories');
        Route::get('/export', [AssetManagementController::class, 'export'])->name('asset-management.export');
        Route::get('/assigned-json', [AssetManagementController::class, 'assignedJson'])->name('asset-management.assigned-json');
    });

    Route::prefix('report-fixedassets')->middleware('access:REPORTFA,VIEW')->group(function () {
        Route::get('/', [ReportFixedAssetController::class, 'index'])
            ->name('reportfixedassets');

        Route::get('/json', [ReportFixedAssetController::class, 'json'])
            ->name('report.fa.json');

        Route::get('/export', [ReportFixedAssetController::class, 'export'])
            ->name('report.fa.export');
    });

    Route::prefix('report-ga')->middleware('access:REPORTGA,VIEW')->group(function () {
        Route::get('/', [ReportGeneralGAController::class, 'index'])
            ->name('reportga');

        Route::get('/json/{type}', [ReportGeneralGAController::class, 'json'])
            ->name('report.ga.json');

        Route::get('/export/{type}', [ReportGeneralGAController::class, 'export'])
            ->name('report.ga.export');

        Route::get('/view/{type}', function ($type) {
            return view('pages.report.'.$type);
        });
    });

    Route::prefix('report-parking')->middleware('access:REPORTPARKING,VIEW')->group(function () {
        Route::get('/', [ReportParkingController::class, 'index'])->name('reportparking');
        Route::get('/json', [ReportParkingController::class, 'json'])->name('report.parking.json');
        Route::get('/excel', [ReportParkingController::class, 'exportExcel'])->name('report.parking.excel');
        Route::get('/pdf', [ReportParkingController::class, 'exportPdf'])->name('report.parking.pdf');
    });

    // Route::middleware('access:REPORTCS,VIEW')->group(function () {

    // });
    // === IFCA Integration MASTER ===
    // Route::get('/ifcaintegration', [IFCAIntegrationController::class, 'index'])->name('integration.ifcaintegration');
    // Route::get('/ifcaintegration/nonstock', [IFCAIntegrationController::class, 'nonStockList'])->name('integration.ifcaintegration.nonstock.list');
    // Route::post('/ifcaintegration/nonstock/process', [IFCAIntegrationController::class, 'processNonStock'])->name('integration.ifcaintegration.nonstock.process');
    Route::prefix('integration')->name('integration.')->group(function () {
        // UI shell
        Route::get('ifcaintegration', [IFCAIntegrationController::class, 'index'])
            ->name('ifcaintegration');

        // module: NonStock API endpoints
        Route::prefix('ifcaintegration/nonstock')->name('ifcaintegration.nonstock.')->group(function () {
            Route::get('list', [IFCAAPINonStockController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPINonStockController::class, 'process'])->name('process');
        });

        // ✅ module: Stock API endpoints
        Route::prefix('ifcaintegration/stock')->name('ifcaintegration.stock.')->group(function () {
            Route::get('list', [IFCAAPIStockController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIStockController::class, 'process'])->name('process');
        });

        // ✅ module: Supplier API endpoints
        Route::prefix('ifcaintegration/supplier')->name('ifcaintegration.supplier.')->group(function () {
            Route::get('list', [IFCAAPISupplierController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPISupplierController::class, 'process'])->name('process');
        });

        // ✅ module: PO API endpoints
        Route::prefix('ifcaintegration/po')->name('ifcaintegration.po.')->group(function () {
            Route::get('list', [IFCAAPIPOController::class, 'list'])->name('list');
            Route::get('/filters', [IFCAAPIPOController::class, 'filters'])->name('filters');
            Route::post('process', [IFCAAPIPOController::class, 'process'])->name('process');
        });

        // ✅ module: GRN API endpoints
        Route::prefix('ifcaintegration/grn')->name('ifcaintegration.grn.')->group(function () {
            Route::get('/filters', [IFCAAPIGRNController::class, 'filters'])->name('filters');
            Route::get('list', [IFCAAPIGRNController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIGRNController::class, 'process'])->name('process');
        });

        // ✅ module: GRN Return API endpoints
        Route::prefix('ifcaintegration/grnreturn')->name('ifcaintegration.grnreturn.')->group(function () {
            Route::get('/filters', [IFCAAPIGRNReturnController::class, 'filters'])->name('filters');
            Route::get('list', [IFCAAPIGRNReturnController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIGRNReturnController::class, 'process'])->name('process');
        });

        // ✅ module: BAST API endpoints
        Route::prefix('ifcaintegration/bast')->name('ifcaintegration.bast.')->group(function () {
            Route::get('/filters', [IFCAAPIBASTController::class, 'filters'])->name('filters');
            Route::get('list', [IFCAAPIBASTController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIBASTController::class, 'process'])->name('process');
        });

        // ✅ module: ISSUE API endpoints
        Route::prefix('ifcaintegration/issue')->name('ifcaintegration.issue.')->group(function () {
            Route::get('filters', [IFCAAPIIssueController::class, 'filters'])->name('filters');
            Route::get('list', [IFCAAPIIssueController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIIssueController::class, 'process'])->name('process');
        });

        Route::prefix('ifcaintegration/issuereturn')->name('ifcaintegration.issuereturn.')->group(function () {
            Route::get('filters', [IFCAAPIIssueReturnController::class, 'filters'])->name('filters');
            Route::get('list', [IFCAAPIIssueReturnController::class, 'list'])->name('list');
            Route::post('process', [IFCAAPIIssueReturnController::class, 'process'])->name('process');
        });

        // ✅ module: ISSUE API endpoints (Solomon)
        Route::prefix('ifcaintegration/issuesolomon')->name('ifcaintegration.issuesolomon.')->group(function () {
            Route::get('list', [SLAPIIssueController::class, 'list'])->name('list');
            Route::get('filters', [SLAPIIssueController::class, 'filters'])->name('filters');
            Route::post('process', [SLAPIIssueController::class, 'process'])->name('process');
        });

        // ✅ module: GRN Solomon
        Route::prefix('ifcaintegration/grnsolomon')->name('ifcaintegration.grnsolomon.')->group(function () {
            Route::get('list', [SLAPIGRNController::class, 'list'])->name('list');
            Route::get('/filters', [SLAPIGRNController::class, 'filters'])->name('filters');
            Route::post('process', [SLAPIGRNController::class, 'process'])->name('process');
        });

        // ✅ module: PO Solomon
        Route::prefix('ifcaintegration/posolomon')->name('ifcaintegration.posolomon.')->group(function () {
            Route::get('list', [SLAPIPOController::class, 'list'])->name('list');
            Route::get('/filters', [SLAPIPOController::class, 'filters'])->name('filters');
            Route::post('process', [SLAPIPOController::class, 'process'])->name('process');
        });
    });

    // Master Stock — /msproduct (no vpl prefix in URL)
    Route::prefix('msproduct')->name('vpl.')->group(function () {
        Route::middleware('access:MASTERVP,VIEW')->group(function () {
            Route::get('/', [VplMsProductController::class, 'msproduct'])->name('mastervp');
            Route::get('/get-category', [VplMsProductController::class, 'getCategoryproduct'])->name('msproduct.get_category');
            Route::get('/get-source', [VplMsProductController::class, 'getSourceproduct'])->name('msproduct.get_source');
            Route::get('/{id}/view', [VplMsProductController::class, 'viewproduct'])->name('msproduct.viewproduct');
            Route::get('/{id}/view-json', [VplMsProductController::class, 'viewproductJson'])->name('msproduct.viewproduct_json');
            Route::get('/get-doc-ids', [VplMsProductController::class, 'getDocIds'])->name('msproduct.get_doc_ids');
            Route::get('/export', [VplMsProductController::class, 'export'])->name('msproduct.export');
            Route::get('/producttarget', [VplMsProductController::class, 'producttarget'])->name('msproduct.producttarget');
            Route::get('/producttarget/detail/{id}', [VplMsProductController::class, 'getProductDetails'])->name('msproduct.get_product_details');
            Route::get('/setupaging', [VplMsProductController::class, 'setupaging'])->name('msproduct.setupaging');
            Route::get('/setupwarehouse', [VplWarehouseSetupController::class, 'index'])->name('msproduct.setupwarehouse');
            Route::get('/setupwarehouse/json', [VplWarehouseSetupController::class, 'warehouseJson'])->name('msproduct.setupwarehouse_json');
            Route::get('/setupwarehouse/{id}/edit', [VplWarehouseSetupController::class, 'editWarehouse'])->name('msproduct.edit_warehouse');
            Route::get('/setupwarehouse/list', [VplWarehouseSetupController::class, 'warehouseList'])->name('msproduct.warehouse_list');
            Route::get('/setupwarehouse/dept/json', [VplWarehouseSetupController::class, 'warehouseDeptJson'])->name('msproduct.setupwarehouse_dept_json');
            Route::get('/setupwarehouse/dept/{id}/edit', [VplWarehouseSetupController::class, 'editWarehouseDept'])->name('msproduct.edit_warehouse_dept');
            Route::get('/{hash}', [VplMsProductController::class, 'msproduct'])->name('msproduct.view_by_hash');
        });

        Route::middleware('access:MASTERVP,CREATE')->group(function () {
            Route::post('/save', [VplMsProductController::class, 'save_product'])->name('msproduct.save_product');
            Route::post('/save-detail', [VplMsProductController::class, 'saveProductDetail'])->name('msproduct.save_product_detail');
            Route::post('/save-attach', [VplMsProductController::class, 'saveProductAttach'])->name('msproduct.save_product_attach');
            Route::post('/setupaging/save', [VplMsProductController::class, 'save_aging'])->name('msproduct.save_aging');
            Route::post('/setupwarehouse/save', [VplWarehouseSetupController::class, 'saveWarehouse'])->name('msproduct.save_warehouse');
            Route::post('/setupwarehouse/dept/save', [VplWarehouseSetupController::class, 'saveWarehouseDept'])->name('msproduct.save_warehouse_dept');
        });

        Route::middleware('access:MASTERVP,EDIT')->group(function () {
            Route::get('/{id}/edit', [VplMsProductController::class, 'edit_product'])->name('msproduct.edit_product');
            Route::put('/{id}/deactivate', [VplMsProductController::class, 'deactivate'])->name('msproduct.deactivate');
            Route::put('/{id}/activate', [VplMsProductController::class, 'activate'])->name('msproduct.activate');
            Route::post('/producttarget/update', [VplMsProductController::class, 'updateTargetDate'])->name('msproduct.update_target_date');
            Route::get('/setupaging/{id}/edit', [VplMsProductController::class, 'edit_aging'])->name('msproduct.edit_aging');
            Route::put('/setupwarehouse/{id}/toggle', [VplWarehouseSetupController::class, 'toggleWarehouse'])->name('msproduct.toggle_warehouse');
            Route::post('/setupwarehouse/{id}/update', [VplWarehouseSetupController::class, 'saveWarehouse'])->name('msproduct.update_warehouse');
            Route::put('/setupwarehouse/dept/{id}/toggle', [VplWarehouseSetupController::class, 'toggleWarehouseDept'])->name('msproduct.toggle_warehouse_dept');
            Route::post('/setupwarehouse/dept/{id}/update', [VplWarehouseSetupController::class, 'saveWarehouseDept'])->name('msproduct.update_warehouse_dept');
        });
    });

    // ── Report Voucher (report-vpl) ────────────────────────────────────────
    Route::prefix('report-vpl')->middleware('access:REPORTVP,VIEW')->group(function () {
        Route::get('/', [VplReportController::class, 'index'])->name('reportvpl');
        Route::get('/json/{type}', [VplReportController::class, 'json'])->name('report.vpl.json');
        Route::get('/export/{type}', [VplReportController::class, 'export'])->name('report.vpl.export');
        Route::get('/in-out/data', [VplReportController::class, 'inOutData'])->name('report.vpl.inout.data');
        Route::get('/in-out/export', [VplReportController::class, 'inOutExport'])->name('report.vpl.inout.export');
        Route::get('/in-out/options', [VplReportController::class, 'inOutOptions'])->name('report.vpl.inout.options');
        Route::get('/product-stock/data', [VplReportController::class, 'productStockData'])->name('report.vpl.productstock.data');
        Route::get('/product-stock/export', [VplReportController::class, 'productStockExport'])->name('report.vpl.productstock.export');
        Route::get('/product-stock/options', [VplReportController::class, 'productStockOptions'])->name('report.vpl.productstock.options');
    });

    // ── Usage Product / Voucher (usagevp) ─────────────────────────────────
    Route::middleware('access:USAGEVP,VIEW')->group(function () {
        Route::get('/usagevp', [VplUsageController::class, 'index'])->name('usagevp');
        Route::get('/usagevp/waiting', [VplUsageController::class, 'waiting'])->name('usagevp.waiting');
        Route::get('/usagevp/completed', [VplUsageController::class, 'completed'])->name('usagevp.completed');
        Route::get('/usagevp/rejected', [VplUsageController::class, 'rejected'])->name('usagevp.rejected');
        Route::get('/usagevp/all', [VplUsageController::class, 'all'])->name('usagevp.all');
        Route::get('/usagevp/{id}', [VplUsageController::class, 'show'])->where('id', '[0-9]+')->name('usagevp.show');
        Route::get('/usagevp/{id}/data', [VplUsageController::class, 'showData'])->where('id', '[0-9]+')->name('usagevp.data');
        Route::get('/usagevp/{id}/pdf', [VplUsageController::class, 'printPdf'])->where('id', '[0-9]+')->name('usagevp.pdf');
        Route::get('/usagevp/attachment/{id}/view', [VplUsageController::class, 'viewAttachment'])->where('id', '[0-9]+')->name('usagevp.attachment.view');
        Route::get('/showusagevp/{eid}', [VplUsageController::class, 'index'])->name('showusagevp');
        Route::post('/usagevp/ajax/warehouse', [VplUsageController::class, 'getUsageWarehouse'])->name('usagevp.warehouse');
        Route::post('/usagevp/ajax/products', [VplUsageController::class, 'getUsageProducts'])->name('usagevp.products');
        Route::post('/usagevp/ajax/fefo-pick', [VplUsageController::class, 'pickFefoStock'])->name('usagevp.fefo-pick');
        Route::post('/usagevp/ajax/ref-options', [VplUsageController::class, 'getReturnRefOptions'])->name('usagevp.ref-options');
        Route::post('/usagevp/ajax/ref-details', [VplUsageController::class, 'getReturnRefDetails'])->name('usagevp.ref-details');
        Route::post('/usagevp/{id}/approve', [VplUsageController::class, 'approve'])->name('usagevp.approve');
        Route::post('/usagevp/{id}/reject', [VplUsageController::class, 'reject'])->name('usagevp.reject');
        Route::post('/usagevp/{id}/revise', [VplUsageController::class, 'revise'])->name('usagevp.revise');
        Route::post('/usagevp/{id}/message', [VplUsageController::class, 'sendMessage'])->name('usagevp.message');
    });

    Route::middleware('access:USAGEVP,CREATE')->group(function () {
        Route::get('/usagevp/add', [VplUsageController::class, 'add'])->name('usagevp.add');
        Route::post('/usagevp', [VplUsageController::class, 'store'])->name('usagevp.store');
    });

    Route::middleware('access:USAGEVP,EDIT')->group(function () {
        Route::get('/usagevp/{id}/edit', [VplUsageController::class, 'edit'])->name('usagevp.edit');
        Route::post('/usagevp/{id}/update', [VplUsageController::class, 'update'])->name('usagevp.update');
        Route::post('/usagevp/{id}/cancel', [VplUsageController::class, 'cancel'])->name('usagevp.cancel');
        Route::post('/usagevp/{id}/attachment/add', [VplUsageController::class, 'addAttachment'])->name('usagevp.attachment.add');
    });

    Route::middleware('access:USAGEVP,DELETE')->group(function () {
        Route::post('/usagevp/detail/delete', [VplUsageController::class, 'deleteDetail'])->name('usagevp.detail.delete');
        Route::post('/usagevp/attachment/delete', [VplUsageController::class, 'deleteAttachment'])->name('usagevp.attachment.delete');
    });

    // ── Settlement Product / Voucher (settlementvp) ───────────────────────
    Route::middleware('access:SETTLEMENTVP,VIEW')->group(function () {
        Route::get('/settlementvp', [VplSettlementController::class, 'index'])->name('settlementvp');
        Route::get('/settlementvp/waiting', [VplSettlementController::class, 'waiting'])->name('settlementvp.waiting');
        Route::get('/settlementvp/completed', [VplSettlementController::class, 'completed'])->name('settlementvp.completed');
        Route::get('/settlementvp/rejected', [VplSettlementController::class, 'rejected'])->name('settlementvp.rejected');
        Route::get('/settlementvp/all', [VplSettlementController::class, 'all'])->name('settlementvp.all');
        Route::get('/settlementvp/joblist', [VplSettlementController::class, 'jobList'])->name('settlementvp.joblist');
        Route::get('/settlementvp/{id}', [VplSettlementController::class, 'show'])->where('id', '[0-9]+')->name('settlementvp.show');
        Route::get('/settlementvp/{id}/data', [VplSettlementController::class, 'showData'])->where('id', '[0-9]+')->name('settlementvp.data');
        Route::get('/settlementvp/{id}/pdf', [VplSettlementController::class, 'printPdf'])->where('id', '[0-9]+')->name('settlementvp.pdf');
        Route::get('/settlementvp/attachment/{id}/view', [VplSettlementController::class, 'viewAttachment'])->where('id', '[0-9]+')->name('settlementvp.attachment.view');
        Route::get('/showsettlementvp/{eid}', [VplSettlementController::class, 'index'])->name('showsettlementvp');
        Route::post('/settlementvp/ajax/usage-options', [VplSettlementController::class, 'getSettleableUsageOptions'])->name('settlementvp.usage-options');
        Route::post('/settlementvp/ajax/usage-lines', [VplSettlementController::class, 'getUsageLinesForSettlement'])->name('settlementvp.usage-lines');
        Route::post('/settlementvp/{id}/approve', [VplSettlementController::class, 'approve'])->name('settlementvp.approve');
        Route::post('/settlementvp/{id}/reject', [VplSettlementController::class, 'reject'])->name('settlementvp.reject');
        Route::post('/settlementvp/{id}/revise', [VplSettlementController::class, 'revise'])->name('settlementvp.revise');
        Route::post('/settlementvp/{id}/message', [VplSettlementController::class, 'sendMessage'])->name('settlementvp.message');
    });

    Route::middleware('access:SETTLEMENTVP,CREATE')->group(function () {
        Route::get('/settlementvp/add', [VplSettlementController::class, 'add'])->name('settlementvp.add');
        Route::post('/settlementvp', [VplSettlementController::class, 'store'])->name('settlementvp.store');
    });

    Route::middleware('access:SETTLEMENTVP,EDIT')->group(function () {
        Route::get('/settlementvp/{id}/edit', [VplSettlementController::class, 'edit'])->name('settlementvp.edit');
        Route::post('/settlementvp/{id}/update', [VplSettlementController::class, 'update'])->name('settlementvp.update');
        Route::post('/settlementvp/{id}/cancel', [VplSettlementController::class, 'cancel'])->name('settlementvp.cancel');
        Route::post('/settlementvp/{id}/attachment/add', [VplSettlementController::class, 'addAttachment'])->name('settlementvp.attachment.add');
    });

    Route::middleware('access:SETTLEMENTVP,DELETE')->group(function () {
        Route::post('/settlementvp/attachment/delete', [VplSettlementController::class, 'deleteAttachment'])->name('settlementvp.attachment.delete');
    });

    // ── Transfer Product / Voucher (transfervp) ───────────────────────────
    Route::middleware('access:TRANSFERVP,VIEW')->group(function () {
        Route::get('/transfervp', [VplTransferController::class, 'index'])->name('transfervp');
        Route::get('/transfervp/waiting', [VplTransferController::class, 'waiting'])->name('transfervp.waiting');
        Route::get('/transfervp/completed', [VplTransferController::class, 'completed'])->name('transfervp.completed');
        Route::get('/transfervp/rejected', [VplTransferController::class, 'rejected'])->name('transfervp.rejected');
        Route::get('/transfervp/all', [VplTransferController::class, 'all'])->name('transfervp.all');
        Route::get('/transfervp/{id}', [VplTransferController::class, 'show'])->name('transfervp.show');
        Route::get('/transfervp/{id}/data', [VplTransferController::class, 'showData'])->name('transfervp.data');
        Route::get('/transfervp/{id}/pdf', [VplTransferController::class, 'printPdf'])->where('id', '[0-9]+')->name('transfervp.pdf');
        Route::get('/transfervp/attachment/{id}/view', [VplTransferController::class, 'viewAttachment'])->where('id', '[0-9]+')->name('transfervp.attachment.view');
        Route::get('/showtransfervp/{eid}', [VplTransferController::class, 'index'])->name('showtransfervp');
        Route::post('/transfervp/ajax/from-whs', [VplTransferController::class, 'getFromWhs'])->name('transfervp.from-whs');
        Route::post('/transfervp/ajax/to-whs', [VplTransferController::class, 'getToWhs'])->name('transfervp.to-whs');
        Route::post('/transfervp/ajax/products', [VplTransferController::class, 'getTransferProducts'])->name('transfervp.products');
        Route::post('/transfervp/ajax/ref-options', [VplTransferController::class, 'getRefOptions'])->name('transfervp.ref-options');
        Route::post('/transfervp/ajax/ref-details', [VplTransferController::class, 'getRefDetails'])->name('transfervp.ref-details');
        Route::post('/transfervp/{id}/approve', [VplTransferController::class, 'approve'])->name('transfervp.approve');
        Route::post('/transfervp/{id}/reject', [VplTransferController::class, 'reject'])->name('transfervp.reject');
        Route::post('/transfervp/{id}/revise', [VplTransferController::class, 'revise'])->name('transfervp.revise');
        Route::post('/transfervp/{id}/message', [VplTransferController::class, 'sendMessage'])->name('transfervp.message');
    });

    Route::middleware('access:TRANSFERVP,CREATE')->group(function () {
        Route::get('/transfervp/add', [VplTransferController::class, 'add'])->name('transfervp.add');
        Route::post('/transfervp', [VplTransferController::class, 'store'])->name('transfervp.store');
    });

    Route::middleware('access:TRANSFERVP,EDIT')->group(function () {
        Route::get('/transfervp/{id}/edit', [VplTransferController::class, 'edit'])->name('transfervp.edit');
        Route::post('/transfervp/{id}/update', [VplTransferController::class, 'update'])->name('transfervp.update');
        Route::post('/transfervp/{id}/cancel', [VplTransferController::class, 'cancel'])->name('transfervp.cancel');
        Route::post('/transfervp/{id}/attachment/add', [VplTransferController::class, 'addAttachment'])->name('transfervp.attachment.add');
    });

    Route::middleware('access:TRANSFERVP,DELETE')->group(function () {
        Route::post('/transfervp/detail/delete', [VplTransferController::class, 'deleteDetail'])->name('transfervp.detail.delete');
        Route::post('/transfervp/attachment/delete', [VplTransferController::class, 'deleteAttachment'])->name('transfervp.attachment.delete');
    });

    // ── Receive Product / Voucher (requestvp) ─────────────────────────────
    Route::middleware('access:RECEIVEDVP,VIEW')->group(function () {
        Route::get('/requestvp', [VplReceiveController::class, 'index'])->name('receivedvp');
        Route::get('/requestvp/waiting', [VplReceiveController::class, 'waiting'])->name('requestvp.waiting');
        Route::get('/requestvp/completed', [VplReceiveController::class, 'completed'])->name('requestvp.completed');
        Route::get('/requestvp/rejected', [VplReceiveController::class, 'rejected'])->name('requestvp.rejected');
        Route::get('/requestvp/all', [VplReceiveController::class, 'all'])->name('requestvp.all');
        Route::get('/requestvp/{id}', [VplReceiveController::class, 'show'])->name('requestvp.show');
        Route::get('/requestvp/{id}/data', [VplReceiveController::class, 'showData'])->name('requestvp.data');
        Route::get('/requestvp/{id}/pdf', [VplReceiveController::class, 'printPdf'])->where('id', '[0-9]+')->name('requestvp.pdf');
        Route::get('/requestvp/attachment/{id}/view', [VplReceiveController::class, 'viewAttachment'])->where('id', '[0-9]+')->name('requestvp.attachment.view');
        Route::get('/showreceivevp/{eid}', [VplReceiveController::class, 'index'])->name('receivevp.show');
        Route::post('/requestvp/ajax/products', [VplReceiveController::class, 'getProducts'])->name('requestvp.products');
        Route::post('/requestvp/ajax/warehouse', [VplReceiveController::class, 'getWarehouse'])->name('requestvp.warehouse');
        Route::post('/requestvp/ajax/tenants', [VplReceiveController::class, 'getTenants'])->name('requestvp.tenants');
        Route::post('/requestvp/ajax/product-details', [VplReceiveController::class, 'getProductDetails'])->name('requestvp.product-details');
        Route::post('/requestvp/{id}/approve', [VplReceiveController::class, 'approve'])->name('requestvp.approve');
        Route::post('/requestvp/{id}/reject', [VplReceiveController::class, 'reject'])->name('requestvp.reject');
        Route::post('/requestvp/{id}/revise', [VplReceiveController::class, 'revise'])->name('requestvp.revise');
        Route::post('/requestvp/{id}/message', [VplReceiveController::class, 'sendMessage'])->name('requestvp.message');
    });

    Route::middleware('access:RECEIVEDVP,CREATE')->group(function () {
        Route::get('/requestvp/add', [VplReceiveController::class, 'add'])->name('requestvp.add');
        Route::post('/requestvp', [VplReceiveController::class, 'store'])->name('requestvp.store');
    });

    Route::middleware('access:RECEIVEDVP,EDIT')->group(function () {
        Route::get('/requestvp/{id}/edit', [VplReceiveController::class, 'edit'])->name('requestvp.edit');
        Route::post('/requestvp/{id}/update', [VplReceiveController::class, 'update'])->name('requestvp.update');
        Route::post('/requestvp/{id}/cancel', [VplReceiveController::class, 'cancel'])->name('requestvp.cancel');
        Route::post('/requestvp/{id}/attachment/add', [VplReceiveController::class, 'addAttachment'])->name('requestvp.attachment.add');
        Route::post('/editreceivevp/{id}', [VplReceiveController::class, 'update'])->name('editreceivevp');
    });

    Route::middleware('access:RECEIVEDVP,DELETE')->group(function () {
        Route::post('/requestvp/detail/delete', [VplReceiveController::class, 'deleteDetail'])->name('requestvp.detail.delete');
        Route::post('/requestvp/attachment/delete', [VplReceiveController::class, 'deleteAttachment'])->name('requestvp.attachment.delete');
    });
});
