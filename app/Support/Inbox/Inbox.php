<?php

namespace App\Support\Inbox;

use App\Enums\MailDirection;
use App\Enums\MailFolder;
use App\Mail\Inbox\InboxEmail;
use App\Models\Customer;
use App\Models\MailMessage;
use App\Models\MailThread;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writing emails from the admin inbox: replies to a conversation and brand-new conversations. */
class Inbox
{
    /** @return list<string> the addresses staff can write from */
    public static function mailboxes(): array
    {
        $mailboxes = config('inbox.mailboxes');

        return is_array($mailboxes) ? array_values(array_filter($mailboxes, 'is_string')) : [];
    }

    /** True for any address at the shop's own domain. */
    public static function isOurs(string $email): bool
    {
        return Str::endsWith(Str::lower($email), '@'.config('inbox.domain'));
    }

    /**
     * Starts a new conversation with someone.
     *
     * @param  list<string>  $cc
     * @param  list<UploadedFile>  $files
     */
    public function compose(User $user, string $from, string $to, array $cc, string $subject, string $body, array $files): MailThread
    {
        $to = Str::lower(trim($to));

        return DB::transaction(function () use ($user, $from, $to, $cc, $subject, $body, $files) {
            $thread = MailThread::query()->create([
                'mailbox' => $from,
                'contact_email' => $to,
                'subject' => $subject,
                'customer_id' => Customer::query()->where('email', $to)->value('id'),
                'assigned_to' => $user->id,
            ]);

            $this->send($thread, $user, $from, $to, $cc, $subject, $body, $files);

            return $thread;
        });
    }

    /**
     * Replies in a conversation, quoting the last message so the person sees what is being answered.
     *
     * @param  list<string>  $cc
     * @param  list<UploadedFile>  $files
     */
    public function reply(MailThread $thread, User $user, string $from, array $cc, string $body, array $files): MailMessage
    {
        $last = $thread->messages()->latest('sent_at')->latest('id')->first();
        $subject = Str::startsWith(Str::lower(trim($thread->subject)), 're:') ? $thread->subject : "Re: {$thread->subject}";

        return DB::transaction(fn () => $this->send($thread, $user, $from, $thread->contact_email, $cc, $subject, $body, $files, $last));
    }

    /**
     * @param  list<string>  $cc
     * @param  list<UploadedFile>  $files
     */
    private function send(MailThread $thread, User $user, string $from, string $to, array $cc, string $subject, string $body, array $files, ?MailMessage $replyingTo = null): MailMessage
    {
        $references = $replyingTo === null ? null : trim(implode(' ', array_filter([$replyingTo->references, $replyingTo->message_id])));

        $message = $thread->messages()->create([
            'direction' => MailDirection::Out,
            'in_reply_to' => $replyingTo?->message_id,
            'references' => $references ?: null,
            'from_email' => $from,
            'from_name' => config('inbox.from_name'),
            'to' => [$to],
            'cc' => $cc ?: null,
            'subject' => $subject,
            'text' => $body,
            'html' => self::html($body, $replyingTo),
            'user_id' => $user->id,
            'sent_at' => now(),
        ]);

        foreach ($files as $file) {
            $name = Str::limit(basename($file->getClientOriginalName()), 180, '');
            $message->attachments()->create([
                'filename' => $name,
                'content_type' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'path' => (string) $file->store("mail/{$message->id}", 'local'),
            ]);
        }

        $log = Mailer::send($to, new InboxEmail($message->load('attachments')), $thread);
        $message->update(['email_log_id' => $log?->id]);

        $thread->update(['is_unread' => false, 'folder' => $thread->folder === MailFolder::Spam ? MailFolder::Inbox : $thread->folder]);
        $thread->addedMessage($message);

        return $message;
    }

    /** The email body: staff type plain text, blank lines start paragraphs, and the last message is quoted below. */
    public static function html(string $body, ?MailMessage $quoted = null): string
    {
        $paragraphs = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $body))) ?: [];
        $html = collect($paragraphs)
            ->map(fn (string $p) => '<p style="margin:0 0 1em">'.nl2br(e(trim($p)), false).'</p>')
            ->implode('');

        if ($quoted !== null) {
            $who = $quoted->from_name ? "{$quoted->from_name} &lt;".e($quoted->from_email).'&gt;' : e($quoted->from_email);
            $when = $quoted->sent_at?->setTimezone('Africa/Maseru')->format('j M Y \a\t H:i');
            $html .= '<p style="margin:1.5em 0 0.5em;color:#666">On '.e((string) $when).", {$who} wrote:</p>"
                .'<blockquote style="margin:0;padding-left:1em;border-left:3px solid #ddd;color:#555">'
                .nl2br(e(Str::limit($quoted->plainText(), 5000)), false)
                .'</blockquote>';
        }

        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#222">'.$html.'</div>';
    }
}
