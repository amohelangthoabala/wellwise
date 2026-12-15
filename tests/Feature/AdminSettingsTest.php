<?php

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]));
});

function readyToSell(): void
{
    Setting::put('payment_instructions', ['eft' => 'Bank details', 'mpesa' => '', 'ecocash' => '']);
    Setting::put('contact_email', 'hello@example.com');
}

it('is for the owner only', function () {
    foreach ([UserRole::Orders, UserRole::Events] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/delivery')->assertForbidden();
    }
});

it('shows what is missing before the shop can open', function () {
    $this->get('/admin/settings')->assertInertia(fn (Assert $page) => $page
        ->component('admin/settings/index')
        ->where('settings.sales_open', false)
        ->where('readiness.0.done', false)
        ->where('readiness.3.done', true));
});

it('will not open sales until payments and contact are set', function () {
    $this->post('/admin/settings/shop', ['sales_open' => '1', 'announcement' => 'Hi', 'headline' => 'H'])
        ->assertSessionHasErrors('sales_open');
    expect(Setting::get('sales_open'))->toBeFalse();

    readyToSell();
    $this->post('/admin/settings/shop', ['sales_open' => '1', 'announcement' => ' Now open ', 'headline' => 'H'])
        ->assertSessionHasNoErrors();

    expect(Setting::get('sales_open'))->toBeTrue()
        ->and(Setting::get('announcement'))->toBe('Now open');
});

it('keeps at least one way to pay while the shop is open', function () {
    readyToSell();
    Setting::put('sales_open', true);

    $this->post('/admin/settings/payments', ['instructions' => ['eft' => ' ', 'mpesa' => '']])
        ->assertSessionHasErrors('instructions');

    $this->post('/admin/settings/payments', ['instructions' => ['eft' => '', 'mpesa' => 'Pay 5800 0000']])
        ->assertSessionHasNoErrors();
    expect(Setting::get('payment_instructions'))->toBe(['eft' => '', 'mpesa' => 'Pay 5800 0000', 'ecocash' => '']);
});

it('validates contact details and order timings', function () {
    $this->post('/admin/settings/contact', ['contact_email' => 'nope', 'whatsapp' => 'call me', 'instagram' => 'instagram.com/x', 'facebook' => 'javascript:alert(1)'])
        ->assertSessionHasErrors(['contact_email', 'whatsapp', 'instagram', 'facebook']);

    $this->post('/admin/settings/contact', ['contact_email' => 'a@example.com', 'whatsapp' => '+266 5800 1234', 'instagram' => 'https://instagram.com/x', 'facebook' => null])
        ->assertSessionHasNoErrors();
    expect(Setting::get('facebook'))->toBe('');

    $this->post('/admin/settings/orders', ['reservation_hours' => 0, 'download_link_hours' => 72, 'download_link_uses' => 3])
        ->assertSessionHasErrors('reservation_hours');
    $this->post('/admin/settings/orders', ['reservation_hours' => '24', 'download_link_hours' => 72, 'download_link_uses' => 5]);
    expect(Setting::get('reservation_hours'))->toBe(24);

    $this->post('/admin/settings/unknown')->assertNotFound();
});

it('uploads, replaces and removes site pictures and documents', function () {
    $this->post('/admin/settings/files', ['key' => 'portrait', 'file' => UploadedFile::fake()->image('a.jpg')]);
    $first = (string) Setting::get('portrait');
    expect($first)->toStartWith('/storage/site/');

    $this->post('/admin/settings/files', ['key' => 'portrait', 'file' => UploadedFile::fake()->image('b.jpg')]);
    Storage::disk('public')->assertMissing(substr($first, 9));

    $this->post('/admin/settings/files', ['key' => 'partnership_document', 'file' => UploadedFile::fake()->image('c.jpg')])
        ->assertSessionHasErrors('file');
    $this->post('/admin/settings/files', ['key' => 'other', 'file' => UploadedFile::fake()->image('c.jpg')])->assertNotFound();

    $this->post('/admin/settings/files', ['key' => 'portrait', 'remove' => 1]);
    expect(Setting::get('portrait'))->toBe('');

    $this->get('/about')->assertOk();
});

it('switches delivery on only with a rate, per country', function () {
    $maseru = DeliveryMethod::query()->where('code', 'maseru')->sole();
    $data = ['label' => 'Maseru collection', 'country' => 'Lesotho', 'rate_zar' => null, 'requires_address' => '0', 'instructions' => 'Office hours', 'is_active' => '1'];

    $this->put("/admin/delivery/{$maseru->id}", $data)->assertSessionHasErrors('rate_zar');
    $this->put("/admin/delivery/{$maseru->id}", [...$data, 'rate_zar' => '0'])->assertSessionHasNoErrors();

    expect(DeliveryMethod::query()->available('Lesotho')->pluck('code')->all())->toBe(['maseru'])
        ->and(DeliveryMethod::query()->available('South Africa')->count())->toBe(0);
});

it('adds delivery methods with a unique code', function () {
    $data = ['label' => 'Maseru collection', 'country' => 'Lesotho', 'rate_zar' => '10', 'requires_address' => '1', 'is_active' => '0'];
    $this->post('/admin/delivery', $data)->assertSessionHasNoErrors();
    $this->post('/admin/delivery', [...$data, 'country' => 'Mars'])->assertSessionHasErrors('country');

    expect(DeliveryMethod::query()->where('code', 'maseru-collection')->exists())->toBeTrue();
    $this->post('/admin/delivery', $data);
    expect(DeliveryMethod::query()->where('code', 'maseru-collection-2')->exists())->toBeTrue();
});

it('deletes only delivery methods no order used', function () {
    $courier = DeliveryMethod::query()->where('code', 'courier')->sole();
    Order::query()->create([
        'number' => 'WW-TEST01',
        'customer_id' => Customer::query()->create(['email' => 'a@example.com'])->id,
        'country' => 'South Africa',
        'currency' => 'ZAR',
        'exchange_rate' => 1,
        'subtotal' => 185,
        'total' => 305,
        'delivery_method_id' => $courier->id,
    ]);
    $this->delete("/admin/delivery/{$courier->id}")->assertSessionHasErrors('delivery');

    $other = DeliveryMethod::query()->where('code', 'other')->sole();
    $this->delete("/admin/delivery/{$other->id}")->assertSessionHasNoErrors();
    expect(DeliveryMethod::query()->whereKey($other->id)->exists())->toBeFalse();
});
