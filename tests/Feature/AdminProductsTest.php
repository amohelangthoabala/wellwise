<?php

use App\Enums\ProductStatus;
use App\Enums\StockReason;
use App\Enums\UserRole;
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
    Storage::fake('public');
    Storage::fake('local');
    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]));
});

/** @param  array<string, mixed>  $overrides */
function productData(array $overrides = []): array
{
    return [
        'title' => 'Growing Up Workbook',
        'format' => 'A4 workbook',
        'slug' => 'workbook',
        'category' => 'Books',
        'description' => 'Activities for girls.',
        'faq' => ['Ages 9 to 13.', '  ', 'Printed in Lesotho.'],
        'price_zar' => '99.50',
        'is_digital' => '0',
        'stock' => 40,
        'low_stock_threshold' => 5,
        'available_from' => null,
        'status' => 'draft',
        'sort' => 20,
        ...$overrides,
    ];
}

it('keeps products to owners and order staff', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Events]))->get('/admin/products')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]))->get('/admin/products')->assertOk();
});

it('lists and filters products', function () {
    Product::query()->where('slug', 'paperback')->update(['stock' => 3]);

    $this->get('/admin/products')->assertInertia(fn (Assert $page) => $page
        ->component('admin/products/index')
        ->where('products.total', Product::query()->count()));

    $this->get('/admin/products?stock=low')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.slug', 'paperback'));

    $this->get('/admin/products?status=published&search=e-book')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.slug', 'ebook'));
});

it('creates a printed product with its opening stock recorded', function () {
    $this->post('/admin/products', productData())->assertRedirect();

    $product = Product::query()->where('slug', 'workbook')->sole();
    expect($product->stock)->toBe(40)
        ->and($product->faq)->toBe(['Ages 9 to 13.', 'Printed in Lesotho.'])
        ->and($product->stockMovements()->sole()->reason)->toBe(StockReason::Restock);
});

it('creates an e-book with no stock', function () {
    $this->post('/admin/products', productData(['is_digital' => '1', 'slug' => 'workbook-pdf']))->assertRedirect();

    expect(Product::query()->where('slug', 'workbook-pdf')->sole()->stock)->toBeNull();
});

it('will not publish without a price, or reuse a web address', function () {
    $this->post('/admin/products', productData(['status' => 'published', 'price_zar' => null]))
        ->assertSessionHasErrors(['price_zar' => 'Set a price before publishing.']);

    $this->post('/admin/products', productData(['slug' => 'paperback']))->assertSessionHasErrors('slug');
});

it('updates details but never stock or the product type directly', function () {
    $product = Product::query()->where('slug', 'paperback')->sole();

    $this->put("/admin/products/{$product->id}", productData(['slug' => 'paperback', 'stock' => 999]))
        ->assertSessionHasErrors('stock');

    $data = productData(['slug' => 'paperback', 'is_digital' => '1', 'status' => 'published']);
    unset($data['stock']);
    $this->put("/admin/products/{$product->id}", $data)->assertSessionHasNoErrors();

    $product->refresh();
    expect($product->title)->toBe('Growing Up Workbook')
        ->and($product->is_digital)->toBeFalse()
        ->and($product->stock)->toBe(250);
});

it('records stock received and stock counts', function () {
    $product = Product::query()->where('slug', 'paperback')->sole();

    $this->post("/admin/products/{$product->id}/stock", ['mode' => 'received', 'quantity' => 50])->assertRedirect();
    expect($product->refresh()->stock)->toBe(300);

    $this->post("/admin/products/{$product->id}/stock", ['mode' => 'count', 'quantity' => 297])->assertSessionHasErrors('note');
    $this->post("/admin/products/{$product->id}/stock", ['mode' => 'count', 'quantity' => 297, 'note' => 'Stock take'])->assertRedirect();

    expect($product->refresh()->stock)->toBe(297)
        ->and($product->stockMovements()->latest('id')->first()?->change)->toBe(-3)
        ->and($product->stockMovements()->latest('id')->first()?->user_id)->toBe(auth()->id());
});

it('uploads, reorders and removes photos', function () {
    $product = Product::query()->where('slug', 'journal')->sole();

    $this->post("/admin/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('small.jpg', 100, 100)])
        ->assertSessionHasErrors('image');

    $this->post("/admin/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg', 600, 600), 'alt' => 'Front']);
    $this->post("/admin/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('b.jpg', 600, 600), 'alt' => 'Back']);
    [$front, $back] = $product->images()->get()->all();

    $this->patch("/admin/product-images/{$back->id}", ['move' => 'up']);
    expect($product->images()->pluck('alt')->all())->toBe(['Back', 'Front']);

    $this->delete("/admin/product-images/{$front->id}");
    Storage::disk('public')->assertMissing($front->path);
    expect($product->images()->count())->toBe(1);
});

it('keeps earlier e-book versions but serves the newest', function () {
    $ebook = Product::query()->where('slug', 'ebook')->sole();

    $this->post("/admin/products/{$ebook->id}/files", ['file' => UploadedFile::fake()->create('v1.pdf', 100, 'application/pdf')]);
    $this->post("/admin/products/{$ebook->id}/files", ['file' => UploadedFile::fake()->create('v2.pdf', 100, 'application/pdf')]);

    expect($ebook->files()->count())->toBe(2)
        ->and($ebook->currentFile()->first()?->original_name)->toBe('v2.pdf');

    $paperback = Product::query()->where('slug', 'paperback')->sole();
    $this->post("/admin/products/{$paperback->id}/files", ['file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('file');
});

it('warns about a published e-book with no file', function () {
    $ebook = Product::query()->where('slug', 'ebook')->sole();

    $this->get("/admin/products/{$ebook->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->where('warnings.0', 'This e-book is published but has no file. Customers who pay will not be able to download it.'));
});

it('deletes products that were never sold, and only those', function () {
    $journal = Product::query()->where('slug', 'journal')->sole();
    $this->delete("/admin/products/{$journal->id}")->assertRedirect('/admin/products');
    expect(Product::query()->whereKey($journal->id)->exists())->toBeFalse();

    Mail::fake();
    Setting::put('sales_open', true);
    Setting::put('payment_instructions', ['eft' => 'Bank', 'mpesa' => '', 'ecocash' => '']);
    $paperback = Product::query()->where('slug', 'paperback')->sole();
    $paperback->update(['available_from' => now()->subDay(), 'status' => ProductStatus::Published]);
    DeliveryMethod::query()->where('code', 'courier')->update(['is_active' => true, 'rate_zar' => 100]);
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 1]);
    $this->post('/checkout', ['name' => 'B', 'email' => 'b@example.com', 'phone' => '1', 'delivery' => 'courier', 'total' => '285', 'ship_address' => 'X', 'method' => 'eft', 'consent' => '1']);
    expect(Order::query()->count())->toBe(1);

    $this->delete("/admin/products/{$paperback->id}")->assertSessionHasErrors('product');
    expect(Product::query()->whereKey($paperback->id)->exists())->toBeTrue();
});
