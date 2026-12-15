<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\Orders\OrderCancelled;
use App\Models\Order;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff cancel an order that has not been paid: the stock goes back and the customer is told why.
 * Paid orders are refunded instead (refunds come with the reporting phase).
 */
class CancelOrder
{
    public function __construct(private ReleaseStock $stock) {}

    /** @throws ValidationException */
    public function handle(Order $order, string $reason, ?User $staff = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $staff) {
            $order = Order::query()->with('customer')->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, [OrderStatus::AwaitingPayment, OrderStatus::PaymentSubmitted], true)) {
                throw ValidationException::withMessages(['order' => "Only unpaid orders can be cancelled. This order is {$order->status->label()}."]);
            }

            $this->stock->handle($order, "Cancelled by {$staff?->name}");

            $order->payments()->where('status', PaymentStatus::Submitted)->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => 'Order cancelled',
                'verified_by' => $staff?->id,
                'verified_at' => now(),
            ]);

            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'reserved_until' => null]);

            Mailer::send($order->customer->email, new OrderCancelled($order, $reason), $order);

            return $order;
        });
    }
}
