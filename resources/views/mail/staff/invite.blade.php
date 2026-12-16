<x-mail::message>
# Welcome to WellWise

Hello {{ $user->name }},

{{ $invitedBy ? $invitedBy.' has' : 'You have been' }} {{ $invitedBy ? 'added you' : 'added' }} to the WellWise admin as **{{ $role }}**.

Choose your password to sign in:

<x-mail::button :url="$url">
Set your password
</x-mail::button>

The link works once and expires in 7 days. If it has expired, ask the owner to send a new invite.

After signing in, please turn on two-factor authentication under your profile.

WellWise
</x-mail::message>
