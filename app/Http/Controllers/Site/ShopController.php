<?php

namespace App\Http\Controllers\Site;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('site/shop/index', [
            'products' => Product::query()->published()->with('images')->orderBy('sort')->get()
                ->map(fn (Product $p) => SiteData::product($p))->all(),
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->status === ProductStatus::Published, 404);

        $others = Product::query()->published()->with('images')->whereKeyNot($product->id)->orderBy('sort')->get();

        return Inertia::render('site/shop/show', [
            'product' => SiteData::product($product->load('images'), withReviews: true),
            'editions' => $others->where('title', $product->title)->push($product)->sortBy('sort')
                ->map(fn (Product $p) => SiteData::product($p))->values()->all(),
            'related' => $others->map(fn (Product $p) => SiteData::product($p))->all(),
        ]);
    }
}
