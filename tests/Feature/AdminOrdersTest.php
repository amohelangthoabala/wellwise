<?php

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Mail\Orders\OrderCancelled;
use App\Mail\Orders\OrderOnItsWay;
use App\Mail\Orders\OrderPaid;
use App\Mail\Orders\PaymentRejected;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    Mail::fake();
    Storage::fake('local');

    Setting::put('sales_open', true);
    Setting::put('payment_instructions', ['eft' => 'Bank details', 'mpesa' => '', 'ecocash' => '']);
    Product::query()->where('slug', 'paperback')->update(['available_from' => now()->subDay()]);
    DeliveryMethod::query()->where('code', 'courier')->update(['is_active' => true, 'rate_zar' => 100]);
});

/** Places a 2 × paperback courier order through the shop, optionally with a payment reference. */
function placeOrder(?string $reference = 'BANK-1'): Order
{
    test()->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    test()->post('/checkout', [
        'name' => 'Buyer', 'email' => 'buyer@example.com', 'phone' => '+27 82 000 0000',
        'delivery' => 'courier', 'total' => '470', 'ship_address' => '1 Test Street',
        'method' => 'eft', 'reference' => $reference, 'consent' => '1',
        'proof' => $reference ? UploadedFile::fake()->image('proof.png') : null,
    ])->assertSessionHasNoErrors();

    return Order::query()->latest('id')->firstOrFail();
}

function staff(UserRole $role = UserRole::Orders): User
{
    return User::factory()->create(['role' => $role]);
}

it('keeps the orders area to owners and order staff', function () {
    $this->get('/admin/orders')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/orders')->assertForbidden();
    $this->actingAs(staff(UserRole::Events))->get('/admin/orders')->assertForbidden();
    $this->actingAs(staff(UserRole::Orders))->get('/admin/orders')->assertOk();
    $this->actingAs(staff(UserRole::Owner))->get('/admin/orders')->assertOk();
});

it('lists payments to verify first, with search', function () {
    $submitted = placeOrder();
    $awaiting = placeOrder(null);

    $this->actingAs(staff())->get('/admin/orders')->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/index')
        ->where('query.view', 'to_verify')
        ->has('orders.data', 1)
        ->where('orders.data.0.number', $submitted->number)
        ->where('views.0.count', 1));

    $this->get("/admin/orders?view=all&search={$awaiting->number}")->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)
        ->where('orders.data.0.number', $awaiting->number));
});

it('shows an order with its payments, proof and emails', function () {
    $order = placeOrder();
    $payment = $order->payments()->sole();

    $this->actingAs(staff())->get("/admin/orders/{$order->number}")->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/show')
        ->where('order.payments.0.reference', 'BANK-1')
        ->where('order.payments.0.proofUrl', route('admin.payments.proof', $payment))
        ->has('order.emails', 1));

    $this->get(route('admin.payments.proof', $payment))->assertOk();
});

it('confirms a payment', function () {
    $order = placeOrder();
    $staff = staff();

    $this->actingAs($staff)->post("/admin/payments/{$order->payments()->sole()->id}/confirm")->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->payments()->sole()->verified_by)->toBe($staff->id);
    Mail::assertSent(OrderPaid::class);
});

it('rejects a payment and gives the order a fresh hold', function () {
    $order = placeOrder();
    $this->travel(40)->hours();

    $this->actingAs(staff())->post("/admin/payments/{$order->payments()->sole()->id}/reject", ['reason' => ''])
        ->assertSessionHasErrors('reason');
    $this->post("/admin/payments/{$order->payments()->sole()->id}/reject", ['reason' => 'Not received'])->assertRedirect();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->reserved_until?->diffInHours(now(), true))->toBeGreaterThan(47)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Rejected);
    Mail::assertSent(PaymentRejected::class, fn ($mail) => $mail->reason === 'Not received');
});

it('records a payment the customer did not send in, and marks the order paid', function () {
    $order = placeOrder(null);

    $this->actingAs(staff())->post("/admin/orders/{$order->number}/payments", ['method' => 'eft', 'reference' => 'STATEMENT-9'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Verified);
});

it('moves a paid parcel through fulfilment and emails the customer', function () {
    $order = placeOrder();
    $this->actingAs(staff())->post("/admin/payments/{$order->payments()->sole()->id}/confirm");

    $this->patch("/admin/orders/{$order->number}/fulfilment", ['status' => 'dispatched', 'note' => 'Tracking ABC'])->assertRedirect();
    expect($order->refresh()->fulfilment_status)->toBe(FulfilmentStatus::Dispatched)
        ->and($order->fulfilment_note)->toBe('Tracking ABC');
    Mail::assertSent(OrderOnItsWay::class);

    $this->patch("/admin/orders/{$order->number}/fulfilment", ['status' => 'delivered'])->assertRedirect();
    expect($order->refresh()->fulfilled_at)->not->toBeNull()
        ->and($order->fulfilment_note)->toBe('Tracking ABC');
});

it('cannot fulfil an unpaid order', function () {
    $order = placeOrder();

    $this->actingAs(staff())->patch("/admin/orders/{$order->number}/fulfilment", ['status' => 'dispatched'])
        ->assertSessionHasErrors('order');
});

it('cancels an unpaid order and puts the stock back', function () {
    $order = placeOrder();
    expect(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(248);

    $this->actingAs(staff())->post("/admin/orders/{$order->number}/cancel", ['reason' => 'Customer asked'])->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Rejected)
        ->and(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(250);
    Mail::assertSent(OrderCancelled::class);

    $this->post("/admin/orders/{$order->number}/cancel", ['reason' => 'Again'])->assertSessionHasErrors('order');
});

it('shows staff only what needs attention on the dashboard', function () {
    placeOrder();
    placeOrder(null);

    $this->actingAs(staff())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('orders.toVerify', 1)
        ->where('orders.awaiting', 1));

    $this->actingAs(staff(UserRole::Events))->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('orders', null)
        ->where('auth.can.orders', false));
});

it('creates staff logins from the command line', function () {
    $this->artisan('staff:create', ['email' => 'Kabelo@Example.com', '--role' => 'owner'])
        ->expectsQuestion('Password for the new login', 'a-long-test-password-123')
        ->assertSuccessful();

    $user = User::query()->where('email', 'kabelo@example.com')->sole();
    expect($user->role)->toBe(UserRole::Owner)
        ->and($user->email_verified_at)->not->toBeNull();

    $this->artisan('staff:create', ['email' => 'kabelo@example.com', '--role' => 'orders'])->assertSuccessful();
    expect($user->refresh()->role)->toBe(UserRole::Orders);
});
