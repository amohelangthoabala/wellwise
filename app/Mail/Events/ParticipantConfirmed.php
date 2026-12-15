<?php

namespace App\Mail\Events;

use App\Mail\LoggedMail;
use App\Models\EventRegistration;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Approved and nothing owed: the joining details only participants see. */
class ParticipantConfirmed extends LoggedMail
{
    public function __construct(public EventRegistration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You are confirmed: {$this->registration->event->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.events.confirmed', with: []);
    }
}
