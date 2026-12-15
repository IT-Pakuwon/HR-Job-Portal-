<?php

namespace App\Http\Controllers;

use App\Models\MsDeliveryCategory;
use App\Models\TrDeliveryRequest;
use App\Models\TrDeliveryRequestDetail;
use Illuminate\Http\Request;

class DeliveryMessengerController extends Controller
{
    public function index()
    {
        $categories = MsDeliveryCategory::where('status', 'A')->whereNull('deleted_at')->orderBy('deliveryreq_category_name')->get();
        return view('pages.delivery-messenger.index', compact('categories'));
    }

    public function setup()
    {
        return view('pages.delivery-messenger.setup', ['categories' => MsDeliveryCategory::whereNull('deleted_at')->orderBy('deliveryreq_category_name')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['deliveryreq_categoryid' => 'required|string|max:50|unique:pgsql5.ms_delivery_category,deliveryreq_categoryid', 'deliveryreq_category_name' => 'required|string|max:100', 'status' => 'required|in:A,I']);
        MsDeliveryCategory::create($data + ['created_by' => $request->user()->username, 'updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Kategori berhasil ditambahkan.']);
    }

    public function updateCategory(Request $request, int $id)
    {
        $data = $request->validate(['deliveryreq_category_name' => 'required|string|max:100', 'status' => 'required|in:A,I']);
        $category = MsDeliveryCategory::whereNull('deleted_at')->findOrFail($id);
        $category->update($data + ['updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Kategori berhasil diperbarui.']);
    }

    public function updateCategoryStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:A,I']);
        $category = MsDeliveryCategory::whereNull('deleted_at')->findOrFail($id);
        $category->update(['status' => $data['status'], 'updated_by' => $request->user()->username]);
        return response()->json(['message' => 'Status kategori berhasil diperbarui.', 'status' => $category->status]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['deliveryreqdate' => 'required|date', 'deliveryreq_categoryid' => 'required|string|max:50', 'deliveryreq_descr' => 'nullable|string', 'details' => 'required|array|min:1', 'details.*.deliveryreq_penerima' => 'required|string', 'details.*.deliveryreq_address' => 'required|string', 'details.*.deliveryreq_refnbr' => 'nullable|string|max:100', 'details.*.deliveryreq_descr' => 'nullable|string']);
        if (!MsDeliveryCategory::where('deliveryreq_categoryid', $data['deliveryreq_categoryid'])->where('status', 'A')->whereNull('deleted_at')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['deliveryreq_categoryid' => 'Kategori tidak tersedia.']);
        $user = $request->user();
        $number = 'DLV'.now('Asia/Jakarta')->format('ymdHis').strtoupper(bin2hex(random_bytes(2)));
        \Illuminate\Support\Facades\DB::connection('pgsql5')->transaction(function () use ($data, $user, $number) {
            $audit = ['created_by' => $user->username, 'updated_by' => $user->username];
            $identity = ['deliveryreqid' => $number, 'cpny_id' => $user->origin_cpny_id, 'department_id' => $user->origin_department_id, 'user_peminta' => $user->username];
            TrDeliveryRequest::create($audit + $identity + ['deliveryreqdate' => $data['deliveryreqdate'], 'deliveryreq_categoryid' => $data['deliveryreq_categoryid'], 'deliveryreq_descr' => $data['deliveryreq_descr'] ?? null, 'status' => 'H']);
            foreach ($data['details'] as $index => $detail) TrDeliveryRequestDetail::create($audit + $identity + $detail + ['deliveryreqno' => $index + 1, 'status' => 'H']);
        });
        return response()->json(['message' => 'Delivery berhasil dibuat.', 'docid' => $number]);
    }

    public function events(Request $request)
    {
        $input = $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $rows = TrDeliveryRequest::query()->whereNull('deleted_at')->whereDate('deliveryreqdate', '>=', $input['start'])
            ->whereDate('deliveryreqdate', '<', $input['end'])->orderBy('deliveryreqdate')->get();
        $categories = MsDeliveryCategory::whereIn('deliveryreq_categoryid', $rows->pluck('deliveryreq_categoryid')->filter()->unique())
            ->pluck('deliveryreq_category_name', 'deliveryreq_categoryid');
        return response()->json($rows->map(fn ($row) => [
            'id' => $row->id, 'title' => ($row->deliveryreqid ?: 'Delivery').' - '.($categories[$row->deliveryreq_categoryid] ?? 'Pengiriman'),
            'start' => $row->deliveryreqdate->format('Y-m-d'), 'allDay' => true,
            'extendedProps' => ['requester' => $row->user_peminta, 'status' => $row->status, 'description' => $row->deliveryreq_descr],
        ])->values());
    }

    public function show(int $id)
    {
        $header = TrDeliveryRequest::whereNull('deleted_at')->findOrFail($id);
        $category = MsDeliveryCategory::where('deliveryreq_categoryid', $header->deliveryreq_categoryid)->value('deliveryreq_category_name');
        $details = $header->deliveryreqid ? TrDeliveryRequestDetail::where('deliveryreqid', $header->deliveryreqid)->whereNull('deleted_at')->orderBy('deliveryreqno')->orderBy('id')
            ->get(['deliveryreqno', 'deliveryreq_refnbr', 'deliveryreq_penerima', 'deliveryreq_address', 'deliveryreq_descr', 'status', 'status_pekerjaan', 'pic_delivery']) : collect();
        return response()->json(['header' => $header, 'category' => $category, 'details' => $details]);
    }
}
