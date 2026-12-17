<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\MsCompany;
use App\Models\MsDepartment;
use App\Models\SysUserPref;
use App\Models\TrAttachment;
use App\Models\User;
use App\Models\Users_talenta;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ProfileController extends Controller
{
    /** The birthday popup's "Thank you" button. */
    public function birthdaySeen()
    {
        \App\Services\Birthday::markSeen(Auth::user());

        return response()->noContent();
    }

    public function show()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $talenta = User::where('username', $user->username)->first();
        [$originCpnyName, $originDepartmentName] = $this->resolveOriginNames($talenta);

        $notifPanel = $user->notifPanel();
        $themeColor = $user->pref('theme_color');
        $fontSize = $user->pref('font_size');
        $sidebarStyle = $user->pref('sidebar_style');

        $companyAccess = $this->companyAccess($talenta);

        return view('profile.show', compact('talenta', 'originCpnyName', 'originDepartmentName', 'notifPanel', 'themeColor', 'fontSize', 'sidebarStyle', 'companyAccess'));
    }

    /**
     * The user's companies, each with its name and the user's business units under it.
     * A business unit whose company is not in the user's list gets its own entry
     * (or "Other" when it is not in the master), so none is hidden.
     *
     * @return \Illuminate\Support\Collection<int, array{id: string, name: ?string, granted: bool, units: array}>
     */
    private function companyAccess(User $user)
    {
        $split = fn ($value) => collect(explode(',', (string) $value))->map(fn ($v) => trim($v))->filter()->unique()->values();
        $companyIds = $split($user->cpny_id);
        $unitIds = $split($user->business_unit_id);

        $unitRows = BusinessUnit::whereIn('business_unit_id', $unitIds)
            ->get(['business_unit_id', 'cpny_id', 'business_unit_name'])
            ->groupBy(fn ($row) => trim($row->business_unit_id));

        $units = $unitIds->map(function ($id) use ($unitRows, $companyIds) {
            $rows = $unitRows->get($id, collect());
            $row = $rows->first(fn ($r) => $companyIds->contains(trim($r->cpny_id))) ?? $rows->first();

            return [
                'id' => $id,
                'name' => $row?->business_unit_name,
                'cpny_id' => trim((string) $row?->cpny_id) ?: 'Other',
            ];
        })->groupBy('cpny_id');

        $allIds = $companyIds->merge($units->keys())->unique()->values();
        $names = MsCompany::whereIn('cpny_id', $allIds)->pluck('cpny_name', 'cpny_id');

        return $allIds->map(fn ($id) => [
            'id' => $id,
            'name' => $names[$id] ?? null,
            'granted' => $companyIds->contains($id),
            'units' => $units->get($id, collect())->values()->all(),
        ]);
    }

    /**
     * PNG rendering of the caller's own personal check-in barcode (see
     * User::getBarcodeCodeAttribute()). No route parameter — always the
     * authenticated user's own code, so there's no id to guess/enumerate.
     * Meant for the HR attendance barcode scanner, which just needs the
     * plain code back.
     */
    public function barcodeImage()
    {
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        $generator = new BarcodeGeneratorPNG();
        $png = $generator->getBarcode($user->barcode_code, $generator::TYPE_CODE_128, 2, 60);

        return response($png, 200)->header('Content-Type', 'image/png');
    }

    /**
     * QR twin of the barcode above, but encoding a vCard instead of the bare
     * code — so a phone camera app recognizes it as "Add Contact" (Name,
     * NPK-as-title, email, origin company/department) rather than just
     * showing raw text. The same check-in code the barcode carries is tucked
     * into a custom X-USERCODE field: invisible to a phone's contacts UI,
     * but TrainingAttendanceController::scan() looks for it so this QR
     * doubles as a valid check-in scan too.
     */
    public function qrImage()
    {
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        $talenta = User::where('username', $user->username)->first();
        $vcard = $this->buildVcard($talenta);

        $renderer = new GDLibRenderer(480, 2, 'png');
        $writer = new Writer($renderer);
        $png = $writer->writeString($vcard);

        return response($png, 200)->header('Content-Type', 'image/png');
    }

    /**
     * QR encoding nothing but the bare "USR-<username>" code — the same
     * payload as barcodeImage(), just in QR form. Some 2D scanners (e.g. the
     * Zebra DS9308 used at check-in) choke on the multi-line vCard payload
     * from qrImage(), so the Checkin Training modal uses this single-line
     * QR instead; the vCard QR stays reserved for the Name Card / "add
     * contact" use case.
     */
    public function qrCheckinImage()
    {
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        $renderer = new GDLibRenderer(480, 2, 'png');
        $writer = new Writer($renderer);
        $png = $writer->writeString($user->barcode_code);

        return response($png, 200)->header('Content-Type', 'image/png');
    }

    /**
     * @return array{0: ?string, 1: ?string} [origin company name, origin department name]
     */
    private function resolveOriginNames(User $user): array
    {
        $originCpnyName = $user->origin_cpny_id
            ? (MsCompany::where('cpny_id', $user->origin_cpny_id)->value('cpny_name') ?? $user->origin_cpny_id)
            : null;

        $originDepartmentName = $user->origin_department_id
            ? (MsDepartment::where('department_id', $user->origin_department_id)->value('department_name') ?? $user->origin_department_id)
            : null;

        return [$originCpnyName, $originDepartmentName];
    }

    private function buildVcard(User $user): string
    {
        [$originCpnyName, $originDepartmentName] = $this->resolveOriginNames($user);

        $escape = fn (string $v) => str_replace(["\\", ';', ','], ['\\\\', '\\;', '\\,'], $v);

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:;' . $escape($user->name) . ';;;',
            'FN:' . $escape($user->name),
            'ORG:' . $escape($originCpnyName ?? ''),
            'TITLE:NPK ' . $escape($user->npk ?? '-'),
            'EMAIL;TYPE=INTERNET:' . $escape((string) $user->email),
        ];

        // Phone comes from the Talenta record (matched by NPK); falls back to the user's own number.
        $phone = null;
        if (!empty($user->npk)) {
            try {
                $t = Users_talenta::where('employee_id', $user->npk)->first();
                $phone = $t?->mobile_phone ?: $t?->phone;
            } catch (\Throwable $e) {
                $phone = null;
            }
        }
        $phone = $phone ?: $user->phonenumber;

        if (!empty($phone)) {
            $lines[] = 'TEL;TYPE=CELL:' . $escape((string) $phone);
        }

        if ($originDepartmentName) {
            $lines[] = 'NOTE:' . $escape($originDepartmentName);
        }

        $lines[] = 'X-USERCODE:' . $user->barcode_code;
        $lines[] = 'END:VCARD';

        return implode("\r\n", $lines);
    }

    public function testEmail()
    {
        return view('test-email.index');
    }

    public function updatePreference(Request $request)
    {
        // Only the settings that changed are sent. is_darkmode lives on ms_user, the rest in sys_user_pref.
        $rules = ['is_darkmode' => ['sometimes', 'required', 'boolean']];
        foreach (SysUserPref::OPTIONS as $key => $options) {
            $rules[$key] = ['sometimes', 'required', 'in:' . implode(',', $options)];
        }
        $data = $request->validate($rules);
        $user = $request->user();

        try {
            // one transaction, so a failed save never stores only part of the choices
            DB::connection($user->getConnectionName())->transaction(function () use ($request, $user, $data) {
                foreach (array_intersect_key($data, SysUserPref::OPTIONS) as $key => $value) {
                    $user->savePref($key, $value);
                }

                if (array_key_exists('is_darkmode', $data)) {
                    $user->update(['is_darkmode' => $request->boolean('is_darkmode')]);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not save (is the sys_user_pref table created on the server?)'], 500);
        }

        return response()->json(['message' => 'Preferences saved']);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // only one active profile photo per user — retire whatever was there before
        TrAttachment::where('refnbr', $user->username)
            ->where('doctype', 'AVATAR')
            ->where('status', 'A')
            ->update(['status' => 'X']);

        $meta = [
            'refnbr' => $user->username,
            'doctype' => 'AVATAR',
            // no cpny_id/department_id: a profile photo isn't scoped to one company, and
            // ms_user stores those as comma-separated multi-value lists that don't fit
            // tr_attachment's single-company varchar(10)/varchar(25) columns anyway.
            'base_folder' => 'att-user-profile',
            'created_by' => $user->username,
        ];

        try {
            app(TrAttachmentController::class)->uploadInternal($meta, [$request->file('photo')]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Failed to upload photo', 'error' => $e->getMessage()], 500);
        }

        return response()->json([
            'message' => 'Profile photo updated',
            'url' => $user->fresh()->profile_photo_url,
        ]);
    }
}
