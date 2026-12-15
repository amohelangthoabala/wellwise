<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\MarkOrderPaid;
use App\Actions\Orders\RejectPayment;
use App\Actions\Orders\UpdateFulfilment;
use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends AdminController
{
    /** Quick views across the top of the list, in the order staff work through them. */
    private const VIEWS = [
        'to_verify' => 'To verify',
        'awaiting' => 'Awaiting payment',
        'to_fulfil' => 'To fulfil',
        'all' => 'All',
    ];

    public function index(Request $request): Response
    {
        $view = array_key_exists((string) $request->query('view'), self::VIEWS) ? (string) $request->query('view') : 'to_verify';

        $query = Order::query()->with('customer')->withCount('items');
        $this->applyView($query, $view);

        $table = $this->sortTable($request, $query, ['created_at', 'total', 'number'], 'created_at', $view === 'all' ? 'desc' : 'asc');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('number', 'like', "%{$table['search']}%")
            ->orWhereHas('customer', fn (Builder $c) => $c->where('email', 'like', "%{$table['search']}%")->orWhere('name', 'like', "%{$table['search']}%"))));

        $query->when(OrderStatus::tryFrom((string) $request->query('status')), fn (Builder $q, OrderStatus $status) => $q->where('status', $status));

        return Inertia::render('admin/orders/index', [
            'orders' => $query->paginate(20)->withQueryString()->through(fn (Order $order) => [
                'number' => $order->number,
                'customer' => $order->customer->name ?: $order->customer->email,
                'email' => $order->customer->email,
                'placed' => $order->created_at?->toIso8601String(),
                'total' => (float) $order->total,
                'currency' => $order->currency,
                'items' => $order->items_count,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'fulfilment' => $order->fulfilment_status->value,
                'fulfilmentLabel' => $order->fulfilment_status->label(),
            ]),
            'query' => [...$request->only('status'), ...$table, 'view' => $view],
            'views' => collect(self::VIEWS)->map(function (string $label, string $key) {
                $count = Order::query();
                $this->applyView($count, $key);

                return ['value' => $key, 'label' => $label, 'count' => $key === 'all' ? null : $count->count()];
            })->values(),
            'statuses' => collect(OrderStatus::cases())->map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load('customer', 'items', 'deliveryMethod', 'discountCode', 'payments.verifier');

        return Inertia::render('admin/orders/show', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'fulfilment' => $order->fulfilment_status->value,
                'fulfilmentLabel' => $order->fulfilment_status->label(),
                'fulfilmentNote' => $order->fulfilment_note,
                'placed' => $order->created_at?->toIso8601String(),
                'paidAt' => $order->paid_at?->toIso8601String(),
                'reservedUntil' => $order->reserved_until?->toIso8601String(),
                'currency' => $order->currency,
                'country' => $order->country,
                'subtotal' => (float) $order->subtotal,
                'discount' => (float) $order->discount_amount,
                'discountCode' => $order->discountCode?->code,
                'shipping' => (float) $order->shipping_amount,
                'total' => (float) $order->total,
                'physical' => $order->hasPhysicalItems(),
                'notes' => $order->customer_notes,
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'title' => "{$item->title} • {$item->format}",
                    'digital' => $item->is_digital,
                    'quantity' => $item->quantity,
                    'unit' => (float) $item->unit_price,
                    'total' => (float) $item->line_total,
                ]),
                'customer' => [
                    'name' => $order->customer->name,
                    'email' => $order->customer->email,
                    'phone' => $order->customer->phone,
                ],
                'shippingTo' => $order->hasPhysicalItems() ? [
                    'method' => $order->deliveryMethod?->label,
                    'name' => $order->ship_name,
                    'phone' => $order->ship_phone,
                    'address' => collect([$order->ship_address, $order->ship_city, $order->ship_postal_code])->filter()->implode("\n"),
                ] : null,
                'payments' => $order->payments->sortByDesc('id')->values()->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'method' => $payment->method->label(),
                    'reference' => $payment->reference,
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'status' => $payment->status->value,
                    'statusLabel' => $payment->status->label(),
                    'submitted' => $payment->created_at?->toIso8601String(),
                    'proofUrl' => $payment->proof_path ? route('admin.payments.proof', $payment) : null,
                    'checkedBy' => $payment->verifier?->name,
                    'checkedAt' => $payment->verified_at?->toIso8601String(),
                    'rejectionReason' => $payment->rejection_reason,
                ]),
                'emails' => EmailLog::query()->whereMorphedTo('related', $order)->latest('id')->get()
                    ->map(fn (EmailLog $email) => [
                        'id' => $email->id,
                        'subject' => $email->subject,
                        'recipient' => $email->recipient,
                        'status' => $email->status->value,
                        'error' => $email->last_error,
                        'at' => ($email->sent_at ?? $email->created_at)?->toIso8601String(),
                    ]),
                'publicUrl' => $order->publicUrl(),
            ],
            'paymentMethods' => collect(PaymentMethod::cases())->reject(fn (PaymentMethod $m) => in_array($m, [PaymentMethod::Card, PaymentMethod::Online], true))
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])->values(),
            'fulfilmentStatuses' => collect(FulfilmentStatus::cases())->reject(fn (FulfilmentStatus $s) => $s === FulfilmentStatus::Unfulfilled)
                ->map(fn (FulfilmentStatus $s) => ['value' => $s->value, 'label' => $s->label()])->values(),
        ]);
    }

    public function confirmPayment(Request $request, Payment $payment, MarkOrderPaid $markPaid): RedirectResponse
    {
        $order = $payment->payable;
        abort_unless($order instanceof Order, 404);
        abort_unless($payment->status === PaymentStatus::Submitted, 422, 'This payment was already checked.');

        $markPaid->handle($order, $payment, $request->user());
        $this->toast("Order {$order->number} is paid. The customer has been emailed.");

        return back();
    }

    /** Staff received money the customer never told us about: record it and confirm in one step. */
    public function recordPayment(Request $request, Order $order, MarkOrderPaid $markPaid): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['required', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payment = $order->payments()->create([
            ...$data,
            'amount' => $order->total,
            'currency' => $order->currency,
        ]);

        $markPaid->handle($order, $payment, $request->user());
        $this->toast("Order {$order->number} is paid. The customer has been emailed.");

        return back();
    }

    public function rejectPayment(Request $request, Payment $payment, RejectPayment $reject): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $reject->handle($payment, $data['reason'], $request->user());
        $this->toast('Payment rejected. The customer has been emailed the reason.');

        return back();
    }

    public function fulfil(Request $request, Order $order, UpdateFulfilment $fulfilment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(FulfilmentStatus::class)->except(FulfilmentStatus::Unfulfilled)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $status = FulfilmentStatus::from($data['status']);
        $fulfilment->handle($order, $status, $data['note'] ?? null);
        $this->toast("Order {$order->number} marked {$status->label()}.");

        return back();
    }

    public function cancel(Request $request, Order $order, CancelOrder $cancel): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $cancel->handle($order, $data['reason'], $request->user());
        $this->toast("Order {$order->number} cancelled and its stock released.");

        return back();
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_if($payment->proof_path === null, 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    /** @param  Builder<Order>  $query */
    private function applyView(Builder $query, string $view): void
    {
        match ($view) {
            'to_verify' => $query->where('status', OrderStatus::PaymentSubmitted),
            'awaiting' => $query->where('status', OrderStatus::AwaitingPayment),
            'to_fulfil' => $query->where('status', OrderStatus::Paid)
                ->whereNotIn('fulfilment_status', [FulfilmentStatus::Collected, FulfilmentStatus::Delivered]),
            default => null,
        };
    }
}
