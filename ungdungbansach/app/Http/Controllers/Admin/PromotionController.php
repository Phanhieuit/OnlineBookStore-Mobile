<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Promotion::withCount('usages');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('discount_type')) {
            $query->where('discount_type', $type);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $promotions = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.promotions.index', compact('promotions'));
    }

    public function create(): View
    {
        return view('admin.promotions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePromotion($request);

        Promotion::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount_amount' => $validated['discount_type'] === Promotion::TYPE_PERCENT
                ? ($validated['max_discount_amount'] ?? null)
                : null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'used_count' => 0,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Thêm mã khuyến mãi thành công!');
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.edit', compact('promotion'));
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $validated = $this->validatePromotion($request, $promotion);

        $promotion->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount_amount' => $validated['discount_type'] === Promotion::TYPE_PERCENT
                ? ($validated['max_discount_amount'] ?? null)
                : null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Cập nhật mã khuyến mãi thành công!');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        if ($promotion->usages()->exists() || $promotion->orders()->exists()) {
            return back()->with('error', 'Không thể xóa mã khuyến mãi đã được sử dụng trong đơn hàng. Hãy tắt trạng thái kích hoạt thay vì xóa.');
        }

        $promotion->delete();

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Đã xóa mã khuyến mãi.');
    }

    private function validatePromotion(Request $request, ?Promotion $promotion = null): array
    {
        $discountType = $request->input('discount_type');

        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('promotions', 'code')->ignore($promotion?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_type' => ['required', Rule::in([Promotion::TYPE_PERCENT, Promotion::TYPE_FIXED])],
            'discount_value' => array_filter([
                'required',
                'numeric',
                'min:1',
                $discountType === Promotion::TYPE_PERCENT ? 'max:100' : null,
            ]),
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Mã khuyến mãi này đã tồn tại.',
            'discount_value.max' => 'Phần trăm giảm giá không được vượt quá 100%.',
            'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu.',
        ]);
    }
}
