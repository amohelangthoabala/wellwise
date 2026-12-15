<x-mail::message>
# About your application

Thank you for applying for **{{ $registration->event->title }}**. We are sorry, but we cannot offer you a place this time.

@if (filled($reason))
{{ $reason }}
@endif

We run other programmes during the year. Look out for them on our website.

<x-mail::button :url="route('site.events')">
See upcoming events
</x-mail::button>

WellWise
</x-mail::message>
