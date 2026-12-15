<?php

namespace App\Actions\Orders;

use App\Models\Currency;
use App\Models\DeliveryMethod;
use App\Models\DiscountCode;
use App\Models\Product;
use App\Support\Quote;
use Illuminate\Validation\ValidationException;

/**
 * Prices a bag for a country: converts from ZAR, applies a discount code to the goods
 * and adds the delivery rate. The same pricing is used for the quote and the order.
 */
class PriceOrder
{
    /**
     * @param  iterable<array{product: Product, quantity: int}>  $lines
     *
     * @throws ValidationException when the delivery option or discount code cannot be used
     */
    public function handle(iterable $lines, string $country, Currency $currency, ?string $deliveryCode, ?string $discountCode): Quote
    {
        $rate = (float) $currency->rate_from_zar;
        $priced = [];
        $physical = false;

        foreach ($lines as $line) {
            $unit = $this->cents((float) $line['product']->price_zar * $rate);
            $priced[] = [...$line, 'unit' => $unit, 'total' => $unit * $line['quantity']];
            $physical = $physical || ! $line['product']->is_digital;
        }

        if ($priced === []) {
            throw ValidationException::withMessages(['cart' => 'Your bag is empty.']);
        }

        $delivery = null;

        if ($physical) {
            $delivery = blank($deliveryCode) ? null : DeliveryMethod::query()->available($country)->where('code', $deliveryCode)->first();

            if ($delivery === null) {
                throw ValidationException::withMessages(['delivery' => 'Select an available delivery or collection option.']);
            }
        }

        $discount = null;

        if (filled($discountCode)) {
            $discount = DiscountCode::query()->where('code', strtoupper(trim($discountCode)))->first();

            if ($discount === null || ! $discount->isUsable()) {
                throw ValidationException::withMessages(['discount' => 'This discount code is not valid.']);
            }
        }

        $subtotal = array_sum(array_column($priced, 'total'));

        return new Quote(
            currency: $currency,
            lines: $priced,
            delivery: $delivery,
            discount: $discount,
            subtotal: $subtotal,
            discountAmount: $discount ? (int) round($subtotal * $discount->percent / 100) : 0,
            shipping: $delivery ? $this->cents((float) $delivery->rate_zar * $rate) : 0,
        );
    }

    private function cents(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
