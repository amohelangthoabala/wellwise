@php($event = $registration->event)
**{{ $event->title }}**<br>
@if ($event->starts_at)
{{ $event->starts_at->timezone($event->timezone)->format('l j F Y, H:i') }}@if ($event->ends_at) – {{ $event->ends_at->timezone($event->timezone)->format('H:i') }}@endif<br>
@endif
{{ $event->is_online ? 'Online' : $event->location }}
