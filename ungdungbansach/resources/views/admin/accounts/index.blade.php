@extends('layouts.admin')

@section('title', 'Quản lý tài khoản')
@section('page_title', 'Quản lý tài khoản quản trị & phân quyền')

@section('breadcrumb')
    <li class="breadcrumb-item active">Quản lý tài khoản</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.accounts.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Thêm tài khoản
    </a>
@endsection

@section('content')
    <div class="surface-panel p-3 mb-3">
        <form action="{{ route('admin.accounts.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tìm theo họ tên, email, số điện thoại...">
            </div>
            <div class="col-md-3">
                <select name="role_id" class="form-select form-select-sm">
                    <option value="">Tất cả vai trò</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" {{ (string) request('role_id') === (string) $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">Lọc</button>
                <a href="{{ route('admin.accounts.index') }}" class="btn btn-sm btn-light border">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="surface-panel overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th>Họ tên / Email</th>
                        <th>Số điện thoại</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Đăng nhập gần nhất</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    {{ $account->name }}
                                    @if ($account->id === auth()->id())
                                        <span class="badge bg-info-subtle text-info-emphasis ms-1">Bạn</span>
                                    @endif
                                </div>
                                <small class="text-muted">{{ $account->email }}</small>
                            </td>
                            <td class="small">{{ $account->phone ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $account->isAdmin() ? 'bg-primary text-white' : 'bg-primary-subtle text-primary' }}">
                                    {{ $account->role?->display_name }}
                                </span>
                            </td>
                            <td>
                                @if ($account->is_active)
                                    <span class="badge rounded-pill bg-success-subtle text-success">Hoạt động</span>
                                @else
                                    <span class="badge rounded-pill bg-danger-subtle text-danger">Đã khóa</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $account->last_login_at?->format('d/m/Y H:i') ?? 'Chưa đăng nhập' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.accounts.edit', $account) }}" class="btn btn-icon btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if ($account->id !== auth()->id())
                                    <form action="{{ route('admin.accounts.destroy', $account) }}" method="POST" class="d-inline"
                                          data-confirm="Bạn có chắc muốn xóa tài khoản '{{ $account->name }}'?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-outline-danger" title="Xóa">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Không có tài khoản nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($accounts->hasPages())
            <div class="px-4 py-3 border-top">{{ $accounts->links() }}</div>
        @endif
    </div>

    <div class="surface-panel p-4">
        <h6 class="fw-bold mb-3 pb-2 border-bottom">Ma trận phân quyền hệ thống</h6>
        <div class="row g-3 small">
            @foreach ($roles as $role)
                <div class="col-md-6">
                    <div class="fw-bold text-dark mb-1">{{ $role->display_name }}</div>
                    <p class="text-muted mb-2">{{ $role->description }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        @if ($role->name === \App\Models\Role::ADMIN)
                            <span class="badge bg-primary">Toàn quyền hệ thống (*)</span>
                        @else
                            @foreach ($role->permissions ?? [] as $perm)
                                <span class="badge bg-light text-dark border">{{ $perm }}</span>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
