<?php

namespace App\Actions\Orders;

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Mail\Orders\OrderPaid;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff confirm a payment has cleared. The order becomes paid, e-books are added to the
 * customer's library and the customer gets download links by email.
 */
class MarkOrderPaid
{
    public function __construct(private IssueDownloadLink $links) {}

    /** @throws ValidationException */
    public function handle(Order $order, Payment $payment, ?User $staff = null): Order
    {
        $order = DB::transaction(function () use ($order, $payment, $staff) {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, [OrderStatus::AwaitingPayment, OrderStatus::PaymentSubmitted, OrderStatus::Expired], true)) {
                throw ValidationException::withMessages(['order' => "Order {$order->number} is already {$order->status->label()}."]);
            }

            if ($payment->payable_type !== $order->getMorphClass() || $payment->payable_id !== $order->id) {
                throw ValidationException::withMessages(['payment' => 'This payment belongs to another order.']);
            }

            if ($order->status === OrderStatus::Expired) {
                $this->reserveAgain($order);
            }

            $payment->update(['status' => PaymentStatus::Verified, 'verified_by' => $staff?->id, 'verified_at' => now()]);

            $digitalOnly = ! $order->hasPhysicalItems();

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'reserved_until' => null,
                'fulfilment_status' => $digitalOnly ? FulfilmentStatus::Delivered : $order->fulfilment_status,
                'fulfilled_at' => $digitalOnly ? now() : null,
            ]);

            foreach ($order->items->where('is_digital', true) as $item) {
                Entitlement::query()->updateOrCreate(
                    ['customer_id' => $order->customer_id, 'product_id' => $item->product_id],
                    ['order_id' => $order->id, 'granted_at' => now(), 'revoked_at' => null, 'revoke_reason' => null],
                );
            }

            return $order;
        });

        $downloads = $order->entitlements()->with('product')->get()
            ->mapWithKeys(fn (Entitlement $entitlement) => [
                "{$entitlement->product->title} • {$entitlement->product->format}" => $this->links->handle($entitlement),
            ])
            ->all();

        Mailer::send($order->customer->email, new OrderPaid($order, $downloads), $order);

        return $order;
    }

    /** Payment came in after the hold ran out: take the stock again if it is still there. */
    private function reserveAgain(Order $order): void
    {
        foreach ($order->items->reject(fn (OrderItem $item) => $item->is_digital) as $item) {
            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if ($product === null || ($product->stock ?? 0) < $item->quantity) {
                throw ValidationException::withMessages(['order' => "Not enough stock left of {$item->title} • {$item->format} to fulfil this expired order. Refund or contact the customer."]);
            }

            $product->decrement('stock', $item->quantity);
            $order->stockMovements()->create(['product_id' => $product->id, 'change' => -$item->quantity, 'reason' => StockReason::Reserve, 'note' => 'Paid after expiry']);
        }
    }
}
