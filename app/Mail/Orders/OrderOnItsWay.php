<?php

namespace App\Mail\Orders;

use App\Enums\FulfilmentStatus;
use App\Mail\LoggedMail;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the customer their parcel is ready to collect or has been sent. */
class OrderOnItsWay extends LoggedMail
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->order->fulfilment_status === FulfilmentStatus::Ready ? "Your order {$this->order->number} is ready to collect" : "Your order {$this->order->number} is on its way");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.on-its-way', with: ['url' => $this->order->publicUrl()]);
    }
}
