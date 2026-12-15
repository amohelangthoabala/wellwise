<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The shopping bag, stored in the session as product slug => quantity.
 * Prices are never stored here; they are always read from the products table.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private Request $request) {}

    /** @return array<string, int> */
    public function items(): array
    {
        $items = $this->request->session()->get(self::KEY, []);

        return is_array($items) ? $items : [];
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    public function set(Product $product, int $quantity): void
    {
        $items = $this->items();

        if ($quantity < 1) {
            unset($items[$product->slug]);
        } else {
            $items[$product->slug] = $this->limit($product, $quantity);
        }

        $this->request->session()->put(self::KEY, $items);
    }

    public function add(Product $product, int $quantity): void
    {
        $this->set($product, ($this->items()[$product->slug] ?? 0) + $quantity);
    }

    public function clear(): void
    {
        $this->request->session()->forget(self::KEY);
    }

    /**
     * Bag lines with their current product. Products that were unpublished since are dropped.
     *
     * @return Collection<int, array{product: Product, quantity: int}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        return Product::query()->published()->whereIn('slug', array_keys($items))->orderBy('sort')->get()
            ->map(fn (Product $product) => [
                'product' => $product,
                'quantity' => $this->limit($product, $items[$product->slug]),
            ])
            ->values();
    }

    /** A digital product is bought once; a physical one is capped by stock. */
    private function limit(Product $product, int $quantity): int
    {
        if ($product->is_digital) {
            return 1;
        }

        return max(1, min($quantity, $product->stock ?? 0, 250));
    }
}
