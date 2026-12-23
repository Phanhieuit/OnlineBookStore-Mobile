@extends('layouts.admin')

@section('title', 'Quản lý đánh giá')
@section('page_title', 'Quản lý đánh giá sách')

@section('breadcrumb')
    <li class="breadcrumb-item active">Đánh giá</li>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng đánh giá</div>
                    <div class="kpi-value">{{ number_format($totalReviews) }}</div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-chat-square-text-fill"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Điểm trung bình</div>
                    <div class="kpi-value text-warning-emphasis">{{ number_format($avgRating, 2) }} / 5</div>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-star-fill"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Đánh giá đang ẩn</div>
                    <div class="kpi-value text-secondary">{{ number_format($hiddenReviews) }}</div>
                </div>
                <div class="kpi-icon bg-secondary-subtle text-secondary"><i class="bi bi-eye-slash-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.reviews.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm theo tên sách, khách hàng, bình luận...">
            </div>
            <div class="col-6 col-md-3">
                <select name="rating" class="form-select form-select-sm">
                    <option value="">Tất cả số sao</option>
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" {{ (string) request('rating') === (string) $i ? 'selected' : '' }}>{{ $i }} sao</option>
                    @endfor
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="is_visible" class="form-select form-select-sm">
                    <option value="">Tất cả hiển thị</option>
                    <option value="1" {{ request('is_visible') === '1' ? 'selected' : '' }}>Đang hiển thị</option>
                    <option value="0" {{ request('is_visible') === '0' ? 'selected' : '' }}>Đã ẩn</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Lọc</button>
                <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Sách</th>
                        <th>Khách hàng</th>
                        <th class="text-center">Số sao</th>
                        <th>Bình luận</th>
                        <th>Hiển thị</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td style="min-width: 180px;">
                                <div class="fw-semibold">{{ $review->book?->title }}</div>
                                <small class="text-muted">{{ $review->created_at->format('d/m/Y H:i') }}</small>
                            </td>
                            <td class="small">
                                <div class="fw-medium">{{ $review->user?->name }}</div>
                                <div class="text-muted">{{ $review->user?->email }}</div>
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="text-warning">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="bi {{ $s <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </span>
                            </td>
                            <td class="small" style="max-width: 340px;">{{ $review->comment ?: '—' }}</td>
                            <td>
                                @if ($review->is_visible)
                                    <span class="badge rounded-pill bg-success-subtle text-success">Hiển thị</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">Đã ẩn</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('admin.reviews.toggle-visibility', $review) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm {{ $review->is_visible ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                            title="{{ $review->is_visible ? 'Ẩn đánh giá' : 'Hiện đánh giá' }}">
                                        <i class="bi {{ $review->is_visible ? 'bi-eye-slash' : 'bi-eye' }} me-1"></i>
                                        {{ $review->is_visible ? 'Ẩn' : 'Hiện' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn xóa vĩnh viễn đánh giá này?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Không có đánh giá nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reviews->hasPages())
            <div class="px-4 py-3 border-top">{{ $reviews->links() }}</div>
        @endif
    </div>
@endsection
