@extends('layouts.admin')

@section('title', 'Quản lý kho')
@section('page_title', 'Quản lý kho sách')

@section('breadcrumb')
    <li class="breadcrumb-item active">Quản lý kho</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.inventory.history') }}" class="btn btn-outline-primary">
        <i class="bi bi-clock-history me-1"></i>Lịch sử nhập xuất
    </a>
@endsection

@section('content')
    {{-- Stock Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng đầu sách</div>
                    <div class="kpi-value">{{ number_format($summary['total_books']) }}</div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-journals"></i></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng tồn kho</div>
                    <div class="kpi-value">{{ number_format($summary['total_units']) }}</div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-boxes"></i></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.inventory.index', ['stock_filter' => 'low']) }}" class="text-decoration-none">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label">Sắp hết hàng</div>
                        <div class="kpi-value text-warning-emphasis">{{ number_format($summary['low_stock_count']) }}</div>
                    </div>
                    <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i></div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('admin.inventory.index', ['stock_filter' => 'out']) }}" class="text-decoration-none">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label">Đã hết hàng</div>
                        <div class="kpi-value text-danger">{{ number_format($summary['out_of_stock_count']) }}</div>
                    </div>
                    <div class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-x-octagon"></i></div>
                </div>
            </a>
        </div>
    </div>

    {{-- Import & Adjust Forms --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="surface-panel p-4 h-100">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">
                    <i class="bi bi-box-arrow-in-down text-success me-2"></i>Nhập sách vào kho
                </h6>
                <form action="{{ route('admin.inventory.import') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label">Chọn sách <span class="text-danger">*</span></label>
                        <select name="book_id" class="form-select" required>
                            <option value="">-- Chọn đầu sách --</option>
                            @foreach ($allBooks as $b)
                                <option value="{{ $b->id }}">[{{ $b->code }}] {{ $b->title }} (Tồn: {{ $b->stock_quantity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Số lượng nhập <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" min="1" class="form-control" placeholder="VD: 50" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Đơn giá nhập (VNĐ)</label>
                        <input type="number" name="unit_cost" min="0" step="1000" class="form-control" placeholder="Giữ nguyên nếu để trống">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ghi chú nhập kho</label>
                        <input type="text" name="note" class="form-control" placeholder="VD: Nhập lô hàng NXB Trẻ tháng 11">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Xác nhận nhập kho</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="surface-panel p-4 h-100">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">
                    <i class="bi bi-sliders text-primary me-2"></i>Điều chỉnh tồn kho kiểm kê
                </h6>
                <form action="{{ route('admin.inventory.adjust') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <label class="form-label">Chọn sách <span class="text-danger">*</span></label>
                        <select name="book_id" class="form-select" required>
                            <option value="">-- Chọn đầu sách --</option>
                            @foreach ($allBooks as $b)
                                <option value="{{ $b->id }}">[{{ $b->code }}] {{ $b->title }} (Tồn hiện tại: {{ $b->stock_quantity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Số lượng tồn thực tế mới (&ge; 0) <span class="text-danger">*</span></label>
                        <input type="number" name="new_quantity" min="0" class="form-control" placeholder="Không cho phép âm" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Lý do điều chỉnh <span class="text-danger">*</span></label>
                        <input type="text" name="note" class="form-control" placeholder="VD: Kiểm kê định kỳ, sách hư hỏng" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-square me-1"></i>Cập nhật tồn kho</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Stock Table --}}
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.inventory.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm tên sách, mã sách, ISBN...">
            </div>
            <div class="col-md-3">
                <select name="stock_filter" class="form-select form-select-sm">
                    <option value="">Tất cả mức tồn</option>
                    <option value="out" {{ $stockFilter === 'out' ? 'selected' : '' }}>Đã hết hàng (= 0)</option>
                    <option value="low" {{ $stockFilter === 'low' ? 'selected' : '' }}>Sắp hết hàng (1 - {{ \App\Models\Book::LOW_STOCK_THRESHOLD }})</option>
                    <option value="in_stock" {{ $stockFilter === 'in_stock' ? 'selected' : '' }}>Còn nhiều (&gt; {{ \App\Models\Book::LOW_STOCK_THRESHOLD }})</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.inventory.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Mã sách</th>
                        <th>Tên sách</th>
                        <th>Danh mục</th>
                        <th class="text-end">Giá nhập</th>
                        <th class="text-center">Tồn kho</th>
                        <th>Cảnh báo</th>
                        <th class="text-end">Lịch sử</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td class="fw-semibold">{{ $book->code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $book->title }}</div>
                                <small class="text-muted">{{ $book->publisher?->name }}</small>
                            </td>
                            <td class="small">{{ $book->category?->name }}</td>
                            <td class="text-end small">{{ number_format($book->import_price, 0, ',', '.') }}đ</td>
                            <td class="text-center fw-bold fs-6">{{ $book->stock_quantity }}</td>
                            <td>
                                @if ($book->stock_quantity === 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-x-circle me-1"></i>Đã hết hàng
                                    </span>
                                @elseif ($book->stock_quantity <= \App\Models\Book::LOW_STOCK_THRESHOLD)
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="bi bi-exclamation-triangle me-1"></i>Sắp hết hàng
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Ổn định</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.inventory.history', ['book_id' => $book->id]) }}" class="btn btn-sm btn-light border">
                                    Xem nhật ký
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Không có dữ liệu tồn kho phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div class="px-4 py-3 border-top">{{ $books->links() }}</div>
        @endif
    </div>
@endsection
