<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\AdjustStock;
use App\Enums\ProductStatus;
use App\Enums\StockReason;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Entitlement;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductFile;
use App\Models\ProductImage;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends AdminController
{
    public function index(Request $request): Response
    {
        $query = Product::query()->with('images');
        $table = $this->sortTable($request, $query, ['sort', 'title', 'price_zar', 'stock', 'updated_at'], 'sort', 'asc');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('title', 'like', "%{$table['search']}%")
            ->orWhere('format', 'like', "%{$table['search']}%")
            ->orWhere('slug', 'like', "%{$table['search']}%")));
        $query->when(ProductStatus::tryFrom((string) $request->query('status')), fn (Builder $q, ProductStatus $s) => $q->where('status', $s));
        $query->when($request->filled('category'), fn (Builder $q) => $q->where('category', $request->query('category')));
        $query->when($request->query('stock') === 'low', fn (Builder $q) => $q->where('is_digital', false)
            ->whereNotNull('low_stock_threshold')->whereColumn('stock', '<=', 'low_stock_threshold'));

        return Inertia::render('admin/products/index', [
            'products' => $query->paginate(25)->withQueryString()->through(fn (Product $product) => [
                'id' => $product->id,
                'name' => trim("{$product->title} • {$product->format}", ' •'),
                'slug' => $product->slug,
                'category' => $product->category,
                'price' => $product->price_zar === null ? null : (float) $product->price_zar,
                'digital' => $product->is_digital,
                'stock' => $product->stock,
                'low' => $product->isLowOnStock(),
                'status' => $product->status->value,
                'statusLabel' => $product->status->label(),
                'image' => $product->images->first()?->url(),
            ]),
            'query' => [...$request->only('status', 'category', 'stock'), ...$table],
            'statuses' => $this->statuses(),
            'categories' => $this->categories(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/products/create', [
            'statuses' => $this->statuses(),
            'categories' => $this->categories(),
            'nextSort' => (int) Product::query()->max('sort') + 1,
        ]);
    }

    public function store(ProductRequest $request, AdjustStock $stock): RedirectResponse
    {
        $data = $request->validated();
        $opening = (int) ($data['stock'] ?? 0);
        unset($data['stock']);

        $product = Product::query()->create([...$data, 'stock' => $data['is_digital'] ? null : 0]);

        if (! $product->is_digital && $opening > 0) {
            $stock->handle($product, $opening, StockReason::Restock, 'Opening stock', $request->user());
        }

        $this->toast("{$product->title} created.".($product->is_digital ? ' Upload the e-book file next.' : ''));

        return to_route('admin.products.edit', $product);
    }

    public function edit(Product $product): Response
    {
        $product->load('images', 'files');

        return Inertia::render('admin/products/edit', [
            'product' => [
                'id' => $product->id,
                'title' => $product->title,
                'format' => $product->format,
                'slug' => $product->slug,
                'category' => $product->category,
                'description' => $product->description,
                'faq' => $product->faq ?? [],
                'price_zar' => $product->price_zar,
                'is_digital' => $product->is_digital,
                'stock' => $product->stock,
                'low_stock_threshold' => $product->low_stock_threshold,
                'available_from' => $product->available_from?->toDateString(),
                'status' => $product->status->value,
                'sort' => $product->sort,
                'url' => route('site.shop.show', $product),
            ],
            'images' => $product->images->map(fn (ProductImage $image) => [
                'id' => $image->id,
                'url' => $image->url(),
                'alt' => $image->alt,
            ]),
            'files' => $product->files->sortByDesc('version')->values()->map(fn (ProductFile $file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'size' => $file->size,
                'version' => $file->version,
                'current' => $file->is_current,
                'uploaded' => $file->created_at?->toIso8601String(),
            ]),
            'movements' => $product->stockMovements()->with('order:id,number', 'user:id,name')->latest('id')->limit(50)->get()
                ->map(fn (StockMovement $movement) => [
                    'id' => $movement->id,
                    'change' => $movement->change,
                    'reason' => $movement->reason->label(),
                    'note' => $movement->note,
                    'order' => $movement->order?->number,
                    'by' => $movement->user?->name,
                    'at' => $movement->created_at?->toIso8601String(),
                ]),
            'warnings' => $this->warnings($product),
            'canDelete' => ! $this->hasSales($product),
            'statuses' => $this->statuses(),
            'categories' => $this->categories(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        // Digital or printed cannot change once set: orders, stock and downloads depend on it.
        unset($data['is_digital']);

        $product->update($data);
        $this->toast('Product saved.');

        return to_route('admin.products.edit', $product);
    }

    /** Only products that were never sold can be deleted; anything else is archived instead. */
    public function destroy(Product $product): RedirectResponse
    {
        if ($this->hasSales($product)) {
            throw ValidationException::withMessages(['product' => 'This product has orders, so it cannot be deleted. Set it to Archived to hide it from the shop.']);
        }

        DB::transaction(function () use ($product) {
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image->path);
            }

            foreach ($product->files as $file) {
                Storage::disk($file->disk)->delete($file->path);
            }

            $product->delete();
        });

        $this->toast("{$product->title} deleted.");

        return to_route('admin.products.index');
    }

    public function adjustStock(Request $request, Product $product, AdjustStock $stock): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:received,count'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255', 'required_if:mode,count'],
        ], ['note.required_if' => 'Say why the count changed, for example “stock take” or “2 damaged”.']);

        $received = $data['mode'] === 'received';
        $change = $received ? (int) $data['quantity'] : (int) $data['quantity'] - (int) $product->stock;

        $stock->handle($product, $change, $received ? StockReason::Restock : StockReason::Adjust, $data['note'] ?? null, $request->user());
        $this->toast('Stock updated: '.$product->refresh()->stock.' on the shelf.');

        return back();
    }

    /** @return list<string> */
    private function warnings(Product $product): array
    {
        $warnings = [];

        if ($product->status === ProductStatus::Published && $product->is_digital && $product->files->where('is_current', true)->isEmpty()) {
            $warnings[] = 'This e-book is published but has no file. Customers who pay will not be able to download it.';
        }

        if ($product->status === ProductStatus::Published && ! $product->is_digital && (int) $product->stock === 0) {
            $warnings[] = 'Out of stock: customers cannot buy it until you add stock.';
        }

        if ($product->status === ProductStatus::Published && $product->images->isEmpty() && ! in_array($product->slug, ['paperback', 'ebook'], true)) {
            $warnings[] = 'No photo yet. The shop shows a plain placeholder.';
        }

        return $warnings;
    }

    private function hasSales(Product $product): bool
    {
        return OrderItem::query()->where('product_id', $product->id)->exists()
            || Entitlement::query()->where('product_id', $product->id)->exists();
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(fn (ProductStatus $s) => ['value' => $s->value, 'label' => $s->label()], ProductStatus::cases());
    }

    /** @return list<string> */
    private function categories(): array
    {
        return array_values(array_filter(Product::query()->distinct()->orderBy('category')->pluck('category')->all(), 'is_string'));
    }
}
