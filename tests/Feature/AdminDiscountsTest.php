<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]));
});

function orderWith(DiscountCode $code, OrderStatus $status = OrderStatus::Paid, string $number = 'WW-DISC01'): Order
{
    return Order::query()->create([
        'number' => $number,
        'customer_id' => Customer::query()->create(['email' => "{$number}@example.com", 'name' => 'Lerato'])->id,
        'status' => $status,
        'country' => 'South Africa',
        'currency' => 'ZAR',
        'exchange_rate' => 1,
        'subtotal' => 200,
        'discount_code_id' => $code->id,
        'discount_amount' => 20,
        'total' => 180,
    ]);
}

it('is for order staff and the owner', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Events]));
    $this->get('/admin/discounts')->assertForbidden();
    $this->post('/admin/discounts', ['code' => 'X', 'percent' => 10])->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]));
    $this->get('/admin/discounts')->assertOk();
});

it('creates a code with whole days in Maseru time', function () {
    $this->post('/admin/discounts', [
        'code' => ' launch-20 ',
        'percent' => 20,
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-01-31',
        'max_uses' => 50,
        'is_active' => '1',
    ])->assertSessionHasNoErrors();

    $code = DiscountCode::query()->sole();

    expect($code->code)->toBe('LAUNCH-20')
        ->and($code->starts_at?->toDateTimeString())->toBe('2026-12-31 22:00:00')
        ->and($code->expires_at?->toDateTimeString())->toBe('2027-01-31 22:00:00')
        ->and($code->max_uses)->toBe(50);

    $this->get("/admin/discounts/{$code->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->component('admin/discounts/edit')
        ->where('code.starts_on', '2027-01-01')
        ->where('code.ends_on', '2027-01-31')
        ->where('code.state', 'scheduled'));
});

it('works through the whole last day', function () {
    $code = DiscountCode::query()->create(['code' => 'DAY', 'percent' => 10,
        'expires_at' => Carbon::parse('2027-02-01', DiscountCode::TIMEZONE)->utc()]);

    Carbon::setTestNow(Carbon::parse('2027-01-31 23:59', DiscountCode::TIMEZONE));
    expect($code->isUsable())->toBeTrue();

    Carbon::setTestNow(Carbon::parse('2027-02-01 00:00', DiscountCode::TIMEZONE));
    expect($code->isUsable())->toBeFalse()->and($code->state())->toBe('ended');
});

it('validates codes', function () {
    DiscountCode::query()->create(['code' => 'TAKEN', 'percent' => 10]);

    $this->post('/admin/discounts', ['code' => 'two words', 'percent' => 0, 'starts_on' => '2027-02-01', 'ends_on' => '2027-01-01', 'max_uses' => 0])
        ->assertSessionHasErrors(['code', 'percent', 'ends_on', 'max_uses']);
    $this->post('/admin/discounts', ['code' => 'taken', 'percent' => 101])
        ->assertSessionHasErrors(['code', 'percent']);

    expect(DiscountCode::query()->count())->toBe(1);
});

it('lists codes by state', function () {
    DiscountCode::query()->create(['code' => 'LIVE', 'percent' => 10]);
    DiscountCode::query()->create(['code' => 'SOON', 'percent' => 10, 'starts_at' => now()->addDay()]);
    DiscountCode::query()->create(['code' => 'OVER', 'percent' => 10, 'expires_at' => now()->subDay()]);
    DiscountCode::query()->create(['code' => 'GONE', 'percent' => 10, 'max_uses' => 2, 'used_count' => 2]);
    DiscountCode::query()->create(['code' => 'PAUSED', 'percent' => 10, 'is_active' => false]);

    foreach (['live' => 'LIVE', 'scheduled' => 'SOON', 'ended' => 'OVER', 'used_up' => 'GONE', 'off' => 'PAUSED'] as $state => $name) {
        $this->get("/admin/discounts?state={$state}")->assertInertia(fn (Assert $page) => $page
            ->has('codes.data', 1)
            ->where('codes.data.0.code', $name)
            ->where('codes.data.0.state', $state));
    }

    $this->get('/admin/discounts?search=pau')->assertInertia(fn (Assert $page) => $page
        ->has('codes.data', 1)->where('codes.data.0.code', 'PAUSED'));
});

it('shows what a code has given', function () {
    $code = DiscountCode::query()->create(['code' => 'TEN', 'percent' => 10, 'used_count' => 2]);
    orderWith($code);
    orderWith($code, OrderStatus::AwaitingPayment, 'WW-DISC02');

    $this->get('/admin/discounts')->assertInertia(fn (Assert $page) => $page
        ->where('codes.data.0.used', 2)
        ->where('codes.data.0.paid', 1));

    $this->get("/admin/discounts/{$code->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->has('orders', 2)
        ->where('ordersTotal', 2)
        ->where('code.locked', true)
        ->where('given.0', ['currency' => 'ZAR', 'amount' => 20, 'orders' => 1]));
});

it('keeps the name of a used code and will not delete it', function () {
    $code = DiscountCode::query()->create(['code' => 'TEN', 'percent' => 10]);
    orderWith($code);

    $this->put("/admin/discounts/{$code->id}", ['code' => 'TWENTY', 'percent' => 20, 'is_active' => '1'])
        ->assertSessionHasErrors('code');

    $this->put("/admin/discounts/{$code->id}", ['code' => 'ten', 'percent' => 15, 'max_uses' => 5, 'is_active' => '0'])
        ->assertSessionHasNoErrors();
    expect($code->refresh()->percent)->toBe(15)->and($code->is_active)->toBeFalse();

    $this->delete("/admin/discounts/{$code->id}")->assertSessionHasErrors('discount');
    expect(DiscountCode::query()->count())->toBe(1);
});

it('renames and deletes an unused code', function () {
    $code = DiscountCode::query()->create(['code' => 'OLD', 'percent' => 10]);

    $this->put("/admin/discounts/{$code->id}", ['code' => 'new', 'percent' => 10, 'is_active' => '1'])
        ->assertSessionHasNoErrors();
    expect($code->refresh()->code)->toBe('NEW');

    $this->delete("/admin/discounts/{$code->id}")->assertRedirect('/admin/discounts');
    expect(DiscountCode::query()->count())->toBe(0);
});

it('makes checkout refuse a switched-off code', function () {
    $code = DiscountCode::query()->create(['code' => 'TEN', 'percent' => 10]);
    expect($code->isUsable())->toBeTrue();

    $this->put("/admin/discounts/{$code->id}", ['code' => 'TEN', 'percent' => 10, 'is_active' => '0']);
    expect($code->refresh()->isUsable())->toBeFalse();
});
