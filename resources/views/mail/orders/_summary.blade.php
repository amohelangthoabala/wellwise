<x-mail::table>
| Item | Qty | Amount |
| :--- | :-: | -----: |
@foreach ($order->items as $item)
| {{ $item->title }} • {{ $item->format }} | {{ $item->quantity }} | {{ $order->currency }} {{ $item->line_total }} |
@endforeach
@if ((float) $order->discount_amount > 0)
| Discount | | −{{ $order->currency }} {{ $order->discount_amount }} |
@endif
@if ($order->hasPhysicalItems())
| Delivery | | {{ $order->currency }} {{ $order->shipping_amount }} |
@endif
| **Total** | | **{{ $order->currency }} {{ $order->total }}** |
</x-mail::table>
