<?php

namespace App\Actions\Orders;

use App\Enums\PaymentMethod;
use App\Enums\StockReason;
use App\Mail\Orders\OrderPlaced;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Mailer;
use App\Support\Market;
use App\Support\Quote;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns the bag into an order. Stock is taken off the shelf at once and held until
 * the reservation runs out, so a paying customer never loses their copy to someone else.
 */
class PlaceOrder
{
    public function __construct(private PriceOrder $pricing, private SubmitPayment $payments) {}

    /**
     * @param  array<string, int>  $bag  product slug => quantity
     * @param  array{delivery: ?string, discount: ?string, total: string, ship_name: ?string, ship_phone: ?string, ship_address: ?string, ship_city: ?string, ship_postal_code: ?string, notes: ?string, method: ?PaymentMethod, reference: ?string, proof: ?UploadedFile}  $details
     *
     * @throws ValidationException
     */
    public function handle(Customer $customer, array $bag, Market $market, array $details): Order
    {
        $order = DB::transaction(function () use ($customer, $bag, $market, $details) {
            $products = Product::query()->published()->whereIn('slug', array_keys($bag))
                ->orderBy('sort')->lockForUpdate()->get();

            $lines = [];

            foreach ($products as $product) {
                $quantity = $product->is_digital ? 1 : max(1, $bag[$product->slug]);

                if (! $product->isReleased()) {
                    throw ValidationException::withMessages(['cart' => "{$product->title} • {$product->format} is not available yet."]);
                }

                if ($product->is_digital && Entitlement::query()->active()->where('customer_id', $customer->id)->where('product_id', $product->id)->exists()) {
                    throw ValidationException::withMessages(['cart' => "You already own {$product->title} • {$product->format}. Sign in to My account to download it."]);
                }

                if (! $product->is_digital && ($product->stock ?? 0) < $quantity) {
                    throw ValidationException::withMessages(['cart' => "Only {$product->stock} of {$product->title} • {$product->format} left. Please update your bag."]);
                }

                $lines[] = ['product' => $product, 'quantity' => $quantity];
            }

            if (filled($details['discount'])) {
                // Locks the code so two orders cannot both take its last use.
                DiscountCode::query()->where('code', strtoupper(trim($details['discount'])))->lockForUpdate()->first();
            }

            $quote = $this->pricing->handle($lines, $market->country(), $market->currency(), $details['delivery'], $details['discount']);

            if (Quote::decimal($quote->total()) !== number_format((float) $details['total'], 2, '.', '')) {
                throw ValidationException::withMessages(['total' => 'Your total has changed. Please check the new total before placing your order.']);
            }

            $physical = $quote->delivery !== null;

            if ($physical && $quote->delivery->requires_address && blank($details['ship_address'])) {
                throw ValidationException::withMessages(['ship_address' => 'Enter the delivery address.']);
            }

            $order = Order::query()->create([
                'number' => $this->number(),
                'customer_id' => $customer->id,
                'country' => $market->country(),
                'currency' => $quote->currency->code,
                'exchange_rate' => $quote->currency->rate_from_zar,
                'subtotal' => Quote::decimal($quote->subtotal),
                'discount_code_id' => $quote->discount?->id,
                'discount_amount' => Quote::decimal($quote->discountAmount),
                'shipping_amount' => Quote::decimal($quote->shipping),
                'total' => Quote::decimal($quote->total()),
                'delivery_method_id' => $quote->delivery?->id,
                'ship_name' => $physical ? ($details['ship_name'] ?: $customer->name) : null,
                'ship_phone' => $physical ? ($details['ship_phone'] ?: $customer->phone) : null,
                'ship_address' => $physical ? $details['ship_address'] : null,
                'ship_city' => $physical ? $details['ship_city'] : null,
                'ship_postal_code' => $physical ? $details['ship_postal_code'] : null,
                'customer_notes' => $details['notes'],
                'reserved_until' => now()->addHours((int) Setting::get('reservation_hours', 48)),
            ]);

            foreach ($quote->lines as $line) {
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'title' => $product->title,
                    'format' => $product->format,
                    'is_digital' => $product->is_digital,
                    'unit_price' => Quote::decimal($line['unit']),
                    'quantity' => $line['quantity'],
                    'line_total' => Quote::decimal($line['total']),
                ]);

                if (! $product->is_digital) {
                    $product->decrement('stock', $line['quantity']);
                    $order->stockMovements()->create([
                        'product_id' => $product->id,
                        'change' => -$line['quantity'],
                        'reason' => StockReason::Reserve,
                    ]);
                }
            }

            $quote->discount?->increment('used_count');

            Mailer::send($customer->email, new OrderPlaced($order), $order);

            return $order;
        });

        if ($details['method'] !== null && filled($details['reference'])) {
            $this->payments->handle($order, $details['method'], (string) $details['reference'], $details['proof']);
        }

        return $order->refresh();
    }

    /** A short, unambiguous order number such as WW-7K3QX9. */
    private function number(): string
    {
        do {
            $number = 'WW-'.collect(range(1, 6))->map(fn () => Str::of('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')->charAt(random_int(0, 31)))->implode('');
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
