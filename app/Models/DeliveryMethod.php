<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $country
 * @property string $label
 * @property string|null $rate_zar
 * @property bool $requires_address
 * @property string|null $instructions
 * @property bool $is_active
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'country', 'label', 'rate_zar', 'requires_address', 'instructions', 'is_active', 'sort'])]
class DeliveryMethod extends Model
{
    protected function casts(): array
    {
        return [
            'rate_zar' => 'decimal:2',
            'requires_address' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Only methods with a confirmed rate can be offered at checkout. */
    /** @param  Builder<self>  $query */
    public function scopeAvailable(Builder $query, ?string $country = null): void
    {
        $query->where('is_active', true)->whereNotNull('rate_zar')
            ->when($country, fn (Builder $q) => $q->where('country', $country))
            ->orderBy('sort');
    }
}
