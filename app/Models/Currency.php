<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $code
 * @property string $name
 * @property string $symbol
 * @property string $rate_from_zar
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'symbol', 'rate_from_zar'])]
class Currency extends Model
{
    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['rate_from_zar' => 'decimal:6'];
    }

    /** Convert a ZAR base price into this currency, rounded to cents. */
    public function fromZar(string|float $amount): string
    {
        return number_format(round((float) $amount * (float) $this->rate_from_zar, 2), 2, '.', '');
    }
}
