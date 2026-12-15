# Email setup: Resend, the admin inbox and notifications

The site sends every email through Resend and receives all mail for the domain into the admin inbox
(`/admin/inbox`). Nothing here needs cPanel email.

## 1. Domain in Cloudflare

Add the domain to Resend (Domains → Add domain, region nearest the server). Resend shows the exact
records to copy; in Cloudflare DNS add them with the proxy **off** (grey cloud):

| Purpose                | Type     | Name                    | Value                                                                                                      |
| ---------------------- | -------- | ----------------------- | ---------------------------------------------------------------------------------------------------------- |
| Sending (DKIM)         | TXT      | `resend._domainkey`     | from Resend                                                                                                |
| Sending (SPF, bounces) | MX + TXT | `send`                  | from Resend                                                                                                |
| Receiving              | MX       | `@` (the domain itself) | from Resend, lowest priority number on the domain                                                          |
| DMARC                  | TXT      | `_dmarc`                | `v=DMARC1; p=none; rua=mailto:dmarc@<domain>` to start; move to `p=quarantine` once mail is going out fine |

There must be no other MX record on the domain with a lower number, or mail goes there instead.
Turn on **Receiving** for the domain in Resend once the MX record verifies.

## 2. Webhook in Resend

Webhooks → Add endpoint:

- URL: `https://<domain>/webhooks/resend`
- Events: `email.received`, `email.sent`, `email.delivered`, `email.delivery_delayed`,
  `email.bounced`, `email.complained`, `email.failed`
- Copy the signing secret (`whsec_...`) into `RESEND_WEBHOOK_SECRET`.

## 3. Server `.env`

```
MAIL_MAILER=resend
MAIL_FROM_ADDRESS=hello@<domain>
MAIL_FROM_NAME=WellWise
RESEND_API_KEY=re_...            # Resend → API keys, "Full access" (reading received mail needs it)
RESEND_WEBHOOK_SECRET=whsec_...
INBOX_MAILBOXES=hello,orders,sponsors   # addresses staff can write from
VAPID_PUBLIC_KEY=...             # php artisan webpush:vapid (once; keep the same keys after)
VAPID_PRIVATE_KEY=...
```

Then `php artisan migrate --force` and `php artisan config:cache`.

Every address at the domain is received, including ones not in `INBOX_MAILBOXES`; those just
cannot be chosen as "From".

## 4. Queue and schedule

Received emails are fetched by a queued job, and every outgoing email is queued. The cron that runs
`php artisan schedule:run` every minute (already needed for orders) must be running; it processes
the queue.

## 5. Notifications on phones

The site must be on HTTPS (Cloudflare provides it). Each person opens the admin, goes to Inbox and
taps "Notify me of new emails on this device". On iPhone (iOS 16.4 or later) they first open the
site in Safari, tap Share → Add to Home Screen, and open WellWise from the home screen.

Only the owner receives inbox notifications for now.

## Limits to know

- Resend's free plan: 100 emails a day and 3,000 a month, **counting received emails too**.
  When the limit is hit, outgoing emails show "Failed" with the reason in Emails.
- Resend does no spam filtering. The site moves forged mail (failed DMARC) and senders marked as
  spam to the Spam folder automatically.
- Attachments: up to 10 files of 10 MB each per email written in the admin.
