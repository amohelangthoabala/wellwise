<?php

namespace App\Actions\Site;

use App\Enums\ConsentType;
use App\Models\Customer;
use Illuminate\Http\Request;

/**
 * Finds or creates the customer behind a public form and records the consent they gave.
 * Existing details are only filled in, never overwritten, by an unauthenticated form.
 */
class RecordCustomer
{
    public function __construct(private Request $request) {}

    public function handle(ConsentType $consent, string $source): Customer
    {
        $customer = Customer::query()->firstOrNew(['email' => strtolower(trim($this->request->string('email')->toString()))]);

        foreach (['name', 'phone', 'country'] as $field) {
            $value = trim($this->request->string($field)->toString());

            if (blank($customer->{$field}) && $value !== '') {
                $customer->{$field} = $value;
            }
        }

        $customer->save();

        if (! $customer->hasActiveConsent($consent)) {
            $customer->consents()->create([
                'type' => $consent,
                'source' => $source,
                'ip_address' => $this->request->ip(),
                'granted_at' => now(),
            ]);
        }

        return $customer;
    }
}
