<?php

namespace App\Models;

use App\Enums\PaymentSessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One attempt to pay online on MoPay's page, for an order or an event registration.
 *
 * @property int $id
 * @property string $token
 * @property string $payable_type
 * @property int $payable_id
 * @property string $provider
 * @property string|null $session_id
 * @property string $reference
 * @property string $amount
 * @property string $currency
 * @property PaymentSessionStatus $status
 * @property string|null $method
 * @property string|null $transaction_id
 * @property string|null $error
 * @property int|null $payment_id
 * @property Carbon|null $checked_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['token', 'payable_type', 'payable_id', 'provider', 'session_id', 'reference', 'amount', 'currency', 'status', 'method', 'transaction_id', 'error', 'payment_id', 'checked_at', 'completed_at'])]
class PaymentSession extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'provider' => 'mopay',
        'status' => 'created',
    ];

    protected static function booted(): void
    {
        static::creating(function (PaymentSession $session) {
            $session->token ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => PaymentSessionStatus::class,
            'amount' => 'decimal:2',
            'checked_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** An Order or an EventRegistration. */
    /** @return MorphTo<Model, $this> */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
