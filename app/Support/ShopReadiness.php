<?php

namespace App\Support;

use App\Models\DeliveryMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Support\MoPay\OnlinePayments;

/** What must be in place before the shop can take orders. */
class ShopReadiness
{
    /** @return list<array{key: string, label: string, done: bool, required: bool}> */
    public static function checks(): array
    {
        return [
            ['key' => 'payments', 'label' => 'Online payments (MoPay) or instructions for at least one other method', 'done' => PaymentInstructions::available() !== [] || OnlinePayments::enabled(), 'required' => true],
            ['key' => 'contact', 'label' => 'Contact email (payment notifications go here)', 'done' => filter_var(Setting::get('contact_email'), FILTER_VALIDATE_EMAIL) !== false, 'required' => true],
            ['key' => 'delivery', 'label' => 'At least one delivery method switched on with a rate', 'done' => DeliveryMethod::query()->available()->exists(), 'required' => false],
            ['key' => 'products', 'label' => 'At least one published product with a price', 'done' => Product::query()->published()->whereNotNull('price_zar')->exists(), 'required' => true],
        ];
    }

    /** @return list<string> labels of required checks still missing */
    public static function missing(): array
    {
        return array_values(array_map(
            fn (array $check) => $check['label'],
            array_filter(self::checks(), fn (array $check) => $check['required'] && ! $check['done']),
        ));
    }
}
