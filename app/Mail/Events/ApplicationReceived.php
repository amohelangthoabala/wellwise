<?php

namespace App\Mail\Events;

use App\Mail\LoggedMail;
use App\Models\EventRegistration;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent when someone applies for an event, or joins its waitlist. */
class ApplicationReceived extends LoggedMail
{
    public function __construct(public EventRegistration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We received your application: {$this->registration->event->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.events.received', with: []);
    }
}
