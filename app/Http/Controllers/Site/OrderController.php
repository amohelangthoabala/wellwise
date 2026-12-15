<?php

namespace App\Http\Controllers\Site;

use App\Actions\Orders\SubmitPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentSessionStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentSession;
use App\Support\MoPay\OnlinePayments;
use App\Support\PaymentInstructions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** The customer's order page, reached by the signed link shown after checkout and in their emails. */
class OrderController extends Controller
{
    public function show(Order $order, OnlinePayments $online): Response
    {
        $order->load('items', 'deliveryMethod');
        $pending = $this->checkPendingPayment($order, $online);

        return Inertia::render('site/order', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'currency' => $order->currency,
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'title' => "{$item->title} • {$item->format}",
                    'quantity' => $item->quantity,
                    'total' => (float) $item->line_total,
                ])->all(),
                'subtotal' => (float) $order->subtotal,
                'discount' => (float) $order->discount_amount,
                'shipping' => (float) $order->shipping_amount,
                'total' => (float) $order->total,
                'delivery' => $order->deliveryMethod?->label,
                'deliveryInstructions' => $order->deliveryMethod?->instructions,
                'digital' => ! $order->hasPhysicalItems(),
                'fulfilment' => $order->fulfilment_status->label(),
                'fulfilmentNote' => $order->fulfilment_note,
                'reservedUntil' => $order->reserved_until?->toIso8601String(),
            ],
            'paymentMethods' => PaymentInstructions::available(),
            'paymentUrl' => $order->status === OrderStatus::AwaitingPayment
                ? URL::signedRoute('site.orders.payment', $order)
                : null,
            'payOnlineUrl' => $order->status === OrderStatus::AwaitingPayment && OnlinePayments::enabled()
                ? URL::signedRoute('site.orders.pay', $order)
                : null,
            'onlinePending' => $pending,
        ]);
    }

    /**
     * While a MoPay payment is still going through, each visit (the page polls) asks MoPay,
     * at most every few seconds, so the page turns to "paid" without waiting for the webhook.
     */
    private function checkPendingPayment(Order $order, OnlinePayments $online): bool
    {
        if ($order->status !== OrderStatus::AwaitingPayment) {
            return false;
        }

        $session = PaymentSession::query()
            ->whereMorphedTo('payable', $order)
            ->whereNotNull('session_id')
            ->whereIn('status', [PaymentSessionStatus::Created, PaymentSessionStatus::Processing])
            ->where('created_at', '>=', now()->subHour())
            ->latest('id')
            ->first();

        if ($session === null) {
            return false;
        }

        if ($session->checked_at === null || $session->checked_at->lt(now()->subSeconds(4))) {
            try {
                $session = $online->sync($session);
            } catch (Throwable) {
                // MoPay unreachable: keep showing "checking" and try again on the next poll.
            }

            $order->refresh()->load('items', 'deliveryMethod');
        }

        // Only "processing" means the customer is paying; "created" may be an abandoned visit to MoPay.
        return $session->payment_id === null && $session->status === PaymentSessionStatus::Processing;
    }

    public function payment(Request $request, Order $order, SubmitPayment $payments): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(PaymentInstructions::available()))],
            'reference' => ['required', 'string', 'max:128'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        $payments->handle($order, PaymentMethod::from($data['method']), $data['reference'], $request->file('proof'));

        return redirect()->to($order->publicUrl());
    }
}
