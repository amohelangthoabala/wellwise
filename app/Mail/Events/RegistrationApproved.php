<?php

namespace App\Mail\Events;

use App\Mail\LoggedMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\MoPay\OnlinePayments;
use App\Support\PaymentInstructions;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Approved with a fee still to pay: the balance, reference and how to pay. */
class RegistrationApproved extends LoggedMail
{
    public function __construct(public EventRegistration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your place is approved: {$this->registration->event->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.events.approved', with: ['balance' => $this->registration->balanceDue(), 'reference' => Event::paymentReference($this->registration), 'methods' => PaymentInstructions::available(), 'payUrl' => OnlinePayments::enabled() ? $this->registration->onlinePaymentUrl() : null]);
    }
}
