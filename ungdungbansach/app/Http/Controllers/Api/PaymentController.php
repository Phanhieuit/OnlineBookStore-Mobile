<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PaymentController extends Controller
{
    public function methods(PaymentGatewayService $gateway)
    {
        $data = [];
        foreach (Order::paymentMethodLabels() as $method => $label) {
            $data[] = ['id' => $method, 'label' => $label, 'available' => $gateway->available($method)];
        }

        return response()->json(['data' => $data]);
    }

    public function index(Request $request)
    {
        return response()->json(['data' => Payment::with('order:id,order_code')->whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->latest('id')->paginate(30)]);
    }

    public function start(Request $request, int $id, PaymentGatewayService $gateway)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);
        try {
            return response()->json(['data' => $gateway->start($order, $request->ip())]);
        } catch (RequestException|ConnectionException $e) {
            return response()->json(['message' => 'Cổng thanh toán chưa phản hồi. Vui lòng thử lại.'], 503);
        }
    }

    public function vnpay(Request $request, PaymentGatewayService $gateway)
    {
        try {
            $gateway->vnpay($request->query());

            return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
        } catch (HttpExceptionInterface $error) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid callback'], $error->getStatusCode() === 503 ? 503 : 200);
        }
    }

    public function momo(Request $request, PaymentGatewayService $gateway)
    {
        $gateway->momo($request->all());

        return response()->json(['resultCode' => 0, 'message' => 'Success']);
    }
}
