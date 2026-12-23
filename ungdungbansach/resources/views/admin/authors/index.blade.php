@extends('layouts.admin')

@section('title', 'Quản lý tác giả')
@section('page_title', 'Quản lý tác giả')

@section('breadcrumb')
    <li class="breadcrumb-item active">Tác giả</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.authors.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm tác giả
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.authors.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm theo tên tác giả hoặc tiểu sử...">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                <a href="{{ route('admin.authors.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Tác giả</th>
                        <th>Tiểu sử</th>
                        <th class="text-center">Số tác phẩm</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($authors as $author)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if ($author->avatar_url)
                                        <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}" class="author-thumb">
                                    @else
                                        <span class="user-avatar-circle" style="width: 42px; height: 42px;">
                                            {{ mb_strtoupper(mb_substr($author->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $author->name }}</div>
                                        <small class="text-muted">{{ $author->slug }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted small" style="max-width: 420px;">
                                {{ Str::limit($author->biography ?: 'Chưa cập nhật tiểu sử.', 120) }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary">{{ $author->books_count }} sách</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.authors.edit', $author) }}" class="btn btn-icon btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.authors.destroy', $author) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn xóa tác giả '{{ $author->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-5">Chưa có tác giả nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($authors->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Hiển thị {{ $authors->firstItem() }}–{{ $authors->lastItem() }} / {{ $authors->total() }} tác giả</small>
                {{ $authors->links() }}
            </div>
        @endif
    </div>
@endsection
