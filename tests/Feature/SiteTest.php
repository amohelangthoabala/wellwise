<?php

use App\Enums\EnquiryType;
use App\Enums\RegistrationStatus;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Event;
use Database\Seeders\WellWiseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed(WellWiseSeeder::class));

it('renders every public page with the site template', function (string $url, string $component) {
    $this->get($url)
        ->assertOk()
        ->assertSee('theme-color', false)
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/', 'site/home'],
    ['/shop', 'site/shop/index'],
    ['/shop/paperback', 'site/shop/show'],
    ['/learn', 'site/learn/index'],
    ['/events', 'site/events/index'],
    ['/about', 'site/about'],
    ['/girls-club', 'site/girls-club'],
    ['/partnerships', 'site/partnerships'],
    ['/bulk', 'site/bulk'],
    ['/contact', 'site/contact'],
    ['/cart', 'site/cart'],
    ['/checkout', 'site/checkout'],
    ['/account', 'site/account'],
    ['/search', 'site/search'],
    ['/privacy', 'site/policy'],
    ['/digital', 'site/policy'],
]);

it('hides draft products and unknown pages', function () {
    $this->get('/shop/journal')->assertNotFound();
    $this->get('/nope')->assertNotFound();
});

it('keeps the bag in the session and caps digital items at one', function () {
    $this->post('/cart', ['product' => 'paperback', 'quantity' => 2])->assertRedirect('/cart');
    $this->post('/cart', ['product' => 'ebook', 'quantity' => 5]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('site.cartCount', 3)
        ->has('lines', 2));

    $this->patch('/cart/paperback', ['quantity' => 4]);
    $this->delete('/cart/ebook');

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('site.cartCount', 4)
        ->has('lines', 1));
});

it('switches the market currency', function () {
    $this->post('/market', ['country' => 'Lesotho']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('site.market.country', 'Lesotho')
        ->where('site.market.currency.code', 'LSL'));
});

it('stores an enquiry against one customer with consent', function () {
    $this->post('/enquiries/contact', [
        'name' => 'Test Parent',
        'email' => ' Test.Parent@Example.com ',
        'message' => 'Hello',
        'consent' => '1',
    ])->assertSessionHas('status');

    $this->post('/enquiries/bulk', [
        'name' => 'Test Parent',
        'email' => 'test.parent@example.com',
        'organisation' => 'School',
        'position' => 'Principal',
        'phone' => '+266 5000 0000',
        'quantity' => 40,
        'country' => 'Lesotho',
        'beneficiaries' => 'Grade 7 girls',
        'date' => now()->addMonth()->toDateString(),
        'consent' => '1',
    ])->assertSessionHasNoErrors();

    expect(Customer::query()->count())->toBe(1)
        ->and(Enquiry::query()->orderBy('id')->pluck('type')->all())->toEqual([EnquiryType::Contact, EnquiryType::Bulk])
        ->and(Customer::query()->first()?->consents()->count())->toBe(1);
});

it('requires privacy consent', function () {
    $this->post('/enquiries/contact', ['name' => 'A', 'email' => 'a@example.com'])
        ->assertSessionHasErrors('consent');
});

it('waitlists applications once an event is full', function () {
    $event = Event::query()->where('slug', 'fellowship')->firstOrFail();
    $event->update(['status' => 'published', 'capacity' => 1, 'starts_at' => now()->addMonth()]);

    foreach (['one@example.com', 'two@example.com'] as $email) {
        $this->post('/events/fellowship/apply', [
            'name' => 'Participant',
            'email' => $email,
            'age' => 19,
            'assistance' => 'none',
            'guardian' => '1',
            'consent' => '1',
        ])->assertSessionHasNoErrors();
    }

    expect($event->registrations()->orderBy('id')->pluck('status')->all())
        ->toEqual([RegistrationStatus::Applied, RegistrationStatus::Waitlisted]);
});
