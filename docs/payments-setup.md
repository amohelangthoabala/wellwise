# Online payments (MoPay)

Customers can pay for books, and approved participants can pay event fees, with M-Pesa, EcoCash or card
on MoPay's hosted page. The payment is confirmed automatically, so nobody needs to check a reference by hand.

MoPay pays the money into WellWise's own MoPay account. The website never holds the money and cannot see
that account. **Admin → Sales report** is the website's record of what was paid, so you can compare it with
MoPay's statements.

## Turning it on

1. In the MoPay dashboard, create a project and an API key. Use a sandbox key first.
2. Add the key to `.env`:

    ```
    MOPAY_API_KEY=...
    ```

3. In the MoPay project, add a webhook:
    - URL: `https://YOUR-DOMAIN/webhooks/mopay`
    - Event: `payment.succeeded`
    - Token: make up a long random string and put the same value in `.env` as `MOPAY_WEBHOOK_TOKEN`.

    Press "Send test" in MoPay; the site answers 200.

4. Run `php artisan config:cache` if config is cached.

With the key set, checkout offers "Pay online now", order pages get a "Pay now" button, and approval emails
for events get a "Pay online" button. The manual methods (EFT, M-Pesa or EcoCash by hand) stay available
when their instructions are filled in under Settings.

MoPay only sends customers back to an `https://` address, so testing the full flow on a laptop needs a
tunnel (for example `cloudflared tunnel --url http://localhost:8000`) with `APP_URL` set to the tunnel address.

## How a payment is confirmed

- The site creates a payment session, then sends the customer to MoPay.
- When the customer comes back, when MoPay's webhook arrives, or while the order page is open, the site
  asks MoPay's server for the session's status. Nothing in the return link is trusted.
- The payment is recorded only if MoPay says COMPLETED **and** the amount and reference match. It is
  recorded once, however many of those arrive.
- If an order was cancelled or expired and its stock is gone, the money is still recorded as a payment
  for staff to sort out, and staff get the usual "payment to verify" email.

## Sandbox numbers

| M-Pesa   | Result                 |
| -------- | ---------------------- |
| 52211111 | Succeeds               |
| 52222222 | Pending, then succeeds |
| 52233333 | Fails                  |
| 52244444 | Cancelled              |
| 52255555 | Expires                |

## Sales report

**Admin → Sales report** (owner only) shows, for any dates:

- money received, per currency, and refunds;
- how it was paid: book sales or event fees, MoPay or paid directly, and the method;
- book orders: books, discounts, delivery and totals;
- copies and sales per book.

"Download payments (CSV)" lists every confirmed payment with its MoPay transaction and session numbers,
for matching against MoPay's statement line by line.

MoPay's fees and payout timing are not in its public documentation; ask MoPay, and expect the payout to be
the report's total less their fees.
