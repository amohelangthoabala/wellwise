<?php

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Customer;
use App\Models\DeliveryMethod;
use App\Models\DownloadLink;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Database\Seeders\WellWiseSeeder;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
});

it('links one customer to orders, e-book access and event registrations', function () {
    $customer = Customer::create(['name' => 'Palesa', 'email' => '  Palesa@Example.com ']);
    expect($customer->email)->toBe('palesa@example.com');

    $ebook = Product::where('slug', 'ebook')->firstOrFail();

    $order = Order::create([
        'number' => 'WW-0001',
        'customer_id' => $customer->id,
        'country' => 'Lesotho',
        'currency' => 'LSL',
        'exchange_rate' => 1,
        'subtotal' => 150,
        'total' => 150,
        'reserved_until' => now()->addHours(48),
    ]);
    $order->items()->create([
        'product_id' => $ebook->id,
        'title' => $ebook->title,
        'format' => $ebook->format,
        'is_digital' => true,
        'unit_price' => 150,
        'quantity' => 1,
        'line_total' => 150,
    ]);

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->fresh()->hasPhysicalItems())->toBeFalse();

    // Payments are polymorphic and stored with a short type name.
    $payment = $order->payments()->create([
        'method' => PaymentMethod::Mpesa,
        'reference' => 'WW-0001',
        'amount' => 150,
        'currency' => 'LSL',
    ]);
    expect(Payment::find($payment->id)->payable_type)->toBe('order')
        ->and($payment->payable->is($order))->toBeTrue();

    // Access belongs to the customer; links are short-lived and renewable.
    $entitlement = $customer->entitlements()->create([
        'product_id' => $ebook->id,
        'order_id' => $order->id,
        'granted_at' => now(),
    ]);
    $link = $entitlement->downloadLinks()->create([
        'token_hash' => DownloadLink::hashToken('secret-token'),
        'expires_at' => now()->addHours(72),
    ]);
    expect($link->isUsable())->toBeTrue();

    $entitlement->update(['revoked_at' => now(), 'revoke_reason' => 'Refunded']);
    expect($link->fresh()->isUsable())->toBeFalse();

    // The same person registers for an event; no separate participant identity.
    $event = Event::where('slug', 'fellowship')->firstOrFail();
    $event->update(['status' => EventStatus::Published, 'starts_at' => now()->addMonth(), 'capacity' => 20]);

    $registration = $event->registrations()->create([
        'customer_id' => $customer->id,
        'status' => RegistrationStatus::Approved,
        'payment_status' => RegistrationPaymentStatus::Pending,
        'assistance_amount' => 200,
    ]);

    expect($registration->balanceDue())->toBe(300.0)
        ->and($registration->canSeePrivateDetails())->toBeFalse()
        ->and($event->placesLeft())->toBe(19)
        ->and($customer->eventRegistrations)->toHaveCount(1)
        ->and($customer->orders)->toHaveCount(1);
});

it('only offers delivery methods that are active and priced', function () {
    expect(DeliveryMethod::available('Lesotho')->count())->toBe(0);

    DeliveryMethod::where('code', 'maseru')->update(['is_active' => true, 'rate_zar' => 0]);

    expect(DeliveryMethod::available('Lesotho')->pluck('code')->all())->toBe(['maseru']);
});
