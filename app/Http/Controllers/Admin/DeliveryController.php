<?php

namespace App\Http\Controllers\Admin;

use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Support\Market;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Delivery and collection options offered at checkout, per country. */
class DeliveryController extends AdminController
{
    public function index(): Response
    {
        $used = Order::query()->whereNotNull('delivery_method_id')->distinct()->pluck('delivery_method_id')->all();

        return Inertia::render('admin/settings/delivery', [
            'methods' => DeliveryMethod::query()->orderBy('country')->orderBy('sort')->get()->map(fn (DeliveryMethod $m) => [
                'id' => $m->id,
                'label' => $m->label,
                'country' => $m->country,
                'rate_zar' => $m->rate_zar,
                'requires_address' => $m->requires_address,
                'instructions' => $m->instructions,
                'is_active' => $m->is_active,
                'sort' => $m->sort,
                'used' => in_array($m->id, $used, true),
            ]),
            'countries' => Market::COUNTRIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $base = Str::slug($data['label']) ?: 'method';
        $code = Str::limit($base, 24, '');

        for ($i = 2; DeliveryMethod::query()->where('code', $code)->exists(); $i++) {
            $code = Str::limit($base, 24, '').'-'.$i;
        }

        DeliveryMethod::query()->create([...$data, 'code' => $code, 'sort' => (int) DeliveryMethod::query()->max('sort') + 1]);
        $this->toast("{$data['label']} added.");

        return back();
    }

    public function update(Request $request, DeliveryMethod $delivery): RedirectResponse
    {
        $delivery->update($this->validated($request));
        $this->toast("{$delivery->label} saved.");

        return back();
    }

    /** Methods used by past orders are switched off instead, so those orders keep their record. */
    public function destroy(DeliveryMethod $delivery): RedirectResponse
    {
        if (Order::query()->where('delivery_method_id', $delivery->id)->exists()) {
            throw ValidationException::withMessages(['delivery' => 'Orders have used this method, so it cannot be deleted. Switch it off instead.']);
        }

        $delivery->delete();
        $this->toast("{$delivery->label} deleted.");

        return back();
    }

    /** @return array{label: string, country: string, rate_zar: ?string, requires_address: bool, instructions: ?string, is_active: bool} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'country' => ['required', Rule::in(Market::COUNTRIES)],
            'rate_zar' => ['nullable', 'numeric', 'min:0', 'max:100000', 'required_if_accepted:is_active'],
            'requires_address' => ['boolean'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ], [
            'rate_zar.required_if_accepted' => 'Set a rate (0 for free) before switching this on.',
        ]);

        return [
            'label' => $data['label'],
            'country' => $data['country'],
            'rate_zar' => isset($data['rate_zar']) ? (string) $data['rate_zar'] : null,
            'requires_address' => $request->boolean('requires_address'),
            'instructions' => $data['instructions'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
