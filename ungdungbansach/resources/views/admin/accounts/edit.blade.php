@extends('layouts.admin')

@section('title', 'Chỉnh sửa tài khoản')
@section('page_title', 'Chỉnh sửa tài khoản: ' . $account->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.accounts.index') }}">Quản lý tài khoản</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="surface-panel p-4">
                <form action="{{ route('admin.accounts.update', $account) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $account->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email đăng nhập <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $account->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $account->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="role_id" class="form-label">Vai trò <span class="text-danger">*</span></label>
                            <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror" {{ $account->id === auth()->id() ? 'disabled' : '' }} required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" {{ (string) old('role_id', $account->role_id) === (string) $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                                @endforeach
                            </select>
                            @if ($account->id === auth()->id())
                                <input type="hidden" name="role_id" value="{{ $account->role_id }}">
                            @endif
                            @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Đặt mật khẩu mới (tùy chọn)</label>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Để trống nếu không đổi">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control">
                        </div>
                        @if ($account->id !== auth()->id())
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $account->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">Kích hoạt tài khoản</label>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('admin.accounts.index') }}" class="btn btn-light border">Hủy</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
