<?php

namespace App\Actions\Products;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes a printed product's stock and records who did it and why,
 * so the stock history always adds up to the number on the shelf.
 */
class AdjustStock
{
    /** @throws ValidationException */
    public function handle(Product $product, int $change, StockReason $reason, ?string $note = null, ?User $user = null): StockMovement
    {
        return DB::transaction(function () use ($product, $change, $reason, $note, $user) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($product->is_digital) {
                throw ValidationException::withMessages(['change' => 'E-books have no stock to adjust.']);
            }

            if ($change === 0) {
                throw ValidationException::withMessages(['change' => 'The stock is already at that number.']);
            }

            $stock = ($product->stock ?? 0) + $change;

            if ($stock < 0) {
                throw ValidationException::withMessages(['change' => "Stock cannot go below zero. There are {$product->stock} on the shelf."]);
            }

            $product->update(['stock' => $stock]);

            return $product->stockMovements()->create([
                'user_id' => $user?->id,
                'change' => $change,
                'reason' => $reason,
                'note' => $note,
            ]);
        });
    }
}
