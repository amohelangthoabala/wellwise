<?php

namespace App\Models;

use App\Enums\AssistanceLevel;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $event_id
 * @property int $customer_id
 * @property RegistrationStatus $status
 * @property RegistrationPaymentStatus $payment_status
 * @property AssistanceLevel $assistance
 * @property string $assistance_amount
 * @property int|null $waitlist_position
 * @property bool $attended
 * @property array<array-key, mixed>|null $answers
 * @property string|null $notes
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'event_id', 'customer_id', 'status', 'payment_status', 'assistance', 'assistance_amount',
    'waitlist_position', 'attended', 'answers', 'notes', 'decided_by', 'decided_at',
])]
class EventRegistration extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'applied',
        'payment_status' => 'pending',
        'assistance' => 'none',
        'assistance_amount' => 0,
        'attended' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'payment_status' => RegistrationPaymentStatus::class,
            'assistance' => AssistanceLevel::class,
            'assistance_amount' => 'decimal:2',
            'attended' => 'boolean',
            'answers' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return MorphMany<Payment, $this> */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** Fee still owed in ZAR after any assistance granted. */
    public function balanceDue(): float
    {
        if (in_array($this->payment_status, [RegistrationPaymentStatus::Paid, RegistrationPaymentStatus::Waived, RegistrationPaymentStatus::NotRequired], true)) {
            return 0.0;
        }

        return max(0, (float) $this->event->fee_zar - (float) $this->assistance_amount);
    }

    /** Approved and settled participants may see the event's private instructions. */
    public function canSeePrivateDetails(): bool
    {
        return $this->status === RegistrationStatus::Approved && $this->balanceDue() === 0.0;
    }

    /** The link in the approval email that takes the participant to MoPay to pay their fee. */
    public function onlinePaymentUrl(): string
    {
        return URL::temporarySignedRoute('site.registrations.pay', now()->addDays(60), ['registration' => $this->id]);
    }
}
