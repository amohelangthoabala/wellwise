<?php

namespace App\Http\Controllers\Site;

use App\Enums\PaymentSessionStatus;
use App\Http\Controllers\Controller;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Models\PaymentSession;
use App\Support\MoPay\OnlinePayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

/** Sends customers to MoPay to pay, and handles their return. */
class OnlinePaymentController extends Controller
{
    /** From the order page or checkout: open a MoPay payment for the order and go there. */
    public function order(Order $order, OnlinePayments $payments): HttpResponse
    {
        abort_unless(OnlinePayments::enabled(), 404);

        return Inertia::location($payments->start($order));
    }

    /** From the "Pay online" link in the approval email. */
    public function registration(EventRegistration $registration, OnlinePayments $payments): RedirectResponse|Response
    {
        abort_unless(OnlinePayments::enabled(), 404);

        if ($registration->balanceDue() <= 0) {
            return $this->result('paid', $registration);
        }

        return redirect()->away($payments->start($registration));
    }

    /**
     * MoPay sends the customer back here. Its query string is not trusted: the outcome is
     * read from MoPay's server before anything is recorded.
     */
    public function return(string $token, OnlinePayments $payments): RedirectResponse|Response
    {
        $session = PaymentSession::query()->where('token', $token)->firstOrFail();

        try {
            $session = $payments->sync($session);
        } catch (Throwable $e) {
            Log::warning('MoPay status check failed on return', ['session' => $session->id, 'error' => $e->getMessage()]);
        }

        $payable = $session->payable;

        if ($payable instanceof Order) {
            return redirect()->to($payable->publicUrl());
        }

        abort_unless($payable instanceof EventRegistration, 404);

        return $this->result(match (true) {
            $session->payment_id !== null => 'paid',
            $session->status->isOpen() => 'pending',
            default => 'failed',
        }, $payable, $session->status === PaymentSessionStatus::Cancelled);
    }

    private function result(string $outcome, EventRegistration $registration, bool $cancelled = false): Response
    {
        return Inertia::render('site/payment-result', [
            'outcome' => $outcome,
            'cancelled' => $cancelled,
            'event' => $registration->event->title,
            'balance' => $registration->balanceDue(),
            'retryUrl' => $outcome === 'failed' ? $registration->onlinePaymentUrl() : null,
        ]);
    }
}
