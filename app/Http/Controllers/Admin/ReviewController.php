<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reader reviews shown on product pages. Staff add the ones that reach them by
 * email or WhatsApp; a review goes on the website only with the reader's permission.
 */
class ReviewController extends AdminController
{
    public function index(Request $request): Response
    {
        $view = in_array($request->query('view'), ['pending', 'approved', 'rejected', 'all'], true) ? (string) $request->query('view') : 'pending';
        $query = Review::query()->with('product', 'customer');
        $table = $this->sortTable($request, $query, ['created_at', 'rating'], 'created_at');

        $query->when($view !== 'all', fn (Builder $q) => $q->where('status', $view));
        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('body', 'like', "%{$table['search']}%")
            ->orWhere('display_name', 'like', "%{$table['search']}%")));
        $query->when($request->filled('product'), fn (Builder $q) => $q->where('product_id', $request->integer('product')));

        return Inertia::render('admin/content/reviews', [
            'reviews' => $query->paginate(25)->withQueryString()->through(fn (Review $review) => [
                'id' => $review->id,
                'product' => $review->product->title,
                'name' => $review->display_name,
                'from' => $review->customer?->email,
                'rating' => $review->rating,
                'body' => $review->body,
                'permission' => $review->permission_at !== null,
                'status' => $review->status->value,
                'statusLabel' => $review->status->label(),
                'at' => $review->created_at?->toIso8601String(),
            ]),
            'query' => [...$request->only('view', 'product'), ...$table, 'view' => $view],
            'views' => collect(['pending' => 'Waiting', 'approved' => 'On the website', 'rejected' => 'Not shown', 'all' => 'All'])
                ->map(fn (string $label, string $key) => [
                    'value' => $key,
                    'label' => $label,
                    'count' => $key === 'pending' ? Review::query()->where('status', ReviewStatus::Pending)->count() : null,
                ])->values(),
            'products' => $this->products(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/review', ['review' => null, 'products' => $this->products()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $review = Review::query()->create($this->validated($request, null));
        $this->toast($review->status === ReviewStatus::Approved ? 'Review added to the website.' : 'Review saved.');

        return to_route('admin.reviews.index', ['view' => $review->status->value]);
    }

    public function edit(Review $review): Response
    {
        return Inertia::render('admin/content/review', [
            'review' => [
                'id' => $review->id,
                'product_id' => $review->product_id,
                'display_name' => $review->display_name,
                'rating' => $review->rating,
                'body' => $review->body,
                'permission' => $review->permission_at !== null,
                'status' => $review->status->value,
                'from' => $review->customer?->email,
                'order' => $review->order?->number,
            ],
            'products' => $this->products(),
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $review->update($this->validated($request, $review));
        $this->toast('Review saved.');

        return to_route('admin.reviews.index', ['view' => $review->status->value]);
    }

    /** Quick approve or hide from the list. */
    public function decide(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]]);

        if ($data['status'] === ReviewStatus::Approved->value && $review->permission_at === null) {
            return back()->withErrors(['review' => 'The reader has not given permission to show this review. Edit it once they have.']);
        }

        $review->update(['status' => $data['status']]);
        $this->toast($review->status === ReviewStatus::Approved ? 'Review is on the website.' : 'Review hidden from the website.');

        return back();
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();
        $this->toast('Review deleted.');

        return to_route('admin.reviews.index', ['view' => $review->status->value]);
    }

    /** @return array{product_id: int, display_name: ?string, rating: int, body: string, permission_at: ?CarbonInterface, status: string} */
    private function validated(Request $request, ?Review $review): array
    {
        $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'display_name' => ['nullable', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:2000'],
            'permission' => ['boolean'],
            'status' => ['required', Rule::enum(ReviewStatus::class)],
        ]);

        $permission = $request->boolean('permission');
        $status = $request->string('status')->toString();

        if ($status === ReviewStatus::Approved->value && ! $permission) {
            throw ValidationException::withMessages([
                'permission' => 'Only reviews the reader agreed to share can go on the website.',
            ]);
        }

        return [
            'product_id' => $request->integer('product_id'),
            'display_name' => $request->filled('display_name') ? trim($request->string('display_name')->toString()) : null,
            'rating' => $request->integer('rating'),
            'body' => trim($request->string('body')->toString()),
            'permission_at' => $permission ? ($review->permission_at ?? now()) : null,
            'status' => $status,
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private function products(): array
    {
        return array_values(Product::query()->orderBy('sort')->get()
            ->map(fn (Product $p) => ['value' => (string) $p->id, 'label' => trim("{$p->title} • {$p->format}", ' •')])
            ->all());
    }
}
