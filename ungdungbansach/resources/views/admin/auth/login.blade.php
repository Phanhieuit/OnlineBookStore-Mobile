@extends('layouts.auth')

@section('title', 'Đăng nhập quản trị')

@section('content')
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="brand-badge mb-3">
                <i class="bi bi-book-half"></i>
            </div>
            <h4 class="fw-bold mb-1" style="color: #0f1b33;">OnlineBookStore Admin</h4>
            <p class="text-muted small mb-0">Đăng nhập hệ thống quản trị cửa hàng sách</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success py-2 small border-0">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger py-2 small border-0">{{ session('error') }}</div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small text-secondary">Địa chỉ Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           class="form-control border-start-0 @error('email') is-invalid @enderror"
                           placeholder="admin@bookstore.vn"
                           required
                           autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small text-secondary">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control border-start-0 @error('password') is-invalid @enderror"
                           placeholder="Nhập mật khẩu"
                           required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label small text-secondary" for="remember">Ghi nhớ đăng nhập</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-2"></i>Đăng nhập
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center text-muted" style="font-size: 0.78rem;">
            Chỉ dành cho Quản trị viên (Admin) và Nhân viên (Staff) được cấp quyền.
        </div>
    </div>
@endsection
