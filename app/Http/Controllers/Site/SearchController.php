<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Post;
use App\Models\Product;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

/** The catalogue is small, so everything is sent once and filtered in the browser, as before. */
class SearchController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('site/search', [
            'products' => Product::query()->published()->with('images')->orderBy('sort')->get()
                ->map(fn (Product $p) => SiteData::product($p))->all(),
            'articles' => Post::query()->published()->latest('published_at')->get()
                ->map(fn (Post $p) => SiteData::post($p))->all(),
            'events' => Event::query()->published()->where('starts_at', '>', now())->orderBy('starts_at')->get()
                ->map(fn (Event $e) => SiteData::event($e))->all(),
        ]);
    }
}
