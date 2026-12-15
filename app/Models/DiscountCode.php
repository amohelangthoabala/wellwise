<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $percent
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property int|null $max_uses
 * @property int $used_count
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'percent', 'starts_at', 'expires_at', 'max_uses', 'used_count', 'is_active'])]
class DiscountCode extends Model
{
    /** Start and end dates are whole days in the shop's own time. */
    public const TIMEZONE = 'Africa/Maseru';

    public const STATES = [
        'live' => 'Live',
        'scheduled' => 'Scheduled',
        'ended' => 'Ended',
        'used_up' => 'Used up',
        'off' => 'Off',
    ];

    protected $attributes = [
        'used_count' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return Attribute<string, string> */
    protected function code(): Attribute
    {
        return Attribute::set(fn (string $value) => strtoupper(trim($value)));
    }

    public function isUsable(): bool
    {
        return $this->state() === 'live';
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Whether orders refer to this code, so it must keep its name and cannot be deleted. */
    public function hasOrders(): bool
    {
        return $this->orders()->exists();
    }

    /** @return 'off'|'scheduled'|'ended'|'used_up'|'live' */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at !== null && $this->starts_at->isFuture() => 'scheduled',
            $this->expires_at !== null && ! $this->expires_at->isFuture() => 'ended',
            $this->max_uses !== null && $this->used_count >= $this->max_uses => 'used_up',
            default => 'live',
        };
    }
}
