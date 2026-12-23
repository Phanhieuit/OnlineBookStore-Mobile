@extends('layouts.admin')

@section('title', 'Quản lý đơn hàng')
@section('page_title', 'Quản lý đơn hàng')

@section('breadcrumb')
    <li class="breadcrumb-item active">Đơn hàng</li>
@endsection

@section('content')
    {{-- Quick status tabs --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('admin.orders.index') }}"
           class="btn btn-sm {{ ! request('order_status') ? 'btn-primary' : 'btn-white bg-white border' }}">
            Tất cả ({{ array_sum($statusCounts->toArray()) }})
        </a>
        @foreach ($statusLabels as $key => $label)
            <a href="{{ route('admin.orders.index', ['order_status' => $key]) }}"
               class="btn btn-sm {{ request('order_status') === $key ? 'btn-primary' : 'btn-white bg-white border' }}">
                {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Mã đơn hàng, tên hoặc SĐT khách hàng...">
            </div>
            <div class="col-6 col-md-3">
                <select name="order_status" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái đơn</option>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" {{ request('order_status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">Tất cả thanh toán</option>
                    @foreach ($paymentStatusLabels as $key => $label)
                        <option value="{{ $key }}" {{ request('payment_status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Ngày đặt</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái đơn</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-decoration-none">
                                    {{ $order->order_code }}
                                </a>
                                <div class="small text-muted">{{ $order->details_count }} mặt hàng</div>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $order->shipping_name }}</div>
                                <small class="text-muted">{{ $order->shipping_phone }}</small>
                            </td>
                            <td class="small text-muted">{{ $order->ordered_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end fw-bold text-primary">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                            <td class="small">
                                <div>{{ strtoupper($order->payment_method) }}</div>
                                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success-subtle text-success' : ($order->payment_status === 'refunded' ? 'bg-secondary-subtle text-secondary' : 'bg-warning-subtle text-warning-emphasis') }}">
                                    {{ $order->payment_status_label }}
                                </span>
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Chi tiết
                                </a>
                                <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-icon btn-light border" title="In hóa đơn">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Không có đơn hàng phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Hiển thị {{ $orders->firstItem() }}–{{ $orders->lastItem() }} / {{ $orders->total() }} đơn hàng</small>
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
