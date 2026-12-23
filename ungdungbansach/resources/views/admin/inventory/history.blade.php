@extends('layouts.admin')

@section('title', 'Lịch sử nhập xuất kho')
@section('page_title', 'Lịch sử nhập xuất kho')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.inventory.index') }}">Quản lý kho</a></li>
    <li class="breadcrumb-item active">Lịch sử nhập xuất</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.inventory.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i>Quay lại tồn kho
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.inventory.history') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm ghi chú, mã hoặc tên sách...">
            </div>
            <div class="col-md-4">
                <select name="book_id" class="form-select form-select-sm">
                    <option value="">Tất cả đầu sách</option>
                    @foreach ($books as $b)
                        <option value="{{ $b->id }}" {{ (string) request('book_id') === (string) $b->id ? 'selected' : '' }}>
                            [{{ $b->code }}] {{ $b->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select form-select-sm">
                    <option value="">Tất cả loại giao dịch</option>
                    @foreach ($typeLabels as $key => $label)
                        <option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Lọc</button>
                <a href="{{ route('admin.inventory.history') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Sách</th>
                        <th>Loại</th>
                        <th class="text-center">Biến động</th>
                        <th class="text-center">Tồn trước / sau</th>
                        <th>Đơn hàng / Ghi chú</th>
                        <th>Người thực hiện</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $tx)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $tx->book?->title }}</div>
                                <small class="text-muted">{{ $tx->book?->code }}</small>
                            </td>
                            <td>
                                <span class="badge {{ $tx->type === 'import' ? 'bg-success-subtle text-success' : ($tx->type === 'export' ? 'bg-primary-subtle text-primary' : ($tx->type === 'return' ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis')) }}">
                                    {{ $tx->type_label }}
                                </span>
                            </td>
                            <td class="text-center fw-bold {{ $tx->quantity_change > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $tx->quantity_change > 0 ? '+' : '' }}{{ $tx->quantity_change }}
                            </td>
                            <td class="text-center small">{{ $tx->stock_before }} &rarr; <strong>{{ $tx->stock_after }}</strong></td>
                            <td class="small">
                                @if ($tx->order)
                                    <a href="{{ route('admin.orders.show', $tx->order) }}" class="fw-semibold text-decoration-none me-1">{{ $tx->order->order_code }}</a>
                                @endif
                                <span class="text-muted">{{ $tx->note }}</span>
                            </td>
                            <td class="small">{{ $tx->user?->name ?? 'Hệ thống' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Chưa có lịch sử giao dịch kho.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="px-4 py-3 border-top">{{ $transactions->links() }}</div>
        @endif
    </div>
@endsection
