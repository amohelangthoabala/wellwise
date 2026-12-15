<?php

namespace App\Mail\Enquiries;

use App\Mail\LoggedMail;
use App\Models\Setting;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A staff reply to an enquiry, written in the admin. Answers come back to the WellWise inbox. */
class EnquiryReply extends LoggedMail
{
    public function __construct(public string $replySubject, public string $body) {}

    public function envelope(): Envelope
    {
        $inbox = Setting::get('contact_email');

        return new Envelope(
            subject: $this->replySubject,
            replyTo: filter_var($inbox, FILTER_VALIDATE_EMAIL) ? [new Address((string) $inbox, 'WellWise')] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.enquiries.reply');
    }
}
