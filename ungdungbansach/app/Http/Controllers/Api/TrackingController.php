<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackingController extends Controller
{
    public function show(Request $request, int $id)
    {
        $order = Order::where('user_id', $request->user()->id)->with('events')->findOrFail($id);

        return response()->json(['data' => ['shipping_carrier' => $order->shipping_carrier, 'tracking_number' => $order->tracking_number,
            'status' => $order->order_status, 'events' => $order->events]]);
    }

    public function update(Request $request, int $id)
    {
        abort_unless($request->user()->hasPermission('orders'), 403);
        $data = $request->validate(['shipping_carrier' => ['required', 'string', 'max:100'], 'tracking_number' => ['required', 'string', 'max:100']]);
        $order = DB::transaction(function () use ($id, $data, $request) {
            $order = Order::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($order->order_status, [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED], true), 422);
            $order->update($data);
            app(OrderActivityService::class)->record($order, 'Đã cập nhật vận đơn', $request->user());

            return $order;
        });

        return response()->json(['data' => $order]);
    }
}
