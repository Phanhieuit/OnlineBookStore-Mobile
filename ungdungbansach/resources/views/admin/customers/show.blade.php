@extends('layouts.admin')

@section('title', 'Khách hàng: ' . $customer->name)
@section('page_title', 'Thông tin khách hàng')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.customers.index') }}">Khách hàng</a></li>
    <li class="breadcrumb-item active">{{ $customer->name }}</li>
@endsection

@section('page_actions')
    <form action="{{ route('admin.customers.toggle-status', $customer) }}" method="POST"
          data-confirm="Bạn có chắc muốn {{ $customer->is_active ? 'khóa' : 'mở khóa' }} tài khoản này?">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn {{ $customer->is_active ? 'btn-outline-danger' : 'btn-success' }}">
            <i class="bi {{ $customer->is_active ? 'bi-lock' : 'bi-unlock' }} me-1"></i>
            {{ $customer->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}
        </button>
    </form>
    <a href="{{ route('admin.customers.index') }}" class="btn btn-light border">Quay lại</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="surface-panel p-4 mb-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="user-avatar-circle" style="width: 52px; height: 52px; font-size: 1.1rem;">
                        {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                    </span>
                    <div>
                        <h5 class="fw-bold mb-1">{{ $customer->name }}</h5>
                        @if ($customer->is_active)
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Đang hoạt động</span>
                        @else
                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">Đã khóa</span>
                        @endif
                    </div>
                </div>

                <div class="small border-top pt-3 d-flex flex-column gap-2">
                    <div><i class="bi bi-envelope text-muted me-2"></i>{{ $customer->email }}</div>
                    <div><i class="bi bi-telephone text-muted me-2"></i>{{ $customer->phone ?: 'Chưa cập nhật' }}</div>
                    <div><i class="bi bi-calendar3 text-muted me-2"></i>Ngày đăng ký: {{ $customer->created_at->format('d/m/Y H:i') }}</div>
                    <div><i class="bi bi-clock text-muted me-2"></i>Đăng nhập gần nhất: {{ $customer->last_login_at?->format('d/m/Y H:i') ?? 'Chưa có' }}</div>
                </div>
            </div>

            <div class="surface-panel p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Địa chỉ giao hàng</h6>
                @forelse ($customer->addresses as $addr)
                    <div class="mb-3 pb-2 border-bottom last-border-none small">
                        <div class="fw-semibold">
                            {{ $addr->recipient_name }} &bull; {{ $addr->phone }}
                            @if ($addr->is_default)
                                <span class="badge bg-primary-subtle text-primary ms-1">Mặc định</span>
                            @endif
                        </div>
                        <div class="text-muted mt-1">{{ $addr->full_address }}</div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Khách hàng chưa lưu địa chỉ giao hàng.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-8">
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <div class="kpi-card">
                        <div>
                            <div class="kpi-label">Tổng đơn hàng</div>
                            <div class="kpi-value">{{ $stats['total_orders'] }}</div>
                            <small class="text-muted">{{ $stats['completed_orders'] }} hoàn thành</small>
                        </div>
                        <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-bag"></i></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="kpi-card">
                        <div>
                            <div class="kpi-label">Tổng chi tiêu</div>
                            <div class="kpi-value text-primary" style="font-size: 1.15rem;">{{ number_format($stats['total_spent'], 0, ',', '.') }}đ</div>
                            <small class="text-muted">Đơn đã hoàn thành</small>
                        </div>
                        <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="kpi-card">
                        <div>
                            <div class="kpi-label">Đánh giá</div>
                            <div class="kpi-value">{{ $stats['reviews_count'] }}</div>
                            <small class="text-muted">Lượt bình luận</small>
                        </div>
                        <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-star"></i></div>
                    </div>
                </div>
            </div>

            <div class="surface-panel overflow-hidden">
                <div class="px-4 py-3 border-bottom">
                    <h6 class="fw-bold mb-0">Lịch sử mua hàng</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th class="text-center">SL sản phẩm</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    <td class="fw-semibold">{{ $order->order_code }}</td>
                                    <td class="small text-muted">{{ $order->ordered_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-center">{{ $order->details_count }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                                    <td><span class="badge rounded-pill {{ $order->status_badge_class }}">{{ $order->status_label }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-light border">Xem đơn</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Khách hàng chưa có đơn hàng nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($orders->hasPages())
                    <div class="px-4 py-3 border-top">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
