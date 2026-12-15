<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer a payment could not be found, and why. */
class PaymentRejected extends LoggedMail
{
    public function __construct(public Order $order, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We could not confirm your payment for {$this->order->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.payment-rejected', with: ['url' => $this->order->publicUrl()]);
    }
}
