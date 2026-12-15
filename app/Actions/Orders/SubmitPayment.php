<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Mail\Orders\PaymentToVerify;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Support\Mailer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records the payment reference (and optional proof) a customer sends for an order,
 * and tells WellWise there is a payment to check.
 */
class SubmitPayment
{
    /** @throws ValidationException */
    public function handle(Order $order, PaymentMethod $method, string $reference, ?UploadedFile $proof): Payment
    {
        return DB::transaction(function () use ($order, $method, $reference, $proof) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::AwaitingPayment) {
                throw ValidationException::withMessages(['reference' => 'This order is not waiting for payment.']);
            }

            $payment = $order->payments()->create([
                'method' => $method,
                'reference' => $reference,
                'amount' => $order->total,
                'currency' => $order->currency,
                'proof_path' => $proof?->store("payments/{$order->number}", 'local') ?: null,
            ]);

            $order->update(['status' => OrderStatus::PaymentSubmitted]);

            Mailer::send((string) Setting::get('contact_email'), new PaymentToVerify($order, $payment), $order);

            return $payment;
        });
    }
}
