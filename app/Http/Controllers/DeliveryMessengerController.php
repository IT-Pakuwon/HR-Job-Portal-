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
        return view('pages.delivery-messenger.index');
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
