<?php

namespace App\Mail\Orders;

use App\Mail\LoggedMail;
use App\Models\Order;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Confirms payment, with download links for any e-books. */
class OrderPaid extends LoggedMail
{
    /** @param  array<string, string>  $downloads  item title => download URL */
    public function __construct(public Order $order, public array $downloads) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Payment confirmed: {$this->order->number}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.orders.paid', with: ['url' => $this->order->publicUrl()]);
    }
}
