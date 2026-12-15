<?php

namespace App\Models;

use App\Enums\MailDirection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One email in a conversation, received through Resend or written in the admin.
 *
 * @property int $id
 * @property int $mail_thread_id
 * @property MailDirection $direction
 * @property string|null $provider_id
 * @property string|null $message_id
 * @property string|null $in_reply_to
 * @property string|null $references
 * @property string $from_email
 * @property string|null $from_name
 * @property list<string> $to
 * @property list<string>|null $cc
 * @property string $subject
 * @property string|null $text
 * @property string|null $html
 * @property array<string, string>|null $authentication
 * @property int|null $user_id
 * @property int|null $email_log_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['mail_thread_id', 'direction', 'provider_id', 'message_id', 'in_reply_to', 'references', 'from_email', 'from_name', 'to', 'cc', 'subject', 'text', 'html', 'authentication', 'user_id', 'email_log_id', 'sent_at'])]
class MailMessage extends Model
{
    protected function casts(): array
    {
        return [
            'direction' => MailDirection::class,
            'to' => 'array',
            'cc' => 'array',
            'authentication' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MailThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(MailThread::class, 'mail_thread_id');
    }

    /** @return HasMany<MailAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(MailAttachment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<EmailLog, $this> */
    public function emailLog(): BelongsTo
    {
        return $this->belongsTo(EmailLog::class);
    }

    /** The text part, or the HTML with its tags taken out when the sender sent only HTML. */
    public function plainText(): string
    {
        if (filled($this->text)) {
            return (string) $this->text;
        }

        $html = (string) preg_replace('#<(style|script|head)\b[^>]*>.*?</\1>#is', '', (string) $this->html);
        $html = (string) preg_replace('#<(br|/p|/div|/tr|/h\d|/li)\b[^>]*>#i', "\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }
}
