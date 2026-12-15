<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer staff cancelled their unpaid order, and why. */
class OrderCancelled extends LoggedMail
{
    public function __construct(public Order $order, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your WellWise order {$this->order->number} was cancelled");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.cancelled', with: ['url' => $this->order->publicUrl()]);
    }
}
