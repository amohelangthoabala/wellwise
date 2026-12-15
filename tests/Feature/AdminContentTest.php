<?php

use App\Enums\ContentStatus;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]));
});

function article(array $overrides = []): array
{
    return [
        'title' => 'Your first period',
        'body' => 'What to expect.',
        'category' => 'Periods',
        'status' => 'draft',
        ...$overrides,
    ];
}

it('is for the owner only', function () {
    foreach ([UserRole::Orders, UserRole::Events] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get('/admin/posts')->assertForbidden();
        $this->get('/admin/pages')->assertForbidden();
        $this->get('/admin/reviews')->assertForbidden();
    }
});

it('saves a draft article with a web address made from its title', function () {
    $this->post('/admin/posts', article())->assertSessionHasNoErrors();

    $post = Post::query()->sole();
    expect($post->slug)->toBe('your-first-period')
        ->and($post->status)->toBe(ContentStatus::Draft)
        ->and($post->published_at)->toBeNull();

    $this->get('/learn/your-first-period')->assertNotFound();
});

it('publishes an article only once it has been medically reviewed', function () {
    $this->post('/admin/posts', article(['status' => 'published']))
        ->assertSessionHasErrors(['author', 'reviewed_at', 'references']);

    $this->post('/admin/posts', article([
        'status' => 'published',
        'author' => 'Dr Mpho',
        'reviewed_at' => '2026-12-01',
        'references' => 'WHO, 2024',
        'image' => UploadedFile::fake()->image('cover.jpg'),
    ]))->assertSessionHasNoErrors();

    $post = Post::query()->sole();
    expect($post->published_at)->not->toBeNull()
        ->and($post->image)->toStartWith('/storage/posts/');
    Storage::disk('public')->assertExists(substr((string) $post->image, strlen('/storage/')));

    $this->get('/learn/your-first-period')->assertOk();
});

it('schedules an article for a later time in Lesotho', function () {
    $this->post('/admin/posts', article([
        'status' => 'published', 'author' => 'A', 'reviewed_at' => '2026-12-01', 'references' => 'R',
        'published_at' => '2027-01-01T09:00',
    ]));

    $post = Post::query()->sole();
    expect($post->published_at?->toDateTimeString())->toBe('2027-01-01 07:00:00');
    $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('posts.data.0.status', 'scheduled'));
    $this->get('/learn/your-first-period')->assertNotFound();

    Carbon::setTestNow('2027-01-01 07:00:01');
    $this->get('/learn/your-first-period')->assertOk();
});

it('replaces and removes an article picture, and keeps the first publish time', function () {
    $post = Post::query()->create([...article(), 'slug' => 'a', 'status' => 'published', 'author' => 'A', 'reviewed_at' => '2026-12-01',
        'references' => 'R', 'published_at' => now()->subWeek(), 'image' => '/storage/posts/old.jpg']);
    Storage::disk('public')->put('posts/old.jpg', 'x');
    $first = $post->published_at?->toDateTimeString();

    $this->post("/admin/posts/{$post->id}", [...article(), '_method' => 'put', 'slug' => 'a', 'status' => 'published', 'author' => 'A',
        'reviewed_at' => '2026-12-01', 'references' => 'R', 'image' => UploadedFile::fake()->image('new.jpg')])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing('posts/old.jpg');
    expect($post->refresh()->published_at?->toDateTimeString())->toBe($first);

    $this->post("/admin/posts/{$post->id}", [...article(), '_method' => 'put', 'slug' => 'a', 'remove_image' => '1']);
    expect($post->refresh()->image)->toBeNull();

    $this->delete("/admin/posts/{$post->id}")->assertRedirect('/admin/posts');
    expect(Post::query()->count())->toBe(0);
});

it('publishes page wording that replaces the built-in text', function () {
    $this->get('/admin/pages')->assertInertia(fn (Assert $page) => $page
        ->component('admin/content/pages')
        ->where('pages.0.slug', 'home')
        ->where('pages.0.state', 'default'));

    $this->put('/admin/pages/about', ['body' => '', 'status' => 'published'])->assertSessionHasErrors('body');

    $this->put('/admin/pages/about', ['body' => 'Draft words', 'status' => 'draft'])->assertSessionHasNoErrors();
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('intro', null));

    $this->put('/admin/pages/about', ['body' => ' WellWise began in Maseru. ', 'status' => 'published']);
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('intro', 'WellWise began in Maseru.'));

    $this->put('/admin/pages/privacy', ['body' => 'Reviewed policy.', 'status' => 'published']);
    $this->get('/privacy')->assertInertia(fn (Assert $page) => $page->where('body', 'Reviewed policy.'));
    expect(Page::query()->where('slug', 'privacy')->value('title'))->toBe('Privacy policy');

    $this->get('/admin/pages/not-a-page')->assertNotFound();
});

it('adds a review and shows it only with the reader’s permission', function () {
    $product = Product::query()->where('slug', 'paperback')->sole();

    $this->post('/admin/reviews', ['product_id' => $product->id, 'rating' => 5, 'body' => 'So helpful.', 'display_name' => 'Mother of two', 'status' => 'approved'])
        ->assertSessionHasErrors('permission');

    $this->post('/admin/reviews', ['product_id' => $product->id, 'rating' => 5, 'body' => 'So helpful.', 'display_name' => 'Mother of two', 'status' => 'pending']);
    $review = Review::query()->sole();
    expect($review->customer_id)->toBeNull()->and($review->permission_at)->toBeNull();

    $this->post("/admin/reviews/{$review->id}/decision", ['status' => 'approved'])->assertSessionHasErrors('review');

    $this->put("/admin/reviews/{$review->id}", ['product_id' => $product->id, 'rating' => 5, 'body' => 'So helpful.', 'display_name' => 'Mother of two', 'permission' => '1', 'status' => 'pending']);
    $this->post("/admin/reviews/{$review->id}/decision", ['status' => 'approved'])->assertSessionHasNoErrors();
    expect($review->refresh()->status)->toBe(ReviewStatus::Approved);

    $this->get('/shop/paperback')->assertInertia(fn (Assert $page) => $page
        ->where('product.reviews', [['body' => 'So helpful.', 'display_name' => 'Mother of two']]));

    $this->post("/admin/reviews/{$review->id}/decision", ['status' => 'rejected']);
    $this->get('/shop/paperback')->assertInertia(fn (Assert $page) => $page->where('product.reviews', []));
});

it('lists reviews waiting for a decision', function () {
    $product = Product::query()->firstOrFail();
    Review::query()->create(['product_id' => $product->id, 'rating' => 4, 'body' => 'Waiting one']);
    Review::query()->create(['product_id' => $product->id, 'rating' => 5, 'body' => 'Shown one', 'status' => 'approved', 'permission_at' => now()]);

    $this->get('/admin/reviews')->assertInertia(fn (Assert $page) => $page
        ->component('admin/content/reviews')
        ->has('reviews.data', 1)
        ->where('reviews.data.0.body', 'Waiting one')
        ->where('views.0.count', 1));

    $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page->where('pendingReviews', 1));
});
