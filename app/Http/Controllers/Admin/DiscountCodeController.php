<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Requests\Admin\DiscountCodeRequest;
use App\Models\DiscountCode;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Percentage discount codes that customers type at checkout. */
class DiscountCodeController extends AdminController
{
    public function index(Request $request): Response
    {
        $query = DiscountCode::query()->withCount(['orders as paid_count' => fn (Builder $q) => $q->where('status', OrderStatus::Paid)]);
        $table = $this->sortTable($request, $query, ['code', 'percent', 'used_count', 'expires_at', 'created_at'], 'created_at');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where('code', 'like', '%'.strtoupper($table['search']).'%'));
        $this->whereState($query, (string) $request->query('state'));

        return Inertia::render('admin/discounts/index', [
            'codes' => $query->paginate(25)->withQueryString()->through(fn (DiscountCode $code) => [
                ...$this->row($code),
                'paid' => (int) $code->getAttribute('paid_count'),
            ]),
            'query' => [...$request->only('state'), ...$table],
            'states' => $this->states(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/discounts/create');
    }

    public function store(DiscountCodeRequest $request): RedirectResponse
    {
        $code = DiscountCode::query()->create($request->values());
        $this->toast("{$code->code} created.");

        return to_route('admin.discounts.edit', $code);
    }

    public function edit(DiscountCode $discount): Response
    {
        $orders = $discount->orders()->with('customer')->latest()->limit(20)->get();
        $given = $discount->orders()->where('status', OrderStatus::Paid)
            ->groupBy('currency')->orderBy('currency')
            ->select('currency', DB::raw('sum(discount_amount) as amount'), DB::raw('count(*) as orders'))
            ->get();

        return Inertia::render('admin/discounts/edit', [
            'code' => [
                ...$this->row($discount),
                'locked' => $discount->hasOrders(),
            ],
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'customer' => $order->customer->name ?: $order->customer->email,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'currency' => $order->currency,
                'discount' => (float) $order->discount_amount,
                'at' => $order->created_at?->toIso8601String(),
            ]),
            'ordersTotal' => $discount->orders()->count(),
            'given' => $given->map(fn (Order $row) => [
                'currency' => $row->currency,
                'amount' => (float) $row->getAttribute('amount'),
                'orders' => (int) $row->getAttribute('orders'),
            ]),
        ]);
    }

    /** Once orders refer to a code its name stays, so past orders still show what was used. */
    public function update(DiscountCodeRequest $request, DiscountCode $discount): RedirectResponse
    {
        $values = $request->values();

        if ($values['code'] !== $discount->code && $discount->hasOrders()) {
            throw ValidationException::withMessages(['code' => 'Orders have used this code, so its name cannot change. Create a new code instead.']);
        }

        $discount->update($values);
        $this->toast("{$discount->code} saved.");

        return back();
    }

    public function destroy(DiscountCode $discount): RedirectResponse
    {
        if ($discount->hasOrders()) {
            throw ValidationException::withMessages(['discount' => 'Orders have used this code, so it cannot be deleted. Switch it off instead.']);
        }

        $discount->delete();
        $this->toast("{$discount->code} deleted.");

        return to_route('admin.discounts.index');
    }

    /**
     * @return array{id: int, code: string, percent: int, starts_on: ?string, ends_on: ?string, max_uses: ?int, used: int, is_active: bool, state: string, stateLabel: string}
     */
    private function row(DiscountCode $code): array
    {
        $tz = DiscountCode::TIMEZONE;
        $state = $code->state();

        return [
            'id' => $code->id,
            'code' => $code->code,
            'percent' => $code->percent,
            'starts_on' => $code->starts_at?->timezone($tz)->format('Y-m-d'),
            // Stored as the moment after the last day ends.
            'ends_on' => $code->expires_at?->timezone($tz)->subDay()->format('Y-m-d'),
            'max_uses' => $code->max_uses,
            'used' => $code->used_count,
            'is_active' => $code->is_active,
            'state' => $state,
            'stateLabel' => DiscountCode::STATES[$state],
        ];
    }

    /** @param  Builder<DiscountCode>  $query */
    private function whereState(Builder $query, string $state): void
    {
        $now = now();
        $started = fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
        $notEnded = fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
        $notUsedUp = fn (Builder $q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');

        match ($state) {
            'live' => $query->where('is_active', true)->where($started)->where($notEnded)->where($notUsedUp),
            'scheduled' => $query->where('is_active', true)->where('starts_at', '>', $now),
            'ended' => $query->where('is_active', true)->where($started)->where('expires_at', '<=', $now),
            'used_up' => $query->where('is_active', true)->where($started)->where($notEnded)->whereColumn('used_count', '>=', 'max_uses'),
            'off' => $query->where('is_active', false),
            default => null,
        };
    }

    /** @return list<array{value: string, label: string}> */
    private function states(): array
    {
        return array_map(fn (string $value, string $label) => ['value' => $value, 'label' => $label], array_keys(DiscountCode::STATES), DiscountCode::STATES);
    }
}
