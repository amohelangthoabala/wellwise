<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Base for emails sent through App\Support\Mailer, which logs each by subject. */
abstract class LoggedMail extends Mailable
{
    use Queueable, SerializesModels;

    abstract public function envelope(): Envelope;
}
