<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A file sent with an email, kept on the private disk and only downloadable by staff.
 *
 * @property int $id
 * @property int $mail_message_id
 * @property string $filename
 * @property string|null $content_type
 * @property int $size
 * @property string $path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['mail_message_id', 'filename', 'content_type', 'size', 'path'])]
class MailAttachment extends Model
{
    /** @return BelongsTo<MailMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(MailMessage::class, 'mail_message_id');
    }
}
