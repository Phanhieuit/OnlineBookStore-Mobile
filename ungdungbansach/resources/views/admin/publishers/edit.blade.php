@extends('layouts.admin')

@section('title', 'Chỉnh sửa nhà xuất bản')
@section('page_title', 'Chỉnh sửa NXB: ' . $publisher->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.publishers.index') }}">Nhà xuất bản</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="surface-panel p-4">
                <form action="{{ route('admin.publishers.update', $publisher) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Tên nhà xuất bản <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $publisher->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email liên hệ</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $publisher->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Số điện thoại</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $publisher->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="website" class="form-label">Website</label>
                            <input type="url" id="website" name="website" value="{{ old('website', $publisher->website) }}" class="form-control @error('website') is-invalid @enderror">
                            @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Địa chỉ</label>
                            <input type="text" id="address" name="address" value="{{ old('address', $publisher->address) }}" class="form-control @error('address') is-invalid @enderror">
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Mô tả</label>
                            <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $publisher->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('admin.publishers.index') }}" class="btn btn-light border">Hủy</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
