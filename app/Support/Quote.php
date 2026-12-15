<?php

namespace App\Support;

use App\Models\Currency;
use App\Models\DeliveryMethod;
use App\Models\DiscountCode;
use App\Models\Product;

/**
 * A priced bag in the shopper's currency. Amounts are whole cents so totals never drift.
 */
final readonly class Quote
{
    /**
     * @param  list<array{product: Product, quantity: int, unit: int, total: int}>  $lines
     */
    public function __construct(
        public Currency $currency,
        public array $lines,
        public ?DeliveryMethod $delivery,
        public ?DiscountCode $discount,
        public int $subtotal,
        public int $discountAmount,
        public int $shipping,
    ) {}

    public function total(): int
    {
        return $this->subtotal - $this->discountAmount + $this->shipping;
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** @return array{currency: string, symbol: string, delivery: ?string, discount: ?string, subtotal: float, discountAmount: float, shipping: float, total: float} */
    public function toArray(): array
    {
        return [
            'currency' => $this->currency->code,
            'symbol' => $this->currency->symbol,
            'delivery' => $this->delivery?->code,
            'discount' => $this->discount?->code,
            'subtotal' => $this->subtotal / 100,
            'discountAmount' => $this->discountAmount / 100,
            'shipping' => $this->shipping / 100,
            'total' => $this->total() / 100,
        ];
    }
}
