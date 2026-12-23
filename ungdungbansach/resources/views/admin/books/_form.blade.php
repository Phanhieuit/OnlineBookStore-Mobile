<div class="row g-4">
    <div class="col-lg-8">
        <div class="surface-panel p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Thông tin cơ bản</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="code" class="form-label">Mã sách <span class="text-danger">*</span></label>
                    <input type="text" id="code" name="code" value="{{ old('code', $book->code ?? $suggestedCode ?? '') }}"
                           class="form-control @error('code') is-invalid @enderror" required>
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-8">
                    <label for="title" class="form-label">Tên sách <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title', $book->title ?? '') }}"
                           class="form-control @error('title') is-invalid @enderror" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="category_id" class="form-label">Danh mục <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                        <option value="">-- Chọn danh mục --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id', $book->category_id ?? '') === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="author_id" class="form-label">Tác giả <span class="text-danger">*</span></label>
                    <select id="author_id" name="author_id" class="form-select @error('author_id') is-invalid @enderror" required>
                        <option value="">-- Chọn tác giả --</option>
                        @foreach ($authors as $author)
                            <option value="{{ $author->id }}" {{ (string) old('author_id', $book->author_id ?? '') === (string) $author->id ? 'selected' : '' }}>
                                {{ $author->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('author_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="publisher_id" class="form-label">Nhà xuất bản <span class="text-danger">*</span></label>
                    <select id="publisher_id" name="publisher_id" class="form-select @error('publisher_id') is-invalid @enderror" required>
                        <option value="">-- Chọn NXB --</option>
                        @foreach ($publishers as $publisher)
                            <option value="{{ $publisher->id }}" {{ (string) old('publisher_id', $book->publisher_id ?? '') === (string) $publisher->id ? 'selected' : '' }}>
                                {{ $publisher->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('publisher_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="isbn" class="form-label">ISBN</label>
                    <input type="text" id="isbn" name="isbn" value="{{ old('isbn', $book->isbn ?? '') }}"
                           class="form-control @error('isbn') is-invalid @enderror" placeholder="978-604-...">
                    @error('isbn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="published_year" class="form-label">Năm xuất bản</label>
                    <input type="number" id="published_year" name="published_year" value="{{ old('published_year', $book->published_year ?? date('Y')) }}"
                           class="form-control @error('published_year') is-invalid @enderror" min="1800" max="{{ date('Y') + 1 }}">
                    @error('published_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="pages" class="form-label">Số trang</label>
                    <input type="number" id="pages" name="pages" value="{{ old('pages', $book->pages ?? '') }}"
                           class="form-control @error('pages') is-invalid @enderror" min="1">
                    @error('pages')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="language" class="form-label">Ngôn ngữ</label>
                    <input type="text" id="language" name="language" value="{{ old('language', $book->language ?? 'Tiếng Việt') }}"
                           class="form-control @error('language') is-invalid @enderror">
                    @error('language')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="import_price" class="form-label">Giá nhập (VNĐ) <span class="text-danger">*</span></label>
                    <input type="number" step="1000" min="0" id="import_price" name="import_price"
                           value="{{ old('import_price', isset($book) ? (int) $book->import_price : 0) }}"
                           class="form-control @error('import_price') is-invalid @enderror" required>
                    @error('import_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <label for="sale_price" class="form-label">Giá bán (VNĐ) <span class="text-danger">*</span></label>
                    <input type="number" step="1000" min="0" id="sale_price" name="sale_price"
                           value="{{ old('sale_price', isset($book) ? (int) $book->sale_price : 0) }}"
                           class="form-control @error('sale_price') is-invalid @enderror" required>
                    @error('sale_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Mô tả chi tiết</label>
                    <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description ?? '') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="surface-panel p-4 mb-3">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Ảnh bìa sách</h6>
            <div class="text-center mb-3">
                <img id="coverPreview"
                     src="{{ isset($book) && $book->cover_url ? $book->cover_url : '' }}"
                     alt="Ảnh bìa xem trước"
                     class="img-fluid rounded border {{ isset($book) && $book->cover_url ? '' : 'd-none' }}"
                     style="max-height: 220px; object-fit: cover;">
            </div>
            <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"
                   data-preview="#coverPreview"
                   class="form-control @error('cover_image') is-invalid @enderror">
            <div class="form-text">Định dạng JPG, JPEG, PNG, WEBP. Tối đa 2MB.</div>
            @error('cover_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="surface-panel p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Kho & Kinh doanh</h6>
            <div class="mb-3">
                <label for="stock_quantity" class="form-label">Số lượng tồn kho <span class="text-danger">*</span></label>
                <input type="number" min="0" id="stock_quantity" name="stock_quantity"
                       value="{{ old('stock_quantity', $book->stock_quantity ?? 0) }}"
                       class="form-control @error('stock_quantity') is-invalid @enderror" required>
                @error('stock_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-4">
                <label for="status" class="form-label">Trạng thái kinh doanh <span class="text-danger">*</span></label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" {{ old('status', $book->status ?? 'active') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary py-2">
                    <i class="bi bi-check2-circle me-1"></i>{{ isset($book) ? 'Cập nhật sách' : 'Lưu sách mới' }}
                </button>
                <a href="{{ route('admin.books.index') }}" class="btn btn-light border">Quay lại danh sách</a>
            </div>
        </div>
    </div>
</div>
