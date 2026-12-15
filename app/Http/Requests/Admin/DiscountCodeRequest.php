<?php

namespace App\Http\Requests\Admin;

use App\Models\DiscountCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DiscountCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-orders') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $discount = $this->route('discount');

        return [
            'code' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('discount_codes', 'code')->ignore($discount instanceof DiscountCode ? $discount->id : null)],
            'percent' => ['required', 'integer', 'min:1', 'max:100'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use only letters, numbers, dashes and underscores, with no spaces.',
            'code.unique' => 'There is already a code with this name.',
            'ends_on.after_or_equal' => 'The last day cannot be before the first day.',
        ];
    }

    /**
     * The code's values, with its days turned into moments: from the start of the
     * first day to the end of the last, in the shop's time.
     *
     * @return array{code: string, percent: int, starts_at: ?Carbon, expires_at: ?Carbon, max_uses: ?int, is_active: bool}
     */
    public function values(): array
    {
        $tz = DiscountCode::TIMEZONE;

        return [
            'code' => $this->string('code')->toString(),
            'percent' => $this->integer('percent'),
            'starts_at' => $this->filled('starts_on') ? Carbon::parse($this->string('starts_on')->toString(), $tz)->startOfDay()->utc() : null,
            'expires_at' => $this->filled('ends_on') ? Carbon::parse($this->string('ends_on')->toString(), $tz)->addDay()->startOfDay()->utc() : null,
            'max_uses' => $this->filled('max_uses') ? $this->integer('max_uses') : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
