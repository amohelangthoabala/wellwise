<x-mail::message>
# Your order was cancelled

We have cancelled order **{{ $order->number }}**.

**Reason:** {{ $reason }}

If you have already paid, reply to this email with your payment reference and we will refund you.

<x-mail::button :url="$url">
View your order
</x-mail::button>

WellWise
</x-mail::message>
