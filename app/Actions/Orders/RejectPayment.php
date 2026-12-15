<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\Orders\PaymentRejected;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff could not find a payment. The order goes back to waiting for payment with a fresh hold,
 * and the customer is told why so they can send the right reference.
 */
class RejectPayment
{
    /** @throws ValidationException */
    public function handle(Payment $payment, string $reason, ?User $staff = null): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $staff) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = $payment->payable;

            if ($payment->status !== PaymentStatus::Submitted || ! $order instanceof Order) {
                throw ValidationException::withMessages(['payment' => 'Only a payment waiting to be checked can be rejected.']);
            }

            $payment->update([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_by' => $staff?->id,
                'verified_at' => now(),
            ]);

            if ($order->status === OrderStatus::PaymentSubmitted) {
                $order->update([
                    'status' => OrderStatus::AwaitingPayment,
                    'reserved_until' => now()->addHours((int) Setting::get('reservation_hours', 48)),
                ]);
            }

            Mailer::send($order->customer->email, new PaymentRejected($order, $reason), $order);

            return $payment;
        });
    }
}
