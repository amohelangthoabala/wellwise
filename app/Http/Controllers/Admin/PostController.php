<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\ReviewStatus;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Post;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Articles on the Learn pages. */
class PostController extends AdminController
{
    public function index(Request $request): Response
    {
        $query = Post::query();
        $table = $this->sortTable($request, $query, ['title', 'published_at', 'updated_at'], 'updated_at');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('title', 'like', "%{$table['search']}%")
            ->orWhere('slug', 'like', "%{$table['search']}%")
            ->orWhere('author', 'like', "%{$table['search']}%")));
        $query->when(ContentStatus::tryFrom((string) $request->query('status')), fn (Builder $q, ContentStatus $s) => $q->where('status', $s));
        $query->when($request->filled('category'), fn (Builder $q) => $q->where('category', $request->query('category')));

        return Inertia::render('admin/content/posts', [
            'posts' => $query->paginate(25)->withQueryString()->through(fn (Post $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'author' => $post->author,
                'status' => $this->state($post),
                'statusLabel' => match ($this->state($post)) {
                    'scheduled' => 'Scheduled',
                    'published' => 'Published',
                    default => 'Draft',
                },
                'published_at' => $post->published_at?->toIso8601String(),
            ]),
            'query' => [...$request->only('status', 'category'), ...$table],
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $s) => ['value' => $s->value, 'label' => $s->label()])->all(),
            'categories' => $this->categories(),
            'pendingReviews' => Review::query()->where('status', ReviewStatus::Pending)->count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/post-create', ['categories' => $this->categories()]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = Post::query()->create($this->values($request, null));
        $this->toast($post->status === ContentStatus::Published ? "{$post->title} published." : "{$post->title} saved as a draft.");

        return to_route('admin.posts.edit', $post);
    }

    public function edit(Post $post): Response
    {
        return Inertia::render('admin/content/post-edit', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
                'author' => $post->author,
                'reviewed_by' => $post->reviewed_by,
                'reviewed_at' => $post->reviewed_at?->toDateString(),
                'references' => $post->references,
                'image' => $post->image,
                'status' => $post->status->value,
                'published_at' => $post->published_at?->timezone(PostRequest::TIMEZONE)->format('Y-m-d\TH:i'),
                'state' => $this->state($post),
            ],
            'categories' => $this->categories(),
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $post->update($this->values($request, $post));
        $this->toast("{$post->title} saved.");

        return to_route('admin.posts.edit', $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->deleteImage($post->image);
        $post->delete();
        $this->toast("{$post->title} deleted.");

        return to_route('admin.posts.index');
    }

    /** @return array<string, mixed> */
    private function values(PostRequest $request, ?Post $post): array
    {
        $data = $request->safe()->except(['image', 'remove_image', 'published_at']);
        $published = $data['status'] === ContentStatus::Published->value;

        // A post published without a time goes live now; an earlier publish time is kept.
        $data['published_at'] = $request->filled('published_at')
            ? Carbon::parse($request->string('published_at')->toString(), PostRequest::TIMEZONE)->utc()
            : ($published ? ($post->published_at ?? now()) : null);

        $image = $post?->image;

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            $this->deleteImage($image);
            $image = $request->file('image') ? '/storage/'.$request->file('image')->store('posts', 'public') : null;
        }

        return [...$data, 'image' => $image];
    }

    private function deleteImage(?string $image): void
    {
        if ($image !== null && str_starts_with($image, '/storage/')) {
            Storage::disk('public')->delete(substr($image, strlen('/storage/')));
        }
    }

    /** @return 'draft'|'scheduled'|'published' */
    private function state(Post $post): string
    {
        return match (true) {
            $post->status !== ContentStatus::Published => 'draft',
            $post->published_at === null || $post->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    /** @return list<string> */
    private function categories(): array
    {
        return array_values(array_filter(Post::query()->distinct()->orderBy('category')->pluck('category')->all(), 'is_string'));
    }
}
