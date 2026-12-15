<?php

$from = (string) env('MAIL_FROM_ADDRESS', 'hello@example.com');
$domain = (string) (env('INBOX_DOMAIN') ?: substr((string) strrchr($from, '@'), 1));

return [

    /*
    | The domain whose mail Resend receives (its MX record points to Resend).
    | Every address at this domain lands in the admin inbox.
    */
    'domain' => strtolower($domain),

    /*
    | The addresses staff can write from, as the part before the @, e.g. "hello,orders,sponsors".
    | The first one is the default.
    */
    'mailboxes' => array_values(array_filter(array_map(
        fn (string $name) => strtolower(trim($name)).'@'.strtolower($domain),
        explode(',', (string) env('INBOX_MAILBOXES', strtok($from, '@') ?: 'hello')),
    ), fn (string $address) => ! str_starts_with($address, '@'))),

    // Name shown next to the address on emails written in the inbox.
    'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'WellWise')),

    // Largest file staff can attach, in kilobytes. Resend allows 40 MB per email in all.
    'max_attachment_kb' => 10240,

];
