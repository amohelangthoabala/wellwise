<?php

namespace App\Jobs;

use App\Enums\EmailStatus;
use App\Mail\LoggedMail;
use App\Models\EmailLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Message;
use Throwable;

/**
 * Sends one email and records the outcome on its email_logs row,
 * so staff can see what was sent and why anything failed.
 */
class SendLoggedEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public EmailLog $log, public LoggedMail $mailable) {}

    public function handle(): void
    {
        $this->log->increment('attempts');

        $sent = Mail::to($this->log->recipient)->send($this->mailable);

        // The Resend driver adds Resend's id for the email, which its delivery reports refer to.
        $original = $sent?->getSymfonySentMessage()->getOriginalMessage();
        $providerId = $original instanceof Message ? $original->getHeaders()->get('X-Resend-Email-ID')?->getBodyAsString() : null;

        $this->log->update([
            'status' => EmailStatus::Sent,
            'sent_at' => now(),
            'last_error' => null,
            'failed_job' => null,
            'provider_id' => $providerId ?: null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->log->update([
            'status' => EmailStatus::Failed,
            'last_error' => mb_substr((string) $exception?->getMessage(), 0, 1000),
            'failed_job' => $this->job?->uuid(),
        ]);
    }
}
