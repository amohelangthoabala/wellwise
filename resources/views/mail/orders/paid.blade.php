<x-mail::message>
# Payment confirmed

Thank you. Your payment for order **{{ $order->number }}** has been confirmed.

@include('mail.orders._summary')

@if ($downloads)
## Your e-book

@foreach ($downloads as $title => $link)
<x-mail::button :url="$link">
Download {{ $title }}
</x-mail::button>
@endforeach

These links expire and can be used a limited number of times. You can get a new link from My account with this email address. Please do not share your file.
@endif

@if ($order->hasPhysicalItems())
We will let you know when your parcel is on its way or ready to collect.
@endif

<x-mail::button :url="$url" color="success">
View your order
</x-mail::button>

WellWise
</x-mail::message>
