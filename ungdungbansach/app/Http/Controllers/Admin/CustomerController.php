<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customerRoleId = Role::where('name', Role::CUSTOMER)->value('id');

        $query = User::where('role_id', $customerRoleId)
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('order_status', Order::STATUS_COMPLETED)], 'total_amount');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $customers = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $customer): View
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->load(['addresses', 'favorites.book']);

        $orders = $customer->orders()
            ->withCount('details')
            ->orderByDesc('ordered_at')
            ->paginate(10);

        $stats = [
            'total_orders' => $customer->orders()->count(),
            'completed_orders' => $customer->orders()->where('order_status', Order::STATUS_COMPLETED)->count(),
            'cancelled_orders' => $customer->orders()->where('order_status', Order::STATUS_CANCELLED)->count(),
            'total_spent' => (float) $customer->orders()->where('order_status', Order::STATUS_COMPLETED)->sum('total_amount'),
            'reviews_count' => $customer->reviews()->count(),
        ];

        return view('admin.customers.show', compact('customer', 'orders', 'stats'));
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->is_active = ! $customer->is_active;
        $customer->save();

        if (! $customer->is_active) {
            $customer->tokens()->delete();
        }

        $label = $customer->is_active ? 'mở khóa' : 'khóa';

        return back()->with('success', "Đã {$label} tài khoản khách hàng \"{$customer->name}\" thành công.");
    }
}
