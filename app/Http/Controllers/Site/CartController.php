<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Cart;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function show(Cart $cart): Response
    {
        return Inertia::render('site/cart', [
            'lines' => $cart->lines()->map(fn (array $line) => [
                'product' => SiteData::product($line['product']),
                'quantity' => $line['quantity'],
            ])->all(),
        ]);
    }

    /** Add to bag, or with `replace` set the bag to just this product (Buy now). */
    public function store(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'product' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1', 'max:250'],
            'replace' => ['sometimes', 'boolean'],
        ]);

        $product = Product::query()->published()->where('slug', $data['product'])->firstOrFail();

        if ($request->boolean('replace')) {
            $cart->clear();
            $cart->set($product, $data['quantity']);

            return to_route('site.checkout');
        }

        $cart->add($product, $data['quantity']);

        return to_route('site.cart');
    }

    public function update(Request $request, Cart $cart, string $slug): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:250']]);

        $cart->set(Product::query()->where('slug', $slug)->firstOrFail(), $data['quantity']);

        return back();
    }

    public function destroy(Cart $cart, string $slug): RedirectResponse
    {
        $cart->set(Product::query()->where('slug', $slug)->firstOrFail(), 0);

        return back();
    }
}
