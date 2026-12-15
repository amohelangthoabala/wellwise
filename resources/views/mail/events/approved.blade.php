<x-mail::message>
# Your place is approved

@include('mail.events._when')

@if ((float) $registration->assistance_amount > 0)
We have granted you ZAR {{ number_format((float) $registration->assistance_amount, 2) }} in fee assistance.
@endif

To confirm your place, please pay **ZAR {{ number_format($balance, 2) }}**.

@if ($payUrl)
<x-mail::button :url="$payUrl">
Pay online: M-Pesa, EcoCash or card
</x-mail::button>

Your place is confirmed as soon as the payment goes through.

@if (count($methods) > 0)
Or pay another way, using the reference **{{ $reference }}**:
@endif
@else
Use the reference **{{ $reference }}**.
@endif

@forelse ($methods as $method)
**{{ $method['label'] }}**<br>
{!! nl2br(e($method['instructions'])) !!}

@empty
@unless ($payUrl)
Reply to this email and we will send payment details.
@endunless
@endforelse

Once your payment clears, we will email you the joining details.

WellWise
</x-mail::message>
