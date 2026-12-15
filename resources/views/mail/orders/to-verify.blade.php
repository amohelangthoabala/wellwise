<x-mail::message>
# Payment to verify

{{ $order->customer->name }} ({{ $order->customer->email }}) sent a payment for order **{{ $order->number }}**.

- Method: {{ $payment->method->label() }}
- Reference: {{ $payment->reference }}
- Amount due: {{ $order->currency }} {{ $order->total }}
- Proof attached in admin: {{ $payment->proof_path ? 'yes' : 'no' }}

@include('mail.orders._summary')

Check that the funds have cleared before confirming the order.
</x-mail::message>
