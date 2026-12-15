<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $category
 * @property string|null $format
 * @property string|null $description
 * @property array<array-key, mixed>|null $faq
 * @property string|null $price_zar
 * @property bool $is_digital
 * @property int|null $stock
 * @property int|null $low_stock_threshold
 * @property Carbon|null $available_from
 * @property ProductStatus $status
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'slug', 'title', 'category', 'format', 'description', 'faq', 'price_zar', 'is_digital',
    'stock', 'low_stock_threshold', 'available_from', 'status', 'sort',
])]
class Product extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'draft',
        'category' => 'Books',
        'is_digital' => false,
    ];

    protected function casts(): array
    {
        return [
            'faq' => 'array',
            'price_zar' => 'decimal:2',
            'is_digital' => 'boolean',
            'available_from' => 'date',
            'status' => ProductStatus::class,
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ProductStatus::Published);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    /** @return HasMany<ProductFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class);
    }

    /** @return HasOne<ProductFile, $this> */
    public function currentFile(): HasOne
    {
        return $this->hasOne(ProductFile::class)->where('is_current', true)->latestOfMany('version');
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isReleased(): bool
    {
        return $this->available_from === null || $this->available_from->isPast() || $this->available_from->isToday();
    }

    public function isLowOnStock(): bool
    {
        return ! $this->is_digital && $this->low_stock_threshold !== null && $this->stock <= $this->low_stock_threshold;
    }
}
