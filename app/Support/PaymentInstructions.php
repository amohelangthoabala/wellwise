<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Models\Setting;

/** Payment methods WellWise has entered instructions for in the settings. */
class PaymentInstructions
{
    /** @return array<string, array{label: string, instructions: string}> keyed by PaymentMethod value */
    public static function available(): array
    {
        $saved = Setting::get('payment_instructions', []);
        $methods = [];

        foreach (PaymentMethod::cases() as $method) {
            $text = is_array($saved) ? trim((string) ($saved[$method->value] ?? '')) : '';

            if ($text !== '') {
                $methods[$method->value] = ['label' => $method->label(), 'instructions' => $text];
            }
        }

        return $methods;
    }
}
