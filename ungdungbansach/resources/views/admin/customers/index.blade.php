@extends('layouts.admin')

@section('title', 'Quản lý khách hàng')
@section('page_title', 'Quản lý khách hàng')

@section('breadcrumb')
    <li class="breadcrumb-item active">Khách hàng</li>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.customers.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm theo tên, email hoặc số điện thoại...">
            </div>
            <div class="col-md-3">
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Đang hoạt động</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th>Liên hệ</th>
                        <th class="text-center">Số đơn hàng</th>
                        <th class="text-end">Tổng chi tiêu</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $customer->name }}
                                </a>
                                <div class="small text-muted">Tham gia: {{ $customer->created_at->format('d/m/Y') }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $customer->email }}</div>
                                <div class="text-muted">{{ $customer->phone ?: 'Chưa cập nhật SĐT' }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary">{{ $customer->orders_count }} đơn</span>
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($customer->total_spent ?? 0, 0, ',', '.') }}đ</td>
                            <td>
                                @if ($customer->is_active)
                                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Hoạt động</span>
                                @else
                                    <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">Đã khóa</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-icon btn-light border" title="Chi tiết">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="{{ route('admin.customers.toggle-status', $customer) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn {{ $customer->is_active ? 'khóa' : 'mở khóa' }} tài khoản '{{ $customer->name }}'?">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-icon {{ $customer->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                            title="{{ $customer->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}">
                                        <i class="bi {{ $customer->is_active ? 'bi-lock' : 'bi-unlock' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Không tìm thấy khách hàng nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Hiển thị {{ $customers->firstItem() }}–{{ $customers->lastItem() }} / {{ $customers->total() }} khách hàng</small>
                {{ $customers->links() }}
            </div>
        @endif
    </div>
@endsection
