<x-mail::message>
# You are confirmed

@include('mail.events._when')

@if (filled($registration->event->private_instructions))
## Joining details

{!! nl2br(e($registration->event->private_instructions)) !!}

Please keep these details to yourself; they are only for confirmed participants.
@else
We will email the joining details closer to the date.
@endif

WellWise
</x-mail::message>
