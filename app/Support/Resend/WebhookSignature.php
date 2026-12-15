<?php

namespace App\Support\Resend;

use Illuminate\Http\Request;

/**
 * Checks that a webhook really came from Resend. Resend signs with Svix: an HMAC-SHA256 of
 * "id.timestamp.body" using the secret after "whsec_", sent as "v1,<base64>" in svix-signature.
 *
 * @see https://resend.com/docs/webhooks/verify-webhooks-requests
 */
class WebhookSignature
{
    /** Older calls are refused, so a captured request cannot be replayed later. */
    private const TOLERANCE_SECONDS = 300;

    public static function valid(Request $request, ?string $secret): bool
    {
        $id = (string) $request->header('svix-id');
        $timestamp = (string) $request->header('svix-timestamp');
        $signatures = (string) $request->header('svix-signature');

        if ($secret === null || $secret === '' || $id === '' || $signatures === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);

        if ($key === false) {
            return false;
        }

        $expected = self::sign($id, $timestamp, $request->getContent(), $key);

        foreach (explode(' ', $signatures) as $signature) {
            [$version, $value] = array_pad(explode(',', $signature, 2), 2, '');

            if ($version === 'v1' && hash_equals($expected, $value)) {
                return true;
            }
        }

        return false;
    }

    /** Also used by the tests to build signed requests. */
    public static function sign(string $id, string $timestamp, string $body, string $key): string
    {
        return base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", $key, true));
    }
}
