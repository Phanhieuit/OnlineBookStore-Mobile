<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index(): JsonResponse
    {
        $now = now();

        $promotions = Promotion::where('is_active', true)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->where(function ($q) {
                $q->whereNull('usage_limit')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->orderBy('min_order_amount')
            ->get()
            ->map(fn (Promotion $promo) => [
                'id' => $promo->id,
                'code' => $promo->code,
                'name' => $promo->name,
                'description' => $promo->description,
                'discount_type' => $promo->discount_type,
                'discount_value' => (float) $promo->discount_value,
                'min_order_amount' => (float) $promo->min_order_amount,
                'max_discount_amount' => $promo->max_discount_amount ? (float) $promo->max_discount_amount : null,
                'end_date' => $promo->end_date?->toIso8601String(),
            ]);

        return response()->json([
            'data' => $promotions,
        ]);
    }

    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $subtotal = (float) $validated['subtotal'];

        $promotion = Promotion::where('code', $code)->first();

        if (! $promotion || ! $promotion->isCurrentlyValid()) {
            return response()->json([
                'valid' => false,
                'message' => 'Mã giảm giá không tồn tại hoặc đã hết hạn.',
            ], 422);
        }

        if ($subtotal < (float) $promotion->min_order_amount) {
            return response()->json([
                'valid' => false,
                'message' => 'Mã '.$promotion->code.' áp dụng cho đơn từ '.number_format((float) $promotion->min_order_amount, 0, ',', '.').' đ.',
            ], 422);
        }

        $discountAmount = $promotion->calculateDiscount($subtotal);

        return response()->json([
            'valid' => true,
            'code' => $promotion->code,
            'name' => $promotion->name,
            'discount_type' => $promotion->discount_type,
            'discount_value' => (float) $promotion->discount_value,
            'min_order_amount' => (float) $promotion->min_order_amount,
            'max_discount_amount' => $promotion->max_discount_amount ? (float) $promotion->max_discount_amount : null,
            'discount_amount' => $discountAmount,
            'message' => "Đã áp dụng mã {$promotion->code}",
        ]);
    }
}
