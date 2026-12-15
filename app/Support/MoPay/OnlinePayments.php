<?php

namespace App\Support\MoPay;

use App\Actions\Events\RegistrationDecisions;
use App\Actions\Orders\MarkOrderPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentSessionStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\Orders\PaymentToVerify;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Support\Mailer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Paying online through MoPay. The customer pays on MoPay's page; the site only believes the
 * outcome after asking MoPay's server directly, then records a verified payment.
 */
class OnlinePayments
{
    public function __construct(
        private MoPayClient $mopay,
        private MarkOrderPaid $markPaid,
        private RegistrationDecisions $registrations,
    ) {}

    public static function enabled(): bool
    {
        return MoPayClient::configured();
    }

    /**
     * Opens a payment on MoPay and returns the page to send the customer to.
     *
     * @throws ValidationException when there is nothing to pay or MoPay is unavailable
     */
    public function start(Order|EventRegistration $payable): string
    {
        [$amount, $currency, $description, $email, $name] = $this->details($payable);

        $session = PaymentSession::query()->create([
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->id,
            'reference' => '',
            'amount' => $amount,
            'currency' => $currency,
        ]);

        // MoPay accepts letters and numbers only, and does not check references are unique.
        $prefix = $payable instanceof Order ? $payable->number : "EV{$payable->id}";
        $session->update(['reference' => Str::upper((string) preg_replace('/[^A-Za-z0-9]/', '', $prefix)).'P'.$session->id]);

        try {
            $created = $this->mopay->create(array_filter([
                'amount' => number_format($amount, 2, '.', ''),
                'reference' => $session->reference,
                'redirectUrl' => route('site.payments.return', $session->token),
                'description' => $description,
                'productName' => $description,
                'customerEmail' => $email,
                'customerName' => $name,
            ], fn ($value) => $value !== null && $value !== ''));
        } catch (Throwable $e) {
            Log::warning('MoPay payment could not start', ['session' => $session->id, 'error' => $e->getMessage()]);
            $session->update(['status' => PaymentSessionStatus::Failed, 'error' => Str::limit($e->getMessage(), 250, '')]);

            throw ValidationException::withMessages(['payment' => 'Online payment is not available right now. Please try again in a few minutes, or use one of the other ways to pay.']);
        }

        $session->update(['session_id' => $created['sessionId']]);

        return $created['paymentUrl'];
    }

    /**
     * Asks MoPay how the payment went and, if it is complete, records it. Safe to call often:
     * from the return page, the webhook and the order page.
     */
    public function sync(PaymentSession $session): PaymentSession
    {
        if ($session->session_id === null || $session->payment_id !== null) {
            return $session;
        }

        $remote = $this->mopay->session($session->session_id);
        $status = PaymentSessionStatus::tryFrom(Str::lower((string) ($remote['status'] ?? ''))) ?? $session->status;
        $method = is_string($remote['selectedPaymentMethod'] ?? null) ? Str::lower($remote['selectedPaymentMethod']) : $session->method;
        $transaction = is_scalar($remote['transactionId'] ?? null) ? (string) $remote['transactionId'] : $session->transaction_id;

        $session->update([
            'status' => $status,
            'method' => $method,
            'transaction_id' => $transaction,
            'checked_at' => now(),
        ]);

        if ($status !== PaymentSessionStatus::Completed) {
            return $session;
        }

        // Only what MoPay's server says counts, and it must be this payment, for this amount.
        $amountMatches = is_numeric($remote['amount'] ?? null) && round((float) $remote['amount'] * 100) === round((float) $session->amount * 100);
        $referenceMatches = ($remote['reference'] ?? null) === $session->reference;

        if (! $amountMatches || ! $referenceMatches) {
            Log::error('MoPay session does not match our records', ['session' => $session->id, 'remote' => $remote]);
            $session->update(['error' => 'MoPay reported a different amount or reference. Check this payment in the MoPay dashboard.']);

            return $session;
        }

        return $this->complete($session);
    }

    /**
     * Asks MoPay about payments that were started but never confirmed, for customers who paid
     * and closed the page before coming back. MoPay has no webhook for this project, so the
     * scheduler runs this every few minutes. Returns how many payments it confirmed.
     */
    public function checkOpen(?Model $payable = null, int $notCheckedForSeconds = 60): int
    {
        $confirmed = 0;

        PaymentSession::query()
            ->whereNotNull('session_id')
            ->whereNull('payment_id')
            ->whereIn('status', [PaymentSessionStatus::Created, PaymentSessionStatus::Processing])
            ->where('created_at', '>=', now()->subDays(2))
            ->when($payable, fn ($query) => $query->whereMorphedTo('payable', $payable))
            ->where(fn ($query) => $query->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subSeconds($notCheckedForSeconds)))
            ->orderBy('id')
            ->each(function (PaymentSession $session) use (&$confirmed) {
                try {
                    $confirmed += (int) ($this->sync($session)->payment_id !== null);
                } catch (Throwable $e) {
                    Log::warning('MoPay status check failed', ['session' => $session->id, 'error' => $e->getMessage()]);
                }
            });

        return $confirmed;
    }

    /** Records the payment once, however many times MoPay or the customer comes back. */
    private function complete(PaymentSession $session): PaymentSession
    {
        return DB::transaction(function () use ($session) {
            $session = PaymentSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->payment_id !== null) {
                return $session;
            }

            $payable = $session->payable;
            $method = match ($session->method) {
                'mpesa' => PaymentMethod::Mpesa,
                'ecocash' => PaymentMethod::Ecocash,
                'card' => PaymentMethod::Card,
                default => PaymentMethod::Online,
            };
            $reference = $session->transaction_id ?: (string) $session->session_id;

            $payment = match (true) {
                $payable instanceof Order => $this->payOrder($payable, $session, $method, $reference),
                $payable instanceof EventRegistration => $this->payRegistration($payable, $session, $method, $reference),
                default => null,
            };

            $session->update(['payment_id' => $payment?->id, 'completed_at' => now()]);

            return $session;
        });
    }

    private function payOrder(Order $order, PaymentSession $session, PaymentMethod $method, string $reference): Payment
    {
        $payment = $order->payments()->create([
            'method' => $method,
            'reference' => $reference,
            'amount' => $session->amount,
            'currency' => $session->currency,
            'notes' => "Paid online through MoPay (session {$session->session_id}).",
        ]);

        try {
            $this->markPaid->handle($order, $payment);
        } catch (ValidationException $e) {
            // Paid after the order was cancelled, say: keep the money on record for staff to sort out.
            $payment->update(['notes' => $payment->notes.' Not applied automatically: '.collect($e->errors())->flatten()->implode(' ')]);

            if ($order->fresh()?->status === OrderStatus::AwaitingPayment) {
                $order->update(['status' => OrderStatus::PaymentSubmitted]);
            }

            Mailer::send((string) Setting::get('contact_email'), new PaymentToVerify($order, $payment), $order);
        }

        return $payment;
    }

    private function payRegistration(EventRegistration $registration, PaymentSession $session, PaymentMethod $method, string $reference): Payment
    {
        try {
            $this->registrations->recordPayment($registration, $method, $reference);

            $payment = $registration->payments()->latest('id')->firstOrFail();
            $payment->update([
                'amount' => $session->amount,
                'notes' => "Paid online through MoPay (session {$session->session_id}).",
            ]);

            return $payment;
        } catch (ValidationException $e) {
            return $registration->payments()->create([
                'method' => $method,
                'reference' => $reference,
                'amount' => $session->amount,
                'currency' => $session->currency,
                'status' => PaymentStatus::Submitted,
                'notes' => "Paid online through MoPay (session {$session->session_id}), but not applied: ".collect($e->errors())->flatten()->implode(' '),
            ]);
        }
    }

    /**
     * @return array{0: float, 1: string, 2: string, 3: string|null, 4: string|null}
     *
     * @throws ValidationException
     */
    private function details(Order|EventRegistration $payable): array
    {
        if ($payable instanceof Order) {
            if ($payable->status !== OrderStatus::AwaitingPayment) {
                throw ValidationException::withMessages(['payment' => 'This order is not waiting for payment.']);
            }

            return [(float) $payable->total, $payable->currency, "WellWise order {$payable->number}", $payable->customer->email, $payable->customer->name ?: $payable->ship_name];
        }

        $balance = $payable->balanceDue();

        if ($payable->status !== RegistrationStatus::Approved || $payable->payment_status !== RegistrationPaymentStatus::Pending || $balance <= 0) {
            throw ValidationException::withMessages(['payment' => 'Nothing is owed on this registration.']);
        }

        return [$balance, 'ZAR', "{$payable->event->title}: participation fee", $payable->customer->email, $payable->customer->name];
    }
}
