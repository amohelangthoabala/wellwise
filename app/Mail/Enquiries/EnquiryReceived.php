<?php

namespace App\Mail\Enquiries;

use App\Mail\LoggedMail;
use App\Models\Enquiry;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the WellWise inbox a form was sent; replying goes straight to the sender. */
class EnquiryReceived extends LoggedMail
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $from = $this->enquiry->organisation ?: ($this->enquiry->customer->name ?: $this->enquiry->customer->email);

        return new Envelope(
            subject: 'New '.strtolower($this->enquiry->type->label())." enquiry from {$from}",
            replyTo: [new Address($this->enquiry->customer->email, $this->enquiry->customer->name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.enquiries.received', with: [
            'url' => route('admin.enquiries.show', $this->enquiry),
        ]);
    }
}
