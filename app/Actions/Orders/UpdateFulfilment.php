<?php

namespace App\Actions\Orders;

use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Mail\Orders\OrderOnItsWay;
use App\Models\Order;
use App\Support\Mailer;
use Illuminate\Validation\ValidationException;

/**
 * Moves a paid parcel through ready / dispatched / collected / delivered.
 * The customer is emailed when it is ready to collect or has been sent.
 */
class UpdateFulfilment
{
    /** @throws ValidationException */
    public function handle(Order $order, FulfilmentStatus $status, ?string $note = null): Order
    {
        if ($order->status !== OrderStatus::Paid || ! $order->hasPhysicalItems()) {
            throw ValidationException::withMessages(['order' => 'Only paid orders with printed items can be fulfilled.']);
        }

        $order->update([
            'fulfilment_status' => $status,
            'fulfilment_note' => filled($note) ? $note : $order->fulfilment_note,
            'fulfilled_at' => in_array($status, [FulfilmentStatus::Collected, FulfilmentStatus::Delivered], true) ? now() : null,
        ]);

        if (in_array($status, [FulfilmentStatus::Ready, FulfilmentStatus::Dispatched], true)) {
            Mailer::send($order->customer->email, new OrderOnItsWay($order), $order);
        }

        return $order;
    }
}
