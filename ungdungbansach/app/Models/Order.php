<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_REFUNDED = 'refunded';

    public const METHOD_COD = 'cod';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    public const METHOD_MOMO = 'momo';

    public const METHOD_VNPAY = 'vnpay';

    protected $fillable = [
        'order_code',
        'user_id',
        'promotion_id',
        'shipping_name',
        'shipping_phone',
        'shipping_address',
        'subtotal',
        'shipping_fee',
        'discount_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'order_status',
        'stock_deducted',
        'note',
        'cancel_reason',
        'ordered_at',
        'idempotency_key', 'request_hash', 'shipping_carrier', 'tracking_number', 'refund_status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'stock_deducted' => 'boolean',
            'ordered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function promotionUsage(): HasOne
    {
        return $this->hasOne(PromotionUsage::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_CONFIRMED => 'Đã xác nhận',
            self::STATUS_PROCESSING => 'Đang chuẩn bị hàng',
            self::STATUS_SHIPPING => 'Đang giao hàng',
            self::STATUS_COMPLETED => 'Đã hoàn thành',
            self::STATUS_CANCELLED => 'Đã hủy',
        ];
    }

    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_UNPAID => 'Chưa thanh toán',
            self::PAYMENT_PAID => 'Đã thanh toán',
            self::PAYMENT_REFUNDED => 'Đã hoàn tiền',
        ];
    }

    public static function paymentMethodLabels(): array
    {
        return [
            self::METHOD_COD => 'Thanh toán khi nhận hàng (COD)',
            self::METHOD_BANK_TRANSFER => 'Chuyển khoản ngân hàng',
            self::METHOD_MOMO => 'Ví MoMo',
            self::METHOD_VNPAY => 'VNPay',
        ];
    }

    public static function allowedTransitions(): array
    {
        return [
            self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
            self::STATUS_CONFIRMED => [self::STATUS_PROCESSING, self::STATUS_CANCELLED],
            self::STATUS_PROCESSING => [self::STATUS_SHIPPING, self::STATUS_CANCELLED],
            self::STATUS_SHIPPING => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [],
            self::STATUS_CANCELLED => [],
        ];
    }

    public function getAllowedNextStatusesAttribute(): array
    {
        return self::allowedTransitions()[$this->order_status] ?? [];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->order_status] ?? $this->order_status;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->order_status) {
            self::STATUS_PENDING => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::STATUS_CONFIRMED => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::STATUS_PROCESSING => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::STATUS_SHIPPING => 'bg-indigo-subtle text-primary border border-primary-subtle',
            self::STATUS_COMPLETED => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_CANCELLED => 'bg-danger-subtle text-danger border border-danger-subtle',
            default => 'bg-secondary-subtle text-secondary',
        };
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::paymentStatusLabels()[$this->payment_status] ?? $this->payment_status;
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::paymentMethodLabels()[$this->payment_method] ?? $this->payment_method;
    }
}
