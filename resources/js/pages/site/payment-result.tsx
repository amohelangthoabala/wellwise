import { Link } from '@inertiajs/react';
import { Inside } from '@/site/components';

/** Where MoPay sends people back after paying an event fee. */
export default function PaymentResult({
    outcome,
    cancelled,
    event,
    balance,
    retryUrl,
}: {
    outcome: 'paid' | 'pending' | 'failed';
    cancelled: boolean;
    event: string;
    balance: number;
    retryUrl: string | null;
}) {
    return (
        <Inside page="events" title={event}>
            {outcome === 'paid' && (
                <p role="status">
                    <strong>Payment received.</strong> Your place is confirmed,
                    and we have emailed you the joining details.
                </p>
            )}
            {outcome === 'pending' && (
                <p role="status">
                    Your payment is still going through. Approve it on your
                    phone if asked. We will email you as soon as it is
                    confirmed, so you can close this page.
                </p>
            )}
            {outcome === 'failed' && (
                <>
                    <p role="alert">
                        {cancelled
                            ? 'The payment was cancelled, so nothing was taken.'
                            : 'The payment did not go through, so nothing was taken.'}{' '}
                        Your place is held for you; ZAR {balance.toFixed(2)} is
                        still to pay.
                    </p>
                    {retryUrl && (
                        <p>
                            <a className="button" href={retryUrl}>
                                Try again
                            </a>
                        </p>
                    )}
                </>
            )}
            <p>
                <Link href="/events">Back to events</Link>
            </p>
        </Inside>
    );
}
