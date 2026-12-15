<?php

namespace App\Models;

use App\Enums\MailFolder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One conversation in the shop's inbox: everything to and from one person on one subject.
 *
 * @property int $id
 * @property string $mailbox
 * @property string $contact_email
 * @property string|null $contact_name
 * @property string $subject
 * @property string|null $snippet
 * @property MailFolder $folder
 * @property bool $is_unread
 * @property int|null $customer_id
 * @property string|null $related_type
 * @property int|null $related_id
 * @property int|null $assigned_to
 * @property int $message_count
 * @property Carbon|null $last_message_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['mailbox', 'contact_email', 'contact_name', 'subject', 'snippet', 'folder', 'is_unread', 'customer_id', 'related_type', 'related_id', 'assigned_to', 'message_count', 'last_message_at'])]
class MailThread extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'folder' => 'inbox',
        'is_unread' => false,
        'message_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'folder' => MailFolder::class,
            'is_unread' => 'boolean',
            'last_message_at' => 'datetime',
        ];
    }

    /** @return HasMany<MailMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(MailMessage::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return MorphTo<Model, $this> */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /** "Re: Fwd: Sponsorship" and "Sponsorship" are the same conversation. */
    public static function baseSubject(string $subject): string
    {
        $subject = trim($subject);

        while (preg_match('/^(re|fwd?|aw|sv)\s*(\[\d+\])?\s*:\s*/i', $subject, $match) === 1) {
            $subject = trim(substr($subject, strlen($match[0])));
        }

        return Str::lower($subject);
    }

    /** Brings the list fields up to date after a message is added. */
    public function addedMessage(MailMessage $message): void
    {
        $this->update([
            'snippet' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $message->plainText())), 200),
            'message_count' => $this->messages()->count(),
            'last_message_at' => $message->sent_at ?? now(),
        ]);
    }
}
