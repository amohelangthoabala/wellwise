<?php

namespace App\Support;

use App\Models\Currency;
use Illuminate\Http\Request;

/**
 * The shopper's market (Lesotho or South Africa), kept in the session.
 * It decides the currency that prices are shown and charged in.
 */
class Market
{
    public const COUNTRIES = ['South Africa', 'Lesotho'];

    private const CURRENCIES = ['South Africa' => 'ZAR', 'Lesotho' => 'LSL'];

    public function __construct(private Request $request) {}

    public function country(): string
    {
        $country = $this->request->session()->get('market');

        return in_array($country, self::COUNTRIES, true) ? $country : self::COUNTRIES[0];
    }

    public function set(string $country): void
    {
        if (in_array($country, self::COUNTRIES, true)) {
            $this->request->session()->put('market', $country);
        }
    }

    public function currency(): Currency
    {
        $code = self::CURRENCIES[$this->country()];

        return Currency::query()->find($code)
            ?? new Currency(['code' => $code, 'name' => $code, 'symbol' => $code === 'LSL' ? 'M' : 'R', 'rate_from_zar' => 1]);
    }

    /** @return array{country: string, countries: list<string>, currency: array{code: string, symbol: string, rate: float}} */
    public function toArray(): array
    {
        $currency = $this->currency();

        return [
            'country' => $this->country(),
            'countries' => self::COUNTRIES,
            'currency' => [
                'code' => $currency->code,
                'symbol' => $currency->symbol,
                'rate' => (float) $currency->rate_from_zar,
            ],
        ];
    }
}
