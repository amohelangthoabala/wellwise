<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells WellWise a customer has sent a payment reference to check. */
class PaymentToVerify extends LoggedMail
{
    public function __construct(public Order $order, public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Payment to verify: {$this->order->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.to-verify', with: []);
    }
}
