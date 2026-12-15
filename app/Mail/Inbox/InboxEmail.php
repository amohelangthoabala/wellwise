<?php

namespace App\Mail\Inbox;

use App\Mail\LoggedMail;
use App\Models\MailAttachment;
use App\Models\MailMessage;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** An email written by staff in the admin inbox: a reply or a new message. */
class InboxEmail extends LoggedMail
{
    public function __construct(public MailMessage $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address($this->message->from_email, $this->message->from_name),
            cc: $this->message->cc ?? [],
            subject: $this->message->subject,
        );
    }

    /** In-Reply-To and References keep the reply in the same conversation in the customer's mail app. */
    public function headers(): Headers
    {
        return new Headers(
            references: array_values(array_filter(explode(' ', (string) $this->message->references))),
            text: array_filter(['In-Reply-To' => $this->message->in_reply_to]),
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: (string) $this->message->html);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return array_values($this->message->attachments->map(fn (MailAttachment $file) => Attachment::fromStorageDisk('local', $file->path)
            ->as($file->filename)
            ->withMime($file->content_type ?? 'application/octet-stream'))->all());
    }
}
