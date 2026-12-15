<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\EmailStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ImportReceivedEmail;
use App\Models\EmailLog;
use App\Models\MailMessage;
use App\Support\Resend\WebhookSignature;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Resend calls this when an email arrives at the shop's domain, and with delivery reports
 * for the emails the site sent. Set it up in Resend under Webhooks with the events below.
 */
class ResendWebhookController extends Controller
{
    /** A bounce or complaint is final; a late "delivered" report must not hide it. */
    private const FINAL = [EmailStatus::Bounced, EmailStatus::Complained];

    public function __invoke(Request $request): Response
    {
        $secret = config('services.resend.webhook_secret');

        if (! WebhookSignature::valid($request, is_string($secret) ? $secret : null)) {
            return response('Invalid signature', 401);
        }

        $type = (string) $request->input('type');
        $id = (string) $request->input('data.email_id');

        if ($id === '') {
            return response('Ignored', 200);
        }

        if ($type === 'email.received') {
            ImportReceivedEmail::dispatch($id);

            return response('Queued', 202);
        }

        $log = EmailLog::query()->where('provider_id', $id)->first();

        if ($log === null) {
            return response('Unknown email', 200);
        }

        match ($type) {
            'email.sent' => $this->sent($log, (string) $request->input('data.message_id')),
            'email.delivered' => in_array($log->status, self::FINAL, true) ? null : $log->update(['status' => EmailStatus::Delivered, 'last_error' => null]),
            'email.delivery_delayed' => $log->update(['last_error' => 'Delivery is delayed; Resend is still trying.']),
            'email.bounced' => $log->update(['status' => EmailStatus::Bounced, 'last_error' => $this->reason($request->input('data.bounce.message'), 'The address did not accept the email.')]),
            'email.complained' => $log->update(['status' => EmailStatus::Complained, 'last_error' => 'The person marked this email as spam.']),
            'email.failed' => $log->update(['status' => EmailStatus::Failed, 'last_error' => $this->reason($request->input('data.failed.reason'), 'Resend could not send it.')]),
            default => null,
        };

        return response('OK', 200);
    }

    /** Keeps the Message-ID the email went out with, so the person's reply finds its conversation. */
    private function sent(EmailLog $log, string $messageId): void
    {
        if ($messageId === '') {
            return;
        }

        $messageId = Str::limit($messageId, 250, '');
        $log->update(['message_id' => $messageId]);
        MailMessage::query()->where('email_log_id', $log->id)->whereNull('message_id')->update(['message_id' => $messageId]);
    }

    private function reason(mixed $value, string $fallback): string
    {
        if (! is_string($value) || $value === '') {
            return $fallback;
        }

        return str_contains($value, 'quota')
            ? 'The Resend sending limit for the day or month was reached, so this email was not sent. Consider a paid Resend plan.'
            : Str::limit(str_replace('_', ' ', $value), 1000, '');
    }
}
