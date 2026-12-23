@extends('layouts.admin')

@section('title', 'Danh mục sách')
@section('page_title', 'Quản lý danh mục sách')

@section('breadcrumb')
    <li class="breadcrumb-item active">Danh mục sách</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm danh mục
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.categories.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tên danh mục hoặc mô tả...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Trạng thái</label>
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Đang hoạt động</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Tạm ẩn</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Tên danh mục</th>
                        <th>Slug</th>
                        <th class="text-center">Số đầu sách</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $category->name }}</div>
                                @if ($category->description)
                                    <small class="text-muted">{{ Str::limit($category->description, 80) }}</small>
                                @endif
                            </td>
                            <td class="text-muted small"><code>{{ $category->slug }}</code></td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary">{{ $category->books_count }} sách</span>
                            </td>
                            <td>
                                @if ($category->is_active)
                                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Hoạt động</span>
                                @else
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle">Tạm ẩn</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-icon btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn xóa danh mục '{{ $category->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Không có danh mục nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Hiển thị {{ $categories->firstItem() }}–{{ $categories->lastItem() }} / {{ $categories->total() }} danh mục</small>
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection
