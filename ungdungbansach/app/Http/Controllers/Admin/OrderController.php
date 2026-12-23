<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): View
    {
        $query = Order::with(['user', 'promotion'])
            ->withCount('details');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhere('shipping_name', 'like', "%{$search}%")
                    ->orWhere('shipping_phone', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('order_status')) {
            $query->where('order_status', $status);
        }

        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        $orders = $query->orderByDesc('ordered_at')->paginate(12)->withQueryString();

        $statusCounts = Order::selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusLabels' => Order::statusLabels(),
            'paymentStatusLabels' => Order::paymentStatusLabels(),
            'statusCounts' => $statusCounts,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'user',
            'promotion',
            'details.book',
            'payments',
            'inventoryTransactions.book',
            'inventoryTransactions.user',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'statusLabels' => Order::statusLabels(),
            'paymentStatusLabels' => Order::paymentStatusLabels(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', Rule::in(array_keys(Order::statusLabels()))],
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->orderService->updateStatus(
                $order,
                $validated['order_status'],
                $validated['cancel_reason'] ?? null,
                $request->user()
            );

            return back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updatePaymentStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(Order::paymentStatusLabels()))],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->orderService->updatePaymentStatus($order, $validated['payment_status'], $validated['reference'] ?? null, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Cập nhật trạng thái thanh toán thành công!');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ], [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy đơn hàng.',
        ]);

        try {
            $this->orderService->updateStatus(
                $order,
                Order::STATUS_CANCELLED,
                $validated['cancel_reason'],
                $request->user()
            );

            return back()->with('success', 'Đã hủy đơn hàng và hoàn kho (nếu trước đó đã trừ kho).');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function invoice(Order $order): View
    {
        $order->load(['user', 'promotion', 'details.book', 'payment']);

        return view('admin.orders.invoice', compact('order'));
    }

    public function updateTracking(Request $request, Order $order): RedirectResponse
    {
        app(TrackingController::class)->update($request, $order->id);

        return back()->with('success', 'Đã cập nhật vận đơn.');
    }
}
