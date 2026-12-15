<x-mail::message>
# Thank you for your order

Your order number is **{{ $order->number }}**.

@include('mail.orders._summary')

## How to pay

@if ($online && $order->status === \App\Enums\OrderStatus::AwaitingPayment)
Pay online with M-Pesa, EcoCash or card from your order page; it is confirmed straight away.

@endif
Use your order number **{{ $order->number }}** as the payment reference.

@forelse ($methods as $method)
@if ($loop->first && $online)
Or pay another way:

@endif
**{{ $method['label'] }}**<br>
{!! nl2br(e($method['instructions'])) !!}

@empty
@unless ($online)
WellWise will contact you with payment details.
@endunless
@endforelse

@if ($order->status === \App\Enums\OrderStatus::AwaitingPayment)
We are holding your items until {{ $order->reserved_until?->timezone('Africa/Maseru')->format('j F Y, H:i') }}. Once you have paid, send us your payment reference so we can confirm it.
@else
We have your payment reference and will confirm once the funds clear.
@endif

<x-mail::button :url="$url">
{{ $online && $order->status === \App\Enums\OrderStatus::AwaitingPayment ? 'Pay or view your order' : 'View your order' }}
</x-mail::button>

WellWise
</x-mail::message>
