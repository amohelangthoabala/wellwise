<?php

namespace App\Models;

use App\Enums\EnquiryActivityKind;
use App\Enums\EnquiryStatus;
use App\Enums\EnquiryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $customer_id
 * @property EnquiryType $type
 * @property EnquiryStatus $status
 * @property string|null $organisation
 * @property string|null $message
 * @property array<array-key, mixed>|null $details
 * @property string|null $quote_amount
 * @property string|null $quote_currency
 * @property int|null $assigned_to
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['customer_id', 'type', 'status', 'organisation', 'message', 'details', 'quote_amount', 'quote_currency', 'assigned_to'])]
class Enquiry extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'new',
    ];

    protected function casts(): array
    {
        return [
            'type' => EnquiryType::class,
            'status' => EnquiryStatus::class,
            'details' => 'array',
            'quote_amount' => 'decimal:2',
        ];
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

    /** @return HasMany<EnquiryActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(EnquiryActivity::class)->latest('id');
    }

    /** Records a note, reply or change in the enquiry's history. */
    public function record(EnquiryActivityKind $kind, string $body, ?User $user, ?string $subject = null): EnquiryActivity
    {
        return $this->activities()->create(['kind' => $kind, 'body' => $body, 'user_id' => $user?->id, 'subject' => $subject]);
    }
}
