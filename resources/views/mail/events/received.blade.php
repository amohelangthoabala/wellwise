<x-mail::message>
# Thank you for applying

@include('mail.events._when')

@if ($registration->status === \App\Enums\RegistrationStatus::Waitlisted)
The event is full at the moment, so you are on the waitlist (number {{ $registration->waitlist_position }}). We will email you if a place opens.
@else
We will review your application and email you once we have decided.
@endif

@if ($registration->assistance !== \App\Enums\AssistanceLevel::None)
You asked for {{ strtolower($registration->assistance->label()) }} fee assistance. We will let you know what we can offer.
@endif

WellWise
</x-mail::message>
