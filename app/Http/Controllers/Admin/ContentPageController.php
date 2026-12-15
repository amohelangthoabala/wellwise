<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\ReviewStatus;
use App\Models\Page;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The editable wording on the website's fixed pages. Each page's layout lives in React;
 * this is the text it shows once published, in place of its built-in wording.
 */
class ContentPageController extends AdminController
{
    /** slug => [name, where the text appears] */
    public const PAGES = [
        'home' => ['Home', 'The "Why WellWise exists" paragraph on the home page.'],
        'about' => ['About', 'The introduction under the About heading.'],
        'girls-club' => ['Girls Club', 'The introduction under the Girls Club heading.'],
        'partnerships' => ['Partnerships', 'The introduction under the Partnerships heading.'],
        'bulk' => ['Bulk orders', 'The introduction under the Bulk orders heading.'],
        'contact' => ['Contact', 'The introduction under the Contact heading.'],
        'privacy' => ['Privacy policy', 'The whole policy.'],
        'terms' => ['Terms and conditions', 'The whole policy.'],
        'delivery' => ['Delivery policy', 'The whole policy.'],
        'returns' => ['Returns policy', 'The whole policy.'],
        'digital' => ['Digital product policy', 'The whole policy.'],
    ];

    public function index(): Response
    {
        $saved = Page::query()->whereIn('slug', array_keys(self::PAGES))->get()->keyBy('slug');

        return Inertia::render('admin/content/pages', [
            'pages' => collect(self::PAGES)->map(function (array $info, string $slug) use ($saved) {
                $page = $saved->get($slug);
                $live = $page?->status === ContentStatus::Published && filled($page->body);

                return [
                    'slug' => $slug,
                    'name' => $info[0],
                    'where' => $info[1],
                    'url' => $slug === 'home' ? '/' : "/{$slug}",
                    'state' => $live ? 'published' : ($page !== null && filled($page->body) ? 'draft' : 'default'),
                    'updated_at' => $page?->updated_at?->toIso8601String(),
                ];
            })->values(),
            'pendingReviews' => Review::query()->where('status', ReviewStatus::Pending)->count(),
        ]);
    }

    public function edit(string $slug): Response
    {
        $page = Page::query()->where('slug', $slug)->first();

        return Inertia::render('admin/content/page', [
            'page' => [
                'slug' => $slug,
                'name' => self::PAGES[$slug][0],
                'where' => self::PAGES[$slug][1],
                'url' => $slug === 'home' ? '/' : "/{$slug}",
                'body' => $page?->body,
                'status' => $page === null ? ContentStatus::Draft->value : $page->status->value,
            ],
        ]);
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:20000', Rule::requiredIf($request->input('status') === ContentStatus::Published->value)],
            'status' => ['required', Rule::enum(ContentStatus::class)],
        ], [
            'body.required' => 'Write the text before publishing it.',
        ]);

        Page::query()->updateOrCreate(['slug' => $slug], [
            'title' => self::PAGES[$slug][0],
            'body' => filled($data['body'] ?? null) ? trim((string) $data['body']) : null,
            'status' => $data['status'],
        ]);

        $this->toast($data['status'] === ContentStatus::Published->value
            ? self::PAGES[$slug][0].' is live on the website.'
            : self::PAGES[$slug][0].' saved as a draft. The website keeps its current wording.');

        return back();
    }
}
