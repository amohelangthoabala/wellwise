<?php

namespace App\Mail\Events;

use App\Mail\LoggedMail;
use App\Models\EventRegistration;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells an applicant they did not get a place. */
class RegistrationDeclined extends LoggedMail
{
    public function __construct(public EventRegistration $registration, public ?string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "About your application: {$this->registration->event->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.events.declined', with: []);
    }
}
