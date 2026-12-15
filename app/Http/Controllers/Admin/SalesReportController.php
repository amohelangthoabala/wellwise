<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What the shop has earned, from the site's own records. MoPay pays out to WellWise directly
 * and the site cannot see that account, so this is the record to reconcile against MoPay's
 * statements: every payment with its MoPay transaction number.
 */
class SalesReportController extends AdminController
{
    private const TIMEZONE = 'Africa/Maseru';

    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        $orders = Order::query()->whereIn('status', [OrderStatus::Paid, OrderStatus::Refunded])->whereBetween('paid_at', [$from, $to]);
        $payments = $this->payments($from, $to)->get();

        return Inertia::render('admin/reports/sales', [
            'range' => [
                'from' => $from->setTimezone(self::TIMEZONE)->toDateString(),
                'to' => $to->setTimezone(self::TIMEZONE)->toDateString(),
            ],
            'orders' => (clone $orders)
                ->selectRaw('currency, count(*) as orders, sum(subtotal) as subtotal, sum(discount_amount) as discount, sum(shipping_amount) as shipping, sum(total) as total')
                ->groupBy('currency')->orderBy('currency')->get()
                ->map(fn (Order $row) => [
                    'currency' => $row->currency,
                    'orders' => (int) $row->getAttribute('orders'),
                    'subtotal' => (float) $row->getAttribute('subtotal'),
                    'discount' => (float) $row->getAttribute('discount'),
                    'shipping' => (float) $row->getAttribute('shipping'),
                    'total' => (float) $row->getAttribute('total'),
                ])->all(),
            'products' => OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', [OrderStatus::Paid->value, OrderStatus::Refunded->value])
                ->whereBetween('orders.paid_at', [$from, $to])
                ->selectRaw('order_items.title, order_items.format, order_items.is_digital, orders.currency, sum(order_items.quantity) as units, sum(order_items.line_total) as revenue')
                ->groupBy('order_items.title', 'order_items.format', 'order_items.is_digital', 'orders.currency')
                ->orderByDesc('revenue')->get()
                ->map(fn (OrderItem $row) => [
                    'title' => trim("{$row->title} • {$row->format}", ' •'),
                    'digital' => (bool) $row->is_digital,
                    'currency' => (string) $row->getAttribute('currency'),
                    'units' => (int) $row->getAttribute('units'),
                    'revenue' => (float) $row->getAttribute('revenue'),
                ])->all(),
            'collected' => $payments
                ->groupBy(fn (Payment $p) => implode('|', [$this->kind($p), $this->channel($p), $p->method->label(), $p->currency]))
                ->map(fn (Collection $group, string $key) => [
                    'kind' => explode('|', $key)[0],
                    'channel' => explode('|', $key)[1],
                    'method' => explode('|', $key)[2],
                    'currency' => explode('|', $key)[3],
                    'payments' => $group->count(),
                    'amount' => round($group->sum(fn (Payment $p) => (float) $p->amount), 2),
                ])->sortBy(['kind', 'channel', 'method'])->values()->all(),
            'refunds' => Refund::query()->join('payments', 'payments.id', '=', 'refunds.payment_id')
                ->whereBetween('refunds.processed_at', [$from, $to])
                ->selectRaw('payments.currency, count(*) as refunds, sum(refunds.amount) as amount')
                ->groupBy('payments.currency')->get()
                ->map(fn (Refund $row) => [
                    'currency' => (string) $row->getAttribute('currency'),
                    'refunds' => (int) $row->getAttribute('refunds'),
                    'amount' => (float) $row->getAttribute('amount'),
                ])->all(),
        ]);
    }

    /** Every confirmed payment in the range, one row each, for reconciling with MoPay and the bank. */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $payments = $this->payments($from, $to)->get();
        $name = 'wellwise-payments-'.$from->setTimezone(self::TIMEZONE)->toDateString().'-to-'.$to->setTimezone(self::TIMEZONE)->toDateString().'.csv';

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Date (Maseru)', 'For', 'Order or registration', 'Customer', 'Paid through', 'Method', 'Reference or MoPay transaction', 'MoPay session', 'Amount', 'Currency']);

            foreach ($payments as $payment) {
                $payable = $payment->payable;
                $session = $payment->session;

                fputcsv($out, [
                    $payment->verified_at?->setTimezone(self::TIMEZONE)->format('Y-m-d H:i'),
                    $this->kind($payment),
                    match (true) {
                        $payable instanceof Order => $payable->number,
                        $payable instanceof EventRegistration => "{$payable->event->title} (EV-{$payable->id})",
                        default => '',
                    },
                    $payable instanceof Order || $payable instanceof EventRegistration ? $payable->customer->email : '',
                    $this->channel($payment),
                    $payment->method->label(),
                    $payment->reference,
                    $session->session_id ?? '',
                    number_format((float) $payment->amount, 2, '.', ''),
                    $payment->currency,
                ]);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    /** @return Builder<Payment> */
    private function payments(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Payment::query()
            ->where('status', PaymentStatus::Verified)
            ->whereBetween('verified_at', [$from, $to])
            ->with(['session', 'payable' => fn (MorphTo $morph) => $morph->morphWith([
                EventRegistration::class => ['event', 'customer'],
                Order::class => ['customer'],
            ])])
            ->orderBy('verified_at');
    }

    private function kind(Payment $payment): string
    {
        return $payment->payable_type === 'event_registration' ? 'Event fees' : 'Book sales';
    }

    private function channel(Payment $payment): string
    {
        return $payment->session !== null ? 'MoPay (online)' : 'Paid directly';
    }

    /**
     * Whole days in Maseru time; this month so far when nothing is chosen.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(Request $request): array
    {
        $day = fn (string $key) => is_string($request->query($key)) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query($key)) === 1
            ? CarbonImmutable::parse($request->query($key), self::TIMEZONE)
            : null;

        $from = ($day('from') ?? CarbonImmutable::now(self::TIMEZONE)->startOfMonth())->startOfDay();
        $to = ($day('to') ?? CarbonImmutable::now(self::TIMEZONE))->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        return [$from->utc(), $to->utc()];
    }
}
