<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $entitlement_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property int $max_uses
 * @property int $uses
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['entitlement_id', 'token_hash', 'expires_at', 'max_uses', 'uses'])]
#[Hidden(['token_hash'])]
class DownloadLink extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'max_uses' => 3,
        'uses' => 0,
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @return BelongsTo<Entitlement, $this> */
    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(Entitlement::class);
    }

    /** @return HasMany<Download, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    public function isUsable(): bool
    {
        return $this->expires_at->isFuture() && $this->uses < $this->max_uses && $this->entitlement->isActive();
    }
}
