<?php

namespace App\Mail\Events;

use App\Mail\LoggedMail;
use App\Models\EventRegistration;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells registered people an event was cancelled. */
class EventCancelled extends LoggedMail
{
    public function __construct(public EventRegistration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Cancelled: {$this->registration->event->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.events.event-cancelled', with: []);
    }
}
