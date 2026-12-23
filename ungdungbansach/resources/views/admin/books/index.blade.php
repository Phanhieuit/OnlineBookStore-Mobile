@extends('layouts.admin')

@section('title', 'Quản lý sách')
@section('page_title', 'Quản lý sách')

@section('breadcrumb')
    <li class="breadcrumb-item active">Quản lý sách</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.books.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm sách mới
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.books.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tên sách, mã sách, ISBN...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Danh mục</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">Tất cả danh mục</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Tác giả</label>
                <select name="author_id" class="form-select form-select-sm">
                    <option value="">Tất cả tác giả</option>
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" {{ (string) request('author_id') === (string) $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Nhà xuất bản</label>
                <select name="publisher_id" class="form-select form-select-sm">
                    <option value="">Tất cả NXB</option>
                    @foreach ($publishers as $publisher)
                        <option value="{{ $publisher->id }}" {{ (string) request('publisher_id') === (string) $publisher->id ? 'selected' : '' }}>{{ $publisher->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1" title="Lọc"><i class="bi bi-search"></i></button>
                <a href="{{ route('admin.books.index') }}" class="btn btn-sm btn-light border" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Sách</th>
                        <th>Danh mục / NXB</th>
                        <th class="text-end">Giá nhập</th>
                        <th class="text-end">Giá bán</th>
                        <th class="text-center">Tồn kho</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if ($book->cover_url)
                                        <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="book-thumb">
                                    @else
                                        <div class="book-thumb-placeholder"><i class="bi bi-book"></i></div>
                                    @endif
                                    <div style="min-width: 180px;">
                                        <a href="{{ route('admin.books.show', $book) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                            {{ $book->title }}
                                        </a>
                                        <small class="text-muted">
                                            {{ $book->code }} &bull; {{ $book->author?->name }}
                                            @if ($book->isbn)
                                                &bull; ISBN: {{ $book->isbn }}
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $book->category?->name }}</div>
                                <small class="text-muted">{{ $book->publisher?->name }}</small>
                            </td>
                            <td class="text-end text-muted">{{ number_format($book->import_price, 0, ',', '.') }}đ</td>
                            <td class="text-end fw-semibold text-primary">{{ number_format($book->sale_price, 0, ',', '.') }}đ</td>
                            <td class="text-center">
                                @if ($book->stock_quantity === 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">0</span>
                                @elseif ($book->stock_quantity <= \App\Models\Book::LOW_STOCK_THRESHOLD)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $book->stock_quantity }}</span>
                                @else
                                    <span class="fw-semibold">{{ $book->stock_quantity }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $book->status_badge_class }}">{{ $book->status_label }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.books.show', $book) }}" class="btn btn-icon btn-light border" title="Xem chi tiết">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-icon btn-outline-primary" title="Chỉnh sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.books.destroy', $book) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc chắn muốn xóa sách '{{ $book->title }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">Không tìm thấy sách phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div class="px-4 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">Hiển thị {{ $books->firstItem() }}–{{ $books->lastItem() }} / {{ $books->total() }} đầu sách</small>
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection
