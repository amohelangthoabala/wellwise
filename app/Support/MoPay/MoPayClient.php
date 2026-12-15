<?php

namespace App\Support\MoPay;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * MoPay's payment API: create a session on its hosted page, and read a session's outcome.
 *
 * @see https://mopay.co.ls/docs
 */
class MoPayClient
{
    public static function configured(): bool
    {
        return filled(config('services.mopay.key'));
    }

    /**
     * @param  array<string, mixed>  $payment  amount (a "100.00" string), reference, redirectUrl, description, customer details
     * @return array{sessionId: string, paymentUrl: string}
     */
    public function create(array $payment): array
    {
        $response = $this->client()->post('api/external/payment', $payment);
        $data = $response->json();

        if (! $response->successful() || ! is_array($data) || ($data['success'] ?? false) !== true
            || ! is_string($data['sessionId'] ?? null) || ! is_string($data['paymentUrl'] ?? null)) {
            $error = is_array($data) && is_string($data['error'] ?? null) ? $data['error'] : "HTTP {$response->status()}";

            throw new RuntimeException("MoPay did not start the payment: {$error}");
        }

        return ['sessionId' => $data['sessionId'], 'paymentUrl' => $data['paymentUrl']];
    }

    /**
     * The session as MoPay has it now: status, amount, reference, method and transaction id.
     *
     * @return array<array-key, mixed>
     */
    public function session(string $sessionId): array
    {
        $data = $this->client()->get('api/external/session/v1/'.rawurlencode($sessionId))->throw()->json();
        $session = is_array($data) ? ($data['session'] ?? null) : null;

        if (! is_array($session)) {
            throw new RuntimeException("MoPay returned no session for {$sessionId}.");
        }

        return $session;
    }

    private function client(): PendingRequest
    {
        $key = config('services.mopay.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('MOPAY_API_KEY is not set.');
        }

        return Http::baseUrl(rtrim((string) config('services.mopay.url'), '/'))
            ->withToken($key)
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }
}
