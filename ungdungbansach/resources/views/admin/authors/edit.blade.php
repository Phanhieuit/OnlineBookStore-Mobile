@extends('layouts.admin')

@section('title', 'Chỉnh sửa tác giả')
@section('page_title', 'Chỉnh sửa tác giả: ' . $author->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.authors.index') }}">Tác giả</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="surface-panel p-4">
                <form action="{{ route('admin.authors.update', $author) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="name" class="form-label">Tên tác giả <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $author->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="avatar" class="form-label">Ảnh đại diện</label>
                        <div class="mb-2">
                            <img id="authorAvatarPreview" src="{{ $author->avatar_url ?? '' }}" alt="Preview"
                                 class="rounded-circle border {{ $author->avatar_url ? '' : 'd-none' }}"
                                 style="width: 84px; height: 84px; object-fit: cover;">
                        </div>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="#authorAvatarPreview"
                               class="form-control @error('avatar') is-invalid @enderror">
                        <div class="form-text">Chọn ảnh mới nếu muốn thay đổi. Tối đa 2MB.</div>
                        @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="biography" class="form-label">Tiểu sử</label>
                        <textarea id="biography" name="biography" rows="5" class="form-control @error('biography') is-invalid @enderror">{{ old('biography', $author->biography) }}</textarea>
                        @error('biography')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.authors.index') }}" class="btn btn-light border">Hủy</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
