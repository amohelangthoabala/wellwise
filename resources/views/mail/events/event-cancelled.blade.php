<x-mail::message>
# This event is cancelled

We are sorry: **{{ $registration->event->title }}** will not go ahead.

@if ($registration->payment_status === \App\Enums\RegistrationPaymentStatus::Paid)
You paid for your place, so we will refund you. Reply to this email if you have not heard from us within a week.
@endif

<x-mail::button :url="route('site.events')">
See upcoming events
</x-mail::button>

WellWise
</x-mail::message>
