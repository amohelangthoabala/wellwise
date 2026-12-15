<?php

namespace App\Jobs;

use App\Enums\MailDirection;
use App\Enums\MailFolder;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\MailMessage;
use App\Models\MailThread;
use App\Models\User;
use App\Notifications\NewInboxEmail;
use App\Support\Inbox\Inbox;
use App\Support\Resend\ResendApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Throwable;

/**
 * Resend's webhook only says an email arrived. This fetches the email itself and its files,
 * files it into the right conversation and tells staff on their devices.
 */
class ImportReceivedEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public string $emailId) {}

    public function handle(ResendApi $resend): void
    {
        if (MailMessage::query()->where('provider_id', $this->emailId)->exists()) {
            return;
        }

        $email = $resend->receivedEmail($this->emailId);
        $headers = array_change_key_case(self::strings($email['headers'] ?? []));
        [$fromEmail, $fromName] = self::address($headers['from'] ?? self::string($email['from'] ?? null));

        // The site's own notifications to the shop's address, such as "New enquiry", are already in the admin.
        if ($fromEmail === '' || in_array($fromEmail, [...Inbox::mailboxes(), Str::lower((string) config('mail.from.address'))], true)) {
            return;
        }

        $to = self::list($email['to'] ?? []);
        $cc = self::list($email['cc'] ?? []);
        $subject = Str::limit(trim(self::string($email['subject'] ?? null)), 250, '') ?: '(no subject)';
        $references = self::messageIds(($headers['references'] ?? '').' '.($headers['in-reply-to'] ?? ''));
        $authentication = self::strings($email['authentication'] ?? []);

        $files = $this->download($resend, $email);

        $message = DB::transaction(function () use ($email, $headers, $fromEmail, $fromName, $to, $cc, $subject, $references, $authentication, $files) {
            $thread = $this->thread($fromEmail, $fromName, [...$to, ...$cc, ...self::list($email['received_for'] ?? [])], $subject, $references, $authentication);

            $message = $thread->messages()->create([
                'direction' => MailDirection::In,
                'provider_id' => $this->emailId,
                'message_id' => Str::limit(self::string($email['message_id'] ?? null), 250, '') ?: null,
                'in_reply_to' => Str::limit($headers['in-reply-to'] ?? '', 250, '') ?: null,
                'references' => $references === [] ? null : implode(' ', $references),
                'from_email' => $fromEmail,
                'from_name' => $fromName,
                'to' => $to,
                'cc' => $cc ?: null,
                'subject' => $subject,
                'text' => self::string($email['text'] ?? null) ?: null,
                'html' => self::string($email['html'] ?? null) ?: null,
                'authentication' => $authentication ?: null,
                'sent_at' => self::date($email['created_at'] ?? null),
            ]);

            foreach ($files as $file) {
                $message->attachments()->create($file);
            }

            $thread->update([
                'is_unread' => true,
                'contact_name' => $thread->contact_name ?? $fromName,
                // A new message brings an archived conversation back to the inbox; spam stays spam.
                'folder' => $thread->folder === MailFolder::Archived ? MailFolder::Inbox : $thread->folder,
            ]);
            $thread->addedMessage($message);

            return $message;
        });

        if ($message->thread->folder === MailFolder::Inbox) {
            Notification::send(
                User::query()->where('role', UserRole::Owner)->get(),
                new NewInboxEmail($message),
            );
        }
    }

    /**
     * Finds the conversation this email belongs to, or starts one: first by the email headers that
     * name earlier messages, then by the same person writing on the same subject within 90 days.
     *
     * @param  list<string>  $recipients
     * @param  list<string>  $references
     * @param  array<string, string>  $authentication
     */
    private function thread(string $fromEmail, ?string $fromName, array $recipients, string $subject, array $references, array $authentication): MailThread
    {
        if ($references !== []) {
            $earlier = MailMessage::query()->whereIn('message_id', $references)->latest('id')->first();

            if ($earlier !== null) {
                return $earlier->thread;
            }
        }

        $base = MailThread::baseSubject($subject);
        $recent = MailThread::query()
            ->where('contact_email', $fromEmail)
            ->where('last_message_at', '>=', now()->subDays(90))
            ->latest('last_message_at')
            ->get()
            ->first(fn (MailThread $t) => MailThread::baseSubject($t->subject) === $base);

        if ($recent !== null) {
            return $recent;
        }

        // A reply to one of the site's own emails, such as an order confirmation, links to that order.
        $log = $references === [] ? null : EmailLog::query()->whereIn('message_id', $references)->latest('id')->first();
        $mailboxes = Inbox::mailboxes();

        return MailThread::query()->create([
            'mailbox' => collect($recipients)->first(fn (string $address) => Inbox::isOurs($address)) ?? ($mailboxes[0] ?? $recipients[0] ?? ''),
            'contact_email' => $fromEmail,
            'contact_name' => $fromName,
            'subject' => $subject,
            'folder' => $this->looksLikeSpam($fromEmail, $authentication) ? MailFolder::Spam : MailFolder::Inbox,
            'customer_id' => Customer::query()->where('email', $fromEmail)->value('id'),
            'related_type' => $log?->related_type,
            'related_id' => $log?->related_id,
        ]);
    }

    /**
     * Resend does no spam filtering, so the site does the basics: senders staff marked as spam before,
     * and mail whose domain checks show it was forged.
     *
     * @param  array<string, string>  $authentication
     */
    private function looksLikeSpam(string $fromEmail, array $authentication): bool
    {
        if (MailThread::query()->where('contact_email', $fromEmail)->where('folder', MailFolder::Spam)->exists()) {
            return true;
        }

        return ($authentication['dmarc'] ?? null) === 'fail'
            || (($authentication['spf'] ?? null) === 'fail' && ($authentication['dkim'] ?? null) === 'fail');
    }

    /**
     * Saves the email's files on the private disk before anything is written to the database.
     *
     * @param  array<array-key, mixed>  $email
     * @return list<array{filename: string, content_type: string|null, size: int, path: string}>
     */
    private function download(ResendApi $resend, array $email): array
    {
        if (! is_array($email['attachments'] ?? null) || $email['attachments'] === []) {
            return [];
        }

        $saved = [];

        foreach ($resend->receivedAttachments($this->emailId) as $file) {
            $url = self::string($file['download_url'] ?? null);

            // Pictures placed inside the email are already part of its HTML.
            if ($url === '' || (($file['content_disposition'] ?? null) === 'inline' && filled($file['content_id'] ?? null))) {
                continue;
            }

            $name = Str::limit(basename(str_replace('\\', '/', self::string($file['filename'] ?? null))), 180, '') ?: 'attachment';
            $path = "mail/received/{$this->emailId}/".Str::random(8).'-'.Str::slug(pathinfo($name, PATHINFO_FILENAME)).'.'.Str::lower(pathinfo($name, PATHINFO_EXTENSION) ?: 'bin');
            $contents = $resend->download($url);
            Storage::disk('local')->put($path, $contents);

            $saved[] = [
                'filename' => $name,
                'content_type' => self::string($file['content_type'] ?? null) ?: null,
                'size' => strlen($contents),
                'path' => $path,
            ];
        }

        return $saved;
    }

    /** @return array{0: string, 1: string|null} the address in lower case, and the display name */
    private static function address(string $header): array
    {
        try {
            $address = Address::create(trim($header));

            return [Str::lower($address->getAddress()), $address->getName() !== '' ? Str::limit($address->getName(), 180, '') : null];
        } catch (Throwable) {
            preg_match('/[^\s<>"]+@[^\s<>"]+/', $header, $match);

            return [Str::lower($match[0] ?? ''), null];
        }
    }

    /** @return list<string> */
    private static function messageIds(string $header): array
    {
        preg_match_all('/<[^<>\s]+>/', $header, $matches);

        return array_values(array_unique(array_slice($matches[0], -20)));
    }

    /** @return list<string> */
    private static function list(mixed $value): array
    {
        return array_values(array_map(fn (string $a) => self::address($a)[0], array_filter(Arr::wrap($value), 'is_string')));
    }

    /** @return array<string, string> */
    private static function strings(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $strings = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && is_string($item)) {
                $strings[$key] = $item;
            }
        }

        return $strings;
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private static function date(mixed $value): Carbon
    {
        try {
            return is_string($value) ? Carbon::parse($value) : Carbon::now();
        } catch (Throwable) {
            return Carbon::now();
        }
    }
}
