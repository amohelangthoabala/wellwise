<?php

namespace App\Models;

use App\Enums\EmailStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $recipient
 * @property string $mailable
 * @property string $subject
 * @property string|null $related_type
 * @property int|null $related_id
 * @property EmailStatus $status
 * @property int $attempts
 * @property string|null $last_error
 * @property string|null $failed_job
 * @property string|null $provider_id
 * @property string|null $message_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['recipient', 'mailable', 'subject', 'related_type', 'related_id', 'status', 'attempts', 'last_error', 'failed_job', 'provider_id', 'message_id', 'sent_at'])]
class EmailLog extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'queued',
        'attempts' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => EmailStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
