<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentSessionStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\Orders\OrderPaid;
use App\Mail\Orders\PaymentToVerify;
use App\Models\Customer;
use App\Models\DeliveryMethod;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Models\PaymentSession;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    Mail::fake();
    config(['services.mopay.key' => 'mp_test_key', 'services.mopay.webhook_token' => 'hook-secret', 'services.mopay.url' => 'https://mopay.co.ls']);

    Setting::put('sales_open', true);
    Setting::put('contact_email', 'staff@example.test');
    Setting::put('payment_instructions', ['eft' => 'Bank details', 'mpesa' => '', 'ecocash' => '']);
    Product::query()->where('slug', 'paperback')->update(['available_from' => now()->subDay()]);
    DeliveryMethod::query()->where('code', 'courier')->update(['is_active' => true, 'rate_zar' => 100]);
});

/** 2 × paperback by courier: 370 + 100. */
function mopayOrder(string $method = 'eft'): Order
{
    test()->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    test()->post('/checkout', [
        'name' => 'Buyer', 'email' => 'buyer@example.com', 'phone' => '+266 5000 0000',
        'delivery' => 'courier', 'total' => '470', 'ship_address' => '1 Test Street',
        'method' => $method, 'consent' => '1',
    ])->assertSessionHasNoErrors();

    return Order::query()->latest('id')->firstOrFail();
}

/**
 * Fakes MoPay: creating a session, and its status when read back.
 *
 * @param  array<string, mixed>  $session
 */
function fakeMoPay(array $session = []): void
{
    // Read when MoPay is called, so a test can change the outcome part-way through.
    config(['testing.mopay_session' => $session]);

    Http::fake([
        'mopay.co.ls/api/external/payment' => fn (HttpRequest $request) => Http::response([
            'success' => true,
            'sessionId' => 'MOP_1_'.$request['reference'],
            'paymentUrl' => 'https://mopay.co.ls/pay/MOP_1_'.$request['reference'],
            'reference' => $request['reference'],
            'amount' => $request['amount'],
        ]),
        'mopay.co.ls/api/external/session/v1/*' => function () {
            $stored = PaymentSession::query()->latest('id')->firstOrFail();

            return Http::response(['success' => true, 'session' => [
                'sessionId' => $stored->session_id,
                'amount' => $stored->amount,
                'reference' => $stored->reference,
                'status' => 'COMPLETED',
                'transactionStatus' => 'success',
                'selectedPaymentMethod' => 'mpesa',
                'transactionId' => 'TXN123',
                ...config('testing.mopay_session', []),
            ]]);
        },
    ]);
}

function payOnline(Order $order)
{
    return test()->post(URL::signedRoute('site.orders.pay', $order));
}

it('sends the customer to MoPay with the order’s amount and a letters-only reference', function () {
    fakeMoPay();
    $order = mopayOrder();

    payOnline($order)->assertRedirect();

    $session = PaymentSession::query()->sole();
    expect($session->reference)->toMatch('/^[A-Z0-9]+$/')
        ->and((float) $session->amount)->toBe(470.0)
        ->and($session->session_id)->toBe("MOP_1_{$session->reference}");

    Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://mopay.co.ls/api/external/payment'
        && $r->hasHeader('Authorization', 'Bearer mp_test_key')
        && $r['amount'] === '470.00'
        && $r['redirectUrl'] === route('site.payments.return', $session->token)
        && $r['customerEmail'] === 'buyer@example.com');
});

it('goes straight to MoPay when the customer chooses to pay online at checkout', function () {
    fakeMoPay();

    test()->post('/cart', ['product' => 'paperback', 'quantity' => 1]);
    $this->post('/checkout', [
        'name' => 'Buyer', 'email' => 'buyer@example.com', 'phone' => '+266 5000 0000',
        'delivery' => 'courier', 'total' => '285', 'ship_address' => '1 Test Street',
        'method' => 'mopay', 'consent' => '1',
    ])->assertSessionHasNoErrors()->assertRedirectContains('https://mopay.co.ls/pay/');

    expect(Order::query()->sole()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(Order::query()->sole()->payments()->count())->toBe(0);
});

it('marks the order paid once MoPay’s server confirms it, only once', function () {
    fakeMoPay();
    $order = mopayOrder();
    payOnline($order);
    $session = PaymentSession::query()->sole();

    $this->get("/payments/{$session->token}/return?status=success")->assertRedirect($order->publicUrl());
    $this->get("/payments/{$session->token}/return?status=success");

    $order->refresh();
    $payment = $order->payments()->sole();

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->method)->toBe(PaymentMethod::Mpesa)
        ->and($payment->reference)->toBe('TXN123')
        ->and($session->fresh()->payment_id)->toBe($payment->id);

    Mail::assertSent(OrderPaid::class, 1);
});

it('does not trust the return link when MoPay says the payment did not complete', function () {
    fakeMoPay(['status' => 'CANCELLED', 'transactionStatus' => 'cancelled', 'transactionId' => null]);
    $order = mopayOrder();
    payOnline($order);
    $session = PaymentSession::query()->sole();

    // A customer editing the URL to say "success" changes nothing.
    $this->get("/payments/{$session->token}/return?status=success&amount=470.00");

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($session->fresh()->status)->toBe(PaymentSessionStatus::Cancelled)
        ->and($order->payments()->count())->toBe(0);
});

it('refuses a completed payment for a different amount', function () {
    fakeMoPay(['amount' => '1.00']);
    $order = mopayOrder();
    payOnline($order);
    $session = PaymentSession::query()->sole();

    $this->get("/payments/{$session->token}/return");

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($session->fresh()->error)->toContain('different amount');
});

it('records the payment from MoPay’s webhook, checked against MoPay', function () {
    fakeMoPay();
    $order = mopayOrder();
    payOnline($order);
    $session = PaymentSession::query()->sole();
    $payload = ['id' => 'evt_1', 'type' => 'payment.succeeded', 'data' => ['payment' => ['sessionId' => $session->session_id, 'reference' => $session->reference, 'amount' => '470.00']]];

    $this->postJson('/webhooks/mopay', $payload, ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment);

    $this->postJson('/webhooks/mopay', ['type' => 'webhook.test'], ['Authorization' => 'Bearer hook-secret'])->assertOk();
    $this->postJson('/webhooks/mopay', $payload, ['Authorization' => 'Bearer hook-secret'])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('keeps a payment for a cancelled order on record for staff', function () {
    fakeMoPay();
    $order = mopayOrder();
    payOnline($order);
    $order->update(['status' => OrderStatus::Cancelled]);
    $session = PaymentSession::query()->sole();

    $this->get("/payments/{$session->token}/return");

    $payment = $order->payments()->sole();
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($payment->status)->toBe(PaymentStatus::Submitted)
        ->and($payment->notes)->toContain('Not applied automatically');
    Mail::assertSent(PaymentToVerify::class);
});

it('shows the order page as waiting while MoPay is processing, then paid', function () {
    fakeMoPay(['status' => 'PROCESSING', 'transactionStatus' => null]);
    $order = mopayOrder();
    payOnline($order);

    $this->get($order->publicUrl())->assertInertia(fn (Assert $page) => $page
        ->component('site/order')
        ->where('onlinePending', true)
        ->whereNot('payOnlineUrl', null));

    config(['testing.mopay_session' => []]);
    $this->travel(5)->seconds();

    $this->get($order->publicUrl())->assertInertia(fn (Assert $page) => $page
        ->where('onlinePending', false)
        ->where('order.status', 'paid'));
});

it('lets approved participants pay their event fee online', function () {
    fakeMoPay();
    $event = Event::query()->firstOrFail();
    $event->update(['fee_zar' => 250]);
    $registration = EventRegistration::query()->create([
        'event_id' => $event->id,
        'customer_id' => Customer::query()->create(['email' => 'girl@example.com', 'name' => 'Palesa'])->id,
        'status' => RegistrationStatus::Approved,
        'payment_status' => RegistrationPaymentStatus::Pending,
    ]);

    $this->get($registration->onlinePaymentUrl())->assertRedirectContains('https://mopay.co.ls/pay/');
    $session = PaymentSession::query()->sole();

    expect((float) $session->amount)->toBe(250.0)
        ->and($session->reference)->toStartWith("EV{$registration->id}P");

    $this->get("/payments/{$session->token}/return")->assertInertia(fn (Assert $page) => $page
        ->component('site/payment-result')
        ->where('outcome', 'paid'));

    expect($registration->fresh()->payment_status)->toBe(RegistrationPaymentStatus::Paid);
});

it('is off without a MoPay key', function () {
    config(['services.mopay.key' => null]);
    $order = mopayOrder();

    payOnline($order)->assertNotFound();
    $this->get($order->publicUrl())->assertInertia(fn (Assert $page) => $page->where('payOnlineUrl', null));
    $this->get('/checkout')->assertInertia(fn (Assert $page) => $page->where('payOnline', false));
});

it('reports sales by book and by how they were paid, with a CSV for reconciling', function () {
    fakeMoPay();
    $online = mopayOrder();
    payOnline($online);
    $this->get('/payments/'.PaymentSession::query()->sole()->token.'/return');

    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]));

    $this->get('/admin/reports/sales')->assertInertia(fn (Assert $page) => $page
        ->component('admin/reports/sales')
        ->where('orders.0.orders', 1)
        ->where('orders.0.total', 470)
        ->where('products.0.units', 2)
        ->where('collected.0.channel', 'MoPay (online)')
        ->where('collected.0.amount', 470));

    $csv = $this->get('/admin/reports/sales.csv')->assertOk()->streamedContent();
    expect($csv)->toContain('MoPay (online)')->toContain('TXN123')->toContain($online->number);

    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]));
    $this->get('/admin/reports/sales')->assertForbidden();
});

it('confirms a payment from the scheduler when the customer never came back', function () {
    fakeMoPay(['status' => 'PROCESSING', 'transactionStatus' => null]);
    $order = mopayOrder();
    payOnline($order);

    $this->artisan('payments:check-pending')->assertSuccessful();
    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment);

    config(['testing.mopay_session' => []]);
    $this->travel(2)->minutes();
    $this->artisan('payments:check-pending')->expectsOutputToContain('Confirmed 1')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('asks MoPay before expiring an unpaid order', function () {
    fakeMoPay(['status' => 'PROCESSING', 'transactionStatus' => null]);
    $order = mopayOrder();
    payOnline($order);
    $this->artisan('payments:check-pending');

    config(['testing.mopay_session' => []]);
    $this->travel(3)->days();
    $order->update(['reserved_until' => now()->subMinute()]);
    PaymentSession::query()->update(['created_at' => now()->subHour()]);

    $this->artisan('orders:release-expired')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('still expires an order whose online payment never went through', function () {
    fakeMoPay(['status' => 'EXPIRED', 'transactionStatus' => null]);
    $order = mopayOrder();
    payOnline($order);
    $order->update(['reserved_until' => now()->subMinute()]);

    $this->artisan('orders:release-expired')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Expired)
        ->and(PaymentSession::query()->sole()->status)->toBe(PaymentSessionStatus::Expired);
});
