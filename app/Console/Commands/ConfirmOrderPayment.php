<?php

namespace App\Console\Commands;

use App\Actions\Orders\MarkOrderPaid;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/** Until the admin panel is built, staff can confirm a cleared payment from the command line. */
#[Signature('orders:confirm-payment {number : The order number, e.g. WW-7K3QX9} {--method=eft : eft, mpesa or ecocash, when no payment was submitted} {--reference= : The bank or wallet reference, when no payment was submitted}')]
#[Description('Mark an order as paid after checking the funds have cleared')]
class ConfirmOrderPayment extends Command
{
    public function handle(MarkOrderPaid $markPaid): int
    {
        $order = Order::query()->where('number', strtoupper((string) $this->argument('number')))->first();

        if ($order === null) {
            $this->error('No order with that number.');

            return self::FAILURE;
        }

        $payment = $order->payments()->where('status', PaymentStatus::Submitted)->latest()->first();

        if ($payment === null) {
            if (blank($this->option('reference'))) {
                $this->error('No payment was submitted for this order. Pass --reference (and --method) for the payment you received.');

                return self::FAILURE;
            }

            $payment = $order->payments()->create([
                'method' => PaymentMethod::from((string) $this->option('method')),
                'reference' => (string) $this->option('reference'),
                'amount' => $order->total,
                'currency' => $order->currency,
                'notes' => 'Recorded by staff',
            ]);
        }

        try {
            $markPaid->handle($order, $payment);
        } catch (ValidationException $e) {
            $this->error((string) collect($e->errors())->flatten()->first());

            return self::FAILURE;
        }

        $this->info("Order {$order->number} is paid ({$payment->method->label()} {$payment->reference}).");

        return self::SUCCESS;
    }
}
