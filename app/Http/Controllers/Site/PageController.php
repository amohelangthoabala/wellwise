<?php

namespace App\Http\Controllers\Site;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Page;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Content pages whose layout lives in React. Editable copy, when WellWise publishes
 * a page with the same slug in the admin, is passed through as `intro`.
 */
class PageController extends Controller
{
    public const PAGES = ['about', 'girls-club', 'partnerships', 'bulk', 'contact'];

    public const POLICIES = ['privacy', 'terms', 'delivery', 'returns', 'digital'];

    public function __invoke(string $slug): Response
    {
        return in_array($slug, self::POLICIES, true) ? $this->policy($slug) : $this->show($slug);
    }

    private function show(string $slug): Response
    {
        return Inertia::render('site/'.$slug, [
            'intro' => $this->publishedBody($slug),
            'fellowshipFee' => $slug === 'girls-club'
                ? (float) (Event::query()->where('slug', 'fellowship')->value('fee_zar') ?? 500)
                : null,
        ]);
    }

    private function policy(string $slug): Response
    {
        return Inertia::render('site/policy', [
            'slug' => $slug,
            'body' => $this->publishedBody($slug),
        ]);
    }

    private function publishedBody(string $slug): ?string
    {
        return Page::query()->where('slug', $slug)->where('status', ContentStatus::Published)->value('body');
    }
}
