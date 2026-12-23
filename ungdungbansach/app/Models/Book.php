<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_OUT_OF_STOCK = 'out_of_stock';

    public const LOW_STOCK_THRESHOLD = 10;

    protected $fillable = [
        'code',
        'title',
        'slug',
        'cover_image',
        'category_id',
        'author_id',
        'publisher_id',
        'isbn',
        'import_price',
        'sale_price',
        'stock_quantity',
        'description',
        'published_year',
        'pages',
        'language',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'import_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'published_year' => 'integer',
            'pages' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function visibleReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_visible', true);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function getCoverUrlAttribute(): ?string
    {
        if ($this->cover_image && Storage::disk('public')->exists($this->cover_image)) {
            return asset('storage/'.$this->cover_image);
        }

        $filename = config('book_covers.catalog.'.$this->code, config('book_covers.default'));

        return asset('images/book-covers/'.$filename);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_ACTIVE => 'Đang kinh doanh',
            self::STATUS_INACTIVE => 'Ngừng kinh doanh',
            self::STATUS_OUT_OF_STOCK => 'Hết hàng',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_OUT_OF_STOCK => 'bg-danger-subtle text-danger border border-danger-subtle',
            default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
    }
}
