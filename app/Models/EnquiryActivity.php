<?php

namespace App\Models;

use App\Enums\EnquiryActivityKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $enquiry_id
 * @property int|null $user_id
 * @property EnquiryActivityKind $kind
 * @property string|null $subject
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['enquiry_id', 'user_id', 'kind', 'subject', 'body'])]
class EnquiryActivity extends Model
{
    protected function casts(): array
    {
        return ['kind' => EnquiryActivityKind::class];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
