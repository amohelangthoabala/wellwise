<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $summary
 * @property string|null $description
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $registration_deadline
 * @property string $timezone
 * @property string|null $location
 * @property bool $is_online
 * @property int|null $capacity
 * @property string $fee_zar
 * @property string|null $eligibility
 * @property string|null $private_instructions
 * @property string|null $image
 * @property EventStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'slug', 'title', 'summary', 'description', 'starts_at', 'ends_at', 'registration_deadline', 'timezone',
    'location', 'is_online', 'capacity', 'fee_zar', 'eligibility', 'private_instructions', 'image', 'status',
])]
#[Hidden(['private_instructions'])]
class Event extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'draft',
        'timezone' => 'Africa/Maseru',
        'fee_zar' => 0,
        'is_online' => false,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'is_online' => 'boolean',
            'fee_zar' => 'decimal:2',
            'status' => EventStatus::class,
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', EventStatus::Published);
    }

    /** @return HasMany<EventSpeaker, $this> */
    public function speakers(): HasMany
    {
        return $this->hasMany(EventSpeaker::class)->orderBy('sort');
    }

    /** @return HasMany<EventRegistration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function isFree(): bool
    {
        return (float) $this->fee_zar === 0.0;
    }

    public function isOpenForRegistration(): bool
    {
        $closes = $this->registration_deadline ?? $this->starts_at;

        return $this->status === EventStatus::Published && ($closes === null || $closes->isFuture());
    }

    public function placesLeft(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->registrations()->where('status', RegistrationStatus::Approved)->count());
    }

    /** Uploaded image, as a site path; older rows may hold a full https address. */
    public function imageUrl(): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        return str_starts_with($this->image, 'https://') ? $this->image : '/storage/'.$this->image;
    }

    /** Short reference participants quote when paying, e.g. EV-12. */
    public static function paymentReference(EventRegistration $registration): string
    {
        return 'EV-'.$registration->id;
    }
}
