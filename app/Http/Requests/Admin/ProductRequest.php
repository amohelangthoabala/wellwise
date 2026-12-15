<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-orders') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $faq = $this->input('faq');

        $this->merge([
            'slug' => str((string) $this->input('slug'))->slug()->toString(),
            'faq' => is_array($faq) ? array_values(array_filter(array_map(fn ($item) => trim((string) $item), $faq))) : [],
            'is_digital' => $this->boolean('is_digital'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');
        $creating = ! $product instanceof Product;

        return [
            'title' => ['required', 'string', 'max:255'],
            'format' => ['nullable', 'string', 'max:64'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($creating ? null : $product->id)],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:5000'],
            'faq' => ['array', 'max:20'],
            'faq.*' => ['string', 'max:1000'],
            'price_zar' => ['nullable', 'numeric', 'min:0', 'max:100000', Rule::requiredIf($this->input('status') === ProductStatus::Published->value)],
            'is_digital' => ['boolean'],
            'stock' => $creating ? ['nullable', 'integer', 'min:0', 'max:1000000'] : ['prohibited'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'available_from' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'sort' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'price_zar.required' => 'Set a price before publishing.',
            'slug.unique' => 'Another product already uses this web address.',
            'stock.prohibited' => 'Change stock with “Adjust stock”, so the change is recorded.',
        ];
    }
}
