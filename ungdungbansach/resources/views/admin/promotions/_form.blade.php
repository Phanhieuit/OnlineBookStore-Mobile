<div class="row g-3">
    <div class="col-md-4">
        <label for="code" class="form-label">Mã giảm giá <span class="text-danger">*</span></label>
        <input type="text" id="code" name="code" value="{{ old('code', $promotion->code ?? '') }}"
               class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="VD: BOOK20" required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label">Tên chương trình <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $promotion->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="discount_type" class="form-label">Loại giảm giá <span class="text-danger">*</span></label>
        <select id="discount_type" name="discount_type" class="form-select @error('discount_type') is-invalid @enderror" required>
            <option value="percent" {{ old('discount_type', $promotion->discount_type ?? 'percent') === 'percent' ? 'selected' : '' }}>Giảm theo phần trăm (%)</option>
            <option value="fixed" {{ old('discount_type', $promotion->discount_type ?? '') === 'fixed' ? 'selected' : '' }}>Giảm số tiền cố định (VNĐ)</option>
        </select>
        @error('discount_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="discount_value" class="form-label">Giá trị giảm <span class="text-danger">*</span></label>
        <input type="number" step="any" min="1" id="discount_value" name="discount_value"
               value="{{ old('discount_value', isset($promotion) ? (float) $promotion->discount_value : '') }}"
               class="form-control @error('discount_value') is-invalid @enderror" required>
        @error('discount_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="max_discount_amount" class="form-label">Giảm tối đa (VNĐ, khi chọn %)</label>
        <input type="number" step="1000" min="0" id="max_discount_amount" name="max_discount_amount"
               value="{{ old('max_discount_amount', isset($promotion) && $promotion->max_discount_amount ? (int) $promotion->max_discount_amount : '') }}"
               class="form-control @error('max_discount_amount') is-invalid @enderror" placeholder="Không giới hạn nếu trống">
        @error('max_discount_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="min_order_amount" class="form-label">Giá trị đơn tối thiểu (VNĐ)</label>
        <input type="number" step="1000" min="0" id="min_order_amount" name="min_order_amount"
               value="{{ old('min_order_amount', isset($promotion) ? (int) $promotion->min_order_amount : 0) }}"
               class="form-control @error('min_order_amount') is-invalid @enderror">
        @error('min_order_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="usage_limit" class="form-label">Số lượt sử dụng tối đa</label>
        <input type="number" min="1" id="usage_limit" name="usage_limit"
               value="{{ old('usage_limit', $promotion->usage_limit ?? '') }}"
               class="form-control @error('usage_limit') is-invalid @enderror" placeholder="Không giới hạn nếu trống">
        @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                   {{ old('is_active', $promotion->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label fw-medium" for="is_active">Kích hoạt khuyến mãi</label>
        </div>
    </div>

    <div class="col-md-6">
        <label for="start_date" class="form-label">Ngày bắt đầu <span class="text-danger">*</span></label>
        <input type="datetime-local" id="start_date" name="start_date"
               value="{{ old('start_date', isset($promotion) ? $promotion->start_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
               class="form-control @error('start_date') is-invalid @enderror" required>
        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="end_date" class="form-label">Ngày kết thúc <span class="text-danger">*</span></label>
        <input type="datetime-local" id="end_date" name="end_date"
               value="{{ old('end_date', isset($promotion) ? $promotion->end_date->format('Y-m-d\TH:i') : now()->addMonth()->format('Y-m-d\TH:i')) }}"
               class="form-control @error('end_date') is-invalid @enderror" required>
        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Mô tả chương trình</label>
        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $promotion->description ?? '') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('admin.promotions.index') }}" class="btn btn-light border">Hủy</a>
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check2-circle me-1"></i>{{ isset($promotion) ? 'Cập nhật mã' : 'Tạo mã giảm giá' }}
    </button>
</div>
