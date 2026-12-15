<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\PaymentSession;
use App\Support\MoPay\OnlinePayments;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * MoPay tells the site when a payment succeeds, so it is recorded even if the customer
 * closes the page before coming back. Set up in the MoPay project under Webhooks, with
 * MOPAY_WEBHOOK_TOKEN as the token. The webhook is only a nudge: the outcome is always
 * read back from MoPay before anything is recorded.
 */
class MoPayWebhookController extends Controller
{
    public function __invoke(Request $request, OnlinePayments $payments): Response
    {
        $token = config('services.mopay.webhook_token');

        if (! is_string($token) || $token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return response('Unauthorised', 401);
        }

        $sessionId = $request->input('data.payment.sessionId') ?? $request->input('data.sessionId');
        $session = is_string($sessionId) ? PaymentSession::query()->where('session_id', $sessionId)->first() : null;

        if ($session === null) {
            // webhook.test, other events, or payments made outside the website.
            return response('OK', 200);
        }

        try {
            $payments->sync($session);
        } catch (Throwable $e) {
            Log::warning('MoPay webhook could not confirm the payment', ['session' => $session->id, 'error' => $e->getMessage()]);

            // A non-200 answer makes MoPay try again later.
            return response('Try again', 503);
        }

        return response('OK', 200);
    }
}
