<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentGatewayService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::with(['details.book', 'promotion', 'payment', 'events'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('ordered_at')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $id): OrderResource
    {
        $order = Order::with(['details.book', 'promotion', 'payment', 'events'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return new OrderResource($order);
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $validated = $request->validate([
            'shipping_name' => ['required', 'string', 'max:150'],
            'shipping_phone' => ['required', 'string', 'max:25'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['nullable', Rule::in(array_keys(Order::paymentMethodLabels()))],
            'promotion_code' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_.-]+$/'],
        ]);

        try {
            if (! app(PaymentGatewayService::class)->available($validated['payment_method'] ?? Order::METHOD_COD)) {
                throw ValidationException::withMessages(['payment_method' => 'Phương thức thanh toán chưa sẵn sàng. Vui lòng chọn COD.']);
            }
            $key = $validated['idempotency_key'] ?? null;
            unset($validated['idempotency_key']);
            $order = $this->orderService->createCustomerOrder($request->user(), $validated, $key);

            return response()->json([
                'message' => 'Đặt hàng thành công.',
                'data' => new OrderResource($order),
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! in_array($order->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
            return response()->json([
                'message' => 'Đơn hàng đang được xử lý hoặc vận chuyển, không thể hủy.',
            ], 422);
        }

        try {
            $updated = $this->orderService->updateStatus(
                $order,
                Order::STATUS_CANCELLED,
                $validated['cancel_reason'] ?? 'Khách hàng hủy đơn qua ứng dụng',
                $request->user()
            );

            return response()->json([
                'message' => 'Đã hủy đơn hàng thành công.',
                'data' => new OrderResource($updated),
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
