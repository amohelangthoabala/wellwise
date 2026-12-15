<?php

namespace App\Actions\Orders;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

/**
 * Puts an unpaid order's held stock back on the shelf and returns its discount use.
 * Call inside the transaction that locks the order.
 */
class ReleaseStock
{
    public function handle(Order $order, ?string $note = null): void
    {
        $order->loadMissing('items', 'discountCode');

        foreach ($order->items->reject(fn (OrderItem $item) => $item->is_digital) as $item) {
            Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
            $order->stockMovements()->create([
                'product_id' => $item->product_id,
                'change' => $item->quantity,
                'reason' => StockReason::Release,
                'note' => $note,
            ]);
        }

        if ($order->discountCode && $order->discountCode->used_count > 0) {
            $order->discountCode->decrement('used_count');
        }
    }
}
