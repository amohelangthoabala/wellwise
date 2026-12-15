<?php

namespace App\Http\Controllers\Site;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\PriceOrder;
use App\Actions\Site\RecordCustomer;
use App\Enums\ConsentType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\DeliveryMethod;
use App\Models\Setting;
use App\Support\Cart;
use App\Support\Market;
use App\Support\MoPay\OnlinePayments;
use App\Support\PaymentInstructions;
use App\Support\SiteData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Guest checkout: price the bag, then place the order with stock held until payment. */
class CheckoutController extends Controller
{
    /** The checkout's "method" value for paying on MoPay's page straight after placing the order. */
    private const ONLINE = 'mopay';

    public function show(Request $request, Cart $cart, Market $market, PriceOrder $pricing): Response
    {
        $lines = $cart->lines();

        return Inertia::render('site/checkout', [
            'lines' => $lines->map(fn (array $line) => [
                'product' => SiteData::product($line['product']),
                'quantity' => $line['quantity'],
            ])->all(),
            'delivery' => DeliveryMethod::query()->available($market->country())
                ->get(['code', 'label', 'instructions', 'requires_address'])->all(),
            'paymentMethods' => PaymentInstructions::available(),
            'payOnline' => OnlinePayments::enabled(),
            'open' => $this->open($cart),
            // "Calculate total" reloads only this prop, with the chosen delivery and discount.
            'quote' => Inertia::optional(function () use ($request, $lines, $market, $pricing) {
                try {
                    return $pricing->handle($lines, $market->country(), $market->currency(), $request->string('delivery')->toString(), $request->string('discount')->toString())->toArray();
                } catch (ValidationException $e) {
                    return ['error' => collect($e->errors())->flatten()->first()];
                }
            }),
        ]);
    }

    public function store(Request $request, Cart $cart, Market $market, RecordCustomer $customers, PlaceOrder $orders, OnlinePayments $online): HttpResponse
    {
        abort_unless($this->open($cart), 403, 'Orders are not open yet.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'max:32'],
            'delivery' => ['nullable', 'string', 'max:32'],
            'discount' => ['nullable', 'string', 'max:32'],
            'total' => ['required', 'numeric'],
            'ship_address' => ['nullable', 'string', 'max:1400'],
            'ship_city' => ['nullable', 'string', 'max:255'],
            'ship_postal_code' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1400'],
            'method' => ['required', Rule::in([...array_keys(PaymentInstructions::available()), ...(OnlinePayments::enabled() ? [self::ONLINE] : [])])],
            'reference' => ['nullable', 'string', 'max:128'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ]);

        $request->merge(['country' => $market->country()]);
        $customer = $customers->handle(ConsentType::Privacy, 'checkout');

        $order = $orders->handle($customer, $cart->items(), $market, [
            'delivery' => $data['delivery'] ?? null,
            'discount' => $data['discount'] ?? null,
            'total' => (string) $data['total'],
            'ship_name' => $data['name'],
            'ship_phone' => $data['phone'],
            'ship_address' => $data['ship_address'] ?? null,
            'ship_city' => $data['ship_city'] ?? null,
            'ship_postal_code' => $data['ship_postal_code'] ?? null,
            'notes' => $data['notes'] ?? null,
            'method' => $data['method'] === self::ONLINE ? null : PaymentMethod::from($data['method']),
            'reference' => $data['method'] === self::ONLINE ? null : ($data['reference'] ?? null),
            'proof' => $data['method'] === self::ONLINE ? null : $request->file('proof'),
        ]);

        $cart->clear();

        if ($data['method'] === self::ONLINE) {
            try {
                return Inertia::location($online->start($order));
            } catch (ValidationException) {
                // The order is placed and held; its page offers "Pay online" again.
            }
        }

        return redirect()->to($order->publicUrl());
    }

    /** Ordering needs sales switched on, a payment method and only released products. */
    private function open(Cart $cart): bool
    {
        $lines = $cart->lines();

        return Setting::get('sales_open') === true
            && (PaymentInstructions::available() !== [] || OnlinePayments::enabled())
            && $lines->isNotEmpty()
            && $lines->every(fn (array $line) => $line['product']->isReleased());
    }
}
