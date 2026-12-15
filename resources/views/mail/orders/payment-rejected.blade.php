<x-mail::message>
# We could not confirm your payment

We checked the payment you sent for order **{{ $order->number }}** but could not confirm it.

**Reason:** {{ $reason }}

@if ($order->status === \App\Enums\OrderStatus::AwaitingPayment)
We are still holding your items until {{ $order->reserved_until?->timezone('Africa/Maseru')->format('j F Y, H:i') }}. Please check your payment and send the correct reference from your order page.
@endif

<x-mail::button :url="$url">
View your order
</x-mail::button>

WellWise
</x-mail::message>
