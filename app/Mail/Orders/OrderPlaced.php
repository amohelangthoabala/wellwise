<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use App\Support\MoPay\OnlinePayments;
use App\Support\PaymentInstructions;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent when an order is placed: what was ordered, the total and how to pay. */
class OrderPlaced extends LoggedMail
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your WellWise order {$this->order->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.placed', with: ['url' => $this->order->publicUrl(), 'methods' => PaymentInstructions::available(), 'online' => OnlinePayments::enabled()]);
    }
}
