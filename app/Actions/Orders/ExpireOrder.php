<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Mail\Orders\OrderExpired;
use App\Models\Order;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;

/**
 * Ends an unpaid order whose hold has run out: its stock goes back on the shelf,
 * its discount use is returned and the customer is told.
 */
class ExpireOrder
{
    public function __construct(private ReleaseStock $stock) {}

    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->with('customer')->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::AwaitingPayment || $order->reserved_until?->isFuture()) {
                return false;
            }

            $this->stock->handle($order, 'Hold expired');
            $order->update(['status' => OrderStatus::Expired]);

            Mailer::send($order->customer->email, new OrderExpired($order), $order);

            return true;
        });
    }
}
