<?php

namespace App\Http\Controllers\Site;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $books = Product::query()->published()->with('images')->where('title', 'My First Period')->orderBy('sort')->get();

        return Inertia::render('site/home', [
            'book' => $books->firstWhere('slug', 'paperback') ? SiteData::product($books->firstWhere('slug', 'paperback')) : null,
            'editions' => $books->map(fn (Product $p) => SiteData::product($p))->all(),
            'events' => Event::query()->published()->where('starts_at', '>', now())->orderBy('starts_at')->limit(3)->get()
                ->map(fn (Event $e) => SiteData::event($e))->all(),
            'articles' => Post::query()->published()->latest('published_at')->limit(3)->get()
                ->map(fn (Post $p) => SiteData::post($p))->all(),
            'mission' => Page::query()->where('slug', 'home')->where('status', ContentStatus::Published)->value('body'),
        ]);
    }
}
