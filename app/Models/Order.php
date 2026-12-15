<?php

namespace App\Models;

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property string $number
 * @property int $customer_id
 * @property OrderStatus $status
 * @property FulfilmentStatus $fulfilment_status
 * @property string|null $fulfilment_note
 * @property string $country
 * @property string $currency
 * @property string $exchange_rate
 * @property string $subtotal
 * @property int|null $discount_code_id
 * @property string $discount_amount
 * @property string $shipping_amount
 * @property string $total
 * @property int|null $delivery_method_id
 * @property string|null $ship_name
 * @property string|null $ship_phone
 * @property string|null $ship_address
 * @property string|null $ship_city
 * @property string|null $ship_postal_code
 * @property string|null $customer_notes
 * @property Carbon|null $reserved_until
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $fulfilled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'number', 'customer_id', 'status', 'fulfilment_status', 'fulfilment_note', 'country', 'currency', 'exchange_rate',
    'subtotal', 'discount_code_id', 'discount_amount', 'shipping_amount', 'total', 'delivery_method_id',
    'ship_name', 'ship_phone', 'ship_address', 'ship_city', 'ship_postal_code', 'customer_notes',
    'reserved_until', 'paid_at', 'cancelled_at', 'fulfilled_at',
])]
class Order extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'awaiting_payment',
        'fulfilment_status' => 'unfulfilled',
        'discount_amount' => 0,
        'shipping_amount' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'fulfilment_status' => FulfilmentStatus::class,
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'reserved_until' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'fulfilled_at' => 'datetime',
        ];
    }

    /**
     * Unpaid orders whose stock hold has run out; the scheduler expires these.
     * Orders with a payment waiting to be checked keep their hold until staff decide.
     *
     * @param  Builder<self>  $query
     */
    public function scopeReservationExpired(Builder $query): void
    {
        $query->where('status', OrderStatus::AwaitingPayment)->where('reserved_until', '<', now());
    }

    /** The customer's private link to this order; it works without signing in. */
    public function publicUrl(): string
    {
        return URL::signedRoute('site.orders.show', $this);
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** @return BelongsTo<DeliveryMethod, $this> */
    public function deliveryMethod(): BelongsTo
    {
        return $this->belongsTo(DeliveryMethod::class);
    }

    /** @return BelongsTo<DiscountCode, $this> */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasMany<Entitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    public function hasPhysicalItems(): bool
    {
        return $this->items->contains(fn (OrderItem $item) => ! $item->is_digital);
    }
}
