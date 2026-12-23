@extends('layouts.admin')

@section('title', 'Nhà xuất bản')
@section('page_title', 'Quản lý nhà xuất bản')

@section('breadcrumb')
    <li class="breadcrumb-item active">Nhà xuất bản</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.publishers.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm nhà xuất bản
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.publishers.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tên NXB, email, số điện thoại, địa chỉ...">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                <a href="{{ route('admin.publishers.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Nhà xuất bản</th>
                        <th>Thông tin liên hệ</th>
                        <th>Địa chỉ</th>
                        <th class="text-center">Số sách</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($publishers as $publisher)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $publisher->name }}</div>
                                @if ($publisher->website)
                                    <a href="{{ $publisher->website }}" target="_blank" rel="noopener" class="small text-decoration-none">
                                        {{ $publisher->website }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                @endif
                            </td>
                            <td class="small">
                                @if ($publisher->email)
                                    <div><i class="bi bi-envelope text-muted me-1"></i>{{ $publisher->email }}</div>
                                @endif
                                @if ($publisher->phone)
                                    <div><i class="bi bi-telephone text-muted me-1"></i>{{ $publisher->phone }}</div>
                                @endif
                            </td>
                            <td class="small text-muted" style="max-width: 260px;">{{ $publisher->address ?: '—' }}</td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary">{{ $publisher->books_count }} sách</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.publishers.edit', $publisher) }}" class="btn btn-icon btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.publishers.destroy', $publisher) }}" method="POST" class="d-inline"
                                      data-confirm="Bạn có chắc muốn xóa nhà xuất bản '{{ $publisher->name }}'?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Chưa có nhà xuất bản nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($publishers->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Hiển thị {{ $publishers->firstItem() }}–{{ $publishers->lastItem() }} / {{ $publishers->total() }} nhà xuất bản</small>
                {{ $publishers->links() }}
            </div>
        @endif
    </div>
@endsection
