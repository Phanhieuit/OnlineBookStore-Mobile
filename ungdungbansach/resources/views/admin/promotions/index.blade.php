@extends('layouts.admin')

@section('title', 'Quản lý khuyến mãi')
@section('page_title', 'Quản lý khuyến mãi & Mã giảm giá')

@section('breadcrumb')
    <li class="breadcrumb-item active">Khuyến mãi</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.promotions.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm mã giảm giá
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.promotions.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm theo mã hoặc tên chương trình...">
            </div>
            <div class="col-6 col-md-3">
                <select name="discount_type" class="form-select form-select-sm">
                    <option value="">Tất cả loại giảm giá</option>
                    <option value="percent" {{ request('discount_type') === 'percent' ? 'selected' : '' }}>Giảm theo %</option>
                    <option value="fixed" {{ request('discount_type') === 'fixed' ? 'selected' : '' }}>Giảm số tiền cố định</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Đang kích hoạt</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Tạm tắt</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Lọc</button>
                <a href="{{ route('admin.promotions.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Mã / Chương trình</th>
                        <th>Mức giảm</th>
                        <th>Đơn tối thiểu</th>
                        <th class="text-center">Lượt sử dụng</th>
                        <th>Thời gian áp dụng</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($promotions as $promo)
                        <tr>
                            <td>
                                <span class="badge bg-primary-subtle text-primary fw-bold fs-6 mb-1">{{ $promo->code }}</span>
                                <div class="fw-medium">{{ $promo->name }}</div>
                            </td>
                            <td class="fw-semibold">
                                @if ($promo->discount_type === 'percent')
                                    {{ rtrim(rtrim((string) $promo->discount_value, '0'), '.') }}%
                                    @if ($promo->max_discount_amount)
                                        <div class="small text-muted fw-normal">Tối đa {{ number_format($promo->max_discount_amount, 0, ',', '.') }}đ</div>
                                    @endif
                                @else
                                    {{ number_format($promo->discount_value, 0, ',', '.') }}đ
                                @endif
                            </td>
                            <td class="small">{{ number_format($promo->min_order_amount, 0, ',', '.') }}đ</td>
                            <td class="text-center">
                                <strong>{{ $promo->used_count }}</strong> / {{ $promo->usage_limit ?? '∞' }}
                            </td>
                            <td class="small text-muted">
                                <div>Từ: {{ $promo->start_date->format('d/m/Y H:i') }}</div>
                                <div>Đến: {{ $promo->end_date->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                @if (! $promo->is_active)
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">Tạm tắt</span>
                                @elseif (now()->gt($promo->end_date))
                                    <span class="badge rounded-pill bg-danger-subtle text-danger">Hết hạn</span>
                                @elseif (now()->lt($promo->start_date))
                                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis">Sắp diễn ra</span>
                                @else
                                    <span class="badge rounded-pill bg-success-subtle text-success">Đang áp dụng</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.promotions.edit', $promo) }}" class="btn btn-icon btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.promotions.destroy', $promo) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn xóa mã '{{ $promo->code }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Chưa có mã khuyến mãi nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($promotions->hasPages())
            <div class="px-4 py-3 border-top">{{ $promotions->links() }}</div>
        @endif
    </div>
@endsection
