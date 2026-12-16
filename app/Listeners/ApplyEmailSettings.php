<?php

namespace App\Listeners;

use App\Mail\Inbox\InboxEmail;
use App\Models\Setting;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * Applies the sender and reply-to addresses chosen in Admin > Settings to every email the
 * website sends, including password resets. Emails that set their own sender (written in
 * the inbox) or their own reply-to (an enquiry, replying to the customer) keep theirs.
 */
class ApplyEmailSettings
{
    public function handle(MessageSending $event): void
    {
        if (($event->data['__laravel_mailable'] ?? null) === InboxEmail::class) {
            return;
        }

        $message = $event->message;
        $default = (string) config('mail.from.address');
        $from = $message->getFrom()[0] ?? null;

        $address = self::email(Setting::get('mail_from_address'));
        $name = trim((string) Setting::get('mail_from_name', ''));

        if ($from !== null && strcasecmp($from->getAddress(), $default) === 0 && ($address !== null || $name !== '')) {
            $message->from(new Address($address ?? $from->getAddress(), $name !== '' ? $name : $from->getName()));
        }

        $replyTo = self::email(Setting::get('mail_reply_to'));

        if ($replyTo !== null && $message->getReplyTo() === []) {
            $message->replyTo($replyTo);
        }
    }

    private static function email(mixed $value): ?string
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : null;
    }
}
