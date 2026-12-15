<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('site/learn/index', [
            'articles' => Post::query()->published()->latest('published_at')->get()
                ->map(fn (Post $p) => SiteData::post($p))->all(),
        ]);
    }

    public function show(string $slug): Response
    {
        $post = Post::query()->published()->where('slug', $slug)->firstOrFail();

        return Inertia::render('site/learn/show', [
            'article' => SiteData::post($post, full: true),
            'related' => Post::query()->published()->whereKeyNot($post->id)
                ->when($post->category, fn ($q) => $q->where('category', $post->category))
                ->latest('published_at')->limit(3)->get()
                ->map(fn (Post $p) => SiteData::post($p))->all(),
        ]);
    }
}
