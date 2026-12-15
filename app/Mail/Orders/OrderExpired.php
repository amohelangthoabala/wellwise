<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer an unpaid order was released. */
class OrderExpired extends LoggedMail
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your WellWise order {$this->order->number} has expired");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.expired', with: []);
    }
}
