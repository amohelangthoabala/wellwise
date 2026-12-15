<?php

use App\Actions\Orders\MarkOrderPaid;
use App\Enums\EmailStatus;
use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\Orders\OrderExpired;
use App\Mail\Orders\OrderPaid;
use App\Mail\Orders\OrderPlaced;
use App\Mail\Orders\PaymentToVerify;
use App\Models\DeliveryMethod;
use App\Models\DiscountCode;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    Mail::fake();
    Storage::fake('local');

    Setting::put('sales_open', true);
    Setting::put('contact_email', 'staff@example.test');
    Setting::put('payment_instructions', ['eft' => 'Bank details', 'mpesa' => '', 'ecocash' => '']);
    Product::query()->whereIn('slug', ['paperback', 'ebook'])->update(['available_from' => now()->subDay()]);
    DeliveryMethod::query()->where('code', 'courier')->update(['is_active' => true, 'rate_zar' => 100]);
    DiscountCode::query()->create(['code' => 'TEN', 'percent' => 10, 'is_active' => true]);
});

/** @param  array<string, mixed>  $overrides */
function checkout(array $overrides = []): array
{
    return [
        'name' => 'Test Buyer',
        'email' => 'buyer@example.com',
        'phone' => '+27 82 000 0000',
        'delivery' => 'courier',
        'discount' => 'ten',
        'total' => '433.00', // 2 × 185 = 370, less 10% = 333, plus 100 delivery
        'ship_address' => '1 Test Street',
        'ship_city' => 'Johannesburg',
        'method' => 'eft',
        'consent' => '1',
        ...$overrides,
    ];
}

it('quotes the bag with delivery and discount', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    $version = $this->get('/checkout')->viewData('page')['version'];

    $this->get('/checkout?delivery=courier&discount=ten', [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'site/checkout',
        'X-Inertia-Partial-Data' => 'quote',
    ])->assertOk()->assertJsonPath('props.quote', [
        'currency' => 'ZAR', 'symbol' => 'R', 'delivery' => 'courier', 'discount' => 'TEN',
        'subtotal' => 370, 'discountAmount' => 37, 'shipping' => 100, 'total' => 433,
    ]);
});

it('places an order, holds the stock and emails the customer', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);

    $response = $this->post('/checkout', checkout())->assertSessionHasNoErrors();

    $order = Order::query()->with('items', 'customer')->sole();
    $response->assertRedirect($order->publicUrl());

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->total)->toBe('433.00')
        ->and($order->reserved_until?->isFuture())->toBeTrue()
        ->and($order->customer->email)->toBe('buyer@example.com')
        ->and(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(248)
        ->and(DiscountCode::query()->value('used_count'))->toBe(1)
        ->and(EmailLog::query()->sole()->status)->toBe(EmailStatus::Sent);

    Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $mail) => $mail->hasTo('buyer@example.com'));
    $this->get('/cart')->assertInertia(fn ($page) => $page->where('site.cartCount', 0));
});

it('refuses orders while sales are closed', function () {
    Setting::put('sales_open', false);
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 1]);

    $this->post('/checkout', checkout())->assertForbidden();
    expect(Order::query()->count())->toBe(0);
});

it('asks the shopper to check a total that changed', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);

    $this->post('/checkout', checkout(['total' => '400.00']))->assertSessionHasErrors('total');

    expect(Order::query()->count())->toBe(0)
        ->and(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(250);
});

it('never sells more than is in stock', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    Product::query()->where('slug', 'paperback')->update(['stock' => 1]);

    $this->post('/checkout', checkout())->assertSessionHasErrors('cart');
    expect(Order::query()->count())->toBe(0);
});

it('records a payment from the signed order page and tells staff', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    $this->post('/checkout', checkout());
    $order = Order::query()->sole();

    $this->post("/orders/{$order->number}/payment", ['method' => 'eft', 'reference' => 'X'])->assertForbidden();

    $this->post(URL::signedRoute('site.orders.payment', $order), [
        'method' => 'eft',
        'reference' => 'BANK-123',
        'proof' => UploadedFile::fake()->image('proof.png'),
    ])->assertRedirect($order->publicUrl());

    $payment = $order->payments()->sole();
    expect($order->refresh()->status)->toBe(OrderStatus::PaymentSubmitted)
        ->and($payment->reference)->toBe('BANK-123');
    Storage::disk('local')->assertExists((string) $payment->proof_path);
    Mail::assertSent(PaymentToVerify::class, fn ($mail) => $mail->hasTo('staff@example.test'));
});

it('releases stock and the discount when an unpaid order expires', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    $this->post('/checkout', checkout());

    $this->travel(49)->hours();
    $this->artisan('orders:release-expired')->assertSuccessful();

    expect(Order::query()->sole()->status)->toBe(OrderStatus::Expired)
        ->and(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(250)
        ->and(DiscountCode::query()->value('used_count'))->toBe(0);
    Mail::assertSent(OrderExpired::class);
});

it('keeps the hold on orders with a payment waiting to be checked', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    $this->post('/checkout', checkout(['reference' => 'BANK-123']));

    $this->travel(49)->hours();
    $this->artisan('orders:release-expired');

    expect(Order::query()->sole()->status)->toBe(OrderStatus::PaymentSubmitted)
        ->and(Product::query()->where('slug', 'paperback')->value('stock'))->toBe(248);
});

it('adds a paid e-book to the library with a limited download link', function () {
    $ebook = Product::query()->where('slug', 'ebook')->firstOrFail();
    Storage::disk('local')->put('ebooks/book.pdf', '%PDF test');
    $ebook->files()->create(['path' => 'ebooks/book.pdf', 'original_name' => 'My First Period.pdf']);

    $this->post('/cart', ['product' => 'ebook', 'quantity' => 1]);
    $this->post('/checkout', checkout(['delivery' => null, 'discount' => null, 'total' => '150', 'reference' => 'BANK-9']));
    $order = Order::query()->sole();

    app(MarkOrderPaid::class)->handle($order, $order->payments()->sole());

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->fulfilment_status)->toBe(FulfilmentStatus::Delivered)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Verified)
        ->and($order->entitlements()->sole()->product_id)->toBe($ebook->id);

    $link = null;
    Mail::assertSent(OrderPaid::class, function (OrderPaid $mail) use (&$link) {
        $link = array_values($mail->downloads)[0] ?? null;

        return $link !== null;
    });

    foreach (range(1, 3) as $use) {
        $this->get($link)->assertOk()->assertDownload('My First Period.pdf');
    }
    $this->get($link)->assertStatus(410);

    // The same customer cannot buy the same e-book twice.
    $this->post('/cart', ['product' => 'ebook', 'quantity' => 1]);
    $this->post('/checkout', checkout(['delivery' => null, 'discount' => null, 'total' => '150']))
        ->assertSessionHasErrors('cart');
});

it('lets staff confirm a payment from the command line', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2]);
    $this->post('/checkout', checkout());
    $number = Order::query()->value('number');

    $this->artisan('orders:confirm-payment', ['number' => $number])->assertFailed();
    $this->artisan('orders:confirm-payment', ['number' => $number, '--reference' => 'BANK-7'])->assertSuccessful();

    expect(Order::query()->sole()->status)->toBe(OrderStatus::Paid);
});
