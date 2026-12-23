<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Cart;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function updateStatus(
        Order $order,
        string $newStatus,
        ?string $cancelReason = null,
        ?User $actor = null
    ): Order {
        return DB::transaction(function () use ($order, $newStatus, $cancelReason, $actor) {
            $lockedOrder = Order::with(['details', 'payments'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->order_status === $newStatus) {
                return $lockedOrder;
            }

            $allowed = Order::allowedTransitions()[$lockedOrder->order_status] ?? [];
            if ($newStatus === Order::STATUS_CANCELLED && $actor?->isCustomer()
                && ! in_array($lockedOrder->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
                throw new DomainException('Đơn hàng đã được xử lý, không thể hủy.');
            }
            if (! in_array($newStatus, $allowed, true)) {
                $fromLabel = Order::statusLabels()[$lockedOrder->order_status] ?? $lockedOrder->order_status;
                $toLabel = Order::statusLabels()[$newStatus] ?? $newStatus;
                throw new DomainException("Không thể chuyển trạng thái đơn hàng từ \"{$fromLabel}\" sang \"{$toLabel}\".");
            }

            // Deduct stock exactly ONCE when moving into confirmed/processing/shipping/completed
            $deductStatuses = [
                Order::STATUS_CONFIRMED,
                Order::STATUS_PROCESSING,
                Order::STATUS_SHIPPING,
                Order::STATUS_COMPLETED,
            ];

            if (in_array($newStatus, $deductStatuses, true) && ! $lockedOrder->stock_deducted) {
                foreach ($lockedOrder->details as $detail) {
                    $book = Book::where('id', $detail->book_id)->lockForUpdate()->firstOrFail();

                    if ($book->stock_quantity < $detail->quantity) {
                        throw new DomainException(
                            "Sách \"{$book->title}\" chỉ còn {$book->stock_quantity} cuốn trong kho, không đủ cho đơn hàng ({$detail->quantity} cuốn)."
                        );
                    }

                    $before = (int) $book->stock_quantity;
                    $after = $before - (int) $detail->quantity;

                    $book->stock_quantity = $after;
                    if ($after === 0 && $book->status === Book::STATUS_ACTIVE) {
                        $book->status = Book::STATUS_OUT_OF_STOCK;
                    }
                    $book->save();

                    InventoryTransaction::create([
                        'book_id' => $book->id,
                        'user_id' => $actor?->id,
                        'order_id' => $lockedOrder->id,
                        'type' => InventoryTransaction::TYPE_EXPORT,
                        'quantity_change' => -((int) $detail->quantity),
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'note' => "Xuất kho cho đơn hàng {$lockedOrder->order_code}",
                    ]);
                }

                $lockedOrder->stock_deducted = true;
            }

            // Restore stock ONLY if it had been deducted
            if ($newStatus === Order::STATUS_CANCELLED) {
                if ($lockedOrder->stock_deducted) {
                    foreach ($lockedOrder->details as $detail) {
                        $book = Book::where('id', $detail->book_id)->lockForUpdate()->firstOrFail();
                        $before = (int) $book->stock_quantity;
                        $after = $before + (int) $detail->quantity;

                        $book->stock_quantity = $after;
                        if ($book->status === Book::STATUS_OUT_OF_STOCK && $after > 0) {
                            $book->status = Book::STATUS_ACTIVE;
                        }
                        $book->save();

                        InventoryTransaction::create([
                            'book_id' => $book->id,
                            'user_id' => $actor?->id,
                            'order_id' => $lockedOrder->id,
                            'type' => InventoryTransaction::TYPE_RETURN,
                            'quantity_change' => (int) $detail->quantity,
                            'stock_before' => $before,
                            'stock_after' => $after,
                            'note' => "Hoàn nhập kho do hủy đơn hàng {$lockedOrder->order_code}",
                        ]);
                    }

                    $lockedOrder->stock_deducted = false;
                }

                $lockedOrder->cancel_reason = $cancelReason ?: 'Hủy bởi quản trị viên';

                if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                    $lockedOrder->refund_status = 'requested';
                    DB::table('refund_requests')->insertOrIgnore([
                        'order_id' => $lockedOrder->id, 'amount' => $lockedOrder->total_amount,
                        'status' => 'requested', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                if ($lockedOrder->promotion_id && $lockedOrder->promotionUsage()->exists()) {
                    $promotion = Promotion::whereKey($lockedOrder->promotion_id)->lockForUpdate()->first();
                    if ($promotion && $promotion->used_count > 0) {
                        $promotion->decrement('used_count');
                    }
                    $lockedOrder->promotionUsage()->delete();
                }
            }

            // Auto mark COD/unpaid orders as paid on completion
            if ($newStatus === Order::STATUS_COMPLETED && $lockedOrder->payment_status === Order::PAYMENT_UNPAID
                && $lockedOrder->payment_method === Order::METHOD_COD) {
                $lockedOrder->payment_status = Order::PAYMENT_PAID;
                $payment = $lockedOrder->payments()->latest()->first();
                if ($payment) {
                    $payment->update([
                        'status' => Payment::STATUS_COMPLETED,
                        'paid_at' => now(),
                        'transaction_code' => $payment->transaction_code ?: 'PAY-'.strtoupper(Str::random(10)),
                    ]);
                } else {
                    Payment::create([
                        'order_id' => $lockedOrder->id,
                        'transaction_code' => 'PAY-'.strtoupper(Str::random(10)),
                        'payment_method' => $lockedOrder->payment_method,
                        'amount' => $lockedOrder->total_amount,
                        'status' => Payment::STATUS_COMPLETED,
                        'paid_at' => now(),
                    ]);
                }
            }

            $lockedOrder->order_status = $newStatus;
            $lockedOrder->save();
            app(OrderActivityService::class)->record($lockedOrder, Order::statusLabels()[$newStatus], $actor);

            return $lockedOrder->fresh(['user', 'details.book', 'promotion', 'payment']);
        });
    }

    public function updatePaymentStatus(Order $order, string $paymentStatus, ?string $reference = null, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $paymentStatus, $reference, $actor) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->payment_status === $paymentStatus) {
                return $lockedOrder;
            }
            if ($paymentStatus === Order::PAYMENT_UNPAID && $lockedOrder->payment_status !== Order::PAYMENT_UNPAID) {
                throw new DomainException('Không thể xóa trạng thái của một khoản đã thanh toán.');
            }
            if (in_array($paymentStatus, [Order::PAYMENT_PAID, Order::PAYMENT_REFUNDED], true) && ! $reference) {
                throw new DomainException('Cần mã giao dịch hoặc chứng từ xác nhận thanh toán/hoàn tiền.');
            }
            if ($paymentStatus === Order::PAYMENT_REFUNDED) {
                if ($lockedOrder->refund_status !== 'requested' || $lockedOrder->payment_status !== Order::PAYMENT_PAID) {
                    throw new DomainException('Đơn hàng chưa có yêu cầu hoàn tiền hợp lệ.');
                }
                $lockedOrder->refund_status = 'completed';
                DB::table('refund_requests')->where('order_id', $lockedOrder->id)->update([
                    'status' => 'completed', 'reference' => $reference, 'completed_at' => now(), 'confirmed_by' => $actor?->id, 'updated_at' => now(),
                ]);
            }
            $lockedOrder->payment_status = $paymentStatus;
            if ($paymentStatus === Order::PAYMENT_PAID && $lockedOrder->order_status === Order::STATUS_CANCELLED) {
                $lockedOrder->refund_status = 'requested';
                DB::table('refund_requests')->insertOrIgnore(['order_id' => $lockedOrder->id, 'amount' => $lockedOrder->total_amount,
                    'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
            }
            $lockedOrder->save();

            $payment = $lockedOrder->payments()->latest()->first();
            $mappedStatus = match ($paymentStatus) {
                Order::PAYMENT_PAID => Payment::STATUS_COMPLETED,
                Order::PAYMENT_REFUNDED => Payment::STATUS_REFUNDED,
                default => Payment::STATUS_PENDING,
            };

            if ($payment) {
                $payment->update([
                    'status' => $mappedStatus,
                    'paid_at' => $paymentStatus === Order::PAYMENT_PAID ? ($payment->paid_at ?? now()) : $payment->paid_at,
                    'transaction_code' => $paymentStatus === Order::PAYMENT_PAID
                        ? $reference
                        : $payment->transaction_code,
                    'note' => $paymentStatus === Order::PAYMENT_REFUNDED ? 'Chứng từ hoàn tiền: '.$reference : $payment->note,
                ]);
            }

            app(OrderActivityService::class)->record($lockedOrder, Order::paymentStatusLabels()[$paymentStatus], $actor);

            return $lockedOrder;
        });
    }

    public function createCustomerOrder(User $customer, array $payload, ?string $idempotencyKey = null): Order
    {
        return DB::transaction(function () use ($customer, $payload, $idempotencyKey) {
            User::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $requestHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
            if ($idempotencyKey) {
                $existing = Order::where('user_id', $customer->id)->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    if (! hash_equals($existing->request_hash, $requestHash)) {
                        throw ValidationException::withMessages(['idempotency_key' => 'Yêu cầu đã được sử dụng cho nội dung khác.']);
                    }

                    return $existing->load(['details.book', 'promotion', 'payment', 'events']);
                }
            }
            $items = $payload['items'];

            if (collect($items)->pluck('book_id')->duplicates()->isNotEmpty()) {
                throw new DomainException('Mỗi sách chỉ được xuất hiện một lần trong đơn hàng.');
            }

            $subtotal = 0.0;
            $preparedLines = [];

            foreach ($items as $item) {
                $book = Book::where('id', $item['book_id'])->lockForUpdate()->firstOrFail();
                $qty = (int) $item['quantity'];

                if ($book->status !== Book::STATUS_ACTIVE) {
                    throw new DomainException("Sách \"{$book->title}\" hiện không khả dụng để đặt mua.");
                }

                if ($book->stock_quantity < $qty) {
                    throw new DomainException("Sách \"{$book->title}\" chỉ còn {$book->stock_quantity} cuốn trong kho.");
                }

                $lineTotal = (float) $book->sale_price * $qty;
                $subtotal += $lineTotal;

                $preparedLines[] = [
                    'book' => $book,
                    'quantity' => $qty,
                    'unit_price' => (float) $book->sale_price,
                    'line_total' => $lineTotal,
                ];
            }

            $promotion = null;
            $discountAmount = 0.0;

            if (! empty($payload['promotion_code'])) {
                $promotion = Promotion::where('code', strtoupper(trim($payload['promotion_code'])))
                    ->lockForUpdate()
                    ->first();

                if (! $promotion || ! $promotion->isCurrentlyValid($subtotal)) {
                    throw new DomainException('Mã khuyến mãi không hợp lệ, đã hết hạn hoặc chưa đạt giá trị đơn hàng tối thiểu.');
                }

                $discountAmount = $promotion->calculateDiscount($subtotal);
            }

            $shippingFee = $subtotal >= 300000 ? 0.0 : 25000.0;
            $totalAmount = max(0.0, round($subtotal + $shippingFee - $discountAmount, 2));

            $order = Order::create([
                'order_code' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $customer->id,
                'promotion_id' => $discountAmount > 0 ? $promotion?->id : null,
                'shipping_name' => $payload['shipping_name'],
                'shipping_phone' => $payload['shipping_phone'],
                'shipping_address' => $payload['shipping_address'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $payload['payment_method'] ?? Order::METHOD_COD,
                'payment_status' => Order::PAYMENT_UNPAID,
                'order_status' => Order::STATUS_PENDING,
                'stock_deducted' => true,
                'note' => $payload['note'] ?? null,
                'ordered_at' => now(),
                'idempotency_key' => $idempotencyKey, 'request_hash' => $requestHash,
            ]);

            foreach ($preparedLines as $line) {
                /** @var Book $book */
                $book = $line['book'];
                $qty = $line['quantity'];

                OrderDetail::create([
                    'order_id' => $order->id,
                    'book_id' => $book->id,
                    'book_title' => $book->title,
                    'quantity' => $qty,
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                $before = (int) $book->stock_quantity;
                $after = $before - $qty;
                $book->stock_quantity = $after;
                if ($after === 0) {
                    $book->status = Book::STATUS_OUT_OF_STOCK;
                }
                $book->save();

                InventoryTransaction::create([
                    'book_id' => $book->id,
                    'user_id' => $customer->id,
                    'order_id' => $order->id,
                    'type' => InventoryTransaction::TYPE_EXPORT,
                    'quantity_change' => -$qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'note' => "Giữ & xuất kho cho đơn hàng {$order->order_code}",
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $order->payment_method,
                'amount' => $totalAmount,
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($promotion && $discountAmount > 0) {
                PromotionUsage::create([
                    'promotion_id' => $promotion->id,
                    'user_id' => $customer->id,
                    'order_id' => $order->id,
                    'discount_amount' => $discountAmount,
                    'used_at' => now(),
                ]);
                $promotion->increment('used_count');
            }

            $cart = Cart::where('user_id', $customer->id)->first();
            $cart?->details()->whereIn('book_id', array_column($items, 'book_id'))->delete();
            app(OrderActivityService::class)->record($order, 'Đặt hàng thành công', $customer);

            return $order->load(['details.book', 'promotion', 'payment', 'events']);
        });
    }
}
