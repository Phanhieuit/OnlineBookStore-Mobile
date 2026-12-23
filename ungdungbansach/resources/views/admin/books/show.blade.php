@extends('layouts.admin')

@section('title', $book->title)
@section('page_title', 'Chi tiết sách')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.books.index') }}">Quản lý sách</a></li>
    <li class="breadcrumb-item active">{{ $book->code }}</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-primary">
        <i class="bi bi-pencil me-1"></i>Chỉnh sửa
    </a>
    <a href="{{ route('admin.books.index') }}" class="btn btn-light border">Quay lại</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="surface-panel p-4 text-center">
                @if ($book->cover_url)
                    <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="img-fluid rounded border mb-3" style="max-height: 320px; object-fit: cover;">
                @else
                    <div class="border rounded bg-light d-flex align-items-center justify-content-center mb-3" style="height: 280px;">
                        <i class="bi bi-book display-3 text-muted"></i>
                    </div>
                @endif
                <span class="badge rounded-pill {{ $book->status_badge_class }} mb-2">{{ $book->status_label }}</span>
                <h5 class="fw-bold mb-1">{{ $book->title }}</h5>
                <div class="text-muted small mb-3">Mã sách: <strong>{{ $book->code }}</strong></div>

                <div class="row g-2 text-start border-top pt-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Giá nhập</small>
                        <span class="fw-semibold">{{ number_format($book->import_price, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Giá bán</small>
                        <span class="fw-bold text-primary">{{ number_format($book->sale_price, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Tồn kho hiện tại</small>
                        <span class="fw-bold">{{ number_format($book->stock_quantity) }} cuốn</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Đã bán</small>
                        <span class="fw-bold text-success">{{ number_format($totalSold) }} cuốn</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="surface-panel p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Thông tin xuất bản</h6>
                <div class="row g-3 small">
                    <div class="col-sm-6"><strong>Danh mục:</strong> {{ $book->category?->name }}</div>
                    <div class="col-sm-6"><strong>Tác giả:</strong> {{ $book->author?->name }}</div>
                    <div class="col-sm-6"><strong>Nhà xuất bản:</strong> {{ $book->publisher?->name }}</div>
                    <div class="col-sm-6"><strong>ISBN:</strong> {{ $book->isbn ?: 'Chưa cập nhật' }}</div>
                    <div class="col-sm-4"><strong>Năm XB:</strong> {{ $book->published_year ?: '—' }}</div>
                    <div class="col-sm-4"><strong>Số trang:</strong> {{ $book->pages ? $book->pages . ' trang' : '—' }}</div>
                    <div class="col-sm-4"><strong>Ngôn ngữ:</strong> {{ $book->language }}</div>
                    <div class="col-sm-6">
                        <strong>Đánh giá trung bình:</strong>
                        @if ($avgRating)
                            <span class="text-warning"><i class="bi bi-star-fill"></i> {{ number_format($avgRating, 1) }}/5</span>
                        @else
                            Chưa có đánh giá
                        @endif
                    </div>
                </div>
                <div class="mt-3 pt-3 border-top">
                    <strong class="d-block mb-1 small">Mô tả sách:</strong>
                    <p class="text-muted mb-0" style="white-space: pre-line;">{{ $book->description ?: 'Chưa có mô tả.' }}</p>
                </div>
            </div>

            <div class="surface-panel overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Lịch sử biến động kho gần đây</h6>
                    @if (auth()->user()?->hasPermission('inventory'))
                        <a href="{{ route('admin.inventory.history', ['book_id' => $book->id]) }}" class="small text-decoration-none">Xem toàn bộ</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Loại</th>
                                <th class="text-center">Thay đổi</th>
                                <th class="text-center">Trước / Sau</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($book->inventoryTransactions as $tx)
                                <tr>
                                    <td class="small text-muted">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $tx->type_label }}</span></td>
                                    <td class="text-center fw-bold {{ $tx->quantity_change > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $tx->quantity_change > 0 ? '+' : '' }}{{ $tx->quantity_change }}
                                    </td>
                                    <td class="text-center small">{{ $tx->stock_before }} &rarr; <strong>{{ $tx->stock_after }}</strong></td>
                                    <td class="small">{{ $tx->note }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có lịch sử kho.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
