<x-mail::message>
@if ($order->fulfilment_status === \App\Enums\FulfilmentStatus::Ready)
# Your order is ready to collect
@else
# Your order is on its way
@endif

Order **{{ $order->number }}** — {{ $order->deliveryMethod?->label }}.

@if ($order->fulfilment_note)
{{ $order->fulfilment_note }}
@endif

@if ($order->deliveryMethod?->instructions)
{{ $order->deliveryMethod->instructions }}
@endif

<x-mail::button :url="$url">
View your order
</x-mail::button>

WellWise
</x-mail::message>
