<x-mail::message>
# Your order has expired

We did not receive payment for order **{{ $order->number }}** in time, so the items were released.

If you have already paid, reply to this email with your payment reference and we will sort it out.

<x-mail::button :url="route('site.shop')">
Shop again
</x-mail::button>

WellWise
</x-mail::message>
