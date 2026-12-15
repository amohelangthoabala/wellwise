<x-mail::message>
# New {{ strtolower($enquiry->type->label()) }} enquiry

**From:** {{ $enquiry->customer->name }} ({{ $enquiry->customer->email }})<br>
@if ($enquiry->organisation)
**Organisation:** {{ $enquiry->organisation }}<br>
@endif
@foreach ($enquiry->details ?? [] as $field => $value)
**{{ ucfirst(str_replace('_', ' ', $field)) }}:** {{ $value }}<br>
@endforeach

@if (filled($enquiry->message))
{!! nl2br(e($enquiry->message)) !!}
@endif

<x-mail::button :url="$url">
Open in the admin
</x-mail::button>

Replying to this email goes straight to the sender.
</x-mail::message>
